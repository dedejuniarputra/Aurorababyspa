<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import { formatIndonesianDate, toLocalIsoDate } from '@/lib/dateFormat';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarCheck,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    Clock,
    Pencil,
    Search,
    Trash2,
    UserCheck,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type AttendanceStatus = 'hadir' | 'izin' | 'sakit' | 'cuti' | 'libur' | 'alpha';

interface EmployeeOption {
    id: number;
    name: string;
    email: string;
    phone: string;
    is_active: boolean;
}

interface AttendanceRow {
    id: number;
    user_id: number;
    employee_name: string;
    employee_email: string;
    employee_phone: string;
    attendance_date: string | null;
    status: AttendanceStatus;
    check_in_time: string | null;
    check_in_photo_url?: string | null;
    check_out_time: string | null;
    check_out_photo_url?: string | null;
    notes: string | null;
    proof_url?: string | null;
}

const props = withDefaults(
    defineProps<{
        employees?: EmployeeOption[];
        attendances?: AttendanceRow[];
    }>(),
    {
        employees: () => [],
        attendances: () => [],
    },
);

const STATUS_META: Record<AttendanceStatus, { label: string; badgeClass: string }> = {
    hadir: { label: 'Hadir', badgeClass: 'border-emerald-300 bg-emerald-50 text-emerald-700' },
    izin: { label: 'Izin', badgeClass: 'border-sky-300 bg-sky-50 text-[#155f99]' },
    sakit: { label: 'Sakit', badgeClass: 'border-amber-300 bg-amber-50 text-amber-800' },
    cuti: { label: 'Cuti', badgeClass: 'border-teal-300 bg-teal-50 text-teal-700' },
    libur: { label: 'Libur', badgeClass: 'border-violet-300 bg-violet-50 text-violet-700' },
    alpha: { label: 'Alpha', badgeClass: 'border-rose-300 bg-rose-50 text-rose-700' },
};

const todayIso = toLocalIsoDate(new Date());
const searchQuery = ref('');
const statusFilter = ref<'all' | AttendanceStatus>('all');
const dateFilter = ref('');
const currentPage = ref(1);
const deletingId = ref<number | null>(null);
const PER_PAGE = 10;

const form = useForm<{
    user_id: string | number;
    attendance_date: string;
    status: AttendanceStatus;
    check_in_time: string;
    check_out_time: string;
    notes: string;
}>({
    user_id: props.employees[0]?.id ?? '',
    attendance_date: todayIso,
    status: 'hadir',
    check_in_time: '09:00',
    check_out_time: '17:00',
    notes: '',
});

const statusCounts = computed(() => {
    const counts: Record<AttendanceStatus, number> = { hadir: 0, izin: 0, sakit: 0, cuti: 0, libur: 0, alpha: 0 };
    for (const row of props.attendances) {
        if (row.status in counts) counts[row.status] += 1;
    }
    return counts;
});

const filteredAttendances = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.attendances.filter((row) => {
        if (statusFilter.value !== 'all' && row.status !== statusFilter.value) return false;
        if (dateFilter.value && row.attendance_date !== dateFilter.value) return false;
        if (q) {
            return (
                row.employee_name.toLowerCase().includes(q) ||
                row.employee_email.toLowerCase().includes(q) ||
                (row.notes ?? '').toLowerCase().includes(q)
            );
        }
        return true;
    });
});

watch([searchQuery, statusFilter, dateFilter], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredAttendances.value.length / PER_PAGE)));

watch(totalPages, (pages) => {
    if (currentPage.value > pages) currentPage.value = pages;
});

const paginatedAttendances = computed(() => {
    const start = (currentPage.value - 1) * PER_PAGE;
    return filteredAttendances.value.slice(start, start + PER_PAGE);
});

const submitAttendance = (): void => {
    form
        .transform((data) => ({
            ...data,
            user_id: data.user_id !== '' ? Number(data.user_id) : null,
        }))
        .post(route('superadmin.karyawan.absensi.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.notes = '';
            },
        });
};

const loadRowToForm = (row: AttendanceRow): void => {
    form.clearErrors();
    form.user_id = row.user_id;
    form.attendance_date = row.attendance_date ?? todayIso;
    form.status = row.status;
    form.check_in_time = row.check_in_time ?? '09:00';
    form.check_out_time = row.check_out_time ?? '17:00';
    form.notes = row.notes ?? '';
};

