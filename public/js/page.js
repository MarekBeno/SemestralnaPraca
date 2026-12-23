/**
 * Spoločná funkcia pre skripty, ktoré po odoslaní formulára alebo kliknutí na odkaz vymenia iba časť stránky.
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
