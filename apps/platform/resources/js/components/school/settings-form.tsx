import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { putJson } from '@/lib/content';

export type SchoolSettingsValues = {
    trec_provider_number: string | null;
    contact_name: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    ce_authority: boolean;
    ce_authority_by: string | null;
    ce_authority_at: string | null;
    instructor_share: number;
};

/**
 * School settings (A18.2): the TREC provider number, REOS's standing
 * authority to submit CE, contacts and the instructors' share of paid sessions.
 */
export function SchoolSettingsForm({
    settings,
    url,
}: {
    settings: SchoolSettingsValues;
    url: string;
}) {
    const { t, i18n } = useTranslation();
    const ids = useId();
    const [v, setV] = useState({
        trec_provider_number: settings.trec_provider_number ?? '',
        contact_name: settings.contact_name ?? '',
        contact_email: settings.contact_email ?? '',
        contact_phone: settings.contact_phone ?? '',
        ce_authority: settings.ce_authority,
        instructor_share: String(settings.instructor_share),
    });
    const [saved, setSaved] = useState(settings);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const text = (
        key:
            | 'trec_provider_number'
            | 'contact_name'
            | 'contact_email'
            | 'contact_phone',
        label: string,
        type = 'text',
    ) => (
        <div className="space-y-2">
            <Label htmlFor={`${ids}-${key}`}>{label}</Label>
            <Input
                id={`${ids}-${key}`}
                type={type}
                value={v[key]}
                onChange={(e) => setV({ ...v, [key]: e.target.value })}
            />
        </div>
    );

    return (
        <form
            className="max-w-3xl space-y-5 rounded-reos-lg border border-border bg-card p-5"
            onSubmit={(e) => {
                e.preventDefault();
                setBusy(true);
                setError(null);
                putJson<{ data: SchoolSettingsValues }>(url, {
                    ...v,
                    instructor_share: Number(v.instructor_share),
                })
                    .then((r) => {
                        setSaved(r.data);
                        toast.success(t('schoolSettings.saved'));
                    })
                    .catch((err: unknown) =>
                        setError(
                            err instanceof Error ? err.message : String(err),
                        ),
                    )
                    .finally(() => setBusy(false));
            }}
        >
            <div className="grid gap-4 sm:grid-cols-2">
                {text('trec_provider_number', t('schoolSettings.provider'))}
                {text('contact_name', t('schoolSettings.contactName'))}
                {text(
                    'contact_email',
                    t('schoolSettings.contactEmail'),
                    'email',
                )}
                {text('contact_phone', t('schoolSettings.contactPhone'), 'tel')}
            </div>
            <div className="space-y-2">
                <div className="flex min-h-12 items-center gap-3">
                    <Checkbox
                        id={`${ids}-auth`}
                        checked={v.ce_authority}
                        aria-describedby={`${ids}-authhint`}
                        onCheckedChange={(on) =>
                            setV({ ...v, ce_authority: on === true })
                        }
                    />
                    <Label htmlFor={`${ids}-auth`} className="text-base">
                        {t('schoolSettings.authority')}
                    </Label>
                </div>
                <p
                    id={`${ids}-authhint`}
                    className="text-body text-muted-foreground"
                >
                    {t('schoolSettings.authorityHint')}
                </p>
                {saved.ce_authority &&
                saved.ce_authority_by &&
                saved.ce_authority_at ? (
                    <p className="text-body text-muted-foreground">
                        {t('schoolSettings.authorityBy', {
                            name: saved.ce_authority_by,
                            date: new Date(
                                saved.ce_authority_at,
                            ).toLocaleDateString(i18n.language, {
                                month: 'short',
                                day: 'numeric',
                                year: 'numeric',
                            }),
                        })}
                    </p>
                ) : null}
            </div>
            <div className="max-w-xs space-y-2">
                <Label htmlFor={`${ids}-share`}>
                    {t('schoolSettings.share')}
                </Label>
                <Input
                    id={`${ids}-share`}
                    type="number"
                    min={50}
                    max={100}
                    aria-describedby={`${ids}-sharehint`}
                    value={v.instructor_share}
                    onChange={(e) =>
                        setV({ ...v, instructor_share: e.target.value })
                    }
                />
                <p
                    id={`${ids}-sharehint`}
                    className="text-body text-muted-foreground"
                >
                    {t('schoolSettings.shareHint')}
                </p>
            </div>
            <InputError message={error ?? undefined} />
            <Button type="submit" disabled={busy}>
                {t('schoolSettings.save')}
            </Button>
        </form>
    );
}
