<script setup lang="ts">
import LayananIcon from '@/components/LayananIcon.vue';
import Modal from '@/components/Modal.vue';
import { Link } from '@inertiajs/vue3';
import {
    filterTreatments,
    getTreatmentAgeOptions,
    getTreatmentCategoryOptions,
    TREATMENTS,
    type TreatmentAgeGroup,
    type TreatmentCategory,
    type TreatmentItem,
} from '@/lib/treatmentFilter';
import {
    Baby,
    Banknote,
    CalendarCheck,
    Check,
    Clock,
    Eye,
    Heart,
    Image as ImageIcon,
    RotateCcw,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        embedded?: boolean;
        treatments?: TreatmentItem[];
    }>(),
    {
        embedded: false,
        treatments: undefined,
    },
);

const catalog = computed<TreatmentItem[]>(() => (props.treatments?.length ? props.treatments : TREATMENTS));
const categoryFilterOptions = computed(() => getTreatmentCategoryOptions(catalog.value));
const ageFilterOptions = computed(() => getTreatmentAgeOptions(catalog.value));

const searchQuery = ref('');
const selectedCategory = ref<TreatmentCategory>('all');
const selectedAgeGroup = ref<TreatmentAgeGroup>('all');

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        selectedCategory.value !== 'all' ||
        selectedAgeGroup.value !== 'all',
);

const filteredTreatments = computed(() =>
    filterTreatments(catalog.value, {
        search: searchQuery.value,
        category: selectedCategory.value,
        ageGroup: selectedAgeGroup.value,
    }),
);

const resetTreatmentFilters = () => {
    searchQuery.value = '';
    selectedCategory.value = 'all';
    selectedAgeGroup.value = 'all';
};

const selectedTreatment = ref<TreatmentItem | null>(null);
</script>

