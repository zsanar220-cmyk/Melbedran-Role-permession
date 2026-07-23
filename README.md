# Melbedran-Role-permession

Composer: **`melbedran/role-permession`**

Reusable Laravel **roles & abilities** package (Gates + Blade + Vue/Inertia), with:

- `php artisan melbedran-role-permession:install`
- `php artisan melbedran-role-permession:uninstall`

---

## Install in any Laravel project

### Option A — from GitHub (recommended)

In the target project's root:

```bash
composer config repositories.melbedran-role-permession vcs https://github.com/muhammed-bedran/Melbedran-Role-permession.git
composer require melbedran/role-permession:^1.0
```

Or add to `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/muhammed-bedran/Melbedran-Role-permession.git"
    }
  ],
  "require": {
    "melbedran/role-permession": "^1.0"
  }
}
```

Then run `composer update melbedran/role-permession`.

### Option B — Packagist (after submitting the package)

```bash
composer require melbedran/role-permession
```

### Option C — local path (dev only)

```json
"repositories": [
  {
    "type": "path",
    "url": "../Melbedran-Role-permession",
    "options": { "symlink": true }
  }
],
"require": {
  "melbedran/role-permession": "^1.0"
}
```

---

## Install command (merge into the project)

```bash
php artisan melbedran-role-permession:install
php artisan melbedran-role-permession:install --migrate
php artisan melbedran-role-permession:install --force
```

| Tag | Destination |
|-----|-------------|
| config | `config/role-permession.php` |
| routes | `routes/role-permession.php` |
| controllers | `app/Http/Controllers/RolePermession/*` |
| migrations | `database/migrations/*mrp_*` |
| views | `resources/views/vendor/role-permession` |
| JS | `resources/js/vendor/melbedran-role-permession` |

After install, routes & controllers live **inside your app** so you can edit them. The package still loads `routes/role-permession.php` automatically when it exists.

---

## Uninstall

```bash
php artisan melbedran-role-permession:uninstall
php artisan melbedran-role-permession:uninstall --force
php artisan melbedran-role-permession:uninstall --drop-tables --force
composer remove melbedran/role-permession
```

---

## After install — wire User model

```php
use Melbedran\RolePermession\Concerns\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
}
```

Add a `super_admin` boolean on users (or change `super_admin_column` in config).

Edit abilities in `config/role-permession.php`.

---

## Admin UI (roles & abilities)

After install, open:

```
/admin/roles
```

- List / create / edit / delete roles
- Pick **Allow / Deny / Inherit** per ability
- Assign roles to users at `/admin/roles/users`

Access requires `auth` + `super_admin` **or** abilities like `roles.view`, `roles.create`, `roles.update`, `roles.delete`.

Config (`config/role-permession.php`):

```php
'ui' => [
    'enabled' => true,
    'prefix' => 'admin/roles',
    'middleware' => ['web', 'auth'],
],
```

Set `'enabled' => false` to disable the UI routes.

---

## Backend usage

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

---

## Blade

```blade
@canAbility('users.view') ... @endcanAbility

<x-role-permession::can ability="users.delete">
    <button>Delete</button>
</x-role-permession::can>
```

---

## Vue / Inertia

```js
import { createRolePermessionPlugin } from '@/vendor/melbedran-role-permession/plugin.js'
import { usePermissions } from '@/vendor/melbedran-role-permession/usePermissions.js'

app.use(createRolePermessionPlugin({
  pageProps: () => props.initialPage.props,
}))
```

```vue
<button v-if="$can('users.create')">Add</button>
```

---

## Requirements

- PHP `^8.2`
- Laravel `11` or `12`
