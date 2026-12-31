# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html). One entry per milestone; `v1.0.0` closes milestone 10 (D-236).

## [1.15.0] - 2026-12-30

### Changed

- Fill to edges in the graphic editor is a button with its words, under the turns, in place of an icon read as full screen, so the note under the deck names a button the shopper can see (#427).
- Fill to edges keeps your graphic where you put it, moving it only as far as it must to cover the whole deck, so you no longer drag it back after filling (#423).
- The deck step opens on its width question: the guided start now follows it and the ready builds, named "Find a build for you" for the builds it finds, where "Help me choose" sat above the question and read as help with the width (#428).
- On a phone the builder's first screen shows the deck step's question: until a part is picked the board's place is a line saying so, not an empty outline of a board (#429).
- The Overview's setup list asks for the Catalogue check again when the shop has changed since its last run, and says why, where it read as a check never run (#433).
- On a builder page that starts on the deck step a visitor's browser asks for the sizing chart ahead, so its first open is quick, and an open within a minute of the last comes from the browser too (#434).

### Deprecated

- What 1.14.0's code still reaches, or its container still lists, waits for 1.16.0, each noted where it is (D-3686): the classes `Cart\BoardForHooks`, `Front\Words` and `Support\NotOffered`; `Front\BuilderPage::sent()`, `Front\PageTitle::asking()` and `::base()`, `Cart\ShowHooks::styles()` and `::schema()`, `Order\TicketPage::pages()`, `Words\GraphicWords::held()`, `Service\Health::since()`, `Service\ArtPlacing::holds()`, `Front\BuildLink::isClean()`, `Adapter\WooPartLooks::key()`, `Adapter\WooPartCards::byAddress()`, `Adapter\WooPartLayers::allNamed()`, and `Port\Kits::forget()` and `::warm()`; and the `$boardFor` parameter of `Front\BuildLink`'s constructor and of `Front\BuilderView\DeckStepLink::of()`, which 1.14.0's code still passes (the 1.15.0 audit's U-5).

### Removed

- `Domain\Kit\BuildTerms`' copies of the state route's settings, as D-4120 planned: `RATE`, `PROXY`, `RATE_DEFAULT`, `RATE_MIN`, `RATE_MAX`, `rateFrom()`, `headerFrom()`, `$rateLimit` and `$proxyHeader`, and the two keys in `toArray()`. Their home is `Service\RouteTerms`, which reads the stored settings through the new `Port\RouteSettings` port, by `Service\ShopRoute::of()` (D-4240).
- What 1.14.0's container no longer lists, as it names each nowhere but in its own file (D-4119, D-3686): `Admin\BuildTab\Guides`, `Admin\Capability`, `Admin\PartSpecsLayout`, `Admin\PartSpecs\Refusals`, `Domain\Graphic\GraphicRoom`, `Hooks\CliHooks`, `Support\LayerMeta`, `Support\PartRank` and `Support\StoredKit`. Their homes are `WheelGuideCard`, `Support\StaffCapability`, `PartRefusals`, `Hooks\CliCommands`, `Adapter\PartMeta` and `Adapter\KitDocuments`.
- What only 1.13.0's code reached (D-208, D-4124): `Front\BuilderView\ForQuestion`, `Front\BuilderView\WidthAsked`, `Order\BoardForOrder` and `Cart\KitLineEntries`, whose home is `Cart\BuildLineEntries`; `Admin\Settings\PrintTermFields::summary()` and `::problem()`, whose homes are `PrintSummary::of()` and `PrintProblemWords::of()`; `Cart\BoardForHooks::posted()`, `Front\BoardFor::KEY` and `::kept()`, `Support\BoardForKeys::REQUEST`, `Front\LinkAdded::boardFor()`, and `Front\ArtworkStartAnswer::SIMPLE` and `::VARIABLE`, whose values `DeckPageForm` holds.

### Fixed

- A deck's link to the builder made before the deck was removed from the kit, or typed with a deck the kit does not sell, asks the kit's own widths, rather than an empty question with no way on.
- The builder moves on from a page whose address holds a lone %, such as a campaign link's `?utm=50%off`: before, the step changed but the address and Back did not (the 1.15.0 audit's A-1).
- A theme's `--cbuild-ease` eases the board's moments too, as it does the cards and the step (the 1.15.0 audit's F-1).
- Back to another page pressed while the builder waits for an answer, as just after the sizing chart is closed, leaves the page in Firefox too, rather than reloading the step (#436).
- The same Back on Safari and other WebKit browsers: a request the network fails is asked once again before the builder falls back to loading the page (#436).
- A step asked ahead of the shopper's next move is not asked again when it fails, so Safari's console stays clear as the page is left (#436).
- Groups of chips that follow one another are as far apart as the rows inside a group: in the sizing chart, and in the graphic editor's Adjust.
- In French, the builder's setup heading reads « Mettre en place le configurateur », where it repeated itself (#435).
- On a phone the deck step's question is on the first screen in French too: "Pick a deck to start" is in the side line's smaller size, so it stays on one line in a longer language (#429).
- The privacy policy text the plugin suggests says, in the past tense, that the builder used to ask who a board is for, and that an answer given then stays on that order, unread, rather than that the builder asks it.
- When the shop refuses a change to your graphic just as the editor refreshes after an upload, the editor still says so and puts the graphic back, where it used to say nothing (#438).
- A refused graphic is no longer deleted when the shopper removes it or uploads another image in the builder that still shows it: it stays for the shop's days after the refusal, as the order's box says (#431).
- Site Health's Info tab joins the source order as the site's language joins a list, and writes the build discount and the rate limit as it writes a number; the copied report keeps them as stored.
- On a phone the sizing chart's answer, with its width buttons, is scrolled into view inside the chart once it is in, where it landed below the chart's fold (#426).
- Back after the sizing chart is closed leaves the deck step, as after any other view: the chart has its own history entry, at the step's address with it open, which Escape and Close go Back from, and a size asked inside it makes none (#425).
- Add artwork to this board, where it stands in for Add to cart, takes Add to cart's size, corners, weight and hover from the theme or the template's block, where they style Add to cart alone (#424).
- Add artwork to this board, on a deck whose page has no width chosen, opens the builder on the deck step asking for the width, where it opened with the first width picked (#430). It stays on that deck: the builder asks its widths alone, then opens it at the width chosen with its editor, where it opened the whole complete builder with every deck of the kit.
- Once a complete takes over a deck you added on its own, the builder says so as before, and the next page you open no longer says it again (#432).

### Security

- The sizing chart's answer is kept by the browser for a visitor only, as a signed-in customer's holds the width remembered from their saved builds (D-4254).

## [1.14.0] - 2026-12-29

### Added

- The state route's answer gains `view.step.shelf.width.nearest`, which `schema/state.json` describes: for a width listed with none in stock, the line above the nearest widths that have decks and those widths as the width question's buttons (#414, D-4092).
- WooCommerce > Builder opens on an Overview (#391, D-4065): "Set up the builder", six steps ticked from the shop's state that the shop can hide for the site (`cbuild_setup_hidden`); four tiles for the graphics to approve, the Catalogue check, the kits and the decks that take a graphic; the oldest orders with a graphic waiting for staff; and the plugin's Site Health results. Server markup with no script, styled by `cbuild-overview`.
- WooCommerce Home's "Things to do next" gains "Set up the skateboard builder", done when the Overview's list is, from the same reading of the shop, through WooCommerce's own task list (D-4066).
- An order with a shopper's graphic waiting for staff carries `_cbuild_graphic_to_approve`, set at checkout and cleared by the review, and the migration `to_approve_1` marks the orders placed before (D-4070). The Orders list gains the view "Graphics to approve", at the query parameter `cbuild_to_approve`, with HPOS on or off, and the Products list lists the decks that take a graphic at the parameter `cbuild_takes_graphic`.

### Changed

- On a deck sold only with artwork, Add artwork to this board stands in for Add to cart and is drawn as the page's main action, as Add to cart is, with its words and hover, not as the theme's second button (#419, D-4122).
- The Import screen and `wp cbuild specs import` say the parts a file leaves as they are, and once done the parts changed and those already as the file has them, in the same words: "4 parts would stay as they are", "90 parts were changed", "10 parts were already as the file has them".
- In the graphic editor, Fill to edges is a quick icon button beside Turn left 90° and Turn right 90°, in view without opening Adjust, and the bare deck's note no longer sends the shopper into Adjust for it (#421, D-4123).
- Spec tables moves to `admin.php?page=cbuild&tab=tables`; an address with `table` and no tab still opens the chart (D-4073).
- WooCommerce > Settings > Builder's "Kits that set their own features" is a card shut until opened, listing only how each kit differs from the shop's defaults (D-4075).
- The builder's styles' budget is 10,520 B, Zach's call for the stage at 200 % text (D-4108).
- A complete added with the graphic of a deck already in the cart on its own, which takes that deck's line over, now says so: "The deck already in your cart is now part of this build." in WooCommerce's notices, by the plain form and by the Store API, and with the script in the builder's words once the add is done (#415, D-4077).
- The deck step starts on "What width do you ride?" alone: its widths, All widths and "I don't know", which opens the sizing chart, the shoe-size table with the shoe-size and height pickers, as a dialog. Focus stays inside it, Escape closes it and focus comes back to "I don't know", and a width picked closes it. Without the script "I don't know" loads the step with the chart drawn open (#420, D-4124).
- On the Settings tab with no script, each whole number's note says what the setting does, then its range, in one pattern; the requests-a-minute note said its range first (ADM-403).
- The specs import's dry run in WP-CLI counts the rows it cannot read as the Import screen does (ADM-502).
- CI's Lighthouse job says the runner's speed, Lighthouse's median benchmarkIndex, beside its medians, and a red on LCP or TBT on a runner under the floor of 2,500 is rerun by itself, at most twice a run, as the benchmarks and browser jobs on a slow runner are. A red on a runner at normal speed stays red (D-4198).

### Deprecated

- `Admin\Capability::held()`, `Admin\PartSpecs\Refusals` and `Service\Health::since()`, which no code of this release calls, wait for 1.15.0: 1.13.0's container still lists them, by the names its code calls on other objects (D-3899, D-3929). So do the members and classes 1.13.0's code still reaches or its container still lists, each noted where it is.

### Removed

- "Who's this board for?", with the bar's "For: … Change" line, the width question worded for a gift or a first board, and Help me choose drawn as a button for them (#420, D-4124, amending D-3803, D-3965, D-4036 and D-4091). The link key `cbuild[_for]` is read no more, the add's `cbuild[for]` is ignored, and no cart line or order is given `cbuild_for` or `_cbuild_line_for` (amending D-3891 and D-4010). An order placed on 1.13.0 keeps its `_cbuild_line_for`: the order screen hides it and the personal data export still lists it. The state route's `view.step.for`, `view.bar.for` and `view.guide.button` are gone, and `view.step.shelf.width.guide` gains `heading` and `close`. What 1.13.0's code reaches in the update's request stays until 1.15.0: `Front\BuilderView\ForQuestion`, `Front\BuilderView\WidthAsked`, `Front\BoardFor`, `Front\LinkAdded::boardFor()`, `Front\BuilderView\DeckStepLink::of()`'s second argument, `Front\BuildLink`'s `boardFor`, `Cart\BoardForHooks::sent()` and `::posted()`, and `Order\BoardForOrder`, each answering as for a link that says nothing. `Front\BoardFor::helped()`, which only 1.13.0's step reached, is removed.
- `Admin\Form\Field`'s thirteen list methods (`listed()`, `words()`, `ordered()`, `distinct()`, `fixed()`, `carries()`, `range()`, `narrow()`, `titled()`, `headed()`, `figures()`, `linking()` and `compact()`), `Admin\Form\Rows::edits()` and `::table()`, which only they read, `Admin\BuildTab\Cards::kinds()` and `::slotLabel()`, and `Abilities\CatalogueCheckAbility::CATEGORY` and `::category()`: only 1.12.0's code called them (ADM-7, ADM-12, W6-10; D-3899, D-3920). The category is `Abilities\AbilityCategory::NAME`.

### Fixed

- On a step after the deck, a link that keeps "All widths" no longer shows each look in its smallest size: the card shows the size the build asks, as it does without it (D-4213).
- In deck-alone mode the panel, the bar, the summary and the status region say the deck's own price, which Add this deck to cart charges, not its price as a part of a complete less the build discount; the summary shows no build discount, and the deck step's cards show their own prices with no "Included" or change under them (#401, D-4076).
- In the deck step's artwork state the list's count, Show more and Show sold out are hidden with the other cards, and come back with Choose a different deck (#406, D-4090).
- With risers too thin picked, the review's risers row and the cart's kit line say "Too thin for your wheels, which need ¼″", as the riser's card does, where they said the wheels' "Needs ¼″ risers with your trucks" (D-4117).
- A background job that keeps parts' rows reads each part from the shop as it is at that moment, not as an earlier job in the same Action Scheduler batch left it in WordPress's runtime cache. A part put back in stock while a batch ran could be kept as sold out, and every visitor was then told it was (#416).
- In a complete's flow, an upload placed on the deck step asks for the step's view again, as deck-alone mode does: the bar's arrival date counts the graphic's days, and the status region no longer asks for an upload, without Next or a reload. A move's answer that comes in after that view is drawn in the editor the view brings (#405).
- In the graphic editor the shopper's later choice wins: Remove graphic and then a new image before the removal is answered places the new graphic, where its placement was sent with no graphic and lost; a move answered after a new image is placed no longer draws the old graphic; and a turn or a framing pressed while Remove graphic is on its way sends nothing. A refusal the plugin did not write, as WordPress's "No route was found", is said in the builder's own words (#402, D-4078, D-4079).
- Under a theme that shortens animations for reduced motion, the graphic editor's form no longer moves down as the builder's script loads (D-4224).
- On a touch screen, a graphic dragged with one finger is kept when a second finger touches the deck and lifts without moving (D-4215).
- The graphic editor keeps what the shopper did while the view it asks for after an upload is on its way: a refusal stays on the screen, a placement the shop kept is not put back, and an upload chosen meanwhile keeps its progress (#418, D-4094).
- A deck width with none in stock, reached by a link, offers the nearest widths that have decks, with their counts, as buttons, as Help me pick a width does for an empty width (#414, D-4092).
- On the risers step, a riser too thin for the wheels says "Too thin for your wheels, which need ¼″", not the wheels' own "Needs ¼″ risers with your trucks" (W6 of the M24 walkthrough, D-4107).
- A swap is checked with the whole build only once its own slot judges it fits, and a step's shelf takes the step's own judgement and size target, so a full shelf no longer judges each part twice (ROT-D-1, ROT-D-2; D-4127, D-4128).
- A kept time that names no real time, such as 31 February, reads as none, and a shopper's graphic whose time does not read stays while an order holds it (ROT-D-5, D-4129).
- The graphic editor's requests and the cart's Add to cart give up after 10 seconds and say so, so a request that never answers no longer holds the button (ROT-F-702, ROT-F-502; D-4130).
- The graphic editor's refusals are said again when the same one repeats (ROT-F-703, D-4131).
- Without the script, the error summary takes focus as the page loads where it stopped the shopper's move (the state's `view.errors.focus`, new), and the skip link no longer asks the server for the build again (ROT-F-402, ROT-F-501; D-4132, D-4133).
- An image that arrives for a part already replaced in the 3D view is put on nothing, so AR exports once a pick (ROT-F-602, D-4134).
- The lists' Add artwork button's accessible name starts with the words it shows (ROT-F-101, D-4135).
- The review's link and name fields are bounded by 3:1 or more, a swipe on the proof's deck scrolls the review, and the graphic editor keeps its deck drawn at 320 px with the text at 200 % (ROT-F-704, ROT-F-401, ROT-F-701; D-4136 to D-4138).
- A Save build that is refused goes back to the kit's review with the build, not to an empty My builds (ROT-F-201, D-4139).
- A width chosen from the sizing chart's answer takes the keyboard's focus, where focus was left on the page (D-4223).
- A screen reader hears "Help me pick a width"'s answer while the sizing chart is open: the chart has its own status, as the QR code's dialog does (D-4214).
- At 200 % text on an upright phone, the picture's stage scrolls with the page and grows to hold its words and the whole board, where it stuck at the top with the board squeezed and Underside and Top cut in half (WCAG 1.4.4, 1.4.10; W3 of the M24 walkthrough, D-4108).
- Once the graphic is turned, the editor says the width it covers across the deck, so turned a quarter and fitted it is said as 100 % of the deck's width, not the unturned 70 % (W1 of the M24 walkthrough, #411, D-4106).
- A link that filters a step by a brand the shop has no name for lists the step's parts unfiltered, where it listed them narrowed with no Clear to undo it (D-4217).
- A `cbuild_guided_start` answer whose wheels end below where they start no longer leaves the guided start with no ready build: the end is left out, so the wheels run from the start up (ROT-D-4).
- A price, a shipping amount or a currency setting past what the plugin can add up (an amount too large to hold) is refused, where it gave a wrong amount: such a part is not offered, the cart keeps the shop's price and the shipping line names no amount (D-4211, D-4228).
- A size of a thousand units or more is read back where it is named: the state route's `width`, the build link's size and width, and a plugin's answer to the guided start take up to six whole digits, as a part's specs do, where they took three, so a size the chips name is never refused (TDOM-B1).
- A part a link brings that the kit cannot take is listed in the error summary with a link to its own step, not to the page shown (ROT-F-301).
- A brand the shop has deleted, which has no name, is left out of the step's brand filter and the shelf's chips, where it showed as its slug (ROT-F-204).
- Add to cart shows the builder busy only once the add has taken 300 ms, as a step's answer does, so a quick add no longer mutes the total (ROT-F-503).
- The page keeps the control in use where it was after an answer on a theme that scrolls smoothly (ROT-F-504).
- View in 3D takes focus at its press, and once the view has loaded leaves focus where the shopper has taken it meanwhile (ROT-F-505).
- A 3D view that cannot be set up after its renderer is made gives the renderer back and opens again on the next press, and the `cbuild:3d-failed` event's reason for it is `error`, not `webgl` (ROT-F-603).
- The 3D view frees its lighting's working memory once the lighting is made, and keeps only the 16 images that arrived last for parts that ask again (ROT-F-601, ROT-F-604).
- A tap on the graphic editor's deck sends nothing, and an upload whose last byte has gone gives the shop 60 seconds to answer (ROT-F-708, ROT-F-707).
- The start button reads a background with no alpha in either colour syntax as none (FRT-507).
- The graphic editor and the proofs draw the bare deck in the same maple as the board picture and the 3D view (FRT-506, D-4225).
- With Windows' contrast themes on, the shopper's graphic on the board picture and the editor's art keep their own colours (ROT-F-706).
- When the builder's script never loads, the deck step no longer keeps empty room for the editor's controls after the wait (ROT-F-705).
- An order's part pictures on the order screens and tickets ask for an image sized to each layer, not one size for all (FRT-512).
- The Catalogue check no longer names the shop's own image host as another where the uploads address writes the scheme's port, such as `:443` (D-4148).
- A table in the admin whose drawing fails gives the server's table back, as a form does (D-4155).
- A guest's ordered graphic is listed in a personal data export with the order's number, as the shop numbers it (D-4152).
- The Overview's list views and filters for the Orders and Products lists are added on admin screens alone, no longer on every REST request, and WooCommerce Home's task only where Home reads it, for a user who may manage the shop (D-4142, D-4143).
- The Overview lists the plugin's Site Health results only to someone who may view Site Health (D-4144).
- The Overview's count of steps done says "1 of 6 steps done" (D-4147).
- The Overview's figures for the decks that take a graphic and for the kits set up are read the same way as the settings' (D-4162, D-4163).
- In the cart, each build's Choose risers link is named by its build, as Edit build is, so two builds' links no longer read the same to a screen reader (ROT-S-3).
- A shop that keeps its sessions through its own session handler now has a deleted build kept for Undo reported by the personal data eraser (ROT-S-1).
- The orders list's Assembly column no longer loads each line's product to find a kit (ROT-S-2).
- A write the spec index refuses is logged and tried again, where it counted as done (ROT-S-4).
- In the list of spec charts, each chart's Edit button is named by its maker for a screen reader (ROT-A-201).
- The builder's abilities answer a failure they did not expect with "could not answer just now" and log it once an hour by its kind, where they answered with the failure's own message and logged nothing (ROT-A-301).
- Site Health's note on a data update that keeps failing says the last failure's message, where it said the logs held it, which they never did (ROT-A-501).
- In the admin's lists, a short column heading is named by the words it shows, then the column's full name, so a voice user can say what they see (ROT-A-601).
- A running import's progress sentence is a status, so a screen reader hears it change (ROT-A-602).
- The Overview's tiles say each number inside its sentence, such as "2 orders wait for your review", show no number for a check that has not run or a shop with no kit, and name their links "List the kits" and "List the decks" (A-12, ROT-A-203).
- The Overview's count of graphics to approve agrees with its table on the load that clears an order no line still holds (A-9).
- The Catalogue check's notice no longer counts the parts kept out on purpose among its notes (ROT-A-202).
- A part's chart choice says "Not set" when empty, as every other spec does (ROT-A-302).
- The list of spec charts says the same when empty with or without its script (ROT-A-402).
- The assembly tickets page keeps its heading and tools in its main landmark (ROT-A-401).
- An expired form for a graphic's review, the name key or the assembly tickets has a link back (ROT-A-503).
- Site Health names the site's own uploads folder where the composed pictures cannot be saved (ROT-A-502).
- A failed read of the update manifest is one warning in WooCommerce's log, saying why (ROT-A-504).
- On the Settings tab, "Kits that set their own features" is in a screen reader's list of headings (A-13).
- A second Catalogue check link to a variation on the same product screen opens it, where it did nothing and moved focus later (ROT-A-603).
- Site Health and the Catalogue check count failed background jobs to 100 in all, where three kinds of job were each counted to 100 and summed (ROT-S-9).
- A build already in the cart whose assembly fee the shop's currency settings can no longer write stops the order, as adding it would be refused, where it was charged no fee (ROT-S-6).
- A visitor's graphic the site would not move to the account they sign in to stays theirs to place, and is moved at their next sign-in, where it was left with no one who could place it (ROT-S-7).
- An order email that another mail plugin may send shows no picture of the shopper's own graphic, where it showed a broken image (ROT-S-14).
- A build can no longer be added to the cart with a part the shop marked out of stock while its stock count still showed some left; the cart now reads the part as the builder does (SRV-15).
- A part's colour or attribute names, and the shipping note's place names, show as plain text where a shop's term or WooCommerce's name holds markup or an HTML5 entity such as `&apos;` (SRV-13).
- The Catalogue check's and Site Health's sentences quote the "Read every part again" button by its own string, and the settings' and the part's help quote the "Your own graphic" switch by its label, so a translation of either reaches every sentence that names it (D-4150).
- The Layer image field's caption writes the part's size as the site writes numbers, each length with its unit, not with the price's decimal separator (D-4157).
- Two builds of one kit in the cart are named apart, "Complete skateboard (1 of 2)", in the line's name, Edit build and the remove control, in the Cart block and the classic cart, so a screen reader's list of links tells them apart. The line's "Build: 1 of 2" entry goes, as its name says it (#412, D-4083).
- The Products list opened from the Overview's "Decks that take a graphic" names its filter: a view, "Decks that take a graphic", with its count, shown as the current one in place of All (#391, D-4112).
- The artwork editor draws the deck the graphic leaves bare in maple, as the proof does, on any theme. On a dark theme it was near black (#408, D-4100).
- After each move, scale, turn or fit in the artwork editor, a screen reader hears where the graphic now is, once: its width as a share of the deck's, its turn and how far it is from the centre (#411, D-4101).
- The deck step with a graphic on the deck, and a deck bought alone: the editor's controls keep their room from the page's first paint, so nothing under them moves down as the script arrives. On a phone the print line, the legend and Remove graphic dropped about 500 px (#403, D-4081).
- WooCommerce Home's "Things to do next" lists "Set up the skateboard builder". Home reads its task lists over the REST API, where the task was never added (#391, D-4111).
- Under WooCommerce > Settings > Builder, the shut "Kits that set their own features" card is drawn as the cards above it: full width, its count beside its title and a chevron on the right (#391, D-4113).
- A build the shop no longer sells, or can't price just now, says what to do next when the cart refuses it: start another build, or try again in a moment.
- A chart's or an attribute's name of up to 190 letters in any alphabet saves, as the form allows; a name in Cyrillic or Greek was refused as too long at about half that.
- A deck bought alone finds its size's variation through the shop's product data store, so a plugin that replaces the store is asked.
- WooCommerce > Settings > Builder's Which source wins, and the Build tab's layers: each move is an arrow again, named by its row for a screen reader and in a tooltip, where it showed its full name as words, "Move down The maker's chart". The arrows show at a phone's width too, in place of a menu (#400, D-4080).
- At 320 px with the text at 200 %, words break between words, in English and French: a card's name and price, the review's rows and the width help's table no longer break a letter or two a line, and Change is no longer drawn over the review's price. A card's picture gives way to its words, and each review row puts its price and Change on a line of their own (#404, D-4082).
- An upload no longer deletes a graphic an order let go of, by a refusal or the order's end, while its order's line still names it: the graphic stays until its retention runs out. On the order, a refused line's box says how long the shop keeps the graphic and the date it goes, and says it again once the graphic is gone (#409, D-4096).
- The review says "Check your build" once, in the step's heading: the hidden heading that said it again is gone, and the proof's heading sits under the step's with no level skipped (#413, D-4084).
- The review says a part the engine warns of in its own words, as the step did: wheels that need risers with the trucks say "Needs ¼″ risers with your trucks" in place of "Fits", with a "Choose risers" link to the risers step. The cart's kit line says the same, with the same link (#410, D-4095).
- The width help's focus tests read focus after a keyboard press, so they pass on the Mac's WebKit as on Linux's (#417, D-4085).

### Security

- The development build's domutils, which svgo reads through `@wordpress/scripts`, is pinned to 4.1 by an npm override (Dependabot alerts 18, 21 and 22). Nothing the plugin ships carries it (D-4064).

## [1.13.0] - 2026-12-22

### Added

- Who the board is for goes with the build to the cart and the order. The add sends `cbuild[for]`, kept on the kit's cart line as `cbuild_for` and on its order line as `_cbuild_line_for`: `skate`, `first` or `gift`, none for Skip. Staff read it on the order screen as "Who it's for"; the shopper's pages and emails leave it out. A checkout plugin can read it to offer a gift's options (#380).
- "Not sure? Help me pick a width" on the deck step's width question: a shoe size, a height, or "I don't know the size" suggests a width with one line saying why, from the size guide the builder cites. Where no deck of that width is in stock, the step says so and offers the nearest widths that have decks, with their counts. It opens for a first board or a gift, and works without the script (#381, D-3885 to D-3889).
- The kit setting `common_width`, the shop's most common adult width, which "I don't know the size" suggests: 8.25 in unless the shop sets another in the Build tab's Width guide card (#381, D-3887).
- `cbuild_start_button` takes `alone`, which opens the builder in deck-alone mode (#374).
- A custom deck can be bought alone. "Add artwork to this board" on a deck's page opens the deck step on its own. Once your graphic is placed, a panel under the editor shows its proof, the deck's name and price and the two confirmations, then "Add this deck to cart" or "Build a complete with it", which goes on to the trucks with your art kept and says what the other parts cost at least. With and without the script (#374).
- A deck that takes your own graphic can go to the cart on its own with your artwork: one deck, with the proof checked and the rights confirmed as for a complete, sent with `cbuild[alone]` naming the kit, on the plain form or the Store API. A complete added later with the same artwork takes that deck's place in the cart, so it is never printed twice (#374).
- `cbuild_start_button` takes `step`, a slot of the kit's for the button to open the builder on (#373).
- The deck step asks "Who's this board for?" at its top: a skater, a first board, a gift, or Skip. A first board or a gift opens the width guide; the bar says the answer with Change, which asks again and keeps every pick. A width or a deck pressed first passes it by (#380).
- The upload is a drop zone around Choose file: drop an image on it, or paste one with Ctrl or Cmd+V while the editor shows, and it goes the way a chosen file does. A file of another type is refused as it is dropped. As the file is sent, its name, a thumbnail and its progress show, and each quarter sent is said politely. Without the script the plain form is unchanged (#390, D-3826).
- A pre-push hook, turned on by `composer hooks`, runs the build and the asset budgets when the commits pushed change the builder's assets or hold a merge, and stops a push that goes over (D-3863).
- Gate 56 reads the tests with PHPStan at level 0, with no site, and refuses a test that would not load or run: a method that overrides its parent's or a trait's against PHP's rules, an unknown class and a variable never set. The pre-commit hook runs it when a test's PHP is staged (D-4020).
- Tools > Export Personal Data lists who each board ordered was for, "Who ordered boards are for", with its own exporter, `creative-skateboard-builder-board-for`: each kit line of the orders billed to the address that keeps `_cbuild_line_for`, with the order's number, the board's name and the answer in words. The answer is kept and erased with its order (D-3958).

### Changed

- CI's check that a release pull request names its milestone's open issues runs on a pull request from a milestone's branch alone, so Dependabot's pull requests into main pass it (D-3789).
- "Add artwork to this board" on a deck's page opens the deck step with the upload in view and focused, with and without the script (#373).
- Once a deck that takes your own graphic is picked, the artwork editor takes the board's place on the page, the largest space there, with focus on its heading. Preview in 3D shows the board with your graphic, and Next, Choose a different deck or another step gives the board back, drawn with your last placement. On a phone the editor is the page's first block at the screen's full height. Without the script the editor's plain form is there too (#375).
- The width guide's link reads "Not sure? Help me pick a width" (#381).
- The admin's limits (the wheelbase, the width guide and the wheels' ranges, a header's and an attribute's longest name, the failures a reindex or an import stops after, the largest face photo) are written from the plugin's own constants through the shop's units, so the copy follows a limit that changes (D-3895).
- The Build tab quotes the builder's width question, its help link and its "I don't know" from the builder's own strings, so a rename reaches both (D-3897).
- One writer of the notice that leads to a refused field, and one builder of the Builder page's address (D-3896, D-3898).
- The import's progress asks again only once the last answer is in, so the bar never moves back, and the media field watches only WooCommerce's variations box (D-3939).
- The builder's script is 883 B smaller: See it at real size's opening, its QR code and the link it shares load with the 3D view, in its chunk, not with the page, and Quick Look and WebXR still open inside the tap (D-3940).
- The phone bar is fitted to a changed screen once a frame, and the page's sizes are not written again as the builder starts (the 1.13.0 whole read's F3-2, F3-6).
- For developers: `cbuildBlockLinks`, which the server hands the Builder block's editor script, carries the kit's edit address (`%d` for its ID) and the shop's defaults' address, so the script writes neither (F3-7).
- Site Health, the REST routes, the abilities, the WP-CLI commands and the update check each write a shared rule once: the address a request is counted by, the exported sheet's byte-order mark, the count of an import's refused rows, the action links, the commands' flags and the abilities' category (D-3920 to D-3922). Nothing a shop sees changes.
- A spec chart over its 100 sizes is refused with its own code, `chart_rows_too_many`, apart from a specs file over its rows, `rows_too_many`, which is unchanged (W2-6, D-3929).
- The builder's buttons have a stylesheet of their own, and the corner handles of the graphic editor take their places from the stylesheet, not inline styles (F2-11, F2-19).
- The integration tests read one moment each from the plugin's Clock, and the rate-limit tests count by a clock held mid-minute instead of sleeping up to fifteen seconds for the next one (D-3902).
- CI reruns a job that failed because its runner said it was too slow, the browser shards and parts now as well as the benchmarks, up to twice a run; where another job failed for its own reason beside it, the slow job is rerun alone and that red stays as it is (D-3866).
- CI runs each of the integration suite's variants in a job of its own, side by side, where two jobs ran three and four of them one after another; each half's check keeps its name and passes once its variants' jobs have (D-3864).
- CI makes the generated translation files itself on a lane's branch, as the landing does, and checks them, committing nothing, so Plugin Check, the zip and the update run on a lane's branch too; main, tags and pull requests into main keep the strict check of the committed files (D-3865).
- A deck that takes your own graphic is sold only with your artwork: its page offers "Add artwork to this board" in place of Add to cart and the quantity, which opens the deck step with the deck picked; at the review a build on it with no graphic names "Add your artwork", linked to the deck step, and Add to cart waits; and the cart refuses the complete with none, or the deck added on its own, from the plain form or the Store API (#373).
- The brands come with a width's decks in their place, with no move as they are laid out (#381).
- A deck that takes your own graphic, once picked, stays as the step's summary with "Choose a different deck", the other decks and filters give way at once, and the artwork panel sits under it; the cards come back with the pick kept (#375).
- The deck step asks the width alone first: each width with how many decks are in stock, a width with none not offered, and All widths to see every deck. The search and the brand filter come with the decks, and "Search decks" leads past the width for a shopper who knows the deck (#381).
- The artwork editor is handled directly: drag the graphic, drag a corner to scale it with its shape kept, hold Option or Alt on a corner to turn it (Shift for 15° steps), or pinch and twist on a phone; a turn comes to rest on a right angle within 3°. Two icon buttons turn it 90°, and Adjust, closed until asked for, holds Size, Position, Fit to deck and Fill to edges (#377, D-3821, D-3822).
- A graphic need not cover the deck: it may be as small as a tenth of the deck's width and placed anywhere so long as that much of it stays on the deck, never held by its middle, so a large or turned picture's title can be dragged onto the deck. A bare deck is said as information (#377, D-3820).
- Before the upload, the editor names the least size for a sharp print that fills the picked deck, at 200 DPI, and keeps three tips for the best print in a closed "Getting the best print", with and without the script (#378, D-3824).
- The 3D board is not drawn again while the shopper places their graphic, so a drag sends nothing to the graphics card: Preview in 3D draws it once with the graphic as kept, the last change winning, and Back to your artwork returns to the editor (#376, D-3825).
- The builder's styles are held to 10,432 B and its script to 15,584 B, for the graphic editor's handles, preview and drop zone and the bar's room (D-3827, D-3829).
- A failed browser shard in CI writes its failed tests, by project, file and line, title and the error's first line, to the job's summary page, so a red is readable when the job's log is lost (D-3861).
- A lane's focused browser run takes a change to a builder module that handles pointer, keys, selection or the clipboard, listed in `tools/engine-input.txt`, to Firefox and WebKit too, as it does a stylesheet (D-3860).
- CI reruns a failed run's failed jobs once by itself where every one of them failed because its runner said it was too slow, as the integration benchmarks do, and says on the run's summary why it did or did not (D-3862).
- /verify runs every quick check (lint, analysis, architecture, the gates, the API check, the types and each part of `npm run check`) side by side before any long step, lets each run when another fails, and prints every failure before it stops, so one run shows every quick fault (D-3870).
- Help me choose is a button before the deck step for a first board or a gift, and a text link in the step's header for a skater (#380, D-3965).
- With a deck picked, the width's Change says that a new width clears the deck and checks the other parts again for fit (#381, D-3966).
- The QR dialog's styles load with the 3D view on a desktop, no longer in the builder's blocking stylesheet, which is 92 B smaller (F2-4, D-3979).
- The kit's block template prints the shop's notices before the builder, as WooCommerce's product template does (F7-10).
- The filter buttons a page begun on the previous release draws say what their number counts, as "8″, 1 part", as the chips do (F5-19).
- Deck-alone mode's "Parts from" is priced by the domain, `Domain\Pricing\LeastRest` (F5-6, D-3967).
- Under the deck step's width question, "Not sure? Help me pick a width" is a link while it is closed, which opens the guide in place, or as a new page without JavaScript. The page no longer sends the guide's table and its help until the guide is opened, or opens for a first board or a gift, so the builder shows sooner on a phone (D-4000, D-4001).
- A builder page opened past the start no longer sends Help me choose or the ready builds, which show only at the start; going back to the start from such a page loads it (D-4002).
- The Build tab's Choose a photo button for a preset takes its media types from the field, as a layer image's does (D-4004).
- `tools/lane.sh` refuses a lane while one of OrbStack's Linux machines holds its ports, naming the containers and their stop (D-4003).
- The builder's picture shows as soon as its own markup has arrived, rather than once the whole builder has, so the board, a page's largest paint, shows sooner on a slow line; nothing in it moves as the rest arrives (D-4050).

### Deprecated

- `Admin\Form\Field`'s thirteen list methods, `Admin\Capability::held()` and `Admin\PartSpecs\Refusals` are no longer called by this release, and go in 1.14.0 (D-3899).

### Removed

- `Builder::bearingsIncluded()`, `HttpManifestSource::flush()` and `BuildGraphic::printing()`, which no code of this release or of 1.12.0 calls (D-3790).

### Fixed

- The cart now says when a part in a build no longer fits as soon as the shop changes the part's specs. A background job, or another shopper's request, that read the part just before the change could keep its old specs for up to an hour after it, and the cart judged the build on them (#392, D-3875).
- A slot dragged on the Build tab now counts as a change, so leaving the page warns (D-3935).
- The Mixed pack's Move up and Move down buttons are named by one translated pattern with the wheel's name (D-3936).
- A link in a form's summary to a field in a card that was shut opens the card and moves to the field, on Settings, Import and Spec tables too (D-3938).
- The current tab's line in the admin's header shows in WordPress's Classic colour scheme (D-3939).
- A second late answer, or the same rate limit twice, and a 3D view that fails again once its lost context is restored, are said again in the status region, not left silent (F3-3, F3-5).
- Add to cart from the review's script works where the Store API's address carries a query, as a language plugin's `?lang=fr` (F3-12).
- "Help me pick a width" and the guided start name the same width for one row: a deck on backorder with none left is counted sold out by both, and the width question's counts agree with the deck cards (D-3876).
- A refusal reason that is not valid UTF-8 is refused in the print settings, as other text the plugin counts is (D-3877).
- The check-build ability's schema lists each fit severity the plugin has, read from the plugin's own list, so a new severity can't make WordPress refuse the ability's answer (D-3920).
- A search on a step that finds nothing to list counts the parts that don't fit by their size too, as the shelf matches them, so "2 parts match, but they don't fit your build" is said for a size's name (W2-12, D-3929).
- A guided start's tile and a preset's tile read a part's picture by one rule: a part with no picture is no longer marked drawn in a preset's tile (W1-2, D-3925).
- The graphic editor says how much of an upload has gone in a language WordPress names with a variant, as German (formal) or Portuguese (AO90), where it had said nothing (F2-1).
- The graphic editor refuses an answer without the cut line's width or the words it says, rather than failing on a drag (F2-2).
- After a refused upload, the graphic editor no longer says a share sent once the refusal is read out (F2-17, D-3946).
- In 3D, where the browser can't lay your own graphic where you placed it on the deck, the deck stays its maple and says the graphic isn't drawn, where it used to show the whole image stretched across the underside (D-3931).
- In AR on Android, placing the board again says so again to a screen reader (D-3932), and the ring that shows where the floor is has a dark edge, so it shows on a pale floor too (D-3933).
- The end of the step, as the ready builds' cards, the graphic's upload and the review's last lines, now has room above the total bar, and above what the bar says over itself, on a desktop, where the panel scrolls on its own beside the board. At the panel's end the scroll carries on to the page (#382, D-3793, D-3792).
- With large text on a phone, the total bar's buttons and the review's Change keep their words whole on a theme that breaks words anywhere. A bar taller than a third of the screen now scrolls with the page, so the cards keep the screen (#387, D-3840, D-3841).
- Edit build in the cart now opens a build with its own graphic, placed as it was in the cart, and Save changes keeps each build's graphic. A build added with no graphic opens with none, and one whose graphic the shop no longer keeps says so (#384, D-3842).
- WooCommerce > Settings > Emails now opens the settings of Graphic approved, Graphic refused and Graphic waiting for approval. Their screens were empty. The plugin adds the three emails to WooCommerce's list under their IDs, not their class names (#385, D-3843).
- Refusing a shopper's graphic on an order not yet paid now takes the deck and its tax off the order's total and notes the new total. Before, the shopper read that the deck comes off what they pay while the total still held it. A paid order is refunded as before (#386, D-3844).
- Two builds of one kit that can't be bought as they are are now told apart: the notice names each "(1 of 2)", and its line in the cart says the same. Before, the notice said the same sentences twice (#388, D-3845).
- The shop's email for an order's graphics to approve now counts them in its subject and heading, "2 graphics to approve on order #…", as its first sentence does. One graphic reads as before (#389, D-3846).
- The domain's mutation run is at 100 % again on Infection 0.35.16: the ready builds' deck width is ranked with no equivalent mutant, and an upload refusal's message is tested (D-3867).
- The stage is named by the editor's title while the editor holds it, and the order screen's parts region is named apart from its build's section, so no two regions share a name (F7-11, D-3970).
- The graphic editor's controls are a group named "Place your graphic", with the hint as its description, not as its name (F7-7).
- The bar's Change is named "Change who the board is for" (F7-13).
- A variation's link from a deck's page names the step the filter asks in the same form as the simple deck's (F6-5).
- Buying a deck alone, once your graphic is placed, the "Your deck" heading that takes focus is on the screen, clear of the bar and the picture, on a phone and on a desktop.
- A graphic removed and another chosen at once is placed: the view Remove graphic asked for no longer comes in while the upload is on its way and hides the new graphic, or sends its placement for none.
- An upload that sends nothing for 30 seconds is given up, and the editor says it failed, where it stayed busy.
- The upload's progress bar is named "Upload progress", where it was named "Sent".
- A new width clears the picked deck where its look is not made in that width, as Change on the width says, and the status says so. Before, the deck stayed picked and priced.
- In deck-alone mode the bar's total is the deck's own price, as the deck is added, without the kit's assembly.
- After Choose a different deck, focus is on the picked deck's card, not the page's body.
- For a gift, the width question asks "What width do they ride?".
- Who the board is for sits on a row of its own at the top of the bar, so Next stays on one line beside the total.
- Once your graphic is placed, the deck you are editing is on the screen: it comes first in the editor, the help for the first upload gives way, and the page brings it into view, where it was below the screen at 1280 by 900 pixels and on a phone.
- On a phone, at the end of the review, the bar no longer covers the picture's Underside and Top buttons.
- When every deck of an order is refused, the last refusal email no longer says the rest of the order goes ahead.
- Following a deck's Upload your graphic link brings the editor to the top of the screen as it takes focus. On a phone, the editor could end up focused but above the screen (D-4058).
- On a phone, a deck bought alone from its page shows the whole artwork editor. It was cut off at a third of the screen, the upload sometimes under its edge, with no way to scroll to the rest (D-4063).

### Security

- Staff who manage the shop can still see any shopper's graphic, but can place, cart and order only their own, so a customer's upload never goes on staff's order or loses its Delete (D-3900).
- Dashboard > Updates > Check again empties the plugin's cached release manifest only for someone who may update plugins, as WordPress's own check asks (D-3901).

## [1.12.0] - 2026-12-20

### Changed

- The decisions are one file each, `docs/decisions/D-NNNN.md`, in the shape of MADR's with the release each shipped in; `docs/DECISIONS.md` is their index by area and `docs/decisions/README.md` their index by release, both written from the files and held to them by gate 44 (D-3780).
- Rules, values and messages the plugin wrote twice are written once, with no change to what a shopper or a shop sees: the count of placements and image reads, the cart line of a build with an ID, the order snapshot's assembly flag, the graphic and print settings' ranges, the bearings rule, a part's stored specs, the name My builds, the build link's reading of a request, and the admin kit's icons (the 1.12.0 release audit's DRY and SOLID findings, D-3730).
- A limit or a batch the admin says in words (the mapping's lines, the assembly time's and the returns notice's characters, the import's size, rows and batch, the reasons' lines, the lead days' most, the reindex's batch) is read from the constant that holds it, in the reader's number format (I18N-7, I18N-8).
- No translatable string takes a number as `%d`: a place is `%s` with the language's own number, and `composer i18n:check` refuses one (I18N-9). Pixels follow their number through `_n()` (I18N-10).
- The previous release's fixture of loaded classes is 1.11.0's, and names its release (UPG-1). The readme's 1.12.0 entry names the removed 1.7.0 class names (UPG-2).
- The deck step answers faster: its boards read each deck's layer image from the card the same request has just read, where they built every deck listed again from the shop (D-3785).
- My builds opens faster for a customer with many saved builds. A page of 100 builds read each build's kit and its parts from the shop again for every build, and now reads each once for the page: about 550 ms became about 140 ms on the machine measured (D-3745).
- For developers: the state route's benchmark under Redis starts its cold request with the runtime cache emptied and the server warm, as a shop's first request in a process is, and holds the request after an emptied server by its count of cache misses, not its time (D-3745).
- For developers: `composer check`'s unit step runs under paratest, one process a core, about three times faster; the coverage runs, Infection, CI and the pre-commit hook stay on PHPUnit (D-3739).
- For developers: Infection runs the unit suite once for both its configurations and reuses that coverage only on the tree it was made from (D-3738).
- For developers: the domain's path coverage runs in sixteen shards whatever the cores, each with a time limit that names a slow shard's files, and runs only when what it measures changed; the release's full run always runs it (D-3736, D-3741).
- For developers: the focused picker follows what `src/Wiring/` passes in and the classes a template uses, and gate 54 holds every class under `src/` to an integration test the picker can reach (D-3740).
- For developers: the focused picker runs a template's browser specs by the classes that render it (D-3733).
- For developers: the handback runs its independent steps side by side, in groups, with `i18n:check` and the focused run last (D-3734).
- For developers: PHPUnit runs the tests that failed last first and stops at the first defect before a commit (D-3737).
- For developers: test files over 1,000 lines are split by subject, one subject a file, and gate 46 holds them to it (D-3735).
- For developers: a CI browser shard on a runner over 3.5 times slower than the reference fails in its first minutes, naming the runner (D-3741).
- For developers: a rerun of a failed CI browser shard runs only the tests that failed (D-3744).
- For developers: the nightly canary runs its Chromium tests in shards and reports a timeout to its issue, where before it was cut off at an hour unreported (D-3744).
- For developers: a site start tries again when Docker Hub fails to serve an image layer (D-3699).
- For developers: the test that holds the handback's steps side by side counts how many ran at once, not the wall clock, which a loaded machine stretched (D-3734).
- For developers: a stopped integration run leaves no PHPUnit process behind in the site, and the next run stops one that was left (D-3689).
- For developers: the benchmarks run under Redis in CI as well, the self-tests share one `check()`, and a Chromium desktop run that draws no WebGL 2 fails rather than letting the 3D, AR and tricks tests skip (D-3731).
- For developers: #340's flake, not reproduced, stays open with a failure message that names the page it saw (D-3698).
- For developers: a change to one piece's partial of the builder's styles runs the specs that name its blocks on every engine, not the whole browser set; a Stylelint rule holds each partial to its own blocks, and seven rules that sat in another piece's partial moved (D-3746).
- For developers: when the handback falls back to the full /verify, its browser step picks tests against the handback's base, not HEAD, where a landing's committed change looked like none and no browser test ran; and a picker that sees no change where git sees one runs the whole Chromium step (D-3753).
- Tested up to WooCommerce 11.4. The newest test leg runs WordPress 7.2 with WooCommerce 11.4.0, and the oldest stays WordPress 7.0 with WooCommerce 11.2.0. The first graphic placement's query count leaves out the two options WooCommerce 11.4's fulfillments feature reads for itself, and still fails on a query of the plugin's own (D-3691).
- For developers: every CI browser shard but WebKit's runs two sites and two Playwright workers, one a site, where only chromium-desktop's did; WebKit's keep one and get a fourth shard on desktop and phone, and the shard counts are planned again (D-3766, D-3788).

### Removed

- For developers: the files of the fifteen 1.7.0 names that only aliased a moved class, which 1.10.0's services list leaves out and no code of 1.10.0 or 1.11.0 reaches: the eleven `Front\Words\` classes (`AssemblyWords`, `CardWords`, `FindingWords`, `GuideWords`, `LineWords`, `ListWords`, `NameWords`, `PriceWords`, `RefusalWords`, `SpecWords` and `SwapWords`, now `Words\`), `Front\RangeWords` (now `Words\RangeWords`), `Front\StateAnswer\OwnerWords` (now `Words\OwnerWords`) and `Admin\Form\Assets` (now `Admin\Form\KitAssets`) (D-2581, D-3686). `Front\Words`' own delegates stay.
- For developers: `Domain\Graphic\GraphicRetention::due()`, which no code of 1.10.0 or 1.11.0 calls. The purge asks `GraphicKept`, and `endsAt()` stays (D-2507, D-3686).

### Fixed

- The visitor requests settings card's help names the IP address it counts by, as the help is shown in place of the card's description (the 1.12.0 audit's UX-2, D-3752).
- In French, a number and its unit are held together by a no-break space, the reindex notice names what Site Health shows, and shoppers are « les clients » throughout (the 1.12.0 audit's UX-3 to UX-5, D-3752).
- While the 3D view is closed, the builder no longer reads and serialises the whole scene on every view (the 1.12.0 audit's PERF-2, D-3752).
- A French number in the admin kit's refusals and notes, the builder's words after a pick, Site Health's headings, WP-CLI, an email's text and a personal data export is its no-break space, not the text "&nbsp;" (the 1.12.0 release audit's I18N-2 to I18N-6, D-3742). One helper, `Words\PlainNumber`, gives it.
- The refusal email says that the board waits for its deck, and that the deck comes off what is paid, once: in the order's details, not again in its own words (D-3742).
- The measurement examples on the Build tab and the Part specs panel are written with the shop's decimal separator, so the example is a value the field takes (I18N-1).
- On the deck step, the 3D view draws the shopper's graphic on the deck's underside as it is uploaded and each time it is moved, rather than only once the next step is open (Cowork's 1.11.0 review, #361, D-3700).
- After Edit build and Save changes fix a build the cart refused, the Mini-Cart no longer goes on saying the old build cannot be bought: the page that edits a build leaves that build's refusal out of the cart it draws, and its review says what stops it. Another refused build in the cart is still said (Cowork's 1.11.0 review, #362, D-3701).
- The browser test of Edit build's Save changes waits for the note that the cart has the changed build to be visible before it opens the cart, as it matched the note's hidden text and opened the cart before the add had answered. The plugin already keeps the cart before the answer of a build's add, so no shop code changes (Cowork's 1.11.0 review, #368, D-3697).
- Under the shop's resolution floor, the review's error summary gives the proof's advice: Smaller alone where the graphic is at Fit to deck or smaller, and Fit to deck only where it would make the graphic sharper (Cowork's 1.11.0 review, #364, D-3710).
- The email that says the shop can't print the shopper's graphic says an assembled board waits for its deck, as the shop can't assemble it without one, rather than that the rest of the order goes ahead; the rest is said only for lines outside the board. `docs/HOOKS.md` says how a plugin that dates the order tells such a board from the keys the order already keeps; nothing new is stored (Cowork's 1.11.0 review, #365, D-3713).
- The note on a deck that carries the shopper's own graphic, in the cart, the checkout, the order pages and the emails, says "The graphic adds 21 days", not "Your own graphic adds 21 days" under the label "Your own graphic" (Cowork's 1.11.0 review, #366, D-3711).
- The order notes for staff when the shopper's graphic is approved or refused speak of the shopper rather than to them, no longer put "your own graphic" before the deck's name, and an approval on an order not paid says the deck goes to print once the order is paid (Cowork's 1.11.0 review, #367, D-3712).
- WooCommerce > Settings > Builder says under each card's heading what the card is for, as the page without its script does, among them that a kit set up before the shop's defaults keeps its own features; the reasons to refuse a graphic say that a reason typed there takes the place of all three, and list the plugin's own three under the field to copy (#363, D-3720).
- On the page Edit build opens, a second build in the cart that had lost one of its parts is taken out with its notice again, and the cart is looked over once, not twice (the 1.12.0 diff audit, D-3750).
- A Store API request that carries an edited build in its own address says that build's refusal with its words, not an empty message (the 1.12.0 diff audit, D-3750).
- The graphic emails sent as plain text keep an apostrophe: the refusal read "The shop cant print your graphic" (D-3760).
- The refused graphic email says once what became of the deck's price, in the deck's line in the order's details (the 1.12.0 diff audit, D-3761).
- In a right to left language, a shop with SCRIPT_DEBUG off, as live shops run, is served the builder's right to left styles: WordPress served the left to right file, and on a phone the step's name under the rail hung past the screen's edge (D-3773).
- On a slow phone the builder no longer moves as its page loads: it appears once its markup is whole, where the rail, the board and the parts list could each shift as the rest was read (#370, D-3786).
- At 320 px the review's rows keep each part's name readable: the price and Change take a row under the part below 360 px.
- The settings screen's French field notes show a no-break space in a range, not "&nbsp;", and the bleed's examples read 0,125 and 0,5 in French.
- In French at 320 px the bar's Next keeps its words on one line, so the bar is one height on every step.
- The order note of a refused graphic gives the reason as what the shopper was told, "Reason given to the shopper: “…”".
- My account and the order's emails say an assembled board waits for its refused deck, and an unpaid refusal says the deck comes off what the shopper pays (D-3732, amending D-2692).
- The note that the build is in the cart has padding, so its words do not touch its focus ring.

## [1.11.0] - 2026-12-15

### Added

- The kit's Build tab has one box in its Layout card, **Use the shop's defaults**, that puts every feature of the kit on the shop's defaults in one save, in place of choosing Shop default on each of twelve lists. A kit set up before 1.10.0 kept its own features on purpose, so no builder changed on the update (D-2495); this is the one step that moves it (Cowork's 1.10.0 review, #347, D-3270).
- A third confirmation at the proof, shown only in the soft band: "I have seen that this image may print a little soft, and I want it printed as it is." Its field is `cbuild[soft]` on the plain form and `soft` in the Store API's `cbuild` data, and a request without it is refused with `cbuild_graphic_unconfirmed`, as one without the other two is (#323, D-3171, D-3182).
- The editor says which edges of the deck the graphic leaves blank, and that Fill to edges covers the whole deck, announced with the resolution. The state route's `view.graphic.art.bare` carries the line (#343, D-3181).
- The note on a deck that carries the shopper's own graphic, in the cart and checkout, sits in a span with the class `cbuild-graphic-note`, which a theme or Creative Checkout may style whatever the label's language (#352, D-3257).
- A deck's order line that carries the shopper's own graphic keeps the days the graphic adds, as the checkout promised them, under `_cbuild_graphic_lead_days`, so a plugin that dates the order after checkout can add them (#344, D-3250).

### Changed

- The Build tab reads every category, brand and attribute value its slots name in one query, where a slot's single term asked one of its own: seven slots naming three terms each ask 16 queries, not 36 (the 1.11.0 audit's ALL-A-6, D-3313).
- The Part specs panel asks for a part's slots once a draw, where it asked five times, and a page of variations asks for theirs together (the 1.11.0 audit's ALL-A-7, D-3315).
- The plugin moves to 1.11.0. What 1.9.0's code still reaches stays until 1.12.0, where 1.10.0's entry said 1.11.0: the files of the 1.7.0 names that alias their `Words\` classes, and of `Admin\Form\Assets`, go then (D-3180, D-2581; the 1.11.0 audit's ALL-M-5).
- For developers: `gh workflow run ci.yml --ref <branch> -f job=all` runs every job by hand, as a ready pull request's full run does, and leaves the passed-code marker; a run of one job, with a `part`, or in a draft's form leaves none (#342, D-3223).
- `schema/kit-presets.json` and `schema/kit-settings.json` read a slot's key by the pattern every other schema reads it by, so a key that ends in a line break is refused there too (the 1.11.0 release audit's ALL-K3-2).
- `--cbuild-bar-size` and `--cbuild-stage-size` are registered with `@property` as lengths that do not inherit, so the script's write after a press restyles the page's root alone, not every element under it: the frame after a deck's first pick restyled 257 elements in 25 ms on a phone with its CPU slowed four times, and now restyles two, the root and the graphic editor, in about 1 ms. A theme that read either below the page's root reads it on `:root` now; under it each is `0px`. The graphic editor is given both where its room reads them (#338, D-3173, D-3221).
- A print file whose graphic is not turned asks GD for the memory it holds to draw it straight onto the sheet, 267 MB at 300 DPI and 788 MB at 600 DPI for a 30-megapixel photo on an 8.5 by 32.5 in deck, where it asked 693 MB and 1,998 MB (D-3177, D-3224).
- The graphics' purge reads a page's orders once, and says which have ended from that read, where it asked WooCommerce for them twice (the 1.10.0 audit's PERF-7, D-3227).
- A build's state reads its slots' kept parts in one query, not one a slot: the state route asks 38 queries cold and 14 warm where it asked 44 and 20 (the 1.10.0 audit's PERF-6, D-3228).
- The Kit features card says which kits its defaults reach, and that a kit set up before them keeps its own and is listed under the cards; that list says how to put a kit on them (#347, D-3270).
- A graphic prints sharp from 200 DPI at its printed size, where it was 300. From the shop's floor to 199 it may be ordered once the shopper confirms, at the proof, that it may print a little soft; under the floor it is refused. The floor was 150 and is now a setting, `graphic_least_dpi`, 100 unless the shop sets another, from 50 to 200. `PrintBand::SHARP` is 200 and `PrintBand::SOFT`, the floor's default, 100; `PrintBand::of()`, `PlacedArt::check()` and `OrderRefusal::of()` take the floor or the third confirmation as a last argument: left out, the floor is 100 and the third box reads as ticked. The print file is still made at `graphic_print_dpi` (#323, D-3171, D-3182).
- The editor's resolution line says the band first and the figure after, and its advice names the editor's own controls, Smaller and Fit to deck. It no longer tells a shopper to upload a larger image (#323, D-3171, D-3182).
- A moved graphic is kept where it still covers the deck, read along its own turned sides, so any part of a large or turned picture can be slid onto the deck. Until now its middle was held on the bleed, so the editor followed a drag and jumped back. A placement 1.10.0 kept is kept as it was (#343, D-3172, D-3181).
- A step's cards read their parts' meta in one query when none is cached, not one a part, on a site with no persistent object cache: a cold read of a step's cards asks 8 queries for four parts and for twenty-four, where it asked 11 and 31 (the 1.11.0 audit's ALL-L4-4, D-3500).
- `docs/HOOKS.md` and `docs/SETTINGS.md` say the shop's `graphic_lead_days`, in the arrival filter's `$context` and on the deck's order line as `_cbuild_graphic_lead_days`, is calendar days, where a kit's `lead_days` is business days (Cowork's check of 1.11.0, D-3502).
- For developers: `SavedBuildsPageTest` is five integration classes by job (saving, opening, changing, the list and the address), sharing one trait with `CompareBuildsTest`, so the focused run picks only the part a change touches (D-3510).
- For developers: `WheelPackTest` is four integration classes by job (the card, the sheet, the check and sizes), and the copies it shared with two other tests are helpers of their own (D-3511).
- For developers: `BuilderPageTest` is seven integration classes by job, and the decks, trucks and parts it made as three other tests and the cart's base test did are one shared trait (D-3512).
- For developers: `GraphicEditorTest` is four integration classes by job (the editor, the plain form, the cart's hold and a saved build), and six tests set up a visitor with a graphic through one shared helper (D-3513).
- For developers: `CheckScreenTest` is four integration classes by job (the screen, its findings, its actions and the shared count), and the check and its screen are built in one place for all of them (D-3514).
- For developers: `GraphicRouteTest` and `PlacementRouteTest` are each three integration classes by job, and the graphics routes' tests dispatch, stream and send in one place (D-3515).
- For developers: the Mixed pack card's browser tests are `part-specs-mixed-pack.spec.ts`, and the focused run picks a spec split from another with it (D-3516).
- The admin's counts of presets, rules, fields to change, rows, styles, controls and parts with no set size are written with the language's digit grouping, as the rest of the admin's numbers are (the 1.11.0 release audit's U-2, D-3569).
- The settings page reads every kit at once when it lists the kits that set their own features, and when the shop's defaults are saved (the 1.11.0 release audit's D-16, D-3567).
- The Build tab reads the names of the terms and products it shows through one class of its own, apart from the helpers that name its controls (the 1.11.0 audit's NF-2, D-3641).
- The Lighthouse summary in CI says each page's SEO score, and 1.11.0's benchmarks record it (the 1.11.0 audit's NF-4, D-3643).
- The add to cart's field names, picks, assembly and the build it replaces, are named once on the server, and the builder's script is held to them and to the link's step by a unit test (the 1.11.0 audit's NF-3, D-3642).
- Site Health's graphics tests, the graphics' sign-in and the start button register named methods on their hooks, not closures, and a unit test holds every class of the plugin to it (the 1.11.0 audit's NF-6, D-3645).
- The placement benchmark holds its first, cold placement to its own measure under a persistent object cache too, measured under Redis (the 1.11.0 audit's NF-5, D-3644).
- The test that keeps the scripts from joining words with a space now sees a template literal's space, and the four places that join IDs, a selector or a cache key say so (the 1.11.0 audit's I-2, D-3646).
- A refused graphic still refunds only the deck's line and never cancels the rest of the order; there is no setting to cancel the whole build, and a shop that wants to can cancel the order by hand (#346, D-3463).
- For developers: PHP_CodeSniffer runs three of slevomat/coding-standard's sniffs: every class constant has a type, constants and enum cases come first in a class, and the use lines are sorted. The files loaded below the PHP floor keep untyped constants (ALL-C-11, ALL-C-12, ALL-C-15, D-3464).
- For developers: the duplication lists only shrink. An entry added since the merge base fails the check unless a decision admits it, `--update` refuses to add one without `--admit`, and a clone that lies wholly in two files' heads is not counted (D-3468, D-3470).
- For developers: the state route's query caps are 40 cold and 16 warm, from 45 and 20 (D-3461).
- For developers: the first graphic placement after every cache is emptied has its own query cap, beside the drag's (ALL-L-3, #329, D-3462).
- For developers: each wp-env site checks its PHP files on every request, so an edit is served at once (D-3465).
- For developers: the six test files over 2,000 lines are split by what they test, each test keeping its name, and gate 46 refuses a test file over 2,000 lines (D-3466, D-3467).
- A whole number on the settings tab, or on any screen the admin kit draws, is sent as typed: past its range it is refused on its field with the server's words, where the field brought it within its range as it was left and the save said nothing of it (D-3296).

### Fixed

- The printing card's least resolution says where the soft band ends from the band itself, not a 199 written in, and the admin's other limits in words (six presets, four wheel photos, three more tricks, the board's share of the width) are held to the limits the code keeps (the 1.11.0 audit's ALL-A-1, D-3310).
- A part's name and its SKU in the Catalogue check are joined by a pattern a translation can change, and the printing settings say their ranges and refusal with the numbers formatted for the language, in the one sentence the other settings use (the 1.11.0 audit's ALL-A-10 and ALL-A-11, D-3318).
- The import's spec and column filters list translated labels in the reader's alphabetical order, where an accented label came after Z, and the build discount's percent sign is translated (the 1.11.0 audit's ALL-A-12, D-3319).
- A refused preset photo is named "Preset N, Photo" in the kit's notice, where it said the preset alone, and the import screen says "Nothing was changed." for a file not read as for one discarded (the 1.11.0 audit's ALL-A-13 and ALL-A-14, D-3320).
- A spec chart's size and source are held to 40 and 200 characters, as the screen says, not bytes, so a size written in Cyrillic or Japanese that the form takes is kept (the 1.11.0 audit's ALL-B-5, D-3327).
- A personal data export's archive notes in the shop's log when it stops at its 1,000 orders billed to the address, and finds each graphic once an order (the 1.11.0 audit's ALL-C-16 and ALL-C-17, D-3339).
- A slot moved on the Build tab whose label is only spaces is announced by its key, as its heading names it, where the announcement named nothing (ALL-L4-11, D-3452).
- On a very short screen, where the board and the bar scroll with the page, a card reached with Tab is brought into view in Safari, where it could stay below the screen (#355).
- A build link made from another, as a guided start's or a smart swap's, no longer carries the saved build it was opened from or the step a link asked for by name (the 1.11.0 audit's ALL-D-1, D-3400).
- The deck's upload sentence after the status, and `wp cbuild specs import`'s summaries, are joined as the page's language joins two sentences, not by a space written in PHP (the 1.11.0 audit's ALL-D-2 and ALL-F-8, D-3402).
- A step's search box is named by the step's label as the kit names it, so a step the shop calls Boards searches boards, where it said "Search decks" whatever the step was called (the 1.11.0 audit's ALL-D-12, D-3406).
- The review's empty step carries the compact field a step's view has, so the cards' compact class is bound on every view (the 1.11.0 audit's ALL-D-6, D-3408).
- Staff who edit orders without managing WooCommerce see the shopper's graphic in the Build box and on the assembly ticket, where they were shown a broken image (the 1.11.0 audit's ALL-F-1, D-3401).
- A site whose session handler is its own, extending WooCommerce's base class alone, keeps the cart a builder's answer reports, which was not written there (the 1.11.0 audit's ALL-E-1, D-3423).
- An order's deck line, on the order's pages and in its emails, says the days its own graphic adds as the checkout promised them, where a later change of the setting changed them (the 1.11.0 audit's ALL-F-2, D-3424).
- A placed layer or graphic, on the board, in the deck's photo's place, in the editor and on staff's proof, is placed by one rule, and a placed image's size held against a theme's rule for every image by one more, where the rule had three homes and the held size two (the 1.11.0 audit's ALL-H-1, D-3340).
- For developers: Stylelint refuses a physical inset (`left`, `right`, `top`, `bottom`) and covers the inline and admin sheets as well as the builder's, and the three physical sides left in them are logical (the 1.11.0 audit's ALL-H-5, D-3341).
- For developers: the 3D view's and the graphic editor's hints pick their wording by the pointer through one mixin (the 1.11.0 audit's ALL-H-4, D-3342).
- A list's refusal in the admin is in WordPress's error red, as every other refusal is, where it was a darker shade (the 1.11.0 audit's ALL-H-9, D-3343).
- A quote or backslash in an ID no longer stops the builder putting focus back on a swap after its Undo, or the admin keeping focus on a wheel moved in a Mixed pack or showing a layer's Remove (the 1.11.0 audit's ALL-H-6, D-3344).
- One admin form or table the script can't read no longer stops the others on its screen: it is left as the server drew it, and a form whose drawing fails shows the server's controls again (the 1.11.0 audit's ALL-H-7, D-3345).
- A fault inside the graphic editor's upload, Remove or drag is reported in the browser's console, where it was left as an unhandled rejection (the 1.11.0 audit's ALL-H-8, D-3346).
- For developers: the 3D view gives its image loader `anonymous` once, as both of its branches already asked, and says so (the 1.11.0 audit's ALL-H-10, D-3347).
- For developers: the Builder block's kit chooser searches for the kits' product types the server hands it in `cbuildBlockLinks`, where the script wrote it again (the 1.11.0 audit's ALL-H-2, D-3348).
- For developers: `npm run zip-lifecycle` on a site with kits ends green and puts back what it kept, where its last step's preferences took the name of the kept file and the run ended red with the lane's data gone (the 1.11.0 audit's ALL-I-1, D-3349).
- For developers: the integration and browser shards are weighed again from green runs, `node tools/e2e-shards.mjs weigh <folder>` weighs the browser's as `integration-shards.php weigh` does the suite's, and each plan fails once more than a quarter of its classes or spec files have no time (the 1.11.0 audit's ALL-I2-1, D-1539, D-3350).
- For developers: `composer api:check` reads the graphic's codes and emails HOOKS.md publishes, so renaming one fails it: the cart's `cbuild_graphic_unconfirmed`, `cbuild_graphic_not_on_deck` and `cbuild_graphic_too_soft`, the upload's `cbuild_graphic_no_editor`, the review's `cbuild_graphic_review_missing`, `cbuild_graphic_review_decided`, `cbuild_graphic_review_no_reason`, `cbuild_graphic_review_not_approved`, `cbuild_graphic_review_not_refunded`, `cbuild_graphic_review_busy` and `cbuild_graphic_review_ended`, Mark as paid back's `cbuild_graphic_payback_missing`, `cbuild_graphic_payback_paid`, `cbuild_graphic_payback_busy` and `cbuild_graphic_payback_not_recorded`, and the emails `cbuild_graphic_waiting`, `cbuild_graphic_approved` and `cbuild_graphic_refused` (the 1.11.0 audit's ALL-M-1, D-3351).
- For developers: every workflow runs its steps in bash with pipefail, Dependabot also updates the composite actions' pins, Infection's excludes name files that exist, and the pull request template asks for the assembled changelog, each held by a unit test (the 1.11.0 audit's ALL-I-2 to ALL-I-6 and ALL-I-14, D-3352).
- For developers: a port's lane and the lane's lock are read from `tools/ports.sh` alone, not from four copies of the table (the 1.11.0 audit's ALL-I-7, D-3353).
- For developers: the make-pot command, the JavaScript lint and format scope and the domain's PHPUnit run are each written once, so the branch report measures the floor's own tests (the 1.11.0 audit's ALL-I-10 and ALL-I-11, D-3355).
- For developers: the merge drivers' functions have unit tests, and the .po driver's entry reader is named `cbuild_merge_po_entries()` (the 1.11.0 audit's ALL-I2-4 and ALL-I2-11, D-3360).
- For developers: `php tools/changelog.php --assemble` refuses a version not x.y.z, a date not YYYY-MM-DD, and an [Unreleased] body under an unknown heading (ALL-I2-12, D-3361).
- For developers: the i18n check reads every printf placeholder, `%.1f` and `%'*10s` among them (ALL-I2-8, D-3362).
- For developers: the inline stylesheets' minifier leaves quoted strings as written (ALL-I2-15, D-3363).
- For developers: the browser map follows any interface under src/, and its refresh finds its coverage run by GitHub's run numbers, not the local clock (ALL-I2-14, D-3364).
- For developers: the tools read the plugin's version and schema through `tools/plugin-version.sh`, and gates 8 and 8b read the POT's and .po's strings through `tools/po-strings.awk` (ALL-I-8, ALL-I-9, D-3365).
- For developers: gate 9 also holds a release.yml job to the gh-only list when its token can write, not only when it names a secret (ALL-I2-9, D-3366).
- For developers: a gate whose php scanner dies says so and fails, and the gates after it still run (ALL-I2-2, D-3367).
- For developers: the update's seed and call reader each do their work in one function (ALL-I-12, ALL-I2-7, D-3368).
- For developers: the update's admin-screen check keeps a failed page as the upload check does, and says when its picture was not kept, and a self-test holds the integration and browser shard splitters to one plan (ALL-I2-3, ALL-I2-6, D-3369).
- For developers: HOOKS.md lists Mark as paid back's `decision=paid_back` and the `cbuild_graphic_said` value `paid_back` (@since 1.11.0), and each `cbuild_graphic_review_*` and `cbuild_graphic_payback_*` code the order's screen can be told (the 1.11.0 audit's ALL-M-2, #330, #331, D-3252).
- For developers: `_cbuild_graphic_review.by_hand` and `cbuild_graphic_refused` say that from 1.11.0 a refusal the payment method can't refund records no refund until staff mark it paid back, and `_cbuild_graphic_paid_back` says when (the 1.11.0 audit's ALL-M-3, D-3252).
- For developers: the graphic review's actions and the order's Build box are documented with the rule they check, `edit_shop_order` for that order through `StaffSeesGraphic::may()`, in HOOKS.md, SECURITY.md, the spec and the classes' docblocks; tickets and the orders list keep `edit_shop_orders` (the 1.11.0 audit's ALL-M2-1, D-2832).
- For developers: HOOKS.md lists `schema/kit-layout.json` among a kit's documents, says the graphic editor's Site Health test is added only while graphics are used, and names the print files' test (the 1.11.0 audit's ALL-M2-2, ALL-M2-3).
- For developers: the living documents catch up with 1.11.0: PRIVACY.md's settings and hold rows, A11Y.md's step 24, BENCHMARK.md's v1.11.0 measures, SECURITY.md's walk, README.md's features, ASSURANCE.md, STANDARDS.md, AUDIT.md and ROADMAP.md (the 1.11.0 audit's ALL-M-6 to ALL-M-9, ALL-M-13 to ALL-M-16, ALL-M2-4 to ALL-M2-6).
- On the Catalogue check, a broken preset's row with no part to name says "The kit's presets", where its link leads, not "The kit's slots" (the 1.11.0 release audit's ALL-K2-2).
- The print bleed's unit on the settings screen is the inch sign every measure's field shows, translated in its context (the 1.11.0 release audit's ALL-K3-3).
- Every refusal on the spec import, the Part specs panel and Spec tables ends with what to do next (the 1.11.0 release audit's ALL-K3-5).
- A kit's, a layer image's and a chart's sentences no longer leave a gap where a value is missing (the 1.11.0 release audit's ALL-K3-6).
- A layer image refused for a reason with no sentence of its own says it was not saved (the 1.11.0 release audit's ALL-K3-7).
- The Catalogue check's sentences no longer leave a gap where a finding lacks a value (the 1.11.0 release audit's ALL-K2-8).
- The graphic editor's drag and drop, where its code fails to load mid-drag, is lost as a press is, with no error left unhandled in the page (the 1.10.0 audit's ALL-H-3, #328).
- An admin table's row action finds the form's field by its name, not by a selector built from it, so a name with quotes or brackets in it no longer stops the action (the 1.10.0 audit's ALL-I-12, #328).
- A link to a part's stock on a product screen with no Inventory panel leaves the screen as it is, where it stopped the page's script (the 1.10.0 audit's ALL-I-13, #328).
- The import screen prints each ID once: the export card's nonce and button no longer repeat the file form's `_wpnonce` and `submit` (the 1.10.0 audit's ALL-I-6, #328).
- My builds draws a row without its graphic's line where a request begun on 1.9.0 gives it none, where it warned of a missing key during an update (the 1.10.0 audit's ALL-I-9, #328).
- A second file chosen while one uploads is refused in plain words, "One image is uploading. Choose another once it is placed.", where it went unsent and unsaid; the first is placed as before (Cowork's 1.10.0 review, #350, D-3271).
- A file over the shop's size limit is refused in the editor before it is sent, in the server's own words, where it was sent whole and then refused; the server still checks it. The state route's private `view.graphic` gains `busy`, `most` and `over` for it (Cowork's 1.10.0 review, #354, D-3272).
- An order's emails carry the shopper's graphic as a PNG or JPEG, the graphic's own type, where its display copy is WebP, which Outlook for Windows desktop doesn't show. The email's copy is made as the mail is sent, no more than 600 px on its longest side, and kept nowhere (#336, D-3273).
- The "Reasons to refuse a graphic" setting lists the plugin's three reasons an empty field keeps, in quotation marks to copy, and shows them in the empty field, one a line; a reason typed there takes the place of all three, and its note now says so (Cowork's 1.10.0 review, #353, D-3274).
- On Storefront the graphic editor is laid out as on every other theme, a grid with its gap, where the theme's reset of `section` made it a block; the room kept for it from a deck's press was 14 px taller than the editor the answer drew, so the theme's footer rose under the screen as the answer came (walk3, #335, D-3275).
- The visual snapshots wait for every font face the page asks for once it is laid out at its full height, where a face first asked for then could be missing from the shot (#317, D-3277).
- Eleven integration tests from the 1.10.0 audit's minors check what they name, leave nothing behind and put the language switcher back, through one helper (#329, D-3278).
- The editor's faint copy of the graphic past the bleed is drawn at 45 %, where it was 30 %, so the art that stands out on the page stands out faint by 3:1 or better on light and dark themes alike, and is still told from the full art (#324, D-3183).
- A part's "Part of" line in the cart keeps the space before its slot inside the slot, so where the cart hides the slot it hides the space too, and a phone's order summary no longer wraps there and leaves the dot after the kit's name on a line of its own (Cowork's check of 1.11.0, D-3503).
- The 3D view no longer tries to resize its drawing while See it at real size runs in WebXR, where the browser refused the size and warned; it is sized again once the session ends (D-3525).
- The graphic editor says its resolution, safe-area and bare-edge sentences as the shop's language puts them together, from a new `spoken` field of the placement route's answer, where its script joined them with a space (the 1.11.0 release audit's U-1, D-3545).
- A graphic too low in resolution to print, already at Fit to deck or smaller, says "Smaller makes it sharper." in place of "Make it smaller with Smaller." (A-12, D-3552).
- A graphic the editor's routes can't find says "This graphic can't be found. Upload it again." (U-4, D-3553).
- The editor's form without JavaScript logs a failure it did not expect and sends the shopper back to the editor told to try again, where WordPress's error page showed (P-5, D-3556).
- An order's emails make the graphic's email copy once, not once an email (P-4, D-3555).
- The order's Your own graphic box: Mark as paid back's notice says the shopper is emailed where WooCommerce's refund email is on (A-13, D-3557); its reason to refuse and its confirmation are named with their deck where an order has two (U-3, D-3558); its description says a refund recorded by hand marks the deck only when it refunds the deck's line (A-10, D-3559); and its note where WooCommerce couldn't record a refund and said nothing ends without an empty "It said:" (A-11, D-3551).
- Site Health's Info tab names the shop's terms by the Settings tab's own labels and choices, so a label changed on one is changed on both (the 1.11.0 release audit's D-2, D-3562).
- A graphic too low in resolution to print, where Fit to deck would help, says "Smaller or Fit to deck makes it sharper." in the editor, and the cart's refusal says the same of the deck step, where both said "Make it smaller with Smaller or Fit to deck" (the 1.11.0 release audit's A-12 and N-4, D-3623).
- The security walk of 1.11.0 counts two new log lines, the export's warning and the graphic form's failure, and the privacy notes list the form's line with its mark; the documents' gates now count a line logged through the routes' boundary (the 1.11.0 audit's NF-1, D-3640).
- The Your own graphic box says the resolution a graphic prints at once approved, what it would print at while it waits, and none once refused, in place of "Printed at" in every state (#348, D-3256).

- On an order not paid yet, the Your own graphic box warns before Approve for print, whose button says the order isn't paid, and the "Graphic approved" email says the deck goes to print once payment is received (#349, D-3255).

- The "Graphic refused" email says the rest of the order goes ahead as ordered, and how to get a deck: reply to choose one of the shop's decks, or upload another graphic in the builder and order the deck again (#346, D-3254).

- The graphic's approved and refused emails no longer put the deck's name inside their opening sentence, since the order's details name it, and the approved email says the days printing adds once, on the deck's line (#351, D-3253).

- Where the payment method can't send a refused graphic's refund, the refusal records no refund, so WooCommerce shows no refund and sends no refund email while nothing has been paid back. Once staff have paid the shopper back, Mark as paid back in the Your own graphic box records the deck's refund then, and the box and the assembly ticket say "Paid back on" with the date, kept on the deck's line under `_cbuild_graphic_paid_back` (#330, #331, D-3252).

- A refused graphic's blank deck goes back in stock at every refusal, whether the payment method refunds it, the shop pays it back by hand or the order isn't paid yet, as WooCommerce's own refund does with "Restock refunded items" ticked (#345, D-3251).
- For developers: the update check's call reader shares one walk between its two passes, where it held a copy (D-3469).
- For developers: the 3D view's browser tests wait for the view to say it is still, its textures in and the room lit, where they read the frame count twice 600 ms apart, and a press waits for the builder's `cbuild:rendered` where it read `aria-busy` (TEST-2, #325, D-3200).
- For developers: the nine fixed waits left in the browser tests each wait for the moment they stood for: the answer drawn, the stylesheet's own timer run out, the 3D canvas heard off the screen, the view still, or the ring drawn (TEST-3, #326, D-3201).
- For developers: one `tab()` helper presses Option-Tab in WebKit for every browser test that walks by the keyboard (#333, D-3202).
- For developers: open flakes carry a `flaky` label, and `tools/sort-failures.sh` names the labelled issue that holds each failure, or says there is none (TEST-5, #327, D-3203).
- For developers: the pick-timing test waits for each answer drawn before the next pick, the two WebKit phone tests that pressed Next across a pick's answer wait for it, and the motion tests wait for their recorder's own end, so none of them fails on a loaded machine (#334, #319, #277, D-3204, D-3206, D-3207).
- WooCommerce's "partially refunded" email sent by Mark as paid back says the deck is refunded, where it said the shop will pay the shopper back: the mark is kept before the refund is recorded (D-3290).
- An approved deck on an order not paid says on its line, on the order's page and in its emails, that it goes to print once the payment is received, as the approval email's lead does, where it said it goes to print (D-3291).
- An approved deck's line says the days it adds are for the shop to print the deck, where it still said they were to check it (D-3291).
- The notice after a refusal staff pay back by hand says the refusal's sentence once: the box's line beneath it says what to do (D-3292).
- The order's Your own graphic box says when the shopper confirmed the graphic may print a little soft, under 200 DPI (D-3293).
- A refused deck's Build box and assembly ticket say the deck waits for the shopper to choose one of the shop's decks or order another graphic (D-3294).
- Mark as paid back asks staff to tick "I have paid the shopper back for this deck." first, as WooCommerce's own refund asks before it records one; a press without it records nothing (D-3295).
- The graphic editor's advice names Fit to deck only where it would make the graphic sharper: as uploaded, a graphic is at Fit to deck already, and the advice names Smaller alone (D-3297).
- Where a graphic leaves an edge of the deck blank, as Fit to deck does each, the editor says so alone, not also that the same edge may be cut off (D-3298).
- A graphic dragged past where it covers the deck comes back only along the axis that broke cover: dragged straight down, it no longer jumps sideways to the middle's old hold (#343, D-3299).
- A build whose own graphic is under the shop's least resolution says why at the review, in its error summary linked to the deck step, and holds Add to cart, where Add to cart was refused with nothing said; 1.10.0 did the same under 150 DPI (D-3300).

### Security

- A form a visitor sends without `Sec-Fetch-Site` is taken only from an origin whose scheme is the site's too: an http page on the shop's host no longer passes for its https pages, and a default port written out is read as none (the 1.11.0 audit's ALL-D-10, D-3411).
- The development build's css-what, which svgo reads through `@wordpress/scripts`, is pinned to 8.1 by an npm override (Dependabot alert 17). Nothing the plugin ships carries it (D-3174, D-3220).

## [1.10.0] - 2026-12-14

### Added

- The settings for proving, approving and printing shoppers' graphics, a card of their own at WooCommerce > Settings > Builder, "Proofs, approval and printing" (Module A, A3, D-2194, D-2200): the print file's resolution (`graphic_print_dpi`, 300), the days a one-off deck adds to the lead time (`graphic_lead_days`, 21), whether white prints white or shows the wood (`graphic_white`, `wood`), the print file's type (`graphic_print_type`, `png`), its bleed (`graphic_print_bleed`, `0.125` in) and the reasons staff may refuse a graphic for (`graphic_refusals`, the plugin's own three).

- The proof of the shopper's own graphic at the review, drawn as the print supplier prints it, white as the shop sets it, with the resolution, the returns notice and the days it adds (`view.proof`, D-2203). A build with a placed graphic goes to the cart only once the shopper ticks both confirmations, the proof checked and the graphic theirs to print (`cbuild[proof]`, `cbuild[rights]`; refused as `cbuild_graphic_unconfirmed`, `cbuild_graphic_not_on_deck` or `cbuild_graphic_too_soft`, D-2204). The rights statement shows above the upload (D-2202).
- The deck's own cart line carries the graphic (`cbuild_graphic`) with the returns notice, and its order line keeps it (`_cbuild_graphic_line`), with staff's review (`_cbuild_graphic_review`), waiting until they decide. The order holds the graphic from then on (D-2205).
- The order screen's Your own graphic box: the proof as the shopper confirmed it, the original, and Approve for print or Refuse and refund the deck with one of the shop's reasons, each noted on the order and told to the shopper. The actions `cbuild_graphic_approved` and `cbuild_graphic_refused` (D-2206).
- A refusal refunds what is left of the deck's line, its total and its tax at each rate, and nothing else of the order. Where the payment method can't send it, WooCommerce records it and a private note tells staff to pay it back themselves (D-2497, D-2509).
- The graphic's three emails, at WooCommerce > Settings > Emails, each on by default and worded there: "Graphic approved" (`cbuild_graphic_approved`) and "Graphic refused" (`cbuild_graphic_refused`) to the shopper, sent on `cbuild_graphic_approved_notification` and `cbuild_graphic_refused_notification` once the two actions join WooCommerce's email actions, and "Graphic waiting for approval" (`cbuild_graphic_waiting`) to the shop once, when an order with a graphic is placed (`_cbuild_graphic_waiting_sent`). A theme may override their templates under `creative-skateboard-builder/emails/`. The decision's notes on the order are staff's alone, so WooCommerce's Customer note email no longer goes with them (D-2510).
- A cancelled, failed or refunded order, and staff's refusal of a line, let go of the shopper's graphic, which is deleted the shop's unordered days later; an order paid after failing holds it again, and a graphic several orders bought is kept while any of them goes on. `_cbuild_graphic` keeps every order that holds it (`orders`) and when the last let it go (`released`) (D-2507).
- The print file, made in the background once a graphic is approved (`cbuild_make_print_file`): the original at full resolution, placed and turned as the shopper set it, at the shop's resolution and bleed, PNG or JPEG, in sRGB with the sRGB profile embedded, as print services take it (D-2503). ImageMagick draws it where it is the image library, under its own limits, which the host sets (D-2686); GD draws it where its memory has room, and where it hasn't, the order's note says the file's size and the memory it needs (D-2504). Its name is kept on the line (`_cbuild_graphic_print`), and staff download it from the box (D-2207).
- The checkout refuses a deck whose carted graphic is gone, deleted by the shopper, replaced by a later upload or past the shop's days, on the classic checkout and through the Store API (`cbuild_graphic_not_on_deck`), so no one-off deck is paid for without its art (D-2684).
- A graphic uploaded from 1.10.0 is stored under a name made from its token with the site's own secret key, the new option `cbuild_graphic_name_key`, made by the first graphic stored and never by a bare install (D-2807), so the token in a graphic's address or a log names no file on a server that reads none of the folder's rules, as nginx. Graphics uploaded before keep their names and are read, served and deleted as before until the shop's days delete them; nothing is renamed (D-2700).
- The day's sweep finds which stored names are a graphic's in one query, from the stem each record keeps (`_cbuild_graphic_stem`), rather than reading every graphic the shop ever kept (D-2706).
- WooCommerce > Settings > Builder has a Kit features card: the shop's default for twelve of each kit's switches, from Help me choose to Your own graphic. A kit's Build tab offers Shop default on each, naming what the shop's default is now, and a new kit follows every one. The defaults are `switch_defaults` in `cbuild_settings`, and a kit's own answers `shop_switches` in `_cbuild_settings`. Kits that set a feature of their own are listed under the form, each linked to its Build tab (D-2492, D-2541 to D-2544).
- The Builder block's sidebar names the kit it sells, with links to its features and to the shop's defaults (D-2545).
- A shopper's graphic is refused, and a print file isn't made, while the disk would have less free space than the shop keeps after it: Free space to keep, 500 MB unless the shop sets another, in Shoppers' own graphics. Site Health warns from twice that, and says so where the host gives no free space to read (`graphic_space_margin`, D-2493, D-2546 to D-2550).
- For developers: the two hooks on Claude Code's Bash tool share one parse of what a command runs, `tools/hook-code.awk`, and the stash hook checks only that, so a here-document, a commit message, an echo or a grep that names the stash is let through while running it in any form is still refused (#313, D-2785).
- For developers: gate 44 holds `docs/DECISIONS.md` in step: one heading a number, one index line a heading, and both in number order (#314, D-2786).
- For developers: the handback, and so the landing's run, fails when a decision on the wave base is lost or renamed at HEAD (`tools/decisions-kept.sh`, #314, D-2787), and the decisions merge driver never joins two different entries that share a number, and says why (D-2788).
- For developers: `php tools/gate-decisions.php --fix` puts `docs/DECISIONS.md` in step in place, moving entries and index lines into number order and writing each missing index line, and refuses a number given twice (D-2789).
- The delivery filters `cbuild_arrival_estimate` and `cbuild_delivery_line` are given `graphic_lead_days` in their context: the days a deck printed with the shopper's own graphic adds, the shop's setting where a graphic is placed on the build's deck and 0 where none is, so a plugin that dates a build counts them (ALL-S-1, D-2904).
- For developers: `tools/land-done.sh <milestone branch> <worktree>...`, the landing's last step, removes each lane's worktree, branch and own wp-env sites once its commits are on the pushed milestone branch, and refuses while the landing isn't pushed (D-2720).
- For developers: `tools/release-tidy.sh <tag>` puts the main checkout on main and fast-forwards it, removes each worktree whose commits are all in the tag, and lists the branches with commits the tag lacks, deleting none (D-2721).
- For developers: `tools/tidy.sh --report` lists the worktrees and whether each has landed, the branches in neither main nor the milestone's branch, this project's wp-env sites whose checkout is gone, the main checkout's branch and the free disk, and deletes nothing (D-2722).
- For developers: `php tools/unit-map.php [--out <file>]` prints a map of the codebase's units, each class, interface, trait, enum, public or protected method and exported TypeScript function, class and const with the first sentence of its docblock, and the auditor's new lane audit searches it to say what already does each new unit's job before a big lane lands (D-2778).
- `cbuild_graphic_reason`, a filter on a reason a graphic was refused for as its reader is told it, so a shop that writes its own reasons in one language can have each said in the reader's (D-2926).
- The admin-post actions `cbuild_graphic_review` and `cbuild_graphic_print`, which the order screen's Your own graphic box sends, and Site Health's test `cbuild_graphic_space`: all three arrived in 1.10.0, and no entry named them until the API snapshot read them (D-2927).
- For developers: a PreToolUse hook, `tools/no-self-wait.sh`, refuses a Bash call that waits on `pgrep -f` inside an `until` or `while` loop, which matches the waiting shell's own command line and never ends, and names the fixes: `run_in_background`, or a wait on a PID with `kill -0` (D-2776).
- For developers: `tools/tidy.sh --report` also lists this user's shells sleeping in a loop for over an hour, with their age and what they wait on, and stops none (D-2777).
- How to sell a custom deck on its own, in the readme's FAQ and in `docs/SETTINGS.md` (D-2771).

### Changed

- The plugin moves to 1.10.0. The removals 1.8.0 announced and 1.9.0 kept wait for 1.11.0, as 1.9.0 still ships each class and member (D-2201).
- The editor's guides and legend, the shopper's proof and staff's proof draw the shop's print bleed, the length the print file is made with, in place of a fixed 1/8 in, and Fill covers it.
- A shopper's graphic is recorded in four fewer queries, its details added to the post just made, and the day's purge deletes each graphic without looking its record up again, and reads the graphics' folder once a page, not twice a graphic (D-2726, D-2727, D-2729).
- Before rolling back to 1.9.0, download or print every ordered graphic: 1.9.0 deletes their files once they pass the retention. 1.9.0's day's sweep matches files to graphics by token alone, so it deletes 1.10.0's keyed files, ordered graphics and their print files included (D-2708).
- Module A's benchmarks: an upload at the pixel cap, a placement, and a print file at 300 and 600 DPI under GD and ImageMagick, each held to its queries and near its measured time (docs/BENCHMARK.md, D-2681 to D-2683).
- For developers: the zip is reproducible, every entry at the commit's time with fixed modes and order, and CI builds it twice and compares the bytes (D-2645).
- For developers: `docs/ASSURANCE.md`, the security assurance case, and `GOVERNANCE.md`, the project's roles and how it decides; a contributed commit carries a Developer Certificate of Origin sign-off (D-2645).
- For developers: property tests with fast-check on each TypeScript decoder of input the page does not control, the state route's answer, the build's links, the graphic editor's answers and numbers, AR's Quick Look fragment, the 3D view's image addresses and the admin's addresses, descriptions and import page (D-2643).
- A kit whose Your own graphic switch is off leaves the proof's markup out of the review, as it does the editor's (#304, D-2824).
- A shop that offers no shopper's own graphic is no longer shown its graphics' checks in Site Health, and the settings' graphics and printing cards say no deck takes one yet, until a deck's Takes your own graphic box is ticked or a graphic is stored (D-2770).
- Each kit set up before this release keeps every switch as it was, written as its own, so no builder changes on update. Your own graphic stays off on those kits, and is on for a new kit (D-2495, D-2542).
- A layer of the builder's picture is fetched at the width it is drawn on a phone or a tablet, where the board lies across the top: its `sizes` said the board's size beside the steps alone, about half as large again (D-2977).
- My builds reads the graphics of its builds and their orders together, in as many queries for twenty builds as for one (D-2978).
- For developers: a session handler put in WooCommerce's place that extends `WC_Session` alone has its cookie set and its data saved for a visitor's graphic and placement, as WooCommerce's own has (D-2976).
- For developers: the Store API answers `cbuild_graphic_not_on_deck` with 409 wherever it refuses with it, as a build is added and as the cart is checked; adding a build answered 400. `cbuild_graphic_too_soft` and `cbuild_graphic_unconfirmed` stay 400. All three are new in 1.10.0 (D-3024).
- A build whose wheels need risers the kit has too few of in stock says "not enough are in stock", where it said none were (D-3025).
- One page of assembly tickets prints at most 500, and says how many more boards the orders hold (D-3026).
- The deck step's remembered width reads the one build a customer saved last, where it read all of their builds (D-3026).
- `view.graphic` and `view.proof` in the state route's answer are the builder's own, not for other plugins, and may change in any release; docs/HOOKS.md says so on each (D-2883).
- The nightly canary comments on issue #95 when a run stops before its tests, saying which step stopped and the pins it ran, once a day (D-2881).
- The duplication check reads the tests and the tools too, against a list of their own that only shrinks; the size ceilings stay on shipped code (D-2882).
- The SQL gate counts `$wpdb->options` among WordPress's tables, with the migrations' repository as its one allowed place (D-2880).
- The API snapshot reads `pack_on_size` and the layer image's codes among the spec import's (D-2887).
- The benchmarks run with orders in WooCommerce's own tables, as a new shop has them, and the graphics' purge is held to 17 queries a graphic there, where it was 13 with orders as posts (D-3056). Three single cold requests of the state route's benchmark are each the median of three (D-3057).
- docs/SETTINGS.md says that a shop that prints photos should raise the largest file's size, with the numbers (D-3058).
- The print file's benchmark makes its file from a photo, as shoppers send, and holds how far PHP's memory rises for each file (docs/BENCHMARK.md, D-3050).
- For developers: `tools/lane.sh` refuses a lane whose ports another checkout's containers hold, lock or no lock, naming that checkout and its own stop command (D-2600).
- For developers: `bash tools/lane.sh <n> reset` empties a lane's sites of the shoppers' graphics no order holds and the upload, placement and minute counts, so a long-lived lane never refuses uploads for its age (D-2601).
- For developers: a lane's start brings each site's database up to its WordPress and fails when it is still behind, and WP-CLI runs on both sites at the site's memory limit from its first line (#283, #270, D-2602).
- For developers: the weekly canary fails when WordPress has a newer release, beta or release candidate than readme.txt's "Tested up to", so the pin move is planned before Plugin Check fails on it (D-2607).
- For developers: the update check's services list leaves out a name that only aliases a class, so an alias no longer keeps itself listed from release to release (D-2608).
- For developers: the update checks start from 1.9.0, and what 1.9.0's code still reaches or its container lists stays until 1.11.0, each with a note naming the file that holds it (D-2580, D-2584).
- For developers: the 1.7.0 names `Front\Words\AssemblyWords`, `CardWords`, `FindingWords`, `GuideWords`, `LineWords`, `ListWords`, `NameWords`, `PriceWords`, `RefusalWords`, `SpecWords` and `SwapWords`, `Front\RangeWords` and `Front\StateAnswer\OwnerWords` are aliases of their `Words\` classes, and `Admin\Form\Assets` of `Admin\Form\KitAssets`, each with the same members. Their files go in 1.11.0 (D-2581).
- The deck's line in the cart, the mini-cart and the checkout says the days the shopper's own graphic adds, after the returns notice, as the proof and the order say them (ALL-S-1, D-2904).

- A kit's list of the switches that follow the shop (`shop_switches`), and the settings' `switch_defaults.board_view`, `graphic_white` and `graphic_print_type`, are no longer held to this release's values by their schemas. A switch, a view or a choice a later release adds is passed over or read as the default, so rolling back from that release to 1.10.0 keeps every kit readable and the settings page saving (ALL-S-21, D-2900).
- The Builder block's sidebar links to the kit's and the shop's feature controls by the IDs the server gives it (D-3105).
- A shopper's graphic may have up to 50 megapixels and 25 MB by default, where it was 30 and 10. A deck is about 1 to 3.75, so a filled photo prints only the strip its length covers: a 4:3 photo reaches about 249 DPI at 50 megapixels, where 30 gave about 193. A shop that saved Largest file or Most pixels keeps its value; only a shop that never saved them gets the new defaults. Under GD the memory still holds the pixels lower, as before (D-3080).
- A shopper's JPEG is saved again at its own quality, never above 92 nor below 70, where ImageMagick saves it, so a phone's photo at 80 comes back no larger than it was sent. Under GD, which can't read the quality, it is saved at 92 as before. PNGs, the display copy and the print file are unchanged (D-3081).
- The API snapshot reads every admin-post action the plugin hooks, a Site Health test whose constant is named `TEST` alone, and `switch_defaults` among the settings' keys (D-2927).

### Removed

- `view.graphic.held` and A2's held line, in the editor (`cbuild-graphic__held`) and at the review (`#cbuild-review-held`): the cart hold is lifted for the proof's two confirmations, and the line goes with it. `GraphicWords::held()` stays until 1.11.0 for a request begun on 1.9.0 (D-2505).
- For developers: `Adapter\WooPartCards::stamp()` and `::context()`, which 1.9.0's code does not call. They are `Adapter\PartPosts::stamp()` and `Adapter\WooPriceContext::key()` (D-2979).
- For developers: `Order\OrderBoard::STYLES` and `Admin\PartSpecsLayout`'s `STYLES` and `PAIRS`, which 1.9.0's code does not read. The order board's rules are in its stylesheet (`Support\Sheets::BOARD_LAYER` and `ORDER_BOARD`), the Part specs panel's in `admin-part-specs.css`, and the pairs are `SpecsForm::PAIRS` (D-2582).
- For developers: twenty of `Front\Words`' delegates, which 1.9.0's code does not call: `riserLead()`, `finding()`, `problem()`, `delta()`, `change()`, `also()`, `pickedFor()`, `rating()`, `score()`, `boxed()`, `branded()`, `joined()`, `complete()`, `built()`, `swap()`, `swapped()`, `inSentence()`, `wheelsFor()`, `tier()` and `tierLine()`. Each is a method of a `Words\` class (D-2583).

### Fixed

- The day's run read the site's newest orders, not the orders holding each graphic, so it could delete the graphic of an order still open seven days after its upload. It reads each graphic's own orders (D-2508).
- My builds' thumbnail of a build that keeps the shopper's own graphic, and the review's deck line, show the graphic's display copy, not the deck's own photo. A graphic the shop no longer keeps leaves the build's picture as before (#288, D-2502).
- Each order line with the shopper's own graphic has a print file of its own (`<token>.print.<item>.png` or `.jpg`): a graphic two lines hold no longer has one line's file overwritten by the other's. A file made again in another type replaces the line's last one, and a graphic deleted by any path, the day's sweep or a network's account deletion included, takes its print files with it (D-2685).
- ImageMagick makes the print file under its own limits, which the host sets, not PHP's: held to PHP's, a 600 DPI file took five minutes, past any request's time, and now takes about fifteen seconds (D-2686).
- The approved email says nothing of the lead time where the shop's one-off decks add no days, as the proof does, and its counts are in the language's own figures (D-2687).
- The French check holds a no-break space before an exclamation mark too (D-2680).
- The deck's edges in the editor's safe area warning are translated in that sentence's own context, so a language words them for it alone (D-2702).
- A print file whose graphic, resized onto the sheet, would pass the most pixels is refused, as a sheet that large is (D-2688).
- A graphic two orders hold is kept the shop's unordered days from the last order's release, not the first's (D-2689), and an order cancelled, failed or refunded where no WooCommerce hook ran lets its graphic go (D-2690).
- A second Refuse and refund the deck on one line, from a double click or another window, refunds nothing more (D-2691).
- A refusal on an order not yet paid refunds nothing and says so to staff and the shopper; a graphic on a cancelled, failed or refunded order is not approved for print (D-2692).
- A refund WooCommerce refused is noted for staff with what it said (D-2693).
- A refusal's reason is kept as the shop wrote it, or in English, and each reader sees it in their own language; a form drawn before the shop changed its reasons can't send another reason (D-2694).
- The review box asks for the order's own edit capability, says the shopper is emailed only where that email is on, names each line's buttons with its deck, moves focus to how a decision went, and draws the proof from the display copy (D-2695).
- Where `cbuild_graphic_name_key` is lost, the next file stored makes it again, so no upload is stored under its token, and where two requests make it in the same instant, a file stored under the key that was overwritten is still found by the name its record keeps (D-2704, D-2719).
- The graphics' folder keeps a mark of the key its files were stored under, `name-key.txt`. Where the key is missing or another, as after a database restored from another site, the daily sweep deletes no file, ordered graphics included, logs why once an hour (`graphic_name_key_changed`), and Site Health says so as critical, with how to put the key back or, from Site Health, use this site's key (D-2705, D-2715).
- A graphic uploaded before 1.10.0 is renamed to its keyed name when an order takes it, its print files too, so an ordered graphic no longer keeps its token's name for good. The record keeps the new name first, and where it can't, nothing is renamed, so the sweep never deletes an ordered graphic's file (D-2707, D-2714).
- A graphic's files are read and deleted by the name its record keeps first, so a graphic deleted after the key changed takes its files with it, and one uploaded under another key is still found once the key is put back (D-2715).
- For developers: CI's Playwright install writes Ubuntu's own apt sources when no source a runner reads names Ubuntu's archive, as on image ubuntu-26.04 20261207 on EC2 (#306, D-2772).
- The graphic editor and the proof draw the shopper's graphic at the size and place it is given on every theme. A theme or WooCommerce rule that keeps images no wider than their box, as Kadence's and WooCommerce's own do, drew a graphic filled to the edges small and in the editor's top left corner, with its faded copy apart from it, while the board showed it correctly (#321).
- The import's progress no longer reloads the screen onto the login page when the session lapses during an import: it asks again, and the bar moves on once the admin signs in through WordPress's own dialog (ALL-F-1, D-2640).
- Share and the QR dialog send the builder page where a page a cache kept from 1.6.0 has a build link that is no web address, instead of failing (D-2644).
- The graphic editor keeps the placement the shop last kept, and says the change did not reach the shop, where the placement's answer holds no graphic it can draw; an upload's refusal is said only in words (D-2644).
- See it at real size on an iPhone opens where the build's name or the banner's words hold a lone half of a surrogate pair, written as the replacement character (D-2644).
- A builder link whose address is no web address is left to the browser instead of failing in the script (D-2644).
- The Cart and Checkout blocks draw a build's pictures in square thumbnails. A deck-shaped graphic was drawn as tall as the art, about 80 by 308 pixels, which made each of the build's rows about 300 pixels tall.
- Staff's button to refuse a shopper's graphic says how the deck is paid back: "Refuse; pay the shopper back by hand" where the payment method can't send refunds, and that there is nothing to refund on an order not paid. It said "Refuse and refund the deck" on every order.
- The kit's Build tab and the settings' graphics card no longer say a build with a shopper's graphic can't be ordered: it goes to the cart once the shopper confirms its proof (D-2820).
- Where no image editor of the site saves an image, the deck step says the deck is a blank that comes with no graphic, and no deck's card says it takes your own graphic (D-2821).
- The Build tab's Image editor line shows the host's instructions in full, as text, not cut off in a greyed field (D-2822).
- Add to cart with a confirmation unticked keeps the box and its words above the bar as the browser says it is required (D-2823).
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
- On a phone, View in 3D no longer covers the corner of a deck's photo (#287, D-2540).
- The Rules card of a kit's Build tab counts in the singular where one rule is on, in a language whose plural depends on the count said (D-2984).
- The Catalogue check names a kit whose documents do not read in plain text, with no entities (D-2984).
- A maker's chart row keeps the day it was read only where that is a day of the calendar (D-2984).
- The reasons staff may refuse a graphic for are stored one a line, so ten long reasons typed with blank lines between them save, where the settings page stopped with an error (D-3025).
- A print file is drawn only from an original that is a PNG or a JPEG by its own bytes, read with that type's coder, and one the image library can't decode leaves no PHP warning in the log (D-3023).
- A part photo whose file is missing is logged once a month while it stays missing, where it was logged each hour (D-3026).
- The Graphic refused email's description in WooCommerce > Settings > Emails no longer says the deck is refunded in every case (D-2888).
- French says "montage" for a saved build's graphic and "PPP" on the settings card, as everywhere else (D-2888).
- The documents follow 1.10.0 as built: docs/HOOKS.md's settings shape, name key, Site Health tests and checkout refusal; docs/PRIVACY.md's cart key, review fields and print settings; docs/A11Y.md's keys and 1.10.0 additions; readme.txt's 1.10.0 lines; and docs/PICTURE.md's section on the shopper's graphic (D-2885, D-2889).
- Escape in the media library's window, opened from a Choose button on the Build tab or in Part specs, gives the focus back to Choose in Safari on a Mac, as it did in other browsers (#286, D-2613).
- GD writes a print file to the disk itself, as ImageMagick does, at the fastest deflate level, and the sRGB profile goes into it there: a photo's 600 DPI file took close to a minute under GD and now takes about 12 seconds. The picture is the same and a photo's PNG is about a fifth larger; a JPEG is not changed. The file is written under another name and moved into place once whole (D-3060).
- GD draws a print file with less memory: about 240 MB in place of 450 MB for a photo at 300 DPI, and 770 MB in place of 1,360 MB at 600 DPI, for a graphic that is not turned. The memory the job asks for before it draws is not changed (D-3061).
- An update from a release before 1.9.0, made deactivated as the readme says, keeps every kit a kit: the new switches migration no longer saves a kit as a simple product (D-3123).
- For developers: `bash tools/lane.sh <n> reset` deletes the once-an-hour log keys that are whole names under a persistent object cache too, and My builds' query count test starts each count from a cold request, so both pass on the object cache's integration leg (#322, D-3070).
- After the review, a build with the shopper's own graphic is shown by the graphic, never the stock deck or the placeholder: on the cart's and the checkout's kit and deck lines, on the order received page and My account's view-order, in the order's emails, in the Build box and on the assembly ticket (#288, D-2815). An email carries the graphic inside it, since a mail app can open no private address (D-2816).
- An order's deck line that carries the shopper's own graphic says so on the order received page, in My account and in the emails: "Your own graphic", where the shop's review stands, the returns notice for a one-off deck and the days it adds. The emails' notes say those days after the assembly time, which alone promised the build too soon (D-2817).
- The order's Build box and the assembly ticket say when a build's deck is custom printed with the shopper's own graphic, and where it stands: waiting for approval, approved with or without its print file, or refused (D-2818).
- ImageMagick writes a print file to the disk itself, and the sRGB profile goes into it there: PHP no longer holds the file three times over, which ended the job for a photo's 600 DPI file in a 256 MB shop. PHP's memory rises about 1 MB whatever the file's size. The file is written under another name and moved into place once whole, so no file half written is ever downloaded (D-3051).
- ImageMagick writes a print file's PNG at the fastest deflate level: a photo's 600 DPI file took over a minute to write, past a background job's 30 seconds, and now takes about 12 seconds and is a fifth larger. The picture is the same (D-3053).
- A print file larger than the server lets ImageMagick draw is refused before it is drawn, and the order's note says which limit it is past and what to ask the host, where it said only that the file could not be read or written. Debian 12's and Ubuntu 24.04's ImageMagick 6 takes 16,000 pixels a side, and a 600 DPI file is 19,650 tall. Site Health gains a test, `cbuild_graphic_print`, with the numbers (D-3052).
- Adding a build with the shopper's own graphic to the cart works the build out once for the graphic, where it did three times: 42 queries in place of 56 on a seven-part build, and 57 in place of 71 for a process's first add (D-3054, D-3059).
- A placement in the graphic editor reads the one deck it names, where it worked the whole build out: on a kit of 2,000 parts a drag's placement takes about 5 ms and one query, where it took 54 to 81 ms and eight, against the editor's 150 ms beat (D-3055).
- For developers: CI's Playwright install switches any regional Ubuntu mirror, EC2's among them, to Ubuntu's own after a failed try (#290, D-2604).
- For developers: the phone and site-tools self-tests take ports the system gives them, so two checkouts running the gates at once no longer meet on a fixed port (#281, #285, D-2605, D-2606).
- For developers: each integration test starts with no REST server and gives its own back, so routes no longer pile up on one server; the suite's peak fell from 1.56 GB to 303 MB (#274, D-2603).
- For developers: a test's network must-use file and shoppers' graphics' files go after it, and the purge's benchmark counts its own files alone, so a long-lived lane's site no longer fails tests on another test's leftovers (#284, #289, D-2609).
- A press on a phone or a tablet answers sooner: the builder keeps the bar's and the stage's sizes for the page's scroll padding in the frame after the press, read together and written once, where it wrote them inside the press's own frame, each write restyling the whole page. A first deck's pick, which from D-3150 also grows the stage, took 112 ms at the median on a phone's CPU slowed four times and now takes 56; Next took 64 and now takes 32 (D-3170).
- A kit switch saved as Shop default on the Build tab kept the kit's last value in the database until the shop's defaults were next saved, and the 3D view card showed or hid its fields by that old value. The save now writes the shop's value, which is what 1.9.0 reads after a rollback, and the tab draws what the builder shows (ALL-A-1, D-2902).
- Two requests at once could both hold an order's graphic line and refund its deck twice: the hold is now taken in one statement, a stale one is taken over by one request alone, and Approve takes it as Refuse does. Uninstall deletes any hold left behind (`cbuild_refusing_<order>_<line>`; the release audit's SEC-1, SEC-8 and UPD-1, D-2830).
- A sign-in sent from another site's form no longer carries a visitor's graphics into the account it signs in to: the session's token is let go and the graphics stay with it for the retention (the release audit's SEC-2, D-2831).
- Staff who edit orders without `manage_woocommerce` were shown the order's Your own graphic box with an image the route refused. One rule, the order's own edit capability, now answers the image (read with `order=<ID>`), the box, the decisions and the print file's download (the release audit's SEC-4, D-2832).
- An upload past the graphic count no longer replaces a graphic a line of the shopper's cart carries, which stopped that line at checkout: the cart holds it as an order and a saved build do, and where each graphic is held the upload is refused (the release audit's P-1, D-2833).
- "Use another image" kept the upload it replaced until the retention deleted it, where Remove graphic deletes one at once. A graphic placed where another was now lets go of that one on the same rule: it is deleted unless a saved build, a line of the cart or an order holds it (the release audit's SEC-7, D-2833).
- WordPress's personal data export now holds the graphics on the orders placed with the email address asked for, each with its order, so a graphic a guest ordered is exported though no account owns it. The print file and the display copy are left out, as both are made from the image the export holds (the release audit's SEC-6, D-2834).
- The suggested privacy policy text is written again for 1.10.0: the sign-in that makes a visit's images the account's, what Remove graphic deletes, the shorter period after an order ends or the shop refuses an image, staff's review and the print copy, and what the export holds and leaves out (the release audit's SEC-5, D-2834).
- An approved graphic could be left with no print file and an order box that said it was being made: deactivation cancels the job and nothing queued it again, and a job that threw left no note. Each activation now queues `cbuild_requeue_print_files`, a new scheduled action, which queues the print file again for each approved line without one; a job that throws is logged, noted on the order and marked failed; the box says "The print file was not made" when no job waits; and Site Health's failed-job words fit any of the plugin's jobs (the release audit's UPD-3, D-2835).
- The print file's jobs are filed in a group of their own, `creative-skateboard-builder-print`, so an earlier release a shop rolls back to doesn't count one as a failed job; uninstall deletes the group (the release audit's UPD-6, D-2835).
- The daily sweep of graphics' files with no record read only the first 2,000 old files the folder listed, which the files of graphics on orders could fill every day, so a leftover past them stayed for good. It now reads the whole folder, a batch at a time, and stops once it has deleted 2,000, the rest going the next day (the release audit's UPD-2, D-2836).
- A sweep that fails no longer ends the day's retention before any graphic is read: it is logged by its class and code, and the graphics past their days are deleted all the same (the release audit's UPD-5, D-2836).
- Under an uploads path that holds `[`, `*` or `?`, a graphic's print files were not found or deleted with it, an image's old renditions stayed and the composed pictures' folder was never pruned: each folder was read with `glob()`, which takes the path's own characters as a pattern. Each is now listed and its names compared as text, in the network's must-use file too (the release audit's SEC-11 and ALL-E8, D-2836).
- A saved build said nothing of when its graphic goes where the order that held it was cancelled, failed or refunded while the plugin was inactive, though the daily run deletes it 7 days after the order's last change. My builds now says that day, by the one reading the daily run takes (the release audit's P-2, D-2837).
- The statuses in which an order has ended, cancelled, failed and refunded, are one list, `Domain\Graphic\OrderEnd`, where three places each kept a copy. An order in the bin has not ended: it holds its graphic as it did until the bin is emptied, since it can be put back (the release audit's UPD-8 and P-3, D-2837).
- An approval or a refusal taken through `Service\GraphicApproval` by anything but the order screen's box left no note on the order and sent the shopper no email. The approval now writes the notes and fires `cbuild_graphic_approved` and `cbuild_graphic_refused` itself, through `Port\ReviewTold` (the release audit's P-9, D-2837).
- Uninstall could stop before it deleted `uploads/creative-skateboard-builder/`, leaving shoppers' images and print files with no plugin to remove them: Action Scheduler throws where an action is already gone when it is deleted, as when a queue runner cleaned it up meanwhile. The folder is now deleted before the queue is cleared, and an action already gone is passed over (the whole pass's ALL-G-1, D-2838).
- Two requests that changed which orders hold a graphic at the same moment could lose one's change, so a graphic an order held went on the 7-day clock. The list is now written only where it is still what was read, and tried again; a write that fails is logged and stops the request, where it was silent (the whole pass's ALL-E13, D-2838).
- Uninstall leaves an order's own meta, `_cbuild_graphic_waiting_sent`, on the order where orders are posts, as docs/PRIVACY.md says; it was deleted by its prefix (the release audit's UPD-7, D-2838).
- Site Health's "Use this site's key" did nothing where the site had lost its key; it now makes one, and says so where the key or its mark can't be written (the release audit's UPD-4, D-2838).
- The form without the script counts its two confirmations only when it is posted from the shop's own pages, as the upload form does (the release audit's SEC-9, D-2838).
- `GET` and `DELETE cbuild/v1/graphics/<token>` took no rate limit, though the assurance case says every public route has one. A graphic's image may now be read five times the shop's rate limit a minute from one address, and never fewer than 600, counted apart from the builder's requests; a deletion counts against the rate limit itself. Past either the answer is 429 `cbuild_rate_limited` with `Retry-After` (the whole pass's ALL-O-15, D-2839).
- A graphic's address carried the signed-in shopper's or staff's REST nonce (`_wpnonce`), which a server log, a browser history or a referrer keeps and which signs any REST request of theirs. It now carries `nonce`, good for reading that one graphic alone, and `GET cbuild/v1/graphics/<token>` reads the sign-in cookie itself for that read. A wrong or stale nonce is answered 404, as a graphic that is not there, where a stale REST nonce was 403 (the release audit's SEC-10, D-2876).
- A pick's answer that comes more than half a second after the press no longer moves Next or Back: Next's press says the next step's name at once, as its answer will, and goes where it says (#228, D-2615, D-2780).
- The cards and the bar keep their place through such an answer too: each card keeps room for the longest change and smart swap the answer can bring, a swap down and one up on rows of their own, and the bar's estimate keeps its height, until the next press. The step's lists hold the room's words once, as the custom properties `--cbuild-room-more`, `--cbuild-room-less`, `--cbuild-room-down` and `--cbuild-room-up` (#228, D-2616, D-2781) The state route's answer gains `dearest` and `step_parts`, the current step's dearest part and how many parts it holds, which bound that room.
- A picked card's two smart swaps keep their order through a late answer, the swap down over the swap up, and the deck's link to its graphic's upload has a line of its own, apart from the swaps (#295, D-2812).
- A deck's answer that comes late no longer moves the cards under it on a kit that offers the shopper's graphic: at the deck's press, the picked card keeps the line its link to the upload takes. The state route's `options[].upload` now holds the link's words on each deck that takes a graphic, and `hasUpload` says which card shows them (#295, D-2814).
- On a narrow phone, as at 320 px in French, the bar no longer moves as the theme's font comes in: Back and Next take their own row from the first paint where they could never sit beside the total, and each line of the total keeps its height before its words are drawn (D-2811).
- No risers takes the risers off the stage at its press, and where it moves the builder on, the count line goes and Next names the next step at once, so the answer moves nothing (#228, D-2617).
- For developers: a browser test of the Build tab or of the admin kit that fails after its save no longer leaves its change for the tests after it. The Build tab's kit and the admin kit's fixture are written again before each test (ALL-K-3, D-3000), and each admin test's save waits for the page that answers it (TEST-4, D-3001).
- For developers: the cart's browser test of Edit build reads that the build in the cart is the one saved, by its identifier, where it read a count that was true before the save (ALL-M-1, D-3004).
- For developers: the browser tests' fixture takes off what a stopped run left on a lane's site: the shop's settings, the tests' notes, each kit's documents, each part's own meta and stray products (ALL-M-2, D-3003).
- For developers: an AR browser test waits for the board's model before it looks for the button (TEST-1, D-3002), and a layout-shift test waits for the builder's pictures and moves where it waited a second (TEST-3, D-3007).
- For developers: a browser test that uploads a graphic or makes an order deletes it after (UX-9, ALL-M-6, ALL-M-9, D-3005, D-3006), and the tests' own options are named outside the plugin's prefix, so the zip's lifecycle runs on a lane's site (ALL-M-8, D-3009).
- For developers: fifteen minor findings about the browser tests are fixed (D-3008), and the French editor test no longer races the upload (D-3010).
- On a tablet or a phone, the first part picked no longer pushes the step and the page's footer down when the shop's answer is slow: the stage takes the height a part gives it as the part is pressed, its outline in it until the board is drawn. Seen on Kadence, Storefront and Twenty Twenty-Five, with or without the shopper's own graphic (D-3150).
- For developers: Firefox's scratch homes go when a browser run ends, and `tools/worktree-done.sh` clears a worktree's macOS ACLs before removing it, so the deny-delete ACL Firefox's Library carries no longer stops a worktree from going (D-2723).
- For developers: `tools/worktree-done.sh` never deletes `main`, and removes a detached worktree without failing on its missing branch; `tools/release-tidy.sh` removes the landed worktrees before it moves the main checkout, so one holding `main` no longer stops the run (D-2724).
- Picking a deck that takes your own graphic keeps the editor's room from the press, so the editor coming in under the list no longer pushes the theme's footer down on a tablet or a phone (#320, D-3100).
- The link to the deck step that a saved build opened without its graphic shows is followed in place, as the builder's other links are, and crawlers are asked not to follow it (D-3103).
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
- For developers: three Vitest tests no longer run past Vitest's 5 s on a busy machine. The builder's stylesheet is compiled once a run in Vitest's global setup, not by `npx sass` inside each case (#307, #312, D-2795), and the test of a mesh's faces walks a tree of boxes rather than trying every triangle for every ray (#305, D-2796).
- A deck sold alone, from a kit of the deck slot alone or with the rest optional, has nothing to assemble: the review neither offers nor charges assembly, the cart, a saved build and the order name none, its assembly time and returns notice are left out, the picture is "Your deck" and the 3D view offers no tricks. A build with a part besides the deck is assembled as the kit says (walkthrough D-4, D-2825).
- A refusal on an order paid by a method that can't send refunds, such as a cheque, said the deck was refunded. The notice and the order's box now say nothing was paid back and staff must pay the shopper themselves, the shopper is told the shop will pay them back, and the review keeps it (`by_hand`; walkthrough D-7, D-2826).
- Staff's proof on the order was a copy of the shopper's that had drifted: it drew white where the shopper's showed the wood, left out the truck holes, and drew its guides with no halo, so they were lost on dark art. Both screens now draw one proof, styled by one sheet, and the order's deck line keeps the deck's truck holes as sold (`holes`). The proof is left to right on a right-to-left page, so it is no longer mirrored (walkthrough D-8, COH-T-10, UX-3, D-2827).
- On a deck drawn by its photo, the shopper's graphic was mirrored against its placement on a right-to-left site (ALL-H-1, D-2828).
- The board picture beside the graphic editor draws the shopper's graphic filled to the edges on every theme. On a theme that keeps images no wider than their box, as Kadence and WooCommerce do, the deck showed bare wood.
- The order received page and My account's order page draw the shopper's graphic inside its box. A theme that sizes images by their width drew a deck-shaped graphic about 300 by 1150 pixels.
- The order emails show the shopper's graphic beside the deck's line, where every mail app showed a broken image, and draw both of the email's pictures of it inside their boxes, where a deck-shaped graphic was drawn about 260 by 1000 pixels.
- A graphic refused on an order whose payment method can't send refunds no longer says the deck was refunded. The Build box and the assembly ticket tell staff to pay the shopper back, and the shopper's order page and emails say the shop will pay them back for the deck.
- The plain-text order emails keep the apostrophes in the deck's line, which read "cant be returned".
- The Build box and the assembly ticket say a deck sold on its own is a deck with nothing to assemble, not a board whose parts ship as they are.

### Security

- An image editor that throws while saving a shopper's graphic is logged by the class it threw, never by its message, which may name a file (D-2709).
- The graphics' folder refuses to write a file whose name has a path in it, as it already refused to read one (D-2710).

## [1.9.0] - 2026-12-09

### Added

- A shopper may upload a graphic of their own, JPEG or PNG, through `cbuild/v1/graphics` (`POST`), read it back and delete it through `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})` (`GET`, `DELETE`). The file's content is checked before it is decoded and saved again at full size, so no metadata and nothing after the image is kept (Module A, A1, D-2100).
- The routes' refusals `cbuild_graphic_nonce` and `cbuild_no_graphic`, beside the upload's own codes (D-2104).
- The filter `cbuild_graphic_limits`: the types, bytes, pixels, count, hourly uploads and site's kept graphics, after the shop's settings. An answer may narrow the types, never add one, and set each limit anywhere in its range, raising it too; out of range, the setting's stands.
- The post type `cbuild_graphic` and its meta `_cbuild_graphic`, one private record a graphic, with no new table (D-2075, D-2101).
- The daily job `cbuild_purge_graphics`, in the upkeep group: 7 days for a graphic no order holds, 90 after its order is completed for one that does.
- The privacy exporter and eraser "Uploaded graphics", `creative-skateboard-builder-graphics`; deleting an account deletes its graphics no order holds (D-2103).
- The kit switch "Your own graphic", `own_graphic` in `_cbuild_settings`, on the Build tab. Unlike every other switch it is off by default, the key left out too, until the shop can approve and print a graphic (D-2076).
- A deck's Part spec "Takes your own graphic", `_cbuild_takes_graphic`, in the Part specs panel's "In the builder" card. Off unless ticked; a variation takes its product's (D-2111).
- The settings for shoppers' graphics, a card of their own at WooCommerce > Settings > Builder: the largest file (`graphic_megabytes`, 10), the most pixels (`graphic_megapixels`, 30), how many a shopper keeps (`graphic_count`, 5), and the days a graphic is kept with no order (`graphic_unordered_days`, 7) and after its order is completed (`graphic_ordered_days`, 90) (D-2112).
- The editor's placement, `cbuild/v1/graphics/(?P<token>[0-9a-f]{32})/placement` (`PUT`), and `cbuild/v1/graphics/placement` (`DELETE`): the placement sent as four numbers, or Fit to deck, Fill to edges or Reset, kept on the deck by the server, which works out the resolution at print size (300 DPI passes, 150 to 299 may print soft, under 150 can't be ordered) and the safe area's edges the graphic crosses, and answers them in words. The placement is kept with the shopper's session, `cbuild_placed_art` (Module A, A2, D-2150, D-2151).
- The editor's guides, the cut line, the bleed 1/8 in past it, the safe area 1/4 in inside it and the truck holes, drawn from the chosen deck's own width, length, nose and holes, the 3D view's outline (D-2152).
- The editor on the deck step, where the kit offers a graphic and the deck takes one: the upload, the graphic on the deck with its guides and a legend that names each by its line, its resolution and the safe area in words, and Remove graphic. Without JavaScript the upload is a plain form and the graphic is placed with Fit to deck. The state route's view carries it as `view.graphic` (D-2154, D-2155).
- While a graphic is placed, Add to cart is refused with the reason in words, until the shop can approve and print one (D-2156).
- The editor's buttons and keys: the arrows move the graphic 1/8 in, `+` and `-` scale it, `[` and `]` turn it 1°, and the buttons turn it 90° and Fit, Fill or Reset it; then drag with one finger or pointer and pinch with two. Each change is drawn at once and kept by the server, which says the resolution and the safe area politely, at most once a second. The editor's script loads on the first touch, apart from the builder's (D-2157).
- The placed graphic in the picture and the 3D view, on every step: over the deck's layer, cut by the deck's outline, and on the 3D deck's underside, moving with each placement the server keeps. The 3D scene's deck carries it as `art` and `texture.bottom` (D-2162).
- Two settings that keep shoppers' uploads from filling the disk: `graphic_hourly`, how many graphics one address may upload in an hour (30), whatever its cookies, refused `cbuild_graphic_hourly` (429, with `Retry-After`); and `graphic_site_count`, how many graphics no order holds the site keeps (200), past which an upload that replaces none is refused `cbuild_graphic_site_full` (503). `cbuild_graphic_limits` gives and takes both as `hourly` and `site` (D-2220).

- A saved build keeps the shopper's own graphic placed on its deck, and opening it from My builds puts the graphic back. Where the shop no longer keeps the graphic, the build opens without it and says so once, in the state's new `view.graphic.gone` (D-2150).
- My builds' address is a field in WooCommerce > Settings > Advanced > Account endpoints, saved in the option `cbuild_my_builds_endpoint` as a slug; a shop that never saves it keeps `/my-account/my-builds/` (#208, D-2192).
- The Catalogue check names each wheel a kit offers whose photo gives the 3D view no face, with why and what photo gives one: `wheel_face_refused`, under "Plain wheel faces in 3D" with the packs, which that list was named for ("Packs with plain faces" before), and not a thing to fix (#266, D-2197).
- For developers: `composer api:check` holds the upload's refusals, `cbuild_graphic_missing`, `cbuild_graphic_bytes`, `cbuild_graphic_type`, `cbuild_graphic_pixels`, `cbuild_graphic_unreadable`, `cbuild_graphic_full`, `cbuild_graphic_no_session` and the rest, with `cbuild_graphic_nonce`; the privacy tools `creative-skateboard-builder-graphics`; the Catalogue check's `wheel_face_refused` and 1.8.0's `pack_faces_fall_back`; and the builder address's `cbuild_graphic_said` and `cbuild_graphic_sent`, which HOOKS.md now lists, so renaming one fails it as any public name does (D-2316).

- For developers: the upload's refusals `cbuild_graphic_memory_short` (503, D-2240) and `cbuild_graphic_saved` (413, D-2298), which `composer api:check` now holds with the rest.
- For developers: gate 43 fails a release from 1.0.0 on without its section and results row in A11Y.md and its measurements in BENCHMARK.md; A11Y.md describes 1.9.0's graphic editor for a keyboard, a screen reader and a phone, with a step of the manual script for it (UX-1, D-2446).
- `--cbuild-accent-own`, the accent the builder works out where a theme sets no `--cbuild-accent` (D-2429).
- `--cbuild-guide` and `--cbuild-guide-halo`, the dark line of each of the graphic editor's guides and the light line outside it, so the cut line, the bleed, the safe area and the holes read over dark art and light (D-2413).
- A soft shadow on the floor under the 3D board (D-2134).

### Changed

- `cbuild/v1/graphics` (`POST`) and the editor's plain form take an upload only for a kit whose Your own graphic switch is on: the upload names its `kit`, and one that names a kit with the switch off, or none, is answered 404 `cbuild_graphic_off` before a session is started for it (D-2220).
- A graphic's record keeps the order that holds it in its post's parent too, 0 where none does, so the site's count reads an indexed column (D-2220).
- For developers: `templates/admin/check.php` keeps 1.6.0's count and null in its `$offered` `@var` until 1.10.0, with 1.9.0's other removals (D-2110, D-2311).
- The builder no longer sets `--cbuild-accent` on its own element, so a theme's accent reaches the primary button too. A theme rule that reads `var(--cbuild-accent)` with no fallback now gets the theme's own value or nothing; read `var(--cbuild-accent, var(--cbuild-accent-own))` for the builder's accent (D-2429).

- `schema/state.json` describes every field of the view the builder's templates bind and its script reads, and the script's types are made from it, so a renamed field fails a test rather than the builder going quiet (COH-C-1, D-2350).
- The 3D view's view and trick buttons come with the state's view, as `view.three.buttons`, each with its words, which the Build tab's switches share: a trick the plugin adds is drawn with no change to the template (COH-D-1, D-2351).
- The carts', a kit's page's and an order's screens' rules are stylesheets under the same checks as the rest, and an order's board places its layers by the builder's own rule (COH-D-10, D-2368, D-2369).
- `view.scene.deck` and `cbuild_scene`'s deck carry `middle`, the middle of the deck's length from the trucks' midpoint; the 3D view draws the deck's ends from it and the editor places the shopper's graphic from it, so the two can't drift apart (D-2295).
- For developers: the update checks start from 1.8.0, and what 1.8.0's entry said goes in 1.9.0 stays until 1.10.0, as 1.8.0's container still builds or reaches each: `Admin\Form\Assets`, `Admin\PartSpecsLayout`, `Support\LayerMeta`, `Support\PartRank`, `Support\StoredKit`, `Support\NotOffered`, `Front\StateAnswer\OwnerWords`, `Front\Words`, `Front\RangeWords` and `Front\Words\`, `Front\PageTitle::base()` and `::asking()`, `Port\Kits::forget()` and `::warm()`, `Mismatch`'s `$item`, `OrderedPick`'s `$slot` and `$item`, and `BuildTerms`' route members (D-2110). So do the members 1.8.0 already marked as kept for older releases: `Front\StateAnswer::size()`, `::label()` and `::text()`, `Front\BuilderPage::sent()`, `Front\SignInReturn::field()`, `Front\Words::measure()` and `::span()`, and the optional last arguments of `withLayers()` on `Service\SpecImport`, `Service\ImportPlan` and `Service\ComposedPictures` (D-2435).
- For developers: in CI the browser test of the Quality bar's pick holds the 100 ms scaled by how much slower than the reference Mac the runner's browser does a fixed piece of work, at most 1.5 times, and prints the runner's figure, the scale and the limit; locally the 100 ms holds as it is (#268, D-2489).
- For developers: Infection runs with `--with-uncovered` in `composer infection` and CI, so a line outside the domain that no unit test runs counts against the 98 % floor. Every class outside the domain is unit tested or, where it is WordPress's or WooCommerce's calls, left out with the integration test that proves it; a method of that kind in a class otherwise mutated is on `infection.json5`'s new `global-ignore` list (TEST-1, D-2140).
- For developers: rules that only a WooCommerce product, cart or order reached are decided by new internal classes that take plain values and are unit tested, among them `Admin\Check\FindingPlace`, `Admin\PartSpecs\SpecsFields`, `Admin\PartSpecs\InBuilderFields`, `Adapter\ZoneRates`, `Adapter\ShopFactRules`, `Cart\LineShown`, `Front\SavedBuildActs` and `Privacy\PrivacyAnswers`. No public hook, route, setting or class 1.8.0 shipped changes (D-2141).
- The 3D view's trucks look cast: the hanger is lofted from round axle housings up to the bushings' seat, with rounded edges that catch the light; the baseplate has rounded edges, its bolt holes, the kingpin's boss, the pivot's cup and a rib between them (D-2130, D-2131, D-2136).
- The 3D view's bushings are a barrel above the hanger and a cone below, meeting, each in a cup washer; the kingpin is threaded below its nylock nut (D-2136).
- The 3D view's axles carry a speed washer each side of each wheel and a nylock nut outside it, as on a real truck (D-2136).
- The 3D view's wheels are turned as a street wheel, with a dished face and a broad round shoulder, shaded as urethane rather than flat white, and the bearings sit in their seats, their shields between steel races (D-2132, D-2136).
- Each bolt has a nylock nut under the baseplate, or under the deck without trucks, where it is long enough to hold one (D-2131, D-2136).
- The 3D view's Graphic close-up button is now Close up, and looks along the board from beyond the tail, a little above the deck, with the tail's truck and wheels close (D-2136).
- The bushings, the axle housing and the kingpin are drawn at a street truck's sizes (D-2135).
- Tested up to WordPress 7.2. The newest test leg runs WordPress 7.2 with WooCommerce 11.3.1, and the oldest stays WordPress 7.0 with WooCommerce 11.2.0 (D-2399).

### Deprecated

- `Order\OrderBoard::STYLES`, which 1.9.0 no longer reads; the board's rules are the stylesheets `Support\Sheets::BOARD_LAYER` and `ORDER_BOARD` name. It goes in 1.10.0 (D-2368).

### Fixed

- The 3D view no longer stops when a shopper goes back to a wheel it has already shown. An image already loaded was handed over before the view had made the texture that waits for it (#269, D-2178).
- Where a kit's board opens in 3D, a 3D view that stopped on an error opens again on the shopper's next pick or step, and one that lost its graphics context opens again as soon as the browser gives the context back, so the shopper is no longer left on the 2D picture with no way back. A browser that can't draw it at all keeps the 2D picture (#269, D-2178).
- The editor's rows of buttons touched each other; they stand apart now.
- A signed-in shopper's graphic was uploaded and placed as a visitor's, and their page then showed none: the builder's requests now carry their REST nonce (D-2158).
- A move made while the editor's last answer was on its way was undone by that answer: the move is kept and sent (D-2159).
- The state route asked one query more on every step since the editor came, past the benchmark's cap: the editor's view now asks nothing off the deck step (D-2160).
- A shopper's file over the host's upload limits is said to be too large, in the size the host takes, not "Choose a JPEG or PNG": over `upload_max_filesize`, over `post_max_size` without the script (the plain form's address now carries `cbuild_graphic_sent`), and where the script gets no answer it can read, which it now says in the view's new `view.graphic.failed`. The shop's largest file is held to `wp_max_upload_size()` (D-2222).
- On a network the shop's largest file is held to the network's Max upload file size, 1,500 KB unless the network admin sets it, as `wp_max_upload_size()` gives it there, and the Settings tab said nothing of it. Largest file now says, beside the field and in its help, the size a shopper's file is held to and who can raise it, wherever the site's or the network's upload limit is below the setting. The setting keeps the value typed (D-2485, D-2486).

- A build is held out of the cart only while its editor shows a placed graphic: a switch to a deck that takes none, a graphic the retention deleted or another replaced, or a sign-in mid-build no longer holds it with no Remove graphic to press (D-2221).
- The graphics' retention deletes as it reads, ten batches of 200 a run, and queues the next run from where it stopped, so a site with many graphics is worked through in steps (D-2223).
- A shopper's graphic the site could not keep (no uploads folder, the image editor failing, the record not kept) is said in WooCommerce's log once an hour, by its type and the editor's error code alone (D-2224).
- A personal data export's archive holds the shopper's uploaded images themselves, in its `uploaded-graphics` folder, as the privacy policy text says, not only their details (D-2225).
- Remove graphic moves focus to the file field and says once that the graphic is off the deck, where focus was lost and nothing was said (D-2226).
- The upload's form says, before the picker opens, that the image must be the shopper's own or one they have permission to print, and that the shop can refuse any graphic (D-2227).
- The editor's plain form sent from a page open too long says to reload the page, as the routes do, not to allow cookies (D-2229).
- A shopper's graphic is read only from a file PHP received as the request's upload (`is_uploaded_file()`), as the spec CSV import already was (D-2230).
- A personal data export gives an uploaded graphic's time, and a saved build's, as the site writes dates and times, in its own time zone, not in UTC (D-2231).
- The editor's lead, its file field and its refusals name the image types the shop takes, which `cbuild_graphic_limits` may narrow, and its legend writes the bleed and the safe area as ⅛″ and ¼″ (D-2232).
- An account's graphics are found by the post's author, an indexed column, for the exporter, the eraser and a deleted account (D-2233).
- The suggested privacy policy text no longer says a shopper's graphic has no public address, which a server that reads no `.htaccess`, as nginx, would make untrue; it says the file is named by a long random code that is never published (D-2234).
- A shopper's graphic is streamed from its file, never read whole into memory, and placements count against a rate limit of their own, five times the shop's a minute and never fewer than 600, past which they are answered 429 (D-2235).
- A benchmark holds an upload at the pixel cap to 10 seconds under each image editor, and GD's memory to WordPress's 256 MB for image work (D-2236).
- Under GD, which holds a whole image in PHP's memory, a shopper's graphic is held to the pixels the request's memory leaves room for, where that is fewer than `graphic_megapixels`: a larger one is refused before it is read, `cbuild_graphic_memory` (413), with the largest size the shop takes, where a 30-megapixel image would have stopped PHP in WordPress's 256 MB. Site Health's new `cbuild_graphic_memory` test says when it holds the setting lower (D-2238). Where the memory left holds less than a megapixel, the refusal is `cbuild_graphic_memory_short` (503), which names no size and asks the shopper to try again later or with a smaller image, and Site Health says the memory is nearly used up (D-2240).
- Under Imagick a graphic with a colour profile, as a phone's Display P3 photo, is turned to sRGB through it, to the sRGB-v4 profile of Compact ICC Profiles (CC0) the plugin now ships, before the profile is stripped, so its colours print as they look; under GD, which reads no profile, its numbers are kept (D-2237).
- The 3D view draws brass bolts gold, not black, and coloured bolts, bearings and hangers close to the colour their photos show, not much darker. The colour reader takes a part's body by its hue before its shade, and reads a tinted body where it is lit, not at its commonest shade, which on a shiny part is its darker reflections (#255, D-2190).
- A photo reading kept by an older reader is read again, so the colour reader's fix reaches a shop's parts with the update, not up to 30 days later. Each kept reading names its reader's version (`reader`); one from 1.8.0 names none, and counts as each reader's first (#259, D-2191).
- A mixed pack's listed wheel that the kit's wheels slot no longer takes, as when it was moved to another category after the pack was saved, gives the 3D view no face, as a drafted one does; save and import refused it already (D-2010, D-2077, D-2193).
- See it at real size no longer opens the board from before a pick in the moment between the pick and its answer: from the pick, the button says it is busy until the picked board is made (#257, D-2170).
- A mixed wheel pack sold in sizes now shows its four wheel faces in the 3D view: each size takes the pack listed on its product. The Catalogue check asks the sizes the kits offer, so it names a pack whose sizes the 3D view draws plain, and the specs import refuses `pack_wheels` on a size's row and names the product's row to put it on (#256, D-2171).
- The Catalogue check no longer hides findings of the kind "Offered with a usual value assumed" behind a view saved in 1.7.0. A saved table view now shows each kind it didn't know about where the table opens showing it, and keeps hidden a kind it chose to hide (#258, D-2172).
- On the Build tab, "The 3D view opens on" follows the view buttons as they change: a place whose button is turned off leaves the list, and the choice goes back to the build; a place turned on joins it, before the kit is saved (#260, D-2173).
- The Mixed pack tick's help and the Catalogue check's sentence for a pack drawn with plain faces now say that the 3D view can take the faces from a product photo of the pack's four wheels, in a square or a row, once Mixed pack is ticked (#261, D-2174).
- The 3D view reads a pale wheel's photo: a soft shadow under the wheel no longer counts against its roundness, a pale wheel's tread is read from its pale samples, not its print, and on a cut-out only clear samples are its ground. Blotto's White 53 gets its face and a cream tread; the gel wheels read as before. The wheel face and pack split readers are the second, so a photo 1.8.0 refused is read again with the update (#266, D-2195).
- A wheel whose photo gives no face is drawn plain in 3D, in the view's wheel colour, not with the flat picture's side view wrapped round it. `view.scene.wheels.texture` is null unless `cbuild_scene` gives one (#266, D-2196).
- On a slow phone, See it at real size could make its model twice after a pick, the first from the board before the pick's answer, and keep its button busy for both. It now waits until the 3D view has drawn the answer (#267, D-2210).
- On a slow host, a pick's answer moved the cards under the picked one by its smart swaps' line, and, where the pick moved the builder on as No risers does, the page under the builder. The picked card now keeps that line, and the step its height, from the press until the shopper's next press (#228, D-2213).
- A Next pressed just before a pick's answer arrived, and let go just after, was lost where the answer moved Next from under the pointer, as the phone bar's Next moves when the step grows or shrinks. The builder now takes that press (#251, D-2180).
- Where PHP's GD is built against the system's libgd, as Ubuntu's and Homebrew's PHP are, and Imagick is not loaded, a build with a blurred layer got no picture: that GD refuses bicubic scaling. The blur now falls back to Catmull-Rom scaling (#265, D-2181).
- In Firefox, about one page load in a thousand left the builder half started: its script ran after the page's interactive parts had started without it, so the builder never marked itself ready. The builder's script now runs before every other script module on the page (#93, D-2080).
- SECURITY.md's 1.9.0 walk names the four graphics routes and the editor's plain form, the upload caps, and each log line, with the tests that prove them (DOCS-2, DOCS-3, SEC-5, D-2317).
- SETTINGS.md says `cbuild_graphic_limits` may widen the file and pixel limits within their range as well as narrow them, and HOOKS.md that the filter is asked each time the limits are read, not only on an upload (DOCS-13).
- PRIVACY.md lists the graphics' retention job with the other upkeep, each log line and once-an-hour key 1.9.0 writes, and the suggested policy text's two paragraphs on shoppers' graphics (D-2444, D-2445).
- The graphic editor's file field has a 44 px target on a phone, as every other control of the builder has; it was 21 px tall (ALL-H5-3).
- For developers: the reindex's "100 at a time" in Site Health, the Catalogue check and WP-CLI, and the check ability's "the first 500", are held to the constants they name, and a test fails for any new batch or cut written in words without its case (COH-B-3, D-2449).
- For developers: the admin templates drop the fallbacks they kept for 1.6.0's and 1.7.0's screens, which no update starts from now that 1.8.0 is the previous release; the width guide's Remove button is named by its one pattern alone (COH-D-11, D-2311).
- Where a deck has no layer image, the 2D picture shows the shopper's graphic in the deck photo's place, cut by the deck's cut line, on every step and the review, as the 3D view does (1.9.0 audit D-1, D-2250).
- The graphic editor's deck stands beside its controls, as tall as the room left between the stage and the bar, so a phone shows the graphic and the buttons together (the custom property `--cbuild-graphic-room`); a turned graphic no longer makes the page scroll sideways; a right-to-left page no longer mirrors the graphic; and a theme's rules for a bare heading or list no longer reach the editor's heading and legend (1.9.0 audit D-4, D-5, COH-D-3, COH-D-4, D-2251).
- The graphic editor leaves a key with Command, Ctrl or Alt and an arrow to the browser, so the page zooms and goes back as usual; AltGr still types `[` and `]` (1.9.0 audit UX-2, D-2252).
- The graphic editor's script, where it fails to load, is loaded again on the next press, and the upload and Remove graphic are sent as their plain forms meanwhile (1.9.0 audit JS-2, D-2252).
- A placement or Remove graphic the shop refused, or that got no answer, says why in the editor, in the state's new `view.graphic.unsaved` where there is no answer to read, and the graphic goes back to where the shop kept it (1.9.0 audit UX-3, D-2253).
- An upload on its way marks the form busy and, past a moment, says "Uploading your image." (`view.graphic.uploading`, shown in `view.graphic.sending`); a second press sends nothing (1.9.0 audit UX-4, D-2254).
- The editor's move buttons are named "Move graphic up", "down", "left" and "right", apart from the 3D view's (1.9.0 audit UX-6, D-2256).
- The editor's plain forms name their fields by `GraphicForm`'s constants, new `BACK`, `KIT`, `DECK` and `NONCE` beside `ASK` and `FILE`; Remove graphic loses a class no stylesheet styled (1.9.0 audit COH-D-2, COH-D-17, D-2255).
- Without the script, the graphic's plain form comes back at the editor, `#cbuild-graphic`, and a refused file starts the page's title with "Error:" (1.9.0 audit UX-5, D-2257).
- A build whose deck holds the shopper's graphic says, at the review before Add to cart, that it waits out of the cart (`view.graphic.held`), and the switch's note and help and the graphics card say so in the admin (1.9.0 audit UX-7, D-2258).
- On the Settings tab, each whole number's help says its range and its unit, as DataForm's number field draws no unit after it (1.9.0 audit D-10, D-2259).
- The state's schema describes a step card's `value`, `hasSwaps` and the store's own `swapsHeld` (1.9.0 audit JS-3, D-2261).
- The 3D view's bolt and baseplate boundaries are tested to the micrometre, with no StrykerJS disable left on them (1.9.0 audit TEST-4, D-2262).
- In French, the shopper's graphic is « image » throughout, and the translations' check refuses « graphique » (1.9.0 audit UX-8, D-2263).
- The browser suites fail on an exception thrown, or an error logged, by one of the plugin's own scripts (1.9.0 audit TEST-2; D-2260).
- A full site's refusal says to try again in a few days, not tomorrow, and a kit switched off since the page loaded says to reload it (1.9.0 audit UX-13, UX-14, D-2264).
- The picture's description, the caption and the 3D canvas's name, says the shopper's graphic is on the deck where one is placed (1.9.0 audit UX-11, D-2265).
- Back at an earlier step, the rail says a later step's pick and links each later step while every step before it has one, the review too (1.9.0 walkthrough D-19, D-2269).
- A deck that takes no graphic says the shopper's graphic is kept for one that does, and each deck card that takes a graphic says so (1.9.0 walkthrough D-6, D-16; D-2267).
- My builds says which saved build keeps your own graphic, and a build that opens without its graphic says so once, at the top, with a link to the deck step (1.9.0 walkthrough D-8, D-9; D-2268).
- The graphic editor names a phone's gestures where the pointer is coarse, its lead states the size and the pixels a file may have, its file field and Upload are drawn as its controls and readable on a dark theme, and it stays inside its column on a narrow phone (1.9.0 audit UX-12, walkthrough D-13, D-15; D-2266).
- A sold-out pick is no longer offered another sold-out part as a swap, for less, better or in the same board for less: a swap's own slot has no problem after it (D-2370).
- In a kit that asks for the risers before the wheels, wheels that no riser in stock clears are hidden again, as in the usual order: each riser in stock is judged with the wheels, the one picked too (D-2371).
- In a kit that asks for the bearings before the wheels, wheels sold with their bearings are hidden beside bearings already picked, and a change to such wheels takes the bearings out, where the cart refused the build. The fit finding `bearings_included` is found on the wheels and the bearings, as a pair that does not fit is (D-2371).
- A grip sheet sized with a 0, such as "0 x 33", is a value that does not read, listed by the Catalogue check, where it stopped the reindex's batch and made the Catalogue check and the Part specs panel fail (D-2372).
- The specs export writes a wheel pack on its product's row alone, so a size that kept 1.8.0's pack of its own no longer makes the exported sheet refuse that row on import (D-2373).
- The specs export and import read a page's own layer images with the page, so each row's image name costs no query of its own: about 4,000 fewer queries at 2,000 parts (D-2374).
- Uninstall passes over a spec table or graphic record a plugin refuses to delete, where it went round until PHP stopped it and left the rest in place (D-2375).
- A specs sheet names a maker's chart whatever its case, as the Spec tables screen keeps the names unique (D-2376).
- The index job's reading of the parts' photos asks the kits for a batch's slots at once, not a product read a part (ALL-A2-3, D-1774).
- A variation set to "Any" of an attribute is no longer offered, as WooCommerce's cart refused it without a value the builder never asks for; the Catalogue check names each, `variation_takes_any`, to give it a value of its own (D-2377).
- A maker's chart WordPress refuses to save, as a plugin's filter can, keeps its typed rows on the form with a problem that says so, and writes the reason to the log, where the screen gave WordPress's critical error page (D-2378).
- A step's sold-out fold holds at most 500 looks, as the step does, so a catalogue with thousands sold out draws no more cards (ALL-A4-2, D-264).
- Fill to edges stops at the widest a graphic prints at, four deck lengths, so art wider than about 4 to 1 leaves the deck's ends bare, which the editor's check says; recorded, as the cap bounds the print file (ALL-A4-1, D-2380).
- The pictures' 30 days are recorded for order emails: an email's picture can stop loading 30 days after it was last shown, and the order's own page draws it again (ALL-D-4, D-2379).
- The parts upkeep reads a batch's posts together before asking each part's parent, not a query a part (ALL-E4).
- The personal data export says a graphic whose file is gone is missing, and writes a warning, with the request's ID alone, where the images could not be put in the archive (ALL-D-1, ALL-D-2, D-2381).
- Where a kit's settings are refused whole, the Build tab's notice says nothing on the Layout and 3D view cards was saved, nor the width guide, wheel guide, slots' questions or assembly time, where it named only four of them (D-2390).
- The graphic editor's form without the script checks the deck before it keeps an upload: for a deck sold out, no longer taking a graphic or no longer the build's, the file is neither kept nor counted, and the editor says to choose another deck, where it kept the file, placed nothing and said nothing (D-2391).
- The builder's chip groups name a global attribute through WooCommerce's `woocommerce_attribute_label` filter, as WooCommerce's own pages do, so a translation plugin's name for it is shown (D-2392).
- The Build tab's Rules card without the script names each rule's switch by what it checks, as the card with the script does, where all six were "Check this rule" (D-2393).
- The Settings tab writes its limits over 999 as the language writes numbers: "a whole number from 10 to 6,000", where it wrote 6000 (D-2394).
- On a wheel product's Part specs, the card that lists a pack's wheels is named Wheel pack, so it no longer shares its name with the Mixed pack tick inside it (D-2395).
- The Part specs fields without the script mark a value the save refused as invalid and say why beside the field, tied to it for screen readers, where only the notice at the top said it (D-2398).
- The Build tab's assembly fee takes at most 14 characters, as Settings' New kits fee does, and both tabs show the fee and say their shut card's summary the same way (D-2331).
- The Store API's add-item says every reason a build is refused, as a change of its quantity does, where it said only the first; both answer 404 for a kit the shop does not have and 400 otherwise (D-2334).
- The 3D view draws bolts that give no length at the usual length over the riser, as the bolt length rule asks for, where it drew them at 1 in whatever the riser (D-2336).
- A deck range the Part specs panel refuses names Narrowest deck and Widest deck by the specs' own labels (D-2339).
- The Settings tab shows the graphics' settings as their save reads them (D-2341).
- A saved build reads its assembly as the build's link does: on unless the form says off (D-2344).
- A size filter in the builder's address is read only as a size's name, such as 8.25in or 54mm (D-2344).
- The admin writes millimetres with a no-break space, as the shop does, so a number and its unit stay together; translators have one "%s mm" to keep (D-2345).
- In a right-to-left language the maker's chart form without a script kept its figures' gap on the right (COH-D-26, D-2353).
- A theme's `--cbuild-dim`, `--cbuild-control` and `--cbuild-focus-ring` now reach a sold-out part's photo, a radio that can't be picked, a smart swap's link and Undo, and a chosen card in focus, which keeps its 2px line under the ring (COH-D-6, COH-D-7, D-2352).
- In the admin's lists, a column shown by two others is emptied once either stops holding, as the modal hides it, rather than kept by the first alone (COH-C-6, D-2358).
- The 3D view no longer falls to the flat board when a part's texture is ready before its loader returns, as at the grip step on the demo (D-2364).
- In forced colours a pressed filter is drawn with the thick border a chosen card has, and without the script a theme's taller stage or bar no longer covers the control in focus on a phone (COH-D-5, COH-D-8, D-2355).
- A field the server refused on the import, the settings and Spec tables is marked by a thick red border, as on the Build tab (COH-D-23, D-2365).
- A shopper's graphic whose file the host won't delete keeps its record, so the retention, the eraser and the export still find the file and the next day's run tries again; the log says `graphic_not_deleted` once an hour, and the eraser says the file is kept (UPD-4, D-2271).
- A shopper's graphic's files, the print file and its display copy, are deleted whenever its record is, by any path: on a network, the network's admin deleting an account (which deletes its records where the plugin may not be loaded) now takes the files too, through the must-use file; and the daily retention deletes any graphic's file with no record once it is older than the retention for a graphic no order holds (SEC-3, D-2272).
- A shopper's graphic's record that can't be read, as an uninstall of 1.8.0 after a rollback leaves one, no longer stops the daily retention for every graphic after it: it is deleted on the same rule, with its file, and stops counting against the site's limit. An upload whose details weren't recorded is refused and nothing kept (UPD-3, D-2273).
- The graphics' daily retention, which deactivating the plugin cancels, is queued again on activation where any graphic is kept, and by an upload a full site refuses, so a full site is no longer held full with its images kept past the retention for good (UPD-1, D-2274).
- Without the script, past the builder's rate limit, the editor says how long to wait as the route does, not always 60 seconds; and Remove graphic counts against that limit by the route too, as it does by the plain form, answered `cbuild_rate_limited` (429) past it (COH-B-7, D-2275).
- A failed run of the graphics' daily retention is logged, by what it threw, and counted by Site Health's background jobs test, which counted the builder's own group alone (UPD-2, D-2276).
- An upload the site itself can't keep (no uploads folder, no image editor for the type, no record kept) is refused as `cbuild_graphic_unavailable` (503), "This shop can't take graphics right now. Try again later.", not as an image the shopper should save again (UPD-6, D-2277).
- The suggested privacy policy text says the shop's own retention periods for shoppers' images, not 7 and 90 days whatever the settings (NEW-1, D-2278).
- Site Health's Info tab lists the seven graphics settings and the My builds endpoint, so a copied report says what the shop set (UPD-10, D-2279).
- Uninstalling deletes posts of any type under the plugin's `cbuild_` prefix, so a later release's posts left by a rollback go too. After a rollback to 1.8.0, whose uninstall doesn't know shoppers' graphics, install 1.9.0 again before uninstalling (UPD-8, D-2280).
- WordPress's weekly Site Health check runs the graphics memory test too, as the page does (COH-B4-9, D-2283).
- A failure the graphics routes didn't expect is answered `cbuild_unavailable` and logged once an hour by its class and code, as the state route's is, not a bare 500 with nothing logged (COH-B4-17, D-2284).
- The graphics upload declares its `kit` argument as the placement does, so none, or one that is no ID, is refused by the argument's schema (400) before anything is read; and one filter keeps every route's answers out of caches and search (COH-B4-8, COH-B4-5, D-2287).
- The hold on a build whose deck shows a graphic reads the Store API line's build only where it is the kit's, as the build's own check does, and otherwise the form's (COH-9, D-2288).
- The graphics' daily retention reads a page's orders in one query, not two for each graphic an order holds (COH-14, D-2289).
- Under GD, a host that pins PHP's memory limit has its graphics' pixel cap worked out from that limit, not from WordPress's higher one for image work, which it can't apply, so a large photo is refused in words rather than stopping PHP part way (D-2290).
- The deck step no longer works out GD's memory room for the editor's words, which name no pixels; only the memory refusal said after the plain form does (D-2292).
- A graphic's limits are said in megabytes and megapixels one way in the refusals, the editor and Site Health: whole where whole, else to one decimal, never rounded up, so a limit of 2,500,000 pixels is "2.5 megapixels", not "3" (D-2293).
- A limit of one megapixel is said as "1 megapixel", not "1 megapixels", in the refusals and Site Health, in English and French (D-2306).
- The builder shows a shopper's graphic from a WebP copy no more than 1,600 px on its longest side, saved beside the print file at upload, in the layer, on the 3D underside and in the editor; the full file is kept for print, and the copy is deleted with it (D-2297).
- A graphic saved again for print that comes to more than the shop's byte limit is refused, and uploads sent together can no longer keep more graphics than `graphic_site_count` (D-2298).
- The memory room for a graphic under GD is worked out for the same image editor that saves it (D-2291).
- An image editor that saves somewhere else than asked leaves no stray copy of a shopper's graphic (D-2299).
- A graphic is sent past any output buffer a host or a plugin opened, so it is never held whole in memory on its way out (D-2301).
- A deck's bleed and safe area are said in inches through the plugin's one inch, rounded, not cut down (D-2300).
- The upload benchmark under GD reads the cap that applies before each upload and makes its images outside PHP's memory, so it measures the upload, and its peaks are the memory PHP takes from the system; a rotated Display P3 photo is timed too (D-2303, D-2305).
- The state route's benchmark holds the deck step and the trucks step after it with a shopper's graphic placed, and the graphics' daily purge is benchmarked at 2,000 graphics due (D-2302, D-2304).
- At 400 % zoom, on a screen narrower than 320 px or lower than 20rem, the builder's stage and its bar scroll with the page, so a card in focus has the screen (D-2410).
- On a dark theme whose contrast colour is dark too, the builder's accent, on the chosen card, the current step, a pressed filter and the primary button, is the text's colour, so it reads on the page (D-2411).
- The graphic editor's refusal and its warning that an image is too low in resolution to print are in the text's colour, marked by a red stripe at their start, so they read on a dark theme (D-2412).
- My builds' compare keeps each row's name readable as it scrolls sideways on a classic theme's dark colours, where it was light words on white (D-2414).
- The Catalogue check, and any table that keeps a view, opens with a filter that was added but given no value, where it showed no table at all; a kept view that can't be read opens the table's own view (D-2415).
- A fixed set's row moved to the first or the last place by its arrow keeps focus on its other arrow, where focus fell to the page (D-2416).
- The import's progress screen asks again when the server answers with an error, where it reloaded onto the error page (D-2422).
- A row refused for repeating another's kept-apart value marks the field to change as invalid, with the reason, so a screen reader hears it there (D-2423).
- A moved row's new place is announced in the page's own digits (D-2424).
- In forced colours a part's rating star shows in the system's text colour, where it was gone (D-2417).
- While an answer is slow, the total dims to the muted text colour, which stays readable, where it faded to a contrast too low to read (D-2418).
- In a browser without `::details-content`, the filters' drawer keeps its handle at every width, so the filters can be opened (D-2420).
- The width guide's words keep their gap on the right side in a right-to-left language (D-2421).
- On a dark theme whose contrast colour is dark too, the words on the picture's and the bar's ground, the total and the side buttons among them, are the text's colour, so they read (D-2427).
- The graphic editor's file field reads on a classic theme's dark colours, and after a refused upload on a phone the Upload button is brought clear of the bar (D-2428).
- A pick paints sooner: a press's focus and its pick no longer restyle the whole list of cards, nor the card that settled at the last pick, so a pick's restyling takes less than half the time it did (#268, D-2471, D-2472).

### Security

- The editor's plain form, for a page with no script, is taken only from the shop's own pages, by the browser's `Sec-Fetch-Site`, `Origin` or `Referer`: a visitor's nonce is the same for every visitor, so another site's form could otherwise have placed an image on a shopper's deck (SEC-1, D-2270).
- A kit a visitor can't see (a draft, private, behind a password, or a product that is no kit) takes no graphic upload and no placement, as the builder's state answers it (SEC-6, D-2282).

## [1.8.0] - 2026-12-06

### Added

- The Build tab has a 3D view card: the Trick buttons with each trick under them, Zoom, Pan and each view button, each a switch on by default, then where the 3D view opens, which lists only the views left on, and See it at real size (L2-5, D-1904). A kit saved before 1.8.0 keeps every control, and a view that opens on a button turned off opens on the build (D-1951).
- A wheel product's Part specs has a Mixed pack card: "Wheels in this pack", up to four wheel products by WooCommerce's own product search, in order, and a "Mixed pack" tick, kept as `_cbuild_pack` (L2-3, D-1901).
- The specs sheet's `pack_wheels` column lists a pack's wheels by SKU, or `id:` and an ID, in the export and the import (D-1902).
- The Catalogue check lists, apart and not as a fix, a mixed pack that gives the 3D view no face for its wheels, as `pack_faces_fall_back` (D-1903).
- Site Health's background jobs test says when an update of the builder's data has failed twice or more, naming it and where its reasons are logged; it was tried each hour with nothing said (D-2035).
- The 3D view draws the hanger, the baseplate, the bolts and the bearings in the colours their photos show, each finish as raw, black or gold metal or as paint, and the bearings in each wheel's seats (L1-8, D-1860).
- The 3D view shows only the controls the kit leaves on: each trick, each view button, and Zoom in and Zoom out, with the hint naming only the moves left on. Turning and Reset view are always there (L1-7, D-1859).
- The 3D view pans where the kit's Pan switch is on: a right or a Shift drag, two fingers on a phone, or Shift and the arrow keys move the board, and Reset view brings it back (D-1859).
- A grip sheet sized in one attribute, such as `9 × 33 in`, `9x33"` or `9 by 33 in`, now gives both its width and its length where the attribute is mapped to the sheet's width or length: the smaller size is the width. A single size still feeds the one spec (O19, D-1952).
- In the 3D view, each wheel of a pack of four takes its own face: from the wheels listed in the pack, from four gallery photos where the pack is ticked as mixed, or from the pack's photo where it shows the four wheels in a square or a row (L3-5, D-1954).
- The 3D view's hanger, bolts' heads and bearings take the colour their parts' photos show: the server reads each featured photo and names its metal raw, black or gold, or keeps its colour. The baseplate is drawn as raw metal. The state route's scene carries each colour and its finish, and the bearings the build counts (L3-3, L3-4, D-1953).
- For developers: the state route's `view.three.controls`: the tricks and view buttons offered, and whether the view zooms and pans (D-1951).
- Trucks take a bushing colour, a spec of ten colours on Part specs and in the specs sheet's `bushing_colour` column, and the 3D view draws the bushings in it. Trucks with none keep the usual urethane colour (D-2011).
- Where a kit offers pan, the 3D view has Move left, Move right, Move up and Move down buttons, so the board moves without a drag or a key (D-2011).
- A press of See it at real size while the board is still being made says "Getting the board ready." (D-2011).
- For developers: `tools/handback.sh` runs, on a lane's own change, the checks CI's static, js and mutation jobs run: `composer check`, `npm run check`, the domain's coverage, Infection and StrykerJS on the changed lines, the i18n check with its translators gate, the budget and the focused tests. The gates hold its steps to CI's, so the two can't drift (W0-2, D-1832).

### Changed

- Each refusal on the import, Part specs and Spec tables now says what to do next: a fraction that divides by zero, a number below zero or too large, a file with no rows, a row with no id or SKU, a size or chart that is gone, and a wheel a pack can't list (UX-8, D-2024).
- "You have 100 saved builds, the most you can keep." and Board view's help, "To choose its trick buttons and where it opens, choose 3D view or Both under Board view, then save." (UX-7, D-2024).
- The Build tab names the block as the inserter does, the Skateboard builder block (UX-11, D-2024).
- Settings' refusals ask you to type a value, as every other field's do, and Spec tables' header action is Add a chart (UX-13, D-2024).
- How many wheels a pack lists is said as a count, so a language with other plural forms can say it (UX-6, D-2024).
- The French says one word for each thing: « boutique » for the shop, « ensemble » for a kit, « planchodrome » for a skatepark, « planche complète » for a complete, and « Faites glisser » for a drag. The i18n check refuses the others (UX-4, UX-5, D-2025).
- Lighthouse also runs on a page that opens on the 3D view, and the hidden Quick Look link carries an ID (D-2038).
- For developers: a part is said with its slot by `Words\LineWords::named()` alone, and a build's parts are joined by `Words\NameWords::parts()`, which the builder's description and the workshop's both say (COH-3, D-2050).
- For developers: an order item's role is asked of `Order\ItemRole`, which ten readers of an order each asked for themselves (COH-9, D-2052).
- For developers: `Adapter\WooKits::isPublic()` asks `publicOf()`, so what makes a kit public is said once (COH-10, D-2053).
- For developers: the owner's slot labels, preset names and texts are `Words\OwnerWords`, which the carts and the order read; `Front\StateAnswer\OwnerWords` is deprecated, asks it, and goes in 1.9.0 (COH-13, D-2055).
- For developers: a kit line's cart picture is put together by `Cart\LinePicture`, which reads the deck's photo once; `Cart\ThumbnailHooks` passes its filters on (COH-4, D-2054).
- For developers: a part's layer, "Not offered in the builder" box and rank are read from its meta by `Support\PartSettings`, which the Part specs panel and the builder's adapter both ask (COH-11, D-2056).
- For developers: what the kits' slots offer is `Port\KitOffers`, answered by `Adapter\WooKitOffers`; `Port\Kits` extends it and keeps every method 1.7.0 calls until 1.9.0, and the kit editor's preset and notes checks take the narrower port (COH-16, D-2051).
- For developers: what a check run found is said by `Admin\Check\RunResult`, which the Check tab's template asked of the lists itself; the dead 1.6.0 fallback for `$offered` is gone (COH-12, D-2057).
- The classes moved to `Words\` in 1.8.0 say `@since 1.8.0` and the 1.7.0 name each replaces (UPD-9, D-2022).
- `PhotoGrid` asks GD and Imagick each by its own name, and no library for a name it doesn't know (TEST-2, D-2022).
- The Store API's cart answer checks each build in the cart once, where it checked the whole cart again for each build's line (D-2012).
- The 3D view's part colours and wheel faces are read from the parts' photos when a product is saved, so a shopper's request reads what was kept. Every answer is kept 30 days (D-2012).
- A part photo whose file is missing or offloaded is noted once in the log and not looked for again within the hour (D-2012).
- A wheel pack's photo, drawn on its four wheels, is loaded once in the 3D view (D-2012).
- For developers: `Cart\HeldSentences::refusal()` decides what the Store API's check of a kit's line raises, as a `Cart\HeldRefusal`. `Service\PartPhotos` reads the parts' photos in the index job, and `Adapter\PhotoReading` is the one way a part's photo is read, kept and logged.
- The 3D view's trucks are drawn in detail from each truck's sizes: the baseplate, the kingpin with its bushings, washers and nut, the hanger's triangle with its pivot, and the axle with a washer and a nut at each end, in the truck's colour with a silver baseplate.
- For developers: `view.scene`'s wheels gain `faces`, the four faces of a wheel pack, each with its photo's address, its box in ten-thousandths of the photo's width and height and its tread's colour, and empty for wheels that are no pack. The new ports `Port\WheelPacks`, which wheels a pack lists, and `Port\WheelPackFaces`, the faces its photos give, have the adapters `Adapter\WooWheelPacks` and `Adapter\WpWheelPacks`.
- For developers: `view.scene` gains `trucks.finish`, `trucks.baseplate.color`, `bolts.color`, `bolts.finish` and `bearings`, and `trucks.color` is the hanger's colour from its photo. The new port `Port\PartColours` has the adapter `Adapter\WpPartColours`, and `Adapter\PhotoGrid` reads a photo into samples for it and for the wheels' faces.
- For developers: the update checks start from 1.7.0. `tests/Fixtures/previous-release/` is 1.7.0's, with its `src/Wiring/` beside its container, which `PreviousContainerTest` loads in a namespace of its own and `npm run upgrade` compares with the release it downloads (W0-1, D-1950).
- For developers: the integration suite runs in a new order each time, its seed printed to replay a run, and the tests that leaned on another's leftovers start from a clean site (L3-14, D-1960).
- For developers: tests now pin two rules the 1.6.0 audit proposed to share. Wheels sold with their bearings get no bearings recommended, not even the kit's default. A riser with no thickness is never offered, so the recommended riser and the card's size agree (D-1957).
- The Build tab's "The 3D view opens on" shows the place the builder opens on by the same rule as the builder, and the Trick buttons have one help with or without script (D-2011).
- For developers: the spec key `bushing_colour` (a choice, `Domain\Spec\BushingColour`), the specs sheet's `bushing_colour` column before `pack_wheels`, and `view.scene.trucks.bushings.color`. The new port `Port\BushingColours` has the adapter `Adapter\WooBushingColours`.
- Updates are supported from 1.0.0 and later releases. From the previous release an update needs no step; from an older one, deactivate the plugin before updating, then activate it again. Before each release, the update is tested from a set of releases chosen by risk: the two most recent, each whose schema changed, the last of each earlier major and 1.0.0 (D-2046).
- For developers: the builder's words have a namespace and a layer of their own. The classes of `Front\Words\`, with `Front\RangeWords` and `Front\Words::measure()` and `::span()` (now `Words\MeasureWords`), are under `Words\`, which deptrac lets every presentation layer read and lets read only the domain and the services (X-1, SPEC-12, D-2001).

### Deprecated

- For developers: 1.7.0's entry said 1.8.0 removes `Support\LayerMeta`, `Support\PartRank`, `Support\NotOffered` and `Support\StoredKit`. They stay, unchanged, until 1.9.0: 1.7.0's container can still build them while an update replaces the files, and the update checks ask it for every class it can (D-1631, D-1838).
- For developers: these stay until 1.9.0 too, each for 1.7.0's code, which a request begun before the update may still run (D-1838, D-1956, D-2015): `Admin\PartSpecsLayout` and `Admin\Form\Assets`; `Front\PageTitle::base()` and `::asking()`; `Front\StateAnswer::size()`, `::label()` and `::text()`; `Front\BuilderPage::sent()`; `Domain\Kit\BuildTerms`' `RATE`, `PROXY`, `RATE_DEFAULT`, `RATE_MIN`, `RATE_MAX`, `rateFrom()` and `headerFrom()`, which `Service\RouteTerms` now holds; `Service\Mismatch`'s `$item` and `Service\OrderedPick`'s `$slot` and `$item`, taken and not kept; the optional layer needs of `SpecImport::withLayers()`, `ImportPlan::withLayers()`, `LayerColumn` and `ComposedPictures::withLayers()`; and `Front\SignInReturn::field()`, no longer hooked.
- For developers: `Admin\Form\Field`'s list API, `rows()` with 1.6.0's parameters and its list methods, stays while a release a shop updates from draws its lists through it (D-1900).
- For developers: 1.7.0's names for the words' classes, `Front\Words\`, `Front\RangeWords` and `Front\Words::measure()` and `::span()`, each asking its moved class under `Words\`, until 1.9.0 (D-2001).

### Removed

- For developers: three members 1.7.0 kept only for 1.6.0's code, which 1.7.0's own code reaches none of (JS-4, D-2021): `Admin\Form\Field::ROWS_LIMIT` (read `Rows::LIMIT`), `Front\StateAnswer::sizeName()` (`StateAnswer\SizeWords::sizeName()`) and `Front\BuilderPage::requested()` (`RequestedBuild::link()`).
- For developers: what 1.7.0 kept only for 1.6.0's code, now that the previous release is 1.7.0 (L3-8, D-1956): `Port\Kits::decimals()` (D-1581); each service that checks fit now requires the shop's one engine, `Service\ShopFit` (D-1630); the string arrays kept beside the domain's enums: `ShelfAsk::SORTS`, `KitSettings::OPENS`, `KitLayout::SIDES`, `SIZES`, `SEARCHES` and `MOTIONS`, and `BuildTerms::ORDERS` (D-1632); `Shelf::named()`, `ReadyBuilds::affordable()`, `Admin\Form\Table::footnote()` and `close()`, `ThemeClasses::CLASS_BAR_PHOTO`, `Cart\ShowHooks::HANDLE`, `BuilderView::STEP_FORM` and `REVIEW_FORM`, `SavedBuildHooks::UNDO_MINUTES` and `KitEditor`'s document and problem constants, each now read from its own class (D-1610); `Order\EmailHooks`, 1.6.0's name for `Order\CustomerOrderHooks`, and `WorkshopWords::ticketSpecs()` (D-1613); the builder's, My builds' and the Build box's templates' defaults for 1.6.0's callers (D-1611). The constructor parameters 1.7.0 left optional for 1.6.0's constructions are required: `PrivacyHooks`' and `SavedBuildHooks`' erased builds, `SavedBuildHooks`' start address, `SavedBuilds`' kits, the renditions migrations' batches and `SpecImport`'s layer needs (D-1352).
- The specs index's `source` and `source_ref` columns, unused since 1.7.0: the update drops them and keeps every row (L3-6, D-1344, D-1955).

### Fixed

- The Build tab's help for Link to this build says that, with it off, the QR code opens the builder (F3, #213, D-1851).
- The Build tab's help for See it at real size names the code a computer shows, not only phones (#217, F7).
- On a desktop, the 3D view's canvas stays inside its own row in French and at a theme's larger text size, so See it at real size and the lines under the canvas take their presses. Where the view's rows need more than the screen's height, the picture scrolls.
- An ID sent with a leading zero, such as "007", or with more than 18 digits is no longer read as a product, an order or an image: the Mixed pack's wheels, the specs sheet's `pack_wheels` and `layer_image` cells, the Layer image field, a ready build's rider photo and the assembly ticket's orders each read it as every other ID is read (COH-5, D-2020).
- A pick whose slot key has a capital, a hyphen or more than 32 characters is sent with the build when it's added with the script, for the server to judge as it judges one sent without it (JS-2, D-2023).
- The 3D view reads the kept colours of its parts' photos, and a mixed pack's listed wheels, together, not a query for each (D-2038).
- A builder page whose build fails is worked out once a request, not again for its title, its share card and the builder each (D-2037).
- A trick pressed as the 3D view scrolls off the screen plays once the view is back on WebKit too, where Safari's smooth scroll could bring it back before the browser said it had left, and the trick landed unplayed (#238, D-2039).
- Uninstall removes every product meta key under the plugin's prefix, so a shop that rolls back a release and then uninstalls keeps none of the later release's meta, such as a wheel pack (D-2036).
- A filter chip is named with what its number counts, such as "Independent, 12 parts", where a screen reader heard "Independent, 12" (UX-9, D-2058).
- A width with no deck in stock is dimmed by the builder's muted colour, which keeps 4.5:1, where its fading left the text at 2.19:1 on Storefront (UX-3, D-2059).
- The Mixed pack's "Wheels in this pack" search, on a wheel product's Part specs tab, is named by its label for a screen reader, as the Build tab's searches are (UX-1, D-2059).
- The Mixed pack's wheels are put in order by keyboard: each has Move up and Move down, and a screen reader hears its new place, where only dragging their chips did it (UX-2, D-2059).
- The Catalogue check no longer says a part it has assumed a spec for is kept out: its kind is "Offered with a usual value assumed" (#242).
- The Catalogue check shows a part's name as the builder's cards do, with its curly apostrophe rather than `&#8217;` (#243).
- On a site with a persistent object cache, the 3D view's photos whose readings the cache no longer holds have their posts and meta read together, in two queries, not two a photo (D-2070).
- On a site with a persistent object cache, uninstall deletes the photo readings of the 3D view, each part's colour, each pack's split and each wheel's face, from the cache as well (D-2071).
- The domain's path-coverage run measures the domain alone from its start, and the photo readers find a photo's ground in one call a grid, so `composer test:coverage` takes about a minute and a half where it took nearly eight, and CI's static job ends inside its limit (D-2013).
- A trick pressed as a scroll takes the 3D view's board off the screen brings the board back into view and plays there, where it landed at once, unseen (#238, D-2009).
- A layer image over the pixel cap is no longer handed to the image editor for its renditions: none is made, and it is logged once (D-2012).
- A part photo whose file gives no size and that no library reads is logged as of no known size, not as unreadable (D-2012).
- See it at real size's QR code, and the page Quick Look's Share sends, open the build at the step the shopper is on until it is ready, and at its review once it is, so a phone no longer opens an unfinished build as an error (F1, #211).
- See it at real size never opens the board from before a pick: from a change in the 3D view until the board shown is made, the button says it is busy and a press opens nothing, and the model is made once the new part's pictures are in, so a pick costs one export (F2, #212).
- With a kit's Link to this build off, See it at real size's note, the QR dialog, its field and its code say the phone opens the builder, not this board, since the code then holds the builder page alone (F3, #213).
- Once a build is in the cart, Quick Look's banner no longer offers Add to cart for it again, so a second tap can't add a second build; it comes back when the build changes (F4, #214).
- See it at real size sits just under the 3D view's canvas, before its rows of buttons, so a phone shows it as the view opens instead of below the screen and the phone bar (F5, #215).
- On a desktop screen 720 px high, the 3D view's canvas no longer covers the lines and the button under it.
- In a right-to-left language the review's Link to this build field and the QR dialog's link field read left to right, so each shows the address from its start (F6, #216).
- The Cart block says a build the shop changed after it was carted as the classic cart does: the kit, Edit build or remove it, and each part that changed, in one notice, in place of WooCommerce's "Please remove it" for a part's line or the last of the builder's lines alone (F2, #240, D-2007).
- The My account sign-in form that Sign in to save this build opens holds one `redirect` field, WooCommerce's, in place of two (F6, #244, D-2007).
- The zip lifecycle test counts the scheduled actions of each of the plugin's queue groups, so an uninstall that leaves an upkeep job behind fails it (#234, D-1958).
- The verify self-test chooses free ports for its stand-in sites each run, so a self-test in another tree no longer answers where this run expects no site (#235, D-1959).
- The Catalogue check's "Packs with plain faces" asks the 3D view's own reading of each pack, so a pack with one listed wheel drafted, deleted or without a face, or ticked with fewer than four gallery photos, is listed, and one whose photo the 3D view splits is not (D-2010).
- The 3D view checks a pack's listed wheels when it reads them: a wheel drafted, made private or deleted since the pack was saved gives no face, and its photo is no longer sent in the state answer (D-2010).
- A pack's listed wheels are read in the stored shape, each once and four at most (D-2010).
- The specs import reads a page's packs and wheels together, and the Mixed pack card reads no more than eight of the wheels posted, so neither loads products one at a time (D-2010).
- "Wheels in this pack" takes its width from the admin stylesheet, not an inline style (D-2010).
- The Mixed pack's "Wheels in this pack" search, on a wheel product's Part specs tab, spans its card with its label above it, as the card's other fields do, where it was a narrow box that cut its wheels' names off with its label beside it (D-2065).
- On a phone, each wheel's Move up and Move down in the Mixed pack stay together on one line (D-2065).
- On a phone, a wheel with a long name in the Mixed pack's "Wheels in this pack" search wraps inside the box, where it ran past its right edge (D-2067).
- The Catalogue check's "Pack with plain faces" row names the kit and the slot that offer the pack, as the same pack's other rows do, where it left both empty (D-2066).
- A truck, bearing or bolt is drawn in the 3D view in a colour its photo has, its body's, not a mixture of its pieces: a gold hanger on a grey axle was drawn pink (D-2061).
- A truck or wheel sold in sizes, with its photo on the product and none on the size, is drawn in the 3D view in its photo's colour and with its face, as the product page shows it (D-2060).
- A part that no longer fits the rest of the build is named in the builder's error summary and in both carts, as a sold-out part is: "Trucks: Indy 139 does not fit the rest of the build." (#239, D-2006).
- In French, sold out is said one way, "en rupture de stock", and "Choose another part" one way, "Choisissez une autre pièce", across the builder, the carts and the admin (#241, D-2006).

### Security

- A failure on a shopper's request, in the state route or the builder's page, is logged by its class and code, never its message, which may quote an address. A shop manager still reads the message on the page (SEC-4, D-2030).
- A part's fields, layer, offer, rank and wheel pack are saved only by someone who may edit that product, not by any role that may edit products, so a role limited to its own products cannot change another author's part (D-2031).
- A page with a password is never where a builder's links point, even for a visitor who has typed it: the Build tab's page list and the state route share one rule, published, viewable by anyone and with no password (D-2032).
- A saved build named in the builder page's address is read as a UUID before it is looked up, so any other string asks the database nothing (D-2033).

## [1.7.0] - 2026-12-04

### Added

- Five custom properties a theme sets on `.cbuild`: `--cbuild-focus-ring`, the width of the focus ring's light band; `--cbuild-dim`, how faint what can't be used now is; `--cbuild-measure`, the widest the panel's words run on a desktop; and `--cbuild-gutter-start` and `--cbuild-gutter-end`, the full-width builder's gutters (the 1.6.0 audit's S6-8, S6-10 and S6-13, D-1291).
- `--cbuild-start-words` and `--cbuild-start-ink` are listed in HOOKS.md: the start button's script has set them since 1.3.0, and its TypeScript is now under the API's scan.
- The public API's `cbuild_import_expiry` scheduled action is listed in HOOKS.md, and `composer api:check` now holds it and the order item keys `_cbuild_line_assembly` and `_cbuild_line_build`, in a group of their own, `shown_order_item_keys` (D-1705).

### Changed

- For developers: the shopper's page's functions are split to one job each, each at a cognitive complexity of 15 or less (D-1475, D-1476): the 3D deck's face, the address read and written, the comparison's column and the board's top.
- The product page's follow-the-choice script reads jQuery from the window without a cast (the 1.6.0 audit's S5-3, D-1292).
- For developers: the shopper's page's views since the complexity gate have no escaped mutant. Tests now pin the chips' groups, a named part's reasons, a part's several reasons, a card thumbnail's size rounded up, the replacing add's fields, an empty Show more, and an address left whole with no width remembered. A width asked, the change panel and Show more are written so that no value goes unused.
- The 3D view reads the shop's maple and draws each part's picture on canvases made off the page with no element (`OffscreenCanvas`), so the builder's markup gate reads its entry as it reads the rest of the builder (the 1.6.0 audit's S5-5, D-1294).
- `Words::between()` writes every range the builder shows, "7″ to 7.75″", and a card's price change shares the total's "Same price" and "Included" (the 1.6.0 audit's S3-19 and S3-20, D-1295). The words are unchanged.
- For developers: the builder stylesheet's repeated blocks are written once, as Sass mixins: a tile's box, a thumbnail, the focus ring, the filters' pills, the bar's ground and clear space, and the 3D camera's rows. The built CSS is unchanged (D-1300).
- For developers: the builder's stylesheet names the small measures its pieces share, and each piece's own one-off values, as Sass variables. The built CSS is unchanged (D-1299).
- For developers: the builder's stylesheet is split into one partial per piece under `assets/src/builder/style/`, and `npm run check` refuses a stylesheet over 600 lines, as it does a TypeScript module. The built CSS is unchanged (D-1296).
- For developers: Stylelint refuses a property set twice in one block, a weaker selector placed after a stronger one, nesting deeper than three, and a selector heavier than six classes (D-1297).
- The Builder block's kit chooser searches the shop's kits alone, and its sidebar has a toggle to show the kit's name as the page's heading (the 1.6.0 audit's S5-12, D-1292).
- The kit settings document's schema is titled `cbuild_kit_settings`, and the state route's schema says `view.money.currency` is the answer's own `currency` (S5-14, S5-3, D-1292).
- The admin's forms tie each control to its note and its problem through one partial. A build's parts table, on the order and on the assembly ticket, is one partial, and so are the import's two lists of rows (the 1.6.0 audit's S6-5, D-1218).
- The admin's screens print their styles from stylesheets the CSS linter reads, through one helper, and each forced priority says why (the 1.6.0 audit's S3-23 and S6-28, the cohesion review's C-62, D-1313).
- The Build tab's and Settings' **Lead time** is labelled **Assembly time**, as the shopper reads it after "Assembly time:" (the 1.6.0 audit's S11-20).
- The cart's build service is split by job: one class judges a build, one puts its lines in the cart, and one holds the builds taken between the two. `BuildCart` stays as the hooks' one door (the cohesion review's C-63, D-1223).
- Each Build-tab card says its field labels and its title once, for the form with no script, the admin kit and a save's notices. Three notices now name their field as the card does: "With no range: the axle fits within", "For a wheel over the limit by up to" and "Fee ($)" (the cohesion review's C-88, D-1226).
- The Build tab's Rules, Guides, Switches, Picture, Layout and Fields are mutation tested, each with unit tests of its own (the 1.6.0 audit's S13-3, D-1172).
- The Build tab only draws: the save reads what the tab posted and what a refused save kept, and a class of its own gives a new kit's defaults (the cohesion review's C-91, D-1227).
- WooCommerce > Builder decides what a request leads to (the spec sheet, the address a form leads to, or the page) in a service, and its hook only sends it (the 1.6.0 audit's S3-9, D-1219).
- The admin kit's screens, Part specs and the cart read the build's script files through one reader, `BuiltScript`, and Part specs and the cart now load whatever their build lists as needed (the cohesion review's C-35, D-1236).
- The cart's prices for a build are worked out by a class of their own, in minor units (the 1.6.0 audit's S2-23, D-1212).
- The cart is reached one null-safe way, and every hook of the cart reads a line as a kit's, a part's or neither one way (the 1.6.0 audit's S4-3, D-1216).
- The Catalogue check's screen is split into its lists, rows, table, last run and offer, each a class of its own (M17's L2-21, D-1184).
- For developers: the admin's, the cart's and the order's functions read in named steps, each at a cognitive complexity of 15 or less, with nothing they do changed (D-1475): the order's reading (`OrderReading`), a kept import's state (`ImportState::fromArray()`), the shipping rates, the assembly tickets' page, an order put back in the cart, the workshop's ticket steps and view, a kit line's meta, the settings' save, the Build tab's slots and presets, the Layer image field, the admin kit's form, the Part specs panel, the presets document, a build's check and attach, a spec chart's form and a part's figures.
- `Order\EmailHooks` is renamed `Order\CustomerOrderHooks`, since it serves My account and the order-received page as well as the emails. The old name is an alias until the previous release is 1.7.0 (the cohesion review's C-98, D-1315).
- Site Health and the Catalogue check read the failed background work through one reader, `FailedWork` (the cohesion review's C-52, D-1235).
- The admin kit describes a list in three pieces of its own, what it holds, how it is edited and how its table draws it, and a field is one control (M17's L2-22, D-1183).
- The Catalogue check's findings are said by a class of their own (M17's L2-23, D-1191).
- `Admin\Form\Errors::isEmpty()`, which nothing called, is removed (D-1194).
- The Build tab's width guide and wheel guide are each drawn by a class of their own, `WidthGuideCard` and `WheelGuideCard`; the width guide is read once for both forms (the cohesion review's C-93, D-1233).
- A Part specs field takes its note as its help through the admin kit's `Admin\Form\FittedHelp::on()`, counted in characters with no need of mbstring, and `PartSpecs\NoteAsHelp` goes (the cohesion review's C-42).
- The Import tab's screen is split into its report, its tables and its cells, each a class of its own (M17's L2-23, D-1189).
- The Import tab words the rows that cannot be read once, through `ImportReport::worded()`, for the tab with no script and the kit's table alike, and names a row's part one way, through `ImportPlan::part()` (the cohesion review's C-53).
- A part's control IDs on Part specs come from its `Inputs`, which already hold their prefix, and `PartSpecs\Ids` goes (the cohesion review's C-38).
- The kit editor makes each of a kit's documents in a class of its own, and the shop's and a kit's assembly fields are read by one reader (the 1.6.0 audit's S2-1, S2-5, S2-6, S2-21 and S2-27, D-1174).
- The class that gives a kit's cart line its assembly entry and its Edit build link, and places both for each cart, is named `KitLineData`, for what it holds (the cohesion review's C-75).
- The admin kit's shared words, a row's menu and "And N more." among them, are translated in one class, `KitWords`, and a table says how many rows it left out by itself (the cohesion review's C-49 and C-50, D-1231).
- Money turns into whole minor units and back in one place, for a currency of any number of decimals (the 1.6.0 audit's S4-13, D-1211).
- The order's hooks are split by job: one class writes a build to the order's items, one shows its lines, and one refuses a kit added by hand. The assembly sentences and a part's "slot: name" are worded in one place for the carts and the order (the cohesion review's C-89, C-90 and C-76, D-1225).
- What an order keeps of a build is gathered by the order service, and the checkout's hook only reads the cart and writes the item (the 1.6.0 audit's S4-17, D-1215).
- A field's label on the Build tab takes its unit's sign from the same place as every spec field's, so a translation names each unit one way (the 1.6.0 audit's S3-30, D-1176).
- Where the Build tab's refusals are shown is `RefusalPlaces`' job and their words are `Refusals`', and each card names the field a notice of its section leads to (the cohesion review's C-92, D-1232).
- The Build tab's save words its three notices of its own (rows typed over the builder's width guide, a preset holding a part its slot no longer offers, and parts with no set size) where the tab's other refusals are worded, in `Refusals` (the cohesion review's C-95).
- Site Health and the Catalogue check read a size only the 3D view assumes, and count the parts findings are about, in one place on `CheckFinding` (the cohesion review's C-51).
- Each Builder tab's form is acted on by a class of its own, which answers with what the page draws, so the Catalogue check, Spec charts and Import screens only draw (the cohesion review's C-48, D-1228).
- The Build tab's documents and the plugin's settings read what a form sent through one reader, `SentFields`, which was the Build tab's `KitEditor\Typed` (the cohesion review's C-34, D-1238).
- WooCommerce > Settings > Builder and the Build tab's Assembly card describe each field once, for the page with no script and for the admin kit, and the returns notice shows its note on the page too (the 1.6.0 audit's S3-1, S6-6 and S3-26, D-1175).
- A refused term on WooCommerce > Settings > Builder names the field it is on as the save finds it, in place of the settings page mapping each code back to its field (the cohesion review's C-40).
- The settings page's three field names, `cbuild_mapping`, `cbuild_order` and `cbuild_terms`, are written once, as `Settings\Controls` constants, which the page, its templates, its admin kit form and its submission all read (the cohesion review's C-44).
- The shopper's session and customer are made in one place, for the prices by address and for the delivery line (the 1.6.0 audit's S4-11, D-1213).
- The carts' showing of a build is split by job: its assets, the Store API's fields, the classic cart's filters, a line's item data and the Edit build link (the 1.6.0 audit's S4-4, D-1217).
- `ShowHooks::SPACE` is removed; the name is `CartLineExtension::SPACE`. `ShowHooks::HANDLE` stays as a delegate to `CartAssets::HANDLE`, which the plugin uses, until 1.8.0 (S4-14, D-1217, D-1610).
- The Site Health Info tab's section is written from the shop's settings and the plugin's state in methods of their own (M17's L2-23, D-1188).
- The plugin's section on Site Health's Info tab is filled by `SiteInfo`, apart from the tests (the cohesion review's C-96, D-1234).
- The specs import is split by job: one class reads the sheet into rows, one says what each row would do, and `SpecImport` runs a confirmed import (the cohesion review's C-45, D-1224).
- The Catalogue check's sentences and the Import tab's cells name a spec, and show its value, from a key through `Labels::specNamed()` and `Labels::valueNamed()`, in place of looking the key up themselves (the cohesion review's C-56).
- A row of a specs import is read by a class of its own, and a failed batch is logged through the logger's error level (M17's L2-23, the 1.6.0 audit's S2-15, D-1192).
- The Spec tables screen is split into its list, words, refusal, rows and forms, each a class of its own (M17's L2-20, D-1185).
- A part's specs are checked in three steps of their own: the figures, the deck range and the chart it names (M17's L2-23, D-1187).
- The Build tab's switches are drawn from one ordered list in both forms, the 3D view's three among them, in place of special cases for the board's view and the trick buttons in each (the cohesion review's C-94).
- A DataViews table's mount is printed by `Mount`, as a form's is, with one shell for both; `Table` only describes the table (the cohesion review's C-46, D-1229).
- The duplication check reads the templates too, and each copy it still allows says why and which change removes it (D-1103, D-1171).
- The Settings tab's terms are described one to a method, in the order their cards hold them, and the cards alone say which card holds which term (the cohesion review's C-39, D-1312).
- Which specs the assembly ticket shows is chosen by `Order\TicketSpecs`. `WorkshopWords::ticketSpecs()` is deprecated and calls it, and the `cbuild_ticket_specs` filter is unchanged (the cohesion review's C-97, D-1314).
- A screen's table and a list's table say their title column and what a phone's width shows in one shape, from one place on the server (`TitleColumn`) and one in the admin's script (`form/title-column.ts`); a list's title is now `{ title }`, as a table's is (the cohesion review's C-47, D-1230).
- The admin kit's saved views and list columns are typed without `as unknown as` casts: a list's columns are described as fields of a row, and the saved views read core's preferences store as it is, saying so where it keeps no preference (D-1237).
- A chart's typed rows are read by a class of their own, apart from the editor that saves the chart (M17's L2-23, D-1186).
- The log port's `EMERGENCY`, `ALERT`, `CRITICAL`, `NOTICE` and `DEBUG` levels, which the plugin never logs at, are removed (D-1444).
- The spec index's `partsBetween()` and `partsWith()` queries and `MigrationState::pending()`, which nothing called, are removed. The members the previous release still calls are marked `@api` with the reason, and the abilities register under their `NAME` (D-1445).
- `KitDraft::refuses()`, `OrderReading::has()` and `PartRenditions::unrendered()`, which only tests called, are removed, and so is the order Build box's unused `CAPABILITY` constant (D-1446).
- The picture's internal renderer port and its composed renderer, which nothing called through, are removed (D-1447).
- `Domain\Picture\Layout`'s `assumed`, a copy of the board's that nothing read, is removed (D-1448).
- The update check also holds the constructors of the classes the previous release builds with `new`, so one that no longer takes the arguments that release passes fails before the release. The swapper, the change list and the hidden-parts group take 1.6.0's arguments again (D-1450).
- Without JavaScript, a step's two Apply buttons are named apart: Apply filters, under the chips, and Apply sort, beside Sort (the 1.6.0 audit's S11-13).
- `Front\Builder::steps()`, `Front\BuilderPage::account()`, `Front\PageHooks::elsewhere()`, `Front\ShareHooks::keptUncached()` and `::seoPlugin()` are private: only their own class calls them (C-57).
- What the plugin prints inline is built from TypeScript and CSS in `assets/src/inline/` (tools/inline-assets.cjs), so ESLint, tsc, Vitest, StrykerJS and Stylelint check it. The start button's script and rules come from there, as before on the page (the 1.6.0 audit's S3-10, L1-15).
- My builds with nothing saved links to the builder: the first kit a visitor may see, by menu order (the 1.6.0 audit's S11-21).
- "Build a complete with this deck" reads each kit once on a product's page, and a product no kit starts with asks for no kit's parts (the 1.6.0 audit's S12-7).
- The check-build and price-build abilities are counted for each signed-in user under the shop's Rate limit setting, apart from the state route's count for an address. Past it they answer `rest_too_many_requests` with a 429; a user who can manage WooCommerce is not counted (D-1101).
- The check-build and price-build abilities read picks as the state route does: a slot key the kit lacks is refused with `rest_invalid_param` and the route's sentence, not answered as `slot_unknown` in `refused`, and a key that isn't a slot key's shape is refused by the input schema (S3-5).
- `composer api:check` compares the public API with the last release's and fails on an item that is gone, unless it was deprecated first or `tools/api-removed.txt` lists it with its decision. It also holds the Catalogue check's codes (D-1112).
- For developers: the state route's arguments and refusals, which the build abilities share, are held by `Rest\BuildArguments`; the route's answers are unchanged (D-1127).
- For developers: what keeps a part's card and look also forgets them with the part's variations, and the plugin's uploads folders and plain text from WordPress's markup each have one helper (D-1125).
- For developers: `Options::cartItemFields()` is now `Cart\CartLineExtension::fields()` (C-110, D-1353).
- The share card and the order emails ask for a build's picture once a request, as every page does, and an email asks for none where there is nothing to draw (C-104, D-1353).
- For developers: the pictures' Site Health verdict is `Service\PictureHealth::of()`; `ComposedPictures::health()` answers with it (C-103, D-1353).
- For developers: a build's picks with their slots are `Domain\Kit\SlotPicks::asked()`, and the repositories' placeholder lists `Repository\Marks::of()` (C-112, D-1353).
- For developers: the kept part rows hook their own settle at shutdown, and WooCommerce's brands taxonomy is `Support\BrandTaxonomy::NAME` (C-68, D-1353).
- For developers: words are asked of `Front\StateAnswer\OwnerWords` and `SizeWords`; `StateAnswer`'s forwarders stay for 1.6.0's callers (C-72, D-1353).
- For developers: the integration suite's boot test no longer leaves the plugin's REST routes unregistered for a later test (#231, D-1353).
- For developers: `PartsTableTest` checks the kept rows' own shutdown hook (C-68, D-1353).
- For developers: lane 3's functions over a cognitive complexity of 15 are split into named steps, with no change in behaviour: `PartFactsRepository::replace()`, `Recommender::among()`, `DeckWidthRule::check()`, `SavedCheck::of()`, `ReservedSlotKeys::renamed()`, `BuildPackages::together()`, `TableSpecSource::read()`, `WooPartLooks::readPart()`, `Additions::of()`, `BuildState::walk()`, `WooShopFacts::of()`, `StepShelf::shelve()`, `StepShelf::of()`, `Resolution::of()`, `Specs::fromIndex()`, `Specs::fitted()`, `BuildValidator::validate()`, `WheelFace::samples()`, `Csv::parse()`, `BuildLines::room()`, `Products::variationNames()`, `WooKits::slotsOf()`, `WooSlotParts::of()`, `WooPartCards::read()`, `WooPartLayers::allNamed()`, `RequestUploads::csv()`, `DeckWidthRule::check()` again, its helpers reading their own values so it shares no clone with `BoltLengthRule` (D-1475).
- For developers: the container's lists moved to `src/Wiring/`, one class a concern, and are read once a request. A request whose schema is current builds no migration runner, a WP-CLI call builds `wp cbuild`'s commands only when it may name them, and the state route reads the kits when it is asked (S2-2, S2-17, S12-8, D-1113).
- For developers: the network file's and owed reindex's rules, and the privacy export's item, left the hook classes, and the options read past the cache drop it through one helper (D-1130).
- For developers: a part's card and its look are kept by one reader, `Adapter\KeptByStamp`, keyed by part and by price context in the object cache and in the parts table alike, and what a price depends on is the `PriceContext` port (D-1119).
- For developers: the build's state, the step's shelf, the migration runner and the reindex are each cut into methods of one phase, and the reindex and a part's save share one way to index parts (D-1118).
- For developers: `Service\ShopDecimals::of()` gives the shop's decimals, from the shop's money. Nothing in this release calls `Port\Kits::decimals()`, which asks it and stays `@api` for 1.6.0's code until 1.8.0 (D-1131, D-1352, D-1581).
- For developers: a step's page of options is sized and continued by `OptionPage`. `StateAnswer::SHOWN` is now `OptionPage::SHOWN` (D-1347).
- For developers: the composed pictures are drawn by `Adapter\PictureRaster`, and `Adapter\WpPictureFiles` keeps their folder (D-1132).
- For developers: a preset's tile picture, and whether it is drawn, are chosen by `PresetTile` (D-1348).
- The update check holds only the public methods the previous release calls from outside each class, not every public method it had, so a method a split left behind can go once no earlier release calls it. `php tools/upgrade/calls.php` rebuilds its list from a release's source with no site (the M17 review's C-57, D-1271).
- For developers: a release adds no constant and no static method to a class the previous release shipped. `PreviousMembersTest` checks this against the previous release's classes, which `tools/upgrade/calls.php` writes to `tests/Fixtures/previous-release/members.json` (D-1351).
- For developers: the names this release added move to new classes, `Support\StoredNames` (the picture failure and erased-builds options), `Rest\RestNamespace`, `Port\UuidPattern` and `Service\PictureHealth` (D-1351).
- For developers: the static methods this release added to the admin's classes move to new classes, each with one job: `Admin\UnitLabel::of()` (was `Labels::labelled()`), `Admin\SpecProblem::sentence()` (was `Sentences::specProblem()`), `Service\ThingsToFix::among()` (was `Health::toFix()`) and `Admin\BuildTab\AssemblyFields` (the Assembly card's field descriptions, `label()`, `note()` and `timeLabel()`). `SiteTime::day()` moves into `SpecTables\ChartList`, its one caller (D-1351).
- For developers: the domain's new static methods move to new classes, each with one job: `Domain\Pricing\PartCost::of()` (was `Pricer::cost()`), `Domain\Rule\BearingSlot::filled()` (was `BearingRule::fills()`) and `Domain\Saved\KeptBuild::read()` (was `SavedBuild::fromArray()`, with the kept time's format). `Pricer` and `BearingRule` keep every member 1.6.0 had (D-1351).
- For developers: `Support\Cast::id()` moves to `Support\PositiveId::of()`, a class of its own, and `PreviousMembersTest` lists no reach still to move (D-1351).
- For developers: `BuildLink::requested()` and `BuildLink::sent()` move to `Front\RequestedBuild::link()` and `::sent()`, and `Words::between()` to `Front\RangeWords::of()` (D-1351).
- For developers: `PreviousMembersTest` also reads a callback, `array( Name::class, 'method' )`, as the static call it makes later (D-1351).
- For developers: the order lines' keys move to `Order\LineKeys`, `OrderLines::kitOf()` to `Order\PartKitItem::of()` and `WorkshopView::label()` to `Order\OrderSlotLabel::of()` (D-1351).
- For developers: `Labels::specNamed()` and `::valueNamed()` move to `Admin\SpecByName::label()` and `::value()`, and `CheckFinding::parts()` to `Service\FindingParts::count()` (D-1351).
- For developers: the Build tab's cards' titles move to `Admin\BuildTab\CardTitles::of()`, the new control labels to `ControlLabels`, the notices' fields to `NoticeFields`, `Save::fromPost()` and `::kept()` to `PostedTab::read()` and `KeptRefusal::take()`, and the save's own notices to `SaveNotices`. `PreviousMembersTest` owes nothing (D-1351).
- For developers: a release adds no method that its code calls on an object of a class the previous release shipped. PHPStan's `PreviousMethodsRule` checks this against the previous release's classes, and it shares the boot-only list with `PreviousMembersTest` in `tests/Fixtures/previous-release/boot-only.json` (D-1352).
- For developers: `Fields::span()` and `::keyed()` move to `Domain\Kit\RowSpan::of()` and `KeyedFields::of()`, `Board::wheelSide()` to `Domain\Picture\WheelSide::of()`, and `SavedBuild::toArray()` to `KeptBuild::write()` (D-1352).
- For developers: `members.json` records public members alone, and the four reaches that exposed move: `Switches::on()` to `BuildTab\SwitchBox::value()`, `Sentences::ids()` to `Admin\IdList::of()`, `Field::ROWS` to `Form\RowsType::NAME` and `MyBuildsView::prime()` to `Front\BuildPartsMeta::prime()` (D-1352).
- For developers: `tools/upgrade/calls.php` reads a member named with a keyword, such as `print()` or `for()`, so `members.json` lists every public member 1.6.0 had (D-1352).
- For developers: `CheckFinding::isSceneOnly()` is now `Service\SceneOnly::is()` (D-1352).
- For developers: `npm run upgrade` measures which of the previous release's classes the admin, cron, WP-CLI, update, queue and REST requests load before the files are swapped. A class none of them loads, listed in `never-loaded.json`, may gain methods, and the run fails once a request loads it (D-1352).
- For developers: `OrderBuilds::sold()` is now `Service\SoldBuild::of()` (D-1352).
- For developers: `LayerCheck::needs()` is now `Service\LayerNeeds::of()`, which `SpecImport` takes as an optional last constructor argument (D-1352).
- For developers: `PartLayers::allNamed()` moves to a port of its own, `Port\NamedLayers`, which `WooPartLayers` implements and `SpecImport::withLayers()` takes as an optional third argument (D-1352).
- For developers: the erasure marks move to a port of their own, `Port\ErasureMarks`, and `SavedBuilds::erase()` and `erasedSince()` to `Service\ErasedBuilds::erase()` and `since()`. `PrivacyHooks` and `SavedBuildHooks` take it as an optional last constructor argument (D-1352).
- For developers: `Money::decimals()` is gone from the port; `Service\ShopDecimals::of()` reads the decimals from `Money::settings()` (D-1352).
- For developers: `RateLimit::waitFor()` is now `Service\UserRateLimit::wait()`, and the count by the minute is `Service\MinuteCount` (D-1352).
- For developers: `BuildState::isPublic()` is gone; `SavedBuilds` asks `Kits::isPublic()` through an optional last constructor argument (D-1352).
- For developers: `PictureFiles::failure()` and `failed()` move to a port of their own, `Port\PictureFailure`, given to `ComposedPictures::withLayers()` (D-1352).
- For developers: `Reindex::requestRenditionsAfter()` and `PartRenditions::unrenderedAfter()` are now `Service\RenditionBatch::after()`, which the renditions steps take as an optional closure; the drawn parts are `Service\DrawnParts::of()` (D-1352).
- For developers: `BuildLink::atStart()` is now `Front\BuildStart::is()` (D-1352).
- For developers: `MyBuildsView::start()` is now `Front\StartAddress::of()`, given to `SavedBuildHooks` as an optional last constructor argument (D-1352).
- For developers: the previous-methods rule holds every call; its list of calls still to move is gone (D-1352).
- For developers: the upgrade check notes a loaded class of the previous release that its fixture lacks, and no longer fails on it; a loaded never-loaded class still fails, and the run prints its loaded classes (D-1352).
- For developers: the REST namespace, `cbuild/v1`, is one constant, `Rest\RestNamespace::NAME`, which the state route reads (D-1351).
- For developers: what changed in a saved build since it was saved, and the build priced today, are worked out by `Service\SavedBuildCheck` (D-1133).
- For developers: the 3D scene is measured as a `Domain\Scene\SceneShape`, and `Front\SceneView\SceneContract` writes it in the route's shape; `view.scene` and `cbuild_scene`'s argument are unchanged (D-1123).
- Each of four rules is decided in one place: a product's ID, a deck width's name, a saved build's UUID and whether a product is a kit. An ID sent by Creative Search's ranking is read to 18 digits, as the plugin's other IDs are (D-1109).
- For developers: `npm run check` refuses a TypeScript module or class over 600 lines and a function over 60, as gate 27 refuses PHP (D-1117).
- For developers: a slot's size, as the address names it and a person reads it, is written by `SizeWords::measured()` alone (D-1342).
- A part's edit screen and the Catalogue check, which ask which slots take a part, read an attribute's values once a request, not once for each slot and call (D-1341).
- The specs index no longer keeps which source each value came from, which nothing read. Its two columns for it stay, unused, so a job the previous release started during the update still writes its rows, and 1.8.0 drops them. An update gives them an empty default and keeps every row (D-1344).
- For developers: `SpecIndex::rowsOf()` is removed. Read a part's specs with `specsOf()`, and where they came from with `SpecIndexer::resolve()` (D-1344).
- For developers: the specs import and the Part specs panel put a part's specs on it through one writer, `Support\SpecsMeta` (D-1114).
- For developers: the state route's answer is written by one class a part, in `Front\StateAnswer\`, and `StateAnswer` puts them together; the answer is unchanged (D-1115).
- For developers: whether a build is offered smart swaps, `cbuild_swaps` included, is decided by `Front\StateAnswer\SwapsOffer` (D-1134).
- For developers: My builds' forms are answered by `Front\SavedBuildForms`, Undo's rules are kept by `Service\UndoStore` behind a `Port\ShopperSession`, and a saved build reads and writes itself as an array (`SavedBuild::toArray()` and `fromArray()`); `SavedBuildHooks` only registers hooks (D-1128).
- For developers: `npm run upgrade` places a build through the old release's own cart and checkout, and checks that the update reads it as one build with each line in place (S14-8, D-1350).
- For developers: the `WheelFaces` port answers why a wheel's photo gives no face, so the Catalogue check can say it; the 3D view is unchanged (D-1124).
- For developers: `Adapter\WooKits` answers the `Kits` port, and reading kits, finding a slot's products, keeping the parts' rows and reading the shop's facts are each a class of their own (D-1116).
- For developers: `composer analyse` and `npm run check` refuse a function whose cognitive complexity is over the limit, through `tomasvotruba/cognitive-complexity` in PHPStan and `eslint-plugin-sonarjs`'s `sonarjs/cognitive-complexity` rule. The limit is 15, SonarSource's default; until milestone 17's refactors land it stands at the worst score measured, and only comes down (D-1475, D-1476).
- The admin's scripts keep their own types to themselves where nothing else reads them (M17's cohesion review, C-102a).
- The admin kit's four modals draw their Cancel and answer buttons through one helper, and the Part specs form names its panel through the constant the panel's loader exports (M17's cohesion review, C-101).
- The Build tab's links, the Part specs links and the kit's reach open a product tab and reach a control through one module (M17's cohesion review, C-100).
- The admin kit reads the descriptions the server printed in one module, the list modal holds its own range check, and the Build tab's slot headings have a module apart from moving rows (M17's cohesion review, C-102).
- A form, a table and the list of charts stand in front of the server's markup through one helper (M17's cohesion review, C-99).
- For developers: which ready builds a budget keeps is worked out by `Domain\Guide\Budget`, not `ReadyBuilds` (C-113, D-1442).
- For developers: a size's name, `8.25in` or `54mm`, is written and read by `Domain\Measure\SizeName`, not the shelf (C-111, D-1441).
- Each of the domain's shared rules has one home: the bolt a riser needs, the sizes a ready build decides, a picture's fit in its box, a post's ID and a slot's key (the 1.7.0 release audit's SPEC-4, SPEC-5, SPEC-6, COH-3, COH-8 and COH-10, D-1730, D-1734, D-1739).
- The plugin's own code calls each word's piece, writes the REST namespace once and asks one class whether a product is a kit (DIFF-4, DIFF-5, COH-1, COH-2, D-1731 to D-1733).
- Order again's rule is a service, a refused build's part is named the same way on every route, My builds' view is a class of its own, and a build line's words sit with the builder's other words (COH-4 to COH-7, D-1735 to D-1738).
- The builder's words read nothing of the admin's, and the architecture check holds it (SPEC-12, D-1743).
- Site Health's composed pictures test, `cbuild_pictures`, is asynchronous: it reads every drawn part, so the page asks for it at `cbuild/v1/site-health/composed-pictures` once it has drawn, and no longer waits for it. Its ID is the same (D-1775).
- The pictures test, the import's plan and the reindex's renditions read each part's slots from one read of the products, not one a part, and the renditions' update step lists the drawn parts' IDs without loading them, so each run loads only the 200 it queues (D-1774).
- A product's page tries only each kit's first slot when it chooses the kit of "Build a complete with this deck", and asks which kits are public in one read, so more kits or slots no longer cost it a query each (D-1776).
- Editing or deleting a brand's or an attribute's term no longer deletes every row of the parts table with its look and card. The rows are aged, so each is read again before it is used, and the new job `cbuild_refill_parts` reads them again in the background, 200 parts a run, so the next visitors do not pay for the whole catalogue (D-1773).
- The new daily job `cbuild_purge_parts` deletes the parts table's rows no request has read for a day, such as those of prices no visitor is shown any more (D-1773). Both jobs are in the `creative-skateboard-builder-upkeep` group.
- The job that draws a build's pictures no longer lists and measures the whole pictures folder before each drawing. The folder's size is counted by each prune and each picture drawn, in the new option `cbuild_picture_bytes`, and the job prunes first only when the folder is at its 200 MB cap; the daily prune still deletes pictures unshown for 30 days (D-1777).
- Dashboard > Updates > Check again forgets the manifest through the source the updater holds, and the update requests' user agent is written once, as `Updates\ReleaseAgent::NAME`. A checksum mismatch now says "Check for updates again, then update." (D-1760).
- With the 3D view on and wheels picked, an answer reads the wheels' face from what was kept for their photo in the hour, one query on a site with no object cache where it was three. A photo written over in place is read again at once; one edited in the Media Library within the hour (D-1778).
- The state route's benchmark measures the wheels step with the 3D view on and wheels with a photo, and prints the first request after two idle hours, when every row of the parts table has aged (D-1778).
- Each problem with a build says what to do: "Choose a part.", "Choose another part.", or for a part that does not fit, "Choose another part, or change the parts it does not fit." (D-1793).
- The block template a kit's page takes is named "Builder kit" in the Site Editor, the product type's name, where it was "Skateboard kit" (D-1799).
- The guided start's builds are named "Suggested build", in English and French, apart from the presets, which stay ready builds (D-1792).
- The Spec tables list is drawn as every other list in the admin: each maker's name opens its chart, "Parts using it" is headed "Parts", and the list can be searched by maker and keeps the view each user chose. Read on still sorts by the day, while it shows the day as the site writes dates. Delete still asks first, saying how many parts lose the chart's figures. A list with no chart says what a chart is for and offers Add a chart, which opens the same window as the header's button (D-1826).
- The review's "Sign in to save this build" goes to the shop's My account page, where WooCommerce signs its customers in, and signing in there brings the shopper back to the same build. A shop with no My account page still signs in through WordPress's own form (D-1702, D-1825).
- For developers: `composer gates` refuses a test quarantined for an issue that is no longer open, asking GitHub through `gh`; offline it says so and passes, and in CI it fails (gate 32, the 1.6.0 audit's S9-6, D-1253).
- For developers: `composer gates` refuses a line number in SECURITY.md, and a file, class method or function it cites that is no longer there (gate 31, the 1.6.0 audit's S14-3, D-1252).
- A specs import that waits to be confirmed, with the ID of the user who sent its file, is now deleted an hour after the file was read by a job of its own, `cbuild_import_expiry`, not only when something next reads it (the 1.6.0 audit's S9-4, D-1584).
- Every builder string with a placeholder now tells translators what fills it, and a spec beside its value in the Build box is a string of its own to translate (the 1.6.0 audit's S10-3, D-1580).
- The uninstall's removal of the erased times is `Install\ErasedTimes::delete()`, and the renditions step's run size `Install\Migrations\RenditionsRunSize::PARTS`, not new members of classes 1.6.0 shipped. A unit test refuses a new public constant or static method on such a class that only its own class reaches (the second pass's CORE-8, D-1612).

### Deprecated

- `Admin\Form\Assets`. The admin kit's loader is `Admin\Form\KitAssets`, and the old class passes each call on to it until the previous release is 1.7.0 (the cohesion review's C-61, D-1317).
- `Admin\PartSpecsLayout` and its constants. The Part specs panel's styles are a stylesheet, and its pairs are `SpecsForm::PAIRS`. The class stays for the update from 1.6.0 (the cohesion review's C-37, D-1316).
- For developers: four Support classes that read a product's stored settings are deprecated, and 1.8.0 removes them. `Support\LayerMeta` reads through `Adapter\PartMeta` and `Domain\Picture\DrawnLayer`, `Support\PartRank` through `Adapter\PartMeta` and `Domain\Kit\RankText`, `Support\NotOffered` through `Adapter\PartMeta` and `Domain\Kit\KeptOut`, and `Support\StoredKit` through `Adapter\KitDocuments` and `Domain\Kit\StoredDocument` (the 1.6.0 audit's S2-18, D-1631).

### Removed

- `CheckScreen::kinds()`, `SpecTablesScreen::charts()` and `::adding()`, `BuildCart::charged()` and `KitEditor::keyFrom()`, kept for the previous release's container and called by tests alone since it pins only the calls 1.6.0 makes from outside a class (C-57). Their homes are `Check\FindingsTable`, `SpecTables\ChartList`, `SpecTables\ChartForms`, `CartPricing` and `KitEditor\SlotsDocument`. `ImportScreen::steps()` is private.
- The bar's hidden link to the picture and its photo, with the `cbuild-bar__photo` class, and the link's `cbuild-bar__picture` class with its `--top` and `--turning` modifiers: the stage stays in view at every width, so no width showed them (S6-3, D-1141).
- `Front\BuildLink::leave()` and `::replacing()`, which nothing in the plugin called since 1.6.0 (C-57).
- For developers: `Support\Options::cssClasses()`, unused since 1.6.0 moved the list to `Support\ThemeClasses::all()` (D-1129).
- For developers: `KitProduct::setDocument()`, which nothing called. Write a kit's document with `StoredKit::write()` (D-1345).
- For developers: `PartRanks::ranks()`, which nothing called. Ask `PartRanks::of()` with the parts the kits read (D-1346).

### Fixed

- At a width between 63.99rem and 64rem, or 47.99rem and 48rem, the builder now takes one layout or the other, not parts of neither: its stylesheet asks for widths only at named breakpoints, in range syntax (D-1298).
- Tests: every browser test that adds a build and reads the cart waits for the add's own answer through one helper, then reads the cart once, so neither load nor a slow read can fail it (#224, #225).
- Tests: the 3D view's fallback tests wait for the cart's own answer to the add, not a fixed five seconds, so a busy machine can't fail them (#224).
- Where the builder holds the page's h1, the product's name is its first heading: the board's title, "Your board", names the board's region and is no longer a heading before it (the 1.6.0 audit's S9-12, D-1290).
- The builder's two-sentence messages, an empty search's and the status line's, are joined by a translatable pattern, so a language that writes no space between sentences can leave it out (the 1.6.0 audit's S3-18, D-1293).
- Right to left, a full-width builder keeps a theme's left and right padding on their own sides, where the two differ (the 1.6.0 audit's S10-11, D-1291).
- The size chips' focus ring has the same light band as every other control's (S6-10), and the 3D view's AR controls are as large as `--cbuild-target` sets (S6-13).
- On a shop whose prices WooCommerce writes another way than its settings say, such as one that trims zeros, the total changes at once, rather than counting in one shape and landing in another (S5-13, D-1292).
- A second Copy link, in the review or the QR dialog, and the camera declined a second time, are said again (S9-11).
- Where setting up an AR session fails before it starts, the session ends and the view says it failed, rather than staying open with nothing to end it (S5-11).
- The line that says a build is in the cart keeps its place on the review until the add answers, so a slow answer no longer pushes the theme's footer down (#228).
- `wp cbuild specs import` says each count in a sentence of its own, singular or plural as the count needs (the 1.6.0 audit's S3-25, D-1220).
- Order again's notice names the build it could not put back and the part that stopped it, as the cart does (the 1.6.0 audit's S11-19, D-1222).
- The note under **Who chooses assembly** names both choices by their labels: "Always assembled adds the fee to every build. Never assembled leaves out assembly, its fee, the assembly time and the returns notice." Read alone, its second sentence had said the opposite (the 1.6.0 audit's S11-5).
- With the builder's rows ticked, a width guide whose translated shoe size has a space at either end is no longer read as rows typed over (D-1172).
- A request's yes for assembly is read in any case and with spaces around, as the plugin reads a yes elsewhere (S2-23, D-1212).
- The Catalogue check reads each slot's parts once a run, not three times (the 1.6.0 audit's S2-20, D-1190).
- The Catalogue check offers up to 100 parts picked in a few queries, not one a part, and takes no part ID with anything after its last digit (the 1.6.0 audit's S14-5 and S2-14, D-1184).
- A part of a build that a coupon leaves out, through another plugin's filter or through a parent category of the kit's, no longer keeps the coupon's discount (the 1.6.0 audit's S4-2, D-1165).
- Each finding of the Catalogue check ends with what fixes it (the 1.6.0 audit's S11-9, D-1191).
- A build in the cart that a change in the shop stops says "Use Edit build to change it, or remove it to check out", and names each part that changed, such as "Wheels: Bones 54 mm is sold out.", in place of telling the shopper to remove the build and build it again (the 1.6.0 audit's S11-7).
- A specs sheet that gives many parts a new layer image by its file name is shown in a fraction of the time: the names are looked up together and the kits read once, not once a row; a sheet matched by SKU finds its products a few dozen a query (the 1.6.0 audit's S2-4 and S4-16, D-1178, D-1179).
- A part on an order is named with its slot even where the item it names as its kit has gone, as the coupon finds its kit (the 1.6.0 audit's S4-18, D-1214).
- Tests: the dimmed width's test reads the width as fr-ca writes it, and the sideways phone's 3D test finds the board at the heading's inline end in right-to-left too (D-1301's two tests).
- Tests: the browser tests' own reads of the site find `localhost` as the browser does, without the system's resolver, which on a loaded Mac took 5 s to answer it (#226, D-1600).
- On a kit's Build tab, a preset's Choose opens one media modal, not two stacked, and closing it returns focus once (the 1.6.0 audit's S6-2).
- In a list of the admin whose rows are moved by arrows, such as the Build tab's layers, each arrow names its row, "Move up Wheels", so a screen reader tells them apart (the 1.6.0 audit's S9-7, D-1169).
- An order names a part's line with the same slot label as the build's description, in the language the order is shown in: a French email no longer reads "Plateau" in one place and "Deck" in the other (the 1.6.0 audit's S4-1).
- An order placed in one language shows its kit's Assembly and Build in the language the order screen is read in. The two lines are stored under the keys `_cbuild_line_assembly` and `_cbuild_line_build`; orders placed before keep theirs and still read (the 1.6.0 audit's S10-5, D-1177).
- A kit setting out of range names its own field's limit: a slot's units, the kit's slots or its presets, not every limit there is (the 1.6.0 audit's S11-2, D-1193).
- The Build tab's notice for a preset whose part its slot no longer offers says what happens: the preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it (the 1.6.0 audit's S11-1).
- The Build tab's notice for a preset whose parts don't fit names the rule as the Rules card does, such as "The rule "Wheels clear the trucks" does not let them go together.", not "Rule R3" (the 1.6.0 audit's S11-3, D-1166).
- What a part is part of, and a kit's assembly with its Edit build link, are each one pattern a translator can order (the 1.6.0 audit's S4-15, D-1217).
- A spec's refused value is said in one sentence on the import, in WP-CLI, on Part specs and on Spec tables. A set size of 0 in a CSV is refused as "must be more than 0", not "not a value this column takes", and a number too large is named on every surface (the 1.6.0 audit's S3-6, D-1167).
- The list of charts reads the charts once, not twice (the 1.6.0 audit's S3-28, D-1185).
- A chart's limits are said from the constants that hold them, in every language (the 1.6.0 audit's S3-26, D-1185).
- With no script, the list of charts says the day a size was read in the site's date format (the 1.6.0 audit's S6-24, D-1185).
- Add a chart scrolls the maker's name into view once it is focused (the 1.6.0 audit's S9-13, D-1185).
- Tests: the board's turn-over tests wait for the builder to be ready and for the ready build's own answer before they look for the review, so a slow answer under load cannot fail them (#227).
- The Catalogue check, Site Health and `wp cbuild check` count the same things to fix: background work that failed counts in Site Health too, and `wp cbuild check` no longer exits 1 on a part the shop keeps out of the builder, which it still lists (the 1.6.0 audit's S3-4, D-1168).
- A measure typed with the unit's sign the admin shows after its field, such as "8,25 po" in French, is read as that unit in the Build tab, a part's specs and a maker's chart, where it was refused (the 1.6.0 audit's S10-9, D-1321).
- In See it at real size on Android, the focus moves into the overlay on its first line when the session starts, and a screen reader reads "Point your phone at the floor." once the overlay shows (S9-8, D-1137).
- Where a kit offers no build link, See it at real size's Share, Quick Look's page and the desktop's QR code open the builder page on a shop with plain permalinks, not the front page. The state's review carries the page's address as the server writes it (S5-6, D-1136).
- The bar no longer draws a board of its own that no width showed, so each page and state answer carries one set of layer images, not two (S6-3, D-1139).
- My builds' compare says how many builds it compares at once from the number it holds, worded through the count, so a language with more than one plural form can word it for each (the 1.6.0 audit's S6-26).
- My builds' compare says "This build cannot be priced at the moment." for a build the shop's currency settings can't price, not that the shop no longer sells the kit (S3-12, D-1138).
- A step that has nothing fitting the parts before it says the way on: "Change an earlier pick to see more." (the 1.6.0 audit's S11-12).
- The review shows the kit's returns notice only for a build the shop will assemble: the shopper chose assembly, or the kit always assembles. A shopper who left assembly off no longer sees it (D-1288).
- A page with a build in its address says `noindex` with a clean canonical under Rank Math, SEOPress and All in One SEO, through each plugin's own robots and canonical filters. Rank Math and All in One SEO take WordPress's robots away, so every build link was indexable there (S10-2, D-1135).
- **Show 14 more** is worded through the count, so a language with more than one plural form can word it for each (the 1.6.0 audit's S14-4).
- A saved build's changed part that has no name is said in a sentence of its own, such as "Wheels: the part chosen is no longer in the shop.", not with "a part" put in the named sentence, which French could not agree (the 1.6.0 audit's S11-10).
- A published kit whose settings don't read, after a rollback or a hand edit, says "This builder isn't available right now" under the kit's name as the page's h1, and tells a shop manager why. Its page was blank, with no title (S12-1). A builder that fails where it holds the page's h1 keeps the h1 too.
- A bearings step whose parts come in more than one bore heads its size chips "Bore" and names each bore in the unit pattern, as the other steps do, not with the spec's key; a grip step's are headed "Width" (S3-2).
- Erase Personal Data now stops Undo under My builds bringing back a build the customer deleted just before the erasure. The eraser notes the time as the user option `{prefix}cbuild_erased`, which uninstall removes (S9-1).
- The privacy notes say a deleted build kept for Undo can stay in a signed-in customer's session for 7 days, renewed while they visit, not 48 hours, and that it can't be brought back after its 15 minutes (S9-1, S14-12).
- Export Personal Data gives each saved build's prices as they were when it was saved, each part's and the total, in the currency it was saved in, and the privacy policy text says the builds keep them (S9-2).
- A step's cards and filter chips are ordered by their names with accents set aside, so "Élan" comes before "Zero" (D-1122).
- A scheduled sale that changes many products no longer reads one post a product to forget what the builder keeps of them: their posts are read in one query (S12-12).
- An update from 1.6.0 no longer stops with an error when a guided start runs during it: guided builds keep the constructor 1.6.0 calls (D-1343).
- The state route's "Too many requests" refusal is worded in the language the page asked for, as its other answers are (S10-4).
- A migration that fails logs its exception's class and code, not its message, which could quote what it was given. Every log line the integration suite writes is now checked for an email or IP address (D-1111).
- A shop updated from before 1.0.0 no longer logs database errors from the builder while its update finishes in the background (D-1126).
- Site Health says when the last composed picture could not be drawn (the option `cbuild_picture_failed`), and that the logs have the reason, until a picture is drawn. Before, a host with an image library and a writable folder was told all was well (D-1108).
- An update from 1.6.0 no longer fails a composed picture job that was still running in the background. The job stopped on a stored setting's name that 1.6.0's code lacked (D-1351).
- Save build refuses a kit that isn't public (a draft, private or password-protected kit), with the notice a build that isn't ready gets, so a signed-in customer can't learn its slots or assembly fee by saving it. Builds saved while the kit was public stay under My builds (S7-1).
- The update step that queues the jobs making resized copies of each drawn part's layer image reads 200 parts a run and keeps its place, so a shop with thousands of drawn parts updates in runs that each end well inside a request, and a run cut short starts again where it stopped (S14-2).
- The state route answers a failure it did not expect with `cbuild_unavailable`, in the shopper's language, and logs it once an hour for each kit, where it was a bare error with no log line (D-1120).
- A saved build reopened with one pair of trucks, or one pack of bearings, left keeps that part. The check counted the slot's units, where the cart counts the packs a build takes, so it called the part sold out and changed it. The guided start's width counts decks the same way (S1-1).
- A step narrowed by an attribute reads the values it asks for once, not once for each variation, so a product with many variations costs the state route no more queries than one with two (S12-4).
- A product past a slot's 2,000-part cap is in no slot, as no step offers it: it gets no Start button, no renditions and no place in the part's slot list (S4-5).
- A rider build's tile asks for its picture as a page does: not on a host that can't draw pictures, and once a request however many tiles show the same build (S2-3).
- A copy kept for Undo whose time does not read is taken out of the session, and a view of My builds with nothing kept for Undo no longer writes the session (D-1128).
- Deleting the plugin on PHP 7.4 no longer stops with a fatal error when a user has block editor preferences saved: the uninstall takes the builder's saved views out of them there too (S13-1).
- CI checks that `src/Support/ThemeClasses.php` and `src/Install/NetworkFile.php`, which the uninstall loads, parse on PHP 7.4 (S13-5).
- On WooCommerce 11.2, a step's variations no longer cost a term query each as they load: their parents' attribute terms are read once (D-1110).
- The picture and the 3D view place the wheels across the deck by one rule, so a wheel wider than its axle no longer crosses the centre line in the picture alone (D-1121).
- For developers: `composer analyse` and Infection no longer stop with "DCD cache file not found" after a mutant's analysis; the dead-code detector keeps its usages in PHPStan's result cache (D-1443).
- My builds' Compare form and the builder's forms keep a page's own query the same way, through `FormFields::form()`: a fragment in the page's address no longer ends up in a field, and a list in its query is left out rather than sent empty (the 1.6.0 audit's S3-16, D-1707).
- Adding a build the cart refuses now names the part that stops it, through the Store API and the form, as the cart's own check did (COH-5, D-1736).
- A saved build whose deck has no layer image no longer gets a composed picture of its trucks and wheels on white: as on the builder's stage, nothing is drawn until the deck is, and My builds shows its placeholder (D-1763).
- A My builds Delete the database refuses is now written to WooCommerce's log by the build's UUID, as a refused save or rename is (D-1765).
- Erase Personal Data reports a saved build the customer just deleted as kept, with a note, while its copy for Undo stays in their shop session. It still can't be brought back (D-1769).
- Export Personal Data shows a saved build's prices in the decimals they were saved in, so a build saved in a currency of no decimals is not shown at a hundredth of its price. A build saved from 1.7.0 keeps its decimals with its prices; one saved before is read as before (D-1771).
- A waiting import's clear is queued again after a deactivation and by the update from 1.6.0, so the ID of the user who sent the file is gone at its hour, as PRIVACY.md says. The update's step is `upkeep_1` (D-1768).
- The clear, `cbuild_import_expiry`, goes in an Action Scheduler group of its own, `creative-skateboard-builder-upkeep`, so rolling back to 1.6.0 within its hour no longer shows a failed background job in Site Health. Uninstall deletes that group too (D-1767).
- While the state route fails in a way it did not expect, it marks the failure once an hour by its kind, not once for each kit ID a request names, so the options table no longer gains a row for each ID asked (D-1766).
- On a builder page a cache kept from 1.6.0, AR's Share and the QR code send the builder page's address again where the kit offers no build link, not an empty one (D-1764).
- On a network, deleting a site deletes its customers' erasure times too, through the must-use file, which a network admin's next visit to wp-admin rewrites (D-1770).
- During an update from 1.6.0, the Catalogue check no longer shows an empty notice or a bare count for "Offer in the builder again", and the Spec tables list shows each chart's Read on date with no warning. The update check now holds each template's variables to the types and array keys 1.6.0 passes (D-1762).
- Editing a blog category, a tag or a menu no longer marks the Catalogue check out of date. Only a product category, a brand or an attribute's term does (D-1772).
- English strings write one apostrophe, the straight one, and name the Media Library as WordPress does; the i18n check refuses the others (D-1791).
- Settings refuses a long assembly time by its field's name, "The assembly time is too long.", where it still said the lead time (D-1797).
- In French the shop is « la boutique » in every string, where 24 said « le magasin », and the block editor's Kit help no longer capitalizes « ensemble » (D-1790).
- The admin's limits, such as the most slots, presets, rows or characters a field takes, are said through plural forms, so a language with several of them can say each (D-1798).
- The order emails say the assembly time after its label, "Assembly time: 2 business days", as the review does, where they printed the time alone (D-1804).
- In forced colours View in 3D, pressed, has a Highlight border as the board's sides do, and a trick button disabled while a trick plays is in the system's grey (D-1802).
- The builder's error summary and the Catalogue check's lists are headed by h2s, so no page's headings skip a level (D-1803).
- The order-again notice, the Store API's refusal, My builds' Undo notice and four admin and CLI messages join their sentences through the translatable pattern, not a space written in PHP (D-1794).
- My builds' failure notices say what happened to the build and to try again in a moment, without "please" (D-1795).
- The suggested privacy policy text says that a deleted build stays in the session for Undo, for how long, and that an erasure's time is kept with the account (D-1796).
- Each width guide row's Remove button is named by one translatable pattern with the row's name, as its arrows are (D-1800).
- In a right-to-left page the old and the new step panel slide the same way as a step crosses over, through the new `--cbuild-panel-away` custom property, which the builder works out from `--cbuild-panel-shift` (D-1801).
- On a phone the Build tab's slot cards keep a gap between a slot's name and its count, the count going under the name where the line has no room (D-1805).
- On a phone the parts that do not fit and See why are 44 pixel targets, and the test that holds the phone's targets opens the error summary, the parts that do not fit and a search with See why (D-1806).
- In the admin, a name holding `$&`, `$'` or `$$` is read as typed: a row's menu and its button, a slot's count, a removed row's sentence and a range's two ends no longer show the server's `%s` in its place (the 1.6.0 audit's S6-7).
- In French, « Vous ne connaissez pas votre largeur ? » has the no-break space before its question mark that the other questions have, four sentences use the curly apostrophe, and the translation's header names this release and the repository's issues for reporting a slip (the 1.6.0 audit's S10-6, S10-7 and S10-8).
- The admin's **Undo**, shown when a row is removed, stands next to the admin menu when the menu is folded, as it does when the menu is open (the 1.6.0 audit's S6-14).
- A sold-out size now shows the not-allowed cursor when the pointer is over it. The chip's own pointer cursor had covered it.

- Tests: the reduced-motion outline test records the outline when it is set, instead of polling for a mark that shows for 450 ms. A slow answer on the oldest versions let the mark fall between two polls (#230).
- A part's ID sent to the cart with a trailing newline is no longer read as that part (D-1583).
- On the settings' Attribute mapping, each line's Attribute field is described by the mapping's help, and by its whole-mapping problem when a save is refused, so a screen reader reads them from the field (D-1637).
- The admin's and Site Health's two-sentence notes, and the Build tab's arrows, are written through translatable patterns, so a translation can reorder them or leave out the space between sentences (D-1635).
- Compare asks for two or more saved builds, the number it shows no longer written in the sentence, and a Rename or Delete the shop's database refuses says the build could not be changed, not saved (D-1635).
- An admin request that began on 1.6.0 and loaded its form fields no longer fails after the update with a call 1.6.0's `Admin\Form\Field` lacks. `Field::rows()` takes 1.6.0's parameters again, and its list methods and `ROWS_LIMIT` are back as `@api`. This release's lists are made with `Admin\Form\RowsField::of()`, and a note becomes a field's help through `Admin\Form\FittedHelp::on()`. A unit test requires each method both releases have to take the same arguments in both (D-1614).
- An update from 1.6.0 no longer stops a request that began before the files were replaced and then reaches a member 1.7.0 had moved: `Shelf::named()`, `ReadyBuilds::affordable()`, `ShowHooks::HANDLE`, `ThemeClasses::CLASS_BAR_PHOTO`, `Table::close()` and `footnote()`, `BuilderView::STEP_FORM` and `REVIEW_FORM`, `SavedBuildHooks::UNDO_MINUTES` and 19 of `KitEditor`'s constants are kept, each answering from its new home, until 1.8.0. A unit test holds every reach of the previous release's code on this release's classes (the second pass's CORE-2, D-1610).
- An update from 1.6.0 no longer leaves a page drawn across it broken: the builder keeps its layout classes, My builds shows no compare beside a single build and no warning, and the Catalogue check and the order's Build box draw their lists, where 1.6.0's code includes this release's template. A unit test holds each template to the variables the previous release's code gives it (the second pass's FRONT-1 and FRONT-2, D-1611).

### Security

- A layer image is no longer decoded when it holds more than 4,096 by 4,096 pixels, or when its file gives no size, in the composed pictures, the renditions and the upload check, as the wheel photos already were. The wheel photos read with the layers' libraries (D-1761).
- An update package another plugin's filter has already downloaded for this plugin is held to the release's published SHA-256 too, and refused and deleted on a mismatch (D-1760).
- For developers: the dev toolchain has no known advisory again. `ws` is held at 7.5.14 and 8.23.0 or later by an override, and `fast-xml-parser` and `http-proxy-middleware` move to their fixed releases, so the weekly canary's `npm audit --audit-level=high` passes. Nothing here reaches the zip (the 1.6.0 audit's S14-13, D-1251).

## [1.6.0] - 2026-12-02

### Added

- See it at real size: on an iPhone or iPad, a button in the open 3D view shows the board in the room at its real size in Quick Look. It shows once the device says it can and the model is ready, and the kit's switch turns it off.
- `cbuild:ar`, a DOM event on `.cbuild` when See it at real size opens or fails, with the kit's ID, the mode and which (D-911).
- Quick Look's Add to cart banner, where the build can go to the cart: its tap adds the build as Add to cart does. The state route's `view.review.banner` holds its words, the kit's name and the total (D-1044).
- See it at real size hides while a plugin veils the 3D view's canvas, as one that blurs a part does; `view.three.veiled` says so (D-1045).
- On a desktop with no AR, See it at real size opens a dialog with the build's link as a QR code to open it on a phone, drawn in the browser by lean-qr 2.7.4 (D-1046).
- **See it at real size's classes are public API** (the milestone 16 review, S6, D-1070): `cbuild-3d__ar`, its block; `cbuild-3d__ar-button`; `cbuild-3d__ar-note`; `cbuild-3d__ar-failed`; `cbuild-3d__ar-overlay`, WebXR's overlay, named so in place of the plan's draft name; and `cbuild-3d__qr`, the desktop's QR dialog.
- See it at real size on Android: a shopper who declines the camera keeps the button, and its note says to allow the camera for the site, then try again. No `cbuild:ar` failure is sent (the milestone 16 review, A5, D-1072).
- Where See it at real size fails on the device, a screen reader hears the failure line once, and the focus a hidden button or overlay had goes to the 3D view. The line stays until the view closes or, in Quick Look, the next model is made, and the button never shows beside it (the milestone 16 review, A3 and A10, D-1071).
- See it at real size's note says "Opens the board as a 3D model at its real size" where no pointer is coarse, as on a Mac, in place of the camera's line (the options audit's W6, D-1074).
- The QR dialog's Copy link says "Link copied." in a status inside the dialog, so a screen reader hears it while the dialog is open (the milestone 16 review, A4, D-1073).
- The Build tab's **See it at real size** in the Layout card, after where the 3D view opens: on by default, for kits saved before too, and shown only with the 3D view (D-909). The state route says it as `view.three.ar` (D-910), and `schema/kit-settings.json` gains `ar`.
- See it at real size on Android: in Chrome with ARCore, the button opens a WebXR session over the camera. A tap on the floor places the board at its real size, Turn left and Turn right or a drag turn it, and Exit returns to the 3D view (D-906, D-907, D-1049).
- For developers: CI runs one job by hand, `gh workflow run ci.yml --ref <branch> -f job=<job> [-f part=<text>]`, and `tools/linux-lane.sh` runs a command in OrbStack's Ubuntu 26.04 machine, as CI's runners are (D-1082, D-1083).
- For developers: `npm run duplication`, in `npm run check`, fails on any copied block of code jscpd finds that is not in `tools/duplication-baseline.json`, and on one in the list that has gone, so the list only shrinks (D-1033).
- For developers: `bash tools/verify.sh --full` starts its browser step with the fresh-lane check, `tools/fresh-lane.sh`: the lane's sites cleaned and started again, and the browser tests the push touches run on them once (D-1084).
- For developers: `tools/land-i18n.sh` makes the POT, `.mo`, `.l10n.php` and script JSON again on the landing tree once the lanes' `.po` commits are in, and commits them alone; gate 30 in `composer gates` refuses any other commit that carries them (D-922, D-1080).
- For developers: gate 24 in `composer gates` refuses a command that streams, piped into `grep -q`, `grep -m` or `head` in a shell script under `pipefail` (D-1035).
- For developers: `tools/sort-failures.sh <report>` runs each failed test of a Playwright JSON report or a PHPUnit JUnit file again alone, five times, and labels it load or real. It only reports, and exits non-zero whenever the report held a failure (D-920).
- For developers: `tools/worktree-done.sh` removes a worktree once its work has landed, with its branch and its own wp-env sites, and refuses one with changes or a commit that never landed (D-1047).
- For developers: `bash tools/phone.sh` lets phones on the same Wi-Fi reach a lane's site over HTTPS, with a certificate from mkcert and a proxy on the Mac's LAN address alone, and serves `tests/ar-proof/`, the AR device pass's page (D-915, D-1036).

### Changed

- The Build tab's slots are cards of one line, each headed by its label and how many a build takes, with its moves as arrow buttons beside the handle; the heading follows the label and units as they are typed (the admin styling research's Should 5, D-1065).
- Part specs draw paired measurements side by side, such as a deck's width and length, and the Picture is a card like the others, with the image, Choose and a new Remove, not an ID field (Should 6, D-1066).
- The Catalogue check says its result, when it ran and whether the catalogue has changed since in one notice, not three (the admin styling research's Should 1, D-1063).
- Settings' Which source wins and the Build tab's layers move by an arrow button on each row, not from a menu; the empty attribute mapping's words line up with its Add button (Should 2).
- A card of one or two fields, such as a chart's Chart and Sizes, Settings' Where specs come from and Builds, and the import's Choose the file, stays open with no toggle (Should 3).
- The import's steps are a stepper with the current step's number in the admin's colour, and the file control's button is drawn as a secondary button (Should 4).
- For developers: the pre-commit hook runs the unit tests and checks that read a staged doc, so a docs-only commit can't break a test unseen (D-921, D-1031).
- For developers: `tools/focused.sh` adds the browser projects a change needs, each with its reason: Firefox and WebKit for a stylesheet, fr-ca and rtl for a template or a translated string, and fr-ca alone for the French translation (D-919, D-1030).
- For developers: `tools/lane.sh` holds a lane for one command at a time. A second command waits for it, or with `--no-wait` stops at once and names the command holding the lane (D-918).
- For developers: `npm run mutate:js -- --diff <base-ref>` mutates only the TypeScript lines changed since the base, as CI's pull request run now does; the pull request's mutation job's limit is 60 minutes (D-1081).
- For developers: `npm run upgrade` starts from the tree's own version once that version is published, and holds each kit's board view as the old release saved it: a kit saved on 1.5.0 keeps its own, and one saved before has both views with 2D first (D-1037).

### Fixed

- A kit's Build tab names each of WooCommerce's search fields by its label: each slot's Categories, Brands, Products, Default part and attribute values, and each preset's parts. A screen reader read them by their value, or by nothing (#200).
- At phone width, the products a slot's Products search holds stay inside its box, where they lay over the Default part field (#200).
- Leaving a product's screen after a change in Part specs, the product's or a variation's, now asks first, as the Build tab does. Update still leaves without a word, also when a variation was changed (#201).
- **A file the import refuses is named in the form's summary, which takes focus as the page loads, and "Match parts by" keeps the choice that was sent,** as a refused save on Settings does (1.5.0's review, F3, #202, D-1052).
- **Moving a row in an ordered list is said to a screen reader,** "Wheels is now layer 3 of 4, from the bottom.", as the Build tab's Slots say theirs: Which source wins, the picture's Layers, the riser suggestions and the width guide's rows (1.5.0's review, F4, #203, D-1053).
- A kit set to Never assembled no longer says "Assembly: not added" on its cart line or its order line, on the order received page, in My account, in the emails or on the order screen, as its review already said nothing of assembly (#204).
- For developers: `_cbuild_snapshot` gains `assembly_choice` (`@since 1.6.0`), who chose assembly when the build was sold (`shopper`, `always` or `never`), in `schema/order-snapshot.json`. A snapshot made before 1.6.0 has none and reads as `shopper`. A classic cart prints a never-assembled kit's Edit build under "Build" (`raw_key` `cbuild_build_edit`), and the blocks hide such a line's bare price by `cbuild-edit` (#204, D-1054).
- For developers: docs/HOOKS.md says to set `--cbuild-maple` on `.cbuild`, the builder's root, or above; it named `.cbuild-builder`, a class no element has. A unit test now fails on any class a selector in HOOKS.md or SETTINGS.md names that the plugin does not print (#205, D-1055).
- The release's npm SBOM lists only the packages the zip bundles, as the build records them, and no longer the ones WordPress provides, such as React, `@wordpress/components` and moment (#206, D-1056).
- The release's Composer SBOM names the release by its version, as the npm SBOM and `info.json` do, not by Composer's `dev-<commit>` (#207, D-1057).
- For developers: the pre-commit hook runs the self-tests that read a staged doc without git's variables for the hook, so a self-test's throwaway repository is never the real one (D-1048).
- For developers: the focused run now runs fr-ca and rtl for a new file larger than 64 KB that changes a translated string; a broken pipe had read it as having none (D-1035).
- The Build tab's riser suggestions say a moved suggestion's figure with its unit, "The suggestion for 2 mm is now 1 of 3.", where a screen reader heard a bare number (M16's review, A12).
- A wheel photo whose file doesn't give its size is held to the 3D view's pixel cap by the size WordPress listed for it, and one of no known size is not read and is logged once, so no photo is read whole inside a shopper's request (D-807, D-1090).

## [1.5.0] - 2026-11-30

### Added

- **Settings' New kits help says how to start a kit from another,** with WooCommerce's Copy to a new draft, which keeps every one of the kit's documents, and a test holds it (the options audit's A1, D-606).
- **The admin screens' script and style handles are public API,** in docs/HOOKS.md and the API snapshot (M15's audit): the scripts `cbuild-admin-kit`, `cbuild-admin-settings`, `cbuild-admin-import`, `cbuild-admin-check`, `cbuild-admin-spec-tables`, `cbuild-admin-build-tab` and `cbuild-part-specs`, and the styles `cbuild-admin-kit`, `cbuild-builder`, `cbuild-build-tab`, `cbuild-check`, `cbuild-import`, `cbuild-part-specs` and `cbuild-spec-tables`. `cbuild-builder` is WooCommerce > Builder's header, printed inline after core's design tokens, `wp-theme`, where WordPress registers them (D-1020). The Build tab's script was `cbuild-build-tab` in 1.4.0.
- **The Catalogue check's Offer in the builder again is public API** (D-633): the button `cbuild-offer`, the post `cbuild_action=offer`, the parts picked as `cbuild_parts[]` and the nonce action `cbuild_check`, for users with `manage_woocommerce`, each part offered only where the user has `edit_post` on it.
- **A shop chooses its Recommended order:** featured, then the most sold, as before, or the shop's own order, the menu order the Products screen's Sorting sets. It is in the Builds card of WooCommerce > Settings > Builder, and the step's recommended part comes first either way. It is stored as `recommended_order` in `cbuild_settings` (the options audit's B1, D-661).
- **A kit decides who chooses assembly.** Who chooses assembly, first in the Build tab's Assembly: the shopper, as before and by default; always assembled, with the fee and no toggle; or never assembled, with no word of assembly, its fee, the lead time or the returns notice. The cart, a saved build and the order follow the kit whatever a request sends (the options audit's B6, D-651).
- **A question for each slot.** A Question beside each slot's Label and Help text in the Build tab: the heading of the slot's step, such as "Which deck do you ride?". Left empty, the step asks in the builder's words, as before. `cbuild_kit_text` answers it as `slot_question` (the options audit's C1, D-652).
- **`cbuild_kit_text` words Add to cart.** The field `add_to_cart` words the review's button and the bar's; Save changes, which replaces a build in the cart, keeps its words (the options audit's C2, D-599).
- **`cbuild_kit_text` words the deck step's lead.** The field `step_lead`, with the slot's key, replaces "Start with a width. Every later step offers only what fits the deck you choose." (the options audit's C3, D-597).
- **`cbuild_email_picture`** leaves the build's picture out of an HTML order email, asked with the order and the email's ID; the parts are listed either way (the options audit's E1, D-600).
- **`--cbuild-maple`** colours the deck's maple in the flat board's top and in the 3D view, so a stained or black-ply deck reads the same in both (the options audit's L3, D-601).
- **Save build and Link to this build can each be switched off for a kit.** Two switches in the Build tab's Layout, on by default: off, the review shows no Save build and no "Sign in to save this build", and a save sent all the same is refused, while My builds keeps its builds; or no build link and no Copy link, while a link shared before still opens (the options audit's S1 and S2, D-650).
- **A kit chooses where its 3D view opens:** on the build, as before, on the graphic or on the top, the places the view's buttons already have. **The 3D view opens on** is beside **Trick buttons** in the Build tab's Layout, shown while **Board view** includes 3D (D-690), and a kit saved before 1.5.0 opens on the build (the options audit's T2, D-660).
- **A kit chooses how the builder shows the board: Board view.** In the Build tab's Layout, in place of the **3D view** checkbox, **2D picture**, **3D view: the board opens in 3D**, or **Both: the 2D picture with View in 3D**, as a kit with the 3D view on was. Where the board opens in 3D the server still draws the 2D picture, for a page without JavaScript, a browser without WebGL and search engines, and once the page is idle the 3D view opens in the picture's place, with nothing on the page moving and no View in 3D; where it can't be shown the 2D picture stays with the message. **Trick buttons** and **The 3D view opens on** show wherever the view includes 3D. A kit of 1.4.0 reads as it was, both where its 3D view is on and the 2D picture where it is off, and a save writes `view_3d` beside `board_view`, so a rollback to 1.4.0 reads the kit (#156, D-690).
- **`view.three.first`** in the state route's answer, and the classes `cbuild-picture--first` and `cbuild-picture--flat`, where the board opens in 3D (D-690).
- **Development:** the admin kit, which M15's screens are built on. Each screen's form is described once in PHP, and DataForm 22 stands in front of the server's own controls in the browser. It posts those controls, and shows the server's refusals on their fields as the page loads (docs/ADMIN-KIT.md, D-571).
- **Development:** `npm run check` fails if a bundled WordPress package reaches a private API beyond `@wordpress/ui`'s one fallback (D-553).
- **Development:** the admin kit warns before a page is left only once something differs from what it loaded with, never for the Save, and leaves the warning to WooCommerce's Settings, which give their own (D-576).
- **Development:** a refused save on a kit screen opens with one notice that names each field to change and links to it, and keyboard focus starts there (D-577).
- **Development:** the admin kit draws a list of rows as a table: Add and Edit in a modal, Move up and Move down where order matters, and Remove with an Undo, all posted as the server's form names them (D-578).
- **Development:** the admin kit mounts in the product's variations as WooCommerce loads them, and lets each go as it empties them (D-579).
- **Development:** the admin's tables can keep each user's view in WordPress's own preferences, and uninstalling takes it out (D-580).
- **Development:** the admin's tables speak the site's language with WordPress's own translations of their words (D-582).
- **The 3D view's wheels show their own faces.** Where a wheel part's featured photo is one wheel seen face-on on white, the 3D view draws each wheel's outer face from it, trimmed to the wheel, and its sides in the tread's colour from the same photo. An angled shot, a set, a box or a coloured ground gives no face, and the wheel is drawn in its colour as before (D-572).

### Changed

- **WooCommerce > Builder has one header, as WordPress 7's own screens do.** The page's title, the tab's sentence in grey under it, and the tab's main button at its right: Add chart on Spec tables, Run the check on the Catalogue check. The tabs under it are underlined links, not grey boxes, and on a phone they stay on one line and scroll sideways, as WooCommerce's settings tabs do. No heading repeats the tab's name, and a chart's page shows Spec tables / the maker's name in place of "Spec table: …" and an All spec tables link (D-1020).
- **Add chart opens a small dialog** with the maker's name, Add chart and Cancel, which sends the same form as before; focus goes to the name and back to the button, and Escape closes it. Without the admin's script, Add chart goes to the form under the list (D-1021).
- **The admin screens load less.** DataViews' date controls, the layouts no screen uses and a filter's search now load the first time a screen draws them, not with every screen, so each screen's script is about 40 kB smaller with Brotli (D-680).
- **The admin screens share one script.** The admin kit, with DataForm and DataViews, is one script every screen loads, so a browser fetches it once and keeps it from one screen to the next; each screen's own script is a few kB. A screen's page now loads 129,593 to 133,018 B with Brotli, where each screen's script was 169,023 to 170,473 B (D-681).
- **The settings' guide says the builder keeps showing sold-out parts whatever WooCommerce's Hide out of stock items says,** and how a shop hides them (the options audit's B8, D-607).
- **Offer in the builder again offers 100 parts a press.** Where more are picked, the first 100 are offered and the page says how many were left for the next press, so one request never saves thousands of products. `cbuild_parts[]` takes 100 at most (D-803).
- **A wheel texture from `cbuild_scene` is drawn.** Where a plugin gives the wheels a texture of its own and leaves their face as the photo gave it, the 3D view draws the texture, not the photo (D-806).
- **The shop's own new-order email leaves out the returns notice.** It keeps the build's lead time, which the workshop works to; the shopper's emails still say both (the options audit's E2, D-596).
- **The 3D view's corners follow the builder's radius,** at half of it, as its other inner corners do; at the default nothing changes (the options audit's L6, D-603).
- **A wheel photo over 4,096 by 4,096 pixels is not read for the 3D view,** so a large upload is never decoded inside a shopper's request; the wheel keeps its colour, and a photo refused as too large or unreadable is logged once, with its attachment's ID (D-807).
- **A help over 140 characters is shown whole.** A translation longer than a field's or a card's help limit no longer stops an admin screen from opening; the limit is held on the plugin's own words and its shipped translations by a unit test, and each help's words tell translators the limit (D-720, D-740).
- **Development:** a draft pull request also runs the oldest pair, WordPress 7.0 with WooCommerce 11.2.0: its integration suite and Chromium's desktop project, beside the newest leg (D-890).
- **Development:** `bash tools/verify.sh --full` ends with `npm run upgrade` on the lane's browser site, so the update from the previous release runs before every push, and the unit suite asks the previous release's container for each of its services (D-880).
- **Development:** StrykerJS's floor is 98 %, after every killable mutant was killed, and Infection's outside the domain is 98 % (D-730, D-750).
- **Development:** the browser site lets the state route take 6,000 requests a minute, since one test worker asks it more than the shipped 120 (#172, D-700).
- **A build's link leaves out how many cards were shown until it passes the step's page of 30,** as it did at 24 before the page grew (the options audit's M1, D-604). The state route's lists keep their 24.
- **A kit's Build tab is a card a section.** Slots is open and the rest are shut, each saying what it holds, and a card with a field that was not saved opens. The rules are named by what they check, a slot a preset names says which and can't be removed, the picture's layers move up and down in one list, and the trick buttons show the moment the 3D view is switched on (#192, D-609).
- **The Catalogue check's Last run in the site's formats.** "Last run on" says the date and the time as Settings > General writes them, in the site's time zone, in place of numbers (D-653).
- **The Catalogue check is one table of every finding on the admin kit.** It opens on the things to fix and filters by kind, kit and slot, searches by name or SKU, keeps each user's view and says when the check last ran. Parts kept out on purpose can be picked and offered in the builder again, with a box each when scripts are off. A part's sizes the 3D view assumes are one row that names them all, and the tab says when the 3D view's images are on another host (#191, #193, D-633).
- **A faster first View in 3D where the browser can compile in the background.** The board's and the lighting's shaders compile off the main thread before they're drawn, and the lighting is built in an idle moment (F48, #187, D-593).
- **The admin kit gains a table of records,** searched, filtered and paged in the browser in front of the server's own table, with a view kept for each user and an action on the rows picked that posts through the server's form (D-630).
- **The import is three named steps on the admin kit.** The file is chosen in a card, with Product ID or SKU as two choices; what a file would change is a table searched by part and filtered by spec, and the rows that cannot be read a table of their own, each paged in place of the cut at 200. Before an import, the shop's specs as they are now are a download away. A running import shows a bar that moves on its own, and the export is a card beside the steps. With no script the screen is as before, with the steps named (D-631).
- **Development:** CI's integration and browser legs get 80 minutes, since milestone 14's 3D tests took the oldest leg past 60 on a slow runner with every test passing (D-544).
- **Development:** under CI, a start of wp-env that fails on a download from wordpress.org (a 429, a 5xx, a timeout) is tried again, up to three tries, 20 then 60 seconds apart; any other failure stops at once (#179, D-565).
- **Development:** the OpenSSF Scorecard runs weekly and on each push to `main`, its result in code scanning and as the README's badge. The SBOMs and CodeQL were already in place (#169, D-545).
- **Development:** every start of a wp-env site checks that it runs the pinned WordPress and WooCommerce, the oldest pair's after `npm run env:oldest`, and fails if not; `npm run env:oldest -- --start` starts both sites on the oldest pair (D-548).
- **Development:** the browser tests' lock around wp-env is taken only from a holder that has died, never on age alone, and a lock judged abandoned is cleared in place under a clearer's own lock, so two processes can no longer hold it at once (#172, D-550).
- **Development:** the upgrade runs follow a support floor in `tools/upgrade-releases.sh`. While none is set, only the demo runs the plugin, and CI's updates job runs from the previous release alone; `npm run upgrade:all -- --every` runs every release, before a major and when a migration changes (D-549).
- **Development:** CI's static and JavaScript jobs run on ARM runners, about 6 % faster than on x64 over two measured runs, every step passing (D-569).
- **Development:** the browser tests try a `wp-env run` again, twice, where wp-env lost its connection to wordpress.org before running the command, which cost CI one test in 718 (D-575).
- /verify is `tools/verify.sh`: one run a lane, a stopped run stops the integration suite in the container too, and before a commit the browser step runs only the tests that cover the change, with `--full` before every push (D-567).
- `tools/verify.sh --full --split <lane> <checkout>` runs a push's chromium-phone in another lane's checkout at the same commit, beside chromium-desktop (D-570).
- **The admin kit draws a field's unit after it, a value set elsewhere with where it comes from, and a variation's form once its row is opened.** A field the server drew turned off is sent once it is changed, and no other (D-620).
- **A part's Part specs, and each variation's, are drawn on the admin kit.** A part a kit takes shows its own groups as cards, a measure has its unit after it, a value from a chart that wins is shown and can't be typed over, a variation's empty field shows its product's value, and Not offered and Rank come last, in "In the builder". A refusal is shown on its field as well as in the notice, and a chart chosen alone is saved. The kit loads once the tab or a variation is opened; with no script the panel is as before (D-621).
- **WooCommerce > Settings > Builder is four cards.** The attribute mapping is a table with Add, Edit and Remove with Undo, where Unit shows only for a length and a line another holds is refused, and which source wins is three sources moved up and down. New kits and the visitor requests start shut (D-608).
- **A chart's Parts using it counts the parts that name it.** The spec tables' list and Delete count every product and variation that names the chart in its Part specs, and Delete says "12 parts name this chart and will lose its figures." (D-654).
- **WooCommerce > Builder, Spec tables, is drawn on the admin kit.** The charts are a table whose Delete asks once and says how many parts take figures from the chart, with Parts using it and Read on beside each. A chart's sizes are a table added to and edited in a modal, with the deck range one field that refuses a narrowest wider than the widest, a size twice or a 101st. With no script, the forms are as they were (D-640, D-641).
- **The Catalogue check keeps what it found.** The last run's findings stay on the page until the next run, with when it ran, so Fix and then Back, or a later visit, no longer shows an empty page. Once a product, a kit or a chart changes, the page says the findings may be out of date (D-790). Two options hold them, `cbuild_check_run` and `cbuild_check_fresh`.
- **Each Fix goes where the finding is put right.** A missing or disputed spec opens its own field, a part a preset names sold out opens its stock, a preset that no longer fits opens the kit's Presets card, and a slot with no parts opens the kit's Slots card. Findings name a slot by its label, as the kit's Slots card does (D-791).
- **An import's check is one step.** While a file waits, the page shows what it would change and nothing else: the file's form comes back once the file is imported or discarded. "Put the file away" is now **Discard the file**, and each row that cannot be read names its part (D-795).
- **A chart's deck range names its unit,** "Deck range (in)", as every other measure does, and the spec table's form without a script speaks of rows, as its rows are headed (D-797).
- **The admin's tables look as core's do** (D-1000): the title column first at every width, bold and taking the spare width, linked as core's row titles are, with the Catalogue check's SKU under the part's name; What to fix held between two widths; numbers at the end of their column; Fix shown in every row, not only on hover; a chart's sizes headed short with their units, its sources as links named by their site, in compact rows; the spec tables list headed by the maker. A phone's row menu is named by the row's title alone, and Part specs' image button wraps inside its panel on a phone.

### Fixed

- **Development:** `npm run upgrade` leaves the browser site's shop as the browser tests set it. Its first step uninstalls the plugin, which takes every kit's documents and every part's specs, and the run now keeps the plugin's data as it finds it, sets the browser tests' shop again as it ends, puts the rest back, and fails if any of it is missing or fewer kits read (D-1022).
- **Each row's menu in the admin's lists and tables is named by its row,** "Actions for Independent", so a screen reader tells them apart (D-801).
- **The units after the Build tab's fields are in the shop's language,** "po" for inches in French (D-802).
- **The admin's radio groups are radio groups on WordPress 7.0 too.** Board view, Who chooses assembly and the Recommended order were drawn on 7.0 as a plain group, which a screen reader called a group; they now carry the radio group role, as WordPress 7.1 draws them (D-870).
- **The update from 1.4.0 builds every screen in the request that replaces the files.** The Catalogue check's and the spec tables' screens keep a constructor the previous release's container can build, so the update no longer stops with "is not instantiable and has no binding" (D-710, D-880).
- **readme.txt credits the code the admin screens bundle:** `@wordpress/dataviews`, `@wordpress/ui` and the other WordPress packages under the GPL, and the MIT packages under them, such as `@base-ui/react` and `date-fns`, each with its version and copyright. Each MIT license is in `licenses/`, and the readme says the source is in the public repository (M15's audit).
- **The kit's page keeps a campaign's tags behind a page cache.** WP Super Cache's Tracking Parameters takes `utm_*`, `gclid`, `fbclid` and the like out of the request before WordPress runs, so the kit page sent its visitor on to the Builder page without them. They are now read from the request's own query string (F44, #183, D-585).
- **A plugin can blur a flagged grip or wheels in the 3D view.** The view's canvas carried only the deck's classes, though it draws the grip's and the wheels' pictures too. It now carries all three, so a plugin that blurs a flagged part's pictures, as Mature Content does, reaches the 3D view for each (F45, #184, D-584).
- **No dark slivers at the deck's edge in the 3D view.** A graphic's transparent ground drew near black just inside the deck's outline; each picture is now drawn over its part's own colour (F46, #185, D-588).
- **`view.scene` is null before a deck is picked,** where the kit's 3D view is on, as the hooks reference and the state route's schema say. It had been left out (F47, #186, D-586).
- **Turn and zoom buttons in the 3D view.** Turn left, Turn right, Zoom in and Zoom out make the arrow keys' and + and −'s own steps, for a screen reader or a switch, and on a phone the hint names a swipe and a pinch, not the keys (F49, #188, D-589).
- **The mouse wheel scrolls the page over the 3D view.** It zooms the board once the view has focus, or with Ctrl or ⌘ held (F51, #190, D-589).
- **With the 3D view open, the picture's caption no longer names a side.** A screen reader read "Seen from underneath." whatever the view showed, as the side line above the board already left it out (F50, #189, D-587).
- **The 3D view draws a texture on an image CDN's host,** where that host allows it, as CDNs offer; where it doesn't, the part keeps its colour as before (F54, #193, D-592).
- **The 3D view keeps the board's ends.** On a phone the flat board lies with its nose on the left, and the 3D view now puts the nose there too at every place, so the board no longer swaps ends as the view opens (F43, #182, D-583).
- **The admin kit's cards open at once.** While a card's height grew, its fields sat under the next card's heading, so a tap there closed that card instead, and on a phone the fields were targets 3 to 18 pixels high (D-632).
- **A press while a step crosses over is taken.** Pressed during the slide from one step to the next, a mouse's press on Back, Next or a card came to nothing in every browser, since the browser hit-tests the transition's pictures, not the page. The press now ends the slide and goes to the control it is let go over (#178, D-566).
- **The 3D view's deck graphic and grip read the right way round.** Seen from under, a deck's graphic was mirrored, its words backwards, and a printed grip sheet the same from above; the 2D board was right (D-568).
- **On a phone, a trick played where the board was out of sight did nothing visible.** Pressing a trick now brings the board into view and plays it once it shows, and the trick buttons sit next to the board's views (CI's webkit-phone run, D-602).
- **A kit's Build tab shows its labels on a desktop.** WooCommerce's rule for a product panel's labels pushed most of them off the card's left edge, over their radios and switches; the admin kit now keeps its own layout inside any product panel (D-770).
- **The Picture card's summary names the layers in the order they are drawn,** bottom first, as its table does (D-771).
- **A Build tab save that refuses something says so once.** WooCommerce's notice lists each refusal; the tab's own list is no longer shown beside it; a section's link leads to its first refused field, and WordPress's message says the product was updated apart from what the notice names. Part specs' list says a field's name once (D-772).
- **Settings' shut cards say what they hold,** such as "Chosen at the start, $15.00 fee" and "120 requests a minute from one address", and the page with no script names and orders its sections as the cards do (D-773).
- **The Build tab's empty slot row says "Add a slot"** and has no Move buttons; a slot's question says it takes 80 characters at most; "Large, 60% of the width" has no space before the sign; and View in 3D keeps focus once pressed (D-774).
- **The builder's links, Next and Add to cart no longer warn in the browser's console** that `preventDefault()` was used without `withSyncEvent()`, which WordPress says will stop working (D-794).

## [1.4.0] - 2026-11-27

### Added

- **`replace` in the delivery filters' context** (#168, D-488): `cbuild_arrival_estimate` and `cbuild_delivery_line` are given the cart key of the kit line an Edit build would replace, or empty, so a plugin counting the cart, such as Creative Checkout 1.7.1, leaves that build out rather than counting it beside the new one.
- **The 3D view's root and the picture's 3D state as theme classes** (M14's audit, S4): `cbuild-3d`, and `cbuild-picture--3d` on the picture while the 3D view is open, join the classes the API promises a theme.
- **`view.scene` and `view.three` are public** (M14's audit, S3, D-487): the state route's `view` stays the builder's own, with these two keys as its one stated exception.
- **The 3D view's scene** (#139, D-470): `Domain\Scene\Scene` measures every part of a build in whole micrometres from its specs, on the same frame as the 2D picture (`Domain\Picture\Board`), and names each usual value it assumed. The builder's view carries it as `view.scene` (`schema/state.json`).
- **Spec keys `nose_length`, `tail_length`, `concave_depth`, `kick_angle` and `wheel_width`** (D-472, D-473): optional, through the import's columns, Part specs and the specs index. A deck or wheel without one gets a usual value.
- **Two Build tab switches under Shown in the builder** (D-474): **3D view** (`view_3d` in `_cbuild_settings`), on for a new kit and off for one saved before 1.4.0, so an update changes no builder (D-476); and **Trick buttons** (`tricks`), on where a kit has none, shown only once the kit's 3D view is saved on.
- **The filter `cbuild_scene`** (D-475): the 3D view's scene of a build, after the domain, with each drawn part's texture. `cbuild_composed_layer` gains the use `3d`; a part answered `blurred` or `left_out` has no texture in the 3D view.
- **The Catalogue check names a deck or wheel the 3D view draws at a usual size** (D-473), on a kit whose 3D view is on, with the size to fill in.

- **A place for another plugin's element above Help me choose's builds**, `cbuild-guide__above-builds`, rendered empty just above the tiles, so a notice about a tile sits by it (F41, #164).
- **`presets[].drawn`** in the state route's answer: whether a ready build's picture is drawn from the parts' layers. Such a tile's picture carries `cbuild-preset__photo--drawn`, as Help me choose's do (F41, #164).
- **A Side place in the 3D view** (#171, D-518): beside Reset view, Top, Underside and Graphic close-up, it puts the camera level with the deck's edge, turned a little, so both wheels on the near side and the truck and riser between them show.
- View in 3D: where a kit turns it on, the picture shows the build in 3D, drawn from the parts' own sizes, to scale with its shapes simplified. Drag or use the arrow keys to turn it, + and − to zoom, and four buttons for the three-quarter view, the top, the underside and the graphic close-up. Its script loads only when the button is pressed, and it draws nothing while still, off the screen or in a hidden tab (#139, D-490 to D-498).
- Where the browser can't draw it, or it stops, the board comes back with a short message, and the build goes on as before (D-494).
- The state route's view says whether the 3D view is offered: `view.three`, with `shown`, `tricks` and `canvas`; and the classes `cbuild-3d__open`, `cbuild-3d__stage`, `cbuild-3d__frame`, `cbuild-3d__canvas`, `cbuild-3d__places` and `cbuild-3d__failed` (D-495, D-497).
- three.js 0.187.0, the 3D view's only new dependency, in a chunk of its own budgeted at 200 kB gzipped (D-490).
- A plugin that blurs a part blurs the 3D view the same way: the deck's `cbuild_part_classes` go on the canvas, and `.cbuild-3d__frame` holds a plugin's veil through every change, so the plugin's own reveal lifts it (D-468).
- Trick buttons in the 3D view: ollie, kickflip, heelflip, pop shove-it and 360 flip, each played once on its press, with the whole board moving and its parts assembled. While one plays the buttons say they are disabled, the camera holds still, and a camera button pressed meanwhile goes once the board lands. With reduced motion, or the kit's Motion subtle, they are not offered. They show where the kit's Trick buttons is on, as it is by default (#139, D-501 to D-504). The class is `cbuild-3d__tricks`.
- `--cbuild-3d-ground`, the 3D view's ground behind the board. By default it is the builder's own `--cbuild-ground`, so the view follows the theme and its dark scheme (D-500).
- `cbuild:3d-failed`, a DOM event the builder sends when the 3D view can't be shown or stops, with the kit's ID and why: `load`, `webgl`, `lost` or `error`, for a shop's analytics. The reason is also warned in the browser's console (F8, D-481).

### Changed

- **The rule for what a kit's page carries to the Builder page is a service of its own, `Front\CarriedArgs`** (M14's audit, F10), tested without WordPress; the redirect is unchanged.
- **The review's visual shot compares "Show the parts" again** (#110, D-486), quarantined since 1.2.0.
- **A deck drilled for both patterns** takes trucks whose baseplates fit only old school holes on its old school holes, in the picture as in the 3D view (D-470).
- **A wheel's width** comes from `wheel_width` where it gives one, in the picture as in the 3D view; without one it is still drawn three fifths as wide as its diameter (D-471).
- The 3D view's canvas is clear, so its ground is the builder's colour, not a fixed light grey (D-500).
- In French, a smart swap is now « remplacement », the word for a part put in another's place: « Proposer des remplacements futés », « Annuler le remplacement » and « Remplacement : … ». In Quebec stores « échange » means returns and trade-ins (D-513).
- **Development:** the browser tests' lock around wp-env reads the clock once to judge a lock and to give up on it. Read twice, a lock made within the millisecond the wait began could be given up on as still held, and its test failed now and then under load (#155, D-511).
- **Development:** the browser tests of My builds, the saved builds' compare, the deck page's start button under the hostile theme and the bar's height at the review also run on Kadence and Storefront, where 1.3.0's compare lost its rules and the tests on Twenty Twenty-Five passed (D-466).
- **Development:** the 3D view's fallback tests walk to the cart pressing each Next and each pick only once the last press's answer is drawn, as a shopper does; a press under load had come before it (D-529).
- **Development:** a browser test holds the 3D view's Side place to the canvas's middle and the Graphic close-up to the whole nose, read from the canvas's pixels (D-530).
- **Development:** the browser test that runs axe on each of the builder's states first brings a control cut by the stacked bar or stage into view, as a shopper scrolls to it, so a tablet's shorter header no longer leaves "Not sure of your width?" under the bar (D-527).

### Fixed

- **Site Health no longer counts a size only the 3D view assumes as a thing to fix** (M14's audit, F4, D-485). After the update, every new kit has the 3D view on, and each deck or wheel without the new optional specs was counted. The Catalogue check still names them.
- **readme.txt names the 3D view among the features, and says the 3D view bundles three.js under the MIT License,** with its license in `licenses/three.js.txt` (M14's audit, F11). A gate now holds that the Features list names the release's minor version.
- **At a deck width with no deck in stock,** the deck step says so, "No 8.25″ deck is in stock right now.", rather than blaming the parts before it (F36, #159).
- **The kit's page sends its visitor on to the Builder page with every other argument of the request,** so a newsletter's `utm_*` tags and an ad's `gclid` or `fbclid` are kept (F38, #161).
- **Over the budget, Help me choose counts every build that fits,** not only the closest one it shows (F40, #163).
- **The Catalogue check lists the sizes only the 3D view assumes apart, under "Sizes the 3D view assumes",** and leaves them out of its count of things to fix, so its count is Site Health's (the M14 walkthrough's #7, D-532). Each part is still offered and drawn.
- **The kick angle's field names its unit as its siblings do,** "Kick angle (°)", and its value reads "20°" (the M14 walkthrough's #8, D-533).
- While the 3D view is open, the flat board's Underside and Top are hidden, so the view's own Top and Underside are the only ones, and no "Top" stays pressed whatever the camera shows. They come back as they were when the view closes (D-522).
- On a phone, a tap on View in 3D leaves the view's canvas on the screen: the page no longer moves it up out of sight as the view opens (D-523).
- On a phone held sideways, the open 3D view sits beside View in 3D and the board's heading, no longer over them, so the view can be closed (D-524).
- On a phone, the message saying the 3D view can't be shown no longer runs into the board's part labels (D-525).
- After Show builds or Skip in Help me choose was overtaken by a pick, or answered with the route's limit, a later pick that opened the change panel no longer goes unsaid, and Back no longer takes focus to the builds (F3, D-479).
- Focus in the 3D view goes to View in 3D where the view stops, as when its context is lost, rather than to the page (F2, D-480).
- The 3D view closes where the build's scene goes, as when the deck sells out or Back returns to before one, rather than leaving a blank canvas with View in 3D hidden (F6, D-482).
- View in 3D no longer covers Underside at 320 px in French: upright it sits beside the picture's heading, so the board keeps its place, and with the turn otherwise. On a phone held sideways the picture's strip grows to hold it, so the board is no longer smaller with 3D on (F7, D-483).
- The 3D view's note says where usual sizes stood in for a part's, rather than "Sizes true to scale", and the board's side line is hidden while the view is open (F13, D-484).
- **Development:** the 3D view's fallback tests finish the build and add it to the cart (S6).
- On a phone the bar's Back and Next, or Add to cart, stay beside the total: Next's words break inside the button where the bar is short of room, never inside a word, and the button keeps its 44 px target. In the theme's content width they had taken a row of their own under the total, on a step in English on Twenty Twenty-Five and Storefront and always in French, up to 199 px of bar; it is now 90 to 147 px (#153, D-510).
- Next pressed on the first step no longer moves the step or the bar when its answer comes a second late, as on a real host: the deck step's width line and its count go at the press, as the answer takes them, and the bar's Back comes at the press too. On a phone the step had moved by up to 0.046 of layout shift and the bar by 0.004 (#152, D-512).
- A deck page's start button, focused, keeps its outline's colours on a theme whose focus is a fill, as Kadence's is: its words had gone dark on Kadence's dark focus fill, 1.00:1 (F34, #157, D-514).
- With the script, Show builds in Help me choose takes focus to the builds' heading and the status no longer repeats the empty build; Skip shuts the questions and takes focus to the step's heading, as the page without the script does (F35, #158, D-516).
- On a phone, the saved builds' compare keeps each row's header in view as it scrolls, so a row that differs is told by its words at every build, not by its tint alone (F37, #160, D-515).
- An element another plugin adds above the cards on `cbuild:rendered` no longer moves a width's late answer: the event comes in the task that draws the answer, not a frame later (F39, #162, D-517).
- My builds stays in the account's column beside a theme's sidebar: where the column is narrower than 32rem, as Storefront's is at a tablet's width, each build's cells stack under their column's names. The table had run out under Storefront's sidebar, which covered Open (D-528).

## [1.3.0] - 2026-11-26

### Added

- **Compare saved builds** under My builds (#136, D-411): tick up to three builds and see them side by side in one table, a column a build, at today's prices. The rows whose parts differ say "Differs", and the gap between the totals is said in words, both tinted too. A part changed since the save is named as reopening names it (D-254). On a phone the table scrolls sideways in its own region. It is the query parameter `cbuild_compare`, sent as `cbuild_compare[]`, on My builds' own endpoint; nothing is stored, and only the customer's own builds are read.
- **The part picked is outlined on the board** for 600 ms, each of its layers, by transform and opacity alone; under reduced motion or a kit's subtle Motion it shows at once and fades, with no movement. The build's sentence still says what changed (#138, D-413).
- **Wheel guide** (1.3.0), a section of a kit's Build tab: the smallest and largest wheel the guided start recommends for each riding style, street, skatepark, bowl and transition, and cruising, 40 to 90 mm. Kept as `wheel_guide` in `_cbuild_settings`; a kit without one, or a style left empty, has the builder's sizes from published wheel guides: 50 to 54, 53 to 56, 55 to 58 and 59 to 65 mm (#134, D-400).
- **Help me choose** (1.3.0), at the builder's start: a shoe size from the kit's width guide, where the shopper skates and a budget, each optional, in a GET form that works without JavaScript, with Skip from the questions and from the builds. The answers recommend a deck width, wheel sizes from the kit's wheel guide and up to three ready builds, budget, mid-range and high-end, from parts in stock that pass the fit engine whole, each with its total and why. As many as the shop can make, never one that fails fit; a budget keeps the builds within it, or the closest, said to be over. The answers travel in the build's link alone, as `cbuild[_guide][…]`, and are stored nowhere. `cbuild_guided_start` answers with the width and wheel sizes after the kit's settings (#134, D-401, D-402).
- **Ready builds' picks and ratings on the cards:** a part a ready build shown picks says "Picked for Street", and a part with reviews shows a star and "4.5 (12)" beside its price, read as "4.5 out of 5, 12 reviews", from WooCommerce's own rating and count, wherever the shop shows ratings. A card with both is one line taller at most, so a screen holds as many plain cards as before. The state route's answer gains `presets` on each option and `rating` on each card; nothing is renamed (#137, D-392, D-393).
- **A thumbnail on each part's row in the review,** the picture its card shows, in the same file, in a 3rem square kept on a row with no picture. Decorative (`alt=""`), and a part another plugin flags is flagged there too: the class `cbuild-review__photo` takes `cbuild_part_classes`' answer, as its row does (#132, D-403). The deck's thumbnail, where it is its layer image, is also `cbuild-review__photo--drawn`, as its card is `cbuild-card__photo--drawn`, so a plugin that flags only a deck's layer image blurs it and leaves a photo sharp (D-398).
- **Smart swaps** (#135, D-394 to D-397):
  - the state route's answer gains `swaps`: on the review the same board for less, then each picked slot's part for less and the next better one; on a step its own pick's. Each is checked whole by the fit engine, in stock, with the change to the total it makes, tax, fee and build discount counted. The deck is never swapped;
  - **Rank in its slot**, a group on a part's Part specs and on each variation's: `_cbuild_rank`, a whole number, higher being better, which "better" follows; a slot with no rank goes by price. A variation with none takes its product's, and the filter `cbuild_part_rank` answers last;
  - in the builder: the same board for less at the top of the review, each slot's swaps under its review row and on the picked card, each a link that works without JavaScript; after a swap a notice says what it swapped, with Undo, which puts the build back, and focus goes to it, then back to the swap after Undo. A plain card is as tall as before (D-397);
  - **Offer smart swaps**, a switch in a kit's Build tab, `swaps` in `_cbuild_settings`, on by default and for a kit saved before 1.3.0; off, no swap is offered or shown. The filter `cbuild_swaps` answers after it;
  - the state route's `Server-Timing` to a shop manager names `cbuild-swaps`.
- **Shown in the builder** (1.3.0), a group of a kit's Build tab, Layout section: **Help me choose**, **Ready-build picks on cards** and **Ratings on cards**, kept as `guide`, `picks` and `ratings` in `_cbuild_settings`, each on by default and for a kit saved before 1.3.0, each box sending 0 unticked so a save without the field keeps the kit's. Off, the builder draws none of that feature and leaves no room for it; ratings stay off while WooCommerce's star ratings are. The filters `cbuild_help_me_choose`, `cbuild_card_picks` and `cbuild_card_ratings` answer last (D-409).
- **A place above the cards for other plugins** (1.3.0): `cbuild-step__above-cards`, an empty element just above a step's card list, which the builder renders on every step and never draws into, so another plugin's element there, such as a notice about the cards, stays through every redraw and comes in with the cards. Mature Content asked for it: its notice there adds 0.067 of layout shift to a width press on a phone, against 0.155 first in the step's form (#151, D-407).

### Changed

- **Development:**
  - The layout-shift browser tests can hold the state route's answer a second, as the demo's host takes, with a theme's header above the builder, and count the builder's own shifts (`tests/e2e/support/held.ts`, D-406).
  - CI's update job updates from every release from 1.0.0 on, and from 0.1.0 and 0.9.0, with `npm run upgrade:all -- --sample`: from every release it took 16 minutes (#144, D-414). `npm run upgrade:all` alone still updates from every release.
  - `npm run upgrade` and `upgrade:all` read an old release's own browser fixture from its tag file by file: from 1.2.0, `.gitattributes` keeps `tests/` out of `git archive`, so the update from 1.2.0 found no fixture and failed (D-414).
  - `npm run upgrade` runs every waiting job after the update, once no queue runner holds a batch. On a loaded machine an earlier release's runner still held its batch, WP-CLI's runner would not start beside it, and the five jobs listed were that batch's, so the update's own job for the grip was never run and the run from 0.7.0 failed (D-427).
- **Every step's cards put the part's picture beside its words,** in a square 5rem box, as the deck step's compact cards do: two to four times as many trucks, wheels, hardware and grip in a desktop's screen, and a phone's as before. The chosen card's tick sits on the picture's corner. The deck step's cards are as they were (#131, D-391).

### Fixed

- My builds and its compare keep their styles on a theme that dequeues WooCommerce's stylesheet, as Kadence and Storefront do. On a phone the compare's table scrolls in its own region, so every build is reached, with its columns, the Differs mark and the row tints, and each row names its build. A part's row on an order's page stays indented under its kit (D-450).
- Help me choose reads a budget as it is typed: "$150", "150.50", "1,000" and "1 000,50 $" are read, a decimal amount rounded to a whole one. A budget that is still no amount is left out and the builds say so: "Your budget was left out: type an amount, such as 150." It had been dropped with no word (D-433).
- After a smart swap a screen reader hears what it swapped once, from the notice that takes focus; the status says the build and its total alone (D-432).
- Smart swaps cost the state route no product loads: each part's rank is kept with what is kept of it, so the review with every slot picked answers in about 66 ms at 2,000 parts, where it took about 620 (D-434).
- A build Help me choose recommends, and a ready build's tile, shows its whole picture. A deck with a photo showed the shop's square thumbnail on its tile, the middle of the deck alone; a tile now takes the photo in the shop's single-product size, which WooCommerce never crops (D-461).
- A list the builder says is joined in its own words, in every language. In French the swap notice read "Échangé : wheels et .hardware.", from WordPress's own French for joining two, and three had a comma before "et". In English a list of three or more has no comma before "and", as the share card's "8.5″ complete: Deck, Trucks and Wheels" (D-460).
- A card's rating writes its average as the page's language writes numbers, "4,5 sur 5" in French, where it took the shop's separator for prices (D-435).
- "Build your own at" a width, under Help me choose's builds, asks search engines not to follow it, as every link into a build does.
- "Build a complete with this deck" reads on a theme whose row colours its links. In Add to cart's fill it takes the outline whatever its words, and words that read below 4.5:1 on its fill take Add to cart's, or black or white. On the demo it was cream on Add to cart's yellow, 1.20:1 (#149, D-416).
- The bar's Back and Next keep their own padding and size under a theme's rule for every button, so on a phone they stay beside the total. Storefront's button padding put them under it, and the bar was 259 px tall at the review on an iPhone 13; it is 206 (D-417).
- The bar's delivery and arrival lines at the review on a phone take no theme's paragraph margin. Kadence put 32 px under each, 64 px of a 198 px bar on an iPhone 13 (#150, D-417).
- A ready build's tile keeps its lines close under a theme's paragraph margin. A margin like Kadence's for its content's paragraphs made each tile 96 px taller (D-418).
- The builder's paragraphs, headings and lists keep their own spacing under a theme's margins for its content's words. A margin like Kadence's put 32 px under each line of the review, the guide's questions, a step's lead, the stage's words and the change panel, and the review's last line sat 144 px lower. On Twenty Twenty-Five the stage on a phone is 18 px shorter before a pick, since WordPress's margin for a figure no longer reaches it (D-419).
- A width pressed on the deck step no longer moves the step when its answer comes late, as on a slow host: the step's lead and "Help me choose" go at the press, as the answer takes them, and on a desktop the brand chips keep to their one line until they are folded again, where they had shown a second line for a frame or two. On the demo a width press counted 0.130 of layout shift on an iPhone 13 and 0.099 at 1440 by 900 (#147, D-405).
- A build Help me choose recommends showed its deck's layer image, where the deck has no photo, without the mark a card gives it, so a plugin that blurs a deck's layer image alone, as Mature Content does, left it sharp on the tile. The tile's picture is now `cbuild-preset__photo--drawn` where it is the layer image, a class named in HOOKS.md (D-408).
- My builds names each build on a phone. WooCommerce's small-screen styles hid each row's header, the build's picture and name, so a phone showed each build's total and buttons with nothing to say which build they were for (D-412).
- **A deck's card after a width is about 150 px again, not 230:** a deck sold in more than two other widths says how many, as "Also in 6 other widths", in place of listing them over three lines; one or two are still named. The stock sits beside the price where the line has room, and the deck's picture keeps its 7rem box on a theme that sets `img { height: auto }`, as Kadence and Storefront do, where an upright deck was drawn 211 px tall, and 1,500 px before the script ran. Under a theme's 129 px header, the first view after a width holds a whole deck on Twenty Twenty-Five, Kadence and Storefront (Cowork's 1.2.0 F31, #148, D-399).

## [1.2.0] - 2026-11-25

### Added

- **Builder page**, in a kit's Build tab, Layout section, under "Where shoppers find it": `builder_page` in `_cbuild_settings`, a published page that holds the kit's Builder block. The kit's page, "Build a complete with this deck", the cart's Edit build, My builds' Open and the state route's links go there, checked each time they are made; a page unpublished, locked or without the block sends shoppers to the kit's own page. A kit saved before 1.2.0 has none (#113, D-348).
- **Show "Build a complete with this deck" on its parts' pages**, in the same group: `start_button` in `_cbuild_settings`, on unless unticked. Off, the kit places no "Build a complete with this deck", and the next kit by menu order that offers the part may (#115, D-349).
- **Width guide**, a section of a kit's Build tab: up to twelve rows of a shoe size and deck widths, added and removed by keyboard, the builder's rows back with one box, or the guide hidden.
  - Typing in a row unticks that box, and a screen reader hears it. Without the page's script, rows typed while it is ticked are not saved, and the tab says so.
  - Kept as `width_guide` in `_cbuild_settings`; a kit without one shows the builder's rows as 1.1.0 did. Shoe sizes pass through `cbuild_kit_text` (`width_guide_shoe`), and `cbuild_width_guide` still answers last.
  - A hidden guide is gone from the page and from the state route's answer (#114, D-350).
- **Assembly time in business days**, beside the lead time in a kit's Build tab, Assembly section: `lead_days` in `_cbuild_settings`, a count or a range from 0 to 60, typed as "2-4", "2 - 4" or "2–4" and kept as "2-4", in any script's digits: "٢-٤" is kept as "2-4" (#142, D-375, D-389).
  - `cbuild_arrival_estimate` and `cbuild_delivery_line` get `lead_days`, `parts` (slot key to part ID) and `quantities` (slot key to how many one build takes) in their `$context`.
  - The order's `_cbuild_snapshot` keeps `lead_days` as sold. It is empty for a build that is not assembled.
  - Additions only: no key is renamed or changes meaning, and `schema_version` stays 1.
- **Not offered in the builder**, a box on a part's Part specs and on each variation: `_cbuild_not_offered`. Ticked, the part is left out of every kit as `cbuild_part_available` returning false leaves it out, and the filter still answers last; a variable product's box keeps out its variations. The part stays in the shop, and the Catalogue check lists it apart as `part_not_offered`, not as a fix (#116, D-351).
- **A settings document of its own:** a kit's settings from 1.2.0 on are `_cbuild_settings` (`schema/kit-settings.json`), which 1.1.0 never reads, so rolling back to 1.1.0 leaves every kit readable; `_cbuild_layout` keeps 1.1.0's keys. Its schema lets through a key it does not know, so a later release adds its settings there (D-354).
- **For other plugins** (#143, D-376):
  - a DOM event, `cbuild:rendered`, on the builder's element, bubbling, with the kit and the step, once the builder is hydrated and once after each answer it draws, never for a pick or a key before its answer;
  - `.cbuild[data-ready]`, the sign the builder has hydrated, for a script that loads after the first event;
  - the classes `cbuild-card`, `cbuild-card__control`, `cbuild-picture`, `cbuild__stage` and `cbuild-step`, named in HOOKS.md as API, with the last child of `.cbuild__stage` and the first of `form.cbuild-step` kept for another plugin's element through every redraw.
- **The deck step's time, placed:** the state route's `Server-Timing` header to a shop manager names the answer's phases after its time and queries: `cbuild-shelf`, `cbuild-cards` and, on the deck step, `cbuild-boards` (#125, D-365).

### Changed

- **`schema/order-snapshot.json` is open:** it closes no object with properties, as `schema/state.json` does not, so a plugin that checks `_cbuild_snapshot` against it accepts the keys a later release adds. 1.1.0's closed schema refuses a 1.2.0 snapshot, which has `lead_days`; check against 1.2.0's. The plugin's own tests still fail on a key the schema does not describe.
- **Site Health's "composed pictures" test** names the parts whose layer images have no resized copies, up to five, beside how to make them (#129, D-372).
- **`cbuild_builder_url`'s `$url`** starts from the kit's Builder page, where it has one, and the filter still answers last (#113).
- **Development:**
  - StrykerJS's floor on the builder's store goes from 90 % to 95 %, once tests took its score from 92.90 % to 98.99 % (D-379).
  - Markdown is linted with markdownlint-cli2 0.24.0 (`npm run lint:md`, in `npm run check`, CI, a workflow for changes to the docs alone, and the pre-commit hook). The docs' 183 findings are fixed, 67 bold lines among them now real headings (#111, D-345).
  - A `.gitattributes` keeps line endings LF and binaries binary, marks generated types and docs for GitHub, and makes `git archive` hold what the release zip holds; gate 19 keeps its export-ignore list equal to `.distignore` (#112, D-346). Gate 20 fails a merge's conflict marker left in a file (D-347).
  - Lighthouse CI takes the median of five runs a page, not three (#75, D-344). A browser test whose builder never sets its ready mark reports the page's errors and whether the Interactivity runtime finished loading (#93).

### Fixed

- In a kit's Build tab, a wrong Builder page, width guide or assembly time in business days is refused alone, and the kit's other settings are saved. One wrong field threw away all four, and the notice named them all; it now names the field refused and leads to it (D-385).
- A Build tab field that was not saved is marked where it is, by a border in WordPress's error red twice as thick as a field that saved (D-386).
- The Build tab's lists are as wide as their longest option, up to the field, so "Search in the steps" shows its options whole on a desktop (D-387).
- **"Build a complete with this deck"** on a theme that draws it as Add to cart's twin takes Add to cart's colour as its outline only where it reads at 4.5:1 against the page, else Add to cart's words, else stays the theme's own button: on Kadence with a light accent its words read 1.56:1. Focused, it shows the theme's own focus mark, whether an outline, a shadow or a background (D-377).
- **A press moves nothing when the state route answers late.** A width folds its question at the press, Next is asked ahead once it lights and shows its step at the press, and the lines a pick's answer brings or takes away (the estimate, each card's price against the pick, its recommendation, the ready builds) keep or give up their place at the press. Held back 800 ms, a width, a deck, Next and a truck now shift nothing on a desktop or a phone; on a phone a width shifted 0.100 and a deck 0.124 (Cowork's 1.1.0 F20, #118, D-355, D-356).
- **The bar on a blank build** holds no empty line for the estimate, which can't have one yet. The deck step's first view after a width now shows four whole decks at 1440 by 900 on Kadence and two on Twenty Twenty-Five; the empty line had covered them. The line appears at the first pick's press, so the estimate its answer brings still moves nothing (D-374).
- **A pressed deck's board** is drawn at the press, once its image is decoded, while the rest of the picture keeps its cue until the answer; a deck the answer refuses is put back, and the error summary says why (#121, D-357).
- **A mouse press before the script ran** now goes through: one that went down before the builder's script ran, and came up after, was lost (Cowork's 1.1.0 F22, #120, D-363).
- **A 10 s limit on the state route.** A request that hung kept the builder busy until the browser gave up. Now the step keeps what it shows and says "The shop did not answer in time. Try again in a moment.", in the page's language. A width pressed when the limit or the rate limit stops it asks the width question again, with focus on the width pressed (D-364).
- **On a phone held sideways** the board is now drawn at 299 by 76 px or more (400 by 100 on most themes), beside the picture's heading and its side buttons; it was 47 by 13 under them. The heading no longer sits over its side line (#119, D-359).
- **The deck step after a width** drops its "Start with a width" line, and Sort sits on the brands' line, so a desktop's first view holds a whole row of decks or two (#122, D-360).
- **The phone rail** keeps the page's gutter at either end where the row has room, and the current step's name sits above the rail's border on Kadence (#123, D-361).
- **A search or chips that list nothing** show no Sort and no "Showing 0 of 0", with the script and without it (#124).
- **Each step opens on its part's side of the board:** the hardware step now shows the top, where the bolt heads are drawn, as the grip tape step does, and the other steps and the review show the underside. A turn lasts until the shopper changes step; it was kept on every later step (Cowork's 1.1.0 F27, #127, D-367, D-368).
- **The side is chosen with two buttons,** Underside and Top, the side shown pressed, filled, bold and ticked. The one button read "Show the top" whichever side was shown, and looked the same either way (Cowork's 1.1.0 F28, #128, D-369).
- **A grip with no spec in the index, or wheels with none,** now get their layer image's resized copies at the sizes the picture draws them, and the board's top draws the grip from its WebP copy. They got none, so the top loaded the full-size image, and neither "Read every part again" nor Site Health saw it (Cowork's 1.1.0 F29, #129, D-371).
  - The update to 1.2.0 queues the index job of each such part, so the copies are made in the background with nothing to press (D-373).
  - The jobs are due five minutes after the update, so a queue runner the earlier release had already started can't claim them and run them with its own code, which made no copies (D-378).
- **A compact deck card** keeps 16 px or more between the deck and its words, the builder's gap; it kept the theme's smallest step, about 7 px, and the words pressed against a tall deck. The cards keep their rows (#130, D-377).
- **"Build a complete with this deck" is the theme's own button,** the page's second one. It carries `wp-element-button`, so a block theme such as Twenty Twenty-Five draws a button, not an underlined link, and it takes Add to cart's font weight and height. Where the theme draws both buttons alike, as Kadence does, it is outlined in Add to cart's colour (#133, D-377).
- **The builder's muted words keep 4.5:1** on a theme whose text is already near it, as Storefront's is: "Total", "Show the parts", the deck step's lead, a ready build's description and the picture's side line now read at 4.5:1 or more; they read at 2.95:1. Every other theme's look is unchanged (D-380).
- **A build's Add to cart keeps the cart in the session** before the add answers, so a cart page opened straight after holds the build; it read empty while WooCommerce saved the session at shutdown (#108, #51, D-352).
- **The phone bar is whole at first view** on a page that holds the kit's Builder block under its title: on Kadence and Storefront up to 59 px of it was under the screen's foot once a part was picked. It now sticks from the builder's top, not the panel's (D-382).
- **"The shop did not answer in time"** and the rate limit's words are drawn over the bar, in the panel's column, so a phone scrolled to the card pressed sees them, and nothing moves as they come. They were drawn at the builder's top, off the screen, and at full width with no gutter (D-383).
- **The full-width builder keeps the page's gutter on a phone:** the picture, its heading and the bar's total and buttons sit as far from the screen's edge as the step's words, the theme's own padding and never under 16 px. They were 7 px from the edge on Kadence and 10 px on Twenty Twenty-Five (D-384).
- **"Build a complete with this deck" lines up** with the quantity and Add to cart on Twenty Twenty-Five, where WooCommerce's add-to-cart form block set it 4 px in (#133).
- **In Firefox, a card focused from the keyboard** after a press of the dimmed Next is scrolled clear of "Choose your deck first.", and of the limit's words, over the bar. A card whose foot fell under the words, above the bar, stayed partly covered (D-388).

## [1.1.0] - 2026-11-24

### Added

- **The motion** (spec: Milestone 11; D-305):
  - The deck settles onto the stage, the trucks and wheels slide on, a swapped part settles, the stage's photos close over a part removed, the grip lays down nose to tail, the board turns over like a card, the total counts to the new amount, the panel slides the way the shopper goes, and Add to cart sends the board toward the Mini-Cart.
  - Each moves `transform` and `opacity` alone and is cut short by the next press.
  - Under reduced motion or the kit's subtle, each is a fade of 150 ms or less (D-256), and where the browser has no view transitions a step changes at once.
  - The state route's view carries `money` (the total in minor units and the currency) for the counting total (D-257).
- `--cbuild-grip-size`, a CSS custom property the builder sets on the top's grip layer: its sheet's size against the deck (F18, #103, D-307).
- `--cbuild-panel-shift`, a CSS custom property read on `:root`: how far, and which way, the panel slides as a step crosses over (`16px`).
- **Motion**, in a kit's Build tab, Layout section: `motion` in `_cbuild_layout` (`schema/kit-layout.json`), `playful` or `subtle`. A kit saved before 1.1.0 is playful. On subtle the builder's root has `cbuild--subtle` (spec: Settings, D-256).
- A `Server-Timing` header on the state route's answers to a shop manager: the route's time and its queries, to measure it on a real host (#90, D-304).
- **A deck swap that answers at once** (D-308):
  - A deck's board image is fetched while the pointer rests on its card, a pick made by a press, a tap or a click asks the route at once (the arrows still wait 150 ms), and the old board stays whole until the new one's image is decoded, at most a second.
  - A pick that keeps the shopper 300 ms dims the picture with a line running along its foot (the dim alone under reduced motion), and the picture has `aria-busy` while it waits.
- The state route's `options[].board`: on the deck step, the board each deck would draw alone (its width, length and deck layer), or null (D-308).
- **`cbuild_composed_layer`, a filter for each part's layer in the composed pictures.**
  - `cbuild_composed_layer`, a filter that draws each part's layer in a build's composed pictures as it is, blurred or left out, asked for each use (`cart`, `share`, `email`), so another plugin can blur a flagged deck on the share card a link preview shows to anyone and leave the shopper's cart and emails as they are.
  - The answer is in the picture's name, so a flag set after a picture was drawn draws it again, and the one before is no longer shown (Cowork's 1.0.0 review, F19; #105; D-309).
- `cbuild-preset__photo`: a ready build's tile picture takes the `cbuild_part_classes` of each of the build's parts, merged, so a flagged deck blurs the tile that shows it (F19, #105).
- The state route's `picture.items[].large`: the part's photo uncropped, at the shop's single-product size, or null (#82, D-303).
- **Show ready builds**, in a kit's Build tab, Presets section:
  - `show_presets` in `_cbuild_layout` (`schema/kit-layout.json`), on unless unticked.
  - A kit saved before 1.1.0 shows its ready builds.
  - Off, "Start from a ready build" is hidden on the page, each of the state route's `presets` says `shown` false, and the ready builds are kept as they are (#104, D-315).
- `cbuild-chips__more`, `cbuild-chips__more--idle`, `cbuild-chips__chip--past` and `cbuild-chips__options--row`: the brand chips' "N more", its state with nothing to open, a chip past the row, and the brand row (#98, D-314).
- The state route's `presets[].at`, each ready build's place among the kit's, the value `cbuild[preset]` takes, and `presets[].shown`, whether the builder shows its tile (#104, D-336).
- `cbuild-cards--compact`, on the deck step's card lists, and `cbuild-card__photo--drawn`, on a card's picture drawn from the deck's layer image (#99, D-322).

### Changed

- **Compact deck cards** (Cowork's 1.0.0 review, F14; #99; D-322): the deck step's cards show the deck small and upright from its layer image (or its photo), then its brand, name, price and "Also in…" or "Only in…", two columns on a desktop so six show at once, one on a phone.
- **The brand chips in one row** (Cowork's 1.0.0 review, F13; #98; D-314):
  - On a desktop the brand chips sit in one row under the search, the brands with the most parts first, and "N more brands" opens the rest in place with focus on the first new chip; a chosen brand always shows, phones keep the Filters fold, and without JavaScript every chip shows.
  - The row is one line from the first paint, so folding it moves nothing.
- **Only whole ready builds are offered** (Zach's R1; #104; D-315):
  - A ready build with a part that's gone, sold out or no longer fits is left out of "Start from a ready build", and the state route's `presets` lists it with `shown` false, at its place as before (D-336); the Catalogue check still lists it as `preset_broken`, and a `cbuild[preset]` link still opens it, its refused part named in `refused[].message`.
  - This replaces D-151's note on the tile.
- **Next waits for a pick** (Cowork's 1.0.0 review, F15; #100; D-310):
  - Until the step has a pick, the footer's Next is dimmed and `aria-disabled`, still in the tab order, and a press says what is missing beside it ("Choose your deck first.") instead of reloading the step with an error summary.
  - A step that needs no pick is never dimmed, and without JavaScript the form is sent and answered as before.
- **A phone rail that shows the whole build** (Cowork's 1.0.0 review, F16; #101, D-330):
  - On a phone every step is in one row that never scrolls, the step shown with its name and the others as numbered pills, 44 px across, each with its name as its tooltip and for screen readers.
  - From 26rem the name sits in its pill; narrower, under it.
  - This replaces D-270's three steps; the desktop rail is unchanged.
- **Grip is its whole sheet** (Cowork's 1.0.0 review, F18; #103; D-307):
  - A grip's layer image is the sheet shot flat from above, drawn once on the board's top at its real size (`grip_width` by `grip_length`, 9 by 33 in where none is given), centred on the deck and cut by the deck's outline, under the bolt heads, so a printed sheet's artwork shows.
  - Its save check asks for two pixels to the millimetre of the sheet, 458 px across or 1,677 along, with no transparent corners.
  - The state route's `picture.top` gives the grip the sheet's box.
  - A 1-inch swatch saved under 1.0.x is still repeated nose to tail.
- A step's crossing no longer animates the size of the panel or of the rail's current step: they take their new size at once and their content slides by transform, so every moment runs on Chrome's compositor (D-306).
- The state route's `currency.decimal_separator` and `currency.thousand_separator` are plain text with no HTML entity, as `format` is; a shop that set `&nbsp;` gets the character (#87).
- The builder asks the state route for its view alone (`_fields=view`), about half the bytes on a long step; the route's answer is unchanged for anyone who asks without it (#89, D-302).
- A chip's spoken label and Show more's status name no part: "Hoser, 9" and "30 more shown, 60 of 88." (#84).
- Development: up to three checkouts each run their own pair of sites (`tools/lane.sh`, D-311); /verify measures the integration suite's lines with pcov, about 2.7 times faster (D-312); `composer hooks` turns on a pre-commit hook that fixes formatting on staged files (D-313).
- Development: the newest leg runs WooCommerce 11.3.1. Its Store API session guard's PHP 8.5 deprecation (woocommerce/woocommerce#71224) is let through for the one checkout request that meets it, and every other deprecation still fails the suite (#95, D-332).
- Development: CI runs the newest integration suite in three shards, and `Integration (newest)` checks that they ran every test class once and still applies the 95 % line floor to both suites together (D-323).
- Development: `composer focused` (`tools/focused.sh`) runs only the integration and browser tests that cover what changed, and says why, before the full /verify; `--dry-run` prints the commands (D-324).
- Development: the paint and motion speed tests start once WordPress's emoji polyfill is done with the page; the budgets are unchanged (#49, D-325). axe reads the error summary in Firefox again (#36, D-326).

### Fixed

- Where motion is reduced or the kit's Motion is subtle, a slow answer dims the board by a short fade alone, with no running line.
- Updating from 0.7.0 or later through the upload screen no longer stops on the composed pictures: a request still running the old release builds them as that release did (D-208).
- On a phone held sideways, Show the top sits beside the stage's heading, so the board keeps a row of its own and is never drawn under the button.
- A pick no longer moves the step's cards: the step's recommendation still comes first once it, or another card, is picked, rather than the cards going back to best sellers and name, and a tie is broken by the parts' IDs (D-340).
- On Storefront in Firefox, Show the top was drawn under the board and a pointer could not reach it: the theme's rule for a figure no longer takes the picture's grid away (D-321).
- The step's cards no longer move up as the builder loads: the search's and the chips' submits, there for a page with no script, are out of the flow from the first paint where the script will run, and come back if it never does (#107, D-331).
- If the builder's script never loads, the brand row shows every brand after 4 s rather than its first line alone, and the line that says a picture is on its way stops after four runs, the board staying dimmed (D-328).
- A theme's own styles for fieldsets, buttons and headings, such as Kadence's, no longer box the builder's questions, fill Filters and Show the top, show Filters on a desktop or push the step's heading down (Cowork's 1.0.0 review, F11; #96; D-321).
- Board size keeps the board at 60 % (large) or 50 % (balanced) of the width on every desktop screen, and the panel's contents stay 40rem wide at most (F12, #97, D-321).
- On a phone, Show the top no longer covers the board's tail: the button has a row of its own under the board on the stage at every width, kept while there is no top so nothing moves (Cowork's 1.0.0 review, F17; #102; D-320).
- After a new width, the picked deck moves to its look in that width, and the status says so: "Hard Hat is now 8.5″." Where the look isn't made in that width, the pick stays and its card says "Picked in 8.25″. Not made in 8.5″." (#81, D-301).
- A mouse press held while the builder hydrates goes through, on Chromium and WebKit (#80).
- On a desktop in WebKit, a panel scrolled while the builder hydrates stays where the shopper left it, rather than going back to its top (#94, D-333).
- A search or chip that lists nothing says so alone; the fit sentence is for a list the rules empty (#83).
- A deck with no layer image shows its photo in the board's place, at the board's size and uncropped, with the other parts' labelled photos under it on a desktop; on a tablet or a phone the stage scrolls with the page until there is a part to show (#82, D-303).
- A slot's label inside a sentence no longer needs mbstring's case functions: without them a letter outside ASCII keeps its case, and a new grep gate holds every such call to a fallback (#72).
- A ready build whose part the kit no longer offers opens on one line for its slot, naming the part as its tile does (#85).
- A build link keeps a `nofollow` the site or another plugin set, through WordPress's robots and through Yoast (#88).
- "Back to the shop" and "Sign in to save this build" have a phone's 44 px target (#86).
- Until a build's share picture is drawn, a link preview no longer shows the photo of a deck another plugin blurs or leaves out of it, and the cart and My builds no longer stand the deck's photo in for a picture that blurs it (#106, D-309).
- On Kadence and Storefront, Next is dimmed until the step has a pick, also while it has focus or the pointer is over it: the theme's rules for every button had kept it lit (#100, D-310).
- On a kit's own page, a deck shown by its photo stays in its place on the stage: the photo no longer runs under the deck's caption or the other parts' tiles (#82, D-303).
- On a phone, what a press of the dimmed Next says sits above the bar and no longer covers the total's estimate (#100, D-335).
- On a phone and a tablet, Show the top sits under the board on Kadence and Storefront too, and the labels of the parts with no layer image are under the board, as on a desktop (#102, D-320).

## [1.0.0] - 2026-11-20

### Added

- **The specs CSV's `layer_image` column.**
  - An export writes the file name of each part's own Layer image; an import sets it by attachment ID or file name, held to the Layer image field's rules, with a refusal in the field's own words.
  - An empty cell leaves a product's image as it is and gives a variation its parent's.
  - WP-CLI's `cbuild specs` takes it too (D-287).
- Message codes for parts a step hides because the kit can't supply the riser they need (D-245): `riser_not_in_stock`, `riser_no_bolts` and `riser_no_slot` on wheels, and `riser_bolts_short` on risers.
- The `bearings_included` spec on wheels, in Part specs and the CSV. Wheels that carry it fill the kit's Bearings slot, and R5 blocks a separate bearing with the code `bearings_included` (D-246).
- **The state route's `shelf`:**
  - The current step as cards, one per look, with the chips, the deck's width question, a page of 30 and the sold-out looks (D-264).
  - The route takes `width`, `chips`, `q`, `sort` and `from` for it, and a build link carries them as `_width`, `_chips`, `_q` and `_sort`.
  - A search is ranked by Creative Search where it answers `csearch_ranked_ids`, and matched by the builder otherwise (D-248).
- **The deck step asks the width first, and steps get search, chips, a sort and pages.**
  - The deck step asks "What width do you ride?" first, one button a width with how many decks it has in stock, and lists that width's decks; a build that holds a deck starts at its width.
  - A step with more than 40 parts has a search box, one with more than 12 has chips, and every step has a sort, a page of 30 with "Show 30 more", and its sold-out parts folded under "Show N sold out".
  - Each works without JavaScript; with it, the step changes in place and focus stays on the control used (D-266).
- `--cbuild-bar-size`, which the builder sets on the page's root to the bar's height while the bar sticks over the page.
- On the state route, each look of the `shelf` names its product (`name`), its `brand` and what tells it from the product's other looks (`look`), and an option's `delta` says its `change` as a card does under the full price (D-249, D-273).
- **A kit's page takes the page's width (D-274).**
  - In a block theme it takes a template of the plugin's, "Skateboard kit", which the shop can edit in the Site Editor; in a classic theme the builder sits before the product's summary, whose title and form go.
  - The builder prints the product's name as the page's h1 where it takes the theme's title's place, and has a link back to the shop.
  - The Builder block gains `title`, and a block with no kit on a kit's page is that kit's.
- `--cbuild-top`, for a theme's sticky header to keep the stage and the panel clear of it, `--cbuild-stage-height`, the stage's height on a phone, and `--cbuild-stage-size`, which the builder sets to how far down the screen the stage reaches, so a control in focus is scrolled clear of it.
- A signed-in customer's deck step opens on the width of the deck in the build they saved last, where the kit offers it; a width asked for, or the deck the build holds, comes first. Nothing is stored for it (spec: The deck's width first; D-242).
- **A search that lists nothing says why and offers the way on:**
  - "No 8.25″ decks match Rascals. Rascals comes in 8.5″." with a button to each width; "2 parts match, but they don't fit your build." with See why, which opens the hidden parts; or "No trucks match zzz." with Clear search.
  - The state route's `shelf` gains `elsewhere` and `hidden_matching` (spec: Search).
- **A saved build that has changed says what changed when it is opened.**
  - A saved build that has changed since it was saved opens from My builds on "Your build has changed" before its review: each part gone, sold out or no longer fitting, with the closest part that fits in its place; each new price, "Independent 149 trucks: $59.00 when you saved, $64.00 now"; and the total then and now.
  - Use these takes the replacements to the review, and Choose myself opens the first changed step.
  - Save build keeps each line's price and the currency beside the picks; a build saved before 1.0.0 shows the parts alone (spec: A saved build that has changed; D-254, D-278).
- **A kit's Build tab has a Layout section:**
  - The stage on the left or right of a desktop, the board large (60 %) or balanced (50 %), and the steps' search, Creative Search where it is active or the builder's own always.
  - It is kept in `_cbuild_layout` (`schema/kit-layout.json`); a kit with none has the defaults (spec: Settings; D-255).
- **The state route's answer gains four fields.**
  - The state route's answer gains `photo` on each card and picture item, whether its image is the part's photo or its layer image, `bearings_included`, `currency` (how the shop writes a price, for milestone 11's totals) and, for a build link carrying `_saved`, `reopened`: what changed in a saved build and its prices then and now.
- The Catalogue check says which variations share a photo, and so a card, in a list of its own (`look_shared`, D-281).
- The risers step says why it appeared: "Your 58 mm wheels need ¼″ risers with these trucks."
- A step lists 500 looks at most, page by page, as a reload keeps; search and filters narrow past it.
- On a phone the step's filter chips fold behind a Filters button, which says how many are chosen, so the cards come first; without JavaScript they show as before (spec: Phone).
- The picked card is followed by its sizes, "Size for Retna Cruiser, Mint", where nothing in the build decides the size, as wheels' diameter. Each size is a pick of the step; the route's looks gain `sized` (spec: One card per look; D-279).
- "Build a complete with this deck" after a deck's add-to-cart form opens the first kit by menu order whose first slot offers it, with the deck picked and its width with it. `cbuild_start_button` chooses the kit, moves the button, words it or turns it off (spec: Ways in that skip the hunt; D-253).
- **Rider builds:**
  - A preset's tile shows a rider photo set on the preset, else the build's composed picture once made, asked for as a page asks; the deck's photo until then.
  - Presets gain an optional `image` in `schema/kit-presets.json`, and the Build tab a Photo field with the media library's modal (D-252).
- "Not sure of your width?" under the deck's width question opens a guide by shoe size, after Skate Warehouse's deck buying guide, without JavaScript; `cbuild_width_guide` gives a shop its own rows (spec: The deck's width first).
- A wheel card over the trucks' limit says the riser it needs, "Needs ¼″ risers with your trucks", in place of "Fits, with a note"; each finding in the state route's answer and in the `check-build` ability's `problems[].messages[]` gains `short`, that label or empty (spec: Risers).
- Wheels sold with their bearings take the bearings step off the rail, and the review says "Bearings: Included with your wheels", changed with the wheels. "Add risers" under the review's parts opens the risers step when nothing asks for it (spec: Bearings, Risers, The review; D-246, D-276).
- A skip link, "Skip to the step", is the builder's first stop; the first deck is at most eight presses after it. "Show 30 more" says how many it added, and below 320 px the stage scrolls with the page (spec: Accessibility).

### Changed

- On a phone and a tablet the stage is about a third of the screen, as the prototype's, so the step starts in the first screen (D-284).
- The footer says "Total" over the sum (D-285).
- A heading the builder moves focus to is not outlined by a theme that outlines anything in focus; the error summary keeps its ring.
- **The Builder block is full width unless the editor chose otherwise.**
  - The Builder block is full width unless the editor chose otherwise (its `align` defaults to `full`), so a page's builder has its stage beside its steps on a desktop rather than above them in the theme's column.
  - The editor's alignment, spacing, colours and font size now reach the page, as they reach the editor; until 1.0.0 the page left them off (D-283).
- A part card with no photo shows the part's layer image, uncropped, and the chosen card is marked by a tick and a thicker border in place of the radio's circle (D-282, #68).
- The parts table gains `look` and `card` columns (schema version 7, D-289).
- The state route's `currency.format` is plain text, its space a no-break space, not `&nbsp;` (D-290).
- **The builder takes the prototype's layout (D-268 to D-271).**
  - A row of steps across the top; the board on a stage with "Your board" and the side it shows, and "Pick a deck to start" before a deck; the step beside it in a panel that scrolls on its own; and a footer pinned under the panel with the total, the estimate, Back and Next, or Add to cart.
  - On a phone the stage stays at the top, the rail shows the step before, the step shown and the step after, and the footer is the bar.
- The step's heading says its question, such as "Choose your deck", with its help under it; a screen reader hears the count first, and the page's title keeps it (D-269).
- Each row of the review shows the part's price and a Change button. The assembly switch is on the review.
- `--cbuild-card-width` defaults to `13.5rem`.
- **The prototype's card:**
  - The photo large, the brand, the product's name and the look's (such as "Mint"), the full price large, and under it, once the step has a pick, "+$12.00 over your pick", "Same price", "$8.00 less" or "Included".
  - A deck card names its other widths, "Also in 8″ and 8.5″".
  - On a phone the photo sits beside the words (D-249, D-273).
- CI runs the newest leg's other browser engines, projects, updates and visual snapshots as five jobs beside it, so a full run takes about 30 minutes rather than 95 (D-258).

### Removed

- The summary beside the steps, and with it `--cbuild-summary-width`, which set its width. The footer holds the total and the parts at every width (D-271).
- The phone bar's small picture of the board: the stage stays in view above the step.

### Fixed

- **The builder no longer holds the page for long as it starts:**
  - Each of its pieces starts in a task of its own, where the whole builder took one, which on a slow phone blocked the page for over 200 ms (D-296).
  - Its markup and behaviour are unchanged; the root element is no longer itself an Interactivity region.
- Layer image renditions are saved at their own quality, so another plugin's image quality setting cannot fail them, and a rendition that fails no longer stops the others: the part is drawn from its WebP copy or its full-size file (D-286).
- **The builder's stylesheet and script are asked for as 1.0.0.**
  - The builder's stylesheet and script are asked for as 1.0.0, so a browser or a page cache no longer serves 0.6.0's against this release's markup: the block's `block.json` still said 0.6.0, which WordPress writes on them as their version.
  - A gate holds it to the plugin's (the auditor's M10 review, 5).
- On a phone and a tablet, the control in focus is never behind the stage at the top of the screen: the page keeps room for it as it does for the bar, going back up a step and after Next (WCAG 2.4.11; the auditor's M10 review, 1).
- Enter in a step's search searches it at the width shown; it pressed the narrowest width's button (the auditor's M10 review, 2).
- Typing in a step's search no longer loses letters while an answer is slow: a key drops the answer asked for before it (the auditor's M10 review, 19).
- The Build a complete button's link carries `rel="nofollow"`, a deck's page reads only what is kept of the kit's decks, and a shop's `slot` in `cbuild_start_button` is the one picked (the auditor's M10 review, 3, 4, 11).
- Past the state route's rate limit, the step keeps what it shows and says when to try again: "Too many requests. Try again in 20 seconds.", from the route's own answer, which now names the wait (spec: Search, the rate limit). A 429 that says nothing still sends the form.
- On a tablet the board is turned on the stage as on a phone, so it fits the strip on top (D-280).
- On a theme with no colour presets, the rail's current step and a pressed chip read: their words are painted in the colour on the accent. The rail, cards and ready builds take no list numbers or indent from the theme (D-280).
- The deck step shows only its width question until a width is picked.
- **French:**
  - Names no longer follow « de » (« Annuler la suppression du montage %s », « Voir la fiche du produit %s », « Partir du modèle %s »), the bar says « Planche complète dès environ », My builds names the « Récapitulatif » step, and a card's fit label has a sentence per case, so English now has "Fits your %s deck" and "Recommended for your %s deck" of their own (Cowork; #65).
- CI stops an apt-get a timed-out Playwright install left, and repairs dpkg, before the next try (#64; D-224).
- The builder draws its own radios, a ring in its text colour on its own ground and a dot once picked, so an unpicked card no longer looks filled in on a dark theme. With forced colours the browser's radio is drawn (Cowork; #68).
- In HTML emails a kit with no photo of its own has no placeholder image on its line, alt "Placeholder", above the build's picture (Cowork; #69).
- My builds' Undo says what it undoes, "Street setup is deleted. You can undo this for 15 minutes.", since a theme can show WooCommerce's notice far from it, and the deleted build is kept for Undo 15 minutes at most (Cowork; #66, #67; D-275).
- The step rail says each step in one sentence, "Deck, done: Katie", "Trucks, current step", "Wheels, to come", where a screen reader heard the label and its state run together. Once a step has a pick, the next step is a link in the rail (spec: The step rail).
- Focus stays clear of the bar however many lines the bar takes, on a phone and in a narrow column on a desktop (D-272).
- On a phone, Next stays under the thumb when the first deck's answer arrives while the shopper is at the end of the step (D-267). In Safari too, where a pressed button takes no focus: the control under a press is kept in place first.
- Right to left on Kadence, the rail, the cards and the ready builds no longer take the theme's indent for a list.
- In Safari, Show the top turns the board when the top of the picture is scrolled off the screen. The press focused the picture, which scrolled it into view and moved the button from under the pointer.
- Part specs opens Sold in sets for any part in a slot that takes more than one unit, so a riser's Number in a set is filled in and the riser is offered (Cowork; #61).
- Saving a kit whose presets are unchanged and name a part the shop hides no longer says the presets were not saved. The Build tab says which preset holds which part, and the presets are kept as they are (Cowork; #62).
- Clear search, or Enter, pressed within the moment a search waits after typing, no longer has the search put back after it.
- A specs sheet exported and imported again keeps each part's own layer image without looking it up, so another image with the same file name no longer refuses the row, and 2,000 rows plan in under a second.
- A deleted build's Undo copy leaves the session once it is read past its 15 minutes.
- The state route answers inside its 80 ms budget again on a site with no persistent object cache: each part's look and card are kept beside its facts (D-289).
- The Layer image field's button names its part, "Choose an image for Wheels, Mint", so a page of variations has buttons of distinct names.
- A layer image named in the specs CSV is found among any number of images whose file names hold its name; the lookup stopped at 20.
- A layer image rendition that fails in its quality or resize step is logged as that step, not as the save.
- A Catalogue check's list of IDs reads as a list, "11, 12 and 13", in the site's language.
- The cards of variations that show their parent's layer image read the parent once between them.
- Site Health's Catalogue check test no longer works out which variations share a card, which it never counted.
- The Catalogue check's table and a kit's Build tab read their products in a fixed number of queries, however many rows they show.
- Counts said in Site Health, the import's progress and the saved-builds limit use the language's plural forms.
- A customer's saved builds are read to the most kept (100), and a save past it is refused by the table itself, so two saves at once can't both pass.
- A pressed filter keeps its line in the accent colour under the focus ring.
- Once a deck width is chosen, the step shows it as its first line with Change, which opens the widths again, and focus goes to that line; it listed every width.
- The step's search hint names one of the step's brands: "Brand or graphic, like Rascals".
- On a variable deck's page, "Build a complete with this deck" opens the variation chosen in the product's form; it opened the first in stock.
- On a phone, the width guide, the parts that don't fit and a card's link to its product page are 44 px targets.

## [0.9.0] - 2026-11-18

### Added

- `--cbuild-focus-contrast`, the focus ring's light bands, `#fff` (D-229).
- **Undo after Delete on My builds:**
  - The notice is followed by an Undo button, named for the build, a form that works without JavaScript.
  - The build comes back as it was, its parts, name and dates, even with a part gone since, and a second press makes nothing more (Cowork's 0.8.0 review, F3; #55; D-231).
- French (Canada), complete: `languages/creative-skateboard-builder-fr_CA` as `.po`, `.mo`, `.l10n.php` and the editor script's JSON. `composer i18n:check` requires it, and the copy gate reads it (D-233).
- `npm run upgrade:all`: the update from every published release, each with its own kits, parts and, from 0.8.0, a saved build made on it by that release, read back by this one (D-232).
- On a phone, the bar gives the estimate under its amount while one is given, "Complete from about $207.96", as the summary does on a wider screen: the summary is in the shut parts sheet there. (Cowork's 0.8.0 review, F2; #54; D-230).

### Changed

- **The focus ring has two tones.**
  - The focus ring has two tones, a dark outline between light bands, so it is seen on a dark theme and a light one alike, and it wins over a theme's own focus style on a button or a link. `--cbuild-focus` sets the outline as before, now `#000` where it took the theme's contrast colour, which a dark theme can have dark too (Cowork's 0.8.0 review, F1; #53; D-229).

### Fixed

- The test sites run WordPress 7.1.5, the release shops now run, and never update themselves: CI's 7.1.4 site updated itself in a run and was in maintenance mode under a test (D-235).
- On a network, the must-use file is written only for a network admin in wp-admin, never on admin-ajax.php or for a visitor, and a copy whose line endings changed is not written again (Cowork's 0.8.0 review, F5; #57; D-226).
- The order's picture has a short alt, "The build, as drawn", on the order's page and in HTML emails, since its parts are listed under it (F4; #56).
- The Build box says "No specs" for a part with none, not "None kept" (F6; #58).
- The millimetre unit can be translated: its msgid held PHP's escape for the no-break space (D-228). The Build tab's warning names the Part specs field "Number in a set", as the panel does.
- The canary's cart test reads the Edit build link's attributes in any order, as WordPress trunk prints them (#43; D-227).

## [0.8.0] - 2026-11-17

### Added

- WordPress's privacy tools find saved builds: the exporter and eraser `creative-skateboard-builder`, "Saved builds". A deleted account's builds go with it, and the suggested policy text says what is kept (D-220).
- On a network, a must-use file that drops a deleted site's tables and deletes a deleted account's saved builds on every site, where the plugin is not loaded too, with a Site Health test, `cbuild_network`, when it cannot be written (#8, D-220).
- The build's picture under the kit's line on the order's page and in the HTML emails, with the build in words as its alt text and alone in plain-text emails; the lead time and returns notice after the emails' order table; and the parts indented under their kit (D-221).
- **Saved builds (D-217).**
  - A signed-in customer saves the build at the review, named or not, and finds it under My builds, a new My account endpoint (`my-builds`), with its picture, its total today, the date it was saved, and Open, Rename and Delete.
  - Open goes back to the builder at the review, checked again, and Save build there updates the same build (`cbuild_saved`, read for its owner alone).
  - A visitor signed out gets a link to sign in that comes back to the build.
  - Up to 100 builds a customer.
  - The forms carry a nonce each and work without JavaScript.
- The option `cbuild_endpoints`, which makes the rewrite rules again once when the plugin's account endpoints change, so My builds answers after the update.
- **The Build box on the order screen.**
  - The Build box on the order screen, with HPOS on or off, for users with `edit_shop_orders`: each build by slot with the part, its SKU and its specs as sold, how many boards and whether the shop assembles them, and the build's picture.
  - It says where the order's lines no longer match the build: a part's line removed, a quantity changed, a line added again without the build's details, or a kit's line with no build behind it (D-219).
- **The assembly ticket:**
  - A page of its own that prints one board to a page, with the order's number, the customer, each slot's part and SKU with the specs that matter at the bench, the customer's note and a tick box per step.
  - The Build box's "Print assembly ticket" opens it, behind `edit_shop_orders` and a nonce, with no PDF (D-219).
- The bulk action Print assembly tickets (`cbuild_print_tickets`) and the Assembly column (`cbuild_assembly`) on the orders list, with HPOS on or off (D-219).
- The refund help in the Build box: Restock refunded items covers a whole refund, so where the grip is already applied the unused parts are refunded first with it ticked, and the rest in a second refund with it cleared (D-219).
- The filters `cbuild_ticket_specs` and `cbuild_ticket_steps`: which specs the assembly ticket shows for each slot's part, and the steps it lists with a tick box each, so a workshop can change either without a template (D-219).
- **The state route's `total.estimate`:**
  - What a complete board would cost with each slot's recommendation in it, priced as the total is, while a recommendation fills a slot; null otherwise.
  - The summary says it under the total, "A complete board from about $184", and the status region says it with each pick (D-213).
- The state route's `picture.top`: the board seen from the top, from the deck's own layer image's outline, with the grip filled into it nose to tail, a bolt head at each hole from the hardware's layer image, and the wheels at the edges (#46).
- **The board turns over (#46).**
  - The picture and the phone bar draw its top beside its underside and show one side: the grip tape step the top, the others the underside, and a button by the board, "Show the top" with `aria-pressed`, turns it on any step with JavaScript, after which the shopper's side is kept.
  - The board turns over where motion is allowed, and the picture's description says which side is shown.
  - The top's layers set `--cbuild-image` and `--cbuild-mask` for the stylesheet.

### Changed

- **Nothing is picked for the shopper (#45, D-213).**
  - After the deck, each later step labels its recommendation and picks nothing; the board, the total, the state route's `total` and `creative-skateboard-builder/price-build`'s `total` count only what was picked, with the board with each recommendation in it as `total.estimate` in both; `creative-skateboard-builder/check-build` says a required slot with no pick is a problem and the build not `ready`; and the review and the cart need every slot the kit requires picked.
  - Each step's parts are checked against the picks alone.
  - A card with nothing picked in its slot says its whole price.
  - Presets still fill every slot.
- Site Health's advice on missing layer image copies names the logs only when a copy failed in the last 30 days, and otherwise says that "Read every part again" makes them (Cowork's recheck of 0.7.0, N1; D-214).
- The upgrade notice asks for no manual step (D-216).
- The grip is no longer drawn as a 1 in strip on the underside: the state route's `picture.layers` drops it, and the grip is drawn on the top. The composed pictures in the cart and share cards are the underside, so a build's new picture has no strip (#46).

### Fixed

- "Read every part again" now makes the resized copies of layer images that have none, through each part's own job, and the update to 0.8.0 does the same with no step for the shop (Cowork's recheck of 0.7.0, N1; D-214).
- With Yoast SEO, a build's `og:url` keeps its brackets encoded: Yoast decodes what its filter returns, so the plugin hands it a link that decodes to the encoded one (M6; D-215).
- A pick stays shown as chosen while its answer is on the way, through any redraw (#47).
- From the audit of milestone 8 (D-222):
  - The emails name a build as the Build box does, "The build: …", with each slot's label in the email's language. Plain-text emails keep apostrophes.
  - The assembly ticket prints only orders the user may open, as WooCommerce asks per order.
  - My builds names each control for its build, and its queries no longer grow with the builds on it. It, the emails and the order's page ask for pictures as a page does, so carts keep their room in the queue.
  - A save the database refuses says so and is logged by the build's UUID, in place of saying it was saved.
  - A signed-in builder page holding a customer's nonce is kept out of page caches.
  - My builds answers after the plugin is switched off and on again.
  - Deleting an account on a network finds every site's builds table in one query, in place of one a site.
  - The ticket's pictures load before it prints, and an unknown mismatch is said in words, not as its code.
- From the walkthrough: My builds sets each build's picture above its name, so a name of two words no longer wraps around it.
- From CI: Save build no longer also puts the build in the cart. The kit goes under the plugin's own field, `cbuild_kit`, not `add-to-cart`, which WooCommerce adds to the cart on any request.

## [0.7.0] - 2026-11-16

### Added

- The product meta `_cbuild_layer`: a part's layer image for the picture, an attachment ID, on simple products and variations. A variation with none takes its parent's (D-190).
- **The Part specs panel's Picture group holds the Layer image field.**
  - With WordPress's media modal, Choose an image offers PNG, WebP and AVIF; without it the field takes an attachment's ID.
  - The image is shown on a chequer in a box the size the picture draws the part at, half a pixel to the millimetre, with that size and the pixels it needs.
  - A save refuses a file that is not a PNG, WebP or AVIF, an AVIF the server's image library cannot read, one whose corners are not transparent, and one with fewer than two pixels to the millimetre both across and along, says why in WooCommerce's notice, and keeps what the part had (D-190).
- **The API surface lists every class docs/HOOKS.md promises a theme:**
  - `cbuild-assembly`, `cbuild-part__slot` and `cbuild-cart-picture` in the cart, and the builder's `cbuild-picture__item`, `cbuild-board__layer`, `cbuild-bar__photo` and `cbuild-review__item`, so `composer api:check` notices one renamed (the spec review of milestone 7).
- The kit meta `_cbuild_picture` and its schema `schema/kit-picture.json`: the picture's layer order and where the trucks sit on a deck that gives no wheelbase. A kit saved before 0.7.0 has none and is drawn as before (D-192).
- **The Build tab's Picture section:**
  - A layer, from 1 at the bottom, for each of the kit's slots the picture draws (deck, grip, trucks and wheels), and the wheelbase to use where a deck gives none, from 10 to 20 in. Equal layers keep the order the slots are listed in. A wheelbase outside that range is not saved, and the notice says the range.
- **The Catalogue check's finding `layer_missing`:**
  - For each kit, a part of a slot the picture draws (deck, grip, trucks and wheels) with no layer image of its own or its parent's, or one no longer in the Media Library.
  - These come after every other finding, and each links to the part's Layer image field (D-193).
- **Each part's layer image gets AVIF and WebP renditions.**
  - Each part's layer image is made again as AVIF and WebP at half a pixel, one pixel and two pixels to the millimetre of the size the picture draws it, fitted and never enlarged, in `uploads/creative-skateboard-builder/layers/`.
  - The part's index job makes them in the background, and a save that changes its layer image queues that job.
  - WordPress's handling of the shop's other uploads is not changed.
  - An image's old renditions go when it is edited or replaced and its new ones are made, and all of them when it is deleted from the Media Library (D-194, D-201).
- **The picture draws the board:**
  - Each part with a layer image stacked to scale from the domain's layout, in the kit's layer order, as a `<picture>` with its AVIF and WebP renditions and its own file until they are made.
  - The deck's layer is fetched first.
  - A part with no layer image keeps its labelled photo under the board, and the phone bar's small picture is the same board.
  - A pick swaps a layer in place, with the view transition a part already had, and the build is said once (D-195).
- The state route's `picture` gains `width`, `height` and `layers`, and each item `drawn`. Nothing is taken away.
- The custom property `--cbuild-board-size` a theme may set, and `--cbuild-board-ratio`, `--cbuild-layer-x`, `--cbuild-layer-y`, `--cbuild-layer-width` and `--cbuild-layer-height`, which the builder sets on the board and its layers.
- **The composer draws the picture's layout as one image.**
  - The composer draws the picture's layout as one image, a JPEG or a WebP on a white ground, with GD, or with Imagick where GD cannot.
  - GD and Imagick agree to within a mean of 0.25 and at most 48 out of 255 per channel on the same layout (measured: 0.0492 and 40).
  - The files go in `uploads/creative-skateboard-builder/pictures/`, named by a hash of what is drawn, and never in the Media Library (D-196).
- **The Action Scheduler action `cbuild_compose_picture`.**
  - The Action Scheduler action `cbuild_compose_picture` draws a build's composed pictures in the background, for the cart and share cards, once it is added to the cart.
  - It takes the build's IDs alone and checks the build again; a build that does not pass validation gets no picture.
  - At most 50 builds wait at a time, and a build's three pictures took 0.46 s with GD in wp-env (D-197).
- The Action Scheduler action `cbuild_prune_pictures` runs daily from the first composed picture. It deletes pictures not shown for 30 days, then the oldest until the folder holds 200 MB at most (D-198).
- **The picture queue keeps places for shoppers' builds.**
  - A page's asks for a composed picture, from a build link's page or a review offering its link, take at most 10 of the 50 places, where an add to the cart may take any, so visitors opening links cannot crowd out shoppers' builds.
  - Each `cbuild_compose_picture` job holds the folder to its 200 MB before it draws, not only the daily prune.
  - A picture that cannot be drawn is logged as a warning at most once an hour a kit, with the kit's ID and why: `empty`, `no_library`, `no_folder`, `layer_unreadable`, `draw_failed` or `move_failed` (D-205).
- **The Site Health test `cbuild_pictures`.**
  - The Site Health test `cbuild_pictures` says when the server has neither GD nor Imagick able to make the composed pictures, or cannot write the uploads folder, and that carts and share cards then show the deck's photo (D-198).
  - It also counts the drawn parts whose layer image has no resized copy (D-209).
- Uninstall removes `uploads/creative-skateboard-builder/`, with the layers' renditions and the composed pictures in it.
- **A kit's line in every cart shows the build's composed picture.**
  - A kit's line in every cart shows the build's composed picture once it is made, and the deck's photo until then, through the Store API's cart item images and `woocommerce_cart_item_thumbnail`.
  - The class `cbuild-cart-picture` marks the composed picture in a classic cart.
  - The parts keep their own photos (D-199).
- **A build link's page carries a share card:**
  - Open Graph and X card tags with the build's name, as "8.25″ complete: Baker, Independent 8.5″, and Spitfire 54 mm", a part with no brand by its product's name, its total, the build link as `og:url`, its brackets encoded, and its composed picture, at 1200 by 630, or the deck's photo or else its layer image until it is made.
  - The plugin prints them where no SEO plugin is active and passes them through Yoast SEO's filters where it is, and prints none where Rank Math, SEOPress or All in One SEO is active. `rel=canonical` stays the clean page (D-200).
- The state route's answer to a review that could go to the cart asks for the build's composed picture, so by the time its link is shared the picture is usually made. Until it is, the share card shows the deck's product photo, then its layer image (D-205).

### Changed

- A build's parts' specs are read once a request, however many cart lines ask for them, and the parts' layer images are read together, so the cart and the builder ask fewer queries for the pictures than each part read alone would (D-202).
- With Yoast SEO, a build link's page has the build link as its `og:url`, where 0.6.0 gave the clean page (D-200, in place of that part of D-147).
- **The seeded Independent chart gives each size's baseplate.**
  - The seeded Independent chart gives each size's baseplate, from Independent's own pages: the 146, 151, 159, 166, 169 and 215 take both patterns, and the 109, 129, 139, 144 and 149 new school.
  - A chart made before 0.7.0 has its empty baseplates filled on upgrade, never a value the shop typed, and the log says which sizes.
  - Thunder's and Venture's pages give no holes, so their charts still leave the baseplate to the shop (issue #39, D-189).
- **CI runs each state of the code once:**
  - A push to main, or a pull request's push of docs alone, skips the legs and mutation testing when a full run has passed on the same code.
  - A pull request's runs queue by its number, so one that starts after the merge cannot cancel main's, and runs nothing heavy.
  - The newest leg has 120 minutes (D-188).

### Fixed

- **Updating 0.6.x through the upload screen no longer ends in a critical error.**
  - Updating 0.6.x through the upload screen's "Replace current with uploaded" no longer ends in a critical error that left the uploaded zip in uploads.
  - The classes 0.6.0's container built keep their constructors, with what 0.7.0 adds given by with-ers, and from 0.7.0 the request that replaces the plugin's files takes the plugin's callbacks off every hook. `npm run upgrade` updates the previous release to the build through the upload screen, and CI runs it (Cowork's review of rc.1, F3; D-208).
- **Layer images may be AVIF.**
  - Layer images may be AVIF where the server's GD or Imagick reads it, with a refusal of its own where it cannot.
  - The type is read from the file, so a PNG a host's output format turned into AVIF is read as AVIF, or as the PNG WordPress kept beside it.
  - The chooser's filter comes from the same list.
  - Imagick reads each layer by its type's own coder (F1, M7; D-210).
- A rendition is written in its own type under an `image_editor_output_format` mapping, which is set aside while it is saved, and no rendition is deleted as another's; failures are logged (F2; D-209).
- The Catalogue check's page lists the parts with no layer image in a section of their own with their own count and length, and Site Health counts them apart from the things to fix, in words of their own (F4; D-211).
- A build link's page whose card falls back to the deck's photo or layer is kept out of page caches until its picture is made. A build that could not go to the cart has no card of the plugin's (F5, M2; D-212).
- Site Health no longer speaks of emails, which come in milestone 8. The Layer image field's caption is in its `aria-describedby`, and the Build tab's groups with no legend are no longer fieldsets (M4, M5).
- A drawn deck's hidden product photo was fetched first, at high priority, beside the deck's layer. It now waits, lazily, so the layer is the page's largest paint on a phone; on a desktop the step's heading is, and no other image (D-204).
- On a phone, Next rose under a press held as the first deck's answer came: the bar's small picture appeared beside the total, the total took two lines and the bar grew about Next's middle. WebKit dropped the press. The bar's contents now sit at its foot (D-206).
- On a phone, the bar's total took two lines once the board's small picture sat beside it, and the bar grew from 68 to 90 pixels. The bar now shows the amount alone, and a screen reader still hears "Total:" with it. (D-207).
- On a right-to-left page the board was drawn mirrored, its wheels swapped from side to side: the right-to-left stylesheet turned the board's `direction: ltr` into `rtl`. The board now takes `dir="ltr"` in its markup (D-203).
- Under Shop Kit's product template on a desktop, the builder spans the row instead of a centred column the width of the template's buy box (Claude in Cowork's check of 0.6.0, D-184).
- The assembly switch is a button in a GET form, not a link, so a crawler never follows it into a state, as every other way into a state already is.
- The picture's "What is in the box" is a visible heading that names it, not a name only a screen reader hears.

## [0.6.0] - 2026-11-14

### Added

- **The build link's format, read and written by `Front\BuildLink`:**
  - `cbuild[<slot key>]=<part ID>`, `cbuild[step]` (a slot's key, or `review`), `cbuild[assembly]` (`1` or `0`) and `cbuild[preset]` (0 to 5).
  - Written in the kit's slot order, so one build has one address.
  - The builder's own forms add keys that start with an underscore, which are not part of a shared link: `_was`, `_brand`, `_size`, `_shown`, `_on` and `_replace` (D-142, D-150).
- **The state route's answer gains fields, and loses none.**
  - Each option says its `size` and its `delta`, what taking it does to the total: `+$12.00`, `−$5.00`, `Same price` for a part that costs no more and no less (the kind stays `free`), and `Included` for the part the total counts.
  - The current step has its `filters` (brands and sizes, each with a count), how many parts match (`matching`) and how many to ask for to list the next 24 (`more`). `picture` lists what is in the box, each part labelled with its slot, brand and size, with the build in one sentence. `delivery` carries what `cbuild_arrival_estimate` and `cbuild_delivery_line` answer. `step` may be `review` (D-143).
  - Each step says what its parts were checked `against`: the picks before it that the kit's rules read, by slot key, or null where no rule reads the slot.
  - Each preset has an `image`, for now its first slot's part's photo, and says its `total`, whether it is `ready` for the cart, and its `problems`, each part named: a sold-out part, or one the shop no longer offers in its slot.
  - Each is worked out by the engine every build is, from the parts the state has already read (D-151).
  - An answer to a build link also carries `view`, what the builder's template draws, which is the builder's own and may change in any release; the schema describes the fields the builder's script reads, so its types are generated from it.
- The filter `cbuild_summary_notes`: lines other plugins put under a build's total, six at most, as plain text.
- **The builder, rendered on the server.**
  - The builder, rendered on the server with the first step, the summary and the picture in the page's HTML: on the kit's own product page, and anywhere through the Builder block (`creative-skateboard-builder/builder`, attribute `kit`).
  - Each step is a form whose picks travel in the address, so the builder works with no JavaScript.
  - A step past a required slot with nothing in it stops on that slot and says why.
  - Risers the kit does not require are a step only while the wheels need them or the build holds some, and wheels that now need them stop the shopper on that step before going past it (D-146).
  - The change panel's Use these and Undo are buttons in GET forms.
  - A kit that is a draft, private or password-protected renders nothing, and a render that fails says "This builder isn't available right now", shows a shop manager why, and is logged with the kit (D-144, D-146).
- `0` in a build link leaves a slot the kit does not require empty by choice (D-144).
- The filter `cbuild_part_classes`: classes another plugin adds to a part wherever the builder shows it, after the builder's own: its card, its place in the picture (`cbuild-picture__item`), the bar's photo (`cbuild-bar__photo`) and its line in the review (`cbuild-review__item`).
- The filter `cbuild_builder_url`: the page a kit's builder is on. Where it names another page on the site, the kit's own page sends a visitor there with their build (D-146).
- Each item of the answer's `picture` says the part's `size`, or an empty string.
- **The builder's store, private and locked:**
  - With JavaScript, a step's form, a pick, a link on the builder and Back each ask the state route and show its answer without loading the page.
  - A pick is the shopper's own radio, painted at once, and the route is asked once, 150 ms after the last pick.
  - A request a later one overtakes is aborted and its answer dropped.
  - A step is a history entry at the address the server writes, and a pick replaces it.
  - When the route fails, the form is sent, the link followed or the page reloaded, as without JavaScript (D-148).
- **A pick that breaks later picks opens the change panel as a step.**
  - With JavaScript, a pick that breaks later picks opens the change panel as a step of its own: a new history entry that Back leaves for the step the pick was made on, with focus on the panel's heading and the count of parts that changed said once.
  - Use these and Undo move the builder without loading the page (D-152).
- **Focus, the page's title and the status region follow each change.**
  - After a step changes, focus goes to the error summary, the change panel's heading or the step's heading, and the page's title says the step, "Error:" first where the summary is shown.
  - After a pick, the status region says the build and its total once; the change panel's says how many parts changed.
  - A page with a build in its address says the step in its title from the server too, before the title its SEO plugin or WordPress writes; the clean page keeps its own, for search (D-149).
- The state route takes `cbuild`, a build link (`cbuild[…]`) as a page's address holds it, with `page`, the post the builder is on. Its answer is what the page shows for the link, with the builder's own `view` added (D-148).
- **A step lists its parts 24 at a time, with Show more and how many are shown of how many match.**
  - Where its parts have more than one brand or size, buttons above them filter by each, saying how many each lists, with one to clear each group; the deck's widths come first.
  - On a phone they are a drawer, closed until opened or a filter is pressed (D-170).
  - Parts that do not fit the build so far are listed under a disclosure that says how many and why, each linked to its page.
  - All of it works without JavaScript (D-150).
- **Preset tiles at the start of a blank build:**
  - Each says its total, who it is for, and any part that keeps it from the cart, by name.
  - Its button starts the build at the review.
  - A sold-out part a preset or a link brings is named in the review's error summary, and the build cannot go to the cart until it is swapped (D-151).
- The review says assembly with its fee and lead time, the arrival date, the total and the returns notice before Add to cart. The picture's first photo loads at once as the page's largest paint, and the rest lazily; each preset tile shows its deck's photo (D-154).
- **Add to cart through the Store API.**
  - With JavaScript, Add to cart puts the build in the cart through the Store API without loading the page, tells the Mini-Cart with WooCommerce's `wc-blocks_added_to_cart`, says the build is in the cart with a link to it, and moves focus there.
  - Where the Store API cannot add it, the form goes to WooCommerce's own handler, which says why (D-155).
- **The review holds the build's link, with Copy link.**
  - The review holds the build's link, the page's own address, in a field labelled "Link to this build", with or without JavaScript.
  - Where the browser has a clipboard to write to, a Copy link button copies it and says so; a copy the browser refuses selects the link for the shopper to copy (D-156).
  - The link is `BuildLink::shared()`: the parts, the step and assembly, and neither the preset nor any of the builder's own keys (D-157).
- **Edit build on each kit's line in the Cart and Checkout blocks, the Mini-Cart and a classic cart.**
  - It opens the kit's builder at the review with the build in it, and Add to cart there takes the build's place at the quantity the cart held of it.
  - The one it replaces is taken out first, so the shop's stock counts it once, and put back as it was if any part of the new one cannot go in. Each link has the class `cbuild-edit` and is named for its kit, so a screen reader tells two builds' links apart. `cbuild` on either route of the cart's add takes `replace`, the ID of the build it replaces (D-157).
- **The builder's stylesheet:**
  - The cards, the steps, the summary beside them on a wide builder, the review and the presets, laid out by the builder's own width.
  - It takes the theme's palette and spacing, and sixteen custom properties restyle it: `--cbuild-text`, `--cbuild-muted`, `--cbuild-line`, `--cbuild-surface`, `--cbuild-accent`, `--cbuild-on-accent`, `--cbuild-focus`, `--cbuild-wrong`, `--cbuild-radius`, `--cbuild-gap`, `--cbuild-gap-small`, `--cbuild-target`, `--cbuild-control`, `--cbuild-small`, `--cbuild-card-width`, `--cbuild-summary-width`.
  - Every button is at least 44 pixels square, every other control at least 24; nothing scrolls sideways at 320 pixels or with WCAG's text spacing; in forced colours the chosen card and a pressed filter keep a thick border, and focus keeps its ring (D-159).
- **The phone bar:**
  - On a screen under 48rem wide, a bar at the foot of the builder with the board's photo, which links to the picture; the total, which opens the parts list above the bar; and the step's Next or the review's Add to cart, which on a phone are the bar's alone.
  - It stops where the builder ends.
  - Focus is kept clear of it, by the page's scroll padding and, where the browser scrolls a control only once it leaves the screen, by the builder's script.
  - Two more custom properties: `--cbuild-ground` and `--cbuild-bar-height` (D-160).
- **Motion:**
  - The chosen card settles, a part new to the picture slides into place, and a step crosses over to the next with the browser's view transition.
  - Each lasts 200 ms, eases out and moves only `transform` and `opacity`; nothing moves under reduced motion, and a browser without view transitions shows the step at once.
  - Two more custom properties: `--cbuild-duration` and `--cbuild-ease` (D-161).
- **Visual snapshots of the builder.**
  - Visual snapshots of the builder at its start and at the review, at desktop and phone widths, on Twenty Twenty-Five, Storefront and Kadence in light and dark, taken in Playwright's Linux image (`bash tools/visual.sh`) here and in CI.
  - They found the phone bar white on a classic theme's dark colours, its total too faint to read: its ground now contrasts with the builder's text, with one more custom property, `--cbuild-on-ground` (D-162).
- The phone bar on Storefront: it stays at the foot of the screen, which Storefront's `overflow: hidden` on the page had kept it from, and above Storefront's own bar there, by `--cbuild-bar-offset` on the page's root, which a theme may also set (D-163).
- **No express payment buttons on a kit's page:**
  - PayPal Payments' buttons, its Apple Pay and Google Pay buttons and its Pay Later message offered the kit alone, which the cart refuses.
  - A kit answers PayPal Payments' `woocommerce_paypal_payments_product_supports_payment_request_button` with no.
  - Measured: a pick paints within 100 ms on a CPU slowed four times, and a guest's state request costs no geolocation beyond WooCommerce's own (D-164).
- Lighthouse reads the builder page, not the front page: gated under Kadence on LCP, CLS, TBT and SEO, and reported under Twenty Twenty-Five, whose own web font moves the page as it arrives (D-165).
- The delivery line, where no plugin answers `cbuild_delivery_line`, is worded from WooCommerce's shipping zones for the address it holds for the shopper: "Spend $18.00 more for free shipping to Ontario.", "Free shipping to Ontario." or "Shipping to Alberta: $15.50." (D-166).
- **A keyboard-only build and axe on every state.**
  - The keyboard alone builds a board from a blank page and places its order, in every engine, and axe reads every state the builder shows: the blank start, a filtered step, the error summary, a step with its hidden parts open, the change panel, the review and the build added.
  - Firefox skips axe on the error summary, where Playwright's Firefox crashes (issue #36, D-167).
- Two DOM events on the builder's element, for a shop's own analytics: `cbuild:pick`, with the kit, the slot and the part, and `cbuild:added`, with the kit, its picks and assembly. Each carries IDs alone.
- A page holding a builder with a build in its address says `noindex, follow`, and its canonical is the page without the build, through WordPress's filters and Yoast SEO's; with Yoast, which prints no canonical on a noindex page, its `og:url` is the clean page (D-147).

### Changed

- A page with a builder carries the carts' line styles whatever the cart holds, so a first build added there without a page load is grouped in the page's Mini-Cart. Before, they came with the next page (D-132, D-158).
- `schema/state.json` no longer closes its objects, so a reader that checks an answer against it accepts the fields a later release adds (D-143).
- **Slot keys the build link keeps for itself are refused, and renamed on upgrade.**
  - A slots document with a slot keyed `step`, `assembly`, `preset` or `review` is refused as `document_bad_key`: a build link keeps those words for itself (D-142).
  - An upgrade renames such a slot in a kit saved by 0.4.0 or 0.5.0 `<key>_slot`, in its slots and its presets' picks, keeps its label, and logs the kit (schema version 4, D-169).
- **From Claude in Cowork's review of the release candidate:**
  - The Cart and Checkout blocks wait for the script that groups a build, so it is grouped on their first drawing (D-173).
  - A kit's own page gives its builder the content's width, with no gallery and no price under its title (D-174).
  - A card's fit label names what its part was checked against, "Fits your trucks", or nothing where no rule read it (D-175), and a card that fits says nothing of a spec a rule assumed, which the catalogue check tells the owner (D-176).
  - A kit's line in every cart and on the order says "Assembly: $15.00", "Assembly: free" or "Assembly: not added" in place of a bare price, in a `cbuild-assembly` span; "Part of" does not repeat the slot a part's name starts with, whose label has a `cbuild-part__slot` span; Edit build shows alone (D-177).
  - An address typed through the Store API counts for the delivery line (D-178).
  - The slot-key migration reads kits in the bin (D-179).
  - Edit build's review says "Save changes" and that it replaces the build in the cart.
  - Lengths read 8.25″.
  - A preset tile says one line a slot, naming a part no longer offered, and shows no total for a build short of a part.
  - The review says "Assembly time: …".
  - The phone bar says "Show the parts" and "Hide the parts".
  - Where a cart drawer takes focus after an add, it keeps it and the builder says the add.
  - Under Kadence, the filters are toggles and their drawer's heading stays off a desktop.
  - WC tested up to 11.3.
- **From Claude in Cowork's recheck of the second release candidate:**
  - Under Shop Kit's product template, a kit's page hides the gallery's column and gives the builder the row (D-184).
  - A list of item data that is not the blocks' says "Assembly: not added" with Edit build after it, and no empty label (D-180).
  - The order received page, My account and the emails leave a kit's assembly and build out of its meta, which its total and its parts' lines say; the order screen says "Assembly: free", "Assembly: $15.00" or "Assembly: not added" (D-181).
  - Removing a build in the Cart block says so once, naming the build: each line's Store API data has a new field, `removed` (D-182).
  - The add is said the same way when the Mini-Cart's drawer opens after it (D-183).
  - The phone bar has no theme's marker and says "Show the parts" whole under its total (D-186).
  - A pick keeps the control in use where it was on the screen, so a press made as the answer arrives is not lost (D-185).
- **A reindex writes the parts table's rows itself.**
  - The job that indexes a part, and each batch of a reindex, writes that part's row of the parts table itself, for the prices a visitor nothing is known of is shown.
  - The first request after a reindex of 2,000 parts answered in about 490 ms and 101 queries; it answers in 58 ms and 37, inside the route's budget and held to it (#28, D-140).

## [0.5.0] - 2026-11-11

### Added

- **A build goes to the cart as a kit's line and a line for each part.**
  - A build goes to the cart as a kit's line with a line for each part, by the Store API's `cart/add-item` and by WooCommerce's own add-to-cart form alike.
  - Each sends the kit's ID with a `cbuild` parameter: `picks`, slot key to part ID, and `assembly`, which may be left out for the kit's default.
  - Nothing else of the request is used: each part is read from WooCommerce as it is then, checked against its slot and the kit's rules, and counted across every line the cart already holds (#26, D-128).
- Four cart item keys. A kit's line carries `cbuild`, the build (`schema_version`, `id`, `kit`, `picks`, `quantities`, `assembly`), and `cbuild_children`, its parts' cart keys. A part's line carries `cbuild_parent`, its kit's cart key, and `cbuild_slot`, the slot it fills.
- A kit's line costs the kit's assembly fee where the build is assembled, and nothing where it is not. A kit may be bought only with a build taken in the same request: one added bare, by any route, is refused.
- **The cart's refusals.**
  - The cart's refusals, each a code the Store API answers with and a sentence the form shows as a notice: `cbuild_no_build`, `cbuild_kit_not_found`, `cbuild_build_refused` (with each problem's `code`, `slot` and `part` under `problems`), `cbuild_no_price` and `cbuild_not_added`, when WooCommerce will not add one of the parts and so nothing of the build stays.
- **A build in the cart stays whole, by every route.**
  - The kit's line's quantity sets its parts'; a part's line set alone goes back, and is refused as `cbuild_part_locked` by the Store API and the classic cart's Update cart.
  - Removing any line removes the build, and the cart's Undo brings all of it back.
  - In the Store API a part's quantity is not editable, and a kit's line's maximum is what its scarcest part allows (D-129).
- **Prices in the cart.**
  - Each part is charged at the shop's own price, less the setting `build_discount` where the shop has one, taken once and never off the assembly fee or a line outside the build; the classic cart shows the part's own price struck through, and the Store API gives both.
  - Each line keeps its own tax class (D-130).
- Coupons. A coupon that takes the kit takes its parts, and one that leaves the kit out leaves them out. A fixed product coupon lands on the kit's line alone, or on each part too where the setting `fixed_coupons` is `parts`.
- A coupon's own exclusions hold for a part in a build: a part the coupon leaves out by its ID, its category or its being on sale is left out, though the coupon takes its kit (D-137).
- **Order again puts a build back whole.**
  - WooCommerce's Order again, on an order with a build, puts the build back whole: the kit's build is judged again from the order's snapshot as the shop is now and given a new identifier, and its lines are tied to one another.
  - A build the shop would no longer sell, or one WooCommerce left a line out of, is not put back at all, and one notice says so (D-137).
- A cart read back from the session shows each part at what it is charged, so the classic mini-cart's lines add up to its subtotal on every page (D-137).
- A build in the cart that stops the order is named, with what to do, before what is wrong with it: "… cannot be bought as it is now. Remove it from your cart to check out, then build it again." A kit taken down says "… is no longer sold. Remove it from your cart to check out." (D-137).
- The schema `schema/order-snapshot.json`, for the order item meta `_cbuild_snapshot`, whose `schema_version` is its own and no longer the cart's build's (D-138).
- The classic mini-cart widget gives a build's rows the classes `cbuild-kit` and `cbuild-part`, by `woocommerce_mini_cart_item_class`, and indents a part's (D-138).
- The cart's count counts a build once, as its kit's line, in `WC_Cart::get_cart_contents_count()` and the Store API's `items_count`.
- **A build is shown grouped in all three carts.**
  - The Store API gives each cart item `role`, `build`, `parent`, `slot` and `name` under `extensions`, in the namespace `creative-skateboard-builder`, and a small script on a page with the Cart or Checkout block gives them to WooCommerce's `cartItemClass`, `itemName` and `showRemoveItemLink` filters.
  - A part's line carries item data, Part of, with the class `cbuild-part` and the raw key `cbuild_slot`, which is what the Mini-Cart groups by.
  - A classic cart and checkout are drawn through `woocommerce_cart_item_name`, `_class`, `_quantity` and `_remove_link`: a kit's row has the class `cbuild-kit` and a part's `cbuild-part`, and a part's quantity is a number in `cbuild-quantity`.
  - The styles and the script reach a page only where the cart already holds a build (D-132).
- **Shipping.**
  - The kit is virtual and is in no package, so a kit's line at nothing goes through any shipping method.
  - Where a shop's code splits the cart into several packages, a build the shop assembles has its parts put back in one; the filter `cbuild_build_in_one_package` decides otherwise for either kind of build (D-133).
- No express pay on a kit's page: the plugin answers WooCommerce Stripe Gateway's and WooPayments' filters for hiding their buttons there.
- Two filters for the line under the builder's total, shown from 0.6.0: `cbuild_arrival_estimate` and `cbuild_delivery_line`, each given the kit, whether the build is assembled, the lead time and the total.
- **A build is written to the order by both checkouts.**
  - Six hidden order item keys: `_cbuild_id`, the build's identifier, on every item of it; `_cbuild_role`, `kit` or `part`; `_cbuild_parent`, on a part, its kit's item ID; `_cbuild_children`, on the kit's item, its parts' item IDs in step order; `_cbuild_slot`, on a part, the slot it fills; and `_cbuild_snapshot`, on the kit's item, each slot's label, part, name, quantity and specs as sold, with the kit's lead time and returns notice where the build is assembled.
  - The kit's item also shows the customer and the workshop two lines: Assembly, and the build with each slot's part and quantity.
  - A part is named with its slot wherever an order lists its items, and the order screen neither lists nor edits the hidden keys.
  - Stock is WooCommerce's, part by part (D-131).
- A part's line names its kit's line as its parent to the Store API, by `woocommerce_store_api_cart_item_parent_item_key`, where WooCommerce has that key (11.3.0 and later). A line of no build is left as it was (D-139).
- Each pick of `_cbuild_snapshot` keeps `sku`, the part's SKU as it was sold, empty where it had none (D-139).
- A coupon added to or removed from an order with a build, on the order's screen, follows the kit to its parts as it did in the cart, so the order's total does not move for a coupon the shopper already had (D-139).
- The order screen's Add products refuses a kit, with the code `cbuild_kit_by_hand` and a sentence that says to add its parts (D-139).
- An add with more picks than a kit can have slots, or a slot key no kit could hold, is refused as `cbuild_build_refused` before the kit or any product is read (D-139).
- The cart is looked over wherever WooCommerce checks it: a build that has lost a line is removed and said as `cbuild_build_incomplete`, and a build the shop would no longer sell as it is, for a part sold out, a spec changed or the kit taken down, stops the order with a notice for each problem.

### Changed

- Site Health's Info section lists the build discount, where a fixed product coupon lands, the state route's rate limit, the trusted proxy header's name and whether a new kit starts with assembly chosen (#29).
- **The state route prices for the shopper WooCommerce knows.**
  - The state route prices for the shopper WooCommerce knows, by its own session, so where tax goes by the shopper's address the builder's total is the cart's.
  - A visitor with no session is priced for the shop's default address as before, and is given no session by asking (#27, D-135).
  - The route makes no cart for the request, so a shopper's cart is not read to answer it (D-138).
- The abilities `check-build` and `price-build` price for the signed-in user as the state route does (D-137, D-138).
- **The shopper's address reaches a price only where the price can depend on it.**
  - The shopper's address reaches a price only where a price the shop shows can depend on it: prices shown with tax, or entered with tax and adjusted for where the shopper is.
  - On any other shop every shopper shares one price context, the session is not read for the state route, and the parts table keeps one set of rows (D-139).
- A build's parts gathered into one shipping package leave every package under the key it came with, so a shipping method chosen for a package stays that package's (D-139).
- The newest versions the suites run on are WordPress 7.1.4 with WooCommerce 11.3.0 (D-139).
- Mutation testing names the cart's and the order's hook classes among those it leaves out, now that what they decided is in services it does not leave out (D-138).
- A build's parts are read from the shop together, in the cart and at the checkout: adding a 7-part build asks 54 queries where it asked 132, and a cart read with a build in it 30 where it asked 84 (D-134).
- A product save that changes only its stock, its stock status or its sales count queues no `cbuild_index_part` job, so an order no longer queues one for each line. A save that changes nothing queues none either (#21, D-127).
- StrykerJS copies only what its tests read, and the admin scripts' surviving mutants are killed (#31, D-125). After a failed try, CI's browser install points apt at Ubuntu's own mirror (#32, D-126).

## [0.4.0] - 2026-11-11

### Added

- The product type `cbuild_kit`, a kit: virtual, not purchasable as a product, its price the assembly fee and never in WooCommerce's price fields, so a kit is not sold with the plugin switched off.
- A kit stays out of the catalogue, search results, product feeds, WordPress's sitemap and Yoast SEO's, and prints no product markup. Its catalogue visibility is always hidden.
- The shop's kits are read from its kit products, and a slot's parts from its sources: the products in its categories, of its brands and with its attribute values, and any it names, each variable product as its variations. A part is one a shopper could be shown and could buy (D-101).
- The Catalogue check's kit rules run on the shop's kits: a slot with no parts or nothing in stock, a part missing a spec its slot needs, a preset that no longer fits.
- **The Build tab on a kit's product screen:**
  - Its slots (label, help, required, units, the categories, brands, products and attribute values that may fill it, a default part), the rules R1 to R6 with their settings, up to six presets and the assembly settings.
  - A section that fails its checks is not saved while the rest is, each problem is a notice that links to its field, and the tab shows the section once more as it was typed.
  - Rows move by Move up and Move down as well as by dragging.
  - Saved by who may manage the shop (D-106, D-108).
- **Five more keys of the option `cbuild_settings`.**
  - Five more keys of the option `cbuild_settings`, set at WooCommerce > Settings > Builder and saved with the rest or not at all: `build_discount` and `fixed_coupons`, which the cart reads from 0.5.0
  - `rate_limit` and `trusted_proxy_header`, for the state route
  - And `kit_defaults`, the assembly settings a new kit's Build tab starts from (D-109).
- A part's stock count is held against what a build takes of it. A part the shop holds too few of is not recommended and is not the closest fit in a change list, and the validator refuses it with the new problem code `part_short` (#14).
- What a part's card shows (its name, page, price, availability and photo, as the shop shows them) is kept in the object cache per part for an hour at most, and read again when the part is saved, restocked, sold, put on or taken off sale, or deleted (D-111).
- **The state route, `GET cbuild/v1/kits/<id>/state`.**
  - The state route, `GET cbuild/v1/kits/<id>/state` (registered as `cbuild/v1/kits/(?P<id>[1-9][0-9]{0,17})/state`), with the arguments `picks`, `previous`, `step`, `assembly` and `locale`: the state of a build of a kit, as `schema/state.json` describes it.
  - Each step's pick, the part it starts on and how many parts it offers and hides and why; the current step's options, 24 at most, each with its fit, its reasons as sentences and its card; the picks refused; what keeps the build from the cart; the change list when a change breaks a later pick; and the total with the assembly fee and the build discount.
  - Public and read-only, answered `no-store`, in the language asked for when the site has it.
  - A kit that is not there, or that a visitor may not see, is a 404 `cbuild_kit_not_found`; a build the shop's currency settings cannot price is a 500 `cbuild_no_price`.
  - A kit that is not published is answered as one that is not there (`cbuild_kit_not_found`).
- The state route's rate limit: the setting `rate_limit` a minute for each address, then 429 `cbuild_rate_limited` with `Retry-After`. What is counted is a salted hash of the address and the minute, kept two minutes at most; the address is stored nowhere (D-112).
- **Five filters.**
  - `cbuild_part_available` lets a plugin rule a part out of every kit.
  - `cbuild_price_context` lets a plugin that prices some shoppers apart say what tells them apart, so each is shown a card of their own.
  - `cbuild_slot_label`, `cbuild_preset_label` and `cbuild_kit_text` let a translation plugin answer for the owner's own words: a slot's label and help, a preset's name and description, the lead time and the returns notice.
  - The state route's answer carries the kit's texts and presets (D-114).
- **Two abilities, to check and to price a build.**
  - Two abilities, `creative-skateboard-builder/check-build` and `creative-skateboard-builder/price-build`: read-only, in the plugin's category, they take a kit and its picks and give a signed-in user the state route's own answer to whether the build may go to the cart and to what it costs (D-115, D-118).
- **The state route answers within its budget on a large catalogue:**
  - 58 ms at p95 with 2,000 parts in a kit and 500 in the step, on a site with no persistent object cache.
  - What a build needs of each part is kept in a table, `cbuild_parts`, a row per part and price context.
  - A row is deleted when its product, price, stock, terms or specs move, and the next request reads that one part from the shop again (D-116).
- The Catalogue check lists a kit whose settings do not read, under the code `kit_unread`, and the log says so at most once an hour. The Build tab does not save slots beside presets they would break (`slots_leave_presets`). Each row's Move up, Move down and fold are named with the row.
- Without a persistent object cache the rate limit's counts take 1,024 rows of the options table at most (D-119).
- A Build tab save that reaches the server cut short, as PHP's `max_input_vars` cuts a long form with no error, saves nothing of the tab, says so in a notice and keeps what arrived as typed (D-122). The tab is drawn only for a user who may save it.
- The action `cbuild_parts_changed`, which a plugin does when its answer to `cbuild_part_available` changes, or a price it sets, with no product saved. It takes the parts' IDs, or none for all of them. The migration `schema_2` makes the table.
- A kit's four documents as product meta, each as JSON text: `_cbuild_slots`, `_cbuild_rules`, `_cbuild_presets` and `_cbuild_assembly`. Their schemas have been public since 0.2.0.

### Changed

- A card's price is plain text, as its name is, and no longer WooCommerce's markup: the route's answer is data, and the page that prints it escapes it (D-112).
- A settings save asks for a reindex only when the attribute mapping or the order of the sources changed.
- A value the Part specs tab does not save is named in a notice that is a link to its field: following it opens the tab and the field's group and moves focus to the field. A variation's notice leads to the variation.
- Site Health's Info tab shows the index's state in words, and copies its code. The ability's schema descriptions are translated.
- The settings screen shows a problem with the order of the sources under the order alone.
- The Part specs tab opens the group a product's kit slot needs, as well as any group with a value.
- Where the shop has kits and none takes a product, its variations draw no Part specs fields and its tab says how to make it a part (D-105).
- `composer test:integration:yoast` runs the tests that need Yoast SEO, with Yoast SEO 28.8 put in the integration site for the run (D-102).
- The index's and the import's services are built when a part is saved or a job runs, not on every request.
- CI's mutation job may take 25 minutes, up from 15, which a full run on `main` reached, and runs Infection on every core of its runner, where it had run on one (D-107).
- `composer api:check` also holds each route's arguments with their schemas, the routes' and abilities' error codes, and what each ability takes beside what it gives.
- `composer api:check` also holds Site Health's test ids, each WP-CLI command's arguments and flags, the CSV's columns and each ability's output schema.

## [0.3.1] - 2026-11-10

### Fixed

- **The Part specs panel no longer pushes a product's edit form past PHP's `max_input_vars` (issue #23).**
  - It added 21 named fields to the product's tab and to each variation WooCommerce loads, 15 to a page, on every product.
  - Where the limit is 1,000, a common host default, PHP kept the first 1,000 fields of an Update and dropped the rest without an error: other plugins' fields, the short description, the slug.
  - A group of fields that is closed is now drawn disabled and sends nothing, and the screen's script enables a group when it opens.
  - A part with no specs adds no field to the form; one with specs adds its open groups'.
  - A group that sends nothing keeps what the part has.
- A link to a variation's fields (`#cbuild_variation_<id>`) checks a frame later that the control it moved focus to is still in view, and scrolls it back if the page moved.

## [0.3.0] - 2026-11-10

### Added

- The specs index's sources, as its `source` column holds them: `field`, `attribute` and `table`. The indexer keeps one value per part and spec, the winner by the shop's order with the maker's chart first by default, and records where sources disagree (D-069).
- A part's own specs in the product meta `_cbuild_specs`, a value per spec key; a variation left blank for a spec takes its parent's.
- The option `cbuild_settings` with its first two keys: `attribute_mapping` (which attribute feeds which spec, in which unit) and `source_order` (which source wins where two disagree).
- The settings screen, WooCommerce > Settings > Builder: the attribute mapping, a line per attribute, and which source wins. A save with a mistake in it stores nothing and names each mistake beside its field. `schema/settings.json` is the shape the option is written in (D-073).
- **The index is kept in the background.**
  - Saving or deleting a product queues the `cbuild_index_part` action for it, and the request that saves indexes nothing.
  - Saving the settings or editing a term of a mapped attribute queues `cbuild_reindex`, which indexes every part again, 100 at a time, from a place it keeps in the option `cbuild_reindex_state`, so one stopped halfway carries on (D-071).
- **Spec tables:**
  - The post type `cbuild_spec_table`, a maker's size chart with a row per size in the meta `_cbuild_rows`.
  - A part names a table and a size in the product meta `_cbuild_spec_table` and takes that row's values; a variation left blank takes its parent's.
  - Independent's, Thunder's and Venture's charts are made by a migration, each marked with `_cbuild_seed`, on a new site and an upgraded one alike.
  - Saving, binning or deleting a table indexes every part again. (D-072).
- **The Part specs panel:**
  - A tab of the product data box on simple and variable products, and a group of fields inside each variation.
  - A field takes the shop's decimal separator or a fraction, and what is stored is the same in every locale.
  - A value in use that comes from the parent product, a mapped attribute or a maker's chart is named beneath its field.
  - A value that is wrong is not saved, what the part had is kept, and the rest of the product saves (D-074).
- **WooCommerce > Builder, with the spec tables' screen:**
  - The list of charts, a chart's sizes to edit, a chart added by its maker's name, and a chart deleted after the page asks.
  - A chart saves whole or not at all, and one that is refused comes back as typed with each problem in its row.
  - Every form works with scripts off (D-075).
- **WooCommerce > Builder > Import and export:**
  - Every part's own specs as a CSV file, out and in, with the columns `id`, `sku`, `name`, `spec_table`, `spec_size` and one per spec key.
  - A file that is chosen is checked and shown, with what it would change and each row it cannot read, and nothing is written until the person who sent it confirms.
  - A confirmed import is written in the background by the action `cbuild_import`, 100 rows at a time, from a place it keeps in the option `cbuild_import_state`.
  - A cell of an export that a spreadsheet would run is neutralised (D-076).
- **WooCommerce > Builder > Catalogue check:**
  - Run when asked, it reads every part and lists what keeps one out of the builder, each with a link to the part's fields: two sources that disagree about a spec, a value that cannot be read (a chart that is gone, a size its chart does not have), a reindex or an import that stopped, and the plugin's failed background jobs.
  - For each kit it also lists parts that lack a spec a rule needs, specs a rule had to assume, slots with no parts or none in stock, and presets that can no longer be bought; a shop has kits from 0.4.0.
  - It changes nothing.
- **WP-CLI:**
  - The commands `cbuild specs` (`wp cbuild specs export [<file>]` and `wp cbuild specs import <file> [--dry-run] [--key=<id|sku>]`), `cbuild check` and `cbuild reindex` (`wp cbuild reindex [--background]`), each the service its screen runs.
  - A command exits 1 when a file or a row is not read, a batch fails, or the check finds anything.
- The ability `creative-skateboard-builder/catalogue-check` (WordPress's Abilities API), in the category `creative-skateboard-builder`: the Catalogue check's findings for the shop's own tools, for those who can manage WooCommerce. Read-only, and served over REST by `GET`.
- Site Health: the tests `cbuild_index` (critical when a reindex stopped after its failures, recommended when one stopped part way) and `cbuild_jobs` (recommended when a background job of the plugin has failed), and a section on the Info tab with the plugin's versions and settings.
- **Site Health:**
  - The asynchronous test `cbuild_catalogue`, which runs the Catalogue check and is recommended when it finds something in a part or a kit, with the counts and a link to the check.
  - Site Health's page reads it from the REST route `cbuild/v1/site-health/catalogue-check`, which answers those who can see Site Health (D-094).
- The option `cbuild_reindex_owed`: a site activated while WooCommerce is missing has no queue, so the reindex is owed and asked for on the first request that finds one (D-095).
- The seeded charts hold each maker's own figures: Thunder's eight sizes from thundertrucks.com, with the 181 added and a deck range for every size, and Venture's five from venturetrucks.net (D-093).
- Every part is read into the index after an install, after an upgrade's migrations and on activation, in the background, 100 at a time. WooCommerce > Builder > Catalogue check has a button, "Read every part again", to start it by hand (D-082).
- A term of a mapped attribute that is deleted asks for a reindex, as an edited one does (D-082).
- **A mapping line names one attribute:**
  - `pa_width` is the shop's Width taxonomy, and `Width` is a product's own attribute of that name.
  - A variation with no value of its own for a mapped attribute takes its parent's, where the parent does not use the attribute for variations, and the Part specs panel says so (D-089).
- The option `cbuild_import_rows`: the rows of the specs import in hand, written once when the file is read. `cbuild_import_state` keeps the import's place and counts, so a batch no longer saves the whole file again (D-090).
- A size an import or the panel names is matched to a chart's row by its number when no name matches: `5` finds Venture's `5.0`, as a spreadsheet writes it (D-091).
- A narrowest deck wider than the widest is refused, on the Part specs panel, in a chart's row and in an import, with both figures named. A chart cannot take a name another chart has (D-092).
- `wp cbuild reindex` and `wp cbuild specs import` run their batches themselves and leave nothing in the queue. The reindex drops index rows for products that are no longer parts (D-092).
- A link from the Catalogue check moves keyboard focus to the fields it opens, and a unit's problem on the settings screen is tied to its control (D-092).
- An import whose job was lost, as when the plugin is switched off while one runs, goes on from its place when Import and export is opened. Site Health's `cbuild_jobs` also reports an import that failed or stalled (D-082).
- A link from the Catalogue check opens the product's Part specs tab, or the variation it names. The script that does it is the plugin's first built file, `build/admin/part-specs.js`, loaded on the product screen alone (D-083, D-086).
- `Domain\Kit\Part::$stock`: a part's managed stock count, or null where stock is not managed. Nothing reads it yet.
- A value a person types is read with the shop's decimal separator and, when that does not read, with a point: in a shop that writes a comma, `8,25` and `8.25` are one value, on the Part specs panel, in a chart and in a mapped attribute.

### Changed

- A class that attaches hooks is built only on a request where its hooks can fire: wp-admin, WP-CLI, cron, REST or the storefront (D-067).
- A migration's status is an enum, and the rule for running migrations on an admin page is a service of its own (D-067). Nothing stored changes.
- The object-cache leg of the integration suite runs on a Redis server with Redis Object Cache's drop-in (D-066).
- The browser tests log in once for the run, and a draft pull request runs one desktop and one phone engine; every project runs once it is ready (D-085).
- Mutation testing covers the admin's labels and sentences, and every class it leaves out has its reason beside it (D-087).

### Fixed

- Uninstall forgets the ID Action Scheduler caches for the plugin's group. On a shop with a persistent object cache, a reinstall within ten minutes filed its jobs under a group that was gone (D-084).
- Deactivation unschedules a pending action whatever its arguments. With the group given, Action Scheduler cancelled only actions with no arguments, which was every action until this version (D-071).

## [0.2.0] - 2026-11-09

### Added

- The kit's four document schemas, `schema/kit-slots.json`, `schema/kit-rules.json`, `schema/kit-presets.json` and `schema/kit-assembly.json`, each at `schema_version` 1, with the domain's value objects that read the same documents and an integration test that holds the two together.
- **The spec keys:**
  - `deck_width`, `deck_length`, `wheelbase`, `hole_pattern`, `axle_width`, `deck_min`, `deck_max`, `truck_height`, `height_class`, `max_wheel`, `baseplate`, `axle_diameter`, `wheel_diameter`, `riser_thickness`, `bolt_length`, `bearing_bore`, `spacers_built_in`, `grip_width`, `grip_length` and `set_size`.
- **The fit rules R1 to R6 (`Domain\Rule`), each answering with findings:**
  - A severity, a message code, the values behind it, its source and the slots it read (D-055).
  - The message codes: `spec_missing`, `deck_below_range`, `deck_above_range`, `axle_narrower`, `axle_wider`, `pattern_mismatch`, `pattern_assumed`, `wheel_needs_riser`, `wheel_no_riser`, `limit_from_class`, `bolts_too_short`, `bolts_too_long`, `bore_mismatch`, `axle_assumed`, `spacers_built_in`, `grip_too_narrow`, `grip_too_short` and `length_unchecked`.
  - R3's seeded limits were checked against their sources and stand (D-054).
- The fit engine (`Domain\Fit`): each slot's options against the picks before it, the parts it hid grouped by rule and reason, the quantity a build takes of each part (R7), and a whole build held together for the cart (D-056).
- The change list for a pick that breaks later ones (the picks kept, each that no longer fits with the closest part that does, the build proposed and the undo) and the recommendation each slot after the deck starts on (D-057).
- Pricing (`Domain\Pricing`): each part at the price passed in times the quantity the build takes, the build discount off each part's price rounded half up, and the assembly fee on the parent, all in whole minor units (D-058).
- **The build validator the cart will use, and its invariant.**
  - The build validator the cart will use, which is the engine asked about a whole build, with the problems `slot_unknown`, `slot_empty`, `part_not_in_slot`, `part_sold_out` and `part_blocked`
  - And the invariant, over seeded random builds on a generated catalogue: what the engine offers, the validator accepts, and what it hides, the validator refuses (D-059).
- The picture's layout, from the specs to each layer's position and size: the deck by its width and length, the trucks by the wheelbase or the shape's usual one, the wheels at the axles' ends and the grip as a strip along the edge. It names every spec it had to assume (D-060).
- The engine's benchmark: each slot of a generated catalogue at 500, 1,000 and 2,000 candidates. It fails when the slowest slot at 500 takes 40 ms or more, or when the time grows faster than the candidates. `docs/BENCHMARK.md` has the figures.
- The rules' ids `r1`, `r2`, `r3`, `r4`, `r5`, `r6` and `r7`, and the names of the values each message code carries, which a finding may not add to.
- **The refusal codes, each the `reason` of a typed exception:**
  - `document_not_an_object`, `document_unknown_version`, `document_field_missing`, `document_wrong_type`, `document_out_of_range`, `document_bad_measure`, `document_bad_key`, `document_duplicate`, `slots_deck_not_first`, `slots_risers_after_hardware`, `rules_out_of_order`, `presets_unknown_slot`, `presets_slot_not_filled`, `spec_wrong_kind`, `spec_unknown_choice`, `spec_not_positive`, `spec_too_many`, `measure_malformed`, `measure_zero_denominator`, `measure_negative`, `part_id_not_positive`, `part_price_negative`, `discount_out_of_range` and `price_decimals_over_eight`.
- R1 holds a truck to whichever end of its deck range the maker publishes; the other end is open (D-062).
- The assembly fee in the shop's minor units at up to eight price decimals.
- **After Claude in Cowork's review (D-064):**
  - A slot that takes one unit needs no `set_size` on its parts
  - The risers step starts on the riser the wheels ask for
  - A swapped truck is the one nearest the new deck's width
  - A row of the specs index this version cannot read is passed over, and the part keeps its other specs
  - A missing spec's finding has the source `none`
  - A whole number followed by a fraction of one or more is refused
  - And the schemas' patterns refuse a trailing line break, as the domain does.
- **Gates:**
  - No words in a string in `src/Domain` (11), no exception of PHP's own made there (12), and no statement at the top of a file there that is not a declaration (13).
  - A mutant of the domain that only static analysis catches must be on a list (D-063).
  - The runs that measure the domain, and the benchmark, fail when they find nothing to measure.
- **`composer api:check` reads the schemas and the domain's codes.**
  - `composer api:check` reads the schemas, by path and by content, the spec keys, with each one's kind and unit, the message codes with their value names, the build problems, the rule ids and the refusal codes.
  - It also fails when `docs/HOOKS.md` dates an item to a version newer than the plugin header's, or `readme.txt` has no entry for that version (D-062).

### Changed

- The update's "View details" popup and the release's notes show `readme.txt`'s changelog, written for shop owners, not this file's (D-053).
- `composer api:check` also fails when the changelog's entry for an item's version does not name it (issue #5). The 0.1.0 entry now names its options and its site transient.
- **The line floor is on all of `src/`, at 95 %.**
  - The line floor is on all of `src/`, read from the unit and integration suites together by `composer test:coverage:all`; no class is left out by name (D-050, issue #6).
  - It is 95 %, up from 90 %, and each file's direct-access guard is left out of the count by one rule in `tools/coverage-merge.php` (D-061).
- Infection's floor outside the domain is 95 %, up from 90 % (D-061).
- The weekly canary fails on a high or critical advisory anywhere in the npm tree (D-051, issue #9).
- The toolchain: TypeScript 6.0, the newest `typescript-eslint` accepts, and `actions/github-script` 9 in the canary. Dependabot leaves TypeScript 6.1 and later, and `@types/node`'s major versions, alone (D-049).

### Fixed

- The browser test of the Plugins screen opens a page of its own, so a request cancelled by a reload is no longer reported as the screen's error (D-049).

## [0.1.0] - 2026-11-09

Milestone 1, the foundation. Nothing a shopper or shop owner sees yet: the skeleton the next eight milestones build on, with every CI gate wired and passing against it.

### Added

- **The bootstrap (`creative-skateboard-builder.php`):**
  - Headers, constants, the PHP and WordPress floors checked before the autoloader, the activation and deactivation hooks, compatibility declared for HPOS and the Cart and Checkout blocks, and boot on `plugins_loaded`.
  - Below PHP 8.5, WordPress 7.0 or WooCommerce 11.2 the plugin does nothing and shows one notice to people who can manage plugins (D-023).
- `Plugin`, a hand-written `Container` and the `Hookable` contract, in the PSR-4 layers `docs/STANDARDS.md` sets out, enforced by deptrac.
- The two tables, `cbuild_specs` and `cbuild_builds` (`Install\Schema`), created by the first migration on activation with nothing seeded (D-037). `dbDelta()` a second time changes nothing, and a table it fails to create fails the migration.
- **The migration framework (`Install\Migrations`):**
  - Versioned, ordered, idempotent steps; a lock taken in one statement that names its holder and expires after 300 seconds (D-021, D-033); batches that resume from a saved cursor, read from the table once the lock is held; a failed step retried after 1, 5 and 30 minutes, then hourly.
  - Migrations run inline only for a shop manager on an admin page, for up to 2 seconds, and otherwise in one queued `cbuild_migrate` action, which queues its own continuation (D-022, D-043).
- **Activation, deactivation and uninstall.**
  - Activation and deactivation on a single site and across a network, with a site added later installing itself (D-025)
  - Uninstall, which removes the tables, options, transients, scheduled actions with their logs and group, and the cache group, on every site, with or without WooCommerce active and on a PHP below the floor (D-024, D-039, D-043), and keeps order item meta.
- `Port\Clock` and `Port\Logger` with `Adapter\SystemClock` (UTC) and `Adapter\WooCommerceLogger` (source `creative-skateboard-builder`); `Port\Queue` over Action Scheduler.
- **The updater (`Updates\`):**
  - Reads the agency's release manifest over HTTPS, takes a package only from this plugin's own releases, refuses a zip whose SHA-256 does not match, and names only the plugin in its two requests.
  - Off with `CBUILD_DISABLE_UPDATES` or the `cbuild_updates_enabled` filter, whenever either is set; its own package is then refused, not installed unchecked.
- **The public API:**
  - The `cbuild_updates_enabled` filter
  - The constants `CBUILD_DISABLE_UPDATES`, `CBUILD_VERSION`, `CBUILD_FILE`, `CBUILD_PATH` and `CBUILD_URL`
  - The options `cbuild_db_version`, `cbuild_migrations` and `cbuild_migration_lock`
  - The site transient `cbuild_update_manifest`
  - The tables `cbuild_specs` and `cbuild_builds`
  - The `cbuild_migrate` action and the log source `creative-skateboard-builder`, each in `docs/HOOKS.md` and the snapshot (`tests/Fixtures/api-surface.json`). `composer api:check` fails when the code, the snapshot and the document disagree.
- **Tests:**
  - 153 unit tests
  - 62 integration tests in wp-env on the newest and oldest WordPress and WooCommerce, MySQL 8.4, MariaDB 10.11, HPOS off, HPOS syncing, multisite and with WordPress told a persistent object cache is present (a real shared cache is issue #4), among them two real processes racing for the migration lock
  - A browser smoke test on nine Playwright projects, with axe.
- **CI (`.github/workflows/ci.yml`):**
  - PHPCS, PHPStan level 9, deptrac, the grep gates and their self-test, the coverage floors, the API snapshot, the JavaScript and CSS standards, the asset budgets, Infection and StrykerJS, the benchmarks, the integration matrix, Plugin Check on the built zip, the zip installed, upgraded over itself and uninstalled, the browser projects, Lighthouse CI, a release dry run, the dependency audits and a gitleaks scan, with every action pinned to a commit SHA.
  - A weekly canary on WordPress trunk and WooCommerce's pre-release, the release workflow with CycloneDX SBOMs, and Dependabot.
- Docs: `HOOKS.md`, `SETTINGS.md`, `SECURITY.md`, `PRIVACY.md`, `A11Y.md`, `BENCHMARK.md`, `DECISIONS.md` (D-020 to D-048), `reviews/M1.md`, `README.md` and `readme.txt`; the POT file.

[1.15.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.14.0...v1.15.0
[1.14.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.13.0...v1.14.0
[1.13.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.12.0...v1.13.0
[1.12.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.11.0...v1.12.0
[1.11.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.10.0...v1.11.0
[1.10.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.9.0...v1.10.0
[1.9.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.7.0...v1.8.0
[1.7.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.5.0...v1.6.0
[1.5.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.9.0...v1.0.0
[0.9.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/zachatkinson/creative-skateboard-builder/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/zachatkinson/creative-skateboard-builder/releases/tag/v0.1.0
