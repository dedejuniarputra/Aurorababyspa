<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import KaryawanLayout from '@/layouts/KaryawanLayout.vue';
import { confirmAndLogout } from '@/lib/authPrompt';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LogOut, Mail, Phone, Save, User } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);

const form = useForm({
    name: user.value?.name ?? '',
    phone: user.value?.phone ?? '',
});

const submitProfile = (): void => {
    form.post(route('karyawan.profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Profil Karyawan" />

    <KaryawanLayout title="Profile">
        <div class="space-y-4">
            <section class="rounded-2xl border border-sky-100 bg-white p-4 shadow-xs sm:p-5">
                <div class="flex items-center gap-3.5 border-b border-slate-100 pb-4">
                    <UserAvatar
                        :src="user?.avatar"
                        :name="user?.name"
                        img-class="h-14 w-14 rounded-full object-cover ring-2 ring-sky-100"
                        fallback-class="flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 font-hero text-lg font-bold text-[#c94270] ring-2 ring-sky-100"
                    />
                    <div class="min-w-0">
                        <span class="inline-flex rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-[#155f99]">
                            Karyawan
                        </span>
                        <h1 class="mt-1 truncate font-hero text-lg font-bold text-[#0f2342]">
                            {{ user?.name }}
                        </h1>
                        <p class="flex items-center gap-1.5 truncate text-xs font-medium text-slate-500">
                            <Mail class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                            <span>{{ user?.email }}</span>
                        </p>
                    </div>
                </div>

                <form class="mt-4 space-y-3.5" @submit.prevent="submitProfile">
                    <div>
                        <label for="kar_name" class="block text-xs font-bold text-slate-700">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative mt-1">
                            <User class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input
                                id="kar_name"
                                v-model="form.name"
                                type="text"
                                required
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>

                    <div>
                        <label for="kar_phone" class="block text-xs font-bold text-slate-700">
                            Nomor WhatsApp / Telepon <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative mt-1">
                            <Phone class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input
                                id="kar_phone"
                                v-model="form.phone"
                                type="tel"
                                required
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-xs font-semibold text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                            />
                        </div>
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-[#1b75bc] text-xs font-extrabold text-white shadow-xs transition hover:bg-[#155f99] disabled:opacity-50"
                    >
                        <Save class="h-4 w-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Profil' }}</span>
                    </button>
                </form>
            </section>

            <button
                type="button"
                class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-2xl border border-rose-200 bg-white text-xs font-extrabold text-rose-600 shadow-xs transition hover:bg-rose-50"
                @click="confirmAndLogout"
            >
                <LogOut class="h-4 w-4" aria-hidden="true" />
                <span>Keluar dari Akun</span>
            </button>
        </div>
    </KaryawanLayout>
</template>

