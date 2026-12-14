### Fixed

- A press on a phone or a tablet answers sooner: the builder keeps the bar's and the stage's sizes for the page's scroll padding in the frame after the press, read together and written once, where it wrote them inside the press's own frame, each write restyling the whole page. A first deck's pick, which from D-3150 also grows the stage, took 112 ms at the median on a phone's CPU slowed four times and now takes 56; Next took 64 and now takes 32 (D-3170).
