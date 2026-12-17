<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Repositories\SystemRepository;

class AuditService
{
    private SystemRepository $system;

    public function __construct(?SystemRepository $system = null)
    {
        $this->system = $system ?? new SystemRepository();
    }

    public function log(
        ?int $actorId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $beforeData = null,
        ?array $afterData = null,
        ?string $ip = null
    ): void {
        $cleanBefore = $beforeData !== null ? Logger::sanitize($beforeData) : null;
        $cleanAfter = $afterData !== null ? Logger::sanitize($afterData) : null;
        $ipAddr = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $this->system->addActivityLog($actorId, $action, $entityType, $entityId, $cleanBefore, $cleanAfter, $ipAddr);
    }
}
