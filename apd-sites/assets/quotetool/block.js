/* Tradie quote tool — the editor side of the dynamic block.
 * The front end is rendered by PHP (the same code as the shortcode), so this
 * file only draws the editor placeholder and the two settings. */
(function (blocks, element, blockEditor, components) {
  'use strict';
  var el = element.createElement;
  var useBlockProps = blockEditor.useBlockProps;

  blocks.registerBlockType('tradie-quotetool/quote-tool', {
    edit: function (props) {
      var atts = props.attributes;

      var controls = el(
        blockEditor.InspectorControls,
        {},
        el(
          components.PanelBody,
          { title: 'Quote tool' },
          el(components.TextControl, {
            label: 'Trade (optional)',
            help: 'Leave blank to let the visitor choose. Example: plumber.',
            value: atts.trade,
            onChange: function (value) { props.setAttributes({ trade: value }); }
          }),
          el(components.RangeControl, {
            label: 'Minimum height (px)',
            value: atts.height,
            min: 320,
            max: 1600,
            step: 20,
            onChange: function (value) { props.setAttributes({ height: value }); }
          })
        )
      );

      var box = el(
        'div',
        { className: 'tqt-edit-placeholder', style: { border: '1px dashed #cbd5e1', borderRadius: '10px', padding: '16px' } },
        el('strong', {}, 'Quote estimate tool'),
        el('p', {}, atts.trade ? 'Trade: ' + atts.trade : 'Shows the estimate calculator on the page.')
      );

      return el('div', useBlockProps(), controls, box);
    },
    save: function () { return null; }
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components);
