<?php
declare(strict_types=1);

function setting(string $key, int $max): int {
    $v = filter_var(getenv($key), FILTER_VALIDATE_INT);
    if ($v === false || $v<1 || $v>$max) throw new RuntimeException("Invalid setting $key");
    return $v;
}
function processing(): string {
    $v = getenv('PROCESSING');
    if (!in_array($v,['off','verify','scan'],true)) throw new RuntimeException('Invalid PROCESSING');
    return $v;
}
function fail(int $status, string $message, int $retry=0): never {
    if ($retry) header("Retry-After: $retry");
    http_response_code($status);
    echo json_encode(['error'=>$message]);
    exit;
}
function requestKey(): string {
    if ($_SERVER['REQUEST_METHOD']!=='POST') fail(405,'Use the application form.');
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>41943040) fail(413,'Request exceeds 40 MiB.');
    $csrf = $_POST['csrf'] ?? null;
    if (!is_string($csrf) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],$csrf))
        fail(403,'Refresh the form and try again.');
    $key = $_POST['request'] ?? '';
    if (!is_string($key) || !preg_match('/^[0-9a-f]{32}$/D',$key)) fail(422,'Refresh the form.');
    return hash('sha256',session_id().$key);
}
function receipt(string $ref, int $code): never {
    $_SESSION['owned'][$ref]=true;
    http_response_code($code);
    echo json_encode(['reference'=>$ref]);
    exit;
}
function backlog(PDO $db): int {
    return (int)$db->query("SELECT COUNT(*) FROM processing_jobs WHERE status IN ('pending','running')")->fetchColumn();
}
// Serialize capacity changes only. The web server has already received the body on submit.
function admission(PDO $db, string $token, bool $reserve, int $pdf=0, int $video=0): void {
    $db->beginTransaction();
    $mode=$db->query('SELECT mode FROM operations WHERE id=1 FOR UPDATE')->fetchColumn();
    $lookup=$db->prepare('SELECT reference FROM receipts WHERE token=?');
    $lookup->execute([$token]);
    if ($ref=$lookup->fetchColumn()) {
        $db->commit();
        receipt($ref,200);
    }
    $cfg=limits($db,$mode);
    $retry=$cfg['retry_after'];
    $cap=$cfg['active_uploads'];
    if (!$cap) fail(503,'Maintenance in progress.', $retry);
    if ($pdf>$cfg['max_pdf_mb']*1048576 || $video>$cfg['max_video_mb']*1048576)
        fail(422,'Size limit changed. Check your files and refresh the form.');
    $size=$pdf+$video;
    $db->exec('DELETE FROM reservations WHERE expires<=NOW()');
    $check=$db->prepare('SELECT COUNT(*) FROM reservations WHERE token=?');
    $check->execute([$token]);
    $owned=(int)$check->fetchColumn();
    if (!$reserve && !$owned) fail(409,'Upload reservation expired. Submit again.');
    $others=(int)$db->query('SELECT COUNT(*) FROM reservations')->fetchColumn()-$owned;
    if ($reserve && $others >= $cap) fail(429,'All upload slots are busy.', $retry);
    if (processing()!=='off' && backlog($db)+($reserve?$others:0)>=$cfg['queue_limit'])
        fail(503,'Processing backlog is full.', $retry);
    $used=(int)$db->query('SELECT COALESCE(SUM(bytes),0) FROM application_files')->fetchColumn();
    $limit=$cfg['storage_limit_mb']*1048576;
    if ($used+$size>$limit || $used>=$limit || disk_free_space(UPLOADS)<$size+52428800)
        fail(503,'Storage capacity reached.', $retry);
    if ($reserve) {
        $ttl=setting('RESERVATION_SECONDS',1800);
        $db->prepare('INSERT IGNORE INTO reservations VALUES (?,TIMESTAMPADD(SECOND,?,NOW()))')->execute([$token,$ttl]);
        $db->commit();
        echo json_encode(['reserved'=>true]);
        exit;
    }
    $db->prepare('DELETE FROM reservations WHERE token=?')->execute([$token]);
    // Caller commits receipt, metadata and optional job together with slot release.
}
function jobState(PDO $db,string $ref): string {
    $q=$db->prepare('SELECT status FROM processing_jobs WHERE reference=?');
    $q->execute([$ref]);
    return $q->fetchColumn() ?: 'ready';
}
