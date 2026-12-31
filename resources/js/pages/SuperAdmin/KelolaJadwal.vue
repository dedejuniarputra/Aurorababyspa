<script setup lang="ts">
import ChildDataDetails from '@/components/ChildDataDetails.vue';
import InputError from '@/components/InputError.vue';
import Modal from '@/components/Modal.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatIndonesianDate, formatIndonesianWeekday, formatRupiah, toLocalIsoDate } from '@/lib/dateFormat';
import { getTreatmentCategoryOptions, type TreatmentItem } from '@/lib/treatmentFilter';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Baby,
    Calendar,
    CalendarCheck,
    CalendarPlus,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Eye,
    EyeOff,
    Heart,
    Image as ImageIcon,
    Mail,
    Phone,
    RotateCcw,
    Search,
    SlidersHorizontal,
    Sparkles,
    UserCheck,
    UserPlus,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface DateOverrideRule {
    closed: boolean;
    disabled_hours: number[];
}

interface BookingScheduleConfig {
    start_hour: number;
    end_hour: number;
    disabled_hours: number[];
    date_overrides?: Record<string, DateOverrideRule>;
    max_slots_per_time: number;
    time_slots: string[];
    range_label: string;
}

interface CustomerOption {
    id: number;
    name: string;
    email: string;
    phone: string;
    child_name: string;
}

interface UpcomingBookingRow {
    id: number;
    booking_code: string;
    visit_date: string | null;
    visit_time: string;
    customer_name: string;
    email?: string;
    child_name?: string | null;
    child_birth_date?: string | null;
    child_gender?: string | null;
    phone: string;
    treatment_label: string;
    status: 'pending' | 'verified';
    created_at?: string | null;
}

const props = withDefaults(
    defineProps<{
        bookingSchedule?: BookingScheduleConfig;
        bookedSlots?: Record<string, number>;
        customers?: CustomerOption[];
        treatments?: TreatmentItem[];
        upcomingBookings?: UpcomingBookingRow[];
    }>(),
    {
        bookingSchedule: () => ({
            start_hour: 9,
            end_hour: 20,
            disabled_hours: [],
            date_overrides: {},
            max_slots_per_time: 2,
            time_slots: ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            range_label: '09:00 - 20:00',
        }),
        bookedSlots: () => ({}),
        customers: () => [],
        treatments: () => [],
        upcomingBookings: () => [],
    },
);

const todayIso = toLocalIsoDate(new Date());

const cloneDateOverrides = (source?: Record<string, DateOverrideRule>): Record<string, DateOverrideRule> => {
    const result: Record<string, DateOverrideRule> = {};
    if (!source) return result;
    for (const [date, rule] of Object.entries(source)) {
        result[date] = {
            closed: Boolean(rule?.closed),
            disabled_hours: Array.isArray(rule?.disabled_hours) ? [...rule.disabled_hours] : [],
        };
    }
    return result;
};

const HOUR_OPTIONS = Array.from({ length: 17 }, (_, idx) => {
    const hour = idx + 6;
    return { value: hour, label: `${String(hour).padStart(2, '0')}:00` };
});

const selectedOverrideDate = ref(todayIso);
const scheduleEditScope = ref<'global' | 'date'>('global');

const scheduleForm = useForm({
    start_hour: props.bookingSchedule.start_hour,
    end_hour: props.bookingSchedule.end_hour,
    disabled_hours: [...props.bookingSchedule.disabled_hours],
    date_overrides: cloneDateOverrides(props.bookingSchedule.date_overrides),
    max_slots_per_time: props.bookingSchedule.max_slots_per_time,
});

watch(
    () => props.bookingSchedule,
    (next) => {
        scheduleForm.start_hour = next.start_hour;
        scheduleForm.end_hour = next.end_hour;
        scheduleForm.disabled_hours = [...next.disabled_hours];
        scheduleForm.date_overrides = cloneDateOverrides(next.date_overrides);
        scheduleForm.max_slots_per_time = next.max_slots_per_time;
    },
    { deep: true },
);

watch(
    () => [scheduleForm.start_hour, scheduleForm.end_hour],
    ([nextStart, nextEnd]) => {
        if (nextEnd < nextStart) {
            scheduleForm.end_hour = nextStart;
        }
        const upper = Math.max(nextStart, nextEnd);
        scheduleForm.disabled_hours = scheduleForm.disabled_hours.filter(
            (hour) => hour >= nextStart && hour <= upper,
        );
        for (const [date, rule] of Object.entries(scheduleForm.date_overrides)) {
            const filtered = rule.disabled_hours.filter((hour) => hour >= nextStart && hour <= upper);
            if (!rule.closed && filtered.length === 0) {
                delete scheduleForm.date_overrides[date];
            } else {
                rule.disabled_hours = filtered;
            }
        }
    },
);

const scheduleRangeHours = computed(() => {
    const start = Math.min(scheduleForm.start_hour, scheduleForm.end_hour);
    const end = Math.max(scheduleForm.start_hour, scheduleForm.end_hour);
    return Array.from({ length: end - start + 1 }, (_, idx) => {
        const hour = start + idx;
        return { hour, label: `${String(hour).padStart(2, '0')}:00` };
    });
});

const currentDateOverride = computed<DateOverrideRule>(() => {
    const entry = scheduleForm.date_overrides[selectedOverrideDate.value];
    return entry ?? { closed: false, disabled_hours: [] };
});

const toggleSelectedDateClosed = (): void => {
    const date = selectedOverrideDate.value;
    if (!date) return;
    const current = scheduleForm.date_overrides[date] ?? { closed: false, disabled_hours: [] };
    const nextClosed = !current.closed;

    if (!nextClosed && current.disabled_hours.length === 0) {
        delete scheduleForm.date_overrides[date];
    } else {
        scheduleForm.date_overrides[date] = {
            closed: nextClosed,
            disabled_hours: nextClosed ? [] : [...current.disabled_hours],
        };
    }
};

const toggleSelectedDateHour = (hour: number): void => {
    const date = selectedOverrideDate.value;
    if (!date || scheduleForm.disabled_hours.includes(hour)) return;

    const current = scheduleForm.date_overrides[date] ?? { closed: false, disabled_hours: [] };
    if (current.closed) return;

    const exists = current.disabled_hours.includes(hour);
    const nextHours = exists
        ? current.disabled_hours.filter((item) => item !== hour)
        : [...current.disabled_hours, hour].sort((a, b) => a - b);

    if (nextHours.length === 0) {
        delete scheduleForm.date_overrides[date];
    } else {
        scheduleForm.date_overrides[date] = {
            closed: false,
            disabled_hours: nextHours,
        };
    }
};

