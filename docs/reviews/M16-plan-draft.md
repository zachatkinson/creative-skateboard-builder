# Milestone 16: At real size (1.6.0), the plan's draft

**A draft, written on 29 November 2026 while milestone 15 finishes.** `/plan-milestone 16` turns it into `docs/reviews/M16.md` once v1.5.0 is tagged, with M15's carry-overs, Cowork's review of 1.5.0 and the pins in force then. Nothing here is decided until then, and no code is written before Zach answers the questions at the end. The research behind it is `docs/research/ar-2026.md`.

## Plan

Issue #140, from Cowork's competitor review of 24 November, and `docs/research/plan-after-1-2.md`, "Milestone 15: At real size" (renumbered 16 when Zach made the admin milestone 15 on 26 November). The roadmap's table names it "At real size: AR from the 3D scene (#140)", with no entry of its own (Zach, 24 November). Its open issues are #140 alone on 29 November.

### What it builds

**First, the proof on a real iPhone** (#140: "Prove this on a real iPhone first"). A static fixture page, built from the 3D chunk with the contract's fixture scene and no wp-env, served from the Mac to the phones:

- Safari on iOS 26 opens a USDZ made in the page from a `blob:` address in Quick Look, with `#allowsContentScaling=0` and `canonicalWebPageURL`;
- it opens after the export has been made ahead, and after an export awaited inside the press;
- the deck's graphic, the grip and a wheel face draw the right way round;
- what `relList.supports('ar')` says in Safari, Chrome and an in-app browser on the iPhone, and in Safari on a Mac;
- the file's size and the export's time on the iPhone;
- on the Android phone, Chrome's `immersive-ar` session with `hit-test` places the fixture board.

If Quick Look fails, Android only, with Zach's OK, and the plan is cut to match.

**#140, "See it at real size":**

- **One export root,** in the chunk: the stage's board at rest (no trick pose), scaled 0.001 into metres, y up, lifted so its lowest point is the floor. Quick Look and WebXR both take it.
- **iOS, Quick Look:**
  - three's `USDZExporter` (in the approved `three`, no new dependency) with `quickLookCompatible: true` and `maxTextureSize: 2048`;
  - the ply stripes' `DataTexture` swapped for the export, since the exporter can't read one;
  - made when the view settles after a change, only where Quick Look is available, and the old `blob:` revoked;
  - the visible button clicks a hidden `<a rel="ar">` holding one `<img alt="">`, both the server's markup, at `blob:…#allowsContentScaling=0&canonicalWebPageURL=<the build's link>`.
- **Android, WebXR:**
  - an `immersive-ar` session on the 3D view's own renderer, `hit-test` required, `anchors` and `dom-overlay` optional;
  - a reticle on the floor, a tap to place, a drag to turn, no pinch to scale;
  - the DOM overlay, the server's template: the instruction in a live region and Exit;
  - the stage's on-demand loop paused, frames from `renderer.setAnimationLoop()` during the session, and the loop handed back on exit.
- **No button where neither is available,** by feature tests alone: `isSessionSupported('immersive-ar')`, then `relList.supports('ar')`. The button keeps its place hidden until a test says yes, as "View in 3D" does (D-495).
- **A Build tab switch,** "See it at real size", on by default and shown only with the 3D view ticked (`feature-switches-per-kit`).
- **Assumed sizes:** where the scene used usual sizes (`scene.assumed`), the button's note says so, as the 3D view's does, or the button is hidden: question 4.
- **The copy:** the button, its note, the overlay's words and the failure line, through the text domain, in English and French.

**Owed work in this milestone's GitHub milestone:** none besides #140 on 29 November. M15's carry-overs and Cowork's 1.5.0 findings join at `/plan-milestone 16`.

### Spec sections it touches

- **The picture,** "Ready for 3D": a line for "At real size", built from the same scene with no model file.
- **The kit's Build tab:** the switch.
- **Privacy and data handling:** the camera stays with the browser; nothing leaves the device. `docs/PRIVACY.md` and the suggested policy text gain a sentence each.
- **Security, performance and compatibility:** WebXR needs HTTPS; the 3D chunk's budget line holds the exporter.
- `docs/UX-RESEARCH.md`'s "AR adds little" (Scene Viewer shows a downloaded file, not the build) gets a note: this AR is the shopper's own build, made on the phone.

### The public API it adds

Each in `docs/HOOKS.md` with `@since 1.6.0`, `docs/SETTINGS.md` where it is a setting, and the API snapshot:

- **In `_cbuild_settings`:** `ar`, on by default. A kit saved before 1.6.0 reads as on, so the update shows the button on every kit with 3D on, where the phone allows it. Question 3.
- **The state route's view:** `view.three.ar` (the kit's switch and 3D on), in `schema/state.json`, so `npm run types` regenerates the types. An addition, nothing renamed.
- **Builder classes:** `cbuild-3d__ar` on the button and `cbuild-3d__ar-overlay` on the overlay.
- **A DOM event, proposed:** `cbuild:ar` with `{ mode: 'quick-look' | 'webxr', placed }`, beside `cbuild:pick` and `cbuild:added`, for a shop's own analytics under its own consent. Question 6.

No table, meta key or hook is added, and nothing public is renamed or removed.

### Installed source to check

| Named here | Where | Note |
| --- | --- | --- |
| `USDZExporter` | `node_modules/three/examples/jsm/exporters/USDZExporter.js` (0.187.0) | `parseAsync()` options at 196-207; `metersPerUnit = 1`, `upAxis = "Y"` in `buildHeader()` at 440-456; `imageToCanvas()` at 393; the double-sided warning at 1117 |
| fflate | `node_modules/three/examples/jsm/libs/fflate.module.js` | MIT, inside three; `zipSync`, and `unzipSync` for the unit test |
| `WebXRManager` | `node_modules/three/src/renderers/webxr/WebXRManager.js` | `setSession()` at 409, `makeXRCompatible()` at 428, `setReferenceSpaceType()` at 310, `setAnimationLoop()` at 1029 |
| `WebGLRenderer.setAnimationLoop()` | `node_modules/three/src/renderers/WebGLRenderer.js:1613` | hands the loop to XR while presenting |
| `wp_add_privacy_policy_content()` | WordPress 7.1.x, in wp-env | the policy text's new sentence |
| The browsers' APIs | Chrome on the Android phone; Safari on the iPhone | `isSessionSupported`, `requestHitTestSource`, `createAnchor`, `domOverlayState`; `relList.supports('ar')` |

No new WordPress or WooCommerce hook. If three has moved past 0.187.0 by then, the pin stays unless the plan says why (D-490).

### Decisions I expect to record

From the next free number when the plan is written:

- **USDZ and WebXR from three, not model-viewer,** with the sizes measured in the research.
- **No Scene Viewer:** it needs a hosted file and can't read a `blob:`.
- **Feature tests only,** and the two known false answers they leave (Chrome on iOS, some in-app browsers).
- **The USDZ made ahead,** when the view settles, not on the press.
- **The export root's floor:** the lowest point of the board is the origin.
- **The texture size in the USDZ,** 2048, and the stripes replaced for it.
- **The ruler check's protocol,** with the phone's own Measure reading as a control.

### Risks, by dimension

| Dimension | What could go wrong | What catches it |
| --- | --- | --- |
| DRY and SOLID | A second copy of the board for AR that drifts from the 3D view; Quick Look and WebXR each scaling the board their own way | One export root function both paths take, unit tested; the parts built once by `parts.ts`; `composer arch` and review |
| Anti-patterns | The button, anchor or overlay built in JavaScript, as `ARButton` and model-viewer do; detection by user agent; a size decided in the browser | Server templates for every element, bound by the store; an ESLint `no-restricted-syntax` rule or a test that greps the chunk for `navigator.userAgent`; the scene stays the server's |
| Security | A `blob:` address or a share link built from page input; another host's image tainting the canvas | The USDZ is made from the scene's own data and the shop's renditions; `canonicalWebPageURL` is the server's build link, escaped; a texture without CORS never reaches a material (D-592), held by a unit test that the export leaves it out |
| Privacy | A request to another host; the camera's images reaching the page; a model file kept on the server | The browser test's "same files at the same sizes" with AR shown; WebXR never asks for `camera-access`, held by a unit test of the session's features; no server route is added; PRIVACY.md's paragraph |
| Accessibility | An icon-only button; focus lost on leaving AR; Quick Look's anchor in the tab order; motion in AR under reduced motion | A named button with its note; a browser test that focus returns to the button after a session ends (stubbed `navigator.xr`); the anchor `hidden` with `alt=""`; no tricks in AR; axe with the button shown; target size |
| Internationalisation | The overlay's words in English; "real size" with a unit concatenated | Every string in the templates through the text domain; the fr-ca and rtl projects with the button shown; no unit in the copy |
| SEO | The hidden button shifting the layout when it shows; the chunk loaded before the press | The button keeps its place hidden (D-495) and the layout-shift test; the 3D view's on-against-off checks unchanged, since AR loads with the 3D chunk |
| Performance | The exporter over the 3D chunk's budget; an export on every frame or every pick; a large USDZ held in memory; the stage's loop and XR's both drawing | `npm run budget` (about 155 of 200 kB gzipped expected); the export only on settle and only where Quick Look is, counted by a unit test; the old `blob:` revoked, counted by a test; a stage test that draws no frame of its own while presenting |
| Testing | The scale tested only by eye on a phone; the button's absence tested on one engine; WebXR untested in CI because no runner has a camera | Unit: the export's scale read back from the USDZ (`metersPerUnit`, `upAxis`, the board within 0.5 mm, its floor at 0), test-first; browser: the button absent on every project without AR, present with a stubbed `navigator.xr` and `relList`, test-first; the real-phone readings in the review; Infection and StrykerJS on the changed lines |
| Upgrades and compatibility | A 1.5.0 kit turning AR on without asking; iOS or Chrome changing Quick Look or WebXR; Safari's blob path breaking on a later iOS | The switch's default tested on a kit saved by 1.5.0 (`npm run upgrade`); the iPhone proof repeated at each release's walkthrough; a failure leaves the 3D view as it was |
| Resilience | Quick Look not opening from a tap that waited; a session refused, or the floor never found; a lost context during a session | The USDZ ready before the press; a refused `requestSession` or an export that throws hides the button and says one line, tested with stubs; a session that ends for any reason hands the loop back to the stage, tested; the 3D view's own fallback (D-494) unchanged |
| UX and content | "Real size" on a board drawn with usual sizes; a button that does nothing in an in-app browser; AR that reads as a promise of exact shapes | The assumed-sizes note or a hidden button (question 4); the in-app browser checked in the proof, and its limit stated; the 3D view's "shapes simplified" carried into the button's note |

### Order of work

1. **The plan** (`/plan-milestone 16`), from this draft, once v1.5.0 is tagged.
2. **The proof on a real iPhone and an Android phone,** before any of the milestone's code. Its results go in the review and decide the rest; if Quick Look fails, ask Zach before going on.
3. **Test-first, the export's scale:** a Vitest case that builds the fixture scene's board, exports it, unzips it with fflate and reads `metersPerUnit`, `upAxis` and the board's bounds back, and that the export meets no `DataTexture`. Red first, then the export root and the exporter's options.
4. **Test-first, the button's absence:** a browser test on every project, with no AR, with `isSessionSupported` false and rejecting, with `relList.supports('ar')` false, and with no script; and present with stubs. Red first, then the template, the switch and the detection.
5. **The server:** the switch in `_cbuild_settings`, `view.three.ar` in the schema, the templates and their words, HOOKS.md, SETTINGS.md, PRIVACY.md and the snapshot.
6. **The chunk:** Quick Look's export ahead and the anchor; the WebXR session, the reticle, placement, anchors, the overlay and the loop's hand-over; each with its unit tests first.
7. **The measurements on the two phones,** by the protocol, recorded in the review.
8. **The combined tree:** /verify; the full project set on two lanes (`browser-runs-two-lanes-max`); `npm run upgrade:all`; CI's diff-lines Infection and StrykerJS; Lighthouse with 3D on.
9. **The walkthrough** before the reviews (`walkthrough-before-audit`), then `/audit-milestone 16`.

### Questions for Zach

1. **The phones.** Which iPhone and which Android phone will you measure on, and on which iOS and Android? The research suggests a LiDAR iPhone and a Pixel or Samsung on ARCore. The iPhone proof comes first, so the iPhone is needed at the start of the milestone.
2. **Serving the proof to the phones.** WebXR needs a secure context. Android can use `adb reverse` to the Mac's localhost, which counts as secure, and Quick Look from a `blob:` works on plain HTTP. If Safari needs HTTPS after all, the options are a local certificate (mkcert, a dev tool these docs don't name) or a tunnel, which would expose the fixture page publicly. *I recommend* mkcert if it comes to that, since nothing leaves the network. Is either all right?
3. **The switch's default for existing kits.** The rule is on by default. On update, every kit with 3D on would show the button on phones that can. *I recommend* on, as the rule says, since it needs the 3D view ticked and adds no request.
4. **Assumed sizes.** Where a part lists no size and the scene used a usual one, should "See it at real size" show with the note "with usual sizes where a part lists none", or be hidden? *I recommend* showing it with the note, as the 3D view does, since the deck's width and length are never assumed.
5. **The 1 % acceptance.** Published ARKit measurements err by 0.9 % to 9 % of the distance, so a single reading can miss 1 % on a sound file. May each reading be held to 1 % plus the phone's own error on the ruler, measured with the system's Measure app in the same session? The file's own scale is held to 0.5 mm by a unit test either way.
6. **The `cbuild:ar` event.** Do you want a DOM event when AR opens, for a shop's analytics, as `cbuild:pick` does? It is public API, so it needs your yes. *I recommend* it.
7. **Module A's place.** The custom graphic module (your note of 25 November: proposed after 3D, before AR) still waits on the owner's answers and on cost and lead time. Does milestone 16 stay AR, with Module A after it?
8. **The research file.** Should `docs/research/ar-2026.md` be linked from `docs/research/plan-after-1-2.md`'s "At real size" section, which still calls the milestone 15, and from the ROADMAP's row for 16?

None of these is asked of a dependency: the exporter and WebXR are inside the approved `three`. If the proof fails and model-viewer's path is wanted after all, that would be a new dependency to ask about, and the research recommends against it.
