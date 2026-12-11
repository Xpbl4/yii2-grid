# Yii2 GridView widget.

[![Latest Version](https://img.shields.io/github/tag/Xpbl4/yii2-grid.svg?style=flat-square&label=release)](https://github.com/Xpbl4/yii2-grid/releases)
[![Software License](https://img.shields.io/badge/license-BSD-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Total Downloads](https://img.shields.io/packagist/dt/Xpbl4/yii2-grid.svg?style=flat-square)](https://packagist.org/packages/Xpbl4/yii2-grid)

GridView widget extending features of Yii 2 framework widget.

## Install

The preferred way to install this extension is through [composer](http://getcomposer.org/download/).

Either run

```
php composer.phar require --prefer-dist xpbl4/yii2-grid "*"
```

or add

```
"xpbl4/yii2-grid": "*"
```

to the require section of your `composer.json` file.

## Usage

Once the extension is installed, simply use it in your code by:

```php
use xpbl4\grid\GridView;

echo GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
        'id',
        'name',
        'created_at:datetime',
        // ...
    ],
]);
```

## GridView

The following functionalities have been added/enhanced:

### Table Filter (Enhanced)
 - Filter/Header position
    - [[FILTER_POS_HEADER]]: the filters will be replace of each column's header cell.
 - Filter error placement
	- [[ERROR_POS_FILTER]]: the errors will be displayed right below each column's filter input.
	- [[ERROR_POS_SUMMARY]]: the errors will be displayed in the filter model {errors} section. See [[renderErrors()]].
	- [[ERROR_POS_TOOLTIP]]: the errors will be displayed in tooltip of each column's filter input.


### Remembered filters, sort and page

`'rememberState' => true` keeps the grid state in the session: the filters, the sort, the page and the page
size, per route and grid ID. When the page is opened without any of them (from the menu, for example), the grid
applies the remembered state itself. The filters take part only when `filterModel` has a `search($params)` method
that returns the data provider (as Gii search models do): the grid calls it again with the remembered filters.
Without it only the sort, the page and the page size are remembered. A state is saved after the grid has been
rendered, so a filter that fails is not remembered.

`'resetButton' => true` shows a "Reset" button in the toolbar while there is a state. It posts the reset
to the page through `yii.js` (`data-method`), then the page opens without the state.

### Column settings per user

`'columnsMenu' => true` on the grid shows a "Columns" menu in the toolbar (`yii\bootstrap\ButtonDropdown`): show or hide data columns and drag them into
a new order. Data columns with an attribute take part, keyed by the attribute; other columns keep their places.
At least one column stays visible. A hidden column gets `visible = false`, and its filter is removed from
the URL and the remembered state. The menu posts the settings to the grid's own page through `yii.js`; the grid
saves them and reloads the page, so no controller action is needed. The settings are kept under the grid ID
(`models\GridSetting`): in the table `{{%user_grid_setting}}` for a logged-in user when the table exists,
otherwise in a browser cookie. The grid's own `columns` are the default and are not stored ("Reset" in the menu
removes the user's settings).

```php
// console config: the table, if the settings should be kept in the database
'controllerMap' => [
    'migrate' => [
        'class' => \yii\console\controllers\MigrateController::class,
        'migrationPath' => ['@app/migrations', '@xpbl4/grid/migrations'],
    ],
],
// or once: yii migrate --migrationPath=@xpbl4/grid/migrations

// view
echo GridView::widget([
    'id' => 'office-grid-view',
    'rememberState' => true,
    'resetButton' => true,
    'columnsMenu' => true,
    // ...
]);
```

### Export

`'exportMenu' => true` shows an "Export" menu in the toolbar (`yii\bootstrap\ButtonDropdown`): "Excel (xlsx)"
and "CSV". A menu item opens the grid's own page with `<grid id>-export=<format>`; the grid sends the file and
ends the request, so no controller action is needed. The file has the grid's current filters and sort (the
remembered state too), the data columns the grid shows (after the user's column settings), and all pages. A
cell gets its type from the column `format`: `date`, `datetime` and `time` become Excel dates (`yyyy-mm-dd`,
`yyyy-mm-dd hh:mm`, `hh:mm:ss`), `integer` and `decimal` numbers, `boolean` TRUE/FALSE, and an `int` or `float`
value of a `text` column (an integer column of an ActiveRecord) a number. Other cells are the text the grid shows,
written as text (a value that starts with `=` is not a formula).

The xlsx file is formatted: the page title in the first row (merged across the table); the header bold on a grey
fill, frozen, with the Excel auto filter; the footer row (totals) of the grid when `showFooter` is on, bold on a
grey fill. A column width comes from `width: Npx` in the column's `headerOptions` style; other columns fit their
content. The CSV file has the header and the data rows only. The file is named after the page title, or
the grid ID. It requires `xpbl4/yii2-export`.

`'importUrl' => ['import']` shows an "Import" button in one `yii\bootstrap\ButtonGroup` with the "Export" menu.
It opens the import page in a modal dialog (`data-toggle="modal-dialog"` of `xpbl4\assets\DialogAsset`).

### Toolbar

The default `toolbarLayout` is `{columns} {export} {buttons}` on the left and `{reset} {entries}` on the right
(`{export}` is the "Export" and "Import" group). The texts of the "Columns", "Export", "Import" and "Reset"
buttons are hidden on small screens (`hidden-xs hidden-sm`, below 992px); the icons stay. A custom `layout`
without `{toolbar}` hides the toolbar.
Messages use the `xpbl4/grid` category (registered by the grid unless the application configures it).

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Credits

- [Serge Mashkov](https://github.com/Xpbl4)
- [All Contributors](../../contributors)

## License

**yii2-grid** is released under the BSD-3-Clause License. Please see [License File](LICENSE.md) for more information.
