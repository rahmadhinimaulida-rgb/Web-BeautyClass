<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CourseClass;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeautyClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_credentials_are_only_shown_outside_production(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('peserta@beautyclass.test')
            ->assertSee('admin@beautyclass.test')
            ->assertSee('Akun demo · lokal saja');

        config(['app.env' => 'production']);
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('peserta@beautyclass.test')
            ->assertDontSee('admin@beautyclass.test');
    }

    public function test_a_guest_can_register_and_enroll_in_a_class(): void
    {
        Storage::fake('local');
        $category = Category::create(['name' => 'Makeup', 'slug' => 'makeup']);
        $class = CourseClass::create([
            'category_id' => $category->id,
            'title' => 'Makeup Dasar',
            'slug' => 'makeup-dasar',
            'description' => 'Belajar makeup dasar.',
            'price' => 100000,
            'duration' => 2,
            'level' => 'Pemula',
            'max_students' => 20,
        ]);
        $material = Material::create(['class_id' => $class->id, 'title' => 'Panduan awal', 'body' => 'Materi kelas.']);

        $this->post(route('register.store'), [
            'name' => 'Ayu Peserta',
            'email' => 'ayu@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('classes.register', $class))->assertRedirect(route('payments.show', $class));

        $this->assertDatabaseHas('registrations', [
            'user_id' => User::where('email', 'ayu@example.test')->value('id'),
            'class_id' => $class->id,
            'status' => 'pending',
        ]);
        $this->get(route('payments.show', $class))->assertOk()->assertSee('Informasi rekening belum diatur.');
        $this->get(route('materials.show', $material))->assertForbidden();

        $this->post(route('payments.proof.store', $class), [
            'proof' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('payments.show', $class));
        $registration = $class->registrations()->firstOrFail();
        $this->assertNotNull($registration->payment_proof_path);
        Storage::disk('local')->assertExists($registration->payment_proof_path);

        $this->get(route('admin.registrations.proof', $registration))->assertForbidden();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.registrations.proof', $registration))->assertOk();
        $this->put(route('admin.update', ['registrations', $registration->id]), [
            'user_id' => $registration->user_id,
            'class_id' => $registration->class_id,
            'status' => 'confirmed',
        ])->assertRedirect(route('admin.resource', 'registrations'));

        $student = User::where('email', 'ayu@example.test')->firstOrFail();
        $this->actingAs($student)->get(route('materials.show', $material))->assertOk();
    }

    public function test_a_free_class_is_confirmed_immediately(): void
    {
        $student = User::create(['name' => 'Peserta', 'email' => 'student@example.test', 'password' => 'password123']);
        $class = CourseClass::create([
            'title' => 'Skincare Gratis',
            'slug' => 'skincare-gratis',
            'description' => 'Belajar skincare dasar.',
            'price' => 0,
            'duration' => 1,
            'level' => 'Pemula',
            'max_students' => 20,
        ]);

        $this->actingAs($student)
            ->post(route('classes.register', $class))
            ->assertRedirect(route('classes.show', $class));

        $this->assertDatabaseHas('registrations', [
            'user_id' => $student->id,
            'class_id' => $class->id,
            'status' => 'confirmed',
            'payment_proof_path' => null,
        ]);
    }

    public function test_only_an_admin_can_manage_categories(): void
    {
        $student = User::create(['name' => 'Peserta', 'email' => 'student@example.test', 'password' => 'password123']);

        $this->actingAs($student)->post(route('admin.store', 'categories'), [
            'name' => 'Facial',
            'slug' => 'facial',
        ])->assertForbidden();

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.store', 'categories'), [
            'name' => 'Facial',
        ])->assertRedirect(route('admin.resource', 'categories'));

        $this->assertDatabaseHas('categories', ['name' => 'Facial', 'slug' => 'facial']);
        $category = Category::where('slug', 'facial')->firstOrFail();
        foreach (['classes', 'categories', 'instructors', 'schedules', 'materials', 'participants', 'registrations'] as $resource) {
            $this->actingAs($admin)->get(route('admin.resource', $resource))->assertOk();
        }
        $this->get(route('admin.resource', 'categories'))->assertSee('Facial');
        $this->put(route('admin.update', ['categories', $category->id]), [
            'name' => 'Facial Care',
            'slug' => 'facial-care',
        ])->assertRedirect(route('admin.resource', 'categories'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Facial Care']);
        $this->delete(route('admin.destroy', ['categories', $category->id]))
            ->assertRedirect(route('admin.resource', 'categories'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_class_material_is_only_available_to_enrolled_students(): void
    {
        $class = CourseClass::create([
            'title' => 'Skin Routine',
            'slug' => 'skin-routine',
            'description' => 'Belajar skincare.',
            'price' => 0,
            'duration' => 1,
            'level' => 'Pemula',
            'max_students' => 20,
        ]);
        $material = Material::create(['class_id' => $class->id, 'title' => 'Panduan awal', 'body' => 'Materi kelas.']);
        $student = User::create(['name' => 'Peserta', 'email' => 'student@example.test', 'password' => 'password123']);

        $this->actingAs($student)->get(route('materials.show', $material))->assertForbidden();
        $this->get(route('materials.download', $material))->assertForbidden();

        $class->registrations()->create(['user_id' => $student->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('registrations', ['user_id' => $student->id, 'class_id' => $class->id, 'status' => 'confirmed']);
        $this->assertSame('student', $student->fresh()->role);
        $this->assertTrue($class->registrations()->where('user_id', $student->id)->where('status', 'confirmed')->exists());
        $this->assertTrue($student->registrations()->where('class_id', $material->class_id)->where('status', 'confirmed')->exists());
        $this->assertSame($class->id, $material->fresh()->class_id);
        $this->actingAs($student);
        $this->assertAuthenticatedAs($student);
        $this->get(route('materials.show', $material))->assertOk()->assertSee('Panduan awal');
    }

    public function test_an_admin_can_create_and_update_an_instructor_account(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.store', 'instructors'), [
            'name' => 'Dewi Anggraini',
            'email' => 'dewi@example.test',
            'password' => 'instruktur123',
            'expertise' => 'Skincare educator',
            'bio' => 'Instruktur perawatan kulit.',
        ])->assertRedirect(route('admin.resource', 'instructors'));

        $user = User::where('email', 'dewi@example.test')->firstOrFail();
        $this->assertSame('instructor', $user->role);
        $this->assertDatabaseHas('instructors', ['user_id' => $user->id, 'expertise' => 'Skincare educator']);

        $this->put(route('admin.update', ['instructors', $user->instructorProfile->id]), [
            'name' => 'Dewi A.',
            'email' => 'dewi@example.test',
            'password' => '',
            'expertise' => 'Skin health educator',
            'bio' => 'Instruktur kecantikan.',
        ])->assertRedirect(route('admin.resource', 'instructors'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Dewi A.']);
        $this->assertTrue(password_verify('instruktur123', $user->fresh()->password));

        $this->delete(route('admin.destroy', ['instructors', $user->instructorProfile->id]))
            ->assertRedirect(route('admin.resource', 'instructors'));
        $this->assertDatabaseMissing('instructors', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_dashboards_render_for_all_three_roles(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Panel pengelolaan');

        $instructorUser = User::create(['name' => 'Instruktur', 'email' => 'instructor@example.test', 'password' => 'password123', 'role' => 'instructor']);
        $instructor = \App\Models\Instructor::create(['user_id' => $instructorUser->id, 'expertise' => 'Makeup']);
        $class = CourseClass::create([
            'instructor_id' => $instructor->id,
            'title' => 'Makeup untuk pemula',
            'slug' => 'makeup-untuk-pemula',
            'description' => 'Kelas praktik makeup.',
            'price' => 0,
            'duration' => 1,
            'level' => 'Pemula',
            'max_students' => 20,
        ]);
        $student = User::create(['name' => 'Peserta Demo', 'email' => 'student@example.test', 'password' => 'password123']);
        $class->registrations()->create(['user_id' => $student->id, 'status' => 'pending']);
        \App\Models\Material::create(['class_id' => $class->id, 'title' => 'Catatan kelas', 'body' => 'Materi awal.']);
        $this->actingAs($instructorUser)->get(route('dashboard'))->assertOk()->assertSee('Ruang instruktur')->assertSee('Peserta Demo');

        $this->actingAs($student)->get(route('dashboard'))->assertOk()
            ->assertSee('Ruang belajarmu')->assertSee('Materi tersedia setelah pendaftaran terkonfirmasi.')
            ->assertDontSee(route('materials.show', 1));
    }

    public function test_an_instructor_can_upload_a_file_for_their_class(): void
    {
        Storage::fake('public');
        $instructorUser = User::create(['name' => 'Instruktur', 'email' => 'instructor@example.test', 'password' => 'password123', 'role' => 'instructor']);
        $instructor = \App\Models\Instructor::create(['user_id' => $instructorUser->id, 'expertise' => 'Skincare']);
        $class = CourseClass::create([
            'instructor_id' => $instructor->id,
            'title' => 'Skincare dasar',
            'slug' => 'skincare-dasar',
            'description' => 'Belajar perawatan kulit.',
            'price' => 0,
            'duration' => 1,
            'level' => 'Pemula',
            'max_students' => 20,
        ]);

        $this->actingAs($instructorUser)->post(route('instructor.materials.store'), [
            'class_id' => $class->id,
            'title' => 'Panduan skincare',
            'file' => UploadedFile::fake()->image('panduan.png'),
        ])->assertRedirect();

        $material = \App\Models\Material::where('class_id', $class->id)->firstOrFail();
        Storage::disk('public')->assertExists($material->file_path);
        $this->get(route('materials.download', $material))->assertOk();
    }

    public function test_admin_can_manage_classes_schedules_materials_and_registrations(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123', 'role' => 'admin']);
        $student = User::create(['name' => 'Peserta', 'email' => 'student@example.test', 'password' => 'password123']);
        $category = Category::create(['name' => 'Makeup', 'slug' => 'makeup']);

        $this->actingAs($admin)->post(route('admin.store', 'classes'), [
            'title' => 'Makeup Pemula',
            'category_id' => $category->id,
            'description' => 'Kelas praktik makeup dasar.',
            'price' => 125000,
            'duration' => 2,
            'level' => 'Pemula',
            'max_students' => 24,
        ])->assertRedirect(route('admin.resource', 'classes'));

        $class = CourseClass::where('slug', 'makeup-pemula')->firstOrFail();
        $this->assertDatabaseHas('classes', ['id' => $class->id, 'category_id' => $category->id]);

        $startsAt = now()->addDays(7)->setTime(10, 0);
        $endsAt = $startsAt->copy()->addHours(2);
        $this->post(route('admin.store', 'schedules'), [
            'class_id' => $class->id,
            'starts_at' => $startsAt->format('Y-m-d\\TH:i'),
            'ends_at' => $endsAt->format('Y-m-d\\TH:i'),
            'location' => 'Online · Zoom',
        ])->assertRedirect(route('admin.resource', 'schedules'));
        $schedule = $class->schedules()->firstOrFail();
        $this->put(route('admin.update', ['schedules', $schedule->id]), [
            'class_id' => $class->id,
            'starts_at' => $startsAt->addDay()->format('Y-m-d\\TH:i'),
            'ends_at' => $endsAt->addDay()->format('Y-m-d\\TH:i'),
            'location' => 'Zoom',
        ])->assertRedirect(route('admin.resource', 'schedules'));

        $this->post(route('admin.store', 'materials'), [
            'class_id' => $class->id,
            'title' => 'Daftar alat makeup',
            'body' => 'Siapkan kuas dan produk yang tersedia.',
        ])->assertRedirect(route('admin.resource', 'materials'));
        $material = $class->materials()->firstOrFail();

        $this->post(route('admin.store', 'registrations'), [
            'user_id' => $student->id,
            'class_id' => $class->id,
            'status' => 'confirmed',
        ])->assertRedirect(route('admin.resource', 'registrations'));
        $registration = $class->registrations()->firstOrFail();
        $this->put(route('admin.update', ['registrations', $registration->id]), [
            'user_id' => $student->id,
            'class_id' => $class->id,
            'status' => 'pending',
        ])->assertRedirect(route('admin.resource', 'registrations'));
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'status' => 'pending']);

        $this->delete(route('admin.destroy', ['classes', $class->id]))
            ->assertRedirect(route('admin.resource', 'classes'));
        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);
    }
}