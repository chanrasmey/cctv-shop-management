# CCTV Shop ERP
## Known Issues

Version: v0.9.1

---

# Purpose

Track confirmed issues, their severity, status, and planned resolution.

---

## Issue #007

Module

Authentication

Description

This app's login flow uses a custom
`App\Http\Controllers\Auth\AuthenticatedSessionController` and
`App\Http\Requests\Auth\LoginRequest`, not Laravel Fortify's own
routes/controllers, even though `FortifyServiceProvider` is
registered and configures views/actions for it. Any future
authentication logic must be added to `LoginRequest::authenticate()`
(or the custom controller), not to `Fortify::authenticateUsing()` /
other Fortify hooks - those are configured but not on the request
path that actually runs.

Severity

Low (informational - prevents a repeat of a bug caught and fixed
during User & Role Management development, where an
authentication check was written against the wrong pipeline and
silently never executed)

Status

Documented

---

## Issue #008

Module

Security / Access Control

Description

Permission-based access control (Spatie Laravel Permission) is now
wired up for Users, Roles, and Settings only. Every other module
(Sales, Purchases, Products, Reports, etc.) still uses plain `auth`
middleware - any authenticated user can access them regardless of
role. This is intentional scope for the current milestone but should
be tracked as follow-up work.

Severity

Medium

Status

Resolved

Resolution (2026-12-18)

All business modules, reports, inventory, and administration routes are now gated with Spatie permission middleware (verified by tests/Feature/AccessControlRolloutTest.php).

---

## Issue #010

Module

Company Settings / Products / Reports

Description

Every reference to `company->logo`, `product->image`, and derived
URL/path accessors depended on the `public/storage` symlink, in one
of two fragile forms: `asset('storage/'.$path)` (a URL that 404s if
the symlink is missing) or `public_path('storage/'.$path)` (a raw
filesystem path used directly as an `<img src>`, which browsers
cannot resolve at all - not even with a working symlink). This
symlink is easy to lose: never created on a fresh clone, blocked by
Windows permissions unless the terminal is elevated or Developer
Mode is enabled, or simply lost during a plain file copy instead of
a proper deployment. It broke the company logo on the dashboard, the
sidebar brand, and effectively every PDF/print report (12+ files
total), and the same class of bug affected product images
separately.

Severity

High

Status

Resolved

Resolution (2026-09-03)

Added `PublicStorageAssetController` + a `/files/{path}` route that
serves any file from the `public` storage disk directly via
`Storage::disk('public')->response()`, bypassing the symlink
entirely regardless of OS or permissions. Updated
`CompanySetting::logo_url`/`favicon_url` and `Product::image_url` to
use this route, and added `CompanySetting::logo_path`/
`favicon_path` (real filesystem paths via `storage_path()`, not the
symlinked `public_path()`) for dompdf-based PDF generation, which
needs actual file paths rather than URLs. Swept and fixed all 14
affected files (sidebar brand partial, dashboard, 3 product views,
6 report print views, 5 report PDF views, plus the sales-return PDF
view).

Also discovered and fixed a separate, unrelated bug while auditing
these files: several browser-rendered "print" report views were
passing a raw server filesystem path (`public_path(...)`) directly
as an `<img src>` - something that could never have worked in a
browser at all, symlink or not, since browsers cannot resolve local
server filesystem paths. These now correctly use the URL-based
`logo_url` accessor instead of the filesystem-path one.

Verified

- Added `tests/Feature/PublicStorageAssetTest.php` (9 tests):
  symlink-independent URL generation, the route actually serving
  real file bytes, 404 handling, directory-traversal protection,
  `logo_path` returning null gracefully when the file doesn't exist,
  null accessors when nothing is uploaded, and product image URLs
  (with and without an image set).
- Additionally confirmed via a standalone end-to-end test that the
  dashboard renders an uploaded logo through the new route with zero
  references to the old symlink-dependent pattern.
- Full suite: 110 tests passing (101 prior + 9 new), zero
  regressions.

### Investigated and clarified (not a bug)

