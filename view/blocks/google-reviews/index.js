/**
 * "Google Reviews" block: the layouts of the [bizr_google_place] shortcode,
 * with every option in the sidebar.
 */
(function (wp, ui) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var NAME = 'bizreview/google-reviews';
	var GOOGLE = '/settings?section=google';
	var data = window.bizreviewBlock || { styles: {}, hasKey: true };

	// Drawings of the modern layouts, as rectangles: x, y, width, height.
	var LAYOUTS = {
		grid: [[3, 4, 8, 7], [13, 4, 8, 7], [3, 13, 8, 7], [13, 13, 8, 7]],
		slider: [[6, 5, 12, 11], [2, 7, 2, 7], [20, 7, 2, 7], [9, 18, 2, 2], [13, 18, 2, 2]],
		list: [[3, 4, 18, 4], [3, 10, 18, 4], [3, 16, 18, 4]],
		masonry: [[3, 4, 8, 10], [13, 4, 8, 5], [3, 16, 8, 4], [13, 11, 8, 9]],
		badge: [[3, 8, 18, 8]]
	};
	var NAMES = {
		grid: __('Grid', 'bizreview'),
		slider: __('Slider', 'bizreview'),
		list: __('List', 'bizreview'),
		masonry: __('Masonry', 'bizreview'),
		badge: __('Rating badge', 'bizreview')
	};
	var classic = Object.keys(data.styles).filter(function (style) { return !LAYOUTS[style]; }).map(function (style) {
		return { value: style, label: data.styles[style] };
	});

	function drawing(boxes) {
		return el('svg', { viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true }, boxes.map(function (b, i) {
			return el('rect', { key: i, x: b[0], y: b[1], width: b[2], height: b[3], rx: 1 });
		}));
	}

	// The newer, larger fields of WordPress.
	function field(type, options) {
		return el(type, Object.assign({ __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }, options));
	}

	function Edit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var modern = Boolean(LAYOUTS[a.template]);
		var blockProps = be.useBlockProps({ className: 'bizr-block' });
		var count = wp.element.useState(0);

		if (a.preview) {
			return el('div', blockProps, ui.sample('widget'));
		}

		function color(key, label) {
			return {
				value: a[key] || undefined,
				label: label,
				onChange: function (value) {
					var next = {};
					next[key] = value || '';
					set(next);
				}
			};
		}

		var layoutPanel = el(
			c.PanelBody,
			{ title: __('Layout', 'bizreview'), initialOpen: true },
			el('div', { className: 'bizr-block__layouts', role: 'group', 'aria-label': __('Modern layouts', 'bizreview') }, Object.keys(LAYOUTS).map(function (layout) {
				return el(c.Button, {
					key: layout,
					'aria-pressed': a.template === layout,
					onClick: function () { set({ template: layout }); }
				}, drawing(LAYOUTS[layout]), NAMES[layout]);
			})),
			field(c.SelectControl, {
				label: __('Classic layouts', 'bizreview'),
				value: modern ? '' : a.template,
				options: [{ value: '', label: __('None', 'bizreview') }].concat(classic),
				onChange: function (v) { set({ template: v || 'grid' }); }
			}),
			field(c.TextControl, {
				label: __('Place ID', 'bizreview'),
				help: __('Leave empty to use the global Place ID from the settings.', 'bizreview'),
				value: a.place_id,
				onChange: function (v) { set({ place_id: v.trim() }); }
			}),
			el(c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: a.template === 'badge' ? __('Show business name', 'bizreview') : __('Show business summary', 'bizreview'),
				checked: a.place_info === 'show',
				onChange: function (v) { set({ place_info: v ? 'show' : 'hide' }); }
			}),
			modern && a.template !== 'list' && a.template !== 'badge' && field(c.RangeControl, {
				label: __('Columns', 'bizreview'),
				value: a.columns,
				min: 1,
				max: 4,
				onChange: function (v) { set({ columns: v }); }
			}),
			modern && a.template === 'slider' && el(c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __('Autoplay', 'bizreview'),
				help: __('Pauses on hover and focus, and never runs for visitors who prefer reduced motion.', 'bizreview'),
				checked: a.autoplay,
				onChange: function (v) { set({ autoplay: v }); }
			})
		);

		var reviewsPanel = a.template !== 'badge' && el(
			c.PanelBody,
			{ title: __('Reviews', 'bizreview'), initialOpen: false },
			field(c.RangeControl, {
				label: __('Maximum reviews', 'bizreview'),
				help: __('Google returns up to 5 reviews per place.', 'bizreview'),
				value: a.max_rows,
				min: 1,
				max: 5,
				onChange: function (v) { set({ max_rows: v }); }
			}),
			field(c.RangeControl, {
				label: __('Minimum rating', 'bizreview'),
				value: a.min_rating,
				min: 1,
				max: 5,
				onChange: function (v) { set({ min_rating: v }); }
			}),
			field(c.SelectControl, {
				label: __('Order', 'bizreview'),
				value: a.sort,
				options: [
					{ value: 'default', label: __('Most relevant (Google)', 'bizreview') },
					{ value: 'newest', label: __('Newest first', 'bizreview') },
					{ value: 'highest', label: __('Highest rating first', 'bizreview') },
					{ value: 'lowest', label: __('Lowest rating first', 'bizreview') }
				],
				onChange: function (v) { set({ sort: v }); }
			}),
			el(c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __('Hide reviews without text', 'bizreview'),
				checked: a.hide_empty,
				onChange: function (v) { set({ hide_empty: v }); }
			}),
			modern && el(c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __('Show review date', 'bizreview'),
				checked: a.show_date,
				onChange: function (v) { set({ show_date: v }); }
			}),
			modern && el(c.ToggleControl, {
				__nextHasNoMarginBottom: true,
				label: __('Show “Write a review” button', 'bizreview'),
				checked: a.write_review,
				onChange: function (v) { set({ write_review: v }); }
			}),
			modern && field(c.RangeControl, {
				label: __('Lines before “Read more”', 'bizreview'),
				help: __('0 shows the full text.', 'bizreview'),
				value: a.lines,
				min: 0,
				max: 15,
				onChange: function (v) { set({ lines: v }); }
			})
		);

		var colors = el(be.PanelColorSettings, {
			title: __('Colors', 'bizreview'),
			colorSettings: [color('bg_color', __('Section background', 'bizreview'))].concat(modern ? [
				color('accent_color', __('Accent', 'bizreview')),
				color('card_color', __('Card background', 'bizreview')),
				color('text_color', __('Text', 'bizreview'))
			] : [])
		});

		var spacing = el(
			c.PanelBody,
			{ title: __('Size and spacing', 'bizreview') },
			modern && field(c.RangeControl, {
				label: __('Corner radius', 'bizreview'),
				value: a.radius,
				min: 0,
				max: 40,
				allowReset: true,
				onChange: function (v) { set({ radius: v }); }
			}),
			field(c.RangeControl, {
				label: __('Padding top', 'bizreview'),
				value: a.padding_top,
				min: 0,
				max: 200,
				onChange: function (v) { set({ padding_top: v }); }
			}),
			field(c.RangeControl, {
				label: __('Padding bottom', 'bizreview'),
				value: a.padding_bottom,
				min: 0,
				max: 200,
				onChange: function (v) { set({ padding_bottom: v }); }
			})
		);

		return el(
			'div',
			blockProps,
			el(be.InspectorControls, null, layoutPanel, reviewsPanel),
			el(be.InspectorControls, { group: 'styles' }, colors, spacing),
			ui.toolbar(GOOGLE, __('Google settings', 'bizreview'), function () { count[1](count[0] + 1); }),
			data.hasKey ? el(ui.Preview, {
				block: NAME,
				attributes: a,
				version: count[0],
				icon: ui.icons.google,
				label: __('Google Reviews', 'bizreview'),
				empty: __('No reviews to show. Check the Place ID and your API key in BizReview settings.', 'bizreview')
			}) : el(c.Placeholder, {
				className: 'bizr-block__card',
				icon: ui.icons.google.src,
				label: __('Google Reviews', 'bizreview'),
				instructions: ui.data.admin
					? __('Add your Google API key to show reviews here, then reload this page.', 'bizreview')
					: __('Ask an administrator to add the Google API key in BizReview.', 'bizreview')
			}, ui.button('primary', GOOGLE, __('Add the key', 'bizreview')))
		);
	}

	wp.blocks.registerBlockType(NAME, {
		icon: ui.icons.google,
		edit: Edit,
		save: function () { return null; }
	});
})(window.wp, window.BizReviewBlocks);
