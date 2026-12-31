<script setup lang="ts">
import type { TreatmentItem } from '@/lib/treatmentFilter';
import { Baby, Banknote, Check, Heart, Sprout } from 'lucide-vue-next';

defineProps<{
    treatment: TreatmentItem;
    selected: boolean;
}>();

defineEmits<{
    toggle: [id: string];
}>();
</script>

<template>
    <button
        type="button"
        class="w-full cursor-pointer overflow-hidden rounded-2xl border bg-white text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
        :class="
            selected
                ? 'border-[#1b75bc] ring-1 ring-[#1b75bc]/20 shadow-[0_4px_14px_-4px_rgba(27,117,188,0.14)]'
                : 'border-slate-200/90 hover:border-sky-200'
        "
        @click="$emit('toggle', treatment.id)"
    >
        <div class="flex items-stretch">
            <div
                aria-hidden="true"
                class="flex w-20 shrink-0 items-center justify-center overflow-hidden border-r border-slate-100 bg-slate-100/90 text-slate-400 sm:w-24"
            >
                <img
                    v-if="treatment.image_url"
                    :src="treatment.image_url"
                    :alt="treatment.title"
                    class="h-full w-full object-cover"
                />
                <Sprout v-else class="h-7 w-7" />
            </div>

            <div class="min-w-0 flex-1 p-2.5 sm:p-3.5">
                <h4 class="truncate font-hero text-[13.5px] font-bold text-[#0f2342] sm:text-[15px]">
                    {{ treatment.title }}
                </h4>
                <p class="mt-0.5 line-clamp-2 text-[11.5px] leading-snug text-slate-500 sm:text-xs sm:leading-relaxed">
                    {{ treatment.description }}
                </p>

                <div class="mt-2 flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-1.5 whitespace-nowrap text-[11px] sm:text-xs">
                        <span class="inline-flex shrink-0 items-center gap-1 font-bold text-[#e25d88]">
                            <Banknote class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ treatment.price }}</span>
                        </span>
                        <span class="shrink-0 text-slate-300" aria-hidden="true">&bull;</span>
                        <span class="inline-flex min-w-0 items-center gap-1 font-semibold text-[#1b75bc]">
                            <component
                                :is="treatment.category === 'mom' ? Heart : Baby"
                                class="h-3.5 w-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{ treatment.ageLabel }}</span>
                        </span>
                    </div>

                    <span
                        aria-hidden="true"
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full transition"
                        :class="
                            selected
                                ? 'bg-[#1b75bc] text-white'
                                : 'border border-slate-200 bg-white text-transparent'
                        "
                    >
                        <Check class="h-3.5 w-3.5 stroke-[2.75]" />
                    </span>
                </div>
            </div>
        </div>
    </button>
</template>

