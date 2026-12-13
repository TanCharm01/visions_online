{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/payments/create.blade.php
    AI Contribution: 60% AI-Assisted | 40% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade form markup, error display and show/hide password
        behaviour.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
        and repeat payments, weak password rules, unguarded uploads, and settings that only
        worked on localhost, not on the school server). I found these by auditing and stress-
        testing the site, and they were fixed in the security-hardening and stress-test commits.

    Independent Contribution:
      - What: I specified and drove the account and payment security policy shown on this page
        (password rules, confirmations, wording) and the issues I found in testing. I also
        reviewed, tested and debugged this file by hand before each commit.
      - Why: these decisions affect real customers' money, accounts and data, so they had to
        come from me (client alignment, security hardening and production reliability), not from
        a generated default.
--}}
{{-- Checkout step 2: payment (prototype "Payment" step). --}}
@php
    $stripe = $gateway === 'stripe';
    $oldOption = old('option', $booking->payment_option);
    $oldMethod = old('method', array_key_first($methods));
    $deadline = $booking->expires_at?->format('g:i a');
@endphp
<x-layouts.store title="Payment" nav="find">
    <main class="wrap" x-data="{ option: @js($oldOption), method: @js($oldMethod), approving: false, sending: false, amounts: { deposit: @js(money($deposit)), full: @js(money($booking->total)) } }">
        <div class="pg-h">
            <div class="crumbs"><a href="{{ route('stylists.show', $booking->stylist) }}">{{ $booking->stylist->business_name }}</a><span>/</span><span>Booking</span></div>
            <h1>Confirm your booking</h1>
        </div>
        <ol class="steps" aria-label="Booking steps" style="list-style:none;padding:0">
            <li class="stp ok"><i>1</i>Your details</li><span class="stl" aria-hidden="true"></span><li class="stp on" aria-current="step"><i>2</i>Payment</li>
        </ol>

        <div class="ct-g">
            <form class="fm" method="POST" action="{{ route('payments.store', $booking) }}" novalidate
                @submit="if (sending) { $event.preventDefault(); return; } if (! {{ $stripe ? 'true' : 'false' }} && method === 'cashapp' && ! approving) { $event.preventDefault(); approving = true; setTimeout(() => { sending = true; $el.submit(); }, 2200); return; } sending = true;">
                @csrf
                <h3>Payment</h3>
                <p class="muted" style="margin-top:-6px">Your time is held until <b style="color:#2A1C15">{{ $deadline }}</b>. Reference {{ $booking->reference }}.</p>

                @if (session('payment_error'))
                    <div class="note" role="alert" style="background:#F8D9D4;border-color:#EBB9B0"><x-icon name="info" /><span>{{ session('payment_error') }}</span></div>
                @endif

                <div role="radiogroup" aria-label="How much to pay now">
                    <input type="hidden" name="option" :value="option" value="{{ $oldOption }}">
                    <button type="button" role="radio" class="opt" :class="{ on: option === 'deposit' }" :aria-checked="(option === 'deposit').toString()" @click="option = 'deposit'">
                        <span class="rd"></span><span><b>Pay booking deposit</b><small>{{ config('visions.pricing.deposit_percent') }}% now. Balance paid to your stylist on the day.</small></span><span class="amt">{{ money($deposit) }}</span>
                    </button>
                    @if (config('visions.pricing.allow_pay_in_full'))
                        <button type="button" role="radio" class="opt" :class="{ on: option === 'full' }" :aria-checked="(option === 'full').toString()" @click="option = 'full'">
                            <span class="rd"></span><span><b>Pay in full</b><small>Nothing more to pay on the day.</small></span><span class="amt">{{ money($booking->total) }}</span>
                        </button>
                    @endif
                </div>

                <input type="hidden" name="method" :value="method" value="{{ $oldMethod }}">
                <div class="tabs" role="tablist" aria-label="Payment method">
                    @foreach ($methods as $key => $label)
                        <button type="button" role="tab" id="pm-{{ $key }}" :class="{ on: method === '{{ $key }}' }" :aria-selected="(method === '{{ $key }}').toString()" @click="method = '{{ $key }}'">
                            <x-icon :name="$key === 'card' ? 'card' : 'phone'" size="20" />{{ $label }}
                        </button>
                    @endforeach
                </div>

                @if ($stripe)
                    <div x-show="method === 'card'" role="tabpanel" aria-labelledby="pm-card">
                        <p class="muted">You'll enter your card on Stripe's secure page. Apple Pay and Google Pay appear there on supported devices. Visions never sees or stores your card number.</p>
                    </div>
                    <div x-show="method === 'cashapp'" role="tabpanel" aria-labelledby="pm-cashapp" style="display:none">
                        <p class="muted">Pay from your Cash App balance or linked card. You'll scan a QR code (or be sent to Cash App on your phone) on Stripe's secure page, then approve in the app.</p>
                    </div>
                @else
                    <div x-show="method === 'card'" role="tabpanel" aria-labelledby="pm-card" style="display:grid;gap:16px">
                        <div class="fg">
                            <label for="cn1">Name on card</label>
                            <input id="cn1" name="card_name" class="in @error('card_name') err @enderror" autocomplete="cc-name" value="{{ old('card_name', $booking->contact_name) }}">
                            <x-field-error for="card_name" />
                        </div>
                        <div class="fg">
                            <label for="cn2">Card number</label>
                            <input id="cn2" name="card_number" class="in @error('card_number') err @enderror" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242">
                            <x-field-error for="card_number" />
                        </div>
                        <div class="row2">
                            <div class="fg">
                                <label for="cn3">Expiry</label>
                                <input id="cn3" name="card_expiry" class="in @error('card_expiry') err @enderror" autocomplete="cc-exp" placeholder="MM / YY">
                                <x-field-error for="card_expiry" />
                            </div>
                            <div class="fg">
                                <label for="cn4">Security code</label>
                                <input id="cn4" name="card_cvc" class="in @error('card_cvc') err @enderror" inputmode="numeric" autocomplete="cc-csc" placeholder="123">
                                <x-field-error for="card_cvc" />
                            </div>
                        </div>
                        <p class="muted" style="font-size:14px">Demo mode: use any test card, for example 4242 4242 4242 4242. Nothing is charged or stored.</p>
                    </div>
                    <div x-show="method === 'cashapp'" role="tabpanel" aria-labelledby="pm-cashapp" style="display:none">
                        <div class="fg">
                            <label for="ct">Your $Cashtag</label>
                            <input id="ct" name="cashtag" class="in @error('cashtag') err @enderror" placeholder="$AmaMensah" value="{{ old('cashtag') }}">
                            <x-field-error for="cashtag" />
                        </div>
                        <p class="muted" style="font-size:14px;margin-top:10px">You'll get a request in Cash App to approve. Simulated in demo mode.</p>
                    </div>
                @endif

                <div class="note"><x-icon name="info" /><span>Your payment is held by the platform and released to {{ $booking->stylist->business_name }} after your appointment. Free cancellation until your appointment starts, with a full refund (<a class="link" href="{{ route('terms') }}#cancelling">cancellation policy</a>).</span></div>

                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <a class="btn ghost" href="{{ route('account') }}">Pay later</a>
                    <button class="btn" type="submit" :disabled="approving || sending">
                        {{ $stripe ? 'Continue to secure payment' : 'Pay' }} <span x-text="amounts[option]">{{ money($oldOption === 'full' ? $booking->total : $deposit) }}</span>
                    </button>
                </div>
                <p class="lock"><x-icon name="lock" size="16" />{{ $stripe ? 'Secure payment by Stripe' : 'Simulated payment · no money is moved' }}</p>

                @unless ($stripe)
                    <template x-teleport="body">
                        <div class="ov" role="dialog" aria-modal="true" aria-label="Waiting for Cash App" x-show="approving" style="display:none">
                            <div class="mod" style="text-align:center;max-width:440px">
                                <div class="spinr" aria-hidden="true"></div>
                                <h3>Approve in Cash App</h3>
                                <p class="muted">We sent a request for <span x-text="amounts[option]"></span> to your Cash App. Simulated: approving automatically…</p>
                            </div>
                        </div>
                    </template>
                @endunless
            </form>

            @component('bookings.partials.booking-summary', ['booking' => $booking])
                <div class="sr"><span>Due today</span><b x-text="amounts[option]">{{ money($oldOption === 'full' ? $booking->total : $deposit) }}</b></div>
            @endcomponent
        </div>
    </main>
</x-layouts.store>
