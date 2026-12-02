import { render as baseRender, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { REPORT_PROBLEM_EVENT } from '@/components/problems/report-problem';
import { article, mine, others } from './fixtures';
import { HelpArticleView, HelpIndex } from './help-centre';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...props
    }: {
        href: string;
        children: React.ReactNode;
    }) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => ({ props: {} }),
    router: { post: vi.fn() },
}));

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);

describe('Help centre (B20.2a)', () => {
    it('lists the role’s articles first, searches, and offers Report a problem', async () => {
        const onSearch = vi.fn();
        const opened = vi.fn();
        window.addEventListener(REPORT_PROBLEM_EVENT, opened);
        render(
            <HelpIndex
                query=""
                results={null}
                mine={mine}
                others={others}
                href={(s) => `/help/${s}`}
                onSearch={onSearch}
            />,
        );

        const forYou = screen.getByRole('region', { name: 'For you' });
        expect(
            within(forYou)
                .getAllByRole('link')
                .map((a) => a.getAttribute('href')),
        ).toEqual(['/help/today-and-contacts', '/help/getting-started']);
        expect(
            screen.getByRole('link', { name: /Studying for the exam/ }),
        ).toHaveAttribute('href', '/help/exam-prep');

        await userEvent.type(
            screen.getByRole('searchbox', { name: 'Search help' }),
            '  two-step ',
        );
        await userEvent.click(screen.getByRole('button', { name: 'Search' }));
        expect(onSearch).toHaveBeenCalledWith('two-step');

        await userEvent.click(
            screen.getByRole('button', { name: 'Report a problem' }),
        );
        expect(opened).toHaveBeenCalled();
        window.removeEventListener(REPORT_PROBLEM_EVENT, opened);
    });

    it('says when a search finds nothing', () => {
        render(
            <HelpIndex
                query="zebra"
                results={[]}
                mine={mine}
                others={others}
                href={(s) => `/help/${s}`}
                onSearch={vi.fn()}
            />,
        );

        expect(
            screen.getByRole('heading', { name: 'Results for “zebra”' }),
        ).toBeInTheDocument();
        expect(screen.getByText('No articles match')).toBeInTheDocument();
    });

    it('shows an article’s headings, numbered steps and bold names', () => {
        render(
            <HelpArticleView article={article} href={(s) => `/help/${s}`} />,
        );

        expect(
            screen.getByRole('heading', { name: 'Turning it on' }),
        ).toBeInTheDocument();
        const steps = screen.getAllByRole('list')[0];
        expect(steps.tagName).toBe('OL');
        expect(within(steps).getByText('Settings › Security').tagName).toBe(
            'STRONG',
        );
        expect(
            screen.getByRole('link', { name: /Getting started with RealPod/ }),
        ).toBeInTheDocument();
    });
});
