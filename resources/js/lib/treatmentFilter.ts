export type PresetTreatmentCategory = 'baby' | 'kids' | 'mom';
export type TreatmentCategory = 'all' | PresetTreatmentCategory | (string & {});
export type PresetTreatmentAgeGroup = '0-12m' | '1-3y' | '4-12y' | 'mom';
export type TreatmentAgeGroup = 'all' | PresetTreatmentAgeGroup | (string & {});

export interface TreatmentItem {
    id: string;
    db_id?: number;
    title: string;
    description: string;
    price: string;
    price_amount?: number;
    duration: string;
    duration_minutes?: number;
    category: Exclude<TreatmentCategory, 'all'>;
    categoryLabel: string;
    ageGroups: string[];
    ageLabel: string;
    benefits: string[];
    image_url?: string | null;
    is_active?: boolean;
    sort_order?: number;
}

export interface TreatmentFilterCriteria {
    search: string;
    category: TreatmentCategory;
    ageGroup: TreatmentAgeGroup;
}

export const TREATMENT_CATEGORY_OPTIONS: { value: TreatmentCategory; label: string }[] = [
    { value: 'all', label: 'Semua Kategori' },
    { value: 'baby', label: 'Baby Spa' },
    { value: 'kids', label: 'Kids Spa' },
    { value: 'mom', label: 'Mom Spa' },
];

export const TREATMENT_AGE_OPTIONS: { value: TreatmentAgeGroup; label: string }[] = [
    { value: 'all', label: 'Semua Usia' },
    { value: '0-12m', label: '0 - 12 Bulan' },
    { value: '1-3y', label: '1 - 3 Tahun' },
    { value: '4-12y', label: '4 - 12 Tahun' },
    { value: 'mom', label: 'Khusus Bunda' },
];

export const TREATMENTS: TreatmentItem[] = [
    {
        id: 'baby-massage',
        title: 'Baby Massage',
        description:
            'Pijatan lembut khusus bayi untuk membantu relaksasi, kualitas tidur, dan stimulasi tumbuh kembang si kecil.',
        price: 'Rp 100.000',
        duration: '45 Menit',
        category: 'baby',
        categoryLabel: 'Baby Spa',
        ageGroups: ['0-12m', '1-3y'],
        ageLabel: '0 - 3 Tahun',
        benefits: [
            'Membantu kualitas tidur bayi lebih nyenyak',
            'Melancarkan sirkulasi dan pencernaan si kecil',
            'Menggunakan minyak pijat alami yang ramah kulit bayi',
        ],
    },
    {
        id: 'baby-swim-spa',
        title: 'Baby Swim & Spa',
        description:
            'Kombinasi berenang ceria dengan pelampung leher yang aman dan pijat relaksasi untuk melatih motorik bayi.',
        price: 'Rp 150.000',
        duration: '60 Menit',
        category: 'baby',
        categoryLabel: 'Baby Spa',
        ageGroups: ['0-12m'],
        ageLabel: '0 - 12 Bulan',
        benefits: [
            'Kolam air hangat higienis dengan suhu terkontrol',
            'Melatih kekuatan otot, keseimbangan, dan motorik bayi',
            'Dilanjutkan pijat lembut oleh terapis bersertifikat',
        ],
    },
    {
        id: 'kids-massage-spa',
        title: 'Kids Massage & Spa',
        description:
            'Perawatan pijat dan berendam air hangat yang membantu anak lebih rileks, bugar, dan nyaman setelah beraktivitas.',
        price: 'Rp 135.000',
        duration: '50 Menit',
        category: 'kids',
        categoryLabel: 'Kids Spa',
        ageGroups: ['1-3y', '4-12y'],
        ageLabel: '1 - 12 Tahun',
        benefits: [
            'Mengurangi rasa lelah dan pegal pada anak aktif',
            'Menjaga daya tahan dan kenyamanan tubuh',
            'Suasana ruang treatment tenang dan ramah anak',
        ],
    },
    {
        id: 'mom-relaxing-massage',
        title: 'Mom Relaxing Massage',
        description:
            'Pijat relaksasi khusus Bunda dengan minyak lembut untuk meredakan pegal dan mengembalikan kebugaran tubuh.',
        price: 'Rp 180.000',
        duration: '60 Menit',
        category: 'mom',
        categoryLabel: 'Mom Spa',
        ageGroups: ['mom'],
        ageLabel: 'Khusus Bunda',
        benefits: [
            'Meredakan ketegangan otot bahu, punggung, dan pinggang',
            'Membantu Bunda merasa lebih segar dan rileks',
            'Penanganan tenang oleh terapis wanita berpengalaman',
        ],
    },
    {
        id: 'mom-postnatal-spa',
        title: 'Mom Postnatal Spa',
        description:
            'Rangkaian perawatan pemulihan pascamelahirkan untuk melancarkan peredaran darah dan menjaga kenyamanan Bunda.',
        price: 'Rp 220.000',
        duration: '75 Menit',
        category: 'mom',
        categoryLabel: 'Mom Spa',
        ageGroups: ['mom'],
        ageLabel: 'Khusus Bunda',
        benefits: [
            'Membantu pemulihan kebugaran tubuh pascamelahirkan',
            'Melancarkan sirkulasi darah dan mengurangi kelelahan',
            'Menggunakan bahan perawatan alami yang lembut di kulit',
        ],
    },
    {
        id: 'baby-haircut-grooming',
        title: 'Baby Haircut & Grooming',
        description:
            'Layanan potong rambut dan perawatan kebersihan si kecil yang dilakukan dengan sabar, higienis, dan ramah anak.',
        price: 'Rp 65.000',
        duration: '30 Menit',
        category: 'baby',
        categoryLabel: 'Baby Spa',
        ageGroups: ['0-12m', '1-3y'],
        ageLabel: '0 - 3 Tahun',
        benefits: [
            'Peralatan steril dan aman untuk kulit sensitif bayi',
            'Pendampingan sabar agar bayi tetap tenang',
            'Termasuk perapihan kuku dan pembersihan area kepala',
        ],
    },
    {
        id: 'baby-bubble-bath',
        title: 'Baby Bubble Bath',
        description:
            'Mandi busa lembut khusus bayi yang menjaga kelembapan kulit sensitif sekaligus membuat si kecil ceria dan nyaman.',
        price: 'Rp 120.000',
        duration: '45 Menit',
        category: 'baby',
        categoryLabel: 'Baby Spa',
        ageGroups: ['0-12m', '1-3y'],
        ageLabel: '0 - 3 Tahun',
        benefits: [
            'Menggunakan sabun busa hypoallergenic bebas paraben',
            'Suhu air hangat terjaga dan nyaman bagi kulit bayi',
            'Membantu si kecil lebih rileks sebelum tidur',
        ],
    },
    {
        id: 'kids-creambath-spa',
        title: 'Kids Creambath & Spa',
        description:
            'Perawatan rambut bernutrisi dengan pijat kepala lembut agar rambut anak tetap sehat, wangi, dan si kecil rileks.',
        price: 'Rp 95.000',
        duration: '45 Menit',
        category: 'kids',
        categoryLabel: 'Kids Spa',
        ageGroups: ['1-3y', '4-12y'],
        ageLabel: '1 - 12 Tahun',
        benefits: [
            'Krim vitamin rambut lembut aman untuk anak-anak',
            'Pijatan kepala dan bahu ringan yang menenangkan',
            'Membantu menjaga kebersihan serta keharuman rambut anak',
        ],
    },
];

