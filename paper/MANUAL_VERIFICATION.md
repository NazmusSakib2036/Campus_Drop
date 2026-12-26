# Remaining Limitations & Manual Verification Checklist

Before uploading the `paper/` package to **arXiv** (or Overleaf), please review and complete every item below. **Do not submit without completing these manual checks.**

---

## 1. Author & Submission Metadata
- [x] **Confirm Author Emails:** Added `nazmuss024@gmail.com` (Md. Nazmus Sakib) and `jannatripto29@gmail.com` (Fatema Jannat) inside `\author{...}`. *(ORCIDs remain optional—add them if you have them.)*
- [x] **Supervisor / Acknowledgments:** Not needed (confirmed by authors).
- [ ] **Confirm Institution Name:** Verify exact official wording: *Department of Computer Science and Engineering, Northern University Bangladesh, Dhaka, Bangladesh*.
- [x] **Repository & Live Demo Links Updated:** Updated to `https://github.com/NazmusSakib2036/Campus_Drop` (public) and `https://campusdrop.fabcodelabs.com/`. Consider tagging a release commit matching the paper's audited snapshot. **Never commit `.env`, API keys, or test passwords.**
- [ ] **arXiv Endorsement:** First-time submitters to `cs.SE` / `cs.HC` / `cs.GR` may require endorsement from an existing arXiv author. Check your arXiv account status before attempting upload.
- [ ] **Choose License:** Decide on arXiv's non-exclusive license vs. CC BY 4.0.

---

## 2. LaTeX Compilation Check
- [ ] **No local `pdflatex`/`tectonic` compiler was installed on this Windows PC**, so `CampusDrop_arXiv_Paper.pdf` was rendered via headless Chrome using a two-column academic HTML/CSS print stylesheet matching `main.tex` closely.
- [ ] **Compile `main.tex` + `references.bib` + `figures/` on Overleaf** (or install MiKTeX / TeX Live locally) using `pdflatex → bibtex → pdflatex → pdflatex` to verify exact LaTeX pagination, bibliography rendering, and zero warnings/errors.
- [ ] Remember arXiv requires **source upload** (`.tex`, `.bib`/`.bbl`, and `figures/*.png`) — arXiv compiles PDFs directly and generally rejects pre-compiled PDFs generated outside TeX. Include the generated `.bbl` file if arXiv requests it.

---

## 3. Code & Engineering Checks Recommended Before Submission
- [ ] **4 Failing PHPUnit Tests:** Currently honestly reported in Table 2 & Figure 4 (`AdminControlCenterTest`: 2 failures; `GroupCampaignWorkflowTest`: 2 failures). If you fix them before submission, re-run `php artisan test`, update Table 2 & Figure 4, and update the abstract/text counts accordingly!
- [ ] **Remove Hard-Coded `'94%'` Confidence Label:** `SizeRecommendationService.php` line 69 returns `'confidence' => '94%'` and computes an unused `$bmi`. Consider cleaning that up in code and removing the warning note only once actually fixed.
- [ ] **Unify Pricing Formulas:** `PricingService.php` and `EditorController::calculateCost()` apply different discount tiers and bases (Figure 3).
- [ ] **Verify `.ai` Output Compatibility:** Test exported files from `public/uploads/ai_files/` inside Adobe Illustrator and Inkscape and record any rendering differences.
- [ ] **Update `README.md`:** Sync outdated OpenAI-only / 4-garment descriptions with the current Gemini-capable / 5-garment codebase.

---

## 4. Reference Spot-Check
All 12 BibTeX entries in `references.bib` were verified via web search against arXiv / publisher metadata. Please open the key links once on your side prior to submission:
- `evdushenko2026digital`: Verify volume/issue/DOI (`10.26907/1562-5419-2026-29-1-207-239`) resolves as expected (note: 2026 publication year).
- `wu2025chat2svg`: `arXiv:2411.16602` (CVPR 2025).
- `cao2023difffashion`: `arXiv:2302.06826` (IEEE TMM).
- `jain2023vectorfusion`: `arXiv:2211.11319` (CVPR 2023).
- `nestler2021sizeflags`: `arXiv:2106.03532` (KDD '21, `10.1145/3447548.3467160`).
- `sheikh2019deep`: `arXiv:1907.09844` (RecSys '19, `10.1145/3298689.3347006`).
- `nguyen2022laravel`: `10.24018/ejece.2022.6.4.448`.
- `javorsek2011colour`: `10.1111/j.1478-4408.2011.00304.x`.
- `piller2004mass`: `10.1007/s10696-005-5170-x`.
- `anand2003group`: `10.1287/mnsc.49.11.1546.20582`.
- `vonhippel2001user`: `10.1111/1540-5885.1840247`.
- `pine1993mass`: ISBN `978-0875843728`.

---

## 5. Additional Experiments Needed for a Stronger Peer-Reviewed Venue
If you later target a peer-reviewed conference/journal beyond an arXiv systems preprint, consider adding:
1. A small **user study** (e.g., $n \ge 20$ students/club organizers) with SUS scores and task-completion times.
2. **Client-side WebGL performance** measurements (FPS, initial load time, memory footprint) on desktop and mid-range mobile devices.
3. **Physical print color error ($\Delta E_{2000}$)** comparing screen swatches against printed samples using a spectrophotometer.
