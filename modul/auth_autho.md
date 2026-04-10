# Modul Praktikum: Authentication & Authorization dengan Laravel Breeze

**Mata Kuliah:** Pemrograman Web Lanjut  
**Topik:** Authentication & Authorization  
**Tools:** Laravel 10, Laravel Breeze, PHP 8.1+

---

## Gambaran Umum

Authentication dan Authorization adalah dua pilar utama keamanan dalam aplikasi web modern. Meskipun sering disebut bersamaan, keduanya memiliki peran yang berbeda:

| Aspek | Authentication | Authorization |
|---|---|---|
| Pertanyaan | "Siapa kamu?" | "Apa yang boleh kamu lakukan?" |
| Proses | Verifikasi identitas | Kontrol hak akses |
| Contoh | Login dengan email & password | Admin bisa hapus user, user biasa tidak |
| Kapan terjadi | Sebelum authorization | Setelah authentication |

Dalam praktikum ini kita akan menggunakan **Laravel Breeze** sebagai starter kit autentikasi resmi dari Laravel yang ringan dan mudah dikustomisasi, kemudian mengembangkannya dengan sistem **Role-Based Access Control (RBAC)** menggunakan **Gates** dan **Policies**.

---

## Capaian Pembelajaran

Setelah menyelesaikan praktikum ini, mahasiswa mampu:

1. Menjelaskan konsep dan perbedaan authentication vs authorization
2. Menginstal dan mengkonfigurasi Laravel Breeze pada proyek Laravel
3. Memahami struktur file dan alur kerja yang dihasilkan Breeze
4. Mengimplementasikan proteksi route menggunakan middleware `auth` dan `guest`
5. Menambahkan sistem role pada tabel users
6. Menerapkan Role-Based Access Control (RBAC) sederhana
7. Mendefinisikan aturan otorisasi menggunakan Gates
8. Membuat dan menggunakan Policies untuk otorisasi berbasis model
9. Mengontrol tampilan berdasarkan hak akses menggunakan directive Blade `@can`

---

## Poin Pembahasan

### 1. Konsep Dasar Authentication
### 2. Instalasi & Setup Laravel Breeze
### 3. Struktur File yang Dihasilkan Breeze
### 4. Middleware Authentication (`auth` & `guest`)
### 5. Konsep Dasar Authorization
### 6. Role-Based Access Control (RBAC)
### 7. Gates
### 8. Policies
### 9. Authorization di Controller & View
### 10. Studi Kasus: Proteksi Halaman User Management

---

## Pembahasan

---

### 1. Konsep Dasar Authentication

Authentication adalah proses memverifikasi bahwa seseorang adalah siapa yang mereka klaim. Di aplikasi web, ini umumnya dilakukan dengan kombinasi **email/username + password**.

**Mekanisme Session-Based Authentication (yang digunakan Breeze):**

```
User kirim email + password
        ↓
Server verifikasi ke database
        ↓
Jika cocok → buat session → simpan session ID di cookie browser
        ↓
Request berikutnya → browser kirim cookie → server kenali user
```

**Komponen kunci di Laravel:**
- `Auth` Facade — untuk login, logout, cek user aktif
- `session` — menyimpan state login
- `remember_token` — untuk fitur "ingat saya"
- Middleware `auth` — penjaga route yang butuh login

---

### 2. Instalasi & Setup Laravel Breeze

Laravel Breeze menyediakan scaffolding lengkap untuk: **Login, Register, Forgot Password, Reset Password, Email Verification**, dan **Dashboard**.

**Langkah instalasi:**

**Step 1 — Install Breeze via Composer**
```bash
composer require laravel/breeze --dev
```

**Step 2 — Jalankan perintah instalasi Breeze**
```bash
php artisan breeze:install
```

Pilih stack yang diinginkan. Untuk praktikum ini pilih **Blade** (stack paling sederhana):
```
Which Breeze stack would you like to install?
  blade .................. Blade with Alpine.js
> blade
```

Untuk dark mode dan testing framework, pilih default (No / PHPUnit).

**Step 3 — Install dependencies frontend**
```bash
npm install
npm run dev
```

**Step 4 — Jalankan migrasi**
```bash
php artisan migrate
```

Setelah ini, akses `http://localhost/register` untuk memastikan Breeze sudah berjalan.

---

### 3. Struktur File yang Dihasilkan Breeze

Setelah instalasi, Breeze akan men-generate file-file berikut:

```
app/Http/Controllers/Auth/
├── AuthenticatedSessionController.php   ← handle login & logout
├── ConfirmablePasswordController.php    ← konfirmasi password
├── EmailVerificationController.php      ← verifikasi email
├── NewPasswordController.php            ← reset password baru
├── PasswordController.php               ← update password
├── PasswordResetLinkController.php      ← kirim link reset
└── RegisteredUserController.php         ← handle registrasi

resources/views/auth/
├── login.blade.php
├── register.blade.php
├── forgot-password.blade.php
├── reset-password.blade.php
├── confirm-password.blade.php
└── verify-email.blade.php

resources/views/
├── dashboard.blade.php                  ← halaman setelah login
└── layouts/
    ├── app.blade.php                    ← layout utama (authenticated)
    ├── guest.blade.php                  ← layout untuk halaman auth
    └── navigation.blade.php             ← navbar

routes/
└── auth.php                             ← semua route auth
```

**Route yang dihasilkan di `routes/auth.php`:**

