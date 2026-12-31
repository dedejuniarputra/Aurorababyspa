<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import Modal from '@/components/Modal.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { loadAuthSwal } from '@/lib/authPrompt';
import {
    getTreatmentCategoryOptions,
    TREATMENT_CATEGORY_OPTIONS,
    type TreatmentCategory,
    type TreatmentItem,
} from '@/lib/treatmentFilter';
import type { SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Baby,
    Calendar,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Heart,
    Image as ImageIcon,
    Pencil,
    Plus,
    Search,
    Sparkles,
    Trash2,
    Upload,
    X,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

type CategoryValue = Exclude<TreatmentCategory, 'all'>;
type AgeGroupValue = string;

const props = withDefaults(
    defineProps<{
        treatments?: TreatmentItem[];
    }>(),
    {
        treatments: () => [],
    },
);

const ITEMS_PER_PAGE = 10;

const page = usePage<{ auth: SharedData['auth'] }>();
const searchQuery = ref('');
const categoryFilter = ref<TreatmentCategory>('all');
const currentPage = ref(1);
const showFormModal = ref(false);
const editingTreatment = ref<TreatmentItem | null>(null);
const deletingId = ref<number | null>(null);
const selectionMode = ref(false);
const selectedIds = ref<number[]>([]);
const isBulkDeleting = ref(false);
const previewObjectUrl = ref<string | null>(null);
const imageInput = ref<HTMLInputElement | null>(null);

const rolePrefix = computed(() => {
    const role = page.props.auth.user?.role;
    if (role === 'superadmin') return 'superadmin';
    if (role === 'karyawan') return 'karyawan';
    return 'admin';
});

const CATEGORY_LABEL_BY_VALUE: Record<string, string> = Object.fromEntries(
    TREATMENT_CATEGORY_OPTIONS.filter((item) => item.value !== 'all').map((item) => [item.value, item.label]),
);

const categoryFilterOptions = computed(() => getTreatmentCategoryOptions(props.treatments));
const categoryChoices = computed(() =>
    categoryFilterOptions.value.filter((item) => item.value !== 'all') as Array<{ value: string; label: string }>,
);
const categoryTextInput = ref('Baby Spa');
const selectedCategoryPreset = computed(() => {
    const currentValue = form.category.trim().toLowerCase();
    return categoryChoices.value.find((opt) => opt.value.toLowerCase() === currentValue)?.value ?? '';
});

const PRESET_AGE_LABELS: Array<{ label: string; groups: AgeGroupValue[] }> = [
    { label: '0 - 12 Bulan', groups: ['0-12m'] },
    { label: '1 - 3 Tahun', groups: ['1-3y'] },
    { label: '4 - 12 Tahun', groups: ['4-12y'] },
    { label: '0 - 3 Tahun', groups: ['0-12m', '1-3y'] },
    { label: '1 - 12 Tahun', groups: ['1-3y', '4-12y'] },
    { label: 'Khusus Bunda', groups: ['mom'] },
    { label: 'Ibu Hamil & Nifas', groups: ['mom'] },
];

const ageOptionsList = computed(() => {
    const items = PRESET_AGE_LABELS.map((item) => item.label);
    const seen = new Set(items.map((label) => label.toLowerCase()));

    for (const treatment of props.treatments) {
        const label = treatment.ageLabel?.trim();
        if (!label || seen.has(label.toLowerCase())) continue;
        seen.add(label.toLowerCase());
        items.push(label);
    }

    return items;
});

const selectedAgePreset = computed(() => {
    const current = form.age_label.trim().toLowerCase();
    return ageOptionsList.value.find((label) => label.toLowerCase() === current) ?? '';
});

const DEFAULT_AGE_BY_CATEGORY: Record<CategoryValue, { groups: AgeGroupValue[]; label: string }> = {
    baby: { groups: ['0-12m', '1-3y'], label: '0 - 3 Tahun' },
    kids: { groups: ['1-3y', '4-12y'], label: '1 - 12 Tahun' },
    mom: { groups: ['mom'], label: 'Khusus Bunda' },
};

const form = useForm<{
    title: string;
    description: string;
    price_amount: number;
    duration_minutes: number;
    category: CategoryValue;
    age_groups: AgeGroupValue[];
    age_label: string;
    benefits_text: string;
    is_active: boolean;
    remove_image: boolean;
    image: File | null;
}>({
    title: '',
    description: '',
    price_amount: 100000,
    duration_minutes: 45,
    category: 'baby',
    age_groups: ['0-12m', '1-3y'],
    age_label: '0 - 3 Tahun',
    benefits_text: '',
    is_active: true,
    remove_image: false,
    image: null,
});

const revokePreviewUrl = (): void => {
    if (previewObjectUrl.value) {
        URL.revokeObjectURL(previewObjectUrl.value);
        previewObjectUrl.value = null;
    }
};

onUnmounted(() => {
    revokePreviewUrl();
});

const activeImagePreview = computed(() => {
    if (previewObjectUrl.value) return previewObjectUrl.value;
    if (form.remove_image) return null;
    return editingTreatment.value?.image_url ?? null;
});

const filteredTreatments = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.treatments.filter((item) => {
        if (categoryFilter.value !== 'all' && item.category !== categoryFilter.value) {
            return false;
        }
        if (q) {
            const matchesText =
                item.title.toLowerCase().includes(q) ||
                item.description.toLowerCase().includes(q) ||
                item.categoryLabel.toLowerCase().includes(q) ||
                item.ageLabel.toLowerCase().includes(q);
            if (!matchesText) return false;
        }
        return true;
    });
});

