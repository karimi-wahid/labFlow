# Lab MIS — Multi-Tenant Laboratory Management System

**Product backlog · v1 draft**

|                     |                                                                                                                                  |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Status              | Draft — open decisions in §12 need confirmation                                                                                  |
| Date                | 2026-12-20                                                                                                                       |
| Repo                | `D:\projects\lab-mis` (fresh Laravel + Inertia + React starter kit)                                                              |
| Stack               | Laravel 13.17 · PHP 8.5 · Inertia v3 · React 19 · TypeScript · Tailwind v4 · Fortify 1.45 · Wayfinder · Pest 5 · Larastan · Pint |
| Currency / timezone | AFN · Asia/Kabul                                                                                                                 |
| UI language         | English v1 (Dari/Pashto + RTL in P2)                                                                                             |

**Contents**

1. Product summary
2. Personas and roles
3. Subscription plans
4. Permission matrix
5. Core workflow and business rules
6. Data model
7. Technical architecture
8. Backlog conventions
9. Epics and user stories
10. Milestones
11. Cross-cutting requirements
12. Open decisions
13. Out of scope for v1
14. Appendix — route map

---

## 1. Product summary

A multi-tenant, role-based laboratory management system for private laboratories and clinic labs in Afghanistan. Each laboratory signs up, picks a plan, gets an isolated workspace, and runs one end-to-end workflow:

> Register patient → create order → invoice & payment (cash) → collect sample → process → enter results → review & approve → print final PDF report.

**Product goals**

- One workflow for every plan; plans only change **who** can do **what** and **how many** people can log in.
- Clinical traceability: every result records who entered it, who approved it, and any amendment.
- Correct money: AFN invoices, discounts, partial payments, and outstanding balances that always reconcile.
- Fast bench work: technicians enter results on a keyboard-first screen with ranges and abnormal flags pre-resolved.
- Manager visibility (Professional): revenue, outstanding balances, turnaround time, and workload.
- Strict tenant isolation: no cross-laboratory data access, ever.

**Definition of a successful v1**

- A Solo laboratory can run a complete day: register a patient, order tests, take payment, collect a sample, enter and approve results, and print a PDF.
- Basic / Standard / Professional tenants can add staff up to their seat limit, and each role sees only its work.
- Financial totals on reports match the ledger of invoices and payments.
- Cross-tenant access attempts return 404/403 in an automated test matrix.

---

## 2. Personas and roles

| Role                    | Code                | Primary jobs                                                                                                | Plans                                 |
| ----------------------- | ------------------- | ----------------------------------------------------------------------------------------------------------- | ------------------------------------- |
| Laboratory Owner        | `Owner`             | Runs everything in Solo. On multi-user plans, the account creator carries an owner flag for administration. | Solo role; owner flag on all plans    |
| Doctor                  | `Doctor`            | Registers patients (primary in Solo/Basic), creates orders, reviews and approves results, prints reports.   | Solo\*, Basic, Standard, Professional |
| Receptionist            | `Receptionist`      | Registers patients, manages invoices and payments, prints reports for handover.                             | Standard, Professional                |
| Lab Doctor / Technician | `LabTechnician`     | Collects and receives samples, performs tests, enters results, can approve as lab doctor.                   | Solo\*, Basic, Standard, Professional |
| Manager                 | `Manager`           | Oversight: users, financial reports, performance, audit trail. No clinical entry.                           | Professional                          |
| Platform Admin          | `is_platform_admin` | SaaS operator: manages plans, tenants, subscription status. No tenant data entry.                           | Platform                              |

\* On Solo, the single account holds the `Owner` role, which includes every clinical and financial permission.

**Owner flag.** The user who creates a tenant on Basic/Standard/Professional gets `is_owner = true`. The flag adds administrative and billing oversight capabilities (users, lab settings, plan view, catalog, finance, operations, audit, payments, discounts, voiding invoices) on top of the user's job role. It never adds clinical permissions (no result entry or approval). This is what lets a Basic laboratory, which has no receptionist, still take payments and apply discounts through the doctor-owner account.

---

## 3. Subscription plans

| Plan         | Seats | Roles available                                      | Subscription price | Promise                                                         |
| ------------ | ----- | ---------------------------------------------------- | ------------------ | --------------------------------------------------------------- |
| Solo         | 1     | `Owner`                                              | TBD                | One person runs the whole laboratory.                           |
| Basic        | 2     | `Doctor`, `LabTechnician`                            | TBD                | Doctor orders tests; lab processes and enters results.          |
| Standard     | 3     | `Doctor`, `Receptionist`, `LabTechnician`            | TBD                | Adds reception, registration, and payment handling.             |
| Professional | 4     | `Doctor`, `Receptionist`, `LabTechnician`, `Manager` | TBD                | Adds management oversight, financial and performance reporting. |

All plans include the full clinical workflow, catalog, PDF reports, patient records, and AFN billing. Plans differ only by **seat count** and **available roles**; `plans.features` (JSON) is reserved for future entitlements (SMS alerts, multi-branch, API access).

**Entitlement rules**

- **E1** Seat count = active users (`is_active = true`). Deactivated users do not count.
- **E2** A user's role must be in the tenant plan's `allowed_roles`; otherwise creation and role changes are rejected server-side.
- **E3** Seat limit is enforced in the action layer, not only in the UI; the UI explains the limit and points to the plan page.
- **E4** Solo tenants cannot add users; the team page shows an upgrade prompt.
- **E5** Downgrading is blocked while active users exceed the target seat count or hold roles the target plan does not allow. The error lists exactly what must change.
- **E6** Plan changes are applied by the platform admin in v1 (no online subscription billing). The owner sees the current plan, usage, and guidance to request a change.
- **E7** A tenant can be `active` or `suspended`. Suspended tenants are blocked by middleware; the owner sees the reason and support contact.
- **E8** Plan and seat checks are re-evaluated on every user create/reactivate/role change, so stale UI cannot bypass a limit.

---

## 4. Permission matrix

Legend: ✓ allowed · – not allowed · \* allowed with the separation-of-duties rule (a user cannot approve a result they entered on a multi-user tenant).

| Permission            | Owner (Solo) | Doctor | Receptionist | Lab Tech | Manager |
| --------------------- | :----------: | :----: | :----------: | :------: | :-----: |
| `patients.view`       |      ✓       |   ✓    |      ✓       |    ✓     |    ✓    |
| `patients.create`     |      ✓       |   ✓    |      ✓       |    –     |    –    |
| `patients.update`     |      ✓       |   ✓    |      ✓       |    –     |    –    |
| `orders.view`         |      ✓       |   ✓    |      ✓       |    ✓     |    ✓    |
| `orders.create`       |      ✓       |   ✓    |      –       |    –     |    –    |
| `orders.update`       |      ✓       |   ✓    |      –       |    –     |    –    |
| `orders.cancel`       |      ✓       |   ✓    |      –       |    –     |    –    |
| `samples.collect`     |      ✓       |   ✓    |      –       |    ✓     |    –    |
| `samples.receive`     |      ✓       |   –    |      –       |    ✓     |    –    |
| `samples.reject`      |      ✓       |   –    |      –       |    ✓     |    –    |
| `results.enter`       |      ✓       |   –    |      –       |    ✓     |    –    |
| `results.approve`     |      ✓       |   ✓    |      –       |   ✓\*    |    –    |
| `results.reject`      |      ✓       |   ✓    |      –       |   ✓\*    |    –    |
| `results.amend`       |      ✓       |   ✓    |      –       |   ✓\*    |    –    |
| `reports.view`        |      ✓       |   ✓    |      ✓       |    ✓     |    ✓    |
| `reports.print`       |      ✓       |   ✓    |      ✓       |    ✓     |    ✓    |
| `invoices.view`       |      ✓       |   ✓    |      ✓       |    –     |    ✓    |
| `invoices.discount`   |      ✓       |   –    |      ✓       |    –     |    ✓    |
| `invoices.void`       |      ✓       |   –    |      –       |    –     |    ✓    |
| `payments.record`     |      ✓       |   –    |      ✓       |    –     |    –    |
| `finance.view`        |      ✓       |   –    |      –       |    –     |    ✓    |
| `operations.view`     |      ✓       |   –    |      –       |    –     |    ✓    |
| `catalog.manage`      |      ✓       |   –    |      –       |    ✓     |    ✓    |
| `users.manage`        |      ✓       |   –    |      –       |    –     |    ✓    |
| `lab.settings.manage` |      ✓       |   –    |      –       |    –     |    ✓    |
| `plan.view`           |      ✓       |   –    |      –       |    –     |    ✓    |
| `audit.view`          |      ✓       |   –    |      –       |    –     |    ✓    |

**Owner flag additions** (Basic/Standard/Professional): `users.manage`, `lab.settings.manage`, `plan.view`, `catalog.manage`, `finance.view`, `operations.view`, `audit.view`, `payments.record`, `invoices.discount`, `invoices.void`.

**Design notes**

- Permissions are capability-based and live in code (`Permission` enum + `UserRole::permissions()`), not in the database, so they are testable and reviewable.
- Manager is read-only on clinical data. The role exists to oversee operations, not to enter results.
- Receptionist prints final reports for patient handover but cannot see draft results.
- Lab Tech manages the test catalog together with Owner/Manager; price changes are audited.

