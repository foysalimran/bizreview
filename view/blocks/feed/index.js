/**
 * "Social Feed" block: shows a saved feed.
 */
(function (wp, ui) {
	'use strict';

	var __ = wp.i18n.__;

	wp.blocks.registerBlockType('bizreview/feed', ui.saved({
		name: 'bizreview/feed',
		tag: 'bizreview_feed',
		list: 'feeds',
		path: '/feeds',
		icon: ui.icons.feed,
		text: {
			label: __('Social Feed', 'bizreview'),
			panel: __('Social feed', 'bizreview'),
			pick: __('Feed', 'bizreview'),
			choose: __('Select a feed', 'bizreview'),
			help: __('Layout, colors and posts are set in the feed itself.', 'bizreview'),
			start: __('Choose the social feed to show here.', 'bizreview'),
			first: __('Create your first social feed, then choose it here.', 'bizreview'),
			ask: __('There is no social feed yet. Ask an administrator to create one.', 'bizreview'),
			gone: __('This feed does not exist any more, so visitors see nothing here. Choose another one.', 'bizreview'),
			empty: __('This feed has nothing to show. Check it in BizReview.', 'bizreview'),
			create: __('Create a feed', 'bizreview'),
			another: __('Create a new feed', 'bizreview'),
			edit: __('Edit this feed', 'bizreview'),
			manage: __('All feeds', 'bizreview')
		}
	}));
})(window.wp, window.BizReviewBlocks);
