<?php
session_start();
include 'db.php';

// Already logged in → dashboard
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
    $stmt->bind_param("ss", $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['user'] = $result->fetch_assoc();
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Team Rico IT Support</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:       #0d0f14;
            --surface:  #13161d;
            --surface2: #1a1e28;
            --border:   rgba(255,255,255,0.07);
            --accent:   #4f8ef7;
            --accent2:  #7c5cfc;
            --danger:   #f75f5f;
            --success:  #30d68a;
            --text:     #e8eaf0;
            --muted:    #6b7280;
        }

        html, body {
            height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            overflow: hidden;
        }

        /* ── Background grid + glow ── */
        .bg-layer {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
        }
        .bg-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(79,142,247,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(79,142,247,0.04) 1px, transparent 1px);
            background-size: 48px 48px;
        }
        .bg-glow-1 {
            position: absolute;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(79,142,247,0.12) 0%, transparent 70%);
            top: -200px; left: -200px;
            animation: drift1 12s ease-in-out infinite alternate;
        }
        .bg-glow-2 {
            position: absolute;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(124,92,252,0.10) 0%, transparent 70%);
            bottom: -150px; right: -100px;
            animation: drift2 15s ease-in-out infinite alternate;
        }
        @keyframes drift1 {
            from { transform: translate(0,0) scale(1); }
            to   { transform: translate(60px, 40px) scale(1.1); }
        }
        @keyframes drift2 {
            from { transform: translate(0,0) scale(1); }
            to   { transform: translate(-40px, -60px) scale(1.08); }
        }

        /* ── Layout ── */
        .page {
            position: relative;
            z-index: 1;
            display: flex;
            height: 100vh;
        }

        /* ── Left panel (branding) ── */
        .left-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            border-right: 1px solid var(--border);
            animation: slideInLeft .7s cubic-bezier(.22,1,.36,1) both;
        }
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .brand-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: .7rem;
            font-weight: 600;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--accent);
            background: rgba(79,142,247,0.1);
            border: 1px solid rgba(79,142,247,0.2);
            padding: 5px 12px;
            border-radius: 20px;
            margin-bottom: 32px;
            width: fit-content;
        }
        .brand-tag::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--accent);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: .5; transform: scale(.8); }
        }

        .brand-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2.2rem, 4vw, 3.2rem);
            font-weight: 800;
            line-height: 1.1;
            color: var(--text);
            margin-bottom: 20px;
        }
        .brand-title .highlight {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .brand-desc {
            font-size: 1rem;
            color: var(--muted);
            line-height: 1.7;
            max-width: 400px;
            margin-bottom: 44px;
        }

        /* Feature pills */
        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: .875rem;
            color: var(--muted);
            animation: fadeUp .6s ease both;
        }
        .feature-item:nth-child(1) { animation-delay: .3s; }
        .feature-item:nth-child(2) { animation-delay: .4s; }
        .feature-item:nth-child(3) { animation-delay: .5s; }
        .feature-icon {
            width: 32px; height: 32px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: .95rem;
            flex-shrink: 0;
        }
        .fi-blue   { background: rgba(79,142,247,0.12); }
        .fi-purple { background: rgba(124,92,252,0.12); }
        .fi-green  { background: rgba(48,214,138,0.10); }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Right panel (form) ── */
        .right-panel {
            width: 460px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 52px;
            animation: slideInRight .7s cubic-bezier(.22,1,.36,1) both;
            animation-delay: .1s;
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(30px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        .logo-wrap {
            margin-bottom: 32px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .logo-img {
            width: 48px; height: 48px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid var(--border);
        }
        .logo-fallback {
            width: 48px; height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.2rem;
            color: #fff;
        }
        .logo-text .l-title {
            font-family: 'Syne', sans-serif;
            font-size: 1rem;
            font-weight: 700;
        }
        .logo-text .l-sub {
            font-size: .72rem;
            color: var(--muted);
        }

        /* Form heading */
        .form-heading {
            margin-bottom: 28px;
        }
        .form-heading h2 {
            font-family: 'Syne', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .form-heading p {
            font-size: .85rem;
            color: var(--muted);
        }

        /* Error */
        .alert-error {
            background: rgba(247,95,95,0.1);
            border: 1px solid rgba(247,95,95,0.25);
            color: #f98989;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: .85rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: shake .4s ease;
        }
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%      { transform: translateX(-6px); }
            40%      { transform: translateX(6px); }
            60%      { transform: translateX(-4px); }
            80%      { transform: translateX(4px); }
        }

        /* Input group */
        .field {
            margin-bottom: 16px;
        }
        .field label {
            display: block;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 7px;
        }
        .input-wrap {
            position: relative;
        }
        .input-wrap .i-icon {
            position: absolute;
            left: 14px; top: 50%;
            transform: translateY(-50%);
            font-size: .95rem;
            pointer-events: none;
        }
        .field input {
            width: 100%;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px 12px 40px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .9rem;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .field input::placeholder { color: var(--muted); }
        .field input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(79,142,247,0.12);
        }

        /* Password toggle */
        .toggle-pw {
            position: absolute;
            right: 12px; top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: .85rem;
            padding: 4px;
            transition: color .15s;
        }
        .toggle-pw:hover { color: var(--text); }

        /* Submit button */
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none;
            border-radius: 10px;
            color: #fff;
            font-family: 'Syne', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 8px;
            transition: opacity .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 4px 20px rgba(79,142,247,0.25);
            position: relative;
            overflow: hidden;
        }
        .btn-login::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0);
            transition: background .2s;
        }
        .btn-login:hover {
            opacity: .92;
            transform: translateY(-1px);
            box-shadow: 0 6px 28px rgba(79,142,247,0.35);
        }
        .btn-login:active { transform: translateY(0); }

        /* Links */
        .form-links {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .form-links a {
            font-size: .82rem;
            color: var(--muted);
            text-decoration: none;
            transition: color .15s;
        }
        .form-links a:hover { color: var(--accent); }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        .divider span { font-size: .72rem; color: var(--muted); white-space: nowrap; }

        /* Register button */
        .btn-register {
            display: block;
            width: 100%;
            padding: 12px;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .875rem;
            font-weight: 500;
            text-align: center;
            text-decoration: none;
            transition: all .2s;
        }
        .btn-register:hover {
            border-color: var(--accent);
            background: rgba(79,142,247,0.06);
            color: var(--accent);
        }

        /* Footer note */
        .form-footer {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            font-size: .72rem;
            color: var(--muted);
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 860px) {
            .left-panel { display: none; }
            .right-panel { width: 100%; padding: 40px 32px; }
            html, body { overflow: auto; }
        }
    </style>
</head>
<body>

<!-- Background -->
<div class="bg-layer">
    <div class="bg-grid"></div>
    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>
</div>

<div class="page">

    <!-- ══ LEFT PANEL ══ -->
    <div class="left-panel">

        <div class="brand-tag">IT Support Platform</div>

        <h1 class="brand-title">
            Team <span class="highlight">Rico</span><br>
            Support System
        </h1>

        <p class="brand-desc">
            A unified helpdesk platform for managing IT tickets,
            coordinating staff, escalating to vendors, and running
            remote support sessions — all in one place.
        </p>

        <div class="feature-list">
            <div class="feature-item">
                <span class="feature-icon fi-blue">🎫</span>
                Role-based ticket management for users, IT staff & admins
            </div>
            <div class="feature-item">
                <span class="feature-icon fi-purple">💻</span>
                Remote session requests with instant link generation
            </div>
            <div class="feature-item">
                <span class="feature-icon fi-green">📊</span>
                Real-time reports, staff performance & vendor escalations
            </div>
        </div>

    </div>

    <!-- ══ RIGHT PANEL (FORM) ══ -->
    <div class="right-panel">

        <!-- Logo -->
        <div class="logo-wrap">
            <img src="1.jpg" alt="Team Rico Logo" class="logo-img"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="logo-fallback" style="display:none;">TR</div>
            <div class="logo-text">
                <div class="l-title">Team Rico</div>
                <div class="l-sub">IT Support Management</div>
            </div>
        </div>

        <!-- Heading -->
        <div class="form-heading">
            <h2>Welcome back</h2>
            <p>Sign in to your account to continue</p>
        </div>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="alert-error">
            <span>⚠️</span> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" autocomplete="on">

            <div class="field">
                <label for="email">Email Address</label>
                <div class="input-wrap">
                    <span class="i-icon">✉️</span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <span class="i-icon">🔒</span>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="toggle-pw" onclick="togglePw()" title="Show/hide password">👁</button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                Sign In →
            </button>

        </form>

        <!-- Links -->
        <div class="form-links">
            <a href="forgot_password.php">Forgot password?</a>
            <a href="register.php">Need an account?</a>
        </div>

        <div class="divider"><span>or</span></div>

        <a href="register.php" class="btn-register">
            Create a New Account
        </a>

        <div class="form-footer">
            By signing in you agree to the Team Rico IT Support<br>
            internal usage policy.
        </div>

    </div>

</div>

<script>
    function togglePw() {
        const pw = document.getElementById('password');
        pw.type = pw.type === 'password' ? 'text' : 'password';
    }
</script>

</body>
</html>