---

## 5. Core workflow and business rules

### 5.1 Happy path

1. **Patient registration** — name, phone, age, gender, address; system assigns `PAT-000001`.
2. **Create laboratory order** — pick patient, requesting doctor, priority, tests, and prices; system snapshots prices and creates an unpaid invoice.
3. **Invoice and payment** — subtotal, discount (fixed or %), total, paid, balance in AFN; partial payments allowed.
4. **Sample collection** — one sample per sample type, `SMP-000001` code and Code128 barcode label.
5. **Laboratory processing** — sample received in the lab; tests move to processing.
6. **Result entry** — values, units, resolved reference range, abnormal flag; draft and submit.
7. **Review and approval** — doctor/lab doctor approves or rejects with a reason.
8. **Final report** — professional A4 PDF with lab branding, results, flags, ranges, approver, and signature.

### 5.2 State machines

**Order**

```
pending ──(first sample collected)──▶ in_progress ──(all items approved)──▶ completed
   │                                       │
   └──────────────(cancel)─────────────────┴──────────▶ cancelled
```

**Order item**

```
pending ──▶ collected ──▶ processing ──▶ result_entered ──▶ approved
                              ▲                 │
                              │                 ├──(reject)──▶ rejected
                              └─────────────────┘                 │
                                    (resubmit) ◀──────────────────┘
pending/collected/processing/result_entered/rejected ──(order cancel)──▶ cancelled
```

**Sample**

```
pending ──▶ collected ──▶ received ──▶ completed
   │            │
   └──(reject)──┴──▶ rejected        (recollection creates a new sample)
pending/collected/received ──(order cancel)──▶ cancelled
```

**Invoice**

```
unpaid ──(payment < total)──▶ partial ──(payment = total)──▶ paid
   │
   └──(void, no payments)──▶ void
```

### 5.3 Business rules

- **R1** A user belongs to exactly one tenant; platform admins belong to none.
- **R2** Every tenant-owned record carries `tenant_id`. It is set by the server from `TenantContext` and is never accepted from request input.
- **R3** Active users ≤ plan seat limit; every role ∈ plan `allowed_roles`.
- **R4** An order needs at least one active test. Item price and test name are snapshotted so later catalog edits never rewrite history.
- **R5** Creating an order creates its invoice in the same transaction. `total = subtotal − discount`; `balance = total − paid`.
- **R6** An invoice cannot be edited (tests, discount) after any payment is recorded. Void or a future credit/refund flow handles reversals.
- **R7** Payment is not required before sample collection; billing and lab work are parallel tracks in v1.
- **R8** Results can only be entered for items whose sample is `received` (status `processing`).
- **R9** Approval requires every required component of the test to have a value.
- **R10** On a multi-user tenant, the user who entered a result cannot approve it. Solo is exempt because the owner holds all roles.
- **R11** An order completes automatically when every non-cancelled item is approved; a sample completes when all its items are approved.
- **R12** A report is only available for a completed order. It contains approved results only.
- **R13** Amending an approved result requires a permission and a reason, is audited, and marks the report as amended.
- **R14** Rejecting a result requires a reason. The item returns to the lab worklist; the technician edits and resubmits.
- **R15** Rejecting a sample requires a reason. Its items return to `pending`, draft results are discarded, and recollection creates a new sample record.
- **R16** Orders can be cancelled only while no payment exists and no result is approved. Cancelling marks items and samples cancelled and voids an unpaid invoice.
- **R17** Deactivated users cannot authenticate; their historical attribution stays intact.
- **R18** Discounts, voids, price changes, plan changes, approvals, amendments, and user changes are audited.
- **R19** Patient, order, invoice, and sample numbers are generated server-side per tenant and are unique within the tenant.
- **R20** Clinical and financial records are never hard-deleted. Use statuses and cancellation.

---

## 6. Data model

Single database, shared schema, `tenant_id` on every tenant-owned table.

**Platform**

| Table              | Purpose                      | Key columns                                                                                                                                                                                                                              |
| ------------------ | ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `plans`            | Subscription tiers           | `slug`, `name`, `max_users`, `allowed_roles` JSON, `monthly_price_minor`, `features` JSON, `is_active`, `sort_order`                                                                                                                     |
| `tenants`          | A laboratory workspace       | `name`, `slug`, `phone`, `address`, `email`, `logo_path`, `report_footer`, `pathologist_name`, `pathologist_title`, `signature_path`, `timezone`, `currency`, `plan_id`, `plan_started_at`, `plan_expires_at`, `status`, `settings` JSON |
| `users`            | Staff and platform admins    | `tenant_id` (null for platform admin), `role`, `is_owner`, `is_active`, `is_platform_admin`, `last_login_at`, plus Fortify fields                                                                                                        |
| `tenant_sequences` | Race-safe document numbering | `tenant_id`, `key`, `next_number`, unique(`tenant_id`,`key`)                                                                                                                                                                             |
| `audit_logs`       | Append-only activity trail   | `tenant_id`, `user_id`, `event`, `subject_type`, `subject_id`, `description`, `properties` JSON, `ip`, `created_at`                                                                                                                      |

**Catalog**

| Table                 | Purpose                       | Key columns                                                                                                                            |
| --------------------- | ----------------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| `test_categories`     | Grouping for the order screen | `tenant_id`, `name`, `sort_order`, `is_active`                                                                                         |
| `lab_tests`           | Test catalog                  | `tenant_id`, `test_category_id`, `code`, `name`, `sample_type`, `method`, `price_minor`, `turnaround_hours`, `is_active`, `sort_order` |
| `lab_test_components` | Analytes reported for a test  | `lab_test_id`, `name`, `unit`, `input_type`, `options` JSON, `normal_value`, `is_required`, `sort_order`                               |
| `reference_ranges`    | Sex/age-specific ranges       | `lab_test_component_id`, `gender`, `age_min_months`, `age_max_months`, `low`, `high`, `critical_low`, `critical_high`, `text_range`    |

**Clinical**

| Table         | Purpose                 | Key columns                                                                                                                                                                                                                                        |
| ------------- | ----------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `patients`    | Patient registry        | `tenant_id`, `patient_code`, `full_name`, `phone`, `gender`, `age_years`, `date_of_birth`, `address`, `notes`, `created_by`                                                                                                                        |
| `orders`      | A laboratory request    | `tenant_id`, `order_number`, `patient_id`, `doctor_id`, `status`, `priority`, `clinical_notes`, `created_by`, `completed_at`, `cancelled_at`, `cancellation_reason`                                                                                |
| `order_items` | One test on an order    | `tenant_id`, `order_id`, `lab_test_id`, `test_code`, `test_name`, `price_minor`, `status`, `sample_id`, `result_entered_by`, `result_entered_at`, `reviewed_by`, `reviewed_at`, `rejection_reason`, `amended_by`, `amended_at`, `amendment_reason` |
| `samples`     | Physical specimen       | `tenant_id`, `order_id`, `sample_code`, `sample_type`, `status`, `collected_by`, `collected_at`, `received_by`, `received_at`, `rejected_by`, `rejected_at`, `rejection_reason`                                                                    |
| `results`     | One value per component | `tenant_id`, `order_item_id`, `lab_test_component_id`, `value`, `numeric_value`, `abnormal_flag`, `notes`; unique(`order_item_id`,`lab_test_component_id`)                                                                                         |

**Billing**

| Table      | Purpose                     | Key columns                                                                                                                                                                                                                            |
| ---------- | --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `invoices` | One per order               | `tenant_id`, `order_id` unique, `invoice_number`, `subtotal_minor`, `discount_type`, `discount_value`, `discount_minor`, `total_minor`, `paid_minor`, `balance_minor`, `status`, `void_reason`, `voided_by`, `voided_at`, `created_by` |
| `payments` | Payments against an invoice | `tenant_id`, `invoice_id`, `amount_minor`, `method`, `paid_at`, `reference`, `note`, `received_by`                                                                                                                                     |

**Conventions**

- Amounts are integer **minor units** (`*_minor`), currency fixed to AFN.
- Lab numeric values and reference bounds use `decimal(12,4)`; result values also keep the original text in `value`.
- Statuses are PHP string-backed enums (`OrderStatus`, `OrderItemStatus`, `SampleStatus`, `InvoiceStatus`, `PaymentMethod`, `SampleType`, `InputType`, `AbnormalFlag`, `UserRole`, `TenantStatus`).
- All tenant tables have a `tenant_id` index and composite indexes for common filters (e.g. `orders(tenant_id, status, created_at)`).

---

## 7. Technical architecture

### 7.1 Tenancy

- **Shared database, shared schema, row-level tenancy** via `tenant_id`. No subdomains in v1.
- `App\Support\Tenancy\TenantContext` — singleton holding the current tenant, resolved from the authenticated user.
- `App\Models\Concerns\BelongsToTenant` — adds `TenantScope` and fills `tenant_id` on create; `tenant_id` is guarded.
- `TenantScope` throws `TenantNotResolvedException` when a tenant model is queried without context, so mistakes fail loudly instead of leaking data.
- Implicit route model binding is scoped, so `/patients/{patient}` from another tenant returns 404.
- Platform-admin code enters a tenant explicitly through `TenantContext::run($tenantId, fn () => ...)`; bypasses are limited to `app/Http/Controllers/Admin/*` and reviewed in tests.
- No `stancl/tenancy` or other package — the app owns the implementation and the test suite.

