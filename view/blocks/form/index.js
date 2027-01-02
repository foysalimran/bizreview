/**
 * "BizReview Form" block: the review form for visitors.
 */
(function (wp, ui) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var NAME = 'bizreview/form';
	var PATH = '/collect/form';

	function Edit() {
		var data = ui.useData();
		var count = wp.element.useState(0);
		var edit = __('Edit the form', 'bizreview');

		return el(
			'div',
			be.useBlockProps({ className: 'bizr-block' }),
			el(be.InspectorControls, null, el(
				c.PanelBody,
				{ title: __('Review form', 'bizreview') },
				el('p', null, __('The form has the same fields and texts everywhere. New reviews appear under BizReview → Reviews.', 'bizreview')),
				el('div', { className: 'bizr-block__actions' }, ui.button('primary', PATH, edit), ui.button('secondary', '/reviews', __('See the reviews', 'bizreview')))
			)),
			ui.toolbar(PATH, edit, function () { count[1](count[0] + 1); }),
			el(ui.Preview, { block: NAME, version: data.form + '-' + count[0], icon: ui.icons.form, label: __('BizReview Form', 'bizreview'), empty: '' })
		);
	}

	wp.blocks.registerBlockType(NAME, {
		icon: ui.icons.form,
		edit: Edit,
		save: function () { return null; },
		transforms: {
			from: [
				{ type: 'shortcode', tag: 'bizreview_form' },
				{
					type: 'block',
					blocks: ['core/shortcode'],
					isMatch: function (atts) { return /^\s*\[bizreview_form\s*\/?\]\s*$/.test(atts.text || ''); },
					transform: function () { return wp.blocks.createBlock(NAME); }
				}
			]
		}
	});
})(window.wp, window.BizReviewBlocks);
