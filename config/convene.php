<?php

/*
 | Public contact details shown in the site footer.
 | Set CONVENE_CONTACT_EMAIL and CONVENE_CONTACT_PHONE in .env to show contact links.
 | CONVENE_CONTACT_ADDRESS controls the displayed location.
 */
return [
    'contact' => [
        'email' => env('CONVENE_CONTACT_EMAIL'),
        'phone' => env('CONVENE_CONTACT_PHONE'),
        'address' => env('CONVENE_CONTACT_ADDRESS', 'Amman, Jordan'),
    ],
];
