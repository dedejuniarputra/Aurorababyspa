<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import Modal from '@/components/Modal.vue';
import KaryawanLayout, { type SelfieActionType } from '@/layouts/KaryawanLayout.vue';
import { formatIndonesianDate, formatRupiah, toLocalIsoDate } from '@/lib/dateFormat';
import type { SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck2,
    CalendarDays,
    CalendarOff,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    FileCheck2,
    FileText,
    LogIn,
    LogOut,
    MapPin,
    Pencil,
    Trash2,
    Upload,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface AttendanceRecord {
    id: number;
    attendance_date: string | null;
    attendance_end_date?: string | null;
    days_count?: number;
    status: 'hadir' | 'izin' | 'sakit' | 'cuti' | 'libur' | 'alpha';
    check_in_time: string | null;
    check_in_photo_url: string | null;
    check_out_time: string | null;
    check_out_photo_url: string | null;
    notes: string | null;
    proof_url?: string | null;
}

interface HolidayDateRecord {
    id: number;
    date: string;
    notes: string | null;
}

const props = withDefaults(
    defineProps<{
        todayAttendance?: AttendanceRecord | null;
        recentAttendances?: AttendanceRecord[];
        holidayDates?: HolidayDateRecord[];
        todaySchedulesCount?: number;
        commissionSummary?: {
            total: number;
            paid: number;
            pending: number;
        };
    }>(),
    {
        todayAttendance: null,
        recentAttendances: () => [],
        holidayDates: () => [],
        todaySchedulesCount: 0,
        commissionSummary: () => ({ total: 0, paid: 0, pending: 0 }),
    },
);

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);
const openSelfieModal = inject<(mode?: SelfieActionType) => void>('openKaryawanSelfie');

const now = ref(new Date());
const locationLabel = ref('Mendeteksi lokasi...');
const isDetectingLocation = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;
let geocodeAbort: AbortController | null = null;

// shortcut: client-side reverse geocode via BigDataCloud (no API key); swap to backend proxy if quota/CORS issues arise
const resolveLocationName = async (latitude: number, longitude: number): Promise<string> => {
    geocodeAbort?.abort();
    const controller = new AbortController();
    geocodeAbort = controller;
    const timeoutId = setTimeout(() => controller.abort(), 6000);

    try {
        const res = await fetch(
            `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}&localityLanguage=id`,
            { signal: controller.signal },
        );
        if (!res.ok) {
            return `${latitude.toFixed(4)}, ${longitude.toFixed(4)}`;
        }
        const data = (await res.json()) as {
            locality?: string;
            city?: string;
            principalSubdivision?: string;
        };
        const parts = [data.locality, data.city || data.principalSubdivision]
            .map((part) => part?.trim())
            .filter((part): part is string => Boolean(part));
        const uniqueParts = Array.from(new Set(parts));
        return uniqueParts.length > 0 ? uniqueParts.join(', ') : `${latitude.toFixed(4)}, ${longitude.toFixed(4)}`;
    } catch {
        return `${latitude.toFixed(4)}, ${longitude.toFixed(4)}`;
    } finally {
        clearTimeout(timeoutId);
    }
};

const detectCurrentLocation = (forceFresh = false): void => {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator)) {
        locationLabel.value = 'Lokasi tidak didukung';
        return;
    }
    if (isDetectingLocation.value && !forceFresh) return;

    isDetectingLocation.value = true;
    locationLabel.value = 'Mendeteksi lokasi...';

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            locationLabel.value = await resolveLocationName(position.coords.latitude, position.coords.longitude);
            isDetectingLocation.value = false;
        },
        (error) => {
            locationLabel.value = error.code === error.PERMISSION_DENIED ? 'Izin lokasi belum aktif' : 'Lokasi tidak tersedia';
            isDetectingLocation.value = false;
        },
        {
            enableHighAccuracy: forceFresh,
            timeout: 10000,
            maximumAge: forceFresh ? 0 : 300000,
        },
    );
};

onMounted(() => {
    timer = setInterval(() => {
        now.value = new Date();
    }, 1000);
    detectCurrentLocation();
});

onBeforeUnmount(() => {
    if (timer) clearInterval(timer);
    geocodeAbort?.abort();
});

const DAY_NAMES_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const MONTH_NAMES_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

const timePeriod = computed<'pagi' | 'siang' | 'sore' | 'malam'>(() => {
    const hour = now.value.getHours();
    if (hour >= 4 && hour < 11) return 'pagi';
    if (hour >= 11 && hour < 15) return 'siang';
    if (hour >= 15 && hour < 18) return 'sore';
    return 'malam';
});

const HERO_BACKGROUNDS: Record<'pagi' | 'siang' | 'sore' | 'malam', string> = {
    pagi: 'from-[#4ea8de] via-[#2c88cf] to-[#1b75bc]',
    siang: 'from-[#248be0] via-[#1b75bc] to-[#0e5a96]',
    sore: 'from-[#e4866f] via-[#b85f80] to-[#27518c]',
    malam: 'from-[#1b3a70] via-[#142a54] to-[#0c1b3a]',
};

const heroBackgroundClass = computed(() => HERO_BACKGROUNDS[timePeriod.value]);

const greetingText = computed(() => {
    const labels: Record<'pagi' | 'siang' | 'sore' | 'malam', string> = {
        pagi: 'Selamat pagi',
        siang: 'Selamat siang',
        sore: 'Selamat sore',
        malam: 'Selamat malam',
    };
    return labels[timePeriod.value];
});

const formattedDate = computed(() => {
    const d = now.value;
    return `${DAY_NAMES_ID[d.getDay()]}, ${d.getDate()} ${MONTH_NAMES_ID[d.getMonth()]} ${d.getFullYear()}`;
});

const liveClock = computed(() => {
    const d = now.value;
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    const ss = String(d.getSeconds()).padStart(2, '0');
    return `${hh}:${mm}:${ss} WIB`;
});

const STATUS_BADGES: Record<
    AttendanceRecord['status'],
    { label: string; class: string; heroClass: string; dotClass: string }
