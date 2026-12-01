<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-lg border-sky-200 bg-white text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-sky-400 focus:ring-sky-300/60"
        v-model="model"
        ref="input"
    />
</template>
