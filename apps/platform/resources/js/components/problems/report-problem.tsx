import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { recentErrors } from '@/lib/recent-errors';
import { store } from '@/routes/problem-reports';
import { ReportProblemSheet } from './report-problem-sheet';
import type { ProblemDraft } from './types';

/** Opens "Report a problem" from anywhere: the person menu, or a page's own link. */
export const REPORT_PROBLEM_EVENT = 'reos:report-problem';

export function openReportProblem(): void {
    window.dispatchEvent(new Event(REPORT_PROBLEM_EVENT));
}

type Shared = {
    monitoring?: { release?: string };
    preferences?: { locale?: string; textSize?: string };
};

/**
 * "Report a problem" on every signed-in page (B19.4, ADR 0100). Sends the
 * person's words with where they were and what the page saw; REOS adds their
 * role and organization on the server.
 */
export function ReportProblem() {
    const page = usePage<Shared>();
    const [open, setOpen] = useState(false);
    const [sending, setSending] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    useEffect(() => {
        const show = () => {
            setErrors({});
            setOpen(true);
        };
        window.addEventListener(REPORT_PROBLEM_EVENT, show);

        return () => window.removeEventListener(REPORT_PROBLEM_EVENT, show);
    }, []);

    const send = (draft: ProblemDraft) => {
        const context = {
            path: window.location.pathname + window.location.search,
            title: document.title,
            app_version: page.props.monitoring?.release,
            browser: navigator.userAgent,
            viewport: `${window.innerWidth}x${window.innerHeight}`,
            locale: page.props.preferences?.locale,
            text_size: page.props.preferences?.textSize,
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
            errors: recentErrors(),
        };

        router.post(
            store().url,
            {
                kind: draft.kind,
                body: draft.body,
                screenshot: draft.screenshot,
                context,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSending(true),
                onFinish: () => setSending(false),
                onSuccess: () => setOpen(false),
                onError: (e) => setErrors(e),
            },
        );
    };

    return (
        <ReportProblemSheet
            key={open ? 'open' : 'closed'}
            open={open}
            onOpenChange={setOpen}
            onSend={send}
            sending={sending}
            errors={errors}
        />
    );
}
