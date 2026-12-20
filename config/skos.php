<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Komisi transaksi S'Kos
    |--------------------------------------------------------------------------
    | Persentase (0-1) dari nilai booking yang menjadi pendapatan platform
    | (Revenue Stream "Komisi Transaksi" pada Business Model Canvas).
    | Contoh: 0.05 = 5%. Atur lewat SKOS_COMMISSION_RATE di .env.
    */
    'commission_rate' => (float) env('SKOS_COMMISSION_RATE', 0.05),
];
