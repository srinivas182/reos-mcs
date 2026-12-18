{{--
    A plain error page in RealPod's look (S23.8, B170): what happened in
    plain words, and a way back. Server-rendered, so it works when the app
    can't load.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("errorPages.{$code}.title") }} · RealPod</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-background font-sans text-foreground antialiased">
    @if (\App\Support\Preview::on())
        <section aria-label="{{ __('preview.label') }}" class="bg-reos-tone-info-bg px-4 py-2 text-reos-tone-info-fg md:px-8">
            <p><span class="font-semibold">{{ __('preview.title') }}</span> {{ __('preview.text', ['code' => \App\Support\Preview::code()]) }}</p>
        </section>
    @endif
    <main id="main" class="mx-auto flex min-h-[70vh] max-w-xl flex-col justify-center gap-6 px-6 py-16">
        <p class="text-base font-semibold text-muted-foreground">RealPod · {{ $code }}</p>
        <h1 class="text-3xl font-semibold">{{ __("errorPages.{$code}.title") }}</h1>
        <p class="text-lg text-muted-foreground">{{ __("errorPages.{$code}.body") }}</p>
        <div class="flex flex-wrap gap-3">
            <a href="{{ auth()->check() ? url('/dashboard') : url('/') }}" class="inline-flex min-h-12 items-center rounded-reos-md bg-primary px-5 text-base font-semibold text-primary-foreground">
                {{ auth()->check() ? __('errorPages.dashboard') : __('errorPages.home') }}
            </a>
            <a href="{{ url()->previous() }}" class="inline-flex min-h-12 items-center rounded-reos-md border border-border bg-card px-5 text-base font-semibold">
                {{ __('errorPages.back') }}
            </a>
        </div>
    </main>
</body>
</html>
