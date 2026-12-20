<?php
/** @return array{int,int}|null */
function byteRange(string $range,int $size): ?array {
    if (!preg_match('/^bytes=(\d*)-(\d*)$/D',$range,$m) || $size<1) return null;
    if ($m[1]==='') return (int)$m[2]>0 ? [max(0,$size-(int)$m[2]),$size-1] : null;
    $start = (int)$m[1];
    $end = $m[2]==='' ? $size-1 : min($size-1,(int)$m[2]);
    return $start<=$end ? [$start,$end] : null;
}
