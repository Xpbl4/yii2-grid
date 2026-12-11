<?php
/**
 * Created by PhpStorm.
 * User: Serge Mashkov
 * Date: 2020-06-11
 * Time: 11:35
 */

namespace xpbl4\grid;

use Yii;
use yii\base\DynamicModel;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\data\DataProviderInterface;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Inflector;
use yii\helpers\Json;
use yii\helpers\Url;
use xpbl4\grid\models\GridSetting;
use xpbl4\export\TableWriter;

/**
 * The GridView widget is used to display data in a grid.
 *
 * It provides features like [[sorter|sorting]], [[pager|paging]] and also [[filterModel|filtering]] the data.
 *
 * A basic usage looks like the following:
 *
 * ```php
 * <?= GridView::widget([
 *     'dataProvider' => $dataProvider,
 *     'columns' => [
 *         'id',
 *         'name',
 *         'created_at:datetime',
 *         // ...
 *     ],
 * ]) ?>
 * ```
 *
 * The columns of the grid table are configured in terms of [[Column]] classes,
 * which are configured via [[columns]].
 *
 * The look and feel of a grid view can be customized using the large amount of properties.
 *
 * For more details and usage information on GridView, see the [guide article on data widgets](guide:output-data-widgets).
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 2.0
 */
class GridView extends \yii\grid\GridView
{
	const ERROR_POS_FILTER = 'filter';
	const ERROR_POS_SUMMARY = 'summary';
	const ERROR_POS_TOOLTIP = 'tooltip';

	const LAYOUT_DEFAULT = "{summary}\n{items}\n{pager}";
	const LAYOUT_DATA_TABLES = <<<LAYOUT
	<div class="row"><div class="col-sm-12">{toolbar}</div></div>
	<div class="row"><div class="col-sm-12">{items}</div></div>
    <div class="row">
        <div class="col-sm-5">
            <div class="table-grid-info">{summary}</div>
        </div>
        <div class="col-sm-7">
            <div class="table-grid-paginate">{pager}</div>
        </div>
    </div>
LAYOUT;

	/**
	 * @var string the default data column class if the class name is not explicitly specified when configuring a data column.
	 * Defaults to 'yii\grid\DataColumn'.
	 */
	public $dataColumnClass;
	/**
	 * @var array the HTML attributes for the table header row.
	 * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
	 */
	public $headerRowOptions = ['class' => 'sorting'];
	/**
	 * @var string whether the filter errors should be displayed in the grid view. Valid values include:
	 *
	 * - [[ERROR_POS_FILTER]]: the errors will be displayed right below each column's filter input.
	 * - [[ERROR_POS_SUMMARY]]: the errors will be displayed in the filter model {errors} section. See [[renderErrors()]].
	 * - [[ERROR_POS_TOOLTIP]]: the errors will be displayed in tooltip of each column's filter input.
	 */
	public $filterErrorPosition = self::ERROR_POS_TOOLTIP;

	/**
	 * @var string whether the filters should be displayed in the grid view. Valid values include:
	 *
	 * - [[FILTER_POS_HEADER]]: the filters will be replaced of each column's header cell.
	 * - [[FILTER_POS_BODY]]: the filters will be displayed right below each column's header cell.
	 * - [[FILTER_POS_FOOTER]]: the filters will be displayed below each column's footer cell.
	 */
	public $filterPosition = self::FILTER_POS_BODY;

	/**
	 * @var array the HTML attributes for the filter row element.
	 * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
	 */
	public $filterRowOptions = ['class' => 'filters form-group form-group-sm'];

	/**
	 * @var array the HTML attributes for the container tag of the grid view.
	 * The "tag" element specifies the tag name of the container element and defaults to "div".
	 * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
	 */
	public $options = ['class' => 'table-grid-wrapper dt-bootstrap'];

	/**
	 * @var array|boolean the HTML attributes for the grid container. The grid items will be wrapped in a `div`
	 * container with the configured HTML attributes. The ID for the container will be auto generated.
	 */
	public $containerOptions = [];

	/**
	 * @var array the HTML attributes for the grid table element.
	 * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
	 */
	public $tableOptions = ['class' => 'table table-grid table-bordered table-hover table-update'];

