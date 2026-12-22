<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    ChartBar,
    LayoutGrid,
    Scissors,
    UserPlus,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminReportsIndex } from '@/routes/admin/reportes';
import type { NavItem } from '@/types';

const page = usePage();
const userRole = page.props.auth.user.role;
const mainNavItems: NavItem[] = [];

if (userRole === 'admin') {
    mainNavItems.push(
        { title: 'Barberos', href: '/admin/barberos', icon: UserPlus },
        { title: 'Servicios', href: '/admin/servicios', icon: Scissors },
        {
            title: 'Gestión de citas',
            href: '/barbero/citas',
            icon: CalendarDays,
        },
        { title: 'Clientes', href: '/barbero/clientes', icon: Users },
        {
            title: 'Reportes',
            href: adminReportsIndex().url,
            icon: ChartBar,
        },
    );
} else if (userRole === 'barbero') {
    mainNavItems.push(
        { title: 'Mis citas', href: '/barbero/citas', icon: CalendarDays },
        { title: 'Mis clientes', href: '/barbero/clientes', icon: Users },
        { title: 'Mis servicios', href: '/barbero/servicios', icon: Scissors },
    );
}

// const footerNavItems: NavItem[] = userRole === 'admin'
//     ? [
//           {
//               title: 'Documentation',
//               href: 'https://laravel.com/docs/starter-kits#vue',
//               icon: BookOpen,
//           },
//       ]
//     : [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <!-- <NavFooter :items="footerNavItems" /> -->
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
