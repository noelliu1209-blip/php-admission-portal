<?php
require dirname(__DIR__).'/src/common.php';
header('Content-Type: application/json');
$key=requestKey();
try {
    admission(database(),$key,true);
} catch (Throwable) {
    fail(503,'Unable to reserve a slot. Try again later.',30);
}
