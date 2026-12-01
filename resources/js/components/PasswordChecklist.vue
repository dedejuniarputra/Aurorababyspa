<script setup lang="ts">
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        password: string;
        show?: boolean;
    }>(),
    {
        show: true,
    },
);

const items = computed(() => [
    {
        key: 'length',
        label: 'Mengandung 8 huruf (20 max)',
        met: props.password.length >= 8 && props.password.length <= 20,
    },
    { key: 'number', label: 'Mengandung 1 digit angka', met: /\d/.test(props.password) },
    {
        key: 'special',
        label: 'Mengandung 1 spesial character (.,#$!)',
        met: /[^a-zA-Z0-9\s]/.test(props.password),
    },
]);
</script>

<template>
    <Transition name="checklist-fade">
        <ul v-if="show" class="mt-2.5 space-y-1.5" aria-live="polite">
            <li
                v-for="item in items"
                :key="item.key"
                class="flex items-center gap-2 text-xs transition-colors duration-200"
                :class="item.met ? 'font-medium text-sky-700' : 'text-slate-500'"
            >
                <span
                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border transition-all duration-200"
                    :class="
                        item.met
                            ? 'scale-100 border-sky-500 bg-sky-500 text-white'
                            : 'scale-95 border-slate-300 bg-white text-transparent'
                    "
                    aria-hidden="true"
                >
                    <Transition name="check-pop">
                        <Check v-if="item.met" class="h-2.5 w-2.5 stroke-[3]" />
                    </Transition>
                </span>
                <span>{{ item.label }}</span>
            </li>
        </ul>
    </Transition>
</template>

<style scoped>
.checklist-fade-enter-active,
.checklist-fade-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.checklist-fade-enter-from,
.checklist-fade-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

.check-pop-enter-active {
    transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.15s ease;
}

.check-pop-enter-from {
    opacity: 0;
    transform: scale(0.4);
}
</style>

