# Benchmarks

The spec's budgets are tests: a build fails when one is missed. The numbers from each tag are added below.

## Contents

- [Budgets (spec: Quality bar, Performance)](#budgets-spec-quality-bar-performance)
- [v0.1.0](#v010)
- [v0.2.0](#v020)
- [v0.3.0](#v030)
- [v0.4.0](#v040)
- [v0.5.0](#v050)
- [v0.6.0](#v060)
- [v0.7.0](#v070)
- [v0.8.0](#v080)
- [v0.9.0](#v090)
- [v1.0.0](#v100)
- [v1.1.0](#v110)
- [v1.2.0](#v120)
  - [A press with its answer held back (#118, #121)](#a-press-with-its-answer-held-back-118-121)
- [v1.3.0](#v130)
  - [Smart swaps on the state route (#135, D-434)](#smart-swaps-on-the-state-route-135-d-434)
- [v1.4.0](#v140)
  - [The state route with the 3D view on (#139, F12)](#the-state-route-with-the-3d-view-on-139-f12)
  - [The 3D view's script (D-490)](#the-3d-views-script-d-490)
- [v1.5.0](#v150)
  - [The admin screens' scripts (D-553, D-681)](#the-admin-screens-scripts-d-553-d-681)
  - [Lighthouse on the builder page](#lighthouse-on-the-builder-page)
- [v1.6.0](#v160)
  - [The builder's files](#the-builders-files)
  - [The server's budgets](#the-servers-budgets)
  - [Lighthouse on the builder page](#lighthouse-on-the-builder-page-1)
- [v1.7.0](#v170)
  - [The builder's files](#the-builders-files-1)
  - [The server's budgets](#the-servers-budgets-1)
  - [With Redis](#with-redis)
  - [Lighthouse on the builder page](#lighthouse-on-the-builder-page-2)
- [v1.8.0](#v180)
  - [The server's budgets](#the-servers-budgets-2)
- [v1.9.0](#v190)
  - [The builder's files](#the-builders-files-2)
  - [The server's budgets](#the-servers-budgets-3)
  - [Lighthouse on the builder page](#lighthouse-on-the-builder-page-3)
- [v1.10.0](#v1100)
  - [Module A's budgets](#module-as-budgets)
  - [What the measures changed](#what-the-measures-changed)
- [v1.11.0](#v1110)

## Budgets (spec: Quality bar, Performance)

| What | Budget | Measured by | From |
| --- | --- | --- | --- |
| The state route's server time, p95, 500 candidate parts in a slot | Under 80 ms | `composer test:benchmark:integration` (`StateRouteBenchmarkTest`) | Milestone 4 |
| Adding a 7-part build to the cart, p95, by the Store API | Under 300 ms, and 58 queries from 0.7.0, 54 before (D-202) | `composer test:benchmark:integration` (`CartBenchmarkTest`) | Milestone 5 |
| Adding the same build with the shopper's own graphic placed on its deck, confirmed, p95 of 40, the parts' rows kept as the builder's page keeps them (PERF-5, D-3054) | Under 300 ms and 42 queries, each add after the process's first (D-3059) | `composer test:benchmark:integration` (`CartBenchmarkTest`) | 1.10.0 release audit, PERF-5. Lane 1, 12 Dec: 42 queries, where it was 56; a process's first add 57, where it was 71; median 35 to 43 ms, where it was 58 |
| A Store API cart read with a 7-part build in it | Recorded; 30 queries, and the add's 300 ms | `composer test:benchmark:integration` (`CartBenchmarkTest`) | Milestone 5 |
| The fit engine with 500 candidates | The slowest slot under 40 ms, half the state route's budget, scaled by the machine's measured speed (D-2610); four times the candidates in under six times the CPU time, and in exactly four times the rules' reads | `composer test:benchmark` (`FitEngineBenchmarkTest`); the reads in the unit suite (`FitEngineOperationsTest`) | Milestone 2 |
| A build's three composed pictures, with GD, layers shot at 6.5 pixels to the millimetre | Under 4 s and 64 MB above the job's start; the files measured against the 200 MB cap | `composer test:benchmark:integration` (`ComposerBenchmarkTest`) | Milestone 7 |
| Rebuilding the specs index for 2,000 parts | Recorded; in jobs of 100, each under 10 s and 400 queries | `composer test:benchmark:integration` (`SpecsBenchmarkTest`) | Milestone 3 |
| The specs export, the Catalogue check, a 5,000-row import read and shown, and each job of 100 import writes, at 2,000 parts | Each under 10 s, a third of PHP's usual limit for a request. The export, the check and the import's read at one query a product, asserted; each job of 100 writes' queries recorded, since each product is saved through WooCommerce's CRUD (8,222 at the most at v1.8.0 and v1.9.0, below) | `composer test:benchmark:integration` | Milestone 3 |
| My builds with a customer's 100 saved builds, p95 of 10 views with the caches emptied | Under 600 ms and 130 queries, the same queries as for one build (D-222) | `composer test:benchmark:integration` (`MyBuildsBenchmarkTest`) | Milestone 8 |
| A shopper's graphic uploaded at the pixel cap, decoded and saved again in the request, median of three: under Imagick alone at the setting's default, 50 megapixels from 1.10.0 (6,250 by 8,000; 30, 5,000 by 6,000, before, D-3080); under GD alone, in a shop's 256 MB, just under the cap that memory leaves room for, read again before each upload as its own check reads it, its image made by ImageMagick outside PHP's memory (D-2305), after the setting's 30 megapixels and an image just past the room are refused `cbuild_graphic_memory` (D-2238) | Under 10 s at 1.9.0. From 1.10.0 each is held near its measure: 1,200 ms under GD, 6,000 ms under Imagick, and 10 s for a rotated Display P3 JPEG at 30 megapixels (D-2681; v1.10.0, below). GD's PHP peak inside `WP_MAX_MEMORY_LIMIT`'s 256 MB (D-2236). Lane 2, 8 Dec, PHP's peaks as the memory it took from the system (D-2305): Imagick 30.0 MP median 2,968 ms, peak 119 MB; GD held to 11.6 MP, median 595 ms, peak 215 MB. Lane 2, 7 Dec: Imagick 30.0 MP median 1,465 ms, PHP peak 117 MB; GD held to 11.9 MP from a request that had taken 128 MB, median 410 ms, peak 210 MB. At 30 MP GD took 1,035 ms and peaked at 347 MB, 8.2 bytes a pixel above the request's own memory, which is why the cap is held | `composer test:benchmark:integration` (`GraphicUploadBenchmarkTest`) | Milestone 19 |
| A JPEG at the pixel cap (50 megapixels from 1.10.0, 30 before) held sideways (EXIF orientation 6) in Display P3, under Imagick: turned upright, converted to sRGB through its profile, saved and its display copy made, median of three (D-2303) | Under 15 s from 1.10.0, the owner's (D-3082); 10 s before | `composer test:benchmark:integration` (`GraphicUploadBenchmarkTest`) | 1.9.0 release audit, PERF-8. Lane 2, 8 Dec: median 6,298 ms, slowest 6,781 ms, PHP peak 127 MB |
| The graphics' daily purge with 2,000 graphics due, each with its print file and display copy, one run (D-2304) | Under 15 s and 34,030 queries (17 a graphic and 30) with orders in WooCommerce's own tables, as the benchmarks run from 1.10.0 (Zach, 12 Dec, D-3056); 26,030 with orders as posts (13 a graphic; 24,030 until 1.10.0's stem row, D-2728); all deleted with their files, nothing queued after | `composer test:benchmark:integration` (`GraphicPurgeBenchmarkTest`) | 1.9.0 release audit, PERF-10. Lane 2, 8 Dec, under load: 4,798 ms and 4,935 ms, 24,028 and 24,029 queries, PHP peak 105 to 193 MB. Lane 2, 9 Dec, 1.10.0 with the stem row: 28,016 queries, then 26,018 once the purge deletes through the post it read (D-2727); 55,986 ms, where the wave base took 31,682 ms beside it, then 4,672 ms once a page lists the folder once (D-2729). Lane 1, 12 Dec, HPOS on: 34,017 to 34,023 queries, 5.8 to 7.0 s beside other lanes' suites |
| A placement of the shopper's graphic on a kit of 2,000 parts, by `ArtPlacing::place()`: the first with nothing in the object cache, and the 30 after it in a drag (PERF-4, D-3055) | 25 queries for the first and 1 for each after; the times recorded | `composer test:benchmark:integration` (`StateRouteBenchmarkTest::test_a_placement_on_a_kit_of_2000_parts_reads_the_one_deck`) | 1.10.0 release audit, PERF-4. Lane 1, 12 Dec: the first 15 to 44 ms, the rest 2.2 to 6.1 ms at the median; before, 70 to 127 ms and 35 queries, then 53 to 81 ms and 8 |
| A print file from a 30-megapixel photo, at 300 and 600 DPI, under ImageMagick and under GD given the memory it asks for (D-2683, D-3050) | ImageMagick: 8 s and 30 s, and PHP's memory up 4 MB at most while it is made. GD: 4 s and 12 s, and PHP's memory up by no more than `PrintMemory` asks. 17 queries each | `composer test:benchmark:integration`, the group `own-process` (`GraphicPrintBenchmarkTest`) | Milestone 20; the photo and the memory from the 1.10.0 release audit, PERF-1 and PERF-2. The numbers are in v1.10.0, below |
| The state route with a shopper's graphic placed: the deck step, where the editor shows it, and the trucks step after it, where the picture's layer does, p95 of 40, cold and warm (D-2302) | Under 80 ms; 46 and 15 queries on the deck step, 47 and 20 on the trucks step | `composer test:benchmark:integration` (`StateRouteBenchmarkTest`) | 1.9.0 release audit, PERF-4 |
| The builder's script, compressed (Brotli, quality 11) | Under 15 kB | `npm run budget` | Milestone 6 |
| The builder's styles, compressed (Brotli, quality 11) | Under 10 kB | `npm run budget` | Milestone 6 |
| The 3D view's script, `build/builder/three.js`, three.js with it, compressed with gzip | Under 200 kB (D-490); loaded on the press of View in 3D, or with the page where a kit opens in 3D (D-1951) | `npm run budget` | Milestone 14 |
| The editor of the shopper's own graphic, `build/builder/graphic.js`, compressed (Brotli, quality 11) | Under 5 kB (D-2157); loaded only at the editor's first use | `npm run budget` | Milestone 19 |
| Each admin screen's page as it loads, the screen's own script with the admin kit they share, compressed (Brotli, quality 11) | Under 170 kB (174,080 B), each script and later-loaded part under the same line; the admin kit's stylesheet and its RTL twin under 10 kB (D-553, D-681) | `npm run budget` | Milestone 15 |
| LCP on the builder page, mobile profile, median of five (three before 1.2.0) | 2.5 s or less | `npm run lhci` | Milestone 1 (the front page until milestone 6) |
| CLS, the same run | Under 0.1; 0 is the target | `npm run lhci` | Milestone 1 |
| TBT, the same run | Under 200 ms | `npm run lhci` | Milestone 1 |
| LCP, CLS and TBT on a build link's review, its deck, trucks and wheels drawn as layers, on Kadence | The same limits; its SEO score is not asserted, as the page says noindex (D-147) | `npm run lhci` | Milestone 7 |
| LCP, CLS and TBT on a kit that opens in 3D, its 3D script loaded with the page, on Kadence | The same limits (PERF-2, D-2038) | `npm run lhci` | Milestone 18 |
| A pick's own selected state painted, on a 4× slowed CPU | Within 100 ms on this Mac; in CI, 100 ms scaled by how much slower than this Mac the runner's browser does a fixed piece of work of the pick's kind (14.9 ms here), between 1 and 1.5 times, so at most 150 ms (D-2489) | Playwright (`builder-store-quality.spec.ts`, `tests/e2e/support/runner-speed.ts`) | Milestone 6 |
| Queries the plugin adds to a request with the schema current | 0 | The integration suite (`InstallHooksTest`) | Milestone 1 |
| Requests for a file of the plugin's on a page without a builder | 0 | Playwright (`smoke.spec.ts`) | Milestone 1 |

`composer test:benchmark` runs with Xdebug off, as a shop's PHP does. Until the builder's assets exist, `npm run budget` measures an empty `build/`. Each was broken on purpose to see it fail (`docs/reviews/M1.md`, Deliberate breaks).

## v0.1.0

**Machine:** Apple M1 Max, PHP 8.5.12, Node 24.22.2, wp-env on OrbStack with WordPress 7.1.4 and WooCommerce 11.2.2. 9 November 2026. CI runs the same gates on `ubuntu-26.04`.

The plugin draws nothing yet, so these are the site's own numbers with the plugin active: the floor the builder starts from.

| What | Result | Budget |
| --- | --- | --- |
| LCP, front page (Twenty Twenty-Five), minified assets (D-032) | 2,362 ms median (2,349, 2,362, 2,647) | 2,500 ms |
| The same page with the plugin deactivated, `SCRIPT_DEBUG` on | 2,723 ms median | For comparison |
| The same page with the plugin active, `SCRIPT_DEBUG` on | 2,728 ms median | For comparison |
| CLS | 0.012 | Under 0.1 |
| TBT | 0 ms | Under 200 ms |
| Lighthouse SEO | 0.91 | 0.9 or more |
| Queries added to a request with the schema current | 0 | 0 |
| Plugin files requested on a shop page | 0 | 0 |

The plugin's presence costs nothing measurable: 5 ms between the two debug-mode medians is inside the run-to-run spread. The site alone leaves about 140 ms under the LCP budget on this machine and theme, and one run of the three was over it (2,647 ms, the first after the assets changed). That is what the builder page has to fit in from milestone 6.

## v0.2.0

**Machine:** Apple M1 Max, PHP 8.5.12, Xdebug off. 9 November 2026.

The fit engine alone, with no WordPress: every slot of a generated catalogue judged against a complete build, the quickest of five runs. The catalogue has a shop's faults in it (parts that warn, are blocked, lack a spec or a set size, or are sold out), so the hidden groups are counted too.

| Candidates a slot | The slowest slot (grip) | All seven slots |
| --- | --- | --- |
| 500 | 9.3 ms | 55.5 ms |
| 1,000 | 17.8 ms | 109.3 ms |
| 2,000 | 36.3 ms | 224.9 ms |

Four times the candidates took 4.05 times as long, so the time grows in step with them. The state route judges one slot a request, so at 500 candidates the engine takes about 9 ms of the route's 80 ms here. With Xdebug loaded the same run takes 23 ms for that slot, which is why the benchmark turns it off. Since 1.10.0 (#272, D-2610) the 40 ms is held against the machine's speed, timed on a fixed piece of PHP work before and after the series (5.2 ms on this Mac), so three lanes' load no longer fails it, and the growth is read from the process's CPU time, which another process's load does not stretch.

The test's two limits were each broken on purpose and seen to fail: the growth limit set to 3.5 ("4.04 is less than 3.5"), and the slot's budget set to 4 ms.

## v0.3.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.2.2, wp-env's own database server, Xdebug off, no persistent object cache. 10 November 2026.

2,000 simple products, each with three specs of its own. WordPress's cache is emptied before each piece, as a request starts.

| What | Time | Queries |
| --- | --- | --- |
| The reindex, start to end | 0.80 s in 22 batches | 318 a batch of 100 at most |
| Its slowest batch | 57 ms | |
| The export, 2,000 rows (131 kB) | 0.31 s | 2,107 |
| The Catalogue check | 0.46 s | 2,112 |
| A 5,000-row file read | 0.07 s | 3 |
| The same file planned, as the screen shows it (2,000 rows are parts, 3,000 name none) | 0.28 s | 2,009 |
| The import confirmed: 1,778 parts written, in 20 jobs of 100 | 12.82 s | 8,126 a job at most |
| Its slowest job | 706 ms | |

Peak memory for the whole run was 111 MB, with 2,000 products made in the same process; the import in hand is 117 kB, its rows in an option written once (D-090). A job of 100 writes would take about 2.5 s on CI's runner, a quarter of what a job is allowed, so the batch stays at 100.

Each piece is two orders under what a request allows, so the Catalogue check stays in the request that asks for it (D-077) and the dry run is planned whole when the page is drawn (D-076).

The query counts are one a product and a page's own:

- **That one is WooCommerce reading a product's meta** when the product is built (`WC_Data_Store_WP::read_meta()`), a look-up by the product's ID on an indexed column, which WooCommerce caches in the object cache where a shop has one. Reading the meta past WooCommerce would save it and break the rule that products go through its CRUD (D-081).
- **A batch late in the reindex's first pass** asks what an early one does: that pass walks the index's rows by ID, not by offset, and the test holds the last full batch to the second's count.
- **The second pass** pages the shop's products by offset, through WooCommerce's own query (D-071).

From 1.7.0 the update step that queues the renditions' jobs (`RenditionsMigration`) reads 200 parts a run and saves its place (S14-2). On 2 December 2026, on the same machine with WordPress 7.1.5 and WooCommerce 11.3.1, `test_the_renditions_update_queues_two_thousand_parts_a_batch_a_request` queued 2,000 drawn parts' jobs in 10 runs, 6.49 s in all, a run 680 ms and 830 queries at its most: each run is well inside a request, and the test holds it under 10 s.

The test's limits were each broken on purpose and seen to fail: see `docs/reviews/M3.md`.

## v0.4.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.2.2, wp-env's own database server, Xdebug off, no persistent object cache. 10 November 2026.

A kit of seven slots over 2,000 simple products: 500 trucks and 250 in each other slot, every one with its slot's specs. The request picks a deck and asks for the trucks step, so all 500 trucks are judged, some offered and the rest hidden with why, and 24 cards are read. 40 requests a run, over seven decks.

| The state route | p95 | Median | Slowest | Queries at most |
| --- | --- | --- | --- | --- |
| Cold: WordPress's cache emptied before each request, as on a site with no persistent object cache | 58 ms | 56 ms | 66 ms | 42 |
| Warm: the cache as the last request left it | 41 ms | 35 ms | 45 ms | 15 |
| The first request after one part moves, cache emptied, 40 requests since D-123 (the figures are of 20) | 71 ms | | 73 ms | |
| With no row kept: the first request in a price context | 470 ms, one request | | | 100 |

The first three are inside the 80 ms budget and held to it. They hold because a request loads no product to learn a slot's parts: what a build needs of each part is a row of the plugin's own table, `cbuild_parts`, and a part that moves has its row deleted and is the only one read from the shop again (D-116). Before that, the same run took 489 ms at p95, 440 ms of it loading 2,000 products.

The last row is outside the budget and is not held to it: it is what one request pays the first time a kit is asked for in a price context (a currency, a language, a set of tax rates), and again after a reindex or a brand or attribute term is edited, which empty the table. The benchmark prints it on every run so that it is known.

The figures move with the machine:

- **On 11 November 2026** the same Mac, busier, measured 67 to 70 ms cold at p95 and 71 ms after a part moves, for this code and for the commit the table was taken from alike; GitHub's hosted runner measured 66 ms cold, 46 ms warm and 81 ms after a part moves on a sample of 20, which failed the run (D-123). The next run of the same commit there measured 84 ms cold.
- **Since D-124** the 80 ms budget is held where the machine is known, in the audit's local run before each milestone's pull request, and CI holds the query counts (42 cold, 15 warm, 37 after a part moves).
- **Since D-171** CI holds the time to the budget scaled by how much slower than this Mac the runner does a fixed piece of work (7.05 ms here), between 1 and 2.5 times; each run prints the runner's figure and the limit it gives.

The answer's size (#89, 23 November 2026): a move to that trucks step answers 98,659 bytes of JSON whole and 48,398 as the store asks for it, the view alone (`_fields=view`, D-302). The raw `shelf` and `options` repeated the step's cards beside the view's own. The benchmark prints both on every run and holds the second under the first.

An earlier design of this milestone, never released, kept each slot's list in a transient: 53 ms cold, but 435 ms on the first request after any one product moved. The table costs 5 ms cold and takes that request to 71 ms.

Of the cold 58 ms, the fit engine takes about 20 ms for all seven slots, finding the slots' parts and reading their rows and the kit about 15 ms, and the 24 cards about 20 ms, since without a persistent object cache each card's product is loaded on every request.

## v0.5.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.2.2, wp-env's own database server, Xdebug off, no persistent object cache. 11 November 2026.

A kit of seven slots and a build with a part in each, trucks twice: a kit's line and seven parts' lines. 40 requests a run through the Store API, WordPress's cache emptied before each.

| The cart | p95 | Median | Slowest | Queries at most |
| --- | --- | --- | --- | --- |
| Adding the build (`POST /wc/store/v1/cart/add-item`) | 26 ms | 25 ms | 44 ms | 54 |
| Reading a cart with the build in it (`GET /wc/store/v1/cart`) | 21 ms | | | 30 |
| Reading a cart of the same seven products with no build | 4 ms | | | 10 |

The add is inside the 300 ms budget and held to it, scaled by the runner's speed in CI (D-171), and the query counts held everywhere (D-134).

The difference between the last two rows is what the plugin does on every cart response while a build is in the cart: the kit's line's quantity limit and the check that the build is still one the shop would sell (D-129). It reads the build's parts from WooCommerce each time and keeps nothing.

The first run measured 132 queries for the add and 84 for the read, at 37 ms and 31 ms: each part was read from the shop by itself. A build's parts are now read together (D-134).

The state route, for a visitor whose session holds that build, on this small kit and with the cache emptied before each request:

| The state route | p95 | Queries at most |
| --- | --- | --- |
| A request that starts with no customer, as every request to the route does | 8 ms | 38 |
| The same with the shopper already known | 8 ms | 37 |

The one query is WooCommerce reading the session. The route makes no cart, so the build in the session is not read (D-138), and the difference is held at one query.

That query is paid only where a price the shop shows can depend on the shopper's address: prices shown with tax, or entered with tax and adjusted for where the shopper is. On any other shop the session is not read at all (D-139), and the measurement sets the shop to show prices with tax so that it is.

Measured again on WooCommerce 11.3.0, the newest leg from D-139, on the same machine and day: adding the build p95 26 ms and 54 queries at most; a cart read with the build in it 21 ms and 30 queries, beside 3 ms and 10; the state route 44 queries with the session read and 43 without. Nothing moved. Where a shop's default customer address is Geolocate, a guest's first request also pays WooCommerce's GeoIP lookup, which this does not measure; milestone 6's plan does.

## v0.6.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.3.0, wp-env's own database server, Xdebug off, no persistent object cache. Measured 12 November 2026, and again on 13 November after the audit's fixes; the table is the second run.

The kit and catalogue of v0.4.0: seven slots over 2,000 simple products, 500 of them trucks.

| The state route, 500 candidates in the step | p95 | Median | Queries at most | Budget |
| --- | --- | --- | --- | --- |
| Cold | 59.4 ms | 58.2 ms | 42 | 80 ms |
| Warm | 43.7 ms | 38.2 ms | 15 | 80 ms |
| A move to the next step, cold (the builder's own request, new in 0.6.0) | 63.1 ms | 58.8 ms | 37 | 80 ms |
| A move to the next step, warm | 40.3 ms | 38.4 ms | 15 | 80 ms |
| The first request after one part moves | 61.1 ms | 57.7 ms | 37 | 80 ms |
| The first request after a reindex of 2,000 parts, cache emptied | 55.4 ms | | 37 | 80 ms |
| With no row kept at all: after a plugin says every part changed, or in a price context no one has asked in | 469 ms | | 101 | Printed, not held |

A move's slowest single request was 90.7 ms, a cold one; the budget is the p95's. Adding the build to the cart by the Store API measured p95 24.3 ms and 54 queries, and a cart read with the build in it 18.4 ms and 30, the same as 0.5.0's.

| The builder page | Result | Budget |
| --- | --- | --- |
| The store's script (`build/builder/view.js`), Brotli 11 | 2,581 B | 15,360 B |
| The block's editor script (`build/builder/index.js`) | 1,177 B | 15,360 B |
| The styles (`build/builder/style-index.css`, and its RTL twin) | 2,445 B | 10,240 B |
| LCP, Kadence, mobile profile, median of three | 1.96 s | 2.5 s |
| CLS, Kadence | 0.000 | Under 0.1 |
| TBT, Kadence | 0 ms | Under 200 ms |
| Lighthouse SEO, both themes | 0.92 | 0.9 or more |
| LCP and CLS, Twenty Twenty-Five (D-165) | 2.28 s and 0.133 | LCP 2.5 s; CLS a warning, not held: the shift is the theme's web font |
| A pick's own selected state painted, 4× slowed CPU | Under 100 ms in Chromium, desktop and phone (only Chromium can slow its CPU) | 100 ms |

Until 0.6.0 the first row was the second: a reindex emptied the parts table a batch at a time, and the next visitor's request read every part from the shop. Each batch now writes the rows of the parts it indexed, in the background (issue #28, D-140), and the first request after it is held to the 80 ms budget and to the cold run's 42 queries.

The reindex pays for it: 2,000 parts in 42 batches took 3.54 s in all, a batch 110 ms at its slowest (3.85 s and 130 ms on 12 November), where the index alone takes 0.84 s with no kit to write rows for. A batch is still well inside one request of the queue's.

The second row stays outside the budget and is printed, not held. It is now paid only after `cbuild_parts_changed` is fired with no part named, and by the first visitor shown other prices than the shop's default: another language, another currency, or, where a shown price goes by address, other tax rates.

## v0.7.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.3.0, wp-env's own database server, Xdebug off, no persistent object cache. Measured 16 November 2026, on the tree after the audit's fixes.

The kit and catalogue of v0.4.0, seven slots over 2,000 simple products, 500 of them trucks, now with the decks given layer images and their renditions, so the route draws the board from them.

| The state route, 500 candidates in the step | p95 | Median | Queries at most | Budget |
| --- | --- | --- | --- | --- |
| Cold | 60.5 ms | 58.9 ms | 45 | 80 ms |
| Warm | 44.3 ms | 38.7 ms | 18 | 80 ms |
| A move to the next step, cold | 60.9 ms | 59.0 ms | 40 | 80 ms |
| A move to the next step, warm | 43.1 ms | 38.5 ms | 18 | 80 ms |
| The first request after one part moves | 59.2 ms | 58.7 ms | 40 | 80 ms |
| The first request after a reindex of 2,000 parts, cache emptied | 55.1 ms | | 40 | 80 ms |
| With no row kept at all | 452 ms | | 97 | Printed, not held |

The queries the board adds, three a cold request, are the parts' meta read together and the deck's layer image and its meta; the ceilings moved with Zach's approval (D-202). Adding the build to the cart by the Store API: p95 30.6 ms and 58 queries, four of them Action Scheduler's for the picture's job. A cart read with the build in it: p95 20.9 ms and 28 queries, two fewer than 0.6.0's, since a build's parts' specs are read once a request.

| A build's composed pictures, GD, layers at 6.5 pixels to the millimetre | Result | Budget |
| --- | --- | --- |
| Time for the three (cart, share card, email) | 0.40 s | 4 s |
| Memory above the job's start | 19.2 MB | 64 MB |
| Files, grain the size of the picture's pixels | 2.6, 5.6 and 15.9 kB: 24 kB a build, about 8,500 builds in 200 MB | Measured against the cap |
| Files, finer grain | 1.9, 3.3 and 12.2 kB: 17 kB a build | Measured against the cap |

| The builder page | Result | Budget |
| --- | --- | --- |
| The store's script (`build/builder/view.js`), Brotli 11 | 2,852 B | 15,360 B |
| The block's editor script (`build/builder/index.js`) | 1,177 B | 15,360 B |
| The styles (`build/builder/style-index.css`, and its RTL twin) | 2,688 B | 10,240 B |
| The Part specs panel's script (`build/admin/part-specs.js`) | 1,065 B | 15,360 B |
| LCP, Kadence, mobile profile, median of three | 1.97 s | 2.5 s |
| CLS and TBT, Kadence | 0.000 and 0 ms | Under 0.1 and 200 ms |
| A build link's review with its layers drawn, Kadence: LCP, CLS, TBT | 1.97 s, 0.000, 9 ms | The same |
| Lighthouse SEO, the clean page on both themes | 0.92 | 0.9 or more |
| LCP and CLS, Twenty Twenty-Five (D-165) | 2.28 s and 0.012 | LCP 2.5 s; CLS a warning, not held |
| The largest paint on a phone | The deck's layer (`builder-deck.spec.ts`, The largest paint, D-204) | The deck's layer |
| A pick's own selected state painted, 4× slowed CPU | Under 100 ms in Chromium, desktop and phone | 100 ms |

Twenty Twenty-Five's shift measured 0.012 here, against 0.133 for 0.6.0; it stays a warning, not held, until a run shows why it moved; the page's LCP is held on both themes. The build link's review scores 0.61 for SEO, which is not asserted: the page says `noindex` (D-147).

## v0.8.0

No section was written at the tag (17 November 2026). The numbers are milestone 8's review's, measured on the milestone 8 branch on the Apple M1 Max in wp-env, WordPress 7.1.4 and WooCommerce 11.3.0, with the catalogue of v0.7.0 (`docs/reviews/M8.md`, Gates):

| What | Measured | Budget |
| --- | --- | --- |
| The state route, p95: cold, warm, a move cold, a move warm, after a part moves | 63.7, 48.0, 65.8, 44.9 and 66.6 ms, at 45, 18 and 40 queries | 80 ms |
| Adding a 7-part build to the cart, p95 | 28.7 ms, 58 queries | 300 ms |
| A Store API cart read with the build | 25.6 ms, 28 queries | Recorded |
| My builds with a customer's 100 saved builds, p95 (`MyBuildsBenchmarkTest`, new) | 398 ms, 112 queries | 600 ms, 130 queries |
| A build's three composed pictures, with GD | 0.39 s, 19.3 MB | 4 s, 64 MB |
| The 2,000-part jobs | Each inside its limits | 10 s each |

Lighthouse, mobile, median of three: the builder page on Twenty Twenty-Five, LCP 2.32 s, CLS 0.012, TBT 3 ms, SEO 0.92; on Kadence, LCP 1.96 s, CLS 0, TBT 7 ms, SEO 0.92; a build link's review on Kadence, LCP 1.95 s, CLS 0, TBT 22 ms, its SEO not asserted since it says noindex (D-147).

## v0.9.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.4, WooCommerce 11.3.0, wp-env's own database server, Xdebug off. Measured 18 November 2026 on the milestone 9 branch. The catalogue is v0.7.0's: seven slots over 2,000 simple products, 500 of them trucks, the decks with layer images and their renditions. `composer test:benchmark` (the fit engine at 500 candidates) passed its budgets.

| The state route, 500 candidates in the step | No persistent cache: p95 | Queries | Redis 8.10 and Redis Object Cache 3.0.0: p95 | Queries | Budget |
| --- | --- | --- | --- | --- | --- |
| Cold: the cache emptied before each request | 67.6 ms | 45 | 94.2 ms (88.1 ms in a second run) | 35 | 80 ms |
| Warm | 47.4 ms | 18 | 45.2 ms | 14 | 80 ms |
| A move to the next step, cold | 65.1 ms | 40 | 88.0 ms | 35 | 80 ms |
| A move to the next step, warm | 47.0 ms | 18 | 46.4 ms | 14 | 80 ms |
| The first request after one part moves | 66.2 ms | 40 | 85.6 ms | 35 | 80 ms |
| The first request after a reindex of 2,000 parts | 58.6 ms | 40 | | | 80 ms |
| With no row kept at all | 459 ms | 106 | | | Printed, not held |

**With a persistent object cache, three rows are over the budget.** Each is a request that finds the cache empty or emptied, and pays a round trip to Redis for each miss and each write it makes. The warm rows are faster than without the cache.

- **"Cold"** empties the whole cache before each request, which models a site with no persistent cache and happens on a Redis site only after a flush.
- **"The first request after one part moves"** is a shop's ordinary request after a stock change, and it is the one that matters. The budget stays at 80 ms.
- **Batching the plugin's own two reads of the cache** (`wp_cache_get_multiple()` in `ProductMetaRepository::prime()` and `WooPartCards::cards()`) was tried on 18 November and measured no better: 98.5 ms after a part moves, in a run that shared the machine with an update test, so no gain could be trusted. It is not in 1.0.0.
- **Most of the misses are WooCommerce's own reads** of each product, which is where to look next; it is open for Zach in `docs/reviews/M9.md` before the tag.
- **`composer test:benchmark:integration` holds the budget** without the cache, as before. The run with Redis is `tools/object-cache.sh up`, then `CBUILD_OBJECT_CACHE=persistent composer test:benchmark:integration`.

| The rest, no persistent cache | Result | Budget |
| --- | --- | --- |
| Adding a 7-part build to the cart by the Store API | p95 26.4 ms, 58 queries | 300 ms, 58 queries |
| A Store API cart read with the build in it | p95 21.1 ms, 28 queries | Recorded |
| My builds with 100 saved builds, caches emptied | p95 432 ms, 112 queries | 600 ms, 130 queries |
| Reindex of 2,000 parts | 22 batches, 0.95 s in all; a batch 69 ms and 319 queries at most | Each batch under 10 s and 400 queries |
| The specs export, 2,000 rows | 0.32 s | 10 s |
| The Catalogue check, 2,000 parts | 0.45 s, peak memory 183 MB | 10 s |
| The import's dry run, 5,000 rows read; 1,800 parts written | 0.27 s planned; 20 jobs, 662 ms at the slowest | 10 s a job |
| A build's three composed pictures, GD | 0.37 s, 19.3 MB; 23 kB a build | 4 s, 64 MB |

| The builder page | Result | Budget |
| --- | --- | --- |
| The store's script, Brotli 11 | 3,027 B | 15,360 B |
| The styles, and their RTL twin | 2,987 B | 10,240 B |
| LCP, CLS and TBT, Twenty Twenty-Five, mobile profile, three runs | 2.30 s, 0.012, 1 ms (medians) | LCP 2.5 s and TBT under 200 ms; CLS a warning, not held (D-165) |
| LCP, CLS and TBT, Kadence | 1.95 s, 0.000, 5 ms | 2.5 s, 0.1, 200 ms |
| A build link's review with its layers drawn, Kadence | 1.98 s, 0.000, 21 ms | The same |
| Lighthouse SEO, the clean page on both themes | 0.92 | 0.9 or more |

Not measured here: the renditions migration at 2,000 parts (0.8.0's review, auditor 19), which queues one index job a part and needs a site with that many layer images; it stays open in `docs/AUDIT-0.9.0.md` (O6).

## v1.0.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.5, WooCommerce 11.3.0, wp-env's own database server, Xdebug off. Measured 20 November 2026 on the milestone 10 branch, the machine running nothing else.

The catalogue is v0.7.0's: seven slots over 2,000 simple products, 500 of them trucks, the decks with layer images and their renditions. `composer test:benchmark` (the fit engine at 500 candidates) passed its budgets. New this release: a search with a chip and a sort, the step's shelf as 1.0.0 lists it (the spec reviewer's B4, S-d).

| The state route, 500 candidates in the step | No persistent cache: p95 | Queries | Redis 8.10 and Redis Object Cache 3.0.0: p95 | Queries | Budget |
| --- | --- | --- | --- | --- | --- |
| Cold: the cache emptied before each request | 62.7 ms | 44 | 89.2 ms (91.6 ms in a first run) | 40 | 80 ms |
| Warm | 53.6 ms | 20 | 58.2 ms | 17 | 80 ms |
| A move to the next step, cold | 64.8 ms | 44 | 88.9 ms | 40 | 80 ms |
| A move to the next step, warm | 51.8 ms | 20 | 56.0 ms | 17 | 80 ms |
| A search with a chip and a sort, cold | 61.8 ms | 44 | 91.9 ms | 40 | 80 ms |
| A search with a chip and a sort, warm | 47.9 ms | 20 | 55.6 ms | 17 | 80 ms |
| The first request after one part moves | 59.6 ms | 44 | 79.4 ms | 41 | 80 ms |
| The first request after a reindex of 2,000 parts | 55.5 ms | 44 | 80.1 ms | 41 | 80 ms |
| With no row kept at all | 549 ms | 150 | 1,163 ms | 141 | Printed, not held |
| A visitor whose session holds a 7-part build | 9.0 ms | 59 | 29.0 ms | 58 | Recorded |

**Without a persistent object cache, every row is inside the budget**, search and chips included, and `composer test:benchmark:integration` holds it, as CI does. **With Redis, the cold rows are over it, as in 0.9.0 (O21), and 1.0.0 ships with them so (D-294).**

- **"Cold"** empties the whole cache before each request, which a Redis site sees only after a flush.
- **A shop's ordinary request after a stock change,** "the first request after one part moves", is 79.4 ms, inside the budget by a hair, and the warm rows are under 60 ms. The budget stays at 80 ms.
- **The Redis rows were measured with the test's time limit lifted** for that one run, so every row ran rather than the first over it; the limit is the test's own, back from git.
- **The run with Redis** is `tools/object-cache.sh up`, then `CBUILD_OBJECT_CACHE=persistent composer test:benchmark:integration`.

| The rest, no persistent cache | Result | Budget |
| --- | --- | --- |
| Adding a 7-part build to the cart by the Store API | p95 31.8 ms, 58 queries | 300 ms, 58 queries |
| A Store API cart read with the build in it | p95 22.2 ms, 28 queries | Recorded |
| My builds with 100 saved builds, caches emptied | p95 415 ms, 129 queries | 600 ms, 130 queries |
| Reindex of 2,000 parts | 22 batches, 0.96 s in all; a batch 75 ms and 319 queries at most | Each batch under 10 s and 400 queries |
| The specs export, 2,000 rows | 0.43 s | 10 s |
| The Catalogue check, 2,000 parts | 0.46 s, peak memory 187 MB | 10 s |
| The import's dry run, 5,000 rows read; an export with layer images read back | 0.29 s planned; 0.46 s planned | 10 s |
| The import, 1,800 parts written | 20 jobs, 673 ms at the slowest | 10 s a job |
| A build's three composed pictures, GD | 0.37 s, 19.3 MB; 23 kB a build | 4 s, 64 MB |

With Redis the cart's add is p95 52.5 ms and 48 queries, its read 39.6 ms, and My builds 515 ms and 104 queries, each inside its budget.

| The builder page | Result | Budget |
| --- | --- | --- |
| The store's script, Brotli 11 | 3,774 B | 15,360 B |
| The styles, and their RTL twin | 5,033 B and 5,034 B | 10,240 B |
| LCP, CLS and TBT, Twenty Twenty-Five, mobile profile, three runs | 2.35 s, 0.012, 27 ms (medians) | LCP 2.5 s and TBT under 200 ms; CLS a warning, not held (D-165) |
| LCP, CLS and TBT, Kadence | 1.97 s, 0.000, 33 ms | 2.5 s, 0.1, 200 ms |
| A build link's review with its layers drawn, Kadence | 2.00 s, 0.000, 51 ms | The same |
| Lighthouse SEO, the clean page on both themes | 0.92 | 0.9 or more |

The script grew from 3,027 B to 3,774 B and the styles from 2,987 B to 5,033 B with the configurator's layout, the shelf's tools and the stage; both stay well inside their budgets.

Not measured here, as in 0.9.0: the renditions migration at 2,000 parts (`docs/AUDIT-1.0.0.md`, O6).

## v1.1.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.5, WooCommerce 11.3.1, wp-env's own database server, Xdebug off. Measured 24 November 2026 on the milestone 11 branch, with the other lanes' sites idle (load about 3). The catalogue is v0.7.0's: seven slots over 2,000 simple products, 500 of them in the step.

| The state route, 500 candidates in the step, no persistent cache | p95 | Median | Slowest | Queries | Budget |
| --- | --- | --- | --- | --- | --- |
| Cold: the cache emptied before each request | 63.3 ms | 60.7 ms | 75.6 ms | 44 | 80 ms |
| Warm | 51.6 ms | 50.1 ms | 54.3 ms | 20 | 80 ms |
| A move to the next step, cold | 62.0 ms | 61.2 ms | 64.1 ms | 44 | 80 ms |
| A move to the next step, warm | 55.5 ms | 49.9 ms | 63.0 ms | 20 | 80 ms |
| A search with a chip and a sort, cold | 63.9 ms | 59.9 ms | 73.1 ms | 44 | 80 ms |
| A search with a chip and a sort, warm | 51.1 ms | 48.3 ms | 62.8 ms | 20 | 80 ms |
| The first request after one part moves | 62.2 ms | 56.4 ms | 66.0 ms | 44 | 80 ms |
| The first request after a reindex of 2,000 parts | 54.2 ms | | | 44 | 80 ms |
| With no row kept at all | 545 ms | | | 150 | Printed, not held |
| A visitor whose session holds a 7-part build | 9.7 ms | | | 47 | Recorded |

**Every row is inside the budget.** A move's answer is 102,648 bytes whole and 51,240 bytes as the store asks for it, the view alone (D-302; 98,659 and 48,398 on 23 November, before the presets' `shown` and the motion's fields).

D-340 first named a lead in every picked slot, a second pass of the fit engine for each: the move, cold, measured 80.4 ms at p95 under the three lanes' load and failed the run. A picked slot now names one on the step shown alone, and the same run measured 68.6 ms; the table's run was quieter. The budget did not move.

With Redis the route was not timed again: milestone 11 changed no query, and the object-cache integration suite passed (672 tests). v1.0.0's Redis figures stand, with D-294.

| The rest, no persistent cache | Result | Budget |
| --- | --- | --- |
| Adding a 7-part build to the cart by the Store API | p95 35.3 ms, 58 queries | 300 ms, 58 queries |
| A Store API cart read with the build in it | p95 22.2 ms, 28 queries | Recorded |
| My builds with 100 saved builds, caches emptied | p95 400 ms, 129 queries | 600 ms, 130 queries |
| Reindex of 2,000 parts | 22 batches, 0.93 s in all; a batch 53 ms and 319 queries at most | Each batch under 10 s and 400 queries |
| The specs export, 2,000 rows | 0.43 s | 10 s |
| The Catalogue check, 2,000 parts | 0.46 s, peak memory 181 MB | 10 s |
| The import's dry run, 5,000 rows read; an export with layer images read back | 0.29 s planned; 0.46 s planned | 10 s |
| The import, 1,800 parts written | 20 jobs, 674 ms at the slowest | 10 s a job |
| A build's three composed pictures, GD | 0.37 s, 19.3 MB; 23 kB a build | 4 s, 64 MB |

| The builder page | Result | Budget |
| --- | --- | --- |
| The store's script, Brotli 11, the motion with it | 7,133 B (3,774 B in 1.0.0) | 15,360 B |
| The styles, and their RTL twin | 6,172 B and 6,175 B (38.7 kB raw, 31.0 kB in 1.0.0) | 10,240 B |
| LCP, CLS and TBT, Twenty Twenty-Five, mobile profile, three runs | 2.35 s, 0.012, 0 ms (medians) | LCP 2.5 s and TBT under 200 ms; CLS a warning, not held (D-165) |
| LCP, CLS and TBT, Kadence | 2.02 s, 0.000, 0 ms | 2.5 s, 0.1, 200 ms |
| A build link's review with its layers drawn, Kadence | 2.10 s, 0.000, 0 ms | The same |
| Lighthouse SEO, the clean page on both themes | 0.92 | 0.9 or more |

Each moment answers a press within 200 ms at 4 times slower (INP from Event Timing entries), shifts nothing and animates `transform` and `opacity` alone; a Chromium trace of each is kept as a CI artifact (D-306).

## v1.2.0

### A press with its answer held back (#118, #121)

The route held back 800 ms after the request, as a slow host answers (Cowork's review of 1.1.0, F20), and the shifts counted (`hadRecentInput` false) for a second after the answer. Chromium only, as the Layout Instability API is. The fixture's builder page at 1280 by 720 (Desktop Chrome) and 412 by 839 (Pixel 7); `builder-late.spec.ts`, "what an answer 800 ms late moves is no layout shift: a width, a deck, Next and a truck", which now holds the answer back a second and is titled "what an answer a second late moves is no layout shift: a width, a deck, Next and a truck".

| Press | Desktop, 1.1.0 | Desktop, 1.2.0 | Phone, 1.1.0 | Phone, 1.2.0 | Held to |
| --- | --- | --- | --- | --- | --- |
| A width (8″) | 0.018 | 0.000 | 0.100 | 0.000 | Under 0.1 |
| A deck, picked scrolled to its card | 0.011 | 0.000 | 0.124 | 0.000 | 0 (D-306) |
| Next | 0.021 | 0.000 | 0.046 | 0.000 | 0 |
| A truck | 0.00014 | 0.000 | 0.00067 | 0.000 | 0 |

Next is measured pressed a second after the pick's answer, once the answer asked ahead is in (D-355). The phone's stage still starts to stick at the answer (D-303): made to stick from the press, it measured the same 0.000 (D-356). Pressed straight after the pick's answer, before the one asked ahead is in, it still shifted 0.021 on the desktop and 0.046 on the phone: the press waits for the rest of that answer, as any press waits for its own.

The store's script is 7,604 B compressed (7,133 B in 1.1.0), and 7,760 B with the deck drawn at its press (D-357, #121).

## v1.3.0

### Smart swaps on the state route (#135, D-434)

`StateRouteBenchmarkTest` asks two more shapes since milestone 13's audit: the review with every slot but the deck picked, each at a middling price so each slot has parts for less and dearer to try, and the trucks step with a truck picked, among 500 trucks at 2,000 parts. Before D-434 each answer loaded every part tried, to read its rank; now each part carries the rank it was read with. Lane 1, Xdebug off, p95 of 40 requests, with the queries at most.

| Answer | Before, cold | After, cold | Before, warm | After, warm |
| --- | --- | --- | --- | --- |
| The review, six slots picked, with its swaps | 620.1 ms, 49 queries | 66.4 ms, 44 queries | 305.9 ms, 20 queries | 54.0 ms, 21 queries |
| The trucks step, a truck picked, with its swaps | 261.7 ms, 49 queries | 75.6 ms, 44 queries | 140.5 ms, 19 queries | 60.3 ms, 20 queries |
| The trucks step, nothing picked (the budget's own) | 82.4 ms, 44 queries | 75.0 ms, 44 queries | 64.2 ms, 20 queries | 64.4 ms, 20 queries |

The "before" run's own shape was over its budget too, at 82.4 ms: the machine was busier then, and the same shape measured 68.3 ms in a quieter run that day. Broken on purpose, with `BuildSwaps` asking the ranks by ID again, the review measured 581.3 ms cold and 49 queries, and the benchmark failed.

## v1.4.0

**Machine:** Apple M1 Max, PHP 8.5.12 in wp-env on OrbStack, WordPress 7.1.5, WooCommerce 11.3.1, wp-env's own database server, Xdebug off. Measured 27 November 2026 on lane 2's integration site, on the milestone 14 branch, the machine quiet: the runner's fixed work took 7.54 ms against 7.05 ms on the reference run, a scale of 1.07, and the budgets were not scaled. The catalogue is v0.7.0's: seven slots over 2,000 simple products, 500 of them in the step.

### The state route with the 3D view on (#139, F12)

M14's audit, F12, asked that the query count and the benchmark be run with the kit's 3D view on, since an answer to a build with a deck then also measures the board's scene and looks up its textures (D-470, D-475). Since v1.3.0:

- **The query count.** `StateRouteQueriesTest::test_the_route_asks_the_same_number_of_queries_however_many_parts_a_step_has` runs twice, with the data sets "3D view off" and "3D view on", and with it on asserts that the step's answer and the review's carry a scene.
- **The benchmark.** `StateRouteBenchmarkTest` makes a second kit, "Complete in 3D", the same slots and ready builds with `view_3d` true, as a kit saved from 1.4.0 has it (D-476), and times a sixth shape on it, a move with the 3D view on, cold and warm. It first asserts that the plain kit's move has no scene and the 3D kit's has one, so the shape measures what it says.

`composer test:benchmark:integration`, p95 of 40 requests, with the queries at most:

| The state route, 500 candidates in the step, no persistent cache | p95 | Median | Slowest | Queries | Budget |
| --- | --- | --- | --- | --- | --- |
| Cold: the cache emptied before each request | 71.6 ms | 66.8 ms | 75.5 ms | 44 | 80 ms |
| Warm | 62.1 ms | 58.5 ms | 70.3 ms | 20 | 80 ms |
| A move to the next step, cold | 73.0 ms | 69.3 ms | 74.2 ms | 44 | 80 ms |
| A move to the next step, warm | 57.8 ms | 52.5 ms | 63.8 ms | 20 | 80 ms |
| **A move with the 3D view on, cold** | 77.3 ms | 72.1 ms | 78.0 ms | 44 | 80 ms |
| **A move with the 3D view on, warm** | 67.1 ms | 56.7 ms | 68.9 ms | 20 | 80 ms |
| A search with a chip and a sort, cold | 66.6 ms | 61.6 ms | 67.8 ms | 44 | 80 ms |
| A search with a chip and a sort, warm | 58.4 ms | 51.8 ms | 61.2 ms | 20 | 80 ms |
| The review, six slots picked, with its swaps, cold | 61.7 ms | 55.8 ms | 65.3 ms | 44 | 80 ms |
| The review, six slots picked, with its swaps, warm | 51.7 ms | 48.8 ms | 54.7 ms | 21 | 80 ms |
| The trucks step, a truck picked, with its swaps, cold | 71.0 ms | 66.4 ms | 83.3 ms | 44 | 80 ms |
| The trucks step, a truck picked, with its swaps, warm | 63.4 ms | 57.0 ms | 66.1 ms | 20 | 80 ms |
| The first request after one part moves | 66.9 ms | 62.5 ms | 70.1 ms | 44 | 80 ms |
| The first request after a reindex of 2,000 parts | 64.2 ms | | | 44 | 80 ms |
| With no row kept at all | 739 ms | | | 120 | Printed, not held |
| A visitor whose session holds a 7-part build | 9.3 ms | | | 47 | Recorded |

**Every row is inside the budget.** The scene asks no query of its own: the move with the 3D view on asks the same 44 cold and 20 warm as the move with it off, and costs 4.3 ms cold and 9.3 ms warm at p95 in this run: the domain's measuring and the textures' lookups after `cbuild_composed_layer` (D-470, D-475). The trucks step's slowest single request, 83.3 ms, is one of 40; its p95 is 71.0 ms. A move's answer to the plain kit is 110,896 bytes whole and 57,285 bytes as the store asks for it, the view alone (102,648 and 51,240 in 1.1.0).

**A run on a loaded machine.** The milestone's full set, earlier the same night on lane 2 with the machine loaded, measured the cold route at 83.3 ms at p95 (median 75.4 ms, slowest 84.1 ms, 44 queries) and failed it: "Failed asserting that 83.312443 is less than 80.0." (`StateRouteBenchmarkTest.php:371`, `/tmp/fullset-l2.log`). The runner's fixed work took 8.94 ms there, a scale of 1.27 against 1.07 in the quiet run, and every other figure of that run was slower in step: the cart's add at 56.9 ms against 42.0, a session's state at 14.7 ms against 9.3. The cold route asks the same 44 queries in both runs, so the difference is load alone, as in v1.1.0's run under three lanes (D-340). The quiet rerun above passed, all eight tests. The budget did not move.

| The rest, no persistent cache | Result | Budget |
| --- | --- | --- |
| Adding a 7-part build to the cart by the Store API | p95 42.0 ms, 58 queries | 300 ms, 58 queries |
| A Store API cart read with the build in it | p95 28.9 ms, 28 queries | Recorded |
| My builds with 100 saved builds, caches emptied | p95 504 ms, 105 queries | 600 ms, 130 queries |
| Reindex of 2,000 parts | 22 batches, 1.16 s in all; a batch 66 ms and 319 queries at most | Each batch under 10 s and 400 queries |
| The specs export, 2,000 rows | 0.54 s | 10 s |
| The Catalogue check, 2,000 parts | 0.64 s, peak memory 189 MB | 10 s |
| The import's dry run, 5,000 rows read; an export with layer images read back | 0.31 s planned; 0.51 s planned | 10 s |
| The import, 1,800 parts written | 20 jobs, 843 ms at the slowest | 10 s a job |
| A build's three composed pictures, GD | 0.39 s, 19.2 MB; 23 kB a build | 4 s, 64 MB |

Not measured here: Lighthouse on the builder page, and the route with Redis. Milestone 14 changed no query, so v1.0.0's Redis figures stand, with D-294.

### The 3D view's script (D-490)

`npm run budget` on 27 November 2026, after `npm run build` on this tree:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/three.js`, the 3D view with three.js 0.187.0 | 143,372 B gzipped; 117,467 B with Brotli | 204,800 B gzipped |
| `build/builder/view.js`, the store, Brotli 11 | 10,022 B (7,760 B in 1.2.0) | 15,360 B |
| The styles, and their RTL twin, Brotli 11 | 7,823 B and 7,828 B | 10,240 B |

The chunk is held to its budget with gzip, as a server without Brotli sends it; the Brotli budgets of the store and the styles do not move. It loads only on the press of View in 3D: before it, the page with the 3D view on fetches the same files at the same sizes as with it off, three.js not among them, and its HTML is larger only by the view's elements and the scene, under 6 kB (D-498; `3d-page.spec.ts`, "with 3D on, the page before the press is the page with it off", and `3d-drawing.spec.ts`, "opens only on the press: its script and nothing else of it loads before"). Once open, the view draws a frame only when something changes, none off the screen or with the tab hidden (D-492; `3d-drawing.spec.ts`, "draws nothing over 5 s left alone").

## v1.5.0

Milestone 15 rebuilt the admin on DataForm and DataViews (#156) and added the board view, the wheel faces and the options audit's choices.

### The admin screens' scripts (D-553, D-681)

`npm run budget` on 30 November 2026, after `npm run build` on 4f5c5424. Every screen loads the admin kit, `build/admin/kit.js`, which a browser keeps from one screen to the next, and its own script; DataViews' date controls, its other layouts and a filter's search are chunks loaded once drawn (D-680), and since D-793 no screen loads the date chunk.

| File, Brotli 11 | Result | Budget |
| --- | --- | --- |
| Settings' page as it loads: `settings.js` with `kit.js` | 131,435 B | 174,080 B |
| Import and export's page | 133,475 B | 174,080 B |
| The Catalogue check's page | 133,201 B | 174,080 B |
| Spec tables' page | 132,622 B | 174,080 B |
| A kit's Build tab: `build-tab.js` with `kit.js` | 133,034 B | 174,080 B |
| Part specs' form, once the panel or a variation opens: `part-specs-form.js` with `kit.js` | 132,127 B | 174,080 B |
| `build/admin/kit.js`, the admin kit alone | 129,558 B | 174,080 B |
| The chunks loaded once drawn: `kit-search.js`, `kit-dates.js`, `kit-layouts.js` | 28,270 B, 25,526 B and 8,431 B | 174,080 B each |
| The heaviest page with every chunk it can load later, not held | 195,702 B (the import) | Printed |
| `build/admin/kit.css` and `kit-rtl.css` | 8,041 B and 8,051 B | 10,240 B |
| `build/admin/part-specs.js`, the panel's loader, on every product screen | 1,564 B | 15,360 B |

The builder's budgets did not change, and none of the admin's code is in its files.

| The builder's files | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the store, Brotli 11 | 10,246 B (10,022 B in 1.4.0) | 15,360 B |
| The styles, and their RTL twin, Brotli 11 | 8,184 B and 8,171 B (7,823 B and 7,828 B in 1.4.0) | 10,240 B |
| `build/builder/three.js`, the 3D view with three.js 0.187.0 | 144,322 B gzipped; 118,150 B with Brotli | 204,800 B gzipped |

### Lighthouse on the builder page

`npm run lhci` on lane 2 at a02641a, 29 November 2026 (30 November UTC), five runs each, mobile profile, medians:

| Run | LCP | CLS | TBT | Budget |
| --- | --- | --- | --- | --- |
| Twenty Twenty-Five | 2.37 s | 0.012 | 0 ms | LCP 2.5 s and TBT under 200 ms; CLS a warning, not held (D-165) |
| Kadence | 2.23 s | 0.000 | 0 ms | 2.5 s, 0.1, 200 ms |
| A build link's review with its layers drawn, Kadence | 2.31 s | 0.000 | 0 ms | The same |
| Lighthouse SEO, the clean page on both themes | 0.92 | | | 0.9 or more |

The review's SEO score is 0.61, not asserted, as the page says noindex (D-147).

**The server's budgets.** `composer test:benchmark:integration`: 8 tests pass at 4f5c5424, run alone on lane 2 (`docs/reviews/M15.md`): the state route with 500 candidates in a step and 2,000 parts in the kit at p95 69.5 ms (median 62.4 ms, 44 queries at most) against 80 ms. The audit's 82 to 84 ms were taken beside lane 3's browser run, as v1.4.0's loaded run (83.3 ms) was before its quiet rerun passed.

## v1.6.0

Milestone 16 added See it at real size: Quick Look on Apple, a WebXR session on Android and a QR code on a desktop, each in a chunk of its own that loads only where it is used. The server's work did not change.

### The builder's files

`npm run budget` on 2 December 2026, after `npm run build` on 75b367d0, Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the store | 11,329 B (10,246 B in 1.5.0) | 15,360 B |
| The styles, and their RTL twin | 8,519 B and 8,514 B (8,184 B and 8,171 B in 1.5.0) | 10,240 B |
| `build/builder/three.js`, the 3D view | 146,282 B gzipped; 120,295 B with Brotli | 204,800 B gzipped |
| `three.js` with `ar.js`, the 3D view with Quick Look's and WebXR's code | 158,692 B gzipped | 204,800 B gzipped |
| `build/builder/qr.js`, the QR dialog with lean-qr 2.7.4 | 3,750 B | 15,360 B |
| The admin's heaviest page as it loads (a kit's Build tab) | 134,308 B | 174,080 B |

A device with no AR loads neither `ar.js` nor `qr.js` until it needs one (`ar.spec.ts`, "loads no AR code where the device says no").

### The server's budgets

`composer test:benchmark:integration` on lane 3 at 75b367d0, 2 December 2026, the machine otherwise quiet: 8 tests, 1,147 assertions, passing. With 500 candidates in a step and 2,000 parts in the kit, p95 against 80 ms:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 72.1 ms (44 queries) | 60.3 ms (20) |
| A move | 74.2 ms | 60.8 ms |
| A search with a chip and a sort | 69.1 ms | 56.5 ms |
| The review with six slots picked and their swaps | 62.1 ms | 54.5 ms (21) |
| The trucks step with a truck picked and its swaps | 72.5 ms | 65.0 ms |
| A move with the 3D view on | 76.5 ms | 65.0 ms |
| The first request after one part moves | 69.8 ms | |

A first run beside `npm run build` (load about 4) put the trucks step cold at 85.8 ms and failed; the quiet rerun above passed, as v1.4.0's and v1.5.0's loaded runs did. A move with the 3D view on, cold, has 3.5 ms left: the 1.6.0 audit's S12-4 (a term read per attribute on every request) is its first saving, in milestone 17. CI's benchmarks job held the budget scaled to its runner on the same commit.

My builds with 100 builds: p95 474 ms, 105 queries. The import: 1,800 parts in 20 jobs, 14.1 s, a job 862 ms at its slowest. The check: 0.62 s, 132 queries.

### Lighthouse on the builder page

CI's Lighthouse job (newest) passed on 75b367d0 with the budgets of v1.5.0: LCP 2.5 s, CLS 0.1, TBT 200 ms, SEO 0.9 or more. See it at real size draws nothing until the 3D view opens, so the clean page's first paint is the page 1.5.0 drew.

## v1.7.0

Milestone 17 fixed the 1.6.0 audit's findings and the 1.7.0 release audit's. It changed the server's work in five places:

- the parts table's rows are aged rather than deleted when a brand or attribute changes, and refilled in batches (D-1773);
- the import's plan, a reindex's renditions, Site Health and a product page's Start button load their products once (D-1774 to D-1776);
- a compose job counts the pictures folder rather than listing it (D-1777);
- a wheel photo's face is kept for the hour (D-1778);
- two query regressions the merges made were caught by CI and fixed before the tag (D-1663, D-1664).

### The builder's files

`npm run budget` on 4 December 2026, after `npm run build` on 8a125f59, Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the store | 11,810 B (11,329 B in 1.6.0) | 15,360 B |
| The styles, and their RTL twin | 8,516 B and 8,518 B (8,519 B and 8,514 B in 1.6.0) | 10,240 B |
| `build/builder/three.js`, the 3D view | 147,857 B gzipped; 121,611 B with Brotli | 204,800 B gzipped |
| `three.js` with `ar.js` | 160,736 B gzipped | 204,800 B gzipped |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| The admin's heaviest page as it loads (the Spec tables) | 136,096 B | 174,080 B |

### The server's budgets

`composer test:benchmark:integration` on lane 1 at 8a125f59, 4 December 2026, the machine otherwise quiet (load about 2): 10 tests, 1,268 assertions, passing. With 500 candidates in a step and 2,000 parts in the kit, p95 against 80 ms:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 71.4 ms (44 queries) | 57.0 ms (20) |
| A move | 72.0 ms | 57.6 ms |
| A search with a chip and a sort | 68.8 ms | 55.3 ms |
| The review with six slots picked and their swaps | 61.5 ms | 49.5 ms (21) |
| The trucks step with a truck picked and its swaps | 71.2 ms | 62.4 ms |
| A move with the 3D view on | 68.7 ms | 56.3 ms |
| The wheels step with the 3D view on and wheels with a photo picked (new, D-1778) | 71.1 ms (45) | 56.7 ms |
| The first request after one part moves | 65.4 ms | |

Runs made while other lanes ran browser suites (load 5 to 14) put the step cold at 88 to 120 ms with the same query counts; this quiet run is the release's figure, as in v1.6.0.

Not held to the budget, and printed so that it is known:

- The first request after two idle hours, with every row aged: 674 ms and 112 queries, the same as a request with nothing kept (678 ms). D-1778 states that cost; no background refresh was added (D-1773).
- The first request after a reindex of 2,000 parts: 59.3 ms, 44 queries.

The rest:

- The cart's add of a seven-part build: p95 30.8 ms, 58 queries.
- My builds with 100 builds: p95 417 ms, 103 queries.
- The import: 1,800 parts in 20 jobs, 12.2 s, a job 681 ms at its slowest.
- The check: 0.53 s, 132 queries.
- The renditions update: 2,000 parts in 10 runs, 1.40 s.

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1, the same lane and commit. The time limit was lifted for this one run so every row ran, as in v1.0.0 (S14-7, O21):

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 99.8 ms (40 queries) | 58.9 ms (17) |
| A move | 101.5 ms | 61.8 ms |
| A search with a chip and a sort | 96.5 ms | 58.8 ms |
| The review with six slots picked and their swaps | 67.2 ms | 48.2 ms |
| The trucks step with a truck picked and its swaps | 98.7 ms | 62.9 ms |
| A move with the 3D view on | 98.8 ms | 62.2 ms |
| The wheels step with a photo picked | 104.7 ms (42) | 65.6 ms |
| The first request after one part moves | 85.3 ms (41) | |

**The cold rows are over the budget with Redis, as since 0.9.0 (O21).** "Cold" empties the whole cache before each request, which a Redis site sees only after a flush, and each miss is a round trip to Redis. Every warm row is inside the budget. The cart's add is p95 50.3 ms and 48 queries.

### Lighthouse on the builder page

CI's Lighthouse job runs on the release's pull request, with the budgets of v1.5.0: LCP 2.5 s, CLS 0.1, TBT 200 ms, SEO 0.9 or more.

## v1.8.0

Milestone 18 changed the server's work in three places the 1.8.0 audit named (D-2012):

- the Store API's cart answer looks a cart's builds over once, where each kit line looked the whole cart over again: N builds cost N² + N re-checks, now 2N (`CartLinesTest` holds three builds to three times one);
- a part's colour and a wheel's or pack's faces are read from the photos in the index job a save queues and kept 30 days, so a state route answer or a builder page reads what is kept and decodes no photo (`StateRouteQueriesTest`);
- a split pack's photo is loaded once in the browser, not once for each of its four wheels.

### The server's budgets

`composer test:benchmark` on 6 December 2026 at 351b76ea's code (lane 2's checkout at 81023ed9, the same tree but for the docs): 1 test, 108 assertions, passing.

`composer test:benchmark:integration` on lane 2 at the same commit, 6 December 2026, Xdebug off, the machine otherwise quiet (load 1.6 to 3.1; the runner's fixed work 6.44 ms against the reference 7.05 ms): 10 tests, 1,553 assertions, passing. With 500 candidates in a step and 2,000 parts in the kit, p95 against 80 ms:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 68.2 ms (44 queries) | 56.6 ms (20) |
| A move | 72.8 ms | 59.9 ms |
| A search with a chip and a sort | 64.8 ms | 52.1 ms |
| The review with six slots picked and their swaps | 65.5 ms | 50.4 ms (21) |
| The trucks step with a truck picked and its swaps | 72.7 ms | 57.6 ms |
| A move with the 3D view on | 67.2 ms | 56.3 ms |
| The wheels step with the 3D view on and wheels with a photo picked | 69.7 ms (45) | 57.7 ms |
| The review with the 3D view on, the trucks, bolts and bearings coloured from their photos (new, D-2045) | 62.5 ms (47) | 51.0 ms (21) |
| The wheels step with the 3D view on and a pack of four listed wheels (new, D-2045) | 68.9 ms (48) | 58.3 ms (20) |
| The wheels step with the 3D view on and a pack whose photo is split (new, D-2045) | 68.4 ms (46) | 57.6 ms (20) |
| The first request after one part moves | 65.0 ms (44) | |

Not held to the budget, and printed so that it is known:

- The first request after two idle hours, with every row aged: 641 ms and 109 queries; with nothing kept, 652 ms and 113 queries.
- The first request after a reindex of 2,000 parts: 60.6 ms, 42 queries.

The rest:

- The state route for a visitor whose session holds a 7-part build: p95 9.2 ms, 47 queries; 8.1 ms and 46 with the shopper known.
- The Store API cart read with one 7-part build: p95 27.1 ms, 28 queries; 3.1 ms and 10 with the same seven products and no build.
- The Store API add of a 7-part build: p95 35.2 ms, 57 queries.
- My builds with 100 builds: p95 441 ms, 103 queries, against 600 ms.
- The export: 2,000 rows, 150 kB, 0.64 s, 2,106 queries.
- The import: 1,800 parts in 20 jobs of 100, 12.3 s, a job 690 ms at its slowest and 8,222 queries at its most; the saved import is 217 kB.
- The dry run by SKU: 2,000 rows read in 0.29 s, planned in 0.30 s; 5,000 rows read in 0.01 s and planned in 0.33 s.
- The reindex: 2,000 parts in 22 batches, 0.95 s; the renditions update: 2,000 parts in 10 runs, 1.39 s.
- The check: 0.55 s, 134 queries.

Runs made while other lanes ran /verify (load 5 to 15, on 4 and 5 December at e1775135 and 9730ef8e) put the step cold at 80 to 100 ms and My builds at 733 to 770 ms, with the same query counts; this quiet run is the release's figure, as in v1.6.0 and v1.7.0.

## v1.9.0

Milestone 19 added the shopper's own graphic (Module A, A1 and A2). It changed the server's work in three places:

- the deck step of a kit that offers a graphic draws the editor's view, which asks the shop nothing off the deck step (D-2160): the step had gone over its query cap and was brought back under it before the tag;
- an upload is decoded and saved again inside the shopper's request, at up to 30 megapixels by default, held to 10 seconds (D-2236), and under GD to the pixels the request's memory leaves room for (D-2238);
- a placement is written to the shopper's session as the editor is dragged, counted by its own rate limit, not the builder's (D-2151, D-2235).

### The builder's files

`npm run budget` on 8 December 2026, after `npm run build` on 51275e5b's code, Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 13,961 B | 15,360 B |
| `build/builder/index.js` | 1,255 B | 15,360 B |
| `build/builder/graphic.js`, the editor (new, D-2157) | 1,841 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/style-index.css` and its RTL twin | 8,974 B and 8,967 B | 10,240 B |
| `build/builder/three.js`, gzip | 161,329 B (133,047 B with Brotli) | 204,800 B |
| `build/builder/three.js` with `build/builder/ar.js`, gzip | 174,396 B | 204,800 B |
| `build/admin/kit.js`, the admin kit | 130,252 B | 174,080 B |
| The heaviest admin screen as it loads, Spec tables with the kit | 136,445 B (198,700 B with every part it can load later, not held) | 174,080 B |
| `build/admin/kit.css` and its RTL twin | 8,154 B and 8,145 B | 10,240 B |
| `build/cart/lines.js` | 396 B | 15,360 B |

### The server's budgets

`composer test:benchmark` on 8 December 2026 at 51275e5b's code: 1 test, 108 assertions, passing.

`composer test:benchmark:integration` in CI, on the pull request's merge of 51275e5b (run 47969981602, the job "The benchmarks at 2,000 parts (newest)"), 8 December 2026, Xdebug off: 12 tests, 1,686 assertions, passing. Unlike v1.6.0 to v1.8.0, these are a shared runner's figures, not a quiet lane's: the runner's fixed work took 20.16 to 24.39 ms against the reference 7.05 ms, so each budget was scaled by 2.50 (D-124, D-171), the state route's 80 ms to 200 ms. With 500 candidates in a step and 2,000 parts in the kit, p95:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 127.7 ms (44 queries) | 99.2 ms (20) |
| A move | 124.9 ms (44) | 98.9 ms (20) |
| A search with a chip and a sort | 116.4 ms (44) | 94.1 ms (20) |
| The review with six slots picked and their swaps | 110.0 ms (44) | 98.2 ms (21) |
| The trucks step with a truck picked and its swaps | 133.1 ms (44) | 105.5 ms (20) |
| A move with the 3D view on | 121.0 ms (44) | 103.4 ms (20) |
| The wheels step with the 3D view on and wheels with a photo picked | 138.3 ms (45) | 103.6 ms (20) |
| The review with the 3D view on, the trucks, bolts and bearings coloured from their photos | 113.7 ms (47) | 98.6 ms (21) |
| The wheels step with the 3D view on and a pack of four listed wheels | 140.4 ms (49) | 108.2 ms (20) |
| The wheels step with the 3D view on and a pack whose photo is split | 122.0 ms (46) | 104.1 ms (20) |
| The deck step of a kit that offers a graphic, its deck taking one, the editor shown (new, D-2160) | 156.1 ms (44) | 120.0 ms (15) |
| The first request after one part moves | 119.1 ms (44) | |

Not held to the budget, and printed so that it is known:

- The first request after two idle hours, with every row aged: 1,236 ms and 109 queries; with nothing kept, 1,245 ms and 113 queries.
- The first request after a reindex of 2,000 parts: 108.0 ms, 42 queries.

The upload of a shopper's graphic, median of three, against 10 s scaled to 25 s (D-2236):

| Editor | Pixels | Median | Slowest | PHP peak |
| --- | --- | --- | --- | --- |
| Imagick alone | 30.0 MP, the setting's cap | 2,753 ms | 2,755 ms | 113 MB |
| GD alone, in a 256 MB shop | 11.6 MP, the cap that memory leaves room for (D-2238) | 751 ms | 755 ms | 208 MB |

The rest:

- The state route for a visitor whose session holds a 7-part build: p95 19.5 ms, 47 queries; 19.2 ms and 46 with the shopper known.
- The Store API cart read with one 7-part build: p95 53.2 ms, 28 queries; 7.0 ms and 10 with the same seven products and no build.
- The Store API add of a 7-part build: p95 69.0 ms, 52 queries, against 300 ms scaled to 750 ms.
- My builds with 100 builds: p95 896 ms, 103 queries, against 600 ms scaled to 1,500 ms.
- The composed pictures with GD: 0.53 s and 0.54 s, 19.2 MB above the start; 17 kB and 23 kB a build.
- The export: 2,000 rows, 150 kB, 1.43 s, 2,106 queries.
- The import: 1,800 parts in 20 jobs of 100, 36.16 s, a job 1,969 ms at its slowest and 8,222 queries at its most; the saved import is 217 kB.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in the same run, 47969981602, mobile profile, five runs each, medians (`tools/lhci-summary.php`):

| Page | LCP | TBT | CLS | Held to |
| --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,223 ms | 30 ms | 0.000 | LCP 2.5 s, TBT 200 ms, CLS 0.1 |
| A kit that opens in 3D, Kadence (D-2038) | 2,231 ms | 27 ms | 0.000 | The same |
| A build link's review, Kadence | 2,358 ms | 33 ms | 0.000 | The same; SEO not asserted (D-147) |
| The builder page, Twenty Twenty-Five | 2,372 ms | 53 ms | 0.012 | LCP and TBT the same; CLS a warning (D-165) |

- The dry run by SKU: 2,000 rows read in 0.56 s, planned in 0.79 s; 5,000 rows read in 0.02 s and planned in 0.82 s; new layer images planned in 30.47 s, 23.02 s of it the images' own reading.
- The reindex: 2,000 parts in 22 batches, 2.29 s; the renditions update: 2,000 parts in 10 runs, 3.14 s.
- The check: 1.14 s, 134 queries, peak memory 263 MB.

Every query count is the same as v1.8.0's but the deck step with the editor, new, and the add, 52 queries where 1.8.0's lane counted 57.

## v1.10.0

Milestone 20 adds A3's print file, made in the background from the original at the shop's resolution with the bleed (D-2207). A4 (M20's item 6) measures an upload at the pixel cap, a placement, and a print file at 300 and 600 DPI under GD and Imagick (D-2500). Each is held as D-124 and D-171 hold the state route: its queries everywhere, and its time near what it measured, scaled on a shared runner. Measured on lane 2 (OrbStack, Apple silicon), 9 December 2026, with Xdebug off, by `composer test:benchmark:integration`.

The release audit's performance findings (PERF-1 to PERF-5) and the owner's three calls of 12 December changed what is measured and several budgets. Their rows are measured on lane 1, 12 December 2026, beside two other lanes' suites (a load of 8 to 12), with orders in WooCommerce's own tables (D-3056): a time there is slower than the same work on a quiet machine, and a count is the same anywhere. Each row names its test; all run by `composer test:benchmark:integration`, the print file's and the upload's in the group `own-process`, a PHP process of their own (D-2240).

### Module A's budgets

| What | Where | Measured | Budget | Queries (budget) | Decision |
| --- | --- | --- | --- | --- | --- |
| An upload under GD, at the cap its 256 MB holds (11.9 MP), heavy art (D-2959) | `GraphicUploadBenchmarkTest` | median 590 to 612 ms on flat bands, 753 ms on heavy art, PHP peak 215 MB; 13 Dec with the setting at 50 MP (D-3080), held to 11.6 to 11.9 MP: median 777 to 895 ms, PHP peak 225 MB (789 to 1,262 ms at 30 MP the same hour) | 1,200 ms | 19 (24) | D-2681, D-2696, D-2727, D-2959 |
| An upload under Imagick, at the setting's 50 MP from 1.10.0 (30 before, D-3080), heavy art | `GraphicUploadBenchmarkTest` | at 30 MP median 2,819 to 2,911 ms, PHP peak 123 MB (3,168 to 3,333 ms on 13 Dec); at 50 MP, 13 Dec, median 3,213, 4,101 and 5,068 ms, PHP peak 125 MB | 6,000 ms | 22 (24) | D-2681, D-2696, D-2727, D-2959 |
| A rotated Display P3 JPEG at the setting's pixels, a photo, under Imagick | `GraphicUploadBenchmarkTest` | at 30 MP median 5,947 to 6,312 ms (6,533 to 7,100 ms on 13 Dec); at 50 MP, 13 Dec, median 9,915, 11,485 and 11,315 ms, each inside the 15 s the owner set for 50 MP (D-3082) | 15,000 ms (10,000 ms before 1.10.0, D-3082) | 22 (24) | D-2681, D-2696, D-2727, D-2959 |
| A shop's first upload, which makes the graphics' name key | `GraphicUploadBenchmarkTest` | not timed | none | 24 or 25 (26), 2 of them the key's | D-2813 |
| A placement by the route, 30 in a drag, on a kit of seven parts | `GraphicPlacementBenchmarkTest` | p95 5.7 to 6.6 ms, median 4.2 to 5.2 ms (4.1 to 5.0 and 3.9 to 4.3 ms on 9 Dec, quiet) | p95 10 ms | 3 (3); 10 (10) until the one deck was read | D-2682, D-3055 |
| A placement on a kit of 2,000 parts, the first cold and 30 after it | `StateRouteBenchmarkTest` | the first 15 to 44 ms, the rest 2.2 to 6.1 ms at the median; before, 70 to 127 ms, then 53 to 81 ms | recorded | 25 and 1 (25 and 1); before, 35 and 8 | D-3055 |
| A cart add with the graphic, the parts' rows kept | `CartBenchmarkTest` | median 35 to 43 ms; before, 58 ms | p95 300 ms | 42 after the process's first add (42); before, 56 | D-3054, D-3059 |
| A print file from a photo, 300 DPI (2,625 by 9,825 px), ImageMagick | `GraphicPrintBenchmarkTest` | 6.5 s, PHP's memory up 1.2 MB, 39.7 MB on disk; before, 11.1 to 13.4 s and up 103.5 MB | 8 s; memory up 4 MB | 17 (17) | D-2683, D-3050, D-3051, D-3053 |
| A print file from a photo, 600 DPI (5,250 by 19,650 px), ImageMagick | `GraphicPrintBenchmarkTest` | 26.7 s, PHP's memory up 1.1 MB, 121.5 MB on disk; before, 75.2 s, and the job ended at PHP's 256 MB | 30 s; memory up 4 MB | 17 (17) | D-2683, D-3050, D-3051, D-3053 |
| A print file from a photo, 300 DPI, GD with the 267 MB it asks for (693 MB before D-3177) | `GraphicPrintBenchmarkTest` | 3.5 to 4.1 s on lane 2 at a load of 9 to 10 (3,505, 3,497, 4,096 and 3,793 ms), PHP's memory up 241 MB, 38.5 to 39.6 MB on disk; before, 8.7 to 9.0 s and up 454 to 493 MB | 4 s; memory up 266 MB (the original and the sheet, D-3061) and no more than the 267 MB it asks, the same figure rounded up (D-3177); on lane 1 on 14 December at a load of 5 to 7, 3,137 ms and up 240.9 MB | 17 (17) | D-2683, D-3050, D-3060, D-3061, D-3177, D-3224 |
| A print file from a photo, 600 DPI, GD with the 788 MB it asks for (1,998 MB before D-3177) | `GraphicPrintBenchmarkTest` | 10.0 to 11.9 s on lane 2 at a load of 9 to 10 (10,937, 9,978, 11,883 and 11,006 ms), PHP's memory up 768 MB, 116.6 to 120.5 MB on disk; before, 47.6 to 58.4 s and up 1,361 to 1,400 MB | 12 s; memory up 787 MB (the sheet and the PNG writer's rows, D-3061) and no more than the 788 MB it asks, the same figure rounded up (D-3177); on lane 1 on 14 December at a load of 5 to 7, 9,328 ms and up 768.1 MB | 17 (17) | D-2683, D-3050, D-3060, D-3061, D-3177, D-3224 |
| The print job refusing GD in a 256 MB shop, either resolution | `GraphicPrintBenchmarkTest` | 1.8 to 4.2 ms | 10 ms | 15 (15) | D-2683 |
| The graphics' purge, 2,000 due, HPOS on | `GraphicPurgeBenchmarkTest` | 5.8 to 7.0 s, 34,017 to 34,023 queries | 15 s | 34,023 (34,030) | D-3056 |
| The graphics' purge, a page of 200 graphics each held by an order, half cancelled, HPOS on | `GraphicPurgeBenchmarkTest` | 31 to 33 ms, 18 queries, on lane 1 on 14 December at a load of 9 to 11; before PERF-7, 20 queries with the orders read again for what ended | the orders read once, by `held()` | 18 | D-3227 |

The print file's art is a 30-megapixel original (2,800 by 10,714 px) fitted to an 8.5 by 32.5 in deck, from a cold cache as the job's own request has it. From the release audit it is a photo, clouds of colour with grain in every pixel, where it was flat bands that deflate to tens of kilobytes: the file is tens of megabytes, as a shopper's photo makes it, and the time and the memory are what such a file costs (D-3050). How far PHP's memory rises while the file is made is asserted, from `memory_reset_peak_usage()` at the job's start.

### What the measures changed

- **ImageMagick's print file was held to PHP's memory** (D-2504): with its memory and memory-mapped files held to what a 256 MB shop leaves image work, its pixels went to its disk cache, and the 300 DPI file took 239.8 s and the 600 DPI file 304.2 s, past any request's 30 s. It now runs under its own limits, which the host's `policy.xml` sets (D-2686). A host whose policy holds ImageMagick's memory below what a 600 DPI file needs (Debian and Ubuntu ship 256 MiB) still spills to disk and is slow; 300 DPI, the default, fits.
- **GD in a 256 MB shop** has room for neither print file, and the job refuses before it draws, saying how much memory it needs (D-2504). A shop on GD that prints at 600 DPI needs about 2 GB for the job.
- **An upload's queries are counted from a site as activation leaves it** (D-2696): with the upkeep queued, so Action Scheduler's group for it is there. CI's new site, never activated, had the first upload make that group, 25 queries under Imagick, a row no shop's upload makes; the upload still queues the graphics' retention, and that is counted.
- **An upload's queries are counted on a shop in use** (D-2813): with its graphics' name key, which a bare install lacks and the first file stored makes (D-2807). That first upload writes the key and reads the autoloaded options again, two queries no later upload makes; a test of its own holds it to the budget and those two.
- **A placement's seven single reads** were `BuildState`'s, one for each part of the kit's build. The release audit's PERF-4 found the cost that a kit of seven parts hid: on 2,000 parts the state reads every slot's candidates, 53 to 81 ms a placement against the editor's 150 ms beat. A placement now reads the one deck (D-3055): 3 queries on the small kit, 1 in a drag on the large one.
- **A photo's print file was held three times in PHP** (PERF-1, PERF-2): ImageMagick's blob, the copy the profile was put into, and the copy handed to the file system, 103.5 MB above the job's start for a 34.5 MB file at 300 DPI, and the 600 DPI job ended at PHP's 256 MB. Flat bands, some kilobytes, showed none of it. ImageMagick now writes the file to the disk itself and the profile is put into it there, a megabyte at a time (D-3051): PHP's memory rises 1.1 to 1.2 MB, and the four files are the same bytes as before, by their SHA-256.
- **A photo's PNG is slow to deflate** (D-3053): at ImageMagick's own level the 600 DPI file took 66 s to write, 75.2 s in all, past the 30 s a job has. At the fastest level it takes 11.5 s to write and is a fifth larger, the same picture.
- **GD's print file was slow and large in PHP with a photo**, 8.7 s against 4 s at 300 DPI and 47.6 s against 12 s at 600 DPI on the loaded lane, PHP's memory up 454 MB and 1,361 MB. It deflated at level 6 into PHP's output buffer and held the file as a string, and drew with two flood fills and a second image the sheet's size. GD now writes the file to the disk itself at level 1, as ImageMagick does, under a `.part` name moved into place when whole (D-3060), and draws a graphic that is not turned straight onto a sheet made white by a rectangle (D-3061): the same pixels, by GD's decode and by ImageMagick's signature, in ten pairs of files. Neither budget was moved. What is left is GD's own work and the machine's: at 300 DPI, on a load of 9 to 10, decoding the original takes about 0.9 s, resampling it 1.0 s and the write 1.4 to 2.4 s, of which 1 to 2 s is wp-env's mount of the uploads folder from the Mac (the same write into the container's own `/tmp` took 1.4 to 1.9 s); at 600 DPI the write is 6 to 8 s of the 10 to 12. A filter of GD's own choice, Paeth or Sub, made no difference beyond the load's.
- **A file past ImageMagick's limits is refused before it is drawn** (PERF-3, D-3052): Debian 12's and Ubuntu 24.04's ImageMagick 6 holds an image to 16,000 pixels a side, and the 600 DPI sheet is 19,650 tall. The job says which limit and Site Health says the numbers. It is not timed: nothing is drawn.
- **A cart add with a graphic worked the build out three more times** (PERF-5, D-3054): 56 queries after a process's first add and 58 ms at the median, now 42 and about 40 ms. The first add, which pays WooCommerce's own first-time work, went from 71 to 57.
- **The benchmarks run with HPOS on** (D-3056), and the purge's 17 queries a graphic are WooCommerce's four reads of its orders' table for each post deleted. No other count moved.
- **Three single cold requests of the state route** are each the median of three (D-3057).

## v1.11.0

Milestone 21. One budget moved: the state route's query caps, tightened by the owner (D-3461). One was added: the first graphic placement with every cache empty (D-3462). Each measure below was taken on lane 1 on 14 December with `composer test:benchmark:integration`, at the load it names; the times are the machine's as much as the code's.

| What | Where | Measured | Budget | Queries (budget) | Decision |
| --- | --- | --- | --- | --- | --- |
| The state route on a kit whose seven slots each find parts, cold and warm | `StateRouteBenchmarkTest` | 38 queries cold and 14 warm at most, where it made 44 and 20: a build's state reads its slots' kept parts in one query. The cold p95 is the load's: 81.7 ms before the change at a load of 7 to 11, 68.0 ms with it at a load of 5 to 11 | p95 80 ms | 38 (40) cold, 14 (16) warm | D-3228, D-3461 |
| The first graphic placement with every cache empty, five runs, each after a flush | `GraphicPlacementBenchmarkTest` | 30 queries at most in each of three runs on lane 3, a median of 7.2 to 8.9 ms at a load of 10 to 13; the time is recorded, not held | recorded | 30 (32) | D-3462 |
| The graphics' purge, a page of 200 graphics each held by an order, half cancelled, HPOS on | `GraphicPurgeBenchmarkTest` | 31 to 33 ms, 18 queries, at a load of 9 to 11, where it made 20: the page's orders are read once, by `held()` | the orders read once | 18 | D-3227 |
| A print file from a photo, 300 DPI, GD with the memory it asks | `GraphicPrintBenchmarkTest` | 3,137 ms and PHP's memory up 240.9 MB at a load of 5 to 7; it asks 267 MB, where it asked 693 MB before | 4 s; memory up 266 MB and no more than it asks | 17 (17) | D-3177, D-3224 |
| A print file from a photo, 600 DPI, GD with the memory it asks | `GraphicPrintBenchmarkTest` | 9,328 ms and PHP's memory up 768.1 MB at a load of 5 to 7; it asks 788 MB, where it asked 1,998 MB before | 12 s; memory up 787 MB and no more than it asks | 17 (17) | D-3177, D-3224 |

- **GD's print job asks for what it uses** (D-3177, D-3224): an unturned graphic asks the measured bound, the original and the sheet or the sheet and the PNG writer's rows, where it asked for a turned graphic's four images.
- **A build's state reads the parts table once** (PERF-6, D-3228): seven reads became one on a kit whose seven slots find parts. Zach tightened the caps on 14 December from 45 cold and 20 warm to 40 and 16, the measured 38 and 14 with two queries of margin each (D-3461).
- **The first placement after a cache flush has its own cap** (ALL-L-3, #329, D-3462): the drag's placements were held to 3 queries each, but only after one that filled the caches. The cold first placement reads the kit, the deck and the graphic again, 30 queries, and is now held to 32.
- **The purge's page reads its orders once** (PERF-7, D-3227): two queries fewer a page of 200 held graphics.
- **The placement keeps a moved graphic covering the deck** (D-3172): a few sums more a placement, inside the placement route's p95 of 10 ms, which `GraphicPlacementBenchmarkTest` holds.

### The builder's files

`npm run budget` on 14 December 2026, after `npm run build` on m21-lane-t, whose assets are `m21-ux`'s at 692a5508. Sizes are Brotli 11 unless said (the 1.11.0 audit's P-1, D-3606):

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 15,082 B | 15,360 B |
| `build/builder/index.js` | 1,556 B | 15,360 B |
| `build/builder/graphic.js`, the editor | 2,286 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/style-index.css` and its RTL twin | 10,006 B each | 10,240 B |
| `build/builder/three.js`, gzip | 161,501 B (133,097 B with Brotli) | 204,800 B |
| `build/builder/three.js` with `build/builder/ar.js`, gzip | 174,596 B | 204,800 B |
| The admin's heaviest page as it loads (the Spec tables) | 136,851 B | 174,080 B |

The builder's script has 278 B left and the styles 234 B. The next milestone's changes to either must pay for what they add.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in run 49460120618 on 0a80685a, mobile profile, five runs each, medians (`tools/lhci-summary.php`). The SEO scores are from the Lighthouse leg run alone, run 49529764857 on de456dc5 (4c589190, lane V's tree, with `tools/lhci-summary.php` printing the SEO category, which it left out before; the 1.11.0 audit's NF-4, D-3643); that run's LCP, TBT and CLS were within 41 ms, 1 ms and 0.000 of these:

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,253 ms | 0 ms | 0.000 | 0.92 | LCP 2.5 s, TBT 200 ms, CLS 0.1, SEO 0.9 |
| A kit that opens in 3D, Kadence | 2,248 ms | 0 ms | 0.000 | 0.92 | The same |
| A build link's review, Kadence | 2,305 ms | 0 ms | 0.000 | 0.61 | The same; SEO not asserted, as the page says noindex (D-147) |
| The builder page, Twenty Twenty-Five | 2,375 ms | 0 ms | 0.012 | 0.92 | LCP, TBT and SEO the same; CLS a warning (D-165) |

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1 (`tools/object-cache.sh`), on lane 3 at 60df8732, 15 December 2026, at a load of 7 to 9 while other lanes ran. `StateRouteBenchmarkTest` ran twice, first without the cache and then with it, both with the time budget lifted for these runs alone, so every row ran, as in v1.7.0 (S14-7, O21). Each cell gives the p95 and the most queries:

| Request | Cold, no cache | Cold, Redis | Warm, no cache | Warm, Redis |
| --- | --- | --- | --- | --- |
| The step | 72.6 ms (38) | 112.5 ms (33) | 60.3 ms (14) | 64.3 ms (11) |
| A move | 76.7 ms | 104.3 ms | 64.3 ms | 67.6 ms |
| A search with a chip and a sort | 72.5 ms | 111.7 ms | 63.5 ms | 67.3 ms |
| The review with six slots picked and their swaps | 68.9 ms | 79.0 ms (34) | 59.9 ms (15) | 60.9 ms (11) |
| The trucks step with a truck picked and its swaps | 80.1 ms | 115.3 ms (34) | 67.7 ms | 69.2 ms |
| A move with the 3D view on | 78.0 ms | 121.2 ms | 63.5 ms | 68.1 ms |
| The wheels step with a pack of four listed wheels | 84.2 ms (43) | 152.6 ms (40) | 92.6 ms | 69.6 ms (10) |
| The deck step with the shopper's graphic placed | 104.1 ms (40) | 158.0 ms (36) | 82.8 ms (9) | 97.7 ms (5) |
| The first request after one part moves | 72.7 ms (38) | 98.0 ms (34) | | |

- **The cold rows are over the budget with Redis, as they have been since 0.9.0 (O21).** "Cold" empties the whole cache before each request. A Redis site meets that only after a flush, and each miss is then a round trip to Redis. Every warm row stays inside the 80 ms budget except the deck step with a graphic placed, which is 97.7 ms at this load against 82.8 ms without the cache. Redis saves queries on every row: 5 fewer cold and 3 or 4 fewer warm.
- The first request after two idle hours took 1,694 ms and 48 queries, against 707 ms and 46 without the cache. A request with nothing kept took 1,581 ms and 55 queries, against 713 ms and 50.
- **The first graphic placement with nothing kept asks two more queries under Redis, 27, and its cap now holds both measures** (D-3630). Without the cache it asks 25, and the 30 placements after it ask 1 each, as before. The two are WordPress's and WooCommerce's, not the plugin's: with a persistent cache, WP_Query fetches the graphic's post by its ID, apart from the query that found it, and WooCommerce works out its term counts from the terms' meta once the flush has emptied the transient that holds them. `StateRouteBenchmarkTest` allows those two under a persistent cache. `PlacementColdQueriesTest` runs in the integration suite, and so under Redis in CI's object-cache leg. It holds the plugin's own queries on that path to one count under both caches.
- **`GraphicPlacementBenchmarkTest` under Redis** (lane 2 at 36fb1911 with lane V's changes, 15 December 2026; the 1.11.0 audit's NF-5, D-3644): the first placement with every cache empty, on the cart's kit, asks 27 queries at most over five runs, median 14.0 ms, against 30 and 6.3 ms without the cache; a drag's placements ask 1 each, p95 4.8 ms, against 3 and 3.9 ms. Its cold cap is now held to each measure and two, 32 without a persistent cache and 29 with one, so three reads added on that path fail it under Redis too, where the one cap of 32 let them through.

## v1.12.0

Milestone 22. No budget moved. One leg was added: the benchmarks under Redis now run in CI on every push (`docs/reviews/M22.md`, item 11), in place of the hand-taken run of earlier releases. Every measure below is CI's, from the full run 50610127221 on 9380a28f5, whose tree is the release's code; a runner's times are scaled by its calibration (D-3778), and each leg's runner is named with its ratio.

### The deck step

At 500 candidates the deck step's own cost over the other steps was its boards, 14 to 17 ms at a runner scale of 1.6 to 1.8: WooCommerce built a product a deck to read each board's layer image. The boards now read it from each deck's kept card (D-3785). Its rows below are measured with that change.

### The builder's files

`npm run budget` in that run's standards job, after its build. Sizes are Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 15,153 B | 15,360 B |
| `build/builder/index.js` | 1,556 B | 15,360 B |
| `build/builder/graphic.js`, the editor | 2,265 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/style-index.css` | 10,173 B | 10,240 B |
| `build/builder/style-index-rtl.css` | 10,168 B | 10,240 B |
| `build/builder/three.js`, gzip | 161,501 B (133,097 B with Brotli) | 204,800 B |
| `build/admin/kit.js`, the heaviest admin script | 131,263 B | 174,080 B |

The builder's script has 207 B left and the styles 67 B. The styles grew by 167 B for the rail's fixed marks (D-3787), the first paint held until the builder is whole (D-3786) and the reflow at 200 % (D-3783). The next change to either must pay for what it adds.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in the same run, mobile profile, five runs each, medians (`tools/lhci-summary.php`):

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,241 ms | 0 ms | 0.000 | 0.92 | LCP 2.5 s, TBT 200 ms, CLS 0.1, SEO 0.9 |
| A kit that opens in 3D, Kadence | 2,230 ms | 0 ms | 0.000 | 0.92 | The same |
| A build link's review, Kadence | 2,463 ms | 7 ms | 0.000 | 0.61 | The same; SEO not asserted, as the page says noindex (D-147) |
| The builder page, Twenty Twenty-Five | 2,424 ms | 0 ms | 0.012 | 0.92 | LCP, TBT and SEO the same; CLS a warning (D-165) |

Holding the builder hidden until its end is read (D-3786) moved no median past its gate, but it costs Twenty Twenty-Five's page about 40 ms: its median LCP read 2,340 to 2,385 ms in the milestone's full runs before it and 2,363 to 2,431 ms in five after, about 70 ms from the gate. One run read 2,561 ms with a TBT of 97 ms where every other read 0 to 7, a loaded runner; its rerun read 2,431 ms (run 50623525862). A change that adds to that page's first paint must pay for it.

### The benchmarks at 2,000 parts

The leg without a persistent cache, on a runner at 1.5 times the calibration; the state route's 80 ms budget scaled with it. Each cell gives the p95 and the most queries:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 95.7 ms (35) | 78.9 ms (11) |
| A move | 90.7 ms (35) | 71.6 ms (11) |
| A search with a chip and a sort | 85.6 ms (35) | 73.3 ms (11) |
| The review with six slots picked and their swaps | 82.2 ms (39) | 69.5 ms (12) |
| The wheels step with a pack of four listed wheels | 121.6 ms (44) | 80.9 ms (11) |
| The deck step with the shopper's graphic placed | 114.7 ms (41) | 91.3 ms (9) |
| The first request after one part moves | 82.1 ms (35) | |

- The first request after two idle hours: 867.8 ms, 47 queries. With nothing kept: 828.1 ms, 51 queries.
- Adding a 7-part build to the cart by the Store API: p95 46.0 ms, 33 queries. The reindex of 2,000 parts: 1.12 s in 22 batches. The import of 1,800 parts: 19.26 s in 20 jobs.
- A print file at 300 DPI with GD and the memory it asks: 3,393 ms, PHP's memory up 241.0 MB; at 600 DPI, 9,952 ms and 768.0 MB.

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1 (`tools/object-cache.sh`), CI's leg on a runner at 1.2 times the calibration. "Cold" is a request that starts with its own memory empty and finds Redis as the last request left it; "emptied" flushes Redis first, which a site meets only after a flush (D-3745):

| Request | Cold, Redis | Warm, Redis | Emptied, Redis |
| --- | --- | --- | --- |
| The step | 67.6 ms (1) | 60.1 ms (1) | 99.8 ms (29) |
| A move | 73.3 ms (1) | 67.6 ms (1) | 98.7 ms (29) |
| A search with a chip and a sort | 75.0 ms (1) | 67.0 ms (1) | 105.0 ms (29) |
| The review with six slots picked and their swaps | 66.5 ms (3) | 63.9 ms (3) | 77.5 ms (40) |
| The wheels step with a pack of four listed wheels | 89.4 ms (1) | 76.2 ms (1) | 131.7 ms (41) |
| The deck step with the shopper's graphic placed | 113.2 ms (1) | 86.7 ms (1) | 154.1 ms (37) |
| The first request after one part moves | 93.6 ms (29) | | |

- Under Redis the plugin's own reads are a query or three; the rest of each request is WordPress's and WooCommerce's.
- The first request after two idle hours: 1,651.5 ms, 48 queries; with nothing kept, 1,682.6 ms, 47. Both are slower than without the cache, each miss a round trip to Redis, as at 1.11.0 (O21).
- The first graphic placement with every cache empty: median 18.6 ms, 27 queries at most, inside its cap of 32 (D-3630); a drag's placements 1 query each, p95 6.8 ms.

## v1.13.0

Milestone 23. Two budgets moved, each by Zach's call of 20 Dec with its decision: the builder's script to 15,584 B (D-3829) and its styles to 10,512 B (D-3805). Every measure below is CI's, from the full run 50983657307 on 7a4be9a28, whose tree is the release's code but for the deck-alone heading's focus (D-4056), a change to the builder's script whose sizes are read again on the release's tree below; a runner's times are scaled by its calibration (D-3778), and each leg's runner is named with its ratio.

### The builder's files

`npm run budget` in that run's standards job, after its build. Sizes are Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 14,994 B | 15,584 B |
| `build/builder/index.js` | 1,521 B | 15,360 B |
| `build/builder/graphic.js`, the editor | 3,752 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/qr-dialog.css` | 260 B | 10,240 B |
| `build/builder/style-index.css` | 10,473 B | 10,512 B |
| `build/builder/style-index-rtl.css` | 10,460 B | 10,512 B |
| `build/builder/three.js`, gzip | 163,130 B (134,324 B with Brotli) | 204,800 B |
| `build/admin/kit.js`, the heaviest admin script | 131,667 B | 174,080 B |

The builder's script and the editor's chunk read on the release's tree, after D-4056 (27 B each). The builder's script has 590 B left and the styles 39 B. Lane B's upload took the script to 15,425 B and the styles to 10,326 B (D-3827, D-3829), and lane A's press-time rules took the styles to 10,396 B on the merged tree (D-3805). Two moves gave some back: AR's opening went into the 3D view's chunk, 883 B off the script (D-3940), and the QR dialog's styles load with the 3D view, 92 B off the first paint's stylesheet into a file of their own (D-3979). The editor's chunk grew by 1,487 B for its handles and the artwork state, and stays in its own lazy chunk. The next change to the styles must pay for what it adds.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in the same run, mobile profile, five runs each, medians (`tools/lhci-summary.php`):

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,254 ms | 0 ms | 0.000 | 0.92 | LCP 2.5 s, TBT 200 ms, CLS 0.1, SEO 0.9 |
| A kit that opens in 3D, Kadence | 2,225 ms | 0 ms | 0.000 | 0.92 | The same |
| A build link's review, Kadence | 2,340 ms | 15 ms | 0.000 | 0.61 | The same; SEO not asserted, as the page says noindex (D-147) |
| The builder page, Twenty Twenty-Five | 2,410 ms | 0 ms | 0.012 | 0.92 | LCP, TBT and SEO the same; CLS a warning (D-165) |

A build link's review read 2,463 ms at 1.12.0, and 2,454 to 2,572 ms in wave 3's full runs before the stage was shown ahead of the rest of the builder (D-4050); it reads 2,340 ms here, 123 ms under 1.12.0's and 160 ms from the gate. D-4050's alternating pairs put the change at 89 ms on that page and no worse on Twenty Twenty-Five's, which reads 2,410 ms, 14 ms under 1.12.0's.

### The benchmarks at 2,000 parts

The leg without a persistent cache, on a runner at 1.5 times the calibration; the state route's 80 ms budget scaled with it. Each cell gives the p95 and the most queries:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 89.8 ms (35) | 73.3 ms (11) |
| A move | 93.3 ms (35) | 77.0 ms (11) |
| A search with a chip and a sort | 89.4 ms (35) | 68.2 ms (11) |
| The review with six slots picked and their swaps | 80.3 ms (39) | 68.4 ms (12) |
| The wheels step with a pack of four listed wheels | 93.8 ms (44) | 74.1 ms (11) |
| The deck step with the shopper's graphic placed | 121.6 ms (41) | 86.4 ms (9) |
| The first request after one part moves | 82.3 ms (35) | |

- The first request after two idle hours: 921.4 ms, 49 queries. With nothing kept: 925.2 ms, 54 queries.
- Adding a 7-part build to the cart by the Store API: p95 58.3 ms, 33 queries. The reindex of 2,000 parts: 1.44 s in 22 batches. The import of 1,800 parts: 23.14 s in 20 jobs.
- A print file at 300 DPI with GD and the memory it asks: 3,888 ms, PHP's memory up 241.1 MB; at 600 DPI, 11,572 ms and 768.0 MB.

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1 (`tools/object-cache.sh`), CI's leg on a runner at 1.8 times the calibration, against 1.2 at 1.12.0. "Cold" is a request that starts with its own memory empty and finds Redis as the last request left it; "emptied" flushes Redis first, which a site meets only after a flush (D-3745):

| Request | Cold, Redis | Warm, Redis | Emptied, Redis |
| --- | --- | --- | --- |
| The step | 93.5 ms (1) | 75.2 ms (1) | 124.5 ms (29) |
| A move | 100.1 ms (1) | 83.8 ms (1) | 130.3 ms (29) |
| A search with a chip and a sort | 91.2 ms (1) | 79.4 ms (1) | 128.3 ms (29) |
| The review with six slots picked and their swaps | 74.2 ms (3) | 71.8 ms (3) | 102.3 ms (40) |
| The wheels step with a pack of four listed wheels | 109.1 ms (1) | 93.7 ms (1) | 160.2 ms (41) |
| The deck step with the shopper's graphic placed | 127.6 ms (1) | 106.7 ms (1) | 175.9 ms (37) |
| The first request after one part moves | 114.0 ms (29) | | |

- Under Redis the plugin's own reads are a query or three; the rest of each request is WordPress's and WooCommerce's.
- The first request after two idle hours: 1,863.3 ms, 50 queries; with nothing kept, 2,003.0 ms, 50. Both are slower than without the cache, each miss a round trip to Redis, as at 1.11.0 (O21).
- The first graphic placement with every cache empty: median 16.8 ms, 27 queries at most, inside its cap of 29 under a persistent cache (D-3644); a drag's placements 1 query each, p95 6.7 ms.

## v1.14.0

Milestone 24. No budget moved at the release: the builder's styles were raised to 10,520 B twice, for #406's press-time rule (D-4093) and for the walkthrough's W3, the stage at 200 % text (D-4108), and are back at 10,512 B, the first raise not needed once two lanes merged (D-4105) and the second paid for by the release audit's dead rules (D-4121). The 3D chunk's, the editor's and the admin's lines stand as 1.13.0 left them. Every measure below is CI's, from the full run 52522982572 on c2ac5f5ba, green on its second attempt: the first attempt's leg with Redis stopped at its runner check, the runner at 2.9 times the calibration, over the 2.5 cap, and was run again (D-3778, D-3866). A runner's times are scaled by its calibration, and each leg's runner is named with its ratio. The last fix wave of the release audit lands after this run; where it changes a size or a time, its own CI run says so.

### The builder's files

`npm run budget` in that run's standards job, after its build. Sizes are Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 15,352 B | 15,584 B |
| `build/builder/index.js` | 1,521 B | 15,360 B |
| `build/builder/graphic.js`, the editor | 4,143 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/qr-dialog.css` | 260 B | 10,240 B |
| `build/builder/style-index.css` | 10,501 B | 10,512 B |
| `build/builder/style-index-rtl.css` | 10,498 B | 10,512 B |
| `build/builder/three.js`, gzip | 163,922 B (134,783 B with Brotli) | 204,800 B |
| `build/builder/three.js` with `ar.js`, gzip | 177,052 B | 204,800 B |
| `build/admin/kit.js`, the heaviest admin script | 132,095 B | 174,080 B |
| Spec tables, the heaviest admin page as it loads (`spec-tables.js` with `kit.js`) | 138,245 B | 174,080 B |

The builder's script grew by 358 B since 1.13.0 and has 232 B left; the styles have 11 B left, and the right-to-left styles 14 B. The editor's chunk grew by 391 B and has 977 B left, in its own lazy chunk; the heaviest admin script grew by 428 B. The Overview is server markup with no script, and adds nothing to the admin's budget (D-4065). The next change to the styles must pay for what it adds.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in the same run, mobile profile, five runs each, medians (`tools/lhci-summary.php`); Lighthouse's benchmarkIndex on the runner, the median of 20 runs, was 2,573, over the floor of 2,500 (D-4198):

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,251 ms | 1 ms | 0.000 | 0.92 | LCP 2.5 s, TBT 200 ms, CLS 0.1, SEO 0.9 |
| A kit that opens in 3D, Kadence | 2,252 ms | 0 ms | 0.000 | 0.92 | The same |
| A build link's review, Kadence | 2,311 ms | 37 ms | 0.000 | 0.61 | The same; SEO not asserted, as the page says noindex (D-147) |
| The builder page, Twenty Twenty-Five | 2,453 ms | 10 ms | 0.012 | 0.92 | LCP, TBT and SEO the same; CLS a warning (D-165) |

Against 1.13.0: the builder page and the 3D kit within 30 ms of theirs, a build link's review 29 ms faster, and Twenty Twenty-Five's 43 ms slower, 47 ms from the gate.

### The benchmarks at 2,000 parts

The leg without a persistent cache, on a runner at 1.7 times the calibration at its check; the state route's 80 ms budget scaled with each measure's own calibration, here 2.5, held to 200 ms. Each cell gives the p95 and the most queries:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 95.1 ms (35) | 76.9 ms (11) |
| A move | 100.9 ms (35) | 80.3 ms (11) |
| A search with a chip and a sort | 99.2 ms (35) | 77.3 ms (11) |
| The review with six slots picked and their swaps | 92.6 ms (39) | 80.1 ms (12) |
| The wheels step with a pack of four listed wheels | 106.9 ms (44) | 87.1 ms (11) |
| The deck step with the shopper's graphic placed | 121.5 ms (41) | 96.4 ms (8) |
| The first request after one part moves | 90.4 ms (35) | |

- The first request after two idle hours: 838.5 ms, 49 queries. With nothing kept: 834.6 ms, 54 queries.
- **The Overview** (D-4146), new: with HPOS, 1 order waiting p95 10 ms and 25 waiting p95 22 ms, 38 queries at most; with the posts table, 9 ms and 18 ms, 37 queries at most; held to 40 ms, scaled to 100 ms here.
- Adding a 7-part build to the cart by the Store API: p95 55.6 ms, 33 queries. The reindex of 2,000 parts: 1.82 s in 22 batches. The import of 1,800 parts: 27.79 s in 20 jobs.
- A print file at 300 DPI with GD and the memory it asks: 4,014 ms, PHP's memory up 241.0 MB; at 600 DPI, 11,937 ms and 768.0 MB.

The times run above 1.13.0's on a runner that was slower: the state route's measures here were scaled at 2.5 against 1.5 at 1.13.0, and the queries are the same.

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1 (`tools/object-cache.sh`), CI's leg on attempt 2, on a runner at 1.0 times the calibration at its check and 1.66 to 1.80 during the state route's measures, against 1.8 at 1.13.0. "Cold" is a request that starts with its own memory empty and finds Redis as the last request left it; "emptied" flushes Redis first, which a site meets only after a flush (D-3745):

| Request | Cold, Redis | Warm, Redis | Emptied, Redis |
| --- | --- | --- | --- |
| The step | 68.8 ms (1) | 63.4 ms (1) | 82.0 ms (29) |
| A move | 68.2 ms (1) | 64.6 ms (1) | 85.5 ms (29) |
| A search with a chip and a sort | 67.3 ms (1) | 63.9 ms (1) | 84.1 ms (29) |
| The review with six slots picked and their swaps | 65.8 ms (3) | 62.9 ms (3) | 77.7 ms (40) |
| The wheels step with a pack of four listed wheels | 75.2 ms (1) | 68.4 ms (1) | 118.5 ms (41) |
| The deck step with the shopper's graphic placed | 99.5 ms (1) | 90.5 ms (1) | 136.0 ms (37) |
| The first request after one part moves | 80.2 ms (29) | | |

- Under Redis the plugin's own reads are a query or three; the rest of each request is WordPress's and WooCommerce's. The emptied step counts 1,115 cache misses and 106 round trips: Redis Object Cache counts a batched read's missing key twice, so the emptied request is held by its round trips to Redis (D-4197).
- The first request after two idle hours: 1,490.5 ms, 50 queries; with nothing kept, 1,531.1 ms, 50. Both are slower than without the cache, each miss a round trip to Redis, as at 1.11.0 (O21).
- The Overview under Redis: with HPOS, p95 14 ms with 1 order waiting and 32 ms with 25, 37 queries at most; with the posts table, 15 ms and 37 ms, 36 at most.
- The first graphic placement with every cache empty: median 15.5 ms, 27 queries at most, inside its cap of 29 under a persistent cache (D-3644); a drag's placements 1 query each, p95 8.0 ms.

## v1.15.0

Milestone 25. The builder's script line moved twice: from 15,584 B to 15,620 B for #426's chart answer in view (D-4233), and to 15,640 B for the 1.15.0 audit's F-8, the editor's selector in one home (D-4269, Zach's call). The styles stay at 10,512 B, and the 3D chunk's, the editor's and the admin's lines stand as 1.14.0 left them. Fill to edges keeps the graphic's place with one more projection a framing, on the server (#423, D-4229), measured in the placement benchmark below. Every measure below is CI's, from the full run 52837836624 on 9873d9160, all 74 jobs green on its third attempt: the first two attempts' leg without a persistent cache stopped at its runner check, the runner at 3.3 and then 2.6 times the calibration, over the 2.5 cap, and was run again (D-3778, D-3866). A runner's times are scaled by its calibration, and each leg's runner is named with its ratio.

### The builder's files

`npm run budget` in that run's standards job, after its build. Sizes are Brotli 11 unless said:

| File | Result | Budget |
| --- | --- | --- |
| `build/builder/view.js`, the builder's script | 15,640 B | 15,640 B |
| `build/builder/index.js` | 1,521 B | 15,360 B |
| `build/builder/graphic.js`, the editor | 4,187 B | 5,120 B |
| `build/builder/qr.js` | 3,750 B | 15,360 B |
| `build/builder/qr-dialog.css` | 260 B | 10,240 B |
| `build/builder/style-index.css` | 10,506 B | 10,512 B |
| `build/builder/style-index-rtl.css` | 10,504 B | 10,512 B |
| `build/builder/three.js`, gzip | 163,914 B (134,745 B with Brotli) | 204,800 B |
| `build/builder/three.js` with `ar.js`, gzip | 177,044 B | 204,800 B |
| `build/admin/kit.js`, the heaviest admin script | 132,095 B | 174,080 B |
| Spec tables, the heaviest admin page as it loads (`spec-tables.js` with `kit.js`) | 138,245 B | 174,080 B |

The builder's script grew by 288 B since 1.14.0 and has nothing left: it sits on its line. The styles grew by 5 B and have 6 B left, the right-to-left styles by 6 B with 8 B left. The editor's chunk grew by 44 B and has 933 B left, in its own lazy chunk. The 3D chunk is 8 B smaller with gzip and 38 B smaller with Brotli, AR's with it 8 B smaller, and the admin's scripts are the same size as at 1.14.0. The next change to the builder's script or its styles must pay for what it adds.

### Lighthouse on the builder page

CI's Lighthouse job (newest) in the same run, mobile profile, five runs each, medians (`tools/lhci-summary.php`); Lighthouse's benchmarkIndex on the runner, the median of 20 runs, was 2,583, over the floor of 2,500 (D-4198):

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |
| The builder page, Kadence | 2,354 ms | 5 ms | 0.000 | 0.92 | LCP 2.5 s, TBT 200 ms, CLS 0.1, SEO 0.9 |
| A kit that opens in 3D, Kadence | 2,302 ms | 5 ms | 0.000 | 0.92 | The same |
| A build link's review, Kadence | 2,319 ms | 61 ms | 0.000 | 0.61 | The same; SEO not asserted, as the page says noindex (D-147) |
| The builder page, Twenty Twenty-Five | 2,457 ms | 26 ms | 0.012 | 0.92 | LCP, TBT and SEO the same; CLS a warning (D-165) |

Against 1.14.0: the builder page 103 ms slower, 146 ms from the gate; the 3D kit 50 ms slower; a build link's review 8 ms slower; Twenty Twenty-Five's 4 ms slower, 43 ms from the gate. Each page's TBT rose by 4 to 24 ms and stays under a third of its 200 ms gate; CLS and SEO are as they were.

### The benchmarks at 2,000 parts

The leg without a persistent cache, on a runner at 1.9 times the calibration at its check; the state route's 80 ms budget scaled with each measure's own calibration, here 2.1 to 2.5, held to 168.2 ms to 200 ms. Each cell gives the p95 and the most queries:

| Request | Cold | Warm |
| --- | --- | --- |
| The step | 93.8 ms (35) | 77.0 ms (11) |
| A move | 103.2 ms (35) | 80.2 ms (11) |
| A search with a chip and a sort | 101.3 ms (35) | 78.7 ms (11) |
| The review with six slots picked and their swaps | 92.4 ms (39) | 74.3 ms (12) |
| The wheels step with a pack of four listed wheels | 116.5 ms (44) | 87.3 ms (11) |
| The deck step with the shopper's graphic placed | 129.6 ms (41) | 102.9 ms (9) |
| The first request after one part moves | 101.5 ms (35) | |

- The first request after two idle hours: 1,017.2 ms, 49 queries. With nothing kept: 1,064.2 ms, 54 queries.
- **The placement** (#423's projection in framing): the first with every cache empty, five runs, median 11.2 ms, slowest 19.6 ms, 31 queries at most; on the kit of 2,000 parts, the first with nothing kept 16.5 ms and 26 queries, the 30 after it median 3.9 ms, slowest 4.2 ms, 1 query at most; 100 in a drag, p95 6.7 ms, median 6.3 ms, 3 queries at most, held to 10 ms, scaled to 21.0 ms here.
- The Overview: with HPOS, 1 order waiting p95 13 ms and 25 waiting p95 18 ms, 38 queries at most; with the posts table, 11 ms and 21 ms, 37 queries at most; held to 40 ms, scaled to 100 ms here.
- Adding a 7-part build to the cart by the Store API: p95 73.1 ms, 33 queries. The reindex of 2,000 parts: 1.72 s in 22 batches. The import of 1,800 parts: 26.72 s in 20 jobs.
- A print file at 300 DPI with GD and the memory it asks: 4,478 ms, PHP's memory up 241.0 MB; at 600 DPI, 13,392 ms and 768.0 MB.

Against 1.14.0 the step, a move, a search and the review are within 3 ms cold; the wheels step's cold request is 9.6 ms slower and the deck step's 8.1 ms, and the deck step's warm request asks 9 queries where it asked 8. The first requests after two idle hours and with nothing kept are 179 ms and 230 ms slower, with the same queries, on a runner at 1.9 times the calibration against 1.7.

### With Redis

Redis 8.10 with Redis Object Cache 3.0.1 (`tools/object-cache.sh`), CI's leg on the third attempt, on a runner at 1.7 times the calibration at its check and 2.5 to 3.2 during the state route's measures, each budget scaled at 2.5 there, against 1.66 to 1.80 at 1.14.0. "Cold" is a request that starts with its own memory empty and finds Redis as the last request left it; "emptied" flushes Redis first, which a site meets only after a flush (D-3745):

| Request | Cold, Redis | Warm, Redis | Emptied, Redis |
| --- | --- | --- | --- |
| The step | 86.3 ms (1) | 80.9 ms (1) | 102.8 ms (29) |
| A move | 82.8 ms (1) | 81.5 ms (1) | 104.3 ms (29) |
| A search with a chip and a sort | 80.8 ms (1) | 84.0 ms (1) | 103.8 ms (29) |
| The review with six slots picked and their swaps | 77.7 ms (3) | 76.8 ms (3) | 108.9 ms (40) |
| The wheels step with a pack of four listed wheels | 96.3 ms (1) | 90.7 ms (1) | 158.6 ms (41) |
| The deck step with the shopper's graphic placed | 130.5 ms (1) | 118.5 ms (1) | 174.3 ms (37) |
| The first request after one part moves | 101.5 ms (29) | | |

- Under Redis the plugin's own reads are a query or three; the rest of each request is WordPress's and WooCommerce's. The emptied step counts 1,115 cache misses and 106 round trips, as at 1.14.0 (D-4197).
- The first request after two idle hours: 1,914.1 ms, 50 queries; with nothing kept, 1,951.7 ms, 50. Both are slower than without the cache, each miss a round trip to Redis, as at 1.11.0 (O21).
- The Overview under Redis: with HPOS, p95 20 ms with 1 order waiting and 35 ms with 25, 37 queries at most; with the posts table, 18 ms and 41 ms, 36 at most.
- The first graphic placement with every cache empty: median 21.0 ms, slowest 24.3 ms, 27 queries at most, inside its cap of 29 under a persistent cache (D-3644); a drag's placements 1 query each, p95 13.7 ms, median 8.9 ms.

Every time under Redis runs above 1.14.0's, on a runner between 2.5 and 3.2 times the calibration during the state route against 1.66 to 1.80 then; the queries are the same.

## v1.16.0

Milestone 26. The release's measurements are taken at its audit and written here then; none is taken yet. #442 removes the deck-alone screen's second deck and two of its three boxes, so the builder's script and styles are expected to shrink.

### The builder's files

`npm run budget` is run at the release audit, on the release's tree, and its sizes written here then.

### Lighthouse on the builder page

CI's Lighthouse job on the release's tree, its medians written here at the release audit, with each page's SEO score:

| Page | LCP | TBT | CLS | SEO | Held to |
| --- | --- | --- | --- | --- | --- |

### With Redis

Taken at the release audit, by the CI leg under Redis.
