<?php

namespace App\Providers;

use App\Modules\Crew\Models\WorkerDocument;
use App\Modules\Finance\Models\ExpenseBill;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('download-document', function ($user, WorkerDocument $document): bool {
            $document->loadMissing('worker');

            return $user->isOwner() && $document->worker && $document->worker->owner_id === $user->owner_id;
        });

        Gate::define('download-expense-bill', function ($user, ExpenseBill $bill): bool {
            $bill->loadMissing('expense');

            return $user->isOwner() && $bill->expense && $bill->expense->owner_id === $user->owner_id;
        });
    }
}
