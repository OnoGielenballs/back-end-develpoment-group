# Takenlijst persoon B

Persoon B: klant – pech melden + regels (0.2, 1.5, 1.6, 2.1, 2.2, 3.1, 3.6, 4.3).
Figma-schermen van B: M1.1–M1.5, M1.12–M1.13, D3.2–D3.3.
Werkwijze per taak: issue → branch `feat/<nr>-<naam>` → PR met `closes #<nr>`.

Status: `open`, `bezig`, `klaar`.

## Overzicht

| Taak | Omschrijving | Gepland | Status |
|---|---|---|---|
| T1 | Open PR's #8 en #10 mergen + TAKEN.md | vr 18/12 voormiddag | klaar |
| T2 | 3.1a pop-up M1.5 bij de 4e oproep | vr 18/12 namiddag | klaar |
| T3 | 3.1b Invoice-klasse + factuur €80 incl. btw bij extra oproep | za 19/12 voormiddag | klaar |
| T4 | 3.6a voertuig toevoegen (M1.12) | za 19/12 namiddag | klaar |
| T5 | 3.6b voertuig wijzigen/verwijderen (M1.13) | zo 20/12 voormiddag | klaar |
| T6 | 4.3 facturenoverzicht klant | zo 20/12 namiddag | klaar |
| R1 | Reserve: foto bij pech melden | ma 21 – wo 23/12 | klaar |
| R2 | Reserve: README-deel van B | ma 21 – wo 23/12 | klaar |

## T1 – Open PR's mergen + takenlijst

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| PR #8 (home met abonnement en teller) mergen, branch laten staan | 18/12 12.18 | gemerged in main, `php -l` ok | klaar |
| Basis van PR #10 op `main` zetten en diff nakijken | 18/12 12.18 | diff bevat enkel de 5 pech-melden-commits | klaar |
| PR #10 (pech melden stap 1-3) mergen | 18/12 12.18 | gemerged in main, issues #7 en #9 gesloten | klaar |
| Issues #3, #4, #7, #9 op het projectbord zetten | 18/12 12.19 | eerst geen rechten op het bord van Lanadqv; staan nu op het nieuwe groepsbord | klaar |
| TAKEN.md aanmaken | 18/12 12.20 | dit bestand, via branch `docs/taken-persoon-b` | klaar |

## T2 – 3.1a Pop-up bij de 4e oproep (Figma M1.5)