<template>
    <section
        :id="embedded ? undefined : 'layanan'"
        :class="embedded ? 'font-nunito' : 'layanan-backdrop scroll-mt-16 py-10 font-nunito sm:py-12 lg:py-14'"
    >
        <div :class="embedded ? '' : 'mx-auto max-w-7xl px-4 sm:px-10 lg:px-14'">
            <div v-if="!embedded" data-gsap="layanan-header" class="mx-auto max-w-xl text-center">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#c94270]"
                >
                    <LayananIcon class="h-3.5 w-3.5" aria-hidden="true" />
                    Layanan Treatment
                </span>
                <h2
                    class="mt-3 font-heading text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl lg:text-4xl"
                >
                    Pilihan <span class="text-[#1b75bc]">Layanan Terbaik</span> Kami
                </h2>
                <p class="mt-2 font-nunito text-sm leading-relaxed text-slate-500 sm:text-base">
                    Berbagai perawatan lembut dan nyaman untuk si kecil hingga Bunda,
                    ditangani langsung oleh terapis bersertifikat.
                </p>
            </div>

            <div
                data-gsap="layanan-filter"
                class="rounded-2xl border border-sky-100/90 bg-white p-3 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-3.5"
                :class="embedded ? '' : 'mt-6 sm:mt-7'"
            >
                <div class="grid gap-2.5 sm:grid-cols-12 sm:items-center sm:gap-3">
                    <div class="relative sm:col-span-5">
                        <Search
                            class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                            aria-hidden="true"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            aria-label="Cari nama layanan"
                            placeholder="Cari nama layanan..."
                            class="w-full rounded-xl border border-sky-100 bg-[#f8fbff] py-2 pl-10 pr-9 font-nunito text-xs font-medium text-slate-700 placeholder:text-slate-400 transition focus:border-[#1b75bc] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 sm:py-2.5 sm:text-sm"
                        />
                        <button
                            v-if="searchQuery.trim().length > 0"
                            type="button"
                            aria-label="Hapus kata kunci pencarian"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none"
                            @click="searchQuery = ''"
                        >
                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:col-span-7 sm:flex sm:items-center sm:gap-3">
                        <select
                            v-model="selectedCategory"
                            aria-label="Filter kategori layanan"
                            class="w-full rounded-xl border border-sky-100 bg-[#f8fbff] py-2 pl-2.5 pr-7 font-nunito text-[11px] font-semibold text-slate-700 transition focus:border-[#1b75bc] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 sm:py-2.5 sm:pl-3 sm:pr-9 sm:text-sm"
                        >
                            <option
                                v-for="option in categoryFilterOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <select
                            v-model="selectedAgeGroup"
                            aria-label="Filter umur anak"
                            class="w-full rounded-xl border border-sky-100 bg-[#f8fbff] py-2 pl-2.5 pr-7 font-nunito text-[11px] font-semibold text-slate-700 transition focus:border-[#1b75bc] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 sm:py-2.5 sm:pl-3 sm:pr-9 sm:text-sm"
                        >
                            <option
                                v-for="option in ageFilterOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="col-span-2 inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/60 px-3.5 py-2 font-nunito text-xs font-bold text-[#c94270] transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-200 sm:col-span-1 sm:py-2.5 sm:text-sm"
                            @click="resetTreatmentFilters"
                        >
                            <RotateCcw class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <p
                    v-if="hasActiveFilters"
                    class="mt-2 font-nunito text-xs font-semibold text-slate-500"
                >
                    Menampilkan {{ filteredTreatments.length }} dari {{ catalog.length }} layanan
                </p>
            </div>

            <div
                v-if="filteredTreatments.length > 0"
                :class="
                    embedded
                        ? 'mt-5 grid grid-cols-2 gap-2 sm:mt-6 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4 xl:gap-5'
                        : 'mt-5 grid grid-cols-2 gap-2 sm:mt-6 sm:gap-5 lg:grid-cols-4 lg:gap-5 xl:gap-6'
                "
            >
                <article
                    v-for="treatment in filteredTreatments"
                    :key="treatment.id"
                    data-gsap="layanan-card"
                    class="flex flex-col overflow-hidden rounded-xl border border-sky-100/90 bg-white shadow-[0_6px_18px_-6px_rgba(27,117,188,0.12)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_-6px_rgba(27,117,188,0.18)] sm:rounded-2xl"
                >
                    <div class="p-2 pb-0 sm:p-3 sm:pb-0">
                        <div
                            class="flex h-24 w-full flex-col items-center justify-center overflow-hidden rounded-lg sm:h-32 sm:rounded-xl xl:h-36"
                            :class="treatment.image_url ? 'border border-sky-100 bg-sky-50/40' : 'border-2 border-dashed border-sky-200/90 bg-sky-50/55 p-2 text-center sm:p-3'"
                        >
                            <img
                                v-if="treatment.image_url"
                                :src="treatment.image_url"
                                :alt="treatment.title"
                                class="h-full w-full object-cover"
                            />
                            <template v-else>
                                <ImageIcon class="h-6 w-6 text-sky-300 sm:h-7 sm:w-7" aria-hidden="true" />
                                <p class="mt-1 font-nunito text-[10px] font-semibold text-slate-400 sm:text-[11px]">
                                    480 &times; 240 px
                                </p>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col justify-between p-2 sm:p-4">
                        <div>
                            <div class="flex items-start justify-between gap-1.5 sm:gap-2">
                                <h3 class="min-w-0 font-heading text-[11px] font-semibold leading-snug text-[#0f2342] sm:text-[15px] xl:text-[16px]">
                                    {{ treatment.title }}
                                </h3>
                                <span class="mt-0.5 inline-flex shrink-0 items-center gap-0.5 whitespace-nowrap rounded-full bg-sky-50 px-1.5 py-0.5 font-nunito text-[8px] font-bold text-[#0277b6] sm:gap-1 sm:px-2 sm:py-0.5 sm:text-[10px] xl:text-[10.5px]">
                                    <component
                                        :is="treatment.category === 'mom' ? Heart : Baby"
                                        class="h-2.5 w-2.5 shrink-0 sm:h-3 sm:w-3"
                                        aria-hidden="true"
                                    />
                                    <span>{{ treatment.ageLabel }}</span>
                                </span>
                            </div>
                            <p class="mt-1.5 line-clamp-3 font-nunito text-[10px] leading-relaxed text-slate-500 sm:mt-2 sm:text-[13px] xl:text-sm">
                                {{ treatment.description }}
                            </p>
                        </div>

                        <div class="mt-2.5 flex flex-col gap-2 border-t border-slate-100 pt-2 sm:mt-3.5 sm:gap-2.5 sm:pt-3">
                            <div class="flex flex-wrap items-baseline gap-x-1 leading-tight">
                                <p class="whitespace-nowrap font-heading text-xs font-semibold text-emerald-600 sm:text-base xl:text-lg">
                                    {{ treatment.price }}
                                </p>
                                <p class="whitespace-nowrap font-nunito text-[9.5px] font-semibold text-slate-400 sm:text-[11px]">
                                    / pertemuan
                                </p>
                            </div>

                            <button
                                type="button"
                                class="inline-flex w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-[#e25d88] px-2.5 py-1.5 font-nunito text-[10.5px] font-bold text-white shadow-sm shadow-rose-900/10 transition duration-200 hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:rounded-xl sm:px-3.5 sm:py-2 sm:text-xs xl:py-2.5 xl:text-[13px]"
                                @click="selectedTreatment = treatment"
                            >
                                <Eye class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" aria-hidden="true" />
                                <span>Lihat Layanan</span>
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="mt-6 rounded-2xl border-2 border-dashed border-sky-200/80 bg-sky-50/40 px-5 py-10 text-center sm:mt-8"
            >
                <Search class="mx-auto h-8 w-8 text-sky-300" aria-hidden="true" />
                <h3 class="mt-3 font-heading text-lg font-semibold text-[#0f2342]">
                    Layanan Tidak Ditemukan
                </h3>
                <p class="mt-1 font-nunito text-sm text-slate-500">
                    Coba ubah kata kunci pencarian, kategori layanan, atau rentang umur anak.
                </p>
                <button
                    type="button"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#1b75bc] px-4 py-2 font-nunito text-xs font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus:ring-2 focus:ring-sky-300 sm:text-sm"
                    @click="resetTreatmentFilters"
                >
                    <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Reset Filter</span>
                </button>
            </div>
        </div>

        <Modal :show="Boolean(selectedTreatment)" max-width="lg" @close="selectedTreatment = null">
            <div v-if="selectedTreatment" class="p-4 font-nunito sm:p-5">
                <div
                    class="relative mb-3.5 flex h-36 w-full flex-col items-center justify-center overflow-hidden rounded-xl sm:mb-4 sm:h-44"
                    :class="selectedTreatment.image_url ? 'border border-sky-100 bg-sky-50/40' : 'border-2 border-dashed border-sky-200/90 bg-sky-50/45 p-4 text-center'"
                >
                    <img
                        v-if="selectedTreatment.image_url"
                        :src="selectedTreatment.image_url"
                        :alt="selectedTreatment.title"
                        class="h-full w-full object-cover"
                    />
                    <template v-else>
                        <ImageIcon class="h-8 w-8 text-sky-300" aria-hidden="true" />
                        <p class="mt-1 font-nunito text-xs font-semibold text-slate-400">
                            480 &times; 240 px
                        </p>
                    </template>
                    <button
                        type="button"
                        aria-label="Tutup detail layanan"
                        class="absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/90 text-slate-500 shadow-sm transition hover:bg-white hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-300"
                        @click="selectedTreatment = null"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-heading text-lg font-semibold leading-snug text-[#0f2342] sm:text-2xl">
                        {{ selectedTreatment.title }}
                    </h3>

                    <p class="inline-flex shrink-0 items-center justify-end gap-1 font-heading text-base font-semibold leading-snug text-emerald-600 sm:gap-1.5 sm:text-xl">
                        <Banknote class="h-4 w-4 shrink-0 sm:h-5 sm:w-5" aria-hidden="true" />
                        <span>{{ selectedTreatment.price }}</span>
                    </p>
                </div>

                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10.5px] font-bold text-[#c94270] sm:gap-1.5 sm:px-3 sm:py-1 sm:text-xs">
                            <Clock class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" aria-hidden="true" />
                            <span>Durasi: {{ selectedTreatment.duration }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10.5px] font-bold text-[#0277b6] sm:gap-1.5 sm:px-3 sm:py-1 sm:text-xs">
                            <component
                                :is="selectedTreatment.category === 'mom' ? Heart : Baby"
                                class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5"
                                aria-hidden="true"
                            />
                            <span>Usia: {{ selectedTreatment.ageLabel }}</span>
                        </span>
                    </div>

                    <p class="shrink-0 font-nunito text-[10.5px] font-semibold text-slate-400 sm:text-xs">
                        / pertemuan
                    </p>
                </div>

                <div class="mt-3.5 border-t border-slate-100 pt-3">
                    <h4 class="font-heading text-sm font-semibold text-[#0f2342]">
                        Deskripsi Treatment
                    </h4>
                    <p class="mt-1 font-nunito text-[13px] leading-relaxed text-slate-600 sm:text-sm">
                        {{ selectedTreatment.description }}
                    </p>
                </div>

                <div class="mt-3.5 rounded-xl border border-sky-100/80 bg-[#f8fbff] p-3.5 sm:p-4">
                    <h4 class="font-heading text-sm font-semibold text-[#0f2342]">
                        Rincian Layanan
                    </h4>
                    <ul class="mt-2 space-y-2">
                        <li
                            v-for="benefit in selectedTreatment.benefits"
                            :key="benefit"
                            class="flex items-start gap-2 font-nunito text-[13px] leading-snug text-slate-600 sm:gap-2.5 sm:text-[13.5px] sm:leading-relaxed"
                        >
                            <span
                                class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-sky-100/90 text-[#1b75bc] sm:h-5 sm:w-5"
                                aria-hidden="true"
                            >
                                <Check class="h-2.5 w-2.5 sm:h-3 sm:w-3" />
                            </span>
                            <span>{{ benefit }}</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-4 grid grid-cols-5 gap-2.5 border-t border-slate-100 pt-3.5">
                    <button
                        type="button"
                        class="col-span-2 inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 font-nunito text-xs font-bold text-slate-600 transition hover:border-sky-200 hover:bg-sky-50/40 focus:border-sky-300 focus:outline-none focus:ring-2 focus:ring-sky-200 active:border-sky-300 active:ring-2 active:ring-sky-200 sm:text-sm"
                        @click="selectedTreatment = null"
                    >
                        Tutup
                    </button>
                    <Link
                        :href="route('user.booking', { treatment: selectedTreatment.id })"
                        class="col-span-3 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#e25d88] px-4 py-2.5 font-nunito text-xs font-bold text-white shadow-sm shadow-rose-900/10 transition duration-200 hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:text-sm"
                        @click="selectedTreatment = null"
                    >
                        <CalendarCheck class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Pesan Layanan</span>
                    </Link>
                </div>
            </div>
        </Modal>
    </section>
</template>

<style scoped>
.layanan-backdrop {
    background: linear-gradient(
        180deg,
        #ffffff 0%,
        #eef6fd 10%,
        #f3f8fe 100%
    );
}
</style>

