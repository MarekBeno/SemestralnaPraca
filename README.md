# MusicList

Marek Beňo

5ZYI34

## Stručný opis projektu
MusicList je webová aplikácia pre hudobníkov, ktorí chcú prehľadne spravovať svoje notové zápisy a zoznamy piesní a zároveň objavovať noty, ktoré zdieľajú iní používatelia. Aplikácia rieši bežný problém pri hraní v kapele: rýchlo vybrať pieseň určitého typu (napr. valčík), ktorá sa ešte nehrala. Používateľ si piesne eviduje s tóninou a žánrom, priraďuje k nim notové zápisy vo forme obrázkov a zoraďuje ich do vlastných zoznamov.

Súčasťou aplikácie je aj komunitná časť. Používatelia môžu svoje piesne a zoznamy zverejniť, ostatní si ich môžu prezerať, sťahovať noty a komentovať ich. Aplikácia je určená hudobníkom, kapelám a hudobným skupinám.

## Spustenie a testovacie účty

V priečinku `docker/` spusti `docker compose up -d`. Aplikácia beží na http://localhost/, Adminer na http://localhost:8081/. Pri prvom spustení sa automaticky importujú ukážkové dáta vrátane týchto účtov:

| Používateľské meno | Heslo | Rola |
|---|---|---|
| admin | heslo123 | admin |
| marek | heslo123 | používateľ |
| eva | heslo123 | používateľ |
| jan | heslo123 | používateľ |
| tester | heslo123 | používateľ |

Návštevník účet nepotrebuje. Ak databáza už existovala pred zmenou SQL súborov, treba ju vytvoriť nanovo: `docker compose down -v` a `docker compose up -d` (zmaže uložené dáta).

## Role v projekte
Návštevník - môže prezerať verejné piesne a verejné zoznamy, filtrovať a vyhľadávať v nich a sťahovať verejne dostupné noty. Nemôže vytvárať obsah ani komentovať. Môže sa zaregistrovať alebo prihlásiť.

Registrovaný používateľ - má všetky oprávnenia návštevníka. Navyše môže pridávať, upravovať a mazať vlastné piesne a zoznamy, nahrávať k nim noty, nastavovať ich viditeľnosť (verejné/súkromné) a komentovať verejné piesne. Upravovať a mazať môže len vlastný obsah a vlastné komentáre.

Admin - má prístup ku všetkým funkciám používateľa. Navyše spravuje používateľské účty a môže odstraňovať nevhodný obsah (piesne, komentáre, súbory) ľubovoľného používateľa.

## Prípady použitia podľa rolí
Návštevník:

zobrazí zoznam verejných piesní

vyhľadá pieseň podľa názvu a vyfiltruje piesne podľa tóniny a žánru

otvorí detail piesne

stiahne verejne dostupné noty

zaregistruje sa a prihlási


Registrovaný používateľ:

vytvorí novú pieseň (názov, tónina, žáner, viditeľnosť) a nahrá k nej noty

upraví alebo vymaže vlastnú pieseň a spravuje jej súbory s notami

vytvorí, upraví a vymaže zoznam piesní a nastaví ho ako verejný alebo súkromný

pridá pieseň do svojho zoznamu a odoberie ju z neho

pridá komentár k verejnej piesni, upraví alebo vymaže svoj komentár

náhodne vyberie pieseň zo zoznamu podľa žánru a tóniny a dočasne ju vyradí

zmení poradie piesní v zozname a stiahne zoznam ako CSV

zobrazí si profil a zmení si heslo

zobrazí si zoznam svojich piesní a zoznamov


Administrátor:

zobrazí zoznam používateľov a vyhľadá ich podľa mena

odstráni nevhodnú pieseň, súbor, zoznam alebo komentár

pridáva, premenúva a maže žánre (používaný žáner sa zmazať nedá)

blokovanie a odstraňovanie používateľov

## Entity

users - registrovaný používateľ. Atribúty: id, username, passwordHash, role, isBlocked.

genres - žáner na kategorizáciu a filtrovanie piesní. Atribúty: id, name.

songs - pieseň. Atribúty: id, title, tonality, genreId (FK), userId (FK), isPublic.

comments - komentár k piesni. Atribúty: id, songId (FK), userId (FK), text, createdAt.

sheets - nahraný súbor s notami. Atribúty: id, songId (FK), name, storedName, type.

playlists - zoznam piesní používateľa. Atribúty: id, name, isPublic, userId (FK).

