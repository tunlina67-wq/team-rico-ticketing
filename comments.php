<?php
// comments.php — Standalone comment page for a ticket
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$role          = $_SESSION['user']['role'];
$currentUserId = (int)$_SESSION['user']['user_id'];
$ticketId      = intval($_GET['ticket_id'] ?? 0);

if (!$ticketId) {
    header("Location: tickets.php");
    exit();
}

// Load ticket — access control
if ($role === 'user') {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE ticket_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $ticketId, $currentUserId);
} elseif ($role === 'it_staff') {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE ticket_id = ? AND assigned_staff_id = ?");
    $stmt->bind_param("ii", $ticketId, $currentUserId);
} else {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE ticket_id = ?");
    $stmt->bind_param("i", $ticketId);
}
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();

if (!$ticket) {
    // it_staff: also allow view if not assigned but still show comments
    if ($role === 'it_staff') {
        $stmt2 = $conn->prepare("SELECT * FROM tickets WHERE ticket_id = ?");
        $stmt2->bind_param("i", $ticketId);
        $stmt2->execute();
        $ticket = $stmt2->get_result()->fetch_assoc();
        if (!$ticket) { header("Location: tickets.php"); exit(); }
    } else {
        header("Location: tickets.php");
        exit();
    }
}

$flash = ['type'=>'', 'msg'=>''];

// Handle new comment POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    $text = trim($_POST['comment_text']);
    if ($text !== '') {
        $ins = $conn->prepare("INSERT INTO comments (ticket_id, user_id, comment_text, created_at) VALUES (?, ?, ?, NOW())");
        $ins->bind_param("iis", $ticketId, $currentUserId, $text);
        if ($ins->execute()) {
            $flash = ['type'=>'ok', 'msg'=>'Comment posted.'];
        } else {
            $flash = ['type'=>'err', 'msg'=>'Failed to post comment.'];
        }
    }
}

// Handle delete comment (admin only)
if ($role === 'admin' && isset($_POST['delete_comment_id'])) {
    $cid = intval($_POST['delete_comment_id']);
    $del = $conn->prepare("DELETE FROM comments WHERE comment_id = ? AND ticket_id = ?");
    $del->bind_param("ii", $cid, $ticketId);
    $del->execute();
    $flash = ['type'=>'ok', 'msg'=>'Comment deleted.'];
}

// Load comments with user names
$commentsSQL = "
    SELECT c.comment_id, c.comment_text, c.created_at, u.name, u.role
    FROM comments c
    LEFT JOIN users u ON c.user_id = u.user_id
    WHERE c.ticket_id = ?
    ORDER BY c.created_at ASC
";
$cs = $conn->prepare($commentsSQL);
$cs->bind_param("i", $ticketId);
$cs->execute();
$comments = $cs->get_result()->fetch_all(MYSQLI_ASSOC);

