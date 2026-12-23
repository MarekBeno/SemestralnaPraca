/**
 * Noty k piesňam: listovanie strán na detaile, výber súborov vo formulári a mazanie bez načítania stránky.
 * Bez JavaScriptu fungujú bežné odkazy a formuláre, server kontroluje všetko znova.
 * Vytvorené s pomocou AI (Claude).
 */

/** Listovanie nôt na detaile piesne: vymení sa iba sekcia s notami. */
class SheetViewer {
    constructor(section) {
        this.section = section;
        section.addEventListener('click', (event) => this.onClick(event));
    }

    async onClick(event) {
        const link = event.target.closest('.pager a[href]');
        if (!link) {
            return;
        }
        event.preventDefault();
        try {
            const response = await fetch(link.href);
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            this.section.innerHTML = doc.getElementById('sheets').innerHTML;
            // adresa zodpovedá zobrazenej strane, takže sa dá obnoviť alebo poslať ďalej
            history.replaceState(null, '', link.href);
        } catch (error) {
            window.location.href = link.href;
        }
    }
}

/** Pole na výber nôt: výber aj pretiahnutie myšou, kontrola typu, veľkosti a počtu, náhľady a odobratie súboru. */
class SheetPicker {
    constructor(field) {
        this.input = field.querySelector('input[type=file]');
        this.saved = field.querySelector('#sheet-saved');
        this.maxSize = Number(field.dataset.maxSize);
        this.maxFiles = Number(field.dataset.maxFiles);
        this.types = this.input.accept.split(',');
        this.files = [];

        this.list = document.createElement('ul');
        this.list.className = 'sheet-list';
        this.errors = document.createElement('p');
        this.errors.className = 'sheet-errors';
        this.errors.setAttribute('role', 'alert');
        this.input.after(this.list, this.errors);
        this.bindDrop(field);

        this.input.addEventListener('change', () => this.addFiles([...this.input.files]));
        document.querySelectorAll('form.sheet-delete').forEach((form) => {
            form.addEventListener('submit', (event) => this.deleteSaved(event, form));
        });
    }

    /** Súbory sa dajú do poľa aj pretiahnuť (HTML5 Drag and Drop), ďalej sa spracujú rovnako ako vybrané. */
    bindDrop(field) {
        const hint = document.createElement('p');
        hint.className = 'meta';
        hint.textContent = 'Súbory môžeš sem aj pretiahnuť myšou.';
        field.append(hint);

        // bez preventDefault by prehliadač pustený súbor otvoril namiesto stránky
        field.addEventListener('dragover', (event) => {
            event.preventDefault();
            field.classList.add('dragging');
        });
        field.addEventListener('dragleave', (event) => {
            // prechod nad vnorený prvok tiež vyvolá dragleave, vtedy kurzor pole ešte neopustil
            if (!field.contains(event.relatedTarget)) {
                field.classList.remove('dragging');
            }
        });
        field.addEventListener('drop', (event) => {
            event.preventDefault();
            field.classList.remove('dragging');
            this.addFiles([...event.dataTransfer.files]);
        });
    }

    /** Pridá vyhovujúce súbory k už vybraným, ostatné odmietne s vysvetlením. */
    addFiles(added) {
        const errors = [];
        const savedCount = this.saved ? this.saved.children.length : 0;
        added.forEach((file) => {
            if (!this.types.includes(file.type)) {
                errors.push('Súbor „' + file.name + '“ nie je obrázok PNG alebo JPG.');
            } else if (file.size > this.maxSize) {
                errors.push('Súbor „' + file.name + '“ je väčší ako ' + this.maxSize / 1024 / 1024 + ' MB.');
            } else if (savedCount + this.files.length >= this.maxFiles) {
                errors.push('Súbor „' + file.name + '“ sa už nezmestí, pieseň môže mať najviac ' + this.maxFiles + ' súborov.');
            } else {
                this.files.push(file);
            }
        });
        this.errors.textContent = errors.join(' ');
        this.update();
    }

    /** Zapíše vybrané súbory späť do poľa formulára a prekreslí náhľady. */
    update() {
        const transfer = new DataTransfer();
        this.files.forEach((file) => transfer.items.add(file));
        this.input.files = transfer.files;
        this.list.replaceChildren(...this.files.map((file) => this.renderFile(file)));
    }

    renderFile(file) {
        const item = document.createElement('li');
        const image = document.createElement('img');
        image.alt = '';
        image.src = URL.createObjectURL(file);
        image.addEventListener('load', () => URL.revokeObjectURL(image.src));
        const name = document.createElement('span');
        name.textContent = file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' kB)';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm';
        button.textContent = 'Odobrať';
        button.addEventListener('click', () => {
            this.files = this.files.filter((other) => other !== file);
            this.errors.textContent = '';
            this.update();
        });
        item.append(image, name, button);
        return item;
    }

    /** Zmaže už uložené noty na pozadí, takže sa nestratia rozpísané zmeny vo formulári. */
    async deleteSaved(event, form) {
        event.preventDefault();
        if (!window.confirm('Naozaj chceš zmazať tieto noty?')) {
            return;
        }
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
            // po úspechu server presmeruje späť na formulár piesne, iná adresa znamená neúspech
            if (!response.ok || new URL(response.url).searchParams.get('c') !== 'song') {
                throw new Error('Noty sa nepodarilo zmazať');
            }
            // form.id by vrátilo skryté pole s názvom id, preto getAttribute
            document.querySelector('button[form="' + form.getAttribute('id') + '"]').closest('li').remove();
            form.remove();
            this.errors.textContent = '';
        } catch (error) {
            this.errors.textContent = 'Noty sa nepodarilo zmazať, skús to znova.';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const viewer = document.getElementById('sheets');
    if (viewer) {
        new SheetViewer(viewer);
    }
    const field = document.getElementById('sheet-field');
    if (field) {
        new SheetPicker(field);
    }
});
