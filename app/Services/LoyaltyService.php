<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\LoyaltyRepository;
use App\Repositories\SystemRepository;

class LoyaltyService
{
    private LoyaltyRepository $loyalty;
    private SystemRepository $system;

    public function __construct()
    {
        $this->loyalty = new LoyaltyRepository();
        $this->system = new SystemRepository();
    }

    public function getAccountWithHistory(int $userId): array
    {
        $acc = $this->loyalty->getOrCreateAccount($userId);
        $txs = $this->loyalty->listTransactions((int) $acc['id']);
        return ['account' => $acc, 'transactions' => $txs];
    }

    public function computeTier(int $balance): string
    {
        if ($balance >= 300) {
            return 'gold';
        }
        if ($balance >= 100) {
            return 'silver';
        }
        return 'bronze';
    }

    public function calculateRedeemDiscount(int $points, float $maxApplicableAmount): array
    {
        if ($points <= 0) {
            return ['points' => 0, 'discount' => 0.0];
        }
        $redeemValue = (int) ($this->system->getSetting('loyalty_redeem_value', '1000'));
        $maxPercent = (int) ($this->system->getSetting('loyalty_max_redeem_percent', '50'));

        $maxMoney = round($maxApplicableAmount * $maxPercent / 100.0, 2);
        $requestedMoney = (float) ($points * $redeemValue);
        $actualMoney = min($requestedMoney, $maxMoney);
        $actualPoints = (int) floor($actualMoney / max(1, $redeemValue));
        $actualMoney = (float) ($actualPoints * $redeemValue);

        return ['points' => $actualPoints, 'discount' => $actualMoney];
    }

    public function redeemForOrder(int $userId, int $orderId, string $orderCode, int $points): void
    {
        if ($points <= 0) {
            return;
        }
        $acc = $this->loyalty->getOrCreateAccount($userId, true);
        $balance = (int) $acc['points_balance'];
        if ($balance < $points) {
            throw new AppException("Số dư điểm thành viên ({$balance}) không đủ để sử dụng {$points} điểm.", 422);
        }
        $newBalance = $balance - $points;
        $this->loyalty->updateBalanceAndTier((int) $acc['id'], $newBalance, $this->computeTier($newBalance));
        $this->loyalty->addTransaction((int) $acc['id'], $orderId, -$points, 'redeem', "Quy đổi điểm cho đơn hàng {$orderCode}");
    }

    public function restoreRedeemedOnCancel(int $userId, int $orderId, string $orderCode, int $pointsUsed): void
    {
        if ($pointsUsed <= 0) {
            return;
        }
        Database::transaction(function () use ($userId, $orderId, $orderCode, $pointsUsed): void {
            $acc = $this->loyalty->getOrCreateAccount($userId, true);
            $alreadyReversed = $this->loyalty->findReversedByOrder((int) $acc['id'], $orderId);
            if ($alreadyReversed > 0) {
                return;
            }
            $newBalance = (int) $acc['points_balance'] + $pointsUsed;
            $this->loyalty->updateBalanceAndTier((int) $acc['id'], $newBalance, $this->computeTier($newBalance));
            $this->loyalty->addTransaction((int) $acc['id'], $orderId, $pointsUsed, 'reverse', "Hoàn lại điểm đã dùng do hủy đơn {$orderCode}");
        });
    }

    public function earnForOrder(int $userId, int $orderId, string $orderCode, float $eligibleAmount): int
    {
        $earnUnit = max(1000, (int) $this->system->getSetting('loyalty_earn_unit', '10000'));
        $points = (int) floor($eligibleAmount / $earnUnit);
        if ($points <= 0) {
            return 0;
        }

        return Database::transaction(function () use ($userId, $orderId, $orderCode, $points): int {
            $acc = $this->loyalty->getOrCreateAccount($userId, true);
            if ($this->loyalty->findEarnedByOrder((int) $acc['id'], $orderId) > 0) {
                return 0; // Already earned
            }
            $newBalance = (int) $acc['points_balance'] + $points;
            $this->loyalty->updateBalanceAndTier((int) $acc['id'], $newBalance, $this->computeTier($newBalance));
            $this->loyalty->addTransaction((int) $acc['id'], $orderId, $points, 'earn', "Tích điểm đơn hàng {$orderCode}");
            return $points;
        });
    }

    public function reverseEarnedForOrder(int $userId, int $orderId, string $orderCode, float $ratio = 1.0): int
    {
        return Database::transaction(function () use ($userId, $orderId, $orderCode, $ratio): int {
            $acc = $this->loyalty->getOrCreateAccount($userId, true);
            $earned = $this->loyalty->findEarnedByOrder((int) $acc['id'], $orderId);
            $reversed = $this->loyalty->findReversedByOrder((int) $acc['id'], $orderId);
            $remaining = max(0, $earned - $reversed);
            if ($remaining <= 0) {
                return 0;
            }
            $toReverse = (int) min($remaining, max(1, (int) round($earned * min(1.0, max(0.0, $ratio)))));
            $newBalance = (int) $acc['points_balance'] - $toReverse;
            $this->loyalty->updateBalanceAndTier((int) $acc['id'], $newBalance, $this->computeTier(max(0, $newBalance)));
            $this->loyalty->addTransaction((int) $acc['id'], $orderId, -$toReverse, 'reverse', "Thu hồi điểm do hoàn trả đơn {$orderCode}");
            return $toReverse;
        });
    }
}
