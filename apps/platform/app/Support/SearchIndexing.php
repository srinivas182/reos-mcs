<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Whether search engines may index this site (ADR 0113).
 *
 * Automatic: only the live site, which is production and not a preview.
 * Previews, staging and developer machines answer robots.txt with
 * `Disallow: /` and send `X-Robots-Tag: noindex, nofollow` on every
 * response, so a demo on the real domain never shows up in search.
 *
 * `REOS_SEARCH_INDEXING=false` keeps a production install out of search
 * too, such as a private production copy. It can only switch indexing off:
 * a preview is never indexed, whatever it says.
 */
final class SearchIndexing
{
    public static function allowed(): bool
    {
        return ! Preview::on() && config('app.env') === 'production' && config('reos.search_indexing') !== false;
    }
}
