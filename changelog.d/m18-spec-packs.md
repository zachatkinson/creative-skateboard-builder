### Fixed

- The Catalogue check's "Packs with plain faces" asks the 3D view's own reading of each pack, so a pack with one listed wheel drafted, deleted or without a face, or ticked with fewer than four gallery photos, is listed, and one whose photo the 3D view splits is not (D-2010).
- The 3D view checks a pack's listed wheels when it reads them: a wheel drafted, made private or deleted since the pack was saved gives no face, and its photo is no longer sent in the state answer (D-2010).
- A pack's listed wheels are read in the stored shape, each once and four at most (D-2010).
- The specs import reads a page's packs and wheels together, and the Mixed pack card reads no more than eight of the wheels posted, so neither loads products one at a time (D-2010).
- "Wheels in this pack" takes its width from the admin stylesheet, not an inline style (D-2010).
