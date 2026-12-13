<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$role          = $_SESSION['user']['role'];
$currentUserId = (int)$_SESSION['user']['user_id'];
$flash         = ['type' => '', 'msg' => ''];

// ── Handle POST actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // USER: request a session — ticket must belong to them
    if ($role === 'user' && isset($_POST['ticket_id'])) {
        $tid = intval($_POST['ticket_id']);

        $chk = $conn->prepare("SELECT ticket_id FROM tickets WHERE ticket_id = ? AND user_id = ?");
        $chk->bind_param("ii", $tid, $currentUserId);
        $chk->execute();

        if ($chk->get_result()->num_rows > 0) {
            // prevent duplicate pending request for same ticket
            $dup = $conn->prepare("SELECT session_id FROM remote_sessions WHERE ticket_id = ? AND (session_link IS NULL OR session_link = '')");
            $dup->bind_param("i", $tid);
            $dup->execute();
            if ($dup->get_result()->num_rows > 0) {
                $flash = ['type' => 'warn', 'msg' => 'A pending session already exists for that ticket.'];
            } else {
                $ins = $conn->prepare("INSERT INTO remote_sessions (ticket_id, user_id, started_at) VALUES (?, ?, NOW())");
                $ins->bind_param("ii", $tid, $currentUserId);
                $ins->execute();
                $flash = ['type' => 'ok', 'msg' => 'Remote session requested. IT staff will generate your link shortly.'];
            }
        } else {
            $flash = ['type' => 'err', 'msg' => 'Invalid ticket — you can only request sessions for your own tickets.'];
        }
    }

    // IT STAFF: generate a link for a pending session
    if ($role === 'it_staff' && isset($_POST['session_id'])) {
        $sid  = intval($_POST['session_id']);
        $link = "https://remotesupport.teamrico.internal/session/" . bin2hex(random_bytes(10));
        $upd  = $conn->prepare("UPDATE remote_sessions SET session_link = ?, staff_id = ? WHERE session_id = ?");
        $upd->bind_param("sii", $link, $currentUserId, $sid);
        $upd->execute();
        $flash = ['type' => 'ok', 'msg' => 'Session link generated successfully.'];
    }

    // ADMIN: delete a session
    if ($role === 'admin' && isset($_POST['delete_id'])) {
        $did = intval($_POST['delete_id']);
        $del = $conn->prepare("DELETE FROM remote_sessions WHERE session_id = ?");
        $del->bind_param("i", $did);
        $del->execute();
        $flash = ['type' => 'ok', 'msg' => 'Session deleted successfully.'];
    }
}

