### Fixed

- The Build tab's assembly fee takes at most 14 characters, as Settings' New kits fee does, and both tabs show the fee and say their shut card's summary the same way (D-2331).
- The Store API's add-item says every reason a build is refused, as a change of its quantity does, where it said only the first; both answer 404 for a kit the shop does not have and 400 otherwise (D-2334).
- The 3D view draws bolts that give no length at the usual length over the riser, as the bolt length rule asks for, where it drew them at 1 in whatever the riser (D-2336).
- A deck range the Part specs panel refuses names Narrowest deck and Widest deck by the specs' own labels (D-2339).
- The Settings tab shows the graphics' settings as their save reads them (D-2341).
- A change the builder explains on a slot that is not a step names the slot by its label, where it named it by its key (D-2344).
- A saved build reads its assembly as the build's link does: on unless the form says off (D-2344).
- A size filter in the builder's address is read only as a size's name, such as 8.25in or 54mm (D-2344).
- The admin writes millimetres with a no-break space, as the shop does, so a number and its unit stay together; translators have one "%s mm" to keep (D-2345).
- A size chart's refusal that already names its field is not prefixed with the field's name again (D-2348).
