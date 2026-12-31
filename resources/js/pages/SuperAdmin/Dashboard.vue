<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatRupiah } from '@/lib/dateFormat';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BellRing,
    CalendarCheck,
    CheckCircle2,
    Clock,
    Moon,
    Sun,
    Sunrise,
    Sunset,
    TrendingDown,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface DashboardStats {
    monthlyRevenue: number | null;
    monthLabel: string;
    totalUsers: number;
    pendingBookings: number;
    todayBookings: number;
}

interface DailyOrderPoint {
    date: string;
    label: string;
    fullDate: string;
    count: number;
    verifiedCount?: number;
    pendingCount?: number;
    revenue?: number | null;
    treatmentsSummary?: string;
    orderCodes?: string[];
}

interface DailyOrdersChart {
    points: DailyOrderPoint[];
    currentTotal: number;
    previousTotal: number;
    trendPercent: number;
}

interface TodayScheduleItem {
    id: number;
    booking_code: string;
    visit_time: string;
    customer_name: string;
    child_name: string;
    treatment_label: string;
    status: string;
}

interface PendingOrderItem {
    id: number;
    booking_code: string;
    customer_name: string;
    child_name: string;
    treatment_label: string;
    schedule_label: string;
    payment_type: string;
    created_ago: string;
}

const props = withDefaults(
    defineProps<{
        stats?: DashboardStats;
        dailyOrdersChart?: DailyOrdersChart;
        pendingOrders?: PendingOrderItem[];
        todaySchedule?: TodayScheduleItem[];
    }>(),
    {
        stats: () => ({
            monthlyRevenue: 0,
            monthLabel: '-',
            totalUsers: 0,
            pendingBookings: 0,
            todayBookings: 0,
        }),
        dailyOrdersChart: () => ({
            points: [],
            currentTotal: 0,
            previousTotal: 0,
            trendPercent: 0,
        }),
        pendingOrders: () => [],
        todaySchedule: () => [],
    },
);

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);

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

const greeting = computed(() => {
    const hour = now.value.getHours();
    if (hour >= 4 && hour < 11) {
        return { label: 'Selamat Pagi', icon: Sunrise, iconBg: 'bg-amber-50 text-amber-500 ring-amber-200/80' };
    }
    if (hour >= 11 && hour < 15) {
        return { label: 'Selamat Siang', icon: Sun, iconBg: 'bg-sky-50 text-amber-500 ring-sky-200/80' };
    }
    if (hour >= 15 && hour < 18) {
        return { label: 'Selamat Sore', icon: Sunset, iconBg: 'bg-orange-50 text-orange-500 ring-orange-200/80' };
    }
    return { label: 'Selamat Malam', icon: Moon, iconBg: 'bg-indigo-50 text-[#1b75bc] ring-sky-200/80' };
});

const ROLE_DASHBOARDS = {
    superadmin: {
        headTitle: 'Dashboard Super Admin',
        pageTitle: 'Dashboard',
        greetingTitle: 'Super Admin',
        description: 'Kelola seluruh sistem, admin, dan pengguna dari satu tempat.',
    },
    admin: {
        headTitle: 'Dashboard Admin',
        pageTitle: 'Dashboard',
        greetingTitle: 'Admin',
        description: 'Kelola layanan dan pengguna dari satu tempat.',
    },
    karyawan: {
        headTitle: 'Home Karyawan',
        pageTitle: 'Home',
        greetingTitle: 'Karyawan',
        description: 'Pantau jadwal dan aktivitas layanan dari satu tempat.',
    },
} as const;

const meta = computed(() => {
    const role = user.value?.role;
    return role && role in ROLE_DASHBOARDS
        ? ROLE_DASHBOARDS[role as keyof typeof ROLE_DASHBOARDS]
        : ROLE_DASHBOARDS.admin;
});

const rolePrefix = computed<'superadmin' | 'admin' | 'karyawan'>(() => {
    const role = user.value?.role;
    if (role === 'superadmin') return 'superadmin';
    if (role === 'karyawan') return 'karyawan';
    return 'admin';
});

