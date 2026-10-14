<?php

namespace App\Providers;

use App\Auth\ActiveEloquentUserProvider;
use App\Http\Responses\FilamentLogoutResponse;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Policies\LessonPolicy;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponse::class, FilamentLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('active_eloquent', function ($app, array $config): ActiveEloquentUserProvider {
            return new ActiveEloquentUserProvider($app['hash'], $config['model']);
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $username = Str::transliterate(Str::lower($request->string('username')->toString()));

            return Limit::perMinute(5)->by($username.'|'.$request->ip());
        });

        Gate::policy(Lesson::class, LessonPolicy::class);

        Gate::define('viewAdmin', fn (User $user): bool => $user->is_active && $user->isAdmin());
        Gate::define('viewClassSubject', fn (User $user, SchoolClass $schoolClass, Subject $subject): bool => $user->canViewSubject($schoolClass, $subject));
        Gate::define('viewLesson', fn (User $user, Lesson $lesson): bool => $user->canViewLesson($lesson));
        Gate::define('downloadLesson', fn (User $user, Lesson $lesson): bool => $user->canDownloadLesson($lesson));
    }
}
