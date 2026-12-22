/**
 * Zoznamy piesní: pridanie piesne z jej detailu na pozadí (server vracia JSON),
 * náhodný výber, vyradenie a odobratie piesne (server vracia stránku, z ktorej sa vymení obsah zoznamu).
 * Bez JavaScriptu sa formuláre odošlú bežne a server presmeruje na zoznam.
 * Vytvorené s pomocou AI (Claude).
 */

/** Odošle formulár na pozadí a vráti JSON z odpovede, pri neúspechu vyhodí chybu. */
async function postForm(form) {
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {'Accept': 'application/json'},
    });
    if (!response.ok) {
        throw new Error('Server vrátil chybu ' + response.status);
    }
    return response.json();
}

/** Formulár „Pridať do zoznamu“ na detaile piesne. */
class PlaylistAdder {
    constructor(form) {
        this.form = form;
        this.select = form.querySelector('select');
        this.status = form.querySelector('[role=status]');
        form.addEventListener('submit', (event) => this.onSubmit(event));
    }

    async onSubmit(event) {
        event.preventDefault();
        const option = this.select.selectedOptions[0];
        try {
            const data = await postForm(this.form);
            this.status.textContent = 'Pieseň je v zozname „' + data.name + '“.';
            // rovnaké označenie, aké po načítaní stránky vypíše server
            option.textContent = data.name + ' (pridaná)';
            option.disabled = true;
            this.select.value = '';
        } catch (error) {
            this.form.submit();
        }
    }
}

/** Detail zoznamu: odobratie piesne, náhodný výber a vyradenie bez načítania stránky. */
class PlaylistDetail {
    constructor(section) {
        this.section = section;
        section.addEventListener('submit', (event) => this.onSubmit(event));
    }

    async onSubmit(event) {
        const form = event.target;
        event.preventDefault();
        try {
            await this.refresh(form);
        } catch (error) {
            form.submit();
        }
    }

    /** Odošle formulár (výber, vyradenie, vrátenie, odobratie), z odpovede zoberie nový obsah zoznamu. */
    async refresh(form) {
        const data = new URLSearchParams(new FormData(form));
        const response = form.method === 'get'
            ? await fetch('?' + data)
            : await fetch(form.action, {method: 'POST', body: data});
        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fresh = doc.getElementById('playlist');
        if (!response.ok || !fresh) {
            throw new Error('Zoznam sa nepodarilo načítať');
        }
        this.section.innerHTML = fresh.innerHTML;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const adder = document.getElementById('playlist-add');
    if (adder) {
        new PlaylistAdder(adder);
    }
    const detail = document.getElementById('playlist');
    if (detail) {
        new PlaylistDetail(detail);
    }
    document.querySelectorAll('.playlist-delete').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Naozaj chceš zmazať tento zoznam? Piesne v ňom ostanú zachované.')) {
                event.preventDefault();
            }
        });
    });
});
