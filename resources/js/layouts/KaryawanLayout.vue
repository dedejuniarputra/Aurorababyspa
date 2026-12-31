<script setup lang="ts">
import Modal from '@/components/Modal.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { animateUserPageEnter } from '@/lib/userPageMotion';
import type { SharedData } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import type gsap from 'gsap';
import { CalendarDays, Camera, CheckCircle2, Home, RotateCcw, Upload, User, Wallet, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, onUnmounted, provide, ref } from 'vue';

export type SelfieActionType = 'check_in' | 'check_out';

defineProps<{
    title?: string;
    hideHeader?: boolean;
    fullBleed?: boolean;
}>();

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const mainRef = ref<HTMLElement | null>(null);
let gsapCtx: gsap.Context | null = null;

onMounted(() => {
    gsapCtx = animateUserPageEnter(mainRef.value, page.url);
});

onUnmounted(() => {
    gsapCtx?.revert();
});

const navLeftItems = [
    { label: 'Home', route: 'karyawan.home', path: '/karyawan/home', icon: Home },
    { label: 'Jadwal', route: 'karyawan.jadwal', path: '/karyawan/jadwal', icon: CalendarDays },
] as const;

const navRightItems = [
    { label: 'Pendapatan', route: 'karyawan.pendapatan', path: '/karyawan/pendapatan', icon: Wallet },
    { label: 'Profile', route: 'karyawan.profile', path: '/karyawan/profile', icon: User },
] as const;

const isActive = (path: string): boolean => page.url.split('?')[0].startsWith(path);

const showSelfieModal = ref(false);
const videoRef = ref<HTMLVideoElement | null>(null);
const cameraError = ref<string | null>(null);
const cameraReady = ref(false);
const selfiePreviewUrl = ref<string | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
let mediaStream: MediaStream | null = null;

const selfieForm = useForm<{
    action_type: SelfieActionType;
    photo: File | null;
    notes: string;
}>({
    action_type: 'check_in',
    photo: null,
    notes: '',
});

const stopCamera = (): void => {
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    cameraReady.value = false;
};

const clearCapturedPhoto = (): void => {
    if (selfiePreviewUrl.value) {
        URL.revokeObjectURL(selfiePreviewUrl.value);
        selfiePreviewUrl.value = null;
    }
    selfieForm.photo = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const startCamera = async (): Promise<void> => {
    stopCamera();
    cameraError.value = null;

    if (!navigator.mediaDevices?.getUserMedia) {
        cameraError.value = 'Kamera langsung tidak tersedia. Anda tetap dapat mengunggah foto selfie atau kirim absen langsung.';
        return;
    }

    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 540 } },
            audio: false,
        });
        if (videoRef.value) {
            videoRef.value.srcObject = mediaStream;
            await videoRef.value.play();
            cameraReady.value = true;
        }
    } catch {
        cameraError.value = 'Izin kamera belum aktif atau kamera tidak terdeteksi. Gunakan tombol pilih foto di bawah.';
    }
};

const openSelfieModal = (mode: SelfieActionType = 'check_in'): void => {
    selfieForm.clearErrors();
    selfieForm.action_type = mode;
    selfieForm.notes = '';
    clearCapturedPhoto();
    showSelfieModal.value = true;
    void startCamera();
};

const closeSelfieModal = (): void => {
    stopCamera();
    clearCapturedPhoto();
    showSelfieModal.value = false;
};

const captureSelfieFromCamera = (): void => {
    const video = videoRef.value;
    if (!video || !cameraReady.value) return;

    const width = video.videoWidth || 640;
    const height = video.videoHeight || 480;
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    // Mirror selfie horizontally to match front camera preview
    ctx.translate(width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0, width, height);

    canvas.toBlob(
        (blob) => {
            if (!blob) return;
            clearCapturedPhoto();
            const file = new File([blob], `absen-selfie-${Date.now()}.jpg`, { type: 'image/jpeg' });
            selfieForm.photo = file;
            selfiePreviewUrl.value = URL.createObjectURL(blob);
            stopCamera();
        },
        'image/jpeg',
        0.88,
    );
};

const retakeSelfie = (): void => {
    clearCapturedPhoto();
    void startCamera();
};

const onFileSelected = (event: Event): void => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) return;
    clearCapturedPhoto();
    selfieForm.photo = file;
    selfiePreviewUrl.value = URL.createObjectURL(file);
    stopCamera();
};

