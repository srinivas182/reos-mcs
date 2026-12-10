{{--
    The page's own words as plain HTML (S22, A22.6) for crawlers and answer
    engines that don't run scripts. People with scripts on see the same words
    in the page itself; this is the same content, not extra text.
--}}
<noscript>
    <main>
        @foreach ($meta['sections'] as $index => $section)
            <section>
                @if ($section['heading'] !== '')
                    @if ($index === 0)
                        <h1>{{ $section['heading'] }}</h1>
                    @else
                        <h2>{{ $section['heading'] }}</h2>
                    @endif
                @endif
                @foreach ($section['lines'] as $line)
                    <p>{{ $line }}</p>
                @endforeach
                @if ($section['links'] !== [])
                    <ul>
                        @foreach ($section['links'] as $link)
                            <li><a href="{{ $link['href'] }}">{{ $link['text'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </main>
</noscript>
