/**
 * Administrácia bez opätovného načítania stránky: formuláre a odkazy s potvrdením sa odošlú na pozadí
 * a z odpovede sa vymení obsah stránky. Bez JavaScriptu fungujú ako bežné formuláre a odkazy.
 * Vytvorené s pomocou AI (Claude).
 */
class AdminPanel {
    constructor(section) {
        this.section = section;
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
        try {
            const response = await fetch(url, options);
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = doc.getElementById('admin');
            if (!response.ok || !fresh) {
                throw new Error('Neočakávaná odpoveď servera');
            }
            this.section.innerHTML = fresh.innerHTML;
        } catch (error) {
            fallback();
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('admin');
    if (section) {
        new AdminPanel(section);
    }
});
