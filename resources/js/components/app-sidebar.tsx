import { useLayoutEffect, useRef } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    AcademicCapIcon,
    ArrowTopRightOnSquareIcon,
    Bars3BottomLeftIcon,
    BuildingOffice2Icon,
    CalendarDaysIcon,
    CameraIcon,
    ClipboardDocumentListIcon,
    Cog6ToothIcon,
    DocumentTextIcon,
    EnvelopeIcon,
    HomeIcon,
    MegaphoneIcon,
    NewspaperIcon,
    PhotoIcon,
    TrophyIcon,
    UserGroupIcon,
    UsersIcon,
} from '@heroicons/react/24/outline';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

type AdminNavItem = NavItem & {
    permission?: string;
    role?: string;
    disallowRoles?: string[];
};

const mainNavItems: AdminNavItem[] = [
    {
        title: 'Dashboard',
        href: '/admin/dashboard',
        icon: HomeIcon,
    },
    {
        title: 'Berita & Artikel',
        href: '/admin/posts?type=post',
        icon: NewspaperIcon,
        permission: 'view posts',
    },
    {
        title: 'Halaman Statis',
        href: '/admin/posts?type=page',
        icon: DocumentTextIcon,
        permission: 'view posts',
        disallowRoles: ['Contributor'],
    },
    {
        title: 'Pengumuman Resmi',
        href: '/admin/posts?type=announcement',
        icon: MegaphoneIcon,
        permission: 'view posts',
        disallowRoles: ['Contributor'],
    },
    {
        title: 'Guru & Staf TU',
        href: '/admin/staff',
        icon: AcademicCapIcon,
        permission: 'manage staff',
    },
    {
        title: 'Ekstrakurikuler',
        href: '/admin/extracurriculars',
        icon: UserGroupIcon,
        permission: 'manage extracurriculars',
    },
    {
        title: 'Sarana & Fasilitas',
        href: '/admin/facilities',
        icon: BuildingOffice2Icon,
        permission: 'manage facilities',
    },
    {
        title: 'Galeri Kegiatan',
        href: '/admin/galleries',
        icon: CameraIcon,
        permission: 'manage galleries',
    },
    {
        title: 'Pesan Masuk',
        href: '/admin/messages',
        icon: EnvelopeIcon,
        permission: 'manage messages',
    },
    {
        title: 'Prestasi Siswa',
        href: '/admin/achievements',
        icon: TrophyIcon,
        permission: 'manage achievements',
    },
    {
        title: 'Agenda Akademik',
        href: '/admin/agendas',
        icon: CalendarDaysIcon,
        permission: 'manage agendas',
    },
    {
        title: 'Pustaka Media',
        href: '/admin/media',
        icon: PhotoIcon,
        permission: 'manage media',
    },
    {
        title: 'Menu Navigasi',
        href: '/admin/menus',
        icon: Bars3BottomLeftIcon,
        permission: 'manage menus',
    },
    {
        title: 'Pengaturan Sekolah',
        href: '/admin/settings',
        icon: Cog6ToothIcon,
        permission: 'manage settings',
    },
    {
        title: 'Manajemen Pengguna',
        href: '/admin/users',
        icon: UsersIcon,
        role: 'Super Admin',
    },
    {
        title: 'Log Aktivitas',
        href: '/admin/activity-logs',
        icon: ClipboardDocumentListIcon,
        role: 'Super Admin',
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Lihat Portal Publik',
        href: '/',
        icon: ArrowTopRightOnSquareIcon,
    },
];

let cachedSidebarScroll = 0;

export function AppSidebar() {
    const contentRef = useRef<HTMLDivElement>(null);
    const { auth } = usePage<{
        auth?: {
            user?: {
                roles?: string[];
                permissions?: string[];
            } | null;
        };
    }>().props;

    const roles = auth?.user?.roles ?? [];
    const permissions = auth?.user?.permissions ?? [];
    const isSuperAdmin = roles.includes('Super Admin');

    const visibleNavItems = mainNavItems.filter((item) => {
        if (isSuperAdmin) return true;
        if (item.role && !roles.includes(item.role)) return false;
        if (item.disallowRoles?.some((r) => roles.includes(r))) return false;
        if (item.permission && !permissions.includes(item.permission)) return false;
        return true;
    });

    useLayoutEffect(() => {
        if (!contentRef.current) return;
        const saved =
            cachedSidebarScroll ||
            Number(sessionStorage.getItem('admin_sidebar_scroll') || 0);
        if (saved > 0) {
            contentRef.current.scrollTop = saved;
        }
    }, []);

    const handleScroll = (e: React.UIEvent<HTMLDivElement>) => {
        const top = e.currentTarget.scrollTop;
        cachedSidebarScroll = top;
        try {
            sessionStorage.setItem('admin_sidebar_scroll', String(top));
        } catch {}
    };

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/admin/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent
                ref={contentRef}
                onScroll={handleScroll}
                data-scroll-region
            >
                <NavMain items={visibleNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