- Initially assumed the login page should also show the company
  logo through this same mechanism and wrote a test asserting that.
  Traced the actual route and found the login page
  (`AuthenticatedSessionController` -> `auth.login` ->
  `<x-guest-layout>` -> `layouts/guest.blade.php`) uses a static
  Laravel starter-kit SVG logo, not `$company` at all - it was never
  designed to show company branding. The
  `vendor/adminlte/auth/auth-page.blade.php` file (which does
  reference `$company->logo_url`, and which this task also updated
  in passing) is dead code: this app's login route never goes
  through AdminLTE's own auth scaffold. Corrected the test to
  document this reality instead of asserting a feature that was
  never implemented.

---

## Issue #016

Module

Sales Returns (create form)

Description

Reported as three symptoms together: the sidebar rendering
incorrectly/duplicated at the bottom of the "New Sales Return" page,
the Return Items table staying empty after selecting a Sale, and
product stock not increasing after saving a return. All three traced
back to two separate, compounding bugs:

1. `sales_returns/create.blade.php` opened `@section('content')` but
   never closed it with a matching `@stop`/`@endsection` before
   `@section('js')` began further down the file. Blade supports
   nesting sections, but leaving the outer one permanently unclosed
   left the page's layout/section state malformed, which is what
   produced the visible sidebar corruption. It also meant the hidden
   per-sale `<script type="application/json" id="sale-data-{id}">`
   blocks (which the page's JS reads via
   `document.getElementById('sale-data-' + saleId)` to populate the
   Return Items table when a Sale is selected) were not reliably
   present in the rendered DOM, so the table stayed empty - meaning
   the form had nothing to submit, so no return was ever actually
   created and stock could never have changed as a result.
2. Independently, `StoreSalesReturnRequest` validated
   `'qty' => ['same:sale_detail_id']`. Laravel's `same:` rule does
   strict value equality between the two arrays, not a count/length
   comparison - the likely original intent was "one qty per selected
   item." Since `qty` values (small numbers like 1-5) almost never
   literally equal `sale_detail_id` values (real database IDs,
   usually large/arbitrary), this validation failed on virtually
   every real submission with more than a coincidental match. This
   alone would have blocked stock from ever updating even after
   fixing #1.

Severity

Critical (both bugs independently prevented Sales Returns from
being usable; together they fully explain all three symptoms
reported)

Status

Resolved

Resolution (2026-09-11)

Added the missing `@stop` to properly close the `content` section
before `@section('js')` begins. Replaced the flawed
`'same:sale_detail_id'` rule with a closure that correctly validates
the `qty` array has the same *count* as `sale_detail_id`, which is
what the validation was actually meant to guarantee.

Verified

- Confirmed via test that the rendered create page now has exactly
  one `<!DOCTYPE>` and one `nav-sidebar` (previously indeterminate/
  corrupted from the unclosed section), and that the hidden
  sale-item JSON reliably appears in the DOM.
- Added a direct stock-increase test using a *realistic* mismatched
  qty/sale_detail_id pair (the exact scenario the old `same:` rule
  would fail) - confirms product stock increases by the returned
  quantity.
- Added a multi-line-item return test (two different products,
  two different quantities, deliberately chosen so neither matches
  its corresponding `sale_detail_id`) - confirms validation passes
  and both products' stock increase correctly and independently.
- Full suite: 140 tests passing (134 prior + 6 new - some were
  appended to the existing `SalesReturnFullJourneyTest.php`), zero
  regressions.

---

## Issue #015

Module

Sales Returns (create form)

Description

The Return Qty spinner input on `sales_returns/create.blade.php`
used `step="0.01"`, so clicking the native up/down arrows moved the
value by 0.01 each click instead of by whole units - reported as
"clicking increase/decrease doesn't go up or down by 1" after the
person had clicked it several times and landed on a confusing value
like 0.07. The Sale creation form
(`sales/partials/items.blade.php`) already establishes `step="1"`
for quantity fields (reserving `step="0.01"` for currency/price
fields), so this was an inconsistency with the app's own existing
convention, not a difference in this product's underlying data
model - the backend already accepts any positive numeric quantity
regardless of the frontend step value.

Severity

Medium

Status

Resolved

Resolution (2026-09-10)

