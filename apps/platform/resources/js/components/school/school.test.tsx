import { render as baseRender, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { RejectedFixes } from '@/components/ce/rejected-fixes';
import { i18n } from '@/lib/i18n';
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
                'REOS may submit our CE completions to TREC for us',
            ),
        );
        await userEvent.clear(
            screen.getByLabelText("Instructors' share of paid sessions (%)"),
        );
        await userEvent.type(
            screen.getByLabelText("Instructors' share of paid sessions (%)"),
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
