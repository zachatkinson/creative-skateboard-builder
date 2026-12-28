### Fixed

- A swap is checked with the whole build only once its own slot judges it fits, and a step's shelf takes the step's own judgement and size target, so a full shelf no longer judges each part twice (ROT-D-1, ROT-D-2; D-4127, D-4128).
- A kept time that names no real time, such as 31 February, reads as none, and a shopper's graphic whose time does not read stays while an order holds it (ROT-D-5, D-4129).
- The graphic editor's requests and the cart's Add to cart give up after 10 seconds and say so, so a request that never answers no longer holds the button (ROT-F-702, ROT-F-502; D-4130).
- The graphic editor's refusals are said again when the same one repeats (ROT-F-703, D-4131).
- Without the script, the error summary takes focus as the page loads where it stopped the shopper's move (the state's `view.errors.focus`, new), and the skip link no longer asks the server for the build again (ROT-F-402, ROT-F-501; D-4132, D-4133).
- An image that arrives for a part already replaced in the 3D view is put on nothing, so AR exports once a pick (ROT-F-602, D-4134).
- The lists' Add artwork button's accessible name starts with the words it shows (ROT-F-101, D-4135).
- The review's link and name fields are bounded by 3:1 or more, a swipe on the proof's deck scrolls the review, and the graphic editor keeps its deck drawn at 320 px with the text at 200 % (ROT-F-704, ROT-F-401, ROT-F-701; D-4136 to D-4138).
- A Save build that is refused goes back to the kit's review with the build, not to an empty My builds (ROT-F-201, D-4139).
