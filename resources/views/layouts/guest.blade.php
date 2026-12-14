<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'المراسلات الإلكترونية' }} — {{ \App\Models\Setting::get('university_name_ar') }}</title>
    @if ($fav = \App\Models\Setting::logoUrl()) <link rel="icon" type="image/png" href="{{ $fav }}"> @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
    {{ $slot }}
</body>
</html>
