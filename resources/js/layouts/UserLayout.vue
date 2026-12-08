<script setup lang="ts">
import Dropdown from '@/components/Dropdown.vue';
import LayananIcon from '@/components/LayananIcon.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { History, Home, LogOut, QrCode, User } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{
    title?: string;
}>();

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const initial = computed(() => user.value?.name?.charAt(0).toUpperCase() ?? 'U');

const menuItems = [
    { label: 'Home', route: 'dashboard', path: '/dashboard', icon: Home, orderClass: 'order-1' },
    { label: 'Layanan', route: 'user.layanan', path: '/user/layanan', icon: LayananIcon, orderClass: 'order-2' },
    { label: 'Riwayat', route: 'user.riwayat', path: '/user/riwayat', icon: History, orderClass: 'order-4' },
    { label: 'Profile', route: 'user.profile', path: '/user/profile', icon: User, orderClass: 'order-5' },
];

const isActive = (path: string) => page.url.split('?')[0].startsWith(path);
</script>

<template>
    <div class="min-h-dvh bg-[#f3f8fe] font-nunito text-slate-800">
        <header
            class="sticky top-0 z-30 border-b border-sky-100 bg-white/95 shadow-sm shadow-sky-900/5 backdrop-blur"
        >
            <div class="mx-auto flex h-16 w-full max-w-5xl items-center justify-between px-4 sm:px-6">
                <Link :href="route('dashboard')" class="flex items-center gap-1.5 focus:outline-none">
                    <img
                        src="/images/aurora-icon.png"
                        alt="Aurora Mom, Kids & Baby Spa Lampung"
                        class="h-9 w-auto shrink-0 object-contain"
                    />
                    <div class="flex flex-col justify-center">
                        <span
                            class="block font-aurora text-xl font-normal leading-[0.88] tracking-wide text-[#1b75bc]"
                        >
                            Aurora
                        </span>
                        <span
                            class="block font-aurora text-[11px] font-normal leading-none tracking-wide text-[#c9427b]"
                        >
                            Mom, Kids &amp; Baby Spa Lampung
                        </span>
                    </div>
                </Link>

                <Dropdown>
                    <template #trigger>
                        <button
                            type="button"
                            :aria-label="`Menu akun ${user?.name ?? ''}`"
                            class="inline-flex items-center rounded-full transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                        >
                            <img
                                v-if="user?.avatar"
                                :src="user.avatar"
                                :alt="user.name"
                                class="h-9 w-9 rounded-full object-cover ring-2 ring-rose-100"
                            />
                            <span
                                v-else
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-rose-100 text-sm font-bold text-[#c94270] ring-2 ring-sky-100"
                            >
                                {{ initial }}
                            </span>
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
            </div>
        </header>

        <main class="mx-auto w-full max-w-5xl px-4 pb-24 pt-4 sm:px-6 sm:pt-6">
            <slot />
        </main>

        <nav
            aria-label="Navigasi bawah"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-sky-100 bg-white/95 shadow-[0_-4px_16px_-4px_rgba(27,117,188,0.1)] backdrop-blur-md"
        >
            <div class="mx-auto grid max-w-lg grid-cols-5 items-end px-1.5 pb-[max(0.45rem,env(safe-area-inset-bottom))] pt-1.5">
                <Link
                    v-for="item in menuItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="group flex flex-col items-center justify-center gap-0.5 py-0.5 transition active:scale-95 focus:outline-none"
                    :class="item.orderClass"
                    :aria-current="isActive(item.path) ? 'page' : undefined"
                >
                    <span
                        class="flex h-7 w-9 items-center justify-center rounded-lg transition-all duration-200"
                        :class="
                            isActive(item.path)
                                ? 'bg-sky-100/90 text-[#1b75bc]'
                                : 'text-slate-400 group-hover:text-[#1b75bc]'
                        "
                    >
                        <component
                            :is="item.icon"
                            class="h-5 w-5 shrink-0 transition-transform duration-200"
                            :class="isActive(item.path) ? 'scale-105' : ''"
                            aria-hidden="true"
                        />
                    </span>
                    <span
                        class="text-[10.5px] leading-tight transition-colors duration-200"
                        :class="
                            isActive(item.path)
                                ? 'font-extrabold text-[#1b75bc]'
                                : 'font-semibold text-slate-400 group-hover:text-[#1b75bc]'
                        "
                    >
                        {{ item.label }}
                    </span>
                </Link>

                <button
                    type="button"
                    aria-label="Scan QR"
                    class="group order-3 -mt-5 flex flex-col items-center justify-center focus:outline-none"
                >
                    <span
                        class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-[#1b75bc] to-[#0284c7] text-white shadow-lg shadow-sky-600/30 ring-4 ring-white transition duration-200 group-hover:scale-105 group-active:scale-95"
                    >
                        <QrCode class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <span class="mt-0.5 text-[10.5px] font-bold leading-tight text-[#1b75bc]">
                        QR
                    </span>
                </button>
            </div>
        </nav>
    </div>
</template>
