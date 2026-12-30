<script setup lang="ts">
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import PasswordChecklist from '@/components/PasswordChecklist.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import TextInput from '@/components/TextInput.vue';
import { validateEmail, validatePassword } from '@/lib/authValidation';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Mail, User, UserPlus } from 'lucide-vue-next';
import { ref } from 'vue';

const isPasswordFocused = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
});

const validate = () => {
    form.clearErrors();
    form.name = form.name.trim();
    form.email = form.email.trim();

    if (!form.name) {
        form.setError('name', 'Nama lengkap wajib diisi.');
    } else if (form.name.length > 255) {
        form.setError('name', 'Nama lengkap maksimal 255 karakter.');
    }

    const emailError = validateEmail(form.email);
    if (emailError) form.setError('email', emailError);

    const passwordError = validatePassword(form.password, true);
    if (passwordError) form.setError('password', passwordError);

    return !form.hasErrors;
};

const submit = () => {
    if (!validate()) {
        return;
    }

    form.post(route('register'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar" />

        <form @submit.prevent="submit" novalidate>
            <div>
                <InputLabel for="name">
                    Nama Lengkap <span class="text-rose-500" aria-hidden="true">*</span>
                </InputLabel>

                <div class="relative mt-1">
                    <User
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-sky-500"
                        aria-hidden="true"
                    />
                    <TextInput
                        id="name"
                        type="text"
                        class="block w-full pl-10"
                        v-model="form.name"
                        placeholder="Masukkan nama lengkap"
                        :aria-invalid="Boolean(form.errors.name)"
                        aria-describedby="name-error"
                        autofocus
                        autocomplete="name"
                        @input="form.clearErrors('name')"
                    />
                </div>

                <InputError id="name-error" class="mt-2" :message="form.errors.name" />
            </div>

            <div class="mt-4">
                <InputLabel for="email">
                    Email <span class="text-rose-500" aria-hidden="true">*</span>
                </InputLabel>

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
                        autocomplete="username"
                        @input="form.clearErrors('email')"
                    />
                </div>

                <InputError id="email-error" class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password">
                    Kata Sandi <span class="text-rose-500" aria-hidden="true">*</span>
                </InputLabel>

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    placeholder="Buat kata sandi (8–20 karakter)"
                    :aria-invalid="Boolean(form.errors.password)"
                    aria-describedby="password-error"
                    autocomplete="new-password"
                    @focus="isPasswordFocused = true"
                    @blur="isPasswordFocused = false"
                    @input="form.clearErrors('password')"
                />

                <PasswordChecklist
                    :password="form.password"
                    :show="isPasswordFocused || form.password.length > 0"
                />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-6">
                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <UserPlus class="me-1.5 h-4 w-4" aria-hidden="true" />
                    Daftar
                </PrimaryButton>
            </div>
        </form>

        <p class="mt-6 border-t border-sky-100 pt-4 text-center text-sm text-slate-600">
            Sudah punya akun?
            <Link
                :href="route('login')"
                class="rounded-md font-medium text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
            >
                Masuk
            </Link>
        </p>
    </GuestLayout>
</template>
