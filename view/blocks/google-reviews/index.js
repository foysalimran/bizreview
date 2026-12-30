/**
 * BizReview block – editor UI. Written for the global wp.* packages so no
 * build step is needed; the block is rendered on the server.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor || wp.editor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender || c.ServerSideRender;
	var data = window.bizreviewBlock || { styles: {}, hasKey: true, settingsUrl: '' };

	var styleOptions = Object.keys(data.styles).map(function (value) {
		return { value: value, label: data.styles[value] };
	});
	// Object keys come back with integers first; list modern layouts first.
	styleOptions.sort(function (a, b) {
		return (isNaN(a.value) ? 0 : 1) - (isNaN(b.value) ? 0 : 1) || 0;
	});

	function isModern(style) {
		return ['grid', 'slider', 'list', 'masonry', 'badge'].indexOf(style) !== -1;
	}

	function colorControl(props, key, label) {
		return el(
			'div',
			{ className: 'bizreview-block-color' },
			el('p', { className: 'components-base-control__label' }, label),
			el(c.ColorPalette, {
				value: props.attributes[key] || undefined,
				onChange: function (value) {
					var next = {};
					next[key] = value || '';
					props.setAttributes(next);
				}
			})
		);
	}

	function edit(props) {
		var a = props.attributes;
		var set = props.setAttributes;
		var modern = isModern(a.template);
		var blockProps = be.useBlockProps ? be.useBlockProps() : { className: props.className };

		var layoutPanel = el(
			c.PanelBody,
			{ title: __('Layout', 'bizreview'), initialOpen: true },
			el(c.SelectControl, {
				label: __('Layout', 'bizreview'),
				value: a.template,
				options: styleOptions,
				onChange: function (v) { set({ template: v }); }
			}),
			el(c.TextControl, {
				label: __('Place ID', 'bizreview'),
				help: __('Leave empty to use the global Place ID from the settings.', 'bizreview'),
				value: a.place_id,
				onChange: function (v) { set({ place_id: v.trim() }); }
			}),
			el(c.ToggleControl, {
				label: a.template === 'badge' ? __('Show business name', 'bizreview') : __('Show business summary', 'bizreview'),
				checked: a.place_info === 'show',
				onChange: function (v) { set({ place_info: v ? 'show' : 'hide' }); }
			}),
			modern && a.template !== 'list' && a.template !== 'badge' && el(c.RangeControl, {
				label: __('Columns', 'bizreview'),
				value: a.columns,
				min: 1,
				max: 4,
				onChange: function (v) { set({ columns: v }); }
			}),
			modern && a.template === 'slider' && el(c.ToggleControl, {
				label: __('Autoplay', 'bizreview'),
				help: __('Pauses on hover and focus, and never runs for visitors who prefer reduced motion.', 'bizreview'),
				checked: a.autoplay,
				onChange: function (v) { set({ autoplay: v }); }
			})
		);

		var reviewsPanel = a.template !== 'badge' && el(
			c.PanelBody,
			{ title: __('Reviews', 'bizreview'), initialOpen: false },
			el(c.RangeControl, {
				label: __('Maximum reviews', 'bizreview'),
				help: __('Google returns up to 5 reviews per place.', 'bizreview'),
				value: a.max_rows,
				min: 1,
				max: data.maxReviews || 5,
				onChange: function (v) { set({ max_rows: v }); }
			}),
			el(c.RangeControl, {
				label: __('Minimum rating', 'bizreview'),
				value: a.min_rating,
				min: 1,
				max: 5,
				onChange: function (v) { set({ min_rating: v }); }
			}),
			el(c.SelectControl, {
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
				label: __('Hide reviews without text', 'bizreview'),
				checked: a.hide_empty,
				onChange: function (v) { set({ hide_empty: v }); }
			}),
			modern && el(c.ToggleControl, {
				label: __('Show review date', 'bizreview'),
				checked: a.show_date,
				onChange: function (v) { set({ show_date: v }); }
			}),
			modern && el(c.ToggleControl, {
				label: __('Show “Write a review” button', 'bizreview'),
				checked: a.write_review,
				onChange: function (v) { set({ write_review: v }); }
			}),
			modern && el(c.RangeControl, {
				label: __('Lines before “Read more”', 'bizreview'),
				help: __('0 shows the full text.', 'bizreview'),
				value: a.lines,
				min: 0,
				max: 15,
				onChange: function (v) { set({ lines: v }); }
			})
		);

		var stylePanel = el(
			c.PanelBody,
			{ title: __('Style', 'bizreview'), initialOpen: false },
			colorControl(props, 'bg_color', __('Section background', 'bizreview')),
			modern && colorControl(props, 'accent_color', __('Accent', 'bizreview')),
			modern && colorControl(props, 'card_color', __('Card background', 'bizreview')),
			modern && colorControl(props, 'text_color', __('Text', 'bizreview')),
			modern && el(c.RangeControl, {
				label: __('Corner radius', 'bizreview'),
				value: a.radius,
				min: 0,
				max: 40,
				allowReset: true,
				onChange: function (v) { set({ radius: v }); }
			}),
			el(c.RangeControl, {
				label: __('Padding top', 'bizreview'),
				value: a.padding_top,
				min: 0,
				max: 200,
				onChange: function (v) { set({ padding_top: v }); }
			}),
			el(c.RangeControl, {
				label: __('Padding bottom', 'bizreview'),
				value: a.padding_bottom,
				min: 0,
				max: 200,
				onChange: function (v) { set({ padding_bottom: v }); }
			})
		);

		var notice = !data.hasKey && el(
			c.Notice,
			{ status: 'warning', isDismissible: false },
			__('Add your Google API key in BizReview settings to show reviews.', 'bizreview'),
			' ',
			el('a', { href: data.settingsUrl }, __('Open settings', 'bizreview'))
		);

		return el(
			'div',
			blockProps,
			el(be.InspectorControls, null, layoutPanel, reviewsPanel, stylePanel),
			notice,
			el(ServerSideRender, {
				block: 'bizreview/google-reviews',
				attributes: a,
				EmptyResponsePlaceholder: function () {
					return el(c.Placeholder, {
						icon: 'star-filled',
						label: __('Google Reviews', 'bizreview'),
						instructions: __('No reviews to show. Check the Place ID and your API key in BizReview settings.', 'bizreview')
					});
				}
			})
		);
	}

	wp.blocks.registerBlockType('bizreview/google-reviews', {
		edit: edit,
		save: function () {
			return null;
		}
	});
})(window.wp);
