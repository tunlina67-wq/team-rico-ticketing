<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['user']['role'];
$name = $_SESSION['user']['name'];

// Only users and admins can create tickets
if ($role === 'it_staff') {
    header("Location: tickets.php");
    exit();
}

$error = '';

if (isset($_POST['submit'])) {
    $subject     = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $priority    = $_POST['priority'];
    $userId      = (int)$_SESSION['user']['user_id'];

    if ($subject === '' || $description === '') {
        $error = "Subject and description are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tickets (user_id, subject, description, priority, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'open', NOW(), NOW())");
        $stmt->bind_param("isss", $userId, $subject, $description, $priority);
        if ($stmt->execute()) {
            header("Location: tickets.php");
            exit();
        } else {
            $error = "Failed to create ticket. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Ticket — Team Rico</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg:#0d0f14;--surface:#13161d;--surface2:#1a1e28;--border:rgba(255,255,255,0.07);
            --accent:#4f8ef7;--accent2:#7c5cfc;--success:#30d68a;--warning:#f5a623;
            --danger:#f75f5f;--text:#e8eaf0;--muted:#6b7280;--sidebar-w:240px;
        }
        body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex}
        .sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:100}
        .sidebar-logo{padding:28px 24px 20px;border-bottom:1px solid var(--border)}
        .sidebar-logo .brand{font-family:'Syne',sans-serif;font-weight:800;font-size:1.15rem}
        .sidebar-logo .brand span{color:var(--accent)}
        .sidebar-logo .sub{font-size:.7rem;color:var(--muted);letter-spacing:.08em;text-transform:uppercase;margin-top:3px}
        .sidebar-user{padding:16px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
        .avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:700;font-size:.85rem;flex-shrink:0}
        .uname{font-size:.85rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px}
        .urole{font-size:.7rem;color:var(--muted);text-transform:capitalize}
        .sidebar-nav{flex:1;padding:16px 12px;overflow-y:auto}
        .nav-section{font-size:.65rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);padding:10px 12px 6px;font-weight:600}
        .nav-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:var(--muted);text-decoration:none;font-size:.875rem;transition:all .18s;margin-bottom:2px}
        .nav-link:hover{background:var(--surface2);color:var(--text)}
        .nav-link.active{background:rgba(79,142,247,0.12);color:var(--accent);font-weight:500}
        .sidebar-footer{padding:16px 12px;border-top:1px solid var(--border)}
        .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;border-radius:8px;background:rgba(247,95,95,0.1);color:var(--danger);border:none;font-family:'DM Sans',sans-serif;font-size:.875rem;cursor:pointer;text-decoration:none;transition:background .18s}
        .btn-logout:hover{background:rgba(247,95,95,0.2)}
        .main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
        .topbar{padding:20px 32px;border-bottom:1px solid var(--border);background:var(--surface);position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between}
        .topbar h1{font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:700}
        .topbar p{font-size:.8rem;color:var(--muted);margin-top:2px}
        .content{padding:28px 32px}
        .form-card{max-width:640px;background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:32px}
        .field{margin-bottom:22px}
        .field label{display:block;font-size:.78rem;font-weight:600;color:var(--muted);letter-spacing:.06em;text-transform:uppercase;margin-bottom:8px}
        .field input,.field textarea,.field select{width:100%;padding:11px 14px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:.9rem;outline:none;transition:border-color .2s,box-shadow .2s}
        .field input:focus,.field textarea:focus,.field select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(79,142,247,0.12)}
        .field textarea{resize:vertical;min-height:120px}
        .field select option{background:var(--surface2)}
        .alert-error{display:flex;align-items:center;gap:8px;background:rgba(247,95,95,0.1);border:1px solid rgba(247,95,95,0.25);color:#f98989;border-radius:10px;padding:12px 16px;font-size:.875rem;margin-bottom:24px}
        .btn-submit{padding:12px 28px;background:linear-gradient(135deg,var(--accent),var(--accent2));border:none;border-radius:10px;color:#fff;font-family:'Syne',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;transition:opacity .2s,transform .15s;box-shadow:0 4px 20px rgba(79,142,247,0.25)}
        .btn-submit:hover{opacity:.9;transform:translateY(-1px)}
        .btn-cancel{margin-left:12px;padding:12px 20px;background:transparent;border:1px solid var(--border);border-radius:10px;color:var(--muted);font-family:'DM Sans',sans-serif;font-size:.9rem;cursor:pointer;text-decoration:none;display:inline-block;transition:all .15s}
        .btn-cancel:hover{border-color:var(--accent);color:var(--accent)}
        @keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
        .form-card{animation:fadeUp .35s ease both}
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo"><div class="brand">Team <span>Rico</span></div><div class="sub">IT Support</div></div>
    <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($name,0,2)) ?></div>
        <div><div class="uname"><?= htmlspecialchars($name) ?></div><div class="urole"><?= str_replace('_',' ',$role) ?></div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Menu</div>
        <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
        <a href="tickets.php" class="nav-link">🎫 Tickets</a>
        <a href="create_ticket.php" class="nav-link active">➕ New Ticket</a>
        <a href="remote_sessions.php" class="nav-link">💻 Remote Sessions</a>
        <?php if ($role==='admin'): ?>
        <div class="nav-section" style="margin-top:8px;">Admin</div>
        <a href="reports.php" class="nav-link">📊 Reports</a>
        <a href="add_vendor.php" class="nav-link">🏢 Vendors</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer"><a href="logout.php" class="btn-logout">🚪 Logout</a></div>
</aside>

<div class="main">
    <div class="topbar">
        <div>
            <h1>➕ New Ticket</h1>
            <p>Submit a support request</p>
        </div>
    </div>
    <div class="content">
        <div class="form-card">

            <?php if ($error): ?>
            <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" placeholder="Brief description of the issue"
                           value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Describe your issue in detail…" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
                <div class="field">
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority">
                        <option value="low" <?= (($_POST['priority']??'')=='low')?'selected':'' ?>>🟢 Low</option>
                        <option value="medium" <?= (($_POST['priority']??'medium')=='medium')?'selected':'' ?>>🟡 Medium</option>
                        <option value="high" <?= (($_POST['priority']??'')=='high')?'selected':'' ?>>🔴 High</option>
                    </select>
                </div>
                <div style="display:flex;align-items:center">
                    <button type="submit" name="submit" class="btn-submit">Submit Ticket →</button>
                    <a href="tickets.php" class="btn-cancel">Cancel</a>
                </div>
            </form>

        </div>
    </div>
</div>

</body>
</html>