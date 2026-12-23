/**
 * Knižnica piesní: dynamické filtrovanie, triedenie a postupné načítavanie cez AJAX.
 * Server (SongController::filter) vracia JSON, tu sa z neho skladajú karty piesní.
 */

/** Komunikácia so serverom. */
class SongApi {
    constructor(filterUrl) {
        this.filterUrl = filterUrl;
        this.controller = null;
    }

    /** Načíta piesne podľa filtra; staršia rozbehnutá požiadavka sa zruší. */
    async load(params) {
        if (this.controller) {
            this.controller.abort();
        }
        this.controller = new AbortController();
        const url = new URL(this.filterUrl, window.location.href);
        for (const key in params) {
            url.searchParams.set(key, params[key]);
        }

        const response = await fetch(url, {
            signal: this.controller.signal,
            headers: {'Accept': 'application/json'},
        });
        if (!response.ok) {
            throw new Error('Server vrátil chybu ' + response.status);
        }
        return response.json();
    }
}

/** Obsah ikon na kartách (rovnaké ikony sú v Song/card.view.php). */
const DOWNLOAD_ICON = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>';
const EDIT_ICON = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg>';
const DELETE_ICON = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>';

/** Vytvára DOM prvky kariet piesní (text sa vkladá cez textContent, takže je bezpečný). */
class SongCardRenderer {
    constructor(deleteUrl, csrfToken) {
        this.deleteUrl = deleteUrl;
        this.csrfToken = csrfToken;
    }

    /** Pomocná funkcia na vytvorenie prvku s triedou a textom. */
    create(tag, className, text) {
        const element = document.createElement(tag);
        if (className) {
            element.className = className;
        }
        if (text !== undefined) {
            element.textContent = text;
        }
        return element;
    }

    render(song) {
        const card = this.create('article', 'card song-card');

        const thumb = this.create('div', 'song-thumb');
        const title = this.create('h2');
        const link = this.create('a', 'card-link', song.title);
        link.href = song.detailUrl;
        title.append(link);
        thumb.append(title, this.create('p', '', song.tonality + ' • ' + song.genre));
        // štítok viditeľnosti vidí iba vlastník piesne
        if (song.canEdit) {
            thumb.append(this.create('span', 'chip', song.isPublic ? 'Verejná' : 'Súkromná'));
        }

        const body = this.create('div', 'song-body');
        const actions = this.create('div', 'card-actions');
        // ikonu na stiahnutie má iba pieseň, ku ktorej sú nahrané noty
        if (song.sheetsUrl) {
            actions.append(this.renderIconLink(song.sheetsUrl, DOWNLOAD_ICON, 'Stiahnuť noty', song));
        }
        // Upraviť vidí len vlastník piesne, Zmazať aj administrátor (server to kontroluje aj pri samotnej akcii)
        if (song.canEdit) {
            actions.append(this.renderIconLink(song.editUrl, EDIT_ICON, 'Upraviť', song));
        }
        if (song.canDelete) {
            actions.append(this.renderDeleteForm(song));
        }
        body.append(this.create('p', 'meta', 'Pridal: ' + song.author), actions);

        card.append(thumb, body);
        return card;
    }

    /** Odkaz v tvare ikony (stiahnuť noty, upraviť). */
    renderIconLink(url, icon, label, song) {
        const link = this.create('a', 'icon-btn');
        link.href = url;
        link.title = label;
        link.setAttribute('aria-label', label + ' – ' + song.title);
        link.innerHTML = icon;
        return link;
    }

    renderDeleteForm(song) {
        const form = this.create('form', 'inline-form');
        form.method = 'post';
        form.action = this.deleteUrl;
        const button = this.create('button', 'icon-btn');
        button.type = 'submit';
        button.title = 'Zmazať';
        button.setAttribute('aria-label', 'Zmazať – ' + song.title);
        button.innerHTML = DELETE_ICON;
        form.append(this.createHidden('csrfToken', this.csrfToken), this.createHidden('id', song.id), button);
        return form;
    }

