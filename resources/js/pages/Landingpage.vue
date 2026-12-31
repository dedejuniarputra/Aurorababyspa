<script setup lang="ts">
import CuteStarIcon from '@/components/CuteStarIcon.vue';
import LayananIcon from '@/components/LayananIcon.vue';
import type { TreatmentItem } from '@/lib/treatmentFilter';
import LayananPage from '@/pages/Layanan/layananpage.vue';
import TestimoniPage from '@/pages/Testimoni/testimonipage.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import {
    ArrowDown,
    ArrowRight,
    ArrowUp,
    Award,
    CalendarCheck,
    Clock,
    Home,
    Instagram,
    LogIn,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    ShieldCheck,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        dashboardUrl?: string | null;
        treatments?: TreatmentItem[];
        bookingRangeLabel?: string;
    }>(),
    {
        dashboardUrl: null,
        treatments: undefined,
        bookingRangeLabel: '09:00 - 20:00',
    },
);

const page = usePage<{ auth: SharedData['auth'] }>();
const authActionLabel = computed(() => {
    if (!props.dashboardUrl) return 'Masuk / Daftar';
    const role = page.props.auth?.user?.role;
    return role === 'superadmin' || role === 'admin' ? 'Dashboard' : 'Home';
});

const navItems = [
    { id: 'beranda', label: 'Beranda', icon: Home },
    { id: 'layanan', label: 'Layanan', icon: LayananIcon },
    { id: 'testimoni', label: 'Testimoni', icon: MessageCircle },
    { id: 'lokasi', label: 'Lokasi', icon: MapPin },
] as const;

type NavSectionId = (typeof navItems)[number]['id'];

const pageRoot = ref<HTMLElement | null>(null);
const activeSection = ref<NavSectionId>('beranda');
const isMobileMenuOpen = ref(false);
const hasScrolled = ref(false);
const showBackToTop = ref(false);
const currentYear = new Date().getFullYear();
const waWidgetRef = ref<HTMLElement | null>(null);
const isWaBubbleOpen = ref(false);
let waTouchStartX = 0;
let waTouchStartY = 0;
let waSwiped = false;
let lastWaPointerType = 'mouse';
let gsapCtx: gsap.Context | null = null;

gsap.registerPlugin(ScrollTrigger);

const whatsappMessage =
    'Hi admin, saya ingin bertanya & booking jadwal layanan Treatment di Outlet Aurora';
const whatsappUrl = `https://wa.me/6281377787261?text=${encodeURIComponent(whatsappMessage)}`;

// Replace with the exact `src` URL from Google Maps -> Share -> Embed a map if needed.
const googleMapsEmbedUrl =
    'https://maps.google.com/maps?q=Aurora+Mom,+Kids+%26+Baby+SPA+Lampung+Jl.+Sam+Ratulangi+No.25+Gedong+Air+Bandar+Lampung&t=&z=16&ie=UTF8&iwloc=&output=embed';

const handleScroll = () => {
    hasScrolled.value = window.scrollY > 12;
    showBackToTop.value = window.scrollY > 150;

    const lokasiEl = document.getElementById('lokasi');
    const testimoniEl = document.getElementById('testimoni');
    const layananEl = document.getElementById('layanan');
    const threshold = window.innerHeight * 0.45;

    if (lokasiEl && lokasiEl.getBoundingClientRect().top <= threshold) {
        activeSection.value = 'lokasi';
    } else if (testimoniEl && testimoniEl.getBoundingClientRect().top <= threshold) {
        activeSection.value = 'testimoni';
    } else if (layananEl && layananEl.getBoundingClientRect().top <= threshold) {
        activeSection.value = 'layanan';
    } else {
        activeSection.value = 'beranda';
    }
};

const handleOutsidePointerDown = (event: PointerEvent) => {
    if (!isWaBubbleOpen.value || !waWidgetRef.value) return;
    if (!waWidgetRef.value.contains(event.target as Node)) {
        isWaBubbleOpen.value = false;
    }
};

const handleWaPointerEnter = (event: PointerEvent) => {
    if (event.pointerType !== 'touch') {
        isWaBubbleOpen.value = true;
    }
};

const handleWaPointerLeave = (event: PointerEvent) => {
    if (event.pointerType !== 'touch') {
        isWaBubbleOpen.value = false;
    }
};

