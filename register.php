<?php
session_start();
include 'db.php';

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error   = '';
$success = '';

if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    if ($name === '' || $email === '' || $password === '') {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $chk = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $chk->bind_param("s", $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = "An account with that email already exists.";
        } else {
            // Insert new user with role 'user'
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, 'user', NOW())");
            $stmt->bind_param("sss", $name, $email, $password);
            if ($stmt->execute()) {
                $success = "Account created! You can now sign in.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Team Rico IT Support</title>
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

        html, body { height: 100%; font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); }

        .bg-layer { position: fixed; inset: 0; z-index: 0; overflow: hidden; }
        .bg-grid { position: absolute; inset: 0; background-image: linear-gradient(rgba(79,142,247,0.04) 1px, transparent 1px), linear-gradient(90deg, rgba(79,142,247,0.04) 1px, transparent 1px); background-size: 48px 48px; }
        .bg-glow-1 { position: absolute; width: 600px; height: 600px; border-radius: 50%; background: radial-gradient(circle, rgba(79,142,247,0.12) 0%, transparent 70%); top: -200px; left: -200px; animation: drift1 12s ease-in-out infinite alternate; }
        .bg-glow-2 { position: absolute; width: 500px; height: 500px; border-radius: 50%; background: radial-gradient(circle, rgba(124,92,252,0.10) 0%, transparent 70%); bottom: -150px; right: -100px; animation: drift2 15s ease-in-out infinite alternate; }
        @keyframes drift1 { from { transform: translate(0,0) scale(1); } to { transform: translate(60px,40px) scale(1.1); } }
        @keyframes drift2 { from { transform: translate(0,0) scale(1); } to { transform: translate(-40px,-60px) scale(1.08); } }

        .page { position: relative; z-index: 1; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 40px 20px; }

        .card {
            width: 100%;
            max-width: 480px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 44px 48px;
            animation: fadeUp .6s cubic-bezier(.22,1,.36,1) both;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

        .logo-wrap { display: flex; align-items: center; gap: 14px; margin-bottom: 32px; }
        .logo-fallback { width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, var(--accent), var(--accent2)); display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.2rem; color: #fff; flex-shrink: 0; }
        .logo-text .l-title { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; }
        .logo-text .l-sub { font-size: .72rem; color: var(--muted); }

        .form-heading { margin-bottom: 28px; }
        .form-heading h2 { font-family: 'Syne', sans-serif; font-size: 1.5rem; font-weight: 800; }
        .form-heading p { font-size: .875rem; color: var(--muted); margin-top: 5px; }

        .alert-error { display:flex; align-items:center; gap:8px; background:rgba(247,95,95,0.1); border:1px solid rgba(247,95,95,0.25); color:#f98989; border-radius:10px; padding:12px 16px; font-size:.875rem; margin-bottom:20px; }
        .alert-success { display:flex; align-items:center; gap:8px; background:rgba(48,214,138,0.1); border:1px solid rgba(48,214,138,0.25); color:#4debb0; border-radius:10px; padding:12px 16px; font-size:.875rem; margin-bottom:20px; }

        .field { margin-bottom: 18px; }
        .field label { display:block; font-size:.8rem; font-weight:600; color:var(--muted); letter-spacing:.05em; text-transform:uppercase; margin-bottom:7px; }
        .input-wrap { position:relative; display:flex; align-items:center; }
        .i-icon { position:absolute; left:14px; font-size:.95rem; pointer-events:none; }
        .input-wrap input { width:100%; padding:11px 14px 11px 40px; background:var(--surface2); border:1px solid var(--border); border-radius:10px; color:var(--text); font-family:'DM Sans',sans-serif; font-size:.9rem; outline:none; transition:border-color .2s, box-shadow .2s; }
        .input-wrap input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(79,142,247,0.12); }

        .toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--muted); cursor:pointer; font-size:.85rem; padding:4px; transition:color .15s; }
        .toggle-pw:hover { color:var(--text); }

        .btn-register-submit { width:100%; padding:13px; background:linear-gradient(135deg, var(--accent), var(--accent2)); border:none; border-radius:10px; color:#fff; font-family:'Syne',sans-serif; font-size:.95rem; font-weight:700; cursor:pointer; margin-top:8px; transition:opacity .2s, transform .15s, box-shadow .2s; box-shadow:0 4px 20px rgba(79,142,247,0.25); }
        .btn-register-submit:hover { opacity:.92; transform:translateY(-1px); box-shadow:0 6px 28px rgba(79,142,247,0.35); }
        .btn-register-submit:active { transform:translateY(0); }

        .divider { display:flex; align-items:center; gap:10px; margin:20px 0; }
        .divider::before, .divider::after { content:''; flex:1; height:1px; background:var(--border); }
        .divider span { font-size:.72rem; color:var(--muted); white-space:nowrap; }

        .btn-login-link { display:block; width:100%; padding:12px; background:transparent; border:1px solid var(--border); border-radius:10px; color:var(--text); font-family:'DM Sans',sans-serif; font-size:.875rem; font-weight:500; text-align:center; text-decoration:none; transition:all .2s; }
        .btn-login-link:hover { border-color:var(--accent); background:rgba(79,142,247,0.06); color:var(--accent); }

        .form-footer { margin-top:28px; padding-top:20px; border-top:1px solid var(--border); font-size:.72rem; color:var(--muted); text-align:center; }

        @media (max-width: 540px) { .card { padding: 32px 24px; } }
    </style>
</head>
<body>

<div class="bg-layer">
    <div class="bg-grid"></div>
    <div class="bg-glow-1"></div>
    <div class="bg-glow-2"></div>
</div>

<div class="page">
    <div class="card">

        <div class="logo-wrap">
            <div class="logo-fallback">TR</div>
            <div class="logo-text">
                <div class="l-title">Team Rico</div>
                <div class="l-sub">IT Support Management</div>
            </div>
        </div>

        <div class="form-heading">
            <h2>Create Account</h2>
            <p>Join Team Rico IT Support — users can submit & track tickets</p>
        </div>

        <?php if ($error): ?>
        <div class="alert-error"><span>⚠️</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert-success"><span>✅</span> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" autocomplete="on">

            <div class="field">
                <label for="name">Full Name</label>
                <div class="input-wrap">
                    <span class="i-icon">👤</span>
                    <input type="text" id="name" name="name" placeholder="Your full name"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="field">
                <label for="email">Email Address</label>
                <div class="input-wrap">
                    <span class="i-icon">✉️</span>
                    <input type="email" id="email" name="email" placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <span class="i-icon">🔒</span>
                    <input type="password" id="password" name="password"
                           placeholder="At least 6 characters" autocomplete="new-password" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('password')" title="Show/hide">👁</button>
                </div>
            </div>

            <div class="field">
                <label for="confirm">Confirm Password</label>
                <div class="input-wrap">
                    <span class="i-icon">🔒</span>
                    <input type="password" id="confirm" name="confirm"
                           placeholder="Repeat your password" autocomplete="new-password" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('confirm')" title="Show/hide">👁</button>
                </div>
            </div>

            <button type="submit" name="register" class="btn-register-submit">
                Create Account →
            </button>

        </form>
        <?php endif; ?>

        <div class="divider"><span>already have an account?</span></div>
        <a href="index.php" class="btn-login-link">Sign In Instead</a>

        <div class="form-footer">
            By registering you agree to the Team Rico IT Support<br>internal usage policy.
        </div>

    </div>
</div>

<script>
function togglePw(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}
</script>

</body>
</html>