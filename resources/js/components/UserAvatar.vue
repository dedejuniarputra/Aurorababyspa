<script setup lang="ts">
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    src?: string | null;
    name?: string | null;
    imgClass?: string;
    fallbackClass?: string;
}>();

const loadFailed = ref(false);

watch(
    () => props.src,
    () => {
        loadFailed.value = false;
    },
);

const initial = computed(() => props.name?.charAt(0).toUpperCase() ?? 'U');
</script>

<template>
    <img
        v-if="src && !loadFailed"
        :src="src"
        :alt="name || 'Foto profil'"
        referrerpolicy="no-referrer"
        :class="imgClass"
        @error="loadFailed = true"
    />
    <span v-else aria-hidden="true" :class="fallbackClass">
        {{ initial }}
    </span>
</template>

