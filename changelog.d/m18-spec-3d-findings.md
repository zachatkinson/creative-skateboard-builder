### Added

- Trucks take a bushing colour, a spec of ten colours on Part specs and in the specs sheet's `bushing_colour` column, and the 3D view draws the bushings in it. Trucks with none keep the usual urethane colour (D-2011).
- Where a kit offers pan, the 3D view has Move left, Move right, Move up and Move down buttons, so the board moves without a drag or a key (D-2011).
- A press of See it at real size while the board is still being made says "Getting the board ready." (D-2011).

### Changed

- The Build tab's "The 3D view opens on" shows the place the builder opens on by the same rule as the builder, and the Trick buttons have one help with or without script (D-2011).
- For developers: the spec key `bushing_colour` (a choice, `Domain\Spec\BushingColour`), the specs sheet's `bushing_colour` column before `pack_wheels`, and `view.scene.trucks.bushings.color`. The new port `Port\BushingColours` has the adapter `Adapter\WooBushingColours`.
