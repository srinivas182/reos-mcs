@extends('layouts.public', [
    'title' => __('coordinators.guest.expiredTitle'),
    'description' => __('coordinators.guest.expiredBody'),
    'canonical' => route('shared-files.show', ['share' => $share]),
    'noindex' => true,
])

@section('content')
<div class="mx-auto max-w-xl space-y-6 px-4 py-8">
    <header class="space-y-2">
        <h1 class="text-2xl font-semibold">{{ __('coordinators.guest.expiredTitle') }}</h1>
        <p class="text-base">{{ __('coordinators.guest.expiredBody') }}</p>
    </header>

    @if ($sent)
        <p role="status" class="rounded-reos-md bg-reos-tone-success-bg p-4 text-base text-reos-tone-success-fg">{{ __('coordinators.guest.sent') }}</p>
    @endif

    @if ($errors->any())
        <p role="alert" class="rounded-reos-md bg-reos-tone-danger-bg p-4 text-base text-reos-tone-danger-fg">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('shared-files.link', ['share' => $share]) }}" class="space-y-4 rounded-reos-lg border border-border bg-card p-5">
        @csrf
        <div class="space-y-2">
            <label for="email" class="text-base font-medium">{{ __('coordinators.guest.yourEmail') }}</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="255" aria-describedby="email-hint" class="h-12 w-full rounded-reos-md border border-input bg-background px-3 text-base">
            <p id="email-hint" class="text-sm text-muted-foreground">{{ __('coordinators.guest.yourEmailHint') }}</p>
        </div>
        <button type="submit" class="inline-flex min-h-12 items-center rounded-reos-md bg-primary px-5 text-base font-semibold text-primary-foreground">{{ __('coordinators.guest.send') }}</button>
    </form>
</div>
@endsection
