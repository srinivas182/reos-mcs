import { Bug, Lightbulb, MousePointerClick } from 'lucide-react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { ChoiceTiles } from '@/components/choice-tiles';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Textarea } from '@/components/ui/textarea';
import type { ProblemDraft, ProblemKind } from './types';

/**
 * "Report a problem" (B19.4): what kind, what happened, and an optional
 * screenshot. It says plainly what else is sent, so nobody is surprised.
 * Opened from the person menu in the top bar, on every signed-in page.
 */
export function ReportProblemSheet({
    open,
    onOpenChange,
    onSend,
    sending = false,
    errors = {},
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSend: (draft: ProblemDraft) => void;
    sending?: boolean;
    errors?: Partial<Record<'kind' | 'body' | 'screenshot', string>>;
}) {
    const { t } = useTranslation();
    const id = useId();
    const [kind, setKind] = useState<ProblemKind>('broken');
    const [body, setBody] = useState('');
    const [screenshot, setScreenshot] = useState<File | null>(null);

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto sm:max-w-lg"
            >
                <SheetHeader className="p-6 pb-2">
                    <SheetTitle className="text-xl">
                        {t('problems.title')}
                    </SheetTitle>
                    <SheetDescription className="text-base">
                        {t('problems.intro')}
                    </SheetDescription>
                </SheetHeader>
                <form
                    className="space-y-6 p-6 pt-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        onSend({ kind, body: body.trim(), screenshot });
                    }}
                >
                    <div className="space-y-2">
                        <ChoiceTiles<ProblemKind>
                            label={t('problems.kind')}
                            value={kind}
                            columns={2}
                            onChange={setKind}
                            options={[
                                {
                                    value: 'broken',
                                    label: t('problems.kinds.broken'),
                                    description: t('problems.kindHints.broken'),
                                    icon: Bug,
                                },
                                {
                                    value: 'hard',
                                    label: t('problems.kinds.hard'),
                                    description: t('problems.kindHints.hard'),
                                    icon: MousePointerClick,
                                },
                                {
                                    value: 'idea',
                                    label: t('problems.kinds.idea'),
                                    description: t('problems.kindHints.idea'),
                                    icon: Lightbulb,
                                },
                            ]}
                        />
                        <InputError message={errors.kind} />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-body`}>
                            {t('problems.body')}
                        </Label>
                        <Textarea
                            id={`${id}-body`}
                            value={body}
                            required
                            minLength={3}
                            maxLength={4000}
                            rows={5}
                            aria-describedby={`${id}-body-hint`}
                            aria-invalid={errors.body ? true : undefined}
                            onChange={(e) => setBody(e.target.value)}
                        />
                        <p
                            id={`${id}-body-hint`}
                            className="text-body text-muted-foreground"
                        >
                            {t('problems.bodyHint')}
                        </p>
                        <InputError message={errors.body} />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`${id}-shot`}>
                            {t('problems.screenshot')}
                        </Label>
                        <Input
                            id={`${id}-shot`}
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            aria-describedby={`${id}-shot-hint`}
                            onChange={(e) =>
                                setScreenshot(e.target.files?.[0] ?? null)
                            }
                        />
                        <p
                            id={`${id}-shot-hint`}
                            className="text-body text-muted-foreground"
                        >
                            {t('problems.screenshotHint')}
                        </p>
                        <InputError message={errors.screenshot} />
                    </div>
                    <div className="rounded-reos-md bg-muted p-4">
                        <p className="font-semibold">
                            {t('problems.sentWith')}
                        </p>
                        <p className="text-body text-muted-foreground">
                            {t('problems.sentWithWeb')}
                        </p>
                    </div>
                    <Button
                        type="submit"
                        className="w-full"
                        disabled={sending || body.trim().length < 3}
                    >
                        {sending ? t('problems.sending') : t('problems.send')}
                    </Button>
                </form>
            </SheetContent>
        </Sheet>
    );
}
