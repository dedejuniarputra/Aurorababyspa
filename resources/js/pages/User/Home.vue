<script setup lang="ts">
import Modal from '@/components/Modal.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import UserLayout from '@/layouts/UserLayout.vue';
import { animateSoftReveal } from '@/lib/userPageMotion';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Baby, Calendar, Check, Gift, Heart, Image as ImageIcon, Info, User, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

type CardType = 'mom' | 'baby';

interface ArticleItem {
    id: number;
    category: string;
    categoryColor: string;
    placeholderBg: string;
    title: string;
    summary: string;
}

// shortcut: default momStamps & babyStamps to 1 as sample preview until backend loyalty stamps ship
const props = withDefaults(
    defineProps<{
        title?: string;
        momStamps?: number;
        babyStamps?: number;
        babyBirthDate?: string | null;
        babyGender?: 'Laki' | 'Perempuan' | null;
    }>(),
    {
        title: 'Home',
        momStamps: 1,
        babyStamps: 1,
        babyBirthDate: null,
        babyGender: 'Laki',
    },
);

const TOTAL_STAMPS = 10;
const RING_CIRCUMFERENCE = 2 * Math.PI * 27;

const CARD_THEMES: Record<
    CardType,
    {
        label: string;
        discount: string;
        headerGradient: string;
        accentText: string;
        filledCircle: string;
        emptyCircle: string;
        rewardCircle: string;
        rewardCircleDone: string;
        rewardText: string;
        emptyBanner: string;
    }
> = {
    mom: {
        label: 'Mom',
        discount: '5%',
        headerGradient: 'from-[#c94270] to-[#a12b55]',
        accentText: 'text-[#c94270]',
        filledCircle: 'bg-gradient-to-br from-[#e25d88] to-[#b5305d] text-white ring-2 ring-white shadow-[0_4px_12px_-2px_rgba(201,66,112,0.45)]',
        emptyCircle: 'border border-dashed border-rose-200 bg-rose-50/70 text-rose-300',
        rewardCircle: 'border-2 border-dashed border-[#1b75bc] bg-sky-50 text-[#1b75bc]',
        rewardCircleDone: 'bg-[#1b75bc] text-white shadow-md',
        rewardText: 'text-[#1b75bc]',
        emptyBanner: 'border-rose-200/90 bg-rose-50/60',
    },
    baby: {
        label: 'Baby',
        discount: '15%',
        headerGradient: 'from-[#1b75bc] to-[#0e5a96]',
        accentText: 'text-[#1b75bc]',
        filledCircle: 'bg-gradient-to-br from-[#1b75bc] to-[#125a96] text-white ring-2 ring-white shadow-[0_4px_12px_-2px_rgba(27,117,188,0.45)]',
        emptyCircle: 'border border-dashed border-sky-200 bg-sky-50/70 text-sky-300',
        rewardCircle: 'border-2 border-dashed border-[#e25d88] bg-rose-50 text-[#c94270]',
        rewardCircleDone: 'bg-[#e25d88] text-white shadow-md',
        rewardText: 'text-[#c94270]',
        emptyBanner: 'border-sky-200/90 bg-sky-50/60',
    },
};

const clampStamps = (value: number) => Math.min(TOTAL_STAMPS, Math.max(0, Math.floor(value)));

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const activeCard = ref<CardType>('baby');
const medicalCardRef = ref<HTMLElement | null>(null);
const stampSectionRef = ref<HTMLElement | null>(null);

watch(activeCard, () => {
    nextTick(() => {
        animateSoftReveal(medicalCardRef.value);
        animateSoftReveal(stampSectionRef.value);
    });
});
const momFilled = computed(() => clampStamps(props.momStamps));
const babyFilled = computed(() => clampStamps(props.babyStamps));
const filledStamps = computed(() => (activeCard.value === 'mom' ? momFilled.value : babyFilled.value));
const remainingStamps = computed(() => Math.max(0, TOTAL_STAMPS - filledStamps.value));
const ringDashOffset = computed(() => RING_CIRCUMFERENCE * (1 - filledStamps.value / TOTAL_STAMPS));
const cardMeta = computed(() => CARD_THEMES[activeCard.value]);

