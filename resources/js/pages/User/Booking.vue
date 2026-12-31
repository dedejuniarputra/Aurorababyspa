<script setup lang="ts">
import BookingTreatmentCard from '@/components/BookingTreatmentCard.vue';
import InputError from '@/components/InputError.vue';
import Modal from '@/components/Modal.vue';
import UserLayout from '@/layouts/UserLayout.vue';
import { buildBookingWhatsAppUrl } from '@/lib/bookingWhatsApp';
import {
    MONTH_NAMES_ID,
    formatChildAge,
    formatIndonesianDate,
    formatIndonesianWeekday,
    formatRupiah,
    toLocalIsoDate,
} from '@/lib/dateFormat';
import {
    TREATMENTS,
    getTreatmentCategoryOptions,
    type TreatmentCategory,
    type TreatmentItem,
} from '@/lib/treatmentFilter';
import { animateSlide, markBackNavigation } from '@/lib/userPageMotion';
import type { SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Calendar,
    CalendarCheck,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Clock,
    Copy,
    Info,
    MessageCircle,
    Pencil,
    QrCode,
    Sparkles,
    TicketPercent,
    User,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';

interface DateOverrideRule {
    closed: boolean;
    disabled_hours: number[];
}

interface BookingSchedulePayload {
    start_hour: number;
    end_hour: number;
    disabled_hours: number[];
    date_overrides?: Record<string, DateOverrideRule>;
    max_slots_per_time: number;
    time_slots: string[];
    range_label: string;
}

const DEFAULT_TIME_SLOTS = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];

const props = withDefaults(
    defineProps<{
        treatmentId?: string | null;
        treatments?: TreatmentItem[];
        bookedSlots?: Record<string, number>;
        maxSlotsPerTime?: number;
        bookingSchedule?: BookingSchedulePayload;
    }>(),
    {
        treatmentId: null,
        treatments: undefined,
        bookedSlots: () => ({}),
        maxSlotsPerTime: 2,
        bookingSchedule: () => ({
            start_hour: 9,
            end_hour: 20,
            disabled_hours: [],
            date_overrides: {},
            max_slots_per_time: 2,
            time_slots: ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            range_label: '09:00 - 20:00',
        }),
    },
);

const catalog = computed<TreatmentItem[]>(() => (props.treatments?.length ? props.treatments : TREATMENTS));

const page = usePage<{ auth: SharedData['auth'] }>();
const user = computed(() => page.props.auth.user);

const STEPS = [
    { id: 1, label: 'Data' },
    { id: 2, label: 'Layanan' },
    { id: 3, label: 'Jadwal' },
    { id: 4, label: 'Konfirmasi' },
    { id: 5, label: 'Bayar' },
] as const;

const PAYMENT_DURATION_MS = 10 * 60 * 1000;
const CONFIRM_UNLOCK_DELAY_MS = 10 * 1000;
const DP_MIN_AMOUNT = 50_000;

const BRI_BANK = {
    bankName: 'Bank Rakyat Indonesia (BRI)',
    accountNumber: '339801027028534',
    accountHolder: 'Fenta Nida Romadhon',
} as const;

const WEEKDAYS_ID = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as const;
const SLOT_LEGEND = [
    { label: 'Dipilih', swatch: 'border-[#1b75bc] bg-[#1b75bc]' },
    { label: 'Tersedia', swatch: 'border-emerald-200 bg-emerald-50' },
    { label: 'Penuh', swatch: 'border-amber-200 bg-amber-50' },
    { label: 'Tutup', swatch: 'border-rose-200 bg-rose-50' },
] as const;

const now = new Date();
const todayIso = toLocalIsoDate(now);

const OUTLET_POLICIES = [
    'Pasien diperbolehkan reschedule atau cancel maksimal H-1 atau kurang dari 24 jam dari jadwal yang sudah dipesan, nantinya pembayaran DP/Lunas akan direfund. Harap konfirmasi ke admin langsung.',
    'Jika booking di hari H, reschedule diperbolehkan maksimal sebelum 1 jam dari jadwal yang sudah dipesan, harap konfirmasi ke admin langsung. Jika kurang dari 1 jam tidak ada konfirmasi ke admin, pembayaran DP/Lunas otomatis hangus.',
    'Pembayaran DP/Lunas akan hangus jika pasien cancel atau mendadak reschedule pada hari H atau kurang dari waktu 24 jam tanpa adanya konfirmasi ke admin.',
    'Dimohon untuk maksimal telat tidak lebih dari 10 menit dari jam yang sudah dipesan. Jika telat lebih dari 15 menit tidak ada penambahan durasi treatment.',
] as const;

const currentStep = ref(1);
const showPolicyModal = ref(false);
const showConfirmModal = ref(false);
const showPaidConfirmModal = ref(false);
const policyAccepted = ref(false);
const policyError = ref('');
const isDraftReady = ref(false);

const draftKey = computed(() => `aurora_booking_draft_${user.value?.id ?? 'guest'}`);
const entryTreatmentId = props.treatmentId ?? null;

const confirmOutletPolicy = () => {
    if (!policyAccepted.value) {
        policyError.value = 'Centang persetujuan terlebih dahulu bahwa Anda sudah membaca Kebijakan Outlet.';
        return;
    }

    policyError.value = '';
    showPolicyModal.value = false;
};
const initialTreatmentId = catalog.value.find((item) => item.id === props.treatmentId)?.id ?? catalog.value[0]?.id ?? '';
const selectedTreatmentIds = ref<string[]>(initialTreatmentId ? [initialTreatmentId] : []);
const activeCategory = ref<TreatmentCategory>('all');
const showAllTreatments = ref(false);

const selectedTreatments = computed<TreatmentItem[]>(() =>
    catalog.value.filter((item) => selectedTreatmentIds.value.includes(item.id)),
);

const filteredTreatments = computed<TreatmentItem[]>(() =>
    activeCategory.value === 'all'
        ? catalog.value
        : catalog.value.filter((item) => item.category === activeCategory.value),
);

const visibleTreatments = computed<TreatmentItem[]>(() =>
    showAllTreatments.value ? filteredTreatments.value : filteredTreatments.value.slice(0, 3),
);

const toggleTreatment = (id: string) => {
    clearErrors();
    selectedTreatmentIds.value = selectedTreatmentIds.value.includes(id)
        ? selectedTreatmentIds.value.filter((item) => item !== id)
        : [...selectedTreatmentIds.value, id];
};

const sumDigits = (values: string[]): number =>
    values.reduce((total, text) => total + Number(text.replace(/\D/g, '') || 0), 0);

const selectedTreatmentTitles = computed(() =>
    selectedTreatments.value.map((item) => item.title).join(', '),
);

// shortcut: client-side promo voucher map until backend voucher validation ships
const PROMO_VOUCHERS: Record<string, number> = {
    AURORA10: 10,
    BABY15: 15,
    MOM5: 5,
};
const voucherInput = ref('');
const appliedVoucher = ref('');
const voucherError = ref('');

const subtotalAmount = computed(() => sumDigits(selectedTreatments.value.map((item) => item.price)));
const discountPercent = computed(() => PROMO_VOUCHERS[appliedVoucher.value] ?? 0);
const discountAmount = computed(() => Math.round((subtotalAmount.value * discountPercent.value) / 100));
const taxAmount = computed(() => Math.round((subtotalAmount.value - discountAmount.value) * 0.05));
const grandTotalAmount = computed(() => subtotalAmount.value - discountAmount.value + taxAmount.value);

const paymentType = ref<'dp' | 'lunas'>('dp');
const paymentMethod = ref<'bri' | 'qris'>('bri');
const paymentDeadlineMs = ref(0);
const paymentSubmitted = ref(false);
const nowMs = ref(Date.now());
const copiedAccount = ref(false);

const payableAmount = computed(() =>
    paymentType.value === 'dp' ? Math.min(DP_MIN_AMOUNT, grandTotalAmount.value) : grandTotalAmount.value,
);

const remainingSeconds = computed(() =>
    paymentDeadlineMs.value > 0 ? Math.max(0, Math.ceil((paymentDeadlineMs.value - nowMs.value) / 1000)) : 0,
);

const countdownLabel = computed(() => {
    const mins = Math.floor(remainingSeconds.value / 60);
    const secs = remainingSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const isPaymentExpired = computed(
    () => currentStep.value === 5 && !paymentSubmitted.value && remainingSeconds.value === 0,
);

const confirmUnlockRemaining = computed(() => {
    if (paymentDeadlineMs.value === 0) return 0;
    const unlockAtMs = paymentDeadlineMs.value - PAYMENT_DURATION_MS + CONFIRM_UNLOCK_DELAY_MS;
    return Math.max(0, Math.ceil((unlockAtMs - nowMs.value) / 1000));
});

const copyBriAccount = async () => {
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(BRI_BANK.accountNumber);
        } else {
            const input = document.createElement('textarea');
            input.value = BRI_BANK.accountNumber;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
        }
        copiedAccount.value = true;
        setTimeout(() => {
            copiedAccount.value = false;
        }, 2000);
    } catch {
        // Ignore clipboard denial on restricted contexts
    }
};

