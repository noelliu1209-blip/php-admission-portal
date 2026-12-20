<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/common.php';
header('Content-Type: application/json');

$token=requestKey();
$moved = [];
try {
    $name = field('name',100);
    $email = field('email',254);
    $phone = field('phone',24);
    $programme = field('programme',20);
    $statement = field('statement',1500);
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Check your email.');
    if (!preg_match('/^\+?[0-9 ()-]{7,23}$/D',$phone) || strlen(preg_replace('/\D/','',$phone) ?? '')<7)
        throw new InvalidArgumentException('Enter at least seven phone digits.');
    if (!in_array($programme,['Computing','Design','Business'],true) || ($_POST['agree'] ?? '')!=='yes')
        throw new InvalidArgumentException('Select a programme and confirm the privacy notice.');
    if (count($_FILES)!==2) throw new InvalidArgumentException('Attach one PDF and one video.');
    $files = [];
    foreach (['pdf'=>setting('MAX_PDF_MB',5),'video'=>setting('MAX_VIDEO_MB',30)] as $kind=>$limit) {
        $file = $_FILES[$kind] ?? null;
        if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
            || !$file['size'] || $file['size']>$limit*1048576)
            throw new InvalidArgumentException("Check the $kind upload ($limit MiB maximum).");
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $types = $kind==='pdf' ? ['pdf'=>'application/pdf'] : ['mp4'=>'video/mp4','webm'=>'video/webm'];
        $ext = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
        if (!isset($types[$ext]) || $mime!==$types[$ext])
            throw new InvalidArgumentException("Unsupported $kind content or extension.");
        $files[$kind] = [$file['tmp_name'],bin2hex(random_bytes(16)),$mime,$file['size']];
    }
    $ref = bin2hex(random_bytes(16));
    $db = database();
    admission($db,$token,false,$files['pdf'][3],$files['video'][3]);
    $db->prepare('INSERT INTO applications (reference,full_name,email,phone,programme,statement_text) VALUES (?,?,?,?,?,?)')
       ->execute([$ref,$name,$email,$phone,$programme,$statement]);
    $insert = $db->prepare('INSERT INTO application_files (reference,kind,storage_key,mime,bytes) VALUES (?,?,?,?,?)');
    foreach ($files as $kind=>[$tmp,$key,$mime,$size]) {
        $insert->execute([$ref,$kind,$key,$mime,$size]);
        if (!move_uploaded_file($tmp,UPLOADS.$key)) throw new RuntimeException();
        $moved[] = UPLOADS.$key;
    }
    $db->prepare('INSERT INTO receipts VALUES (?,?)')->execute([$token,$ref]);
    if (processing()!=='off') {
        $db->prepare('INSERT INTO processing_jobs(reference,scan_required) VALUES (?,?)')
           ->execute([$ref,(int)(processing()==='scan')]);
    }
    $db->commit();
    receipt($ref, processing()==='off'?201:202);
} catch (InvalidArgumentException $e) {
    fail(422,$e->getMessage());
} catch (Throwable) {
    foreach ($moved as $path) unlink($path);
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fail(503,'Unable to save your application. Please try again later.');
}
