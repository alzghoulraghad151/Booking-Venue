@php
    $targetLocale = app()->isLocale('ar') ? 'en' : 'ar';
    $languageName = $targetLocale === 'en' ? 'English' : 'العربية';
    $compactLocaleSwitch = $compactLocaleSwitch ?? false;
@endphp
<form method="POST" action="{{ route('locale.update', ['locale' => $targetLocale]) }}">
    @csrf
    <button class="{{ $localeSwitchClass ?? 'site-link' }}" type="submit" lang="{{ $targetLocale }}"
            @if ($compactLocaleSwitch) aria-label="{{ $languageName }}" @endif>
        {{ $compactLocaleSwitch ? ($targetLocale === 'en' ? 'EN' : 'عر') : $languageName }}
    </button>
</form>
