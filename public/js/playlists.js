/**
 * Zoznamy piesní: pridanie piesne z jej detailu na pozadí (server vracia JSON),
 * náhodný výber, zmena poradia, vyradenie a odobratie piesne (server vracia stránku, z ktorej sa vymení obsah zoznamu).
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

/** Detail zoznamu: odobratie piesne, náhodný výber, vyradenie a zmena poradia bez načítania stránky. */
class PlaylistDetail {
    constructor(section) {
        this.section = section;
        section.addEventListener('submit', (event) => {
            event.preventDefault();
            this.submit(event.target);
        });
        // presúvanie piesní myšou (HTML5 Drag and Drop)
        this.dragged = null;
        section.addEventListener('dragstart', (event) => this.onDragStart(event));
        section.addEventListener('dragover', (event) => this.onDragOver(event));
        section.addEventListener('drop', (event) => event.preventDefault());
        section.addEventListener('dragend', (event) => this.onDragEnd(event));
    }

    onDragStart(event) {
        // ťahať sa dá aj označený text, ktorý nie je prvok stránky
        if (!(event.target instanceof Element)) {
            return;
        }
        this.dragged = event.target.closest('.playlist-songs li[draggable]');
        if (this.dragged) {
            this.startItems = [...this.dragged.parentElement.children];
            event.dataTransfer.effectAllowed = 'move';
            this.dragged.classList.add('dragging');
        }
    }

    /** Počas ťahania sa riadok presúva pred alebo za pieseň pod kurzorom. */
    onDragOver(event) {
        const target = event.target.closest('.playlist-songs li, .playlist-songs');
        if (!this.dragged || !target) {
            return;
        }
        event.preventDefault();
        if (target.matches('li') && target !== this.dragged) {
            const box = target.getBoundingClientRect();
            const isBelow = event.clientY > box.top + box.height / 2;
            if (isBelow) {
                target.after(this.dragged);
            } else {
                target.before(this.dragged);
            }
        }
    }

    /** Po pustení sa nové miesto uloží, pri zrušení (Esc alebo pustenie mimo zoznamu) sa vráti pôvodné poradie. */
    onDragEnd(event) {
        const item = this.dragged;
        this.dragged = null;
        if (!item) {
            return;
        }
        item.classList.remove('dragging');
        const list = item.parentElement;
        if (event.dataTransfer.dropEffect === 'none') {
            list.replaceChildren(...this.startItems);
            return;
        }
        const index = [...list.children].indexOf(item);
        if (index !== this.startItems.indexOf(item)) {
            // použije sa formulár šípky, len s iným cieľovým miestom
            const form = item.querySelector('.playlist-move');
            form.elements.index.value = index;
            this.submit(form);
        }
    }

    async submit(form) {
        try {
            await this.refresh(form);
        } catch (error) {
            form.submit();
        }
    }

    /** Odošle formulár (výber, zmena poradia, vyradenie, vrátenie, odobratie), z odpovede zoberie nový obsah zoznamu. */
    async refresh(form) {
        const data = new URLSearchParams(new FormData(form));
        let url = form.action;
        let options = {method: 'POST', body: data};
        if (form.method === 'get') {
            url = '?' + data;
            options = {};
        }
        const fresh = await loadPart(url, options, '#playlist');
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
