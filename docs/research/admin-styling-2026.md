# The admin's styling in 2026: core, WooCommerce and the four plugins with the most installs

Researched on 30 November 2026, after milestone 15's walkthrough, because Zach found the admin unpolished: "the styling for things like the tables could be improved". It compares our six admin screens with what WordPress 7.1.5 and WooCommerce 11.3.1 ship, and with the four plugins with the most active installs, each installed and photographed on lane 3's browser site. It changes no plugin code. The list of changes is at the end, under [What to change](#what-to-change).

The pictures are in [admin-styling-2026/](admin-styling-2026/), as AVIF at quality 50: 1440 by 900 for a desktop, and 390 by 844 at 3 device pixels for a phone.

## How it was done

1. **The plugins.** wordpress.org's plugin API, `query_plugins` with `browse=popular` (the list behind <https://wordpress.org/plugins/browse/popular/>), read on 30 November 2026:

   | Rank | Plugin | Version | Active installs |
   | --- | --- | --- | --- |
   | 1 | Elementor (`elementor`) | 4.4.2 | 10,000,000+ |
   | 2 | Yoast SEO (`wordpress-seo`) | 28.9 | 10,000,000+ |
   | 3 | Contact Form 7 (`contact-form-7`) | 6.2.6 | 10,000,000+ |
   | 4 | Classic Editor (`classic-editor`) | 1.7.0 | 8,000,000+ |
   | 5 | LiteSpeed Cache | 7.9.4 | 7,000,000+ |
   | 6 | WooCommerce | 11.3.1 | 7,000,000+ |

   The API rounds installs down into buckets and stops at 10,000,000+, so the first three tie. WooCommerce is sixth, so the four are the first four. Classic Editor has no screen of its own: it adds one setting to Settings > Writing, so it says nothing about tables, and the other three carry the comparison.
2. **Installed and photographed** on lane 3's browser site (WordPress 7.1.5, WooCommerce 11.3.1, the Modern colour scheme), with a throwaway Playwright script in the scratchpad: each plugin's main list and its settings, core's DataViews screens, and WooCommerce's settings, orders, customers and emails. Yoast's two promotional modals were closed before each picture. Then each plugin was deactivated and deleted, `wp plugin list` showed the site as before, and the posts, options, tables and user meta they left were removed. The site editor's Pages view, switched to a table for one picture, was switched back.
3. **Read** core 7.1.5's own source for the new pages (`wp-admin/font-library.php`, `wp-includes/build/routes/font-list/content.js`), WooCommerce's settings template, the DataViews 22.0.0 README and built code in `node_modules`, the `@wordpress/ui` 0.26.0 and `@wordpress/theme` 5.0.0 READMEs and tokens, and the sources under [Sources](#sources).
4. **Ours:** the 31 desktop pictures of milestone 15's walkthrough (`csb-d/docs/reviews/M15/walkthrough/`, read only). That folder holds no phone pictures yet, so the phone pictures of ours here are new, from lane 3.

## What WordPress 7.1.5 does

### Two kinds of screen

Core 7.1.5 has two kinds of admin screen, and only the new kind is the 2026 standard:

- **Classic screens**, unchanged in layout since 2013 but recoloured by 7.0's Modern scheme: Posts, Pages, Media, Users and Settings are still `WP_List_Table` and the Settings API on the grey `#f0f0f0` page. 7.0 made Modern the default scheme (`wp-admin/includes/misc.php` line 1010, "Set Modern (new default)") and rebuilt the admin's CSS on the Design System's Sass tokens (`wp-admin/css/colors/_tokens.scss`: a 4 px grid, a 2 px radius for buttons and inputs, 8 px for cards).
- **New screens**, drawn by `@wordpress/admin-ui`'s `Page` inside the classic admin's menu: Fonts (Appearance > Fonts, new in 7.0) and Connectors (Settings > Connectors). The site editor's Pages, Templates and Patterns are DataViews in their own full-screen frame.

The Posts and Pages lists in wp-admin are not DataViews in 7.1.5, whatever some 7.0 round-ups say: `edit.php?post_type=page` is the list table ([picture](admin-styling-2026/desktop-core-posts-list-table.avif)). DataViews for them lives in the site editor.

![Core 7.1.5's Fonts page: a white header with the title, tabs under it with an underline, and the content below](admin-styling-2026/desktop-core-fonts.avif)

![Core 7.1.5's Pages in the site editor as a table: a header with the title and an Add Page button, then search, filters, view settings, and rows with a bold title and a menu of actions](admin-styling-2026/desktop-core-pages-table.avif)

![Add Page opens a small modal with one field and Cancel and Create draft](admin-styling-2026/desktop-core-add-page-modal.avif)

### The page header

`@wordpress/admin-ui`'s `Page` and `Header` (as bundled in `font-list/content.js`) set the header of every new screen:

- props: `title`, `subTitle`, `breadcrumbs`, `badges`, `visual` (a 24 px icon) and `actions`, which sit at the right;
- a white band (`--wpds-color-background-surface-neutral-strong`), padded 16 px by 24 px, with a 1 px bottom border in `#f0f0f0`, sticky at the top;
- the title as an `h1` in the `heading-lg` style: 15 px, weight 600, line height 20 px, on one line with an ellipsis;
- the subtitle in 13 px, `#707070`;
- the content under it on `#fcfcfc` (`--wpds-color-background-surface-neutral`).

The handbook calls it "a header with support for a title or breadcrumbs, badges, actions such as a Save button, and tab-style links to the sections of the screen" ([admin-ui](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-admin-ui/)). Core 7.1.5 doesn't ship `admin-ui` as a script handle; a plugin bundles it or draws the same header itself.

### Tabs

Fonts puts its tabs (Library, Upload, Install Fonts) under the header, in a strip padded 0 24 px with a 1 px `#f0f0f0` bottom border: the active tab has a dark underline, the rest are plain text, with no boxes. It uses `Tabs` from `@wordpress/components`' private APIs. The Design System's ESLint rule now flags that `Tabs` and recommends `Tabs` from `@wordpress/ui` instead ([use-recommended-components](https://github.com/WordPress/gutenberg/blob/trunk/packages/eslint-plugin/docs/rules/use-recommended-components.md)), whose list takes `variant: 'minimal' | 'default'` (`@wordpress/ui` 0.26.0, `tabs/types.d.ts`).

Core still draws the old grey `nav-tab` boxes only on the About, Credits, Freedoms, Privacy and Menus screens (`grep nav-tab-wrapper wp-admin/*.php`). No settings or list screen of 7.1.5 uses them.

### Lists

DataViews' table, as core uses it on Pages:

- **One primary column**, made of `titleField`, `mediaField` and `descriptionField`: the title bold and dark, not a blue underlined link, with a thumbnail and the description under it in grey. "In the `table` layout, that column is the flexible one: the table sizes every other column to fit its content and gives the primary column whatever width is left … When the `table` view has no primary column, the last column in `fields` takes the leftover width" (DataViews 22.0.0 README, `layout`).
- **Short column headers**, 11 px, uppercase, weight 600 (DataViews' own stylesheet): Title, Author, Status. None wraps.
- **Numbers right-aligned.** A field of `type: 'integer'` or `'number'` is aligned to the end unless `layout.styles` says otherwise (`getEffectiveAlign` in `dataviews-layouts/table/index.mjs`); the README asks for `align: 'end'` on anything quantitative.
- **Actions:** one `isPrimary` action shown in the row (Edit, on a phone), the rest in the ⋮ menu. A primary action needs an `icon` (README, Actions API).
- **Creating:** the primary button at the right of the header (Add Page, Add Template) opens a small modal with one field and Cancel and Create draft, then goes to the new item. There is no form under the table.
- **Density:** `comfortable`, `balanced` (the default) or `compact` per view, which the user can change.
- **On a phone** the same view becomes the `list` layout: the thumbnail, the title, the fields under it, and the primary action as a text button.

![Core's Pages on a phone: the list layout, with the title, its fields under it, Edit, and the menu](admin-styling-2026/phone-core-pages-dataviews.avif)

### Forms, settings and notices

- **Connectors** is the newest settings screen: the header with a subtitle, then one centred column about 630 px wide of white cards, each with an icon, a name, a sentence, and one button at the right ([picture](admin-styling-2026/desktop-core-connectors.avif)).
- **Fonts** keeps a sticky footer with the Update button at the right, disabled until something changes.
- DataForm labels are 11 px uppercase (core's own Add Page modal shows TITLE). Ours match.
- **Notices:** the classic `notice` boxes with a coloured left border, through `wp_admin_notice()`. The new screens show a notice in the page only for a problem, and a snackbar for a passing confirmation.

### Dark and colour

Core's admin has no dark scheme in 7.1.5: Fonts drawn with `prefers-color-scheme: dark` is identical, pixel for pixel, to Fonts drawn light, and the only `prefers-color-scheme` in `wp-admin/css` is the site icon preview. 7.1 adds theming through `@wordpress/theme`'s `ThemeProvider` (seed colour, background, corner radius, cursor) and applies the user's colour scheme to the site editor ([Design System theming in 7.1](https://make.wordpress.org/core/2026/07/31/design-system-theming-in-wordpress-7-1/), 31 Jul 2026). Core registers the tokens as the `wp-theme` stylesheet (`/wp-includes/css/dist/theme/design-tokens.css`), so a plugin's stylesheet can depend on it at no cost.

## What WooCommerce 11.3.1 does

- **Settings** (our Settings screen lives here): the tabs are the old `nav-tab-wrapper` markup (`includes/admin/views/html-admin-settings.php` line 153), restyled by WooCommerce's CSS into core's new look: no boxes, 13 px weight 500 text, a 2 px underline in the theme colour (`#3858e9`) on the active tab, a 1 px `#dcdcde` line under the strip, padded 9 px 24 px 0. On a phone the strip stays one line and scrolls sideways.
- **Payments:** full-width white rows, each with an icon, a name, badges, a sentence and one button at the right, a drag handle at the left, and a ⋮ menu.
- **Orders** (HPOS) is still `WP_List_Table`, with the title and an outlined Add order button beside it. **Customers** is the wc-admin React table. **Emails** is a plain table with one outlined Manage button per row. The only DataViews WooCommerce ships is inside the experimental `settings-ui` bundle.

![WooCommerce 11.3's settings tabs: plain text with an underline on the active tab](admin-styling-2026/desktop-woo-settings-payments.avif)

![WooCommerce's Orders on a phone: the list table collapsed, with filters and search stacked above it](admin-styling-2026/phone-woo-orders.avif)

So WooCommerce agrees with core where it has moved (tabs, cards, one action per row) and is mid-way on lists.

## What the top plugins do

| | Elementor 4.4.2 | Yoast SEO 28.9 | Contact Form 7 6.2.6 | Classic Editor 1.7.0 |
| --- | --- | --- | --- | --- |
| Header | Its own black bar with logo, Upgrade, help and account, over every screen | Its own logo in a left column | Core's `h1` with an outlined Add button beside it | None |
| Navigation | A second, inner side menu, plus grey `nav-tab` boxes | A left side menu with sections | Admin menu only; grey `nav-tab` boxes in the editor | None |
| Lists | `WP_List_Table` (Templates) with grey `nav-tab` boxes above it | None of its own | `WP_List_Table` | None |
| Settings | Settings API rows (label left, control right), pink Save | Its own Tailwind-based design system (`yst-`): white rounded cards, toggles, icons | Classic metabox | One radio on Settings > Writing |
| Primary action | Pink button at the top right (Add New Template) | Purple buttons | Outlined button beside the title; Save in a side box | Save Changes |
| DataViews | No | No | No | No |
| Promotion | Banners, an Upgrade button, a Discounted Upgrades menu item | A Black Friday sidebar, two modals, a notice | None | None |

![Elementor's settings: its own header, an inner side menu and grey nav-tab boxes](admin-styling-2026/desktop-elementor-settings.avif)

![Yoast SEO's settings: its own design system, a side menu, cards and toggles, and an advert at the right](admin-styling-2026/desktop-yoast-settings.avif)

![Contact Form 7's list: a classic list table](admin-styling-2026/desktop-cf7-list.avif)

**They don't agree with each other, and none follows core.** Elementor and Contact Form 7 are core as of 2013, and keep the grey tab boxes we have. Yoast built its own design system, which looks modern but looks like Yoast, not WordPress. All three brand their screens, and two sell on them. None of them uses DataViews, DataForm or `admin-ui`.

**The 2026 standard points to core, not to them.** Their look is old code they can't move without breaking millions of sites, or a brand. WordPress's own Design System says plainly what it is for: "Interfaces made from the same components and tokens look and behave like the rest of WordPress, so your plugin's screens feel native to the dashboard instead of bolted on" ([Design System introduction](https://github.com/WordPress/gutenberg/blob/trunk/storybook/stories/design-system/introduction.mdx)). WooCommerce, the platform our shop owner sees most, has moved its settings that way. What the top plugins do teach is what to avoid: a second side menu, branded chrome, adverts, and the grey `nav-tab` boxes, which now mark a screen as old.

## What ours does

Our six screens: Spec tables (with one chart's page), Import and export, and Catalogue check, under WooCommerce > Builder; Settings, as WooCommerce > Settings > Builder; and the Build tab and Part specs in a product's data box.

![Our Catalogue check: grey nav-tab boxes, the Part column squeezed to a word a line, What to fix taking half the table, and an empty Actions column](admin-styling-2026/desktop-csb-catalogue-check.avif)

![Our Spec tables: Parts using it wraps over three lines beside empty space, and Add a chart is a full-width form under the table](admin-styling-2026/desktop-csb-spec-tables.avif)

![Our Spec tables on a phone: the three tabs wrap to two rows of grey boxes](admin-styling-2026/phone-csb-spec-tables.avif)

What the pictures show, and why:

1. **No primary column on a desktop.** `viewOf()` in `assets/src/admin/form/table.ts` gives the table every column and `layout: {}`, and sets `titleField` and `descriptionField` only at a phone's width (`shownView()`, D-792). So on a desktop DataViews gives the leftover width to the last column: What to fix on the Catalogue check, Read on in Spec tables. Every other column shrinks to its content, so Part wraps a word a line and Parts using it wraps its header over three lines.
2. **The SKU in brackets** ("Builder test wheels 56 (builder-test-wheels-56)") is the part's name and SKU run together in one string (`CheckScreen::findings()`, `$product->get_name() . ' (' . $product->get_sku() . ')'`), where core puts the second in `descriptionField`.
3. **Titles are blue underlined links.** Core's are bold dark text that opens the item.
4. **An empty Actions column** on the Catalogue check. The table's Fix action is `isPrimary` but has no `icon` (`form/table-view.ts`), and DataViews' table shows a primary action as an icon button; the README says an icon is "required for primary actions". So Fix shows nowhere on a desktop, and the Part column's link does its work.
5. **Grey `nav-tab` boxes** under a 23 px `h1` "Builder", then an `h2` repeating the tab's name ("Spec tables"). WooCommerce > Settings, one menu item away, shows the same kind of tabs as underlined text. On a phone our tabs wrap to two rows.
6. **Add a chart** is an `h2`, a full-width field and an outlined button under the table, not a header button.
7. **Two notices stacked** on the Catalogue check (the catalogue changed since the run; the check found 12 things), each full width.
8. **On a chart's page,** the Sizes table's headers wrap to four or five lines ("LARGEST WHEEL WITHOUT RISERS (MM)") and the Source column wraps two long URLs over five lines.
9. **Settings** reorders "Which source wins" through each row's ⋮ menu, and the empty "No attribute feeds a spec yet" sentence is centred and indented apart from its button.
10. **Import and export** shows the browser's own Choose File button, unstyled, beside DataForm's controls.
11. **The Build tab's slots** are fieldsets, each with two full-size Move up and Move down buttons and a "Settings" disclosure, about 150 px a slot.
12. **Part specs** puts one field a row at full width, and its Picture section is WooCommerce's classic label-left row (with the attachment ID in a text field) between two DataForm cards.

What already matches core: DataForm's cards and uppercase labels, the Modern blue, DataViews' search, filters and view settings, the ⋮ row menu on Spec tables, and the phone layout of a table (D-792).

## The standards

Each standard: what core does, what the top plugins do, what ours does, and what to change.

### Tables

- **Core:** a primary column of `titleField` (bold, opens the item), `descriptionField` (grey, under it) and `mediaField`; it takes the leftover width. Other columns are short, sized to their content; numbers aligned to the end; one primary action in the row and the rest in ⋮.
- **Top plugins:** `WP_List_Table` (Elementor, Contact Form 7), whose first column is also the title with row actions under it. Same idea, older look. They agree with core on a title column.
- **Ours:** no primary column on a desktop (above), links as titles, long headers.
- **Change:** set `titleField` and `descriptionField` for every table at every width, not only a phone's. Keep headers to one or two short words, with the unit in the field's `header` element or its `description`. Give numbers `type: 'integer'` or `'number'`. Use `layout.styles` (`minWidth`, `maxWidth`) only for a column of sentences, such as What to fix. Render titles through `renderItemLink` so they look like core's, not as blue links. One `isPrimary` action with an icon per row (Fix, Edit), the rest in ⋮.

### Page headers and tabs

- **Core:** one header band: the title at 15 px 600, a subtitle, the primary action at the right; tabs under it as underlined text; no repeated heading.
- **WooCommerce:** the same tabs, by CSS over `nav-tab` markup.
- **Top plugins:** branded headers (Elementor, Yoast) or the classic `h1` (Contact Form 7); Elementor and Contact Form 7 keep grey `nav-tab` boxes. They disagree with core.
- **Ours:** the classic `h1`, grey boxes, an `h2` repeating the tab.
- **Change:** draw core's header in our PHP template, with the tabs as underlined links in it. Our tabs are separate pages, so they stay a `<nav>` of links with `aria-current="page"` (as `builder-tabs.php` has them), not ARIA tabs, and need no script. The section's name and one sentence go in the header as its subtitle; the `h2` goes, or becomes the header's `h1` with "Builder" as a breadcrumb. On a phone the strip scrolls sideways on one line, as WooCommerce's does.

### Primary actions

- **Core:** one primary (filled) button per screen, at the top right of the header; creating opens a small modal.
- **Top plugins:** a button beside the title (Contact Form 7, Elementor), in their own colours.
- **Ours:** Run the check again is filled and in the page; Add chart is outlined, under the table; Download the CSV file is outlined in a card.
- **Change:** Add chart (Spec tables) and Run the check again (Catalogue check) move to the header, filled. Add chart opens `@wordpress/components`' `Modal` (core's handle, no weight) with DataForm's one field, Cancel and Add chart, as core's Add Page does. Without a script the button is a link to the form, so `no-js` keeps working.

### Forms and settings

- **Core:** cards on a light ground (Connectors), one idea a card, one action a card at the right; Save in a footer, disabled until a change (Fonts).
- **WooCommerce:** Payments' rows of an icon, a name, a sentence and one button.
- **Top plugins:** Settings API rows (Elementor), Yoast's cards and toggles. Yoast agrees with core in shape.
- **Ours:** DataForm cards, mostly right; one-field cards that collapse; full-width single fields; one classic row inside Part specs.
- **Change:** `isCollapsible: false` on a card of one or two fields, collapsed cards only where a section is rarely used. Pair short related fields with DataForm's `row` layout (width and length; nose and tail). Move Part specs' Picture into the same DataForm card style. Show the reorder of "Which source wins" as inline up and down icon buttons, not a menu.

### Empty states

- **Core:** DataViews' `empty` prop; Connectors and Payments say what's missing and give the button in the same card.
- **Top plugins:** Elementor's "No Templates found" row; nothing better.
- **Ours:** "No attribute feeds a spec yet…" centred and indented, its button apart.
- **Change:** one left-aligned block: a sentence of what would be here, and the button under it, inside the card or through the table's `empty` prop.

### Notices

- **Core:** the classic left-bordered notice for problems, one at a time; a snackbar for a passing confirmation.
- **Top plugins:** promotional banners and modals (Elementor, Yoast), which plugin guideline 11 limits and the [declared intent proposal](https://make.wordpress.org/core/2026/11/16/wordpress-notifications-and-declared-intent-proposal-for-the-path-forward/) (16 Nov 2026) would hide.
- **Ours:** two full-width notices on the Catalogue check.
- **Change:** one notice: the result ("The check found 12 things to fix"), with the stale-run sentence in it when it applies; the 111 notes as a filter's count, not a second clause.

### Spacing

- **Core:** a 4 px grid; the header padded 16 by 24; 12 px cell padding at balanced density; cards with an 8 px radius.
- **Ours:** WordPress's `.wrap` spacing, and DataViews' and DataForm's own, which already follow it; the Build tab's slots about 150 px each.
- **Change:** use the `--wpds-dimension-*` tokens from core's `wp-theme` stylesheet in our CSS, not fixed pixels; `compact` density on the Sizes table; the Build tab's slots one line each.

### Typography

- **Core:** 13 px body, 15 px 600 page titles in the new header, 11 px uppercase table headers and labels, grey 13 px subtitles and descriptions.
- **Ours:** the classic 23 px `h1` and a 14 px `h2` for the same page.
- **Change:** the header above, with the `--wpds-typography-*` tokens; nothing else.

### Phone layouts

- **Core:** the list layout, the primary action as a text button, the header kept; the tabs on one line.
- **WooCommerce:** tabs that scroll; the list table collapsed to its title column.
- **Ours:** the list of D-792 works; the tabs wrap to two rows of grey boxes; the description runs to five lines before the table.
- **Change:** the tab strip (above); the description in the header's subtitle, which core keeps to a line or two.

### Dark

- **Core:** none in 7.1.5; theming through `ThemeProvider` only.
- **Top plugins:** none.
- **Change:** nothing. Keep our colours on `--wp-admin-theme-color` and the `--wpds-*` tokens, so when core turns on a dark scheme our screens follow it.

## What to change

Estimates are a lane's working time including the spec's test cases first, the walkthrough pictures and /verify: **S** about 2 hours, **M** about half a day, **L** a day or more. None needs a new dependency: `wp-theme`, `wp-components` (`Modal`) and DataViews' options are already in core or in our bundle.

### Must: looks broken or dated next to core

1. **Catalogue check's table** (M). Split the SKU out of `about` into its own `sku` field; then `titleField: 'part'` and `descriptionField: 'sku'` at every width, so no brackets; What to fix (`says`) as a column with `layout.styles.says = { minWidth: '16rem', maxWidth: '32rem' }`; Kit, Slot and Kind short; the `open` action given an `icon` (`edit`), so Fix shows in Actions; titles through `renderItemLink`. This is `viewOf()` and `shownView()` in `form/table.ts`, the `opens` action in `form/table-view.ts`, and the table description in `src/Admin/Form/Table.php` (a `titled()` beside `narrow()`), so the fix reaches every table built from it.
2. **The Builder page's header and tabs** (M). One header band in `templates/admin/builder-tabs.php` and the three templates: the title, the tab's sentence as subtitle, the screen's primary action at the right, the tabs as underlined links under it; the repeated `h2` gone. CSS only, under 1 kB, from core's numbers: a white band, `padding: 16px 24px`, `border-bottom: 1px solid var(--wpds-color-stroke-surface-neutral-weak)`; the tabs 13 px 500 with `border-bottom: 2px solid var(--wp-admin-theme-color)` on `[aria-current="page"]`, and `overflow-x: auto; white-space: nowrap` on a phone. The stylesheet depends on `wp-theme`.
3. **Spec tables' list** (M). `titleField: 'maker'` at every width in `spec-tables-list.ts` (Sizes, Parts and Read on are already `integer` and `date`); the Parts using it header shortened to Parts, or `layout.styles.parts = { minWidth: '7rem' }`; Add chart as a filled header button opening `Modal` with DataForm's one field, a link to the form without a script.
4. **A chart's Sizes table** (M). Short labels with the unit (Axle, in) in each field's `header`; Source as a link named by its site, the full address in its `title` and in the row's edit form; `density: 'compact'`; `titleField: 'size'`. Breadcrumbs (Spec tables / Independent) in the header in place of the "All spec tables" link.

### Should: clearly better

1. **One notice on the Catalogue check** (S): the result, with the stale-run sentence in it; Run the check again in the header (item 2 above).
2. **Settings' Which source wins** (S): inline Move up and Move down as `isPrimary` actions with the `arrowUp` and `arrowDown` icons, disabled at the ends; the empty mapping state left-aligned with its button.
3. **Cards that don't collapse** (S): `isCollapsible: false` on every card of one or two fields (Chart on a chart's page; Builds in Settings).
4. **Import's file control** (S): style the native input's `::file-selector-button` as a secondary button, with the limits as its description; the steps as a stepper, the current one in the theme colour.
5. **The Build tab's slots** (L): each slot a DataForm `card` with `isOpened: false` and a `summary` of its name and part count, the moves as 24 px icon buttons (WCAG 2.5.8's target size) beside the drag handle.
6. **Part specs** (M): DataForm's `row` layout for paired measurements (width and length; nose and tail; axle and hanger), and the Picture section as a DataForm card with the image's thumbnail and a Choose image button, not an ID field in a classic row.

### Could

1. **Tokens in our stylesheet** (S): replace fixed greys and pixels with `--wpds-color-*`, `--wpds-dimension-*` and `--wpds-typography-*`, so a 7.2 `ThemeProvider` or a dark scheme reaches our screens.
2. **The user's density** (S): let the view config offer density on each table (it does by default), and keep the user's choice with the view (D-792's persistence).
3. **A centred column for Settings** (S): a `max-width` of about 960 px on the cards, as Connectors does, so a wide screen doesn't stretch a one-line field to 1,200 px.
4. **`admin-ui`'s own `Page`** (L, needs Zach): bundling `@wordpress/admin-ui` would give core's header exactly, with breadcrumbs and badges, but adds to the 170 kB admin budget for what the CSS above draws for nothing. Worth it only when core ships it as a handle.

## Sources

- wordpress.org plugin API, `query_plugins`, `browse=popular`, read 30 Nov 2026.
- [WordPress 7.0 Field Guide](https://make.wordpress.org/core/2026/05/14/wordpress-7-0-field-guide/), Make WordPress Core, 14 May 2026: the Modern scheme, view transitions, the Fonts page.
- [DataViews, DataForm, et al. in WordPress 7.0](https://make.wordpress.org/core/2026/03/04/dataviews-dataform-et-al-in-wordpress-7-0/), Make WordPress Core, 4 Mar 2026: the `activity` and `pickerTable` layouts, density on lists, the `details` form layout, `isCollapsible`, `editVisibility`.
- [Design System theming in WordPress 7.1](https://make.wordpress.org/core/2026/07/31/design-system-theming-in-wordpress-7-1/), Make WordPress Core, 31 Jul 2026: the `wp-theme` stylesheet and `ThemeProvider`.
- [WordPress Design System introduction](https://github.com/WordPress/gutenberg/blob/trunk/storybook/stories/design-system/introduction.mdx), Gutenberg Storybook source, read 30 Nov 2026.
- [`@wordpress/admin-ui`](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-admin-ui/), Block Editor Handbook, read 30 Nov 2026.
- [`use-recommended-components`](https://github.com/WordPress/gutenberg/blob/trunk/packages/eslint-plugin/docs/rules/use-recommended-components.md), Gutenberg's ESLint plugin, read 30 Nov 2026: `Tabs` from `@wordpress/ui` over `@wordpress/components`.
- `@wordpress/dataviews` 22.0.0 README and `build-module/components/dataviews-layouts/table/index.mjs`; `@wordpress/ui` 0.26.0 README and `tabs/types.d.ts`; `@wordpress/theme` 5.0.0 README and `prebuilt/css/design-tokens.css`; all in this repository's `node_modules`.
- WordPress 7.1.5's `wp-admin/font-library.php`, `wp-admin/options-connectors.php`, `wp-admin/includes/misc.php`, `wp-admin/css/colors/_tokens.scss` and `wp-includes/build/routes/font-list/content.js`, in lane 3's wp-env.
- WooCommerce 11.3.1's `includes/admin/views/html-admin-settings.php` and the computed styles of its settings tabs, in lane 3's wp-env.
- Earlier research: [admin-2026.md](admin-2026.md), [admin-ux-2026.md](admin-ux-2026.md) and [admin-handbooks-2026.md](admin-handbooks-2026.md). The second says 7.0 made Posts, Pages and Media DataViews; on 7.1.5 they are still list tables in wp-admin, and DataViews in the site editor.

## Pictures

| Picture | Shows |
| --- | --- |
| [desktop-core-fonts](admin-styling-2026/desktop-core-fonts.avif), [phone-core-fonts](admin-styling-2026/phone-core-fonts.avif) | Core's `admin-ui` header and underlined tabs |
| [desktop-core-connectors](admin-styling-2026/desktop-core-connectors.avif) | Core's newest settings: header with subtitle, centred cards |
| [desktop-core-pages-table](admin-styling-2026/desktop-core-pages-table.avif), [phone-core-pages-dataviews](admin-styling-2026/phone-core-pages-dataviews.avif) | DataViews table and list, header action |
| [desktop-core-add-page-modal](admin-styling-2026/desktop-core-add-page-modal.avif) | Create in a modal |
| [desktop-core-templates-dataviews](admin-styling-2026/desktop-core-templates-dataviews.avif) | DataViews grid |
| [desktop-core-posts-list-table](admin-styling-2026/desktop-core-posts-list-table.avif) | Core's wp-admin Pages, still a list table |
| [desktop-woo-settings-general](admin-styling-2026/desktop-woo-settings-general.avif), [desktop-woo-settings-payments](admin-styling-2026/desktop-woo-settings-payments.avif), [phone-woo-settings-payments](admin-styling-2026/phone-woo-settings-payments.avif) | WooCommerce's underlined settings tabs, Payments' rows |
| [desktop-woo-orders](admin-styling-2026/desktop-woo-orders.avif), [phone-woo-orders](admin-styling-2026/phone-woo-orders.avif) | Orders, a list table |
| [desktop-woo-customers](admin-styling-2026/desktop-woo-customers.avif) | Customers, wc-admin's table |
| [desktop-woo-settings-emails](admin-styling-2026/desktop-woo-settings-emails.avif) | Emails, a plain table with one button a row |
| [desktop-elementor-home](admin-styling-2026/desktop-elementor-home.avif), [desktop-elementor-settings](admin-styling-2026/desktop-elementor-settings.avif), [desktop-elementor-templates](admin-styling-2026/desktop-elementor-templates.avif) | Elementor's branded header, side menu, `nav-tab` boxes, list table |
| [desktop-yoast-dashboard](admin-styling-2026/desktop-yoast-dashboard.avif), [desktop-yoast-settings](admin-styling-2026/desktop-yoast-settings.avif), [phone-yoast-settings](admin-styling-2026/phone-yoast-settings.avif) | Yoast's own design system |
| [desktop-cf7-list](admin-styling-2026/desktop-cf7-list.avif), [desktop-cf7-edit](admin-styling-2026/desktop-cf7-edit.avif), [phone-cf7-list](admin-styling-2026/phone-cf7-list.avif) | Contact Form 7's list table and `nav-tab` editor |
| [desktop-classic-editor-writing](admin-styling-2026/desktop-classic-editor-writing.avif) | Classic Editor's one setting |
| [desktop-csb-spec-tables](admin-styling-2026/desktop-csb-spec-tables.avif), [phone-csb-spec-tables](admin-styling-2026/phone-csb-spec-tables.avif) | Ours: Spec tables |
| [desktop-csb-catalogue-check](admin-styling-2026/desktop-csb-catalogue-check.avif), [phone-csb-catalogue-check](admin-styling-2026/phone-csb-catalogue-check.avif) | Ours: Catalogue check |
| [desktop-csb-import](admin-styling-2026/desktop-csb-import.avif) | Ours: Import and export |
| [desktop-csb-settings](admin-styling-2026/desktop-csb-settings.avif) | Ours: Settings in WooCommerce's chrome |
