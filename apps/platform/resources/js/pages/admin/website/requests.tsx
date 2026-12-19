import { Head, Link, router } from '@inertiajs/react';
import { Inbox, Mail } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { WebsiteTabs } from '@/components/site/website-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { timeAgo } from '@/lib/time-ago';
import { cn } from '@/lib/utils';
import { index, update } from '@/routes/website/requests';

type Status = 'new' | 'replied' | 'closed';
type Topic = 'demo' | 'question' | 'partner';
type Audience =
    | 'candidates'
    | 'agents'
    | 'brokerages'
    | 'schools'
    | 'associations'
    | 'service-providers';

type Request = {
    id: number;
    topic: Topic;
    name: string;
    email: string;
    phone: string | null;
    organisation: string | null;
    audience: Audience | null;
    message: string;
    locale: 'en' | 'es';
    status: Status;
    note: string | null;
    handler: string | null;
    created_at: string;
};

const STATUSES: Status[] = ['new', 'replied', 'closed'];

/**
 * Website requests (S22, A22.3; super admin): contact and demo requests from
 * realpod.app/contact, worked from new to replied to closed, with a note.
 */
export default function WebsiteRequests({
    status,
    counts,
    requests,
}: {
    status: Status;
    counts: Record<Status, number>;
    requests: Request[];
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('website.requests.title')} />
            <div className="space-y-6 px-4 py-6 md:px-8">
                <PageHeader
                    title={t('website.requests.title')}
                    description={t('website.requests.purpose')}
                />
                <WebsiteTabs current="requests" newRequests={counts.new} />
                <div
                    role="group"
                    aria-label={t('website.requests.filter')}
                    className="flex flex-wrap gap-2"
                >
                    {STATUSES.map((s) => (
                        <Link
                            key={s}
                            href={index({ query: { status: s } })}
                            aria-current={s === status ? 'true' : undefined}
                            className={cn(
                                'inline-flex min-h-12 items-center gap-2 rounded-reos-pill border px-4 text-base font-medium',
                                s === status
                                    ? 'border-foreground bg-foreground text-background'
                                    : 'border-border bg-card text-foreground hover:bg-muted',
                            )}
                        >
                            {t(`website.requests.statuses.${s}`)}
                            <span className="text-sm opacity-80">
                                {counts[s]}
                            </span>
                        </Link>
                    ))}
                </div>
                {requests.length === 0 ? (
                    <EmptyState
                        icon={Inbox}
                        title={t('website.requests.emptyTitle')}
                        description={t('website.requests.emptyText')}
                    />
                ) : (
                    <ul className="space-y-4">
                        {requests.map((request) => (
                            <RequestCard key={request.id} request={request} />
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

function RequestCard({ request }: { request: Request }) {
    const { t, i18n } = useTranslation();
    const [status, setStatus] = useState<Status>(request.status);
    const [note, setNote] = useState(request.note ?? '');
    const [busy, setBusy] = useState(false);
    const id = `request-${request.id}`;

    const save = () => {
        setBusy(true);
        router.patch(
            update(request.id).url,
            { status, note },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(t('website.requests.saved')),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <li
            className="space-y-4 rounded-reos-lg border border-border bg-card p-5"
            aria-labelledby={`${id}-name`}
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="space-y-1">
                    <Badge variant="secondary">
                        {t(`website.requests.topics.${request.topic}`)}
                    </Badge>
                    <h2
                        id={`${id}-name`}
                        className="text-lg font-semibold text-foreground"
                    >
                        {request.name}
                        {request.organisation ? (
                            <span className="font-normal text-muted-foreground">
                                {' '}
                                · {request.organisation}
                            </span>
                        ) : null}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {t('website.requests.received', {
                            when: timeAgo(
                                request.created_at,
                                i18n.language,
                            ).toLowerCase(),
                        })}
                        {request.audience
                            ? ` · ${t('website.requests.audience')}: ${t(`site.home.roles.${request.audience}.label`)}`
                            : ''}
                        {' · '}
                        {t('website.requests.language', {
                            language: t(
                                `website.admin.languages.${request.locale}`,
                            ),
                        })}
                    </p>
                </div>
                <Button asChild variant="outline">
                    <a
                        href={`mailto:${request.email}`}
                        aria-label={`${t('website.requests.reply')}, ${request.email}`}
                    >
                        <Mail aria-hidden />
                        {t('website.requests.reply')}
                    </a>
                </Button>
            </div>
            <p className="text-sm text-muted-foreground">
                {request.email}
                {request.phone ? ` · ${request.phone}` : ''}
            </p>
            <p className="rounded-reos-md bg-muted p-4 text-base whitespace-pre-line text-foreground">
                {request.message}
            </p>
            <div className="grid gap-4 md:grid-cols-[12rem_1fr_auto] md:items-end">
                <div className="space-y-1.5">
                    <Label htmlFor={`${id}-status`}>
                        {t('website.requests.status')}
                    </Label>
                    <select
                        id={`${id}-status`}
                        value={status}
                        onChange={(e) => setStatus(e.target.value as Status)}
                        className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base"
                    >
                        {STATUSES.map((s) => (
                            <option key={s} value={s}>
                                {t(`website.requests.statuses.${s}`)}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor={`${id}-note`}>
                        {t('website.requests.note')}
                    </Label>
                    <Textarea
                        id={`${id}-note`}
                        rows={2}
                        maxLength={2000}
                        value={note}
                        onChange={(e) => setNote(e.target.value)}
                    />
                </div>
                <Button onClick={save} disabled={busy}>
                    {t('website.requests.save')}
                </Button>
            </div>
            {request.handler ? (
                <p className="text-sm text-muted-foreground">
                    {t('website.requests.handledBy', { name: request.handler })}
                </p>
            ) : null}
        </li>
    );
}
