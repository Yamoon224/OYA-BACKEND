<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documentation de l'API - OYA Réservation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui.css"
          integrity="sha384-z/AtSaOHGn5MJ5auAHXUypohywlIWLBZo1jeGmhdpVIbCnFhxAH92cwdV41oyINc" crossorigin="anonymous">
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    <style nonce="{{ $nonce }}">
        :root { --accent: #c4154f; --violet: #4338ca; --teal: #0f766e; --amber: #8a5100; --text: #222; --line: #e8e8ee; }
        body { margin: 0; background: #f7f7f9; font-family: "Fira Sans", "Segoe UI", system-ui, sans-serif; }
        .oya-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 12px max(20px, calc((100% - 1420px) / 2)); background: #fff; border-bottom: 4px solid var(--accent); color: var(--text); }
        .oya-brand { display: flex; align-items: center; gap: 12px; color: inherit; text-decoration: none; }
        .oya-brand strong { display: block; font-size: 1.15rem; line-height: 1.2; }
        .oya-brand small { color: #5f5f66; }
        .oya-back { display: inline-flex; align-items: center; min-height: 44px; padding: 0 22px; border: 2px solid var(--accent); border-radius: 999px; color: var(--accent); font-weight: 700; text-decoration: none; }

        .swagger-ui, .swagger-ui .info .title, .swagger-ui .opblock-tag, .swagger-ui .btn, .swagger-ui table thead tr th { font-family: inherit; color: var(--text); }
        /* The title block takes the gradient of the landing page. */
        .swagger-ui .information-container { max-width: none; margin-bottom: 24px; padding-top: 1px; padding-bottom: 1px; background: linear-gradient(120deg, var(--accent), var(--violet)); }
        .swagger-ui .information-container .info { margin: 36px 0; }
        .swagger-ui .information-container .info .title, .swagger-ui .information-container .info p, .swagger-ui .information-container .info li, .swagger-ui .information-container .info a { color: #fff; }
        .swagger-ui .info .title small { background: rgb(0 0 0 / .3); }
        .swagger-ui .info .title small.version-stamp { background: #fff; }
        .swagger-ui .info .title small.version-stamp pre { color: var(--accent); }
        .swagger-ui .scheme-container { background: #fff; border-radius: 18px; max-width: 1420px; margin: 0 auto 8px; box-shadow: 0 10px 28px rgb(20 20 50 / .08); }
        .swagger-ui .opblock-tag { border-bottom: 3px solid var(--accent); }
        .swagger-ui .opblock { border-radius: 14px; box-shadow: 0 6px 18px rgb(20 20 50 / .08); overflow: hidden; }
        .swagger-ui .opblock .opblock-summary-method { border-radius: 999px; }

        .swagger-ui .opblock.opblock-get { border-color: var(--violet); background: #f1f0fc; }
        .swagger-ui .opblock.opblock-get .opblock-summary-method, .swagger-ui .opblock.opblock-get .tab-header .tab-item.active h4 span::after { background: var(--violet); }
        .swagger-ui .opblock.opblock-get .opblock-summary { border-color: var(--violet); }
        .swagger-ui .opblock.opblock-post { border-color: var(--teal); background: #eef7f6; }
        .swagger-ui .opblock.opblock-post .opblock-summary-method, .swagger-ui .opblock.opblock-post .tab-header .tab-item.active h4 span::after { background: var(--teal); }
        .swagger-ui .opblock.opblock-post .opblock-summary { border-color: var(--teal); }
        .swagger-ui .opblock.opblock-put, .swagger-ui .opblock.opblock-patch { border-color: var(--amber); background: #fbf4e8; }
        .swagger-ui .opblock.opblock-put .opblock-summary-method, .swagger-ui .opblock.opblock-patch .opblock-summary-method { background: var(--amber); }
        .swagger-ui .opblock.opblock-put .opblock-summary, .swagger-ui .opblock.opblock-patch .opblock-summary { border-color: var(--amber); }
        .swagger-ui .opblock.opblock-delete { border-color: var(--accent); background: #fcedf2; }
        .swagger-ui .opblock.opblock-delete .opblock-summary-method { background: var(--accent); }
        .swagger-ui .opblock.opblock-delete .opblock-summary { border-color: var(--accent); }

        .swagger-ui .btn { border-radius: 999px; }
        .swagger-ui .btn.authorize { border-color: var(--accent); color: var(--accent); }
        .swagger-ui .btn.authorize svg { fill: var(--accent); }
        .swagger-ui .btn.execute { background: var(--accent); border-color: var(--accent); color: #fff; }
        .swagger-ui section.models { border-color: var(--line); border-radius: 14px; background: #fff; }
        a:focus-visible, .swagger-ui button:focus-visible { outline: 3px solid var(--violet); outline-offset: 2px; }
    </style>
</head>
<body>
    <header class="oya-header">
        <a class="oya-brand" href="/">
            <img src="/logo.svg" alt="" width="44" height="44">
            <span><strong>OYA Réservation</strong><small>Documentation de l’API</small></span>
        </a>
        <a class="oya-back" href="/">Retour à l’accueil</a>
    </header>
    <div id="swagger-ui"></div>
    <script nonce="{{ $nonce }}" src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui-bundle.js"
            integrity="sha384-fUpRgC19yPykTqzdrUbdAg8NTiu16NEKf9U12J+IJWCg8/1mEI8f2+PEIz60Wyd+" crossorigin="anonymous"></script>
    <script nonce="{{ $nonce }}">
        SwaggerUIBundle({
            url: '/docs/openapi.yaml',
            dom_id: '#swagger-ui',
            validatorUrl: null,
            // The contract names the local server: send test requests to the host serving this page.
            requestInterceptor: (request) => {
                request.url = request.url.replace('http://localhost:8000', window.location.origin);
                return request;
            },
        });
    </script>
</body>
</html>