// ── Fetch user's own open tickets for the dropdown ──────────────
$userTickets = [];
if ($role === 'user') {
    $tq = $conn->prepare("SELECT ticket_id, subject FROM tickets WHERE user_id = ? AND status NOT IN ('closed') ORDER BY created_at DESC");
    $tq->bind_param("i", $currentUserId);
    $tq->execute();
    $userTickets = $tq->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ── Fetch sessions (role-aware) ─────────────────────────────────
if ($role === 'user') {
    $sql = "SELECT r.*, t.subject, u.name AS staff_name
            FROM remote_sessions r
            LEFT JOIN tickets t ON r.ticket_id = t.ticket_id
            LEFT JOIN users u   ON r.staff_id  = u.user_id
            WHERE r.user_id = $currentUserId
            ORDER BY r.started_at DESC";
} else {
    $sql = "SELECT r.*, t.subject, u.name AS staff_name, req.name AS requester_name
            FROM remote_sessions r
            LEFT JOIN tickets t   ON r.ticket_id = t.ticket_id
            LEFT JOIN users u     ON r.staff_id  = u.user_id
            LEFT JOIN users req   ON r.user_id   = req.user_id
            ORDER BY r.started_at DESC";
}
$sessions = $conn->query($sql);
$rows = [];
$pendingCount = 0;
if ($sessions) {
    while ($r = $sessions->fetch_assoc()) {
        $rows[] = $r;
        if (empty($r['session_link'])) $pendingCount++;
    }
}
$totalSessions = count($rows);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remote Sessions — Team Rico</title>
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
            --success:  #30d68a;
            --warning:  #f5a623;
            --danger:   #f75f5f;
            --info:     #38c5f5;
            --text:     #e8eaf0;
            --muted:    #6b7280;
            --sidebar-w: 240px;
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; }

        /* ── Sidebar ── */
        .sidebar { width: var(--sidebar-w); background: var(--surface); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 100; }
        .sidebar-logo { padding: 28px 24px 20px; border-bottom: 1px solid var(--border); }
        .sidebar-logo .brand { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.15rem; }
        .sidebar-logo .brand span { color: var(--accent); }
        .sidebar-logo .sub { font-size: .7rem; color: var(--muted); letter-spacing: .08em; text-transform: uppercase; margin-top: 3px; }
        .sidebar-user { padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
        .avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--accent), var(--accent2)); display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 700; font-size: .85rem; flex-shrink: 0; }
        .uname { font-size: .85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
        .urole { font-size: .7rem; color: var(--muted); text-transform: capitalize; }
        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
        .nav-section { font-size: .65rem; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); padding: 10px 12px 6px; font-weight: 600; }
        .nav-link { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; color: var(--muted); text-decoration: none; font-size: .875rem; transition: all .18s; margin-bottom: 2px; }
        .nav-link:hover { background: var(--surface2); color: var(--text); }
        .nav-link.active { background: rgba(79,142,247,0.12); color: var(--accent); font-weight: 500; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid var(--border); }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 12px; border-radius: 8px; background: rgba(247,95,95,0.1); color: var(--danger); border: none; font-family: 'DM Sans', sans-serif; font-size: .875rem; cursor: pointer; text-decoration: none; transition: background .18s; }
        .btn-logout:hover { background: rgba(247,95,95,0.2); }

        /* ── Main ── */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
        .topbar { padding: 20px 32px; border-bottom: 1px solid var(--border); background: var(--surface); position: sticky; top: 0; z-index: 50; display: flex; align-items: center; justify-content: space-between; }
        .topbar h1 { font-family: 'Syne', sans-serif; font-size: 1.3rem; font-weight: 700; }
        .topbar p { font-size: .8rem; color: var(--muted); margin-top: 2px; }
        .topbar-pills { display: flex; gap: 10px; }
        .pill { font-size: .72rem; font-weight: 600; padding: 5px 12px; border-radius: 20px; }
        .pill-blue   { background: rgba(79,142,247,0.12); color: var(--accent);  border: 1px solid rgba(79,142,247,0.25); }
        .pill-orange { background: rgba(245,166,35,0.12); color: var(--warning); border: 1px solid rgba(245,166,35,0.25); }

        .content { padding: 28px 32px; }

        /* ── Flash ── */
        .flash { display: flex; align-items: center; gap: 10px; padding: 13px 18px; border-radius: 10px; font-size: .875rem; margin-bottom: 24px; animation: fadeUp .35s ease both; }
        .flash-ok   { background: rgba(48,214,138,0.10);  color: #4debb0; border: 1px solid rgba(48,214,138,0.2); }
        .flash-err  { background: rgba(247,95,95,0.10);   color: #f98989; border: 1px solid rgba(247,95,95,0.2); }
        .flash-warn { background: rgba(245,166,35,0.10);  color: #f7c163; border: 1px solid rgba(245,166,35,0.2); }

        /* ── Request Card (user only) ── */
        .request-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px 28px; margin-bottom: 28px; animation: fadeUp .4s ease both; }
        .request-card h3 { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; margin-bottom: 5px; }
        .request-card p  { font-size: .82rem; color: var(--muted); margin-bottom: 18px; }
        .request-form { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
        .form-field { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 220px; }
        .form-field label { font-size: .7rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .form-field select { background: var(--surface2); border: 1px solid var(--border); border-radius: 9px; padding: 11px 36px 11px 14px; color: var(--text); font-family: 'DM Sans', sans-serif; font-size: .875rem; outline: none; cursor: pointer; transition: border-color .2s, box-shadow .2s; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236b7280' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; }
        .form-field select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(79,142,247,0.12); }
        .form-field select option { background: var(--surface2); }
        .btn-request { padding: 11px 24px; background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none; border-radius: 9px; color: #fff; font-family: 'Syne', sans-serif; font-size: .875rem; font-weight: 700; cursor: pointer; white-space: nowrap; transition: opacity .2s, transform .15s, box-shadow .2s; box-shadow: 0 4px 16px rgba(79,142,247,0.25); }
        .btn-request:hover { opacity: .9; transform: translateY(-1px); box-shadow: 0 6px 22px rgba(79,142,247,0.35); }
        .no-tickets { font-size: .85rem; color: var(--muted); background: var(--surface2); border: 1px dashed var(--border); border-radius: 9px; padding: 14px 18px; }

        /* ── Panel ── */
        .panel { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; animation: fadeUp .5s ease both; animation-delay: .1s; }
        .panel-header { padding: 16px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .panel-title { font-family: 'Syne', sans-serif; font-size: .95rem; font-weight: 700; }
        .panel-count { font-size: .75rem; color: var(--muted); background: var(--surface2); padding: 3px 10px; border-radius: 20px; border: 1px solid var(--border); }

        /* ── Session Cards ── */
        .session-list { padding: 16px; display: flex; flex-direction: column; gap: 12px; }
        .session-card { background: var(--surface2); border: 1px solid var(--border); border-radius: 11px; padding: 18px 20px; display: flex; align-items: center; gap: 18px; transition: border-color .2s; animation: fadeUp .4s ease both; }
        .session-card:hover { border-color: rgba(255,255,255,0.12); }
        .session-icon { width: 44px; height: 44px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
        .icon-pending { background: rgba(245,166,35,0.12); }
        .icon-active  { background: rgba(48,214,138,0.10); }
        .session-info { flex: 1; min-width: 0; }
        .session-subject { font-weight: 600; font-size: .9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 5px; }
        .session-meta { display: flex; flex-wrap: wrap; gap: 12px; }
        .meta-item { font-size: .75rem; color: var(--muted); }

        /* Badges */
        .status-badge { display: inline-flex; align-items: center; gap: 5px; font-size: .7rem; font-weight: 600; padding: 4px 10px; border-radius: 20px; white-space: nowrap; flex-shrink: 0; }
        .status-badge::before { content: ''; width: 5px; height: 5px; border-radius: 50%; }
        .badge-pending { background: rgba(245,166,35,0.12); color: var(--warning); border: 1px solid rgba(245,166,35,0.2); }
        .badge-pending::before { background: var(--warning); animation: blink 1.4s infinite; }
        .badge-active  { background: rgba(48,214,138,0.10); color: var(--success); border: 1px solid rgba(48,214,138,0.2); }
        .badge-active::before  { background: var(--success); }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

        /* Action buttons */
        .session-actions { display: flex; gap: 8px; flex-shrink: 0; align-items: center; }
        .btn-join     { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; background:rgba(48,214,138,0.12); color:var(--success); border:1px solid rgba(48,214,138,0.25); border-radius:8px; font-family:'DM Sans',sans-serif; font-size:.8rem; font-weight:600; text-decoration:none; transition:all .18s; }
        .btn-join:hover { background:rgba(48,214,138,0.22); transform:translateY(-1px); }
        .btn-generate { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; background:rgba(79,142,247,0.12); color:var(--accent); border:1px solid rgba(79,142,247,0.25); border-radius:8px; font-family:'DM Sans',sans-serif; font-size:.8rem; font-weight:600; cursor:pointer; transition:all .18s; }
        .btn-generate:hover { background:rgba(79,142,247,0.22); transform:translateY(-1px); }
        .btn-delete   { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; background:rgba(247,95,95,0.08); color:var(--danger); border:1px solid rgba(247,95,95,0.2); border-radius:8px; font-family:'DM Sans',sans-serif; font-size:.8rem; font-weight:600; cursor:pointer; transition:all .18s; }
        .btn-delete:hover { background:rgba(247,95,95,0.18); transform:translateY(-1px); }

        /* Empty */
        .empty-state { text-align:center; padding:52px 20px; color:var(--muted); }
        .empty-state .e-icon { font-size:2.5rem; margin-bottom:12px; }
        .empty-state p { font-size:.875rem; line-height:1.7; }

        @keyframes fadeUp { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
        ::-webkit-scrollbar{width:5px} ::-webkit-scrollbar-track{background:transparent} ::-webkit-scrollbar-thumb{background:var(--surface2);border-radius:10px}
    </style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">Team <span>Rico</span></div>
        <div class="sub">IT Support Management</div>
    </div>
    <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($_SESSION['user']['name'], 0, 2)) ?></div>
        <div>
            <div class="uname"><?= htmlspecialchars($_SESSION['user']['name']) ?></div>
            <div class="urole"><?= str_replace('_', ' ', $role) ?></div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="dashboard.php"       class="nav-link">🏠 Dashboard</a>
        <a href="tickets.php"         class="nav-link">🎫 Tickets</a>
        <?php if ($role === 'user' || $role === 'admin'): ?>
        <a href="create_ticket.php"   class="nav-link">➕ New Ticket</a>
        <?php endif; ?>
        <a href="remote_sessions.php" class="nav-link active">💻 Remote Sessions</a>
        <?php if ($role === 'admin'): ?>
        <div class="nav-section" style="margin-top:8px;">Admin</div>
        <a href="reports.php"   class="nav-link">📊 Reports</a>
        <a href="add_vendor.php" class="nav-link">🏢 Vendors</a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout">🚪 Logout</a>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main">

    <div class="topbar">
        <div>
            <h1>💻 Remote Sessions</h1>
            <p>
                <?php if ($role === 'user'): ?>Request remote support for your tickets
                <?php elseif ($role === 'it_staff'): ?>Accept pending requests and generate access links
                <?php else: ?>View and manage all remote support sessions
                <?php endif; ?>
            </p>
        </div>
        <div class="topbar-pills">
            <span class="pill pill-blue"><?= $totalSessions ?> session<?= $totalSessions !== 1 ? 's' : '' ?></span>
            <?php if ($pendingCount > 0): ?>
            <span class="pill pill-orange"><?= $pendingCount ?> pending</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="content">

        <!-- Flash -->
        <?php if ($flash['msg']): ?>
        <div class="flash flash-<?= $flash['type'] ?>">
            <?= $flash['type'] === 'ok' ? '✅' : ($flash['type'] === 'warn' ? '⚠️' : '❌') ?>
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
        <?php endif; ?>

        <!-- ── USER: Request form ── -->
        <?php if ($role === 'user'): ?>
        <div class="request-card">
            <h3>🖥 Request a Remote Session</h3>
            <p>Choose one of your open tickets below. An IT staff member will connect remotely to help you.</p>
            <?php if (count($userTickets) > 0): ?>
            <form method="POST" class="request-form">
                <div class="form-field">
                    <label>Select Your Ticket</label>
                    <select name="ticket_id" required>
                        <option value="">— Choose a ticket —</option>
                        <?php foreach ($userTickets as $t): ?>
                        <option value="<?= $t['ticket_id'] ?>">
                            #<?= $t['ticket_id'] ?> — <?= htmlspecialchars($t['subject']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-request">Request Session →</button>
            </form>
            <?php else: ?>
            <div class="no-tickets">
                You have no open tickets. <a href="create_ticket.php" style="color:var(--accent);">Create a ticket first →</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- ── Sessions List ── -->
        <div class="panel">
            <div class="panel-header">
                <span class="panel-title">
                    <?= $role === 'user' ? 'Your Sessions' : 'All Sessions' ?>
                </span>
                <span class="panel-count"><?= $totalSessions ?> record<?= $totalSessions !== 1 ? 's' : '' ?></span>
            </div>

            <?php if (count($rows) > 0): ?>
            <div class="session-list">
                <?php foreach ($rows as $i => $row):
                    $isPending = empty($row['session_link']);
                    $subject   = htmlspecialchars($row['subject'] ?? 'Ticket #' . $row['ticket_id']);
                    $started   = date('d M Y, H:i', strtotime($row['started_at']));
                ?>
                <div class="session-card" style="animation-delay:<?= $i * 0.05 ?>s">

                    <div class="session-icon <?= $isPending ? 'icon-pending' : 'icon-active' ?>">
                        <?= $isPending ? '⏳' : '🔗' ?>
                    </div>

                    <div class="session-info">
                        <div class="session-subject"><?= $subject ?></div>
                        <div class="session-meta">
                            <span class="meta-item">🎫 Ticket #<?= $row['ticket_id'] ?></span>
                            <span class="meta-item">🕐 <?= $started ?></span>
                            <?php if (!empty($row['staff_name'])): ?>
                            <span class="meta-item">👤 <?= htmlspecialchars($row['staff_name']) ?></span>
                            <?php endif; ?>
                            <?php if ($role !== 'user' && !empty($row['requester_name'])): ?>
                            <span class="meta-item">👥 <?= htmlspecialchars($row['requester_name']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <span class="status-badge <?= $isPending ? 'badge-pending' : 'badge-active' ?>">
                        <?= $isPending ? 'Pending' : 'Active' ?>
                    </span>

                    <div class="session-actions">
                        <!-- Join link (everyone, when link exists) -->
                        <?php if (!$isPending): ?>
                        <a href="<?= htmlspecialchars($row['session_link']) ?>"
                           target="_blank" class="btn-join">🖥 Join</a>
                        <?php endif; ?>

                        <!-- IT staff: generate link for pending sessions -->
                        <?php if ($role === 'it_staff' && $isPending): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="session_id" value="<?= $row['session_id'] ?>">
                            <button type="submit" class="btn-generate">🔗 Generate Link</button>
                        </form>
                        <?php endif; ?>

                        <!-- Admin: delete -->
                        <?php if ($role === 'admin'): ?>
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Delete this session?')">
                            <input type="hidden" name="delete_id" value="<?= $row['session_id'] ?>">
                            <button type="submit" class="btn-delete">🗑 Delete</button>
                        </form>
                        <?php endif; ?>
                    </div>

                </div>
                <?php endforeach; ?>
            </div>

            <?php else: ?>
            <div class="empty-state">
                <div class="e-icon">💻</div>
                <p>
                    <?php if ($role === 'user'): ?>No remote sessions yet.<br>Select a ticket above to request one.
                    <?php elseif ($role === 'it_staff'): ?>No sessions have been requested yet.<br>Check back when a user submits a request.
                    <?php else: ?>No remote sessions found in the system.
                    <?php endif; ?>
                </p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>
