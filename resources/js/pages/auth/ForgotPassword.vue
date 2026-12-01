<script setup>
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import TextInput from '@/components/TextInput.vue';
import { validateEmail } from '@/lib/authValidation';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, Send } from 'lucide-vue-next';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.clearErrors();
    form.email = form.email.trim();

    const emailError = validateEmail(form.email);
    if (emailError) {
        form.setError('email', emailError);
        return;
    }

    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <div class="mb-4 text-sm leading-relaxed text-slate-600">
            Lupa kata sandi? Masukkan email yang sudah terdaftar untuk menerima
            kode OTP pengaturan ulang kata sandi.
        </div>

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sm font-medium text-sky-700"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" novalidate>
            <div>
                <InputLabel for="email" value="Email" />

                <div class="relative mt-1">
                    <Mail
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-sky-500"
                        aria-hidden="true"
                    />
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full pl-10"
                        v-model="form.email"
                        placeholder="Masukkan email terdaftar Anda"
                        :aria-invalid="Boolean(form.errors.email)"
                        aria-describedby="email-error"
                        autofocus
                        autocomplete="username"
                        @input="form.clearErrors('email')"
                    />
                </div>

                <InputError id="email-error" class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-5">
                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <Send class="me-1.5 h-4 w-4" aria-hidden="true" />
                    Kirim Kode OTP
                </PrimaryButton>
            </div>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Ingat kata sandi?
            <Link
                :href="route('login')"
                class="rounded-md font-medium text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
            >
                Kembali ke Masuk
            </Link>
        </p>
    </GuestLayout>
</template>
