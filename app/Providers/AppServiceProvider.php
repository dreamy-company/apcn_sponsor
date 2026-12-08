<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserRole;
use App\Models\Deal;
use App\Models\Sponsor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Stable aliases for polymorphic notes (not class names, which move).
        Relation::morphMap([
            'deal' => Deal::class,
            'sponsor' => Sponsor::class,
        ]);

        // Re-apply the route's role check on every Livewire update request
        // (/livewire/update), not only on the initial page load — so action
        // methods (save, delete, …) are guarded even without their own check.
        Livewire::addPersistentMiddleware([EnsureUserRole::class]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
