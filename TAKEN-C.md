# Takenlijst persoon C

Persoon C: admin – klanten, live oproepen, dashboard (0.4, 0.6, 1.7, 2.3, 2.4, 3.3, 3.2, 4.2, 4.4).
Figma-schermen van C (pagina "Pechpunt v2", "Admin / centrale"): D2.1–D2.4, D3.1, D5.1.
AJAX-features: klanten zoeken (T3), live oproepen verversen (T4), pechverhelper uitsturen (T5).
Werkwijze per taak: issue → branch `feat/<nr>-<naam>` → PR met `closes #<nr>`.

Status: `open`, `bezig`, `klaar`.

## Overzicht

| Taak | Issue | Omschrijving | Figma | Gepland | Status |
|---|---|---|---|---|---|
| T0 | – | `TAKEN-C.md` aanmaken | – | zo 20/12 16.14 | klaar |
| T1 | 0.4 ([#23](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/23)) | CSS-basis admin uit Figma (`css/admin.css`: sidebar, tegels, tabellen, filterpillen, zijpaneel, badges) | algemeen D2.x | zo 20/12 16.14 | klaar |
| T2 | 0.6 ([#25](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/25)) | Header/nav per rol: sidebar voor admin, topbar voor klant/pechverhelper | algemeen D2.x | zo 20/12 23.26 | klaar |
| T3 | 1.7 ([#34](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/34)) | Klantenlijst + zoeken (AJAX) | D3.1 `37-1545` | ma 21/12 17.41 | klaar |
| T4 | 2.3 ([#36](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/36)) | Live oproepen (AJAX, ververst elke 10 s) | D2.2 `35-1340` | wo 23/12 16.08 | klaar |
| T5 | 2.4 ([#38](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/38)) | Pechverhelper uitsturen (AJAX, zijpaneel) | D2.3 `35-1598` | wo 23/12 22.37 | klaar |
| T6 | 3.3 ([#40](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/40)) | Alle oproepen + filters, zoeken, paginering | D2.4 `35-1949` | za 26/12 19.52 | klaar |
| T7 | 3.2 ([#42](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/42)) | Dashboard winstgevendheid | D2.1 `34-1410` | zo 27/12 16.33 | klaar |
| T8 | 4.2 ([#44](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/44)) | Responsive admin-schermen (375 px en 1440 px) | alle | zo 27/12 23.11 | klaar |
| T9 | 4.4 ([#46](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/46)) | Financiën (extra) | D5.1 `39-1807` | di 29/12 21.04 | klaar |
| – | – | Reserve: alles afwerken + eindverslag | – | wo 30/12 17.26 | open |

## T0 – Takenlijst

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| TAKEN-C.md aanmaken via branch `docs/taken-persoon-c` | 20/12 16.16 | dit bestand | klaar |

## T1 – 0.4 CSS-basis admin uit Figma

Issue [#23](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/23), PR [#24](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/24), branch `feat/23-css-basis-admin`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, op het projectbord | 20/12 16.17 | issue #23; label `taak` aangemaakt; issue en PR #22 op het bord | klaar |
| Figma D2.2, D2.3, D2.4 bekeken (alleen bekijken) | 20/12 16.18 | maten en kleuren overgenomen; kleuren/fonts uit `base.css` | klaar |
| `css/admin.css`: sidebar-layout, paginakop + zoekveld, Live-pil, tegels (ook donkerblauw), filterpillen, tabellen, kost-labels, oproepen-blokjes, paginering, zijpaneel, oproepkaarten, extra badges en meldingen | 20/12 16.19 | eigen bestand, `base.css` niet aangepast | klaar |
| Voorbeeldpagina `admin/stijlgids.php` (alleen admin, vaste voorbeeldwaarden, geen database) | 20/12 16.19 | `header.php` niet aangepast: admin.css wordt in de pagina zelf geladen tot T2 | klaar |
| Testen: 1440 px, 1024 px, 375 px, zijpaneel open/dicht (knop, ×, Escape), rolcheck, console | 20/12 16.20 | zie PR | klaar |
| TAKEN-C.md bijwerken, commit, PR, merge | 20/12 16.20 | PR met `closes #23` | klaar |

## T2 – 0.6 Header/nav per rol (admin-sidebar)

Issue [#25](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/25), PR [#26](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/26), branch `feat/25-header-nav-per-rol`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord | 20/12 23.27 | issue #25 | klaar |
| `classes/AdminStats.php`: tellers sidebar (wachtende oproepen, actieve oproepen, beschikbare pechverhelpers) | 20/12 23.28 | eigen klasse, alleen SELECT | klaar |
| `includes/header.php` (gedeeld): admin krijgt `<body class="admin">` + sidebar + `<main class="admin-main">` en laadt `admin.css`; klant/pechverhelper behouden de topbar; `footer.php` ongewijzigd | 20/12 23.28 | actieve link + `aria-current`; links naar nog niet bestaande pagina's = `#` + `aria-disabled`, worden vanzelf actief zodra het bestand bestaat; Klanten wijst tijdelijk naar `klant-toevoegen.php` | klaar |
| `admin/stijlgids.php` gebruikt de sidebar uit de header | 20/12 23.28 | dubbele sidebar weg | klaar |
| Testen: php -l, admin (dashboard, klant toevoegen, klant, stijlgids + zijpaneel) op 1024 px en 375 px, tellers met en zonder oproepen, klant en pechverhelper (topbar), klant → admin-pagina wordt doorgestuurd, console | 20/12 23.29 | zie PR | klaar |
| TAKEN-C.md bijwerken, commit, PR, merge | 20/12 23.30 | PR met `closes #25` | klaar |

## T3 – 1.7 Klantenlijst + zoeken (AJAX)

Issue [#34](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/34), PR [#35](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/35), branch `feat/34-klantenlijst`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D3.1 bekeken | 21/12 17.43 | issue #34 | klaar |
| `classes/CustomerAdmin.php`: tegels, tellers per abonnementsstatus, zoeken, paginering (20 per pagina) | 21/12 17.44 | eigen klasse, alleen SELECT; een actief abonnement met voorbije einddatum telt als verlopen | klaar |
| `admin/klanten.php` + `includes/klanten-tabel.php` + `css/klanten.css` | 21/12 17.44 | werkt ook zonder JavaScript | klaar |
| `ajax/search-customers.php` (GET, JSON) + `js/klanten.js` | 21/12 17.44 | zoeken op naam, e-mail, klantnummer en nummerplaat zonder herladen | klaar |
| Testen: php -l, zoeken, filters, paginering, rolcheck, foutmeldingen, 375/1024/1440 px, console | 21/12 17.46 | te brede pagina op gsm gevonden en hersteld; zie PR | klaar |
| Niet gemaakt: "Exporteer CSV" en "Filters" uit Figma | 21/12 17.47 | valt buiten 1.7; de filterpillen dekken de statusfilter | – |

## T4 – 2.3 Live oproepen (AJAX, ververst elke 10 s)

Issue [#36](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/36), PR [#37](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/37), branch `feat/36-live-oproepen`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D2.2 bekeken | 23/12 16.09 | issue #36 | klaar |
| `classes/CallAdmin.php`: open oproepen met wachttijd en hoeveelste oproep, gemiddelde wachttijd vandaag | 23/12 16.13 | eigen klasse, alleen SELECT | klaar |
| `admin/oproepen.php` + `includes/oproepen-live.php` + `css/oproepen.css` | 23/12 16.13 | tegels, Inkomend (langst wachtende eerst) met uitklapbare details, Lopend | klaar |
| `ajax/live-calls.php` (GET, JSON) + `js/oproepen.js` | 23/12 16.13 | ververst elke 10 s, ook de tellers in de sidebar; open details blijven open | klaar |
| `css/admin.css`: kleur van badges in lijsten hersteld | 23/12 16.13 | "Onderweg" was onleesbaar (grijs op donkerblauw) | klaar |
| Testen: php -l, live verversen, server uit en weer aan, lege toestand, verlopen sessie, rolcheck, methodes, 375/1024/1440 px, console | 23/12 16.13 | zie PR | klaar |
| Niet gemaakt: knop "Pechverhelper uitsturen" (T5), zoekveld (T6), "Oproep manueel invoeren" en ETA | 23/12 16.13 | manueel invoeren valt buiten 2.3; ETA staat niet in de database | – |

## T5 – 2.4 Pechverhelper uitsturen (AJAX, zijpaneel)

Issue [#38](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/38), PR [#39](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/39), branch `feat/38-pechverhelper-uitsturen`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D2.3 bekeken | 23/12 22.42 | issue #38 | klaar |
| `classes/CallAdmin.php`: oproep zoeken, beschikbare pechverhelpers, uitsturen | 23/12 22.42 | voorwaarden in de UPDATE zelf, zodat een oproep maar één keer uitgestuurd kan worden | klaar |
| `ajax/assign-panel.php` (GET) + `ajax/assign-helper.php` (POST, CSRF) + `includes/uitsturen-paneel.php` | 23/12 22.42 | JSON, enkel voor admin | klaar |
| Zijpaneel op `admin/oproepen.php`, `js/oproepen.js`, `css/oproepen.css` | 23/12 22.42 | minst bezette pechverhelper eerst; na het uitsturen ververst het live scherm meteen | klaar |
| Testen: php -l, uitsturen, sluiten, gewijzigde situatie, gelijktijdig uitsturen, niemand beschikbaar, geen verbinding, rolcheck, methodes, CSRF, 375/1024/1440 px, console | 23/12 22.44 | fout bij snel sluiten en heropenen gevonden en hersteld; zie PR | klaar |
| Niet gemaakt: afstand en ETA uit Figma ("Dichtstbij eerst") | 23/12 22.44 | staan niet in de database; stad en aantal oproepen getoond | – |

## T6 – 3.3 Alle oproepen + filters

Issue [#40](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/40), PR [#41](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/41), branch `feat/40-alle-oproepen`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D2.4 bekeken | 26/12 19.53 | issue #40 | klaar |
| `classes/CallAdmin.php`: zoeken, tellers per filter, maanden, 20 per pagina | 26/12 19.55 | alleen SELECT; de query van het live scherm wordt gedeeld (`BASE_SQL`) | klaar |
| `admin/alle-oproepen.php` + `css/alle-oproepen.css`, knop "Alle oproepen" op `admin/oproepen.php` | 26/12 19.55 | gewoon GET-formulier, werkt zonder JavaScript | klaar |
| Testen: php -l, filters, maandgrenzen, zoeken, paginering, foute invoer, rolcheck, live scherm en uitsturen opnieuw, lege database, 375/1024/1440 px, console | 26/12 19.57 | met 4000 oproepen duurde de pagina 7 s; hersteld naar minder dan 0,1 s; zie PR | klaar |
| Niet gemaakt: "Exporteer CSV" | 26/12 19.57 | valt buiten 3.3; de knop "Filters" uit Figma is hier "Filteren" | – |

## T7 – 3.2 Dashboard winstgevendheid

Issue [#42](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/42), PR [#43](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/43), branch `feat/42-dashboard-winstgevendheid`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D2.1 bekeken | 27/12 16.35 | issue #42 | klaar |
| `classes/ProfitStats.php`: omzet, kosten en winst per maand en per jaar | 27/12 16.38 | eigen klasse, alleen SELECT; omzet uit `invoices` excl. btw, € 100 kost per afgesloten oproep | klaar |
| `admin/index.php` + `css/dashboard.css`: tegels, grafiek, winstgevendheid, break-even, live oproepen, jaarkiezer | 27/12 16.38 | grafiek in HTML/CSS, met de cijfers ook als tabel | klaar |
| `classes/CallAdmin.php`: kost klant en statusbadge gedeeld met `admin/alle-oproepen.php` | 27/12 16.38 | code ongewijzigd verplaatst | klaar |
| Testen: php -l, bedragen, jaargrens, verlies, jaar zonder omzet, foute jaren, rolcheck, 375/1024/1440 px, console | 27/12 16.38 | zie PR | klaar |
| Aandachtspunt: een abonnement activeren maakt geen factuur aan | 27/12 16.38 | die omzet telt niet mee; het dashboard meldt hoeveel abonnementen geen factuur hebben | te bespreken met B |
| Niet gemaakt: groei t.o.v. vorig jaar, bel-icoon en knop "Rapport" | 27/12 16.38 | oude abonnementsstatussen worden niet bijgehouden; de rest valt buiten 3.2 | – |

## T8 – 4.2 Responsive admin-schermen

Issue [#44](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/44), PR [#45](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/45), branch `feat/44-responsive-admin`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord | 27/12 23.13 | issue #44 | klaar |
| `css/admin.css`: sidebar wordt tot 800 px een bovenbalk, tegels per twee, grotere knoppen en velden | 27/12 23.16 | alleen CSS: `includes/header.php` is niet aangepast; het blok "LIVE" is op gsm verborgen, de tellers staan bij de links | klaar |
| Tabellen als kaarten tot 640 px (`table-cards` + `data-label`): dashboard, alle oproepen, klanten | 27/12 23.16 | tussen 640 en 800 px schuift de tabel in haar eigen kader | klaar |
| Testen: 320 tot 1440 px, zoeken, filteren, verversen, uitsturen, rolcheck, console | 27/12 23.16 | te brede klantpagina en afgesneden e-mailadressen gevonden en hersteld; desktop ongewijzigd; zie PR | klaar |
| Niet getest: een echte gsm | 27/12 23.16 | alleen gsm-formaat in de browser | – |

## T9 – 4.4 Financiën (extra)

Issue [#46](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/46), PR [#47](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/47), branch `feat/46-financien`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch, issue op het projectbord, Figma D5.1 bekeken | 29/12 21.07 | issue #46 | klaar |
| `classes/InvoiceAdmin.php`: openstaand bedrag, tellers per filter, zoeken, 20 per pagina | 29/12 21.08 | eigen klasse, alleen SELECT; vervallen = nog open en de vervaldatum is voorbij | klaar |
| `admin/financien.php` + `css/financien.css`: tegels, facturen, omzet per bron, jaarkiezer | 29/12 21.08 | omzet en kosten uit `ProfitStats`, dus gelijk aan het dashboard; de link in de sidebar werd vanzelf actief | klaar |
| Testen: php -l, bedragen, vervaldag, filters, zoeken, paginering, verlies, jaar zonder facturen, foute invoer, rolcheck, 375/1024/1440 px, console | 29/12 21.08 | dubbele marge op gsm gevonden en hersteld; zie PR | klaar |
| Niet gemaakt: "Exporteer CSV", "Rapport", document-icoon en "(4e)" bij een extra oproep | 29/12 21.08 | valt buiten 4.4; er is geen factuurdocument om te openen | – |