const statCards = computed(() => {
    const cards = [];

    if (props.stats.monthlyRevenue !== null) {
        cards.push({
            key: 'revenue',
            label: 'Pendapatan Bulan Ini',
            value: formatRupiah(props.stats.monthlyRevenue),
            hint: `${props.stats.monthLabel} · Terverifikasi`,
            icon: Wallet,
            cardClass: 'border-emerald-200/80 bg-gradient-to-br from-emerald-50/75 via-white to-emerald-50/40',
            iconClass: 'bg-emerald-100/80 text-emerald-600 ring-emerald-200/80',
            valueClass: 'text-emerald-700',
            hintClass: 'text-emerald-700/75',
        });
    }

    cards.push(
        {
            key: 'users',
            label: 'Jumlah User',
            value: new Intl.NumberFormat('id-ID').format(props.stats.totalUsers),
            hint: 'Pelanggan terdaftar',
            icon: Users,
            cardClass: 'border-sky-200/80 bg-gradient-to-br from-sky-50/80 via-white to-sky-50/45',
            iconClass: 'bg-sky-100/80 text-[#1b75bc] ring-sky-200/80',
            valueClass: 'text-[#155f99]',
            hintClass: 'text-[#1b75bc]/80',
        },
        {
            key: 'pending',
            label: 'Menunggu Verifikasi',
            value: new Intl.NumberFormat('id-ID').format(props.stats.pendingBookings),
            hint: 'Perlu konfirmasi pembayaran',
            icon: Clock,
            cardClass: 'border-amber-200/80 bg-gradient-to-br from-amber-50/80 via-white to-amber-50/45',
            iconClass: 'bg-amber-100/80 text-amber-600 ring-amber-200/80',
            valueClass: 'text-amber-700',
            hintClass: 'text-amber-700/80',
        },
        {
            key: 'today',
            label: 'Jadwal Hari Ini',
            value: new Intl.NumberFormat('id-ID').format(props.stats.todayBookings),
            hint: 'Kunjungan treatment hari ini',
            icon: CalendarCheck,
            cardClass: 'border-rose-200/80 bg-gradient-to-br from-rose-50/80 via-white to-rose-50/45',
            iconClass: 'bg-rose-100/80 text-[#c94270] ring-rose-200/80',
            valueClass: 'text-[#b5305d]',
            hintClass: 'text-[#c94270]/80',
        },
    );

    return cards;
});

const CHART_WIDTH = 640;
const CHART_HEIGHT = 276;
const PAD_LEFT = 42;
const PAD_RIGHT = 24;
const PAD_TOP = 42;
const PAD_BOTTOM = 34;
const PLOT_WIDTH = CHART_WIDTH - PAD_LEFT - PAD_RIGHT;
const PLOT_HEIGHT = CHART_HEIGHT - PAD_TOP - PAD_BOTTOM;

const hoveredPointIndex = ref<number | null>(null);
const pinnedPointIndex = ref<number | null>(null);

