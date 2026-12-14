import { router, usePage } from '@inertiajs/react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import { CatalogueStatusBadge } from '@/components/catalogue-status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { postJson } from '@/lib/content';
import { toolInitials } from '@/lib/tool-initials';
import { cn } from '@/lib/utils';
import { store as startConnection } from '@/routes/api/connections';
import { connect } from '@/routes/connections';
import type { CatalogueItem, ToolConnection } from '@/types';

type Props = {
    tool: CatalogueItem;
    /** This person's account at the tool, when connected. */
    connection?: ToolConnection;
    onManage?: (connection: ToolConnection) => void;
    /** "Notify me", "Join beta" or "Ask my broker". */
    onFollow?: (tool: CatalogueItem) => void;
};

const chip =
    'inline-flex items-center rounded-reos-pill px-2.5 py-0.5 text-sm font-semibold whitespace-nowrap';

/**
 * One tool on Connections (web journey screen 19): its tile, name, type and
 * what it does, a status (Connected, Available, Beta, Coming soon,
 * Temporarily unavailable) and the one thing to do next.
 */
export function ToolCard({ tool, connection, onManage, onFollow }: Props) {
    const { t, i18n } = useTranslation();
    const needsSignIn = connection?.status === 'reconnect_needed';
    // Tools connected with the agent's own API key (Follow Up Boss): a key, not a sign-in page.
    const usesKey = tool.connects_with === 'api_key';
    const [keyOpen, setKeyOpen] = useState(false);

    const status = connection ? (
        <span
            className={cn(
                chip,
                needsSignIn
                    ? 'bg-reos-tone-danger-bg text-reos-tone-danger-fg'
                    : 'bg-reos-tone-success-bg text-reos-tone-success-fg',
            )}
        >
            {needsSignIn
                ? t('connections.web.needsSignIn')
                : t('connections.web.connected')}
        </span>
    ) : (
        <CatalogueStatusBadge status={tool.status} audience="people" />
    );

    const quiet = (text: string) => (
        <span className="text-sm text-muted-foreground">{text}</span>
    );

    const action = (() => {
        if (connection && needsSignIn) {
            return (
                <Button asChild>
                    <a href={connect(tool.id).url}>
                        {t('connections.state.reconnect')}
                    </a>
                </Button>
            );
        }

        if (connection) {
            return (
                <Button
                    variant="outline"
                    onClick={() => onManage?.(connection)}
                    aria-label={t('connections.web.manageTool', {
                        tool: tool.name,
                    })}
                >
                    {t('connections.web.manage')}
                </Button>
            );
        }

        if (tool.action === 'connect') {
            // Tools the brokerage owns are connected once, for every agent.
            if (tool.accounts === 'tenant') {
                return quiet(t('connections.web.brokerage'));
            }

            if (usesKey) {
                return keyOpen ? null : (
                    <Button
                        onClick={() => setKeyOpen(true)}
                        aria-label={t('connections.web.connectTool', {
                            tool: tool.name,
                        })}
                    >
                        {t('connections.library.connect')}
                    </Button>
                );
            }

            return (
                <Button asChild>
                    <a
                        href={connect(tool.id).url}
                        aria-label={t('connections.web.connectTool', {
                            tool: tool.name,
                        })}
                    >
                        {t('connections.library.connect')}
                    </a>
                </Button>
            );
        }

        // A tool the brokerage connects once for everyone (A4.3a).
        if (tool.action === 'ask_broker') {
            if (tool.interested) {
                return quiet(t('connections.askBroker.asked'));
            }

            return (
                <Button
                    variant="outline"
                    onClick={() => onFollow?.(tool)}
                    aria-label={`${t('connections.askBroker.button')} · ${tool.name}`}
                >
                    {t('connections.askBroker.button')}
                </Button>
            );
        }

        if (tool.action === 'notify' || tool.action === 'join_beta') {
            const label =
                tool.action === 'notify'
                    ? t('connections.library.notify')
                    : t('connections.library.joinBeta');

            if (tool.interested) {
                return quiet(
                    tool.action === 'notify'
                        ? t('connections.library.notified')
                        : t('connections.library.asked'),
                );
            }

            return (
                <Button
                    variant="outline"
                    onClick={() => onFollow?.(tool)}
                    aria-label={`${label} · ${tool.name}`}
                >
                    {label}
                </Button>
            );
        }

        if (tool.status === 'retired' && tool.retires_on) {
            return quiet(
                t('connections.library.retiring', {
                    date: new Intl.DateTimeFormat(i18n.language, {
                        month: 'short',
                        day: 'numeric',
                    }).format(new Date(`${tool.retires_on}T12:00:00`)),
                }),
            );
        }

        return quiet(t('connections.web.backSoon'));
    })();

    return (
        <article
            aria-label={tool.name}
            className="flex flex-col gap-4 rounded-reos-lg border border-border bg-card p-5"
        >
            <div className="flex items-start gap-3">
                <span
                    aria-hidden
                    className="flex size-11 shrink-0 items-center justify-center rounded-reos-md bg-primary text-sm font-bold text-primary-foreground"
                >
                    {toolInitials(tool.name)}
                </span>
                <div className="min-w-0">
                    <h2 className="text-body font-semibold text-foreground">
                        {tool.name}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {t(`integrations.categories.${tool.category}`)}
                    </p>
                </div>
            </div>
            <p className="flex-1 text-body text-muted-foreground">
                {tool.purpose}
            </p>
            {tool.action === 'ask_broker' ? (
                <p className="text-sm text-muted-foreground">
                    {t('connections.askBroker.explain')}
                </p>
            ) : null}
            <div className="flex flex-wrap items-center justify-between gap-3">
                {status}
                {action}
            </div>
            {usesKey && keyOpen && !connection ? (
                <KeyForm tool={tool} onClose={() => setKeyOpen(false)} />
            ) : null}
        </article>
    );
}

