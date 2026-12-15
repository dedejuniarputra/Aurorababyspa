<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import UserLayout from '@/layouts/UserLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Baby, Camera, LogOut, Save, Trash2, User } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const initial = computed(() => user.value?.name?.charAt(0).toUpperCase() ?? 'U');

const now = new Date();
const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
const minBirthDate = new Date(now.getFullYear() - 8, now.getMonth(), Math.min(now.getDate(), new Date(now.getFullYear() - 8, now.getMonth() + 1, 0).getDate()));
const minBirthDateIso = `${minBirthDate.getFullYear()}-${String(minBirthDate.getMonth() + 1).padStart(2, '0')}-${String(minBirthDate.getDate()).padStart(2, '0')}`;

const form = useForm({
    name: user.value?.name ?? '',
    phone: user.value?.phone ?? '',
    child_name: user.value?.child_name ?? '',
    child_birth_date: user.value?.child_birth_date?.slice(0, 10) ?? '',
    child_gender: (user.value?.child_gender ?? '') as '' | 'Laki' | 'Perempuan',
    avatar: null as File | null,
    remove_avatar: false,
});

const avatarInput = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);

const revokePreview = () => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};

onBeforeUnmount(revokePreview);

const displayedAvatar = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    if (form.remove_avatar) return null;
    return user.value?.avatar ?? null;
});

const onAvatarChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    if (!file) return;

    if (file.size > 1024 * 1024) {
        form.setError('avatar', 'Ukuran foto maksimal 1 MB.');
        target.value = '';
        return;
    }

    form.clearErrors('avatar');
    revokePreview();
    previewUrl.value = URL.createObjectURL(file);
    form.avatar = file;
    form.remove_avatar = false;
};

const removeAvatar = () => {
    revokePreview();
    form.avatar = null;
    form.remove_avatar = true;
    if (avatarInput.value) {
        avatarInput.value.value = '';
    }
};

const isChildAgeOutOfRange = computed(() => Boolean(
    form.child_birth_date && (form.child_birth_date < minBirthDateIso || form.child_birth_date > todayIso),
));

const childAgeLabel = computed(() => {
    const raw = form.child_birth_date;
    if (!raw) return 'Otomatis dari tanggal lahir';

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
    if (!match) return 'Tanggal tidak valid';

    const birth = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return 'Tanggal belum valid';
    }
    if (raw < minBirthDateIso) {
        return 'Melebihi batas maks. 8 tahun';
    }

    let years = today.getFullYear() - birth.getFullYear();
    let months = today.getMonth() - birth.getMonth();
    let days = today.getDate() - birth.getDate();

    if (days < 0) {
        months -= 1;
        const prevMonthDays = new Date(today.getFullYear(), today.getMonth(), 0).getDate();
        days += prevMonthDays;
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    if (years > 0 && months > 0) return `${years} tahun ${months} bulan`;
    if (years > 0) return `${years} tahun`;
    if (months > 0) return `${months} bulan`;
    return `${Math.max(0, days)} hari`;
});

const toggleGender = (value: 'Laki' | 'Perempuan') => {
    form.child_gender = value;
    form.clearErrors('child_gender');
};

const submitProfile = () => {
    form.clearErrors();

    let hasError = false;
    if (!form.name.trim()) {
        form.setError('name', 'Nama orang tua wajib diisi.');
        hasError = true;
    }
    if (!form.phone.trim()) {
        form.setError('phone', 'Nomor WhatsApp / telepon wajib diisi.');
        hasError = true;
    }
    if (!form.child_name.trim()) {
        form.setError('child_name', 'Nama anak wajib diisi.');
        hasError = true;
    }
    if (!form.child_birth_date) {
        form.setError('child_birth_date', 'Tanggal lahir anak wajib diisi.');
        hasError = true;
    } else if (form.child_birth_date < minBirthDateIso) {
        form.setError('child_birth_date', 'Umur anak maksimal 8 tahun.');
        hasError = true;
    } else if (form.child_birth_date > todayIso) {
        form.setError('child_birth_date', 'Tanggal lahir anak tidak boleh melebihi hari ini.');
        hasError = true;
    }
    if (!form.child_gender) {
        form.setError('child_gender', 'Jenis kelamin anak wajib dipilih.');
        hasError = true;
    }

    if (hasError) return;

    form.post(route('user.profile.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokePreview();
            form.avatar = null;
            form.remove_avatar = false;
            if (avatarInput.value) {
                avatarInput.value.value = '';
            }
        },
    });
};
</script>

