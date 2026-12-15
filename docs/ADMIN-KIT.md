# The admin kit

M15's screens are built on one kit: a server form, described once in PHP, that DataForm 22 stands in front of in the browser. This page is how a screen uses it. The reasons are in D-553 (the pin) and D-571 (the mount), and the research in `docs/research/admin-handbooks-2026.md`.

## Contents

- [The contract](#the-contract)
- [A screen, in PHP](#a-screen-in-php)
- [A screen, in the browser](#a-screen-in-the-browser)
- [A list, in the browser](#a-list-in-the-browser)
- [A table of records](#a-table-of-records)
- [A table's saved view](#a-tables-saved-view)
- [What DataForm does that a screen should know](#what-dataform-does-that-a-screen-should-know)
- [Budgets and checks](#budgets-and-checks)
- [Tests to copy](#tests-to-copy)

<!-- Each section added to this page gets its line above. -->

## The contract

1. **The server's form is the page.** A screen prints its controls, nonce and Save button as it would with no script. With no script, that is what the shop owner uses, and it must work alone.
2. **The script stands in front of it.** DataForm is drawn before the server's controls, which are hidden but still posted. Each edit is written into the server's control of the same input name, with a bubbling `change`.
3. **The server decides.** A field's limits are hints. While the kit is mounted the browser's own validation is off, and what the server refuses comes back on its field, shown as the page loads, until that field is edited.

4. **Leaving warns only after a change.** The browser's own prompt shows when something differs from what the page loaded with, so a value changed and changed back asks nothing. A Save leaves without it; a Save that something stopped warns after, unless a script sends the form itself once it is done, as WooCommerce's product screen does after saving a changed variation (#201).

## A screen, in PHP

```php
use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Errors, Field, Form, KitAssets, Mount};

$form = Form::of(
    'cbuild-settings',
    array(
        Field::of( 'lead_days', 'cbuild[lead_days]', __( 'Assembly time', 'creative-skateboard-builder' ), 'integer' )
            ->help( __( 'Business days to assemble a board.', 'creative-skateboard-builder' ) )
            ->rules( required: true, min: 0, max: 30 )
            ->value( $saved['lead_days'] ),
        Field::of( 'unit', 'cbuild[unit]', __( 'Unit', 'creative-skateboard-builder' ), 'text' )
            ->control( 'select' )
            ->choices( array( 'mm' => __( 'Millimetres', 'creative-skateboard-builder' ), 'in' => __( 'Inches', 'creative-skateboard-builder' ) ) )
            ->value( $saved['unit'] ),
    ),
    array( Card::of( 'builds', __( 'Builds', 'creative-skateboard-builder' ), array( 'lead_days', 'unit' ) ) )
)->failed( $errors ); // Errors::none()->with( 'lead_days', $message ), from the last refused save.

echo Mount::open( $form );
// The server's own controls, named as the fields' input names, each with the id Mount::controlId( $form, 'lead_days' ).
echo Mount::close();
```

A screen whose controls keep the ids they had before the kit names each with `Field::at( id )`, and `Mount::controlId()` gives it back.

Where the server refused anything, `Mount::open()` prints one summary first: an inline error notice that says how many fields need a change and links to each, with its label and message. With a script, the summary takes focus as the page loads and each link moves focus to DataForm's control for the field. With none, each link goes to the server's control by `Mount::controlId()`, so give each control that id. A screen prints no other notice for its refusals. A message that already starts with its field's label is listed as it is. On WooCommerce's product screen, whose own notice at the top of the page lists each refusal with a link, the form is `listedByHost()`: the summary is printed hidden, its links kept for the screen's script to follow the notice's to DataForm's controls (D-772).

On the screen's own `admin_enqueue_scripts`, `KitAssets::enqueue( '<screen>', CBUILD_PATH, CBUILD_URL, $also )` loads `build/admin/<screen>.js` with the dependencies the build wrote, after the script every screen shares, `build/admin/kit.js` (handle `KitAssets::SCRIPT`, D-681), and the kit's shared stylesheet with its right-to-left copy. The shared script holds the kit, DataForm and DataViews, registered once with its own version, so a browser keeps it from one screen to the next; a screen's own script is its few kB and webpack's runtime, which runs the shared code. Before the script it gives WordPress's `default` domain core's translations of the bundled DataViews' words, from the file core keeps for `wp-media-utils` (D-582): DataViews asks for its words there, and the kit has none of its own in the browser. `$also` names handles of the page's own the script must come after, such as the product screen's `wc-admin-product-meta-boxes` (D-609).

A screen whose kit loads only once a part of the page is opened, as Part specs on the product page does (D-621), calls `KitAssets::later( '<screen>', CBUILD_PATH, CBUILD_URL, '<handle>' )` with the handle of its own script, registered first: the kit's stylesheet loads, the screen's dependencies and the shared script's, and `wp-i18n`, become that script's, and core's words come before it. `KitAssets::addresses( '<screen>', CBUILD_PATH, CBUILD_URL )` is the shared script's address and then the entry's, each with its version, which the page carries, separated by spaces, for the script to add in that order when it is needed (Part specs' `data-cbuild-kit`); none where either was not built.

- **Field:**
  - `of( id, name, label, type )` takes DataForm's types;
  - `help()`, at most 140 characters in English and in each shipped translation. Its words carry a translators' comment that gives the limit, `/* translators: A field's help, 140 characters at most. */`, before `__()` and wherever the words are written, as in an array the help is later taken from. `HelpLengthTest` finds the helps by that comment and fails CI on one over the limit or a `->help(` whose words lack it. At run time a longer help, from a translation the plugin does not ship, is drawn whole and wraps (D-740);
  - `control()` names one of DataForm's controls;
  - `choices()`, `rules()`, `placeholder()`;
  - `suffix()`, a unit or a word drawn after the control (DataForm's configured control, `{ control, suffix }`);
  - `readOnly( source )` for a value set elsewhere, with where: drawn as its control turned off, with the source as its description, since DataForm's own `readOnly` draws the value alone with no description in the regular layout. Its text and unit are #757575, 4.6:1 on white, where DataForm greys them to 3.3:1 (D-621);
  - `visibleWhen( field, values )` shows a field only while another holds one of the values;
  - `drawn( id, label, controlId )`: a part of the server's form shown in its card as the server drew it, with the listeners and state its own scripts gave it, for what DataForm can't draw yet, such as a list WooCommerce's own searches fill (D-609). Its controls post as they always did, and the kit writes nothing for it;
  - `says( id, label, words )`: a read-only field that only says something, for a closed card's summary.
- **A list:** `Field::rows( rows, name, label )` for rows of columns, where `rows` is the list's `Rows` (D-1183). `Rows::of( id, columns, max )` takes at most 100 rows (a maker's chart's sizes, D-640). Each column is a field whose name is what follows a row's place, such as `[size]`, so a row posts as `cbuild[guide][0][size]`. Each piece returns a new copy, and a list refuses a piece that names a column it has not, or one its table does not show, in whatever order the pieces are given.
  - **`Rows`, what the list holds:**
    - `listed( rows )`: the rows, each a value by column id;
    - `carries( columns )`: columns a row posts as it was given them, shown neither in the table nor the modal, such as a figure a chart holds that none of its columns shows. A carried column posts only where it holds a value (D-640);
    - `range( id, label, from, to, message, words, separator )`: two columns shown as one range, one column of the table in the words given (`both`, `from` and `to`, such as "%1$s to %2$s", "From %s" and "Up to %s") and one field of the modal with the two side by side (DataForm's `row` layout). The modal refuses a row whose first end is over its second where both are plain numbers or fractions in the separator given, and says the message on the first; the server still decides what it cannot read (D-640);
    - `editedBy( edits )` and `drawnBy( table )`: the two pieces below.
  - **`RowEdits`, how the shop owner changes the rows** (`RowEdits::of()`):
    - `words( add, edit, empty, full )`: the Add button, the modal's title for a row, what it says with no rows (what a row is for, and the first step), and what it says once full;
    - `ordered( moved )`: Move up and Move down, where order matters. `moved` is where a moved row now is, translated, which a screen reader hears: `%1$s` the words its first column shows, `%2$d` its place from 1 and `%3$d` how many rows there are, such as "%1$s is now layer %2$d of %3$d." (#203, D-1053);
    - `fixed( moved )`: a set of rows that is only moved, with no Add, Edit or Remove, such as an order of sources; `moved` as `ordered()` takes it;
    - `distinct( columns, message )`: the modal refuses a row whose values in those columns are another row's, and says the message.
  - **`RowsTable`, how the table draws the rows** (`RowsTable::of()`), each column named by its id or the range's:
    - `narrow( title, columns )`: what the table shows at a phone's width, 782 pixels and under: the title column, as DataViews' primary column, and the columns beside it. A row's Edit shows the rest. Without it, every column is shown (D-792);
    - `titled( title )`: the column drawn as DataViews' title, bold and given the spare width at every width (D-1000), said in a screen table's shape, `{ title }` (`TitleColumn`, D-1230);
    - `headed( headings )`: a short heading for each column named, such as "Axle (in)"; the label stays the column's name in the modal and the words a screen reader reads (D-1000);
    - `figures( columns )`: columns of numbers, aligned to their end (D-1000);
    - `linking( columns )`: columns whose addresses draw as links named by their site, held between 10 and 16 rem (D-1000);
    - `compact()`: DataViews' compact rows, for a list of figures (D-1000).
- **A date** (`'date'` with no control of its own) is the browser's own date field, as the server's form draws it with no script, kept as YYYY-MM-DD (`date.ts`). DataForm's own date control is a range's calendar, always open under its presets, and it widened a list's modal as it loaded; a control named for the field, such as `datetime`, is still DataForm's (D-793).
- **A list shown by another field:** `visibleWhen()` on the list itself, as on any field.
- **A choice offered by other fields:** `choices( choices, when )` takes, by a choice's value, the other fields and the values each must hold for it to be offered, as `visibleWhen()` takes them for a field. The kit draws the field as WordPress's own select listing the choices offered as the form now holds (`offered.ts`), moves a field left on a choice no longer offered to the first one offered and writes that into the server's control, and gives the server's select each choice it may be written with as it mounts. "The 3D view opens on" lists a place while its view button is on (#260, D-2173).
- **A column shown by another:** `visibleWhen()` on a column names another column of its row. The modal shows it only while that column holds one of the values, and Done empties it once it does not, so a row never posts what was hidden.
- **Card:** `of( id, label, fields )`, then `closed( summaryFieldId )` to start it shut with a field's value in its header, `paired( pairs )` for short related fields drawn side by side, DataForm's row layout, each pair where its first field stands and a pair the card does not hold whole left out (a deck's width and length, D-1066), and `help( sentence )` for a sentence under its heading that belongs to none of its fields, held to 140 characters as a field's help is, with the comment `/* translators: A card's help, under its heading, 140 characters at most. */`.
- **Form:** refuses a duplicate id, and a condition, card or summary that names an unknown field. `failed( $errors )` opens the cards that hold an error. `listedByHost()` prints the summary hidden, where the page's own notice lists the refusals (D-772). `leftToHost()` is for a page that warns before it is left by itself, as WooCommerce's Settings do: the kit adds no second warning. The product screen is not one: WordPress warns there only for the title and the description, so the Build tab and Part specs keep the kit's warning (#201).

## A screen, in the browser

Each screen has an entry, `assets/src/admin/<screen>.ts`, that calls `mountAll()`. The product page's entry also calls `watchVariations()`: WooCommerce loads the variations by Ajax and empties and fills them again on each page and save, with no event first, so the kit watches the panel, mounts each kit it gains and gives back each it loses. `mountAll()` leaves the variations' kits to it.

A part the server drew (`Field::drawn()`) is moved into its card as the kit mounts and back as it unmounts, the same element, not a copy, so its own scripts keep working on it. A change inside it, `change` or `input`, counts as a change of the form, so the page warns before it is left though the kit wrote nothing. A screen's own script that moves something in it without an event of the browser's, as the Build tab's Move buttons do, dispatches a bubbling `change` itself.

A list announces its change from the server's own control for it, which still dispatches while turned off: WooCommerce's settings bind their listener to each input the page loaded with, so an input the kit adds is never heard, and the Save button would stay off.

`watchVariations( within, ready )` takes a test of whether a kit is to be mounted yet: the product page's Part specs mount a variation's kits once its row is opened, by its heading's class or by Expand's style, not when WooCommerce loads it, and keep them mounted until the row is emptied. The watcher hears both.

A page whose links name the server's controls by their ids (`Field::at()`), as the Catalogue check's do, moves to DataForm's control for the same field with `reach( control )` (`reach.ts`): it finds the control by the field's label, opens a shut card or a folded `details` that holds it, waits a few frames for a card's fields to be drawn, and moves focus there. A control inside a part the server drew is reached in that part, once its card has drawn it: the control, or where a script hides it, the part's first control shown, as Part specs' Picture hides its ID field behind Choose and Remove (D-1066).

Several kits may share one form, as the variations do. The form's own checks stay off until the last gives it back. A list posts its rows as it mounts without a `change`, so a variation loaded is not a variation changed, and after an edit it fires one from an input, which is what WooCommerce listens for.

The kit, in `assets/src/admin/form/`, imports only its own modules and WordPress's packages. ESLint refuses anything else, so the agency's other plugins can copy it.

## A list, in the browser

The kit draws a list as a DataViews table with each column, and nothing else: no search, filters or view settings.

- **Add** opens a modal holding DataForm for one row. Its form is the modal's own, so the browser holds a required column, and Enter is Done. At its most rows, Add is turned off and the list says it is full.
- **Each row's menu** holds Edit, which opens the same modal with the row, Move up and Move down where the list is ordered, and Remove.
- **Remove** says "Row removed." with Undo, which puts the row back where it was. The Undo stays until it is closed or the list changes again, and focus goes to Add.
- **The server's controls for the list** are its no-script form. While the kit is mounted they are turned off, and the kit posts the rows as they stand, under the same names. With no script, print the rows as inputs and a spare row for one more, and leave a blank row out when saving.
- **A range** shows as one column. In the modal, while its first end is over its second, the first control holds the range's message as its validity, so the browser keeps the modal open, and Done refuses it as well, with the message under the form.
- **A carried column** rides with its row through every edit and posts with it; nothing draws it.
- **A refusal of the list** is shown under its table. The summary's link moves focus to the list, which the message describes.

## A table of records

What a screen lists and nobody edits in place, such as an import's changes or the Catalogue check's findings, is a `Table` (D-630). The screen prints its own table between `TableMount::open( $table )` and `Mount::close()` (D-1229, D-1503), which is the page with no script; the script draws a DataViews table of the same rows in front of it and hides the server's.

```php
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;

$table = Table::of( 'cbuild-changes', __( 'What would change', 'creative-skateboard-builder' ), array( 'row' => __( 'Row', … ), 'part' => __( 'Part', … ), 'spec' => __( 'Spec', … ) ) )
    ->numbered( 'row' )
    ->searched( array( 'part' ), __( 'Search by part', … ) )
    ->filtered( 'spec', $specs )
    ->paged( 50 )
    ->listed( $rows ); // Each row an `id` and a value for each column; listed last.

echo TableMount::open( $table );
// The server's own table, and its "And N more." where it cuts the rows.
echo Mount::close();
```

- `of( id, label, columns )`: the label names the table's region.
- `listed( rows )`: each row's `id` and a value by column, and the address a linked column goes to. At most 5,000 go to the script (`ROWS_LIMIT`); `beyond()` counts the rest, and the table says "And N more." under itself from `KitWords::more()` (D-1231).
- `numbered( column )`: whole numbers, sorted as numbers and written as the page's language writes them.
- `searched( columns, label )`: the search field, matching those columns alone.
- `filtered( column, choices, shown, added )`: a filter of the column's values, each shown by its label; `shown` is the values it opens filtered to, and `added` the values offered since 1.8.0, which a view kept before 1.9.0 never knew (below; D-2172).
- `linked( column, link )` draws a column as a link to the row's address under `link`; `opens( column, label, named )` adds the row action that goes there, such as Fix. `named`, with one `%s` for the row's link, such as "Fix %s", names each row's button for a screen reader, since DataViews gives a button its label alone, and a list of them read the same word over and over; the words shown stay the label (D-792).
- `titled( title, description )`: the title column at every width, as core's row titles are: bold, given the spare width, linked through DataViews' own link where the column is linked, with the description column under it in grey (D-1000).
- `sized( column, min, max )`: a column of sentences held between two widths in rem, where it wraps; a desktop table otherwise keeps each cell to one line (D-1000).
- `narrow( title, description, columns )`: what a phone's width, 782 pixels and under, shows: the title column, as DataViews' primary column, with the description column under it in the same cell, and the columns beside them. The view a user keeps is the wider one: a change made at a phone's width keeps the wider view's columns (D-792).
- `picked( name, submit, column, values, words )`: an action on the rows picked whose column holds one of the values. It asks once, with how many as a label and a number (`words['count']`, one `%s`, so no plural is built in the browser), then posts their ids under `name` by the server's button `submit`, its boxes for them cleared first. With no script, the server's table gives each such row a checkbox of that name.
- `kept( screen )`: the view kept for each user (below). `paged( rows )`: 5 to 100 a page, 20 unless said. `empty( words )`: what it says where no row is left to show.
- From 1.7.0 (D-1826), `TableExtras::of( table )` says four things more, each a step that returns a copy, and prints the mount with `open()`. They are on a class of their own because a request that began on 1.6.0 can hold `Table` without them (D-1351):
  - `asks( form, field, rows, words )`: a row action that asks first, such as Delete. Its modal's header is the row's own question, then the row's sentence (such as what it loses; nothing where it is empty), both given in `rows` by the row's id. Then come `words['gone']`, said of every row, `words['keep']` and `words['confirm']`. Confirm writes the row's id into the input `field` of the page's form with the id `form` and sends it, nonce and all, as the server's own page does with no script.
  - `offers( label, link )`: under an empty table's words, a button to add its first row. Where the page's header has an action drawn for the same link (`data-cbuild-for`, as the Spec tables' Add chart is), the button presses it; otherwise it follows the link.
  - `headed( column, short )`: the column's heading short, so it keeps to one line, its whole name kept for a screen reader (D-1000).
  - `sortedBy( column, values )`: the column sorts by a value each row keeps beside the words it shows, given by the row's id, such as a day kept as YYYY-MM-DD under the day as the site writes it. A row with no value sorts as nothing.

In the browser, `mountTables()` (`table-view.ts`) mounts each. Every row is on the page, so the search, filters, sort and pages run in the browser (`filterSortAndPaginate`). The logic is in `table.ts`, tested without React.

Every table the kit draws, a list's among them, wraps its cells, titles and headings at a space or a hyphen, where DataViews 22 keeps each on one line: a sentence in a cell made the Catalogue check's table 1,621 pixels wide in a 1,238-pixel box (D-792). `tests/e2e/admin-tables.spec.ts` holds each screen's tables to their box at 1,440 and 390 pixels.

## A table's saved view

`savedView( screen, fallback )` (`views.ts`) keeps a table's view for each user in core's preferences, which core saves to the user's `persisted_preferences` meta on every admin page. `load()` gives the view kept, at its first page, or the fallback; `save( view )` keeps the columns, sort, filters and page size, never the page or a search.

A view knows what it chose about (`known.ts`, D-2172). It is kept with each filtered column's values as the table offered them, and as it loads, a filter that shows some values shows too each value the table opens showing that the view did not know, so a kind added after the view was kept is never hidden by it. A value it knew and dropped stays dropped. A view kept before 1.9.0 knew each value but those the column says it `added`. Each screen's script depends on `wp-preferences` (`Assets`), and the uninstaller takes the plugin's scopes out.

## What DataForm does that a screen should know

- **A number field emptied gives undefined.** The kit writes it as an empty value, so a rank or a limit can be taken off.
- **A control the server drew turned off is turned on once the kit writes into it.** A screen may draw a control disabled so it sends nothing until it is used, as Part specs' closed groups are (issue #23); one the kit changes is sent, and no other is.
- **Number fields are sent as typed.** From 1.11.0 a field that says 30 at most posts 99 when 99 is typed, and the server refuses it on its field with its own words, as the form with no script has it; DataForm's number control is given no least or most, as it brought a number within them as it was left, and the save said nothing of it (D-3296). The field's help gives the range. A rule only the server knows, such as one field against another, comes back as a refusal the same way.
- **WooCommerce's options panels float labels.** From 500 pixels up, `.woocommerce_options_panel` floats a label 150 pixels to the left of its field. The kit's stylesheet puts DataForm's layout back inside any options panel, leaving a part the server drew to its screen (D-770); a kit elsewhere in WooCommerce's screens needs a reset of its own, as Part specs' variations have (D-621). `tests/e2e/admin-layout.spec.ts` holds every screen's labels inside their cards on a desktop.
- **Validity nests under cards.** `validityOf()` handles it. A screen passes errors by field id.
- **A message shows once a field is left.** The kit shows the server's refusals as the page loads (`reveal()`); the summary names them too, and takes focus.
- **A required field's label gains "(Required)",** translated. The summary's links find a control by its label, the same words first, then the label and more after a space.

## Budgets and checks

- **Budgets:** what a screen's page downloads as it loads, the shared script and the screen's own added together, is held to 170 kB with Brotli (`tools/budget.mjs`, D-681), and each of them, and each part loaded later, to the same line on its own; the kit's stylesheet to the stylesheets' 10 kB. The budget prints each page with every part it can load later as well, measured and not held.
- **The shared script:** `tools/admin-chunks.cjs` names the six screens' entries; webpack puts each module all of them hold in `build/admin/kit.js`, beside `kit.css`, and leaves a module only some hold in each of theirs. A new screen is a line there, in `webpack.config.js`' entries and in `KitAssets::SCREENS`.
- **Parts loaded once drawn:** DataViews' date controls, its layouts but the table, and a filter's search are chunks of their own (`build/admin/kit-dates.js`, `kit-layouts.js`, `kit-search.js`), loaded the first time a screen draws one (`tools/admin-chunks.cjs`, D-680). A screen needs nothing for it: they load from the screen's own script. A new part to defer is a line in `LATER`, and `tests/js/admin-chunks.test.ts` checks that DataViews still imports it where it is stood in.
- **Private APIs:** `npm run private-apis` (in `npm run check`) fails if a bundled package reaches a private WordPress API beyond `@wordpress/ui`'s one fallback.
- **The kit's own page:** `tests/e2e/admin-kit.spec.ts` runs the whole contract on a fixture page of its own.

## Tests to copy

A sibling plugin that takes the kit copies its tests' helpers with it, each kept apart in a folder of its own (D-804):

- **`tests/e2e/support/admin-kit/`**, Playwright's helpers: `core()` (`core-words.ts`) names what DataViews and DataForm say in core's words, in the site's language (D-582, D-722), and `forgetView()` (`views.ts`) forgets a table's saved view so it opens as the server asks (D-630).
- **`tests/e2e/mu-plugins/admin-kit/fixture-page.php`**, the kit's fixture page under Tools, which `tests/e2e/admin-kit.spec.ts` runs the whole contract on. WordPress loads a must-use plugin only at the folder's top, so `tests/e2e/mu-plugins/cbuild-e2e-admin-kit.php` loads it; copy both, and map the folder as `.wp-env.json` does.
- **`tests/e2e/admin-kit.spec.ts`**, the contract on that page, and **`tests/js/admin-form-*.test.ts`**, the kit's logic without React.

The kit has no PHP test helper of its own: its integration tests read what `Mount` and `Table` print with PHP's DOM alone.

Each row's menu in a list or a table is named by its row's first cell, "Actions for 8", where DataViews names every one "Actions" (D-801): find it by that name.
