# AD Universe Workspace Rules (TITAN V1 + User Preferences)

These workspace rules apply to `C:\Users\RIPAN\.gemini\antigravity\scratch\ad_universe_wordpress` and operate alongside the global **TITAN V1** rules (`~/.gemini/config/plugins/titan-v1/rules/AGENTS.md`).

## Permanent Workflow Rules
1. **Local-First Storage:** GitHub is not connected yet; save all website work inside `C:\Users\RIPAN\.gemini\antigravity\scratch\ad_universe_wordpress`.
2. **Automatic `PROJECT_BACKUP.md` Update:** Whenever any website task is completed, automatically update `PROJECT_BACKUP.md` in this folder with the summary of changes, modified files, and actual verification results—without waiting for the user to ask.
3. **Continuous Rule Capture:** Whenever the user introduces a new working method, design rule, preference, or mistake correction, immediately append it to this `AGENTS.md` file (and global TITAN V1 rules if applicable) so it persists across sessions.
4. **TITAN V1 Standard:** Follow `my_new_agent` (TITAN V1) operating rules, approval gates, security baseline, and specialist delegation on every task.

## Recorded User Design & Product Preferences
- **Theme & Colors:** Use AD Universe's own design and `#20374e` color palette (never copy third-party branding/colors).
- **Navigation Layout:** Left-side sidebar menu ONLY across portals and site navigation (no top horizontal menu bar).
- **Home Page Style (Updated 2026-12-04 Wireframe):** Use the user's 7-section wireframe Home Page ONLY (1. Hero with AD Universe image + 4 stacked buttons on right where 1st & 4th are Active and middle 2 are Coming Soon; 2. Space; 3. All Details / Zig-Zag alternating Image+Text rows; 4. FAQ / Why Choose Us; 5. Centered circular Founder Image + Quote; 6. 3-card Google Reviews + dots; 7. 3-column Footer with Transparent Logo | 2-col Links | Map + Address). **Permanently remove/exclude** the old product-grid storefront home view (`storefront-app.php` / `storefront-page.php`).
- **Private Owner Access:** Keep the Owner login link completely hidden from all public/company pages; only the owner holds it.
- **Core Preserved Flows:** Preserve Customer 360, Customer Appliances Registration, 6-digit OTP complaint completion, and Technician material approval -> stock deduction -> bill generation flow.
- **Portal Card, KPI & Form Box Design (User Correction 2026-12-04):**
  - Keep generous **20px–22px spacing (`gap` / `margin-bottom`)** between KPI boxes, cards, and sections so no boxes touch each other.
  - KPI / Metric boxes must follow AD Universe Phase 7 (`phase7-suite.css`) white card styling (`#ffffff`, `#dce4ec` border, `#1e3a8a` bold numbers, `#526478` caption) with **centered text and centered numbers** (`text-align: center`).
  - Form inputs and dropdowns inside portals must use clean **rectangular rounded boxes (`border-radius: 10px`, `min-height: 44px`, structured grid)** — NEVER `999px` pill inputs that wrap text awkwardly.
  - **Mandatory Field Labels:** Every single form input/select (especially in Multi-Company Creation: `Company ID`, `Company Name`, `Max Team Members (Users)`, `Max Branches`, `Package Tier`, `Valid From`, `Valid Until`, etc.) MUST have a visible `<label>` caption — never show unlabeled numbers or bare placeholders.
  - Primary portal action buttons must use AD Universe blue (`#2563eb` / `#1d4ed8` hover) matching `phase7-suite.css`.
- **Full Website & Mobile UI/UX Standards (User Directive 2026-12-04):**
  - **Trilingual UI (`EN` / `हिंदी` / `ગુજરાતી`):** Provide a top language switcher that translates labels, navigation, KPIs, buttons, forms, and mobile views seamlessly across English, Hindi, and Gujarati.
  - **Dark & Light Mode Switcher:** Provide a synchronized Dark / Light theme toggle across the entire public website, all portals, modals, and mobile app/PWA views.
  - **Searchable Dropdowns Everywhere (Zero Plain Selects for Entities):** Customer selection MUST use a live search picker (name/mobile/code), and every dropdown (`<select>`) across all forms/builders/portals must support instant live search/filtering.
  - **Rich Customer 360 Dossier UI:** Customer 360 modal must display rich structured tabs & visual cards (Overview & Credit, Appliances, Service History, Invoices & AMC, Ledger & Loyalty) rather than plain bullet points.




## Reference update (2026-12-05)

- Use the user's orange and white Service Operations and Customer 360 references for the AD Universe office workspace. Keep the left rail and offer the existing language and theme controls. Open Jobs & Tickets for Admin and CRM by default while keeping Dashboard in the rail.
- Clicking a customer in the directory, global search or a service ticket opens a full Customer 360 workspace page. Use actual company records for dashboard metrics, customer finances and technician activity.
- Follow the supplied animated homepage reference for the landing hero and feature columns. Use the supplied appliance animation with a pause control and reduced-motion poster.


## Staff workspace compatibility update (2026-12-05)

- Dashboard opens Service Operations & Live Dispatch for Admin and CRM. Keep the original Executive Overview reachable under Dashboard Overview. Keep all original role and plan scoped menu entries visible by default in the expanded sidebar groups.
- Preserve visible Add Customer access in an empty workspace and avoid cosmetic ad-blocker class names on all forms. Test the authenticated staff route and first-customer flow on WordPress.
