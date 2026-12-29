# CampusDrop Research Paper — Update & Audit Change Report

**Date:** December 29, 2026  
**Audited Commit:** `c24d616df187abd2f27bb0f584c9b3341399ddf9` (`feat: add email settings management and secure password reset via OTP`)  
**Uncommitted Working-Tree Fixes (Phase 1 stabilization, not pushed):**
- `database/seeders/DatabaseSeeder.php` — registered `SettingsAndFabricsSeeder::class` and `EmailSystemSeeder::class` so fresh installs seed all fabrics, settings, email rules, and EN/BN templates.
- `tests/Feature/AdminControlCenterTest.php` — added `email_verified_at => now()` to seeded admin/customer fixtures and replaced stale `'PROFESSIONAL LEFT SIDEBAR'` comment assertion with actual sidebar markup/nav checks.  
*(Note: The idempotent `University::firstOrCreate(['slug' => 'nub'], ...)` and `email_verified_at` updates in `CampusDropSeeder.php` were already present in commit `c24d616`.)*

**Test Environment:** PHP `8.4.27`, Laravel `12.70.2`, isolated disposable SQLite 3 database (`fresh_test.sqlite`). Live MySQL database was **never** touched.

---

## 1. Deliverables Status

| Deliverable | Path | Status | Notes |
|---|---|---|---|
| LaTeX source | `paper/main.tex` | **Updated & checked** | 12/12 citations matched; 0 forbidden headers; all numbers verified by command output. |
| Bibliography | `paper/references.bib` | **Updated & verified** | Corrected `piller2005mass` year (2004 → 2005) and `huynh2022laravel` author order. |
| High-DPI figures | `paper/figures/fig1_architecture.png`, `fig3_pricing_curves.png`, `fig4_test_results.png` | **Regenerated (300 DPI)** | Visually inspected via `read_file`; zero overlaps, legible printed typography. `fig2_editor_studio.png` retained with explicit caption note on pre-unification screenshot pricing. |
| DOCX manuscript | `paper/CampusDrop_arXiv_Paper.docx` | **Generated & verified** | Real Heading 1/2 styles, booktabs-style tables, equation blocks, 4 embedded figures, 12 references, no preprint banner. |
| Native LaTeX PDF | `paper/main.pdf` & `paper/CampusDrop_arXiv_Paper.pdf` | **Compiled & visually inspected (8 pages)** | Compiled natively via **MiKTeX 25.12** (`pdflatex` → `bibtex` → `pdflatex` → `pdflatex`, exit code 0, **0 BibTeX warnings**, **0 LaTeX errors**, **2,132,977 bytes**). Fixed Equation (2) & (5) wrapping, Table 1 & 2 column widths, and `\path{}` breaking on `resources/views/editor/index.blade.php`. All 8 pages visually checked. |

---

## 2. Key Changes Made & Supporting Evidence

