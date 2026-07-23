<?php

namespace Melbedran\RolePermession\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'melbedran-role-permession:install
                            {--migrate : Run migrations after publishing}
                            {--force : Overwrite existing published files}';

    protected $description = 'Install Melbedran-Role-permession (config, migrations, routes, controllers, views, JS)';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->components->info('Installing Melbedran-Role-permession...');

        $tags = [
            'role-permession-config',
            'role-permession-migrations',
            'role-permession-routes',
            'role-permession-controllers',
            'role-permession-views',
            'role-permession-js',
        ];

        foreach ($tags as $tag) {
            $this->call('vendor:publish', [
                '--provider' => 'Melbedran\\RolePermession\\RolePermessionServiceProvider',
                '--tag' => $tag,
                '--force' => $force,
            ]);
        }

        $this->publishMarker();

        if ($this->option('migrate')) {
            $this->call('migrate', ['--force' => true]);
        }

        $prefix = trim((string) config('role-permession.ui.prefix', 'admin/roles'), '/');

        $this->newLine();
        $this->components->info('Melbedran-Role-permession installed.');
        $this->line('  Published into your app:');
        $this->line('    - config/role-permession.php');
        $this->line('    - routes/role-permession.php');
        $this->line('    - app/Http/Controllers/RolePermession/*');
        $this->line('    - resources/views/vendor/role-permession/*');
        $this->line('    - resources/js/vendor/melbedran-role-permession/*');
        $this->line('    - database/migrations/*mrp_*');
        $this->line('  1. Add HasRoles to your User model.');
        $this->line('  2. Ensure users.super_admin column exists (or change config).');
        $this->line('  3. Edit config/role-permession.php abilities catalog.');
        $this->line("  4. Open UI: /{$prefix}");
        if (! $this->option('migrate')) {
            $this->line('  5. Run: php artisan migrate');
        }
        $this->line('  Remove later with: php artisan melbedran-role-permession:uninstall');

        return self::SUCCESS;
    }

    protected function publishMarker(): void
    {
        $path = storage_path('melbedran-role-permession');
        File::ensureDirectoryExists($path);

        File::put($path.'/installed.json', json_encode([
            'package' => 'melbedran/role-permession',
            'name' => 'Melbedran-Role-permession',
            'installed_at' => now()->toIso8601String(),
            'published' => [
                'config' => config_path('role-permession.php'),
                'routes' => base_path('routes/role-permession.php'),
                'controllers' => app_path('Http/Controllers/RolePermession'),
                'js' => resource_path('js/vendor/melbedran-role-permession'),
                'views' => resource_path('views/vendor/role-permession'),
                'migrations_tag' => 'role-permession-migrations',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
