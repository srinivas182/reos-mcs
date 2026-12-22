import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { RejectedFixes } from '@/components/ce/rejected-fixes';
import { i18n } from '@/lib/i18n';
import { InstructorShares } from './instructor-shares';
import { SchoolSettingsForm } from './settings-form';

const api = vi.hoisted(() => ({ putJson: vi.fn() }));
vi.mock('@/lib/content', () => api);
const toast = vi.hoisted(() =>
    Object.assign(vi.fn(), { success: vi.fn(), error: vi.fn() }),
);
vi.mock('sonner', () => ({ toast }));
// The authority checkbox (Radix) measures itself; jsdom has no ResizeObserver.
vi.stubGlobal(
    'ResizeObserver',
    class {
        observe() {}
        unobserve() {}
        disconnect() {}
    },
);

const render = (ui: ReactElement) =>
    baseRender(<I18nextProvider i18n={i18n}>{ui}</I18nextProvider>);
const dana = {
    completion: 7,
    student: 'Dana Brooks',
    licence: '79876',
    course: 'Legal Update I',
    course_number: '40123',
    hours: 4,
    completed_on: '2026-11-12',
    problem: null,
    rejected: "The license number isn't a TREC license number.",
    fixed: false,
    asked_at: null,
};

describe('School admin (A18.2)', () => {
    beforeEach(() => vi.clearAllMocks());

    it('fixes a rejected licence number or asks the student', async () => {
        const onFix = vi.fn();
        const onAsk = vi.fn();
        render(<RejectedFixes rows={[dana]} onFix={onFix} onAsk={onAsk} />);

        await userEvent.type(
            screen.getByLabelText('Corrected license number for Dana Brooks'),
            '0798766',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Save number' }),
        );
        expect(onFix).toHaveBeenCalledWith(dana, '0798766');
        await userEvent.click(
            screen.getByRole('button', { name: 'Ask Dana Brooks to check' }),
        );
        expect(onAsk).toHaveBeenCalledWith(dana);
    });

    it('saves settings with the authority and share', async () => {
        api.putJson.mockResolvedValue({
            data: {
                trec_provider_number: '0518',
                contact_name: null,
                contact_email: null,
                contact_phone: null,
                ce_authority: true,
                ce_authority_by: 'Paul Diaz',
                ce_authority_at: '2026-11-24T15:00:00Z',
                instructor_share: 70,
            },
        });
        render(
            <SchoolSettingsForm
                url="/s"
                settings={{
                    trec_provider_number: null,
                    contact_name: null,
                    contact_email: null,
                    contact_phone: null,
                    ce_authority: false,
                    ce_authority_by: null,
                    ce_authority_at: null,
                    instructor_share: 100,
                }}
            />,
        );

        await userEvent.type(
            screen.getByLabelText('TREC provider number'),
            '0518',
        );
        await userEvent.click(
            screen.getByLabelText(
                'RealPod may submit our CE completions to TREC for us',
            ),
        );
        await userEvent.clear(
            screen.getByLabelText(
                "Instructors' share of paid sessions and course sales (%)",
            ),
        );
        await userEvent.type(
            screen.getByLabelText(
                "Instructors' share of paid sessions and course sales (%)",
            ),
            '70',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Save settings' }),
        );
        expect(api.putJson).toHaveBeenCalledWith(
            '/s',
            expect.objectContaining({
                trec_provider_number: '0518',
                ce_authority: true,
                instructor_share: 70,
            }),
        );
        expect(
            await screen.findByText('Given by Paul Diaz on Nov 24, 2026'),
        ).toBeInTheDocument();
    });
});

describe('A share per instructor (C21.7)', () => {
    it("sets an instructor's own share, and puts them back on the school's", async () => {
        const rows = [
            {
                user_id: 7,
                name: 'Dr. Rachel Hughes',
                share: null,
                effective: 70,
            },
            { user_id: 8, name: 'Omar Reyes', share: 80, effective: 80 },
        ];
        api.putJson.mockResolvedValueOnce({
            data: [{ ...rows[0], share: 85, effective: 85 }, rows[1]],
        });
        baseRender(
            <I18nextProvider i18n={i18n}>
                <InstructorShares
                    instructors={rows}
                    fallback={70}
                    url={(id) => `/shares/${id}`}
                />
            </I18nextProvider>,
        );
        expect(
            screen.getByText('Usual instructor share: 70%'),
        ).toBeInTheDocument();
        await userEvent.type(
            screen.getByLabelText('Share for Dr. Rachel Hughes (%)'),
            '85',
        );
        await userEvent.click(
            screen.getAllByRole('button', { name: 'Save share' })[0],
        );
        expect(api.putJson).toHaveBeenCalledWith('/shares/7', { percent: 85 });
        expect(
            await screen.findByText('Their own share: 85%'),
        ).toBeInTheDocument();

        api.putJson.mockResolvedValueOnce({ data: rows });
        await userEvent.click(
            screen.getAllByRole('button', {
                name: 'Use the usual instructor share',
            })[1],
        );
        expect(api.putJson).toHaveBeenLastCalledWith('/shares/8', {
            percent: null,
        });
    });
});