| Area | Previous Paper | Updated Paper | Evidence |
|---|---|---|---|
| Repository inventory | 14 controllers, 39 models, 11 services, 17 migrations, 47 tables, 136 routes | **16 controllers, 47 models, 21 services, 24 migrations, 55 tables, 173 routes, 3 mailables, 2 jobs, 3 form requests** | Direct file counts & `php artisan route:list --json` + SQLite table inspection. |
| Line counts | `editor/index.blade.php` 4,784; `editor-2d.js` 1,337; `customizer-3d.js` 1,896; `AiPrintFileGenerator` 1,674 | **4,884 / 1,388 / 1,983 / 2,209** (`AiDesignService` 791, `CustomOrderPricing` 169, `PricingService` 92) | Direct PowerShell line counts. |
| Database row counts | Live/old MySQL counts (`customizations: 137`, `orders: 61`, etc.) | Explicitly labeled **isolated seeded development/test DB** (`universities: 5`, `users: 12`, `products: 7`, `product_materials: 28`, `orders: 5`, `settings: 23`, `email_event_rules: 15`, `email_templates: 30`, `activity_logs: 19`) | Direct PDO query on `fresh_test.sqlite`. |
| Pricing model & equations | `PricingService` vs `EditorController::calculateCost()` | **`CustomOrderPricing` unified engine** (plain direct vs. custom MOQ=20: Jersey `289.80`, Tote `234.94`, Tee `409.50`, Hoodie `609.00`, Cap `409.50`) + **residual legacy `PricingService`** comparison (max gap **BDT 110.10/unit** at Q=50 vs. excl. fee, using seeded `discount_tier_10_29=12%`) | Direct PHP execution of `CustomOrderPricing::calculate()` and `PricingService::calculateBreakdown()`. |
| Automated tests | 45 passed, 4 failed (468 assertions, 21.00 s) | **77 passed, 0 failed across 18 suites (875 assertions, 9.82 s)** | Fresh `php artisan test --no-ansi` against isolated `fresh_test.sqlite`. |
| New verified features added | Not described in earlier draft | 3D→2D state transfer & cap silhouette parity, MOQ admin control, custom checkout & `/track/{token}`, admin print-pack export, email verification OTP, GD image CAPTCHA, Google OAuth + role selection, password reset OTP (`ShouldBeEncrypted` job), account suspension middleware, activity logs, EN/BN email notification system + pure-PHP white PDF invoice, supplier assignment/reassignment/cancellation alerts | Audited source files & Feature tests. |
| References corrected | `piller2004mass` (year 2004); `nguyen2022laravel` wrong author order | **`piller2005mass`** (year **2005**, DOI `10.1007/s10696-005-5170-x`); **`huynh2022laravel`** (`Huynh, Thanh Son and Tran, Duc Tung and Vu, Quoc Hung and Nguyen, Luong Anh Tuan`, DOI `10.24018/ejece.2022.6.4.448`) | Verified against publisher pages/DOIs via web search. |
| Header cleanup | Earlier HTML/PDF draft had preview banner | Removed any `"ARXIV PREPRINT PREVIEW | TARGET CATEGORY"` wording from DOCX & LaTeX. | Automated text check on `main.tex` and `CampusDrop_arXiv_Paper.docx`. |

---

## 3. Exact Compile Commands for Native LaTeX PDF

To produce the final PDF from the updated LaTeX source (locally after installing MiKTeX/TeX Live, or by uploading `paper/main.tex`, `paper/references.bib`, and `paper/figures/*.png` to Overleaf):

```bash
cd paper
pdflatex main.tex
bibtex main
pdflatex main.tex
pdflatex main.tex
```

---

## 4. Items Still Unverified / Requiring Manual Check

1. **Physical print-color / `.ai` compatibility** — Adobe Illustrator, CorelDRAW, and Inkscape import tests and CIE ΔE measurements on real fabric have not been performed.
2. **Live external integrations** — automated tests use `Mail::fake()`, `Queue::fake()`, and mocked Socialite; live SMTP deliverability (SPF/DKIM/DMARC), production Google OAuth callback URIs, and live Gemini API quota behavior should be verified in the target deployment environment.
3. **Physical book metadata** — `pine1993mass` ISBN `978-0875843728` should be double-checked against the publisher record before final arXiv submission.
4. **Pre-unification screenshot (`fig2_editor_studio.png`)** — displays the older pre-unification price label (`৳523.11 / unit`); this is explicitly disclosed in the Figure 2 caption. Optionally recapture a live Light Mode screenshot after running `CustomOrderPricing` if desired.
5. **DOCX visual layout check in Microsoft Word / LibreOffice** — structure, headings, tables, embedded media, and text were verified programmatically via `python-docx` and `zipfile`, but LibreOffice/Word page-rendering tools were unavailable to visually inspect page breaks.
6. **Minor LaTeX log notice** — one tiny `Overfull \hbox (6.25pt)` remains in the bullet list paragraph on page 3 (long monospace service class name), with zero visible clipping on page 3.
