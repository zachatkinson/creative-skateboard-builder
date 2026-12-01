# Milestone 15's walkthrough, after the styling hold

The admin's tables after the research's four Must items were fixed (`docs/research/admin-styling-2026.md`; Y1 to Y5 in `docs/reviews/M15.md`), taken on 30 November 2026 for the review. They stand beside the research's own pictures of the same screens before the fixes (`docs/research/admin-styling-2026/desktop-csb-*` and `phone-csb-*`). Each name says the width and the screen: `<desktop|phone>-<screen>.avif`. AVIF at quality 50 (D-088).

## How they were taken

- **The tree:** lane 3 (:8902) at `7a2dd4e4`, the tip of `m15-admin`, built with `npm run build`, by Playwright's Chromium from the research's throwaway script. Desktop is 1440 by 900; phone is 390 by 844. Each picture is the whole page.
- **The Catalogue check** after a run, with one finding made for the picture: the smoke test deck given a chart that is gone, taken off again after.
- **The import's check** with a file of two rows, one that reads and one whose part and width cannot be read, discarded after.
- **A chart's sizes** are the e2e "Independent" chart's.

| Picture | Shows |
| --- | --- |
| [desktop-catalogue-check](desktop-catalogue-check.avif), [phone-catalogue-check](phone-catalogue-check.avif) | The part as the title with its SKU under it, What to fix held between two widths, Fix in every row (Y1) |
| [desktop-spec-tables](desktop-spec-tables.avif), [phone-spec-tables](phone-spec-tables.avif) | The header band and underlined tabs (Y2); the maker as the title, Parts as the heading (Y3) |
| [desktop-chart-sizes](desktop-chart-sizes.avif), [phone-chart-sizes](phone-chart-sizes.avif) | Breadcrumbs; short headings with units, numbers at their end, sources named by their site (Y4) |
| [desktop-import-check](desktop-import-check.avif), [phone-import-check](phone-import-check.avif) | The import's tables with the part as their title (D-1000) |
