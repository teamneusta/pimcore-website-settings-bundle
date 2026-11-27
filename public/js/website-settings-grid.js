/**
 * Reverts changes in the built-in "Website Settings" grid that the server did not save, e.g. an invalid value.
 * Otherwise, the grid keeps showing them and sends them again with every following change.
 */
(function () {
    // relies on the internals of the Admin UI Classic, which has no extension point for this grid
    const grid = pimcore.settings?.website?.prototype;

    if (!grid?.getRowEditor) {
        return;
    }

    const getRowEditor = grid.getRowEditor;

    grid.getRowEditor = function () {
        const result = getRowEditor.apply(this, arguments);
        const store = this.store;

        // Pimcore already shows the error, the batch is still running when the proxy reports it
        store.getProxy().on('exception', () => Ext.defer(() => store.rejectChanges(), 1));

        return result;
    };
})();
