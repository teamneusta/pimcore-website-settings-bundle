/**
 * Documentation of the website settings in the Admin UI Classic: what every setting is and expects
 * and what the audit found about the stored values. Opens as a tab from the "Settings" menu,
 * right below the built-in "Website Settings" entry.
 */
(function () {
    const TAB_ID = 'neusta_website_settings_docs';
    const PERMISSION = 'website_settings';

    const statusIcons = {
        ok: '<span style="color: #2e7d32;">&#10004;</span>',
        warning: '<span style="color: #f9a825;">&#9888;</span>',
        error: '<span style="color: #c62828;">&#10006;</span>',
    };

    // the columns that are hidden if no setting has a value in one of the fields
    const optionalColumns = {
        required: ['required'],
        default: ['default'],
        localized: ['localized', 'languages'],
        siteSpecific: ['siteSpecific', 'sites'],
        environments: ['environments'],
        languages: ['localized', 'languages'],
        sites: ['siteSpecific', 'sites'],
    };

    const hasValue = (value) => (Array.isArray(value) ? value.length > 0 : Boolean(value));

    // Pimcore has no translations for yes and no
    const yesNo = (value) => (value ? '&#10004;' : '&ndash;');
    const list = (value) => Ext.String.htmlEncode((value || []).join(', '));

    function groupLabel(data) {
        if (!data.described) {
            return t('neusta_website_settings_docs_not_described');
        }

        return data.group || t('neusta_website_settings_docs_no_group');
    }

    function open() {
        if (pimcore.globalmanager.exists(TAB_ID)) {
            Ext.getCmp('pimcore_panel_tabs').setActiveItem(pimcore.globalmanager.get(TAB_ID));

            return;
        }

        const store = Ext.create('Ext.data.Store', {
            fields: [
                'name', 'described', 'group', 'groupOrder', 'type', 'format', 'localized', 'siteSpecific', 'required', 'default', 'deprecated',
                'environments', 'languages', 'sites', 'description', 'status', 'findings',
                {name: 'groupLabel', calculate: groupLabel},
            ],
            // keep the order of the groups as sent by the server
            grouper: {property: 'groupLabel', sortProperty: 'groupOrder'},
            autoLoad: true,
            proxy: {
                type: 'ajax',
                url: Routing.generate('neusta_pimcore_website_settings_docs'),
                reader: {type: 'json'},
            },
        });

        const searchField = Ext.create('Ext.form.field.Text', {
            width: 300,
            emptyText: t('neusta_website_settings_docs_search'),
            enableKeyEvents: true,
            listeners: {
                keyup: {
                    buffer: 250,
                    fn: function (field) {
                        const query = field.getValue().trim().toLowerCase();

                        store.clearFilter();
                        if (query) {
                            store.filterBy((record) => [record.get('name'), record.get('description'), record.get('type'), record.get('format')]
                                .some((text) => (text || '').toLowerCase().includes(query)));
                        }
                    },
                },
            },
        });

        const panel = Ext.create('Ext.grid.Panel', {
            id: TAB_ID,
            title: t('neusta_website_settings_docs'),
            iconCls: 'pimcore_nav_icon_website_settings',
            closable: true,
            store: store,
            loadMask: true,
            viewConfig: {enableTextSelection: true},
            features: [{ftype: 'grouping', groupHeaderTpl: '{name} ({rows.length})'}],
            tbar: [searchField, '->', {
                xtype: 'button',
                text: t('refresh'),
                iconCls: 'pimcore_icon_reload',
                handler: () => store.reload(),
            }],
            columns: [
                // no header for the icons, but a name in the column menu
                {text: '', menuText: t('status'), dataIndex: 'status', width: 40, align: 'center', renderer: (value) => statusIcons[value] || ''},
                {text: t('name'), dataIndex: 'name', width: 260},
                {
                    text: t('type'),
                    dataIndex: 'type',
                    width: 180,
                    renderer: (value, meta, record) => Ext.String.htmlEncode(value)
                        + (record.get('format') ? ' <small>(' + Ext.String.htmlEncode(record.get('format')) + ')</small>' : ''),
                },
                {text: t('neusta_website_settings_docs_required'), dataIndex: 'required', itemId: 'required', width: 90, renderer: yesNo},
                {text: t('neusta_website_settings_docs_default'), dataIndex: 'default', itemId: 'default', width: 100, renderer: (value) => Ext.String.htmlEncode(value)},
                {text: t('neusta_website_settings_docs_localized'), dataIndex: 'localized', itemId: 'localized', width: 100, renderer: yesNo},
                {text: t('neusta_website_settings_docs_site_specific'), dataIndex: 'siteSpecific', itemId: 'siteSpecific', width: 110, renderer: yesNo},
                {
                    text: t('neusta_website_settings_docs_environments'),
                    dataIndex: 'environments',
                    itemId: 'environments',
                    width: 120,
                    // an empty list means the setting is allowed in every environment
                    renderer: (value) => ((value || []).length ? list(value) : '&ndash;'),
                },
                {text: t('languages'), dataIndex: 'languages', itemId: 'languages', width: 100, renderer: list},
                {text: t('sites'), dataIndex: 'sites', itemId: 'sites', width: 80, renderer: list},
                {
                    text: t('description'),
                    dataIndex: 'description',
                    flex: 2,
                    cellWrap: true,
                    renderer: (value, meta, record) => (record.get('deprecated')
                        ? '<strong>' + Ext.String.htmlEncode(t('neusta_website_settings_docs_deprecated')) + ':</strong> '
                            + Ext.String.htmlEncode(record.get('deprecated')) + '<br>'
                        : '') + Ext.String.htmlEncode(value),
                },
                {
                    text: t('neusta_website_settings_docs_findings'),
                    dataIndex: 'findings',
                    flex: 1,
                    cellWrap: true,
                    renderer: (value) => (value || []).map((finding) => Ext.String.htmlEncode(finding)).join('<br>'),
                },
            ],
        });

        // columns without a value only take space, they stay available in the column menu
        store.on('load', (loadedStore, records) => {
            Object.entries(optionalColumns).forEach(([column, fields]) => {
                const used = (records || []).some((record) => fields.some((field) => hasValue(record.get(field))));

                panel.down('#' + column).setHidden(!used);
            });
        });

        const tabPanel = Ext.getCmp('pimcore_panel_tabs');
        tabPanel.add(panel);
        tabPanel.setActiveItem(panel);

        pimcore.globalmanager.add(TAB_ID, panel);
        panel.on('destroy', () => pimcore.globalmanager.remove(TAB_ID));

        pimcore.layout.refresh();
    }

    document.addEventListener(pimcore.events.preMenuBuild, (e) => {
        const items = e.detail.menu.settings?.items;

        if (!items || !pimcore.globalmanager.get('user')?.isAllowed(PERMISSION)) {
            return;
        }

        const item = {
            text: t('neusta_website_settings_docs'),
            iconCls: 'pimcore_nav_icon_website_settings',
            itemId: 'neusta_menu_settings_website_settings_docs',
            handler: open,
        };

        // directly below the built-in "Website Settings" entry, at the end if it is not there
        const position = items.findIndex((entry) => entry.itemId === 'pimcore_menu_settings_website_settings');
        if (position === -1) {
            items.push(item);
        } else {
            items.splice(position + 1, 0, item);
        }
    });
})();
