<?php

namespace Database\Seeders;

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Enums\AbnormalFlag;
use App\Enums\DocumentType;
use App\Enums\InputType;
use App\Enums\InvoiceStatus;
use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\SampleStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\ReferenceRange;
use App\Models\Result;
use App\Models\Sample;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Numbering\DocumentNumberGenerator;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class DemoSeeder extends Seeder
{
    public const string PASSWORD = 'password';

    /**
     * Minutes after an order is placed at which each workflow step happens.
     */
    private const int PAYMENT_AFTER_MINUTES = 5;

    private const int COLLECTED_AFTER_MINUTES = 15;

    private const int RECEIVED_AFTER_MINUTES = 45;

    private const int RESULTS_AFTER_MINUTES = 180;

    private const int REVIEWED_AFTER_MINUTES = 240;

    /**
     * Local demo laboratories, one for each subscription plan.
     *
     * @var array<int, array{
     *     slug: string,
     *     name: string,
     *     plan: string,
     *     users: array<int, array{role: UserRole, name: string, email: string, is_owner: bool}>
     * }>
     */
    private const TENANTS = [
        [
            'slug' => 'demo-solo',
            'name' => 'Demo Solo Laboratory',
            'plan' => 'solo',
            'users' => [
                ['role' => UserRole::Owner, 'name' => 'Solo Owner', 'email' => 'owner@demo-solo.test', 'is_owner' => true],
            ],
        ],
        [
            'slug' => 'demo-basic',
            'name' => 'Demo Basic Laboratory',
            'plan' => 'basic',
            'users' => [
                ['role' => UserRole::Doctor, 'name' => 'Basic Doctor', 'email' => 'doctor@demo-basic.test', 'is_owner' => true],
                ['role' => UserRole::LabTechnician, 'name' => 'Basic Technician', 'email' => 'technician@demo-basic.test', 'is_owner' => false],
            ],
        ],
        [
            'slug' => 'demo-standard',
            'name' => 'Demo Standard Laboratory',
            'plan' => 'standard',
            'users' => [
                ['role' => UserRole::Doctor, 'name' => 'Standard Doctor', 'email' => 'doctor@demo-standard.test', 'is_owner' => true],
                ['role' => UserRole::Receptionist, 'name' => 'Standard Receptionist', 'email' => 'receptionist@demo-standard.test', 'is_owner' => false],
                ['role' => UserRole::LabTechnician, 'name' => 'Standard Technician', 'email' => 'technician@demo-standard.test', 'is_owner' => false],
            ],
        ],
        [
            'slug' => 'demo-professional',
            'name' => 'Demo Professional Laboratory',
            'plan' => 'professional',
            'users' => [
                ['role' => UserRole::Doctor, 'name' => 'Professional Doctor', 'email' => 'doctor@demo-professional.test', 'is_owner' => true],
                ['role' => UserRole::Receptionist, 'name' => 'Professional Receptionist', 'email' => 'receptionist@demo-professional.test', 'is_owner' => false],
                ['role' => UserRole::LabTechnician, 'name' => 'Professional Technician', 'email' => 'technician@demo-professional.test', 'is_owner' => false],
                ['role' => UserRole::Manager, 'name' => 'Professional Manager', 'email' => 'manager@demo-professional.test', 'is_owner' => false],
            ],
        ],
    ];

    public function __construct(
        private readonly DocumentNumberGenerator $documentNumbers,
        private readonly ApplyStarterCatalog $applyStarterCatalog,
    ) {}

    /**
     * Seed realistic local demo laboratories and print their login details.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $this->call(PlanSeeder::class);

        DB::transaction(function (): void {
            foreach (self::TENANTS as $definition) {
                $this->seedTenant($definition);
            }
        });

        $this->printCredentials();
    }

    /**
     * @param  array{
     *     slug: string,
     *     name: string,
     *     plan: string,
     *     users: array<int, array{role: UserRole, name: string, email: string, is_owner: bool}>
     * }  $definition
     */
    private function seedTenant(array $definition): void
    {
        if (Tenant::query()->where('slug', $definition['slug'])->exists()) {
            return;
        }

        $plan = Plan::query()->where('slug', $definition['plan'])->sole();
        $openedAt = now()->subDays(7)->setTime(8, 0);

        $tenant = $this->persist(new Tenant, [
            'plan_id' => $plan->id,
            'name' => $definition['name'],
            'slug' => $definition['slug'],
            'phone' => '+93 70 000 0000',
            'address' => 'Kabul, Afghanistan',
            'email' => 'info@'.$definition['slug'].'.test',
            'report_footer' => 'Thank you for choosing '.$definition['name'].'.',
            'pathologist_name' => 'Dr. Demo Pathologist',
            'pathologist_title' => 'Consultant Pathologist',
            'plan_started_at' => $openedAt,
            'status' => TenantStatus::Active,
            'settings' => [],
        ], $openedAt);

        TenantContext::run($tenant, function () use ($tenant, $definition, $openedAt): void {
            $this->seedTenantData($tenant, $definition, $openedAt);
        });
    }

    /**
     * Seed users, patients and four orders spread over the past week, one per workflow state.
     *
     * @param  array{
     *     slug: string,
     *     name: string,
     *     plan: string,
     *     users: array<int, array{role: UserRole, name: string, email: string, is_owner: bool}>
     * }  $definition
     */
    private function seedTenantData(Tenant $tenant, array $definition, CarbonInterface $openedAt): void
    {
        $users = [];

        foreach ($definition['users'] as $userData) {
            $users[] = User::factory()->create([
                'tenant_id' => $tenant->id,
                'role' => $userData['role'],
                'is_owner' => $userData['is_owner'],
                'is_active' => true,
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => $openedAt,
                'created_at' => $openedAt,
                'updated_at' => $openedAt,
            ]);
        }

        $clinician = $this->userForRole($users, [UserRole::Doctor, UserRole::Owner]);
        $labUser = $this->userForRole($users, [UserRole::LabTechnician, UserRole::Doctor, UserRole::Owner]);
        $cashier = $this->userForRole($users, [UserRole::Receptionist, UserRole::Doctor, UserRole::Owner]);

        $this->applyStarterCatalog->handle($tenant);
        $this->documentNumbers->createSequences($tenant);

        $registeredAt = $openedAt->addHour();
        $ahmad = $this->createPatient('Ahmad Wali', 'male', 34, '0700000001', $clinician, $registeredAt);
        $fatima = $this->createPatient('Fatima Noor', 'female', 27, '0700000002', $clinician, $registeredAt);

        $this->seedCompletedOrder($fatima, $clinician, $labUser, $cashier, now()->subDays(5)->setTime(9, 30));
        $this->seedAwaitingReviewOrder($fatima, $clinician, $labUser, $cashier, now()->subDays(2)->setTime(11, 0));
        $this->seedInProgressOrder($ahmad, $clinician, $labUser, $cashier, now()->subDay()->setTime(10, 15));
        $this->seedPendingOrder($ahmad, $clinician, now()->subMinutes(40));
    }

    /**
     * Find the first demo user holding one of the preferred roles, in order.
     *
     * @param  array<int, User>  $users
     * @param  array<int, UserRole>  $roles
     */
    private function userForRole(array $users, array $roles): User
    {
        foreach ($roles as $role) {
            foreach ($users as $user) {
                if ($user->role === $role) {
                    return $user;
                }
            }
        }

        throw new LogicException('The demo tenant has no user for the requested roles.');
    }

    private function createPatient(
        string $fullName,
        string $gender,
        int $ageYears,
        string $phone,
        User $creator,
        CarbonInterface $registeredAt,
    ): Patient {
        return $this->persist(new Patient, [
            'patient_code' => $this->documentNumbers->generate(DocumentType::Patient),
            'full_name' => $fullName,
            'phone' => $phone,
            'gender' => $gender,
            'age_years' => $ageYears,
            'date_of_birth' => null,
            'address' => 'Kabul, Afghanistan',
            'notes' => 'Demo patient',
            'created_by' => $creator->id,
        ], $registeredAt);
    }

    private function seedPendingOrder(Patient $patient, User $clinician, CarbonInterface $placedAt): void
    {
        $tests = [$this->findTest('CBC'), $this->findTest('FBS')];

        ['order' => $order] = $this->createOrder($patient, $clinician, $tests, OrderStatus::Pending, 'normal', 'Routine checkup', $placedAt);

        $samples = $this->createSamples($order, $tests, SampleStatus::Pending, $placedAt);

        foreach ($tests as $test) {
            $this->createOrderItem($order, $patient, $test, $samples[$test->sample_type->value], OrderItemStatus::Pending, $placedAt);
        }
    }

    private function seedInProgressOrder(Patient $patient, User $clinician, User $labUser, User $cashier, CarbonInterface $placedAt): void
    {
        $tests = [$this->findTest('HBA1C'), $this->findTest('LIPID')];

        ['order' => $order, 'invoice' => $invoice] = $this->createOrder($patient, $clinician, $tests, OrderStatus::InProgress, 'urgent', 'Follow-up diabetes panel', $placedAt);

        $this->recordPayment($invoice, intdiv($invoice->total_minor, 2), PaymentMethod::Cash, $cashier, $placedAt);

        $samples = $this->createSamples($order, $tests, SampleStatus::Received, $placedAt, $labUser);

        foreach ($tests as $test) {
            $this->createOrderItem($order, $patient, $test, $samples[$test->sample_type->value], OrderItemStatus::Processing, $placedAt);
        }
    }

    /**
     * Results are entered and wait for review; one value is elevated so the review screen has a flag to show.
     */
    private function seedAwaitingReviewOrder(Patient $patient, User $clinician, User $labUser, User $cashier, CarbonInterface $placedAt): void
    {
        $tests = [$this->findTest('CBC'), $this->findTest('URINE_RE')];

        ['order' => $order, 'invoice' => $invoice] = $this->createOrder($patient, $clinician, $tests, OrderStatus::InProgress, 'normal', 'Results entered and awaiting review', $placedAt);

        $this->recordPayment($invoice, $invoice->balance_minor, PaymentMethod::Bank, $cashier, $placedAt);

        $samples = $this->createSamples($order, $tests, SampleStatus::Received, $placedAt, $labUser);

        foreach ($tests as $index => $test) {
            $this->createOrderItem(
                $order,
                $patient,
                $test,
                $samples[$test->sample_type->value],
                OrderItemStatus::ResultEntered,
                $placedAt,
                $labUser,
                withElevatedValue: $index === 0,
            );
        }
    }

    private function seedCompletedOrder(Patient $patient, User $clinician, User $labUser, User $cashier, CarbonInterface $placedAt): void
    {
        $tests = [$this->findTest('FBS'), $this->findTest('HBA1C')];

        ['order' => $order, 'invoice' => $invoice] = $this->createOrder(
            $patient,
            $clinician,
            $tests,
            OrderStatus::Completed,
            'normal',
            'Completed and approved',
            $placedAt,
            $placedAt->addMinutes(self::REVIEWED_AFTER_MINUTES),
        );

        $this->recordPayment($invoice, $invoice->balance_minor, PaymentMethod::Cash, $cashier, $placedAt);

        $samples = $this->createSamples($order, $tests, SampleStatus::Completed, $placedAt, $labUser);

        foreach ($tests as $test) {
            $this->createOrderItem(
                $order,
                $patient,
                $test,
                $samples[$test->sample_type->value],
                OrderItemStatus::Approved,
                $placedAt,
                $labUser,
                $clinician,
            );
        }
    }

    /**
     * @param  array<int, LabTest>  $tests
     * @return array{order: Order, invoice: Invoice}
     */
    private function createOrder(
        Patient $patient,
        User $clinician,
        array $tests,
        OrderStatus $status,
        string $priority,
        string $clinicalNotes,
        CarbonInterface $placedAt,
        ?CarbonInterface $completedAt = null,
    ): array {
        $order = $this->persist(new Order, [
            'order_number' => $this->documentNumbers->generate(DocumentType::Order),
            'patient_id' => $patient->id,
            'doctor_id' => $clinician->id,
            'status' => $status,
            'priority' => $priority,
            'clinical_notes' => $clinicalNotes,
            'created_by' => $clinician->id,
            'completed_at' => $completedAt,
        ], $placedAt, $completedAt);

        $subtotal = array_sum(array_map(
            static fn (LabTest $test): int => $test->price_minor,
            $tests,
        ));

        $invoice = $this->persist(new Invoice, [
            'order_id' => $order->id,
            'invoice_number' => $this->documentNumbers->generate(DocumentType::Invoice),
            'subtotal_minor' => $subtotal,
            'discount_type' => null,
            'discount_value' => null,
            'discount_minor' => 0,
            'total_minor' => $subtotal,
            'paid_minor' => 0,
            'balance_minor' => $subtotal,
            'status' => InvoiceStatus::Unpaid,
            'created_by' => $clinician->id,
        ], $placedAt);

        return ['order' => $order, 'invoice' => $invoice];
    }

    /**
     * Create one sample per sample type; collected and received samples are timed after the order is placed.
     *
     * @param  array<int, LabTest>  $tests
     * @return array<string, Sample>
     */
    private function createSamples(
        Order $order,
        array $tests,
        SampleStatus $status,
        CarbonInterface $placedAt,
        ?User $labUser = null,
    ): array {
        $samples = [];
        $collectedAt = $labUser === null ? null : $placedAt->addMinutes(self::COLLECTED_AFTER_MINUTES);
        $receivedAt = $labUser === null ? null : $placedAt->addMinutes(self::RECEIVED_AFTER_MINUTES);

        foreach ($tests as $test) {
            $key = $test->sample_type->value;

            if (isset($samples[$key])) {
                continue;
            }

            $samples[$key] = $this->persist(new Sample, [
                'order_id' => $order->id,
                'sample_code' => $this->documentNumbers->generate(DocumentType::Sample),
                'sample_type' => $test->sample_type,
                'status' => $status,
                'collected_by' => $labUser?->id,
                'collected_at' => $collectedAt,
                'received_by' => $labUser?->id,
                'received_at' => $receivedAt,
            ], $placedAt, $receivedAt);
        }

        return $samples;
    }

    private function createOrderItem(
        Order $order,
        Patient $patient,
        LabTest $test,
        Sample $sample,
        OrderItemStatus $status,
        CarbonInterface $placedAt,
        ?User $entrant = null,
        ?User $reviewer = null,
        bool $withElevatedValue = false,
    ): OrderItem {
        $enteredAt = $entrant === null ? null : $placedAt->addMinutes(self::RESULTS_AFTER_MINUTES);
        $reviewedAt = $reviewer === null ? null : $placedAt->addMinutes(self::REVIEWED_AFTER_MINUTES);

        $item = $this->persist(new OrderItem, [
            'order_id' => $order->id,
            'lab_test_id' => $test->id,
            'test_code' => $test->code,
            'test_name' => $test->name,
            'price_minor' => $test->price_minor,
            'status' => $status,
            'sample_id' => $sample->id,
            'result_entered_by' => $entrant?->id,
            'result_entered_at' => $enteredAt,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewedAt,
        ], $placedAt, $reviewedAt ?? $enteredAt);

        if ($enteredAt !== null) {
            $this->seedResults($item, $test, $patient, $enteredAt, $withElevatedValue);
        }

        return $item;
    }

    /**
     * Record a result for every component, using the reference range that fits the patient.
     *
     * With $withElevatedValue, the first numeric component with an upper limit is recorded above it.
     */
    private function seedResults(OrderItem $item, LabTest $test, Patient $patient, CarbonInterface $enteredAt, bool $withElevatedValue): void
    {
        $components = $test->components()->with('referenceRanges')->orderBy('sort_order')->orderBy('id')->get();

        foreach ($components as $component) {
            $range = $this->rangeForPatient($component, $patient);
            $elevate = $withElevatedValue
                && $component->input_type === InputType::Numeric
                && $range?->high !== null;

            [$value, $flag] = $this->demoValue($component, $range, $elevate);

            if ($elevate) {
                $withElevatedValue = false;
            }

            $this->persist(new Result, [
                'order_item_id' => $item->id,
                'lab_test_component_id' => $component->id,
                'value' => $value,
                'numeric_value' => $component->input_type === InputType::Numeric ? $value : null,
                'abnormal_flag' => $flag,
                'notes' => null,
            ], $enteredAt);
        }
    }

    /**
     * Pick the range for the patient's gender and age, preferring a gender-specific range over "any".
     */
    private function rangeForPatient(LabTestComponent $component, Patient $patient): ?ReferenceRange
    {
        $ageMonths = $patient->age_years === null ? null : $patient->age_years * 12;

        return $component->referenceRanges
            ->filter(static fn (ReferenceRange $range): bool => in_array($range->gender, [$patient->gender, 'any'], true)
                && ($ageMonths === null || $range->age_min_months === null || $ageMonths >= $range->age_min_months)
                && ($ageMonths === null || $range->age_max_months === null || $ageMonths <= $range->age_max_months))
            ->sortBy(static fn (ReferenceRange $range): int => $range->gender === 'any' ? 1 : 0)
            ->first();
    }

    /**
     * @return array{0: string, 1: AbnormalFlag}
     */
    private function demoValue(LabTestComponent $component, ?ReferenceRange $range, bool $elevate): array
    {
        if ($component->input_type !== InputType::Numeric) {
            return [$component->normal_value ?? 'Normal', AbnormalFlag::Normal];
        }

        if ($range === null || $range->low === null || $range->high === null) {
            return [$component->normal_value ?? '0', AbnormalFlag::Normal];
        }

        $low = (float) $range->low;
        $high = (float) $range->high;
        $value = $elevate
            ? $high + max(($high - $low) * 0.2, 1.0)
            : ($low + $high) / 2;

        return [$this->formatNumber($value), $this->flagFor($value, $range)];
    }

    private function flagFor(float $value, ReferenceRange $range): AbnormalFlag
    {
        return match (true) {
            $range->critical_low !== null && $value <= (float) $range->critical_low => AbnormalFlag::CriticalLow,
            $range->critical_high !== null && $value >= (float) $range->critical_high => AbnormalFlag::CriticalHigh,
            $range->low !== null && $value < (float) $range->low => AbnormalFlag::Low,
            $range->high !== null && $value > (float) $range->high => AbnormalFlag::High,
            default => AbnormalFlag::Normal,
        };
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Record a payment a few minutes after the order is placed and keep the invoice totals in step.
     */
    private function recordPayment(Invoice $invoice, int $amountMinor, PaymentMethod $method, User $cashier, CarbonInterface $placedAt): Payment
    {
        $paidAt = $placedAt->addMinutes(self::PAYMENT_AFTER_MINUTES);

        $payment = $this->persist(new Payment, [
            'invoice_id' => $invoice->id,
            'amount_minor' => $amountMinor,
            'method' => $method,
            'paid_at' => $paidAt->toDateString(),
            'reference' => $method === PaymentMethod::Cash ? null : 'DEMO-'.$invoice->invoice_number,
            'note' => 'Demo payment',
            'received_by' => $cashier->id,
        ], $paidAt);

        $paidMinor = $invoice->paid_minor + $amountMinor;
        $balanceMinor = $invoice->total_minor - $paidMinor;

        $invoice->forceFill([
            'paid_minor' => $paidMinor,
            'balance_minor' => $balanceMinor,
            'status' => $balanceMinor === 0 ? InvoiceStatus::Paid : InvoiceStatus::Partial,
            'updated_at' => $paidAt,
        ])->save();

        return $payment;
    }

    /**
     * Save a model with explicit timestamps so the demo timeline reads in order.
     *
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @param  array<string, mixed>  $attributes
     * @return TModel
     */
    private function persist(Model $model, array $attributes, CarbonInterface $createdAt, ?CarbonInterface $updatedAt = null): Model
    {
        $model->forceFill([
            ...$attributes,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt ?? $createdAt,
        ])->save();

        return $model;
    }

    private function findTest(string $code): LabTest
    {
        return LabTest::query()->where('code', $code)->sole();
    }

    private function printCredentials(): void
    {
        if ($this->command === null) {
            return;
        }

        $rows = [];

        foreach (self::TENANTS as $definition) {
            foreach ($definition['users'] as $user) {
                $role = $user['role']->label();

                $rows[] = [
                    ucfirst($definition['plan']),
                    $definition['name'],
                    $user['is_owner'] && $user['role'] !== UserRole::Owner ? $role.' (owner)' : $role,
                    $user['email'],
                    self::PASSWORD,
                ];
            }
        }

        $this->command->info('Local demo accounts are ready. Sign in with any of these accounts:');
        $this->command->table(
            ['Plan', 'Laboratory', 'Role', 'Email', 'Password'],
            $rows,
        );
    }
}
