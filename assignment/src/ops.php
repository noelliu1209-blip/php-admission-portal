<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/common.php';
function usage(): never {
    fwrite(STDERR,"Use status | history | mode normal|peak|emergency|maintenance | set KEY POSITIVE_INTEGER | unset KEY | pause processing | resume processing | restore normal\n");
    exit(2);
}
$args=array_slice($argv,1);
if (!$args) $args=['status'];
if (count($args)===1 && isset(MODES[$args[0]])) $args=['mode',$args[0]];
$db=database();
if ($args===['history']) {
    echo json_encode($db->query('SELECT * FROM control_history ORDER BY revision DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC),JSON_PRETTY_PRINT),PHP_EOL;
    exit;
}
$db->beginTransaction();
$mode=$db->query('SELECT mode FROM operations WHERE id=1 FOR UPDATE')->fetchColumn();
$settings=overrides($db);
$max=ceilings();
if ($args!==['status']) {
    $key=$args[1] ?? '';
    if (count($args)===2 && $args[0]==='mode' && isset(MODES[$key])) {
        $mode=$key;
    } elseif (count($args)===3 && $args[0]==='set' && isset($max[$key])) {
        $value=filter_var($args[2],FILTER_VALIDATE_INT);
        if ($value===false || $value<1 || $value>$max[$key]) {
            fwrite(STDERR,"Allowed range for $key is 1 to ".$max[$key]."\n");
            exit(2);
        }
        $settings[$key]=$value;
    } elseif (count($args)===2 && $args[0]==='unset' && isset($max[$key])) {
        unset($settings[$key]);
    } elseif ($args===['pause','processing'] || $args===['resume','processing']) {
        $db->prepare('UPDATE processing_control SET paused=? WHERE id=1')->execute([(int)($args[0]==='pause')]);
    } elseif ($args===['restore','normal']) {
        $settings=[];
        $mode='normal';
        $db->exec('UPDATE processing_control SET paused=0 WHERE id=1');
    } else usage();
    $actor=getenv('OPS_OPERATOR') ?: 'operator';
    if (!preg_match('/^[a-zA-Z0-9._-]{1,64}$/D',$actor)) usage();
    $db->prepare('UPDATE operations SET mode=?,changed=NOW() WHERE id=1')->execute([$mode]);
    $paused=(int)$db->query('SELECT paused FROM processing_control WHERE id=1')->fetchColumn();
    $db->prepare('INSERT INTO control_history(operator_label,operation,settings,mode,paused) VALUES (?,?,?,?,?)')
       ->execute([$actor,implode(' ',$args),json_encode($settings),$mode,$paused]);
}
$status=[
    'mode'=>$mode, 'effective'=>limits($db,$mode), 'overrides'=>(object)$settings,
    'ceilings'=>$max, 'processing'=>processing(),
    'paused'=>(bool)$db->query('SELECT paused FROM processing_control WHERE id=1')->fetchColumn(),
    'revision'=>(int)$db->query('SELECT MAX(revision) FROM control_history')->fetchColumn(),
    'reservations'=>$db->query('SELECT COUNT(*) FROM reservations WHERE expires>NOW()')->fetchColumn(),
    'jobs'=>$db->query('SELECT status,COUNT(*) AS total,MIN(created) AS oldest FROM processing_jobs GROUP BY status')->fetchAll(PDO::FETCH_ASSOC),
    'bytes'=>$db->query('SELECT COALESCE(SUM(bytes),0) FROM application_files')->fetchColumn()
];
$db->commit();
echo json_encode($status,JSON_PRETTY_PRINT),PHP_EOL;