Changed `step="0.01"` to `step="1"` on the Return Qty input in
`sales_returns/create.blade.php`, matching the existing convention
already used on the Sale creation form.

Verified

- Added `tests/Feature/SalesReturnQtyStepTest.php`, confirming the
  rendered create page's qty input uses `step="1"`.
- Full suite: 134 tests passing, zero regressions.

---

## Issue #014

Module

Sales Returns (transactional module, not the report)

Description

The person reported "when I search, nothing is found" on the Sales
Returns list. Investigation found this was actually **impossible to
test in the first place**, plus a second, separate bug once that was
fixed:

1. `StoreSalesReturnRequest::rules()` never validated a `sale_id`
   field, even though `sales_returns/create.blade.php`'s form
   correctly submits one and `SalesReturnService::store()` requires
   it. Laravel's `$request->validated()` only returns fields present
   in `rules()`, so `sale_id` was silently stripped before it ever
   reached the service - every single submission failed with
   "Please select a Sale," regardless of what was actually selected.
   **No Sales Return could ever be created through the UI at all**,
   which is why searching found nothing - there was nothing to find.
2. Once #1 is fixed, `resources/views/sales_returns/index.blade.php`
   (the transactional list) had its own search form `action`
   pointing to `route('reports.sales_returns')` - the Report page,
   a different route entirely - instead of back to itself. Every
   search/filter attempt silently redirected away from the
   transactional list. The same view also depended on a `$filters`
   variable the controller never passed (silently always empty,
   so submitted filter values never even redisplayed correctly),
   had no keyword/text search input in the UI at all despite the
   controller supporting one, referenced `$return->grand_total` (a
   field that doesn't exist - same phantom-column bug pattern as
   Issues #012/#013), and had no Action column - no way to view,
   print, or cancel a return from the list at all.
3. While fixing #2, found `$sale->customer?->customer_name` and
   `$salesReturn->customer?->customer_name` in
   `sales_returns/create.blade.php` and `show.blade.php` - the real
   column is `name`. Same recurring phantom-column bug, silently
   showing blank customer names rather than erroring.
4. While building a full journey test to verify the fix, found the
   Cancel action was **also** completely broken:
   `SalesReturnService::rollbackInventory()` used
   `movementType: 'Sales Return Rollback'`, a string that isn't in
   the `stock_movements.movement_type` database CHECK constraint
   (valid values: Purchase, Sale, Purchase Return, Sales Return,
   Adjustment, Opening Stock). Every cancel attempt would have
   thrown a database integrity violation. This method is shared by
   both `cancel()` and `delete()`, so both were affected.

Severity

Critical (the entire Sales Return creation and cancellation
workflow was non-functional)

Status

Resolved

Resolution (2026-09-09)

Added `sale_id` to `StoreSalesReturnRequest::rules()`. Rebuilt
`sales_returns/index.blade.php`: corrected the form action, removed
the dependency on the never-passed `$filters` variable (uses
`request()` directly instead), added a keyword search input, fixed
the `grand_total` reference to `subtotal`, and added a working
Action column (View/Print/Cancel) plus a "New Return" button in the
header - neither existed before. Fixed both `customer_name`
references to `name`. Fixed the invalid `movement_type` value to
reuse `'Sales Return'` (matching the same working convention already
used by `PurchaseReturnService`'s equivalent rollback, which reuses
its creation-time type rather than inventing a separate "Rollback"
enum value).

Note: two more instances of the same invalid `movement_type` bug
were found in `App\Services\Inventory\SaleService` and
`App\Services\Inventory\SalesReturnService` - these are the
already-tracked dead-code duplicate services (Issues #005/#011), not
wired into any controller. Left unfixed since patching dead code
slated for removal isn't worthwhile; noted here as one more reason
those files should actually be deleted.

Verified

- Added `tests/Feature/SalesReturnFullJourneyTest.php`: a single
  test walking the complete real journey - create a completed sale,
  load the create-return page, submit a return through the actual
  `store` endpoint, confirm it appears on the transactional list,
  confirm keyword search finds it, confirm searching by return
  number finds it, confirm the form's action attribute is correct,
  and confirm cancel succeeds and updates status. 16 assertions,
  all passing.
- Full suite: 134 tests passing, zero regressions.

---

## Issue #012

Module

Purchase Returns / Sales Returns

Description

Both modules had real, previously-undiscovered bugs that were never
caught because their sidebar links were dead (`url => '#'`) - nobody
had actually clicked into them since the feature was written.
Wiring the sidebar links (this session) immediately surfaced them:

1. `PurchaseReturnController` called `view('purchase-returns.*')`
   (hyphen) in 4 places, but the actual view folder is
   `resources/views/purchase_returns/` (underscore) - every action
   (index/create/show/print) fatal-errored with "View not found".
2. `purchase_returns/create.blade.php` had the same hyphen/underscore
   mismatch in 4 `@include()` calls for its own partials.
3. `purchase_returns/print.blade.php` called a `settings('company_name')`
   helper function that does not exist anywhere in this Laravel app -
   fatal error on every print attempt.
4. `SalesReturnController::index()` used `Customer::orderBy('customer_name')`
   and `$customer->where('customer_name', ...)` - the real column is
   `name`. This is a MySQL-breaking bug ("Unknown column
   'customer_name' in 'order clause'") that SQLite silently tolerated
   during automated testing, which is why it wasn't caught until
   testing against the same MySQL setup the person uses in
   production. See the note below on this specific testing gap.
5. `SalesReturnController::index()` passed `'salesReturns' => ...` to
   the view, but `sales_returns/index.blade.php` expects `$returns`
   throughout (4 usages) - undefined variable error.
6. `sales_returns/index.blade.php` also expects a `$summary` array
   (`returns`, `refund`, `items` keys) for its stat cards, which the
   controller never computed or passed at all.
7. `sales_returns/print.blade.php` was written as a multi-record
   filtered report (looping over `$returns`, a `$filters` array, and
   `$return->grand_total`, a field that doesn't exist on the
   `SalesReturn` model) despite being wired to a single-record route
   (`/sales-returns/{salesReturn}/print`). It could never have worked
   for its actual purpose. Rebuilt as a proper single-record receipt,
   following the same structure as the (now-fixed) working
   `purchase_returns/print.blade.php`.

Severity

High

Status

Resolved

Resolution (2026-09-07)

Fixed all 7 items above. Wired the "Purchase Returns" and "Sales
Returns" sidebar links (`config/adminlte.php`) to their real,
existing routes - they were incorrectly left as `#` placeholders
despite working (now working) controllers and routes.

Testing note

This is the first bug in this project caught specifically because
SQLite (used for fast local test runs) is more permissive than MySQL
(the person's actual production database) about invalid column
references in `ORDER BY` - SQLite silently accepted
`orderBy('customer_name')` on a table with no such column, while
MySQL would throw immediately. Verified this directly: the same
query succeeds against SQLite and would fail against MySQL. Worth
remembering that a green SQLite test suite does not guarantee
MySQL-safety for every query shape - this is the same category of
risk flagged generally under "Key learnings" for this project.

Verified

- Added `tests/Feature/PurchaseReturnsPageTest.php` (2 tests) and
  `tests/Feature/SalesReturnsPageTest.php` (2 tests) exercising
  index/create/show/print for both modules against real seeded data,
  including search and every filter combination on the Sales Returns
  index.
- Full suite: 130 tests passing (127 prior + 3 net new - one
  redundant debug test was folded into the permanent ones), zero
  regressions. One test flagged "risky" by PHPUnit (output-buffer
  hygiene warning on `sales-returns.create`) - functions correctly,
  not a failure; noted for future investigation but not chased
  further as it doesn't affect real usage.

---

## Issue #013

Module

Reports (Sales Returns / Purchase Returns)

Description

**Correction to a previous entry.** This issue previously stated
`SalesReturnReportController` was "currently unreachable - no route
or sidebar menu entry references this controller at all." That was
wrong: `routes/reports.php` (a separate file from `routes/web.php`,
which is where the earlier check looked) registers
`/reports/sales-returns` and related routes, and the page is fully
reachable by URL. A person hit it directly and got a real 500 error,
which is what prompted fixing this properly. Apologies for the
inaccurate earlier claim - lesson: grep across all route files, not
just the most obviously-named one, before asserting something is
unreachable.

Once actually investigated, this was a deep, multi-layered set of
bugs across both the Sales Return and Purchase Return report
features:

1. `reports/sales_returns/index.blade.php`, `print.blade.php`, and
   `pdf.blade.php` did not exist at all - `SalesReturnReportController`
   pointed to views that were never created.
2. `SalesReturnReportService::summary()` referenced `grand_total`
   and `refund_amount` - neither exists on the `SalesReturn` model
   (only `subtotal` does). Collection sums over a non-existent
   attribute silently return 0 rather than erroring, so this would
   have shown "$0.00" for every stat once the views existed, not a
   crash.
3. The same `grand_total`/`refund_amount` issue existed in
   `PurchaseReturnReportService::summary()`, the "index" table body,
   and the "pdf"/"print" table bodies for Purchase Returns (i.e. it
   affected the page that was believed to be "working") - same
   silent-zero failure mode, not a crash, which is exactly why it
   went unnoticed.
4. `App\Exports\SalesReturnReportExport` and
   `App\Exports\PurchaseReturnReportExport` had the same
   `grand_total` reference bug in their Excel-generation code.
5. `PurchaseReturnReportController::excel()` called
   `(new PurchaseReturnReportExport())->export($returns, $filters)`
   - a method that does not exist on that class at all. The class's
   real API is `new PurchaseReturnReportExport($filters))->download($filename)`.
   This means the Purchase Return Excel export has never worked,
   ever, regardless of any other fix.
6. `PurchaseReturnReportExport::buildSpreadsheet()` built its report
   into `$sheet` (`(new Spreadsheet())->getActiveSheet()`) but never
   captured the parent `Spreadsheet` object itself, then tried to
   `return $spreadsheet` - a variable that was never defined. Even
   after fixing #5, this alone would have fatal-errored on every
   attempt.
7. Neither report had a sidebar menu entry at all, in either the
   "REPORTS" section or anywhere else - the only way to reach either
   page was to already know or guess the URL.

Severity

High

Status

Resolved

Resolution (2026-09-08)

Built the three missing `sales_returns` report views, mirroring the
(also fixed, this session) `purchase_returns` report views. Fixed
the `grand_total`/`refund_amount` references everywhere they
appeared (both report services, both Excel exports, and the
Purchase Return report's index/print/pdf views) to use the real
`subtotal` field - `discount`/`tax` are now explicitly `0` (accurate:
neither is tracked at the return level) rather than silently
defaulting to `0` via a broken column reference. Fixed
`PurchaseReturnReportController::excel()` to call the export class's
actual `download()` method instead of a non-existent `export()`
method. Fixed the missing `$spreadsheet` variable in
`PurchaseReturnReportExport::buildSpreadsheet()`. Added both reports
to the sidebar under "REPORTS".

Verified

- Added `tests/Feature/ReturnReportsTest.php` (4 tests): index,
  print, PDF, and Excel export all render successfully for both
  report types against real seeded data, plus dedicated tests
  confirming the summary calculations produce correct non-zero
  values (not just "doesn't crash").
- Full suite: 134 tests passing (130 prior + 4 new), zero
  regressions.

---

## Issue #001

Module

Sales

Description

Sales module stabilization is still in progress.

Severity

High

Status

Resolved

Resolution (2026-08-26)

Fixed five concrete bugs: broken Edit Sale view (referenced a
non-existent partial), payment_method silently discarded on save,
status silently reset to Draft on every edit, wrong field names
throughout show.blade.php, and a missing card wrapper on the index
page. See CHANGELOG v0.9.2 for details. Verified with 8 new automated
tests plus the full existing 60-test suite (68 total, all passing).

---

## Issue #011

Module

Architecture (dead code)

Description

Two more unused files identified while auditing logo/image handling:
`resources/views/sales_returns/partials/print.blade.php` (superseded
by `resources/views/sales_returns/print.blade.php`, which is what
`SalesReturnController::print()` actually renders - the `partials`
version is not referenced by any controller or `@include`) and
`resources/views/vendor/adminlte/auth/auth-page.blade.php` (a
published AdminLTE auth view that the login route never reaches,
since `AuthenticatedSessionController` renders the custom
`auth.login` / `<x-guest-layout>` view chain instead). Grouping this
with Issue #005 as the same class of technical debt: unused files
left over from prior refactors that risk confusion or accidental
future use.

Severity

Low

Status

Open

Planned Fix

Same cleanup pass as Issue #005.

---

## Issue #005

Module

Sales / Architecture

Description

Two dead-code duplicate service classes exist alongside the live
services actually wired into the controllers:
`App\Services\Inventory\SaleService` (duplicates
`App\Services\Sales\SaleService`) and
`App\Services\Inventory\SalesReturnService` (duplicates
`App\Services\Sales\SalesReturnService`). Neither is referenced by
any controller. This is technical debt from an apparent abandoned
refactor and risks confusion or accidental use.

Severity

Low

Status

Resolved

Resolution

Removed duplicate App\Services\Inventory\SaleService, App\Services\Inventory\SalesReturnService, unused resources/views/vendor/adminlte/auth/auth-page.blade.php, and unrouted starter-kit settings files (app/Concerns/ProfileValidationRules.php, routes/settings.php, resources/views/pages/settings/).

---

## Issue #006

Module

Sales

Description

There is no "Cancel Sale" flow (Purchases has an equivalent cancel
action that reverses stock). A sale's status can currently only move
between Draft/Pending/Completed via the edit form; Cancelled is a
valid DB enum value but is not reachable through the UI.

Severity

Low

Status

Resolved

Resolution (2026-12-18)

Implemented SaleService::cancel() and SalesController::cancel() with row locking, stock restoration for completed sales, and protection against cancelling sales with active sales returns (verified by tests/Feature/SalesModuleTest.php).

---

## Issue #002

Module

Reports

Description

Several reports require validation against production data.

Severity

Medium

Status

Open

Planned Fix

Milestone 4

---

## Issue #009

Module

Company Settings

Description

Company Settings never actually saved. `CompanySettingController::
update()` required `invoice_prefix`, `purchase_prefix`,
`quotation_prefix`, `currency`, `currency_symbol`, and `timezone`,
but the view (`settings/company.blade.php`) never included those
fields at all, so every submission failed validation and redirected
back with nothing saved. The view also had no error display block
anywhere, so the failure was completely silent - the page just
reloaded with no visible feedback, making it look like the form
was broken or doing nothing (reported as "changing logo and company
information does nothing").

Additionally, the `is_active` checkbox was missing from the form
entirely, so `$request->boolean('is_active')` always evaluated to
false on every save regardless of prior state.

Severity

High

Status

Resolved

Resolution (2026-08-30)

Added the six missing required fields to the form (grouped into a
new "Invoice & Currency" card, marked as required with inline
`@error` messages), added `telegram`/`facebook`/`tax_number`/
`business_registration`/`invoice_footer`/`warranty_policy`/
`receipt_note` fields that existed in the model/controller but were
never exposed in the UI, added a page-level error summary block, and
added the `is_active` checkbox with the standard hidden-input
fallback pattern so unchecking it actually persists as `false`
instead of never being submitted. Verified with 6 new automated
tests (`tests/Feature/CompanySettingsTest.php`) covering: page
render, full successful save, validation failure with no silent
data loss, error visibility, logo upload/storage, and the active
toggle. Full suite (89 tests) passing with no regressions.

---

## Issue #003

Module

Inventory

Description

Stock adjustment module has not yet been implemented.

Severity

Medium

Status

Resolved

Resolution (2026-12-18)

Implemented the Stock Adjustment module (stock_adjustments migration/model, StockAdjustmentService, StockAdjustmentController, StoreStockAdjustmentRequest, views, and tests/Feature/StockAdjustmentTest.php).

---

## Issue #004

Module

Finance

Description

Accounting journals are not included in Version 1.0.

Severity

Low

Status

Deferred

Planned Fix

Version 1.1

---

# Issue Status

Open

Currently under investigation.

Resolved

Fixed and verified.

Deferred

Moved to a future release.

Rejected

Not required.