<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ambang peringatan
    |--------------------------------------------------------------------------
    | Peringatan beban naik muncul bila beban rolling 7 hari terakhir melebihi
    | rata-rata mingguan 28 hari sebelumnya lebih dari persentase ini
    | (0.30 = 30%). Nilai ini dapat di-override per atlet.
    */
    'alert_load_spike_threshold' => (float) env('KARATE_ALERT_LOAD_SPIKE_THRESHOLD', 0.30),

    /*
    |--------------------------------------------------------------------------
    | Ambang beban baru tanpa baseline
    |--------------------------------------------------------------------------
    | Bila rata-rata 28 hari sebelumnya masih nol, lonjakan beban tidak bisa
    | dihitung dalam persentase. Peringatan beban baru muncul saat beban
    | rolling 7 hari mencapai ambang absolut ini (satuan AU / sRPE).
    | Nilai ini juga dapat di-override per atlet.
    */
    'alert_load_spike_min_load' => (float) env('KARATE_ALERT_LOAD_SPIKE_MIN_LOAD', 1800),

    /*
    |--------------------------------------------------------------------------
    | Batas tanggal pengisian penilaian bulanan
    |--------------------------------------------------------------------------
    | Setelah tanggal ini, atlet aktif yang belum memiliki penilaian final
    | pada bulan berjalan akan memicu peringatan missing_assessment.
    */
    'assessment_deadline_day' => (int) env('KARATE_ASSESSMENT_DEADLINE_DAY', 25),

    'session_types' => [
        'kihon' => 'Kihon',
        'kata' => 'Kata',
        'kumite' => 'Kumite',
        'conditioning' => 'Conditioning',
        'physical' => 'Fisik',
        'other' => 'Lainnya',
    ],

    'belt_ranks' => [
        'Putih',
        'Kuning',
        'Hijau',
        'Biru',
        'Cokelat',
        'Hitam',
    ],

    'age_groups' => [
        ['code' => 'u12', 'label' => 'U-12', 'min' => 0, 'max' => 11],
        ['code' => 'u15', 'label' => 'U-15', 'min' => 12, 'max' => 14],
        ['code' => 'u18', 'label' => 'U-18', 'min' => 15, 'max' => 17],
        ['code' => 'senior', 'label' => 'Senior', 'min' => 18, 'max' => 34],
        ['code' => 'master', 'label' => 'Master', 'min' => 35, 'max' => 99],
    ],
];
