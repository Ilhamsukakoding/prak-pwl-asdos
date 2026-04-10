# Visual Guide: Gates & Policies di Laravel

Panduan visual lengkap untuk memahami Gates dan Policies dengan diagram dan contoh praktis.

---

## 1. Perbandingan Gates vs Policies

### Tabel Perbandingan Lengkap

| Aspek | Gates | Policies |
|---|---|---|
| **Tipe** | Closure (Anonymous Function) | Class |
| **File** | `app/Providers/AuthServiceProvider.php` | `app/Policies/` |
| **Binding** | Tidak terikat model | Terikat ke satu model |
| **Kapan Digunakan** | Aturan global, sederhana | Aturan CRUD resource |
| **Contoh** | `access-admin-panel` | `PostPolicy::update()` |
| **Kompleksitas** | Rendah | Menengah-Tinggi |
| **Maintenance** | Mudah untuk aturan sedikit | Mudah untuk aturan banyak |

---

## 2. Alur Kerja Authorization

### Diagram Alur Lengkap

```
┌─────────────────────────────────────────────────────────────────┐
│                    HTTP Request Masuk                           │
└────────────────────────┬────────────────────────────────────────┘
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

## 3. Alur Kerja Gates

### Diagram Alur Gates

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

### Contoh Implementasi Gates

```php
// Definisi di AuthServiceProvider
Gate::define('manage-users', function (User $user) {
    return $user->role === 'admin';
});

// Penggunaan di Controller
public function index()
{
    Gate::authorize('manage-users');  // ← Cek Gate
    // ...
}

// Penggunaan di Blade
@can('manage-users')
    <div>Admin Tools</div>
@endcan
```

### Alur Eksekusi Gates

```
1. Gate::authorize('manage-users')
   ↓
2. Laravel cari Gate 'manage-users' di AuthServiceProvider
   ↓
3. Jalankan closure: function (User $user) { ... }
   ↓
4. Closure return true atau false
   ↓
5. Jika true → lanjut eksekusi
   Jika false → throw AuthorizationException (tampil 403)
```

---

## 4. Alur Kerja Policies

### Diagram Alur Policies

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
│  - User aktif (auth()->user())       │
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

### Contoh Implementasi Policies

```php
// Definisi di PostPolicy
public function update(User $user, Post $post): bool
{
    return $user->id === $post->user_id;
}

// Penggunaan di Controller
public function update(Request $request, Post $post)
{
    $this->authorize('update', $post);  // ← Cek Policy
    // ...
}