```php
// Guest routes (hanya bisa diakses jika BELUM login)
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create']);
    Route::post('register', [RegisteredUserController::class, 'store']);
    Route::get('login', [AuthenticatedSessionController::class, 'create']);
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create']);
    // ...
});

// Authenticated routes (hanya bisa diakses jika SUDAH login)
Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class);
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy']);
    // ...
});
```

---

### 4. Middleware Authentication

Middleware adalah lapisan yang memfilter HTTP request sebelum masuk ke controller. Laravel menyediakan dua middleware auth bawaan:

| Middleware | Fungsi |
|---|---|
| `auth` | Hanya user yang sudah login yang bisa akses. Jika belum login, redirect ke `/login` |
| `guest` | Hanya user yang belum login yang bisa akses. Jika sudah login, redirect ke `/dashboard` |

**Cara menggunakan di routes:**

```php
// routes/web.php

// Proteksi satu route
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth');

// Proteksi sekelompok route
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit']);
    Route::get('/user-management', [UserManagementController::class, 'index']);
});
```

**Cara menggunakan di constructor Controller:**

```php
class UserManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
}
```

**Mengecek status login di mana saja:**

```php
use Illuminate\Support\Facades\Auth;

// Cek apakah user sudah login
if (Auth::check()) {
    // user sudah login
}

// Ambil data user yang sedang login
$user = Auth::user();
$userId = Auth::id();
```

---

### 5. Konsep Dasar Authorization

Setelah user berhasil login (authenticated), kita perlu mengontrol **apa yang boleh mereka lakukan** (authorization). Contoh skenario:

- Hanya `admin` yang bisa mengakses halaman manajemen user
- Hanya pemilik postingan yang bisa mengedit postingannya
- `guru` bisa melihat nilai, tapi tidak bisa mengubahnya

Laravel menyediakan dua mekanisme utama untuk authorization:

| Mekanisme | Kapan digunakan |
|---|---|
| **Gates** | Aturan sederhana yang tidak terikat ke model tertentu |
| **Policies** | Aturan yang terikat ke model tertentu (CRUD resource) |

---

### 6. Role-Based Access Control (RBAC)

RBAC adalah pendekatan paling umum untuk authorization: setiap user memiliki **role** (peran), dan akses dikontrol berdasarkan role tersebut.

**Step 1 — Tambah kolom `role` ke tabel users**

Buat migration baru:
```bash
php artisan make:migration add_role_to_users_table --table=users
```

Isi migration:
```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->enum('role', ['admin', 'user'])->default('user')->after('email');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn('role');
    });
}
```

Jalankan migration:
```bash
php artisan migrate
```

**Step 2 — Update Model User**

Tambahkan `role` ke `$fillable` di `app/Models/User.php`:

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'role',        // tambahkan ini
];
```

**Step 3 — Buat user admin via Seeder**

```php
// database/seeders/DatabaseSeeder.php
use App\Models\User;
use Illuminate\Support\Facades\Hash;

public function run(): void
{
    // Admin user
    User::create([
        'name'     => 'Administrator',
        'email'    => 'admin@example.com',
        'password' => Hash::make('password'),
        'role'     => 'admin',
    ]);

    // Regular user
    User::create([
        'name'     => 'Regular User',
        'email'    => 'user@example.com',
        'password' => Hash::make('password'),
        'role'     => 'user',
    ]);
}
```

```bash
php artisan db:seed
```

**Step 4 — Buat Middleware untuk Role**

```bash
php artisan make:middleware RoleMiddleware
```

```php
// app/Http/Middleware/RoleMiddleware.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): mixed
    {
        if (!Auth::check() || Auth::user()->role !== $role) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
```

Daftarkan di `app/Http/Kernel.php` pada bagian `$middlewareAliases`:

```php
protected $middlewareAliases = [
    // ... middleware lainnya
    'role' => \App\Http\Middleware\RoleMiddleware::class,
];
```

Gunakan di route:

```php
// Hanya admin yang bisa akses
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('user-management', UserManagementController::class);
});
```

---

## Penjelasan Mendalam: Gates & Policies

Sebelum masuk ke implementasi, mari kita pahami konsep Gates dan Policies secara menyeluruh.

### Perbandingan Gates vs Policies

| Aspek | Gates | Policies |
|---|---|---|
| **Tipe** | Closure-based | Class-based |
| **Lokasi** | `AuthServiceProvider` | File terpisah di `app/Policies/` |
| **Binding** | Tidak terikat model | Terikat ke satu model |
| **Kapan digunakan** | Aturan sederhana, global | Aturan CRUD resource |
| **Contoh** | `access-admin-panel`, `manage-users` | `view`, `create`, `update`, `delete` |
| **Kompleksitas** | Rendah | Menengah-Tinggi |

### Alur Kerja Authorization di Laravel

```
┌─────────────────────────────────────────────────────────────┐
│                    HTTP Request Masuk                        │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
        ┌────────────────────────────────┐
        │  Middleware 'auth' Cek Login   │
        │  (Authentication)              │
        └────────────┬───────────────────┘
                     │
         ┌───────────┴───────────┐
         │                       │
    Belum Login              Sudah Login
         │                       │
         ▼                       ▼
    Redirect ke          ┌──────────────────┐
    /login              │ Masuk Controller  │
                        └────────┬──────────┘
                                 │
                                 ▼
                    ┌────────────────────────────┐
                    │ Cek Authorization (Gates/  │
                    │ Policies)                  │
                    └────────────┬───────────────┘
                                 │
                    ┌────────────┴────────────┐
                    │                         │
              Diizinkan                  Ditolak
                    │                         │
                    ▼                         ▼
            ┌──────────────┐         ┌──────────────┐
            │ Jalankan     │         │ Throw 403    │
            │ Action       │         │ Unauthorized │
            └──────────────┘         └──────────────┘
