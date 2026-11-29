/**
 * Komentáre na detaile piesne bez opätovného načítania stránky.
 * Formuláre (pridať, uložiť, zmazať) a odkazy (upraviť, zmazať, zrušiť) sa odošlú na pozadí
 * a vymení sa iba sekcia komentárov, takže sa stránka neposúva. Bez JavaScriptu fungujú ako doteraz.
 */
class CommentSection {
    constructor(section) {
        this.section = section;
        this.busy = false;
        section.addEventListener('submit', (event) => this.onSubmit(event));
        section.addEventListener('click', (event) => this.onClick(event));
    }

    onSubmit(event) {
        const form = event.target.closest('form');
        if (!form || this.busy) {
            return;
        }
        event.preventDefault();
        this.send(form.action, {method: 'POST', body: new FormData(form)}, () => form.submit());
    }

    onClick(event) {
        const link = event.target.closest('.comment-actions a');
        if (!link || this.busy) {
            return;
        }
        event.preventDefault();
        this.send(link.href, {method: 'GET'}, () => { window.location.href = link.href; });
    }

    /** Odošle požiadavku, z odpovede zoberie novú sekciu komentárov; pri chybe použije bežné odoslanie. */
    async send(url, options, fallback) {
        this.busy = true;
        try {
            const response = await fetch(url, options);
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = doc.getElementById('comments');
            if (!response.ok || !fresh) {
                fallback();
                return;
            }
            this.section.innerHTML = fresh.innerHTML;
            this.focusFirstField();
        } catch (error) {
            fallback();
        } finally {
            this.busy = false;
        }
    }

    /** Pri úprave komentára presunie kurzor do textového poľa. */
    focusFirstField() {
        const field = this.section.querySelector('.comment.editing textarea');
        if (field) {
            field.focus();
            field.setSelectionRange(field.value.length, field.value.length);
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const section = document.getElementById('comments');
    if (section) {
        new CommentSection(section);
    }
});
