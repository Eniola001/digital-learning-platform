<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Widgets\ActiveSubUsers;
use App\Filament\Widgets\AdminLessonsOverview;
use App\Filament\Widgets\LmsOverviewWidget;
use App\Http\Middleware\AuthenticateFilamentAdmin;
use App\Http\Middleware\EnsureAccountIsActive;
use Filament\Actions\Action;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandLogo(new HtmlString(
                '<div class="flex items-center gap-3" style="display: flex; height: inherit; align-items: center; gap: 0.75rem; width: max-content; max-width: none; white-space: nowrap;">'.
                '<img src="'.e(asset('images/excellent-schools-round-logo.png')).'" alt="Excellent Schools logo" class="shrink-0 object-contain" style="height: inherit; max-height: inherit; width: auto;" />'.
                '<span class="text-lg font-bold leading-tight tracking-tight text-gray-950 dark:text-white" style="white-space: nowrap;">Excellent Schools E-learning Platform</span>'.
                '</div>'
            ))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/excellent-schools-round-logo.png'))
            ->brandName(config('app.name', 'Digital Learning Platform'))
            ->userMenuItems([
                Action::make('lmsView')
                    ->label('LMS View')
                    ->url(fn (): string => route('admin.lms')),
            ])
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->navigationGroups([
                'Learning Content',
                'Dashboard',
                'Academic Management',
                'User Management',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                // AccountWidget::class,
                LmsOverviewWidget::class,
                AdminLessonsOverview::class,
                ActiveSubUsers::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                EnsureAccountIsActive::class,
            ])
            ->authMiddleware([
                AuthenticateFilamentAdmin::class,
            ]);
    }
}
