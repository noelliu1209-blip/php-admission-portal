<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/common.php';
$db=database();
$mode=$argv[1] ?? 'status';
if ($mode!=='status') {
    if (!in_array($mode,['normal','peak','emergency','maintenance'],true)) exit(2);
    $db->prepare('UPDATE operations SET mode=? WHERE id=1')->execute([$mode]);
}
echo json_encode([
    'operations'=>$db->query('SELECT mode,changed FROM operations')->fetch(PDO::FETCH_ASSOC),
    'reservations'=>$db->query('SELECT COUNT(*) FROM reservations WHERE expires>NOW()')->fetchColumn(),
    'jobs'=>$db->query('SELECT status,COUNT(*) AS total,MIN(created) AS oldest FROM processing_jobs GROUP BY status')->fetchAll(PDO::FETCH_ASSOC),
    'bytes'=>$db->query('SELECT COALESCE(SUM(bytes),0) FROM application_files')->fetchColumn(),
    'processing'=>processing()
],JSON_PRETTY_PRINT),PHP_EOL;