const DAY_NAMES_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const MONTH_NAMES_ID = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const now = ref(new Date());
let clockTimer: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    clockTimer = setInterval(() => {
        now.value = new Date();
    }, 60_000);
});

onBeforeUnmount(() => {
    if (clockTimer) clearInterval(clockTimer);
});

const greetingText = computed(() => {
    const hour = now.value.getHours();
    if (hour >= 4 && hour < 11) return 'Selamat pagi';
    if (hour >= 11 && hour < 15) return 'Selamat siang';
    if (hour >= 15 && hour < 18) return 'Selamat sore';
    return 'Selamat malam';
});

const formattedToday = computed(() => {
    const d = now.value;
    const day = DAY_NAMES_ID[d.getDay()];
    const month = MONTH_NAMES_ID[d.getMonth()].slice(0, 3);
    return `${day}, ${d.getDate()} ${month} ${d.getFullYear()}`;
});

const displayBirthDate = computed(() => {
    if (props.babyBirthDate) return props.babyBirthDate;
    const raw = user.value?.child_birth_date?.slice(0, 10);
    if (!raw) return 'Belum diisi';
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
    if (!match) return raw;
    const monthName = MONTH_NAMES_ID[Number(match[2]) - 1];
    return monthName ? `${Number(match[3])} ${monthName} ${match[1]}` : raw;
});

const displayGender = computed(() => user.value?.child_gender || props.babyGender || 'Belum diisi');

const showInfoModal = ref(false);
const showDiscountModal = ref(false);
const showAllArticles = ref(false);
const activeArticle = ref<ArticleItem | null>(null);

// shortcut: placeholder articles for Home feed until admin article CRUD & storage ship
const PLACEHOLDER_ARTICLES: ArticleItem[] = [
    {
        id: 1,
        category: 'Baby Spa',
        categoryColor: 'text-[#1b75bc]',
        placeholderBg: 'bg-sky-50 text-sky-400',
        title: 'Manfaat Baby Swim untuk Motorik dan Kualitas Tidur Si Kecil',
        summary: 'Aktivitas berenang ringan di air hangat membantu melatih keseimbangan, kekuatan otot, serta membuat tidur bayi lebih nyenyak.',
    },
    {
        id: 2,
        category: 'Pijat Bayi',
        categoryColor: 'text-[#c94270]',
        placeholderBg: 'bg-rose-50 text-rose-400',
        title: 'Kapan Waktu Terbaik Melakukan Baby Massage di Rumah?',
        summary: 'Pilih waktu saat bayi dalam kondisi tenang, tidak terlalu lapar atau kenyang agar sentuhan lembut memberi efek relaksasi optimal.',
    },
    {
        id: 3,
        category: 'Mom Care',
        categoryColor: 'text-emerald-700',
        placeholderBg: 'bg-emerald-50 text-emerald-400',
        title: 'Pentingnya Relaksasi Otot untuk Bunda Pasca Melahirkan',
        summary: 'Perawatan pijat khusus ibu membantu mengurangi pegal di bahu dan punggung bawah sekaligus mendukung produksi ASI tetap lancar.',
    },
    {
        id: 4,
        category: 'Tumbuh Kembang',
        categoryColor: 'text-amber-700',
        placeholderBg: 'bg-amber-50 text-amber-400',
        title: 'Tips Menjaga Kenyamanan Kulit Sensitif Bayi Setelah Treatment',
        summary: 'Gunakan handuk berbahan lembut dengan cara ditepuk perlahan dan aplikasikan pelembap khusus bayi setelah sesi spa air hangat.',
    },
];

