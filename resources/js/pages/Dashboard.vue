<script setup lang="ts">
import { confirmAndLogout } from '@/lib/authPrompt';
import { type SharedData, type UserRole } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { LogOut, ShieldCheck, User as UserIcon } from 'lucide-vue-next';
import { computed } from 'vue';

const ROLE_LABELS: Record<UserRole, string> = {
    superadmin: 'Super Admin',
    admin: 'Admin',
    karyawan: 'Karyawan',
    user: 'User',
};

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const isStaff = computed(() => user.value?.role !== 'user');
const roleLabel = computed(() => (user.value?.role ? ROLE_LABELS[user.value.role] : 'User'));
</script>

<template>
    <Head title="Beranda" />

    <div class="flex min-h-screen items-center justify-center bg-sky-50 px-4 py-8">
        <div
            class="w-full max-w-md overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-md shadow-sky-100"
        >
            <div class="h-1.5 w-full bg-rose-300" />

            <div class="px-6 py-8 text-center">
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border"
                    :class="
                        isStaff
                            ? 'border-rose-200 bg-rose-50 text-rose-600'
                            : 'border-sky-200 bg-sky-50 text-sky-600'
                    "
                >
                    <ShieldCheck v-if="isStaff" class="h-7 w-7" aria-hidden="true" />
                    <UserIcon v-else class="h-7 w-7" aria-hidden="true" />
                </div>

                <span
                    class="mt-4 inline-block rounded-full border px-3 py-0.5 text-xs font-semibold uppercase tracking-wider"
                    :class="
                        isStaff
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : 'border-sky-200 bg-sky-50 text-sky-700'
                    "
                >
                    Role: {{ roleLabel }}
                </span>

                <h1 class="mt-3 text-2xl font-bold text-slate-800">
                    Selamat Datang, {{ user?.name }}
                </h1>

                <p class="mt-2 text-sm text-slate-600">
                    Anda berhasil masuk sebagai <span class="font-semibold">{{ roleLabel }}</span
                    >.
                </p>

                <div class="mt-6 border-t border-sky-100 pt-5">
                    <button
                        type="button"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 shadow-sm transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                        @click="confirmAndLogout"
                    >
                        <LogOut class="h-4 w-4" aria-hidden="true" />
                        Keluar
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
