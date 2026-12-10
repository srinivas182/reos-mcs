import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { I18nextProvider } from 'react-i18next';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { AppSidebar } from '@/components/app-sidebar';
import { SidebarProvider } from '@/components/ui/sidebar';
import { i18n } from '@/lib/i18n';

// The sidebar (and the appearance code it pulls in) asks about the screen at load.
vi.hoisted(() => {
    Object.defineProperty(window, 'matchMedia', {
        writable: true,
        value: (query: string) => ({
            matches: false,
            media: query,
            addEventListener: () => {},
            removeEventListener: () => {},
            addListener: () => {},
            removeListener: () => {},
            onchange: null,
            dispatchEvent: () => false,
        }),
    });
});

const page = { url: '/admin/content' };

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...rest
    }: {
        href: string | { url: string };
        children: ReactNode;
    }) => (
        <a href={typeof href === 'string' ? href : href.url} {...rest}>
            {children}
        </a>
    ),
    usePage: () => ({
        url: page.url,
        props: {
            messages: null,
            sessions: null,
            auth: {
                roles: {
                    held: [
                        {
                            role: 'super_admin',
                            organisation: {
                                id: 1,
                                name: 'RealPod platform',
                                type: 'platform',
                            },
                            admin: true,
                        },
                    ],
                    active: { role: 'super_admin', organisationId: 1 },
                    permissions: [],
                    twoStepEnabled: true,
                    twoStepRequired: false,
                },
            },
        },
    }),
}));

const show = () =>
    render(
        <I18nextProvider i18n={i18n}>
            <SidebarProvider>
                <AppSidebar />
            </SidebarProvider>
        </I18nextProvider>,
    );

/** The super admin's grouped menu (S22). */
describe('AppSidebar groups', () => {
    beforeEach(() => window.localStorage.clear());
    afterEach(() => window.localStorage.clear());

    it('starts with every group open, so every page is one click away', () => {
        show();

        for (const name of [
            'Tenants',
            'Content and approvals',
            'Integrations',
            'Moderation',
        ]) {
            expect(screen.getByRole('link', { name })).toBeInTheDocument();
        }
    });

    it('keeps a closed group closed, but always shows the group of the current page', async () => {
        const user = userEvent.setup();
        show();

        await user.click(screen.getByRole('button', { name: 'Platform' }));
        await user.click(
            screen.getByRole('button', { name: 'Catalog and website' }),
        );

        expect(
            screen.queryByRole('link', { name: 'Integrations' }),
        ).not.toBeInTheDocument();
        // Content and approvals is the current page, so its group stays open.
        expect(
            screen.getByRole('link', { name: 'Content and approvals' }),
        ).toBeInTheDocument();
        expect(window.localStorage.getItem('reos.nav.closedGroups')).toContain(
            'platform',
        );
    });
});
