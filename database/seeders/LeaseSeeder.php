<?php

namespace Database\Seeders;

use App\Actions\Leases\CreateLease;
use App\Actions\Payments\RecordPayment;
use App\Data\Lease\CreateLeaseData;
use App\Data\Payment\RecordPaymentData;
use App\Enums\BillingStrategy;
use App\Enums\LeaseStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitRate;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeaseSeeder extends Seeder
{
    private const NAMESPACE = 'ope-184-demo';

    private array $activeAssignments = [
        [
            'reference' => 'ope-184-demo-lease-001',
            'property' => 'ope-184-demo-greenview-residency',
            'unit' => 'A1',
            'tenants' => ['Aarav Sharma'],
            'currency' => 'INR',
            'start_months_ago' => 5,
            'rent_due_day' => 1,
            'payment' => null,
        ],
        [
            'reference' => 'ope-184-demo-lease-002',
            'property' => 'ope-184-demo-greenview-residency',
            'unit' => 'A2',
            'tenants' => ['Diya Patel'],
            'currency' => 'INR',
            'start_months_ago' => 4,
            'rent_due_day' => 28,
            'payment' => null,
        ],
        [
            'reference' => 'ope-184-demo-lease-003',
            'property' => 'ope-184-demo-greenview-residency',
            'unit' => 'A3',
            'tenants' => ['Arjun Mehta'],
            'currency' => 'INR',
            'start_months_ago' => 3,
            'rent_due_day' => 10,
            'payment' => ['kind' => 'partial', 'amount' => '4000.00'],
        ],
        [
            'reference' => 'ope-184-demo-lease-004',
            'property' => 'ope-184-demo-lotus-heights-pg',
            'unit' => 'A1',
            'tenants' => ['Ananya Iyer'],
            'currency' => 'INR',
            'start_months_ago' => 2,
            'rent_due_day' => 5,
            'payment' => ['kind' => 'paid'],
        ],
        [
            'reference' => 'ope-184-demo-lease-005',
            'property' => 'ope-184-demo-lotus-heights-pg',
            'unit' => 'B1',
            'tenants' => ['Rohan Verma'],
            'currency' => 'INR',
            'start_months_ago' => 2,
            'rent_due_day' => 15,
            'payment' => ['kind' => 'pending'],
        ],
        [
            'reference' => 'ope-184-demo-lease-006',
            'property' => 'ope-184-demo-palm-grove-stay',
            'unit' => 'A1',
            'tenants' => ['Priya Nair'],
            'currency' => 'INR',
            'start_months_ago' => 2,
            'rent_due_day' => 12,
            'payment' => ['kind' => 'paid'],
        ],
        [
            'reference' => 'ope-184-demo-lease-007',
            'property' => 'ope-184-demo-palm-grove-stay',
            'unit' => 'B2',
            'tenants' => ['Vikram Singh'],
            'currency' => 'INR',
            'start_months_ago' => 1,
            'rent_due_day' => 20,
            'payment' => ['kind' => 'partial', 'amount' => '5000.00'],
        ],
        [
            'reference' => 'ope-184-demo-lease-008',
            'property' => 'ope-184-demo-lakeview-homes',
            'unit' => 'A4',
            'tenants' => ['Kavya Reddy'],
            'currency' => 'INR',
            'start_months_ago' => 2,
            'rent_due_day' => 25,
            'end_days_from_now' => 14,
            'payment' => ['kind' => 'paid'],
        ],
    ];

    private array $sharedAssignments = [
        [
            'reference' => 'ope-184-demo-lease-009',
            'property' => 'ope-184-demo-greenview-residency',
            'unit' => 'B1',
            'tenants' => ['Aditya Rao', 'Sneha Kulkarni'],
            'currency' => 'INR',
            'start_months_ago' => 1,
            'rent_due_day' => 7,
            'payment' => ['kind' => 'paid'],
        ],
        [
            'reference' => 'ope-184-demo-lease-010',
            'property' => 'ope-184-demo-greenview-residency',
            'unit' => 'B2',
            'tenants' => ['Karan Malhotra', 'Pooja Desai', 'Rahul Joshi'],
            'currency' => 'INR',
            'start_months_ago' => 1,
            'rent_due_day' => 8,
            'payment' => ['kind' => 'paid'],
        ],
    ];

    private array $historicalAssignments = [
        ['reference' => 'ope-184-demo-history-001', 'property' => 'ope-184-demo-greenview-residency', 'unit' => 'A3', 'tenant' => 'Neha Gupta', 'months_ago' => 7, 'currency' => 'INR', 'refund_amount' => null],
        ['reference' => 'ope-184-demo-history-002', 'property' => 'ope-184-demo-lotus-heights-pg', 'unit' => 'B3', 'tenant' => 'Suresh Menon', 'months_ago' => 5, 'currency' => 'INR', 'refund_amount' => '8000.00'],
        ['reference' => 'ope-184-demo-history-003', 'property' => 'ope-184-demo-palm-grove-stay', 'unit' => 'C3', 'tenant' => 'Divya Krishnan', 'months_ago' => 4, 'currency' => 'INR', 'refund_amount' => null],
        ['reference' => 'ope-184-demo-history-004', 'property' => 'ope-184-demo-lakeview-homes', 'unit' => 'C4', 'tenant' => 'Manoj Tiwari', 'months_ago' => 3, 'currency' => 'INR', 'refund_amount' => '8000.00'],
        ['reference' => 'ope-184-demo-history-005', 'property' => 'ope-184-demo-greenview-residency', 'unit' => 'A2', 'tenant' => 'Ritu Saxena', 'months_ago' => 9, 'currency' => 'INR', 'refund_amount' => null],
        ['reference' => 'ope-184-demo-history-006', 'property' => 'ope-184-demo-lotus-heights-pg', 'unit' => 'B4', 'tenant' => 'Farhan Khan', 'months_ago' => 6, 'currency' => 'INR', 'refund_amount' => '8000.00'],
        ['reference' => 'ope-184-demo-history-007', 'property' => 'ope-184-demo-palm-grove-stay', 'unit' => 'A2', 'tenant' => 'Lakshmi Venkat', 'months_ago' => 8, 'currency' => 'INR', 'refund_amount' => null],
    ];

    public function run(): void
    {
        $now = now();
        $this->activeAssignments[0]['rent_due_day'] = $now->day;
        $this->activeAssignments[1]['rent_due_day'] = min($now->day + 3, $now->daysInMonth);

        DB::transaction(function () use ($now): void {
            $this->clearOwnedLeases();

            foreach ($this->activeAssignments as $assignment) {
                $this->createActiveLease($assignment, $now);
            }

            foreach ($this->sharedAssignments as $assignment) {
                $this->createActiveLease($assignment, $now);
            }

            foreach ($this->historicalAssignments as $assignment) {
                $this->createHistoricalLease($assignment, $now);
            }

            $this->seedPayments($now);
        });
    }

    private function clearOwnedLeases(): void
    {
        $leaseIds = Lease::withTrashed()
            ->where(fn ($query) => $query
                ->where('reference', 'like', self::NAMESPACE.'-lease-%')
                ->orWhere('reference', 'like', self::NAMESPACE.'-history-%'))
            ->pluck('id');

        if ($leaseIds->isEmpty()) {
            return;
        }

        Invoice::query()->whereIn('lease_id', $leaseIds)->delete();
        DB::table('lease_tenant')->whereIn('lease_id', $leaseIds)->delete();
        DB::table('lease_unit_histories')->whereIn('lease_id', $leaseIds)->delete();
        DB::table('reminder_logs')->whereIn('lease_id', $leaseIds)->delete();
        Lease::withTrashed()->whereKey($leaseIds)->forceDelete();
    }

    /**
     * @param  array{reference: string, property: string, unit: string, tenants: array<int, string>, currency: string, start_months_ago: int, rent_due_day: int, end_days_from_now?: int, payment?: array{kind: string, amount?: string}|null}  $assignment
     */
    private function createActiveLease(array $assignment, CarbonInterface $now): Lease
    {
        $unit = $this->resolveUnit($assignment['property'], $assignment['unit']);
        $tenantIds = array_map(fn (string $name): int => $this->resolveTenantId($name), $assignment['tenants']);
        $rate = $this->resolveRate($unit, $assignment['currency']);
        $startDate = $now->copy()->subMonthsNoOverflow($assignment['start_months_ago'])->startOfMonth();
        $endDate = isset($assignment['end_days_from_now'])
            ? $now->copy()->addDays($assignment['end_days_from_now'])->toDateString()
            : null;

        /** @var Lease $lease */
        $lease = app(CreateLease::class)->execute($unit, new CreateLeaseData(
            tenantIds: $tenantIds,
            startDate: $startDate->toDateString(),
            endDate: $endDate,
            rentAmount: null,
            billingInterval: null,
            billingUnit: null,
            billingStrategy: BillingStrategy::Advance->value,
            unitRateId: $rate->id,
            depositAmount: '15000.00',
            depositPaidAt: $startDate->toDateString(),
            depositRefundAmount: null,
            depositRefundedAt: null,
            rentDueDay: $assignment['rent_due_day'],
            notes: 'Dozo Stays demonstration lease.',
        ));

        $lease->forceFill(['reference' => $assignment['reference']])->saveQuietly();

        return $lease->refresh();
    }

    /**
     * @param  array{reference: string, property: string, unit: string, tenant: string, months_ago: int, currency: string, refund_amount: string|null}  $assignment
     */
    private function createHistoricalLease(array $assignment, CarbonInterface $now): Lease
    {
        $unit = $this->resolveUnit($assignment['property'], $assignment['unit']);
        $tenantId = $this->resolveTenantId($assignment['tenant']);
        $rate = $this->resolveRate($unit, $assignment['currency']);
        $endDate = $now->copy()->subMonthsNoOverflow($assignment['months_ago'])->startOfMonth()->addDays(10);
        $startDate = $endDate->copy()->subMonthsNoOverflow(6)->startOfMonth();
        $depositAmount = '15000.00';

        $lease = Lease::create([
            'reference' => $assignment['reference'],
            'primary_tenant_id' => $tenantId,
            'property_id' => $unit->property_id,
            'unit_id' => $unit->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'rent_amount' => $rate->amount,
            'currency' => $rate->currency,
            'billing_interval' => $rate->billing_interval,
            'billing_unit' => $rate->billing_unit,
            'billing_strategy' => BillingStrategy::Advance,
            'is_custom_price' => false,
            'unit_rate_id' => $rate->id,
            'deposit_amount' => $depositAmount,
            'deposit_paid_at' => $startDate,
            'deposit_refund_amount' => $assignment['refund_amount'],
            'deposit_refunded_at' => $assignment['refund_amount'] === null ? null : $endDate,
            'rent_due_day' => 5,
            'status' => LeaseStatus::Terminated,
            'termination_date' => $endDate,
            'termination_reason' => 'contract_ended',
            'notes' => 'Dozo Stays demonstration historical lease.',
        ]);

        $lease->tenants()->sync([$tenantId => ['is_primary' => true]]);

        return $lease;
    }

    private function seedPayments(CarbonInterface $now): void
    {
        $owner = User::query()->where('email', 'arjun@openkos.com')->firstOrFail();
        $assignments = [...$this->activeAssignments, ...$this->sharedAssignments];

        foreach ($assignments as $assignment) {
            $payment = $assignment['payment'] ?? null;

            if ($payment === null) {
                continue;
            }

            $lease = Lease::query()->where('reference', $assignment['reference'])->firstOrFail();
            $invoice = $lease->invoices()
                ->whereDate('period_start', '<=', $now->toDateString())
                ->orderByDesc('period_start')
                ->firstOrFail();
            $amount = $payment['kind'] === 'paid'
                ? (string) $invoice->outstanding
                : ($payment['amount'] ?? (string) $invoice->outstanding);
            $forcePending = $payment['kind'] === 'pending';

            // Pending payments mirror a tenant's portal submission, which
            // always includes a payment screenshot for staff verification.
            $proof = $forcePending ? $this->demoProofUpload() : null;

            $result = app(RecordPayment::class)->execute($invoice, new RecordPaymentData(
                amount: $amount,
                paymentDate: $now->copy()->subDay()->toDateString(),
                paymentMethod: PaymentMethod::Transfer->value,
                notes: 'Dozo Stays demonstration payment.',
                proof: $proof,
            ), $owner, $forcePending);

            if ($result->failed() || $result->payment === null) {
                throw new RuntimeException('Unable to record demonstration payment.');
            }

            $result->payment->forceFill([
                'reference_number' => self::NAMESPACE.'-payment-'.substr($assignment['reference'], -3),
            ])->saveQuietly();

            if ($proof !== null) {
                $temporaryPath = $proof->getRealPath();

                if (is_string($temporaryPath) && is_file($temporaryPath)) {
                    unlink($temporaryPath);
                }
            }
        }
    }

    /**
     * A real PNG on disk so the seeded proof renders as an image thumbnail
     * on the tenant profile verification queue.
     */
    private function demoProofUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'openkos-payment-proof-');

        if ($path === false) {
            throw new RuntimeException('Unable to create a temporary payment proof file.');
        }

        file_put_contents($path, $this->paymentScreenshotPng());

        return new UploadedFile($path, 'payment-screenshot.png', 'image/png', null, true);
    }

    /**
     * Draw a small "payment successful" screenshot (header, green check,
     * amount bar) as a valid 320x180 RGB PNG without image extensions.
     */
    private function paymentScreenshotPng(): string
    {
        $width = 320;
        $height = 180;
        $white = [255, 255, 255];
        $canvas = array_fill(0, $height, array_fill(0, $width, $white));

        $rect = function (int $x, int $y, int $w, int $h, array $color) use (&$canvas, $width, $height): void {
            for ($py = $y; $py < $y + $h; $py++) {
                if ($py < 0 || $py >= $height) {
                    continue;
                }

                for ($px = $x; $px < $x + $w; $px++) {
                    if ($px >= 0 && $px < $width) {
                        $canvas[$py][$px] = $color;
                    }
                }
            }
        };

        $dot = function (int $x, int $y, array $color) use ($rect): void {
            $rect($x, $y, 2, 2, $color);
        };

        // Dark header bar with a title chip.
        $rect(0, 0, $width, 36, [15, 23, 42]);
        $rect(16, 13, 92, 10, [226, 232, 240]);
        $rect(236, 11, 68, 14, [51, 65, 85]);
        $rect(243, 15, 54, 6, [203, 213, 225]);

        // Green success circle with a white check mark.
        for ($py = 56; $py <= 96; $py++) {
            for ($px = 140; $px <= 180; $px++) {
                $dx = $px - 160;
                $dy = $py - 76;

                if ($dx * $dx + $dy * $dy <= 400) {
                    $canvas[$py][$px] = [22, 163, 74];
                }
            }
        }

        for ($i = 0; $i <= 6; $i++) {
            $dot(150 + $i, 77 + $i, $white);
        }

        for ($i = 0; $i <= 13; $i++) {
            $dot(156 + $i, 83 - (int) round(16 * $i / 13), $white);
        }

        // Amount and reference lines.
        $rect(120, 106, 80, 14, [15, 23, 42]);
        $rect(96, 130, 128, 7, [148, 163, 184]);
        $rect(124, 143, 72, 6, [203, 213, 225]);
        $rect(16, 164, $width - 32, 1, [226, 232, 240]);

        $raw = '';

        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00";

            for ($x = 0; $x < $width; $x++) {
                [$red, $green, $blue] = $canvas[$y][$x];
                $raw .= chr($red).chr($green).chr($blue);
            }
        }

        $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($raw, 9))
            .$chunk('IEND', '');
    }

    private function resolveUnit(string $propertySlug, string $name): Unit
    {
        $property = Property::query()->where('slug', $propertySlug)->first();

        if (! $property) {
            throw new RuntimeException("Missing demonstration property [{$propertySlug}].");
        }

        $unit = $property->units()->where('name', $name)->first();

        if (! $unit) {
            throw new RuntimeException("Missing demonstration unit [{$propertySlug}/{$name}].");
        }

        return $unit;
    }

    private function resolveTenantId(string $name): int
    {
        $tenant = Tenant::query()->where('name', $name)->first();

        if (! $tenant) {
            throw new RuntimeException("Missing demonstration tenant [{$name}].");
        }

        return $tenant->id;
    }

    private function resolveRate(Unit $unit, string $currency): UnitRate
    {
        $rate = $unit->rates()
            ->where('billing_interval', 1)
            ->where('billing_unit', 'month')
            ->where('currency', $currency)
            ->where('is_active', true)
            ->first();

        if (! $rate) {
            throw new RuntimeException("Missing active {$currency} monthly rate for demonstration unit [{$unit->name}].");
        }

        return $rate;
    }
}
