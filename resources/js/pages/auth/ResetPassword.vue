<script setup>
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import PasswordChecklist from '@/components/PasswordChecklist.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import { validatePassword } from '@/lib/authValidation';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check } from 'lucide-vue-next';

defineProps({
    email: {
        type: String,
        required: true,
    },
});

const form = useForm({
    password: '',
});

const validate = () => {
    form.clearErrors();

    const passwordError = validatePassword(form.password, true);
    if (passwordError) {
        form.setError('password', passwordError);
    }

    return !form.hasErrors;
};

const submit = () => {
    if (!validate()) {
        return;
    }

    form.post(route('password.store'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Kata Sandi Baru" />

        <div class="mb-4 text-sm leading-relaxed text-slate-600">
            OTP berhasil diverifikasi. Buat kata sandi baru untuk akun
            <span class="font-medium text-slate-800">{{ email }}</span>.
        </div>

        <form @submit.prevent="submit" novalidate>
            <div>
                <InputLabel for="password" value="Kata Sandi Baru" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    placeholder="Buat kata sandi baru (8–20 karakter)"
                    :aria-invalid="Boolean(form.errors.password)"
                    aria-describedby="password-error"
                    autofocus
                    autocomplete="new-password"
                    @input="form.clearErrors('password')"
                />

                <PasswordChecklist :password="form.password" />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-6">
                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <Check class="me-1.5 h-4 w-4" aria-hidden="true" />
                    Simpan Kata Sandi
                </PrimaryButton>
            </div>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            <Link
                :href="route('login')"
                class="rounded-md font-medium text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
            >
                Kembali ke Masuk
            </Link>
        </p>
    </GuestLayout>
</template>