	/**
	 * @var string the layout that determines how different sections of the grid view should be organized.
	 * The following tokens will be replaced with the corresponding section contents:
	 *
	 * - `{summary}`: the summary section. See [[renderSummary()]].
	 * - `{errors}`: the filter model error summary. See [[renderErrors()]].
	 * - '{buttons}': the grid action buttons. See [[renderButtons()]].
	 * - '{toolbar}': the toolbar. See [[renderToolbar()]].
	 * - '{entries}': the entries count. See [[renderEntries()]].
	 * - `{items}`: the list items. See [[renderItems()]].
	 * - `{sorter}`: the sorter. See [[renderSorter()]].
	 * - `{pager}`: the pager. See [[renderPager()]].
	 */
	public $layout = self::LAYOUT_DATA_TABLES;

	/**
	 * @var array the configuration for the pager widget. By default, [[LinkPager]] will be
	 * used to render the pager. You can use a different widget class by configuring the "class" element.
	 * Note that the widget must support the `pagination` property which will be populated with the
	 * [[\yii\data\BaseDataProvider::pagination|pagination]] value of the [[dataProvider]] and will overwrite this value.
	 */
	public $pager = ['class' => \yii\widgets\LinkPager::class, 'options' => ['class' => 'pagination pagination-sm']];

	/** @var int[] the list for the pagination widget shows how many items should be shown on page.
	 *  if -1 is set, all items will be shown
	 */
	public $pageSizeList = [10, 20, 50, 100, 0];

	/**
	 * @var array list of buttons. Each array element represents a single button
	 * which can be specified as a string or an array of the following structure:
	 *
	 * - label: string, required, the button label.
	 * - options: array, optional, the HTML attributes of the button.
	 * - visible: bool, optional, whether this button is visible. Defaults to true.
	 */
	public $buttons = [];

	/**
	 * @var array the HTML attributes for the buttons container tag.
	 * @see \yii\helpers\Html::renderTagAttributes() for details on how attributes are being rendered.
	 */
	public $toolbarLayout = '<div class="pull-left">{columns} {export} {buttons}</div><div class="pull-right form-inline">{reset} {entries}</div>';

	/**
	 * @var bool whether to remember the grid state in the session: the filters, the sort, the page and the page size.
	 * When the page is opened without any of them (from the menu, for example), the remembered state is applied.
	 * The state is kept per route and grid ID. The filters take part only when [[filterModel]] has a
	 * `search($params)` method that returns the data provider: it is called again with the remembered filters.
	 */
	public $rememberState = false;

	/**
	 * @var bool whether to show the "Reset" button while there is a remembered state (see [[rememberState]]).
	 */
	public $resetButton = false;

	/**
	 * @var bool whether to show the "Columns" menu: the user hides, shows and reorders the data columns.
	 * The menu posts the settings to the grid's own page; they are stored per user under the grid ID
	 * ([[models\GridSetting]]).
	 */
	public $columnsMenu = false;

	/**
	 * @var bool whether to show the "Export" menu: the grid data as an xlsx or csv file, with the current filters,
	 * sort and visible data columns, all pages. The menu opens the grid's own page with the format; the cells are
	 * the text the grid shows. Requires `xpbl4/yii2-export`.
	 */
	public $exportMenu = false;

	/**
	 * @var array|string|null the URL of the import page. When set, an "Import" button is shown in one group with
	 * the "Export" menu; it opens the page in a modal dialog (`data-toggle="modal-dialog"` of
	 * [[\xpbl4\assets\DialogAsset]]).
	 */
	public $importUrl;

	/**
	 * @var array the grid state of the current request (see [[rememberState]]).
	 */
	private $_state = [];

	/**
	 * @var array the data columns for the "Columns" menu (`key`, `label`, `visible`), in the user's order.
	 */
	private $_menuColumns = [];

	/**
	 * @var string[] the keys of the data columns in the order of [[columns]] (the default order).
	 */
	private $_defaultOrder = [];

	public function init()
	{
		static::registerTranslations();

		parent::init();

		if ($this->columnsMenu) {
			$this->saveColumnSettings();
			$this->applyColumnSettings();
		}

		if ($this->rememberState) {
			$this->restoreState();
		}

		if ($this->exportMenu) {
			$this->export();
		}

		if (($pagination = $this->dataProvider->getPagination()) !== false) {
			$min = min($this->pageSizeList);
			$totalCount = $this->dataProvider->getTotalCount();
			if ($min <= 0 && $totalCount > 1000) $min = 10;

			$pagination->pageSizeLimit = [$min, min(1000, max($this->pageSizeList))];
			$this->dataProvider->setPagination($pagination);
		}
	}

