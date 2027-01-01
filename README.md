# Pechpunt – pechverhelping van oproep tot dossier

Schoolproject (XD – Pechverhelping). Klanten met een jaarabonnement roepen een pechverhelper op; de centrale stuurt iemand uit; de pechverhelper sluit het dossier af; het bedrijf volgt klanten, team en winstgevendheid op.

- **Live:** _(url invullen)_
- **Projectbord:** https://github.com/users/r1075032/projects/2
- **Design (Figma):** https://www.figma.com/design/VjLsRHJeA6N5aI2RFigrjH/back-end-project

## Team
| Naam | Domein |
|---|---|
| A | Basis, inloggen & accounts |
| B | Klant: pech melden + regels |
| C | Admin: klanten, live oproepen, dashboard |
| D | Pechverhelper-app |

## Lokaal starten
1. Clone de repo in de webroot van MAMP (`/Applications/MAMP/htdocs`) of XAMPP (`htdocs`).
2. Start MAMP/XAMPP en open phpMyAdmin.
3. Tab **Importeren**: eerst `sql/schema.sql` (maakt de database `pechpunt` en alle tabellen), daarna `sql/seed.sql` (test-accounts).
4. Kopieer `config.example.php` naar `config.php`. MAMP: laat alles staan. XAMPP: poort `3306`, wachtwoord leeg.
5. Surf naar `http://localhost:8888/pechpunt` (MAMP) of `http://localhost/pechpunt` (XAMPP).

## Test-accounts
| Rol | E-mail | Wachtwoord |
|---|---|---|
| Admin | admin@admin.com | Admin |
| Klant | user@user.com | User |
| Pechverhelper | pechverhelper@pechpunt.be | Pechverhelper |

## Wat er al werkt (sprint 0)
- Inloggen met keuze Klant / Werknemer, doorsturen per rol, uitloggen
- Klant zonder actief abonnement kan niet inloggen (melding)
- Elke pagina is beveiligd per rol (`requireRole('admin')`)
- Klassen `Db` (PDO), `User` (getters/setters, password_hash), `Subscription`
- Beveiliging: prepared statements, `e()` tegen XSS, CSRF-token op het loginformulier

## Klant: pech melden + regels (persoon B)
- **Home** (`klant/index.php`): lopende oproep met status en foto, teller "x van 3 gebruikt", voertuigen en link naar de facturen
- **Pech melden** (`klant/pech-melden.php`): in 3 stappen, met optionele foto (JPG, PNG of WebP, max. 8 MB); versturen gaat via AJAX (`ajax/create-call.php`)
- **Extra oproep**: vanaf de 4e oproep vraagt een pop-up akkoord voor € 80; oproep en factuur worden samen opgeslagen
- **Voertuigen** (`klant/voertuig-toevoegen.php`, `klant/voertuig-wijzigen.php`): toevoegen, wijzigen en verwijderen
- **Facturen** (`klant/facturen.php`): alle facturen van de klant met btw, status, vervaldatum en het openstaande totaal
- Klassen `Call`, `Invoice`, `Vehicle` en `Photo`

Goed om te weten:
- `uploads/` moet schrijfbaar zijn, en `upload_max_filesize` en `post_max_size` in PHP laten best 8 MB of meer toe.
- Database van vóór 21/12? Importeer `sql/schema.sql` en `sql/seed.sql` opnieuw (wist je data), of voer dit uit: `ALTER TABLE calls ADD photo VARCHAR(255) NULL AFTER description;`
- Nog niet gebouwd: een oproep annuleren en een factuur online betalen.

## Basis, accounts en klantpagina's (persoon A)
- **Basis**: projectstructuur, database (`sql/`), inloggen per rol en `requireRole()` op elke pagina
- **Tabbalk** (`includes/nav-klant.php`): Home, Oproepen, Melden, Facturen en Profiel, vast onderaan op gsm
- **Hulp onderweg** (`klant/hulp-onderweg.php`): tijdlijn van de oproep die elke 10 s ververst via AJAX (`ajax/call-status.php`, `js/hulp-onderweg.js`), zonder herladen
- **Mijn oproepen** (`klant/oproepen.php`): historiek met status, kost en filters
- **Profiel** (`klant/profiel.php`, `klant/gegevens.php`): abonnement, voertuigen, telefoon en adres aanpassen
- **Abonnement opzeggen** (`klant/abonnement.php`): na bevestiging, geldig tot de einddatum
- **Beveiliging**: veilige sessiecookie, CSRF-controle op elk formulier, en `.htaccess` schermt `config.php`, `sql/`, `classes/` en `includes/` af
- Klassen `CallTracking` en `DutchDate`, uitbreidingen in `User`, `Subscription` en `Invoice`

Online zetten (InfinityFree):
1. Upload alle bestanden naar `htdocs`, behalve `.git`.
2. Importeer `sql/schema.sql` en `sql/seed.sql` in de online database. Laat de regels `CREATE DATABASE` en `USE` weg.
3. Maak online een `config.php` met de gegevens van de hosting. Dat bestand komt nooit op GitHub.

Nog niet gebouwd: kaart en aankomsttijd bij hulp onderweg, want die gegevens staan niet in de database.

## Bedrijfsregels
- Jaarabonnement: €200 excl. btw (€242 incl.), 3 oproepen per jaar inbegrepen.
- Vanaf de 4e oproep: €80 incl. btw voor de klant (€66,12 + €13,88 btw), enkel na akkoord. De factuur komt er meteen, te betalen binnen 14 dagen.
- De teller loopt per abonnementsjaar (niet per kalenderjaar); geannuleerde oproepen tellen niet mee.
- Een klant heeft een actief abonnement nodig en kan maar één lopende oproep tegelijk hebben.
- Een klant houdt minstens één voertuig. Een voertuig met oproepen kan niet verwijderd worden, en dezelfde nummerplaat kan niet twee keer bij dezelfde klant.
- Elke afgehandelde oproep kost het bedrijf €100 (uitbetaling pechverhelper).

## Werkwijze
Issue (template "🧩 Nieuwe taak / feature" of "🐞 Bug") → branch `feat/<nr>-<naam>` → conventional commits → pull request met `closes #<nr>`.

## Mappen
```
classes/  ajax/  js/  css/  includes/  sql/  uploads/  admin/  pechverhelper/  klant/
```
