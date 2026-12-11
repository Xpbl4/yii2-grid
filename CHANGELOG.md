# Changelog

All Notable changes to yii2-grid will be documented in this file.

## 1.4.0 - 2026-12-11

- `GridView::$exportMenu`: "Export" menu in the toolbar (`{export}`): xlsx or csv of the current filters, sort and visible data columns, all pages, sent by the grid from its own page; requires `xpbl4/yii2-export` ^1.0 (suggested)
- Export cell types from the column `format`: dates, numbers, booleans; other cells are the shown text
- Formatted xlsx export: page title, grey frozen header with the auto filter, grid footer (totals), column widths from `headerOptions` (`width: Npx`)
- `GridView::$importUrl`: "Import" button in one group with the "Export" menu, opened in a modal dialog
- Toolbar: `{columns} {export} {buttons}` on the left, `{reset} {entries}` on the right; the "Reset" button has its text again and is no longer in the "Columns" group; button texts are hidden below 992px

## 1.3.0 - 2026-12-11

- `GridView::$rememberState`: filters (when `filterModel` has `search($params)`), sort, page and page size kept in the session per route and grid ID, and applied by the grid when the page is opened without them
- `GridView::$resetButton`: "Reset" icon button in the toolbar, posted to the page through `yii.js`
- `GridView::$columnsMenu`: per-user "Columns" menu (show, hide, reorder), posted to the grid's own page and kept under the grid ID in the table `{{%user_grid_setting}}` (migration in `@xpbl4/grid/migrations`) or, without it, in a cookie; a hidden column's filter is cleared; `models\GridSetting`
- Messages in the `xpbl4/grid` category

## 1.2.0 - 2026-12-10

- `DataColumnFilter::FILTER_DATE` and `FILTER_DATE_RANGE` use `xpbl4/yii2-date-widget` instead of Kartik

## 1.0.0

- Initial release (Xpbl4)