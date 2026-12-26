{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/pages/become.blade.php
    AI Contribution: 55% AI-Assisted | 45% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade page structure and layout markup.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
        and repeat payments, weak password rules, unguarded uploads, and settings that only
        worked on localhost, not on the school server). I found these by auditing and stress-
        testing the site, and they were fixed in the security-hardening and stress-test commits.

    Independent Contribution:
      - What: I specified and drove the business content: the client's onboarding offer, the
        privacy policy and terms wording, and the cancellation policy. I also reviewed, tested
        and debugged this file by hand before each commit.
      - Why: these decisions affect real customers' money, accounts and data, so they had to
        come from me (client alignment, security hardening and production reliability), not from
        a generated default.
--}}
{{-- Become a stylist (prototype "Become a provider"): benefits, the application form, and its status. --}}
@php
    $status = $latest?->status;
    $pending = $status === \App\Enums\ApplicationStatus::Pending;
    $canApply = $user?->isCustomer() && ! $pending && $status !== \App\Enums\ApplicationStatus::Approved;
    $oldCats = old('categories', []);
@endphp
<x-layouts.store title="Become a Visions stylist" nav="become">
    <main class="wrap">
        @if (session('applied') || $pending)
            <div class="done">
                <div class="tick"><x-icon name="check" /></div>
                <span class="eyebrow">Application received</span>
                <h1 style="margin-top:10px">Thank you, {{ strtok($latest->owner_name, ' ') }}.</h1>
                <p class="muted" style="font-size:18px;margin-bottom:28px">The Visions team will review your application for <b>{{ $latest->business_name }}</b> and email {{ $latest->email }} with the decision.</p>
                <div class="cta" style="justify-content:center"><a class="btn ghost" href="{{ route('home') }}">Back to home</a></div>
            </div>
        @else
            <div class="pg-h">
                <div class="crumbs"><a href="{{ route('home') }}">Home</a><span>/</span><span>Become a provider</span></div>
                <h1>Become a Visions stylist</h1>
                <p class="muted" style="margin-top:12px;max-width:620px">Create your own profile page, show your portfolio, set your prices and hours, and let clients book you at your studio or at their home.</p>
            </div>
            <div class="bnef" style="margin-bottom:46px">
                <div><b>Your own page</b><span class="muted">A profile with services, portfolio, reviews and a live availability calendar.</span></div>
                <div><b>You set the terms</b><span class="muted">Choose studio, house calls or both, your prices, your hours and your days off.</span></div>
                <div><b>Paid through the platform</b><span class="muted">Clients pay online. Visions keeps a {{ config('visions.commission.default_percent') }}% commission and pays you out after each appointment.</span></div>
            </div>

            <div class="cr-g">
                @if ($canApply)
                    <form method="POST" action="{{ route('become.store') }}" enctype="multipart/form-data" data-max-upload-kb="{{ config('visions.uploads.max_request_kb') }}" class="fm" novalidate x-data="{ n: 0 }">
                        @csrf
                        <h3>Tell us about you</h3>
                        @if ($status === \App\Enums\ApplicationStatus::Rejected)
                            <div class="note"><x-icon name="info" /><span>Your last application wasn't approved{{ $latest->decision_note ? ': '.$latest->decision_note : '.' }} You're welcome to apply again.</span></div>
                        @endif

                        <div class="row2">
                            <div class="fg">
                                <label for="b1">Business or stylist name</label>
                                <input id="b1" class="in @error('business_name') err @enderror" name="business_name" maxlength="80" required value="{{ old('business_name') }}" @error('business_name') aria-invalid="true" aria-describedby="business_name-error" @enderror>
                                <x-field-error for="business_name" />
                            </div>
                            <div class="fg">
                                <label for="b2">Your full name</label>
                                <input id="b2" class="in @error('owner_name') err @enderror" name="owner_name" maxlength="80" required autocomplete="name" value="{{ old('owner_name', $user->name) }}">
                                <x-field-error for="owner_name" />
                            </div>
                        </div>
                        <div class="row2">
                            <div class="fg">
                                <label for="b3">Email</label>
                                <input id="b3" class="in @error('email') err @enderror" type="email" name="email" required autocomplete="email" value="{{ old('email', $user->email) }}">
                                <x-field-error for="email" />
                            </div>
                            <div class="fg">
                                <label for="b4">Phone</label>
                                <input id="b4" class="in @error('phone') err @enderror" type="tel" name="phone" required autocomplete="tel" value="{{ old('phone', $user->phone) }}" placeholder="(301) 555-0123">
                                <x-field-error for="phone" />
                            </div>
                        </div>

                        <fieldset style="border:0;padding:0;margin:0">
                            <legend class="lab" style="margin-bottom:8px">Services you offer</legend>
                            <div class="chips">
                                @foreach (config('visions.catalogue.categories') as $c)
                                    <label class="chip-b"><input type="checkbox" class="sr-only" name="categories[]" value="{{ $c }}" @checked(in_array($c, $oldCats, true))>{{ $c }}</label>
                                @endforeach
                            </div>
                            <x-field-error for="categories" />
                        </fieldset>

                        <fieldset style="border:0;padding:0;margin:0">
                            <legend class="lab" style="margin-bottom:8px">Where you work</legend>
                            <div class="chips">
                                <label class="chip-b"><input type="hidden" name="offers_studio" value="0"><input type="checkbox" class="sr-only" name="offers_studio" value="1" @checked(old('offers_studio', '1') === '1')>At my studio</label>
                                <label class="chip-b"><input type="hidden" name="offers_house_call" value="0"><input type="checkbox" class="sr-only" name="offers_house_call" value="1" @checked(old('offers_house_call') === '1')>House calls</label>
                            </div>
                            <x-field-error for="offers_studio" />
                        </fieldset>

                        <div class="fg">
                            <label for="b5">Area</label>
                            <select id="b5" class="sel" name="area">
                                @foreach (config('visions.catalogue.areas') as $a)
                                    <option @selected(old('area') === $a)>{{ $a }}</option>
                                @endforeach
                            </select>
                            <x-field-error for="area" />
                        </div>

                        <div class="fg">
                            <label for="b6">A short bio</label>
                            <textarea id="b6" class="ta @error('bio') err @enderror" name="bio" maxlength="1500" style="min-height:96px" placeholder="Years of experience, specialities, what clients love about you.">{{ old('bio') }}</textarea>
                            <x-field-error for="bio" />
                        </div>

                        <div>
                            <p class="lab" style="margin-bottom:8px">Photos of your work <span class="muted" style="font-weight:400">(up to {{ $maxPhotos }})</span></p>
                            <div class="drop sm">
                                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Upload photos of your work" @change="n = $event.target.files.length">
                                <x-icon name="upload" style="display:block;margin:0 auto" />
                                <p style="font-weight:500" x-text="n ? n + (n === 1 ? ' photo' : ' photos') + ' chosen' : 'Upload photos of your work'">Upload photos of your work</p>
                            </div>
                            @foreach (collect($errors->get('photos*'))->flatten()->unique() as $message)
                                <span class="errt" role="alert" style="display:block;margin-top:8px">{{ $message }}</span>
                            @endforeach
                        </div>

                        <div><button class="btn" type="submit">Submit application</button></div>
                    </form>
                @else
                    <div class="fm">
                        @if (! $user)
                            <h3>Ready to apply?</h3>
                            <p class="muted">Create a free Visions account (or log in), then fill in a short application. It takes about five minutes.</p>
                            <div class="cta"><a class="btn" href="{{ route('register') }}">Create an account</a><a class="btn ghost" href="{{ route('login') }}">Log in</a></div>
                        @elseif ($user->isStylist())
                            <h3>You're already a Visions stylist</h3>
                            <p class="muted">Manage your services, portfolio and bookings from your dashboard.</p>
                            <div class="cta"><a class="btn" href="{{ route('studio.overview') }}">Open my dashboard</a></div>
                        @else
                            <h3>Applications are for client accounts</h3>
                            <p class="muted">Log in with the account you want to use as a stylist to apply.</p>
                        @endif
                    </div>
                @endif

                <aside class="flow">
                    <h3>What happens next</h3>
                    <p style="opacity:.85">The Visions team reviews every application.</p>
                    <ol>
                        <li><span class="n">1</span><div><b>Apply</b><span>Share your details and a few photos.</span></div></li>
                        <li><span class="n">2</span><div><b>We review</b><span>We check your work and details, and email you the decision.</span></div></li>
                        <li><span class="n">3</span><div><b>Set up your page</b><span>Add services, prices, portfolio and availability.</span></div></li>
                        <li><span class="n">4</span><div><b>Start receiving bookings</b><span>Accept requests and get paid after each appointment.</span></div></li>
                    </ol>
                </aside>
            </div>
        @endif
    </main>
</x-layouts.store>