	/**
	 * Registers the `xpbl4/grid` message category unless the application has configured it.
	 */
	public static function registerTranslations()
	{
		$i18n = Yii::$app->getI18n();
		if (!isset($i18n->translations['xpbl4/grid'])) {
			$i18n->translations['xpbl4/grid'] = [
				'class' => \yii\i18n\PhpMessageSource::class,
				'basePath' => '@xpbl4/grid/messages',
			];
		}
	}

	public function run()
	{
		$view = $this->getView();
		$view->assetManager->bundles[\yii\grid\GridViewAsset::class] = false;
		GridViewAsset::register($view);

		if ($this->columnsMenu) {
			GridColumnsAsset::register($view);
			$options = Json::htmlEncode([
				'param' => $this->columnsParam(),
				'defaultOrder' => $this->_defaultOrder,
			]);
			$view->registerJs("jQuery('#{$this->options['id']}').gridColumnsMenu($options);");
		}

		parent::run();

		// Saved after the grid has been rendered: a state that fails to render is not remembered
		if ($this->rememberState && Yii::$app->getRequest()->getIsGet()) {
			$params = $this->requestState();
			if (!empty($params)) {
				Yii::$app->getSession()->set($this->stateKey(), $params);
			}
		}
	}

	/**
	 * @return string the session key of the grid state: the route and the grid ID.
	 */
	protected function stateKey()
	{
		$route = Yii::$app->controller !== null ? Yii::$app->controller->getRoute() : '';

		return 'xpbl4-grid-state.' . $route . '.' . $this->options['id'];
	}

	/**
	 * @return bool whether the filters take part in the remembered state: [[filterModel]] has `search($params)`.
	 */
	protected function hasSearch()
	{
		return $this->filterModel instanceof Model && method_exists($this->filterModel, 'search');
	}

	/**
	 * @return string[] the names of the query parameters that make the grid state.
	 */
	protected function stateParams()
	{
		$names = [];
		if ($this->hasSearch()) {
			$names[] = $this->filterModel->formName();
		}
		if (($sort = $this->dataProvider->getSort()) !== false) {
			$names[] = $sort->sortParam;
		}
		if (($pagination = $this->dataProvider->getPagination()) !== false) {
			$names[] = $pagination->pageParam;
			$names[] = $pagination->pageSizeParam;
		}

		return $names;
	}

	/**
	 * @return array the grid state parameters of the current request.
	 */
	protected function requestState()
	{
		return array_intersect_key(Yii::$app->getRequest()->getQueryParams(), array_flip($this->stateParams()));
	}

	/**
	 * Resets the remembered state on the "Reset" post, or applies it when the request has no state of its own.
	 */
	protected function restoreState()
	{
		if (!Yii::$app->has('session')) {
			$this->rememberState = false;
			return;
		}

		$request = Yii::$app->getRequest();
		$session = Yii::$app->getSession();
		if ($request->post($this->resetParam()) !== null) {
			$session->remove($this->stateKey());
			Yii::$app->getResponse()->redirect(Url::current(array_fill_keys($this->stateParams(), null)));
			return;
		}
		if (!$request->getIsGet()) {
			return;
		}

		$this->_state = $this->requestState();
		if (!empty($this->_state)) {
			return;
		}

		$state = $session->get($this->stateKey());
		if (empty($state) || !is_array($state)) {
			return;
		}
		$this->_state = $state;

		$params = array_merge($request->getQueryParams(), $state);
		if ($this->hasSearch() && isset($state[$this->filterModel->formName()])) {
			$dataProvider = $this->filterModel->search($params);
			if ($dataProvider instanceof DataProviderInterface) {
				$this->dataProvider = $dataProvider;
			}
		}
		if (($sort = $this->dataProvider->getSort()) !== false) {
			$sort->params = $params;
		}
		if (($pagination = $this->dataProvider->getPagination()) !== false) {
			$pagination->params = $params;
		}
	}

	/**
	 * @return string the name of the post parameter of the "Reset" button.
	 */
	protected function resetParam()
	{
		return $this->options['id'] . '-reset';
	}

	/**
	 * @return string the name of the post parameter of the "Columns" menu.
	 */
	protected function columnsParam()
	{
		return $this->options['id'] . '-columns';
	}

	/**
	 * @return string the name of the query parameter of the "Export" menu.
	 */
	protected function exportParam()
	{
		return $this->options['id'] . '-export';
	}

