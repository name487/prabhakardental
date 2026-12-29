<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Gate::before(fn (User $user, string $ability) => $user->hasAbility($ability) ?: null);
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
        Blade::directive('money', fn (string $expression) => '<?php echo e('.Money::class."::format({$expression})); ?>");

        if (config('clinic.trusted_proxies')) {
            TrustProxies::at(config('clinic.trusted_proxies'));
        }
        if (config('clinic.force_https')) {
            URL::forceScheme('https');
        }
    }
}
