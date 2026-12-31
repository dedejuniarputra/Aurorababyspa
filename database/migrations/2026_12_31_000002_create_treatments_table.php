<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description');
            $table->unsignedInteger('price_amount');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('category', 20)->index();
            $table->json('age_groups');
            $table->string('age_label', 80);
            $table->json('benefits');
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'baby-massage',
                'title' => 'Baby Massage',
                'description' => 'Pijatan lembut khusus bayi untuk membantu relaksasi, kualitas tidur, dan stimulasi tumbuh kembang si kecil.',
                'price_amount' => 100000,
                'duration_minutes' => 45,
                'category' => 'baby',
                'age_groups' => json_encode(['0-12m', '1-3y']),
                'age_label' => '0 - 3 Tahun',
                'benefits' => json_encode([
                    'Membantu kualitas tidur bayi lebih nyenyak',
                    'Melancarkan sirkulasi dan pencernaan si kecil',
                    'Menggunakan minyak pijat alami yang ramah kulit bayi',
                ]),
                'sort_order' => 1,
            ],
            [
                'slug' => 'baby-swim-spa',
                'title' => 'Baby Swim & Spa',
                'description' => 'Kombinasi berenang ceria dengan pelampung leher yang aman dan pijat relaksasi untuk melatih motorik bayi.',
                'price_amount' => 150000,
                'duration_minutes' => 60,
                'category' => 'baby',
                'age_groups' => json_encode(['0-12m']),
                'age_label' => '0 - 12 Bulan',
                'benefits' => json_encode([
                    'Kolam air hangat higienis dengan suhu terkontrol',
                    'Melatih kekuatan otot, keseimbangan, dan motorik bayi',
                    'Dilanjutkan pijat lembut oleh terapis bersertifikat',
                ]),
                'sort_order' => 2,
            ],
            [
                'slug' => 'kids-massage-spa',
                'title' => 'Kids Massage & Spa',
                'description' => 'Perawatan pijat dan berendam air hangat yang membantu anak lebih rileks, bugar, dan nyaman setelah beraktivitas.',
                'price_amount' => 135000,
                'duration_minutes' => 50,
                'category' => 'kids',
                'age_groups' => json_encode(['1-3y', '4-12y']),
                'age_label' => '1 - 12 Tahun',
                'benefits' => json_encode([
                    'Mengurangi rasa lelah dan pegal pada anak aktif',
                    'Menjaga daya tahan dan kenyamanan tubuh',
                    'Suasana ruang treatment tenang dan ramah anak',
                ]),
                'sort_order' => 3,
            ],
            [
                'slug' => 'mom-relaxing-massage',
                'title' => 'Mom Relaxing Massage',
                'description' => 'Pijat relaksasi khusus Bunda dengan minyak lembut untuk meredakan pegal dan mengembalikan kebugaran tubuh.',
                'price_amount' => 180000,
                'duration_minutes' => 60,
                'category' => 'mom',
                'age_groups' => json_encode(['mom']),
                'age_label' => 'Khusus Bunda',
                'benefits' => json_encode([
                    'Meredakan ketegangan otot bahu, punggung, dan pinggang',
                    'Membantu Bunda merasa lebih segar dan rileks',
                    'Penanganan tenang oleh terapis wanita berpengalaman',
                ]),
                'sort_order' => 4,
            ],
            [
                'slug' => 'mom-postnatal-spa',
                'title' => 'Mom Postnatal Spa',
                'description' => 'Rangkaian perawatan pemulihan pascamelahirkan untuk melancarkan peredaran darah dan menjaga kenyamanan Bunda.',
                'price_amount' => 220000,
                'duration_minutes' => 75,
                'category' => 'mom',
                'age_groups' => json_encode(['mom']),
                'age_label' => 'Khusus Bunda',
                'benefits' => json_encode([
                    'Membantu pemulihan kebugaran tubuh pascamelahirkan',
                    'Melancarkan sirkulasi darah dan mengurangi kelelahan',
                    'Menggunakan bahan perawatan alami yang lembut di kulit',
                ]),
                'sort_order' => 5,
            ],
            [
                'slug' => 'baby-haircut-grooming',
                'title' => 'Baby Haircut & Grooming',
                'description' => 'Layanan potong rambut dan perawatan kebersihan si kecil yang dilakukan dengan sabar, higienis, dan ramah anak.',
                'price_amount' => 65000,
                'duration_minutes' => 30,
                'category' => 'baby',
                'age_groups' => json_encode(['0-12m', '1-3y']),
                'age_label' => '0 - 3 Tahun',
                'benefits' => json_encode([
                    'Peralatan steril dan aman untuk kulit sensitif bayi',
                    'Pendampingan sabar agar bayi tetap tenang',
                    'Termasuk perapihan kuku dan pembersihan area kepala',
                ]),
                'sort_order' => 6,
            ],
            [
                'slug' => 'baby-bubble-bath',
                'title' => 'Baby Bubble Bath',
                'description' => 'Mandi busa lembut khusus bayi yang menjaga kelembapan kulit sensitif sekaligus membuat si kecil ceria dan nyaman.',
                'price_amount' => 120000,
                'duration_minutes' => 45,
                'category' => 'baby',
                'age_groups' => json_encode(['0-12m', '1-3y']),
                'age_label' => '0 - 3 Tahun',
                'benefits' => json_encode([
                    'Menggunakan sabun busa hypoallergenic bebas paraben',
                    'Suhu air hangat terjaga dan nyaman bagi kulit bayi',
                    'Membantu si kecil lebih rileks sebelum tidur',
                ]),
                'sort_order' => 7,
            ],
            [
                'slug' => 'kids-creambath-spa',
                'title' => 'Kids Creambath & Spa',
                'description' => 'Perawatan rambut bernutrisi dengan pijat kepala lembut agar rambut anak tetap sehat, wangi, dan si kecil rileks.',
                'price_amount' => 95000,
                'duration_minutes' => 45,
                'category' => 'kids',
                'age_groups' => json_encode(['1-3y', '4-12y']),
                'age_label' => '1 - 12 Tahun',
                'benefits' => json_encode([
                    'Krim vitamin rambut lembut aman untuk anak-anak',
                    'Pijatan kepala dan bahu ringan yang menenangkan',
                    'Membantu menjaga kebersihan serta keharuman rambut anak',
                ]),
                'sort_order' => 8,
            ],
        ];

        DB::table('treatments')->insert(array_map(fn (array $item) => [
            ...$item,
            'image_path' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults));
    }

    public function down(): void
    {
        Schema::dropIfExists('treatments');
    }
};