	/**
	 * Sends the grid data as a file when the page is opened from the "Export" menu, and ends the request.
	 * The data columns that the grid shows take part, except the drag handle ([[PriorityColumn]]), all pages.
	 * A cell gets its type from the column `format` (see [[exportCell()]]); an empty value is an empty cell.
	 * The file has the page title above the table, the footer row (totals) when [[showFooter]] is on, and the
	 * column widths set in the grid (see [[exportWidth()]]).
	 * @throws InvalidConfigException if `xpbl4/yii2-export` is not installed
	 */
	protected function export()
	{
		if (!class_exists(TableWriter::class)) {
			throw new InvalidConfigException('The "exportMenu" property requires xpbl4/yii2-export.');
		}

		$model = DynamicModel::validateData(
			['format' => Yii::$app->getRequest()->get($this->exportParam())],
			[['format', 'required'], ['format', 'in', 'range' => array_keys(TableWriter::formats())]]
		);
		if ($model->hasErrors()) {
			return;
		}

		$columns = array_filter($this->columns, function ($column) {
			return $column instanceof \yii\grid\DataColumn && !$column instanceof PriorityColumn;
		});
		$this->formatter->nullDisplay = '';
		$text = function ($html) {
			return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, Yii::$app->charset));
		};

		$header = [];
		$footer = [];
		$widths = [];
		foreach (array_values($columns) as $i => $column) {
			$header[] = $text($column->renderHeaderCell());
			if ($this->showFooter) {
				$value = $text($column->renderFooterCell());
				$footer[] = is_numeric($value) ? $value + 0 : $value;
			}
			if (($width = $this->exportWidth($column)) !== null) {
				$widths[$i] = $width;
			}
		}

		$rows = [];

		$this->dataProvider->setPagination(false);
		$this->dataProvider->prepare(true);
		$keys = $this->dataProvider->getKeys();
		foreach (array_values($this->dataProvider->getModels()) as $index => $data) {
			$row = [];
			foreach ($columns as $column) {
				$row[] = $this->exportCell($column, $data, $keys[$index], $index, $text);
			}
			$rows[] = $row;
		}

		$name = $this->getView()->title ? Inflector::slug($this->getView()->title) : $this->options['id'];
		$writer = new TableWriter([
			'format' => $model->format,
			'title' => $this->getView()->title,
			'header' => $header,
			'rows' => $rows,
			'footer' => $footer,
			'columnWidths' => $widths,
		]);

		$response = Yii::$app->getResponse();
		$response->clearOutputBuffers();
		$writer->send($name . '.' . $model->format);
		Yii::$app->end();
	}

	/**
	 * @param \yii\grid\DataColumn $column
	 * @return float|null the Excel width (characters) of the column from the `width: Npx` style of its
	 * `headerOptions`, or null to fit the content
	 */
	protected function exportWidth($column)
	{
		$style = isset($column->headerOptions['style']) ? $column->headerOptions['style'] : '';
		if (is_array($style)) {
			$style = Html::cssStyleFromArray($style);
		}
		if (!preg_match('/(?:^|;)\s*width\s*:\s*(\d+(?:\.\d+)?)px/i', (string)$style, $matches)) {
			return null;
		}

		// Excel measures a column in characters of 7px plus 5px of padding
		return round(max((float)$matches[1] - 5, 7) / 7, 2);
	}

	/**
	 * Returns the export value of a data cell by the column `format`:
	 *
	 * - `date`, `datetime`, `time`: an Excel date (`yyyy-mm-dd`, `yyyy-mm-dd hh:mm`, `hh:mm:ss`); the formatter
	 *   converts the value with its time zones;
	 * - `integer`, `decimal`: a number;
	 * - `boolean`: TRUE or FALSE;
	 * - `text` with an `int` or `float` value (an integer column of an ActiveRecord): a number;
	 * - other formats, a column with `content`, or a value that does not fit: the text the grid shows.
	 *
	 * @param \yii\grid\DataColumn $column
	 * @param mixed $model
	 * @param mixed $key
	 * @param int $index
	 * @param callable $text converts the cell HTML to plain text
	 * @return mixed the cell value for [[TableWriter]]
	 */
	protected function exportCell($column, $model, $key, $index, $text)
	{
		if ($column->content !== null) {
			return $text($column->renderDataCell($model, $key, $index));
		}
		$value = $column->getDataCellValue($model, $key, $index);
		if ($value === null) {
			return null;
		}

		$format = is_array($column->format) ? reset($column->format) : $column->format;

		$formatter = $this->formatter;
		switch ($format) {
			case 'date':
			case 'datetime':
			case 'time':
				$patterns = [
					'date' => ['php:Y-m-d', 'Y-m-d', 'yyyy-mm-dd'],
					'datetime' => ['php:Y-m-d H:i:s', 'Y-m-d H:i:s', 'yyyy-mm-dd hh:mm'],
					'time' => ['php:H:i:s', 'H:i:s', 'hh:mm:ss'],
				];
				list($pattern, $phpFormat, $numberFormat) = $patterns[$format];
				try {
					$method = 'as' . ucfirst($format);
					$date = \DateTime::createFromFormat('!' . $phpFormat, $formatter->$method($value, $pattern));
				} catch (\Exception $e) {
					$date = false;
				}
				if ($date !== false) {
					return ['value' => $date, 'numberFormat' => $numberFormat];
				}
				break;
			case 'integer':
				if (is_numeric($value)) {
					return (int)$value;
				}
				break;
			case 'decimal':
				if (is_numeric($value)) {
					return (float)$value;
				}
				break;
			case 'boolean':
				return (bool)$value;
			case 'text':
				// A number typecast by the model (an integer column) stays a number
				if (is_int($value) || is_float($value)) {
					return $value;
				}
				break;
		}

		return $text($column->renderDataCell($model, $key, $index));
	}

	/**
	 * Renders the "Export" menu ([[\yii\bootstrap\ButtonDropdown]]: links to the grid's own page with the format)
	 * and the "Import" button (see [[importUrl]]) in one [[\yii\bootstrap\ButtonGroup]].
	 * @return string
	 */
	public function renderExportMenu()
	{
		$buttons = [];
		if ($this->exportMenu) {
			$labels = [
				TableWriter::FORMAT_XLSX => 'Excel (xlsx)',
				TableWriter::FORMAT_CSV => 'CSV',
			];
			$items = [];
			foreach ($labels as $format => $label) {
				$items[] = [
					'label' => $label,
					'url' => Url::current([$this->exportParam() => $format]),
					'linkOptions' => ['data-pjax' => 0],
				];
			}

			$buttons[] = \yii\bootstrap\ButtonDropdown::widget([
				'label' => $this->buttonLabel('export', Yii::t('xpbl4/grid', 'Export')),
				'encodeLabel' => false,
				'options' => ['class' => 'btn-default btn-sm'],
				'containerOptions' => ['class' => 'grid-export-menu'],
				'dropdown' => ['items' => $items],
			]);
		}
		if ($this->importUrl !== null) {
			\xpbl4\assets\DialogAsset::register($this->getView());
			$title = $this->getView()->title;
			$buttons[] = [
				'tagName' => 'a',
				'label' => $this->buttonLabel('import', Yii::t('xpbl4/grid', 'Import')),
				'encodeLabel' => false,
				'options' => [
					'href' => Url::to($this->importUrl),
					'class' => 'btn-default btn-sm grid-import',
					'data-toggle' => 'modal-dialog',
					'data-size' => 'modal-lg',
					'data-title' => $title ? Yii::t('xpbl4/grid', 'Import {title}', ['title' => $title]) : Yii::t('xpbl4/grid', 'Import'),
					'data-pjax' => 0,
				],
			];
		}
		if (empty($buttons)) {
			return '';
		}

		return \yii\bootstrap\ButtonGroup::widget([
			'buttons' => $buttons,
			'options' => ['class' => 'grid-export-import'],
		]);
	}

	/**
	 * Saves the column settings posted by the "Columns" menu and reloads the page.
	 * The filters of the hidden columns are dropped from the page URL and the remembered state.
	 */
	protected function saveColumnSettings()
	{
		$data = Yii::$app->getRequest()->post($this->columnsParam());
		if (!is_array($data)) {
			return;
		}

		$model = new DynamicModel(['order' => [], 'hidden' => [], 'reset' => false]);
		$model->addRule(['order', 'hidden'], 'each', ['rule' => ['string', 'max' => 128]])
			->addRule('reset', 'boolean');

		$drop = [];
		if ($model->load($data, '') && $model->validate()) {
			if ($model->reset) {
				GridSetting::removeSettings($this->options['id']);
			} else {
				GridSetting::saveSettings($this->options['id'], [
					'order' => array_values((array)$model->order),
					'hidden' => array_values((array)$model->hidden),
				]);
			}

			if ($this->filterModel instanceof Model && !empty($model->hidden)) {
				$formName = $this->filterModel->formName();
				$drop[$formName] = array_fill_keys((array)$model->hidden, null);

				if ($this->rememberState && Yii::$app->has('session')) {
					$session = Yii::$app->getSession();
					$state = $session->get($this->stateKey());
					if (is_array($state) && isset($state[$formName]) && is_array($state[$formName])) {
						$state[$formName] = array_diff_key($state[$formName], $drop[$formName]);
						$session->set($this->stateKey(), $state);
					}
				}
			}
		}

		Yii::$app->getResponse()->redirect(Url::current($drop));
	}

	/**
	 * Applies the user's column settings and prepares the "Columns" menu.
	 *
	 * Data columns with an attribute take part, keyed by the attribute; other columns (actions, checkboxes,
	 * serial numbers) keep their places. A column the user hides gets `visible = false` and is removed like
	 * any invisible column. Settings are stored under the grid ID; the default is [[columns]] itself.
	 */
	protected function applyColumnSettings()
	{
		$slots = [];
		$keyed = [];
		foreach ($this->columns as $i => $column) {
			if (!$column instanceof \yii\grid\DataColumn || empty($column->attribute) || isset($keyed[$column->attribute])) {
				continue;
			}
			$slots[] = $i;
			$keyed[$column->attribute] = $column;
		}
		if (empty($keyed)) {
			$this->columnsMenu = false;
			return;
		}
		$this->_defaultOrder = array_map('strval', array_keys($keyed));

		$settings = GridSetting::findSettings($this->options['id']) ?: [];
		$order = [];
		foreach ((array)ArrayHelper::getValue($settings, 'order', []) as $key) {
			if (is_string($key) && isset($keyed[$key]) && !in_array($key, $order, true)) {
				$order[] = $key;
			}
		}
		foreach ($this->_defaultOrder as $key) {
			if (!in_array($key, $order, true)) {
				$order[] = $key;
			}
		}
		$hidden = array_flip(array_filter((array)ArrayHelper::getValue($settings, 'hidden', []), 'is_string'));

		$columns = $this->columns;
		$this->_menuColumns = [];
		foreach ($slots as $n => $i) {
			$key = $order[$n];
			$column = $keyed[$key];
			$column->visible = !isset($hidden[$key]);
			$this->_menuColumns[] = [
				'key' => $key,
				'label' => $this->columnLabel($column),
				'visible' => $column->visible,
			];
			if ($column->visible) {
				$columns[$i] = $column;
			} else {
				unset($columns[$i]);
			}
		}

		$this->columns = array_values($columns);
	}

	/**
	 * @param \yii\grid\DataColumn $column
	 * @return string the plain text label of the column: its `label`, or the attribute label of the model.
	 */
	protected function columnLabel($column)
	{
		if ($column->label !== null) {
			return $column->label;
		}

		$model = null;
		if ($this->filterModel instanceof Model) {
			$model = $this->filterModel;
		} elseif ($this->dataProvider instanceof \yii\data\ActiveDataProvider && $this->dataProvider->query instanceof \yii\db\ActiveQueryInterface) {
			/* @var $modelClass \yii\base\Model */
			$modelClass = $this->dataProvider->query->modelClass;
			$model = $modelClass::instance();
		} else {
			$models = $this->dataProvider->getModels();
			if (($first = reset($models)) instanceof Model) {
				$model = $first;
			}
		}

		return $model !== null ? $model->getAttributeLabel($column->attribute) : Inflector::camel2words($column->attribute);
	}

	/**
	 * @param string $icon the glyphicon name
	 * @param string $label the button text
	 * @return string the button label: the icon and the text, which is hidden on small screens
	 */
	protected function buttonLabel($icon, $label)
	{
		return Html::tag('span', '', ['class' => 'glyphicon glyphicon-' . $icon, 'aria-hidden' => 'true']) . ' ' .
			Html::tag('span', $label, ['class' => 'hidden-xs hidden-sm']);
	}

	/**
	 * Renders the "Reset" button while there is a remembered state.
	 * The button posts the reset to the page through `yii.js` (`data-method`), then the page opens without the state.
	 * @return string
	 */
	public function renderReset()
	{
		if (!$this->resetButton || !$this->rememberState || empty($this->_state)) {
			return '';
		}

		return \yii\bootstrap\Button::widget([
			'tagName' => 'a',
			'label' => $this->buttonLabel('repeat', Yii::t('xpbl4/grid', 'Reset')),
			'encodeLabel' => false,
			'options' => [
				'href' => Url::current(),
				'class' => 'btn-default btn-sm grid-reset',
				'title' => Yii::t('xpbl4/grid', 'Reset filters, sort and page'),
				'data-method' => 'post',
				'data-params' => [$this->resetParam() => 1],
			],
		]);
	}

	/**
	 * Renders the "Columns" menu ([[\yii\bootstrap\ButtonDropdown]]).
	 * @return string
	 */
	public function renderColumnsMenu()
	{
		if (!$this->columnsMenu || empty($this->_menuColumns)) {
			return '';
		}

		$items = [];
		foreach ($this->_menuColumns as $column) {
			$items[] = Html::tag('li',
				Html::tag('span', '', ['class' => 'grid-columns-handle glyphicon glyphicon-menu-hamburger', 'title' => Yii::t('xpbl4/grid', 'Drag to reorder')]) .
				Html::tag('label', Html::checkbox('', $column['visible'], ['value' => $column['key']]) . ' ' . Html::encode($column['label'])),
				['data-key' => $column['key']]
			);
		}
		$items[] = Html::tag('li',
			Html::button(Yii::t('xpbl4/grid', 'Apply'), ['class' => 'btn btn-primary btn-xs', 'data-action' => 'apply']) . ' ' .
			Html::button(Yii::t('xpbl4/grid', 'Reset'), ['class' => 'btn btn-default btn-xs', 'data-action' => 'reset', 'title' => Yii::t('xpbl4/grid', 'Show all columns in the default order')]),
			['class' => 'grid-columns-actions']
		);

		return \yii\bootstrap\ButtonDropdown::widget([
			'label' => $this->buttonLabel('th-list', Yii::t('xpbl4/grid', 'Columns')),
			'encodeLabel' => false,
			'options' => ['class' => 'btn-default btn-sm'],
			'containerOptions' => ['class' => 'grid-columns-menu'],
			'dropdown' => [
				'items' => $items,
				'options' => ['class' => 'grid-columns-list'],
			],
		]);
	}


	public function renderButtons()
	{
		if (!empty($this->buttons)) return \yii\bootstrap\ButtonGroup::widget([
			'buttons' => $this->buttons,
			'options' => ['class' => 'btn-group-sm'],
			'encodeLabels' => false
		]);

		return '';
	}

	public function renderEntries()
	{
		return \yii\helpers\Html::tag('div', $this->renderEntriesContent(), ['class' => 'table-grid-length form-group form-group-sm']);
	}

	public function renderEntriesContent()
	{
		$pagination = $this->dataProvider->getPagination();
		if ($pagination === false || $this->dataProvider->getCount() <= 0) {
			return '';
		}

		$page = $pagination->getPage();
		$pageSize = $pagination->getPageSize();
		$totalCount = $this->dataProvider->getTotalCount();
		$items = [];
		foreach ($this->pageSizeList as $value) {
			if ($value <= 0 && $totalCount > 1000) continue;
			$items[] = $value > 0 ?
				['label' => $value, 'url' => $pagination->createUrl(floor($page * $pageSize / $value), $value), 'options' => $value == $pageSize ? ['class' => 'active'] : []] :
				['label' => 'All', 'url' => str_replace('per-page=1', 'per-page=0', $pagination->createUrl(0, 1))];
		}

		return \yii\bootstrap\ButtonDropdown::widget([
			'label' => Yii::t('yii', 'Show {size, plural, =0{all items} =1{one item} other{# items}}', ['size' => $pageSize]),
			'split' => true,
			'options' => ['class' => 'btn btn-default btn-sm'],
			'dropdown' => [
				'items' => $items,
				'options' => ['class' => 'dropdown-menu-right dropdown-menu-auto'],
			],
		]);
	}

	public function renderToolbar()
	{
		if (!empty($this->toolbarLayout)) {
			return preg_replace_callback('/{\\w+}/', function ($matches) {
				$content = $this->renderSection($matches[0]);

				return $content === false ? $matches[0] : $content;
			}, $this->toolbarLayout);
		}

		return '';
	}

	/**
	 * Renders the data models for the grid view.
	 * @return string the HTML code of table
	 */
	public function renderItems()
	{
		$table = parent::renderItems();

		if (!empty($this->containerOptions)) {
			$table = Html::tag('div', $table, $this->containerOptions);
		}

		return $table;
	}

	/**
	 * {@inheritdoc}
	 */
	public function renderSection($name)
	{
		switch ($name) {
			case '{toolbar}':
				return $this->renderToolbar();
			case '{buttons}':
				return $this->renderButtons();
			case '{entries}':
				return $this->renderEntries();
			case '{reset}':
				return $this->renderReset();
			case '{columns}':
				return $this->renderColumnsMenu();
			case '{export}':
				return $this->renderExportMenu();
			default:
				return parent::renderSection($name);
		}
	}

	/**
	 * Renders the table header.
	 * @return string the rendering result.
	 */
	public function renderTableHeader()
	{
		$cells = [];
		foreach ($this->columns as $column) {
			/* @var $column \yii\grid\Column */
			$cells[] = $column->renderHeaderCell();
		}
		$content = Html::tag('tr', implode('', $cells), $this->headerRowOptions);

		if ($this->filterPosition === self::FILTER_POS_HEADER) {
			Html::addCssClass($this->filterRowOptions, $this->headerRowOptions['class']);

			$content = $this->renderFilters();
		} elseif ($this->filterPosition === self::FILTER_POS_BODY) {
			$content .= $this->renderFilters();
		}

		return "<thead>\n" . $content . "\n</thead>";
	}

	/**
	 * Renders the filter.
	 * @return string the rendering result.
	 */
	public function renderFilters()
	{
		$cells = [];
		foreach ($this->columns as $idx => $column) {
			/* @var $column \yii\grid\Column */
			/* @var $column DataColumn */
			$cellRender = null;
			if ($this->filterModel !== null) {
				if ($this->filterPosition === self::FILTER_POS_HEADER) {
					$column->filterOptions = ArrayHelper::merge($column->headerOptions, $column->filterOptions);
				}
				if ($column instanceof \xpbl4\grid\DataColumn) {
					$column->filterInputOptions['tabindex'] = ($idx + 1);
				}

				$cellRender = $column->renderFilterCell();
			}

			if (empty($cellRender) && $this->filterPosition === self::FILTER_POS_HEADER) {
				$cellRender = $column->renderHeaderCell();
			}

			$cells[] = $cellRender;
		}

		$filterRow = implode('', $cells);

		if (!empty($filterRow)) {
			return Html::tag('tr', $filterRow, $this->filterRowOptions);
		}

		return '';
	}

	/**
	 * Creates column objects and initializes them.
	 */
	protected function initColumns()
	{
		if (empty($this->columns)) {
			$this->guessColumns();
		}
		foreach ($this->columns as $i => $column) {
			if (is_string($column)) {
				$column = $this->createDataColumn($column);
			} else {
				$column = Yii::createObject(array_merge([
					'class' => $this->dataColumnClass ?: DataColumn::class,
					'grid' => $this,
				], $column));
			}
			if (!$column->visible) {
				unset($this->columns[$i]);
				continue;
			}
			$this->columns[$i] = $column;
		}
	}

	/**
	 * Creates a [[DataColumn]] object based on a string in the format of "attribute:format|headerClass:label".
	 * @param string $text the column specification string
	 * @return DataColumn the column instance
	 * @throws InvalidConfigException if the column specification is invalid
	 */
	protected function createDataColumn($text)
	{
		if (!preg_match('/^([^:]+)(:([^:]+))?(:(.*))?$/', $text, $matches)) {
			throw new InvalidConfigException('The column must be specified in the format of "attribute", "attribute:format" or "attribute:format:label"');
		}
		$_attribute = $matches[1];
		$_format = 'text';
		$_options = [];
		if (isset($matches[3])) {
			$_formatOptions = @explode('|', $matches[3]);
			$_format = @explode(',', $_formatOptions[0]);
			if (isset($_formatOptions[1])) $_options['class'] = $_formatOptions[1];
		}
		$_label = isset($matches[5]) ? $matches[5] : null;

		return Yii::createObject([
			'class' => $this->dataColumnClass ?: DataColumn::class,
			'grid' => $this,
			'attribute' => $_attribute,
			'format' => $_format,
			'label' => $_label,
			'headerOptions' => $_options,
		]);
	}

}