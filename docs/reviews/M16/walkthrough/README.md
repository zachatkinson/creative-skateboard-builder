# Milestone 16's walkthrough

The screens milestone 16 built, taken on 2 December 2026 for the review (`docs/reviews/M16.md`). Each name says the width, the screen, the colours and the language: `<desktop|phone>-<screen>-<light|dark>-<en|fr>.avif`. AVIF at quality 50 (D-088).

## How they were taken

- **The tree:** lane 3 (:8902) on `m16-button` at 75b367d0, built with `npm run build`, by Playwright's Chromium from a throwaway script. Desktop is the `chromium-desktop` project's window; phone is `chromium-phone`'s.
- **The kit:** the e2e "3D test kit" on `/three-test-page/`, a deck, trucks and wheels picked in the address, on the wheels' step. Kadence, light unless a name says dark; dark is the e2e theme fixture's dark scheme. French is fr_CA with the plugin's translation; the slots' names are the kit's own, so "Bearings" stays as the kit wrote it.
- **Quick Look** is told yes as `ar.spec.ts` tells it: the page's anchor says it supports `rel="ar"` before the scripts run, and the model is made from the view's board for real.
- **The QR dialog** is the desktop's own answer where no AR is offered.

## The pictures

| Screen | Pictures |
| --- | --- |
| See it at real size in the open 3D view, Quick Look offered | `desktop-ar-quicklook-light-en`, `phone-ar-quicklook-light-en` |
| The same, dark | `desktop-ar-quicklook-dark-en`, `phone-ar-quicklook-dark-en` |
| The same, French | `desktop-ar-quicklook-light-fr`, `phone-ar-quicklook-light-fr` |
| A desktop with no AR: the button and its note, then the QR dialog | `desktop-ar-qr-offer-light-en`, `desktop-ar-qr-dialog-light-en` |
| The Build tab's Layout card, the 3D view chosen and See it at real size on | `desktop-build-tab-ar-switch-light-en`, `phone-build-tab-ar-switch-light-en` |

## Not taken here

- **WebXR's overlay** is laid out by the phone in a session (`:xr-overlay`, `style.scss:3325`); outside one, a stubbed session draws it over the page, which no shopper sees. Its look is for the device pass on the demo (D-1097), and `ar.spec.ts` holds its words, targets and reflow at 320 px under axe.
- **Quick Look itself** is the system's screen, not the plugin's.
