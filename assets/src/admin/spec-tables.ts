/**
 * The spec tables screen's script (M15, D-641): the admin kit mounts each form the server described on the page, the
 * chart's name and sizes or the form that adds one, and the list of charts is drawn as a table (spec-tables-list.ts).
 * The header's Add chart opens that form's one field in a modal (spec-tables-add.ts, D-1021).
 */
import { mountAll } from './form/draw';
import { mountAdding } from './spec-tables-add';
import { mountChartLists } from './spec-tables-list';

mountAll();
mountChartLists();
mountAdding();
