<script setup lang="ts">
import LayananIcon from '@/components/LayananIcon.vue';
import UserLayout from '@/layouts/UserLayout.vue';
import { buildBookingWhatsAppUrl } from '@/lib/bookingWhatsApp';
import { formatChildAge, formatIndonesianDate, formatIndonesianWeekday, formatRupiah } from '@/lib/dateFormat';
import { animateSlide, animateSoftReveal } from '@/lib/userPageMotion';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Calendar, CheckCircle2, ChevronRight, Clock, Info, MessageCircle, ReceiptText, Sparkles, XCircle } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

interface BookingTreatmentRow {
    id: string;
    title: string;
    price_amount: number;
    duration: string;
}

type BookingStatus = 'pending' | 'verified' | 'cancelled';

interface BookingRecord {
    id: number;
    booking_code: string;
    queue_number: string;
    status: BookingStatus;
    treatments: BookingTreatmentRow[];
    visit_date: string | null;
    visit_time: string;
    notes: string;
    voucher_code: string | null;
    discount_percent: number;
    subtotal_amount: number;
    discount_amount: number;
    tax_amount: number;
    total_amount: number;
    payment_type: 'dp' | 'lunas';
    payment_method: 'bri' | 'qris' | 'cash';
    paid_amount: number;
    remaining_amount: number;
    verified_at: string | null;
    created_at: string | null;
}

const props = defineProps<{
    bookings: BookingRecord[];
}>();

const page = usePage<{ auth: SharedData['auth']; flash?: SharedData['flash'] }>();
const user = computed(() => page.props.auth.user);
const flashSuccess = computed(() => page.props.flash?.success);

type StatusFilter = 'all' | 'pending' | 'verified';
const activeFilter = ref<StatusFilter>('all');
const selectedBooking = ref<BookingRecord | null>(null);
const detailRef = ref<HTMLElement | null>(null);
const listRef = ref<HTMLElement | null>(null);

watch(activeFilter, () => {
    nextTick(() => {
        const targets = listRef.value?.querySelectorAll('[data-user-gsap="booking-card"], [data-user-gsap="empty-state"]');
        if (targets && targets.length > 0) {
            animateSoftReveal(targets);
        }
    });
});

const pendingCount = computed(() => props.bookings.filter((b) => b.status === 'pending').length);
const verifiedCount = computed(() => props.bookings.filter((b) => b.status === 'verified').length);

const filterTabs = computed(() => [
    { value: 'all' as StatusFilter, label: `Semua (${props.bookings.length})` },
    { value: 'pending' as StatusFilter, label: `Pending (${pendingCount.value})` },
    { value: 'verified' as StatusFilter, label: `Terverifikasi (${verifiedCount.value})` },
]);

const filteredBookings = computed(() => {
    if (activeFilter.value === 'all') return props.bookings;
    return props.bookings.filter((item) => item.status === activeFilter.value);
});

const formatVisitSchedule = (date: string | null, time: string): string => {
    const weekday = formatIndonesianWeekday(date);
    const formatted = formatIndonesianDate(date, '-');
    return `${weekday ? `${weekday}, ` : ''}${formatted} · ${time} WIB`;
};

const formatOrderedAt = (iso: string | null): string => {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '-';
    const weekday = formatIndonesianWeekday(iso.slice(0, 10));
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    return `${weekday ? `${weekday}, ` : ''}${hh}:${mm} WIB`;
};

const formatTreatmentSummary = (treatments: BookingTreatmentRow[]): string => {
    if (!treatments.length) return 'Treatment';
    if (treatments.length === 1) return treatments[0].title;
    return `${treatments[0].title} +${treatments.length - 1} lainnya`;
};

const BOOKING_STATUS_META: Record<BookingStatus, {
    receiptLabel: string;
    cardLabel: string;
    receiptClass: string;
    cardClass: string;
    icon: typeof CheckCircle2;
}> = {
    verified: {
        receiptLabel: 'STATUS: TERVERIFIKASI',
        cardLabel: 'Terverifikasi Admin',
        receiptClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        cardClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        icon: CheckCircle2,
    },
    cancelled: {
        receiptLabel: 'STATUS: DIBATALKAN',
        cardLabel: 'Dibatalkan',
        receiptClass: 'border-rose-200 bg-rose-50 text-rose-700',
        cardClass: 'border-rose-200 bg-rose-50 text-rose-700',
        icon: XCircle,
    },
    pending: {
        receiptLabel: 'STATUS: MENUNGGU',
        cardLabel: 'Pending',
        receiptClass: 'border-amber-200 bg-amber-50/90 text-amber-600',
        cardClass: 'border-amber-200 bg-amber-50 text-amber-800',
        icon: Clock,
    },
};

