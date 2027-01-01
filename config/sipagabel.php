<?php

return [

    /*
    | Recorded with every submission so results can be traced to the code that produced them.
    */
    'build_id' => env('APP_BUILD', '2.0.0-dev'),

    /*
    | Dates are stored in UTC and shown in this timezone.
    */
    'timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Makassar'),

    /*
    | How long an unfinished submission can be resumed before it is deleted.
    */
    'draft_hours' => 24,

];
