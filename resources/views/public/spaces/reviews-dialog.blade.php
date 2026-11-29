<dialog class="site-dialog space-reviews-dialog" aria-labelledby="all-reviews-heading">
    <header class="site-dialog__header">
        <h2 id="all-reviews-heading">{{ __('All reviews') }}</h2>
        <form method="dialog">
            <button type="submit" class="site-dialog__close" aria-label="{{ __('Close reviews') }}" autofocus>×</button>
        </form>
    </header>
    <div class="site-dialog__body">
        @foreach ($reviews as $review)
            <article>
                <div class="space-review__byline">
                    <strong>{{ $review->booking?->customer?->name ?? 'Guest' }}</strong>
                    <span class="space-review__stars" role="img" aria-label="{{ $review->rating }} out of 5 stars">
                        @for ($star = 1; $star <= 5; $star++)
                            <span aria-hidden="true" @class(['space-review__star--filled' => $star <= $review->rating])>★</span>
                        @endfor
                    </span>
                </div>
                @if (filled($review->comment))
                    <p>{{ $review->comment }}</p>
                @endif
            </article>
        @endforeach
    </div>
</dialog>
