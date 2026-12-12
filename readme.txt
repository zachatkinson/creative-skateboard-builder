=== Creative Skateboard Builder ===
Contributors: creativebranding, zachatkinson
Tags: woocommerce, skateboard, product builder, configurator, bundle
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.5
Stable tag: 1.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sells complete skateboards built from parts the shop stocks, with fit checked from specs and each part on its own cart and order line.

== Description ==

Creative Skateboard Builder lets a shopper put a complete skateboard together from the decks, trucks, wheels, bearings, hardware and grip a WooCommerce shop already sells. It checks that the parts fit from each part's specs, draws a picture of the build, keeps the total in view, and gives each part its own line in the cart and on the order, so stock, tax and refunds work as they do for any other product.

= Features =

This is version 1.10.0.

* **The builder page.** A kit's page is the builder: the board on one side, the steps on the other, and the total at the foot. The Builder block puts it on any other page.
* **One step a slot.** The shopper goes one step a slot, picks a deck by the width they ride, and sees one card a look with only the parts that fit what they picked.
* **Long steps.** The shopper can search, sort and filter a long step.
* **Rider builds.** The shopper can start from one of your rider builds.
* **The review.** The shopper reaches a review with the total, a link to the build and Add to cart.
* **From a deck's page.** A deck's own page can open the builder with that deck picked.
* **A picture of the board.** The builder draws the board to scale from each part's layer image, top and underside. The cart, the order, its emails and a shared build link show a picture of it.
* **Saved builds.** A signed-in customer can save a build and find it again under My builds in My account.
* **For the workshop.** The workshop gets each order's build in a box on the order screen and a printed assembly ticket.
* **Motion, from 1.1.0.** The board's parts move into place as they are picked, and the total counts to its new amount. A kit can keep its motion to fades for every shopper, and a shopper whose device asks for less motion always gets fades.
* **The kit's choices, from 1.2.0.** A kit's Build tab also chooses the page its builder is on, whether its decks' pages offer "Build a complete with this deck" and the rows of its width guide.
* **Parts kept out, from 1.2.0.** A part's Part specs can keep it out of the builder while it stays in the shop.
* **Compare, from 1.3.0.** Under My builds, a customer can see up to three saved builds side by side at today's prices, with what differs said in words.
* **Help me choose, from 1.3.0.** At the builder's start, a shopper can answer a shoe size, where they skate and a budget, each optional, and see up to three ready builds from parts in stock that fit, with why.
* **The 3D view, from 1.4.0.** Where a kit turns it on, the shopper can turn and zoom the build in 3D, and from 1.8.0 move it, drawn to scale from the parts' sizes, and see it from the top, the underside or the side, or close up, looking along the board from beyond the tail. Where the browser can't draw it, the board is drawn flat as before.
* **The admin, from 1.5.0.** The builder's settings, a kit's Build tab, Part specs, the makers' charts, the specs import and the Catalogue check are drawn as WordPress's own cards and tables: rare settings wait in shut cards, lists are edited in a modal, a change that can't be saved is named on its field, and long tables filter, search and keep each user's view. Where the admin's own script doesn't load, each screen is the server's form, as before.
* **The board at real size, from 1.6.0.** On an iPhone or iPad, a button in the open 3D view shows the board in the room at its real size, with an Add to cart banner where the build is ready. On Android, in a browser with WebXR such as Chrome, the same button places the board on the floor, where Turn left and Turn right turn it. On a computer, it shows a QR code that opens the build on a phone. A kit can turn it off.
* **More kit choices, from 1.5.0.** A kit's Build tab can show the board as the 2D picture, in 3D from the start, or both, give each step its own question, decide who chooses assembly, turn off Save build or Link to this build, and choose where the 3D view opens. A shop can list each step's parts in its own menu order.
* **Order emails, from 1.5.0.** The shop's own new-order email keeps the build's lead time and leaves out the returns notice, which is said to the shopper. A shop can leave the build's picture out of any order email.
* **Other SEO plugins, from 1.7.0.** A shared build's page is kept out of search results under Rank Math, SEOPress and All in One SEO, as it is under Yoast SEO.
* **The 3D view's controls, from 1.8.0.** A kit's Build tab turns each trick, zoom, pan and each view button on or off, every one on to start. The 3D view draws the trucks in detail, and the hanger, the bolts and the bearings in the colours their photos show.
* **Your own graphic, from 1.9.0.** A shopper can upload a JPEG or PNG of their own, kept private to them and the shop's staff, checked and saved again on the server, and deleted on the shop's schedule. In 1.9.0 it was off until a kit's Build tab turned it on. From 1.10.0 a new kit offers it, a kit set up before keeps it off until its Build tab turns it on, and a build with one goes to the cart once its proof is confirmed.
* **Proofs, approval and the print file, from 1.10.0.** A shopper sees their own graphic's proof at the review and confirms it and their right to print it before the build goes to the cart. Staff approve it on the order, or refuse it with a reason and refund the deck, and the print file is made in the background at the shop's resolution and bleed. The shop sets the print file's resolution, bleed and type, whether white prints white or shows the wood, the reasons to refuse one, and the days a one-off deck adds.
* **Mixed wheel packs, from 1.8.0.** A wheel product sold as a pack of different wheels can list the wheels in it, or read them from its gallery, so the 3D view gives each wheel its own face. The Catalogue check lists a pack it can't.

