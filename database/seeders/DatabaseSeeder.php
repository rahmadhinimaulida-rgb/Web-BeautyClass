<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CourseClass;
use App\Models\Instructor;
use App\Models\Material;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@beautyclass.test'], [
            'name' => 'Nadia Putri', 'role' => 'admin', 'password' => Hash::make('password'),
        ]);
        $teacher = User::updateOrCreate(['email' => 'instruktur@beautyclass.test'], [
            'name' => 'Alya Maharani', 'role' => 'instructor', 'password' => Hash::make('password'),
        ]);
        $student = User::updateOrCreate(['email' => 'peserta@beautyclass.test'], [
            'name' => 'Sarah Anindya', 'role' => 'student', 'password' => Hash::make('password'),
        ]);

        $instructor = Instructor::updateOrCreate(['user_id' => $teacher->id], [
            'expertise' => 'Professional Makeup Artist',
            'bio' => 'Makeup artist dan beauty educator dengan pengalaman lebih dari 8 tahun.',
        ]);

        $categoryData = [
            ['name' => 'Makeup', 'slug' => 'makeup', 'description' => 'Teknik makeup dari dasar hingga profesional.'],
            ['name' => 'Skincare', 'slug' => 'skincare', 'description' => 'Kenali kulitmu dan rawat dengan tepat.'],
            ['name' => 'Facial', 'slug' => 'facial', 'description' => 'Perawatan wajah dan teknik facial.'],
            ['name' => 'Nail Art', 'slug' => 'nail-art', 'description' => 'Kreasi nail art untuk setiap suasana.'],
        ];
        $categories = collect($categoryData)->mapWithKeys(fn ($data) => [$data['slug'] => Category::updateOrCreate(['slug' => $data['slug']], $data)]);

        $classData = [
            ['title' => 'Everyday Makeup Essentials', 'slug' => 'everyday-makeup-essentials', 'category' => 'makeup', 'price' => 149000, 'duration' => 3, 'level' => 'Pemula', 'image_url' => 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1000&q=85', 'description' => 'Bangun rutinitas makeup harian yang ringan, rapi, dan terasa seperti dirimu sendiri. Pelajari persiapan kulit, complexion, alis, hingga sentuhan akhir.'],
            ['title' => 'Skin Barrier & Daily Routine', 'slug' => 'skin-barrier-daily-routine', 'category' => 'skincare', 'price' => 99000, 'duration' => 2, 'level' => 'Pemula', 'image_url' => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?auto=format&fit=crop&w=1000&q=85', 'description' => 'Pahami skin barrier, kenali kandungan aktif, dan susun rutinitas perawatan yang sederhana sesuai kebutuhan kulitmu.'],
            ['title' => 'Facial Massage at Home', 'slug' => 'facial-massage-at-home', 'category' => 'facial', 'price' => 119000, 'duration' => 2, 'level' => 'Semua level', 'image_url' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?auto=format&fit=crop&w=1000&q=85', 'description' => 'Pelajari langkah facial massage yang aman, teknik pijat dasar, dan cara menciptakan ritual relaksasi dari rumah.'],
            ['title' => 'Soft Gel Nail Art', 'slug' => 'soft-gel-nail-art', 'category' => 'nail-art', 'price' => 179000, 'duration' => 4, 'level' => 'Menengah', 'image_url' => 'https://images.unsplash.com/photo-1604654894610-df63bc536371?auto=format&fit=crop&w=1000&q=85', 'description' => 'Kenali persiapan kuku, penggunaan gel polish, dan desain nail art minimalis yang tahan lama.'],
        ];

        foreach ($classData as $index => $data) {
            $courseClass = CourseClass::updateOrCreate(['slug' => $data['slug']], [
                'category_id' => $categories[$data['category']]->id,
                'instructor_id' => $instructor->id,
                'title' => $data['title'], 'description' => $data['description'], 'price' => $data['price'],
                'duration' => $data['duration'], 'level' => $data['level'], 'image_url' => $data['image_url'], 'max_students' => 24,
            ]);

            Schedule::updateOrCreate(['class_id' => $courseClass->id], [
                'starts_at' => now()->addDays($index + 3)->setTime(10 + $index, 0),
                'ends_at' => now()->addDays($index + 3)->setTime(12 + $index, 0),
                'location' => 'Online · Zoom',
            ]);

            Material::firstOrCreate(['class_id' => $courseClass->id, 'title' => 'Panduan persiapan kelas'], [
                'body' => 'Selamat datang di kelas '.$courseClass->title.'. Siapkan catatan dan alat yang sudah kamu miliki. Kita akan belajar secara bertahap dan fokus pada praktik.',
            ]);
        }

        Registration::firstOrCreate([
            'user_id' => $student->id,
            'class_id' => CourseClass::where('slug', 'everyday-makeup-essentials')->value('id'),
        ], ['status' => 'confirmed']);
    }
}
