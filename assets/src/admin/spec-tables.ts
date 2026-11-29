/**
 * The spec tables screen's script (M15, D-641): the admin kit mounts each form the server described on the page, the
 * chart's name and sizes or the form that adds one, and the list of charts is drawn as a table (spec-tables-list.ts).
 */
import { mountAll } from './form/draw';
import { mountChartLists } from './spec-tables-list';

mountAll();
mountChartLists();
