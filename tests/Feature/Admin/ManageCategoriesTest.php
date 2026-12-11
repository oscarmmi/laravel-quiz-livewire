<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\ManageCategories;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_manage_categories(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get(route('admin.categories'))
            ->assertForbidden();
    }

    public function test_admin_can_create_edit_and_delete_categories(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.categories'))
            ->assertOk()
            ->assertSee('Manage Categories');

        // Create
        Livewire::actingAs($admin)
            ->test(ManageCategories::class)
            ->call('create')
            ->set('name', 'React')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name', 'React')->first();
        $this->assertNotNull($category);

        // Reject duplicate
        Livewire::actingAs($admin)
            ->test(ManageCategories::class)
            ->set('name', 'React')
            ->call('save')
            ->assertHasErrors(['name']);

        // Edit
        Livewire::actingAs($admin)
            ->test(ManageCategories::class)
            ->call('edit', $category->id)
            ->set('name', 'ReactJS')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'ReactJS']);

        // Delete
        Livewire::actingAs($admin)
            ->test(ManageCategories::class)
            ->call('delete', $category->id);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