playlist_songs - asociačná tabuľka, rozklad vzťahu M:N medzi zoznamami a piesňami. Atribúty: id, playlistId (FK), songId (FK), addedAt, isExcluded (pieseň je dočasne vyradená z náhodného výberu), position (poradie v zozname).


## Vzťahy medzi entitami

users - songs: 1:N - používateľ môže pridať viac piesní, každá pieseň má jedného autora.

users - playlists: 1:N - používateľ môže vytvoriť viac zoznamov, každý zoznam patrí jednému používateľovi.

users - comments: 1:N - používateľ môže napísať viac komentárov, každý komentár má jedného autora.

genres - songs: 1:N - jeden žáner môže mať viac piesní, pieseň má práve jeden žáner.

songs - comments: 1:N - pieseň môže mať viac komentárov, každý komentár patrí jednej piesni.

songs - sheets: 1:N - pieseň môže mať viac súborov s notami (najviac 5).

songs - playlists: M:N - pieseň môže byť vo viacerých zoznamoch a zoznam môže obsahovať viac piesní. Vzťah je realizovaný asociačnou tabuľkou playlist_songs.


## Hlavné stránky aplikácie

Domov - krátky opis aplikácie, najnovšie verejné piesne a zoznamy.

Piesne - karty piesní, vyhľadávanie, filtre, triedenie a postupné načítavanie.

Moje piesne - verejné aj súkromné piesne prihláseného používateľa.

Detail piesne - zobrazenie nôt, údaje o piesni (autor, tónina, žáner), stiahnutie nôt, pridanie do zoznamu, komentáre.

Formulár piesne (pridať/upraviť) - údaje o piesni, viditeľnosť a nahrávanie/správa súborov s notami, validácia na klientovi aj serveri.

Zoznamy - vlastné zoznamy a verejné zoznamy ostatných používateľov.

Detail zoznamu - piesne v zozname, ich poradie a odoberanie, náhodný výber, dočasné vyradenie a export do CSV.

Formulár zoznamu (pridať/upraviť) - názov a nastavenie verejný/súkromný.

Prihlásenie a registrácia - formuláre pre autentifikáciu a vytvorenie účtu.

Profil - údaje o účte a zmena hesla.

Administrácia - správa používateľov (blokovanie, odstránenie), najnovšie komentáre a správa žánrov (prístupné len pre admina).


## Rozdelenie funkcionality

Hotové funkcie:


registrácia, prihlásenie a odhlásenie. heslá ukladané ako hash

tri role (návštevník, používateľ, admin) a autorizácia prístupu k stránkam a akciám

CRUD nad piesňami a zoznamami piesní

nahrávanie notových súborov (PNG/JPG) s kontrolou typu a veľkosti, ich zobrazenie, sťahovanie a mazanie

zoznamy piesní s nastavením verejný/súkromný a pridávaním/odoberaním piesní (vzťah M:N)

komentovanie verejných piesní (pridanie, úprava a mazanie vlastných komentárov) cez AJAX

vyhľadávanie a filtrovanie piesní podľa názvu, tóniny a žánru cez AJAX

admin: blokovanie/odstraňovanie používateľov, odstraňovanie nevhodného obsahu a správa žánrov

validácia všetkých vstupov (typ aj platná hodnota) na strane klienta aj servera

ochrana proti SQL injection, XSS a CSRF, ochrana prístupu k súborom a chránených akcií

responzívny dizajn (mobil aj desktop)

svetlý a tmavý režim s prepínačom, predvolene podľa nastavenia systému

nahrávanie nôt pretiahnutím myšou do formulára

zmena poradia piesní v zozname (pretiahnutím alebo šípkami)

export zoznamu piesní do CSV

profil používateľa so zmenou hesla

spustenie v prostredí Docker s automatickým importom ukážkových dát

náhodný výber piesne podľa zvolených kritérií (žáner, tónina) a jej dočasné vyradenie zo zoznamu


Možné rozšírenia (zatiaľ nie sú implementované):


hodnotenie piesní hviezdičkami (nová entita Hodnotenie) s priemerným hodnotením

obľúbené piesne (označenie na karte piesne)

zdieľanie piesne alebo zoznamu odkazom

zobrazenie nôt v prekrývacom okne priamo z domovskej stránky

podpora PDF súborov s notami

obnova zabudnutého hesla

export zoznamu piesní do PDF
