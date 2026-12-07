### Added

- My builds' address is a field in WooCommerce > Settings > Advanced > Account endpoints, saved in the option `cbuild_my_builds_endpoint` as a slug; a shop that never saves it keeps `/my-account/my-builds/` (#208, D-2192).

### Fixed

- The 3D view draws brass bolts gold, not black, and coloured bolts, bearings and hangers close to the colour their photos show, not much darker. The colour reader takes a part's body by its hue before its shade, and reads a tinted body where it is lit, not at its commonest shade, which on a shiny part is its darker reflections (#255, D-2190).
- A photo reading kept by an older reader is read again, so the colour reader's fix reaches a shop's parts with the update, not up to 30 days later. Each kept reading names its reader's version (`reader`); one from 1.8.0 names none, and counts as each reader's first (#259, D-2191).
- A mixed pack's listed wheel that the kit's wheels slot no longer takes, as when it was moved to another category after the pack was saved, gives the 3D view no face, as a drafted one does; save and import refused it already (D-2010, D-2077, D-2193).
