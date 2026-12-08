### Fixed

- A sold-out pick is no longer offered another sold-out part as a swap, for less, better or in the same board for less: a swap's own slot has no problem after it (D-2370).
- In a kit that asks for the risers before the wheels, wheels that no riser in stock clears are hidden again, as in the usual order: each riser in stock is judged with the wheels, the one picked too (D-2371).
- In a kit that asks for the bearings before the wheels, wheels sold with their bearings are hidden beside bearings already picked, and a change to such wheels takes the bearings out, where the cart refused the build. The fit finding `bearings_included` is found on the wheels and the bearings, as a pair that does not fit is (D-2371).
