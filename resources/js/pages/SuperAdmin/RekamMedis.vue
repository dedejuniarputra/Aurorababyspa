<script setup lang="ts">
import ChildDataDetails from '@/components/ChildDataDetails.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import type { SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Baby, Check, ChevronLeft, ChevronRight, Eye, EyeOff, Heart, HeartPulse, Mail, Minus, Phone, Search, Send, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface OrderedServiceSummary {
    title: string;
    count: number;
}

interface CustomerMedicalRecord {
    id: number;
    rm_id: string;
    name: string;
    email: string;
    phone: string;
    child_name?: string | null;
    child_birth_date?: string | null;
    child_gender?: string | null;
    orders_count: number;
    verified_orders_count: number;
    ordered_services: OrderedServiceSummary[];
    baby_stamps: number;
    mom_stamps: number;
}

const props = withDefaults(
    defineProps<{
        customers?: CustomerMedicalRecord[];
    }>(),
    {
        customers: () => [],
    },
);

const MAX_STAMPS = 10;
const ITEMS_PER_PAGE = 15;

const page = usePage<{ auth: SharedData['auth'] }>();
const searchQuery = ref('');
const currentPage = ref(1);
const processingKey = ref<string | null>(null);
const isBulkSending = ref(false);
const selectionMode = ref(false);
const selectedIds = ref<number[]>([]);
const showChildDetails = ref(true);
const showOrderedServices = ref(true);

const allDetailsVisible = computed(() => showChildDetails.value && showOrderedServices.value);

const toggleAllDetails = (): void => {
    const next = !allDetailsVisible.value;
    showChildDetails.value = next;
    showOrderedServices.value = next;
};

const rolePrefix = computed(() => {
    const role = page.props.auth.user?.role;
    if (role === 'superadmin') return 'superadmin';
    if (role === 'karyawan') return 'karyawan';
    return 'admin';
});

const stampRouteName = computed(() => `${rolePrefix.value}.rekam-medis.stamp`);
const bulkStampRouteName = computed(() => `${rolePrefix.value}.rekam-medis.bulk-stamp`);

const filteredCustomers = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.customers;

    return props.customers.filter(
        (customer) =>
            customer.rm_id.toLowerCase().includes(q) ||
            customer.name.toLowerCase().includes(q) ||
            (customer.child_name ?? '').toLowerCase().includes(q) ||
            customer.phone.toLowerCase().includes(q),
    );
});

watch(searchQuery, () => {
    currentPage.value = 1;
});

const totalCustomers = computed(() => filteredCustomers.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalCustomers.value / ITEMS_PER_PAGE)));

watch(totalPages, (pages) => {
    if (currentPage.value > pages) {
        currentPage.value = pages;
    }
});

const paginatedCustomers = computed(() => {
    const start = (currentPage.value - 1) * ITEMS_PER_PAGE;
    return filteredCustomers.value.slice(start, start + ITEMS_PER_PAGE);
});

const pageStartItem = computed(() => (totalCustomers.value === 0 ? 0 : (currentPage.value - 1) * ITEMS_PER_PAGE + 1));
const pageEndItem = computed(() => Math.min(currentPage.value * ITEMS_PER_PAGE, totalCustomers.value));

const visiblePages = computed(() => {
    const total = totalPages.value;
    if (total <= 5) {
        return Array.from({ length: total }, (_, index) => index + 1);
    }
    const start = Math.max(1, Math.min(currentPage.value - 2, total - 4));
    return Array.from({ length: 5 }, (_, index) => start + index);
});

const toggleSelectionMode = (): void => {
    selectionMode.value = !selectionMode.value;
    if (!selectionMode.value) {
        selectedIds.value = [];
    }
};

const allPageSelected = computed(() => {
    if (!paginatedCustomers.value.length) return false;
    return paginatedCustomers.value.every((customer) => selectedIds.value.includes(customer.id));
});

const toggleSelectAllOnPage = (): void => {
    const pageIds = paginatedCustomers.value.map((customer) => customer.id);
    if (allPageSelected.value) {
        selectedIds.value = selectedIds.value.filter((id) => !pageIds.includes(id));
    } else {
        selectedIds.value = Array.from(new Set([...selectedIds.value, ...pageIds]));
    }
};

