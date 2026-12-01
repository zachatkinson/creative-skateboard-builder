# The AR options audit: what a shop might want to change (for milestone 16)

Researched on 1 December 2026, during milestone 16, for D-917: the inventory, the benchmark and the sort of the fixed values "See it at real size" will hold. Read on `m16-plan` (head `ac094cb3`): the plan (`docs/reviews/M16.md`, 30 November), the research (`docs/research/ar-2026.md`, sections 2 to 6, 10 and 14) and the decisions D-900 to D-917. No AR code is written yet, so every value is cited from the plan or a decision, not from a file in `assets/src`. Device pass 1 has not run, so three items wait on it and say so. Nothing in the code was changed. Building what earns a place belongs to the plan's items 5 to 11.

- [The test](#the-test)
- [What is configurable already](#what-is-configurable-already)
- [Inventory](#inventory)
- [Benchmark](#benchmark)
- [The sort](#the-sort)
- [Summary table](#summary-table)
- [For Zach](#for-zach)
- [Sources](#sources)

## The test

The same test as milestone 15's (`options-audit-2026.md`, "The test"). WordPress's "decisions, not options" applies. A candidate earns a home only if all three hold:

1. A real shop would want it different, not only a theme author.
2. No default can be right for every shop.
3. The cheapest home that works is used: a CSS custom property before a hook, a hook before a setting, and a kit setting only where kits differ.

Three standing rules shape the answers:

- **Feature switches** (Zach, 25 November): each optional shopper-facing feature gets a checkbox on the kit's Build tab, kept in `_cbuild_settings`, on by default. AR has its own already (D-909), on for kits saved before 1.6.0 too.
- **Updates change nothing** that a kit hadn't chosen. AR shows only inside a 3D view the kit already chose (D-476, D-690), which is why D-909 may default on.
- **The device decides, not the user agent.** Where AR shows is the feature test's answer (D-903). A value that would need the browser's name to apply is not an option here.

Wording is the special case it was in milestone 15. Every string is in the text domain, so a shop can always reword through a translation or `gettext`. A string earns more only where it is the shop's own voice to its shoppers.

One rule is AR's own: **the real size is the point** (`ar-2026.md`, section 5; D-907). A value that would let the board leave its real size fails the test before its three parts are asked.

## What is configurable already

What 1.5.0 and the plan already give a shop over the 3D view, where AR lives:

- **Kit settings** on the Build tab: Board view (`board_view`, `2d`, `3d` or `both`, D-690), The 3D view opens on (`view_3d_opens`, D-660), Trick buttons (`tricks`, D-474), and Link to this build (`build_link`, D-650), which decides what Quick Look's Share sends (D-902). The plan adds **See it at real size** (`ar`, D-909).
- **Hooks:** `cbuild_scene` sets a part's `color` and texture in the scene AR exports (HOOKS.md:874); `cbuild_composed_layer`'s `3d` answer blurs or leaves out a part's texture, which AR then shows as its colour (HOOKS.md:873, D-475).
- **CSS custom properties:** the 28 in HOOKS.md's "Styling the builder" (`HOOKS.md:906-941`), among them `--cbuild-3d-ground` and `--cbuild-maple` (D-601). The AR button is a `.cbuild-button`, so it already takes the builder's colours, corners and target size.
- **Classes,** public from 1.6.0 by the plan (`M16.md:85-88`): `cbuild-3d__ar`, `cbuild-3d__ar-note` and `cbuild-3d__ar-overlay`. A theme can style or hide each.
- **The site's own header:** a Permissions Policy without `xr-spatial-tracking` turns WebXR off for the whole site, and the button stays hidden (`ar-2026.md:213`, D-903). It does not reach Quick Look.

## Inventory

Every fixed value the plan gives the AR code, 49 in all. "Fixed at" is the plan's line or the decision that sets it; no AR code exists yet.

### Where and whether it shows (V)

| # | Value | Fixed at |
| --- | --- | --- |
| V1 | The kit's switch, `ar`, on by default and for kits saved before 1.6.0 | D-909; `M16.md:54`, `:82` |
| V2 | Offered only where the board view includes 3D, inside the open 3D view | D-909, D-910; `M16.md:15`, `:83` |
| V3 | Detection by feature alone, `isSessionSupported('immersive-ar')` first, then `relList.supports('ar')`; a rejection reads as no | D-903; `M16.md:52` |
| V4 | The button keeps its place hidden until the test, the AR chunk and (on Apple) the first USDZ are ready | D-495, D-905, D-908; `ar-2026.md:273` |
| V5 | Every Apple system the test admits: iOS and iPadOS from 15.5, visionOS, and macOS Safari if it answers yes | D-903; `M16.md:46` |
| V6 | Shown on a build whose scene assumed a size, with the usual-sizes sentence | D-912; `ar-2026.md:341` |
| V7 | Shown with a plain deck where the graphic is on a host without CORS, never hidden for it | D-905; `ar-2026.md:257-258` |
| V8 | No shop-wide switch: the plan adds no option (`M16.md:89`) | `M16.md:89` |

### Words and look (W)

| # | Value | Fixed at |
| --- | --- | --- |
| W1 | The button's words, "See it at real size" | D-912; `M16.md:58` |
| W2 | Words, not Apple's AR glyph or badge | D-912; `ar-2026.md:297` |
| W3 | The button's place: in the open 3D view, its own template `templates/builder/three-ar.php` | `M16.md:200`; `ar-2026.md:315` |
| W4 | The button's look: a `.cbuild-button` with `cbuild-3d__ar` | `M16.md:86`; `ar-2026.md:347` |
| W5 | Targets of 44 px on a phone, the button and the overlay's controls | D-907; `ar-2026.md:288` |
| W6 | The note: "Opens your camera to place the board in the room. Nothing leaves your device." | D-912; `M16.md:59` |
| W7 | The usual-sizes sentence beside the note, as the 3D view's | D-912 |
| W8 | The other-host line: "The graphic isn't shown at real size, as its image is on another site." | D-905 |
| W9 | The failure line: "The board can't be shown at real size on this device." | D-912; `M16.md:61` |
| W10 | The overlay's words: its instruction, "Starting the camera", "Point your phone at the floor", "Placed", Turn left, Turn right and Exit | D-907, D-912; `ar-2026.md:289`, `:315` |
| W11 | The overlay's look over the camera's picture: a panel with `cbuild-3d__ar-overlay`, no colours named | `M16.md:88` |
| W12 | The Build tab's label and help: "See it at real size"; "On phones that can, a button in the 3D view shows the board in the room at its real size." | D-909 |

### Quick Look and the export (Q)

| # | Value | Fixed at |
| --- | --- | --- |
| Q1 | `maxTextureSize: 2048`, the deck's rendition kept whole | D-905; `M16.md:41`; `ar-2026.md:250` |
| Q2 | `quickLookCompatible: true` | D-905; `M16.md:41` |
| Q3 | Anchoring `plane` and `horizontal`, the exporter's defaults | D-905; `ar-2026.md:344` |
| Q4 | `allowsContentScaling=0`: no pinch off the real size | D-902; `M16.md:45` |
| Q5 | `canonicalWebPageURL`: the build's link where the kit offers it, the builder page's otherwise | D-902, D-650; `M16.md:45` |
| Q6 | The hidden `<a rel="ar">` with one `<img alt="">`, not the `<model>` form | D-902 (pending device pass 1) |
| Q7 | The USDZ made ahead, when the view settles, on the main thread, only where Quick Look is | D-905; `M16.md:44` |
| Q8 | A long task over 50 ms splits the textures one per task | D-905 |
| Q9 | The ply stripes' `DataTexture` replaced by "the maple colour" for the export | D-905; `M16.md:42` |
| Q10 | A texture still loading is left out, its part in its colour | D-905 |
| Q11 | The board at rest, scaled 0.001, y up, lifted to its lowest point | D-904; `M16.md:39` |
| Q12 | No banner: no `callToAction`, `checkoutTitle`, `checkoutSubtitle`, `price`, `applePayButtonType` or `custom` | none set (`M16.md:45` names two options only). *Superseded:* Zach approved the banner on 1 December; D-1039 |
| Q13 | No lighting environment in the USDZ: Quick Look lights it from the room | `ar-2026.md:253` |

### WebXR (X)

| # | Value | Fixed at |
| --- | --- | --- |
| X1 | `hit-test` and `dom-overlay` required, `anchors` optional | D-906; `M16.md:48` |
| X2 | Never `camera-access` or `light-estimation` | D-906 |
| X3 | A reticle where the floor is hit; its look not named | D-907; `M16.md:49` |
| X4 | Placement on the floor only, at once on the first hit, refined as tracking improves | D-907; `ar-2026.md:220` |
| X5 | Turn left and Turn right by 15° each | D-907 |
| X6 | A drag turns the board too | D-907 |
| X7 | No pinch to scale | D-907 |
| X8 | Nothing moves by itself; no tricks in AR | D-907; `ar-2026.md:290` |
| X9 | The overlay holds the instruction, the Turn buttons and Exit, nothing else | D-907; `ar-2026.md:298` |
| X10 | The lifecycle: `visibilitychange` idles the controls; `end` hands the loop back and focus to the button; a lost context ends the session | D-906; `M16.md:51` |
| X11 | A device that grants no overlay refuses the session and says the failure line | D-906 |

### Data, events and limits (D)

| # | Value | Fixed at |
| --- | --- | --- |
| D1 | `cbuild:ar`, `{ kit, mode, outcome }` and nothing else | D-911; `M16.md:84` |
| D2 | `view.three.ar`, true only where the switch is on and the board view includes 3D | D-910; `M16.md:83` |
| D3 | One `blob:` at a time, revoked when the next is made and when the view closes | D-905; `ar-2026.md:318` |
| D4 | AR's chunk loaded once a test says yes, held with the 3D chunk to 200 kB gzipped | D-908 |
| D5 | The privacy paragraph and the policy sentence | D-913 |

## Benchmark

**Key:** MV is Google's model-viewer, SV Google's Scene Viewer, AQL Apple's AR Quick Look, SH Shopify, DAWN Shopify's Dawn theme, ZAK Zakeke, TK Threekit, STG Staggs, 3DV 3D Viewer by bPlugins, V3D NAVER's egjs-view3d. Each source is listed with its address and the day it was read under [Sources](#sources).

### What 2026's viewers let a site or a shop set

- **Whether AR is offered.** MV's `ar` turns it on, and `ar-modes` orders `webxr`, `scene-viewer` and `quick-look` [MV]. ZAK: "If enabled, an AR button appears on your customizer's interface" [ZAK]. 3DV: "Turn on Enable AR" per viewer [3DV]. TK sets "Exportable to AR" per model asset [TK]. SH gives a merchant no AR switch: the 3D model's editor sets lighting, background, exposure, zoom and the camera only [SH-H], and Dawn's AR button shows wherever a product has a 3D model, with no theme setting for it [DAWN].
- **Scale.** MV's `ar-scale` is `auto` (pinch resizes) or `fixed`, "always be at 100% scale" [MV]. SV's `resizable` defaults to `true` [SV]. AQL's `allowsContentScaling` "Defaults to YES" [AQL-P], and Apple's own gallery links carry `allowsContentScaling=0` [AQL-G]. ZAK lets the merchant "choose whether the product should be resizable in AR", after giving "your product's real-world height in centimeters" [ZAK]. STG can "Disable zoom of the 3D model in AR mode" [STG]. Every one defaults to resizable; the switch exists because a merchant's model may not be at real size.
- **Placement.** MV's `ar-placement` is `floor` or `wall` [MV]. SV's `enable_vertical_placement` [SV]. TK: "Horizontal is the default setting", with two vertical kinds, Apple only [TK]. ZAK: "whether to allow wall placement" [ZAK]. STG: "place on floor or stick to wall" [STG]. 3DV: "Floor or wall" [3DV]. Each is for products that hang on a wall: wall systems, art, speakers.
- **Texture size.** MV's `ar-usdz-max-texture-size`, default no limit, for the USDZ it makes on the fly [MV]. No other product found exposes it.
- **Light.** MV's `xr-environment` turns on WebXR's lighting estimation, with "Known issues: sometimes too dark, sudden updates, shiny materials look matte" [MV]. SV and AQL offer none to a web page.
- **The button.** MV's `ar-button` slot replaces it, and `::part(default-ar-button)` styles it [MV]. STG can "Customize the mobile AR button text" and change its icons [STG]. DAWN's words, "View in your space", are a locale string (`products.product.xr_button`), changed by the theme's translations, not a setting [DAWN]. SH's own docs give the button's data attributes, not its words [SH-D].
- **The button before support is known.** DAWN keeps the button's place with `visibility: hidden` while `data-shopify-xr-hidden` is on it [DAWN], as D-495 does here.
- **Desktop.** 3DV: "Desktop visitors: Scan a QR code to open the model on their phone" [3DV]. STG can "Display AR icon on desktop to inform users AR mode is available on mobile device" [STG].
- **Share and the way back.** AQL's `canonicalWebPageURL` is "An optional canonical web page URL for the 3D content that will be shared" [AQL-P]; V3D passes it as a URL option, "If null is given, the USDZ file will be shared" [V3D]. SV's `link` puts a button in its UI to a page, and `title` names the model [SV].
- **A banner that sells.** AQL can show an Apple Pay button or a custom action, "like adding a previewed item to a shopping cart", with `callToAction`, `checkoutTitle`, `checkoutSubtitle` and `price`, or a whole banner from `custom` HTML at `customHeight` `small`, `medium` or `large`; a tap sends `_apple_ar_quicklook_button_tapped` to the anchor [AQL-B]. MV passes these through and fires `quick-look-button-tapped` [MV]; V3D lists every one [V3D].
- **Events.** MV fires `ar-status` (`not-presenting`, `session-started`, `object-placed`, `failed`) and `ar-tracking`, and exposes them as attributes for CSS [MV].
- **The WebXR overlay.** MV's `exit-webxr-ar-button` slot and `::part(default-exit-webxr-ar-button)` replace or style Exit [MV]. No product found lets a shop change the reticle, the turn step or the placement flow.

### What their users ask for

- **Turning AR off on a product:** "Disabling Apple's Automatic AR Quicklook?" and "How do I use the augmented reality option in a model?" [3DV-S].
- **Wall placement in Quick Look:** model-viewer's "ar-placement ignored on quick look" (#3989, opened 6 December 2022), still referenced by a wall-system builder on 2 November 2026 [MV-3989].

Nothing found asks for a different texture size, turn step, reticle or Share link, or for light estimation.

## The sort

Each item keeps its inventory number; the two the benchmark raised are N1 and N2.

### Kit settings (one, already planned)

- **V1. See it at real size.** The plan's `ar` (D-909), on by default and for old kits. The benchmark agrees that whether AR is offered is a per-product choice [ZAK], [3DV], [TK], and 3DV's users ask for it [3DV-S]. Nothing is added beside it: every other value below fails the test. It is public API the plan already lists (`M16.md:82`).

### Shop settings (none)

- **V8. No shop-wide switch.** A shop with many kits turns AR off kit by kit, as it does the 3D view, which has no shop-wide switch either. A shop that wants WebXR off everywhere already has the Permissions Policy (`ar-2026.md:213`). Shopify, the one platform-wide benchmark, has no AR setting at all [SH-H], [DAWN].

### CSS custom properties (none new; two values use existing ones)

- **W4. The button's look.** A `.cbuild-button`, so `--cbuild-accent`, `--cbuild-radius`, `--cbuild-target` and the focus ring's two properties already reach it, and `cbuild-3d__ar` lets a theme set more. MV's `::part(default-ar-button)` is the same idea for a shadow root [MV]. The research's first guess holds (`ar-2026.md:347`).
- **W11. The overlay's panel over the camera.** The plan names no colours. Use `--cbuild-ground` and `--cbuild-on-ground` (`HOOKS.md:929-930`), the phone bar's pair, chosen to contrast with each other whatever the theme, since the camera's picture behind the panel can be any colour. No new property: the overlay is the phone bar's kind of surface, a panel over moving content. Evidence: MV styles its Exit by part, not by a property of its own [MV]. **Ours.**

### Hooks (none new)

- **W1. The button's words, kept in the text domain,** not a `cbuild_kit_text` key. The research's first guess was a key "if the audit finds shops would say it their way" (`ar-2026.md:346`). It doesn't pass the test's second part: "See it at real size" is true on every kit, since the size is the scene's own (D-904), and it names the feature as the Build tab's switch does (W12), so a shop's own words would leave the switch and the button saying different things. View in 3D, its sibling, has no key either (milestone 15's C6 kept the 3D view's words fixed). STG offers the text [STG]; DAWN, Shopify's own reference theme, rewords by translation alone [DAWN]; MV's slot is a developer's tool [MV]. A shop that says "See it in your room" uses `gettext`. Taking the key would add public API (a new `$field` for `cbuild_kit_text`), so it is listed under For Zach.

### Fixes, not options (four)

- **X5. One turn step.** AR's Turn buttons turn by 15° (D-907), and the 3D view's arrow keys and Turn buttons by `Math.PI / 12` (`three/stage.ts:94`), also 15°. Import the 3D view's `KEYS.turn` in the AR chunk rather than writing 15 again, so the two can't drift. Not public.
- **Q9. The deck's edge in AR as in the view.** D-905 gives the stripes "the maple colour" for the export. The 3D view's edge stays in its plies whatever `--cbuild-maple` says (`HOOKS.md:941`; `three/parts.ts:208` draws it on `COLOURS.maple`, `:50`). Make a canvas copy of the stripes at export, which `imageToCanvas()` accepts and `ar-2026.md:249` already names, so the edge in the room matches the view. If device pass 1's long task leaves no room for it, keep a flat colour and take the plies' own `COLOURS.maple`, not `--cbuild-maple`. Not public; amends D-905.
- **W6. The note on a Mac** (after device pass 1). If macOS Safari answers yes to `relList.supports('ar')`, the button shows there (D-903), and Apple's gallery says a click on a Mac downloads the USDZ [AQL-G], so "Opens your camera to place the board in the room" would be false. Show a second wording with `(any-pointer: coarse)` as the 3D view's keys line already does by pointer (`templates/builder/three.php:40`, D-589), such as "Opens the board at its real size." Device pass 1 says whether it is needed. Not public.
- **N2. Revealable artwork in AR.** HOOKS.md tells a plugin whose shopper can reveal a part's artwork, such as Mature Content, to answer `cbuild_composed_layer`'s `3d` with `as_is` and blur `.cbuild-3d__canvas` by the part's classes (`HOOKS.md:873`, `:1046`, D-468). AR exports the scene's textures, so that artwork would show unblurred in Quick Look and WebXR, where no CSS reaches (`ar-2026.md:355`). The cheapest home is CSS the plugin already writes: the stage holds both the canvas and the button, so `.cbuild-3d__stage:has(.cbuild-3d__canvas.<class>) .cbuild-3d__ar { display: none }` hides AR for that build. The fix is a sentence in HOOKS.md's D-468 paragraph, the same in the 1.6.0 changelog, and a browser test that such a rule hides the button and the store never shows it again. It adds no API; it documents classes the plan already makes public. A hook such as `cbuild_ar_offered` would do the same at the cost of a public item and a request each view, so it fails part 3.

### Kept fixed, each with its reason

- **V2. Only inside the 3D view.** AR is a step out of it (D-901); with no 3D view, there's no scene to export.
- **V3. Feature tests, WebXR first.** The project's rule and both platforms' guidance (D-903). Order matters only on a device that has both; none is known.
- **V4. Hidden in place until ready.** D-495; DAWN does the same with `visibility: hidden` [DAWN].
- **V5. Every Apple system the test admits.** Choosing by system would read the user agent (D-903). W6's fix covers a Mac.
- **V6. Shown with usual sizes.** The deck's width and length are never assumed, and the note says what is (`ar-2026.md:341`).
- **V7. Shown with a plain deck.** The size, the point, is still right (D-905); hiding the button would punish a shop on a CDN.
- **W2. No Apple glyph.** Apple's HIG reserves it for ARKit, and the same button opens ARCore (D-912).
- **W3. The button's place.** Templates are not for overriding (`HOOKS.md:907`); `cbuild-3d__ar` lets a theme move it with CSS.
- **W5. 44 px targets.** The builder's own line, above WCAG's 24 px (`ar-2026.md:288`).
- **W7, W8, W9. The usual-sizes sentence, the other-host line and the failure line.** Plain facts the view must keep true, reworded by translation, as milestone 15 kept the 3D view's note (C6).
- **W10. The overlay's words.** Instructions and status for WCAG 4.1.3; generic words a translation rewords.
- **W12. The switch's label and help.** Admin words, by translation.
- **Q1. 2048-pixel textures** (pending device pass 1's long task). One right answer: the deck's rendition is about 419 by 1,626 pixels (D-475), so 2048 keeps it whole and anything larger adds nothing. MV exposes the size because a merchant's models vary [MV]; ours are drawn from one rendition. If pass 1's longest task is over 50 ms, D-905 already splits the work per task rather than shrinking the image.
- **Q2. `quickLookCompatible: true`.** A correctness flag for Quick Look's texture transform, not a look.
- **Q3 and X4. The floor only.** A complete board stands on its wheels; every kit builds a complete. Every benchmark offers a wall [MV], [SV], [TK], [ZAK], [STG], [3DV], and the asks come from wall systems and art [MV-3989]. A deck sold to hang is a deck, not a build; if a shop sells kits for the wall, it is a feature for later, with its own anchoring and lift.
- **Q4 and X7. No scaling.** The rule above. Every benchmark defaults to resizable and offers fixed as a choice [MV], [SV], [AQL-P], [ZAK], [STG]; ours is exact by construction (D-904), so the choice has one right answer.
- **Q5. What Share sends.** It follows the kit's Link to this build (D-650), so it already has its switch; AQL's default, the file, is worse for a shop [AQL-P], [V3D].
- **Q6. The `<img>` anchor** (pending device pass 1). D-902 settles it on evidence, not as an option.
- **Q7, Q8, Q10, D3, D4. When and how the export runs.** Performance, held by D-905 and D-908; nothing a shop sees.
- **Q11. The export root.** Arithmetic on the scene (D-904), unit tested to 0.5 mm.
- **Q13. No lighting environment.** Quick Look lights the board from the room; Apple documents a way to set one in the file ("Specifying a lighting environment in AR Quick Look", listed beside [AQL-B]), not read here and not needed.
- **X1, X2. The session's features.** Each required one carries a WCAG need or the placement (D-906). `light-estimation` stays off: MV's own docs list its known issues [MV], and it is another three example module.
- **X3. The reticle.** No benchmark exposes it. It is drawn in WebGL over any floor, so the plan should fix one look that reads on light and dark floors: a flat ring in two bands, light and dark, as the focus ring is (`--cbuild-focus` and `--cbuild-focus-contrast`), at the board's width so it shows the board's footprint. **Ours.**
- **X6. Drag and buttons.** WCAG 2.5.7 (D-907).
- **X8. Nothing moves by itself.** WCAG 2.3.3, followed as the builder does; tricks in the room would leave the board off its wheels.
- **X9. A bare overlay.** Apple's HIG, "hide unnecessary app UI" (`ar-2026.md:298`).
- **X10, X11. The lifecycle and a refused overlay.** The WebXR Device API's own events, and WCAG (D-906).
- **D1. `cbuild:ar`'s detail.** Kit, mode and outcome only, by Zach's rule of 30 November (D-911). MV's `ar-status` reports more states [MV]; placement and tracking aren't needed by a shop's analytics and would say more about the shopper's room than the plugin should send.
- **D2. `view.three.ar`.** Derived, not set.
- **D5. The privacy text.** The law's duty (D-913).

### For the owner

- **Q12. An Add to cart banner in Quick Look.** AQL can show "Add to cart" in the room and tell the page when it is tapped [AQL-B]; MV and V3D pass it on [MV], [V3D]. It would be the one AR option a shop might sell with. Not for 1.6.0: the build must be complete and pass every rule before it is added, which a banner tap can't show; the price in the banner would be a second place the price is written; and whether the banner works on a `blob:` is not proved (WebKit 271701 breaks Apple Pay's options there, and the custom banner's status rests on that bug's reporter, `ar-2026.md:122`). Recommendation: a feature for later, after device pass 2, if Zach wants it.
- **N1. A hint on desktop.** 3DV shows a QR code for the phone [3DV]; STG an icon saying AR is on mobile [STG]. Here the button shows only where AR works (D-903), and the build's link with Copy link already carries a build to a phone (D-650). A QR code would need code or a dependency to draw it. Recommendation: not now; a line in the 3D view's note ("On a phone, you can see it at real size") could come later without an option.

## Summary table

| # | Item | Fixed at | Home | Reason | Evidence |
| --- | --- | --- | --- | --- | --- |
| V1 | See it at real size | D-909 | Kit setting (planned, `ar`) | Per-product choice | [ZAK], [3DV], [TK], [3DV-S] |
| W4 | The button's look | `M16.md:86` | Existing CSS properties and class | It is a `.cbuild-button` | [MV] |
| W11 | The overlay's panel | `M16.md:88` | Existing `--cbuild-ground`, `--cbuild-on-ground` | A panel over moving content, as the bar | [MV] |
| W1 | The button's words | D-912 | Kept fixed (translation) | True on every kit; matches the switch | [STG], [DAWN], [MV] |
| X5 | Turn step | D-907 | Fix: share `KEYS.turn` | Both are 15°; one constant | `stage.ts:94` |
| Q9 | Edge stripes in the export | D-905 | Fix: canvas copy of the plies | The view's edge stays in its plies | `HOOKS.md:941` |
| W6 | The note on a Mac | D-912 | Fix after pass 1: `any-pointer` wording | A Mac downloads the file | [AQL-G] |
| N2 | Revealable artwork in AR | `HOOKS.md:1046` | Fix: document the CSS that hides the button | AR shows what CSS blurs | D-468 |
| V2 | Only in the 3D view | D-909 | Kept fixed | No scene without it | D-901 |
| V3 | Feature tests | D-903 | Kept fixed | Project rule; platform guidance | `ar-2026.md` 9 |
| V4 | Hidden in place | D-495 | Kept fixed | No layout shift | [DAWN] |
| V5 | Apple systems | D-903 | Kept fixed | No user agent | D-903 |
| V6 | Usual sizes | D-912 | Kept fixed | Width and length never assumed | `ar-2026.md:341` |
| V7 | Plain deck | D-905 | Kept fixed | The size is still right | D-905 |
| V8 | Shop-wide switch | `M16.md:89` | Kept none | Kit switches; Permissions Policy | [SH-H], [DAWN] |
| W2 | No Apple glyph | D-912 | Kept fixed | Apple's rule | HIG |
| W3 | Button's place | `M16.md:200` | Kept fixed | Templates not for overriding | `HOOKS.md:907` |
| W5 | 44 px targets | D-907 | Kept fixed | The builder's line | WCAG 2.5.8 |
| W7 | Usual-sizes sentence | D-912 | Kept fixed (translation) | A fact the view keeps | M15 C6 |
| W8 | Other-host line | D-905 | Kept fixed (translation) | A fact | M15 C6 |
| W9 | Failure line | D-912 | Kept fixed (translation) | A fact | M15 C6 |
| W10 | Overlay's words | D-907 | Kept fixed (translation) | Generic instructions | WCAG 4.1.3 |
| W12 | Switch's label and help | D-909 | Kept fixed (translation) | Admin words | None needed |
| Q1 | 2048 px textures | D-905 | Kept fixed (pending pass 1) | The rendition's own size | [MV] |
| Q2 | `quickLookCompatible` | D-905 | Kept fixed | Correctness | None needed |
| Q3 | Horizontal anchoring | D-905 | Kept fixed | A complete stands on a floor | [MV], [TK], [MV-3989] |
| Q4 | No scaling in Quick Look | D-902 | Kept fixed | The real size is the point | [AQL-P], [AQL-G], [ZAK], [STG] |
| Q5 | What Share sends | D-902 | Kept fixed (follows D-650) | Already has its switch | [AQL-P], [V3D] |
| Q6 | `<img>` anchor | D-902 | Kept fixed (pending pass 1) | Decided on evidence | `ar-2026.md` 3 |
| Q7 | Export on settle | D-905 | Kept fixed | User activation | `ar-2026.md` 2 |
| Q8 | 50 ms long task | D-905 | Kept fixed | Long Tasks definition | `ar-2026.md` 12 |
| Q10 | Loading texture left out | D-905 | Kept fixed | As the 3D view | F1 |
| Q11 | Export root | D-904 | Kept fixed | Arithmetic | D-904 |
| Q12 | Quick Look banner | none | Owner's call; recommend later | Completeness and price; blob untested | [AQL-B], [MV], [V3D] |
| Q13 | No lighting environment | `ar-2026.md:253` | Kept fixed | The room lights it | [AQL-B] (see also) |
| X1 | Session features | D-906 | Kept fixed | WCAG and placement | WebXR |
| X2 | No camera, no light | D-906 | Kept fixed | Privacy; known issues | [MV] |
| X3 | Reticle | D-907 | Kept fixed; two-band ring | Reads on any floor | None found |
| X4 | Floor only | D-907 | Kept fixed | A complete stands on a floor | [MV], [SV], [ZAK], [STG], [3DV] |
| X6 | Drag and buttons | D-907 | Kept fixed | WCAG 2.5.7 | WCAG |
| X7 | No pinch | D-907 | Kept fixed | The real size is the point | [MV], [SV] |
| X8 | Nothing moves by itself | D-907 | Kept fixed | WCAG 2.3.3 | WCAG |
| X9 | Bare overlay | D-907 | Kept fixed | HIG | HIG |
| X10 | Lifecycle | D-906 | Kept fixed | The API's events | WebXR |
| X11 | No overlay, no session | D-906 | Kept fixed | WCAG 2.5.7, 4.1.3 | WCAG |
| D1 | `cbuild:ar` detail | D-911 | Kept fixed | Zach's rule | [MV] |
| D2 | `view.three.ar` | D-910 | Kept fixed | Derived | None needed |
| D3 | One blob at a time | D-905 | Kept fixed | Memory | None needed |
| D4 | AR chunk and budget | D-908 | Kept fixed | Budget | None needed |
| D5 | Privacy text | D-913 | Kept fixed | GDPR, PIPEDA | D-913 |
| N1 | Desktop hint or QR | none | Owner's call; recommend not now | The link already carries a build | [3DV], [STG] |

**Counts.** 49 values inventoried and two raised by the benchmark (N1, N2), 51 in all: one kit setting, already planned (V1); no shop setting; no new CSS property, with two values on existing ones (W4, W11); no new hook; four fixes (X5, Q9, W6, N2), one of them after device pass 1; 42 kept fixed or kept none, two of them pending device pass 1 (Q1, Q6); and two for the owner (Q12, N1).

**Nothing here adds public API** beyond what the plan already lists (`_cbuild_settings.ar`, `view.three.ar`, `cbuild:ar` and the three classes, `M16.md:78-89`). N2 adds a sentence to HOOKS.md's D-468 paragraph and a changelog line, no item. Two alternatives would add public API and are not recommended: a `cbuild_kit_text` field for the button's words (W1), and a filter for whether a build offers AR (N2). Nothing public is renamed or removed.

## For Zach

1. **The button's words stay in the text domain** (W1), not a `cbuild_kit_text` key as the research first guessed. They are true on every kit and match the switch's label. A key would be public API with `@since 1.6.0`; say if you'd rather have it.
2. **Revealable artwork shows unblurred in AR** (N2) for a plugin that blurs by class, as HOOKS.md tells it to. I'd document the CSS that hides the button for such a build and test it, rather than add a hook.
3. **An Add to cart banner in Quick Look** (Q12) is the one AR option that could sell. I'd leave it for later: a banner tap can't check the build is complete, and its working on a `blob:` isn't proved.
4. **The deck's edge in AR** (Q9): a canvas copy of the plies, so AR matches the view, in place of D-905's flat maple. A small amendment to D-905.
5. **Two items wait on device pass 1:** whether a Mac shows the button, which decides W6's second wording, and the export's long task, which Q1's 2048 rests on.

## Sources

Every page was read on 1 December 2026 unless it says otherwise.

- [MV] Google, `<model-viewer>` documentation: <https://modelviewer.dev/docs/>, its Augmented Reality section (attributes `ar`, `ar-modes`, `ar-scale`, `ar-placement`, `ios-src`, `ar-usdz-max-texture-size`, `xr-environment`; CSS `ar-status`, `ar-tracking`; events `ar-status`, `ar-tracking`, `quick-look-button-tapped`; slots `ar-button`, `exit-webxr-ar-button`; parts `default-ar-button`, `default-exit-webxr-ar-button`; `canActivateAR`, `activateAR()`). The page is drawn from `packages/modelviewer.dev/data/docs.json` in <https://github.com/google/model-viewer>, read at its default branch the same day. Examples: <https://modelviewer.dev/examples/augmentedreality/>.
- [MV-3989] model-viewer issue #3989, "ar-placement ignored on quick look": <https://github.com/google/model-viewer/issues/3989> (opened 6 December 2022; referenced by a commit of 2 November 2026).
- [SV] Google, Scene Viewer: <https://developers.google.com/ar/develop/scene-viewer> (last updated 31 October 2024): `mode`, `link`, `title`, `sound`, `resizable`, `enable_vertical_placement`, `disable_occlusion`.
- [AQL-B] Apple, "Adding an Apple Pay Button or a Custom Action in AR Quick Look": <https://developer.apple.com/documentation/arkit/adding-an-apple-pay-button-or-a-custom-action-in-ar-quick-look>: `applePayButtonType`, `callToAction`, `checkoutTitle`, `checkoutSubtitle`, `price`, `custom`, `customHeight`, the `message` event.
- [AQL-P] Apple, `ARQuickLookPreviewItem`: <https://developer.apple.com/documentation/quicklook/arquicklookpreviewitem>: `allowsContentScaling` ("Defaults to YES"), `canonicalWebPageURL`. Also read: "Previewing a Model with AR Quick Look", <https://developer.apple.com/documentation/arkit/previewing-a-model-with-ar-quick-look>, which names scaling and sharing but gives the web's fragment options no page of their own.
- [AQL-G] Apple, AR Quick Look gallery: <https://developer.apple.com/quick-look-gallery/>: "click a model on Mac to download the USDZ file"; its banner examples carry `allowsContentScaling=0`.
- [SH-D] Shopify, "Support product media": <https://shopify.dev/docs/storefronts/themes/product-merchandising/media/support-media>: the Shopify-XR library, `data-shopify-xr`, `data-shopify-model3d-id`, `data-shopify-title`, `data-shopify-xr-hidden`.
- [SH-H] Shopify Help Center, "Configuring 3D models without code": <https://help.shopify.com/en/manual/online-store/images/3d-images>: lighting, environment, background, exposure, camera; no AR option.
- [DAWN] Shopify's Dawn theme, <https://github.com/Shopify/dawn> at `779b283` (16 November 2026): `locales/en.default.json:181-182` ("View in your space"), `snippets/product-media-gallery.liquid:160-171`, `assets/component-product-model.css:13-15` (`visibility: hidden`), and `config/settings_schema.json` and `sections/main-product.liquid` (no AR setting found).
- [ZAK] Zakeke, "3D Preview and Augmented Reality": <https://zakeke.zendesk.com/hc/en-us/articles/360011939619-3D-Preview-and-Augmented-Reality>.
- [TK] Threekit, "AR Settings": <https://community.threekit.com/platform-documentation/project-data/augmented-reality/ar-settings> (the page says "Last updated 3 years ago").
- [STG] Staggs, "Customizing the 3D configurator viewer options": <https://staggs.app/docs/customizing-3d-configurator-viewer-options/> (updated 26 October 2024), its "AR support" section.
- [3DV] 3D Viewer by bPlugins: <https://wordpress.org/plugins/3d-viewer/> (features; changelog 1.5.0, 3 September 2024, "AR Feature").
- [3DV-S] 3D Viewer support, page 1: <https://wordpress.org/support/plugin/3d-viewer/>.
- [V3D] NAVER, egjs-view3d, `quickLook` options: <https://naver.github.io/egjs-view3d/docs/options/ar/quickLook>.
- The plan and its decisions, on `m16-plan` (`ac094cb3`): `docs/reviews/M16.md`, `docs/research/ar-2026.md`, `docs/DECISIONS.md` D-900 to D-917, `docs/HOOKS.md`, `templates/builder/three.php`, `assets/src/builder/three/stage.ts`, `assets/src/builder/three/parts.ts`.
- Milestone 15's audit, the model for this one: `docs/research/options-audit-2026.md`.
- **Not confirmed from a primary source:**
  - `canonicalWebPageURL` as a URL fragment on the web. Apple documents it as an app's `ARQuickLookPreviewItem` property [AQL-P]; its use in a web link rests on V3D's option table [V3D], model-viewer's source (`ar-2026.md`, section 2) and secondary write-ups. `allowsContentScaling=0` in a link is shown by Apple's gallery [AQL-G] but has no documentation page of its own.
  - Whether Quick Look's `callToAction` banner works on a `blob:` address (Q12). WebKit 271701 concerns Apple Pay's options; nothing read says either way for the custom action.
  - Shopify's AR button in themes other than Dawn, and whether Shopify's own admin has an AR setting not on the Help Center page read.
  - Zakeke's "faster AR conversion (client-side)": named on its page, not explained.
  - Apple's "Specifying a lighting environment in AR Quick Look": its title only, from [AQL-B]'s See also.
  - Threekit's page may be out of date; its own footer says three years.
  - Support forums of Zakeke, Threekit and Staggs, which need accounts or have none public, were not read.
