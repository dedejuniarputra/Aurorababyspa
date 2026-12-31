<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import { formatIndonesianDate, formatRupiah, toLocalIsoDate } from '@/lib/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Plus,
    Search,
    Trash2,
    UserCheck,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface EmployeeOption {
    id: number;
    name: string;
    email: string;
    phone: string;
    is_active: boolean;
}

interface VerifiedBookingOption {
    id: number;
    booking_code: string;
    customer_name: string;
    visit_date: string | null;
    service_name: string;
    service_amount: number;
}

interface CommissionRow {
    id: number;
    user_id: number;
    booking_id: number | null;
    booking_code: string | null;
    employee_name: string;
    employee_email: string;
    commission_date: string | null;
    service_name: string;
    service_amount: number;
    commission_rate: number;
    commission_amount: number;
    status: 'pending' | 'paid';
    paid_at: string | null;
    notes: string | null;
}

const props = withDefaults(
    defineProps<{
        employees?: EmployeeOption[];
        commissions?: CommissionRow[];
        verifiedBookings?: VerifiedBookingOption[];
    }>(),
    {
        employees: () => [],
        commissions: () => [],
        verifiedBookings: () => [],
    },
);

const todayIso = toLocalIsoDate(new Date());
const searchQuery = ref('');
const employeeFilter = ref<'all' | number>('all');
const statusFilter = ref<'all' | 'pending' | 'paid'>('all');
const currentPage = ref(1);
const togglingId = ref<number | null>(null);
const deletingId = ref<number | null>(null);
const PER_PAGE = 10;

const form = useForm<{
    user_id: string | number;
    booking_id: string | number;
    commission_date: string;
    service_name: string;
    service_amount: number;
    commission_rate: number;
    status: 'pending' | 'paid';
    notes: string;
}>({
    user_id: props.employees[0]?.id ?? '',
    booking_id: '',
    commission_date: todayIso,
    service_name: '',
    service_amount: 0,
    commission_rate: 10,
    status: 'pending',
    notes: '',
});

const formattedServiceAmount = computed(() =>
    form.service_amount > 0 ? new Intl.NumberFormat('id-ID').format(form.service_amount) : '',
);

const onServiceAmountInput = (event: Event): void => {
    const target = event.target as HTMLInputElement;
    const digits = target.value.replace(/\D/g, '');
    const numeric = digits ? Number(digits) : 0;
    form.service_amount = numeric;
    target.value = numeric > 0 ? new Intl.NumberFormat('id-ID').format(numeric) : '';
};

const estimatedCommission = computed(() =>
    Math.round((Math.max(0, form.service_amount) * Math.min(100, Math.max(0, form.commission_rate))) / 100),
);

const applyBookingPreset = (rawId: string | number): void => {
    const id = Number(rawId);
    const match = props.verifiedBookings.find((b) => b.id === id);
    if (!match) return;
    form.service_name = match.service_name;
    form.service_amount = match.service_amount;
    if (match.visit_date) {
        form.commission_date = match.visit_date;
    }
};

const totalAllCommission = computed(() =>
    props.commissions.reduce((sum, item) => sum + item.commission_amount, 0),
);
const totalPendingCommission = computed(() =>
    props.commissions.filter((item) => item.status === 'pending').reduce((sum, item) => sum + item.commission_amount, 0),
);
const totalPaidCommission = computed(() =>
    props.commissions.filter((item) => item.status === 'paid').reduce((sum, item) => sum + item.commission_amount, 0),
);

const filteredCommissions = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.commissions.filter((row) => {
        if (employeeFilter.value !== 'all' && row.user_id !== employeeFilter.value) return false;
        if (statusFilter.value !== 'all' && row.status !== statusFilter.value) return false;
        if (q) {
            return (
                row.employee_name.toLowerCase().includes(q) ||
                row.service_name.toLowerCase().includes(q) ||
                (row.booking_code ?? '').toLowerCase().includes(q)
            );
        }
        return true;
    });
});

watch([searchQuery, employeeFilter, statusFilter], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredCommissions.value.length / PER_PAGE)));

watch(totalPages, (pages) => {
    if (currentPage.value > pages) currentPage.value = pages;
});

