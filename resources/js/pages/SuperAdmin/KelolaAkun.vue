<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import TextInput from '@/components/TextInput.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import { validateEmail, validatePassword } from '@/lib/authValidation';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight, Mail, Search, Trash2, User as UserIcon, UserPlus, Users, X, XCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface ManagedAccount {
    id: number;
    name: string;
    email: string;
    role: 'karyawan' | 'user';
    is_active: boolean;
}

const props = withDefaults(
    defineProps<{
        accounts?: ManagedAccount[];
    }>(),
    {
        accounts: () => [],
    },
);

const form = useForm({
    name: '',
    email: '',
    role: 'karyawan' as 'karyawan' | 'user',
    password: '',
    is_active: true,
});

const processingId = ref<number | null>(null);
const searchQuery = ref('');
const roleFilter = ref<'all' | 'karyawan' | 'user'>('all');
const selectionMode = ref(false);
const selectedIds = ref<number[]>([]);
const isBulkDeleting = ref(false);

const filteredAccounts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.accounts.filter((account) => {
        if (roleFilter.value !== 'all' && account.role !== roleFilter.value) {
            return false;
        }
        if (q) {
            return account.name.toLowerCase().includes(q) || account.email.toLowerCase().includes(q);
        }
        return true;
    });
});

const ACCOUNTS_PER_PAGE = 30;
const currentPage = ref(1);

watch([searchQuery, roleFilter], () => {
    currentPage.value = 1;
});

const totalFiltered = computed(() => filteredAccounts.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalFiltered.value / ACCOUNTS_PER_PAGE)));

watch(totalPages, (pages) => {
    if (currentPage.value > pages) {
        currentPage.value = pages;
    }
});

const paginatedAccounts = computed(() => {
    const start = (currentPage.value - 1) * ACCOUNTS_PER_PAGE;
    return filteredAccounts.value.slice(start, start + ACCOUNTS_PER_PAGE);
});

const pageStartItem = computed(() => (totalFiltered.value === 0 ? 0 : (currentPage.value - 1) * ACCOUNTS_PER_PAGE + 1));
const pageEndItem = computed(() => Math.min(currentPage.value * ACCOUNTS_PER_PAGE, totalFiltered.value));

const visiblePages = computed(() => {
    const total = totalPages.value;
    if (total <= 5) {
        return Array.from({ length: total }, (_, index) => index + 1);
    }
    const start = Math.max(1, Math.min(currentPage.value - 2, total - 4));
    return Array.from({ length: 5 }, (_, index) => start + index);
});

const hasActiveFilter = computed(() => searchQuery.value.trim() !== '' || roleFilter.value !== 'all');

const resetFilters = (): void => {
    searchQuery.value = '';
    roleFilter.value = 'all';
};

const toggleSelectionMode = (): void => {
    selectionMode.value = !selectionMode.value;
    if (!selectionMode.value) {
        selectedIds.value = [];
    }
};

const allPageSelected = computed(() => {
    if (!paginatedAccounts.value.length) return false;
    return paginatedAccounts.value.every((account) => selectedIds.value.includes(account.id));
});

const toggleSelectAllOnPage = (): void => {
    const visibleIds = paginatedAccounts.value.map((account) => account.id);
    if (allPageSelected.value) {
        selectedIds.value = selectedIds.value.filter((id) => !visibleIds.includes(id));
    } else {
        selectedIds.value = Array.from(new Set([...selectedIds.value, ...visibleIds]));
    }
};

