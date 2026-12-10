# AD Universe — WordPress + WooCommerce Local, Staging & Live Guide (v1.1.0)

> **Local & Staging Ready by Default:** Both `ad-universe-theme.zip` and `ad-universe-core.zip` default to **Local WordPress Testing Mode (`wp_local`)**. Every link uses `home_url('/')` and `admin_url('admin-ajax.php')` so it works on LocalWP, XAMPP/Laragon subfolders, and Hostinger temporary staging URLs without editing code.

---

## Upgrading from v1.0.0 on Staging / Live WordPress (Important!)

If you already uploaded v1.0.0 (for example on `*.hostingersite.com` or LocalWP), replace **both** ZIPs cleanly — WordPress preserves your existing pages, bookings, and users:

1. **Upgrade Plugin (`ad-universe-core.zip` v1.1.0):**
   - Go to **Plugins -> Add New Plugin -> Upload Plugin**.
   - Select the new **`ad-universe-core.zip`** -> click **Install Now**.
   - When WordPress asks *"This plugin is already installed"*, click **Replace current with uploaded**.
   - Click **Activate Plugin** (if not active). On the very first load (`plugins_loaded`), v1.1.0 automatically upgrades your database (`16` `ad_*` enterprise tables via `dbDelta`) and registers `ad_crm`, `ad_billing`, `ad_technician`, and `ad_customer` roles.
2. **Upgrade Theme (`ad-universe-theme.zip` v1.1.0):**
   - Go to **Appearance -> Themes -> Add New Theme -> Upload Theme**.
   - Select the new **`ad-universe-theme.zip`** -> click **Install Now**.
   - Click **Replace active with uploaded** (or **Activate**).
3. **Seed Catalog / Inventory (Works Even Without WooCommerce!):**
   - Open **WP Admin -> AD Universe -> Seed / Sync AD Universe Catalog & Pages** (1 click).
   - Even if WooCommerce is **not installed yet**, v1.1.0 seeds internal `ad_inventory` items + WordPress pages cleanly. When you install & activate WooCommerce later, click the same button again to create the WooCommerce categories, `AD-P1`..`AD-P8` products, and 3 AMC plans with Media Library images.
4. **Refresh Permalinks:**
   - Go to **Settings -> Permalinks** -> **Post name** -> **Save Changes**.

---

## Fresh Install Step-by-Step (Local or Staging)

### Step 1: Theme (`ad-universe-theme.zip`)
1. Go to **Appearance -> Themes -> Add New Theme -> Upload Theme**.
2. Upload **`ad-universe-theme.zip`** -> **Install Now** -> **Activate**.

### Step 2: Core Plugin (`ad-universe-core.zip`)
1. Go to **Plugins -> Add New Plugin -> Upload Plugin**.
2. Upload **`ad-universe-core.zip`** -> **Install Now** -> **Activate Plugin**.

### Step 3: Optional WooCommerce Store Engine
- Storefront tabs, product catalog preview, WhatsApp cart checkout, doorstep booking (`/?ad_store=1`), and the full Frontend Enterprise Portal (`/?ad_portal=admin`) all work **immediately without WooCommerce**.
- For full online card/UPI WooCommerce Checkout & Orders, install & activate **WooCommerce** (**Plugins -> Add New Plugin -> Search "WooCommerce"**) and then click **WP Admin -> AD Universe -> Seed / Sync AD Universe Catalog & Pages**.

---

## Frontend Enterprise Portals (No `wp-admin` Dump After Login!)

- **Homepage (`/`):** AD Universe 3D Earth Gateway (`AD Sales and Service`, `Customer App`, `Tech App`, `AD IT Solution`, plus top Store, Service & Login buttons).
- **Storefront (`/shop/` or `/?ad_store=1`):** 4-Tab switcher (`Catalog | Featured | Product View | Doorstep Repair`), Search, Price Sort, Category Filter, 3 Color Variant Dots (`blue`, `red`, `copper`), `360°` Rotate, Shopping Bag Drawer, Order via WhatsApp, WooCommerce Checkout, and 5-Role Multi-Login Modal (`Customer | CRM | ERP | Admin | Tech`).
- **Frontend Portals After Login (`/?ad_portal=<role>`):**
  - Signing in via the 5-Role Modal or `/?ad_portal=login` routes directly to the blue/white **AD Universe Enterprise Portal** (`/?ad_portal=admin`, `/?ad_portal=crm`, `/?ad_portal=technician`, `/?ad_portal=billing`, `/?ad_portal=customer`) — never dumping staff or customers onto a black `wp-admin` WooCommerce notice page.
  - Modules included inside the Frontend Portal:
    - **CRM / Customers / Appliances & Complaints** (`AD-CMP-*` tickets, OTP verification scoped to admin/customer, assignment)
    - **AMC & PM Schedules** (separated AMC tab, PM due queue, WhatsApp reminder message generator)
    - **Technician Ops** (skills, areas, attendance punch, commissions)
    - **Inventory & Approvals** (live stock + part approval queue with wholesale prices stripped for non-admin/non-billing roles)
    - **GST Billing & CSV Export** (server-side paise calculation + CSV formula-injection protection)
    - **HR & Payroll** (strict `0` present days = `₹0.00` base pay enforcement)
    - **Staff Users, Audit Logs & Phase 16 Integrity Snapshot** (`/?ad_portal=admin` -> Admin Tools).

---

## Switching to Your Custom Domain Later

1. Open **WP Admin -> AD Universe -> Settings** (or the **Website / WP Admin** button inside the Admin Portal).
2. Change **Deployment Mode** to **Custom Domain + SaaS Bridge (Connect Phase 7 Portals)** if bridging to external PHP/SaaS endpoints, or keep **Local / WordPress Standalone Mode (`wp_local`)** when moving the WordPress site directly to your live domain.
3. Enter your live domain in **Live Domain / SaaS Base URL** (e.g. `https://your-domain.com`) and save.
