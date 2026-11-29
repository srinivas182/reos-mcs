import { Link } from '@inertiajs/react';
import { ChevronRight, LifeBuoy, Search } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState } from '@/components/empty-state';
import { openReportProblem } from '@/components/problems/report-problem';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { HelpArticle, HelpBlock, HelpRun, HelpSummary } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';

/**
 * The help centre (B20.2a): search, the role's articles first, then the
 * rest; "Report a problem" when nothing answers it.
 */
export function HelpIndex({
    query,
    results,
    mine,
    others,
    href,
    onSearch,
}: {
    query: string;
    results: HelpSummary[] | null;
    mine: HelpSummary[];
    others: HelpSummary[];
    href: (slug: string) => string;
    onSearch: (query: string) => void;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [text, setText] = useState(query);

    return (
        <div className="space-y-6">
            <form
                role="search"
                className="flex max-w-2xl flex-wrap items-end gap-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    onSearch(text.trim());
                }}
            >
                <div className="min-w-0 flex-1 space-y-1">
                    <label
                        htmlFor={`${id}-q`}
                        className="block text-base font-medium"
                    >
                        {t('help.search')}
                    </label>
                    <Input
                        id={`${id}-q`}
                        type="search"
                        value={text}
                        maxLength={100}
                        placeholder={t('help.searchHint')}
                        onChange={(e) => setText(e.target.value)}
                    />
                </div>
                <Button type="submit">
                    <Search aria-hidden />
                    {t('help.searchButton')}
                </Button>
            </form>

            {results !== null ? (
                <section className={card} aria-labelledby={`${id}-results`}>
                    <h2 id={`${id}-results`} className="text-lg font-semibold">
                        {t('help.resultsFor', { query })}
                    </h2>
                    {results.length === 0 ? (
                        <EmptyState
                            icon={Search}
                            title={t('help.noResults')}
                            description={t('help.noResultsHint')}
                        />
                    ) : (
                        <ArticleList articles={results} href={href} />
                    )}
                </section>
            ) : null}

            <section className={card} aria-labelledby={`${id}-mine`}>
                <h2 id={`${id}-mine`} className="text-lg font-semibold">
                    {t('help.forYou')}
                </h2>
                <ArticleList articles={mine} href={href} />
            </section>

            {others.length > 0 ? (
                <section className={card} aria-labelledby={`${id}-others`}>
                    <h2 id={`${id}-others`} className="text-lg font-semibold">
                        {t('help.everything')}
                    </h2>
                    <ArticleList articles={others} href={href} />
                </section>
            ) : null}

            <StillStuck />
        </div>
    );
}

function ArticleList({
    articles,
    href,
}: {
    articles: HelpSummary[];
    href: (slug: string) => string;
}) {
    return (
        <ul className="divide-y divide-border">
            {articles.map((a) => (
                <li key={a.slug}>
                    <Link
                        href={href(a.slug)}
                        className="flex min-h-12 items-center gap-4 rounded-reos-md py-3 hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <span className="min-w-0 flex-1 space-y-1">
                            <span className="block font-semibold">
                                {a.title}
                            </span>
                            <span className="block text-body text-muted-foreground">
                                {a.summary}
                            </span>
                        </span>
                        <ChevronRight
                            aria-hidden
                            className="size-5 shrink-0 text-muted-foreground"
                        />
                    </Link>
                </li>
            ))}
        </ul>
    );
}

/** One article: its text, related articles, and "Report a problem". */
export function HelpArticleView({
    article,
    href,
}: {
    article: HelpArticle;
    href: (slug: string) => string;
}) {
    const { t } = useTranslation();

    return (
        <div className="space-y-6">
            <article className="max-w-prose space-y-4 text-base leading-relaxed">
                {article.blocks.map((block, i) => (
                    <Block key={i} block={block} />
                ))}
            </article>
            {article.related.length > 0 ? (
                <section className={card} aria-labelledby="help-related">
                    <h2 id="help-related" className="text-lg font-semibold">
                        {t('help.related')}
                    </h2>
                    <ArticleList articles={article.related} href={href} />
                </section>
            ) : null}
            <StillStuck />
        </div>
    );
}

function Block({ block }: { block: HelpBlock }) {
    if (block.type === 'heading') {
        return <h2 className="pt-2 text-lg font-semibold">{block.text}</h2>;
    }
    if (block.type === 'paragraph') {
        return (
            <p>
                <Runs runs={block.runs} />
            </p>
        );
    }
    const List = block.ordered ? 'ol' : 'ul';

    return (
        <List
            className={
                block.ordered
                    ? 'list-decimal space-y-2 pl-6'
                    : 'list-disc space-y-2 pl-6'
            }
        >
            {block.items.map((runs, i) => (
                <li key={i}>
                    <Runs runs={runs} />
                </li>
            ))}
        </List>
    );
}

function Runs({ runs }: { runs: HelpRun[] }) {
    return (
        <>
            {runs.map((run, i) =>
                run.bold ? (
                    <strong key={i} className="font-semibold">
                        {run.text}
                    </strong>
                ) : (
                    <span key={i}>{run.text}</span>
                ),
            )}
        </>
    );
}

function StillStuck() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center gap-4 rounded-reos-lg bg-muted p-5">
            <LifeBuoy aria-hidden className="size-6 shrink-0" />
            <p className="min-w-0 flex-1">{t('help.stillStuck')}</p>
            <Button variant="outline" onClick={openReportProblem}>
                {t('problems.menu')}
            </Button>
        </div>
    );
}
