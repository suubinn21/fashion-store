<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SystemRepository;
use App\Repositories\UserRepository;

class NotificationService
{
    private SystemRepository $system;
    private UserRepository $users;

    public function __construct(?SystemRepository $system = null, ?UserRepository $users = null)
    {
        $this->system = $system ?? new SystemRepository();
        $this->users = $users ?? new UserRepository();
    }

    public function notifyUser(int $userId, string $type, string $title, ?string $content = null): void
    {
        $this->system->createNotification($userId, $type, $title, $content);
    }

    public function notifyAdmins(string $type, string $title, ?string $content = null): void
    {
        $admins = $this->users->listByRoles(['admin']);
        foreach ($admins as $admin) {
            $this->system->createNotification((int) $admin['id'], $type, $title, $content);
        }
    }
}
