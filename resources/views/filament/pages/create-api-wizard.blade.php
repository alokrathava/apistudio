<x-filament-panels::page>

    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-700 dark:bg-blue-900/20">
        <p class="text-sm font-medium text-blue-800 dark:text-blue-200">
            This wizard guides you from idea to a working API in a few steps. Each step has helpful hints — just fill in the details and click <strong>Next</strong>.
        </p>
    </div>

    <form wire:submit.prevent="create">
        {{ $this->form }}
    </form>

    <x-filament-actions::modals />

</x-filament-panels::page>
