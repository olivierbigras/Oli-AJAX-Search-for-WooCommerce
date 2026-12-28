(function (blocks, element, blockEditor, components, i18n) {
	var registerBlockType = blocks.registerBlockType;
	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;
	var __ = i18n.__;

	registerBlockType('oli-ajax-search/search-form', {
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps({ className: 'oli-as-block-preview' });

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Search form', 'oli-ajax-search-for-woocommerce') },
						el(SelectControl, {
							label: __('Layout', 'oli-ajax-search-for-woocommerce'),
							value: attributes.layout,
							options: [
								{ label: __('Search bar', 'oli-ajax-search-for-woocommerce'), value: 'classic' },
								{ label: __('Search icon', 'oli-ajax-search-for-woocommerce'), value: 'icon' },
								{ label: __('Icon on mobile, search bar on desktop', 'oli-ajax-search-for-woocommerce'), value: 'icon-flexible' },
								{ label: __('Icon on desktop, search bar on mobile', 'oli-ajax-search-for-woocommerce'), value: 'icon-flexible-inv' }
							],
							onChange: function (value) {
								setAttributes({ layout: value });
							}
						}),
						el(TextControl, {
							label: __('Placeholder', 'oli-ajax-search-for-woocommerce'),
							value: attributes.placeholder,
							onChange: function (value) {
								setAttributes({ placeholder: value });
							}
						})
					)
				),
				el('p', null, __('Oli AJAX Search form', 'oli-ajax-search-for-woocommerce') + ' — ' + attributes.layout)
			);
		},
		save: function () {
			return null;
		}
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
