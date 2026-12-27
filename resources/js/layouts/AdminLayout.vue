<script setup lang="ts">
import Dropdown from '@/components/Dropdown.vue';
import LayananIcon from '@/components/LayananIcon.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, LayoutDashboard, LogOut, Menu, Users, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    title: string;
    breadcrumbs?: Array<{ label: string; href?: string }>;
}>();

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const initial = computed(() => user.value?.name?.charAt(0).toUpperCase() ?? 'A');
const sidebarOpen = ref(false);

const ROLE_PANELS = {
    superadmin: {
        panelLabel: 'Super Admin Panel',
        homeRoute: 'superadmin.dashboard',
        menuItems: [
            { label: 'Dashboard', route: 'superadmin.dashboard', path: '/superadmin/dashboard', icon: LayoutDashboard },
        ],
    },
    admin: {
        panelLabel: 'Admin Panel',
        homeRoute: 'admin.dashboard',
        menuItems: [
            { label: 'Dashboard', route: 'admin.dashboard', path: '/admin/dashboard', icon: LayoutDashboard },
            { label: 'Manajemen Layanan', route: 'admin.layanan', path: '/admin/layanan', icon: LayananIcon },
            { label: 'Manajemen User', route: 'admin.users', path: '/admin/users', icon: Users },
        ],
    },
    karyawan: {
        panelLabel: 'Panel Karyawan',
        homeRoute: 'karyawan.dashboard',
        menuItems: [
            { label: 'Dashboard', route: 'karyawan.dashboard', path: '/karyawan/dashboard', icon: LayoutDashboard },
        ],
    },
} as const;

const panel = computed(() => {
    const role = user.value?.role;
    return role && role in ROLE_PANELS ? ROLE_PANELS[role as keyof typeof ROLE_PANELS] : ROLE_PANELS.admin;
});

const trail = computed(
    () => props.breadcrumbs ?? [{ label: 'Home', href: route(panel.value.homeRoute) }, { label: props.title }],
);

const isActive = (path: string) => page.url.split('?')[0].startsWith(path);
</script>

<template>
    <div class="min-h-dvh bg-[#f3f8fe] font-nunito text-slate-800">
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-slate-900/30 lg:hidden"
            aria-hidden="true"
            @click="sidebarOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-[#2d4d82] bg-[#1e3a64] transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Sidebar admin"
        >
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/15 px-5">
                <Link
                    :href="route(panel.homeRoute)"
                    class="block focus:outline-none"
                    @click="sidebarOpen = false"
                >
                    <span class="leading-tight">
                        <span class="block whitespace-nowrap font-aurora text-lg tracking-wide text-rose-300">Aurora Baby Spa</span>
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-sky-200">{{ panel.panelLabel }}</span>
                    </span>
                </Link>

                <button
                    type="button"
                    aria-label="Tutup menu"
                    class="rounded-lg p-1.5 text-white transition hover:bg-white/15 focus:outline-none focus:ring-2 focus:ring-white/60 lg:hidden"
                    @click="sidebarOpen = false"
                >
                    <X class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <nav aria-label="Menu admin" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <Link
                    v-for="item in panel.menuItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-white/60"
                    :class="
                        isActive(item.path)
                            ? 'bg-white/15 text-white'
                            : 'text-sky-100 hover:bg-white/10 hover:text-white'
                    "
                    :aria-current="isActive(item.path) ? 'page' : undefined"
                    @click="sidebarOpen = false"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="shrink-0 border-t border-white/15 p-3">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-bold text-rose-300 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/60"
                >
                    <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Keluar</span>
                </Link>
            </div>
        </aside>

        <div class="lg:pl-64">
            <header
                class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-sky-100 bg-white/90 px-4 backdrop-blur sm:px-6"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        aria-label="Buka menu"
                        class="rounded-lg p-1.5 text-slate-600 transition hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-300 lg:hidden"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>

                    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-sm font-medium">
                        <template v-for="(crumb, index) in trail" :key="`${crumb.label}-${index}`">
                            <span v-if="index > 0" aria-hidden="true" class="text-slate-300">/</span>
                            <Link
                                v-if="crumb.href && index < trail.length - 1"
                                :href="crumb.href"
                                class="shrink-0 text-[#1b75bc] transition hover:underline focus:outline-none focus:ring-2 focus:ring-sky-300"
                            >
                                {{ crumb.label }}
                            </Link>
                            <span v-else class="truncate font-semibold text-slate-600" aria-current="page">
                                {{ crumb.label }}
                            </span>
                        </template>
                    </nav>
                </div>

                <Dropdown>
                    <template #trigger>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-sky-100 bg-white py-1.5 pl-1.5 pr-2.5 transition hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-300"
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-rose-100 text-sm font-bold text-[#c94270]"
                            >
                                {{ initial }}
                            </span>
                            <span class="hidden max-w-[140px] truncate text-sm font-bold text-[#0f2342] sm:block">
                                {{ user?.name }}
                            </span>
                            <ChevronDown class="h-4 w-4 text-slate-400" aria-hidden="true" />
                        </button>
                    </template>

                    <template #content>
                        <div class="border-b border-slate-100 px-4 py-2.5">
                            <p class="truncate text-sm font-bold text-[#0f2342]">{{ user?.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user?.email }}</p>
                        </div>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="flex w-full items-center gap-2 px-4 py-2 text-start text-sm font-semibold text-rose-600 transition hover:bg-rose-50 focus:bg-rose-50 focus:outline-none"
                        >
                            <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Keluar</span>
                        </Link>
                    </template>
                </Dropdown>
            </header>

            <main class="p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>

