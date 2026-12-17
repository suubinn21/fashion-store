<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ShippingRepository
{
    public function listActiveProviders(): array
    {
        return Database::connection()->query("SELECT * FROM shipping_providers WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
    }

    public function findProviderByCode(string $code): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM shipping_providers WHERE code = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByOrderId(int $orderId): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$orderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByTrackingCode(string $trackingCode, bool $forUpdate = false): ?array
    {
        $sql = "SELECT * FROM shipments WHERE tracking_code = ? LIMIT 1" . ($forUpdate ? " FOR UPDATE" : "");
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$trackingCode]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createShipment(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO shipments (
                order_id, provider_id, tracking_code, shipping_fee,
                recipient_name_snapshot, recipient_phone_snapshot, shipping_address_snapshot, provider_name_snapshot,
                status, cod_amount, shipped_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
        );
        $stmt->execute([
            (int) $data['order_id'],
            (int) $data['provider_id'],
            $data['tracking_code'],
            (float) $data['shipping_fee'],
            $data['recipient_name_snapshot'],
            $data['recipient_phone_snapshot'],
            $data['shipping_address_snapshot'],
            $data['provider_name_snapshot'],
            $data['status'] ?? 'ready_to_pick',
            (float) ($data['cod_amount'] ?? 0),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function addEvent(int $shipmentId, string $status, string $description, ?string $eventTime = null): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO shipment_events (shipment_id, status, description, event_time)
             VALUES (?, ?, ?, COALESCE(?, UTC_TIMESTAMP()))"
        );
        $stmt->execute([$shipmentId, $status, $description, $eventTime]);
    }

    public function updateStatus(int $shipmentId, string $status, bool $codCollected = false): void
    {
        $sql = "UPDATE shipments SET status = ?, updated_at = UTC_TIMESTAMP()";
        $params = [$status];
        if ($status === 'delivered') {
            $sql .= ", delivered_at = COALESCE(delivered_at, UTC_TIMESTAMP())";
        }
        if ($codCollected) {
            $sql .= ", cod_collected = 1";
        }
        $sql .= " WHERE id = ?";
        $params[] = $shipmentId;
        Database::connection()->prepare($sql)->execute($params);
    }
}
