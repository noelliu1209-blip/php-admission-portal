<?php
require dirname(__DIR__).'/src/common.php';
require dirname(__DIR__).'/src/range.php';
$ref = $_GET['ref'] ?? '';
$type = $_GET['type'] ?? '';
if (!is_string($ref) || !isset($_SESSION['owned'][$ref]) || !in_array($type,['pdf','video'],true)) {
    http_response_code(404);
    exit;
}
session_write_close();
try {
    $db=database();
    if (jobState($db,$ref)!=='ready') {
        http_response_code(423);
        exit;
    }
    $query = $db->prepare('SELECT storage_key,mime,bytes FROM application_files WHERE reference=? AND kind=?');
    $query->execute([$ref,$type]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row || !preg_match('/^[a-f0-9]{32}$/D',$row['storage_key']) || !($stream=fopen(UPLOADS.$row['storage_key'],'rb'))) {
        http_response_code(404);
        exit;
    }
} catch (Throwable) {
    http_response_code(503);
    exit;
}
$size = (int)$row['bytes'];
header('Content-Type: '.$row['mime']);
header('Content-Disposition: inline');
header('Accept-Ranges: bytes');
$start = 0;
$end = $size-1;
if (isset($_SERVER['HTTP_RANGE'])) {
    $range = byteRange($_SERVER['HTTP_RANGE'],$size);
    if (!$range) {
        header("Content-Range: bytes */$size",true,416);
        exit;
    }
    [$start,$end] = $range;
    header("Content-Range: bytes $start-$end/$size",true,206);
}
header('Content-Length: '.($end-$start+1));
if ($_SERVER['REQUEST_METHOD']!=='HEAD') {
    stream_copy_to_stream($stream,fopen('php://output','wb'),$end-$start+1,$start);
}
