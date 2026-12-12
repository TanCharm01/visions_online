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