```

### Mekanisme Gates

**Definisi:**
Gates adalah closure (anonymous function) yang mengembalikan boolean (`true` = diizinkan, `false` = ditolak). Didefinisikan di `AuthServiceProvider` dan bersifat global.

**Struktur Dasar:**

```php
Gate::define('nama-gate', function (User $user, ...$parameters) {
    // Logika pengecekan
    return true; // atau false
});
```

**Karakteristik Gates:**
- Sederhana dan cepat untuk aturan yang tidak kompleks
- Tidak terikat ke model tertentu
- Cocok untuk aksi global seperti "akses admin panel", "manage users"
- Bisa menerima parameter tambahan

**Contoh Gates yang Berbeda:**

```php
// Gate 1: Cek role
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});

// Gate 2: Cek multiple roles
Gate::define('manage-users', function (User $user) {
    return in_array($user->role, ['admin', 'superadmin']);
});

// Gate 3: Dengan parameter tambahan
Gate::define('edit-post', function (User $user, Post $post) {
    return $user->id === $post->user_id;
});

// Gate 4: Cek permission/ability
Gate::define('publish-article', function (User $user) {
    return $user->hasPermission('publish');
});
```

**Alur Kerja Gate:**

```
┌──────────────────────────────────────┐
│  Gate::authorize('manage-users')     │
└────────────┬─────────────────────────┘
             │
             ▼
┌──────────────────────────────────────┐
│  Cari Gate 'manage-users' di         │
│  AuthServiceProvider                 │
└────────────┬─────────────────────────┘
             │
             ▼
┌──────────────────────────────────────┐
│  Jalankan Closure dengan User aktif  │
│  sebagai parameter                   │
└────────────┬─────────────────────────┘
             │
    ┌────────┴────────┐
    │                 │
  true              false
    │                 │
    ▼                 ▼
Lanjut         Throw AuthorizationException
Eksekusi       (tampil 403)
```

### Mekanisme Policies

**Definisi:**
Policies adalah class yang mengelompokkan logika otorisasi untuk satu model tertentu. Setiap method dalam policy mewakili satu aksi (view, create, update, delete, dll).

**Struktur Dasar:**

```php
namespace App\Policies;

use App\Models\User;
use App\Models\Post;

class PostPolicy
{
    // Aksi: siapa saja bisa lihat semua post?
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Aksi: siapa saja bisa lihat satu post?
    public function view(User $user, Post $post): bool
    {
        return true;
    }

    // Aksi: siapa yang bisa buat post?
    public function create(User $user): bool
    {
        return $user->role === 'admin' || $user->role === 'author';
    }

    // Aksi: siapa yang bisa edit post?
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    // Aksi: siapa yang bisa hapus post?
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }
}
```

**Karakteristik Policies:**
- Terstruktur dan mudah di-maintain untuk resource CRUD
- Terikat ke satu model tertentu
- Method-nya mengikuti konvensi: `viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete`
- Parameter pertama selalu User yang sedang login, parameter kedua adalah model instance (jika ada)

**Alur Kerja Policy:**

```
┌──────────────────────────────────────┐
│  $this->authorize('update', $post)   │
└────────────┬─────────────────────────┘
             │
             ▼
┌──────────────────────────────────────┐
│  Cari Policy untuk model Post        │
│  (PostPolicy)                        │
└────────────┬─────────────────────────┘
             │
             ▼
┌──────────────────────────────────────┐
│  Jalankan method 'update' di         │
│  PostPolicy dengan parameter:        │
│  - User aktif                        │
│  - Instance Post yang ditarget       │
└────────────┬─────────────────────────┘
             │
    ┌────────┴────────┐
    │                 │
  true              false
    │                 │
    ▼                 ▼
Lanjut         Throw AuthorizationException
Eksekusi       (tampil 403)
```

### Kapan Menggunakan Gates vs Policies

**Gunakan Gates ketika:**
- Aturan tidak terikat ke model tertentu
- Aturan bersifat global dan sederhana
- Contoh: `access-admin-panel`, `manage-settings`, `view-reports`

```php
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});
```

**Gunakan Policies ketika:**
- Aturan terikat ke model tertentu
- Melakukan operasi CRUD pada resource
- Contoh: siapa yang bisa edit/hapus post, siapa yang bisa view profile

```php
// PostPolicy
public function update(User $user, Post $post): bool {
    return $user->id === $post->user_id;
}
```

---

### 7. Gates

Gates adalah closure yang mendefinisikan apakah user berhak melakukan suatu aksi. Didefinisikan di `AuthServiceProvider`.

**Mendefinisikan Gate:**

```php
// app/Providers/AuthServiceProvider.php
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    // Gate sederhana berdasarkan role
    Gate::define('access-admin-panel', function ($user) {
        return $user->role === 'admin';
    });

    Gate::define('manage-users', function ($user) {
        return in_array($user->role, ['admin', 'superadmin']);
    });
}
```

**Cara Menggunakan Gate di Controller:**

```php
use Illuminate\Support\Facades\Gate;