const handleWaFocusOut = (event: FocusEvent) => {
    if (!waWidgetRef.value?.contains(event.relatedTarget as Node | null)) {
        isWaBubbleOpen.value = false;
    }
};

const handleWaTouchStart = (event: TouchEvent) => {
    const touch = event.touches[0];
    if (!touch) return;
    waTouchStartX = touch.clientX;
    waTouchStartY = touch.clientY;
    waSwiped = false;
};

const handleWaTouchEnd = (event: TouchEvent) => {
    const touch = event.changedTouches[0];
    if (!touch) return;
    const dx = touch.clientX - waTouchStartX;
    const dy = touch.clientY - waTouchStartY;

    if (Math.abs(dx) > 18 && Math.abs(dx) > Math.abs(dy)) {
        waSwiped = true;
        isWaBubbleOpen.value = dx < 0;
    }
};

const handleWaPointerDown = (event: PointerEvent) => {
    lastWaPointerType = event.pointerType;
};

const handleWaButtonClick = (event: MouseEvent) => {
    if (waSwiped) {
        waSwiped = false;
        event.preventDefault();
        return;
    }

    if (lastWaPointerType === 'touch' && !isWaBubbleOpen.value) {
        event.preventDefault();
        isWaBubbleOpen.value = true;
    }
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('pointerdown', handleOutsidePointerDown, { passive: true });

    gsapCtx = gsap.context(() => {
        gsap.timeline({ defaults: { ease: 'power3.out' } })
            .from('[data-gsap="hero-item"]', {
                y: 22,
                opacity: 0,
                duration: 0.65,
                stagger: 0.1,
                clearProps: 'transform,opacity',
            })
            .from(
                '[data-gsap="hero-visual"]',
                {
                    y: 24,
                    scale: 0.97,
                    opacity: 0,
                    duration: 0.75,
                    clearProps: 'transform,opacity',
                },
                '-=0.45',
            );

        gsap.from('[data-gsap="layanan-header"], [data-gsap="layanan-filter"]', {
            y: 22,
            opacity: 0,
            duration: 0.6,
            stagger: 0.1,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '#layanan',
                start: 'top 84%',
                once: true,
            },
        });

        gsap.from('[data-gsap="layanan-card"]', {
            y: 24,
            opacity: 0,
            duration: 0.55,
            stagger: 0.06,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '[data-gsap="layanan-card"]',
                start: 'top 88%',
                once: true,
            },
        });

        gsap.from('[data-gsap="testimoni-header"], [data-gsap="testimoni-marquee"]', {
            y: 22,
            opacity: 0,
            duration: 0.65,
            stagger: 0.12,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '#testimoni',
                start: 'top 84%',
                once: true,
            },
        });

        gsap.from('[data-gsap="lokasi-header"]', {
            y: 22,
            opacity: 0,
            duration: 0.6,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '#lokasi',
                start: 'top 84%',
                once: true,
            },
        });

        gsap.from('[data-gsap="lokasi-card"]', {
            y: 24,
            opacity: 0,
            duration: 0.6,
            stagger: 0.12,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '[data-gsap="lokasi-card"]',
                start: 'top 78%',
                once: true,
            },
        });

        gsap.from('[data-gsap="lokasi-map"]', {
            y: 24,
            scale: 0.98,
            opacity: 0,
            duration: 0.7,
            delay: 0.15,
            ease: 'power3.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: '[data-gsap="lokasi-map"]',
                start: 'top 78%',
                once: true,
            },
        });
    }, pageRoot.value ?? undefined);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('pointerdown', handleOutsidePointerDown);
    gsapCtx?.revert();
});

const scrollToSection = (section: NavSectionId) => {
    activeSection.value = section;
    isMobileMenuOpen.value = false;
    document.getElementById(section)?.scrollIntoView({ behavior: 'smooth' });
};

const scrollToTop = () => {
    activeSection.value = 'beranda';
    isMobileMenuOpen.value = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};
</script>