> = {
    hadir: {
        label: 'Hadir',
        class: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        heroClass: 'border-emerald-300/45 bg-emerald-400/20 text-emerald-50',
        dotClass: 'bg-emerald-300',
    },
    izin: {
        label: 'Izin',
        class: 'border-sky-200 bg-sky-50 text-[#155f99]',
        heroClass: 'border-sky-300/45 bg-sky-400/20 text-sky-50',
        dotClass: 'bg-sky-300',
    },
    sakit: {
        label: 'Sakit',
        class: 'border-amber-200 bg-amber-50 text-amber-800',
        heroClass: 'border-amber-300/45 bg-amber-400/20 text-amber-50',
        dotClass: 'bg-amber-300',
    },
    cuti: {
        label: 'Cuti',
        class: 'border-teal-200 bg-teal-50 text-teal-700',
        heroClass: 'border-teal-300/45 bg-teal-400/20 text-teal-50',
        dotClass: 'bg-teal-300',
    },
    libur: {
        label: 'Libur',
        class: 'border-violet-200 bg-violet-50 text-violet-700',
        heroClass: 'border-violet-300/45 bg-violet-400/20 text-violet-50',
        dotClass: 'bg-violet-300',
    },
    alpha: {
        label: 'Alpha',
        class: 'border-rose-200 bg-rose-50 text-rose-700',
        heroClass: 'border-rose-300/45 bg-rose-400/20 text-rose-50',
        dotClass: 'bg-rose-300',
    },
};

type OtherModalMode = 'izin_sakit' | 'cuti';

const showOtherModal = ref(false);
const otherModalMode = ref<OtherModalMode>('izin_sakit');
const proofInputRef = ref<HTMLInputElement | null>(null);
const otherForm = useForm<{
    action_type: 'izin' | 'sakit' | 'cuti';
    start_date: string;
    end_date: string;
    notes: string;
    proof: File | null;
}>({
    action_type: 'izin',
    start_date: toLocalIsoDate(new Date()),
    end_date: toLocalIsoDate(new Date()),
    notes: '',
    proof: null,
});

const cutiDurationDays = computed(() => {
    if (!otherForm.start_date || !otherForm.end_date) return 0;
    const start = new Date(`${otherForm.start_date}T00:00:00`);
    const end = new Date(`${otherForm.end_date}T00:00:00`);
    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) return 0;
    return Math.round((end.getTime() - start.getTime()) / 86400000) + 1;
});

const handleCutiStartChange = (): void => {
    otherForm.clearErrors('start_date', 'end_date');
    if (otherForm.start_date && (!otherForm.end_date || otherForm.end_date < otherForm.start_date)) {
        otherForm.end_date = otherForm.start_date;
    }
};

const clearProofFile = (): void => {
    otherForm.proof = null;
    if (proofInputRef.value) {
        proofInputRef.value.value = '';
    }
};

const handleProofFileChange = (event: Event): void => {
    const input = event.target as HTMLInputElement | null;
    otherForm.proof = input?.files?.[0] ?? null;
};

const setLeaveType = (type: 'izin' | 'sakit'): void => {
    otherForm.action_type = type;
    if (type !== 'sakit') {
        clearProofFile();
    }
};

const openOtherChoiceModal = (mode: OtherModalMode): void => {
    const todayStr = toLocalIsoDate(now.value);
    otherForm.clearErrors();
    otherModalMode.value = mode;
    otherForm.action_type = mode === 'cuti' ? 'cuti' : 'izin';
    otherForm.start_date = todayStr;
    otherForm.end_date = todayStr;
    otherForm.notes = '';
    clearProofFile();
    showOtherModal.value = true;
};

const MAX_MONTHLY_HOLIDAYS = 3;
const showHolidayModal = ref(false);
const editingHoliday = ref<HolidayDateRecord | null>(null);
const deletingHolidayId = ref<number | null>(null);
const holidayForm = useForm<{
    action_type: 'libur';
    editing_holiday_id: number | null;
    attendance_date: string;
}>({
    action_type: 'libur',
    editing_holiday_id: null,
    attendance_date: toLocalIsoDate(new Date()),
});

const currentMonthMinDate = computed(() =>
    toLocalIsoDate(new Date(now.value.getFullYear(), now.value.getMonth(), 1)),
);

const selectedHolidayPrefix = computed(() =>
    holidayForm.attendance_date ? holidayForm.attendance_date.slice(0, 7) : currentMonthMinDate.value.slice(0, 7),
);

const selectedHolidayMonthLabel = computed(() => {
    const [yearStr, monthStr] = selectedHolidayPrefix.value.split('-');
    const year = Number(yearStr);
    const monthIndex = Number(monthStr) - 1;
    if (!Number.isFinite(year) || monthIndex < 0 || monthIndex > 11) {
        return `${MONTH_NAMES_ID[now.value.getMonth()]} ${now.value.getFullYear()}`;
    }
    return `${MONTH_NAMES_ID[monthIndex]} ${year}`;
});

const selectedMonthHolidays = computed(() =>
    props.holidayDates.filter((item) => item.date.startsWith(selectedHolidayPrefix.value)),
);

const isHolidayBeforeCurrentMonth = computed(
    () => Boolean(holidayForm.attendance_date) && holidayForm.attendance_date < currentMonthMinDate.value,
);

const isHolidayDuplicateDate = computed(() =>
    props.holidayDates.some(
        (item) => item.date === holidayForm.attendance_date && item.id !== editingHoliday.value?.id,
    ),
);

const isHolidayUnchangedEdit = computed(
    () => editingHoliday.value !== null && holidayForm.attendance_date === editingHoliday.value.date,
);

const usedQuotaInTargetMonth = computed(
    () => selectedMonthHolidays.value.filter((item) => item.id !== editingHoliday.value?.id).length,
);

const isHolidayQuotaFull = computed(() => usedQuotaInTargetMonth.value >= MAX_MONTHLY_HOLIDAYS);

