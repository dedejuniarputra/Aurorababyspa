<script setup lang="ts">
import LayananIcon from '@/components/LayananIcon.vue';
import Modal from '@/components/Modal.vue';
import {
    filterTreatments,
    TREATMENT_AGE_OPTIONS,
    TREATMENT_CATEGORY_OPTIONS,
    TREATMENTS,
    type TreatmentAgeGroup,
    type TreatmentCategory,
    type TreatmentItem,
} from '@/lib/treatmentFilter';
import {
    CalendarCheck,
    Check,
    Clock,
    Eye,
    Image as ImageIcon,
    RotateCcw,
    Search,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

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
    filterTreatments(TREATMENTS, {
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
    <section id="layanan" class="layanan-backdrop scroll-mt-16 py-10 font-nunito sm:py-12 lg:py-14">
        <div class="mx-auto max-w-7xl px-5 sm:px-10 lg:px-14">
            <div class="mx-auto max-w-xl text-center">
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

            <div class="mt-6 rounded-2xl border border-sky-100/90 bg-white p-3 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:mt-7 sm:p-3.5">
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

                    <div class="grid grid-cols-2 gap-2.5 sm:col-span-7 sm:flex sm:items-center sm:gap-3">
                        <select
                            v-model="selectedCategory"
                            aria-label="Filter kategori layanan"
                            class="w-full rounded-xl border border-sky-100 bg-[#f8fbff] px-3 py-2 font-nunito text-xs font-semibold text-slate-700 transition focus:border-[#1b75bc] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 sm:py-2.5 sm:text-sm"
                        >
                            <option
                                v-for="option in TREATMENT_CATEGORY_OPTIONS"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <select
                            v-model="selectedAgeGroup"
                            aria-label="Filter umur anak"
                            class="w-full rounded-xl border border-sky-100 bg-[#f8fbff] px-3 py-2 font-nunito text-xs font-semibold text-slate-700 transition focus:border-[#1b75bc] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 sm:py-2.5 sm:text-sm"
                        >
                            <option
                                v-for="option in TREATMENT_AGE_OPTIONS"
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
                    Menampilkan {{ filteredTreatments.length }} dari {{ TREATMENTS.length }} layanan
                </p>
            </div>

            <div
                v-if="filteredTreatments.length > 0"
                class="mt-5 grid grid-cols-2 gap-3 sm:mt-6 sm:gap-5 lg:grid-cols-4 lg:gap-5 xl:gap-6"
            >
                <article
                    v-for="treatment in filteredTreatments"
                    :key="treatment.id"
                    class="flex flex-col overflow-hidden rounded-xl border border-sky-100/90 bg-white shadow-[0_6px_18px_-6px_rgba(27,117,188,0.12)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_-6px_rgba(27,117,188,0.18)] sm:rounded-2xl"
                >
                    <div class="p-2 pb-0 sm:p-3 sm:pb-0">
                        <button
                            type="button"
                            class="group/photo relative block h-24 w-full overflow-hidden rounded-lg border-2 border-dashed border-sky-200/90 bg-sky-50/55 text-center transition focus:outline-none focus:ring-2 focus:ring-sky-300 sm:h-32 sm:rounded-xl xl:h-36"
                            :aria-label="`Lihat detail layanan ${treatment.title}`"
                            @click="selectedTreatment = treatment"
                        >
                            <div
                                class="flex h-full w-full flex-col items-center justify-center p-2 transition duration-300 group-hover/photo:scale-105 group-hover/photo:blur-[2px] group-focus-visible/photo:blur-[2px] sm:p-3"
                            >
                                <ImageIcon class="h-6 w-6 text-sky-300 sm:h-7 sm:w-7" aria-hidden="true" />
                                <p class="mt-1 font-nunito text-[10px] font-semibold text-slate-400 sm:text-[11px]">
                                    480 &times; 240 px
                                </p>
                            </div>

                            <div
                                class="absolute inset-0 flex items-center justify-center bg-[#0f2342]/20 opacity-0 backdrop-blur-[3px] transition duration-300 group-hover/photo:opacity-100 group-focus-visible/photo:opacity-100 group-active/photo:opacity-100"
                            >
                                <span
                                    class="inline-flex items-center gap-1 rounded-lg bg-white/95 px-2.5 py-1.5 font-nunito text-[11px] font-bold text-[#0b5d94] shadow-md shadow-slate-900/15 sm:gap-1.5 sm:rounded-xl sm:px-3.5 sm:py-2 sm:text-xs"
                                >
                                    <Eye class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                    <span>Lihat Detail</span>
                                </span>
                            </div>
                        </button>
                    </div>

                    <div class="flex flex-1 flex-col justify-between p-3 sm:p-4">
                        <div>
                            <p class="mb-1 flex flex-wrap items-center gap-x-1.5 font-nunito text-[10px] font-bold uppercase tracking-wide text-[#1b75bc] sm:text-[11px]">
                                <span>{{ treatment.categoryLabel }}</span>
                                <span aria-hidden="true" class="text-slate-300">&bull;</span>
                                <span class="text-[#c94270]">{{ treatment.ageLabel }}</span>
                            </p>
                            <h3 class="font-heading text-[15px] font-semibold leading-snug text-[#0f2342] sm:text-[17px] xl:text-[18px]">
                                {{ treatment.title }}
                            </h3>
                            <p class="mt-1 line-clamp-2 font-nunito text-xs leading-relaxed text-slate-500 sm:mt-1.5 sm:line-clamp-3 sm:text-[13px] xl:text-sm">
                                {{ treatment.description }}
                            </p>
                        </div>

                        <div class="mt-3 flex flex-col items-stretch gap-2.5 border-t border-slate-100 pt-2.5 sm:mt-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-2 sm:pt-3">
                            <div class="flex flex-wrap items-baseline gap-x-1 leading-tight sm:block">
                                <p class="font-heading text-[15px] font-semibold text-[#1b75bc] sm:text-base xl:text-lg">
                                    {{ treatment.price }}
                                </p>
                                <p class="font-nunito text-[10px] font-semibold text-slate-400 sm:mt-0.5 sm:text-[11px]">
                                    / pertemuan
                                </p>
                            </div>

                            <button
                                type="button"
                                class="inline-flex w-full shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#e25d88] px-3 py-2 font-nunito text-xs font-bold text-white shadow-sm shadow-rose-900/10 transition duration-200 hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:w-auto sm:rounded-xl sm:px-3 sm:py-2 xl:px-4 xl:py-2.5 xl:text-[13px]"
                            >
                                <CalendarCheck class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                <span>Booking</span>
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
            <div v-if="selectedTreatment" class="p-5 font-nunito sm:p-6">
                <div class="relative mb-4 flex h-40 w-full flex-col items-center justify-center rounded-xl border-2 border-dashed border-sky-200/90 bg-sky-50/45 p-4 text-center sm:h-44">
                    <ImageIcon class="h-8 w-8 text-sky-300" aria-hidden="true" />
                    <p class="mt-1 font-nunito text-xs font-semibold text-slate-400">
                        480 &times; 240 px
                    </p>
                    <button
                        type="button"
                        aria-label="Tutup detail layanan"
                        class="absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/90 text-slate-500 shadow-sm transition hover:bg-white hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-300"
                        @click="selectedTreatment = null"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-[#c94270]">
                        {{ selectedTreatment.categoryLabel }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                        {{ selectedTreatment.ageLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-[#0b5d94]">
                        <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Estimasi {{ selectedTreatment.duration }}</span>
                    </span>
                </div>

                <h3 class="mt-3 font-heading text-xl font-semibold text-[#0f2342] sm:text-2xl">
                    {{ selectedTreatment.title }}
                </h3>
                <p class="mt-2 font-nunito text-sm leading-relaxed text-slate-600">
                    {{ selectedTreatment.description }}
                </p>

                <ul class="mt-4 space-y-2 rounded-xl bg-slate-50/80 p-3.5">
                    <li
                        v-for="benefit in selectedTreatment.benefits"
                        :key="benefit"
                        class="flex items-start gap-2 text-[13px] text-slate-600"
                    >
                        <Check class="mt-0.5 h-4 w-4 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                        <span>{{ benefit }}</span>
                    </li>
                </ul>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <div class="leading-tight">
                        <p class="font-heading text-xl font-semibold text-[#1b75bc]">
                            {{ selectedTreatment.price }}
                        </p>
                        <p class="mt-0.5 font-nunito text-xs font-semibold text-slate-400">
                            / pertemuan
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 font-nunito text-xs font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-200 sm:text-sm"
                            @click="selectedTreatment = null"
                        >
                            Tutup
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#e25d88] px-4 py-2.5 font-nunito text-xs font-bold text-white shadow-sm shadow-rose-900/10 transition duration-200 hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 sm:text-sm"
                        >
                            <CalendarCheck class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Booking</span>
                        </button>
                    </div>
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

