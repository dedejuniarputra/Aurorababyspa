<script setup lang="ts">
import ChildDataDetails from '@/components/ChildDataDetails.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import { formatIndonesianDate, formatIndonesianWeekday, formatRupiah, toLocalIsoDate } from '@/lib/dateFormat';
import type { SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight, Clock, Eye, EyeOff, Mail, Phone, Search, SlidersHorizontal, Trash2, XCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

type BookingStatus = 'pending' | 'verified' | 'cancelled';

interface BookingRow {
    id: number;
    user_id?: number | null;
    booking_code: string;
    customer_name: string;
    email?: string;
    child_name?: string | null;
    child_birth_date?: string | null;
    child_gender?: string | null;
    phone: string;
    treatments: Array<{ id?: string; title: string; price_amount?: number; duration?: string }>;
    visit_date: string | null;
    visit_time: string;
    payment_type: 'dp' | 'lunas';
    paid_amount: number;
    remaining_amount: number;
    total_amount: number;
    status: BookingStatus;
    created_at?: string | null;
}

interface BookingScheduleConfig {
    start_hour: number;
    end_hour: number;
    disabled_hours: number[];
    max_slots_per_time: number;
    time_slots: string[];
    range_label: string;
}

const props = withDefaults(
    defineProps<{
        bookings?: BookingRow[];
        bookingSchedule?: BookingScheduleConfig;
    }>(),
    {
        bookings: () => [],
        bookingSchedule: () => ({
            start_hour: 9,
            end_hour: 20,
            disabled_hours: [],
            max_slots_per_time: 2,
            time_slots: ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            range_label: '09:00 - 20:00',
        }),
    },
);

const page = usePage<{ auth: SharedData['auth'] }>();
const updatingId = ref<number | null>(null);
const deletingId = ref<number | null>(null);
const isBulkUpdating = ref(false);
const isBulkDeleting = ref(false);

const rolePrefix = computed(() => {
    const role = page.props.auth.user?.role;
    if (role === 'superadmin') return 'superadmin';
    if (role === 'karyawan') return 'karyawan';
    return 'admin';
});

const statusRouteName = computed(() => `${rolePrefix.value}.pesanan.status`);
const bulkStatusRouteName = computed(() => `${rolePrefix.value}.pesanan.bulk-status`);
const destroyRouteName = computed(() => `${rolePrefix.value}.pesanan.destroy`);
const bulkDestroyRouteName = computed(() => `${rolePrefix.value}.pesanan.bulk-destroy`);

const STATUS_OPTIONS: BookingStatus[] = ['pending', 'verified', 'cancelled'];

const STATUS_META: Record<BookingStatus, {
    label: string;
    badgeClass: string;
    staticClass: string;
    optionClass: string;
    activeOptionClass: string;
    icon: typeof Clock;
}> = {
    pending: {
        label: 'Pending',
        badgeClass: 'border-amber-400 bg-amber-100 text-amber-800 hover:bg-amber-200/75',
        staticClass: 'border-amber-400 bg-amber-100 text-amber-800',
        optionClass: 'text-amber-800 hover:bg-amber-50',
        activeOptionClass: 'bg-amber-100/90 text-amber-900',
        icon: Clock,
    },
    verified: {
        label: 'Setuju',
        badgeClass: 'border-emerald-400 bg-emerald-100 text-emerald-800 hover:bg-emerald-200/75',
        staticClass: 'border-emerald-400 bg-emerald-100 text-emerald-800',
        optionClass: 'text-emerald-800 hover:bg-emerald-50',
        activeOptionClass: 'bg-emerald-100/90 text-emerald-900',
        icon: CheckCircle2,
    },
    cancelled: {
        label: 'Batal',
        badgeClass: 'border-rose-400 bg-rose-100 text-rose-800 hover:bg-rose-200/75',
        staticClass: 'border-rose-400 bg-rose-100 text-rose-800',
        optionClass: 'text-rose-800 hover:bg-rose-50',
        activeOptionClass: 'bg-rose-100/90 text-rose-900',
        icon: XCircle,
    },
};

const getStatusMeta = (status: BookingStatus) => STATUS_META[status] ?? STATUS_META.pending;

type SectionKey = 'pending' | 'validated';

interface SectionState {
    searchQuery: string;
    dateFilterType: 'visit' | 'ordered';
    dateFilterValue: string;
    currentPage: number;
    selectionMode: boolean;
    selectedIds: number[];
    showOlderBookings: boolean;
    showChildDetails: boolean;
    showOrderedAt: boolean;
}

const createSectionState = (): SectionState => ({
    searchQuery: '',
    dateFilterType: 'visit',
    dateFilterValue: '',
    currentPage: 1,
    selectionMode: false,
    selectedIds: [],
    showOlderBookings: true,
    showChildDetails: true,
    showOrderedAt: false,
});

const sectionStates = reactive<Record<SectionKey, SectionState>>({
    pending: createSectionState(),
    validated: createSectionState(),
});

const openMenu = ref<{ booking: BookingRow; top: number; left: number; width: number } | null>(null);

const closeStatusMenu = (): void => {
    openMenu.value = null;
};

const onKeyDown = (event: KeyboardEvent): void => {
    if (event.key === 'Escape') closeStatusMenu();
};

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('scroll', closeStatusMenu, true);
    window.addEventListener('resize', closeStatusMenu);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('scroll', closeStatusMenu, true);
    window.removeEventListener('resize', closeStatusMenu);
});