Issue [#12](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/12), branch `feat/12-popup-extra-oproep`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue aanmaken (template taak) + branch | 18/12 13.50 | issue #12; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| Server geeft door of de volgende oproep extra is (gebruikt in jaar x/3) | 18/12 13.54 | `data-extra` op het formulier, berekend uit de oproepen in het abonnementsjaar | klaar |
| Pop-up bij versturen: "Je 3 gratis oproepen zijn op … €80 (incl. btw) op je volgende factuur", regels "Gebruikt in <jaar> 3/3" en "Extra oproep €80,00" | 18/12 13.54 | `<dialog>` als onderblad; vanaf de 5e oproep ook regel "Eerdere extra oproepen" | klaar |
| Knoppen "Akkoord, roep hulp in" (verstuurt) en "Annuleren" (sluit, niets verstuurd) | 18/12 13.54 | getest in de browser | klaar |
| Endpoint weigert extra oproep zonder akkoord | 18/12 13.54 | `Call::create()` gooit `DomainException`, endpoint antwoordt 409 `status: confirm`; JS toont dan alsnog de pop-up | klaar |
| Testen (gsm-formaat, 1e–3e oproep geen pop-up, 4e wel, annuleren, directe aanroep) | 18/12 13.54 | zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 18/12 13.54 | PR met `closes #12` | klaar |

## T3 – 3.1b Invoice-klasse + factuur bij extra oproep

Issue [#14](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/14), branch `feat/14-factuur-extra-oproep`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch | 19/12 11.37 | issue #14; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| Bestaande tabel/kolommen voor facturen nakijken in `sql/schema.sql` | 19/12 11.37 | tabel `invoices` heeft alles al, geen schemawijziging | klaar |
| Klasse `Invoice` (aanmaken, ophalen per klant) met prepared statements | 19/12 11.39 | `createForExtraCall()` en `findByUser()` (voor T6) | klaar |
| Bij een extra oproep automatisch een factuur van €80 incl. btw (€66,12 excl. + 21%) | 19/12 11.39 | in `Call::create()`, in één transactie met de oproep; open, vervaldatum +14 dagen | klaar |
| Geen dubbele factuur voor dezelfde oproep | 19/12 11.39 | bestaat er al een, dan komt er geen tweede | klaar |
| Testen (4e oproep → 1 factuur, 1e–3e geen factuur) | 19/12 11.39 | ook 5e oproep en mislukte factuur (dan ook geen oproep); zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 19/12 11.39 | PR met `closes #14` | klaar |

## T4 – 3.6a Voertuig toevoegen (Figma M1.12)

Issue [#16](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/16), branch `feat/16-voertuig-toevoegen`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch | 19/12 15.06 | issue #16; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| `Vehicle`: voertuig toevoegen aan eigen abonnement (validatie nummerplaat, merk, model, bouwjaar, brandstof) | 19/12 15.08 | `addForCustomer()` en `plateExists()`; setters strenger (max. 50 tekens, bouwjaar 4 cijfers), geen schemawijziging | klaar |
| Pagina met grote nummerplaat, velden, brandstofknoppen benzine/diesel/elektrisch/hybride, knop "Voertuig opslaan" | 19/12 15.08 | `klant/voertuig-toevoegen.php`; kaart "Mijn voertuigen" (M1.10) met link op de home, want er is nog geen profielpagina | klaar |
| Rolcheck klant + CSRF | 19/12 15.08 | zonder login naar login, andere rol naar eigen startpagina | klaar |
| Testen (geldig, leeg, fout bouwjaar, dubbele nummerplaat) | 19/12 15.08 | ook 6 keer tegelijk opslaan → 1 voertuig; zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 19/12 15.08 | PR met `closes #16` | klaar |

## T5 – 3.6b Voertuig wijzigen/verwijderen (Figma M1.13)

Issue [#18](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/18), branch `feat/18-voertuig-wijzigen`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch | 20/12 10.54 | issue #18; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| `Vehicle`: wijzigen en verwijderen, enkel eigen voertuig | 20/12 10.56 | `updateForCustomer()`, `deleteForCustomer()` en `findForCustomer()`; geen schemawijziging | klaar |
| Pagina met dezelfde velden, knop "Wijzigingen opslaan" | 20/12 10.56 | `klant/voertuig-wijzigen.php`, te openen via "Mijn voertuigen" op de home | klaar |
| Rood blok "Voertuig verwijderen – Je moet minstens één voertuig hebben op je abonnement" | 20/12 10.56 | als verwijderen wel mag: openklappen en bevestigen met "Ja, verwijderen" | klaar |
| Laatste voertuig niet verwijderbaar (server weigert) | 20/12 10.56 | ook niet als twee voertuigen tegelijk verwijderd worden | klaar |
| Voertuig met oproepen niet verwijderbaar (foreign key) | 20/12 10.56 | keuze: weigeren met uitleg, zodat oproepen en facturen bewaard blijven; wijzigen mag wel | klaar |
| Testen (wijzigen, verwijderen, laatste voertuig, ander zijn voertuig) | 20/12 10.56 | zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 20/12 10.56 | PR met `closes #18` | klaar |

## T6 – 4.3 Facturenoverzicht klant (Figma M1.9)

Issue [#20](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/20), branch `feat/20-facturenoverzicht`.
Het scherm M1.9 staat in de verdeling bij persoon A. Hier is enkel de pagina van B gebouwd, geen bestanden van A aangepast.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch | 20/12 14.19 | issue #20; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| Lijst facturen van de ingelogde klant (type, datum, excl./btw/incl., status, vervaldatum) | 20/12 14.20 | `klant/facturen.php`, met bovenaan het openstaande totaal; geen schemawijziging | klaar |
| Lege toestand "Nog geen facturen" | 20/12 14.20 | getest met een klant zonder facturen | klaar |
| Link vanuit home/navigatie | 20/12 14.20 | kaart "Mijn facturen" op de home; `header.php` niet aangepast (gedeeld bestand) | klaar |
| Testen (klant met en zonder factuur, andere klant ziet ze niet) | 20/12 14.20 | zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 20/12 14.20 | PR met `closes #20` | klaar |

## Reservetaken

### R1 – Foto bij pech melden

Issue [#27](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/27), branches `feat/27-foto-schema` en `feat/27-foto-pech-melden`.
Niet in Figma: het fotoveld in stap 2 is een eigen toevoeging in dezelfde stijl.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Issue + branch | 21/12 10.44 | issue #27; label `taak` bestaat niet in de repo, projectbord: geen rechten | klaar |
| Schemawijziging (kolom of tabel voor foto) in kleine aparte PR (gedeeld bestand) | 21/12 10.46 | PR [#28](https://github.com/OnoGielenballs/back-end-develpoment-group/pull/28): kolom `photo` in `calls`; iedereen moet zijn database bijwerken | klaar |
| Upload in stap 2 (type en grootte controleren, opslaan in `uploads/`) | 21/12 10.48 | klasse `Photo`; JPG, PNG of WebP tot 8 MB, optioneel; zichtbaar bij de lopende oproep op de home | klaar |
| Testen (geldige foto, fout type, te groot, zonder foto) | 21/12 10.48 | ook mislukte oproep (dan blijft er geen foto achter); zie PR | klaar |
| TAKEN.md bijwerken, commit, PR, merge | 21/12 10.48 | PR met `closes #27` | klaar |

### R2 – README-deel van B

Issue [#32](https://github.com/OnoGielenballs/back-end-develpoment-group/issues/32), branch `feat/32-readme-persoon-b`.

| Stap | Datum/tijd | Resultaat | Status |
|---|---|---|---|
| Wat werkt van B beschrijven (home, pech melden, extra oproep, voertuigen, facturen) | 21/12 14.35 | eigen deel in `README.md`, met beperkingen en database-update voor de foto | klaar |
| Bedrijfsregels van B controleren | 21/12 14.35 | code en directe aanroepen lokaal: alles klopt, geen code gewijzigd; zie PR | klaar |
| Commit, PR, merge | 21/12 14.35 | PR met `closes #32` | klaar |
