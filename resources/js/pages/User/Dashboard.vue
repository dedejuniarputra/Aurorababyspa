<script setup lang="ts">
import UserLayout from '@/layouts/UserLayout.vue';
import LayananPage from '@/pages/Layanan/layananpage.vue';
import { Head } from '@inertiajs/vue3';

withDefaults(
    defineProps<{
        title?: string;
    }>(),
    {
        title: 'Home',
    },
);
</script>

<template>
    <Head :title="title" />

    <UserLayout :title="title">
        <LayananPage embedded />
    </UserLayout>
</template>

