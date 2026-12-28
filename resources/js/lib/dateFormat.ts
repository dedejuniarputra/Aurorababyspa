export const MONTH_NAMES_ID = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
] as const;

export const WEEKDAY_FULL_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as const;

export const formatRupiah = (amount: number): string =>
    `Rp ${new Intl.NumberFormat('id-ID').format(amount)}`;

export function toLocalIsoDate(date: Date): string {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

export function formatIndonesianWeekday(raw?: string | null): string {
    const clean = raw?.slice(0, 10);
    if (!clean) return '';

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(clean);
    if (!match) return '';

    return WEEKDAY_FULL_ID[new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])).getDay()] ?? '';
}

export function formatIndonesianDate(raw?: string | null, emptyLabel = 'Belum diisi'): string {
    const clean = raw?.slice(0, 10);
    if (!clean) return emptyLabel;

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(clean);
    if (!match) return clean;

    const monthName = MONTH_NAMES_ID[Number(match[2]) - 1];
    return monthName ? `${Number(match[3])} ${monthName} ${match[1]}` : clean;
}

export function formatChildAge(
    raw?: string | null,
    options?: { minIso?: string; emptyLabel?: string },
): string {
    const clean = raw?.slice(0, 10);
    if (!clean) return options?.emptyLabel ?? 'Otomatis dari tanggal lahir';

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(clean);
    if (!match) return 'Tanggal tidak valid';

    const birth = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return 'Tanggal belum valid';
    }
    if (options?.minIso && clean < options.minIso) {
        return 'Melebihi batas maks. 8 tahun';
    }

    let years = today.getFullYear() - birth.getFullYear();
    let months = today.getMonth() - birth.getMonth();
    let days = today.getDate() - birth.getDate();

    if (days < 0) {
        months -= 1;
        days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    if (years > 0 && months > 0) return `${years} tahun ${months} bulan`;
    if (years > 0) return `${years} tahun`;
    if (months > 0) return `${months} bulan`;
    return `${Math.max(0, days)} hari`;
}