const firstAvailableHolidayDate = (): string => {
    const baseYear = now.value.getFullYear();
    const baseMonth = now.value.getMonth();
    const usedDates = new Set(props.holidayDates.map((item) => item.date));

    for (let monthOffset = 0; monthOffset < 12; monthOffset += 1) {
        const probe = new Date(baseYear, baseMonth + monthOffset, 1);
        const year = probe.getFullYear();
        const month = probe.getMonth();
        const prefix = `${year}-${String(month + 1).padStart(2, '0')}`;
        const usedInMonth = props.holidayDates.filter((item) => item.date.startsWith(prefix)).length;
        if (usedInMonth >= MAX_MONTHLY_HOLIDAYS) continue;

        const totalDays = new Date(year, month + 1, 0).getDate();
        const startDay = monthOffset === 0 ? now.value.getDate() : 1;
        for (let offset = 0; offset < totalDays; offset += 1) {
            const day = ((startDay - 1 + offset) % totalDays) + 1;
            const candidate = toLocalIsoDate(new Date(year, month, day));
            if (!usedDates.has(candidate)) {
                return candidate;
            }
        }
    }

    return toLocalIsoDate(now.value);
};

const openHolidayModal = (): void => {
    holidayForm.clearErrors();
    editingHoliday.value = null;
    holidayForm.editing_holiday_id = null;
    holidayForm.attendance_date = firstAvailableHolidayDate();
    showHolidayModal.value = true;
};

const startEditHoliday = (item: HolidayDateRecord): void => {
    holidayForm.clearErrors();
    editingHoliday.value = item;
    holidayForm.editing_holiday_id = item.id;
    holidayForm.attendance_date = item.date;
};

const cancelEditHoliday = (): void => {
    holidayForm.clearErrors();
    editingHoliday.value = null;
    holidayForm.editing_holiday_id = null;
    holidayForm.attendance_date = firstAvailableHolidayDate();
};

const submitHoliday = (): void => {
    if (isHolidayBeforeCurrentMonth.value || isHolidayDuplicateDate.value || isHolidayUnchangedEdit.value) {
        return;
    }
    if (isHolidayQuotaFull.value) {
        holidayForm.setError(
            'attendance_date',
            `Kuota libur 3x pada bulan ${selectedHolidayMonthLabel.value} sudah penuh. Pilih bulan lain atau edit tanggal yang ada.`,
        );
        return;
    }
    holidayForm.post(route('karyawan.absensi.store'), {
        preserveScroll: true,
        onSuccess: () => {
            editingHoliday.value = null;
            holidayForm.editing_holiday_id = null;
            showHolidayModal.value = false;
        },
    });
};

const deleteHoliday = (item: HolidayDateRecord): void => {
    if (deletingHolidayId.value !== null) return;

    router.delete(route('karyawan.absensi.libur.destroy', { attendance: item.id }), {
        preserveScroll: true,
        onStart: () => {
            deletingHolidayId.value = item.id;
        },
        onSuccess: () => {
            editingHoliday.value = null;
            holidayForm.editing_holiday_id = null;
            showHolidayModal.value = false;
        },
        onFinish: () => {
            deletingHolidayId.value = null;
        },
    });
};

interface QuickMenuItem {
    key: 'check_in' | 'check_out' | 'izin' | 'libur' | 'cuti';
    label: string;
    icon: typeof LogIn;
    tileClass: string;
    iconWrapClass: string;
    onClick: () => void;
}

const quickMenuItems: QuickMenuItem[] = [
    {
        key: 'check_in',
        label: 'Masuk',
        icon: LogIn,
        tileClass: 'border-sky-100 bg-white text-[#0f2342] hover:border-sky-200 hover:bg-sky-50/70',
        iconWrapClass: 'bg-[#1b75bc] text-white shadow-2xs',
        onClick: () => openSelfieModal?.('check_in'),
    },
    {
        key: 'check_out',
        label: 'Pulang',
        icon: LogOut,
        tileClass: 'border-rose-100 bg-white text-[#0f2342] hover:border-rose-200 hover:bg-rose-50/70',
        iconWrapClass: 'bg-rose-100 text-[#c94270]',
        onClick: () => openSelfieModal?.('check_out'),
    },
    {
        key: 'izin',
        label: 'Izin',
        icon: FileCheck2,
        tileClass: 'border-indigo-100 bg-white text-[#0f2342] hover:border-indigo-200 hover:bg-indigo-50/70',
        iconWrapClass: 'bg-indigo-100 text-indigo-700',
        onClick: () => openOtherChoiceModal('izin_sakit'),
    },
    {
        key: 'libur',
        label: 'Libur',
        icon: CalendarCheck2,
        tileClass: 'border-violet-100 bg-white text-[#0f2342] hover:border-violet-200 hover:bg-violet-50/70',
        iconWrapClass: 'bg-violet-100 text-violet-700',
        onClick: openHolidayModal,
    },
    {
        key: 'cuti',
        label: 'Cuti',
        icon: CalendarOff,
        tileClass: 'border-teal-100 bg-white text-[#0f2342] hover:border-teal-200 hover:bg-teal-50/70',
        iconWrapClass: 'bg-teal-100 text-teal-700',
        onClick: () => openOtherChoiceModal('cuti'),
    },
];

const RECENT_PER_PAGE = 10;
const currentAttendancePage = ref(1);

const totalAttendancePages = computed(() =>
    Math.max(1, Math.ceil(props.recentAttendances.length / RECENT_PER_PAGE)),
);

watch(totalAttendancePages, (pages) => {
    if (currentAttendancePage.value > pages) {
        currentAttendancePage.value = pages;
    }
});

const paginatedRecentAttendances = computed(() => {
    const start = (currentAttendancePage.value - 1) * RECENT_PER_PAGE;
    return props.recentAttendances.slice(start, start + RECENT_PER_PAGE);
});

const SHORT_MONTHS_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const formatCompactDate = (iso: string | null | undefined): string => {
    if (!iso) return '-';
    const [year, month, day] = iso.split('-');
    const monthIdx = Number(month) - 1;
    if (!year || monthIdx < 0 || monthIdx > 11) return iso;
    return `${Number(day)} ${SHORT_MONTHS_ID[monthIdx]} ${year}`;
};

const visibleAttendancePages = computed(() => {
    const total = totalAttendancePages.value;
    const current = currentAttendancePage.value;
    if (total <= 5) {
        return Array.from({ length: total }, (_, idx) => idx + 1);
    }
    const start = Math.max(1, Math.min(current - 2, total - 4));
    return Array.from({ length: 5 }, (_, idx) => start + idx);
});

