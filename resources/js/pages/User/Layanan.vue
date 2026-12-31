<script setup lang="ts">
import UserLayout from '@/layouts/UserLayout.vue';
import type { TreatmentItem } from '@/lib/treatmentFilter';
import LayananPage from '@/pages/Layanan/layananpage.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    treatments?: TreatmentItem[];
}>();
</script>

<template>
    <Head title="Layanan" />

    <UserLayout title="Layanan">
        <LayananPage embedded :treatments="treatments" />
    </UserLayout>
</template>
