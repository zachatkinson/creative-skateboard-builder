### Changed

- /verify runs every quick check (lint, analysis, architecture, the gates, the API check, the types and each part of `npm run check`) side by side before any long step, lets each run when another fails, and prints every failure before it stops, so one run shows every quick fault (D-3870).
