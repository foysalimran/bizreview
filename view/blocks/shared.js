/**
 * What the BizReview blocks share in the editor: icons, the toolbar, the
 * picker of saved widgets and feeds, and the live preview. Uses the editor's
 * own wp.* packages, so it needs no build step.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = Object.assign({ widgets: [], feeds: [], form: '', admin: '' }, window.bizreviewBlocks);

	/* Icons */

	var ORANGE = '#e8711c';
	var STAR = 'M12 6.2l1.5 3.1 3.4.5-2.5 2.4.6 3.4-3-1.6-3 1.6.6-3.4L7.1 9.8l3.4-.5z';
	var BUBBLE = 'M12 2.5a8.6 8.6 0 1 1-4 16.2L3 20.8l1.4-4.9A8.6 8.6 0 0 1 12 2.5z';

	function svg(paths) {
		return el('svg', { viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false }, paths.map(function (path, i) {
			return el('path', typeof path === 'string' ? { key: i, d: path, fill: 'currentColor' } : Object.assign({ key: i }, path));
		}));
	}

	function brand(paths) {
		return { src: svg(paths), foreground: ORANGE };
	}

	var icons = {
		widget: brand([{ d: BUBBLE + STAR, fill: 'currentColor', fillRule: 'evenodd' }]),
		feed: brand([
			'M5 3h5a2 2 0 0 1 2 2v0a0 0 0 0 1 0 0v6H3V5a2 2 0 0 1 2-2z',
			'M14 3h5a2 2 0 0 1 2 2v3h-7z',
			'M14 10h7v9a2 2 0 0 1-2 2h-5z',
			'M3 13h9v8H5a2 2 0 0 1-2-2z'
		]),
		form: brand([
			'M4.5 3.5h15a2 2 0 0 1 2 2v6.2l-1.8-.2V5.3H4.3v13.4h7.3l-.3 1.8H4.5a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2z',
			'M9 6.6l.9 1.8 2 .3-1.4 1.4.3 2L9 11.1l-1.8 1 .3-2-1.4-1.4 2-.3z',
			'M6.5 14.2h6V16h-6z',
			'M19.9 13.1l1.9 1.9-5.6 5.6-2.5.6.6-2.5z'
		]),
		google: brand([
			{ d: BUBBLE, fill: 'none', stroke: 'currentColor', strokeWidth: 1.7, strokeLinejoin: 'round' },
			STAR
		])
	};
	var EDIT = svg(['M4 7.2h8.1a2.7 2.7 0 0 1 5.3 0H20v1.6h-2.6a2.7 2.7 0 0 1-5.3 0H4zM20 15.2h-8.1a2.7 2.7 0 0 0-5.3 0H4v1.6h2.6a2.7 2.7 0 0 0 5.3 0H20z']);
	var RELOAD = svg(['M12 5a7 7 0 0 1 5.5 2.7V5H19v5.5h-5.5V9h3.1A5.5 5.5 0 1 0 17.4 13H19A7 7 0 1 1 12 5z']);

	/* Saved widgets and feeds. The list follows changes made in another tab. */

	var away = false;
	var listeners = [];

	function reload() {
		return wp.apiFetch({ path: '/bizreview/v1/blocks' }).then(function (next) {
			if (JSON.stringify([next.widgets, next.feeds, next.form]) !== JSON.stringify([data.widgets, data.feeds, data.form])) {
				Object.assign(data, next);
				listeners.forEach(function (tell) { tell({}); });
			}
		}).catch(function () { /* The list stays as it is. */ });
	}

	window.addEventListener('focus', function () {
		if (away) {
			reload();
		}
	});

	function useData() {
		var tell = useState(null)[1];
		useEffect(function () {
			listeners.push(tell);
			return function () {
				listeners = listeners.filter(function (other) { return other !== tell; });
			};
		}, []);
		return data;
	}

	/** Attributes of a link to a BizReview screen, which opens in a new tab. */
	function screen(path) {
		return {
			href: data.admin + '#' + path,
			target: '_blank',
			rel: 'noopener noreferrer',
			onClick: function () { away = true; }
		};
	}

	function button(variant, path, text) {
		return data.admin ? el(c.Button, Object.assign({ key: path, variant: variant, __next40pxDefaultSize: true }, screen(path)), text, el('span', { className: 'screen-reader-text' }, ' ' + __('(opens in a new tab)', 'bizreview'))) : null;
	}

	/* Parts of a block */

	function toolbar(path, text, refresh) {
		return el(be.BlockControls, null, el(
			c.ToolbarGroup,
			null,
			data.admin && el(c.ToolbarButton, Object.assign({ icon: EDIT, label: text + ' ' + __('(opens in a new tab)', 'bizreview') }, screen(path))),
			el(c.ToolbarButton, { icon: RELOAD, label: __('Refresh preview', 'bizreview'), onClick: refresh })
		));
	}

	/**
	 * The block as visitors see it. The scripts of the page run again when the
	 * preview has changed, so sliders move.
	 */
	function Preview(props) {
		var box = useRef(null);
		useEffect(function () {
			var node = box.current;
			var page = node.ownerDocument;
			var timer;
			var start = function () {
				clearTimeout(timer);
				timer = setTimeout(function () {
					page.dispatchEvent(new page.defaultView.CustomEvent('bizreview:refresh'));
				}, 60);
			};
			var watch = new page.defaultView.MutationObserver(start);
			watch.observe(node, { childList: true, subtree: true });
			start();
			return function () {
				clearTimeout(timer);
				watch.disconnect();
			};
		}, []);

		return el('div', { ref: box, className: 'bizr-block__preview' }, el(c.Disabled, null, el(ServerSideRender, {
			block: props.block,
			attributes: props.attributes,
			urlQueryArgs: { bizreview: String(props.version || 0) },
			EmptyResponsePlaceholder: function () {
				return el(c.Placeholder, { className: 'bizr-block__card', icon: props.icon.src, label: props.label, instructions: props.empty });
			}
		})));
	}

	/** Small drawing for the list of blocks. */
	function sample(kind) {
		var cards = [0, 1, 2].map(function (i) {
			var x = 20 + i * 190;
			var inside = kind === 'feed' ? [
				el('rect', { key: 'p', x: x, y: 20, width: 180, height: 130, rx: 10, fill: ['#f7b27a', '#e8711c', '#f9d3b4'][i] }),
				el('circle', { key: 's', cx: x + 130, cy: 58, r: 14, fill: '#fff', opacity: .8 }),
				el('path', { key: 'm', d: 'M' + (x + 20) + ' 138l44-52 34 38 18-18 42 32z', fill: '#fff', opacity: .7 })
			] : [
				el('circle', { key: 'a', cx: x + 32, cy: 54, r: 16, fill: ['#f7b27a', '#e8711c', '#f9d3b4'][i] }),
				el('rect', { key: 'n', x: x + 58, y: 42, width: 84, height: 9, rx: 4, fill: '#1e1e1e', opacity: .75 }),
				el('text', { key: 'r', x: x + 57, y: 70, fontSize: 15, fill: '#f5a623' }, '★★★★★'),
				el('rect', { key: 't', x: x + 18, y: 92, width: 142, height: 8, rx: 4, fill: '#d5d5d5' }),
				el('rect', { key: 'u', x: x + 18, y: 110, width: 126, height: 8, rx: 4, fill: '#d5d5d5' })
			];
			return el('g', { key: i }, el('rect', { x: x, y: 20, width: 180, height: 180, rx: 10, fill: '#fff', stroke: '#e2e2e2' }), inside,
				el('rect', { x: x + 18, y: kind === 'feed' ? 164 : 128, width: 142, height: 8, rx: 4, fill: '#d5d5d5' }),
				el('rect', { x: x + 18, y: kind === 'feed' ? 180 : 146, width: 90, height: 8, rx: 4, fill: '#d5d5d5' }));
		});
		return el('svg', { viewBox: '0 0 600 220', width: '100%', role: 'presentation', style: { display: 'block' } }, cards);
	}

	/* Blocks that show something saved: a widget or a feed */

	/**
	 * Settings of such a block.
	 *
	 * @param {Object} o name, tag, list ("widgets" or "feeds"), path, icon and text.
	 * @return {Object} For registerBlockType().
	 */
	function saved(o) {
		function Picker(props) {
			var list = useData()[o.list];
			var choose = function (value) { props.setAttributes({ id: parseInt(value, 10) || 0 }); };
			var options = list.map(function (item) { return { value: String(item.id), label: item.title }; });
			var id = list.some(function (item) { return item.id === props.id; }) ? String(props.id) : '';
			var common = { label: o.text.pick, value: id, onChange: choose, hideLabelFromVision: props.inside, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, help: props.inside ? undefined : o.text.help };
			// A long list needs a search.
			return options.length > 10 && c.ComboboxControl
				? el(c.ComboboxControl, Object.assign(common, { options: options }))
				: el(c.SelectControl, Object.assign(common, { options: [{ value: '', label: o.text.choose }].concat(options) }));
		}

		function Edit(props) {
			var id = props.attributes.id;
			var blockProps = be.useBlockProps({ className: 'bizr-block' });
			var list = useData()[o.list];
			var count = useState(0);
			var item = list.filter(function (one) { return one.id === id; })[0];
			var picker = function (inside) { return el(Picker, { id: id, setAttributes: props.setAttributes, inside: inside }); };

			if (props.attributes.preview) {
				return el('div', blockProps, sample(o.list === 'feeds' ? 'feed' : 'widget'));
			}

			var panel = list.length > 0 && el(be.InspectorControls, null, el(
				c.PanelBody,
				{ title: o.text.panel },
				picker(false),
				el('div', { className: 'bizr-block__actions' },
					item && button('primary', o.path + '/' + id, o.text.edit),
					button('secondary', o.path, o.text.manage))
			));

			if (!item) {
				return el(
					'div',
					blockProps,
					panel,
					el(
						c.Placeholder,
						{
							className: 'bizr-block__card',
							icon: o.icon.src,
							label: o.text.label,
							instructions: list.length ? o.text.start : (data.admin ? o.text.first : o.text.ask),
							notices: id > 0 && el(c.Notice, { status: 'warning', isDismissible: false }, o.text.gone)
						},
						list.length > 0 && picker(true),
						button(list.length ? 'link' : 'primary', o.path + '/new', list.length ? o.text.another : o.text.create)
					)
				);
			}

			return el(
				'div',
				blockProps,
				panel,
				toolbar(o.path + '/' + id, o.text.edit, function () { count[1](count[0] + 1); }),
				el(Preview, { block: o.name, attributes: { id: id }, version: item.changed + '-' + count[0], icon: o.icon, label: o.text.label, empty: o.text.empty })
			);
		}

		var find = new RegExp('^\\s*\\[' + o.tag + '\\s+id=["\']?(\\d+)["\']?\\s*/?\\]\\s*$');
		return {
			icon: o.icon,
			edit: Edit,
			save: function () { return null; },
			transforms: {
				from: [
					{
						type: 'shortcode',
						tag: o.tag,
						attributes: { id: { type: 'number', shortcode: function (atts) { return parseInt(atts.named.id, 10) || 0; } } }
					},
					{
						type: 'block',
						blocks: ['core/shortcode'],
						isMatch: function (atts) { return find.test(atts.text || ''); },
						transform: function (atts) { return wp.blocks.createBlock(o.name, { id: parseInt(atts.text.match(find)[1], 10) }); }
					}
				],
				to: [
					{
						type: 'block',
						blocks: ['core/shortcode'],
						isMatch: function (atts) { return atts.id > 0; },
						transform: function (atts) { return wp.blocks.createBlock('core/shortcode', { text: '[' + o.tag + ' id="' + atts.id + '"]' }); }
					}
				]
			}
		};
	}

	window.BizReviewBlocks = {
		data: data,
		icons: icons,
		useData: useData,
		screen: screen,
		button: button,
		toolbar: toolbar,
		Preview: Preview,
		sample: sample,
		saved: saved
	};
})(window.wp);
