# CampusDrop Paper Change Report (Final Revision — Commit `2dba565`)

**Audited Commit:** `2dba565` (clean working tree)  
**Environment:** PHP `8.4.27`, Laravel `12.70.2`, SQLite `3` (isolated disposable DB), MiKTeX `pdflatex` + `bibtex`

## What Changed vs. Previous Revision (`c24d616`)
1. **Added Embedded Bulk Name & Number Roster Section (Section 4.3):**
   - Embedded inside 2D Studio Pro (`/editor?bulk=1`, `/bulk-customize` redirects there), restricted to **jersey**, **hoodie**, and **T-shirt** (UI hiding + server-side HTTP 422 rejection of caps and tote bags).
   - Dynamic draggable `{NAME}` / `{00}` Fabric.js `IText` placeholders (backward compatible with `{NUMBER}`), automatic live preview overlay controls, exact `getGarmentSvgString()` silhouettes, Bangla (`Noto Sans Bengali`, `Hind Siliguri`) conjunct rendering, long-name auto-shrink, SheetJS `.xlsx`/`.csv` import & text-formatted template export, leading-zero preservation (`"07"`), non-blocking duplicate-number warnings, and checkout-parity Tab 3 with live BD phone verification and coupon validation.
   - Export pipeline via `JSZip` + `jsPDF`: **PDF-backed `.ai` sheets** (opening natively in Adobe Illustrator), **300 DPI full-garment PNGs** (`1860 × 2040 px`, injected `pHYs` chunk), and `Summary_Roster.xlsx`.
   - Documented fix for Fabric.js `objectCaching` / `< 1×` zoom SVG slicing bug (`objectCaching = false`, `noScaleCache = true`, `renderScale >= 2`, HiDPI `520×650` admin grid canvases).
2. **Added AI Credit Cap, Pricing Policy & `BangladeshPhone` Rule:**
   - `AiCredit::DEFAULT_CREDITS = 2` (`2026_12_30_000001_update_ai_credits_default_to_two.php`), disabled `/pricing` self-checkout with admin contact modal, cleaned AI Studio provenance tags (`AiDesignService.php`: `861 LOC`).
   - Added `app/Rules/BangladeshPhone.php` (`01[3-9]\d{8}` 11 digits or `\+8801[3-9]\d{8}` 14 chars).
   - Added admin-only `.json` export gating, light-theme exports, QR fallback, `specFromOrderItem()` isolation for `bulk_name_number` items, `AuthController::redirectForRole()` OAuth guard, `DynamicMailConfigurator` personal-SMTP fallback, and idempotent MySQL 8+/MariaDB 10.3+ SQL patches (`database/campusdrop_all_updates_2026_12_31.sql`, updated `database/campusdrop_full_idempotent.sql`).
3. **Updated Exact Codebase Counts (Table 2 & Figure 1):**
   - Controllers: `16 -> 17` (`BulkPersonalizationController`)
   - Models: `47 -> 48` (`BulkPersonalizationRoster`)
   - Services: `21` (unchanged)
   - Migrations: `24 -> 26`
   - Tables: `55 -> 56` (`bulk_personalization_rosters`)
   - Routes: `173 -> 176`
   - Validation Rules: `0 -> 1` (`BangladeshPhone`)
   - LOC updates: `editor/index.blade.php` (`5,960`), `editor-2d.js` (`1,396`), `bulk-personalization.js` (`1,501`), `customizer-3d.js` (`1,983`), `AiDesignService.php` (`861`), `AiPrintFileGenerator.php` (`2,524`).
   - Workspace dev `.ai` files: `319`.
4. **Updated Exact Fresh-Install PHPUnit Results (Section 5.3 & Figure 4):**
   - Ran `php artisan migrate --seed --force && php artisan test` on a fresh disposable SQLite database.
   - All **26 migrations** and **3 seeders** ran cleanly.
   - **20 suites (17 Feature, 3 Unit): 85 tests total — 85 passed, 0 failed (`969 assertions`, `10.50 s`).**
   - Aligned stale export-menu UI string assertion in `tests/Feature/EditorWorkflowTest.php:253` (`'Adobe Illustrator Print'` -> `'Illustrator Print Pack'`).
5. **Rebuilt All Deliverables:**
   - `paper/main.tex` + `paper/references.bib` + `paper/main.bbl` (compiled cleanly with **0 errors, 0 warnings**).
   - `paper/CampusDrop_arXiv_Paper.pdf` (`paper/main.pdf` copy, **9 pages, 2,169,144 bytes**).
   - `paper/CampusDrop_arXiv_Paper.docx` (matching content, tables, equations, and figures).
   - `paper/CampusDrop_arXiv_submission.zip` (clean arXiv source archive containing only `main.tex`, `references.bib`, `main.bbl`, and `figures/*.png`).

## Still Unverified Manually
- Empirical usability (SUS) study, mobile WebGL FPS benchmarks, and HTTP concurrency testing.
- Real ICC-profiled textile color calibration / CIE $\Delta E_{2000}$ measurements.
- Physical print-shop test print of exported `.ai` and 300 DPI PNG files across Illustrator/CorelDRAW/Inkscape.
- Live production payment gateways (bKash, Nagad, SSLCommerz), courier webhooks, and DNS email authentication (SPF/DKIM/DMARC).