### 7.2 Authentication and authorization

- Fortify handles login, registration, password reset, email verification, and 2FA (already installed).
- `EnsureUserIsActive` middleware logs out deactivated users and blocks suspended tenants.
- `UserRole` and `Permission` enums + `UserRole::permissions()`; `User::hasPermission()`; policies for every model; `permission:` route middleware.
- `is_owner` adds the administrative and billing-oversight permission set; it does not bypass clinical rules.
- Policies also enforce state rules (e.g. `approve` checks `result_entered` and separation of duties).

### 7.3 Backend structure

- `app/Actions/{Patients,Orders,Billing,Samples,Results,Reports,Team,Onboarding}/` — one action per use case with `handle()`; controllers stay thin.
- Form Requests for validation; API Resources only if an API is added later (v1 is Inertia only).
- Domain exceptions in `app/Exceptions/Domain/` (`SeatLimitReached`, `PlanRoleNotAllowed`, `InvalidOrderTransition`, `InvoiceLocked`, …), rendered as friendly validation/redirect errors.
- Services: `DocumentNumberGenerator`, `Money`, `ReferenceRangeResolver`, `AbnormalFlagCalculator`, `AuditLogger`, `ReportBuilder`.
- Enums for statuses with `label()` helpers shared to the frontend via props.
- No repository layer; Eloquent queries live in actions/controllers and are covered by tests.

### 7.4 Frontend

- Inertia v3 pages under `resources/js/pages/{patients,orders,samples,lab,reviews,reports,invoices,team,settings,admin}/`.
- Wayfinder-generated route helpers only — no hardcoded URLs.
- Shared props: tenant, plan, auth user (role, permissions, owner flag), flash, deferred counters. Typed in `resources/js/types`.
- Role-aware navigation config in one module; the sidebar filters by permission and plan.
- Reusable table, empty state, status badge, money, and date components built on the existing shadcn-style UI kit.
- Forms use Inertia `useForm`; deferred dashboard counters use skeletons.
- Print layouts are separate from the app shell (`@media print`), and PDFs render from Blade.

### 7.5 PDF and barcodes

- **Server-side PDF:** `barryvdh/laravel-dompdf` (pure PHP, no headless browser) rendering `resources/views/reports/order.blade.php`; DejaVu Sans for Unicode; A4 with page breaks for long panels.
- **Barcode:** `picqer/php-barcode-generator` producing Code128 SVG for sample labels (`resources/views/reports/label.blade.php`).
- Both packages are **new dependencies and need approval** (§12, decision 3).
- Report archive: approved PDF copies stored on the private disk under `reports/{tenant_id}/`, served through an authorized route.
- Logos and signatures live on the public disk (`storage:link` in deploy).

### 7.6 Environment and operations

- App timezone `Asia/Kabul`, storage UTC; date-only fields for DOB and payment date.
- Dev database SQLite; production MySQL 8 or Postgres — avoid SQLite-only SQL and test on the production engine before launch.
- Queue driver `database`; PDF generation is synchronous in v1 (fast enough), emails can be queued.
- CI: Pint, Larastan, `tsc --noEmit`, Pest, `npm run build`.
- Staging deploy early (M1) so real labs can try the workflow; production hardening in M4.

### 7.7 Testing strategy

- Pest feature tests per story: happy path, validation, authorization, tenant isolation, state guards.
- Factories for every model; seeded demo tenants for manual QA.
- Role × route dataset and cross-tenant dataset maintained as the suite grows.
- PDF smoke tests assert a PDF response and non-empty content; barcode tests assert valid SVG output.
- Concurrency tests for numbering and payments using database locks.

### 7.8 Dependencies to approve

| Package                                                | Type           | Why                        | Fallback                                            |
| ------------------------------------------------------ | -------------- | -------------------------- | --------------------------------------------------- |
| `barryvdh/laravel-dompdf`                              | Composer       | A4 report PDFs in pure PHP | Browser print-to-PDF (weaker, not server-generated) |
| `picqer/php-barcode-generator`                         | Composer       | Code128 SVG sample labels  | Plain text sample codes, no scannable label         |
| `@radix-ui/react-tabs`, `@radix-ui/react-alert-dialog` | npm (optional) | Tabs and confirm dialogs   | Build with existing `Dialog`, `Button`, local state |

No other dependencies are required for the backlog below.

---

## 8. Backlog conventions

**Story ID** `LMS-###`, sequential and stable. **Priority** P0 = required for the first usable release, P1 = needed for a complete product, P2 = later. **Size** S ≈ half a day, M ≈ 1–2 days, L ≈ 3–5 days. **Status** `To Do` → `In Progress` → `In Review` → `Done` (or `Blocked`); tracked per story in `backlog.csv`.

**Definition of Ready**

- Acceptance criteria are testable and cover permissions and tenant scope.
- Plan/role impact is stated.
- Data model changes and state transitions are identified.
- Dependencies are merged or scheduled first.

**Definition of Done**

- Feature tests cover the happy path, validation, authorization, and tenant isolation.
- `vendor/bin/pint --dirty --format agent`, PHPStan, `npm run types:check`, and the affected Pest tests pass.
- Wayfinder helpers used; no hardcoded routes; no unapproved dependency.
- Loading, empty, and error states exist; UI is usable on tablet width.
- Sensitive actions write an audit entry.
- No clinical or financial record is hard-deleted.

---

## 9. Epics and user stories

**At a glance**

| Epic                                      | Stories                              | Milestone    |
| ----------------------------------------- | ------------------------------------ | ------------ |
| E0 Foundation, tenancy and onboarding     | LMS-001 – LMS-009, LMS-061 – LMS-062 | M0           |
| E1 Laboratory profile and test catalog    | LMS-010 – LMS-014, LMS-063           | M0           |
| E2 Patients                               | LMS-015 – LMS-018, LMS-064 – LMS-065 | M1 / M4      |
| E3 Orders and billing                     | LMS-019 – LMS-028, LMS-066 – LMS-068 | M1 – M4      |
| E4 Samples                                | LMS-029 – LMS-031                    | M1           |
| E5 Laboratory processing and result entry | LMS-032 – LMS-034                    | M1           |
| E6 Review, approval and amendments        | LMS-035 – LMS-037                    | M1 / M2      |
| E7 Final report and PDF                   | LMS-038 – LMS-040, LMS-069 – LMS-071 | M1 / M4      |
| E8 Team, plans and platform admin         | LMS-041 – LMS-048, LMS-072           | M2 / M3 / M4 |
| E9 Dashboards and analytics               | LMS-049 – LMS-052                    | M1 / M3 / M4 |
| E10 Hardening, quality and operations     | LMS-053 – LMS-060, LMS-073 – LMS-074 | M1 – M4      |

---

## Epic E0 — Foundation, tenancy and onboarding

**Goal:** a laboratory can sign up, get an isolated workspace, pick a plan, and land in a role-aware application shell.

### LMS-001 · Tenancy core and row-level isolation

`P0` · `L` · M0 · Depends on: —

**Story.** As a platform operator, I want every laboratory's data isolated so that no tenant can see or change another tenant's records.

**Acceptance criteria**

- `tenants` and `plans` tables exist; `users.tenant_id` is a nullable FK (null = platform admin).
- `BelongsToTenant` + `TenantScope`; `tenant_id` is filled from `TenantContext` on create and is never fillable.
- `TenantContext` is resolved from the authenticated user by middleware; tenant models throw when queried without context.
- Implicit route model binding is tenant-scoped (cross-tenant ID → 404).
- Tests cover list/create/update/delete isolation for at least `Patient`, `Order`, and `Invoice`.
- Platform-admin tenant access is explicit and covered by tests.

**Notes.** Single database, shared schema. No subdomains in v1.

### LMS-002 · Roles, owner flag and permission engine

`P0` · `M` · M0 · Depends on: LMS-001

**Story.** As an administrator, I want capability-based permissions so each role sees exactly its work.

**Acceptance criteria**

- `UserRole` and `Permission` enums exist; `UserRole::permissions()` implements §4.
- `User::hasPermission()` works; policies and `permission:` middleware use it.
- `is_owner` adds the administrative and billing-oversight set only; it never grants clinical actions.
- The `Owner` role is only valid on the Solo plan.
- A Pest dataset asserts the full role × permission matrix.
- The frontend navigation consumes the same permission list.

### LMS-003 · Plans and entitlement rules

`P0` · `M` · M0 · Depends on: LMS-001

**Story.** As a platform operator, I want plans to enforce seats and roles so pricing tiers are real, not cosmetic.

**Acceptance criteria**

- `PlanSeeder` seeds Solo (1, Owner), Basic (2, Doctor + Lab), Standard (3, + Receptionist), Professional (4, + Manager) with price and features fields.
- `Plan::allowsRole()`, `Tenant::activeUsersCount()`, `Tenant::canAddUser()`, `Tenant::allowedRoles()` exist.
- Seat and role checks are enforced in actions, not only the UI.
- Tests cover each plan's limits and allowed roles.
- Seeders are idempotent.

### LMS-004 · Self-service tenant onboarding

`P0` · `L` · M0 · Depends on: LMS-001, LMS-002, LMS-003, LMS-014