const getStatusMeta = (status: BookingStatus) => BOOKING_STATUS_META[status] ?? BOOKING_STATUS_META.pending;

const openDetail = (booking: BookingRecord | null): void => {
    selectedBooking.value = booking;
    nextTick(() => {
        animateSlide(booking ? detailRef.value : listRef.value, booking ? 'forward' : 'back');
    });
    if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

const buildAdminWhatsAppUrl = (booking: BookingRecord): string =>
    buildBookingWhatsAppUrl({
        bookingCode: booking.booking_code,
        phone: user.value?.phone,
        parentName: user.value?.name,
        childName: user.value?.child_name,
        childBirthDate: user.value?.child_birth_date,
        visitDate: booking.visit_date,
        visitTime: booking.visit_time,
        notes: booking.notes,
        treatments: booking.treatments.map((item) => ({
            title: item.title,
            priceAmount: item.price_amount,
        })),
        subtotalAmount: booking.subtotal_amount,
        voucherCode: booking.voucher_code,
        discountPercent: booking.discount_percent,
        discountAmount: booking.discount_amount,
        taxAmount: booking.tax_amount,
        totalAmount: booking.total_amount,
        paymentMethod: booking.payment_method,
        paymentType: booking.payment_type,
        paidAmount: booking.paid_amount,
        remainingAmount: booking.remaining_amount,
    });
</script>

<template>
    <Head :title="selectedBooking ? `Struk ${selectedBooking.booking_code}` : 'Riwayat'" />

    <UserLayout
        :title="selectedBooking ? 'Detail Pesanan' : 'Riwayat'"
        :on-back="selectedBooking ? () => openDetail(null) : undefined"
    >
        <!-- Detail Struk Dalam Halaman -->
        <div v-if="selectedBooking" ref="detailRef" class="mx-auto w-full max-w-md space-y-2.5">
            <div
                class="flex items-center justify-center gap-1.5 rounded-xl border px-3 py-2 text-[11px] font-extrabold uppercase tracking-wider sm:text-xs"
                :class="getStatusMeta(selectedBooking.status).receiptClass"
            >
                <CheckCircle2 v-if="selectedBooking.status === 'verified'" class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <XCircle v-else-if="selectedBooking.status === 'cancelled'" class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <Info v-else class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span>
                    {{ getStatusMeta(selectedBooking.status).receiptLabel }}
                </span>
            </div>

            <!-- Struk Digital -->
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-4 py-4 shadow-sm sm:px-5 sm:py-5">
                <!-- Store Header -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-hero text-base font-extrabold tracking-wide text-[#0f2342] uppercase sm:text-lg">
                            AURORA BABY SPA
                        </h2>
                        <p class="mt-0.5 text-[10px] font-semibold uppercase leading-relaxed text-slate-500 sm:text-[10.5px]">
                            JL. SAM RATULANGI NO. 25 BANDAR LAMPUNG
                            <br />
                            WA: 0813-7778-7261
                        </p>
                    </div>

                    <span class="shrink-0 rounded-lg border border-rose-200/80 bg-rose-50 px-2.5 py-1 font-hero text-[11px] font-extrabold text-rose-700">
                        Antrian: {{ selectedBooking.queue_number }}
                    </span>
                </div>

                <!-- Order Metadata -->
                <div class="mt-3 space-y-1.5 border-t border-dashed border-slate-200 pt-3 text-xs">
                    <div class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Order ID</span>
                        <span class="text-right font-mono font-bold text-[#0f2342]">{{ selectedBooking.booking_code }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Tanggal Pesan</span>
                        <span class="text-right font-bold text-[#0f2342]">{{ formatOrderedAt(selectedBooking.created_at) }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Jadwal Treatment</span>
                        <span class="min-w-0 break-words text-right font-bold text-[#155f99]">
                            {{ formatVisitSchedule(selectedBooking.visit_date, selectedBooking.visit_time) }}
                        </span>
                    </div>
                </div>

                <!-- Pelanggan -->
                <div class="mt-3 space-y-1.5 border-t border-dashed border-slate-200 pt-3 text-xs">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
                        PELANGGAN
                    </p>
                    <div class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Nama Orang Tua</span>
                        <span class="min-w-0 break-words text-right font-bold text-[#0f2342]">{{ user?.name || '-' }}</span>
                    </div>
                    <div v-if="user?.child_name" class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Nama Anak</span>
                        <span class="min-w-0 break-words text-right font-bold text-[#0f2342]">{{ user.child_name }}</span>
                    </div>
                    <div v-if="user?.child_birth_date" class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Usia Anak</span>
                        <span class="text-right font-bold text-[#0f2342]">{{ formatChildAge(user.child_birth_date) }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">No. WhatsApp</span>
                        <span class="text-right font-bold text-[#0f2342]">{{ user?.phone || '-' }}</span>
                    </div>
                    <div v-if="selectedBooking.notes" class="flex items-start justify-between gap-3">
                        <span class="shrink-0 font-medium text-slate-500">Catatan</span>
                        <span class="min-w-0 break-words text-right font-semibold text-slate-700">{{ selectedBooking.notes }}</span>
                    </div>
                </div>

                <!-- Rincian Layanan -->
                <div class="mt-3 space-y-2 border-t border-dashed border-slate-200 pt-3 text-xs">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
                        RINCIAN LAYANAN
                    </p>
                    <div
                        v-for="(item, idx) in selectedBooking.treatments"
                        :key="`${selectedBooking.id}-${item.id}-${idx}`"
                        class="flex items-start justify-between gap-3"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="break-words font-bold text-[#0f2342]">{{ item.title }}</p>
                            <p class="text-[11px] font-medium text-slate-500">
                                1 sesi &times; {{ formatRupiah(item.price_amount) }} ({{ item.duration }})
                            </p>
                        </div>
                        <span class="shrink-0 font-bold text-[#0f2342]">
                            {{ formatRupiah(item.price_amount) }}
                        </span>
                    </div>

                    <div class="space-y-1 border-t border-slate-100 pt-2 text-[11px]">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Subtotal Layanan</span>
                            <span class="font-semibold text-[#0f2342]">{{ formatRupiah(selectedBooking.subtotal_amount) }}</span>
                        </div>
                        <div v-if="selectedBooking.discount_amount > 0" class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">
                                Diskon {{ selectedBooking.voucher_code ? `(${selectedBooking.voucher_code})` : '' }}
                            </span>
                            <span class="font-semibold text-rose-600">- {{ formatRupiah(selectedBooking.discount_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">
                                PPN (5%) &middot;
                                {{
                                    selectedBooking.payment_method === 'bri'
                                        ? 'BRI'
                                        : selectedBooking.payment_method === 'cash'
                                          ? 'Tunai'
                                          : 'QRIS'
                                }}
                            </span>
                            <span class="font-semibold text-[#0f2342]">
                                {{ formatRupiah(selectedBooking.tax_amount) }} &middot;
                                {{ selectedBooking.payment_type === 'dp' ? 'DP' : 'Lunas' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Total Bayar -->
                <div class="mt-3 flex items-center justify-between gap-3 border-t border-dashed border-slate-200 pt-3">
                    <div>
                        <span class="block font-hero text-xs font-extrabold uppercase tracking-wide text-[#0f2342] sm:text-sm">
                            TOTAL BAYAR
                        </span>
                        <span v-if="selectedBooking.remaining_amount > 0" class="text-[11px] font-semibold text-rose-600">
                            Sisa tagihan: {{ formatRupiah(selectedBooking.remaining_amount) }}
                        </span>
                    </div>
                    <span class="font-hero text-xl font-extrabold text-[#1b75bc]">
                        {{ formatRupiah(selectedBooking.paid_amount) }}
                    </span>
                </div>

                <!-- Footer Struk -->
                <div class="mt-3.5 border-t border-dashed border-slate-200 pt-3 text-center">
                    <p class="font-hero text-xs font-extrabold uppercase tracking-[0.22em] text-[#0f2342]">
                        TERIMA KASIH
                    </p>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        KEPUASAN ANDA ADALAH PRIORITAS KAMI
                    </p>
                </div>
            </div>

            <a
                v-if="selectedBooking.status === 'pending'"
                :href="buildAdminWhatsAppUrl(selectedBooking)"
                target="_blank"
                rel="noopener noreferrer"
                class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-bold text-emerald-700 shadow-xs transition hover:bg-emerald-100"
            >
                <MessageCircle class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Hubungi Admin WA</span>
            </a>
        </div>

        <!-- Daftar Riwayat Pesanan -->
        <div v-else ref="listRef" class="mx-auto w-full max-w-3xl space-y-4">
            <div
                v-if="flashSuccess"
                class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-xs font-semibold text-emerald-800 sm:text-[13px]"
            >
                <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                <span>{{ flashSuccess }}</span>
            </div>

            <div data-user-gsap class="grid grid-cols-3 gap-2">
                <button
                    v-for="tab in filterTabs"
                    :key="tab.value"
                    type="button"
                    class="cursor-pointer rounded-xl border px-2.5 py-2 text-center text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 sm:text-[13px]"
                    :class="
                        activeFilter === tab.value
                            ? 'border-[#1b75bc] bg-[#1b75bc] text-white shadow-sm'
                            : 'border-sky-100 bg-white text-slate-700 hover:border-sky-200'
                    "
                    @click="activeFilter = tab.value"
                >
                    {{ tab.label }}
                </button>
            </div>

            <div v-if="filteredBookings.length" class="space-y-3">
                <article
                    v-for="booking in filteredBookings"
                    :key="booking.id"
                    data-user-gsap="booking-card"
                    class="rounded-2xl border border-sky-100/90 bg-white p-3.5 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] transition hover:border-sky-200 sm:p-4"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="shrink-0 rounded-lg border border-rose-200/80 bg-rose-50 px-2.5 py-0.5 font-hero text-xs font-extrabold text-rose-700">
                            Antrian: {{ booking.queue_number }}
                        </span>

                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="getStatusMeta(booking.status).cardClass"
                        >
                            <component :is="getStatusMeta(booking.status).icon" class="h-3 w-3 shrink-0" aria-hidden="true" />
                            <span>{{ getStatusMeta(booking.status).cardLabel }}</span>
                        </span>
                    </div>

                    <p class="mt-2 text-[11px] font-medium text-slate-500 sm:text-xs">
                        Dipesan pada: {{ formatOrderedAt(booking.created_at) }}
                    </p>

                    <div class="mt-2.5 space-y-2 border-t border-slate-100 pt-2.5">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-[#0f2342] sm:text-[13px]">
                            <Calendar class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                            <span class="leading-snug">{{ formatVisitSchedule(booking.visit_date, booking.visit_time) }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 flex-1 items-center gap-1.5 text-xs font-semibold text-slate-700 sm:text-[13px]">
                                <LayananIcon class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" />
                                <span class="min-w-0 break-words leading-snug">
                                    {{ formatTreatmentSummary(booking.treatments) }}
                                </span>
                            </div>

                            <span class="shrink-0 font-hero text-sm font-extrabold text-emerald-700 sm:text-base">
                                {{ formatRupiah(booking.total_amount) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 border-t border-slate-100 pt-2.5">
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-100 bg-sky-50/75 px-3 py-2 text-xs font-bold text-[#1b75bc] transition hover:border-sky-200 hover:bg-sky-100/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                            @click="openDetail(booking)"
                        >
                            <ReceiptText class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>Lihat Struk</span>
                            <ChevronRight class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                        </button>
                    </div>
                </article>
            </div>

            <div
                v-else-if="activeFilter !== 'all'"
                data-user-gsap="empty-state"
                class="px-5 py-14 text-center"
            >
                <ReceiptText class="mx-auto h-10 w-10 text-slate-300" aria-hidden="true" />
                <p class="mt-2.5 text-xs font-medium text-slate-400 sm:text-sm">
                    {{
                        activeFilter === 'pending'
                            ? 'Belum ada pesanan pending.'
                            : 'Belum ada pesanan terverifikasi.'
                    }}
                </p>
            </div>

            <div
                v-else
                data-user-gsap="empty-state"
                class="rounded-2xl border border-dashed border-sky-200 bg-white px-5 py-10 text-center shadow-[0_6px_18px_-6px_rgba(27,117,188,0.08)]"
            >
                <ReceiptText class="mx-auto h-10 w-10 text-sky-300" aria-hidden="true" />
                <h2 class="mt-3 font-hero text-base font-bold text-[#0f2342]">
                    Belum Ada Riwayat Booking
                </h2>
                <p class="mt-1 text-xs font-medium text-slate-600 sm:text-sm">
                    Pesanan yang Anda konfirmasi akan muncul di halaman ini.
                </p>
                <Link
                    :href="route('user.layanan')"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#1b75bc] px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] sm:text-sm"
                >
                    <Sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Pilih Layanan Spa</span>
                </Link>
            </div>
        </div>
    </UserLayout>
</template>
