<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    title: string;
}>();
</script>

<template>
    <Head :title="title" />

    <AdminLayout :title="title">
        <section
            class="rounded-2xl border border-sky-100/90 bg-white p-8 text-center shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)]"
        >
            <h1 class="font-heading text-xl font-semibold text-[#0f2342]">{{ title }}</h1>
            <p class="mt-2 text-sm text-slate-500">Halaman ini akan segera tersedia.</p>
        </section>
    </AdminLayout>
</template>

