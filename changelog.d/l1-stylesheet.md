### Added

- Five custom properties a theme sets on `.cbuild`: `--cbuild-focus-ring`, the width of the focus ring's light band; `--cbuild-dim`, how faint what can't be used now is; `--cbuild-measure`, the widest the panel's words run on a desktop; and `--cbuild-gutter-start` and `--cbuild-gutter-end`, the full-width builder's gutters (the 1.6.0 audit's S6-8, S6-10 and S6-13, D-1291).

### Fixed

- Right to left, a full-width builder keeps a theme's left and right padding on their own sides, where the two differ (the 1.6.0 audit's S10-11, D-1291).
- The size chips' focus ring has the same light band as every other control's (S6-10), and the 3D view's AR controls are as large as `--cbuild-target` sets (S6-13).
