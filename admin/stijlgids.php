<?php
// Voorbeeldpagina van css/admin.css (issue 0.4). Toont alle bouwstenen van de admin-schermen
// met vaste voorbeeldwaarden, zonder database. De echte schermen volgen in T2–T9.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = requireRole('admin');

$initials = strtoupper(mb_substr($user->getFirstname(), 0, 1) . mb_substr($user->getLastname(), 0, 1));

$pageTitle = 'Stijlgids admin';
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= base() ?>css/admin.css">

<div class="admin">
    <aside class="sidebar">
        <a class="logo" href="<?= base() ?>admin/index.php">
            <span class="logo-mark"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span> pechpunt
        </a>
        <p class="sidebar-title">BEHEER</p>
        <nav class="sidebar-nav">
            <a href="<?= base() ?>admin/index.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a class="active" href="#" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/></svg>
                Oproepen <span class="sidebar-count sidebar-count-red">2</span>
            </a>
            <a href="#" aria-disabled="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c0-3-2-5-4-6"/></svg>
                Klanten
            </a>
            <a href="#" aria-disabled="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg>
                Pechverhelpers <span class="sidebar-count">3</span>
            </a>
            <a href="#" aria-disabled="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 7a7 7 0 1 0 0 10M4 10h10M4 14h10"/></svg>
                Financiën
            </a>
        </nav>

        <div class="sidebar-live">
            <small>LIVE</small>
            <strong>4 oproepen actief</strong>
            <span>14 pechverhelpers beschikbaar</span>
        </div>
        <div class="sidebar-user">
            <span class="avatar"><?= e($initials) ?></span>
            <div><?= e($user->getFirstname() . ' ' . $user->getLastname()) ?><span>Beheerder</span></div>
            <a href="<?= base() ?>logout.php" title="Uitloggen" aria-label="Uitloggen">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
            </a>
        </div>
    </aside>

    <section class="admin-main">
        <div class="admin-head">
            <div>
                <h1>Stijlgids <span class="live-pill">Live · ververst elke 10 s</span></h1>
                <p>Bouwstenen van <code>css/admin.css</code> · alle waarden zijn voorbeelden</p>
            </div>
            <div class="admin-actions">
                <label class="search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" placeholder="Zoek klant, oproep, nummerplaat…" aria-label="Zoeken">
                </label>
                <button class="btn btn-secondary btn-sm" type="button">Exporteer CSV</button>
                <button class="btn btn-primary btn-sm" type="button" id="open-drawer">+ Pechverhelper uitsturen</button>
            </div>
        </div>

        <div class="tiles">
            <div class="tile">
                <span class="tile-icon tile-icon-orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                <div><span class="tile-label">Wachten op pechverhelper</span><span class="tile-value">2</span></div>
            </div>
            <div class="tile">
                <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/></svg></span>
                <div><span class="tile-label">Actieve klanten</span><span class="tile-value">2.418</span><span class="tile-sub up">+6,2% t.o.v. 2025</span></div>
            </div>
            <div class="tile">
                <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 7a7 7 0 1 0 0 10M4 10h10M4 14h10"/></svg></span>
                <div><span class="tile-label">Omzet</span><span class="tile-value">€ 495.280</span><span class="tile-sub">abonnementen + extra</span></div>
            </div>
            <div class="tile tile-dark">
                <span class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
                <div><span class="tile-label">Nettowinst</span><span class="tile-value">€ 104.080</span><span class="tile-sub">marge 21,0%</span></div>
            </div>
        </div>

        <div class="filters">
            <div class="pills" role="tablist">
                <a class="pill active" href="#">Alle <span>7</span></a>
                <a class="pill" href="#">Actief <span>4</span></a>
                <a class="pill" href="#">Wacht <span>1</span></a>
                <a class="pill" href="#">Afgerond <span>3</span></a>
                <a class="pill" href="#">Geannuleerd <span>1</span></a>
            </div>
            <button class="btn btn-secondary btn-sm" type="button">Filters</button>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Oproep</th><th>Klant</th><th>Probleem &amp; locatie</th><th>Pechverhelper</th><th>Status</th><th>Kost klant</th><th>Oproepen</th><th>Datum</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="cell-strong">#2026-0386</td>
                        <td><div class="cell-person"><span class="avatar avatar-soft">AK</span><div class="cell-two"><strong>Ahmed K.</strong><span>ahmed@voorbeeld.be</span></div></div></td>
                        <td class="cell-two"><strong>Batterij leeg</strong><span>E17 Kortrijk, km 8</span></td>
                        <td>—</td>
                        <td><span class="badge badge-wacht">Wacht</span></td>
                        <td><span class="cost cost-extra">Oproep 4 · € 80</span></td>
                        <td><span class="uses over"><i class="on"></i><i class="on"></i><i class="on"></i><b>4 / 3</b></span></td>
                        <td>vandaag</td>
                    </tr>
                    <tr>
                        <td class="cell-strong">#2026-0384</td>
                        <td><div class="cell-person"><span class="avatar avatar-soft">LD</span><div class="cell-two"><strong>Lana D.</strong><span>lana@voorbeeld.be</span></div></div></td>
                        <td class="cell-two"><strong>Batterij leeg</strong><span>E40 → Brussel, km 23</span></td>
                        <td>Jonas D.</td>
                        <td><span class="badge badge-onderweg">Onderweg</span></td>
                        <td><span class="cost cost-free">2/3 · € 0</span></td>
                        <td><span class="uses"><i class="on"></i><i class="on"></i><i></i><b>2 / 3</b></span></td>
                        <td>vandaag</td>
                    </tr>
                    <tr>
                        <td class="cell-strong">#2026-0383</td>
                        <td><div class="cell-person"><span class="avatar avatar-soft">PC</span><div class="cell-two"><strong>Pieter C.</strong><span>pieter@voorbeeld.be</span></div></div></td>
                        <td class="cell-two"><strong>Motorpech</strong><span>Antwerpsesteenweg 44, Gent</span></td>
                        <td>Kevin M.</td>
                        <td><span class="badge badge-ter_plaatse">Ter plaatse</span></td>
                        <td><span class="cost cost-free">3/3 · € 0</span></td>
                        <td><span class="uses"><i class="on"></i><i class="on"></i><i class="on"></i><b>3 / 3</b></span></td>
                        <td>vandaag</td>
                    </tr>
                    <tr>
                        <td class="cell-strong">#2026-0372</td>
                        <td><div class="cell-person"><span class="avatar avatar-soft">EV</span><div class="cell-two"><strong>Emma V.</strong><span>emma@voorbeeld.be</span></div></div></td>
                        <td class="cell-two"><strong>Sleutels</strong><span>Vrijdagmarkt, Gent</span></td>
                        <td>—</td>
                        <td><span class="badge badge-geannuleerd">Geannuleerd</span></td>
                        <td><span class="cost cost-none">Telt niet</span></td>
                        <td><span class="uses"><i class="on"></i><i></i><i></i><b>1 / 3</b></span></td>
                        <td>30 nov</td>
                    </tr>
                </tbody>
            </table>
            <div class="table-foot">
                <span>1–4 van 4 oproepen</span>
                <nav class="pager" aria-label="Paginering"><a href="#">‹</a><span class="active">1</span><a href="#">2</a><a href="#">›</a></nav>
            </div>
        </div>

        <h2 class="section-title" style="margin-top:28px">Badges</h2>
        <div class="panel" style="display:flex;gap:8px;flex-wrap:wrap">
            <span class="badge badge-nieuw">Nieuw</span>
            <span class="badge badge-wacht">Wacht</span>
            <span class="badge badge-toegewezen">Toegewezen</span>
            <span class="badge badge-onderweg">Onderweg</span>
            <span class="badge badge-ter_plaatse">Ter plaatse</span>
            <span class="badge badge-afgerond">Afgerond</span>
            <span class="badge badge-geannuleerd">Geannuleerd</span>
            <span class="badge badge-actief">Actief</span>
            <span class="badge badge-niet_actief">Niet actief</span>
            <span class="badge badge-opgezegd">Opgezegd</span>
            <span class="badge badge-verlopen">Verlopen</span>
            <span class="badge badge-betaald">Betaald</span>
            <span class="badge badge-openstaand">Openstaand</span>
            <span class="badge badge-vervallen">Vervallen</span>
            <span class="badge badge-count">2 wachten</span>
        </div>

        <div class="grid-2" style="margin-top:28px">
            <div>
                <h2 class="section-title">Inkomend <span class="badge badge-count">1 wacht</span></h2>
                <article class="call-card is-first">
                    <div class="call-top">
                        <span class="avatar">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="7" width="18" height="12" rx="2"/><path d="M22 11v4M6 11v4M10 13h4"/></svg>
                        </span>
                        <div>
                            <strong>Batterij leeg</strong> <span class="badge badge-nieuw">Nieuw</span>
                            <span class="call-meta">Ahmed K. · Peugeot 208 · <span class="plate">1-KLM-552</span></span>
                        </div>
                        <p class="call-wait">1 min<span>wachttijd</span></p>
                    </div>
                    <div class="call-loc"><span>E17 Kortrijk, km 8</span><span class="cost cost-extra">Oproep 4 van 3 · € 80 extra</span></div>
                    <div class="call-actions">
                        <button class="btn btn-ghost btn-sm" type="button">Details</button>
                        <button class="btn btn-primary btn-sm" type="button">Pechverhelper uitsturen</button>
                    </div>
                </article>
                <div class="alert alert-warning">November: kosten zijn 97% van de omzet.</div>
                <div class="alert alert-info"><strong>BREAK-EVEN:</strong> een klant is winstgevend tot 2 oproepen per jaar.</div>
            </div>
            <div class="panel">
                <div class="panel-head"><h2>Lopend</h2><span class="muted small">2 oproepen</span></div>
                <div class="list-row">
                    <div><strong>Batterij leeg · Lana D.</strong><span>Jonas D. · sinds 14:06</span></div>
                    <div class="right"><span class="badge badge-onderweg">Onderweg</span></div>
                </div>
                <div class="list-row">
                    <div><strong>Motorpech · Pieter C.</strong><span>Kevin M. · sinds 14:05</span></div>
                    <div class="right"><span class="badge badge-ter_plaatse">Ter plaatse</span></div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="drawer-backdrop" id="drawer-backdrop" hidden></div>
