<?php
declare(strict_types=1);

require_once __DIR__."/control.php";
require_once __DIR__."/runtime.php";
ini_set('display_errors','0');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax',
    'cookie_secure'=>isset($_SERVER['HTTPS']),'use_strict_mode'=>true]);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
const UPLOADS = '/private/uploads/';

function database(): PDO {
    return new PDO('mysql:host=db;dbname=admission;charset=utf8mb4','admission',getenv('DB_PASS') ?: '',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false
    ]);
}
function field(string $name, int $limit): string {
    $value = $_POST[$name] ?? null;
    if (!is_string($value) || !preg_match('/^.{1,'.$limit.'}$/usD',trim($value)) || str_contains($value,"\0")) {
        throw new InvalidArgumentException("Check the $name field.");
    }
    return trim($value);
}
