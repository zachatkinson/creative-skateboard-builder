# Hooks and the public API

Everything another plugin, a theme or a shop's own code may rely on, added as it appears: filters and actions, constants, options, tables, scheduled actions, the names the plugin writes under, the kit's document schemas and the spec keys. Names carry the `cbuild_` prefix. An item listed in the spec and not here is not part of the API.

`composer api:check` reads the code and fails when an item is missing from this file or from `tests/Fixtures/api-surface.json`. Renaming or removing anything here is a breaking change and needs Zach.

## Contents

- [Stability from 1.0.0](#stability-from-100)
- [Milestone 1: the foundation (0.1.0)](#milestone-1-the-foundation-010)
  - [`cbuild_updates_enabled` (filter)](#cbuild_updates_enabled-filter)
  - [`CBUILD_DISABLE_UPDATES` (constant)](#cbuild_disable_updates-constant)
  - [Constants the plugin defines](#constants-the-plugin-defines)
  - [Options](#options)
  - [Site transients](#site-transients)
  - [Tables](#tables)
  - [Scheduled actions](#scheduled-actions)
  - [Log source](#log-source)
- [Milestone 2: the domain (0.2.0)](#milestone-2-the-domain-020)
  - [Document schemas](#document-schemas)
  - [Spec keys](#spec-keys)
  - [Findings and message codes](#findings-and-message-codes)
  - [Build problems](#build-problems)
  - [Refusal codes](#refusal-codes)
- [Milestone 3: specs (0.3.0)](#milestone-3-specs-030)
  - [Index sources](#index-sources)
  - [Product meta](#product-meta)
  - [Post types](#post-types)
  - [Settings keys](#settings-keys)
  - [Options](#options-1)
  - [User options](#user-options)
  - [Scheduled actions](#scheduled-actions-1)
  - [The specs sheet](#the-specs-sheet)
  - [The Catalogue check](#the-catalogue-check)
  - [WP-CLI commands](#wp-cli-commands)
  - [Abilities](#abilities)
  - [Site Health](#site-health)
  - [REST routes](#rest-routes)
- [Milestone 4: kits (0.4.0)](#milestone-4-kits-040)
  - [Product types](#product-types)
  - [Kit meta](#kit-meta)
  - [The state route](#the-state-route)
  - [Filters](#filters)
  - [Actions the plugin listens for](#actions-the-plugin-listens-for)
  - [Abilities](#abilities-1)
- [Milestone 5: cart and checkout (0.5.0)](#milestone-5-cart-and-checkout-050)
  - [Adding a build](#adding-a-build)
  - [Cart item keys](#cart-item-keys)
  - [Why a build is not added](#why-a-build-is-not-added)
  - [A build in the cart stays whole](#a-build-in-the-cart-stays-whole)
  - [A build shown in the carts](#a-build-shown-in-the-carts)
  - [Shipping, express pay and delivery](#shipping-express-pay-and-delivery)
  - [Order item keys](#order-item-keys)
- [Milestone 6: the builder (0.6.0)](#milestone-6-the-builder-060)
  - [The build link](#the-build-link)
  - [What the state route's answer gains](#what-the-state-routes-answer-gains)
  - [The Builder block](#the-builder-block)
  - [Filters](#filters-1)
  - [Adding a build: `replace`](#adding-a-build-replace)
  - [Edit build on a kit's line](#edit-build-on-a-kits-line)
  - [Styling the builder](#styling-the-builder)
  - [DOM events](#dom-events)
- [Milestone 8: orders and after (0.8.0)](#milestone-8-orders-and-after-080)
  - [The state route and the price ability](#the-state-route-and-the-price-ability)
  - [Saved builds and My builds](#saved-builds-and-my-builds)
  - [Styling the board's top](#styling-the-boards-top)
  - [Styling the 3D view](#styling-the-3d-view)
  - [The workshop: the Build box, the assembly ticket and the orders list](#the-workshop-the-build-box-the-assembly-ticket-and-the-orders-list)
  - [The order emails](#the-order-emails)
  - [Privacy tools and orders](#privacy-tools-and-orders)
- [Milestone 15: the admin (1.5.0)](#milestone-15-the-admin-150)
  - [The admin screens' scripts and styles](#the-admin-screens-scripts-and-styles)
  - [Offer in the builder again](#offer-in-the-builder-again)
- [Milestone 19: your own graphic (1.9.0)](#milestone-19-your-own-graphic-190)
  - [Uploads](#uploads)
- [Milestone 20: the proof and the print file (1.10.0)](#milestone-20-the-proof-and-the-print-file-1100)
  - [Proof, approval and the print file](#proof-approval-and-the-print-file)

## Stability from 1.0.0

**From 1.0.0 this list is frozen, and Semantic Versioning holds** (docs/AUDIT.md, dimension 10). No minor or patch release removes or renames anything here or changes what it means, with one exception until a shop other than the demo runs the plugin (D-1704).
Until then a minor release may remove or change an item, and each is documented: beside the item here, in the changelog's Removed or Changed section and, where the last release's snapshot had it, in `tools/api-removed.txt` with its decision.
A member that code of the previous release can reach during the update stays `@api` for one release and goes in the next (expand and contract). Once another shop runs the plugin, the rules below hold without exception.

- **REST responses** only gain fields; a removal or a rename is a `v2` namespace, with `v1` kept until the next major release.
- **A hook to retire** is deprecated first, with `apply_filters_deprecated()` or `do_action_deprecated()`, and kept until the next major release and for at least six months.
- **Settings, option and meta keys** are never renamed in place: a migration copies them and the old key stays readable until the next major release.
- **Block attributes** keep working through the block's `deprecated` entries.
- **The builder's own is not API.** What the sections below call the builder's own (its template markup, the store's state, the state route's `view`, the keys of the builder's forms that start with an underscore, and markup said to be the plugin's own) is not part of the API and may change in any release.
- **The snapshot.** `tests/Fixtures/api-surface.json` as committed with 1.0.0 is the snapshot the next releases are held to.

## Milestone 1: the foundation (0.1.0)

The foundation adds one filter and one constant a site may set, both for the updater, and four constants it defines itself. It adds no action, REST route, ability, block, WP-CLI command, setting key, meta key, CSS class or DOM event.

### `cbuild_updates_enabled` (filter)

- **Since:** 0.1.0
- **Signature:** `apply_filters( 'cbuild_updates_enabled', bool $on ): bool`
- **What it does:** decides whether the plugin checks the agency's release manifest for a new version. `$on` is true unless `CBUILD_DISABLE_UPDATES` is defined and true. When the answer is false the plugin offers no update, shows no release details and makes no outbound request.
  A package of its own that WordPress was offered earlier is then refused with the error `cbuild_updates_off`, not left to install unchecked (D-043).
- **Where it runs:** `Updates\Updater::enabled()`, each time WordPress asks the plugin about an update, release details or a download, also while WooCommerce is missing, so a fix still arrives (D-003). It can be added at any point, a theme's `functions.php` included.
- **Example:**

```php
add_filter( 'cbuild_updates_enabled', '__return_false' );
```

### `CBUILD_DISABLE_UPDATES` (constant)

- **Since:** 0.1.0
- **What it does:** `define( 'CBUILD_DISABLE_UPDATES', true );` in `wp-config.php` turns the update check off for a site whose releases are deployed another way. The `cbuild_updates_enabled` filter runs after it and may turn the check back on.
- **Where it is read:** `Updates\Updater::enabled()`.

### Constants the plugin defines

Defined by the main file as soon as the plugin loads, also below the floors. Read them; never define them.

| Constant | Since | What it holds |
| --- | --- | --- |
| `CBUILD_VERSION` | 0.1.0 | The plugin's version, the same as its header. |
| `CBUILD_FILE` | 0.1.0 | The main file's full path. |
| `CBUILD_PATH` | 0.1.0 | The plugin's folder, with a trailing slash. |
| `CBUILD_URL` | 0.1.0 | The plugin's URL, with a trailing slash. |

### Options

Per site. All three are removed on uninstall.

| Option | Since | Autoloaded | What it holds |
| --- | --- | --- | --- |
| `cbuild_db_version` | 0.1.0 | Yes | The installed schema version. Behind the code's version means migrations are pending. |
| `cbuild_migrations` | 0.1.0 | No | Each migration's status, attempts, cursor, last error and, after a failure, the time of its next attempt, so an interrupted one resumes and a failing one waits. |
| `cbuild_migration_lock` | 0.1.0 | No | The time the running migration took or last refreshed the lock, in UTC seconds, then a colon and a token naming the run that holds it (D-033). It expires after 300 seconds (D-021). Read it, never write it. |

### Site transients

| Transient | Since | What it holds |
| --- | --- | --- |
| `cbuild_update_manifest` | 0.1.0 | The release manifest, cached for 12 hours, or for 1 hour after a failed request. One for the network. Removed on uninstall. |

### Tables

Per site, each named with the site's table prefix first (`wp_cbuild_specs` on a default install). The columns are in the spec's Data model and in `Install\Schema`. Read them if you must; write them only through the plugin. All are dropped on uninstall and when a network site is deleted.

| Table | Since | What it holds |
| --- | --- | --- |
| `cbuild_specs` | 0.1.0 | One row per part and spec: the index the fit engine reads, filled from 0.3.0. |
| `cbuild_builds` | 0.1.0 | Saved builds, filled from 0.8.0. |
| `cbuild_parts` | 0.4.0 | What a build needs to know of each part, one row per product or variation and price context: whether it may be sold, its brand, price, stock, a variation's attribute values and its specs. [Detail](#detail-of-cbuild_parts) |

#### Detail of cbuild_parts

- What a build needs to know of each part, one row per product or variation and price context: whether it may be sold, its brand, price, stock, a variation's attribute values and its specs; from 1.0.0 also the part's look and card as the builder shows them, kept for an hour (D-289).
- Derived from the shop: a row is read again when its part moves, so a row is never the place to change a part.
- To have rows read again, do `cbuild_parts_changed`.

### Scheduled actions

Action Scheduler, in the group `creative-skateboard-builder`.

| Action | Since | Arguments | What it does |
| --- | --- | --- | --- |
| `cbuild_migrate` | 0.1.0 | None | Runs pending migrations off the request, within a 20 second budget, and queues itself again if there is more. [Detail](#detail-of-cbuild_migrate) |

#### Detail of cbuild_migrate

- Runs pending migrations off the request, within a 20 second budget, and queues itself again if there is more.
- At most one is pending at a time, beside the one that is running (D-022, D-043).
- After a failed step the next run is scheduled 1, 5 and 30 minutes later, then hourly (D-033).
- A shop manager's admin page runs them inline for up to 2 seconds and leaves the rest to this action.

Pending actions are unscheduled on deactivation. Every action in the group, with its logs and the group's own row, is deleted on uninstall (D-024).

### Log source

Every log line goes through `wc_get_logger()` with the source `creative-skateboard-builder` (since 0.1.0), under WooCommerce > Status > Logs.

## Milestone 2: the domain (0.2.0)

The domain adds no hook, route, setting, option, table or meta key. It fixes two things other code will read from milestone 3 on: the shape of a kit's four documents, and the keys a part's specs are stored under.

### Document schemas

A kit is seven JSON documents, the six below and `schema/kit-layout.json`. Each has a JSON Schema (draft 4) in the plugin's `schema/` folder, which is what the Build tab and the imports validate against with `rest_validate_value_from_schema()`. Every document carries `schema_version`, now 1; a document of a version the plugin does not know is refused, never guessed at.
The meta keys that hold the documents arrive with the kit in milestone 4.

| Schema | Since | What the document holds |
| --- | --- | --- |
| `schema/kit-slots.json` | 0.2.0 | The kit's slots in step order, 1 to 20, the deck first: each one's key, label, help, whether it is required, the units a build takes, its default part and where its parts come from (categories, brands, products, attribute terms). |
| `schema/kit-rules.json` | 0.2.0 | Each fit rule, R1 to R6, on or off, with R1's tolerances, R3's limits by height class and its riser table, and whether R6 checks a deck's length. Measures are decimal strings in the rule's unit, with no unit mark. |
| `schema/kit-presets.json` | 0.2.0 | Up to six presets: a name, a description and a part for each slot it fills; from 1.0.0 also an optional `image`, a rider photo's attachment ID for the preset's tile (D-252). |
| `schema/kit-assembly.json` | 0.2.0 | Whether assembly is on by default, its fee as a decimal string in the shop's currency, the lead time and the returns notice. |
| `schema/kit-picture.json` | 0.7.0 | The picture's settings: the field order, slot keys from the bottom of the stack, each once, 20 at most; and the field wheelbase, where the trucks sit on a deck that gives none. [Detail](#detail-of-schemakit-picturejson) |
| `schema/kit-layout.json` | 1.0.0 | The kit's layout, in the product meta `_cbuild_layout`: the stage's side and the board's size on a desktop and the steps' search, from 1.1.0 also `motion` and `show_presets` (D-255, D-256, D-315). See Kit meta. A kit may have none: each setting reads as its default. |
| `schema/kit-settings.json` | 1.2.0 | The kit's settings from 1.2.0 on (D-354): `builder_page`, `start_button`, `width_guide` and `lead_days` (#142), and from 1.3.0 `wheel_guide` (#134), `swaps` (#135, D-397), and `guide`, and from 1.13.0 `common_width` (#381). [Detail](#detail-of-schemakit-settingsjson) |
| `schema/settings.json` | 0.3.0 | Not a kit document: the shape of the option `cbuild_settings` as the plugin writes it. [Detail](#detail-of-schemasettingsjson) |
| `schema/order-snapshot.json` | 0.5.0 | Not a kit document: the order item meta `_cbuild_snapshot`, a build as it was sold. See Order item keys. From 1.2.0 it closes no object with properties (`additionalProperties`), as the state route's schema does not, so a reader that checks a snapshot against one release's schema accepts the keys a later release adds. |

#### Detail of schema/kit-picture.json

- The picture's settings: the field order, slot keys from the bottom of the stack, each once, 20 at most; and the field wheelbase, where the trucks sit on a deck that gives none, inches as a decimal string from 10 to 20, or empty.
- A slot the order leaves out is drawn after it in the usual order (deck, grip, trucks, wheels), and a key the kit has no slot for is passed over.
- Unlike the others, a kit may have none: it is drawn in the usual order with the wheelbase guessed from the deck's shape (D-192).

#### Detail of schema/kit-settings.json

Since 1.2.0: `_cbuild_settings` (named in the text below).

- The kit's settings from 1.2.0 on (D-354):
  `builder_page`, `start_button`, `width_guide` and `lead_days` (#142), and from 1.3.0 `wheel_guide` (#134), `swaps` (#135, D-397), and `guide`, `picks` and `ratings` (#134, #137, D-409), and from 1.4.0 `view_3d` and `tricks` (#139, D-474), and from 1.5.0 `board_view` (#156, D-690), `view_3d_opens` (D-660), `save_build` and `build_link` (the options audit's S1 and S2, D-650),
  `assembly` (B6, D-651) and `slot_questions` (C1, D-652), and from 1.6.0 `ar` (D-909), and from 1.8.0 `trick_ollie`, `trick_kickflip`, `trick_heelflip`, `trick_shove_it`, `trick_360_flip`, `view_zoom`, `view_pan`, `view_top`, `view_under`, `view_side` and `view_graphic` (D-1951), from 1.9.0 `own_graphic` (D-2076), and from 1.10.0 `shop_switches` (D-2541),
  and from 1.13.0 `common_width` (#381, D-3887), as `_cbuild_settings` below has them.
- Unlike every other kit document, it lets through a key it does not know (`additionalProperties` true at the top), so a later release adds its settings here and the release before still reads the kit.
- A kit may have none.

#### Detail of schema/settings.json

- Not a kit document: the shape of the option `cbuild_settings` as the plugin writes it.
- `attribute_mapping` is up to 50 lines, each an `attribute` of 1 to 190 characters, a `spec` that is a spec key and a `unit` of `in`, `mm` or empty; `source_order` is `table`, `field` and `attribute`, each once.
- From 0.4.0 it also holds the five keys that version adds, listed under Settings keys with their ranges: the discount as text, the coupon's place, the rate as a whole number, the header's name, and a new kit's assembly as `schema/kit-assembly.json` has it; from 1.5.0 the Recommended order (D-661), a string with no enum, so an order a later release adds still passes;
  from 1.9.0 the seven keys of shoppers' graphics, each a whole number in its range (D-2112);
  and from 1.10.0 the free space to keep, the six keys of the print file (D-2200), and the shop's defaults for a kit's features, an object of the twelve switches a kit may leave to the shop, eleven booleans and `board_view`, which this release writes as `2d`, `3d` or `both`, with other keys allowed in it (D-2492);
  and from 1.11.0 the least resolution to order, graphic_least_dpi, a whole number from 50 to 200 (#323, D-3171).
- The view, and the two choices of a shopper's graphic, what white prints as and the print file's type, are strings with no enum, so a view, a white or a file type a later release adds passes after a rollback, is kept as stored and reads as this release's default (D-2900).
- Each is listed under Settings keys.
- Other keys are allowed, so a later version's settings pass.
- It has no `schema_version`: a key that is missing or malformed reads as its default.

A schema says what shape a document has. Five things it cannot say are checked when the document is read: slot keys are unique, the deck is the first slot, the risers come before the hardware, R1's `axle_warn` is at least its `axle_fit`, and each row of R3's riser table reaches further than the one before. A preset must also fill every required slot and name only slots the kit has.

A change to a schema that refuses a document it accepted before is a breaking change and comes with a new `schema_version` and a migration.

### Spec keys

The keys a part's specs are stored under: in the specs index (`cbuild_specs`), in a part's meta and in imports from milestone 3. Each has one kind. A measure has one unit, and is held to four decimal places.

| Key | Since | Kind | Unit or values | What it is |
| --- | --- | --- | --- | --- |
| `deck_width` | 0.2.0 | Measure | in | A deck's width. |
| `deck_length` | 0.2.0 | Measure | in | A deck's length. |
| `wheelbase` | 0.2.0 | Measure | in | A deck's wheelbase. |
| `hole_pattern` | 0.2.0 | Choice | `new_school`, `old_school`, `both` | The mounting pattern a deck is drilled for. |
| `axle_width` | 0.2.0 | Measure | in | A truck's axle width. |
| `deck_min` | 0.2.0 | Measure | in | The narrowest deck a truck's maker gives for it. |
| `deck_max` | 0.2.0 | Measure | in | The widest deck a truck's maker gives for it. |
| `truck_height` | 0.2.0 | Measure | mm | A truck's height. |
| `height_class` | 0.2.0 | Choice | `low`, `mid`, `high` | The height class a truck is sold in. |
| `max_wheel` | 0.2.0 | Measure | mm | The largest wheel a truck takes without risers. |
| `baseplate` | 0.2.0 | Choice | `new_school`, `old_school`, `both` | The mounting pattern a truck's baseplate takes. |
| `axle_diameter` | 0.2.0 | Measure | mm | A truck's axle diameter. |
| `wheel_diameter` | 0.2.0 | Measure | mm | A wheel's diameter. |
| `bearings_included` | 1.0.0 | Flag | | Whether wheels come with their bearings, so they take no others and fill the kit's Bearings slot (D-246). |
| `riser_thickness` | 0.2.0 | Measure | in | A riser's thickness. |
| `bolt_length` | 0.2.0 | Measure | in | The length of a hardware set's bolts. |
| `bearing_bore` | 0.2.0 | Measure | mm | A bearing's bore. |
| `spacers_built_in` | 0.2.0 | Flag | | Whether a bearing has its spacers built in. |
| `grip_width` | 0.2.0 | Measure | in | A sheet of grip tape's width. |
| `grip_length` | 0.2.0 | Measure | in | A sheet of grip tape's length. |
| `set_size` | 0.2.0 | Count | | How many units one of the product holds: a pair of trucks is 2. Needed only in a slot that takes more than one unit. |
| `nose_length` | 1.4.0 | Measure | in | A deck's nose, from the nose truck's outer holes to the tip. Optional: the 3D view alone reads it, and a deck without one gets the rest of its length past the holes, a quarter inch more than its tail (#139, D-473). |
| `tail_length` | 1.4.0 | Measure | in | A deck's tail, from the tail truck's outer holes to the tip. Optional, as `nose_length`: a deck that gives one and not the other gets the rest of its length for the other. |
| `concave_depth` | 1.4.0 | Measure | in | How deep a deck's concave is across its width. Optional: the 3D view alone reads it, 0.45 in where a deck gives none, and at most a quarter of the deck's width. |
| `kick_angle` | 1.4.0 | Count | whole degrees | The angle of a deck's nose and tail. Optional: the 3D view alone reads it, 20 where a deck gives none, and at most 45. |
| `wheel_width` | 1.4.0 | Measure | mm | A wheel's width. Optional: the picture and the 3D view read it, and a wheel without one is drawn three fifths as wide as its diameter, as before (D-471). |
| `bushing_colour` | 1.8.0 | Choice | `black`, `white`, `grey`, `red`, `orange`, `yellow`, `green`, `blue`, `purple`, `pink` | The colour of a truck's bushings (`@since 1.8.0`, D-2011). [Detail](#detail-of-bushing_colour) |

#### Detail of bushing_colour

- The colour of a truck's bushings (`@since 1.8.0`, D-2011).
- Optional, and no rule reads it: the 3D view draws the bushings in it (`view.scene.trucks.bushings`), and in its usual urethane where the trucks give none.
- Kept in the part's meta with the rest, read whatever its case, and a variation left blank takes its product's.
- Not in the specs index.
- Its values are `Domain\Spec\BushingColour`'s, a class of its own, not a case of `SpecKey`, since 1.7.0 loads that enum before an update swaps the files (D-1351).

### Findings and message codes

A fit rule answers with findings. Each carries its rule (`r1`, `r2`, `r3`, `r4`, `r5` or `r6`, and `r7` for a part with no `set_size` in a slot that takes more than one unit; all since 0.2.0), a severity, a message code, the values behind it, where the figure came from and the slots it read.
The state route carries them from milestone 4, and the translations turn a code and its values into a sentence. The domain holds no words.

Severities, since 0.2.0: `fits` (a note: a default was taken for a spec the part does not give), `warn` (the build can go ahead) and `block` (it can't). Sources, since 0.2.0: `maker` (a spec on the part), `kit` (a kit setting), `standard` (the trade's usual figure) and `none` (no figure: the finding is that a spec is missing).

| Code | Since | Rule | Severity | Values | What it means |
| --- | --- | --- | --- | --- | --- |
| `spec_missing` | 0.2.0 | Any | Block | `spec` | The part lacks a spec the rule needs, so it is not offered. |
| `deck_below_range` | 0.2.0 | R1 | Block | `deck_width`, `deck_min`, `deck_max` | The deck is narrower than the truck maker's range. |
| `deck_above_range` | 0.2.0 | R1 | Block | `deck_width`, `deck_min`, `deck_max` | The deck is wider than the truck maker's range. |
| `axle_narrower` | 0.2.0 | R1 | Warn or block | `deck_width`, `axle_width`, `gap` | A truck with no range has an axle narrower than the deck by more than the kit allows. |
| `axle_wider` | 0.2.0 | R1 | Warn or block | `deck_width`, `axle_width`, `gap` | The same, with the axle wider than the deck. |
| `pattern_mismatch` | 0.2.0 | R2 | Block | `hole_pattern`, `baseplate` | The baseplate does not take the deck's mounting pattern. |
| `pattern_assumed` | 0.2.0 | R2 | Fits | `hole_pattern` | The deck gives no pattern and was counted as new school. |
| `wheel_needs_riser` | 0.2.0 | R3 | Warn | `wheel_diameter`, `limit`, `over`, `riser` | The wheel is over the truck's limit; a riser of at least `riser` clears it. |
| `wheel_no_riser` | 0.2.0 | R3 | Warn | `wheel_diameter`, `limit`, `over` | The wheel is further over the limit than any riser in the kit's table covers. |
| `limit_from_class` | 0.2.0 | R3 | Fits | `height_class`, `limit` | The truck gives no largest wheel, so its height class's limit was used. |
| `riser_not_in_stock` | 1.0.0 | R3 | Block | `wheel_diameter`, `limit`, `over`, `riser` | The wheels step hides the wheel: no riser of at least `riser` is in stock (D-245). |
| `riser_no_bolts` | 1.0.0 | R3 | Block | `wheel_diameter`, `limit`, `over`, `riser` | The wheels step hides the wheel: risers that clear it are in stock, and no bolts in stock reach through them (D-245). |
| `riser_no_slot` | 1.0.0 | R3 | Block | `wheel_diameter`, `limit`, `over`, `riser` | The wheels step hides the wheel: it needs a riser and the kit has no Risers slot (D-245). |
| `bolts_too_short` | 0.2.0 | R4 | Block | `bolt_length`, `shortest`, `usual`, `riser_thickness` | The bolts are shorter than 7/8 in plus the riser. |
| `bolts_too_long` | 0.2.0 | R4 | Warn | `bolt_length`, `shortest`, `usual`, `riser_thickness` | The bolts are more than 1/4 in longer than usual and will stand proud. |
| `riser_bolts_short` | 1.0.0 | R4 | Block | `riser_thickness`, `shortest` | The risers step hides the riser: no bolts in stock are `shortest` or longer (D-245). |
| `bore_mismatch` | 0.2.0 | R5 | Block | `bearing_bore`, `axle_diameter` | The bearing's bore is not the axle's diameter. |
| `axle_assumed` | 0.2.0 | R5 | Fits | `axle_diameter` | The truck gives no axle diameter and was counted as 8 mm. |
| `spacers_built_in` | 0.2.0 | R5 | Block | None | The bearings have their spacers built in, so separate spacers are not offered. As a spec key it is the bearing's flag. |
| `bearings_included` | 1.0.0 | R5 | Block | None | The wheels come with their bearings, so a separate bearing is not offered. As a spec key it is the wheels' flag. |
| `grip_too_narrow` | 0.2.0 | R6 | Block | `grip_width`, `deck_width` | The sheet is narrower than the deck. |
| `grip_too_short` | 0.2.0 | R6 | Block | `grip_length`, `deck_length` | The sheet is shorter than the deck. |
| `length_unchecked` | 0.2.0 | R6 | Fits | None | The deck gives no length, so the length check was skipped. |

The names under Values are public too: a translation's placeholders are written against them. A finding may leave a value out (a maker's range with one end published carries that end only) and never carries one its code does not name.

A measure among the values is in its spec's unit; `gap` is in inches, `limit` and `over` in millimetres, and `riser`, `shortest` and `usual` in inches.

### Build problems

Before a build is sold, the validator checks the whole of it and answers with what is wrong, if anything. Each problem carries one of these codes, the slot, the part where there is one, and for a part that does not fit, the findings that block it. The cart's notices and the state route carry them from milestones 4 and 5.

| Code | Since | What it means |
| --- | --- | --- |
| `slot_unknown` | 0.2.0 | The build holds a pick for a slot the kit does not have. |
| `slot_empty` | 0.2.0 | A slot the kit requires is empty. |
| `part_not_in_slot` | 0.2.0 | The part is not one of the slot's parts. |
| `part_sold_out` | 0.2.0 | The part cannot be bought now. |
| `part_short` | 0.4.0 | The part is in stock, but the shop holds fewer than the build takes of it: one truck left, sold singly, where a build takes two. |
| `part_blocked` | 0.2.0 | The part does not fit the rest of the build. Its findings say why. |

A build that only warns has no problem and can go to the cart.

### Refusal codes

When the domain refuses what it was given, it answers with a typed exception whose `reason` is one of these codes and, for a document, the path of the field. The Build tab, the Part specs panel and the imports turn them into a notice beside the field from milestones 3 and 4.

| Code | Since | Refuses | What it means |
| --- | --- | --- | --- |
| `document_not_an_object` | 0.2.0 | A kit document | The document, or an object inside it, is not an object. |
| `document_unknown_version` | 0.2.0 | A kit document | Its `schema_version` is one this version does not read. |
| `document_field_missing` | 0.2.0 | A kit document | A required field is not there. |
| `document_wrong_type` | 0.2.0 | A kit document | A field holds the wrong kind of value. |
| `document_out_of_range` | 0.2.0 | A kit document | A number, a list's length or a text's length is outside what the schema allows. |
| `document_bad_measure` | 0.2.0 | A kit document | A length or the fee is not a decimal with a point and up to four places. |
| `document_bad_key` | 0.2.0 | A kit document | A key or an attribute's taxonomy is not in its form. |
| `document_duplicate` | 0.2.0 | A kit document | A slot's key appears twice. |
| `slots_deck_not_first` | 0.2.0 | The slots | The first slot is not the deck. |
| `slots_risers_after_hardware` | 0.2.0 | The slots | The risers come after the hardware. The bolts are picked to reach through the riser, so the risers come first. |
| `rules_out_of_order` | 0.2.0 | The rules | A tolerance is under the one before it, or a riser row does not reach further than the last. |
| `presets_unknown_slot` | 0.2.0 | The presets | A preset picks for a slot the kit does not have. |
| `presets_slot_not_filled` | 0.2.0 | The presets | A preset leaves a required slot empty. |
| `spec_wrong_kind` | 0.2.0 | A part's spec | The value is not of the key's kind: a measure, a choice, a flag or a count. |
| `spec_unknown_choice` | 0.2.0 | A part's spec | The value is not one of the choice's. |
| `spec_not_positive` | 0.2.0 | A part's spec | A measure or a count of nothing. |
| `spec_too_many` | 0.2.0 | A part's spec | A count over 1,000. |
| `measure_malformed` | 0.2.0 | A typed measure | The text is not a number, a fraction or a mixed number, with or without its unit. |
| `measure_zero_denominator` | 0.2.0 | A typed measure | A fraction over zero. |
| `measure_negative` | 0.2.0 | A measure | A length below nothing. |
| `part_id_not_positive` | 0.2.0 | A part | The product id is not one or more. |
| `part_price_negative` | 0.2.0 | A part | The price is below nothing. |
| `discount_out_of_range` | 0.2.0 | A quote | The build discount is below 0 or is 100 % or more. |
| `price_decimals_over_eight` | 0.2.0 | A quote | The shop's prices have more than eight decimal places. |

A spec row in the index whose key this version does not know is passed over, not refused, so a part keeps its other specs after a rollback.

## Milestone 3: specs (0.3.0)

The rest of this milestone's items are added here as each lands.

### Index sources

Where a spec's value can come from, as the shop's source order names it, and as the Catalogue check's findings say. The reference says what in that source. Which source wins where two disagree is the shop's setting; the order below is the default.
Until 1.7.0 the specs index kept both in its `source` and `source_ref` columns; 1.7.0 no longer read or wrote them, and 1.8.0 drops them (D-1344, D-1955).

| Source | Since | What it is | Reference |
| --- | --- | --- | --- |
| `table` | 0.3.0 | The spec table and size the part names: a maker's chart. | The table and the size. |
| `field` | 0.3.0 | The part's own Part specs field. | Empty, or `parent` when a variation takes its parent's value. |
| `attribute` | 0.3.0 | A product attribute the shop mapped to the spec. | The attribute's name, such as `pa_width`. |

### Product meta

| Key | Since | On | What it holds |
| --- | --- | --- | --- |
| `_cbuild_specs` | 0.3.0 | Products and variations | The part's own specs: an array with a value per spec key, each as text in the key's unit with a point for the decimal (`8.2500`), a choice's value, `1` or `0` for a flag, or digits for a count. [Detail](#detail-of-_cbuild_specs) |
| `_cbuild_spec_table` | 0.3.0 | Products and variations | The spec table and size the part names: an array with `table`, the table's post ID as a number, and `size`, the size's name as text. A variation left blank for either takes its parent's. |
| `_cbuild_layer` | 0.7.0 | Products and variations | The part's layer image for the picture: an attachment's ID as text. [Detail](#detail-of-_cbuild_layer) |
| `_cbuild_not_offered` | 1.2.0 | Products and variations | "Not offered in the builder", from the Part specs panel: `yes` when ticked, and none when not (`@since 1.2.0`, #116, D-351). [Detail](#detail-of-_cbuild_not_offered) |
| `_cbuild_rank` | 1.3.0 | Products and variations | The part's rank in its slot, from the Part specs panel's Rank group: a whole number from 0 to 999999999 as digits, higher being better, and none where the shop gives it none (`@since 1.3.0`, #135, D-395). [Detail](#detail-of-_cbuild_rank) |
| `_cbuild_pack` | 1.8.0 | Wheel products | A mixed pack (`@since 1.8.0`, D-1901), from the Part specs panel's Mixed pack card and the specs sheet's `pack_wheels` column: `array{ wheels: list<int>, mixed: bool }`. [Detail](#detail-of-_cbuild_pack) |
| `_cbuild_rows` | 0.3.0 | Spec tables | The table's rows, a list. Each row: `size`, the size's name, up to 40 characters; `specs`, a value per spec key, as text in the key's unit with a point for the decimal; `source`, where the row was read, up to 200 characters; `read_on`, the day it was read as `2026-11-10`, or empty. |
| `_cbuild_seed` | 0.3.0 | Spec tables | On a table the plugin made: `independent`, `thunder` or `venture`. A table the shop made has none. Read it, never write it. |

#### Detail of _cbuild_specs

- The part's own specs: an array with a value per spec key, each as text in the key's unit with a point for the decimal (`8.2500`), a choice's value, `1` or `0` for a flag, or digits for a count.
- A variation with no value for a key takes its parent's.
- A key the plugin does not know is ignored.
- Write it through the product's CRUD; the Part specs panel and the import do.

#### Detail of _cbuild_layer

- The part's layer image for the picture: an attachment's ID as text.
- The Part specs panel stores only a PNG, WebP or AVIF in the Media Library, of a type the server's image library reads, whose four corners are transparent and which holds two pixels to the millimetre of the size the picture draws the part at, across or along (D-190).
- A variation with none takes its parent's.
- Uninstall removes it.

#### Detail of _cbuild_not_offered

- "Not offered in the builder", from the Part specs panel: `yes` when ticked, and none when not (`@since 1.2.0`, #116, D-351).
- Ticked, the part is no part of any kit: it is the first value, false, of the part-available filter below.
- A variable product's box keeps out every variation; a variation's keeps out that variation alone.
- Uninstall removes it.

#### Detail of _cbuild_rank

- The part's rank in its slot, from the Part specs panel's Rank group: a whole number from 0 to 999999999 as digits, higher being better, and none where the shop gives it none (`@since 1.3.0`, #135, D-395).
- Smart swaps' "better" is the next rank up among the parts that fit; in a slot where no part has one it is the next price up.
- A variation with none takes its product's.
- It is the first value of `cbuild_part_rank`.
- Uninstall removes it.

#### Detail of _cbuild_pack

- A mixed pack (`@since 1.8.0`, D-1901), from the Part specs panel's Mixed pack card and the specs sheet's `pack_wheels` column: `array{ wheels: list<int>, mixed: bool }`.
- `wheels` lists up to four wheel products' IDs in the order their faces read, empty when none, each a published product a kit's wheels slot takes when saved, and never the pack itself; `mixed` is the "Mixed pack" tick, which reads the first four gallery photos as the wheels' faces.
- None where the product is no pack.
- It is kept on the product, never on a size: from 1.9.0 each size of a product sold in sizes takes its product's pack and gallery, as it takes the product's photo where it has none (#256, D-2171).
- A reader takes what is stored through `Support\PackMeta::read()`, which holds it to that shape.
- Uninstall removes it.

### Post types

| Post type | Since | What it is |
| --- | --- | --- |
| `cbuild_spec_table` | 0.3.0 | A maker's size chart: the title is the maker's name, the rows are in `_cbuild_rows`. Only a published one feeds the index. [Detail](#detail-of-cbuild_spec_table) |

#### Detail of cbuild_spec_table

- A maker's size chart: the title is the maker's name, the rows are in `_cbuild_rows`.
- Only a published one feeds the index.
- Not public: it has no page, archive, search result, sitemap entry or REST route, and every capability on it is `manage_woocommerce`.
- The shop edits it at WooCommerce > Builder > Spec tables (`admin.php?page=cbuild`, and from 1.14.0 `admin.php?page=cbuild&tab=tables`, the page's own address being its Overview's; an address with `table` and no tab still opens the chart, D-4073); WordPress's own post screens are off for it.
- Saving, binning, restoring or deleting one queues `cbuild_reindex`.
- Independent, Thunder and Venture are made by the migration `spec_tables_1`.
- From 0.7.0 Independent's rows carry each size's `baseplate`, and the migration `spec_tables_2` fills it on a chart made before, only where the chart holds none (D-189).

### Settings keys

In the option `cbuild_settings`. [SETTINGS.md](SETTINGS.md) has each key's default and range, and the screen that sets them: the tab `cbuild` of WooCommerce's settings (`admin.php?page=wc-settings&tab=cbuild`).

| Key | Since | What it holds |
| --- | --- | --- |
| `attribute_mapping` | 0.3.0 | Which attribute feeds which spec, and the unit its values are in. |
| `source_order` | 0.3.0 | Which source wins where two disagree. |
| `build_discount` | 0.4.0 | The percentage taken off each part of a build, as text with a point and up to two decimals: `7.5`. `0` is none, and it is always below 100. |
| `fixed_coupons` | 0.4.0 | Where a fixed product discount coupon that takes the kit lands: `kit` or `parts`. |
| `rate_limit` | 0.4.0 | How many times a minute one address may ask the state route: 10 to 6000. |
| `trusted_proxy_header` | 0.4.0 | The request header a trusted proxy names the visitor's address in: a header's name of up to 64 letters, digits and hyphens, starting with a letter. Empty reads `REMOTE_ADDR`. |
| `kit_defaults` | 0.4.0 | What a new kit starts from: `assembly`, an assembly document. |
| `recommended_order` | 1.5.0 | How each step lists its parts until a shopper sorts them (the options audit's B1, D-661): `best_selling`, as before, or `menu_order`, the menu order the Products screen's Sorting sets. Anything else reads as `best_selling`. |
| `graphic_megabytes` | 1.9.0 | The largest file a shopper may upload as their own graphic, in MiB, a whole number from 1 to 50; left out or out of range, 25 (**@since 1.10.0**; 10 before, D-2112, D-3080). `cbuild_graphic_limits` may set it anywhere from 1 B to 50 MiB; the host's upload limit, `wp_max_upload_size()`, caps it where lower (D-2222). |
| `graphic_megapixels` | 1.9.0 | The most pixels a graphic's header may claim, in millions, from 1 to 100; otherwise 50 (**@since 1.10.0**; 30 before, D-3080). `cbuild_graphic_limits` may set it anywhere from 1 pixel to 100 million. |
| `graphic_count` | 1.9.0 | How many graphics one shopper keeps, from 1 to 20; otherwise 5. |
| `graphic_hourly` | 1.9.0 | How many graphics one address may upload in a clock hour, from 1 to 500; otherwise 30 (D-2220). |
| `graphic_site_count` | 1.9.0 | How many graphics no order holds the site keeps before an upload that replaces none is refused, from 10 to 10000; otherwise 200 (D-2220). |
| `graphic_unordered_days` | 1.9.0 | Days a graphic no order holds is kept after its upload, or from 1.10.0 after the last order holding it let it go, whichever is later, from 1 to 365; otherwise 7. |
| `graphic_ordered_days` | 1.9.0 | Days a graphic an order holds is kept after the order is completed, from 1 to 3650; otherwise 90. |
| `graphic_space_margin` | 1.10.0 | The free space, in MiB, the disk must keep after a shopper's graphic or a print file is written, from 20 to 50000; otherwise 500 (D-2493, D-2546). Under it the upload is refused, `cbuild_graphic_space`, and no print file is made (D-2550). |
| `graphic_print_dpi` | 1.10.0 | The print file's pixels an inch, a whole number from 150 to 600; otherwise 300 (D-2200). |
| `graphic_least_dpi` | 1.11.0 | The fewest dots an inch at print size a shopper's graphic may be ordered at, a whole number from 50 to 200; otherwise 100. Under it the cart refuses the graphic (`cbuild_graphic_too_soft`); from it to 199 the shopper confirms it may print a little soft (#323, D-3171, D-3182). |
| `graphic_lead_days` | 1.10.0 | Days a deck with the shopper's own graphic adds to the build's lead time, from 0 to 120; otherwise 21. Calendar days, not business days, unlike a kit's `lead_days`, which is business days (D-3502). |
| `graphic_white` | 1.10.0 | Whether white in a graphic prints white, `white`, or shows the wood, `wood`; the proof follows it. Otherwise `wood`. |
| `graphic_print_type` | 1.10.0 | The print file's type: `png` or `jpeg`; otherwise `png`. Either is sRGB with the sRGB profile embedded (D-2503). |
| `graphic_print_bleed` | 1.10.0 | How far the print file runs past the cut line, in inches as typed with up to three decimals, from 0 to 0.5; otherwise `0.125`. |
| `graphic_refusals` | 1.10.0 | The reasons staff may refuse a graphic for, one a line, up to 10 of 200 characters; empty for the plugin's own three. |
| `switch_defaults` | 1.10.0 | The shop's default for each of the twelve kit switches a kit's Build tab may leave to the shop, and what a new kit starts on (D-2492, D-2541): an object of `start_button`, `swaps`, `guide`, `picks`. [Detail](#detail-of-switch_defaults) |

#### Detail of switch_defaults

- The shop's default for each of the twelve kit switches a kit's Build tab may leave to the shop, and what a new kit starts on (D-2492, D-2541): an object of `start_button`, `swaps`, `guide`, `picks`, `ratings`, `tricks`, `view_graphic`, `ar`, `save_build`, `build_link` and `own_graphic`, each `true` or `false`, and `board_view`, one of `2d`, `3d` and `both`.
- A key left out, or not of its switch's kind, reads as the plugin's: on, and the board's view `both`.
- A kit follows a default while its `_cbuild_settings` names the switch in `shop_switches`.

### Options

| Option | Since | What it holds |
| --- | --- | --- |
| `cbuild_settings` | 0.3.0 | The shop's settings, one array, with the keys above. |
| `cbuild_reindex_state` | 0.3.0 | Where the reindex is: its phase (`rows`, `catalogue`, `done` or `failed`), its place in that phase, how many parts it has indexed, when it started and finished in UTC seconds, whether it must pass once more, its failures in a row with the last error's message, and which request it is, counted from 1. Not autoloaded. Read it, never write it. |
| `cbuild_reindex_owed` | 0.3.0 | Present, with the value `1`, while a reindex is owed: the plugin was activated on a site that had no queue, as when WooCommerce is missing. The first request that finds the queue asks for the reindex and removes the option. Autoloaded. Read it, never write it. |
| `cbuild_import_state` | 0.3.0 | The specs import in hand: its status (`waiting`, `running`, `done` or `failed`), a token naming it, the column rows are matched by (`id` or `sku`). [Detail](#detail-of-cbuild_import_state) |
| `cbuild_import_rows` | 0.3.0 | The rows of the specs import in hand, kept apart so a batch does not write them again: the import's token, the rows read from the file, and the product each SKU matched when the file was read (for an import by SKU). Written once when a file is read, and removed when the import ends, is put away or is replaced. Not autoloaded. Read it, never write it. |
| `cbuild_endpoints` | 0.8.0 | The account endpoints the rewrite rules were last made with: `my-builds`, or from 1.9.0 the address the shop set (below). When it differs, the plugin makes the rules again once, on `init`, so My builds answers after an update with no step for the shop (D-217). Autoloaded. Read it, never write it. |
| `cbuild_my_builds_endpoint` | 1.9.0 | My builds' address under My account, a slug, from the field in WooCommerce > Settings > Advanced > Account endpoints (#208, D-2192). [Detail](#detail-of-cbuild_my_builds_endpoint) |
| `cbuild_check_run` | 1.5.0 | The Catalogue check's last run, kept until the next (D-790): `ran`, when it ran in UTC seconds, and `findings`, each a `code`, the `part`'s and `kit`'s IDs (0 where none), the `slot`'s key, the `spec` key and its `values` by name, never words. Not autoloaded. Read it, never write it. |
| `cbuild_picture_failed` | 1.7.0 | Why the last composed picture could not be drawn, one of `PictureFiles`' reasons (`draw_failed`, `layer_unreadable` and the others), until a job draws its pictures; Site Health's pictures test reports it meanwhile (S12-2, D-1108). Not autoloaded. Read it, never write it. |
| `cbuild_picture_bytes` | 1.7.0 | How many bytes the composed pictures' folder holds, as the last prune counted it and each picture drawn since added to it. A job that draws a build's pictures prunes the folder first only when this is at the 200 MB cap, or not yet counted (S12-11, D-1777). Not autoloaded. Read it, never write it. |
| `cbuild_check_fresh` | 1.5.0 | `1` while nothing a finding reads changed since the Catalogue check's last run, `0` after: the screen then says its findings may be out of date (D-790). Autoloaded. Read it, never write it. |
| `cbuild_graphic_name_key` | 1.10.0 | The site's secret key shoppers' graphics' stored names are made with: 64 hexadecimal digits, made by the first file stored, and again by the first stored after it is lost. [Detail](#detail-of-cbuild_graphic_name_key) |
| `cbuild_setup_hidden` | 1.14.0 | **@since 1.14.0.** `1` once the shop hid WooCommerce > Builder > Overview's "Set up the builder", for the whole site; deleted when it shows it again (#391, D-4072). Not autoloaded. Uninstall deletes it. Read it, never write it. |

#### Detail of cbuild_import_state

- The specs import in hand:
  its status (`waiting`, `running`, `done` or `failed`), a token naming it, the column rows are matched by (`id` or `sku`), the shop's decimal separator when the file was read, where each column sits, whether its rows are held (`has_rows`, while it waits and runs), how many rows there were and how many are done, the parts changed, the rows that changed nothing,
  each row refused with its column, a code and what the cell held, its failures in a row, and while it waits the ID of the user who sent the file.
- Not autoloaded.
- Read it, never write it.

#### Detail of cbuild_my_builds_endpoint

- My builds' address under My account, a slug, from the field in WooCommerce > Settings > Advanced > Account endpoints (#208, D-2192).
- Absent until the shop saves it, and `my-builds` meanwhile, or when saved blank.
- The account's query variable keeps the key `my-builds`, so `woocommerce_account_my-builds_endpoint` and `woocommerce_endpoint_my-builds_title` keep their names.
- Autoloaded.
- Set it in the field, or with `update_option()` followed by a visit that runs `init`.

#### Detail of cbuild_graphic_name_key

- The site's secret key shoppers' graphics' stored names are made with: 64 hexadecimal digits, made by the first file stored, and again by the first stored after it is lost, never by the update or a bare install (D-2704, D-2807).
- A graphic uploaded from 1.10.0 is stored under the first 32 hexadecimal digits of its token's HMAC-SHA256 under it, so the token names no file (D-2700).
- Autoloaded.
- Read it, never write it: under a changed or deleted key each graphic is still found by the stem its record keeps (`_cbuild_graphic_stem`, D-2706), but the clean-up keeps every file in the folder until the key is the folder's again, and Site Health's `cbuild_graphic_name_key` says so (D-2705, D-2715).

### User options

Written with `update_user_option()`, so each site of a network has its own, under the site's table prefix.

| Option | Since | What it holds |
| --- | --- | --- |
| `{prefix}cbuild_erased` | 1.7.0 | When the customer's saved builds were last erased on this site, in UTC seconds, so Undo refuses a build deleted before it (S9-1, D-1105). Uninstall deletes it for every user. Read it, never write it. |

### Scheduled actions

Action Scheduler, in the group `creative-skateboard-builder`. Each can run twice and leave the index as running once would. Pending ones are unscheduled on deactivation, whatever their arguments.

From 1.7.0 the upkeep jobs, `cbuild_import_expiry`, `cbuild_refill_parts`, `cbuild_purge_parts` and, from 1.9.0, the graphics' purge (below), are filed in the group `creative-skateboard-builder-upkeep` instead:
1.6.0 has no callback for them, and its Site Health counts the failed actions of the plugin's own group, so one left pending by a rollback would show there as a failed job (D-1767, D-1773). Deactivation unschedules them too, and uninstall deletes both groups.

| Action | Since | Arguments | What it does |
| --- | --- | --- | --- |
| `cbuild_index_part` | 0.3.0 | `part`, a product's or variation's ID; `attempt`, on a retry | Indexes one product's specs off the request that saved it: a variable product's variations, or the product itself. A product that is gone loses its rows. One waits per product at a time. A failure is logged and tried again after 1, 2 and 4 minutes, then recorded as failed. |
| `cbuild_reindex` | 0.3.0 | None | Indexes every part again, 100 at a time from a saved place, and queues itself until done: first the parts the index already holds, so rows of a deleted product go, then the shop's products and variations by ID. [Detail](#detail-of-cbuild_reindex) |
| `cbuild_import` | 0.3.0 | None | Writes a confirmed specs import, 100 rows at a time from a saved place, and queues itself until done. Each row is checked again against what the shop holds when the batch runs. A failed batch keeps its place and is tried again after 1, 2 and 4 minutes; the fourth failure in a row stops the import, with the parts before it written. |
| `cbuild_compose_picture` | 0.7.0 | `kit`, the kit's ID; `picks`, the part's ID for each slot filled, in step order | Draws one build's composed pictures: 480 by 480 WebP for the cart, 1200 by 630 WebP for a share card and 600 by 600 JPEG for the emails, each once, in `uploads/creative-skateboard-builder/pictures/`. [Detail](#detail-of-cbuild_compose_picture) |
| `cbuild_prune_pictures` | 0.7.0 | None | Daily, from a day after the first composed picture: deletes the pictures not shown for 30 days, a file left part-written with them, then the oldest of the rest until the folder holds 200 MB at most. Handing out a picture's address marks it shown, at most once a day (D-198). |
| `cbuild_import_expiry` | 1.7.0 | None | An hour and a second after a specs file was read, forgets the import if it still waits, with the ID of the user who sent it (D-1584, D-1768). |
| `cbuild_refill_parts` | 1.7.0 | `after`, the last part the run before read; 0 for the first | Queued when a brand's or an attribute's term is edited or deleted, which ages every row of the parts table rather than deleting it: reads the aged rows again from the shop. [Detail](#detail-of-cbuild_refill_parts) |
| `cbuild_purge_parts` | 1.7.0 | None | Daily, from a day after the update or activation: deletes the parts table's rows no request has read for a day, 200 at a time and 10,000 at most a run (D-1773). |

#### Detail of cbuild_reindex

- Indexes every part again, 100 at a time from a saved place, and queues itself until done: first the parts the index already holds, so rows of a deleted product go, then the shop's products and variations by ID.
- Asked for when the settings are saved or a term of a mapped attribute is edited.
- A product deleted while it runs makes it pass once more.
- A failed batch keeps its place and is tried again after 1, 2, 4 and 8 minutes; the fifth failure in a row stops it.

#### Detail of cbuild_compose_picture

- Draws one build's composed pictures: 480 by 480 WebP for the cart, 1200 by 630 WebP for a share card and 600 by 600 JPEG for the emails, each once, in `uploads/creative-skateboard-builder/pictures/`.
- Asked for by a kit's add to the cart, Edit build's among them.
- The build is worked out again when it runs, and one that does not pass validation, or where a recommendation would fill a slot the build left, gets none.
- One waits per build at a time, and while 50 builds wait nothing more is asked for (D-197).

#### Detail of cbuild_refill_parts

Queued when a brand's or an attribute's term is edited or deleted, which ages every row of the parts table rather than deleting it: reads the aged rows again from the shop, 200 parts a run in order of ID, for the prices a visitor nothing is known of is shown, and queues itself while a run is full (D-1773).

### The specs sheet

The CSV file that WooCommerce > Builder > Import and export writes and reads. One row per product or variation; a variable product has a row beside its variations, since it names the chart they take their sizes from. The headings are the same in every language. An export is UTF-8 with a byte-order mark, comma-separated, with a point for the decimal.

| Column | Since | Export | Import |
| --- | --- | --- | --- |
| `id` | 0.3.0 | The product's or variation's ID. | The key, when parts are matched by ID. |
| `sku` | 0.3.0 | Its SKU. | The key, when parts are matched by SKU. Matched by ID, a SKU that is not the product's refuses the row. |
| `name` | 0.3.0 | Its name, for the reader. | Passed over. |
| `spec_table` | 0.3.0 | The name of the spec table it names, empty for none. | A spec table's name. Empty removes it. |
| `spec_size` | 0.3.0 | The size it names. | A size. With a table, it must be one of the table's. Empty removes it. |
| `layer_image` | 1.0.0 | The file name of its own Layer image, as uploaded, empty for none. A variation's parent's is not written. | An attachment's ID, or the file name of an image in the Media Library, held to the Layer image field's rules. [Detail](#detail-of-layer_image) |
| One per spec key | 0.3.0 | The part's own value, as stored. What it takes from a chart, an attribute or its parent is not written. | A value, read as the Part specs panel reads one: the shop's decimal separator or a point, or a fraction. Empty removes it. |
| `bushing_colour` | 1.8.0 | After the other spec keys, before `pack_wheels`. The part's own colour, as stored (D-2011). | One of the spec's colours, whatever its case; another value refuses the row. Empty removes it. |
| `pack_wheels` | 1.8.0 | Last. | The same. [Detail](#detail-of-pack_wheels) |

#### Detail of layer_image

- An attachment's ID, or the file name of an image in the Media Library, held to the Layer image field's rules.
- A name more than one image has is refused, and the row names their IDs.
- Empty leaves a product's image as it is, and takes a variation's own away, so it takes its parent's.
- A change is saved through the product, which queues its index job and the image's copies.
- The product image and gallery are left as they are (D-287).

#### Detail of pack_wheels

**Export.**

- Last.
- The wheels a mixed pack lists, in order, by SKU, separated by commas; a product with no SKU as `id:` and its ID, as WooCommerce's own product CSV names one.
- Empty for none (D-1902).

**Import.**

- The same.
- Each named product must be a published product a kit's wheels slot takes, not the row's own, four at most, as the Part specs panel holds them; a name no product has, or a product refused, refuses the row.
- Empty leaves the pack as it is.
- The "Mixed pack" tick is kept.
- The pack is saved through the product (`@since 1.8.0`).
- From 1.9.0 a cell on a size's row refuses the row, naming its product's row, where the pack goes (`pack_on_size`, D-2171).

What an import reads:

- **Size and format.** An import reads a file of 2 MB and 5,000 rows at most, comma- or semicolon-separated, in UTF-8 with or without the mark.
- **Headings.** A heading is matched whatever its case, and a column the sheet does not have is passed over. A column the file leaves out is left as it is.
- **Cells.** A cell that an export neutralised with a leading apostrophe is read without it.
- **Rows.** A row with anything wrong in it is not written at all.

Why a file is not read, from 0.3.0: `upload_missing`, `upload_failed`, `upload_not_csv`, `file_too_big`, `file_not_utf8`, `file_empty`, `rows_too_many`, `key_column_missing`, `column_twice`, `no_spec_columns` and `import_running`.

Why a row is not written:

- from 0.3.0, `key_missing`, `key_twice`, `part_missing`, `sku_mismatch`, `table_unknown`, `table_ambiguous`, `table_missing`, `size_missing`, `size_long`, and `deck_range_reversed`, a narrowest deck wider than the widest,
- and the refusal codes of a value (`measure_malformed`, `measure_zero_denominator`, `measure_negative`, `spec_unknown_choice`, `spec_not_positive`, `spec_wrong_kind`),
- and from 1.0.0 a layer image's: `layer_not_image`, `layer_not_found`, `layer_ambiguous`, `layer_wrong_type`, `layer_unreadable`, `layer_opaque` and `layer_too_small`,
- and from 1.8.0 a mixed pack's, for a wheel `pack_wheels` names: `pack_not_wheel`, not a published wheel a kit's wheels slot takes; `pack_itself`, the pack itself; `pack_too_many`, past the most a pack lists (D-1902);
- and from 1.9.0 `pack_on_size`, a `pack_wheels` cell on a size's row, where the pack goes on its product's row (D-2171).

### The Catalogue check

What WooCommerce > Builder > Catalogue check lists, each a `Service\CheckFinding` with a code. The check runs when asked, reads the sources as the indexer does and writes nothing. A kit's findings are the fit engine's and the build validator's own, asked of each part alone; the check holds no rule.

| Code | Since | About | What it means |
| --- | --- | --- | --- |
| `sources_disagree` | 0.3.0 | A part and a spec | Two sources hold different values. The finding carries each source's value, the one the settings' order uses first. |
| `value_unread` | 0.3.0 | A part, and a spec where there is one | A source holds a value that cannot be read: its `values` are the source, the refusal code and the text. A part that names a chart that is gone, or a size its chart does not have, is one. |
| `reindex_failed` | 0.3.0 | The shop | Reading every part again stopped after its failures. |
| `import_failed` | 0.3.0 | The shop | The last specs import stopped before its end. |
| `jobs_failed` | 0.3.0 | The shop | Actions of the group `creative-skateboard-builder` are marked failed in Action Scheduler. `values` holds how many, counted to 100. |
| `kit_unread` | 0.4.0 | A kit | The kit product's settings do not read, so the builder cannot open it: a document its schema refuses, or presets and slots that no longer agree. The screen links to the kit's Build tab. |
| `slot_empty` | 0.3.0 | A kit and a slot | The slot has no parts. |
| `slot_out_of_stock` | 0.3.0 | A kit and a slot | The slot has parts and none in stock. |
| `spec_missing` | 0.3.0 | A kit, a slot, a part and a spec | A rule needs the spec, the part lacks it, and the part is not offered. Said once per part and spec. |
| `spec_assumed` | 0.3.0 | A kit, a slot, a part and a spec | A rule went without the spec and assumed the usual: the hole pattern, the axle's diameter, the deck's length, or the wheel a truck clears. [Detail](#detail-of-spec_assumed) |
| `preset_broken` | 0.3.0 | A kit, a slot and a part | A preset names a part that is gone from its slot, is sold out, or no longer fits the preset's other parts. `values` holds the preset's name and the build problem's code. |
| `variation_takes_any` | 1.9.0 | A part | A variation set to "Any" of one or more of its product's attributes. [Detail](#detail-of-variation_takes_any) |
| `layer_missing` | 0.7.0 | A kit, a slot and a part | A part of a slot the picture draws (deck, grip, trucks, wheels) has no layer image of its own or its parent's, or its image is no longer in the Media Library, so the picture shows its labelled photo. Listed after every other finding. The screen links to the part's Layer image field. |
| `look_shared` | 1.0.0 | A kit, a slot and a product | The product's parts in the slot share a photo and a layer image, so the builder shows them as one card and asks for what tells them apart after the pick. `values.parts` lists their IDs. Listed after the parts with no layer image, in a list of its own, and not counted as a fix (D-281). |
| `part_not_offered` | 1.2.0 | A part | The shop ticked "Not offered in the builder" on the part, or on a variation's product (`@since 1.2.0`, #116, D-351). `values.from` is `part` or `product`. Listed last, in a list of its own, and not counted as a fix or by Site Health. Parts a plugin's answer to the part-available filter keeps out are not listed. |
| `pack_faces_fall_back` | 1.8.0 | A product, with each kit and slot that offers it | A wheel product set as a mixed pack, by its tick or its list, where the 3D view's own reading finds no face for each wheel in the wheels it lists, its gallery or its own photo. [Detail](#detail-of-pack_faces_fall_back) |
| `wheel_face_refused` | 1.9.0 | A part, with each kit and wheels slot that offers it | A wheel part a kit's wheels slot offers whose featured photo the 3D view reads no face from, so it draws the wheel with a plain face (`@since 1.9.0`, #266, D-2197). [Detail](#detail-of-wheel_face_refused) |

#### Detail of spec_assumed

- A rule went without the spec and assumed the usual: the hole pattern, the axle's diameter, the deck's length, or the wheel a truck clears.
- **@since 1.4.0** with the note `scene_assumed`, on a kit whose 3D view is on: a deck without `nose_length`, `tail_length`, `concave_depth` or `kick_angle`, or a wheel without `wheel_width`, which the 3D view draws at a usual size (D-473).
- The part is still offered.

#### Detail of variation_takes_any

- A variation set to "Any" of one or more of its product's attributes.
- WooCommerce's cart refuses one without the value a shopper chooses on the product's page, and the builder asks no such question, so no kit offers it (`@since 1.9.0`, the 1.9.0 audit's ALL-E3, D-2377).
- `values.attributes` names each attribute, one a line, as the shop labels it.
- The code is `Service\AnyValueFindings::CODE`, asked of the parts kept out where they are also a `Port\AnyValues`.
- Counted as a fix.

#### Detail of pack_faces_fall_back

- A wheel product set as a mixed pack, by its tick or its list, where the 3D view's own reading finds no face for each wheel in the wheels it lists, its gallery or its own photo, so it draws the pack's wheels with plain faces (`@since 1.8.0`, D-1903; from D-2010 the check asks `Port\WheelPackFaces::faces()`, the view's rule).
- Said once for each kit's slot that offers the pack, as a part's findings are, and once with no kit or slot where none does (D-2066).
- From 1.9.0 a pack sold in sizes is asked by the sizes the kits offer, as the 3D view draws them, and said for the product once for each kit's slot that offers a size it draws plain (#256, D-2171).
- Listed last, under "Plain wheel faces in 3D" (from 1.9.0; "Packs with plain faces" before), and not counted as a fix.

#### Detail of wheel_face_refused

- A wheel part a kit's wheels slot offers whose featured photo the 3D view reads no face from, so it draws the wheel with a plain face (`@since 1.9.0`, #266, D-2197).
- The check asks `Port\WheelFaces::of()`, the view's own reading.
- `values.why` is the reason: `Domain\Scene\WheelFace`'s code (`not_square`, `no_plain_background`, `too_small`, `not_face_on`, `not_centred`, `not_one_wheel`), or the adapter's where the file could not be read (`missing`, `too_large`, `unsized`, `unreadable`); the screen says each, and what photo gives a face.
- A part with no photo, or one that takes a mixed pack (`pack_faces_fall_back` says the pack's), is not said.
- Listed after the packs, under "Plain wheel faces in 3D", and not counted as a fix.

The kit codes are found once the shop has a kit, which milestone 4 builds: until then `Port\Kits` answers with none, and the screen says so.

### WP-CLI commands

Each runs the service its screen runs, and says a finding or a refused row in the same sentence. A command that ends with `Error:` exits 1.

| Command | Since | Usage | What it does | Exit status |
| --- | --- | --- | --- | --- |
| `cbuild specs` | 0.3.0 | `wp cbuild specs export [<file>]` | Writes the specs sheet to a path ending in `.csv`, in place of a file that is there, or prints it. | 0; 1 when the file cannot be written. |
| | | `wp cbuild specs import <file> [--dry-run] [--key=<id\|sku>] [--format=<table\|csv\|json\|yaml>]`. | Reads a sheet from a path ending in `.csv`. | 0 when every row was read; 1 when the file was not read, a row was not, or a batch failed. [Detail](#detail-of-wp-cbuild-specs-import-file---dry-run---keyidsku---formattablecsvjsonyaml) |
| `cbuild check` | 0.3.0 | `wp cbuild check [--format=<table\|csv\|json\|yaml\|count>]` | Runs the Catalogue check and lists each finding's `code`, `part`, `kit`, `slot`, `spec` and `message`. | 0 when it found nothing; 1 when it found anything. |
| `cbuild reindex` | 0.3.0 | `wp cbuild reindex [--background]` | Reads every part's specs into the index again, here and now, or queues the `cbuild_reindex` action with `--background`. | 0; 1 when a batch failed, which the queue then tries again. |

#### Detail of wp cbuild specs import file [--dry-run] [--key=id|sku] [--format=table|csv|json|yaml]

**Usage.**

`wp cbuild specs import <file> [--dry-run] [--key=<id\|sku>] [--format=<table\|csv\|json\|yaml>]`

**What it does.**

- Reads a sheet from a path ending in `.csv`, lists each row it cannot read with its `row`, `column`, `code` and `message`, and writes the rest, here and now.
- With `--dry-run` it says what would change and writes nothing.

**Exit status.**

0 when every row was read; 1 when the file was not read, a row was not, or a batch failed.

`cbuild specs` is the namespace `export` and `import` sit under. A path with a scheme (`https://`, `phar://`, `php://`) is refused before anything opens it.

### Abilities

WordPress's Abilities API, in the category `creative-skateboard-builder`.

| Ability | Since | Who | Input | Output |
| --- | --- | --- | --- | --- |
| `creative-skateboard-builder/catalogue-check` | 0.3.0 | `manage_woocommerce` | None | `count`, how many things the check found, and `findings`, the first 500: each with its `code`, `part`, `kit`, `slot`, `spec`, `values` (an object of strings) and `message`, the sentence the screen shows, in the caller's language. The codes are the Catalogue check's, above. |

It is annotated read-only and idempotent and shown in REST, so WordPress serves it at `GET /wp-abilities/v1/abilities/creative-skateboard-builder/catalogue-check/run` to a signed-in user who can manage WooCommerce, and refuses a `POST` with 405.

### Site Health

Two direct tests, three on a network, a fourth where GD's memory holds shoppers' graphics below the setting, and two asynchronous tests on Tools > Site Health, and a section on its Info tab.
Until 1.7.0 `cbuild_pictures` was direct; it reads every drawn part, so from 1.7.0 the page asks for it over REST once it has drawn, under the same ID, and WordPress's weekly check calls it (D-1775).
From 1.10.0 a direct test of the free space for shoppers' graphics, one of the image editor they are saved with, one of how many graphics no order holds the site keeps against its limit and one of the key their files are named by are added, and the print files' test, cbuild_graphic_print, with the memory test, once a deck takes a shopper's graphic or one is stored (D-2770).

| Test | Since | Good | Recommended | Critical |
| --- | --- | --- | --- | --- |
| `cbuild_index` | 0.3.0 | No reindex has been asked for, the last one finished, or one is under way with its job waiting or running. | A reindex is under way and has no job: it stopped part way. | A reindex stopped after five failures. |
| `cbuild_jobs` | 0.3.0 | No action of the group `creative-skateboard-builder` is marked failed, and from 1.8.0 no update of the builder's data has failed twice. | One or more is, with links to the failed actions and the Catalogue check. From 1.8.0, an update of the builder's data that has failed twice or more, named with its count and a link to the logs (D-2035). | Never. |
| `cbuild_pictures` | 0.7.0 | GD or Imagick can read PNG and WebP and write WebP and JPEG, the uploads folder can be written. | Neither library can, so carts and share cards show the deck's photo. [Detail](#detail-of-cbuild_pictures) | Never. |
| `cbuild_network` | 0.8.0 | On a network only. | The folder cannot be written. [Detail](#detail-of-cbuild_network) | Never. |
| `cbuild_graphic_memory` | 1.9.0 | Not added: the image editor is Imagick, PHP's memory has no limit. | Under GD, the memory WordPress gives image work (`WP_MAX_MEMORY_LIMIT`. [Detail](#detail-of-cbuild_graphic_memory) | Never. |
| `cbuild_graphic_space` | 1.10.0 | The disk that holds the uploads folder has at least twice. | Under twice the margin: it names the free space and the margin. | Once the largest file the shop takes would leave less than the margin. [Detail](#detail-of-cbuild_graphic_space) |
| `cbuild_graphic_name_key` | 1.10.0 | The site's key, the option `cbuild_graphic_name_key`. | Never. | The mark is another key's, or the key is gone. [Detail](#detail-of-cbuild_graphic_name_key-2) |
| `cbuild_graphic_editor` | 1.10.0 | An image editor the graphics are saved with. | Never. | No editor saves JPEG, PNG or either: every upload of that type is refused, `cbuild_graphic_no_editor`. [Detail](#detail-of-cbuild_graphic_editor) |
| `cbuild_graphic_count` | 1.10.0 | The site keeps fewer graphics no order holds than four fifths of. | From four fifths: says how many it keeps of the limit. | At the limit or past it: the same, for uploads refused now. [Detail](#detail-of-cbuild_graphic_count) |
| `cbuild_graphic_print` | 1.10.0 | Added only where ImageMagick makes the print file. | Past one: it names the limit and the file's size in pixels. [Detail](#detail-of-cbuild_graphic_print) | Never. |
| `cbuild_catalogue` | 0.3.0 | The Catalogue check finds nothing in any part or kit. | It finds something: the result counts the findings and the parts they are in, and links to the check. [Detail](#detail-of-cbuild_catalogue) | Never. |

#### Detail of cbuild_pictures

**Good.**

GD or Imagick can read PNG and WebP and write WebP and JPEG, the uploads folder can be written, and every drawn part's layer image has its resized copies.

**Recommended.**

- Neither library can, so carts and share cards show the deck's photo; the uploads folder cannot be written; or drawn parts' layer images have no resized copies, counted from what the Media Library stored, with no file opened (D-209).
- From 1.2.0 it names up to five of those parts (D-372).

#### Detail of cbuild_network

**Good.**

On a network only: the must-use file `creative-skateboard-builder-network.php` is in `wp-content/mu-plugins` as this release writes it, so deleting a site drops the plugin's tables and deleting an account deletes its saved builds on every site (#8, D-220).

**Recommended.**

- The folder cannot be written, so a site deleted where the plugin is not active for the network keeps its tables, and an account deleted from the network keeps its builds on such a site.
- The test names the file and the folder.

#### Detail of cbuild_graphic_memory

**Good.**

Not added: the image editor is Imagick, PHP's memory has no limit, or the memory for image work takes the `graphic_megapixels` setting.

**Recommended.**

- Under GD, the memory WordPress gives image work (`WP_MAX_MEMORY_LIMIT`, through `image_memory_limit`) less what the request uses and a 32 MB margin, at 9 bytes a pixel, takes fewer pixels than the setting: it names the size taken and the setting's, and asks for Imagick or more memory (D-2238).
- Below a megapixel it names no size: the memory for image work is nearly used up (D-2240).

#### Detail of cbuild_graphic_space

**Good.**

The disk that holds the uploads folder has at least twice `graphic_space_margin` free (D-2493, D-2549).

**Recommended.**

- Under twice the margin: it names the free space and the margin.
- Also where the host gives no free space to read (`disk_free_space()` disabled or answering false): it says no check is made, and nothing is refused.

**Critical.**

Once the largest file the shop takes would leave less than the margin, which is when an upload is refused, `cbuild_graphic_space` (507): the test and the refusal ask the one question, so uploads are never refused while the test reads Recommended (D-2928).

#### Detail of cbuild_graphic_name_key (2)

**Good.**

The site's key, the option `cbuild_graphic_name_key`, is the one the folder's files were stored under, by the folder's mark (D-2705).

**Critical.**

- The mark is another key's, or the key is gone: each graphic is still found by the name its record keeps, and the clean-up keeps every file until the key is the folder's again.
- It says to put the option back from the backup the files came with, and offers "Use this site's key", a form that posts the admin-post action `cbuild_graphic_name_key` with its own nonce, for a user with `manage_woocommerce`, which marks the folder with the site's key and goes back to Site Health (D-2715).

#### Detail of cbuild_graphic_editor

**Good.**

An image editor the graphics are saved with, WordPress's GD or Imagick editor or one that extends it, saves JPEG and PNG (D-2730).

**Critical.**

- No editor saves JPEG, PNG or either: every upload of that type is refused, `cbuild_graphic_no_editor`.
- It names the types and asks for PHP's Imagick or GD extension (#294, D-2731).
- Added with the graphics' other tests, once a kit's deck takes a graphic or one is stored (D-2770).

#### Detail of cbuild_graphic_count

**Good.**

The site keeps fewer graphics no order holds than four fifths of `graphic_site_count`, and says how many of how many.

**Recommended.**

From four fifths: says how many it keeps of the limit, that at the limit an upload that replaces none of the shopper's own is refused until the oldest are deleted, after `graphic_unordered_days`, and what to change (#297, D-2732).

**Critical.**

- At the limit or past it: the same, for uploads refused now.
- Since 1.10.0 an upload refused at the limit is also logged, `graphic_site_full`.

#### Detail of cbuild_graphic_print

**Good.**

- Added only where ImageMagick makes the print file.
- A full-size deck's file, 8.5 by 32.5 in at `graphic_print_dpi` with `graphic_print_bleed`, is inside the limits the server sets for ImageMagick: width, height, and memory and disk together (PERF-3, D-3052).

**Recommended.**

Past one: it names the limit and the file's size in pixels, says the file is not made and the order's note says so, and asks for a lower resolution or for the host to raise the limit in ImageMagick's policy.xml.

#### Detail of cbuild_catalogue

- It finds something: the result counts the findings and the parts they are in, and links to the check.
- Background work that failed is left to the first two tests above.
- From 0.7.0, parts with no layer image are counted apart, by part, in a sentence and a label of their own, since they stay in the builder (D-211).

`cbuild_catalogue` reads every part, so it is asynchronous: the page asks for it once it has drawn, and WordPress's weekly check calls it directly.

### REST routes

| Route | Since | Method | Who | Answers |
| --- | --- | --- | --- | --- |
| `cbuild/v1/site-health/catalogue-check` | 0.3.0 | `GET` | `view_site_health_checks`, as WordPress's own Site Health routes | The `cbuild_catalogue` test's result, in the shape Site Health takes: `label`, `status` (`good` or `recommended`), `badge` (`label`, `color`), `description`, `actions` and `test`. [Detail](#detail-of-cbuildv1site-healthcatalogue-check) |
| `cbuild/v1/site-health/composed-pictures` | 1.7.0 | `GET` | `view_site_health_checks`, as WordPress's own Site Health routes | The `cbuild_pictures` test's result, in the same shape, `status` `good` or `recommended`. It reads and changes nothing, and is for Site Health's page (PERF-4, D-1775). |

#### Detail of cbuild/v1/site-health/catalogue-check

- The `cbuild_catalogue` test's result, in the shape Site Health takes: `label`, `status` (`good` or `recommended`), `badge` (`label`, `color`), `description`, `actions` and `test`.
- It reads and changes nothing, and is for Site Health's page; another caller wants the ability above, which gives the findings.

The Info tab's section `creative-skateboard-builder` lists the plugin's version, its database version, which source wins, how many attributes are mapped, each of the shop's other settings as it is saved, My builds' endpoint, the index's state, the count of failed jobs and the free space for graphics.
From 1.10.0 every key of `cbuild_settings` has a row, the printing's six and `switch_defaults` among them, and from 1.11.0 `graphic_least_dpi` (D-3182), a choice in the settings card's words with what is stored as the value that is copied; the shop's own reasons to refuse a graphic are a count, never their words (D-2279, D-2929).
None of it is marked private, and none of it is about a person.

## Milestone 4: kits (0.4.0)

### Product types

| Type | Since | What it is |
| --- | --- | --- |
| `cbuild_kit` | 0.4.0 | A kit: the product a shopper builds from parts. Virtual. `is_purchasable()` is false, so nothing but the builder puts one in a cart. [Detail](#detail-of-cbuild_kit) |

#### Detail of cbuild_kit

- A kit: the product a shopper builds from parts.
- Virtual.
- `is_purchasable()` is false, so nothing but the builder puts one in a cart.
- Its price to whoever shows it is the assembly fee from `_cbuild_assembly`; WooCommerce's price fields stay empty, and a price set on a kit is not kept.
- With the plugin switched off WooCommerce reads a kit as a simple product with no price, which it does not sell.

### Kit meta

Each is on a kit product, as JSON text, and is the document its schema describes (Document schemas, above). Read one with `json_decode( $product->get_meta( $key ), true )`. A document is checked against its schema and then by the plugin before it is used, so one written by hand that fails either is treated as missing.

| Key | Since | Schema | What it holds |
| --- | --- | --- | --- |
| `_cbuild_slots` | 0.4.0 | `schema/kit-slots.json` | The slots, in step order. |
| `_cbuild_rules` | 0.4.0 | `schema/kit-rules.json` | Which rules run for the kit, and their settings. |
| `_cbuild_presets` | 0.4.0 | `schema/kit-presets.json` | Up to six ready builds. |
| `_cbuild_assembly` | 0.4.0 | `schema/kit-assembly.json` | Assembly: on or off to start, the fee, the lead time and the returns notice. |
| `_cbuild_picture` | 0.7.0 | `schema/kit-picture.json` | The picture: the layer order and the trucks' anchor on a deck with no wheelbase. A kit may have none. |
| `_cbuild_layout` | 1.0.0 | `schema/kit-layout.json` | The builder's layout: the stage's side and the board's size on a desktop, and the steps' search (D-255). From 1.1.0 also `motion` (D-256) and `show_presets`, whether the kit's ready builds are shown (#104, D-315). Its keys are 1.1.0's and stay so: a later setting goes in `_cbuild_settings` (D-354). A kit may have none, and has the defaults. |
| `_cbuild_settings` | 1.2.0 | `schema/kit-settings.json` | The kit's settings from 1.2.0 on, in a document the release before never reads, so a rollback leaves the kit readable (D-354): `start_button`. [Detail](#detail-of-_cbuild_settings) |

#### Detail of _cbuild_settings

- The kit's settings from 1.2.0 on, in a document the release before never reads, so a rollback leaves the kit readable (D-354): `start_button`, whether the kit places "Build a complete with this deck" on its parts' pages (#115, D-349); `builder_page`, the ID of the published page its builder is on (#113, D-348), left out for the kit's own page;
  and `width_guide` (#114, D-350): `shown`, whether the width guide is on the page (from 1.14.0 "I don't know" beside the widths, which opens the sizing chart, D-4124),
  and `rows`, the shop's own rows, one to twelve, each with `shoe` (plain text, up to 40 characters), `from` and, optionally, `to` (deck widths in inches, 5 to 12, as decimals); with no `rows` the guide has the plugin's;
  and `lead_days` (#142, D-375), the assembly time in business days, `"2"` or `"2-4"` from 0 to 60, left out for none; the shop's `graphic_lead_days` is calendar days (D-3502).
- **@since 1.3.0** `wheel_guide` (#134, D-400): `rows`, up to four, each with `style` (`street`, `park`, `bowl` or `cruising`, each once), `from` and, optionally, `to` (wheel sizes in millimetres, 40 to 90, as decimals, `to` never under `from`), the wheel sizes the guided start recommends for that style;
  a style with no row, or a kit with no `wheel_guide`, has the plugin's: street 50 to 54, park 53 to 56, bowl 55 to 58, cruising 59 to 65.
- **@since 1.3.0** `swaps` (#135, D-397), whether the builder offers smart swaps; `guide` (#134, D-409), whether it offers "Help me choose" at its start; `picks` (#137, D-409), whether a card says which ready builds pick its part; and `ratings` (#137, D-409), whether a card shows its part's rating.
- Each is a boolean, true where it is left out, so a kit saved before 1.3.0 has all four on.
- **@since 1.4.0** `view_3d` (#139, D-474), whether the builder offers the 3D view, false where it is left out, as in every kit saved before 1.4.0, and stored true by a new kit's first Build tab save (D-476); and `tricks` (#139, D-474), whether the 3D view offers its trick buttons, true where it is left out.
- **@since 1.5.0** `board_view` (#156, D-690), how the builder shows the board: `2d`, the 2D picture; `3d`, the board opens in 3D in the picture's place once the page is idle; or `both`, the 2D picture with View in 3D.
- Where it is left out, or names a view this release does not know, or disagrees with `view_3d`, it is read from `view_3d`: `both` where that is true, `2d` otherwise.
- A save writes `view_3d` beside it, false only for `2d`, so a rollback to 1.4.0 reads the kit.
- **@since 1.5.0** `view_3d_opens` (the options audit's T2, D-660), where the 3D view opens: `build`, `graphic` or `top`, `build` where it is left out or names a place this release does not know.
- **@since 1.5.0** `save_build` (S1, D-650), whether the review offers Save build and, to a visitor, "Sign in to save this build", a save for the kit being refused while it is off; and `build_link` (S2, D-650), whether the review offers the build's link with Copy link.
- Each is a boolean, true where it is left out.
- **@since 1.5.0** `assembly` (B6, D-651), who decides whether a build is assembled: `shopper`, where it is left out, as before; `always`, every build assembled with the fee; or `never`, none.
- The cart, a saved build and the order follow it whatever a request sends.
- **@since 1.5.0** `slot_questions` (C1, D-652), each slot's own question for its step's heading, by the slot's key (`^[a-z][a-z0-9_]{0,31}$`), plain text of 1 to 80 characters, typed in the slot's row of the Build tab's Slots; a slot left out asks in the plugin's words, "Choose your deck" and the rest.
- It is kept here and not in `_cbuild_slots`, whose rows 1.4.0 holds to their keys, so a rollback still reads the kit.
- **@since 1.6.0** `ar` (D-909), whether the 3D view offers See it at real size, true where it is left out.
- **@since 1.8.0** the 3D view's controls (D-1951): `trick_ollie`, `trick_kickflip`, `trick_heelflip`, `trick_shove_it` and `trick_360_flip`, each trick's button, shown only while `tricks` is on too; `view_zoom` and `view_pan`; and `view_top`, `view_under`, `view_side` and `view_graphic`, each view's button, Reset view having none.
- Each is a boolean, true where it is left out, so a kit saved before 1.8.0 shows every control.
- Where `view_3d_opens` names a view whose button is off, the view opens on the build.
- **@since 1.9.0** `own_graphic` (Module A, D-2076), whether the builder offers a shopper's own graphic on a deck whose Part specs take one: a boolean, false where it is left out, unlike every other switch:
  1.9.0 kept it off until the shop could approve and print one. 1.10.0 ships that (A3), so a kit made from 1.10.0 names it in `shop_switches` and follows the shop's default, which is on (D-2495), and the update writes it `false` into every kit already set up, so no kit's builder changes with the update (D-2542).
- From 1.10.0 `shop_switches` (D-2492, D-2541), a list of the switches' keys that follow the shop's defaults in `cbuild_settings['switch_defaults']`, each once: `start_button`, `swaps`, `guide`, `picks`, `ratings`, `board_view`, `tricks`, `view_graphic`, `ar`, `save_build`, `build_link` and `own_graphic`.
- Each is read with the shop's value and written with it, so 1.9.0, which passes the list over, reads what the shop set; a kit made from 1.10.0 lists all twelve, and a kit saved before 1.10.0 lists none.
- The schema holds the list to keys (`^[a-z][a-z0-9_]{0,31}$`, up to 64, each once) and not to these twelve: a key in the list this release does not know, such as a switch a later release adds, is passed over where the kit is read and dropped by the next Build tab save, so a rollback from that release still reads the kit (D-2900).
- A save writes none but these twelve.
- **@since 1.13.0** `common_width` (#381, D-3887), the shop's most common adult deck width, which "I don't know the size" names under the deck step's width question: inches, 5 to 12, as a decimal, 8.25 where it is left out or empty. A key of its own at the top, never in `width_guide`, which lets nothing through, so a rollback to 1.12.0 still reads the kit.
- In the rest of the document a key this release does not know is kept and passed over.
- A kit may have none, and has the defaults.

### The state route

| Route | Since | Method | Who | Answers |
| --- | --- | --- | --- | --- |
| `cbuild/v1/kits/(?P<id>[1-9][0-9]{0,17})/state` | 0.4.0 | `GET` | Anyone: it shows what the kit's page shows | The state of a build of the kit `<id>`: the document `schema/state.json` describes. |

It reads and changes nothing. Its arguments travel in the query:

| Argument | Since | What it takes |
| --- | --- | --- |
| `picks[<slot key>]` | 0.4.0 | A part's ID for a slot of the kit: a whole number above 0. Up to 20, and each key one of the kit's own. |
| `previous[<slot key>]` | 0.4.0 | The picks as they were before the last one changed. With it, the answer's `changes` says what the change does to the picks after it. |
| `step` | 0.4.0 | The key of the slot whose options are listed. Left out, the first slot with nothing picked. |
| `assembly` | 0.4.0 | `true` or `false`. Left out, the kit's own default. |
| `locale` | 0.4.0 | The language to answer in, such as `fr_CA`. The answer is in it when the site has it installed, and in the site's own otherwise. |
| `cbuild[…]` | 0.6.0 | A build link, as a page's address holds it (The build link, under Milestone 6). It takes the place of `picks`, `previous`, `step` and `assembly`, and sent beside any of them is refused as `rest_invalid_param`. The answer is what the builder's page shows for the link, with `view` added. `cbuild=` with nothing in it is the clean page. |
| `page` | 0.6.0 | With `cbuild`: the ID of the post the builder is on, for the addresses in `view`. A post a visitor may not see, or one whose Builder block is not this kit's, is not used, and the addresses go to where the kit's builder is (`cbuild_builder_url`). |
| `width` | 1.0.0 | The deck width the `shelf` lists, as its `widths` name one: `8.25in`, `210mm`. Other steps keep it, for the visit. |
| `chips[<group>][]` | 1.0.0 | The chips chosen: four groups at most, each `brand`, the slot's size spec's key or an attribute's taxonomy, with 20 values at most, each a slug or a size as the chips name it. Values in a group widen, and groups narrow each other. |
| `q` | 1.0.0 | A search of the step, 100 characters at most. Matched against each look's brand, name, size and values, with accents and case folded, or ranked by Creative Search where it answers `csearch_ranked_ids` (D-248). The builder keeps it nowhere; where Creative Search ranks it, Creative Search keeps it in its own search log under the source `builder` (PRIVACY.md). |
| `sort` | 1.0.0 | `recommended` (the default), `price-asc`, `price-desc` or `newest`. |
| `from` | 1.0.0 | Where the shelf's page of 30 starts, as the last answer's `shelf.more` said: 0 to 500, the most a step lists. |

Beside `cbuild`, the five shelf arguments change what the link asks of the shelf, and the view's addresses follow.

| Schema | Since | What the document holds |
| --- | --- | --- |
| `schema/state.json` | 0.4.0 | The route's answer (draft 4, with `definitions`): `kit`, `step`, `ready`, the kit's `texts` (lead time and returns notice) and `presets`, the `steps` (each slot's label, its pick. [Detail](#detail-of-schemastatejson) |

#### Detail of schema/state.json

- The route's answer (draft 4, with `definitions`):
  `kit`, `step`, `ready`, the kit's `texts` (lead time and returns notice) and `presets`, the `steps` (each slot's label, its pick, the part it recommends, how many parts it offers and hides, and the hidden ones counted by reason, each with a sentence), the current step's `options` and `hidden` parts (24 of each at most, each with its fit, its messages and its card),
  the picks that were `refused`, the `problems` that keep the build from the cart, the `changes` and the `total`.
- From 0.6.0 it also holds the step's `filters`, `matching` and `more`, the `picture`, `delivery` and `notes`, each option's `size` and `delta`, and each preset's `image`, `total`, `ready` and `problems` (Milestone 6, below), and closes no object.
- `npm run types` writes `assets/src/types/state.d.ts` from it.

What the answer holds beside the schema's own descriptions:

- **Codes and sentences.** A message carries its rule, its message code and its severity (Findings and message codes, above) with the sentence beside them, and a problem its code (Build problems, above) with its sentence. The sentences are in the language of the answer and are not public API: read the codes.
- **Money** is an `amount` in whole minor units and a `text`, the amount as the shop writes its prices, in plain text.
- **A card** is what the shop shows of a part: its name, its page, the price of one, its availability in the shop's stock display format, and its photo. All of it is plain text for the page to escape.
- **A step lists 24 options,** those the shop can supply first, and always the part the step counts. `steps[].offered` and `steps[].hidden` say how many there are in all.
- **Fields are added** in minor versions, and none is renamed or removed within a major one.

Every answer of the route, a refusal included, carries `Cache-Control: no-store` and `X-Robots-Tag: noindex`, but one.

The one, since 1.15.0: a view of the deck step for a build with no part picked and the sizing chart open, nothing asked in it, carries `Cache-Control: private, max-age=60`, so the shopper's own browser keeps it for a minute. Its build fields are the step and `_fit` set to `open`, with `_on` at most (#434, D-4231).

The `Server-Timing` header, for a shop manager:

- **From 1.1.0,** an answer to a signed-in user who can manage WooCommerce also carries `Server-Timing: cbuild-route;dur=<ms>, cbuild-queries;desc="<n>"`: the route's own time from its callback's start, to a tenth of a millisecond, and its database queries.
- **From 1.2.0** the same header goes on with each phase of the answer that ran, in milliseconds, in the order it first ran:
  `cbuild-shelf` (the step's shelf), `cbuild-cards` (what each card shows of its part, read in one call) and, on the deck step, `cbuild-boards` (the board each deck would draw alone, D-308), so a manager sees where the route's time goes (`@since 1.2.0`, #125, D-365).
  From 1.3.0 also `cbuild-swaps` (smart swaps, on the review and on a step with a pick but the deck's; `@since 1.3.0`, #135, D-396), before `cbuild-cards`.
- **No one else is sent it,** and no filter changes that (#90, D-304).
- **Reading it.** The builder's own requests carry no REST nonce, so WordPress answers them as signed out and they never get it, a manager's included; a manager reads it on a request made with one, such as `wp.apiFetch( { path: '/cbuild/v1/kits/<id>/state', parse: false } )` in wp-admin's console, and the answer's `server-timing` header.

Its refusals are REST errors, each with `code`, `message` and `data.status`:

| Code | Since | Status | When |
| --- | --- | --- | --- |
| `rest_invalid_param` | 0.4.0 | 400 | An argument is not what the table above takes, or names a slot the kit does not have. WordPress's own code. |
| `cbuild_kit_not_found` | 0.4.0 | 404 | There is no such kit, or it is one a visitor may not see: a draft, a private kit or one behind a password. The answer is the same for all of them and for everyone. |
| `cbuild_rate_limited` | 0.4.0 | 429 | The address has asked more often this minute than the setting `rate_limit` allows. `Retry-After` gives the seconds left of the minute. |
| `cbuild_no_price` | 0.4.0 | 500 | The shop's currency has more decimals than a build can be priced in: more than eight. |
| `cbuild_unavailable` | 1.7.0 | 500 | The route failed in a way it did not expect. [Detail](#detail-of-cbuild_unavailable) |

#### Detail of cbuild_unavailable

- The route failed in a way it did not expect.
- The failure is logged in WooCommerce's log under `creative-skateboard-builder`, once an hour for each class of failure, not each kit, since the kit's ID is the request's and may not be checked yet (D-1766); the line names the kit, the class and the code, never the message (D-2030), and the answer says nothing of it (`@since 1.7.0`, S12-9, D-1120).
- From 1.9.0 the graphics routes (`/graphics`, `/graphics/<token>` and their placements) answer a failure they did not expect the same way (D-2284).

### Filters

Each is applied wherever the builder reads the thing it names, so the state route's answer, and from later milestones the page and the cart, all follow a plugin's answer.

| Filter | Since | Arguments | What a plugin answers |
| --- | --- | --- | --- |
| `cbuild_part_available` | 0.4.0 | `bool $available` (true; from 1.2.0 false where the shop keeps the part out), `int $id`, `WC_Product $part` | Whether a product or a variation may be a part of a build. [Detail](#detail-of-cbuild_part_available) |
| `cbuild_part_rank` | 1.3.0 | `int\|null $rank` (the part's `_cbuild_rank`, a variation's product's where it has none, or null), `int $id` | The part's rank in its slot for smart swaps' "better", higher being better (`@since 1.3.0`, #135, D-395). [Detail](#detail-of-cbuild_part_rank) |
| `cbuild_price_context` | 0.4.0 | `array $context` | What a part's price depends on beside the part: the currency, its decimals, the language, the tax display, whether prices are entered with tax, and the tax rates that apply. [Detail](#detail-of-cbuild_price_context) |
| `cbuild_slot_label` | 0.4.0 | `string $label`, `string $slot`, `int $kit` | A slot's label as a shopper reads it, in place of the one the owner typed. `$slot` is the slot's key. The label answered is also the one a problem's sentence names the slot by. [Detail](#detail-of-cbuild_slot_label) |
| `cbuild_preset_label` | 0.4.0 | `string $name`, `int $position`, `int $kit` | A preset's name. `$position` is where the preset stands among the kit's, from 0. |
| `cbuild_kit_text` | 0.4.0 | `string $text`, `string $field`, `int $kit`, `string $of` | Another of the kit's texts. `$field` is `slot_help` (`$of` is the slot's key), `preset_description` (`$of` is the preset's position), `lead_time` or `returns_notice` (`$of` is empty). [Detail](#detail-of-cbuild_kit_text) |

#### Detail of cbuild_slot_label

- From 1.16.0 (#448, D-4293) a label left as the plugin's own English name for its kind, such as Deck, reaches the filter as the kind's name in the shopper's language (`Words\SlotKindWords`). A label the owner typed reaches it as typed.

#### Detail of cbuild_part_available

- Whether a product or a variation may be a part of a build.
- From 1.2.0 (`@since 1.2.0`, #116, D-351) `$available` starts false where "Not offered in the builder" is ticked on the part or a variation's product (`_cbuild_not_offered`), so the filter answers last and may offer it all the same.
- `false` rules it out: no kit offers it, and one picked all the same is refused as `part_not_in_slot`.
- Asked only of a part a shopper could be shown and could buy.
- Anything but `false` leaves the part in.
- The answer is kept in the part's row of `cbuild_parts` for one to two hours, or until the product, its price, its stock or its terms move: a plugin whose answer changes without one of those does `cbuild_parts_changed`.

#### Detail of cbuild_part_rank

- The part's rank in its slot for smart swaps' "better", higher being better (`@since 1.3.0`, #135, D-395).
- Null gives it none; anything but a whole number is taken as none.
- Where any part of a slot has a rank, a ranked part is better than one without; where none has, the builder goes by price.
- Asked on the review for every candidate of each picked slot, and on a step for its own slot's, on each request: its answer is not kept, though the rank it starts from is kept with the part's other facts and read again when the part is saved (D-434).
- Every swap is still checked by the fit engine, so no answer can offer a part that does not fit or is not in stock.

#### Detail of cbuild_price_context

- What a part's price depends on beside the part: the currency, its decimals, the language, the tax display, whether prices are entered with tax, and the tax rates that apply.
- A card is kept per context, and so is each slot's list of parts, so a plugin that shows some shoppers another price adds what tells them apart, such as a role or a price list's ID.
- Without it, a shopper may be shown the price kept for another.
- Add nothing that names a person.
- An answer that is no array is ignored.

#### Detail of cbuild_kit_text

- Another of the kit's texts.
- `$field` is `slot_help` (`$of` is the slot's key), `preset_description` (`$of` is the preset's position), `lead_time` or `returns_notice` (`$of` is empty).
- From 1.2.0 also `width_guide_shoe`, a shoe size of the kit's own width guide (`$of` is the row's position, from 0; `@since 1.2.0`, #114).
- From 1.5.0 also `step_lead`, the line that opens the deck step until a width is chosen ("Start with a width.
- Every later step offers only what fits the deck you choose."), where `$text` is the plugin's own line in the request's language and `$of` is the slot's key (`@since 1.5.0`, the options audit's C3, D-597), `add_to_cart`, the review's and the bar's "Add to cart" (`$of` is empty; "Save changes", which replaces a build already in the cart, keeps its words;
  `@since 1.5.0`, C2, D-599), and `slot_question`, a step's heading, where `$text` is the slot's own question from the Build tab or, where it has none, the plugin's ("Choose your deck") in the request's language, and `$of` is the slot's key; an answer that is empty keeps `$text` (`@since 1.5.0`, C1, D-652).

The last three are for the owner's own words, which no translation file holds: a translation plugin answers them. An answer that is not a string leaves the owner's words as they are. The plugin does not escape or cut what a filter answers; the answer is plain text, and the page that prints it escapes it.

### Actions the plugin listens for

| Action | Since | Arguments | When a plugin does it |
| --- | --- | --- | --- |
| `cbuild_parts_changed` | 0.4.0 | `int[] $ids` (optional) | Something the builder keeps of a part changed and WooCommerce was not told: the plugin's answer to `cbuild_part_available`, or a price it sets with no product saved. [Detail](#detail-of-cbuild_parts_changed) |

#### Detail of cbuild_parts_changed

- Something the builder keeps of a part changed and WooCommerce was not told: the plugin's answer to `cbuild_part_available`, or a price it sets with no product saved.
- `do_action( 'cbuild_parts_changed', array( 12, 34 ) )` and the next request reads those products, and their variations, from the shop again; with no IDs, every part.
- A product saved, a stock count set, a sale starting or ending and a term edited need no such word: the builder hears those itself.
- From 1.2.0 the plugin does it too, with the part's ID, when the Part specs panel ticks or unticks "Not offered in the builder" (`@since 1.2.0`, #116).

### Abilities

In the category `creative-skateboard-builder`, which the Catalogue check's ability made in 0.3.0.

| Ability | Since | Who | Input | Output |
| --- | --- | --- | --- | --- |
| `creative-skateboard-builder/check-build`. | 0.4.0 | Whoever may run an ability | `kit`, the kit product's ID; `picks`. | `kit`, `ready`, `refused` and `problems`. [Detail](#detail-of-creative-skateboard-buildercheck-build) |
| `creative-skateboard-builder/price-build` | 0.4.0 | Whoever may run an ability | The same. | `kit` and `total`, as the state route's answer holds it: `lines` (each with `slot`, `part`, `name`, `quantity`, `price`, `charged` and `total`), `parts`, `saved`, `assembly`, `fee` and `total`. [Detail](#detail-of-creative-skateboard-builderprice-build) |

#### Detail of creative-skateboard-builder/check-build

**Ability.**

`creative-skateboard-builder/check-build`

**Input.**

- `kit`, the kit product's ID; `picks`, an object of slot key to part ID, 20 at most; `assembly`, a boolean.
- Only `kit` is required.

**Output.**

`kit`, `ready`, `refused` and `problems`, as the state route's answer holds them: whether the build may go to the cart, and each thing in the way with its `code`, `slot`, `part`, `message` and the rules' `messages`.

#### Detail of creative-skateboard-builder/price-build

- `kit` and `total`, as the state route's answer holds it: `lines` (each with `slot`, `part`, `name`, `quantity`, `price`, `charged` and `total`), `parts`, `saved`, `assembly`, `fee` and `total`.
- Each amount is `amount`, in whole minor units, and `text`.
- From 0.8.0 `total` counts the picks alone, and `estimate` is the board with each slot's recommendation in it, or null (D-213).

Both are annotated read-only and idempotent and shown in REST, so WordPress serves each at `GET /wp-abilities/v1/abilities/<name>/run`.

- **Who.** Each answers to a signed-in user alone, over REST and when run in PHP (D-118), and refuses a `POST` with 405.
- **One answer with the route.** They ask the state route's own service, for the shopper WooCommerce knows the signed-in user as (from 0.5.0, D-138), and give parts of its answer, so the two cannot disagree: from 0.8.0 a slot with no pick is counted empty, as the route counts it (D-213); before, it was counted with the part the builder started it on.
- **Refusals.** A kit a visitor may not see is `cbuild_kit_not_found` to everyone, as it is on the route. Input that is not the schema's is refused by WordPress as `ability_invalid_input`.
  From 1.7.0 the picks take the route's schema, and a slot key the kit lacks is refused as the route refuses it, `rest_invalid_param` with a 400 and the same sentence (D-1106); before, it came back in `refused` as `slot_unknown`.
- **The rate limit.** From 1.7.0 each call is counted for the signed-in user under the shop's Rate limit setting (`rate_limit`), apart from the route's count for an address; past it an ability answers `rest_too_many_requests` with a 429 and the route's sentence. A user with `manage_woocommerce` is not counted (D-1101, D-1107). Before, neither was counted.

## Milestone 5: cart and checkout (0.5.0)

### Adding a build

A build is added by the kit's ID and one more parameter, `cbuild` (0.5.0), on either route:

- the Store API's `POST /wc/store/v1/cart/add-item`, beside `id` and `quantity`, as JSON: `"cbuild": { "picks": { "deck": 103, "trucks": 149 }, "assembly": true }`;
- WooCommerce's add-to-cart form, as fields: `cbuild[picks][deck]=103`, `cbuild[assembly]=1`, posted with `add-to-cart=<kit>`.

What is read:

- **`picks`** is slot key to part ID.
- **`assembly`** may be left out, and is then the kit's own default.
- **`quantity`** is how many of the build.
- **Nothing else is read:** no price, no quantity of a part and no line of the cart comes from the request. Each part is read from WooCommerce at that moment, so the cart charges what the shop holds even where the builder was shown an older price.

A kit added with no `cbuild` is refused by every route, `WC_Cart::add_to_cart()` called in PHP among them: `is_purchasable()` is true for a kit only between its build being taken and its parts being added, in the same request.

### Cart item keys

| Key | Since | On | What it holds |
| --- | --- | --- | --- |
| `cbuild` | 0.5.0 | The kit's line | The build: `schema_version` (1), `id` (a UUID, which keeps two builds alike on two lines), `kit` (the kit product's ID), `picks` (slot key to part ID), `quantities` (slot key to how many of the part one build takes) and `assembly`. A line whose `cbuild` does not read this way is not sold. |
| `cbuild_children` | 0.5.0 | The kit's line | Its parts' cart keys, in step order. |
| `cbuild_parent` | 0.5.0 | A part's line | Its kit's cart key. |
| `cbuild_slot` | 0.5.0 | A part's line | The key of the slot it fills. |
| `cbuild_for` | 1.13.0 | The kit's line | **@since 1.13.0.** Until 1.14.0, who the board is for, as the shopper answered "Who's this board for?": `skate`, `first` or `gift` (#380, D-3891). From 1.14.0 the question is gone and no line is given it; uninstall still clears it from a saved cart (#420, D-4124). |

Read them, and do not write them: the plugin puts a build together and takes it apart as one. A part's line is an ordinary line of that product, at the shop's price and quantity `quantities[slot]` times the kit's line's. The kit's line is priced at the assembly fee, or at nothing without assembly.

### Why a build is not added

The Store API answers with the code, and the form shows the sentence as an error notice.

| Code | Since | Status | When |
| --- | --- | --- | --- |
| `cbuild_no_build` | 0.5.0 | 400 | A kit arrived with no `cbuild`, or with one that holds no `picks`. |
| `cbuild_kit_not_found` | 0.4.0 | 404 | The shop has no such kit, or it is one a visitor may not see. From 0.5.0 the cart answers with it as the state route does. |
| `cbuild_build_refused` | 0.5.0 | 400 | The build has problems. The answer's `data.problems` lists each as `code` (Build problems, above), `slot` and `part`; the form shows a notice for each. |
| `cbuild_no_price` | 0.4.0 | 400 from the cart | The shop's currency has more decimals than a build can be priced in. |
| `cbuild_not_added` | 0.5.0 | 400 | WooCommerce would not add one of the parts, so the kit's line and every part already added were taken out again. |

### A build in the cart stays whole

The server keeps it so, whichever cart or plugin makes the change:

- **Quantity.** Setting the kit's line's quantity sets each part's line to `quantities[slot]` times it, before the totals are worked out. A part's line set alone goes back.
- **Removal.** Removing any line of a build removes all of it. Putting one back, as the classic cart's Undo does, puts all of it back, or none where a line can no longer be restored.
- **The Store API's limits.** A part's line has `quantity_limits.editable` false. A kit's line's `quantity_limits.maximum` is no more than its scarcest part allows, beside what the cart's other lines hold of that part, and never less than 1.
- **The check before paying.** On `woocommerce_check_cart_items`, which the cart page, both checkouts and every Store API cart response run, a build that has lost a line is removed with what is left of it, and each whole build is judged again as the shop is then. What is found is an error notice, which stops the order.
  The Store API checks each line first, on `woocommerce_store_api_validate_cart_item`, where the plugin says the same as one error under the cart's `errors`, in place of WooCommerce's stock errors:
  `cbuild_build_refused`, status 409, its message every refused build's sentences one after another and its `data.problems` each one's problems, or `cbuild_build_incomplete` where a build that came apart was removed and none is refused. The Cart block shows a notice for each code, so the shopper reads every sentence (#240, D-2007).
  From 1.12.0, on the page Edit build opens (`cbuild[_replace]` in its address), the edited build's line raises `cbuild_build_edited` in place of those, and the plugin takes that error out of the Store API's answer the page is drawn with, on WooCommerce's `woocommerce_hydration_request_after_callbacks`, so the Mini-Cart says no refusal of a build its review is changing.
  Every other refused build is said as before. A REST request edits no build, so a Store API client never sees the code (#362, D-3701, D-3750).
- **Prices.** The kit's line is priced at the assembly fee or nothing, and each part's line at the shop's price less the setting `build_discount`, on `woocommerce_before_calculate_totals` at priority 999. A plugin that sets a line's price does so at an earlier priority, and the discount is taken from its price.
- **Coupons.** On `woocommerce_coupon_is_valid_for_product`, a part's line answers with its kit's: see `fixed_coupons` in `docs/SETTINGS.md`.
- **The count.** `woocommerce_cart_contents_count` leaves the parts' lines out, so a build counts as its kit's line does.

| Code | Since | Status | When |
| --- | --- | --- | --- |
| `cbuild_part_locked` | 0.5.0 | 400 | A part's line's quantity was set alone. The classic cart's Update cart says the same in a notice. |
| `cbuild_build_incomplete` | 0.5.0 | A notice, or 409 in the Store API's cart | A build in the cart had lost its kit's line or one of its parts, and the rest of it was removed. |

A kit's line raised past what the shop has of a part is refused as `cbuild_build_refused`, with a `part_short` problem for each such part.

### A build shown in the carts

**The Store API.** Each cart item carries the plugin's data under `extensions`, in the namespace `creative-skateboard-builder`, registered with `woocommerce_store_api_register_endpoint_data()` on the cart item's schema. Every field is a string, and empty where it does not apply.

| Field | Since | What it holds |
| --- | --- | --- |
| `role` | 0.5.0 | `kit`, `part`, or empty for a line of no build. |
| `build` | 0.5.0 | The build's identifier, on the kit's line and each part's. |
| `parent` | 0.5.0 | On a part, its kit's cart item key. |
| `slot` | 0.5.0 | On a part, the key of the slot it fills. |
| `name` | 0.5.0 | On a part, its name with its slot's label, as the shop's language writes it. From 1.14.0, on a kit's line where the cart holds more than one build of its kit, its name with its place among them, such as "Street complete (1 of 2)", which the Cart block's line and its remove button say (#412). |
| `removed` | 0.6.0 | On a part, what the Cart block says once when its build is removed, such as "Street complete was removed from your cart.", in place of WooCommerce's notice for each part. |

**The parent key.** Where WooCommerce's Store API gives a cart item a `parent_item_key` (11.3.0 and later), a part's is its kit's cart item key, answered on `woocommerce_store_api_cart_item_parent_item_key`. The kit's line and a line of no build are left as WooCommerce or another plugin answered.
WooCommerce counts a product's quantity in the cart from lines with no parent, so a part in a build is not counted as that product bought alone.

**The kit's thumbnail.** From 0.7.0 a kit's line shows its build's composed picture, 480 by 480, once the `cbuild_compose_picture` job has made it, and the deck's product photo until then, both with the kit's name as their alt text.

- **In the Store API** this is the line's `images`, answered on `woocommerce_store_api_cart_item_images`: one image, whose `id` is 0 for the composed picture, which is in no Media Library, and the deck's attachment for its photo.
- **In a classic cart and the mini-cart widget** it is `woocommerce_cart_item_thumbnail`, an `<img>` with the class `cbuild-cart-picture` for the composed picture.
- **A part's line, and a line of no build,** are left as WooCommerce or another plugin answered.

**Item data.** A part's line has one more entry in `woocommerce_get_item_data`, and so in the Store API's `item_data`: Part of, with the kit's name and the slot's label.

- **Its `raw_key`** is `cbuild_slot`, and its `display` wraps the words in `<span class="cbuild-part">`.
- **From 0.6.0 the slot's label,** in brackets, has a `<span class="cbuild-part__slot">` of its own inside it, which the plugin's styles hide on a row whose name already starts with the slot; the Mini-Cart's rows, which run no line filter, keep it.
- **Grouping.** A theme or a cart drawer that prints a line's item data can group a build's parts by that class, as the Mini-Cart's styles do.

**Classes.** A theme or a cart drawer may style these or group a build's lines by them:

| Class | Since | Where |
| --- | --- | --- |
| `cbuild-kit` | 0.5.0 | A kit's row, in the Cart and Checkout blocks and a classic cart, checkout or mini-cart widget. |
| `cbuild-part` | 0.5.0 | A part's row in the same places, and the Part of words in its item data. |
| `cbuild-quantity` | 0.5.0 | In a classic cart, the `<span>` holding a part's quantity, a number with no field. |
| `cbuild-edit` | 0.6.0 | A kit's Edit build link, in its item data. |
| `cbuild-assembly` | 0.6.0 | The `<span>` holding what a kit's line charges for assembly, in its item data. The plugin's styles hide the line's own price and total in the Cart and Checkout blocks and the Mini-Cart by it, or by `cbuild-edit` on a kit that never assembles, which has no such span (#204). |
| `cbuild-part__slot` | 0.6.0 | The slot's label in a part's Part of words. |
| `cbuild-cart-picture` | 0.7.0 | A kit's composed picture, as a classic cart's or the mini-cart widget's thumbnail. |
| `cbuild-graphic-note` | 1.11.0 | **@since 1.11.0.** The `<span>` holding the note of a deck that carries the shopper's own graphic, the value of its "Your own graphic" item data, in a classic cart. [Detail](#detail-of-cbuild-graphic-note) |

#### Detail of cbuild-graphic-note

- **@since 1.11.0.** The `<span>` holding the note of a deck that carries the shopper's own graphic, the value of its "Your own graphic" item data, in a classic cart, checkout or mini-cart widget and through the Store API's `item_data[].display` for the Cart and Checkout blocks.
- The blocks class the row by its label's words, which change with the language, so style the row by this span, for example `li:has(> .cbuild-graphic-note)` or the span itself, to keep the label on one line with the note beside or under it (#352, D-3257).

**Builder classes.** The places a part is shown in the builder, which `cbuild_part_classes` adds to and a theme may style:

| Class | Since | Where |
| --- | --- | --- |
| `cbuild-picture__item` | 0.6.0 | A part's place in the picture: its labelled photo, hidden where the board draws the part. |
| `cbuild-board__layer` | 0.7.0 | A part's layer on the board, in the picture (from 1.7.0 not in the bar, which draws no board; D-1139), with `cbuild-board__layer--<slot>` beside it. |
| `cbuild-review__item` | 0.6.0 | A part's line in the review, with `cbuild-review__item--wrong` where it no longer fits. |
| `cbuild-review__photo` | 1.3.0 | A part's thumbnail on its line in the review, the picture its card shows; hidden, its place kept, on a line with none (#132, D-403). |
| `cbuild-review__photo--drawn` | 1.3.0 | The deck's thumbnail in the review when it is the deck's layer image rather than its photo, as `cbuild-card__photo--drawn` marks its card (D-398), so a plugin that flags only the layer image can blur it alone. |
| `cbuild-preset__photo` | 1.1.0 | A ready build's tile picture, with the classes the answer gives each of the build's parts, merged and each once: a deck flagged on its card is flagged on the tile that shows it (Cowork's review of 1.0.0, F19; D-309). |
| `cbuild-chips__more` | 1.1.0 | The brand chips' "N more" button on a desktop, a disclosure for the chips past the row. Its rule sits at a class's weight, so a theme's `button` rule can't change its display (#98, D-314). |
| `cbuild-chips__more--idle` | 1.1.0 | "N more" with nothing to open: out of sight and of the flow, its width kept for measuring. |
| `cbuild-chips__chip--past` | 1.1.0 | A brand chip past the row: out of sight, the flow, the tab order and the accessibility tree, its width kept for measuring. |
| `cbuild-chips__options--row` | 1.1.0 | The brand chips' row, where its group has "N more". With the script, the row shows its first line alone until the store has folded it, so the fold moves nothing (D-314), and from 1.3.0 again after an answer that changes its chips, until the store has laid it out (D-405). |
| `cbuild-cards--compact` | 1.1.0 | The deck step's card lists, the sold-out fold's included: compact cards, the deck small and upright, two to a row at most (#99, D-322). |
| `cbuild-card__photo--drawn` | 1.1.0 | A card's picture when it is the deck's layer image rather than its photo (#99). |
| `cbuild-card` | 1.2.0 | A part's card in a step, the `<li>` the filter above adds the part's classes to, with `cbuild-card--chosen` on the one the build counts and `cbuild-card--sold-out` on one the shop cannot supply (#143, D-376). |
| `cbuild-card__control` | 1.2.0 | The card's own radio, which picks the part the card shows. Where that part comes in sizes, the card picked has a radio for each size after it, and its own radio stands aside (D-279, #143). |
| `cbuild-picture` | 1.2.0 | The picture's root, the `<figure>` on the stage that holds the board, the parts' photos and the sentence that says the build (#143). |
| `cbuild__stage` | 1.2.0 | The stage, around the picture, which stays in view as the panel scrolls (#143). |
| `cbuild-step` | 1.2.0 | A step's form, around its fields and cards. The same element on every step, hidden on the change panel and the review (#143). |
| `cbuild-preset__photo--drawn` | 1.3.0 | A ready build's tile picture when it is the deck's layer image rather than its photo: a build Help me choose recommends shows its deck's card picture. [Detail](#detail-of-cbuild-preset__photo--drawn) |
| `cbuild-step__above-cards` | 1.3.0 | An empty `<div>` in the step's form, just above its card list, which the builder renders for another plugin's own element and never draws into. Out of the layout while empty; hidden, with the cards, while the deck step asks its width (#151, D-407). |
| `cbuild-guide__above-builds` | 1.4.0 | An empty `<div>` in Help me choose's builds, just above their tiles, which the builder renders for another plugin's own element and never draws into, such as a notice about a tile (F41, #164). Out of the layout while empty; hidden with the builds until the shopper asks for them. |

#### Detail of cbuild-preset__photo--drawn

- A ready build's tile picture when it is the deck's layer image rather than its photo: a build Help me choose recommends shows its deck's card picture, which is the layer image where the deck has no photo (D-282), so it is marked as the card's is (D-408).
- From 1.4.0 a shop's ready build's tile is marked too where its picture is drawn from the parts' layers: the build's composed picture, which shows the deck layer's artwork, or its first part's layer image where that part has no photo.
- A tile with a rider photo, or a part's photo, is not (F41, #164).

**Removed in 1.7.0:** `cbuild-bar__photo`, the bar's small picture of the deck's photo (0.6.0).
The stage stays in view at every width, so the bar drew it hidden at every width; it is gone with the bar's link to the picture, `cbuild-bar__picture`, and that link's modifiers `cbuild-bar__picture--top` and `cbuild-bar__picture--turning`, which this file described in 1.6.0 (D-1141). The classes another plugin adds no longer reach the bar.

**Places another plugin may add its own element.** From 1.2.0, the stage (`.cbuild__stage`) and the step's form (`.cbuild-step`), such as a button over the board or a notice above the step (#143, D-376). From 1.3.0 (`@since 1.3.0`), also the place just above the step's cards (`.cbuild-step__above-cards`), where a notice about the cards comes in with them (#151, D-407).
From 1.4.0 (`@since 1.4.0`), also the place just above Help me choose's builds (`.cbuild-guide__above-builds`), where a notice about a tile sits by it rather than first in the step's form below (F41, #164):

- **It stays, in its place.** An element another plugin adds once the builder is ready, as the last child of `.cbuild__stage`, as the first child of `.cbuild-step`, or as a child of `.cbuild-step__above-cards` or `.cbuild-guide__above-builds`, stays there, the same element in the same place, through every redraw the browser test runs it through:
  a width, a pick, the change panel, Use these, Next, a search, a fold opened and a turn of the board. The builder never removes a child it did not render.
- **Above the cards.** `.cbuild-step__above-cards` is the builder's own element, rendered empty by the server on every step, with or without the script, and the builder never draws into it.
  It sits in the step's list of cards, so it shows when the cards do: while the deck step asks its width, it is hidden with them, and a notice put there comes in with the decks the width brings rather than above the question. Where a step lists nothing, it sits under the words that say why, where the cards would be.
  A notice there moves less as a width's answer comes than one first in the form: Cowork measured 0.067 of layout shift against 0.155 on a phone.
- **Above the builds.** `.cbuild-guide__above-builds` is the builder's own element too, rendered empty by the server, with or without the script, and never drawn into. It sits in the guide's builds, under the reasons and just above the tiles, so it is hidden with them until the shopper asks for builds, and an element put there stays, alone, through the builds a new answer brings.
- **Other places are not promised.** Elsewhere among the builder's own children, a list the builder draws in the step's form may grow next to it, so its place may change.
- **It is hidden with the form.** The step's form is hidden on the change panel and the review, and so is anything in it, `.cbuild-step__above-cards` too.
- **When to look again.** Listen for `cbuild:rendered` (below) rather than watching the builder's attributes, which are the builder's own.

**What the plugin loads.** A few style rules in the page, under the handle `cbuild-cart`, with the Mini-Cart, the Cart or Checkout block, or a classic cart or checkout page. With the Cart or Checkout block, also the script `cbuild-cart`, which answers `cartItemClass`, `itemName` and `showRemoveItemLink` in the namespace above and needs `wc-blocks-checkout`.
Both only where the cart holds a build as the page is drawn.

### Shipping, express pay and delivery

| Filter | Since | Arguments | What it decides |
| --- | --- | --- | --- |
| `cbuild_build_in_one_package` | 0.5.0 | `bool $together`, `int $kit`, `bool $assembly` | Whether a build's parts are put back in one shipping package where the shop's code has split the cart into several. By default `$assembly`: a build the shop assembles ships as one board. Asked only where `woocommerce_cart_shipping_packages` holds more than one package, at priority 100. |
| `cbuild_arrival_estimate` | 0.5.0 | `string $estimate`, `array $context` | When a build arrives, in words for the line under the builder's total. The plugin has no answer of its own: `$estimate` is empty, and an empty answer shows nothing. |
| `cbuild_delivery_line` | 0.5.0 | `string $line`, `array $context` | What a build's shipping costs, or how far it is from free shipping, in words for the same line. [Detail](#detail-of-cbuild_delivery_line) |

#### Detail of cbuild_delivery_line

- What a build's shipping costs, or how far it is from free shipping, in words for the same line.
- With an empty answer the builder words it from WooCommerce's shipping zones (from 0.6.0): how far the build is from the zone's free shipping, that it ships free, or the zone's flat rate, for the address WooCommerce holds for the shopper, and nothing where it holds none (D-166).

`$context` is the same for both: `kit` (the kit product's ID), `assembly` (bool), `lead_time` (the kit's lead time in the owner's words, after `cbuild_kit_text`, and empty for a build that is not assembled), `total` (the build's total in whole minor units) and `decimals` (how many decimals that is). An answer is shown as plain text: tags are stripped. The builder's summary shows both from 0.6.0.

From 1.2.0 `$context` also has three keys, after those (`@since 1.2.0`, #142, D-375), from 1.4.0 `replace` and from 1.10.0 `graphic_lead_days`, each after the last. No earlier key changes.

| Key | Since | What it holds |
| --- | --- | --- |
| `lead_days` | 1.2.0 | The kit's assembly time in business days, `"2"` or `"2-4"` (0 to 60), as the Build tab keeps it in `_cbuild_settings`. Empty for a build that is not assembled, or a kit with none. Business days, where `graphic_lead_days` below is calendar days (D-3502). |
| `parts` | 1.2.0 | The parts the total counts, slot key to part ID (a product's or a variation's), in step order, as the context of the lines other plugins put under the total has them. A slot left empty is not in it. |
| `quantities` | 1.2.0 | How many of each part one build takes, by the same slot keys, as the cart's `cbuild` holds them: 2 for trucks sold singly, say. A slot left empty is not in it. |
| `replace` | 1.4.0 | From Edit build (`@since 1.4.0`, #168, D-488): the cart key of the kit's line of the build in the shopper's cart that this build would replace. [Detail](#detail-of-replace) |
| `graphic_lead_days` | 1.10.0 | **@since 1.10.0** (ALL-S-1, D-2904). [Detail](#detail-of-graphic_lead_days) |

#### Detail of replace

- From Edit build (`@since 1.4.0`, #168, D-488): the cart key of the kit's line of the build in the shopper's cart that this build would replace, which a plugin counting the cart leaves out rather than counting it beside this one.
- The build is the one the builder's private `_replace` names, matched by its own identifier against the kit lines of this shopper's cart, read from the session where the request has loaded no cart.
- Empty where nothing is replaced, or where no kit line of this shopper's holds that build.
- It is never a part's line, and never another shopper's.

#### Detail of graphic_lead_days

- **@since 1.10.0** (ALL-S-1, D-2904).
- The days the shopper's own graphic adds to the build, an integer: the shop's setting `graphic_lead_days` (0 to 120, 21 unless the shop sets another) where a graphic is placed on the build's deck, at any step and whether or not the build is assembled, and `0` where none is placed, the kit offers none or the deck takes none.
- Calendar days, not business days as `lead_days` is, and a number where `lead_days` is text (D-3502).
- The proof, the deck's cart line and the order say the same days in words.

A plugin that dates a delivery can count `lead_days` business days from the day the order is placed, add `graphic_lead_days` calendar days where it is over 0, and give no date while a part in `parts` is on backorder or pre-book. A build that is not assembled has no `lead_days` and may still have `graphic_lead_days`: its deck is printed all the same.

**Tax.** `total` is the build's total as the shop displays prices in the shop (`woocommerce_tax_display_shop`), while WooCommerce counts the cart, and a free-shipping minimum, as it displays prices in the cart (`woocommerce_tax_display_cart`).
A shop that shows one with tax and the other without sees a plugin's line off by the tax: "Spend $18.00 more" said of a total with tax, where the cart counts it without. A plugin that compares `total` with the cart works out the tax first.

**With a session and no address.** A plugin may answer for a shopper the shop holds no address for: Creative Checkout 1.7.1 answers both filters for any shopper with a session (D-489). The builder's own words, from the shipping zones, then show only to a visitor with no session, as D-166 says.

The kit is virtual, so it is in no shipping package, and each part ships as the product it is.

**Express pay.** The plugin answers four filters of two payment plugins, so that neither offers Apple Pay or Google Pay on a kit's page:

- **WooCommerce Stripe Gateway:** `wc_stripe_hide_payment_request_on_product_page` (true for a kit) and `wc_stripe_payment_request_supported_types`;
- **WooPayments:** `wcpay_payment_request_is_product_supported` (false for a kit) and `wcpay_payment_request_supported_types`.

A kit that reaches the cart with no build is refused whichever way it comes.

### Order item keys

Both checkouts write them, on `woocommerce_checkout_create_order_line_item`. They are kept on uninstall, with the shop's orders.

| Key | Since | On | What it holds |
| --- | --- | --- | --- |
| `_cbuild_id` | 0.5.0 | Every item of a build | The build's identifier, the `id` of the cart's `cbuild`. Two builds on one order have two. |
| `_cbuild_role` | 0.5.0 | Every item of a build | `kit` or `part`. |
| `_cbuild_parent` | 0.5.0 | A part's item | Its kit's order item ID. |
| `_cbuild_children` | 0.5.0 | The kit's item | Its parts' order item IDs, in step order. |
| `_cbuild_slot` | 0.5.0 | A part's item | The key of the slot it fills. |
| `_cbuild_snapshot` | 0.5.0 | The kit's item | The build as sold, the document `schema/order-snapshot.json` describes, with a version of its own that moves only when this document does: `schema_version` (1), `kit`, `assembly` and `picks`. [Detail](#detail-of-_cbuild_snapshot) |
| `_cbuild_line_assembly` | 1.7.0 | The kit's item | Whether the build is assembled, `yes` or `no`. The order screen lists it as Assembly, worded by what was charged; it is for people to read (S10-5, D-1177). |
| `_cbuild_line_build` | 1.7.0 | The kit's item | The build as placed, each slot's label, part and quantity. The order screen lists it as Build; it is for people to read (S10-5, D-1177). |
| `_cbuild_line_for` | 1.13.0 | The kit's item | **@since 1.13.0.** Until 1.14.0, who the board is for, from the cart line's `cbuild_for`: `skate`, `first` or `gift` (#380, D-3891). From 1.14.0 no item is given it; an order placed on 1.13.0 keeps it (#420, D-4124). [Detail](#detail-of-_cbuild_line_for) |

#### Detail of _cbuild_snapshot

- The build as sold, the document `schema/order-snapshot.json` describes, with a version of its own that moves only when this document does:
  `schema_version` (1), `kit`, `assembly` and `picks`, slot key to `label` (the slot's, as the shopper read it), `name` (the part's), `sku` (the part's SKU when it was sold, empty where it had none), `part` (its product ID), `quantity` (how many one build takes) and `specs` (spec key to value, as the index held them).
- Then `lead_time` and `returns_notice`, the kit's own as the shopper read them, each empty for a build the shop does not assemble.
- From 1.2.0 also `lead_days` (`@since 1.2.0`, #142, D-375), the kit's assembly time in business days when it was sold, `"2"` or `"2-4"`, empty for a build the shop does not assemble or a kit with none.
- It is a key added after the others, so `schema_version` stays 1, and a snapshot made before 1.2.0 has none.
- From 1.6.0 also `assembly_choice` (`@since 1.6.0`, #204), who chose assembly when it was sold, the kit's Who chooses assembly: `shopper`, `always` or `never`.
- A snapshot made before 1.6.0 has none and reads as `shopper`, as every kit was before 1.5.0; a build sold as `never` says nothing of assembly on the order's lines.
- From 1.10.0 a build with nothing to put on the deck, a deck sold alone, is kept as `never` whatever the kit says (D-2825). 1.1.0's published schema closed the snapshot, so a plugin checking a 1.2.0 snapshot against it refuses it; check it against 1.2.0's, which lets a later key through.
- The plugin's own tests close each object again, so a key the schema does not describe still fails them.

#### Detail of _cbuild_line_for

- **@since 1.13.0.** `skate` (the shopper, who already skates), `first` (the shopper's first board) or `gift`, as the shopper answered "Who's this board for?", on an order placed on 1.13.0 (#380, D-3891).
- **From 1.14.0** the question is gone and no order is given it (#420, D-4124). An order placed on 1.13.0 keeps it: the order screen hides it, as it hides the plugin's other keys, and nothing words it; the personal data export still lists it (D-3958). A checkout plugin that read it for a gift finds it on 1.13.0's orders alone.

From 1.7.0 the kit's item carries its two lines for people, Assembly and Build, under `_cbuild_line_assembly` and `_cbuild_line_build`, and the order screen words their keys, and Assembly's Yes or No, through `woocommerce_order_item_display_meta_key` and `woocommerce_order_item_display_meta_value` in the language it is read in,
so an order placed in one language reads in another (S10-5, D-1177). The customer's pages and emails show neither, as before. An order placed with 1.6.0 or before keeps them under the words "Assembly" and "Build" in the shop's language as it was placed, which the plugin still reads. From 1.6.0 the order screen leaves Assembly out for a build sold as never assembled (#204).

They are for people to read. Code reads `_cbuild_snapshot`, and never those two.

`_cbuild_id` is what ties a build: every item with the same one is the same build, and it survives anything that gives the items new IDs.
`_cbuild_parent` and `_cbuild_children` are worked out from it and hold order item IDs, so code that copies or remakes an order's items (a renewal, a duplicate, a refund's lines) ties them again from `_cbuild_id` and `_cbuild_role` and does not carry the two over.

`_cbuild_parent` and `_cbuild_children` are written once the order's items are saved: on `woocommerce_checkout_order_created` for the classic checkout, and on `woocommerce_store_api_checkout_update_order_meta` and `woocommerce_store_api_checkout_order_processed` for the Store API's. Read a build by them after those, not in `woocommerce_checkout_create_order_line_item`.

The plugin's keys are added to `woocommerce_hidden_order_itemmeta`, so the order screen neither lists them nor offers them for editing. On `woocommerce_order_item_name` a part's name is given as its slot's label and its name.

**A kit added by hand.** The order screen's Add products refuses a kit, on `woocommerce_ajax_add_order_item_validation`, with the error code `cbuild_kit_by_hand` and a sentence that says to add its parts instead: a kit's line with no build behind it would have none of the keys above.
Code that makes an order's items itself (`WC_Order::add_product()`) is not stopped, so anything that reads a build treats a kit's item with no `_cbuild_id` as a line of no build.

## Milestone 6: the builder (0.6.0)

### The build link

A build is the query parameters of the page its builder is on, all under `cbuild`. A link made by any 1.x release opens in every later one.

| Parameter | Since | What it holds |
| --- | --- | --- |
| `cbuild[<slot key>]` | 0.6.0 | The part picked for the slot: a product's or a variation's ID, as digits. `0` leaves a slot the kit does not require empty by choice, so that it does not start on a part. |
| `cbuild[step]` | 0.6.0 | The step shown: a slot's key, or `review`. |
| `cbuild[assembly]` | 0.6.0 | `1` for a build the shop assembles, `0` for one it does not. Left out, the kit's own setting decides. |
| `cbuild[preset]` | 0.6.0 | Which of the kit's presets the build began as, counted from 0. |

The plugin writes a link in one order: the kit's slots in step order, then the step, assembly and the preset. It reads them in any order. An ID is checked each time a link is opened: that it is a part, that it may fill its slot, that it is in stock and that the rules accept it. A link carries nothing else, and never a price.

No slot is keyed `step`, `assembly`, `preset` or `review`; a slots document with one is refused as `document_bad_key`. A kit saved by 0.4.0 or 0.5.0 with one has it renamed `<key>_slot` on upgrade (D-169).

Keys that start with an underscore are the builder's own forms' and are not part of a shared link. They may change in any release:

- `_was` (the picks before a change, slot key to part ID), `_brand` and `_size` (the step's filters), `_shown` (how many options the step lists), `_on` (the step whose form was sent: its filters and Show more count only on it) and `_replace` (the build in the cart an add takes the place of);
- from 1.0.0, `_width`, `_chips`, `_q` and `_sort` (the step's shelf, as the state route's arguments of those names), and `_saved` (the saved build My builds opened, checked against the shop once, D-278).
- **@since 1.3.0** `_guide` (#134, D-402), the guided start's answers, each optional: `_guide[shoe]`, the row of the kit's width guide, counted from 0; `_guide[style]`, `street`, `park`, `bowl` or `cruising`;
  `_guide[budget]`, a whole amount of the shop's currency, 1 to 999999, read forgivingly from what was typed: a currency sign, spaces and thousands separators are taken out and a decimal amount is rounded, and what is still no amount is left out with a line saying so (D-433); and `_guide[asked]`, `1` once "Help me choose" is sent.
  They change no other parameter, are kept only in the address of the builder's start, and are stored nowhere. An answer that is not one is left out.
- from 1.3.0, `_undo` (the picks before a smart swap, slot key to part ID, which the swap's Undo puts back; on a swap's own link alone, D-397).
- from 1.13.0, `_cart` (`1` on the cart's Edit build link alone: the graphic of the build `_replace` names goes back on the deck as it opens, #384, D-3842).
- from 1.13.0, `_alone` (`1`: deck-alone mode, from a deck's page's Add artwork to this board; the deck step alone, then the deck on its own or a complete built with it. Every link the page makes keeps it but Build a complete with it, #374, D-3812).
- in 1.13.0 alone, `_for` (who the board is for, as "Who's this board for?" was answered, #380, D-3803, D-4010). From 1.14.0 the question is gone: no link carries it, and a link that does is read as one that says nothing (#420, D-4124).
- from 1.13.0, `_choose` (the picked deck's ID, from Choose a different deck: the deck step shows its cards in place of the deck's artwork summary. Its cards' form keeps it, #375, D-3804).
- from 1.15.0, `_board` (the variable deck's product ID, in deck-alone mode from its page's Add artwork to this board with no width chosen: the deck step asks that deck's widths alone, and a width chosen picks its deck at that width. Every link the page makes keeps it as it keeps `_alone`, D-4247).
- from 1.13.0, `_fit` (the help asked of the width guide: `open`, its link, from 1.14.0 "I don't know", which opens the sizing chart (D-4000, D-4124), or `shoe-<row>`, `height-<row>` or `common`. Only the request that sent it holds it, #381, D-3885).

A slot's key starts with a letter, so none can be one.

### What the state route's answer gains

`schema/state.json` describes each. None of 0.4.0's fields changed or went.

| Field | Since | What it holds |
| --- | --- | --- |
| `step` | 0.6.0 | May now be `review`, the step after the last slot's. It lists no options. |
| `options[].size`, `hidden[].size` | 0.6.0 | The part's size as its slot's parts are sized, as `value` (`8.25in`, `54mm`) and `text`, or null. A deck is sized by its width, trucks by their axle, wheels by their diameter, risers by their thickness and bolts by their length. A slot with a key of the owner's own has no size. |
| `options[].delta`, `hidden[].delta` | 0.6.0 | What taking the part does to the total, against the part the step counts now: `kind` (`more`, `less`, `free`, `included` or `none`), `amount` in minor units. [Detail](#detail-of-optionsdelta-hiddendelta) |
| `steps[].against` | 0.6.0 | The picks before the step that its parts were checked against, by slot key (`["trucks"]` on the wheels step), or null where no rule the kit has on reads the slot. The cards' fit label names them. |
| `filters` | 0.6.0 | `brands` and `sizes`: each value the current step's offered parts have, with its `label`, how many parts have it (`count`) and whether the list is filtered by it (`selected`). A list with fewer than two values is empty. |
| `matching`, `more` | 0.6.0 | How many of the step's offered parts the filters let through, and how many to ask for to list the next 24, or null when all are listed. |
| `picture` | 0.6.0 | `items`, one for each part the total counts (`slot`, `part`, `label` such as `Wheels: Retna, 54 mm`, `size` such as `54 mm` or empty, `name`, `image`), and `description`, the build in one sentence. |
| `picture` | 0.7.0 | Gains `width` and `height`, the board in ten-thousandths of a millimetre or 0 before a deck with a width is picked, and `layers`, the board from the bottom of the stack (the deck, the grip. [Detail](#detail-of-picture) |
| `delivery` | 0.6.0 | `arrival` and `line`: what `cbuild_arrival_estimate` and `cbuild_delivery_line` answer, in plain text, each empty where nothing is said. |
| `notes` | 0.6.0 | What `cbuild_summary_notes` answers: six lines at most, in plain text. |
| `view` | 0.6.0 | Only in an answer to `cbuild`: what the builder's template draws, as the page's first render has it. [Detail](#detail-of-view) |
| `view.scene` | 1.4.0 | The 3D view's scene of the build, as `cbuild_scene` answers it (`@since 1.4.0`, #139, D-470, D-487): every part's size and place in whole micrometres from the trucks' midpoint on the deck's top face. [Detail](#detail-of-viewscene) |
| `view.three` | 1.4.0 | Whether the 3D view is offered (`@since 1.4.0`, #139, D-487): `shown` (the kit's View in 3D), `tricks` (shown, and the kit's Trick buttons on) and `canvas`, the canvas's classes. [Detail](#detail-of-viewthree) |
| `view.graphic` | 1.9.0 | **Private, the builder's own, not for other plugins: it may change in any release (D-2883).** The editor of the shopper's own graphic (`@since 1.9.0`, Module A, A2, D-2154): `shown`. [Detail](#detail-of-viewgraphic) |
| `shelf` | 1.0.0 | The current step as the configurator lists it, or null on the review. [Detail](#detail-of-shelf) |
| `options[].messages[].short` and every other finding's | 1.0.0 | The finding as a card's short label where it has one, otherwise empty: `wheel_needs_riser` says the riser its wheels need, "Needs ¼″ risers with your trucks" (spec: Risers, before the pick). |
| `options[].card.photo`, `hidden[].card.photo`, `picture.items[].photo` | 1.0.0 | Whether the card's or the item's `image` is the part's photo. Without a photo it is the part's layer image, uncropped, and `photo` is false (D-282). |
| `picture.items[].large` | 1.1.0 | The part's photo uncropped, at WooCommerce's single-product size (`src`, `width`, `height`, `srcset`, `sizes`, as `image`), or null where the part has no photo. The builder shows the deck's in the board's place where the deck has no layer image (#82, D-303). Options' and hidden parts' cards do not carry it. |
| `presets[].at` | 1.1.0 | Each ready build's place among the kit's presets, counted from 0: the value `cbuild[preset]` takes to open it. `presets` lists every one of the kit's ready builds in order, so it is also the entry's own place in the list (D-336). |
| `presets[].shown` | 1.1.0 | Whether the builder shows the ready build's tile: false where the kit's Show ready builds is off, or a part that's gone, sold out or no longer fits keeps it from the cart (#104, D-315, D-336). A preset not shown keeps its place in `presets`, and its `image` is its first part's photo. |
| `presets[].drawn` | 1.4.0 | Whether the ready build's picture is drawn from the parts' layers rather than a photo: the build's composed picture, or its first part's layer image where that part has no photo. The tile's picture then carries `cbuild-preset__photo--drawn` (F41, #164). |
| `options[].presets`, `hidden[].presets`, `shelf.looks[].part.presets` | 1.3.0 | The ready builds offered to the shopper that pick the part, by their places among the kit's (`presets[].at`), in the kit's order, or empty: none does, the kit's Show ready builds is off, or the ready build is not `shown` (`@since 1.3.0`, #137, D-392). The builder's card says "Picked for Street and Cruiser" from it. |
| `options[].graphic` | 1.9.0 | **@since 1.9.0** (D-2267). On the deck step, where the kit offers the shopper's own graphic and the card's deck takes one, "Takes your own graphic"; empty otherwise, and on every other step. |
| `options[].upload` | 1.10.0 | **@since 1.10.0** (#295, D-2736). [Detail](#detail-of-optionsupload) |
| `options[].hasUpload` | 1.10.0 | **@since 1.10.0** (D-2812). Whether the card shows the line of its link to the upload, `upload`: true on the deck step's picked card whose deck takes the shopper's graphic where the editor offers an upload, false otherwise, and left out on every other step. `hasSwaps` is the swaps' alone, false on a deck's card. |
| `options[].card.rating`, `hidden[].card.rating`, `shelf.looks[].part.card.rating` | 1.3.0 | The part's star rating as WooCommerce keeps it from its reviews (`WC_Product::get_average_rating()` and `get_review_count()`): `average`, 0 to 5, `count`, and `text`. [Detail](#detail-of-optionscardrating-hiddencardrating-shelflookspartcardrating) |
| `swaps` | 1.3.0 | Smart swaps (`@since 1.3.0`, #135, D-394, D-396). [Detail](#detail-of-swaps) |
| `bearings_included` | 1.0.0 | Whether the wheels picked come with their bearings, so the kit's bearings slot counts as filled and its step is no step (D-246). |
| `currency` | 1.0.0 | How the shop writes a price, for a page that formats a total itself: `code`, `symbol` (plain text), `decimals`, `decimal_separator`, `thousand_separator` and `format`. [Detail](#detail-of-currency) |
| `reopened` | 1.0.0 | Only in the answer to a build link carrying `_saved`, the UUID of the signed-in customer's own saved build of this kit, where it has changed: `changes` (each `slot`, `label`, `was`, `name`. [Detail](#detail-of-reopened) |
| `dearest`, `step_parts` | 1.10.0 | The price of the current step's dearest part, offered or hidden, listed or not, as the shop writes it, and how many parts the step holds, offered and hidden; empty and 0 on the review. They bound the room a pick's answer may need (`view.step.room`, D-2781). |

#### Detail of options[].delta, hidden[].delta

- What taking the part does to the total, against the part the step counts now: `kind` (`more`, `less`, `free`, `included` or `none`), `amount` in minor units, and `text` as the card says it (`+$12.00`, `−$5.00`, `Same price`, `Included`; the kind `free` keeps its name).
- It is what the build charges, the build discount taken off, for as many as the build takes.

#### Detail of picture

- Gains `width` and `height`, the board in ten-thousandths of a millimetre or 0 before a deck with a width is picked, and `layers`, the board from the bottom of the stack (the deck, the grip, one for each truck and one for each wheel, each a part with a layer image):
  each layer's `slot`, `part`, its left edge `x` and top edge `y` from the board's with the nose at the top, its `width` and `height`, and its `image` (`src`, the layer image's own file, its pixels, and `sources`, a `type` and `srcset` for each of AVIF and WebP whose renditions are made).
- Each of `items` gains `drawn`: whether the board draws the part, which the builder then shows no labelled photo for.
- Nothing is taken away (D-195).

#### Detail of view

- Only in an answer to `cbuild`: what the builder's template draws, as the page's first render has it.
- It is the builder's own and no part of this API: it may change in any release.
- The one exception is the 3D view's two keys below, `view.scene` and `view.three`, which are public from 1.4.0 and follow Semantic Versioning as every other item here does (D-487).
- Nothing else under `view` is: `view.graphic` and `view.proof` have rows, here and under Your own graphic, so the builder's own templates and tests can be read against them, and both are the builder's own, not for other plugins (the owner's decision, D-2883).
- From 1.10.0 `schema/state.json` describes `view.picture.held`, the store's alone and never in the server's answer: true from a part's press while the stage is bare to the next press, so the stage keeps the room the answer gives it (D-3150).

#### Detail of view.scene

- The 3D view's scene of the build, as `cbuild_scene` answers it (`@since 1.4.0`, #139, D-470, D-487):
  every part's size and place in whole micrometres from the trucks' midpoint on the deck's top face, every angle in tenths of a degree, the spec keys a usual value stood in for (`assumed`), each drawn part's texture, and from 1.8.0 the hanger's, the baseplate's, the bolts' and the bearings' colours (D-1953), the bushings' (D-2011) and a wheel pack's four faces (D-1954).
- **@since 1.9.0** the deck carries `art`, the shopper's own graphic where one is placed (its middle from the deck's with the nose up, its printed `width` and `height`, and its `turn` in degrees), with `texture.bottom` the graphic's address, both put on after `cbuild_scene`; null where none is placed (D-2162).
- **@since 1.9.0** the deck carries `middle`, the middle of its length along x from the trucks' midpoint, which the 3D view draws the deck's ends from and the editor places the graphic from (D-2295).
- Present only where the kit's 3D view is on, and null before a deck with a width is picked.
- `schema/state.json` describes each field.

#### Detail of view.three

- Whether the 3D view is offered (`@since 1.4.0`, #139, D-487): `shown` (the kit's View in 3D), `tricks` (shown, and the kit's Trick buttons on) and `canvas`, the canvas's classes, the deck's `cbuild_part_classes` after its own.
- **@since 1.5.0** `opens` (D-660), the place the view opens on, as its buttons name it: `reset` (the build, the kit's `build`), `graphic` or `top`; and `first` (#156, D-690), whether the board opens in 3D, the kit's Board view the 3D view: the store opens the view itself once the page is idle, and the page offers no View in 3D.
- **@since 1.6.0** `ar` (D-910), whether the kit offers See it at real size: its `ar` on and its Board view the 3D view or both.
- It says what the kit offers; whether the device can show the board in the room, the browser's own test decides.
- And `veiled` (the options audit's N2, D-1045), whether the canvas carries a class a plugin gave it through `cbuild_part_classes`, as one that blurs a part does: while it is true, See it at real size stays hidden, since its model would show the part sharp.
- **@since 1.8.0** `controls` (D-1951), what the kit lets the shopper do with the view, each its own switch and on unless the kit turns it off: `tricks`, the trick buttons offered by value (`ollie`, `kickflip`, `heelflip`, `pop-shove-it`, `360-flip`), none where the kit's Trick buttons are off;
  `views`, the view buttons offered but Reset view (`top`, `under`, `side`, `graphic`); and `zoom` and `pan`, booleans.
- `tricks` is now false where every trick is off, and `opens` is `reset` where the view it names has its button off.
- **@since 1.9.0** `buttons` (COH-D-1, D-2351), the buttons the template draws for `controls`: `views` and `tricks`, each a list of `{value, text}`, the button's value and its words, in the order they show.

#### Detail of view.graphic

- **Private, the builder's own, not for other plugins: it may change in any release (D-2883).** The editor of the shopper's own graphic (`@since 1.9.0`, Module A, A2, D-2154): `shown`, on the deck step where the kit's `own_graphic` is on and the deck it counts takes a graphic; `kit` and `deck`; `back`, `nonce` and `said`, for the plain form and what it was refused for in words;
  `action`, the plain form's address, `back` marked with `cbuild_graphic_sent` so a file over the host's `post_max_size`, which empties the request, is still said to be too large; `failed`, the fixed sentence the script says where an upload got no answer it can read (both from D-2222, empty off the deck step);
  `unsaved`, the sentence it says where a placement, a framing or Remove graphic got no answer it can read, a refusal being said in the route's own words (D-2253); `uploading`, what it shows in `sending`, empty from the server, and says politely while an upload is on its way, past 300 ms (D-2254), both empty where the editor is not shown;
  from 1.11.0 `busy`, what the script says where a second file is chosen while one is on its way, which it does not send (#350, D-3271), and `most` and `over`, the shop's byte limit and its refusal in the route's own words, which the script says before it sends a file over the limit, the server checking again (#354, D-3272),
  `busy` and `over` empty and `most` 0 where the editor is not shown;
  `kept`, on the deck step where the deck picked takes no graphic and the shopper's is kept for one that does, the sentence that says so (D-2267); from 1.10.0 `closed`, true on the deck step where no image editor of the site saves any type the shop takes, so the upload is hidden and the editor says the deck keeps its own graphic (D-2734);
  `gone`, said once as a saved build opens without the graphic it was saved with, which the shop no longer keeps, and empty otherwise (D-2150), at the top of the review or the change panel, with `again`, a link to the deck step: its `url` and `text` (D-2268);
  `lead` and `accept`, the editor's lead and the file field's MIME types, each from the types the shop takes (`cbuild_graphic_limits` may narrow them), `accept` empty where the editor is not shown and, from 1.10.0, `lead` given on the deck step whether or not the editor shows, so the room a deck's press keeps for the editor holds its words (D-3100), and empty off it;
  from 1.10.0 `held`, the store's alone and never in the server's answer, true while that room is kept (D-3100); and `bleed` and `safe`, the legend's two lengths in the inch's pattern (D-2232);
  from 1.16.0 `wood`, whether the editor's deck shows the wood through white where the shop leaves white unprinted, as the proof does (#442, D-4272); `removed`, said once by the script as Remove graphic takes the graphic off the deck and focus moves to the file field, empty where the editor is not shown (D-2226);
  and `art`, the placed graphic as `PUT cbuild/v1/graphics/<token>/placement` answers it, or its fields empty with `shown` false.
- `routes`: `upload`, `place` (with `TOKEN` for the graphic's token) and `remove`, the editor's addresses (D-2157), empty off the deck step, where `deck` is 0 too (D-2160); from 1.14.0 `token`, that placeholder, which the script reads in place of a copy of its own (FRT-311).
- `art.styles` holds each layer's place as the deck's custom properties: `frame`, `outside`, `bleed`, `art`, `cut`, `safe`, `deck` (the graphic on the cut line's box, as the picture places it), `shape` (the cut line's box alone, its ratio and rounded ends, D-2250) and `holes`.
- Where a deck with no layer image is drawn by its photo (#82), the photo's item in `view.picture.items` carries `art`: `src`, `shape` and `inner`, the graphic in the photo's place, drawn in the photo's place (D-2250).
- Where a graphic is placed, `view.picture.description`, the caption and the 3D canvas's name, ends "Your own graphic is on the deck.", and `view.picture.graphic` holds that sentence where the editor is shown, for its script to take once one is placed (D-2265).
- A placed graphic is kept with the session, a kit each, and with a saved build (Save build keeps it, opening the build puts it back, D-2150), and checked again on every view, so a new width keeps its middle and printed width and says its resolution and safe area again.
- `schema/state.json` describes each field.

#### Detail of shelf

- The current step as the configurator lists it, or null on the review.
- `looks`: a page of cards in stock, one a product or the variations of one that share a photo (`key`, `product`, the `part` the card shows as an option, its `sizes` on the slot's size and the `choices` you can't see on the photo; from 1.0.0 also the product's `name`, the `brand`'s name and the `look`, the values that tell it from the product's other looks (D-273);
  and on the look the step's pick is of, where nothing in the build decides its size, `sized`: each size as the part of it (`part`, `value`, `text`, `in_stock`, `picked`), for the radio group after the picked card (D-279)); `sold_out`, the matching looks sold out; `chips`, four groups at most (`name`, `label`, and each chip's `value`, `label`, `count` and `selected`);
  `widths`, on the deck step, each width the kit's decks come in with how many looks are `in_stock` in it; `offered`, `matching` and `more`; and the `query` and `sort` as read; where a search lists nothing, `elsewhere`, on the deck step the widths its matches are in stock in (`value`, `text`), and `hidden_matching`, how many parts that don't fit match it.
- `options`, `filters`, `matching` and `more` stay as they were (D-264).
- From 1.1.0 the brand group's chips come with the most looks first, then in natural order; other groups keep the natural order (#98).

#### Detail of options[].upload

- **@since 1.10.0** (#295, D-2736).
- On the deck step, on each card whose deck takes the shopper's graphic, "Upload your graphic", the words of its link to the upload, on a line of its own, which `hasUpload` shows on the picked card (D-2812).
- The words are on every such card so the builder keeps the line's room from a deck's press (D-2814); empty otherwise, and left out on every other step.

#### Detail of options[].card.rating, hidden[].card.rating, shelf.looks[].part.card.rating

- The part's star rating as WooCommerce keeps it from its reviews (`WC_Product::get_average_rating()` and `get_review_count()`): `average`, 0 to 5, `count`, and `text`, the words the card's star and score stand for, "4.5 out of 5, 12 reviews", in the site's language and its decimal separator (D-435; 1.3.0's first build took the shop's for prices).
- A variation has its product's.
- Null where the part has no reviews or the shop shows no ratings (`wc_review_ratings_enabled()`), so it shows wherever the shop's own ratings do, with Creative Reviews or without it (`@since 1.3.0`, #137, D-392).

#### Detail of swaps

- Smart swaps (`@since 1.3.0`, #135, D-394, D-396).
- On the review: the same board for less first, where one exists, then each picked slot's in step order; on a step: its own pick's alone; none on the deck's step, a step with no pick, or where nothing fits.
- Each has its `kind` (`board`, every picked slot but the deck at its cheapest that fits together; `less`, the slot's cheapest that fits;
  `better`, the next rank up, or the next price up where the slot has no rank), its `parts` (each `slot`, the part it `was`, the `part` it takes and its `name`) and its `change`: `amount`, the total's change in minor units, below 0 for less, as the total works it out with tax, the fee and the build discount, and `text`, the amount with no sign as the shop writes prices.
- Each swap is the build with its parts in place checked by the fit engine: every part fits the whole build with no warning, is in stock, and leaves no problem the build did not have.

#### Detail of currency

- How the shop writes a price, for a page that formats a total itself: `code`, `symbol` (plain text), `decimals`, `decimal_separator`, `thousand_separator` and `format`, WooCommerce's pattern with the symbol as `%1$s` and the amount as `%2$s`, as plain text: a space between them is a no-break space, not `&nbsp;` (D-290).
- From WooCommerce's settings and their filters, so a currency switcher's answer is the one sent.

#### Detail of reopened

- Only in the answer to a build link carrying `_saved`, the UUID of the signed-in customer's own saved build of this kit, where it has changed:
  `changes` (each `slot`, `label`, `was`, `name`, `reason` of `gone`, `sold_out` or `no_fit`, and `closest`, `id` and `name`, or null), `prices` (each kept part whose price changed, `then` and `now` as text), the totals `then` (null where no prices were kept in this currency) and `now`, the `picks` with the closest parts in place, and the `first` slot that changed.
- The answer's state is that build, at the review (D-254, D-278).

**Removed in 1.10.0:** `view.graphic.held` (1.9.0), why the build waited out of the cart while a graphic was placed, which the editor and the review showed (D-2258). A3 lifts the cart hold for the proof's two confirmations (D-2204), and the line goes with it, with the editor's `cbuild-graphic__held` and the review's `#cbuild-review-held` (D-2505).

The published schema no longer closes its objects (`additionalProperties`), so a reader that checks an answer against one release's schema accepts the fields a later release adds. The plugin's own test still fails on any field the schema does not describe.

### The Builder block

| Block | Since | What it is |
| --- | --- | --- |
| `creative-skateboard-builder/builder` | 0.6.0 | The builder for one kit, on any page or post. Its attribute `kit` (integer, default `0`) is the kit product's ID. [Detail](#detail-of-creative-skateboard-builderbuilder) |

#### Detail of creative-skateboard-builder/builder

- The builder for one kit, on any page or post.
- Its attribute `kit` (integer, default `0`) is the kit product's ID.
- From 1.0.0, `0` on a kit's own page is that kit, as the kit template has it, and `title` (boolean, default `false`) prints the product's name as the page's h1, for a template with no title of its own.
- From 1.0.0 the block takes the editor's alignment, spacing, colours and font size on the builder's root, and `align` (string, default `full`) is full width unless the editor chose otherwise (D-283).
- A kit that is a draft, private or password-protected, a product that is no kit, and `0` anywhere else render nothing.
- The block can be used once in a post (`supports.multiple: false`), and a page shows one builder: the first one rendered, the kit's own page included.

The kit's own product page shows the same builder:

- **From 1.0.0, in a block theme** a kit's page takes the template `creative-skateboard-builder//cbuild-kit` (Templates in the Site Editor, "Builder kit", the product type's name from 1.7.0, D-1799), put first in `single_template_hierarchy`: the theme's header, the block with `title`, the product's details, and the theme's footer. The shop may edit it.
- **In a classic theme** the builder renders at `woocommerce_before_single_product_summary`, priority 5, at the page's width, with the product's name as its h1, and the summary's title (`woocommerce_template_single_title`) and form (`woocommerce_template_single_add_to_cart`) are left out for kits.
- **Elsewhere,** as in a page builder's product template, it renders where WooCommerce asks a product type for its add-to-cart area (`woocommerce_cbuild_kit_add_to_cart`), as in the Add to Cart form block, and adds no h1.
- **Each has a link back** to the shop page at the panel's head.
- **Another page.** Where the kit's Builder page (from 1.2.0) or `cbuild_builder_url` names another page, the kit's page sends a visitor there instead, with the build in their address, by a 302.

**Both are rendered on the server,** and the template's markup and the store's state are the builder's own: they may change in any release, and are no part of this API. With JavaScript, the store asks the state route for each move with `cbuild` and `page`, and shows the answer's `view` without loading the page.
The store, `creative-skateboard-builder`, is private and locked: no other script can read or change it (D-148).

A page that holds a builder and carries a `cbuild` query, whatever it holds, says `noindex, follow` through `wp_robots`, and through `wpseo_robots_array` where Yoast SEO prints its own robots tag.

- **Its canonical** through `get_canonical_url` is the page without `cbuild`, so a canonical another filter wrote with the build in it is made clean. Yoast SEO prints no canonical on a noindex page.
- **From 1.7.0, Rank Math, SEOPress and All in One SEO** are told the same through their own filters (D-1135): `rank_math/frontend/robots` and `rank_math/frontend/canonical`; `seopress_titles_noindex_bypass` and `seopress_titles_canonical`; `aioseo_robots_meta` and `aioseo_canonical_url`. Each keeps its own rule on a noindex page's canonical.
  Before 1.7.0 a build's page was indexable under Rank Math and All in One SEO, which take WordPress's robots away.
- **Another SEO plugin that reads none of these filters** is asked to do the same through its own (D-147).

**From 0.7.0, such a page carries a share card:** Open Graph and X card tags with the build's name, its total, the build link as `og:url`, its brackets encoded as `%5B` and `%5D`, and the build's composed picture, or the deck's photo or else its layer image until the picture is made.

- **While the card falls back** that way, the page defines `DONOTCACHEPAGE` and sends `nocache_headers()` at `template_redirect`, so page caches keep no copy of it; once the picture is made it caches as any other.
- **A build that could not go to the cart,** a part sold out or no longer offered, has no card of the plugin's (D-212).
- **With no SEO plugin active,** the plugin prints them itself in `wp_head`, at priority 5.
- **With Yoast SEO,** they go through `wpseo_opengraph_title`, `wpseo_opengraph_desc` and `wpseo_opengraph_url`, and the picture replaces the page's Open Graph images on the presentation `wpseo_frontend_presentation` passes, all at priority 20, so a later answer of the shop's still wins.
- **Where Rank Math, SEOPress or All in One SEO is active,** the plugin prints no tags, so the page never has two sets.
- **A build that could go to the cart** asks for its picture when its link is opened (D-200).

### Filters

| Filter | Since | Arguments | What it does |
| --- | --- | --- | --- |
| `cbuild_builder_url` | 0.6.0 | `string $url`, `int $kit` | Where a kit's builder is: the address of the page its Builder block is on, with no build in it. `$url` starts as the kit's own page. [Detail](#detail-of-cbuild_builder_url) |
| `cbuild_part_classes` | 0.6.0 | `array $classes`, `int $part`, `string $slot`, `int $kit` | Classes to add to a part wherever the builder shows it, such as `is-flagged`: its card in a step, its place in the picture (`cbuild-picture__item`, and from 0.7.0 its layer on the board. [Detail](#detail-of-cbuild_part_classes) |
| `cbuild_composed_layer` | 1.1.0 | `string $answer`, `int $part`, `string $slot`, `int $kit`, `string $use` | How a part's layer is drawn in a build's composed picture: `as_is`, `blurred` (its artwork can't be made out and its shape stays, about the 22 px blur a part gets on the page) or `left_out`. [Detail](#detail-of-cbuild_composed_layer) |
| `cbuild_scene` | 1.4.0 | `array $scene`, `int $kit`, `array $parts` | **@since 1.4.0** (#139, D-470, D-475). [Detail](#detail-of-cbuild_scene) |
| `cbuild_summary_notes` | 0.6.0 | `array $notes`, `array $context` | Lines under a build's total in the builder: the points a build earns, or a word to a signed-in dealer. [Detail](#detail-of-cbuild_summary_notes) |
| `cbuild_swaps` | 1.3.0 | `bool $offers` (the kit's Offer smart swaps, `swaps` in `_cbuild_settings`: true where the kit has none), `int $kit` | Whether the builder offers smart swaps for the kit (`@since 1.3.0`, #135, D-397). False: the state route's answer has no `swaps`, and the review and the picked card show no swap control. [Detail](#detail-of-cbuild_swaps) |
| `cbuild_width_guide` | 1.0.0 | `array $rows`, `int $kit` | The rows of the width guide's table, from 1.14.0 in the sizing chart "I don't know" opens beside the deck step's widths ("Not sure? Help me pick a width" in 1.13.0), each an array with `shoe` (a shoe size, as the shop writes it) and `width` (the deck width it rides). [Detail](#detail-of-cbuild_width_guide) |
| `cbuild_guided_start` | 1.3.0 | `array $recommended`, `array $answers`, `int $kit` | **@since 1.3.0** (#134, D-402). [Detail](#detail-of-cbuild_guided_start) |
| `cbuild_help_me_choose` | 1.3.0 | `bool $offered` (the kit's Help me choose, `guide` in `_cbuild_settings`: true where the kit has none), `int $kit` | **@since 1.3.0** (D-409). Whether the builder offers "Help me choose", the guided start (#134), at its start. [Detail](#detail-of-cbuild_help_me_choose) |
| `cbuild_card_picks` | 1.3.0 | `bool $shown` (the kit's Ready-build picks on cards, `picks` in `_cbuild_settings`: true where the kit has none), `int $kit` | **@since 1.3.0** (D-409). Whether a card in the builder says which ready builds pick its part, such as "Picked for Street" (#137). False: no card says it. It never adds a pick. Anything but `true` is off. |
| `cbuild_card_ratings` | 1.3.0 | `bool $shown` (the kit's Ratings on cards, `ratings` in `_cbuild_settings`: true where the kit has none), `int $kit` | **@since 1.3.0** (D-409). Whether a card in the builder shows its part's rating, a star and its score (#137). False: no card shows or says it. True still shows none while WooCommerce's star ratings are off. Anything but `true` is off. |
| `cbuild_start_button` | 1.0.0 | `array\|false $button`, `int $product` | "Build a complete with this deck" on a product's page (D-253). [Detail](#detail-of-cbuild_start_button) |

#### Detail of cbuild_builder_url

- Where a kit's builder is: the address of the page its Builder block is on, with no build in it.
- `$url` starts as the kit's own page.
- From 1.2.0 it starts as the Builder page the kit's Build tab chose (`builder_page` in `_cbuild_settings`), where that is still a published page a visitor may see that holds the kit's Builder block, checked each time, and the kit's own page otherwise (#113, D-348).
- The filter answers last.
- An address on another host, or an answer that is no address, is ignored, and the starting value kept.
- A deck's "Build a complete with this deck" button (D-253; the start button's filter, below) is this address with `cbuild[<deck slot key>]=<deck ID>` added (The build link, above): it opens on the step after the deck, with the deck picked, or from 1.13.0 on the step the button's `step` names (#373).

#### Detail of cbuild_part_classes

- Classes to add to a part wherever the builder shows it, such as `is-flagged`:
  its card in a step, its place in the picture (`cbuild-picture__item`, and from 0.7.0 its layer on the board, `cbuild-board__layer`, in the picture), its line in the review (`cbuild-review__item`) and from 1.3.0 its thumbnail there (`cbuild-review__photo`), so one answer can blur a part in every place.
- `$classes` starts empty.
- Each answer is made safe for a class attribute and put after the builder's own, which are kept whatever the answer; an answer that is no list adds nothing.
- `$part` is a product's or a variation's ID.

#### Detail of cbuild_composed_layer

- How a part's layer is drawn in a build's composed picture: `as_is`, `blurred` (its artwork can't be made out and its shape stays, about the 22 px blur a part gets on the page) or `left_out`.
- `$answer` starts as `as_is`, and any other answer is taken as it.
- `$use` is the picture's: `cart` (the cart's thumbnail, the ready builds' tiles and My builds), `share` (a build link's share card), `email` or, **@since 1.4.0**, `3d` (the 3D view's textures, #139, D-475), so a plugin can blur a part on the card a link preview shows to anyone and leave the shopper's own cart and emails as they are.
- The answer is in the picture's name: a change draws a new picture, asked for as a page asks, and the one drawn before is no longer shown.
- Where a use's picture is not made yet, a deck answered other than `as_is` has no stand-in: the share card has no image, and the cart and My builds show the kit's own (#106).
- Asked for each part with a layer image, each use, wherever a picture is looked up, so it has to be quick (D-309).
- For `3d`, asked each time the builder's view carries a scene, `blurred` and `left_out` each leave the part with no texture, drawn in its colour: the answer is baked into that page view's scene, and no reveal can lift it.
- A plugin whose shopper can reveal the artwork answers `as_is` and blurs `.cbuild-3d__canvas` by the part's classes with CSS instead (D-468): from 1.5.0 the canvas carries the deck's, the grip's and the wheels' (D-584).

#### Detail of cbuild_scene

- **@since 1.4.0** (#139, D-470, D-475).
- The 3D view's scene of a build, as `view.scene` in `schema/state.json`: every part's size and place in whole micrometres from the trucks' midpoint on the deck's top face (each truck's axle centre among them, `trucks.centres`, at its wheels' height, D-508), the specs a usual value stood in for (`assumed`), and the textures after `cbuild_composed_layer`'s `3d` answer.
- `$parts` is the parts it was measured from, slot key to part ID.
- From 1.5.0 the wheels carry `face`, their outer face's box in the wheel part's featured photo, where the domain reads the photo as one wheel seen face-on (`Domain\Scene\WheelFace`), with `color` the tread's from it;
  a plugin may set `face` to null to draw the wheels in their colour (M15, D-572), and where it changes the wheels' `texture` and leaves `face` as the domain read it, `face` is set to null so its texture is drawn (D-806).
- **@since 1.9.0** the wheels' `texture` is null as the domain gives it, so a wheel with no face is drawn plain, in its tread's colour or the view's, not with the wheels' layer image, a side view, wrapped round it; a texture a plugin gives is drawn as before (#266, D-2196).
- **@since 1.8.0** the hanger (`trucks.color`), the bolts' heads (`bolts.color`) and the bearings (`bearings`, a new key, null where none are picked) carry the colour their parts' featured photos show and its `finish` (`raw`, `black`, `gold` or `colour`, as `Domain\Scene\PartColour` names it, null where the photo gives none), and the baseplate `trucks.baseplate.color`,
  raw metal (L3-3, D-1953).
- **@since 1.8.0** a pack of four wheels carries `wheels.faces`, each wheel's face in the scene's `places` order, `{url, x, y, w, h, tread}` with the box in ten-thousandths of the photo's width and height, from the wheels listed in its `_cbuild_pack`, its gallery where it is ticked as mixed, or its photo split two by two or in a row (`Domain\Scene\PackFaces`, L3-5, D-1954);
  it is empty for wheels that are no pack, and set empty, as `face` is set to null, where a plugin changes the wheels' `texture` and leaves `faces` as the domain read them.
- It answers after the domain, so a plugin may set a part's `color` or change a texture; an answer that is no array with a `deck` is passed over and the domain's kept.
- **@since 1.9.0** the deck carries `middle`, the middle of its length from the trucks' midpoint; the 3D view draws the deck's ends half its length either side of it, so a plugin that moves the deck changes it with its holes and nose (D-2295).
- **@since 1.9.0** the deck's `art` is null here: the shopper's own graphic, and its address as `texture.bottom`, are put on after the filter, so the deck's underside is the shopper's whatever a plugin answers (D-2162).
- Asked only where the kit's 3D view is on and a deck with a width is picked, each time the view is made, so it has to be quick.

#### Detail of cbuild_summary_notes

- Lines under a build's total in the builder: the points a build earns, or a word to a signed-in dealer.
- `$notes` starts empty.
- `$context` holds `kit` (the kit product's ID), `parts` (the parts the total counts, slot key to part ID), `assembly`, and `total` in whole minor units with its `decimals`.
- Answer with a list of sentences in the request's language.
- Each is shown as plain text, the first six are kept, and anything that is no text is dropped.
- The answer is asked for on every pick and is never cached, so it has to be quick.
- Name no person in a line that a shared screen could show.

#### Detail of cbuild_swaps

- Whether the builder offers smart swaps for the kit (`@since 1.3.0`, #135, D-397).
- False: the state route's answer has no `swaps`, and the review and the picked card show no swap control.
- It turns them on or off and never adds one: every swap is the fit engine's.
- Anything but `true` is off.

#### Detail of cbuild_width_guide

- The rows of the width guide's table, from 1.14.0 in the sizing chart "I don't know" opens beside the deck step's widths ("Not sure? Help me pick a width" in 1.13.0), each an array with `shoe` (a shoe size, as the shop writes it) and `width` (the deck width it rides).
- `$rows` starts as the plugin's, by US shoe size after Skate Warehouse's deck buying guide, in its own translatable words.
- From 1.2.0 (`@since 1.2.0`, #114, D-350) it starts as the kit's own rows where its Build tab has them, each shoe size after `cbuild_kit_text`, and as an empty list where the kit hides the guide; the filter still answers last.
- Each is shown as plain text, a row without both is left out, and twelve rows are shown at most; an empty list takes the guide away, words and all, from the page and from the state route's answer.

#### Detail of cbuild_guided_start

- **@since 1.3.0** (#134, D-402).
- What the guided start recommends from a shopper's answers, after the kit's settings: `width`, the deck width its ready builds are made at, from the kit's width guide (the in-stock deck width nearest the middle of the shoe size's row), and `wheels`, with `from` and `to`, the wheel sizes from the kit's `wheel_guide` for where they skate.
- Each size is written as the build link writes a width, a number and its unit, such as `8.25in` or `54mm`; an empty `width` is any width, an empty `wheels.from` any wheel and an empty `wheels.to` any from `from` up.
- `$answers` has `shoe` (the width guide's row, counted from 0, or null), `style` (or null) and `budget` (a whole amount, or null).
- The builds are then made at the answer, from parts in stock that pass the fit engine (D-401); a size that does not read is left out, so the builds take any. From 1.14.0 a `wheels.to` below `wheels.from` is left out too, so the wheels run from `from` up (the 1.14.0 rotation's ROT-D-4).
- Asked once each time the answers are sent, never cached.

#### Detail of cbuild_help_me_choose

- **@since 1.3.0** (D-409).
- Whether the builder offers "Help me choose", the guided start (#134), at its start.
- False: the page draws no disclosure, form or builds, and answers in a link recommend nothing; the view's `guide.offered` is false.
- It turns the guide on or off and never changes what it asks or recommends: `cbuild_guided_start` does that.
- Anything but `true` is off.

#### Detail of cbuild_start_button

- "Build a complete with this deck" on a product's page (D-253).
- `$button` has `kit` (the first kit by menu order whose first slot offers the product in stock and, from 1.2.0 (`@since 1.2.0`, #115), whose `start_button` is on), `part` (the product, or its first variation that kit offers), `slot` (the slot it is picked in:
  the kit's first, or another of the kit's slots the filter names), `text`, `hook` (`woocommerce_after_add_to_cart_form`) and `priority` (10);
  or it is false where no such kit offers the product first.
- From 1.13.0 (`@since 1.13.0`, #373, D-3808) it may take `step`, a slot key of the kit's, and the button opens the builder on that step with the part picked, each variation's link too.
  Without it, or naming no slot of the kit's, it opens on the step after the part's, as before.
  On a deck that takes the shopper's own graphic, in a kit that offers one, the button starts as `Add artwork to this board`, on that kit (the first by menu order that offers one), with `step` the deck's slot.
- From 1.13.0 (`@since 1.13.0`, #374, D-3812) it may take `alone`: `true` opens the builder in deck-alone mode (`cbuild[_alone]=1`, each variation's link too), the deck step alone, then the deck on its own or a complete built with it.
  Anything but `true` is off. The button on a deck that takes the shopper's own graphic starts with `alone` true.
  From 1.15.0 (#430, D-4235), with `alone` on a variable product's page, the button's own link, which the page keeps while no variation is chosen, picks no part, so the builder asks for the width on that step; each variation's link keeps its pick.
- The filter answers last: from 1.2.0 it may still name a kit whose `start_button` is off.
- Return an array to choose the kit or the part, word the button or move it to another action; return false to leave it out.
- A kit a visitor may not see shows no button, and the builder checks the part as it checks any link.
- The link carries `rel="nofollow"`, as the rail's do.
- From 1.14.0 (#419, D-4122), where the page draws no Add to cart (a deck sold only with artwork, or a shop that took it off), the button is drawn as the page's main action, WooCommerce's `button alt`, with no match script; beside Add to cart it is the theme's second button, as before (D-377).

### Adding a build: `replace`

From 0.6.0, `cbuild` on either route of Adding a build (0.5.0, above) takes `replace`: the `id` of a build in the shopper's cart, as its kit's line holds it under `cbuild`. As JSON, `"cbuild": { "picks": { … }, "replace": "<id>" }`; as a field, `cbuild[replace]=<id>`.

- **The new build** is judged and added as any other is; only once all of it is in the cart is the build `replace` names taken out, its kit's line and its parts'.
- **A build the cart refuses** leaves the one before it as it was.
- **A `replace` that names no build** in this cart, or is no identifier, takes nothing out.
- **The builder's review** sends it when Edit build opened it (D-157).

### Adding a build: `for`

**@since 1.13.0** (#380, D-3891). In 1.13.0 `cbuild` on either route of Adding a build took `for`: who the board is for, `skate`, `first` or `gift`, kept on the kit's cart line as `cbuild_for` and on its order line as `_cbuild_line_for`.

**Removed in 1.14.0** (#420, D-4124): the deck step no longer asks who the board is for, the review sends no `for`, and one sent is ignored, as any key the add does not know is.

### Edit build on a kit's line

Each kit's line in the cart has two item data entries from 0.6.0:

- **Assembly.** The first, `raw_key` `cbuild_assembly`, keyed "Assembly", says what the line charges: the fee as the cart shows prices, "free", or "not added" for a build the shop does not assemble; a classic cart prints no price or subtotal on the kit's line, and an order's line subtotal says "Assembly: …" in the same words.
  A kit whose Who chooses assembly is Never assembled has no Assembly entry, and its order line's subtotal is empty, as its review says nothing of assembly (#204); a classic cart then prints Edit build under "Build" (`raw_key` `cbuild_build_edit`), so no colon stands alone.
- **Edit build.** The second, `raw_key` `cbuild_edit`, has an empty key, so the blocks print the link alone, and its `display` is a link with the class `cbuild-edit`. The link is the kit's builder, where `cbuild_builder_url` says it is, at the review, with the build's parts and assembly and `cbuild[_replace]`, the build's `id`.

The Cart and Checkout blocks, the Mini-Cart and a classic cart all print it.

### Styling the builder

The builder's stylesheet is the Builder block's `style` (`build/builder/style-index.css`, handle `creative-skateboard-builder-builder-style`), loaded wherever a builder renders, on a kit's own page as in the block.

- **Its rules sit inside `:where()`,** so a theme overrides any of them with a single class; only `.cbuild [hidden]`, `.cbuild .screen-reader-text` and, from 1.0.0, the focus ring are outside it, the ring so that it wins over a theme's own focus style on a button or a link (D-229).
- **Its classes are BEM** under the `cbuild-` prefix, on the builder's root `.cbuild`, and its templates are not for overriding (docs/STANDARDS.md).

A theme restyles it most simply by setting these on `.cbuild` (D-159 to D-162):

| Property | Since | What it sets | Falls back to |
| --- | --- | --- | --- |
| `--cbuild-text` | 0.6.0 | The builder's text | the text's own colour |
| `--cbuild-muted` | 0.6.0 | Secondary text: help, counts, notes | the text at 72 % |
| `--cbuild-line` | 0.6.0 | Borders and rules | the text at 28 % |
| `--cbuild-surface` | 0.6.0 | A card's and the summary's ground | the text at 5 % |
| `--cbuild-accent` | 0.6.0 | The chosen card, a pressed filter, the primary button. | `--wp--preset--color--contrast`, then the text. [Detail](#detail-of---cbuild-accent) |
| `--cbuild-accent-own` | 1.9.0 | **@since 1.9.0** (D-2429). The accent the builder works out where a theme sets no `--cbuild-accent`, as that row says. The primary button works it out again from the colour that contrasts with its own words, which a theme's rule for a `button` may set. Set `--cbuild-accent` to change the accent, not this | as `--cbuild-accent` |
| `--cbuild-on-accent` | 0.6.0 | Text on the accent | `--wp--preset--color--base`, then `Canvas` |
| `--cbuild-focus` | 0.6.0 | The focus ring's outline. From 0.9.0 it no longer takes the theme's colours, since a dark theme's contrast preset can be dark too (D-229) | `#000` |
| `--cbuild-focus-contrast` | 0.9.0 | The band on each side of the focus ring, so the ring reads on a dark page and a light one | `#fff` |
| `--cbuild-guide` | 1.9.0 | **@since 1.9.0** (ALL-G-4, D-2413). The dark line of each guide over the shopper's own graphic: the cut line, the bleed, the safe area and the holes | `#000` |
| `--cbuild-guide-halo` | 1.9.0 | **@since 1.9.0** (ALL-G-4, D-2413). The light line outside it, so a guide reads on dark art and on light | `#fff` |
| `--cbuild-wrong` | 0.6.0 | The edge of the error summary and of a part that does not fit; never text | `--wp--preset--color--vivid-red`, then `#b32d2e` |
| `--cbuild-radius` | 0.6.0 | Corners | `0.5rem` |
| `--cbuild-gap` | 0.6.0 | Space between the builder's pieces | `--wp--preset--spacing--40`, then `1.5rem` |
| `--cbuild-gap-small` | 0.6.0 | Space inside them | `--wp--preset--spacing--20`, then `0.5rem` |
| `--cbuild-target` | 0.6.0 | The least height and width of a button | `2.75rem` |
| `--cbuild-control` | 0.6.0 | A radio's size, and the least height of a link that is a control. **@since 1.9.0** a smart swap's link and Undo too, which kept their own 1.5rem (COH-D-7, D-2352) | `1.5rem` |
| `--cbuild-small` | 0.6.0 | Small text | `--wp--preset--font-size--small`, then `0.875rem` |
| `--cbuild-card-width` | 0.6.0 | The narrowest a part's card is before the cards wrap. From 1.0.0 the default is `13.5rem`, for the card's photo beside its words | `13.5rem` |
| `--cbuild-ground` | 0.6.0 | The phone bar's ground, and its parts list's | `--wp--preset--color--base`, then the colour that contrasts with the builder's text (`contrast-color()`), else `Canvas` |
| `--cbuild-on-ground` | 0.6.0 | Words on the phone bar's ground | `--wp--preset--color--contrast`, then the builder's text where the browser can pick a ground that contrasts with it, else `CanvasText`. From 1.9.0 the text too where the preset stands on the ground's side of the middle, as for the accent (D-2427) |
| `--cbuild-bar-height` | 0.6.0 | The phone bar's least height, which focus is kept clear of | `4.25rem` |
| `--cbuild-duration` | 0.6.0 | How long each movement lasts: the chosen card settling, a part arriving in the picture, a step crossing over. The step's crossing is the page's view transition, which reads it on `:root`, so set it there too. From 1.1.0 the board's moments have the spec's own times (below), and this times the card and the step | `200ms` |
| `--cbuild-bar-offset` | 0.6.0 | How far above the foot of the screen the phone bar sits, set on the page's root (below) | `0px` |
| `--cbuild-ease` | 0.6.0 | How each movement eases, read as `--cbuild-duration` is. From 1.15.0 the board's moments ease by it too, read on the element each moves (the 1.15.0 audit's F-1, D-4264) | `cubic-bezier(0.2, 0, 0, 1)` |
| `--cbuild-panel-shift` | 1.1.0 | How far, and which way, the panel slides as a step crosses over, read on `:root` as the view transition is. The builder sets it to `-16px` going back and in a right-to-left page; a theme sets the distance for going on | `16px` |
| `--cbuild-panel-away` | 1.7.0 | Where the old panel goes as a step crosses over: the opposite of `--cbuild-panel-shift`, which the builder works out from it on `:root`, so the two panels slide the same way in either direction (D-1801). A theme sets `--cbuild-panel-shift` instead | `calc(-1 * var(--cbuild-panel-shift, 16px))` |
| `--cbuild-top` | 1.0.0 | The height of anything the theme keeps at the top of the screen, such as a sticky header: the stage sticks below it on a phone, and the stage and the panel fit under it on a desktop | `0px` |
| `--cbuild-stage-height` | 1.0.0 | The stage's height on a phone and a tablet, where it stays at the top above the step. From 1.9.0, on a screen narrower than 320 px or lower than 20rem, as at 400 % zoom, the stage and the phone bar scroll with the page instead (D-2410) | `34svh` (D-284) |
| `--cbuild-stage-size` | 1.0.0 | Set by the builder's script, not by a theme: how far down the screen the stage reaches while it stays at the top, so the page scrolls a control in focus clear of it (WCAG 2.4.11). [Detail](#detail-of---cbuild-stage-size) | `0px` |
| `--cbuild-graphic-room` | 1.9.0 | **@since 1.9.0** (D-2251). The graphic editor's deck's height, set on the editor: the room left between the stage that sticks on a phone and the bar, so the deck stands beside its controls on one screen. The deck's width follows from it | `max(12rem, min(70vh, 100svh - var(--cbuild-stage-size, 0px) - var(--cbuild-bar-size, 0px) - 2 * var(--cbuild-gap)))` |
| `--cbuild-board-size` | 0.7.0 | The board's height in the picture. The layers' `sizes` assume the default, so a board drawn much larger may fetch a smaller rendition than the screen could use | `min(60vh, 36rem)` |
| `--cbuild-3d-ground` | 1.4.0 | The 3D view's ground, behind the board: its canvas is clear, so this shows through it (D-500) | `--cbuild-ground` |
| `--cbuild-maple` | 1.5.0 | **@since 1.5.0** (the options audit's L3, D-601). [Detail](#detail-of---cbuild-maple) | `#dcbf8f` |
| `--cbuild-focus-ring` | 1.7.0 | **@since 1.7.0** (the 1.6.0 audit's S6-10, D-1291). The width of the light band around the focus ring, on every control the builder rings, the size chips' as the rest | `6px` |
| `--cbuild-dim` | 1.7.0 | **@since 1.7.0** (S6-13, D-1291). The opacity of what can't be used now: a dimmed Next, a sold-out size, the board while a pick's picture is on its way. [Detail](#detail-of---cbuild-dim) | `0.55` |
| `--cbuild-measure` | 1.7.0 | **@since 1.7.0** (S6-8, D-1291). On a desktop, the widest the panel's words run, in the middle of the panel; the bar's line under it keeps to the same column | `40rem` |
| `--cbuild-gutter-start` | 1.7.0 | **@since 1.7.0** (S6-8, S10-11, D-1291). Full width and stacked, the space at the builder's start: the theme's root padding on that side (the right one, right to left), never under 16 px. A theme sets it for another gutter | `max(1rem, var(--wp--style--root--padding-left, 0px))`, the right padding right to left |
| `--cbuild-gutter-end` | 1.7.0 | **@since 1.7.0** (S6-8, S10-11, D-1291). The same at the builder's end | `max(1rem, var(--wp--style--root--padding-right, 0px))`, the left padding right to left |

#### Detail of --cbuild-accent

**What it sets.**

- The chosen card, a pressed filter, the primary button.
- **@since 1.9.0** the builder no longer sets it on `.cbuild`: it reads a theme's first and else the builder's own, in the next row, so a theme's accent reaches the primary button too (D-2429).
- A theme's own rule reads it with the next row's property as its fallback

**Falls back to.**

- `--wp--preset--color--contrast`, then the text.
- From 1.9.0 the text too where the preset stands on the ground's side of the middle, as a dark theme's dark contrast preset does (D-2411)

#### Detail of --cbuild-stage-size

- Set by the builder's script, not by a theme: how far down the screen the stage reaches while it stays at the top, so the page scrolls a control in focus clear of it (WCAG 2.4.11).
- A theme can read it for its own sticky elements.
- **@since 1.11.0** registered with `@property` as a `<length>` that does not inherit, so a theme reads it on the page's root (`:root`), not on an element under it, where it is `0px` (#338, D-3173, D-3221)

#### Detail of --cbuild-bar-size

- On the page's root, with JavaScript: the bar's height while it sticks over the page, which the page's scroll padding reads so focus stays clear of it (D-272).
- **@since 1.11.0** registered with `@property` as a `<length>` that does not inherit, `0px` where unset: a theme reads it on the root, not on an element under it (#338, D-3173, D-3221).
- **@since 1.13.0** kept on the builder's panel (`.cbuild__body`) too, as the room the bar takes from the panel's end: where the panel scrolls on its own beside the stage: all of the bar where it sticks, else what the bar says over itself. Where the panel is in the page's flow, only what a press of the dimmed Next says (#382, D-3793).

#### Detail of --cbuild-maple

- **@since 1.5.0** (the options audit's L3, D-601).
- The deck's maple where nothing covers it: the flat board's top before a grip, and in the 3D view the deck's top without a grip and the ground under its graphic; **@since 1.9.0** also the ground under the shopper's graphic where it takes a deck's photo's place (D-2250).
- Set it where the builder can read it, on `.cbuild` or above, as the other properties.
- The 3D view reads it once as it opens, as an opaque colour; a translucent one, or one the browser can't read, draws the usual.
- A deck's edge stays in its plies.

#### Detail of --cbuild-dim

- **@since 1.7.0** (S6-13, D-1291).
- The opacity of what can't be used now: a dimmed Next, a sold-out size, the board while a pick's picture is on its way.
- **@since 1.9.0** also a sold-out part's photo and a radio that can't be picked, which kept their own 0.5 (COH-D-7, D-2352).
- The total while the server answers turns the muted colour instead, which keeps its contrast (D-2418)

From 0.7.0 the builder sets these on the board and its layers, for a theme's rules to read; a theme does not set them (D-195):

| Property | Since | What it holds |
| --- | --- | --- |
| `--cbuild-board-ratio` | 0.7.0 | On `.cbuild-board`: the board's width over its height, as `aspect-ratio` takes it |
| `--cbuild-layer-x` | 0.7.0 | On `.cbuild-board__layer`: its left edge, as a share of the board's width |
| `--cbuild-layer-y` | 0.7.0 | Its top edge, as a share of the board's height, the nose at the top |
| `--cbuild-layer-width` | 0.7.0 | Its width, as a share of the board's |
| `--cbuild-layer-height` | 0.7.0 | Its height, as a share of the board's |
| `--cbuild-bar-size` | 1.0.0 | On the page's root, with JavaScript: the bar's height while it sticks over the page, which the page's scroll padding reads so focus stays clear of it (D-272). [Detail](#detail-of---cbuild-bar-size) |
| `--cbuild-start-words` | 1.7.0 | On "Build a complete with this deck" (`.cbuild-start__link`), with JavaScript: the words it takes where the theme's own do not read on its fill (#149, D-416). Set from 1.3.0, listed from 1.7.0, when its script came under the API's scan (L1-15) |
| `--cbuild-start-ink` | 1.7.0 | On the same button: the colour of the outline it takes where the theme draws it as Add to cart's twin (#149, D-416). Set from 1.3.0, listed from 1.7.0 |
| `--cbuild-room-more` | 1.10.0 | **@since 1.10.0** (D-2781). On a step's lists (`.cbuild-cards`): the longest change a card can say, as a CSS string, which a card keeps unseen from a pick's press to the next so a late answer moves nothing (#228, D-2616) |
| `--cbuild-room-less` | 1.10.0 | **@since 1.10.0** (D-2781). The same for a change down |
| `--cbuild-room-down` | 1.10.0 | **@since 1.10.0** (D-2781). The longest swap for less the picked card can be offered, kept on its own row |
| `--cbuild-room-up` | 1.10.0 | **@since 1.10.0** (D-2781). The longest step up, on the row under it |

From 1.1.0 the builder's motion (spec: Milestone 11; D-256, D-305). Each moment moves `transform` and `opacity` alone, and is cut short by the shopper's next press or pick:

| Moment | How | Time | Its name |
| --- | --- | --- | --- |
| Deck picked, trucks, wheels, a part swapped, grip, Show the top, Add to cart | The Web Animations API, on the board's own layers | 280, 240 (60 apart), 220 (40 apart), 200, 300, 400, 400 ms | The `Animation`'s `id`: `cbuild-deck`, `cbuild-trucks`, `cbuild-wheels`, `cbuild-swapped`, `cbuild-grip`, `cbuild-turn`, `cbuild-cart` |
| A part removed | The stage's other photos slide into their places | 180 ms | `cbuild-removed` |
| A part new to the board, from 1.3.0 | Its area of the board is outlined, then the outline fades; under reduced motion it shows and fades (#138, D-413) | 600 ms | `cbuild-outline` |
| Price changes | The bar's total counts between amounts written from the route's `currency`, `aria-hidden`, and ends on the server's string; the estimate fades in | 300 ms | `cbuild-total` (the estimate) |
| Next step | The page's view transition: the panel (`view-transition-name: cbuild-panel`) slides 16 px the way the shopper goes, and the rail's current step (`cbuild-marker`) follows | 200 ms | `cbuild-panel-in`, `cbuild-panel-out` |

Where the shopper asks for reduced motion, or the kit's Motion is subtle (the root then has `cbuild--subtle`), each is a fade of opacity alone in 150 ms or less, and the total changes at once. While a step crosses over, the page's root has `cbuild-calm` where it only fades and `cbuild-back` going back.
A theme's own animations on these elements are left alone, but one on `transform` would fight the moments.

On a phone the bar sits above any bar the theme fixes to the foot of the screen: with JavaScript the builder measures it and sets `--cbuild-bar-offset` on the page's root, which the bar's place and the page's scroll padding read. A theme may set it itself.
Where an ancestor of the builder has `overflow: hidden`, which would keep the bar from sticking, the builder gives it `overflow: clip` in its place, and a plain block `display: flow-root` (D-163).

### DOM events

The builder sends five events on its own element (`.cbuild`), with JavaScript only. Each bubbles, so a listener on the document hears every builder on the page. `cbuild:pick`, `cbuild:added`, `cbuild:3d-failed` and `cbuild:ar` are for a shop's own analytics, under the shop's own consent; `cbuild:rendered` tells another plugin the builder has drawn a view.
The plugin sends nothing anywhere itself, and each carries IDs and keys alone, never a name, a price or anything of the shopper. A listener cannot change what the builder does.

| Event | Since | `detail` | When |
| --- | --- | --- | --- |
| `cbuild:pick` | 0.6.0 | `{ kit: number, slot: string, part: number }`: the kit product's ID, the slot's key, and the part's ID, `0` for a slot left empty by choice. | The shopper picks a part, at once, before the state route answers. A pick the route then refuses is still sent. |
| `cbuild:added` | 0.6.0 | `{ kit: number, picks: { [slot: string]: number }, assembly: boolean }`: the kit's ID, the build's parts by slot, and whether it is assembled. | The Store API has added the build to the cart. An add that falls back to WooCommerce's own handler loads the page, and sends nothing. |
| `cbuild:rendered` | 1.2.0 | `{ kit: number, step: string }`: the kit's ID. | Once when the builder is hydrated, as it sets `data-ready`. [Detail](#detail-of-cbuildrendered) |
| `cbuild:3d-failed` | 1.4.0 | `{ kit: number, reason: string }`: the kit's ID, and why. | The 3D view could not be shown, or stopped, and the board is back with its message. [Detail](#detail-of-cbuild3d-failed) |
| `cbuild:ar` | 1.6.0 | `{ kit: number, mode: string, outcome: string }`: the kit's ID; `quick-look` or `webxr`; and `opened` or `failed`. | See it at real size handed the board to Quick Look or started its session (`opened`), or AR failed on the device: its script did not load, its model could not be made, or the session was refused (`failed`). [Detail](#detail-of-cbuildar) |

#### Detail of cbuild:rendered

**`detail`.**

- `{ kit: number, step: string }`: the kit's ID, and the step shown as the build link's `cbuild[step]` names it, a slot's key or `review`.
- On the change panel, the step it opened over.

**When.**

- Once when the builder is hydrated, as it sets `data-ready`, and then once per answer of the state route it draws, in the task that draws the view, once it is drawn and before the browser lays it out, so an element a listener adds is laid out with the answer and moves nothing (from 1.4.0, F39, D-517;
  in 1.2.0 and 1.3.0, a frame later): a pick's, a step's, a search's, a filter's.
- Never for a pick or a key before its answer, nor for an answer dropped because a later move overtook it.
- Not for a turn of the board (Underside or Top) or a fold opened, which change the page without an answer.
- Another plugin's script listens for it in place of watching the builder's attributes (#143, D-376).

#### Detail of cbuild:3d-failed

**`detail`.**

`{ kit: number, reason: string }`: the kit's ID, and why: `load` (the 3D view's script did not load), `webgl` (the browser draws no WebGL 2), `lost` (its WebGL context was lost) or `error` (anything else thrown while it drew). From 1.14.0 a failure after the browser has made the WebGL 2 renderer is `error`, not `webgl`, as the browser does draw WebGL 2 (the 1.14.0 rotation's ROT-F-603).

**When.**

- The 3D view could not be shown, or stopped, and the board is back with its message.
- Once a failure; a view opened again that fails again sends it again.
- The reason is also warned in the browser's console, with what failed (`@since 1.4.0`, F8, D-481).

#### Detail of cbuild:ar

- See it at real size handed the board to Quick Look or started its session (`opened`), or AR failed on the device: its script did not load, its model could not be made, or the session was refused (`failed`).
- Once each.
- A failure of the 3D view itself sends `cbuild:3d-failed` alone.
- No reason, pose or device is sent (`@since 1.6.0`, D-911).

**The hydrated marker.** From 1.2.0 (`@since 1.2.0`, #143, D-376), `data-ready` on `.cbuild` says the builder has hydrated. It is set once, in the same callback that sends the first `cbuild:rendered`, just before it, and never removed. An event is not replayed for a listener added later, so a script that may load after hydration does both:

- **First,** checks for `.cbuild[data-ready]`. Where it is set, the builder is live and its first view is drawn; act on it now.
- **Then** listens for `cbuild:rendered` for every redraw after that.

The builder also sends WooCommerce's own `wc-blocks_added_to_cart` on `document.body` after an add, on which the Mini-Cart reads the cart again (D-155). It is WooCommerce's event, not part of this plugin's API.

## Milestone 8: orders and after (0.8.0)

### The state route and the price ability

| Item | Since | What changed |
| --- | --- | --- |
| `total.estimate` in `schema/state.json` and in `creative-skateboard-builder/price-build`'s output | 0.8.0 | What a complete board would cost with each slot's recommendation in it, priced as `total` is (assembly, build discount, the shop's decimals), while a recommendation fills a slot and every slot the kit requires has a part; otherwise null. |
| `options[].board` in `schema/state.json` | 1.1.0 | On the deck step, the board each deck the step lists, sold out or not, would draw alone, as the schema's `option` definition gives it: `width` and `height` in the picture's units, and `layers`. [Detail](#detail-of-optionsboard-in-schemastatejson) |
| `picture.top` in `schema/state.json` | 0.8.0 | The board seen from the top (#46), as a list of layers shaped as `picture.layers`' are (the schema's `layer` definition), in the same units and places: from the bottom, the wheels, the deck. [Detail](#detail-of-picturetop-in-schemastatejson) |
| `picture.layers` | 0.8.0 | The underside no longer holds the grip's 1 in strip: the grip is drawn on the top. Nothing else changes, and the composed pictures stay the underside. |
| `total`, `steps[].recommended` and each option's `recommended` | 0.8.0 | Nothing is picked for the shopper (D-213): `total` and its `lines` count the picks alone, where before they also counted the part each later slot started on. [Detail](#detail-of-total-stepsrecommended-and-each-options-recommended) |
| `creative-skateboard-builder/check-build`'s `ready` and `problems` | 0.8.0 | A required slot with no pick is now a problem, `slot_empty`, and the build is not `ready`, where before the part the builder started it on was checked in its place: a build of the deck alone was `ready` in 0.7.0 and is not now (D-213). The ability's description says so. |

#### Detail of options[].board in schema/state.json

- On the deck step, the board each deck the step lists, sold out or not, would draw alone, as the schema's `option` definition gives it: `width` and `height` in the picture's units, and `layers`, the deck's one layer shaped as `picture.layers`' are.
- A page fetches its image before the deck is picked, as the builder does while the pointer rests on its card.
- Null on every other step, and for a deck with no layer image (D-308).

#### Detail of picture.top in schema/state.json

- The board seen from the top (#46), as a list of layers shaped as `picture.layers`' are (the schema's `layer` definition), in the same units and places: from the bottom, the wheels, the deck, the grip, and a bolt head at each of the deck's eight holes.
- From 1.1.0 the grip's layer is its whole sheet, `grip_width` by `grip_length` (9 by 33 in where it gives none), centred on the deck; before, it had the deck's box (F18, D-307).
- The deck's layer image is the top's outline, the grip's is its sheet, cut by that outline, and the hardware's is a bolt head; the trucks are not on it.
- Empty where the deck has no layer image.
- A part drawn on either side has `drawn` true.

#### Detail of total, steps[].recommended and each option's recommended

- Nothing is picked for the shopper (D-213): `total` and its `lines` count the picks alone, where before they also counted the part each later slot started on.
- `recommended` keeps its name and says the part the slot recommends, which is labelled and not picked.
- A caller that read `total` as the recommended board reads `estimate`.

### Saved builds and My builds

| Item | Since | What it is |
| --- | --- | --- |
| My account endpoint `my-builds` | 0.8.0 | My builds: each of the signed-in customer's saved builds with its picture, name, total today and the date it was saved, and Open, Rename and Delete. [Detail](#detail-of-my-account-endpoint-my-builds) |
| `cbuild_saved` | 0.8.0 | The query parameter Open adds: the saved build's UUID. Read only on its owner's page, where Save build then updates that build. Another customer's page, and a visitor's, ignore it; no build link, Copy link or `og:url` carries it. |
| `cbuild_compare` | 1.3.0 | The query parameter on My builds that compares saved builds side by side: `cbuild_compare[]`, a build's UUID each, in the order shown. [Detail](#detail-of-cbuild_compare) |

#### Detail of My account endpoint my-builds

- My builds: each of the signed-in customer's saved builds with its picture, name, total today and the date it was saved, and Open, Rename and Delete.
- Added through WooCommerce's `woocommerce_get_query_vars`, with its menu item before Log out (`woocommerce_account_menu_items`).
- A shop that wants it elsewhere in the menu reorders that filter's answer at a later priority.

#### Detail of cbuild_compare

- The query parameter on My builds that compares saved builds side by side: `cbuild_compare[]`, a build's UUID each, in the order shown.
- The first three of the signed-in customer's own builds among them are compared; another customer's, a UUID asked twice and anything that is no UUID are left out.
- Fewer than two leaves My builds' list, which says to choose two or three.
- A link may carry it, as My builds' own Compare form does, sent by GET (#136, D-411).

Save build, Rename, Delete and, from 0.9.0, Undo (the action `cbuild_restore_build`) are forms posted to My builds with a nonce each, answered on `template_redirect`. Their fields are the builder's own and no part of this API (D-217, D-231).

- **The phone bar's estimate line,** `.cbuild-bar__estimate` (1.0.0, D-230), is the builder's own markup, as the rest of the bar is.
- **From 1.1.0 the footer's Next** carries `aria-disabled="true"` while the step has no pick, and `.cbuild-bar__missing` says what is missing when it is pressed (#100, D-310); both are the builder's own markup too.
- **There is no REST route** for saved builds.

### Styling the board's top

The picture draws the board's top (#46) beside its underside, as `.cbuild-board.cbuild-board--top`, and shows one side at a time: the picture has `cbuild-picture--top` while the top is shown (the phone bar's link and its `cbuild-bar__picture--top` are gone from 1.7.0, D-1141), and `--turning` while the board turns over (with JavaScript, never on load).

Each of the top's layers is a `span.cbuild-board__layer` placed by the four `--cbuild-layer-*` properties above, and the builder sets these on it for the stylesheet to paint; a theme does not set them:

| Property | Since | What it holds |
| --- | --- | --- |
| `--cbuild-image` | 0.8.0 | On each of the top's layers but the deck's: the part's layer image, as a `url()`. The grip's sheet is drawn once at its size, given below (a 1-inch swatch from 1.0.x is repeated along the deck), the others fitted into their box |
| `--cbuild-grip-size` | 1.1.0 | On the top's grip layer, where its image is a whole sheet: the sheet's size against the deck's box, across then along, as a `background-size` (`112.5% 103.125%`: a 9 by 33 in sheet on an 8 by 32 in deck). The grip layer has the deck's box and outline; a 1-inch swatch has none (F18, D-307) |
| `--cbuild-mask` | 0.8.0 | On the top's deck and grip layers: the deck's layer image, as a `url()`, whose transparency is their outline (`mask-image`). A layer image served from another origin needs `Access-Control-Allow-Origin` for the browser to use it as a mask |

The buttons by the board, `.cbuild-picture__turn .cbuild-button`, have `aria-pressed` true while the top is shown. From 1.2.0 there are two, Underside and Top, in `.cbuild-picture__sides`, and each has `aria-pressed` true while its own side is shown (#128, D-369).

### Styling the 3D view

From 1.4.0, where a kit's View in 3D is on, the picture holds the 3D view (#139, D-495): `.cbuild-3d`, hidden until the build has a deck.
A theme styles it by these classes, and the state route's view says whether it is offered, as `view.three`: `shown` (the kit's View in 3D), `tricks` (shown, and the kit's Trick buttons on) and `canvas` (the canvas's classes) (`@since 1.4.0`), and `opens`, the place it opens on, and `first`, whether the board opens in 3D (`@since 1.5.0`, D-660, D-690).

| Class | Since | What it is |
| --- | --- | --- |
| `cbuild-3d` | 1.4.0 | The 3D view's root, in the picture where the kit's View in 3D is on: View in 3D, the open view and the message where it can't be drawn. Hidden until the build has a deck |
| `cbuild-picture--3d` | 1.4.0 | On the picture's root (`cbuild-picture`) while the 3D view is open, when the board and the parts' photos are not drawn |
| `cbuild-3d__open` | 1.4.0 | View in 3D, with `aria-pressed` true while the view is open |
| `cbuild-picture--first` | 1.5.0 | On the picture's root where the board opens in 3D, the kit's Board view the 3D view (#156, D-690). Wherever the script runs, the picture is laid out for the 3D view from the first paint, the board drawn in `.cbuild-3d__frame`'s place and the camera's rows unseen until the view opens, so nothing moves as it does. There is no `.cbuild-3d__open` |
| `cbuild-picture--flat` | 1.5.0 | On the picture's root, beside `cbuild-picture--first`, once the view can't be shown: the 2D picture's layout, with `.cbuild-3d__failed` and the board's turn (D-690) |
| `cbuild-3d__stage` | 1.4.0 | The open view: the canvas, its notes and the camera's buttons |
| `cbuild-3d__frame` | 1.4.0 | The canvas's box, `position: relative`, painted `--cbuild-3d-ground`, and a plugin's place for a veil over the view, as `.cbuild__stage` is over the board. [Detail](#detail-of-cbuild-3d__frame) |
| `cbuild-3d__canvas` | 1.4.0 | The canvas, with the classes `cbuild_part_classes` gives the deck picked after its own, as the board's layers have them. **@since 1.5.0** also the grip's and the wheels', since the view draws their images too, each class once (F45, D-584). They stay through every redraw and part change |
| `cbuild-3d__places` | 1.4.0 | The camera's buttons: Reset view, Top, Underside, Side (#171) and Close up. **@since 1.8.0** only the view buttons the kit leaves on, Reset view always first (D-1859, D-1951) |
| `cbuild-3d__tricks` | 1.4.0 | The trick buttons, where `view.three.tricks` is true: Ollie, Kickflip, Heelflip, Pop shove-it and 360 flip, each with `aria-disabled` true while a trick plays. Hidden with reduced motion and where the root has `cbuild--subtle` (D-502, D-503). **@since 1.8.0** only the tricks the kit leaves on, in the same order (D-1859, D-1951) |
| `cbuild-3d__failed` | 1.4.0 | The message shown where the view can't be drawn, with the board back |
| `cbuild-3d__ar` | 1.6.0 | See it at real size, in the open view where `view.three.ar` is true: its button, its note and, unseen, WebXR's overlay and the QR dialog. It keeps its place, unseen, until the device has said yes and the first model is ready, so nothing moves when the button shows (D-1043) |
| `cbuild-3d__ar-button` | 1.6.0 | See it at real size's button: Quick Look, WebXR's session or, on a desktop with no AR, the QR dialog (D-1046) |
| `cbuild-3d__ar-note` | 1.6.0 | The line under the button: what it opens, that the camera's picture stays on the device, and where the deck shows plain (D-905, D-913) |
| `cbuild-3d__ar-failed` | 1.6.0 | The line shown where the board can't be shown at real size on the device, beside the open view, with the button gone (D-912) |
| `cbuild-3d__ar-overlay` | 1.6.0 | WebXR's overlay over the camera: the instruction, a live region, Turn left, Turn right and Exit. `display: none` on the page; the browser shows it during the session, as `:xr-overlay` (D-906, D-907, D-1070) |
| `cbuild-3d__qr` | 1.6.0 | The `<dialog>` a desktop's button opens: the build's link as a QR code, the link and Copy link, with a status line of its own (D-1046) |

#### Detail of cbuild-3d__frame

- The canvas's box, `position: relative`, painted `--cbuild-3d-ground`, and a plugin's place for a veil over the view, as `.cbuild__stage` is over the board.
- Once the view opens it is never replaced: an element a plugin puts in it stays through a part's change, a step's and the view closed and opened again, and it covers the canvas alone, never the camera's buttons.
- On a tablet and a phone it is 4 by 3; a theme may set its `aspect-ratio` or height

While the view is open the picture has `cbuild-picture--3d`, and the board and the parts' photos are not drawn.

A picture the shopper may reveal, such as one Mature Content blurs, is blurred in the 3D view by these classes, with CSS on `.cbuild-3d__canvas` and a veil in `.cbuild-3d__frame`, so the plugin's own reveal can lift it on the page (D-468).
Answering `cbuild_composed_layer` for `'3d'` with `blurred` or `left_out` bakes the change into the texture the view draws, and nothing on the page can lift it.
**@since 1.6.0** See it at real size hides while the canvas carries any class a plugin gave it, since the model it hands Quick Look would show the part sharp, out of the page's reach; `view.three.veiled` says so (the options audit's N2, D-1045).

### The workshop: the Build box, the assembly ticket and the orders list

The Build box is for users who may edit that order: `StaffSeesGraphic::may()`, the order type's own `edit_post` (`edit_shop_order`) for the order (D-2832). The ticket and the orders list are for users with `edit_shop_orders`. Each reads an order's builds from its lines each time they are shown: each slot as sold from `_cbuild_snapshot`, matched to its line by `_cbuild_id` and `_cbuild_slot`.

| Filter | Since | Arguments | What a plugin answers |
| --- | --- | --- | --- |
| `cbuild_ticket_specs` | 0.8.0 | `string[] $specs`, `string $slot`, `int $kit` | Which specs the assembly ticket shows for a slot's part, as spec keys in the order shown. [Detail](#detail-of-cbuild_ticket_specs) |
| `cbuild_ticket_steps` | 0.8.0 | `string[] $steps`, `array $context` | The steps the ticket lists for a build, each with a tick box. [Detail](#detail-of-cbuild_ticket_steps) |

#### Detail of cbuild_ticket_specs

- Which specs the assembly ticket shows for a slot's part, as spec keys in the order shown.
- By default `deck_width` for the deck, `axle_width` for the trucks (their size), `wheel_diameter` for the wheels, `riser_thickness` for the risers and `bolt_length` for the hardware, and none for any other slot.
- The ticket shows each one the part was sold with, from the snapshot, with its name and unit.
- A key that is not a spec key, or an answer that is no list, shows nothing.

#### Detail of cbuild_ticket_steps

- The steps the ticket lists for a build, each with a tick box.
- By default, for an assembled build: the grip, the trucks (with the risers where it has them), the bearings into the wheels, the wheels onto the trucks, then a last check, each only where the build has those parts; none for a build the shop does not assemble.
- `$context` holds `kit` (the kit product's ID), `order` (the order's ID), `parts` (slot key to part ID) and `assembly` (bool).
- Each step is shown as plain text, tags taken out, an empty one dropped and each said once; the ticket lists the first 20.

Both are asked as the ticket is drawn, in the admin's language, so a step a plugin adds goes through its own text domain.

### The order emails

| Filter | Since | Arguments | What a plugin answers |
| --- | --- | --- | --- |
| `cbuild_email_picture` | 1.5.0 | `bool $show`, `WC_Order $order`, `string $email` | **@since 1.5.0** (the options audit's E1, D-600). Whether an HTML order email shows the build's picture under its kit's line. [Detail](#detail-of-cbuild_email_picture) |

#### Detail of cbuild_email_picture

- **@since 1.5.0** (the options audit's E1, D-600).
- Whether an HTML order email shows the build's picture under its kit's line.
- Default true.
- `$email` is the email's ID, such as `customer_processing_order` or `new_order`, and empty where WooCommerce did not say which.
- Anything but true leaves the picture out; the parts are listed either way, a plain-text email still says the build in words, and the order's own page is not asked.

The names another plugin may meet on the order screens:

| Item | Since | What it is |
| --- | --- | --- |
| The Build box's ID, `cbuild-build` | 0.8.0 | Its meta box, on `wc_get_page_screen_id( 'shop-order' )` with HPOS on or off, in the `normal` context. It is added only to an order with a build, or with a kit's line that has no build behind it. |
| `admin-post.php?action=cbuild_print_tickets` | 0.8.0 | The assembly ticket: a page of its own that prints, one board to a page. [Detail](#detail-of-admin-postphpactioncbuild_print_tickets) |
| `cbuild_print_tickets` | 0.8.0 | The bulk action Print assembly tickets on the orders list, with HPOS on (`woocommerce_page_wc-orders`, and `admin_page_wc-orders` for a user without `edit_others_shop_orders`) or off (`edit-shop_order`). It sends the picked orders to the ticket page. |
| `cbuild_assembly` | 0.8.0 | The Assembly column's key on the same lists, before the total: how many boards of the order the shop assembles, Not assembled, or empty for an order with no build. |

#### Detail of admin-post.phpaction=cbuild_print_tickets

- The assembly ticket: a page of its own that prints, one board to a page.
- It takes `orders` (order IDs separated by commas, the first 100 printed), `more` (how many more the bulk print left out) and `_wpnonce` (a nonce for the action `cbuild_print_tickets`), and refuses with a 403 a user without `edit_shop_orders` or without the nonce.
- It reads orders and changes nothing.

### Privacy tools and orders

| Item | Since | What it is |
| --- | --- | --- |
| Exporter and eraser `creative-skateboard-builder` | 0.8.0 | "Saved builds" in Tools > Export Personal Data and Erase Personal Data: each of the account's saved builds, found by its email address. One page each (D-220). |
| The build under a kit's order line | 0.8.0 | On `woocommerce_order_item_meta_end`: the build's picture, `.cbuild-email-picture`, with a short alt text from 0.9.0, "The build, as drawn", since the parts are listed under it. [Detail](#detail-of-the-build-under-a-kits-order-line) |

#### Detail of The build under a kit's order line

- On `woocommerce_order_item_meta_end`: the build's picture, `.cbuild-email-picture`, with a short alt text from 0.9.0, "The build, as drawn", since the parts are listed under it, on the order's page and in HTML emails; the build in words in plain text.
- Each part's row has the class `cbuild-order-part` (D-221).
- The markup is the plugin's own and may change in any release.

## Milestone 15: the admin (1.5.0)

### The admin screens' scripts and styles

Each admin screen loads its script and styles under handles of the plugin's own, only on that screen, from `admin_enqueue_scripts`. Another plugin may load a script after one (as a dependency) or take one off a screen; the screen still works without its script, as the server draws it. Each name is public from 1.5.0; what the scripts draw is the plugin's own and may change in any release.

| Handle | Since | What it is |
| --- | --- | --- |
| `cbuild-admin-kit` (script) | 1.5.0 | The admin kit, with DataForm and DataViews, `build/admin/kit.js`: one script every screen below shares and depends on, so a browser keeps it from one screen to the next (D-681). It depends on WordPress's own React and `wp-components`, not a copy of them (D-553). |
| `cbuild-admin-kit` (style) | 1.5.0 | The admin kit's stylesheet, `build/admin/kit.css`, shared by every screen below, after `wp-components`, with its right-to-left copy (`rtl` `replace`). |
| `cbuild-admin-settings` | 1.5.0 | WooCommerce > Settings > Builder's script (D-608), on that tab alone. |
| `cbuild-admin-import` | 1.5.0 | WooCommerce > Builder's Import and export script. |
| `cbuild-admin-check` | 1.5.0 | WooCommerce > Builder's Catalogue check script (D-633). |
| `cbuild-admin-spec-tables` | 1.5.0 | WooCommerce > Builder's Spec tables script, the makers' charts (D-641). |
| `cbuild-admin-build-tab` | 1.5.0 | The Build tab's script, on a kit's product screen alone (D-609). It replaces 1.4.0's `cbuild-build-tab` script handle; the tab's style handle keeps that name. |
| `cbuild-part-specs` (script and style) | 1.5.0 | The Part specs panel's script and style, on the product screens, a name it had before 1.5.0 and public from 1.5.0. The script loads the admin kit's form once the panel or a variation is opened (D-621), so a product screen that never opens it loads none of DataForm. |
| `cbuild-builder` | 1.5.0 | WooCommerce > Builder's header and tabs, on each of its tabs and a chart's page, printed inline with no file (D-450), after core's design tokens, `wp-theme`, where WordPress registers them (7.1 on), and alone where it does not (7.0, D-1020). |
| `cbuild-build-tab` (style) | 1.5.0 | The Build tab's style rules, printed inline with no file (D-450). |
| `cbuild-check` | 1.5.0 | The Catalogue check's style rules, printed inline with no file (D-450). |
| `cbuild-import` | 1.5.0 | Import and export's style rules, printed inline with no file (D-450). |
| `cbuild-spec-tables` | 1.5.0 | Spec tables' style rules, printed inline with no file (D-450). |
| `cbuild-overview` | 1.14.0 | **@since 1.14.0.** The Overview's style rules, printed inline with no file, enqueued after `cbuild-builder` (#391, D-4065). |

### Offer in the builder again

The Catalogue check's bulk action on the parts "Kept out on purpose" (Zach, 26 November; D-633). It is a form post on WooCommerce > Builder's Catalogue check (`admin.php?page=cbuild&tab=check`), and works the same with or without the script, whose table presses the server's button.

| Item | Since | What it is |
| --- | --- | --- |
| `cbuild-offer` | 1.5.0 | The id of the form's Offer in the builder again button, which the admin kit's table action presses. |
| `cbuild_action=offer` | 1.5.0 | What the button posts. [Detail](#detail-of-cbuild_actionoffer) |
| `cbuild_parts[]` | 1.5.0 | The parts picked, by ID, a checkbox a row: whole numbers above zero, each once. One press offers the first 100 (`Check\Offer::LIMIT`), and the page says how many more were picked and left for the next press (D-803). |
| `cbuild_check` | 1.5.0 | The form's nonce action (`wp_nonce_field()`'s `_wpnonce`), checked with `check_admin_referer()`. The post is refused without it. |

#### Detail of cbuild_action=offer

- What the button posts.
- The parts picked lose "Not offered in the builder" (`_cbuild_not_offered`), on a variation's product where the box is there, each kit whose slots take them offers them again, the plugin does `cbuild_parts_changed` with each product it changed, so only those are read again, and the check runs again, so the page says how many parts were offered and shows what is left.

**Who may.** The screen and the post need `manage_woocommerce`; a user without it is not answered. Each part is then offered only where the user has `edit_post` on it, a variation by its product, which maps to the product type's own capability; a part the user may not edit is passed over and not counted.

## Milestone 19: your own graphic (1.9.0)

### Uploads

A shopper's own graphic for a deck that takes one (spec: Your own graphic, Uploads (A1)). In 1.9.0 the kit's "Your own graphic" switch was off by default (D-2076); from 1.10.0 a new kit follows the shop's default, which is on, and a kit set up before keeps it off until its Build tab turns it on (D-2495, D-2542).
An upload is taken only for a kit whose switch is on: the upload names its kit, and any other is answered 404 (D-2220).
In 1.9.0, `woocommerce_add_to_cart_validation` (`Cart\GraphicCartHooks`, priority 4) refused a build whose deck showed a placed graphic, in words, and let one through whose editor showed none (D-2156, D-2221); from 1.10.0 the build goes to the cart once the shopper ticks the proof's two confirmations (Proof, approval and the print file, below; D-2505).
A graphic is private: only the visitor or account that uploaded it, and staff with `manage_woocommerce`, may read it, and everyone else is answered 404, as though it were not there.

| Item | Since | What it is |
| --- | --- | --- |
| `cbuild_graphic_limits` (filter) | 1.9.0 | **@since 1.9.0.** `array{types: list<string>, bytes: int, pixels: int, count: int, hourly: int, site: int}`: the MIME types taken (`image/jpeg`, `image/png`), the most bytes a file may have. [Detail](#detail-of-cbuild_graphic_limits-filter) |
| `cbuild/v1/graphics` (`POST`) | 1.9.0 | Uploads one graphic, the multipart field `graphic` (**@since 1.10.0** the builder's script sends it as the shopper chooses the file, with no Upload to press; the plain form keeps its Upload; D-2749). [Detail](#detail-of-cbuildv1graphics-post) |
| `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})` (`GET`, `DELETE`) | 1.9.0 | `GET` answers the image itself, streamed from its file as the answer goes, never held whole in memory (D-2235), with `Content-Length`, `Content-Disposition: inline`. [Detail](#detail-of-cbuildv1graphicsptoken0-9a-f32-get-delete) |
| `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})/placement` (`PUT`) | 1.9.0 | **@since 1.9.0.** The editor's placement (spec: The editor (A2)), with the nonce of `cbuild_graphic` in `X-CBuild-Nonce`. [Detail](#detail-of-cbuildv1graphicsptoken0-9a-f32placement-put) |
| `cbuild/v1/graphics/placement` (`DELETE`) | 1.9.0 | **@since 1.9.0.** Takes the graphic off a kit's deck (`kit`), with the nonce, counted against the state route's rate limit as the editor's plain form's Remove is (D-2275). [Detail](#detail-of-cbuildv1graphicsplacement-delete) |
| `cbuild_to_approve` and `cbuild_takes_graphic` (query parameters) | 1.14.0 | **@since 1.14.0.** `cbuild_to_approve=1` on the Orders list, with HPOS on or off, lists the orders with a shopper's graphic waiting for staff, as the view "Graphics to approve" and the Overview's tile do; `cbuild_takes_graphic=1` on the Products list lists the decks that take a shopper's graphic (#391, D-4070). |
| `cbuild_graphic_said` and `cbuild_graphic_sent` (query parameters) | 1.9.0 | **@since 1.9.0.** The builder's address after the editor's plain form, which works without the script (D-2154, D-2222). [Detail](#detail-of-cbuild_graphic_said-and-cbuild_graphic_sent-query-parameters) |
| `cbuild_graphic` (post type) | 1.9.0 | One graphic's record: private, with no screen, page, archive, search result, sitemap entry or REST route of WordPress's own, every capability `manage_woocommerce`. [Detail](#detail-of-cbuild_graphic-post-type) |
| `_cbuild_graphic` (post meta) | 1.9.0 | On a `cbuild_graphic` post: `array{type: string, width: int, height: int, bytes: int, order: int}`, `order` the order that holds it, 0 where none does. [Detail](#detail-of-_cbuild_graphic-post-meta) |
| `_cbuild_takes_graphic` (product meta) | 1.9.0 | On a deck product: `yes` where its Part spec "Takes your own graphic" is ticked, left out where not (D-2111). Read it through `Support\TakesGraphic::of()`, which takes a variation's from its product. |
| `cbuild_purge_graphics` (scheduled action) | 1.9.0 | Daily, in the group `creative-skateboard-builder-upkeep`, from a day after the first upload: deletes each graphic past its retention, 7 days after its upload where no order holds it. [Detail](#detail-of-cbuild_purge_graphics-scheduled-action) |
| The privacy exporter and eraser `creative-skateboard-builder-graphics` | 1.9.0 | "Uploaded graphics" in Tools > Export Personal Data and Erase Personal Data, by the account's email address. The eraser deletes the graphics no order holds and says how many an order keeps; deleting an account does the same (D-2103). |
| The privacy exporter `creative-skateboard-builder-board-for` | 1.13.0 | **@since 1.13.0.** "Who ordered boards are for" in Tools > Export Personal Data: each kit line of the orders billed to the address that keeps `_cbuild_line_for`, ten orders a page. No eraser: it goes with its order (D-3958). From 1.14.0 no order is given the answer, and it lists those placed on 1.13.0 (#420, D-4124). |
| `wp-content/uploads/creative-skateboard-builder/graphics/` | 1.9.0 | The files, each named by its token in 1.9.0, and from 1.10.0 by its stem, the first 32 hexadecimal digits of the token's HMAC-SHA256 under the site's key. [Detail](#detail-of-wp-contentuploadscreative-skateboard-buildergraphics) |

#### Detail of cbuild_graphic_limits (filter)

- **@since 1.9.0.** `array{types: list<string>, bytes: int, pixels: int, count: int, hourly: int, site: int}`:
  the MIME types taken (`image/jpeg`, `image/png`), the most bytes a file may have, the most pixels its header may claim, how many graphics one shopper keeps (an account, or a visitor's session), how many one address may upload in an hour and how many no order holds the site keeps, after the shop's settings.
- An answer may narrow the types, never add one, and set each limit within its range (bytes up to 50 MB, pixels up to 100 million, count 1 to 20, hourly 1 to 500, site 10 to 10000); a part of the answer that is not a limit keeps the shop's (`Domain\Graphic\UploadLimits::filtered()`).
- The bytes are then held to the host's upload limit, `wp_max_upload_size()` (`UploadLimits::within()`, D-2222).
- Asked each time the limits are read: each upload, each deck step with the editor shown, each refusal put in words and Site Health's `cbuild_graphic_memory`, so keep it quick.

#### Detail of cbuild/v1/graphics (POST)

Since 1.9.0: `cbuild_graphic_bytes`, `cbuild_graphic_full`, `cbuild_graphic_hourly`, `cbuild_graphic_memory_short`, `cbuild_graphic_missing`, `cbuild_graphic_no_session`, `cbuild_graphic_nonce`,
Since 1.9.0: `cbuild_graphic_off`, `cbuild_graphic_pixels`, `cbuild_graphic_saved`, `cbuild_graphic_site_full`, `cbuild_graphic_type`, `cbuild_graphic_unavailable`, `cbuild_graphic_unreadable` (named in the text below).

- Uploads one graphic, the multipart field `graphic` (**@since 1.10.0** the builder's script sends it as the shopper chooses the file, with no Upload to press; the plain form keeps its Upload;
  D-2749), for the kit `kit` (its ID, a required integer of at least 1, as the placement's: none is refused `rest_missing_callback_param` and one that is no ID `rest_invalid_param`, 400, by the argument's schema;
  D-2287), with the nonce of the action `cbuild_graphic` in the header `X-CBuild-Nonce`, through the state route's rate limit and then the graphics' hourly count by address (`graphic_hourly`).
- A kit whose Your own graphic switch is off, a kit a visitor can't see (D-2282), or an ID that is no kit, is answered 404 `cbuild_graphic_off` before anything else is read and no session is started for it (D-2220).
- The file's content is read before anything else (`wp_check_filetype_and_ext()`, then `wp_getimagesize()`), held to the limits from its size and header before it is decoded, and saved again at full size through `wp_get_image_editor()`, so nothing of the file as sent is kept: no metadata, no bytes after the image.
- **@since 1.9.0** a display copy is saved beside it, WebP where the image editor writes it, else the file's own type, no more than 1,600 px on its longest side (D-2297);
  a saved file larger than the shop's byte limit is refused and nothing kept, and an upload that finds the site past `graphic_site_count` once it is recorded is taken back out and refused, so uploads sent together keep none past it (D-2298).
- Answers 201 with `{token, type, width, height, bytes, uploaded, url}`.
- A visitor past the count loses their oldest graphic no order holds, **@since 1.10.0** nor a build they saved or a line of their cart (D-2833), as many as bring them back under it where a sign-in carried more, and is refused `cbuild_graphic_full` where too few are free (D-2745);
  once the site keeps `graphic_site_count` graphics no order holds, an upload that replaces none is refused.
- Refusals: `cbuild_graphic_off` (404), `cbuild_graphic_hourly` (429, with `Retry-After`), `cbuild_graphic_site_full` (503), `cbuild_graphic_missing` (400), `cbuild_graphic_bytes` and `cbuild_graphic_pixels` (413), `cbuild_graphic_memory` (413: under GD, more pixels than the request's memory leaves room for, with the largest size the shop takes;
  D-2238), `cbuild_graphic_memory_short` (503: the same where the memory left holds less than a megapixel, naming no size and asking to try again later or with a smaller image; D-2240), `cbuild_graphic_saved` (413: saved again for print, the file is larger than the byte limit;
  D-2298), `cbuild_graphic_type` (415), `cbuild_graphic_unreadable` (422: the file couldn't be decoded or saved), `cbuild_graphic_unavailable` (503: the site's own failure, no uploads folder or no record kept, and until 1.10.0 no image editor for the type;
  D-2277), **@since 1.10.0** `cbuild_graphic_no_editor` (503, with no `Retry-After`: no image editor of the site saves the type, so the shopper is told the shop can't take the graphic, not to try again; an image plugin's editor that extends WordPress's GD or Imagick editor stands for it;
  #294, D-2730, D-2731), **@since 1.10.0** `cbuild_graphic_space` (507, with no `Retry-After`: the disk would keep less than `graphic_space_margin` after the largest file the shop takes; D-2493, D-2547), `cbuild_graphic_full` (409), `cbuild_graphic_no_session` (400), `cbuild_graphic_nonce` (403) and `cbuild_rate_limited` (429), each with a sentence for the shopper.

#### Detail of cbuild/v1/graphics/(Ptoken[0-9a-f]{32}) (GET, DELETE)

Since 1.9.0: `cbuild_no_graphic` (named in the text below).

- `GET` answers the image itself, streamed from its file as the answer goes, never held whole in memory (D-2235), with `Content-Length`, `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`, `Content-Security-Policy: default-src 'none'; sandbox` and `Cache-Control: private, no-store`, with no header needed, so an image element may load it (D-2104).
- **@since 1.9.0** `size=view` answers the display copy, `image/webp` where it was saved as WebP, or the full file where no copy was kept; the builder's layer, its 3D underside and the editor show that address (D-2297).
- **@since 1.10.0** `nonce=<nonce>` is the nonce for reading that graphic alone (action `cbuild_graphic_read_<token>`, `Rest\GraphicReadNonce::of()`): every address the plugin writes carries it in place of the `wp_rest` nonce in `_wpnonce`, and where the request has the sign-in cookie and WordPress read it as no one's, the read runs as the cookie's user if the nonce is theirs;
  a wrong one reads as no one, 404 (the release audit's SEC-10, D-2876).
- **@since 1.10.0** `order=<ID>` asks on an order's behalf: staff who may edit that order (`edit_shop_order`) are answered the graphic one of its lines holds, as its owner and staff with `manage_woocommerce` are without it (D-2832).
- `DELETE` takes the nonce and deletes it, its owner only and never one an order holds: 204, or 404 `cbuild_no_graphic`.
- **@since 1.10.0** each `GET` is counted against its address's minute, apart from the builder's count: five times `rate_limit` and never fewer than 600 a minute, past which the answer is 429 `cbuild_rate_limited` with `Retry-After`; each `DELETE` is counted against `rate_limit` itself, as an upload is (the whole pass's ALL-O-15, D-2839).

#### Detail of cbuild/v1/graphics/(Ptoken[0-9a-f]{32})/placement (PUT)

- **@since 1.9.0.** The editor's placement (spec: The editor (A2)), with the nonce of `cbuild_graphic` in `X-CBuild-Nonce`.
- Takes `kit` and `deck` (IDs) and either `at`, the placement as four whole numbers `x,y,width,turn` (the graphic's middle across to the right and along to the tail of the deck's middle, and the width it prints at, in micrometres; its clockwise turn in degrees), or `frame`, `fit`, `fill` or `reset`; with neither, `fit`.
- The server keeps the placement on the deck (its middle on the bleed, from 1/4 in wide to four lengths of the deck, one turn;
  **@since 1.11.0** past that, anywhere the placed and turned graphic still covers the bleed, #343, D-3172, D-3181), works out the resolution at print size and the safe area itself, keeps it with the shopper's session under `cbuild_placed_art` and answers the editor's view:
  `{shown, kit, deck, token, src, at, place, pixels, dpi, band, orderable, resolution, edges, safe, bare, spoken, box, image, styles, guides}`, `band` one of `sharp` (200 DPI or more;
  300 until 1.11.0), `soft` (from the shop's floor, `graphic_least_dpi`, to 199; 150 to 299 until 1.11.0) or `low` (under the floor, not orderable;
  under 150 until 1.11.0, D-3171), `edges` the safe area's edges the graphic crosses (`nose`, `tail`, `left`, `right`), `resolution` and `safe` in the shopper's words, from 1.11.0 `bare` the edges of the bleed the graphic leaves blank in words, or empty, and `spoken`, what the editor says aloud once the placement is drawn:
  `resolution`, `safe` and `bare`, those not empty, put together by the server in the shopper's language, where the script joined them with a space (the release audit's U-1, D-3545), `styles` the inline styles the editor's markup takes for its `frame`, `outside`, `bleed`, `art`, `cut`, `safe` and `deck`, and `holes`, a list of `{key, style}` (D-2312).
- Answers 404 `cbuild_no_graphic` for a graphic not the asker's, a deck that is not the kit's deck step's or takes none, and a kit whose switch is off; 403 `cbuild_graphic_nonce`.
- Not counted against the builder's rate limit (D-2151), which a drag would spend in seconds, but against its own: five times it a minute from one address, never fewer than 600 (`Service\PlacementRate`), past which it answers 429 `cbuild_rate_limited` with `Retry-After` (D-2235).
- From 1.15.0 a `frame` sent with an `at` frames from that `at`, where the editor shows the graphic, in place of the placement kept; and `fill` keeps the graphic's middle where it was along each of its own sides while it still covers the bleed, brought back only as far as it must be, where until then it centred it (#423, D-4229).
- From 1.16.0 `fill` leaves a placement that covers the bleed as it is, and grows one that doesn't about its own middle only as far as covering needs, moving it only at the widest; until then it set the narrowest width that covers (#443, D-4290).
- **@since 1.10.0** a graphic placed on a deck where the session kept another lets go of that one as Remove graphic does: it is deleted where no build the shopper saved, line of their cart or order holds it (the release audit's SEC-7, D-2833).

#### Detail of cbuild/v1/graphics/placement (DELETE)

- **@since 1.9.0.** Takes the graphic off a kit's deck (`kit`), with the nonce, counted against the state route's rate limit as the editor's plain form's Remove is (D-2275); the graphic stays uploaded in 1.9.0, and from 1.10.0 is deleted where no build the shopper saved, line of their cart or order holds it (#300, D-2737).
- Answers 204, or `cbuild_rate_limited` (429, with `Retry-After`).

#### Detail of cbuild_graphic_said and cbuild_graphic_sent (query parameters)

- **@since 1.9.0.** The builder's address after the editor's plain form, which works without the script (D-2154, D-2222).
- `cbuild_graphic_said` holds the code of what the upload was refused for, one of the upload's refusals above, `cbuild_graphic_nonce` or `cbuild_rate_limited`, which the editor says in words as `view.graphic.said`; anything else is said as nothing.
- `cbuild_graphic_sent` marks the plain form's own address, so a request PHP emptied for going over `post_max_size` is known to be the form's and answered as a file too large (`Front\OverflowedUpload`).
- Neither is read but by the deck step, and neither is kept (D-2316).

#### Detail of cbuild_graphic (post type)

- One graphic's record: private, with no screen, page, archive, search result, sitemap entry or REST route of WordPress's own, every capability `manage_woocommerce`.
- `post_name` is the token, `post_title` the owner's key (`user:<id>`, or `session:` and the SHA-256 of the visitor's session token, never the token itself), `post_author` the user, `post_date_gmt` the upload time from the Clock (D-2101), `post_parent` the order that holds it, 0 where none does, so the graphics no order holds are counted by an indexed column (D-2220);
  from 1.10.0 the first of the orders that hold it.
- Uninstall deletes them.

#### Detail of _cbuild_graphic (post meta)

- On a `cbuild_graphic` post: `array{type: string, width: int, height: int, bytes: int, order: int}`, `order` the order that holds it, 0 where none does.
- From 1.10.0 also `orders: list<int>`, every order that holds it, and `released: string`, when the last of them let it go, in UTC (`Y-m-d H:i:s`), or empty; `order` is then the first of `orders`, or 0.
- A cancelled, failed or refunded order lets its graphics go, an order that comes back from one holds them again, and staff's refusal lets the refused line's graphic go (D-2507).

#### Detail of cbuild_purge_graphics (scheduled action)

- Daily, in the group `creative-skateboard-builder-upkeep`, from a day after the first upload: deletes each graphic past its retention, 7 days after its upload where no order holds it, 90 days after its order is completed where one does, both settings.
- A graphic whose order is gone counts as one no order holds.
- From 1.10.0, one that orders let go is kept 7 days from then, if that is later than its upload, and one several orders hold is kept while any of them is not completed, then 90 days after the last of them was (D-2507).
- It reads 200 at a time and deletes as it reads; a run that has read ten batches queues the action again, distinct, with one argument, how many graphics it kept, the oldest first, and that run goes on from there (D-2223).

#### Detail of wp-content/uploads/creative-skateboard-builder/graphics/

- The files, each named by its token in 1.9.0, and from 1.10.0 by its stem, the first 32 hexadecimal digits of the token's HMAC-SHA256 under the site's key, so the token in a graphic's address names no file (D-2700); a graphic uploaded before 1.10.0 keeps its token's name until an order takes it (D-2707).
- With an `index.php`, an `.htaccess` that denies every request (Apache 2.2 and 2.4) and a `web.config` that does the same on IIS.
- On nginx the folder is unlisted and the names are 128 random bits (D-2102).
- Uninstall deletes it.

## Milestone 20: the proof and the print file (1.10.0)

### Proof, approval and the print file

A build with the shopper's own graphic shows its proof at the review, and goes to the cart only once the shopper ticks both confirmations: the proof checked, and the graphic theirs or theirs to print, and from 1.11.0 a third in the soft band, that it may print a little soft (#323, D-3171, D-3182) (spec: Proof, rights, approval and the print file (A3); D-2202 to D-2207).
The deck's own cart line and order line carry the graphic. Nothing prints until staff approve it on the order; a refusal refunds the deck's line. The printing settings are under Settings keys above.

| Item | Since | What it is |
| --- | --- | --- |
| `view.proof` (state route) | 1.10.0 | **@since 1.10.0.** **Private, the builder's own, not for other plugins: it may change in any release (D-2883).** The proof at the review: `shown`. [Detail](#detail-of-viewproof-state-route) |
| `cbuild[proof]`, `cbuild[rights]` (adding a build) | 1.10.0 | **@since 1.10.0.** The two confirmations, with the build's `cbuild`: `true` in the Store API's `cart/add-item` (`"cbuild": {"picks": …, "proof": true, "rights": true}`), `1` in the plain form. [Detail](#detail-of-cbuildproof-cbuildrights-adding-a-build) |
| `cbuild[alone]` (adding a deck alone) | 1.13.0 | **@since 1.13.0.** The kit whose graphic a deck added on its own carries, with the confirmations: `"cbuild": {"alone": <kit>, "proof": true, "rights": true}` in the Store API's `cart/add-item` with the deck's `id`, `cbuild[alone]=<kit>` and `1` for each in the plain form. [Detail](#detail-of-cbuildalone-adding-a-deck-alone) |
| `cbuild_graphic` (cart item key) | 1.10.0 | **@since 1.10.0.** On the deck's line alone: `array{token: string, kit: int, deck: int, at: string, dpi: int, width: int, length: int, holes: list<array{int, int}>}`, the graphic's token, the kit. [Detail](#detail-of-cbuild_graphic-cart-item-key) |
| `_cbuild_graphic_line` (order item key) | 1.10.0 | **@since 1.10.0.** On the deck's order line: the cart line's `cbuild_graphic` as it was sold. The order holds the graphic from then on, so its retention counts from the order's completion, until the order is cancelled, failed or refunded or the line is refused (D-2507). |
| `_cbuild_graphic_review` (order item key) | 1.10.0 | **@since 1.10.0.** Staff's review: `array{state: string, reason: string, by: int, at: string, refunded: bool, by_hand: bool}`, `state` one of `pending`, `approved` or `refused`. [Detail](#detail-of-_cbuild_graphic_review-order-item-key) |
| `_cbuild_graphic_print` (order item key) | 1.10.0 | **@since 1.10.0.** The print file's name once it is made, `<stem>.print.<item>.png` or `<stem>.print.<item>.jpg`. [Detail](#detail-of-_cbuild_graphic_print-order-item-key) |
| `_cbuild_graphic_lead_days` (order item key) | 1.11.0 | **@since 1.11.0.** On the deck's order line that keeps `_cbuild_graphic_line`: the calendar days the shopper's own graphic adds to the order, not business days as the kit's `lead_days` is (D-3502). [Detail](#detail-of-_cbuild_graphic_lead_days-order-item-key) |
| `_cbuild_graphic_paid_back` (order item key) | 1.11.0 | **@since 1.11.0.** On the deck's order line that keeps `_cbuild_graphic_line`, once a refused graphic the payment method couldn't refund is paid back by hand and marked so: `{by, at}`. [Detail](#detail-of-_cbuild_graphic_paid_back-order-item-key) |
| `cbuild_graphic_approved` (action) | 1.10.0 | **@since 1.10.0.** `( int $order, int $item )`: the graphic on the order's deck line `$item` was approved. [Detail](#detail-of-cbuild_graphic_approved-action) |
| `cbuild_graphic_refused` (action) | 1.10.0 | **@since 1.10.0.** `( int $order, int $item, string $reason )`: staff refused the graphic for `$reason`, one of the shop's reasons as kept: the shop's own words, or the plugin's own in English. [Detail](#detail-of-cbuild_graphic_refused-action) |
| `cbuild_graphic_reason` (filter) | 1.10.0 | **@since 1.10.0.** `( string $told, string $kept )`: a reason a graphic was refused for, as its reader is told it. [Detail](#detail-of-cbuild_graphic_reason-filter) |
| `cbuild_graphic_approved`, `cbuild_graphic_refused`, `cbuild_graphic_waiting` (WooCommerce emails) | 1.10.0 | **@since 1.10.0.** The graphic's three `WC_Email`s, at WooCommerce > Settings > Emails, each on by default and on or off, with its subject, heading, closing words and type. [Detail](#detail-of-cbuild_graphic_approved-cbuild_graphic_refused-cbuild_graphic_waiting-woocommerce-emails) |
| `cbuild_graphic_approved_notification`, `cbuild_graphic_refused_notification` (actions listened to) | 1.10.0 | **@since 1.10.0.** WooCommerce fires each, with the same arguments, when its mailer hears `cbuild_graphic_approved` or `cbuild_graphic_refused`. [Detail](#detail-of-cbuild_graphic_approved_notification-cbuild_graphic_refused_notification-actions-listened-to) |
| `_cbuild_graphic_waiting_sent` (order meta) | 1.10.0 | **@since 1.10.0.** `'1'` once "Graphic waiting for approval" has gone for the order, so it goes once. |
| `_cbuild_graphic_to_approve` (order meta) | 1.14.0 | **@since 1.14.0.** `'1'` while one of the order's deck lines has a graphic waiting for staff's review (D-4070). [Detail](#detail-of-_cbuild_graphic_to_approve-order-meta) |
| `creative-skateboard-builder/emails/graphic.php`, `creative-skateboard-builder/emails/plain/graphic.php` (theme templates) | 1.10.0 | **@since 1.10.0.** A theme's own copies of the emails' HTML and plain templates, found as WooCommerce finds its own. [Detail](#detail-of-creative-skateboard-builderemailsgraphicphp-creative-skateboard-builderemailsplaingraphicphp-theme-templates) |
| `cbuild_make_print_file` (scheduled action) | 1.10.0 | **@since 1.10.0.** `( int $order, int $item )`, in a group of its own, `creative-skateboard-builder-print` (D-2835), queued once by an approval or by "Make the print file again". [Detail](#detail-of-cbuild_make_print_file-scheduled-action) |
| `cbuild_requeue_print_files` (scheduled action) | 1.10.0 | **@since 1.10.0.** `( int $from )`, in the print files' group, queued once by each activation where any graphic is kept: walks the graphics from the `$from`th, 2,000 a run. [Detail](#detail-of-cbuild_requeue_print_files-scheduled-action) |
| `cbuild_graphic_review`, `cbuild_graphic_print` (admin-post actions) | 1.10.0 | The order screen's Your own graphic box: a decision (`decision` `approve`, `refuse` with `reason`, the key of one of the shop's reasons, `ReviewWords::key()`, `again`. [Detail](#detail-of-cbuild_graphic_review-cbuild_graphic_print-admin-post-actions) |

#### Detail of view.proof (state route)

- **@since 1.10.0.** **Private, the builder's own, not for other plugins: it may change in any release (D-2883).** The proof at the review: `shown`, where a graphic is placed on the build's deck and the step is the review; `white`, the setting `graphic_white`; `src`, `styles`, `resolution` and `band`, as `view.graphic.art` has them;
  `prints`, `hasLead`, `lead` and `returns`, in the shopper's words; `fields`, the two confirmations' field names, `cbuild[proof]` and `cbuild[rights]`, and from 1.11.0 `cbuild[soft]`; from 1.11.0 `soft`, whether the graphic is in the soft band, so the third box is shown and required (#323);
  from 1.16.0 the one box posts `fields.proof`, with `fields.soft` beside it in the soft band, whose sentence `soft` chooses, and `fields.rights` is drawn no more (#442, D-4270); `change`, the deck step's address, the review's Change artwork link; `asked`, where this request's plain form add was refused for the box, why, as the review's error summary says it, else empty (D-4271);
  from 1.11.0 `refused`, why the cart will refuse it as placed, under the shop's floor, which the review's error summary says and which holds Add to cart (`view.review.addable` false; D-3300), or empty.
- The same fields empty where `shown` is false.

#### Detail of cbuild[proof], cbuild[rights] (adding a build)

Since 1.10.0: `cbuild_graphic_not_on_deck` (named in the text below).

- **@since 1.10.0.** The two confirmations, with the build's `cbuild`: `true` in the Store API's `cart/add-item` (`"cbuild": {"picks": …, "proof": true, "rights": true}`), `1` in the plain form.
- A build whose kit holds a placed graphic is refused without both: `cbuild_graphic_unconfirmed` (400, or a notice in the plain form); `cbuild_graphic_not_on_deck` (409) where the deck added is not the one the graphic is placed on, or takes none;
  `cbuild_graphic_too_soft` (400) where its resolution at print size is under 150 DPI, from 1.11.0 under the shop's floor, `graphic_least_dpi`.
- **@since 1.11.0** a graphic in the soft band, from the floor to 199 DPI, also needs `cbuild[soft]` (`"soft": true`), that it may print a little soft and is wanted printed as it is; without it the answer is `cbuild_graphic_unconfirmed`.
- **From 1.16.0** the builder sends one box, `cbuild[proof]`, which stands for the proof checked and the graphic the shopper's to print, with `cbuild[soft]` beside it in the soft band (#442, D-4270). `cbuild[rights]` is read only where it is sent: absent, `proof` answers for it; sent, as sent, so `"proof": true, "rights": true` adds as before and `"rights": false` is refused.
- A sharp graphic needs no third, and one sent is not read (#323, D-3171, D-3182).
- Each with a sentence for the shopper.
- `cbuild_graphic_not_on_deck` is also what the cart and checkout answer for a deck's line whose graphic is gone since it was carted (D-2684): a notice from `woocommerce_check_cart_items`, and the same 409 from the Store API through `woocommerce_store_api_validate_cart_item`.
- One status a code, wherever the Store API answers it, from `Cart\GraphicRefusalStatus` (D-3024): 409 where the request is whole and the shop no longer holds what it asks for, so the shopper places the graphic again and sends it again; 400 where what was sent can't be taken as it is.

#### Detail of cbuild[alone] (adding a deck alone)

- **@since 1.13.0** (#374, D-3810). A deck that takes the shopper's own graphic goes to the cart on its own only with the graphic placed on it for a kit that offers one, named by `alone`.
  The same rule and the same refusals as a build's deck (`cbuild[proof]`, `cbuild[rights]`, and `cbuild[soft]` in the soft band). With no graphic placed for that kit, the deck is refused as artwork required (D-3808).
- Its line is one deck, whatever quantity is asked, and carries `cbuild_graphic` as a build's deck line does. A build added later with the same graphic on its deck takes that line out, so the cart never holds the graphic printed twice.
- In the plain form the confirmations count only from the shop's own pages, as a build's do (D-2838).

#### Detail of cbuild_graphic (cart item key)

- **@since 1.10.0.** On the deck's line alone:
  `array{token: string, kit: int, deck: int, at: string, dpi: int, width: int, length: int, holes: list<array{int, int}>}`, the graphic's token, the kit, the deck (its product or variation ID), the placement as `x,y,width,turn`, the resolution at print size, the deck's width and length in micrometres, and its truck holes as sold,
  each across and along from the deck's middle in micrometres, 16 at most, which staff's proof draws (D-2827), all the server's.
- The line shows "Your own graphic" with the returns notice.
- Read it; never write it.

#### Detail of _cbuild_graphic_review (order item key)

- **@since 1.10.0.** Staff's review:
  `array{state: string, reason: string, by: int, at: string, refunded: bool, by_hand: bool}`, `state` one of `pending`, `approved` or `refused`, `reason` the refusal's reason (empty otherwise), `by` the user who decided and `at` when, in UTC as `Y-m-d H:i:s` (both 0 and empty while pending), `refunded` false where a refusal refunded nothing as the order wasn't paid (D-2692),
  and `by_hand` true where the payment method can't send a refusal's refund, so staff pay the shopper back (D-2826).
- **@since 1.11.0** a refusal by hand records no refund when it is taken: the refund is recorded when staff mark the line paid back, and the line's paid-back key, below, says when (D-3252).
- Until 1.11.0 it was recorded at the refusal.

#### Detail of _cbuild_graphic_print (order item key)

- **@since 1.10.0.** The print file's name once it is made, `<stem>.print.<item>.png` or `<stem>.print.<item>.jpg`, in the graphics folder beside the graphic (`wp-content/uploads/creative-skateboard-builder/graphics/`, which answers no request):
  `<stem>` the graphic's stored name, the token's HMAC under the site's key and not the token (D-2700), and `<item>` the line's ID, so each line holding a graphic has its own (D-2685);
  none before.
- It goes with the graphic when the graphic is deleted.

#### Detail of _cbuild_graphic_lead_days (order item key)

- **@since 1.11.0.** On the deck's order line that keeps `_cbuild_graphic_line`:
  the calendar days the shopper's own graphic adds to the order, not business days as the kit's `lead_days` is (D-3502), as the checkout promised them, the shop's `graphic_lead_days` when the order was placed, a whole number from 0 to 120, which WooCommerce reads back as a numeric string (read it with `(int)`).
- A later change of the setting leaves it as it was.
- Kept for a plugin that dates the order after checkout, such as an order-received page's delivery date: add it to the order's own lead time where it is over 0, from the order's lines that keep it, the largest where more than one does.
- An order placed before 1.11.0 has none: read the setting there, or give no date (#344, D-3250).

#### Detail of _cbuild_graphic_paid_back (order item key)

- **@since 1.11.0.** On the deck's order line that keeps `_cbuild_graphic_line`, once a refused graphic the payment method couldn't refund is paid back by hand and marked so: `{by, at}`, the user who marked it (0 where a refund was recorded with no one signed in) and when, in UTC as `Y-m-d H:i:s`.
- Written when staff press Mark as paid back in the Your own graphic box, which records WooCommerce's refund for the deck's line then (never sent through the payment method), or when a refund made another way, such as the order screen's Refund, leaves nothing of that line to refund.
- Read only; a line without it that is refused by hand is still owed (#330, #331, D-3252).

#### Detail of _cbuild_graphic_to_approve (order meta)

- **@since 1.14.0.** `'1'` while one of the order's deck lines has a graphic waiting for staff's review; deleted once none does.
- Written by checkout, by each review, and by the `to_approve_1` migration, which marks the orders placed before 1.14.0 (D-4070).
- Read by the Overview's count and the Orders list's **Graphics to approve** view, `cbuild_to_approve`.

#### Detail of cbuild_graphic_approved (action)

- **@since 1.10.0.** `( int $order, int $item )`: the graphic on the order's deck line `$item` was approved.
- Fires after the review is kept, the print file queued and the decision noted on the order for staff.
- `Service\GraphicApproval` fires it for every caller, the order screen's box and any other, through `Port\ReviewTold` (the release audit's P-9, D-2837).
- WooCommerce's mailer hears it, and its "Graphic approved" email tells the shopper (D-2510).

#### Detail of cbuild_graphic_refused (action)

- **@since 1.10.0.** `( int $order, int $item, string $reason )`: staff refused the graphic for `$reason`, one of the shop's reasons as kept: the shop's own words, or the plugin's own in English, which `ReviewWords::told()` puts in a reader's language (D-2694).
- Where the order was paid, the deck's line was refunded with its tax through the payment's gateway where it refunds this order.
- **@since 1.11.0** where the gateway can't, no refund is recorded when this fires: the line is owed by hand, and its refund is recorded when staff mark it paid back, `_cbuild_graphic_paid_back` (D-3252); until 1.11.0 it was recorded here, as by hand.
- Where the order wasn't paid, nothing was refunded, and the line's review keeps `refunded` false (D-2692).
- Until 1.11.0 items were not restocked; from 1.11.0 every refusal puts back in stock what the order took for the deck's line, through WooCommerce's `wc_restock_refunded_items()`, with its note, before this fires (#345, D-3251).
- A line WooCommerce does not refund stays waiting, and this does not fire.
- It fires after the decision is noted on the order for staff; WooCommerce's mailer hears it, and its "Graphic refused" email tells the shopper (D-2510).
- Fired by `Service\GraphicApproval` for every caller, as the approval's (D-2837).

#### Detail of cbuild_graphic_reason (filter)

- **@since 1.10.0.** `( string $told, string $kept )`: a reason a graphic was refused for, as its reader is told it.
- `$told` is the reason in the reader's language, the plugin's own translated and the shop's own as the shop wrote it at WooCommerce > Settings > Builder; `$kept` is the reason as kept on the order's line, the shop's own words or the plugin's own in English, as `cbuild_graphic_refused` passes it.
- It is asked wherever a reason is read: the reasons staff choose from on the order screen, in their language, and the Graphic refused email, which the shopper reads, and the order's note, which only staff read, in the order's.
- A shop that writes its reasons in one language and sells in more answers each in the reader's.
- The answer is shown as plain text: tags are stripped, and one that is not a string, or has no words, keeps `$told`.
- What is kept on the line, and what the form sends, a key of the reason as kept, never change (the 1.10.0 audit's UX-5, D-2926).

#### Detail of cbuild_graphic_approved, cbuild_graphic_refused, cbuild_graphic_waiting (WooCommerce emails)

- **@since 1.10.0.** The graphic's three `WC_Email`s, at WooCommerce > Settings > Emails, each on by default and on or off, with its subject, heading, closing words and type: "Graphic approved" and "Graphic refused" to the shopper, on the two actions above, which join `woocommerce_email_actions`;
  "Graphic waiting for approval" to the shop's recipients (the site's admin address by default), once, when an order whose lines carry a graphic goes to processing, completed or on hold from waiting for payment, failed or cancelled, as WooCommerce's New order does.
- Each in WooCommerce's header and footer with the order's details.
- WooCommerce's block email editor does not list them: they keep its classic templates (D-2510).
- From 1.13.0 each is in the mailer's list under its ID, so its screen at WooCommerce > Settings > Emails opens with its fields (#385, D-3843).

#### Detail of cbuild_graphic_approved_notification, cbuild_graphic_refused_notification (actions listened to)

- **@since 1.10.0.** WooCommerce fires each, with the same arguments, when its mailer hears `cbuild_graphic_approved` or `cbuild_graphic_refused`, which the plugin adds to `woocommerce_email_actions` (`includes/class-wc-emails.php:98`, `:220`); "Graphic approved" and "Graphic refused" send on them.
- Fire them only as WooCommerce does.

#### Detail of creative-skateboard-builder/emails/graphic.php, creative-skateboard-builder/emails/plain/graphic.php (theme templates)

- **@since 1.10.0.** A theme's own copies of the emails' HTML and plain templates, found as WooCommerce finds its own.
- Each is given `$order`, `$email_heading`, `$additional_content`, `$lines` (what the email says, a list of plain sentences), `$link` (`array{url: string, text: string}` or null), `$sent_to_admin`, `$plain_text` and `$email`.

#### Detail of cbuild_make_print_file (scheduled action)

- **@since 1.10.0.** `( int $order, int $item )`, in a group of its own, `creative-skateboard-builder-print` (D-2835), queued once by an approval or by "Make the print file again":
  makes the line's print file from the original at full resolution and the line's own placement and deck, at `graphic_print_dpi` with `graphic_print_bleed` past the cut line on every side, nose up, on white, as `graphic_print_type`, in sRGB with the sRGB profile embedded (D-2503).
- It is drawn with the library WordPress would save an image with: ImageMagick, under ImageMagick's own resource limits, which the host sets in its `policy.xml` and the plugin does not change (D-2686:
  held to PHP's memory a 600 DPI file went to ImageMagick's disk cache and took minutes), or GD, where the job first asks how many pixels the memory has room for and, where it has too few, makes nothing and notes the file's size and the memory it needs (D-2504).
- A file over 120 million pixels is not made.
- Deactivation cancels it.
- A job that throws is logged by its class and code, noted on the order as a file not made, and marked failed, which Site Health counts (D-2835).

#### Detail of cbuild_requeue_print_files (scheduled action)

- **@since 1.10.0.** `( int $from )`, in the print files' group, queued once by each activation where any graphic is kept: walks the graphics from the `$from`th, 2,000 a run, and queues `cbuild_make_print_file` for each approved line of an order not ended that has no print file, since deactivation cancels that job (the release audit's UPD-3, D-2835).
- Deactivation cancels it.

#### Detail of cbuild_graphic_review, cbuild_graphic_print (admin-post actions)

Since 1.10.0: `cbuild_graphic_payback_not_recorded`, `cbuild_graphic_payback_unconfirmed`, `cbuild_graphic_review_busy`, `cbuild_graphic_review_ended`, `cbuild_graphic_review_not_refunded` (named in the text below).

- The order screen's Your own graphic box: a decision (`decision` `approve`, `refuse` with `reason`, the key of one of the shop's reasons, `ReviewWords::key()`, `again`, or **@since 1.11.0** `paid_back`, Mark as paid back, on a line refused by hand, which records the deck line's refund then, #330, #331, D-3252) and the print file's download.
- Each takes `order`, `item` and the nonce of `cbuild_graphic_review_<order>_<item>`, and needs the staff rule for that order: `StaffSeesGraphic::may()`, the order type's own `edit_post` (`edit_shop_order`) for the order (D-2694, D-2695, D-2832).
- A decision redirects to the order with `cbuild_graphic_said` (`approve`, `refuse`, `refuse_by_hand` where the payment method can't send the refund, D-2826, `refuse_unpaid`, `again`, from 1.11.0 `paid_back`, or a refusal's code) and the notice's anchor, `#cbuild-graphic-said` (`GraphicReviewBox::SAID_ID`).
- A refusal's code, `Domain\Graphic\ReviewRefusal` (1.10.0): `cbuild_graphic_review_missing`, the order has no such line with a graphic; `cbuild_graphic_review_decided`, decided already; `cbuild_graphic_review_no_reason`, a refusal without one of the shop's reasons; `cbuild_graphic_review_not_approved`, a print file asked of a line not approved;
  `cbuild_graphic_review_not_refunded`, WooCommerce did not refund the line, so it stays waiting; `cbuild_graphic_review_busy`, another request is refusing the line; `cbuild_graphic_review_ended`, the order was cancelled, failed or refunded.
- **@since 1.11.0** Mark as paid back's, `Domain\Graphic\PayBackRefusal`: `cbuild_graphic_payback_missing`, no such line, or its deck is not one to pay back by hand; `cbuild_graphic_payback_paid`, marked already; `cbuild_graphic_payback_busy`, another request is deciding or marking the line;
  `cbuild_graphic_payback_not_recorded`, WooCommerce did not record the refund, so it is not marked; `cbuild_graphic_payback_unconfirmed`, staff did not tick the box saying they paid the shopper back, so nothing is recorded (D-3295).

An assembled board whose deck's graphic is refused waits for its deck: the shop can't assemble it until the shopper chooses one of the shop's decks or orders another graphic, and from 1.12.0 the refusal email says so (#365, D-3713). Nothing new is stored for it, so it can't go stale once staff settle the deck.
A plugin that dates the order reads it from what is kept already: a deck line whose `_cbuild_graphic_review` `state` is `refused`, and the kit line with the same `_cbuild_id`, `_cbuild_role` `kit`, whose `_cbuild_snapshot` has `assembly` true.