watch([searchQuery, categoryFilter], () => {
    currentPage.value = 1;
});

const totalTreatments = computed(() => filteredTreatments.value.length);
const totalPages = computed(() => Math.max(1, Math.ceil(totalTreatments.value / ITEMS_PER_PAGE)));

watch(totalPages, (pages) => {
    if (currentPage.value > pages) {
        currentPage.value = pages;
    }
});

const paginatedTreatments = computed(() => {
    const start = (currentPage.value - 1) * ITEMS_PER_PAGE;
    return filteredTreatments.value.slice(start, start + ITEMS_PER_PAGE);
});

const pageStartItem = computed(() => (totalTreatments.value === 0 ? 0 : (currentPage.value - 1) * ITEMS_PER_PAGE + 1));
const pageEndItem = computed(() => Math.min(currentPage.value * ITEMS_PER_PAGE, totalTreatments.value));

const visiblePages = computed(() => {
    const total = totalPages.value;
    if (total <= 5) {
        return Array.from({ length: total }, (_, index) => index + 1);
    }
    const start = Math.max(1, Math.min(currentPage.value - 2, total - 4));
    return Array.from({ length: 5 }, (_, index) => start + index);
});

const categoryBadgeClass = (category: CategoryValue): string => {
    if (category === 'mom') return 'border-rose-400 bg-rose-50 text-[#be185d]';
    if (category === 'kids') return 'border-amber-400 bg-amber-50 text-amber-800';
    return 'border-sky-400 bg-sky-50 text-[#0c4a7e]';
};

const hasActiveFilter = computed(() => searchQuery.value.trim() !== '' || categoryFilter.value !== 'all');

const resetFilters = (): void => {
    searchQuery.value = '';
    categoryFilter.value = 'all';
    currentPage.value = 1;
};

const selectablePageIds = computed(() =>
    paginatedTreatments.value
        .map((item) => item.db_id)
        .filter((id): id is number => typeof id === 'number'),
);

const allPageSelected = computed(() => {
    if (!selectablePageIds.value.length) return false;
    return selectablePageIds.value.every((id) => selectedIds.value.includes(id));
});

const toggleSelectionMode = (): void => {
    selectionMode.value = !selectionMode.value;
    if (!selectionMode.value) {
        selectedIds.value = [];
    }
};

