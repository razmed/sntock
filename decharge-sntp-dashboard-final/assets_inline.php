<?php
/**
 * assets_inline.php - CSS et JS communs, injectes directement dans chaque page.
 *
 * app_css()          -> design system "dashboard" (palette stricte rouge / noir / blanc / gris)
 * app_shell_js()      -> comportements communs a toutes les pages (sidebar mobile, recherche
 *                        client dans les tableaux, tri simple) - n'affecte aucune logique metier
 * app_js()            -> logique du formulaire de decharge (INCHANGEE dans son fonctionnement :
 *                        correctif historique des champs caches desactives). Seule une ligne a ete
 *                        retiree (l'attribut "required" force sur les numeros de serie generes),
 *                        ce qui est necessaire pour le nouveau formulaire en etapes : la validation
 *                        cote client est desormais geree etape par etape en JavaScript, la validation
 *                        definitive restant assuree cote serveur (generate_decharge.php, inchange).
 */

function app_css(): string {
    return <<<CSS
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap');

:root {
    --black: #0B0B0D;
    --near-black: #17171B;
    --red: #D71A21;
    --red-dark: #A6141A;
    --red-light: #FDEAEA;
    --white: #FFFFFF;
    --gray-25: #FAFAFB;
    --gray-50: #F4F4F6;
    --gray-100: #EBEBEF;
    --gray-200: #DCDCE3;
    --gray-300: #C3C3CD;
    --gray-400: #9A9AA6;
    --gray-500: #737380;
    --gray-600: #55555F;
    --gray-700: #3A3A42;
    --gray-800: #232328;

    --radius-sm: 6px;
    --radius: 10px;
    --radius-lg: 16px;

    --shadow-sm: 0 1px 2px rgba(11,11,13,0.06);
    --shadow: 0 4px 16px rgba(11,11,13,0.08);
    --shadow-lg: 0 16px 40px rgba(11,11,13,0.16);

    --sidebar-w: 244px;
    --header-h: 60px;
}

* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body {
    margin: 0;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    background: var(--gray-25);
    color: var(--black);
    -webkit-font-smoothing: antialiased;
}
a { color: var(--black); text-decoration: none; }
a:hover { color: var(--red); }
::selection { background: var(--black); color: #fff; }
h1, h2, h3 { letter-spacing: -.3px; }
code { font-family: 'JetBrains Mono', monospace; background: var(--gray-100); padding: 1px 6px; border-radius: 4px; font-size: 12.5px; }
::-webkit-scrollbar { width: 10px; height: 10px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: var(--gray-300); border-radius: 10px; }
::-webkit-scrollbar-thumb:hover { background: var(--gray-400); }

/* =========================================================
   HEADER SIMPLE (pages sans sidebar : accueil, login, decharge_form)
   ========================================================= */
.topbar {
    background: var(--black);
    color: #fff;
    padding: 0 24px;
    height: var(--header-h);
    display: flex;
    align-items: center;
    gap: 14px;
    position: sticky;
    top: 0;
    z-index: 60;
    border-bottom: 2px solid var(--red);
    flex-wrap: wrap;
}
.topbar-title { font-weight: 700; font-size: 14px; letter-spacing: .2px; text-transform: uppercase; color: #fff; }
.topbar-mark { width: 8px; height: 8px; background: var(--red); flex-shrink: 0; }
.topbar .btn { box-shadow: none; }

.page { max-width: 1200px; margin: 0 auto; padding: 40px 20px 70px; }
.page-header { text-align: left; margin-bottom: 30px; border-bottom: 1px solid var(--gray-200); padding-bottom: 20px; }
.page-header h1 { font-size: 26px; margin: 0 0 6px; font-weight: 800; color: var(--black); }
.page-header p { color: var(--gray-500); margin: 0; font-size: 13.5px; }

.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
@media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }

/* =========================================================
   DASHBOARD SHELL (pages authentifiees : stock.php, decharges.php)
   ========================================================= */
.dash {
    display: flex;
    min-height: 100vh;
}

/* -- Sidebar -- */
.sidebar {
    width: var(--sidebar-w);
    flex-shrink: 0;
    background: var(--black);
    color: #fff;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0; bottom: 0;
    z-index: 90;
    transition: transform .2s ease;
}
.sidebar-brand {
    height: var(--header-h);
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 22px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    flex-shrink: 0;
}
.sidebar-brand-mark { width: 10px; height: 10px; background: var(--red); flex-shrink: 0; }
.sidebar-brand-text { font-weight: 800; font-size: 14px; letter-spacing: .4px; text-transform: uppercase; }
.sidebar-brand-sub { font-size: 10px; color: var(--gray-400); letter-spacing: .5px; text-transform: uppercase; display: block; margin-top: 1px; }

.sidebar-nav { padding: 18px 12px; flex: 1; overflow-y: auto; }
.sidebar-section-label {
    font-size: 10.5px;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: var(--gray-500);
    padding: 0 10px;
    margin: 18px 0 8px;
    font-weight: 700;
}
.sidebar-section-label:first-child { margin-top: 0; }
.sidebar-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: var(--radius-sm);
    color: var(--gray-300);
    font-size: 13.5px;
    font-weight: 600;
    margin-bottom: 2px;
    border-left: 3px solid transparent;
    transition: background .15s, color .15s;
}
.sidebar-link:hover { background: rgba(255,255,255,0.06); color: #fff; }
.sidebar-link.active { background: rgba(215,26,33,0.16); color: #fff; border-left-color: var(--red); }
.sidebar-link-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; flex-shrink: 0; opacity: .7; }

.sidebar-footer { padding: 14px; border-top: 1px solid rgba(255,255,255,0.1); flex-shrink: 0; }
.sidebar-user {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 10px; border-radius: var(--radius-sm);
    background: rgba(255,255,255,0.05);
    margin-bottom: 8px;
}
.sidebar-user-avatar {
    width: 30px; height: 30px; border-radius: 50%;
    background: var(--red); color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 12px; flex-shrink: 0;
}
.sidebar-user-name { font-size: 12.5px; font-weight: 700; color: #fff; line-height: 1.2; }
.sidebar-user-role { font-size: 10.5px; color: var(--gray-400); }

.sidebar-toggle {
    display: none;
    background: var(--black);
    color: #fff;
    border: none;
    width: 40px; height: 40px;
    border-radius: var(--radius-sm);
    cursor: pointer;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
}
.sidebar-toggle span { width: 18px; height: 2px; background: #fff; display: block; }
.sidebar-backdrop { display: none; }

/* -- Zone principale -- */
.dash-main { flex: 1; margin-left: var(--sidebar-w); min-width: 0; display: flex; flex-direction: column; }

.dash-header {
    height: var(--header-h);
    background: #fff;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 26px;
    position: sticky;
    top: 0;
    z-index: 40;
    gap: 16px;
    flex-wrap: wrap;
}
.dash-header-title { font-size: 15px; font-weight: 800; color: var(--black); }
.dash-header-crumb { font-size: 11.5px; color: var(--gray-500); text-transform: uppercase; letter-spacing: .4px; margin-top: 1px; }
.dash-header-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
.dash-header-right { display: flex; align-items: center; gap: 12px; }

.profile-chip {
    display: flex; align-items: center; gap: 9px;
    padding: 5px 8px 5px 5px;
    border: 1px solid var(--gray-200);
    border-radius: 999px;
    background: var(--gray-25);
}
.profile-chip-avatar {
    width: 26px; height: 26px; border-radius: 50%;
    background: var(--black); color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 11px; flex-shrink: 0;
}
.profile-chip-name { font-size: 12.5px; font-weight: 700; color: var(--black); }
.profile-chip-role { font-size: 10px; color: var(--gray-500); display: block; margin-top: -1px; }

.dash-body { padding: 26px; flex: 1; }

/* =========================================================
   CARTES STATISTIQUES
   ========================================================= */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 26px;
}
@media (max-width: 1080px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 560px) { .stats-grid { grid-template-columns: 1fr; } }

.stat-card {
    background: #fff;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius);
    padding: 18px 20px;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: "";
    position: absolute;
    top: 0; left: 0; bottom: 0;
    width: 3px;
    background: var(--gray-200);
}
.stat-card.accent-black::before { background: var(--black); }
.stat-card.accent-red::before { background: var(--red); }
.stat-card-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--gray-500);
    font-weight: 700;
    margin-bottom: 10px;
}
.stat-card-value { font-size: 30px; font-weight: 800; color: var(--black); line-height: 1; font-family: 'JetBrains Mono', monospace; }
.stat-card-foot { font-size: 11.5px; color: var(--gray-400); margin-top: 8px; }

/* =========================================================
   CARDS / FIELDS (communs)
   ========================================================= */
.card {
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    margin-bottom: 22px;
    overflow: hidden;
    border: 1px solid var(--gray-200);
}
.card-header {
    background: var(--gray-25);
    padding: 15px 20px;
    font-weight: 700;
    font-size: 13.5px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid var(--gray-200);
    gap: 10px;
    flex-wrap: wrap;
    text-transform: uppercase;
    letter-spacing: .3px;
    color: var(--black);
}
.card-body { padding: 22px; }

.field { margin-bottom: 16px; }
.field label { display: block; font-size: 11.5px; color: var(--gray-600); margin-bottom: 6px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
.field input, .field select, .field textarea, select, input[type=text], input[type=number], input[type=password] {
    width: 100%;
    padding: 10px 12px;
    border: 1.5px solid var(--gray-300);
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-family: inherit;
    background: var(--white);
    color: var(--black);
    transition: border-color .15s, box-shadow .15s, background .15s;
}
.field input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: var(--black);
    box-shadow: 0 0 0 3px var(--gray-200);
}
.field input:disabled, select:disabled, textarea:disabled { background: var(--gray-100); color: var(--gray-400); }
.radio-inline { margin-right: 20px; font-size: 13.5px; cursor: pointer; font-weight: 600; }
.radio-inline input { accent-color: var(--black); }
.switch-label { display: block; margin: 12px 0; font-size: 13.5px; cursor: pointer; font-weight: 600; }
.switch-label input { accent-color: var(--black); }
.muted { color: var(--gray-500); font-size: 13px; }
.small { font-size: 12px; }
.warning { color: var(--red); font-weight: 700; font-size: 13px; }
.success-text { color: var(--black); font-weight: 700; font-size: 13px; }

.section-title-row { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 15px; flex-wrap: wrap; gap: 8px; }
.section-title-row h2 { margin: 0; font-size: 17px; font-weight: 800; }

/* =========================================================
   BOUTONS (uniquement noir / rouge / gris / blanc)
   ========================================================= */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: 1.5px solid transparent;
    border-radius: var(--radius-sm);
    padding: 10px 18px;
    font-weight: 700;
    cursor: pointer;
    font-size: 13px;
    text-decoration: none;
    transition: transform .1s ease, filter .12s ease, background .12s ease, color .12s ease;
    white-space: nowrap;
}
.btn:hover { filter: brightness(1.08); }
.btn:active { transform: scale(0.98); }