const chartModel = computed(() => {
    const raw = props.dailyOrdersChart.points;
    const maxRaw = raw.reduce((max, item) => Math.max(max, item.count), 0);
    const step = maxRaw <= 36 ? 6 : Math.ceil(maxRaw / 6);
    const yMax = step * 6;

    const yTicks = Array.from({ length: 7 }, (_, idx) => {
        const value = idx * step;
        const y = PAD_TOP + PLOT_HEIGHT - (value / yMax) * PLOT_HEIGHT;
        return { value, y };
    });

    const count = raw.length;
    const coords = raw.map((item, idx) => {
        const x = count <= 1 ? PAD_LEFT + PLOT_WIDTH / 2 : PAD_LEFT + (idx / (count - 1)) * PLOT_WIDTH;
        const y = PAD_TOP + PLOT_HEIGHT - (item.count / yMax) * PLOT_HEIGHT;
        return { ...item, x, y, index: idx };
    });

    if (coords.length === 0) {
        return { coords: [], yTicks, linePath: '', areaPath: '', peakIndex: 0 };
    }

    // Monotone cubic Hermite tangents prevent spline overshoot below zero on flat stretches.
    const n = coords.length;
    const slopes: number[] = [];
    for (let i = 0; i < n - 1; i++) {
        const dx = coords[i + 1].x - coords[i].x;
        slopes.push(dx === 0 ? 0 : (coords[i + 1].y - coords[i].y) / dx);
    }

    const tangents: number[] = new Array(n).fill(0);
    if (n === 1) {
        tangents[0] = 0;
    } else {
        tangents[0] = slopes[0];
        tangents[n - 1] = slopes[n - 2];
        for (let i = 1; i < n - 1; i++) {
            const sPrev = slopes[i - 1];
            const sNext = slopes[i];
            tangents[i] = sPrev * sNext <= 0 ? 0 : (sPrev + sNext) / 2;
        }
    }

    let linePath = `M ${coords[0].x.toFixed(2)} ${coords[0].y.toFixed(2)}`;
    for (let i = 0; i < n - 1; i++) {
        const p0 = coords[i];
        const p1 = coords[i + 1];
        const dx = (p1.x - p0.x) / 3;
        const cp1x = p0.x + dx;
        const cp1y = p0.y + tangents[i] * dx;
        const cp2x = p1.x - dx;
        const cp2y = p1.y - tangents[i + 1] * dx;
        linePath += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p1.x.toFixed(2)} ${p1.y.toFixed(2)}`;
    }

    const baselineY = PAD_TOP + PLOT_HEIGHT;
    const first = coords[0];
    const last = coords[coords.length - 1];
    const areaPath = `${linePath} L ${last.x.toFixed(2)} ${baselineY.toFixed(2)} L ${first.x.toFixed(2)} ${baselineY.toFixed(2)} Z`;

    let peakIndex = coords.length - 1;
    let peakCount = -1;
    coords.forEach((pt, idx) => {
        if (pt.count > peakCount) {
            peakCount = pt.count;
            peakIndex = idx;
        }
    });

    return { coords, yTicks, linePath, areaPath, peakIndex };
});

const activePointIndex = computed(() => {
    if (chartModel.value.coords.length === 0) return -1;
    return hoveredPointIndex.value ?? pinnedPointIndex.value ?? chartModel.value.peakIndex;
});

const inspectedPoint = computed(() => {
    const idx = hoveredPointIndex.value ?? pinnedPointIndex.value;
    if (idx === null || idx < 0 || idx >= chartModel.value.coords.length) {
        return null;
    }
    return chartModel.value.coords[idx];
});

const tooltipPositionStyle = computed(() => {
    const pt = inspectedPoint.value;
    if (!pt) return null;
    const leftPct = (pt.x / CHART_WIDTH) * 100;
    const topPct = (pt.y / CHART_HEIGHT) * 100;

    // Anchor tooltip away from left/right chart edges so rich text never clips.
    let translateX = '-50%';
    let caretLeft = '50%';
    if (leftPct < 16) {
        translateX = '-14%';
        caretLeft = '14%';
    } else if (leftPct > 84) {
        translateX = '-86%';
        caretLeft = '86%';
    }

    return {
        wrapper: {
            left: `${leftPct}%`,
            top: `${topPct}%`,
            transform: `translate(${translateX}, calc(-100% - 14px))`,
        },
        caret: {
            left: caretLeft,
            transform: 'translateX(-50%) rotate(45deg)',
        },
    };
});

const togglePinnedPoint = (idx: number): void => {
    pinnedPointIndex.value = pinnedPointIndex.value === idx ? null : idx;
};

const trendFormatted = computed(() => {
    const val = props.dailyOrdersChart.trendPercent ?? 0;
    const sign = val > 0 ? '+' : '';
    const formatted = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(val);
    return {
        text: `${sign}${formatted}%`,
        isDown: val < 0,
    };
});
</script>

<template>
    <Head :title="meta.headTitle" />

    <AdminLayout :title="meta.pageTitle">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section
                class="flex w-full items-center justify-between gap-4 rounded-lg border border-sky-100 bg-gradient-to-r from-[#e3f3fe] via-[#f1f9ff] to-white px-4 py-3.5 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.16)] sm:px-5 sm:py-4"
            >
                <div class="min-w-0">
                    <h1 class="font-heading text-lg font-semibold tracking-tight text-[#0f2342] sm:text-xl">
                        {{ greeting.label }}, <span class="text-[#1b75bc]">{{ user?.name || meta.greetingTitle }}</span>
                    </h1>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600 sm:text-[13px]">
                        {{ meta.description }}
                    </p>
                </div>

                <span
                    aria-hidden="true"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg ring-1 shadow-xs sm:h-12 sm:w-12"
                    :class="greeting.iconBg"
                >
                    <component :is="greeting.icon" class="h-5 w-5 sm:h-6 sm:w-6" />
                </span>
            </section>

            <section
                aria-label="Ringkasan statistik"
                class="grid gap-3 sm:grid-cols-2"
                :class="statCards.length === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3'"
            >
                <article
                    v-for="card in statCards"
                    :key="card.key"
                    class="rounded-lg border p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)] transition"
                    :class="card.cardClass"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-600">
                                {{ card.label }}
                            </p>
                            <p class="mt-1.5 truncate font-hero text-xl font-extrabold sm:text-2xl" :class="card.valueClass">
                                {{ card.value }}
                            </p>
                        </div>

                        <span
                            aria-hidden="true"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ring-1"
                            :class="card.iconClass"
                        >
                            <component :is="card.icon" class="h-5 w-5" />
                        </span>
                    </div>

                    <p class="mt-2.5 truncate text-[11px] font-semibold" :class="card.hintClass">
                        {{ card.hint }}
                    </p>
                </article>
            </section>

            <section aria-label="Grafik tren dan ringkasan harian" class="grid gap-4 lg:grid-cols-12">
                <article class="flex flex-col rounded-lg border border-sky-200/80 bg-gradient-to-br from-sky-50/45 via-white to-white p-4 text-[#0f2342] shadow-[0_6px_18px_-8px_rgba(27,117,188,0.14)] sm:p-5 lg:col-span-7">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-hero text-base font-bold text-[#0f2342]">
                                Tren Pesanan Harian
                            </h2>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">
                                7 hari terakhir ·
                                <span class="font-bold text-[#1b75bc]">{{ dailyOrdersChart.currentTotal }} pesanan masuk</span>
                            </p>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-extrabold"
                            :class="
                                trendFormatted.isDown
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            "
                        >
                            <component
                                :is="trendFormatted.isDown ? TrendingDown : TrendingUp"
                                class="h-3.5 w-3.5 shrink-0"
                                :stroke-width="2.4"
                                aria-hidden="true"
                            />
                            <span>{{ trendFormatted.text }}</span>
                        </span>
                    </div>

                    <div class="relative mt-4 w-full flex-1">
                        <div
                            v-if="inspectedPoint && tooltipPositionStyle"
                            role="status"
                            class="pointer-events-none absolute z-20 w-max max-w-[16.5rem] rounded-lg border border-sky-200 bg-white/95 px-3 py-2 text-left text-[#0f2342] shadow-[0_10px_28px_-6px_rgba(27,117,188,0.22)] backdrop-blur-sm transition-all duration-150"
                            :style="tooltipPositionStyle.wrapper"
                        >
                            <p class="text-[11px] font-semibold text-slate-500">
                                {{ inspectedPoint.fullDate }}
                            </p>
                            <p class="mt-0.5 text-[11px] font-bold leading-snug text-[#0f2342]">
                                {{ inspectedPoint.treatmentsSummary || 'Belum ada pesanan masuk' }}
                            </p>
                            <p v-if="(inspectedPoint.orderCodes?.length ?? 0) > 0" class="mt-0.5 text-[10px] font-semibold text-[#1b75bc]">
                                {{ inspectedPoint.orderCodes?.join(', ') }}
                                <span v-if="(inspectedPoint.verifiedCount ?? 0) > 0 || (inspectedPoint.pendingCount ?? 0) > 0" class="text-slate-500">
                                    · {{ inspectedPoint.verifiedCount ?? 0 }} Setuju, {{ inspectedPoint.pendingCount ?? 0 }} Pending
                                </span>
                            </p>
                            <p class="mt-1 text-xs font-extrabold text-[#155f99]">
                                Pesanan: {{ inspectedPoint.count }}
                                <span v-if="inspectedPoint.revenue !== null && inspectedPoint.revenue !== undefined && inspectedPoint.revenue > 0" class="font-bold text-emerald-700">
                                    · {{ formatRupiah(inspectedPoint.revenue) }}
                                </span>
                            </p>
                            <span
                                aria-hidden="true"
                                class="absolute -bottom-1.5 h-2.5 w-2.5 border-r border-b border-sky-200 bg-white/95"
                                :style="tooltipPositionStyle.caret"
                            />
                        </div>

                        <svg
                            v-if="chartModel.coords.length > 0"
                            :viewBox="`0 0 ${CHART_WIDTH} ${CHART_HEIGHT}`"
                            role="img"
                            aria-label="Grafik tren jumlah pesanan masuk 7 hari terakhir"
                            class="h-auto w-full overflow-visible select-none"
                            @mouseleave="hoveredPointIndex = null"
                        >
                            <defs>
                                <linearGradient id="auroraOrdersArea" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#60a5fa" stop-opacity="0.34" />
                                    <stop offset="65%" stop-color="#93c5fd" stop-opacity="0.18" />
                                    <stop offset="100%" stop-color="#e0f2fe" stop-opacity="0.06" />
                                </linearGradient>
                                <radialGradient id="auroraOrdersOrb" cx="35%" cy="32%" r="68%">
                                    <stop offset="0%" stop-color="#e0f2fe" />
                                    <stop offset="52%" stop-color="#60a5fa" />
                                    <stop offset="100%" stop-color="#3b82f6" />
                                </radialGradient>
                            </defs>

                            <rect
                                :x="PAD_LEFT"
                                :y="PAD_TOP"
                                :width="PLOT_WIDTH"
                                :height="PLOT_HEIGHT"
                                fill="none"
                                stroke="rgba(148, 163, 184, 0.45)"
                                stroke-dasharray="4 4"
                                stroke-width="1"
                            />

                            <g v-for="tick in chartModel.yTicks" :key="`y-${tick.value}`">
                                <line
                                    :x1="PAD_LEFT"
                                    :y1="tick.y"
                                    :x2="PAD_LEFT + PLOT_WIDTH"
                                    :y2="tick.y"
                                    stroke="rgba(148, 163, 184, 0.38)"
                                    stroke-dasharray="4 4"
                                    stroke-width="1"
                                />
                                <text
                                    :x="PAD_LEFT - 10"
                                    :y="tick.y + 4"
                                    text-anchor="end"
                                    class="fill-slate-500 text-[11px] font-semibold"
                                >
                                    {{ tick.value }}
                                </text>
                            </g>

                            <g v-for="pt in chartModel.coords" :key="`v-${pt.date}`">
                                <line
                                    :x1="pt.x"
                                    :y1="PAD_TOP"
                                    :x2="pt.x"
                                    :y2="PAD_TOP + PLOT_HEIGHT"
                                    stroke="rgba(148, 163, 184, 0.32)"
                                    stroke-dasharray="4 4"
                                    stroke-width="1"
                                />
                            </g>

                            <path :d="chartModel.areaPath" fill="url(#auroraOrdersArea)" />

                            <path
                                :d="chartModel.linePath"
                                fill="none"
                                stroke="#60a5fa"
                                stroke-width="3"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <g
                                v-for="pt in chartModel.coords"
                                :key="pt.date"
                                class="cursor-pointer focus:outline-none"
                                tabindex="0"
                                @mouseenter="hoveredPointIndex = pt.index"
                                @focus="hoveredPointIndex = pt.index"
                                @blur="hoveredPointIndex = null"
                                @click="togglePinnedPoint(pt.index)"
                            >
                                <circle :cx="pt.x" :cy="pt.y" r="18" fill="transparent" />

                                <circle
                                    v-if="activePointIndex === pt.index"
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    r="13"
                                    fill="#60a5fa"
                                    fill-opacity="0.24"
                                />
                                <circle
                                    v-else
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    r="7.5"
                                    fill="#bae6fd"
                                    fill-opacity="0.7"
                                />

                                <circle
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    :r="activePointIndex === pt.index ? 8 : 5.5"
                                    fill="url(#auroraOrdersOrb)"
                                    stroke="#ffffff"
                                    :stroke-width="activePointIndex === pt.index ? 3 : 2"
                                />

                                <g v-if="activePointIndex === pt.index && !inspectedPoint">
                                    <rect
                                        :x="pt.x - 19"
                                        :y="pt.y - 36"
                                        width="38"
                                        height="22"
                                        rx="6"
                                        fill="#e0f2fe"
                                        stroke="#7dd3fc"
                                        stroke-width="1"
                                    />
                                    <text
                                        :x="pt.x"
                                        :y="pt.y - 21"
                                        text-anchor="middle"
                                        class="fill-[#0c4a7e] text-[11px] font-extrabold"
                                    >
                                        {{ pt.count }}
                                    </text>
                                </g>
                                <text
                                    v-else-if="activePointIndex !== pt.index"
                                    :x="pt.x"
                                    :y="pt.y - 12"
                                    text-anchor="middle"
                                    class="fill-[#0f2342] text-[11px] font-extrabold"
                                >
                                    {{ pt.count }}
                                </text>

                                <text
                                    :x="pt.x"
                                    :y="PAD_TOP + PLOT_HEIGHT + 22"
                                    text-anchor="middle"
                                    class="text-[11px] font-semibold"
                                    :class="activePointIndex === pt.index ? 'fill-[#155f99] font-bold' : 'fill-slate-500'"
                                >
                                    {{ pt.label }}
                                </text>
                            </g>
                        </svg>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-sky-100 pt-2.5 text-[11px] text-slate-500">
                        <span>
                            Dibandingkan 7 hari sebelumnya (<strong class="text-[#0f2342]">{{ dailyOrdersChart.previousTotal }} pesanan</strong>)
                        </span>
                        <span v-if="activePointIndex >= 0 && chartModel.coords[activePointIndex]" class="font-semibold text-[#155f99]">
                            {{ chartModel.coords[activePointIndex].fullDate }}: {{ chartModel.coords[activePointIndex].count }} pesanan
                        </span>
                    </div>
                </article>

                <aside class="flex flex-col gap-4 lg:col-span-5">
                    <article
                        class="rounded-lg border p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.14)] sm:p-5"
                        :class="
                            pendingOrders.length > 0
                                ? 'border-amber-200/90 bg-gradient-to-br from-amber-50/75 via-white to-white'
                                : 'border-emerald-200/80 bg-gradient-to-br from-emerald-50/60 via-white to-white'
                        "
                    >
                        <div class="flex items-center justify-between gap-2 border-b pb-3" :class="pendingOrders.length > 0 ? 'border-amber-200/70' : 'border-emerald-200/70'">
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex h-7 w-7 items-center justify-center rounded-md ring-1"
                                    :class="
                                        pendingOrders.length > 0
                                            ? 'bg-amber-100/80 text-amber-600 ring-amber-200/80'
                                            : 'bg-emerald-100/80 text-emerald-600 ring-emerald-200/80'
                                    "
                                >
                                    <component :is="pendingOrders.length > 0 ? BellRing : CheckCircle2" class="h-4 w-4" aria-hidden="true" />
                                </span>
                                <h2 class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                    Notifikasi Validasi
                                </h2>
                            </div>

                            <span
                                class="rounded-md border px-2 py-0.5 text-[11px] font-extrabold"
                                :class="
                                    pendingOrders.length > 0
                                        ? 'border-amber-300 bg-amber-100/80 text-amber-800'
                                        : 'border-emerald-300 bg-emerald-100/80 text-emerald-700'
                                "
                            >
                                {{ stats.pendingBookings }} pending
                            </span>
                        </div>

                        <div v-if="pendingOrders.length > 0" class="mt-3 space-y-2.5">
                            <ul class="divide-y divide-amber-100">
                                <li
                                    v-for="item in pendingOrders"
                                    :key="item.id"
                                    class="flex items-start justify-between gap-2.5 py-2 first:pt-0 last:pb-0"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-[#0f2342]">
                                            <span class="text-[#155f99]">{{ item.booking_code }}</span>
                                            · {{ item.child_name !== '-' ? item.child_name : item.customer_name }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[11px] font-medium text-slate-600">
                                            {{ item.treatment_label }} · {{ item.schedule_label }}
                                        </p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <span class="inline-flex rounded border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">
                                            {{ item.payment_type }}
                                        </span>
                                        <p class="mt-0.5 text-[10px] font-medium text-slate-400">
                                            {{ item.created_ago }}
                                        </p>
                                    </div>
                                </li>
                            </ul>

                            <Link
                                :href="route(`${rolePrefix}.pesanan`)"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-md border border-amber-300 bg-amber-100/70 px-3 py-2 text-xs font-bold text-amber-900 transition hover:bg-amber-200/70"
                            >
                                <span>Validasi Pesanan Sekarang</span>
                                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>

                        <div v-else class="mt-3 flex items-center justify-between gap-3 rounded-md border border-dashed border-emerald-200 bg-white/80 px-3 py-3">
                            <p class="text-xs font-semibold text-emerald-800">
                                Semua pesanan sudah divalidasi.
                            </p>
                            <Link
                                :href="route(`${rolePrefix}.pesanan`)"
                                class="inline-flex shrink-0 items-center gap-1 text-[11px] font-bold text-[#1b75bc] transition hover:text-[#155f99]"
                            >
                                <span>Data Pesanan</span>
                                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </article>

                    <article class="flex-1 rounded-lg border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.14)] sm:p-5">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-md bg-rose-50 text-[#c94270] ring-1 ring-rose-200/70">
                                    <CalendarCheck class="h-4 w-4" aria-hidden="true" />
                                </span>
                                <h2 class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                    Jadwal Hari Ini
                                </h2>
                            </div>

                            <Link
                                :href="route(`${rolePrefix}.pesanan`)"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1b75bc] transition hover:text-[#155f99]"
                            >
                                <span>Lihat Semua</span>
                                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                            </Link>
                        </div>

                        <ul v-if="todaySchedule.length > 0" class="mt-3 divide-y divide-slate-100">
                            <li
                                v-for="item in todaySchedule"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="shrink-0 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-extrabold text-[#155f99]">
                                        {{ item.visit_time }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-[#0f2342]">
                                            {{ item.child_name !== '-' ? item.child_name : item.customer_name }}
                                            <span class="font-semibold text-slate-400">· {{ item.booking_code }}</span>
                                        </p>
                                        <p class="truncate text-[11px] font-medium text-slate-500">
                                            {{ item.treatment_label }}
                                        </p>
                                    </div>
                                </div>

                                <span
                                    class="shrink-0 rounded-md border px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide"
                                    :class="
                                        item.status === 'verified'
                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-700'
                                            : 'border-amber-300 bg-amber-50 text-amber-800'
                                    "
                                >
                                    {{ item.status === 'verified' ? 'Setuju' : 'Pending' }}
                                </span>
                            </li>
                        </ul>

                        <p v-else class="mt-3 rounded-md border border-dashed border-slate-200 bg-slate-50/70 px-3 py-4 text-center text-xs font-medium text-slate-500">
                            Belum ada jadwal kunjungan treatment untuk hari ini.
                        </p>
                    </article>
                </aside>
            </section>
        </div>
    </AdminLayout>
</template>
