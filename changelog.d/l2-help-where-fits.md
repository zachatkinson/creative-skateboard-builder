### Changed

- A Part specs field takes its note as its help through the admin kit's `Field::helpWhereFits()`, counted in characters with no need of mbstring, and `PartSpecs\NoteAsHelp` goes (the cohesion review's C-42).