const submitOtherChoice = (): void => {
    otherForm.post(route('karyawan.absensi.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showOtherModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="Home Karyawan" />

    <KaryawanLayout title="Home Karyawan" hide-header full-bleed>
        <div class="overflow-hidden bg-white shadow-[0_10px_28px_-10px_rgba(27,117,188,0.16)] sm:rounded-3xl sm:border sm:border-sky-100/90">
            <section
                aria-labelledby="karyawan-greeting-heading"
                class="relative overflow-hidden bg-gradient-to-br px-4 pb-5 pt-4 text-white transition-colors duration-700 sm:px-6 sm:pt-5"
                :class="heroBackgroundClass"
            >
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden select-none">
                    <!-- Ambient soft glow matching time of day -->
                    <span
                        class="absolute right-1 -top-6 h-32 w-32 rounded-full blur-2xl transition-colors duration-700"
                        :class="{
                            'bg-amber-300/25': timePeriod === 'pagi',
                            'bg-yellow-200/25': timePeriod === 'siang',
                            'bg-orange-300/25': timePeriod === 'sore',
                            'bg-sky-300/15': timePeriod === 'malam',
                        }"
                    />

                    <!-- Cute flat weather-style illustration (pagi / siang / sore / malam) -->
                    <div class="sky-float absolute right-3 top-2.5 h-16 w-24 sm:right-5 sm:top-3 sm:h-[4.25rem] sm:w-24">
                        <svg
                            v-if="timePeriod === 'pagi'"
                            viewBox="0 0 96 76"
                            class="h-full w-full drop-shadow-sm"
                            fill="none"
                        >
                            <!-- Morning sun peeking behind soft cloud -->
                            <g class="sky-spin" style="transform-origin: 40px 32px">
                                <circle cx="40" cy="32" r="19" fill="#FBBF24" />
                                <circle cx="40" cy="32" r="22" stroke="#FDE68A" stroke-width="3" stroke-dasharray="5 6" stroke-linecap="round" />
                            </g>
                            <circle cx="40" cy="32" r="15" fill="#FDE68A" />
                            <path
                                d="M44 54H72C78.075 54 83 49.075 83 43C83 37.33 78.711 32.662 73.197 32.065C71.153 25.647 65.145 21 58.05 21C49.738 21 43 27.738 43 36.05C43 36.572 43.027 37.088 43.079 37.596C38.497 38.431 35 42.441 35 47.27C35 50.987 38.013 54 41.73 54H44Z"
                                fill="#F8FAFC"
                                fill-opacity="0.95"
                            />
                            <circle cx="24" cy="18" r="2" fill="#FEF08A" class="sky-twinkle" />
                            <circle cx="62" cy="12" r="1.5" fill="#FFFFFF" fill-opacity="0.8" class="sky-twinkle-delay" />
                        </svg>

                        <svg
                            v-else-if="timePeriod === 'siang'"
                            viewBox="0 0 96 76"
                            class="h-full w-full drop-shadow-sm"
                            fill="none"
                        >
                            <!-- Bright midday sun + fluffy clouds -->
                            <g class="sky-spin" style="transform-origin: 36px 29px">
                                <circle cx="36" cy="29" r="18" fill="#F59E0B" />
                                <circle cx="36" cy="29" r="22" stroke="#FDE047" stroke-width="3.5" stroke-dasharray="6 6" stroke-linecap="round" />
                            </g>
                            <circle cx="36" cy="29" r="14" fill="#FEF08A" />
                            <path
                                d="M42 54H74C79.523 54 84 49.523 84 44C84 38.803 80.036 34.532 74.966 34.046C73.012 28.204 67.498 24 61 24C52.716 24 46 30.716 46 39C46 39.42 46.017 39.836 46.051 40.247C41.522 41.095 38 45.069 38 49.85C38 52.142 39.858 54 42 54Z"
                                fill="#FFFFFF"
                                fill-opacity="0.96"
                            />
                            <path
                                d="M18 51H35C38.314 51 41 48.314 41 45C41 41.946 38.72 39.424 35.768 39.048C34.487 35.519 31.104 33 27.13 33C22.088 33 18 37.088 18 42.13C18 42.345 18.007 42.559 18.022 42.771C15.729 43.389 14 45.483 14 48C14 49.657 15.343 51 17 51H18Z"
                                fill="#E0F2FE"
                                fill-opacity="0.85"
                            />
                        </svg>

                        <svg
                            v-else-if="timePeriod === 'sore'"
                            viewBox="0 0 96 76"
                            class="h-full w-full drop-shadow-sm"
                            fill="none"
                        >
                            <!-- Warm sunset sun + soft rosy cloud -->
                            <circle cx="41" cy="34" r="19" fill="#FB923C" />
                            <circle cx="41" cy="34" r="15" fill="#FDBA74" />
                            <circle cx="41" cy="34" r="11" fill="#FDE68A" />
                            <path
                                d="M43 55H73C78.799 55 83.5 50.299 83.5 44.5C83.5 39.051 79.349 34.572 74.037 34.051C72.075 27.934 66.339 23.5 59.56 23.5C51.142 23.5 44.32 30.322 44.32 38.74C44.32 39.217 44.342 39.689 44.385 40.155C39.898 40.98 36.5 44.913 36.5 49.64C36.5 52.6 38.9 55 41.86 55H43Z"
                                fill="#FFF1F2"
                                fill-opacity="0.93"
                            />
                            <circle cx="24" cy="20" r="2" fill="#FED7AA" class="sky-twinkle" />
                            <circle cx="71" cy="17" r="1.8" fill="#FDE68A" class="sky-twinkle-delay" />
                        </svg>

                        <svg
                            v-else
                            viewBox="0 0 96 76"
                            class="h-full w-full drop-shadow-sm"
                            fill="none"
                        >
                            <!-- Crescent moon + soft night cloud + twinkling stars -->
                            <path
                                d="M51 17.5C43.2 19.2 37.5 26.2 37.5 34.5C37.5 44.165 45.335 52 55 52C58.88 52 62.466 50.737 65.367 48.599C57.697 48.273 51.5 41.95 51.5 34.2C51.5 27.32 56.31 21.564 62.755 20.114C59.468 17.997 55.34 16.92 51 17.5Z"
                                fill="#FDE68A"
                            />
                            <path
                                d="M38 56H68C73.523 56 78 51.523 78 46C78 40.803 74.036 36.532 68.966 36.046C67.012 30.204 61.498 26 55 26C46.716 26 40 32.716 40 41C40 41.42 40.017 41.836 40.051 42.247C35.522 43.095 32 47.069 32 51.85C32 54.142 33.858 56 36 56H38Z"
                                fill="#DBEAFE"
                                fill-opacity="0.92"
                            />
                            <path d="M26 24L27.2 27.2L30.4 28.4L27.2 29.6L26 32.8L24.8 29.6L21.6 28.4L24.8 27.2L26 24Z" fill="#FEF08A" class="sky-twinkle" />
                            <path d="M74 16L74.9 18.4L77.3 19.3L74.9 20.2L74 22.6L73.1 20.2L70.7 19.3L73.1 18.4L74 16Z" fill="#E0F2FE" class="sky-twinkle-delay" />
                            <circle cx="34" cy="14" r="1.6" fill="#FEF9C3" class="sky-twinkle-delay" />
                        </svg>
                    </div>
                </div>

                <div class="relative z-10 pr-24">
                    <button
                        type="button"
                        class="mb-1 inline-flex max-w-full cursor-pointer items-center gap-1.5 text-left text-[11.5px] font-semibold text-sky-100/95 transition hover:text-white focus:outline-none"
                        title="Ketuk untuk memperbarui lokasi"
                        @click="detectCurrentLocation(true)"
                    >
                        <MapPin
                            class="h-3.5 w-3.5 shrink-0 text-[#fde68a]"
                            :class="isDetectingLocation ? 'animate-pulse' : ''"
                            aria-hidden="true"
                        />
                        <span class="truncate">{{ locationLabel }}</span>
                    </button>

                    <h1 id="karyawan-greeting-heading" class="truncate font-hero text-xl font-extrabold leading-snug text-white sm:text-2xl">
                        Halo, {{ user?.name }}!
                    </h1>
                    <p class="mt-0.5 truncate text-xs font-semibold text-sky-100/90">
                        {{ greetingText }} &bull; {{ formattedDate }}
                    </p>
                </div>

                <div class="relative z-10 mt-4 flex items-center justify-between rounded-xl bg-black/15 px-3.5 py-2.5 ring-1 ring-white/15 backdrop-blur-sm">
                    <div class="flex items-center gap-2">
                        <Clock class="h-4 w-4 text-[#fde68a]" aria-hidden="true" />
                        <span class="font-hero text-sm font-extrabold tracking-wide text-white">
                            {{ liveClock }}
                        </span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold tracking-wide"
                        :class="
                            todayAttendance
                                ? STATUS_BADGES[todayAttendance.status]?.heroClass
                                : 'border-white/25 bg-white/15 text-sky-100'
                        "
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full"
                            :class="
                                todayAttendance
                                    ? STATUS_BADGES[todayAttendance.status]?.dotClass
                                    : 'bg-sky-200/80'
                            "
                            aria-hidden="true"
                        />
                        <span>
                            {{
                                todayAttendance
                                    ? `Status: ${STATUS_BADGES[todayAttendance.status]?.label}`
                                    : 'Belum Absen'
                            }}
                        </span>
                    </span>
                </div>
            </section>

            <div class="space-y-4 p-4 sm:p-5">
                <section aria-label="Absensi masuk dan keluar hari ini" class="rounded-2xl border border-sky-100 bg-sky-50/40 p-3.5 sm:p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-hero text-sm font-bold text-[#0f2342]">
                            Absensi Hari Ini
                        </h2>
                        <span class="text-[11px] font-semibold text-slate-500">
                            {{ formatIndonesianDate(todayAttendance?.attendance_date, formattedDate) }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-sky-100 bg-white p-3 shadow-2xs">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500">
                                <LogIn class="h-3.5 w-3.5 text-emerald-600" aria-hidden="true" />
                                <span>Jam Masuk</span>
                            </div>
                            <p class="mt-1 font-hero text-lg font-extrabold text-[#0f2342]">
                                {{ todayAttendance?.check_in_time ? `${todayAttendance.check_in_time} WIB` : '--:--' }}
                            </p>
                            <img
                                v-if="todayAttendance?.check_in_photo_url"
                                :src="todayAttendance.check_in_photo_url"
                                alt="Selfie absen masuk"
                                class="mt-2 h-14 w-full rounded-lg object-cover ring-1 ring-sky-100"
                            />
                        </div>

                        <div class="rounded-xl border border-sky-100 bg-white p-3 shadow-2xs">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500">
                                <LogOut class="h-3.5 w-3.5 text-[#c94270]" aria-hidden="true" />
                                <span>Jam Pulang</span>
                            </div>
                            <p class="mt-1 font-hero text-lg font-extrabold text-[#0f2342]">
                                {{ todayAttendance?.check_out_time ? `${todayAttendance.check_out_time} WIB` : '--:--' }}
                            </p>
                            <img
                                v-if="todayAttendance?.check_out_photo_url"
                                :src="todayAttendance.check_out_photo_url"
                                alt="Selfie absen pulang"
                                class="mt-2 h-14 w-full rounded-lg object-cover ring-1 ring-rose-100"
                            />
                        </div>
                    </div>

                    <div
                        v-if="todayAttendance?.notes || todayAttendance?.proof_url"
                        class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-100 bg-white px-3 py-1.5 text-xs font-medium text-slate-600"
                    >
                        <div class="flex min-w-0 items-center gap-1.5">
                            <FileText class="h-3.5 w-3.5 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                            <span class="truncate">{{ todayAttendance?.notes || 'Keterangan tercatat' }}</span>
                        </div>
                        <a
                            v-if="todayAttendance?.proof_url"
                            :href="todayAttendance.proof_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="shrink-0 rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10.5px] font-bold text-amber-800 hover:bg-amber-100"
                        >
                            Lihat Surat Dokter
                        </a>
                    </div>

                    <div class="mt-3.5 border-t border-sky-100/90 pt-3">
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="font-hero text-xs font-bold text-[#0f2342]">
                                Menu Cepat
                            </h3>
                            <span class="text-[10.5px] font-semibold text-slate-400">
                                Aksi absensi hari ini
                            </span>
                        </div>

                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            <button
                                v-for="item in quickMenuItems"
                                :key="item.key"
                                type="button"
                                class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-xl border px-1 py-2.5 shadow-2xs transition active:scale-[0.97]"
                                :class="item.tileClass"
                                @click="item.onClick"
                            >
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg"
                                    :class="item.iconWrapClass"
                                >
                                    <component :is="item.icon" class="h-4 w-4" aria-hidden="true" />
                                </span>
                                <span class="text-[11px] font-bold leading-none">
                                    {{ item.label }}
                                </span>
                            </button>
                        </div>
                    </div>
                </section>

                <div class="grid grid-cols-2 gap-3">
                    <Link
                        :href="route('karyawan.jadwal')"
                        class="rounded-2xl border border-sky-100 bg-white p-3.5 shadow-xs transition hover:border-sky-200 hover:bg-sky-50/40"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-[#1b75bc]">
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </div>
                        <p class="mt-2 text-[11px] font-bold text-slate-500">Jadwal Hari Ini</p>
                        <p class="mt-0.5 font-hero text-base font-extrabold text-[#0f2342]">
                            {{ todaySchedulesCount }} Pesanan
                        </p>
                    </Link>

                    <Link
                        :href="route('karyawan.pendapatan')"
                        class="rounded-2xl border border-emerald-100 bg-white p-3.5 shadow-xs transition hover:border-emerald-200 hover:bg-emerald-50/40"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                            <Wallet class="h-4 w-4" aria-hidden="true" />
                        </div>
                        <p class="mt-2 text-[11px] font-bold text-slate-500">Total Komisi</p>
                        <p class="mt-0.5 truncate font-hero text-base font-extrabold text-emerald-700">
                            {{ formatRupiah(commissionSummary.total) }}
                        </p>
                    </Link>
                </div>

                <section aria-labelledby="recent-att-heading" class="rounded-2xl border border-sky-100 bg-white p-3.5 shadow-xs sm:p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="recent-att-heading" class="font-hero text-sm font-bold text-[#0f2342]">
                            Riwayat Absensi Terakhir
                        </h2>
                        <span class="rounded-md border border-sky-100 bg-sky-50 px-2 py-0.5 text-[10.5px] font-bold text-[#155f99]">
                            {{ recentAttendances.length }} data
                        </span>
                    </div>

                    <div v-if="recentAttendances.length > 0" class="mt-2.5 space-y-2.5">
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-left text-[11px]">
                                <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">
                                    <tr>
                                        <th scope="col" class="w-8 px-2.5 py-2 text-center">No</th>
                                        <th scope="col" class="whitespace-nowrap px-2.5 py-2">Tanggal</th>
                                        <th scope="col" class="whitespace-nowrap px-2.5 py-2">Masuk / Pulang</th>
                                        <th scope="col" class="whitespace-nowrap px-2.5 py-2">Keterangan</th>
                                        <th scope="col" class="px-2.5 py-2 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr
                                        v-for="(item, idx) in paginatedRecentAttendances"
                                        :key="item.id"
                                        class="hover:bg-sky-50/40"
                                    >
                                        <td class="px-2.5 py-2 text-center font-bold text-slate-500">
                                            {{ (currentAttendancePage - 1) * RECENT_PER_PAGE + idx + 1 }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-2 font-bold text-[#0f2342]">
                                            <template
                                                v-if="
                                                    item.attendance_end_date &&
                                                    item.attendance_end_date !== item.attendance_date
                                                "
                                            >
                                                <p class="leading-snug">
                                                    {{ formatCompactDate(item.attendance_date) }} s/d
                                                    {{ formatCompactDate(item.attendance_end_date) }}
                                                </p>
                                                <p class="text-[10px] font-semibold text-teal-700">
                                                    {{ item.days_count }} hari
                                                </p>
                                            </template>
                                            <span v-else>
                                                {{ formatIndonesianDate(item.attendance_date, '-') }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-2 font-semibold text-slate-600">
                                            <span v-if="item.status === 'hadir'">
                                                {{ item.check_in_time || '--:--' }} &ndash; {{ item.check_out_time || '--:--' }}
                                            </span>
                                            <span v-else class="text-slate-400">-</span>
                                        </td>
                                        <td class="max-w-[140px] truncate px-2.5 py-2 font-medium text-slate-500">
                                            {{ item.notes || '-' }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-2 text-center">
                                            <span
                                                class="inline-block rounded-md border px-2 py-0.5 text-[10px] font-extrabold"
                                                :class="STATUS_BADGES[item.status]?.class"
                                            >
                                                {{ STATUS_BADGES[item.status]?.label }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            v-if="totalAttendancePages > 1"
                            class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-[11px] text-slate-500"
                        >
                            <p class="font-medium">
                                <span class="font-bold text-[#0f2342]">
                                    {{ (currentAttendancePage - 1) * RECENT_PER_PAGE + 1 }}–{{ Math.min(currentAttendancePage * RECENT_PER_PAGE, recentAttendances.length) }}
                                </span>
                                dari
                                <span class="font-bold text-[#0f2342]">{{ recentAttendances.length }}</span>
                            </p>

                            <nav aria-label="Navigasi halaman riwayat absensi" class="flex items-center gap-1">
                                <button
                                    type="button"
                                    aria-label="Halaman sebelumnya"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="currentAttendancePage <= 1"
                                    @click="currentAttendancePage--"
                                >
                                    <ChevronLeft class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                                <button
                                    v-for="p in visibleAttendancePages"
                                    :key="p"
                                    type="button"
                                    class="inline-flex h-7 min-w-[1.75rem] cursor-pointer items-center justify-center rounded-md border px-1.5 text-[11px] font-bold transition"
                                    :class="
                                        p === currentAttendancePage
                                            ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100'
                                    "
                                    @click="currentAttendancePage = p"
                                >
                                    {{ p }}
                                </button>
                                <button
                                    type="button"
                                    aria-label="Halaman berikutnya"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45"
                                    :disabled="currentAttendancePage >= totalAttendancePages"
                                    @click="currentAttendancePage++"
                                >
                                    <ChevronRight class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </nav>
                        </div>
                    </div>

                    <p v-else class="mt-2.5 text-center text-xs font-medium text-slate-400">
                        Belum ada riwayat absensi tercatat.
                    </p>
                </section>
            </div>
        </div>

        <Modal :show="showOtherModal" max-width="sm" @close="showOtherModal = false">
            <form class="p-4 sm:p-5" @submit.prevent="submitOtherChoice">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-hero text-base font-bold text-[#0f2342]">
                            {{ otherModalMode === 'cuti' ? 'Pengajuan Cuti' : 'Pengajuan Izin / Sakit' }}
                        </h3>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            {{
                                otherModalMode === 'cuti'
                                    ? 'Pilih rentang tanggal dan tuliskan keperluan cuti.'
                                    : 'Pilih jenis pengajuan Izin atau Sakit untuk hari ini.'
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100"
                        @click="showOtherModal = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div v-if="otherModalMode === 'cuti'" class="mt-3.5 space-y-2.5">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="cuti_start_date" class="block text-xs font-bold text-slate-700">
                                Dari Tanggal
                            </label>
                            <input
                                id="cuti_start_date"
                                v-model="otherForm.start_date"
                                type="date"
                                :min="currentMonthMinDate"
                                required
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200"
                                @change="handleCutiStartChange"
                            />
                        </div>
                        <div>
                            <label for="cuti_end_date" class="block text-xs font-bold text-slate-700">
                                Sampai Tanggal
                            </label>
                            <input
                                id="cuti_end_date"
                                v-model="otherForm.end_date"
                                type="date"
                                :min="otherForm.start_date || currentMonthMinDate"
                                required
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-200"
                                @change="otherForm.clearErrors('end_date')"
                            />
                        </div>
                    </div>

                    <InputError :message="otherForm.errors.start_date || otherForm.errors.end_date" />

                    <div
                        v-if="cutiDurationDays > 0"
                        class="flex items-center justify-between rounded-xl border border-teal-200 bg-teal-50/70 px-3 py-2 text-xs font-bold text-teal-800"
                    >
                        <span>Total Durasi Cuti</span>
                        <span>{{ cutiDurationDays }} hari</span>
                    </div>
                </div>

                <div v-if="otherModalMode === 'izin_sakit'" class="mt-3.5 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border text-xs font-bold transition"
                        :class="
                            otherForm.action_type === 'izin'
                                ? 'border-indigo-400 bg-indigo-50 text-indigo-700'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="setLeaveType('izin')"
                    >
                        Izin
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border text-xs font-bold transition"
                        :class="
                            otherForm.action_type === 'sakit'
                                ? 'border-amber-400 bg-amber-50 text-amber-800'
                                : 'border-slate-200 bg-white text-slate-600'
                        "
                        @click="setLeaveType('sakit')"
                    >
                        Sakit
                    </button>
                </div>

                <div class="mt-3">
                    <label for="other_notes" class="block text-xs font-bold text-slate-700">
                        Keterangan / Alasan
                    </label>
                    <textarea
                        id="other_notes"
                        v-model="otherForm.notes"
                        rows="3"
                        :placeholder="
                            otherModalMode === 'cuti'
                                ? 'Contoh: Cuti tahunan / acara keluarga...'
                                : otherForm.action_type === 'sakit'
                                  ? 'Contoh: Demam dan perlu istirahat sesuai anjuran dokter...'
                                  : 'Contoh: Keperluan keluarga mendesak...'
                        "
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-[#1b75bc] focus:outline-none focus:ring-2 focus:ring-sky-200"
                    />
                    <InputError class="mt-1" :message="otherForm.errors.notes" />
                </div>

                <div v-if="otherForm.action_type === 'sakit'" class="mt-3">
                    <label for="sakit_proof" class="block text-xs font-bold text-slate-700">
                        Upload Bukti Sakit / Surat Dokter
                    </label>
                    <input
                        id="sakit_proof"
                        ref="proofInputRef"
                        type="file"
                        accept="image/*,.pdf"
                        class="hidden"
                        @change="handleProofFileChange"
                    />

                    <div
                        v-if="!otherForm.proof"
                        role="button"
                        tabindex="0"
                        class="mt-1 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-amber-300 bg-amber-50/50 px-3 py-3 text-xs font-bold text-amber-800 transition hover:bg-amber-50"
                        @click="proofInputRef?.click()"
                        @keydown.enter.prevent="proofInputRef?.click()"
                    >
                        <Upload class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Pilih Foto Surat Dokter / Bukti (JPG, PNG, PDF)</span>
                    </div>

                    <div
                        v-else
                        class="mt-1 flex items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
                    >
                        <div class="flex min-w-0 items-center gap-1.5">
                            <FileText class="h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                            <span class="truncate">{{ otherForm.proof.name }}</span>
                        </div>
                        <button
                            type="button"
                            class="shrink-0 cursor-pointer rounded-md border border-amber-300 bg-white px-2 py-0.5 text-[11px] font-bold text-amber-800 hover:bg-amber-100"
                            @click="clearProofFile"
                        >
                            Hapus
                        </button>
                    </div>

                    <InputError class="mt-1" :message="otherForm.errors.proof" />
                </div>

                <button
                    type="submit"
                    :disabled="otherForm.processing"
                    class="mt-4 inline-flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl text-xs font-extrabold text-white shadow-sm transition disabled:opacity-50"
                    :class="
                        otherModalMode === 'cuti'
                            ? 'bg-teal-600 hover:bg-teal-700'
                            : otherForm.action_type === 'sakit'
                              ? 'bg-amber-600 hover:bg-amber-700'
                              : 'bg-indigo-600 hover:bg-indigo-700'
                    "
                >
                    <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                    <span>{{ otherForm.processing ? 'Menyimpan...' : 'Kirim Pengajuan' }}</span>
                </button>
            </form>
        </Modal>

        <Modal :show="showHolidayModal" max-width="sm" @close="showHolidayModal = false">
            <form class="p-4 sm:p-5" @submit.prevent="submitHoliday">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-hero text-base font-bold text-[#0f2342]">
                            Pilih Tanggal Libur
                        </h3>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">
                            Pilih tanggal libur karyawan (maksimal 3x dalam 1 bulan).
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100"
                        @click="showHolidayModal = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div
                    class="mt-3 flex items-center justify-between rounded-xl border px-3 py-2 text-xs font-bold"
                    :class="
                        isHolidayQuotaFull
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : 'border-violet-200 bg-violet-50/70 text-violet-800'
                    "
                >
                    <span>Kuota Libur {{ selectedHolidayMonthLabel }}</span>
                    <span>{{ selectedMonthHolidays.length }} / {{ MAX_MONTHLY_HOLIDAYS }} Terpakai</span>
                </div>

                <div
                    v-if="editingHoliday"
                    class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
                >
                    <span>
                        Mengganti tanggal: <strong>{{ formatIndonesianDate(editingHoliday.date, editingHoliday.date) }}</strong>
                    </span>
                    <button
                        type="button"
                        class="shrink-0 cursor-pointer rounded-md border border-amber-300 bg-white px-2 py-0.5 text-[11px] font-bold text-amber-800 hover:bg-amber-100"
                        @click="cancelEditHoliday"
                    >
                        Batal Edit
                    </button>
                </div>

                <div class="mt-3">
                    <div class="flex items-center justify-between gap-2">
                        <label for="holiday_date" class="block text-xs font-bold text-slate-700">
                            {{ editingHoliday ? 'Pilih Tanggal Pengganti' : 'Tanggal Libur' }}
                        </label>
                        <span class="text-[11px] font-semibold text-violet-700">
                            {{ selectedHolidayMonthLabel }}
                        </span>
                    </div>
                    <input
                        id="holiday_date"
                        v-model="holidayForm.attendance_date"
                        type="date"
                        :min="currentMonthMinDate"
                        required
                        class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-200"
                        @change="holidayForm.clearErrors('attendance_date')"
                    />
                    <InputError class="mt-1" :message="holidayForm.errors.attendance_date" />
                    <p v-if="isHolidayBeforeCurrentMonth" class="mt-1 text-[11px] font-semibold text-rose-600">
                        Tanggal libur tidak boleh dipilih pada bulan yang sudah lewat.
                    </p>
                    <p v-else-if="isHolidayDuplicateDate" class="mt-1 text-[11px] font-semibold text-rose-600">
                        Tanggal ini sudah dipilih sebagai hari libur dan tidak dapat dipilih dua kali.
                    </p>
                    <p v-else-if="isHolidayUnchangedEdit" class="mt-1 text-[11px] font-semibold text-amber-700">
                        Pilih tanggal baru untuk mengganti tanggal libur ini.
                    </p>
                </div>

                <div v-if="selectedMonthHolidays.length > 0" class="mt-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-bold text-slate-500">
                            Tanggal libur bulan {{ selectedHolidayMonthLabel }}
                        </p>
                        <span class="text-[10.5px] font-semibold text-violet-700">
                            {{ selectedMonthHolidays.length }} tanggal
                        </span>
                    </div>
                    <div class="mt-1.5 max-h-40 divide-y divide-violet-100 overflow-y-auto rounded-xl border border-violet-200/90 bg-white">
                        <div
                            v-for="(item, idx) in selectedMonthHolidays"
                            :key="item.id"
                            class="flex items-center justify-between gap-2 px-3 py-2 text-xs font-bold transition"
                            :class="
                                editingHoliday?.id === item.id
                                    ? 'bg-amber-50/90 text-amber-900'
                                    : 'text-[#0f2342] hover:bg-violet-50/50'
                            "
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="w-4 shrink-0 text-center text-[11px] font-extrabold text-violet-500">
                                    {{ idx + 1 }}.
                                </span>
                                <span class="truncate">{{ formatIndonesianDate(item.date, item.date) }}</span>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button
                                    type="button"
                                    title="Edit tanggal libur"
                                    aria-label="Edit tanggal libur"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-700 transition hover:bg-violet-600 hover:text-white"
                                    @click="startEditHoliday(item)"
                                >
                                    <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    title="Hapus tanggal libur"
                                    aria-label="Hapus tanggal libur"
                                    :disabled="deletingHolidayId === item.id"
                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white disabled:opacity-45"
                                    @click="deleteHoliday(item)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="
                        holidayForm.processing ||
                        isHolidayBeforeCurrentMonth ||
                        isHolidayDuplicateDate ||
                        isHolidayUnchangedEdit
                    "
                    class="mt-4 inline-flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-violet-600 text-xs font-extrabold text-white shadow-sm transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                    <span>
                        {{
                            holidayForm.processing
                                ? 'Menyimpan...'
                                : editingHoliday
                                  ? 'Simpan Perubahan Tanggal'
                                  : 'Simpan Tanggal Libur'
                        }}
                    </span>
                </button>
            </form>
        </Modal>
    </KaryawanLayout>
</template>

<style scoped>
@keyframes skyFloat {
    0%,
    100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-4px);
    }
}

@keyframes skyTwinkle {
    0%,
    100% {
        opacity: 0.45;
        transform: scale(0.92);
    }
    50% {
        opacity: 1;
        transform: scale(1.08);
    }
}

@keyframes skySpin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.sky-float {
    animation: skyFloat 4.2s ease-in-out infinite;
}

.sky-twinkle {
    animation: skyTwinkle 2.8s ease-in-out infinite;
    transform-origin: center;
}

.sky-twinkle-delay {
    animation: skyTwinkle 3.2s ease-in-out 1.1s infinite;
    transform-origin: center;
}

.sky-spin {
    animation: skySpin 28s linear infinite;
}

@media (prefers-reduced-motion: reduce) {
    .sky-float,
    .sky-twinkle,
    .sky-twinkle-delay,
    .sky-spin {
        animation: none;
    }
}
</style>