<template>
    <Head title="Aurora Mom, Kids & Baby Spa Lampung" />

    <div ref="pageRoot" class="min-h-screen bg-white font-nunito text-slate-800">
        <header
            class="fixed inset-x-0 top-0 z-30 transition-all duration-300"
            :class="
                hasScrolled
                    ? 'border-b border-white/50 bg-white/65 shadow-sm backdrop-blur-md'
                    : 'border-b border-sky-100/80 bg-white shadow-sm shadow-sky-900/5'
            "
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-8 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-14"
            >
                <Link
                    :href="route('home')"
                    class="flex items-center gap-1.5 focus:outline-none sm:gap-2 lg:justify-self-start"
                    @click="isMobileMenuOpen = false"
                >
                    <img
                        src="/images/aurora-icon.png"
                        alt="Aurora Mom, Kids & Baby Spa Lampung"
                        class="h-9 w-auto shrink-0 object-contain sm:h-11"
                    />
                    <div class="flex flex-col justify-center">
                        <span
                            class="block font-aurora text-xl font-normal leading-[0.88] tracking-wide text-[#1b75bc] sm:text-2xl"
                        >
                            Aurora
                        </span>
                        <span
                            class="block font-aurora text-[11px] font-normal leading-none tracking-wide text-[#c9427b] sm:text-xs"
                        >
                            Mom, Kids &amp; Baby Spa Lampung
                        </span>
                    </div>
                </Link>

                <nav aria-label="Navigasi utama" class="hidden items-center gap-1.5 font-nunito md:flex lg:justify-self-center lg:gap-2">
                    <button
                        v-for="item in navItems"
                        :key="item.id"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm transition focus:outline-none focus:ring-2 focus:ring-sky-300 lg:px-3.5"
                        :class="
                            activeSection === item.id
                                ? 'bg-sky-100/90 font-bold text-[#0b5d94]'
                                : 'font-bold text-[#0f2342] hover:bg-sky-50 hover:text-[#0b5d94]'
                        "
                        @click="scrollToSection(item.id)"
                    >
                        <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ item.label }}</span>
                    </button>
                </nav>

                <Link
                    :href="dashboardUrl || route('login')"
                    class="hidden items-center gap-2 rounded-lg bg-[#1b75bc] px-4 py-2 font-nunito text-sm font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2 md:inline-flex lg:justify-self-end lg:px-5"
                >
                    <LogIn class="h-4 w-4" aria-hidden="true" />
                    <span>{{ authActionLabel }}</span>
                </Link>

                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-md bg-sky-100/90 text-[#0b5d94] transition hover:bg-sky-100 focus:outline-none focus:ring-2 focus:ring-sky-300 md:hidden"
                    :aria-expanded="isMobileMenuOpen"
                    aria-controls="mobile-menu"
                    aria-label="Toggle menu navigasi"
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                >
                    <X v-if="isMobileMenuOpen" class="h-5 w-5" aria-hidden="true" />
                    <Menu v-else class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-2 opacity-0"
            >
                <div
                    v-if="isMobileMenuOpen"
                    id="mobile-menu"
                    class="border-t border-sky-100/80 bg-white/95 px-4 pb-4 pt-3 shadow-lg shadow-sky-900/5 backdrop-blur-md md:hidden"
                >
                    <nav aria-label="Navigasi mobile" class="flex flex-col gap-1.5 font-nunito">
                        <button
                            v-for="item in navItems"
                            :key="item.id"
                            type="button"
                            class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2.5 text-left text-sm transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                            :class="
                                activeSection === item.id
                                    ? 'bg-sky-100/90 font-bold text-[#0b5d94]'
                                    : 'font-bold text-[#0f2342] hover:bg-sky-50 hover:text-[#0b5d94]'
                            "
                            @click="scrollToSection(item.id)"
                        >
                            <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{{ item.label }}</span>
                        </button>
                    </nav>

                    <div class="mt-3 border-t border-sky-100/80 pt-3">
                        <Link
                            :href="dashboardUrl || route('login')"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#1b75bc] px-4 py-2.5 font-nunito text-sm font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus:ring-2 focus:ring-sky-300"
                            @click="isMobileMenuOpen = false"
                        >
                            <LogIn class="h-4 w-4" aria-hidden="true" />
                            <span>{{ authActionLabel }}</span>
                        </Link>
                    </div>
                </div>
            </Transition>
        </header>

        <main>
            <section
                id="beranda"
                class="hero-backdrop relative flex min-h-dvh flex-col justify-between overflow-hidden pt-16 sm:pt-24"
            >
                <div
                    class="relative z-20 mx-auto flex w-full max-w-7xl flex-1 items-start px-5 pb-6 pt-5 sm:px-10 sm:py-6 lg:items-center lg:px-14"
                >
                    <div class="grid w-full items-center gap-6 sm:gap-10 lg:grid-cols-12 lg:gap-12">
                        <div class="lg:col-span-6">
                            <h1
                                data-gsap="hero-item"
                                class="max-w-[560px] font-heading text-[28px] font-semibold leading-[1.24] tracking-tight text-[#0f2342] sm:text-4xl lg:text-5xl lg:leading-[1.18]"
                            >
                                Sentuhan Penuh Kasih untuk Bunda dan Si Kecil
                            </h1>

                            <p data-gsap="hero-item" class="mt-3.5 max-w-[510px] text-sm font-semibold leading-[1.7] text-[#1d3b58] sm:mt-4 sm:text-base sm:leading-[1.75]">
                                Hadirkan momen nyaman bersama Aurora. Mulai dari pijat bayi, perawatan
                                anak, hingga spa relaksasi untuk Bunda, semuanya ditangani dengan
                                lembut oleh terapis bersertifikat.
                            </p>

                            <div data-gsap="hero-item" class="mt-6 flex flex-nowrap items-center gap-2 sm:mt-7 sm:gap-3.5">
                                <Link
                                    :href="dashboardUrl || route('login')"
                                    class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-[#e25d88] px-3 py-2 font-nunito text-[11.5px] font-bold text-white shadow-sm shadow-rose-900/10 transition duration-200 hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:gap-2 sm:px-6 sm:py-3 sm:text-sm"
                                >
                                    <CalendarCheck class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" aria-hidden="true" />
                                    <span>Booking Sekarang</span>
                                </Link>

                                <button
                                    type="button"
                                    class="group inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-[#ebc2d1] bg-white/85 px-3 py-2 font-nunito text-[11.5px] font-semibold text-[#b8436e] shadow-sm backdrop-blur-sm transition duration-200 hover:border-[#dea6ba] hover:bg-white focus:outline-none focus:ring-2 focus:ring-rose-200 focus:ring-offset-2 sm:gap-2 sm:px-6 sm:py-3 sm:text-sm"
                                    @click="scrollToSection('lokasi')"
                                >
                                    <span>Lihat Lokasi</span>
                                    <ArrowRight class="h-3.5 w-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-0.5 sm:h-4 sm:w-4" aria-hidden="true" />
                                </button>
                            </div>

                            <div data-gsap="hero-item" class="mt-6 flex flex-nowrap items-start justify-between gap-2 font-nunito sm:mt-9 sm:justify-start sm:gap-10">
                                <div>
                                    <p class="text-xl font-extrabold tracking-tight text-[#0f2342] sm:text-[34px]">
                                        100+
                                    </p>
                                    <p class="mt-0.5 whitespace-nowrap text-[10px] font-bold leading-snug text-[#c94270] sm:mt-1 sm:text-sm">
                                        Costumer Kami
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xl font-extrabold tracking-tight text-[#0f2342] sm:text-[34px]">
                                        8+
                                    </p>
                                    <p class="mt-0.5 whitespace-nowrap text-[10px] font-bold leading-snug text-[#c94270] sm:mt-1 sm:text-sm">
                                        Tahun Berpengalaman
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xl font-extrabold tracking-tight text-[#0f2342] sm:text-[34px]">
                                        10+
                                    </p>
                                    <p class="mt-0.5 whitespace-nowrap text-[10px] font-bold leading-snug text-[#c94270] sm:mt-1 sm:text-sm">
                                        Layanan Tersedia
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div data-gsap="hero-visual" class="mt-12 px-2 sm:mt-16 sm:px-4 lg:col-span-6 lg:mt-0 lg:px-0">
                            <div class="relative mx-auto max-w-[540px] lg:ml-auto lg:mr-4">
                                <!-- Pastel rainbow & smiling cloud decoration at top-right corner -->
                                <svg
                                    class="pointer-events-none absolute -top-14 -right-1 z-20 h-14 w-28 rotate-[10deg] sm:-top-[5.25rem] sm:-right-2 sm:h-20 sm:w-40"
                                    viewBox="2 22 158 78"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M28 92 A62 62 0 0 1 152 92"
                                        stroke="#f9a8d4"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M38 92 A52 52 0 0 1 142 92"
                                        stroke="#fde68a"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M48 92 A42 42 0 0 1 132 92"
                                        stroke="#bbf7d0"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M58 92 A32 32 0 0 1 122 92"
                                        stroke="#7dd3fc"
                                        stroke-width="8"
                                        stroke-linecap="round"
                                    />
                                    <path
                                        d="M16 94c-7 0-12-5-12-11s5-11 11-11c1-9 9-16 18-16 10 0 18 7 19 17 6 1 10 5 10 11 0 6-5 10-11 10H16Z"
                                        fill="#ffffff"
                                    />
                                    <circle cx="29" cy="80" r="1.8" fill="#334155" />
                                    <circle cx="40" cy="80" r="1.8" fill="#334155" />
                                    <path
                                        d="M31 84c1.5 2 5.5 2 7 0"
                                        stroke="#334155"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                    />
                                </svg>

                                <div
                                    class="relative z-10 aspect-[3/2] w-full overflow-hidden rounded-3xl shadow-xl shadow-sky-900/10"
                                >
                                    <img
                                        src="/images/hero-baby-spa.jpg"
                                        alt="Terapis Aurora Mom, Kids & Baby Spa sedang memberikan pijat bayi lembut"
                                        class="h-full w-full object-cover object-center"
                                        loading="eager"
                                        decoding="async"
                                    />
                                </div>

                                <!-- Floating card 1: 100% Aman -->
                                <div
                                    class="pointer-events-none absolute -left-2 -top-3 z-20 -rotate-3 sm:-left-7 sm:-top-5"
                                >
                                    <div
                                        class="animate-float-slow flex items-center gap-2 rounded-xl border border-white/80 bg-white/65 px-2.5 py-2 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:gap-2.5 sm:rounded-2xl sm:bg-white/55 sm:px-3.5 sm:py-2.5"
                                    >
                                        <div
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/90 text-[#0277b6] sm:h-9 sm:w-9 sm:rounded-xl"
                                        >
                                            <ShieldCheck class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                        </div>
                                        <div class="leading-tight">
                                            <p class="text-[11px] font-extrabold text-slate-800 sm:text-sm">
                                                100% Aman
                                            </p>
                                            <p class="text-[10px] font-medium text-slate-600 sm:text-[11px]">
                                                Produk organik
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Floating card 2: Rating -->
                                <div
                                    class="pointer-events-none absolute -left-2 bottom-4 z-20 -rotate-1 sm:-left-7 sm:bottom-8"
                                >
                                    <div
                                        class="animate-float-medium rounded-xl border border-white/80 bg-white/65 px-2.5 py-2 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:rounded-2xl sm:bg-white/55 sm:px-3.5 sm:py-2.5"
                                    >
                                        <div class="flex items-center gap-0.5">
                                            <CuteStarIcon
                                                v-for="n in 5"
                                                :key="n"
                                                class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4"
                                            />
                                        </div>
                                        <p class="mt-1 text-[11px] font-bold text-slate-700 sm:text-xs">
                                            4.9 / 5.0 Rating
                                        </p>
                                    </div>
                                </div>

                                <!-- Floating card 3: Terapis Ahli -->
                                <div
                                    class="pointer-events-none absolute -bottom-3 -right-2 z-20 rotate-2 sm:-bottom-5 sm:-right-4"
                                >
                                    <div
                                        class="animate-float-slow-delayed flex items-center gap-2 rounded-xl border border-white/80 bg-white/65 px-2.5 py-2 shadow-lg shadow-slate-900/10 backdrop-blur-md sm:gap-2.5 sm:rounded-2xl sm:bg-white/55 sm:px-3.5 sm:py-2.5"
                                    >
                                        <div
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100/90 text-rose-600 sm:h-9 sm:w-9 sm:rounded-xl"
                                        >
                                            <Award class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                        </div>
                                        <div class="leading-tight">
                                            <p class="text-[11px] font-extrabold text-slate-800 sm:text-sm">
                                                Terapis Ahli
                                            </p>
                                            <p class="text-[10px] font-medium text-slate-600 sm:text-[11px]">
                                                Bersertifikat
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative z-20 pb-5 pt-4 text-center sm:pb-7 sm:pt-2">
                    <button
                        type="button"
                        class="animate-float-scroll inline-flex flex-col items-center gap-1 text-[11px] font-bold uppercase tracking-widest transition-colors duration-300 hover:text-sky-400 focus:outline-none"
                        :class="hasScrolled ? 'text-sky-400' : 'text-slate-500/80'"
                        @click="scrollToSection('layanan')"
                    >
                        <span>Scroll</span>
                        <ArrowDown class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <!-- Fluffy white clouds bottom divider matching reference -->
                <svg
                    class="hero-clouds pointer-events-none absolute inset-x-0 bottom-0 z-10 h-14 w-full sm:h-24 lg:h-32"
                    viewBox="0 0 1440 160"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M0,120 C55,70 130,65 185,105 C235,55 325,58 370,108 C425,78 495,88 535,124 C605,98 680,104 735,130 C810,96 905,98 965,126 C1030,72 1125,68 1190,106 C1255,45 1365,40 1440,88 L1440,160 L0,160 Z"
                        fill="#ffffff"
                        fill-opacity="0.65"
                    />
                    <path
                        d="M0,136 C65,92 155,88 215,126 C270,84 360,92 415,132 C475,106 550,115 600,142 C670,122 755,125 815,144 C885,116 975,118 1035,140 C1100,92 1195,88 1265,122 C1330,68 1400,72 1440,105 L1440,160 L0,160 Z"
                        fill="#ffffff"
                    />
                </svg>
            </section>

            <LayananPage :treatments="props.treatments" />

            <TestimoniPage />

            <section id="lokasi" class="scroll-mt-16 bg-gradient-to-b from-[#f3f8fe] via-[#f7fafe] to-[#f8fbff] py-12 font-nunito sm:py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-5 sm:px-10 lg:px-14">
                    <div data-gsap="lokasi-header" class="mx-auto max-w-xl text-center">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-100/80 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#0277b6]"
                        >
                            <MapPin class="h-3.5 w-3.5" aria-hidden="true" />
                            Lokasi Kami
                        </span>
                        <h2
                            class="mt-4 font-heading text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl lg:text-4xl"
                        >
                            Lokasi <span class="text-[#1b75bc]">Aurora Baby Spa</span>
                        </h2>
                        <p class="mt-3 font-nunito text-sm leading-relaxed text-slate-500 sm:text-base">
                            Kami berlokasi strategis dan mudah dijangkau. Jangan ragu untuk
                            menghubungi kami kapan saja.
                        </p>
                    </div>

                    <div class="mt-8 grid items-stretch gap-5 sm:mt-12 sm:gap-6 lg:grid-cols-12 lg:gap-8">
                        <div class="flex flex-col gap-4 sm:gap-5 lg:col-span-5">
                            <div
                                data-gsap="lokasi-card"
                                class="rounded-2xl border border-sky-100/90 bg-white p-5 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-6"
                            >
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100/90 text-[#0277b6]"
                                    >
                                        <MapPin class="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <h3 class="font-heading text-lg font-semibold text-[#1b75bc]">
                                        Lokasi Kami
                                    </h3>
                                </div>
                                <p class="mt-3.5 font-nunito text-sm leading-relaxed text-slate-600 sm:mt-4">
                                    Jl. Sam Ratulangi No. 25, Gedong Air<br />
                                    Kec. Tanjung Karang Barat, Kota Bandar Lampung, Lampung 35151
                                </p>
                            </div>

                            <div
                                data-gsap="lokasi-card"
                                class="flex flex-1 flex-col justify-between rounded-2xl border border-sky-100/90 bg-white p-5 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-6"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-3.5">
                                        <div
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100/90 text-rose-500"
                                        >
                                            <Clock class="h-5 w-5" aria-hidden="true" />
                                        </div>
                                        <h3 class="font-heading text-lg font-semibold text-[#1b75bc]">
                                            Jam Operasional
                                        </h3>
                                    </div>

                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-600"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                        Buka Setiap Hari
                                    </span>
                                </div>

                                <div class="mt-5 flex items-center justify-between text-sm sm:mt-6">
                                    <span class="font-medium text-slate-600">Senin - Minggu</span>
                                    <span class="font-bold text-[#0277b6]">{{ bookingRangeLabel }}</span>
                                </div>
                            </div>
                        </div>

                        <div
                            data-gsap="lokasi-map"
                            class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm shadow-sky-900/5 lg:col-span-7"
                        >
                            <iframe
                                :src="googleMapsEmbedUrl"
                                class="h-full min-h-[260px] w-full border-0 sm:min-h-[340px]"
                                loading="lazy"
                                allowfullscreen
                                referrerpolicy="no-referrer-when-downgrade"
                                title="Peta Lokasi Aurora Mom, Kids &amp; Baby Spa Lampung"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-[#252f3f] font-nunito text-slate-400">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-5 px-5 pb-16 pt-8 sm:px-10 sm:py-8 lg:flex-row lg:gap-6 lg:px-14 lg:py-7"
            >
                <div
                    class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 font-nunito text-xs font-medium lg:order-2 sm:text-[13px]"
                >
                    <button
                        type="button"
                        class="transition hover:text-slate-200 focus:outline-none"
                    >
                        Kebijakan Privasi
                    </button>
                    <button
                        type="button"
                        class="transition hover:text-slate-200 focus:outline-none"
                    >
                        Syarat &amp; Ketentuan
                    </button>
                </div>

                <div class="flex flex-col items-center gap-2.5 sm:flex-row sm:gap-3 lg:order-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Sosial Media
                    </span>
                    <div class="flex items-center gap-2.5 sm:gap-2">
                        <a
                            href="https://www.instagram.com/aurorababymomspabdl?avpt=OHNmbDhneWdnM3h5"
                            aria-label="Instagram Aurora Baby Spa"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-600/70 bg-slate-700/40 text-slate-300 transition hover:border-slate-500 hover:bg-slate-700 hover:text-white"
                        >
                            <Instagram class="h-4 w-4" aria-hidden="true" />
                        </a>
                        <a
                            href="https://www.tiktok.com/@aurorababymomspabdl?is_from_webapp=1&sender_device=pc"
                            aria-label="TikTok Aurora Baby Spa"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-600/70 bg-slate-700/40 text-slate-300 transition hover:border-slate-500 hover:bg-slate-700 hover:text-white"
                        >
                            <svg
                                class="h-4 w-4 fill-current"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15.3 6.34 6.34 0 0 0 9.49 21.64a6.34 6.34 0 0 0 6.34-6.34V8.7a8.18 8.18 0 0 0 4.76 1.52V6.77a4.82 4.82 0 0 1-1-.08Z"
                                />
                            </svg>
                        </a>
                        <a
                            href="mailto:aurorababymomspalampung@gmail.com"
                            aria-label="Email Aurora Baby Spa"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-600/70 bg-slate-700/40 text-slate-300 transition hover:border-slate-500 hover:bg-slate-700 hover:text-white"
                        >
                            <Mail class="h-4 w-4" aria-hidden="true" />
                        </a>
                    </div>
                </div>

                <p
                    class="w-full border-t border-slate-700/60 pt-4 text-center font-nunito text-xs font-medium lg:order-1 lg:w-auto lg:border-0 lg:pt-0 lg:text-left sm:text-[13px]"
                >
                    &copy; {{ currentYear }} Aurora Baby Spa. Semua hak dilindungi.
                </p>
            </div>
        </footer>

        <div class="fixed bottom-3 right-3 z-40 flex flex-col items-end gap-2 sm:bottom-6 sm:right-6 sm:gap-3">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="translate-y-2 opacity-0"
            >
                <button
                    v-if="showBackToTop"
                    type="button"
                    aria-label="Kembali ke atas"
                    class="mr-1 flex h-9 w-9 items-center justify-center rounded-full border border-sky-200 bg-white/95 text-[#0277b6] shadow-md shadow-sky-900/10 backdrop-blur-sm transition hover:scale-105 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2 sm:h-10 sm:w-10"
                    @click="scrollToTop"
                >
                    <ArrowUp class="h-4 w-4 sm:h-[18px] sm:w-[18px]" aria-hidden="true" />
                </button>
            </Transition>

            <div
                ref="waWidgetRef"
                class="flex touch-pan-y items-center justify-end gap-2"
                @pointerenter="handleWaPointerEnter"
                @pointerleave="handleWaPointerLeave"
                @focusin="isWaBubbleOpen = true"
                @focusout="handleWaFocusOut"
                @touchstart.passive="handleWaTouchStart"
                @touchend="handleWaTouchEnd"
            >
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-x-4 scale-95 opacity-0"
                    enter-to-class="translate-x-0 scale-100 opacity-100"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="translate-x-0 scale-100 opacity-100"
                    leave-to-class="translate-x-4 scale-95 opacity-0"
                >
                    <a
                        v-if="isWaBubbleOpen"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex h-11 items-center gap-2 rounded-full border border-sky-100 bg-white/95 pl-1.5 pr-3.5 shadow-[0_8px_24px_-6px_rgba(15,35,66,0.18)] backdrop-blur-md transition hover:border-emerald-200 hover:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-300 sm:h-12 sm:gap-2.5 sm:pl-2 sm:pr-4"
                    >
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[#128C7E] ring-1 ring-emerald-200/80 sm:h-8 sm:w-8">
                            <MessageCircle class="h-3.5 w-3.5 sm:h-4 sm:w-4" aria-hidden="true" />
                        </span>
                        <span class="text-left leading-tight">
                            <span class="block text-[10px] font-medium text-slate-500 sm:text-[11px]">
                                Jika ada pertanyaan?
                            </span>
                            <span class="block text-xs font-extrabold text-[#128C7E] sm:text-[13px]">
                                Chat Saja...
                            </span>
                        </span>
                    </a>
                </Transition>

                <a
                    :href="whatsappUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Hubungi Admin via WhatsApp"
                    :aria-expanded="isWaBubbleOpen"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#25D366] to-[#128C7E] text-white shadow-md shadow-emerald-500/25 ring-2 ring-emerald-500/15 transition duration-200 hover:scale-105 hover:shadow-xl hover:shadow-emerald-500/35 focus:outline-none focus:ring-4 focus:ring-emerald-300 sm:h-12 sm:w-12 sm:shadow-lg sm:shadow-emerald-500/30 sm:ring-[3px]"
                    @pointerdown="handleWaPointerDown"
                    @click="handleWaButtonClick"
                >
                    <svg
                        class="h-5 w-5 fill-current sm:h-6 sm:w-6"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            d="M12.04 2a9.94 9.94 0 0 0-8.46 15.16L2 22l4.98-1.54A9.96 9.96 0 1 0 12.04 2Zm0 18.14a8.18 8.18 0 0 1-4.17-1.14l-.3-.18-2.95.91.94-2.87-.19-.31a8.18 8.18 0 1 1 6.67 3.59Zm4.49-6.13c-.25-.12-1.46-.72-1.69-.8-.22-.08-.39-.12-.55.12-.17.25-.63.8-.78.96-.14.17-.28.19-.53.06-.25-.12-1.04-.38-1.98-1.22-.73-.65-1.22-1.46-1.36-1.7-.15-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.55-1.33-.76-1.82-.2-.48-.4-.41-.55-.42h-.47c-.17 0-.43.06-.66.31-.22.25-.86.84-.86 2.05s.88 2.38 1 2.54c.13.17 1.73 2.64 4.19 3.7.59.25 1.04.41 1.4.52.59.19 1.12.16 1.54.1.47-.07 1.46-.6 1.66-1.17.21-.58.21-1.07.15-1.17-.07-.11-.23-.17-.48-.29Z"
                        />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</template>

<style scoped>
.hero-backdrop {
    background: linear-gradient(
        180deg,
        #8fd1f8 0%,
        #b5e1fc 45%,
        #ccebfb 82%,
        #d9f0fe 100%
    );
}

.hero-clouds {
    filter: drop-shadow(0 -6px 18px rgba(27, 117, 188, 0.08));
}

@keyframes float-gentle {
    0%,
    100% {
        transform: translate3d(0, 0, 0);
    }
    50% {
        transform: translate3d(0, -12px, 0);
    }
}

.animate-float-slow {
    animation: float-gentle 4s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
    will-change: transform;
}

.animate-float-medium {
    animation: float-gentle 3.6s cubic-bezier(0.45, 0.05, 0.55, 0.95) -1.2s infinite;
    will-change: transform;
}

.animate-float-slow-delayed {
    animation: float-gentle 4.4s cubic-bezier(0.45, 0.05, 0.55, 0.95) -2.2s infinite;
    will-change: transform;
}

@keyframes float-scroll {
    0%,
    100% {
        transform: translate3d(0, 0, 0);
    }
    50% {
        transform: translate3d(0, -8px, 0);
    }
}

.animate-float-scroll {
    animation: float-scroll 2.8s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
    will-change: transform;
}
</style>