/**
 * Connect a tool with the agent's own API key (Follow Up Boss, B7.2):
 * checked with the tool at once, then the page reloads with it connected.
 */
function KeyForm({
    tool,
    onClose,
}: {
    tool: CatalogueItem;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const { preview } = usePage().props;
    const id = useId();
    const [key, setKey] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    return (
        <form
            className="grid gap-3 border-t border-border pt-4"
            onSubmit={(e) => {
                e.preventDefault();
                setBusy(true);
                setError(null);
                postJson(startConnection().url, {
                    integration: tool.id,
                    api_key: key.trim(),
                })
                    .then(() => {
                        toast.success(
                            t('connections.web.keyConnected', {
                                tool: tool.name,
                            }),
                        );
                        router.reload();
                    })
                    .catch((err: unknown) =>
                        setError(err instanceof Error ? err.message : null),
                    )
                    .finally(() => setBusy(false));
            }}
        >
            <div className="grid gap-2">
                <Label htmlFor={id}>
                    {t('connections.web.keyLabel', { tool: tool.name })}
                </Label>
                <Input
                    id={id}
                    value={key}
                    autoComplete="off"
                    spellCheck={false}
                    required
                    minLength={4}
                    aria-invalid={error !== null}
                    aria-describedby={`${id}-hint`}
                    onChange={(e) => setKey(e.target.value)}
                />
                <p id={`${id}-hint`} className="text-sm text-muted-foreground">
                    {t('connections.web.keyHint', { tool: tool.name })}
                    {preview ? ` ${t('connections.web.keyPreview')}` : ''}
                </p>
                <InputError message={error ?? undefined} />
            </div>
            <div className="flex flex-wrap gap-3">
                <Button type="submit" disabled={busy || key.trim().length < 4}>
                    {t('connections.web.keySave')}
                </Button>
                <Button type="button" variant="outline" onClick={onClose}>
                    {t('connections.web.keyCancel')}
                </Button>
            </div>
        </form>
    );
}
