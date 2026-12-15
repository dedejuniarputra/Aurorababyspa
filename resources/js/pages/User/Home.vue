<script setup lang="ts">
import Modal from '@/components/Modal.vue';
import UserLayout from '@/layouts/UserLayout.vue';
import type { SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Baby, Calendar, Check, Gift, Heart, Info, QrCode, User, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type CardType = 'mom' | 'baby';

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
        momStamps: 0,
        babyStamps: 0,
        babyBirthDate: null,
        babyGender: 'Laki',
    },
);

const TOTAL_STAMPS = 10;
const QR_SIZE = 21;

const CARD_THEMES: Record<
    CardType,
    {
        label: string;
        discount: string;
        headerGradient: string;
        qrIconText: string;
        filledTile: string;
        filledCircle: string;
        emptyTile: string;
        rewardTile: string;
        rewardTileDone: string;
        rewardCircle: string;
        rewardCircleDone: string;
        rewardText: string;
        modalQrBorder: string;
        emptyBanner: string;
        emptyStickerSlot: string;
        firstSlotTile: string;
    }
> = {
    mom: {
        label: 'Mom',
        discount: '5%',
        headerGradient: 'from-[#c94270] to-[#a12b55]',
        qrIconText: 'text-[#c94270]',
        filledTile: 'border-rose-200 bg-rose-50/80 text-[#c94270]',
        filledCircle: 'bg-[#c94270] text-white ring-[3px] ring-white shadow-md',
        emptyTile: 'border-dashed border-rose-200/80 bg-[#fff9fb] text-slate-400',
        rewardTile: 'border-dashed border-[#1b75bc]/70 bg-sky-50/90 text-[#1b75bc]',
        rewardTileDone: 'border-[#1b75bc] bg-[#1b75bc] text-white shadow-sm',
        rewardCircle: 'bg-[#1b75bc] text-white ring-[3px] ring-white shadow-md',
        rewardCircleDone: 'bg-white text-[#1b75bc] ring-[3px] ring-white shadow-md',
        rewardText: 'text-[#1b75bc]',
        modalQrBorder: 'border-rose-200/90',
        emptyBanner: 'border-rose-200/90 bg-rose-50/60',
        emptyStickerSlot: 'border-2 border-dashed border-rose-200 bg-white text-rose-300',
        firstSlotTile: 'border-dashed border-[#c94270]/45 bg-rose-50/60',
    },
    baby: {
        label: 'Baby',
        discount: '15%',
        headerGradient: 'from-[#1b75bc] to-[#0e5a96]',
        qrIconText: 'text-[#1b75bc]',
        filledTile: 'border-sky-200 bg-sky-50/90 text-[#1b75bc]',
        filledCircle: 'bg-[#1b75bc] text-white ring-[3px] ring-white shadow-md',
        emptyTile: 'border-dashed border-sky-200/90 bg-[#f8fbff] text-slate-400',
        rewardTile: 'border-dashed border-[#e25d88]/70 bg-rose-50/80 text-[#c94270]',
        rewardTileDone: 'border-[#e25d88] bg-[#e25d88] text-white shadow-sm',
        rewardCircle: 'bg-[#e25d88] text-white ring-[3px] ring-white shadow-md',
        rewardCircleDone: 'bg-white text-[#c94270] ring-[3px] ring-white shadow-md',
        rewardText: 'text-[#c94270]',
        modalQrBorder: 'border-sky-200/90',
        emptyBanner: 'border-sky-200/90 bg-sky-50/60',
        emptyStickerSlot: 'border-2 border-dashed border-sky-200 bg-white text-sky-300',
        firstSlotTile: 'border-dashed border-[#1b75bc]/45 bg-sky-50/60',
    },
};

const clampStamps = (value: number) => Math.min(TOTAL_STAMPS, Math.max(0, Math.floor(value)));

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const initial = computed(() => user.value?.name?.charAt(0).toUpperCase() ?? 'U');
const activeCard = ref<CardType>('mom');
const momFilled = computed(() => clampStamps(props.momStamps));
const babyFilled = computed(() => clampStamps(props.babyStamps));
const filledStamps = computed(() => (activeCard.value === 'mom' ? momFilled.value : babyFilled.value));
const remainingStamps = computed(() => Math.max(0, TOTAL_STAMPS - filledStamps.value));
const progressPercent = computed(() => (filledStamps.value / TOTAL_STAMPS) * 100);
const cardMeta = computed(() => CARD_THEMES[activeCard.value]);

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

const showQrModal = ref(false);
const showInfoModal = ref(false);
const showDiscountModal = ref(false);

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

