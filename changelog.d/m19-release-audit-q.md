### Fixed

- Where a kit's settings are refused whole, the Build tab's notice says nothing on the Layout and 3D view cards was saved, nor the width guide, wheel guide, slots' questions or assembly time, where it named only four of them (D-2390).
- The graphic editor's form without the script checks the deck before it keeps an upload: for a deck sold out, no longer taking a graphic or no longer the build's, the file is neither kept nor counted, and the editor says to choose another deck, where it kept the file, placed nothing and said nothing (D-2391).
- The builder's chip groups name a global attribute through WooCommerce's `woocommerce_attribute_label` filter, as WooCommerce's own pages do, so a translation plugin's name for it is shown (D-2392).
- The Build tab's Rules card without the script names each rule's switch by what it checks, as the card with the script does, where all six were "Check this rule" (D-2393).
- The Settings tab writes its limits over 999 as the language writes numbers: "a whole number from 10 to 6,000", where it wrote 6000 (D-2394).
- On a wheel product's Part specs, the card that lists a pack's wheels is named Wheel pack, so it no longer shares its name with the Mixed pack tick inside it (D-2395).
- The Part specs fields without the script mark a value the save refused as invalid and say why beside the field, tied to it for screen readers, where only the notice at the top said it (D-2398).
