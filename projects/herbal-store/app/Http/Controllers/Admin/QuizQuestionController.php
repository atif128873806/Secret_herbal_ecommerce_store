<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            $this->saveOptions($question, $validated['options']);
            AuditLog::record('quiz_question.created', $question, $question->question);
        });

        return redirect()->route('admin.quiz-questions.index')->with('status', 'Quiz question created.');
    }

    public function edit(QuizQuestion $quizQuestion): View
    {
        $quizQuestion->load('options');

        return view('admin.quiz.questions.form', [
            'question' => $quizQuestion,
            'options' => $quizQuestion->options->map(fn ($option): array => [
                'id' => $option->id,
                'label' => $option->label,
                'illustration' => $option->illustration,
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
            $this->saveOptions($quizQuestion, $validated['options']);
            AuditLog::record('quiz_question.updated', $quizQuestion, $quizQuestion->question);
        });

        return redirect()->route('admin.quiz-questions.index')->with('status', 'Quiz question updated.');
    }

    public function destroy(QuizQuestion $quizQuestion): RedirectResponse
    {
        DB::transaction(function () use ($quizQuestion): void {
            $quizQuestion->delete();
            AuditLog::record('quiz_question.deleted', $quizQuestion, $quizQuestion->question);
        });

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
            'options.*.id' => ['nullable', 'integer'],
            'options.*.label' => ['required', 'string', 'max:150'],
            'options.*.illustration' => ['nullable', 'string', Rule::in(array_keys(QuizOption::ILLUSTRATIONS))],
            'options.*.recommended_category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [
            'options.min' => 'Add at least two answer options.',
        ]);
    }

    /**
     * Update options in place so their ids survive, and a customer who already has the quiz
     * open can still submit it. Only options the admin removed are deleted.
     *
     * @param  array<int, array{id?: int|string|null, label: string, illustration?: string|null, recommended_category_id?: int|null}>  $options
     */
    private function saveOptions(QuizQuestion $question, array $options): void
    {
        $existing = $question->options()->get()->keyBy('id');
        $position = 0;

        foreach ($options as $option) {
            if (trim((string) ($option['label'] ?? '')) === '') {
                continue;
            }
            $data = [
                'label' => $option['label'],
                'illustration' => $option['illustration'] ?? null,
                'recommended_category_id' => $option['recommended_category_id'] ?? null,
                'sort_order' => ++$position,
            ];

            // Pulling it out means a repeated or foreign id creates a new option instead.
            $current = $existing->pull((int) ($option['id'] ?? 0));
            $current ? $current->update($data) : $question->options()->create($data);
        }

        $existing->each->delete();
    }
}
