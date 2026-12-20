<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/common.php';

// Stream a length-prefixed clamd INSTREAM request without mounting private files in the scanner.
/** @param resource $socket */
function sendAll($socket,string $data): void {
    while ($data!=='') {
        $sent=fwrite($socket,$data);
        if (!$sent) throw new RuntimeException();
        $data=substr($data,$sent);
    }
}
function scanFile(string $path): void {
    $timeout=setting('SCAN_TIMEOUT',300);
    $socket=stream_socket_client('tcp://scanner:3310',$errno,$reason,5);
    if (!$socket) throw new RuntimeException();
    stream_set_timeout($socket,$timeout);
    $file=fopen($path,'rb');
    if (!$file) throw new RuntimeException();
    try {
        sendAll($socket,"zINSTREAM\0");
        while (!feof($file)) {
            $chunk=fread($file,65536);
            if ($chunk===false) throw new RuntimeException();
            if ($chunk!=='') sendAll($socket,pack('N',strlen($chunk)).$chunk);
        }
        sendAll($socket,pack('N',0));
        if (stream_get_line($socket,1024,"\0")!=='stream: OK') throw new RuntimeException();
    } finally {
        fclose($file);
        fclose($socket);
    }
}
function work(PDO $db): bool {
    $max=setting('JOB_ATTEMPTS',10);
    $ttl=setting('SCAN_TIMEOUT',300)*2+120;
    $db->beginTransaction();
    // Keep a shared lock only during the claim, never during file processing.
    $paused=$db->query('SELECT paused FROM processing_control WHERE id=1 FOR SHARE')->fetchColumn();
    if ($paused===false || (int)$paused!==0) { $db->commit(); return false; }
    $job=$db->query("SELECT * FROM processing_jobs WHERE status IN ('pending','running')
        AND available<=NOW() ORDER BY available,created LIMIT 1 FOR UPDATE SKIP LOCKED")->fetch(PDO::FETCH_ASSOC);
    if (!$job) { $db->commit(); return false; }
    $ref=$job['reference'];
    if ($job['attempts']>=$max) {
        $db->prepare("UPDATE processing_jobs SET status='failed',lease=NULL WHERE reference=?")->execute([$ref]);
        $db->commit();
        return true;
    }
    $lease=bin2hex(random_bytes(16));
    $db->prepare("UPDATE processing_jobs SET status='running',lease=?,attempts=attempts+1,
        available=TIMESTAMPADD(SECOND,?,NOW()) WHERE reference=?")->execute([$lease,$ttl,$ref]);
    $db->commit();
    $digest=null;
    try {
        $q=$db->prepare('SELECT storage_key,mime,bytes FROM application_files WHERE reference=? ORDER BY kind');
        $q->execute([$ref]);
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows)!==2) throw new RuntimeException();
        $hash=hash_init('sha256');
        foreach ($rows as $row) {
            if (!preg_match('/^[a-f0-9]{32}$/D',$row['storage_key'])) throw new RuntimeException();
            $file=UPLOADS.$row['storage_key'];
            clearstatcache(true,$file);
            if (filesize($file)!==(int)$row['bytes'] || (new finfo(FILEINFO_MIME_TYPE))->file($file)!==$row['mime']
                || !hash_update_file($hash,$file)) throw new RuntimeException();
            if ($job['scan_required']) scanFile($file);
        }
        $digest=hash_final($hash);
        $status='ready';
    } catch (Throwable) {
        $status=$job['attempts']+1 >= $max?'failed':'pending';
        error_log('Background verification did not pass.');
    }
    $db->prepare('UPDATE processing_jobs SET status=?,digest=?,lease=NULL,available=TIMESTAMPADD(SECOND,?,NOW())
        WHERE reference=? AND lease=?')->execute([$status,$digest,10*(2**$job['attempts']),$ref,$lease]);
    return true;
}
do {
    try {
        $db=database();
        while (work($db)) {}
    } catch (Throwable) {
        unset($db);
        error_log('Worker waiting for database or configuration.');
    }
    if (!in_array("--once",$argv,true)) sleep(3);
} while (!in_array("--once",$argv,true));