.btn-blue, .btn-green { background: var(--black); color: #fff; border-color: var(--black); }
.btn-blue:hover, .btn-green:hover { background: var(--near-black); color: #fff; }

.btn-red { background: var(--red); color: #fff; border-color: var(--red); padding: 7px 14px; font-size: 12px; }
.btn-red:hover { background: var(--red-dark); color: #fff; }

.btn-gray, .btn-orange {
    background: #fff; color: var(--gray-700); border-color: var(--gray-300);
}
.btn-gray:hover, .btn-orange:hover { border-color: var(--gray-500); color: var(--black); }

.btn-purple {
    background: #fff; color: var(--black); border-color: var(--black);
}
.btn-purple:hover { background: var(--black); color: #fff; }

.btn-home { background: transparent; color: #fff; border-color: rgba(255,255,255,0.35); }
.btn-home:hover { background: rgba(255,255,255,0.1); color: #fff; }

.btn-sm { padding: 6px 12px; font-size: 11.5px; }
.btn:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }
.btn-block { width: 100%; justify-content: center; }

.actions { text-align: center; margin-top: 40px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }

.designation-card .checkbox-line { display: block; font-size: 13px; padding: 5px 0; }

/* =========================================================
   ALERTES
   ========================================================= */
.alert {
    background: var(--red-light);
    color: var(--red-dark);
    border: 1px solid #F3B7BA;
    border-left: 3px solid var(--red);
    padding: 13px 16px;
    border-radius: var(--radius-sm);
    margin-bottom: 20px;
    font-size: 13.5px;
    font-weight: 500;
}
.alert.success {
    background: var(--gray-50);
    color: var(--black);
    border-color: var(--gray-200);
    border-left: 3px solid var(--black);
}

/* =========================================================
   PAGE D'ACCUEIL
   ========================================================= */
.home-cards { display: flex; gap: 18px; justify-content: center; margin-top: 50px; flex-wrap: wrap; }
.home-card {
    background: var(--white);
    border-radius: var(--radius);
    padding: 30px 26px;
    width: 250px;
    text-align: left;
    text-decoration: none;
    color: var(--black);
    transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    border: 1px solid var(--gray-200);
    border-top: 3px solid var(--black);
}
.home-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-top-color: var(--red); }
.home-card .icon {
    font-family: 'JetBrains Mono', monospace;
    font-weight: 800;
    font-size: 12px;
    letter-spacing: .5px;
    color: var(--gray-400);
    text-transform: uppercase;
}
.home-card h3 { margin: 14px 0 8px; font-size: 16px; font-weight: 800; }
.home-card p { color: var(--gray-500); font-size: 13px; margin: 0; line-height: 1.5; }

/* =========================================================
   TABLES
   ========================================================= */
table.data-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
table.data-table th, table.data-table td {
    padding: 11px 14px;
    border-bottom: 1px solid var(--gray-150, var(--gray-200));
    text-align: left;
}
table.data-table th {
    background: var(--gray-25);
    font-weight: 700;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .3px;
    color: var(--gray-600);
    position: sticky;
    top: 0;
}
table.data-table tr:hover td { background: var(--gray-50); }
table.data-table input[type=text] { padding: 7px 9px; font-size: 13px; }

.badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .3px;
    border: 1px solid transparent;
}
.badge-green { background: var(--black); color: #fff; }
.badge-orange { background: #fff; color: var(--red); border-color: var(--red); }
.badge-gray { background: var(--gray-100); color: var(--gray-600); }
.badge-red { background: var(--red); color: #fff; }

/* =========================================================
   TABS
   ========================================================= */
.tabs { display: flex; gap: 4px; margin-bottom: 22px; border-bottom: 1px solid var(--gray-200); flex-wrap: wrap; }
.tab-link {
    padding: 11px 16px;
    font-weight: 700;
    font-size: 13px;
    color: var(--gray-500);
    text-decoration: none;
    border-bottom: 2px solid transparent;
    transition: color .15s;
}
.tab-link:hover { color: var(--black); }
.tab-link.active { color: var(--black); border-bottom-color: var(--red); }
.toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px; }

/* =========================================================
   BARRE DE RECHERCHE / FILTRES (tableaux)
   ========================================================= */
.table-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.table-search {
    position: relative;
    flex: 1;
    min-width: 200px;
    max-width: 320px;
}
.table-search input {
    width: 100%;
    padding: 9px 12px 9px 30px;
    border: 1.5px solid var(--gray-300);
    border-radius: var(--radius-sm);
    font-size: 13px;
    background: var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23737380' stroke-width='2.4'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cline x1='21' y1='21' x2='16.65' y2='16.65'/%3E%3C/svg%3E") no-repeat 10px center;
}
.table-search input:focus { outline: none; border-color: var(--black); }
.table-filters { display: flex; gap: 8px; flex-wrap: wrap; }
.filter-chip {
    padding: 7px 13px;
    border: 1.5px solid var(--gray-300);
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    color: var(--gray-600);
    background: #fff;
    cursor: pointer;
    transition: all .15s;
}
.filter-chip:hover { border-color: var(--gray-500); }
.filter-chip.active { background: var(--black); color: #fff; border-color: var(--black); }
.table-empty-row { text-align: center; padding: 30px 10px; color: var(--gray-400); font-size: 13px; }
.table-count { font-size: 12px; color: var(--gray-500); font-weight: 600; }

/* =========================================================
   PAGINATION
   ========================================================= */
.pagination-bar { display: flex; align-items: center; justify-content: space-between; margin-top: 14px; flex-wrap: wrap; gap: 10px; }
.pagination-links { display: flex; gap: 5px; flex-wrap: wrap; }

/* =========================================================
   STEPPER (formulaire de decharge en etapes)
   ========================================================= */
.stepper-nav {
    display: flex;
    align-items: stretch;
    justify-content: space-between;
    margin-bottom: 30px;
    border: 1px solid var(--gray-200);
    border-radius: var(--radius);
    overflow: hidden;
    background: #fff;
}
.stepper-item {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 18px;
    position: relative;
    border-right: 1px solid var(--gray-200);
}
.stepper-item:last-child { border-right: none; }
.stepper-num {
    width: 30px; height: 30px;
    border-radius: 50%;
    background: var(--gray-100);
    color: var(--gray-500);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 13px;
    flex-shrink: 0;
    font-family: 'JetBrains Mono', monospace;
    transition: background .2s, color .2s;
}
.stepper-item.current .stepper-num { background: var(--black); color: #fff; }
.stepper-item.done .stepper-num { background: var(--red); color: #fff; }
.stepper-label { min-width: 0; }
.stepper-title { font-size: 13px; font-weight: 800; color: var(--gray-400); text-transform: uppercase; letter-spacing: .3px; }
.stepper-item.current .stepper-title, .stepper-item.done .stepper-title { color: var(--black); }
.stepper-sub { font-size: 11.5px; color: var(--gray-400); margin-top: 1px; }
@media (max-width: 760px) {
    .stepper-nav { flex-direction: column; }
    .stepper-item { border-right: none; border-bottom: 1px solid var(--gray-200); }
    .stepper-item:last-child { border-bottom: none; }
}

.wizard-step { display: none; }
.wizard-step.active { display: block; animation: wizardIn .18s ease; }
@keyframes wizardIn { from { opacity: 0; transform: translateY(6px);} to { opacity: 1; transform: translateY(0);} }

.wizard-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid var(--gray-200);
}
.wizard-actions-right { display: flex; gap: 10px; }

.recap-block { border: 1px solid var(--gray-200); border-radius: var(--radius); overflow: hidden; margin-bottom: 14px; }
.recap-block-head { background: var(--gray-25); padding: 10px 16px; font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: .3px; border-bottom: 1px solid var(--gray-200); }
.recap-row { display: flex; justify-content: space-between; padding: 10px 16px; font-size: 13.5px; border-bottom: 1px solid var(--gray-100); gap: 10px; }
.recap-row:last-child { border-bottom: none; }
.recap-row-label { color: var(--gray-500); font-weight: 600; }
.recap-row-value { font-weight: 700; text-align: right; }

/* =========================================================
   RESPONSIVE - SIDEBAR
   ========================================================= */
@media (max-width: 960px) {
    .sidebar { transform: translateX(-100%); box-shadow: var(--shadow-lg); }
    .sidebar.open { transform: translateX(0); }
    .dash-main { margin-left: 0; }
    .sidebar-toggle { display: flex; }
    .sidebar-backdrop {
        display: none;
        position: fixed; inset: 0; background: rgba(11,11,13,0.5);
        z-index: 80;
    }
    .sidebar-backdrop.open { display: block; }
}
/* =========================================================
   GRAPHIQUES DU TABLEAU DE BORD (SVG natif, sans dependance)
   ========================================================= */
.charts-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 26px; align-items: stretch; }
@media (max-width: 980px) { .charts-grid { grid-template-columns: 1fr; } }

.chart-card { background: #fff; border: 1px solid var(--gray-200); border-radius: var(--radius); overflow: hidden; display: flex; flex-direction: column; }
.chart-card-head { padding: 15px 20px; border-bottom: 1px solid var(--gray-200); background: var(--gray-25); }
.chart-card-title { font-weight: 800; font-size: 13px; text-transform: uppercase; letter-spacing: .3px; }
.chart-card-sub { font-size: 11.5px; color: var(--gray-500); margin-top: 2px; }
.chart-card-body { padding: 20px; flex: 1; display: flex; flex-direction: column; justify-content: center; }

.bar-rows { display: flex; flex-direction: column; gap: 12px; }
.bar-row-label { display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; margin-bottom: 5px; }
.bar-row-label span:last-child { font-family: 'JetBrains Mono', monospace; color: var(--gray-500); }
.bar-track { height: 10px; background: var(--gray-100); border-radius: 6px; overflow: hidden; }
.bar-fill { height: 100%; background: var(--black); border-radius: 6px; }
.bar-fill.accent-red { background: var(--red); }

.empty-chart { text-align: center; color: var(--gray-400); font-size: 13px; padding: 30px 10px; }

.donut-wrap { display: flex; align-items: center; gap: 22px; flex-wrap: wrap; justify-content: center; }
.donut-legend { display: flex; flex-direction: column; gap: 10px; }
.donut-legend-item { display: flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 600; }
.donut-legend-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
.donut-legend-value { font-family: 'JetBrains Mono', monospace; color: var(--gray-500); margin-left: auto; padding-left: 14px; }
.donut-center-value { font-size: 22px; font-weight: 800; font-family: 'JetBrains Mono', monospace; }
.donut-center-label { font-size: 9.5px; text-transform: uppercase; letter-spacing: .3px; color: var(--gray-500); }

.trend-chart-svg { width: 100%; height: auto; display: block; }
.trend-axis-label { font-size: 9.5px; fill: var(--gray-400); font-family: 'Inter', sans-serif; }
.recent-activity-list { display: flex; flex-direction: column; }
.recent-activity-item { display: flex; align-items: center; justify-content: space-between; padding: 11px 0; border-bottom: 1px solid var(--gray-100); gap: 10px; }
.recent-activity-item:last-child { border-bottom: none; }
.recent-activity-main { min-width: 0; }
.recent-activity-title { font-size: 13px; font-weight: 700; }
.recent-activity-sub { font-size: 11.5px; color: var(--gray-500); margin-top: 1px; }

/* =========================================================
   ECRAN CENTRE DANS LE DASHBOARD (login, accueil)
   ========================================================= */
.centered-shell {
    min-height: calc(100vh - var(--header-h));
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 30px 20px;
}
.centered-box { width: 100%; max-width: 420px; }

.hero-block { text-align: center; margin-bottom: 6px; }
.hero-block h1 { font-size: 26px; font-weight: 800; margin: 0 0 8px; }
.hero-block p { color: var(--gray-500); font-size: 13.5px; margin: 0; }

@media (max-width: 640px) {
    .dash-body { padding: 16px; }
    .dash-header { padding: 0 14px; }
    .card-body { padding: 16px; }
    .page { padding: 24px 14px 50px; }
    .profile-chip-role { display: none; }
}
CSS;
}

/**
 * app_shell_js() - comportements UI communs aux pages du tableau de bord
 * (sidebar mobile + recherche client dans les tableaux). N'interfere avec
 * aucune logique metier / soumission de formulaire.
 */
function app_shell_js(): string {
    return <<<'JS'
(function () {
    var toggle = document.querySelector('[data-sidebar-toggle]');
    var sidebar = document.querySelector('[data-sidebar]');
    var backdrop = document.querySelector('[data-sidebar-backdrop]');
    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
    }
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('open');
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Recherche client generique : tout champ [data-table-search] filtre les
    // lignes <tbody data-searchable> de la table indiquee (data-target=ID),
    // sur la base du texte brut de chaque ligne.
    document.querySelectorAll('[data-table-search]').forEach(function (input) {
        var targetSel = input.getAttribute('data-target');
        var table = targetSel ? document.querySelector(targetSel) : null;
        if (!table) return;
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-row]'));
        var countEl = input.closest('.table-toolbar') ? input.closest('.table-toolbar').querySelector('[data-table-count]') : null;

        function applyFilter() {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            rows.forEach(function (row) {
                var text = row.getAttribute('data-search') || row.textContent;
                var match = text.toLowerCase().indexOf(q) !== -1;
                row.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (countEl) countEl.textContent = visible;
        }
        input.addEventListener('input', applyFilter);
        applyFilter();
    });

    // Chips de filtre generiques : data-filter-chip + data-filter-value,
    // filtrent les lignes portant data-status="valeur" dans la table ciblee.
    document.querySelectorAll('[data-filter-group]').forEach(function (group) {
        var targetSel = group.getAttribute('data-target');
        var table = targetSel ? document.querySelector(targetSel) : null;
        if (!table) return;
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-row]'));
        var chips = Array.prototype.slice.call(group.querySelectorAll('[data-filter-value]'));

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                chips.forEach(function (c) { c.classList.remove('active'); });
                chip.classList.add('active');
                var val = chip.getAttribute('data-filter-value');
                rows.forEach(function (row) {
                    var status = row.getAttribute('data-status') || '';
                    row.style.display = (val === '' || status === val) ? '' : 'none';
                });
            });
        });
    });

    // Case "tout selectionner" generique (data-select-all -> data-row-check)
    document.querySelectorAll('[data-select-all]').forEach(function (master) {
        var scopeSel = master.getAttribute('data-scope');
        var scope = scopeSel ? document.querySelector(scopeSel) : document;
        master.addEventListener('change', function () {
            scope.querySelectorAll('[data-row-check]').forEach(function (cb) {
                cb.checked = master.checked;
            });
        });
    });
})();
JS;
}

/**
 * render_sidebar() - Sidebar fixe commune a TOUTES les pages de l'application.
 * Purement presentationnelle : ne touche a aucune logique metier / SQL.
 * $active identifie l'entree en cours parmi :
 * 'home', 'form', 'stock-resume', 'stock-ajouter', 'stock-archives', 'stock-export',
 * 'decharges', 'login'.
 * Fonctionne aussi bien pour un administrateur connecte que pour un visiteur
 * (avant authentification) : dans ce cas le bouton "Deconnexion" est remplace
 * par "Connexion" et l'avatar affiche "?".
 */
function render_sidebar(string $active): string {
    $isAdmin = !empty($_SESSION['is_admin']);
    $username = $isAdmin ? ($_SESSION['admin_username'] ?? 'Admin') : 'Visiteur';
    $initial = $isAdmin ? (strtoupper(substr($username, 0, 1)) ?: 'A') : '?';

    $link = function (string $key, string $href, string $label) use ($active) {
        $cls = $active === $key ? 'sidebar-link active' : 'sidebar-link';
        return '<a href="' . $href . '" class="' . $cls . '"><span class="sidebar-link-dot"></span>' . htmlspecialchars($label) . '</a>';
    };

    $html = '<div class="sidebar-backdrop" data-sidebar-backdrop></div>';
    $html .= '<aside class="sidebar" data-sidebar>';
    $html .= '<div class="sidebar-brand"><span class="sidebar-brand-mark"></span><div><span class="sidebar-brand-text">SNTP</span><span class="sidebar-brand-sub">Informatique</span></div></div>';
    $html .= '<nav class="sidebar-nav">';
    $html .= '<div class="sidebar-section-label">General</div>';
    $html .= $link('home', 'index.php', 'Tableau de bord');
    $html .= $link('form', 'decharge_form.php', 'Nouvelle decharge');
    $html .= '<div class="sidebar-section-label">Stock</div>';
    $html .= $link('stock-resume', 'stock.php?tab=resume', 'Resume du stock');
    $html .= $link('stock-ajouter', 'stock.php?tab=ajouter', 'Ajouter des articles');
    $html .= $link('stock-archives', 'stock.php?tab=archives', 'Articles archives');
    $html .= $link('stock-export', 'stock.php?tab=export', 'Exports CSV');
    $html .= '<div class="sidebar-section-label">Decharges</div>';
    $html .= $link('decharges', 'decharges.php', 'Historique des decharges');
    $html .= '</nav>';
    $html .= '<div class="sidebar-footer">';
    $html .= '<div class="sidebar-user"><span class="sidebar-user-avatar">' . htmlspecialchars($initial) . '</span><div><div class="sidebar-user-name">' . htmlspecialchars($username) . '</div><div class="sidebar-user-role">' . ($isAdmin ? 'Administrateur' : 'Acces visiteur') . '</div></div></div>';
    if ($isAdmin) {
        $html .= '<a href="logout.php" class="btn btn-red btn-sm btn-block">Deconnexion</a>';
    } else {
        $html .= '<a href="login.php" class="btn btn-blue btn-sm btn-block">Connexion admin</a>';
    }
    $html .= '</div>';
    $html .= '</aside>';
    return $html;
}

/**
 * render_dashboard_header() - En-tete compact : bouton menu mobile, titre /
 * fil d'ariane, profil administrateur (ou "Visiteur" si non connecte).
 */
function render_dashboard_header(string $title, string $crumb): string {
    $isAdmin = !empty($_SESSION['is_admin']);
    $username = $isAdmin ? ($_SESSION['admin_username'] ?? 'Admin') : 'Visiteur';
    $initial = $isAdmin ? (strtoupper(substr($username, 0, 1)) ?: 'A') : '?';
    $html = '<header class="dash-header">';
    $html .= '<div class="dash-header-left">';
    $html .= '<button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Menu"><span></span><span></span><span></span></button>';
    $html .= '<div><div class="dash-header-title">' . htmlspecialchars($title) . '</div><div class="dash-header-crumb">' . htmlspecialchars($crumb) . '</div></div>';
    $html .= '</div>';
    $html .= '<div class="dash-header-right">';
    $html .= '<div class="profile-chip"><span class="profile-chip-avatar">' . htmlspecialchars($initial) . '</span><span><span class="profile-chip-name">' . htmlspecialchars($username) . '</span><span class="profile-chip-role">' . ($isAdmin ? 'Administrateur' : 'Acces visiteur') . '</span></span></div>';
    if ($isAdmin) {
        $html .= '<a href="logout.php" class="btn btn-red btn-sm">Deconnexion</a>';
    } else {
        $html .= '<a href="login.php" class="btn btn-blue btn-sm">Connexion</a>';
    }
    $html .= '</div>';
    $html .= '</header>';
    return $html;
}

/**
 * render_stat_cards() - 4 cartes statistiques (articles disponibles, sorties,
 * archives, decharges actives). Calcule ses chiffres exclusivement via les
 * fonctions existantes de db.php (aucune requete SQL ajoutee ici).
 */
function render_stat_cards(): string {
    $disponibles = count(get_all_available_articles());
    $sorties = count(get_sortie_mouvements(true));
    $archives = count(get_archived_articles());
    $decharges = get_decharges_list();
    $decharges_actives = 0;
    foreach ($decharges as $d) {
        if (($d['statut'] ?? '') === 'active') $decharges_actives++;
    }

    $cards = [
        ['label' => 'Articles disponibles', 'value' => $disponibles, 'foot' => 'En stock, prets a sortir', 'accent' => 'accent-black'],
        ['label' => 'Sorties enregistrees', 'value' => $sorties, 'foot' => 'Mouvements actifs', 'accent' => 'accent-red'],
        ['label' => 'Articles archives', 'value' => $archives, 'foot' => 'Retires du stock actif', 'accent' => 'accent-black'],
        ['label' => 'Decharges actives', 'value' => $decharges_actives, 'foot' => count($decharges) . ' decharge(s) au total', 'accent' => 'accent-red'],
    ];

    $html = '<div class="stats-grid">';
    foreach ($cards as $c) {
        $html .= '<div class="stat-card ' . $c['accent'] . '">';
        $html .= '<div class="stat-card-label">' . htmlspecialchars($c['label']) . '</div>';
        $html .= '<div class="stat-card-value">' . (int) $c['value'] . '</div>';
        $html .= '<div class="stat-card-foot">' . htmlspecialchars($c['foot']) . '</div>';
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * render_bar_chart() - Graphique en barres horizontales (SVG-free, CSS pur).
 * $data est un tableau associatif ['Libelle' => valeur numerique], deja trie
 * par l'appelant. Ne fait aucune requete SQL : uniquement de la mise en forme.
 */
function render_bar_chart(array $data, string $accent = ''): string {
    if (empty($data)) {
        return '<div class="empty-chart">Aucune donnee disponible pour le moment.</div>';
    }
    $max = max(array_values($data)) ?: 1;
    $html = '<div class="bar-rows">';
    foreach ($data as $label => $value) {
        $pct = $max > 0 ? round(($value / $max) * 100, 1) : 0;
        $html .= '<div class="bar-row">';
        $html .= '<div class="bar-row-label"><span>' . htmlspecialchars((string) $label) . '</span><span>' . (int) $value . '</span></div>';
        $html .= '<div class="bar-track"><div class="bar-fill ' . $accent . '" style="width:' . $pct . '%;"></div></div>';
        $html .= '</div>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * render_donut_chart() - Repartition en anneau (SVG natif, sans dependance).
 * $segments : liste de ['label' => ..., 'value' => ..., 'color' => 'var(--x)'].
 */
function render_donut_chart(array $segments): string {
    $total = array_sum(array_column($segments, 'value'));
    if ($total <= 0) {
        return '<div class="empty-chart">Aucune donnee disponible pour le moment.</div>';
    }

    $radius = 58;
    $circumference = 2 * M_PI * $radius;
    $offset = 0;
    $paths = '';
    foreach ($segments as $seg) {
        $frac = $seg['value'] / $total;
        $len = $frac * $circumference;
        $dasharray = round($len, 2) . ' ' . round($circumference - $len, 2);
        $paths .= '<circle cx="70" cy="70" r="' . $radius . '" fill="transparent" stroke="' . $seg['color'] . '" '
            . 'stroke-width="18" stroke-dasharray="' . $dasharray . '" stroke-dashoffset="' . round(-$offset, 2) . '" transform="rotate(-90 70 70)" />';
        $offset += $len;
    }

    $svg = '<svg viewBox="0 0 140 140" class="trend-chart-svg" style="max-width:160px;">' . $paths
        . '<circle cx="70" cy="70" r="' . ($radius - 9) . '" fill="#fff" />'
        . '</svg>';

    $legend = '<div class="donut-legend">';
    foreach ($segments as $seg) {
        $legend .= '<div class="donut-legend-item"><span class="donut-legend-dot" style="background:' . $seg['color'] . ';"></span>'
            . htmlspecialchars($seg['label']) . '<span class="donut-legend-value">' . (int) $seg['value'] . '</span></div>';
    }
    $legend .= '</div>';

    return '<div class="donut-wrap"><div style="position:relative;">' . $svg
        . '<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;">'
        . '<span class="donut-center-value">' . (int) $total . '</span><span class="donut-center-label">Total</span></div></div>' . $legend . '</div>';
}

/**
 * render_trend_chart() - Courbe d'evolution (SVG natif). $points : tableau
 * associatif ['Libelle' => valeur], ordonne chronologiquement par l'appelant.
 */
function render_trend_chart(array $points): string {
    if (empty($points)) {
        return '<div class="empty-chart">Aucune donnee disponible pour le moment.</div>';
    }
    $values = array_values($points);
    $labels = array_keys($points);
    $count = count($values);
    $max = max($values) ?: 1;
    $w = 560; $h = 180; $padL = 10; $padR = 10; $padT = 14; $padB = 26;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;

    $stepX = $count > 1 ? $plotW / ($count - 1) : 0;
    $coords = [];
    foreach ($values as $i => $v) {
        $x = $padL + ($count > 1 ? $i * $stepX : $plotW / 2);
        $y = $padT + $plotH - ($max > 0 ? ($v / $max) * $plotH : 0);
        $coords[] = [$x, $y];
    }

    $linePoints = implode(' ', array_map(fn($c) => round($c[0], 1) . ',' . round($c[1], 1), $coords));
    $areaPoints = $linePoints . ' ' . round($padL + $plotW, 1) . ',' . round($padT + $plotH, 1) . ' ' . round($padL, 1) . ',' . round($padT + $plotH, 1);

    $dots = '';
    $labelsSvg = '';
    foreach ($coords as $i => $c) {
        $dots .= '<circle cx="' . round($c[0], 1) . '" cy="' . round($c[1], 1) . '" r="3.2" fill="var(--red)" />';
        if ($count <= 14 || $i % max(1, (int) ceil($count / 8)) === 0) {
            $labelsSvg .= '<text x="' . round($c[0], 1) . '" y="' . ($h - 6) . '" text-anchor="middle" class="trend-axis-label">' . htmlspecialchars((string) $labels[$i]) . '</text>';
        }
    }

    return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="trend-chart-svg">'
        . '<polyline points="' . $areaPoints . '" fill="var(--gray-100)" stroke="none" />'
        . '<polyline points="' . $linePoints . '" fill="none" stroke="var(--black)" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" />'
        . $dots . $labelsSvg
        . '</svg>';
}

function app_js(): string {
    return <<<'JS'
(function () {
    const container = document.getElementById('designations-container');
    if (!container) return;
    const template = document.getElementById('designation-template');
    const countLabel = document.getElementById('count-label');
    const btnAdd = document.getElementById('btn-add-designation');
    let counter = 0;

    function updateCount() {
        const count = container.querySelectorAll('.designation-card').length;
        countLabel.textContent = `Total : ${count} designation${count > 1 ? 's' : ''}`;
    }

    function renumber() {
        container.querySelectorAll('.designation-card').forEach((card, i) => {
            card.querySelector('.designation-title').textContent = `Designation N ${String(i + 1).padStart(2, '0')}`;
        });
    }

    // Desactive (et exclut de la validation/soumission) tous les champs d'un
    // bloc masque : c'est ce qui empechait le formulaire de se soumettre
    // lorsque le bloc "Manuel" restait cache avec des champs "required" vides.
    function setBlockEnabled(block, enabled) {
        block.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = !enabled;
        });
    }

    function syncBlockState(card) {
        const isManual = card.querySelector('.source-radio[value=manuel]').checked;
        setBlockEnabled(card.querySelector('.manual-block'), isManual);
        setBlockEnabled(card.querySelector('.stock-block'), !isManual);
    }

    function buildManualSeriesFields(card) {
        const qty = parseInt(card.querySelector('.manual-quantite').value, 10) || 0;
        const includeSeries = card.querySelector('.manual-include-series').checked;
        const wrap = card.querySelector('.series-fields');
        const idx = card.dataset.idx;
        const existing = Array.from(wrap.querySelectorAll('input')).map(i => i.value);
        wrap.innerHTML = '';
        if (includeSeries && qty >= 1) {
            for (let i = 0; i < qty; i++) {
                const field = document.createElement('div');
                field.className = 'field';
                const label = document.createElement('label');
                label.textContent = qty > 1 ? `N serie ${i + 1}` : 'N serie';
                const input = document.createElement('input');
                input.type = 'text';
                input.name = `designations[${idx}][manual_series][]`;
                input.value = existing[i] || '';
                field.appendChild(label);
                field.appendChild(input);
                wrap.appendChild(field);
            }
        }
        syncBlockState(card);
    }

    async function loadStockDesignations(select) {
        const res = await fetch('api_stock.php?action=list_designations');
        const json = await res.json();
        select.innerHTML = '<option value="">-- Choisir --</option>';
        (json.designations || []).forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            select.appendChild(opt);
        });
    }

    async function refreshStockSerials(card) {
        const idx = card.dataset.idx;
        const designation = card.querySelector('.stock-designation').value;
        const dispoLabel = card.querySelector('.dispo-label');
        const serialsWrap = card.querySelector('.stock-serials');
        serialsWrap.innerHTML = '';

        if (!designation) {
            dispoLabel.textContent = 'Disponible : -';
            return;
        }

        const [qtyRes, serialsRes] = await Promise.all([
            fetch(`api_stock.php?action=available_quantity&designation=${encodeURIComponent(designation)}`).then(r => r.json()),
            fetch(`api_stock.php?action=available_serials&designation=${encodeURIComponent(designation)}`).then(r => r.json()),
        ]);

        const dispo = qtyRes.quantite || 0;
        dispoLabel.textContent = `Disponible : ${dispo}`;

        const qty = parseInt(card.querySelector('.stock-quantite').value, 10) || 0;
        if (qty > dispo) {
            const warn = document.createElement('p');
            warn.className = 'warning';
            warn.textContent = `Quantite superieure au stock disponible (${dispo}) !`;
            serialsWrap.appendChild(warn);
            return;
        }

        const info = document.createElement('p');
        info.className = 'muted small';
        info.textContent = `Cochez exactement ${qty} numero(s) de serie parmi les disponibles :`;
        serialsWrap.appendChild(info);

        (serialsRes.serials || []).forEach(s => {
            const label = document.createElement('label');
            label.className = 'checkbox-line';
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.name = `designations[${idx}][stock_series][]`;
            input.value = s;
            input.addEventListener('change', () => enforceSerialLimit(card));
            label.appendChild(input);
            label.appendChild(document.createTextNode(' ' + s));
            serialsWrap.appendChild(label);
        });
    }

    function enforceSerialLimit(card) {
        const limit = parseInt(card.querySelector('.stock-quantite').value, 10) || 0;
        const boxes = card.querySelectorAll('.stock-serials input[type=checkbox]');
        const checked = Array.from(boxes).filter(b => b.checked).length;
        boxes.forEach(b => {
            if (!b.checked) b.disabled = checked >= limit;
        });
    }

    function attachCardEvents(card) {
        const manualBlock = card.querySelector('.manual-block');
        const stockBlock = card.querySelector('.stock-block');
        const radios = card.querySelectorAll('.source-radio');

        radios.forEach(r => r.addEventListener('change', () => {
            const isManual = card.querySelector('.source-radio[value=manuel]').checked;
            manualBlock.style.display = isManual ? '' : 'none';
            stockBlock.style.display = isManual ? 'none' : '';
            syncBlockState(card);
            if (!isManual) loadStockDesignations(card.querySelector('.stock-designation'));
        }));

        card.querySelector('.manual-quantite').addEventListener('input', () => buildManualSeriesFields(card));
        card.querySelector('.manual-include-series').addEventListener('change', () => buildManualSeriesFields(card));

        card.querySelector('.stock-designation').addEventListener('change', () => refreshStockSerials(card));
        card.querySelector('.stock-quantite').addEventListener('input', () => refreshStockSerials(card));

        card.querySelector('.btn-remove').addEventListener('click', () => {
            card.remove();
            renumber();
            updateCount();
        });

        buildManualSeriesFields(card);
        syncBlockState(card);
    }

    function addDesignation() {
        counter++;
        const idx = counter;
        const html = template.innerHTML
            .split('__IDX__').join(idx)
            .split('__NUM__').join(String(container.querySelectorAll('.designation-card').length + 1).padStart(2, '0'));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html;
        const card = wrapper.firstElementChild;
        card.dataset.idx = idx;
        container.appendChild(card);
        attachCardEvents(card);
        updateCount();
    }

    btnAdd.addEventListener('click', addDesignation);
    addDesignation();

    document.getElementById('decharge-form').addEventListener('submit', function (e) {
        const alertBox = document.getElementById('alert-box');
        alertBox.style.display = 'none';
        if (container.querySelectorAll('.designation-card').length === 0) {
            e.preventDefault();
            alertBox.style.display = 'block';
            alertBox.textContent = 'Ajoutez au moins une designation avant de generer le PDF.';
        }
    });
})();
JS;
}
