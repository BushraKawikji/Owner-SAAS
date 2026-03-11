import { Offcanvas, Dropdown } from 'bootstrap';
window.bootstrap = { Offcanvas, Dropdown };

window.axios = {
    defaults: { headers: { common: { 'X-Requested-With': 'XMLHttpRequest' } } },
    _lazy: null,
    async _load() {
        if (!this._lazy) {
            const mod = await import('axios');
            this._lazy = mod.default;
            this._lazy.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        }
        return this._lazy;
    },
    get(...a) { return this._load().then(ax => ax.get(...a)); },
    post(...a) { return this._load().then(ax => ax.post(...a)); },
    put(...a) { return this._load().then(ax => ax.put(...a)); },
    delete(...a) { return this._load().then(ax => ax.delete(...a)); },
    patch(...a) { return this._load().then(ax => ax.patch(...a)); },
};
