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
        if (!form) {
            return;
        }
        event.preventDefault();
        // kým sa čaká na odpoveď, ďalšie odoslanie sa ignoruje (dvojklik by uložil komentár dvakrát)
        if (this.busy) {
            return;
        }
        this.send(form.action, {method: 'POST', body: new FormData(form)}, () => form.submit());
    }

    onClick(event) {
        const link = event.target.closest('.comment-actions a');
        if (!link) {
            return;
        }
        event.preventDefault();
        if (this.busy) {
            return;
        }
        this.send(link.href, {method: 'GET'}, () => { window.location.href = link.href; });
    }

    /** Odošle požiadavku, z odpovede zoberie novú sekciu komentárov; pri chybe použije bežné odoslanie. */
    async send(url, options, fallback) {
        this.busy = true;
        try {
            const fresh = await loadPart(url, options, '#comments');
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