const applyVoucher = () => {
    const code = voucherInput.value.trim().toUpperCase();
    voucherError.value = '';
    if (!code) {
        voucherError.value = 'Masukkan kode voucher terlebih dahulu.';
        return;
    }
    if (!(code in PROMO_VOUCHERS)) {
        voucherError.value = 'Kode voucher tidak ditemukan atau sudah tidak berlaku.';
        return;
    }
    appliedVoucher.value = code;
    voucherInput.value = code;
};

const removeVoucher = () => {
    appliedVoucher.value = '';
    voucherInput.value = '';
    voucherError.value = '';
};

const totalDurationLabel = computed(() => `${sumDigits(selectedTreatments.value.map((item) => item.duration))} Menit`);

const isMomTreatment = computed(
    () => selectedTreatments.value.length > 0 && selectedTreatments.value.every((item) => item.category === 'mom'),
);
const childBirthDateFormatted = computed(() => formatIndonesianDate(user.value?.child_birth_date));
const childAgeLabel = computed(() => formatChildAge(user.value?.child_birth_date, { emptyLabel: 'Belum diisi' }));

const isProfileComplete = computed(() =>
    Boolean(
        user.value?.name?.trim() &&
            user.value?.phone?.trim() &&
            user.value?.child_name?.trim() &&
            user.value?.child_birth_date,
    ),
);

const profileSummaryRows = computed(() => [
    { label: 'Nama Orang Tua', value: user.value?.name?.trim() || '' },
    { label: 'Nama Lengkap Anak', value: user.value?.child_name?.trim() || '' },
    { label: 'Tanggal Lahir Anak', value: user.value?.child_birth_date ? childBirthDateFormatted.value : '' },
    { label: 'Usia Anak', value: user.value?.child_birth_date ? childAgeLabel.value : '' },
    { label: 'Nomor WhatsApp / Telepon', value: user.value?.phone?.trim() || '' },
]);

const form = reactive({
    visitDate: todayIso,
    visitTime: '' as string,
    notes: '',
});

const calendarCursor = reactive({
    year: now.getFullYear(),
    month: now.getMonth(),
});

const syncCalendarToDate = (iso: string) => {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
    if (!match) return;
    calendarCursor.year = Number(match[1]);
    calendarCursor.month = Number(match[2]) - 1;
};

const canGoPrevMonth = computed(
    () =>
        calendarCursor.year > now.getFullYear() ||
        (calendarCursor.year === now.getFullYear() && calendarCursor.month > now.getMonth()),
);

const shiftCalendarMonth = (delta: number) => {
    if (delta < 0 && !canGoPrevMonth.value) return;
    const target = new Date(calendarCursor.year, calendarCursor.month + delta, 1);
    calendarCursor.year = target.getFullYear();
    calendarCursor.month = target.getMonth();
};

const liveDateOverrides = ref<Record<string, DateOverrideRule>>({
    ...(props.bookingSchedule?.date_overrides ?? {}),
});

const isDateClosedOverride = (iso: string): boolean => Boolean(liveDateOverrides.value[iso]?.closed);

const calendarDays = computed(() => {
    const { year, month } = calendarCursor;
    const firstWeekday = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const cells: ({ day: number; iso: string; closed: boolean; disabled: boolean } | null)[] = Array.from(
        { length: firstWeekday },
        () => null,
    );

    for (let day = 1; day <= totalDays; day += 1) {
        const iso = toLocalIsoDate(new Date(year, month, day));
        const closed = isDateClosedOverride(iso);
        cells.push({ day, iso, closed, disabled: iso < todayIso || closed });
    }
    return cells;
});

type SlotStatus = 'available' | 'full' | 'closed';

const liveBookedSlots = ref<Record<string, number>>({ ...props.bookedSlots });
const liveMaxSlots = ref<number>(Math.max(1, props.maxSlotsPerTime));
const liveTimeSlots = ref<string[]>(
    props.bookingSchedule?.time_slots?.length ? [...props.bookingSchedule.time_slots] : [...DEFAULT_TIME_SLOTS],
);
const liveRangeLabel = ref<string>(props.bookingSchedule?.range_label || '09:00 - 20:00');

watch(
    () => props.bookedSlots,
    (next) => {
        liveBookedSlots.value = { ...(next ?? {}) };
    },
    { deep: true },
);

watch(
    () => props.maxSlotsPerTime,
    (next) => {
        liveMaxSlots.value = Math.max(1, next ?? 2);
    },
);

watch(
    () => props.bookingSchedule,
    (next) => {
        if (next?.time_slots?.length) {
            liveTimeSlots.value = [...next.time_slots];
        }
        if (next?.range_label) {
            liveRangeLabel.value = next.range_label;
        }
        liveDateOverrides.value = { ...(next?.date_overrides ?? {}) };
    },
    { deep: true },
);

const isSelectedDateClosed = computed(() => isDateClosedOverride(form.visitDate));

const slotOptions = computed(() => {
    const currentNow = new Date(nowMs.value);
    const isToday = form.visitDate === toLocalIsoDate(currentNow);
    const currentHour = currentNow.getHours();
    const maxSlots = liveMaxSlots.value;
    const dateOverride = liveDateOverrides.value[form.visitDate];

    return liveTimeSlots.value.map((time) => {
        const slotHour = Number(time.slice(0, 2));
        const booked = liveBookedSlots.value[`${form.visitDate}|${time}`] ?? 0;
        const remaining = Math.max(0, maxSlots - booked);

        if (dateOverride?.closed) {
            return {
                time,
                status: 'closed' as SlotStatus,
                sublabel: 'Libur',
                classes: 'cursor-not-allowed border-rose-200/90 bg-rose-50/80 text-rose-500 opacity-85',
            };
        }

        if (dateOverride?.disabled_hours?.includes(slotHour) || (isToday && slotHour <= currentHour)) {
            return {
                time,
                status: 'closed' as SlotStatus,
                sublabel: 'Tutup',
                classes: 'cursor-not-allowed border-rose-200/90 bg-rose-50/80 text-rose-500 opacity-85',
            };
        }

        if (remaining <= 0) {
            return {
                time,
                status: 'full' as SlotStatus,
                sublabel: 'Penuh',
                classes: 'cursor-not-allowed border-amber-200/90 bg-amber-50/80 text-amber-700 opacity-85',
            };
        }

        return {
            time,
            status: 'available' as SlotStatus,
            sublabel: `${remaining} Slot`,
            classes: 'cursor-pointer border-emerald-200/90 bg-emerald-50/70 text-emerald-700 hover:border-emerald-300',
        };
    });
});

const errors = reactive<Record<string, string>>({});

const pruneUnavailableSelectedTime = (): void => {
    if (!form.visitTime) return;
    const currentSlot = slotOptions.value.find((slot) => slot.time === form.visitTime);
    if (currentSlot && currentSlot.status !== 'available') {
        form.visitTime = '';
        errors.visitTime = 'Slot jam yang Anda pilih sudah penuh/tutup. Silakan pilih jam lain.';
    }
};

