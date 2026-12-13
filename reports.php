<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$name = $_SESSION['user']['name'];
$view     = $_GET['view'] ?? 'summary';
$ticketId = intval($_GET['ticket_id'] ?? 0);

$total    = $conn->query("SELECT COUNT(*) AS t FROM tickets")->fetch_assoc()['t'] ?? 0;
$open     = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='open'")->fetch_assoc()['t'] ?? 0;
$inProg   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='in_progress'")->fetch_assoc()['t'] ?? 0;
$resolved = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='resolved'")->fetch_assoc()['t'] ?? 0;
$closed   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE status='closed'")->fetch_assoc()['t'] ?? 0;
$highPri  = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE priority='high'")->fetch_assoc()['t'] ?? 0;
$medPri   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE priority='medium'")->fetch_assoc()['t'] ?? 0;
$lowPri   = $conn->query("SELECT COUNT(*) AS t FROM tickets WHERE priority='low'")->fetch_assoc()['t'] ?? 0;

$allTickets = $conn->query("
    SELECT t.ticket_id, t.subject, t.status, t.priority, t.created_at, t.updated_at,
           u.name AS user_name, s.name AS staff_name, v.vendor_name
    FROM tickets t
    LEFT JOIN users u ON t.user_id=u.user_id
    LEFT JOIN users s ON t.assigned_staff_id=s.user_id
    LEFT JOIN vendors v ON t.vendor_id=v.vendor_id
    ORDER BY t.created_at DESC
");
$allRows = $allTickets ? $allTickets->fetch_all(MYSQLI_ASSOC) : [];

$singleTicket   = null;
$singleComments = [];
if ($view === 'detail' && $ticketId > 0) {
    $st = $conn->prepare("
        SELECT t.*, u.name AS user_name, u.email AS user_email,
               s.name AS staff_name, v.vendor_name, v.vendor_email
        FROM tickets t
        LEFT JOIN users u ON t.user_id=u.user_id
        LEFT JOIN users s ON t.assigned_staff_id=s.user_id
        LEFT JOIN vendors v ON t.vendor_id=v.vendor_id
        WHERE t.ticket_id=?
    ");
    $st->bind_param("i", $ticketId);
    $st->execute();
    $singleTicket = $st->get_result()->fetch_assoc();
    if ($singleTicket) {
        $cst = $conn->prepare("SELECT c.*, u.name, u.role FROM comments c LEFT JOIN users u ON c.user_id=u.user_id WHERE c.ticket_id=? ORDER BY c.created_at ASC");
        $cst->bind_param("i", $ticketId);
        $cst->execute();
        $singleComments = $cst->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$tList = $conn->query("SELECT ticket_id, subject FROM tickets ORDER BY ticket_id DESC");
$tDrop = $tList ? $tList->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports — Team Rico</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#0d0f14;--surface:#13161d;--surface2:#1a1e28;--border:rgba(255,255,255,0.07);--accent:#4f8ef7;--accent2:#7c5cfc;--success:#30d68a;--warning:#f5a623;--danger:#f75f5f;--info:#38c5f5;--text:#e8eaf0;--muted:#6b7280;--sidebar-w:240px}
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
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-width:0}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);background:var(--surface);position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between}
.topbar h1{font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:700}
.topbar p{font-size:.8rem;color:var(--muted);margin-top:2px}
.content{padding:28px 32px}
.view-tabs{display:flex;gap:8px;margin-bottom:28px}
.view-tab{padding:9px 20px;border-radius:10px;text-decoration:none;font-family:'Syne',sans-serif;font-size:.82rem;font-weight:700;border:1px solid var(--border);color:var(--muted);transition:all .18s}
.view-tab:hover{border-color:var(--accent);color:var(--accent)}
.view-tab.active{background:linear-gradient(135deg,var(--accent),var(--accent2));color:#fff;border-color:transparent;box-shadow:0 4px 14px rgba(79,142,247,0.25)}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin-bottom:24px}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:16px;position:relative;overflow:hidden}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:12px 12px 0 0}
.sc-total::before{background:linear-gradient(90deg,var(--accent),var(--accent2))}.sc-open::before{background:var(--danger)}.sc-prog::before{background:var(--warning)}.sc-res::before{background:var(--info)}.sc-closed::before{background:var(--success)}.sc-high::before{background:var(--danger)}.sc-med::before{background:var(--warning)}.sc-low::before{background:var(--success)}
.stat-label{font-size:.65rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:8px}
.stat-value{font-family:'Syne',sans-serif;font-size:1.7rem;font-weight:800;line-height:1}
.sv-total{color:var(--accent)}.sv-open{color:var(--danger)}.sv-prog{color:var(--warning)}.sv-res{color:var(--info)}.sv-closed{color:var(--success)}.sv-high{color:var(--danger)}.sv-med{color:var(--warning)}.sv-low{color:var(--success)}
.panel{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:24px}
.panel-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--border)}
.panel-title{font-family:'Syne',sans-serif;font-size:.95rem;font-weight:700}
.rt{width:100%;border-collapse:collapse}
.rt th{font-size:.68rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);padding:10px 14px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
.rt td{padding:10px 14px;border-bottom:1px solid var(--border);font-size:.83rem;vertical-align:middle}
.rt tr:last-child td{border-bottom:none}
.rt tr:hover td{background:rgba(255,255,255,0.02)}
.badge{display:inline-flex;align-items:center;font-size:.66rem;font-weight:600;padding:2px 8px;border-radius:20px;white-space:nowrap}
.badge-open{background:rgba(247,95,95,0.12);color:#f98989;border:1px solid rgba(247,95,95,0.2)}
.badge-in_progress{background:rgba(245,166,35,0.12);color:#f5c842;border:1px solid rgba(245,166,35,0.2)}
.badge-resolved{background:rgba(56,197,245,0.12);color:var(--info);border:1px solid rgba(56,197,245,0.2)}
.badge-closed{background:rgba(48,214,138,0.12);color:var(--success);border:1px solid rgba(48,214,138,0.2)}
.pri-high{color:var(--danger);font-weight:600}.pri-medium{color:var(--warning);font-weight:600}.pri-low{color:var(--success);font-weight:600}
.detail-selector{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:20px 24px;margin-bottom:22px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.detail-selector label{font-size:.82rem;font-weight:600;color:var(--muted);white-space:nowrap}
.detail-selector select{padding:9px 14px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:'DM Sans',sans-serif;font-size:.875rem;outline:none;flex:1;min-width:200px;transition:border-color .2s}
.detail-selector select:focus{border-color:var(--accent)}
.btn-view{padding:9px 20px;background:linear-gradient(135deg,var(--accent),var(--accent2));border:none;border-radius:10px;color:#fff;font-family:'Syne',sans-serif;font-size:.82rem;font-weight:700;cursor:pointer;transition:opacity .2s;white-space:nowrap}
.btn-view:hover{opacity:.88}
.detail-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:26px;margin-bottom:20px}
.detail-card h3{font-family:'Syne',sans-serif;font-size:1.05rem;font-weight:700;margin-bottom:18px}
.info-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:16px}
.i-label{font-size:.68rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:5px}
.i-value{font-size:.88rem;color:var(--text)}
.desc-block{margin-top:18px;padding-top:18px;border-top:1px solid var(--border)}
.desc-block .i-value{line-height:1.7;white-space:pre-wrap}
.ci{padding:13px 18px;border-bottom:1px solid var(--border)}
.ci:last-child{border-bottom:none}
.ci-hdr{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.ci-name{font-size:.83rem;font-weight:600}
.ci-role{font-size:.63rem;font-weight:700;padding:2px 7px;border-radius:8px;text-transform:uppercase}
.rt-user{background:rgba(48,214,138,0.12);color:var(--success)}.rt-staff{background:rgba(79,142,247,0.12);color:var(--accent)}.rt-admin{background:rgba(124,92,252,0.12);color:var(--accent2)}
.ci-time{font-size:.7rem;color:var(--muted);margin-left:auto}
.ci-text{font-size:.875rem;color:var(--text);line-height:1.6}
.no-detail{text-align:center;padding:60px 20px;color:var(--muted)}
.no-detail .nd-icon{font-size:3rem;margin-bottom:14px}
@keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.content{animation:fadeUp .35s ease both}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo"><div class="brand">Team <span>Rico</span></div><div class="sub">IT Support</div></div>
  <div class="sidebar-user">
    <div class="avatar"><?= strtoupper(substr($name,0,2)) ?></div>
    <div><div class="uname"><?= htmlspecialchars($name) ?></div><div class="urole">Admin</div></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Menu</div>
    <a href="dashboard.php" class="nav-link">🏠 Dashboard</a>
    <a href="tickets.php" class="nav-link">🎫 Tickets</a>
    <a href="create_ticket.php" class="nav-link">➕ New Ticket</a>
    <a href="remote_sessions.php" class="nav-link">💻 Remote Sessions</a>
    <div class="nav-section" style="margin-top:8px;">Admin</div>
    <a href="reports.php" class="nav-link active">📊 Reports</a>
    <a href="add_vendor.php" class="nav-link">🏢 Vendors</a>
  </nav>
  <div class="sidebar-footer"><a href="logout.php" class="btn-logout">🚪 Logout</a></div>
</aside>
<div class="main">
  <div class="topbar">
    <div><h1>📊 Reports</h1><p>Admin-only analytics and ticket reports</p></div>
  </div>
  <div class="content">
    <div class="view-tabs">
      <a href="reports.php?view=summary" class="view-tab <?= $view==='summary'?'active':'' ?>">📋 All Tickets Report</a>
      <a href="reports.php?view=detail" class="view-tab <?= $view==='detail'?'active':'' ?>">🔍 Single Ticket Detail</a>
    </div>

    <?php if ($view==='summary'): ?>
    <div class="stats-grid">
      <div class="stat-card sc-total"><div class="stat-label">Total</div><div class="stat-value sv-total"><?= $total ?></div></div>
      <div class="stat-card sc-open"><div class="stat-label">Open</div><div class="stat-value sv-open"><?= $open ?></div></div>
      <div class="stat-card sc-prog"><div class="stat-label">In Progress</div><div class="stat-value sv-prog"><?= $inProg ?></div></div>
      <div class="stat-card sc-res"><div class="stat-label">Resolved</div><div class="stat-value sv-res"><?= $resolved ?></div></div>
      <div class="stat-card sc-closed"><div class="stat-label">Closed</div><div class="stat-value sv-closed"><?= $closed ?></div></div>
      <div class="stat-card sc-high"><div class="stat-label">High Priority</div><div class="stat-value sv-high"><?= $highPri ?></div></div>
      <div class="stat-card sc-med"><div class="stat-label">Medium</div><div class="stat-value sv-med"><?= $medPri ?></div></div>
      <div class="stat-card sc-low"><div class="stat-label">Low</div><div class="stat-value sv-low"><?= $lowPri ?></div></div>
    </div>
    <div class="panel">
      <div class="panel-header"><span class="panel-title">All Tickets — Status Overview</span><span style="font-size:.72rem;color:var(--muted)"><?= count($allRows) ?> records</span></div>
      <table class="rt">
        <thead><tr><th>#</th><th>Subject</th><th>Submitted By</th><th>Assigned Staff</th><th>Vendor</th><th>Status</th><th>Priority</th><th>Created</th><th>Updated</th></tr></thead>
        <tbody>
        <?php foreach ($allRows as $r): ?>
        <tr>
          <td style="font-family:'Syne',sans-serif;font-size:.72rem;color:var(--muted)">#<?= $r['ticket_id'] ?></td>
          <td style="font-weight:500"><?= htmlspecialchars($r['subject']) ?></td>
          <td style="color:var(--muted)"><?= htmlspecialchars($r['user_name']??'-') ?></td>
          <td style="color:var(--muted)"><?= $r['staff_name']?htmlspecialchars($r['staff_name']):'-' ?></td>
          <td style="color:var(--muted)"><?= $r['vendor_name']?htmlspecialchars($r['vendor_name']):'-' ?></td>
          <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
          <td><span class="pri-<?= $r['priority'] ?>"><?= ucfirst($r['priority']) ?></span></td>
          <td style="color:var(--muted);white-space:nowrap"><?= date('d M Y',strtotime($r['created_at'])) ?></td>
          <td style="color:var(--muted);white-space:nowrap"><?= date('d M Y',strtotime($r['updated_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!count($allRows)): ?><tr><td colspan="9" style="text-align:center;padding:40px;color:var(--muted)">No tickets found</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php else: ?>
    <form method="GET" action="reports.php">
      <input type="hidden" name="view" value="detail">
      <div class="detail-selector">
        <label>View ticket by ID:</label>
        <select name="ticket_id">
          <option value="">— Select a ticket —</option>
          <?php foreach ($tDrop as $t): ?>
          <option value="<?= $t['ticket_id'] ?>" <?= $ticketId==$t['ticket_id']?'selected':'' ?>>#<?= $t['ticket_id'] ?> — <?= htmlspecialchars($t['subject']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-view">View Report →</button>
      </div>
    </form>

    <?php if ($singleTicket): ?>
    <div class="detail-card">
      <h3>🎫 Ticket #<?= $singleTicket['ticket_id'] ?> — <?= htmlspecialchars($singleTicket['subject']) ?></h3>
      <div class="info-grid">
        <div><div class="i-label">Status</div><div class="i-value"><span class="badge badge-<?= $singleTicket['status'] ?>"><?= ucfirst(str_replace('_',' ',$singleTicket['status'])) ?></span></div></div>
        <div><div class="i-label">Priority</div><div class="i-value"><span class="pri-<?= $singleTicket['priority'] ?>"><?= ucfirst($singleTicket['priority']) ?></span></div></div>
        <div><div class="i-label">Submitted By</div><div class="i-value"><?= htmlspecialchars($singleTicket['user_name']??'—') ?></div></div>
        <div><div class="i-label">User Email</div><div class="i-value" style="color:var(--muted)"><?= htmlspecialchars($singleTicket['user_email']??'—') ?></div></div>
        <div><div class="i-label">Assigned Staff</div><div class="i-value"><?= $singleTicket['staff_name']?htmlspecialchars($singleTicket['staff_name']):'<span style="color:var(--muted)">Unassigned</span>' ?></div></div>
        <div><div class="i-label">Escalated Vendor</div><div class="i-value"><?= $singleTicket['vendor_name']?htmlspecialchars($singleTicket['vendor_name']):'<span style="color:var(--muted)">None</span>' ?></div></div>
        <?php if ($singleTicket['vendor_email']): ?><div><div class="i-label">Vendor Email</div><div class="i-value" style="color:var(--muted)"><?= htmlspecialchars($singleTicket['vendor_email']) ?></div></div><?php endif; ?>
        <div><div class="i-label">Created At</div><div class="i-value" style="color:var(--muted)"><?= date('d M Y, H:i',strtotime($singleTicket['created_at'])) ?></div></div>
        <div><div class="i-label">Last Updated</div><div class="i-value" style="color:var(--muted)"><?= date('d M Y, H:i',strtotime($singleTicket['updated_at'])) ?></div></div>
      </div>
      <?php if (!empty($singleTicket['description'])): ?>
      <div class="desc-block"><div class="i-label">Description</div><div class="i-value"><?= htmlspecialchars($singleTicket['description']) ?></div></div>
      <?php endif; ?>
    </div>
    <div class="panel">
      <div class="panel-header"><span class="panel-title">💬 Comments (<?= count($singleComments) ?>)</span></div>
      <?php if (count($singleComments)>0): ?>
        <?php foreach ($singleComments as $c):
          $cr=$c['role']; $crc=$cr==='admin'?'rt-admin':($cr==='it_staff'?'rt-staff':'rt-user'); $crl=$cr==='admin'?'Admin':($cr==='it_staff'?'IT Staff':'User');
        ?>
        <div class="ci">
          <div class="ci-hdr">
            <span class="ci-name"><?= htmlspecialchars($c['name']??'Unknown') ?></span>
            <span class="ci-role <?= $crc ?>"><?= $crl ?></span>
            <span class="ci-time"><?= date('d M Y, H:i',strtotime($c['created_at'])) ?></span>
          </div>
          <div class="ci-text"><?= htmlspecialchars($c['comment_text']) ?></div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
      <div style="text-align:center;padding:32px;color:var(--muted);font-size:.875rem">No comments on this ticket.</div>
      <?php endif; ?>
    </div>
    <?php elseif ($ticketId>0): ?>
    <div class="no-detail"><div class="nd-icon">🔍</div><p>Ticket #<?= $ticketId ?> not found.</p></div>
    <?php else: ?>
    <div class="no-detail"><div class="nd-icon">🎫</div><p>Select a ticket from the dropdown above to view its full detail report.</p></div>
    <?php endif; ?>
    <?php endif; ?>

  </div>
</div>
</body>
</html>