{{-- Stylist card (prototype .pcard). `detailed` adds the review count, tagline and "View profile". --}}
@props(['stylist', 'next', 'detailed' => false])
<a href="{{ route('stylists.show', $stylist) }}" {{ $attributes->merge(['class' => 'pcard']) }}>
    <x-art :style-key="$stylist->cover_art" class="cov" :orbs="1" style="position:relative" />
    <x-avatar :name="$stylist->business_name" :colour="$stylist->avatar_colour" />
    <div class="pcard-b">
        <h3>{{ $stylist->business_name }}</h3>
        <div class="rt1">
            <span class="star" aria-hidden="true">★</span><b>{{ $stylist->ratingLabel() }}</b>
            @if ($detailed)<span>({{ $stylist->reviewCountLabel() }})</span>@endif
            <span>· {{ $stylist->area }}</span>
            <span class="sr-only">Rated {{ $stylist->ratingLabel() }} from {{ $stylist->reviewCountLabel() }}.</span>
        </div>
        <div class="badges">
            @if ($stylist->offers_studio)<span class="bdg"><x-icon name="store" />At studio</span>@endif
            @if ($stylist->offers_house_call)<span class="bdg h"><x-icon name="home" />House calls</span>@endif
        </div>
        @if ($detailed)<p class="muted" style="font-size:14.5px">{{ $stylist->tagline }}</p>@endif
        <div class="nxt">Next available {{ $next }}</div>
        @if ($detailed)
            <div style="display:flex;justify-content:space-between;align-items:center">
                <span class="price">From <b>{{ money($stylist->fromPrice()) }}</b></span>
                <span class="btn ghost sm" aria-hidden="true">View profile</span>
            </div>
        @else
            <div class="price">From <b>{{ money($stylist->fromPrice()) }}</b></div>
        @endif
    </div>
</a>
