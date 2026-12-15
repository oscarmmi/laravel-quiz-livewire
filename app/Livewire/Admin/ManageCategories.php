<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ManageCategories extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $categoryId = null;
    public string $name = '';

    public function mount(): void
    {
        abort_if(!auth()->user()->is_admin, 403, 'Unauthorized action.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->reset(['categoryId', 'name']);
        $this->resetValidation();
    }

    public function create(): void
    {
        abort_if(!auth()->user()->is_admin, 403);
        $this->resetForm();
        $this->dispatch('open-modal', 'category-form');
    }

    public function edit(int $id): void
    {
        abort_if(!auth()->user()->is_admin, 403);
        $this->resetValidation();

        $category = Category::findOrFail($id);
        $this->categoryId = $category->id;
        $this->name = $category->name;

        $this->dispatch('open-modal', 'category-form');
    }

    public function save(): void
    {
        abort_if(!auth()->user()->is_admin, 403);

        $this->name = trim($this->name);

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($this->categoryId),
            ],
        ]);

        Category::updateOrCreate(
            ['id' => $this->categoryId],
            ['name' => $this->name]
        );

        $this->resetForm();
        $this->dispatch('close-modal', 'category-form');
        $this->dispatch('category-saved');
    }

    public function delete(int $id): void
    {
        abort_if(!auth()->user()->is_admin, 403);

        $category = Category::findOrFail($id);
        $category->questions()->detach();
        $category->delete();

        $this->dispatch('close-modal', 'confirm-category-delete');
    }

    public function render()
    {
        $categories = Category::query()
            ->withCount('questions')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.manage-categories', compact('categories'));
    }
}
