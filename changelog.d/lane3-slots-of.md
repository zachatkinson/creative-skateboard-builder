### Fixed

- A step narrowed by an attribute reads the values it asks for once, not once for each variation, so a product with many variations costs the state route no more queries than one with two (S12-4).
- A product past a slot's 2,000-part cap is in no slot, as no step offers it: it gets no Start button, no renditions and no place in the part's slot list (S4-5).
