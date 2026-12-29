/**
 * The admin kit's mount and its parts, as the server's template names them (`src/Admin/Form/Mount.php`) and every
 * module that finds them reads them: said once (the 1.14.0 audit's ADM-609).
 */

/** The mount: a kit the server drew. */
export const KIT = '.cbuild-form';

/** The server's own form inside it, which the kit writes back to. */
export const SERVER = '.cbuild-form__server';

/** The summary the server drew of a shut card's fields. */
export const SUMMARY = '.cbuild-form__summary';
