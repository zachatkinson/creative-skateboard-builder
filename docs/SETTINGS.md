# Settings

Everything a shop owner can set, with its default and its range. A setting is added here in the same commit that adds it to the code.

## Contents

- [Milestone 1 (0.1.0)](#milestone-1-010)
- [Milestone 3 (0.3.0)](#milestone-3-030)
  - [The screen](#the-screen)
- [Milestone 4 (0.4.0)](#milestone-4-040)
  - [The screen](#the-screen-1)
- [Milestone 7 (0.7.0)](#milestone-7-070)
- [Milestone 10 (1.0.0)](#milestone-10-100)
- [Milestone 11 (1.1.0)](#milestone-11-110)
- [Milestone 12 (1.2.0)](#milestone-12-120)
  - [Width guide (#114)](#width-guide-114)
  - [Not offered in the builder (#116)](#not-offered-in-the-builder-116)
- [The Build tab on the admin kit (1.5.0)](#the-build-tab-on-the-admin-kit-150)
  - [The Part specs panel on the admin kit (1.5.0)](#the-part-specs-panel-on-the-admin-kit-150)
- [The Recommended order (1.5.0)](#the-recommended-order-150)
- [Milestone 18 (1.8.0)](#milestone-18-180)
  - [Mixed pack (L2-3)](#mixed-pack-l2-3)
- [Milestone 19 (1.9.0)](#milestone-19-190)
  - [Takes your own graphic (A1)](#takes-your-own-graphic-a1)
  - [Shoppers' own graphics (A1)](#shoppers-own-graphics-a1)
  - [My builds' address (#208)](#my-builds-address-208)
- [Milestone 20 (1.10.0)](#milestone-20-1100)
  - [Kit features (D-2492)](#kit-features-d-2492)
  - [Proofs, approval and printing (A3)](#proofs-approval-and-printing-a3)
  - [Selling custom decks alone (D-2771)](#selling-custom-decks-alone-d-2771)
- [Options beside the settings](#options-beside-the-settings)

## Milestone 1 (0.1.0)

No setting yet. The option `cbuild_settings` arrives in milestone 3.

Two switches exist for a developer, and neither is a setting. Both are in [HOOKS.md](HOOKS.md):

| Switch | Default | What it does |
| --- | --- | --- |
| `CBUILD_DISABLE_UPDATES` (constant) | Not defined | Defined as true in `wp-config.php`, it turns the update check off. |
| `cbuild_updates_enabled` (filter) | True | Returning false turns the update check off. |

## Milestone 3 (0.3.0)

The option `cbuild_settings` arrives with its first two keys, set at WooCommerce > Settings > Builder. Whatever the option holds, the plugin reads a valid setting: a key that is missing or malformed reads as its default.

| Key | Default | Who can change it | What it does |
| --- | --- | --- | --- |
| `attribute_mapping` | Empty | `manage_woocommerce` | A list of lines, each an `attribute` (a taxonomy by its name, such as `pa_width`, or the name of a product's own attribute, such as `Length`; a line reads the one it names and never the other), the `spec` it feeds (a spec key from [HOOKS.md](HOOKS.md)) and a `unit` (`in`, `mm` or empty). A part's value for the attribute becomes that spec; a variation with none of its own takes its parent's, where the parent does not use the attribute for variations. The unit is what an unmarked value is in, for a measure; empty means the spec's own unit. A value is read with the shop's decimal separator or a point. **From 1.8.0** (O19, D-1952), a line for `grip_width` or `grip_length` whose value is two sizes, such as `9 × 33 in`, `9x33"` or `9 by 33 in`, gives both: the smaller is the sheet's width and the larger its length, in whichever order the shop wrote them, and a unit written once is both sizes'. A single size stays the spec the line names. A line with no attribute, a name over 190 characters or a spec the plugin does not know is left out. |
| `source_order` | `table`, `field`, `attribute` | `manage_woocommerce` | Which source wins where two say different things of one spec: the maker's chart, the part's own field, a mapped attribute. First wins. Anything that is not all three exactly once reads as the default. |

### The screen

WooCommerce > Settings > Builder, for a user with `manage_woocommerce`. With scripts off it is shown, but it can't be saved: WooCommerce draws its Save changes button disabled, on every settings tab, and only its script turns it on once a field changes (`includes/admin/views/html-admin-settings.php`, line 181, in WooCommerce 11.3.1).

- **Attribute mapping.** One group of three controls per line: the attribute (type a name, or choose one of the shop's attribute taxonomies from the list the field offers), the spec and the unit.
  - The saved lines are shown with three blank ones after them; saving adds three more.
  - A line with its attribute and its spec both cleared is removed.
  - The mapping holds 50 lines at most.
- **Which source wins.** Three lists, first, second and third, each naming a source.

**A save is all or nothing.** When any line or the order is wrong, nothing is stored, the screen comes back with what was typed, and each problem is written beside its field. What the screen refuses:

| Problem | What the screen says |
| --- | --- |
| A line with a spec and no attribute | Choose the attribute this spec is read from, or clear the line. |
| A line with an attribute and no spec | Choose the spec this attribute feeds, or clear the line. |
| An attribute's name over 190 characters | The attribute's name is too long. Use 190 characters or fewer. |
| A spec or a unit that is not in its list | Choose a spec from the list. / Choose a unit from the list. |
| A unit on a spec that is not a length | This spec is not a length, so it has no unit. Set the unit to the spec's own. |
| The same attribute feeding the same spec twice | This attribute already feeds this spec on a line above. Clear one of the two. |
| More than 50 lines | The mapping holds 50 lines at most. Clear some lines. |
| A source placed twice, or left out | Put each source in one place: first, second and third. |

A save that changes something indexes every part again, in the background. A save that changes nothing queues nothing.

Code that writes the option itself is held to the same shape: `schema/settings.json` ([HOOKS.md](HOOKS.md)).

## Milestone 4 (0.4.0)

Seven more keys of `cbuild_settings`, on the same screen and saved with the rest: one wrong field and nothing is stored. Each reads as its default when it is missing or malformed.

| Key | Default | Who can change it | What it does |
| --- | --- | --- | --- |
| `build_discount` | `0` (none) | `manage_woocommerce` | A percentage taken off each part of a build, as text with a point and up to two decimals: `7.5`. From 0 to 99.99. The cart reads it from 0.5.0: each part's line of a build is charged the shop's price less this, rounded half up to the currency's smallest unit, and the kit's line with the assembly fee is left as it is. |
| `fixed_coupons` | `kit` | `manage_woocommerce` | Where a fixed product discount coupon that takes the kit lands. `kit`: on the kit's line alone. `parts`: on the kit's line and on every part of the build, so its amount comes off each. The cart reads it from 0.5.0. A coupon that names the kit, or a category of the kit's, as excluded reaches none of the build's lines under either. |
| `rate_limit` | `120` | `manage_woocommerce` | How many times a minute one address may ask the builder's state route, and, from 1.7.0, one signed-in user may run the check-build and price-build abilities, counted apart (a user with `manage_woocommerce` is not counted). A whole number from 10 to 6000. Over the limit, the answer is a 429 that says how long to wait. From 1.10.0 a graphic's image may be read five times this many times a minute from one address, and never fewer than 600, counted apart, and a graphic's deletion counts against the limit itself (D-2839). |
| `trusted_proxy_header` | Empty | `manage_woocommerce` | The request header the visitor's address is read from, for a shop behind a proxy or a content delivery network: `X-Forwarded-For`, `CF-Connecting-IP`. A header's name of up to 64 letters, digits and hyphens, starting with a letter. Empty reads `REMOTE_ADDR`. Name one only when every request reaches the shop through that proxy: where a visitor can send the header themselves, they can get past the limit. Where the header lists several addresses, the last is read: it is the one the shop's own proxy wrote, and the ones before it are whatever the visitor sent. Behind two proxies in a row, name the header the outer one sets with the visitor's address alone, such as `CF-Connecting-IP`. A header that holds no address falls back to `REMOTE_ADDR`. An IPv6 address is counted by its /64. |
| `kit_defaults` | No assembly by default, no fee, no lead time, no returns notice | `manage_woocommerce` | What a new kit starts from. It holds `assembly`, an assembly document as `schema/kit-assembly.json` has it: `default_on`, `fee` (text with a point and up to four decimals), `lead_time` (200 characters at most) and `returns_notice` (1,000 at most). A new kit's Build tab shows these until the kit is saved with its own; a kit that has its own keeps them. |

### The screen

From 1.5.0 the tab is drawn on the admin kit (D-608): four cards, **Where specs come from** and **Builds** open, **New kits** and **Advanced: visitor requests** shut, each saying what it holds, such as "Chosen at the start, $15.00 fee" and "120 requests a minute from one address" (D-773). From 1.12.0 each card also says under its heading what it is for, as the page without its script does (#363, D-3720). The mapping is a table: **Add a mapping** opens a modal, where Unit shows only for a spec that is a length and the same attribute for the same spec is refused. **Which source wins** is the three sources, each moved up or down. With no script, the form below is the page, as before.

Three groups follow **Where specs come from**, named and ordered as the cards are, with a script or without (D-773):

- **Builds.** The build discount (%), and the list that says where a fixed product discount coupon applies.
- **New kits.** Whether assembly is chosen when a build starts, the fee, the assembly time (`lead_time`, labelled "Lead time" before 1.7.0) and the returns notice. To start a kit from another instead, use WooCommerce's **Copy to a new draft** on the kit's product page: the copy is a draft with every one of the original's slots, rules, ready builds, assembly, layout and Build tab settings. Its Builder page is the original's, which holds the original's block, so the copy's builder is on its own page until its Build tab chooses one (D-606).
- **Advanced: visitor requests.** Requests a minute from one address, and the trusted proxy header.

The discount and the fee are typed with the shop's decimal separator or a point, and shown with the shop's. A discount or a fee left empty is none. What the screen refuses:

| Problem | What the screen says |
| --- | --- |
| A discount that is not a percentage from 0 to 99.99 with up to two decimals | Enter a percentage below 100 with up to two decimals, or 0 for none. |
| A coupon choice that is not in the list | Choose where the coupon applies from the list. |
| A rate that is not a whole number from 10 to 6000 | Type a whole number from 10 to 6,000. |
| A header that is not a header's name | Enter the header's name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most. |
| A fee that is not an amount with up to four decimals | Enter an amount with up to four decimals, or 0 for none. |
| An assembly time over 200 characters | The assembly time is too long. Use 200 characters or fewer. |
| A returns notice over 1,000 characters | The returns notice is too long. Use 1,000 characters or fewer. |

Saving these alone reads no part again: they feed no spec.

## Milestone 7 (0.7.0)

No new setting. What the picture needs is kept with the products it draws, each in [HOOKS.md](HOOKS.md):

- **A part's Layer image** on its Part specs panel (`_cbuild_layer`), and
- **a kit's layer order and wheelbase** in the Build tab's Picture section (`_cbuild_picture`).

**The composed pictures' limits are fixed, not settings:** 50 builds waiting, 10 of them from pages; 200 MB in the folder; 30 days unshown (D-197, D-198, D-205).

## Milestone 10 (1.0.0)

A kit's Build tab gains a **Layout** section, kept in the kit's `_cbuild_layout` document (`schema/kit-layout.json`, D-255). There is one layout and no mode switch, and nothing for variations. A kit saved before 1.0.0 has none and is laid out with the defaults. The kit's export carries the document with the others.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Stage side on a desktop | `stage_side` | `left`, `right` | `left` | The side of the screen the board takes from 64rem wide. A phone always shows the board above the step. |
| Board size on a desktop | `board_size` | `large` (60% of the width), `balanced` (50%) | `large` | How much of the width the board takes there. |
| Search in the steps | `search` | `creative_search` (Creative Search where it is active, the builder's own otherwise), `own` (the builder's own always) | `creative_search` | Whether a step's search asks Creative Search to rank and correct it (D-248). |

## Milestone 11 (1.1.0)

The Layout section gains **Motion**, in the same `_cbuild_layout` document. A kit saved before 1.1.0 has none and is playful. The Layout document also holds **Show ready builds**, drawn in the Presets section.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Motion | `motion` | `playful` (parts move onto the board), `subtle` (parts fade in, for every shopper) | `playful` | How the board's parts, the steps and the total move (spec: Milestone 11, D-256). A shopper whose device asks for reduced motion always sees fades of 150 ms or less, whatever the kit says. The builder's root gets `cbuild--subtle` on subtle. |
| Show ready builds | `show_presets` | `true`, `false` (a checkbox in the Build tab's Presets section) | `true` | Whether the builder shows "Start from a ready build" with the kit's ready builds. Off hides the section on the page, the state route's `presets` each say `shown` false (D-336), and it keeps the ready builds as they are. A ready build with a part that's gone, sold out or no longer fits is never shown; the Catalogue check lists it. A kit saved before 1.1.0 has no key and shows its ready builds (#104, D-315). |

## Milestone 12 (1.2.0)

The Layout section gains a group, **Where shoppers find it**, kept in a new document, `_cbuild_settings` (`schema/kit-settings.json`), which 1.1.0 never reads, so a rollback to 1.1.0 still reads the kit (D-354). A kit saved before 1.2.0 has none of its keys and behaves as 1.1.0 did. Each is saved with the rest of the Build tab, through WooCommerce's product save, by a user with `manage_woocommerce`.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Builder page | `builder_page` | The kit's own page, or a published page that holds this kit's Builder block (a select) | The kit's own page (the key left out) | The page shoppers build on. The kit's own page sends a visitor there with their build, and "Build a complete with this deck", the cart's Edit build, My builds' Open and the builder's own links start from it. The select lists the site's published pages without a password that hold this kit's Builder block, the first 500 by title. The page is checked each time it is used: one unpublished, made private, given a password, trashed, deleted or without the block is passed over for the kit's own page, and the tab marks it "(not in use now)" and keeps it until it is changed. `cbuild_builder_url` answers last, starting from this page (#113, D-348). |
| Show "Build a complete with this deck" on its parts' pages | `start_button` | `true`, `false` (a checkbox) | `true` | Whether the kit places "Build a complete with this deck" after the add-to-cart form of each part its first slot offers in stock (D-253). Off, the kit is passed over, and another kit that offers the part may place it. `cbuild_start_button` answers last, and may still name a kit that is off (#115, D-349). |

**Which kit's button a part's page shows.** Where several kits offer a part in their first slot, the button opens the one with the lowest menu order whose Show "Build a complete with this deck" on its parts' pages is on, and the lowest ID among kits of the same order. A kit's menu order is the Products screen's Sorting, or Menu order under the product's Advanced tab.

### Width guide (#114)

The Build tab gains a **Width guide** section (#114, D-350), kept in the same `_cbuild_settings` document as `width_guide`. A kit saved before 1.2.0 has none, and shows the plugin's rows as 1.1.0 did.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Show the width guide | `width_guide.shown` | `true`, `false` (a checkbox) | `true` | Whether "I don't know" and the sizing chart it opens are beside the deck step's widths (from 1.14.0, #420, D-4124; "Not sure? Help me pick a width" under the question in 1.13.0, and "Not sure of your width?" before, with its suggestion by shoe size, height or the most common adult width, #381). Off takes it out of the page and out of the state route's answer, words and all, not hidden by a style, and keeps the rows. `cbuild_width_guide` is still asked, with no rows, and answers last. |
| Use the builder's rows | none stored (a checkbox) | ticked, unticked | ticked | The restore-defaults control. Ticked, no `rows` are stored and the guide has the plugin's rows, by US shoe size in the shopper's language. The tab shows those rows in the editor to start from; typing in a row, adding or removing one unticks it where the page runs its script, and a screen reader hears it once as typing unticks it. Without the script, rows typed while it is ticked are not saved, and the tab says so with a link to the box. |
| Most common adult width | `common_width` (from 1.13.0, a key of its own beside `width_guide`, which lets no new key through, so a rollback still reads the kit) | 5 to 12 in, typed as the shop writes a measure (its decimal separator, or a fraction) | none: 8.25 in, the width Skate Warehouse's deck buying guide names its most popular (D-3887) | The width the sizing chart (from 1.14.0 opened by "I don't know"; "Not sure? Help me pick a width" in 1.13.0) suggests for "I don't know the size" (#381). Left empty, 8.25 in. Where the kit has no deck of it in stock, the step says so and offers the nearest widths in stock (D-3888). A width out of range is named at its field and not saved; the rest of the kit saves (D-385). |
| Rows | `width_guide.rows[]` with `shoe`, `from`, `to` | One to twelve rows. **Shoe size**: plain text as the shop writes it, up to 40 characters, through `cbuild_kit_text` (`width_guide_shoe`). **Deck width from** and **to**: 5 to 12 in, typed as the shop writes a measure (its decimal separator, or a fraction); **to** left empty is "and wider", and is never under **from**. | none | The guide's rows, in the order given. Add a row and Remove work by keyboard; the server draws twelve rows, and those past the kit's and one empty one wait hidden. A row left empty is no row. A row that is wrong is named at its field and the guide is not saved; its notice leads to the field, and the rest of the kit saves (D-385). |

### Wheel guide (#134)

From 1.3.0 the Build tab gains a **Wheel guide** section, kept in the same `_cbuild_settings` document as `wheel_guide`, so a rollback to 1.2.0 still reads the kit (D-354). The guided start, "Help me choose" before the first step, recommends wheels in these sizes for where the shopper skates, and its ready builds take wheels in them. A kit saved before 1.3.0 has none, and has the plugin's sizes (D-400).

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Smallest wheel and Largest wheel, a row a riding style: Street, Skatepark, Bowl and transition, Cruising | `wheel_guide.rows[]` with `style` (`street`, `park`, `bowl` or `cruising`), `from` and `to` | 40 to 90 mm, typed as the shop writes a measure (its decimal separator, with or without "mm"). **Largest** left empty is the smallest alone, and is never under **smallest**. A row with both left empty is stored as no row. | none: street 50 to 54 mm, park 53 to 56, bowl 55 to 58, cruising 59 to 65 (D-400) | The wheel sizes the guided start recommends for each answer to "Where do you skate?". A style with no row has the plugin's sizes, which each row's note names, so a later release's change of them reaches the kit. A size that is wrong is named at its style's field and the guide is not saved; its notice leads to the field, and the rest of the kit saves (D-385). `cbuild_guided_start` answers last. |

### Shown in the builder (D-409)

From 1.3.0 the Build tab's **Layout** section gains a group, **Shown in the builder**, three checkboxes (five from 1.4.0, seven from 1.5.0; from 1.8.0 the Trick buttons, where the 3D view opens and See it at real size move to the **3D view** card, D-1904) kept in the same `_cbuild_settings` document, so a rollback to 1.2.0 still reads the kit (D-354). A kit saved before 1.3.0 has none of the keys, and shows all three; a kit saved before 1.4.0 has no 3D view, and a new kit has it on (D-476), from 1.5.0 as **Board view**'s both (D-690); a kit saved before 1.5.0 offers Save build and the build's link (D-650). Each box sends `0` unticked, so a form that does not send the field, as another plugin's save may, keeps what the kit has. Saved by who may manage the shop, through WooCommerce's product save and its nonce.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Help me choose | `guide` | `true`, `false` (a checkbox) | `true` (the key left out) | Whether the builder offers "Help me choose", the guided start's questions and the ready builds they recommend, at its start (#134), from 1.15.0 named "Find a build for you" after the deck step's question and the ready builds (#428). Off, the page draws none of it, with or without JavaScript: no disclosure, form, label or builds, and no room left for them; the step follows its lead, and answers in a link recommend nothing. The Wheel guide's sizes are kept. `cbuild_help_me_choose` answers last. |
| Ready-build picks on cards | `picks` | `true`, `false` (a checkbox) | `true` (the key left out) | Whether a card whose part a ready build shown uses says which, such as "Picked for Street" (#137). Off, no card says it, and no card keeps a line for it. `cbuild_card_picks` answers last. |
| Ratings on cards | `ratings` | `true`, `false` (a checkbox) | `true` (the key left out) | Whether a card whose part has reviews shows its star and score beside its price, and says its rating to a screen reader (#137). Off, no card shows or says it. On, none shows while WooCommerce's "Enable star rating on reviews" is off, as before. `cbuild_card_ratings` answers last. |
| Board view | `board_view` | `2d`, `3d`, `both` (radio buttons; a select without the script) | `both` for a new kit; read from `view_3d` where it is left out: `both` where it is true, `2d` where it is false or left out, as in a kit saved before 1.4.0 | **From 1.5.0** (#156, D-690), in place of the **3D view** checkbox of 1.4.0 (#139, D-474, D-476). How the builder shows the board. **2D picture**: the board drawn flat, with no 3D view. **3D view: the board opens in 3D**: the server still draws the 2D picture, for a page without JavaScript, a browser without WebGL, search engines and the page's first paint, laid out for the 3D view wherever the script runs; once the page is idle the store opens the 3D view in the picture's own place, so nothing on the page moves, and offers no View in 3D and no way back to the 2D picture. Where the 3D view can't be shown, it stays the 2D picture with the message "The 3D view can't be shown here, so the board is drawn flat.", and the board's turn. **Both: the 2D picture with View in 3D**: as a kit with the 3D view on was in 1.4.0, the 3D view loaded only once View in 3D is pressed. A kit of 1.4.0 has no `board_view`, and reads from `view_3d`, so an update changes no live page. A save writes `view_3d` beside it, `false` only for the 2D picture, so a rollback to 1.4.0 reads the kit; `view_3d` is kept, and where the two disagree, as once 1.4.0 has turned the 3D view off or on, `view_3d` is read. Anything else sent is passed over, and a form without it keeps the kit's. |
| 3D view (1.4.0) | `view_3d` | `true`, `false` | `false` (the key left out) | **From 1.4.0** (#139, D-474). Whether the builder offers the 3D view at all. From 1.5.0 the Build tab no longer shows it: **Board view** sets it, `false` for the 2D picture and `true` for the 3D view or both, so a rollback to 1.4.0 reads the kit (D-690). A form that still sends it, as 1.4.0's or another plugin's, is saved as before, and **Board view** is then read from it. |
| Trick buttons | `tricks` | `true`, `false` (a checkbox) | `true` (the key left out) | **From 1.4.0** (#139, D-474). Whether the 3D view offers buttons that play an ollie, a kickflip, a heelflip, a pop shove-it and a 360 flip. With a script, from 1.5.0, the switch shows the moment **Board view** is set to the 3D view or both, and goes with the 2D picture (F53, #192, D-609, D-690); with none, it is shown once the kit is saved so. A form without it keeps the kit's. It matters only with the 3D view on. |
| The 3D view opens on | `view_3d_opens` | `build`, `graphic`, `top` (a select) | `build` (the key left out) | **From 1.5.0** (the options audit's T2, D-660). Where the 3D view's camera starts each time it opens: **The build**, three-quarters from the step's side, as **Reset view** shows it and as before; **The close-up**, as **Close up** shows it; or **The top**, as **Top** shows it. The buttons still go to every view, and a step that turns the board turns the camera to the build's view, as before. Shown right after **Trick buttons**, while **Board view** is the 3D view or both (D-690); from 1.8.0 after the view buttons in the **3D view** card, offering only the views whose buttons are on (D-1904). Only one of the three is stored; anything else sent is left out, and a form without it keeps the kit's. A place this release does not know reads as the build. |
| Ollie | `trick_ollie` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers the Ollie trick button. **Trick buttons** stays the switch for the group: with it off no trick shows, whatever this says. |
| Kickflip | `trick_kickflip` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers the Kickflip trick button. **Trick buttons** stays the switch for the group: with it off no trick shows, whatever this says. |
| Heelflip | `trick_heelflip` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers the Heelflip trick button. **Trick buttons** stays the switch for the group: with it off no trick shows, whatever this says. |
| Pop shove-it | `trick_shove_it` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers the Pop shove-it trick button. **Trick buttons** stays the switch for the group: with it off no trick shows, whatever this says. |
| 360 flip | `trick_360_flip` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers the 360 flip trick button. **Trick buttons** stays the switch for the group: with it off no trick shows, whatever this says. |
| Zoom | `view_zoom` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view zooms: the wheel, a pinch and the Zoom in and Zoom out buttons. Turning is no switch, since without it the view is a still picture. |
| Pan | `view_pan` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view pans, the board moved by a right or a Shift drag, two fingers on a phone, Shift and the arrow keys, or the Move left, Move right, Move up and Move down buttons (D-2011); Reset view brings it back. 1.7.0's view never panned (D-1859). |
| Top button | `view_top` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers its **Top** button. **Reset view** is no switch: it is the way back. Where **The 3D view opens on** names a view whose button is off, the view opens on the build. |
| Underside button | `view_under` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers its **Underside** button. **Reset view** is no switch: it is the way back. Where **The 3D view opens on** names a view whose button is off, the view opens on the build. |
| Side button | `view_side` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers its **Side** button. **Reset view** is no switch: it is the way back. Where **The 3D view opens on** names a view whose button is off, the view opens on the build. |
| Close up button | `view_graphic` | `true`, `false` | `true` (the key left out), for a kit saved before 1.8.0 too | **From 1.8.0** (D-1951). Whether the 3D view offers its **Close up** button. **Reset view** is no switch: it is the way back. Where **The 3D view opens on** names a view whose button is off, the view opens on the build. |
| See it at real size | `ar` | `true`, `false` (a checkbox) | `true` (the key left out), for a new kit and for a kit saved before 1.6.0 | **From 1.6.0** (D-909). Whether the 3D view offers a button that shows the board in the room at its real size, on phones that can: Quick Look on an iPhone or iPad, WebXR on Android. It matters only where **Board view** is the 3D view or both, and the Build tab shows it only then; without a script it is drawn hidden until the kit is saved with 3D, and posts what the kit has. On by default even for a kit saved before, unlike the 3D view itself (D-476): a kit must already have chosen 3D, and the button shows only on a device whose browser says it can. Only a boolean is stored; anything else sent is unticked, and a form without it keeps the kit's. The state route says it as `view.three.ar` (D-910). |
| Save build | `save_build` | `true`, `false` (a checkbox) | `true` (the key left out) | **From 1.5.0** (the options audit's S1, D-650). Whether the review offers Save build: to a signed-in customer the form that saves the build to My builds, and to anyone else "Sign in to save this build". Off, the review shows neither, with JavaScript or without, and a save sent for the kit all the same is refused with "Builds of this kit are not saved." The builds already in My builds are kept, and open as before. |
| Link to this build | `build_link` | `true`, `false` (a checkbox) | `true` (the key left out) | **From 1.5.0** (S2, D-650). Whether the review offers "Link to this build", the build's link to copy, with its Copy link button. Off, the review shows neither. A build link shared before still opens the build, for anyone, since the builder itself works through its links without JavaScript. |
| Your own graphic | `own_graphic` | `true`, `false` (a checkbox; from 1.10.0 Shop default, On or Off) | `false` (the key left out), unlike every other switch; from 1.10.0 a new kit follows the shop's default, which is on (D-2495) | **From 1.9.0** (Module A, D-2076). Whether the builder offers a shopper's own graphic on a deck whose Part specs take one. Off until the shop can approve and print one (A3); from 1.10.0 on for a new kit, and a kit saved before keeps what it had. `GraphicSwitch::on()` reads it: only `true` is on. |

**Where See it at real size shows** (D-903, D-1046). The button asks the browser, never reads its name. WebXR's `immersive-ar` is asked first, then Quick Look's `rel="ar"`. Where both say no, a desktop with a mouse shows a QR code for the build's link instead, and a phone shows nothing. Some browsers answer wrongly, and the shop sees the result:

- **Chrome and other browsers on an iPhone** say no to Quick Look, which Safari opens on the same phone (Chromium 40884087), so the button doesn't show there.
- **Some in-app browsers on an iPhone** say yes and then can't open the model (WebKit 239135). The shopper's tap does nothing.
- **A headset** may say yes to WebXR and refuse the overlay that holds the controls. The session is ended and the button says the board can't be shown at real size on this device.
- **Firefox, and Chrome without ARCore**, say no, so a phone there shows nothing and a desktop shows the QR code.

### Assembly time (#142)

The Build tab's **Assembly** section gains a field beside the assembly time (`lead_time`, labelled "Lead time" before 1.7.0), kept in the same `_cbuild_settings` document as `lead_days` (D-375), so a rollback to 1.1.0 still reads the kit (D-354). A kit saved before 1.2.0 has none.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Assembly time in business days | `lead_days` | A count, such as `2`, or a range, the fewer first, such as `2-4`, from 0 to 60. Typed as `2-4`, `2 - 4` or `2–4`, and kept as `2-4`; no word joins a range, in any language (D-389); a range of one day is kept as that day. Digits of any script are kept as ASCII digits: `٢-٤` is kept as `2-4`. Left empty, the key is left out. | none (the key left out) | How many business days putting a build together takes, the form Creative Checkout's "Delivery time (business days)" takes. Shoppers do not see it; the assembly time stays the words the review shows. `cbuild_arrival_estimate` and `cbuild_delivery_line` get it as `lead_days` in their context for an assembled build, and the order keeps it in `_cbuild_snapshot` as sold. A value that is not business days, or is past 60, is not saved: the notice leads to the field, which shows it as typed, and the rest of the kit saves. |

**Reading it from another plugin.** A cart line of a build carries the kit's ID as `kit` in its `cbuild`; the kit's `_cbuild_settings` meta holds `lead_days`, and `schema/kit-settings.json` describes it. Within a request of the builder, the filters' `lead_days` is already that value.

### Who chooses assembly (1.5.0)

From 1.5.0 the Build tab's **Assembly** section starts with who decides whether a build is assembled (the options audit's B6, D-651), kept in `_cbuild_settings` as `assembly`, so a rollback to 1.4.0 still reads the kit (D-354). A kit saved before 1.5.0 has none, and leaves it to the shopper, as before. On the admin kit it is three radio buttons, and **Assembly is chosen when a build starts** shows only while the shopper chooses; with no script it is a select. Saved by who may manage the shop, through WooCommerce's product save and its nonce.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Who chooses assembly | `assembly` | `shopper` (The shopper chooses), `always` (Always assembled), `never` (Never assembled) | `shopper` (the key left out) | **The shopper chooses:** as before 1.5.0, a build starts as **Assembly is chosen when a build starts** says, and the review's Add assembly or Remove assembly changes it. **Always assembled:** every build is assembled, with the fee, and the review offers no toggle. **Never assembled:** no build is, and the review says nothing of assembly, its fee, the assembly time or the returns notice. The field's note names both choices by their labels (the 1.6.0 audit's S11-5). The server decides with it whatever a request, a form or a build link sends: the cart, a saved build and the order follow the kit. A value it does not know, sent by a form, keeps what the kit has. A build already in a cart when the choice changes keeps what it had until it is added again. |

### A slot's question (1.5.0)

From 1.5.0 each row of the Build tab's **Slots** has a **Question** beside its Label and Help text (the options audit's C1, D-652): the heading of the slot's step in the builder, 80 characters at most, as its note says (D-774). It is kept in `_cbuild_settings` as `slot_questions`, by the slot's key, not in `_cbuild_slots`, so a rollback to 1.4.0 still reads the kit's slots (D-354). A kit saved before 1.5.0 has none, and every step asks in the builder's words. It is saved with the slots, by who may manage the shop, through WooCommerce's product save and its nonce.

| Setting | Key | Values | Default | What it does |
| --- | --- | --- | --- | --- |
| Question | `slot_questions` | An object: a slot's key, then its question, plain text of up to 80 characters | None (the key left out) | The step's heading, such as "Which deck do you ride?", in place of the builder's "Choose your deck" in the shopper's language. Left empty, the step asks in the builder's words. The count before it ("Step 1 of 7:") and the page's title keep the slot's label. A question is trimmed, and one sent longer than 80 characters is cut there, as the field takes. Slots that are not saved keep the questions the kit had. `cbuild_kit_text` answers it as `slot_question`, for a translation plugin. |

### Not offered in the builder (#116)

On a product's Part specs tab, and on each variation's Part specs fields, kept as `_cbuild_not_offered` product meta (D-351). A part saved before 1.2.0 has none, and is offered.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Not offered in the builder | `_cbuild_not_offered` (product meta) | ticked (`yes`), not ticked (no meta) | not ticked | Keeps the part out of every kit, exactly as `cbuild_part_available` returning `false` does, and the filter still answers last. On a variable product it keeps out every variation; on a variation, that variation alone. The part stays in the shop. The Catalogue check lists it under "Parts kept out of the builder", not as a fix. Saved by who may edit products, through WooCommerce's product save and its nonce. From 1.5.0 the Catalogue check's **Offer in the builder again** clears it too, on the parts picked there, or on a variation's product where the box is there (D-633): it needs `manage_woocommerce` for the screen, `edit_post` on each part, a variation by its product, and the check's nonce (`cbuild_check`); a part the user may not edit is passed over. One press offers the first 100 parts picked, and says how many were left for the next press (D-803). The check then runs again, and says how many parts were offered. |

**Sold-out parts.** The builder shows a part that is out of stock in its slot, after those in stock, whatever WooCommerce's **Hide out of stock items from the catalog** says (`woocommerce_hide_out_of_stock_items`), so a shopper can still reach a notify-me button for it (D-607). To hide sold-out parts from the builder, tick Not offered in the builder on each, or answer `cbuild_part_available` with `false` while a part is out of stock.

### Offer smart swaps (#135)

In a kit's Build tab, Layout section, under "Where shoppers find it", beside Show "Build a complete with this deck" on its parts' pages, kept in `_cbuild_settings` (D-397). A kit saved before 1.3.0 has none, and offers them, so an update changes nothing.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Offer smart swaps | `swaps` | `true`, `false` (a checkbox, which sends `0` unticked) | `true` (the key left out) | Whether the builder offers, on the review and on the picked card, the same board for less and a part for less or a better one in each slot, each checked by the fit engine. Off, the state route's answer has no `swaps` and the builder shows no swap control and leaves no room for one. A form that does not send the field keeps what the kit has. `cbuild_swaps` answers last. Saved by who may manage the shop, through WooCommerce's product save and its nonce. |

### Rank in its slot (#135)

On a product's Part specs tab, and on each variation's Part specs fields, in a group of its own, "Rank", kept as `_cbuild_rank` product meta (D-395). A part saved before 1.3.0 has none.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Rank in its slot | `_cbuild_rank` (product meta) | a whole number from 0 to 999999999, or empty | empty (none) | Where the builder offers a better part for a pick (smart swaps), it offers the next rank up among the parts that fit; where no part in the slot has a rank, the next price up. Higher is better. A variation left empty takes its product's. `cbuild_part_rank` answers last. Saved by who may edit products, through WooCommerce's product save and its nonce. |

## The Build tab on the admin kit (1.5.0)

No setting is added or moved: each is kept where the sections above say. From 1.5.0 a kit's Build tab is drawn on the admin kit, and only on a kit's product screen (D-609):

- **A card a section.** **Slots** is open; **Rules**, **Presets**, **Assembly**, **Picture**, **Layout**, **3D view** (from 1.8.0), **Width guide** and **Wheel guide** are shut, each with what it holds in its header, such as "6 of 6 rules checked", "The 2D picture" or "The builder's rows". A card that holds a field the save refused opens, and the notice's link leads to the field.
- **Slots and Presets** are shown in their cards as the tab draws them, with WooCommerce's own searches for what may fill a slot and a preset's parts, and the Move up and Move down buttons.
- **A slot a preset names** can't be removed: in place of its Remove box, the slot says which preset names it, with a script or without.
- **Rules** are named by what they check: Truck fits the deck's width, Mounting holes match, Wheels clear the trucks, Bolts are long enough, Bearings fit the wheels and Grip tape covers the deck. A rule's settings show while it is on. Quantities, always checked, and the wheelbase and deck length, which no rule checks, are a sentence under the card's heading.
- **The picture's layers** are one list, from the bottom, each moved up or down from its row's menu, so no slot takes two places.
- **The width guide's own rows** are a list shown while **Use the builder's rows** is off, started from the builder's rows.
- **Trick buttons** and **The 3D view opens on** show the moment **Board view** is set to the 3D view or both, and go once it is set back to the 2D picture (D-690). From 1.8.0 they are in the **3D view** card, below, and every field of that card shows and goes with Board view the same way (D-1904).
- **The 3D view card** (from 1.8.0, D-1904) holds the 3D view's switches, in this order: **Trick buttons** with each trick under it, shown while it is on; **Zoom** and **Pan**; each view button (**Top**, **Underside**, **Side**, **Close up**); **The 3D view opens on**; and **See it at real size**. Until 1.8.0 the Trick buttons, where the view opens and See it at real size were in **Layout**. Each shows while **Board view** includes the 3D view, and the shut card says "No 3D view", "Every control on" or how many are off. **The 3D view opens on** lists the build and only the views whose buttons the kit has saved on; a stored view whose button is off shows, and opens, as the build. With no script the same switches are a **3D view** group of the Layout section, hidden until the 3D view is saved on, and each trick until **Trick buttons** is too.

Saved by the product's Update, as before, and the page warns before it is left with a change. The tab needs a script, as WooCommerce's own product tabs do: WooCommerce draws each tab's panel hidden and opens it by its script (`includes/admin/meta-boxes/views/html-product-data-inventory.php`, line 12, in WooCommerce 11.3.1), so with scripts off no product tab can be opened. Where scripts run but the kit's own does not load, the tab is the form the sections above describe, and Update saves it as it stands.

### The Part specs panel on the admin kit (1.5.0)

From 1.5.0 a product's Part specs tab, and each variation's Part specs fields, are drawn on the admin kit (D-621), with the same keys as before. A part a kit's slot takes shows only that slot's groups, each a card; a part no slot takes yet shows every group, shut where it holds nothing. A measure is typed as before, with its unit after the field. A value the part takes from a maker's chart, where the chart comes before its own fields in **Which source wins**, is shown in its field, which can't be typed in, with where it comes from beneath; a value from further down the order, or a variation's from its product, is shown inside the empty field. **Not offered in the builder** and **Rank in its slot** come last, in a card of their own, "In the builder", shut unless one is set. The Layer image keeps its button and preview, between them. What a save refuses is still named in WooCommerce's notice, and is shown on its field the next time the panel is drawn for who sent it. The kit is loaded the first time the tab or a variation is opened. Like the Build tab, and WooCommerce's own tabs, the panel opens only by WooCommerce's script; where scripts run but the kit's does not load, the server's form is the panel, as before, with Not offered beside the rank.

## The Recommended order (1.5.0)

One more key of `cbuild_settings`, on WooCommerce > Settings > Builder, in the **Builds** card after the coupon's choice (the options audit's B1, D-661), saved with the rest: one wrong field and nothing is stored.

| Setting | Key | Choices | Default | Who can change it | What it does |
| --- | --- | --- | --- | --- | --- |
| Recommended order | `recommended_order` | `best_selling` (Featured, then by popularity), `menu_order` (The shop's own order) | `best_selling` (the key left out, as for every shop saved before 1.5.0) | `manage_woocommerce` | How each step of the builder lists its parts while a shopper has not chosen another sort. **Featured, then by popularity**, as before: the step's recommended part, then the shop's featured products, then the best sellers, then by name. **The shop's own order**: the step's recommended part, then the menu order the Products screen's **Sorting** sets (a product's **Menu order** in its Advanced tab), lowest first, then by name; featured and sales count for nothing. The recommendation stays first either way: it is the part that fits the build, not merchandising. A variation is placed by its product's menu order. A change shows on the next step listed, and a Sorting move at once, with no save; the shelf keeps no order of its own. A query Creative Search ranks, and the sorts a shopper picks (price, newest), are as they were. Anything else sent is refused with "Choose the Recommended order from the list."; a form that sends none keeps the shop's, and a stored value this release does not know reads as the first. |

## Milestone 18 (1.8.0)

### Mixed pack (L2-3)

On a wheel product's Part specs tab, in a card of its own, **Wheel pack** (Mixed pack before 1.9.0, as the tick in it is still named; D-2395), after the specs and before "In the builder", kept as `_cbuild_pack` product meta, `array{ wheels: list<int>, mixed: bool }` (D-1901). The card shows where a kit's wheels slot takes the product, or where it holds a pack, so one can be taken off a part no kit takes now. It is not on a variation. It is shut unless the product holds a pack. A product saved before 1.8.0 has none.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Wheels in this pack | `wheels` in `_cbuild_pack` | up to four products, by WooCommerce's own product search, in order, put in order by dragging or, from the keyboard, by each wheel's Move up and Move down (UX-2, D-2059) | none | Where the product is a pack of different wheels, the wheels sold alone that are in it. The 3D view gives each wheel the face of its photo, in order. A product that is not published, or that no kit's wheels slot takes, the pack itself, and a fifth wheel are refused, each named in WooCommerce's notice, and the rest are kept. The specs sheet's `pack_wheels` column reads and writes the list. On a product sold in sizes the card is the product's, and each size takes the pack (D-2171). |
| Mixed pack | `mixed` in `_cbuild_pack` | ticked, not ticked | not ticked | Ticked, each of the first four gallery photos shows one wheel, in order, for a pack whose wheels are not sold alone. Used where the listed wheels give no face for every wheel, and only where the gallery holds four photos or more. Failing those, the product's own photo is split where it shows the four wheels two by two or in a row of four; that is tried only for a product that holds a pack, listed or ticked, so a pack whose photo shows its four wheels is ticked for it (#261, D-2174). |

The 3D view takes a pack's faces from the first of these that gives a face for every wheel: the listed wheels that are still published, the ticked gallery's first four photos, then the pack's own photo split two by two or in a row of four (D-1954). A pack where none does is drawn with plain faces, and the Catalogue check, asking the view's own rule, lists it under **Plain wheel faces in 3D**, not as a fix (D-1903, D-2010). Both are saved by whoever may edit that product (D-2031), through WooCommerce's product save and its nonce, in `woocommerce_admin_process_product_object`. A save without the card, as another plugin's, leaves the pack as it is; the card sent with nothing listed and the tick off takes it off.

## Milestone 19 (1.9.0)

### Takes your own graphic (A1)

On a deck product's Part specs tab, in the "In the builder" card, between Not offered and the rank, kept as `_cbuild_takes_graphic` product meta (D-2111). The box shows where a kit's deck slot takes the product, or where it is ticked, so it can be unticked on a part no kit takes now. A variation has no box and takes its product's.

| Setting | Key | Choices | Default | What it does |
| --- | --- | --- | --- | --- |
| Takes your own graphic | `_cbuild_takes_graphic` (product meta) | ticked (`yes`), not ticked (no meta) | not ticked | Ticked, the builder lets a shopper upload a graphic of their own for this deck, where the kit's **Your own graphic** switch is on too (D-2076, D-2079). `Support\TakesGraphic::of()` reads it, a variation through its product. Saved by who may edit the product, through WooCommerce's product save and its nonce. Uninstall removes it. |

### Shoppers' own graphics (A1)

Seven more keys of `cbuild_settings` (eight from 1.10.0), at WooCommerce > Settings > Builder in a card of their own, **Shoppers' own graphics**, shut with a summary such as "25 MB a file, kept 7 days", between New kits and Advanced: visitor requests (D-2112). They are saved with the rest: one wrong field and nothing is stored. Each is a whole number in its range, and reads as its default when it is missing or out of range. A form drawn without them, as 1.8.0's, keeps them as they are. `Domain\Graphic\GraphicSettings` checks them; `UploadLimits` and `GraphicRetention` read them.

| Key | Default | Who can change it | What it does |
| --- | --- | --- | --- |
| `graphic_megabytes` | `25` | `manage_woocommerce` | Largest file: a shopper's JPEG or PNG larger than this many MiB is refused before it is read. From 1 to 50. The default is 25 from 1.10.0, 10 before (the owner's, 13 Dec 2026, D-3080): a 50-megapixel JPEG, the pixels' default, is commonly over 10 MB. A shop that saved the setting keeps its value; one that never saved it reads the new default. `cbuild_graphic_limits` may narrow or widen it within its range, up to 50 MiB, and the host's upload limit (`wp_max_upload_size()`) caps it where it is lower, so the words name the size the host takes (D-2222). On a network that limit is also the network's Max upload file size (`fileupload_maxk`, 1,500 KB unless the network admin sets it) and the site's space left (D-2485). The setting keeps the value typed; where the limit is below it, the field says so, with the size a shopper's file is held to: a warning beside it on the page and its help in the admin kit, naming the network where the network's limit holds it (D-2486). The file saved again for print is held to it too: one larger is refused, `cbuild_graphic_saved`, so the graphics the site keeps take no more than `graphic_site_count` times this (D-2298). **A shop that prints photos should raise it.** The file is saved again and held to this size as saved (D-2298). From 1.10.0 ImageMagick saves a JPEG at the quality it was sent at, never above 92 nor below 70, so a phone's photo comes back about the size it was sent (D-3081). GD can't read the quality and saves every JPEG at 92, so under GD a photo sent at 80 to 90 saves larger: a 30-megapixel photo with grain in every pixel, 5.1 MB as sent, saved at over 10 MiB at 92 and was refused, `cbuild_graphic_saved` (D-2959). The setting goes to 50; flat art and logos are far under 10 (Zach, 12 Dec 2026, D-3058). |
| `graphic_megapixels` | `50` | `manage_woocommerce` | Most pixels: an image whose header claims more than this many million pixels is refused before it is decoded. From 1 to 100. The default is 50 from 1.10.0, 30 before (the owner's, 13 Dec 2026, D-3080): a deck is about 1 to 3.75, so Fill to edges prints only the strip of a photo its length covers, and a 4:3 photo filled reaches about 249 DPI at 50 megapixels where 30 gave about 193. A shop that saved the setting keeps its value; one that never saved it reads the new default. `cbuild_graphic_limits` may narrow or widen it within its range, up to 100 million. Under GD, which holds the whole image in PHP's memory, the request's memory may hold it lower: the memory WordPress gives image work (`WP_MAX_MEMORY_LIMIT`, 256 MB by default) less what the request uses and 32 MB, at 9 bytes a pixel, about 18 megapixels in a request using 64 MB. An image past that is refused `cbuild_graphic_memory` with the size the shop takes, and Site Health says so (D-2238); where the memory left holds less than a megapixel, `cbuild_graphic_memory_short` names no size and asks the shopper to try again later or with a smaller image (D-2240). Imagick takes the setting in full. |
| `graphic_count` | `5` | `manage_woocommerce` | Graphics a shopper keeps: one more upload replaces the oldest that no order holds, and from 1.10.0 no saved build or line of the shopper's cart holds (D-2833); where a sign-in brought a guest's graphics into an account past it, the next upload deletes enough of the oldest free ones to be back under it, and where too few are free the upload is refused (D-2745). From 1 to 20. |
| `graphic_hourly` | `30` | `manage_woocommerce` | Uploads an hour from one address: more uploads than this from one address (an IPv6 one by its /64, read as the rate limit reads it) in a clock hour are refused, `cbuild_graphic_hourly` (429, with `Retry-After`), until the hour ends, whether or not the requests carry a cookie. Counted in the rate limit's tally, under a salted hash. From 1 to 500 (D-2220). `cbuild_graphic_limits` may set it. |
| `graphic_site_count` | `200` | `manage_woocommerce` | Graphics the site keeps: once this many graphics no order holds are kept, an upload that replaces none of the shopper's own is refused, `cbuild_graphic_site_full` (503), until the retention deletes the oldest. Times the largest file it bounds the folder: 5,000 MB at the defaults from 1.10.0 (2,000 MB before, D-3080), and a display copy each. From 10 to 10000 (D-2220). `cbuild_graphic_limits` may set it. The field says how many the site keeps now, against it: a line read with it on the page, Kept now in the admin kit (D-2732). Site Health's `cbuild_graphic_count` reads it too: recommended from four fifths of it, critical at it or past it, the same rule the upload is refused by (D-2742). |
| `graphic_unordered_days` | `7` | `manage_woocommerce` | Days a graphic is kept: one no order holds is deleted this many days after its upload, or after the last order holding it let it go, cancelled, failed, refunded or its graphic refused, whichever is later (D-2507), by the daily `cbuild_purge_graphics`. From 1 to 365. |
| `graphic_ordered_days` | `90` | `manage_woocommerce` | Days an ordered graphic is kept: one an order holds is deleted this many days after the order is completed; it is kept while the order is not. From 1 to 3650. |
| `graphic_space_margin` | `500` | `manage_woocommerce` | Free space to keep, from 1.10.0: before a shopper's graphic is written, the free space on the disk that holds the uploads folder is read as WordPress reads it for updates (`disk_free_space()`), and where less than this many MiB would be left after the largest file the shop takes, the upload is refused, `cbuild_graphic_space` (507), and the shop's log says so once an hour (D-2493, D-2547). The print file's job checks the same before it draws, for the largest the file may be, and where the disk would keep less, makes nothing and says so in the order's note (D-2550). Site Health warns under twice this, and is critical once the largest file the shop takes would leave less than it, which is when an upload is refused: the two ask the one question, so uploads are never refused while Site Health only warns (D-2928). Where the host disables `disk_free_space()` or it answers false, nothing is refused and Site Health says the space could not be read (D-2549). From 20, WordPress's own critical line for updates, to 50000. The default is WordPress's 100 MB low line for its updates and room for eight of the largest graphics the settings allow, 50 MB each (D-2546). |

### My builds' address (#208)

In WooCommerce > Settings > Advanced > Account endpoints, last, after Logout, as WooCommerce's own endpoints are set (options audit A4, D-2192). Kept as the option `cbuild_my_builds_endpoint`.

| Setting | Key | Default | Who can change it | What it does |
| --- | --- | --- | --- | --- |
| My builds | `cbuild_my_builds_endpoint` (option) | `my-builds` | `manage_woocommerce` | The address of My builds under My account: `/my-account/my-builds/` by default. Saved as WooCommerce saves its endpoints, a slug (`sanitize_title()`); left blank, or with nothing a slug is made of, it is `my-builds`. A shop that never saves it keeps `my-builds`, the address before 1.9.0. The rewrite rules are made again once when it changes (`cbuild_endpoints`). The menu item, its title and the hooks named by the endpoint keep the key `my-builds`. Uninstall removes it. |

## Milestone 20 (1.10.0)

### Kit features (D-2492)

From 1.10.0 twelve of a kit's switches follow a shop-wide default until the kit sets its own, as a WooCommerce product's stock threshold follows the store's. The defaults are a card of their own at WooCommerce > Settings > Builder, **Kit features**, shut with a summary such as "11 of 11 features are on", between New kits and Shoppers' own graphics. They are saved with the rest of the tab: one wrong field elsewhere and none is saved. A form that sends none of them, as one drawn before 1.10.0, keeps them as they are.

| Setting | Key | Choices | Default | Who can change it | What it does |
| --- | --- | --- | --- | --- | --- |
| The shop's defaults | `switch_defaults` in `cbuild_settings` | an object: `start_button`, `swaps`, `guide`, `picks`, `ratings`, `tricks`, `view_graphic`, `ar`, `save_build`, `build_link` and `own_graphic` each `true` or `false` (On or Off, radio buttons; a select without the script), and `board_view` one of `2d`, `3d` and `both` | every switch on and `board_view` `both`, **Your own graphic** among them (D-2495); a key left out, or not of its switch's kind, reads as its default, as does a `board_view` this release does not know, which is kept as stored (D-2900) | `manage_woocommerce` | What each kit shows where its Build tab says **Shop default**, and what a new kit starts on. Each is named as the Build tab names the switch (see [Shown in the builder](#shown-in-the-builder-d-409) and the Layout's **Show "Build a complete with this deck"** and **Offer smart swaps**). Saving writes the new values into each kit that follows them, so a rollback to 1.9.0 reads what the shop set (D-2541). `ShopSwitches::read()` reads them. |
| Shop default, a kit's | `shop_switches` in the kit's `_cbuild_settings` | a list of the switches' keys; a key this release does not know, as a later release's, is passed over and dropped by a save (D-2900) | every switch for a kit made from 1.10.0; none for a kit saved before it, which keeps its own values (D-2542) | `manage_woocommerce`, on the kit's Build tab | Each switch on the Build tab reads **Shop default (On)**, **Shop default (Off)** or, for the board's view, **Shop default** and the view's name, then the kit's own **On** and **Off** or views (D-2543). A switch on the list reads the shop's default wherever the kit is read, and is written with it; the kit's own value, beside it, is what 1.9.0 reads after a rollback. Choosing a value of the kit's own takes it off the list. A form that does not send a switch keeps the kit's. From 1.11.0 the Layout card's **Use the shop's defaults**, a box ticked while every switch is on the list, puts all twelve on it in one save, whatever each list sends; nothing of the box is stored, and with the script each list gives way to it while it is ticked (#347, D-3270). |

The Kit features card says that its defaults reach each feature a kit's Build tab sets to Shop default, and that a kit set up before them keeps its own and is listed under the cards (#347, D-3270). Under the form, with the script and without, **Kits that set their own features** says how to put a kit on them, by **Use the shop's defaults** for every feature or Shop default for one, and lists each kit that has set up its slots and sets at least one of the twelve itself, with the features it sets, each kit linked to its Build tab at the first of them (D-2544). A kit with no slots yet is left out: its Build tab starts it on the shop's defaults. From 1.14.0 the list is a card shut until opened, full width with its neighbours: its summary says how many kits differ, and it lists only the features each kit sets at a value not the shop's, so a kit that sets a feature at the shop's own value is no longer listed (#391, D-4075, D-4113). The Builder block's sidebar names the kit it sells, with links to its features on its Build tab and to the shop's defaults (D-2545).

Uninstall removes `switch_defaults` with the rest of `cbuild_settings`, and `shop_switches` with each kit's `_cbuild_settings`.

### Proofs, approval and printing (A3)

Six more keys of `cbuild_settings`, seven from 1.11.0 with `graphic_least_dpi`, at WooCommerce > Settings > Builder in a card of their own, **Proofs, approval and printing**, shut with a summary such as "Printed at 300 DPI, 21 days more", after Shoppers' own graphics (D-2200). Every value A3 leaves to the shop or its print supplier is here, so the owner's answers change settings alone (D-2194). They are saved with the rest: one wrong field and nothing is stored. Each reads as its default when it is missing or stored wrong, and a form drawn without them, as 1.9.0's, keeps them as they are. `Domain\Graphic\PrintSettings` checks and reads them. Each default and its source is in D-2200.

| Key | Default | Who can change it | What it does |
| --- | --- | --- | --- |
| `graphic_print_dpi` | `300` | `manage_woocommerce` | Print resolution: the print file's pixels an inch. From 150 to 600, as a deck at 600 is about 100 megapixels, as much as a host can make. Boardpusher suggests 300 and takes 150 at least. Where ImageMagick makes the file and the server holds it to less, as Debian 12's and Ubuntu 24.04's ImageMagick 6 does at 16,000 pixels a side against 600 DPI's 19,650, the file is not made, the order's note names the limit and Site Health's `cbuild_graphic_print` says the numbers (D-3052). |
| `graphic_least_dpi` | `100` | `manage_woocommerce` | Least resolution to order: the fewest dots an inch a shopper's graphic may have at its printed size, from 50 to 200. Under it the cart refuses the graphic; from it to 199 the editor says it may print a little soft and the shopper confirms that at the proof, which the server checks (#323, D-3171, D-3182). The print file is still made at `graphic_print_dpi`. |
| `graphic_lead_days` | `21` | `manage_woocommerce` | Calendar days a one-off deck adds, not business days as a kit's `lead_days` is (D-3502): added to the build's lead time where the shopper's own graphic is on the deck, for approval and printing. From 0 to 120. CustomSkateboards.com gives three to four weeks for one to nine decks. The proof, the deck's cart line and the order say them, and the delivery filters are given them as `graphic_lead_days` for a build with a graphic placed (D-2904). |
| `graphic_white` | `wood` | `manage_woocommerce` | White in a graphic: **Shows the wood** (`wood`), as Boardpusher prints a natural deck, or **Prints white** (`white`). The shopper's proof shows it the same way. |
| `graphic_print_type` | `png` | `manage_woocommerce` | Print file type: **PNG** (`png`), which loses nothing and both of WordPress's image editors write, or **JPEG** (`jpeg`), quality 95. Either is sRGB with the sRGB profile embedded, as print services take it; the printer turns it with its own press profile. There is no CMYK setting: CMYK would be added only with the printer's own ICC profile (D-2491, D-2503). |
| `graphic_print_bleed` | `0.125` | `manage_woocommerce` | Print bleed: how far the print file runs past the cut line on every side, in inches with up to three decimals, from 0 to 0.5. A comma is read as a point. The editor's guides and legend, the shopper's proof and staff's proof draw the same bleed, and Fill covers it (D-2511). |
| `graphic_refusals` | empty | `manage_woocommerce` | Reasons to refuse a graphic: one a line, up to 10 of 200 characters. Staff choose one when they refuse a graphic, and the shopper is told it. Empty, the plugin's own three: the shopper doesn't own the art, it is too soft to print, or it shows something the shop doesn't print. The shop writes its own in one language; another plugin may say each in its reader's through `cbuild_graphic_reason` (D-2926). From 1.12.0 the field's note says that a reason typed there takes the place of all three, and the admin kit lists the plugin's three under the field, quoted to copy, a line the screen says and never stores (#363, D-3720). |

### Selling custom decks alone (D-2771)

A recipe, with no setting of its own: a kit sells a custom deck by itself when its Build tab has the deck slot alone, or the deck with **A build must have one** ticked and every other slot left unticked. Tick **Takes your own graphic** on the deck's Part specs tab (see [Takes your own graphic](#takes-your-own-graphic-a1)) and leave the kit's **Your own graphic** switch on.

A build with no part besides the deck has nothing to assemble (`Domain\Kit\BuildAssembly`, D-2825): the review offers no assembly, the cart, a saved build and the order charge none and name none, its assembly time and returns notice are left out, whatever **Who chooses assembly** says. The picture is headed "Your deck", and the 3D view offers no trick buttons. A kit that requires a part besides the deck is a complete board and is assembled as before; a deck-led kit is assembled, as the kit decides, once the shopper adds a part besides the deck.

## Options beside the settings

The plugin keeps thirteen options of its own beside `cbuild_settings` and `cbuild_my_builds_endpoint` (1.9.0, above), which no setting edits: `cbuild_db_version`, `cbuild_migrations`, `cbuild_migration_lock`; from 0.3.0, `cbuild_reindex_state`, `cbuild_reindex_owed`, `cbuild_import_state` and `cbuild_import_rows`; from 0.8.0, `cbuild_endpoints`; and from 1.5.0, `cbuild_check_run` and `cbuild_check_fresh`, the Catalogue check's last run and whether the catalogue changed since (D-790); and from 1.7.0, `cbuild_picture_failed`, why the last composed picture could not be drawn (D-1108), and `cbuild_picture_bytes`, how many bytes the composed pictures' folder holds (D-1777); and from 1.10.0, `cbuild_graphic_name_key`, the secret key shoppers' graphics' stored names are made with (D-2700). Uninstall deletes each (`Options::names()`). [HOOKS.md](HOOKS.md) says what each holds, and [PRIVACY.md](PRIVACY.md) lists everything stored.
