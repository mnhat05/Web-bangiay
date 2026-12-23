<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function order_status_labels(): array
{
    return ['pending'=>'Chờ xác nhận', 'shipping'=>'Đang giao', 'completed'=>'Hoàn thành', 'cancelled'=>'Đã hủy'];
}

// Dùng chung cho hai khu vực quản lý. Các trang gọi phải xác thực vai trò và CSRF.
function update_managed_order_status(PDO $pdo, int $id, string $status): void
{
    try {
    if(!isset(order_status_labels()[$status]))throw new RuntimeException('Trạng thái không hợp lệ.');
    $pdo->beginTransaction();$stmt=$pdo->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');$stmt->execute([$id]);$old=$stmt->fetchColumn();
    if($old===false)throw new RuntimeException('Không tìm thấy đơn hàng.');
    if($old==='cancelled' && $status!=='cancelled')throw new RuntimeException('Đơn đã hủy không thể mở lại.');
    if($status==='cancelled' && $old!=='cancelled'){$stmt=$pdo->prepare('SELECT variant_id,quantity FROM order_details WHERE order_id=? AND variant_id IS NOT NULL');$stmt->execute([$id]);$restore=$pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?');foreach($stmt->fetchAll() as $line)$restore->execute([$line['quantity'],$line['variant_id']]);}
    $stmt=$pdo->prepare('UPDATE orders SET status=? WHERE id=?');$stmt->execute([$status,$id]);$pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
