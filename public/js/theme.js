/**
 * Prepínač svetlého a tmavého režimu. Farby oboch režimov sú v CSS (funkcia light-dark), skript iba určí,
 * ktorý platí. Kým si používateľ nevyberie, platí nastavenie jeho systému. Voľba sa ukladá do localStorage.
 */
class ThemeSwitch {
    static KEY = 'theme';

    constructor() {
        this.root = document.documentElement;
        this.system = window.matchMedia('(prefers-color-scheme: dark)');
        this.apply();
        this.system.addEventListener('change', () => this.apply());
    }

    /** Nastaví na stránke uloženú voľbu, a ak žiadna nie je, režim systému. */
    apply() {
        let theme = localStorage.getItem(ThemeSwitch.KEY);
        if (theme === null) {
            theme = this.system.matches ? 'dark' : 'light';
        }
        this.root.dataset.theme = theme;
        this.updateButton();
    }

    isDark() {
        return this.root.dataset.theme === 'dark';
    }

    /** Pripojí tlačidlo v hlavičke (bez JavaScriptu by nefungovalo, preto je dovtedy skryté). */
    connect(button) {
        this.button = button;
        button.hidden = false;
        button.addEventListener('click', () => this.toggle());
        this.updateButton();
    }

    toggle() {
        localStorage.setItem(ThemeSwitch.KEY, this.isDark() ? 'light' : 'dark');
        this.apply();
    }

    /** Popis tlačidla podľa režimu (ikonu mesiaca a slnka prepína CSS). */
    updateButton() {
        if (!this.button) {
            return;
        }
        const label = this.isDark() ? 'Zapnúť svetlý režim' : 'Zapnúť tmavý režim';
        this.button.setAttribute('aria-label', label);
        this.button.title = label;
    }
}

// skript sa načíta v hlavičke stránky, aby sa režim nastavil ešte pred vykreslením a stránka neblikla
const themeSwitch = new ThemeSwitch();
document.addEventListener('DOMContentLoaded', () => {
    themeSwitch.connect(document.getElementById('theme-toggle'));
});
