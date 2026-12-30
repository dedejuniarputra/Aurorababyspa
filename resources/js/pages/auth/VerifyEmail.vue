<script setup lang="ts">
import PrimaryButton from '@/components/PrimaryButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { confirmAndLogout } from '@/lib/authPrompt';
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, LogOut, Mail, Send } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    status?: string;
    email?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="text-center">
            <div
                class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-[#0284c7]"
            >
                <Mail class="h-6 w-6" aria-hidden="true" />
            </div>

            <h1 class="font-heading text-xl font-semibold text-[#0f2342]">
                Verifikasi Alamat Email
            </h1>

            <p class="mt-2 font-nunito text-sm leading-relaxed text-slate-600">
                Terima kasih telah mendaftar! Silakan buka kotak masuk
                <span v-if="email" class="font-bold text-[#0f2342]">{{ email }}</span>
                <span v-else>email Anda</span>
                lalu klik link aktivasi yang kami kirimkan untuk mengaktifkan akun Anda.
            </p>
        </div>

        <div
            v-if="verificationLinkSent"
            class="mt-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-xs font-medium text-emerald-700"
        >
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
            <span>
                Link verifikasi baru telah dikirim ke alamat email Anda. Silakan periksa folder kotak masuk atau spam.
            </span>
        </div>

        <form class="mt-5" @submit.prevent="submit">
            <PrimaryButton
                class="flex w-full items-center justify-center gap-2"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                <Send class="h-4 w-4 shrink-0" aria-hidden="true" />
                <span>Kirim Ulang Link Verifikasi</span>
            </PrimaryButton>

            <div class="mt-4 flex justify-center">
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold text-slate-500 transition hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-300"
                    @click="confirmAndLogout"
                >
                    <LogOut class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                    <span>Keluar</span>
                </button>
            </div>
        </form>
    </GuestLayout>
</template>
