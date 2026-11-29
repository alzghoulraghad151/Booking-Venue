<dialog id="management-edit-dialog" class="management-dialog" aria-labelledby="management-edit-title">
    <header class="management-dialog-header">
        <h2 id="management-edit-title">{{ __('Edit') }}</h2>
        <button type="button" data-dialog-close aria-label="{{ __('Close form window') }}" autofocus>×</button>
    </header>
    <div class="management-dialog-body" data-edit-body aria-busy="false"></div>
</dialog>
{{-- Delete / confirm prompts use the shared convene-dialog.js --}}
