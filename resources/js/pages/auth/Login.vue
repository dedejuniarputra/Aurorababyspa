<script setup>
import GoogleAuthButton from '@/components/GoogleAuthButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import PasswordChecklist from '@/components/PasswordChecklist.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import TextInput from '@/components/TextInput.vue';
import { validateEmail } from '@/lib/authValidation';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LogIn, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const isPasswordFocused = ref(false);

const form = useForm({
    email: '',
    password: '',
});

const validate = () => {
    form.clearErrors();
    form.email = form.email.trim();

    const emailError = validateEmail(form.email);
    if (emailError) form.setError('email', emailError);

    if (!form.password) {
        form.setError('password', 'Kata sandi wajib diisi.');
    } else if (form.password.length > 255) {
        form.setError('password', 'Kata sandi maksimal 255 karakter.');
    }

    return !form.hasErrors;
};

const submit = () => {
    if (!validate()) {
        return;
    }

    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <div
            v-if="status"
            class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sm font-medium text-sky-700"
        >
            {{ status }}
        </div>

        <GoogleAuthButton label="Masuk dengan Google" />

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
                        placeholder="Masukkan email Anda"
                        :aria-invalid="Boolean(form.errors.email)"
                        aria-describedby="email-error"
                        autofocus
                        autocomplete="username"
                        @input="form.clearErrors('email')"
                    />
                </div>

                <InputError id="email-error" class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Kata Sandi" />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    placeholder="Masukkan kata sandi"
                    :aria-invalid="Boolean(form.errors.password)"
                    aria-describedby="password-error"
                    autocomplete="current-password"
                    @focus="isPasswordFocused = true"
                    @blur="isPasswordFocused = false"
                    @input="form.clearErrors('password')"
                />

                <PasswordChecklist
                    :password="form.password"
                    :show="isPasswordFocused || form.password.length > 0"
                />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />

                <div v-if="canResetPassword" class="mt-2 flex justify-end">
                    <Link
                        :href="route('password.request')"
                        class="rounded-md text-sm text-rose-600 underline decoration-rose-300 underline-offset-4 transition hover:text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                    >
                        Lupa kata sandi?
                    </Link>
                </div>
            </div>

            <div class="mt-5">
                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <LogIn class="me-1.5 h-4 w-4" aria-hidden="true" />
                    Masuk
                </PrimaryButton>
            </div>
        </form>

        <p class="mt-6 border-t border-sky-100 pt-4 text-center text-sm text-slate-600">
            Belum punya akun?
            <Link
                :href="route('register')"
                class="rounded-md font-medium text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
            >
                Daftar Sekarang
            </Link>
        </p>
    </GuestLayout>
</template>
