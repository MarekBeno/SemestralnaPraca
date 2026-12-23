/**
 * Prihlásenie a registrácia bez opätovného načítania stránky.
 * Formulár sa odošle na pozadí. Pri chybe sa zmení len chybová hláška nad formulárom, takže ostanú
 * zachované všetky vyplnené údaje vrátane hesiel. Pri úspechu sa používateľ presmeruje na novú stránku.
 */
class AuthForm {
    constructor(panel) {
        this.panel = panel;
        this.form = panel.querySelector('form');
        this.button = this.form.querySelector('button[type=submit]');
        this.form.addEventListener('submit', (event) => this.onSubmit(event));
        // druhé heslo má iba registrácia
        if (this.form.elements.password2) {
            this.form.addEventListener('input', () => this.checkPasswords());
        }
    }

    /** Pri rozdielnych heslách prehliadač formulár neodošle a zobrazí túto hlášku (server zhodu kontroluje tiež). */
    checkPasswords() {
        const {password, password2} = this.form.elements;
        password2.setCustomValidity(password.value === password2.value ? '' : 'Heslá sa nezhodujú.');
    }

    async onSubmit(event) {
        event.preventDefault();
        this.button.disabled = true;
        try {
            const response = await fetch(this.form.action, {method: 'POST', body: new URLSearchParams(new FormData(this.form))});
            if (!response.ok) {
                throw new Error('Server vrátil chybu ' + response.status);
            }
            // úspech: server presmeroval mimo prihlasovacích stránok (kontrolér už nie je auth)
            if (new URL(response.url).searchParams.get('c') !== 'auth') {
                window.location.href = response.url;
                return;
            }
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            this.showAlert(doc.querySelector('.form-panel .alert'));
        } catch (error) {
            this.form.submit();
        } finally {
            this.button.disabled = false;
        }
    }

    /** Nahradí chybovú hlášku nad formulárom (alebo ju odstráni, ak už žiadna nie je). */
    showAlert(fresh) {
        const current = this.panel.querySelector('.alert');
        if (current) {
            current.remove();
        }
        if (fresh) {
            this.form.before(document.importNode(fresh, true));
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('.form-panel');
    if (panel) {
        new AuthForm(panel);
    }
});
