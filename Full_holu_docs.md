# Holu — Full Project Documentation

**Product name:** Ariyabod Holu  
**Purpose:** Multi-province finance and operations management for Ariyabod Technology Service  
**Document version:** 1.0  
**Generated from codebase review:** June 2026  
**Language:** English  

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Design Philosophy](#2-design-philosophy)
3. [Technology Stack](#3-technology-stack)
4. [Repository Layout](#4-repository-layout)
5. [System Architecture](#5-system-architecture)
6. [Request & Session Lifecycle](#6-request--session-lifecycle)
7. [Authentication & Authorization](#7-authentication--authorization)
8. [Domain Model](#8-domain-model)
9. [Database Layer (Inferred Schema)](#9-database-layer-inferred-schema)
10. [Application Pages](#10-application-pages)
11. [Controllers & Business Logic](#11-controllers--business-logic)
12. [AJAX & Export Services](#12-ajax--export-services)
13. [Print & Document Pipeline](#13-print--document-pipeline)
14. [Frontend Architecture](#14-frontend-architecture)
15. [Shared Library (`lib/_configuration.php`)](#15-shared-library-lib_configurationphp)
16. [Workflows & Approval States](#16-workflows--approval-states)
17. [External Integrations](#17-external-integrations)
18. [Security Model](#18-security-model)
19. [Deployment & Operations](#19-deployment--operations)
20. [Technical Debt & Gaps](#20-technical-debt--gaps)
21. [Complete File Index](#21-complete-file-index)

---

## 1. Executive Summary

Holu is a **custom PHP monolith** deployed on **WAMP/LAMP**. It manages financial transactions, logistics cash, multi-province operations, customer billing metadata, approval workflows, accounting compliance (markups, SIB numbers), and printable receipts/vouchers for an ISP/technology services company operating across several Afghan provinces.

There is **no application framework** (not Laravel, Symfony, or similar for the app itself). The architecture is **page-per-feature**:

- **View pages** (`www/list_*.php`, `www/report_*.php`, `www/home.php`) render HTML with shared layout partials.
- **Write handlers** (`www/controller_*.php`) accept POST requests for modals and CRUD operations.
- **Central bootstrap** (`lib/_configuration.php`, ~5,200 lines) holds configuration, menu/RBAC tree, and almost all reusable PHP functions.

The database schema is **not versioned in the repository** (`.gitignore` excludes `*.sql`). The live MySQL database named `holu` is the source of truth.

---

## 2. Design Philosophy

### 2.1 Core principles embodied in the code

| Principle | How it appears in Holu |
|-----------|-------------------------|
| **Explicit over abstract** | Business rules live in page and controller files, not in a service layer. Changes are localized but often duplicated across reports. |
| **Permission-first UI** | Every button, widget, and menu item is gated with `check_access('system_accessibility/...')`. The UI is built to hide unauthorized actions rather than rely on server-only enforcement alone. |
| **Province-centric data** | Almost every query appends `province IN ($accessed_provinces)` and sub-category filters. The system models a federated operation across branches. |
| **Auditability** | Edits and deletions write to `transaction_editions` and `transaction_deletions`. Printing creates `invoices` rows. Markups track external system sync state (CRM, QuickBooks, SIB, advertising). |
| **Soft delete** | Records use `deleted='0'/'1'` instead of physical removal. |
| **Modal-driven UX** | Add/edit/delete flows open Bootstrap modals loaded via AJAX (`load_modal()` in `custom.js`), keeping users on list pages. |
| **Configuration as code** | The entire navigation tree and permission path catalog live in `$holu_portions` inside `_configuration.php`, keeping menu and ACL in sync by convention. |

### 2.2 What Holu is optimized for

- **Operational finance teams** entering income (customer payments), expenses, currency exchanges, purchases, and inter-branch transfers.
- **Approval chains** for cash reservations, purchases, transfers, and TMS/CRM income requests.
- **Reporting and compliance** — consolidated transaction reports, accounting views, suspicious transaction review, edition/deletion/print audit trails.
- **Field logistics** — cash boxes (`logistic_cashes`), reservations, and purchase lifecycle (approve → include).

### 2.3 What Holu is not

- Not a REST API product (AJAX returns HTML fragments or ad-hoc data, not a uniform JSON API).
- Not multi-tenant SaaS (single organization, province-scoped users).
- Not framework-testable in the modern sense (no DI container, no migration pipeline in repo).

---

## 3. Technology Stack

### 3.1 Backend

| Component | Details |
|-----------|---------|
| **Language** | PHP (procedural + some OOP patterns) |
| **Database** | MySQL via PDO (`lib/_db.php`) |
| **DB host** | `localhost:3308` (non-default MySQL port, typical WAMP setup) |
| **Database name** | `holu` |
| **Charset** | UTF-8 |
| **Timezone** | `Asia/Kabul` |
| **Sessions** | Native PHP sessions |
| **Password hashing** | MD5 at login; forgot-password flow may use a separate `encrypt_password()` helper |
| **Email** | PHPMailer (password reset) |
| **Excel export** | Spatie SimpleExcel + Box Spout (vendored under `lib/lib/Excel_Generator_Library/`) |
| **Pagination** | Zebra_Pagination (`lib/lib/Zebra_Pagination.php`) |

### 3.2 Frontend

| Library | Location / usage |
|---------|------------------|
| **Bootstrap** | `www/assets/css/bootstrap.min.css`, `app.min.css` |
| **jQuery** | `www/assets/js/vendor.min.js` |
| **DataTables** | `www/assets/libs/datatables/` |
| **Chart.js** | `www/assets/additional/Chartjs/` — dashboard widgets |
| **Select2** | Dropdowns in modals |
| **jsTree** | Category/access trees in user management |
| **Bootstrap Datepicker** | Date fields |
| **Magnific Popup** | Lightbox |
| **bootoast** | Toast notifications |
| **jsPDF** | Client-side PDF from charts (`convert_chart_to_pdf` in `custom.js`) |
| **Font Awesome / Remix / Themify** | Icons |

Admin theme styling follows a **Coderthemes-style** dashboard layout (`left-side-menu-dark` body class).

### 3.3 Infrastructure

| Item | Details |
|------|---------|
| **Web server** | Apache with `.htaccess` |
| **Document root** | Project folder under WAMP `www` (e.g. `/holu`) |
| **Example URL** | `http://localhost:6431/holu` (from `.htaccess` referer rules) |
| **Uploads** | `uploads/` at repo root (gitignored) |

---

## 4. Repository Layout

```
holu/
├── index.php                 # Redirect to login
├── login.php                 # Authentication
├── forgot_password.php       # Password reset (PHPMailer)
├── .htaccess                 # Apache security rules
├── .gitignore
├── README.md                 # Minimal one-line description
├── Full_holu_docs.md         # This document
├── lib/
│   ├── _db.php               # PDO connection (credentials — do not commit to public repos)
│   ├── _configuration.php    # Bootstrap, RBAC menu, helpers (~5213 lines)
│   ├── lib/
│   │   ├── Zebra_Pagination.php
│   │   └── Excel_Generator_Library/   # Composer vendor tree for Excel
│   └── PHPMailer/            # Email library
├── www/                      # Authenticated application
│   ├── home.php              # Dashboard
│   ├── list_*.php            # CRUD listing pages
│   ├── report_*.php          # Reports & approval queues
│   ├── print_*.php           # Printable documents
│   ├── controller_*.php      # Modal HTML + POST operations
│   ├── _*.php                # Layout partials
│   ├── f_p_parts/            # Forgot-password step partials
│   └── assets/               # CSS, JS, images, fonts, libs
└── uploads/                  # Runtime attachments (gitignored)
    └── {type}_attachment/{encoded_id}/
```

---

## 5. System Architecture

### 5.1 Layer diagram

```mermaid
flowchart TB
  subgraph Public
    IDX[index.php]
    LOGIN[login.php]
    FP[forgot_password.php]
  end

  subgraph Bootstrap
    DB[lib/_db.php]
    CFG[lib/_configuration.php]
  end

  subgraph WWW["www/ — Authenticated"]
    PAGES[list_* / report_* / home]
    CTRL[controller_*]
    AJAX[controller_ajax.php]
    XLS[controller_excel.php]
    PRINT[print_receipt / print_voucher]
    PARTIALS[_head, _sidebar, ...]
  end

  subgraph Data
    MYSQL[(MySQL holu)]
    FILES[uploads/]
  end

  IDX --> LOGIN
  LOGIN --> DB
  LOGIN --> PAGES
  PAGES --> CFG
  CTRL --> CFG
  AJAX --> CFG
  XLS --> CFG
  PRINT --> CFG
  CFG --> DB
  DB --> MYSQL
  CTRL --> FILES
```

### 5.2 Architectural pattern name

**Classic PHP page-controller monolith** with a **fat shared include** (`_configuration.php`) acting as:

- Session authentication gate
- Authorization service (path-based ACL)
- Query scope builder (province, sub-category, logistic cash)
- UI helper library (dropdowns, tables, markups, pagination)
- Menu and permission catalog (`$holu_portions`)

There is **no separate service layer**, **no ORM**, and **no front controller/router** beyond Apache mapping URLs to `.php` files.

### 5.3 Standard authenticated page pattern

```php
<?php
include("../lib/_configuration.php");
$holu_page_paths = ["Section", "Page Title"];

// Optional: set_filtering_data(...), set_pagination()
// Query with $accessed_provinces, $accessed_sub_categories_*
?>
<!DOCTYPE html>
<html>
<head><?php include("_head.php"); ?></head>
<body>
  <div id="wrapper">
    <?php include("_navbar.php"); ?>
    <?php include("_sidebar.php"); ?>
    <div class="content-page">
      <!-- Page content with check_access() around actions -->
    </div>
  </div>
  <?php include("_footer.php"); include("_script.php"); ?>
</body>
</html>
```

### 5.4 Standard controller pattern

```php
include("../lib/_configuration.php");

if ($_POST['flag_request'] == 'modal') {
  switch ($_POST['modal']) {
    case 'add_income_form': /* emit HTML form */ break;
  }
}

if ($_POST['flag_request'] == 'operation') {
  switch ($_POST['flag_operation']) {
    case 'add_income': /* INSERT + additional_informations */ break;
  }
}
```

Client invocation (`www/assets/js/custom.js`):

```javascript
load_modal(sourcePage, 'controller_income.php', 'add_income_form', 'general_lg', '0');
// POST: data_id, modal, source, flag_request='modal'
```

---

## 6. Request & Session Lifecycle

### 6.1 Unauthenticated flow

1. User visits `/holu/` → `index.php` redirects to `login.php`.
2. `login.php` includes `lib/_db.php`, starts session.
3. On POST: validate `users` (email or username + MD5 password, `deleted='0'`).
4. Set `$_SESSION['holu_users_id']`, `$_SESSION['holu_username']`.
5. Load all `accessibilities` where `is_accessed='1'` into comma-separated `$_SESSION['holu_accessibilities']`.
6. Redirect to `www/home.php`.

### 6.2 Authenticated flow

1. Any `www/*.php` (except `_logout.php`) includes `_configuration.php`.
2. `_configuration.php` verifies session keys; on failure → `../login.php`.
3. Includes `_db.php`, instantiates `$pagination`, sets `$holu_date`, `$holu_time`, `$holu_users_id`.
4. Computes scope globals: `$accessed_provinces`, `$accessed_sub_categories_*`, `$accessed_logistic_cashes`.
5. Page runs queries and renders layout.

### 6.3 Logout

`www/_logout.php` unsets session keys and redirects to `login.php`.

### 6.4 Session variables

| Key | Purpose |
|-----|---------|
| `holu_users_id` | Current user primary key |
| `holu_username` | Display name |
| `holu_accessibilities` | Comma-separated list of `access_point` path strings |

---

## 7. Authentication & Authorization

### 7.1 Authentication

- **Credential store:** `users` table.
- **Login identifier:** Email or username (same POST field).
- **Password:** MD5 hash comparison (legacy; security risk for production).
- **Forgot password:** `forgot_password.php` + PHPMailer + session verification code + partials in `www/f_p_parts/`.

### 7.2 Authorization model

Holu does **not** use named roles (Admin, Accountant, etc.) in code. It uses **per-user access points** stored in `accessibilities`:

| Column | Meaning |
|--------|---------|
| `system_users_id` | User FK |
| `access_point` | Hierarchical path string, e.g. `system_accessibility/transaction/income/add_income` |
| `is_accessed` | `'1'` granted, `'0'` denied |
| `deleted` | Soft delete on permission row |

**Runtime check:**

```php
function check_access($access_path) {
  // Case-insensitive substring search in $_SESSION['holu_accessibilities']
  return (stripos($_SESSION['holu_accessibilities'], $access_path) !== false) ? 1 : 0;
}
```

### 7.3 Permission path taxonomy

Paths follow a consistent hierarchy:

```
system_accessibility/
  home/...
  transaction/{income|expense|exchange|transfer}/...
  logistic/...
  request/...
  report/...
  management/...
province_accessibility/{Province}/
sub_category_accessibility/{category_type}/
```

**Sidebar items** use `type => "sidebar"` with a `url` to a PHP page.  
**Operations** use `type => "operation"` with empty `url` — they only control buttons/actions on pages.

### 7.4 Data-level scoping (beyond menu ACL)

After login, `_configuration.php` builds SQL fragments:

| Global variable | Built by | Effect |
|-----------------|----------|--------|
| `$accessed_provinces` | `set_province_portion()` | `province IN ('Kabul','Herat',...)` from `province_accessibility/...` |
| `$accessed_sub_categories_income` | `set_sub_category_portion('Income')` | Restricts income rows |
| `$accessed_sub_categories_expense` | Same for Expense | |
| `$accessed_sub_categories_purchase` | Same for Purchase | |
| `$accessed_sub_categories_exchange` | Empty or `AND 0` | If `sub_category_accessibility/exchange/` denied |
| `$accessed_sub_categories_transfer` | Empty or `AND 0` | If `sub_category_accessibility/transfer/` denied |
| `$accessed_logistic_cashes` | `set_logistic_cash_portion()` | Logistic cash visibility |

### 7.5 User permission administration

- **Page:** `www/list_user.php`
- **Controller:** `www/controller_user.php`
- **UI:** jsTree built from `$holu_portions` via `print_access_points()`, province and sub-category trees.
- **Persistence:** INSERT/UPDATE rows in `accessibilities`; bulk disable then enable selected paths.

---

## 8. Domain Model

### 8.1 Business context

Holu supports **Ariyabod Technology Service** financial operations:

- **Customer income** — ISP-style billing: customer name, ID, package, equipment, partner, staff (stored as additional information).
- **Expenses** — Outflows with check numbers, vouchers.
- **Exchanges** — Currency conversion (AFN, USD, IRT).
- **Purchases** — Logistic procurement with approval and "include" steps.
- **Transfers** — Inter-province fund movements.
- **Logistic cash** — Physical cash boxes and reservations.
- **Compliance markups** — Flags for CRM/TMS, QuickBooks (QB), SIB (banking/regulatory), and Ad systems.

### 8.2 Constants (from `_configuration.php`)

| Symbol | Values |
|--------|--------|
| `$holu_system_name` | `"Holu"` |
| `$holu_currencies` | AFN, USD, IRT |
| `$holu_transaction_types` | Income, Expense, Exchange, Purchase, Transfer |
| `$holu_provinces` | Kabul, Herat, Mazar_Sharif, Badghis, Jalaal_Abad |
| `$holu_additional_informations` | Customer Name, Customer ID, Package, Start Date, End Date, Equipment, Other Services, Equipment Price, Partner, Staff |
| `$dsc_sub_categories_id` | `6` — special "delta SIB" sub-category connection |

### 8.3 Entity relationships (conceptual)

```mermaid
erDiagram
  users ||--o{ accessibilities : has
  users ||--o{ incomes : creates
  categories ||--o{ sub_categories : contains
  sub_categories ||--o{ incomes : classifies
  sub_categories ||--o{ expenses : classifies
  incomes ||--o{ additional_informations : extends
  incomes ||--o{ attachments : has
  incomes ||--o{ invoices : printed_as
  incomes ||--o{ markups : flagged_by
  incomes ||--o{ transaction_editions : audited_by
  logistic_cashes ||--o{ cash_reservations : holds
  purchases }o--|| logistic_cashes : may_use
  tms_customers ||--o{ income_request_approvals : requests
  income_request_approvals }o--|| incomes : becomes
```

### 8.4 Additional information (EAV pattern)

Customer and service metadata are stored in `additional_informations`:

- `reference_type` — Income, Expense, etc.
- `reference_id` — FK to parent transaction
- `key_info` — e.g. "Customer Name"
- `value_info` — free text

Sub-categories can define which fields appear via `sub_category_aiis` linking to `additional_information_items`.

Some transaction tables also store a JSON/text snapshot column `additional_informations` on the row itself (dual representation).

### 8.5 Markups

Table `markups` tracks sync/processing flags per entity:

| Markup type | Typical meaning |
|-------------|-----------------|
| CRM Markup | Customer/TMS system |
| QB Markup | QuickBooks |
| SIB Markup | SIB / regulatory reporting |
| Ad Markup | Advertising/other |
| RQB Markup | Transfer-specific variant |

Toggled via AJAX `markup_item` in `controller_ajax.php`. UI rendered by `get_markups()` / `set_markups()`.

### 8.6 Invoices (print audit)

Printing a receipt or voucher **inserts** an `invoices` row:

- `reference_type` — Income, Expense, Purchase, Transfer
- `reference_id`
- `province`
- `insertion_date`, `insertion_time`, `users_id`

Print pages call `update_invoice` via AJAX after `window.print()`.

---

## 9. Database Layer (Inferred Schema)

> **Note:** No SQL migration files exist in the repository. This schema is **inferred from PHP queries**. Validate against the live database before structural changes.

### 9.1 Core tables

| Table | Purpose |
|-------|---------|
| `users` | System login accounts |
| `accessibilities` | Per-user permission paths |
| `categories` | Top-level classification by `category_type` |
| `sub_categories` | Detailed classification under categories |
| `sub_category_aiis` | Sub-category ↔ additional information item mapping |
| `additional_information_items` | Configurable field definitions |
| `incomes` | Income transactions |
| `expenses` | Expense transactions |
| `exchanges` | Currency exchange transactions |
| `purchases` | Purchase transactions |
| `transfers` | Transfer transactions |
| `additional_informations` | EAV metadata rows |
| `attachments` | File metadata per transaction |
| `invoices` | Print history |
| `markups` | Compliance flags |
| `transaction_editions` | Field-level edit audit |
| `transaction_deletions` | Deletion audit |
| `logistic_cashes` | Cash account definitions |
| `cash_reservations` | Reserved amounts pending approval |
| `partners` | Partner master data |
| `stuff` | Field staff (note: table name is `stuff`, not `staff`) |
| `hr_employees` | HR employee dropdown source |
| `tms_customers` | TMS billing customer mirror |
| `income_request_approvals` | TMS request → income approval linkage |

### 9.2 Common row conventions

| Column pattern | Usage |
|----------------|-------|
| `deleted` | `'0'` active, `'1'` soft-deleted |
| `insertion_date`, `insertion_time` | Audit timestamp (Kabul timezone) |
| `users_id` | Creating user |
| `province` | Branch/province code matching `$holu_provinces` |
| `sub_categories_id` | Classification FK |
| `currency`, `currency_rate` | Multi-currency amounts |
| `is_approved`, `approve_date`, `approved_by` | Workflow fields (reservations, purchases, transfers) |
| `is_included` | Purchase post-approval inclusion step |
| `sib_number`, `accounting_note`, `check_number` | Accounting compliance fields |

### 9.3 Legacy / external tables (CRM sync)

`controller_income.php` operation `update_crm` references external billing tables via a **`$conn`** mysqli connection (not defined in repository):

- Herat: `customers`, `payments`
- Other provinces: `pr_customers`, `pr_payments`

This integration may be **environment-specific or non-functional** without additional configuration.

---

## 10. Application Pages

### 10.1 Public pages (repository root)

| File | Purpose |
|------|---------|
| `index.php` | HTTP redirect to `login.php` |
| `login.php` | Login form and authentication handler |
| `forgot_password.php` | Email verification and password reset |

### 10.2 Dashboard

| File | Purpose |
|------|---------|
| `www/home.php` | Dashboard: per-province closing balances (AFN/USD/IRT), Chart.js widgets, monthly trends. Widgets load via `controller_ajax.php` dashboard operations. Each widget gated by `system_accessibility/home/...` paths. |

### 10.3 Transaction modules (`list_*`)

| File | Domain |
|------|--------|
| `list_income.php` | Income listing, filters, add/edit/delete, print receipt links |
| `list_expense.php` | Expense listing and operations |
| `list_exchange.php` | Currency exchange listing |
| `list_transfer.php` | Inter-province transfer listing |

**Shared list behaviors:**

- `set_filtering_data()` — persists filters in session/query string
- `set_pagination()` + Zebra_Pagination — 10 records per page default (`$holu_num_record_per_page`)
- Province and sub-category SQL scope on all queries
- Action buttons call `load_modal()` → matching `controller_*.php`

### 10.4 Logistic modules

| File | Purpose |
|------|---------|
| `list_cash_reservation.php` | Create and manage cash reservations against logistic cashes |
| `list_purchase.php` | Create and manage purchase requests |
| `report_logistic_cash.php` | Balances and reporting per logistic cash account |

### 10.5 Request / approval queues (`report_*` in Requests menu)

| File | Purpose |
|------|---------|
| `report_cash_reservation.php` | Approve pending cash reservations |
| `report_purchase.php` | Approve pending purchases |
| `report_purchase_include.php` | Mark approved purchases as "included" in accounts |
| `report_transfer.php` | Approve pending transfers |
| `report_tms_income_request.php` | Approve CRM/TMS income requests → creates `incomes` |

Sidebar shows **badge counts** for pending items on these request pages.

### 10.6 Reports & audit

| File | Purpose |
|------|---------|
| `report_transaction.php` | Unified view across Income, Expense, Exchange, Purchase, Transfer; filters; Excel export; inline SIB/check edits; print links |
| `report_component.php` | Configurable analytic components (charts/tables via AJAX `load_data_for_report_component`) |
| `report_accounting.php` | Accounting-focused view: SIB numbers, accounting notes, reject transaction |
| `report_transaction_edition.php` | Audit log of edited transactions |
| `report_transaction_deletion.php` | Audit log of deleted transactions |
| `report_transaction_print.php` | Audit log of printed documents |
| `report_suspicious_transaction.php` | Suspicious transaction review |
| `report_comment.php` | Comments report — **exists in codebase but not registered in `$holu_portions` sidebar** (orphan page) |

### 10.7 Management / master data

| File | Purpose |
|------|---------|
| `list_category.php` | Category CRUD by transaction type |
| `list_sub_category.php` | Sub-category CRUD and AII configuration |
| `list_logistic_cash.php` | Logistic cash account management |
| `list_user.php` | Users and permission tree |
| `list_staff.php` | Staff (`stuff` table) management |
| `list_partner.php` | Partner management |

### 10.8 Print views (standalone windows)

| File | Trigger | Output |
|------|---------|--------|
| `print_receipt.php` | `?incomes_id=` (URL-encoded via `holu_encode`) | Customer income receipt; inserts `invoices`; province-specific address/bank block |
| `print_voucher.php` | `expenses_id`, `purchases_id`, or `transfer_id` | Payment voucher layout |

### 10.9 Layout partials (not browsable pages)

| File | Role |
|------|------|
| `_head.php` | Meta, CSS includes |
| `_navbar.php` | Top bar, user menu, logout link |
| `_sidebar.php` | `print_sidebar($holu_portions)` |
| `_page_title.php` | Breadcrumb from `$holu_page_paths` |
| `_footer.php` | Footer markup |
| `_script.php` | JS bundle includes |
| `_additional_elements.php` | Global modals, toast containers |
| `_logout.php` | Session destroy handler |

### 10.10 Forgot-password partials

| File | Step |
|------|------|
| `www/f_p_parts/_email.php` | Enter email |
| `www/f_p_parts/_verify_code.php` | Enter verification code |
| `www/f_p_parts/_new_password.php` | Set new password |

---

## 11. Controllers & Business Logic

### 11.1 Controller inventory

| Controller | Entity / concern |
|------------|------------------|
| `controller_income.php` | Income CRUD, TMS approval, CRM sync, attachments, duplicates check |
| `controller_expense.php` | Expense CRUD, attachments, check numbers |
| `controller_exchange.php` | Exchange CRUD, edition tracking |
| `controller_transfer.php` | Transfer CRUD, approval |
| `controller_purchase.php` | Purchase CRUD, approval workflow |
| `controller_cash_reservation.php` | Cash reservation CRUD + approve |
| `controller_logistic_cash.php` | Logistic cash CRUD |
| `controller_category.php` | Categories |
| `controller_sub_category.php` | Sub-categories and field configuration |
| `controller_user.php` | Users and accessibility assignment |
| `controller_staff.php` | Staff (`stuff`) |
| `controller_parnter.php` | Partners (**filename typo**: `parnter`) |
| `controller_ajax.php` | Central AJAX dispatcher |
| `controller_excel.php` | Excel streaming export |

### 11.2 Modal types (typical per transaction controller)

Examples from `controller_expense.php`:

- `add_*_form`, `edit_*_form`, `delete_*_form`
- `filter_table`
- `view_attachment`, `view_full_info`
- `add_attachment_form`

### 11.3 Operations (typical per transaction controller)

Examples from `controller_income.php`:

| `flag_operation` | Action |
|------------------|--------|
| `add_income` | Insert income + additional_informations + optional attachments |
| `edit_income` | Update with `track_editions()` audit |
| `delete_income` | Soft delete with `track_deletions()` |
| `add_attachment` | Upload to `uploads/income_attachment/{holu_encode(id)}/` |
| `approve_tms_income_request` | Promote TMS row to income |
| `update_crm` | Push to external CRM tables (requires `$conn`) |

### 11.4 Duplicate prevention

`check_duplicate_income()`, `check_duplicate_expense()`, `check_duplicate_exchange()`, `check_duplicate_purchase()` in `_configuration.php` validate business rules before insert.

### 11.5 Edition and deletion tracking

- `track_editions($operation_type, $operation_array)` — writes field diffs to `transaction_editions`
- `track_deletions($operation_type, $operation_array)` — writes to `transaction_deletions`
- `check_in_use($type, $data_array)` — prevents delete when references exist

### 11.6 Attachments

Uploaded files stored under:

```
uploads/{income|expense|purchase|transfer}_attachment/{holu_encode(record_id)}/
```

Metadata in `attachments` table with `reference_type` and `reference_id`.

---

## 12. AJAX & Export Services

### 12.1 `controller_ajax.php`

**Entry:** `POST operation=<name>` (requires authenticated session via `_configuration.php`).

| Operation | Purpose |
|-----------|---------|
| `get_category_option` | HTML `<option>` list for categories |
| `get_sub_category_option` | HTML options for sub-categories |
| `markup_item` | Toggle CRM/QB/SIB/Ad (and RQB for transfers) markups |
| `edit_sib_number` | Inline update on incomes |
| `edit_accounting_note` | Inline note on incomes |
| `edit_check_number` | Inline update on expenses |
| `add_row` | Dynamic form row HTML |
| `configure_input_field` | Sub-category driven field config |
| `get_income_for_accouting` | Data for accounting report |
| `update_invoice` | Post-print invoice metadata update |
| `suggest_data` | Autocomplete for customer fields |
| `load_data_for_report_component` | Chart/table datasets (Balance, Transaction, Income, Expense, categories, etc.) |
| `get_sub_cat_conf` | Sub-category configuration JSON/HTML |
| `get_dashboard_closing_balance` | Province balance widget data |
| `get_dashboard_highest_expenses_*` | Top expenses widget |
| `get_dashboard_*_in_province` | Per-type counts by province |
| `get_dashboard_monthly_*` | Monthly line chart data (income, expense, purchase) |
| `handle_province_staff` / `handle_province_staff_edit` | Staff dropdown by province from `stuff` |

**Response format:** Mostly raw HTML or plain text/numbers — not a standardized JSON API envelope.

### 12.2 `controller_excel.php`

**Entry:** `GET excel_type=transaction_report` (+ filter query parameters mirroring `report_transaction.php`).

Uses **Spatie SimpleExcel** to stream `.xlsx` download. Filter SQL is duplicated from the transaction report page.

---

## 13. Print & Document Pipeline

### 13.1 Flow

```mermaid
sequenceDiagram
  participant User
  participant ListPage as list_income / report
  participant Print as print_receipt.php
  participant DB as MySQL
  participant Ajax as controller_ajax

  User->>ListPage: Click Print (if permitted)
  ListPage->>Print: GET incomes_id=holu_encode(id)
  Print->>DB: SELECT income
  Print->>DB: INSERT invoices
  Print->>User: HTML receipt + window.print()
  User->>Ajax: update_invoice
  Ajax->>DB: UPDATE invoices
```

### 13.2 Receipt content (`print_receipt.php`)

- Province-specific company address (Herat vs Kabul)
- Bank details (Islamic Bank of Afghanistan, USD/AFN accounts, SWIFT)
- Customer data from `additional_informations`
- Bill number extension (e.g. `HRT` for Herat)
- Inline CSS with `@media print` rules
- Auto-print via JavaScript

### 13.3 Voucher content (`print_voucher.php`)

- Supports Expense, Purchase, Transfer reference types
- Same invoice tracking pattern
- Voucher-specific layout and labels

### 13.4 Client-side PDF

`convert_chart_to_pdf()` in `custom.js` uses jsPDF to export Chart.js canvas from dashboard — supplementary to server print flow.

---

## 14. Frontend Architecture

### 14.1 Layout structure

- **Wrapper:** `#wrapper` with dark left sidebar (`left-side-menu-dark`)
- **MetisMenu** sidebar (`metismenu` class) generated server-side
- **Content area:** `content-page` > `container-fluid`
- **Modals:** `#general_lg`, `#general_sm` (in `_additional_elements.php`) filled by AJAX

### 14.2 Key JavaScript (`www/assets/js/custom.js`)

| Function | Role |
|----------|------|
| `load_modal()` | AJAX load modal body from controller |
| `reload_js()` | Re-init datepicker, Select2 after modal inject |
| `get_category_option()` | Cascade category dropdown |
| `specify_rate()` | AFN rate locked to 1 |
| `disable_form_submit_btn()` | Prevent double submit |
| `convert_chart_to_pdf()` | jsPDF export |

### 14.3 Filtering & pagination

- Filters stored via `set_filtering_data()` — builds `$holu_filtering_data` SQL fragment and `$holu_filtering_array` for UI badges
- Pagination: `$holu_num_record_per_page = 10`, OFFSET/LIMIT queries

### 14.4 ID encoding in URLs

`holu_encode()` / `holu_decode()` — double `base64_encode` / `base64_decode` for obfuscating IDs in print links (not cryptographic security).

---

## 15. Shared Library (`lib/_configuration.php`)

### 15.1 `$holu_portions` menu tree

Single array (~1,600 lines) defining:

- Sidebar structure (6 top-level groups)
- Every permission path for operations
- Icons (Font Awesome classes)
- URLs for navigable items

**Top-level sidebar groups:**

1. **Home** — `home.php`
2. **Transaction** — Income, Expense, Exchange, Transfer
3. **Logistic** — Cash Reservations, Purchase, Logistic Cash report
4. **Requests** — Approval queues (cash, purchase, include, transfer, CRM/TMS)
5. **Reports** — Transactions, Components, Accounting, Edition, Deletion, Print audit, Suspicious
6. **Management** — Categories, Sub-categories, Logistic cashes, Users, Staff, Partners

Functions `print_sidebar()`, `print_access_points()`, `print_access_provinces()`, `print_access_sub_categories()`, `print_access_logistic_cashes()` render UI from this tree.

### 15.2 Helper function catalog

| Function | Purpose |
|----------|---------|
| `holu_encode` / `holu_decode` | ID obfuscation |
| `holu_escape` | `trim` + `htmlspecialchars` (output escaping; not SQL parameterization) |
| `check_access` | ACL check against session string |
| `get_col` | Generic single-value lookup by table/column/key |
| `get_category_option` / `get_sub_category_option` | Build select HTML |
| `get_currency_option` / `get_province_option` / `get_transaction_type_option` | Enum dropdowns |
| `get_markup_option` | Markup permission-aware controls |
| `get_logistic_cash_option` / `get_user_option` / `get_employee_option` | Entity dropdowns |
| `set_filtering_data` | Session/query filter builder (large switch) |
| `set_pagination` / `set_page_numbers` | LIMIT/OFFSET math |
| `get_table_header` | Table title with counts and active filters |
| `set_province_portion` / `set_sub_category_portion` / `set_logistic_cash_portion` | SQL scope fragments |
| `set_markups` / `get_markups` | Markup HTML for rows |
| `add_row` | Dynamic additional-information rows in forms |
| `check_duplicate_*` | Pre-insert validation per transaction type |
| `track_editions` / `track_deletions` | Audit trail writers |
| `check_in_use` | Referential guard before delete |
| `get_additional_information_items` / `get_ai_input` / `print_ai_labels` | Dynamic form fields |
| `get_staff` / `get_partner` | Dropdown data |
| `get_year_options` / `get_month_options` | Date filter helpers |
| `escape_url_injection` | Sanitize portion URLs in menu tree |
| `print_sidebar` | Recursive sidebar HTML |

---

## 16. Workflows & Approval States

### 16.1 Cash reservation

1. User creates reservation in `list_cash_reservation.php` → `cash_reservations` (pending).
2. Approver uses `report_cash_reservation.php` → sets `is_approved='1'`, `approve_date`, `approved_by`.

### 16.2 Purchase

1. Create in `list_purchase.php`.
2. Approve in `report_purchase.php` → `is_approved`.
3. Include in `report_purchase_include.php` → `is_included` (accounting inclusion step).

### 16.3 Transfer

1. Create in `list_transfer.php`.
2. Approve in `report_transfer.php`.

### 16.4 TMS / CRM income request

1. Data originates from `tms_customers` / request queue.
2. `report_tms_income_request.php` lists pending requests.
3. `approve_tms_income_request` in `controller_income.php` creates `incomes` row and links via `income_request_approvals`.
4. Optional print receipt from request queue.

### 16.5 Transaction lifecycle (all types)

```
Create → (optional approvals) → Markups (CRM/QB/SIB/Ad) → Reports/Accounting
       → Edit (→ transaction_editions)
       → Delete soft (→ transaction_deletions)
       → Print (→ invoices)
```

---

## 17. External Integrations

| Integration | Mechanism | Status in repo |
|-------------|-----------|----------------|
| **TMS customers** | Tables `tms_customers`, `income_request_approvals` in same `holu` DB | Active in code |
| **CRM billing (Herat)** | `update_crm` → `customers`, `payments` via `$conn` | `$conn` not defined in repo |
| **CRM billing (other provinces)** | `pr_customers`, `pr_payments` | Same |
| **Email** | PHPMailer for password reset | Active |
| **QuickBooks / SIB / Ad** | Markup flags only — no direct API calls in PHP | Manual/process tracking |

---

## 18. Security Model

### 18.1 Apache `.htaccess`

- `Options -Indexes` — disable directory listing
- **Hotlink protection** — static assets only served with allowed Referer (localhost:6431/holu, 172.27.86.14:6431/holu)
- **Block** direct browsing of `/uploads` and `/lib`
- **Block** known bad bots via User-Agent rules
- **Deny direct HTTP access** to `_db.php` and `_configuration.php` (allow only internal redirect)

### 18.2 Application security

| Area | Current state | Recommendation |
|------|---------------|----------------|
| Passwords | MD5 | Migrate to `password_hash()` / bcrypt |
| SQL | Mix of prepared statements and string interpolation | Standardize on prepared statements |
| XSS | `holu_escape` on some outputs | Consistent escaping on all user-derived HTML |
| CSRF | No tokens on forms | Add CSRF tokens for state-changing POSTs |
| ID in URLs | Base64 encoding | Use signed tokens or authorize server-side only |
| DB credentials | Hardcoded in `_db.php` | Environment variables outside web root |
| ACL | Substring match on session string | Normalize paths; enforce on every controller operation server-side |

### 18.3 Session gate

All `www/` pages except logout require `_configuration.php`, which redirects unauthenticated users to login. Controllers included from AJAX also use this gate.

**Important:** UI `check_access()` hiding buttons is **not sufficient** — controllers should verify permissions on every `flag_operation` (verify per controller when hardening).

---

## 19. Deployment & Operations

### 19.1 Requirements

- Apache with `mod_rewrite` (for `.htaccess`)
- PHP with PDO MySQL extension
- MySQL 5.x/8.x on port **3308** (or update `lib/_db.php`)
- Writable `uploads/` directory

### 19.2 Configuration steps

1. Clone/copy project to web root (e.g. `d:\wamp\www\holu`).
2. Create MySQL database `holu` and import schema (external SQL dump — not in repo).
3. Set credentials in `lib/_db.php` (use secure storage in production).
4. Ensure `uploads/` exists and is writable by the web server user.
5. Configure PHPMailer SMTP in `forgot_password.php` for email reset.
6. Access via `http://<host>:<port>/holu/login.php`.

### 19.3 Git ignore policy

- `uploads/` — user files
- `*.sql` — database dumps
- `.env` — listed but **not used** by application code (legacy template entry)

---

## 20. Technical Debt & Gaps

| Issue | Description |
|-------|-------------|
| **No schema in repo** | Database structure only in live DB |
| **Duplicated report SQL** | `report_transaction.php`, `controller_excel.php`, `report_suspicious_transaction.php` share filter logic |
| **Fat files** | `_configuration.php` and `controller_income.php` are very large and hard to test |
| **MD5 passwords** | Legacy hashing |
| **Mixed SQL styles** | Injection risk on interpolated queries |
| **`$conn` undefined** | CRM sync may be broken without external config |
| **`report_comment.php` orphan** | Not in sidebar menu; may reference missing `get_unchecked_comment()` |
| **Filename typo** | `controller_parnter.php` |
| **Typo paths in ACL** | e.g. `edit_check_nnumber`, `view_commnet`, `print_vocher` — paths must match exactly in DB |
| **No automated tests** | No PHPUnit or integration tests in repo |
| **No API versioning** | AJAX contract is implicit |

---

## 21. Complete File Index

### 21.1 Root

| File | Type |
|------|------|
| `index.php` | Redirect |
| `login.php` | Auth |
| `forgot_password.php` | Auth recovery |
| `.htaccess` | Server config |
| `.gitignore` | Git rules |
| `README.md` | Minimal readme |
| `Full_holu_docs.md` | This documentation |

### 21.2 `lib/`

| File | Type |
|------|------|
| `_db.php` | Database connection |
| `_configuration.php` | Bootstrap + helpers + RBAC |
| `lib/Zebra_Pagination.php` | Third-party pagination |
| `PHPMailer/**` | Email library |
| `lib/Excel_Generator_Library/**` | Excel export vendors |

### 21.3 `www/` — Pages (26 navigable + 2 print)

`home.php`, `list_income.php`, `list_expense.php`, `list_exchange.php`, `list_transfer.php`, `list_cash_reservation.php`, `list_purchase.php`, `report_logistic_cash.php`, `report_cash_reservation.php`, `report_purchase.php`, `report_purchase_include.php`, `report_transfer.php`, `report_tms_income_request.php`, `report_transaction.php`, `report_component.php`, `report_accounting.php`, `report_transaction_edition.php`, `report_transaction_deletion.php`, `report_transaction_print.php`, `report_suspicious_transaction.php`, `report_comment.php`, `list_category.php`, `list_sub_category.php`, `list_logistic_cash.php`, `list_user.php`, `list_staff.php`, `list_partner.php`, `print_receipt.php`, `print_voucher.php`

### 21.4 `www/` — Controllers (14)

`controller_income.php`, `controller_expense.php`, `controller_exchange.php`, `controller_transfer.php`, `controller_purchase.php`, `controller_cash_reservation.php`, `controller_logistic_cash.php`, `controller_category.php`, `controller_sub_category.php`, `controller_user.php`, `controller_staff.php`, `controller_parnter.php`, `controller_ajax.php`, `controller_excel.php`

### 21.5 `www/` — Layout & auth

`_head.php`, `_navbar.php`, `_sidebar.php`, `_page_title.php`, `_footer.php`, `_script.php`, `_additional_elements.php`, `_logout.php`

### 21.6 `www/f_p_parts/`

`_email.php`, `_verify_code.php`, `_new_password.php`

### 21.7 `www/assets/` (summary)

- `css/` — Bootstrap, app theme, custom
- `js/` — vendor bundle, app.js, custom.js, page scripts
- `images/` — logos, avatars
- `fonts/` — icon font files
- `libs/` — DataTables, Select2, treeview, etc.
- `additional/` — Chart.js, bootoast, zebra pagination styles

---

## Appendix A — Sidebar map (quick reference)

```
Home
Transaction
  ├── Income          → list_income.php
  ├── Expense         → list_expense.php
  ├── Exchange        → list_exchange.php
  └── Transfer        → list_transfer.php
Logistic
  ├── Cash Reservations → list_cash_reservation.php
  ├── Purchase          → list_purchase.php
  └── Logistic Cash     → report_logistic_cash.php
Requests
  ├── Cash Reservation  → report_cash_reservation.php
  ├── Purchase Approve  → report_purchase.php
  ├── Purchase Include  → report_purchase_include.php
  ├── Transfer          → report_transfer.php
  └── CRM Requests      → report_tms_income_request.php
Reports
  ├── Transactions           → report_transaction.php
  ├── Components             → report_component.php
  ├── Accounting             → report_accounting.php
  ├── Transaction Edition    → report_transaction_edition.php
  ├── Transaction Deletion   → report_transaction_deletion.php
  ├── Transaction Print      → report_transaction_print.php
  └── Suspicious Transaction → report_suspicious_transaction.php
Management
  ├── List of Categories     → list_category.php
  ├── List of Sub Categories → list_sub_category.php
  ├── Logistic Cashes        → list_logistic_cash.php
  ├── Users                  → list_user.php
  ├── Staff                  → list_staff.php
  └── Partners               → list_partner.php
```

---

## Appendix B — Glossary

| Term | Meaning |
|------|---------|
| **Holu** | Internal finance system name |
| **Ariyabod** | Organization (Ariya Bod Technology Service) |
| **Province** | Branch region (Kabul, Herat, etc.) |
| **SIB** | Regulatory/banking reference number tracked per transaction |
| **Markup** | Boolean flag that a record was processed in an external system |
| **TMS** | Telecom/customer management billing source for income requests |
| **Logistic cash** | Physical cash pool used for purchases and reservations |
| **Include (purchase)** | Post-approval step marking purchase in accounts |
| **AII** | Additional Information Item — configurable metadata field |
| **EAV** | Entity-Attribute-Value pattern (`additional_informations`) |

---

*End of Full Holu Documentation*
