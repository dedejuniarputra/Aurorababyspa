import {
    formatChildAge,
    formatIndonesianDate,
    formatIndonesianWeekday,
    formatRupiah,
} from '@/lib/dateFormat';

export const ADMIN_WHATSAPP = '6281377787261';

export interface BookingWhatsAppParams {
    bookingCode: string;
    phone?: string | null;
    parentName?: string | null;
    childName?: string | null;
    childBirthDate?: string | null;
    visitDate?: string | null;
    visitTime: string;
    notes?: string | null;
    treatments: Array<{ title: string; priceAmount: number }>;
    subtotalAmount: number;
    voucherCode?: string | null;
    discountPercent?: number;
    discountAmount: number;
    taxAmount: number;
    totalAmount: number;
    paymentMethod: 'bri' | 'qris';
    paymentType: 'dp' | 'lunas';
    paidAmount: number;
    remainingAmount?: number;
}

/**
 * Builds the pre-filled WhatsApp confirmation URL shared between checkout and order history.
 */
export function buildBookingWhatsAppUrl(params: BookingWhatsAppParams): string {
    const methodLabel = params.paymentMethod === 'bri' ? 'Transfer Bank BRI' : 'QRIS';
    const remainingAmount =
        params.remainingAmount ?? Math.max(0, params.totalAmount - params.paidAmount);
    const treatmentLines = params.treatments.map(
        (item, idx) => `${idx + 1}. ${item.title} (${formatRupiah(item.priceAmount)})`,
    );
    const visitWeekday = formatIndonesianWeekday(params.visitDate);
    const visitDate = formatIndonesianDate(params.visitDate, '-');
    const visitDateLabel = visitWeekday ? `${visitWeekday}, ${visitDate}` : visitDate;
    const birthDateLabel = params.childBirthDate
        ? formatIndonesianDate(params.childBirthDate, '-')
        : '-';
    const childAgeLabel = params.childBirthDate
        ? formatChildAge(params.childBirthDate, { emptyLabel: 'Belum diisi' })
        : '-';

    const discountLine =
        params.discountAmount > 0
            ? [
                  `Diskon Voucher${
                      params.voucherCode
                          ? ` (${params.voucherCode}${params.discountPercent ? ` ${params.discountPercent}%` : ''})`
                          : ''
                  }: - ${formatRupiah(params.discountAmount)}`,
              ]
            : [];

    const lines = [
        'Halo Admin Aurora Baby Spa, saya ingin konfirmasi booking:',
        '',
        `ID Pesanan: ${params.bookingCode}`,
        '',
        '*Data Diri*',
        `No. WhatsApp: ${params.phone?.trim() || '-'}`,
        `Nama Orang Tua: ${params.parentName?.trim() || '-'}`,
        `Nama Anak: ${params.childName?.trim() || '-'}`,
        `Tanggal Lahir Anak: ${birthDateLabel}`,
        `Usia Anak: ${childAgeLabel}`,
        '',
        '*Detail Booking*',
        `Tanggal Booking: ${visitDateLabel}`,
        `Jam Booking: ${params.visitTime}`,
        `Keluhan & Catatan: ${params.notes?.trim() || '-'}`,
        '',
        '*Layanan Treatment:*',
        ...treatmentLines,
        '',
        '*Pembayaran*',
        `Subtotal Layanan: ${formatRupiah(params.subtotalAmount)}`,
        ...discountLine,
        `PPN (5%): ${formatRupiah(params.taxAmount)}`,
        `Total Tagihan: ${formatRupiah(params.totalAmount)}`,
        '------------------------------',
        `Metode: ${methodLabel}`,
        `Pembayaran: ${params.paymentType === 'dp' ? 'DP (Uang Muka)' : 'Lunas'}`,
        `Total yang Dibayar: ${formatRupiah(params.paidAmount)}`,
        ...(params.paymentType === 'dp' && remainingAmount > 0
            ? [`Sisa Tagihan: ${formatRupiah(remainingAmount)}`]
            : []),
        '',
        'Berikut bukti pembayarannya:',
    ];

    return `https://wa.me/${ADMIN_WHATSAPP}?text=${encodeURIComponent(lines.join('\n'))}`;
}

