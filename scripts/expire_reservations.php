<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Env;
use App\Services\InventoryService;

Env::load(__DIR__ . '/../.env');
$released = (new InventoryService())->expireStaleReservations();
echo sprintf("[%s] Expired & released %d stale order reservations.\n", gmdate('Y-m-d\TH:i:s\Z'), $released);
