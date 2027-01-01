import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import { GlobalSearch, matchesAll } from './global-search';

const visit = vi.hoisted(() => vi.fn());
const getJson = vi.hoisted(() => vi.fn());

vi.mock('@/lib/content', () => ({ getJson }));
vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    router: { visit },
    usePage: () => ({
        url: '/dashboard',
        props: {
            messages: null,
            sessions: null,
            auth: {
                user: { name: 'RealPod Operations' },
                roles: {
                    active: { role: 'super_admin', organisationId: 1 },
                    held: [
                        {
                            role: 'super_admin',
                            organisation: {
                                id: 1,
                                name: 'RealPod platform',
                                type: 'platform',
                            },
                        },
                    ],
                },
            },
        },
    }),
}));

beforeEach(() => {
    visit.mockClear();
    getJson.mockReset();
    getJson.mockResolvedValue({
        data: {
            courses: [
                { id: 5, title: 'Texas Sales Agent Exam Prep', lessons: 42 },
            ],
            lessons: [
                {
                    id: 39,
                    title: 'N8.3 Commissions and splits',
                    course_id: 5,
                    course: 'Texas Sales Agent Exam Prep',
                },
            ],
        },
    });
});

describe('global search (S23.24)', () => {
    it('matches every word in any order', () => {
        expect(matchesAll('Course builder Catalog', 'catalog course')).toBe(
            true,
        );
        expect(matchesAll('Tenants', 'course')).toBe(false);
        expect(matchesAll('Tenants', '')).toBe(false);
    });

    it("opens with Ctrl K, finds HQ's Courses page, and opens a lesson in the studio", async () => {
        const user = userEvent.setup();
        render(
            <I18nextProvider i18n={i18n}>
                <GlobalSearch />
            </I18nextProvider>,
        );

        await user.keyboard('{Control>}k{/Control}');
        const box = screen.getByRole('combobox', { name: 'Search' });
        await user.type(box, 'course');
        expect(
            screen.getByRole('option', { name: /Courses/ }),
        ).toBeInTheDocument();

        await user.clear(box);
        await user.type(box, 'commissions');
        expect(
            await screen.findByRole('option', {
                name: /N8.3 Commissions and splits/,
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('option', { name: /Find people matching/ }),
        ).toBeInTheDocument();

        await user.click(
            screen.getByRole('option', { name: /N8.3 Commissions and splits/ }),
        );
        expect(visit).toHaveBeenCalledWith(
            '/course-builder/5?tab=curriculum&lesson=39',
        );
    });
});
