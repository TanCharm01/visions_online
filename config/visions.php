<?php

/*
|--------------------------------------------------------------------------
| Visions Braid Bar: marketplace business rules
|--------------------------------------------------------------------------
|
| Everything the client may want to change lives here. Values marked
| "illustrative" come from the prototype and still need sign-off from
| the platform owner. Money is in pesewas (1 GHS = 100 pesewas).
|
*/

return [

    'brand' => [
        'name' => 'Visions Braid Bar',
        'tagline' => 'A marketplace connecting hair stylists with clients, at the studio or at your door.',
        'instagram' => 'https://www.instagram.com/visionsbraidbar/',
        'facebook' => 'https://www.facebook.com/myvisionsbraidbar/',
        // Client decision: replace with the real platform contact details.
        'contact_email' => env('VISIONS_CONTACT_EMAIL', 'hello@visionsbraidbar.example'),
        'contact_phone' => env('VISIONS_CONTACT_PHONE', '+233 00 000 0000'),
    ],

    'currency' => [
        'code' => 'GHS',
        'minor_units' => 100, // pesewas per cedi
    ],

    'pricing' => [
        // Illustrative: % of the total charged up front when the customer picks "Pay booking deposit".
        'deposit_percent' => (int) env('VISIONS_DEPOSIT_PERCENT', 30),
        // Illustrative: % of the service subtotal (service + length + add-ons), added to the total.
        'booking_fee_percent' => (int) env('VISIONS_BOOKING_FEE_PERCENT', 5),
        // Customers may choose deposit or pay in full (as in the prototype).
        'allow_pay_in_full' => true,
    ],

    'commission' => [
        // Client decision: platform commission for new providers. Admin can change it per provider.
        'default_percent' => (int) env('VISIONS_DEFAULT_COMMISSION', 15),
        'max_percent' => 50,
    ],

    'booking' => [
        // A start time is offered every N minutes, if the whole appointment fits before "last finish".
        // Set to 'duration' to step by the appointment length instead (back-to-back starts only).
        'slot_interval_minutes' => env('VISIONS_SLOT_INTERVAL', 60),
        // Granularity of the database double-booking lock (booking_slots rows).
        'slot_block_minutes' => 30,
        // How far ahead customers can book.
        'horizon_days' => 90,
        // Earliest bookable day, counted from today (1 = from tomorrow, as in the prototype).
        'min_days_ahead' => 1,
        // An unpaid booking releases its time after this many minutes.
        'payment_hold_minutes' => 15,
        'reference_prefix' => 'VBB-',
    ],

    'payments' => [
        // 'simulated' for demos; 'paystack' once the client has a Paystack account.
        'gateway' => env('PAYMENT_GATEWAY', 'simulated'),
        'momo_networks' => [
            'mtn' => ['name' => 'MTN MoMo', 'hex' => '#FFCC00', 'paystack' => 'mtn'],
            'telecel' => ['name' => 'Telecel Cash', 'hex' => '#E60000', 'paystack' => 'vod'],
            'airteltigo' => ['name' => 'AirtelTigo', 'hex' => '#1B4F9C', 'paystack' => 'atl'],
        ],
    ],

    'catalogue' => [
        'categories' => ['Braids', 'Cornrows', 'Twists & Locs', 'Natural Hair', 'Updos & Styled'],
        'areas' => ['Osu', 'East Legon', 'Madina', 'Cantonments', 'Tema', 'Adum, Kumasi'],
        // Hair length options shown on every booking card (price in pesewas, extra time in minutes).
        'lengths' => [
            'shoulder' => ['label' => 'Shoulder', 'price' => 0, 'minutes' => 0],
            'mid-back' => ['label' => 'Mid-back', 'price' => 10000, 'minutes' => 30],
            'waist' => ['label' => 'Waist', 'price' => 20000, 'minutes' => 60],
            'knee' => ['label' => 'Knee', 'price' => 35000, 'minutes' => 90],
        ],
        'default_length' => 'mid-back',
    ],

    'uploads' => [
        // Swap to 's3' (and fill AWS_* in .env) to move portfolio photos to S3.
        'disk' => env('VISIONS_UPLOAD_DISK', 'public'),
        'max_kb' => 5120,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

];
