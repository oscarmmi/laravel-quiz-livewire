<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manage Categories') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-4">
                        <x-text-input
                            wire:model.live.debounce.300ms="search"
                            placeholder="Search categories (e.g. React, Vue, MySQL)..."
                            class="w-full sm:w-1/2"
                        />
                        <x-primary-button wire:click="create" class="justify-center">
                            {{ __('New Category') }}
                        </x-primary-button>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Questions</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Created</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($categories as $category)
                                <tr wire:key="category-{{ $category->id }}">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                        {{ $category->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            {{ $category->questions_count }} {{ Str::plural('question', $category->questions_count) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $category->created_at?->format('Y-m-d') ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                        <button
                                            wire:click="edit({{ $category->id }})"
                                            class="text-indigo-600 hover:text-indigo-900 font-semibold focus:outline-none focus:underline transition duration-150 ease-in-out"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            x-data
                                            x-on:click="$dispatch('open-delete-category-modal', { id: {{ $category->id }}, name: '{{ addslashes($category->name) }}', questionsCount: {{ $category->questions_count }} })"
                                            class="text-red-600 hover:text-red-900 font-semibold focus:outline-none focus:underline transition duration-150 ease-in-out"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                                        No categories found. Click <strong>New Category</strong> to create your first topic (e.g. React, Vue, MySQL).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if($categories->hasPages())
                        <div class="p-4 border-t border-gray-200">
                            {{ $categories->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Create / Edit Category Modal -->
    <x-modal name="category-form" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-medium text-gray-900">
                {{ $categoryId ? __('Edit Category') : __('Create Category') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('Group your technical interview questions by topic (e.g. React, Vue, MySQL, JavaScript).') }}
            </p>

            <div class="mt-6">
                <x-input-label for="category-name" :value="__('Category Name')" />
                <x-text-input
                    wire:model="name"
                    id="category-name"
                    type="text"
                    class="mt-1 block w-full"
                    placeholder="e.g. React"
                    required
                    autofocus
                />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button type="button" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-primary-button class="ms-3">
                    {{ $categoryId ? __('Update') : __('Save') }}
                </x-primary-button>
            </div>
        </form>
    </x-modal>

    <!-- Delete Confirmation Modal -->
    <div
        x-data="{
            deleteId: null,
            deleteName: '',
            questionsCount: 0
        }"
        @open-delete-category-modal.window="
            deleteId = $event.detail.id;
            deleteName = $event.detail.name;
            questionsCount = $event.detail.questionsCount;
            $dispatch('open-modal', 'confirm-category-delete');
        "
    >
        <x-modal name="confirm-category-delete" focusable>
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    {{ __('Delete Category') }}
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    Are you sure you want to delete <strong class="text-gray-900" x-text="deleteName"></strong>?
                    <span x-show="questionsCount > 0" style="display: none;">
                        Its <strong x-text="questionsCount"></strong> associated question(s) will not be deleted, only unlinked from this category.
                    </span>
                </p>

                <div class="mt-6 flex justify-end">
                    <x-secondary-button type="button" x-on:click="$dispatch('close')">
                        {{ __('Cancel') }}
                    </x-secondary-button>

                    <x-danger-button
                        type="button"
                        x-on:click="$wire.delete(deleteId)"
                        class="ms-3"
                    >
                        {{ __('Delete Category') }}
                    </x-danger-button>
                </div>
            </div>
        </x-modal>
    </div>
</div>