const submitSelfieAttendance = (): void => {
    selfieForm.post(route('karyawan.absensi.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeSelfieModal();
        },
    });
};

onBeforeUnmount(() => {
    stopCamera();
    clearCapturedPhoto();
});

provide('openKaryawanSelfie', openSelfieModal);
</script>

<template>
    <div class="min-h-dvh overflow-x-clip bg-[#f3f8fe] font-nunito text-slate-800">
        <header
            v-if="!hideHeader"
            class="sticky top-0 z-30 border-b border-sky-100 bg-white/95 shadow-sm shadow-sky-900/5 backdrop-blur"
        >
            <div class="mx-auto flex h-16 w-full max-w-xl items-center justify-between px-4 sm:px-6">
                <Link :href="route('karyawan.home')" class="flex items-center gap-1.5 focus:outline-none">
                    <img
                        src="/images/aurora-icon.png"
                        alt="Aurora Mom, Kids & Baby Spa Lampung"
                        class="h-9 w-auto shrink-0 object-contain"
                    />
                    <div class="flex flex-col justify-center">
                        <span class="block font-aurora text-xl font-normal leading-[0.88] tracking-wide text-[#1b75bc]">
                            Aurora
                        </span>
                        <span class="block font-aurora text-[11px] font-normal leading-none tracking-wide text-[#c9427b]">
                            Portal Karyawan
                        </span>
                    </div>
                </Link>

                <Link
                    :href="route('karyawan.profile')"
                    :aria-label="`Profil ${user?.name ?? ''}`"
                    class="inline-flex items-center rounded-full transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-sky-300"
                >
                    <UserAvatar
                        :src="user?.avatar"
                        :name="user?.name"
                        img-class="h-9 w-9 rounded-full object-cover ring-2 ring-rose-100"
                        fallback-class="flex h-9 w-9 items-center justify-center rounded-full bg-rose-100 text-sm font-bold text-[#c94270] ring-2 ring-sky-100"
                    />
                </Link>
            </div>
        </header>

        <main
            ref="mainRef"
            :class="
                fullBleed
                    ? 'mx-auto w-full max-w-xl pb-28 sm:px-6 sm:pt-6'
                    : 'mx-auto w-full max-w-xl px-4 pb-28 pt-4 sm:px-6 sm:pt-6'
            "
        >
            <slot />
        </main>

        <nav
            aria-label="Navigasi bawah karyawan"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-sky-100 bg-white/95 shadow-[0_-4px_16px_-4px_rgba(27,117,188,0.12)] backdrop-blur-md"
        >
            <div class="mx-auto grid max-w-lg grid-cols-5 items-end px-1 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-1.5">
                <Link
                    v-for="item in navLeftItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="group flex min-h-[44px] flex-col items-center justify-center gap-0.5 py-0.5 transition active:scale-95 focus:outline-none"
                    :aria-current="isActive(item.path) ? 'page' : undefined"
                >
                    <span
                        class="flex h-7 w-9 items-center justify-center rounded-lg transition-all duration-200"
                        :class="isActive(item.path) ? 'bg-sky-100/90 text-[#1b75bc]' : 'text-slate-400 group-hover:text-[#1b75bc]'"
                    >
                        <component :is="item.icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
                    </span>
                    <span
                        class="text-[10.5px] leading-tight transition-colors duration-200"
                        :class="isActive(item.path) ? 'font-extrabold text-[#1b75bc]' : 'font-semibold text-slate-400 group-hover:text-[#1b75bc]'"
                    >
                        {{ item.label }}
                    </span>
                </Link>

                <button
                    type="button"
                    aria-label="Selfie Absen Karyawan"
                    class="group flex flex-col items-center justify-end gap-0.5 pb-0.5 transition active:scale-95 focus:outline-none"
                    @click="openSelfieModal('check_in')"
                >
                    <span
                        class="-mt-6 flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#1b75bc] to-[#125a96] text-white shadow-[0_8px_20px_-4px_rgba(27,117,188,0.55)] ring-4 ring-white transition group-hover:scale-105"
                    >
                        <Camera class="h-6 w-6" aria-hidden="true" />
                    </span>
                    <span class="text-[10.5px] font-extrabold leading-tight text-[#1b75bc]">
                        Selfie Absen
                    </span>
                </button>

                <Link
                    v-for="item in navRightItems"
                    :key="item.route"
                    :href="route(item.route)"
                    class="group flex min-h-[44px] flex-col items-center justify-center gap-0.5 py-0.5 transition active:scale-95 focus:outline-none"
                    :aria-current="isActive(item.path) ? 'page' : undefined"
                >
                    <span
                        class="flex h-7 w-9 items-center justify-center rounded-lg transition-all duration-200"
                        :class="isActive(item.path) ? 'bg-sky-100/90 text-[#1b75bc]' : 'text-slate-400 group-hover:text-[#1b75bc]'"
                    >
                        <component :is="item.icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
                    </span>
                    <span
                        class="text-[10.5px] leading-tight transition-colors duration-200"
                        :class="isActive(item.path) ? 'font-extrabold text-[#1b75bc]' : 'font-semibold text-slate-400 group-hover:text-[#1b75bc]'"
                    >
                        {{ item.label }}
                    </span>
                </Link>
            </div>
        </nav>

        <Modal :show="showSelfieModal" max-width="md" @close="closeSelfieModal">
            <div class="p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="font-hero text-base font-bold text-[#0f2342]">
                            Selfie Absen Karyawan
                        </h2>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            Ambil foto selfie untuk mencatat jam masuk atau jam pulang kerja.
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup modal selfie"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100"
                        @click="closeSelfieModal"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="mt-3.5 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border text-xs font-bold transition"
                        :class="
                            selfieForm.action_type === 'check_in'
                                ? 'border-[#1b75bc] bg-sky-50 text-[#155f99]'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="selfieForm.action_type = 'check_in'"
                    >
                        Absen Masuk
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border text-xs font-bold transition"
                        :class="
                            selfieForm.action_type === 'check_out'
                                ? 'border-[#c94270] bg-rose-50 text-[#a12b55]'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="selfieForm.action_type = 'check_out'"
                    >
                        Absen Pulang
                    </button>
                </div>

                <div class="mt-3 overflow-hidden rounded-xl border border-sky-100 bg-slate-900">
                    <img
                        v-if="selfiePreviewUrl"
                        :src="selfiePreviewUrl"
                        alt="Pratinjau foto selfie absensi"
                        class="aspect-[4/3] w-full object-cover"
                    />
                    <video
                        v-else
                        ref="videoRef"
                        autoplay
                        playsinline
                        muted
                        class="aspect-[4/3] w-full -scale-x-100 object-cover"
                    />
                </div>

                <p v-if="cameraError" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-semibold text-amber-800">
                    {{ cameraError }}
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button
                        v-if="!selfiePreviewUrl && cameraReady"
                        type="button"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-sky-100 px-3 text-xs font-extrabold text-[#155f99] hover:bg-sky-200/80"
                        @click="captureSelfieFromCamera"
                    >
                        <Camera class="h-4 w-4" aria-hidden="true" />
                        <span>Ambil Foto Selfie</span>
                    </button>

                    <button
                        v-if="selfiePreviewUrl"
                        type="button"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50"
                        @click="retakeSelfie"
                    >
                        <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Foto Ulang</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex h-10 cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 text-xs font-bold text-[#155f99] hover:bg-sky-100"
                        @click="fileInputRef?.click()"
                    >
                        <Upload class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Pilih Foto</span>
                    </button>
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept="image/*"
                        capture="user"
                        class="sr-only"
                        @change="onFileSelected"
                    />
                </div>

                <div class="mt-3">
                    <label for="selfie_notes" class="block text-xs font-bold text-slate-700">
                        Catatan (Opsional)
                    </label>
                    <input
                        id="selfie_notes"
                        v-model="selfieForm.notes"
                        type="text"
                        placeholder="Mis. Shift pagi / datang tepat waktu"
                        class="mt-1 h-9 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                    />
                </div>

                <button
                    type="button"
                    :disabled="selfieForm.processing"
                    class="mt-4 inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#1b75bc] px-4 text-xs font-extrabold text-white shadow-sm transition hover:bg-[#155f99] disabled:opacity-50"
                    @click="submitSelfieAttendance"
                >
                    <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                    <span>
                        {{
                            selfieForm.processing
                                ? 'Menyimpan...'
                                : selfieForm.action_type === 'check_in'
                                  ? 'Kirim Absen Masuk'
                                  : 'Kirim Absen Pulang'
                        }}
                    </span>
                </button>
            </div>
        </Modal>
    </div>
</template>

