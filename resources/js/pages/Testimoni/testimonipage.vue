<script setup lang="ts">
import CuteStarIcon from '@/components/CuteStarIcon.vue';
import { MessageCircle, User } from 'lucide-vue-next';

interface TestimonialItem {
    id: number;
    name: string;
    location: string;
    rating: number;
    quote: string;
}

const TESTIMONIALS: TestimonialItem[] = [
    {
        id: 1,
        name: 'Bunda Rina S.',
        location: 'Bandar Lampung',
        rating: 5,
        quote: 'Pelayanannya ramah dan penuh perhatian. Setelah Baby Massage di Aurora, si kecil tidur jauh lebih nyenyak dan tidak rewel lagi.',
    },
    {
        id: 2,
        name: 'Bunda Nadia Putri',
        location: 'Kemiling',
        rating: 4,
        quote: 'Tempatnya bersih, wangi, dan nyaman banget untuk bayi. Terapisnya sabar menjelaskan setiap langkah perawatan ke Bunda.',
    },
    {
        id: 3,
        name: 'Bunda Ayu Lestari',
        location: 'Kedaton',
        rating: 5,
        quote: 'Baby Swim & Spa favorit anak saya! Air hangatnya pas, pelampungnya aman, dan si kecil selalu ceria selama sesi berlangsung.',
    },
    {
        id: 4,
        name: 'Bunda Melisa',
        location: 'Sukarame',
        rating: 5,
        quote: 'Pertama kali coba Mom Relaxing Massage setelah melahirkan, badan langsung terasa ringan dan pegal-pegal berkurang banyak.',
    },
    {
        id: 5,
        name: 'Bunda Dinda K.',
        location: 'Tanjung Karang',
        rating: 5,
        quote: 'Terapisnya bersertifikat dan lembut sekali menangani bayi baru lahir. Membuat saya lebih tenang dan percaya diri saat perawatan.',
    },
    {
        id: 6,
        name: 'Bunda Citra W.',
        location: 'Way Halim',
        rating: 4,
        quote: 'Anak saya yang biasanya takut ke tempat baru malah betah banget di sini. Kids Spa-nya bikin si kecil rileks dan senang.',
    },
    {
        id: 7,
        name: 'Bunda Salsa A.',
        location: 'Rajabasa',
        rating: 5,
        quote: 'Suka sekali dengan produk alaminya yang aman di kulit sensitif bayi. Ruam ringan hilang dan kulit si kecil terasa lebih lembut.',
    },
    {
        id: 8,
        name: 'Bunda Tari H.',
        location: 'Teluk Betung',
        rating: 5,
        quote: 'Booking lewat WhatsApp cepat dan tidak perlu menunggu lama. Ruangannya privat dan estetik, cocok buat momen quality time.',
    },
    {
        id: 9,
        name: 'Bunda Fitriani',
        location: 'Natar',
        rating: 4,
        quote: 'Sudah langganan 6 bulan lebih di Aurora Baby Spa. Pijatan koliknya sangat membantu pencernaan si kecil jadi lebih lancar.',
    },
    {
        id: 10,
        name: 'Bunda Hana M.',
        location: 'Pahoman',
        rating: 5,
        quote: 'Harga sangat sebanding dengan kualitas layanan dan kenyamanannya. Pasti bakal balik rutin setiap bulan bersama si kecil.',
    },
];
</script>

<template>
    <section
        id="testimoni"
        class="scroll-mt-16 overflow-hidden bg-gradient-to-b from-[#f3f8fe] via-white to-[#f3f8fe] py-10 font-nunito sm:py-16 lg:py-20"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-10 lg:px-14">
            <div data-gsap="testimoni-header" class="mx-auto max-w-xl text-center">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#c94270]"
                >
                    <MessageCircle class="h-3.5 w-3.5" aria-hidden="true" />
                    Testimoni
                </span>
                <h2
                    class="mt-2.5 font-heading text-xl font-semibold tracking-tight text-slate-900 sm:mt-3 sm:text-3xl lg:text-4xl"
                >
                    Apa Kata <span class="text-[#1b75bc]">Para Bunda?</span>
                </h2>
                <p class="mt-1.5 font-nunito text-xs leading-relaxed text-slate-500 sm:mt-2 sm:text-base">
                    Pengalaman hangat para Bunda setelah menemani si kecil menikmati
                    perawatan nyaman di Aurora Baby Spa.
                </p>
            </div>
        </div>

        <div data-gsap="testimoni-marquee" class="testimonial-marquee relative mt-6 overflow-hidden sm:mt-10">
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-y-0 left-0 z-10 w-4 bg-gradient-to-r from-[#f7fbff] to-transparent sm:w-16"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-y-0 right-0 z-10 w-4 bg-gradient-to-l from-[#f7fbff] to-transparent sm:w-16"
            />

            <div class="testimonial-track flex w-max py-2">
                <div
                    v-for="copyIndex in 2"
                    :key="copyIndex"
                    :aria-hidden="copyIndex === 2 ? 'true' : undefined"
                    class="flex shrink-0 gap-3 pr-3 sm:gap-5 sm:pr-5"
                >
                    <article
                        v-for="item in TESTIMONIALS"
                        :key="`${copyIndex}-${item.id}`"
                        class="flex w-[240px] shrink-0 flex-col rounded-lg border border-sky-100/90 bg-white p-3.5 shadow-[0_6px_18px_-6px_rgba(27,117,188,0.1)] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_-6px_rgba(27,117,188,0.16)] sm:w-[320px] sm:rounded-xl sm:p-5 lg:w-[350px]"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-100/90 text-[#1b75bc] sm:h-10 sm:w-10"
                                >
                                    <User class="h-4 w-4 sm:h-5 sm:w-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0 leading-tight">
                                    <h3
                                        class="truncate font-heading text-[13px] font-semibold text-[#0f2342] sm:text-[15px]"
                                    >
                                        {{ item.name }}
                                    </h3>
                                    <p class="mt-0.5 truncate text-[10px] font-medium text-slate-400 sm:text-xs">
                                        {{ item.location }}
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex shrink-0 items-center gap-0.5 pt-0.5"
                                :aria-label="`Rating ${item.rating} dari 5 bintang`"
                            >
                                <CuteStarIcon
                                    v-for="star in 5"
                                    :key="star"
                                    :class="[
                                        'h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5',
                                        star > item.rating ? 'opacity-25 grayscale' : '',
                                    ]"
                                />
                            </div>
                        </div>

                        <p class="mt-2.5 font-nunito text-[11.5px] leading-relaxed text-slate-600 sm:mt-4 sm:text-[13.5px]">
                            &ldquo;{{ item.quote }}&rdquo;
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </section>
</template>