<template>
    <Head title="Profile" />

    <UserLayout title="Profile">
        <div class="mx-auto w-full max-w-4xl space-y-4 sm:space-y-5">
            <form id="user-profile-form" novalidate class="space-y-4 sm:space-y-5" @submit.prevent="submitProfile">
                <section
                    aria-labelledby="profile-photo-heading"
                    class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#1b75bc] to-[#0e5a96] p-4 text-white shadow-[0_8px_24px_-8px_rgba(27,117,188,0.18)] sm:p-6"
                >
                    <div aria-hidden="true" class="pointer-events-none absolute inset-0 select-none">
                        <span class="absolute right-24 top-3 h-7 w-7 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-white/35" />
                        </span>
                        <span class="absolute right-16 top-11 h-4 w-4 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1 top-1 h-1 w-1 rounded-full bg-white/35" />
                        </span>
                        <span class="absolute bottom-5 right-32 h-8 w-8 rounded-full border border-white/15 bg-white/[0.06]">
                            <span class="absolute left-1.5 top-1.5 h-2 w-2 rounded-full bg-white/35" />
                        </span>
                        <svg
                            viewBox="0 0 400 44"
                            preserveAspectRatio="none"
                            class="absolute inset-x-0 bottom-0 h-8 w-full text-white/[0.08]"
                        >
                            <path
                                d="M0,34 C35,14 75,16 105,30 C138,10 182,12 212,28 C246,12 292,16 322,30 C348,14 378,16 400,28 L400,44 L0,44 Z"
                                fill="currentColor"
                            />
                        </svg>
                    </div>

                    <div class="relative z-10 flex items-center justify-between gap-3 text-left sm:gap-4">
                        <div class="flex min-w-0 flex-1 items-center gap-3 sm:gap-4">
                            <button
                                type="button"
                                aria-label="Ganti foto profil"
                                class="group relative shrink-0 cursor-pointer rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-white/90 focus-visible:ring-offset-2 focus-visible:ring-offset-[#1b75bc]"
                                @click="avatarInput?.click()"
                            >
                                <img
                                    v-if="displayedAvatar"
                                    :src="displayedAvatar"
                                    :alt="user?.name || 'Foto profil'"
                                    width="64"
                                    height="64"
                                    class="h-14 w-14 rounded-full object-cover shadow-sm ring-2 ring-white/85 sm:h-16 sm:w-16"
                                />
                                <span
                                    v-else
                                    aria-hidden="true"
                                    class="flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 font-hero text-lg font-bold text-[#c94270] shadow-sm ring-2 ring-white/85 sm:h-16 sm:w-16 sm:text-xl"
                                >
                                    {{ initial }}
                                </span>
                                <span
                                    aria-hidden="true"
                                    class="absolute -bottom-0.5 -right-0.5 flex h-6 w-6 items-center justify-center rounded-full bg-white text-[#1b75bc] shadow-md ring-2 ring-[#1462a0] transition group-hover:scale-105 group-active:scale-95 sm:h-7 sm:w-7"
                                >
                                    <Camera class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
                                </span>
                            </button>

                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-white/85 sm:text-[11px]">
                                    Member Aurora
                                </p>
                                <h1
                                    id="profile-photo-heading"
                                    class="mt-0.5 truncate font-hero text-base font-bold text-white sm:text-xl"
                                >
                                    {{ user?.name }}
                                </h1>
                                <p class="mt-0.5 truncate text-xs font-medium text-white/85 sm:text-sm">
                                    {{ user?.email }}
                                </p>
                                <p class="mt-1 text-[10.5px] text-white/75 sm:text-[11px]">
                                    Ketuk foto untuk ganti (maks. 1 MB)
                                </p>
                            </div>
                        </div>

                        <button
                            v-if="displayedAvatar"
                            type="button"
                            class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[10.5px] font-bold text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white/80"
                            @click="removeAvatar"
                        >
                            <Trash2 class="h-3 w-3" aria-hidden="true" />
                            <span>Hapus foto</span>
                        </button>

                        <input
                            ref="avatarInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            aria-label="Pilih foto profil"
                            @change="onAvatarChange"
                        />
                    </div>
                </section>

                <div
                    v-if="form.errors.avatar"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5"
                >
                    <InputError :message="form.errors.avatar" />
                </div>

                <div class="grid gap-4 lg:grid-cols-2 lg:items-stretch lg:gap-5">
                    <section
                        aria-labelledby="parent-info-heading"
                        class="flex flex-col rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-6"
                    >
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-[#c94270]"
                                aria-hidden="true"
                            >
                                <User class="h-4 w-4" />
                            </span>
                            <h2 id="parent-info-heading" class="font-hero text-base font-bold text-[#0f2342]">
                                Data Orang Tua
                            </h2>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            <div>
                                <label for="parent-name" class="block text-xs font-bold text-slate-700 sm:text-sm">
                                    Nama Orang Tua <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="parent-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    autocomplete="name"
                                    placeholder="Nama lengkap orang tua"
                                    class="mt-1.5 block w-full rounded-xl border-sky-100 bg-[#f8fbff] px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:bg-white focus:ring-sky-200"
                                />
                                <InputError class="mt-1" :message="form.errors.name" />
                            </div>

                            <div>
                                <label for="parent-email" class="block text-xs font-bold text-slate-700 sm:text-sm">
                                    Email
                                </label>
                                <input
                                    id="parent-email"
                                    :value="user?.email"
                                    type="email"
                                    disabled
                                    class="mt-1.5 block w-full cursor-not-allowed rounded-xl border-slate-200 bg-slate-100/80 px-3.5 py-2.5 text-sm text-slate-500"
                                />
                            </div>

                            <div>
                                <label for="parent-phone" class="block text-xs font-bold text-slate-700 sm:text-sm">
                                    No. WhatsApp / Telepon <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="parent-phone"
                                    v-model="form.phone"
                                    type="tel"
                                    required
                                    autocomplete="tel"
                                    placeholder="08xxxxxxxxxx"
                                    class="mt-1.5 block w-full rounded-xl border-sky-100 bg-[#f8fbff] px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:bg-white focus:ring-sky-200"
                                />
                                <InputError class="mt-1" :message="form.errors.phone" />
                            </div>
                        </div>
                    </section>

                    <section
                        aria-labelledby="child-info-heading"
                        class="flex flex-col rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-6"
                    >
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-[#1b75bc]"
                                aria-hidden="true"
                            >
                                <Baby class="h-4 w-4" />
                            </span>
                            <h2 id="child-info-heading" class="font-hero text-base font-bold text-[#0f2342]">
                                Data Anak
                            </h2>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            <div>
                                <label for="child-name" class="block text-xs font-bold text-slate-700 sm:text-sm">
                                    Nama Anak <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="child-name"
                                    v-model="form.child_name"
                                    type="text"
                                    required
                                    placeholder="Nama lengkap atau panggilan anak"
                                    class="mt-1.5 block w-full rounded-xl border-sky-100 bg-[#f8fbff] px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1b75bc] focus:bg-white focus:ring-sky-200"
                                />
                                <InputError class="mt-1" :message="form.errors.child_name" />
                            </div>

                            <div class="grid gap-3.5 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="child-birth-date"
                                        class="block text-xs font-bold text-slate-700 sm:text-sm"
                                    >
                                        Tanggal Lahir Anak <span class="text-rose-500" aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="child-birth-date"
                                        v-model="form.child_birth_date"
                                        type="date"
                                        required
                                        :min="minBirthDateIso"
                                        :max="todayIso"
                                        class="mt-1.5 block w-full rounded-xl border-sky-100 bg-[#f8fbff] px-3.5 py-2.5 text-sm text-slate-800 focus:border-[#1b75bc] focus:bg-white focus:ring-sky-200"
                                    />
                                    <InputError class="mt-1" :message="form.errors.child_birth_date" />
                                </div>

                                <div>
                                    <span class="block text-xs font-bold text-slate-700 sm:text-sm">
                                        Umur Anak
                                    </span>
                                    <div
                                        class="mt-1.5 flex min-h-[42px] items-center rounded-xl border px-3.5 py-2 text-sm font-semibold"
                                        :class="
                                            isChildAgeOutOfRange
                                                ? 'border-rose-200 bg-rose-50/60 text-rose-600'
                                                : form.child_birth_date
                                                  ? 'border-sky-100 bg-sky-50/50 text-[#1b75bc]'
                                                  : 'border-sky-100 bg-sky-50/50 text-slate-400'
                                        "
                                    >
                                        {{ childAgeLabel }}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <span class="block text-xs font-bold text-slate-700 sm:text-sm">
                                    Jenis Kelamin Anak <span class="text-rose-500" aria-hidden="true">*</span>
                                </span>
                                <div class="mt-1.5 grid grid-cols-2 gap-2.5">
                                    <button
                                        type="button"
                                        :aria-pressed="form.child_gender === 'Laki'"
                                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-xl border px-3 py-2 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-sky-200"
                                        :class="
                                            form.child_gender === 'Laki'
                                                ? 'border-[#1b75bc] bg-[#1b75bc] text-white shadow-sm'
                                                : 'border-sky-100 bg-[#f8fbff] text-slate-600 hover:border-sky-200'
                                        "
                                        @click="toggleGender('Laki')"
                                    >
                                        Laki
                                    </button>
                                    <button
                                        type="button"
                                        :aria-pressed="form.child_gender === 'Perempuan'"
                                        class="inline-flex min-h-[44px] cursor-pointer items-center justify-center rounded-xl border px-3 py-2 text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-rose-200"
                                        :class="
                                            form.child_gender === 'Perempuan'
                                                ? 'border-[#c94270] bg-[#c94270] text-white shadow-sm'
                                                : 'border-sky-100 bg-[#f8fbff] text-slate-600 hover:border-rose-200'
                                        "
                                        @click="toggleGender('Perempuan')"
                                    >
                                        Perempuan
                                    </button>
                                </div>
                                <InputError class="mt-1" :message="form.errors.child_gender" />
                            </div>
                        </div>

                        <p class="mt-auto pt-4 text-xs text-slate-400">
                            Data anak otomatis tampil pada Kartu Rekam Medis Baby di halaman Home.
                        </p>
                    </section>
                </div>
            </form>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-5 py-2.5 text-sm font-bold text-rose-600 shadow-sm transition hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-200 sm:w-auto"
                >
                    <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Keluar dari Akun</span>
                </Link>

                <button
                    type="submit"
                    form="user-profile-form"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#e25d88] px-6 py-2.5 text-sm font-bold text-white shadow-sm shadow-rose-900/10 transition hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto sm:min-w-[200px]"
                >
                    <Save class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                </button>
            </div>
        </div>
    </UserLayout>
</template>

