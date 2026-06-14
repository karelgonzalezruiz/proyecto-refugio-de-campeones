<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Refugio de los Campeones</title>

    <style>
        :root {
            --gold: #c9a85b;
            --gold-light: #f3d88b;
            --gold-dark: #6f4d1d;
            --gold-soft: rgba(201, 168, 91, .42);
            --dark: #050505;
            --panel: rgba(8, 8, 6, .92);
            --panel-strong: rgba(10, 9, 6, .97);
            --card-surface: linear-gradient(145deg, rgba(34, 28, 18, .96), rgba(8, 7, 5, .96));
            --card-surface-soft: linear-gradient(145deg, rgba(43, 35, 22, .96), rgba(11, 9, 7, .96));
            --weapon: #d85bc6;
            --object: #48d784;
            --danger: #b43630;
            --danger-soft: rgba(180, 54, 48, .24);
            --success: #54cf86;
            --warning: #d5a642;
            --text: #f2e3bd;
            --muted: #cab98e;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            margin: 0;
            overflow: hidden;
            background: #030303;
            color: var(--text);
            font-family: Georgia, "Times New Roman", serif;
        }

        button {
            font-family: inherit;
            cursor: pointer;
        }

        .game-root {
            position: relative;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            background: #030303;
        }

        .refuge-scene {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(to bottom, rgba(0,0,0,.05), rgba(0,0,0,.38)),
                radial-gradient(circle at center, rgba(214, 163, 61, .08), rgba(0,0,0,.34)),
                url("{{ asset('images/refugio/fondo.png') }}");
            background-size: cover;
            background-position: center;
            transition: filter .22s ease, transform .22s ease;
        }

        body.panel-open .refuge-scene,
        body.modal-open .refuge-scene {
            filter: blur(3px) brightness(.58);
            transform: scale(1.01);
        }

        .top-hud {
            position: absolute;
            top: 16px;
            left: 22px;
            right: 22px;
            z-index: 60;
            display: grid;
            grid-template-columns: minmax(250px, 1fr) minmax(360px, 2fr) minmax(250px, 1fr);
            gap: 16px;
            align-items: start;
            pointer-events: none;
        }

        .hud-card,
        .status-banner {
            border: 1px solid rgba(201, 168, 91, .56);
            border-radius: 12px;
            background: rgba(0, 0, 0, .62);
            box-shadow: 0 0 22px rgba(0,0,0,.72);
            backdrop-filter: blur(6px);
            pointer-events: auto;
        }

        .hud-card {
            padding: 11px 15px;
            min-height: 56px;
            text-align: center;
        }

        .hud-card.right {
            text-align: center;
        }

        .hud-label {
            display: block;
            margin-bottom: 4px;
            color: var(--gold-light);
            font-size: .76rem;
            font-weight: 900;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }

        .hud-value {
            color: var(--text);
            font-size: .92rem;
            line-height: 1.24;
        }

        .status-banner {
            align-self: start;
            justify-self: center;
            width: min(700px, 100%);
            padding: 13px 18px;
            color: var(--gold-light);
            text-align: center;
            line-height: 1.35;
        }

        .door-hotspot {
            position: absolute;
            z-index: 35;
            left: 39.0%;
            top: 9.8%;
            width: 21.5%;
            height: 45.7%;
            border: 2px solid transparent;
            border-radius: 34px 34px 18px 18px;
            background: transparent;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
        }

        .door-hotspot:hover {
            border-color: transparent;
            background: transparent;
            box-shadow: none;
        }

        /*
            Estos cofres son hotspots porque el fondo nuevo ya trae los cofres integrados.
            Si vuelves a usar cofres PNG separados, esta sección debe cambiarse.
        */
        .chest-hotspot {
            position: absolute;
            z-index: 48;
            border: 3px solid transparent;
            border-radius: 18px;
            background: transparent;
            padding: 0;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease, transform .16s ease;
        }

        .chest-hotspot::after {
            content: "";
            position: absolute;
            left: 8%;
            right: 8%;
            bottom: -8px;
            height: 4px;
            border-radius: 999px;
            opacity: 0;
            transition: opacity .16s ease, box-shadow .16s ease;
        }

        .chest-hotspot:hover {
            transform: none;
        }

        .weapon-chest {
            left: 5.8%;
            top: 40.6%;
            width: 11.9%;
            height: 10.0%;
        }

        .weapon-chest:hover {
            border-color: transparent;
            background: transparent;
            box-shadow: none;
        }

        .weapon-chest:hover::after {
            opacity: 0;
            background: transparent;
            box-shadow: none;
        }

        .object-chest {
            right: 8.2%;
            top: 40.1%;
            width: 12.4%;
            height: 10.8%;
        }

        .object-chest:hover {
            border-color: transparent;
            background: transparent;
            box-shadow: none;
        }

        .object-chest:hover::after {
            opacity: 0;
            background: transparent;
            box-shadow: none;
        }

        .hero {
            position: absolute;
            z-index: 42;
            border: 0;
            background: transparent;
            padding: 0;
            width: clamp(135px, 12vw, 225px);
            height: clamp(245px, 36vh, 430px);
            transition: transform .16s ease, filter .16s ease;
        }

        .hero:hover {
            transform: translateY(-6px) scale(1.015);
            filter: drop-shadow(0 0 18px rgba(243,216,139,.38));
        }

        .hero.assignment-target {
            filter: drop-shadow(0 0 22px rgba(243,216,139,.70));
        }

        .hero.recently-updated {
            animation: heroPulse 1.05s ease;
        }

        @keyframes heroPulse {
            0% { filter: drop-shadow(0 0 0 rgba(243,216,139,0)); }
            35% { filter: drop-shadow(0 0 30px rgba(243,216,139,.95)); }
            100% { filter: drop-shadow(0 0 0 rgba(243,216,139,0)); }
        }

        .hero img.hero-model {
            position: absolute;
            left: 50%;
            bottom: 70px;
            transform: translateX(-50%);
            max-height: calc(100% - 72px);
            max-width: 115%;
            object-fit: contain;
            pointer-events: none;
        }

        .hero.elara {
            left: 24.5%;
            top: 30%;
        }

        .hero.kael {
            left: 11.5%;
            top: 47%;
        }

        .hero.rin {
            right: 24.5%;
            top: 30%;
        }

        .hero.natsu {
            right: 11%;
            top: 47%;
            width: clamp(165px, 14vw, 250px);
        }

        .hero-plate {
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 110%;
            min-height: 76px;
            padding: 8px 10px;
            border: 1px solid rgba(201,168,91,.72);
            border-radius: 13px;
            background: var(--card-surface);
            box-shadow: 0 0 20px rgba(0,0,0,.78);
            pointer-events: none;
            text-align: center;
        }

        .hero-name {
            display: block;
            color: var(--gold-light);
            font-size: .96rem;
            font-weight: 900;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }

        .hero-meta {
            display: block;
            color: var(--muted);
            font-size: .74rem;
            line-height: 1.2;
        }

        .xp-bar {
            height: 6px;
            margin: 5px auto 4px;
            border-radius: 99px;
            background: rgba(255,255,255,.13);
            overflow: hidden;
        }

        .xp-bar span {
            display: block;
            height: 100%;
            width: 0%;
            border-radius: 99px;
            background: linear-gradient(to right, #906828, var(--gold-light));
            box-shadow: 0 0 10px rgba(243,216,139,.6);
        }

        .stars {
            color: #ffc84a;
            text-shadow: 0 0 6px #000;
            letter-spacing: 1px;
        }

        .corner-form,
        .corner-btn {
            position: absolute;
            z-index: 70;
        }

        .corner-form {
            left: 50%;
            bottom: 20px;
            transform: translateX(-50%);
        }

        .corner-form .small-btn {
            min-width: 170px;
            border-color: rgba(243,216,139,.88);
            background:
                linear-gradient(to bottom, rgba(150, 35, 24, .96), rgba(70, 17, 13, .98));
            color: #f8df9c;
            box-shadow:
                0 0 24px rgba(201,168,91,.28),
                inset 0 0 12px rgba(0,0,0,.45);
        }

        .corner-form .small-btn:hover {
            background:
                linear-gradient(to bottom, rgba(176, 47, 32, .98), rgba(89, 21, 15, .98));
            box-shadow:
                0 0 30px rgba(243,216,139,.38),
                inset 0 0 12px rgba(0,0,0,.45);
        }

        .corner-btn {
            right: 22px;
            bottom: 22px;
        }

        .small-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 118px;
            border: 1px solid rgba(201,168,91,.72);
            border-radius: 10px;
            background: rgba(0,0,0,.62);
            color: var(--gold-light);
            padding: 10px 16px;
            font-weight: 900;
            letter-spacing: 1px;
            line-height: 1.15;
            text-align: center;
            text-transform: uppercase;
            box-shadow: 0 0 18px rgba(0,0,0,.7);
            transition: transform .16s ease, background .16s ease, box-shadow .16s ease;
        }

        .small-btn:hover {
            transform: translateY(-2px);
            background: rgba(201,168,91,.15);
            box-shadow: 0 0 22px rgba(201,168,91,.25);
        }

        .small-btn.danger {
            border-color: rgba(180,54,48,.72);
            color: #ffd5d0;
            background: rgba(100,22,18,.72);
        }

        .small-btn.danger:hover {
            background: rgba(150,32,28,.86);
            box-shadow: 0 0 22px rgba(180,54,48,.34);
        }

        .backdrop {
            position: fixed;
            inset: 0;
            z-index: 210;
            display: none;
            background: rgba(0,0,0,.58);
            backdrop-filter: blur(5px);
        }

        .backdrop.open {
            display: block;
        }

        .side-panel {
            position: fixed;
            top: 0;
            bottom: 0;
            width: min(430px, 94vw);
            z-index: 260;
            overflow-y: auto;
            padding: 22px;
            background:
                linear-gradient(to bottom, rgba(17,15,10,.98), rgba(4,4,3,.98));
            border: 1px solid rgba(201,168,91,.55);
            box-shadow: 0 0 45px rgba(0,0,0,.92);
            transition: transform .22s ease;
        }

        .side-panel.left {
            left: 0;
            transform: translateX(-105%);
            border-left: 0;
            border-radius: 0 18px 18px 0;
        }

        .side-panel.right {
            right: 0;
            transform: translateX(105%);
            border-right: 0;
            border-radius: 18px 0 0 18px;
        }

        .side-panel.open {
            transform: translateX(0);
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .panel-title {
            margin: 0;
            color: var(--gold-light);
            font-size: 1.25rem;
            font-weight: 900;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .close-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 88px;
            border: 1px solid rgba(201,168,91,.66);
            border-radius: 8px;
            background: rgba(0,0,0,.35);
            color: var(--gold-light);
            padding: 7px 10px;
            text-align: center;
        }

        .panel-help {
            margin: 0 0 15px;
            color: var(--muted);
            font-size: .9rem;
            line-height: 1.35;
        }

        .pick-card {
            display: grid;
            grid-template-columns: 82px 1fr;
            gap: 10px;
            align-items: center;
            width: 100%;
            min-height: 82px;
            margin-bottom: 10px;
            padding: 10px 12px;
            border: 1px solid rgba(201,168,91,.22);
            border-radius: 14px;
            background:
                radial-gradient(circle at 50% 0%, rgba(243,216,139,.08), transparent 42%),
                linear-gradient(145deg, rgba(30, 25, 16, .96), rgba(8, 7, 5, .97));
            color: var(--text);
            text-align: center;
            transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease, background .16s ease;
        }

        .pick-card:hover {
            transform: translateY(-2px);
            border-color: rgba(243,216,139,.70);
            background:
                radial-gradient(circle at 50% 0%, rgba(243,216,139,.14), transparent 44%),
                linear-gradient(145deg, rgba(42, 34, 21, .97), rgba(12, 10, 7, .97));
            box-shadow: 0 0 18px rgba(201,168,91,.24);
        }

        .pick-card.weapon {
            border-left: 5px solid var(--weapon);
        }

        .pick-card.object {
            border-left: 5px solid var(--object);
        }

        .pick-art {
            width: 72px;
            height: 72px;
            justify-self: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1px solid rgba(201,168,91,.16);
            border-radius: 12px;
            background:
                radial-gradient(circle at center, rgba(243,216,139,.10), rgba(0,0,0,.18) 62%),
                rgba(0,0,0,.20);
        }

        .pick-img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            transform: none;
            filter: drop-shadow(0 0 8px rgba(0,0,0,.72));
        }

        .pick-img-daga,
        .pick-img-espada_basica,
        .pick-img-arco_simple,
        .pick-img-baston_magico {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transform: none;
        }

        .pick-content {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .empty-art {
            color: var(--gold-light);
            font-size: 1.65rem;
            font-weight: 900;
            line-height: 1;
        }

        .pick-card h3 {
            margin: 0 0 4px;
            color: var(--gold-light);
            font-size: 1.02rem;
            letter-spacing: .4px;
        }

        .pick-card p {
            margin: 0;
            color: var(--muted);
            font-size: .82rem;
            line-height: 1.25;
        }

        .mission-modal {
            position: fixed;
            inset: 0;
            z-index: 300;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 14px;
        }

        .mission-modal.open {
            display: flex;
        }

        .mission-shell {
            width: min(1220px, 94vw);
            height: min(760px, 90vh);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border: 2px solid rgba(201,168,91,.78);
            border-radius: 22px;
            background:
                linear-gradient(to bottom, rgba(18, 15, 9, .985), rgba(5,5,4,.985));
            box-shadow: 0 0 78px rgba(0,0,0,.96);
        }

        .mission-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 14px 22px;
            border-bottom: 1px solid rgba(201,168,91,.38);
            flex: 0 0 auto;
        }

        .mission-header h2 {
            margin: 0;
            color: var(--gold-light);
            font-size: 1.52rem;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .mission-header-main {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .mission-stepper {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .step-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 104px;
            padding: 6px 10px;
            border: 1px solid rgba(201,168,91,.38);
            border-radius: 999px;
            color: rgba(242,227,189,.74);
            background: rgba(0,0,0,.28);
            font-size: .72rem;
            font-weight: 900;
            letter-spacing: .9px;
            text-transform: uppercase;
        }

        .step-badge.active {
            border-color: rgba(243,216,139,.82);
            color: #1b1408;
            background: linear-gradient(to bottom, var(--gold-light), var(--gold));
            box-shadow: 0 0 18px rgba(201,168,91,.24);
        }

        .mission-body {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            padding: 18px 20px 0;
        }

        .mission-step {
            display: none;
            flex: 1 1 auto;
            min-height: 0;
            flex-direction: column;
        }

        .mission-step.active {
            display: flex;
        }

        .mission-step-note {
            margin: 0 0 14px;
            color: var(--muted);
            font-size: .95rem;
            line-height: 1.35;
        }

        .mission-top {
            display: grid;
            grid-template-columns: .68fr 1.32fr;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            border: 1px solid rgba(201,168,91,.35);
            border-radius: 18px;
        }

        .mission-list {
            padding: 14px 16px;
            overflow-y: auto;
            border-right: 1px solid rgba(201,168,91,.32);
        }

        .mission-option {
            position: relative;
            display: block;
            width: 100%;
            margin-bottom: 10px;
            padding: 10px 13px 10px 14px;
            border: 1px solid rgba(255,255,255,.13);
            border-left: 6px solid rgba(201,168,91,.42);
            border-radius: 13px;
            background: var(--card-surface);
            color: var(--text);
            text-align: left;
            transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease, opacity .16s ease, filter .16s ease;
        }

        .mission-option:not(:disabled):hover {
            transform: translateY(-2px);
            border-color: var(--gold-light);
            box-shadow: 0 0 18px rgba(201,168,91,.24);
        }

        .mission-option:disabled {
            cursor: not-allowed;
        }

        .mission-option.selected {
            border-color: var(--gold-light);
            box-shadow: 0 0 26px rgba(243,216,139,.38);
        }

        .mission-option.available {
            border-left-color: var(--success);
        }

        .mission-option.available h3 {
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 4px;
            text-decoration-color: var(--success);
        }

        .mission-option.risky {
            border-left-color: var(--warning);
        }

        .mission-option.risky h3 {
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 4px;
            text-decoration-color: var(--warning);
        }

        .mission-option.locked,
        .mission-option.no-team {
            opacity: .48;
            filter: grayscale(.42);
        }

        .mission-option.locked {
            border-left-color: var(--danger);
        }

        .mission-option h3 {
            margin: 0 0 5px;
            color: var(--gold-light);
            font-size: 1rem;
        }

        .mission-option p {
            margin: 2px 0;
            color: var(--muted);
            font-size: .82rem;
        }

        .mission-state-tag {
            display: inline-block;
            margin-top: 7px;
            padding: 4px 9px;
            border-radius: 999px;
            border: 1px solid rgba(201,168,91,.42);
            color: var(--text);
            background: rgba(0,0,0,.35);
            font-size: .70rem;
            font-weight: 900;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        .mission-preview {
            position: relative;
            min-height: 100%;
            background-size: cover;
            background-position: center;
            overflow: hidden;
        }

        .mission-preview::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(to top, rgba(0,0,0,.58), rgba(0,0,0,.03)),
                radial-gradient(circle at center, rgba(243,216,139,.035), rgba(0,0,0,.12));
            pointer-events: none;
        }

        .mission-info {
            position: absolute;
            left: 20px;
            right: 20px;
            bottom: 18px;
            z-index: 2;
            padding: 15px 17px;
            border: 1px solid rgba(201,168,91,.58);
            border-radius: 16px;
            background: rgba(0,0,0,.58);
            backdrop-filter: blur(4px);
        }

        .mission-info h3 {
            margin: 0 0 8px;
            color: var(--gold-light);
            font-size: 1.52rem;
        }

        .mission-info p {
            margin: 4px 0;
            color: var(--text);
            line-height: 1.34;
        }

        .hero-selector {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 13px;
            min-height: 0;
        }

        .team-step-selector {
            flex: 1 1 auto;
            min-height: 0;
        }

        .portrait-card {
            position: relative;
            border: 2px solid rgba(255,255,255,.14);
            border-radius: 16px;
            overflow: hidden;
            background: var(--card-surface);
            color: var(--text);
            text-align: left;
            transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease, opacity .16s ease;
        }

        .portrait-card:hover {
            transform: translateY(-3px);
            border-color: var(--gold);
            box-shadow: 0 0 18px rgba(201,168,91,.24);
        }

        .portrait-card.selected {
            border: 5px solid var(--gold-light);
            box-shadow:
                0 0 0 2px rgba(0,0,0,.85),
                0 0 32px rgba(243,216,139,.68),
                inset 0 0 18px rgba(243,216,139,.12);
            transform: translateY(-3px);
        }

        .portrait-card.selected::after {
            content: "SELECCIONADO";
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 3;
            padding: 4px 7px;
            border-radius: 999px;
            background: rgba(201,168,91,.92);
            color: #1b1408;
            font-size: .62rem;
            font-weight: 900;
            letter-spacing: .7px;
        }

        .portrait-card.warning {
            border-color: rgba(180,54,48,.88);
            box-shadow: 0 0 20px rgba(180,54,48,.36);
        }

        .portrait-img-wrap {
            height: 132px;
            background:
                radial-gradient(circle at center, rgba(243,216,139,.20), rgba(0,0,0,.70)),
                linear-gradient(145deg, rgba(50,39,24,.92), rgba(10,9,7,.96));
            border-bottom: 1px solid rgba(201,168,91,.25);
            overflow: hidden;
        }

        .team-step-selector .portrait-card {
            display: flex;
            flex-direction: column;
            min-height: 430px;
        }

        .team-step-selector .portrait-img-wrap {
            flex: 1 1 auto;
            height: auto;
            min-height: 260px;
        }

        .portrait-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: top center;
            display: block;
        }

        .portrait-body {
            display: block;
            padding: 10px 11px 12px;
        }

        .portrait-name {
            display: block;
            color: var(--gold-light);
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .portrait-detail {
            display: block;
            color: var(--muted);
            font-size: .78rem;
            line-height: 1.28;
        }

        .mission-footer {
            flex: 0 0 auto;
            z-index: 4;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 12px;
            padding: 12px 0 14px;
            border-top: 1px solid rgba(201,168,91,.30);
            background: linear-gradient(to bottom, rgba(10,9,6,.84), rgba(5,5,4,.98));
        }

        .mission-summary {
            color: var(--text);
            line-height: 1.35;
        }

        .mission-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        .state-pill {
            display: inline-block;
            margin-top: 4px;
            padding: 4px 9px;
            border-radius: 999px;
            font-size: .76rem;
            font-weight: 900;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .state-recomendada {
            color: #deffe8;
            border: 1px solid rgba(84,207,134,.45);
            background: rgba(84,207,134,.18);
        }

        .state-riesgosa {
            color: #fff0c9;
            border: 1px solid rgba(213,166,66,.48);
            background: rgba(213,166,66,.18);
        }

        .state-bloqueada,
        .state-sin-equipo {
            color: #ffd4d0;
            border: 1px solid rgba(180,54,48,.48);
            background: rgba(180,54,48,.18);
        }

        .primary-btn,
        .secondary-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-radius: 12px;
            padding: 12px 22px;
            font-weight: 900;
            letter-spacing: 1px;
            line-height: 1.15;
            text-transform: uppercase;
            transition: transform .16s ease, filter .16s ease, background .16s ease, box-shadow .16s ease;
        }

        .primary-btn {
            border: 1px solid rgba(201,168,91,.85);
            background: linear-gradient(to bottom, var(--gold-light), var(--gold));
            color: #1b1408;
            box-shadow: 0 0 22px rgba(201,168,91,.24);
        }

        .secondary-btn {
            border: 1px solid rgba(201,168,91,.54);
            background: rgba(0,0,0,.40);
            color: var(--gold-light);
        }

        .primary-btn:hover,
        .secondary-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        .primary-btn:disabled,
        .secondary-btn:disabled {
            opacity: .48;
            cursor: not-allowed;
            transform: none;
            filter: grayscale(.5);
        }

        .mission-start-btn {
            min-width: 220px;
            border: 2px solid rgba(201,168,91,.82);
            background:
                linear-gradient(to bottom, rgba(130, 29, 20, .96), rgba(64, 17, 13, .98));
            color: #f8df9c;
            box-shadow: 0 0 24px rgba(201,168,91,.20), inset 0 0 12px rgba(0,0,0,.45);
        }

        .mission-start-btn:not(:disabled):hover {
            background:
                linear-gradient(to bottom, rgba(156, 39, 28, .98), rgba(80, 19, 14, .98));
            box-shadow: 0 0 30px rgba(201,168,91,.34), inset 0 0 12px rgba(0,0,0,.45);
        }

        .start-overlay {
            position: fixed;
            inset: 0;
            z-index: 700;
            display: {{ isset($resultado) ? 'none' : 'block' }};
            overflow: hidden;
            background: #030303;
        }

        .start-stage {
            position: absolute;
            inset: 0;
            overflow: hidden;
        }

        .start-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
            user-select: none;
            pointer-events: none;
        }

        .start-click-enter {
            position: absolute;
            left: var(--start-button-left, 30.8%);
            top: var(--start-button-top, 79.4%);
            width: var(--start-button-width, 38.4%);
            height: var(--start-button-height, 11.2%);
            border: 0;
            border-radius: 16px;
            background: transparent;
            cursor: pointer;
        }

        .start-click-enter:hover {
            outline: none;
            box-shadow: none;
        }

        .result-overlay {
            position: fixed;
            inset: 0;
            z-index: 600;
            display: {{ isset($resultado) ? 'block' : 'none' }};
            background:
                linear-gradient(to bottom, rgba(0,0,0,.15), rgba(0,0,0,.50)),
                var(--result-bg, #050505);
            background-size: cover;
            background-position: center;
            cursor: pointer;
        }

        .result-victoria .result-overlay {
            background:
                linear-gradient(to bottom, rgba(0,0,0,.03), rgba(0,0,0,.16)),
                var(--result-bg, #050505);
            background-size: cover;
            background-position: center;
        }

        /* result-box: bloque de texto compacto, sin fondo ni borde, centrado en el pergamino */
        .result-box {
            position: absolute;
            left: var(--result-box-left, 50%);
            top: var(--result-box-top, 50%);
            transform: translate(-50%, -50%);
            width: var(--result-box-width, min(44vw, 700px));
            max-width: calc(100vw - 48px);
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
            text-align: center;
            cursor: default;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .result-derrota { --result-box-top: 54%; --result-box-left: 50%; --result-box-width: min(34vw, 560px); }
        .result-m1 { --result-box-top: 50%; --result-box-left: 50.2%; --result-box-width: min(25vw, 460px); --result-font-size: clamp(.86rem, .95vw, 1.08rem); }
        .result-m2 { --result-box-top: 46.2%; --result-box-left: 50%; --result-box-width: min(31vw, 560px); --result-font-size: clamp(.9rem, 1vw, 1.14rem); }
        .result-m3 { --result-box-top: 47.9%; --result-box-left: 49.8%; --result-box-width: min(27vw, 500px); --result-font-size: clamp(.86rem, .94vw, 1.06rem); }
        .result-m4 { --result-box-top: 46.2%; --result-box-left: 49.8%; --result-box-width: min(26vw, 480px); --result-font-size: clamp(.84rem, .92vw, 1.04rem); }
        .result-m5 { --result-box-top: 47.5%; --result-box-left: 50%; --result-box-width: min(34vw, 620px); --result-font-size: clamp(.92rem, 1.02vw, 1.16rem); }
        .result-m6 { --result-box-top: 47.5%; --result-box-left: 50%; --result-box-width: min(33vw, 600px); --result-font-size: clamp(.66rem, .74vw, .86rem); }

        .result-title {
            margin: 0 0 12px;
            color: var(--gold-light);
            font-size: clamp(2.7rem, 7vw, 6rem);
            letter-spacing: 8px;
            text-transform: uppercase;
            text-shadow: 0 0 22px rgba(201,168,91,.55), 0 5px 14px #000;
        }

        .result-title.defeat {
            color: #ffb0a8;
            text-shadow: 0 0 22px rgba(180,54,48,.62), 0 5px 14px #000;
        }

        .result-message {
            max-width: 100%;
            margin: 0;
            color: #1e0e02;
            font-size: clamp(.98rem, 1.18vw, 1.32rem);
            line-height: 1.6;
            font-weight: 600;
            text-align: center;
            text-wrap: pretty;
        }

        .result-victoria .result-box {
            gap: clamp(5px, .65vw, 10px);
        }

        .result-victoria .result-message {
            color: #321706;
            font-family: Georgia, "Times New Roman", serif;
            font-size: var(--result-font-size, clamp(.9rem, 1vw, 1.14rem));
            line-height: 1.55;
            font-weight: 700;
            letter-spacing: .01em;
            text-shadow: 0 1px 0 rgba(255, 239, 194, .34);
        }

        .result-victoria .result-message-line {
            display: block;
        }

        .result-victoria .result-message-line + .result-message-line {
            margin-top: .32em;
        }

        /* Rey Demonio (m6): mensaje largo, mas interlineado para que no se sobrepongan las letras. */
        .result-m6 .result-message {
            line-height: 1.95;
        }

        .result-m6 .result-message-line + .result-message-line {
            margin-top: .65em;
        }

        .result-victoria .result-level-up {
            color: #4b2a0d;
            font-size: calc(var(--result-font-size, 1rem) * .92);
            font-style: italic;
            line-height: 1.25;
        }

        .result-derrota .result-message {
            font-size: clamp(.78rem, .9vw, .98rem);
            line-height: 1.85;
        }

        .result-hint {
            display: none;
        }

        .result-stats {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin: 2px 0 4px;
        }

        .stat-pill {
            padding: 5px 11px;
            border: 1px solid rgba(100,60,10,.40);
            border-radius: 999px;
            background: rgba(240,210,150,.60);
            color: #1e0e02;
            font-size: .82rem;
            font-weight: 700;
            text-shadow: none;
        }

        .result-victoria .result-stats {
            gap: 6px;
            margin: 0;
        }

        .result-victoria .stat-pill {
            padding: 4px 10px;
            border-color: rgba(86, 48, 12, .38);
            background: rgba(230, 199, 134, .48);
            color: #351b09;
            font-size: clamp(.7rem, .72vw, .8rem);
            font-family: Georgia, "Times New Roman", serif;
        }

        .result-victoria .result-continue-btn {
            min-width: 140px;
            padding: 8px 18px;
            border: 1px solid rgba(89, 49, 15, .72);
            border-radius: 8px;
            background: linear-gradient(to bottom, #74401c, #3b1e0d);
            color: #f4dfaa;
            font-family: Georgia, "Times New Roman", serif;
            font-size: .78rem;
            letter-spacing: .08em;
            box-shadow: 0 2px 8px rgba(44, 20, 5, .34);
        }

        .result-victoria .result-continue-btn:hover {
            background: linear-gradient(to bottom, #8b5126, #482511);
        }

        .toast-error {
            position: fixed;
            left: 50%;
            top: 86px;
            transform: translateX(-50%);
            z-index: 650;
            width: min(560px, 92vw);
            padding: 14px 18px;
            border: 1px solid rgba(180,54,48,.72);
            border-radius: 14px;
            background: rgba(78, 15, 13, .90);
            color: #ffe1dc;
            box-shadow: 0 0 28px rgba(0,0,0,.82);
            text-align: center;
        }

        .hidden-form {
            display: none;
        }

        @media (max-width: 1400px) {
            .result-derrota {
                --result-box-top: 59%;
                --result-box-width: min(46vw, 620px);
            }
        }

        @media (max-width: 1100px) {
            .top-hud {
                grid-template-columns: 1fr;
            }

            .hud-card.right {
                text-align: center;
            }

            .status-banner {
                width: 100%;
            }

            .hero {
                width: 145px;
                height: 285px;
            }

            .mission-shell {
                height: min(900px, 94vh);
                overflow-y: auto;
            }

            .mission-header-main {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .mission-top {
                grid-template-columns: 1fr;
                min-height: 620px;
            }

            .mission-list {
                border-right: 0;
                border-bottom: 1px solid rgba(201,168,91,.32);
                max-height: 260px;
            }

            .mission-preview {
                min-height: 330px;
            }

            .hero-selector {
                grid-template-columns: repeat(2, 1fr);
            }

            .team-step-selector .portrait-card {
                min-height: 380px;
            }

            .result-derrota .result-box {
                --result-box-width: min(62vw, 620px);
            }

            .result-derrota .result-message {
                font-size: clamp(.92rem, 1.4vw, 1.06rem);
                line-height: 1.52;
            }
        }

        @media (max-width: 760px) {
            body {
                overflow: auto;
            }

            .game-root {
                min-height: 1180px;
                height: 1180px;
            }

            .hero-selector {
                grid-template-columns: 1fr;
            }

            .mission-footer {
                flex-direction: column;
                align-items: stretch;
            }

            .primary-btn {
                width: 100%;
            }

            .pick-card {
                grid-template-columns: 68px 1fr;
                gap: 10px;
                min-height: 78px;
            }

            .pick-art,
            .pick-img {
                width: 56px;
                height: 56px;
            }

            .pick-img-daga,
            .pick-img-espada_basica,
            .pick-img-arco_simple,
            .pick-img-baston_magico {
                width: 50px;
                height: 50px;
            }

            .result-derrota {
                --result-box-width: min(84vw, 560px);
                --result-box-left: 50%;
                --result-box-top: 58%;
            }

            .result-m1,
            .result-m2,
            .result-m3,
            .result-m4,
            .result-m5,
            .result-m6 {
                --result-font-size: clamp(.72rem, 2.7vw, .92rem);
            }
        }
    </style>
</head>

@php
    $armasIniciales = $armasSeleccionadas ?? [];
    $objetosIniciales = $objetosSeleccionados ?? [];
    $misionInicial = $misionSeleccionada ?? null;

    $imagenesPersonajes = [
        'Elara' => 'elara.png',
        'Kael' => 'kael.png',
        'Rin' => 'rin.png',
        'Natsu' => 'natsu.png',
    ];

    $retratosPersonajes = [
        'Elara' => 'elara_retrato.png',
        'Kael' => 'kael_retrato.png',
        'Rin' => 'rin_retrato.png',
        'Natsu' => 'natsu_retrato.png',
    ];

    $clasesPersonajes = [
        'Elara' => 'elara',
        'Kael' => 'kael',
        'Rin' => 'rin',
        'Natsu' => 'natsu',
    ];

    $imagenesMisiones = [
        'm1' => 'mision_rata_gigante.png',
        'm2' => 'mision_duende.png',
        'm3' => 'mision_goblin_guerrero.png',
        'm4' => 'mision_hombre_lobo.png',
        'm5' => 'mision_demonio_menor.png',
        'm6' => 'mision_rey_demonio.png',
    ];

    $imagenesVictorias = [
        'm1' => 'victoria_rata_gigante.png',
        'm2' => 'victoria_duende.png',
        'm3' => 'victoria_goblin_guerrero.png',
        'm4' => 'victoria_hombre_lobo.png',
        'm5' => 'victoria_demonio_menor.png',
        'm6' => 'victoria_rey_demonio.png',
    ];

    $misionResultado = $misionSeleccionada ?? $misionInicial ?? 'm1';
    $esVictoria = ($resultadoCombate ?? '') === 'victoria';

    $fondoResultado = $esVictoria
        ? asset('images/victorias/' . ($imagenesVictorias[$misionResultado] ?? 'victoria_rata_gigante.png'))
        : asset('images/resultados/derrota.png');

    // Quitar la primera oración del mensaje de Prolog (evaluación de misión).
    // El relato de combate empieza siempre después del primer ". " que cierra esa frase.
    $mensajeLimpio = $resultado ?? '';
    if ($mensajeLimpio !== '') {
        $corte = strpos($mensajeLimpio, '. ');
        if ($corte !== false) {
            $mensajeLimpio = trim(substr($mensajeLimpio, $corte + 2));
        }
    }

    // Mensaje de derrota: quitamos los guiones bajos de los identificadores
    // (arco_simple -> arco simple) para que no parezca que las letras quedan tapadas.
    $mensajeDerrota = trim(str_replace('_', ' ', $mensajeLimpio));

    $lineasVictoria = [];
    if ($esVictoria && $mensajeLimpio !== '') {
        $mensajeVictoria = preg_replace('/\s*XP ganada:\s*\d+\.\s*$/i', '', $mensajeLimpio);
        $mensajeVictoria = str_replace('_', ' ', trim($mensajeVictoria));
        $lineasVictoria = array_values(array_filter(
            preg_split('/(?<=\.)\s+(?=[A-ZÁÉÍÓÚÑ])/u', $mensajeVictoria) ?: []
        ));
    }
@endphp

<body style="--result-bg: url('{{ $fondoResultado }}')" class="{{ isset($resultado) ? ($esVictoria ? 'result-victoria result-' . $misionResultado : 'result-derrota') : '' }}">
<div class="game-root">
    <section class="refuge-scene"></section>

    @if(session('error'))
        <div class="toast-error">{{ session('error') }}</div>
    @endif

    <header class="top-hud">
        <div class="hud-card">
            <span class="hud-label">Preparación</span>
            <span class="hud-value" id="prepHud">Equipa armas y artilugios antes de cruzar la puerta.</span>
        </div>

        <div class="status-banner" id="statusText">
            Abre un cofre, elige un ítem y luego haz clic en un héroe para asignarlo.
        </div>

        <div class="hud-card right">
            <span class="hud-label">Misión actual</span>
            <span class="hud-value" id="missionHud">ninguna</span>
        </div>
    </header>

    <button class="door-hotspot" type="button" onclick="openMissions()" title="Puerta de misiones"></button>

    <button class="chest-hotspot weapon-chest" type="button" onclick="openPanel('weapons')" title="Cofre de armas"></button>
    <button class="chest-hotspot object-chest" type="button" onclick="openPanel('objects')" title="Cofre de artilugios"></button>

    @foreach($personajes as $nombre => $datos)
        @php
            $nivel = $nivelesPersonajes[$nombre] ?? 1;
            $xpNivel = $xpActualNivel[$nombre] ?? 0;
            $xpPercent = min(100, max(0, ($xpNivel / 500) * 100));
            $img = $imagenesPersonajes[$nombre] ?? strtolower($nombre) . '.png';
            $clase = $clasesPersonajes[$nombre] ?? strtolower($nombre);
        @endphp

        <button class="hero {{ $clase }}" type="button" data-character="{{ $nombre }}" onclick="clickCharacter('{{ $nombre }}')">
            <img class="hero-model" src="{{ asset('images/personajes/' . $img) }}" alt="{{ $nombre }}">

            <div class="hero-plate" id="info_{{ $nombre }}">
                <span class="hero-name">{{ $nombre }}</span>
                <span class="hero-meta">
                    <span class="stars">{{ str_repeat('★', $nivel) }}</span>
                    Nivel {{ $nivel }} | XP {{ $xpNivel }}/500
                </span>
                <div class="xp-bar"><span style="width: {{ $xpPercent }}%"></span></div>
                <span class="hero-meta">Arma: ninguna | Objeto: ninguno</span>
            </div>
        </button>
    @endforeach

    <form class="corner-form" action="{{ route('juego.reiniciar') }}" method="POST">
        @csrf
        <button class="small-btn" type="submit">Reiniciar</button>
    </form>

    <div class="backdrop" id="backdrop" onclick="cancelAndClose()"></div>

    <aside class="side-panel left" id="weaponsPanel">
        <div class="panel-head">
            <h2 class="panel-title">Cofre de armas</h2>
            <button class="close-btn" type="button" onclick="cancelAndClose()">Cerrar</button>
        </div>

        <p class="panel-help">
            Elige un arma. El menú se cerrará y luego deberás hacer clic en un héroe para asignarla.
        </p>

        @foreach($armas as $id => $arma)
            <button class="pick-card weapon" type="button" onclick="selectWeapon('{{ $id }}')">
                <span class="pick-art">
                    <img class="pick-img pick-img-{{ $id }}" src="{{ asset('images/armas/' . $id . '.png') }}" alt="{{ $arma['nombre'] }}">
                </span>
                <span class="pick-content">
                    <h3>{{ $arma['nombre'] }}</h3>
                    <p>Poder: {{ $arma['poder'] }} | Nivel requerido: {{ $arma['nivel'] }}</p>
                </span>
            </button>
        @endforeach

        <button class="pick-card weapon" type="button" onclick="selectWeapon('ninguno')">
            <span class="pick-art empty-art">×</span>
            <span class="pick-content">
                <h3>Quitar arma</h3>
                <p>Deja al héroe sin arma asignada.</p>
            </span>
        </button>
    </aside>

    <aside class="side-panel right" id="objectsPanel">
        <div class="panel-head">
            <h2 class="panel-title">Cofre de artilugios</h2>
            <button class="close-btn" type="button" onclick="cancelAndClose()">Cerrar</button>
        </div>

        <p class="panel-help">
            Elige un artilugio. El menú se cerrará y luego deberás hacer clic en un héroe para asignarlo.
        </p>

        @foreach($objetos as $id => $objeto)
            <button class="pick-card object" type="button" onclick="selectObject('{{ $id }}')">
                <span class="pick-art">
                    <img class="pick-img pick-img-{{ $id }}" src="{{ asset('images/objetos/' . $id . '.png') }}" alt="{{ $objeto['nombre'] }}">
                </span>
                <span class="pick-content">
                    <h3>{{ $objeto['nombre'] }}</h3>
                    <p>{{ $objeto['tipo'] ?? 'Objeto de apoyo' }}</p>
                </span>
            </button>
        @endforeach

        <button class="pick-card object" type="button" onclick="selectObject('ninguno')">
            <span class="pick-art empty-art">×</span>
            <span class="pick-content">
                <h3>Quitar artilugio</h3>
                <p>Deja al héroe sin objeto asignado.</p>
            </span>
        </button>
    </aside>

    <section class="mission-modal" id="missionModal">
        <div class="mission-shell">
            <div class="mission-header">
                <div class="mission-header-main">
                    <h2>Puerta de misiones</h2>
                    <div class="mission-stepper" aria-label="Pasos de misión">
                        <span class="step-badge active" id="stepBadgeTeam">1. Equipo</span>
                        <span class="step-badge" id="stepBadgeMission">2. Misión</span>
                    </div>
                </div>
                <button class="close-btn" type="button" onclick="cancelAndClose()">Cerrar</button>
            </div>

            <div class="mission-body">
                <div class="mission-step active" data-mission-step="team">
                    <p class="mission-step-note">
                        Paso 1: selecciona el equipo que cruzará la puerta. Los héroes elegidos tendrán un marco dorado. Debajo de cada retrato se muestra su arma y objeto actual.
                    </p>

                    <div class="hero-selector team-step-selector">
                        @foreach($personajes as $nombre => $datos)
                            @php
                                $nivel = $nivelesPersonajes[$nombre] ?? 1;
                                $xpNivel = $xpActualNivel[$nombre] ?? 0;
                                $retrato = $retratosPersonajes[$nombre] ?? strtolower($nombre) . '_retrato.png';
                            @endphp

                            <button class="portrait-card" type="button" data-mission-hero="{{ $nombre }}" onclick="toggleMissionHero('{{ $nombre }}')">
                                <span class="portrait-img-wrap">
                                    <img class="portrait-img" src="{{ asset('images/personajes/retratos/' . $retrato) }}" alt="Retrato de {{ $nombre }}">
                                </span>
                                <span class="portrait-body">
                                    <span class="portrait-name">{{ $nombre }}</span>
                                    <span class="portrait-detail">
                                        <span class="stars">{{ str_repeat('★', $nivel) }}</span>
                                        Nivel {{ $nivel }} | XP {{ $xpNivel }}/500
                                    </span>
                                    <span class="portrait-detail" id="missionGear_{{ $nombre }}">
                                        Arma: ninguna<br>Objeto: ninguno
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mission-footer">
                        <div class="mission-summary">
                            <div><strong>Equipo:</strong> <span id="missionTeamText">ninguno</span></div>
                            <div id="teamWarningText">Selecciona al menos un héroe para continuar.</div>
                        </div>

                        <div class="mission-actions">
                            <button class="primary-btn" type="button" id="continueMissionBtn" onclick="goToMissionStep()" disabled>
                                Continuar
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mission-step" data-mission-step="mission">
                    <p class="mission-step-note">
                        Paso 2: elige una misión. Solo las misiones disponibles o riesgosas pueden iniciarse; las bloqueadas permanecen apagadas.
                    </p>

                    <div class="mission-top">
                        <div class="mission-list">
                            @foreach($misiones as $id => $mision)
                                <button class="mission-option" type="button" data-mission-card="{{ $id }}" onclick="selectMission('{{ $id }}')">
                                    <h3>{{ $mision['nombre'] }}</h3>
                                    <p><span class="stars">{{ str_repeat('★', $mision['dificultad']) }}</span></p>
                                    <p>Enemigo: {{ $mision['enemigo'] }}</p>
                                    <p>Dificultad: {{ $mision['dificultad'] }} | XP: {{ $mision['xp'] }}</p>
                                    <p>Requiere: {{ $mision['requiere'] ?? 'ningún objeto' }}</p>
                                    <span class="mission-state-tag" id="missionCardState_{{ $id }}">sin equipo</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="mission-preview" id="missionPreview">
                            <div class="mission-info">
                                <h3 id="missionPreviewTitle">Elige una misión</h3>
                                <p id="missionPreviewDescription">
                                    Primero confirma el equipo. Luego se mostrarán las misiones disponibles para ese grupo.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mission-footer">
                        <div class="mission-summary">
                            <div><strong>Equipo:</strong> <span id="missionTeamTextStep2">ninguno</span></div>
                            <div><strong>Estado:</strong> <span class="state-pill state-sin-equipo" id="missionStateText">sin equipo</span></div>
                        </div>

                        <div class="mission-actions">
                            <button class="secondary-btn" type="button" onclick="backToTeamStep()">Volver al equipo</button>
                            <button class="primary-btn mission-start-btn" type="button" id="startMissionBtn" onclick="submitMission()" disabled>
                                Iniciar misión
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="result-overlay" id="resultOverlay" onclick="hideResult()">
        <div class="result-box" onclick="event.stopPropagation()">
            <p class="result-message">
                @if($esVictoria)
                    @foreach($lineasVictoria as $lineaVictoria)
                        <span class="result-message-line">{{ $lineaVictoria }}</span>
                    @endforeach
                @else
                    {{ $mensajeDerrota }}
                @endif
            </p>

            <div class="result-stats">
                <span class="stat-pill">XP ganada: {{ $xpGanada ?? 0 }}</span>
                <span class="stat-pill">Equipo: {{ implode(', ', $equipoSeleccionado ?? []) ?: 'ninguno' }}</span>
            </div>

            @if(!empty($subieronNivel))
                <p class="result-message result-level-up">
                    ¡Subida de nivel: {{ implode(', ', $subieronNivel) }}!
                </p>
            @endif

            <button class="primary-btn mission-start-btn result-continue-btn" type="button" onclick="hideResult()">Continuar</button>
            <div class="result-hint">También puedes hacer clic fuera del recuadro para continuar.</div>
        </div>
    </section>

    <section class="start-overlay" id="startOverlay">
        <div class="start-stage">
            <img class="start-bg" src="{{ asset('images/ui/portada.png') }}" alt="Portada de Refugio de los Campeones">
            <button class="start-click-enter" type="button" onclick="startGame()" title="Entrar al refugio"></button>
        </div>
    </section>

    <form action="{{ route('prolog.resolverMision') }}" method="POST" id="gameForm" class="hidden-form">
        @csrf
        <div id="hiddenInputs"></div>
    </form>
</div>

<script>
    const personajes = @json($personajes);
    const armas = @json($armas);
    const objetos = @json($objetos);
    const misiones = @json($misiones);
    const niveles = @json($nivelesPersonajes);
    const xpActualNivel = @json($xpActualNivel ?? []);
    const imagenesMisiones = @json($imagenesMisiones);
    const missionImageBase = "{{ asset('images/misiones') }}";
    const csrfToken = "{{ csrf_token() }}";
    const validarArmaUrl = "{{ route('prolog.validarArma') }}";
    const evaluarMisionUrl = "{{ route('prolog.evaluarMision') }}";
    const fullScreenImageSize = { width: 1672, height: 941 };
    const startButtonArea = {
        left: 0.323,
        top: 0.846,
        width: 0.354,
        height: 0.108,
    };
    const victoryLayouts = {
        m1: { centerX: 0.502, centerY: 0.500, width: 0.250 },
        m2: { centerX: 0.500, centerY: 0.462, width: 0.310 },
        m3: { centerX: 0.498, centerY: 0.479, width: 0.270 },
        m4: { centerX: 0.498, centerY: 0.462, width: 0.260 },
        m5: { centerX: 0.500, centerY: 0.475, width: 0.340 },
        m6: { centerX: 0.500, centerY: 0.487, width: 0.350 },
    };

    const stateLabels = {
        recomendada: 'Disponible',
        riesgosa: 'Riesgosa',
        bloqueada: 'Bloqueada',
        'sin-equipo': 'Sin equipo',
    };

    let assignedWeapons = Object.assign({}, @json($armasIniciales));
    let assignedObjects = Object.assign({}, @json($objetosIniciales));

    let pendingType = null;
    let pendingItem = null;

    let selectedMission = @json($misionInicial);
    let missionTeam = @json($equipoSeleccionado ?? []);
    let missionStep = 'team';
    let missionStates = {};
    let missionMessages = {};

    function coverGeometry(containerWidth, containerHeight, verticalAlign = 'center') {
        const scale = Math.max(
            containerWidth / fullScreenImageSize.width,
            containerHeight / fullScreenImageSize.height
        );

        const renderedWidth = fullScreenImageSize.width * scale;
        const renderedHeight = fullScreenImageSize.height * scale;

        const offsetY = verticalAlign === 'bottom'
            ? containerHeight - renderedHeight
            : (containerHeight - renderedHeight) / 2;

        return {
            scale,
            offsetX: (containerWidth - renderedWidth) / 2,
            offsetY,
        };
    }

    function updateStartHotspot() {
        const stage = document.getElementById('startOverlay');
        const button = document.querySelector('.start-click-enter');
        if (!stage || !button) return;

        // La portada ahora usa object-fit: contain (imagen completa, centrada),
        // por eso el hotspot se calcula con geometria contain (escala minima).
        const containerWidth = stage.clientWidth;
        const containerHeight = stage.clientHeight;
        const scale = Math.min(
            containerWidth / fullScreenImageSize.width,
            containerHeight / fullScreenImageSize.height
        );
        const renderedWidth = fullScreenImageSize.width * scale;
        const renderedHeight = fullScreenImageSize.height * scale;
        const offsetX = (containerWidth - renderedWidth) / 2;
        const offsetY = (containerHeight - renderedHeight) / 2;

        button.style.left = `${offsetX + fullScreenImageSize.width * startButtonArea.left * scale}px`;
        button.style.top = `${offsetY + fullScreenImageSize.height * startButtonArea.top * scale}px`;
        button.style.width = `${fullScreenImageSize.width * startButtonArea.width * scale}px`;
        button.style.height = `${fullScreenImageSize.height * startButtonArea.height * scale}px`;
    }

    function updateVictoryLayout() {
        if (!document.body.classList.contains('result-victoria')) return;

        const missionClass = [...document.body.classList]
            .find(className => /^result-m[1-6]$/.test(className));
        const missionId = missionClass?.replace('result-', '');
        const layout = victoryLayouts[missionId];
        const resultBox = document.querySelector('.result-box');
        if (!layout || !resultBox) return;

        const geometry = coverGeometry(window.innerWidth, window.innerHeight);
        const left = geometry.offsetX
            + fullScreenImageSize.width * layout.centerX * geometry.scale;
        const top = geometry.offsetY
            + fullScreenImageSize.height * layout.centerY * geometry.scale;
        const width = Math.min(
            fullScreenImageSize.width * layout.width * geometry.scale,
            window.innerWidth - 32
        );

        resultBox.style.left = `${left}px`;
        resultBox.style.top = `${top}px`;
        resultBox.style.width = `${width}px`;
    }

    function updateVisualLayouts() {
        updateStartHotspot();
        updateVictoryLayout();
    }

    function startGame() {
        document.getElementById('startOverlay').style.display = 'none';
        setStatus('Abre un cofre, elige un ítem y luego haz clic en un héroe para asignarlo.');
    }

    function hideResult() {
        const overlay = document.getElementById('resultOverlay');
        if (overlay) overlay.style.display = 'none';
    }

    function exitGame() {
        closePanelsOnly();
        clearPending();

        const confirmation = confirm('¿Deseas salir del juego?');
        if (!confirmation) {
            return;
        }

        if (window.history.length > 1) {
            window.history.back();
            return;
        }

        window.location.href = 'about:blank';
    }

    function openPanel(type) {
        closePanelsOnly();

        document.body.classList.add('panel-open');
        document.getElementById('backdrop').classList.add('open');

        if (type === 'weapons') {
            document.getElementById('weaponsPanel').classList.add('open');
            setStatus('Elige un arma. Luego volverás al refugio para asignarla a un héroe.');
        }

        if (type === 'objects') {
            document.getElementById('objectsPanel').classList.add('open');
            setStatus('Elige un artilugio. Luego volverás al refugio para asignarlo a un héroe.');
        }
    }

    function closePanelsOnly() {
        document.body.classList.remove('panel-open', 'modal-open');
        document.getElementById('weaponsPanel').classList.remove('open');
        document.getElementById('objectsPanel').classList.remove('open');
        document.getElementById('missionModal').classList.remove('open');
        document.getElementById('backdrop').classList.remove('open');
    }

    function cancelAndClose() {
        closePanelsOnly();
        clearPending();

        if (document.getElementById('startOverlay').style.display !== 'block') {
            setStatus('Acción cancelada. Puedes abrir un cofre o entrar por la puerta de misiones.');
        }
    }

    function selectWeapon(weaponId) {
        if (weaponId === 'ninguno') {
            pendingType = 'weapon';
            pendingItem = weaponId;

            closePanelsOnly();
            markHeroesAsTargets();
            setStatus('Haz clic en un héroe para quitarle el arma.');
            return;
        }

        const weapon = armas[weaponId];

        if (!weapon) {
            setStatus('Esa arma no existe.');
            return;
        }

        pendingType = 'weapon';
        pendingItem = weaponId;

        closePanelsOnly();
        markHeroesAsTargets();

        setStatus(`${weapon.nombre} seleccionada. Haz clic en un héroe para asignarla.`);
    }

    function selectObject(objectId) {
        pendingType = 'object';
        pendingItem = objectId;

        closePanelsOnly();
        markHeroesAsTargets();

        if (objectId === 'ninguno') {
            setStatus('Haz clic en un héroe para quitarle el artilugio.');
        } else {
            setStatus(`${objectName(objectId)} seleccionado. Haz clic en un héroe para asignarlo.`);
        }
    }

    function clickCharacter(name) {
        if (pendingType === 'weapon') {
            assignWeapon(name);
            return;
        }

        if (pendingType === 'object') {
            assignObject(name);
            return;
        }

        showCharacterInfo(name);
    }

    async function assignWeapon(character) {
        if (pendingItem === 'ninguno') {
            delete assignedWeapons[character];
            setStatus(`${character} ahora no tiene arma.`);
            clearPending();
            pulseHero(character);
            await refreshMissionStates(false);
            render();
            return;
        }

        if (!pendingItem || !armas[pendingItem]) {
            setStatus('No hay un arma válida seleccionada.');
            clearPending();
            return;
        }

        const weaponId = pendingItem;
        const weapon = armas[weaponId];
        setStatus(`Consultando a Prolog si ${character} puede usar ${weapon.nombre}...`);

        const response = await postProlog(validarArmaUrl, {
            personaje: character,
            arma: weaponId,
        });

        if (!response.ok || response.estado !== 'puede') {
            setStatus(response.mensaje ?? 'Prolog rechazo la asignacion del arma.');
            clearPending();
            render();
            return;
        }

        assignedWeapons[character] = weaponId;
        setStatus(response.mensaje);
        clearPending();
        pulseHero(character);
        await refreshMissionStates(false);
        render();
    }

    async function assignObject(character) {
        if (pendingItem === 'ninguno') {
            delete assignedObjects[character];
            setStatus(`${character} ahora no tiene artilugio.`);
        } else {
            assignedObjects[character] = pendingItem;
            setStatus(`${objectName(pendingItem)} asignado a ${character}.`);
        }

        clearPending();
        pulseHero(character);
        await refreshMissionStates(false);
        render();
    }

    function showCharacterInfo(name) {
        const weapon = assignedWeapons[name] ? weaponName(assignedWeapons[name]) : 'ninguna';
        const object = assignedObjects[name] ? objectName(assignedObjects[name]) : 'ninguno';

        setStatus(`${name}: arma ${weapon}, objeto ${object}. Abre un cofre para cambiar su equipo.`);
    }

    function markHeroesAsTargets() {
        document.querySelectorAll('.hero').forEach(hero => hero.classList.add('assignment-target'));
    }

    function pulseHero(name) {
        const hero = document.querySelector(`.hero[data-character="${name}"]`);
        if (!hero) return;

        hero.classList.remove('recently-updated');
        void hero.offsetWidth;
        hero.classList.add('recently-updated');
    }

    function openMissions() {
        closePanelsOnly();
        clearPending();

        missionStep = 'team';

        document.body.classList.add('modal-open');
        document.getElementById('backdrop').classList.add('open');
        document.getElementById('missionModal').classList.add('open');

        render();
        setStatus('Paso 1: selecciona los héroes que formarán el equipo. Luego presiona Continuar.');
    }

    async function goToMissionStep() {
        if (!missionTeam.length) {
            setStatus('Debes seleccionar al menos un héroe antes de escoger misión.');
            render();
            return;
        }

        missionStep = 'mission';
        setStatus('Consultando a Prolog el estado de las misiones...');
        await refreshMissionStates(false);

        const currentState = selectedMission ? missionStateFor(selectedMission) : 'bloqueada';
        const firstAvailable = firstAvailableMission();

        if (!selectedMission || currentState === 'bloqueada' || currentState === 'sin-equipo') {
            selectedMission = firstAvailable ?? Object.keys(misiones)[0] ?? null;
        }

        updateMissionPreview(selectedMission);
        render();

        const missingWeapons = missionTeam.filter(hero => !assignedWeapons[hero]);
        if (missingWeapons.length) {
            setStatus(`Paso 2 abierto. El equipo tiene héroes sin arma: ${missingWeapons.join(', ')}. Las misiones aparecerán bloqueadas hasta corregirlo.`);
        } else {
            setStatus('Paso 2: selecciona una misión disponible o riesgosa para iniciar.');
        }
    }

    function backToTeamStep() {
        missionStep = 'team';
        render();
        setStatus('Vuelve a ajustar el equipo. Presiona Continuar para recalcular las misiones.');
    }

    function applyMissionStep() {
        document.querySelectorAll('[data-mission-step]').forEach(step => {
            step.classList.toggle('active', step.dataset.missionStep === missionStep);
        });

        const teamBadge = document.getElementById('stepBadgeTeam');
        const missionBadge = document.getElementById('stepBadgeMission');

        if (teamBadge) teamBadge.classList.toggle('active', missionStep === 'team');
        if (missionBadge) missionBadge.classList.toggle('active', missionStep === 'mission');
    }

    function firstAvailableMission() {
        return Object.keys(misiones).find(missionId => {
            const state = missionStateFor(missionId);
            return state === 'recomendada' || state === 'riesgosa';
        });
    }

    function selectMission(missionId) {
        const state = missionStateFor(missionId);

        if (state === 'bloqueada' || state === 'sin-equipo') {
            setStatus('Esta misión está bloqueada para el equipo actual. Vuelve al paso de equipo o cambia armas/objetos.');
            return;
        }

        selectedMission = missionId;
        updateMissionPreview(missionId);
        render();

        if (state === 'recomendada' || state === 'riesgosa') {
            setStatus(`Misión ${stateLabel(state).toLowerCase()}: ${misiones[missionId].nombre}. Puedes iniciar cuando confirmes.`);
        }
    }

    async function toggleMissionHero(name) {
        if (missionTeam.includes(name)) {
            missionTeam = missionTeam.filter(hero => hero !== name);
        } else {
            missionTeam.push(name);
        }

        missionStates = {};
        missionMessages = {};

        if (missionStep === 'mission') {
            setStatus('El equipo cambio. Recalculando misiones con Prolog...');
            await refreshMissionStates(false);
            const state = selectedMission ? missionStateFor(selectedMission) : 'bloqueada';
            if (state === 'bloqueada' || state === 'sin-equipo') {
                selectedMission = firstAvailableMission() ?? Object.keys(misiones)[0] ?? null;
            }
        }

        render();
    }

    function missionStateFor(missionId) {
        if (!missionId || !misiones[missionId]) {
            return 'bloqueada';
        }

        if (!missionTeam.length) {
            return 'sin-equipo';
        }

        return missionStates[missionId] ?? 'bloqueada';
    }

    function missionState() {
        return missionStateFor(selectedMission);
    }

    function stateLabel(state) {
        return stateLabels[state] ?? state;
    }

    function missionBlockReason(missionId) {
        if (!missionTeam.length) {
            return 'Selecciona un equipo para calcular disponibilidad.';
        }

        const missingWeapons = missionTeam.filter(hero => !assignedWeapons[hero]);
        if (missingWeapons.length) {
            return `Falta arma para: ${missingWeapons.join(', ')}.`;
        }

        return missionMessages[missionId] ?? 'Esperando evaluación de Prolog.';
    }

    function updateMissionPreview(missionId) {
        const mission = misiones[missionId];
        const preview = document.getElementById('missionPreview');
        const title = document.getElementById('missionPreviewTitle');
        const description = document.getElementById('missionPreviewDescription');

        if (!preview || !title || !description) return;

        if (!mission) {
            preview.style.backgroundImage = '';
            title.textContent = 'Elige una misión';
            description.textContent = 'No hay una misión seleccionada todavía.';
            return;
        }

        const image = imagenesMisiones[missionId] ?? 'mision_rata_gigante.png';
        const state = missionStateFor(missionId);

        preview.style.backgroundImage = `url('${missionImageBase}/${image}')`;
        title.textContent = mission.nombre;

        description.innerHTML = `
            <p><strong>Enemigo:</strong> ${mission.enemigo}</p>
            <p><strong>Dificultad:</strong> ${mission.dificultad} | <strong>XP:</strong> ${mission.xp}</p>
            <p><strong>Requiere:</strong> ${mission.requiere ? objectName(mission.requiere) : 'ningún objeto'}</p>
            <p><strong>Estado actual:</strong> ${stateLabel(state)}</p>
            <p>${missionBlockReason(missionId)}</p>
        `;
    }

    async function submitMission() {
        if (!selectedMission) {
            setStatus('Primero debes elegir una misión.');
            return;
        }

        if (!missionTeam.length) {
            setStatus('Debes seleccionar al menos un héroe para esta misión.');
            return;
        }

        for (const hero of missionTeam) {
            if (!assignedWeapons[hero]) {
                setStatus(`${hero} no tiene arma asignada. Vuelve al refugio y asígnale una.`);
                return;
            }
        }

        setStatus('Confirmando con Prolog el estado actual de la misión...');
        const evaluation = await evaluateMission(selectedMission);
        const state = evaluation.estado ?? 'bloqueada';
        missionStates[selectedMission] = state;
        missionMessages[selectedMission] = evaluation.mensaje ?? 'Prolog no devolvió un mensaje.';
        render();

        if (state === 'bloqueada' || state === 'sin-equipo') {
            setStatus(evaluation.mensaje ?? 'No puedes iniciar la misión: el equipo está bloqueado o incompleto.');
            return;
        }

        const hidden = document.getElementById('hiddenInputs');
        hidden.innerHTML = '';

        missionTeam.forEach(hero => {
            addHidden('equipo[]', hero);
            addHidden(`armas[${hero}]`, assignedWeapons[hero]);

            if (assignedObjects[hero]) {
                addHidden(`objetos[${hero}]`, assignedObjects[hero]);
            }
        });

        addHidden('mision', selectedMission);

        document.getElementById('gameForm').submit();
    }

    function addHidden(name, value) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        document.getElementById('hiddenInputs').appendChild(input);
    }

    function missionPayload(missionId) {
        const teamWeapons = {};
        const teamObjects = {};

        missionTeam.forEach(hero => {
            if (assignedWeapons[hero]) {
                teamWeapons[hero] = assignedWeapons[hero];
            }

            if (assignedObjects[hero]) {
                teamObjects[hero] = assignedObjects[hero];
            }
        });

        return {
            equipo: missionTeam,
            mision: missionId,
            armas: teamWeapons,
            objetos: teamObjects,
        };
    }

    async function postProlog(url, payload) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();
            return { ...data, httpOk: response.ok };
        } catch (error) {
            return {
                ok: false,
                estado: 'error',
                mensaje: 'No se pudo comunicar con Laravel y Prolog.',
            };
        }
    }

    async function evaluateMission(missionId) {
        if (!missionTeam.length) {
            return {
                ok: false,
                estado: 'sin-equipo',
                mensaje: 'Selecciona un equipo para evaluar la misión.',
            };
        }

        return postProlog(evaluarMisionUrl, missionPayload(missionId));
    }

    async function refreshMissionStates(renderAtEnd = true) {
        if (!missionTeam.length) {
            missionStates = {};
            missionMessages = {};
            if (renderAtEnd) render();
            return;
        }

        const results = await Promise.all(
            Object.keys(misiones).map(async missionId => {
                const response = await evaluateMission(missionId);
                return [missionId, response];
            })
        );

        results.forEach(([missionId, response]) => {
            missionStates[missionId] = response.estado ?? 'bloqueada';
            missionMessages[missionId] = response.mensaje ?? 'Prolog no pudo evaluar esta misión.';
        });

        if (renderAtEnd) render();
    }

    function render() {
        document.querySelectorAll('.hero').forEach(hero => {
            const name = hero.dataset.character;
            const info = document.getElementById(`info_${name}`);
            const level = niveles[name] ?? 1;
            const xpLevel = xpActualNivel[name] ?? 0;
            const xpPercent = Math.max(0, Math.min(100, (xpLevel / 500) * 100));

            hero.classList.remove('assignment-target');

            if (pendingType) {
                hero.classList.add('assignment-target');
            }

            if (info) {
                info.innerHTML = `
                    <span class="hero-name">${name}</span>
                    <span class="hero-meta">
                        <span class="stars">${'★'.repeat(level)}</span>
                        Nivel ${level} | XP ${xpLevel}/500
                    </span>
                    <div class="xp-bar"><span style="width: ${xpPercent}%"></span></div>
                    <span class="hero-meta">
                        Arma: ${assignedWeapons[name] ? weaponName(assignedWeapons[name]) : 'ninguna'} |
                        Objeto: ${assignedObjects[name] ? objectName(assignedObjects[name]) : 'ninguno'}
                    </span>
                `;
            }
        });

        document.querySelectorAll('.portrait-card').forEach(card => {
            const name = card.dataset.missionHero;
            const selected = missionTeam.includes(name);
            card.classList.toggle('selected', selected);
            card.classList.toggle('warning', selected && !assignedWeapons[name]);

            const gear = document.getElementById(`missionGear_${name}`);
            if (gear) {
                gear.innerHTML = `
                    Arma: ${assignedWeapons[name] ? weaponName(assignedWeapons[name]) : 'ninguna'}<br>
                    Objeto: ${assignedObjects[name] ? objectName(assignedObjects[name]) : 'ninguno'}
                `;
            }
        });

        updateMissionCards();
        applyMissionStep();

        document.getElementById('missionHud').textContent =
            selectedMission && misiones[selectedMission] ? misiones[selectedMission].nombre : 'ninguna';

        document.getElementById('prepHud').textContent = preparedSummary();

        const teamText = missionTeam.length ? missionTeam.join(', ') : 'ninguno';
        const teamTextStep1 = document.getElementById('missionTeamText');
        const teamTextStep2 = document.getElementById('missionTeamTextStep2');
        if (teamTextStep1) teamTextStep1.textContent = teamText;
        if (teamTextStep2) teamTextStep2.textContent = teamText;

        const teamWarning = document.getElementById('teamWarningText');
        if (teamWarning) {
            const missingWeapons = missionTeam.filter(hero => !assignedWeapons[hero]);
            if (!missionTeam.length) {
                teamWarning.textContent = 'Selecciona al menos un héroe para continuar.';
            } else if (missingWeapons.length) {
                teamWarning.textContent = `Advertencia: falta arma para ${missingWeapons.join(', ')}.`;
            } else {
                teamWarning.textContent = 'Equipo listo para calcular misiones.';
            }
        }

        const state = missionStateFor(selectedMission);
        const stateEl = document.getElementById('missionStateText');
        if (stateEl) {
            stateEl.textContent = stateLabel(state);
            stateEl.className = `state-pill state-${state}`;
        }

        const continueBtn = document.getElementById('continueMissionBtn');
        if (continueBtn) {
            continueBtn.disabled = !missionTeam.length;
        }

        const startBtn = document.getElementById('startMissionBtn');
        if (startBtn) {
            startBtn.disabled = !(state === 'recomendada' || state === 'riesgosa');
        }

        if (selectedMission && missionStep === 'mission') {
            updateMissionPreview(selectedMission);
        }
    }

    function updateMissionCards() {
        document.querySelectorAll('.mission-option').forEach(card => {
            const missionId = card.dataset.missionCard;
            const state = missionStateFor(missionId);
            const tag = document.getElementById(`missionCardState_${missionId}`);
            const isEnabled = state === 'recomendada' || state === 'riesgosa';

            card.classList.remove('selected', 'available', 'risky', 'locked', 'no-team');
            card.classList.toggle('selected', missionId === selectedMission);
            card.disabled = !isEnabled;

            if (state === 'recomendada') {
                card.classList.add('available');
            } else if (state === 'riesgosa') {
                card.classList.add('risky');
            } else if (state === 'sin-equipo') {
                card.classList.add('no-team');
            } else {
                card.classList.add('locked');
            }

            if (tag) {
                tag.textContent = stateLabel(state);
                tag.className = `mission-state-tag state-${state}`;
            }
        });
    }

    function preparedSummary() {
        const ready = Object.keys(personajes).filter(name => assignedWeapons[name] || assignedObjects[name]);

        if (!ready.length) {
            return 'Ningún héroe equipado todavía.';
        }

        return ready.map(name => {
            const weapon = assignedWeapons[name] ? weaponName(assignedWeapons[name]) : 'sin arma';
            const object = assignedObjects[name] ? objectName(assignedObjects[name]) : 'sin objeto';
            return `${name}: ${weapon}, ${object}`;
        }).join(' | ');
    }

    function setStatus(message) {
        document.getElementById('statusText').textContent = message;
    }

    function clearPending() {
        pendingType = null;
        pendingItem = null;

        document.querySelectorAll('.hero').forEach(hero => {
            hero.classList.remove('assignment-target');
        });
    }

    function weaponName(id) {
        return armas[id]?.nombre ?? id;
    }

    function objectName(id) {
        return objetos[id]?.nombre ?? id;
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            cancelAndClose();
        }
    });

    window.addEventListener('resize', updateVisualLayouts);
    updateVisualLayouts();
    render();
</script>
</body>
</html>
