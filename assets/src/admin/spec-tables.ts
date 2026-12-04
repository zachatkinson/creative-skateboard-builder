/**
 * The spec tables screen's script (M15, D-641): the admin kit mounts each form the server described on the page, the
 * chart's name and sizes or the form that adds one, and the list of charts as the kit's table, as every other list in
 * the admin (the 1.6.0 audit's S6-1, D-1826). The header's Add chart opens that form's one field in a modal
 * (spec-tables-add.ts, D-1021).
 */
import { mountAll } from './form/draw';
import { mountTables } from './form/table-view';
import { mountAdding } from './spec-tables-add';

mountAll();
mountTables();
mountAdding();
