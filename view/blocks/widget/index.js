/**
 * "BizReview Widget" block: shows a saved widget.
 */
(function (wp, ui) {
	'use strict';

	var __ = wp.i18n.__;

	wp.blocks.registerBlockType('bizreview/widget', ui.saved({
		name: 'bizreview/widget',
		tag: 'bizreview',
		list: 'widgets',
		path: '/widgets',
		icon: ui.icons.widget,
		text: {
			label: __('BizReview Widget', 'bizreview'),
			panel: __('Review widget', 'bizreview'),
			pick: __('Widget', 'bizreview'),
			choose: __('Select a widget', 'bizreview'),
			help: __('Layout, colors and reviews are set in the widget itself.', 'bizreview'),
			start: __('Choose the review widget to show here.', 'bizreview'),
			first: __('Create your first review widget, then choose it here.', 'bizreview'),
			ask: __('There is no review widget yet. Ask an administrator to create one.', 'bizreview'),
			gone: __('This widget does not exist any more, so visitors see nothing here. Choose another one.', 'bizreview'),
			empty: __('This widget has nothing to show. Check it in BizReview.', 'bizreview'),
			create: __('Create a widget', 'bizreview'),
			another: __('Create a new widget', 'bizreview'),
			edit: __('Edit this widget', 'bizreview'),
			manage: __('All widgets', 'bizreview')
		}
	}));
})(window.wp, window.BizReviewBlocks);