    createHidden(name, value) {
        const input = this.create('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        return input;
    }
}

/** Riadi celú knižnicu: sleduje udalosti filtrov a podľa nich prekresľuje zoznam. */
class SongLibrary {
    constructor(root) {
        this.root = root;
        this.api = new SongApi(root.dataset.filterUrl);
        this.renderer = new SongCardRenderer(root.dataset.deleteUrl, root.dataset.csrf);
        this.grid = root.querySelector('#song-grid');
        this.status = root.querySelector('#song-status');
        this.empty = root.querySelector('#song-empty');
        this.more = root.querySelector('#song-more');
        this.fields = root.querySelectorAll('.filters select, .filters input');
        this.timer = null;
        this.total = Number(root.dataset.total);
        this.bindEvents();
    }

    bindEvents() {
        this.root.querySelectorAll('.filters select').forEach((select) => {
            select.addEventListener('change', () => this.reload());
        });
        // pri písaní sa čaká 300 ms po poslednom znaku, aby sa nevolal server po každom písmene
        this.root.querySelector('.filters input').addEventListener('input', () => {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.reload(), 300);
        });
        this.more.querySelector('button').addEventListener('click', () => this.loadMore());
        // zmazanie piesne: formulár „Zmazať“ na karte sa odošle na pozadí
        this.grid.addEventListener('submit', (event) => this.deleteSong(event));
    }

    /** Zmaže pieseň na serveri a odstráni jej kartu bez načítania stránky. */
    async deleteSong(event) {
        const form = event.target.closest('form');
        if (!form) {
            return;
        }
        event.preventDefault();
        if (!window.confirm('Naozaj chceš zmazať túto pieseň?')) {
            return;
        }
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
            // po úspešnom zmazaní server presmeruje na zoznam piesní; presmerovanie na prihlásenie znamená neúspech
            const target = new URL(response.url).searchParams.get('c');
            if (!response.ok || target !== 'song') {
                throw new Error('Pieseň sa nepodarilo zmazať');
            }
            form.closest('.song-card').remove();
            this.updateInfo(this.total - 1);
        } catch (error) {
            form.submit();
        }
    }

    /** Aktuálne hodnoty filtrov ako objekt {q, tonality, genre, sort}. */
    getFilters() {
        const filters = {};
        this.fields.forEach((field) => {
            filters[field.name] = field.value.trim();
        });
        return filters;
    }

    /** Zmena filtra: zoznam sa vymení za prvú stranu výsledkov. */
    async reload() {
        await this.fetchSongs(0, true);
    }

    /** Tlačidlo „Načítaj ďalšie“: pripojí ďalšiu stranu na koniec zoznamu. */
    async loadMore() {
        await this.fetchSongs(this.grid.children.length, false);
    }

    async fetchSongs(offset, replace) {
        try {
            const filters = this.getFilters();
            filters.offset = offset;
            const data = await this.api.load(filters);
            if (replace) {
                this.grid.replaceChildren();
            }
            data.items.forEach((song) => this.grid.append(this.renderer.render(song)));
            this.updateInfo(data.total);
        } catch (error) {
            // zrušená (nahradená novšou) požiadavka nie je chyba
            if (error.name !== 'AbortError') {
                this.status.textContent = 'Piesne sa nepodarilo načítať, skús to znova.';
            }
        }
    }

    /** Aktualizuje počet zobrazených piesní, prázdny stav a tlačidlo „Načítaj ďalšie“. */
    updateInfo(total) {
        this.total = total;
        const shown = this.grid.children.length;
        this.status.textContent = 'Zobrazené ' + shown + ' z ' + total;
        this.empty.hidden = total > 0;
        this.more.hidden = shown >= total;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('song-library');
    if (root) {
        new SongLibrary(root);
    }
});
