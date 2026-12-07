### Fixed

- See it at real size no longer opens the board from before a pick in the moment between the pick and its answer: from the pick, the button says it is busy until the picked board is made (#257, D-2170).
- A mixed wheel pack sold in sizes now shows its four wheel faces in the 3D view: each size takes the pack listed on its product. The Catalogue check asks the sizes the kits offer, so it names a pack whose sizes the 3D view draws plain, and the specs import refuses `pack_wheels` on a size's row and names the product's row to put it on (#256, D-2171).
- The Catalogue check no longer hides findings of the kind "Offered with a usual value assumed" behind a view saved in 1.7.0. A saved table view now shows each kind it didn't know about where the table opens showing it, and keeps hidden a kind it chose to hide (#258, D-2172).
- On the Build tab, "The 3D view opens on" follows the view buttons as they change: a place whose button is turned off leaves the list, and the choice goes back to the build; a place turned on joins it, before the kit is saved (#260, D-2173).
- The Mixed pack tick's help and the Catalogue check's sentence for a pack drawn with plain faces now say that the 3D view can take the faces from a product photo of the pack's four wheels, in a square or a row, once Mixed pack is ticked (#261, D-2174).
