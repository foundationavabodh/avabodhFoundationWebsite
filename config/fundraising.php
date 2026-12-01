<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Donation limits (paise)
    |--------------------------------------------------------------------------
    | 10000 paise = Rs 100. When a capped campaign has less than the minimum left,
    | the minimum drops to whatever remains so the last rupees can still be raised.
    */
    'min_donation_paise' => (int) env('FUNDRAISING_MIN_DONATION_PAISE', 10000),
    'max_donation_paise' => (int) env('FUNDRAISING_MAX_DONATION_PAISE', 100000000),

    /*
    | Preset amount buttons on the campaign page, in rupees.
    */
    'preset_amounts' => [500, 1000, 2500, 5000],

    'organisation_name' => env('FUNDRAISING_ORG_NAME', 'Avabodh Foundation'),

];
