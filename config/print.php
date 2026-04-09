<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Print Agent URL
    |--------------------------------------------------------------------------
    | URL dimana Print Agent berjalan di komputer kasir.
    | Karena agent berjalan di komputer kasir (bukan server),
    | URL ini bisa berbeda per kasir jika multi-kasir.
    |
    | Untuk single kasir: gunakan nilai default ini.
    | Untuk multi-kasir: override via session atau database setting.
    */
    'agent_url' => env('PRINT_AGENT_URL', 'http://localhost:6789'),
    
    'agent_browser_url' => env('PRINT_AGENT_BROWSER_URL', 'http://localhost:6789'),

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    | Harus sama persis dengan PRINT_AGENT_KEY di file .env Print Agent.
    */
    'agent_key' => env('PRINT_AGENT_KEY', 'changeme-secret-key'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout (detik)
    |--------------------------------------------------------------------------
    */
    'timeout' => env('PRINT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Paper Width
    |--------------------------------------------------------------------------
    | 48 karakter = kertas 80mm
    | 32 karakter = kertas 58mm
    */
    'paper_width' => env('PRINT_PAPER_WIDTH', 48),
];
