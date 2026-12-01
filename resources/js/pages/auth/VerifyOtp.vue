<script setup>
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputError from '@/components/InputError.vue';
import InputLabel from '@/components/InputLabel.vue';
import PrimaryButton from '@/components/PrimaryButton.vue';
import TextInput from '@/components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check, RotateCw, ShieldCheck } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    cooldown: {
        type: Number,
        default: 0,
    },
});

const remainingSeconds = ref(Math.max(0, props.cooldown));
let timerId = null;

const stopTimer = () => {
    if (timerId !== null) {
        clearInterval(timerId);
        timerId = null;
    }
};

const startCountdown = (seconds) => {
    stopTimer();
    remainingSeconds.value = Math.max(0, seconds);

    if (remainingSeconds.value === 0) {
        return;
    }

    timerId = setInterval(() => {
        if (remainingSeconds.value <= 1) {
            remainingSeconds.value = 0;
            stopTimer();
            return;
        }
        remainingSeconds.value -= 1;
    }, 1000);
};

onMounted(() => startCountdown(props.cooldown));
onUnmounted(stopTimer);
watch(
    () => props.cooldown,
    (value) => startCountdown(value),
);

const formattedCooldown = computed(() => {
    const minutes = Math.floor(remainingSeconds.value / 60);
    const seconds = remainingSeconds.value % 60;
    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});

const form = useForm({
    email: props.email,
    otp: '',
});

const resendForm = useForm({
    email: props.email,
});

const resendError = ref('');
const isDailyLimitReached = ref(false);

const onOtpInput = () => {
    form.otp = form.otp.replace(/\D/g, '').slice(0, 4);
    form.clearErrors('otp');
};

const submit = () => {
    form.clearErrors();
    form.email = props.email;
    form.otp = form.otp.trim();

    if (!form.otp) {
        form.setError('otp', 'Kode OTP wajib diisi.');
        return;
    }

    if (!/^\d{4}$/.test(form.otp)) {
        form.setError('otp', 'Kode OTP harus terdiri dari 4 digit angka.');
        return;
    }

    form.post(route('password.otp.verify'));
};

const resendOtp = () => {
    if (remainingSeconds.value > 0 || resendForm.processing || isDailyLimitReached.value) {
        return;
    }

    form.clearErrors('otp');
    resendError.value = '';
    resendForm.email = props.email;
    resendForm.post(route('password.otp.resend'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('otp');
            startCountdown(props.cooldown || 60);
        },
        onError: (errors) => {
            const message = errors.resend || errors.email || errors.otp || '';
            resendError.value = message;
            if (message.includes('24 jam')) {
                isDailyLimitReached.value = true;
            }
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi OTP" />

        <div class="mb-4 text-sm leading-relaxed text-slate-600">
            Masukkan kode OTP 4 digit yang telah dikirim ke email
            <span class="font-medium text-slate-800">{{ email }}</span>.
        </div>

        <form @submit.prevent="submit" novalidate>
            <div>
                <InputLabel for="otp" value="Kode OTP" />

                <div class="relative mt-1">
                    <ShieldCheck
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-sky-500"
                        aria-hidden="true"
                    />
                    <TextInput
                        id="otp"
                        type="text"
                        inputmode="numeric"
                        maxlength="4"
                        class="block w-full pl-10 text-center text-lg font-semibold tracking-[0.5em]"
                        v-model="form.otp"
                        placeholder="••••"
                        :aria-invalid="Boolean(form.errors.otp)"
                        aria-describedby="otp-error"
                        autofocus
                        autocomplete="one-time-code"
                        @input="onOtpInput"
                    />
                </div>

                <InputError id="otp-error" class="mt-2" :message="form.errors.otp" />
            </div>

            <div class="mt-5">
                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <Check class="me-1.5 h-4 w-4" aria-hidden="true" />
                    Verifikasi OTP
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-5 flex items-center justify-between gap-3 border-t border-sky-100 pt-4 text-sm">
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-md font-medium transition focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                :class="
                    remainingSeconds > 0 || resendForm.processing || isDailyLimitReached
                        ? 'cursor-not-allowed text-slate-400'
                        : 'text-rose-600 underline decoration-rose-300 underline-offset-4 hover:text-rose-700'
                "
                :disabled="remainingSeconds > 0 || resendForm.processing || isDailyLimitReached"
                @click="resendOtp"
            >
                <RotateCw
                    class="h-3.5 w-3.5"
                    :class="{ 'animate-spin': resendForm.processing }"
                    aria-hidden="true"
                />
                <span v-if="remainingSeconds > 0">
                    Kirim ulang OTP ({{ formattedCooldown }})
                </span>
                <span v-else>Kirim ulang OTP</span>
            </button>

            <Link
                :href="route('password.request')"
                class="rounded-md font-medium text-sky-700 underline decoration-sky-300 underline-offset-4 transition hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
            >
                Ganti email
            </Link>
        </div>

        <p
            v-if="resendError"
            role="alert"
            class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium leading-relaxed text-rose-700"
        >
            {{ resendError }}
        </p>
    </GuestLayout>
</template>

