### Fixed

- A sold-out size now shows the not-allowed cursor when the pointer is over it. The chip's own pointer cursor had covered it.

- Tests: the reduced-motion outline test records the outline when it is set, instead of polling for a mark that shows for 450 ms. A slow answer on the oldest versions let the mark fall between two polls (#230).
