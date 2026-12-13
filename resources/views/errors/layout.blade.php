{{--
    CS442 Task 1.4 - AI Declaration
    File: resources/views/errors/layout.blade.php
    AI Contribution: 65% AI-Assisted | 35% Independent Work

    AI-Assisted Sections:
      - What: AI generated the Blade markup, loops, conditionals and Livewire/Alpine bindings
        that turn my prototype screen into a working view.
      - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
        own designs, prototype and written prompts, so that I could spend my time on the
        business rules, design and testing.
      - Implications: the first AI drafts handled the expected path well but missed some edge
        cases (tampered or non-scalar input, double submits, missing ownership checks), so every
        change was reviewed, run against the Pest test suite and tested by hand in the browser
        before it was committed.

    Independent Contribution:
      - What: I specified and drove the UI/UX design, page structure, copy, icons and brand
        look, all from my HTML prototype. I also reviewed, tested and debugged this file by hand
        before each commit.
      - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
        that I understand, can defend and can maintain every part of the code I submit.
--}}
{{--
    Error pages. Deliberately standalone: no database, session or sign-in lookups, so it
    still renders when those are what failed. Never shows exception details.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ config('visions.brand.name', 'Visions Braid Bar') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body style="min-height:100vh;display:grid;place-items:center;background:#FBF6F0">
    <main class="wrap" style="max-width:560px;text-align:center;padding:48px 20px">
        <div style="margin-bottom:28px"><a href="{{ url('/') }}" style="font-family:'Pinyon Script',cursive;font-size:48px;color:#C2553A;text-decoration:none">Visions</a></div>
        <div class="eyebrow" style="display:block">Error {{ $code }}</div>
        <h1 style="margin:12px 0 14px;font-family:'Cormorant Garamond',serif;font-size:44px;font-weight:600;line-height:1.1;color:#2A1C15">{{ $title }}</h1>
        <p class="muted" style="font-size:18px;margin-bottom:28px">{{ $message }}</p>
        <div class="cta" style="justify-content:center;gap:12px;display:flex;flex-wrap:wrap">
            <a class="btn" href="{{ url('/') }}">Back to home</a>
        </div>
    </main>
</body>
</html>