<aside class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" hidden>
    <div class="drawer-head">
        <div><small>OPROEP #2026-0386</small><h2 id="drawer-title">Pechverhelper uitsturen</h2></div>
        <button class="drawer-close" type="button" data-close aria-label="Sluiten">×</button>
    </div>
    <div class="drawer-body">
        <div class="info-box">
            <div class="info-row">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="7" width="18" height="12" rx="2"/></svg>
                <div><strong>Batterij leeg</strong><span>"Auto start niet, lichten knipperen."</span></div>
            </div>
            <div class="info-row">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <div><strong>E17 Kortrijk, km 8</strong><span>Wacht sinds 14:22</span></div>
            </div>
        </div>
        <div class="alert alert-warning">4e oproep dit jaar: klant betaalt € 80 (bevestigd bij melden).</div>
        <div class="panel-head"><h2>Beschikbare pechverhelpers</h2><span class="muted small">Gent</span></div>
        <div class="choice-list">
            <label class="choice"><span class="avatar avatar-soft">JD</span><div><strong>Jonas D.</strong><span>Gent · 2 oproepen vandaag</span></div><input type="radio" name="helper" checked></label>
            <label class="choice"><span class="avatar avatar-soft">BJ</span><div><strong>Bram J.</strong><span>Gent · 1 oproep vandaag</span></div><input type="radio" name="helper"></label>
        </div>
    </div>
    <div class="drawer-foot">
        <button class="btn btn-secondary" type="button" data-close>Annuleren</button>
        <button class="btn btn-primary" type="button" data-close>Jonas uitsturen</button>
    </div>
</aside>

<script>
    // Enkel om het zijpaneel te tonen in de stijlgids; de echte logica komt in T5.
    (function () {
        const drawer = document.getElementById('drawer');
        const backdrop = document.getElementById('drawer-backdrop');
        const toggle = (open) => { drawer.hidden = !open; backdrop.hidden = !open; };
        document.getElementById('open-drawer').addEventListener('click', () => toggle(true));
        backdrop.addEventListener('click', () => toggle(false));
        drawer.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => toggle(false)));
        document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') toggle(false); });
    })();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
