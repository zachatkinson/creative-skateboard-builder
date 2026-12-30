### Fixed

- The builder moves on from a page whose address holds a lone %, such as a campaign link's `?utm=50%off`: before, the step changed but the address and Back did not (the 1.15.0 audit's A-1).
- A theme's `--cbuild-ease` eases the board's moments too, as it does the cards and the step (the 1.15.0 audit's F-1).