public function index()
{
    // Cara 1: Manual check dengan Gate::allows()
    if (Gate::allows('access-admin-panel')) {
        // User diizinkan
    }

    // Cara 2: Manual check dengan Gate::denies()
    if (Gate::denies('access-admin-panel')) {
        abort(403, 'Akses ditolak');
    }

    // Cara 3: Authorize (recommended)
    // Otomatis throw AuthorizationException jika gagal
    Gate::authorize('access-admin-panel');

    // Cara 4: Menggunakan $this->authorize() di Controller
    $this->authorize('access-admin-panel');

    return view('admin.dashboard');
}
```

**Cara Menggunakan Gate di Blade:**

```blade
{{-- Menggunakan @can directive --}}
@can('access-admin-panel')
    <a href="/admin" class="nav-link">Admin Panel</a>
@endcan

{{-- Menggunakan @cannot directive --}}
@cannot('access-admin-panel')
    <p>Anda tidak memiliki akses ke panel admin.</p>
@endcannot

{{-- Menggunakan Gate::allows() langsung --}}
@if(Gate::allows('access-admin-panel'))
    <div class="admin-section">...</div>
@endif

{{-- Menggunakan auth()->user() untuk cek role --}}
@if(auth()->user()->role === 'admin')
    <span class="badge">Admin</span>
@endif
```

**Contoh Implementasi Gates Lengkap:**

```php
// app/Providers/AuthServiceProvider.php
use Illuminate\Support\Facades\Gate;
use App\Models\User;

public function boot(): void
{
    // Gate 1: Akses admin panel
    Gate::define('access-admin-panel', function (User $user) {
        return $user->role === 'admin';
    });

    // Gate 2: Manage users (admin dan superadmin)
    Gate::define('manage-users', function (User $user) {
        return in_array($user->role, ['admin', 'superadmin']);
    });

    // Gate 3: Edit settings (hanya admin)
    Gate::define('edit-settings', function (User $user) {
        return $user->role === 'admin';
    });

    // Gate 4: View reports (admin dan manager)
    Gate::define('view-reports', function (User $user) {
        return in_array($user->role, ['admin', 'manager']);
    });

    // Gate 5: Dengan parameter tambahan
    Gate::define('edit-post', function (User $user, Post $post) {
        return $user->id === $post->user_id || $user->role === 'admin';
    });
}
```

**Menggunakan Gate dengan Parameter:**

```php
// Definisi Gate dengan parameter
Gate::define('edit-post', function (User $user, Post $post) {
    return $user->id === $post->user_id;
});

// Menggunakan di Controller
public function edit(Post $post)
{
    $this->authorize('edit-post', $post);
    return view('posts.edit', compact('post'));
}

// Menggunakan di Blade
@can('edit-post', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit</a>
@endcan
```

---

### 8. Policies

Policies adalah class yang mengelompokkan logika otorisasi untuk satu model tertentu. Lebih terstruktur dari Gates dan cocok untuk operasi CRUD.

**Membuat Policy:**

```bash
php artisan make:policy UserPolicy --model=User
```

File akan dibuat di `app/Policies/UserPolicy.php`:

```php
namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Hanya admin yang bisa melihat daftar semua user
     */
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya admin yang bisa membuat user baru
     */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Admin bisa update siapa saja, user hanya bisa update dirinya sendiri
     */
    public function update(User $user, User $model): bool
    {
        return $user->role === 'admin' || $user->id === $model->id;
    }

    /**
     * Hanya admin yang bisa hapus user, dan tidak bisa hapus dirinya sendiri
     */
    public function delete(User $user, User $model): bool
    {
        return $user->role === 'admin' && $user->id !== $model->id;
    }
}
```

**Mendaftarkan Policy di AuthServiceProvider:**

```php
// app/Providers/AuthServiceProvider.php
use App\Models\User;
use App\Policies\UserPolicy;

protected $policies = [
    User::class => UserPolicy::class,
];
```

> **Catatan:** Laravel 10 mendukung auto-discovery policy, jadi pendaftaran manual opsional jika nama file mengikuti konvensi.

**Menggunakan Policy di Controller:**

```php
public function index()
{
    $this->authorize('viewAny', User::class);
    // ...
}

public function update(Request $request, User $targetUser)
{
    $this->authorize('update', $targetUser);
    // ...
}

public function destroy(User $targetUser)
{
    $this->authorize('delete', $targetUser);
    // ...
}
```

**Menggunakan Policy di Blade:**

```blade
@can('create', App\Models\User::class)
    <a href="{{ route('users.create') }}" class="btn btn-primary">Tambah User</a>
@endcan

@can('delete', $user)
    <button onclick="deleteUser({{ $user->id }})">Hapus</button>
@endcan
```

**Method-Method Standar dalam Policy:**

Ketika membuat policy, Laravel menyediakan method-method standar yang mengikuti konvensi CRUD:

| Method | Kapan Dipanggil | Parameter |
|---|---|---|
| `viewAny()` | Melihat daftar resource | `User $user` |
| `view()` | Melihat satu resource | `User $user, Model $model` |
| `create()` | Membuat resource baru | `User $user` |
| `update()` | Mengupdate resource | `User $user, Model $model` |
| `delete()` | Menghapus resource | `User $user, Model $model` |
| `restore()` | Restore soft-deleted resource | `User $user, Model $model` |
| `forceDelete()` | Permanent delete | `User $user, Model $model` |

**Contoh Policy Lengkap untuk Model Post:**

```php
namespace App\Policies;

