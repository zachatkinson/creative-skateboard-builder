### Added

- `cbuild_graphic_reason`, a filter on a reason a graphic was refused for as its reader is told it, so a shop that writes its own reasons in one language can have each said in the reader's (D-2926).
- The admin-post actions `cbuild_graphic_review` and `cbuild_graphic_print`, which the order screen's Your own graphic box sends, and Site Health's test `cbuild_graphic_space`: all three arrived in 1.10.0, and no entry named them until the API snapshot read them (D-2927).

### Changed

- The API snapshot reads every admin-post action the plugin hooks, a Site Health test whose constant is named `TEST` alone, and `switch_defaults` among the settings' keys (D-2927).

### Fixed

- The Kit features card's summary takes its plural from how many features are on, so French no longer says "1 fonctions" (D-2920).
- The upload's file field is described by the line that says the types and limits the shop takes, which a screen reader's user missed when the picked deck's link moved focus to the field (D-2921).
- On the order screen, "Open the original" is named with its deck and says it opens in a new tab (D-2922).
- The settings' list of kits that set their own features leaves its colon to the translator (D-2923).
- With no script, the settings' fields keep their length limits, and the print bleed's keypad has its decimal point (D-2924).
- The Largest file setting and the Your own graphic switch no longer say "JPEG or PNG" where another plugin may have narrowed the types the shop takes (D-2925).
- Site Health's free space test is critical wherever an upload is refused: it read Recommended while the largest file the shop takes no longer fit (D-2928).
- Site Health's Info tab lists the six printing settings, the shop's defaults for the kits' features and the Recommended order, with the other settings (D-2929).
- A browser test opens the settings' Kit features, Shoppers' own graphics and Proofs, approval and printing cards, reads them with axe, saves by keyboard and follows a refusal to its field (D-2930).
- StrykerJS runs the mutants of a line the server only says against the tests that cover them, where it had run them as static mutants that could pass by timing out (D-2931).
