@extends('layouts.public', [
    'title' => __('coordinators.guest.title', ['property' => $file['property']]),
    'description' => __('coordinators.guest.purpose', ['agent' => $file['agent']['name']]),
    'canonical' => route('shared-files.show', ['share' => $file['id']]),
    'noindex' => true,
])

@section('content')
<div class="mx-auto max-w-2xl space-y-6 px-4 py-8">
    <header class="space-y-2">
        <p class="text-base text-muted-foreground">{{ __('coordinators.guest.hello', ['name' => $file['coordinator']]) }}</p>
        <h1 class="text-2xl font-semibold">{{ $file['property'] }}@if ($file['city']), {{ $file['city'] }}@endif</h1>
        <p class="inline-flex rounded-reos-pill bg-reos-tone-info-bg px-3 py-1 text-base font-semibold text-reos-tone-info-fg">{{ __('deals.stages.'.$file['stage']) }}</p>
        <p class="text-base">{{ __('coordinators.guest.purpose', ['agent' => $file['agent']['name']]) }}</p>
    </header>

    @if ($file['dates'] !== null)
        <section aria-labelledby="key-dates" class="space-y-3 rounded-reos-lg border border-border bg-card p-5">
            <h2 id="key-dates" class="text-lg font-semibold">{{ __('coordinators.share.parts.dates') }}</h2>
            @if ($file['dates'] === [])
                <p class="text-base text-muted-foreground">{{ __('portal.noDates') }}</p>
            @else
                <ol class="space-y-2">
                    @foreach ($file['dates'] as $date)
                        <li class="flex flex-wrap justify-between gap-2 text-base">
                            <span @class(['line-through text-muted-foreground' => $date['done']])>{{ $date['label'] }}</span>
                            <time datetime="{{ $date['due_on'] }}" class="font-medium">{{ \Carbon\CarbonImmutable::parse($date['due_on'])->locale($file['locale'])->isoFormat('ddd, MMM D') }}</time>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif

    @if ($file['documents'] !== null)
        <section aria-labelledby="documents" class="space-y-3 rounded-reos-lg border border-border bg-card p-5">
            <h2 id="documents" class="text-lg font-semibold">{{ __('coordinators.share.parts.documents') }}</h2>
            <ul class="space-y-2">
                @foreach ($file['documents'] as $document)
                    <li class="flex flex-wrap justify-between gap-2 text-base">
                        <span>{{ $document['name'] }}</span>
                        <span @class(['font-semibold text-reos-tone-warning-fg' => $document['status'] === 'missing', 'text-muted-foreground' => $document['status'] !== 'missing'])>{{ __('deals.fileStatus.'.$document['status']) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($file['parties'] !== null)
        <section aria-labelledby="parties" class="space-y-3 rounded-reos-lg border border-border bg-card p-5">
            <h2 id="parties" class="text-lg font-semibold">{{ __('coordinators.share.parts.parties') }}</h2>
            <ul class="space-y-2">
                @foreach ($file['parties'] as $party)
                    <li class="text-base"><span class="font-medium">{{ $party['name'] }}</span> · {{ $party['role'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="agent" class="space-y-3 rounded-reos-lg border border-border bg-card p-5">
        <h2 id="agent" class="text-lg font-semibold">{{ __('coordinators.guest.agent') }}</h2>
        <p class="text-base font-semibold">{{ $file['agent']['name'] }}</p>
        <a href="mailto:{{ $file['agent']['email'] }}" class="inline-flex min-h-12 items-center rounded-reos-md border border-border px-5 text-base font-semibold">{{ __('coordinators.guest.email', ['agent' => $file['agent']['name']]) }}</a>
    </section>

    <footer class="space-y-2 border-t border-border pt-4 text-sm text-muted-foreground">
        <p>{{ __('coordinators.guest.private') }}</p>
        <p>{{ __('coordinators.guest.join') }}</p>
    </footer>
</div>
@endsection
