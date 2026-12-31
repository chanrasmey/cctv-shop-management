# CCTV Shop ERP
## Changelog

All notable changes to this project will be documented in this file.

The format follows a milestone-based approach.

---

# Version v1.0.0
## Production Release Consolidation & Quality Verification

Date

2026-12-31

Status

Completed - ready for deployment

### Added

- **Stock Adjustments (Issue #003):** Added `stock_adjustments` table/model, `StockAdjustmentService`, `StockAdjustmentController`, request validation, views, and feature tests (`tests/Feature/StockAdjustmentTest.php`).
- **Cancel Sale Flow (Issue #006):** Added `SaleService::cancel()` and `SalesController::cancel()` with row locking, stock reversal for completed sales, and protection against cancelling sales with active sales returns.
- **Access Control Rollout (Issue #008):** Enforced Spatie `permission:` middleware across all business, report, inventory, and administration routes (`tests/Feature/AccessControlRolloutTest.php`).
- **Backup & Restore (Milestone 11):** Added `BackupService`, `BackupController`, Artisan backup/restore commands, UI under Company Settings, and tests (`tests/Feature/BackupRestoreTest.php`).
- **Windows Desktop Installer:** Added Inno Setup installer scripts and build pipeline (`installer/build-installer.ps1`) producing `dist/CCTV-Shop-ERP-Setup.exe`.
- **Customer Tax Number & Purchase Auto Product Creation:** Added optional `tax_number` on customers (`tests/Feature/CustomerTaxNumberTest.php`) and automatic new-product creation during purchases (`tests/Feature/PurchaseAutoProductCreationTest.php`).

### Fixed

- **End-date filtering bug in reports:** Replaced `whereBetween` with `whereDate(..., '>=', ...)->whereDate(..., '<=', ...)` in `ServiceReportController` and `PurchaseReturn::scopeBetween()` so records dated on `$dateTo` (e.g. month-end `2026-12-31`) are not excluded on SQLite.
- **Static analysis & formatting:** Resolved all PHPStan level 7 errors across services, reports, exports, models, and controllers (0 errors). Formatted all modified PHP files with Laravel Pint.
- **Dead-code cleanup (Issue #005):** Removed duplicate `App\Services\Inventory\SaleService`/`SalesReturnService`, unused AdminLTE auth override, and unrouted starter-kit settings files (`app/Concerns/ProfileValidationRules.php`, `routes/settings.php`, `resources/views/pages/settings/`).

### Verified

- `vendor/bin/pint --parallel --test`: passed.
- `vendor/bin/phpstan analyse` (level 7): 0 errors.
- `php artisan test --compact`: 222 tests passing.

---

# Version v0.9.19
## Installation & Services Complete: Maintenance + Service Reports

Date

2026-09-19

Status

Completed - all 7 of 7 Installation & Services sub-modules now done

### Added - Maintenance

- `maintenance_schedules` table: a recurring maintenance plan
  (Monthly/Quarterly/Semi-Annually/Annually) with a `next_due_date`
  that auto-advances each time a visit is logged. Optionally links to
  an `InstallationJob` and assigns a default `Technician`, both
  nullable.
- `maintenance_visits` table: a proper history record of every
  logged visit (date, technician who actually attended, notes) -
  deliberately separate from a single mutable "last visit" field so
  Service Reports has real records to aggregate, not just the most
  recent one.
- `MaintenanceSchedule` model with status helpers (`isActive()`,
  `isPaused()`, `isCancelled()`, `isEditable()`, `isOverdue()`) and
  `scopeDue()` for schedules past their due date. `MaintenanceVisit`
  model for the history relation. Added the inverse
  `InstallationJob::maintenanceSchedules()` relation and
  `Technician::installationJobs()` (needed for the Service Reports
  workload table).
- `MaintenanceScheduleService`: create/update, `logVisit()` (records
  the visit and advances `next_due_date` by the schedule's frequency
  in one transaction), `pause()`/`resume()`/`cancel()`. Deleting is
  blocked once any visit has been logged (cancel instead, to keep
  the history) - unlike every other module in this section, a
  schedule is protected by its *history* existing, not just by its
  status.
- `MaintenanceScheduleController` (index/create/store/show/edit/
  update/destroy) plus `log-visit`/`pause`/`resume`/`cancel` actions.
- Full view set: index (filters including a due-only toggle, plus
  summary stats: Active/Due Now/Paused counts), create (supports
  pre-filling from a completed installation job via
  `?installation_job_id=`), edit, show (with the log-visit form
  inline, full visit history table, and pause/resume/cancel
  buttons).
- Added a "Schedule Maintenance" button on the Installation Job
  detail page, shown only once a job is Completed - same pattern as
  the "Raise Service Ticket" button added alongside it.

### Added - Service Reports

- `ServiceReportController`: a read-only aggregation dashboard across
  Quotations, Installation Jobs, Service Tickets, and Maintenance
  visits, filtered by a date range (defaults to the current month).
  No CRUD - this module only reads and summarizes data the other six
  sub-modules already produce.
- Quotation stats include a conversion rate (Accepted / (Accepted +
  Rejected) among quotations that reached a decision in range) and
  both total and accepted quoted value.
- A technician workload table (jobs scheduled per technician in
  range) and recent-activity tables (last 10 completed jobs, last 10
  tickets) for a quick operational snapshot.

### Changed

- Added `maintenance-schedules.*` to the permission catalog and
  wired the "Maintenance" and "Service Reports" sidebar links
  (previously `#` placeholders) to their real routes. This closes
  out the entire "INSTALLATION & SERVICES" sidebar section - every
  item now links somewhere real.

### Verified

- Added `tests/Feature/MaintenanceScheduleTest.php` (12 tests):
  standalone and job-originated schedule creation, the "Schedule
  Maintenance" button's visibility tied to job status, logging a
  visit correctly advancing `next_due_date` by the exact frequency
  interval (verified against real dates, not just "didn't error"),
  logging multiple visits accumulating history correctly, a visit
  being blocked on a Paused schedule, pause/resume, delete being
  blocked once a visit exists (but cancel still allowed), the
  due-only filter and overdue detection, and search/filtering.
- Added `tests/Feature/ServiceReportTest.php` (3 tests): the report
  loads with no data, correctly aggregates real records across all
  four modules within a date range (including a verified 50%
  conversion rate from one accepted + one rejected quotation), and
  correctly excludes records outside the selected range.
- Full suite: 188 tests passing (173 prior + 15 new), zero
  regressions.

---

# Version v0.9.17
## Service Tickets Module (Installation & Services)

Date

2026-09-17

Status

Completed (5 of 7 Installation & Services sub-modules now done)

### Added

- `service_tickets` table: post-installation support/repair requests.
  Optionally links back to the originating `InstallationJob`
  (`installation_job_id`, nullable - a ticket can also be raised for
  something with no tracked prior job), assigns a `Technician`
  (nullable), and tracks `priority` (Low/Medium/High/Urgent)
  separately from `status`.
- `ServiceTicket` model with status helpers (`isOpen()`,
  `isInProgress()`, `isResolved()`, `isClosed()`, `isEditable()`)
  and relations to `customer`, `technician`, `installationJob`,
  `creator`.
- Added the inverse `InstallationJob::serviceTickets()` relation.
- `ServiceTicketService`: create/update/delete plus a status workflow
  - `start()` (Open -> In Progress), `resolve()` (-> Resolved,
  stamping `resolved_date` and accepting resolution notes),
  `close()` (Resolved -> Closed), and `reopen()` (Resolved or Closed
  -> Open, clearing `resolved_date` - the issue recurred or wasn't
  actually fixed). Unlike Quotations/Jobs, a ticket stays editable
  through Resolved; only Closed locks it, and even then it can be
  reopened rather than being permanently stuck.
- `ServiceTicketController` (index/create/store/show/edit/update/
  destroy) plus `start`/`resolve`/`close`/`reopen` actions.
- Full view set: index (filters + summary stats: Open/In Progress/
  Resolved/Urgent counts), create (supports both standalone creation
  and pre-filling from a related installation job via
  `?installation_job_id=`), edit, show (with status workflow buttons,
  a resolution-notes field inline with the Resolve action, and a
  link back to the related job, if any).
- Added a "Raise Service Ticket" button on the Installation Job
  detail page, shown only once a job is Completed (matching the
  real-world flow: a support issue gets reported after the install is
  done, not before).
- Added `service-tickets.*` to the permission catalog and wired the
  "Service Tickets" sidebar link (previously a `#` placeholder) to
  the real route.

### Verified

- Added `tests/Feature/ServiceTicketTest.php` (10 tests): standalone
  ticket creation, creating a ticket from a completed job (including
  that the create page correctly pre-fills the customer), the
  "Raise Service Ticket" button correctly appearing only once a job
  is Completed, the full Open -> In Progress -> Resolved -> Closed
  workflow, reopening a Resolved ticket (and that it clears
  `resolved_date`), edit/delete correctly blocked once Closed (but
  reopen still allowed), invalid status transitions correctly
  rejected, and search/filtering by status/priority/technician.
- Full suite: 173 tests passing (163 prior + 10 new), zero
  regressions.

---

# Version v0.9.16
## Installation Jobs Module (Installation & Services)

Date

2026-09-16

Status

Completed (4 of 7 Installation & Services sub-modules now done)

### Added

- `installation_jobs` table: scheduling/tracking entity for physical
  installation work. Optionally links to an accepted `Quotation`
  (`quotation_id`, nullable - ad-hoc/warranty jobs need no prior
  quote), assigns a `Technician` (nullable - can stay unassigned
  until scheduled), and tracks scheduled date/time, address,
  description, and a `completed_date` set automatically when the job
  is marked Completed.
- `InstallationJob` model with status helpers (`isScheduled()`,
  `isInProgress()`, `isCompleted()`, `isCancelled()`, `isEditable()`)
  and relations to `customer`, `technician`, `quotation`, `creator`.
- Added the inverse `Quotation::installationJobs()` relation.
- `InstallationJobService`: create/update/delete, technician
  (re)assignment, and a status workflow - `start()` (Scheduled ->
  In Progress), `complete()` (-> Completed, stamping
  `completed_date`), `cancel()`. Creating a job from a quotation
  validates the quotation is actually Accepted first. Editing/
  deleting are blocked once a job is Completed or Cancelled.
- `InstallationJobController` (index/create/store/show/edit/update/
  destroy) plus `start`/`complete`/`cancel` actions.
- Full view set: index (filters + summary stats: Scheduled/In
  Progress/Completed/Unassigned counts), create (supports both
  standalone creation and pre-filling from an accepted quotation via
  `?quotation_id=`), edit, show (with status workflow buttons and a
  link back to the originating quotation, if any).
- Added a "Convert to Installation Job" button on the Quotation
  detail page, shown only when the quotation is Accepted and no job
  has been created from it yet; once one exists, the button is
  replaced with a link straight to that job.
- Added `installation-jobs.*` to the permission catalog and wired
  the "Installation Jobs" sidebar link (previously a `#` placeholder)
  to the real route.

### Verified

- Added `tests/Feature/InstallationJobTest.php` (11 tests): standalone
  job creation, creating a job from an accepted quotation (including
  that the create page correctly pre-fills the customer), rejecting
  a job created from a non-Accepted quotation, the Quotation show
  page's convert-button/existing-job-link logic, the full Scheduled
  -> In Progress -> Completed workflow, edit/cancel/delete correctly
  blocked once Completed, direct cancellation from Scheduled,
  technician assignment and reassignment, and search/filtering.
- Full suite: 163 tests passing (152 prior + 11 new), zero
  regressions.

---

# Version v0.9.15
## Quotations Module (Installation & Services)

Date

2026-09-12

Status

Completed (3 of 7 Installation & Services sub-modules now done)

### Added

- `quotations` and `quotation_details` tables. A quotation line item
  references either a Product (hardware) or a Service (labor via the
  Service Catalog), never both - `item_type` disambiguates which.
  Each line snapshots its description at quote time so the document
  still reads correctly even if the underlying product/service is
  later renamed or deleted.
- `Quotation` / `QuotationDetail` models, with status helpers
  (`isDraft()`, `isSent()`, `isAccepted()`, `isRejected()`,
  `isExpired()`, `isEditable()`).
- `QuotationService`: create/update/delete plus a status workflow -
  `send()` (Draft -> Sent) and `decide()` (Sent -> Accepted/Rejected).
  Server-side totals recalculation never trusts client-submitted
  subtotal/grand_total values, matching the convention already
  established in `SaleService`. Editing and deleting are blocked once
  a quotation is no longer Draft or Sent.
- `QuotationController` (index/create/store/show/edit/update/destroy)
  plus `send`/`accept`/`reject`/`print` actions.
- Full view set: index (with filters and summary stats), create/edit
  (dynamic product-or-service line items with live total calculation
  in vanilla JS - no select2 dependency), show (with status action
  buttons), print (single-record document, following the same
  pattern already established for Purchase/Sales Returns).
- Added `quotations.*` to the permission catalog and wired the
  "Quotations" sidebar link (previously a `#` placeholder) to the
  real route.

### Verified

- Added `tests/Feature/QuotationTest.php` (12 tests): create with
  mixed product/service items, validation (requires at least one
  item, product lines require `product_id`, service lines require
  `service_id`), full CRUD, the complete Draft -> Sent -> Accepted
  workflow, editing/deleting correctly blocked once decided, and
  search/filtering.
- Full suite: 152 tests passing (140 prior + 12 new), zero
  regressions.

---

# Version v0.9.14
## Sales Return: Sidebar, Empty Items Table, and Stock Not Updating - Actually Fixed

Date

2026-09-11

Status

Completed

### Fixed

Reported as three symptoms together (sidebar rendering broken,
Return Items table empty after picking a Sale, stock not increasing
on save). Root-caused to two independent, compounding bugs - see
Known Issues #016 for full detail:

- `sales_returns/create.blade.php` never closed its `@section('content')`
  before starting `@section('js')`, corrupting the page's layout
  state (the visible sidebar bug) and unreliably preventing the
  hidden per-sale JSON data from rendering into the DOM (the empty
  Return Items table - with nothing loaded, there was nothing to
  submit, so stock could never have updated). Fixed by adding the
  missing `@stop`.
- Independently, `StoreSalesReturnRequest` validated
  `qty` against `sale_detail_id` using Laravel's `same:` rule, which
  checks strict array value equality, not count. Since quantities
  and database IDs essentially never coincide, this failed on
  virtually every real submission. Fixed with a proper count-match
  validation closure.

### Verified

- Confirmed the rendered create page now has exactly one `<!DOCTYPE>`
  / one sidebar, and the hidden sale-item JSON reliably appears in
  the DOM.
- Added a stock-increase test using a realistic (non-coincidental)
  qty/ID pairing - the exact case the old validation rule would
  reject.
- Added a multi-line-item return test (two products, two quantities,
  neither matching its detail ID) confirming both products' stock
  update correctly.
- Full suite: 140 tests passing, zero regressions.

---

# Version v0.9.13
## Sales Return Quantity Stepper Fix

Date

2026-09-10

Status

Completed

### Fixed

- The Return Qty input on the Sales Return create page used
  `step="0.01"`, so the native spinner arrows moved the value by
  0.01 per click instead of whole units. Changed to `step="1"`,
  matching the convention already established on the Sale creation
  form. See Known Issues #015.

### Verified

- Added `tests/Feature/SalesReturnQtyStepTest.php`.
- Full suite: 134 tests passing, zero regressions.

---

# Version v0.9.12
## Sales Return Creation & Cancellation - Actually Fixed

Date

2026-09-09

Status

Completed

### Fixed

Reported as "search finds nothing" on the Sales Returns page. The
real cause was that a Sales Return could never be created through
the UI at all, plus three further bugs found while fixing that and
verifying the fix end-to-end. See Known Issues #014 for full detail.
Summary:

- `StoreSalesReturnRequest` never validated `sale_id`, so it was
  silently stripped before reaching the service layer - every
  submission failed with "Please select a Sale" regardless of what
  was picked. Fixed by adding it to the validation rules.
- The transactional Sales Returns list's search form submitted to
  the Sales Return *Report* page instead of back to itself. Rebuilt
  the page: correct form action, removed a dependency on a
  `$filters` variable the controller never passed, added a keyword
  search box (backend already supported it, no UI existed), fixed a
  `grand_total` phantom-field reference to the real `subtotal`
  column, and added a working Action column (View/Print/Cancel) plus
  a "New Return" button - none of which existed before.
- Fixed two `customer_name` phantom-column references (real column:
  `name`) in `sales_returns/create.blade.php` and `show.blade.php`.
- Fixed the Cancel action, which was also completely broken: it used
  an invalid `movement_type` value that violates a database CHECK
  constraint. Every cancel attempt would have thrown a database
  error. Fixed to match the same working convention already used by
  Purchase Returns.

### Verified

- Added `tests/Feature/SalesReturnFullJourneyTest.php`: walks the
  complete real journey end-to-end (create sale -> load create page
  -> submit return -> appears on list -> keyword search finds it ->
  return-number search finds it -> cancel succeeds), 16 assertions.
- Full suite: 134 tests passing, zero regressions.

---

# Version v0.9.11
## Sales Return & Purchase Return Reports - Built and Fixed

Date

2026-09-08

Status

Completed

### Corrected

- A previous Known Issues entry (#013) incorrectly claimed the Sales
  Return Report was "unreachable" because no route pointed to it.
  That check only looked at `routes/web.php`; the actual route is
  registered in the separate `routes/reports.php` file. The page was
  fully reachable and genuinely broken - confirmed directly when it
  was hit in production. Corrected the record and investigated
  properly this time.

### Added

- `resources/views/reports/sales_returns/index.blade.php`,
  `print.blade.php`, and `pdf.blade.php` - none of these existed at
  all despite the controller referencing them. Built mirroring the
  Purchase Return Report's (also fixed, see below) structure.
- Both "Sales Return Report" and "Purchase Return Report" added to
  the sidebar under REPORTS - neither had a menu entry before,
  meaning the only way to reach either page was guessing the URL.

### Fixed

- `SalesReturnReportService::summary()` and
  `PurchaseReturnReportService::summary()` both referenced
  `grand_total` / `refund_amount` fields that don't exist on either
  model (only `subtotal` does). Collection sums over a missing
  attribute silently return 0 instead of erroring, so this produced
  "$0.00" on every stat card rather than a visible crash - which is
  exactly why the Purchase Return Report's bad data went unnoticed
  even though the page itself "worked". `discount`/`tax` are now
  explicit `0` (accurate - neither is tracked at the return level)
  instead of accidental zeros from broken column references, and
  `grand_total`/`refund` now correctly equal the real `subtotal`.
- Same `grand_total` bug fixed in both
  `App\Exports\SalesReturnReportExport` and
  `App\Exports\PurchaseReturnReportExport`.
- `PurchaseReturnReportController::excel()` called
  `(new PurchaseReturnReportExport())->export(...)` - a method that
  doesn't exist on that class. Fixed to use the class's real API:
  `new PurchaseReturnReportExport($filters))->download($filename)`.
  The Purchase Return Excel export had never worked at all before
  this fix.
- `PurchaseReturnReportExport::buildSpreadsheet()` built its report
  into a worksheet variable (`$sheet`) but never captured the parent
  `Spreadsheet` object, then tried to `return $spreadsheet` -
  undefined variable, fatal error on every attempt regardless of the
  method-name fix above.

### Verified

- Added `tests/Feature/ReturnReportsTest.php` (4 tests): index,
  print, PDF, and Excel export all render successfully for both
  report types against real seeded data, plus dedicated assertions
  that summary calculations produce correct non-zero values rather
  than just "doesn't crash".
- Full suite: 134 tests passing (130 prior + 4 new), zero
  regressions.

---

# Version v0.9.10
## Purchase Returns & Sales Returns - Real Bug Fixes

Date

2026-09-07

Status

Completed

### Fixed

Wiring the "Purchase Returns" and "Sales Returns" sidebar links
(previously dead `#` placeholders, despite working routes already
existing) immediately surfaced 7 real, previously-undiscovered bugs
that had never been exercised because nobody could reach these pages
before. See Known Issues #012 for full technical detail. Summary:

- `PurchaseReturnController` referenced view files with hyphens
  (`purchase-returns.*`) that don't exist; the real folder uses
  underscores (`purchase_returns`). Fixed in the controller (4
  places) and in `create.blade.php`'s own `@include` calls (4
  places).
- `purchase_returns/print.blade.php` called a non-existent
  `settings()` helper function - replaced with the correct `$company`
  accessor pattern used everywhere else in the app.
- `SalesReturnController::index()` referenced a `customer_name`
  column that doesn't exist (real column: `name`) in 3 places. This
  one is notable: SQLite tolerated it silently during automated
  testing, but it would throw immediately on the person's actual
  MySQL database. Fixed, and documented as a testing-methodology
  note in Known Issues #012.
- `SalesReturnController::index()` didn't pass the `$returns` or
  `$summary` variables that `sales_returns/index.blade.php` actually
  needs (it passed `$salesReturns` instead, and never computed
  `$summary` at all). Fixed.
- `sales_returns/print.blade.php` was fundamentally the wrong content
  for its route - a multi-record filtered report template wired to a
  single-record print URL, referencing a `grand_total` field that
  doesn't even exist on the model. Rebuilt as a proper single-record
  receipt, mirroring the (also fixed, this session) working
  `purchase_returns/print.blade.php`.

### Discovered, not fixed (out of scope, documented)

- `SalesReturnReportController` renders two view files that don't
  exist at all (`reports/sales_returns/index.blade.php` and
  `print.blade.php`). Currently unreachable - no route or menu entry
  points to it - so not an active bug. See Known Issue #013;
  deferred to the Reports Expansion milestone.

### Verified

- Added `tests/Feature/PurchaseReturnsPageTest.php` and
  `tests/Feature/SalesReturnsPageTest.php` (4 tests total),
  exercising every action (index/create/show/print) against real
  seeded data, plus every filter combination on the Sales Returns
  index page.
- Full suite: 130 tests passing (127 prior + 3 net new), zero
  regressions.

---

# Version v0.9.9
## Installation & Services Foundation

Date

2026-09-05

Status

Completed (2 of 7 sub-modules)

### Added

- **Service Catalog** module: `services` table (code, name,
  description, category, price, estimated duration, status),
  `Service` model, `ServiceController` (full CRUD, following the
  existing master-data controller pattern), and index/create/edit
  views.
- **Technicians** module: `technicians` table (code, name, phone,
  email, specialization, optional `user_id` link, status),
  `Technician` model, `TechnicianController` (full CRUD), and
  index/create/edit views. The optional link to a `User` account
  uses `nullOnDelete()`, so deleting a linked user account cleanly
  unlinks the technician record rather than deleting or orphaning it.
- New "INSTALLATION & SERVICES" sidebar section with all 7 planned
  sub-modules listed - Service Catalog and Technicians link to real
  pages; Quotations, Installation Jobs, Service Tickets, Maintenance,
  and Service Reports are placeholder links (`#`) until built,
  consistent with how Purchase Returns/Sales Returns are already
  shown elsewhere in this menu.
- Extended `RolesAndPermissionsSeeder`'s permission catalog with
  `services.*` and `technicians.*` (view/create/edit/delete). Admin
  and Manager roles get these automatically; Cashier does not.
- Added Milestones 8-11 to `05_ROADMAP.md` documenting this as a
  scope addition beyond the original v1.0 plan (Installation &
  Services, Finance, Reports Expansion, Settings Additions).

### Note

- These two new modules are **not** permission-gated beyond plain
  `auth`, consistent with how every other master-data module
  (Categories, Brands, Products, etc.) currently works - see Known
  Issue #008, which already tracks that only Users/Roles/Settings
  have granular permission checks today.

### Verified

- Added `tests/Feature/InstallationServicesFoundationTest.php` (17
  tests): CRUD for both modules, uniqueness validation, search,
  the technician-user link and its `nullOnDelete` unlink behaviour,
  and both create/edit views rendering without error.
- Confirmed via test that the new sidebar section and both real menu
  links render correctly.
- Full suite: 127 tests passing (110 prior + 17 new), zero
  regressions.

---

# Version v0.9.8
## Symlink-Independent File Serving

Date

2026-09-03

Status

Completed

### Fixed

- Company logo, favicon, and product images all depended on the
  `public/storage` symlink one way or another, in 14 different files
  across the app (sidebar brand, dashboard, product pages, and
  report print/PDF views). That symlink is easy to lose - never
  created on a fresh clone, blocked by Windows permissions unless
  elevated or Developer Mode is on, or lost during a plain file copy
  - and every prior attempt to fix "the logo isn't showing" only
  fixed one spot at a time because the underlying pattern was
  scattered rather than centralized. See Known Issues #010 for full
  detail.
- Also found and fixed a second, unrelated bug while auditing these
  files: several browser-rendered report "print" views were using a
  raw server filesystem path as an `<img src>`, which cannot work in
  a browser under any circumstances, symlink or not.

### Added

- `PublicStorageAssetController` + `/files/{path}` route: serves any
  file from the `public` storage disk directly via
  `Storage::disk('public')->response()`, with directory-traversal
  protection. Works identically on any OS, with zero dependency on
  the symlink.
- `CompanySetting::logo_path` / `favicon_path` accessors: real
  filesystem paths (via `storage_path()`, not the symlinked
  `public_path()`) for dompdf-based PDF generation specifically,
  which needs actual file paths rather than URLs.

### Changed

- `CompanySetting::logo_url` / `favicon_url` and `Product::image_url`
  now route through `/files/{path}` instead of
  `asset('storage/'.$path)`.
- All 6 report "print" views (browser-rendered) now use `logo_url`;
  all 6 report/return "pdf" views (dompdf-rendered) now use the new
  `logo_path`.

### Verified

- Added `tests/Feature/PublicStorageAssetTest.php` (9 tests) plus a
  standalone end-to-end confirmation that the dashboard renders an
  uploaded logo through the new route with no trace of the old
  pattern.
- Full suite: 110 tests passing (101 prior + 9 new), zero
  regressions.

### Clarified (not a bug)

- The login page does not and was never designed to show the
  company logo - it uses a static Laravel starter-kit SVG via
  `<x-guest-layout>`, unrelated to `$company`. Confirmed
  `vendor/adminlte/auth/auth-page.blade.php` (which does reference
  `$company->logo_url`) is dead code never reached by the actual
  login route. See Known Issues #010.

---

# Version v0.9.7
## Dashboard Stat Tile Redesign

Date

2026-09-02

Status

Completed

### Fixed

- The five operational-stat cards (Products, Categories, Brands,
  Customers, Suppliers) used AdminLTE's `small-box` component sized
  at `col-lg-2`/`col-lg-3`, which was too narrow for labels like
  "Categories" - the icon overlapped the text and cut it off
  mid-word ("Categori").

### Changed

- Replaced the five `small-box` components with a custom `.stat-tile`
  flexbox design: icon in a circular badge on the left, number and
  label stacked on the right, gradient backgrounds per stat, and a
  subtle hover lift. Labels wrap normally instead of being clipped.
- Uses `col-6 col-md-4 col-lg` (5 equal-width flex columns on
  desktop, 3 on tablet, 2 on mobile) instead of the old mismatched
  2/2/2/3/3 column split, so it also lays out cleanly at narrow
  widths instead of just being a fixed desktop layout.

### Verified

- Rendered the real compiled output (not just the source) into a
  standalone HTML page with the actual generated markup/CSS and
  captured screenshots at both desktop (1400px) and mobile (500px)
  widths to visually confirm no label truncation and clean wrapping.
- Added `tests/Feature/DashboardStatTileTest.php` asserting the
  dashboard renders successfully and all five full label texts are
  present.
- Full suite: 101 tests passing (100 prior + 1 new), zero
  regressions.

---

# Version v0.9.6
## Lockout Protection Hardening

Date

2026-09-01

Status

Completed

### Fixed

- The self-deactivation guard in `UserController::update()` only
  stopped an account from deactivating *itself*. It never stopped a
  *different* account from deactivating someone else's account, even
  if that target was the only active Admin - leading to a total
  lockout with no active Admin left to reverse it. This is what
  happened in the field: an account ended up with `is_active = false`
  and could no longer log in, with nobody able to reach the Users
  page to fix it.
- The existing "last remaining Admin" checks (on role removal and on
  delete) counted *all* users with the Admin role, including ones
  already deactivated. An already-inactive Admin provides no real
  safety net, so these now count only *active* Admins
  (`activeAdminCount()`).
- Added the equivalent deactivation guard: an account cannot be
  deactivated by anyone if doing so would leave zero active Admins.

### Added

- `php artisan user:activate {email}` console command: immediate,
  UI-independent recovery for an account that got deactivated,
  mirroring `user:promote`. Documented in `08_DEPLOYMENT.md` as the
  direct fix for a "This account has been deactivated" login error.

### Verified

- Added `tests/Feature/UserLockoutProtectionTest.php` (6 tests):
  `user:activate` command (success, no-op, unknown email), blocking
  deactivation of the last active admin even via a non-Admin-named
  role with `users.manage` permission, allowing deactivation when
  another active admin remains, and confirming an already-inactive
  Admin doesn't count toward the safety net.
- Full suite: 100 tests passing (94 prior + 6 new), zero
  regressions.

---

# Version v0.9.5
## User Bootstrap Command

Date

2026-08-31

Status

Completed

### Added

- `php artisan user:promote {email} {--role=Admin}` console command:
  assigns a role to a user by email directly from the command line,
  independent of the web UI. This solves the chicken-and-egg problem
  where an account has no role assigned (so it cannot see the
  Users/Roles pages to fix itself) and gives a guaranteed recovery
  path regardless of seeder timing or whether the account existed
  before `RolesAndPermissionsSeeder` was first run.
- Documented in `08_DEPLOYMENT.md` as the fallback fix if re-running
  the seeder doesn't resolve a missing Users/Roles sidebar entry.

### Verified

- Added `tests/Feature/PromoteUserCommandTest.php` (5 tests):
  successful promotion, custom `--role`, clear failure for an
  unknown email, clear failure when the target role doesn't exist
  yet, and that a promoted user sees the Users/Roles menu on their
  next request.
- Full suite: 94 tests passing (89 prior + 5 new), zero regressions.

### Investigated (not a bug)

- While testing, a sequence of "request → CLI promote → request"
  within a single Pest test method appeared to show the menu not
  updating after promotion. Traced this to Laravel's HTTP test
  helpers reusing one already-booted app container across multiple
  `$this->get()` calls in the same test - this does not reflect real
  deployment, where every PHP-FPM request boots the framework fully
  fresh and reads current data from the database. Confirmed via a
  standalone reproduction that a promoted user's permissions and
  rendered menu are correct on the very next real request. Adjusted
  the test to avoid the misleading chained-request pattern.

---

# Version v0.9.4
## Company Settings Fix

Date

2026-08-30

Status

Completed (Pending Final Validation)

### Fixed

- Company Settings form was missing six fields
  (`invoice_prefix`, `purchase_prefix`, `quotation_prefix`,
  `currency`, `currency_symbol`, `timezone`) that the controller
  required on every save. Every submission silently failed
  validation and nothing was ever saved - not company info, not the
  logo, nothing - because the whole request was rejected before
  reaching the update logic, and the page had no error display to
  reveal this. See Known Issues #009 for full detail.
- Also added `telegram`, `facebook`, `tax_number`,
  `business_registration`, `invoice_footer`, `warranty_policy`,
  `receipt_note`, and the `is_active` toggle to the form - these
  existed in the model/controller/migration but were never exposed
  in the UI at all.
- Added a page-level validation error summary so future validation
  failures are visible instead of silent.

### Verified

- Added `tests/Feature/CompanySettingsTest.php` (6 tests): page
  render, full save with all fields, validation-failure-does-not-
  save, error display, logo upload persistence, and the active
  toggle correctly persisting `false` when unchecked.
- Full suite: 89 tests passing (83 prior + 6 new), zero regressions.

### Clarified (not a bug)

- Investigated a separate report that "Users and Roles are missing
  from the System section." Confirmed via test that this is the
  menu's permission check working as designed: it correctly hides
  for any account with no role/permission assigned. This affects any
  environment where `RolesAndPermissionsSeeder` (added in v0.9.3)
  has not yet been run against an existing database. Added an
  explicit note to `08_DEPLOYMENT.md` and confirmed via test that
  running the seeder automatically grants every pre-existing user
  the Admin role.

---

# Version v0.9.3
## User & Role Management

Date

2026-08-29

Status

Completed (Pending Final Validation)

### Added

- `is_active` column on `users` (migration), so accounts can be
  disabled without deleting them.
- `HasRoles` trait on the `User` model (Spatie Laravel Permission
  was already a dependency and its tables already migrated, but
  nothing used it).
- `RolesAndPermissionsSeeder`: generates `{module}.view/create/edit/
  delete` permissions for every existing business module plus
  `users.manage`, `roles.manage`, `settings.manage`, and seeds three
  default roles (Admin, Manager, Cashier).
- `UserController` and `RoleController`: full CRUD for both, with
  role/permission assignment via checkbox forms.
- Routes for `users.*` and `roles.*`, gated by
  `permission:users.manage` / `permission:roles.manage` middleware.
- Registered the `role`, `permission`, and `role_or_permission`
  middleware aliases in `bootstrap/app.php` (were never registered,
  so the package's middleware was unusable even though the package
  itself was installed).
- Sidebar "Users" and "Roles" links in `config/adminlte.php`, which
  were placeholder `url => '#'` entries, now point to real routes
  and respect the `can` permission check.
- Safety guards in `UserController`/`RoleController`: a user cannot
  delete or deactivate their own account; the last remaining Admin
  cannot be deleted or stripped of the Admin role; the built-in
  "Admin" role cannot be renamed or deleted; a role still assigned
  to users cannot be deleted.
- Deactivated-account login block added to
  `LoginRequest::authenticate()`.

### Fixed (found during implementation)

- An initial version of the deactivated-account check was written
  against `Fortify::authenticateUsing()`. Testing caught that this
  app's actual `/login` route uses a custom
  `AuthenticatedSessionController` + `LoginRequest`, not Fortify's
  own routes, so that check silently never ran. Moved the check into
  `LoginRequest::authenticate()`, the code path that's actually
  used, and removed the dead Fortify override.

### Verified

- Added `tests/Feature/UserRoleManagementTest.php` (15 tests):
  permission-gated access, user CRUD + role assignment, role CRUD +
  permission assignment, all four safety guards, and both the
  deactivated-login block and normal login still working.
- Full suite re-run: 83 tests passing (68 pre-existing + 15 new),
  zero regressions.

### Known follow-ups (not in this milestone)

- Only Users/Roles/Settings routes are permission-gated so far.
  Sales, Purchases, and the other business modules still rely on
  plain `auth` middleware with no granular permission checks. Worth
  a dedicated milestone once the permission catalog has been used in
  practice for a while.

---

# Version v0.9.2
## Sales Module Completion (Milestone 1)

Date

2026-08-26

Status

Completed (Pending Final Validation)

### Fixed

- Edit Sale page (`sales/edit.blade.php`) referenced a non-existent
  `sales.partials.summary` partial and omitted the totals, payment, and
  scripts partials entirely, so every edit visit failed. Rewritten to
  reuse the same partials as `create.blade.php`.
- `payment_method` was submitted by the sale form and read by
  `show.blade.php`, but the column did not exist on the `sales` table
  and was not in `Sale::$fillable`, so it was silently discarded on
  every save. Added migration, model, request validation (Store and
  Update), and service persistence.
- Editing a sale always reset its `status` back to `Draft` because the
  edit form never submitted a status field and `UpdateSaleRequest` did
  not require one. Added a status dropdown to the edit form and made
  the field required and validated on update.
- `show.blade.php` used incorrect field names throughout the item
  table (`product->name`/`code` instead of `product_name`/`sku`,
  `quantity`/`price`/`discount` instead of `qty`/`unit_price`/
  `discount_amount`), and referenced non-existent `sale->user` and
  `sale->notes` (actual: `creator`, `remark`).
- `index.blade.php` was missing an opening `<div class="card">` tag.

### Verified

- PHP 8.4 CLI installed locally; ran migrations against a fresh SQLite
  database.
- Added `tests/Feature/SalesModuleTest.php` (8 tests) covering
  payment-method persistence and defaulting, totals/stock calculation,
  the status-reset regression, and rendering of the create/edit/show/
  index views.
- Full existing suite (60 pre-existing tests across Auth, Dashboard,
  Profile, Purchases, Purchase Returns, Purchase Reports, and Project
  Stabilization) re-run and confirmed passing after the change — no
  regressions introduced.

### Known follow-ups (not in this milestone)

- `App\Services\Inventory\SaleService` and
  `App\Services\Inventory\SalesReturnService` are dead code duplicates
  of the live `App\Services\Sales\*` services and should be removed.
- Sales module has no "Cancel Sale" flow yet (Purchases has one);
  deferred to the Sales Return milestone.

---

# Version v0.9.1
## Project Stabilization

Date

2026-08-03

Status

Completed (Pending Final Validation)

### Added

- Project documentation structure
- AI Context documentation
- Architecture documentation
- Business Rules
- Coding Standards
- Database documentation
- Roadmap
- Module Status

- Test Plan

### Fixed

- Purchase service dependency issues
- Purchase Return service issues
- Route inconsistencies
- Report controller issues
- Duplicate method declarations
- Missing relationships
- Namespace inconsistencies

### Changed

- Standardized project architecture
- Defined coding standards
- Established milestone workflow

---

# Upcoming Versions

## v0.9.2

Sales Module Completion

Planned

---

## v0.9.3

Reports Stabilization

Planned

---

## v1.0.0

Production Release

Planned