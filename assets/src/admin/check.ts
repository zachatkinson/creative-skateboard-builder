/**
 * The Catalogue check's script (M15, D-633): the admin kit mounts each form the server described, and draws every
 * finding in one DataViews table in front of the server's lists, filtered by kind, kit and slot, searched by name or
 * SKU, paged and kept for each user, with Fix on each row and "Offer in the builder again" on the parts kept out.
 */
import { mountAll } from './form/draw';
import { mountTables } from './form/table-view';

mountAll();
mountTables();
