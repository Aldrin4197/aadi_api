<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'seo' => \App\Support\PublicPageSeo::forRequest($request),
            'realtime' => $request->user()?->hasCompleteProfile() ? \App\Services\RealtimePublisher::clientConfig() : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'ticket' => fn () => $request->session()->get('ticket'),
                'verification' => fn () => in_array($request->session()->get('status'), ['verification-link-sent', 'delivery-failed'], true) ? $request->session()->get('status') : null,
                'emailVerified' => fn () => $request->session()->get('email_verified'),
            ],
            'notifications' => ['unread' => fn () => $request->user() ? $request->user()->unreadNotifications()->count() : 0],
            'navBadges' => fn () => $this->navBadges($request),
            'auth' => [
                'user' => $request->user() ? [...$request->user()->only(['id', 'name', 'email', 'is_admin', 'avatar_url']), 'emailVerified' => $request->user()->hasVerifiedEmail(), 'aadiPlus' => app(\App\Services\AadiPlusPerks::class)->memberVisible($request->user())] : null,
                'perks' => $request->user() ? app(\App\Services\AadiPlusPerks::class)->summary($request->user()) : null,
                'profileComplete' => $request->user()?->hasCompleteProfile() ?? false,
                'onboarding' => $request->user() ? ['status'=>$request->user()->onboarding_status, 'data'=>$request->user()->onboarding_data] : null,
                'isProvider' => $request->user()?->isApprovedProvider() ?? false,
                'providerRoles' => $request->user() ? [
                    'spaces' => $request->user()->landlord_status?->value ?? 'none',
                    'haul' => $request->user()->vehicle_owner_status?->value ?? 'none',
                    'raketeer' => $request->user()->service_provider_status?->value ?? 'none',
                ] : [],
            ],
        ];
    }

    /**
     * Counts of items waiting on the signed-in user, shown as badges beside sidebar links.
     *
     * @return array<string, int>
     */
    private function navBadges(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }

        $badges = ['inbox' => \App\Models\MarketplaceRequest::where('provider_id', $user->id)->where('status', 'pending')->count()];

        if ($user->is_admin) {
            $badges += [
                'approvals' => \App\Models\User::where(fn ($q) => $q->where('landlord_status', 'pending')->orWhere('vehicle_owner_status', 'pending')->orWhere('service_provider_status', 'pending'))->count(),
                'reports' => \App\Models\AccountReport::where('status', 'pending')->count(),
                'feedReports' => \App\Models\WantedPostReport::where('status', 'pending')->count(),
                'tickets' => \App\Models\SupportTicket::where('status', 'open')->count(),
            ];
        }

        return $badges;
    }
}