use App\Models\User;
use App\Models\Post;

class PostPolicy
{
    /**
     * Siapa saja bisa melihat daftar post yang published
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Siapa saja bisa melihat post yang published
     * Tapi hanya author atau admin yang bisa lihat draft
     */
    public function view(User $user, Post $post): bool
    {
        if ($post->status === 'published') {
            return true;
        }

        return $user->id === $post->user_id || $user->role === 'admin';
    }

    /**
     * Hanya user dengan role 'author' atau 'admin' yang bisa buat post
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['author', 'admin']);
    }

    /**
     * Hanya author atau admin yang bisa edit post
     */
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    /**
     * Hanya author atau admin yang bisa hapus post
     */
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    /**
     * Hanya admin yang bisa restore post
     */
    public function restore(User $user, Post $post): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Hanya admin yang bisa permanent delete
     */
    public function forceDelete(User $user, Post $post): bool
    {
        return $user->role === 'admin';
    }
}
```

**Menggunakan Policy di Controller (Contoh Lengkap):**

```php
namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * Tampilkan daftar post
     */
    public function index()
    {
        // Cek apakah user bisa melihat daftar post
        $this->authorize('viewAny', Post::class);

        $posts = Post::all();
        return view('posts.index', compact('posts'));
    }

    /**
     * Tampilkan satu post
     */
    public function show(Post $post)
    {
        // Cek apakah user bisa melihat post ini
        $this->authorize('view', $post);

        return view('posts.show', compact('post'));
    }

    /**
     * Form untuk membuat post baru
     */
    public function create()
    {
        // Cek apakah user bisa membuat post
        $this->authorize('create', Post::class);

        return view('posts.create');
    }

    /**
     * Simpan post baru
     */
    public function store(Request $request)
    {
        $this->authorize('create', Post::class);

        $post = Post::create($request->validated());
        return redirect()->route('posts.show', $post);
    }

    /**
     * Form untuk edit post
     */
    public function edit(Post $post)
    {
        // Cek apakah user bisa edit post ini
        $this->authorize('update', $post);

        return view('posts.edit', compact('post'));
    }

    /**
     * Update post
     */
    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        $post->update($request->validated());
        return redirect()->route('posts.show', $post);
    }

    /**
     * Hapus post
     */
    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $post->delete();
        return redirect()->route('posts.index');
    }
}
```

**Menggunakan Policy di Blade (Contoh Lengkap):**

```blade
{{-- resources/views/posts/index.blade.php --}}

<div class="posts-container">
    {{-- Tombol tambah post hanya muncul jika user bisa create --}}
    @can('create', App\Models\Post::class)
        <a href="{{ route('posts.create') }}" class="btn btn-primary">
            + Buat Post Baru
        </a>
    @endcan

    {{-- Daftar post --}}
    @foreach($posts as $post)
        <div class="post-card">
            <h3>{{ $post->title }}</h3>
            <p>{{ $post->excerpt }}</p>

            {{-- Tombol view --}}
            @can('view', $post)
                <a href="{{ route('posts.show', $post) }}" class="btn btn-info">
                    Lihat
                </a>
            @endcan

            {{-- Tombol edit hanya muncul jika user bisa update --}}
            @can('update', $post)
                <a href="{{ route('posts.edit', $post) }}" class="btn btn-warning">
                    Edit
                </a>
            @endcan

            {{-- Tombol hapus hanya muncul jika user bisa delete --}}
            @can('delete', $post)
                <form action="{{ route('posts.destroy', $post) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Yakin?')">
                        Hapus
                    </button>
                </form>
            @endcan
        </div>
    @endforeach
</div>
```

**Alur Kerja Policy Secara Detail:**

```
┌─────────────────────────────────────────────────────────────┐
│  User Klik Tombol "Edit Post"                               │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
        ┌────────────────────────────────┐
        │  Kirim Request ke              │
        │  PostController@edit($post)    │
        └────────────┬───────────────────┘
                     │
                     ▼
        ┌────────────────────────────────┐
        │  $this->authorize('update',    │
        │  $post)                        │
        └────────────┬───────────────────┘
                     │
                     ▼
        ┌────────────────────────────────┐
        │  Laravel cari Policy untuk     │
        │  model Post (PostPolicy)       │
        └────────────┬───────────────────┘
                     │
                     ▼
        ┌────────────────────────────────┐
        │  Jalankan method 'update' di   │
        │  PostPolicy dengan parameter:  │
        │  - User aktif (auth()->user()) │
        │  - Post instance yang ditarget │
        └────────────┬───────────────────┘
                     │
        ┌────────────┴────────────┐
        │                         │
    return true              return false
        │                         │
        ▼                         ▼
    ┌──────────────┐      ┌──────────────────┐
    │ Lanjut ke    │      │ Throw            │
    │ method edit  │      │ AuthorizationEx  │
    │ tampilkan    │      │ ception          │
    │ form edit    │      │ Tampil 403       │
    └──────────────┘      └──────────────────┘
```

---

### 9. Authorization di Controller & View

**Ringkasan cara penggunaan authorization:**

```php
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;

// 1. Cek manual dengan Gate
if (Gate::allows('manage-users')) { ... }
if (Gate::denies('manage-users')) { abort(403); }

// 2. Authorize (throw AuthorizationException jika gagal → tampil 403)
$this->authorize('manage-users');           // Gate
$this->authorize('update', $user);          // Policy

