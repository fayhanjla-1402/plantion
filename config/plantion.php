<?php

return [
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    'session_timeout' => env('PLANTION_SESSION_TIMEOUT', 30),
    'remember_days' => env('PLANTION_REMEMBER_DAYS', 30),

    // true: pengunjung yang belum masuk boleh mencoba menggambar lahan dan melihat hasil (tidak disimpan).
    // false: analisis hanya untuk pengguna yang sudah masuk.
    'tamu_boleh_analisis' => env('PLANTION_TAMU_BOLEH_ANALISIS', true),
];
