<script setup lang="ts">
import ApplicationLogo from '@/components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowRight,
    ArrowUp,
    Award,
    Clock,
    Image as ImageIcon,
    Instagram,
    LogIn,
    Mail,
    MapPin,
    ShieldCheck,
    Sparkles,
    Star,
} from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

defineProps<{
    dashboardUrl?: string | null;
}>();

const activeSection = ref<'beranda' | 'lokasi'>('beranda');
const hasScrolled = ref(false);
const showBackToTop = ref(false);
const currentYear = new Date().getFullYear();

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
    if (lokasiEl && lokasiEl.getBoundingClientRect().top <= window.innerHeight * 0.45) {
        activeSection.value = 'lokasi';
    } else {
        activeSection.value = 'beranda';
    }
};

onMounted(() => {
    handleScroll();
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

const scrollToSection = (section: 'beranda' | 'lokasi') => {
    activeSection.value = section;
    document.getElementById(section)?.scrollIntoView({ behavior: 'smooth' });
};

const scrollToTop = () => {
    activeSection.value = 'beranda';
    window.scrollTo({ top: 0, behavior: 'smooth' });
};
</script>

<template>
    <Head title="Aurora Mom, Kids & Baby Spa Lampung" />

    <div class="min-h-screen bg-white font-hero text-slate-800">
        <header
            class="sticky top-0 z-30 border-b border-sky-100/70 bg-white/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-3.5 sm:px-10 lg:px-14"
            >
                <Link
                    :href="route('home')"
                    class="flex items-center gap-2.5 focus:outline-none"
                >
                    <ApplicationLogo class="h-10 w-auto shrink-0 sm:h-11" />
                    <div class="flex flex-col justify-center">
                        <span class="block text-lg font-extrabold leading-tight tracking-tight text-[#086996] sm:text-[19px]">
                            Aurora
                        </span>
                        <span class="block text-[11px] font-bold leading-tight text-[#e5689b]">
                            Mom, Kids &amp; Baby Spa Lampung
                        </span>
                    </div>
                </Link>

                <nav aria-label="Navigasi utama" class="flex items-center gap-1 sm:gap-2">
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-sm transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                        :class="
                            activeSection === 'beranda'
                                ? 'bg-sky-50 font-bold text-sky-700'
                                : 'font-medium text-slate-600 hover:bg-sky-50/70 hover:text-sky-700'
                        "
                        @click="scrollToSection('beranda')"
                    >
                        Beranda
                    </button>
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-sm transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                        :class="
                            activeSection === 'lokasi'
                                ? 'bg-sky-50 font-bold text-sky-700'
                                : 'font-medium text-slate-600 hover:bg-sky-50/70 hover:text-sky-700'
                        "
                        @click="scrollToSection('lokasi')"
                    >
                        Lokasi
                    </button>
                </nav>

                <Link
                    :href="dashboardUrl || route('login')"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#0277b6] px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-sky-900/15 transition hover:bg-[#036499] focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
                >
                    <LogIn class="h-4 w-4" aria-hidden="true" />
                    <span>{{ dashboardUrl ? 'Dashboard' : 'Masuk / Daftar' }}</span>
                </Link>
            </div>
        </header>

        <main>
            <section
                id="beranda"
                class="hero-backdrop relative flex min-h-[calc(100dvh-73px)] flex-col justify-between overflow-hidden"
            >
                <div
                    class="mx-auto flex w-full max-w-7xl flex-1 items-center px-6 pb-4 pt-8 sm:px-10 lg:px-14 lg:py-10"
                >
                    <div class="grid w-full items-center gap-10 lg:grid-cols-12 lg:gap-14">
                        <div class="lg:col-span-6">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-sky-100/90 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#0277b6]"
                            >
                                <Sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                                Profesional &amp; Terpercaya
                            </span>

                            <h1
                                class="mt-5 max-w-[560px] font-hero text-3xl font-extrabold leading-[1.28] tracking-normal text-slate-900 sm:text-4xl sm:leading-[1.28] lg:text-[44px] lg:leading-[1.26]"
                            >
                                Perawatan Mom, Kids &amp; Baby Spa Premium untuk Ibu &amp; Si Kecil
                            </h1>

                            <p class="mt-5 max-w-[490px] text-sm leading-[1.75] text-slate-600 sm:text-[15px]">
                                Aurora Mom, Kids &amp; Baby Spa menghadirkan pengalaman spa terbaik
                                untuk ibu, anak-anak, dan bayi Anda dengan terapis bersertifikat,
                                produk organik aman, dan suasana yang nyaman &amp; menenangkan.
                            </p>

                            <div class="mt-7 flex flex-wrap items-center gap-4">
                                <Link
                                    :href="dashboardUrl || route('login')"
                                    class="inline-flex items-center gap-2 rounded-xl bg-[#0277b6] px-6 py-3 text-sm font-bold text-white shadow-md shadow-sky-900/15 transition hover:bg-[#036499] focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
                                >
                                    <LogIn class="h-4 w-4" aria-hidden="true" />
                                    Booking Sekarang
                                </Link>

                                <button
                                    type="button"
                                    class="group inline-flex items-center gap-2 rounded-xl border border-[#e7c5d4] bg-white/75 px-6 py-3 text-sm font-semibold text-[#9d4a6e] backdrop-blur-sm transition duration-200 hover:border-[#d9a7be] hover:bg-rose-50/60 focus:outline-none focus:ring-2 focus:ring-rose-200 focus:ring-offset-2"
                                    @click="scrollToSection('lokasi')"
                                >
                                    Lihat Lokasi
                                    <ArrowRight class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                                </button>
                            </div>

                            <div class="mt-8 flex flex-wrap items-center gap-10">
                                <div>
                                    <p class="text-2xl font-extrabold tracking-tight text-[#0277b6]">
                                        500+
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium text-slate-500">
                                        Bayi Bahagia
                                    </p>
                                </div>
                                <div>
                                    <p class="flex items-center gap-1 text-2xl font-extrabold tracking-tight text-[#0277b6]">
                                        4.9
                                        <Star class="h-4 w-4 fill-[#0277b6] text-[#0277b6]" aria-hidden="true" />
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium text-slate-500">
                                        Rating Rata-rata
                                    </p>
                                </div>
                                <div>
                                    <p class="text-2xl font-extrabold tracking-tight text-[#0277b6]">
                                        5+
                                    </p>
                                    <p class="mt-0.5 text-xs font-medium text-slate-500">
                                        Tahun Berpengalaman
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="px-3 sm:px-4 lg:col-span-6 lg:px-0">
                            <div class="relative mx-auto max-w-[540px] lg:ml-auto lg:mr-4">
                                <div
                                    class="flex aspect-[3/2] w-full flex-col items-center justify-center rounded-3xl border-2 border-dashed border-gray-300 bg-gray-100/90 p-6 text-center text-gray-500 shadow-xl shadow-sky-900/5"
                                >
                                    <ImageIcon class="h-10 w-10 text-gray-400" aria-hidden="true" />
                                    <p class="mt-2 text-sm font-semibold text-gray-500">
                                        720 &times; 480 px
                                    </p>
                                </div>

                                <!-- Floating card 1: 100% Aman -->
                                <div
                                    class="pointer-events-none absolute -left-4 -top-4 -rotate-3 sm:-left-7 sm:-top-5"
                                >
                                    <div
                                        class="animate-float-slow flex items-center gap-2.5 rounded-2xl border border-white/80 bg-white/45 px-3.5 py-2.5 shadow-lg shadow-slate-900/10 backdrop-blur-md"
                                    >
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100/90 text-[#0277b6]"
                                        >
                                            <ShieldCheck class="h-5 w-5" aria-hidden="true" />
                                        </div>
                                        <div class="leading-tight">
                                            <p class="text-xs font-extrabold text-slate-800 sm:text-sm">
                                                100% Aman
                                            </p>
                                            <p class="text-[11px] font-medium text-slate-600">
                                                Produk organik
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Floating card 2: Rating -->
                                <div
                                    class="pointer-events-none absolute -left-4 bottom-6 -rotate-1 sm:-left-7 sm:bottom-8"
                                >
                                    <div
                                        class="animate-float-medium rounded-2xl border border-white/80 bg-white/45 px-3.5 py-2.5 shadow-lg shadow-slate-900/10 backdrop-blur-md"
                                    >
                                        <div class="flex items-center gap-0.5">
                                            <Star
                                                v-for="n in 5"
                                                :key="n"
                                                class="h-3.5 w-3.5 fill-amber-400 text-amber-400"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <p class="mt-1 text-xs font-bold text-slate-700">
                                            4.9 / 5.0 Rating
                                        </p>
                                    </div>
                                </div>

                                <!-- Floating card 3: Terapis Ahli -->
                                <div
                                    class="pointer-events-none absolute -bottom-4 -right-3 rotate-2 sm:-bottom-5 sm:-right-4"
                                >
                                    <div
                                        class="animate-float-slow-delayed flex items-center gap-2.5 rounded-2xl border border-white/80 bg-white/45 px-3.5 py-2.5 shadow-lg shadow-slate-900/10 backdrop-blur-md"
                                    >
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100/90 text-rose-600"
                                        >
                                            <Award class="h-5 w-5" aria-hidden="true" />
                                        </div>
                                        <div class="leading-tight">
                                            <p class="text-xs font-extrabold text-slate-800 sm:text-sm">
                                                Terapis Ahli
                                            </p>
                                            <p class="text-[11px] font-medium text-slate-600">
                                                Bersertifikat
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pb-5 pt-2 text-center">
                    <button
                        type="button"
                        class="animate-float-scroll inline-flex flex-col items-center gap-1 text-[11px] font-bold uppercase tracking-widest transition-colors duration-300 hover:text-sky-400 focus:outline-none"
                        :class="hasScrolled ? 'text-sky-400' : 'text-slate-400'"
                        @click="scrollToSection('lokasi')"
                    >
                        <span>Scroll</span>
                        <ArrowDown class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
            </section>

            <section id="lokasi" class="border-t border-sky-100/70 bg-[#f8fbff] py-16 lg:py-20">
                <div class="mx-auto max-w-7xl px-6 sm:px-10 lg:px-14">
                    <div class="mx-auto max-w-xl text-center">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-100/80 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#0277b6]"
                        >
                            <MapPin class="h-3.5 w-3.5" aria-hidden="true" />
                            Lokasi Kami
                        </span>
                        <h2
                            class="mt-4 font-hero text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl"
                        >
                            Lokasi <span class="text-[#0277b6]">Aurora Baby Spa</span>
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-slate-500 sm:text-base">
                            Kami berlokasi strategis dan mudah dijangkau. Jangan ragu untuk
                            menghubungi kami kapan saja.
                        </p>
                    </div>

                    <div class="mt-12 grid items-stretch gap-6 lg:grid-cols-12 lg:gap-8">
                        <div class="flex flex-col gap-5 lg:col-span-5">
                            <div
                                class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm shadow-sky-900/5"
                            >
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100/90 text-[#0277b6]"
                                    >
                                        <MapPin class="h-5 w-5" aria-hidden="true" />
                                    </div>
                                    <h3 class="font-hero text-base font-bold text-slate-800">
                                        Lokasi Kami
                                    </h3>
                                </div>
                                <p class="mt-4 text-sm leading-relaxed text-slate-600">
                                    Jl. Sam Ratulangi No. 25, Gedong Air<br />
                                    Kec. Tanjung Karang Barat, Kota Bandar Lampung, Lampung 35151
                                </p>
                            </div>

                            <div
                                class="flex flex-1 flex-col justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm shadow-sky-900/5"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-3.5">
                                        <div
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100/90 text-rose-500"
                                        >
                                            <Clock class="h-5 w-5" aria-hidden="true" />
                                        </div>
                                        <h3 class="font-hero text-base font-bold text-slate-800">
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

                                <div class="mt-6 flex items-center justify-between text-sm">
                                    <span class="font-medium text-slate-600">Senin - Minggu</span>
                                    <span class="font-bold text-[#0277b6]">08:00 - 20:00</span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm shadow-sky-900/5 lg:col-span-7"
                        >
                            <iframe
                                :src="googleMapsEmbedUrl"
                                class="h-full min-h-[300px] w-full border-0 sm:min-h-[340px]"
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

        <footer class="bg-[#252f3f] text-slate-400">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-6 py-7 sm:flex-row sm:px-10 lg:px-14"
            >
                <p class="text-center text-xs sm:text-left sm:text-[13px]">
                    &copy; {{ currentYear }} Aurora Baby Spa. Semua hak dilindungi.
                </p>

                <div class="flex items-center gap-6 text-xs sm:text-[13px]">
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

                <div class="flex items-center gap-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Sosial Media
                    </span>
                    <div class="flex items-center gap-2">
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
            </div>
        </footer>

        <div class="fixed bottom-5 right-5 z-40 flex flex-col items-center gap-3 sm:bottom-6 sm:right-6">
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
                    class="flex h-11 w-11 items-center justify-center rounded-full border border-sky-200 bg-white/95 text-[#0277b6] shadow-md shadow-sky-900/10 backdrop-blur-sm transition hover:scale-105 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
                    @click="scrollToTop"
                >
                    <ArrowUp class="h-5 w-5" aria-hidden="true" />
                </button>
            </Transition>

            <a
                :href="whatsappUrl"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Hubungi Admin via WhatsApp"
                class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#25D366] to-[#128C7E] text-white shadow-lg shadow-emerald-500/30 ring-4 ring-emerald-500/15 transition duration-200 hover:scale-105 hover:shadow-xl hover:shadow-emerald-500/35 focus:outline-none focus:ring-4 focus:ring-emerald-300"
            >
                <svg
                    class="h-7 w-7 fill-current"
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
</template>

<style scoped>
.hero-backdrop {
    background:
        radial-gradient(circle at 12% 18%, rgba(224, 242, 254, 0.7) 0%, rgba(224, 242, 254, 0) 48%),
        radial-gradient(circle at 86% 78%, rgba(254, 205, 211, 0.45) 0%, rgba(254, 205, 211, 0) 46%),
        #f8fbff;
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