// 3. Cek role langsung
if (Auth::user()->role === 'admin') { ... }

// 4. Via model user
if (auth()->user()->role === 'admin') { ... }
```

**Di Blade View:**

```blade
{{-- Berdasarkan Gate --}}
@can('manage-users')
    <div class="admin-tools">...</div>
@endcan

{{-- Berdasarkan Policy --}}
@can('update', $user)
    <a href="{{ route('users.edit', $user) }}">Edit</a>
@endcan

{{-- Berdasarkan role langsung --}}
@if(auth()->user()->role === 'admin')
    <span class="badge bg-danger">Admin</span>
@endif

{{-- Menampilkan info user yang login --}}
<p>Halo, {{ auth()->user()->name }}</p>
```

---

### Perbandingan Praktis: Gates vs Policies

**Skenario 1: Akses Admin Panel**

Gunakan **Gates** karena ini aksi global, tidak terikat ke model tertentu:

```php
// AuthServiceProvider
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});

// Controller
public function index()
{
    $this->authorize('access-admin-panel');
    return view('admin.dashboard');
}

// Blade
@can('access-admin-panel')
    <a href="/admin">Admin Panel</a>
@endcan
```

**Skenario 2: Edit Post Milik Sendiri**

Gunakan **Policies** karena ini terikat ke model Post tertentu:

```php
// PostPolicy
public function update(User $user, Post $post): bool
{
    return $user->id === $post->user_id;
}

// Controller
public function update(Request $request, Post $post)
{
    $this->authorize('update', $post);
    $post->update($request->validated());
}

// Blade
@can('update', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit</a>
@endcan
```

**Skenario 3: Manage Users (Admin Only)**

Bisa menggunakan **Gates** atau **Policies**, tergantung konteks:

```php
// Opsi 1: Gates (jika hanya cek role)
Gate::define('manage-users', function (User $user) {
    return $user->role === 'admin';
});

// Opsi 2: Policies (jika ada logika kompleks per user)
public function viewAny(User $user): bool
{
    return $user->role === 'admin';
}
```

**Skenario 4: Publish Article (Author atau Admin)**

Gunakan **Policies** karena terikat ke model Article:

```php
// ArticlePolicy
public function publish(User $user, Article $article): bool
{
    return $user->id === $article->user_id || $user->role === 'admin';
}

// Controller
public function publish(Article $article)
{
    $this->authorize('publish', $article);
    $article->update(['status' => 'published']);
}
```

---

### Tabel Ringkasan: Kapan Menggunakan Apa

| Situasi | Gunakan | Alasan |
|---|---|---|
| Akses halaman admin | Gates | Global, tidak terikat model |
| Edit post milik sendiri | Policies | Terikat ke model Post |
| Manage users | Gates | Global, cek role saja |
| Delete comment milik sendiri | Policies | Terikat ke model Comment |
| View reports | Gates | Global, cek permission |
| Restore soft-deleted post | Policies | Terikat ke model Post |
| Access settings | Gates | Global, tidak terikat model |
| Update user profile | Policies | Terikat ke model User |

---

### Best Practices & Tips untuk Gates & Policies

**1. Selalu Gunakan `$this->authorize()` di Controller**

```php
// ✅ BAIK - Otomatis throw 403 jika gagal
public function edit(Post $post)
{
    $this->authorize('update', $post);
    return view('posts.edit', compact('post'));
}

// ❌ KURANG BAIK - Manual check
public function edit(Post $post)
{
    if (!auth()->user()->can('update', $post)) {
        abort(403);
    }
    return view('posts.edit', compact('post'));
}
```

**2. Gunakan `@can` di Blade untuk Kontrol Tampilan**

```blade
{{-- ✅ BAIK - Sembunyikan tombol jika tidak punya akses --}}
@can('delete', $post)
    <button onclick="deletePost({{ $post->id }})">Hapus</button>
@endcan

{{-- ❌ KURANG BAIK - Tampilkan tombol tapi error saat diklik --}}
<button onclick="deletePost({{ $post->id }})">Hapus</button>
```

**3. Pisahkan Logika Authorization dari Business Logic**

```php
// ✅ BAIK - Logika authorization di Policy
class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}

// ❌ KURANG BAIK - Logika authorization di Controller
public function update(Request $request, Post $post)
{
    if (auth()->id() !== $post->user_id) {
        abort(403);
    }
    // ...
}
```

**4. Gunakan Method Naming Convention yang Konsisten**

```php
// ✅ BAIK - Mengikuti konvensi Laravel
public function viewAny(User $user): bool { }
public function view(User $user, Post $post): bool { }
public function create(User $user): bool { }
public function update(User $user, Post $post): bool { }
public function delete(User $user, Post $post): bool { }

// ❌ KURANG BAIK - Nama method tidak konsisten
public function canViewAll(User $user): bool { }
public function canSeeOne(User $user, Post $post): bool { }
public function canMakeNew(User $user): bool { }
```

**5. Dokumentasikan Setiap Gate dan Policy**

```php
// ✅ BAIK - Ada dokumentasi
/**
 * Hanya admin yang bisa akses panel admin
 * @param User $user
 * @return bool
 */
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});

