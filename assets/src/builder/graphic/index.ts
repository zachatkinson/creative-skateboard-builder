/**
 * The editor of the shopper's own graphic (spec: The editor (A2)): its own chunk, loaded when the shopper first uses
 * the editor, with its own budget line. It draws a move at once, sends the placement as numbers once the shopper
 * pauses, and shows what the server answers, which decides the placement, the resolution and the safe area. What it
 * says is the server's words, said politely at most once a second. It builds no markup: the template's elements are
 * bound to the view, which this changes.
 *
 * The chunk's entry, one module a job (COH-T-5, D-3104): the moves (`moves.ts`), the route's client (`client.ts`), the
 * upload and Remove graphic (`files.ts`), the pointer's gestures (`gestures.ts`), what is said (`said.ts`), what an
 * answer shows in the picture (`shown.ts`) and the 3D view while the shopper edits (`stage.ts`, #376). It exports what
 * the store's actions call (graphic-actions.ts) and nothing else; a test reads a module itself (F2-18).
 */
export { frame, move } from './moves';
export { remove, upload } from './files';
export { dropped } from './drop';
export { drag, drop, grab, type Pointer } from './gestures';
export { back, done, preview } from './stage';
