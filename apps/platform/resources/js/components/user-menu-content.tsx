import { Link, router } from '@inertiajs/react';
import { CircleHelp, LifeBuoy, LogOut, Settings } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { openReportProblem } from '@/components/problems/report-problem';
import { UserInfo } from '@/components/user-info';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { logout } from '@/routes';
import { index as helpIndex } from '@/routes/help';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

export function UserMenuContent({ user }: Props) {
    const { t } = useTranslation();
    const cleanup = useMobileNavigation();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-base">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild className="min-h-12 text-base">
                    <Link
                        className="block w-full cursor-pointer"
                        href={edit()}
                        prefetch
                        onClick={cleanup}
                    >
                        <Settings aria-hidden className="mr-2" />
                        {t('nav.settings')}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild className="min-h-12 text-base">
                    <Link
                        className="block w-full cursor-pointer"
                        href={helpIndex()}
                        onClick={cleanup}
                    >
                        <CircleHelp aria-hidden className="mr-2" />
                        {t('help.menu')}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                    className="min-h-12 cursor-pointer text-base"
                    // After the menu has closed, so the sheet takes the focus.
                    onSelect={() => window.setTimeout(openReportProblem, 0)}
                >
                    <LifeBuoy aria-hidden className="mr-2" />
                    {t('problems.menu')}
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild className="min-h-12 text-base">
                <Link
                    className="block w-full cursor-pointer"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <LogOut aria-hidden className="mr-2" />
                    {t('nav.signOut')}
                </Link>
            </DropdownMenuItem>
        </>
    );
}
