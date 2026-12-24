<?php

namespace App\Providers;

use App\Models\AuditLog;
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
use App\Models\TenantSequence;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Reports\ReportBranding;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureReportViews();
    }

    /**
     * Share the active laboratory's branding with every report Blade view.
     */
    protected function configureReportViews(): void
    {
        View::composer('reports.*', static function (BladeView $view): void {
            $view->with('reportBranding', ReportBranding::forActiveTenant());
        });
    }

    /**
     * Store stable aliases instead of class names in polymorphic columns.
     *
     * Audit rows are append-only, so a class rename could never be fixed in
     * them; enforcing the map makes an unregistered model fail loudly.
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'audit_log' => AuditLog::class,
            'invoice' => Invoice::class,
            'lab_test' => LabTest::class,
            'lab_test_component' => LabTestComponent::class,
            'order' => Order::class,
            'order_item' => OrderItem::class,
            'patient' => Patient::class,
            'payment' => Payment::class,
            'plan' => Plan::class,
            'reference_range' => ReferenceRange::class,
            'result' => Result::class,
            'sample' => Sample::class,
            'tenant' => Tenant::class,
            'tenant_sequence' => TenantSequence::class,
            'test_category' => TestCategory::class,
            'user' => User::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
