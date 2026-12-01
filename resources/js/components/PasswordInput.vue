<script setup lang="ts">
import TextInput from '@/components/TextInput.vue';
import { Eye, EyeOff, Lock } from 'lucide-vue-next';
import { ref } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const model = defineModel<string>({ required: true });
const visible = ref(false);
</script>

<template>
    <div class="relative mt-1">
        <Lock
            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-sky-500"
            aria-hidden="true"
        />
        <TextInput
            v-bind="$attrs"
            v-model="model"
            :type="visible ? 'text' : 'password'"
            class="block w-full pl-10 pr-10"
        />
        <button
            type="button"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 transition hover:text-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-300"
            :aria-label="visible ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="h-4 w-4" aria-hidden="true" />
            <Eye v-else class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>
</template>

