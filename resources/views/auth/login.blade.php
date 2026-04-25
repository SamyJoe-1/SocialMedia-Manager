<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Social Manager</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#0f1117;color:#e8eaf0;min-height:100vh;display:flex;align-items:center;justify-content:center}
        .lc{width:100%;max-width:400px;padding:24px}
        .lb{text-align:center;margin-bottom:40px}
        .li{width:56px;height:56px;background:linear-gradient(135deg,#6366f1,#a855f7);border-radius:16px;display:inline-flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:#fff;margin-bottom:16px}
        .lb h1{font-size:24px;font-weight:700}
        .lb p{color:#5c6078;font-size:14px;margin-top:6px}
        .lk{background:#1e2130;border:1px solid #2d3148;border-radius:12px;padding:32px}
        .fg{margin-bottom:20px}
        .fl{display:block;font-size:13px;font-weight:500;color:#8b90a5;margin-bottom:6px}
        .fc{width:100%;padding:12px 14px;background:#0f1117;border:1px solid #2d3148;border-radius:8px;color:#e8eaf0;font-size:14px;font-family:inherit;transition:border-color .2s}
        .fc:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.12)}
        .bl{width:100%;padding:12px;background:#6366f1;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:background .2s}
        .bl:hover{background:#818cf8}
        .fe{color:#ef4444;font-size:13px;margin-top:6px}
        .rr{display:flex;align-items:center;gap:8px;margin-bottom:20px}
        .rr input{accent-color:#6366f1}
        .rr label{font-size:13px;color:#8b90a5}
    </style>
</head>
<body>
<div class="lc">
    <div class="lb">
        <div class="li">S</div>
        <h1>Social Manager</h1>
        <p>Sign in to your dashboard</p>
    </div>
    <div class="lk">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="fg">
                <label class="fl" for="email">Email</label>
                <input type="email" name="email" id="email" class="fc" value="{{ old('email') }}" required autofocus placeholder="admin@example.com">
                @error('email')<div class="fe">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label class="fl" for="password">Password</label>
                <input type="password" name="password" id="password" class="fc" required placeholder="••••••••">
            </div>
            <div class="rr">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember">Remember me</label>
            </div>
            <button type="submit" class="bl">Sign In</button>
        </form>
    </div>
</div>
</body>
</html>
