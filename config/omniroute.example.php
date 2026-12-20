<?php
// Salin file ini jadi "omniroute.php" (TIDAK dicommit) dan atur OMNIROUTE_API_KEY.
return [
    'api_key' => getenv('OMNIROUTE_API_KEY') ?: '',
    'model'   => getenv('OMNIROUTE_MODEL') ?: 'bansos.v1.prodi.mi',
    'endpoint' => 'https://omni.ib-center.com/v1/chat/completions',
];
