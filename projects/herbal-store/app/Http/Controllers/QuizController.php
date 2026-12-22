<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\QuizSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function show(Request $request): View
    {
        $questions = QuizQuestion::query()->active()->with(['options.recommendedCategory'])->orderBy('sort_order')->orderBy('id')->get();

        // The home page links here with the visitor's first answer already chosen.
        $preselected = $request->integer('answer');

        return view('storefront.quiz.show', compact('questions', 'preselected'));
    }

    public function submit(Request $request): RedirectResponse
    {
        $questions = QuizQuestion::query()->active()->with('options.recommendedCategory')->orderBy('sort_order')->orderBy('id')->get();

        if ($questions->isEmpty()) {
            return redirect()->route('quiz.show')->with('status', 'The skin analysis quiz is not available right now.');
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'integer'],
        ], [
            'answers.required' => 'Please answer the quiz questions before viewing your recommendations.',
            'answers.*.required' => 'Please choose an answer for every question.',
        ]);

        foreach ($questions as $question) {
            $optionId = $validated['answers'][$question->id] ?? null;
            $option = $question->options->firstWhere('id', (int) $optionId);
            if (! $option) {
                throw ValidationException::withMessages([
                    'answers.'.$question->id => 'Please choose a valid answer for: '.$question->question,
                ]);
            }
        }

        $submission = DB::transaction(function () use ($questions, $validated, $request): QuizSubmission {
            $categories = [];
            $submission = QuizSubmission::query()->create([
                'user_id' => $request->user()?->id,
                'result_summary' => null,
            ]);

            foreach ($questions as $question) {
                $option = $question->options->firstWhere('id', (int) $validated['answers'][$question->id]);
                $categoryName = $option->recommendedCategory?->is_active ? $option->recommendedCategory->name : null;
                if ($categoryName) {
                    $categories[] = $categoryName;
                }

                QuizAnswer::query()->create([
                    'quiz_submission_id' => $submission->id,
                    'question_text' => $question->question,
                    'option_label' => $option->label,
                    'recommended_category' => $categoryName,
                ]);
            }

            $summary = collect($categories)->unique()->values()->implode(', ');
            $submission->update(['result_summary' => $summary ?: null]);

            return $submission;
        });

        $request->session()->put('quiz_result_id', $submission->id);

        return redirect()->route('quiz.result');
    }

    public function result(Request $request): View|RedirectResponse
    {
        $submissionId = $request->session()->get('quiz_result_id');
        $submission = $submissionId ? QuizSubmission::query()->with('answers')->find($submissionId) : null;

        if (! $submission) {
            return redirect()->route('quiz.show')->with('status', 'Complete the quiz to see your product recommendations.');
        }

        // A category hidden since the quiz was taken is no longer suggested.
        $categoryNames = $submission->answers->pluck('recommended_category')->filter()->unique()
            ->diff(Category::query()->where('is_active', false)->pluck('name'))->values();

        $products = Product::query()->active()->with('category')
            ->when($categoryNames->isNotEmpty(), fn ($query) => $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->whereIn('name', $categoryNames)))
            ->orderByDesc('is_featured')->orderBy('sort_order')
            ->limit(6)->get();

        if ($products->isEmpty()) {
            $products = Product::query()->active()->with('category')->orderByDesc('is_featured')->orderBy('sort_order')->limit(6)->get();
        }

        return view('storefront.quiz.result', [
            'submission' => $submission,
            'products' => $products,
            'categoryNames' => $categoryNames,
        ]);
    }
}
