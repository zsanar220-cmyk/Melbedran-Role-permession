<?php

namespace Melbedran\RolePermession\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class UninstallCommand extends Command
{
    protected $signature = 'melbedran-role-permession:uninstall
                            {--drop-tables : Drop roles / role_abilities / role_user tables}
                            {--force : Do not ask for confirmation}';

    protected $description = 'Remove Melbedran-Role-permession published files (and optionally tables) from the project';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Remove Melbedran-Role-permession published assets from this project?', false)) {
            $this->components->warn('Uninstall cancelled.');

            return self::FAILURE;
        }

        $this->components->info('Uninstalling Melbedran-Role-permession...');

        $this->deleteIfExists(config_path('role-permession.php'), 'config');
        $this->deleteIfExists(base_path('routes/role-permession.php'), 'routes');
        $this->deleteDirectoryIfExists(app_path('Http/Controllers/RolePermession'), 'controllers');
        $this->deleteDirectoryIfExists(resource_path('js/vendor/melbedran-role-permession'), 'JS assets');
        $this->deleteDirectoryIfExists(resource_path('views/vendor/role-permession'), 'views');
        $this->deletePublishedMigrations();

        if ($this->option('drop-tables')) {
            $this->dropPackageTables();
        }

        $this->deleteDirectoryIfExists(storage_path('melbedran-role-permession'), 'install marker');

        $this->newLine();
        $this->components->info('Published Melbedran-Role-permession files removed.');
        $this->line('  To fully remove the Composer package from the project, run:');
        $this->line('    composer remove melbedran/role-permession');
        $this->line('  Also remove HasRoles usage from your User model if you added it.');

        return self::SUCCESS;
    }

    protected function deleteIfExists(string $path, string $label): void
    {
        if (File::exists($path)) {
            File::delete($path);
            $this->components->twoColumnDetail($label, '<fg=red;options=bold>REMOVED</>');
            $this->line("  {$path}");

            return;
        }

        $this->components->twoColumnDetail($label, '<fg=gray>missing</>');
    }

    protected function deleteDirectoryIfExists(string $path, string $label): void
    {
        if (File::isDirectory($path)) {
            File::deleteDirectory($path);
            $this->components->twoColumnDetail($label, '<fg=red;options=bold>REMOVED</>');
            $this->line("  {$path}");

            return;
        }

        $this->components->twoColumnDetail($label, '<fg=gray>missing</>');
    }

    protected function deletePublishedMigrations(): void
    {
        $migrationsPath = database_path('migrations');
        if (! File::isDirectory($migrationsPath)) {
            return;
        }

        $patterns = [
            '*create_mrp_roles_table.php',
            '*create_mrp_role_abilities_table.php',
            '*create_mrp_role_user_table.php',
            '*_create_roles_table.php',
            '*_create_role_abilities_table.php',
            '*_create_role_user_table.php',
        ];

        $removed = 0;
        foreach ($patterns as $pattern) {
            foreach (File::glob($migrationsPath.DIRECTORY_SEPARATOR.$pattern) ?: [] as $file) {
                // Only remove package-tagged copies that mention Melbedran / mrp / role-permession
                $contents = File::get($file);
                if (
                    str_contains($contents, 'role-permession')
                    || str_contains($file, 'mrp_')
                    || str_contains($contents, 'Melbedran')
                ) {
                    File::delete($file);
                    $removed++;
                    $this->line('  removed migration: '.basename($file));
                }
            }
        }

        $this->components->twoColumnDetail(
            'published migrations',
            $removed > 0 ? "<fg=red;options=bold>REMOVED ({$removed})</>" : '<fg=gray>none</>'
        );
    }

    protected function dropPackageTables(): void
    {
        if (! $this->option('force') && ! $this->confirm('This will DROP role tables. Continue?', false)) {
            $this->components->warn('Skipped dropping tables.');

            return;
        }

        $tables = [
            config('role-permession.tables.role_user', 'role_user'),
            config('role-permession.tables.role_abilities', 'role_abilities'),
            config('role-permession.tables.roles', 'roles'),
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->components->twoColumnDetail("table {$table}", '<fg=red;options=bold>DROPPED</>');
            } else {
                $this->components->twoColumnDetail("table {$table}", '<fg=gray>missing</>');
            }
        }
    }
}