= Accessibility and languages =

It works with a keyboard and a screen reader, on a phone, without JavaScript, in English and French (Canada), and right to left.

= Requirements =

The plugin needs WooCommerce 11.2 or newer, WordPress 7.0 or newer and PHP 8.5 or newer. Below any of them it does nothing and says so on the Plugins screen.

= Third-party code =

The 3D view uses three.js 0.187.0 (https://threejs.org), copyright 2010 to 2026 the three.js authors, under the MIT License, which is compatible with the GPL. Its license is in `licenses/three.js.txt`.

The QR code a desktop shows for a phone, from 1.6.0, is drawn by lean-qr 2.7.4 (https://github.com/davidje13/lean-qr), copyright 2021 to 2025 David Evans, under the MIT License. Its license is in `licenses/lean-qr.txt`.

A shopper's own graphic is turned to sRGB, from 1.9.0, through the sRGB-v4 profile of Compact ICC Profiles (https://github.com/saucecontrol/Compact-ICC-Profiles), by Clinton Ingram, dedicated to the public domain under CC0 1.0. It is `data/sRGB-v4.icc`, and its dedication is in `licenses/compact-icc-profiles.txt`.

The admin screens, from 1.5.0, bundle these packages:

* `@wordpress/dataviews` 22.0.0, `@wordpress/ui` 0.26.0, `@wordpress/icons` 20.0.0, `@wordpress/react-inert-value` 2.2.0 and `@wordpress/kebab-case` 2.2.0, copyright 2016 to 2026 their contributors, under the GPL version 2 or later, as the plugin is.
* `@ariakit/components` 0.1.16, `@ariakit/react-components` 0.7.3, `@ariakit/react-store` 0.1.14, `@ariakit/react-utils` 0.2.9, `@ariakit/store` 0.1.12 and `@ariakit/utils` 0.2.3, copyright 2025 Ariakit FZ-LLC, under the MIT License.
* `@base-ui/react` 1.9.0 and `@base-ui/utils` 0.5.0, copyright 2019 Material-UI SAS, under the MIT License.
* `@floating-ui/core` 1.8.0, `@floating-ui/dom` 1.8.0, `@floating-ui/react-dom` 2.1.9 and `@floating-ui/utils` 0.2.12, copyright 2021 the Floating UI contributors, under the MIT License.
* `date-fns` 4.4.0, copyright 2021 Sasha Koss and Lesha Koss, and `@date-fns/tz` 1.5.0, copyright 2024 Sasha Koss, under the MIT License.
* `react-day-picker` 10.0.2, copyright 2014 to 2026 Giampaolo Bellavite and contributors, under the MIT License.
* `use-sync-external-store` 1.7.0, copyright Meta Platforms, Inc. and affiliates, under the MIT License.
* `clsx` 2.1.1, copyright Luke Edwards; `colord` 2.11.0, copyright 2020 Vlad Shilov; `deepmerge` 4.3.1, copyright 2012 James Halliday, Josh Duff and other contributors; `fast-deep-equal` 3.1.3, copyright 2017 Evgeny Poberezkin; `remove-accents` 0.5.0, copyright 2015 Marin Atanasov; and `dot-case` 3.0.4, `lower-case` 2.0.2, `no-case` 3.0.4 and `param-case` 3.0.4, copyright 2014 Blake Embrey; each under the MIT License.
* `tslib` 2.8.1, copyright Microsoft Corporation, under the BSD Zero Clause License.

The MIT and BSD Zero Clause licenses are compatible with the GPL. Each package's license is in `licenses/`, in a file named after the package, such as `licenses/base-ui-react.txt`. The source of every bundled script, before it was built, is in the plugin's public repository, https://github.com/zachatkinson/creative-skateboard-builder, which pins each package's version in `package-lock.json`.

== Installation ==

1. Make sure WooCommerce 11.2 or newer is active.
2. Upload the zip under Plugins > Add New > Upload Plugin, and activate it.

== Frequently Asked Questions ==

= Does it send anything off the site? =

Nothing about the shop or its shoppers. The plugin makes two kinds of request, both for its own updates:

* When WordPress checks for plugin updates, it reads its release notes from the agency's public releases on GitHub, at most once in 12 hours, or once an hour after a read that failed.
* When you install an update, it downloads that release's zip from the same place.

Neither sends the site's address. Turn both off with `define( 'CBUILD_DISABLE_UPDATES', true );` in wp-config.php.

= What does deleting the plugin remove? =

Everything the plugin made:

* Its three tables, saved builds among them
* Its options and transients
* Its scheduled actions
* The resized layer images and composed pictures in `uploads/creative-skateboard-builder/`
* Shoppers' own graphics: their records, and their files in `uploads/creative-skateboard-builder/graphics/`
* On a network, the must-use file it wrote
* What it kept on products, such as each part's specs, layer image and mixed pack, and each kit's settings

The products and orders themselves stay. The build details on past orders stay, because they are part of the shop's records.

= Does it work on a multisite network? =

Yes. Activating it for the network installs it on every site, and a site added later installs itself the first time an administrator opens its dashboard.

On a network it writes a small must-use file, so that deleting a site drops the plugin's tables and deleting an account deletes its saved builds on every site, even where the plugin is not active. A network admin's visit to wp-admin writes it again after an update, and Site Health says if the folder cannot be written.

= Is it translated? =

It ships in English and French (Canada). Every string goes through the text domain `creative-skateboard-builder`, so a translation plugin or a language pack can add any other language.

= How do I sell a custom deck on its own? =

Make a kit whose Build tab has the deck slot alone, or the deck with **A build must have one** ticked and every other slot left unticked, so the rest are optional. Tick **Takes your own graphic** on the deck's Part specs tab, and leave the kit's **Your own graphic** switch on.

A build of the deck alone has nothing to assemble, so the review neither offers nor charges assembly, whatever the kit's **Who chooses assembly** says. The picture is called your deck, and the 3D view offers no tricks. Once a shopper adds a part besides the deck, the build is assembled as the kit says.

= How does a kit's page look in my theme? =

* **A block theme.** A kit's page takes the plugin's own template, made of your theme's header and footer, which you can edit under Appearance > Editor > Templates.
* **A classic theme.** The builder fills the width before the product's summary, and the summary's title, price and form are left out for kits. A slimmer header is your theme's own setting.
* **A page builder.** A page builder's product template (Kadence's, Elementor's and the like) draws the builder in its add-to-cart block's column. For the full width, leave kits out of that template, by their category or a tag, so they take the theme's own product page. Or give kits a template of their own whose add-to-cart block has a full-width row.

The kit's Build tab has a Layout section: the board on the left or the right of a desktop, large or balanced, and which search the steps use.

= My theme shows a sticky add-to-cart bar on a kit's page =

The builder has its own bar with the total, Back and Next, so a theme's bar on a kit's page is one too many. Leave kits out of it in your theme's settings. In Kadence Pro:

1. Go to Appearance > Elements and open the element that holds the bar.
2. Open Element Settings > Display Settings > Exclude Settings.
3. Set Hide On to Single Products, and Select product by to Individually.
4. Pick each kit, and save.

Kadence can't pick products by type, so add each new kit the same way, or give your kits a tag and pick it under Group.

= Can other plugins build on it? =

Yes. Its hooks, REST routes, block attributes, settings keys, order item keys, CSS custom properties and DOM events are listed with the version each arrived in. From 1.0.0 they follow Semantic Versioning: no minor or patch release removes or renames one, and a deprecation comes first. Until a shop other than the demo runs the plugin, a minor release may still remove or change one; the list and the changelog name each.

== Changelog ==

= 1.10.0 =
* A3 of a shopper's own graphic: the proof and two confirmations at the review, the graphic on the deck's own cart and order lines, approval or refusal with a refund on the order, and the print file, made in the background. Each value the print supplier decides is a setting, with a default from published custom deck printers' specs.
* Your own graphic is on for a new kit and stays off on each kit set up before, until its Build tab turns it on. A build with one goes to the cart once the shopper confirms its proof.
* The shopper is emailed when their graphic is approved or refused, and the shop when an order with one is placed. Each is turned on or off and worded at WooCommerce > Settings > Emails.
* After the review, a build with the shopper's own graphic is shown by the graphic in the cart, at checkout, on the order, in the emails, in the Build box and on the assembly ticket, and the order's deck line says where its review stands.
* WooCommerce > Settings > Builder has a Kit features card, the shop's default for twelve of each kit's switches. A kit's Build tab offers Shop default on each, and kits that set their own are listed under the form.
* A shopper's graphic is refused, and a print file is not made, while the disk would keep less free space than the shop sets. Site Health checks the free space, the image editor, how many graphics the site keeps and the key their files are named by.
* A file is uploaded as it is chosen, a picked deck that takes a graphic links to the upload, a visitor's graphics come into their account when they sign in, and a saved build says until when its graphic is kept.
* A kit can sell a custom deck on its own: a build of the deck alone has nothing to assemble.
* A pick's answer that comes late no longer moves the cards, the bar or Next.
* Fixes from the 1.9.0 review and the 1.10.0 release audit, listed in CHANGELOG.md.
* For developers: the members 1.9.0's code no longer reads are removed, each listed in CHANGELOG.md; what 1.9.0's code still reaches stays until 1.11.0.

= 1.9.0 =
* A shopper can upload a graphic of their own, JPEG or PNG, read back only by them and the shop's staff, and deleted 7 days after upload, or 90 days after the order is completed. It is off by default: a kit's Build tab turns it on, and a deck's Part specs say whether it takes one.
* On the deck step, an editor places the graphic on the chosen deck, with its cut line, bleed, safe area and truck holes drawn. The shopper moves, scales and turns it by pointer, touch, keys or buttons, or presses Fit, Fill or Reset, and the editor says whether it will print sharp. Without JavaScript the upload is a plain form that fits the graphic to the deck.
* The placed graphic shows on the deck in the picture and on the board's underside in 3D, on every step.
* While a graphic is placed, Add to cart says in words that the build can't be ordered yet: printing shoppers' graphics comes in a later release.
* A saved build keeps its placed graphic, and opening it from My builds puts the graphic back.
* The shop sets the largest file, the most pixels, how many graphics a shopper keeps, how many one address uploads in an hour, how many the site keeps and how long, at WooCommerce > Settings > Builder.
* My builds' address can be changed in WooCommerce > Settings > Advanced > Account endpoints.
* The 3D view's trucks, bushings, wheels, washers and nuts look like the real parts, and the board casts a soft shadow. The Graphic close-up button is now Close up, looking along the board from beyond the tail.
* The 3D view draws bolts, bearings and hangers close to the colours their photos show, brass bolts gold, and reads a shop's photos again with the update.
* The Catalogue check names each wheel whose photo gives the 3D view no face, and the 3D view draws that wheel plain in its colour.
* The 3D view opens again after an error, and no longer stops when the shopper goes back to a wheel it has shown.
* Fixes from the 1.8.0 review and the 1.9.0 release audit, listed in CHANGELOG.md.
* For developers: the update checks start from 1.8.0, and the removals 1.8.0 announced for 1.9.0 wait for 1.10.0.

= 1.8.0 =
* A wheel product sold as a mixed pack can list the wheels in it, up to four in order, or read them from its gallery, on its Part specs tab and in the specs sheet. The Catalogue check lists a pack whose wheels would be drawn with plain faces.
* In the 3D view each wheel of a pack of four shows its own face.
* The 3D view draws the trucks in detail, the hanger, the bolts and the bearings in the colours their photos show, and the bushings in the colour of a truck's new Bushing colour spec.
* A kit's Build tab has a 3D view card that turns each trick, zoom, pan and each view button on or off. The view shows only the controls left on.
* The 3D view can move the board: drag with Shift or two fingers, press Shift and an arrow key, or use its Move buttons. Reset view brings it back.
* A grip sheet sized in one attribute, such as 9 x 33 in, gives both its width and its length.
* See it at real size opens the build at the step the shopper is on, never shows the board from before a pick, and sits just under the 3D view.
* The Cart block says a build the shop changed after it was carted in one notice, as the classic cart does.
* A part that no longer fits the rest of the build is named in the builder and in both carts, as a sold-out part is.
* Site Health says when an update of the builder's data has failed twice.
* Fixes from the 1.7.0 review and the 1.8.0 release audit, listed in CHANGELOG.md.

= 1.7.0 =
* A shared build's page is kept out of search results under Rank Math, SEOPress and All in One SEO, as under Yoast SEO.
* Site Health says when the last composed picture could not be drawn.
* Export Personal Data gives each saved build's prices.
* Once a customer's personal data is erased, Undo on My builds can no longer bring back a build they deleted before.
* Lead time is now called Assembly time on the Build tab and in Settings.
* The phone bar no longer holds a hidden photo of the deck with a link to the picture, since the board stays in view at every width.
* Sign in to save this build goes to the shop's My account page and comes back to the same build.
* A problem with a build names the part and says what to do next.
* The kit product type is called Builder kit, and the guided start offers Suggested builds.
* When a brand or an attribute changes, the builder keeps its parts and refreshes them in the background rather than reading them all again on the next visit.
* Site Health checks the composed pictures in the background, and the import, the renditions update and Site Health each load the shop's parts once.
* Fixes from the 1.6.0 audit and the 1.7.0 release audit, listed in CHANGELOG.md.

= 1.6.0 =
* See it at real size: on an iPhone or iPad, a button in the open 3D view shows the board in the room at its real size in Quick Look, with an Add to cart banner where the build is ready. On Android it places the board on the floor through WebXR, and on a computer it shows a QR code that opens the build on a phone. A kit's Build tab can turn it off.

= 1.5.0 =
* The admin is rebuilt on WordPress's own cards and tables: Settings > Builder, a kit's Build tab, Part specs, the makers' charts, the specs import and the Catalogue check. Where the admin's own script doesn't load, each is the server's form, as before.
* Board view: a kit shows the board as the 2D picture, opens it in 3D, or offers both, as a kit with the 3D view on did in 1.4.0. A kit of 1.4.0 keeps what it showed.
* A kit can give each step its own question, decide who chooses assembly, turn off Save build or Link to this build, and choose where the 3D view opens.
* A shop can list each step's parts in its own menu order in place of the most sold first.
* The Catalogue check can offer parts kept out back in the builder, several at once.
* The 3D view draws a wheel's outer face from its photo, where the photo shows one wheel face-on.
* The shop's own new-order email leaves out the returns notice and keeps the build's lead time.

= 1.4.0 =
* View in 3D: where a kit turns it on, the shopper turns and zooms the build in 3D, drawn to scale from the parts' sizes. Where the browser can't show it, the board is drawn flat as before.
* A deck's nose and tail lengths, its concave depth and kick angle, and a wheel's width can be given on Part specs and in the specs import. Each is optional.
* On a kit whose 3D view is on, the Catalogue check names a deck or wheel it draws at a usual size, with the size to fill in.

= 1.3.0 =
* My builds compares up to three saved builds side by side, at today's prices. The parts that differ and the gap between the totals are said in words, and a part changed since the save is named.
* "Help me choose" at the builder's start asks a shoe size, where the shopper skates and a budget, each optional, and recommends a deck width, wheel sizes and up to three ready builds from parts in stock that fit. A kit's Build tab sets the wheel sizes for each riding style.
* Each part's line in the review shows its thumbnail, the picture its card shows, so colourways with near-identical names are told apart before Add to cart.
* Smart swaps: the review offers the same board for less, and each part picked a part for less or a step up, each checked to fit the whole build and in stock, with what it changes in the total. One press swaps it, and Undo puts the build back. A part's Part specs give it a rank in its slot, which a step up follows. A kit's Build tab can turn smart swaps off.
* Cards show a part's star rating and its number of reviews, where the shop shows ratings, and "Picked for Street" where a suggested build uses the part. A kit's Build tab can turn off each of these, and Help me choose.
* Every step's cards put the part's picture beside its words, so a screen holds two to four times as many trucks, wheels, hardware and grip. The deck step's cards are as they were.
* The part just picked is outlined on the board for a moment. With reduced motion it shows at once and fades.
* Fixed: "Build a complete with this deck" reads on a theme whose links take another colour in its row.

= 1.2.0 =
* A kit's Build tab chooses the page its builder is on. The kit's page, "Build a complete with this deck", the cart's Edit build and My builds open the builder there, while the page is published and holds the kit's Builder block.
* A kit's Build tab can turn "Build a complete with this deck" off for that kit. Another kit that offers the deck may still show it.
* A kit's Build tab edits the width guide under the deck step: your own shoe sizes and deck widths, the builder's rows back with one box, or the guide hidden.
* A part's Part specs, and each variation's, have a "Not offered in the builder" box. Ticked, no kit offers the part, which stays in the shop, and the Catalogue check lists it.
* A build's Add to cart keeps the cart before it answers, so a cart page opened straight after holds the build.

= 1.1.0 =
* The board's parts move into place as they are picked: the deck settles, the trucks and wheels slide on, the grip lays down and the board turns over like a card. The total counts to its new amount, and a new step slides in the way you are going.
* A kit's Layout section has Motion: playful, or subtle for fades alone. A shopper whose device asks for less motion always gets fades.
* A deck answers the moment it is pressed: its board is fetched while the pointer rests on its card, and the old board stays until the new one is ready.
* A grip is drawn as its whole sheet, once, centred on the deck and trimmed to its shape, so a printed grip's artwork shows as it will on the board.
* Next waits for a pick: until the step has one, Next is dimmed and a press says what is missing beside it, with no error page.
* Another plugin can blur a part, or leave it out, in the cart, share and email pictures, for example a deck flagged for its artwork. A ready build's tile blurs with it.
* A deck with no layer image stands in for the board by its photo, at the board's size.
* After a new width, the picked deck moves to its look in that width, or its card says where it was picked.
* Searches and chips that empty a step say so, and the chips and Show more name the step's own parts.
* The builder asks for less on each pick, about half the bytes on a long step.
* The state route tells a shop manager its time and queries in a Server-Timing header.
* On a desktop the brand chips sit in one row, the brands with the most decks first, with "N more" to open the rest.
* The deck step's cards are compact: the deck small and upright, its brand, name and price, two to a row on a desktop.
* A kit's Layout has Show ready builds. A ready build with a part gone or sold out has no tile; its link still opens it, and the Catalogue check lists it.
* A theme's own styles for fieldsets, buttons and headings no longer restyle the builder, and Board size holds the board at 60% or 50% of a wide screen.
* On a phone, Show the top has a row of its own under the board, and the rail shows every step in one row, the step you are on named.
* Fixed: a press held while the builder loads goes through.
* Fixed: a build link keeps a nofollow another plugin set.
* Fixed: "Back to the shop" and "Sign in to save this build" are easier to tap on a phone.
* Fixed: a slot's name in a sentence no longer needs mbstring.
* Fixed: the cards no longer move as the builder loads.
* Fixed: in Safari the panel keeps its scroll while the builder loads.

= 1.0.0 =
* A kit's page is a configurator: the board beside the steps on a desktop, above them on a tablet or a phone, a rail of steps, and the total at the foot. A block theme gets a kit template of its own.
* The deck step asks the width you ride first, with a guide by shoe size, and remembers a signed-in customer's width.
* One card a look, with its sizes after the card once it is picked. A long step gets sort, filter chips with true counts, search (through Creative Search where it is active) and 30 cards at a time.
* A search that finds nothing says why and offers the way on.
* "Build a complete with this deck" on a deck's own page, and rider builds with their own photo or the build's picture.
* A saved build that has changed says so when it is opened: the parts gone, sold out or no longer fitting, with the closest part in each place, and the new prices.
* The kit's Build tab has a Layout section: the stage's side, the board's size and the search.
* Wheels can say they come with their bearings, and then need none of their own.
* Steps hide wheels that need a riser the kit can't supply with bolts long enough, and risers no bolts in stock reach through, each with its reason.
* Part specs opens Sold in sets for parts in slots that take more than one unit. Saving a kit whose presets name a hidden part keeps the presets and says which part.
* The specs CSV has a layer_image column: an export writes each part's layer image by its file name, and an import sets it by file name or attachment ID, checked as the field checks it.
* The builder answers faster on a host with no persistent object cache: each part's card is kept with its facts between requests.
* From 1.0.0 the hooks, the state route's answer, the block and the CSS custom properties are a public API, changed only in a major version (docs/HOOKS.md in the repository).

= 0.9.0 =
* Focus is seen on a dark theme and a light one: the ring has two tones of its own.
* On a phone, the bar gives the estimate for a complete board under the total.
* My builds has Undo after Delete.
* The order's picture has a short alt text, since its parts are listed under it, and the Build box says "No specs" for a part with none.
* On a network, the must-use file is written only by a network admin in wp-admin.
* French (Canada).

= 0.8.0 =
* Nothing is picked for the shopper. After the deck, each step labels its recommendation, and the board and the total count only what was picked, with an estimate of the complete board beside the total.
* A signed-in customer saves a build from the review and finds it under My builds in My account, with its picture, its total today and the date it was saved. Open takes it back to the builder, checked again; Rename and Delete work without JavaScript.
* "Read every part again" makes the resized copies of layer images that are missing, and the update to 0.8.0 makes them in the background.
* With Yoast SEO, a shared build's address keeps its brackets encoded.
* The board turns over. The grip tape step shows its top: the deck's outline, the grip tape filled into it, a bolt head at each hole and the wheels at the edges. A button by the board turns it over on any step, and the description says which side is shown. A grip's layer image is now a swatch of the tape, and a hardware's can be one bolt's head.
* For the workshop: an order with a build shows it in a Build box, part by part with the specs it was sold with, and warns when the order's lines no longer match it. The assembly ticket prints from there, or for many orders at once from the orders list, which also gains an Assembly column.
* For the customer: the order's page in My account and the order emails show the build's picture under its kit, with the parts under it, and the emails say the lead time and the returns notice.
* Privacy: WordPress's personal data export and erasure include saved builds, a deleted account's builds go with it, on a network too, and the privacy policy guide gains a suggested paragraph.

= 0.7.0 =
* Each part's Part specs panel has a Picture group with a Layer image field: a transparent PNG, WebP or AVIF from the Media Library, shown at the size the picture draws the part. An image that is not transparent, is too small, or is another kind of file is refused, and the notice says why.
* The builder draws the board to scale as the shopper picks: deck, grip, trucks and wheels, each from its layer image, with the parts that have none shown as photos beside it.
* A build in the cart shows a picture of it, made in the background, in place of the deck's photo. A shared build link unfurls with that picture, the build's name and its total.
* Pictures not shown for 30 days are deleted, and the folder is kept under 200 MB. Site Health says when the host cannot make them, or when parts' layer images have no resized copies.
* Updating from 0.6.0 by uploading the zip and choosing Replace current with uploaded works in one step, and the uploaded zip is deleted. From a release older than 0.6.0, deactivate the plugin before updating, then activate it again.
* The seeded Independent truck chart gives each size's baseplate, from Independent's own pages. An upgrade fills the baseplates your copy of the chart leaves empty, and keeps any you typed.

= 0.6.0 =
* The builder: a kit's page shows it in place of the add-to-cart form, one step a slot, with the parts that fit, the total kept in view, and a review that adds the build to the cart.
* The Builder block shows a kit's builder on any page or post, and a filter can send a kit's page to it.
* Presets: a shopper can start from any of a kit's presets. One holding a sold-out part says so on its tile.
* A part that no longer fits after an earlier pick changes is named in a panel, with Use these and Undo.
* Width and brand filters, and Show more on a step with many parts.
* On a phone, a bar at the foot of the screen keeps the total and the next step in reach.
* Each build in the cart has an Edit build link that opens the builder at the review. Adding there takes the old build's place at the same quantity.
* A line under the total says what shipping costs or how far the build is from free shipping, worded from your shipping zones for a shopper whose address the shop holds, or by another plugin.
* Each step has an address of its own, so Back and Forward work, and the review has a link to the build to share. Search engines index the clean page only.
* After your parts are read again in the background, the first shopper to open the builder no longer waits for them.
* A slot can no longer be keyed step, assembly, preset or review. A build's link uses those words for itself. The upgrade renames such a slot in a kit you saved before, to review_slot for instance, keeps its label, and notes the kit in WooCommerce's log.

= 0.5.0 =
* A build can be added to the cart: the kit with a line for each part, each at your shop's own price, with the assembly fee on the kit's line.
* A kit added to a cart with no build is refused, whichever way it arrives.
* A build in the cart stays together: its quantity sets its parts', removing any line removes the build, and Undo brings all of it back.
* Before an order is placed, each build is checked again against your stock and your parts' specs.
* The build discount setting now comes off each part of a build in the cart, with the part's own price struck through.
* A coupon for a kit reaches its parts. A fixed product coupon lands on the kit's line, or on each part too if you choose that in the settings.
* A coupon that leaves a product, a category or sale items out still leaves that part out when it is in a build.
* Order again on an order with a build puts the build back whole, checked against your stock and specs as they are now, or leaves it out and says so.
* The cart's count shows a build as one item.
* A build is shown as one group in the Cart and Checkout blocks, the Mini-Cart and a classic cart or checkout: each part sits under its kit, says which slot it fills, and cannot be changed or removed alone.
* A build you assemble ships as one package, even where another plugin splits a cart into several.
* Apple Pay and Google Pay buttons from WooCommerce Stripe Gateway and WooPayments are kept off a kit's page, where they could not add a build.
* An order keeps each build together: the kit's line shows whether it is assembled and lists its parts, each part's line says which slot it fills, and the parts' specs are kept with the order as they were when it was placed.
* The cart charges each part at the price your shop holds at that moment.
* The builder's prices include tax for the shopper's own address, where your shop shows prices with tax.
* The classic mini-cart widget indents a build's parts under its kit.
* An order no longer queues background work for each product it sells.
* A coupon added or removed on an order's screen treats a build as the cart did.
* An order keeps each part's SKU as it was when the build was sold.
* A kit cannot be added to an order by hand from the order's screen. Add its parts instead.
* On a shop that shows prices without tax, every shopper is priced from one stored set of parts, whatever their address.

= 0.4.0 =
* A new product type, Builder kit: the product a shopper will build from parts. It cannot be bought as an ordinary product, and it holds no price of its own.
* A Build tab on a kit: its slots and what may fill each, the fit rules, up to six ready builds, and assembly with its fee. What cannot be saved is named with a link to its field, and the rest is saved.
* Five new settings: a build discount, where a fixed coupon lands, how often one address may ask for a build, a trusted proxy header, and what a new kit starts with.
* The builder's own address for a build's state, which the builder page will ask in a later version: which parts fit, why others do not, and what the build costs. It is read-only and limited for each address.
* Two abilities for signed-in tools, to check a build and to price one.
* Other plugins can rule a part out, price some shoppers apart, and translate a kit's own words.
* The Catalogue check lists a kit whose settings can no longer be read.
* A kit stays out of your catalogue, search results, feeds and sitemaps, Yoast SEO's among them.
* The Catalogue check now reads your kits: a slot with no parts or nothing in stock, a part missing a spec its slot needs, a ready build that no longer fits.
* The Part specs tab opens the group of fields a product's slot needs.
* A product that no kit takes no longer shows Part specs fields in its variations.
* When a value on the Part specs tab is not saved, the notice is now a link that takes you to its field.
* Site Health's Info tab shows the state of the specs index in words.

= 0.3.1 =
* Fixed: the Part specs fields no longer add to what a product's edit form sends unless their group is open. On a host that limits a form to 1,000 fields, a product with many variations could go over the limit when updated, and other plugins' settings on that product, its short description or its slug could go unsaved.
* A link to a variation's Part specs now checks a moment later that the fields are still in view.

= 0.3.0 =
* The index of part specs: one value per part and spec, from the part's own fields, an attribute the shop maps or a maker's size chart.
* A Part specs tab on each product, and the same fields in each variation, where the shop fills in what the builder needs to know of a part.
* WooCommerce > Builder, where the shop keeps each truck maker's size chart.
* Import and export under WooCommerce > Builder: download every part's specs as a CSV file, fill it in with a spreadsheet, and import it. The file is checked and shown first, and nothing changes until you confirm.
* A Catalogue check under WooCommerce > Builder: lists the parts whose sources disagree or hold a value that cannot be read, and background work that failed, each with a link to where it is fixed.
* The same work from the command line, for shops that use WP-CLI: export and import specs, run the Catalogue check, and rebuild the index.
* Every part is read into the index when the plugin is installed, updated or activated, and the Catalogue check has a button to read them all again.
* Three Site Health tests, which say when the specs index was not rebuilt, a background job failed or an import stopped, or the Catalogue check has something to fix.
* A settings screen, WooCommerce > Settings > Builder, to say which product attribute holds which spec and which source wins where two disagree. A variation takes an attribute from its parent product when it has none of its own.

= 0.2.0 =
* The fit rules: the checks that will decide which trucks, wheels, risers, bolts, bearings and grip go with a deck, from each part's specs.
* How a build is priced, and the check every build will pass before it reaches the cart.
* Nothing a shopper or shop owner sees yet. The builder arrives in later versions.

= 0.1.0 =
* Foundation: the plugin skeleton, the two tables, the upgrade steps, uninstall, the update check, the test harness and the CI gates. Nothing a shopper or shop owner sees yet.

== Upgrade Notice ==

= 1.10.0 =
From 1.9.0 no step is needed. From a release before 1.9.0, deactivate the plugin before updating, then activate it again. Before rolling back to 1.9.0, download or print every ordered graphic: 1.9.0 deletes their files once they pass the retention.

= 1.9.0 =
Update from the updater or by uploading the zip; from 1.8.0 no step is needed. From a release before 1.8.0, deactivate the plugin before updating, then activate it again. Updates are supported from 1.0.0 and later releases.

= 1.8.0 =
Update from the updater or by uploading the zip; from 1.7.0 no step is needed. From a release before 1.7.0, deactivate the plugin before updating, then activate it again. Updates are supported from 1.0.0 and later releases.

= 1.7.0 =
Update from the updater or by uploading the zip; no step is needed.

= 1.6.0 =
Update from the updater or by uploading the zip; no step is needed.

= 1.5.0 =
Update from the updater or by uploading the zip; no step is needed.

= 1.4.0 =
Update from the updater or by uploading the zip; no step is needed.

= 1.3.0 =
Update from the updater or by uploading the zip; no step is needed. A kit saved before 1.3.0 has the builder's wheel sizes, and offers smart swaps, Help me choose, and the cards' picks and ratings, until its Build tab turns them off.

= 1.2.0 =
Update from the updater or by uploading the zip; no step is needed. A kit saved before 1.2.0 keeps its builder on its own page, its button on its decks' pages and the builder's width guide, and every part stays offered.

= 1.1.0 =
Update from the updater or by uploading the zip; no step is needed. A kit saved before 1.1.0 keeps playful motion. A grip's layer image is now the whole sheet shot flat from above; grip strips saved under 1.0 still draw as before.

= 1.0.0 =
Update as usual, from the updater or by uploading the zip. No step is needed, from any earlier release.

= 0.9.0 =
Update as usual, from the updater or by uploading the zip. No step is needed, from any earlier release. On a network, a network admin's next visit to wp-admin writes the must-use file again.

= 0.8.0 =
Update as usual, from the updater or by uploading the zip. The update makes any resized copies of layer images that are missing, in the background.

= 0.7.0 =
From 0.6.0, update as usual.