// shortcut: visual QR preview only, replace with real QR encoder when admin scan endpoint ships
const qrCells = computed(() => {
    const cells: { x: number; y: number }[] = [];
    const seed = String(user.value?.id ?? 0).padStart(4, '0');
    const isFinder = (x: number, y: number, fx: number, fy: number) => {
        const dx = x - fx;
        const dy = y - fy;
        if (dx < 0 || dx > 6 || dy < 0 || dy > 6) return null;
        return dx === 0 || dx === 6 || dy === 0 || dy === 6 || (dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4);
    };

    for (let y = 0; y < QR_SIZE; y += 1) {
        for (let x = 0; x < QR_SIZE; x += 1) {
            const finder = isFinder(x, y, 0, 0) ?? isFinder(x, y, 14, 0) ?? isFinder(x, y, 0, 14);
            if (finder !== null) {
                if (finder) cells.push({ x, y });
                continue;
            }
            if ((x <= 7 && y <= 7) || (x >= 13 && y <= 7) || (x <= 7 && y >= 13)) {
                continue;
            }
            const charCode = seed.charCodeAt((x + y) % seed.length);
            if (((charCode * 7 + x * 13 + y * 29 + x * y * 3) % 11) < 5) {
                cells.push({ x, y });
            }
        }
    }

    return cells;
});
</script>

