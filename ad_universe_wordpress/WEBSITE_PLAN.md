# WEBSITE_PLAN.md — Reference Website Structure Scan

**Reference URL:** `https://shreerakhi.in/`  
**Scan Method:** Global Scraper (`C:\Users\RIPAN\AI_Tools\scrapers\venv\Scripts\python.exe` with `scrapling.fetchers.Fetcher`)  
**Page Title:** *Rakhi Manufacturer & Wholesale Rakhi Supplier In India | Shree Rakhi*  
**Note:** Structure-only scan completed. No full website code has been written yet.

---

## 1. Website Pages (Sitemap & Navigation)

### A. Core Information & Business Pages
- **Home:** `/`
- **Our Story (About Us):** `/about-shree-rakhi/`
- **Wholesale Rakhi (Shop / All Categories):** `/shop/`
- **Export Rakhi / Biggest Rakhi Exporter:** `/biggest-rakhi-exporter/` & `/biggest-rakhis-exporter/`
- **Import Rakhis from India:** `/import-rakhis-from-india/`
- **International Deliveries:** `/wholesale-rakhi-international-delivery/`
- **Blog:** `/blog/`
- **Web Stories:** `/web-stories/`
- **FAQs:** `/faqs/`
- **Contact Us:** `/contact-us/`
- **Privacy Policy:** `/privacy-policy/`

### B. Product Category Pages (`/product-category/...`)
- **Main Rakhi Categories:** AD Rakhi, Dori Rakhi, Loose Dori Rakhi, Evil Eye Rakhi, Bhaiya Bhabhi Rakhi, Kids Rakhi, Official Disney Rakhi, Official Marvel Rakhi, Official Pixar Rakhi, God Rakhi, Handicraft Rakhi, Kundan Rakhi, Lumba Rakhi, Meenakari Rakhi, Pendant Rakhi, Ram Rakhi, Rudraksha Rakhi, Silver Rakhi, Stone Chain Rakhi, Terracotta Rakhi, Mahjong Rakhi, Bracelet Rakhi, 67 Rakhi, Rakhi For Sister's, Diet Coke Rakhi.
- **Avyaan Collection:** `/product-category/avyaan-rakhi/` (with 15 sub-categories: AD, Dori, Loose Dori, Rudraksha, Terracotta, Evil Eye, God, Handicraft, Meenakari, Ram, Silver, Stone Chain, Lumba, Marvel, Pixar, Pendant).

### C. Export Country & City SEO Pages
- **Countries:** USA (`/export-rakhi-to-usa/`), UK (`/export-rakhi-to-uk/`), Canada (`/export-rakhi-to-canada/`), Australia (`/export-rakhi-to-australia/`), Mauritius (`/export-rakhi-to-mauritius/`), UAE (`/export-rakhi-to-uae/`).
- **Indian Cities (Footer Links):** Delhi, Mumbai, Ahmedabad, Chennai, Jaipur, Hyderabad, Bangalore, Kolkata, Pune, Surat.

---

## 2. Home Page Sections (Top-to-Bottom Layout)

1. **Header & Mega Menu** — Top bar, brand logo, and dropdown mega menu (*Our Story*, *Wholesale Rakhi*, *Export Rakhi*, *Blog*, *Contact us*).
2. **Hero Banner Slider** (`section.main-banner`) — Full-width Swiper carousel showcasing festive/wholesale banners.
3. **Purchase Query Strip** (`section.rakhi-content-section`) — *"Connect now for purchase-related queries!"*
4. **Shop by Rakhi Categories** (`section.manufacturer-section`) — 17+ category cards (AD, Pendant, Bhaiya Bhabhi, Dori, Evil Eye, Rudraksha, Handicraft, Kids, Kundan, Loose Dori, Lumba, Meenakari, Ram, Silver, Stone Chain, Terracotta, God Rakhi).
5. **Welcome / Brand Introduction** (`section.welcome-section`) — `<h1>` *"Welcome to Shree Rakhi - India's Trusted Rakhi Manufacturer and Wholesaler"*.
6. **Trusted Platform Logos** (`section.logo-section`) — Retail, E-Commerce & Quick Commerce partner logos.
7. **International Wholesale Export** (`section.international-delivery`) — Country cards (USA, UK, Canada, Australia, Mauritius, UAE, All Countries).
8. **First-Time Business CTA** (`section.rakhi-business`) — *"Trying Out Rakhi Business For The First Time? Shree Rakhi Can Help You Multiply Your Investment"*.
9. **Key Numbers / Scale Stats** (`section.favourite-section`) — *10,000+ Design*, *9,000+ Dealer Parivar*, *600+ Districts Distribution Across India*.
10. **Why Wholesale Buyers Choose Us** (`section.why-choose-shree-rakhi`) — 4 value pillars (65+ Years Expertise, 9,100+ Dealers, 650+ Districts, Official Licensed Collections).
11. **Legacy & ROI Highlights** (`section.welcome-section`) — *60% Profit*, *4X ROI*, *10X ROI*.
12. **Licensed Character Banner** (`section.dishney-banner`) — Disney / Marvel / Pixar promotional banner.
13. **FAQ Accordion & Latest Blog** (`section.blog-section`) — 6 wholesale FAQs + blog article preview.
14. **Web Stories** (`section.webstories-section`) — Visual story cards.
15. **Customer Reviews** (`section.testimonial-section`) — Testimonial slider.
16. **Trust & Shipping Badges** (`section.shipping-section`) — *Shipping*, *Experience*, *E-Commerce Compliant*.
17. **Footer** (`section.footer-section`) — 3 columns (*Associate With Us*, *Collections*, *Store Details*), social icons, city wholesale links, and bottom copyright bar.

---

## 3. Color Theme & Typography

| Role | Hex Code(s) | Usage |
| :--- | :--- | :--- |
| **Warm Cream / Top Bar** | `#fffcef` | Top header strip background |
| **Heritage Brown (Headings)** | `#4e1c08`, `#3d2315` | `h1`–`h4` headings, nav links, section titles |
| **Espresso Brown (Footer Bottom)** | `#341d10` | Footer bottom bar |
| **Festive Red (Primary CTA)** | `#e32d35`, `#e72025`, `#df1919`, `#d21621`, `#ef1b28` | Enquire / Register / Submit / Search buttons |
| **Deep Crimson** | `#95070c` | Secondary section headings & accents |
| **Festive Gold (Accent/Hover)** | `#f6e264` | Button highlights, hover states, active pagination |
| **Clean Neutrals** | `#ffffff`, `#f7f7f7`, `#252525`, `#121212`, `#000000` | Page backgrounds, dark header/footer, body text |

- **Fonts Observed in CSS:** `'branchregular'` (custom display headings), `'Oswald'` (nav/UI), `'Alga'` (landing accents).
