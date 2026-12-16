<?php

namespace Tests\Feature\Livewire\Quiz;

use App\Enums\QuestionType;
use App\Livewire\Quiz\TakeTest;
use App\Models\Answer;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class TakeTestProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_saves_answers_and_step_and_resumes_where_user_left_off(): void
    {
        $user = User::factory()->create();
        $quiz = Quiz::factory()->create(['user_id' => $user->id]);

        $q1 = Question::factory()->create(['type' => QuestionType::UniqueAnswer]);
        $q1Correct = Option::factory()->create(['question_id' => $q1->id, 'correct' => true]);
        $q1Wrong = Option::factory()->create(['question_id' => $q1->id, 'correct' => false]);

        $q2 = Question::factory()->create(['type' => QuestionType::UniqueAnswer]);
        $q2Wrong = Option::factory()->create(['question_id' => $q2->id, 'correct' => false]);
        Option::factory()->create(['question_id' => $q2->id, 'correct' => true]);

        $quiz->questions()->attach([$q1->id, $q2->id]);

        $test = Test::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => 'in_progress',
            'current_step' => 0,
            'result' => 0,
        ]);

        // Answer question 1 and advance to step 1 (question 2), then leave without submitting
        Livewire::actingAs($user)
            ->test(TakeTest::class, ['test' => $test])
            ->call('recordAnswer', $q1->id, $q1Wrong->id, true)
            ->call('syncTimeSpent', 10)
            ->call('recordAnswer', $q1->id, $q1Correct->id, true)
            ->call('setStep', 1)
            ->assertSet('currentStep', 1)
            ->assertSet('isSubmitted', false);

        $this->assertDatabaseHas('tests', [
            'id' => $test->id,
            'status' => 'in_progress',
            'current_step' => 1,
        ]);
        $this->assertDatabaseHas('answers', [
            'test_id' => $test->id,
            'question_id' => $q1->id,
            'option_id' => $q1Correct->id,
            'correct' => 1,
        ]);
        $this->assertDatabaseMissing('answers', [
            'test_id' => $test->id,
            'question_id' => $q1->id,
            'option_id' => $q1Wrong->id,
        ]);

        // Re-open the test: should resume at step 1 with q1 answer already hydrated
        Livewire::actingAs($user)
            ->test(TakeTest::class, ['test' => $test->fresh()])
            ->assertSet('isSubmitted', false)
            ->assertSet('currentStep', 1)
            ->assertSet("answers.{$q1->id}", $q1Correct->id)
            ->call('recordAnswer', $q2->id, $q2Wrong->id, true)
            ->call('submit')
            ->assertSet('isSubmitted', true)
            ->assertSet('score', 50);

        $test->refresh();
        $this->assertEquals('completed', $test->status);
        $this->assertNotNull($test->completed_at);
        $this->assertEquals(50, $test->result);
        $this->assertEquals(2, Answer::where('test_id', $test->id)->count());
    }

    public function test_user_can_retake_completed_quiz_and_best_score_is_displayed(): void
    {
        $user = User::factory()->create();
        $quiz = Quiz::factory()->create(['user_id' => $user->id]);
        $q1 = Question::factory()->create(['type' => QuestionType::UniqueAnswer]);
        Option::factory()->create(['question_id' => $q1->id, 'correct' => true]);
        $quiz->questions()->attach($q1->id);

        // First start creates 1 in-progress test
        Volt::actingAs($user)
            ->test('take-quiz-button', ['quizId' => $quiz->id, 'questionsCount' => 1])
            ->call('start')
            ->assertRedirect();

        $this->assertEquals(1, Test::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count());
        $firstTest = Test::where('user_id', $user->id)->where('quiz_id', $quiz->id)->first();

        // While still in_progress, calling start again resumes the same attempt
        Volt::actingAs($user)
            ->test('take-quiz-button', ['quizId' => $quiz->id, 'questionsCount' => 1])
            ->call('start')
            ->assertRedirect(route('test.show', ['test' => $firstTest->id], absolute: false));

        $this->assertEquals(1, Test::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count());

        // Complete first attempt with 60%
        $firstTest->update(['status' => 'completed', 'result' => 60, 'time_spent' => 90, 'completed_at' => now()]);

        // Retaking after completion creates a second fresh attempt
        Volt::actingAs($user)
            ->test('take-quiz-button', ['quizId' => $quiz->id, 'questionsCount' => 1])
            ->assertSee('Retake Quiz')
            ->assertSee('60%')
            ->call('start')
            ->assertRedirect();

        $this->assertEquals(2, Test::where('user_id', $user->id)->where('quiz_id', $quiz->id)->count());
        $secondTest = Test::where('user_id', $user->id)->where('quiz_id', $quiz->id)->latest('id')->first();
        $this->assertNotEquals($firstTest->id, $secondTest->id);

        // Complete second attempt with 100%, then a third with 40%
        $secondTest->update(['status' => 'completed', 'result' => 100, 'time_spent' => 70, 'completed_at' => now()]);
        Test::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => 'completed',
            'result' => 40,
            'time_spent' => 50,
            'completed_at' => now(),
        ]);

        // Dashboard button displays the BEST score (100%) and links View Best Result to $secondTest
        Volt::actingAs($user)
            ->test('take-quiz-button', ['quizId' => $quiz->id, 'questionsCount' => 1])
            ->assertSet('bestResult', 100)
            ->assertSet('bestTestId', $secondTest->id)
            ->assertSet('completedAttempts', 3)
            ->assertSee('100%')
            ->assertSee('Retake Quiz')
            ->assertSee('View Best Result');

        // Leaderboard ranks user by their BEST score (100%), not the average of all attempts (66.7%)
        Livewire::actingAs($user)
            ->test(\App\Livewire\Leaderboard::class)
            ->set('quiz_id', $quiz->id)
            ->assertSee('100');
    }

    public function test_practice_reveals_explanations_without_using_the_official_attempt(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $quiz = Quiz::factory()->create([
            'user_id' => $user->id,
            'created_by' => \App\Enums\TestCreatedBy::User,
        ]);
        $question = Question::factory()->create([
            'type' => QuestionType::UniqueAnswer,
            'answer_explanation' => 'This explanation must stay hidden during evaluation.',
        ]);
        $option = Option::factory()->create(['question_id' => $question->id, 'correct' => true]);
        $quiz->questions()->attach($question);

        $this->actingAs($otherUser)->get(route('quiz.practice', ['quiz' => $quiz->id]))->assertNotFound();
        $this->actingAs($user)->get(route('quiz.practice', ['quiz' => $quiz->id]))
            ->assertOk()
            ->assertSee($question->answer_explanation);

        Livewire::actingAs($user)->test(TakeTest::class, ['quiz' => $quiz])
            ->call('recordAnswer', $question->id, $option->id)
            ->call('submit')
            ->assertSee('Practice Completed!')
            ->assertDontSee('Your Score');
        $this->assertDatabaseCount('tests', 0);
        $this->assertDatabaseCount('answers', 0);

        Volt::actingAs($user)->test('take-quiz-button', ['quizId' => $quiz->id])->call('start');
        $attempt = Test::sole();
        $this->get(route('test.show', $attempt))
            ->assertOk()
            ->assertDontSee($question->answer_explanation)
            ->assertDontSee('Show answer and explanation');

        Livewire::actingAs($user)->test(TakeTest::class, ['test' => $attempt])
            ->call('recordAnswer', $question->id, $option->id)
            ->call('submit')
            ->assertSet('score', 100)
            ->assertSee('Review answers')
            ->assertSee($question->answer_explanation);
    }

    public function test_other_user_cannot_open_someone_elses_test(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $quiz = Quiz::factory()->create(['user_id' => $owner->id]);

        $test = Test::create([
            'user_id' => $owner->id,
            'quiz_id' => $quiz->id,
            'status' => 'in_progress',
            'current_step' => 0,
            'result' => 0,
        ]);

        $this->actingAs($intruder)
            ->get(route('test.show', ['test' => $test->id]))
            ->assertForbidden();
    }

    public function test_timer_persists_elapsed_time_on_pause_resume_and_submit(): void
    {
        $user = User::factory()->create();
        $quiz = Quiz::factory()->create(['user_id' => $user->id]);
        $q1 = Question::factory()->create(['type' => QuestionType::UniqueAnswer]);
        $opt = Option::factory()->create(['question_id' => $q1->id, 'correct' => true]);
        $quiz->questions()->attach($q1->id);

        $test = Test::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'status' => 'in_progress',
            'current_step' => 0,
            'time_spent' => 0,
            'result' => 0,
        ]);

        // Simulate user spending 45s before pausing / leaving
        Livewire::actingAs($user)
            ->test(TakeTest::class, ['test' => $test])
            ->call('syncTimeSpent', 45)
            ->assertSet('timeSpent', 45);

        $this->assertDatabaseHas('tests', [
            'id' => $test->id,
            'time_spent' => 45,
            'status' => 'in_progress',
        ]);

        // Re-open test: resumes at 45s, then submits at 125s (02:05)
        Livewire::actingAs($user)
            ->test(TakeTest::class, ['test' => $test->fresh()])
            ->assertSet('timeSpent', 45)
            ->call('recordAnswer', $q1->id, $opt->id, true)
            ->call('submit', 125)
            ->assertSet('timeSpent', 125)
            ->assertSet('isSubmitted', true)
            ->assertSee('02:05');

        $this->assertDatabaseHas('tests', [
            'id' => $test->id,
            'time_spent' => 125,
            'status' => 'completed',
        ]);
    }
}
