import { namedIcon } from '@/components/named-icon';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { useTrans } from '@/hooks/use-trans';
import { type NavEntry, type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import AppLogo from './app-logo';

const toItems = (entries: NavEntry[]): NavItem[] => entries.map((entry) => ({ title: entry.title, url: entry.url, icon: namedIcon(entry.icon) }));

export function AppSidebar() {
    const { navigation } = usePage<SharedData>().props;
    const { t, isRtl } = useTrans();

    // Entries come from the server: enabled modes only, admin links only for admins.
    const home = navigation.main[0]?.url ?? '/dashboard';

    return (
        <Sidebar collapsible="icon" variant="inset" side={isRtl ? 'right' : 'left'} role="navigation" aria-label={t('nav.platform')}>
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={home} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain title={t('nav.platform')} items={toItems(navigation.main)} />
                {navigation.admin.length > 0 && <NavMain title={t('nav.administration')} items={toItems(navigation.admin)} />}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
