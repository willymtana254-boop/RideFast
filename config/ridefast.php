<?php

return [
    // "Available" riders not seen for this many hours are shown as offline
    'stale_hours' => 8,

    // A rider's shared location counts for "nearest" searches this many hours
    'location_stale_hours' => 12,

    // Demo riders are scattered around this point (set DEMO_LAT / DEMO_LNG in .env)
    'demo_center' => [
        'lat' => (float) env('DEMO_LAT', -1.286),   // Nairobi CBD
        'lng' => (float) env('DEMO_LNG', 36.817),
    ],

    // Rating links expire after this many days
    'rating_link_days' => 7,

    // A trip can only be marked done this many minutes after it was accepted (stops instant fake trips).
    // Set MIN_TRIP_MINUTES=0 in .env while testing.
    'min_trip_minutes' => (int) env('MIN_TRIP_MINUTES', 3),

    // Riders must verify their phone (SMS code) to appear in the public list
    'require_phone_verification' => env('REQUIRE_PHONE_VERIFICATION', true),

    'sms' => [
        'driver'    => env('SMS_DRIVER', 'log'),          // log | africastalking
        'username'  => env('AT_USERNAME', 'sandbox'),
        'api_key'   => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),               // optional, must be approved by Africa's Talking
        'sandbox'   => env('AT_SANDBOX', true),
        'passenger_updates' => true,                      // text the passenger when a rider accepts
        'rating_link'       => true,                      // text the rating link when a trip is done
    ],

    'admin_phone' => env('ADMIN_PHONE', '0700000000'),
    'admin_password' => env('ADMIN_PASSWORD', 'change-me-now'),

    'services' => [
        'passenger' => 'Passengers',
        'parcel'    => 'Parcel delivery',
        'errands'   => 'Errands / shopping',
        'school'    => 'School runs',
        'night'     => 'Night rides',
        'airport'   => 'Airport / SGR / bus park',
        'upcountry' => 'Out-of-town trips',
    ],

    'counties' => [
        'Baringo','Bomet','Bungoma','Busia','Elgeyo-Marakwet','Embu','Garissa','Homa Bay',
        'Isiolo','Kajiado','Kakamega','Kericho','Kiambu','Kilifi','Kirinyaga','Kisii','Kisumu',
        'Kitui','Kwale','Laikipia','Lamu','Machakos','Makueni','Mandera','Marsabit','Meru',
        'Migori','Mombasa',"Murang'a",'Nairobi','Nakuru','Nandi','Narok','Nyamira','Nyandarua',
        'Nyeri','Samburu','Siaya','Taita-Taveta','Tana River','Tharaka-Nithi','Trans Nzoia',
        'Turkana','Uasin Gishu','Vihiga','Wajir','West Pokot',
    ],
];
