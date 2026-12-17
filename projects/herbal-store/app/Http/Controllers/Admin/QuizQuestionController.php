<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizQuestionController extends Controller
{
    public function index(): View
    {
        return view('admin.quiz.questions.index', [
            'questions' => QuizQuestion::query()->withCount('options')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.quiz.questions.form', [
            'question' => new QuizQuestion(['is_active' => true, 'sort_order' => 0]),
            'options' => collect([
                ['label' => '', 'recommended_category_id' => null],
                ['label' => '', 'recommended_category_id' => null],
            ]),
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateQuestion($request);
        DB::transaction(function () use ($validated, $request): void {
            $question = QuizQuestion::query()->create([
                'question' => $validated['question'],
                'help_text' => $validated['help_text'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
            ]);
            $this->storeOptions($question, $validated['options']);
        });

        return redirect()->route('admin.quiz-questions.index')->with('status', 'Quiz question created.');
    }

    public function edit(QuizQuestion $quizQuestion): View
    {
        $quizQuestion->load('options');

        return view('admin.quiz.questions.form', [
            'question' => $quizQuestion,
            'options' => $quizQuestion->options->map(fn ($option): array => [
                'label' => $option->label,
                'recommended_category_id' => $option->recommended_category_id,
            ]),
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, QuizQuestion $quizQuestion): RedirectResponse
    {
        $validated = $this->validateQuestion($request);
        DB::transaction(function () use ($validated, $request, $quizQuestion): void {
            $quizQuestion->update([
                'question' => $validated['question'],
                'help_text' => $validated['help_text'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
            ]);
            $quizQuestion->options()->delete();
            $this->storeOptions($quizQuestion, $validated['options']);
        });

        return redirect()->route('admin.quiz-questions.index')->with('status', 'Quiz question updated.');
    }

    public function destroy(QuizQuestion $quizQuestion): RedirectResponse
    {
        $quizQuestion->delete();

        return redirect()->route('admin.quiz-questions.index')->with('status', 'Quiz question deleted. Existing submissions are kept.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuestion(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'help_text' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'is_active' => ['nullable', 'boolean'],
            'options' => ['required', 'array', 'min:2', 'max:12'],
            'options.*.label' => ['required', 'string', 'max:150'],
            'options.*.recommended_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [
            'options.min' => 'Add at least two answer options.',
        ]);
    }

    /**
     * @param  array<int, array{label: string, recommended_category_id?: int|null}>  $options
     */
    private function storeOptions(QuizQuestion $question, array $options): void
    {
        $position = 0;
        foreach ($options as $option) {
            if (trim((string) ($option['label'] ?? '')) === '') {
                continue;
            }
            $question->options()->create([
                'label' => $option['label'],
                'recommended_category_id' => $option['recommended_category_id'] ?? null,
                'sort_order' => ++$position,
            ]);
        }
    }
}
