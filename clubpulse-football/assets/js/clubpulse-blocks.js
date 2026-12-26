/* ClubPulse Football — Gutenberg Blocks (ServerSideRender) */
(function (blocks, element, components, blockEditor, serverSideRender) {
  'use strict';
  if (!blocks || !element || !components || !blockEditor) return;

  var el = element.createElement;
  var InspectorControls = blockEditor.InspectorControls;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var RangeControl = components.RangeControl;
  var ToggleControl = components.ToggleControl;
  var SSR = serverSideRender || (window.wp && window.wp.serverSideRender);

  function commonControls(attrs, setAttributes) {
    return [
      el(SelectControl, {
        key: 'lang',
        label: 'Language',
        value: attrs.lang || '',
        options: [
          { label: 'Auto (Plugin / Site)', value: '' },
          { label: 'العربية (RTL)', value: 'ar' },
          { label: 'Français (LTR)', value: 'fr' },
          { label: 'English (LTR)', value: 'en' }
        ],
        onChange: function (v) { setAttributes({ lang: v }); }
      }),
      el(SelectControl, {
        key: 'theme',
        label: 'Theme Mode',
        value: attrs.theme || 'auto',
        options: [
          { label: 'Auto', value: 'auto' },
          { label: 'Light', value: 'light' },
          { label: 'Dark', value: 'dark' }
        ],
        onChange: function (v) { setAttributes({ theme: v }); }
      })
    ];
  }

  function registerBlock(name, title, icon, attributes, buildControls) {
    blocks.registerBlockType(name, {
      title: title,
      icon: icon,
      category: 'widgets',
      attributes: attributes,
      edit: function (props) {
        return el(
          element.Fragment,
          null,
          el(
            InspectorControls,
            null,
            el(PanelBody, { title: 'ClubPulse Settings', initialOpen: true }, buildControls(props.attributes, props.setAttributes))
          ),
          SSR ? el(SSR, { block: name, attributes: props.attributes }) : el('div', { style: { padding: '12px', border: '1px dashed #ccc' } }, title)
        );
      },
      save: function () { return null; }
    });
  }

  registerBlock('clubpulse/hub', 'ClubPulse: Match Center Hub', 'awards', {
    defaultTab: { type: 'string', default: 'standings' },
    standingsLimit: { type: 'number', default: 8 },
    matchesLimit: { type: 'number', default: 5 },
    teamOnly: { type: 'boolean', default: true },
    showSummary: { type: 'boolean', default: true },
    lang: { type: 'string', default: '' },
    theme: { type: 'string', default: 'auto' }
  }, function (attrs, set) {
    return [
      el(SelectControl, {
        key: 'tab',
        label: 'Default Tab',
        value: attrs.defaultTab,
        options: [
          { label: 'Standings', value: 'standings' },
          { label: 'Fixtures', value: 'fixtures' },
          { label: 'Results', value: 'results' }
        ],
        onChange: function (v) { set({ defaultTab: v }); }
      }),
      el(RangeControl, { key: 'sl', label: 'Standings Rows (0 = all)', value: attrs.standingsLimit, min: 0, max: 36, onChange: function (v) { set({ standingsLimit: v }); } }),
      el(RangeControl, { key: 'ml', label: 'Matches Limit', value: attrs.matchesLimit, min: 1, max: 20, onChange: function (v) { set({ matchesLimit: v }); } }),
      el(ToggleControl, { key: 'to', label: 'Favorite Team Only', checked: attrs.teamOnly, onChange: function (v) { set({ teamOnly: v }); } }),
      el(ToggleControl, { key: 'ss', label: 'Show Hero Summary', checked: attrs.showSummary, onChange: function (v) { set({ showSummary: v }); } })
    ].concat(commonControls(attrs, set));
  });

  registerBlock('clubpulse/standings', 'ClubPulse: League Standings', 'list-view', {
    mode: { type: 'string', default: 'full' },
    limit: { type: 'number', default: 0 },
    showSummary: { type: 'boolean', default: true },
    showLegend: { type: 'boolean', default: true },
    lang: { type: 'string', default: '' },
    theme: { type: 'string', default: 'auto' }
  }, function (attrs, set) {
    return [
      el(SelectControl, {
        key: 'mode',
        label: 'Layout',
        value: attrs.mode,
        options: [
          { label: 'Full Table', value: 'full' },
          { label: 'Compact Sidebar', value: 'compact' }
        ],
        onChange: function (v) { set({ mode: v }); }
      }),
      el(RangeControl, { key: 'lim', label: 'Rows Limit (0 = all)', value: attrs.limit, min: 0, max: 36, onChange: function (v) { set({ limit: v }); } }),
      el(ToggleControl, { key: 'ss', label: 'Show Hero Summary', checked: attrs.showSummary, onChange: function (v) { set({ showSummary: v }); } }),
      el(ToggleControl, { key: 'sl', label: 'Show Zone Legend', checked: attrs.showLegend, onChange: function (v) { set({ showLegend: v }); } })
    ].concat(commonControls(attrs, set));
  });

  registerBlock('clubpulse/fixtures', 'ClubPulse: Upcoming Fixtures', 'calendar-alt', {
    teamOnly: { type: 'boolean', default: true },
    limit: { type: 'number', default: 5 },
    lang: { type: 'string', default: '' },
    theme: { type: 'string', default: 'auto' }
  }, function (attrs, set) {
    return [
      el(RangeControl, { key: 'lim', label: 'Matches Limit', value: attrs.limit, min: 1, max: 20, onChange: function (v) { set({ limit: v }); } }),
      el(ToggleControl, { key: 'to', label: 'Favorite Team Only', checked: attrs.teamOnly, onChange: function (v) { set({ teamOnly: v }); } })
    ].concat(commonControls(attrs, set));
  });

  registerBlock('clubpulse/results', 'ClubPulse: Latest Results', 'yes-alt', {
    teamOnly: { type: 'boolean', default: true },
    limit: { type: 'number', default: 5 },
    lang: { type: 'string', default: '' },
    theme: { type: 'string', default: 'auto' }
  }, function (attrs, set) {
    return [
      el(RangeControl, { key: 'lim', label: 'Matches Limit', value: attrs.limit, min: 1, max: 20, onChange: function (v) { set({ limit: v }); } }),
      el(ToggleControl, { key: 'to', label: 'Favorite Team Only', checked: attrs.teamOnly, onChange: function (v) { set({ teamOnly: v }); } })
    ].concat(commonControls(attrs, set));
  });
})(
  window.wp && window.wp.blocks,
  window.wp && window.wp.element,
  window.wp && window.wp.components,
  window.wp && window.wp.blockEditor,
  window.wp && window.wp.serverSideRender
);
