<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title') — Cashbook</title>
    <style>
        body { font-family: Georgia, serif; margin: 1.5rem; color: #111; }
        h1 { font-size: 1.4rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #333; padding: 0.35rem 0.5rem; font-size: 0.9rem; text-align: left; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@yield('content')
</body>
</html>
