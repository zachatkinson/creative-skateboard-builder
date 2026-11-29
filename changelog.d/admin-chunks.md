### Changed

- **The admin screens load less.** DataViews' date controls, the layouts no screen uses and a filter's search now load the first time a screen draws them, not with every screen, so each screen's script is about 40 kB smaller with Brotli (D-680).
- **The admin screens share one script.** The admin kit, with DataForm and DataViews, is one script every screen loads, so a browser fetches it once and keeps it from one screen to the next; each screen's own script is a few kB. A screen's page now loads 129,593 to 133,018 B with Brotli, where each screen's script was 169,023 to 170,473 B (D-681).
