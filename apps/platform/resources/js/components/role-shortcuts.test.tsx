import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { RoleShortcuts } from '@/components/role-shortcuts';
import { roleNavigation } from '@/lib/navigation';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...rest
    }: {
        href: string | { url: string };
        children: React.ReactNode;
    }) => (
        <a href={typeof href === 'string' ? href : href.url} {...rest}>
            {children}
        </a>
    ),
}));

describe('RoleShortcuts', () => {
    it('links to each of the role’s areas, without Dashboard or Messages', () => {
        render(
            <RoleShortcuts
                items={roleNavigation('association_admin', { messages: true })}
            />,
        );

        const links = screen.getAllByRole('link');
        const hrefs = links.map((link) => link.getAttribute('href'));

        expect(hrefs).toContain('/association/members');
        expect(hrefs).toContain('/association/events');
        expect(hrefs).not.toContain('/dashboard');
        expect(hrefs).not.toContain('/messages');
        expect(screen.getByRole('heading', { level: 2 })).toBeInTheDocument();
    });

    it('shows nothing when there is nowhere else to go', () => {
        const { container } = render(<RoleShortcuts items={[]} />);

        expect(container).toBeEmptyDOMElement();
    });
});
