<?php

return [
    // Item recycle bin yang lebih tua dari ini dihapus permanen otomatis
    'trash_days' => (int) env('TRASH_RETENTION_DAYS', 30),
    // true = satu kode pelanggan hanya boleh menempati satu port
    'unique_customer' => (bool) env('UNIQUE_CUSTOMER', true),
    // Pilihan Area pada ODP
    'areas' => ['Grage Mall', 'Grage City Hub'],
];