<?php

namespace App\Modules\Dashboard\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\OwnerDashboardService;
use Illuminate\Http\Request;

class OwnerDashboardController extends Controller
{
    public function __invoke(Request $request, OwnerDashboardService $dashboardService)
    {
        $user = $request->user();
        $owner = $user?->owner;

        if (! $owner) {
            abort(404);
        }

        $locale = in_array($user->locale, ['si', 'en'], true)
            ? $user->locale
            : ($owner->default_locale === 'en' ? 'en' : 'si');

        app()->setLocale($locale);

        $data = $dashboardService->getDashboardData($owner);

        return view('dashboard.owner', array_merge($data, [
            'owner' => $owner,
            'user' => $user,
            'today' => now()->locale($locale),
        ]));
    }
}
