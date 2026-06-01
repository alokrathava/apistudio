<x-filament-panels::page>

    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-700 dark:bg-blue-900/20">
        <p class="text-sm text-blue-800 dark:text-blue-200">
            Fill in the details for your new Data Model. Once saved, it will immediately appear in the API Docs and Test Console of the workspace.
        </p>
    </div>

    {{ $this->form }}

    <div class="mt-4 flex items-center gap-3">
        @foreach ($this->getFormActions() as $action)
            {{ $action }}
        @endforeach
    </div>

    <x-filament-actions::modals />

</x-filament-panels::page>
