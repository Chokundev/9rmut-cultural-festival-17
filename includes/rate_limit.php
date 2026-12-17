<?php
/**
 * ตัวจำกัดอัตราการส่งคำขอ (Rate Limiter) บนฐานข้อมูล MySQL
 */

require_once __DIR__ . '/db.php';

function rate_limit_identifier(?int $userId = null): string
{
    if ($userId !== null && $userId > 0) {
        return 'u:' . $userId;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return 'ip:' . hash('sha256', $ip);
}

function rate_limit_check(string $actionKey, string $identifier, int $maxHits, int $windowSeconds): array
{
    $pdo = db();
    $table = tbl('rate_limits');
    $now = time();
    $windowSeconds = max(1, $windowSeconds);
    $maxHits = max(1, $maxHits);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT id, hits, UNIX_TIMESTAMP(window_start) AS win_ts
             FROM {$table}
             WHERE action_key = ? AND identifier = ?
             FOR UPDATE"
        );
        $stmt->execute([$actionKey, $identifier]);
        $row = $stmt->fetch();

        if (!$row) {
            $ins = $pdo->prepare(
                "INSERT INTO {$table} (action_key, identifier, hits, window_start)
                 VALUES (?, ?, 1, FROM_UNIXTIME(?))"
            );
            $ins->execute([$actionKey, $identifier, $now]);
            $pdo->commit();
            return [
                'allowed'     => true,
                'remaining'   => $maxHits - 1,
                'retry_after' => 0,
            ];
        }

        $winTs = (int)$row['win_ts'];
        $elapsed = $now - $winTs;

        if ($elapsed >= $windowSeconds) {
            $upd = $pdo->prepare(
                "UPDATE {$table} SET hits = 1, window_start = FROM_UNIXTIME(?) WHERE id = ?"
            );
            $upd->execute([$now, $row['id']]);
            $pdo->commit();
            return [
                'allowed'     => true,
                'remaining'   => $maxHits - 1,
                'retry_after' => 0,
            ];
        }

        $hits = (int)$row['hits'];
        if ($hits >= $maxHits) {
            $pdo->commit();
            return [
                'allowed'     => false,
                'remaining'   => 0,
                'retry_after' => max(1, $windowSeconds - $elapsed),
            ];
        }

        $upd = $pdo->prepare("UPDATE {$table} SET hits = hits + 1 WHERE id = ?");
        $upd->execute([$row['id']]);
        $pdo->commit();

        return [
            'allowed'     => true,
            'remaining'   => max(0, $maxHits - ($hits + 1)),
            'retry_after' => 0,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // กรณี DB ขัดข้องชั่วคราว ให้ผ่านไปก่อนเพื่อไม่ให้ระบบหลักหยุดชะงัก
        return ['allowed' => true, 'remaining' => 1, 'retry_after' => 0];
    }
}

function rate_limit_cleanup(int $olderThanSeconds = 86400): void
{
    try {
        $cutoff = time() - max(60, $olderThanSeconds);
        $stmt = db()->prepare('DELETE FROM ' . tbl('rate_limits') . ' WHERE window_start < FROM_UNIXTIME(?)');
        $stmt->execute([$cutoff]);
    } catch (Throwable $e) {
        // ไม่ให้ cleanup ล้มเหลวกระทบการทำงานหลัก
    }
}