const toggleRowSelection = (id: number): void => {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((itemId) => itemId !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
};

const bulkDeleteAccounts = async (): Promise<void> => {
    if (isBulkDeleting.value || selectedIds.value.length === 0) return;

    const count = selectedIds.value.length;
    const Swal = await loadAuthSwal();
    const confirm = await Swal.fire({
        icon: 'warning',
        title: `Hapus permanen ${count} akun?`,
        text: 'Seluruh akun yang dicentang akan dihapus permanen dan tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!confirm.isConfirmed) return;

    router.delete(route('superadmin.akun.bulk-destroy'), {
        data: { ids: selectedIds.value },
        preserveScroll: true,
        onStart: () => {
            isBulkDeleting.value = true;
        },
        onSuccess: () => {
            selectedIds.value = [];
            selectionMode.value = false;
        },
        onError: () => {
            void Swal.fire({
                icon: 'error',
                title: 'Gagal menghapus akun',
                text: 'Terjadi kesalahan saat menghapus akun terpilih.',
            });
        },
        onFinish: () => {
            isBulkDeleting.value = false;
        },
    });
};

const submitAccount = (): void => {
    form.clearErrors();

    const cleanName = form.name.trim();
    const cleanEmail = form.email.trim().toLowerCase();

    if (!cleanName) {
        form.setError('name', 'Nama lengkap wajib diisi.');
    }

    const emailError = validateEmail(cleanEmail);
    if (emailError) {
        form.setError('email', emailError);
    }

    const passwordError = validatePassword(form.password, true);
    if (passwordError) {
        form.setError('password', passwordError);
    }

    if (form.hasErrors) return;

    form.name = cleanName;
    form.email = cleanEmail;

    form.post(route('superadmin.akun.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'email', 'password');
            form.role = 'karyawan';
            form.is_active = true;
        },
    });
};

const deleteAccount = async (account: ManagedAccount): Promise<void> => {
    if (processingId.value !== null) return;

    const roleLabel = account.role === 'karyawan' ? 'karyawan' : 'user';
    const Swal = await loadAuthSwal();
    const confirm = await Swal.fire({
        icon: 'warning',
        title: 'Hapus akun permanen?',
        text: `Akun ${roleLabel} ${account.name} (${account.email}) akan dihapus permanen dan tidak dapat dikembalikan.`,
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!confirm.isConfirmed) return;

    router.delete(route('superadmin.akun.destroy', { account: account.id }), {
        preserveScroll: true,
        onStart: () => {
            processingId.value = account.id;
        },
        onError: () => {
            void Swal.fire({
                icon: 'error',
                title: 'Gagal menghapus akun',
                text: 'Terjadi kesalahan saat menghapus akun.',
            });
        },
        onFinish: () => {
            processingId.value = null;
        },
    });
};
</script>

<template>
    <Head title="Kelola Akun" />

    <AdminLayout title="Kelola Akun">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section
                aria-labelledby="create-account-heading"
                class="rounded-lg border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)] sm:p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2">
                        <UserPlus class="h-4 w-4 text-[#1b75bc]" aria-hidden="true" />
                        <h1 id="create-account-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Buat Akun User &amp; Karyawan
                        </h1>
                    </div>
                    <p class="text-xs font-medium text-slate-400">
                        Akun yang dibuat langsung terverifikasi dan siap masuk
                    </p>
                </div>

                <form class="mt-4 space-y-4" novalidate @submit.prevent="submitAccount">
                    <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="account_name" class="block text-xs font-bold text-slate-700">
                                Nama Lengkap <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <div class="relative mt-1">
                                <UserIcon
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-sky-500"
                                    aria-hidden="true"
                                />
                                <TextInput
                                    id="account_name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="Nama lengkap"
                                    class="block w-full pl-10"
                                />
                            </div>
                            <InputError class="mt-1" :message="form.errors.name" />
                        </div>

                        <div>
                            <label for="account_email" class="block text-xs font-bold text-slate-700">
                                Email <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <div class="relative mt-1">
                                <Mail
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-sky-500"
                                    aria-hidden="true"
                                />
                                <TextInput
                                    id="account_email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    placeholder="nama@email.com"
                                    class="block w-full pl-10"
                                />
                            </div>
                            <InputError class="mt-1" :message="form.errors.email" />
                        </div>

                        <div>
                            <label for="account_role" class="block text-xs font-bold text-slate-700">
                                Role Akun <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <div class="relative mt-1">
                                <select
                                    id="account_role"
                                    v-model="form.role"
                                    class="h-[42px] w-full appearance-none rounded-lg border border-sky-200/80 bg-white pr-8 pl-3 text-sm font-semibold text-slate-800 shadow-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200"
                                >
                                    <option value="karyawan">Karyawan</option>
                                    <option value="user">User</option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-2.5 h-4 w-4 -translate-y-1/2 text-slate-500"
                                    aria-hidden="true"
                                />
                            </div>
                            <InputError class="mt-1" :message="form.errors.role" />
                        </div>

                        <div>
                            <label for="account_password" class="block text-xs font-bold text-slate-700">
                                Kata Sandi <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <PasswordInput
                                id="account_password"
                                v-model="form.password"
                                required
                                autocomplete="new-password"
                                placeholder="Min. 8 karakter"
                            />
                            <InputError class="mt-1" :message="form.errors.password" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-700">
                                <input
                                    v-model="form.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                />
                                <span>Status langsung aktif</span>
                            </label>
                            <span class="text-[11px] font-medium text-slate-400">
                                Kata sandi minimal 8 karakter dengan angka &amp; karakter spesial (.,#$!).
                            </span>
                        </div>

                        <PrimaryButton type="submit" :disabled="form.processing" class="h-9 px-4 text-xs">
                            {{ form.processing ? 'Menyimpan...' : 'Buat Akun' }}
                        </PrimaryButton>
                    </div>
                </form>
            </section>

            <section
                aria-labelledby="employee-table-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2">
                        <h2 id="employee-table-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Data Akun Terdata
                        </h2>
                        <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            {{ filteredAccounts.length }} akun
                        </span>
                    </div>
                </div>

                <div class="flex flex-col gap-2.5 border-b border-slate-300/80 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="flex flex-1 flex-wrap items-center gap-2">
                        <div class="relative w-full sm:min-w-[240px] sm:flex-1 sm:max-w-md">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                aria-hidden="true"
                            />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Cari nama atau email akun..."
                                aria-label="Cari nama atau email akun"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>

                        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                            <div class="relative flex-1 sm:flex-none">
                                <select
                                    v-model="roleFilter"
                                    aria-label="Filter role akun"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 sm:w-[152px]"
                                >
                                    <option value="all">Semua Role</option>
                                    <option value="karyawan">Karyawan</option>
                                    <option value="user">User</option>
                                </select>
                                <ChevronDown
                                    class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                    aria-hidden="true"
                                />
                            </div>

                            <button
                                v-if="hasActiveFilter"
                                type="button"
                                class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:bg-slate-100"
                                @click="resetFilters"
                            >
                                <X class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Reset</span>
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3.5 text-xs font-bold transition"
                        :class="
                            selectionMode
                                ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
                        "
                        @click="toggleSelectionMode"
                    >
                        <Check class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ selectionMode ? 'Selesai' : 'Pilih' }}</span>
                    </button>
                </div>

                <div
                    v-if="selectionMode"
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-rose-200 bg-rose-50/70 px-4 py-2 text-xs sm:px-5"
                >
                    <p class="font-semibold text-[#0f2342]">
                        <span class="font-extrabold text-rose-700">{{ selectedIds.length }}</span>
                        akun dipilih
                    </p>

                    <button
                        type="button"
                        :disabled="selectedIds.length === 0 || isBulkDeleting"
                        class="inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-md border border-rose-400 bg-rose-100 px-3 text-[11px] font-extrabold text-rose-800 transition hover:bg-rose-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                        @click="bulkDeleteAccounts"
                    >
                        <Trash2 class="h-3.5 w-3.5 shrink-0" :stroke-width="2.3" aria-hidden="true" />
                        <span>Hapus Permanen</span>
                    </button>
                </div>

                <div v-if="filteredAccounts.length > 0" class="w-full">
                    <div class="w-full overflow-x-auto">
                        <table class="w-max min-w-full divide-y divide-slate-300/80 text-left text-xs sm:text-[13px]">
                            <thead class="border-b border-slate-300/80 bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                <tr class="divide-x divide-slate-300/80">
                                    <th scope="col" class="w-12 whitespace-nowrap px-3 py-3 text-center sm:px-4">No</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">Email</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">Role Akun</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">Nama</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-center">Status</th>
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 text-center sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <span>Aksi</span>
                                            <input
                                                v-if="selectionMode"
                                                type="checkbox"
                                                :checked="allPageSelected"
                                                aria-label="Pilih semua akun di halaman ini"
                                                class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleSelectAllOnPage"
                                            />
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-300/75 bg-white">
                                <tr
                                    v-for="(account, index) in paginatedAccounts"
                                    :key="account.id"
                                    class="divide-x divide-slate-300/75 transition hover:bg-sky-50/50"
                                >
                                    <td class="whitespace-nowrap px-3 py-3.5 text-center align-middle font-bold text-slate-700 sm:px-4">
                                        {{ (currentPage - 1) * ACCOUNTS_PER_PAGE + index + 1 }}
                                    </td>

                                <td class="whitespace-nowrap px-4 py-3.5 align-middle font-bold text-[#155f99]">
                                    {{ account.email }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 align-middle font-bold text-slate-700">
                                    {{ account.role === 'karyawan' ? 'Karyawan' : 'User' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 align-middle font-bold text-[#0f2342]">
                                    {{ account.name }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle">
                                    <span
                                        class="inline-flex h-7 min-w-[6.75rem] items-center justify-center gap-1.5 rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide"
                                        :class="
                                            account.is_active
                                                ? 'border-emerald-400 bg-emerald-100 text-emerald-800'
                                                : 'border-rose-400 bg-rose-100 text-rose-800'
                                        "
                                    >
                                        <CheckCircle2
                                            v-if="account.is_active"
                                            class="h-3.5 w-3.5 shrink-0"
                                            :stroke-width="2.5"
                                            aria-hidden="true"
                                        />
                                        <XCircle
                                            v-else
                                            class="h-3.5 w-3.5 shrink-0"
                                            :stroke-width="2.5"
                                            aria-hidden="true"
                                        />
                                        <span>{{ account.is_active ? 'Aktif' : 'Tidak Aktif' }}</span>
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle sm:px-5">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            :disabled="processingId === account.id || isBulkDeleting"
                                            :aria-label="`Hapus permanen akun ${account.name}`"
                                            class="inline-flex h-7 cursor-pointer items-center justify-center gap-1 rounded-md border border-rose-400 bg-rose-50 px-2.5 text-[11px] font-extrabold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-50"
                                            @click="deleteAccount(account)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5 shrink-0" :stroke-width="2.3" aria-hidden="true" />
                                            <span>Hapus</span>
                                        </button>

                                        <input
                                            v-if="selectionMode"
                                            type="checkbox"
                                            :checked="selectedIds.includes(account.id)"
                                            :aria-label="`Pilih akun ${account.name}`"
                                            class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                            @change="toggleRowSelection(account.id)"
                                        />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-300/80 bg-slate-50/70 px-4 py-3 text-xs text-slate-600 sm:px-5">
                        <p class="font-medium">
                            Menampilkan
                            <span class="font-bold text-[#0f2342]">{{ pageStartItem }}–{{ pageEndItem }}</span>
                            dari
                            <span class="font-bold text-[#0f2342]">{{ totalFiltered }}</span>
                            akun
                        </p>

                        <nav aria-label="Navigasi halaman akun" class="flex items-center gap-1">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                :disabled="currentPage <= 1"
                                aria-label="Halaman sebelumnya"
                                @click="currentPage--"
                            >
                                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                            </button>

                            <button
                                v-for="pageNum in visiblePages"
                                :key="pageNum"
                                type="button"
                                class="inline-flex h-8 min-w-[2rem] items-center justify-center rounded-md border px-2 text-xs font-bold transition"
                                :class="
                                    pageNum === currentPage
                                        ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                                "
                                :aria-current="pageNum === currentPage ? 'page' : undefined"
                                @click="currentPage = pageNum"
                            >
                                {{ pageNum }}
                            </button>

                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                :disabled="currentPage >= totalPages"
                                aria-label="Halaman berikutnya"
                                @click="currentPage++"
                            >
                                <ChevronRight class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </nav>
                    </div>
                </div>

                <div v-else class="flex flex-col items-center justify-center px-5 py-10 text-center">
                    <Users class="h-9 w-9 text-sky-300" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        {{ hasActiveFilter ? 'Tidak ada akun yang cocok' : 'Belum ada akun terdata' }}
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        {{ hasActiveFilter ? 'Coba ubah kata kunci atau filter role.' : 'Gunakan formulir di atas untuk membuat akun user atau karyawan baru.' }}
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>

