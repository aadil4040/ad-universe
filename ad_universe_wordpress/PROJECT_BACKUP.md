# AD Universe — WordPress + WooCommerce Project Backup Summary

**Backup Date:** 2026-12-09 (IST)  
**Project Folder:** `C:/Users/RIPAN/.gemini/antigravity/scratch/ad_universe_wordpress` (Android APK Source: `C:/Users/RIPAN/.gemini/antigravity/scratch/ad_universe_mobile_apks`)  
**Current Completed Release:** `v9.0.0` (`AD_UNIVERSE_CORE_VERSION = 5.4.0`, **Service Operations, Interactive Dispatch Map & GPS, Master Skill Categories, 5-Step Field Flow, Repeat Complaint Linking & Role-Isolated 3-Way Chat**)  
**Upload-Ready ZIP & APK Folder:** `C:/Users/RIPAN/Downloads/AD_Universe_WP_Upload_Ready` (checksums verified in `SHA256_CHECKSUMS_wp_ad_universe.txt` & `SHA256_CHECKSUMS_apks.txt`; rebuilt `wp-content/plugins/ad-universe-core.zip` & `wp-content/themes/ad-universe-theme.zip` for v9.0.0)  
**Operating Standard:** TITAN V1 (`my_new_agent`) + Workspace Rules (`AGENTS.md`) + `security-idor-audit`

---

## Release v9.0.0 — Service Operations, Live Dispatch Map & GPS, Master Categories, Field Flow & 3-Way Chat (`5.4.0`, 2026-12-09)

### Summary of Changes
1. **Interactive Live Dispatch Map & Technician Duty Punch-In/Out GPS (`functions.php`, `includes/views/dispatch.php`, `theme.js`, `service-dispatch.js`, `service-dispatch.css`, `class-ad-erp-api.php`):**
   - Replaced the frozen pointer-locked Google Maps `<iframe>` reload pattern with an interactive Leaflet map (`v1.9.4`, persisted `_fullLeafletMap` / `_miniLeafletMap`, no-refresh live marker updates via `refreshDispatchMapMarkers()`, plus an interactive drag-pan / wheel-zoom `.ad-panzoom-stage` offline fallback).
   - Added async browser geolocation centering (`_requestSessionGeolocation()`, `centerMapOnSession()`, `fitAllVadodaraPins()`) that keeps wider Vadodara area pins visible within bounds.
   - Added distinct map markers: motorcycle/bike icons (`fa-motorcycle`) for Live Technicians (Online/Offline status) and home icons (`fa-house`) for Open Complaints, with floating popup info cards and one-click category-matched `Assign` buttons (`assignFromMap()`).
   - Updated `AD_Universe_ERP_API::dispatch('tech_attendance')` and `ADERP.techStartDuty` / `ADERP.techEndDuty` to capture `lat`/`lng` on Punch-In and Punch-Out and persist `last_lat`, `last_lng`, `last_ping_at` on `ad_technicians`, plus exposed `lastPingAt` and `dispatch_category` in `sync_dispatch_state`.
2. **Master Skill Categories & Technician 5-Step Field Workflow (`class-ad-security.php`, `class-ad-portal-ui.php`, `class-ad-suite-ui.php`, `class-ad-erp-api.php`, `class-ad-technician-pwa.php`, `theme.js`, `service-dispatch.js`):**
   - Added `AD_Universe_Security::get_master_category_choices()` (`category_brand` + `appliance_category`), linked `#adCreatePortalUserForm` (`#adStaffTechCatsWrap` checkboxes) and `#adAdminNewTicketForm` / `#adDispatchAssign` / Map Inspector strictly to Master Appliance Categories.
   - Replaced fallback mismatch re-enabling in `ADERP.filterAssignTechOptions()`, `ADERP.filterNewTicketTechs()`, `suggest()`, and `AD_Universe_ERP_API::assign_dispatch_technician()` (using `AD_Universe_ERP_API::categories_match()`).
   - Implemented an offline ISO/IEC 18004 Byte-Mode QR Matrix + GF(256) Reed-Solomon SVG encoder (`_qrBuildMatrix()` / `generateUpiQrSvg()`) for real scannable UPI QR generation.
   - Upgraded `openTechJobDossier()` and `verifyTechOtpAndClose()` to step-by-step workflow (`Assigned -> Accepted -> In-Progress -> OTP Verification -> Completed`), showing tech stock deductions, office bill approval (`decide_part`, `generate_bill_from_complaint` using complaint `service_charge`), and linked repeat history.
3. **Repeat Complaint Linking & Role-Isolated 3-Way Chat (`ad-universe-core.php`, `class-ad-activator.php`, `tests/preview_wpdb.php`, `class-ad-portal-ui.php`, `class-ad-customer-pwa.php`, `class-ad-erp-api.php`, `theme.js`, `ad-redesign.js`, `tests/verify_wp_suite.php`):**
   - Bumped `AD_UNIVERSE_CORE_VERSION` to `5.4.0` and added `parent_complaint_id` schema column + index in `ad_complaints` (`class-ad-activator.php`, `tests/preview_wpdb.php`).
   - Added `"Link Previous / Original Complaint"` (`#adJobParentCompSelect`, `#adCustBookParentCompSelect`, `parent_complaint_id` IDOR-validated by `company_id` & `customer_id`) and returned past work performed & wholesale-stripped spare parts as `parent_complaint` inside `get_complaint_detail`.
   - Upgraded `get_complaint_detail`, `add_complaint_message`, `openComplaintDetail()`, and `openTechJobDossier()` into role-isolated threads (`Customer <-> Office` vs `Technician <-> Office`): Customers see only `customer` messages (`engineer_remark` scrubbed from serialized `custom_fields_json`), Technicians see only `technician` / `internal` remarks (zero customer chat exposed), and Office/Admin sees both segmented panels side-by-side (`ad-three-way-chat-grid`).
   - Added Hindi (`hi`) & Gujarati (`gu`) i18n keys in `ad-redesign.js` and **Test 39** in `tests/verify_wp_suite.php`.