// ❌ KURANG BAIK - Tidak ada dokumentasi
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});
```

---

### Troubleshooting Umum

**Problem 1: Policy tidak ditemukan**

```
Error: Call to undefined method App\Policies\PostPolicy::update()
```

**Solusi:**
- Pastikan nama method di Policy sesuai dengan yang dipanggil
- Pastikan Policy sudah didaftarkan di `AuthServiceProvider`
- Jalankan `php artisan cache:clear`

**Problem 2: `@can` tidak bekerja di Blade**

```blade
{{-- Tidak menampilkan tombol meski user punya akses --}}
@can('update', $post)
    <button>Edit</button>
@endcan
```

**Solusi:**
- Pastikan user sudah login (`auth()->check()`)
- Pastikan Policy method mengembalikan `true`
- Cek apakah ada typo di nama method

**Problem 3: Authorization Exception tidak menampilkan 403**

```
Error: AuthorizationException tidak ditangkap
```

**Solusi:**
- Pastikan file `resources/views/errors/403.blade.php` ada
- Pastikan `APP_DEBUG=false` di `.env` untuk production
- Cek `app/Exceptions/Handler.php` untuk custom error handling

**Problem 4: Gate tidak bekerja di Blade**

```blade
{{-- Tidak menampilkan elemen meski Gate return true --}}
@can('manage-users')
    <div>Admin Tools</div>
@endcan
```

**Solusi:**
- Pastikan Gate sudah didefinisikan di `AuthServiceProvider`
- Pastikan user sudah login
- Jalankan `php artisan cache:clear`

---

### 10. Studi Kasus: Proteksi Halaman User Management

Pada proyek ini, kita akan menerapkan authentication dan authorization pada halaman **User Management** yang sudah ada.

**Skenario:**
- Halaman user management hanya bisa diakses oleh user yang sudah **login**
- Hanya user dengan role **admin** yang bisa mengakses halaman tersebut
- Tombol tambah, edit, dan hapus hanya muncul untuk **admin**

**Step 1 — Proteksi route dengan middleware**

```php
// routes/web.php
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/user-management', [UserManagementController::class, 'index'])->name('user-management.index');
    Route::get('/user-management/create', [UserManagementController::class, 'create'])->name('user-management.create');
    Route::post('/user-management', [UserManagementController::class, 'store'])->name('user-management.store');
    Route::put('/user-management/{id}', [UserManagementController::class, 'update'])->name('user-management.update');
    Route::delete('/user-management/{id}', [UserManagementController::class, 'destroy'])->name('user-management.destroy');
});
```

**Step 2 — Definisikan Gate di AuthServiceProvider**

```php
// app/Providers/AuthServiceProvider.php
Gate::define('manage-users', function ($user) {
    return $user->role === 'admin';
});
```

**Step 3 — Gunakan Gate di Controller**

```php
// app/Http/Controllers/UserManagementController.php
use Illuminate\Support\Facades\Gate;

public function index()
{
    Gate::authorize('manage-users');

    $users = $this->userModel->getUser();
    $kelas = $this->kelasModel->getKelas();
    return view('user-management', compact('users', 'kelas'));
}
```

**Step 4 — Kontrol tampilan di Blade**

```blade
{{-- resources/views/user-management.blade.php --}}

@can('manage-users')
    <a href="{{ route('user-management.create') }}" class="btn btn-primary">
        + Tambah User
    </a>
@endcan

{{-- Di dalam tabel --}}
@can('manage-users')
    <td>
        <button class="btn btn-sm btn-warning">Edit</button>
        <button class="btn btn-sm btn-danger">Hapus</button>
    </td>
@endcan
```

**Step 5 — Buat halaman error 403**

File `resources/views/errors/403.blade.php` sudah ada di proyek ini. Pastikan isinya informatif:

```blade
@extends('layouts.app')

@section('content')
<div class="text-center mt-5">
    <h1>403</h1>
    <p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>
    <a href="{{ url('/dashboard') }}">Kembali ke Dashboard</a>
</div>
@endsection
```

---

## Alur Kerja Lengkap

```
[1] Install Breeze
        ↓
[2] php artisan migrate
        ↓
[3] Tambah kolom role ke tabel users (migration baru)
        ↓
[4] Update Model User ($fillable)
        ↓
[5] Buat RoleMiddleware → daftarkan di Kernel
        ↓
[6] Definisikan Gates di AuthServiceProvider
        ↓
[7] Buat Policy (opsional, untuk resource CRUD)
        ↓
[8] Proteksi route dengan middleware auth + role
        ↓
[9] Gunakan Gate::authorize() di Controller
        ↓
[10] Gunakan @can di Blade View
```

---

## Perintah Artisan yang Digunakan

```bash
# Install Breeze
composer require laravel/breeze --dev
php artisan breeze:install

# Jalankan migrasi
php artisan migrate

# Buat migration untuk kolom role
php artisan make:migration add_role_to_users_table --table=users

# Buat middleware
php artisan make:middleware RoleMiddleware

# Buat policy
php artisan make:policy UserPolicy --model=User

# Seed database
php artisan db:seed