const toggleSelectAllOnPage = (): void => {
    const visibleIds = selectablePageIds.value;
    if (allPageSelected.value) {
        selectedIds.value = selectedIds.value.filter((id) => !visibleIds.includes(id));
    } else {
        selectedIds.value = Array.from(new Set([...selectedIds.value, ...visibleIds]));
    }
};

const toggleRowSelection = (id: number | undefined): void => {
    if (typeof id !== 'number') return;
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((itemId) => itemId !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
};

const bulkDeleteTreatments = async (): Promise<void> => {
    if (isBulkDeleting.value || selectedIds.value.length === 0) return;

    const count = selectedIds.value.length;
    const Swal = await loadAuthSwal();
    const confirm = await Swal.fire({
        icon: 'warning',
        title: `Hapus permanen ${count} layanan?`,
        text: 'Seluruh layanan yang dicentang beserta gambarnya akan dihapus permanen dan tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (!confirm.isConfirmed) return;

    router.delete(route(`${rolePrefix.value}.layanan.bulk-destroy`), {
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
                title: 'Gagal menghapus layanan',
                text: 'Terjadi kesalahan saat menghapus layanan terpilih.',
            });
        },
        onFinish: () => {
            isBulkDeleting.value = false;
        },
    });
};

const openCreateModal = (): void => {
    revokePreviewUrl();
    editingTreatment.value = null;
    form.reset();
    form.clearErrors();
    form.category = 'baby';
    categoryTextInput.value = 'Baby Spa';
    form.age_groups = [...DEFAULT_AGE_BY_CATEGORY.baby.groups];
    form.age_label = DEFAULT_AGE_BY_CATEGORY.baby.label;
    form.is_active = true;
    form.remove_image = false;
    form.image = null;
    if (imageInput.value) imageInput.value.value = '';
    showFormModal.value = true;
};

const openEditModal = (item: TreatmentItem): void => {
    revokePreviewUrl();
    editingTreatment.value = item;
    form.clearErrors();
    form.title = item.title;
    form.description = item.description;
    form.price_amount = item.price_amount ?? Number(item.price.replace(/\D/g, '') || 0);
    form.duration_minutes = item.duration_minutes ?? Number(item.duration.replace(/\D/g, '') || 45);
    form.category = item.category;
    categoryTextInput.value = CATEGORY_LABEL_BY_VALUE[item.category] ?? item.categoryLabel ?? item.category;
    form.age_groups = [...item.ageGroups];
    form.age_label = item.ageLabel;
    form.benefits_text = item.benefits.join('\n');
    form.is_active = item.is_active ?? true;
    form.remove_image = false;
    form.image = null;
    if (imageInput.value) imageInput.value.value = '';
    showFormModal.value = true;
};

const closeFormModal = (): void => {
    if (form.processing) return;
    revokePreviewUrl();
    showFormModal.value = false;
};

const resolveCategoryValue = (rawInput: string): string => {
    const trimmed = rawInput.trim();
    if (!trimmed) return '';
    const lower = trimmed.toLowerCase();
    const matched = categoryChoices.value.find(
        (opt) => opt.value.toLowerCase() === lower || opt.label.toLowerCase() === lower,
    );
    return matched ? matched.value : trimmed;
};

const onSelectCategoryPreset = (value: string): void => {
    if (!value) return;
    form.category = value;
    categoryTextInput.value = CATEGORY_LABEL_BY_VALUE[value] ?? categoryChoices.value.find((opt) => opt.value === value)?.label ?? value;
    if (!editingTreatment.value && value in DEFAULT_AGE_BY_CATEGORY) {
        const preset = DEFAULT_AGE_BY_CATEGORY[value];
        form.age_groups = [...preset.groups];
        form.age_label = preset.label;
    }
};

const onCategoryTextInput = (event: Event): void => {
    const val = (event.target as HTMLInputElement).value;
    categoryTextInput.value = val;
    const resolved = resolveCategoryValue(val);
    form.category = resolved;
    if (!editingTreatment.value && resolved in DEFAULT_AGE_BY_CATEGORY) {
        const preset = DEFAULT_AGE_BY_CATEGORY[resolved];
        form.age_groups = [...preset.groups];
        form.age_label = preset.label;
    }
};

