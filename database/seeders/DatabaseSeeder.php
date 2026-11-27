<?php

namespace Database\Seeders;

use App\Models\Rider;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['phone' => Phone::normalize(config('ridefast.admin_phone'))],
            ['name' => 'RideFast Admin', 'password' => config('ridefast.admin_password'), 'role' => 'admin', 'phone_verified_at' => now()]
        );

        if (app()->isProduction()) return;

        $demo = [
            ['Brian Otieno', '0712111222', '1234567' . '1', 'KMFB 123A', 'Boxer 150', 'Nairobi', 'Westlands', 'Sarit Centre stage', 5, 30, ['passenger','parcel','night']],
            ['James Kamau', '0723333444', '2345678' . '2', 'KMDC 456C', 'TVS HLX 150', 'Nakuru', 'Milimani', 'Hospital stage', 7, 35, ['passenger','school','airport']],
            ['Peter Mwangi', '0733555666', '3456789' . '3', 'KMEA 789A', 'Yamaha YBR 125', 'Kilifi', 'Kilifi Town', 'Bus Park stage', 2, 25, ['passenger','errands']],
            ['Samuel Kiptoo', '0745777888', '4567890' . '4', 'KMGD 321D', 'Hero Passion', 'Mombasa', 'Nyali', 'City Mall stage', 9, 40, ['passenger','parcel','upcountry']],
        ];

        $c = config('ridefast.demo_center');
        $offsets = [[0.004, 0.003], [-0.010, 0.008], [0.020, -0.015], [-0.030, 0.025]];

        foreach ($demo as $i => [$name, $phone, $nid, $plate, $model, $county, $town, $stage, $exp, $rate, $services]) {
            $user = User::updateOrCreate(
                ['phone' => Phone::normalize($phone)],
                ['name' => $name, 'password' => 'password', 'role' => 'rider', 'phone_verified_at' => now()]
            );
            Rider::updateOrCreate(['user_id' => $user->id], [
                'national_id' => $nid,
                'national_id_hash' => hash_hmac('sha256', $nid, config('app.key')),
                'plate' => $plate, 'model' => $model, 'county' => $county, 'town' => $town,
                'stage' => $stage, 'experience_years' => $exp, 'rate_per_km' => $rate,
                'services' => $services, 'status' => $i === 1 ? 'on_trip' : 'available',
                'accepts_mpesa' => true, 'spare_helmet' => $i % 2 === 0,
                'last_active_at' => now(),
                'lat' => round($c['lat'] + $offsets[$i][0], 3),
                'lng' => round($c['lng'] + $offsets[$i][1], 3),
                'location_updated_at' => now(),
            ]);
        }
        Rider::whereIn('plate', ['KMFB 123A', 'KMDC 456C'])->update(['verified_at' => now()]);

        // Demo trips with reviews so ratings are visible straight away
        if (\App\Models\Review::count() === 0) {
            $samples = [[5, 'Safe and on time, knows the town well.'], [4, 'Good rider, fair price.'], [5, null]];
            foreach (Rider::all() as $ri => $rider) {
                foreach ($samples as $si => [$stars, $comment]) {
                    if (($ri + $si) % 4 === 3) continue;
                    $b = \App\Models\Booking::create([
                        'rider_id' => $rider->id, 'passenger_name' => ['Amina', 'Otieno', 'Wanjiru'][$si].' K',
                        'passenger_phone' => '25470000'.sprintf('%04d', $ri * 10 + $si),
                        'pickup' => 'Town centre', 'status' => 'completed',
                        'accepted_at' => now()->subDays($si + 1), 'completed_at' => now()->subDays($si + 1)->addMinutes(15),
                    ]);
                    \App\Models\Review::create([
                        'booking_id' => $b->id, 'rider_id' => $rider->id, 'rating' => $stars,
                        'comment' => $comment, 'reviewer' => explode(' ', $b->passenger_name)[0],
                    ]);
                }
                $rider->refreshRating();
            }
        }
    }
}
