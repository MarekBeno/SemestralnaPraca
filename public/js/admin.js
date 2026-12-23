/**
 * Administrácia bez opätovného načítania stránky: formuláre a odkazy s potvrdením sa odošlú na pozadí
 * a z odpovede sa vymení obsah stránky. Bez JavaScriptu fungujú ako bežné formuláre a odkazy.
 * Vytvorené s pomocou AI (Claude).
 */
class AdminPanel {
    constructor(section) {
        this.section = section;
        this.lastRequest = 0;
        section.addEventListener('submit', (event) => {
            event.preventDefault();
            const form = event.target;
            this.send(form.action, {method: 'POST', body: new FormData(form)}, () => form.submit());
        });
        section.addEventListener('click', (event) => {
            const link = event.target.closest('.actions a');
            if (link) {
                event.preventDefault();
                this.send(link.href, {}, () => { window.location.href = link.href; });
            }
        });
    }

    /** Odošle požiadavku a vymení obsah, pri chybe použije bežné odoslanie. */
    async send(url, options, fallback) {
        const request = ++this.lastRequest;
        try {
            const response = await fetch(url, options);
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = doc.getElementById('admin');
            if (!response.ok || !fresh) {
                throw new Error('Neočakávaná odpoveď servera');
            }
            // pri rýchlom písaní môže staršia odpoveď prísť neskôr, vtedy sa ignoruje
            if (request !== this.lastRequest) {
                return;
            }
            this.section.innerHTML = fresh.innerHTML;
        } catch (error) {
            fallback();
        }
    }
}

/** Vyhľadávanie používateľov už počas písania (formulár je mimo vymieňaného obsahu, takže kurzor ostane v poli). */
class UserSearch {
    constructor(form, panel) {
        this.form = form;
        this.panel = panel;
        this.timer = null;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            this.search();
        });
        // čaká sa 300 ms po poslednom znaku, aby sa nevolal server po každom písmene
        form.addEventListener('input', () => {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.search(), 300);
        });
    }

    search() {
        clearTimeout(this.timer);
        this.panel.send('?' + new URLSearchParams(new FormData(this.form)), {}, () => this.form.submit());
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('admin');
    const panel = section ? new AdminPanel(section) : null;
    const search = document.getElementById('user-search');
    if (panel && search) {
        new UserSearch(search, panel);
    }
});
