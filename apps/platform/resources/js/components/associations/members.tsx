import { router } from '@inertiajs/react';
import { RefreshCw, Upload, Users } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { postForm, postJson } from '@/lib/content';
import type { ImportPreview, MembersBoard, SyncRun } from './types';

const card = 'space-y-4 rounded-reos-lg border border-border bg-card p-5';
const select =
    'h-12 rounded-reos-md border border-input bg-background px-3 text-base';

function useDate() {
    const { i18n } = useTranslation();

    return (iso: string): string =>
        new Date(iso).toLocaleString(i18n.language, {
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            // Whose clock (S23.13, B308).
            timeZoneName: 'short',
        });
}

function useLabels() {
    const { t } = useTranslation();

    return {
        status: (s: string): string =>
            s === 'suspended'
                ? t('associations.members.statuses.suspended')
                : s === 'dropped'
                  ? t('associations.members.statuses.dropped')
                  : t('associations.members.statuses.active'),
        type: (s: string): string => {
            switch (s) {
                case 'realtor_associate':
                    return t('associations.members.types.realtor_associate');
                case 'affiliate':
                    return t('associations.members.types.affiliate');
                case 'broker':
                    return t('associations.members.types.broker');
                default:
                    return t('associations.members.types.realtor');
            }
        },
    };
}

/**
 * Members (A18.1a, association journey): counts, the last sync with Sync
 * now and CSV import, and the member list with search and status.
 */
