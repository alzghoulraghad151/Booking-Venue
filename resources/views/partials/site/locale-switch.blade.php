<form method="POST" action="{{ route('locale.update', ['locale' => app()->isLocale('ar') ? 'en' : 'ar']) }}">
    @csrf
    <button class="{{ $localeSwitchClass ?? 'site-link' }}" type="submit" lang="{{ app()->isLocale('ar') ? 'en' : 'ar' }}">
        {{ app()->isLocale('ar') ? 'English' : 'العربية' }}
    </button>
</form>