### Verification Summary (`v9.0.0`)
- **Python Static Validation & Packaging (`verify_and_zip.py`):**
  - `PHP_OK` across all 12 checked PHP files (`depth=0`), `JS_OK` (`theme.js`, `service-dispatch.js`, `ad-redesign.js`), `CSS_OK` (`customer-pwa.css`, `service-dispatch.css`), `INVARIANTS_OK`.
  - Rebuilt [ad-universe-core.zip](file:///C:/Users/RIPAN/.gemini/antigravity/scratch/ad_universe_wordpress/wp-content/plugins/ad-universe-core.zip) (`21` files, `1,119,782` bytes) and [ad-universe-theme.zip](file:///C:/Users/RIPAN/.gemini/antigravity/scratch/ad_universe_wordpress/wp-content/themes/ad-universe-theme.zip) (`82` files, `6,198,801` bytes) with POSIX `/` entry paths (`testzip() is None`).
- **Environment Limitation (Unverified at Runtime):** `php.exe` and `node` are not installed in this Windows environment; `php -l`, `php tests/verify_wp_suite.php`, live MySQL `dbDelta()`, and live browser tests remain to be run on the PHP/WordPress server.

---

## Release v8.9.0 — Customer Portal Decoupled Navigation, Actionable Home & Mandatory 1–5 Star Review (`5.3.0`, 2026-12-09)

### Summary of Changes
1. **Mandatory 1–5 Star Rating Auto-Prompt & Dismiss Lock (`class-ad-customer-pwa.php`, `theme.js`, `customer-pwa.css`):**
   - Emitted `window.AD_CUST_PENDING_REVIEW_ID` in `AD_Universe_Customer_PWA::render_app()` for unrated closed / OTP-verified service requests (`$pending_review_row`).
   - Updated `theme.js` (`DOMContentLoaded`) to automatically open `ADERP.openComplaintDetail(window.AD_CUST_PENDING_REVIEW_ID)` when a pending mandatory review exists, and bound `cancel` (Escape key) + backdrop click guards (`adRevLockBound`) on `#adCompDetailModal` so dismissal is blocked until submission.
   - Styled `#adCompDetailCloseBtn.is-locked` (`.ad-erp-action.is-locked` in `customer-pwa.css`), and updated `submitComplaintReview()` in `theme.js` to clear `window.AD_CUST_PENDING_REVIEW_ID`, unlock close controls, and update live card `.ad-cust-rate-pill` badges on `[data-cust-comp-id]` / `[data-cust-ticket-id]` rows while routing `>= 4` stars to Google Reviews and saving `1–3` stars privately.
2. **Actionable Home Dashboard & Multi-Bill Dynamic UPI Switcher (`class-ad-customer-pwa.php`, `theme.js`, `customer-pwa.css`):**
   - Upgraded `#adCustHomeTicketsCard` to list up to 2 clickable active tickets (`ad-cust-dash-ticket-link`) opening `ADERP.openComplaintDetail()` directly and displaying completion OTP hints alongside the `Track Tickets` button.
   - Kept notifications decoupled from Home behind the top Bell icon (`#adCustNotifBellBtn` -> `#adCustScreenNotifications`), clickable `My Appliances` cards opening `ADERP.openApplianceHistory()`, and `#adCustHomeDueBillCard` `Pay Now` trigger.
   - Enhanced `openCustomerPaySheet()` (`theme.js` + `.ad-cust-pay-bill-tabs` in `customer-pwa.css`) with a quote-safe bill selector (`data-bill-*`) when a customer has multiple unpaid invoices so each tap regenerates the live dynamic UPI QR, amount, Razorpay link, and UTR form.
3. **Decoupled Route Aliases, Company Admin Promo Controls & i18n (`theme.js`, `class-ad-suite-ui.php`, `ad-redesign.js`):**
   - Normalized tab/hash aliases (`#pay-bills`, `#pay`, `#invoices`, `#billing`, `#jobs`, `#appliance-history`, `#appliances`) across `ADERP.switchTab`, `ADERP.openCustPwaTab`, and `syncCustHash`.
   - Extended inline `promo_banner` edit controls in `AD_Universe_Suite_UI` (`#adMastersTable`) with `meta_cta_target`, `meta_accent` (`warm`, `teal`, `indigo`, `emerald`), and `meta_image_url`.
   - Added Hindi (`hi`) and Gujarati (`gu`) `I18N_MAP` entries in `ad-redesign.js` and extended `Test 32` assertions in `tests/verify_wp_suite.php`.

### Verification Summary (`v8.9.0`)
- **Python Static Lexer, Invariants & Package Build (`verify_and_zip.py`):**
  - `PHP_OK`: `class-ad-customer-pwa.php`, `class-ad-suite-ui.php`, `verify_wp_suite.php` (`depth=0`).
  - `JS_OK`: `theme.js` (`278,020` bytes), `ad-redesign.js` (`201,799` bytes).
  - `CSS_OK`: `customer-pwa.css` (`32,689` bytes, `205` blocks).
  - `INVARIANTS_OK` & `ZIP_OK`: Rebuilt `ad-universe-core.zip` (`21` files, `1,117,173` bytes) and `ad-universe-theme.zip` (`82` files, `6,190,631` bytes) with POSIX `/` paths and verified `testzip() is None`.
- **Environment Limitation (Unverified at Runtime):** `php.exe` and `node` are not installed in this Windows environment; `php -l`, `php tests/verify_wp_suite.php`, and live WordPress browser tests remain to be executed on the target PHP runtime.

---

## Release v8.8.0 — Multi-Branch Hierarchy, Centralized Seat Pool & Inter-Branch Stock Transfers (`5.3.0`, 2026-12-09)

### Summary of Changes
1. **Two-Tier Company -> Branch Database Schema & Migration (`ad-universe-core.php`, `class-ad-activator.php`, `preview_wpdb.php`):**
   - Bumped `AD_UNIVERSE_CORE_VERSION` to `5.3.0` to trigger automatic `AD_Universe_Activator::activate()` schema upgrade on initialization.
   - Added `{$prefix}ad_branches` (`UNIQUE KEY uniq_comp_branch_code (company_id, branch_code)`) and `{$prefix}ad_stock_transfers` (`In-Transit` -> `Received` / `Cancelled`) DDLs in `get_all_table_ddls()`.
   - Scoped operational tables with `branch_id` (`ad_service_bookings`, `ad_customers`, `ad_appliances`, `ad_technicians`, `ad_complaints`, `ad_inventory`, `ad_stock_movements`, `ad_part_submissions`, `ad_amc_contracts`, `ad_invoices`, `ad_leads`, `ad_purchases`, `ad_employee_stock`, `ad_scheduled_services`) plus `from_branch_id`, `to_branch_id`, `sku_code` on `ad_stock_movements`.
   - Upgraded `ad_inventory` SKU uniqueness from `(company_id, part_code)` to `(company_id, branch_id, part_code)` in `maybe_upgrade_columns()` so each branch tracks independent stock balances for the same SKU.
   - Added `ensure_all_company_hq_branches()` in `install_tables()` and auto-HQ provisioning inside `save_company`/`create_company`, `convert_owner_lead_to_trial`, and `handle_public_trial_signup`, plus synced SQLite schema/seeds in `tests/preview_wpdb.php`.
2. **Company Code + Branch Code Login & Branch-Level Data Isolation (`class-ad-security.php`, `class-ad-portal-auth.php`, `modals.php`, `class-ad-customer-pwa.php`, `class-ad-technician-pwa.php`, `theme.js`):**
   - Added `get_company_branches()`, `get_hq_branch()`, `ensure_company_hq_branch()`, `resolve_branch_by_code()`, `resolve_branch_by_id()`, `get_user_assigned_branch_id()`, `is_company_hq_or_admin_scope()`, `get_active_branch_scope()`, `branch_sql_condition()`, `row_matches_branch_scope()`, and `resolve_write_branch_id()`.
   - Updated `attempt_wp_login()`, `handle_ajax_login()`, OTP verification, login shortcode (`adPortalBranchCode`), login modal (`adLoginBranchCode`), and Customer/Technician PWAs + `theme.js` (`handleAuthSubmit`, `submitPortalOtp`) to authenticate cleanly with `Company Code` + optional/auto-resolved `Branch Code` + `User ID & Password`, blocking invalid or cross-branch logins for branch-restricted users with `403`.
   - Enforced strict server-side `branch_id` isolation across `global_search`, `get_customer_360`, `get_complaint_detail`, `get_appliance_history`, `update_customer`, `update_complaint`, `assign_dispatch_technician`, `sync_dispatch_state`, `save_customer`, `book_complaint`, `save_technician`, `save_inventory`, `update_inventory`, `toggle_inventory_status`, `create_invoice`, `decide_part`, `create_purchase`, `stock_adjust_transfer`, `employee_stock_tx`, `get_dashboard_data()`, `extend_dashboard_data()`, and `handle_csv_export()`. Sub-branch staff cannot override scope via request parameters; HQ Company Admins can switch active branch or view All Branches (Consolidated HQ).
3. **Centralized Shared User License Pool Across Branches (`class-ad-security.php`, `class-ad-erp-api.php`, `class-ad-suite-api.php`, `class-ad-portal-ui.php`):**
   - Updated `AD_Universe_Security::get_company_seat_usage()` to calculate active Staff + Admins + Technicians across all branches of `company_id` against `ad_companies.max_users`, returning per-user `branch_id`/`branch_code`/`branch_name` and `branch_counts`.
   - Updated `create_portal_user`, `save_technician`, `toggle_staff_status`, `toggle_technician_status`, and `#adSysPaneCreateUser` UI to assign users cleanly to branches (`_ad_branch_id` + `ad_technicians.branch_id`), display live `X / Y Users Active across all branches`, and enforce `409` license pool limits across all branches combined.
4. **Branch Management, Inter-Branch Stock Transfers & Audit Ledger (`class-ad-suite-api.php`, `class-ad-portal-ui.php`, `dispatch.php`, `theme.js`, `ad-redesign.js`):**
   - Implemented `save_branch`, `toggle_branch_status` (protecting HQ from deactivation & enforcing `max_branches` / unique `branch_code`), and `switch_active_branch`.
   - Implemented `create_stock_transfer` (`In-Transit` dispatch with instant source branch stock deduction & `transfer_out` movement row), `receive_stock_transfer` (destination branch/Admin acceptance with atomic `status = 'In-Transit'` guard against duplicate receipt, destination SKU lookup/auto-creation, stock addition & `transfer_in` movement row), and `cancel_stock_transfer` (stock restoration + `transfer_cancel_in`).
   - Added Topbar `#adTopBranchSwitcher` / `#adBranchLockBadge`, `#adSysPaneBranches`, `#adInvPaneTransfer`, `#adInvPaneLedger` (immutable `ad_stock_movements` viewer), JS helpers in `theme.js`, Hindi & Gujarati translations in `ad-redesign.js`, and **Test 38** in `tests/verify_wp_suite.php`.

### Verification Summary (`v8.8.0`)
- **Static Delimiter & Structure Check (`python.exe` custom PHP/JS lexer across all 15 modified files):** `OK` on every modified PHP and JS file, `Test 38` verified in `tests/verify_wp_suite.php` (4,092 lines), and rebuilt `ad-universe-core.zip` (21 files) + `ad-universe-theme.zip` (82 files) with POSIX `/` entry paths.
- **Environment Limitation (Unverified at Runtime):** Neither `php.exe` nor `node` is installed in this Windows shell environment, so `php -l`, `php tests/verify_wp_suite.php`, live MySQL `dbDelta()`, and interactive browser E2E checks could not be executed here and remain to be executed on the target PHP/WordPress runtime.

---

## Release v8.7.3 — Multi-Tenant Global Search, Detail Fetch IDOR & Slug/Workspace Isolation (2026-12-09)

### Summary of Changes
1. **Strict URL Slug, Owner vs Tenant Context & AJAX Tenant Resolution (`ad-universe-core.php`, `class-ad-security.php`, `class-ad-portal-auth.php`):**
   - Added `ad_universe_extract_slug_from_uri()`, `ad_universe_resolve_company_by_slug_string()`, and `ad_universe_resolve_company_from_ajax_context()` so tenant portal routes (`/<company-slug>/admin/`, etc.) and `admin-ajax.php` / `admin-post.php` requests propagate and resolve the target company slug consistently while ignoring `?ad_portal=owner` / `/owner-portal` owner requests.
   - Updated `AD_Universe_Security::get_company_id()` so non-owner tenant users are strictly locked to their `_ad_company_id` meta (never overridable via URL slug, `company_slug`, or `_ad_owner_inspect_company_id`), while Verified Platform Owners / unbound Super Admins resolve the active request URL slug or AJAX `company_slug`/`HTTP_REFERER` slug **first** (overriding stale `_ad_owner_inspect_company_id = 1`).
   - Updated `AD_Universe_Portal_Auth::render_login_shortcode()` so logged-in non-owner tenant users visiting a different company's `/<slug>/...` URL see `Tenant Access Restricted` with a link back to their own workspace.
   - Added rewrite registration/flush calls (`ad_universe_register_slug_rewrites()`, `flush_rewrite_rules(false)`) in `convert_owner_lead_to_trial()` (`class-ad-suite-api.php`) and `handle_public_trial_signup()` (`class-ad-portal-auth.php`).
2. **Scoped Server-Side `global_search` & Cross-Tenant Detail IDOR Guards (`class-ad-erp-api.php`):**
   - Added `op = 'global_search'` in `AD_Universe_ERP_API::dispatch()`:
     - On Owner Portal (`platform` role / `portal_context = 'owner'` for verified owners), searches strictly `ad_companies` (`name`, `company_code`, `owner_email`, `company_slug`) and returns empty `customers`, `tickets`, and `appliances`.
     - On Tenant Portals (`admin`, `crm`, `billing`, `technician`, `customer`), strictly filters every customer, complaint/ticket, and appliance query by `WHERE company_id = %d` (with role-appropriate RBAC checks and additional `technician_id` / `customer_id` row scoping).
   - Hardened `get_customer_360`, `get_complaint_detail`, and `get_appliance_history` to deny `platform` owner-only portal context, enforce `company_id = %d`, support `ticket_no` / `customer_code` lookups strictly scoped by `AND company_id = %d`, and add `AND i.company_id = ps.company_id` / `inv.company_id = ps.company_id` join conditions.
3. **Owner Portal & Clean New Company Workspace Dashboard Isolation (`class-ad-erp-api.php`, `class-ad-suite-api.php`, `class-ad-portal-ui.php`):**
   - Short-circuited `AD_Universe_ERP_API::get_dashboard_data('platform', ...)` and `AD_Universe_Suite_API::extend_dashboard_data(..., 'platform', ...)` so the Dedicated Owner Portal (`?ad_portal=owner` / `/owner-portal`) never queries or exposes Company #1's tenant tables (`customers`, `complaints`, `appliances`, `invoices`, `scheduled_services`, etc.).
   - Updated `AD_Universe_Portal_UI::render_workspace()` & `get_grouped_nav()` to emit `data-portal-role`, `data-company-id`, `data-company-slug`, propagate `company_slug` in CSV/XLSX export URLs, keep Owner Portal navigation restricted to `Platform Owner (Private)` with zero tenant JS indexes (`AD_CUSTOMER_INDEX = []`, `AD_APPLIANCE_INDEX = []`) and owner search placeholder (`Search company name, code or owner email…`), and avoid non-zero donut fallback percentages when `count($customers) === 0` / `count($complaints) === 0`.
   - Verified `save_company` (`create_company`), `convert_owner_lead_to_trial`, and `handle_public_trial_signup` never clone or seed operational demo records (customers, complaints, appliances, inventory, invoices, technicians).
4. **Frontend Tenant Propagation & Global Search Separation (`theme.js`, `service-dispatch.js`, `ad-redesign.js`):**
   - Updated `ADERP._send()` (`theme.js`) to attach `company_slug` and `portal_role` from `.ad-portal-shell` and include `'global_search'` in `isReadOnly`.
   - Updated `adGlobalTopSearch` (`service-dispatch.js`, `ad-redesign.js`) to search only companies (`AD_OWNER_COMPANIES` + debounced `global_search` with `portal_context: 'owner'`) when `data-portal-role="platform"`, and tenant-scoped entities (`AD_CUSTOMER_INDEX`, `AD_APPLIANCE_INDEX`, `[data-job]`, + debounced server `global_search`) when inside a tenant workspace.

5. **Enforce Subscription/Trial Expiry & Complete Company Data Reset (`class-ad-security.php`, `class-ad-portal-auth.php`, `class-ad-portal-ui.php`, `class-ad-suite-api.php`):**
   - Extended `AD_Universe_Security::is_company_subscription_valid()` to validate `status === 'active'`, `valid_until` / `valid_to`, and 14-day trial expiration (`is_trial` + `trial_started_at`).
   - Enforced `is_company_subscription_valid()` on every tenant portal load in `AD_Universe_Portal_Auth::render_login_shortcode()` and `AD_Universe_Portal_UI::render_workspace()` (rendering a `"Subscription Expired"` screen while keeping `?ad_portal=owner` / `platform` accessible).
   - Updated `reset_company_data` in `class-ad-suite-api.php` to wipe all 36 company-scoped tables including `ad_technicians` and `ad_user_permissions`, and delete non-admin/staff/technician/customer WordPress users linked to that `company_id` while preserving the `ad_companies` record and primary Company Admin user.

6. **UI Color System, Light/Dark Mode & Per-Company White-Label Branding (`dashboard-crm.css`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `class-ad-portal-ui.php`):**
   - Added smooth CSS color/background/border transitions across `.ad-portal-shell`, `.ad-portal-rail`, `.pub-bar`, `.ad-kpi-card`, `.ad-white-card`, `.ad-erp-card`, `.ad-status-pill`, `.ad-erp-table`, and `.detail-buy-button` in `dashboard-crm.css`, using `:root` / `html[data-theme="dark"]` and `html[data-theme="light"]` tokens persisted via `localStorage` (`ad_theme`).
   - Added `brand_primary_color`, `brand_accent_color`, and `brand_logo_url` to Company Master Settings (`save_company_settings` in `class-ad-suite-api.php` & form inputs in `class-ad-suite-ui.php`), scoped per `company_id`, and applied them dynamically in `AD_Universe_Portal_UI::render_workspace()` to `.ad-portal-shell` CSS variables (`--ad-accent`, `--ad-kpi-num`, `--ad-accent-hover`), sidebar logo, and `window.AD_PORTAL_COMPANY`.

7. **Technician Portal & Dispatch Workflow Audit (`class-ad-erp-api.php`):**
   - Verified `company_id` isolation across `tech_attendance`, `tech_gps_ping` (`navigator.geolocation.watchPosition` in `theme.js`), `openDispatchMapModal` + `_haversineKm` distance calculation (`dispatch.php`, `theme.js`), multi-category assignment (`service-dispatch.js`), `bulk_accept_complaints`, `submit_part` / `decide_part` technician stock deduction, dynamic UPI QR, and Today/Weekly/Monthly commissions (`class-ad-technician-pwa.php`).
   - Added `'In-Progress'` status alias support in `AD_Universe_ERP_API::dispatch()` (`update_complaint`) alongside `'In Progress'`.

8. **Companion Mobile JSON REST API & CRM/Manufacturing Verification (`class-ad-erp-api.php`, `verify_wp_suite.php`):**
   - Verified existing `company_id`-scoped customer auto-password (`build_easy_customer_password`), Excel/CSV import & export (`ad_erp_xlsx`, `ad_erp_export_csv`), multi-address map pins (`save_customer_address`), AMC/Warranty Service Calendars, interactive dashboard filters, and Vyapar-style Manufacturing BOM (`save_manufacturing_order`).
   - Added `AD_Universe_ERP_API::register_mobile_rest_routes()`, `check_mobile_rest_permission()`, and `handle_mobile_rest()` under `/wp-json/ad-universe/v1/` (`/technician/dashboard`, `/technician/duty`, `/technician/gps`, `/technician/jobs/accept-bulk`, `/technician/jobs/status`, `/technician/parts`, `/customer/dashboard`, `/customer/appliances/(?P<id>\d+)/history`, `/customer/complaints`, `/customer/complaints/review`, `/customer/addresses`) enforcing login, role, subscription validity, and server-resolved `company_id` isolation (stripping any client-supplied `company_id`).
   - **Test Suite:** `74 Passed, 1 Failed` (`1` pre-existing failure in `WP Admin Bar disabled...`; added Test 36 verifying mobile REST API permissions and `company_id` isolation).

9. **Company Edit Duplicate Email Exclusion & Full Expiry Gate (`class-ad-suite-api.php`, `class-ad-portal-auth.php`, `class-ad-erp-api.php`, `class-ad-suite-ui.php`):**
   - Updated `save_company` (`class-ad-suite-api.php`) in Edit Mode (`$edit_id > 0`) to exclude `$edit_id` (`WHERE LOWER(owner_email) = LOWER(%s) AND id != %d`) and its linked primary Company Admin WP user (`_ad_company_id = $edit_id`) from duplicate email/username checks, and synced optional password/email updates to the linked admin user without false `"email already registered"` errors.
   - Extended Subscription/Trial Expiry enforcement (`is_company_subscription_valid`) to both logged-out guest portal loads (`render_login_shortcode` in `class-ad-portal-auth.php`) and every non-owner `AD_Universe_ERP_API::dispatch()` call (HTTP `403` `subscription_expired => true`), while keeping `?ad_portal=owner` (`platform`) accessible.
   - Clarified the Reset Company Data panel copy in `class-ad-suite-ui.php` and added Test 37 (`verify_wp_suite.php`) covering Edit Mode duplicate email exclusion and API-level subscription expiry (`75 Passed, 1 Failed`, pre-existing `WP Admin Bar disabled...` check unchanged).

10. **Maroon (`#800020`) Theme System, `filemtime()` Cache-Busting, Admin Bar & Hostinger SMTP (`functions.php`, `dashboard-crm.css`, `class-ad-suite-ui.php`, `class-ad-portal-ui.php`):**
   - Updated `dashboard-crm.css` Light and Dark `:root` tokens to default to Maroon (`--ad-primary: #800020`, `--ad-primary-hover: #5C0017`, `--ad-primary-light: #FDF2F4`, `--ad-accent: #800020`/`#A52A2A`) and updated `functions.php` to enqueue all theme stylesheets with `filemtime()` versioning.
   - Updated `class-ad-suite-ui.php` color picker defaults to `#800020` / `#A52A2A` and `class-ad-portal-ui.php` to apply per-company `--ad-primary` / `--ad-accent` overrides cleanly.
   - Verified existing WP Admin Bar suppression + `/wp-admin` redirect guards (`class-ad-portal-auth.php`) and `smtp.hostinger.com` `from_email` auto-sync/validation (`class-ad-comm-gateway.php`).

11. **Phase 1B Core Sync, OTP Locking & Trilingual Parity (`ad-redesign.js`, `service-dispatch.js`, `class-ad-erp-api.php`):**
   - Verified self-healing `assign_dispatch_technician` (`stale_synced` snapshots), `sync_dispatch_state` background polling, and `Closed` + 6-digit OTP row locking (`applyRowLockAndStatus()` + Admin-only `reopen_complaint`).
   - Added Hindi (`hi`) and Gujarati (`gu`) translations in `I18N_MAP` (`ad-redesign.js`) for all newly introduced UI strings (`Subscription Expired`, `Tenant Access Restricted`, `Go to Your Company Workspace`, `Search company name, code or owner email…`, `Primary Brand Color`, `Accent Brand Color`, `Company White-Label Logo URL`).

### Verification Summary (`v8.7.3`)
- **PHP Syntax Lint (`php -l`, PHP 8.2.36):** `0` errors across `ad-universe-core.php`, `class-ad-security.php`, `class-ad-erp-api.php`, `class-ad-suite-api.php`, `class-ad-portal-auth.php`, `class-ad-portal-ui.php`, and `tests/verify_wp_suite.php`.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `73 Passed, 1 Failed` (`1` pre-existing failure in `WP Admin Bar disabled...`; Test 19, Test 34, and Test 35 all passed).
- **Environment Limitation:** `node` CLI is not installed in this shell environment, so `theme.js`, `service-dispatch.js`, and `ad-redesign.js` were not syntax-checked via Node or tested in a live browser/MySQL WordPress instance here.

---

## Release v8.7.2 — Critical Company Overwrite & WP Admin Lockout Patch (2026-12-08)

### Summary of Changes
1. **Fix Destructive Company/Tenant Overwrite & Strengthen Multi-Tenant Isolation (`class-ad-suite-api.php`, `class-ad-suite-ui.php`, `class-ad-erp-api.php`, `class-ad-portal-auth.php`, `theme.js`):**
   - Separated `create_company` vs `save_company` (`save_mode = 'create'` vs `'edit'`): `create_company` and `save_mode = 'create'` always force `$edit_id = 0`, unset `id`, and execute a fresh `$wpdb->insert()` into `{$p}ad_companies` so existing companies can never be overwritten.
   - Replaced the open editable `<input type="number" name="company_id">` in `#adOwnerSaveCompanyForm` (`class-ad-suite-ui.php`) with hidden `#adOwnerEditCompanyId` + `#adOwnerCompanySaveMode` fields, a Royal Maroon (`#800020`) `#adOwnerCompanyModeBanner` mode indicator (`Cancel Edit / Create New`), optional `company_code` input, and automatic `ADERP.resetCompanyForm()` after company save (`theme.js`).
   - Added server-side duplicate checks (HTTP `409`) for `owner_email` and `company_code`, pre-insert `username_exists()` / `email_exists()` checks when provisioning a company admin, bounded-loop unique `company_slug` and `company_code` generation, and `404` existence checks before editing a company, switching inspection scope (`switch_inspect_company`), or creating portal users (`create_portal_user`).
   - Hardened `handle_public_trial_signup()` and `convert_owner_lead_to_trial()` against duplicate company emails/insert failures, expanded `delete_trial_company()` across all company-scoped tables (strictly scoped by `company_id` and unlinking `ad_owner_leads.trial_company_id` without cascading to other tenants), and added missing `company_id` checks/WHERE clauses in `mark_rental_bill`, `employee_stock_tx`, and `tech_attendance`.
2. **Fix `/wp-admin` & `/wp-login.php` Redirect Lockout (`ad-universe-core.php`, `class-ad-portal-auth.php`, `class-ad-security.php`):**
   - Added `AD_Universe_Portal_Auth::is_system_wp_endpoint()` and `ad_universe_is_wp_system_route()` so `/wp-login.php`, `wp-admin/admin-ajax.php`, and `/wp-json/` REST API routes are never blocked, rewritten, or redirected.
   - Unhooked `login_init` (`restrict_wp_login_page()` returns `null`) and allowed logged-out `/wp-admin/` requests to follow WordPress's native `auth_redirect()` -> `/wp-login.php` flow.
   - Updated `AD_Universe_Security::is_wp_super_admin()` so WordPress Administrators with `manage_options` capability (who are not non-admin portal roles) can freely access `/wp-admin/` without being force-redirected to `?ad_portal=owner`, while still redirecting non-admin portal roles (`ad_company_admin`, `_ad_is_company_admin`, `shop_manager`, `ad_crm`, `ad_billing`, `ad_staff`, `ad_technician`, `ad_customer`) to their frontend portals.
   - Preserved WordPress Super Admin `logout_redirect` behavior instead of forcing Super Admins to `?ad_portal=customer`.

### Verification Summary (`v8.7.2`)
- **Royal Maroon (`#800020`) Theme Integrity:** Verified all existing `#800020` styles remain intact across `class-ad-portal-ui.php`, `dashboard-crm.css`, and `theme.css` (plus `#adOwnerCompanyModeBanner` in `class-ad-suite-ui.php`).
- **Static Code Balance Check:** Python quote/comment-aware brace, bracket, and parenthesis check passed (`OK`) on all 6 modified PHP files (`ad-universe-core.php`, `class-ad-security.php`, `class-ad-portal-auth.php`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `class-ad-erp-api.php`) and `theme.js` edited slice was visually inspected.
- **Environment Limitation:** `php` and `node` binaries are not installed in this shell environment, so live PHPUnit/MySQL/WordPress runtime execution of creating Company A -> Company B and live `/wp-admin` / `/wp-login.php` HTTP flows must be verified on the WordPress host.

---

## Release v8.7.1 — Phase 1B Core Fixes (2026-12-08)

### Summary of Changes
1. **Real-Time State & Eliminating Stale Workspace Errors (`class-ad-erp-api.php`, `dispatch.php`, `service-dispatch.js`):**
   - Fixed `sync_dispatch_state` permission check (`sync_dispatch_state` capability), enriched `build_dispatch_ticket_snapshot` with `source`, `customer_code`, and `customer_mobile`, and always rendered `#adDispatchAssign` dialog when dispatch & technicians are active even if `$queue` starts empty.
   - Updated `service-dispatch.js` to query Kanban `[data-job]` cards dynamically during filtering, clear stale `OTP: Verified` pills on reopened tickets, and dynamically create + prepend new rows in `#adDispatchComplaintsTable` (`ensureComplaintTableRow`) during live polling and status updates.
2. **Strict OTP & Closed Ticket Locking (`service-dispatch.js`, `dispatch.php`, `class-ad-erp-api.php`):**
   - Ensured `applyRowLockAndStatus()` forces status dropdown sync when `isLocked` is true (even if focused), disables status `<select>` (plus `ADSearchSelect` trigger), 6-digit OTP `<input>`, and Update `<button>`, and only unlocks when an authorized Admin calls `reopen_complaint`.
3. **Universal 3-Language Localization (`ad-redesign.js`, `dispatch.php`):**
   - Upgraded `I18nEngine` with a debounced `MutationObserver` for dynamic modals/toasts/live-synced rows, added `title`, `aria-label`, and `input[type=submit|button]` translation in `applyDom()`, enhanced `translatePhrase()` for colons, ellipses, and `·`/`—` compound strings, removed hardcoded English strings in `dispatch.php` and `service-dispatch.js` (`data-i18n-orig`), and expanded `I18N_MAP.hi` / `I18N_MAP.gu` from 677 to 886 keys (+209 entries each).

### Verification Summary (`v8.7.1`)
- **Automated Dictionary Audit (`i18n_audit.py`):** Confirmed 886/886 key parity between `hi` and `gu` in `ad-redesign.js`; 0 missing keys in `left-rail-shell.php`, 1 in `portal-login.php`, 3 in `class-ad-technician-pwa.php`.
- **File Integrity Check:** Verified byte/line integrity of all 4 modified plugin/theme files (`php` and `node` binaries are not installed in this shell environment, so live runtime/PHP lint was not executed here).

---

## Release v8.7.0 — Phase 2 Customer Mobile App & Portal Upgrades (`5.2.0`, 2026-12-08)

### Summary of Changes
1. **Decoupled Customer Navigation Routing (`class-ad-customer-pwa.php`, `class-ad-portal-ui.php`, `theme.js`):**
   - Split the shared `#adCustScreenTrack` container into separate isolated view sections: `#adCustScreenComplaints` (`complaints`), `#adCustScreenTickets` (`tickets`), `#adCustScreenBills` (`bills`), `#adCustScreenNotifications` (`notifications`), `#adCustScreenApplianceHistory` (`appliance_history`), `#adCustScreenBook` (`book`), and `#adCustScreenProfile` (`profile`).
   - Updated the Customer bottom dock (`Home` | `Complaints` | `+` | `Tickets` | `Pay & Bills`) plus sticky topbar Bell (`#adCustNotifBellBtn` -> `notifications`) and Profile (`#adCustProfileTopBtn` -> `profile`) controls, synced `window.location.hash` + `hashchange` routing and `ADERP.switchTab()`, and updated `get_grouped_nav()` / mobile portal bottom bar for `customer`.
2. **Customer Home Dashboard Redesign & Admin Promo Banner Control (`class-ad-customer-pwa.php`, `class-ad-suite-ui.php`, `class-ad-suite-api.php`, `class-ad-erp-api.php`, `customer-pwa.css`):**
   - Removed the inline notification feed from `#adCustScreenHome` and moved `id="adCustAppNotifBanner"` into `#adCustScreenNotifications`.
   - Added **Dynamic Promotional Banner / Offer Carousel (`#adCustPromoCarousel`)** configurable from Master Admin -> `promo_banner` (`save_crm_master` / `update_crm_master`, supporting company-wide or per-customer `meta_customer_id` targeting, badge, subtitle, accent color, optional image URL, and 1-tap CTA screen route) plus `App Promo Banners & Offers` left-rail shortcut.
   - Added **Active Service Tickets summary card (`#adCustHomeTicketsCard`)**, **Outstanding / Due Bill Amount card (`#adCustHomeDueBillCard`)** summing live balance due across non-held unpaid invoices with direct **"Pay Now"** UPI QR / Razorpay sheet trigger (`payLatestDueBill()`), and pending service rating reminder banner (`#adCustPendingReviewNudge`).
3. **Interactive Appliance Cards & Full Service History (`class-ad-customer-pwa.php`, `class-ad-erp-api.php`, `class-ad-security.php`, `theme.js`):**
   - Made every card in **My Appliances (`#adCustHomeAppSlider`)** clickable to open `#adCustScreenApplianceHistory` (`openApplianceHistory()`), preserving nested `"Service"` quick-booking via `event.stopPropagation()`.
   - Added IDOR-guarded `op = 'get_appliance_history'` returning appliance warranty/AMC specs plus chronological complaints/service visits, completion dates, work performed, non-rejected materials/spare parts replaced (wholesale fields stripped for customers), assigned technician names, and submitted ratings; added `get_appliance_history` to `isReadOnly` to suppress spurious save toasts.
4. **Detailed Complaint Job Breakdown & Mandatory 1–5 Star Review Gate (`class-ad-erp-api.php`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `class-ad-customer-pwa.php`, `theme.js`, `ad-redesign.js`):**
   - Fixed Customer PWA modal selector mismatch in `openComplaintDetail()` (`adCompDetailModal`/`adCompDetailBody` + Admin `adComplaintDetailModal`/`adCompModalBody`), fixed `ad_technicians` lookup columns in `get_complaint_detail`, and rendered complete breakdown grid (assigned technician, completion timestamp, resolved issue, bill ref #, work performed, materials/spare parts used).
   - Added **Google Business Review Redirect URL (`google_review_url`)** to Company Master Settings (`save_company_settings`) and implemented IDOR-guarded `op = 'submit_complaint_review'` requiring closed/OTP-verified ticket status: blocks modal close button (`aria-disabled="true"`) & `Escape` dismissal until rated; **4–5 Stars** unlocks dismissal and exposes the Google Review CTA link, while **1–3 Stars** records private internal supervisor feedback with zero Google Review URL exposed.
   - Bumped `AD_UNIVERSE_CORE_VERSION`, `AD_UNIVERSE_THEME_VERSION`, and `style.css` to `5.2.0` and added Phase 2 EN / हिंदी / ગુજરાતી translations in `ad-redesign.js`.

### Verification Summary (`v8.7.0`)
- **PHP Syntax Lint:** `47` `.php` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `72 Passed, 0 Failed` (Tests 1–32, adding Test 32 verifying Promo Banner Admin save & per-customer targeting, decoupled Customer routes, Home Dashboard due calculation & clean notif relocation, IDOR-guarded `get_appliance_history`, enriched `get_complaint_detail`, 1–3 private vs 4–5 Google Review routing, and EN/HI/GU Phase 2 translations).
- **Playwright Live Chromium E2E (`scratch/e2e_phase2_upgrades.py`, `qa_phase2_upgrades/`):** `CONSOLE_ERRORS: []`, `PAGE_ERRORS: []`, `E2E_PHASE2_UPGRADES_PASS`; verified Admin Company Settings + Promo Banner creation, Customer Home dashboard (`₹1,200.00` Pay Now QR sheet, promo carousel, zero inline notifications), isolated `#complaints` / `#tickets` / `#bills` / `#notifications` navigation, clickable Appliance History (`4` visits & spare parts), mandatory rating lock (close button + `Escape` blocked pre-review), 2-star private feedback (`0` Google Review links) vs 5-star Google Review redirect link, HI/GU switching, and crisp visual PNG inspection.

---

## Release v8.6.0 — Phase 1 Architectural Upgrades (`5.1.0`, 2026-12-08)

### Summary of Changes
1. **Isolated Admin & Portal Authentication Shell (`header.php`, `footer.php`, `portal-login.php`, `functions.php`, `ad-universe-core.php`, `class-ad-portal-ui.php`, `dashboard-crm.css`):**
   - Updated `$minimal_shell` and `portal-login.php` so all portal routes (`?ad_portal=admin|crm|billing|staff|owner`, logged-out and logged-in) render purely inside `.ad-portal-outer` > `.ad-portal-viewport` with zero corporate website chrome (`.pub-rail`, `.pub-bar`, `.ad-wire-footer`) and include isolated EN / हिंदी / ગુજરાતી + Dark/Light utility controls on `.ad-portal-auth-viewport`.
   - Added `ad-portal-isolated-mode` body class in `functions.php`, unhooked `_wp_admin_bar_init` & `_admin_bar_bump_cb` on `init`/`wp` (priority `0`) plus `admin_bar_menu` filter `__return_false`, reinforced `#wpadminbar { display: none !important; }` CSS suppression, and routed portal Sign Out URLs back to their respective company/portal login instead of `/`.
2. **Real-Time Dispatch Synchronization & Self-Healing Assignment (`class-ad-erp-api.php`, `service-dispatch.js`, `theme.js`, `class-ad-security.php`):**
   - Refactored `assign_dispatch_technician` in `AD_Universe_ERP_API` to eliminate dead-end `"This ticket is no longer available for assignment. Refresh the workspace."` errors: active assignable tickets (`New`, `Open`, `Pending`, `Assigned`) assign/reassign cleanly (and idempotently on repeat match), while OTP-locked or progressed tickets return `stale_synced: true` with an authoritative `build_dispatch_ticket_snapshot()` payload that auto-reconciles the DOM in `_send()`.
   - Added `sync_dispatch_state` backend endpoint (registered in `get_op_feature_key()` & `get_op_rbac_requirement()`), `AD_DISPATCH_LIVE_UPDATE.onStatusUpdated()` queue/dropdown cleanup, dynamic queue table reconciliation (`reconcileSnapshot()`), automatic `15s` visibility-aware background polling, `focus`/`visibilitychange` sync, and tab-switch sync in `ADERP.switchTab()`.
3. **Strict 6-Digit OTP & Closed Ticket Locking with Admin Reopen (`class-ad-erp-api.php`, `views/dispatch.php`, `class-ad-portal-ui.php`, `service-dispatch.js`, `theme.js`, `ad-redesign.js`, `dashboard-crm.css`, `theme.css`):**
   - Enforced server-side OTP verification whenever `otp` is supplied (including Admin/CRM `Closed` status transitions) and locked any complaint whose state is `Closed` + non-empty `otp_verified_at` (HTTP `409`, `locked: true`), while preserving OTP `403` guards for technicians and `scope_complaint_otp()` field redaction.
   - Added `op = 'reopen_complaint'` strictly restricted to authorized Admins (`admin`, `platform`, verified owner, `_ad_is_company_admin === '1'`; HTTP `403` for `crm`/other roles), clearing `otp_verified_at` / `closed_at` and logging `COMPLAINT_REOPENED`.
   - Disabled native `status` `<select>`, `ADSearchSelect` `.ad-combo-trigger` (`SearchSelect.syncSelect`), `otp` `<input>`, and `Update` `<button>` when locked across `#adDispatchComplaintsTable` and `#adJobsQueueTable`, rendered `Verified & Locked` pill + wrapped Admin `Reopen Ticket` button (`ADERP.reopenComplaint`), and updated `preview_server.php` & `verify_wp_suite.php` stubs (`body_class`, `disabled`).
4. **Universal 3-Language EN / हिंदी / ગુજરાતી Localization (`ad-redesign.js`, `class-ad-customer-pwa.php`, `theme.js`, `service-dispatch.css`):**
   - Bumped `AD_UNIVERSE_CORE_VERSION`, `AD_UNIVERSE_THEME_VERSION`, and `style.css` to `5.1.0`.
   - Expanded `I18N_MAP.hi` & `I18N_MAP.gu` across Web Portals, Customer PWA (`AD Care`), Technician PWA (`AD Field`), appliance categories (`RO Purifier`, `Water Softener`, `Gas / Electric Geyser`, `Washing Machine`, `Split AC`), `"Book Service / Complaint"`, job statuses, OTP lock/reopen labels, and Technician 5-step modal steps/hints; normalized curly apostrophes in `translatePhrase` and split mixed compound strings in `class-ad-customer-pwa.php` & `theme.js`.

### Verification Summary (`v8.6.0`)
- **PHP Syntax Lint:** `47` `.php` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `71 Passed, 0 Failed` (Tests 1–31, adding Test 31 for isolated logged-out Admin shell, self-healing dispatch sync, `sync_dispatch_state`, Closed+OTP lock & Admin-only `reopen_complaint`, and EN/HI/GU completeness).
- **Playwright Live Chromium E2E (`scratch/e2e_phase1_upgrades.py`, `qa_phase1_upgrades/`):** `CONSOLE_ERRORS: []`, `PAGE_ERRORS: []`, `E2E_PHASE1_UPGRADES_PASS`; visually verified via screenshots (`01_admin_isolated_login.png` – `06_tech_pwa_hindi_modal.png`) covering isolated Admin sign-in, concurrent Tech update synced live without reload, Closed + OTP row lock persistence across reload + Admin Reopen unlock, and EN/HI/GU translations across Admin Dispatch, Customer PWA, and Technician 5-step modal.

---

## Release v8.5.0 — Zero WordPress Leak Lockdown, 100% Standalone App-Only Mode & Core Portal Hardening (`5.0.0`, 2026-12-07)

### Summary of Changes
1. **Complete WordPress Admin Bar & `/wp-admin` / `wp-login.php` Lockdown (`ad-universe-core.php`, `includes/class-ad-security.php`, `includes/class-ad-portal-auth.php`, `functions.php`, `dashboard-crm.css`, `security-idor-audit/SKILL.md`):**
   - Disabled the WordPress black Admin Bar globally across the website, all portals, and mobile apps (`show_admin_bar(false)`, `add_filter('show_admin_bar', '__return_false', PHP_INT_MAX)`, removed `_admin_bar_bump_cb` & `wp_admin_bar_render`, stripped `'admin-bar'` body class, and added `#wpadminbar { display: none !important; }` CSS safety).
   - Added `AD_Universe_Security::is_wp_super_admin()` distinguishing true WordPress Super Admins from `Customer`, `Technician`, `Staff`, `CRM`, `Billing`, `Company Admin` (`_ad_is_company_admin`), and `Company/Platform Owner` (`_ad_owner_verified` + `_ad_portal_only`).
   - Added early `init`, `admin_init`, `login_init`, `login_redirect`, and `logout_redirect` guards in `AD_Universe_Portal_Auth` so all non-Super-Admins and unauthenticated visitors hitting `/wp-admin/` or `/wp-login.php` (except explicit `action=logout` / `postpass` / Super Admin login) are immediately redirected to their AD Universe portal (`?ad_portal=owner|admin|crm|billing|technician|customer`).
   - Recorded permanent rule in `C:/Users/RIPAN/.gemini/config/skills/security-idor-audit/SKILL.md` forbidding WordPress Admin Bar or main corporate website shell leaks in any portal or standalone app view.
2. **100% Standalone App-Only Mode for Customer & Technician Mobile Apps (`includes/class-ad-customer-pwa.php`, `includes/class-ad-technician-pwa.php`, `includes/class-ad-portal-auth.php`, `header.php`, `functions.php`, `assets/css/customer-pwa.css`):**
   - Removed all corporate website back links (`Back to website`, `Return to Store`, `Website`) from both `AD Care` (`Customer PWA`) and `AD Field` (`Technician PWA`) auth shells and pointed all Logout buttons (`wp_logout_url( get_app_url(...) )`) cleanly back to the respective app Sign-In screen (`?ad_portal=customer` / `?ad_portal=technician`).
   - Added `AD_Universe_Portal_Auth::enforce_standalone_app_lockdown()` (`template_redirect`) locking logged-in `customer` and `technician` sessions inside their standalone apps (redirecting away from `/` / `/shop` / `?ad_page=` / `?ad_portal=admin`), added `?ad_app=1` full-bleed `ad-app-webview` mode, and skipped loading `home-landing` & `woocommerce.css` on standalone app routes.
3. **Owner Company Creation Auto-Reopen, Slug Routing, 100-Seat User/Tech Pool & 12-Module Custom RBAC Polish (`ad-universe-core.php`, `includes/class-ad-suite-ui.php`, `includes/class-ad-erp-api.php`, `assets/js/theme.js`):**
   - Bumped `AD_UNIVERSE_CORE_VERSION` and `AD_UNIVERSE_THEME_VERSION` to `5.0.0`, added PATHINFO `/index.php/<slug>` stripping + rewrite query-var normalization in `ad-universe-core.php`, added direct `/<slug>/admin` and `/<slug>/` workspace links in `#adOwnPaneList`, fixed `create_portal_user` verified Owner targeting (`is_verified_owner_user` / `has_verified_owner_gate`), and preserved active subpanes across page reload (`save_company` -> `adOwnPaneList`, `create_portal_user` -> `adSysPaneCreateUser`, `save_custom_role` / `delete_custom_role` -> `adSysPaneRoles`).

### Verification Summary (`v8.5.0`)
- **PHP Syntax Lint:** `47` `.php` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `70 Passed, 0 Failed` (Tests 1–30, including Test 30 verifying global Admin Bar removal, `is_wp_super_admin` scoping across all roles, `/wp-admin/` & `/wp-login.php` blocking, `enforce_standalone_app_lockdown()`, clean app shells, and Owner/User/RBAC endpoints).
- **Playwright Live Chromium E2E (`scratch/e2e_security_lockdown.py`, `qa_lockdown/`):** `E2E_JS_ERRORS: []`, `DB_RESTORED_CLEANLY`; verified guest & non-Super-Admin `/wp-admin/` & `/wp-login.php` redirects, `hasAdminBar: False` & zero corporate header/footer/rail/home links inside Customer & Technician standalone apps, app-scoped logout redirects, Owner creating `AquaPure Surat` (`aquapure-surat`, `0 / 100 Seats`) auto-reopening `#adOwnPaneList` -> `/aquapure-surat/crm` HTTP `200`, Admin creating `tech_lock_88` (`technician_id: 3` auto-linked), and saving `'Lockdown QA Role'` with `Edit`/`Delete` actions.

---

## Release v8.4.0 — Prompt 3: Mobile UI Fixes, Full Website QA Bug-Hunt & Upload ZIP Rebuild (2026-12-07)

### Summary of Changes
1. **Mobile Custom Searchable Dropdowns Fix (`assets/js/ad-redesign.js`, `assets/css/dashboard-crm.css`):**
   - Guarded `window` resize closing in `ADSearchSelect` using `lastComboWinWidth` (`Math.abs(curW - lastComboWinWidth) > 2`) so mobile virtual keyboard open/close height changes reposition the menu via `positionComboMenu(combo, menu)` instead of closing it immediately.
   - Restricted search input auto-focus to desktop fine pointers (`window.matchMedia('(pointer: fine)').matches`), added `e.stopPropagation()` on `.ad-combo-trigger`, `.ad-combo-opt`, `sharedMenu`, and hidden-`<select>` click forwarding, added `document.contains(e.target)` guards so mobile taps select options and reopen cleanly on subsequent taps, raised `.ad-combo-menu` `z-index` to `2147483000` with `max-width: calc(100vw - 16px)`, and set `touch-action: manipulation` + `42px` minimum option height on mobile.
2. **Light Mode Footer & Logo Contrast Fix (`assets/css/dashboard-crm.css`):**
   - Updated `.ad-wire-footer` and explicit `html:not([data-theme="dark"])` / `html[data-theme="light"]` rules so Light Mode renders warm cream `#fffdfb` background (`bg_lum: 253.28`), dark crisp typography/links (`rgb(44, 36, 31)`), high-contrast `.ad-wire-map-box` & `.ad-wire-map-link`, and dark-filtered `.ad-office-logo-img` marks in Light Mode `.ad-wire-footer` & `.pub-bar`, while `html[data-theme="dark"]` renders `#191614` charcoal footer with light text.
3. **14-Day Free Trial / Reseller KYC Mobile Responsive & Closed Cart Drawer Visibility (`assets/css/theme.css`, `assets/css/dashboard-crm.css`):**
   - Added `grid-template-columns: minmax(0, 1fr); max-width: 100%; min-width: 0;` on `.pub-main`, `@media (max-width: 768px)` single-column `1fr` layout for `.ad-erp-form`, `.pub-intro`, `.pub-actions`, and responsive `h1` wrapping so `/?ad_page=register` and `/?ad_page=register&type=reseller` have zero horizontal overflow (`scrollWidth == innerWidth` at `390px` and `360px`).
   - Added global `visibility: hidden; opacity: 0; pointer-events: none;` on closed `.cart-modal-card` (`theme.css`) so the off-screen Shopping Bag drawer never renders during page scroll.
4. **Full Codebase Bug Audit & Version Bump (`4.9.0`):**
   - Audited all `179` `ADERP.*` / `ADUniverseUI.*` calls, `wp_ajax_*` / `<form>` nonce checks, and CSS brace balance; implemented missing `ADUniverseUI.filterLocalCatalog` and included `.ad-showcase-grid .mockup-product-card` in `filterCatalog()`; removed unnecessary `{ returnErrorObj: true }` flags on non-comm calls while retaining explicit error returns on `sendCommTest` and `submitBulkPromoEmail`; bumped plugin (`AD_UNIVERSE_CORE_VERSION`) & theme (`AD_UNIVERSE_THEME_VERSION`, `style.css`) to `4.9.0`.

### Verification Summary (`v8.4.0`)
- **PHP Syntax Lint:** `47` `.php` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `69 Passed, 0 Failed` (Tests 1–29, including Test 29 covering Prompt 3 fixes).
- **Playwright Live Chromium E2E QA (`scratch/e2e_prompt3.py` & `scratch/e2e_prompt2.py`, `qa_prompt3/` & `qa_prompt2/`):** `E2E_JS_ERRORS: []`, `DB_RESTORED_CLEANLY`; verified mobile `390x844` dropdown open, soft-keyboard height resize stability, option select, second reopen, and custom role pick; `390x844` & `360x640` Free Trial + Reseller KYC single-column zero horizontal overflow; Light (`rgb(255, 253, 251)`) & Dark (`rgb(25, 22, 20)`) footer contrast; and visual PNG screenshot inspection.

---

## Release v8.3.0 — Prompt 2: Working Hostinger Email SMTP + Dedicated SMS & WhatsApp API Setup + Universal Portal OTP (2026-12-07)

### Summary of Changes
1. **Encrypted Company Communication Gateway & WordPress `phpmailer_init` (`includes/class-ad-comm-gateway.php`, `ad-universe-core.php`):**
   - Built `AD_Universe_Comm_Gateway` with AES-256-CBC secret encryption (`enc1:`), masked UI readouts, company-isolated `get_channel_config()` / `save_channel_config()`, WordPress `phpmailer_init` SMTP binding (supporting Hostinger `smtp.hostinger.com:465 SSL` / `587 TLS` / `None`), `wp_mail_failed` error capture, live `send_test_email()`, `send_company_sms()` / `send_test_sms()` (`Fast2SMS`, `MSG91`, `Twilio`, `Custom HTTP`), `send_company_whatsapp()` / `send_test_whatsapp()` (Meta Graph API v20.0 + `rest_api_init` webhook `/ad-universe/v1/whatsapp-webhook/(?P<cid>\d+)`), automatic `send_event_email()`, and `send_bulk_promo_emails()`.
2. **3-Tab Messaging Console & Bulk Promo Emailer (`includes/class-ad-suite-ui.php`, `class-ad-suite-api.php`, `class-ad-portal-ui.php`, `class-ad-security.php`, `theme.js`, `dashboard-crm.css`):**
   - Rebuilt `#adIntPaneMessaging` into 3 dedicated tabs (`#adMsgTabEmail`, `#adMsgTabSms`, `#adMsgTabWhatsapp`) with password/token show-hide toggles, saved secret masking, live test buttons & response boxes, Webhook/Verify Copy buttons, plus `#adMsgPaneBulkEmail` and left-rail item `Bulk Offer / Promo Email`.
3. **All-Portal Passwordless Login OTP & Forgot Password OTP + Event Auto-Emails (`includes/class-ad-portal-auth.php`, `class-ad-erp-api.php`, `class-ad-service-booking.php`, `class-ad-customer-pwa.php`, `class-ad-technician-pwa.php`, `template-parts/modals.php`):**
   - Wired `ad_portal_forgot_request` / `ad_portal_forgot_reset` and `ad_portal_login_otp_request` / `ad_portal_login_otp_verify` across Customer PWA, Technician PWA, Staff/CRM/Billing/Admin portals, 5-Role Modal, and Owner Console using company SMTP isolation and single-use hashed 6-digit OTPs.

### Verification Summary (`v8.3.0`)
- **Automated Verification Suite:** Included in `tests/verify_wp_suite.php` Test 28 (`PASS`).
- **Playwright Live Chromium E2E QA (`scratch/e2e_prompt2.py`, `qa_prompt2/`):** Verified all 3 tabs, SMTP eye toggle, port/encryption sync, Hostinger SMTP `phpmailer_init` snapshot, SMS/WhatsApp provider save & live HTTP error surfacing, secret masking across reload, Bulk Promo email campaign (`2 sent`), Technician email Login OTP, and CRM Forgot Password email OTP with `E2E_JS_ERRORS: []`.

---

## Release v8.2.0 — Prompt 1: Owner Company Creation + User/Technician Creation + Dynamic 12-Module Custom RBAC Fix (2026-12-07)

### Summary of Changes
1. **Owner Portal Company Creation & Live WordPress Workspace Slug Routing (`ad-universe-core.php`, `class-ad-activator.php`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `theme.js`):**
   - Bumped plugin DB schema version and theme asset version from `4.6.1` to `4.7.0` so existing WordPress installs automatically run `AD_Universe_Activator::activate()` (`dbDelta`, `maybe_upgrade_columns`, `register_custom_roles`, `flush_rewrite_rules`) immediately after plugin update.
   - Added WordPress `init` rewrite rules (`ad_universe_register_slug_rewrites()`), `query_vars` (`ad_company_slug`, `ad_portal_route`), `redirect_canonical` opt-out for company workspace & owner routes, and `template_redirect` 404 normalization (`ad_universe_normalize_slug_route()`) so `/<company-slug>/` and `/<company-slug>/(crm|billing|erp|tech|technician|admin|customer|portal)` resolve cleanly without 404 or canonical strips.
   - Updated `AD_Universe_Suite_API::dispatch()` (`create_company` / `save_company`) to validate admin username/password inputs before insert, auto-slugify company name when `company_slug` is blank while guarding reserved routes, retry schema upgrade if missing columns caused a DB insert failure, check `WP_Error` on optional Admin creation, return explicit `$wpdb->last_error` details on failure, default unified seat quota to `100`, flush permalinks immediately, and add `#adOwnerEditCompanyPicker` reset (`ADERP.resetCompanyForm()`) + inline feedback banners in `class-ad-suite-ui.php` and `theme.js`.
2. **User, Staff & Technician Creation + Unified 100-Seat Pool + Exact Errors (`class-ad-erp-api.php`, `class-ad-security.php`, `class-ad-portal-ui.php`, `theme.js`):**
   - Replaced the generic `'Operation failed.'` JS fallback in `ADERP._send()` with full raw-response parsing (decoding JSON even with leading output or surfacing HTTP status, expired nonce `-1`, missing AJAX hook `0`, or server messages) plus `ob_start()` and `\Throwable` safety inside `AD_Universe_ERP_API::handle_ajax()`.
   - Updated `create_portal_user` to resolve company context safely (including Owner slug/company targeting while locking tenant Admins to their own company), support `ad_staff` (Office Staff) alongside `ad_crm`, `ad_billing`, `ad_technician`, `ad_company_admin`, and `ad_customer`, auto-register WP roles if absent, validate `username_exists`/`email_exists`/password length with explicit error reasons, enforce the unified `100`-seat pool (`get_company_seat_usage` fallback `100`), and auto-create an active linked profile row in `ad_technicians` whenever an `ad_technician` user is created.
   - Added optional `mobile` and `categories` fields plus unified `100`-seat progress text in `#adCreatePortalUserForm` (`class-ad-portal-ui.php`).
3. **Dynamic 12-Module Custom Roles & RBAC Builder + Edit/Delete + Cross-Module Enforcement (`class-ad-security.php`, `class-ad-portal-ui.php`, `class-ad-erp-api.php`, `class-ad-suite-api.php`, `theme.js`):**
   - Expanded `AD_Universe_Security::get_rbac_modules_schema()` to all 12 distinct modules (`Complaints`, `Customers`, `Billing & GST`, `Purchase/PO`, `AMC`, `Inventory`, `Technicians`, `Manufacturing`, `Accounts`, `Leads/Messaging`, `Reports`, `Settings`) with legacy `accounts`/`reports` JSON fallback.
   - Enhanced `#adSysPaneRoles` (`#adCustomRoleForm`) with prominent top `Role Name *` and `Role Description` inputs, quick toggles (`Check All`, `View Only All`, `Uncheck All`), Edit banner + Cancel button, `window.AD_CUSTOM_ROLES` lookup, and `Edit` / `Delete` actions in `#adCustomRolesTable`.
   - Implemented `AD_Universe_Security::can_staff_execute_op()` and updated `AD_Universe_Portal_UI::get_grouped_nav()`, `dispatch()` guards across `class-ad-erp-api.php` and `class-ad-suite-api.php`, and `extend_dashboard_data()` so users assigned a Custom Role strictly see and access ONLY their ticked modules across CRM/Billing boundaries without privilege escalation.

### Verification Summary (`v8.2.0`)
- **PHP Syntax Lint:** `0` errors across all `.php` files under `wp-content/` (`PHP_LINT_ALL_OK`).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** **`67 Passed, 0 Failed`** (includes new Test 27 verifying `create_company` auto-slug + 100-seat defaults + WP rewrite guards, `create_portal_user` exact errors + unified pool + `ad_technicians` auto-row + no `'Operation failed.'` fallback, 12-module RBAC schema, and strict Custom Role UI & cross-module API enforcement).
- **Playwright Live Chromium E2E QA (`scratch/e2e_prompt1.py`, `qa_prompt1/`):** `E2E_JS_ERRORS: []`, `DB_RESTORED_CLEANLY`; verified live Owner creating company `Krystal Aqua Tech` (`/krystal-aqua/`, `100 seats`) -> HTTP `200` on `/krystal-aqua/crm`, Admin creating `tech_e2e_99` (`ad_technician` -> Technician `#3` auto-linked -> live Technician login into `AD Field`) and `staff_e2e_role` (`ad_staff`), saving/editing/assigning/deleting 12-module Custom Role `'Billing Auditor E2E'` (`Billing & GST` + `Accounts`), and confirming only `Billing & Accounts` rendered in the assigned staff rail.

---

## Release v8.1.0 — Signed Android APKs (`AD Care` & `AD Field`) (2026-12-07)

### Summary of Changes
1. **Multi-Flavor Native Android Project (`C:/Users/RIPAN/.gemini/antigravity/scratch/ad_universe_mobile_apks`):**
   - Built two separate installable Android flavors (`minSdk 24`, `targetSdk 34`, `compileSdk 34`) using `MainActivity.java`, `SwipeRefreshLayout`, persistent WebView cookies/storage, native `upi://` / `tel:` / `mailto:` / `wa.me` / `maps.google.com` / `rzp.io` intent routing, Android file/photo upload chooser, runtime GPS permission bridge (`ACCESS_FINE_LOCATION` / `ACCESS_COARSE_LOCATION`), branded Warm Linen (`#FAF6F1`) + Terracotta (`#B55132`) splash overlay, and offline Retry + optional custom Server URL override:
     - **`customer` (`in.aduniverse.care` / `AD Care`):** Connects to `https://aduniverse.in/?ad_portal=customer`; uses adaptive + legacy mipmap icons generated from `customer-icon-512.png`.
     - **`technician` (`in.aduniverse.field` / `AD Field`):** Connects to `https://aduniverse.in/?ad_portal=technician`; requests GPS permissions upfront for silent duty pings and uses adaptive + legacy mipmap icons generated from transparent `tech-logo.png` (`FRESH WATER / AD SALES & SERVICE`).
   - Built and signed with persistent RSA 2048-bit release keystore (`ad-universe-release.jks`, stored strictly outside WordPress packages).

### Verification Summary (`v8.1.0`)
- **`AD-Care-Customer-v1.0.apk`** (`2,645,516` bytes): `apksigner verify` v2 scheme `true` (`in.aduniverse.care`, label `AD Care`), `zipfile.testzip() == None`, SHA-256 `f5508d92f370e2d87904877c6959f9f3ed22fea0cdb5a6c456934e198235bd88`.
- **`AD-Field-Technician-v1.0.apk`** (`3,331,172` bytes): `apksigner verify` v2 scheme `true` (`in.aduniverse.field`, label `AD Field`), `zipfile.testzip() == None`, SHA-256 `d346e39549ebea87e6e71eb1c038e85f1b6e97cc66284738da2df44553eff6fa`.

---

## Release v8.0.0 — Step 2: Dedicated Installable Technician Mobile PWA App (`AD Field`) (2026-12-07)

### Summary of Changes
1. **Transparent Uploaded Mascot Logo Extraction, Tech Manifest, Service Worker & Routes (`assets/pwa/`, `functions.php`, `header.php`, `footer.php`, `portal-login.php`, `tests/preview_server.php`):**
   - Removed background cleanly from the uploaded `FRESH WATER / AD SALES & SERVICE` badge into supersampled transparent-corner RGBA PNGs (`assets/pwa/tech-logo.png`, `tech-icon-192.png`, `tech-icon-512.png`), plus Android-safe `tech-icon-maskable-512.png` and `tech-icon.svg`.
   - Configured separate `assets/pwa/tech-manifest.json` (`id: "/?ad_portal=technician"`, `name: "AD Universe Technician"`, `short_name: "AD Field"`, `start_url: "/?ad_portal=technician"`) and static-asset-only `assets/pwa/tech-sw.js` (`ad-field-tech-pwa-v1`, `Service-Worker-Allowed`), routed cleanly via `?ad_pwa=tech-manifest` / `?ad_pwa=tech-sw` and `ad_universe_is_tech_pwa_request()`.
   - Updated `header.php`, `footer.php`, `portal-login.php`, and `preview_server.php` to load `tech-pwa.css`, inject `AD Field` PWA manifest/icons, keep the minimal viewport shell without Staff Login modal clutter, and isolate Customer vs Technician installations cleanly.
2. **Vigor-Style Technician Mobile PWA App & Strict 5-Step Flow (`class-ad-technician-pwa.php`, `ad-universe-core.php`, `class-ad-portal-auth.php`, `class-ad-portal-ui.php`, `tech-pwa.css`, `theme.js`, `ad-redesign.js`):**
   - Built `AD_Universe_Technician_PWA::render_auth_shell()` (Splash + Field Sign-In using transparent `tech-logo.png`) and `AD_Universe_Technician_PWA::render_app()` (`440px` centered frame on desktop, full-screen edge-to-edge on mobile `< 768px`, Vigor bottom nav bar `Jobs | Done | Active CTA | Earnings | My Stock`).
   - Preserved stealth `Field Duty` (`Start Duty / Punch In` + side `Punch Out`, zero "Share Location" text/warning, silent 15s background `tech_gps_ping`), `Bulk Accept`, strict pre-accept customer PII lock (`New` / `Assigned`), daily `Completed Today` reset, clean `Commission Earnings` (`Today`, `This Week`, `This Month`, Customer Name + Commission Amount only, zero customer profile links), and `My Stock & Profile` (assigned parts balance, Pending/Approved/Rejected part submission statuses, `EN / हिंदी / ગુજરાતી`, Dark/Light mode toggle, and `beforeinstallprompt` Install button).
   - Updated `#adTechJobModal` 5-step workflow: Step 1 unlocked `Tech Customer View` (Name, Full Address, Click-to-Call `tel:`, WhatsApp, Google Maps Navigation) -> Step 2 `On the Way` / `Arrived` / `In Repair` + Note -> Step 3 Spare Parts strictly from Technician's `AD_TECH_STOCK` + Service Charge sent for Office/Admin Approval -> Step 4 Company Master Main UPI ID + exact amount + explicit `bill_no` remark (`BILL-...` or linked `invoice_no`) Dynamic UPI QR + Razorpay link -> Step 5 mandatory 6-digit OTP verification to close.
3. **Technician Stock Accounting, Approval Reconciliation & IDOR Hardening (`class-ad-erp-api.php`, `tests/preview_wpdb.php`, `tests/verify_wp_suite.php`):**
   - Added `(company_id, technician_id)` scoped `$data['tech_stock']` aggregation (`issued - returned - consumed - pending`, wholesale cost stripped) and `$data['company_public']` (stripping `settings_json` secrets) inside `get_dashboard_data('technician')`.
   - Enforced technician stock availability bounds (`422` when exceeding remaining assigned stock) + optional `service_charge` submission (`Pending Approval`) in `submit_part`, reconciled consumed technician stock cleanly in `decide_part` without double-deducting warehouse stock, and attached `bill_no` / `invoice_no` in `get_complaint_detail`.
   - Added Test 26 to `tests/verify_wp_suite.php` and seeded assigned technician stock + UPI settings in `tests/preview_wpdb.php`.

### Verification Summary (`v8.0.0`)
- **PHP Lint & Security Suite (`tests/verify_wp_suite.php`):** `PHP_FILES=46 ALL_PHP_LINT_ERR=0`; **`66 Passed, 0 Failed`** (Test 26 verifies Technician PWA manifest/icons, transparent mascot PNG, assigned tech stock, 422 stock limit, 403 foreign IDOR block, stripped secrets, bill remark, and Step 2 UI guards).
- **Playwright Desktop & Mobile E2E + Visual Inspection (`qa_tech_pwa/qa_tech_pwa_results.json`):** `all_checks_passed: true` (`t0`–`t5`), `console_errors: []`, `page_errors: []`, `unexpected_http_errors: []`; screenshots visually inspected across Splash, Sign-In, Duty + Pre-Accept Lock, 5-Step Flow + Dynamic Bill UPI QR (`₹1850.00`, `BILL-26-1001`), Commission (`₹222.00`), and Dark Mode Hindi My Stock (`3 शेष` + `Pending Approval: 1`).

---

## Release v7.0.0 — Step 1: Dedicated Installable Customer Mobile PWA App (`AD Care`) (2026-12-07)

### Summary of Changes
1. **Dedicated Customer PWA Manifest, Icons, Service Worker & Home Care Graphics (`assets/pwa/`, `assets/img/pwa/`, `functions.php`, `header.php`, `tests/preview_server.php`):**
   - Added dedicated `assets/pwa/customer-manifest.json` (`name: "AD Universe Customer"`, `short_name: "AD Care"`) and `assets/pwa/customer-sw.js` (static asset caching only; never caches `admin-ajax.php`), served via `?ad_pwa=customer-manifest` and `?ad_pwa=customer-sw` (`Service-Worker-Allowed` header) and linked inside `header.php` via `ad_universe_is_customer_pwa_request()`.
   - Generated custom Customer App icons (`assets/pwa/customer-icon-192.png`, `customer-icon-512.png`, `customer-icon-maskable-512.png`, `customer-icon.svg`) featuring the transparent `company-logo.png` inside a home/water care badge, plus customer-centric WebP graphics (`assets/img/pwa/customer-splash-care.webp` and `customer-home-care-banner.webp`) with zero technician wrench/tool graphics.
   - Updated `footer.php` (`! $is_owner_req && ! $is_cust_pwa`) so the Staff/Technician login modal (`template-parts/modals.php`) and its wrench icons never render on `?ad_portal=customer`.
2. **Vigor-Style Mobile PWA Auth & 5-Tab App Shell (`class-ad-customer-pwa.php`, `class-ad-portal-auth.php`, `class-ad-portal-ui.php`, `customer-pwa.css`, `theme.js`, `ad-redesign.js`):**
   - Built `AD_Universe_Customer_PWA::render_auth_shell()` & `render_app()` delivering a centered `440px` mobile frame on desktop (`>= 768px`) and edge-to-edge full-screen native app view on mobile (`< 768px`) in warm linen cream, terracotta, and charcoal brand colors with a transparent `company-logo.png` (`.ad-cust-logo-ink` light/dark contrast, zero rectangular backing box).
   - Added animated Splash Screen -> Easy Login (Mobile Number + Password + eye toggle) and Forgot Password / 6-digit OTP reset endpoints (`handle_customer_forgot_request()`, `handle_customer_forgot_reset()` — rate-limited, hashed, single-use OTP).
   - Built Vigor-inspired sticky top header + bottom navigation dock with elevated central `+` Book CTA across **Home** (greeting, active AMC/Warranty hero card, quick Book button, horizontal Appliances slider, alerts bell sheet), **Book** (Saved Multiple Addresses with Map Pin -> address-filtered Appliances -> Issue -> optional photo + Register Appliance), **Track & Bills** (4-step tracker + technician name + 6-digit completion OTP + office-approved Final Bills excluding `is_held=1` drafts + Dynamic UPI QR / Razorpay sheet + UTR reference submission), and **Profile** (inline profile edit, `#adCrmPaneCustAddresses` Multiple Addresses + GPS Map Pin editor, `EN / हिंदी / ગુજરાતી` switcher, Dark/Light mode toggle, PWA Install button, Support Call/WhatsApp).
   - Fixed single non-overlapping bottom toast anchor in `customer-pwa.css` and completed Hindi & Gujarati translations for profile/address labels in `ad-redesign.js`.
3. **Strict IDOR & Multi-Tenant Hardening (`class-ad-erp-api.php`, `class-ad-portal-auth.php`):**
   - Enforced `(company_id, customer_id)` scoping bound to authenticated `wp_user_id` across `mark_customer_notifications_read`, `update_customer_profile`, `submit_customer_upi_ref`, complaint booking, and bill/invoice queries, stripped `settings_json` into safe `company_public`, filtered `(is_held = 0 OR is_held IS NULL)` on customer bills, and joined `ad_technicians.full_name AS assigned_tech_name`.

### Verification Summary (`v7.0.0`)
- **PHP Lint & Security Suite (`tests/verify_wp_suite.php`):** `PHP_FILES=45 ALL_PHP_LINT_ERR=0`; **`65 Passed, 0 Failed`** (including Test 25: `Step 1 Customer Mobile PWA App (AD Care Manifest/Icons, Transparent Logo, Home Care Graphics, Forgot OTP & Strict IDOR Guards)`).
- **Playwright Desktop & Mobile E2E + Visual Inspection (`qa_cust_pwa/qa_cust_pwa_results.json`):** `all_checks_passed: true` (`c0`–`c5`), `wrenchCount: 0`, `wrench: 0`, `console_errors: []`, `page_errors: []`, `unexpected_http_errors: []`; mobile screenshots inspected cleanly across Splash, Login, Home, Book, Track/UPI QR, and Dark Mode Hindi Profile views.

---

## Release v6.0.0 — Module 6: Interactive Analytics, Vyapar Manufacturing BOM & Full Dark/Multi-Language Polish (2026-12-07)

### Summary of Changes
1. **Interactive CRM & Dispatch Dashboard + Analytics/SLA Drill-Down (`dispatch.php`, `class-ad-portal-ui.php`, `theme.js`, `ad-redesign.js`, `service-dispatch.css`, `dashboard-crm.css`):**
   - Converted all Dispatch top KPI summary cards (`.ad-dispatch-kpi[data-kpi-target]`: `Total Tickets (Today)`, `New`, `Assigned`, `In Progress`, `OTP Pending`, `Completed`, `Pending Services`, `SLA On-Time`) into clickable actions calling `ADERP.clickDispatchKpi(...)`, and updated CRM Overview KPI cards (`data-crm-kpi`) to route to their distinct filtered views.
   - Removed the old customer profile spotlight (`Customer Profile Spotlight` / `Latest Customer` placeholder text) from `#erpTab_overview` and replaced it with `#adAnalyticsSlaHealthCard` (**Live SLA & Operations Health**).
   - Replaced placeholder SVG trends with a live 6-month clickable **Month-Wise Service & Revenue Trend** bar chart (`#adMonthlyTrendChartCard`, `.ad-chart-month-col[data-month-ym]`, `AD_ANALYTICS_DATA`), plus 3–4 row scrollable **`Calls by Service Area`** (`#adAnalyticsAreaBox`) and **`Calls by Product / Category`** (`#adAnalyticsCategoryBox`, `.ad-analytics-scrollbox` max-height `174px`) whose rows and **All Details** buttons open `#adAnalyticsDetailModal`.
   - Removed duplicate global filter overrides from `ad-redesign.js` so multi-criteria ticket filtering (`adFilterJobsMulti`) works consistently across views.
2. **Vyapar-Style Custom Manufacturing BOM, Visual Parts Guide & Stock Sync (`class-ad-portal-ui.php`, `class-ad-suite-api.php`, `theme.js`):**
   - Enhanced `#erpTab_manufacturing` (`#adMfgModeBar`, `#adMfgFinishedSelect`, dynamic `#adMfgRawRows`, `#adMfgLabor`, `#adMfgExtra`, `#adMfgSellPrice`, and `allocated_to`) with live BOM raw-component sum, labour + extra sum, total cost, and per-unit cost calculation (`recalcMfgTotals`), plus fixed searchable combobox unwrapping during `addMfgRawRow()` cloning.
   - Added step-by-step **Visual Assembly Guide & Raw Parts Checklist** (`#adMfgVisualModal`, `openMfgVisualModal`) for staff and allocated visual part badges (`[data-mfg-tech-id]`) on the Technician portal with wholesale `unit_cost` stripped.
   - Hardened `save_manufacturing_order` (company-scoped IDOR validation across finished SKU, customer, technician, and raw items) and `complete_manufacturing_order` (stock sufficiency `422` guard, raw deductions `mfg_raw_out`, finished SKU increment/creation `mfg_finished_in`, `409` duplicate completion lock, and audit log).
3. **Full Dark Mode Contrast, Transparent Header Logo & 100% EN / हिंदी / ગુજરાતી Portal Multi-Language Engine (`class-ad-portal-auth.php`, `service-dispatch.css`, `dashboard-crm.css`, `ad-redesign.js`):**
   - Removed solid dark background wrappers behind `company-logo.png` (`.ad-office-mark.has-logo` transparent override plus Owner setup/login logo containers) and corrected `#adOwnerSetupKeyVal` variables for dark mode.
   - Added complete `html[data-theme="dark"]` styling across cards, KPI tiles, tables, inputs/placeholders, searchable `.ad-combo-menu` dropdowns, `<select>` options, `.cat-chip` toggles, `.ad-cal-cell` calendar cells, `.ad-svc-badge` pills, and `<dialog>` modals.
   - Replaced partial `data-ad-i18n` coverage with a lossless `TreeWalker` + `WeakMap` (`TEXT_NODE_ORIG`) + `translatePhrase` engine covering nav rails, Module 1–6 forms, KPIs, calendar months/weekdays, placeholders, `<select>` options, and dynamic status/route counts across EN / हिंदी / ગુજરાતી with clean EN round-trip restoration.

### Files Modified
- Modified `wp-content/plugins/ad-universe-core/includes/views/dispatch.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-portal-auth.php`
- Modified `wp-content/themes/ad-universe-theme/assets/css/service-dispatch.css`
- Modified `wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css`
- Modified `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- Modified `wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js`
- Modified `tests/verify_wp_suite.php`

### Verification & QA Status
- **PHP Syntax Lint:** `0` errors across all `44` `.php` files (`PHP_FILES=44 ALL_PHP_LINT_ERR=0`).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `64 Passed, 0 Failed` (includes Test 24 for clickable KPIs, Analytics removal of spotlight + month/area/category drill-down, Manufacturing BOM save/complete stock sync + `409` duplicate/`422` insufficient stock guards + tech cost stripping, Dark Mode CSS, transparent logo, and i18n engine checks).
- **Playwright Headless Chrome Desktop E2E QA (`qa_m6`, `1440x900`):** `console_errors: []`, `page_errors: []`, `unexpected_http_errors: []`, all checks passed (`c1_interactive_dashboard_kpis`, `c2_analytics_no_spotlight_scroll_drilldown`, `c3_vyapar_manufacturing_bom_visual_stock`, `c3_tech_visual_parts_no_cost_leak`, `c4_dark_mode_and_transparent_logo`, `c4_full_multilang_hi_gu_en_roundtrip`); screenshots `01`–`07` visually inspected.

---

## Release v5.0.0 — Module 5: Master Catalog, AMC & Warranty Auto-Service Scheduler & Calendar Bulk Dispatch (2026-12-07)

### Summary of Changes
1. **Master Brands, Product Categories, Custom AMC Plans & Products/Spares Default Warranty:**
   - Added `brand`, `description`, `default_warranty_months`, and `default_warranty_frequency` columns to `ad_inventory` plus `address_id`, `plan_features`, and `plan_description` to `ad_amc_contracts` (`AD_Universe_Activator`, upgraded via `maybe_upgrade_schema()` and `tests/preview_wpdb.php`, preserving 46 database tables).
   - Added `amc_plan` structured metadata persistence (`amount`, `duration_months`, `frequency`, `features`, `description` in `meta_json`) via `AD_Universe_Suite_API::save_crm_master()` / `update_crm_master()`, parsed with defaults in `AD_Universe_Security::get_amc_plan_masters()`.
   - Added **AMC Plans (Features & Desc)** (`#adMasterAmcMetaFields`) and **Products & Spares Warranty** (`#adMastersPaneProducts`, `#adMastersProductsTable` with inline row save calling `update_inventory`) under Master Setup (`class-ad-suite-ui.php`, `theme.js`), driving dropdown auto-population across forms.
2. **Automatic AMC & Sales Warranty Service Scheduler (`class-ad-erp-api.php`, `class-ad-portal-ui.php`):**
   - Added calendar-safe clamped month addition `add_months_ymd()` (e.g. `2026-01-31` + 1m → `2026-02-28`) and `parse_interval_months()`.
   - `create_amc` auto-populates from selected Master AMC Plan + Customer Appliance + Catalog Product (`#adAmcPlanSelect`) and creates Visit #1 (`Due Today`) on start date plus all future Quarterly / Monthly / 6-Monthly / Yearly visits into `ad_pm_schedules` and `ad_scheduled_services` (`source_type = 'amc'`).
   - `create_invoice` auto-fills price, category, default warranty period, and interval from Master Catalog selection (`#adBillItemSelect`), optionally registers purchased appliances to Customer 360 (`register_appliance`), and generates Visit #1 (`Due Today`) plus future routine warranty services (`source_type = 'warranty'`).
3. **Multi-Month Service Calendar, Service Badges, Multi-Filter Bulk Dispatch & App+Email Notification (`class-ad-portal-ui.php`, `class-ad-suite-api.php`, `dashboard-crm.css`, `theme.js`):**
   - Placed **Service Calendar & Bulk Assign** (`#adSvcPaneCalendar`) active under **Service & AMC**, supporting multi-month browsing (`Prev Month` / `Next Month`, `shiftServicesCalendarMonth`, `.ad-cal-cell` due counts), date click banner (`#adSvcSelectedDateBanner`), distinct `.ad-svc-badge.is-amc` (**AMC Service**) and `.ad-svc-badge.is-warranty` (**Warranty Routine Service**) pills, and inline multi-filters (Service Plan Type, Appliance Category, Area, Date).
   - **Bulk Allocate Technician** (`allocate_bulk_services`) creates/assigns `ad_complaints` dispatch tickets for checked rows while preserving `company_id` + `customer_id` multi-tenant isolation; **Send Notification to Customer** (`notify_selected_services`, default `app_email`) dispatches emails via `wp_mail()`, inserts persistent customer alerts (`ad_customer_notifications` shown on Customer Overview alerts + `#adCustAppNotifBanner`), logs to `ad_service_messages`, and stamps `notified_at`.

### Files Modified
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-activator.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-security.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
- Modified `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- Modified `wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css`
- Modified `tests/preview_server.php`, `tests/preview_wpdb.php`, `tests/verify_wp_suite.php`

### Verification & QA Status
- **PHP Syntax Lint:** `0` errors across all `44` `.php` files (`ALL_PHP_LINT_ERR=0`).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `63 Passed, 0 Failed` (Test 23 verifies `add_months_ymd`/`parse_interval_months`, `save_crm_master` AMC metadata, `save_inventory`/`update_inventory` warranty fields, 4 auto-scheduled AMC visits + 2 auto-scheduled Sales Warranty visits, `allocate_bulk_services`, `notify_selected_services` (`app_email`), Admin calendar/master dropdown HTML, and Customer Portal `#adCustAppNotifBanner`).
- **Playwright Headless Chrome Desktop E2E QA (`qa_m5`, `1440x900`):** `console_errors: []`, `page_errors: []`, `unexpected_http_errors: []`, all 10 checks passed (`c1_amc_plan_master_created`, `c1_brand_master_created`, `c1_products_warranty_master`, `c2_amc_autofill`, `c2_invoice_warranty_autofill`, `c2_amc_4_visits_generated`, `c2_warranty_4_visits_generated`, `c3_multimonth_calendar_and_badges`, `c3_bulk_allocate_and_app_email_notify`, `c4_customer_portal_app_notification_visible`), visually verified across `01`–`06` screenshots.

---

## Release v4.9.0 — Module 4: Customer 360, Multiple Addresses, Excel `.xlsx` Import/Export & Smooth Dropdown Booking (2026-12-07)

### Summary of Changes
1. **Easy Customer Mobile ID/Password & Company-Only Send Credentials:**
   - Auto-provisions customer WordPress logins using their 10-digit Mobile Number as User ID (`ad_customer`) and easy memorable password format (`Name@Last4`, e.g. `Ramesh@3210`) via `AD_Universe_ERP_API::ensure_customer_portal_login()` & `AD_Universe_Security::build_easy_customer_password()`.
   - Added **Send Portal Credentials** (`WhatsApp`, `SMS`, `Email`) inside **Customer 360 View** (`#adCust360SendCredWrap`) strictly restricted to Company Admin / CRM (`admin`, `crm`)—hidden in UI (`ad-redesign.js`) and rejected (`HTTP 403`) on Owner/Platform context (`class-ad-erp-api.php`), logging activity to `ad_service_messages` (`sent_by`) and `ad_customer_notifications` without logging raw passwords.
2. **Clean Customers Navigation & Genuine Excel (`.xlsx`) Import/Export:**
   - Simplified left rail `Customers` accordion (`AD_Universe_Portal_UI::get_grouped_nav()`) to show `Customer List` only, placing **Sample Excel (`.xlsx`)**, **CSV Template**, **Bulk Upload**, **Export Excel**, **Export CSV**, **Register Appliance**, and **Add Customer** in the Customer List workspace header/action bar (`#adCrmPaneDirectory`).
   - Added pure-PHP OOXML `.xlsx` generator/parser `AD_Universe_Excel` (`includes/class-ad-excel.php`) using `ZipArchive` + `SimpleXMLElement` (`LIBXML_NONET` XML safety + CSV/formula injection neutralization) and scoped download handler `AD_Universe_ERP_API::handle_xlsx_download()`.
3. **Customer 360 3-Appliance Scrollbox, Linked Addresses & Live Appliance Sync:**
   - Fixed `.ad-customer-appliances-list` height in `customer-360.css` (`max-height: 368px; overflow-y: auto`) so 3 registered appliances fit cleanly before scrolling.
   - Fixed **Register Appliance** & **Edit Appliance** (`add_appliance`, `update_appliance`, `_upsertApplianceInDom()`, `_c360ReturnId`, safe `<select>` population) so changes immediately sync to Customer 360, `#adAppliancesDirTable`, `#adEditAppSelect`, and booking dropdowns without losing user context.
4. **Multiple Saved Addresses, Map Pins & Smooth Dropdown-Based Ticket Booking:**
   - Added `wp_ad_customer_addresses` table (`ad_appliances.address_id`, `ad_complaints.address_id`, `ad_complaints.problem_photo_url`) and Zomato-style address management (`Home`, `Office`, `Shop / Branch`, `Other`) with GPS Pin coordinates and Map preview in Admin Edit Customer, Customer 360, and Customer Portal (`#adCrmPaneCustAddresses`), protected by `company_id` + `customer_id` IDOR guards.
   - Upgraded Complaint Booking (`#adCustBookComplaintForm` & `#adJobsPaneCreate`) to smooth 3-step cascading dropdowns (**Saved Service Address -> Registered Appliance -> Issue / Service Category**) with optional problem photo upload, optional notes (auto-populated from Issue dropdown), and full-box `showPicker()` click on Date & Time fields.

### Files Created & Modified
- Created `wp-content/plugins/ad-universe-core/includes/class-ad-excel.php`
- Modified `wp-content/plugins/ad-universe-core/ad-universe-core.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-activator.php` (`46` tables)
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-security.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php`
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php` (`34` company reset tables)
- Modified `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
- Modified `wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js`
- Modified `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- Modified `wp-content/themes/ad-universe-theme/assets/css/customer-360.css`
- Modified `wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css`
- Modified `tests/preview_server.php`, `tests/preview_wpdb.php`, `tests/verify_wp_suite.php`

### Verification & QA Status
- **PHP Syntax Lint:** `0` errors across all `44` `.php` files.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `62 Passed, 0 Failed` (Test 22 verifies `.xlsx` build/parse & formula sanitization, Company Admin/CRM Send Credentials vs Owner `403` lockout, password-free message log, IDOR address/booking guards, `update_appliance` live address linkage, clean Customers rail, Customer Portal address/booking dropdowns, CSS scrollbox, and JS handlers).
- **Playwright Headless Chrome Desktop E2E QA (`qa_m4`, `1440x900`):** `console_errors: []`, `page_errors: []`, `unexpected_http_errors: []`, all 10 checks passed (`rail_clean_customers`, `customer_top_action_buttons`, `add_customer_mobile_login`, `excel_template_import_export`, `customer_360_3_appliance_scroll`, `company_admin_send_credentials`, `register_and_edit_appliance_sync`, `owner_no_send_credentials_ui`, `customer_multiple_addresses_gps_pin`, `customer_dropdown_booking_photo_picker`), visually verified across refreshed screenshots (`01`–`06`).

---

## Release v4.8.0 — Module 3: Admin Dashboard, Real Google Map, Category-Matched Techs & Multi-Filters (2026-12-07)

### Summary of Changes
1. **Real Interactive Google Map Preview + Full-Screen Dispatch Popup (`#adDispatchMapCard`, `#adMapFullscreenDialog`):**
   - Renders Google Maps Embed preview (`https://maps.google.com/maps?q=...&output=embed`) paired with live complaint & technician pins on `#adDispatchMiniMapWrap`, or switches to full Google Maps JavaScript SDK when `google_maps_api_key` (`window.AD_PORTAL_COMPANY.gmapsKey`) is saved in Company Settings (`adSetPaneCompany` -> `AD_Universe_Suite_API::save_company_settings`).
   - Clicking **Expand Map** opens centered full-screen `#adMapFullscreenDialog` (`96vw x 94vh`) with **`All Dates` / `Today` / `Tomorrow`**, Area, Appliance/Category filters, and **`Show Live Technicians`** toggle (`#adMapShowTechToggle`).
   - Clicking any complaint pin centers the map on the customer location and renders Appliance Type, Customer Details, and **Nearest Matching-Category Technicians** ranked by category specialization match + Haversine distance (`km`) with 1-click **`Assign`** (`ADERP.assignFromMap`).
2. **Category-Based Technician Allocation & Compact Live Technician Scrollbox:**
   - Added `ADERP._matchTechCategory()` fixing 2-character specialization tokens (`RO`, `AC`) using word-boundary matching across `#adDispatchAssignTechSel`, new ticket tech filter, Auto Dispatch `suggest()`, and map pin recommendations.
   - Added single-row **`All` | `Online` | `Offline`** toggle (`#adDispatchTechStatusSwitch`) and fixed **3-technician vertical scrollbox** (`318px` with `overflow-y: auto`) in `.ad-dispatch-team-list`.
3. **Compact All Complaints Table, Multi-Filters, Complaint Detail Dual Remarks & 6-Digit OTP Fix:**
   - Normalized legacy `TKT-2026-` prefixes to `TKT-26-` via `AD_Universe_Portal_UI::format_short_ticket()` and stripped automated QA filler text via `AD_Universe_Portal_UI::clean_issue_text()` across dispatch, jobs, schedule feed, and `#adComplaintDetailModal`.
   - Compact inline ticket + source pills (`.ad-ticket-inline`), compact multi-filter toolbar (Search, Area, Appliance, From/To Dates, Status chips `All | New | Assigned | In Progress | OTP Pending | Completed`), and auto-synced Website bookings (`WP-26-...`) generating 6-digit `completion_otp`.
   - Added side-by-side **`Send Status Message to Customer`** (`#adCompCustMsgForm`, `visibility='customer'`) and **`Internal Remark for Technician`** (`#adCompTechRemarkForm`, `visibility='internal'`) forms inside `#adComplaintDetailModal`.
   - Fixed **`update_complaint`** (`class-ad-erp-api.php`) and **`service-dispatch.js`** (`onAssigned` `jobSelect` scope fix + `onStatusUpdated` -> `'Completed'` stage + OTP clear + multi-filter re-apply): entering valid 6-digit OTP on the dashboard now verifies OTP and transitions status cleanly to **`Completed`** with `otp_verified_at` and `closed_at` persisted across reloads, while rejecting invalid OTPs (`HTTP 422`).
   - Centered `.ad-dispatch-dialog[open]` modals (`margin: auto !important`), prevented overlapping `.clean-toast` stacking in `showToast()`, and prevented full-width `<select>` wrapper stretch inside filter toolbars.

### Files Modified
- `wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php`
- `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
- `wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php`
- `wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php`
- `wp-content/plugins/ad-universe-core/includes/views/dispatch.php`
- `wp-content/themes/ad-universe-theme/assets/css/service-dispatch.css`
- `wp-content/themes/ad-universe-theme/assets/js/service-dispatch.js`
- `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- `tests/verify_wp_suite.php`
- `tests/local_preview.sqlite` (legacy `TKT-2026-` ticket numbers normalized to `TKT-26-`)

### Verification & QA Status
- **PHP Syntax Lint:** `0` errors across all `.php` files.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `61 Passed, 0 Failed` (Test 21 verifies 6-digit OTP -> `Completed` promotion & invalid OTP rejection, `google_maps_api_key` settings persistence, `TKT-26-` normalization, Website booking OTP sync, Map/Tech Switch/Multi-Filter HTML & JS checks).
- **Playwright Headless Chrome Desktop E2E QA (`qa_m3`, `1440x900`):** `page_errors: []`, `unexpected_http_errors: []`, and all 6 E2E suites passed (`overview_map_and_techbox`, `fullscreen_map_and_assign`, `manual_assign_category_filter`, `table_compact_and_filters`, `dual_remarks_modal`, `otp_6digit_complete_fix`), visually verified across refreshed screenshots (`01`–`06`).

---

## Release v4.7.0 — Module 2: Technician Mobile-First Portal Redesign (2026-12-07)

### Summary of Changes
1. **Home Screen Duty Punch & Silent Background GPS Tracking (`#adTechDutyCard` & `AD_Universe_ERP_API::tech_attendance`):**
   - Zero visible `'Share Location'` text, location warning, or GPS toast notifications on technician screens (`theme.js` `_send` and `ad-redesign.js` `_send` wrapper enforce strict silent mode for `tech_gps_ping`).
   - Primary **`Start Duty / Punch In`** button (`#adTechStartDutyBtn`) shifts seamlessly to active state and unhides **`Punch Out`** (`#adTechPunchOutBtn`) right beside it (`[hidden]` CSS display override fixed).
   - Starts `navigator.geolocation.watchPosition` plus a 15-second background interval (`_startSilentGpsLoop`) silently updating `tech_gps_ping`, auto-resuming on page reload (`initTechSilentTracker`), and fixes same-day re-Punch-In (`is_online = 1`) after earlier Punch Out.
2. **Pre-Accept PII Lock, Bulk Accept & 5-Step Mobile Workflow (`#adTechMobileFeed`, `#adTechJobModal`, `class-ad-erp-api.php`):**
   - **Pre-Accept Lock & IDOR Enforcement:** Unaccepted (`New`/`Assigned`) complaints strip customer phone, address, city/state, GPS coordinates, serial number, OTP, and payment links on backend payload (`get_dashboard_data`) and block `get_complaint_detail` (`409`), `submit_part` (`409`), and skipping Step 1 Accept in `update_complaint` (`409`). Supports **Select All + Bulk Accept**.
   - **Step 1 → Step 5 Flow inside Mobile Customer View (`#adTechJobModal`):**
     - **Step 1:** Accept unlocks Customer Name, Mobile, Full Address, Appliance info, Call, WhatsApp & **Google Map Navigation**.
     - **Step 2:** One-tap Status buttons (**`On the Way`**, **`Arrived`**, **`In Repair`**) + Work Note.
     - **Step 3:** Added Spare Parts list (`#adTechJobPartsList`) + inline **Add Spare Part** picker inside Customer View.
     - **Step 4:** Live **Parts + editable Service Charge** breakdown dynamically regenerating UPI QR SVG (`#adTechQrSvgWrap`), `upi://pay?...&am=...` link, and **Razorpay Link** (`#adTechRzpBtn`).
     - **Step 5:** **6-Digit OTP Verification & Close** (`#adTechOtpCloseForm`) validating completion OTP (while strictly keeping unverified OTP stripped from `update_complaint` responses via `scope_complaint_otp`) and closing directly with `otp_verified_at` & `closed_at`.
   - **Daily Reset View (`#adTechCompletedTodayCard`):** Jobs completed/closed today appear under **Completed Today**; previous days' completed/closed complaints are automatically omitted by both `get_dashboard_data` and UI rendering.
3. **Clean Commission Tab (`#erpTab_tech_commission`):**
   - Zero assigned/pending complaint counts and zero profile/customer-360 links (`<a `). Displays **Today**, **This Week**, and **This Month** commission totals plus period-filterable 2-column **`Customer Name` | `Commission Amount`** table (`#adTechCommissionTable` mobile `min-width: 0` fix), aggregating both paid invoices (`ad_invoices`) and unbilled QR/collected closed jobs.

### Files Modified
- `wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php`
- `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
- `wp-content/plugins/ad-universe-core/includes/views/dispatch.php`
- `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- `wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js`
- `wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css`
- `tests/verify_wp_suite.php`

### Verification & QA Status
- **PHP Syntax Lint:** `43` `.php` files checked, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `60 Passed, 0 Failed` (Test 20 verifies pre-accept PII stripping & 409 API guards, `bulk_accept_complaints`, `'On the Way'` & `'In Repair'` statuses, OTP secrecy, 6-digit OTP verify & close `Closed`, Daily Reset omitting yesterday's completed jobs, same-day re-Punch-In, 15s silent GPS loop, QR recalculation, and clean Commission tab).
- **Playwright Headless Chrome Mobile E2E QA (`qa_m2`, `390x844` + geolocation):** `console_errors: []`, `page_errors: []`, `http_errors: []`, `gps_pings_captured: 9` (with zero GPS banner/toast on UI), and all 5 checks passed (`stealth_duty_pre_accept_lock_daily_reset_mobile_ok`, `start_duty_punch_out_silent_gps_ok`, `bulk_accept_checkbox_ok`, `five_step_workflow_parts_qr_otp_close_ok`, `clean_commission_tab_mobile_ok`).

---

## Release v4.6.2 — Phase 1 Owner Panel Verification: Trial Conversion & Safe Company Data Reset (2026-12-06)

### Summary of Changes
1. **Convert Trial to Paid / Activate Custom Plan (`#adConvertTrialModal` & `convert_trial_company`):**
   - Trial companies (`14-Day Trial` badge) in Owner SaaS Usage (`#adOwnPaneUsage`) and Company Directory (`#adOwnPaneList`) show **Convert to Paid / Activate Plan** (and Paid companies show **Upgrade / Change Plan** / **Change Plan**).
   - Modal selects any Owner-Master Custom Plan (`#adConvPlanSel` backed by `ad_subscription_plans`) or preset tier, previews/adjusts Active Member Limit (`#adConvMaxUsers`), billing cycle, and explicit **Subscription Valid Until / Expiry Date** (`#adConvValidUntil`, `type="date"` -> `YYYY-MM-DD 23:59:59`).
   - API sets `is_trial = 0`, `status = 'active'` (`Active Paid`), applies the selected plan's `features_json`, `max_users`, `max_branches`, `plan_id`, and `valid_until`, updates linked `ad_owner_leads` row to `'Won - Paid'`, and records `TRIAL_CONVERTED_TO_PAID` audit log (`403` for non-Owner, `404` for unknown `plan_id`).
2. **1-Click Safe Company Data Reset (`#adResetCompanyModal` & `reset_company_data`):**
   - Every company row exposes **Reset Company Data** (`ADERP.openResetCompanyModal`), opening a typed **Company Code** confirmation dialog (`#adResetExpectedCode` / `#adResetConfirmCode`) that blocks mismatches client-side (`showToast`) and server-side (HTTP `422` + `COMPANY_RESET_CODE_MISMATCH` audit log).
   - Verified reset deletes ONLY `company_id`-scoped operational/trial entries across all 33 operational tables (`ad_customers`, `ad_appliances`, `ad_complaints`, `ad_complaint_messages`, `ad_invoices`, `ad_payments`, `ad_amc_contracts`, `ad_pm_schedules`, `ad_scheduled_services`, `ad_installments`, `ad_inventory`, `ad_part_submissions`, `ad_stock_movements`, `ad_employee_stock`, `ad_manufacturing_orders`, `ad_leads`, `ad_projects`, `ad_suppliers`, `ad_purchases`, `ad_bom_vouchers`, `ad_rental_allocations`, `ad_ledger_entries`, `ad_loyalty_ledger`, `ad_web_orders`, `ad_hr_attendance`, `ad_hr_expenses`, `ad_hr_payroll`, `ad_hr_requests`, `ad_service_messages`, `ad_customer_notifications`, `ad_service_bookings`, `ad_support_tickets`, `ad_audit_logs`) — strictly preserving `ad_companies` (Company Code, Profile, Plan Settings, Features, Seat Limit), Custom Roles, Masters, and Main Company Admin / staff logins.
   - Immediately logs `COMPANY_DATA_RESET` with `'Company Data Reset by Owner'` in Owner Audit & Error Logs (`#adOwnPaneLogs`).

### Files Modified
- `wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php`
- `wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php`
- `wp-content/themes/ad-universe-theme/assets/js/theme.js`
- `tests/verify_wp_suite.php`

### Verification & QA Status
- **PHP Syntax Lint:** `43` `.php` files checked, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `59 Passed, 0 Failed` (Test 19 verifies Owner gate IDOR guard `403`, missing custom plan `404`, custom plan + `valid_until` conversion, wrong reset code `422`, exact 33-table `company_id`-scoped reset preserving `ad_companies`/custom roles/users, and `'Company Data Reset by Owner'` audit logging).
- **Playwright Headless Chrome E2E QA (`qa_v46c`):** All 6 checks passed with `0` console errors, `0` page errors, and `0` HTTP >= 400 errors (`trial_row_and_buttons_visible`, `trial_converted_to_active_paid_ok`, `reset_wrong_code_blocked_ok`, `safe_reset_zero_entries_preserved_core_ok`, `owner_log_reset_recorded_ok`, `post_reset_admin_login_clean_workspace_ok`), confirming other tenants untouched and preserved Company Admin login opening fresh 0-entry workspace.

---

## Release v4.6.1 — Phase 1 Fix: Dedicated Owner Portal, Separate Login & First-Time Setup (2026-12-06)

1. **Removed Owner Login Completely from Company/Staff Login Modal (`modals.php`, `theme.js`, `class-ad-portal-ui.php`):**
   - Stripped `#btnRoleOwner` and `#panelOwner` from `AD Universe Access` login modal (`modals.php`) and removed `platform` shortcut from normal Admin sidebar footer (`class-ad-portal-ui.php`). Standard Company/Staff login now serves ONLY `Customer`, `CRM`, `ERP`, `Admin`, and `Tech` with optional Company Code.
2. **Separate Dedicated Owner Portal URL & Minimal Auth Card (`ad-universe-core.php`, `functions.php`, `header.php`, `footer.php`, `front-page.php`, `portal-login.php`):**
   - Added `ad_universe_is_owner_portal_request()` routing both **`/owner-portal`** and **`/?ad_portal=owner`** to a standalone, `noindex` / `no-store` Dedicated Owner Portal without public storefront/staff sidebars and with **ZERO Company Code fields** anywhere in DOM (`Owner Email or User ID` + `Password` only).
3. **First-Time Owner Setup Lock & Password Reset / Change Lifecycle (`class-ad-security.php`, `class-ad-portal-auth.php`, `class-ad-suite-ui.php`, `class-ad-suite-api.php`, `theme.js`):**
   - **First-Time Owner Setup Screen:** When zero verified Owner accounts exist (`!AD_Universe_Security::has_configured_owner()`), `/owner-portal` renders `#adOwnerSetupForm` (Owner Name, Email, User ID, Master Password, Confirm Password). Upon completion, creates/promotes the WP Administrator Owner user, generates a one-time hashed Recovery Key (`ADRK-...`), marks `ad_owner_bootstrapped = '1'`, and **permanently locks** `ad_owner_first_setup` (HTTP `403` on retries, setup card permanently hidden).
   - **Owner Platform Password Change (`#adOwnPaneProfile`, `owner_change_password`, `owner_rotate_recovery_key`):** Added **Owner Profile & Password** sub-pane inside Owner Console requiring `wp_check_password()` current-password verification + non-owner HTTP `403` isolation, plus 1-click single-use Recovery Key rotation.
   - **Forgot / Reset Password (`#adOwnerForgotCard`, `ad_owner_forgot_request`, `ad_owner_forgot_reset`):** Rate-limited, non-enumerating 6-digit Email OTP (15-min expiry, max 5 attempts, stored hashed) AND WP Administrator session / single-use `ADRK-...` Recovery Key reset.
4. **Local SQLite Preview Parity & Visual Contrast Polish (`tests/preview_wpdb.php`, `tests/preview_server.php`, `class-ad-admin-page.php`):**
   - Added SQLite `local_options` table so WP options & transients persist across preview requests, added charcoal contrast pill behind white logo on light-mode login/setup cards, and added `/owner-portal` & `?ad_portal=owner` links inside WP Admin `AD Universe` page.

### Verified Checks (`v4.6.1` Latest Run)
- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/` (`0` errors).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** **`58 Passed, 0 Failed`** (`45` SQL tables, plus Test 18 verifying `/owner-portal` & `?ad_portal=owner` routing, First-Time Setup render when unconfigured -> permanent HTTP `403` lock after setup, zero Owner tab & zero Company Code isolation, Email 6-digit OTP & single-use `ADRK` recovery reset + replay block, and verified Owner `owner_change_password` w/ wrong-password `403` & non-owner `403` guard).
- **Headless Chrome Playwright E2E QA (`run_qa_v46b.py`):** `0` console errors, `0` page errors, `0` HTTP errors across: (a) Staff Login Modal confirming zero Owner tab/panel, (b) isolated fresh-DB `/owner-portal` First-Time Setup creation -> one-time Recovery Key banner -> auto-login -> permanent setup lock after logout, (c) Dedicated `/owner-portal` login card with zero `company_code` fields -> real credential login into `?ad_portal=owner` Owner Console, (d) Owner Profile Recovery Key rotation & in-console `Change Password`, and (e) Forgot Password reset roundtrip cleanly verified.

---

## Release v4.6.0 — Module 1: Multi-Tenant Company Isolation, Owner Platform & RBAC (2026-12-06)

1. **Company Code & Clean Subpath URL Routing (`ad-universe-core.php`, `functions.php`, `theme.js`):**
   - Enhanced `ad_universe_resolve_company_by_request_slug()` (keyed cache) to route `/<company_slug>/crm`, `/billing`, `/erp`, `/tech`, `/technician`, `/admin`, `/customer`, `/portal` directly to that company's workspace with `company_id` isolation and without loading Home landing assets.
   - Company #1 defaults to `company_slug = 'ad-sales-service'`; all `ad_*` queries, `window.AD_CUSTOMER_INDEX` search JSON, and Owner Switch Scope queries stay 100% isolated per `company_id`.
2. **Owner Platform Console (`class-ad-portal-auth.php`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `modals.php`):**
   - **Main Login Modal Owner Access (`#btnRoleOwner` -> `#panelOwner`):** Owners log in directly from `AD Universe Access` using standard WordPress authentication (`_ad_owner_verified === '1'` + `manage_options`, setting HttpOnly `ad_owner_gate` cookie) — zero leaked secret `?ad_owner=` URLs in public HTML.
   - **14-Day Auto Free Trial & Subscription Lifecycle:** `handle_public_trial_signup()` auto-provisions 14 days with **all modules enabled** (`premier`), seeds starter `Branch Manager` custom role, and logs into `ad_owner_leads`; Owner can **Convert to Paid**, toggle per-company modules, **Reset Operational Data**, or **1-Click Delete Trial** (`delete_trial_company`).
   - **Custom Plan Builder (`ad_subscription_plans`, `#adOwnPanePlans`):** Create/edit reusable SaaS plan templates (`Plan Name`, duplicate-safe `Plan Code`, `Active Member Limit`, `Max Branches`, `Duration Days`, `Annual Price` with `step="1"`, and modular checkboxes) and apply them in `save_company` / `convert_trial_company`.
   - **Company Edit & Strict Active Member Seat Pool (`get_company_seat_usage`):** Load existing companies via `#adOwnerEditCompanyPicker` (`ADERP.loadCompanyToEdit`), enforce strict `CRM + Billing + Company Admin + Technicians` active seat cap (HTTP `409` on overflow; customers exempt), and immediately free seats when a staff member (`toggle_staff_status`) or technician (`toggle_technician_status`) is deactivated.
   - **Owner Inquiry Lead CRM (`ad_owner_leads`, `#adOwnPaneOwnerLeads`) & Company Audit/Error Logs (`ad_audit_logs.severity`, `#adOwnPaneLogs`):** Track separate SaaS inquiries with 1-click `Activate 14-Day Trial` conversion; filter per-company logs by **All Events** or **Warnings & Errors Only**.
3. **Company Admin Custom Roles & Granular RBAC (`ad_custom_roles`, `#erpTab_system`, `class-ad-security.php`):**
   - Added **Staff & Seat Quotas (`#adSysPaneCreateUser`)** showing live seat usage progress bar (`used / limit`), `ad_company_admin` creation support, custom role assignment (`assign_staff_custom_role`), and staff Activate/Deactivate seat toggles — all strictly checking `target_user` `company_id === $cid`.
   - Added **Custom Roles & RBAC Builder (`#adSysPaneRoles`)** with granular module × action (`View`, `Create`, `Edit`, `Assign`, `Export`) checkboxes enforced in UI navigation (`get_grouped_nav()`), `AD_Universe_ERP_API::dispatch()`, and CSV export (`handle_csv_export()`).
4. **Schema Upgrades (`class-ad-activator.php`, `tests/preview_wpdb.php`):**
   - Expanded `dbDelta` Enterprise Schema from `42` to **`45`** `ad_*` tables (`ad_subscription_plans`, `ad_owner_leads`, `ad_custom_roles`) + `ad_audit_logs.severity` and `ad_companies.plan_id` upgrade columns.

### Verified Checks (`v4.6.0` Latest Run)
- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/` (`0` errors).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** **`54 Passed, 0 Failed`** (`45` SQL tables compiled cleanly; verifies `/acme-ro/crm` routing, `5`-seat active limit blocking 6th staff w/ HTTP `409`, customer seat exemption, instant seat release on `toggle_staff_status`, Custom Role `billing.create` HTTP `403` enforcement, and cross-company `assign_staff_custom_role` IDOR HTTP `403` block).
- **Headless Chrome Playwright E2E QA (`run_qa_v46.py`):** `0` console errors, `0` page errors, `0` HTTP errors across `#btnRoleOwner` login modal tab (`0` secret token leak), Custom Plan Builder create + delete, Owner Lead CRM create + `Activate 14-Day Trial`, Edit Company `max_users` limit load & save, `Audit & Error Logs` severity filter, 1-click `Delete` trial cleanup, clean subpath `/ad-sales-service/crm` workspace render (`50 Seat Limit`), Admin `Staff & Seat Quotas` (`5 / 50 Used`), and `Custom Roles & RBAC Builder` persistence check.

---

## Security & IDOR Audit Patch (2026-12-06)

- **New Global Skill Created:** Saved Cloudflare-adapted `Security & IDOR Audit` skill at `C:/Users/RIPAN/.gemini/config/skills/security-idor-audit/SKILL.md`.
- **Fixed IDOR & Multi-Tenant Bugs in `ad_universe_wordpress`:**
  1. `class-ad-erp-api.php` (`add_complaint_message`, `L804-L870`): Enforced `technician_id === $my_tid` (and accepted status) for technicians and `customer_id === $my_cid` for customers before inserting complaint messages or notifications.
  2. `class-ad-erp-api.php` (`submit_part`, `L1043-L1105`): Enforced `ad_complaints` lookup + `technician_id === $tech_id` (and accepted status) for technicians before inserting part submissions or updating complaint payment/Razorpay fields.
  3. `class-ad-erp-api.php` (`complete_pm_visit`, `L1338-L1358`): Enforced `technician_id === $my_tid` for technicians and added `'company_id' => $cid` to `$wpdb->update()` `WHERE`.
  4. `class-ad-erp-api.php` (`book_complaint` `L520-L535` & `get_complaint_detail` `L788`): Verified `appliance_id` ownership (`company_id = %d AND customer_id = %d`) before linking an appliance to a complaint or returning its dossier details.
  5. `class-ad-erp-api.php` (`generate_payroll`, `L1515`) & `class-ad-suite-api.php` (`save_hr_request` `L660-L685`, `save_user_permissions` `L1564-L1590`): Locked `technician_id` on `save_hr_request` to the authenticated technician (blocking holiday publishing), blocked cross-company user permission edits, and added `company_id = %d` to `$wpdb->update()` `WHERE` clauses.
  6. `class-ad-admin-page.php` (`L131`, `L170`, `L248`): Scoped `ad_service_bookings` admin queries & status updates by `company_id = %d` via `$wpdb->prepare()`.
- **Verified Checks (Post-Fix):** `PHP_LINT_FILES=43 ERRORS=0`, `verify_wp_suite.php`: `51 Passed, 0 Failed` (including Test 16 IDOR regression tests), clean ZIPs rebuilt (`ad-universe-theme.zip` SHA-256 `055f3cf28dd8f61183b69e9fdf6cdbc77f45dc37250222a3377738f812a7173e`, `ad-universe-core.zip` SHA-256 `c8738afdd915f7ecc8588f19d0b8c095a4b9d920757a9377e555d7014a4b788d`, `AD_Universe_WordPress_WooCommerce_Complete_Package.zip` SHA-256 `1a8c0959e81dc88d026d2096400582fbdedbe3d8e1996f69593dbe873135c03e`).

---

## Release v4.5.0 — Completed Summary (2026-12-06)

1. **Stealth Technician Start Duty & Category Specialization:**
   - Removed visible `"Share Live GPS Pin"` and `"Duty & GPS"` navigation text; replaced with **`Start Duty`** / **`End Duty`** (`Duty`), silently running background `navigator.geolocation.watchPosition` + `tech_gps_ping`.
   - Added multi-category checkboxes per technician (`ad_technicians.categories` CSV) plus `brand` master type in `CRM Masters`, filtering Technicians by product category across Dispatch Assign, Map Pin Assign, Ticket Create, and Bulk Services Allocate.
2. **Mobile-First Technician Portal, Locked-Until-Accept Dossier, UPI QR & Today-Only Visibility:**
   - Redesigned Tech queue into mobile-first stacked cards (`adTechCardsList`) with Bulk Accept (`bulk_accept_complaints`), masking Customer phone/address until acceptance.
   - Added inside-job Dossier Modal (`#adTechJobModal`) with direct Call/WhatsApp/Maps, appliance & office remarks, Parts Entry (`submit_part` pre-bound), 6-Digit OTP Verification, and offline-safe **UPI QR SVG + Razorpay Payment** generator (`qr` SVG).
   - Closed/OTP-verified complaints auto-expire from Tech feed after today (`gmdate('Y-m-d')`).
   - Isolated `#erpTab_tech_commission` with ONLY `Today | This Week | Monthly` filters + `Customer Name | Date | Commission (₹)` table (moved `.is-tech-compact` KPI strip inside `#erpTab_crm` so zero complaint counts show on Commission).
3. **Customer Easy ID/Password, Clean Sidebar, Bulk CSV Template & 3-Unit Appliance View:**
   - Default Customer ID = **10-digit Mobile Number** (plus mobile lookup in `attempt_wp_login`) and memorable password `FirstName@Last4Mobile` (e.g. `Ramesh@3210`, built by `AD_Universe_Security::build_easy_customer_password()`), with `Send ID & Password` inside Customer 360.
   - Cleaned duplicate Customer sub-links from the left sidebar (`get_grouped_nav()`), raised `.ad-c360-applist` `max-height` to `326px` (3 units before scrolling), and added CSV Template / Bulk Upload / Export CSV controls in Customer List.
4. **Live Dispatch Online Switch, Plotted Interactive Map Modal, Bottom OTP Fix & Ticket Modal:**
   - Added `All | Online | Offline` Tech filter (`#adDispatchTechStatusSwitch`) with active-hover accent retention, plotted complaint & tech pins + `Expand Map ↗` (`#adMapFullscreenDialog` with Haversine km nearest-tech ranking & 1-click Assign).
   - Fixed bottom Dispatch table 6-digit OTP verification (`update_complaint` auto-promotion + `service-dispatch.js` initializing `AD_DISPATCH_LIVE_UPDATE` cleanly even when unassigned queue is `0`).
   - Added clickable Ticket Detail & Remarks/Customer Messages Modal (`#adComplaintDetailModal`, `ad_complaint_messages`), Website Booking -> Complaint auto-sync (`sync_bookings_into_complaints()`), compact tables (`is-compact`), whole-box `date`/`time` pickers (`showPicker()`), and short `26`-year doc numbers (`TKT-26-...`, `WP-26-...`, `INV-26-...`, `AMC-26-...`, `MFG-26-...`).
5. **AMC/Warranty Auto-Scheduler, Vyapar Manufacturing, Dark Mode Contrast, Logo Box & Multi-Tenant SaaS:**
   - `create_amc` & `create_invoice` (`warranty_months > 0`) auto-schedule periodic visits in `ad_scheduled_services` with clickable Services Calendar (`#adSvcPaneCalendar`), multi-filters, **Bulk Allocate Technicians**, and **Notify Selected Customers** (`ad_customer_notifications`).
   - Added Vyapar-style `#erpTab_manufacturing` (`ad_manufacturing_orders`) with dynamic Raw Material BOM costing, assembly checklist, and `Complete & Stock`.
   - Removed `.ad-office-mark.has-logo` orange container background/padding so logo renders purely transparent; fixed Dark Mode input/card/table contrast across portals; extracted `#adErpToast` cleanly out of Overview Detailed mode.
   - Added `company_code` login, `/<company-slug>/` subpath tenant URL routing (`ad_universe_resolve_company_by_request_slug`), isolated `ad-universe/companies/<slug>` upload directories, `company_id` filter on `ad_service_bookings`, and Owner **SaaS Usage & Trial Pipeline**, **Convert Trial**, **Reset Company Data**, and **Audit & Error Logs**.

### Verified Checks (`v4.5.0` Latest Run)
- **PHP Syntax Lint:** `43` files checked (`0` errors).
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `50 Passed, 0 Failed` (`42` SQL tables compiled cleanly).
- **Headless Chrome Playwright QA (`run_qa_v45.py`, 1280/1440px Desktop & 390px Mobile):** `0` console errors, `0` page errors, `0` HTTP errors across Owner Usage/Logs, Dispatch Online/Offline Switch, Expanded Nearest-Tech Map Modal, Direct Bottom-Row OTP Verify (`OTP Verified`), Detailed Overview Toast Separation, Easy Mobile/Password (`9876543210` / `Ramesh@3210`), Customer 360 Send Button, AMC/Services Calendar (`12` rows), Manufacturing Live BOM (`₹920.00`), Dark Mode Input Contrast (`rgb(32, 28, 25)` / `rgb(243, 237, 230)`), Stealth Mobile Tech Dossier + QR (`adTechJobModal`), Pure Tech Commission Tab, and `/ad-sales-service/` Slug Routing (`HTTP 200`).
- **Upload-Ready ZIP Packages (`C:/Users/RIPAN/Downloads/AD_Universe_WP_Upload_Ready/`):**
  - `ad-universe-theme.zip`: `65` files (`4,805,988` bytes, `dirty_or_backslash=0`, SHA-256: `055f3cf28dd8f61183b69e9fdf6cdbc77f45dc37250222a3377738f812a7173e`)
  - `ad-universe-core.zip`: `17` files (`968,574` bytes, `dirty_or_backslash=0`, SHA-256: `ea10b9df7e830b8c5a45e607092c1c49bd17b6a652cfdace958cb7302508d460`)
  - `AD_Universe_WordPress_WooCommerce_Complete_Package.zip`: `85` files (`5,795,900` bytes, `dirty_or_backslash=0`, SHA-256: `fa3a161c3145b7c59ff311048063be4cfab8b26925dba33da47447f9cb98be5a`)

---

## 1. v2.1.0 Completed Summary (TITAN V1 Executed)

1. **Transparent Logo (`company-logo.png`) & Clean Stage:**
   - Removed the black background from `assets/img/company-logo.png` (`1125 x 811` transparent PNG via edge-floodfill alpha extraction) and cleared `.pub-brand-stage`, `.pub-brand-media`, `.company-brand-image` backgrounds/shadows.
2. **Dedicated `Dashboard Overview` Tab (No Sticky Dashboard Above Other Tabs):**
   - Moved the KPI Grid + Figma `Dashboard CRM` Bento Row (`Service & Revenue Overview`, `Ticket & SLA Progress`, `Upcoming Schedules`) + `Quick Workspace Launch` into its own `#erpTab_overview` tab for `admin`, `crm`, `billing`, `platform`, and `customer`. Clicking `Customer 360`, `Leads`, `Inventory`, `Billing`, `Accounts`, `HR`, `Locations & Webhooks`, or `Support` now renders ONLY that module cleanly.
3. **All Form Submit Buttons & Toast Feedback Fixed:**
   - Fixed silent HTML5 validation blocking on enhanced `<select>` dropdowns (`ADSearchSelect` moves `required` to `data-ad-required="1"`, highlights `.ad-combo.is-invalid`, opens the searchable popover, and displays a toast instead of silently blocking submits).
   - Added `ADUniverseUI.copyText()` for 1-click Webhook URL / Verify Token copying and ensured `ADERP._send()` always surfaces floating bottom-right toasts even when scrolled down.
4. **Expanded 3-Language (`EN` | `हिंदी` | `ગુજ`) & Dark/Light Mode Fixes:**
   - Expanded `I18N_MAP` across new & existing tabs, buttons, placeholders, and public/storefront labels with `MutationObserver` re-translation on dynamic modals/tables.
   - Replaced remaining hardcoded `#20374e`/`#4e6174` inline colors on `public-pages.php` (`Pricing` cards) with CSS custom properties (`var(--ad-text)`, `var(--ad-muted)`).
5. **New Drive Video Modules (33 Additive `dbDelta` Tables):**
   - **Locations Master (`ad_locations`):** Country, State, and City management (`save_location`).
   - **Messaging (`ad_messaging_configs`):** Per-branch Email SMTP, SMS API Gateway, and WhatsApp Cloud API (with Webhook URL & Verify Token Copy buttons).
   - **Connect CRM Webhooks (`ad_lead_webhooks`):** Google Ads & Facebook Lead Form Webhook setup + live `Test Google/Facebook Lead Capture` into `ad_leads`.
   - **Subscriptions, Support & Customization (`ad_support_tickets`):** `My Subscriptions` quota table + Printable view, `Add Support Ticket` & `Customization Request` + inline `Reply`, plus SEO Meta Title & Description in Company Settings.

6. **Wireframe Home Page & Product Storefront Removal (`v2.2.0`):**
   - Permanently removed `template-parts/storefront-app.php`, `template-parts/storefront-page.php`, and all public Store/Cart storefront links from `left-rail-shell.php`, `header.php`, `public-pages.php`, and `tests/preview_server.php`.
   - Rebuilt `front-page.php` and `footer.php` to match the exact 7-section wireframe: (1) Hero with `ad_universe_hero.jpg` + 4 stacked buttons (1st & 4th Active, middle 2 Coming Soon), (2) Space, (3) All Details Zig-Zag Image/Text rows, (4) FAQ / Why Choose Us, (5) Centered circular Founder Image + Quote, (6) 3-card Google Reviews + dots, and (7) 3-column Footer (Transparent Logo | 2-column Links | Map + Address).

---

## 2. Verified Checks (v2.1.0 Latest Run)

- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `31 Passed, 0 Failed` (verifies all `33` SQL tables, Hidden Owner Gate, Silver vs Premier plan gating, Technician privacy & separate Commission tab, zero horizontal top menu, CSV formula sanitization, paise-safe GST & Payroll math).
- **Live HTTP + Cookie + SQLite Smoke Suites (`http://127.0.0.1:8789/`):** Verified logins (`tech1`, `tech2`, `admin`, `owner`), `submit_part` -> `409` bill block -> `decide_part` approve -> `200` bill, `save_location`, `save_messaging_config`, `connect_lead_webhook`, `test_lead_webhook`, `save_support_ticket`, `reply_support_ticket`, `save_company_settings` (SEO), transparent `company-logo.png`, and `#erpTab_overview` separation.
- **Upload ZIP Hygiene Check (`C:/Users/RIPAN/Downloads/AD_Universe_WP_Upload_Ready/`):** `ad-universe-core.zip`, `ad-universe-theme.zip`, and `AD_Universe_WordPress_WooCommerce_Complete_Package.zip` rebuilt cleanly with `DirtyOrBackslash=0`.
- **Browser QA Note:** Headless Chrome DevTools (`chrome://inspect/#remote-debugging`) was disconnected after the system restart during final QA; all backend/HTML/HTTP/SQLite/ZIP checks passed and `http://127.0.0.1:8789/` is live for direct browser inspection.

---

## 3. Reference Website Structure Scan (2026-12-04)

- **Reference URL Scanned:** `https://shreerakhi.in/` (using global `scrapling` environment at `C:\Users\RIPAN\AI_Tools\scrapers\venv\Scripts\python.exe`).
- **Deliverable Created:** `C:\Users\RIPAN\.gemini\antigravity\scratch\ad_universe_wordpress\WEBSITE_PLAN.md` (Pages/Sitemap, 17 Home Page sections, and extracted CSS Color Theme & Typography).
- **Status:** Structure scan complete; full website code intentionally not written yet per user instruction.


---

## Release v3.0.0 — MYSERVICECRM Features + Envato RelationX Graphical Customer View (2026-12-05)

### Highlights & Design Decisions
- **MYSERVICECRM Service ERP Suite Integration** (inspired by `MYSERVICECRM.TECH` operational workflows, styled natively in AD Universe `#20374e` & `#2563eb` Dark + Light theme):
  - **Call Aging Alert Grid (`.ad-aging-grid`)**: 3-day, 6-day, 12-day, and 12+ day unresolved call severity cards + 8-card symmetric **4x2** Call-Type KPI counter grid (`TOTAL CALLS`, `ASSIGNED CALLS`, `PENDING / NEW CALLS`, `CALLS CLOSED`, `BREAKDOWN CALLS`, `PM SERVICE CALLS`, `CUSTOMERS (360)`, `COLLECTED REVENUE`).
  - **CRM & Service Masters + Bulk CSV Import (`#erpTab_masters`)**: Supports `oem`, `hsn`, `category_brand`, `complaint_issue`, `complaint_source`, `payment_mode`, `expense_type`, `hold_sub_status`, plus CSV import for `customers` and `items`.
  - **Rich Complaint Booking & Queue Filters**: Added Call Types (`PM Service`, `Breakdown`, `Installation`, `Paid Service`, `General Service`, `Repeat Call`, `Courtesy Call`), priority, schedule date, and approx cost in `book_complaint` (`custom_fields_json`), plus interactive status chips (`All`, `Assigned`, `Completed`, `Closed`) and text filter (`adFilterJobsTable` / `adFilterJobsQuery`).
  - **AMC Installments & Monthly PM Calendar**: `create_amc` supports `full` or `installment` schedules (`ad_installments` table) with `receive_installment_payment` (`UPI`) and a monthly `.ad-cal-grid` Preventive Maintenance & Service calendar.
  - **Employee Stock Challans & User Permissions Matrix**: `employee_stock_tx` tracks `issue` / `return` stock movements (`ad_employee_stock`) with over-issue guard (`HTTP 422`), plus granular module/export toggles in `ad_user_permissions` and extended company settings (`care_no`, `upi_qr_id`, `job_terms`, `review_msg`).
- **Envato RelationX Graphical Customer View & Profile Spotlight**:
  - **Overview Bento (`.ad-env-bento`)**: Dual-Spline SVG trend chart, Concentric Multi-Ring Customer & SLA SVG Donut, Upcoming Schedules card, and Right Featured **Customer Profile Spotlight (`.ad-env-profile`)** with online indicator, segmented completion bar (`.ad-seg-bar`), and 3 circular-icon KPI tiles (`.ad-mini-tiles`).
  - **Global Live Customer Search (`#adTopGlobalSearchInput` + `#adTopSearchDrop`)**: Searches `window.AD_CUSTOMER_INDEX` (strictly rendered for `admin`, `crm`, `billing`, `platform`; completely hidden from `technician` and `customer`) and opens the **2-column Graphical Customer 360 Dossier (`#adCust360Modal`)** without collapsing the Left-Side Navigation Rail.
- **Critical Bug Fixes Verified via Headless Chrome (`Playwright`)**:
  - Fixed `MutationObserver` infinite microtask loop in `ad-redesign.js` when switching to Hindi (`हिंदी`) or Gujarati (`ગુજ`) by filtering to `Element` nodes (`nodeType === 1`) and wrapping scans with `obs.disconnect()` + `obs.takeRecords()`.
  - Prevented `globalTopSearch` from hiding Left-Side Navigation Rail menu buttons during customer searches.
  - Suppressed false `"Saved successfully."` toasts in `theme.js` and `ad-redesign.js` for read-only `get_customer_360` and `dashboard_data` fetches.

### Modified Files (`v3.0.0`)
- [ad-universe-core.php](wp-content/plugins/ad-universe-core/ad-universe-core.php)
- [class-ad-activator.php](wp-content/plugins/ad-universe-core/includes/class-ad-activator.php)
- [class-ad-erp-api.php](wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php)
- [class-ad-suite-api.php](wp-content/plugins/ad-universe-core/includes/class-ad-suite-api.php)
- [class-ad-portal-ui.php](wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php)
- [class-ad-suite-ui.php](wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php)
- [functions.php](wp-content/themes/ad-universe-theme/functions.php)
- [style.css](wp-content/themes/ad-universe-theme/style.css)
- [dashboard-crm.css](wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css)
- [ad-redesign.js](wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js)
- [theme.js](wp-content/themes/ad-universe-theme/assets/js/theme.js)
- [verify_wp_suite.php](tests/verify_wp_suite.php)
- [preview_server.php](tests/preview_server.php)


---

## Release v4.0.0 — Deep Navy + Ice-White Service Operations Kanban & Financial Customer 360 (2026-12-05)

- **Unified Deep Navy (`#061A38`) + Ice-White (`#F3F7FC`) Design System** (`dashboard-crm.css`): Left sidebar with subtle electric-blue wave glow, accordion sub-menus (`.ad-nav-sub`), and cohesive light/dark palette.
- **Executive Overview `[ Analytical | Detailed ]` Switcher** (`class-ad-portal-ui.php`, `ad-redesign.js`): `adSwitchOverviewMode()` toggles `#adOverviewAnalytical` and `#adOverviewDetailed`.
- **Service Operations & Live Dispatch Kanban (`#adKanbanBoard`)**: Filter Jobs & Dispatch panel, 5-column Kanban (`New`, `Assigned`, `In Progress`, `OTP Pending`, `Completed`), clickable Customer 360 buttons on every card & table row, `Live Technicians` sidebar, and wide `.ad-otp-wide-input` 6-Digit OTP box.
- **Financial & Parts Customer 360 Dossier** (`class-ad-erp-api.php`, `ad-redesign.js`): `get_customer_360` computes `financial_summary` (`total_purchases`, `parts_total`, `parts_cost`, `net_profit`, `margin_pct`, `jobs_total`, `jobs_done`, `jobs_pending`) and `parts_used`, rendered in a 4-KPI + 3-column Bento + 4-card bottom layout with Registered Appliances, Wide 6-Digit OTP, GST Invoices, Spare Parts Used, AMC/EMI Status, and Profit Sparkline.


---

## Release v4.1.0 — Service Dispatch, Customer 360 and Animated Homepage (2026-12-05)

### Website changes

- Admin and CRM open on Jobs & Tickets. The orange and white service workspace includes seven counters, the five-stage ticket board, date, area and status filters, technician activity, scheduling and the dispatch queue. Dashboard remains available from the left rail.
- Dispatch displays company-scoped records. Auto Dispatch recommends an eligible technician from the service area, presence and current workload. Staff confirm the assignment. Route View shows the last saved GPS check-in, with a Maps link on each available pin.
- Customer 360 now opens as a full workspace page from a customer in search, the directory or a ticket. It includes appliances and warranty, service history and six-digit OTP, invoices, recorded parts, AMC and installments. Its financial view uses recorded invoices and parts cost where authorized and available.
- The public homepage follows the submitted animated demo with a local appliance video, pause control, reduced-motion poster, ERP preview and four feature columns. The page retains left navigation, trial and portal access, and the existing detail sections.

### Files updated

- Core plugin `ad-universe-core.php`, `includes/class-ad-portal-ui.php`, `includes/class-ad-erp-api.php` and `includes/views/dispatch.php`.
- Theme `style.css`, `functions.php`, `front-page.php`, `assets/css/service-dispatch.css`, `assets/css/customer-360.css`, `assets/css/home-landing.css`, `assets/js/theme.js`, `assets/js/ad-redesign.js`, `assets/js/service-dispatch.js`, `assets/js/home-landing.js` and artwork under `assets/img/` and `assets/video/`.
- Local preview harness `tests/preview_server.php`.

### Verification

- PHP 8.4 syntax checks passed for 43 PHP files. All theme JavaScript passed Node syntax checks. The repository test suite passed 32 of 32 checks.
- Chromium desktop, laptop and mobile tests checked the service dashboard, global search, filters, schedule, manual and suggested assignment, Customer 360, and homepage video, accessibility controls and sign-in navigation.
- Isolated SQLite tests confirmed company separation, assignment conflict handling, customer OTP, parts approval and stock deduction before billing.

### Apply the update in WordPress

Use the separately packaged `ad-universe-core.zip` in **Plugins → Add New Plugin → Upload Plugin** and `ad-universe-theme.zip` in **Appearance → Themes → Add New Theme → Upload Theme**. Replace the installed copies and keep both active. There is no additional database migration or demo data import to run for this update. Open the homepage at `/` and use the existing Admin or CRM portal sign-in to view Jobs & Tickets. The full project ZIP includes the source and the existing local preview fixture. Installation was exercised in the repository preview and is pending on the live host.


---

## Release v4.1.1 — Staff Dashboard, Full Sidebar and Customer Forms (2026-12-05)

- Dashboard opens Service Operations & Live Dispatch on the Admin and CRM workspace, including `/?ad_portal=staff`. Jobs & Tickets opens the same workspace at the Kanban board. Dashboard Overview retains Executive Overview, and Customers & CRM retains the original ticket status and OTP table.
- Restored the original role and plan scoped sidebar modules with groups expanded on load. Menu search exposes matching entries across collapsed groups. The office footer displays the company plan, remaining days and member limit.
- Customers & CRM shows Add Customer and a useful empty-directory state before the first record. Add Customer focuses Full Name. Saving the first customer enables Customer 360 from the directory.
- Renamed the form field and divider classes filtered by EasyList across ERP and public forms. Renamed the shop widget wrapper for the same compatibility issue. The theme and plugin versions are both 4.1.1, with a new theme asset version.
- Replacing the plugin and theme requires no database migration or demo import.

### Modified files

- Core `ad-universe-core.php`, `includes/class-ad-portal-ui.php`, `includes/class-ad-suite-ui.php`, and `includes/views/dispatch.php`.
- Theme `functions.php`, `style.css`, `template-parts/public-pages.php`, CSS assets `theme.css`, `dashboard-crm.css`, `service-dispatch.css`, and scripts `theme.js`, `ad-redesign.js`.
- `tests/verify_wp_suite.php` adds two regressions. `tests/preview_server.php` refreshes asset versions.

### Verification

- All 43 PHP files passed PHP 8.4 lint. All JavaScript passed Node syntax checks. The test suite passed 34 of 34 checks.
- Chromium at 1366 × 900 and 390 × 844 was tested on WordPress 6.8.12 and MariaDB 11.8.9 using local Admin and CRM sessions and simulated EasyList rules. Tested staff landing and navigation, menu search, visible forms, first-customer save and Customer 360 opening, and preserved ticket and OTP access.
- The production staff route showed a sign-in screen in the available session. Production deployment and authenticated checks are pending.


---

## Release v4.2.0 — Home Routing Fix, Unified Orange Theme, Company Logo, Workflow Deduplication & Bottom Complaints Setup (2026-12-05)

### Highlights & Fixes

1. **Animated Homepage & `/home` URL Routing (`functions.php`, `inc/template-tags.php`, `front-page.php`, `tests/preview_server.php`):**
   - Preserved the user's `home-landing.php` animated hero (`#home-title`, appliance video/motion controller, orange ERP dashboard preview, and feature/workflow sections) on `/` and defaulted public & landing routes consistently to `light` mode (`ad-home-landing`).
   - Added `ad_universe_is_home_slug_request()` so `/home`, `/home/`, `/home-page`, `/homepage`, `/overview`, or WordPress static pages named Home always load `front-page.php` with `home-landing.css`/`js` instead of falling back to blank `page.php` or WooCommerce pages.
   - Guarded `assets/js/home-landing.js` against missing video/motion DOM elements so `?ad_page=service|contact|features|pricing|guide|register` run with zero JS errors.

2. **Site-Wide Uniform Orange + Warm Cream Theme & Dark Mode Fixes (`theme.css`, `dashboard-crm.css`, `service-dispatch.css`, `home-landing.css`, `customer-360.css`):**
   - Purged all leftover `#2563eb`, `#0d6efd`, `#1d4ed8`, `#3b82f6`, `#20374e`, and `#061a38` blue/navy styling across public pages, portals, login modals, SVGs, checkboxes (`accent-color: #e34d00`), and searchable `<select>` popovers (`.ad-combo-menu` selected/highlighted items now render vibrant Orange gradient `linear-gradient(155deg, rgb(238, 87, 0) 0%, rgb(215, 65, 0) 100%)` everywhere).
   - Fixed `.ad-otp-wide-input` 6-digit OTP box sizing and prevented `WhatsApp` button mid-word line-wrapping in Customer 360.
   - Dark Mode left-rail sidebar inactive tabs & language switcher pills render crisp light contrast (`#faf7f5`).

3. **Real Company Logo Branding Everywhere (`company-logo.png`):**
   - Replaced all generic `<span class="ad-office-mark">AD</span>` text placeholders and sidebar/topbar/footer/modal droplet icons with `<span class="ad-office-mark has-logo"><img class="ad-office-logo-img" ... company-logo.png ...></span>` inside the signature rounded Orange pill badge (`left-rail-shell.php`, `footer.php`, `modals.php`, `class-ad-portal-ui.php`, `class-ad-suite-ui.php`).

4. **Deduplicated Navigation & Fixed Workflows (`class-ad-portal-ui.php`, `public-pages.php`, `ad-redesign.js`, `service-dispatch.js`):**
   - Split `Jobs & Tickets` onto its own `#erpTab_jobs` workspace for Admin/CRM while keeping `Dashboard` on `#erpTab_dispatch` and `Customers & CRM` on `#erpTab_crm` (preserving strict Technician/Customer `#erpTab_crm` privacy isolation and separate `#erpTab_tech_commission`).
   - Fixed `Analytics & SLA` (`#erpTab_overview`) KPI/Aging cards to route into targeted `#erpTab_jobs` filtered views via `ADERP.openComplaints(statusFilter)` instead of all routing to `crm`.
   - Separated public **Doorstep Service** (`?ad_page=service` with `[ad_service_booking]`) from **Contact & Showroom** (`?ad_page=contact`), and replaced dead `?ad_store=1` fallback links with `?ad_page=service`.

5. **Bottom Searchable All Complaints & 6-Digit OTP Verification Panel (`includes/views/dispatch.php`, `assets/js/service-dispatch.js`):**
   - Kept the upper 5-column Kanban Board, Filter Sidebar, Live Technicians, Route View, Schedule, and Dispatch Queue intact while embedding a full searchable `#adDispatchComplaints` table (`#adDispatchComplaintSearch`, live status filter chips, Customer 360 links, Technician column, and inline Status + 6-Digit OTP Update form) directly underneath on the Dashboard.

6. **Rich Multi-Detail Customer Search Dropdowns (`class-ad-portal-ui.php`, `assets/js/ad-redesign.js`):**
   - Added `AD_Universe_Portal_UI::render_customer_options()` and upgraded `ADSearchSelect` so Customer searchable dropdowns (Sales Invoice/Billing, Service Tickets, Appliances, AMC, Rental, Loyalty) display & search across multi-line metadata: `Full Name` + `CUS-XXXX · Mobile · Area · GSTIN`.

### Modified Files (`v4.2.0`)
- Core plugin (`v4.2.0`): `ad-universe-core.php`, `includes/class-ad-portal-ui.php`, `includes/class-ad-suite-ui.php`, `includes/class-ad-portal-auth.php`, `includes/views/dispatch.php`.
- Theme (`v4.2.0`): `style.css`, `functions.php`, `inc/template-tags.php`, `front-page.php`, `header.php`, `footer.php`, `template-parts/left-rail-shell.php`, `template-parts/public-pages.php`, `template-parts/modals.php`, `assets/css/{theme.css,dashboard-crm.css,service-dispatch.css,home-landing.css,customer-360.css}`, `assets/js/{ad-redesign.js,service-dispatch.js,theme.js,home-landing.js}`.
- Tests: `tests/preview_server.php`, `tests/verify_wp_suite.php`.

### Verification (`v4.2.0`)
- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `40 Passed, 0 Failed` (6 new v4.2.0 regression assertions covering `/home/` routing, real `company-logo.png`, zero blue hex colors, distinct routes, multi-detail Customer `<option>` metadata, and bottom Dispatch Complaints + OTP table).
- **Playwright Chromium E2E (`1366x900` & `390x844`):** Zero console errors, zero uncaught page errors, zero horizontal overflow; verified `/`, `/home/`, `/home-page/`, distinct `?ad_page=service` vs `?ad_page=contact`, bottom Dispatch `#adDispatchComplaints` search filtering, `#erpTab_jobs` vs `#erpTab_crm` split, Customer 360 (`Aadil Mansuri`), multi-line Customer dropdown (`Aadil Mansuri | CUS-E1D9A1 · 9123456789 · Panigat, Vadodara · GSTIN: 24ABCDE1234F1Z5`) with Orange gradient & checkbox accent (`rgb(227, 77, 0)`), Dark/Light toggle, and Technician privacy isolation.


---

## Release v4.3.0 — Image 2 Theme Palette, 1-at-a-Time Entry Forms, Worldwide Cascading Locations Master, Dedicated Area Column & Appliance Image Upload (2026-12-05)

### Highlights & Fixes

1. **Unified Image 2 Theme Palette Site-Wide (`theme.css`, `home-landing.css`, `dashboard-crm.css`, `service-dispatch.css`, `customer-360.css`, `public-pages.php`):**
   - Applied the user's selected Image 2 palette across the entire public homepage, subpages, left sidebar, topbar, portals, dispatch kanban, Customer 360, charts, searchable dropdowns, and checkboxes: Warm Deep Espresso Charcoal Left Sidebar (`#332e2a` → `#25211d` / `#2f2a27` → `#24201d`), Warm Linen Cream Canvas (`#f4efea`), Crisp Porcelain Cards (`#fffdfb`), and Terracotta Copper-Orange (`#b55132` / `linear-gradient(155deg, #c15a38 0%, #9f4326 100%)`), plus readable Dark Mode contrast (`#f5efe9` light sidebar text).

2. **One Thing Open At A Time (No Simultaneous Multi-Form Stacking):**
   - **Customers & CRM (`#erpTab_crm`):** Focused single-view mode bar (`Customer 360 Directory` | `+ Add Customer` | `+ Register Appliance` | `+ New Service Ticket`) via `ADERP.openCrmMode(...)` so clicking `Customers & CRM` opens only the Directory, clicking `+ Add Customer` opens only Customer registration (`#adCrmPaneCustomer`), and clicking `+ Register Appliance` opens only Appliance registration (`#adCrmPaneAppliance`). Updated Customer self-service mode bar identically (`My Complaints & 6-Digit OTP` | `+ Book Service Request` | `+ Register My Appliance`).
   - **Jobs & Tickets (`#erpTab_jobs`):** Added single-view mode switcher (`All Complaints & OTP Queue` | `+ Create New Service Ticket` | `Website Booking Inbox`) via `ADERP.openJobsMode(...)`.

3. **Separate Customer Address Lines & Pre-Filled Worldwide Cascading Master (`250 Countries -> 5,348 States -> 161,300 Cities -> Areas & Pincodes`):**
   - Added additive DB columns (`country`, `state_name` on `ad_customers`; `area` on `ad_complaints`; `area_name`, `pincode` on `ad_locations`) with non-destructive `maybe_upgrade_columns()` upgrade support (`class-ad-activator.php`).
   - Generated & bundled `wp-content/plugins/ad-universe-core/assets/data/world-locations.json` (`250` countries, `5,348` states, `161,300` cities + rich pre-seeded Indian/international Areas & Pincodes), merged dynamically in `ad-redesign.js` with custom DB rows saved via `save_location` / removed via `delete_location`.
   - Upgraded Add Customer form (`#adCrmPaneCustomer`) with separate searchable cascading dropdowns (`Country` -> `State / Province` -> `City / District` -> `Area / Zone` with custom inline fallback + auto-populated `Pincode / ZIP Code`) and dedicated separate Address Line 1 & Landmark / Installation Site Notes inputs.
   - Embedded interactive **Worldwide Country, State, City & Area Master** explorer + custom location editor directly inside both **CRM Masters (`#erpTab_masters`)** and **Locations, SMTP, SMS & Webhooks (`#erpTab_integrations`)**.

4. **Dedicated `Area / Zone` Columns, Customer 360 Sub-Tabs & Bottom Complaints List:**
   - Added `Area / Zone` input (auto-filled when selecting a Customer) on ticket creation (`#adJobsPaneCreate`) and saved explicitly in `ad_complaints.area`.
   - Added explicit **`Area / Zone`** columns across `#adDispatchComplaintsTable` and `#adJobsQueueTable`.
   - Upgraded Customer 360 (`ad-redesign.js`) with Image 2's 6-section horizontal sub-tab bar (`Customer 360 | Purchases & Jobs | AMC & EMI | Billing & GST | Parts & Stock | Activity & Notes`) AND a full-width **`Customer Complaints & Service History`** table (`#adCust360BottomComplaints`) with dedicated Area & OTP columns at the bottom of the Customer 360 view.

5. **Appliance Photo Upload (`add_appliance`):**
   - Added `input[name="appliance_image"]` with live thumbnail preview (`ADERP.previewImageFile`), server-side validation (`jpg|jpeg|png|webp|gif` <= 3 MB) via `wp_handle_upload` (`class-ad-erp-api.php` & local `tests/preview_server.php`), and real uploaded photo rendering inside Customer 360 → `Registered Appliances & Warranty`.

6. **Click-Routing & Targeted Filter Audit:**
   - Fixed `Analytics & SLA` (`#erpTab_overview`) Aging & KPI cards so each card routes specifically via `ADERP.openComplaints(...)` (e.g., `Assigned` -> `Assigned`, `New` -> `New`, `Breakdown Calls` -> query `Breakdown`, `PM Service Calls` -> query `PM Service`) instead of all opening the unfiltered list.
   - Combined `#adJobsQueueTable` status + search text filters seamlessly (`applyJobsTableFilters`), and routed Customer 360 quick buttons (`Add Job / Ticket`, `Register Appliance`, `Add Customer`, `New Invoice`, `View Stock`) to their exact focused form panes.

### Modified Files (`v4.3.0`)
- Core plugin (`v4.3.0`): `ad-universe-core.php`, `includes/class-ad-activator.php`, `includes/class-ad-erp-api.php`, `includes/class-ad-suite-api.php`, `includes/class-ad-portal-ui.php`, `includes/class-ad-suite-ui.php`, `includes/views/dispatch.php`, `assets/data/world-locations.json`.
- Theme (`v4.3.0`): `style.css`, `functions.php`, `template-parts/public-pages.php`, `assets/css/{theme.css,home-landing.css,dashboard-crm.css,service-dispatch.css,customer-360.css}`, `assets/js/{theme.js,ad-redesign.js,service-dispatch.js}`.
- Tests: `tests/preview_server.php`, `tests/preview_wpdb.php`, `tests/verify_wp_suite.php`.

### Verification (`v4.3.0`)
- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `44 Passed, 0 Failed`.
- **Playwright Chromium E2E (`1366x900` & `390x844`):** Zero console/page errors (`errors: []`), zero HTTP >= 400 responses (`http_errors: []`), zero mobile horizontal overflow; verified Image 2 colors (`rgb(47, 42, 39)` rail / `rgb(244, 239, 234)` canvas / `#c15a38 -> #9f4326` active pill), 1-at-a-time CRM & Jobs panes, `250`-country -> `UAE` (`7` states) -> `India > Gujarat > Vadodara > Panigat (390019)` cascade, appliance PNG upload & Customer 360 rendering, Area auto-fill & dedicated Area columns, 6 Customer 360 sub-tabs + bottom complaints list, overview Breakdown filter click, Worldwide Location Master explorer, and Dark mode contrast (`rgb(245, 239, 233)`).

---

## Release v4.4.0 — Strict 1-Feature-Per-Page Accordion Menus, Master Hub, Owner Feature Lockout, Customer Edit/ID-Pass, Appliance Sort, Service/AMC Messaging & Zero-Reload Dispatch (2026-12-06)

### Highlights & Fixes

1. **Strict 1-Feature-Per-Page Views & Accordion Left-Rail Dropdowns (`class-ad-portal-ui.php`, `class-ad-suite-ui.php`, `theme.js`, `dashboard-crm.css`):**
   - Eliminated ALL `.ad-erp-two-col` side-by-side multi-feature forms across HR Payroll & Leaves, Purchase & Suppliers, Inventory & BOM & Employee Stock, AMC & Rentals, CRM Leads & Form Builders, Support & Subscriptions, Store & Loyalty, and Users & Integrity.
   - Refactored `.ad-portal-rail` into expandable module accordions (`<details class="ad-portal-details ad-nav-module">`): `Customers`, `Jobs & Complaints`, `AMC & Service Messaging`, `Master`, `Leads & Form Builder`, `Technicians & HR`, `Purchase & Inventory`, `Billing & Accounts`, `Store, Settings & Admin`, and `Platform Owner (Private)`. Clicking any sub-item calls `ADERP.switchSubPane()` showing **only that single feature pane**.

2. **Dedicated Unified `Master` Dropdown Hub (`class-ad-suite-ui.php`, `class-ad-suite-api.php`, `class-ad-security.php`):**
   - Grouped all website dropdown & location masters under the `Master` left-rail accordion (`Countries & States (World)`, `Cities, Areas & Pincodes`, `Categories & Brands`, `OEM / Manufacturers`, `HSN & Tax Codes`, `Complaint Issues`, `Complaint / Lead Sources`, `Payment Modes`, `Expense Types`, `Terms & Job Policies`, `All CRM Masters Table`, `Bulk CSV Import`).
   - Added `update_crm_master`, `toggle_crm_master`, and `delete_crm_master` APIs with inline row editing, and wired `AD_Universe_Security::get_master_choices()` so form selects across Customers, Appliances, Tickets, Leads, Purchase, Expenses, and Billing pull from saved Masters.

3. **Private Owner Portal Link & Strict Feature Lockout Enforcement (`class-ad-security.php`, `class-ad-erp-api.php`, `class-ad-suite-api.php`, `class-ad-suite-ui.php`, `class-ad-portal-ui.php`):**
   - Removed all `|| 'admin' === $role` and `|| 'billing' === $role` sidebar bypasses in `AD_Universe_Portal_UI::get_grouped_nav()`.
   - Added `AD_Universe_Security::get_op_feature_key()` + `is_op_enabled()` enforcement at the top of `AD_Universe_ERP_API::dispatch()` so Owner-disabled features are both **hidden in UI sidebar/panels** and **rejected with HTTP 403** across tenant API calls.
   - Added `#adOwnPaneFeatures` + `update_company_features` inside Owner Private Console (`/?ad_owner=<secret>`) with 1-click company switcher, `Allow All` / `Clear All`, Direct Private Owner URL copy box, and per-company `Permissions` shortcut.

4. **Customer List, Customer Edit, Portal ID/Password & Appliance Active/Inactive Sorting (`class-ad-erp-api.php`, `class-ad-portal-ui.php`, `ad-redesign.js`, `theme.js`):**
   - Added explicit `Customer List` (`#adCrmPaneDirectory`), `Edit Customer` (`update_customer`, with cascading Location prefill + embedded Appliances manager), and `Customer Portal ID & Password` (`set_customer_credentials`: creates/updates `ad_customer` login via `wp_insert_user` / `wp_set_password`, returns 1-time generated password with `Copy ID & Password` & `Send on WhatsApp` action).
   - Added `update_appliance`, `toggle_appliance_status`, and `toggle_inventory_status` with SQL ordering `ORDER BY is_active DESC, id DESC` and live DOM re-sorting so deactivated appliances and products immediately move below active ones.

5. **Dynamic Ticket Appliance Dropdown, Service/AMC Reminders & Zero-Reload Dispatch (`dispatch.php`, `service-dispatch.js`, `class-ad-activator.php`, `class-ad-suite-api.php`):**
   - Ticket creation (`#adJobsPaneCreate`) auto-populates `<select name="appliance_id" id="adJobApplianceSelect">` with only the chosen Customer's active appliances alongside Master-backed `problem_category`, `source`, and `oem` selects.
   - Added `ad_service_messages` table, `#erpTab_service_messages` (`Service & AMC Reminders`, `SMS / WhatsApp Templates`, `Sent Messages Log`), `send_service_reminder`, and `save_message_templates`.
   - Upgraded Dispatch technician assignment (`submitDispatchAssign` / `assign_dispatch_technician`) and inline complaint updates (`submitComplaintStatus` / `update_complaint`) to update Kanban lanes, counters, queue table, and bottom complaints rows **live in the DOM with zero page reload**.

### Modified Files (`v4.4.0`)
- Core plugin (`v4.4.0`): `ad-universe-core.php`, `includes/class-ad-activator.php`, `includes/class-ad-security.php`, `includes/class-ad-erp-api.php`, `includes/class-ad-suite-api.php`, `includes/class-ad-portal-ui.php`, `includes/class-ad-suite-ui.php`, `includes/views/dispatch.php`.
- Theme (`v4.4.0`): `style.css`, `functions.php`, `assets/css/dashboard-crm.css`, `assets/js/{theme.js,ad-redesign.js,service-dispatch.js}`.
- Tests: `tests/preview_server.php`, `tests/preview_wpdb.php`, `tests/verify_wp_suite.php`.

### Verification (`v4.4.0`)
- **PHP Syntax Lint:** `43` files checked across `wp-content/` and `tests/`, `0` errors.
- **Automated Verification Suite (`tests/verify_wp_suite.php`):** `47 Passed, 0 Failed`.
- **Playwright Chrome E2E (`1440x900`):** Verified `0` page errors (`page_errors: []`), `0` multi-column `.ad-erp-two-col` blocks, HR Payroll single-feature display, Master -> OEM dropdown setup, Customer Edit prefill + Appliances list, Customer Portal ID/Password generator, Appliance Deactivate sinking live to bottom (`appliance_deactivated_moved_bottom: true`), Ticket Customer -> Active Appliances selector, Service/AMC Reminder dispatch log, Dispatch Technician Assign with zero full-page reload (`dispatch_assign_zero_reload: true`), and Owner Console disabling `hr` & `billing` hiding them from Admin UI & blocking API with HTTP `403` (`owner_lockout_ui_and_api: true`).




---
## 2026-12-08 — Admin Bar Decoupling & Hostinger SMTP From Email Auto-Sync
- **Changes:**
  1. Strengthened global `#wpadminbar` removal in `wp-content/plugins/ad-universe-core/ad-universe-core.php` (`ad_universe_disable_admin_bar_globally()`): dequeued/deregistered `admin-bar` styles and scripts on `wp_enqueue_scripts` and `admin_enqueue_scripts`, removed `wp_admin_bar_render` hooks, and stripped `admin-bar` from frontend `body_class`. Confirmed `class-ad-portal-auth.php` already enforces `wp-admin` and `login_redirect` decoupling for non-Super-Admin portal users.
  2. Added Hostinger SMTP (`smtp.hostinger.com`) `From Email` validation and auto-sync in `wp-content/plugins/ad-universe-core/includes/class-ad-comm-gateway.php` (`save_comm_channel`) and live form auto-sync in `wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php` (`#adEmailSmtpForm`) to prevent `553 5.7.1 Sender address rejected` errors.
- **Files Modified:**
  - `wp-content/plugins/ad-universe-core/ad-universe-core.php`
  - `wp-content/plugins/ad-universe-core/includes/class-ad-comm-gateway.php`
  - `wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php`


---
## 2026-12-08 — Royal Maroon Accent Palette Migration
- **Changes:**
  - Replaced primary orange accents (`#f97316`, `#ea580c`, `#ee5700`) with the Royal Maroon palette (`#800020`, `#D94668`) across `ad-universe-core` and `ad-universe-theme` while preserving semantic star-rating/status amber (`#f59e0b`) and Dark/Light mode support.
- **Files Modified:**
  - `wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php`
  - `wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css`
  - `wp-content/themes/ad-universe-theme/assets/css/theme.css`