<template>
    <Head :title="title" />

    <UserLayout :title="title">
        <div class="mx-auto w-full max-w-xl">
            <div
                role="tablist"
                aria-label="Pilih Kartu Rekam Medis Loyalty"
                class="mb-3 grid grid-cols-2 gap-1.5 rounded-2xl border border-sky-100/90 bg-white p-1.5 shadow-sm"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeCard === 'mom'"
                    class="flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-2 font-heading text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-rose-200"
                    :class="
                        activeCard === 'mom'
                            ? 'bg-[#c94270] text-white shadow-sm'
                            : 'text-slate-500 hover:bg-rose-50/70 hover:text-[#c94270]'
                    "
                    @click="activeCard = 'mom'"
                >
                    <Heart class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Mom</span>
                    <span
                        class="rounded-full px-1.5 py-0.5 font-nunito text-[11px] font-bold leading-none"
                        :class="activeCard === 'mom' ? 'bg-white/20 text-white' : 'bg-rose-50 text-[#c94270]'"
                    >
                        {{ momFilled }}/10
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeCard === 'baby'"
                    class="flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-xl px-3 py-2 font-heading text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-sky-200"
                    :class="
                        activeCard === 'baby'
                            ? 'bg-[#1b75bc] text-white shadow-sm'
                            : 'text-slate-500 hover:bg-sky-50/70 hover:text-[#1b75bc]'
                    "
                    @click="activeCard = 'baby'"
                >
                    <Baby class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Baby</span>
                    <span
                        class="rounded-full px-1.5 py-0.5 font-nunito text-[11px] font-bold leading-none"
                        :class="activeCard === 'baby' ? 'bg-white/20 text-white' : 'bg-sky-50 text-[#1b75bc]'"
                    >
                        {{ babyFilled }}/10
                    </span>
                </button>
            </div>

            <section
                aria-labelledby="loyalty-card-heading"
                class="overflow-hidden rounded-2xl border border-sky-100/90 bg-white shadow-[0_8px_24px_-8px_rgba(27,117,188,0.16)]"
            >
                <div
                    class="relative overflow-hidden bg-gradient-to-br p-4 text-white transition-colors duration-200 sm:p-6"
                    :class="cardMeta.headerGradient"
                >
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 select-none">
                        <span class="absolute right-24 top-3 h-7 w-7 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-white/35" />
                        </span>
                        <span class="absolute right-16 top-11 h-4 w-4 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1 top-1 h-1 w-1 rounded-full bg-white/35" />
                        </span>
                        <span class="absolute bottom-5 right-36 h-8 w-8 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1.5 top-1.5 h-2 w-2 rounded-full bg-white/35" />
                        </span>
                        <span class="absolute bottom-3 right-28 h-4 w-4 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1 top-1 h-1 w-1 rounded-full bg-white/35" />
                        </span>
                        <Heart
                            v-if="activeCard === 'mom'"
                            class="absolute bottom-2 right-24 h-14 w-14 -rotate-12 text-white/[0.07]"
                        />
                        <Baby
                            v-else
                            class="absolute bottom-2 right-24 h-14 w-14 -rotate-12 text-white/[0.07]"
                        />
                        <svg
                            viewBox="0 0 400 44"
                            preserveAspectRatio="none"
                            class="absolute inset-x-0 bottom-0 h-8 w-full text-white/[0.08]"
                        >
                            <path
                                d="M0,34 C35,14 75,16 105,30 C138,10 182,12 212,28 C246,12 292,16 322,30 C348,14 378,16 400,28 L400,44 L0,44 Z"
                                fill="currentColor"
                            />
                        </svg>
                    </div>

                    <div class="relative z-10 flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <img
                                v-if="user?.avatar"
                                :src="user.avatar"
                                :alt="user.name"
                                width="48"
                                height="48"
                                class="h-11 w-11 shrink-0 rounded-full object-cover shadow-sm ring-2 ring-white/85 sm:h-12 sm:w-12"
                            />
                            <span
                                v-else
                                aria-hidden="true"
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-100 font-heading text-base font-semibold text-[#c94270] shadow-sm ring-2 ring-white/85 sm:h-12 sm:w-12 sm:text-lg"
                            >
                                {{ initial }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-nunito text-[11px] font-bold uppercase tracking-[0.12em] text-white/90">
                                    Kartu Rekam Medis &middot; {{ cardMeta.label }}
                                </p>
                                <h1
                                    id="loyalty-card-heading"
                                    class="mt-0.5 truncate font-hero text-lg font-bold leading-snug tracking-normal text-white sm:text-xl"
                                >
                                    {{ activeCard === 'baby' ? user?.child_name || user?.name : user?.name }}
                                </h1>
                                <div
                                    v-if="activeCard === 'baby'"
                                    class="mt-1.5 flex flex-col gap-0.5 font-nunito text-xs font-semibold leading-snug text-white/95"
                                >
                                    <span class="inline-flex items-center gap-1.5">
                                        <Calendar class="h-3.5 w-3.5 shrink-0 text-white/85" aria-hidden="true" />
                                        <span>Tanggal Lahir: {{ displayBirthDate }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <User class="h-3.5 w-3.5 shrink-0 text-white/85" aria-hidden="true" />
                                        <span>Jenis Kelamin: {{ displayGender }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            aria-label="Buka QR member"
                            class="group flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                            @click="showQrModal = true"
                        >
                            <span
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-white shadow-sm transition group-hover:scale-105 group-active:scale-95 sm:h-12 sm:w-12"
                                :class="cardMeta.qrIconText"
                            >
                                <QrCode class="h-6 w-6 sm:h-7 sm:w-7" aria-hidden="true" />
                            </span>
                        </button>
                    </div>

                    <div class="relative z-10 mt-4 border-t border-white/20 pt-3.5 sm:mt-5 sm:pt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 font-nunito text-xs sm:text-[13px]">
                            <span class="font-bold text-white">
                                {{ filledStamps }} / {{ TOTAL_STAMPS }} Cap
                            </span>
                            <span class="font-semibold text-white/90">
                                <template v-if="remainingStamps > 0">
                                    {{ remainingStamps }} kunjungan lagi untuk
                                    <strong class="font-extrabold text-white">Diskon {{ cardMeta.discount }}</strong>
                                </template>
                                <strong v-else class="font-extrabold text-white">Diskon {{ cardMeta.discount }} Aktif</strong>
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white/20 sm:h-2">
                            <div
                                class="h-full rounded-full bg-white transition-all duration-300"
                                :style="{ width: `${progressPercent}%` }"
                            />
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-heading text-xs font-semibold tracking-wide text-slate-600 sm:text-sm">
                            Cap Kunjungan
                        </h2>
                        <button
                            type="button"
                            :aria-label="`Lihat ketentuan kartu ${cardMeta.label}`"
                            title="Ketentuan Kartu"
                            class="-my-2 -mr-2 inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-full transition hover:bg-slate-100 active:scale-95 focus:outline-none focus:ring-2 focus:ring-sky-200"
                            :class="cardMeta.qrIconText"
                            @click="showInfoModal = true"
                        >
                            <Info class="h-5 w-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div
                        v-if="filledStamps === 0"
                        class="mb-3.5 flex items-center gap-3 rounded-2xl border border-dashed px-3.5 py-2.5 sm:mb-4"
                        :class="cardMeta.emptyBanner"
                    >
                        <span
                            class="flex h-10 w-10 shrink-0 -rotate-6 items-center justify-center rounded-full"
                            :class="cardMeta.filledCircle"
                            aria-hidden="true"
                        >
                            <Heart v-if="activeCard === 'mom'" class="h-5 w-5" />
                            <Baby v-else class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="font-heading text-xs font-semibold text-[#0f2342] sm:text-[13px]">
                                Belum ada cap kunjungan
                            </p>
                            <p class="mt-0.5 text-[11px] leading-snug text-slate-500 sm:text-xs">
                                Tunjukkan QR member ke admin saat kunjungan pertama untuk menempel stiker Cap 1.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-5 gap-2 sm:gap-3">
                        <component
                            :is="slot === TOTAL_STAMPS ? 'button' : 'div'"
                            v-for="slot in TOTAL_STAMPS"
                            :key="slot"
                            :type="slot === TOTAL_STAMPS ? 'button' : undefined"
                            :aria-label="slot === TOTAL_STAMPS ? `Lihat ucapan Diskon ${cardMeta.discount}` : undefined"
                            class="flex h-[76px] flex-col items-center justify-center rounded-xl border px-1 text-center transition sm:h-[88px]"
                            :class="[
                                slot === TOTAL_STAMPS
                                    ? filledStamps >= TOTAL_STAMPS
                                        ? cardMeta.rewardTileDone
                                        : cardMeta.rewardTile
                                    : slot <= filledStamps
                                      ? cardMeta.filledTile
                                      : slot === 1 && filledStamps === 0
                                        ? cardMeta.firstSlotTile
                                        : cardMeta.emptyTile,
                                slot === TOTAL_STAMPS
                                    ? 'cursor-pointer hover:scale-[1.03] active:scale-95 focus:outline-none focus:ring-2 focus:ring-offset-1 ' +
                                      (activeCard === 'mom' ? 'focus:ring-sky-300' : 'focus:ring-rose-300')
                                    : '',
                            ]"
                            v-on="slot === TOTAL_STAMPS ? { click: () => { showDiscountModal = true; } } : {}"
                        >
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-full font-heading text-xs font-semibold sm:h-9 sm:w-9 sm:text-sm"
                                :class="[
                                    slot === TOTAL_STAMPS
                                        ? filledStamps >= TOTAL_STAMPS
                                            ? cardMeta.rewardCircleDone
                                            : cardMeta.rewardCircle
                                        : slot <= filledStamps
                                          ? cardMeta.filledCircle
                                          : cardMeta.emptyStickerSlot,
                                    slot === TOTAL_STAMPS
                                        ? '-rotate-6'
                                        : slot <= filledStamps
                                          ? slot % 2 === 0
                                              ? 'rotate-6'
                                              : '-rotate-6'
                                          : '',
                                ]"
                            >
                                <Gift
                                    v-if="slot === TOTAL_STAMPS && filledStamps >= TOTAL_STAMPS"
                                    class="h-4 w-4 sm:h-5 sm:w-5"
                                    aria-hidden="true"
                                />
                                <span v-else-if="slot === TOTAL_STAMPS" class="text-[10.5px] font-bold sm:text-xs">
                                    {{ cardMeta.discount }}
                                </span>
                                <Check
                                    v-else-if="slot <= filledStamps"
                                    class="h-4 w-4 stroke-[2.5]"
                                    aria-hidden="true"
                                />
                                <span v-else>{{ slot }}</span>
                            </span>

                            <span
                                class="mt-2 whitespace-nowrap text-[9px] font-bold leading-none min-[380px]:text-[9.5px] sm:text-[11px]"
                                :class="
                                    slot === TOTAL_STAMPS
                                        ? filledStamps >= TOTAL_STAMPS
                                            ? 'text-white'
                                            : cardMeta.rewardText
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
            </section>
        </div>

        <Modal :show="showQrModal" max-width="sm" @close="showQrModal = false">
            <div class="overflow-hidden rounded-lg bg-white font-nunito">
                <div
                    class="flex items-center justify-between gap-3 bg-gradient-to-br px-5 py-4 text-white"
                    :class="cardMeta.headerGradient"
                >
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-white/85">
                            Kartu Rekam Medis &middot; {{ cardMeta.label }}
                        </p>
                        <h3 class="mt-0.5 truncate font-heading text-lg font-semibold leading-snug text-white">
                            {{ user?.name }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup QR member"
                        class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-white/15 text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white/80"
                        @click="showQrModal = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="bg-white p-5 text-center sm:p-6">
                    <div
                        class="mx-auto inline-flex flex-col items-center rounded-2xl border-2 bg-white p-5 shadow-[0_10px_28px_-10px_rgba(15,35,66,0.18)]"
                        :class="cardMeta.modalQrBorder"
                    >
                        <svg
                            viewBox="0 0 21 21"
                            shape-rendering="crispEdges"
                            class="h-56 w-56 text-black sm:h-60 sm:w-60"
                            role="img"
                            aria-label="Preview QR member"
                        >
                            <rect
                                v-for="(cell, idx) in qrCells"
                                :key="idx"
                                :x="cell.x"
                                :y="cell.y"
                                width="1"
                                height="1"
                                fill="currentColor"
                            />
                        </svg>
                    </div>

                    <p class="mt-4 text-xs leading-relaxed text-slate-500">
                        Tunjukkan QR ini ke admin saat selesai treatment untuk scan cap kunjungan otomatis.
                    </p>

                    <button
                        type="button"
                        class="mt-5 inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-sky-200"
                        @click="showQrModal = false"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>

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
                    <li>Cap kunjungan bertambah otomatis saat admin memindai QR member setelah treatment.</li>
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
                    Tunjukkan halaman ini atau QR member ke admin saat pembayaran.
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
    </UserLayout>
</template>

<style scoped>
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
