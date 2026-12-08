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
