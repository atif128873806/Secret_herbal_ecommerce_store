<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\QuizQuestion;
use App\Models\QuizSubmission;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Database\Seeders\QuizSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAuthAndQuizTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->seed(QuizSeeder::class);
    }

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
            'is_admin' => true,
        ]);
    }

    public function test_customer_can_register_sign_in_and_sign_out(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create an account');

        $this->post(route('register.submit'), [
            'name' => 'New Customer',
            'email' => 'new@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('account.orders'));

        $user = User::query()->where('email', 'new@example.test')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertAuthenticatedAs($user);

        $this->get(route('account.orders'))->assertOk()->assertSee('No orders yet');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->get(route('account.orders'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email' => 'new@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => 'new@example.test',
            'password' => 'password123',
        ])->assertRedirect(route('account.orders'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_validation_and_unique_email(): void
    {
        User::query()->forceCreate([
            'name' => 'Existing',
            'email' => 'existing@example.test',
            'password' => 'password123',
            'is_admin' => false,
        ]);

        $this->post(route('register.submit'), [
            'name' => '',
            'email' => 'existing@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_quiz_flow_recommends_products_and_saves_submission(): void
    {
        $questions = QuizQuestion::query()->with('options')->orderBy('sort_order')->get();
        $this->assertCount(3, $questions);

        $this->get(route('quiz.show'))
            ->assertOk()
            ->assertSee('Skin &amp; hair analysis', false)
            ->assertSee($questions->first()->question);

        $answers = [];
        foreach ($questions as $index => $question) {
            $answers[$question->id] = $index === 0
                ? $question->options->firstWhere('label', 'Frizzy or falling hair')->id
                : $question->options->first()->id;
        }

        $this->post(route('quiz.submit'), ['answers' => $answers])->assertRedirect(route('quiz.result'));

        $submission = QuizSubmission::query()->with('answers')->firstOrFail();
        $this->assertCount(3, $submission->answers);
        $this->assertSame('Hair Care, Cleansers', $submission->result_summary);

        $this->get(route('quiz.result'))
            ->assertOk()
            ->assertSee('Hair Care')
            ->assertSee('Anagrow Rosemary Hair Oil')
            ->assertSee('not a medical diagnosis');
    }

    public function test_quiz_requires_valid_answers_and_result_requires_submission(): void
    {
        $this->get(route('quiz.result'))->assertRedirect(route('quiz.show'));

        $this->post(route('quiz.submit'), ['answers' => []])
            ->assertSessionHasErrors('answers');

        $question = QuizQuestion::query()->firstOrFail();
        $this->post(route('quiz.submit'), ['answers' => [$question->id => 999999]])
            ->assertSessionHasErrors();
        $this->assertDatabaseCount('quiz_submissions', 0);
    }

    public function test_quiz_submissions_record_logged_in_user(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Quiz User',
            'email' => 'quiz@example.test',
            'password' => 'password123',
            'is_admin' => false,
        ]);
        $answers = [];
        foreach (QuizQuestion::query()->with('options')->get() as $question) {
            $answers[$question->id] = $question->options->first()->id;
        }

        $this->actingAs($user)->post(route('quiz.submit'), ['answers' => $answers])->assertRedirect(route('quiz.result'));
        $this->assertSame($user->id, QuizSubmission::query()->firstOrFail()->user_id);
    }

    public function test_admin_can_manage_quiz_questions_and_view_submissions(): void
    {
        $admin = $this->admin();
        $category = Category::query()->where('name', 'Serums')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.quiz-questions.index'))
            ->assertOk()
            ->assertSee('What is your main skin or hair concern?');

        $this->actingAs($admin)->post(route('admin.quiz-questions.store'), [
            'question' => 'Do you prefer a simple routine?',
            'help_text' => 'Choose one.',
            'sort_order' => 4,
            'is_active' => '1',
            'options' => [
                ['label' => 'Yes, keep it simple', 'recommended_category_id' => $category->id],
                ['label' => 'No, I like many steps', 'recommended_category_id' => ''],
            ],
        ])->assertRedirect(route('admin.quiz-questions.index'));

        $question = QuizQuestion::query()->where('question', 'Do you prefer a simple routine?')->with('options')->firstOrFail();
        $this->assertCount(2, $question->options);

        $this->actingAs($admin)->put(route('admin.quiz-questions.update', $question), [
            'question' => 'Updated routine question?',
            'help_text' => '',
            'sort_order' => 5,
            'is_active' => '0',
            'options' => [
                ['label' => 'Option A', 'recommended_category_id' => $category->id],
                ['label' => 'Option B', 'recommended_category_id' => ''],
                ['label' => 'Option C', 'recommended_category_id' => ''],
            ],
        ])->assertRedirect(route('admin.quiz-questions.index'));

        $question->refresh()->load('options');
        $this->assertSame('Updated routine question?', $question->question);
        $this->assertFalse($question->is_active);
        $this->assertCount(3, $question->options);

        // Create a submission via the storefront before viewing admin submissions.
        $answers = [];
        foreach (QuizQuestion::query()->active()->with('options')->get() as $activeQuestion) {
            $answers[$activeQuestion->id] = $activeQuestion->options->first()->id;
        }
        $this->post(route('quiz.submit'), ['answers' => $answers]);
        $submission = QuizSubmission::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.quiz-submissions.index'))
            ->assertOk()
            ->assertSee('All submissions')
            ->assertSee('Cleansers');

        $this->actingAs($admin)->get(route('admin.quiz-submissions.show', $submission))
            ->assertOk()
            ->assertSee('Answers')
            ->assertSee($submission->answers()->first()->question_text);

        $this->actingAs($admin)->delete(route('admin.quiz-questions.destroy', $question))
            ->assertRedirect(route('admin.quiz-questions.index'));
        $this->assertDatabaseMissing('quiz_questions', ['id' => $question->id]);

        $this->actingAs($admin)->post(route('admin.quiz-questions.store'), [
            'question' => 'Too few options',
            'options' => [['label' => 'Only one']],
        ])->assertSessionHasErrors('options');
    }
}
