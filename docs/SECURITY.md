# Security checklist

Walked before each tag by someone other than the author of the milestone. OWASP's top ten mapped to a WordPress plugin, plus the spec's own rules. Each line is marked with the tag it was walked for and a word on how.

## Contents

- [Rules the code is held to (spec: Security, performance and compatibility)](#rules-the-code-is-held-to-spec-security-performance-and-compatibility)
- [The repository (from 18 November 2026, D-237)](#the-repository-from-18-november-2026-d-237)
- [Walk, per tag](#walk-per-tag)
  - [A01: Broken access control](#a01-broken-access-control)
  - [A02: Cryptographic failures](#a02-cryptographic-failures)
  - [A03: Injection](#a03-injection)
  - [A04: Insecure design](#a04-insecure-design)
  - [A05: Security misconfiguration](#a05-security-misconfiguration)
  - [A06: Vulnerable components](#a06-vulnerable-components)
  - [A07: Identification and authentication failures](#a07-identification-and-authentication-failures)
  - [A08: Software and data integrity failures](#a08-software-and-data-integrity-failures)
  - [A09: Logging and monitoring failures](#a09-logging-and-monitoring-failures)
  - [A10: Server-side request forgery](#a10-server-side-request-forgery)

## Rules the code is held to (spec: Security, performance and compatibility)

1. **Nothing from the browser is trusted.** A build link, a preset or a form carries IDs only; each is checked on every use, and prices are always the server's.
2. **The state route is public and read-only:** a GET with an explicit `permission_callback`, a schema for its arguments, a rate limit per address and `Cache-Control: no-store`. It shows only what the shop shows. Its `Server-Timing` header (1.1.0, D-304) goes only to a signed-in user who can manage WooCommerce.
3. **Every admin action checks a capability and a nonce.** Input is sanitised where it arrives and output is escaped where it is printed.
4. **SQL only in `src/Repository/` and `src/Install/`, always prepared.** Products and orders only through WooCommerce's CRUD. CI: PHPCS `WordPress.DB`, PHPStan and `tools/gates.sh` (gates 1 and 1b).
5. **No user data is unserialised and no PHP object is stored.** `unserialize`, `eval`, `extract` and the shell functions are banned (gate 2).
6. **No outbound request but the update manifest and the release it names** (gate 5). The updater reads only the agency's manifest, over HTTPS with no redirect followed, takes a package only from this plugin's own releases in the agency's releases repository, and checks the zip's SHA-256 before WordPress installs it.
7. Saved builds are read and changed only by the customer who owns them, checked on every request.
8. Generated files are made only for builds that pass validation, from a capped queue, and named by a hash, never by anything a visitor sends.
9. Logs hold part, kit and order IDs, never names, emails or addresses.
10. **Supply chain:**
    - both lock files committed,
    - `composer audit` passing, `npm audit` passing on what the zip ships (D-044),
    - a secrets scan on every push,
    - every GitHub Action pinned to a commit SHA,
    - a CycloneDX SBOM with each release,
    - the zip's SLSA build provenance signed on a runner with no secret and nothing of the toolchain (`gh attestation verify <zip> --repo zachatkinson/creative-skateboard-builder`, from 1.1.0; D-299),
    - the workflows linted by actionlint and zizmor on every push,
    - and the release's token never on a runner that installs or runs the toolchain (D-043, gate 9).
11. Uninstall removes everything the plugin made and keeps the shop's order records.

## The repository (from 18 November 2026, D-237)

The repository is public. These hold what reaches `main` and what a release publishes; each is a GitHub setting, read back with `gh api` when a release is walked.

- **Who can write:** Zach alone. Anyone else can fork and open a pull request, and a pull request from outside runs no workflow until Zach approves it (`fork-pr-contributor-approval`: all external contributors).
- **`main`** (ruleset "main"), with no one able to bypass it, Zach and Claude Code included:
  - no force-push and no deletion;
  - every change through a pull request, merged as a merge commit;
  - the CI jobs green before the merge, by their exact names: the seven of 18 November, and from D-258 the five `Browser (…)` jobs beside the newest leg;
  - review threads resolved.
- **Release tags** (ruleset "release tags", `refs/tags/v*`): a tag can be created, never moved or deleted, so a version always names the code `release.yml` published.
- **Secrets:** GitHub's secret scanning and push protection on; gitleaks in CI on every change; the full history scanned clean before the repository went public (gitleaks 8.30.1, every branch).
- **Actions:**
  - only GitHub's own and three named actions (`gitleaks/gitleaks-action`, `ramsey/composer-install`, `shivammathur/setup-php`) may run, each pinned to a full commit SHA;
  - workflows read by default, and can't approve pull requests.
- **Reporting:** private vulnerability reporting on, so a hole is reported without a public issue.

## Walk, per tag

"n/a" means the thing the check is about does not exist yet. The walk for a tag is done by a reviewer, not by the milestone's author; each tag's line is the author's own notes for that reviewer.

### A01: Broken access control

**Check:** Every admin action, AJAX handler and REST route has a capability check; REST routes have a `permission_callback`; saved builds check their owner.

- **v0.1.0:** n/a: no handler, route or screen yet. Inline migrations run only for `manage_woocommerce` on an admin page (`Hooks\InstallHooks::inlineAllowed()`, tested).
- **v0.2.0:** n/a still: no handler, route or screen. The domain has no notion of a user.
- **v0.3.0:** Every form checks its capability and the tab's nonce before it reads anything else: `manage_woocommerce` for the settings, the charts, Import and export and the Catalogue check with its "Read every part again"; `edit_products` for the Part specs panel, behind WooCommerce's own meta-box nonce. Each has a test as a user without the capability and one without the nonce. The ability's `permission_callback` is `manage_woocommerce`, and it is read-only over REST (`AbilityTest`). The one REST route, `cbuild/v1/site-health/catalogue-check`, takes `GET` alone, changes nothing, and its `permission_callback` is `view_site_health_checks`, as WordPress's own Site Health routes: a visitor gets 401 and a shop manager 403 (`SiteHealthTest`, broken on purpose). An import is confirmed only by the user who sent the file. WP-CLI is the server's own.
- **v0.4.0:** The state route is public on purpose, with an explicit `permission_callback`, and answers only for a kit a visitor may see: a draft, a private kit or one behind a password is the same 404 as no kit (`StateRouteTest`). The two build abilities answer to a signed-in user alone; an open callback was found by the audit and closed (D-118, `BuildAbilitiesTest::test_a_visitor_who_is_not_signed_in_runs_neither`). The Build tab's save checks `manage_woocommerce` itself, under WooCommerce's own nonce for the product screen (`BuildTabTest`, the capability case; there is no case without the nonce, since the nonce is WooCommerce's, as on the Part specs panel). The five new settings save with `manage_woocommerce` and the `woocommerce-settings` nonce. No saved build yet.
- **v0.5.0:** No route, handler or screen is added: a build reaches the cart by WooCommerce's own Store API and add-to-cart form. A kit is bought only with a build judged in the same request; added bare, by any route, it is refused (`CartAddTest`). Order again is WooCommerce's, which checks the order is the customer's. The two build abilities still answer to a signed-in user alone.
- **v0.6.0:** The builder adds no admin action and no route of its own: the state route of 0.4.0 answers a build link too, and a kit that is a draft, private or password-protected answers 404 and renders no builder, on its page or in a block (D-144, `BuilderPageTest`). Edit build's `cbuild[_replace]` only ever names a line in the shopper's own session cart, read on the server, and the quantity is the cart's, never the link's (D-157, `CartAddTest`).
- **v0.7.0:** The Layer image field saves only for `edit_products`, under WooCommerce's own save nonce, on a product and on each variation (`PartSpecsPanel::saveProduct()`, `::saveVariation()`; `LayerImageFieldTest::test_who_cannot_edit_products_saves_no_layer_image`). The kit's Picture section saves with the Build tab's existing check. No new route: the state route's answer to a ready review asks for a picture job, which a page's asks may hold 10 of the queue's 50 places for (D-205).
- **v0.8.0:** Saved builds: every read and change is by the signed-in user's ID and the build's UUID together, so another customer's UUID or a guessed one finds nothing (`SavedBuildRepositoryTest`, `SavedBuildsPageTest::test_another_customer_cannot_rename_or_delete_a_build_by_its_uuid_or_a_guessed_one`); `cbuild_saved` is honoured on its owner's page alone. The workshop's screens check `edit_shop_orders`: the Build box, the column and the bulk action are offered only to it, and the ticket refuses anyone else with a 403 before it reads an order (`WorkshopTest`). The audit found the ticket printed any order to that capability; it now asks per order as WooCommerce does, the order type's `edit_post` or `manage_woocommerce` (`WorkshopTest::test_the_ticket_prints_no_order_its_user_could_not_open`, D-222). The privacy exporter and eraser are WordPress's own tools, for who may use them.
- **v0.9.0:** Undo on My builds checks a nonce per deleted build's UUID and user before anything is read, and puts back only the build the customer's own session kept, under the same user (`SavedBuildHooks::restore()`); another customer's form, a form with no nonce and a form sent twice change nothing (`SavedBuildsPageTest::test_a_deleted_build_comes_back_with_undo_as_it_was_once_and_by_its_own_nonce`). Every saved-build statement is scoped by user and UUID (`SavedBuildRepository`; `…test_another_customer_cannot_rename_or_delete_a_build_by_its_uuid_or_a_guessed_one`). The network file is written only for `manage_network_plugins`, never under `wp_doing_ajax()` (`InstallHooksTest::test_the_network_file_is_written_only_for_a_network_admin_off_ajax_and_not_for_line_endings`, multisite leg, D-226). The ticket asks per order (`WorkshopTest::test_the_ticket_prints_no_order_its_user_could_not_open`). The state route stays public and read-only. Walked by a fresh reviewer on 18 November 2026; its two Undo findings are fixed (D-231).
- **v1.1.0:** No route, handler, screen or state-changing request is added: the diff since v1.0.0 adds no `register_rest_route`, `admin_post_` or `wp_ajax_`. The state route stays public and read-only. Its new fields are the shop's own catalogue: `presets[].at`, the place a `cbuild[preset]` link already names, and `presets[].shown`, a boolean (`Front/StateAnswer.php:411` to `:414`); `options[].board`, the deck drawn by the server (`:313`, `StateAnswer::boards()` at `:478` to `:497`); `picture.items[].large`, a product photo. With Show ready builds off, the route still lists each ready build with `shown` false: the shop's own picks, which 1.0.x listed the same (D-336). `Server-Timing` is set only on a `WP_REST_Response`, never an error, and only for `current_user_can( 'manage_woocommerce' )` (`Rest/StateRoute.php:238` to `:242`); a visitor, a customer and an error get none (`StateRouteTest::test_a_shop_manager_is_told_the_routes_time_and_queries_and_no_one_else_is`). Motion and Show ready builds save with the Build tab's `manage_woocommerce` check (`Admin/BuildTab.php:198`); the Layer image field still saves only for `edit_products` (`Admin/PartSpecsPanel.php:250`, `:276`). Doubt, not a hole: the store's request sends no REST nonce (`assets/src/builder/navigate.ts:251` to `:257`), so WordPress answers it as signed out (`wp-includes/rest-api.php:1159` to `:1161`) and a manager sees the header only on a request made with a REST nonce or an application password, not in the builder's own requests as D-304 says.
- **v1.2.0:** No route, handler or `admin_post_`/`wp_ajax_` is added. The Build tab's Builder page, start button and width guide save with the tab's existing `manage_woocommerce` check and WooCommerce's product nonce; Not offered in the builder saves on a product's or a variation's Part specs for `edit_products` alone. The Builder page is held to the pages offered and checked again on each use (published, public, no password, holding the kit's block), and `cbuild_builder_url`'s answer goes through `wp_validate_redirect()` (`Front/BuilderAddress.php`, `BuilderAddressTest`).
- **v1.3.0:** No route, handler or `admin_post_`/`wp_ajax_` is added. My builds' compare is a GET on My builds' own endpoint: it reads `saved->of( get_current_user_id() )` and keeps only the UUIDs asked for that are among them, so another customer's build is never shown (`SavedBuildHooks.php:266`, `CompareBuildsTest::test_another_customers_builds_are_never_compared`). A part's rank saves on its Part specs for `edit_products` alone, under WooCommerce's nonce (`PartRankTest::test_who_cannot_edit_products_saves_no_rank`). Help me choose is a GET form and a swap is a link; both lead to a build checked as any pick. The state route stays public and read-only.
- **v1.4.0:** No route, handler or `admin_post_`/`wp_ajax_` is added: the diff since v1.3.0 adds no `register_rest_route`, `admin_post_` or `wp_ajax_` to `src/`. The 3D view rides on the state route, which stays public and read-only. Its `view.scene` is measured on the server from the picks' IDs, checked as any pick, and the parts' own specs (D-470, `Front/SceneView.php`); `view.scene` and `view.three` are the only public keys under `view` (D-487). The delivery filters' new `replace` names only a kit line of the visitor's own session: `_replace` is read as an identifier, `[a-f0-9-]{1,64}` (`Front/BuildLink.php:151`), matched against the kit lines of that session's cart alone (`Front/Delivery.php:127`), given to the filters and never put in the answer (D-488; `DeliveryTest::test_both_filters_are_given_the_cart_key_of_the_kit_line_an_edit_build_would_replace`, with a cart key, a part's line and another shopper's session among its cases, each giving ''). The two new switches save on the Build tab, for `manage_woocommerce` alone (`Admin/BuildTab.php:263`).

### A02: Cryptographic failures

**Check:** No secret is stored or logged. Hashes that guard something use SHA-256 or better.

- **v0.1.0:** The updater compares the zip's SHA-256 with `hash_equals()`; a mismatch deletes the download and refuses it (tested). No secret exists.
- **v0.2.0:** Unchanged. The domain holds no secret and makes no hash.
- **v0.3.0:** Unchanged. No secret is stored. The import's token names the import in hand and guards nothing by itself: the capability, the nonce and the sender's ID do.
- **v0.4.0:** The rate limit keeps a count under 40 characters of an HMAC-SHA256 of the address and the minute, keyed with `wp_salt()`; the address is stored and logged nowhere (`StateRouteTest::test_nothing_kept_for_the_limit_names_an_address`, `CacheTallyTest`). No secret is stored.
- **v0.5.0:** Unchanged. A build's identifier is a UUID that names it and guards nothing. The state route reads WooCommerce's session cookie through WooCommerce, which verifies it.
- **v0.6.0:** No secret is added. The rate limit's HMAC is 0.4.0's.
- **v0.7.0:** Unchanged. Composed pictures and renditions are named by SHA-256 of what is drawn (`Composition::name()`, `WpLayerRenditions::stem()`); the names guard nothing and hold nothing secret.
- **v0.8.0:** Nothing new is stored that guards anything. A saved build's UUID is a v4 UUID from WordPress, and is never the only check (A01).
- **v0.9.0:** No secret added. The rate limit's HMAC-SHA256 keyed with `wp_salt()` is unchanged (`StateRouteTest::test_nothing_kept_for_the_limit_names_an_address`). Picture names are SHA-256. The updater compares with `hash_equals()` (`UpdaterTest`).
- **v1.1.0:** No secret is added. The header carries a time and a count, never a path, a query or a key. Composed pictures are still named by SHA-256 of what is drawn; a blurred layer adds the word `blurred` to its line (`Domain/Picture/Composition.php:101` to `:114`, `CompositionTest::test_a_blurred_layer_is_marked_on_its_placement_and_in_the_name_and_nothing_else_changes`). The name guards nothing. The rate limit's HMAC is unchanged.
- **v1.2.0:** No secret is added, and no hash changes.
- **v1.3.0:** No secret is added, and no hash changes. The integration variants' test plugins are pinned to their release zips' SHA-256 (D-428); they never ship.
- **v1.4.0:** No secret is added, and no hash changes. The page's test probe, which reads the view's frames and camera, is on only where the page's root element has `data-cbuild-probe`, which no shop's page carries (D-492, `assets/src/builder/three/index.ts:106`).

### A03: Injection

**Check:** SQL prepared; output escaped; no shell, `eval` or `unserialize`.

- **v0.1.0:** Every statement in `Repository\MigrationRepository`, `Install\Schema` and `Install\Uninstaller` goes through `$wpdb->prepare()` with `%i` for identifiers. Gates 1, 1b, 1c and 2 pass, and each was broken on purpose to see it fail (`docs/reviews/M1.md`, Deliberate breaks).
- **v0.2.0:** The domain has no SQL, output, shell, `eval` or `unserialize` (gates 1, 2 and 6). Every text a kit document carries is bounded in length and an attribute's taxonomy is held to its form (`Kit\Fields`, `Kit\SlotSources`), with a refusal test for each.
- **v0.3.0:** `Repository\SpecIndexRepository` prepares every statement, with `%i` for the table. Every value a file, a chart or a field holds is escaped where it is printed (`ImportScreenTest::test_what_a_file_says_is_escaped_where_it_is_shown`, the check's `<b>` case). An exported cell that starts a formula is written so a spreadsheet cannot run it (`CsvTest`). The product screen's script is a built file that reads only the address's fragment, holds no data and builds no markup (D-086).
- **v0.4.0:** The one new repository, `Repository\PartFactsRepository`, prepares every statement with `%i` for the table; a row's attributes and specs are JSON, never serialised PHP. The route's arguments have a schema with `maxProperties`, `patternProperties` and `additionalProperties: false`, and 14 refusal cases are tested. The Build tab's and the settings' templates escape every value. Gates 1, 1b, 1c and 2 pass.
- **v0.5.0:** No SQL is added. A build on an order is written through the order item's CRUD. Each notice and Store API message is escaped where it is made, and a slot's label is escaped in an order item's name. The snapshot is validated against `schema/order-snapshot.json` in `OrderTest`.
- **v0.6.0:** Every text the builder shows goes through the Interactivity API's directives, which escape it; markup answered by every text filter and set as a part's name is printed as text (`BuilderPageTest::test_markup_in_every_text_the_builder_shows_is_printed_as_text`). Gate 14 refuses markup built in the builder's script and gate 15 words in it. A build link's IDs are read as integers and checked each time (D-142).
- **v0.7.0:** The one new statement, `ProductMetaRepository`'s batched read of the parts' meta, is prepared with `%i` and `%d`. The share card's tags are escaped as a URL or an attribute (`ShareHooks::tags()`), and the cart's picture with `esc_url()` and `esc_attr()`. No shell. A layer image is opened from its attachment's file, its type checked first for GD; Imagick names no format (auditor minor 9, listed).
- **v0.8.0:** The builds table's statements are in `Repository\SavedBuildRepository` alone, each prepared, with `%i` for the table; the network's must-use file prepares its two statements and takes table names only from `information_schema` matched against the prefix. The workshop reads orders through WooCommerce's CRUD. Every value printed on My builds, the box, the ticket and the emails is escaped where it is printed; plain-text emails are written through `wp_kses()` with nothing allowed.
- **v0.9.0:** No new SQL. The Undo form escapes its three values (`templates/account/my-builds.php`). The order picture's alt is `esc_attr__()`; plain-text emails go through `wp_kses()` with no tags. PHPCS at zero and gates 1, 1b, 1c and 2 clean on 18 November 2026.
- **v1.1.0:** No SQL is added: `src/Repository/` and `src/Install/` are unchanged since v1.0.0. The header is a `sprintf()` of a float and an integer (`StateRoute.php:241`). `cbuild_composed_layer`'s answer is held to a list: `WpComposedLayers::answer()` passes on a string alone (`Adapter/WpComposedLayers.php:51` to `:53`), and `ComposedPictures::answer()` keeps `blurred` or `left_out` and draws anything else as it is (`Service/ComposedPictures.php:522` to `:525`; `ComposedPicturesTest`, an answer of `junk`). `motion` is read as one of `KitLayout::MOTIONS` and `show_presets` as a flag (`Domain/Kit/KitLayout.php:71` to `:72`). No `echo` added under `templates/` is left unescaped; the new markup is bound through the Interactivity API's directives.
- **v1.2.0:** One read is added, in `Repository/ProductMetaRepository.php`: two indexed selects under `UNION`, through `$wpdb->prepare()` with `%i` for the table and the IDs cast to integers. The width guide's rows and the Builder page are sanitised as text and an ID; output is escaped.
- **v1.3.0:** No statement is added. `PartFactsRepository` keeps a part's rank under `_rank` in the specs it already writes as JSON, through the same prepared insert, and reads it back only if it matches `PartRank::PATTERN`, nine digits at most (D-434). `cbuild[_guide][…]` is read as a choice from a list or a whole amount (`Front/GuideAnswers.php`), `_undo` and `cbuild_compare[]` as IDs and UUIDs. Every echo in the new templates is escaped (the auditor's read of `templates/account/compare.php` and `templates/builder/guide.php`).
- **v1.4.0:** No statement is added: the diff since v1.3.0 adds no `$wpdb` call to `src/` and changes nothing in `src/Repository/` or `src/Install/`. The five new specs go through the paths every spec key does, the same prepared writes of the specs index and the parts table (D-472; `ImportScreenTest::test_the_3d_views_specs_are_imported_and_read_back_from_the_index`). A hostile deck's sizes are held by the domain: a concave to a quarter of the width, a kick to 45°, a nose and tail to what the length leaves (`StateRouteTest::test_the_view_carries_the_scene_only_where_the_kits_3d_view_is_on_and_a_hostile_deck_is_held_to_its_limits`). Every echo in `templates/builder/three.php` and `three-open.php` is escaped; the scene reaches the page as the Interactivity API's state, as JSON.

### A04: Insecure design

**Check:** The browser never decides fit or price.

- **v0.1.0:** n/a: no fit engine or price yet.
- **v0.2.0:** The engine is built and is the only place fit is decided: `Fit\BuildValidator` asks `Fit\FitEngine` about a whole build and refuses a pick that is not among its slot's server-found ids, a slot the kit lacks and a required slot left empty. `Pricing\Pricer` takes prices from the parts passed in, never from a pick. A seeded run holds that the validator passes every build made by picking only offered options. No edge calls it yet, so the browser's side is milestone 4's and 5's to walk.
- **v0.3.0:** Unchanged in the engine. The index is written only by the server from the shop's own products; an import writes nothing until it is confirmed.
- **v0.4.0:** The state route decides fit and price on the server from IDs alone: a pick is looked up among its slot's own parts, and one that is not there is refused and says nothing of the product it names (`BuildStateTest`, `StateRouteTest`). The abilities ask the same service. The route is counted before anything is read: the setting's limit a minute for each address, then 429 with `Retry-After`. Known and for Zach: prices on the route are for the shop's base address where tax depends on the shopper's (the audit's should-fix 5), and what the route offers can be up to two hours old where a change fires no WooCommerce hook (D-116); the cart reads WooCommerce itself from milestone 5 (issue #26).
- **v0.5.0:** The cart takes IDs alone. A part's price, its quantity, which lines belong to a build and the kit's fee are each the server's: a price or a child line sent by the browser is not read, and a build is judged again at the add, at each cart check and at the checkout (`CartAddTest`, `CartLinesTest`, `CartInvariantTest`, `CartPriceTest`). The auditor looked for a route that takes a price, a child line or a bare kit and found none.
- **v0.6.0:** The store draws the server's view and decides nothing: a pick sends IDs, the route answers fit and price, and a failed answer sends the form to the server (`builder.spec`, the route forced to fail through to the cart). Add to cart sends picks and assembly; WooCommerce's cart prices them (0.5.0). The view's fields the script reads are typed from the schema (S9).
- **v0.7.0:** A picture is drawn only for a build that passes validation, in the job, from the build's IDs alone, checked again there. The browser sends no layer, file name or size: names are hashes of what the server drew.
- **v0.8.0:** A saved build keeps IDs alone, and is checked and priced again by the builder's own service each time it is listed or opened; prices and fit are never stored with it. The order's mismatch is worked out on the server from its lines and the snapshot each time it is shown (`Service\OrderReading`, mutated). The ticket takes order IDs alone.
- **v0.9.0:** Undo sends a UUID alone; the build put back is the server's own copy, never the browser's picks (D-231), and Open checks it again as any saved build. Nothing priced is stored. The bar's estimate is the server's view field (`BuilderTest::test_the_phone_bar_gives_the_estimate_under_its_amount_while_one_is_given`).
- **v1.1.0:** The browser still decides nothing. A deck card's preload is the server's own drawing of the deck, and the store only fetches the addresses the view sent (`assets/src/builder/view.ts:860` to `:870`). Next's `ready` and `missing` are the server's rule, the one `Builder::show()` stops a step on (D-310); the dim is the script's alone, and without it the server answers as before. A ready build not shown is left off the page alone (`BuilderView::presets()`), and a `cbuild[preset]` link is checked as any pick (D-315). The Mini-Cart's undrawn picture asks the queue once a picture name a request (`ComposedPictures::wanted()`, `Service/ComposedPictures.php:300` to `:312`), still capped at 10 of the queue's 50 places for a page (`:125`, `:134`, `ask()` at `:187` to `:200`), from the cart line's own build (`Cart/ThumbnailHooks.php:146` to `:154`; `CartPictureTest::test_a_mini_cart_asks_the_queue_once_a_picture_and_each_later_call_costs_the_same`).
- **v1.2.0:** The browser still decides nothing. A part kept out of the builder is kept out by the server (`NotOffered::keptOut()`), on the state route, the cart's check and My builds alike; a part kept out after it was carted or saved is named on the next check.
- **v1.3.0:** The browser still decides nothing. The ready builds and the swaps are worked out on the server by the one fit engine and the cart's prices (`Domain/Fit/Swapper.php`, `Domain/Guide/ReadyBuilds.php`). A swap is a link to the build with the swap in place, checked again as any pick when it is followed, so a part that sold out in between is named and the build is not ready (`65c94bf`).
- **v1.4.0:** The browser still decides nothing. The scene is the domain's, in whole micrometres and tenths of a degree (`Domain/Scene/Scene.php`, D-470), and from D-508 it gives each truck's axle centre, so the view measures nothing of its own. `cbuild_scene` answers after the domain, and an answer that is no array with a `deck` is passed over and the domain's scene kept (`Front/SceneView.php:111` and `:112`); the state route's test holds that with a filter answering a string. Past that check a plugin's answer is trusted as the site's own code is: the browser loads no texture on another origin, whatever a plugin puts there (`own()`, `assets/src/builder/three/index.ts:39`, D-496), and a part with no texture is drawn in its colour. **v1.5.0:** another origin's texture is asked for as a CORS request with no credentials, and only an `http:` or `https:` address (`source()`, D-592). WebGL reads no image its host has not allowed, so a refusal leaves the part's colour and nothing is tainted.

### A05: Security misconfiguration

**Check:** Every PHP file exits without `ABSPATH`; no debug output; no directory of the plugin's is written to.

- **v0.1.0:** Every file in `src/` has the guard; `var_dump`, `print_r` and `error_log` are banned (gate 2). Nothing is written to disk.
- **v0.2.0:** Every file in `src/` outside the domain has the guard. The 63 files in `src/Domain` have none, by gate 6: each only declares a class, an interface or an enum and runs nothing when requested directly, which gate 13 holds (D-063). Plugin Check passes on the zip.
- **v0.3.0:** Every new file has the guard. An upload is read from where PHP received it (`is_uploaded_file()`), capped in size, and never moved into the site (D-076). WP-CLI reads and writes only a `.csv` path with no scheme in it (D-078).
- **v0.4.0:** Every new file in `src/` outside the domain has the guard. Every answer of the route, whatever its status, is `Cache-Control: no-store` and `X-Robots-Tag: noindex`. Nothing is written to disk. Not covered: an ability's answer over WordPress's own route carries WordPress's headers, not these; it is to a signed-in user.
- **v0.5.0:** Every new file in `src/` has the guard. Nothing is written to disk.
- **v0.6.0:** Every new file has the guard, templates included. The builder writes nothing to disk.
- **v0.7.0:** From 0.7.0 the plugin writes to `uploads/creative-skateboard-builder/` (`layers/`, `pictures/`), never to its own directory. The folder is held to 200 MB at every job and daily (D-205, D-198), and uninstall removes it. Site Health says when it cannot be written.
- **v0.8.0:** Every new file has the guard, templates included. The ticket is sent with no-cache headers and `noindex`. A signed-in builder page holding a customer's nonce defines `DONOTCACHEPAGE` beside WordPress's own no-cache headers (D-222). The must-use file is written only to `wp-content/mu-plugins` on a network, by WordPress's filesystem class, and removed on uninstall only where it says the plugin wrote it.
- **v0.9.0:** Every new file has the guard. The network file is compared after line endings are normalised and written only by a network admin (`NetworkFile::inPlace()`). Nothing new is written to disk. The translation files are data the WordPress loaders read.
- **v1.1.0:** The two new files in `src/`, `Adapter/WpComposedLayers.php` and `Port/ComposedLayers.php`, have the guard. Nothing new is written to disk but composed pictures under new names in `uploads/creative-skateboard-builder/pictures/`, held to the same 200 MB and 30 days. The route's answers keep `Cache-Control: no-store`, which the header's test asserts beside it. A layer image a part already has is not checked again on save (D-337, `PartSpecsPanel.php:360` to `:362`; `LayerImageFieldTest::test_a_grip_saved_with_the_swatch_it_already_has_keeps_it_with_no_notice`); a new ID is checked as before, its type and size read from its attachment, with no corner rule for a grip's sheet (D-307, `Service/LayerCheck.php:96`, `:125`).
- **v1.2.0:** Every new file in `src/` has the direct-access guard, which the gates check. `UnsizedRenditionsMigration` runs as the others do. The route's answers keep `Cache-Control: no-store`.
- **v1.3.0:** Every new file in `src/` has the direct-access guard, which the gates check. Nothing new is written to disk. The route's answers keep `Cache-Control: no-store`. Each new feature has a switch in the Build tab, on by default (D-409).
- **v1.4.0:** Every new file in `src/` outside the domain has the direct-access guard, which the gates check (`Front/SceneView.php`, `Front/CarriedArgs.php`); the domain's two (`Domain/Picture/Board.php`, `Domain/Scene/Scene.php`) have no WordPress in them, as the rule is. Nothing new is written to disk. The route's answers keep `Cache-Control: no-store` (`Rest/StateRoute.php:468`). The 3D view is a Build tab switch, off for a kit saved before 1.4.0 and on for a new one (D-476), and its trick buttons have a switch of their own (D-474).

### A06: Vulnerable components

**Check:** `composer audit` and `npm audit --omit=dev` clean; Dependabot on.

- **v0.1.0:** Both pass on 9 November 2026. No run-time Composer or npm dependency ships, so the npm audit has nothing to read. The dev toolchain's advisories are closed by overrides but for 4 low ones with no fixed release, which do not reach the zip (D-046, issue #9).
- **v0.2.0:** Both pass on 9 November 2026. Nothing new ships: the domain has no dependency. The dev toolchain's 4 low advisories now reach the weekly canary, not pull requests (D-051, issue #9).
- **v0.3.0:** Both audits pass on 10 November 2026. No run-time dependency was added. Redis and Redis Object Cache are test tools only, the drop-in checked against a pinned SHA-256 (D-066).
- **v0.4.0:** `composer audit:deps` passes on 10 November 2026 (0 vulnerabilities in what ships). No run-time dependency was added. Dependabot's alert 1, `deepmerge` in the dev toolchain, has no patched release.
- **v0.5.0:** Both audits pass on 11 November 2026. Nothing new ships.
- **v0.6.0:** `composer audit` and `npm audit --omit=dev` clean on 13 November 2026 (see the review's gates). No run-time dependency is added: the Interactivity API is WordPress's.
- **v0.7.0:** Both pass on 16 November 2026. The one Dependabot alert, low, is `deepmerge` in the dev toolchain, with no fixed release; it does not reach the zip.
- **v0.8.0:** No run-time dependency added. `composer audit` and `npm audit --omit=dev` are run with the audit's gates.
- **v0.9.0:** `composer audit:deps` on 18 November 2026: "No security vulnerability advisories found." and "found 0 vulnerabilities". No run-time dependency added.
- **v1.1.0:** `composer audit:deps` on 23 November 2026: "No security vulnerability advisories found." twice and "found 0 vulnerabilities". No run-time dependency is added: since v1.0.0, `composer.json` and `package.json` change only scripts and the version.
- **v1.2.0:** `composer audit:deps`: no advisories, 0 vulnerabilities (M12's review). No run-time dependency is added.
- **v1.3.0:** `composer audit:deps` on 26 November 2026: no advisories, 0 vulnerabilities. No run-time dependency is added: since v1.2.0, `composer.json` and `package.json` change dev tools' patch and minor releases (D-420), scripts and the version.
- **v1.4.0:** One run-time dependency is added, with Zach's approval: three.js 0.187.0, pinned exactly in `package.json`'s `dependencies` (D-490), with `@types/three` 0.187.0 among the dev tools. It is bundled at build into `build/builder/three.js`, one chunk with webpack's vendor split off (`webpack.config.js:52`), which the store imports only when View in 3D is pressed (`assets/src/builder/view.ts:1620`); no file of it is loaded from another host. Its MIT licence is `licenses/three.js.txt` (not `licences/`), which ships, and `readme.txt:47` names it. `npm audit --omit=dev` now sees it (`npm ls three --omit=dev`: three@0.187.0). `composer audit:deps` on 27 November 2026, twice: "No security vulnerability advisories found.", and npm's "found 0 vulnerabilities". `composer.json` changes scripts alone.

### A07: Identification and authentication failures

**Check:** Nonces on every state change; no authentication of the plugin's own.

- **v0.1.0:** n/a: no form or state-changing request yet.
- **v0.2.0:** n/a still.
- **v0.3.0:** Every state change is a post with a nonce: saving the settings, a chart added, saved or deleted, a file read, an import confirmed or put away, the check run, the reindex asked for. The export changes nothing and is a post with the nonce all the same. Tested without each.
- **v0.4.0:** No state changes on the route or the abilities: both are GET, and a POST to an ability is a 405. The Build tab saves under the product screen's nonce and the settings under `woocommerce-settings`. The limit reads the address from the connection, or from the last entry of the one header the shop names as trusted; a header a visitor sends is otherwise ignored (`StateRouteTest`, the proxy cases).
- **v0.5.0:** The add-to-cart form carries no nonce, as WooCommerce's own does not; the posted `cbuild` field is IDs, each checked against the shop. The Store API's nonce is WooCommerce's. No state of the plugin's own changes without WooCommerce's cart or order changing.
- **v0.6.0:** Add to cart with scripts goes through the Store API with its own nonce; without, through WooCommerce's add-to-cart handler. A step, a filter, Show more and a preset are GET forms that change nothing stored. The replace takes the session's own line or none.
- **v0.7.0:** Unchanged. The Layer image field and the Picture section save under WooCommerce's product nonce. A visitor's request writes nothing but a queued job, capped.
- **v0.8.0:** Save, Rename and Delete each carry a nonce, Rename and Delete one per build (`action_uuid`), checked before anything is read (`SavedBuildsPageTest::test_a_form_without_its_nonce_or_from_no_one_changes_nothing`). The ticket changes nothing but its address carries a nonce for `cbuild_print_tickets`; the bulk action rides on WooCommerce's own.
- **v0.9.0:** Undo carries a nonce, `cbuild_restore_build` and the UUID. Save, Rename and Delete are unchanged (`SavedBuildsPageTest::test_a_form_without_its_nonce_or_from_no_one_changes_nothing`).
- **v1.1.0:** No state change is added. Motion and Show ready builds save under WooCommerce's product nonce with the Build tab. The dimmed Next sends nothing; without the script it is the step's GET form, as before. Save, Rename, Delete and Undo are unchanged.
- **v1.2.0:** No new kind of state change. The kit's settings save with the Build tab under WooCommerce's product nonce; a field that is refused is named and the rest saves (D-385).
- **v1.3.0:** No new kind of state change. The rank and the three switches save with the product under WooCommerce's nonce. Help me choose, a swap, Undo and the compare are GET requests that change nothing kept: a build lives in its link. Save, Rename, Delete and Undo on My builds are unchanged.
- **v1.4.0:** No new kind of state change. `view_3d` and `tricks` save with the kit under WooCommerce's nonce, each a boolean the schema refuses as anything else (D-474, `schema/kit-settings.json`). View in 3D, the camera and the tricks change nothing kept, and `_replace` is the Edit build link's, as before; 1.4.0 only reads it for the filters (D-488).

### A08: Software and data integrity failures

**Check:** The update path cannot install anything but the agency's release.

- **v0.1.0:** The manifest is read over HTTPS only: an address on another scheme is never requested (`UpdaterTest`). A package must be a zip under this plugin's own release tags in `zachatkinson/creative-releases`: another owner, another repository, a branch archive and a sibling plugin's zip are each refused (`ManifestTest`). Its SHA-256 must match before WordPress installs it, checked on `upgrader_pre_download`, the hook WordPress downloads through (`UpdaterTest`). Actions pinned to SHAs, each checked against its tag.
- **v0.2.0:** Unchanged in code. `api:check` now fails when the plugin header is behind the version `docs/HOOKS.md` dates an item to, or `readme.txt` lacks that version's entry, so a tag cannot publish a zip that names the wrong version.
- **v0.3.0:** Unchanged.
- **v0.4.0:** Unchanged. The kit's four documents are JSON held to schemas and to the domain on every read, and a kit that does not read is not served and is listed by the Catalogue check (D-119).
- **v0.5.0:** Unchanged.
- **v0.6.0:** Unchanged from 0.5.0: the release's zip from the agency's repository, its SHA-256 checked.
- **v0.7.0:** Unchanged.
- **v0.8.0:** No change to the update path.
- **v0.9.0:** The update path is unchanged (`UpdaterTest`, `ManifestTest`). `npm run upgrade:all` installs every published zip from `zachatkinson/creative-releases` and updates it through Upload Plugin (D-232). Actions are pinned to SHAs; gate 9's release plan self-test passes.
- **v1.1.0:** The update path is unchanged. From 1.1.0 each release's zip has signed SLSA build provenance, made on a runner with no secret, and the workflows are linted by actionlint and zizmor (D-299, rule 10). `api:check` holds 1.1.0's public items as additions alone; D-336 put back 1.0.x's `presets` order, which the first build of the milestone had changed.
- **v1.2.0:** The update path is unchanged. The kit's new settings are a document of their own, `_cbuild_settings`, so a rollback to 1.1.0 keeps every kit (D-354, `RollbackTest`).
- **v1.3.0:** The update path is unchanged; `release.yml` is unchanged since v1.2.0. CI's update job reads an old release's fixture from its tag file by file, since `git archive` honours export-ignore (D-414). A kit saved on 1.3.0 passes 1.2.0's schemas (`RollbackTest`). `api:check` holds 1.3.0's public items as additions alone.
- **v1.4.0:** The update path is unchanged; `release.yml` is unchanged since v1.3.0. three.js comes from the lockfile at its exact version and is built into the zip, never fetched at run time. The upgrade test holds that after an update no kit an older release saved has the 3D view on (`tools/upgrade.sh:218`, D-476). `api:check` holds 1.4.0's public items as additions, `view.scene` and `view.three` among them (D-487, D-508). `RollbackTest` holds a kit saved on 1.4.0, with `view_3d` and `tricks` sent, to 1.3.0's schemas, copied from the `v1.3.0` tag (`47a4bf9`). It passed at once, since 1.3.0's `kit-settings.json` lets an unknown top-level key through; with that closed, `RollbackTest.php:160` fails with "view_3d is not a valid property of Object".

### A09: Logging and monitoring failures

**Check:** Failures are logged with enough to act on, and with no personal data.

- **v0.1.0:** A migration that throws releases its lock and logs its name and cursor through `Port\Logger` (tested). No personal data exists to log.
- **v0.2.0:** The domain logs nothing. Its refusals carry a reason code and a path into the document, never the document's text.
- **v0.3.0:** A part's job, a reindex batch and an import batch each log their failure with the part or the position and the attempt, and show in Site Health and the Catalogue check. A reindex's error text stays in the log and off the page (D-080). Logs hold IDs only.
- **v0.4.0:** A kit that does not read and a build that cannot be priced are logged with the kit's ID, at most once an hour each, and nothing of the request (`BuildStateTest`). The rate limit logs nothing. The parts table and the card cache hold nothing about a person (docs/PRIVACY.md).
- **v0.5.0:** The cart and the order log nothing of their own. A refusal is a code and a sentence to the shopper, with slot keys and part IDs and nothing about the person.
- **v0.6.0:** A builder that cannot be shown is logged once an hour a kit, with the kit's ID and the error, never the request (audit 20). The upgrade that renames a reserved slot key logs the kit's ID and the keys (D-169). Both rows are in `docs/PRIVACY.md`.
- **v0.7.0:** A picture that cannot be drawn is logged as a warning at most once an hour a kit, with the kit's ID and a reason code, and nothing of the shopper (D-205). Site Health's `cbuild_pictures` says when neither GD nor Imagick can draw, or the folder cannot be written.
- **v0.8.0:** A saved build the table refuses is logged with its UUID alone, never the customer or the name (D-222, `SavedBuildsTest`). The workshop's screens log nothing; a mismatch is said on the screen.
- **v0.9.0:** Three log lines that were not in `docs/PRIVACY.md` are now: a saved build the table refused (its UUID), a rendition not made (the file's base name and the step), and the 0.8.0 renditions migration's count. None holds a name, an email or an address.
- **v1.1.0:** No log line is added: the diff since v1.0.0 adds no logger call in `src/`, so `docs/PRIVACY.md` gains no log row. The header is no log: it is sent to a shop manager alone and kept nowhere.
- **v1.2.0:** No log line is added: the diff since v1.1.0 adds no logger call in `src/`.
- **v1.3.0:** No log line is added: the diff since v1.2.0 adds no logger call in `src/`, so `docs/PRIVACY.md` gains no log row.
- **v1.4.0:** No log line is added on the server: the diff since v1.3.0 adds no logger call in `src/`, so `docs/PRIVACY.md` gains no log row. In the browser, a 3D view that can't be shown warns in the console with what failed (`assets/src/builder/view.ts:1589`) and sends `cbuild:3d-failed` on `.cbuild` with the kit's ID and one of four reason codes, `load`, `webgl`, `lost` or `error` (`view.ts:1591`, D-481), so a shop's own script can count failures. The plugin sends it nowhere itself.

### A10: Server-side request forgery

**Check:** No request to an address a visitor supplies.

- **v0.1.0:** The manifest is read from a constant address (`Updates\Updater::MANIFEST_URL`), with no redirect followed, and a package only from under a constant prefix (`Updates\Manifest::RELEASES`). Gate 5 passes.
- **v0.2.0:** Unchanged. The domain makes no request (gates 5 and 6).
- **v0.3.0:** Unchanged. No new request leaves the site. WP-CLI refuses a path with `://` in it, so a file is never fetched from an address.
- **v0.4.0:** Unchanged: no new outbound request (gate 5). The route takes IDs, a slot key, a flag and a locale, and none is an address.
- **v0.5.0:** Unchanged. No new request leaves the site. The two express-pay plugins' filters are answered without loading or calling either.
- **v0.6.0:** No request is added. A browser test from a blank page to the cart finds every request to the site's own origin and no cookie of the plugin's own (S5).
- **v0.7.0:** Unchanged. Layer images are read from their attachments' files on disk (`get_attached_file()`), never fetched by URL. Gate 5 passes.
- **v0.8.0:** No request added. A composed picture's address is the plugin's own upload, named by a hash.
- **v0.9.0:** No request added (gate 5 clean). `tools/upgrade-all.sh` uses `gh` in CI and on the Mac, and is never shipped.
- **v1.1.0:** No request is added (gate 5). The deck preload is the browser fetching the site's own uploads, at addresses the route sent; the server fetches nothing. Layer images are still read from their attachments' files.
- **v1.2.0:** No request is added (gate 5).
- **v1.3.0:** No request is added (gate 5). Ratings are WooCommerce's own product numbers, read from the products the step already loads.
- **v1.4.0:** No request is added (gate 5). The server reads the textures' addresses from the layer images' own renditions and fetches nothing (`Front/SceneView.php`, D-475). The browser asks for each texture as for an image on the page, and only on the shop's own origin (`own()`, `assets/src/builder/three/index.ts:39`, D-496). **v1.5.0:** or on another host, as a CORS request with no credentials, where a plugin moves the uploads there (D-592); the server still fetches nothing.
