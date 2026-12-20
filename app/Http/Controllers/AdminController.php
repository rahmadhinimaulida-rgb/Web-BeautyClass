<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CourseClass;
use App\Models\Instructor;
use App\Models\Material;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    private array $resources = [
        'classes' => [
            'title' => 'Kelas', 'model' => CourseClass::class, 'create' => true,
            'columns' => ['title' => 'Nama kelas', 'category.name' => 'Kategori', 'instructor.user.name' => 'Instruktur', 'price' => 'Harga'],
            'fields' => [
                'title' => ['Nama kelas', 'text'], 'slug' => ['Slug', 'text:optional'],
                'category_id' => ['Kategori', 'select:categories'], 'instructor_id' => ['Instruktur', 'select:instructors:optional'],
                'description' => ['Deskripsi', 'textarea'], 'price' => ['Harga (Rp)', 'number'],
                'duration' => ['Durasi (jam)', 'number'], 'level' => ['Level', 'text'],
                'image_url' => ['URL gambar', 'url:optional'], 'max_students' => ['Kapasitas peserta', 'number'],
            ],
        ],
        'categories' => [
            'title' => 'Kategori', 'model' => Category::class, 'create' => true,
            'columns' => ['name' => 'Nama kategori', 'slug' => 'Slug', 'description' => 'Deskripsi'],
            'fields' => ['name' => ['Nama kategori', 'text'], 'slug' => ['Slug', 'text:optional'], 'description' => ['Deskripsi', 'textarea:optional']],
        ],
        'instructors' => [
            'title' => 'Instruktur', 'model' => Instructor::class, 'create' => true,
            'columns' => ['user.name' => 'Nama', 'user.email' => 'Email', 'expertise' => 'Keahlian'],
            'fields' => [
                'name' => ['Nama instruktur', 'text'], 'email' => ['Email login', 'email'],
                'password' => ['Kata sandi akun', 'password:optional'],
                'expertise' => ['Keahlian', 'text:optional'], 'bio' => ['Bio', 'textarea:optional'],
            ],
        ],
        'schedules' => [
            'title' => 'Jadwal', 'model' => Schedule::class, 'create' => true,
            'columns' => ['courseClass.title' => 'Kelas', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai', 'location' => 'Lokasi'],
            'fields' => [
                'class_id' => ['Kelas', 'select:classes'], 'starts_at' => ['Waktu mulai', 'datetime'],
                'ends_at' => ['Waktu selesai', 'datetime'], 'location' => ['Lokasi', 'text'],
            ],
        ],
        'materials' => [
            'title' => 'Materi', 'model' => Material::class, 'create' => true,
            'columns' => ['title' => 'Judul', 'courseClass.title' => 'Kelas', 'content_url' => 'Tautan materi'],
            'fields' => [
                'class_id' => ['Kelas', 'select:classes'], 'title' => ['Judul materi', 'text'],
                'body' => ['Isi materi', 'textarea:optional'], 'content_url' => ['URL materi/video', 'url:optional'],
                'file' => ['Lampiran materi (PDF, dokumen, gambar)', 'file:optional'],
            ],
        ],
        'participants' => [
            'title' => 'Peserta', 'model' => User::class, 'create' => false,
            'columns' => ['name' => 'Nama', 'email' => 'Email', 'created_at' => 'Terdaftar'], 'fields' => [],
        ],
        'registrations' => [
            'title' => 'Pendaftaran', 'model' => Registration::class, 'create' => true,
            'columns' => ['user.name' => 'Peserta', 'courseClass.title' => 'Kelas', 'status' => 'Status', 'payment_proof_path' => 'Bukti transfer'],
            'fields' => [
                'user_id' => ['Peserta', 'select:students'], 'class_id' => ['Kelas', 'select:classes'],
                'status' => ['Status', 'select:statuses'],
            ],
        ],
    ];

    public function index(Request $request, string $resource = 'classes'): View
    {
        $config = $this->config($resource);
        $query = $config['model']::query()->latest();

        if ($resource === 'classes') $query->with(['category', 'instructor.user']);
        if ($resource === 'instructors') $query->with('user');
        if ($resource === 'schedules') $query->with('courseClass');
        if ($resource === 'materials') $query->with('courseClass');
        if ($resource === 'registrations') $query->with(['user', 'courseClass']);
        if ($resource === 'participants') $query->where('role', 'student');

        $rows = $query->paginate(12)->withQueryString();
        $edit = isset($request->query()['edit']) && $config['fields']
            ? $config['model']::findOrFail($request->integer('edit')) : null;

        return view('admin.index', [
            'resource' => $resource,
            'config' => $config,
            'rows' => $rows,
            'edit' => $edit,
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $config = $this->config($resource);
        abort_unless($config['create'], 403);
        $data = $this->validated($request, $resource, $config);
        if ($resource === 'instructors') {
            $user = User::create(Arr::only($data, ['name', 'email', 'password']) + ['role' => 'instructor']);
            Instructor::create(['user_id' => $user->id, ...Arr::only($data, ['expertise', 'bio'])]);
        } else {
            if ($resource === 'registrations') {
                $data['payment_proof_path'] = null;
            }
            if ($resource === 'materials' && ($data['file'] ?? null)) {
                $data['file_path'] = $data['file']->store('materials', 'public');
                unset($data['file']);
            }
            $config['model']::create($data);
        }

        return redirect()->route('admin.resource', $resource)->with('success', $config['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $config = $this->config($resource);
        abort_unless($config['create'], 403);
        $model = $config['model']::findOrFail($id);
        $data = $this->validated($request, $resource, $config, $model);
        if ($resource === 'instructors') {
            $userData = Arr::only($data, ['name', 'email', 'password']);
            if (blank($userData['password'] ?? null)) unset($userData['password']);
            $model->user->update($userData);
            $model->update(Arr::only($data, ['expertise', 'bio']));
        } else {
            if ($resource === 'registrations') {
                unset($data['payment_proof_path']);
            }
            if ($resource === 'materials' && ($data['file'] ?? null)) {
                if ($model->file_path) Storage::disk('public')->delete($model->file_path);
                $data['file_path'] = $data['file']->store('materials', 'public');
                unset($data['file']);
            } elseif ($resource === 'materials') {
                unset($data['file']);
            }
            $model->update($data);
        }

        return redirect()->route('admin.resource', $resource)->with('success', $config['title'].' berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $config = $this->config($resource);
        $model = $config['model']::findOrFail($id);
        abort_if($resource === 'participants' && $model->role !== 'student', 404);
        if ($resource === 'materials' && $model->file_path) Storage::disk('public')->delete($model->file_path);
        if ($resource === 'instructors') {
            $model->user->delete();
        } else {
            $model->delete();
        }

        return redirect()->route('admin.resource', $resource)->with('success', $config['title'].' berhasil dihapus.');
    }

    private function config(string $resource): array
    {
        abort_unless(isset($this->resources[$resource]), 404);

        return $this->resources[$resource];
    }

    private function validated(Request $request, string $resource, array $config, ?Model $model = null): array
    {
        $rules = [];
        foreach ($config['fields'] as $key => [$label, $type]) {
            $optional = str_contains($type, ':optional');
            if ($resource === 'instructors' && $key === 'password') $optional = $model !== null;
            $type = str_replace(':optional', '', $type);
            $rule = $optional ? ['nullable'] : ['required'];
            if ($type === 'text') $rule[] = 'string';
            if ($type === 'textarea') $rule[] = 'string';
            if ($type === 'url') $rule[] = 'url';
            if ($type === 'email') $rule[] = 'email';
            if ($type === 'password') {
                $rule[] = 'string';
                $rule[] = 'min:8';
                $rule[] = 'max:255';
            }
            if ($type === 'file') {
                $rule[] = 'file';
                $rule[] = 'mimes:pdf,doc,docx,ppt,pptx,png,jpg,jpeg';
                $rule[] = 'max:20480';
            }
            if ($type === 'number') $rule[] = $key === 'duration' || $key === 'max_students' ? 'integer' : 'numeric';
            if (str_starts_with($type, 'select:')) {
                $source = explode(':', $type)[1];
                if ($source === 'statuses') $rule[] = Rule::in(['confirmed', 'pending', 'cancelled']);
                else $rule[] = Rule::exists($source === 'instructor_users' || $source === 'students' ? 'users' : $source, 'id');
            }
            if ($type === 'datetime') $rule[] = 'date';
            if ($key === 'slug') $rule[] = Rule::unique($resource === 'classes' ? 'classes' : 'categories', 'slug')->ignore($model?->id);
            if ($resource === 'instructors' && $key === 'email') $rule[] = Rule::unique('users', 'email')->ignore($model?->user_id);
            if ($key === 'price') $rule[] = 'min:0';
            if ($key === 'max_students' || $key === 'duration') $rule[] = 'min:1';
            if ($key === 'ends_at') $rule[] = 'after:starts_at';
            if ($type === 'text' || $type === 'email') $rule[] = 'max:255';
            if ($type === 'textarea') $rule[] = 'max:10000';
            if ($type === 'url') $rule[] = 'max:2048';
            $rules[$key] = $rule;
        }

        $data = $request->validate($rules);
        if (in_array($resource, ['classes', 'categories'], true) && blank($data['slug'] ?? null)) {
            $source = $data['title'] ?? $data['name'];
            $base = Str::slug($source);
            $slug = $base;
            $suffix = 2;
            do {
                $query = $config['model']::where('slug', $slug);
                if ($model) $query->whereKeyNot($model->getKey());
                if (! $query->exists()) break;
                $slug = $base.'-'.$suffix++;
            } while (true);
            $data['slug'] = $slug;
        }

        return Arr::only($data, array_keys($config['fields']));
    }

    private function options(): array
    {
        return [
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'classes' => CourseClass::orderBy('title')->pluck('title', 'id'),
            'instructors' => Instructor::with('user')->get()->mapWithKeys(fn ($instructor) => [$instructor->id => $instructor->user->name]),
            'students' => User::where('role', 'student')->orderBy('name')->pluck('name', 'id'),
            'statuses' => collect(['confirmed' => 'Terkonfirmasi', 'pending' => 'Menunggu pembayaran/verifikasi', 'cancelled' => 'Dibatalkan']),
        ];
    }
}