<script setup lang="ts">
import { formatChildAge, formatIndonesianDate } from '@/lib/dateFormat';
import { Cake, Calendar, User } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        name?: string | null;
        birthDate?: string | null;
        gender?: string | null;
        showDetails?: boolean;
    }>(),
    {
        name: null,
        birthDate: null,
        gender: null,
        showDetails: true,
    },
);

const formatGenderLabel = (gender?: string | null): string => {
    if (!gender) return '-';
    if (gender === 'Laki') return 'Laki - laki';
    return gender;
};
</script>

<template>
    <p class="font-bold text-[#0f2342]">
        {{ name || '-' }}
    </p>
    <div v-if="showDetails" class="mt-1 space-y-1">
        <p class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-600">
            <Calendar class="h-3 w-3 shrink-0 text-sky-600" :stroke-width="2.2" aria-hidden="true" />
            <span>{{ formatIndonesianDate(birthDate, '-') }}</span>
        </p>
        <p class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-600">
            <Cake class="h-3 w-3 shrink-0 text-amber-500" :stroke-width="2.2" aria-hidden="true" />
            <span>{{ formatChildAge(birthDate, { emptyLabel: '-' }) }}</span>
        </p>
        <p class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
            <svg
                v-if="gender === 'Laki'"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="h-3 w-3 shrink-0 text-[#1b75bc]"
                aria-hidden="true"
            >
                <circle cx="10" cy="14" r="5" />
                <path d="M14 10l6-6" />
                <path d="M15 4h5v5" />
            </svg>
            <svg
                v-else-if="gender === 'Perempuan'"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="h-3 w-3 shrink-0 text-rose-500"
                aria-hidden="true"
            >
                <circle cx="12" cy="9" r="5" />
                <path d="M12 14v7" />
                <path d="M9 18h6" />
            </svg>
            <User v-else class="h-3 w-3 shrink-0 text-slate-400" :stroke-width="2.2" aria-hidden="true" />
            <span>{{ formatGenderLabel(gender) }}</span>
        </p>
    </div>
</template>

