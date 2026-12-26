# Independent Peer Review Report — Initial Draft of CampusDrop Paper

**Reviewer Role:** Independent Academic Peer Reviewer (`cs.SE` / `cs.HC`)  
**Manuscript Evaluated:** *CampusDrop: A Web-Based Platform Integrating 2D/3D Garment Customization, AI-Assisted Vector Ideation, and Collective Ordering* (Initial Draft)  
**Recommendation (Initial Draft):** **Major Revision Required** before arXiv submission

---

## 1. Summary Assessment
The manuscript presents **CampusDrop**, an implemented Laravel/WebGL web platform combining a multi-panel 2D garment editor (Fabric.js), a procedural 3D viewer (Three.js), AI-assisted design ideation (Google Gemini with procedural vector fallback), a PDF-compatible `.ai` pre-press export pipeline with algebraic RGB-to-CMYK conversion, rule-based size recommendation, tiered group ordering, and multi-role supply-chain portals.

As a **systems / software engineering paper**, the work is well-motivated and grounded in a substantial, real implementation (47 MySQL tables, 136 routes, 14 controllers, 39 models, 11 services). However, several technical claims in the initial draft exceed the available evidence and must be tightened, corrected, or explicitly disclosed as limitations.

---

## 2. Evaluation Criteria Breakdown

| Criterion | Initial Rating | Assessment |
| :--- | :--- | :--- |
| Originality & Contribution | Moderate | Incremental systems integration rather than a novel algorithm or rendering model. Must frame contribution explicitly as *unified workflow architecture and implementation lessons*. |
| Technical Correctness | Needs Revision | Contains inconsistencies between code components (pricing tiers, sizing "confidence" label, color-management claims). |
| Methodology & Evidence | Weak-to-Moderate | Relies on repository audit and PHPUnit tests rather than user studies, latency benchmarks, or physical print-color fidelity ($\Delta E$) measurements. |
| Clarity & Writing Style | Good | Generally clear; remove promotional phrasing ("seamless", "intelligent") in favor of precise engineering terminology. |
| References & Positioning | Strong | Relevant, verifiable citations across mass customization, generative vector/fashion AI, digital textile color management, group buying, sizing, and MVC engineering. |

---

## 3. Major Issues Identified

- **M1 — Unsupported "94% Confidence" in Size Recommendation (`SizeRecommendationService.php`).**  
  The implemented sizing helper returns a hard-coded string `'confidence' => '94%'` and computes `$bmi` without using it in branching decisions. **Action Required:** Remove any implication of statistically calibrated accuracy; explicitly describe it as a deterministic rule-based lookup heuristic and report the unused BMI calculation as a code-level observation.

- **M2 — Divergent Volume-Discount Schedules Across Modules.**  
  `PricingService::calculateBreakdown()` applies 10% / 18% / 28% discounts on total unit cost (garment + printing + material add-on), whereas `EditorController::calculateCost()` applies 8% / 15% / 22% / 30% discounts only on the base garment price (with fixed DTF fee BDT 130 vs. configurable default BDT 120). **Action Required:** Document this discrepancy transparently, plot both deterministic curves side by side (Figure 3), and note unification as concrete future work.

- **M3 — Failing Automated Regression Tests Must Not Be Omitted.**  
  Executing the full PHPUnit suite (`php artisan test`) yields **45 passed and 4 failed** out of 49 tests (468 assertions, 21.00 s): two failures in `AdminControlCenterTest` (`admin_can_manage_fabrics` unique constraint collision; `admin_layout_renders_sidebar_and_navigation` stale HTML comment assertion) and two in `GroupCampaignWorkflowTest` (`user_can_join_group_campaign` redirect mismatch; `user_can_cast_ranked_votes_on_campaign_designs` missing session flash key). **Action Required:** Report the exact 45/49 result in Section 8 and Figure 4 without hiding or downplaying failures.

- **M4 — Unsubstantiated Claims Regarding Physical Color Fidelity and Usability.**  
  Algebraic device-RGB-to-CMYK conversion ignores ICC profiles, ink limits, dot gain, and fabric-substrate absorption (unlike profile-based workflows described in Javoršek & Javoršek, 2011). Likewise, no user study (e.g., SUS), task-completion timing, or browser frame-rate benchmark has been executed. **Action Required:** Distinguish *algebraic CMYK notation* from *ICC-profiled textile color management*, and explicitly state the absence of human-subjects and physical-print evaluations.

---

## 4. Minor Issues Identified

- **m1 — Documentation Drift (`README.md` vs. Implementation).**  
  The repository README describes OpenAI DALL-E 3 and four 3D garments (T-shirt, hoodie, cap, tote), whereas the actual implementation adds Google Gemini image/SVG endpoints, an esports jersey silhouette (5 garments total), and a Fabric.js 2D editor. **Action Required:** Ensure the paper reports the *audited codebase*, not outdated README statements.

- **m2 — Payment & Courier Integration Status.**  
  Mobile financial gateways (bKash, Nagad, SSLCommerz) and courier tracking are implemented as simulated/sandbox workflows rather than audited production merchant integrations. **Action Required:** Label them clearly as simulated/sandbox flows.

- **m3 — Procedural Fallback vs. Live AI Generation.**  
  `AiDesignService` gracefully degrades from Gemini image generation → Gemini SVG synthesis → local procedural SVG templates when API keys or quotas fail. **Action Required:** Clarify that zero-key outputs are template-driven vector compositions, not neural model outputs.

- **m4 — Missing Real Deployment / Author Verification Metadata.**  
  Author email addresses, ORCIDs, and any IRB/ethics applicability statement (none required since no human subjects were tested) must be finalized manually prior to submission. **Action Required:** Include placeholders or omit unverified emails and place them in the manual verification checklist.

---

## 5. Revision Status (Post-Review Action Summary)

| Issue ID | Resolution in Revised `main.tex` | Status |
| :--- | :--- | :--- |
| M1 | Explicitly framed `SizeRecommendationService` as a rule-based heuristic; flagged hard-coded `'94%'` string & unused `$bmi` variable. | Resolved |
| M2 | Documented both discount formulas mathematically, compared them in Figure 3, and proposed single-source-of-truth unification. | Resolved |
| M3 | Reported exact 45 passed / 4 failed PHPUnit breakdown in Table 3 and Figure 4 with root-cause categorization. | Resolved |
| M4 | Contrasted naive RGB→CMYK math against ICC textile profiling; noted missing SUS/frame-rate/ΔE evaluations in Limitations & Future Work. | Resolved |
| m1 | Audited actual source files (`14` controllers, `39` models, `47` tables, `136` routes, `5` garment types). | Resolved |
| m2 | Explicitly labeled payment and courier workflows as sandbox/simulated integrations. | Resolved |
| m3 | Distinguished live Gemini/OpenAI paths from deterministic procedural vector fallback in `AiDesignService`. | Resolved |
| m4 | Excluded unverified emails/ORCIDs; listed them cleanly in `MANUAL_VERIFICATION.md`. | Resolved |
