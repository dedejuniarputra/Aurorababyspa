<script setup lang="ts">
import KaryawanLayout from '@/layouts/KaryawanLayout.vue';
import { formatIndonesianDate, formatRupiah } from '@/lib/dateFormat';
import { Head } from '@inertiajs/vue3';
import { Banknote, CheckCircle2, Clock, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface CommissionItem {
    id: number;
    booking_code: string | null;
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
        commissions?: CommissionItem[];
        summary?: {
            total: number;
            paid: number;
            pending: number;
            count: number;
        };
    }>(),
    {
        commissions: () => [],
        summary: () => ({ total: 0, paid: 0, pending: 0, count: 0 }),
    },
);

const statusFilter = ref<'all' | 'pending' | 'paid'>('all');

const filteredCommissions = computed(() => {
    if (statusFilter.value === 'all') return props.commissions;
    return props.commissions.filter((item) => item.status === statusFilter.value);
});
</script>

<template>
    <Head title="Pendapatan Karyawan" />

    <KaryawanLayout title="Pendapatan">
        <div class="space-y-4">
            <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-[#1b75bc] to-[#0e5a96] p-4 text-white shadow-sm sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-sky-100">
                            Total Pendapatan Komisi
                        </p>
                        <p class="mt-1 font-hero text-2xl font-extrabold text-white">
                            {{ formatRupiah(summary.total) }}
                        </p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15">
                        <Wallet class="h-5 w-5 text-[#fde68a]" aria-hidden="true" />
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl bg-black/15 px-3 py-2.5 ring-1 ring-white/15">
                        <p class="text-[10.5px] font-bold uppercase text-emerald-200">Sudah Dibayar</p>
                        <p class="mt-0.5 font-hero text-sm font-extrabold text-white">
                            {{ formatRupiah(summary.paid) }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-black/15 px-3 py-2.5 ring-1 ring-white/15">
                        <p class="text-[10.5px] font-bold uppercase text-amber-200">Pending</p>
                        <p class="mt-0.5 font-hero text-sm font-extrabold text-white">
                            {{ formatRupiah(summary.pending) }}
                        </p>
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="h-9 flex-1 cursor-pointer rounded-xl border text-xs font-bold transition"
                    :class="statusFilter === 'all' ? 'border-[#1b75bc] bg-[#1b75bc] text-white' : 'border-slate-200 bg-white text-slate-600'"
                    @click="statusFilter = 'all'"
                >
                    Semua ({{ commissions.length }})
                </button>
                <button
                    type="button"
                    class="h-9 flex-1 cursor-pointer rounded-xl border text-xs font-bold transition"
                    :class="statusFilter === 'paid' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-600'"
                    @click="statusFilter = 'paid'"
                >
                    Dibayar
                </button>
                <button
                    type="button"
                    class="h-9 flex-1 cursor-pointer rounded-xl border text-xs font-bold transition"
                    :class="statusFilter === 'pending' ? 'border-amber-500 bg-amber-500 text-white' : 'border-slate-200 bg-white text-slate-600'"
                    @click="statusFilter = 'pending'"
                >
                    Pending
                </button>
            </div>

            <div v-if="filteredCommissions.length > 0" class="space-y-3">
                <article
                    v-for="item in filteredCommissions"
                    :key="item.id"
                    class="rounded-2xl border border-sky-100 bg-white p-4 shadow-xs"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[#0f2342]">
                                {{ item.service_name }}
                            </p>
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-500">
                                {{ formatIndonesianDate(item.commission_date, '-') }}
                                <span v-if="item.booking_code" class="ml-1 font-bold text-[#155f99]">
                                    &bull; {{ item.booking_code }}
                                </span>
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-lg border px-2 py-0.5 text-[11px] font-extrabold"
                            :class="
                                item.status === 'paid'
                                    ? 'border-emerald-300 bg-emerald-50 text-emerald-700'
                                    : 'border-amber-300 bg-amber-50 text-amber-800'
                            "
                        >
                            <CheckCircle2 v-if="item.status === 'paid'" class="h-3 w-3" aria-hidden="true" />
                            <Clock v-else class="h-3 w-3" aria-hidden="true" />
                            <span>{{ item.status === 'paid' ? 'Dibayar' : 'Pending' }}</span>
                        </span>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs">
                        <span class="font-medium text-slate-500">
                            Layanan {{ formatRupiah(item.service_amount) }} ({{ item.commission_rate }}%)
                        </span>
                        <span class="font-hero text-sm font-extrabold text-emerald-700">
                            +{{ formatRupiah(item.commission_amount) }}
                        </span>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-2xl border border-dashed border-sky-200 bg-white px-4 py-10 text-center">
                <Banknote class="mx-auto h-9 w-9 text-sky-300" aria-hidden="true" />
                <p class="mt-2 text-sm font-bold text-[#0f2342]">Belum ada data pendapatan</p>
                <p class="mt-0.5 text-xs font-medium text-slate-400">
                    Catatan komisi dari layanan Anda akan muncul di halaman ini.
                </p>
            </div>
        </div>
    </KaryawanLayout>
</template>

