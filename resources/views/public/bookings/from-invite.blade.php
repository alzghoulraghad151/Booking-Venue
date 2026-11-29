@extends('layouts.users')

@section('title', __('AI Booking Assistant'))

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Raleway:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/booking-invite.css') }}">
@endpush

@section('content')
@php
    $arabicResult = isset($invitation)
        ? preg_match('/\p{Arabic}/u', $invitation) === 1
        : ($draft['result_language'] ?? old('result_language')) === 'ar';
    $reviewFields = [
        'city' => ['City', 'text'],
        'date' => ['Date', 'date'],
        'start_time' => ['Start time', 'time'],
        'duration_minutes' => ['Duration in minutes', 'number'],
        'in_person_count' => ['Guests in the room', 'number'],
    ];
    $hasDraft = isset($draft) || old('result_language') !== null;
@endphp

<div class="invite-assistant">
    {{-- Step 1 + 2: introduction and the invitation form --}}
    <div class="invite-workspace">
        <section class="invite-intro" aria-labelledby="assistant-heading">
            <p class="invite-label">{{ __('AI Booking Assistant') }}</p>
            <h1 id="assistant-heading">{{ __('Turn a meeting email into a booking draft.') }}</h1>
            <p class="invite-lead">{{ __('booking_invite.intro') }}</p>

            <ol class="invite-steps" role="list">
                <li>
                    <div><strong>{{ __('Paste your email') }}</strong><span>{{ __('A meeting invitation or a short message works.') }}</span></div>
                </li>
                <li>
                    <div><strong>{{ __('Review the details') }}</strong><span>{{ __('Correct anything the assistant missed.') }}</span></div>
                </li>
                <li>
                    <div><strong>{{ __('Find a space') }}</strong><span>{{ __('See options based on the time and in-person guest count.') }}</span></div>
                </li>
            </ol>
        </section>

        <section class="invite-card" aria-labelledby="invite-form-heading">
            <h2 id="invite-form-heading">{{ __('Your meeting invitation') }}</h2>
            <form class="invite-form" method="POST" action="{{ route('bookings.from-invite.analyze') }}">
                @csrf
                <div class="invite-field-heading">
                    <label for="invitation">{{ __('Email or message') }}</label>
                    <button class="invite-textlink" type="button" data-invite-example>{{ __('Try an example') }}</button>
                </div>
                <textarea id="invitation" name="invitation" rows="9" maxlength="6000" dir="auto"
                          placeholder="{{ __('Paste the email subject and message here.') }}" required>{{ old('invitation', $invitation ?? '') }}</textarea>
                @error('invitation')
                    <p class="invite-error" role="alert">{{ $message }}</p>
                @enderror
                @isset($analysisError)
                    <p class="invite-error" role="alert">{{ __('We couldn’t analyze the invitation. Please try again.') }}</p>
                @endisset
                <div class="invite-actions">
                    <button class="invite-primary" type="submit">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2l1.9 5.6L19.5 9.5l-5.6 1.9L12 17l-1.9-5.6L4.5 9.5l5.6-1.9L12 2zm7 11l.9 2.6 2.6.9-2.6.9L19 20l-.9-2.6-2.6-.9 2.6-.9L19 13zM5 14l.7 1.8 1.8.7-1.8.7L5 19l-.7-1.8-1.8-.7 1.8-.7L5 14z"/></svg>
                        <span>{{ __('Analyze invitation') }}</span>
                    </button>
                    @if ($hasDraft)
                        <button class="invite-textlink" type="button" data-invite-review-open aria-controls="invite-review" hidden>{{ __('Edit meeting details') }}</button>
                    @endif
                </div>
            </form>
        </section>
    </div>

    {{-- Step 3: review the extracted details (open by default, collapsed once suggestions are shown) --}}
    @if ($hasDraft)
        <noscript>
            <p><a href="#invite-review">{{ __('Review the extracted details') }}</a></p>
        </noscript>

        <section id="invite-review" class="invite-review"
                 dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}"
                 aria-labelledby="invite-review-heading"
                 @if (isset($suggestions)) data-invite-collapsed @endif>
            <header class="invite-review__header">
                <div>
                    <h2 id="invite-review-heading" tabindex="-1">{{ __('Review meeting details') }}</h2>
                    <p>{{ __('Edit any details before searching for a space.') }}</p>
                </div>
                <button class="invite-close" type="button" data-invite-review-close aria-controls="invite-review"
                        aria-label="{{ __('Close') }}" hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </header>

            <form class="invite-review__form" method="POST" action="{{ route('bookings.from-invite.suggest') }}">
                @csrf
                <input type="hidden" name="result_language" value="{{ $arabicResult ? 'ar' : 'en' }}">
                <div class="invite-field-grid">
                    @foreach ($reviewFields as $field => [$label, $type])
                        <div class="invite-field">
                            <label for="invite-{{ $field }}">{{ __($label) }}</label>
                            <input id="invite-{{ $field }}" name="{{ $field }}" type="{{ $type }}"
                                   value="{{ old($field, $draft[$field] ?? '') }}" required
                                   @if ($type === 'text') dir="auto" maxlength="100" @endif
                                   @if ($type === 'number') min="1" max="{{ $field === 'duration_minutes' ? 1440 : 100000 }}" @endif>
                            @error($field)
                                <p class="invite-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="invite-review__footer">
                    <div class="invite-review__meta">
                        @if (isset($draft['total_attendees'], $draft['remote_count']))
                            <p class="invite-attendees">{{ __('Total attendees') }}: {{ $draft['total_attendees'] }}
                                · {{ __('Remote') }}: {{ $draft['remote_count'] }}</p>
                        @endif
                        @if (! empty($draft['requirements']))
                            <div class="invite-requirements">
                                <strong>{{ __('Requested equipment and services') }}</strong>
                                <ul class="invite-tags">
                                    @foreach ($draft['requirements'] as $requirement)
                                        <li dir="auto">{{ $requirement }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                    <button class="invite-primary" type="submit">{{ __('Find matching spaces') }}</button>
                </div>
            </form>
        </section>
    @endif

    {{-- Step 4: suggested spaces --}}
    @isset($suggestions)
        @php
            // One extra query for all suggested spaces (primary photo first), no controller change needed.
            $suggestions->loadMissing(['images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id')]);
        @endphp
        <section id="invite-results" class="invite-results" aria-labelledby="invite-results-heading"
                 dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}">
            <div class="invite-results__heading">
                <h2 id="invite-results-heading" tabindex="-1">{{ __('Suggested spaces') }}</h2>
                <p>{{ __('Availability is provisional until the venue owner confirms.') }}</p>
            </div>
            <div class="invite-results-grid">
                @forelse ($suggestions as $space)
                    @php($image = $space->images->first())
                    <article class="invite-space">
                        <div class="invite-space__media">
                            @if ($image)
                                <img src="{{ $image->image_url }}" alt="{{ $space->name }}" loading="lazy">
                            @else
                                <span class="invite-space__empty" aria-hidden="true"></span>
                            @endif
                        </div>
                        <div class="invite-space__body">
                            <div>
                                <h3 dir="auto">{{ $space->name }}</h3>
                                <p dir="auto">{{ $space->venue->name }} · {{ $space->venue->address }}</p>
                            </div>
                            <footer>
                                <a class="invite-space__link" href="{{ route('spaces.show', ['space' => $space] + $bookingPrefill) }}">
                                    {{ __('View space') }}
                                </a>
                            </footer>
                        </div>
                    </article>
                @empty
                    <p class="invite-empty">{{ __('No spaces matched. Try changing the date, time, or city.') }}</p>
                @endforelse
            </div>
        </section>
    @endisset
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/booking-invite.js') }}" defer></script>
@endpush