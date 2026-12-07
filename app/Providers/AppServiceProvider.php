<?php

namespace App\Providers;

use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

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
        Gate::define('manage-master-data', function (User $user): bool {
            return in_array($user->role?->name, ['owner', 'admin_cabang'], true);
        });

        view()->composer('layouts.laundry', function (View $view): void {
            $user = auth()->user();

            if ($user !== null) {
                $branchContext = app(BranchContext::class);
                $view->with([
                    'user' => $user,
                    'branches' => $branchContext->branches($user)->orderBy('name')->get(),
                    'activeBranch' => $branchContext->active(request()),
                ]);
            }
        });
    }
}
