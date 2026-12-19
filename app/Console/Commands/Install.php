<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Console\Command;

/** First-run data. Runs on every start and leaves tables that already have rows alone. */
class Install extends Command
{
    protected $signature = 'crossflow:install';

    protected $description = 'Adds the default categories and the first administrator to an empty database';

    public function handle(): int
    {
        if (! Category::exists()) {
            foreach (trans('defaults.categories') as $section => $names) {
                foreach ($names as $name) {
                    Category::createQuietly(compact('section', 'name'));
                }
            }
            ActivityLog::record('created', __('Setup: default categories added'));
            $this->info('Default categories added.');
        }

        if (! User::exists()) {
            $admin = config('crossflow.admin');

            if (blank($admin['email']) || blank($admin['password'])) {
                $this->error('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env.');

                return self::FAILURE;
            }

            User::create([
                'name' => $admin['name'] ?: __('Administrator'),
                'email' => $admin['email'],
                'password' => $admin['password'],
                'role' => Role::Admin,
            ]);
            $this->info("Administrator created: {$admin['email']}");
        }

        return self::SUCCESS;
    }
}
