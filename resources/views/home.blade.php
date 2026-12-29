<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API OYA Réservation</title>
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    <style nonce="{{ $nonce }}">
        :root { --accent: #c4154f; --violet: #4338ca; --teal: #0f766e; --text: #222; --muted: #5f5f66; --line: #e8e8ee; }
        * { box-sizing: border-box; margin: 0; }
        body { font: 16px/1.55 "Fira Sans", "Segoe UI", system-ui, sans-serif; color: var(--text); background: #f7f7f9; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        a { color: var(--accent); }
        a:focus-visible { outline: 3px solid var(--violet); outline-offset: 3px; }
        header { background: #fff; border-bottom: 4px solid var(--accent); }
        header .wrap, .brand, .actions, .status { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        header .wrap { justify-content: space-between; padding-top: 12px; padding-bottom: 12px; }
        .brand strong { display: block; font-size: 1.15rem; line-height: 1.2; }
        .brand small { color: var(--muted); }
        .btn { display: inline-flex; align-items: center; min-height: 44px; padding: 0 22px; border: 2px solid transparent; border-radius: 999px; font-weight: 700; text-decoration: none; }
        .btn-line { border-color: var(--accent); }
        .hero { background: linear-gradient(120deg, var(--accent), var(--violet)); color: #fff; }
        .hero .wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 40px; padding-top: 72px; padding-bottom: 72px; }
        .hero-text { flex: 1 1 420px; max-width: 580px; }
        h1 { font-size: clamp(2.1rem, 5vw, 3.4rem); line-height: 1.1; }
        .hero p { margin: 18px 0 28px; font-size: 1.1rem; }
        .hero a:focus-visible { outline-color: #fff; }
        .btn-light { background: #fff; color: var(--accent); }
        .btn-ghost { border-color: #fff; color: #fff; }
        .status { list-style: none; padding: 0; margin-top: 24px; }
        .status li { display: flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: rgb(0 0 0 / .28); font-size: .9rem; font-weight: 600; }
        .status li::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: #5ee08a; }
        .status li.warn::before { background: #f6c453; }
        .mark { display: grid; place-items: center; width: 260px; height: 240px; margin: 0 auto; border-radius: 28px; background: #fff; color: var(--text); text-align: center; box-shadow: 0 20px 50px rgb(0 0 0 / .25); }
        .mark b { display: block; margin-top: 12px; font-size: 2rem; line-height: 1; color: var(--accent); }
        .mark span { font-size: .8rem; font-weight: 700; letter-spacing: .3em; text-transform: uppercase; }
        h2 { display: inline-block; margin: 52px 0 24px; padding-bottom: 6px; border-bottom: 4px solid var(--accent); font-size: 1.9rem; line-height: 1.2; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 18px; list-style: none; padding: 0; }
        .card { padding: 20px; border: 1px solid var(--line); border-bottom: 4px solid var(--teal); border-radius: 18px; background: #fff; box-shadow: 0 10px 28px rgb(20 20 50 / .08); }
        h3 { font-size: 1.1rem; }
        .card p { color: var(--muted); }
        .card a { display: inline-flex; align-items: center; min-height: 44px; font-weight: 700; }
        .steps { counter-reset: step; list-style: none; padding: 0; display: grid; gap: 12px; }
        .steps li { counter-increment: step; display: flex; align-items: center; gap: 14px; padding: 12px 16px; border: 1px solid var(--line); border-radius: 14px; background: #fff; }
        .steps li::before { content: counter(step); flex: none; display: grid; place-items: center; width: 30px; height: 30px; border-radius: 50%; background: var(--accent); color: #fff; font-weight: 700; }
        .steps span { min-width: 0; }
        code { padding: 2px 8px; border: 1px solid var(--line); border-radius: 6px; font-size: .85em; overflow-wrap: anywhere; }
        footer { padding: 56px 20px 40px; text-align: center; color: var(--muted); font-size: .9rem; }
    </style>
</head>
<body>
    <header>
        <div class="wrap">
            <div class="brand">
                <img src="/logo.svg" alt="" width="44" height="44">
                <div><strong>OYA Réservation</strong><small>Backend &amp; API</small></div>
            </div>
            @if ($docs)
                <a class="btn btn-line" href="/docs">Documentation API</a>
            @endif
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="wrap">
                <div class="hero-text">
                    <h1>Le cœur de la réservation en ligne</h1>
                    <p>Une API REST unique alimente le site client, le backoffice et l’application mobile : ressources, disponibilités, réservations, notifications et statistiques.</p>
                    @if ($docs)
                        <div class="actions">
                            <a class="btn btn-light" href="/docs">Explorer l’API (Swagger)</a>
                            <a class="btn btn-ghost" href="/docs/openapi.yaml">Spécification OpenAPI</a>
                        </div>
                    @endif
                    <ul class="status">
                        <li>API v{{ config('app.version') }}</li>
                        <li @class(['warn' => ! $database])>Base de données {{ $database ? 'connectée' : 'injoignable' }}</li>
                        <li class="warn">Environnement : {{ app()->environment() }}</li>
                    </ul>
                </div>
                <div class="mark" aria-hidden="true">
                    <div>
                        <img src="/logo.svg" alt="" width="96" height="96">
                        <b>OYA</b>
                        <span>Réservation</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="wrap">
            <h2>Modules métier</h2>
            <ul class="grid">
                @foreach ([
                    'Comptes et rôles' => 'Clients, personnel, connexion, double authentification et rôles.',
                    'Catalogue' => 'Établissements, ressources, photos, vues à 360° et équipements.',
                    'Disponibilités' => 'Horaires, fermetures exceptionnelles et créneaux libres.',
                    'Réservations' => 'Demande, confirmation, report, annulation et historique.',
                    'Notifications' => 'E-mails, rappels et alertes du backoffice en temps réel.',
                    'Rapports' => 'Taux d’occupation, annulations et export CSV.',
                    'Audit' => 'Journal des actions du personnel.',
                ] as $name => $text)
                    <li class="card"><h3>{{ $name }}</h3><p>{{ $text }}</p></li>
                @endforeach
            </ul>

            <h2>Applications connectées</h2>
            <ul class="grid">
                <li class="card">
                    <h3>Site client</h3>
                    <p>Le site public où les clients réservent.</p>
                    <a href="{{ $siteUrl }}">Ouvrir le site</a>
                </li>
                <li class="card">
                    <h3>Backoffice</h3>
                    <p>Gestion par le personnel : réservations, planning, catalogue et statistiques.</p>
                    <a href="{{ $backofficeUrl }}">Ouvrir le backoffice</a>
                </li>
                <li class="card">
                    <h3>Application mobile</h3>
                    <p>La recherche et la réservation depuis le téléphone, avec le même compte.</p>
                </li>
            </ul>

            <h2>Utiliser l’API</h2>
            <ol class="steps">
                <li><span>Connectez-vous avec <code>POST /api/v1/auth/login</code> pour obtenir un jeton.</span></li>
                <li><span>Envoyez-le dans l’en-tête <code>Authorization: Bearer &lt;jeton&gt;</code>.</span></li>
                <li><span>Les identifiants sont des UUID, les dates sont au format ISO 8601 et les réponses paginées contiennent <code>data</code> et <code>meta</code>.</span></li>
                <li><span>Joignez un en-tête <code>Idempotency-Key</code> à chaque création de réservation.</span></li>
            </ol>
        </div>
    </main>

    <footer>OYA Réservation · API v{{ config('app.version') }}</footer>
</body>
</html>
