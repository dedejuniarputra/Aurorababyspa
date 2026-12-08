<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Dashboard Admin" />

    <AdminLayout title="Dashboard">
        <section
            class="flex items-center justify-between gap-4 overflow-hidden rounded-2xl border border-sky-200/90 bg-gradient-to-r from-[#b8e2fc] via-[#d5eefc] to-[#eaf6fe] p-5 shadow-[0_8px_22px_-8px_rgba(27,117,188,0.18)] sm:p-7"
        >
            <div class="min-w-0">
                <span
                    class="inline-flex rounded-full bg-white/85 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#c94270]"
                >
                    Admin
                </span>
                <h1 class="mt-3 font-heading text-2xl font-semibold tracking-tight text-[#0f2342] sm:text-3xl">
                    Selamat Datang, <span class="text-[#1b75bc]">Admin</span>
                </h1>
                <p class="mt-2 max-w-md text-sm leading-relaxed text-[#1d3b58] sm:text-base">
                    Halo, {{ user?.name }}. Kelola layanan dan pengguna Aurora Baby Spa dari satu tempat.
                </p>
            </div>

            <img
                src="/images/aurora-icon.png"
                alt="Aurora Baby Spa"
                class="h-16 w-auto shrink-0 object-contain sm:h-24"
            />
        </section>
    </AdminLayout>
</template>

