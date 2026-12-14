<?php

namespace Tests\Feature\Livewire\Admin;

use App\Livewire\Admin\ManageTests;
use App\Models\Quiz;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageTestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_render_and_search_tests(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $alice = User::factory()->create(['name' => 'Alice Tester']);
        $bob = User::factory()->create(['name' => 'Bob Tester']);
        $quiz = Quiz::factory()->create(['title' => 'Laravel Basics']);

        Test::factory()->create(['user_id' => $alice->id, 'quiz_id' => $quiz->id]);
        Test::factory()->create(['user_id' => $bob->id, 'quiz_id' => $quiz->id]);

        Livewire::actingAs($admin)
            ->test(ManageTests::class)
            ->assertSee('Alice Tester')
            ->assertSee('Bob Tester')
            ->set('search', 'Alice')
            ->assertSee('Alice Tester')
            ->assertDontSee('Bob Tester');
    }

    public function test_admin_can_delete_a_test(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $quiz = Quiz::factory()->create();
        $test = Test::factory()->create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ManageTests::class)
            ->call('delete', $test->id)
            ->assertDispatched('close-modal', 'confirm-test-delete');

        $this->assertSoftDeleted('tests', ['id' => $test->id]);
    }

    public function test_non_admin_cannot_delete_a_test(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $quiz = Quiz::factory()->create();
        $test = Test::factory()->create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
        ]);

        Livewire::actingAs($user)
            ->test(ManageTests::class)
            ->call('delete', $test->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tests', ['id' => $test->id, 'deleted_at' => null]);
    }
}
