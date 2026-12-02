# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html). One entry per milestone; `v1.0.0` closes milestone 10 (D-236).

## [1.6.0] - 2026-12-02

### Added

- See it at real size: on an iPhone or iPad, a button in the open 3D view shows the board in the room at its real size in Quick Look. It shows once the device says it can and the model is ready, and the kit's switch turns it off.
- `cbuild:ar`, a DOM event on `.cbuild` when See it at real size opens or fails, with the kit's ID, the mode and which (D-911).
- Quick Look's Add to cart banner, where the build can go to the cart: its tap adds the build as Add to cart does. The state route's `view.review.banner` holds its words, the kit's name and the total (D-1044).
- See it at real size hides while a plugin veils the 3D view's canvas, as one that blurs a part does; `view.three.veiled` says so (D-1045).
- On a desktop with no AR, See it at real size opens a dialog with the build's link as a QR code to open it on a phone, drawn in the browser by lean-qr 2.7.4 (D-1046).
- **See it at real size's classes are public API** (the milestone 16 review, S6, D-1070): `cbuild-3d__ar`, its block; `cbuild-3d__ar-button`; `cbuild-3d__ar-note`; `cbuild-3d__ar-failed`; `cbuild-3d__ar-overlay`, WebXR's overlay, named so in place of the plan's draft name; and `cbuild-3d__qr`, the desktop's QR dialog.
- See it at real size on Android: a shopper who declines the camera keeps the button, and its note says to allow the camera for the site, then try again. No `cbuild:ar` failure is sent (the milestone 16 review, A5, D-1072).
- Where See it at real size fails on the device, a screen reader hears the failure line once, and the focus a hidden button or overlay had goes to the 3D view. The line stays until the view closes or, in Quick Look, the next model is made, and the button never shows beside it (the milestone 16 review, A3 and A10, D-1071).
- See it at real size's note says "Opens the board as a 3D model at its real size" where no pointer is coarse, as on a Mac, in place of the camera's line (the options audit's W6, D-1074).
- The QR dialog's Copy link says "Link copied." in a status inside the dialog, so a screen reader hears it while the dialog is open (the milestone 16 review, A4, D-1073).
- The Build tab's **See it at real size** in the Layout card, after where the 3D view opens: on by default, for kits saved before too, and shown only with the 3D view (D-909). The state route says it as `view.three.ar` (D-910), and `schema/kit-settings.json` gains `ar`.
- See it at real size on Android: in Chrome with ARCore, the button opens a WebXR session over the camera. A tap on the floor places the board at its real size, Turn left and Turn right or a drag turn it, and Exit returns to the 3D view (D-906, D-907, D-1049).
- For developers: CI runs one job by hand, `gh workflow run ci.yml --ref <branch> -f job=<job> [-f part=<text>]`, and `tools/linux-lane.sh` runs a command in OrbStack's Ubuntu 26.04 machine, as CI's runners are (D-1082, D-1083).
- For developers: `npm run duplication`, in `npm run check`, fails on any copied block of code jscpd finds that is not in `tools/duplication-baseline.json`, and on one in the list that has gone, so the list only shrinks (D-1033).
- For developers: `bash tools/verify.sh --full` starts its browser step with the fresh-lane check, `tools/fresh-lane.sh`: the lane's sites cleaned and started again, and the browser tests the push touches run on them once (D-1084).
- For developers: `tools/land-i18n.sh` makes the POT, `.mo`, `.l10n.php` and script JSON again on the landing tree once the lanes' `.po` commits are in, and commits them alone; gate 30 in `composer gates` refuses any other commit that carries them (D-922, D-1080).
- For developers: gate 24 in `composer gates` refuses a command that streams, piped into `grep -q`, `grep -m` or `head` in a shell script under `pipefail` (D-1035).
- For developers: `tools/sort-failures.sh <report>` runs each failed test of a Playwright JSON report or a PHPUnit JUnit file again alone, five times, and labels it load or real. It only reports, and exits non-zero whenever the report held a failure (D-920).
- For developers: `tools/worktree-done.sh` removes a worktree once its work has landed, with its branch and its own wp-env sites, and refuses one with changes or a commit that never landed (D-1047).
- For developers: `bash tools/phone.sh` lets phones on the same Wi-Fi reach a lane's site over HTTPS, with a certificate from mkcert and a proxy on the Mac's LAN address alone, and serves `tests/ar-proof/`, the AR device pass's page (D-915, D-1036).

### Changed

- The Build tab's slots are cards of one line, each headed by its label and how many a build takes, with its moves as arrow buttons beside the handle; the heading follows the label and units as they are typed (the admin styling research's Should 5, D-1065).
- Part specs draw paired measurements side by side, such as a deck's width and length, and the Picture is a card like the others, with the image, Choose and a new Remove, not an ID field (Should 6, D-1066).
- The Catalogue check says its result, when it ran and whether the catalogue has changed since in one notice, not three (the admin styling research's Should 1, D-1063).
- Settings' Which source wins and the Build tab's layers move by an arrow button on each row, not from a menu; the empty attribute mapping's words line up with its Add button (Should 2).
- A card of one or two fields, such as a chart's Chart and Sizes, Settings' Where specs come from and Builds, and the import's Choose the file, stays open with no toggle (Should 3).
- The import's steps are a stepper with the current step's number in the admin's colour, and the file control's button is drawn as a secondary button (Should 4).
- For developers: the pre-commit hook runs the unit tests and checks that read a staged doc, so a docs-only commit can't break a test unseen (D-921, D-1031).
- For developers: `tools/focused.sh` adds the browser projects a change needs, each with its reason: Firefox and WebKit for a stylesheet, fr-ca and rtl for a template or a translated string, and fr-ca alone for the French translation (D-919, D-1030).
- For developers: `tools/lane.sh` holds a lane for one command at a time. A second command waits for it, or with `--no-wait` stops at once and names the command holding the lane (D-918).
- For developers: `npm run mutate:js -- --diff <base-ref>` mutates only the TypeScript lines changed since the base, as CI's pull request run now does; the pull request's mutation job's limit is 60 minutes (D-1081).
- For developers: `npm run upgrade` starts from the tree's own version once that version is published, and holds each kit's board view as the old release saved it: a kit saved on 1.5.0 keeps its own, and one saved before has both views with 2D first (D-1037).

### Fixed

- A kit's Build tab names each of WooCommerce's search fields by its label: each slot's Categories, Brands, Products, Default part and attribute values, and each preset's parts. A screen reader read them by their value, or by nothing (#200).
- At phone width, the products a slot's Products search holds stay inside its box, where they lay over the Default part field (#200).
- Leaving a product's screen after a change in Part specs, the product's or a variation's, now asks first, as the Build tab does. Update still leaves without a word, also when a variation was changed (#201).
- **A file the import refuses is named in the form's summary, which takes focus as the page loads, and "Match parts by" keeps the choice that was sent,** as a refused save on Settings does (1.5.0's review, F3, #202, D-1052).
- **Moving a row in an ordered list is said to a screen reader,** "Wheels is now layer 3 of 4, from the bottom.", as the Build tab's Slots say theirs: Which source wins, the picture's Layers, the riser suggestions and the width guide's rows (1.5.0's review, F4, #203, D-1053).
- A kit set to Never assembled no longer says "Assembly: not added" on its cart line or its order line, on the order received page, in My account, in the emails or on the order screen, as its review already said nothing of assembly (#204).
- For developers: `_cbuild_snapshot` gains `assembly_choice` (`@since 1.6.0`), who chose assembly when the build was sold (`shopper`, `always` or `never`), in `schema/order-snapshot.json`. A snapshot made before 1.6.0 has none and reads as `shopper`. A classic cart prints a never-assembled kit's Edit build under "Build" (`raw_key` `cbuild_build_edit`), and the blocks hide such a line's bare price by `cbuild-edit` (#204, D-1054).
- For developers: docs/HOOKS.md says to set `--cbuild-maple` on `.cbuild`, the builder's root, or above; it named `.cbuild-builder`, a class no element has. A unit test now fails on any class a selector in HOOKS.md or SETTINGS.md names that the plugin does not print (#205, D-1055).
- The release's npm SBOM lists only the packages the zip bundles, as the build records them, and no longer the ones WordPress provides, such as React, `@wordpress/components` and moment (#206, D-1056).
- The release's Composer SBOM names the release by its version, as the npm SBOM and `info.json` do, not by Composer's `dev-<commit>` (#207, D-1057).
- For developers: the pre-commit hook runs the self-tests that read a staged doc without git's variables for the hook, so a self-test's throwaway repository is never the real one (D-1048).
- For developers: the focused run now runs fr-ca and rtl for a new file larger than 64 KB that changes a translated string; a broken pipe had read it as having none (D-1035).
- The Build tab's riser suggestions say a moved suggestion's figure with its unit, "The suggestion for 2 mm is now 1 of 3.", where a screen reader heard a bare number (M16's review, A12).
- A wheel photo whose file doesn't give its size is held to the 3D view's pixel cap by the size WordPress listed for it, and one of no known size is not read and is logged once, so no photo is read whole inside a shopper's request (D-807, D-1090).

## [1.5.0] - 2026-11-30

### Added

- **Settings' New kits help says how to start a kit from another,** with WooCommerce's Copy to a new draft, which keeps every one of the kit's documents, and a test holds it (the options audit's A1, D-606).
- **The admin screens' script and style handles are public API,** in docs/HOOKS.md and the API snapshot (M15's audit): the scripts `cbuild-admin-kit`, `cbuild-admin-settings`, `cbuild-admin-import`, `cbuild-admin-check`, `cbuild-admin-spec-tables`, `cbuild-admin-build-tab` and `cbuild-part-specs`, and the styles `cbuild-admin-kit`, `cbuild-builder`, `cbuild-build-tab`, `cbuild-check`, `cbuild-import`, `cbuild-part-specs` and `cbuild-spec-tables`. `cbuild-builder` is WooCommerce > Builder's header, printed inline after core's design tokens, `wp-theme`, where WordPress registers them (D-1020). The Build tab's script was `cbuild-build-tab` in 1.4.0.
- **The Catalogue check's Offer in the builder again is public API** (D-633): the button `cbuild-offer`, the post `cbuild_action=offer`, the parts picked as `cbuild_parts[]` and the nonce action `cbuild_check`, for users with `manage_woocommerce`, each part offered only where the user has `edit_post` on it.
- **A shop chooses its Recommended order:** featured, then the most sold, as before, or the shop's own order, the menu order the Products screen's Sorting sets. It is in the Builds card of WooCommerce > Settings > Builder, and the step's recommended part comes first either way. It is stored as `recommended_order` in `cbuild_settings` (the options audit's B1, D-661).
- **A kit decides who chooses assembly.** Who chooses assembly, first in the Build tab's Assembly: the shopper, as before and by default; always assembled, with the fee and no toggle; or never assembled, with no word of assembly, its fee, the lead time or the returns notice. The cart, a saved build and the order follow the kit whatever a request sends (the options audit's B6, D-651).
- **A question for each slot.** A Question beside each slot's Label and Help text in the Build tab: the heading of the slot's step, such as "Which deck do you ride?". Left empty, the step asks in the builder's words, as before. `cbuild_kit_text` answers it as `slot_question` (the options audit's C1, D-652).
- **`cbuild_kit_text` words Add to cart.** The field `add_to_cart` words the review's button and the bar's; Save changes, which replaces a build in the cart, keeps its words (the options audit's C2, D-599).
- **`cbuild_kit_text` words the deck step's lead.** The field `step_lead`, with the slot's key, replaces "Start with a width. Every later step offers only what fits the deck you choose." (the options audit's C3, D-597).
- **`cbuild_email_picture`** leaves the build's picture out of an HTML order email, asked with the order and the email's ID; the parts are listed either way (the options audit's E1, D-600).
- **`--cbuild-maple`** colours the deck's maple in the flat board's top and in the 3D view, so a stained or black-ply deck reads the same in both (the options audit's L3, D-601).
- **Save build and Link to this build can each be switched off for a kit.** Two switches in the Build tab's Layout, on by default: off, the review shows no Save build and no "Sign in to save this build", and a save sent all the same is refused, while My builds keeps its builds; or no build link and no Copy link, while a link shared before still opens (the options audit's S1 and S2, D-650).
- **A kit chooses where its 3D view opens:** on the build, as before, on the graphic or on the top, the places the view's buttons already have. **The 3D view opens on** is beside **Trick buttons** in the Build tab's Layout, shown while **Board view** includes 3D (D-690), and a kit saved before 1.5.0 opens on the build (the options audit's T2, D-660).
- **A kit chooses how the builder shows the board: Board view.** In the Build tab's Layout, in place of the **3D view** checkbox, **2D picture**, **3D view: the board opens in 3D**, or **Both: the 2D picture with View in 3D**, as a kit with the 3D view on was. Where the board opens in 3D the server still draws the 2D picture, for a page without JavaScript, a browser without WebGL and search engines, and once the page is idle the 3D view opens in the picture's place, with nothing on the page moving and no View in 3D; where it can't be shown the 2D picture stays with the message. **Trick buttons** and **The 3D view opens on** show wherever the view includes 3D. A kit of 1.4.0 reads as it was, both where its 3D view is on and the 2D picture where it is off, and a save writes `view_3d` beside `board_view`, so a rollback to 1.4.0 reads the kit (#156, D-690).
- **`view.three.first`** in the state route's answer, and the classes `cbuild-picture--first` and `cbuild-picture--flat`, where the board opens in 3D (D-690).
- **Development:** the admin kit, which M15's screens are built on. Each screen's form is described once in PHP, and DataForm 22 stands in front of the server's own controls in the browser. It posts those controls, and shows the server's refusals on their fields as the page loads (docs/ADMIN-KIT.md, D-571).
- **Development:** `npm run check` fails if a bundled WordPress package reaches a private API beyond `@wordpress/ui`'s one fallback (D-553).
- **Development:** the admin kit warns before a page is left only once something differs from what it loaded with, never for the Save, and leaves the warning to WooCommerce's Settings, which give their own (D-576).
- **Development:** a refused save on a kit screen opens with one notice that names each field to change and links to it, and keyboard focus starts there (D-577).
- **Development:** the admin kit draws a list of rows as a table: Add and Edit in a modal, Move up and Move down where order matters, and Remove with an Undo, all posted as the server's form names them (D-578).
- **Development:** the admin kit mounts in the product's variations as WooCommerce loads them, and lets each go as it empties them (D-579).
- **Development:** the admin's tables can keep each user's view in WordPress's own preferences, and uninstalling takes it out (D-580).
- **Development:** the admin's tables speak the site's language with WordPress's own translations of their words (D-582).
- **The 3D view's wheels show their own faces.** Where a wheel part's featured photo is one wheel seen face-on on white, the 3D view draws each wheel's outer face from it, trimmed to the wheel, and its sides in the tread's colour from the same photo. An angled shot, a set, a box or a coloured ground gives no face, and the wheel is drawn in its colour as before (D-572).

### Changed

- **WooCommerce > Builder has one header, as WordPress 7's own screens do.** The page's title, the tab's sentence in grey under it, and the tab's main button at its right: Add chart on Spec tables, Run the check on the Catalogue check. The tabs under it are underlined links, not grey boxes, and on a phone they stay on one line and scroll sideways, as WooCommerce's settings tabs do. No heading repeats the tab's name, and a chart's page shows Spec tables / the maker's name in place of "Spec table: …" and an All spec tables link (D-1020).
- **Add chart opens a small dialog** with the maker's name, Add chart and Cancel, which sends the same form as before; focus goes to the name and back to the button, and Escape closes it. Without the admin's script, Add chart goes to the form under the list (D-1021).
- **The admin screens load less.** DataViews' date controls, the layouts no screen uses and a filter's search now load the first time a screen draws them, not with every screen, so each screen's script is about 40 kB smaller with Brotli (D-680).
- **The admin screens share one script.** The admin kit, with DataForm and DataViews, is one script every screen loads, so a browser fetches it once and keeps it from one screen to the next; each screen's own script is a few kB. A screen's page now loads 129,593 to 133,018 B with Brotli, where each screen's script was 169,023 to 170,473 B (D-681).
- **The settings' guide says the builder keeps showing sold-out parts whatever WooCommerce's Hide out of stock items says,** and how a shop hides them (the options audit's B8, D-607).
- **Offer in the builder again offers 100 parts a press.** Where more are picked, the first 100 are offered and the page says how many were left for the next press, so one request never saves thousands of products. `cbuild_parts[]` takes 100 at most (D-803).
- **A wheel texture from `cbuild_scene` is drawn.** Where a plugin gives the wheels a texture of its own and leaves their face as the photo gave it, the 3D view draws the texture, not the photo (D-806).
- **The shop's own new-order email leaves out the returns notice.** It keeps the build's lead time, which the workshop works to; the shopper's emails still say both (the options audit's E2, D-596).
- **The 3D view's corners follow the builder's radius,** at half of it, as its other inner corners do; at the default nothing changes (the options audit's L6, D-603).
- **A wheel photo over 4,096 by 4,096 pixels is not read for the 3D view,** so a large upload is never decoded inside a shopper's request; the wheel keeps its colour, and a photo refused as too large or unreadable is logged once, with its attachment's ID (D-807).
- **A help over 140 characters is shown whole.** A translation longer than a field's or a card's help limit no longer stops an admin screen from opening; the limit is held on the plugin's own words and its shipped translations by a unit test, and each help's words tell translators the limit (D-720, D-740).
- **Development:** a draft pull request also runs the oldest pair, WordPress 7.0 with WooCommerce 11.2.0: its integration suite and Chromium's desktop project, beside the newest leg (D-890).
- **Development:** `bash tools/verify.sh --full` ends with `npm run upgrade` on the lane's browser site, so the update from the previous release runs before every push, and the unit suite asks the previous release's container for each of its services (D-880).
- **Development:** StrykerJS's floor is 98 %, after every killable mutant was killed, and Infection's outside the domain is 98 % (D-730, D-750).
- **Development:** the browser site lets the state route take 6,000 requests a minute, since one test worker asks it more than the shipped 120 (#172, D-700).
- **A build's link leaves out how many cards were shown until it passes the step's page of 30,** as it did at 24 before the page grew (the options audit's M1, D-604). The state route's lists keep their 24.
- **A kit's Build tab is a card a section.** Slots is open and the rest are shut, each saying what it holds, and a card with a field that was not saved opens. The rules are named by what they check, a slot a preset names says which and can't be removed, the picture's layers move up and down in one list, and the trick buttons show the moment the 3D view is switched on (#192, D-609).
- **The Catalogue check's Last run in the site's formats.** "Last run on" says the date and the time as Settings > General writes them, in the site's time zone, in place of numbers (D-653).
- **The Catalogue check is one table of every finding on the admin kit.** It opens on the things to fix and filters by kind, kit and slot, searches by name or SKU, keeps each user's view and says when the check last ran. Parts kept out on purpose can be picked and offered in the builder again, with a box each when scripts are off. A part's sizes the 3D view assumes are one row that names them all, and the tab says when the 3D view's images are on another host (#191, #193, D-633).
- **A faster first View in 3D where the browser can compile in the background.** The board's and the lighting's shaders compile off the main thread before they're drawn, and the lighting is built in an idle moment (F48, #187, D-593).
- **The admin kit gains a table of records,** searched, filtered and paged in the browser in front of the server's own table, with a view kept for each user and an action on the rows picked that posts through the server's form (D-630).
- **The import is three named steps on the admin kit.** The file is chosen in a card, with Product ID or SKU as two choices; what a file would change is a table searched by part and filtered by spec, and the rows that cannot be read a table of their own, each paged in place of the cut at 200. Before an import, the shop's specs as they are now are a download away. A running import shows a bar that moves on its own, and the export is a card beside the steps. With no script the screen is as before, with the steps named (D-631).
- **Development:** CI's integration and browser legs get 80 minutes, since milestone 14's 3D tests took the oldest leg past 60 on a slow runner with every test passing (D-544).
- **Development:** under CI, a start of wp-env that fails on a download from wordpress.org (a 429, a 5xx, a timeout) is tried again, up to three tries, 20 then 60 seconds apart; any other failure stops at once (#179, D-565).
- **Development:** the OpenSSF Scorecard runs weekly and on each push to `main`, its result in code scanning and as the README's badge. The SBOMs and CodeQL were already in place (#169, D-545).
- **Development:** every start of a wp-env site checks that it runs the pinned WordPress and WooCommerce, the oldest pair's after `npm run env:oldest`, and fails if not; `npm run env:oldest -- --start` starts both sites on the oldest pair (D-548).
- **Development:** the browser tests' lock around wp-env is taken only from a holder that has died, never on age alone, and a lock judged abandoned is cleared in place under a clearer's own lock, so two processes can no longer hold it at once (#172, D-550).
- **Development:** the upgrade runs follow a support floor in `tools/upgrade-releases.sh`. While none is set, only the demo runs the plugin, and CI's updates job runs from the previous release alone; `npm run upgrade:all -- --every` runs every release, before a major and when a migration changes (D-549).
- **Development:** CI's static and JavaScript jobs run on ARM runners, about 6 % faster than on x64 over two measured runs, every step passing (D-569).
- **Development:** the browser tests try a `wp-env run` again, twice, where wp-env lost its connection to wordpress.org before running the command, which cost CI one test in 718 (D-575).
- /verify is `tools/verify.sh`: one run a lane, a stopped run stops the integration suite in the container too, and before a commit the browser step runs only the tests that cover the change, with `--full` before every push (D-567).
- `tools/verify.sh --full --split <lane> <checkout>` runs a push's chromium-phone in another lane's checkout at the same commit, beside chromium-desktop (D-570).
- **The admin kit draws a field's unit after it, a value set elsewhere with where it comes from, and a variation's form once its row is opened.** A field the server drew turned off is sent once it is changed, and no other (D-620).
- **A part's Part specs, and each variation's, are drawn on the admin kit.** A part a kit takes shows its own groups as cards, a measure has its unit after it, a value from a chart that wins is shown and can't be typed over, a variation's empty field shows its product's value, and Not offered and Rank come last, in "In the builder". A refusal is shown on its field as well as in the notice, and a chart chosen alone is saved. The kit loads once the tab or a variation is opened; with no script the panel is as before (D-621).
- **WooCommerce > Settings > Builder is four cards.** The attribute mapping is a table with Add, Edit and Remove with Undo, where Unit shows only for a length and a line another holds is refused, and which source wins is three sources moved up and down. New kits and the visitor requests start shut (D-608).
- **A chart's Parts using it counts the parts that name it.** The spec tables' list and Delete count every product and variation that names the chart in its Part specs, and Delete says "12 parts name this chart and will lose its figures." (D-654).
- **WooCommerce > Builder, Spec tables, is drawn on the admin kit.** The charts are a table whose Delete asks once and says how many parts take figures from the chart, with Parts using it and Read on beside each. A chart's sizes are a table added to and edited in a modal, with the deck range one field that refuses a narrowest wider than the widest, a size twice or a 101st. With no script, the forms are as they were (D-640, D-641).
- **The Catalogue check keeps what it found.** The last run's findings stay on the page until the next run, with when it ran, so Fix and then Back, or a later visit, no longer shows an empty page. Once a product, a kit or a chart changes, the page says the findings may be out of date (D-790). Two options hold them, `cbuild_check_run` and `cbuild_check_fresh`.
- **Each Fix goes where the finding is put right.** A missing or disputed spec opens its own field, a part a preset names sold out opens its stock, a preset that no longer fits opens the kit's Presets card, and a slot with no parts opens the kit's Slots card. Findings name a slot by its label, as the kit's Slots card does (D-791).
- **An import's check is one step.** While a file waits, the page shows what it would change and nothing else: the file's form comes back once the file is imported or discarded. "Put the file away" is now **Discard the file**, and each row that cannot be read names its part (D-795).
- **A chart's deck range names its unit,** "Deck range (in)", as every other measure does, and the spec table's form without a script speaks of rows, as its rows are headed (D-797).
- **The admin's tables look as core's do** (D-1000): the title column first at every width, bold and taking the spare width, linked as core's row titles are, with the Catalogue check's SKU under the part's name; What to fix held between two widths; numbers at the end of their column; Fix shown in every row, not only on hover; a chart's sizes headed short with their units, its sources as links named by their site, in compact rows; the spec tables list headed by the maker. A phone's row menu is named by the row's title alone, and Part specs' image button wraps inside its panel on a phone.

### Fixed

- **Development:** `npm run upgrade` leaves the browser site's shop as the browser tests set it. Its first step uninstalls the plugin, which takes every kit's documents and every part's specs, and the run now keeps the plugin's data as it finds it, sets the browser tests' shop again as it ends, puts the rest back, and fails if any of it is missing or fewer kits read (D-1022).
- **Each row's menu in the admin's lists and tables is named by its row,** "Actions for Independent", so a screen reader tells them apart (D-801).
- **The units after the Build tab's fields are in the shop's language,** "po" for inches in French (D-802).
- **The admin's radio groups are radio groups on WordPress 7.0 too.** Board view, Who chooses assembly and the Recommended order were drawn on 7.0 as a plain group, which a screen reader called a group; they now carry the radio group role, as WordPress 7.1 draws them (D-870).
- **The update from 1.4.0 builds every screen in the request that replaces the files.** The Catalogue check's and the spec tables' screens keep a constructor the previous release's container can build, so the update no longer stops with "is not instantiable and has no binding" (D-710, D-880).
- **readme.txt credits the code the admin screens bundle:** `@wordpress/dataviews`, `@wordpress/ui` and the other WordPress packages under the GPL, and the MIT packages under them, such as `@base-ui/react` and `date-fns`, each with its version and copyright. Each MIT license is in `licenses/`, and the readme says the source is in the public repository (M15's audit).
- **The kit's page keeps a campaign's tags behind a page cache.** WP Super Cache's Tracking Parameters takes `utm_*`, `gclid`, `fbclid` and the like out of the request before WordPress runs, so the kit page sent its visitor on to the Builder page without them. They are now read from the request's own query string (F44, #183, D-585).
- **A plugin can blur a flagged grip or wheels in the 3D view.** The view's canvas carried only the deck's classes, though it draws the grip's and the wheels' pictures too. It now carries all three, so a plugin that blurs a flagged part's pictures, as Mature Content does, reaches the 3D view for each (F45, #184, D-584).
- **No dark slivers at the deck's edge in the 3D view.** A graphic's transparent ground drew near black just inside the deck's outline; each picture is now drawn over its part's own colour (F46, #185, D-588).
- **`view.scene` is null before a deck is picked,** where the kit's 3D view is on, as the hooks reference and the state route's schema say. It had been left out (F47, #186, D-586).
- **Turn and zoom buttons in the 3D view.** Turn left, Turn right, Zoom in and Zoom out make the arrow keys' and + and −'s own steps, for a screen reader or a switch, and on a phone the hint names a swipe and a pinch, not the keys (F49, #188, D-589).
- **The mouse wheel scrolls the page over the 3D view.** It zooms the board once the view has focus, or with Ctrl or ⌘ held (F51, #190, D-589).
- **With the 3D view open, the picture's caption no longer names a side.** A screen reader read "Seen from underneath." whatever the view showed, as the side line above the board already left it out (F50, #189, D-587).
- **The 3D view draws a texture on an image CDN's host,** where that host allows it, as CDNs offer; where it doesn't, the part keeps its colour as before (F54, #193, D-592).
- **The 3D view keeps the board's ends.** On a phone the flat board lies with its nose on the left, and the 3D view now puts the nose there too at every place, so the board no longer swaps ends as the view opens (F43, #182, D-583).
- **The admin kit's cards open at once.** While a card's height grew, its fields sat under the next card's heading, so a tap there closed that card instead, and on a phone the fields were targets 3 to 18 pixels high (D-632).
- **A press while a step crosses over is taken.** Pressed during the slide from one step to the next, a mouse's press on Back, Next or a card came to nothing in every browser, since the browser hit-tests the transition's pictures, not the page. The press now ends the slide and goes to the control it is let go over (#178, D-566).
- **The 3D view's deck graphic and grip read the right way round.** Seen from under, a deck's graphic was mirrored, its words backwards, and a printed grip sheet the same from above; the 2D board was right (D-568).
- **On a phone, a trick played where the board was out of sight did nothing visible.** Pressing a trick now brings the board into view and plays it once it shows, and the trick buttons sit next to the board's views (CI's webkit-phone run, D-602).
- **A kit's Build tab shows its labels on a desktop.** WooCommerce's rule for a product panel's labels pushed most of them off the card's left edge, over their radios and switches; the admin kit now keeps its own layout inside any product panel (D-770).
- **The Picture card's summary names the layers in the order they are drawn,** bottom first, as its table does (D-771).
- **A Build tab save that refuses something says so once.** WooCommerce's notice lists each refusal; the tab's own list is no longer shown beside it; a section's link leads to its first refused field, and WordPress's message says the product was updated apart from what the notice names. Part specs' list says a field's name once (D-772).
- **Settings' shut cards say what they hold,** such as "Chosen at the start, $15.00 fee" and "120 requests a minute from one address", and the page with no script names and orders its sections as the cards do (D-773).
- **The Build tab's empty slot row says "Add a slot"** and has no Move buttons; a slot's question says it takes 80 characters at most; "Large, 60% of the width" has no space before the sign; and View in 3D keeps focus once pressed (D-774).
- **The builder's links, Next and Add to cart no longer warn in the browser's console** that `preventDefault()` was used without `withSyncEvent()`, which WordPress says will stop working (D-794).

## [1.4.0] - 2026-11-27

### Added

- **`replace` in the delivery filters' context** (#168, D-488): `cbuild_arrival_estimate` and `cbuild_delivery_line` are given the cart key of the kit line an Edit build would replace, or empty, so a plugin counting the cart, such as Creative Checkout 1.7.1, leaves that build out rather than counting it beside the new one.
- **The 3D view's root and the picture's 3D state as theme classes** (M14's audit, S4): `cbuild-3d`, and `cbuild-picture--3d` on the picture while the 3D view is open, join the classes the API promises a theme.
- **`view.scene` and `view.three` are public** (M14's audit, S3, D-487): the state route's `view` stays the builder's own, with these two keys as its one stated exception.
- **The 3D view's scene** (#139, D-470): `Domain\Scene\Scene` measures every part of a build in whole micrometres from its specs, on the same frame as the 2D picture (`Domain\Picture\Board`), and names each usual value it assumed. The builder's view carries it as `view.scene` (`schema/state.json`).
- **Spec keys `nose_length`, `tail_length`, `concave_depth`, `kick_angle` and `wheel_width`** (D-472, D-473): optional, through the import's columns, Part specs and the specs index. A deck or wheel without one gets a usual value.
- **Two Build tab switches under Shown in the builder** (D-474): **3D view** (`view_3d` in `_cbuild_settings`), on for a new kit and off for one saved before 1.4.0, so an update changes no builder (D-476); and **Trick buttons** (`tricks`), on where a kit has none, shown only once the kit's 3D view is saved on.
- **The filter `cbuild_scene`** (D-475): the 3D view's scene of a build, after the domain, with each drawn part's texture. `cbuild_composed_layer` gains the use `3d`; a part answered `blurred` or `left_out` has no texture in the 3D view.
- **The Catalogue check names a deck or wheel the 3D view draws at a usual size** (D-473), on a kit whose 3D view is on, with the size to fill in.

- **A place for another plugin's element above Help me choose's builds**, `cbuild-guide__above-builds`, rendered empty just above the tiles, so a notice about a tile sits by it (F41, #164).
- **`presets[].drawn`** in the state route's answer: whether a ready build's picture is drawn from the parts' layers. Such a tile's picture carries `cbuild-preset__photo--drawn`, as Help me choose's do (F41, #164).
- **A Side place in the 3D view** (#171, D-518): beside Reset view, Top, Underside and Graphic close-up, it puts the camera level with the deck's edge, turned a little, so both wheels on the near side and the truck and riser between them show.
- View in 3D: where a kit turns it on, the picture shows the build in 3D, drawn from the parts' own sizes, to scale with its shapes simplified. Drag or use the arrow keys to turn it, + and − to zoom, and four buttons for the three-quarter view, the top, the underside and the graphic close-up. Its script loads only when the button is pressed, and it draws nothing while still, off the screen or in a hidden tab (#139, D-490 to D-498).
- Where the browser can't draw it, or it stops, the board comes back with a short message, and the build goes on as before (D-494).
- The state route's view says whether the 3D view is offered: `view.three`, with `shown`, `tricks` and `canvas`; and the classes `cbuild-3d__open`, `cbuild-3d__stage`, `cbuild-3d__frame`, `cbuild-3d__canvas`, `cbuild-3d__places` and `cbuild-3d__failed` (D-495, D-497).
- three.js 0.187.0, the 3D view's only new dependency, in a chunk of its own budgeted at 200 kB gzipped (D-490).
- A plugin that blurs a part blurs the 3D view the same way: the deck's `cbuild_part_classes` go on the canvas, and `.cbuild-3d__frame` holds a plugin's veil through every change, so the plugin's own reveal lifts it (D-468).
- Trick buttons in the 3D view: ollie, kickflip, heelflip, pop shove-it and 360 flip, each played once on its press, with the whole board moving and its parts assembled. While one plays the buttons say they are disabled, the camera holds still, and a camera button pressed meanwhile goes once the board lands. With reduced motion, or the kit's Motion subtle, they are not offered. They show where the kit's Trick buttons is on, as it is by default (#139, D-501 to D-504). The class is `cbuild-3d__tricks`.
- `--cbuild-3d-ground`, the 3D view's ground behind the board. By default it is the builder's own `--cbuild-ground`, so the view follows the theme and its dark scheme (D-500).
- `cbuild:3d-failed`, a DOM event the builder sends when the 3D view can't be shown or stops, with the kit's ID and why: `load`, `webgl`, `lost` or `error`, for a shop's analytics. The reason is also warned in the browser's console (F8, D-481).

### Changed

- **The rule for what a kit's page carries to the Builder page is a service of its own, `Front\CarriedArgs`** (M14's audit, F10), tested without WordPress; the redirect is unchanged.
- **The review's visual shot compares "Show the parts" again** (#110, D-486), quarantined since 1.2.0.
- **A deck drilled for both patterns** takes trucks whose baseplates fit only old school holes on its old school holes, in the picture as in the 3D view (D-470).
- **A wheel's width** comes from `wheel_width` where it gives one, in the picture as in the 3D view; without one it is still drawn three fifths as wide as its diameter (D-471).
- The 3D view's canvas is clear, so its ground is the builder's colour, not a fixed light grey (D-500).
- In French, a smart swap is now « remplacement », the word for a part put in another's place: « Proposer des remplacements futés », « Annuler le remplacement » and « Remplacement : … ». In Quebec stores « échange » means returns and trade-ins (D-513).
- **Development:** the browser tests' lock around wp-env reads the clock once to judge a lock and to give up on it. Read twice, a lock made within the millisecond the wait began could be given up on as still held, and its test failed now and then under load (#155, D-511).
- **Development:** the browser tests of My builds, the saved builds' compare, the deck page's start button under the hostile theme and the bar's height at the review also run on Kadence and Storefront, where 1.3.0's compare lost its rules and the tests on Twenty Twenty-Five passed (D-466).
- **Development:** the 3D view's fallback tests walk to the cart pressing each Next and each pick only once the last press's answer is drawn, as a shopper does; a press under load had come before it (D-529).
- **Development:** a browser test holds the 3D view's Side place to the canvas's middle and the Graphic close-up to the whole nose, read from the canvas's pixels (D-530).
- **Development:** the browser test that runs axe on each of the builder's states first brings a control cut by the stacked bar or stage into view, as a shopper scrolls to it, so a tablet's shorter header no longer leaves "Not sure of your width?" under the bar (D-527).

### Fixed

- **Site Health no longer counts a size only the 3D view assumes as a thing to fix** (M14's audit, F4, D-485). After the update, every new kit has the 3D view on, and each deck or wheel without the new optional specs was counted. The Catalogue check still names them.
- **readme.txt names the 3D view among the features, and says the 3D view bundles three.js under the MIT License,** with its license in `licenses/three.js.txt` (M14's audit, F11). A gate now holds that the Features list names the release's minor version.
- **At a deck width with no deck in stock,** the deck step says so, "No 8.25″ deck is in stock right now.", rather than blaming the parts before it (F36, #159).
- **The kit's page sends its visitor on to the Builder page with every other argument of the request,** so a newsletter's `utm_*` tags and an ad's `gclid` or `fbclid` are kept (F38, #161).
- **Over the budget, Help me choose counts every build that fits,** not only the closest one it shows (F40, #163).
- **The Catalogue check lists the sizes only the 3D view assumes apart, under "Sizes the 3D view assumes",** and leaves them out of its count of things to fix, so its count is Site Health's (the M14 walkthrough's #7, D-532). Each part is still offered and drawn.
- **The kick angle's field names its unit as its siblings do,** "Kick angle (°)", and its value reads "20°" (the M14 walkthrough's #8, D-533).
- While the 3D view is open, the flat board's Underside and Top are hidden, so the view's own Top and Underside are the only ones, and no "Top" stays pressed whatever the camera shows. They come back as they were when the view closes (D-522).
- On a phone, a tap on View in 3D leaves the view's canvas on the screen: the page no longer moves it up out of sight as the view opens (D-523).
- On a phone held sideways, the open 3D view sits beside View in 3D and the board's heading, no longer over them, so the view can be closed (D-524).
- On a phone, the message saying the 3D view can't be shown no longer runs into the board's part labels (D-525).
- After Show builds or Skip in Help me choose was overtaken by a pick, or answered with the route's limit, a later pick that opened the change panel no longer goes unsaid, and Back no longer takes focus to the builds (F3, D-479).
- Focus in the 3D view goes to View in 3D where the view stops, as when its context is lost, rather than to the page (F2, D-480).
- The 3D view closes where the build's scene goes, as when the deck sells out or Back returns to before one, rather than leaving a blank canvas with View in 3D hidden (F6, D-482).
- View in 3D no longer covers Underside at 320 px in French: upright it sits beside the picture's heading, so the board keeps its place, and with the turn otherwise. On a phone held sideways the picture's strip grows to hold it, so the board is no longer smaller with 3D on (F7, D-483).
- The 3D view's note says where usual sizes stood in for a part's, rather than "Sizes true to scale", and the board's side line is hidden while the view is open (F13, D-484).
- **Development:** the 3D view's fallback tests finish the build and add it to the cart (S6).
- On a phone the bar's Back and Next, or Add to cart, stay beside the total: Next's words break inside the button where the bar is short of room, never inside a word, and the button keeps its 44 px target. In the theme's content width they had taken a row of their own under the total, on a step in English on Twenty Twenty-Five and Storefront and always in French, up to 199 px of bar; it is now 90 to 147 px (#153, D-510).
- Next pressed on the first step no longer moves the step or the bar when its answer comes a second late, as on a real host: the deck step's width line and its count go at the press, as the answer takes them, and the bar's Back comes at the press too. On a phone the step had moved by up to 0.046 of layout shift and the bar by 0.004 (#152, D-512).
- A deck page's start button, focused, keeps its outline's colours on a theme whose focus is a fill, as Kadence's is: its words had gone dark on Kadence's dark focus fill, 1.00:1 (F34, #157, D-514).
- With the script, Show builds in Help me choose takes focus to the builds' heading and the status no longer repeats the empty build; Skip shuts the questions and takes focus to the step's heading, as the page without the script does (F35, #158, D-516).
- On a phone, the saved builds' compare keeps each row's header in view as it scrolls, so a row that differs is told by its words at every build, not by its tint alone (F37, #160, D-515).
- An element another plugin adds above the cards on `cbuild:rendered` no longer moves a width's late answer: the event comes in the task that draws the answer, not a frame later (F39, #162, D-517).
- My builds stays in the account's column beside a theme's sidebar: where the column is narrower than 32rem, as Storefront's is at a tablet's width, each build's cells stack under their column's names. The table had run out under Storefront's sidebar, which covered Open (D-528).

## [1.3.0] - 2026-11-26

### Added

- **Compare saved builds** under My builds (#136, D-411): tick up to three builds and see them side by side in one table, a column a build, at today's prices. The rows whose parts differ say "Differs", and the gap between the totals is said in words, both tinted too. A part changed since the save is named as reopening names it (D-254). On a phone the table scrolls sideways in its own region. It is the query parameter `cbuild_compare`, sent as `cbuild_compare[]`, on My builds' own endpoint; nothing is stored, and only the customer's own builds are read.
- **The part picked is outlined on the board** for 600 ms, each of its layers, by transform and opacity alone; under reduced motion or a kit's subtle Motion it shows at once and fades, with no movement. The build's sentence still says what changed (#138, D-413).
- **Wheel guide** (1.3.0), a section of a kit's Build tab: the smallest and largest wheel the guided start recommends for each riding style, street, skatepark, bowl and transition, and cruising, 40 to 90 mm. Kept as `wheel_guide` in `_cbuild_settings`; a kit without one, or a style left empty, has the builder's sizes from published wheel guides: 50 to 54, 53 to 56, 55 to 58 and 59 to 65 mm (#134, D-400).
- **Help me choose** (1.3.0), at the builder's start: a shoe size from the kit's width guide, where the shopper skates and a budget, each optional, in a GET form that works without JavaScript, with Skip from the questions and from the builds. The answers recommend a deck width, wheel sizes from the kit's wheel guide and up to three ready builds, budget, mid-range and high-end, from parts in stock that pass the fit engine whole, each with its total and why. As many as the shop can make, never one that fails fit; a budget keeps the builds within it, or the closest, said to be over. The answers travel in the build's link alone, as `cbuild[_guide][…]`, and are stored nowhere. `cbuild_guided_start` answers with the width and wheel sizes after the kit's settings (#134, D-401, D-402).
- **Ready builds' picks and ratings on the cards:** a part a ready build shown picks says "Picked for Street", and a part with reviews shows a star and "4.5 (12)" beside its price, read as "4.5 out of 5, 12 reviews", from WooCommerce's own rating and count, wherever the shop shows ratings. A card with both is one line taller at most, so a screen holds as many plain cards as before. The state route's answer gains `presets` on each option and `rating` on each card; nothing is renamed (#137, D-392, D-393).
- **A thumbnail on each part's row in the review,** the picture its card shows, in the same file, in a 3rem square kept on a row with no picture. Decorative (`alt=""`), and a part another plugin flags is flagged there too: the class `cbuild-review__photo` takes `cbuild_part_classes`' answer, as its row does (#132, D-403). The deck's thumbnail, where it is its layer image, is also `cbuild-review__photo--drawn`, as its card is `cbuild-card__photo--drawn`, so a plugin that flags only a deck's layer image blurs it and leaves a photo sharp (D-398).
- **Smart swaps** (#135, D-394 to D-397):
  - the state route's answer gains `swaps`: on the review the same board for less, then each picked slot's part for less and the next better one; on a step its own pick's. Each is checked whole by the fit engine, in stock, with the change to the total it makes, tax, fee and build discount counted. The deck is never swapped;
  - **Rank in its slot**, a group on a part's Part specs and on each variation's: `_cbuild_rank`, a whole number, higher being better, which "better" follows; a slot with no rank goes by price. A variation with none takes its product's, and the filter `cbuild_part_rank` answers last;
  - in the builder: the same board for less at the top of the review, each slot's swaps under its review row and on the picked card, each a link that works without JavaScript; after a swap a notice says what it swapped, with Undo, which puts the build back, and focus goes to it, then back to the swap after Undo. A plain card is as tall as before (D-397);
  - **Offer smart swaps**, a switch in a kit's Build tab, `swaps` in `_cbuild_settings`, on by default and for a kit saved before 1.3.0; off, no swap is offered or shown. The filter `cbuild_swaps` answers after it;
  - the state route's `Server-Timing` to a shop manager names `cbuild-swaps`.
- **Shown in the builder** (1.3.0), a group of a kit's Build tab, Layout section: **Help me choose**, **Ready-build picks on cards** and **Ratings on cards**, kept as `guide`, `picks` and `ratings` in `_cbuild_settings`, each on by default and for a kit saved before 1.3.0, each box sending 0 unticked so a save without the field keeps the kit's. Off, the builder draws none of that feature and leaves no room for it; ratings stay off while WooCommerce's star ratings are. The filters `cbuild_help_me_choose`, `cbuild_card_picks` and `cbuild_card_ratings` answer last (D-409).
- **A place above the cards for other plugins** (1.3.0): `cbuild-step__above-cards`, an empty element just above a step's card list, which the builder renders on every step and never draws into, so another plugin's element there, such as a notice about the cards, stays through every redraw and comes in with the cards. Mature Content asked for it: its notice there adds 0.067 of layout shift to a width press on a phone, against 0.155 first in the step's form (#151, D-407).

### Changed

- **Development:**
  - The layout-shift browser tests can hold the state route's answer a second, as the demo's host takes, with a theme's header above the builder, and count the builder's own shifts (`tests/e2e/support/held.ts`, D-406).
  - CI's update job updates from every release from 1.0.0 on, and from 0.1.0 and 0.9.0, with `npm run upgrade:all -- --sample`: from every release it took 16 minutes (#144, D-414). `npm run upgrade:all` alone still updates from every release.
  - `npm run upgrade` and `upgrade:all` read an old release's own browser fixture from its tag file by file: from 1.2.0, `.gitattributes` keeps `tests/` out of `git archive`, so the update from 1.2.0 found no fixture and failed (D-414).
  - `npm run upgrade` runs every waiting job after the update, once no queue runner holds a batch. On a loaded machine an earlier release's runner still held its batch, WP-CLI's runner would not start beside it, and the five jobs listed were that batch's, so the update's own job for the grip was never run and the run from 0.7.0 failed (D-427).
- **Every step's cards put the part's picture beside its words,** in a square 5rem box, as the deck step's compact cards do: two to four times as many trucks, wheels, hardware and grip in a desktop's screen, and a phone's as before. The chosen card's tick sits on the picture's corner. The deck step's cards are as they were (#131, D-391).

### Fixed

- My builds and its compare keep their styles on a theme that dequeues WooCommerce's stylesheet, as Kadence and Storefront do. On a phone the compare's table scrolls in its own region, so every build is reached, with its columns, the Differs mark and the row tints, and each row names its build. A part's row on an order's page stays indented under its kit (D-450).
- Help me choose reads a budget as it is typed: "$150", "150.50", "1,000" and "1 000,50 $" are read, a decimal amount rounded to a whole one. A budget that is still no amount is left out and the builds say so: "Your budget was left out: type an amount, such as 150." It had been dropped with no word (D-433).
- After a smart swap a screen reader hears what it swapped once, from the notice that takes focus; the status says the build and its total alone (D-432).
- Smart swaps cost the state route no product loads: each part's rank is kept with what is kept of it, so the review with every slot picked answers in about 66 ms at 2,000 parts, where it took about 620 (D-434).
- A build Help me choose recommends, and a ready build's tile, shows its whole picture. A deck with a photo showed the shop's square thumbnail on its tile, the middle of the deck alone; a tile now takes the photo in the shop's single-product size, which WooCommerce never crops (D-461).
- A list the builder says is joined in its own words, in every language. In French the swap notice read "Échangé : wheels et .hardware.", from WordPress's own French for joining two, and three had a comma before "et". In English a list of three or more has no comma before "and", as the share card's "8.5″ complete: Deck, Trucks and Wheels" (D-460).
- A card's rating writes its average as the page's language writes numbers, "4,5 sur 5" in French, where it took the shop's separator for prices (D-435).
- "Build your own at" a width, under Help me choose's builds, asks search engines not to follow it, as every link into a build does.
- "Build a complete with this deck" reads on a theme whose row colours its links. In Add to cart's fill it takes the outline whatever its words, and words that read below 4.5:1 on its fill take Add to cart's, or black or white. On the demo it was cream on Add to cart's yellow, 1.20:1 (#149, D-416).
- The bar's Back and Next keep their own padding and size under a theme's rule for every button, so on a phone they stay beside the total. Storefront's button padding put them under it, and the bar was 259 px tall at the review on an iPhone 13; it is 206 (D-417).
- The bar's delivery and arrival lines at the review on a phone take no theme's paragraph margin. Kadence put 32 px under each, 64 px of a 198 px bar on an iPhone 13 (#150, D-417).
- A ready build's tile keeps its lines close under a theme's paragraph margin. A margin like Kadence's for its content's paragraphs made each tile 96 px taller (D-418).
- The builder's paragraphs, headings and lists keep their own spacing under a theme's margins for its content's words. A margin like Kadence's put 32 px under each line of the review, the guide's questions, a step's lead, the stage's words and the change panel, and the review's last line sat 144 px lower. On Twenty Twenty-Five the stage on a phone is 18 px shorter before a pick, since WordPress's margin for a figure no longer reaches it (D-419).
- A width pressed on the deck step no longer moves the step when its answer comes late, as on a slow host: the step's lead and "Help me choose" go at the press, as the answer takes them, and on a desktop the brand chips keep to their one line until they are folded again, where they had shown a second line for a frame or two. On the demo a width press counted 0.130 of layout shift on an iPhone 13 and 0.099 at 1440 by 900 (#147, D-405).
- A build Help me choose recommends showed its deck's layer image, where the deck has no photo, without the mark a card gives it, so a plugin that blurs a deck's layer image alone, as Mature Content does, left it sharp on the tile. The tile's picture is now `cbuild-preset__photo--drawn` where it is the layer image, a class named in HOOKS.md (D-408).
- My builds names each build on a phone. WooCommerce's small-screen styles hid each row's header, the build's picture and name, so a phone showed each build's total and buttons with nothing to say which build they were for (D-412).
- **A deck's card after a width is about 150 px again, not 230:** a deck sold in more than two other widths says how many, as "Also in 6 other widths", in place of listing them over three lines; one or two are still named. The stock sits beside the price where the line has room, and the deck's picture keeps its 7rem box on a theme that sets `img { height: auto }`, as Kadence and Storefront do, where an upright deck was drawn 211 px tall, and 1,500 px before the script ran. Under a theme's 129 px header, the first view after a width holds a whole deck on Twenty Twenty-Five, Kadence and Storefront (Cowork's 1.2.0 F31, #148, D-399).

## [1.2.0] - 2026-11-25

### Added

- **Builder page**, in a kit's Build tab, Layout section, under "Where shoppers find it": `builder_page` in `_cbuild_settings`, a published page that holds the kit's Builder block. The kit's page, "Build a complete with this deck", the cart's Edit build, My builds' Open and the state route's links go there, checked each time they are made; a page unpublished, locked or without the block sends shoppers to the kit's own page. A kit saved before 1.2.0 has none (#113, D-348).
- **Show "Build a complete with this deck" on its parts' pages**, in the same group: `start_button` in `_cbuild_settings`, on unless unticked. Off, the kit places no "Build a complete with this deck", and the next kit by menu order that offers the part may (#115, D-349).
- **Width guide**, a section of a kit's Build tab: up to twelve rows of a shoe size and deck widths, added and removed by keyboard, the builder's rows back with one box, or the guide hidden.
  - Typing in a row unticks that box, and a screen reader hears it. Without the page's script, rows typed while it is ticked are not saved, and the tab says so.
  - Kept as `width_guide` in `_cbuild_settings`; a kit without one shows the builder's rows as 1.1.0 did. Shoe sizes pass through `cbuild_kit_text` (`width_guide_shoe`), and `cbuild_width_guide` still answers last.
  - A hidden guide is gone from the page and from the state route's answer (#114, D-350).
- **Assembly time in business days**, beside the lead time in a kit's Build tab, Assembly section: `lead_days` in `_cbuild_settings`, a count or a range from 0 to 60, typed as "2-4", "2 - 4" or "2–4" and kept as "2-4", in any script's digits: "٢-٤" is kept as "2-4" (#142, D-375, D-389).
  - `cbuild_arrival_estimate` and `cbuild_delivery_line` get `lead_days`, `parts` (slot key to part ID) and `quantities` (slot key to how many one build takes) in their `$context`.
  - The order's `_cbuild_snapshot` keeps `lead_days` as sold. It is empty for a build that is not assembled.
  - Additions only: no key is renamed or changes meaning, and `schema_version` stays 1.
- **Not offered in the builder**, a box on a part's Part specs and on each variation: `_cbuild_not_offered`. Ticked, the part is left out of every kit as `cbuild_part_available` returning false leaves it out, and the filter still answers last; a variable product's box keeps out its variations. The part stays in the shop, and the Catalogue check lists it apart as `part_not_offered`, not as a fix (#116, D-351).
- **A settings document of its own:** a kit's settings from 1.2.0 on are `_cbuild_settings` (`schema/kit-settings.json`), which 1.1.0 never reads, so rolling back to 1.1.0 leaves every kit readable; `_cbuild_layout` keeps 1.1.0's keys. Its schema lets through a key it does not know, so a later release adds its settings there (D-354).
- **For other plugins** (#143, D-376):
  - a DOM event, `cbuild:rendered`, on the builder's element, bubbling, with the kit and the step, once the builder is hydrated and once after each answer it draws, never for a pick or a key before its answer;
  - `.cbuild[data-ready]`, the sign the builder has hydrated, for a script that loads after the first event;
  - the classes `cbuild-card`, `cbuild-card__control`, `cbuild-picture`, `cbuild__stage` and `cbuild-step`, named in HOOKS.md as API, with the last child of `.cbuild__stage` and the first of `form.cbuild-step` kept for another plugin's element through every redraw.
- **The deck step's time, placed:** the state route's `Server-Timing` header to a shop manager names the answer's phases after its time and queries: `cbuild-shelf`, `cbuild-cards` and, on the deck step, `cbuild-boards` (#125, D-365).

### Changed

- **`schema/order-snapshot.json` is open:** it closes no object with properties, as `schema/state.json` does not, so a plugin that checks `_cbuild_snapshot` against it accepts the keys a later release adds. 1.1.0's closed schema refuses a 1.2.0 snapshot, which has `lead_days`; check against 1.2.0's. The plugin's own tests still fail on a key the schema does not describe.
- **Site Health's "composed pictures" test** names the parts whose layer images have no resized copies, up to five, beside how to make them (#129, D-372).
- **`cbuild_builder_url`'s `$url`** starts from the kit's Builder page, where it has one, and the filter still answers last (#113).
- **Development:**
  - StrykerJS's floor on the builder's store goes from 90 % to 95 %, once tests took its score from 92.90 % to 98.99 % (D-379).
  - Markdown is linted with markdownlint-cli2 0.24.0 (`npm run lint:md`, in `npm run check`, CI, a workflow for changes to the docs alone, and the pre-commit hook). The docs' 183 findings are fixed, 67 bold lines among them now real headings (#111, D-345).
  - A `.gitattributes` keeps line endings LF and binaries binary, marks generated types and docs for GitHub, and makes `git archive` hold what the release zip holds; gate 19 keeps its export-ignore list equal to `.distignore` (#112, D-346). Gate 20 fails a merge's conflict marker left in a file (D-347).
  - Lighthouse CI takes the median of five runs a page, not three (#75, D-344). A browser test whose builder never sets its ready mark reports the page's errors and whether the Interactivity runtime finished loading (#93).

### Fixed

- In a kit's Build tab, a wrong Builder page, width guide or assembly time in business days is refused alone, and the kit's other settings are saved. One wrong field threw away all four, and the notice named them all; it now names the field refused and leads to it (D-385).
- A Build tab field that was not saved is marked where it is, by a border in WordPress's error red twice as thick as a field that saved (D-386).
- The Build tab's lists are as wide as their longest option, up to the field, so "Search in the steps" shows its options whole on a desktop (D-387).
- **"Build a complete with this deck"** on a theme that draws it as Add to cart's twin takes Add to cart's colour as its outline only where it reads at 4.5:1 against the page, else Add to cart's words, else stays the theme's own button: on Kadence with a light accent its words read 1.56:1. Focused, it shows the theme's own focus mark, whether an outline, a shadow or a background (D-377).
- **A press moves nothing when the state route answers late.** A width folds its question at the press, Next is asked ahead once it lights and shows its step at the press, and the lines a pick's answer brings or takes away (the estimate, each card's price against the pick, its recommendation, the ready builds) keep or give up their place at the press. Held back 800 ms, a width, a deck, Next and a truck now shift nothing on a desktop or a phone; on a phone a width shifted 0.100 and a deck 0.124 (Cowork's 1.1.0 F20, #118, D-355, D-356).
- **The bar on a blank build** holds no empty line for the estimate, which can't have one yet. The deck step's first view after a width now shows four whole decks at 1440 by 900 on Kadence and two on Twenty Twenty-Five; the empty line had covered them. The line appears at the first pick's press, so the estimate its answer brings still moves nothing (D-374).
- **A pressed deck's board** is drawn at the press, once its image is decoded, while the rest of the picture keeps its cue until the answer; a deck the answer refuses is put back, and the error summary says why (#121, D-357).
- **A mouse press before the script ran** now goes through: one that went down before the builder's script ran, and came up after, was lost (Cowork's 1.1.0 F22, #120, D-363).
- **A 10 s limit on the state route.** A request that hung kept the builder busy until the browser gave up. Now the step keeps what it shows and says "The shop did not answer in time. Try again in a moment.", in the page's language. A width pressed when the limit or the rate limit stops it asks the width question again, with focus on the width pressed (D-364).
- **On a phone held sideways** the board is now drawn at 299 by 76 px or more (400 by 100 on most themes), beside the picture's heading and its side buttons; it was 47 by 13 under them. The heading no longer sits over its side line (#119, D-359).
- **The deck step after a width** drops its "Start with a width" line, and Sort sits on the brands' line, so a desktop's first view holds a whole row of decks or two (#122, D-360).
- **The phone rail** keeps the page's gutter at either end where the row has room, and the current step's name sits above the rail's border on Kadence (#123, D-361).
- **A search or chips that list nothing** show no Sort and no "Showing 0 of 0", with the script and without it (#124).
- **Each step opens on its part's side of the board:** the hardware step now shows the top, where the bolt heads are drawn, as the grip tape step does, and the other steps and the review show the underside. A turn lasts until the shopper changes step; it was kept on every later step (Cowork's 1.1.0 F27, #127, D-367, D-368).
- **The side is chosen with two buttons,** Underside and Top, the side shown pressed, filled, bold and ticked. The one button read "Show the top" whichever side was shown, and looked the same either way (Cowork's 1.1.0 F28, #128, D-369).
- **A grip with no spec in the index, or wheels with none,** now get their layer image's resized copies at the sizes the picture draws them, and the board's top draws the grip from its WebP copy. They got none, so the top loaded the full-size image, and neither "Read every part again" nor Site Health saw it (Cowork's 1.1.0 F29, #129, D-371).
  - The update to 1.2.0 queues the index job of each such part, so the copies are made in the background with nothing to press (D-373).
  - The jobs are due five minutes after the update, so a queue runner the earlier release had already started can't claim them and run them with its own code, which made no copies (D-378).
- **A compact deck card** keeps 16 px or more between the deck and its words, the builder's gap; it kept the theme's smallest step, about 7 px, and the words pressed against a tall deck. The cards keep their rows (#130, D-377).
- **"Build a complete with this deck" is the theme's own button,** the page's second one. It carries `wp-element-button`, so a block theme such as Twenty Twenty-Five draws a button, not an underlined link, and it takes Add to cart's font weight and height. Where the theme draws both buttons alike, as Kadence does, it is outlined in Add to cart's colour (#133, D-377).
- **The builder's muted words keep 4.5:1** on a theme whose text is already near it, as Storefront's is: "Total", "Show the parts", the deck step's lead, a ready build's description and the picture's side line now read at 4.5:1 or more; they read at 2.95:1. Every other theme's look is unchanged (D-380).
- **A build's Add to cart keeps the cart in the session** before the add answers, so a cart page opened straight after holds the build; it read empty while WooCommerce saved the session at shutdown (#108, #51, D-352).
- **The phone bar is whole at first view** on a page that holds the kit's Builder block under its title: on Kadence and Storefront up to 59 px of it was under the screen's foot once a part was picked. It now sticks from the builder's top, not the panel's (D-382).
- **"The shop did not answer in time"** and the rate limit's words are drawn over the bar, in the panel's column, so a phone scrolled to the card pressed sees them, and nothing moves as they come. They were drawn at the builder's top, off the screen, and at full width with no gutter (D-383).
- **The full-width builder keeps the page's gutter on a phone:** the picture, its heading and the bar's total and buttons sit as far from the screen's edge as the step's words, the theme's own padding and never under 16 px. They were 7 px from the edge on Kadence and 10 px on Twenty Twenty-Five (D-384).
- **"Build a complete with this deck" lines up** with the quantity and Add to cart on Twenty Twenty-Five, where WooCommerce's add-to-cart form block set it 4 px in (#133).
- **In Firefox, a card focused from the keyboard** after a press of the dimmed Next is scrolled clear of "Choose your deck first.", and of the limit's words, over the bar. A card whose foot fell under the words, above the bar, stayed partly covered (D-388).

## [1.1.0] - 2026-11-24

### Added

- **The motion** (spec: Milestone 11; D-305):
  - The deck settles onto the stage, the trucks and wheels slide on, a swapped part settles, the stage's photos close over a part removed, the grip lays down nose to tail, the board turns over like a card, the total counts to the new amount, the panel slides the way the shopper goes, and Add to cart sends the board toward the Mini-Cart.
  - Each moves `transform` and `opacity` alone and is cut short by the next press.
  - Under reduced motion or the kit's subtle, each is a fade of 150 ms or less (D-256), and where the browser has no view transitions a step changes at once.
  - The state route's view carries `money` (the total in minor units and the currency) for the counting total (D-257).
- `--cbuild-grip-size`, a CSS custom property the builder sets on the top's grip layer: its sheet's size against the deck (F18, #103, D-307).
- `--cbuild-panel-shift`, a CSS custom property read on `:root`: how far, and which way, the panel slides as a step crosses over (`16px`).
- **Motion**, in a kit's Build tab, Layout section: `motion` in `_cbuild_layout` (`schema/kit-layout.json`), `playful` or `subtle`. A kit saved before 1.1.0 is playful. On subtle the builder's root has `cbuild--subtle` (spec: Settings, D-256).
- A `Server-Timing` header on the state route's answers to a shop manager: the route's time and its queries, to measure it on a real host (#90, D-304).
- **A deck swap that answers at once** (D-308):
  - A deck's board image is fetched while the pointer rests on its card, a pick made by a press, a tap or a click asks the route at once (the arrows still wait 150 ms), and the old board stays whole until the new one's image is decoded, at most a second.
  - A pick that keeps the shopper 300 ms dims the picture with a line running along its foot (the dim alone under reduced motion), and the picture has `aria-busy` while it waits.
- The state route's `options[].board`: on the deck step, the board each deck would draw alone (its width, length and deck layer), or null (D-308).
- **`cbuild_composed_layer`, a filter for each part's layer in the composed pictures.**
  - `cbuild_composed_layer`, a filter that draws each part's layer in a build's composed pictures as it is, blurred or left out, asked for each use (`cart`, `share`, `email`), so another plugin can blur a flagged deck on the share card a link preview shows to anyone and leave the shopper's cart and emails as they are.
  - The answer is in the picture's name, so a flag set after a picture was drawn draws it again, and the one before is no longer shown (Cowork's 1.0.0 review, F19; #105; D-309).
- `cbuild-preset__photo`: a ready build's tile picture takes the `cbuild_part_classes` of each of the build's parts, merged, so a flagged deck blurs the tile that shows it (F19, #105).
- The state route's `picture.items[].large`: the part's photo uncropped, at the shop's single-product size, or null (#82, D-303).
- **Show ready builds**, in a kit's Build tab, Presets section:
  - `show_presets` in `_cbuild_layout` (`schema/kit-layout.json`), on unless unticked.
  - A kit saved before 1.1.0 shows its ready builds.
  - Off, "Start from a ready build" is hidden on the page, each of the state route's `presets` says `shown` false, and the ready builds are kept as they are (#104, D-315).
- `cbuild-chips__more`, `cbuild-chips__more--idle`, `cbuild-chips__chip--past` and `cbuild-chips__options--row`: the brand chips' "N more", its state with nothing to open, a chip past the row, and the brand row (#98, D-314).
- The state route's `presets[].at`, each ready build's place among the kit's, the value `cbuild[preset]` takes, and `presets[].shown`, whether the builder shows its tile (#104, D-336).
- `cbuild-cards--compact`, on the deck step's card lists, and `cbuild-card__photo--drawn`, on a card's picture drawn from the deck's layer image (#99, D-322).

### Changed

- **Compact deck cards** (Cowork's 1.0.0 review, F14; #99; D-322): the deck step's cards show the deck small and upright from its layer image (or its photo), then its brand, name, price and "Also in…" or "Only in…", two columns on a desktop so six show at once, one on a phone.
- **The brand chips in one row** (Cowork's 1.0.0 review, F13; #98; D-314):
  - On a desktop the brand chips sit in one row under the search, the brands with the most parts first, and "N more brands" opens the rest in place with focus on the first new chip; a chosen brand always shows, phones keep the Filters fold, and without JavaScript every chip shows.
  - The row is one line from the first paint, so folding it moves nothing.
- **Only whole ready builds are offered** (Zach's R1; #104; D-315):
  - A ready build with a part that's gone, sold out or no longer fits is left out of "Start from a ready build", and the state route's `presets` lists it with `shown` false, at its place as before (D-336); the Catalogue check still lists it as `preset_broken`, and a `cbuild[preset]` link still opens it, its refused part named in `refused[].message`.
  - This replaces D-151's note on the tile.
- **Next waits for a pick** (Cowork's 1.0.0 review, F15; #100; D-310):
  - Until the step has a pick, the footer's Next is dimmed and `aria-disabled`, still in the tab order, and a press says what is missing beside it ("Choose your deck first.") instead of reloading the step with an error summary.
  - A step that needs no pick is never dimmed, and without JavaScript the form is sent and answered as before.
- **A phone rail that shows the whole build** (Cowork's 1.0.0 review, F16; #101, D-330):
  - On a phone every step is in one row that never scrolls, the step shown with its name and the others as numbered pills, 44 px across, each with its name as its tooltip and for screen readers.
  - From 26rem the name sits in its pill; narrower, under it.
  - This replaces D-270's three steps; the desktop rail is unchanged.
- **Grip is its whole sheet** (Cowork's 1.0.0 review, F18; #103; D-307):
  - A grip's layer image is the sheet shot flat from above, drawn once on the board's top at its real size (`grip_width` by `grip_length`, 9 by 33 in where none is given), centred on the deck and cut by the deck's outline, under the bolt heads, so a printed sheet's artwork shows.
  - Its save check asks for two pixels to the millimetre of the sheet, 458 px across or 1,677 along, with no transparent corners.
  - The state route's `picture.top` gives the grip the sheet's box.
  - A 1-inch swatch saved under 1.0.x is still repeated nose to tail.
- A step's crossing no longer animates the size of the panel or of the rail's current step: they take their new size at once and their content slides by transform, so every moment runs on Chrome's compositor (D-306).
- The state route's `currency.decimal_separator` and `currency.thousand_separator` are plain text with no HTML entity, as `format` is; a shop that set `&nbsp;` gets the character (#87).
- The builder asks the state route for its view alone (`_fields=view`), about half the bytes on a long step; the route's answer is unchanged for anyone who asks without it (#89, D-302).
- A chip's spoken label and Show more's status name no part: "Hoser, 9" and "30 more shown, 60 of 88." (#84).
- Development: up to three checkouts each run their own pair of sites (`tools/lane.sh`, D-311); /verify measures the integration suite's lines with pcov, about 2.7 times faster (D-312); `composer hooks` turns on a pre-commit hook that fixes formatting on staged files (D-313).
- Development: the newest leg runs WooCommerce 11.3.1. Its Store API session guard's PHP 8.5 deprecation (woocommerce/woocommerce#71224) is let through for the one checkout request that meets it, and every other deprecation still fails the suite (#95, D-332).
- Development: CI runs the newest integration suite in three shards, and `Integration (newest)` checks that they ran every test class once and still applies the 95 % line floor to both suites together (D-323).
- Development: `composer focused` (`tools/focused.sh`) runs only the integration and browser tests that cover what changed, and says why, before the full /verify; `--dry-run` prints the commands (D-324).
- Development: the paint and motion speed tests start once WordPress's emoji polyfill is done with the page; the budgets are unchanged (#49, D-325). axe reads the error summary in Firefox again (#36, D-326).

### Fixed

- Where motion is reduced or the kit's Motion is subtle, a slow answer dims the board by a short fade alone, with no running line.
- Updating from 0.7.0 or later through the upload screen no longer stops on the composed pictures: a request still running the old release builds them as that release did (D-208).
- On a phone held sideways, Show the top sits beside the stage's heading, so the board keeps a row of its own and is never drawn under the button.
- A pick no longer moves the step's cards: the step's recommendation still comes first once it, or another card, is picked, rather than the cards going back to best sellers and name, and a tie is broken by the parts' IDs (D-340).
- On Storefront in Firefox, Show the top was drawn under the board and a pointer could not reach it: the theme's rule for a figure no longer takes the picture's grid away (D-321).
- The step's cards no longer move up as the builder loads: the search's and the chips' submits, there for a page with no script, are out of the flow from the first paint where the script will run, and come back if it never does (#107, D-331).
- If the builder's script never loads, the brand row shows every brand after 4 s rather than its first line alone, and the line that says a picture is on its way stops after four runs, the board staying dimmed (D-328).
- A theme's own styles for fieldsets, buttons and headings, such as Kadence's, no longer box the builder's questions, fill Filters and Show the top, show Filters on a desktop or push the step's heading down (Cowork's 1.0.0 review, F11; #96; D-321).
- Board size keeps the board at 60 % (large) or 50 % (balanced) of the width on every desktop screen, and the panel's contents stay 40rem wide at most (F12, #97, D-321).
- On a phone, Show the top no longer covers the board's tail: the button has a row of its own under the board on the stage at every width, kept while there is no top so nothing moves (Cowork's 1.0.0 review, F17; #102; D-320).
- After a new width, the picked deck moves to its look in that width, and the status says so: "Hard Hat is now 8.5″." Where the look isn't made in that width, the pick stays and its card says "Picked in 8.25″. Not made in 8.5″." (#81, D-301).
- A mouse press held while the builder hydrates goes through, on Chromium and WebKit (#80).
- On a desktop in WebKit, a panel scrolled while the builder hydrates stays where the shopper left it, rather than going back to its top (#94, D-333).
- A search or chip that lists nothing says so alone; the fit sentence is for a list the rules empty (#83).
- A deck with no layer image shows its photo in the board's place, at the board's size and uncropped, with the other parts' labelled photos under it on a desktop; on a tablet or a phone the stage scrolls with the page until there is a part to show (#82, D-303).
- A slot's label inside a sentence no longer needs mbstring's case functions: without them a letter outside ASCII keeps its case, and a new grep gate holds every such call to a fallback (#72).
- A ready build whose part the kit no longer offers opens on one line for its slot, naming the part as its tile does (#85).
- A build link keeps a `nofollow` the site or another plugin set, through WordPress's robots and through Yoast (#88).
- "Back to the shop" and "Sign in to save this build" have a phone's 44 px target (#86).
- Until a build's share picture is drawn, a link preview no longer shows the photo of a deck another plugin blurs or leaves out of it, and the cart and My builds no longer stand the deck's photo in for a picture that blurs it (#106, D-309).
- On Kadence and Storefront, Next is dimmed until the step has a pick, also while it has focus or the pointer is over it: the theme's rules for every button had kept it lit (#100, D-310).
- On a kit's own page, a deck shown by its photo stays in its place on the stage: the photo no longer runs under the deck's caption or the other parts' tiles (#82, D-303).
- On a phone, what a press of the dimmed Next says sits above the bar and no longer covers the total's estimate (#100, D-335).
- On a phone and a tablet, Show the top sits under the board on Kadence and Storefront too, and the labels of the parts with no layer image are under the board, as on a desktop (#102, D-320).

## [1.0.0] - 2026-11-20

### Added

- **The specs CSV's `layer_image` column.**
  - An export writes the file name of each part's own Layer image; an import sets it by attachment ID or file name, held to the Layer image field's rules, with a refusal in the field's own words.
  - An empty cell leaves a product's image as it is and gives a variation its parent's.
  - WP-CLI's `cbuild specs` takes it too (D-287).
- Message codes for parts a step hides because the kit can't supply the riser they need (D-245): `riser_not_in_stock`, `riser_no_bolts` and `riser_no_slot` on wheels, and `riser_bolts_short` on risers.
- The `bearings_included` spec on wheels, in Part specs and the CSV. Wheels that carry it fill the kit's Bearings slot, and R5 blocks a separate bearing with the code `bearings_included` (D-246).
- **The state route's `shelf`:**
  - The current step as cards, one per look, with the chips, the deck's width question, a page of 30 and the sold-out looks (D-264).
  - The route takes `width`, `chips`, `q`, `sort` and `from` for it, and a build link carries them as `_width`, `_chips`, `_q` and `_sort`.
  - A search is ranked by Creative Search where it answers `csearch_ranked_ids`, and matched by the builder otherwise (D-248).
- **The deck step asks the width first, and steps get search, chips, a sort and pages.**
  - The deck step asks "What width do you ride?" first, one button a width with how many decks it has in stock, and lists that width's decks; a build that holds a deck starts at its width.
  - A step with more than 40 parts has a search box, one with more than 12 has chips, and every step has a sort, a page of 30 with "Show 30 more", and its sold-out parts folded under "Show N sold out".
  - Each works without JavaScript; with it, the step changes in place and focus stays on the control used (D-266).
- `--cbuild-bar-size`, which the builder sets on the page's root to the bar's height while the bar sticks over the page.
- On the state route, each look of the `shelf` names its product (`name`), its `brand` and what tells it from the product's other looks (`look`), and an option's `delta` says its `change` as a card does under the full price (D-249, D-273).
- **A kit's page takes the page's width (D-274).**
  - In a block theme it takes a template of the plugin's, "Skateboard kit", which the shop can edit in the Site Editor; in a classic theme the builder sits before the product's summary, whose title and form go.
  - The builder prints the product's name as the page's h1 where it takes the theme's title's place, and has a link back to the shop.
  - The Builder block gains `title`, and a block with no kit on a kit's page is that kit's.
- `--cbuild-top`, for a theme's sticky header to keep the stage and the panel clear of it, `--cbuild-stage-height`, the stage's height on a phone, and `--cbuild-stage-size`, which the builder sets to how far down the screen the stage reaches, so a control in focus is scrolled clear of it.
- A signed-in customer's deck step opens on the width of the deck in the build they saved last, where the kit offers it; a width asked for, or the deck the build holds, comes first. Nothing is stored for it (spec: The deck's width first; D-242).
- **A search that lists nothing says why and offers the way on:**
  - "No 8.25″ decks match Rascals. Rascals comes in 8.5″." with a button to each width; "2 parts match, but they don't fit your build." with See why, which opens the hidden parts; or "No trucks match zzz." with Clear search.
  - The state route's `shelf` gains `elsewhere` and `hidden_matching` (spec: Search).
- **A saved build that has changed says what changed when it is opened.**
  - A saved build that has changed since it was saved opens from My builds on "Your build has changed" before its review: each part gone, sold out or no longer fitting, with the closest part that fits in its place; each new price, "Independent 149 trucks: $59.00 when you saved, $64.00 now"; and the total then and now.
  - Use these takes the replacements to the review, and Choose myself opens the first changed step.
  - Save build keeps each line's price and the currency beside the picks; a build saved before 1.0.0 shows the parts alone (spec: A saved build that has changed; D-254, D-278).
- **A kit's Build tab has a Layout section:**
  - The stage on the left or right of a desktop, the board large (60 %) or balanced (50 %), and the steps' search, Creative Search where it is active or the builder's own always.
  - It is kept in `_cbuild_layout` (`schema/kit-layout.json`); a kit with none has the defaults (spec: Settings; D-255).
- **The state route's answer gains four fields.**
  - The state route's answer gains `photo` on each card and picture item, whether its image is the part's photo or its layer image, `bearings_included`, `currency` (how the shop writes a price, for milestone 11's totals) and, for a build link carrying `_saved`, `reopened`: what changed in a saved build and its prices then and now.
- The Catalogue check says which variations share a photo, and so a card, in a list of its own (`look_shared`, D-281).
- The risers step says why it appeared: "Your 58 mm wheels need ¼″ risers with these trucks."
- A step lists 500 looks at most, page by page, as a reload keeps; search and filters narrow past it.
- On a phone the step's filter chips fold behind a Filters button, which says how many are chosen, so the cards come first; without JavaScript they show as before (spec: Phone).
- The picked card is followed by its sizes, "Size for Retna Cruiser, Mint", where nothing in the build decides the size, as wheels' diameter. Each size is a pick of the step; the route's looks gain `sized` (spec: One card per look; D-279).
- "Build a complete with this deck" after a deck's add-to-cart form opens the first kit by menu order whose first slot offers it, with the deck picked and its width with it. `cbuild_start_button` chooses the kit, moves the button, words it or turns it off (spec: Ways in that skip the hunt; D-253).
- **Rider builds:**
  - A preset's tile shows a rider photo set on the preset, else the build's composed picture once made, asked for as a page asks; the deck's photo until then.
  - Presets gain an optional `image` in `schema/kit-presets.json`, and the Build tab a Photo field with the media library's modal (D-252).
- "Not sure of your width?" under the deck's width question opens a guide by shoe size, after Skate Warehouse's deck buying guide, without JavaScript; `cbuild_width_guide` gives a shop its own rows (spec: The deck's width first).
- A wheel card over the trucks' limit says the riser it needs, "Needs ¼″ risers with your trucks", in place of "Fits, with a note"; each finding in the state route's answer and in the `check-build` ability's `problems[].messages[]` gains `short`, that label or empty (spec: Risers).
- Wheels sold with their bearings take the bearings step off the rail, and the review says "Bearings: Included with your wheels", changed with the wheels. "Add risers" under the review's parts opens the risers step when nothing asks for it (spec: Bearings, Risers, The review; D-246, D-276).
- A skip link, "Skip to the step", is the builder's first stop; the first deck is at most eight presses after it. "Show 30 more" says how many it added, and below 320 px the stage scrolls with the page (spec: Accessibility).

### Changed

- On a phone and a tablet the stage is about a third of the screen, as the prototype's, so the step starts in the first screen (D-284).
- The footer says "Total" over the sum (D-285).
- A heading the builder moves focus to is not outlined by a theme that outlines anything in focus; the error summary keeps its ring.
- **The Builder block is full width unless the editor chose otherwise.**
  - The Builder block is full width unless the editor chose otherwise (its `align` defaults to `full`), so a page's builder has its stage beside its steps on a desktop rather than above them in the theme's column.
  - The editor's alignment, spacing, colours and font size now reach the page, as they reach the editor; until 1.0.0 the page left them off (D-283).
- A part card with no photo shows the part's layer image, uncropped, and the chosen card is marked by a tick and a thicker border in place of the radio's circle (D-282, #68).
- The parts table gains `look` and `card` columns (schema version 7, D-289).
- The state route's `currency.format` is plain text, its space a no-break space, not `&nbsp;` (D-290).
- **The builder takes the prototype's layout (D-268 to D-271).**
  - A row of steps across the top; the board on a stage with "Your board" and the side it shows, and "Pick a deck to start" before a deck; the step beside it in a panel that scrolls on its own; and a footer pinned under the panel with the total, the estimate, Back and Next, or Add to cart.
  - On a phone the stage stays at the top, the rail shows the step before, the step shown and the step after, and the footer is the bar.
- The step's heading says its question, such as "Choose your deck", with its help under it; a screen reader hears the count first, and the page's title keeps it (D-269).
- Each row of the review shows the part's price and a Change button. The assembly switch is on the review.
- `--cbuild-card-width` defaults to `13.5rem`.
- **The prototype's card:**
  - The photo large, the brand, the product's name and the look's (such as "Mint"), the full price large, and under it, once the step has a pick, "+$12.00 over your pick", "Same price", "$8.00 less" or "Included".
  - A deck card names its other widths, "Also in 8″ and 8.5″".
  - On a phone the photo sits beside the words (D-249, D-273).
- CI runs the newest leg's other browser engines, projects, updates and visual snapshots as five jobs beside it, so a full run takes about 30 minutes rather than 95 (D-258).

### Removed

- The summary beside the steps, and with it `--cbuild-summary-width`, which set its width. The footer holds the total and the parts at every width (D-271).
- The phone bar's small picture of the board: the stage stays in view above the step.

### Fixed

- **The builder no longer holds the page for long as it starts:**
  - Each of its pieces starts in a task of its own, where the whole builder took one, which on a slow phone blocked the page for over 200 ms (D-296).
  - Its markup and behaviour are unchanged; the root element is no longer itself an Interactivity region.
- Layer image renditions are saved at their own quality, so another plugin's image quality setting cannot fail them, and a rendition that fails no longer stops the others: the part is drawn from its WebP copy or its full-size file (D-286).
- **The builder's stylesheet and script are asked for as 1.0.0.**
  - The builder's stylesheet and script are asked for as 1.0.0, so a browser or a page cache no longer serves 0.6.0's against this release's markup: the block's `block.json` still said 0.6.0, which WordPress writes on them as their version.
  - A gate holds it to the plugin's (the auditor's M10 review, 5).
- On a phone and a tablet, the control in focus is never behind the stage at the top of the screen: the page keeps room for it as it does for the bar, going back up a step and after Next (WCAG 2.4.11; the auditor's M10 review, 1).
- Enter in a step's search searches it at the width shown; it pressed the narrowest width's button (the auditor's M10 review, 2).
- Typing in a step's search no longer loses letters while an answer is slow: a key drops the answer asked for before it (the auditor's M10 review, 19).
- The Build a complete button's link carries `rel="nofollow"`, a deck's page reads only what is kept of the kit's decks, and a shop's `slot` in `cbuild_start_button` is the one picked (the auditor's M10 review, 3, 4, 11).
- Past the state route's rate limit, the step keeps what it shows and says when to try again: "Too many requests. Try again in 20 seconds.", from the route's own answer, which now names the wait (spec: Search, the rate limit). A 429 that says nothing still sends the form.
- On a tablet the board is turned on the stage as on a phone, so it fits the strip on top (D-280).
- On a theme with no colour presets, the rail's current step and a pressed chip read: their words are painted in the colour on the accent. The rail, cards and ready builds take no list numbers or indent from the theme (D-280).
- The deck step shows only its width question until a width is picked.
- **French:**
  - Names no longer follow « de » (« Annuler la suppression du montage %s », « Voir la fiche du produit %s », « Partir du modèle %s »), the bar says « Planche complète dès environ », My builds names the « Récapitulatif » step, and a card's fit label has a sentence per case, so English now has "Fits your %s deck" and "Recommended for your %s deck" of their own (Cowork; #65).
- CI stops an apt-get a timed-out Playwright install left, and repairs dpkg, before the next try (#64; D-224).
- The builder draws its own radios, a ring in its text colour on its own ground and a dot once picked, so an unpicked card no longer looks filled in on a dark theme. With forced colours the browser's radio is drawn (Cowork; #68).
- In HTML emails a kit with no photo of its own has no placeholder image on its line, alt "Placeholder", above the build's picture (Cowork; #69).
- My builds' Undo says what it undoes, "Street setup is deleted. You can undo this for 15 minutes.", since a theme can show WooCommerce's notice far from it, and the deleted build is kept for Undo 15 minutes at most (Cowork; #66, #67; D-275).
- The step rail says each step in one sentence, "Deck, done: Katie", "Trucks, current step", "Wheels, to come", where a screen reader heard the label and its state run together. Once a step has a pick, the next step is a link in the rail (spec: The step rail).
- Focus stays clear of the bar however many lines the bar takes, on a phone and in a narrow column on a desktop (D-272).
- On a phone, Next stays under the thumb when the first deck's answer arrives while the shopper is at the end of the step (D-267). In Safari too, where a pressed button takes no focus: the control under a press is kept in place first.
- Right to left on Kadence, the rail, the cards and the ready builds no longer take the theme's indent for a list.
- In Safari, Show the top turns the board when the top of the picture is scrolled off the screen. The press focused the picture, which scrolled it into view and moved the button from under the pointer.
- Part specs opens Sold in sets for any part in a slot that takes more than one unit, so a riser's Number in a set is filled in and the riser is offered (Cowork; #61).
- Saving a kit whose presets are unchanged and name a part the shop hides no longer says the presets were not saved. The Build tab says which preset holds which part, and the presets are kept as they are (Cowork; #62).
- Clear search, or Enter, pressed within the moment a search waits after typing, no longer has the search put back after it.
- A specs sheet exported and imported again keeps each part's own layer image without looking it up, so another image with the same file name no longer refuses the row, and 2,000 rows plan in under a second.
- A deleted build's Undo copy leaves the session once it is read past its 15 minutes.
- The state route answers inside its 80 ms budget again on a site with no persistent object cache: each part's look and card are kept beside its facts (D-289).
- The Layer image field's button names its part, "Choose an image for Wheels, Mint", so a page of variations has buttons of distinct names.
- A layer image named in the specs CSV is found among any number of images whose file names hold its name; the lookup stopped at 20.
- A layer image rendition that fails in its quality or resize step is logged as that step, not as the save.
- A Catalogue check's list of IDs reads as a list, "11, 12 and 13", in the site's language.
- The cards of variations that show their parent's layer image read the parent once between them.
- Site Health's Catalogue check test no longer works out which variations share a card, which it never counted.
- The Catalogue check's table and a kit's Build tab read their products in a fixed number of queries, however many rows they show.
- Counts said in Site Health, the import's progress and the saved-builds limit use the language's plural forms.
- A customer's saved builds are read to the most kept (100), and a save past it is refused by the table itself, so two saves at once can't both pass.
- A pressed filter keeps its line in the accent colour under the focus ring.
- Once a deck width is chosen, the step shows it as its first line with Change, which opens the widths again, and focus goes to that line; it listed every width.
- The step's search hint names one of the step's brands: "Brand or graphic, like Rascals".
- On a variable deck's page, "Build a complete with this deck" opens the variation chosen in the product's form; it opened the first in stock.
- On a phone, the width guide, the parts that don't fit and a card's link to its product page are 44 px targets.

## [0.9.0] - 2026-11-18

### Added

- `--cbuild-focus-contrast`, the focus ring's light bands, `#fff` (D-229).
- **Undo after Delete on My builds:**
  - The notice is followed by an Undo button, named for the build, a form that works without JavaScript.
  - The build comes back as it was, its parts, name and dates, even with a part gone since, and a second press makes nothing more (Cowork's 0.8.0 review, F3; #55; D-231).
- French (Canada), complete: `languages/creative-skateboard-builder-fr_CA` as `.po`, `.mo`, `.l10n.php` and the editor script's JSON. `composer i18n:check` requires it, and the copy gate reads it (D-233).
- `npm run upgrade:all`: the update from every published release, each with its own kits, parts and, from 0.8.0, a saved build made on it by that release, read back by this one (D-232).
- On a phone, the bar gives the estimate under its amount while one is given, "Complete from about $207.96", as the summary does on a wider screen: the summary is in the shut parts sheet there. (Cowork's 0.8.0 review, F2; #54; D-230).

### Changed

- **The focus ring has two tones.**
  - The focus ring has two tones, a dark outline between light bands, so it is seen on a dark theme and a light one alike, and it wins over a theme's own focus style on a button or a link. `--cbuild-focus` sets the outline as before, now `#000` where it took the theme's contrast colour, which a dark theme can have dark too (Cowork's 0.8.0 review, F1; #53; D-229).

### Fixed

- The test sites run WordPress 7.1.5, the release shops now run, and never update themselves: CI's 7.1.4 site updated itself in a run and was in maintenance mode under a test (D-235).
- On a network, the must-use file is written only for a network admin in wp-admin, never on admin-ajax.php or for a visitor, and a copy whose line endings changed is not written again (Cowork's 0.8.0 review, F5; #57; D-226).
- The order's picture has a short alt, "The build, as drawn", on the order's page and in HTML emails, since its parts are listed under it (F4; #56).
- The Build box says "No specs" for a part with none, not "None kept" (F6; #58).
- The millimetre unit can be translated: its msgid held PHP's escape for the no-break space (D-228). The Build tab's warning names the Part specs field "Number in a set", as the panel does.
- The canary's cart test reads the Edit build link's attributes in any order, as WordPress trunk prints them (#43; D-227).

## [0.8.0] - 2026-11-17

### Added

- WordPress's privacy tools find saved builds: the exporter and eraser `creative-skateboard-builder`, "Saved builds". A deleted account's builds go with it, and the suggested policy text says what is kept (D-220).
- On a network, a must-use file that drops a deleted site's tables and deletes a deleted account's saved builds on every site, where the plugin is not loaded too, with a Site Health test, `cbuild_network`, when it cannot be written (#8, D-220).
- The build's picture under the kit's line on the order's page and in the HTML emails, with the build in words as its alt text and alone in plain-text emails; the lead time and returns notice after the emails' order table; and the parts indented under their kit (D-221).
- **Saved builds (D-217).**
  - A signed-in customer saves the build at the review, named or not, and finds it under My builds, a new My account endpoint (`my-builds`), with its picture, its total today, the date it was saved, and Open, Rename and Delete.
  - Open goes back to the builder at the review, checked again, and Save build there updates the same build (`cbuild_saved`, read for its owner alone).
  - A visitor signed out gets a link to sign in that comes back to the build.
  - Up to 100 builds a customer.
  - The forms carry a nonce each and work without JavaScript.
- The option `cbuild_endpoints`, which makes the rewrite rules again once when the plugin's account endpoints change, so My builds answers after the update.
- **The Build box on the order screen.**
  - The Build box on the order screen, with HPOS on or off, for users with `edit_shop_orders`: each build by slot with the part, its SKU and its specs as sold, how many boards and whether the shop assembles them, and the build's picture.
  - It says where the order's lines no longer match the build: a part's line removed, a quantity changed, a line added again without the build's details, or a kit's line with no build behind it (D-219).
- **The assembly ticket:**
  - A page of its own that prints one board to a page, with the order's number, the customer, each slot's part and SKU with the specs that matter at the bench, the customer's note and a tick box per step.
  - The Build box's "Print assembly ticket" opens it, behind `edit_shop_orders` and a nonce, with no PDF (D-219).
- The bulk action Print assembly tickets (`cbuild_print_tickets`) and the Assembly column (`cbuild_assembly`) on the orders list, with HPOS on or off (D-219).
- The refund help in the Build box: Restock refunded items covers a whole refund, so where the grip is already applied the unused parts are refunded first with it ticked, and the rest in a second refund with it cleared (D-219).
- The filters `cbuild_ticket_specs` and `cbuild_ticket_steps`: which specs the assembly ticket shows for each slot's part, and the steps it lists with a tick box each, so a workshop can change either without a template (D-219).
- **The state route's `total.estimate`:**
  - What a complete board would cost with each slot's recommendation in it, priced as the total is, while a recommendation fills a slot; null otherwise.
  - The summary says it under the total, "A complete board from about $184", and the status region says it with each pick (D-213).
- The state route's `picture.top`: the board seen from the top, from the deck's own layer image's outline, with the grip filled into it nose to tail, a bolt head at each hole from the hardware's layer image, and the wheels at the edges (#46).
- **The board turns over (#46).**
  - The picture and the phone bar draw its top beside its underside and show one side: the grip tape step the top, the others the underside, and a button by the board, "Show the top" with `aria-pressed`, turns it on any step with JavaScript, after which the shopper's side is kept.
  - The board turns over where motion is allowed, and the picture's description says which side is shown.
  - The top's layers set `--cbuild-image` and `--cbuild-mask` for the stylesheet.

### Changed

- **Nothing is picked for the shopper (#45, D-213).**
  - After the deck, each later step labels its recommendation and picks nothing; the board, the total, the state route's `total` and `creative-skateboard-builder/price-build`'s `total` count only what was picked, with the board with each recommendation in it as `total.estimate` in both; `creative-skateboard-builder/check-build` says a required slot with no pick is a problem and the build not `ready`; and the review and the cart need every slot the kit requires picked.
  - Each step's parts are checked against the picks alone.
  - A card with nothing picked in its slot says its whole price.
  - Presets still fill every slot.
- Site Health's advice on missing layer image copies names the logs only when a copy failed in the last 30 days, and otherwise says that "Read every part again" makes them (Cowork's recheck of 0.7.0, N1; D-214).
- The upgrade notice asks for no manual step (D-216).
- The grip is no longer drawn as a 1 in strip on the underside: the state route's `picture.layers` drops it, and the grip is drawn on the top. The composed pictures in the cart and share cards are the underside, so a build's new picture has no strip (#46).

### Fixed

- "Read every part again" now makes the resized copies of layer images that have none, through each part's own job, and the update to 0.8.0 does the same with no step for the shop (Cowork's recheck of 0.7.0, N1; D-214).
- With Yoast SEO, a build's `og:url` keeps its brackets encoded: Yoast decodes what its filter returns, so the plugin hands it a link that decodes to the encoded one (M6; D-215).
- A pick stays shown as chosen while its answer is on the way, through any redraw (#47).
- From the audit of milestone 8 (D-222):
  - The emails name a build as the Build box does, "The build: …", with each slot's label in the email's language. Plain-text emails keep apostrophes.
  - The assembly ticket prints only orders the user may open, as WooCommerce asks per order.
  - My builds names each control for its build, and its queries no longer grow with the builds on it. It, the emails and the order's page ask for pictures as a page does, so carts keep their room in the queue.
  - A save the database refuses says so and is logged by the build's UUID, in place of saying it was saved.
  - A signed-in builder page holding a customer's nonce is kept out of page caches.
  - My builds answers after the plugin is switched off and on again.
  - Deleting an account on a network finds every site's builds table in one query, in place of one a site.
  - The ticket's pictures load before it prints, and an unknown mismatch is said in words, not as its code.
- From the walkthrough: My builds sets each build's picture above its name, so a name of two words no longer wraps around it.
- From CI: Save build no longer also puts the build in the cart. The kit goes under the plugin's own field, `cbuild_kit`, not `add-to-cart`, which WooCommerce adds to the cart on any request.

## [0.7.0] - 2026-11-16

### Added

- The product meta `_cbuild_layer`: a part's layer image for the picture, an attachment ID, on simple products and variations. A variation with none takes its parent's (D-190).
- **The Part specs panel's Picture group holds the Layer image field.**
  - With WordPress's media modal, Choose an image offers PNG, WebP and AVIF; without it the field takes an attachment's ID.
  - The image is shown on a chequer in a box the size the picture draws the part at, half a pixel to the millimetre, with that size and the pixels it needs.
  - A save refuses a file that is not a PNG, WebP or AVIF, an AVIF the server's image library cannot read, one whose corners are not transparent, and one with fewer than two pixels to the millimetre both across and along, says why in WooCommerce's notice, and keeps what the part had (D-190).
- **The API surface lists every class docs/HOOKS.md promises a theme:**
  - `cbuild-assembly`, `cbuild-part__slot` and `cbuild-cart-picture` in the cart, and the builder's `cbuild-picture__item`, `cbuild-board__layer`, `cbuild-bar__photo` and `cbuild-review__item`, so `composer api:check` notices one renamed (the spec review of milestone 7).
- The kit meta `_cbuild_picture` and its schema `schema/kit-picture.json`: the picture's layer order and where the trucks sit on a deck that gives no wheelbase. A kit saved before 0.7.0 has none and is drawn as before (D-192).
- **The Build tab's Picture section:**
  - A layer, from 1 at the bottom, for each of the kit's slots the picture draws (deck, grip, trucks and wheels), and the wheelbase to use where a deck gives none, from 10 to 20 in. Equal layers keep the order the slots are listed in. A wheelbase outside that range is not saved, and the notice says the range.
- **The Catalogue check's finding `layer_missing`:**
  - For each kit, a part of a slot the picture draws (deck, grip, trucks and wheels) with no layer image of its own or its parent's, or one no longer in the Media Library.
  - These come after every other finding, and each links to the part's Layer image field (D-193).
- **Each part's layer image gets AVIF and WebP renditions.**
  - Each part's layer image is made again as AVIF and WebP at half a pixel, one pixel and two pixels to the millimetre of the size the picture draws it, fitted and never enlarged, in `uploads/creative-skateboard-builder/layers/`.
  - The part's index job makes them in the background, and a save that changes its layer image queues that job.
  - WordPress's handling of the shop's other uploads is not changed.
  - An image's old renditions go when it is edited or replaced and its new ones are made, and all of them when it is deleted from the Media Library (D-194, D-201).
- **The picture draws the board:**
  - Each part with a layer image stacked to scale from the domain's layout, in the kit's layer order, as a `<picture>` with its AVIF and WebP renditions and its own file until they are made.
  - The deck's layer is fetched first.
  - A part with no layer image keeps its labelled photo under the board, and the phone bar's small picture is the same board.
  - A pick swaps a layer in place, with the view transition a part already had, and the build is said once (D-195).
- The state route's `picture` gains `width`, `height` and `layers`, and each item `drawn`. Nothing is taken away.
- The custom property `--cbuild-board-size` a theme may set, and `--cbuild-board-ratio`, `--cbuild-layer-x`, `--cbuild-layer-y`, `--cbuild-layer-width` and `--cbuild-layer-height`, which the builder sets on the board and its layers.
- **The composer draws the picture's layout as one image.**
  - The composer draws the picture's layout as one image, a JPEG or a WebP on a white ground, with GD, or with Imagick where GD cannot.
  - GD and Imagick agree to within a mean of 0.25 and at most 48 out of 255 per channel on the same layout (measured: 0.0492 and 40).
  - The files go in `uploads/creative-skateboard-builder/pictures/`, named by a hash of what is drawn, and never in the Media Library (D-196).
- **The Action Scheduler action `cbuild_compose_picture`.**
  - The Action Scheduler action `cbuild_compose_picture` draws a build's composed pictures in the background, for the cart and share cards, once it is added to the cart.
  - It takes the build's IDs alone and checks the build again; a build that does not pass validation gets no picture.
  - At most 50 builds wait at a time, and a build's three pictures took 0.46 s with GD in wp-env (D-197).
- The Action Scheduler action `cbuild_prune_pictures` runs daily from the first composed picture. It deletes pictures not shown for 30 days, then the oldest until the folder holds 200 MB at most (D-198).
- **The picture queue keeps places for shoppers' builds.**
  - A page's asks for a composed picture, from a build link's page or a review offering its link, take at most 10 of the 50 places, where an add to the cart may take any, so visitors opening links cannot crowd out shoppers' builds.
  - Each `cbuild_compose_picture` job holds the folder to its 200 MB before it draws, not only the daily prune.
  - A picture that cannot be drawn is logged as a warning at most once an hour a kit, with the kit's ID and why: `empty`, `no_library`, `no_folder`, `layer_unreadable`, `draw_failed` or `move_failed` (D-205).
- **The Site Health test `cbuild_pictures`.**
  - The Site Health test `cbuild_pictures` says when the server has neither GD nor Imagick able to make the composed pictures, or cannot write the uploads folder, and that carts and share cards then show the deck's photo (D-198).
  - It also counts the drawn parts whose layer image has no resized copy (D-209).
- Uninstall removes `uploads/creative-skateboard-builder/`, with the layers' renditions and the composed pictures in it.
- **A kit's line in every cart shows the build's composed picture.**
  - A kit's line in every cart shows the build's composed picture once it is made, and the deck's photo until then, through the Store API's cart item images and `woocommerce_cart_item_thumbnail`.
  - The class `cbuild-cart-picture` marks the composed picture in a classic cart.
  - The parts keep their own photos (D-199).
- **A build link's page carries a share card:**
  - Open Graph and X card tags with the build's name, as "8.25″ complete: Baker, Independent 8.5″, and Spitfire 54 mm", a part with no brand by its product's name, its total, the build link as `og:url`, its brackets encoded, and its composed picture, at 1200 by 630, or the deck's photo or else its layer image until it is made.
  - The plugin prints them where no SEO plugin is active and passes them through Yoast SEO's filters where it is, and prints none where Rank Math, SEOPress or All in One SEO is active. `rel=canonical` stays the clean page (D-200).
- The state route's answer to a review that could go to the cart asks for the build's composed picture, so by the time its link is shared the picture is usually made. Until it is, the share card shows the deck's product photo, then its layer image (D-205).

### Changed

- A build's parts' specs are read once a request, however many cart lines ask for them, and the parts' layer images are read together, so the cart and the builder ask fewer queries for the pictures than each part read alone would (D-202).
- With Yoast SEO, a build link's page has the build link as its `og:url`, where 0.6.0 gave the clean page (D-200, in place of that part of D-147).
- **The seeded Independent chart gives each size's baseplate.**
  - The seeded Independent chart gives each size's baseplate, from Independent's own pages: the 146, 151, 159, 166, 169 and 215 take both patterns, and the 109, 129, 139, 144 and 149 new school.
  - A chart made before 0.7.0 has its empty baseplates filled on upgrade, never a value the shop typed, and the log says which sizes.
  - Thunder's and Venture's pages give no holes, so their charts still leave the baseplate to the shop (issue #39, D-189).
- **CI runs each state of the code once:**
  - A push to main, or a pull request's push of docs alone, skips the legs and mutation testing when a full run has passed on the same code.
  - A pull request's runs queue by its number, so one that starts after the merge cannot cancel main's, and runs nothing heavy.
  - The newest leg has 120 minutes (D-188).

### Fixed

- **Updating 0.6.x through the upload screen no longer ends in a critical error.**
  - Updating 0.6.x through the upload screen's "Replace current with uploaded" no longer ends in a critical error that left the uploaded zip in uploads.
  - The classes 0.6.0's container built keep their constructors, with what 0.7.0 adds given by with-ers, and from 0.7.0 the request that replaces the plugin's files takes the plugin's callbacks off every hook. `npm run upgrade` updates the previous release to the build through the upload screen, and CI runs it (Cowork's review of rc.1, F3; D-208).
- **Layer images may be AVIF.**
  - Layer images may be AVIF where the server's GD or Imagick reads it, with a refusal of its own where it cannot.
  - The type is read from the file, so a PNG a host's output format turned into AVIF is read as AVIF, or as the PNG WordPress kept beside it.
  - The chooser's filter comes from the same list.
  - Imagick reads each layer by its type's own coder (F1, M7; D-210).
- A rendition is written in its own type under an `image_editor_output_format` mapping, which is set aside while it is saved, and no rendition is deleted as another's; failures are logged (F2; D-209).
- The Catalogue check's page lists the parts with no layer image in a section of their own with their own count and length, and Site Health counts them apart from the things to fix, in words of their own (F4; D-211).
- A build link's page whose card falls back to the deck's photo or layer is kept out of page caches until its picture is made. A build that could not go to the cart has no card of the plugin's (F5, M2; D-212).
- Site Health no longer speaks of emails, which come in milestone 8. The Layer image field's caption is in its `aria-describedby`, and the Build tab's groups with no legend are no longer fieldsets (M4, M5).
- A drawn deck's hidden product photo was fetched first, at high priority, beside the deck's layer. It now waits, lazily, so the layer is the page's largest paint on a phone; on a desktop the step's heading is, and no other image (D-204).
- On a phone, Next rose under a press held as the first deck's answer came: the bar's small picture appeared beside the total, the total took two lines and the bar grew about Next's middle. WebKit dropped the press. The bar's contents now sit at its foot (D-206).
- On a phone, the bar's total took two lines once the board's small picture sat beside it, and the bar grew from 68 to 90 pixels. The bar now shows the amount alone, and a screen reader still hears "Total:" with it. (D-207).
- On a right-to-left page the board was drawn mirrored, its wheels swapped from side to side: the right-to-left stylesheet turned the board's `direction: ltr` into `rtl`. The board now takes `dir="ltr"` in its markup (D-203).
- Under Shop Kit's product template on a desktop, the builder spans the row instead of a centred column the width of the template's buy box (Claude in Cowork's check of 0.6.0, D-184).
- The assembly switch is a button in a GET form, not a link, so a crawler never follows it into a state, as every other way into a state already is.
- The picture's "What is in the box" is a visible heading that names it, not a name only a screen reader hears.

## [0.6.0] - 2026-11-14

### Added

- **The build link's format, read and written by `Front\BuildLink`:**
  - `cbuild[<slot key>]=<part ID>`, `cbuild[step]` (a slot's key, or `review`), `cbuild[assembly]` (`1` or `0`) and `cbuild[preset]` (0 to 5).
  - Written in the kit's slot order, so one build has one address.
  - The builder's own forms add keys that start with an underscore, which are not part of a shared link: `_was`, `_brand`, `_size`, `_shown`, `_on` and `_replace` (D-142, D-150).
- **The state route's answer gains fields, and loses none.**
  - Each option says its `size` and its `delta`, what taking it does to the total: `+$12.00`, `−$5.00`, `Same price` for a part that costs no more and no less (the kind stays `free`), and `Included` for the part the total counts.
  - The current step has its `filters` (brands and sizes, each with a count), how many parts match (`matching`) and how many to ask for to list the next 24 (`more`). `picture` lists what is in the box, each part labelled with its slot, brand and size, with the build in one sentence. `delivery` carries what `cbuild_arrival_estimate` and `cbuild_delivery_line` answer. `step` may be `review` (D-143).
  - Each step says what its parts were checked `against`: the picks before it that the kit's rules read, by slot key, or null where no rule reads the slot.
  - Each preset has an `image`, for now its first slot's part's photo, and says its `total`, whether it is `ready` for the cart, and its `problems`, each part named: a sold-out part, or one the shop no longer offers in its slot.
  - Each is worked out by the engine every build is, from the parts the state has already read (D-151).
  - An answer to a build link also carries `view`, what the builder's template draws, which is the builder's own and may change in any release; the schema describes the fields the builder's script reads, so its types are generated from it.
- The filter `cbuild_summary_notes`: lines other plugins put under a build's total, six at most, as plain text.
- **The builder, rendered on the server.**
  - The builder, rendered on the server with the first step, the summary and the picture in the page's HTML: on the kit's own product page, and anywhere through the Builder block (`creative-skateboard-builder/builder`, attribute `kit`).
  - Each step is a form whose picks travel in the address, so the builder works with no JavaScript.
  - A step past a required slot with nothing in it stops on that slot and says why.
  - Risers the kit does not require are a step only while the wheels need them or the build holds some, and wheels that now need them stop the shopper on that step before going past it (D-146).
  - The change panel's Use these and Undo are buttons in GET forms.
  - A kit that is a draft, private or password-protected renders nothing, and a render that fails says "This builder isn't available right now", shows a shop manager why, and is logged with the kit (D-144, D-146).
- `0` in a build link leaves a slot the kit does not require empty by choice (D-144).
- The filter `cbuild_part_classes`: classes another plugin adds to a part wherever the builder shows it, after the builder's own: its card, its place in the picture (`cbuild-picture__item`), the bar's photo (`cbuild-bar__photo`) and its line in the review (`cbuild-review__item`).
- The filter `cbuild_builder_url`: the page a kit's builder is on. Where it names another page on the site, the kit's own page sends a visitor there with their build (D-146).
- Each item of the answer's `picture` says the part's `size`, or an empty string.
- **The builder's store, private and locked:**
  - With JavaScript, a step's form, a pick, a link on the builder and Back each ask the state route and show its answer without loading the page.
  - A pick is the shopper's own radio, painted at once, and the route is asked once, 150 ms after the last pick.
  - A request a later one overtakes is aborted and its answer dropped.
  - A step is a history entry at the address the server writes, and a pick replaces it.
  - When the route fails, the form is sent, the link followed or the page reloaded, as without JavaScript (D-148).
- **A pick that breaks later picks opens the change panel as a step.**
  - With JavaScript, a pick that breaks later picks opens the change panel as a step of its own: a new history entry that Back leaves for the step the pick was made on, with focus on the panel's heading and the count of parts that changed said once.
  - Use these and Undo move the builder without loading the page (D-152).
- **Focus, the page's title and the status region follow each change.**
  - After a step changes, focus goes to the error summary, the change panel's heading or the step's heading, and the page's title says the step, "Error:" first where the summary is shown.
  - After a pick, the status region says the build and its total once; the change panel's says how many parts changed.
  - A page with a build in its address says the step in its title from the server too, before the title its SEO plugin or WordPress writes; the clean page keeps its own, for search (D-149).
- The state route takes `cbuild`, a build link (`cbuild[…]`) as a page's address holds it, with `page`, the post the builder is on. Its answer is what the page shows for the link, with the builder's own `view` added (D-148).
- **A step lists its parts 24 at a time, with Show more and how many are shown of how many match.**
  - Where its parts have more than one brand or size, buttons above them filter by each, saying how many each lists, with one to clear each group; the deck's widths come first.
  - On a phone they are a drawer, closed until opened or a filter is pressed (D-170).
  - Parts that do not fit the build so far are listed under a disclosure that says how many and why, each linked to its page.
  - All of it works without JavaScript (D-150).
- **Preset tiles at the start of a blank build:**
  - Each says its total, who it is for, and any part that keeps it from the cart, by name.
  - Its button starts the build at the review.
  - A sold-out part a preset or a link brings is named in the review's error summary, and the build cannot go to the cart until it is swapped (D-151).
- The review says assembly with its fee and lead time, the arrival date, the total and the returns notice before Add to cart. The picture's first photo loads at once as the page's largest paint, and the rest lazily; each preset tile shows its deck's photo (D-154).
- **Add to cart through the Store API.**
  - With JavaScript, Add to cart puts the build in the cart through the Store API without loading the page, tells the Mini-Cart with WooCommerce's `wc-blocks_added_to_cart`, says the build is in the cart with a link to it, and moves focus there.
  - Where the Store API cannot add it, the form goes to WooCommerce's own handler, which says why (D-155).
- **The review holds the build's link, with Copy link.**
  - The review holds the build's link, the page's own address, in a field labelled "Link to this build", with or without JavaScript.
  - Where the browser has a clipboard to write to, a Copy link button copies it and says so; a copy the browser refuses selects the link for the shopper to copy (D-156).
  - The link is `BuildLink::shared()`: the parts, the step and assembly, and neither the preset nor any of the builder's own keys (D-157).
- **Edit build on each kit's line in the Cart and Checkout blocks, the Mini-Cart and a classic cart.**
  - It opens the kit's builder at the review with the build in it, and Add to cart there takes the build's place at the quantity the cart held of it.
  - The one it replaces is taken out first, so the shop's stock counts it once, and put back as it was if any part of the new one cannot go in. Each link has the class `cbuild-edit` and is named for its kit, so a screen reader tells two builds' links apart. `cbuild` on either route of the cart's add takes `replace`, the ID of the build it replaces (D-157).
- **The builder's stylesheet:**
  - The cards, the steps, the summary beside them on a wide builder, the review and the presets, laid out by the builder's own width.
  - It takes the theme's palette and spacing, and sixteen custom properties restyle it: `--cbuild-text`, `--cbuild-muted`, `--cbuild-line`, `--cbuild-surface`, `--cbuild-accent`, `--cbuild-on-accent`, `--cbuild-focus`, `--cbuild-wrong`, `--cbuild-radius`, `--cbuild-gap`, `--cbuild-gap-small`, `--cbuild-target`, `--cbuild-control`, `--cbuild-small`, `--cbuild-card-width`, `--cbuild-summary-width`.
  - Every button is at least 44 pixels square, every other control at least 24; nothing scrolls sideways at 320 pixels or with WCAG's text spacing; in forced colours the chosen card and a pressed filter keep a thick border, and focus keeps its ring (D-159).
- **The phone bar:**
  - On a screen under 48rem wide, a bar at the foot of the builder with the board's photo, which links to the picture; the total, which opens the parts list above the bar; and the step's Next or the review's Add to cart, which on a phone are the bar's alone.
  - It stops where the builder ends.
  - Focus is kept clear of it, by the page's scroll padding and, where the browser scrolls a control only once it leaves the screen, by the builder's script.
  - Two more custom properties: `--cbuild-ground` and `--cbuild-bar-height` (D-160).
- **Motion:**
  - The chosen card settles, a part new to the picture slides into place, and a step crosses over to the next with the browser's view transition.
  - Each lasts 200 ms, eases out and moves only `transform` and `opacity`; nothing moves under reduced motion, and a browser without view transitions shows the step at once.
  - Two more custom properties: `--cbuild-duration` and `--cbuild-ease` (D-161).
- **Visual snapshots of the builder.**
  - Visual snapshots of the builder at its start and at the review, at desktop and phone widths, on Twenty Twenty-Five, Storefront and Kadence in light and dark, taken in Playwright's Linux image (`bash tools/visual.sh`) here and in CI.
  - They found the phone bar white on a classic theme's dark colours, its total too faint to read: its ground now contrasts with the builder's text, with one more custom property, `--cbuild-on-ground` (D-162).
- The phone bar on Storefront: it stays at the foot of the screen, which Storefront's `overflow: hidden` on the page had kept it from, and above Storefront's own bar there, by `--cbuild-bar-offset` on the page's root, which a theme may also set (D-163).
- **No express payment buttons on a kit's page:**
  - PayPal Payments' buttons, its Apple Pay and Google Pay buttons and its Pay Later message offered the kit alone, which the cart refuses.
  - A kit answers PayPal Payments' `woocommerce_paypal_payments_product_supports_payment_request_button` with no.
  - Measured: a pick paints within 100 ms on a CPU slowed four times, and a guest's state request costs no geolocation beyond WooCommerce's own (D-164).
- Lighthouse reads the builder page, not the front page: gated under Kadence on LCP, CLS, TBT and SEO, and reported under Twenty Twenty-Five, whose own web font moves the page as it arrives (D-165).
- The delivery line, where no plugin answers `cbuild_delivery_line`, is worded from WooCommerce's shipping zones for the address it holds for the shopper: "Spend $18.00 more for free shipping to Ontario.", "Free shipping to Ontario." or "Shipping to Alberta: $15.50." (D-166).
- **A keyboard-only build and axe on every state.**
  - The keyboard alone builds a board from a blank page and places its order, in every engine, and axe reads every state the builder shows: the blank start, a filtered step, the error summary, a step with its hidden parts open, the change panel, the review and the build added.
  - Firefox skips axe on the error summary, where Playwright's Firefox crashes (issue #36, D-167).
- Two DOM events on the builder's element, for a shop's own analytics: `cbuild:pick`, with the kit, the slot and the part, and `cbuild:added`, with the kit, its picks and assembly. Each carries IDs alone.
- A page holding a builder with a build in its address says `noindex, follow`, and its canonical is the page without the build, through WordPress's filters and Yoast SEO's; with Yoast, which prints no canonical on a noindex page, its `og:url` is the clean page (D-147).

### Changed

- A page with a builder carries the carts' line styles whatever the cart holds, so a first build added there without a page load is grouped in the page's Mini-Cart. Before, they came with the next page (D-132, D-158).
- `schema/state.json` no longer closes its objects, so a reader that checks an answer against it accepts the fields a later release adds (D-143).
- **Slot keys the build link keeps for itself are refused, and renamed on upgrade.**
  - A slots document with a slot keyed `step`, `assembly`, `preset` or `review` is refused as `document_bad_key`: a build link keeps those words for itself (D-142).
  - An upgrade renames such a slot in a kit saved by 0.4.0 or 0.5.0 `<key>_slot`, in its slots and its presets' picks, keeps its label, and logs the kit (schema version 4, D-169).
- **From Claude in Cowork's review of the release candidate:**
  - The Cart and Checkout blocks wait for the script that groups a build, so it is grouped on their first drawing (D-173).
  - A kit's own page gives its builder the content's width, with no gallery and no price under its title (D-174).
  - A card's fit label names what its part was checked against, "Fits your trucks", or nothing where no rule read it (D-175), and a card that fits says nothing of a spec a rule assumed, which the catalogue check tells the owner (D-176).
  - A kit's line in every cart and on the order says "Assembly: $15.00", "Assembly: free" or "Assembly: not added" in place of a bare price, in a `cbuild-assembly` span; "Part of" does not repeat the slot a part's name starts with, whose label has a `cbuild-part__slot` span; Edit build shows alone (D-177).
  - An address typed through the Store API counts for the delivery line (D-178).
  - The slot-key migration reads kits in the bin (D-179).
  - Edit build's review says "Save changes" and that it replaces the build in the cart.
  - Lengths read 8.25″.
  - A preset tile says one line a slot, naming a part no longer offered, and shows no total for a build short of a part.
  - The review says "Assembly time: …".
  - The phone bar says "Show the parts" and "Hide the parts".
  - Where a cart drawer takes focus after an add, it keeps it and the builder says the add.
  - Under Kadence, the filters are toggles and their drawer's heading stays off a desktop.
  - WC tested up to 11.3.
- **From Claude in Cowork's recheck of the second release candidate:**
  - Under Shop Kit's product template, a kit's page hides the gallery's column and gives the builder the row (D-184).
  - A list of item data that is not the blocks' says "Assembly: not added" with Edit build after it, and no empty label (D-180).
  - The order received page, My account and the emails leave a kit's assembly and build out of its meta, which its total and its parts' lines say; the order screen says "Assembly: free", "Assembly: $15.00" or "Assembly: not added" (D-181).
  - Removing a build in the Cart block says so once, naming the build: each line's Store API data has a new field, `removed` (D-182).
  - The add is said the same way when the Mini-Cart's drawer opens after it (D-183).
  - The phone bar has no theme's marker and says "Show the parts" whole under its total (D-186).
  - A pick keeps the control in use where it was on the screen, so a press made as the answer arrives is not lost (D-185).
- **A reindex writes the parts table's rows itself.**
  - The job that indexes a part, and each batch of a reindex, writes that part's row of the parts table itself, for the prices a visitor nothing is known of is shown.
  - The first request after a reindex of 2,000 parts answered in about 490 ms and 101 queries; it answers in 58 ms and 37, inside the route's budget and held to it (#28, D-140).

## [0.5.0] - 2026-11-11

### Added

- **A build goes to the cart as a kit's line and a line for each part.**
  - A build goes to the cart as a kit's line with a line for each part, by the Store API's `cart/add-item` and by WooCommerce's own add-to-cart form alike.
  - Each sends the kit's ID with a `cbuild` parameter: `picks`, slot key to part ID, and `assembly`, which may be left out for the kit's default.
  - Nothing else of the request is used: each part is read from WooCommerce as it is then, checked against its slot and the kit's rules, and counted across every line the cart already holds (#26, D-128).
- Four cart item keys. A kit's line carries `cbuild`, the build (`schema_version`, `id`, `kit`, `picks`, `quantities`, `assembly`), and `cbuild_children`, its parts' cart keys. A part's line carries `cbuild_parent`, its kit's cart key, and `cbuild_slot`, the slot it fills.
- A kit's line costs the kit's assembly fee where the build is assembled, and nothing where it is not. A kit may be bought only with a build taken in the same request: one added bare, by any route, is refused.
- **The cart's refusals.**
  - The cart's refusals, each a code the Store API answers with and a sentence the form shows as a notice: `cbuild_no_build`, `cbuild_kit_not_found`, `cbuild_build_refused` (with each problem's `code`, `slot` and `part` under `problems`), `cbuild_no_price` and `cbuild_not_added`, when WooCommerce will not add one of the parts and so nothing of the build stays.
- **A build in the cart stays whole, by every route.**
  - The kit's line's quantity sets its parts'; a part's line set alone goes back, and is refused as `cbuild_part_locked` by the Store API and the classic cart's Update cart.
  - Removing any line removes the build, and the cart's Undo brings all of it back.
  - In the Store API a part's quantity is not editable, and a kit's line's maximum is what its scarcest part allows (D-129).
- **Prices in the cart.**
  - Each part is charged at the shop's own price, less the setting `build_discount` where the shop has one, taken once and never off the assembly fee or a line outside the build; the classic cart shows the part's own price struck through, and the Store API gives both.
  - Each line keeps its own tax class (D-130).
- Coupons. A coupon that takes the kit takes its parts, and one that leaves the kit out leaves them out. A fixed product coupon lands on the kit's line alone, or on each part too where the setting `fixed_coupons` is `parts`.
- A coupon's own exclusions hold for a part in a build: a part the coupon leaves out by its ID, its category or its being on sale is left out, though the coupon takes its kit (D-137).
- **Order again puts a build back whole.**
  - WooCommerce's Order again, on an order with a build, puts the build back whole: the kit's build is judged again from the order's snapshot as the shop is now and given a new identifier, and its lines are tied to one another.
  - A build the shop would no longer sell, or one WooCommerce left a line out of, is not put back at all, and one notice says so (D-137).
- A cart read back from the session shows each part at what it is charged, so the classic mini-cart's lines add up to its subtotal on every page (D-137).
- A build in the cart that stops the order is named, with what to do, before what is wrong with it: "… cannot be bought as it is now. Remove it from your cart to check out, then build it again." A kit taken down says "… is no longer sold. Remove it from your cart to check out." (D-137).
- The schema `schema/order-snapshot.json`, for the order item meta `_cbuild_snapshot`, whose `schema_version` is its own and no longer the cart's build's (D-138).
- The classic mini-cart widget gives a build's rows the classes `cbuild-kit` and `cbuild-part`, by `woocommerce_mini_cart_item_class`, and indents a part's (D-138).
- The cart's count counts a build once, as its kit's line, in `WC_Cart::get_cart_contents_count()` and the Store API's `items_count`.
- **A build is shown grouped in all three carts.**
  - The Store API gives each cart item `role`, `build`, `parent`, `slot` and `name` under `extensions`, in the namespace `creative-skateboard-builder`, and a small script on a page with the Cart or Checkout block gives them to WooCommerce's `cartItemClass`, `itemName` and `showRemoveItemLink` filters.
  - A part's line carries item data, Part of, with the class `cbuild-part` and the raw key `cbuild_slot`, which is what the Mini-Cart groups by.
  - A classic cart and checkout are drawn through `woocommerce_cart_item_name`, `_class`, `_quantity` and `_remove_link`: a kit's row has the class `cbuild-kit` and a part's `cbuild-part`, and a part's quantity is a number in `cbuild-quantity`.
  - The styles and the script reach a page only where the cart already holds a build (D-132).
- **Shipping.**
  - The kit is virtual and is in no package, so a kit's line at nothing goes through any shipping method.
  - Where a shop's code splits the cart into several packages, a build the shop assembles has its parts put back in one; the filter `cbuild_build_in_one_package` decides otherwise for either kind of build (D-133).
- No express pay on a kit's page: the plugin answers WooCommerce Stripe Gateway's and WooPayments' filters for hiding their buttons there.
- Two filters for the line under the builder's total, shown from 0.6.0: `cbuild_arrival_estimate` and `cbuild_delivery_line`, each given the kit, whether the build is assembled, the lead time and the total.
- **A build is written to the order by both checkouts.**
  - Six hidden order item keys: `_cbuild_id`, the build's identifier, on every item of it; `_cbuild_role`, `kit` or `part`; `_cbuild_parent`, on a part, its kit's item ID; `_cbuild_children`, on the kit's item, its parts' item IDs in step order; `_cbuild_slot`, on a part, the slot it fills; and `_cbuild_snapshot`, on the kit's item, each slot's label, part, name, quantity and specs as sold, with the kit's lead time and returns notice where the build is assembled.
  - The kit's item also shows the customer and the workshop two lines: Assembly, and the build with each slot's part and quantity.
  - A part is named with its slot wherever an order lists its items, and the order screen neither lists nor edits the hidden keys.
  - Stock is WooCommerce's, part by part (D-131).
- A part's line names its kit's line as its parent to the Store API, by `woocommerce_store_api_cart_item_parent_item_key`, where WooCommerce has that key (11.3.0 and later). A line of no build is left as it was (D-139).
- Each pick of `_cbuild_snapshot` keeps `sku`, the part's SKU as it was sold, empty where it had none (D-139).
- A coupon added to or removed from an order with a build, on the order's screen, follows the kit to its parts as it did in the cart, so the order's total does not move for a coupon the shopper already had (D-139).
- The order screen's Add products refuses a kit, with the code `cbuild_kit_by_hand` and a sentence that says to add its parts (D-139).
- An add with more picks than a kit can have slots, or a slot key no kit could hold, is refused as `cbuild_build_refused` before the kit or any product is read (D-139).
- The cart is looked over wherever WooCommerce checks it: a build that has lost a line is removed and said as `cbuild_build_incomplete`, and a build the shop would no longer sell as it is, for a part sold out, a spec changed or the kit taken down, stops the order with a notice for each problem.

### Changed

- Site Health's Info section lists the build discount, where a fixed product coupon lands, the state route's rate limit, the trusted proxy header's name and whether a new kit starts with assembly chosen (#29).
- **The state route prices for the shopper WooCommerce knows.**
  - The state route prices for the shopper WooCommerce knows, by its own session, so where tax goes by the shopper's address the builder's total is the cart's.
  - A visitor with no session is priced for the shop's default address as before, and is given no session by asking (#27, D-135).
  - The route makes no cart for the request, so a shopper's cart is not read to answer it (D-138).
- The abilities `check-build` and `price-build` price for the signed-in user as the state route does (D-137, D-138).
- **The shopper's address reaches a price only where the price can depend on it.**
  - The shopper's address reaches a price only where a price the shop shows can depend on it: prices shown with tax, or entered with tax and adjusted for where the shopper is.
  - On any other shop every shopper shares one price context, the session is not read for the state route, and the parts table keeps one set of rows (D-139).
- A build's parts gathered into one shipping package leave every package under the key it came with, so a shipping method chosen for a package stays that package's (D-139).
- The newest versions the suites run on are WordPress 7.1.4 with WooCommerce 11.3.0 (D-139).
- Mutation testing names the cart's and the order's hook classes among those it leaves out, now that what they decided is in services it does not leave out (D-138).
- A build's parts are read from the shop together, in the cart and at the checkout: adding a 7-part build asks 54 queries where it asked 132, and a cart read with a build in it 30 where it asked 84 (D-134).
- A product save that changes only its stock, its stock status or its sales count queues no `cbuild_index_part` job, so an order no longer queues one for each line. A save that changes nothing queues none either (#21, D-127).
- StrykerJS copies only what its tests read, and the admin scripts' surviving mutants are killed (#31, D-125). After a failed try, CI's browser install points apt at Ubuntu's own mirror (#32, D-126).

## [0.4.0] - 2026-11-11

### Added

- The product type `cbuild_kit`, a kit: virtual, not purchasable as a product, its price the assembly fee and never in WooCommerce's price fields, so a kit is not sold with the plugin switched off.
- A kit stays out of the catalogue, search results, product feeds, WordPress's sitemap and Yoast SEO's, and prints no product markup. Its catalogue visibility is always hidden.
- The shop's kits are read from its kit products, and a slot's parts from its sources: the products in its categories, of its brands and with its attribute values, and any it names, each variable product as its variations. A part is one a shopper could be shown and could buy (D-101).
- The Catalogue check's kit rules run on the shop's kits: a slot with no parts or nothing in stock, a part missing a spec its slot needs, a preset that no longer fits.
- **The Build tab on a kit's product screen:**
  - Its slots (label, help, required, units, the categories, brands, products and attribute values that may fill it, a default part), the rules R1 to R6 with their settings, up to six presets and the assembly settings.
  - A section that fails its checks is not saved while the rest is, each problem is a notice that links to its field, and the tab shows the section once more as it was typed.
  - Rows move by Move up and Move down as well as by dragging.
  - Saved by who may manage the shop (D-106, D-108).
- **Five more keys of the option `cbuild_settings`.**
  - Five more keys of the option `cbuild_settings`, set at WooCommerce > Settings > Builder and saved with the rest or not at all: `build_discount` and `fixed_coupons`, which the cart reads from 0.5.0
  - `rate_limit` and `trusted_proxy_header`, for the state route
  - And `kit_defaults`, the assembly settings a new kit's Build tab starts from (D-109).
- A part's stock count is held against what a build takes of it. A part the shop holds too few of is not recommended and is not the closest fit in a change list, and the validator refuses it with the new problem code `part_short` (#14).
- What a part's card shows (its name, page, price, availability and photo, as the shop shows them) is kept in the object cache per part for an hour at most, and read again when the part is saved, restocked, sold, put on or taken off sale, or deleted (D-111).
- **The state route, `GET cbuild/v1/kits/<id>/state`.**
  - The state route, `GET cbuild/v1/kits/<id>/state` (registered as `cbuild/v1/kits/(?P<id>[1-9][0-9]{0,17})/state`), with the arguments `picks`, `previous`, `step`, `assembly` and `locale`: the state of a build of a kit, as `schema/state.json` describes it.
  - Each step's pick, the part it starts on and how many parts it offers and hides and why; the current step's options, 24 at most, each with its fit, its reasons as sentences and its card; the picks refused; what keeps the build from the cart; the change list when a change breaks a later pick; and the total with the assembly fee and the build discount.
  - Public and read-only, answered `no-store`, in the language asked for when the site has it.
  - A kit that is not there, or that a visitor may not see, is a 404 `cbuild_kit_not_found`; a build the shop's currency settings cannot price is a 500 `cbuild_no_price`.
  - A kit that is not published is answered as one that is not there (`cbuild_kit_not_found`).
- The state route's rate limit: the setting `rate_limit` a minute for each address, then 429 `cbuild_rate_limited` with `Retry-After`. What is counted is a salted hash of the address and the minute, kept two minutes at most; the address is stored nowhere (D-112).
- **Five filters.**
  - `cbuild_part_available` lets a plugin rule a part out of every kit.
  - `cbuild_price_context` lets a plugin that prices some shoppers apart say what tells them apart, so each is shown a card of their own.
  - `cbuild_slot_label`, `cbuild_preset_label` and `cbuild_kit_text` let a translation plugin answer for the owner's own words: a slot's label and help, a preset's name and description, the lead time and the returns notice.
  - The state route's answer carries the kit's texts and presets (D-114).
- **Two abilities, to check and to price a build.**
  - Two abilities, `creative-skateboard-builder/check-build` and `creative-skateboard-builder/price-build`: read-only, in the plugin's category, they take a kit and its picks and give a signed-in user the state route's own answer to whether the build may go to the cart and to what it costs (D-115, D-118).
- **The state route answers within its budget on a large catalogue:**
  - 58 ms at p95 with 2,000 parts in a kit and 500 in the step, on a site with no persistent object cache.
  - What a build needs of each part is kept in a table, `cbuild_parts`, a row per part and price context.
  - A row is deleted when its product, price, stock, terms or specs move, and the next request reads that one part from the shop again (D-116).
- The Catalogue check lists a kit whose settings do not read, under the code `kit_unread`, and the log says so at most once an hour. The Build tab does not save slots beside presets they would break (`slots_leave_presets`). Each row's Move up, Move down and fold are named with the row.
- Without a persistent object cache the rate limit's counts take 1,024 rows of the options table at most (D-119).
- A Build tab save that reaches the server cut short, as PHP's `max_input_vars` cuts a long form with no error, saves nothing of the tab, says so in a notice and keeps what arrived as typed (D-122). The tab is drawn only for a user who may save it.
- The action `cbuild_parts_changed`, which a plugin does when its answer to `cbuild_part_available` changes, or a price it sets, with no product saved. It takes the parts' IDs, or none for all of them. The migration `schema_2` makes the table.
- A kit's four documents as product meta, each as JSON text: `_cbuild_slots`, `_cbuild_rules`, `_cbuild_presets` and `_cbuild_assembly`. Their schemas have been public since 0.2.0.

### Changed

- A card's price is plain text, as its name is, and no longer WooCommerce's markup: the route's answer is data, and the page that prints it escapes it (D-112).
- A settings save asks for a reindex only when the attribute mapping or the order of the sources changed.
- A value the Part specs tab does not save is named in a notice that is a link to its field: following it opens the tab and the field's group and moves focus to the field. A variation's notice leads to the variation.
- Site Health's Info tab shows the index's state in words, and copies its code. The ability's schema descriptions are translated.
- The settings screen shows a problem with the order of the sources under the order alone.
- The Part specs tab opens the group a product's kit slot needs, as well as any group with a value.
- Where the shop has kits and none takes a product, its variations draw no Part specs fields and its tab says how to make it a part (D-105).
- `composer test:integration:yoast` runs the tests that need Yoast SEO, with Yoast SEO 28.8 put in the integration site for the run (D-102).
- The index's and the import's services are built when a part is saved or a job runs, not on every request.
- CI's mutation job may take 25 minutes, up from 15, which a full run on `main` reached, and runs Infection on every core of its runner, where it had run on one (D-107).
- `composer api:check` also holds each route's arguments with their schemas, the routes' and abilities' error codes, and what each ability takes beside what it gives.
- `composer api:check` also holds Site Health's test ids, each WP-CLI command's arguments and flags, the CSV's columns and each ability's output schema.

## [0.3.1] - 2026-11-10

### Fixed

- **The Part specs panel no longer pushes a product's edit form past PHP's `max_input_vars` (issue #23).**
  - It added 21 named fields to the product's tab and to each variation WooCommerce loads, 15 to a page, on every product.
  - Where the limit is 1,000, a common host default, PHP kept the first 1,000 fields of an Update and dropped the rest without an error: other plugins' fields, the short description, the slug.
  - A group of fields that is closed is now drawn disabled and sends nothing, and the screen's script enables a group when it opens.
  - A part with no specs adds no field to the form; one with specs adds its open groups'.
  - A group that sends nothing keeps what the part has.
- A link to a variation's fields (`#cbuild_variation_<id>`) checks a frame later that the control it moved focus to is still in view, and scrolls it back if the page moved.

## [0.3.0] - 2026-11-10

### Added

- The specs index's sources, as its `source` column holds them: `field`, `attribute` and `table`. The indexer keeps one value per part and spec, the winner by the shop's order with the maker's chart first by default, and records where sources disagree (D-069).
- A part's own specs in the product meta `_cbuild_specs`, a value per spec key; a variation left blank for a spec takes its parent's.
- The option `cbuild_settings` with its first two keys: `attribute_mapping` (which attribute feeds which spec, in which unit) and `source_order` (which source wins where two disagree).
- The settings screen, WooCommerce > Settings > Builder: the attribute mapping, a line per attribute, and which source wins. A save with a mistake in it stores nothing and names each mistake beside its field. `schema/settings.json` is the shape the option is written in (D-073).
- **The index is kept in the background.**
  - Saving or deleting a product queues the `cbuild_index_part` action for it, and the request that saves indexes nothing.
  - Saving the settings or editing a term of a mapped attribute queues `cbuild_reindex`, which indexes every part again, 100 at a time, from a place it keeps in the option `cbuild_reindex_state`, so one stopped halfway carries on (D-071).
- **Spec tables:**
  - The post type `cbuild_spec_table`, a maker's size chart with a row per size in the meta `_cbuild_rows`.
  - A part names a table and a size in the product meta `_cbuild_spec_table` and takes that row's values; a variation left blank takes its parent's.
  - Independent's, Thunder's and Venture's charts are made by a migration, each marked with `_cbuild_seed`, on a new site and an upgraded one alike.
  - Saving, binning or deleting a table indexes every part again. (D-072).
- **The Part specs panel:**
  - A tab of the product data box on simple and variable products, and a group of fields inside each variation.
  - A field takes the shop's decimal separator or a fraction, and what is stored is the same in every locale.
  - A value in use that comes from the parent product, a mapped attribute or a maker's chart is named beneath its field.
  - A value that is wrong is not saved, what the part had is kept, and the rest of the product saves (D-074).
- **WooCommerce > Builder, with the spec tables' screen:**
  - The list of charts, a chart's sizes to edit, a chart added by its maker's name, and a chart deleted after the page asks.
  - A chart saves whole or not at all, and one that is refused comes back as typed with each problem in its row.
  - Every form works with scripts off (D-075).
- **WooCommerce > Builder > Import and export:**
  - Every part's own specs as a CSV file, out and in, with the columns `id`, `sku`, `name`, `spec_table`, `spec_size` and one per spec key.
  - A file that is chosen is checked and shown, with what it would change and each row it cannot read, and nothing is written until the person who sent it confirms.
  - A confirmed import is written in the background by the action `cbuild_import`, 100 rows at a time, from a place it keeps in the option `cbuild_import_state`.
  - A cell of an export that a spreadsheet would run is neutralised (D-076).
- **WooCommerce > Builder > Catalogue check:**
  - Run when asked, it reads every part and lists what keeps one out of the builder, each with a link to the part's fields: two sources that disagree about a spec, a value that cannot be read (a chart that is gone, a size its chart does not have), a reindex or an import that stopped, and the plugin's failed background jobs.
  - For each kit it also lists parts that lack a spec a rule needs, specs a rule had to assume, slots with no parts or none in stock, and presets that can no longer be bought; a shop has kits from 0.4.0.
  - It changes nothing.
- **WP-CLI:**
  - The commands `cbuild specs` (`wp cbuild specs export [<file>]` and `wp cbuild specs import <file> [--dry-run] [--key=<id|sku>]`), `cbuild check` and `cbuild reindex` (`wp cbuild reindex [--background]`), each the service its screen runs.
  - A command exits 1 when a file or a row is not read, a batch fails, or the check finds anything.
- The ability `creative-skateboard-builder/catalogue-check` (WordPress's Abilities API), in the category `creative-skateboard-builder`: the Catalogue check's findings for the shop's own tools, for those who can manage WooCommerce. Read-only, and served over REST by `GET`.
- Site Health: the tests `cbuild_index` (critical when a reindex stopped after its failures, recommended when one stopped part way) and `cbuild_jobs` (recommended when a background job of the plugin has failed), and a section on the Info tab with the plugin's versions and settings.
- **Site Health:**
  - The asynchronous test `cbuild_catalogue`, which runs the Catalogue check and is recommended when it finds something in a part or a kit, with the counts and a link to the check.
  - Site Health's page reads it from the REST route `cbuild/v1/site-health/catalogue-check`, which answers those who can see Site Health (D-094).
- The option `cbuild_reindex_owed`: a site activated while WooCommerce is missing has no queue, so the reindex is owed and asked for on the first request that finds one (D-095).
- The seeded charts hold each maker's own figures: Thunder's eight sizes from thundertrucks.com, with the 181 added and a deck range for every size, and Venture's five from venturetrucks.net (D-093).
- Every part is read into the index after an install, after an upgrade's migrations and on activation, in the background, 100 at a time. WooCommerce > Builder > Catalogue check has a button, "Read every part again", to start it by hand (D-082).
- A term of a mapped attribute that is deleted asks for a reindex, as an edited one does (D-082).
- **A mapping line names one attribute:**
  - `pa_width` is the shop's Width taxonomy, and `Width` is a product's own attribute of that name.
  - A variation with no value of its own for a mapped attribute takes its parent's, where the parent does not use the attribute for variations, and the Part specs panel says so (D-089).
- The option `cbuild_import_rows`: the rows of the specs import in hand, written once when the file is read. `cbuild_import_state` keeps the import's place and counts, so a batch no longer saves the whole file again (D-090).
- A size an import or the panel names is matched to a chart's row by its number when no name matches: `5` finds Venture's `5.0`, as a spreadsheet writes it (D-091).
- A narrowest deck wider than the widest is refused, on the Part specs panel, in a chart's row and in an import, with both figures named. A chart cannot take a name another chart has (D-092).
- `wp cbuild reindex` and `wp cbuild specs import` run their batches themselves and leave nothing in the queue. The reindex drops index rows for products that are no longer parts (D-092).
- A link from the Catalogue check moves keyboard focus to the fields it opens, and a unit's problem on the settings screen is tied to its control (D-092).
- An import whose job was lost, as when the plugin is switched off while one runs, goes on from its place when Import and export is opened. Site Health's `cbuild_jobs` also reports an import that failed or stalled (D-082).
- A link from the Catalogue check opens the product's Part specs tab, or the variation it names. The script that does it is the plugin's first built file, `build/admin/part-specs.js`, loaded on the product screen alone (D-083, D-086).
- `Domain\Kit\Part::$stock`: a part's managed stock count, or null where stock is not managed. Nothing reads it yet.
- A value a person types is read with the shop's decimal separator and, when that does not read, with a point: in a shop that writes a comma, `8,25` and `8.25` are one value, on the Part specs panel, in a chart and in a mapped attribute.

### Changed

- A class that attaches hooks is built only on a request where its hooks can fire: wp-admin, WP-CLI, cron, REST or the storefront (D-067).
- A migration's status is an enum, and the rule for running migrations on an admin page is a service of its own (D-067). Nothing stored changes.
- The object-cache leg of the integration suite runs on a Redis server with Redis Object Cache's drop-in (D-066).
- The browser tests log in once for the run, and a draft pull request runs one desktop and one phone engine; every project runs once it is ready (D-085).
- Mutation testing covers the admin's labels and sentences, and every class it leaves out has its reason beside it (D-087).

### Fixed

- Uninstall forgets the ID Action Scheduler caches for the plugin's group. On a shop with a persistent object cache, a reinstall within ten minutes filed its jobs under a group that was gone (D-084).
- Deactivation unschedules a pending action whatever its arguments. With the group given, Action Scheduler cancelled only actions with no arguments, which was every action until this version (D-071).

## [0.2.0] - 2026-11-09

### Added

- The kit's four document schemas, `schema/kit-slots.json`, `schema/kit-rules.json`, `schema/kit-presets.json` and `schema/kit-assembly.json`, each at `schema_version` 1, with the domain's value objects that read the same documents and an integration test that holds the two together.
- **The spec keys:**
  - `deck_width`, `deck_length`, `wheelbase`, `hole_pattern`, `axle_width`, `deck_min`, `deck_max`, `truck_height`, `height_class`, `max_wheel`, `baseplate`, `axle_diameter`, `wheel_diameter`, `riser_thickness`, `bolt_length`, `bearing_bore`, `spacers_built_in`, `grip_width`, `grip_length` and `set_size`.
- **The fit rules R1 to R6 (`Domain\Rule`), each answering with findings:**
  - A severity, a message code, the values behind it, its source and the slots it read (D-055).
  - The message codes: `spec_missing`, `deck_below_range`, `deck_above_range`, `axle_narrower`, `axle_wider`, `pattern_mismatch`, `pattern_assumed`, `wheel_needs_riser`, `wheel_no_riser`, `limit_from_class`, `bolts_too_short`, `bolts_too_long`, `bore_mismatch`, `axle_assumed`, `spacers_built_in`, `grip_too_narrow`, `grip_too_short` and `length_unchecked`.
  - R3's seeded limits were checked against their sources and stand (D-054).
- The fit engine (`Domain\Fit`): each slot's options against the picks before it, the parts it hid grouped by rule and reason, the quantity a build takes of each part (R7), and a whole build held together for the cart (D-056).
- The change list for a pick that breaks later ones (the picks kept, each that no longer fits with the closest part that does, the build proposed and the undo) and the recommendation each slot after the deck starts on (D-057).
- Pricing (`Domain\Pricing`): each part at the price passed in times the quantity the build takes, the build discount off each part's price rounded half up, and the assembly fee on the parent, all in whole minor units (D-058).
- **The build validator the cart will use, and its invariant.**
  - The build validator the cart will use, which is the engine asked about a whole build, with the problems `slot_unknown`, `slot_empty`, `part_not_in_slot`, `part_sold_out` and `part_blocked`
  - And the invariant, over seeded random builds on a generated catalogue: what the engine offers, the validator accepts, and what it hides, the validator refuses (D-059).
- The picture's layout, from the specs to each layer's position and size: the deck by its width and length, the trucks by the wheelbase or the shape's usual one, the wheels at the axles' ends and the grip as a strip along the edge. It names every spec it had to assume (D-060).
- The engine's benchmark: each slot of a generated catalogue at 500, 1,000 and 2,000 candidates. It fails when the slowest slot at 500 takes 40 ms or more, or when the time grows faster than the candidates. `docs/BENCHMARK.md` has the figures.
- The rules' ids `r1`, `r2`, `r3`, `r4`, `r5`, `r6` and `r7`, and the names of the values each message code carries, which a finding may not add to.
- **The refusal codes, each the `reason` of a typed exception:**
  - `document_not_an_object`, `document_unknown_version`, `document_field_missing`, `document_wrong_type`, `document_out_of_range`, `document_bad_measure`, `document_bad_key`, `document_duplicate`, `slots_deck_not_first`, `slots_risers_after_hardware`, `rules_out_of_order`, `presets_unknown_slot`, `presets_slot_not_filled`, `spec_wrong_kind`, `spec_unknown_choice`, `spec_not_positive`, `spec_too_many`, `measure_malformed`, `measure_zero_denominator`, `measure_negative`, `part_id_not_positive`, `part_price_negative`, `discount_out_of_range` and `price_decimals_over_eight`.
- R1 holds a truck to whichever end of its deck range the maker publishes; the other end is open (D-062).
- The assembly fee in the shop's minor units at up to eight price decimals.
- **After Claude in Cowork's review (D-064):**
  - A slot that takes one unit needs no `set_size` on its parts
  - The risers step starts on the riser the wheels ask for
  - A swapped truck is the one nearest the new deck's width
  - A row of the specs index this version cannot read is passed over, and the part keeps its other specs
  - A missing spec's finding has the source `none`
  - A whole number followed by a fraction of one or more is refused
  - And the schemas' patterns refuse a trailing line break, as the domain does.
- **Gates:**
  - No words in a string in `src/Domain` (11), no exception of PHP's own made there (12), and no statement at the top of a file there that is not a declaration (13).
  - A mutant of the domain that only static analysis catches must be on a list (D-063).
  - The runs that measure the domain, and the benchmark, fail when they find nothing to measure.
- **`composer api:check` reads the schemas and the domain's codes.**
  - `composer api:check` reads the schemas, by path and by content, the spec keys, with each one's kind and unit, the message codes with their value names, the build problems, the rule ids and the refusal codes.
  - It also fails when `docs/HOOKS.md` dates an item to a version newer than the plugin header's, or `readme.txt` has no entry for that version (D-062).

### Changed

- The update's "View details" popup and the release's notes show `readme.txt`'s changelog, written for shop owners, not this file's (D-053).
- `composer api:check` also fails when the changelog's entry for an item's version does not name it (issue #5). The 0.1.0 entry now names its options and its site transient.
- **The line floor is on all of `src/`, at 95 %.**
  - The line floor is on all of `src/`, read from the unit and integration suites together by `composer test:coverage:all`; no class is left out by name (D-050, issue #6).
  - It is 95 %, up from 90 %, and each file's direct-access guard is left out of the count by one rule in `tools/coverage-merge.php` (D-061).
- Infection's floor outside the domain is 95 %, up from 90 % (D-061).
- The weekly canary fails on a high or critical advisory anywhere in the npm tree (D-051, issue #9).
- The toolchain: TypeScript 6.0, the newest `typescript-eslint` accepts, and `actions/github-script` 9 in the canary. Dependabot leaves TypeScript 6.1 and later, and `@types/node`'s major versions, alone (D-049).

### Fixed

- The browser test of the Plugins screen opens a page of its own, so a request cancelled by a reload is no longer reported as the screen's error (D-049).

## [0.1.0] - 2026-11-09

Milestone 1, the foundation. Nothing a shopper or shop owner sees yet: the skeleton the next eight milestones build on, with every CI gate wired and passing against it.

### Added

- **The bootstrap (`creative-skateboard-builder.php`):**
  - Headers, constants, the PHP and WordPress floors checked before the autoloader, the activation and deactivation hooks, compatibility declared for HPOS and the Cart and Checkout blocks, and boot on `plugins_loaded`.
  - Below PHP 8.5, WordPress 7.0 or WooCommerce 11.2 the plugin does nothing and shows one notice to people who can manage plugins (D-023).
- `Plugin`, a hand-written `Container` and the `Hookable` contract, in the PSR-4 layers `docs/STANDARDS.md` sets out, enforced by deptrac.
- The two tables, `cbuild_specs` and `cbuild_builds` (`Install\Schema`), created by the first migration on activation with nothing seeded (D-037). `dbDelta()` a second time changes nothing, and a table it fails to create fails the migration.
- **The migration framework (`Install\Migrations`):**
  - Versioned, ordered, idempotent steps; a lock taken in one statement that names its holder and expires after 300 seconds (D-021, D-033); batches that resume from a saved cursor, read from the table once the lock is held; a failed step retried after 1, 5 and 30 minutes, then hourly.
  - Migrations run inline only for a shop manager on an admin page, for up to 2 seconds, and otherwise in one queued `cbuild_migrate` action, which queues its own continuation (D-022, D-043).
- **Activation, deactivation and uninstall.**
  - Activation and deactivation on a single site and across a network, with a site added later installing itself (D-025)
  - Uninstall, which removes the tables, options, transients, scheduled actions with their logs and group, and the cache group, on every site, with or without WooCommerce active and on a PHP below the floor (D-024, D-039, D-043), and keeps order item meta.
- `Port\Clock` and `Port\Logger` with `Adapter\SystemClock` (UTC) and `Adapter\WooCommerceLogger` (source `creative-skateboard-builder`); `Port\Queue` over Action Scheduler.
- **The updater (`Updates\`):**
  - Reads the agency's release manifest over HTTPS, takes a package only from this plugin's own releases, refuses a zip whose SHA-256 does not match, and names only the plugin in its two requests.
  - Off with `CBUILD_DISABLE_UPDATES` or the `cbuild_updates_enabled` filter, whenever either is set; its own package is then refused, not installed unchecked.
- **The public API:**
  - The `cbuild_updates_enabled` filter
  - The constants `CBUILD_DISABLE_UPDATES`, `CBUILD_VERSION`, `CBUILD_FILE`, `CBUILD_PATH` and `CBUILD_URL`
  - The options `cbuild_db_version`, `cbuild_migrations` and `cbuild_migration_lock`
  - The site transient `cbuild_update_manifest`
  - The tables `cbuild_specs` and `cbuild_builds`
  - The `cbuild_migrate` action and the log source `creative-skateboard-builder`, each in `docs/HOOKS.md` and the snapshot (`tests/Fixtures/api-surface.json`). `composer api:check` fails when the code, the snapshot and the document disagree.
- **Tests:**
  - 153 unit tests
  - 62 integration tests in wp-env on the newest and oldest WordPress and WooCommerce, MySQL 8.4, MariaDB 10.11, HPOS off, HPOS syncing, multisite and with WordPress told a persistent object cache is present (a real shared cache is issue #4), among them two real processes racing for the migration lock
  - A browser smoke test on nine Playwright projects, with axe.
- **CI (`.github/workflows/ci.yml`):**
  - PHPCS, PHPStan level 9, deptrac, the grep gates and their self-test, the coverage floors, the API snapshot, the JavaScript and CSS standards, the asset budgets, Infection and StrykerJS, the benchmarks, the integration matrix, Plugin Check on the built zip, the zip installed, upgraded over itself and uninstalled, the browser projects, Lighthouse CI, a release dry run, the dependency audits and a gitleaks scan, with every action pinned to a commit SHA.
  - A weekly canary on WordPress trunk and WooCommerce's pre-release, the release workflow with CycloneDX SBOMs, and Dependabot.
- Docs: `HOOKS.md`, `SETTINGS.md`, `SECURITY.md`, `PRIVACY.md`, `A11Y.md`, `BENCHMARK.md`, `DECISIONS.md` (D-020 to D-048), `reviews/M1.md`, `README.md` and `readme.txt`; the POT file.

[1.6.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.5.0...v1.6.0
[1.5.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.9.0...v1.0.0
[0.9.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/zachatkinson/creative-skateboard-builder/releases/tag/v0.1.0
