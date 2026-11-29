# Milestone 16: At real size (1.6.0), the plan's draft

**A draft, written on 29 November 2026 while milestone 15 finishes, and revised the same day with Zach's decisions.** `/plan-milestone 16` turns it into `docs/reviews/M16.md` once v1.5.0 is tagged, with M15's carry-overs, Cowork's review of 1.5.0 and the pins in force then. No code is written before Zach answers the questions at the end. The research behind it is `docs/research/ar-2026.md`, which marks each recommendation as a published standard or the project's own choice.

## Plan

Issue #140, from Cowork's competitor review of 24 November, and `docs/research/plan-after-1-2.md`, "Milestone 15: At real size" (renumbered 16 when Zach made the admin milestone 15 on 26 November). The roadmap's table names it "At real size: AR from the 3D scene (#140)", with no entry of its own (Zach, 24 November). Its open issues are #140 alone on 29 November.

**Zach's decisions of 29 November,** written into this draft and the research:

1. **AR is milestone 16, before Module A.** The custom artwork module waits on the shop owner's answers.
2. **The routes:** on Apple devices, a USDZ made on the device by three's `USDZExporter`, opened in AR Quick Look; on Android, WebXR `immersive-ar` on the existing three.js scene. Scene Viewer is out (it needs a hosted file). No new dependency; model-viewer stays rejected. **Our three.js 3D view stays the inline view in every browser**, with its trick buttons, the named camera places (D-660), reduced motion and the written description. The `<model>` element is not the inline view; an inline `<model>` view is a later option, recorded with why it isn't taken now.
3. **Safari 27 corrects the research** (it shipped with iOS 27 on 14 September 2026, with the `<model>` element on iOS, iPadOS and macOS), and the Quick Look entry is decided on evidence.
4. **The iPhone proof covers iOS 27 and iOS 26,** and the plan states which versions get the button.
5. **A per-kit switch,** "See it at real size", on by default for existing kits too, shown wherever the board view includes 3D, with an options audit of AR's fixed values after the proof.
6. **Another host's deck graphic** goes into the USDZ as a plain deck, with one line saying so.
7. **Every killable mutant killed,** StrykerJS and Infection, not only the floors.
8. **The research is linked** from the ROADMAP's row for 16 and from `plan-after-1-2.md`.

**It depends on milestone 15's board view** (`docs/reviews/M15.md`, "Board view"): `board_view` (`2d`, `3d`, `both`) in `_cbuild_settings` replaces the 3D view checkbox. It must land in 1.5.0 before this milestone starts, since the AR switch shows wherever the board view includes 3D and the state's `view.three.ar` reads it. If it slips, this milestone waits for it rather than building on `view_3d`.

### What it builds

