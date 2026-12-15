<?php

namespace Tests\Feature;

use App\Enums\TestCreatedBy;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_dashboard_and_see_relevant_quizzes(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        // 1. Admin quiz (Should be visible)
        $adminQuiz = Quiz::factory()->create([
            'created_by' => \App\Enums\TestCreatedBy::Admin,
            'public' => true
        ]);
        $adminQuiz->questions()->attach(Question::factory()->create());

        // 2. User's own quiz (Should be visible, even if not public)
        $userQuiz = Quiz::factory()->create([
            'user_id' => $user->id,
            'created_by' => \App\Enums\TestCreatedBy::User,
            'public' => false
        ]);
        $userQuiz->questions()->attach(Question::factory()->create());

        // 3. Other user's quiz (Should NOT be visible)
        $otherUserQuiz = Quiz::factory()->create([
            'user_id' => $otherUser->id,
            'created_by' => \App\Enums\TestCreatedBy::User,
            'public' => false
        ]);
        $otherUserQuiz->questions()->attach(Question::factory()->create());

        // 4. Admin quiz WITHOUT questions (Should NOT be visible)
        $adminQuizNoQuestions = Quiz::factory()->create([
            'created_by' => \App\Enums\TestCreatedBy::Admin,
            'public' => true
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');

        $quizzes = $response->viewData('quizzes');
        
        $this->assertCount(2, $quizzes);
        $this->assertTrue($quizzes->contains($adminQuiz));
        $this->assertTrue($quizzes->contains($userQuiz));
        $this->assertFalse($quizzes->contains($otherUserQuiz));
    }

    public function test_dashboard_archives_only_the_users_completed_quizzes_older_than_six_months(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31)->setTime(12, 0));
        $cutoff = now()->subMonthsNoOverflow(6);
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        [$old, $atCutoff, $inProgress, $new] = Quiz::factory()->count(4)
            ->create(['created_by' => TestCreatedBy::Admin])
            ->each(fn (Quiz $quiz) => $quiz->questions()->attach(Question::factory()->create()))
            ->all();

        $archivedAttempt = Test::factory()->for($user)->for($old)->create([
            'status' => 'completed',
            'completed_at' => $cutoff->copy()->subSecond(),
        ]);
        Test::factory()->for($user)->for($atCutoff)->create([
            'status' => 'completed',
            'completed_at' => $cutoff,
        ]);
        Test::factory()->for($user)->for($inProgress)->create(['created_at' => $cutoff->copy()->subDay()]);
        Test::factory()->for($otherUser)->for($new)->create([
            'status' => 'completed',
            'completed_at' => $cutoff->copy()->subMonth(),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($atCutoff->title)
            ->assertSee($inProgress->title)
            ->assertSee($new->title)
            ->assertDontSee($old->title);

        $this->get(route('dashboard', ['tab' => 'archived']))
            ->assertOk()
            ->assertSee($old->title)
            ->assertSee(route('test.show', $archivedAttempt))
            ->assertDontSee($atCutoff->title)
            ->assertDontSee($inProgress->title)
            ->assertDontSee($new->title);
    }
}