const resolveAgeGroupsFromLabel = (rawLabel: string): AgeGroupValue[] => {
    const trimmed = rawLabel.trim();
    if (!trimmed) return [];

    if (editingTreatment.value && trimmed === editingTreatment.value.ageLabel.trim() && editingTreatment.value.ageGroups.length > 0) {
        return [...editingTreatment.value.ageGroups];
    }

    const preset = PRESET_AGE_LABELS.find((item) => item.label.toLowerCase() === trimmed.toLowerCase());
    if (preset) {
        return [...preset.groups];
    }

    const matchingTreatment = props.treatments.find((item) => item.ageLabel.trim().toLowerCase() === trimmed.toLowerCase());
    if (matchingTreatment && matchingTreatment.ageGroups.length > 0) {
        return [...matchingTreatment.ageGroups];
    }

    return [trimmed];
};

const selectAgeOption = (label: string): void => {
    if (!label) return;
    form.age_label = label;
    form.age_groups = resolveAgeGroupsFromLabel(label);
};

const formattedPriceInput = computed(() =>
    form.price_amount > 0 ? new Intl.NumberFormat('id-ID').format(form.price_amount) : '',
);

const onPriceInput = (event: Event): void => {
    const target = event.target as HTMLInputElement;
    const digits = target.value.replace(/\D/g, '');
    const numeric = digits ? Number(digits) : 0;
    form.price_amount = numeric;
    target.value = numeric > 0 ? new Intl.NumberFormat('id-ID').format(numeric) : '';
};

const handleImageChange = (event: Event): void => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    revokePreviewUrl();
    form.clearErrors('image');
    form.image = file;
    if (file) {
        form.remove_image = false;
        previewObjectUrl.value = URL.createObjectURL(file);
    }
};

const clearSelectedImage = (): void => {
    revokePreviewUrl();
    form.image = null;
    form.remove_image = Boolean(editingTreatment.value?.image_url);
    if (imageInput.value) imageInput.value.value = '';
};

const submitTreatment = (): void => {
    if (form.processing) return;

    const resolvedGroups = resolveAgeGroupsFromLabel(form.age_label);
    form.age_groups = resolvedGroups;

    const isEditing = Boolean(editingTreatment.value?.db_id);
    const targetUrl = isEditing
        ? route(`${rolePrefix.value}.layanan.update`, { treatment: editingTreatment.value!.db_id })
        : route(`${rolePrefix.value}.layanan.store`);

    const benefits = form.benefits_text
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);

    form.transform((data) => ({
        title: data.title,
        description: data.description,
        price_amount: data.price_amount,
        duration_minutes: data.duration_minutes,
        category: data.category,
        age_groups: data.age_groups,
        age_label: data.age_label,
        benefits,
        is_active: data.is_active ? 1 : 0,
        remove_image: data.remove_image ? 1 : 0,
        ...(data.image ? { image: data.image } : {}),
    })).post(targetUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokePreviewUrl();
            showFormModal.value = false;
        },
    });
};