const refreshSlotAvailability = async (): Promise<void> => {
    try {
        const response = await fetch(route('user.booking.slots'), {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        if (!response.ok) return;
        const data = (await response.json()) as {
            bookedSlots?: Record<string, number>;
            maxSlotsPerTime?: number;
            bookingSchedule?: BookingSchedulePayload;
        };
        if (data.bookedSlots) {
            liveBookedSlots.value = data.bookedSlots;
        }
        if (typeof data.maxSlotsPerTime === 'number' && data.maxSlotsPerTime > 0) {
            liveMaxSlots.value = data.maxSlotsPerTime;
        }
        if (data.bookingSchedule?.time_slots?.length) {
            liveTimeSlots.value = [...data.bookingSchedule.time_slots];
        }
        if (data.bookingSchedule?.range_label) {
            liveRangeLabel.value = data.bookingSchedule.range_label;
        }
        liveDateOverrides.value = { ...(data.bookingSchedule?.date_overrides ?? {}) };
        pruneUnavailableSelectedTime();
    } catch {
        // Keep last known slot state if offline/transient error
    }
};

const selectVisitDate = (iso: string) => {
    delete errors.visitDate;
    form.visitDate = iso;
    pruneUnavailableSelectedTime();
    void refreshSlotAvailability();
};

const selectVisitTime = (time: string) => {
    delete errors.visitTime;
    form.visitTime = time;
};

const bookingCode = ref('');
const submittingBooking = ref(false);
const submitError = ref('');

const formattedVisitDate = computed(() => formatIndonesianDate(form.visitDate, '-'));
const formattedVisitWeekday = computed(() => formatIndonesianWeekday(form.visitDate));

const validTreatmentIds = computed(() => new Set(catalog.value.map((item) => item.id)));
const categoryFilterOptions = computed(() => getTreatmentCategoryOptions(catalog.value));
const validCategories = computed(() => new Set<string>(categoryFilterOptions.value.map((item) => item.value)));

interface BookingDraft {
    entryTreatmentId: string | null;
    currentStep: number;
    policyAccepted: boolean;
    selectedTreatmentIds: string[];
    activeCategory: TreatmentCategory;
    visitDate: string;
    visitTime: string;
    notes: string;
    appliedVoucher: string;
    bookingCode: string;
    paymentType: 'dp' | 'lunas';
    paymentMethod: 'bri' | 'qris';
    paymentDeadlineMs: number;
    paymentSubmitted: boolean;
}

const clearBookingDraft = () => {
    try {
        sessionStorage.removeItem(draftKey.value);
    } catch {
        // Ignore storage restrictions
    }
};

const saveBookingDraft = () => {
    try {
        const payload: BookingDraft = {
            entryTreatmentId,
            currentStep: currentStep.value,
            policyAccepted: policyAccepted.value,
            selectedTreatmentIds: selectedTreatmentIds.value,
            activeCategory: activeCategory.value,
            visitDate: form.visitDate,
            visitTime: form.visitTime,
            notes: form.notes,
            appliedVoucher: appliedVoucher.value,
            bookingCode: bookingCode.value,
            paymentType: paymentType.value,
            paymentMethod: paymentMethod.value,
            paymentDeadlineMs: paymentDeadlineMs.value,
            paymentSubmitted: paymentSubmitted.value,
        };
        sessionStorage.setItem(draftKey.value, JSON.stringify(payload));
    } catch {
        // Ignore storage quota/restriction errors
    }
};

let countdownTimer: ReturnType<typeof setInterval> | null = null;
let slotPollTimer: ReturnType<typeof setInterval> | null = null;

const handleVisibilityOrFocus = (): void => {
    if (document.visibilityState === 'visible' && (currentStep.value === 3 || currentStep.value === 4)) {
        void refreshSlotAvailability();
    }
};

onMounted(() => {
    countdownTimer = setInterval(() => {
        nowMs.value = Date.now();
    }, 1000);

    slotPollTimer = setInterval(() => {
        if (currentStep.value === 3 || currentStep.value === 4) {
            void refreshSlotAvailability();
        }
    }, 5000);

    window.addEventListener('focus', handleVisibilityOrFocus);
    document.addEventListener('visibilitychange', handleVisibilityOrFocus);
    void refreshSlotAvailability();

    try {
        const raw = sessionStorage.getItem(draftKey.value);
        if (raw) {
            const draft = JSON.parse(raw) as Partial<BookingDraft>;
            const sameEntry = !entryTreatmentId || draft.entryTreatmentId === entryTreatmentId;

            if (sameEntry) {
                policyAccepted.value = Boolean(draft.policyAccepted);
                if (Array.isArray(draft.selectedTreatmentIds)) {
                    const matchedIds = draft.selectedTreatmentIds.filter((id) => validTreatmentIds.value.has(id));
                    if (matchedIds.length > 0) {
                        selectedTreatmentIds.value = matchedIds;
                    }
                }
                if (draft.activeCategory && validCategories.value.has(draft.activeCategory)) {
                    activeCategory.value = draft.activeCategory;
                }
                if (typeof draft.visitDate === 'string' && draft.visitDate >= todayIso) {
                    form.visitDate = draft.visitDate;
                    syncCalendarToDate(draft.visitDate);
                }
                if (typeof draft.visitTime === 'string' && liveTimeSlots.value.includes(draft.visitTime)) {
                    form.visitTime = draft.visitTime;
                }
                if (typeof draft.notes === 'string') {
                    form.notes = draft.notes;
                }
                if (typeof draft.appliedVoucher === 'string' && draft.appliedVoucher in PROMO_VOUCHERS) {
                    appliedVoucher.value = draft.appliedVoucher;
                    voucherInput.value = draft.appliedVoucher;
                }
                if (typeof draft.bookingCode === 'string' && draft.bookingCode.startsWith('TRS-')) {
                    bookingCode.value = draft.bookingCode;
                } else if (typeof draft.bookingCode === 'string' && draft.bookingCode) {
                    bookingCode.value = `TRS-${String(Math.floor(Math.random() * 1000)).padStart(3, '0')}`;
                }
                if (draft.paymentType === 'dp' || draft.paymentType === 'lunas') {
                    paymentType.value = draft.paymentType;
                }
                if (draft.paymentMethod === 'bri' || draft.paymentMethod === 'qris') {
                    paymentMethod.value = draft.paymentMethod;
                }
                if (typeof draft.paymentDeadlineMs === 'number' && Number.isFinite(draft.paymentDeadlineMs)) {
                    paymentDeadlineMs.value = draft.paymentDeadlineMs;
                }
                paymentSubmitted.value = Boolean(draft.paymentSubmitted);
                if (typeof draft.currentStep === 'number' && Number.isFinite(draft.currentStep)) {
                    const step = Math.min(5, Math.max(1, Math.trunc(draft.currentStep)));
                    currentStep.value = step === 5 && !bookingCode.value ? 4 : step;
                    if (currentStep.value === 5 && paymentDeadlineMs.value === 0) {
                        paymentDeadlineMs.value = Date.now() + PAYMENT_DURATION_MS;
                    }
                }
            }
        }
    } catch {
        // Ignore malformed draft and start fresh
    }

    isDraftReady.value = true;
    showPolicyModal.value = !policyAccepted.value;
});

watch(
    [
        currentStep,
        policyAccepted,
        selectedTreatmentIds,
        activeCategory,
        () => form.visitDate,
        () => form.visitTime,
        () => form.notes,
        appliedVoucher,
        bookingCode,
        paymentType,
        paymentMethod,
        paymentDeadlineMs,
        paymentSubmitted,
    ],
    () => {
        if (isDraftReady.value) saveBookingDraft();
    },
    { deep: true },
);

watch(currentStep, (step) => {
    if (step === 3 || step === 4) {
        void refreshSlotAvailability();
    }
});

onUnmounted(() => {
    if (countdownTimer) clearInterval(countdownTimer);
    if (slotPollTimer) clearInterval(slotPollTimer);
    window.removeEventListener('focus', handleVisibilityOrFocus);
    document.removeEventListener('visibilitychange', handleVisibilityOrFocus);
    if (currentStep.value === 5 && paymentSubmitted.value) clearBookingDraft();
});

const clearErrors = () => {
    for (const key of Object.keys(errors)) {
        delete errors[key];
    }
};

const validateCurrentStep = () => {
    clearErrors();

    if (currentStep.value === 1 && !isProfileComplete.value) {
        errors.profile = 'Silakan lengkapi seluruh data profil Anda terlebih dahulu sebelum melanjutkan booking.';
    }

    if (currentStep.value === 2) {
        if (selectedTreatmentIds.value.length === 0) {
            errors.treatment = 'Pilih minimal 1 layanan sebelum melanjutkan.';
        }
        if (!form.notes.trim()) {
            errors.notes = 'Keluhan & Catatan wajib diisi terlebih dahulu.';
        }
    }

    if (currentStep.value === 3) {
        if (!form.visitDate) errors.visitDate = 'Tanggal kunjungan wajib dipilih.';
        else if (form.visitDate < todayIso) errors.visitDate = 'Tanggal kunjungan minimal hari ini.';
        else if (isSelectedDateClosed.value) errors.visitDate = 'Tanggal kunjungan yang dipilih sedang libur / tutup.';
        const selectedSlot = slotOptions.value.find((slot) => slot.time === form.visitTime);
        if (!form.visitTime || !selectedSlot || selectedSlot.status !== 'available') {
            errors.visitTime = 'Jam kunjungan wajib dipilih dari slot yang tersedia.';
        }
    }

    return Object.keys(errors).length === 0;
};

const nextStep = () => {
    if (!validateCurrentStep()) return;

    if (currentStep.value === 4) {
        showConfirmModal.value = true;
        return;
    }

    if (currentStep.value < 5) {
        currentStep.value += 1;
    }
};

const proceedToPayment = () => {
    showConfirmModal.value = false;
    bookingCode.value = `TRS-${String(Math.floor(Math.random() * 1000)).padStart(3, '0')}`;
    nowMs.value = Date.now();
    paymentDeadlineMs.value = nowMs.value + PAYMENT_DURATION_MS;
    paymentSubmitted.value = false;
    currentStep.value = 5;
};

const whatsappConfirmUrl = computed(() =>
    buildBookingWhatsAppUrl({
        bookingCode: bookingCode.value,
        phone: user.value?.phone,
        parentName: user.value?.name,
        childName: user.value?.child_name,
        childBirthDate: user.value?.child_birth_date,
        visitDate: form.visitDate,
        visitTime: form.visitTime,
        notes: form.notes,
        treatments: selectedTreatments.value.map((item) => ({
            title: item.title,
            priceAmount: Number(item.price.replace(/\D/g, '') || 0),
        })),
        subtotalAmount: subtotalAmount.value,
        voucherCode: appliedVoucher.value,
        discountPercent: discountPercent.value,
        discountAmount: discountAmount.value,
        taxAmount: taxAmount.value,
        totalAmount: grandTotalAmount.value,
        paymentMethod: paymentMethod.value,
        paymentType: paymentType.value,
        paidAmount: payableAmount.value,
    }),
);

const submitPaymentConfirmation = () => {
    if (isPaymentExpired.value || confirmUnlockRemaining.value > 0) return;
    submitError.value = '';
    showPaidConfirmModal.value = true;
};

const confirmPaidAndOpenWhatsApp = () => {
    if (submittingBooking.value) return;
    window.open(whatsappConfirmUrl.value, '_blank', 'noopener,noreferrer');

    router.post(
        route('user.booking.store'),
        {
            booking_code: bookingCode.value,
            treatments: selectedTreatments.value.map((item) => ({
                id: item.id,
                title: item.title,
                price_amount: Number(item.price.replace(/\D/g, '') || 0),
                duration: item.duration,
            })),
            visit_date: form.visitDate,
            visit_time: form.visitTime,
            notes: form.notes.trim(),
            voucher_code: appliedVoucher.value || null,
            payment_type: paymentType.value,
            payment_method: paymentMethod.value,
        },
        {
            onStart: () => {
                submittingBooking.value = true;
                submitError.value = '';
            },
            onSuccess: () => {
                showPaidConfirmModal.value = false;
                paymentSubmitted.value = true;
                clearBookingDraft();
            },
            onError: (serverErrors) => {
                submitError.value = Object.values(serverErrors)[0] ?? 'Gagal menyimpan pesanan. Silakan periksa kembali data Anda.';
            },
            onFinish: () => {
                submittingBooking.value = false;
            },
        },
    );
};

const restartExpiredBooking = () => {
    paymentSubmitted.value = false;
    paymentDeadlineMs.value = 0;
    bookingCode.value = '';
    clearBookingDraft();
    currentStep.value = 1;
};

const prevStep = () => {
    clearErrors();
    if (currentStep.value === 1) {
        clearBookingDraft();
        markBackNavigation();
        router.visit(route('user.layanan'));
        return;
    }
    if (currentStep.value === 5 && !paymentSubmitted.value) {
        paymentDeadlineMs.value = 0;
        bookingCode.value = '';
        currentStep.value = 3;
        return;
    }
    if (currentStep.value > 1 && !paymentSubmitted.value) {
        currentStep.value -= 1;
    }
};

const goToStep = (step: number) => {
    if (currentStep.value === 5 || step >= currentStep.value) return;
    clearErrors();
    currentStep.value = step;
};

const stepContainerRef = ref<HTMLElement | null>(null);

watch(currentStep, (next, prev) => {
    if (!isDraftReady.value || next === prev) return;
    nextTick(() => {
        animateSlide(stepContainerRef.value, next < prev ? 'back' : 'forward');
        if (typeof window !== 'undefined') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });
});
</script>

<template>
    <Head title="Booking Layanan" />

    <UserLayout title="Booking Layanan" :back-href="route('user.layanan')">
        <div class="mx-auto w-full max-w-3xl space-y-4 sm:space-y-5">
            <nav
                aria-label="Alur booking"
                data-user-gsap
                class="rounded-2xl border border-sky-100/90 bg-white px-2.5 py-3.5 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:px-6 sm:py-4"
            >
                <ol class="grid grid-cols-5 items-start">
                    <li
                        v-for="step in STEPS"
                        :key="step.id"
                        class="relative flex flex-col items-center text-center"
                    >
                        <div
                            v-if="step.id < STEPS.length"
                            aria-hidden="true"
                            class="absolute left-1/2 top-4 h-[3px] w-full -translate-y-1/2 overflow-hidden bg-slate-200/90 sm:top-[18px]"
                        >
                            <span
                                class="block h-full rounded-full transition-all duration-300"
                                :class="
                                    currentStep > step.id
                                        ? 'w-full bg-[#1b75bc]'
                                        : currentStep === step.id
                                          ? 'w-1/2 bg-[#e25d88]'
                                          : 'w-0 bg-transparent'
                                "
                            />
                        </div>
                        <button
                            type="button"
                            :disabled="step.id >= currentStep || currentStep === 5"
                            class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full text-xs font-extrabold transition focus:outline-none focus:ring-2 focus:ring-sky-200 sm:h-9 sm:w-9 sm:text-[13px]"
                            :class="[
                                currentStep > step.id
                                    ? 'cursor-pointer bg-[#1b75bc] text-white shadow-sm ring-4 ring-white'
                                    : currentStep === step.id
                                      ? 'bg-[#e25d88] text-white shadow-sm ring-4 ring-rose-100'
                                      : 'cursor-default border border-slate-200 bg-white text-slate-400 ring-4 ring-white',
                            ]"
                            @click="goToStep(step.id)"
                        >
                            <Check v-if="currentStep > step.id" class="h-4 w-4 stroke-[2.5]" aria-hidden="true" />
                            <span v-else>{{ step.id }}</span>
                        </button>
                        <span
                            class="mt-2 px-0.5 text-[10px] font-bold leading-tight tracking-tight sm:text-xs sm:tracking-normal"
                            :class="
                                currentStep === step.id
                                    ? 'text-[#c94270]'
                                    : currentStep > step.id
                                      ? 'text-[#1b75bc]'
                                      : 'text-slate-400'
                            "
                        >
                            {{ step.label }}
                        </span>
                    </li>
                </ol>
            </nav>

            <div ref="stepContainerRef" data-user-gsap>
                <section
                    v-if="currentStep === 1"
                class="space-y-3 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#1b75bc]">
                            Alur 1 dari 5
                        </p>
                        <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                            Pastikan Data Anda
                        </h2>
                    </div>

                    <Link
                        :href="route('user.profile')"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50/70 px-2.5 py-1.5 text-xs font-bold text-[#1b75bc] transition hover:bg-sky-100/80 focus:outline-none focus:ring-2 focus:ring-sky-200"
                    >
                        <Pencil class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                        <span>Ubah Profil</span>
                    </Link>
                </div>

                <dl class="divide-y divide-sky-100/80 rounded-xl border border-sky-100 bg-[#f8fbff] px-3.5 text-xs sm:text-sm">
                    <div
                        v-for="row in profileSummaryRows"
                        :key="row.label"
                        class="flex items-center justify-between gap-3 py-2.5"
                    >
                        <dt class="text-slate-500">{{ row.label }}</dt>
                        <dd
                            class="text-right font-bold"
                            :class="row.value ? 'text-[#0f2342]' : 'text-rose-500'"
                        >
                            {{ row.value || 'Belum diisi' }}
                        </dd>
                    </div>
                </dl>

                <div
                    v-if="!isProfileComplete || errors.profile"
                    class="flex flex-col gap-2.5 rounded-xl border border-rose-200 bg-rose-50/70 p-3.5 text-xs text-rose-700 sm:flex-row sm:items-center sm:justify-between sm:text-[13px]"
                >
                    <div class="flex items-start gap-2">
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-rose-500" aria-hidden="true" />
                        <span>{{ errors.profile || 'Beberapa data profil masih kosong. Lengkapi data terlebih dahulu.' }}</span>
                    </div>
                    <Link
                        :href="route('user.profile')"
                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-[#c94270] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#b53360]"
                    >
                        Lengkapi Profil
                    </Link>
                </div>
            </section>

            <section
                v-else-if="currentStep === 2"
                class="space-y-5 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5"
            >
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#1b75bc]">
                        Alur 2 dari 5
                    </p>
                    <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                        Silahkan pilih layanan
                    </h2>
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-hero text-sm font-bold text-[#1b75bc]">
                            Layanan Terpilih <span class="text-rose-500" aria-hidden="true">*</span>
                        </h3>
                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-[#1b75bc]">
                            {{ selectedTreatments.length }} Item
                        </span>
                    </div>

                    <div v-if="selectedTreatments.length" class="space-y-2.5">
                        <BookingTreatmentCard
                            v-for="item in selectedTreatments"
                            :key="`selected-${item.id}`"
                            :treatment="item"
                            :selected="true"
                            @toggle="toggleTreatment"
                        />
                    </div>

                    <p
                        v-else
                        class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-4 text-center text-xs text-slate-500"
                    >
                        Belum ada layanan yang dipilih. Silakan pilih dari daftar di bawah.
                    </p>

                    <InputError :message="errors.treatment" />
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-hero text-sm font-bold text-[#0f2342]">
                            Tambah Layanan
                        </h3>
                        <button
                            v-if="filteredTreatments.length > 3"
                            type="button"
                            class="cursor-pointer text-xs font-bold text-[#e25d88] transition hover:text-[#c94270]"
                            @click="showAllTreatments = !showAllTreatments"
                        >
                            {{ showAllTreatments ? 'Tampilkan Sedikit' : 'Lihat Semua' }}
                        </button>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5 sm:gap-2">
                        <button
                            v-for="option in categoryFilterOptions"
                            :key="option.value"
                            type="button"
                            class="inline-flex min-w-0 cursor-pointer items-center justify-center rounded-full border px-1.5 py-1.5 text-center text-[11px] font-bold whitespace-nowrap transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 sm:px-3 sm:text-xs"
                            :class="
                                activeCategory === option.value
                                    ? 'border-[#1b75bc] bg-[#1b75bc] text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-sky-200'
                            "
                            @click="activeCategory = option.value"
                        >
                            <span class="truncate">{{ option.value === 'all' ? 'Semua' : option.label }}</span>
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <BookingTreatmentCard
                            v-for="item in visibleTreatments"
                            :key="`catalog-${item.id}`"
                            :treatment="item"
                            :selected="selectedTreatmentIds.includes(item.id)"
                            @toggle="toggleTreatment"
                        />
                    </div>
                </div>

                <div class="space-y-2">
                    <label for="booking-notes" class="block font-hero text-sm font-bold text-[#0f2342]">
                        Keluhan &amp; Catatan <span class="text-rose-500" aria-hidden="true">*</span>
                    </label>
                    <div
                        class="flex items-start gap-2.5 rounded-2xl border p-3.5 transition focus-within:border-[#1b75bc] focus-within:bg-white focus-within:ring-2 focus-within:ring-sky-100"
                        :class="
                            errors.notes
                                ? 'border-rose-300 bg-rose-50/40'
                                : 'border-slate-200/80 bg-slate-50/80'
                        "
                    >
                        <ClipboardList class="mt-0.5 h-4 w-4 shrink-0 text-[#e25d88]" aria-hidden="true" />
                        <textarea
                            id="booking-notes"
                            v-model="form.notes"
                            rows="3"
                            required
                            placeholder="Contoh: Anak sedang batuk pilek, kulit sensitif... (atau isi Tidak ada)"
                            class="w-full resize-none border-0 bg-transparent p-0 text-xs text-slate-800 placeholder:text-slate-400 focus:ring-0 sm:text-sm"
                            @input="delete errors.notes"
                        />
                    </div>
                    <InputError :message="errors.notes" />
                </div>
            </section>

            <section
                v-else-if="currentStep === 3"
                class="space-y-5 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5"
            >
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#1b75bc]">
                        Alur 3 dari 5
                    </p>
                    <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                        Pilih Jadwal Kunjungan
                    </h2>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-2xl border border-sky-200/80 bg-gradient-to-r from-sky-50/80 to-white px-3.5 py-3 shadow-[0_4px_12px_-6px_rgba(27,117,188,0.14)]">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            aria-hidden="true"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-100/80 text-[#1b75bc]"
                        >
                            <Calendar class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-600">
                                {{ formattedVisitWeekday || 'Jadwal Terpilih' }}
                            </p>
                            <p class="truncate font-hero text-sm font-bold text-[#0f2342] sm:text-[15px]">
                                {{ formattedVisitDate }}
                            </p>
                        </div>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-3.5 py-1.5 font-hero text-xs font-bold transition sm:text-sm"
                        :class="
                            form.visitTime
                                ? 'bg-[#1b75bc] text-white shadow-sm'
                                : 'border border-sky-200 bg-white text-slate-500'
                        "
                    >
                        {{ form.visitTime || 'Pilih Jam' }}
                    </span>
                </div>

                <div class="space-y-2.5">
                    <span class="block font-hero text-sm font-bold text-[#0f2342]">
                        Pilih Tanggal <span class="text-rose-500" aria-hidden="true">*</span>
                    </span>

                    <div class="rounded-2xl border border-sky-100/90 bg-gradient-to-b from-[#f7fbff] to-white p-3.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.9),0_8px_20px_-10px_rgba(27,117,188,0.16)] sm:p-4">
                        <div class="flex items-center justify-between gap-2">
                            <button
                                type="button"
                                aria-label="Bulan sebelumnya"
                                :disabled="!canGoPrevMonth"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl border border-sky-100 bg-white text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50 hover:text-[#1b75bc] disabled:cursor-not-allowed disabled:opacity-40"
                                @click="shiftCalendarMonth(-1)"
                            >
                                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                            </button>

                            <span class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                                {{ MONTH_NAMES_ID[calendarCursor.month] }} {{ calendarCursor.year }}
                            </span>

                            <button
                                type="button"
                                aria-label="Bulan berikutnya"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl border border-sky-100 bg-white text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50 hover:text-[#1b75bc]"
                                @click="shiftCalendarMonth(1)"
                            >
                                <ChevronRight class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="mt-3.5 grid grid-cols-7 gap-1.5 text-center text-[11px] font-bold">
                            <span
                                v-for="(dayName, idx) in WEEKDAYS_ID"
                                :key="dayName"
                                :class="idx === 0 ? 'text-rose-400' : 'text-slate-500'"
                            >
                                {{ dayName }}
                            </span>
                        </div>

                        <div class="mt-2 grid grid-cols-7 gap-1.5 sm:gap-2">
                            <template v-for="(cell, idx) in calendarDays" :key="cell ? cell.iso : `empty-${idx}`">
                                <span v-if="!cell" aria-hidden="true" />
                                <button
                                    v-else
                                    type="button"
                                    :disabled="cell.disabled"
                                    class="flex min-h-[38px] items-center justify-center rounded-xl border text-xs font-bold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 sm:min-h-[42px] sm:text-sm"
                                    :class="
                                        cell.closed
                                            ? 'cursor-not-allowed border-rose-200/80 bg-rose-50/70 text-rose-400 line-through'
                                            : cell.disabled
                                              ? 'cursor-not-allowed border-transparent bg-slate-50/70 text-slate-300'
                                              : form.visitDate === cell.iso
                                                ? 'cursor-pointer border-[#1b75bc] bg-gradient-to-b from-[#2a89d4] to-[#1b75bc] text-white shadow-[0_6px_14px_-4px_rgba(27,117,188,0.45)] ring-2 ring-sky-200/80'
                                                : cell.iso === todayIso
                                                  ? 'cursor-pointer border-sky-200 bg-sky-50/80 text-[#155f99] shadow-xs hover:-translate-y-0.5 hover:bg-sky-100/70 hover:shadow-sm'
                                                  : 'cursor-pointer border-sky-100/80 bg-white text-[#0f2342] shadow-[0_1px_3px_rgba(15,35,66,0.04)] hover:-translate-y-0.5 hover:border-sky-200 hover:bg-sky-50/60 hover:shadow-sm'
                                    "
                                    @click="selectVisitDate(cell.iso)"
                                >
                                    {{ cell.day }}
                                </button>
                            </template>
                        </div>
                    </div>

                    <InputError :message="errors.visitDate" />
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-hero text-sm font-bold text-[#0f2342]">
                            Pilih Jam <span class="text-rose-500" aria-hidden="true">*</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-400">
                            {{ liveRangeLabel }}
                        </span>
                    </div>

                    <div
                        v-if="isSelectedDateClosed"
                        class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"
                    >
                        Tanggal ini sedang libur / tutup seharian. Silakan pilih tanggal kunjungan lain.
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4 lg:grid-cols-6">
                        <button
                            v-for="slot in slotOptions"
                            :key="slot.time"
                            type="button"
                            :disabled="slot.status !== 'available'"
                            class="flex min-h-[58px] flex-col items-center justify-center rounded-2xl border px-2 py-2 text-center transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                            :class="
                                form.visitTime === slot.time
                                    ? 'cursor-pointer border-[#1b75bc] bg-[#1b75bc] text-white shadow-sm'
                                    : slot.classes
                            "
                            @click="selectVisitTime(slot.time)"
                        >
                            <span class="font-hero text-sm font-bold leading-tight sm:text-[15px]">
                                {{ slot.time }}
                            </span>
                            <span
                                class="mt-0.5 text-[11px] font-semibold leading-tight"
                                :class="form.visitTime === slot.time ? 'text-sky-50' : ''"
                            >
                                {{ slot.sublabel }}
                            </span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-1 text-xs font-semibold text-slate-600">
                        <span
                            v-for="legend in SLOT_LEGEND"
                            :key="legend.label"
                            class="inline-flex items-center gap-1.5"
                        >
                            <span
                                aria-hidden="true"
                                class="h-3.5 w-3.5 rounded border"
                                :class="legend.swatch"
                            />
                            <span>{{ legend.label }}</span>
                        </span>
                    </div>

                    <InputError :message="errors.visitTime" />
                </div>
            </section>

            <div v-else-if="currentStep === 4" class="space-y-4">
                <section class="space-y-3.5 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#1b75bc]">
                            Alur 4 dari 5
                        </p>
                        <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                            Konfirmasi Detail Booking
                        </h2>
                    </div>

                    <dl class="divide-y divide-sky-100/90 rounded-xl border border-sky-100 bg-[#f8fbff] px-3.5 text-[13px] sm:text-sm">
                        <div class="flex items-start justify-between gap-3 py-2.5">
                            <dt class="shrink-0 font-medium text-slate-600">Peserta</dt>
                            <dd class="text-right font-bold text-[#0f2342]">
                                {{ isMomTreatment ? user?.name : `${user?.child_name} (${childAgeLabel})` }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-3 py-2.5">
                            <dt class="shrink-0 font-medium text-slate-600">Orang Tua / WA</dt>
                            <dd class="text-right font-bold text-[#0f2342]">
                                {{ user?.name }} &middot; {{ user?.phone }}
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-3 py-2.5">
                            <dt class="shrink-0 font-medium text-slate-600">Layanan ({{ selectedTreatments.length }})</dt>
                            <dd class="text-right font-bold text-[#0f2342]">{{ selectedTreatmentTitles }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <dt class="font-medium text-slate-600">Estimasi Durasi</dt>
                            <dd class="text-right font-bold text-[#0f2342]">{{ totalDurationLabel }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <dt class="font-medium text-slate-600">Jadwal</dt>
                            <dd class="text-right font-bold text-[#155f99]">
                                {{ formattedVisitWeekday }}, {{ formattedVisitDate }} &middot; {{ form.visitTime }} WIB
                            </dd>
                        </div>
                        <div v-if="form.notes.trim()" class="flex items-start justify-between gap-3 py-2.5">
                            <dt class="shrink-0 font-medium text-slate-600">Keluhan &amp; Catatan</dt>
                            <dd class="text-right font-medium text-slate-800">{{ form.notes }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="space-y-2.5 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5">
                    <label for="booking-voucher" class="block font-hero text-[13px] font-bold text-[#0f2342] sm:text-sm">
                        Masukkan kode voucher anda, jika ada!
                    </label>

                    <div class="flex items-center gap-2.5">
                        <div class="flex min-w-0 flex-1 items-center gap-2.5 rounded-2xl border border-slate-200 bg-[#f8fbff] px-3.5 py-2.5 transition focus-within:border-[#1b75bc] focus-within:bg-white focus-within:ring-2 focus-within:ring-sky-100">
                            <TicketPercent class="h-4 w-4 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                            <input
                                id="booking-voucher"
                                v-model="voucherInput"
                                type="text"
                                :disabled="Boolean(appliedVoucher)"
                                placeholder="Kode Voucher"
                                class="w-full border-0 bg-transparent p-0 text-[13px] font-bold uppercase text-[#0f2342] placeholder:font-medium placeholder:normal-case placeholder:text-slate-500 focus:ring-0 disabled:text-[#0f2342] sm:text-sm"
                                @input="voucherError = ''"
                                @keyup.enter="applyVoucher"
                            />
                        </div>

                        <button
                            v-if="!appliedVoucher"
                            type="button"
                            class="inline-flex min-h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-2xl bg-[#1b75bc] px-5 py-2.5 text-[13px] font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-300 sm:text-sm"
                            @click="applyVoucher"
                        >
                            Pakai
                        </button>

                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-[44px] shrink-0 cursor-pointer items-center justify-center gap-1 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-[13px] font-bold text-rose-700 transition hover:bg-rose-100 sm:text-sm"
                            @click="removeVoucher"
                        >
                            <X class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Hapus</span>
                        </button>
                    </div>

                    <p v-if="appliedVoucher" class="text-[13px] font-semibold text-emerald-700">
                        Voucher {{ appliedVoucher }} aktif (-{{ discountPercent }}%).
                    </p>
                    <InputError :message="voucherError" />
                </section>

                <section class="space-y-3 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5">
                    <h3 class="font-hero text-sm font-bold text-[#0f2342] sm:text-base">
                        Rincian Pembayaran
                    </h3>

                    <dl class="divide-y divide-slate-200/70 border-t border-slate-200/70 text-[13px] sm:text-sm">
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="font-medium text-slate-600">Subtotal Layanan</dt>
                            <dd class="font-bold text-[#0f2342]">{{ formatRupiah(subtotalAmount) }}</dd>
                        </div>
                        <div v-if="discountAmount > 0" class="flex items-center justify-between gap-3 py-3">
                            <dt class="font-medium text-slate-600">Diskon Voucher ({{ discountPercent }}%)</dt>
                            <dd class="font-bold text-rose-600">- {{ formatRupiah(discountAmount) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="font-medium text-slate-600">PPN (5%)</dt>
                            <dd class="font-bold text-[#0f2342]">{{ formatRupiah(taxAmount) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 pt-3">
                            <dt class="font-hero font-bold text-[#0f2342]">Total Pembayaran</dt>
                            <dd class="font-hero text-base font-extrabold text-emerald-700 sm:text-lg">
                                {{ formatRupiah(grandTotalAmount) }}
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div v-else class="space-y-4">
                <section
                    v-if="!paymentSubmitted"
                    class="space-y-4 rounded-2xl border border-sky-100/90 bg-white p-4 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-5"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#1b75bc]">
                                Alur 5 dari 5
                            </p>
                            <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                                Pembayaran Booking
                            </h2>
                        </div>
                        <span class="rounded-full bg-sky-50 px-3 py-1 font-mono text-xs font-bold text-[#0f2342]">
                            {{ bookingCode }}
                        </span>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 rounded-2xl border px-3.5 py-3"
                        :class="
                            isPaymentExpired
                                ? 'border-rose-200 bg-rose-50/80'
                                : 'border-amber-200 bg-amber-50/80'
                        "
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                aria-hidden="true"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white shadow-sm"
                                :class="isPaymentExpired ? 'text-rose-600' : 'text-amber-600'"
                            >
                                <Clock class="h-4 w-4" />
                            </span>
                            <div class="min-w-0">
                                <p
                                    class="font-hero text-[13px] font-bold sm:text-sm"
                                    :class="isPaymentExpired ? 'text-rose-800' : 'text-[#0f2342]'"
                                >
                                    {{ isPaymentExpired ? 'Waktu Pembayaran Habis' : 'Batas Waktu Pembayaran' }}
                                </p>
                                <p class="text-xs font-medium text-slate-700">
                                    {{
                                        isPaymentExpired
                                            ? 'Silakan ulangi pemesanan untuk mendapatkan jadwal baru.'
                                            : 'Selesaikan pembayaran sebelum waktu berakhir.'
                                    }}
                                </p>
                            </div>
                        </div>

                        <span
                            class="shrink-0 rounded-xl border bg-white px-3 py-1.5 font-mono text-sm font-extrabold text-rose-700 shadow-sm sm:text-base"
                            :class="isPaymentExpired ? 'border-rose-300' : 'border-amber-300/90'"
                        >
                            {{ countdownLabel }}
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <span class="block font-hero text-sm font-bold text-[#0f2342]">
                            Pilih Opsi Pembayaran
                        </span>

                        <div class="grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                class="flex h-full cursor-pointer flex-col justify-between rounded-2xl border p-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                                :class="
                                    paymentType === 'dp'
                                        ? 'border-[#1b75bc] bg-sky-50/80 ring-1 ring-[#1b75bc]/20'
                                        : 'border-slate-300/80 bg-white hover:border-sky-300'
                                "
                                @click="paymentType = 'dp'"
                            >
                                <div class="flex w-full items-center justify-between gap-1">
                                    <span class="text-[13px] font-bold text-[#0f2342] sm:text-sm">Bayar DP</span>
                                    <span
                                        aria-hidden="true"
                                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border"
                                        :class="
                                            paymentType === 'dp'
                                                ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                                : 'border-slate-300 bg-white'
                                        "
                                    >
                                        <Check v-if="paymentType === 'dp'" class="h-2.5 w-2.5 stroke-[3]" />
                                    </span>
                                </div>
                                <p class="mt-1.5 font-hero text-sm font-extrabold text-[#155f99] sm:text-base">
                                    {{ formatRupiah(Math.min(DP_MIN_AMOUNT, grandTotalAmount)) }}
                                </p>
                                <p class="mt-1 whitespace-nowrap text-[11px] font-medium text-slate-700 sm:text-xs">
                                    Sisa bayar di outlet
                                </p>
                            </button>

                            <button
                                type="button"
                                class="flex h-full cursor-pointer flex-col justify-between rounded-2xl border p-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                                :class="
                                    paymentType === 'lunas'
                                        ? 'border-[#1b75bc] bg-sky-50/80 ring-1 ring-[#1b75bc]/20'
                                        : 'border-slate-300/80 bg-white hover:border-sky-300'
                                "
                                @click="paymentType = 'lunas'"
                            >
                                <div class="flex w-full items-center justify-between gap-1">
                                    <span class="text-[13px] font-bold text-[#0f2342] sm:text-sm">Bayar Lunas</span>
                                    <span
                                        aria-hidden="true"
                                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border"
                                        :class="
                                            paymentType === 'lunas'
                                                ? 'border-[#1b75bc] bg-[#1b75bc] text-white'
                                                : 'border-slate-300 bg-white'
                                        "
                                    >
                                        <Check v-if="paymentType === 'lunas'" class="h-2.5 w-2.5 stroke-[3]" />
                                    </span>
                                </div>
                                <p class="mt-1.5 font-hero text-sm font-extrabold text-emerald-700 sm:text-base">
                                    {{ formatRupiah(grandTotalAmount) }}
                                </p>
                                <p class="mt-1 whitespace-nowrap text-[11px] font-medium text-slate-700 sm:text-xs">
                                    Sesuai total tagihan
                                </p>
                            </button>
                        </div>

                        <p class="flex items-start gap-2 rounded-xl border border-sky-200/80 bg-sky-50/70 px-3 py-2 text-xs font-semibold text-[#0f2342]">
                            <Info class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#1b75bc]" aria-hidden="true" />
                            <span>Untuk keep jadwal treatment, wajib DP <span class="whitespace-nowrap">Rp 50.000</span>.</span>
                        </p>

                        <div class="flex items-center justify-between rounded-xl border border-sky-200/80 bg-[#f8fbff] px-3.5 py-2.5 text-[13px] sm:text-sm">
                            <span class="font-semibold text-[#0f2342]">Nominal Harus Dibayar</span>
                            <span class="font-hero text-base font-extrabold text-emerald-700 sm:text-lg">
                                {{ formatRupiah(payableAmount) }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <span class="block font-hero text-sm font-bold text-[#0f2342]">
                            Metode Pembayaran
                        </span>

                        <div class="grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                class="inline-flex min-h-[46px] cursor-pointer items-center justify-center gap-2 rounded-2xl border px-3 py-2 text-[13px] font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 sm:text-sm"
                                :class="
                                    paymentMethod === 'bri'
                                        ? 'border-[#1b75bc] bg-sky-50/80 text-[#0f2342] ring-1 ring-[#1b75bc]/20'
                                        : 'border-slate-300/80 bg-white text-[#0f2342] hover:border-sky-300'
                                "
                                @click="paymentMethod = 'bri'"
                            >
                                <svg
                                    viewBox="0 0 44 20"
                                    class="h-5 w-auto shrink-0"
                                    aria-hidden="true"
                                >
                                    <rect width="44" height="20" rx="4" fill="#00529C" />
                                    <text
                                        x="22"
                                        y="14"
                                        text-anchor="middle"
                                        fill="#FFFFFF"
                                        font-family="sans-serif"
                                        font-size="11"
                                        font-weight="800"
                                        letter-spacing="0.8"
                                    >
                                        BRI
                                    </text>
                                </svg>
                                <span>Transfer BRI</span>
                            </button>

                            <button
                                type="button"
                                class="inline-flex min-h-[46px] cursor-pointer items-center justify-center gap-2 rounded-2xl border px-3 py-2 text-[13px] font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 sm:text-sm"
                                :class="
                                    paymentMethod === 'qris'
                                        ? 'border-[#1b75bc] bg-sky-50/80 text-[#0f2342] ring-1 ring-[#1b75bc]/20'
                                        : 'border-slate-300/80 bg-white text-[#0f2342] hover:border-sky-300'
                                "
                                @click="paymentMethod = 'qris'"
                            >
                                <QrCode class="h-4 w-4 shrink-0 text-[#c94270]" aria-hidden="true" />
                                <span>QRIS</span>
                            </button>
                        </div>

                        <div
                            v-if="paymentMethod === 'bri'"
                            class="space-y-3 rounded-2xl border border-sky-200/80 bg-[#f8fbff] p-3.5 sm:p-4"
                        >
                            <div class="flex items-center gap-2.5">
                                <svg
                                    viewBox="0 0 48 22"
                                    class="h-6 w-auto shrink-0"
                                    aria-hidden="true"
                                >
                                    <rect width="48" height="22" rx="4" fill="#00529C" />
                                    <text
                                        x="24"
                                        y="15.5"
                                        text-anchor="middle"
                                        fill="#FFFFFF"
                                        font-family="sans-serif"
                                        font-size="12"
                                        font-weight="800"
                                        letter-spacing="1"
                                    >
                                        BRI
                                    </text>
                                </svg>
                                <div>
                                    <p class="font-hero text-[13px] font-bold text-[#0f2342] sm:text-sm">
                                        {{ BRI_BANK.bankName }}
                                    </p>
                                    <p class="text-xs font-semibold text-slate-700">
                                        a.n. {{ BRI_BANK.accountHolder }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 rounded-xl border border-sky-200 bg-white px-3.5 py-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-600">
                                        Nomor Rekening BRI
                                    </p>
                                    <p class="mt-0.5 truncate font-mono text-[15px] font-extrabold tracking-wider text-[#0f2342] sm:text-lg">
                                        {{ BRI_BANK.accountNumber }}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                                    :class="
                                        copiedAccount
                                            ? 'border-emerald-300 bg-emerald-50 text-emerald-700'
                                            : 'border-sky-300 bg-sky-50 text-[#155f99] hover:bg-sky-100'
                                    "
                                    @click="copyBriAccount"
                                >
                                    <Check v-if="copiedAccount" class="h-3.5 w-3.5" aria-hidden="true" />
                                    <Copy v-else class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>{{ copiedAccount ? 'Tersalin' : 'Salin' }}</span>
                                </button>
                            </div>

                            <p class="text-xs font-medium text-slate-700 sm:text-[13px]">
                                Transfer sebesar <strong class="whitespace-nowrap font-bold text-[#0f2342]">{{ formatRupiah(payableAmount) }}</strong> sebelum waktu habis.
                            </p>
                        </div>

                        <div
                            v-else
                            class="space-y-3 rounded-2xl border border-sky-200/80 bg-[#f8fbff] p-3.5 text-center sm:p-4"
                        >
                            <img
                                src="/images/qris.png"
                                alt="QRIS Aurora Baby Mom Spa"
                                class="mx-auto w-full max-w-[260px] rounded-xl border border-slate-200 bg-white shadow-sm sm:max-w-[280px]"
                            />
                            <p class="text-xs font-medium text-slate-700 sm:text-[13px]">
                                Scan QRIS &amp; masukkan nominal <strong class="whitespace-nowrap font-bold text-[#0f2342]">{{ formatRupiah(payableAmount) }}</strong>.
                            </p>
                        </div>
                    </div>
                </section>

                <section
                    v-else
                    class="rounded-2xl border border-sky-100/90 bg-white p-5 text-center shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] sm:p-7"
                >
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-4 ring-emerald-100/70">
                        <CheckCircle2 class="h-8 w-8" aria-hidden="true" />
                    </span>

                    <p class="mt-3 text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                        Alur 5 dari 5 &middot; Pembayaran Dikirim
                    </p>
                    <h2 class="mt-1 font-hero text-xl font-bold text-[#0f2342]">
                        Booking Menunggu Verifikasi!
                    </h2>
                    <p class="mt-1.5 text-[13px] font-medium text-slate-700 sm:text-sm">
                        Kode Referensi: <strong class="font-mono text-[#0f2342]">{{ bookingCode }}</strong>
                    </p>

                    <div class="mx-auto mt-4 max-w-md space-y-2 rounded-2xl border border-sky-200/80 bg-[#f8fbff] p-4 text-left text-[13px] sm:text-sm">
                        <div class="flex items-center gap-2 font-bold text-[#0f2342]">
                            <Sparkles class="h-4 w-4 shrink-0 text-[#c94270]" aria-hidden="true" />
                            <span>{{ selectedTreatmentTitles }}</span>
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 font-medium text-slate-700">
                            <span class="inline-flex items-center gap-1.5">
                                <Calendar class="h-3.5 w-3.5 text-[#155f99]" aria-hidden="true" />
                                {{ formattedVisitWeekday }}, {{ formattedVisitDate }} &middot; {{ form.visitTime }} WIB
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <User class="h-3.5 w-3.5 text-[#c94270]" aria-hidden="true" />
                                {{ isMomTreatment ? user?.name : user?.child_name }}
                            </span>
                        </div>
                        <p class="border-t border-sky-200/80 pt-2 text-[13px] font-bold text-emerald-700">
                            {{ paymentType === 'dp' ? 'DP' : 'Lunas' }} &middot; {{ formatRupiah(payableAmount) }} via
                            {{ paymentMethod === 'bri' ? 'Transfer Bank BRI' : 'QRIS' }}
                        </p>
                    </div>

                    <p class="mx-auto mt-3 max-w-md text-xs font-medium text-slate-600">
                        Mohon menunggu konfirmasi admin pada jam kerja ({{ liveRangeLabel }} WIB).
                    </p>

                    <div class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                        <a
                            :href="whatsappConfirmUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700"
                        >
                            <MessageCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Kirim Bukti ke WA Admin</span>
                        </a>
                        <Link
                            :href="route('user.layanan')"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-[#0f2342] transition hover:bg-slate-50"
                            @click="clearBookingDraft"
                        >
                            Kembali ke Layanan
                        </Link>
                        <Link
                            :href="route('user.home')"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#1b75bc] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#155f99]"
                            @click="clearBookingDraft"
                        >
                            Ke Halaman Home
                        </Link>
                    </div>
                </section>

                <div v-if="!paymentSubmitted">
                    <button
                        v-if="isPaymentExpired"
                        type="button"
                        class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl bg-[#e25d88] px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#d14c78]"
                        @click="restartExpiredBooking"
                    >
                        Ulangi Pemesanan
                    </button>

                    <div v-else class="grid grid-cols-[2fr_3fr] gap-3">
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/90 px-4 py-2.5 text-sm font-bold text-rose-700 shadow-sm transition hover:bg-rose-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-200"
                            @click="prevStep"
                        >
                            <X class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Batal</span>
                        </button>

                        <button
                            type="button"
                            :disabled="confirmUnlockRemaining > 0"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-xl px-5 py-2.5 text-sm font-bold transition focus:outline-none focus-visible:ring-2"
                            :class="
                                confirmUnlockRemaining > 0
                                    ? 'cursor-not-allowed bg-slate-200 text-slate-500'
                                    : 'cursor-pointer bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-300'
                            "
                            @click="submitPaymentConfirmation"
                        >
                            <Clock v-if="confirmUnlockRemaining > 0" class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <CheckCircle2 v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>
                                {{
                                    confirmUnlockRemaining > 0
                                        ? `Saya Sudah Bayar (${confirmUnlockRemaining}d)`
                                        : 'Saya Sudah Bayar'
                                }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
            </div>

            <div
                v-if="currentStep < 5"
                data-user-gsap
                class="grid grid-cols-[2fr_3fr] gap-3"
            >
                <button
                    type="button"
                    class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border px-4 py-2.5 text-sm font-bold shadow-sm transition focus:outline-none focus-visible:ring-2"
                    :class="
                        currentStep === 1
                            ? 'border-rose-200 bg-rose-50/90 text-rose-700 hover:bg-rose-100 focus-visible:ring-rose-200'
                            : 'border-slate-200 bg-white text-[#0f2342] hover:bg-slate-50 focus-visible:ring-sky-200'
                    "
                    @click="prevStep"
                >
                    <X v-if="currentStep === 1" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <ArrowLeft v-else class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ currentStep === 1 ? 'Batal' : 'Kembali' }}</span>
                </button>

                <button
                    type="button"
                    class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-[#e25d88] px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-rose-900/10 transition hover:bg-[#d14c78] focus:outline-none focus:ring-2 focus:ring-rose-300 focus:ring-offset-2"
                    @click="nextStep"
                >
                    <CalendarCheck v-if="currentStep === 4" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ currentStep === 4 ? 'Konfirmasi Booking' : 'Lanjut' }}</span>
                    <ArrowRight v-if="currentStep < 4" class="h-4 w-4 shrink-0" aria-hidden="true" />
                </button>
            </div>
        </div>

        <Modal :show="showPaidConfirmModal" max-width="sm" @close="showPaidConfirmModal = false">
            <div class="p-4 font-nunito sm:p-5">
                <div class="flex items-center gap-3">
                    <span
                        aria-hidden="true"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/80"
                    >
                        <CheckCircle2 class="h-5 w-5" />
                    </span>

                    <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                        Konfirmasi Pembayaran
                    </h2>
                </div>

                <p class="mt-3 text-[13px] font-medium leading-relaxed text-slate-700 sm:text-sm">
                    Pastikan transfer Anda sudah benar dan sesuai. Selanjutnya konfirmasi ke WhatsApp Admin untuk mengirimkan data pesanan beserta bukti transfer.
                </p>

                <div class="mt-3 flex items-start gap-2.5 rounded-xl border border-amber-200/90 bg-amber-50/80 px-3.5 py-2.5 text-xs font-semibold leading-relaxed text-[#0f2342]">
                    <Clock class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" aria-hidden="true" />
                    <span>Mohon menunggu konfirmasi admin pada jam kerja ({{ liveRangeLabel }} WIB).</span>
                </div>

                <div class="mt-2.5 flex items-center justify-between gap-2 rounded-xl border border-sky-200/80 bg-[#f8fbff] px-3.5 py-2.5 text-[13px] sm:text-sm">
                    <span class="font-semibold text-[#0f2342]">{{ bookingCode }}</span>
                    <span class="font-hero font-extrabold text-emerald-700">
                        {{ paymentType === 'dp' ? 'DP' : 'Lunas' }} &middot; {{ formatRupiah(payableAmount) }}
                    </span>
                </div>

                <InputError class="mt-2.5" :message="submitError" />

                <div class="mt-4 grid grid-cols-[2fr_3fr] gap-2.5">
                    <button
                        type="button"
                        :disabled="submittingBooking"
                        class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center rounded-xl border border-slate-300/90 bg-white px-4 py-2 text-sm font-bold text-[#0f2342] transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200 disabled:cursor-not-allowed disabled:opacity-60"
                        @click="showPaidConfirmModal = false"
                    >
                        Belum
                    </button>

                    <button
                        type="button"
                        :disabled="submittingBooking"
                        class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 disabled:cursor-not-allowed disabled:opacity-60"
                        @click="confirmPaidAndOpenWhatsApp"
                    >
                        <MessageCircle class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ submittingBooking ? 'Menyimpan...' : 'Kirim ke WA' }}</span>
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showConfirmModal" max-width="sm" @close="showConfirmModal = false">
            <div class="p-4 font-nunito sm:p-5">
                <div class="flex items-center gap-3">
                    <span
                        aria-hidden="true"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80"
                    >
                        <CalendarCheck class="h-5 w-5" />
                    </span>

                    <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                        Konfirmasi Pesanan
                    </h2>
                </div>

                <p class="mt-3 text-[13px] font-medium leading-relaxed text-slate-700 sm:text-sm">
                    Jika pesanan, jadwal, dan data Anda sudah benar serta sesuai, Anda akan diarahkan ke halaman pembayaran.
                </p>

                <div class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-sky-200/80 bg-[#f8fbff] px-3.5 py-2.5 text-[13px] sm:text-sm">
                    <span class="font-semibold text-[#0f2342]">Total Pembayaran</span>
                    <span class="font-hero font-extrabold text-emerald-700">{{ formatRupiah(grandTotalAmount) }}</span>
                </div>

                <div class="mt-4 grid grid-cols-[2fr_3fr] gap-2.5">
                    <button
                        type="button"
                        class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center rounded-xl border border-slate-300/90 bg-white px-4 py-2 text-sm font-bold text-[#0f2342] transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-200"
                        @click="showConfirmModal = false"
                    >
                        Tidak
                    </button>

                    <button
                        type="button"
                        class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center rounded-xl bg-[#1b75bc] px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-300"
                        @click="proceedToPayment"
                    >
                        Ya, Lanjut Bayar
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showPolicyModal" max-width="md" :closeable="false">
            <div class="flex max-h-[85dvh] flex-col p-5 font-nunito sm:p-6">
                <div class="flex shrink-0 items-center gap-3">
                    <span
                        aria-hidden="true"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-[#1b75bc] ring-1 ring-sky-200/80"
                    >
                        <Info class="h-5 w-5" />
                    </span>

                    <h2 class="font-hero text-base font-bold text-[#0f2342] sm:text-lg">
                        Kebijakan Outlet
                    </h2>
                </div>

                <div class="policy-scroll mt-4 min-h-0 flex-1 overflow-y-auto rounded-xl border border-sky-200/80 bg-[#f8fbff] p-3.5 text-justify text-xs font-medium leading-relaxed text-slate-800 sm:p-4 sm:text-[13px]">
                    <p class="font-bold text-[#0f2342]">
                        Mohon baca ketentuan berikut sebelum memesan. Dengan memesan, Anda menyetujuinya.
                    </p>

                    <ol class="mt-3 list-decimal space-y-2.5 pl-4 text-slate-800 marker:font-extrabold marker:text-[#1b75bc]">
                        <li v-for="(item, idx) in OUTLET_POLICIES" :key="idx">
                            {{ item }}
                        </li>
                    </ol>
                </div>

                <div class="mt-4 shrink-0 space-y-2.5">
                    <label
                        for="outlet-policy-checkbox"
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-left transition"
                        :class="
                            policyError
                                ? 'border-rose-300 bg-rose-50/60'
                                : policyAccepted
                                  ? 'border-sky-200 bg-sky-50/60'
                                  : 'border-slate-200 bg-slate-50/70 hover:border-sky-200'
                        "
                    >
                        <input
                            id="outlet-policy-checkbox"
                            v-model="policyAccepted"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-[#1b75bc] focus:ring-sky-300"
                            @change="policyError = ''"
                        />
                        <span class="text-xs font-semibold leading-snug text-[#0f2342] sm:text-[13px]">
                            Saya sudah membaca dan menyetujui seluruh Kebijakan Outlet di atas.
                            <span class="text-rose-500" aria-hidden="true">*</span>
                        </span>
                    </label>

                    <InputError :message="policyError" />

                    <button
                        type="button"
                        class="inline-flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl bg-[#1b75bc] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#155f99] focus:outline-none focus:ring-2 focus:ring-sky-300 focus:ring-offset-2"
                        @click="confirmOutletPolicy"
                    >
                        Baik, Saya Mengerti
                    </button>
                </div>
            </div>
        </Modal>
    </UserLayout>
</template>

<style scoped>
.policy-scroll {
    scrollbar-width: thin;
    scrollbar-color: rgba(27, 117, 188, 0.28) transparent;
}

.policy-scroll::-webkit-scrollbar {
    width: 6px;
}

.policy-scroll::-webkit-scrollbar-thumb {
    border-radius: 9999px;
    background-color: rgba(27, 117, 188, 0.28);
}
</style>

