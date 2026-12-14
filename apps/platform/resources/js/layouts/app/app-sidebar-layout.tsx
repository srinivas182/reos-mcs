import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { PageBrandStyle } from '@/components/brand-style';
import { ConnectionAlerts } from '@/components/connection-alert';
import { PreviewBanner } from '@/components/preview-banner';
import { ReportProblem } from '@/components/problems/report-problem';
import { SupportSessionBanner } from '@/components/support-session-banner';
import { AdminTwoStepBanner } from '@/components/two-step-notice';
import { WhatsNew } from '@/components/whats-new';
import type { AppLayoutProps } from '@/types';
import { useTranslation } from 'react-i18next';

/**
 * The signed-in web app: the journey's sidebar and top bar around each page.
 * Pages show their own title (and a back link where needed), not breadcrumbs.
 */
export default function AppSidebarLayout({ children }: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <PageBrandStyle />
            {/* Keyboard users reach the top bar first (S23.4, B021). */}
            <SkipToTopBar />
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <PreviewBanner />
                <SupportSessionBanner />
                <div id="top-bar" tabIndex={-1} className="outline-none">
                    <AppSidebarHeader />
                </div>
                <AdminTwoStepBanner />
                <ConnectionAlerts />
                <WhatsNew />
                {children}
                <ReportProblem />
            </AppContent>
        </AppShell>
    );
}

function SkipToTopBar() {
    const { t } = useTranslation();

    return (
        <a
            href="#top-bar"
            className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:inline-flex focus:min-h-12 focus:items-center focus:rounded-reos-md focus:bg-card focus:px-4 focus:font-semibold focus:text-foreground focus:shadow"
        >
            {t('nav.skipToTopBar')}
        </a>
    );
}
