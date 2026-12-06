<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: clamp(2rem, 8vh, 5rem) 1.25rem;
            background: #f5f5ef;
            color: #19291f;
            font: 1rem/1.5 "Inter", "Segoe UI", sans-serif;
        }
        main { max-width: 27rem; margin-inline: auto; }
        h1 { margin: 0 0 1.5rem; font-size: clamp(1.75rem, 6vw, 2.5rem); line-height: 1.12; }
        label { display: block; font-weight: 600; }
        .field { margin-bottom: 1rem; }
        input {
            display: block;
            width: 100%;
            margin-top: .375rem;
            padding: .625rem .75rem;
            border: 1px solid #65746a;
            border-radius: .25rem;
            background: #fff;
            color: inherit;
            font: inherit;
        }
        button {
            padding: .625rem 1rem;
            border: 1px solid transparent;
            border-radius: .25rem;
            background: #204938;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #16362a; }
        :focus-visible { outline: 2px solid #27634e; outline-offset: 3px; }
        .error { margin: .375rem 0 0; color: #9a2727; }
    </style>
</head>
<body>
    <main>
        @yield('content')
    </main>
</body>
</html>
