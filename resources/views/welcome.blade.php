<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · notionbyfajri</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            display: grid; grid-template-columns: 1.2fr 1fr; min-height: 100vh;
            background: #161513; color: #ece9e2;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .batik { background: #2a2418 url('{{ asset('images/batik.jpg') }}') center / cover no-repeat; }
        main { display: flex; align-items: center; justify-content: center; padding: 2rem; }
        form { width: 100%; max-width: 20rem; }
        h1 { font-size: 1.5rem; font-weight: 600; margin-bottom: 2rem; }
        label { display: block; font-size: .85rem; color: #a8a399; margin-bottom: .375rem; }
        input[type=email], input[type=password] {
            width: 100%; margin-bottom: 1.25rem; padding: .7rem .8rem;
            background: transparent; color: inherit; font: inherit;
            border: 1px solid #3b3832; border-radius: 4px;
        }
        input:focus { outline: none; border-color: #d99a1e; }
        .ingat { display: flex; align-items: center; gap: .5rem; margin-bottom: 1.5rem; }
        .ingat input { accent-color: #d99a1e; }
        button {
            width: 100%; padding: .75rem; border: 0; border-radius: 4px; cursor: pointer;
            background: #d99a1e; color: #161513; font: inherit; font-weight: 600;
        }
        button:hover { background: #e8ac35; }
        .error { color: #f08a7a; font-size: .85rem; margin-bottom: 1rem; }
        @media (max-width: 760px) {
            body { grid-template-columns: 1fr; grid-template-rows: 9rem 1fr; }
        }
    </style>
</head>
<body>
    <div class="batik"></div>

    <main>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <h1>notionbyfajri</h1>

            @if ($errors->any())
                <p class="error">Email atau password salah, atau terlalu banyak percobaan.</p>
            @endif

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>

            <label class="ingat"><input type="checkbox" name="remember"> Ingat saya</label>

            <button>Masuk</button>
        </form>
    </main>
</body>
</html>