const CONFETTI_PIECES = [
    { tx: '-46px', ty: '-36px', rot: '-25deg', color: 'bg-[#e25d88]' },
    { tx: '48px', ty: '-32px', rot: '28deg', color: 'bg-[#1b75bc]' },
    { tx: '-56px', ty: '8px', rot: '-40deg', color: 'bg-amber-400' },
    { tx: '58px', ty: '12px', rot: '35deg', color: 'bg-emerald-400' },
    { tx: '-34px', ty: '42px', rot: '20deg', color: 'bg-sky-400' },
    { tx: '36px', ty: '40px', rot: '-22deg', color: 'bg-rose-400' },
    { tx: '-14px', ty: '-52px', rot: '15deg', color: 'bg-amber-300' },
    { tx: '18px', ty: '-50px', rot: '-18deg', color: 'bg-[#c94270]' },
];

watch(filledStamps, (value, prev) => {
    if (value >= TOTAL_STAMPS && (prev ?? 0) < TOTAL_STAMPS) {
        showDiscountModal.value = true;
    }
});
</script>

<template>
    <Head :title="title" />

    <UserLayout :title="title" hide-header full-bleed>
        <div class="overflow-hidden bg-white shadow-[0_10px_28px_-10px_rgba(27,117,188,0.16)] sm:rounded-3xl sm:border sm:border-sky-100/90">
            <section
                aria-labelledby="loyalty-card-heading"
                class="relative overflow-hidden bg-gradient-to-br px-4 pb-6 pt-5 text-white transition-colors duration-200 sm:px-6 sm:pt-6"
                :class="cardMeta.headerGradient"
            >
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 select-none">
                    <span class="absolute right-24 top-3 h-7 w-7 rounded-full border border-white/15 bg-white/[0.06]">
                        <span class="absolute left-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-white/35" />
                    </span>
                    <span class="absolute right-16 top-11 h-4 w-4 rounded-full border border-white/15 bg-white/[0.06]">
                        <span class="absolute left-1 top-1 h-1 w-1 rounded-full bg-white/35" />
                    </span>
                    <Heart
                        v-if="activeCard === 'mom'"
                        class="absolute -bottom-3 right-5 h-20 w-20 -rotate-12 text-white/[0.08]"
                    />
                    <Baby
                        v-else
                        class="absolute -bottom-3 right-5 h-20 w-20 -rotate-12 text-white/[0.08]"
                    />
                </div>

                <div data-user-gsap class="relative z-10 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h1
                            id="loyalty-card-heading"
                            class="truncate font-hero text-xl font-bold leading-snug text-white sm:text-2xl"
                        >
                            Halo, {{ user?.name }}!
                        </h1>
                        <p class="mt-0.5 truncate text-[13px] font-semibold text-white/95 sm:text-sm">
                            {{ greetingText }} &bull; {{ formattedToday }}
                        </p>
                    </div>

                    <Link
                        :href="route('user.profile')"
                        :aria-label="`Buka profil ${user?.name ?? ''}`"
                        class="shrink-0 rounded-full transition hover:scale-105 focus:outline-none focus:ring-2 focus:ring-white/85"
                    >
                        <UserAvatar
                            :src="user?.avatar"
                            :name="user?.name"
                            img-class="h-12 w-12 rounded-full object-cover shadow-sm ring-2 ring-white/85 sm:h-14 sm:w-14"
                            fallback-class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 font-heading text-base font-bold text-[#c94270] shadow-sm ring-2 ring-white/85 sm:h-14 sm:w-14 sm:text-lg"
                        />
                    </Link>
                </div>

                <div ref="medicalCardRef" data-user-gsap class="relative z-10 mt-4 rounded-xl bg-black/15 p-3.5 ring-1 ring-white/15 backdrop-blur-sm sm:p-4">
                    <div class="flex items-center justify-between gap-3 sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <span class="inline-flex rounded-md bg-[#fde68a] px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wider text-[#5c3d00] sm:px-3 sm:text-[11px]">
                                Kartu Rekam Medis
                            </span>

                            <p class="mt-2 break-words font-hero text-lg font-bold leading-snug text-white sm:text-2xl">
                                {{ activeCard === 'baby' ? user?.child_name || user?.name : user?.name }}
                            </p>

                            <div
                                v-if="activeCard === 'baby'"
                                class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-white/95 sm:text-[13px]"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <Calendar class="h-3.5 w-3.5 shrink-0 text-white/90" aria-hidden="true" />
                                    <span>{{ displayBirthDate }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <User class="h-3.5 w-3.5 shrink-0 text-white/90" aria-hidden="true" />
                                    <span>{{ displayGender }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-col items-center gap-1.5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wide text-[#fde68a] sm:text-xs">
                                Diskon {{ cardMeta.discount }}
                            </p>
                            <div
                                role="img"
                                :aria-label="`Progres ${filledStamps} dari ${TOTAL_STAMPS} cap untuk Diskon ${cardMeta.discount}`"
                                class="relative flex h-16 w-16 items-center justify-center rounded-full bg-white/10 sm:h-[72px] sm:w-[72px]"
                            >
                                <svg viewBox="0 0 64 64" class="h-full w-full -rotate-90" aria-hidden="true">
                                    <circle
                                        cx="32"
                                        cy="32"
                                        r="27"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="5"
                                        class="text-white/20"
                                    />
                                    <circle
                                        cx="32"
                                        cy="32"
                                        r="27"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="5"
                                        stroke-linecap="round"
                                        class="text-[#fde68a] transition-all duration-300"
                                        :stroke-dasharray="RING_CIRCUMFERENCE"
                                        :stroke-dashoffset="ringDashOffset"
                                    />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="font-hero text-sm font-bold leading-none text-white sm:text-base">
                                        {{ filledStamps }}/{{ TOTAL_STAMPS }}
                                    </span>
                                    <span class="mt-0.5 text-[10px] font-bold leading-none text-white/85">
                                        Cap
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="space-y-5 bg-white px-4 py-5 sm:p-6">
                <div
                    role="tablist"
                    aria-label="Pilih Kartu Rekam Medis Loyalty"
                    data-user-gsap
                    class="grid grid-cols-2 gap-1.5 rounded-2xl border border-sky-100 bg-[#f8fbff] p-1"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeCard === 'baby'"
                        class="flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-2 font-heading text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-sky-200"
                        :class="
                            activeCard === 'baby'
                                ? 'bg-[#1b75bc] text-white shadow-sm'
                                : 'text-slate-500 hover:bg-sky-50/70 hover:text-[#1b75bc]'
                        "
                        @click="activeCard = 'baby'"
                    >
                        <Baby class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Baby</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeCard === 'mom'"
                        class="flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-2 font-heading text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-rose-200"
                        :class="
                            activeCard === 'mom'
                                ? 'bg-[#c94270] text-white shadow-sm'
                                : 'text-slate-500 hover:bg-rose-50/70 hover:text-[#c94270]'
                        "
                        @click="activeCard = 'mom'"
                    >
                        <Heart class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Mom</span>
                    </button>
                </div>

                <div ref="stampSectionRef" data-user-gsap>
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-heading text-sm font-semibold text-[#0f2342]">
                            Stempel digital &middot; {{ filledStamps }}/{{ TOTAL_STAMPS }}
                        </h2>
                        <button
                            type="button"
                            :aria-label="`Lihat ketentuan kartu ${cardMeta.label}`"
                            title="Ketentuan Kartu"
                            class="-my-2 -mr-2 inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-full transition hover:bg-slate-100 active:scale-95 focus:outline-none focus:ring-2 focus:ring-sky-200"
                            :class="cardMeta.accentText"
                            @click="showInfoModal = true"
                        >
                            <Info class="h-5 w-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div
                        v-if="filledStamps === 0"
                        class="mb-3.5 flex items-center gap-3 rounded-2xl border border-dashed px-3.5 py-2.5"
                        :class="cardMeta.emptyBanner"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 -rotate-6 items-center justify-center rounded-full"
                            :class="cardMeta.filledCircle"
                            aria-hidden="true"
                        >
                            <Heart v-if="activeCard === 'mom'" class="h-4 w-4" />
                            <Baby v-else class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="font-heading text-xs font-semibold text-[#0f2342] sm:text-[13px]">
                                Belum ada cap kunjungan
                            </p>
                            <p class="mt-0.5 text-[11px] leading-snug text-slate-500 sm:text-xs">
                                Cap kunjungan ditambahkan oleh admin setelah treatment pertama selesai.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-5 gap-y-3.5 gap-x-2 sm:gap-4">
                        <component
                            :is="slot === TOTAL_STAMPS ? 'button' : 'div'"
                            v-for="slot in TOTAL_STAMPS"
                            :key="slot"
                            :type="slot === TOTAL_STAMPS ? 'button' : undefined"
                            :aria-label="slot === TOTAL_STAMPS ? `Lihat ucapan Diskon ${cardMeta.discount}` : undefined"
                            class="flex flex-col items-center justify-center gap-1.5 text-center transition"
                            :class="
                                slot === TOTAL_STAMPS
                                    ? 'cursor-pointer rounded-xl focus:outline-none focus:ring-2 focus:ring-offset-2 ' +
                                      (activeCard === 'mom' ? 'focus:ring-sky-300' : 'focus:ring-rose-300')
                                    : ''
                            "
                            v-on="slot === TOTAL_STAMPS ? { click: () => { showDiscountModal = true; } } : {}"
                        >
                            <span
                                class="relative flex h-12 w-12 items-center justify-center rounded-full font-heading text-xs font-semibold transition sm:h-14 sm:w-14 sm:text-sm"
                                :class="[
                                    slot === TOTAL_STAMPS
                                        ? filledStamps >= TOTAL_STAMPS
                                            ? cardMeta.rewardCircleDone
                                            : cardMeta.rewardCircle
                                        : slot <= filledStamps
                                          ? cardMeta.filledCircle
                                          : cardMeta.emptyCircle,
                                    slot <= filledStamps && slot < TOTAL_STAMPS
                                        ? slot % 2 === 0
                                            ? 'rotate-6'
                                            : '-rotate-6'
                                        : '',
                                    slot === TOTAL_STAMPS ? 'hover:scale-105 active:scale-95' : '',
                                ]"
                            >
                                <span
                                    v-if="slot <= filledStamps && slot < TOTAL_STAMPS"
                                    aria-hidden="true"
                                    class="pointer-events-none absolute inset-1 rounded-full border border-dashed border-white/50"
                                />
                                <Gift
                                    v-if="slot === TOTAL_STAMPS && filledStamps >= TOTAL_STAMPS"
                                    class="h-5 w-5 sm:h-6 sm:w-6"
                                    aria-hidden="true"
                                />
                                <span v-else-if="slot === TOTAL_STAMPS" class="text-xs font-extrabold sm:text-sm">
                                    {{ cardMeta.discount }}
                                </span>
                                <template v-else-if="slot <= filledStamps">
                                    <Heart
                                        v-if="activeCard === 'mom'"
                                        class="h-5 w-5 fill-white/25 sm:h-6 sm:w-6"
                                        aria-hidden="true"
                                    />
                                    <Baby
                                        v-else
                                        class="h-5 w-5 sm:h-6 sm:w-6"
                                        aria-hidden="true"
                                    />
                                    <span
                                        aria-hidden="true"
                                        class="absolute -bottom-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm ring-2 ring-white"
                                    >
                                        <Check class="h-2.5 w-2.5 stroke-[3]" />
                                    </span>
                                </template>
                                <span v-else>{{ slot }}</span>
                            </span>

                            <span
                                class="whitespace-nowrap text-[10px] font-bold leading-none sm:text-[11px]"
                                :class="
                                    slot === TOTAL_STAMPS
                                        ? cardMeta.rewardText
                                        : slot <= filledStamps
                                          ? 'text-[#0f2342]'
                                          : 'text-slate-400'
                                "
                            >
                                {{ slot === TOTAL_STAMPS ? `Diskon ${cardMeta.discount}` : `Cap ${slot}` }}
                            </span>
                        </component>
                    </div>
                </div>

                <section aria-labelledby="articles-heading" data-user-gsap class="border-t border-slate-100 pt-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 id="articles-heading" class="font-heading text-base font-semibold text-[#0f2342]">
                            Artikel
                        </h2>
                        <button
                            type="button"
                            class="cursor-pointer rounded-lg px-2 py-1 text-xs font-bold text-[#1b75bc] transition hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-200"
                            @click="showAllArticles = !showAllArticles"
                        >
                            {{ showAllArticles ? 'Ringkas' : 'Lihat semua' }}
                        </button>
                    </div>

                    <div
                        :class="
                            showAllArticles
                                ? 'grid grid-cols-1 gap-3 min-[420px]:grid-cols-2'
                                : 'no-scrollbar flex snap-x snap-mandatory gap-3 overflow-x-auto pb-1'
                        "
                    >
                        <button
                            v-for="article in PLACEHOLDER_ARTICLES"
                            :key="article.id"
                            type="button"
                            class="group cursor-pointer overflow-hidden rounded-2xl border border-slate-200/80 bg-white text-left shadow-sm transition hover:border-sky-200 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-sky-200"
                            :class="showAllArticles ? 'w-full' : 'w-[252px] shrink-0 snap-start sm:w-[264px]'"
                            @click="activeArticle = article"
                        >
                            <div
                                class="flex h-28 w-full flex-col items-center justify-center gap-1"
                                :class="article.placeholderBg"
                            >
                                <ImageIcon class="h-7 w-7 opacity-80 transition group-hover:scale-105" aria-hidden="true" />
                                <span class="text-[10px] font-bold uppercase tracking-wider opacity-75">
                                    Placeholder Foto
                                </span>
                            </div>

                            <div class="p-3">
                                <p class="text-[11px] font-bold" :class="article.categoryColor">
                                    {{ article.category }}
                                </p>
                                <h3 class="mt-0.5 line-clamp-2 font-heading text-[13px] font-semibold leading-snug text-[#0f2342] sm:text-sm">
                                    {{ article.title }}
                                </h3>
                            </div>
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <Modal :show="showInfoModal" max-width="sm" @close="showInfoModal = false">
            <div class="p-5 font-nunito">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <h3 class="font-heading text-base font-semibold text-[#0f2342] sm:text-lg">
                        Ketentuan Kartu {{ cardMeta.label }}
                    </h3>
                    <button
                        type="button"
                        aria-label="Tutup ketentuan kartu"
                        class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-200"
                        @click="showInfoModal = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <ul class="mt-3.5 list-disc space-y-2 pl-4 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    <li>Cap kunjungan ditambahkan oleh admin setelah treatment selesai.</li>
                    <li>
                        Kumpulkan <strong class="whitespace-nowrap font-bold text-[#0f2342]">10 cap</strong> untuk
                        menikmati
                        <strong class="whitespace-nowrap font-bold text-[#0f2342]">diskon {{ cardMeta.discount }}</strong>
                        pada kunjungan ke-10.
                    </li>
                    <li>Kartu Rekam Medis &amp; Loyalty Mom dan Baby tercatat terpisah sesuai jenis treatment.</li>
                </ul>

                <button
                    type="button"
                    class="mt-5 inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-200"
                    @click="showInfoModal = false"
                >
                    Tutup
                </button>
            </div>
        </Modal>

        <Modal :show="showDiscountModal" max-width="sm" @close="showDiscountModal = false">
            <div class="relative overflow-hidden p-6 text-center font-nunito">
                <button
                    type="button"
                    aria-label="Tutup ucapan diskon"
                    class="absolute right-4 top-4 inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-200"
                    @click="showDiscountModal = false"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>

                <div class="relative mx-auto flex h-20 w-20 items-center justify-center">
                    <span
                        v-for="(piece, idx) in CONFETTI_PIECES"
                        :key="idx"
                        aria-hidden="true"
                        class="confetti-dot absolute h-2.5 w-1.5 rounded-full"
                        :class="piece.color"
                        :style="{
                            '--tx': piece.tx,
                            '--ty': piece.ty,
                            '--rot': piece.rot,
                        }"
                    />
                    <span
                        class="reward-pop relative z-10 flex h-16 w-16 items-center justify-center rounded-full ring-4 ring-white shadow-lg"
                        :class="cardMeta.rewardCircle"
                    >
                        <Gift class="h-8 w-8" aria-hidden="true" />
                    </span>
                </div>

                <span
                    class="mt-3 inline-flex rounded-full px-3 py-1 text-[11px] font-bold"
                >
                    Kartu {{ cardMeta.label }} &middot; 10 / 10 Cap
                </span>

                <h3 class="mt-3 font-hero text-xl font-bold text-[#0f2342]">
                    Selamat, {{ user?.name }}!
                </h3>
                <p class="mt-1 font-hero text-2xl font-extrabold" :class="cardMeta.rewardText">
                    Diskon {{ cardMeta.discount }}
                </p>
                <p class="mt-2 text-xs leading-relaxed text-slate-600 sm:text-sm">
                    Terima kasih sudah setia berkunjung ke Aurora Baby Spa. Nikmati potongan {{ cardMeta.discount }}
                    untuk treatment {{ cardMeta.label }} pada kunjungan ke-10.
                </p>

                <p
                    v-if="filledStamps < TOTAL_STAMPS"
                    class="mt-3.5 rounded-xl bg-slate-50 px-3 py-2 text-[11px] font-semibold text-slate-500"
                >
                    Preview ucapan hadiah: kumpulkan {{ remainingStamps }} cap lagi untuk mengaktifkan diskon ini.
                </p>
                <p
                    v-else
                    class="mt-3.5 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700"
                >
                    Tunjukkan halaman ini ke admin saat pembayaran.
                </p>

                <button
                    type="button"
                    class="mt-5 inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-offset-2"
                    :class="
                        activeCard === 'mom'
                            ? 'bg-[#c94270] focus:ring-rose-300'
                            : 'bg-[#1b75bc] focus:ring-sky-300'
                    "
                    @click="showDiscountModal = false"
                >
                    Terima Kasih
                </button>
            </div>
        </Modal>
        <Modal :show="Boolean(activeArticle)" max-width="sm" @close="activeArticle = null">
            <div v-if="activeArticle" class="overflow-hidden rounded-lg bg-white font-nunito">
                <div
                    class="flex aspect-[16/9] w-full flex-col items-center justify-center gap-1.5"
                    :class="activeArticle.placeholderBg"
                >
                    <ImageIcon class="h-10 w-10 opacity-80" aria-hidden="true" />
                    <span class="text-[11px] font-bold uppercase tracking-wider opacity-75">
                        Placeholder Foto Artikel
                    </span>
                </div>

                <div class="p-5">
                    <p class="text-xs font-bold" :class="activeArticle.categoryColor">
                        {{ activeArticle.category }}
                    </p>
                    <h3 class="mt-1 font-heading text-base font-semibold leading-snug text-[#0f2342] sm:text-lg">
                        {{ activeArticle.title }}
                    </h3>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600 sm:text-sm">
                        {{ activeArticle.summary }}
                    </p>

                    <button
                        type="button"
                        class="mt-5 inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-200"
                        @click="activeArticle = null"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>
    </UserLayout>
</template>

<style scoped>
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.reward-pop {
    animation: reward-pop 460ms cubic-bezier(0.22, 1.4, 0.36, 1) both;
}

.confetti-dot {
    animation: confetti-burst 680ms cubic-bezier(0.16, 1, 0.3, 1) both;
}

@keyframes reward-pop {
    0% {
        opacity: 0;
        transform: scale(0.45) rotate(-14deg);
    }
    70% {
        opacity: 1;
        transform: scale(1.08) rotate(4deg);
    }
    100% {
        opacity: 1;
        transform: scale(1) rotate(0deg);
    }
}

@keyframes confetti-burst {
    0% {
        opacity: 0;
        transform: translate(0, 0) scale(0.4) rotate(0deg);
    }
    30% {
        opacity: 1;
    }
    100% {
        opacity: 0;
        transform: translate(var(--tx), var(--ty)) scale(1) rotate(var(--rot));
    }
}

@media (prefers-reduced-motion: reduce) {
    .reward-pop,
    .confetti-dot {
        animation: none;
    }
}
</style>