**First, the proof on real phones** (#140: "Prove this on a real iPhone first"). A static fixture page, built from the 3D chunk with the contract's fixture scene and no wp-env, served from the Mac to the phones:

- **On iOS 27 and on iOS 26,** Safari opens a USDZ made in the page from a `blob:` address in Quick Look, through a hidden `<a rel="ar">` holding one `<img>`, with `#allowsContentScaling=0` and `canonicalWebPageURL`;
- **on iOS 27 only, the other form too:** `<a rel="ar">` around a hidden `<model>` and around an offscreen one, each with the same blob, to record whether either opens and how; the `<img>` form is the plan unless it fails where the `<model>` form works (research, section 3);
- it opens after the export has been made ahead, and after an export awaited inside the press;
- the deck's graphic, the grip and a wheel face draw the right way round, and a deck whose graphic can't be read comes out plain;
- what `relList.supports('ar')` and `'HTMLModelElement' in window` say in Safari, Chrome and an in-app browser on the iPhone, and in Safari 27 on a Mac;
- the file's size, the export's time and its longest main-thread task on each iPhone;
- on the Android phone, Chrome's `immersive-ar` session with `hit-test` places the fixture board, and the overlay's Turn buttons and Exit work.

If Quick Look fails on both forms, Android only, with Zach's OK, and the plan is cut to match.

**Then the options audit of AR's fixed values,** as M15's was (`docs/research/options-audit-2026.md` is the model): the inventory, a benchmark, and the sort by its three-part test into kit setting, shop setting, hook, CSS property or kept fixed with a reason. The candidates and a first guess for each are in the research, section 14: AR on kits whose scene assumed a size, the texture size, turning the board in AR, placement, pinch to scale, the button's words, the button's look, light estimation and what Share sends. A new hook or key it proposes is public API, brought to Zach before it is built.

**#140, "See it at real size":**

- **One export root,** in the chunk: the stage's board at rest (no trick pose), scaled 0.001 into metres, y up, lifted so its lowest point is the floor. Quick Look and WebXR both take it.
- **iPhone and iPad, Quick Look:**
  - three's `USDZExporter` (in the approved `three`) with `quickLookCompatible: true` and `maxTextureSize: 2048`;
  - the ply stripes' `DataTexture` swapped for the export, since the exporter can't read one;
  - a deck graphic the canvas can't read (another host without CORS, F54, D-592) left out, so the deck is plain, with the line "The graphic isn't shown at real size, as its image is on another site." beside the button;
  - made when the view settles after a change, on the main thread (the exporter makes its canvases with `document.createElement`, so a Worker can't run it), only where Quick Look is available, and the old `blob:` revoked;
  - the visible button clicks a hidden `<a rel="ar">` holding one `<img alt="">`, both the server's markup, at `blob:…#allowsContentScaling=0&canonicalWebPageURL=<link>`, the link being the build's where the kit offers Link to this build (D-650), the builder page's otherwise;
  - on every iOS version where the feature test says yes: proved on iOS 27 and 26, which ran on 91.4 % of iPhones at the end of October 2026 (TelemetryDeck); iOS 15.5 to 18, about 8 %, shown untested on model-viewer's evidence; before 15.5 the board can be pinched off its size (WebKit 226265), under 1 %, and not worth a user-agent check.
- **Android, WebXR:**
  - an `immersive-ar` session on the 3D view's own renderer, requested inside the press (transient activation), `hit-test` required, `anchors` and `dom-overlay` optional, never `camera-access` or `light-estimation`;
  - a reticle on the floor, a tap to place at once (Apple's HIG: place immediately and refine), a drag to turn **and Turn left and Turn right buttons** (WCAG 2.5.7), no pinch to scale;
  - the DOM overlay, the server's template: the instruction and status in a live region (4.1.3), the Turn buttons and Exit;
  - the lifecycle: controls idle while `visibilityState` isn't `visible`; on `end`, from any cause, the stage's loop handed back and focus returned to the button; a lost WebGL context ends the session and leaves the 3D view's own fallback (D-494);
  - the stage's on-demand loop paused, frames from `renderer.setAnimationLoop()` during the session.
- **No button where neither is available,** by feature tests alone: `isSessionSupported('immersive-ar')`, then `relList.supports('ar')`. The button sits in the open 3D view's controls and keeps its place hidden until a test says yes, as "View in 3D" does (D-495).
- **The kit's switch, "See it at real size"** (`feature-switches-per-kit`): a checkbox on the Build tab in "Shown in the builder", beside Trick buttons and The 3D view opens on, kept as `ar` in `_cbuild_settings`, on by default **and on for kits saved before 1.6.0**. It departs from D-476's pattern (a heavy feature off for old kits) because AR adds nothing until the 3D view is open, which D-476 already leaves off on old kits; the decision says so. Shown wherever the board view is `3d` or `both`: with a script as the board view changes, as Trick buttons does (D-609); with none, once the kit is saved with 3D. On the admin kit (DataForm, `docs/ADMIN-KIT.md`) and its no-script form alike, the server deciding every save: only a boolean stored, a form without it keeps the kit's.
- **Assumed sizes:** where the scene used usual sizes (`scene.assumed`), the button's note says "with usual sizes where a part lists none", as the 3D view's does, unless the options audit finds otherwise.
- **The copy:** the button, its note, the other-host line, the overlay's words and the failure line, through the text domain, in English and French. Words, not Apple's AR glyph, since the glyph is for ARKit alone and the same button opens ARCore on Android (Apple HIG).
- **Privacy text:** `docs/PRIVACY.md`'s paragraph and the suggested policy's sentence: the camera's picture stays on the phone; the site doesn't receive, keep or send it (GDPR Articles 4(2) and 25; PIPEDA Principles 4 and 8).

**Owed work in this milestone's GitHub milestone:** none besides #140 on 29 November. M15's carry-overs and Cowork's 1.5.0 findings join at `/plan-milestone 16`.

### Spec sections it touches

- **The picture,** "Ready for 3D": a line for "At real size", built from the same scene with no model file, and the inline view staying ours in every browser.
- **The kit's Build tab:** the switch, and its place beside the board view.
- **Privacy and data handling:** the camera stays with the browser; nothing leaves the device. `docs/PRIVACY.md` and the suggested policy text gain a sentence each.
- **Security, performance and compatibility:** WebXR needs HTTPS; the 3D chunk's budget line holds the exporter; INP for the press.
- **Testing and accessibility:** the stubbed `navigator.xr`, the overlay under axe, the mutation rule.
- `docs/UX-RESEARCH.md`'s "AR adds little" (Scene Viewer shows a downloaded file, not the build) gets a note: this AR is the shopper's own build, made on the phone.

### The public API it adds

Each in `docs/HOOKS.md` with `@since 1.6.0`, `docs/SETTINGS.md` where it is a setting, and the API snapshot:

- **In `_cbuild_settings`:** `ar`, on by default, and on for a kit saved before 1.6.0. It matters only where `board_view` includes 3D.
- **The state route's view:** `view.three.ar` (the kit's switch and the board view's 3D), in `schema/state.json`, so `npm run types` regenerates the types. An addition, nothing renamed.
- **Builder classes:** `cbuild-3d__ar` on the button and `cbuild-3d__ar-overlay` on the overlay.
- **A DOM event, proposed:** `cbuild:ar` with `{ mode: 'quick-look' | 'webxr', placed }`, beside `cbuild:pick` and `cbuild:added`, for a shop's own analytics under its own consent. Question 4.
- **Whatever the options audit proposes** (a `cbuild_kit_text` key for the button's words, say), brought to Zach first.

No table, meta key or hook is added by the plan as it stands, and nothing public is renamed or removed.

### Installed source to check

| Named here | Where | Note |
| --- | --- | --- |
| `USDZExporter` | `node_modules/three/examples/jsm/exporters/USDZExporter.js` (0.187.0) | `parseAsync()` options at 196-207; the awaited `toBlob()` at 296-314; `buildHeader()` at 440-456; `imageToCanvas()` at 393, its `document.createElement` at 407; the double-sided warning at 1117 |
| fflate | `node_modules/three/examples/jsm/libs/fflate.module.js` | MIT, inside three; `zipSync`, and `unzipSync` for the unit test |
| `WebXRManager` | `node_modules/three/src/renderers/webxr/WebXRManager.js` | `setSession()` at 409, `makeXRCompatible()` at 428, `setReferenceSpaceType()` at 310, `setAnimationLoop()` at 1029 |
| `WebGLRenderer.setAnimationLoop()` | `node_modules/three/src/renderers/WebGLRenderer.js:1613` | hands the loop to XR while presenting |
| `board_view` | M15's `KitSettings` and `schema/kit-settings.json` | read, not `view_3d`, once 1.5.0 is tagged |
| `wp_add_privacy_policy_content()` | WordPress 7.1.x, in wp-env | the policy text's new sentence |
| The browsers' APIs | Chrome on the Android phone; Safari 27 and 26 on the iPhones | `isSessionSupported`, `requestHitTestSource`, `createAnchor`, `domOverlayState`, `visibilityState`; `relList.supports('ar')`; `HTMLModelElement` |

No new WordPress or WooCommerce hook. If three has moved past 0.187.0 by then, the pin stays unless the plan says why (D-490).

### Decisions I expect to record

From the next free number when the plan is written:

- **USDZ and WebXR from three, not model-viewer,** with the sizes measured in the research (Zach).
- **No Scene Viewer:** it needs a hosted file and can't read a `blob:` (Zach).
- **Our WebGL view inline in every browser, not `<model>`,** and the inline `<model>` as a later option: two inline renderers to keep in step, and the trick buttons, camera places, reduced motion and description lost (Zach).
- **The `<img>` anchor on every iOS, not the `<model>` anchor,** with the proof's iOS 27 result.
- **Which iOS versions get the button,** by feature test, with the adoption figures.
- **Feature tests only,** and the two known false answers they leave (Chrome on iOS, some in-app browsers).
- **The USDZ made ahead,** when the view settles, on the main thread, with the measured longest task.
- **The export root's floor:** the lowest point of the board is the origin.
- **The texture size in the USDZ,** 2048, the stripes replaced, and a plain deck for another host's graphic (Zach), with no button as the alternative not taken.
- **Turn buttons beside the drag** in WebXR, for WCAG 2.5.7.
- **The switch on for existing kits,** against D-476's pattern, and why (Zach).
- **A stubbed `navigator.xr`,** not IWER, for the browser tests.
- **The ruler check's protocol,** with the phone's own Measure reading as a control.
- **The options audit's sort,** one decision per candidate that changes something.

### Risks, by dimension

| Dimension | What could go wrong | What catches it |
| --- | --- | --- |
| DRY and SOLID | A second copy of the board for AR that drifts from the 3D view; Quick Look and WebXR each scaling the board their own way; a second inline renderer | One export root function both paths take, unit tested; the parts built once by `parts.ts`; no `<model>` inline (Zach); `composer arch` and review |
| Anti-patterns | The button, anchor or overlay built in JavaScript, as `ARButton` and model-viewer do; detection by user agent or by `HTMLModelElement`; a size decided in the browser | Server templates for every element, bound by the store; an ESLint `no-restricted-syntax` rule or a test that greps the chunk for `navigator.userAgent`; the scene stays the server's |
| Security | A `blob:` address or a share link built from page input; another host's image tainting the canvas; a session started without the shopper's press | The USDZ is made from the scene's own data and the shop's renditions; `canonicalWebPageURL` is the server's link, escaped; a texture without CORS never reaches a material (D-592), held by a unit test; `requestSession()` only inside the press (WebXR's transient activation) |
| Privacy | A request to another host; the camera's images reaching the page; a model file kept on the server; policy text that overclaims or underclaims | The browser test's "same files at the same sizes" with AR shown; WebXR never asks for `camera-access`, held by a unit test of the session's features; no server route is added; PRIVACY.md's paragraph against GDPR 4(2) and 25 and PIPEDA 4 and 8 |
| Accessibility | An icon-only button; a drag as the only way to turn (WCAG 2.5.7); focus lost on leaving AR (2.4.7, 2.4.11); status said only visually (4.1.3); Quick Look's anchor in the tab order; motion in AR (2.3.3); small targets (2.5.8); the overlay not reflowing (1.4.10) | A named button with its note; Turn buttons in the overlay; a browser test that focus returns after `end` (stubbed `navigator.xr`); live regions; the anchor `hidden` with `alt=""`; no tricks in AR; axe on the button and the overlay; 44 px on a phone; the phone projects at 320 px; XAUR's REQ 1c met by the 3D view and its description |
| Internationalisation | The overlay's words in English; "real size" with a unit concatenated; the other-host line built from pieces | Every string in the templates through the text domain; the fr-ca and rtl projects with the button and overlay shown; no unit in the copy; whole sentences |
| SEO | The hidden button shifting the layout when it shows; the chunk loaded before the press | The button keeps its place hidden (D-495) and the layout-shift test; the 3D view's on-against-off checks unchanged, since AR lives in the open 3D view |
| Performance | The exporter over the 3D chunk's budget; an export on every frame or every pick; a long main-thread task delaying a tap (INP); a large USDZ held in memory; the stage's loop and XR's both drawing | `npm run budget` (about 155 of 200 kB gzipped expected); the export only on settle and only where Quick Look is, counted by a unit test; the longest task measured on the iPhones, under 50 ms or split; the press does no export (INP under 200 ms); the old `blob:` revoked, counted by a test; a stage test that draws no frame of its own while presenting |
| Testing | The scale tested only by eye on a phone; the button's absence tested on one engine; WebXR untested in CI because no runner has a camera; mutants left alive behind the 95 % floor | Unit: the export's scale read back from the USDZ (`metersPerUnit`, `upAxis`, the board within 0.5 mm, its floor at 0), test-first; browser: the button absent on every project without AR, present with a stubbed `navigator.xr` and `relList`, the session's `visibilitychange` and `end` driven by the stub, test-first; the real-phone readings in the review; **every killable mutant killed** in StrykerJS and Infection, each equivalent one marked with its reason and listed in the review |
| Upgrades and compatibility | A 1.5.0 kit showing AR unasked; M15's board view not landed; iOS or Chrome changing Quick Look or WebXR; Safari's blob path breaking on a later iOS; Safari 28 changing how `rel="ar"` treats an `<img>` | The switch's default tested on a kit saved by 1.5.0 with each board view (`npm run upgrade`); the milestone waits for `board_view`; the iPhone proof repeated at each release's walkthrough on the newest iOS; a failure leaves the 3D view as it was |
| Resilience | Quick Look not opening from a tap that waited; a session refused, the floor never found, or blurred by a prompt; a lost context during a session; an export that throws on an odd texture | The USDZ ready before the press; a refused `requestSession` or an export that throws hides the button and says one line, tested with stubs; `visible-blurred` and `hidden` idle the controls; `end` from any cause hands the loop back, tested; `webglcontextlost` ends the session; the 3D view's own fallback (D-494) unchanged |
| UX and content | "Real size" on a board drawn with usual sizes; a button that does nothing in an in-app browser; a plain deck with no word why; AR that reads as a promise of exact shapes; Apple's AR glyph on an Android button | The assumed-sizes note (or the options audit's answer); the in-app browser checked in the proof, and its limit stated; the other-host line; the 3D view's "shapes simplified" carried into the button's note; words on the button, no glyph (Apple HIG) |

### Order of work

1. **The plan** (`/plan-milestone 16`), from this draft, once v1.5.0 is tagged with M15's board view in it.
2. **The proof on real phones,** before any of the milestone's code: iPhones on iOS 27 and iOS 26 (both anchor forms on 27), an Android phone on ARCore, and Safari 27 on a Mac for its feature answers. Its results go in the review and decide the rest; if Quick Look fails on both forms, ask Zach before going on.
3. **The options audit of AR's fixed values,** as M15's (#170) was: inventory, benchmark and sort, recorded in the review or a research file of its own; any new public API to Zach.
4. **Test-first, the export's scale:** a Vitest case that builds the fixture scene's board, exports it, unzips it with fflate and reads `metersPerUnit`, `upAxis` and the board's bounds back, that the export meets no `DataTexture`, and that an unreadable deck image gives a plain deck. Red first, then the export root and the exporter's options.
5. **Test-first, the button's absence:** a browser test on every project, with no AR, with `isSessionSupported` false and rejecting, with `relList.supports('ar')` false, with the board view `2d`, with the switch off, and with no script; and present with stubs. Red first, then the template, the switch and the detection.
6. **Test-first, the kit's switch:** integration tests for the default on a new kit and a 1.5.0 kit, the save through the admin kit and the no-script form (a form without it keeps the kit's, only a boolean stored), and `view.three.ar` false where the board view is `2d`. Red first, then the server: `_cbuild_settings`, `view.three.ar` in the schema, the templates and their words, HOOKS.md, SETTINGS.md, PRIVACY.md and the snapshot.
7. **The chunk, each with its tests first:** Quick Look's export ahead and the anchor; the WebXR session, the reticle, placement, anchors, the overlay with its Turn buttons and live region, `visibilitychange`, `end`, context loss and the loop's hand-over.
8. **The measurements on the phones,** by the ruler protocol, and the export's longest task, recorded in the review.
9. **The combined tree:** /verify; the full project set on two lanes (`browser-runs-two-lanes-max`); `npm run upgrade:all`; StrykerJS and Infection on the changed lines with **every killable mutant killed** and each equivalent one marked; Lighthouse with 3D on.
10. **The walkthrough** before the reviews (`walkthrough-before-audit`), then `/audit-milestone 16`.

### Questions for Zach

1. **The phones.** Which iPhones and which Android phone will you measure on? The proof needs iOS 27 and iOS 26, and one iPhone can't run both, so it needs two iPhones, or one kept on 26. A LiDAR iPhone for the ruler readings, and a Pixel or Samsung on ARCore; an iOS 18 phone or an iPad is welcome if one is to hand. The proof comes first, so the phones are needed at the start of the milestone.
2. **Serving the proof to the phones.** WebXR needs a secure context. Android can use `adb reverse` to the Mac's localhost, which counts as secure, and Quick Look from a `blob:` through the `<img>` anchor works on plain HTTP. The `<model>` form on iOS 27 needs a secure context, so trying it needs HTTPS to the iPhone: a local certificate (mkcert, a dev tool these docs don't name) or a tunnel, which would expose the fixture page publicly. *I recommend* mkcert, since nothing leaves the network. Is either all right?
3. **The 1 % acceptance.** Published ARKit measurements err by 0.9 % to 9 % of the distance, so a single reading can miss 1 % on a sound file. May each reading be held to 1 % plus the phone's own error on the ruler, measured with the system's Measure app in the same session? The file's own scale is held to 0.5 mm by a unit test either way.
4. **The `cbuild:ar` event.** Do you want a DOM event when AR opens, for a shop's analytics, as `cbuild:pick` does? It is public API, so it needs your yes. *I recommend* it.

None of these is asked of a dependency: the exporter and WebXR are inside the approved `three`. IWER, an emulator that could drive a fuller WebXR session in the browser tests, is a dev tool these docs don't name, so the plan uses a stub instead and would ask before adding it.
