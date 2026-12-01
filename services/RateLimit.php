<?php
declare(strict_types=1);
// Atomic fixed window per source IP, shared across sessions.
function allowAuthAttempt(mysqli $db,string $scope,int $limit=20): bool {
 $key=hash('sha256',$scope.'|'.($_SERVER['REMOTE_ADDR']??'unknown'));
 $now=time(); $cutoff=$now-300;
 $stmt=$db->prepare('INSERT INTO auth_rate_limits(bucket,window_start,attempts) VALUES (?,?,1) ON DUPLICATE KEY UPDATE attempts=IF(window_start<=?,1,attempts+1),window_start=IF(window_start<=?, ?,window_start)');
 $stmt->bind_param('siiii',$key,$now,$cutoff,$cutoff,$now); $stmt->execute();
 $stmt=$db->prepare('SELECT attempts FROM auth_rate_limits WHERE bucket=?');
 $stmt->bind_param('s',$key); $stmt->execute();
 return (int)$stmt->get_result()->fetch_assoc()['attempts'] <= $limit;
}
