/**
 * The "Columns" menu of xpbl4\grid\GridView: show, hide and reorder columns, saved per user.
 *
 * The settings are posted to the grid's own page through yii.js (yii.handleAction), like a link with data-method.
 * Options: param (the post parameter name), defaultOrder (column keys in the grid's order).
 */
(function ($) {
	'use strict';

	$.fn.gridColumnsMenu = function (options) {
		return this.each(function () {
			var $grid = $(this),
				$menu = $grid.find('.grid-columns-menu').first(),
				$list = $menu.find('.grid-columns-list');

			if (!$menu.length || $menu.data('gridColumnsMenu')) {
				return;
			}
			$menu.data('gridColumnsMenu', true);

			if (window.Sortable && $list.length) {
				window.Sortable.create($list[0], {handle: '.grid-columns-handle', draggable: 'li[data-key]', animation: 150});
			}

			function send(data) {
				var params = {};
				$.each(data, function (name, value) {
					if ($.isArray(value)) {
						$.each(value, function (i, item) {
							params[options.param + '[' + name + '][' + i + ']'] = item;
						});
					} else {
						params[options.param + '[' + name + ']'] = value;
					}
				});
				$menu.find('button').prop('disabled', true);
				window.yii.handleAction($('<a>').data({method: 'post', params: params}));
			}

			function updateApply() {
				var visible = $list.find('input[type=checkbox]:checked').length;
				$menu.find('[data-action=apply]').prop('disabled', visible === 0);
			}

			$menu.on('click', '.dropdown-menu', function (e) {
				e.stopPropagation();
			});
			$list.on('change', 'input[type=checkbox]', updateApply);

			$menu.on('click', '[data-action=apply]', function () {
				var order = [], hidden = [];
				$list.children('li[data-key]').each(function () {
					var $item = $(this), key = String($item.data('key'));
					order.push(key);
					if (!$item.find('input[type=checkbox]').prop('checked')) {
						hidden.push(key);
					}
				});

				// The grid's own columns are the default: nothing to store
				if (!hidden.length && order.join('\n') === (options.defaultOrder || []).join('\n')) {
					send({reset: 1});
				} else {
					send({order: order, hidden: hidden});
				}
			});

			$menu.on('click', '[data-action=reset]', function () {
				send({reset: 1});
			});

			updateApply();
		});
	};
})(jQuery);
