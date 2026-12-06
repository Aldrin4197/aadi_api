<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WantedPost;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WantedPostsSeeder extends Seeder
{
    public function run(): void
    {
        $created = DB::transaction(function (): int {
            $created = 0;
            foreach ($this->posts() as $index => [$account, $email, $service, $title, $details, $city, $budget, $days]) {
                $userId = str_pad('01JAD1ACC', 20, '0').str_pad((string) $account, 6, '0', STR_PAD_LEFT);
                $user = User::find($userId);
                if (! $user || $user->email !== $email || ! $user->hasVerifiedEmail() || $user->isRestricted()) {
                    throw new RuntimeException('The expected demo account is missing, unverified, or restricted. No Wanted posts were changed.');
                }

                $postId = str_pad('01JAD1WNT', 20, '0').str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT);
                $existing = WantedPost::find($postId);
                if ($existing) {
                    if ($existing->user_id !== $user->id) {
                        throw new RuntimeException('A reserved Wanted post ID belongs to another account. No Wanted posts were changed.');
                    }
                    continue;
                }

                if (WantedPost::where('user_id', $user->id)->where('status', 'open')->count() >= 10) {
                    throw new RuntimeException('A demo account has reached the open post limit. No Wanted posts were changed.');
                }

                (new WantedPost)->forceFill([
                    'id' => $postId,
                    'user_id' => $user->id,
                    'service' => $service,
                    'title' => '[Sample] '.$title,
                    'details' => 'Fictional demo request, not a real inquiry. '.$details,
                    'city' => $city,
                    'budget' => $budget,
                    'needed_on' => $days === null ? null : today()->addDays($days),
                    'status' => 'open',
                ])->save();
                $created++;
            }

            return $created;
        });

        $this->command?->info("Wanted samples ready: {$created} created. Existing posts were preserved.");
    }

    private function posts(): array
    {
        return [
            [1, 'maria@users.aadi.example', 'spaces', 'Looking for a small apartment', 'A quiet place with a kitchen, suitable for one person.', 'Catbalogan, Samar, Eastern Visayas', 7000, null],
            [2, 'pedro@users.aadi.example', 'spaces', 'Need a student bedspace near town', 'Looking for a furnished space with a study area.', 'Calbayog, Samar, Eastern Visayas', 3500, null],
            [3, 'carlo@users.aadi.example', 'spaces', 'Searching for a short-stay room', 'A room for a short work visit, with reliable water and internet.', 'Tacloban, Leyte, Eastern Visayas', 2500, 14],
            [4, 'ana@users.aadi.example', 'haul', 'Need a passenger van for a family trip', 'Looking for a van with a driver for a day trip.', 'Calbayog, Samar, Eastern Visayas', 4500, 21],
            [5, 'luis@users.aadi.example', 'haul', 'Looking for a small moving truck', 'Need help transporting a few household items within the city.', 'Catbalogan, Samar, Eastern Visayas', 3000, 10],
            [6, 'leah@users.aadi.example', 'haul', 'Seeking a scooter for a weekend', 'Looking for a reliable scooter for local errands.', 'Tacloban, Leyte, Eastern Visayas', 1200, 28],
            [7, 'alex@users.aadi.example', 'raketeer', 'Anyone available to repair a chair?', 'One wooden dining chair needs its loose joints repaired.', 'Cebu City, Cebu, Central Visayas', 1000, null],
            [1, 'maria@users.aadi.example', 'raketeer', 'Looking for a home cleaning service', 'A one-time cleaning for a small apartment.', 'Catbalogan, Samar, Eastern Visayas', 1500, 7],
            [2, 'pedro@users.aadi.example', 'raketeer', 'Need help setting up a laptop', 'Looking for help with software setup and transferring files.', 'Calbayog, Samar, Eastern Visayas', 800, null],
        ];
    }
}
