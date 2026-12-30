<script setup lang="ts">
import ApplicationLogo from '@/components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-dvh flex-col items-center justify-center bg-sky-50 px-4 py-4 sm:py-6"
    >
        <div>
            <Link href="/" class="block focus:outline-none">
                <ApplicationLogo class="h-32 w-auto max-w-[260px] drop-shadow-[0_2px_8px_rgba(27,117,188,0.1)] sm:h-36 sm:max-w-[300px]" />
            </Link>
        </div>

        <div
            class="mt-3 w-full overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-md shadow-sky-100 sm:max-w-md"
        >
            <div class="h-1.5 w-full bg-rose-300" />
            <div class="px-6 py-4 sm:py-5">
                <slot />
            </div>
        </div>
    </div>
</template>
