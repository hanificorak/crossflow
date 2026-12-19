<?php

namespace App\Providers;

use App\Enums\Section;
use App\Support\Month;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // migrate:fresh, migrate:refresh, migrate:reset and db:wipe cannot run against a real database.
        DB::prohibitDestructiveCommands(! $this->app->runningUnitTests());

        Model::shouldBeStrict(! $this->app->isProduction());

        // Sections appear in URLs by slug (here, not in routes/web.php, so it also works with cached routes).
        Route::bind('section', fn (string $slug) => Section::fromSlug($slug) ?? abort(404));

        View::composer('components.layout', fn ($view) => $view->with('month', Month::fromRequest(request())));
    }
}
