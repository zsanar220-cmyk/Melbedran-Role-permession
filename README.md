# Melbedran-Role-permession

Composer: **`melbedran/role-permession`**

Laravel package for **roles & abilities** (Gates + Blade + Vue/Inertia) with a built-in admin UI.

**Requirements:** PHP `^8.2` · Laravel `11` or `12`

---

## Installation

Run these commands in your Laravel project root:

```bash
composer config repositories.melbedran-role-permession vcs https://github.com/muhammed-bedran/Melbedran-Role-permession.git
composer require melbedran/role-permession:^1.2
php artisan melbedran-role-permession:install --migrate
```

### What gets published

| Path |
|------|
| `config/role-permession.php` |
| `routes/role-permession.php` |
| `app/Http/Controllers/RolePermession/*` |
| `database/migrations/*mrp_*` |
| `resources/views/vendor/role-permession/*` |
| `resources/js/vendor/melbedran-role-permession/*` |

### After install

1. Add `HasRoles` to your User model:

```php
use Melbedran\RolePermession\Concerns\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
}
```

2. Add a `super_admin` boolean column on `users` (or change `super_admin_column` in config).
3. Edit abilities in `config/role-permession.php`.
4. Open the UI: **`/admin/roles`**

### Update

```bash
composer update melbedran/role-permession
php artisan melbedran-role-permession:install --force
```

### Uninstall

```bash
php artisan melbedran-role-permession:uninstall --force
composer remove melbedran/role-permession
```

---

## Admin UI

- **Roles:** `/admin/roles`
- **Assign users:** `/admin/roles/users`

Requires `auth` + `super_admin`, or abilities: `roles.view`, `roles.create`, `roles.update`, `roles.delete`.

```php
'ui' => [
    'enabled' => true,
    'prefix' => 'admin/roles',
    'middleware' => ['web', 'auth'],
],
```

---

## Usage

### Backend

```php
$user->hasAbility('users.view');
Gate::authorize('users.view');

use Melbedran\RolePermession\Models\Role;
Role::createWithAbilities($request);

use Melbedran\RolePermession\Facades\RolePermession;
RolePermession::resolveForUser($request->user());
RolePermession::inertiaAuth($request, fn ($u) => [
    'id' => $u->id,
    'name' => $u->name,
    'super_admin' => $u->super_admin,
]);
```

### Blade

```blade
@canAbility('users.view') ... @endcanAbility

<x-role-permession::can ability="users.delete">
    <button>Delete</button>
</x-role-permession::can>
```

### Vue / Inertia

```js
import { createRolePermessionPlugin } from '@/vendor/melbedran-role-permession/plugin.js'

app.use(createRolePermessionPlugin({
  pageProps: () => props.initialPage.props,
}))
```

```vue
<button v-if="$can('users.create')">Add</button>
```
