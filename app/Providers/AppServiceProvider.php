<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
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
        // يسري الإلزام أيضًا على صفحات مفتوحة قبل إعادة التعيين
        Livewire::addPersistentMiddleware(EnsurePasswordChanged::class);

        // الصلاحيات الإدارية (لا تمنح الاطلاع على محتوى المراسلات)
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }
        Gate::define('admin.any', fn (User $user) => $user->hasAnyAdminPermission());
    }
}
