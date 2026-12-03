### Changed

- The admin's scripts keep their own types to themselves where nothing else reads them (M17's cohesion review, C-102a).
- The admin kit's four modals draw their Cancel and answer buttons through one helper, and the Part specs form names its panel through the constant the panel's loader exports (M17's cohesion review, C-101).
- The Build tab's links, the Part specs links and the kit's reach open a product tab and reach a control through one module (M17's cohesion review, C-100).
- The admin kit reads the descriptions the server printed in one module, the list modal holds its own range check, and the Build tab's slot headings have a module apart from moving rows (M17's cohesion review, C-102).
- A form, a table and the list of charts stand in front of the server's markup through one helper (M17's cohesion review, C-99).