$name = $_SESSION['user']['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comments — Ticket #<?= $ticketId ?> — Team Rico</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #0d0f14; --surface: #13161d; --surface2: #1a1e28;
            --border: rgba(255,255,255,0.07); --accent: #4f8ef7; --accent2: #7c5cfc;
            --success: #30d68a; --warning: #f5a623; --danger: #f75f5f;
            --info: #38c5f5; --text: #e8eaf0; --muted: #6b7280; --sidebar-w: 240px;
        }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; }

        /* Sidebar */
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

        /* Main */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
        .topbar { padding: 20px 32px; border-bottom: 1px solid var(--border); background: var(--surface); position: sticky; top: 0; z-index: 50; display: flex; align-items: center; gap: 16px; }
        .topbar h1 { font-family: 'Syne', sans-serif; font-size: 1.3rem; font-weight: 700; }
        .topbar p { font-size: .8rem; color: var(--muted); margin-top: 2px; }
        .content { padding: 28px 32px; max-width: 860px; }

        .flash { display: flex; align-items: center; gap: 10px; padding: 13px 18px; border-radius: 10px; font-size: .875rem; margin-bottom: 20px; }
        .flash-ok  { background: rgba(48,214,138,0.10); color: #4debb0; border: 1px solid rgba(48,214,138,0.2); }
        .flash-err { background: rgba(247,95,95,0.10);  color: #f98989; border: 1px solid rgba(247,95,95,0.2); }

        /* Ticket summary card */
        .ticket-summary {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 28px;
        }
        .ticket-summary .ts-subject {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
        .ticket-summary .ts-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: .8rem;
            color: var(--muted);
        }
        .badge { display: inline-flex; align-items: center; gap: 4px; font-size: .72rem; font-weight: 600; padding: 3px 10px; border-radius: 20px; }
        .badge-open     { background: rgba(247,95,95,0.12); color: #f98989; border: 1px solid rgba(247,95,95,0.2); }
        .badge-in_progress { background: rgba(245,166,35,0.12); color: #f5c842; border: 1px solid rgba(245,166,35,0.2); }
        .badge-resolved { background: rgba(56,197,245,0.12); color: var(--info); border: 1px solid rgba(56,197,245,0.2); }
        .badge-closed   { background: rgba(48,214,138,0.12); color: var(--success); border: 1px solid rgba(48,214,138,0.2); }
        .pri-high   { color: var(--danger); font-weight: 600; }
        .pri-medium { color: var(--warning); font-weight: 600; }
        .pri-low    { color: var(--success); font-weight: 600; }

        /* Comment thread */
        .thread-label {
            font-family: 'Syne', sans-serif;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 16px;
        }

        .comment-list { display: flex; flex-direction: column; gap: 14px; margin-bottom: 28px; }

        .comment-bubble {
            display: flex;
            gap: 14px;
            animation: fadeUp .3s ease both;
        }
        .comment-bubble.is-staff { flex-direction: row-reverse; }
        .comment-bubble.is-staff .bubble-body { background: rgba(79,142,247,0.10); border-color: rgba(79,142,247,0.2); }
        .comment-bubble.is-admin .bubble-body { background: rgba(124,92,252,0.10); border-color: rgba(124,92,252,0.2); }

        .bubble-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: .8rem;
            flex-shrink: 0;
        }
        .av-user   { background: rgba(48,214,138,0.2); color: var(--success); }
        .av-staff  { background: rgba(79,142,247,0.2); color: var(--accent); }
        .av-admin  { background: rgba(124,92,252,0.2); color: var(--accent2); }

        .bubble-body {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            flex: 1;
        }
        .bubble-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }
        .bubble-name { font-size: .85rem; font-weight: 600; }
        .bubble-role-tag {
            font-size: .65rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
            text-transform: uppercase;
            letter-spacing: .06em;
        }
        .rt-user   { background: rgba(48,214,138,0.12); color: var(--success); }
        .rt-staff  { background: rgba(79,142,247,0.12); color: var(--accent); }
        .rt-admin  { background: rgba(124,92,252,0.12); color: var(--accent2); }
        .bubble-time { font-size: .7rem; color: var(--muted); margin-left: auto; }
        .bubble-text { font-size: .9rem; line-height: 1.6; color: var(--text); white-space: pre-wrap; }

        .btn-del-comment {
            background: none; border: none;
            color: var(--muted); cursor: pointer;
            font-size: .7rem; padding: 2px 6px;
            border-radius: 4px; transition: color .15s, background .15s;
            margin-top: 6px;
        }
        .btn-del-comment:hover { color: var(--danger); background: rgba(247,95,95,0.08); }

        /* Empty state */
        .empty-comments {
            text-align: center; padding: 40px 20px;
            background: var(--surface); border: 1px dashed var(--border);
            border-radius: 14px; color: var(--muted); font-size: .9rem;
            margin-bottom: 28px;
        }
        .empty-comments .e-icon { font-size: 2.5rem; margin-bottom: 12px; }

        /* Compose area */
        .compose-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px 24px;
        }
        .compose-card h3 {
            font-family: 'Syne', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            margin-bottom: 14px;
            color: var(--text);
        }
        .compose-card .role-hint {
            font-size: .78rem;
            color: var(--muted);
            margin-bottom: 14px;
            background: var(--surface2);
            border-radius: 8px;
            padding: 8px 12px;
            border-left: 3px solid var(--accent);
        }
        .compose-card textarea {
            width: 100%;
            padding: 12px 14px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: .9rem;
            resize: vertical;
            min-height: 100px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .compose-card textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(79,142,247,0.12); }
        .btn-post {
            margin-top: 12px;
            padding: 10px 24px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none; border-radius: 8px; color: #fff;
            font-family: 'Syne', sans-serif; font-size: .875rem; font-weight: 700;
            cursor: pointer; transition: opacity .2s, transform .15s;
            box-shadow: 0 4px 14px rgba(79,142,247,0.25);
        }
        .btn-post:hover { opacity: .9; transform: translateY(-1px); }

        .back-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px;
            background: var(--surface2); border: 1px solid var(--border);
            border-radius: 8px; color: var(--muted);
            text-decoration: none; font-size: .82rem;
            transition: all .18s;
        }
        .back-btn:hover { border-color: var(--accent); color: var(--accent); }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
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
        <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
        <a href="tickets.php" class="nav-link active">🎫 Tickets</a>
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

    <div class="topbar">
        <a href="tickets.php" class="back-btn">← Back to Tickets</a>
        <div>
            <h1>💬 Comments — Ticket #<?= $ticketId ?></h1>
            <p><?= htmlspecialchars($ticket['subject']) ?></p>
        </div>
    </div>

    <div class="content">

        <?php if ($flash['msg']): ?>
        <div class="flash flash-<?= $flash['type'] ?>">
            <?= $flash['type'] === 'ok' ? '✅' : '❌' ?> <?= htmlspecialchars($flash['msg']) ?>
        </div>
        <?php endif; ?>

        <!-- Ticket Summary -->
        <div class="ticket-summary">
            <div class="ts-subject"><?= htmlspecialchars($ticket['subject']) ?></div>
            <div class="ts-meta">
                <span>
                    <?php
                    $sc = 'badge-' . $ticket['status'];
                    ?>
                    <span class="badge <?= $sc ?>"><?= ucfirst(str_replace('_',' ',$ticket['status'])) ?></span>
                </span>
                <span class="pri-<?= $ticket['priority'] ?>"><?= ucfirst($ticket['priority']) ?> Priority</span>
                <span>🕐 Opened <?= date('d M Y', strtotime($ticket['created_at'])) ?></span>
                <?php if (!empty($ticket['description'])): ?>
                <span style="width:100%; color:var(--muted); font-style:italic; font-size:.82rem;"><?= nl2br(htmlspecialchars(substr($ticket['description'],0,200))) ?><?= strlen($ticket['description'])>200?'…':'' ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comment Thread -->
        <div class="thread-label">💬 <?= count($comments) ?> Comment<?= count($comments) !== 1 ? 's' : '' ?></div>

        <?php if (count($comments) === 0): ?>
        <div class="empty-comments">
            <div class="e-icon">💬</div>
            <p>No comments yet. Be the first to add one!</p>
        </div>
        <?php else: ?>
        <div class="comment-list">
            <?php foreach ($comments as $c):
                $isStaff = ($c['role'] === 'it_staff');
                $isAdmin = ($c['role'] === 'admin');
                $bubbleClass = $isAdmin ? 'is-admin' : ($isStaff ? 'is-staff' : '');
                $avClass     = $isAdmin ? 'av-admin' : ($isStaff ? 'av-staff' : 'av-user');
                $rtClass     = $isAdmin ? 'rt-admin' : ($isStaff ? 'rt-staff' : 'rt-user');
                $roleLabel   = $isAdmin ? 'Admin' : ($isStaff ? 'IT Staff' : 'User');
                $initials    = strtoupper(substr($c['name'] ?? 'U', 0, 2));
                $timeStr     = date('d M Y, H:i', strtotime($c['created_at']));
            ?>
            <div class="comment-bubble <?= $bubbleClass ?>">
                <div class="bubble-avatar <?= $avClass ?>"><?= $initials ?></div>
                <div class="bubble-body">
                    <div class="bubble-header">
                        <span class="bubble-name"><?= htmlspecialchars($c['name'] ?? 'Unknown') ?></span>
                        <span class="bubble-role-tag <?= $rtClass ?>"><?= $roleLabel ?></span>
                        <span class="bubble-time"><?= $timeStr ?></span>
                    </div>
                    <div class="bubble-text"><?= htmlspecialchars($c['comment_text']) ?></div>
                    <?php if ($role === 'admin'): ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this comment?')">
                        <input type="hidden" name="delete_comment_id" value="<?= $c['comment_id'] ?>">
                        <button type="submit" class="btn-del-comment">🗑 Delete</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Compose -->
        <div class="compose-card">
            <h3>✏️ Add a Comment</h3>
            <?php if ($role === 'user'): ?>
            <div class="role-hint">💡 You can post questions or updates. IT staff and admins will respond here.</div>
            <?php elseif ($role === 'it_staff'): ?>
            <div class="role-hint">💡 Reply to the user's ticket here. Your response will be highlighted as IT Staff.</div>
            <?php else: ?>
            <div class="role-hint">💡 Admin response. Your comment will appear highlighted in purple.</div>
            <?php endif; ?>
            <form method="POST">
                <textarea name="comment_text" placeholder="Write your comment here..." required></textarea><br>
                <button type="submit" class="btn-post">Post Comment →</button>
            </form>
        </div>

    </div>
</div>

</body>
</html>