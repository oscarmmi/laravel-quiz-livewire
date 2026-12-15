<footer class="bg-white shadow mt-auto">
    <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center text-sm text-gray-500">
            <div>
                &copy; {{ date('Y') }} {{ config('app.name', 'Quiz System') }}. All rights reserved.
            </div>
            <div class="flex items-center gap-2">
                <x-application-logo class="h-5 w-5" />
                <span>{{ config('app.name', 'Quiz System') }}</span>
            </div>
        </div>
    </div>
</footer>