const removeDateOverride = (date: string): void => {
    delete scheduleForm.date_overrides[date];
};

const activeDateOverrides = computed(() =>
    Object.entries(scheduleForm.date_overrides)
        .filter(([, rule]) => rule.closed || rule.disabled_hours.length > 0)
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([date, rule]) => ({
            date,
            dateLabel: formatIndonesianDate(date, date),
            closed: rule.closed,
            hourLabels: [...rule.disabled_hours]
                .sort((a, b) => a - b)
                .map((hour) => `${String(hour).padStart(2, '0')}:00`),
        })),
);

const toggleDisabledHour = (hour: number): void => {
    if (scheduleForm.disabled_hours.includes(hour)) {
        scheduleForm.disabled_hours = scheduleForm.disabled_hours.filter((item) => item !== hour);
    } else {
        scheduleForm.disabled_hours = [...scheduleForm.disabled_hours, hour];
    }
};

const resetScheduleDefaults = (): void => {
    scheduleForm.start_hour = 9;
    scheduleForm.end_hour = 20;
    scheduleForm.disabled_hours = [];
    scheduleForm.max_slots_per_time = 2;
};

const isScheduleHourDisabledGlobally = (hour: number): boolean => scheduleForm.disabled_hours.includes(hour);

const isScheduleHourClosedOnDate = (hour: number): boolean => currentDateOverride.value.disabled_hours.includes(hour);

const handleScheduleHourClick = (hour: number): void => {
    if (scheduleEditScope.value === 'global') {
        toggleDisabledHour(hour);
    } else {
        toggleSelectedDateHour(hour);
    }
};

const scheduleHourButtonClass = (hour: number): string => {
    const disabledGlobally = isScheduleHourDisabledGlobally(hour);
    if (scheduleEditScope.value === 'global') {
        return disabledGlobally
            ? 'cursor-pointer border-slate-300 bg-slate-100 text-slate-400 line-through hover:bg-slate-200/70'
            : 'cursor-pointer border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100';
    }

    if (disabledGlobally) {
        return 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 line-through';
    }

    return isScheduleHourClosedOnDate(hour)
        ? 'cursor-pointer border-rose-300 bg-rose-50 text-rose-600 line-through hover:bg-rose-100'
        : 'cursor-pointer border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100';
};

const submitScheduleUpdate = (): void => {
    scheduleForm.patch(route('superadmin.jadwal.schedule'), {
        preserveScroll: true,
    });
};

const customerSearch = ref('');
const showCustomerModal = ref(false);
const showTreatmentModal = ref(false);
const treatmentSearch = ref('');
const treatmentCategoryFilter = ref('all');

const orderForm = useForm<{
    customer_mode: 'existing' | 'new';
    user_id: string | number;
    customer_name: string;
    phone: string;
    child_name: string;
    child_birth_date: string;
    child_gender: '' | 'Laki' | 'Perempuan';
    treatment_ids: number[];
    visit_date: string;
    visit_time: string;
    payment_type: 'lunas' | 'dp';
    payment_method: 'cash' | 'bri' | 'qris';
    status: 'verified' | 'pending';
    notes: string;
}>({
    customer_mode: props.customers.length > 0 ? 'existing' : 'new',
    user_id: '',
    customer_name: '',
    phone: '',
    child_name: '',
    child_birth_date: '',
    child_gender: '',
    treatment_ids: [],
    visit_date: todayIso,
    visit_time: '',
    payment_type: 'lunas',
    payment_method: 'cash',
    status: 'verified',
    notes: '',
});

const filteredCustomers = computed(() => {
    const q = customerSearch.value.trim().toLowerCase();
    if (!q) return props.customers;
    return props.customers.filter(
        (c) =>
            c.name.toLowerCase().includes(q) ||
            c.child_name.toLowerCase().includes(q) ||
            c.phone.toLowerCase().includes(q) ||
            c.email.toLowerCase().includes(q),
    );
});

const selectedCustomer = computed(() =>
    props.customers.find((customer) => customer.id === Number(orderForm.user_id)) ?? null,
);

const openCustomerModal = (): void => {
    customerSearch.value = '';
    showCustomerModal.value = true;
};

const closeCustomerModal = (): void => {
    showCustomerModal.value = false;
};

const selectCustomer = (customer: CustomerOption): void => {
    orderForm.clearErrors('user_id');
    orderForm.user_id = customer.id;
    showCustomerModal.value = false;
};

const clearSelectedCustomer = (): void => {
    orderForm.user_id = '';
};

const categoryFilterOptions = computed(() => getTreatmentCategoryOptions(props.treatments));

const filteredModalTreatments = computed(() => {
    const q = treatmentSearch.value.trim().toLowerCase();
    return props.treatments.filter((item) => {
        if (treatmentCategoryFilter.value !== 'all' && item.category !== treatmentCategoryFilter.value) {
            return false;
        }
        if (q) {
            const match =
                item.title.toLowerCase().includes(q) ||
                item.description.toLowerCase().includes(q) ||
                item.categoryLabel.toLowerCase().includes(q) ||
                item.ageLabel.toLowerCase().includes(q);
            if (!match) return false;
        }
        return true;
    });
});

const openTreatmentModal = (): void => {
    treatmentSearch.value = '';
    treatmentCategoryFilter.value = 'all';
    showTreatmentModal.value = true;
};

const closeTreatmentModal = (): void => {
    showTreatmentModal.value = false;
};

const toggleTreatmentSelection = (dbId: number | undefined): void => {
    if (typeof dbId !== 'number') return;
    orderForm.clearErrors('treatment_ids');
    if (orderForm.treatment_ids.includes(dbId)) {
        orderForm.treatment_ids = orderForm.treatment_ids.filter((id) => id !== dbId);
    } else {
        orderForm.treatment_ids = [...orderForm.treatment_ids, dbId];
    }
};

const selectedTreatments = computed(() =>
    props.treatments.filter((item) => typeof item.db_id === 'number' && orderForm.treatment_ids.includes(item.db_id)),
);

const subtotalAmount = computed(() =>
    selectedTreatments.value.reduce((sum, item) => sum + (item.price_amount ?? Number(item.price.replace(/\D/g, '') || 0)), 0),
);
const taxAmount = computed(() => Math.round(subtotalAmount.value * 0.05));
const totalAmount = computed(() => subtotalAmount.value + taxAmount.value);
const paidNowAmount = computed(() =>
    orderForm.payment_type === 'dp' ? Math.min(50_000, totalAmount.value) : totalAmount.value,
);

const isSelectedVisitDateClosed = computed(() =>
    Boolean(props.bookingSchedule.date_overrides?.[orderForm.visit_date]?.closed),
);

