<?php

return [
    // auto | lp_solve | native
    'solver' => env('LP_SOLVER', 'auto'),
    // path absolut ke binary lp_solve (kosongkan untuk mencari di PATH)
    'lp_solve_path' => env('LP_SOLVE_PATH'),
    // jumlah desimal hasil perhitungan (NF-06)
    'presisi' => 4,
    'mata_uang' => 'Rp',
];