const toggleRowSelection = (id: number): void => {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((itemId) => itemId !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
};

const sendBulkStamp = async (cardType: 'baby' | 'mom' | 'both', mode: 'add' | 'subtract' | 'reset' = 'add'): Promise<void> => {
    if (isBulkSending.value || processingKey.value !== null || selectedIds.value.length === 0) return;

    const Swal = await loadAuthSwal();
    if (mode === 'reset') {
        const confirm = await Swal.fire({
            icon: 'warning',
            title: `Hapus cap ${selectedIds.value.length} user?`,
            text: 'Jumlah cap Baby & Mom untuk seluruh user terpilih akan direset menjadi 0/10.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus Cap',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true,
        });
        if (!confirm.isConfirmed) return;
    }

    router.post(
        route(bulkStampRouteName.value),
        { ids: selectedIds.value, card_type: cardType, mode },
        {
            preserveScroll: true,
            onStart: () => {
                isBulkSending.value = true;
            },
            onSuccess: () => {
                selectedIds.value = [];
                selectionMode.value = false;
            },
            onError: (errors) => {
                void Swal.fire({
                    icon: 'error',
                    title: mode === 'add' ? 'Gagal mengirim cap serentak' : 'Gagal mengubah cap serentak',
                    text: errors.stamp || 'Terjadi kesalahan saat memperbarui cap digital.',
                });
            },
            onFinish: () => {
                isBulkSending.value = false;
            },
        },
    );
};

const sendStamp = async (
    customer: CustomerMedicalRecord,
    cardType: 'baby' | 'mom' | 'both',
    mode: 'add' | 'subtract' | 'reset' = 'add',
): Promise<void> => {
    if (processingKey.value !== null || isBulkSending.value) return;

    const Swal = await loadAuthSwal();
    if (mode === 'reset') {
        const label = cardType === 'both' ? 'Baby & Mom' : cardType === 'mom' ? 'Mom' : 'Baby';
        const confirm = await Swal.fire({
            icon: 'warning',
            title: `Hapus cap ${label}?`,
            text: `Cap ${label} milik ${customer.name} akan direset menjadi 0/10.`,
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus Cap',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true,
        });
        if (!confirm.isConfirmed) return;
    }

    router.post(
        route(stampRouteName.value, { customer: customer.id }),
        { card_type: cardType, mode },
        {
            preserveScroll: true,
            onStart: () => {
                processingKey.value = `${customer.id}-${cardType}-${mode}`;
            },
            onError: (errors) => {
                void Swal.fire({
                    icon: 'error',
                    title: mode === 'add' ? 'Gagal mengirim cap' : 'Gagal memperbarui cap',
                    text: errors.stamp || 'Terjadi kesalahan saat memperbarui cap digital.',
                });
            },
            onFinish: () => {
                processingKey.value = null;
            },
        },
    );
};
</script>

<template>
    <Head title="Rekam Medis" />

    <AdminLayout title="Rekam Medis">
        <div class="min-w-0">
            <section
                aria-labelledby="medical-records-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2">
                        <h1 id="medical-records-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Rekam Medis &amp; Cap Digital
                        </h1>
                        <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            {{ filteredCustomers.length }} user
                        </span>
                    </div>

                    <p class="text-xs font-medium text-slate-400">
                        Kirim cap kunjungan Baby / Mom langsung ke kartu digital user
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-300/80 bg-slate-50/70 px-4 py-3 sm:px-5">
                    <div class="relative w-full sm:max-w-md">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                            aria-hidden="true"
                        />
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari ID Rekam Medis, orang tua, anak, atau nomor WA..."
                            aria-label="Cari user untuk rekam medis"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            :title="allDetailsVisible ? 'Sembunyikan semua detail serentak' : 'Lihat semua detail serentak'"
                            :aria-pressed="allDetailsVisible"
                            class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-md border px-3.5 text-xs font-bold transition"
                            :class="
                                allDetailsVisible
                                    ? 'border-sky-300 bg-sky-50 text-[#155f99] hover:bg-sky-100'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100'
                            "
                            @click="toggleAllDetails"
                        >
                            <Eye v-if="allDetailsVisible" class="h-3.5 w-3.5" aria-hidden="true" />
                            <EyeOff v-else class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ allDetailsVisible ? 'Sembunyikan Detail' : 'Lihat Detail' }}</span>
                        </button>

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
                </div>

                <div
                    v-if="selectionMode"
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-200 bg-sky-50/75 px-4 py-2 text-xs sm:px-5"
                >
                    <p class="font-semibold text-[#0f2342]">
                        <span class="font-extrabold text-[#155f99]">{{ selectedIds.length }}</span>
                        user dipilih
                    </p>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 font-semibold text-slate-600">Kelola cap serentak:</span>
                        <button
                            type="button"
                            :disabled="selectedIds.length === 0 || isBulkSending || processingKey !== null"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-sky-400 bg-sky-100 px-2.5 text-[11px] font-extrabold text-[#0c4a7e] transition hover:bg-sky-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="sendBulkStamp('baby', 'add')"
                        >
                            <Send class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                            <span>+1 Baby</span>
                        </button>
                        <button
                            type="button"
                            :disabled="selectedIds.length === 0 || isBulkSending || processingKey !== null"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-rose-400 bg-rose-100 px-2.5 text-[11px] font-extrabold text-[#a12b55] transition hover:bg-rose-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="sendBulkStamp('mom', 'add')"
                        >
                            <Send class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                            <span>+1 Mom</span>
                        </button>
                        <span class="mx-0.5 h-4 w-px bg-sky-200" aria-hidden="true" />
                        <button
                            type="button"
                            :disabled="selectedIds.length === 0 || isBulkSending || processingKey !== null"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="sendBulkStamp('baby', 'subtract')"
                        >
                            <Minus class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                            <span>1 Baby</span>
                        </button>
                        <button
                            type="button"
                            :disabled="selectedIds.length === 0 || isBulkSending || processingKey !== null"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="sendBulkStamp('mom', 'subtract')"
                        >
                            <Minus class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                            <span>1 Mom</span>
                        </button>
                        <button
                            type="button"
                            :disabled="selectedIds.length === 0 || isBulkSending || processingKey !== null"
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-extrabold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-45"
                            @click="sendBulkStamp('both', 'reset')"
                        >
                            <Trash2 class="h-3 w-3 shrink-0" :stroke-width="2.3" aria-hidden="true" />
                            <span>Hapus Cap</span>
                        </button>
                    </div>
                </div>

                <div v-if="filteredCustomers.length > 0" class="w-full">
                    <div class="w-full overflow-x-auto">
                        <table class="w-full min-w-[64rem] divide-y divide-slate-300/80 text-left text-xs sm:text-[13px]">
                            <thead class="border-b border-slate-300/80 bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                <tr class="divide-x divide-slate-300/80">
                                    <th scope="col" class="w-12 whitespace-nowrap px-3 py-3 text-center">No</th>
                                    <th scope="col" class="min-w-[8.5rem] whitespace-nowrap px-4 py-3">ID Rekam Medis</th>
                                    <th scope="col" class="min-w-[11.5rem] whitespace-nowrap px-4 py-3">Nama Orang Tua</th>
                                    <th scope="col" class="min-w-[12rem] whitespace-nowrap px-4 py-2.5">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span>Data Anak</span>
                                            <button
                                                type="button"
                                                :title="showChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                :aria-label="showChildDetails ? 'Sembunyikan detail anak' : 'Lihat detail anak'"
                                                :aria-pressed="showChildDetails"
                                                class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                :class="
                                                    showChildDetails
                                                        ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                        : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                "
                                                @click="showChildDetails = !showChildDetails"
                                            >
                                                <Eye v-if="showChildDetails" class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                                <EyeOff v-else class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </th>
                                    <th scope="col" class="min-w-[14rem] whitespace-nowrap px-4 py-2.5">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span>Jumlah Pesanan</span>
                                            <button
                                                type="button"
                                                :title="showOrderedServices ? 'Sembunyikan layanan' : 'Lihat layanan'"
                                                :aria-label="showOrderedServices ? 'Sembunyikan layanan' : 'Lihat layanan'"
                                                :aria-pressed="showOrderedServices"
                                                class="inline-flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded border transition focus:outline-none focus:ring-2 focus:ring-sky-300"
                                                :class="
                                                    showOrderedServices
                                                        ? 'border-sky-400 bg-sky-100 text-[#0c4a7e]'
                                                        : 'border-slate-300/90 bg-white text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-[#155f99]'
                                                "
                                                @click="showOrderedServices = !showOrderedServices"
                                            >
                                                <Eye v-if="showOrderedServices" class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                                <EyeOff v-else class="h-3 w-3" :stroke-width="2.25" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </th>
                                    <th scope="col" class="min-w-[11.5rem] whitespace-nowrap px-4 py-3 text-center">Jumlah Cap Baby &amp; Mom</th>
                                    <th scope="col" class="min-w-[12.5rem] whitespace-nowrap px-4 py-3 text-center sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <span>Kirim Cap Digital</span>
                                            <input
                                                v-if="selectionMode"
                                                type="checkbox"
                                                :checked="allPageSelected"
                                                aria-label="Pilih semua user di halaman ini"
                                                class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleSelectAllOnPage"
                                            />
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-300/75 bg-white">
                                <tr
                                    v-for="(customer, index) in paginatedCustomers"
                                    :key="customer.id"
                                    class="divide-x divide-slate-300/75 transition hover:bg-sky-50/50"
                                >
                                    <td class="whitespace-nowrap px-3 py-3.5 text-center align-middle font-bold text-slate-700 sm:px-4">
                                        {{ (currentPage - 1) * ITEMS_PER_PAGE + index + 1 }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 align-middle font-hero font-extrabold tracking-wide text-emerald-700">
                                        {{ customer.rm_id }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 align-middle">
                                        <p class="font-bold text-[#0f2342]">
                                            {{ customer.name }}
                                        </p>
                                        <p class="mt-0.5 flex items-center gap-1.5 text-[11px] font-semibold text-slate-600">
                                            <Phone v-if="customer.phone !== '-'" class="h-3 w-3 shrink-0 text-emerald-600" :stroke-width="2.2" aria-hidden="true" />
                                            <Mail v-else class="h-3 w-3 shrink-0 text-sky-600" :stroke-width="2.2" aria-hidden="true" />
                                            <span>{{ customer.phone !== '-' ? customer.phone : customer.email }}</span>
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 align-middle">
                                        <ChildDataDetails
                                            :name="customer.child_name"
                                            :birth-date="customer.child_birth_date"
                                            :gender="customer.child_gender"
                                            :show-details="showChildDetails"
                                        />
                                    </td>

                                    <td class="min-w-[14rem] max-w-[19rem] px-4 py-3.5 align-middle">
                                        <p class="font-extrabold text-[#155f99]">
                                            {{ customer.orders_count }}x Pesanan
                                        </p>
                                        <div v-if="showOrderedServices && customer.ordered_services.length > 0" class="mt-1 space-y-0.5">
                                            <p
                                                v-for="service in customer.ordered_services"
                                                :key="service.title"
                                                class="text-[11px] font-semibold leading-snug text-[#0f2342]"
                                            >
                                                {{ service.title
                                                }}<span v-if="service.count > 1" class="ml-1 font-extrabold text-[#155f99]">{{ service.count }}x</span>
                                            </p>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle">
                                        <div class="inline-flex items-center justify-center gap-3 text-xs font-extrabold">
                                            <span
                                                title="Jumlah Cap Baby"
                                                class="inline-flex items-center gap-1 text-[#155f99]"
                                            >
                                                <Baby class="h-3.5 w-3.5 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                                                <span>{{ customer.baby_stamps }}/{{ MAX_STAMPS }}</span>
                                            </span>
                                            <span class="text-slate-300" aria-hidden="true">|</span>
                                            <span
                                                title="Jumlah Cap Mom"
                                                class="inline-flex items-center gap-1 text-[#c94270]"
                                            >
                                                <Heart class="h-3.5 w-3.5 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                                                <span>{{ customer.mom_stamps }}/{{ MAX_STAMPS }}</span>
                                            </span>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <div class="flex flex-col items-center gap-1.5">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        :title="customer.baby_stamps >= MAX_STAMPS ? 'Otomatis reset Cap Baby ke 0/10' : 'Tambah +1 Cap Baby'"
                                                        :disabled="processingKey !== null || isBulkSending"
                                                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-sky-400 bg-sky-100 px-2.5 text-[11px] font-extrabold text-[#0c4a7e] transition hover:bg-sky-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                                                        @click="sendStamp(customer, 'baby', 'add')"
                                                    >
                                                        <Send class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                                                        <span>+1 Baby</span>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        :title="customer.mom_stamps >= MAX_STAMPS ? 'Otomatis reset Cap Mom ke 0/10' : 'Tambah +1 Cap Mom'"
                                                        :disabled="processingKey !== null || isBulkSending"
                                                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-rose-400 bg-rose-100 px-2.5 text-[11px] font-extrabold text-[#a12b55] transition hover:bg-rose-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                                                        @click="sendStamp(customer, 'mom', 'add')"
                                                    >
                                                        <Send class="h-3 w-3 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                                                        <span>+1 Mom</span>
                                                    </button>
                                                </div>

                                                <div class="inline-flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        title="Kurangi 1 Cap Baby"
                                                        :disabled="customer.baby_stamps <= 0 || processingKey !== null || isBulkSending"
                                                        class="inline-flex h-6 cursor-pointer items-center gap-0.5 rounded border border-slate-300 bg-white px-2 text-[10px] font-bold text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                        @click="sendStamp(customer, 'baby', 'subtract')"
                                                    >
                                                        <Minus class="h-2.5 w-2.5 shrink-0" :stroke-width="2.5" aria-hidden="true" />
                                                        <span>Baby</span>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        title="Kurangi 1 Cap Mom"
                                                        :disabled="customer.mom_stamps <= 0 || processingKey !== null || isBulkSending"
                                                        class="inline-flex h-6 cursor-pointer items-center gap-0.5 rounded border border-slate-300 bg-white px-2 text-[10px] font-bold text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                                                        @click="sendStamp(customer, 'mom', 'subtract')"
                                                    >
                                                        <Minus class="h-2.5 w-2.5 shrink-0" :stroke-width="2.5" aria-hidden="true" />
                                                        <span>Mom</span>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        title="Hapus / reset semua cap menjadi 0/10"
                                                        :aria-label="`Hapus jumlah cap ${customer.name}`"
                                                        :disabled="(customer.baby_stamps <= 0 && customer.mom_stamps <= 0) || processingKey !== null || isBulkSending"
                                                        class="inline-flex h-6 cursor-pointer items-center gap-1 rounded border border-rose-200 bg-rose-50 px-2 text-[10px] font-bold text-rose-600 transition hover:border-rose-300 hover:bg-rose-100 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                        @click="sendStamp(customer, 'both', 'reset')"
                                                    >
                                                        <Trash2 class="h-3 w-3 shrink-0" :stroke-width="2.2" aria-hidden="true" />
                                                        <span>Hapus</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <input
                                                v-if="selectionMode"
                                                type="checkbox"
                                                :checked="selectedIds.includes(customer.id)"
                                                :aria-label="`Pilih ${customer.name} untuk kelola cap serentak`"
                                                class="h-4 w-4 shrink-0 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleRowSelection(customer.id)"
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
                            <span class="font-bold text-[#0f2342]">{{ totalCustomers }}</span>
                            user
                        </p>

                        <nav aria-label="Navigasi halaman rekam medis" class="flex items-center gap-1">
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
                    <HeartPulse class="h-9 w-9 text-sky-300" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        {{ searchQuery.trim() ? 'Data user tidak ditemukan' : 'Belum ada data user' }}
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        {{ searchQuery.trim() ? 'Coba kata kunci pencarian lain.' : 'User yang terdaftar akan muncul di halaman rekam medis ini.' }}
                    </p>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>

