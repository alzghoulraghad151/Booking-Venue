<dialog id="management-edit-dialog" class="management-dialog" aria-labelledby="management-edit-title">
    <header class="management-dialog-header">
        <x-admin.title-row>
            <h2 id="management-edit-title">{{ __('Edit') }}</h2>
            <x-slot:actions>
                <button type="button" data-dialog-close aria-label="{{ __('Close form window') }}" autofocus>×</button>
            </x-slot:actions>
        </x-admin.title-row>
    </header>
    <div class="management-dialog-body" data-edit-body aria-busy="false"></div>
</dialog>
{{-- Delete / confirm prompts use the shared convene-dialog.js --}}
