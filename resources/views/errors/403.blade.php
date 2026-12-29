<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>You do not have access to this page</title></head>
<body style="font-family:system-ui,sans-serif;background:#f1f5f9;color:#1e293b;display:grid;place-items:center;min-height:100vh;margin:0">
<main style="max-width:26rem;padding:2rem;background:#fff;border-radius:12px;border:1px solid #e2e8f0">
<h1 style="font-size:1.25rem;margin:0 0 .5rem">You do not have access to this page</h1><p>{{ $exception->getStatusCode() === 409 && $exception->getMessage() ? $exception->getMessage() : 'Your role does not include this. Ask the administrator if you need it.' }}</p><a href="/" style="color:#0d6a6f;font-weight:600">Go to the home page</a></main></body></html>