const paginatedCommissions = computed(() => {
    const start = (currentPage.value - 1) * PER_PAGE;
    return filteredCommissions.value.slice(start, start + PER_PAGE);
});

const submitCommission = (): void => {
    form
        .transform((data) => ({
            ...data,
            user_id: data.user_id !== '' ? Number(data.user_id) : null,
            booking_id: data.booking_id !== '' ? Number(data.booking_id) : null,
            commission_amount: estimatedCommission.value,
        }))
        .post(route('superadmin.karyawan.komisi.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('booking_id', 'service_name', 'service_amount', 'notes');
            },
        });
};

const toggleStatus = (row: CommissionRow): void => {
    if (togglingId.value !== null || deletingId.value !== null) return;

    router.patch(
        route('superadmin.karyawan.komisi.status', { commission: row.id }),
        {},
        {
            preserveScroll: true,
            onStart: () => {
                togglingId.value = row.id;
            },
            onFinish: () => {
                togglingId.value = null;
            },
        },
    );
};

const confirmDeleteCommission = async (row: CommissionRow): Promise<void> => {
    if (deletingId.value !== null) return;

    const Swal = await loadAuthSwal();
    const confirm = await Swal.fire({
        icon: 'warning',
        title: `Hapus komisi ${row.employee_name}?`,
        text: `Komisi ${formatRupiah(row.commission_amount)} (${row.service_name}) akan dihapus permanen.`,
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus Permanen',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!confirm.isConfirmed) return;

    router.delete(route('superadmin.karyawan.komisi.destroy', { commission: row.id }), {
        preserveScroll: true,
        onStart: () => {
            deletingId.value = row.id;
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
};

const resetFilters = (): void => {
    searchQuery.value = '';
    employeeFilter.value = 'all';
    statusFilter.value = 'all';
};
</script>

<template>
    <Head title="Komisi Karyawan" />

    <AdminLayout
        title="Komisi Karyawan"
        :breadcrumbs="[
            { label: 'Home', href: route('superadmin.dashboard') },
            { label: 'Kelola Karyawan' },
            { label: 'Komisi Karyawan' },
        ]"
    >
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <div class="grid gap-3.5 sm:grid-cols-3">
                <div class="rounded-lg border border-sky-100 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Komisi Tercatat</p>
                    <p class="mt-1 font-hero text-lg font-extrabold text-[#0f2342]">
                        {{ formatRupiah(totalAllCommission) }}
                    </p>
                </div>

                <div class="rounded-lg border border-amber-200/80 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Belum Dibayar (Pending)</p>
                    <p class="mt-1 font-hero text-lg font-extrabold text-amber-700">
                        {{ formatRupiah(totalPendingCommission) }}
                    </p>
                </div>

                <div class="rounded-lg border border-emerald-200/80 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Sudah Dibayar</p>
                    <p class="mt-1 font-hero text-lg font-extrabold text-emerald-700">
                        {{ formatRupiah(totalPaidCommission) }}
                    </p>
                </div>
            </div>

            <section
                aria-labelledby="commission-form-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80">
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <div>
                            <h1 id="commission-form-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                Input Komisi Karyawan
                            </h1>
                            <p class="text-[11px] font-medium text-slate-500">
                                Hitung dan catat pembagian komisi layanan untuk karyawan
                            </p>
                        </div>
                    </div>

                    <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-extrabold text-emerald-700">
                        Estimasi Komisi: {{ formatRupiah(estimatedCommission) }}
                    </span>
                </div>

                <div v-if="employees.length === 0" class="flex flex-wrap items-center justify-between gap-3 bg-amber-50/70 px-4 py-4 text-xs sm:px-5">
                    <p class="font-semibold text-amber-800">
                        Belum ada akun dengan role <strong>Karyawan</strong>. Tambahkan akun karyawan terlebih dahulu di Kelola Akun.
                    </p>
                    <Link
                        :href="route('superadmin.akun')"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-amber-300 bg-white px-3 text-xs font-bold text-amber-800 transition hover:bg-amber-100"
                    >
                        <UserCheck class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Buka Kelola Akun</span>
                    </Link>
                </div>

                <form class="p-4 sm:p-5" novalidate @submit.prevent="submitCommission">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                        <div class="lg:col-span-3">
                            <label for="com_employee" class="block text-xs font-bold text-slate-700">
                                Karyawan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="com_employee"
                                    v-model="form.user_id"
                                    :disabled="employees.length === 0"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 disabled:bg-slate-100"
                                >
                                    <option value="">-- Pilih Karyawan --</option>
                                    <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                                        {{ emp.name }}{{ emp.is_active ? '' : ' (Nonaktif)' }}
                                    </option>
                                </select>
                                <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                            </div>
                            <InputError class="mt-1" :message="form.errors.user_id" />
                        </div>

                        <div class="lg:col-span-3">
                            <label for="com_booking" class="block text-xs font-bold text-slate-700">
                                Ambil dari Pesanan (Opsional)
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="com_booking"
                                    v-model="form.booking_id"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    @change="applyBookingPreset(form.booking_id)"
                                >
                                    <option value="">-- Input Layanan Manual --</option>
                                    <option v-for="b in verifiedBookings" :key="b.id" :value="b.id">
                                        {{ b.booking_code }} · {{ b.customer_name }} ({{ formatRupiah(b.service_amount) }})
                                    </option>
                                </select>
                                <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <label for="com_date" class="block text-xs font-bold text-slate-700">
                                Tanggal <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="com_date"
                                v-model="form.commission_date"
                                type="date"
                                required
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="form.errors.commission_date" />
                        </div>

                        <div class="lg:col-span-4">
                            <label for="com_service_name" class="block text-xs font-bold text-slate-700">
                                Nama Layanan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="com_service_name"
                                v-model="form.service_name"
                                type="text"
                                required
                                placeholder="Mis. Baby Swim & Spa"
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="form.errors.service_name" />
                        </div>

                        <div class="lg:col-span-3">
                            <label for="com_service_amount" class="block text-xs font-bold text-slate-700">
                                Nominal Layanan (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="com_service_amount"
                                :value="formattedServiceAmount"
                                type="text"
                                inputmode="numeric"
                                placeholder="100.000"
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                @input="onServiceAmountInput"
                            />
                            <InputError class="mt-1" :message="form.errors.service_amount" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="com_rate" class="block text-xs font-bold text-slate-700">
                                Persentase (%) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="com_rate"
                                v-model.number="form.commission_rate"
                                type="number"
                                min="0"
                                max="100"
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="com_status" class="block text-xs font-bold text-slate-700">
                                Status Pembayaran
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="com_status"
                                    v-model="form.status"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                >
                                    <option value="pending">Belum Dibayar</option>
                                    <option value="paid">Sudah Dibayar</option>
                                </select>
                                <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                            </div>
                        </div>

                        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                            <div class="flex-1">
                                <label for="com_notes" class="block text-xs font-bold text-slate-700">
                                    Catatan
                                </label>
                                <input
                                    id="com_notes"
                                    v-model="form.notes"
                                    type="text"
                                    placeholder="Opsional..."
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing || employees.length === 0"
                                class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-md bg-[#1b75bc] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Komisi' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section
                aria-labelledby="commission-table-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2">
                        <h2 id="commission-table-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Daftar Komisi Karyawan
                        </h2>
                        <span class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-[#155f99]">
                            {{ filteredCommissions.length }} data
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-300/80 bg-slate-50/70 px-4 py-3 sm:px-5">
                    <div class="relative w-full sm:max-w-xs">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari karyawan, layanan, atau Order ID..."
                            class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative">
                            <select
                                v-model="employeeFilter"
                                aria-label="Filter karyawan"
                                class="h-9 appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            >
                                <option value="all">Semua Karyawan</option>
                                <option v-for="emp in employees" :key="`flt-${emp.id}`" :value="emp.id">
                                    {{ emp.name }}
                                </option>
                            </select>
                            <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        </div>

                        <div class="relative">
                            <select
                                v-model="statusFilter"
                                aria-label="Filter status komisi"
                                class="h-9 appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            >
                                <option value="all">Semua Status</option>
                                <option value="pending">Belum Dibayar</option>
                                <option value="paid">Sudah Dibayar</option>
                            </select>
                            <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        </div>

                        <button
                            v-if="searchQuery || employeeFilter !== 'all' || statusFilter !== 'all'"
                            type="button"
                            class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                            @click="resetFilters"
                        >
                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <div v-if="filteredCommissions.length > 0" class="w-full overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-[13px]">
                        <thead class="bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                            <tr class="divide-x divide-slate-200">
                                <th scope="col" class="w-12 px-3 py-3 text-center">No</th>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Nama Karyawan</th>
                                <th scope="col" class="px-4 py-3">Layanan / Order</th>
                                <th scope="col" class="px-4 py-3">Nominal Layanan</th>
                                <th scope="col" class="px-4 py-3">Komisi</th>
                                <th scope="col" class="px-4 py-3 text-center">Status</th>
                                <th scope="col" class="w-20 px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr
                                v-for="(row, idx) in paginatedCommissions"
                                :key="row.id"
                                class="divide-x divide-slate-200 hover:bg-sky-50/40"
                            >
                                <td class="px-3 py-3 text-center font-bold text-slate-600">
                                    {{ (currentPage - 1) * PER_PAGE + idx + 1 }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-[#155f99]">
                                    {{ formatIndonesianDate(row.commission_date, '-') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-bold text-[#0f2342]">{{ row.employee_name }}</p>
                                    <p class="text-[11px] font-medium text-slate-500">{{ row.employee_email }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#0f2342]">{{ row.service_name }}</p>
                                    <p v-if="row.booking_code" class="text-[11px] font-bold text-[#155f99]">
                                        {{ row.booking_code }}
                                    </p>
                                    <p v-if="row.notes" class="text-[11px] font-medium text-slate-500">
                                        {{ row.notes }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">
                                    {{ formatRupiah(row.service_amount) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-extrabold text-emerald-700">
                                        {{ formatRupiah(row.commission_amount) }}
                                    </p>
                                    <p class="text-[11px] font-semibold text-slate-500">
                                        {{ row.commission_rate }}%
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        :disabled="togglingId === row.id"
                                        title="Klik untuk ubah status pembayaran komisi"
                                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border px-2.5 text-[11px] font-extrabold transition disabled:opacity-45"
                                        :class="
                                            row.status === 'paid'
                                                ? 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                                : 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100'
                                        "
                                        @click="toggleStatus(row)"
                                    >
                                        <CheckCircle2 v-if="row.status === 'paid'" class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        <Clock v-else class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                        <span>{{ row.status === 'paid' ? 'Dibayar' : 'Pending' }}</span>
                                    </button>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        title="Hapus permanen komisi"
                                        :disabled="deletingId === row.id"
                                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 disabled:opacity-45"
                                        @click="confirmDeleteCommission(row)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div
                        v-if="totalPages > 1"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs text-slate-600 sm:px-5"
                    >
                        <p class="font-medium">
                            Menampilkan
                            <span class="font-bold text-[#0f2342]">
                                {{ (currentPage - 1) * PER_PAGE + 1 }}–{{ Math.min(currentPage * PER_PAGE, filteredCommissions.length) }}
                            </span>
                            dari
                            <span class="font-bold text-[#0f2342]">{{ filteredCommissions.length }}</span>
                            komisi
                        </p>

                        <nav aria-label="Navigasi halaman komisi" class="flex items-center gap-1">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-45"
                                :disabled="currentPage <= 1"
                                @click="currentPage--"
                            >
                                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                            </button>
                            <button
                                v-for="p in totalPages"
                                :key="p"
                                type="button"
                                class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-md border px-2 text-xs font-bold"
                                :class="p === currentPage ? 'border-[#1b75bc] bg-[#1b75bc] text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100'"
                                @click="currentPage = p"
                            >
                                {{ p }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:opacity-45"
                                :disabled="currentPage >= totalPages"
                                @click="currentPage++"
                            >
                                <ChevronRight class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </nav>
                    </div>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-5 py-10 text-center">
                    <Banknote class="h-9 w-9 text-sky-300" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        Belum ada data komisi karyawan
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        Tambahkan pembagian komisi layanan melalui form di atas.
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>