const dateSlotOptions = computed(() => {
    const now = new Date();
    const isToday = orderForm.visit_date === toLocalIsoDate(now);
    const currentHour = now.getHours();
    const maxSlots = Math.max(1, props.bookingSchedule.max_slots_per_time);
    const dateOverride = props.bookingSchedule.date_overrides?.[orderForm.visit_date];

    return props.bookingSchedule.time_slots.map((time) => {
        const slotHour = Number(time.slice(0, 2));
        const booked = props.bookedSlots[`${orderForm.visit_date}|${time}`] ?? 0;
        const remaining = Math.max(0, maxSlots - booked);

        if (dateOverride?.closed) {
            return {
                time,
                disabled: true,
                sublabel: 'Libur',
                cardClass: 'cursor-not-allowed border-rose-200 bg-rose-50/80 text-rose-500 opacity-80',
            };
        }

        if (dateOverride?.disabled_hours?.includes(slotHour) || (isToday && slotHour <= currentHour)) {
            return {
                time,
                disabled: true,
                sublabel: 'Tutup',
                cardClass: 'cursor-not-allowed border-rose-200 bg-rose-50/80 text-rose-500 opacity-80',
            };
        }

        if (remaining <= 0) {
            return {
                time,
                disabled: true,
                sublabel: 'Penuh',
                cardClass: 'cursor-not-allowed border-amber-200 bg-amber-50/80 text-amber-700 opacity-85',
            };
        }

        return {
            time,
            disabled: false,
            sublabel: `${remaining} Slot`,
            cardClass: 'cursor-pointer border-emerald-200 bg-emerald-50/75 text-emerald-700 hover:border-emerald-300 hover:bg-emerald-100/70',
        };
    });
});

watch(
    () => [orderForm.visit_date, props.bookingSchedule.time_slots, props.bookingSchedule.date_overrides, props.bookedSlots],
    () => {
        if (!orderForm.visit_time) return;
        const match = dateSlotOptions.value.find((slot) => slot.time === orderForm.visit_time);
        if (!match || match.disabled) {
            orderForm.visit_time = '';
        }
    },
    { deep: true },
);

const BOOKINGS_PER_PAGE = 5;
const scheduleBookingsPage = ref(1);
const showScheduleChildDetails = ref(true);
const showScheduleOrderedAt = ref(false);

const formatDateWithWeekday = (iso: string | null): string => {
    if (!iso) return '-';
    const weekday = formatIndonesianWeekday(iso);
    return `${weekday ? `${weekday}, ` : ''}${formatIndonesianDate(iso, '-')}`;
};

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

const selectedDateBookings = computed(() =>
    props.upcomingBookings.filter(
        (booking) => booking.visit_date === orderForm.visit_date && booking.status === 'verified',
    ),
);

const selectedDateTotalPages = computed(() =>
    Math.max(1, Math.ceil(selectedDateBookings.value.length / BOOKINGS_PER_PAGE)),
);

const paginatedSelectedDateBookings = computed(() => {
    const start = (scheduleBookingsPage.value - 1) * BOOKINGS_PER_PAGE;
    return selectedDateBookings.value.slice(start, start + BOOKINGS_PER_PAGE);
});

watch(
    () => orderForm.visit_date,
    () => {
        scheduleBookingsPage.value = 1;
    },
);

watch(selectedDateTotalPages, (total) => {
    if (scheduleBookingsPage.value > total) {
        scheduleBookingsPage.value = total;
    }
});

const submitDirectBooking = (): void => {
    orderForm
        .transform((data) => ({
            ...data,
            user_id: data.customer_mode === 'existing' && data.user_id !== '' ? Number(data.user_id) : null,
        }))
        .post(route('superadmin.jadwal.offline-booking'), {
            preserveScroll: true,
            onSuccess: () => {
                orderForm.reset('user_id', 'customer_name', 'phone', 'child_name', 'child_birth_date', 'child_gender', 'treatment_ids', 'visit_time', 'notes');
                customerSearch.value = '';
            },
        });
};
</script>