# Build frontend assets
npm install && npm run dev
```

---

## Latihan

1. Install Laravel Breeze pada proyek yang sudah ada, lalu pastikan halaman register dan login berfungsi.
2. Tambahkan kolom `role` dengan nilai `admin` dan `user` pada tabel users.
3. Buat seeder untuk membuat 1 akun admin dan 1 akun user biasa.
4. Buat `RoleMiddleware` dan proteksi route `/user-management` agar hanya bisa diakses oleh admin.
5. Definisikan Gate `manage-users` dan gunakan `Gate::authorize()` di `UserManagementController`.
6. Tampilkan/sembunyikan tombol "Tambah User" dan aksi edit/hapus menggunakan `@can` di Blade.
7. Uji coba dengan login sebagai admin dan sebagai user biasa, pastikan akses terbatas sesuai role.
8. **(Tantangan)** Buat Policy untuk model User dan gunakan di controller untuk mengontrol aksi update dan delete.

---

## Referensi

- [Laravel Documentation — Authentication](https://laravel.com/docs/10.x/authentication)
- [Laravel Documentation — Authorization](https://laravel.com/docs/10.x/authorization)
- [Laravel Breeze — GitHub](https://github.com/laravel/breeze)
- [Laravel Middleware](https://laravel.com/docs/10.x/middleware)


---

## Ringkasan Visual: Gates vs Policies

### Diagram Perbandingan

```
┌─────────────────────────────────────────────────────────────────┐
│                    AUTHORIZATION DECISION TREE                  │
└─────────────────────────────────────────────────────────────────┘

                    Apakah aksi terikat ke model?
                              │
                    ┌─────────┴─────────┐
                    │                   │
                   TIDAK               YA
                    │                   │
                    ▼                   ▼
            ┌──────────────┐    ┌──────────────┐
            │ Gunakan      │    │ Gunakan      │
            │ GATES        │    │ POLICIES     │
            └──────────────┘    └──────────────┘
                    │                   │
        ┌───────────┴───────────┐       │
        │                       │       │
    Contoh:               Contoh:       │
    - Access admin        - Edit post   │
    - Manage users        - Delete      │
    - View reports          comment    │
    - Edit settings       - Update      │
                            profile    │
```

### Cheat Sheet: Kapan Pakai Apa

```
GATES (Closure-based)
├─ Aksi global, tidak terikat model
├─ Didefinisikan di AuthServiceProvider
├─ Contoh: access-admin-panel, manage-users
├─ Cara pakai: Gate::authorize('nama-gate')
└─ Di Blade: @can('nama-gate')

POLICIES (Class-based)
├─ Aksi terikat ke model tertentu
├─ Didefinisikan di app/Policies/
├─ Contoh: PostPolicy, UserPolicy
├─ Cara pakai: $this->authorize('method', $model)
└─ Di Blade: @can('method', $model)
```

### Alur Keputusan Authorization

```
┌──────────────────────────────────────────────────────────────┐
│                  User Akses Halaman/Fitur                    │
└────────────────────────┬─────────────────────────────────────┘
                         │
                         ▼
        ┌────────────────────────────────┐
        │ Middleware 'auth' Cek Login    │
        └────────────┬───────────────────┘
                     │
        ┌────────────┴────────────┐
        │                         │
    Belum Login              Sudah Login
        │                         │
        ▼                         ▼
    Redirect ke          ┌──────────────────┐
    /login              │ Masuk Controller  │
                        └────────┬──────────┘
                                 │
                                 ▼
                    ┌────────────────────────────┐
                    │ Cek Authorization         │
                    │ (Gates/Policies)          │
                    └────────────┬───────────────┘
                                 │
                    ┌────────────┴────────────┐
                    │                         │
              Diizinkan                  Ditolak
                    │                         │
                    ▼                         ▼
            ┌──────────────┐         ┌──────────────┐
            │ Jalankan     │         │ Throw 403    │
            │ Action       │         │ Unauthorized │
            │ Tampilkan    │         │ Tampil error │
            │ View         │         │ page         │
            └──────────────┘         └──────────────┘
```

---

## Checklist Implementasi

Gunakan checklist ini untuk memastikan authorization sudah benar:

- [ ] Kolom `role` sudah ditambahkan ke tabel users
- [ ] Model User sudah di-update dengan `$fillable` yang benar
- [ ] RoleMiddleware sudah dibuat dan didaftarkan di Kernel
- [ ] Gates sudah didefinisikan di AuthServiceProvider
- [ ] Policies sudah dibuat (jika diperlukan)
- [ ] Route sudah diproteksi dengan middleware `auth` dan `role`
- [ ] Controller sudah menggunakan `$this->authorize()`
- [ ] Blade view sudah menggunakan `@can` directive
- [ ] File error 403 sudah ada dan informatif
- [ ] Seeder sudah membuat user admin dan user biasa
- [ ] Sudah ditest dengan login sebagai admin dan user biasa

---

## Kesimpulan

**Gates** dan **Policies** adalah dua mekanisme authorization yang powerful di Laravel:

1. **Gates** cocok untuk aturan global yang sederhana dan tidak terikat ke model tertentu
2. **Policies** cocok untuk aturan yang terikat ke model tertentu, terutama untuk operasi CRUD
3. Keduanya bisa digunakan bersama dalam satu aplikasi
4. Selalu gunakan `$this->authorize()` di controller untuk konsistensi
5. Gunakan `@can` di Blade untuk kontrol tampilan berdasarkan hak akses
6. Dokumentasikan setiap Gate dan Policy untuk kemudahan maintenance

Dengan memahami kedua mekanisme ini, Anda dapat membangun sistem authorization yang aman, terstruktur, dan mudah di-maintain.

---

## Referensi

- [Laravel Documentation — Authentication](https://laravel.com/docs/10.x/authentication)
- [Laravel Documentation — Authorization](https://laravel.com/docs/10.x/authorization)
- [Laravel Breeze — GitHub](https://github.com/laravel/breeze)
- [Laravel Middleware](https://laravel.com/docs/10.x/middleware)
