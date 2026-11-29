<div {{ $attributes->class('admin-title-row') }}>
    {{ $slot }}
    {{ $actions ?? '' }}
    @include('partials.site.locale-switch', ['localeSwitchClass' => 'admin-locale-switch', 'compactLocaleSwitch' => true])
</div>
