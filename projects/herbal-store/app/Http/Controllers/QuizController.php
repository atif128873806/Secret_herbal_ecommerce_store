<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\QuizAnswer;
use App\Models\QuizQuestion;
use App\Models\QuizSubmission;
use App\Services\CartService;
use App\Services\RoutineBuilder;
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

    public function result(Request $request, RoutineBuilder $routineBuilder): View|RedirectResponse
    {
        $submission = $this->latestSubmission($request);

        if (! $submission) {
            return redirect()->route('quiz.show')->with('status', 'Complete the quiz to see your product recommendations.');
        }

        $routine = $routineBuilder->build($submission);
        $popular = $routine['products']->isEmpty() && $routine['extras']->isEmpty()
            ? Product::query()->active()->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get()
            : collect();

        return view('storefront.quiz.result', compact('submission', 'routine', 'popular'));
    }

    /**
     * Add the chosen routine products to the cart. Products already in the cart are left
     * alone, so pressing the button twice does not order everything twice.
     */
    public function addRoutine(Request $request, RoutineBuilder $routineBuilder, CartService $cartService): RedirectResponse
    {
        $submission = $this->latestSubmission($request);

        if (! $submission) {
            return redirect()->route('quiz.show')->with('status', 'Complete the quiz to see your product recommendations.');
        }

        $validated = $request->validate([
            'products' => ['required', 'array', 'max:12'],
            'products.*' => ['integer'],
        ], ['products.required' => 'Choose at least one product to add to your cart.']);

        $chosen = $routineBuilder->build($submission)['products']->whereIn('id', $validated['products']);
        $inCart = $request->session()->get('cart', []);
        $new = $chosen->reject(fn (Product $product): bool => array_key_exists($product->id, $inCart));
        $results = $new->map(fn (Product $product): array => $cartService->add($request->session(), $product));
        $added = $results->where('added', true)->count();

        $messages = $results->where('added', false)->pluck('message');
        if ($added > 0) {
            $messages->prepend($added === 1 ? '1 product added to your cart.' : "{$added} products added to your cart.");
        } elseif ($messages->isEmpty()) {
            $messages->push('These products are already in your cart.');
        }

        return to_route('cart.index')->with('status', $messages->implode(' '));
    }

    private function latestSubmission(Request $request): ?QuizSubmission
    {
        $id = $request->session()->get('quiz_result_id');

        return $id ? QuizSubmission::query()->with('answers')->find($id) : null;
    }
}