const toggleStatusMenu = (booking: BookingRow, event: MouseEvent): void => {
    if (updatingId.value !== null) return;

    if (openMenu.value?.booking.id === booking.id) {
        closeStatusMenu();
        return;
    }

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const menuHeight = 128;
    const top = rect.bottom + menuHeight + 12 > window.innerHeight ? rect.top - menuHeight - 6 : rect.bottom + 6;
    const width = Math.max(128, rect.width);
    const left = Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8));

    openMenu.value = { booking, top, left, width };
};

const selectBookingStatus = (item: BookingRow, nextStatus: BookingStatus): void => {
    closeStatusMenu();

    if (updatingId.value !== null || nextStatus === item.status) {
        return;
    }

    router.patch(
        route(statusRouteName.value, { booking: item.id }),
        { status: nextStatus },
        {
            preserveScroll: true,
            onStart: () => {
                updatingId.value = item.id;
            },
            onError: async () => {
                const Swal = await loadAuthSwal();
                void Swal.fire({
                    icon: 'error',
                    title: 'Gagal memperbarui status',
                    text: 'Terjadi kesalahan saat menyimpan status pesanan.',
                });
            },
            onFinish: () => {
                updatingId.value = null;
            },
        },
    );
};

const formatDateWithWeekday = (iso: string | null): string => {
    if (!iso) return '-';
    const weekday = formatIndonesianWeekday(iso);
    return `${weekday ? `${weekday}, ` : ''}${formatIndonesianDate(iso, '-')}`;
};

const formatVisitSchedule = (date: string | null, time: string): { date: string; time: string } => ({
    date: formatDateWithWeekday(date),
    time: time ? `${time} WIB` : '-',
});

const formatOrderedAt = (iso?: string | null): { date: string; time: string } => {
    if (!iso) return { date: '-', time: '-' };
    const parsed = new Date(iso);
    if (Number.isNaN(parsed.getTime())) return { date: '-', time: '-' };
    const hh = String(parsed.getHours()).padStart(2, '0');
    const mm = String(parsed.getMinutes()).padStart(2, '0');
    return {
        date: formatDateWithWeekday(toLocalIsoDate(parsed)),
        time: `${hh}:${mm} WIB`,
    };
};

const formatTreatmentLabel = (treatments: BookingRow['treatments']): string => {
    if (!treatments.length) return '-';
    if (treatments.length === 1) return treatments[0].title;
    return `${treatments[0].title} +${treatments.length - 1} lainnya`;
};

const ITEMS_PER_PAGE = 15;

