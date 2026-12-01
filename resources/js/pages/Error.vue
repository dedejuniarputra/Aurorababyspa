<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileQuestion, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    status: number;
}>();

const title = computed(() => {
    switch (props.status) {
        case 403:
            return 'Akses Ditolak';
        case 404:
            return 'Halaman Tidak Ditemukan';
        case 419:
            return 'Sesi Kedaluwarsa';
        case 429:
            return 'Terlalu Banyak Permintaan';
        default:
            return 'Terjadi Kesalahan';
    }
});
</script>

<template>
    <Head :title="`${status} - ${title}`" />

    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4">
        <div class="flex flex-col items-center text-center text-gray-500">
            <FileQuestion
                v-if="status === 404"
                class="h-12 w-12 text-gray-400"
                aria-hidden="true"
            />
            <ShieldAlert
                v-else
                class="h-12 w-12 text-gray-400"
                aria-hidden="true"
            />

            <p class="mt-4 text-sm font-semibold tracking-widest text-gray-400 uppercase">
                ERROR {{ status }}
            </p>

            <h1 class="mt-1 text-xl font-medium text-gray-600">
                {{ title }}
            </h1>
        </div>
    </div>
</template>