const confirmDeleteTreatment = async (item: TreatmentItem): Promise<void> => {
    if (!item.db_id || deletingId.value !== null) return;

    const Swal = await loadAuthSwal();
    const result = await Swal.fire({
        title: `Hapus ${item.title}?`,
        text: 'Layanan dan gambarnya akan dihapus permanen dari daftar layanan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        customClass: {
            popup: 'aurora-swal-popup',
            confirmButton: 'aurora-swal-confirm',
            cancelButton: 'aurora-swal-cancel',
        },
    });

    if (!result.isConfirmed) return;

    router.delete(route(`${rolePrefix.value}.layanan.destroy`, { treatment: item.db_id }), {
        preserveScroll: true,
        onStart: () => {
            deletingId.value = item.db_id!;
        },
        onError: () => {
            void Swal.fire({
                icon: 'error',
                title: 'Gagal menghapus layanan',
                text: 'Terjadi kesalahan saat menghapus layanan.',
            });
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
};
</script>

<template>
    <Head title="Kelola Layanan" />

    <AdminLayout title="Kelola Layanan">
        <div class="min-w-0">
            <section
                aria-labelledby="manage-treatments-heading"
                class="overflow-hidden rounded-lg border border-sky-100/90 bg-white shadow-[0_6px_18px_-8px_rgba(27,117,188,0.12)]"
            >
                <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-200 px-4 py-3.5 sm:px-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 id="manage-treatments-heading" class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                            Kelola Layanan
                        </h1>
                        <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                            {{ filteredTreatments.length }} layanan
                        </span>
                    </div>

                    <button
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 rounded-md bg-[#1b75bc] px-3.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus:ring-2 focus:ring-sky-300"
                        @click="openCreateModal"
                    >
                        <Plus class="h-4 w-4 shrink-0" :stroke-width="2.4" aria-hidden="true" />
                        <span>Tambah Layanan</span>
                    </button>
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
                                placeholder="Cari nama, kategori, usia, atau deskripsi layanan..."
                                aria-label="Cari layanan"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white pr-3 pl-9 text-xs font-medium text-slate-700 placeholder:text-slate-400 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>

                        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                            <div class="relative flex-1 sm:flex-none">
                                <select
                                    v-model="categoryFilter"
                                    aria-label="Filter kategori layanan"
                                    class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-3 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200 sm:w-[168px]"
                                >
                                    <option
                                        v-for="option in categoryFilterOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </option>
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
                        layanan dipilih
                    </p>

                    <button
                        type="button"
                        :disabled="selectedIds.length === 0 || isBulkDeleting"
                        class="inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-md border border-rose-400 bg-rose-100 px-3 text-[11px] font-extrabold text-rose-800 transition hover:bg-rose-200/80 disabled:cursor-not-allowed disabled:opacity-45"
                        @click="bulkDeleteTreatments"
                    >
                        <Trash2 class="h-3.5 w-3.5 shrink-0" :stroke-width="2.3" aria-hidden="true" />
                        <span>Hapus Permanen</span>
                    </button>
                </div>

                <div v-if="filteredTreatments.length > 0" class="w-full">
                    <div class="w-full overflow-x-auto">
                        <table class="w-full min-w-[64rem] divide-y divide-slate-300/80 text-left text-xs sm:text-[13px]">
                            <thead class="border-b border-slate-300/80 bg-slate-100/80 text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                <tr class="divide-x divide-slate-300/80">
                                    <th scope="col" class="w-12 whitespace-nowrap px-3 py-3 text-center">No</th>
                                    <th scope="col" class="w-32 whitespace-nowrap px-4 py-3 text-center">Gambar</th>
                                    <th scope="col" class="min-w-[16rem] whitespace-nowrap px-4 py-3">Layanan &amp; Deskripsi</th>
                                    <th scope="col" class="min-w-[10rem] whitespace-nowrap px-4 py-3">Kategori &amp; Usia</th>
                                    <th scope="col" class="min-w-[10rem] whitespace-nowrap px-4 py-3">Harga &amp; Durasi</th>
                                    <th scope="col" class="w-28 whitespace-nowrap px-4 py-3 text-center">Status</th>
                                    <th scope="col" class="w-40 whitespace-nowrap px-4 py-3 text-center sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <span>Aksi</span>
                                            <input
                                                v-if="selectionMode"
                                                type="checkbox"
                                                :checked="allPageSelected"
                                                aria-label="Pilih semua layanan di halaman ini"
                                                class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleSelectAllOnPage"
                                            />
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-300/75 bg-white">
                                <tr
                                    v-for="(item, index) in paginatedTreatments"
                                    :key="item.id"
                                    class="divide-x divide-slate-300/75 transition hover:bg-sky-50/45"
                                >
                                    <td class="whitespace-nowrap px-3 py-3.5 text-center align-middle font-bold text-slate-700">
                                        {{ (currentPage - 1) * ITEMS_PER_PAGE + index + 1 }}
                                    </td>

                                    <td class="px-3 py-3 text-center align-middle">
                                        <div
                                            class="mx-auto flex h-14 w-24 items-center justify-center overflow-hidden rounded-md"
                                            :class="item.image_url ? 'border border-slate-300 bg-slate-50' : 'border border-dashed border-sky-300 bg-sky-50/70'"
                                        >
                                            <img
                                                v-if="item.image_url"
                                                :src="item.image_url"
                                                :alt="item.title"
                                                class="h-full w-full object-cover"
                                            />
                                            <ImageIcon v-else class="h-5 w-5 text-sky-400" aria-hidden="true" />
                                        </div>
                                    </td>

                                    <td class="min-w-[16rem] max-w-[24rem] px-4 py-3.5 align-middle">
                                        <p class="text-[13px] font-bold text-[#0f2342]">
                                            {{ item.title }}
                                        </p>
                                        <p class="mt-1 line-clamp-2 text-xs font-medium leading-relaxed text-slate-600">
                                            {{ item.description }}
                                        </p>
                                        <p class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-[#155f99]">
                                            <Sparkles class="h-3 w-3 shrink-0 text-[#1b75bc]" :stroke-width="2.2" aria-hidden="true" />
                                            <span>{{ item.benefits.length }} rincian manfaat</span>
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 align-middle">
                                        <span
                                            class="inline-flex h-6 items-center gap-1.5 rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide"
                                            :class="categoryBadgeClass(item.category)"
                                        >
                                            <component
                                                :is="item.category === 'mom' ? Heart : Baby"
                                                class="h-3.5 w-3.5 shrink-0"
                                                :stroke-width="2.3"
                                                aria-hidden="true"
                                            />
                                            <span>{{ item.categoryLabel }}</span>
                                        </span>
                                        <p class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                            <Calendar class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" :stroke-width="2.2" aria-hidden="true" />
                                            <span>{{ item.ageLabel }}</span>
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 align-middle">
                                        <p class="text-[13px] font-extrabold text-emerald-700">
                                            {{ item.price }}
                                        </p>
                                        <p class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                            <Clock class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" :stroke-width="2.2" aria-hidden="true" />
                                            <span>{{ item.duration }}</span>
                                        </p>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle">
                                        <span
                                            class="inline-flex h-7 min-w-[5.25rem] items-center justify-center rounded-md border px-2.5 text-[11px] font-extrabold tracking-wide"
                                            :class="
                                                item.is_active !== false
                                                    ? 'border-emerald-400 bg-emerald-100 text-emerald-800'
                                                    : 'border-slate-300 bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{ item.is_active !== false ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3.5 text-center align-middle sm:px-5">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                <button
                                                    type="button"
                                                    class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-sky-300 bg-sky-50 px-2.5 text-[11px] font-bold text-[#155f99] transition hover:bg-sky-100"
                                                    @click="openEditModal(item)"
                                                >
                                                    <Pencil class="h-3 w-3 shrink-0" aria-hidden="true" />
                                                    <span>Edit</span>
                                                </button>

                                                <button
                                                    type="button"
                                                    :disabled="deletingId === item.db_id || isBulkDeleting"
                                                    class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-45"
                                                    @click="confirmDeleteTreatment(item)"
                                                >
                                                    <Trash2 class="h-3 w-3 shrink-0" aria-hidden="true" />
                                                    <span>Hapus</span>
                                                </button>
                                            </div>

                                            <input
                                                v-if="selectionMode"
                                                type="checkbox"
                                                :checked="typeof item.db_id === 'number' && selectedIds.includes(item.db_id)"
                                                :aria-label="`Pilih layanan ${item.title}`"
                                                class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-[#1b75bc]"
                                                @change="toggleRowSelection(item.db_id)"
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
                            <span class="font-bold text-[#0f2342]">{{ totalTreatments }}</span>
                            layanan
                        </p>

                        <nav aria-label="Navigasi halaman kelola layanan" class="flex items-center gap-1">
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
                    <Sparkles class="h-9 w-9 text-sky-300" aria-hidden="true" />
                    <p class="mt-2 text-sm font-bold text-[#0f2342]">
                        {{ searchQuery.trim() || categoryFilter !== 'all' ? 'Layanan tidak ditemukan' : 'Belum ada data layanan' }}
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-slate-400">
                        {{ searchQuery.trim() || categoryFilter !== 'all' ? 'Coba kata kunci atau kategori lain.' : 'Klik Tambah Layanan untuk membuat layanan pertama.' }}
                    </p>
                </div>
            </section>
        </div>

        <Modal :show="showFormModal" max-width="4xl" @close="closeFormModal">
            <form class="p-5 sm:p-6" novalidate @submit.prevent="submitTreatment">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h2 class="font-hero text-base font-bold text-[#0f2342]">
                            {{ editingTreatment ? `Edit Layanan: ${editingTreatment.title}` : 'Tambah Layanan Baru' }}
                        </h2>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            Perubahan gambar &amp; data layanan langsung tersinkron ke halaman Layanan dan Booking.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup formulir layanan"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                        @click="closeFormModal"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="mt-4 grid gap-5 lg:grid-cols-12">
                    <div class="space-y-3.5 lg:col-span-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700">
                                Gambar Layanan <span class="font-medium text-slate-400">(480 &times; 240 px, maks. 2 MB)</span>
                            </label>
                            <div
                                class="mt-1.5 flex aspect-[2/1] w-full items-center justify-center overflow-hidden rounded-lg"
                                :class="activeImagePreview ? 'border border-slate-200 bg-slate-50' : 'border-2 border-dashed border-sky-200 bg-sky-50/50'"
                            >
                                <img
                                    v-if="activeImagePreview"
                                    :src="activeImagePreview"
                                    alt="Preview gambar layanan"
                                    class="h-full w-full object-cover"
                                />
                                <div v-else class="text-center">
                                    <ImageIcon class="mx-auto h-7 w-7 text-sky-300" aria-hidden="true" />
                                    <p class="mt-1 text-[11px] font-semibold text-slate-400">Belum ada gambar</p>
                                </div>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <input
                                    ref="imageInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    @change="handleImageChange"
                                />
                                <button
                                    type="button"
                                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-md border border-sky-300 bg-sky-50 px-3 text-xs font-bold text-[#155f99] transition hover:bg-sky-100"
                                    @click="imageInput?.click()"
                                >
                                    <Upload class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>{{ activeImagePreview ? 'Ganti Gambar' : 'Pilih Gambar' }}</span>
                                </button>

                                <button
                                    v-if="activeImagePreview"
                                    type="button"
                                    class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-md border border-rose-200 bg-rose-50 px-3 text-xs font-bold text-rose-700 transition hover:bg-rose-100"
                                    @click="clearSelectedImage"
                                >
                                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>Hapus</span>
                                </button>
                            </div>
                            <InputError class="mt-1" :message="form.errors.image" />
                        </div>

                        <div>
                            <label for="treatment_title" class="block text-xs font-bold text-slate-700">
                                Nama Layanan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="treatment_title"
                                v-model="form.title"
                                type="text"
                                required
                                placeholder="Contoh: Baby Massage"
                                class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="form.errors.title" />
                        </div>

                        <div>
                            <label for="treatment_category_text" class="block text-xs font-bold text-slate-700">
                                Kategori <span class="text-rose-500">*</span>
                            </label>
                            <div class="mt-1 grid grid-cols-2 gap-2.5">
                                <div class="relative">
                                    <select
                                        id="treatment_category"
                                        :value="selectedCategoryPreset"
                                        aria-label="Pilih kategori dari daftar"
                                        class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        @change="onSelectCategoryPreset(($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="">-- Pilih / Manual --</option>
                                        <option v-for="option in categoryChoices" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                        aria-hidden="true"
                                    />
                                </div>

                                <input
                                    id="treatment_category_text"
                                    :value="categoryTextInput"
                                    type="text"
                                    required
                                    placeholder="Atau input manual..."
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    @input="onCategoryTextInput"
                                />
                            </div>
                            <InputError class="mt-1" :message="form.errors.category" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="treatment_price" class="block text-xs font-bold text-slate-700">
                                    Harga (Rp) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="treatment_price"
                                    :value="formattedPriceInput"
                                    type="text"
                                    inputmode="numeric"
                                    required
                                    placeholder="Contoh: 100.000"
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                    @input="onPriceInput"
                                />
                                <InputError class="mt-1" :message="form.errors.price_amount" />
                            </div>

                            <div>
                                <label for="treatment_duration" class="block text-xs font-bold text-slate-700">
                                    Durasi (Menit) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="treatment_duration"
                                    v-model.number="form.duration_minutes"
                                    type="number"
                                    min="5"
                                    step="5"
                                    required
                                    class="mt-1 h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                />
                                <InputError class="mt-1" :message="form.errors.duration_minutes" />
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs font-bold text-slate-700">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 accent-[#1b75bc]"
                            />
                            <span>Aktif (tampilkan di Layanan &amp; Booking)</span>
                        </label>
                    </div>

                    <div class="space-y-3.5 lg:col-span-7">
                        <div>
                            <label for="treatment_age_label" class="block text-xs font-bold text-slate-700">
                                Rentang Usia <span class="text-rose-500">*</span>
                            </label>
                            <div class="mt-1 grid gap-2.5 sm:grid-cols-2">
                                <div class="relative">
                                    <select
                                        id="treatment_age_preset"
                                        :value="selectedAgePreset"
                                        aria-label="Pilih rentang usia dari daftar"
                                        class="h-9 w-full appearance-none rounded-md border border-slate-300 bg-white pr-8 pl-2.5 text-xs font-semibold text-slate-700 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        @change="selectAgeOption(($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="">-- Pilih dari daftar / Manual --</option>
                                        <option
                                            v-for="optionLabel in ageOptionsList"
                                            :key="optionLabel"
                                            :value="optionLabel"
                                        >
                                            {{ optionLabel }}
                                        </option>
                                    </select>
                                    <ChevronDown
                                        class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-slate-500"
                                        aria-hidden="true"
                                    />
                                </div>

                                <input
                                    id="treatment_age_label"
                                    v-model="form.age_label"
                                    type="text"
                                    required
                                    placeholder="Atau input manual (mis. 0 - 6 Bulan)"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                                />
                            </div>
                            <InputError class="mt-1" :message="form.errors.age_label || form.errors.age_groups" />
                        </div>

                        <div>
                            <label for="treatment_description" class="block text-xs font-bold text-slate-700">
                                Deskripsi Layanan <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="treatment_description"
                                v-model="form.description"
                                rows="3"
                                required
                                placeholder="Jelaskan perawatan secara singkat..."
                                class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="form.errors.description" />
                        </div>

                        <div>
                            <label for="treatment_benefits" class="block text-xs font-bold text-slate-700">
                                Rincian / Manfaat Layanan <span class="text-rose-500">*</span>
                                <span class="font-medium text-slate-400">(Satu poin per baris)</span>
                            </label>
                            <textarea
                                id="treatment_benefits"
                                v-model="form.benefits_text"
                                rows="5"
                                required
                                placeholder="Membantu kualitas tidur bayi lebih nyenyak&#10;Melancarkan sirkulasi darah si kecil"
                                class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                            <InputError class="mt-1" :message="(form.errors as Record<string, string | undefined>).benefits" />
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50"
                        @click="closeFormModal"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-md bg-[#1b75bc] px-4 text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : editingTreatment ? 'Simpan Perubahan' : 'Simpan Layanan' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>

