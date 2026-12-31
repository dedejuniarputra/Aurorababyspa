<script setup lang="ts">
import KaryawanLayout from '@/layouts/KaryawanLayout.vue';
import { formatIndonesianDate, formatIndonesianWeekday, toLocalIsoDate } from '@/lib/dateFormat';
import { Head } from '@inertiajs/vue3';
import { Baby, CalendarDays, Clock, Phone, User } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface ScheduleBookingItem {
    id: number;
    booking_code: string;
    visit_date: string | null;
    visit_time: string;
    customer_name: string;
    child_name: string;
    phone: string;
    treatment_label: string;
    notes?: string | null;
}

const props = withDefaults(
    defineProps<{
        schedules?: ScheduleBookingItem[];
        bookingSchedule?: {
            range_label: string;
            date_overrides?: Record<string, { closed: boolean; disabled_hours: number[] }>;
        };
    }>(),
    {
        schedules: () => [],
        bookingSchedule: () => ({ range_label: '09:00 - 20:00', date_overrides: {} }),
    },
);

const todayIso = toLocalIsoDate(new Date());
const selectedDate = ref(todayIso);
const showAllUpcoming = ref(true);

const isSelectedDateClosed = computed(() =>
    Boolean(selectedDate.value && props.bookingSchedule.date_overrides?.[selectedDate.value]?.closed),
);

const filteredSchedules = computed(() => {
    if (showAllUpcoming.value) return props.schedules;
    return props.schedules.filter((item) => item.visit_date === selectedDate.value);
});
</script>

<template>
    <Head title="Jadwal Karyawan" />

    <KaryawanLayout title="Jadwal">
        <div class="space-y-4">
            <div class="rounded-2xl border border-sky-100 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-[#1b75bc]">
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <div>
                            <h1 class="font-hero text-base font-bold text-[#0f2342]">Jadwal Layanan</h1>
                            <p class="text-[11px] font-medium text-slate-500">
                                Jam operasional: {{ bookingSchedule.range_label }}
                            </p>
                        </div>
                    </div>

                    <span class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-extrabold text-[#155f99]">
                        {{ filteredSchedules.length }} jadwal
                    </span>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="h-9 cursor-pointer rounded-xl border px-3 text-xs font-bold transition"
                        :class="showAllUpcoming ? 'border-[#1b75bc] bg-[#1b75bc] text-white' : 'border-slate-200 bg-white text-slate-600'"
                        @click="showAllUpcoming = true"
                    >
                        Semua Mendatang
                    </button>
                    <button
                        type="button"
                        class="h-9 cursor-pointer rounded-xl border px-3 text-xs font-bold transition"
                        :class="!showAllUpcoming ? 'border-[#1b75bc] bg-[#1b75bc] text-white' : 'border-slate-200 bg-white text-slate-600'"
                        @click="showAllUpcoming = false"
                    >
                        Per Tanggal
                    </button>
                    <input
                        v-if="!showAllUpcoming"
                        v-model="selectedDate"
                        type="date"
                        class="h-9 flex-1 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none"
                    />
                </div>

                <div
                    v-if="!showAllUpcoming && isSelectedDateClosed"
                    class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700"
                >
                    Tanggal ini sedang ditandai <strong>Libur / Tutup Seharian</strong>.
                </div>
            </div>

            <div v-if="filteredSchedules.length > 0" class="space-y-3">
                <article
                    v-for="item in filteredSchedules"
                    :key="item.id"
                    class="rounded-2xl border border-sky-100 bg-white p-4 shadow-xs"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-hero text-xs font-extrabold tracking-wide text-[#155f99]">
                                {{ item.booking_code }}
                            </span>
                            <p class="mt-0.5 text-xs font-bold text-emerald-700">
                                {{ formatIndonesianWeekday(item.visit_date) }}, {{ formatIndonesianDate(item.visit_date, '-') }}
                            </p>
                        </div>

                        <span class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-extrabold text-[#155f99]">
                            <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ item.visit_time }} WIB</span>
                        </span>
                    </div>

                    <div class="mt-3 rounded-xl bg-slate-50/80 p-3">
                        <p class="text-xs font-bold text-[#0f2342]">
                            {{ item.treatment_label }}
                        </p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-1">
                                <User class="h-3.5 w-3.5 text-[#1b75bc]" aria-hidden="true" />
                                {{ item.customer_name }}
                            </span>
                            <span v-if="item.child_name !== '-'" class="inline-flex items-center gap-1 text-[#c94270]">
                                <Baby class="h-3.5 w-3.5" aria-hidden="true" />
                                {{ item.child_name }}
                            </span>
                            <span v-if="item.phone !== '-'" class="inline-flex items-center gap-1 text-emerald-700">
                                <Phone class="h-3.5 w-3.5" aria-hidden="true" />
                                {{ item.phone }}
                            </span>
                        </div>
                        <p v-if="item.notes" class="mt-1.5 text-[11px] font-medium text-slate-500">
                            Catatan: {{ item.notes }}
                        </p>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-2xl border border-dashed border-sky-200 bg-white px-4 py-10 text-center">
                <CalendarDays class="mx-auto h-9 w-9 text-sky-300" aria-hidden="true" />
                <p class="mt-2 text-sm font-bold text-[#0f2342]">Belum ada jadwal aktif</p>
                <p class="mt-0.5 text-xs font-medium text-slate-400">
                    Jadwal pelanggan berstatus Setuju akan tampil di sini.
                </p>
            </div>
        </div>
    </KaryawanLayout>
</template>