// Penggunaan di Blade
@can('update', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit</a>
@endcan
```

### Alur Eksekusi Policies

```
1. $this->authorize('update', $post)
   ↓
2. Laravel cari Policy untuk model Post (PostPolicy)
   ↓
3. Jalankan method 'update' di PostPolicy
   ↓
4. Method return true atau false
   ↓
5. Jika true → lanjut eksekusi
   Jika false → throw AuthorizationException (tampil 403)
```

---

## 5. Decision Tree: Kapan Pakai Gates vs Policies

### Diagram Keputusan

```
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

### Tabel Keputusan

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

## 6. Skenario Praktis

### Skenario 1: Akses Admin Panel

**Gunakan: GATES**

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

**Alasan:** Aksi global, tidak terikat ke model tertentu, hanya cek role.

---

### Skenario 2: Edit Post Milik Sendiri

**Gunakan: POLICIES**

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

**Alasan:** Aksi terikat ke model Post tertentu, perlu cek kepemilikan.

---

### Skenario 3: Manage Users (Admin Only)

**Opsi 1: GATES (Jika hanya cek role)**

```php
Gate::define('manage-users', function (User $user) {
    return $user->role === 'admin';
});
```

**Opsi 2: POLICIES (Jika ada logika kompleks)**

```php
public function viewAny(User $user): bool
{
    return $user->role === 'admin';
}
```

---

### Skenario 4: Publish Article (Author atau Admin)

**Gunakan: POLICIES**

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

**Alasan:** Aksi terikat ke model Article, perlu cek kepemilikan atau role.

---

## 7. Method-Method Standar dalam Policy

### Tabel Method CRUD

| Method | Kapan Dipanggil | Parameter | Contoh |
|---|---|---|---|
| `viewAny()` | Melihat daftar resource | `User $user` | Lihat semua post |
| `view()` | Melihat satu resource | `User $user, Model $model` | Lihat satu post |
| `create()` | Membuat resource baru | `User $user` | Buat post baru |
| `update()` | Mengupdate resource | `User $user, Model $model` | Edit post |
| `delete()` | Menghapus resource | `User $user, Model $model` | Hapus post |
| `restore()` | Restore soft-deleted | `User $user, Model $model` | Restore post |
| `forceDelete()` | Permanent delete | `User $user, Model $model` | Permanent delete |

### Contoh Implementasi Lengkap

```php
namespace App\Policies;

use App\Models\User;
use App\Models\Post;

class PostPolicy
{
    // Siapa saja bisa lihat daftar post published
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Siapa saja bisa lihat post published, tapi hanya author/admin lihat draft
    public function view(User $user, Post $post): bool
    {
        if ($post->status === 'published') {
            return true;
        }
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    // Hanya author atau admin yang bisa buat post
    public function create(User $user): bool
    {
        return in_array($user->role, ['author', 'admin']);
    }

    // Hanya author atau admin yang bisa edit post
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    // Hanya author atau admin yang bisa hapus post
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    // Hanya admin yang bisa restore
    public function restore(User $user, Post $post): bool
    {
        return $user->role === 'admin';
    }

    // Hanya admin yang bisa permanent delete
    public function forceDelete(User $user, Post $post): bool
    {
        return $user->role === 'admin';
    }
}
```

---

## 8. Cara Penggunaan di Controller

### Pattern 1: Menggunakan Gates

```php
use Illuminate\Support\Facades\Gate;

public function index()
{
    // Cara 1: Manual check
    if (Gate::allows('manage-users')) {
        // User diizinkan
    }

    // Cara 2: Manual check dengan denies
    if (Gate::denies('manage-users')) {
        abort(403);
    }

    // Cara 3: Authorize (recommended)
    Gate::authorize('manage-users');

    // Cara 4: Menggunakan $this->authorize()
    $this->authorize('manage-users');

    return view('users.index');
}
```

### Pattern 2: Menggunakan Policies

```php
public function index()
{
    // Cek viewAny
    $this->authorize('viewAny', User::class);
    return view('users.index');
}

public function show(User $user)
{
    // Cek view
    $this->authorize('view', $user);
    return view('users.show', compact('user'));
}

public function create()
{
    // Cek create
    $this->authorize('create', User::class);
    return view('users.create');
}

public function update(Request $request, User $user)
{
    // Cek update
    $this->authorize('update', $user);
    $user->update($request->validated());
}

public function destroy(User $user)
{
    // Cek delete
    $this->authorize('delete', $user);
    $user->delete();
}
```

---

## 9. Cara Penggunaan di Blade

### Pattern 1: Menggunakan Gates

```blade
{{-- Tampilkan jika user punya akses --}}
@can('manage-users')
    <div class="admin-tools">
        <a href="/admin">Admin Panel</a>
    </div>
@endcan

{{-- Tampilkan jika user TIDAK punya akses --}}
@cannot('manage-users')
    <p>Anda tidak memiliki akses.</p>
@endcannot

{{-- Menggunakan Gate::allows() langsung --}}
@if(Gate::allows('manage-users'))
    <button>Manage Users</button>
@endif
```

### Pattern 2: Menggunakan Policies

```blade
{{-- Tampilkan tombol create jika user bisa create --}}
@can('create', App\Models\Post::class)
    <a href="{{ route('posts.create') }}" class="btn btn-primary">
        + Buat Post Baru
    </a>
@endcan

{{-- Tampilkan tombol edit jika user bisa update post ini --}}
@can('update', $post)
    <a href="{{ route('posts.edit', $post) }}" class="btn btn-warning">
        Edit
    </a>
@endcan

{{-- Tampilkan tombol delete jika user bisa delete post ini --}}
@can('delete', $post)
    <form action="{{ route('posts.destroy', $post) }}" method="POST" style="display:inline;">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Hapus</button>
    </form>
@endcan
```

---

## 10. Best Practices

### ✅ DO's

```php
// ✅ Gunakan $this->authorize() di Controller
public function edit(Post $post)
{
    $this->authorize('update', $post);
    return view('posts.edit', compact('post'));
}

// ✅ Gunakan @can di Blade untuk kontrol tampilan
@can('delete', $post)
    <button>Hapus</button>
@endcan

// ✅ Pisahkan logika authorization dari business logic
class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}

// ✅ Dokumentasikan setiap Gate dan Policy
/**
 * Hanya admin yang bisa akses panel admin
 */
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});

// ✅ Gunakan method naming convention yang konsisten
public function viewAny(User $user): bool { }
public function view(User $user, Post $post): bool { }
public function create(User $user): bool { }
public function update(User $user, Post $post): bool { }
public function delete(User $user, Post $post): bool { }
```

### ❌ DON'Ts

```php
// ❌ Jangan manual check di Controller
public function edit(Post $post)
{
    if (auth()->id() !== $post->user_id) {
        abort(403);
    }
    return view('posts.edit', compact('post'));
}

// ❌ Jangan tampilkan tombol tanpa cek akses
<button onclick="deletePost({{ $post->id }})">Hapus</button>

// ❌ Jangan campur logika authorization dengan business logic
public function update(Request $request, Post $post)
{
    if (auth()->id() !== $post->user_id) {
        abort(403);
    }
    $post->update($request->validated());
}

// ❌ Jangan gunakan nama method yang tidak konsisten
public function canViewAll(User $user): bool { }
public function canSeeOne(User $user, Post $post): bool { }
public function canMakeNew(User $user): bool { }
```

---

## 11. Troubleshooting

### Problem 1: Policy tidak ditemukan

```
Error: Call to undefined method App\Policies\PostPolicy::update()
```

**Solusi:**
1. Pastikan nama method di Policy sesuai dengan yang dipanggil
2. Pastikan Policy sudah didaftarkan di `AuthServiceProvider`
3. Jalankan `php artisan cache:clear`

---

### Problem 2: @can tidak bekerja di Blade

```blade
{{-- Tidak menampilkan tombol meski user punya akses --}}
@can('update', $post)
    <button>Edit</button>
@endcan
```

**Solusi:**
1. Pastikan user sudah login (`auth()->check()`)
2. Pastikan Policy method mengembalikan `true`
3. Cek apakah ada typo di nama method
4. Jalankan `php artisan cache:clear`

---

### Problem 3: Authorization Exception tidak menampilkan 403

```
Error: AuthorizationException tidak ditangkap
```

**Solusi:**
1. Pastikan file `resources/views/errors/403.blade.php` ada
2. Pastikan `APP_DEBUG=false` di `.env` untuk production
3. Cek `app/Exceptions/Handler.php` untuk custom error handling

---

### Problem 4: Gate tidak bekerja di Blade

```blade
{{-- Tidak menampilkan elemen meski Gate return true --}}
@can('manage-users')
    <div>Admin Tools</div>
@endcan
```

**Solusi:**
1. Pastikan Gate sudah didefinisikan di `AuthServiceProvider`
2. Pastikan user sudah login
3. Jalankan `php artisan cache:clear`

---

## 12. Checklist Implementasi

- [ ] Memahami perbedaan Gates vs Policies
- [ ] Tahu kapan menggunakan Gates
- [ ] Tahu kapan menggunakan Policies
- [ ] Bisa membuat Gates di AuthServiceProvider
- [ ] Bisa membuat Policies dengan `php artisan make:policy`
- [ ] Bisa menggunakan `$this->authorize()` di Controller
- [ ] Bisa menggunakan `@can` di Blade
- [ ] Bisa menggunakan `@cannot` di Blade
- [ ] Memahami alur kerja authorization
- [ ] Bisa troubleshoot masalah authorization

---

## Kesimpulan

**Gates** dan **Policies** adalah dua mekanisme authorization yang powerful:

- **Gates** untuk aturan global yang sederhana
- **Policies** untuk aturan yang terikat ke model tertentu
- Keduanya bisa digunakan bersama dalam satu aplikasi
- Selalu gunakan `$this->authorize()` di controller
- Gunakan `@can` di Blade untuk kontrol tampilan
- Dokumentasikan setiap Gate dan Policy

Dengan memahami kedua mekanisme ini, Anda dapat membangun sistem authorization yang aman, terstruktur, dan mudah di-maintain.