const SECTION_CONFIGS: Array<{
    key: SectionKey;
    headingId: string;
    title: string;
    subtitle: string;
    emptyTitle: string;
    emptyDescription: string;
    badgeEmptyClass: string;
    badgeClass: string;
}> = [
    {
        key: 'pending',
        headingId: 'pending-orders-heading',
        title: 'Pesanan Perlu Validasi',
        subtitle: 'Menunggu konfirmasi Setuju atau Batal · Pesanan terbaru di atas',
        emptyTitle: 'Tidak ada pesanan yang perlu divalidasi',
        emptyDescription: 'Pesanan baru berstatus pending akan tampil di sini untuk divalidasi.',
        badgeEmptyClass: 'border-orange-200 bg-orange-50 text-orange-700',
        badgeClass: 'border-orange-300 bg-orange-100 text-orange-800',
    },
    {
        key: 'validated',
        headingId: 'validated-orders-heading',
        title: 'Daftar Data Pesanan',
        subtitle: 'Pesanan yang sudah divalidasi (Setuju / Batal) · Pesanan terbaru di atas',
        emptyTitle: 'Belum ada data pesanan tervalidasi',
        emptyDescription: 'Pesanan yang sudah disetujui atau dibatalkan akan tampil di tabel ini.',
        badgeEmptyClass: 'border-slate-200 bg-slate-100 text-slate-600',
        badgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
];

interface CustomerBookingGroup {
    groupKey: string;
    customer_name: string;
    email?: string;
    child_name?: string | null;
    child_birth_date?: string | null;
    child_gender?: string | null;
    phone: string;
    bookings: BookingRow[];
}

const compareNewestBooking = (a: BookingRow, b: BookingRow): number => {
    const timeA = a.created_at ? Date.parse(a.created_at) : 0;
    const timeB = b.created_at ? Date.parse(b.created_at) : 0;
    if (Number.isFinite(timeA) && Number.isFinite(timeB) && timeA !== timeB) {
        return timeB - timeA;
    }
    return b.id - a.id;
};

const groupBookingsByCustomer = (items: BookingRow[]): CustomerBookingGroup[] => {
    const sorted = [...items].sort(compareNewestBooking);
    const groupsMap = new Map<string, CustomerBookingGroup>();

    for (const item of sorted) {
        const groupKey =
            item.user_id !== null && item.user_id !== undefined
                ? `user-${item.user_id}`
                : `guest-${item.customer_name.trim().toLowerCase()}|${item.phone.trim()}`;

        const existing = groupsMap.get(groupKey);
        if (existing) {
            existing.bookings.push(item);
            continue;
        }

        groupsMap.set(groupKey, {
            groupKey,
            customer_name: item.customer_name,
            email: item.email,
            child_name: item.child_name,
            child_birth_date: item.child_birth_date,
            child_gender: item.child_gender,
            phone: item.phone,
            bookings: [item],
        });
    }

    return Array.from(groupsMap.values());
};

const filterBookingsForSection = (items: BookingRow[], state: SectionState): BookingRow[] => {
    const q = state.searchQuery.trim().toLowerCase();
    const dateTarget = state.dateFilterValue;

    return items.filter((item) => {
        if (q) {
            const matchesText =
                item.booking_code.toLowerCase().includes(q) ||
                item.customer_name.toLowerCase().includes(q) ||
                (item.child_name ?? '').toLowerCase().includes(q);
            if (!matchesText) return false;
        }

        if (dateTarget) {
            const itemDate =
                state.dateFilterType === 'ordered'
                    ? item.created_at
                        ? toLocalIsoDate(new Date(item.created_at))
                        : ''
                    : (item.visit_date ?? '');
            if (itemDate !== dateTarget) return false;
        }

        return true;
    });
};

const getVisiblePages = (currentPage: number, totalPages: number): number[] => {
    if (totalPages <= 5) {
        return Array.from({ length: totalPages }, (_, index) => index + 1);
    }
    const start = Math.max(1, Math.min(currentPage - 2, totalPages - 4));
    return Array.from({ length: 5 }, (_, index) => start + index);
};

const orderSections = computed(() => {
    const pendingRaw = props.bookings.filter((item) => item.status === 'pending');
    const validatedRaw = props.bookings.filter((item) => item.status !== 'pending');

    return SECTION_CONFIGS.map((config) => {
        const rawBookings = config.key === 'pending' ? pendingRaw : validatedRaw;
        const state = sectionStates[config.key];
        const filtered = filterBookingsForSection(rawBookings, state);
        const groups = groupBookingsByCustomer(filtered);
        const totalGroups = groups.length;
        const isPaginated = config.key === 'validated';
        const totalPages = isPaginated ? Math.max(1, Math.ceil(totalGroups / ITEMS_PER_PAGE)) : 1;
        const safePage = isPaginated ? Math.min(state.currentPage, totalPages) : 1;
        const start = isPaginated ? (safePage - 1) * ITEMS_PER_PAGE : 0;
        const slicedGroups = isPaginated ? groups.slice(start, start + ITEMS_PER_PAGE) : groups;
        const paginatedGroups = slicedGroups.map((group) => ({
            ...group,
            visibleBookings: !isPaginated || state.showOlderBookings ? group.bookings : group.bookings.slice(0, 1),
        }));
        const pageBookings = paginatedGroups.flatMap((group) => group.visibleBookings);
        const hasActiveFilter = state.searchQuery.trim() !== '' || state.dateFilterValue !== '';
        const allPageSelected = pageBookings.length > 0 && pageBookings.every((item) => state.selectedIds.includes(item.id));

        return {
            ...config,
            state,
            rawCount: rawBookings.length,
            filteredCount: filtered.length,
            filteredGroupCount: totalGroups,
            totalPages,
            currentPage: safePage,
            paginatedGroups,
            pageBookings,
            pageStartItem: totalGroups === 0 ? 0 : start + 1,
            pageEndItem: Math.min(safePage * ITEMS_PER_PAGE, totalGroups),
            visiblePages: getVisiblePages(safePage, totalPages),
            hasActiveFilter,
            allPageSelected,
            countLabel: config.key === 'pending' ? `${rawBookings.length} pending` : `${filtered.length} pesanan`,
        };
    });
});

watch(
    () => [sectionStates.pending.searchQuery, sectionStates.pending.dateFilterType, sectionStates.pending.dateFilterValue],
    () => {
        sectionStates.pending.currentPage = 1;
    },
);

watch(
    () => [sectionStates.validated.searchQuery, sectionStates.validated.dateFilterType, sectionStates.validated.dateFilterValue],
    () => {
        sectionStates.validated.currentPage = 1;
    },
);

watch(
    () => props.bookings,
    (bookings) => {
        const pendingIds = new Set(bookings.filter((item) => item.status === 'pending').map((item) => item.id));
        const validatedIds = new Set(bookings.filter((item) => item.status !== 'pending').map((item) => item.id));
        sectionStates.pending.selectedIds = sectionStates.pending.selectedIds.filter((id) => pendingIds.has(id));
        sectionStates.validated.selectedIds = sectionStates.validated.selectedIds.filter((id) => validatedIds.has(id));
    },
);

const resetFilters = (key: SectionKey): void => {
    sectionStates[key].searchQuery = '';
    sectionStates[key].dateFilterValue = '';
};

const toggleSelectionMode = (key: SectionKey): void => {
    const state = sectionStates[key];
    state.selectionMode = !state.selectionMode;
    if (!state.selectionMode) {
        state.selectedIds = [];
    }
};

const toggleOlderBookings = (key: SectionKey): void => {
    const state = sectionStates[key];
    state.showOlderBookings = !state.showOlderBookings;

    if (!state.showOlderBookings && state.selectionMode) {
        const section = orderSections.value.find((item) => item.key === key);
        const visibleIds = new Set(section?.pageBookings.map((booking) => booking.id) ?? []);
        state.selectedIds = state.selectedIds.filter((id) => visibleIds.has(id));
    }
};

const bookingRowBorderClass = (bookingIndex: number, totalBookings: number): string =>
    bookingIndex === totalBookings - 1 ? 'border-b border-slate-300/75' : 'border-b border-slate-200';

const toggleSelectAllOnPage = (key: SectionKey, pageItems: BookingRow[], allSelected: boolean): void => {
    const state = sectionStates[key];
    const pageIds = pageItems.map((item) => item.id);
    if (allSelected) {
        state.selectedIds = state.selectedIds.filter((id) => !pageIds.includes(id));
    } else {
        state.selectedIds = Array.from(new Set([...state.selectedIds, ...pageIds]));
    }
};

const toggleRowSelection = (key: SectionKey, id: number): void => {
    const state = sectionStates[key];
    if (state.selectedIds.includes(id)) {
        state.selectedIds = state.selectedIds.filter((itemId) => itemId !== id);
    } else {
        state.selectedIds = [...state.selectedIds, id];
    }
};

const applyBulkStatus = (key: SectionKey, nextStatus: BookingStatus): void => {
    const state = sectionStates[key];
    if (isBulkUpdating.value || isBulkDeleting.value || state.selectedIds.length === 0) return;

    router.patch(
        route(bulkStatusRouteName.value),
        { ids: state.selectedIds, status: nextStatus },
        {
            preserveScroll: true,
            onStart: () => {
                isBulkUpdating.value = true;
            },
            onSuccess: () => {
                state.selectedIds = [];
                state.selectionMode = false;
            },
            onError: async () => {
                const Swal = await loadAuthSwal();
                void Swal.fire({
                    icon: 'error',
                    title: 'Gagal memperbarui status',
                    text: 'Terjadi kesalahan saat menyimpan perubahan status massal.',
                });
            },
            onFinish: () => {
                isBulkUpdating.value = false;
            },
        },
    );
};

const confirmDeleteBooking = async (item: BookingRow): Promise<void> => {
    if (deletingId.value !== null || updatingId.value !== null || isBulkDeleting.value) return;

    closeStatusMenu();
    const Swal = await loadAuthSwal();
    const result = await Swal.fire({
        title: `Hapus permanen ${item.booking_code}?`,
        text: `Pesanan atas nama ${item.customer_name} akan dihapus permanen dan tidak dapat dikembalikan.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus Permanen',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!result.isConfirmed) return;

    router.delete(route(destroyRouteName.value, { booking: item.id }), {
        preserveScroll: true,
        onStart: () => {
            deletingId.value = item.id;
        },
        onError: () => {
            void Swal.fire({
                icon: 'error',
                title: 'Gagal menghapus pesanan',
                text: 'Terjadi kesalahan saat menghapus data pesanan.',
            });
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
};

const bulkDeleteBookings = async (key: SectionKey): Promise<void> => {
    const state = sectionStates[key];
    if (isBulkDeleting.value || isBulkUpdating.value || state.selectedIds.length === 0) return;

    const count = state.selectedIds.length;
    const Swal = await loadAuthSwal();
    const result = await Swal.fire({
        icon: 'warning',
        title: `Hapus permanen ${count} pesanan?`,
        text: 'Seluruh pesanan yang dicentang akan dihapus permanen dan tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus Permanen',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!result.isConfirmed) return;

    router.delete(route(bulkDestroyRouteName.value), {
        data: { ids: state.selectedIds },
        preserveScroll: true,
        onStart: () => {
            isBulkDeleting.value = true;
        },
        onSuccess: () => {
            state.selectedIds = [];
            state.selectionMode = false;
        },
        onError: () => {
            void Swal.fire({
                icon: 'error',
                title: 'Gagal menghapus pesanan',
                text: 'Terjadi kesalahan saat menghapus pesanan terpilih.',
            });
        },
        onFinish: () => {
            isBulkDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Data Pesanan" />

    <AdminLayout title="Data Pesanan">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section
                v-for="section in orderSections"
                :key="section.key"
                :aria-labelledby="section.headingId"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 :id="section.headingId" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            {{ section.title }}
                        </h2>
                        <span
                            class="rounded-md border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="section.rawCount > 0 ? section.badgeClass : section.badgeEmptyClass"
                        >
                            {{ section.countLabel }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <p class="text-xs font-medium text-slate-400">
                            {{ section.subtitle }}
                        </p>

                        <Link
                            v-if="section.key === 'pending' && rolePrefix === 'superadmin'"
                            :href="route('superadmin.jadwal')"
                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-sky-200 bg-sky-50 px-2.5 text-[11px] font-bold text-[#155f99] transition hover:bg-sky-100"
                        >
                            <SlidersHorizontal class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>Kelola Jadwal ({{ bookingSchedule.range_label }})</span>
                        </Link>
                    </div>
                </div>

                <div
                    v-if="section.rawCount > 0"
                    class="flex flex-col gap-2.5 border-b border-slate-300/80 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="relative w-full sm:min-w-[240px] sm:flex-1 sm:max-w-md">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                aria-hidden="true"
                            />
                            <input
                                v-model="sectionStates[section.key].searchQuery"
                                type="search"
                                placeholder="Cari Order ID, nama orang tua, atau anak..."
                                :aria-label="`Cari pesanan pada ${section.title}`"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>

                        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                            <div class="relative flex-1 sm:flex-none">
                                <select
                                    v-model="sectionStates[section.key].dateFilterType"
                                    :aria-label="`Jenis filter tanggal pada ${section.title}`"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 sm:w-[152px]"
                                >
                                    <option value="visit">Jadwal Booking</option>
                                    <option value="ordered">Waktu Memesan</option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                    aria-hidden="true"
                                />
                            </div>

                            <input
                                v-model="sectionStates[section.key].dateFilterValue"
                                type="date"
                                :aria-label="`Filter tanggal pada ${section.title}`"
                                class="h-9 flex-1 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 sm:w-[158px] sm:flex-none"
                            />

                            <button
                                v-if="section.hasActiveFilter"
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                                @click="resetFilters(section.key)"
                            >
                                <X class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-if="section.key === 'validated'"
                            type="button"
                            :title="section.state.showOlderBookings ? 'Sembunyikan data lama' : 'Lihat data lama'"
                            :aria-pressed="section.state.showOlderBookings"
                            class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3.5 text-xs font-bold transition"
                            :class="
                                section.state.showOlderBookings
                                    ? 'border-sky-300 bg-sky-50 text-[#155f99] hover:bg-sky-100'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
                            "
                            @click="toggleOlderBookings(section.key)"
                        >
                            <Eye v-if="section.state.showOlderBookings" class="h-3.5 w-3.5" aria-hidden="true" />
                            <EyeOff v-else class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ section.state.showOlderBookings ? 'Sembunyikan Data Lama' : 'Lihat Data Lama' }}</span>
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3.5 text-xs font-bold transition"
                            :class="
                                section.state.selectionMode
                                    ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
                            "
                            @click="toggleSelectionMode(section.key)"
                        >
                            <Check class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ section.state.selectionMode ? 'Selesai' : 'Pilih' }}</span>
                        </button>
                    </div>
                </div>

                <div
                    v-if="section.state.selectionMode"
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-200 bg-sky-50/75 px-4 py-2 text-xs sm:px-5"
                >
                    <p class="font-semibold text-[#0f2342]">
                        <span class="font-extrabold text-[#155f99]">{{ section.state.selectedIds.length }}</span>
                        pesanan dipilih
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <template v-if="section.key === 'pending'">
                            <span class="mr-1 font-semibold text-slate-600">Ubah status serentak:</span>
                            <button
                                v-for="statusKey in STATUS_OPTIONS"
                                :key="statusKey"
                                type="button"
                                :disabled="section.state.selectedIds.length === 0 || isBulkUpdating || isBulkDeleting"
                                class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border px-2.5 text-[11px] font-extrabold transition disabled:cursor-not-allowed disabled:opacity-45"
                                :class="getStatusMeta(statusKey).badgeClass"
                                @click="applyBulkStatus(section.key, statusKey)"
                            >
                                <component :is="getStatusMeta(statusKey).icon" class="h-3.5 w-3.5 shrink-0" :stroke-width="2.5" aria-hidden="true" />
                                <span>{{ getStatusMeta(statusKey).label }}</span>
                            </button>
                            <span class="mx-1 h-4 w-px bg-sky-200" aria-hidden="true" />
                        </template>

                        <button
                            type="button"
                            :disabled="section.state.selectedIds.length === 0 || isBulkDeleting || isBulkUpdating"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-extrabold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="bulkDeleteBookings(section.key)"
                        >
                            <Trash2 class="h-3.5 w-3.5 shrink-0" :stroke-width="2.3" aria-hidden="true" />
                            <span>Hapus Permanen</span>
                        </button>
                    </div>
                </div>

                <div v-if="section.filteredCount > 0" class="w-full">
                    <div class="w-full overflow-x-auto">
                        <table class="w-max min-w-full border-collapse text-left text-xs sm:text-[13px]">
                            <thead class="border-b border-slate-300/80 bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                <tr>
                                    <th scope="col" class="w-12 whitespace-nowrap border-r border-slate-300/80 px-3 py-3 text-center sm:px-4">No</th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-3">Order ID</th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-3">Nama Orang Tua</th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-2.5">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span>Data Anak</span>
                                            <button
                                                type="button"
                                                :title="section.state.showChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                :aria-label="section.state.showChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                :aria-pressed="section.state.showChildDetails"
                                                class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                :class="
                                                    section.state.showChildDetails
                                                        ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                        : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                "
                                                @click="sectionStates[section.key].showChildDetails = !section.state.showChildDetails"
                                            >
                                                <Eye v-if="section.state.showChildDetails" class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                                <EyeOff v-else class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-3">Layanan</th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-2.5">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span>Jadwal Booking</span>
                                            <button
                                                type="button"
                                                :title="section.state.showOrderedAt ? 'Sembunyikan waktu memesan' : 'Lihat waktu memesan'"
                                                :aria-label="section.state.showOrderedAt ? 'Sembunyikan waktu memesan' : 'Lihat waktu memesan'"
                                                :aria-pressed="section.state.showOrderedAt"
                                                class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                :class="
                                                    section.state.showOrderedAt
                                                        ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                        : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                "
                                                @click="sectionStates[section.key].showOrderedAt = !section.state.showOrderedAt"
                                            >
                                                <Clock class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-3">Pembayaran</th>
                                    <th scope="col" class="whitespace-nowrap border-r border-slate-300/80 px-4 py-3">Tipe Bayar</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-center sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <span>Status</span>
                                            <input
                                                v-if="section.state.selectionMode"
                                                type="checkbox"
                                                :checked="section.allPageSelected"
                                                aria-label="Pilih semua pesanan di halaman ini"
                                                class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleSelectAllOnPage(section.key, section.pageBookings, section.allPageSelected)"
                                            />
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                <template v-for="(group, groupIndex) in section.paginatedGroups" :key="group.groupKey">
                                    <tr
                                        v-for="(item, bookingIndex) in group.visibleBookings"
                                        :key="item.id"
                                        class="transition hover:bg-sky-50/45"
                                    >
                                        <td
                                            v-if="bookingIndex === 0"
                                            :rowspan="group.visibleBookings.length"
                                            class="whitespace-nowrap border-r border-b border-slate-300/75 bg-white px-3 py-3.5 text-center align-middle font-bold text-slate-700 sm:px-4"
                                        >
                                            {{ (section.currentPage - 1) * ITEMS_PER_PAGE + groupIndex + 1 }}
                                        </td>

                                        <td
                                            class="whitespace-nowrap border-r px-4 py-3.5 align-middle"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            <span class="font-hero font-extrabold tracking-wide text-[#155f99]">
                                                {{ item.booking_code }}
                                            </span>
                                        </td>

                                        <td
                                            v-if="bookingIndex === 0"
                                            :rowspan="group.visibleBookings.length"
                                            class="whitespace-nowrap border-r border-b border-slate-300/75 bg-white px-4 py-3.5 align-middle"
                                        >
                                            <p class="font-bold text-[#0f2342]">
                                                {{ group.customer_name }}
                                            </p>
                                            <p class="mt-0.5 flex items-center gap-1.5 text-[11px] font-semibold text-slate-600">
                                                <Phone v-if="group.phone !== '-'" class="h-3 w-3 shrink-0 text-emerald-600" :stroke-width="2.2" aria-hidden="true" />
                                                <Mail v-else class="h-3 w-3 shrink-0 text-sky-600" :stroke-width="2.2" aria-hidden="true" />
                                                <span>{{ group.phone !== '-' ? group.phone : (group.email || '-') }}</span>
                                            </p>
                                        </td>

                                        <td
                                            v-if="bookingIndex === 0"
                                            :rowspan="group.visibleBookings.length"
                                            class="whitespace-nowrap border-r border-b border-slate-300/75 bg-white px-4 py-3.5 align-middle"
                                        >
                                            <ChildDataDetails
                                                :name="group.child_name"
                                                :birth-date="group.child_birth_date"
                                                :gender="group.child_gender"
                                                :show-details="section.state.showChildDetails"
                                            />
                                        </td>

                                        <td
                                            class="whitespace-nowrap border-r px-4 py-3.5 align-middle font-bold text-[#0f2342]"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            {{ formatTreatmentLabel(item.treatments) }}
                                        </td>

                                        <td
                                            class="whitespace-nowrap border-r px-4 py-3.5 align-middle"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            <p class="font-extrabold text-emerald-700">
                                                {{ formatVisitSchedule(item.visit_date, item.visit_time).date }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] font-bold text-emerald-700/90">
                                                {{ formatVisitSchedule(item.visit_date, item.visit_time).time }}
                                            </p>

                                            <div v-if="section.state.showOrderedAt" class="mt-2 border-t border-dashed border-sky-200 pt-1.5">
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                    Waktu Memesan
                                                </p>
                                                <p class="font-extrabold text-[#155f99]">
                                                    {{ formatOrderedAt(item.created_at).date }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] font-bold text-[#155f99]/90">
                                                    {{ formatOrderedAt(item.created_at).time }}
                                                </p>
                                            </div>
                                        </td>

                                        <td
                                            class="whitespace-nowrap border-r px-4 py-3.5 align-middle"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            <p class="font-bold text-[#0f2342]">
                                                {{ formatRupiah(item.paid_amount) }}
                                            </p>
                                            <p v-if="item.remaining_amount > 0" class="mt-0.5 text-[11px] font-medium text-rose-600">
                                                Sisa: {{ formatRupiah(item.remaining_amount) }}
                                            </p>
                                        </td>

                                        <td
                                            class="whitespace-nowrap border-r px-4 py-3.5 align-middle"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            <span
                                                class="inline-flex h-7 min-w-[5.25rem] items-center justify-center rounded-md border px-2.5 text-[11px] font-extrabold uppercase tracking-wide"
                                                :class="
                                                    item.payment_type === 'dp'
                                                        ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                        : 'border-emerald-400 bg-emerald-100 text-emerald-800'
                                                "
                                            >
                                                {{ item.payment_type === 'dp' ? 'DP' : 'Lunas' }}
                                            </span>
                                        </td>

                                        <td
                                            class="whitespace-nowrap px-4 py-3.5 text-center align-middle sm:px-5"
                                            :class="bookingRowBorderClass(bookingIndex, group.visibleBookings.length)"
                                        >
                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                <button
                                                    v-if="section.key === 'pending'"
                                                    type="button"
                                                    :aria-expanded="openMenu?.booking.id === item.id"
                                                    :aria-label="`Ubah status pesanan ${item.booking_code}`"
                                                    :disabled="updatingId === item.id || deletingId === item.id || isBulkUpdating || isBulkDeleting"
                                                    class="inline-flex h-7 min-w-[6rem] cursor-pointer items-center justify-center gap-1.5 rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide transition focus:outline-none focus:ring-2 focus:ring-sky-300 disabled:cursor-not-allowed disabled:opacity-50"
                                                    :class="getStatusMeta(item.status).badgeClass"
                                                    @click="toggleStatusMenu(item, $event)"
                                                >
                                                    <component
                                                        :is="getStatusMeta(item.status).icon"
                                                        class="h-3.5 w-3.5 shrink-0"
                                                        :stroke-width="2.5"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{ getStatusMeta(item.status).label }}</span>
                                                    <ChevronDown
                                                        class="h-3 w-3 shrink-0 opacity-75 transition-transform"
                                                        :class="{ 'rotate-180': openMenu?.booking.id === item.id }"
                                                        :stroke-width="2.5"
                                                        aria-hidden="true"
                                                    />
                                                </button>

                                                <span
                                                    v-else
                                                    class="inline-flex h-7 min-w-[5.5rem] items-center justify-center gap-1.5 rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide"
                                                    :class="getStatusMeta(item.status).staticClass"
                                                >
                                                    <component
                                                        :is="getStatusMeta(item.status).icon"
                                                        class="h-3.5 w-3.5 shrink-0"
                                                        :stroke-width="2.5"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{ getStatusMeta(item.status).label }}</span>
                                                </span>

                                                <button
                                                    type="button"
                                                    :title="`Hapus permanen ${item.booking_code}`"
                                                    :aria-label="`Hapus permanen pesanan ${item.booking_code}`"
                                                    :disabled="deletingId === item.id || updatingId === item.id || isBulkDeleting || isBulkUpdating"
                                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-rose-200 bg-rose-50 text-rose-600 transition hover:border-rose-300 hover:bg-rose-100 hover:text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-45"
                                                    @click="confirmDeleteBooking(item)"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" :stroke-width="2.2" aria-hidden="true" />
                                                </button>

                                                <input
                                                    v-if="section.state.selectionMode"
                                                    type="checkbox"
                                                    :checked="section.state.selectedIds.includes(item.id)"
                                                    :aria-label="`Pilih pesanan ${item.booking_code}`"
                                                    class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                    @change="toggleRowSelection(section.key, item.id)"
                                                />
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-3 border-t border-slate-300/80 bg-slate-50/70 px-4 py-3 text-xs text-slate-600 sm:px-5"
                        :class="section.key === 'validated' ? 'justify-between' : 'justify-center'"
                    >
                        <template v-if="section.key === 'validated'">
                            <p class="font-medium">
                                Menampilkan
                                <span class="font-bold text-[#0f2342]">{{ section.pageStartItem }}–{{ section.pageEndItem }}</span>
                                dari
                                <span class="font-bold text-[#0f2342]">{{ section.filteredGroupCount }}</span>
                                user ({{ section.filteredCount }} pesanan)
                            </p>

                            <nav :aria-label="`Navigasi halaman ${section.title}`" class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="section.currentPage <= 1"
                                    aria-label="Halaman sebelumnya"
                                    @click="sectionStates[section.key].currentPage = section.currentPage - 1"
                                >
                                    <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                                </button>

                                <button
                                    v-for="pageNum in section.visiblePages"
                                    :key="pageNum"
                                    type="button"
                                    class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-md border px-2 text-xs font-bold transition"
                                    :class="
                                        pageNum === section.currentPage
                                            ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                                    "
                                    :aria-current="pageNum === section.currentPage ? 'page' : undefined"
                                    @click="sectionStates[section.key].currentPage = pageNum"
                                >
                                    {{ pageNum }}
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="section.currentPage >= section.totalPages"
                                    aria-label="Halaman berikutnya"
                                    @click="sectionStates[section.key].currentPage = section.currentPage + 1"
                                >
                                    <ChevronRight class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </nav>
                        </template>

                        <p v-else class="text-center font-medium">
                            Total
                            <span class="font-bold text-[#0f2342]">{{ section.filteredCount }}</span>
                            pesanan menunggu validasi untuk dapat masuk ke Daftar Data Pesanan
                        </p>
                    </div>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-5 py-10 text-center">
                    <CheckCircle2 class="h-9 w-9 text-emerald-400" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        {{ section.hasActiveFilter ? 'Tidak ada pesanan yang cocok' : section.emptyTitle }}
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        {{ section.hasActiveFilter ? 'Coba ubah kata kunci atau tanggal filter.' : section.emptyDescription }}
                    </p>
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div v-if="openMenu" class="fixed inset-0 z-40" aria-hidden="true" @click="closeStatusMenu" />
            <div
                v-if="openMenu"
                role="menu"
                aria-label="Pilih status pesanan"
                class="fixed z-50 space-y-1 rounded-lg border border-slate-200 bg-white p-1.5 shadow-[0_12px_28px_-8px_rgba(15,35,66,0.22)]"
                :style="{
                    top: `${openMenu.top}px`,
                    left: `${openMenu.left}px`,
                    width: `${openMenu.width}px`,
                }"
            >
                <button
                    v-for="statusKey in STATUS_OPTIONS"
                    :key="statusKey"
                    type="button"
                    role="menuitem"
                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-xs font-extrabold transition"
                    :class="
                        openMenu.booking.status === statusKey
                            ? getStatusMeta(statusKey).activeOptionClass
                            : getStatusMeta(statusKey).optionClass
                    "
                    @click="selectBookingStatus(openMenu.booking, statusKey)"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <component
                            :is="getStatusMeta(statusKey).icon"
                            class="h-3.5 w-3.5 shrink-0"
                            :stroke-width="2.5"
                            aria-hidden="true"
                        />
                        <span>{{ getStatusMeta(statusKey).label }}</span>
                    </span>
                    <Check
                        v-if="openMenu.booking.status === statusKey"
                        class="h-3.5 w-3.5 shrink-0"
                        :stroke-width="2.5"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </Teleport>
    </AdminLayout>
</template>
