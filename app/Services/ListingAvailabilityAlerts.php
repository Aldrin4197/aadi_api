<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\ListingAvailableEmail;
use Illuminate\Support\Facades\DB;

class ListingAvailabilityAlerts
{
    public function process(): int
    {
        $sent = 0;
        DB::table('listing_availability_alerts')->orderBy('id')->chunkById(100, function ($alerts) use (&$sent) {
            foreach ($alerts as $alert) {
                $sent += DB::transaction(function () use ($alert) {
                    $market = app(Marketplace::class);
                    $record = $market->model($alert->service)::whereKey($alert->listing_id)->lockForUpdate()->first();
                    $subscription = DB::table('listing_availability_alerts')->where('id', $alert->id)->lockForUpdate()->first();
                    if (!$subscription) return 0;
                    if (!$record) {
                        DB::table('listing_availability_alerts')->where('id', $alert->id)->delete();
                        return 0;
                    }
                    if ($record->is_sample || !app(ListingAvailability::class)->availableNow($record, $alert->service)) return 0;
                    $user = User::findOrFail($alert->user_id);
                    $path = "/offers/{$alert->service}/{$alert->listing_id}";
                    $user->notify(new AppNotification('availability', 'Listing available', $record->title.' is available now. Availability may change.', $path, 'good', false, $alert->service));
                    $user->notify(new ListingAvailableEmail($record->title, $path));
                    DB::table('listing_availability_alerts')->where('id', $alert->id)->delete();
                    return 1;
                });
            }
        });
        return $sent;
    }
}
