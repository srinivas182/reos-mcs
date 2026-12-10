import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { cn } from '@/lib/utils';
import { index as pagesIndex } from '@/routes/website';
import { index as mediaIndex } from '@/routes/website/media';
import { index as postsIndex } from '@/routes/website/posts';
import { index as requestsIndex } from '@/routes/website/requests';

export type WebsiteTab = 'pages' | 'requests' | 'media' | 'posts';

const HREFS: Record<WebsiteTab, string> = {
    pages: pagesIndex().url,
    requests: requestsIndex().url,
    media: mediaIndex().url,
    posts: postsIndex().url,
};

/**
 * The website area's own tabs in the super admin back office (S22): pages,
 * requests (with how many are new), images and the blog.
 */
export function WebsiteTabs({
    current,
    newRequests = 0,
}: {
    current: WebsiteTab;
    newRequests?: number;
}) {
    const { t } = useTranslation();

    return (
        <nav
            aria-label={t('website.admin.title')}
            className="border-b border-border"
        >
            <ul className="-mb-px flex flex-wrap gap-1">
                {(Object.keys(HREFS) as WebsiteTab[]).map((tab) => (
                    <li key={tab}>
                        <Link
                            href={HREFS[tab]}
                            aria-current={tab === current ? 'page' : undefined}
                            className={cn(
                                'inline-flex min-h-12 items-center gap-2 border-b-2 px-4 text-base font-medium',
                                tab === current
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t(`website.nav.${tab}`)}
                            {tab === 'requests' && newRequests > 0 ? (
                                <span className="rounded-reos-pill bg-primary px-2 py-0.5 text-xs font-semibold text-primary-foreground">
                                    {newRequests}
                                </span>
                            ) : null}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
