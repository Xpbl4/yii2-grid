<?php
/**
 * @author: Serge Mashkov
 * Date: 12/11/26
 * Project: yii2-grid
 */

namespace xpbl4\grid;

/**
 * Assets of the grid "Columns" menu.
 */
class GridColumnsAsset extends \yii\web\AssetBundle
{
	public $sourcePath = '@xpbl4/grid/assets';

	public $css = [
		'css/grid-columns.css',
	];

	public $js = [
		'js/Sortable.min.js',
		'js/grid-columns.js',
	];

	public $depends = [
		'yii\web\YiiAsset',
		'yii\bootstrap\BootstrapPluginAsset',
	];
}
