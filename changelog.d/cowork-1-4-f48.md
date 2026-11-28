### Changed

- **A faster first View in 3D where the browser can compile in the background.** The board's and the lighting's shaders compile off the main thread before they're drawn, and the lighting is built in an idle moment (F48, #187, D-593).
