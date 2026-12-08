{{-- On a completed booking: the client's review, or the form to write one. --}}
@if ($booking->review)
    <div class="panel" style="text-align:left;margin:0 0 26px">
        <h3 style="margin-bottom:6px">Your review</h3>
        <div class="stars" role="img" aria-label="{{ $booking->review->rating }} out of 5 stars">{{ str_repeat('★', $booking->review->rating) }}<span style="opacity:.25">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></div>
        <p class="serif" style="font-size:21px;margin:8px 0 0;line-height:1.3">{{ $booking->review->body }}</p>
    </div>
@elsecan('review', $booking)
    <form method="POST" action="{{ route('bookings.review', $booking) }}" id="review" class="panel" style="text-align:left;margin:0 0 26px;display:grid;gap:14px"
          x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0 }" novalidate>
        @csrf
        <div>
            <h3 style="margin-bottom:4px">How was your visit?</h3>
            <p class="muted">Your review helps other clients choose {{ $booking->stylist->business_name }}.</p>
        </div>
        <fieldset style="border:0;padding:0;margin:0">
            <legend class="lab" style="margin-bottom:6px">Your rating</legend>
            <div class="rate" @mouseleave="hover = 0">
                @foreach ([1, 2, 3, 4, 5] as $n)
                    <label @mouseenter="hover = {{ $n }}" :class="(hover || rating) >= {{ $n }} ? 'on' : ''">
                        <input type="radio" name="rating" value="{{ $n }}" x-model.number="rating" class="sr-only" @checked((int) old('rating') === $n)>
                        <span aria-hidden="true">★</span><span class="sr-only">{{ $n }} {{ Str::plural('star', $n) }}</span>
                    </label>
                @endforeach
            </div>
            <x-field-error for="rating" />
        </fieldset>
        <div class="fg">
            <label for="rv-body">Your review</label>
            <textarea id="rv-body" class="ta @error('body') err @enderror" name="body" maxlength="1000" style="min-height:100px" placeholder="What did you love? How long did it last?" @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
            <x-field-error for="body" />
        </div>
        <div><button class="btn" type="submit">Post review</button></div>
    </form>
@endif
