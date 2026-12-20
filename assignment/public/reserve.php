<?php
require dirname(__DIR__).'/src/common.php';
header('Content-Type: application/json');
$key=requestKey();
try {
    $pdf=filter_var($_POST['pdf_bytes'] ?? 0,FILTER_VALIDATE_INT);
    $video=filter_var($_POST['video_bytes'] ?? 0,FILTER_VALIDATE_INT);
    if ($pdf===false || $video===false || min($pdf,$video)<0) fail(422,'Invalid size.');
    admission(database(),$key,true,$pdf,$video);
} catch (Throwable) {
    fail(503,'Unable to reserve a slot. Try again later.',30);
}
