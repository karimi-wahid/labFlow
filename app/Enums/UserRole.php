<?php

namespace App\Enums;

use App\Models\Plan;

enum UserRole: string
{
    case Owner = 'Owner';
    case Doctor = 'Doctor';
    case Receptionist = 'Receptionist';
    case LabTechnician = 'LabTechnician';
    case Manager = 'Manager';

    /**
     * Permissions granted by the role itself (§4 permission matrix).
     *
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::Doctor => [
                Permission::PatientsView,
                Permission::PatientsCreate,
                Permission::PatientsUpdate,
                Permission::OrdersView,
                Permission::OrdersCreate,
                Permission::OrdersUpdate,
                Permission::OrdersCancel,
                Permission::SamplesCollect,
                Permission::ResultsApprove,
                Permission::ResultsReject,
                Permission::ResultsAmend,
                Permission::ReportsView,
                Permission::ReportsPrint,
                Permission::InvoicesView,
            ],
            self::Receptionist => [
                Permission::PatientsView,
                Permission::PatientsCreate,
                Permission::PatientsUpdate,
                Permission::OrdersView,
                Permission::ReportsView,
                Permission::ReportsPrint,
                Permission::InvoicesView,
                Permission::InvoicesDiscount,
                Permission::PaymentsRecord,
            ],
            self::LabTechnician => [
                Permission::PatientsView,
                Permission::OrdersView,
                Permission::SamplesCollect,
                Permission::SamplesReceive,
                Permission::SamplesReject,
                Permission::ResultsEnter,
                Permission::ResultsApprove,
                Permission::ResultsReject,
                Permission::ResultsAmend,
                Permission::ReportsView,
                Permission::ReportsPrint,
                Permission::CatalogManage,
            ],
            self::Manager => [
                Permission::PatientsView,
                Permission::OrdersView,
                Permission::ReportsView,
                Permission::ReportsPrint,
                Permission::InvoicesView,
                Permission::InvoicesDiscount,
                Permission::InvoicesVoid,
                Permission::FinanceView,
                Permission::OperationsView,
                Permission::CatalogManage,
                Permission::UsersManage,
                Permission::LabSettingsManage,
                Permission::PlanView,
                Permission::AuditView,
            ],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Laboratory Owner',
            self::Doctor => 'Doctor',
            self::Receptionist => 'Receptionist',
            self::LabTechnician => 'Lab Technician',
            self::Manager => 'Manager',
        };
    }

    /**
     * The roles a user may hold on the given plan, in declaration order.
     *
     * @return array<int, self>
     */
    public static function assignableForPlan(Plan $plan): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $role): bool => $plan->allowsRole($role),
        ));
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
