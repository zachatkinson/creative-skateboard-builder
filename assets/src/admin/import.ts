/**
 * The import screen's script (M15, D-631): the admin kit draws the file's form in a card, and the import's tables with
 * DataViews, searched, filtered and paged, in front of the server's. While an import runs, its progress is read again
 * from the page every few seconds (progress.ts).
 */
import { mountAll } from './form/draw';
import { mountTables } from './form/table-view';
import { follow } from './progress';

mountAll();
mountTables();
follow();
