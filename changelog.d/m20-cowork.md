### Changed

- A shop that offers no shopper's own graphic is no longer shown its graphics' checks in Site Health, and the settings' graphics and printing cards say no deck takes one yet, until a deck's Takes your own graphic box is ticked or a graphic is stored (D-2770).

### Fixed

- Every upload of a shopper's graphic was refused on a site whose image editor is an image plugin's subclass of WordPress's, as Interim Fixes for WP Core's GD editor is. An editor that extends WordPress's GD or Imagick editor now stands for it, for the upload, GD's memory room and Site Health's note, and the print file's choice of library (#294, D-2730).
- Where no image editor of the site saves JPEG or PNG, the shopper is told the shop can't take their graphic, `cbuild_graphic_no_editor`, not to try again later. Site Health says so in a new test, `cbuild_graphic_editor`, critical, and the kit's Build tab says so under Your own graphic (#294, D-2731).
- When the site keeps as many shoppers' graphics as Graphics the site keeps allows, the refusal is now written to WooCommerce's log for the shop, `graphic_site_full`, once an hour, with the count and the limit (#297, D-2732).
- Site Health warns before the site is full of shoppers' graphics: a new test, `cbuild_graphic_count`, is recommended from four fifths of Graphics the site keeps and critical at it, with the count, what happens at the limit and what to change (#297, D-2732).
- The settings card says how many shoppers' graphics the site keeps now, under Graphics the site keeps (#297, D-2732).
- Where no image editor saves any type the shop takes, the deck step offers no upload and says the deck keeps its own graphic, and a file of a type no editor saves is told to try another type, not another deck. Site Health and the Build tab ask only about the types the shop takes, so a shop that narrows them with `cbuild_graphic_limits` is not warned of the others (#294, D-2733, D-2734).
- The editor's file field is named by the one label shown, "Your image" or "Use another image", not by both (#301).
- After a slow upload's answer, "Uploading your image." goes from the editor's polite status, so the next upload is said again (#302).
- The help for a deck's Takes your own graphic says the box is for a blank deck, whose picture the shopper's graphic takes the place of (#303).
- Without the script, at every width where the builder's bar sticks under the step, a desktop's too, a control reached by Tab is brought up clear of the bar, as on a phone: the editor's file field and Upload among them (#298, WCAG 2.4.11).
- The editor of a shopper's own graphic, about 8 KB, is drawn into the builder's page only for a kit whose Your own graphic switch is on (#304).
- Once a deck that takes a shopper's graphic is picked, its card links to the upload under the list, "Upload your graphic", which moves focus to the file field, and the status says where the upload is as the deck is picked; neither once a graphic is on the deck (#295, D-2736, D-2743).
- Remove graphic deletes the shopper's upload where no build they saved, line of their cart or order holds it, in place of keeping it for 7 days (#300, D-2737).
- Saving a build with a shopper's own graphic says until when the shop keeps the graphic, My builds gives the same day beside the build, and says the graphic is gone once it is, in place of "With your own graphic" (#299, D-2738).
- A visitor who uploads a graphic and then signs in, to save the build or at checkout, keeps the graphic and where it was placed: their graphics come into the account (#296, D-2739, amending D-2108).
- An upload never replaces a graphic a saved build holds, and where signing in brought a shopper past the graphic count, the next upload deletes enough of the oldest free ones to be back under it; where too few are free it is refused with the at-the-limit words (D-2745).
- With the script, choosing a file uploads it at once: there is no Upload button to press, focus stays on the file field, and a refused file can be chosen again straight away. Without the script Upload sends the form as before (D-2749).
