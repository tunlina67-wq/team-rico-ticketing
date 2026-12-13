<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$role          = $_SESSION['user']['role'];
$name          = $_SESSION['user']['name'];
$currentUserId = (int)$_SESSION['user']['user_id'];

// ── Search (it_staff & admin) ──────────────────────────────────────
$searchQuery   = '';
$searchResults = [];
if (($role === 'it_staff' || $role === 'admin') && isset($_GET['search']) && trim($_GET['search']) !== '') {
    $searchQuery = trim($_GET['search']);
    $sq = '%' . $searchQuery . '%';
    if ($role === 'admin') {
        $srStmt = $conn->prepare("
            SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at,
                   u.name AS user_name, s.name AS staff_name
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.user_id
            LEFT JOIN users s ON t.assigned_staff_id = s.user_id
            WHERE t.subject LIKE ? OR t.description LIKE ? OR u.name LIKE ?
            ORDER BY t.updated_at DESC LIMIT 20
        ");
        $srStmt->bind_param("sss", $sq, $sq, $sq);
    } else {
        $srStmt = $conn->prepare("
            SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at,
                   u.name AS user_name, s.name AS staff_name
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.user_id
            LEFT JOIN users s ON t.assigned_staff_id = s.user_id
            WHERE t.assigned_staff_id = ? AND (t.subject LIKE ? OR t.description LIKE ?)
            ORDER BY t.updated_at DESC LIMIT 20
        ");
        $srStmt->bind_param("iss", $currentUserId, $sq, $sq);
    }
    $srStmt->execute();
    $searchResults = $srStmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ── Stats (role-aware) ──────────────────────────────────────────
if ($role === 'admin') {
    $total    = $conn->query("SELECT COUNT(*) AS t FROM tickets")->fetch_assoc()['t'] ?? 0;
    $open     = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='open'")->fetch_assoc()['t'] ?? 0;
    $progress = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='in_progress'")->fetch_assoc()['t'] ?? 0;
    $resolved = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='resolved'")->fetch_assoc()['t'] ?? 0;
    $closed   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='closed'")->fetch_assoc()['t'] ?? 0;
} elseif ($role === 'it_staff') {
    $total    = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE assigned_staff_id=$currentUserId")->fetch_assoc()['t'] ?? 0;
    $open     = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE assigned_staff_id=$currentUserId AND status='open'")->fetch_assoc()['t'] ?? 0;
    $progress = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE assigned_staff_id=$currentUserId AND status='in_progress'")->fetch_assoc()['t'] ?? 0;
    $resolved = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE assigned_staff_id=$currentUserId AND status='resolved'")->fetch_assoc()['t'] ?? 0;
    $closed   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE assigned_staff_id=$currentUserId AND status='closed'")->fetch_assoc()['t'] ?? 0;
} else {
    $total    = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE user_id=$currentUserId")->fetch_assoc()['t'] ?? 0;
    $open     = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE user_id=$currentUserId AND status='open'")->fetch_assoc()['t'] ?? 0;
    $progress = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE user_id=$currentUserId AND status='in_progress'")->fetch_assoc()['t'] ?? 0;
    $resolved = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE user_id=$currentUserId AND status='resolved'")->fetch_assoc()['t'] ?? 0;
    $closed   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE user_id=$currentUserId AND status='closed'")->fetch_assoc()['t'] ?? 0;
}

// ── Recent tickets (role-aware) ─────────────────────────────────
if ($role === 'admin') {
    $recentSQL = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name,
                  (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count
                  FROM tickets t LEFT JOIN users u ON t.user_id = u.user_id
                  ORDER BY t.updated_at DESC LIMIT 8";
} elseif ($role === 'it_staff') {
    $recentSQL = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name,
                  (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count
                  FROM tickets t LEFT JOIN users u ON t.user_id = u.user_id
                  WHERE t.assigned_staff_id = $currentUserId
                  ORDER BY t.updated_at DESC LIMIT 8";
} else {
    $recentSQL = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name,
                  (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count
                  FROM tickets t LEFT JOIN users u ON t.user_id = u.user_id
                  WHERE t.user_id = $currentUserId
                  ORDER BY t.updated_at DESC LIMIT 8";
}
$recentTickets = $conn->query($recentSQL);

// ── Admin extras ────────────────────────────────────────────────
$totalUsers = $totalVendors = $pendingSessions = 0;
if ($role === 'admin') {
    $totalUsers      = $conn->query("SELECT COUNT(*) AS t FROM users")->fetch_assoc()['t'] ?? 0;
    $totalVendors    = $conn->query("SELECT COUNT(*) AS t FROM vendors")->fetch_assoc()['t'] ?? 0;
    $pendingSessions = $conn->query("SELECT COUNT(*) AS t FROM remote_sessions WHERE session_link IS NULL OR session_link=''")->fetch_assoc()['t'] ?? 0;
}

// ── Recent comments (for dashboard preview) ──────────────────────
$recentComments = [];
if ($role === 'admin') {
    $rcSQL = "SELECT c.comment_text, c.created_at, u.name, u.role, t.ticket_id, t.subject
              FROM comments c
              LEFT JOIN users u ON c.user_id = u.user_id
              LEFT JOIN tickets t ON c.ticket_id = t.ticket_id
              ORDER BY c.created_at DESC LIMIT 5";
    $rcResult = $conn->query($rcSQL);
    if ($rcResult) $recentComments = $rcResult->fetch_all(MYSQLI_ASSOC);
} elseif ($role === 'it_staff') {
    $rcSQL = $conn->prepare("SELECT c.comment_text, c.created_at, u.name, u.role, t.ticket_id, t.subject
              FROM comments c
              LEFT JOIN users u ON c.user_id = u.user_id
              LEFT JOIN tickets t ON c.ticket_id = t.ticket_id
              WHERE t.assigned_staff_id = ?
              ORDER BY c.created_at DESC LIMIT 5");
    $rcSQL->bind_param("i", $currentUserId);
    $rcSQL->execute();
    $recentComments = $rcSQL->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $rcSQL = $conn->prepare("SELECT c.comment_text, c.created_at, u.name, u.role, t.ticket_id, t.subject
              FROM comments c
              LEFT JOIN users u ON c.user_id = u.user_id
              LEFT JOIN tickets t ON c.ticket_id = t.ticket_id
              WHERE t.user_id = ?
              ORDER BY c.created_at DESC LIMIT 5");
    $rcSQL->bind_param("i", $currentUserId);
    $rcSQL->execute();
    $recentComments = $rcSQL->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Team Rico</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:        #0d0f14;
            --surface:   #13161d;
            --surface2:  #1a1e28;
            --border:    rgba(255,255,255,0.07);
            --accent:    #4f8ef7;
            --accent2:   #7c5cfc;
            --success:   #30d68a;
            --warning:   #f5a623;
            --danger:    #f75f5f;
            --info:      #38c5f5;
            --text:      #e8eaf0;
            --muted:     #6b7280;
            --sidebar-w: 240px;
        }

        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }

        /* ── Sidebar ── */
        .sidebar { width: var(--sidebar-w); background: var(--surface); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; transition: transform .3s ease; }
        .sidebar-logo { padding: 28px 24px 20px; border-bottom: 1px solid var(--border); }
        .sidebar-logo .brand { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.15rem; color: var(--text); }
        .sidebar-logo .brand span { color: var(--accent); }
        .sidebar-logo .sub { font-size: .7rem; color: var(--muted); letter-spacing: .08em; text-transform: uppercase; margin-top: 3px; }
        .sidebar-user { padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
        .avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--accent), var(--accent2)); display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 700; font-size: .85rem; flex-shrink: 0; }
        .sidebar-user .uname { font-size: .85rem; font-weight: 500; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
        .sidebar-user .urole { font-size: .7rem; color: var(--muted); text-transform: capitalize; }
        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
        .nav-section { font-size: .65rem; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); padding: 10px 12px 6px; font-weight: 600; }
        .nav-link { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; color: var(--muted); text-decoration: none; font-size: .875rem; transition: all .18s; margin-bottom: 2px; }
        .nav-link:hover { background: var(--surface2); color: var(--text); }
        .nav-link.active { background: rgba(79,142,247,0.12); color: var(--accent); font-weight: 500; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid var(--border); }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 12px; border-radius: 8px; background: rgba(247,95,95,0.1); color: var(--danger); border: none; font-family: 'DM Sans', sans-serif; font-size: .875rem; cursor: pointer; text-decoration: none; transition: background .18s; }
        .btn-logout:hover { background: rgba(247,95,95,0.2); }

        /* ── Main ── */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-width: 0; }

        /* ── Topbar ── */
        .topbar { padding: 18px 32px; border-bottom: 1px solid var(--border); background: var(--surface); position: sticky; top: 0; z-index: 50; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .topbar-left h1 { font-family: 'Syne', sans-serif; font-size: 1.3rem; font-weight: 700; }
        .topbar-left p { font-size: .8rem; color: var(--muted); margin-top: 2px; }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        #clock { font-family: 'Syne', sans-serif; font-size: .8rem; color: var(--muted); }

        /* ── Search bar ── */
        .search-wrap { position: relative; }
        .search-wrap input {
            width: 260px; padding: 9px 16px 9px 38px;
            background: var(--surface2); border: 1px solid var(--border);
            border-radius: 10px; color: var(--text);
            font-family: 'DM Sans', sans-serif; font-size: .875rem;
            outline: none; transition: border-color .2s, box-shadow .2s;
        }
        .search-wrap input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(79,142,247,0.1); }
        .search-wrap .s-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: .9rem; pointer-events: none; }
        .btn-search {
            padding: 9px 16px; background: var(--accent); border: none; border-radius: 10px;
            color: #fff; font-family: 'Syne', sans-serif; font-size: .8rem; font-weight: 700;
            cursor: pointer; transition: opacity .2s;
        }
        .btn-search:hover { opacity: .85; }

        /* ── Content ── */
        .content { padding: 28px 32px; flex: 1; }

        /* ── Stat cards ── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 20px 18px; position: relative; overflow: hidden; transition: transform .2s, border-color .2s; }
        .stat-card:hover { transform: translateY(-2px); border-color: rgba(255,255,255,0.12); }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; border-radius: 14px 14px 0 0; }
        .sc-total::before  { background: linear-gradient(90deg, var(--accent), var(--accent2)); }
        .sc-open::before   { background: var(--danger); }
        .sc-prog::before   { background: var(--warning); }
        .sc-resolved::before { background: var(--info); }
        .sc-closed::before { background: var(--success); }
        .stat-label { font-size: .7rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); margin-bottom: 10px; }
        .stat-value { font-family: 'Syne', sans-serif; font-size: 2rem; font-weight: 800; line-height: 1; }
        .sv-total    { color: var(--accent); }
        .sv-open     { color: var(--danger); }
        .sv-progress { color: var(--warning); }
        .sv-resolved { color: var(--info); }
        .sv-closed   { color: var(--success); }
        .stat-card .stat-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-size: 1.8rem; opacity: .18; }

        /* ── Dashboard grid ── */
        .dashboard-grid { display: grid; grid-template-columns: 1fr 320px; gap: 20px; }
        @media (max-width: 1100px) { .dashboard-grid { grid-template-columns: 1fr; } }

        /* ── Panels ── */
        .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; padding: 18px 20px; border-bottom: 1px solid var(--border); }
        .panel-title { font-family: 'Syne', sans-serif; font-size: .95rem; font-weight: 700; }
        .panel-count { font-size: .72rem; color: var(--muted); background: var(--surface2); padding: 3px 10px; border-radius: 20px; border: 1px solid var(--border); }
        .panel-link { font-size: .8rem; color: var(--accent); text-decoration: none; }
        .panel-link:hover { text-decoration: underline; }

        /* ── Ticket table ── */
        .ticket-table { width: 100%; border-collapse: collapse; }
        .ticket-table th { font-size: .7rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); padding: 12px 20px; text-align: left; border-bottom: 1px solid var(--border); white-space: nowrap; }
        .ticket-table td { padding: 13px 20px; border-bottom: 1px solid var(--border); font-size: .875rem; vertical-align: middle; }
        .ticket-table tr:last-child td { border-bottom: none; }
        .ticket-table tr:hover td { background: rgba(255,255,255,0.02); }
        .ticket-subject { color: var(--text); font-weight: 500; }
        .ticket-id { font-family: 'Syne', sans-serif; font-size: .75rem; color: var(--muted); }

        /* Badges */
        .badge { display: inline-flex; align-items: center; gap: 4px; font-size: .68rem; font-weight: 600; padding: 3px 9px; border-radius: 20px; white-space: nowrap; }
        .badge-open       { background: rgba(247,95,95,0.12);  color: #f98989; border: 1px solid rgba(247,95,95,0.2); }
        .badge-in_progress{ background: rgba(245,166,35,0.12); color: #f5c842; border: 1px solid rgba(245,166,35,0.2); }
        .badge-resolved   { background: rgba(56,197,245,0.12); color: var(--info); border: 1px solid rgba(56,197,245,0.2); }
        .badge-closed     { background: rgba(48,214,138,0.12); color: var(--success); border: 1px solid rgba(48,214,138,0.2); }
        .pri-high   { color: var(--danger); font-size: .78rem; font-weight: 600; }
        .pri-medium { color: var(--warning); font-size: .78rem; font-weight: 600; }
        .pri-low    { color: var(--success); font-size: .78rem; font-weight: 600; }

        .comment-count-badge {
            display: inline-flex; align-items: center; gap: 3px;
            font-size: .7rem; color: var(--muted);
            background: var(--surface2); border: 1px solid var(--border);
            padding: 2px 8px; border-radius: 20px;
        }

        /* Empty state */
        .empty-state { text-align: center; padding: 48px 20px; color: var(--muted); }
        .empty-state .e-icon { font-size: 2.5rem; margin-bottom: 12px; }
        .empty-state p { font-size: .9rem; }

        /* ── Quick Actions ── */
        .action-list { padding: 8px; }
        .action-btn { display: flex; align-items: center; gap: 14px; padding: 12px; border-radius: 10px; text-decoration: none; color: var(--text); transition: background .18s; }
        .action-btn:hover { background: var(--surface2); }
        .a-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .a-icon.green  { background: rgba(48,214,138,0.12); }
        .a-icon.blue   { background: rgba(79,142,247,0.12); }
        .a-icon.purple { background: rgba(124,92,252,0.12); }
        .a-icon.orange { background: rgba(245,166,35,0.12); }
        .a-icon.dark   { background: rgba(255,255,255,0.06); }
        .a-icon.red    { background: rgba(247,95,95,0.10); }
        .a-title { font-size: .875rem; font-weight: 500; }
        .a-desc  { font-size: .75rem; color: var(--muted); margin-top: 2px; }
        .a-arrow { margin-left: auto; color: var(--muted); font-size: 1.1rem; }

        /* ── Status bar ── */
        .status-bar { padding: 16px 20px; display: flex; flex-direction: column; gap: 12px; }
        .status-item { display: flex; gap: 8px; align-items: center; }
        .status-label { display: flex; align-items: center; gap: 6px; font-size: .8rem; color: var(--muted); }
        .status-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        .status-count { font-family: 'Syne', sans-serif; font-weight: 700; font-size: .9rem; }
        .progress-wrap { height: 4px; background: var(--surface2); border-radius: 4px; overflow: hidden; margin-top: 0; }
        .progress-fill { height: 100%; border-radius: 4px; transition: width .6s ease; }

        /* ── Search results ── */
        .search-results-panel { margin-bottom: 28px; }
        .search-results-panel .sr-header { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .search-results-panel .sr-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem; }
        .search-results-panel .sr-query { font-size: .82rem; color: var(--accent); background: rgba(79,142,247,0.1); padding: 3px 10px; border-radius: 20px; }
        .sr-clear { font-size: .8rem; color: var(--muted); text-decoration: none; margin-left: auto; }
        .sr-clear:hover { color: var(--danger); }

        /* ── Recent comments ── */
        .comment-preview { padding: 12px 20px; border-bottom: 1px solid var(--border); transition: background .18s; }
        .comment-preview:last-child { border-bottom: none; }
        .comment-preview:hover { background: var(--surface2); }
        .cp-header { display: flex; align-items: center; gap: 8px; margin-bottom: 5px; }
        .cp-name { font-size: .82rem; font-weight: 600; }
        .cp-role-tag { font-size: .62rem; font-weight: 700; padding: 2px 6px; border-radius: 8px; text-transform: uppercase; }
        .rt-user   { background: rgba(48,214,138,0.12); color: var(--success); }
        .rt-staff  { background: rgba(79,142,247,0.12); color: var(--accent); }
        .rt-admin  { background: rgba(124,92,252,0.12); color: var(--accent2); }
        .cp-ticket { font-size: .72rem; color: var(--muted); margin-left: auto; }
        .cp-text { font-size: .82rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 240px; }
        .cp-link { text-decoration: none; color: inherit; display: block; }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .stat-card { animation: fadeUp .4s ease both; }
        .stat-card:nth-child(1){animation-delay:.05s} .stat-card:nth-child(2){animation-delay:.1s}
        .stat-card:nth-child(3){animation-delay:.15s} .stat-card:nth-child(4){animation-delay:.2s}
        .stat-card:nth-child(5){animation-delay:.25s}
    </style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">Team <span>Rico</span></div>
        <div class="sub">IT Support</div>
    </div>
    <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($name,0,2)) ?></div>
        <div>
            <div class="uname"><?= htmlspecialchars($name) ?></div>
            <div class="urole"><?= str_replace('_',' ',$role) ?></div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Menu</div>
        <a href="dashboard.php" class="nav-link active">🏠 Dashboard</a>
        <a href="tickets.php" class="nav-link">🎫 Tickets</a>
        <?php if ($role === 'user' || $role === 'admin'): ?>
        <a href="create_ticket.php" class="nav-link">➕ New Ticket</a>
        <?php endif; ?>
        <a href="remote_sessions.php" class="nav-link">💻 Remote Sessions</a>
        <?php if ($role === 'admin'): ?>
        <div class="nav-section" style="margin-top:8px;">Admin</div>
        <a href="reports.php" class="nav-link">📊 Reports</a>
        <a href="add_vendor.php" class="nav-link">🏢 Vendors</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout">🚪 Logout</a>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main">

    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <h1>👋 Welcome back, <?= htmlspecialchars(explode(' ', $name)[0]) ?></h1>
            <p id="clock"></p>
        </div>
        <div class="topbar-right">
            <?php if ($role === 'it_staff' || $role === 'admin'): ?>
            <form method="GET" action="dashboard.php" style="display:flex; gap:8px; align-items:center;">
                <div class="search-wrap">
                    <span class="s-icon">🔍</span>
                    <input type="text" name="search" placeholder="Search tickets…"
                           value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <button type="submit" class="btn-search">Search</button>
            </form>
            <?php endif; ?>
        </div>
    </header>

    <!-- Content -->
    <div class="content">

        <!-- Search Results -->
        <?php if ($searchQuery !== ''): ?>
        <div class="search-results-panel">
            <div class="sr-header">
                <span class="sr-title">🔎 Search Results</span>
                <span class="sr-query">"<?= htmlspecialchars($searchQuery) ?>"</span>
                <a href="dashboard.php" class="sr-clear">✕ Clear</a>
            </div>
            <div class="panel">
                <?php if (count($searchResults) > 0): ?>
                <table class="ticket-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Submitted By</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($searchResults as $row):
                        $statusClass = 'badge-' . $row['status'];
                        $priClass    = 'pri-' . $row['priority'];
                        $updated     = date('d M Y', strtotime($row['updated_at']));
                    ?>
                    <tr>
                        <td><span class="ticket-id">#<?= $row['ticket_id'] ?></span></td>
                        <td><a href="edit_ticket.php?id=<?= $row['ticket_id'] ?>" style="text-decoration:none;"><span class="ticket-subject"><?= htmlspecialchars($row['subject']) ?></span></a></td>
                        <td style="font-size:.8rem; color:var(--muted);"><?= htmlspecialchars($row['user_name'] ?? '-') ?></td>
                        <td><span class="badge <?= $statusClass ?>"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span></td>
                        <td><span class="<?= $priClass ?>"><?= ucfirst($row['priority']) ?></span></td>
                        <td style="font-size:.75rem; color:var(--muted);"><?= $updated ?></td>
                        <td>
                            <a href="comments.php?ticket_id=<?= $row['ticket_id'] ?>" style="font-size:.78rem; color:var(--accent); text-decoration:none;">💬 Comments</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <div class="e-icon">🔍</div>
                    <p>No tickets found for "<?= htmlspecialchars($searchQuery) ?>"</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card sc-total">
                <div class="stat-label">Total Tickets</div>
                <div class="stat-value sv-total"><?= $total ?></div>
                <div class="stat-icon">🎫</div>
            </div>
            <div class="stat-card sc-open">
                <div class="stat-label">Open</div>
                <div class="stat-value sv-open"><?= $open ?></div>
                <div class="stat-icon">🔴</div>
            </div>
            <div class="stat-card sc-prog">
                <div class="stat-label">In Progress</div>
                <div class="stat-value sv-progress"><?= $progress ?></div>
                <div class="stat-icon">⚙️</div>
            </div>
            <div class="stat-card sc-resolved">
                <div class="stat-label">Resolved</div>
                <div class="stat-value sv-resolved"><?= $resolved ?></div>
                <div class="stat-icon">✅</div>
            </div>
            <div class="stat-card sc-closed">
                <div class="stat-label">Closed</div>
                <div class="stat-value sv-closed"><?= $closed ?></div>
                <div class="stat-icon">🔒</div>
            </div>
        </div>

        <!-- Main grid -->
        <div class="dashboard-grid">

            <!-- Left: recent tickets -->
            <div style="display:flex; flex-direction:column; gap:20px;">

                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">🎫 Recent Tickets</span>
                        <a href="tickets.php" class="panel-link">View all →</a>
                    </div>
                    <?php if ($recentTickets && $recentTickets->num_rows > 0): ?>
                    <table class="ticket-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subject</th>
                                <?php if ($role !== 'user'): ?><th>User</th><?php endif; ?>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Updated</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $recentTickets->fetch_assoc()):
                            $statusClass = 'badge-' . $row['status'];
                            $priClass    = 'pri-' . $row['priority'];
                            $updated     = date('d M Y', strtotime($row['updated_at']));
                        ?>
                        <tr>
                            <td><span class="ticket-id">#<?= $row['ticket_id'] ?></span></td>
                            <td>
                                <a href="edit_ticket.php?id=<?= $row['ticket_id'] ?>" style="text-decoration:none;">
                                    <span class="ticket-subject"><?= htmlspecialchars($row['subject']) ?></span>
                                </a>
                            </td>
                            <?php if ($role !== 'user'): ?>
                            <td style="font-size:.8rem; color:var(--muted);"><?= htmlspecialchars($row['user_name'] ?? '-') ?></td>
                            <?php endif; ?>
                            <td><span class="badge <?= $statusClass ?>"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span></td>
                            <td><span class="<?= $priClass ?>"><?= ucfirst($row['priority']) ?></span></td>
                            <td style="font-size:.75rem; color:var(--muted); white-space:nowrap;"><?= $updated ?></td>
                            <td>
                                <a href="comments.php?ticket_id=<?= $row['ticket_id'] ?>" style="text-decoration:none;">
                                    <span class="comment-count-badge">💬 <?= (int)$row['comment_count'] ?></span>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="e-icon">🎫</div>
                        <p>No tickets yet. <?= $role === 'user' ? 'Create your first ticket!' : 'No tickets assigned.' ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Comments Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">💬 Recent Comments</span>
                        <span class="panel-count"><?= count($recentComments) ?></span>
                    </div>
                    <?php if (count($recentComments) > 0): ?>
                        <?php foreach ($recentComments as $rc):
                            $rcRole = $rc['role'];
                            $rcRoleClass = $rcRole === 'admin' ? 'rt-admin' : ($rcRole === 'it_staff' ? 'rt-staff' : 'rt-user');
                            $rcRoleLabel = $rcRole === 'admin' ? 'Admin' : ($rcRole === 'it_staff' ? 'IT Staff' : 'User');
                        ?>
                        <a href="comments.php?ticket_id=<?= $rc['ticket_id'] ?>" class="cp-link">
                            <div class="comment-preview">
                                <div class="cp-header">
                                    <span class="cp-name"><?= htmlspecialchars($rc['name'] ?? '?') ?></span>
                                    <span class="cp-role-tag <?= $rcRoleClass ?>"><?= $rcRoleLabel ?></span>
                                    <span class="cp-ticket">Ticket #<?= $rc['ticket_id'] ?></span>
                                </div>
                                <div class="cp-text"><?= htmlspecialchars($rc['comment_text']) ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="e-icon">💬</div>
                        <p>No comments yet.</p>
                    </div>
                    <?php endif; ?>
                </div>

            </div><!-- /left -->

            <!-- Right column -->
            <div style="display:flex; flex-direction:column; gap:20px;">

                <!-- Quick Actions -->
                <div class="panel">
                    <div class="panel-header"><span class="panel-title">⚡ Quick Actions</span></div>
                    <div class="action-list">
                        <?php if ($role === 'user' || $role === 'admin'): ?>
                        <a href="create_ticket.php" class="action-btn">
                            <span class="a-icon green">➕</span>
                            <span class="a-text"><div class="a-title">New Ticket</div><div class="a-desc">Submit a support request</div></span>
                            <span class="a-arrow">›</span>
                        </a>
                        <?php endif; ?>
                        <a href="tickets.php" class="action-btn">
                            <span class="a-icon blue">📋</span>
                            <span class="a-text"><div class="a-title">View Tickets</div><div class="a-desc">Browse all your tickets</div></span>
                            <span class="a-arrow">›</span>
                        </a>
                        <a href="remote_sessions.php" class="action-btn">
                            <span class="a-icon purple">💻</span>
                            <span class="a-text"><div class="a-title">Remote Sessions</div><div class="a-desc"><?= $role === 'user' ? 'Request remote help' : 'Manage sessions' ?></div></span>
                            <span class="a-arrow">›</span>
                        </a>
                        <?php if ($role === 'admin'): ?>
                        <a href="reports.php" class="action-btn">
                            <span class="a-icon orange">📊</span>
                            <span class="a-text"><div class="a-title">Reports</div><div class="a-desc">Analytics & insights</div></span>
                            <span class="a-arrow">›</span>
                        </a>
                        <a href="add_vendor.php" class="action-btn">
                            <span class="a-icon dark">🏢</span>
                            <span class="a-text"><div class="a-title">Add Vendor</div><div class="a-desc">Manage vendor list</div></span>
                            <span class="a-arrow">›</span>
                        </a>
                        <?php endif; ?>
                        <a href="logout.php" class="action-btn">
                            <span class="a-icon red">🚪</span>
                            <span class="a-text"><div class="a-title">Logout</div><div class="a-desc">End your session</div></span>
                            <span class="a-arrow">›</span>
                        </a>
                    </div>
                </div>

                <!-- Status Breakdown -->
                <?php if ($total > 0): ?>
                <div class="panel">
                    <div class="panel-header"><span class="panel-title">📊 Status Breakdown</span></div>
                    <div class="status-bar">
                        <?php
                        $items = [
                            ['Open',        $open,     'var(--danger)',  '#f75f5f'],
                            ['In Progress', $progress, 'var(--warning)', '#f5a623'],
                            ['Resolved',    $resolved, 'var(--info)',    '#38c5f5'],
                            ['Closed',      $closed,   'var(--success)', '#30d68a'],
                        ];
                        foreach ($items as [$label, $count, $color, $hex]):
                            $pct = $total > 0 ? round(($count / $total) * 100) : 0;
                        ?>
                        <div class="status-item">
                            <div style="flex:1;">
                                <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                                    <span class="status-label">
                                        <span class="status-dot" style="background:<?= $hex ?>"></span>
                                        <?= $label ?>
                                    </span>
                                    <span class="status-count" style="color:<?= $color ?>;"><?= $count ?></span>
                                </div>
                                <div class="progress-wrap">
                                    <div class="progress-fill" style="width:<?= $pct ?>%; background:<?= $hex ?>;"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Admin System Info -->
                <?php if ($role === 'admin'): ?>
                <div class="panel">
                    <div class="panel-header"><span class="panel-title">🖥 System Info</span></div>
                    <div class="status-bar">
                        <div class="status-item" style="justify-content:space-between;">
                            <span style="font-size:.82rem; color:var(--muted);">👥 Total Users</span>
                            <span style="font-family:'Syne',sans-serif; font-weight:700;"><?= $totalUsers ?></span>
                        </div>
                        <div class="status-item" style="justify-content:space-between;">
                            <span style="font-size:.82rem; color:var(--muted);">🏢 Vendors</span>
                            <span style="font-family:'Syne',sans-serif; font-weight:700;"><?= $totalVendors ?></span>
                        </div>
                        <div class="status-item" style="justify-content:space-between;">
                            <span style="font-size:.82rem; color:var(--muted);">⏳ Pending Sessions</span>
                            <span style="font-family:'Syne',sans-serif; font-weight:700; color:<?= $pendingSessions > 0 ? 'var(--warning)' : 'var(--success)' ?>;"><?= $pendingSessions ?></span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div><!-- /right -->
        </div><!-- /dashboard-grid -->

    </div><!-- /content -->
</div><!-- /main -->

<script>
function tick() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('clock').textContent =
        now.toLocaleDateString('en-GB', {weekday:'short', day:'2-digit', month:'short', year:'numeric'}) + '  ' + h + ':' + m + ':' + s;
}
tick();
setInterval(tick, 1000);
</script>

</body>
</html>