export function MembersPanel({
    board,
    filters,
    routes,
    onChanged,
    onFilter,
}: {
    board: MembersBoard;
    filters: { q: string | null; status: string | null };
    routes: { sync: string; import: string; preview: string };
    onChanged: () => void;
    onFilter: (filters: {
        q: string | null;
        status: string | null;
        page?: number;
    }) => void;
}) {
    const { t } = useTranslation();
    const ids = useId();
    const date = useDate();
    const labels = useLabels();
    const [q, setQ] = useState(filters.q ?? '');
    const [file, setFile] = useState<File | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [preview, setPreview] = useState<ImportPreview | null>(null);
    const synced = (r: SyncRun) => t('associations.members.synced', r);
    const run = async (work: () => Promise<{ data: SyncRun }>) => {
        setBusy(true);
        setError(null);
        try {
            const r = await work();
            toast.success(synced(r.data));
            setPreview(null);
            onChanged();
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        } finally {
            setBusy(false);
        }
    };
    const upload = (f: File) => {
        const body = new FormData();
        body.append('file', f);

        return body;
    };
    // A full export drops everyone missing from it, so it's checked first (B20.2b).
    const check = async (f: File) => {
        setBusy(true);
        setError(null);
        try {
            const r = await postForm<{ data: ImportPreview }>(
                routes.preview,
                upload(f),
            );
            setPreview(r.data);
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
        } finally {
            setBusy(false);
        }
    };
    const tiles = [
        [t('associations.members.counts.active'), board.counts.active],
        [t('associations.members.counts.linked'), board.counts.linked],
        [t('associations.members.counts.unlinked'), board.counts.unlinked],
        [t('associations.members.counts.suspended'), board.counts.suspended],
        [t('associations.members.counts.dropped'), board.counts.dropped],
    ] as const;
    const filtered = filters.q !== null || filters.status !== null;

    return (
        <div className="space-y-6">
            <ul className="grid gap-3 sm:grid-cols-5">
                {tiles.map(([label, value]) => (
                    <li
                        key={label}
                        className="rounded-reos-lg border border-border bg-card p-4"
                    >
                        <p className="text-body text-muted-foreground">
                            {label}
                        </p>
                        <p className="text-2xl font-semibold">{value}</p>
                    </li>
                ))}
            </ul>

            <section aria-labelledby={`${ids}-sync`} className={card}>
                <h2
                    id={`${ids}-sync`}
                    className="flex items-center gap-2 text-lg font-semibold"
                >
                    <RefreshCw aria-hidden className="size-5" />
                    {t('associations.members.syncNow')}
                </h2>
                <p className="text-body">
                    {board.last_sync === null
                        ? t('associations.members.never')
                        : board.last_sync.status === 'failed'
                          ? t('associations.members.lastSyncFailed', {
                                error: board.last_sync.error ?? '',
                            })
                          : t('associations.members.lastSync', {
                                ...board.last_sync,
                                date: date(board.last_sync.at),
                            })}
                </p>
                {board.mode === 'simulator' ? (
                    <p className="text-body text-muted-foreground">
                        {t('associations.members.simulated')}
                    </p>
                ) : null}
                <div className="flex flex-wrap items-end gap-4">
                    <Button
                        disabled={busy}
                        onClick={() =>
                            void run(() =>
                                postJson<{ data: SyncRun }>(routes.sync),
                            )
                        }
                    >
                        {t('associations.members.syncNow')}
                    </Button>
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (file === null) {
                                return;
                            }
                            void check(file);
                        }}
                    >
                        <div className="space-y-2">
                            <Label htmlFor={`${ids}-file`}>
                                {t('associations.members.importFile')}
                            </Label>
                            <Input
                                id={`${ids}-file`}
                                type="file"
                                accept=".csv,text/csv"
                                aria-describedby={`${ids}-hint`}
                                onChange={(e) => {
                                    setFile(e.target.files?.[0] ?? null);
                                    setPreview(null);
                                }}
                            />
                        </div>
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={busy || file === null}
                        >
                            <Upload aria-hidden />
                            {t('associations.members.import')}
                        </Button>
                    </form>
                </div>
                {preview !== null && file !== null ? (
                    <section
                        aria-labelledby={`${ids}-preview`}
                        aria-live="polite"
                        className={`space-y-2 rounded-reos-md p-4 text-body ${preview.dropped > 0 ? 'bg-reos-tone-warning-bg text-reos-tone-warning-fg' : 'bg-reos-tone-info-bg text-reos-tone-info-fg'}`}
                    >
                        <h3 id={`${ids}-preview`} className="font-semibold">
                            {t('associations.members.previewTitle')}
                        </h3>
                        <p>
                            {t('associations.members.previewBody', {
                                ...preview,
                                count: preview.total,
                            })}
                        </p>
                        {preview.dropped > 0 ? (
                            <p>
                                {t('associations.members.previewDrops', {
                                    count: preview.dropped,
                                })}
                            </p>
                        ) : null}
                        <div className="mt-3 flex flex-wrap gap-3">
                            <Button
                                disabled={busy}
                                onClick={() =>
                                    void run(() =>
                                        postForm<{ data: SyncRun }>(
                                            routes.import,
                                            upload(file),
                                        ),
                                    )
                                }
                            >
                                {t('associations.members.confirm')}
                            </Button>
                            <Button
                                variant="outline"
                                disabled={busy}
                                onClick={() => setPreview(null)}
                            >
                                {t('associations.members.cancel')}
                            </Button>
                        </div>
                    </section>
                ) : null}
                <p
                    id={`${ids}-hint`}
                    className="text-body text-muted-foreground"
                >
                    {t('associations.members.importHint')}
                </p>
                <InputError message={error ?? undefined} />
            </section>

            <section aria-labelledby={`${ids}-list`} className={card}>
                <h2
                    id={`${ids}-list`}
                    className="flex items-center gap-2 text-lg font-semibold"
                >
                    <Users aria-hidden className="size-5" />
                    {t('associations.members.title')}
                </h2>
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        onFilter({
                            q: q.trim() === '' ? null : q.trim(),
                            status: filters.status,
                        });
                    }}
                >
                    <div className="min-w-64 flex-1 space-y-2">
                        <Label htmlFor={`${ids}-q`}>
                            {t('associations.members.search')}
                        </Label>
                        <Input
                            id={`${ids}-q`}
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${ids}-status`}>
                            {t('associations.members.status')}
                        </Label>
                        <select
                            id={`${ids}-status`}
                            className={select}
                            value={filters.status ?? ''}
                            onChange={(e) =>
                                onFilter({
                                    q: filters.q,
                                    status:
                                        e.target.value === ''
                                            ? null
                                            : e.target.value,
                                })
                            }
                        >
                            <option value="">
                                {t('associations.members.all')}
                            </option>
                            <option value="active">
                                {t('associations.members.statuses.active')}
                            </option>
                            <option value="suspended">
                                {t('associations.members.statuses.suspended')}
                            </option>
                            <option value="dropped">
                                {t('associations.members.statuses.dropped')}
                            </option>
                        </select>
                    </div>
                    <Button type="submit" variant="outline">
                        {t('associations.members.apply')}
                    </Button>
                </form>

                {/* How many matched, and a way back to everyone (S23.15, B373). */}
                {filtered ? (
                    <div className="flex flex-wrap items-center gap-3">
                        <p
                            role="status"
                            className="text-body text-muted-foreground"
                        >
                            {t('associations.members.matches', {
                                count: board.total,
                            })}
                        </p>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setQ('');
                                onFilter({ q: null, status: null });
                            }}
                        >
                            {t('associations.members.clear')}
                        </Button>
                    </div>
                ) : null}
                {board.members.length === 0 ? (
                    filtered ? (
                        <EmptyState
                            icon={Users}
                            title={t('associations.members.noMatch')}
                            description={t('associations.members.noMatchHint')}
                        />
                    ) : (
                        <EmptyState
                            icon={Users}
                            title={t('associations.members.empty')}
                            description={t('associations.members.emptyHint')}
                        />
                    )
                ) : (
                    <ul className="divide-y divide-border">
                        {board.members.map((m) => (
                            <li
                                key={m.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-3"
                            >
                                <div>
                                    <p className="font-medium">{m.name}</p>
                                    <p className="text-body text-muted-foreground">
                                        {[
                                            t('associations.members.nrds', {
                                                id: m.nrds_id,
                                            }),
                                            labels.type(m.member_type),
                                            m.office_name,
                                            m.local_association,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </div>
                                <p className="text-body">
                                    {labels.status(m.status)} ·{' '}
                                    {m.linked
                                        ? t('associations.members.linked')
                                        : t('associations.members.notLinked')}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
                {board.total > 50 ? (
                    <Pager
                        total={board.total}
                        onPage={(page) => onFilter({ ...filters, page })}
                    />
                ) : null}
            </section>
        </div>
    );
}

function Pager({
    total,
    onPage,
}: {
    total: number;
    onPage: (page: number) => void;
}) {
    const { t } = useTranslation();
    const page =
        Number(
            new URLSearchParams(
                typeof window === 'undefined' ? '' : window.location.search,
            ).get('page') ?? '1',
        ) || 1;
    const last = Math.ceil(total / 50);

    return (
        <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-body text-muted-foreground">
                {t('associations.members.showing', {
                    from: (page - 1) * 50 + 1,
                    to: Math.min(total, page * 50),
                    total,
                })}
            </p>
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    disabled={page <= 1}
                    onClick={() => onPage(page - 1)}
                >
                    {t('associations.members.previous')}
                </Button>
                <Button
                    variant="outline"
                    disabled={page >= last}
                    onClick={() => onPage(page + 1)}
                >
                    {t('associations.members.next')}
                </Button>
            </div>
        </div>
    );
}

/** Visits the members page with these filters. */
export function visitMembers(
    url: string,
    filters: { q: string | null; status: string | null; page?: number },
) {
    const query: Record<string, string> = {};
    if (filters.q) query.q = filters.q;
    if (filters.status) query.status = filters.status;
    if (filters.page && filters.page > 1) query.page = String(filters.page);
    router.get(url, query, { preserveState: true });
}
