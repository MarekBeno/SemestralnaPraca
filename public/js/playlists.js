/**
 * Zoznamy piesní: pridanie piesne z jej detailu a odobratie zo zoznamu na pozadí (server vracia JSON).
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

/** Detail zoznamu: odobratie piesne odstráni jej riadok a prepíše počet. */
class PlaylistDetail {
    constructor(section) {
        this.count = section.querySelector('#playlist-count');
        this.empty = section.querySelector('#playlist-empty');
        section.addEventListener('submit', (event) => this.onSubmit(event));
    }

    async onSubmit(event) {
        const form = event.target.closest('.playlist-remove');
        if (!form) {
            return;
        }
        event.preventDefault();
        try {
            const data = await postForm(form);
            form.closest('li').remove();
            this.count.textContent = data.count;
            this.empty.hidden = data.count > 0;
        } catch (error) {
            form.submit();
        }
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
