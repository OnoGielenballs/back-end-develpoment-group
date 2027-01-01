# Takenlijst persoon A

Persoon A (Lana): basis, inloggen & accounts, klantpagina's, hosting.
AJAX-feature: hulp onderweg live volgen (T2).
Werkwijze per taak: issue → branch `lana/issue<nr>` → PR met `Fixes #<nr>` → review → merge.

Status: `open`, `review`, `klaar`.

## Overzicht

| Taak | Omschrijving | Figma | Issue | PR | Status |
|---|---|---|---|---|---|
| T0 | Projectstructuur, login per rol en database | – | – | [#2](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/2) | klaar |
| T1 | Tabbalk voor de klant | M1.1, M1.6, M1.8, M1.10 | [#48](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/48) | [#58](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/58) | review |
| T2 | Hulp onderweg live volgen (**AJAX**) | M1.6, M1.7 | [#49](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/49) | [#59](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/59) | review |
| T3 | Mijn oproepen met historiek | M1.8 | [#50](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/50) | [#60](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/60) | review |
| T4 | Profiel met abonnement en gegevens | M1.10 | [#51](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/51) | [#61](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/61) | review |
| T5 | Abonnement beheren en opzeggen | M1.11, M5.1 | [#52](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/52) | [#62](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/62) | review |
| T6 | Sessies, mappen en invoer beveiligen | – | [#53](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/53) | [#63](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/63) | review |
| T7 | Link naar het projectbord + live-URL | – | [#54](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/54) | [#57](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/57) | review |
| T8 | Factuur bij het activeren van een klant | – | [#55](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/55) | [#64](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/64) | review |
| T9 | Klassen in de namespace Pechpunt | – | [#56](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/56) | [#65](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/65) | review |
| T10 | Altijd Belgische tijd | – | [#66](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/66) | [#67](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/67) | review |
| T11 | README-deel en takenlijst van persoon A | – | [#68](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/68) | [#69](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/69) | review |
| T12 | Site online op https://pechpunt.infinityfree.io | – | – | – | klaar |

## Volgorde van mergen

T7, T10 en T11 mogen altijd. T1 tot T6 bouwen op elkaar verder, dus in volgorde. T8 daarna, en T9 als laatste: die raakt bijna alle bestanden.

## Getest

| Wat | Resultaat |
|---|---|
| Hele flow lokaal: melden, uitsturen, onderweg, ter plaatse, afgesloten | de pagina van de klant past zich aan zonder herladen |
| Oproep van iemand anders, andere rol, niet ingelogd, foute id | geweigerd (404, 403) |
| Opzeggen: behouden, bevestigen, tweede keer, fout CSRF-token | klopt; inloggen kan tot de einddatum |
| HTML in een tekstveld | wordt als gewone tekst getoond |
| 320, 390 en 1200 px | geen te brede pagina's |
| Online: de klant- en adminpagina's openen | geen fouten; `config.php`, `sql/`, `classes/` en `uploads/` geven 403 |

## Aandachtspunten

- T8 past `Subscription::activate()` van persoon B aan: graag nakijken.
- Na T9 heeft elke nieuwe pagina bovenaan `use Pechpunt\...;` nodig. Belangrijk voor de pagina's van persoon D.
- Niet gemaakt: kaart, aankomsttijd en beoordeling met sterren uit Figma. Die gegevens staan niet in de database.