const AGE_LABEL_BY_VALUE: Record<string, string> = Object.fromEntries(
    TREATMENT_AGE_OPTIONS.filter((opt) => opt.value !== 'all').map((opt) => [opt.value, opt.label]),
);

/** Resolve human-readable label for a preset key or custom manual age group. */
export function getAgeGroupLabel(value: string): string {
    return AGE_LABEL_BY_VALUE[value] ?? value;
}

/** Merge default category filter options with any custom categories configured by admin. */
export function getTreatmentCategoryOptions(items: readonly TreatmentItem[]): { value: string; label: string }[] {
    const options = TREATMENT_CATEGORY_OPTIONS.map((opt) => ({ value: String(opt.value), label: opt.label }));
    const seen = new Set(options.map((opt) => opt.value.toLowerCase()));

    for (const item of items) {
        const value = item.category.trim();
        if (!value || seen.has(value.toLowerCase())) continue;
        seen.add(value.toLowerCase());
        options.push({ value, label: item.categoryLabel || value });
    }

    return options;
}

/** Merge default age filter options with any custom age groups configured by admin. */
export function getTreatmentAgeOptions(items: readonly TreatmentItem[]): { value: string; label: string }[] {
    const options = TREATMENT_AGE_OPTIONS.map((opt) => ({ value: String(opt.value), label: opt.label }));
    const seen = new Set(options.map((opt) => opt.value.toLowerCase()));

    for (const item of items) {
        for (const group of item.ageGroups) {
            const trimmed = group.trim();
            if (!trimmed || seen.has(trimmed.toLowerCase())) continue;
            seen.add(trimmed.toLowerCase());
            options.push({ value: trimmed, label: getAgeGroupLabel(trimmed) });
        }
    }

    return options;
}

/** Filter treatments by trimmed case-insensitive name, category, and child age group. */
export function filterTreatments(
    items: readonly TreatmentItem[],
    criteria: TreatmentFilterCriteria,
): TreatmentItem[] {
    const query = criteria.search.trim().toLowerCase();

    return items.filter((item) => {
        if (query && !item.title.toLowerCase().includes(query)) {
            return false;
        }
        if (criteria.category !== 'all' && item.category !== criteria.category) {
            return false;
        }
        if (criteria.ageGroup !== 'all' && !item.ageGroups.includes(criteria.ageGroup)) {
            return false;
        }
        return true;
    });
}

