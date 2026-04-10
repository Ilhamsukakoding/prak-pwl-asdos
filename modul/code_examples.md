# Code Examples: Gates & Policies

Contoh kode praktis untuk implementasi Gates dan Policies.

---

## Gates Examples

### Definisi Gates

```php
// app/Providers/AuthServiceProvider.php
Gate::define('access-admin-panel', function (User $user) {
    return $user->role === 'admin';
});

Gate::define('manage-users', function (User $user) {
    return in_array($user->role, ['admin', 'moderator']);
});

Gate::define('edit-post', function (User $user, $post) {
    return $user->id === $post->user_id || $user->role === 'admin';
});
```

### Menggunakan Gates di Controller

```php
public function dashboard()
{
    $this->authorize('access-admin-panel');
    return view('admin.dashboard');
}

public function editPost($postId)
{
    $post = Post::findOrFail($postId);
    $this->authorize('edit-post', $post);
    return view('posts.edit', compact('post'));
}
```

### Menggunakan Gates di Blade

```blade
@can('access-admin-panel')
    <a href="/admin">Admin Panel</a>
@endcan

@can('manage-users')
    <a href="/users">Manage Users</a>
@endcan

@can('edit-post', $post)
    <a href="{{ route('posts.edit', $post) }}">Edit</a>
@endcan
```

---

## Policies Examples

### Membuat Policy

```bash
php artisan make:policy PostPolicy --model=Post
```

### Implementasi Policy

```php
// app/Policies/PostPolicy.php
namespace App\Policies;

use App\Models\User;
use App\Models\Post;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Post $post): bool
    {
        if ($post->status === 'published') {
            return true;
        }
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['author', 'admin']);
    }

    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }
}
```

### Menggunakan Policy di Controller

```php
public function index()
{
    $this->authorize('viewAny', Post::class);
    $posts = Post::all();
    return view('posts.index', compact('posts'));
}

public function edit(Post $post)
{
    $this->authorize('update', $post);
    return view('posts.edit', compact('post'));
}

public function destroy(Post $post)
{
    $this->authorize('delete', $post);
    $post->delete();
    return redirect()->route('posts.index');
}
```

### Menggunakan Policy di Blade

```blade
@can('create', App\Models\Post::class)
    <a href="{{ route('posts.create') }}" class="btn btn-primary">
        + Buat Post
    </a>
@endcan

@can('update', $post)
    <a href="{{ route('posts.edit', $post) }}" class="btn btn-warning">
        Edit
    </a>
@endcan

@can('delete', $post)
    <form action="{{ route('posts.destroy', $post) }}" method="POST" style="display:inline;">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Hapus</button>
    </form>
@endcan
```

---

## User Management Studi Kasus

### UserPolicy

```php
// app/Policies/UserPolicy.php
public function viewAny(User $user): bool
{
    return $user->role === 'admin';
}

public function create(User $user): bool
{
    return $user->role === 'admin';
}

public function update(User $user, User $model): bool
{
    return $user->role === 'admin' || $user->id === $model->id;
}

public function delete(User $user, User $model): bool
{
    return $user->role === 'admin' && $user->id !== $model->id;
}
```

### UserManagementController

```php
public function index()
{
    $this->authorize('viewAny', User::class);
    $users = User::all();
    return view('user-management', compact('users'));
}

public function create()
{
    $this->authorize('create', User::class);
    return view('create-user');
}

public function destroy(User $user)
{
    $this->authorize('delete', $user);
    $user->delete();
    return redirect()->route('user-management.index');
}
```

### Blade Template

```blade
@can('create', App\Models\User::class)
    <a href="{{ route('user-management.create') }}" class="btn btn-primary">
        + Tambah User
    </a>
@endcan

@foreach($users as $user)
    <tr>
        <td>{{ $user->name }}</td>
        <td>{{ $user->email }}</td>
        <td>
            @can('update', $user)
                <a href="{{ route('user-management.edit', $user) }}" class="btn btn-sm btn-warning">
                    Edit
                </a>
            @endcan

            @can('delete', $user)
                <form action="{{ route('user-management.destroy', $user) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            @endcan
        </td>
    </tr>
@endforeach
```
