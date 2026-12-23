/**
 * Spoločné funkcie pre ostatné skripty: výmena časti stránky a ochrana proti dvojitému odoslaniu formulára.
 */

/** Odošle požiadavku na pozadí a z vrátenej stránky vyberie jeden prvok podľa selektora. */
async function loadPart(url, options, selector) {
    const response = await fetch(url, options);
    if (!response.ok) {
        throw new Error('Server vrátil chybu ' + response.status);
    }
    const html = await response.text();
    // z textu odpovede sa vytvorí HTML dokument, v ktorom sa dá hľadať rovnako ako v stránke
    const page = new DOMParser().parseFromString(html, 'text/html');
    const part = page.querySelector(selector);
    if (part === null) {
        throw new Error('Odpoveď neobsahuje ' + selector);
    }
    return part;
}

/** Označí formulár ako odosielaný. Vráti false, ak sa už odosiela, teda pri dvojkliku. */
function startSending(form) {
    if (form.dataset.sending) {
        return false;
    }
    form.dataset.sending = '1';
    return true;
}

// bežné formuláre (napr. pieseň a zoznam) by pri dvojkliku vytvorili dva rovnaké záznamy
document.addEventListener('submit', (event) => {
    // formulár, ktorý odosiela skript na pozadí, si dvojklik stráži sám
    if (event.defaultPrevented) {
        return;
    }
    const form = event.target;
    if (!startSending(form)) {
        event.preventDefault();
        return;
    }
    // ak sa stránka do 5 sekúnd nezmenila (napr. používateľ odosielanie zastavil), dá sa odoslať znova
    setTimeout(() => { delete form.dataset.sending; }, 5000);
});
