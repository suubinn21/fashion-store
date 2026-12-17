<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\TaxRepository;

class TaxService
{
    private TaxRepository $taxes;
    private AuditService $audit;

    public function __construct()
    {
        $this->taxes = new TaxRepository();
        $this->audit = new AuditService();
    }

    public function getActivePolicy(): array
    {
        $active = $this->taxes->getActiveEffectiveRate();
        if (!$active) {
            return [
                'id' => null,
                'name' => 'Không áp dụng thuế',
                'rate' => 0.0,
                'is_inclusive' => 1,
            ];
        }
        return [
            'id' => (int) $active['id'],
            'name' => $active['name'],
            'rate' => (float) $active['rate'],
            'is_inclusive' => (int) $active['is_inclusive'],
        ];
    }

    /**
     * SRS 5.5:
     * - Inclusive: Tax = Gross * Rate / (100 + Rate); Net = Gross - Tax
     * - Exclusive: Tax = Net * Rate / 100; Gross = Net + Tax
     */
    public function computeForAmount(float $amount, ?array $policy = null): array
    {
        $policy = $policy ?? $this->getActivePolicy();
        $rate = (float) $policy['rate'];
        $inclusive = ((int) $policy['is_inclusive']) === 1;

        if ($amount <= 0 || $rate <= 0) {
            return [
                'tax_rate_id' => $policy['id'],
                'tax_name_snapshot' => $policy['name'],
                'rate_snapshot' => $rate,
                'is_inclusive_snapshot' => $inclusive ? 1 : 0,
                'taxable_amount' => round($amount, 2),
                'tax_amount' => 0.00,
                'gross_amount' => round($amount, 2),
            ];
        }

        if ($inclusive) {
            $tax = round($amount * $rate / (100.0 + $rate), 2);
            $net = round($amount - $tax, 2);
            $gross = round($amount, 2);
        } else {
            $net = round($amount, 2);
            $tax = round($net * $rate / 100.0, 2);
            $gross = round($net + $tax, 2);
        }

        return [
            'tax_rate_id' => $policy['id'],
            'tax_name_snapshot' => $policy['name'],
            'rate_snapshot' => $rate,
            'is_inclusive_snapshot' => $inclusive ? 1 : 0,
            'taxable_amount' => $net,
            'tax_amount' => $tax,
            'gross_amount' => $gross,
        ];
    }

    public function createTaxRate(string $name, float $rate, bool $isInclusive, int $actorId): int
    {
        if (trim($name) === '' || $rate < 0 || $rate > 100) {
            throw new AppException('Tên thuế hoặc thuế suất (0-100%) không hợp lệ.', 422);
        }
        $id = $this->taxes->create(trim($name), $rate, $isInclusive, gmdate('Y-m-d H:i:s'));
        $this->audit->log($actorId, 'tax.create_active_rate', 'tax_rate', $id, null, [
            'name' => $name,
            'rate' => $rate,
            'is_inclusive' => $isInclusive,
        ]);
        return $id;
    }
}
