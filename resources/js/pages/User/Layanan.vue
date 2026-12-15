<script setup lang="ts">
import UserLayout from '@/layouts/UserLayout.vue';
import LayananPage from '@/pages/Layanan/layananpage.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Layanan" />

    <UserLayout title="Layanan">
        <LayananPage embedded />
    </UserLayout>
</template>