**Story.** As a laboratory owner, I want to create my laboratory account and choose a plan so I can start working immediately.

**Acceptance criteria**

- `/register` collects laboratory name, owner name, email, password, plan, and role (Owner fixed on Solo; otherwise limited to the plan's roles).
- One transaction creates the tenant, the owner user (`is_owner = true`, active), assigns the plan, and seeds categories + starter catalog.
- Fortify email verification is retained; success redirects to the dashboard with an onboarding checklist.
- Failures roll back completely; duplicate email and slug collisions show clear errors.
- Tests: one per plan, invalid role for plan, rollback on failure, seat/role persisted correctly.

### LMS-005 · Role-aware application shell and shared props

`P0` · `M` · M0 · Depends on: LMS-001, LMS-002, LMS-003

**Story.** As a user, I want a navigation and dashboard that match my role and plan.

**Acceptance criteria**

- Shared Inertia props: tenant (name, logo, status), plan (name, seats, roles), auth user (role, label, owner flag, permissions), flash, deferred counters.
- One navigation config filtered by permission and plan; Solo (Owner), Doctor, Receptionist, Lab, and Manager see different items.
- Laboratory name and plan badge are visible; the user menu links to profile, security, and plan.
- TypeScript shared types updated; no N+1 (`loadMissing`).
- Tests assert shared props and nav items per role.

### LMS-006 · Document numbering service

`P0` · `M` · M0 · Depends on: LMS-001

**Story.** As staff, I want human-readable document numbers so records are easy to reference.

**Acceptance criteria**

- `tenant_sequences` + `DocumentNumberGenerator` produce `PAT-000001`, `ORD-000001`, `INV-000001`, `SMP-000001`.
- Generation uses a row lock inside a transaction and unique indexes per tenant.
- Two tenants can both have `ORD-000001`; no duplicate within a tenant.
- Tests cover sequence, uniqueness, isolation, and rollback behavior.

### LMS-007 · AFN money handling

`P0` · `S` · M0 · Depends on: —

**Story.** As a cashier, I want amounts in AFN that always add up correctly.

**Acceptance criteria**

- Amounts are integer minor units; a `Money` helper formats `AFN 1,250` (no decimals when whole).
- Percentage discounts use integer math with half-up rounding.
- No float arithmetic in billing; input validation rules for money fields.
- Unit tests for formatting, rounding, and edge amounts.

### LMS-008 · Audit log foundation

`P0` · `S` · M0 · Depends on: LMS-001

**Story.** As a manager, I want an append-only trail of sensitive actions so the laboratory can be audited.

**Acceptance criteria**

- `audit_logs` stores tenant, user, event, subject, description, properties JSON, IP, and timestamp.
- `AuditLogger` service is used by later actions; records are tenant-scoped and append-only (no update/delete routes).
- Tests assert the correct subject, tenant, and user are recorded, and isolation holds.

### LMS-009 · Demo factories and seeders

`P0` · `M` · M0 · Depends on: LMS-001 – LMS-008, LMS-012, LMS-013

**Story.** As a developer, I want realistic demo data so I can test every role and state quickly.

**Acceptance criteria**

- Factories for tenant, plan, patient, category, test, component, range, order, item, sample, result, invoice, payment, audit log.
- `PlanSeeder` and `StarterCatalogSeeder` are idempotent; `DemoSeeder` runs in local only.
- Four demo tenants (one per plan) with users, patients, and orders in pending, in progress, awaiting review, and completed states.
- `migrate:fresh --seed` passes; demo credentials are printed to the console.
- A smoke test runs the seeders.

### LMS-061 · CI pipeline

`P0` · `S` · M0 · Depends on: —

**Story.** As a developer, I want every push checked automatically so that broken code never reaches the main branch.

**Acceptance criteria**

- CI runs Pint, Larastan, `npm run types:check`, Pest, and `npm run build` on every push and pull request.
- Tests run on SQLite and on the production database engine (MySQL 8 or Postgres).
- A failing check blocks merging to the main branch.
- The pipeline is green on the M0 codebase and its run time is recorded as a baseline.

**Notes.** Required before LMS-053, whose matrix must block merges, and LMS-074. Hosting the repository decides the CI provider.

### LMS-062 · Translatable interface strings

`P1` · `S` · M0 · Depends on: LMS-005

**Story.** As a product owner, I want every interface string kept in translation files from the start so that adding Dari and Pashto later does not mean rewriting pages.

**Acceptance criteria**

- Backend messages (validation, flash, domain exceptions, enum labels) use `__()` with English files under `lang/en`.
- Frontend pages use one translation helper fed by shared props; new pages contain no hardcoded user-facing text.
- Dates, numbers, and AFN amounts are formatted through shared helpers, not inline.
- A test asserts that every enum `label()` has an English translation key.

**Notes.** Delivers the §11 localization requirement. LMS-059 then only adds translation files and RTL layout. The frontend helper is app code; no i18n package without approval.

---

## Epic E1 — Laboratory profile and test catalog

**Goal:** each laboratory can brand its reports and maintain its own test menu, prices, and reference ranges.

### LMS-010 · Laboratory profile and report branding

`P0` · `M` · M0 · Depends on: LMS-001, LMS-002

**Story.** As an owner, I want my laboratory's identity on reports.

**Acceptance criteria**

- Settings page for name, phone, address, email, logo, report footer, pathologist name/title, signature image.
- Logo/signature upload to the public disk with image and size validation; old files removed on replace.
- Report templates read these values.
- Only `lab.settings.manage` roles can edit; tests cover authorization and validation.

### LMS-011 · Test categories

`P0` · `S` · M0 · Depends on: LMS-001, LMS-002

**Story.** As a catalog manager, I want categories so the order screen is easy to browse.

**Acceptance criteria**

- CRUD with name, sort order, active flag; unique name per tenant.
- Deleting a category that has tests is blocked with a clear message.
- Tests cover CRUD, uniqueness, and tenant scope.

### LMS-012 · Test catalog CRUD

`P0` · `M` · M0 · Depends on: LMS-001, LMS-002, LMS-011

**Story.** As a catalog manager, I want to maintain tests and prices.

**Acceptance criteria**

- Fields: code, name, category, sample type, method, price, turnaround hours, active, sort order.
- Code is uppercase and unique per tenant; price ≥ 0; turnaround optional.
- List with search, category/status filters, and pagination; create, edit, deactivate.
- Inactive tests are hidden from new orders but remain on historical orders.
- Price changes write an audit entry with old and new values.
- Tests cover validation, uniqueness, filtering, and audit.

### LMS-013 · Test components and reference ranges

`P0` · `L` · M0 · Depends on: LMS-012

**Story.** As a lab manager, I want each test to define its analytes, units, and normal ranges.

**Acceptance criteria**

- Components: name, unit (required for numeric), input type (numeric/text/select), options, normal value for text/select, required flag, sort order.
- Ranges: gender (any/male/female), age min/max months, low/high, critical low/high, text range.
- Resolution prefers gender+age > gender > age > any; the UI supports adding/removing rows.
- Validation: low < high; duplicate identical ranges rejected; numeric components require at least one range.
- Unit tests cover range resolution for all combinations.

### LMS-014 · Starter catalog template

`P0` · `M` · M0 · Depends on: LMS-012, LMS-013

**Story.** As a new laboratory, I want a starter test menu so I am not starting from zero.

**Acceptance criteria**

- Idempotent starter catalog of at least 15 common tests (CBC, ESR, FBS, RBS, HbA1c, lipid profile, LFT, RFT, urinalysis, CRP, and similar) with components and ranges.
- Applied automatically at onboarding and via an owner/manager action when the catalog is empty.
- Re-running adds only missing codes; no duplicates.
- Tests cover idempotency and a non-empty result.

### LMS-063 · Reference range consistency checks

`P0` · `S` · M0 · Depends on: LMS-013

**Story.** As a lab manager, I want conflicting reference ranges rejected so that each result resolves to exactly one range.

**Acceptance criteria**

- When set, bounds must satisfy `critical_low < low < high < critical_high`.
- `age_min_months ≤ age_max_months`; open-ended age bands are allowed.
- Two ranges of a component with the same gender value may not have overlapping age bands (`any` stays the fallback, per LMS-013 resolution order).
- Errors name the conflicting row; the starter catalog (LMS-014) passes every check.
- Unit tests cover each rule and assert the resolver never matches two ranges at the same specificity.

**Notes.** Closes gaps in LMS-013, which only checks low < high and identical duplicates. LMS-034 relies on the critical bounds ordering.

---

## Epic E2 — Patients

**Goal:** a clean, searchable patient registry that feeds orders and reports.

### LMS-015 · Patient registration

`P0` · `M` · M1 · Depends on: LMS-001, LMS-006

**Story.** As a doctor or receptionist, I want to register a patient quickly.

**Acceptance criteria**

- Form: full name, phone, gender, age (0–120), optional date of birth, address, notes.
- Patient code generated automatically; `created_by` recorded.
- Validation and phone normalization; success redirects to the patient profile with a flash message.
- Requires `patients.create`; tests cover validation, code generation, and authorization.

### LMS-016 · Patient directory and search

`P0` · `M` · M1 · Depends on: LMS-001

**Story.** As staff, I want to find a patient by name, phone, or code.

**Acceptance criteria**

- Paginated table (20/page): code, name, age/gender, phone, last visit.
- Search by name, phone, or code; filter by gender; newest first.
- Tenant scoped; last visit resolved without N+1 queries.
- Tests cover search, filters, pagination, and isolation.

### LMS-017 · Patient profile and history

`P0` · `M` · M1 · Depends on: LMS-015, LMS-019

**Story.** As a doctor, I want a patient's history in one place.

**Acceptance criteria**

- Profile shows demographics, an edit action, and an order history table (number, date, status, total, balance).
- Links to approved reports and a "New order" quick action when permitted.
- Edit respects `patients.update`; tenant scope enforced.
- Tests cover rendering, editing, and authorization.

### LMS-018 · Duplicate patient warning

`P1` · `S` · M4 · Depends on: LMS-015

**Story.** As a receptionist, I want to avoid creating the same patient twice.

**Acceptance criteria**

- On create, matching phone numbers show up to five existing patients with links.
- The user can open an existing patient or continue creating a new one.
- No hard block; tests cover the warning and the continue path.

### LMS-064 · Patient age for reference ranges

`P0` · `S` · M1 · Depends on: LMS-013, LMS-015, LMS-019

**Story.** As a lab technician, I want the reference range chosen from the patient's age on the order date so that infants and children get the correct normal values.

**Acceptance criteria**

- Patients under one year need a date of birth or an age in months (`patients.age_months`); date of birth, when given, takes precedence.
- Order creation snapshots the patient's age in months and gender on the order (`orders.patient_age_months`, `orders.patient_gender`).
- `ReferenceRangeResolver` uses the snapshot, so editing the patient later never changes ranges on existing orders.
- Reports show the age on the order date.
- Unit tests cover date of birth vs entered age, infants, a birthday between order and result entry, and patients over 120 months.

**Notes.** Decision 9 keeps age in years required; this story adds the infant case that month-based ranges need.

### LMS-065 · Merge duplicate patients

`P1` · `M` · M4 · Depends on: LMS-017, LMS-018

**Story.** As a manager, I want to merge two records of the same patient so that their history is in one place.

**Acceptance criteria**

- Requires a new `patients.merge` permission (Owner, Manager, owner flag); the user picks the record to keep after comparing both side by side.
- Orders, invoices, and reports of the merged record move to the kept record in one transaction.
- The merged record is never deleted (R20): it is marked merged, hidden from search, and its URL and code lead to the kept patient.
- An audit entry records both patient codes and the moved order numbers.
- Tests cover the move, the redirect, authorization, and tenant isolation.

**Notes.** Adds `patients.merged_into_id`. Add `patients.merge` to the §4 permission matrix. LMS-018 only warns; this story fixes duplicates that got through.

---

## Epic E3 — Orders and billing

**Goal:** from a doctor's request to a paid invoice, with correct AFN totals and a clear audit trail.

### LMS-019 · Create laboratory order

`P0` · `L` · M1 · Depends on: LMS-006, LMS-007, LMS-012, LMS-015

**Story.** As a doctor, I want to order tests for a patient so the lab can start working.

**Acceptance criteria**

- Screen contains a patient picker, requesting doctor (tenant doctors, default current user), priority, clinical notes, and a test picker (search, category, active tests, price).
- Submitting creates the order (`pending`), items with test name/code/price snapshots, and an unpaid invoice in one transaction.
- At least one test is required; inactive tests are rejected server-side.
- Requires `orders.create`; success redirects to the order detail page.
- Tests cover totals, snapshots, permissions, and validation.

### LMS-020 · Order detail and timeline

`P0` · `L` · M1 · Depends on: LMS-019

**Story.** As staff, I want one page that shows the full state of an order.

**Acceptance criteria**

- Header: order number, patient, doctor, priority, status, created date.
- Sections: items with per-item status, invoice summary, samples, results summary, timeline.
- Actions are filtered by permission and current state (collect, receive, enter, review, pay, print).
- Tenant scope enforced; tests render the page for each role.

### LMS-021 · Order list and filters

`P0` · `M` · M1 · Depends on: LMS-019

**Story.** As staff, I want to find orders by status, date, doctor, or patient.

**Acceptance criteria**

- Filters: status, date range (default today), doctor, priority; search by order number or patient.
- Pagination with status counts; efficient queries with indexes.
- Tenant scoped; tests cover filters, counts, and isolation.

### LMS-022 · Edit order before collection

`P1` · `M` · M4 · Depends on: LMS-019, LMS-024

**Story.** As a doctor, I want to add or remove tests before the sample is collected.

**Acceptance criteria**

- Editable only while no sample is collected and no payment is recorded.
- Add/remove tests recalculates the invoice subtotal, total, and balance.
- Changes are audited with old and new items.
- Tests cover allowed and blocked edits.

### LMS-023 · Cancel order

`P0` · `M` · M1 · Depends on: LMS-019, LMS-024

**Story.** As a doctor, I want to cancel an order that will not be processed.

**Acceptance criteria**

- Reason required; allowed only when no payment exists and no result is approved.
- Items and samples are marked cancelled; an unpaid invoice is voided.
- Audit entry written; tests cover allowed and blocked cases.

### LMS-024 · Invoice and totals

`P0` · `M` · M1 · Depends on: LMS-006, LMS-007, LMS-019

**Story.** As a receptionist, I want a clear invoice with totals and balance.

**Acceptance criteria**

- Invoice page shows lines, subtotal, discount, total, paid, balance, status badge, and payments.
- Status transitions `unpaid → partial → paid` are computed transactionally with consistent rounding.
- Print-friendly view; tenant scoped.
- Tests cover totals, status transitions, and rounding.

### LMS-025 · Apply discount

`P0` · `S` · M1 · Depends on: LMS-024

**Story.** As a receptionist, I want to apply an approved discount.

**Acceptance criteria**

- Fixed amount or percentage; reason required; cannot exceed the subtotal.
- Blocked when the invoice is void or any payment exists.
- Requires `invoices.discount`; audit records old and new totals.
- Tests cover both types, limits, and blocked states.

### LMS-026 · Record payments

`P0` · `M` · M1 · Depends on: LMS-024

**Story.** As a receptionist, I want to record full or partial payments.

**Acceptance criteria**

- Amount > 0 and ≤ balance; method (cash/bank/other), paid date, reference, note.
- Invoice row is locked; paid, balance, and status are recalculated in one transaction.
- Overpayment rejected; audit entry written; payment history lists user and time.
- Tests cover partial, full, overpayment, and concurrent payments.

### LMS-027 · Void invoice

`P1` · `S` · M4 · Depends on: LMS-024

**Story.** As a manager, I want to void an invoice created in error.

**Acceptance criteria**

- Requires `invoices.void`; reason required; allowed only when no payments exist.
- Invoice becomes `void`; the order remains; audit entry written.
- Tests cover allowed and blocked cases.

### LMS-028 · Payment receipt print

`P1` · `S` · M4 · Depends on: LMS-026

**Story.** As a receptionist, I want to hand the patient a payment receipt.

**Acceptance criteria**

- Printable receipt with lab header, patient, invoice number, payment amount/method/date, and remaining balance.
- Print CSS only; no PDF dependency.
- Tests cover rendering and permissions.

### LMS-066 · External referring doctor

`P1` · `S` · M2 · Depends on: LMS-019

**Story.** As a doctor, I want to record the outside doctor who referred a patient so that the report and statistics show where work comes from.

**Acceptance criteria**

- Orders have an optional referrer: name (required when any referrer field is filled), phone, and clinic.
- The name field suggests referrers already used in this tenant; there is no separate referrer directory in v1.
- The report prints "Referred by" when a referrer is set.
- The referrer is stored on the order so LMS-051 can group test volume by referrer.
- Tests cover saving, suggestions scoped to the tenant, and report output.

**Notes.** Implements the P1 option of open decision 10. The internal requesting doctor stays required.

### LMS-067 · Reverse a payment

`P1` · `M` · M2 · Depends on: LMS-008, LMS-026

**Story.** As a manager, I want to reverse a payment recorded by mistake so that the invoice balance and cash totals are correct again.

**Acceptance criteria**

- Requires a new `payments.reverse` permission (Owner, Manager, owner flag) and a reason.
- The reversal is a new record linked to the original payment; the original is never edited or deleted (R20).
- Paid, balance, and status are recalculated under a row lock in one transaction; a payment can be reversed only once.
- Payment history and receipts show reversed payments; financial reports (LMS-050) subtract them on the reversal date.
- Audit entry written; tests cover reversing the only payment, one of several, a second reversal attempt, and authorization.

**Notes.** Implements the reversal flow R6 refers to. Once every payment is reversed, the invoice can again take discounts or be voided. Add `payments.reverse` to the §4 permission matrix.

### LMS-068 · Refund and cancel a paid order

`P1` · `M` · M3 · Depends on: LMS-023, LMS-067

**Story.** As a manager, I want to cancel a paid order and record the refund so that the patient gets their money back and the books stay correct.

**Acceptance criteria**

- A paid or partially paid order can be cancelled while no result is approved; the refund amount equals the amount paid.
- The refund records amount, method, date, and reason; the invoice moves to a new `refunded` status.
- Items and samples are cancelled as in LMS-023, in the same transaction.
- Financial reports show refunds separately from discounts and reversals.
- Requires `payments.reverse`; audit entry written; tests cover paid and partially paid orders and blocked cases.

**Notes.** Changes R16 and adds `refunded` to the invoice state machine (§5.2). Refunding single tests stays out of scope.

---

## Epic E4 — Samples

**Goal:** every specimen is identified, tracked, and tied to its tests.

### LMS-029 · Sample collection worklist

`P0` · `M` · M1 · Depends on: LMS-019

**Story.** As a phlebotomist or lab user, I want to see what needs collecting.

**Acceptance criteria**

- Pending samples and items grouped by order, with patient, sample types, tests, priority, and date.
- Date filter and counts by sample type; actions only for `samples.collect`.
- Efficient queries; tests cover scoping and permissions.

### LMS-030 · Collect sample with barcode

`P0` · `L` · M1 · Depends on: LMS-006, LMS-029

**Story.** As a phlebotomist, I want to collect a sample and print its label.

**Acceptance criteria**

- Collection marks the sample `collected`, its items `collected`, and records user/time; audit entry written.
- Samples are created per sample type at order creation (status `pending`); collection assigns no new code but prints the existing `SMP-000001`.
- Label view includes Code128 SVG barcode, lab name, patient name/code, sample code, type, date, and test count; print CSS works.
- Sample code is unique per tenant; tests cover statuses, barcode SVG, and label rendering.

### LMS-031 · Sample reception and rejection

`P0` · `M` · M1 · Depends on: LMS-030

**Story.** As a lab user, I want to receive or reject a specimen.

**Acceptance criteria**

- Receive: sample `collected → received`, items `processing`, user/time recorded.
- Reject: reason required; sample `rejected`; items return to `pending` with no sample; draft results deleted; audit written.
- Cannot receive an uncollected sample; recollection creates a new sample record.
- Tests cover both flows and guard cases.

---

## Epic E5 — Laboratory processing and result entry

**Goal:** fast, accurate result entry with ranges and flags resolved automatically.

### LMS-032 · Laboratory worklist

`P0` · `M` · M1 · Depends on: LMS-031

**Story.** As a lab technician, I want a worklist of tests waiting for results.

**Acceptance criteria**

- Lists items in `processing` and `rejected` with sample code, patient, test, priority, status, and received time.
- Search by sample code or patient; filter by status and date.
- Requires `results.enter`; tenant scoped; tests cover scoping and filters.

### LMS-033 · Dynamic result entry

`P0` · `L` · M1 · Depends on: LMS-013, LMS-032

**Story.** As a lab technician, I want a form generated from the test definition.

**Acceptance criteria**

- Inputs follow the component type (numeric, text, select); unit and resolved range are displayed.
- Save draft keeps the item in `processing`; submit moves it to `result_entered` and validates required components.
- Numeric validation and value length limits; values upsert per component; submit is audited.
- Draft persists across reloads; unauthorized roles receive 403.
- Tests cover each input type, draft/submit, validation, and authorization.

### LMS-034 · Abnormal flags and critical values

`P0` · `M` · M1 · Depends on: LMS-013, LMS-033

**Story.** As a clinician, I want abnormal and critical values highlighted.

**Acceptance criteria**

- Numeric flag rules: `critical_low < low ≤ normal ≤ high < critical_high`.
- Text/select flags compare against the component's normal value.
- Flags are stored on the result and color-coded in the UI and report.
- Table-driven unit tests cover every boundary and both qualitative types.

---

## Epic E6 — Review, approval and amendments

**Goal:** every result is reviewed by an authorized clinician before it reaches the patient.

### LMS-035 · Review queue

`P0` · `M` · M1 · Depends on: LMS-033

**Story.** As a doctor, I want to see results waiting for review.

**Acceptance criteria**

- Lists items in `result_entered` with patient, test, entered by, and entered time.
- Filters by date, test, and doctor; nav badge shows the pending count.
- Only approvers can access; tenant scoped; tests cover access and counts.

### LMS-036 · Approve or reject results

`P0` · `L` · M1 · Depends on: LMS-035

**Story.** As a doctor, I want to approve or reject results with full context.

**Acceptance criteria**

- Review screen shows values, ranges, flags, patient, and who entered the result.
- Approve sets `approved`, reviewer, and time; reject requires a reason and sets `rejected`.
- Order completes when every non-cancelled item is approved; audit entries written.
- Self-approval is blocked on multi-user tenants (Solo exempt) with a clear error.
- Rejected items appear in the lab worklist with the reason and can be resubmitted.
- Tests cover both paths, completion, separation of duties, and guards.

### LMS-037 · Amend approved results

`P1` · `M` · M2 · Depends on: LMS-036

**Story.** As a doctor, I want to correct an approved result without losing history.

**Acceptance criteria**

- Only approved items; requires `results.amend` and a reason.
- Values update, amendment user/time/reason recorded, and an audit entry captures old and new values.
- The report shows "Amended on {date}"; the item remains approved.
- Tests cover permissions, reason validation, and report marking.

---

## Epic E7 — Final report and PDF

**Goal:** a professional, signed A4 report the laboratory is proud to hand over.

### LMS-038 · Report preview and print layout

`P0` · `L` · M1 · Depends on: LMS-010, LMS-036

**Story.** As a doctor, I want to preview the final report before printing.

**Acceptance criteria**

- Available only for completed orders; incomplete orders return a clear error.
- Shows only approved results, grouped by test, with unit, range, flag, method, sample type, approver, date, lab header, and footer.
- Print CSS targets A4 with sensible page breaks.
- Requires `reports.view`; tests cover access, incomplete orders, and content.

### LMS-039 · Server-side PDF generation

`P0` · `L` · M1 · Depends on: LMS-038

**Story.** As a receptionist, I want to download or print a real PDF report.

**Acceptance criteria**

- DomPDF renders the report to A4 with logo, Unicode text, and page breaks; filename `report-{order_number}.pdf`.
- Inline view and download responses; tests assert a PDF response and non-empty output.
- Dependency `barryvdh/laravel-dompdf` approved before implementation.

### LMS-040 · Report archive and print audit

`P1` · `M` · M4 · Depends on: LMS-039

**Story.** As a manager, I want a stored copy of every issued report.

**Acceptance criteria**

- On completion, the PDF is generated and stored privately under `reports/{tenant_id}/`.
- The archived copy is served only through an authorized route; regeneration is available to owner/manager.
- Print and download actions are audited.
- Tests cover storage path, access control, and audit entries.

### LMS-069 · PDF rendering check for Dari and Pashto text

`P0` · `S` · M1 · Depends on: —

**Story.** As a developer, I want proof that the PDF engine renders Dari and Pashto text correctly so that patient names print correctly and the engine choice is not redone later.

**Acceptance criteria**

- A sample report with Dari and Pashto patient names, laboratory address, and footer is rendered with DomPDF and the chosen font.
- Letters join correctly and text reads right to left; a native reader confirms it and the PDF is kept as a reference.
- If DomPDF fails, an alternative (for example mPDF or a headless-browser renderer) is documented with trade-offs and sent for dependency approval.
- The decision is recorded in §7.5 and §12 before LMS-039 starts.

**Notes.** Patient names are often typed in Dari script even with an English UI, so this matters in v1, not only for LMS-059.

### LMS-070 · Report versions after amendment

`P1` · `S` · M4 · Depends on: LMS-037, LMS-040

**Story.** As a manager, I want every issued version of a report kept so that I can show what the patient received before a correction.

**Acceptance criteria**

- Amending a result on a completed order archives a new PDF version; earlier versions are kept.
- The newest version is the default download; earlier versions are listed with date and amendment reason.
- Every version is served only through the authorized archive route.
- Tests cover version creation, ordering, and access control.

**Notes.** Without this, the LMS-040 archive keeps a copy that no longer matches the amended results.

### LMS-071 · Interim report

`P2` · `M` · M4 · Depends on: LMS-038, LMS-039

**Story.** As a doctor, I want to release finished results while slower tests are still running so that the patient does not wait for the whole order.

**Acceptance criteria**

- A tenant setting (off by default) allows interim reports for in-progress orders.
- An interim report contains approved results only and is marked "Interim report — N tests pending".
- The final report replaces it when the order completes; both are archived when LMS-040 is in place.
- Printing an interim report is audited; tests cover the setting, content, and marking.

**Notes.** Relaxes R12 only when the setting is on.

---

## Epic E8 — Team, plans and platform administration

**Goal:** laboratories can staff their workspace within plan limits, and the SaaS operator can manage tenants and plans.

### LMS-041 · Team directory

`P0` · `S` · M2 · Depends on: LMS-002, LMS-003

**Story.** As an owner, I want to see everyone in my laboratory.

**Acceptance criteria**

- Active and inactive users with name, email, role, status, and last login.
- Requires `users.manage`; tenant scoped.
- Tests cover access and isolation.

### LMS-042 · Add user with plan enforcement

`P0` · `M` · M2 · Depends on: LMS-003, LMS-041

**Story.** As an owner, I want to add staff up to my plan's seat limit.

**Acceptance criteria**

- Form: name, email, role, initial password; role options limited to plan roles.
- Seat limit checked against active users; email is globally unique (login identity).
- Clear errors for seat limit and disallowed role; audit entry written.
- Tests cover each plan, the limit, and invalid roles.

### LMS-043 · Role change and deactivation

`P0` · `M` · M2 · Depends on: LMS-042

**Story.** As an owner, I want to change a role or deactivate a user safely.

**Acceptance criteria**

- Role changes are validated against the plan's allowed roles.
- Deactivate/reactivate; cannot deactivate yourself or the last active owner.
- Deactivated users are blocked by middleware and their sessions are invalidated.
- Audit entries written; tests cover each rule.

### LMS-044 · Password reset and first login

`P1` · `S` · M4 · Depends on: LMS-041

**Story.** As an owner, I want to help a user who forgot their password.

**Acceptance criteria**

- Owner/manager can send a Fortify password reset link.
- Users can change their password in account settings.
- Tests cover authorization and the reset flow.

### LMS-045 · Plan and usage page

`P0` · `M` · M2 · Depends on: LMS-003

**Story.** As an owner, I want to see my plan, usage, and what each plan offers.

**Acceptance criteria**

- Shows current plan, price, seats used/allowed, allowed roles, status, and expiry.
- Plan comparison table; owner/manager access only.
- Owner sees guidance for requesting a change; no self-service billing in v1.
- Tests cover access and computed usage.

### LMS-046 · Plan change rules

`P0` · `M` · M3 · Depends on: LMS-003, LMS-045

**Story.** As a platform operator, I want to change a tenant's plan without breaking entitlements.

**Acceptance criteria**

- Platform admin applies plan changes; upgrade is immediate.
- Downgrade is blocked while active users exceed the target seats or roles are not allowed; the error lists the required actions.
- Change is audited with from/to plan and actor.
- A config flag (`lab.self_service_plan_changes`, default false) leaves room for future self-service.
- Tests cover each transition and blocked downgrades.

### LMS-047 · Subscription status enforcement

`P1` · `M` · M4 · Depends on: LMS-046

**Story.** As a platform operator, I want to suspend a tenant that has not paid.

**Acceptance criteria**

- Tenant status `active` / `suspended`; suspended tenants are blocked by middleware.
- Owner sees the reason and support contact; other users see a neutral message.
- Platform admin can suspend and reactivate; audit entry written.
- Tests cover both states.

### LMS-048 · Platform administration area

`P1` · `L` · M3 · Depends on: LMS-003, LMS-046

**Story.** As a platform operator, I want to manage tenants and plans.

**Acceptance criteria**

- `/admin` is available only to `is_platform_admin` users.
- Tenants list with search, plan, seat usage, status, and created date; tenant detail view.
- Actions: change plan, suspend/reactivate, extend expiry.
- Plans CRUD for name, price, seats, allowed roles, features, active flag.
- Every action is audited; non-admin users receive 403.
- Tests cover authorization, actions, and audit entries.

### LMS-072 · Invitation and first-login password change

`P1` · `S` · M2 · Depends on: LMS-042

**Story.** As an owner, I want new staff to set their own password so that I never know or share their credentials.

**Acceptance criteria**

- Adding a user can send an invitation email with a time-limited link to set a password; the initial-password option remains for laboratories without email.
- A user created with an initial password must change it at first login before reaching any other page.
- Invitations can be resent or revoked; expired links show a clear message.
- Tests cover the invitation link, expiry, the forced change, and that no password is shown to the owner after creation.

**Notes.** Covers the "first login" part of the LMS-044 title, which its acceptance criteria do not.

---

## Epic E9 — Dashboards and analytics

**Goal:** each role opens the app to the work that matters today, and management sees the laboratory's performance.

### LMS-049 · Role dashboards

`P0` · `L` · M1 · Depends on: LMS-005, LMS-019, LMS-026, LMS-031, LMS-036

**Story.** As a user, I want a dashboard tailored to my role.

**Acceptance criteria**

- Doctor: today's orders, awaiting review, completed today, quick actions.
- Receptionist: unpaid invoices, payments today, patients registered today.
- Lab: pending collection, in the lab, awaiting review, rejected.
- Manager/Owner: period selector with orders, collected revenue, outstanding balance, average turnaround, and top tests.
- Counters are deferred with skeletons; queries are scoped and efficient.
- Tests cover each role's counts.

### LMS-050 · Financial reports

`P0` · `L` · M3 · Depends on: LMS-024, LMS-026

**Story.** As a manager, I want to see revenue and outstanding balances.

**Acceptance criteria**

- Date range with summary cards: collected, outstanding, discounts, invoice count.
- Payments by method and daily revenue tables; AFN totals.
- Requires `finance.view` (Manager or owner flag).
- Tests reconcile report totals against invoice/payment fixtures.

### LMS-051 · Operational and performance reports

`P0` · `L` · M3 · Depends on: LMS-030, LMS-036

**Story.** As a manager, I want to know how the laboratory is performing.

**Acceptance criteria**

- Test volume by test, category, and doctor; turnaround time (collected → approved) average and median.
- Sample rejection rate and workload per lab user; date range filter.
- Requires `operations.view`; tests cover filters and computed metrics.

### LMS-052 · CSV exports

`P2` · `S` · M4 · Depends on: LMS-050, LMS-051

**Story.** As a manager, I want to export reports for offline analysis.

**Acceptance criteria**

- Export the filtered financial and operational tables as UTF-8 CSV.
- Exports respect the same permissions and date filters.
- Tests cover headers, rows, and authorization.

---

## Epic E10 — Hardening, quality and operations

**Goal:** the product is safe, fast, maintainable, and deployable.

### LMS-053 · Authorization and isolation test matrix

`P0` · `L` · M2 · Depends on: all tenant routes

**Story.** As a team, we want proof that every route is protected.

**Acceptance criteria**

- Pest datasets cover every tenant route × role with expected 200/403/404.
- Cross-tenant access tests exist for every resource (patient, order, sample, result, invoice, payment, report, user).
- The suite runs in CI; failures block merges.

### LMS-054 · Workflow guard tests

`P0` · `M` · M2 · Depends on: LMS-036

**Story.** As a developer, I want invalid transitions to fail loudly.

**Acceptance criteria**

- Domain exceptions for invalid transitions; the UI shows friendly messages.
- Tests: approve unsubmitted result, collect twice, receive uncollected sample, pay a void invoice, report an incomplete order, edit an invoice with payments.
- No silent state corruption.

### LMS-055 · Audit log viewer

`P1` · `M` · M3 · Depends on: LMS-008

**Story.** As a manager, I want to inspect the audit trail.

**Acceptance criteria**

- Filters by user, event, and date; paginated table; read-only.
- Requires `audit.view`; tenant scoped.
- Tests cover filtering, access, and immutability.

### LMS-056 · Performance and indexes

`P1` · `M` · M3 · Depends on: LMS-021, LMS-032, LMS-049

**Story.** As a user, I want lists and dashboards to stay fast as data grows.

**Acceptance criteria**

- Indexes on tenant keys, foreign keys, statuses, and search columns.
- Lists paginated; eager loading everywhere; query-count tests for key pages.
- Index list documented in the migration or a short internal note.
- No page issues more than a small, documented number of queries.

### LMS-057 · UX polish, empty states and accessibility

`P1` · `M` · M4 · Depends on: LMS-005

**Story.** As a user, I want a clear, forgiving interface.

**Acceptance criteria**

- Empty states for every list; skeletons for deferred data; friendly error pages.
- Toasts for success/failure; inline validation with accessible labels and focus states.
- Tables usable on tablet width; keyboard navigation for forms and dialogs.
- Manual checklist signed off; no regressions in the test suite.

### LMS-058 · Deployment, backups and runbook

`P1` · `M` · M4 · Depends on: LMS-039, LMS-053

**Story.** As an operator, I want a reliable staging and production deployment.

**Acceptance criteria**

- Deploy to Laravel Cloud (staging first) with env vars, `storage:link`, queue worker, and health check.
- Database and storage backups scheduled; restore procedure verified once.
- CI runs lint, types, tests, and build; rollback steps documented.
- Smoke test: register, order, collect, result, approve, PDF on the deployed environment.

### LMS-059 · Localization and RTL readiness

`P2` · `L` · M4 · Depends on: LMS-057

**Story.** As an Afghan laboratory, I want the interface in Dari or Pashto.

**Acceptance criteria**

- i18n scaffolding for UI strings; Dari and Pashto translation files (phased).
- RTL layout support; number and date formatting; optional Jalali date display.
- Tests cover locale switching and key screens in RTL.

### LMS-060 · Critical result alerts

`P2` · `M` · M4 · Depends on: LMS-034, LMS-049

**Story.** As a doctor, I want to be alerted to critical results immediately.

**Acceptance criteria**

- Critical flags raise an alert on the doctor dashboard and optionally by email.
- Acknowledge action records user/time and clears the alert.
- Audit entries written; tests cover flag detection, alert, and acknowledgment.

### LMS-073 · Two-factor authentication for privileged accounts

`P1` · `S` · M3 · Depends on: LMS-048

**Story.** As a platform operator, I want two-factor authentication required for accounts with wide access so that one stolen password cannot expose many laboratories.

**Acceptance criteria**

- Platform admins must enable Fortify 2FA before reaching `/admin`.
- A tenant setting lets the owner require 2FA for owner and manager accounts.
- A platform admin can reset a user's 2FA after identity checks; the reset is audited.
- Tests cover enforcement redirects and the reset audit entry.

**Notes.** Fortify 2FA is already installed (§7.2); this story makes it mandatory where the risk is highest.

### LMS-074 · End-to-end workflow test

`P0` · `S` · M1 · Depends on: LMS-026, LMS-036, LMS-039, LMS-061

**Story.** As a team, we want one test that walks the whole Solo workflow so that a broken step is caught before release.

**Acceptance criteria**

- A Pest feature test registers a Solo laboratory, registers a patient, creates an order, records a payment, collects and receives the sample, enters and approves results, and downloads the PDF.
- Each step asserts the order, item, sample, and invoice statuses from §5.2.
- The test runs in CI (LMS-061).
- In M2 it is extended to a Basic tenant to cover separation of duties (R10).

**Notes.** This is the scripted test named in the M1 exit criteria.

---

## 10. Milestones

| Milestone                            | Scope                                                                             | Exit criteria                                                                                                                                                                                                                                          |
| ------------------------------------ | --------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **M0 — Foundation**                  | LMS-001 – LMS-014, 061 – 063                                                      | A new laboratory can register, pick a plan, land in a role-aware shell, brand its profile, and maintain a starter catalog. Demo tenants seeded for every plan.                                                                                         |
| **M1 — Solo MVP**                    | LMS-015 – LMS-017, 019 – 021, 023 – 026, 029 – 036, 038 – 039, 049, 064, 069, 074 | The full workflow runs end to end for a Solo laboratory: patient → order → invoice → payment → sample → result → approval → PDF. A scripted feature test covers the path; an early staging deploy is available (full deployment hardening is LMS-058). |
| **M2 — Multi-user plans**            | LMS-037, 041 – 043, 045, 053 – 054, 066 – 067, 072                                | Basic, Standard, and Professional tenants can add users within seats, roles gate navigation and actions, approvals respect separation of duties, and the authorization/isolation matrix is green.                                                      |
| **M3 — Insights and administration** | LMS-046, 048, 050 – 051, 055 – 056, 068, 073                                      | Financial and performance reports reconcile with fixtures; platform admin can manage tenants and plans (including plan changes); audit viewer is live; key pages meet query budgets.                                                                   |
| **M4 — Polish and growth**           | LMS-018, 022, 027 – 028, 040, 044, 047, 052, 057 – 060, 065, 070 – 071            | P1 operational features, localization groundwork, critical alerts, exports, deployment/backups, and UX polish are complete.                                                                                                                            |

**Suggested build order inside M0/M1**

1. CI pipeline, then tenancy, permissions, plans (LMS-061, LMS-001 – 003).
2. Numbering, money, audit (LMS-006 – 008).
3. Laboratory profile, categories, catalog, components, range checks, starter catalog (LMS-010 – 014, LMS-063).
4. Onboarding, role-aware shell, translatable strings, demo seeders (LMS-004, LMS-005, LMS-062, LMS-009).
5. Patients and order creation, with age snapshot (LMS-015 – 021, LMS-064).
6. Invoice, discount, payments (LMS-024 – 026).
7. Samples and result entry (LMS-029 – 034).
8. PDF engine check, then review, approval, report, PDF (LMS-069, LMS-035 – 039).
9. Role dashboards and the end-to-end test (LMS-049, LMS-074, LMS-053 basics).

---

## 11. Cross-cutting requirements

| Area               | Requirement                                                                                                                                            |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Security           | Policies on every model; `tenant_id` never from input; rate-limited auth; Fortify 2FA available; active-user middleware; secure cookies in production. |
| Data isolation     | Global tenant scope + route binding + test matrix. Platform-admin bypass is explicit and tested.                                                       |
| Auditability       | Approvals, amendments, discounts, voids, payments, price changes, user/role changes, plan changes, report prints.                                      |
| Performance        | Pagination everywhere; eager loading; indexes on tenant/status/date/search columns; dashboard counters cached or deferred.                             |
| Reliability        | Transactions for order/invoice/payment/result flows; row locks for numbering and payments; backups for DB and storage.                                 |
| UX                 | Keyboard-friendly result entry; tablet-width layouts; print CSS for reports and labels; empty/loading/error states; toasts.                            |
| Accessibility      | Labels tied to inputs, focus rings, dialog focus traps, sufficient contrast, semantic headings.                                                        |
| Privacy            | Clinical data never exposed cross-tenant; no public report URLs; report access requires authentication and permission.                                 |
| Maintainability    | Actions + Form Requests + enums; no god controllers; no repository layer; tests per behavior.                                                          |
| Observability      | Application logs for domain failures; error tracking (Sentry or Laravel Cloud logs) before production; health endpoint.                                |
| Backup / retention | Nightly DB backup; storage backup for logos/reports; retention policy confirmed with the business (not less than 1 year).                              |
| Localization       | English v1; strings externalized enough to add Dari/Pashto without rewriting pages (P2).                                                               |

---

## 12. Open decisions

Recommended defaults are already assumed throughout this backlog. Confirm or change before M0 starts.

| #   | Decision                     | Default in this backlog                                                                | Why it matters                                                                                                                |
| --- | ---------------------------- | -------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| 1   | Tenancy model                | Single database, shared schema, `tenant_id` row scope                                  | Simplest to operate; strong tests; no subdomain work. Alternative: database-per-tenant (heavier ops) or subdomain-per-tenant. |
| 2   | Who approves results         | Doctor and Lab (as lab doctor); self-approval blocked on multi-user plans; Solo exempt | Matches the four-role model; strict separation without adding a fifth role. Alternative: only Doctor approves.                |
| 3   | PDF and barcode packages     | `barryvdh/laravel-dompdf` + `picqer/php-barcode-generator`                             | Pure PHP, no headless Chrome; requires dependency approval. Fallback: browser print view, no server PDF.                      |
| 4   | Money storage                | Integer minor units (pul) with AFN formatting                                          | Exact arithmetic for discounts and partial payments. Alternative: `decimal(12,2)`.                                            |
| 5   | Plan prices and billing      | Prices TBD; no online subscription billing in v1; platform admin manages plans         | The product spec defines tiers, not prices or a payment gateway.                                                              |
| 6   | Plan changes                 | Platform admin applies changes; self-service flag off                                  | Prevents free tier switching before billing exists.                                                                           |
| 7   | Registration model           | Public self-service sign-up with plan and role selection                               | Fast onboarding for small labs. Alternative: invite-only, platform-admin-created tenants.                                     |
| 8   | Trial period                 | None in v1; optional manual expiry date                                                | Avoids billing logic before a gateway exists.                                                                                 |
| 9   | Patient age                  | Age in years required; date of birth optional                                          | Matches the requested form while keeping future age-based ranges possible.                                                    |
| 10  | External referring doctors   | Internal doctor users only in v1; free-text referrer added as P1 if needed             | Keeps the doctor selector clean.                                                                                              |
| 11  | Language                     | English UI v1; Dari/Pashto + RTL in P2                                                 | Ship sooner; structure strings for later translation.                                                                         |
| 12  | Sample collection vs payment | No hard block; lab work can start before payment                                       | Real labs handle emergencies; a tenant setting can enforce prepayment later.                                                  |
| 13  | Report archive               | Private PDF copy on completion (P1)                                                    | Supports reprints and disputes; small storage cost.                                                                           |
| 14  | Lab numeric values           | `decimal(12,4)` for values and bounds                                                  | Covers common lab precision without floats.                                                                                   |

---

## 13. Out of scope for v1

- Online subscription billing / payment gateway for plans.
- Analyzer/machine interfaces (ASTM, HL7) and instrument integration.
- Inventory, reagents, consumables, and stock alerts.
- Appointment scheduling, queue management, and patient portal.
- Insurance, claims, corporate billing, and credit accounts.
- Multi-branch laboratories and inter-branch transfers.
- SMS/WhatsApp notifications (critical alerts by email are P2).
- Microbiology culture workflows with multi-day incubation steps.
- Quality control, calibration, and accreditation modules.
- Accounting ledger, payroll, and expenses.
- Public API, mobile app, and FHIR/HL7 interoperability.
- Data migration from existing laboratory software (a separate project).

---

## 14. Appendix — route map

```
Public
  /                          welcome + plan overview
  /register                  create laboratory account
  /login, /forgot-password   Fortify

Tenant (auth, active, tenant)
  /dashboard                 role dashboard
  /patients                  directory
  /patients/create
  /patients/{patient}
  /orders                    list + filters
  /orders/create
  /orders/{order}            detail + timeline
  /orders/{order}/invoice
  /orders/{order}/invoice/payments
  /orders/{order}/report
  /orders/{order}/report/pdf
  /samples                   collection worklist
  /samples/receive           lab reception worklist
  /samples/{sample}/label    barcode label print
  /lab/worklist              result entry worklist
  /lab/results/{orderItem}   result entry form
  /reviews                   review queue
  /reviews/{orderItem}       review + approve/reject
  /team                      team directory (users.manage)
  /team/create
  /settings/lab              laboratory profile
  /settings/profile          account profile
  /settings/security         password + 2FA
  /plan                      plan and usage

Platform admin (auth, platform_admin)
  /admin/tenants
  /admin/tenants/{tenant}
  /admin/plans
```

Route names follow the existing app convention and are consumed through Wayfinder helpers; the map above is conceptual, not a naming contract.
