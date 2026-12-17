<?php

return [
    /*
     * Eranskinak: fitxategi bakoitzaren gehienezko tamaina (KB) eta onartutako luzapenak.
     * Fitxategiak storage/app/private karpetan gordetzen dira, inoiz ez public/ barruan,
     * eta baimena egiaztatzen duen kontroladore baten bidez bakarrik deskargatzen dira.
     */
    'eranskinak' => [
        'max_kb' => (int) env('ESKARIAK_ERANSKIN_MAX_KB', 10240),
        'max_kopurua' => 10,
        'luzapenak' => [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'pdf', 'txt', 'csv',
            'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp',
            'step', 'stp', 'stl', 'dxf', 'dwg', 'iges', 'igs',
            'zip',
        ],
    ],

    /*
     * KPI panelaren helbidea atarian erakusteko. Hutsik badago, "laster" gisa agertzen da.
     * KPI panela ikastetxeko sare barnetik bakarrik dago eskuragarri.
     */
    'kpi_url' => env('KPI_URL'),
];
