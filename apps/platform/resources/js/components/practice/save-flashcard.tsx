import { Link } from '@inertiajs/react';
import { BookmarkCheck, BookmarkPlus } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { useActiveRole } from '@/hooks/use-active-role';
import { postJson } from '@/lib/content';
import { flashcards } from '@/routes/practice';
import { store } from '@/routes/practice/flashcards';

/**
 * Save as flashcard (A9.2d): from a check-in, an Ask answer or answer
 * review. The card is due at once and joins the next burst.
 */
export function SaveFlashcard({
    source,
    front,
    back,
    questionId,
    label,
}: {
    source: 'checkin' | 'ask' | 'review';
    front: string;
    back: string;
    questionId?: number;
    /** A name for screen readers when the page has several (S23.15, B330). */
    label?: string;
}) {
    const { t } = useTranslation();
    // Flashcards are a candidate's practice page (S23.8, B152).
    const canOpen = useActiveRole() === 'candidate';
    const [state, setState] = useState<'idle' | 'saving' | 'saved' | 'failed'>(
        'idle',
    );

    const save = async () => {
        setState('saving');
        try {
            await postJson(store().url, {
                source,
                front,
                back,
                ...(questionId ? { question_id: questionId } : {}),
            });
            setState('saved');
        } catch {
            setState('failed');
        }
    };

    if (state === 'saved') {
        return (
            <p
                role="status"
                className="inline-flex items-center gap-2 text-body text-muted-foreground"
            >
                <BookmarkCheck aria-hidden className="size-5" />
                {t('practice.flashcards.saved')}
                {canOpen ? (
                    <Link
                        href={flashcards()}
                        className="font-medium text-foreground underline underline-offset-4"
                    >
                        {t('practice.flashcards.open')}
                    </Link>
                ) : null}
            </p>
        );
    }

    return (
        <>
            <Button
                type="button"
                variant="outline"
                disabled={state === 'saving'}
                aria-label={label}
                onClick={() => void save()}
            >
                <BookmarkPlus aria-hidden />
                {t('practice.flashcards.save')}
            </Button>
            {state === 'failed' ? (
                <p role="alert" className="text-body text-destructive">
                    {t('practice.errors.save')}
                </p>
            ) : null}
        </>
    );
}
