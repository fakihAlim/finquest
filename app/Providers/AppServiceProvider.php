<?php

namespace App\Providers;

use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Family\Models\Family;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Gamification\Listeners\GamificationEventSubscriber;
use App\Domain\Learning\Models\QuizAttempt;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Policies\AllowanceSchedulePolicy;
use App\Policies\FamilyPolicy;
use App\Policies\FinancialTransactionPolicy;
use App\Policies\PlayerProfilePolicy;
use App\Policies\PlayerQuestPolicy;
use App\Policies\QuizAttemptPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            $appUrl = rtrim((string) config('app.url'), '/');
            if ($appUrl !== '') {
                URL::forceRootUrl($appUrl);
            }
        }

        Gate::policy(Family::class, FamilyPolicy::class);
        Gate::policy(PlayerProfile::class, PlayerProfilePolicy::class);
        Gate::policy(AllowanceSchedule::class, AllowanceSchedulePolicy::class);
        Gate::policy(FinancialTransaction::class, FinancialTransactionPolicy::class);
        Gate::policy(QuizAttempt::class, QuizAttemptPolicy::class);
        Gate::policy(PlayerQuest::class, PlayerQuestPolicy::class);

        Event::subscribe(GamificationEventSubscriber::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = strtolower((string) ($request->input('email') ?: $request->input('family_code').':'.$request->input('username')));

            return Limit::perMinute(6)->by($identifier.'|'.$request->ip());
        });
    }
}
