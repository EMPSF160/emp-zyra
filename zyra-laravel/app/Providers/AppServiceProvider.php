<?php

namespace App\Providers;

use App\Models\PortalUser;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            $user = null;
            if (request()->hasSession() && ($uid = request()->session()->get('portal_user_id'))) {
                $user = PortalUser::find($uid);
            }
            $view->with('portalUser', $user);
        });
    }
}
