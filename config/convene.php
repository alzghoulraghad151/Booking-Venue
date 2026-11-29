<?php

/*
 | Public contact details shown in the site footer.
 | The defaults are placeholders: set CONVENE_CONTACT_EMAIL, CONVENE_CONTACT_PHONE and
 | CONVENE_CONTACT_ADDRESS in .env to show the real ones.
 */
return [
    'contact' => [
        'email' => env('CONVENE_CONTACT_EMAIL', 'hello@convene.example'),
        'phone' => env('CONVENE_CONTACT_PHONE', '+962 6 000 0000'),
        'address' => env('CONVENE_CONTACT_ADDRESS', 'Amman, Jordan'),
    ],
];
