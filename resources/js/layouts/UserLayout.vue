<script setup lang="ts">
import LayananIcon from '@/components/LayananIcon.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { animateUserPageEnter, markBackNavigation } from '@/lib/userPageMotion';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import type gsap from 'gsap';
import { ArrowLeft, Home, ScrollText, User } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    title?: string;
    hideHeader?: boolean;
    fullBleed?: boolean;
    backHref?: string;
    onBack?: () => void;
}>();

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const mainRef = ref<HTMLElement | null>(null);
let gsapCtx: gsap.Context | null = null;

onMounted(() => {
    gsapCtx = animateUserPageEnter(mainRef.value, page.url);
});

onUnmounted(() => {
    gsapCtx?.revert();
});

const handleOnBack = (): void => {
    markBackNavigation();
    props.onBack?.();
};

const menuItems = [
    { label: 'Home', route: 'dashboard', path: '/dashboard', icon: Home },
    { label: 'Layanan', route: 'user.layanan', path: '/user/layanan', icon: LayananIcon },
    { label: 'Riwayat', route: 'user.riwayat', path: '/user/riwayat', icon: ScrollText },
    { label: 'Profile', route: 'user.profile', path: '/user/profile', icon: User },
];

const isActive = (path: string) => page.url.split('?')[0].startsWith(path);
</script>

<template>
    <div class="min-h-dvh overflow-x-clip bg-[#f3f8fe] font-nunito text-slate-800">
        <header
            v-if="!hideHeader"
            class="sticky top-0 z-30 border-b border-sky-100 bg-white/95 shadow-sm shadow-sky-900/5 backdrop-blur"
        >
            <div
                v-if="backHref || onBack"
                class="mx-auto flex h-14 w-full max-w-5xl items-center gap-2.5 px-3 sm:h-16 sm:px-6"
            >
                <button
                    v-if="onBack"
                    type="button"
                    aria-label="Kembali"
                    class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl text-[#0f2342] transition hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-200"
                    @click="handleOnBack"
                >
                    <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                </button>
                <Link
                    v-else-if="backHref"
                    :href="backHref"
                    aria-label="Kembali"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-[#0f2342] transition hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-200"
                    @click="markBackNavigation"
                >
                    <ArrowLeft class="h-5 w-5" aria-hidden="true" />
                </Link>
                <h1 class="truncate font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                    {{ title }}
                </h1>
            </div>

            <div v-else class="mx-auto flex h-16 w-full max-w-5xl items-center justify-between px-4 sm:px-6">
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

                <Link
                    :href="route('user.profile')"
                    :aria-label="`Profil ${user?.name ?? ''}`"
                    class="inline-flex items-center rounded-full transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-sky-300"
                >
                    <UserAvatar
                        :src="user?.avatar"
                        :name="user?.name"
                        img-class="h-9 w-9 rounded-full object-cover ring-2 ring-rose-100"
                        fallback-class="flex h-9 w-9 items-center justify-center rounded-full bg-rose-100 text-sm font-bold text-[#c94270] ring-2 ring-sky-100"
                    />
                </Link>
            </div>
        </header>

        <main
            ref="mainRef"
            :class="
                fullBleed
                    ? 'mx-auto w-full max-w-xl pb-24 sm:px-6 sm:pt-6'
                    : 'mx-auto w-full max-w-5xl px-4 pb-24 pt-4 sm:px-6 sm:pt-6'
            "
        >
            <slot />
        </main>

        <nav
            aria-label="Navigasi bawah"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-sky-100 bg-white/95 shadow-[0_-4px_16px_-4px_rgba(27,117,188,0.1)] backdrop-blur-md"
        >
            <div class="mx-auto grid max-w-lg grid-cols-4 items-center px-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-1.5">
                <Link
                    v-for="item in menuItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="group flex min-h-[44px] flex-col items-center justify-center gap-0.5 py-0.5 transition active:scale-95 focus:outline-none"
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
            </div>
        </nav>
    </div>
</template>