<template>
    <Head title="Kelola Jadwal" />

    <AdminLayout title="Kelola Jadwal">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <div class="grid items-stretch gap-4 sm:gap-5 xl:grid-cols-12">
                <section
                    aria-labelledby="direct-booking-heading"
                    class="flex flex-col overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)] xl:col-span-7"
                >
                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80">
                            <CalendarPlus class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <div>
                            <h1 id="direct-booking-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                Input Data Pesanan
                            </h1>
                            <p class="text-[11px] font-medium text-slate-500">
                                Buat jadwal pesanan pelanggan secara langsung melalui panel Super Admin
                            </p>
                        </div>
                    </div>

                    <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                        Slot Real-Time
                    </span>
                </div>

                <form class="space-y-4 p-4 sm:p-5" novalidate @submit.prevent="submitDirectBooking">
                    <div class="grid items-stretch gap-4 md:grid-cols-12">
                        <div class="flex flex-col md:col-span-6">
                            <span class="block text-xs font-bold text-slate-700">
                                1. Data Pelanggan <span class="text-rose-500">*</span>
                            </span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    class="inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-md border px-2 text-[11px] font-bold transition sm:px-2.5 sm:text-xs"
                                    :class="
                                        orderForm.customer_mode === 'existing'
                                            ? 'border-[#1b75bc] bg-sky-50 text-[#155f99]'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    "
                                    @click="orderForm.customer_mode = 'existing'"
                                >
                                    <UserCheck class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    <span>Akun Terdaftar</span>
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-md border px-2 text-[11px] font-bold transition sm:px-2.5 sm:text-xs"
                                    :class="
                                        orderForm.customer_mode === 'new'
                                            ? 'border-[#1b75bc] bg-sky-50 text-[#155f99]'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    "
                                    @click="orderForm.customer_mode = 'new'"
                                >
                                    <UserPlus class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    <span>Pelanggan Baru</span>
                                </button>
                            </div>

                            <div v-if="orderForm.customer_mode === 'existing'" class="mt-2.5 flex flex-1 flex-col">
                                <div
                                    v-if="selectedCustomer"
                                    class="flex flex-1 flex-col justify-between gap-2 rounded-md border border-sky-200 bg-sky-50/75 px-3 py-2.5"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <span class="truncate text-xs font-bold text-[#0f2342]">
                                            {{ selectedCustomer.name }}
                                        </span>

                                        <div class="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-sky-200 bg-white px-2 text-[11px] font-bold text-[#155f99] transition hover:bg-sky-50"
                                                @click="openCustomerModal"
                                            >
                                                <Search class="h-3 w-3" aria-hidden="true" />
                                                <span>Ganti</span>
                                            </button>
                                            <button
                                                type="button"
                                                aria-label="Hapus pilihan akun user"
                                                class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                                                @click="clearSelectedCustomer"
                                            >
                                                <X class="h-3.5 w-3.5" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <span
                                            v-if="selectedCustomer.child_name !== '-'"
                                            class="inline-flex max-w-full items-center gap-1 rounded border border-sky-200 bg-white px-2 py-0.5 text-[10px] font-bold text-[#155f99]"
                                        >
                                            <Baby class="h-3 w-3 shrink-0" aria-hidden="true" />
                                            <span class="truncate">{{ selectedCustomer.child_name }}</span>
                                        </span>
                                        <p class="truncate text-[11px] font-medium text-slate-600">
                                            {{ selectedCustomer.phone }} · {{ selectedCustomer.email }}
                                        </p>
                                    </div>
                                </div>

                                <button
                                    v-else
                                    type="button"
                                    class="flex min-h-[3.25rem] w-full flex-1 cursor-pointer items-center justify-between gap-2 rounded-md border border-dashed border-sky-300 bg-sky-50/40 px-3 text-left transition hover:border-[#1b75bc] hover:bg-sky-50/80"
                                    @click="openCustomerModal"
                                >
                                    <span class="inline-flex items-center gap-2 text-xs font-bold text-[#155f99]">
                                        <Search class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        <span>Pilih Akun User Terdaftar</span>
                                    </span>
                                    <span class="shrink-0 rounded bg-white px-2 py-0.5 text-[10px] font-bold text-slate-500 ring-1 ring-slate-200">
                                        {{ customers.length }} akun
                                    </span>
                                </button>

                                <InputError class="mt-1" :message="orderForm.errors.user_id" />
                            </div>

                                <div v-else class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
                                    <div>
                                        <label for="direct_customer_name" class="block text-[11px] font-bold text-slate-600">
                                            Nama Orang Tua <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            id="direct_customer_name"
                                            v-model="orderForm.customer_name"
                                            type="text"
                                            placeholder="Nama lengkap orang tua"
                                            class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        />
                                        <InputError class="mt-1" :message="orderForm.errors.customer_name" />
                                    </div>

                                    <div>
                                        <label for="direct_phone" class="block text-[11px] font-bold text-slate-600">
                                            Nomor WhatsApp / HP <span class="text-rose-500">*</span>
                                        </label>
                                        <input
                                            id="direct_phone"
                                            v-model="orderForm.phone"
                                            type="tel"
                                            placeholder="08xxxxxxxxxx"
                                            class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        />
                                        <InputError class="mt-1" :message="orderForm.errors.phone" />
                                    </div>

                                    <div>
                                        <label for="direct_child_name" class="block text-[11px] font-bold text-slate-600">
                                            Nama Anak
                                        </label>
                                        <input
                                            id="direct_child_name"
                                            v-model="orderForm.child_name"
                                            type="text"
                                            placeholder="Opsional"
                                            class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        />
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="direct_child_birth" class="block text-[11px] font-bold text-slate-600">
                                                Tgl Lahir Anak
                                            </label>
                                            <input
                                                id="direct_child_birth"
                                                v-model="orderForm.child_birth_date"
                                                type="date"
                                                :max="todayIso"
                                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-2 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                            />
                                        </div>

                                        <div>
                                            <label for="direct_child_gender" class="block text-[11px] font-bold text-slate-600">
                                                Jenis Kelamin
                                            </label>
                                            <div class="relative mt-1">
                                                <select
                                                    id="direct_child_gender"
                                                    v-model="orderForm.child_gender"
                                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-7 pl-2 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                                >
                                                    <option value="">-</option>
                                                    <option value="Laki">Laki-laki</option>
                                                    <option value="Perempuan">Perempuan</option>
                                                </select>
                                                <ChevronDown
                                                    class="pointer-events-none absolute top-1/2 right-2 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                                    aria-hidden="true"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col md:col-span-6">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-700">
                                        2. Layanan Dipilih <span class="text-rose-500">*</span>
                                    </span>
                                    <span class="text-[11px] font-semibold text-[#155f99]">
                                        {{ selectedTreatments.length }} layanan dipilih
                                    </span>
                                </div>

                                <div class="mt-1.5 flex flex-1 flex-col justify-between rounded-md border border-slate-200 bg-slate-50/60 p-3">
                                    <div v-if="selectedTreatments.length > 0" class="mb-2.5 flex flex-wrap gap-1.5">
                                        <span
                                            v-for="item in selectedTreatments"
                                            :key="item.id"
                                            class="inline-flex items-center gap-1.5 rounded-md border border-sky-200 bg-white px-2.5 py-1 text-[11px] font-bold text-[#0f2342] shadow-2xs"
                                        >
                                            <span>{{ item.title }}</span>
                                            <span class="font-semibold text-emerald-700">{{ item.price }}</span>
                                            <button
                                                type="button"
                                                :aria-label="`Hapus layanan ${item.title}`"
                                                class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                @click="toggleTreatmentSelection(item.db_id)"
                                            >
                                                <X class="h-3 w-3" aria-hidden="true" />
                                            </button>
                                        </span>
                                    </div>
                                    <p v-else class="mb-2.5 text-xs font-medium text-slate-400">
                                        Belum ada layanan dipilih. Klik tombol di bawah untuk memilih dari daftar.
                                    </p>

                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-md border border-sky-300 bg-sky-50 px-3 text-xs font-bold text-[#155f99] transition hover:bg-sky-100"
                                        @click="openTreatmentModal"
                                    >
                                        <Sparkles class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        <span>{{ selectedTreatments.length > 0 ? 'Ubah / Tambah Layanan' : 'Pilih Layanan' }}</span>
                                    </button>
                                </div>
                                <InputError class="mt-1" :message="orderForm.errors.treatment_ids" />
                            </div>
                    </div>

                    <div class="grid items-stretch gap-4 md:grid-cols-12">
                            <div class="flex flex-col gap-3 md:col-span-5">
                                <div>
                                    <label for="direct_visit_date" class="block text-xs font-bold text-slate-700">
                                        3. Tanggal Kunjungan <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="direct_visit_date"
                                        v-model="orderForm.visit_date"
                                        type="date"
                                        :min="todayIso"
                                        required
                                        class="mt-1.5 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    />
                                    <InputError class="mt-1" :message="orderForm.errors.visit_date" />
                                </div>

                                <div class="flex flex-1 flex-col">
                                    <label for="direct_notes" class="block text-xs font-bold text-slate-700">
                                        Catatan Tambahan
                                    </label>
                                    <textarea
                                        id="direct_notes"
                                        v-model="orderForm.notes"
                                        rows="2"
                                        placeholder="Opsional (mis. Datang langsung ke outlet)"
                                        class="mt-1.5 min-h-[4.75rem] w-full flex-1 resize-none rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-col md:col-span-7">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-700">
                                        4. Slot Jam <span class="text-rose-500">*</span>
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-400">
                                        {{ bookingSchedule.range_label }}
                                    </span>
                                </div>
                                <div
                                    v-if="isSelectedVisitDateClosed"
                                    class="mt-1.5 rounded-md border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600"
                                >
                                    Tanggal ini sedang ditandai <strong>Libur / Tutup Seharian</strong> di Pengaturan Jadwal.
                                </div>
                                <div class="mt-1.5 grid grid-cols-3 gap-1.5 sm:grid-cols-4">
                                    <button
                                        v-for="slot in dateSlotOptions"
                                        :key="slot.time"
                                        type="button"
                                        :disabled="slot.disabled"
                                        class="flex flex-col items-center justify-center rounded-md border px-1.5 py-1.5 text-center transition"
                                        :class="
                                            orderForm.visit_time === slot.time
                                                ? 'cursor-pointer border-[#1b75bc] bg-[#1b75bc] text-white'
                                                : slot.cardClass
                                        "
                                        @click="orderForm.visit_time = slot.time"
                                    >
                                        <span class="text-xs font-extrabold leading-tight">{{ slot.time }}</span>
                                        <span
                                            class="text-[10px] font-semibold leading-tight"
                                            :class="orderForm.visit_time === slot.time ? 'text-sky-100' : ''"
                                        >
                                            {{ slot.sublabel }}
                                        </span>
                                    </button>
                                </div>
                                <InputError class="mt-1" :message="orderForm.errors.visit_time" />
                            </div>
                    </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="direct_payment_type" class="block text-xs font-bold text-slate-700">
                                        Tipe Bayar
                                    </label>
                                    <div class="relative mt-1">
                                        <select
                                            id="direct_payment_type"
                                            v-model="orderForm.payment_type"
                                            class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        >
                                            <option value="lunas">Lunas</option>
                                            <option value="dp">DP (Rp 50.000)</option>
                                        </select>
                                        <ChevronDown
                                            class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                            aria-hidden="true"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label for="direct_payment_method" class="block text-xs font-bold text-slate-700">
                                        Metode Bayar
                                    </label>
                                    <div class="relative mt-1">
                                        <select
                                            id="direct_payment_method"
                                            v-model="orderForm.payment_method"
                                            class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        >
                                            <option value="cash">Tunai / Cash</option>
                                            <option value="bri">Transfer BRI</option>
                                            <option value="qris">QRIS</option>
                                        </select>
                                        <ChevronDown
                                            class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                            aria-hidden="true"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label for="direct_status" class="block text-xs font-bold text-slate-700">
                                        Status Pesanan
                                    </label>
                                    <div class="relative mt-1">
                                        <select
                                            id="direct_status"
                                            v-model="orderForm.status"
                                            class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        >
                                            <option value="verified">Langsung Setuju</option>
                                            <option value="pending">Pending</option>
                                        </select>
                                        <ChevronDown
                                            class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                            aria-hidden="true"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-sky-200/80 bg-sky-50/60 px-4 py-3">
                                <div class="text-xs">
                                    <span class="font-medium text-slate-600">Total (+PPN 5%):</span>
                                    <strong class="ml-1 text-[#0f2342]">{{ formatRupiah(totalAmount) }}</strong>
                                    <span class="mx-1.5 text-slate-300">|</span>
                                    <span class="font-medium text-slate-600">Dibayar:</span>
                                    <strong class="ml-1 text-emerald-700">{{ formatRupiah(paidNowAmount) }}</strong>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="orderForm.processing"
                                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-md bg-[#1b75bc] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                                >
                                    <CalendarPlus class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>{{ orderForm.processing ? 'Menyimpan...' : 'Simpan Data Pesanan' }}</span>
                                </button>
                            </div>
                </form>

                <div class="mt-auto flex items-center justify-center border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-center text-xs text-slate-600 sm:px-5">
                    <p class="font-medium">
                        Pesanan yang disimpan otomatis mengurangi kuota slot secara real-time dan langsung masuk ke
                        <span class="font-bold text-[#0f2342]">Data Pesanan</span>
                        sesuai status yang dipilih.
                    </p>
                </div>
            </section>

                <section
                    aria-labelledby="schedule-settings-heading"
                    class="flex flex-col rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)] xl:col-span-5"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80">
                                <SlidersHorizontal class="h-4 w-4" aria-hidden="true" />
                            </span>
                            <h2 id="schedule-settings-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                Pengaturan Jadwal
                            </h2>
                        </div>

                        <span class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-[#155f99]">
                            {{ bookingSchedule.range_label }} · {{ bookingSchedule.max_slots_per_time }} Slot/Jam
                        </span>
                    </div>

                    <form class="flex flex-1 flex-col space-y-4 p-4 sm:p-5" @submit.prevent="submitScheduleUpdate">
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label for="sched_start_hour" class="block text-xs font-bold text-slate-700">
                                    Jam Buka
                                </label>
                                <div class="relative mt-1">
                                    <select
                                        id="sched_start_hour"
                                        v-model.number="scheduleForm.start_hour"
                                        class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    >
                                        <option
                                            v-for="opt in HOUR_OPTIONS.filter((h) => h.value <= 21)"
                                            :key="`start-${opt.value}`"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                        aria-hidden="true"
                                    />
                                </div>
                                <InputError class="mt-1" :message="scheduleForm.errors.start_hour" />
                            </div>

                            <div>
                                <label for="sched_end_hour" class="block text-xs font-bold text-slate-700">
                                    Jam Tutup
                                </label>
                                <div class="relative mt-1">
                                    <select
                                        id="sched_end_hour"
                                        v-model.number="scheduleForm.end_hour"
                                        class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    >
                                        <option
                                            v-for="opt in HOUR_OPTIONS.filter((h) => h.value >= scheduleForm.start_hour)"
                                            :key="`end-${opt.value}`"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                        aria-hidden="true"
                                    />
                                </div>
                                <InputError class="mt-1" :message="scheduleForm.errors.end_hour" />
                            </div>

                            <div>
                                <label for="sched_max_slots" class="block text-xs font-bold text-slate-700">
                                    Slot / Jam
                                </label>
                                <input
                                    id="sched_max_slots"
                                    v-model.number="scheduleForm.max_slots_per_time"
                                    type="number"
                                    min="1"
                                    max="20"
                                    required
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                />
                                <InputError class="mt-1" :message="scheduleForm.errors.max_slots_per_time" />
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700">
                                    <Clock class="h-3.5 w-3.5 text-[#1b75bc]" aria-hidden="true" />
                                    <span>Atur Jam Tutup / Hari Libur</span>
                                </span>
                                <button
                                    type="button"
                                    class="inline-flex cursor-pointer items-center gap-1 text-[11px] font-bold text-[#1b75bc] hover:text-[#155f99]"
                                    @click="resetScheduleDefaults"
                                >
                                    <RotateCcw class="h-3 w-3" aria-hidden="true" />
                                    <span>Reset Default (09:00 - 20:00)</span>
                                </button>
                            </div>

                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    class="inline-flex h-8 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3 text-xs font-bold transition"
                                    :class="
                                        scheduleEditScope === 'global'
                                            ? 'border-[#1b75bc] bg-sky-50 text-[#155f99]'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    "
                                    @click="scheduleEditScope = 'global'"
                                >
                                    <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Semua Hari (Harian)</span>
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex h-8 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3 text-xs font-bold transition"
                                    :class="
                                        scheduleEditScope === 'date'
                                            ? 'border-[#1b75bc] bg-sky-50 text-[#155f99]'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    "
                                    @click="scheduleEditScope = 'date'"
                                >
                                    <Calendar class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Tanggal Tertentu</span>
                                    <span
                                        v-if="activeDateOverrides.length > 0"
                                        class="rounded-full bg-rose-100 px-1.5 py-0.2 text-[10px] font-extrabold text-rose-700"
                                    >
                                        {{ activeDateOverrides.length }}
                                    </span>
                                </button>
                            </div>

                            <div
                                v-if="scheduleEditScope === 'date'"
                                class="mt-2.5 flex flex-wrap items-end gap-2.5 rounded-md border border-slate-200 bg-slate-50/70 p-3"
                            >
                                <div class="min-w-[160px] flex-1">
                                    <label for="sched_override_date" class="block text-[11px] font-bold text-slate-600">
                                        Pilih Tanggal Libur / Tutup
                                    </label>
                                    <input
                                        id="sched_override_date"
                                        v-model="selectedOverrideDate"
                                        type="date"
                                        :min="todayIso"
                                        class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    />
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3.5 text-xs font-bold transition"
                                    :class="
                                        currentDateOverride.closed
                                            ? 'border-rose-300 bg-rose-600 text-white shadow-sm hover:bg-rose-700'
                                            : 'border-rose-200 bg-white text-rose-600 hover:border-rose-300 hover:bg-rose-50'
                                    "
                                    @click="toggleSelectedDateClosed"
                                >
                                    <span>{{ currentDateOverride.closed ? 'Libur Seharian Aktif (Klik untuk Buka)' : 'Tutup / Libur Seharian' }}</span>
                                </button>
                            </div>

                            <div
                                v-if="scheduleEditScope === 'date' && currentDateOverride.closed"
                                class="mt-2.5 rounded-md border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs font-semibold text-rose-700"
                            >
                                Seluruh slot jam pada tanggal {{ formatIndonesianDate(selectedOverrideDate, selectedOverrideDate) }} ditutup untuk pemesanan.
                            </div>

                            <div v-else class="mt-2.5">
                                <p class="text-[11px] font-medium text-slate-500">
                                    {{
                                        scheduleEditScope === 'global'
                                            ? 'Klik jam untuk menutup jam operasional setiap hari (misalnya jam istirahat).'
                                            : `Klik jam tertentu untuk ditutup khusus pada ${formatIndonesianDate(selectedOverrideDate, selectedOverrideDate)}.`
                                    }}
                                </p>

                                <div class="mt-1.5 grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-4">
                                    <button
                                        v-for="slot in scheduleRangeHours"
                                        :key="`schedule-hour-${slot.hour}`"
                                        type="button"
                                        :disabled="scheduleEditScope === 'date' && isScheduleHourDisabledGlobally(slot.hour)"
                                        class="rounded-md border px-2 py-1.5 text-center text-xs font-bold transition"
                                        :class="scheduleHourButtonClass(slot.hour)"
                                        @click="handleScheduleHourClick(slot.hour)"
                                    >
                                        {{ slot.label }}
                                    </button>
                                </div>
                            </div>

                            <div v-if="activeDateOverrides.length > 0" class="mt-3 rounded-md border border-rose-100 bg-rose-50/40 p-2.5">
                                <p class="text-[11px] font-bold text-slate-600">
                                    Tanggal Libur / Tutup Khusus ({{ activeDateOverrides.length }}):
                                </p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <div
                                        v-for="item in activeDateOverrides"
                                        :key="item.date"
                                        class="inline-flex items-center gap-1.5 rounded-md border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-700"
                                    >
                                        <button
                                            type="button"
                                            class="cursor-pointer hover:underline"
                                            @click="selectedOverrideDate = item.date; scheduleEditScope = 'date'"
                                        >
                                            <strong>{{ item.dateLabel }}</strong>
                                            · {{ item.closed ? 'Libur Seharian' : `Tutup ${item.hourLabels.join(', ')}` }}
                                        </button>
                                        <button
                                            type="button"
                                            :aria-label="`Hapus pengaturan tanggal ${item.dateLabel}`"
                                            class="cursor-pointer rounded p-0.5 text-rose-500 transition hover:bg-rose-100 hover:text-rose-800"
                                            @click="removeDateOverride(item.date)"
                                        >
                                            <X class="h-3 w-3" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <InputError class="mt-1" :message="scheduleForm.errors.disabled_hours" />
                        </div>

                        <div class="mt-auto flex justify-end border-t border-slate-100 pt-3">
                            <button
                                type="submit"
                                :disabled="scheduleForm.processing"
                                class="inline-flex h-9 w-full cursor-pointer items-center justify-center rounded-md bg-[#1b75bc] px-5 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                            >
                                {{ scheduleForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan Jadwal' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <section
                aria-labelledby="selected-date-bookings-heading"
                class="flex flex-col rounded-lg border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)] sm:p-5"
            >
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-rose-50 text-[#c94270] ring-1 ring-rose-200/70">
                                <CalendarCheck class="h-4 w-4" aria-hidden="true" />
                            </span>
                            <div>
                                <h2 id="selected-date-bookings-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                    Jadwal Tanggal Dipilih
                                </h2>
                                <p class="text-[11px] font-medium text-slate-500">
                                    {{ formatIndonesianDate(orderForm.visit_date, '-') }}
                                </p>
                            </div>
                        </div>
                        <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">
                            {{ selectedDateBookings.length }} pesanan
                        </span>
                    </div>

                    <template v-if="selectedDateBookings.length > 0">
                        <div class="mt-3 mb-3 w-full overflow-x-auto rounded-lg border border-slate-300/80">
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
                                                    :title="showScheduleChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                    :aria-label="showScheduleChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                    :aria-pressed="showScheduleChildDetails"
                                                    class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                    :class="
                                                        showScheduleChildDetails
                                                            ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                            : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                    "
                                                    @click="showScheduleChildDetails = !showScheduleChildDetails"
                                                >
                                                    <Eye v-if="showScheduleChildDetails" class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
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
                                                    :title="showScheduleOrderedAt ? 'Sembunyikan waktu memesan' : 'Lihat waktu memesan'"
                                                    :aria-label="showScheduleOrderedAt ? 'Sembunyikan waktu memesan' : 'Lihat waktu memesan'"
                                                    :aria-pressed="showScheduleOrderedAt"
                                                    class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                    :class="
                                                        showScheduleOrderedAt
                                                            ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                            : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                    "
                                                    @click="showScheduleOrderedAt = !showScheduleOrderedAt"
                                                >
                                                    <Clock class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                                </button>
                                            </div>
                                        </th>
                                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-center sm:px-5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    <tr
                                        v-for="(booking, index) in paginatedSelectedDateBookings"
                                        :key="booking.id"
                                        class="transition hover:bg-sky-50/45"
                                    >
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-3 py-3.5 text-center align-middle font-bold text-slate-700 sm:px-4">
                                            {{ (scheduleBookingsPage - 1) * BOOKINGS_PER_PAGE + index + 1 }}
                                        </td>
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-4 py-3.5 align-middle">
                                            <span class="font-hero font-extrabold tracking-wide text-[#155f99]">
                                                {{ booking.booking_code }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-4 py-3.5 align-middle">
                                            <p class="font-bold text-[#0f2342]">
                                                {{ booking.customer_name }}
                                            </p>
                                            <p class="mt-0.5 flex items-center gap-1.5 text-[11px] font-semibold text-slate-600">
                                                <Phone v-if="booking.phone !== '-'" class="h-3 w-3 shrink-0 text-emerald-600" :stroke-width="2.2" aria-hidden="true" />
                                                <Mail v-else class="h-3 w-3 shrink-0 text-sky-600" :stroke-width="2.2" aria-hidden="true" />
                                                <span>{{ booking.phone !== '-' ? booking.phone : (booking.email || '-') }}</span>
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-4 py-3.5 align-middle">
                                            <ChildDataDetails
                                                :name="booking.child_name"
                                                :birth-date="booking.child_birth_date"
                                                :gender="booking.child_gender"
                                                :show-details="showScheduleChildDetails"
                                            />
                                        </td>
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-4 py-3.5 align-middle font-bold text-[#0f2342]">
                                            {{ booking.treatment_label }}
                                        </td>
                                        <td class="whitespace-nowrap border-r border-slate-200/80 px-4 py-3.5 align-middle">
                                            <p class="font-extrabold text-emerald-700">
                                                {{ formatDateWithWeekday(booking.visit_date) }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] font-bold text-emerald-700/90">
                                                {{ booking.visit_time ? `${booking.visit_time} WIB` : '-' }}
                                            </p>

                                            <div v-if="showScheduleOrderedAt" class="mt-2 border-t border-dashed border-sky-200 pt-1.5">
                                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                    Waktu Memesan
                                                </p>
                                                <p class="font-extrabold text-[#155f99]">
                                                    {{ formatOrderedAt(booking.created_at).date }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] font-bold text-[#155f99]/90">
                                                    {{ formatOrderedAt(booking.created_at).time }}
                                                </p>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle sm:px-5">
                                            <span class="inline-flex h-7 min-w-[5.5rem] items-center justify-center gap-1.5 rounded-md border border-emerald-400 bg-emerald-100 px-2.5 text-[11px] font-extrabold tracking-wide text-emerald-800">
                                                <CheckCircle2 class="h-3.5 w-3.5 shrink-0" :stroke-width="2.5" aria-hidden="true" />
                                                <span>Setuju</span>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-600"
                        >
                            <p class="font-medium">
                                Menampilkan
                                <span class="font-bold text-[#0f2342]">
                                    {{ (scheduleBookingsPage - 1) * BOOKINGS_PER_PAGE + 1 }}–{{
                                        Math.min(scheduleBookingsPage * BOOKINGS_PER_PAGE, selectedDateBookings.length)
                                    }}
                                </span>
                                dari
                                <span class="font-bold text-[#0f2342]">{{ selectedDateBookings.length }}</span>
                                pesanan
                            </p>

                            <nav aria-label="Navigasi halaman jadwal tanggal dipilih" class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="scheduleBookingsPage <= 1"
                                    aria-label="Halaman sebelumnya"
                                    @click="scheduleBookingsPage = scheduleBookingsPage - 1"
                                >
                                    <ChevronLeft class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>

                                <button
                                    v-for="pageNum in selectedDateTotalPages"
                                    :key="`sched-page-${pageNum}`"
                                    type="button"
                                    class="inline-flex h-7 min-w-[1.75rem] cursor-pointer items-center justify-center rounded-md border px-2 text-[11px] font-bold transition"
                                    :class="
                                        pageNum === scheduleBookingsPage
                                            ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100'
                                    "
                                    @click="scheduleBookingsPage = pageNum"
                                >
                                    {{ pageNum }}
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="scheduleBookingsPage >= selectedDateTotalPages"
                                    aria-label="Halaman berikutnya"
                                    @click="scheduleBookingsPage = scheduleBookingsPage + 1"
                                >
                                    <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </nav>
                        </div>
                    </template>

                    <div v-else class="mt-3 flex flex-1 flex-col items-center justify-center rounded-md border border-dashed border-slate-200 bg-slate-50/70 px-3 py-6 text-center">
                        <Calendar class="h-7 w-7 text-slate-300" aria-hidden="true" />
                        <p class="mt-2 text-xs font-semibold text-slate-500">
                            Belum ada pesanan berstatus Setuju pada tanggal ini.
                        </p>
                    </div>
            </section>
        </div>

        <Modal :show="showCustomerModal" max-width="3xl" @close="closeCustomerModal">
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="font-hero text-base font-bold text-[#0f2342]">
                            Pilih Akun User Terdaftar
                        </h3>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            Cari berdasarkan nama orang tua, nama anak, nomor WhatsApp, atau email.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup daftar akun user"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="closeCustomerModal"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="relative mt-3.5">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                        aria-hidden="true"
                    />
                    <input
                        v-model="customerSearch"
                        type="search"
                        placeholder="Cari nama orang tua / anak / WhatsApp / email..."
                        class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                    />
                </div>

                <div v-if="filteredCustomers.length > 0" class="mt-3.5 max-h-[21rem] overflow-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="sticky top-0 z-10 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="w-10 px-3 py-2.5 text-center">No</th>
                                <th scope="col" class="px-3 py-2.5">Nama Orang Tua</th>
                                <th scope="col" class="px-3 py-2.5">Nama Anak</th>
                                <th scope="col" class="px-3 py-2.5">No. WhatsApp</th>
                                <th scope="col" class="w-24 px-3 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr
                                v-for="(customer, index) in filteredCustomers"
                                :key="customer.id"
                                class="cursor-pointer transition"
                                :class="
                                    Number(orderForm.user_id) === customer.id
                                        ? 'bg-sky-50/90'
                                        : 'hover:bg-slate-50/80'
                                "
                                @click="selectCustomer(customer)"
                            >
                                <td class="px-3 py-2.5 text-center font-semibold text-slate-500">
                                    {{ index + 1 }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-bold text-[#0f2342]">
                                        {{ customer.name }}
                                    </p>
                                    <p class="text-[11px] font-medium text-slate-400">
                                        {{ customer.email }}
                                    </p>
                                </td>
                                <td class="px-3 py-2.5 font-semibold text-[#155f99]">
                                    <span v-if="customer.child_name !== '-'" class="inline-flex items-center gap-1">
                                        <Baby class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        <span>{{ customer.child_name }}</span>
                                    </span>
                                    <span v-else class="font-medium text-slate-400">-</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 font-semibold text-slate-700">
                                    {{ customer.phone }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <button
                                        type="button"
                                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border px-2.5 text-[11px] font-bold transition"
                                        :class="
                                            Number(orderForm.user_id) === customer.id
                                                ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                                : 'border-sky-200 bg-sky-50 text-[#155f99] hover:border-[#1b75bc] hover:bg-[#1b75bc] hover:text-white'
                                        "
                                        @click.stop="selectCustomer(customer)"
                                    >
                                        <Check v-if="Number(orderForm.user_id) === customer.id" class="h-3 w-3" aria-hidden="true" />
                                        <span>{{ Number(orderForm.user_id) === customer.id ? 'Dipilih' : 'Pilih' }}</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="mt-4 rounded-md border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center text-xs font-medium text-slate-500">
                    Tidak ada akun user yang cocok dengan pencarian Anda.
                </div>

                <div class="mt-4 flex items-center justify-between gap-3 border-t border-slate-200 pt-3.5 text-xs">
                    <span class="font-medium text-slate-500">
                        Menampilkan {{ filteredCustomers.length }} dari {{ customers.length }} akun user
                    </span>
                    <button
                        type="button"
                        class="inline-flex h-8 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50"
                        @click="closeCustomerModal"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showTreatmentModal" max-width="3xl" @close="closeTreatmentModal">
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h3 class="font-hero text-base font-bold text-[#0f2342]">
                            Pilih Layanan Pesanan
                        </h3>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            Klik layanan untuk memilih atau membatalkan pilihan (bisa pilih lebih dari 1 layanan).
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup daftar pilihan layanan"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="closeTreatmentModal"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="mt-3.5 flex flex-wrap items-center gap-2">
                    <div class="relative min-w-[200px] flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                            aria-hidden="true"
                        />
                        <input
                            v-model="treatmentSearch"
                            type="search"
                            placeholder="Cari nama layanan, kategori, atau usia..."
                            class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="option in categoryFilterOptions"
                            :key="option.value"
                            type="button"
                            class="cursor-pointer rounded-md border px-2.5 py-1.5 text-[11px] font-bold transition"
                            :class="
                                treatmentCategoryFilter === option.value
                                    ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-sky-200'
                            "
                            @click="treatmentCategoryFilter = option.value"
                        >
                            {{ option.value === 'all' ? 'Semua' : option.label }}
                        </button>
                    </div>
                </div>

                <div v-if="filteredModalTreatments.length > 0" class="mt-3.5 grid max-h-[22rem] gap-2.5 overflow-y-auto pr-1 sm:grid-cols-2">
                    <button
                        v-for="item in filteredModalTreatments"
                        :key="item.id"
                        type="button"
                        class="flex cursor-pointer items-center gap-3 rounded-lg border p-2.5 text-left transition"
                        :class="
                            typeof item.db_id === 'number' && orderForm.treatment_ids.includes(item.db_id)
                                ? 'border-[#1b75bc] bg-sky-50/90 ring-1 ring-[#1b75bc]'
                                : 'border-slate-200 bg-white hover:border-sky-200 hover:bg-sky-50/30'
                        "
                        @click="toggleTreatmentSelection(item.db_id)"
                    >
                        <div class="flex h-12 w-16 shrink-0 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-50">
                            <img
                                v-if="item.image_url"
                                :src="item.image_url"
                                :alt="item.title"
                                class="h-full w-full object-cover"
                            />
                            <ImageIcon v-else class="h-5 w-5 text-sky-300" aria-hidden="true" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-bold text-[#0f2342]">
                                    {{ item.title }}
                                </p>
                                <span
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition"
                                    :class="
                                        typeof item.db_id === 'number' && orderForm.treatment_ids.includes(item.db_id)
                                            ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                            : 'border-slate-300 bg-white text-transparent'
                                    "
                                >
                                    <Check class="h-3 w-3" :stroke-width="3" aria-hidden="true" />
                                </span>
                            </div>

                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="inline-flex items-center gap-1 font-semibold text-[#155f99]">
                                    <component :is="item.category === 'mom' ? Heart : Baby" class="h-3 w-3" aria-hidden="true" />
                                    {{ item.categoryLabel }}
                                </span>
                                <span class="text-slate-300">·</span>
                                <span class="font-medium text-slate-500">{{ item.ageLabel }}</span>
                            </div>

                            <p class="mt-1 text-xs font-extrabold text-emerald-700">
                                {{ item.price }}
                                <span class="ml-1 font-semibold text-slate-500">· {{ item.duration }}</span>
                            </p>
                        </div>
                    </button>
                </div>

                <div v-else class="mt-4 rounded-md border border-dashed border-slate-200 bg-slate-50/70 px-4 py-8 text-center text-xs font-medium text-slate-500">
                    Tidak ada layanan yang cocok dengan pencarian Anda.
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3.5">
                    <div class="text-xs">
                        <span class="font-semibold text-slate-600">{{ selectedTreatments.length }} layanan dipilih</span>
                        <span v-if="subtotalAmount > 0" class="ml-2 font-extrabold text-emerald-700">
                            · Subtotal {{ formatRupiah(subtotalAmount) }}
                        </span>
                    </div>

                    <button
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-md bg-[#1b75bc] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99]"
                        @click="closeTreatmentModal"
                    >
                        Selesai Pilih Layanan
                    </button>
                </div>
            </div>
        </Modal>
    </AdminLayout>
</template>
