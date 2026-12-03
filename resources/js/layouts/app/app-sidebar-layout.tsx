import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { useTrans } from '@/hooks/use-trans';
import { type BreadcrumbItem } from '@/types';

export default function AppSidebarLayout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }) {
    const { t } = useTrans();

    return (
        <AppShell variant="sidebar">
            <a href="#main-content" className="skip-link">
                {t('common.skip_to_content')}
            </a>
            <AppSidebar />
            <AppContent variant="sidebar" id="main-content" tabIndex={-1} className="min-w-0 outline-none">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
        </AppShell>
    );
}
