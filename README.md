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

## Bedrijfsregels
- Jaarabonnement: €200 excl. btw (€242 incl.), 3 oproepen per jaar inbegrepen.
- Vanaf de 4e oproep: €80 voor de klant.
- Elke afgehandelde oproep kost het bedrijf €100 (uitbetaling pechverhelper).

## Werkwijze
Issue (template "🧩 Nieuwe taak / feature" of "🐞 Bug") → branch `feat/<nr>-<naam>` → conventional commits → pull request met `closes #<nr>`.

## Mappen
```
classes/  ajax/  js/  css/  includes/  sql/  admin/  pechverhelper/  klant/
```