const confirmDeleteAttendance = async (row: AttendanceRow): Promise<void> => {
    if (deletingId.value !== null) return;

    const Swal = await loadAuthSwal();
    const confirm = await Swal.fire({
        icon: 'warning',
        title: `Hapus absensi ${row.employee_name}?`,
        text: `Catatan absensi tanggal ${formatIndonesianDate(row.attendance_date, '-')} akan dihapus permanen.`,
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus Permanen',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!confirm.isConfirmed) return;

    router.delete(route('superadmin.karyawan.absensi.destroy', { attendance: row.id }), {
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
    statusFilter.value = 'all';
    dateFilter.value = '';
};
</script>

<template>
    <Head title="Absensi Karyawan" />

    <AdminLayout
        title="Absensi Karyawan"
        :breadcrumbs="[
            { label: 'Home', href: route('superadmin.dashboard') },
            { label: 'Kelola Karyawan' },
            { label: 'Absensi Karyawan' },
        ]"
    >
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section
                aria-labelledby="attendance-form-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80">
                            <ClipboardCheck class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <div>
                            <h1 id="attendance-form-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                Catat Absensi Karyawan
                            </h1>
                            <p class="text-[11px] font-medium text-slate-500">
                                Input atau perbarui kehadiran harian karyawan berdasarkan tanggal
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                        <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-emerald-700">
                            Hadir: {{ statusCounts.hadir }}
                        </span>
                        <span class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[#155f99]">
                            Izin: {{ statusCounts.izin }}
                        </span>
                        <span class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-amber-800">
                            Sakit: {{ statusCounts.sakit }}
                        </span>
                        <span class="rounded-md border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-teal-700">
                            Cuti: {{ statusCounts.cuti }}
                        </span>
                        <span class="rounded-md border border-violet-200 bg-violet-50 px-2.5 py-0.5 text-violet-700">
                            Libur: {{ statusCounts.libur }}
                        </span>
                        <span class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-rose-700">
                            Alpha: {{ statusCounts.alpha }}
                        </span>
                    </div>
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

                <form class="p-4 sm:p-5" novalidate @submit.prevent="submitAttendance">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                        <div class="lg:col-span-3">
                            <label for="att_employee" class="block text-xs font-bold text-slate-700">
                                Nama Karyawan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="att_employee"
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

                        <div class="lg:col-span-2">
                            <label for="att_date" class="block text-xs font-bold text-slate-700">
                                Tanggal <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="att_date"
                                v-model="form.attendance_date"
                                type="date"
                                required
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="form.errors.attendance_date" />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="att_status" class="block text-xs font-bold text-slate-700">
                                Status <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="att_status"
                                    v-model="form.status"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                >
                                    <option value="hadir">Hadir</option>
                                    <option value="izin">Izin</option>
                                    <option value="sakit">Sakit</option>
                                    <option value="cuti">Cuti</option>
                                    <option value="libur">Libur</option>
                                    <option value="alpha">Alpha</option>
                                </select>
                                <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                            </div>
                            <InputError class="mt-1" :message="form.errors.status" />
                        </div>

                        <div class="grid grid-cols-2 gap-2 lg:col-span-2">
                            <div>
                                <label for="att_check_in" class="block text-xs font-bold text-slate-700">
                                    Jam Masuk
                                </label>
                                <input
                                    id="att_check_in"
                                    v-model="form.check_in_time"
                                    type="time"
                                    :disabled="form.status !== 'hadir'"
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-2 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 disabled:bg-slate-100 disabled:text-slate-400"
                                />
                            </div>

                            <div>
                                <label for="att_check_out" class="block text-xs font-bold text-slate-700">
                                    Jam Pulang
                                </label>
                                <input
                                    id="att_check_out"
                                    v-model="form.check_out_time"
                                    type="time"
                                    :disabled="form.status !== 'hadir'"
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-2 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 disabled:bg-slate-100 disabled:text-slate-400"
                                />
                            </div>
                        </div>

                        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                            <div class="flex-1">
                                <label for="att_notes" class="block text-xs font-bold text-slate-700">
                                    Catatan
                                </label>
                                <input
                                    id="att_notes"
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
                                <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section
                aria-labelledby="attendance-table-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2">
                        <h2 id="attendance-table-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Riwayat Absensi Karyawan
                        </h2>
                        <span class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-[#155f99]">
                            {{ filteredAttendances.length }} data
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-300/80 bg-slate-50/70 px-4 py-3 sm:px-5">
                    <div class="relative w-full sm:max-w-xs">
                        <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nama karyawan atau catatan..."
                            class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="dateFilter"
                            type="date"
                            aria-label="Filter tanggal absensi"
                            class="h-9 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                        />

                        <div class="relative">
                            <select
                                v-model="statusFilter"
                                aria-label="Filter status absensi"
                                class="h-9 appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            >
                                <option value="all">Semua Status</option>
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpha">Alpha</option>
                            </select>
                            <ChevronDown class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                        </div>

                        <button
                            v-if="searchQuery || dateFilter || statusFilter !== 'all'"
                            type="button"
                            class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                            @click="resetFilters"
                        >
                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <div v-if="filteredAttendances.length > 0" class="w-full overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-[13px]">
                        <thead class="bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                            <tr class="divide-x divide-slate-200">
                                <th scope="col" class="w-12 px-3 py-3 text-center">No</th>
                                <th scope="col" class="px-4 py-3">Nama Karyawan</th>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Jam Masuk</th>
                                <th scope="col" class="px-4 py-3">Jam Pulang</th>
                                <th scope="col" class="px-4 py-3 text-center">Status</th>
                                <th scope="col" class="px-4 py-3">Catatan</th>
                                <th scope="col" class="w-28 px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr
                                v-for="(row, idx) in paginatedAttendances"
                                :key="row.id"
                                class="divide-x divide-slate-200 hover:bg-sky-50/40"
                            >
                                <td class="px-3 py-3 text-center font-bold text-slate-600">
                                    {{ (currentPage - 1) * PER_PAGE + idx + 1 }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="font-bold text-[#0f2342]">{{ row.employee_name }}</p>
                                    <p class="text-[11px] font-medium text-slate-500">{{ row.employee_email }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-[#155f99]">
                                    {{ formatIndonesianDate(row.attendance_date, '-') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">
                                    <div v-if="row.check_in_time" class="inline-flex items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1">
                                            <Clock class="h-3.5 w-3.5 text-emerald-600" aria-hidden="true" />
                                            {{ row.check_in_time }} WIB
                                        </span>
                                        <a
                                            v-if="row.check_in_photo_url"
                                            :href="row.check_in_photo_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-[#155f99] hover:bg-sky-100"
                                        >
                                            Selfie
                                        </a>
                                    </div>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">
                                    <div v-if="row.check_out_time" class="inline-flex items-center gap-1.5">
                                        <span>{{ row.check_out_time }} WIB</span>
                                        <a
                                            v-if="row.check_out_photo_url"
                                            :href="row.check_out_photo_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-bold text-[#155f99] hover:bg-sky-100"
                                        >
                                            Selfie
                                        </a>
                                    </div>
                                    <span v-else class="text-slate-400">-</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex h-7 min-w-[4.75rem] items-center justify-center rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide"
                                        :class="STATUS_META[row.status]?.badgeClass"
                                    >
                                        {{ STATUS_META[row.status]?.label ?? row.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-600">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span>{{ row.notes || '-' }}</span>
                                        <a
                                            v-if="row.proof_url"
                                            :href="row.proof_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 hover:bg-amber-100"
                                        >
                                            Surat Dokter
                                        </a>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <button
                                            type="button"
                                            title="Ubah data absensi"
                                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-sky-200 bg-sky-50 text-[#155f99] transition hover:bg-sky-100"
                                            @click="loadRowToForm(row)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                        <button
                                            type="button"
                                            title="Hapus permanen absensi"
                                            :disabled="deletingId === row.id"
                                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100 disabled:opacity-45"
                                            @click="confirmDeleteAttendance(row)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                        </button>
                                    </div>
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
                                {{ (currentPage - 1) * PER_PAGE + 1 }}–{{ Math.min(currentPage * PER_PAGE, filteredAttendances.length) }}
                            </span>
                            dari
                            <span class="font-bold text-[#0f2342]">{{ filteredAttendances.length }}</span>
                            absensi
                        </p>

                        <nav aria-label="Navigasi halaman absensi" class="flex items-center gap-1">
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
                    <CalendarCheck class="h-9 w-9 text-sky-300" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        Belum ada catatan absensi
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        Gunakan form di atas untuk mencatat kehadiran karyawan.
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>

