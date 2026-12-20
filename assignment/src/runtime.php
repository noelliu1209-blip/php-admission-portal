<?php
declare(strict_types=1);

const MODES = [
    'normal'=>[100,10], 'peak'=>[6,30], 'emergency'=>[2,120], 'maintenance'=>[0,300]
];
/** @return array<string,int> */
function ceilings(): array {
    return [
        'active_uploads'=>setting('ACTIVE_UPLOADS',100),
        'queue_limit'=>setting('QUEUE_LIMIT',10000),
        'max_pdf_mb'=>setting('MAX_PDF_MB',5),
        'max_video_mb'=>setting('MAX_VIDEO_MB',30),
        'storage_limit_mb'=>setting('STORAGE_LIMIT_MB',1048576),
        'retry_after'=>3600
    ];
}
/** @return array<string,int> */
function overrides(PDO $db): array {
    $json=$db->query('SELECT settings FROM control_history ORDER BY revision DESC LIMIT 1')->fetchColumn();
    return $json===false ? [] : json_decode($json,true,16,JSON_THROW_ON_ERROR);
}
/** @return array<string,int> */
function limits(PDO $db,string $mode): array {
    $values=ceilings();
    [$cap,$values['retry_after']]=MODES[$mode];
    foreach (overrides($db) as $key=>$value) {
        $values[$key]=$key==='retry_after' ? $value : min($value,$values[$key]);
    }
    $values['active_uploads']=min($cap,$values['active_uploads']);
    return $values;
}
