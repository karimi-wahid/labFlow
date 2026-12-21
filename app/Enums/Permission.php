<?php

namespace App\Enums;

enum Permission: string
{
    case PatientsView = 'patients.view';
    case PatientsCreate = 'patients.create';
    case PatientsUpdate = 'patients.update';

    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersUpdate = 'orders.update';
    case OrdersCancel = 'orders.cancel';

    case SamplesCollect = 'samples.collect';
    case SamplesReceive = 'samples.receive';
    case SamplesReject = 'samples.reject';

    case ResultsEnter = 'results.enter';
    case ResultsApprove = 'results.approve';
    case ResultsReject = 'results.reject';
    case ResultsAmend = 'results.amend';

    case ReportsView = 'reports.view';
    case ReportsPrint = 'reports.print';

    case InvoicesView = 'invoices.view';
    case InvoicesDiscount = 'invoices.discount';
    case InvoicesVoid = 'invoices.void';

    case PaymentsRecord = 'payments.record';

    case FinanceView = 'finance.view';
    case OperationsView = 'operations.view';
    case CatalogManage = 'catalog.manage';
    case UsersManage = 'users.manage';
    case LabSettingsManage = 'lab.settings.manage';
    case PlanView = 'plan.view';
    case AuditView = 'audit.view';

    /**
     * Administrative and billing-oversight permissions added by the owner flag.
     *
     * These never include clinical permissions (§2, §4).
     *
     * @return array<int, self>
     */
    public static function ownerFlagAdditions(): array
    {
        return [
            self::UsersManage,
            self::LabSettingsManage,
            self::PlanView,
            self::CatalogManage,
            self::FinanceView,
            self::OperationsView,
            self::AuditView,
            self::PaymentsRecord,
            self::InvoicesDiscount,
            self::InvoicesVoid,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }
}
