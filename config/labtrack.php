<?php

return [
    'school_name' => 'Doña Carmen Denia National High School',
    'lab_name' => 'SHS Computer Laboratory',
    'system_name' => 'Equipment Inventory, Maintenance & Lab Booking System',

    // School seal (transparent PNG) used as the application logo; the JPG is for PDFs.
    'logo' => 'images/school-logo-256.png',
    'logo_large' => 'images/school-logo.png',
    'logo_print' => 'images/school-logo-print.jpg',

    // Maximum photo size for issue reports, in kilobytes.
    'photo_max_kb' => 5120,

    // Address that phones use to open equipment pages from a QR label, e.g. http://192.168.1.10:8000
    // Leave empty to use the address the labels page was opened with.
    'public_url' => env('LABTRACK_PUBLIC_URL', ''),

    // Longest weekly series that can be created at once.
    'max_series_weeks' => 20,
];
