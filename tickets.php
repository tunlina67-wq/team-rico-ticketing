<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$currentUserId = (int)$_SESSION['user']['user_id'];
$role          = $_SESSION['user']['role'];
$name          = $_SESSION['user']['name'];

switch ($role) {
    case 'admin':
        $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name, s.name AS staff_name, v.vendor_name, (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count FROM tickets t LEFT JOIN users u ON t.user_id=u.user_id LEFT JOIN users s ON t.assigned_staff_id=s.user_id LEFT JOIN vendors v ON t.vendor_id=v.vendor_id ORDER BY t.updated_at DESC";
        break;
    case 'it_staff':
        $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name, s.name AS staff_name, v.vendor_name, (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count FROM tickets t LEFT JOIN users u ON t.user_id=u.user_id LEFT JOIN users s ON t.assigned_staff_id=s.user_id LEFT JOIN vendors v ON t.vendor_id=v.vendor_id WHERE t.assigned_staff_id=$currentUserId ORDER BY t.updated_at DESC";
        break;
    default:
        $sql = "SELECT t.ticket_id, t.subject, t.status, t.priority, t.updated_at, u.name AS user_name, s.name AS staff_name, v.vendor_name, (SELECT COUNT(*) FROM comments c WHERE c.ticket_id=t.ticket_id) AS comment_count FROM tickets t LEFT JOIN users u ON t.user_id=u.user_id LEFT JOIN users s ON t.assigned_staff_id=s.user_id LEFT JOIN vendors v ON t.vendor_id=v.vendor_id WHERE t.user_id=$currentUserId ORDER BY t.updated_at DESC";
}
$result = $conn->query($sql);
$tickets = [];
if ($result) { while ($r = $result->fetch_assoc()) $tickets[] = $r; }
$total = count($tickets);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tickets — Team Rico</title>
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
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column}
.topbar{padding:20px 32px;border-bottom:1px solid var(--border);background:var(--surface);position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between}
.topbar h1{font-family:'Syne',sans-serif;font-size:1.3rem;font-weight:700}
.topbar p{font-size:.8rem;color:var(--muted);margin-top:2px}
.topbar-actions{display:flex;gap:10px;align-items:center}
.btn-primary{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;background:linear-gradient(135deg,var(--accent),var(--accent2));border:none;border-radius:10px;color:#fff;font-family:'Syne',sans-serif;font-size:.82rem;font-weight:700;text-decoration:none;cursor:pointer;transition:opacity .2s;box-shadow:0 4px 14px rgba(79,142,247,0.25)}
.btn-primary:hover{opacity:.88}
.pill{font-size:.72rem;font-weight:600;padding:5px 12px;border-radius:20px;background:rgba(79,142,247,0.12);color:var(--accent);border:1px solid rgba(79,142,247,0.2)}
.content{padding:28px 32px}
.panel{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden}
.ticket-table{width:100%;border-collapse:collapse}
.ticket-table th{font-size:.7rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);padding:12px 14px;text-align:left;border-bottom:1px solid var(--border);white-space:nowrap}
.ticket-table td{padding:12px 14px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
.ticket-table tr:last-child td{border-bottom:none}
.ticket-table tr:hover td{background:rgba(255,255,255,0.02)}
.ticket-id{font-family:'Syne',sans-serif;font-size:.75rem;color:var(--muted)}
.ticket-subject{color:var(--text);font-weight:500}
.badge{display:inline-flex;align-items:center;font-size:.68rem;font-weight:600;padding:3px 9px;border-radius:20px;white-space:nowrap}
.badge-open{background:rgba(247,95,95,0.12);color:#f98989;border:1px solid rgba(247,95,95,0.2)}
.badge-in_progress{background:rgba(245,166,35,0.12);color:#f5c842;border:1px solid rgba(245,166,35,0.2)}
.badge-resolved{background:rgba(56,197,245,0.12);color:var(--info);border:1px solid rgba(56,197,245,0.2)}
.badge-closed{background:rgba(48,214,138,0.12);color:var(--success);border:1px solid rgba(48,214,138,0.2)}
.pri-high{color:var(--danger);font-size:.78rem;font-weight:600}
.pri-medium{color:var(--warning);font-size:.78rem;font-weight:600}
.pri-low{color:var(--success);font-size:.78rem;font-weight:600}
.btn-edit{display:inline-flex;align-items:center;gap:4px;padding:5px 10px;background:rgba(79,142,247,0.1);color:var(--accent);border:1px solid rgba(79,142,247,0.2);border-radius:7px;text-decoration:none;font-size:.75rem;font-weight:600;transition:all .15s}
.btn-edit:hover{background:rgba(79,142,247,0.2)}
.btn-delete{display:inline-flex;align-items:center;gap:4px;padding:5px 10px;background:rgba(247,95,95,0.1);color:var(--danger);border:1px solid rgba(247,95,95,0.2);border-radius:7px;text-decoration:none;font-size:.75rem;font-weight:600;transition:all .15s;cursor:pointer}
.btn-delete:hover{background:rgba(247,95,95,0.2)}
.btn-comments{display:inline-flex;align-items:center;gap:4px;padding:5px 10px;background:rgba(48,214,138,0.08);color:var(--success);border:1px solid rgba(48,214,138,0.2);border-radius:7px;text-decoration:none;font-size:.75rem;font-weight:600;transition:all .15s}
.btn-comments:hover{background:rgba(48,214,138,0.15)}
.empty-state{text-align:center;padding:60px 20px;color:var(--muted)}
.empty-state .e-icon{font-size:3rem;margin-bottom:14px}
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
    <a href="tickets.php" class="nav-link active">🎫 Tickets</a>
    <?php if ($role==='user'||$role==='admin'): ?><a href="create_ticket.php" class="nav-link">➕ New Ticket</a><?php endif; ?>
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
    <div><h1>🎫 Tickets</h1><p><?= $role==='admin'?'All system tickets':($role==='it_staff'?'Assigned to you':'Your tickets') ?></p></div>
    <div class="topbar-actions">
      <span class="pill"><?= $total ?> ticket<?= $total!==1?'s':'' ?></span>
      <?php if ($role==='user'||$role==='admin'): ?><a href="create_ticket.php" class="btn-primary">➕ New Ticket</a><?php endif; ?>
    </div>
  </div>
  <div class="content">
    <div class="panel">
      <?php if ($total>0): ?>
      <table class="ticket-table">
        <thead><tr>
          <th>#</th><th>Subject</th><th>Submitted By</th>
          <?php if ($role!=='user'): ?><th>Assigned Staff</th><?php endif; ?>
          <th>Vendor</th><th>Status</th><th>Priority</th><th>Updated</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tickets as $row):
          $sc=$role==='user'?'':'badge-'.$row['status'];
          $statusClass='badge-'.$row['status'];
          $priClass='pri-'.$row['priority'];
          $updated=date('d M Y',strtotime($row['updated_at']));
        ?>
        <tr>
          <td><span class="ticket-id">#<?= $row['ticket_id'] ?></span></td>
          <td><span class="ticket-subject"><?= htmlspecialchars($row['subject']) ?></span></td>
          <td style="font-size:.8rem;color:var(--muted)"><?= htmlspecialchars($row['user_name']??'-') ?></td>
          <?php if ($role!=='user'): ?><td style="font-size:.8rem;color:var(--muted)"><?= $row['staff_name']?htmlspecialchars($row['staff_name']):'<span style="color:var(--muted)">Unassigned</span>' ?></td><?php endif; ?>
          <td style="font-size:.8rem;color:var(--muted)"><?= $row['vendor_name']?htmlspecialchars($row['vendor_name']):'-' ?></td>
          <td><span class="badge <?= $statusClass ?>"><?= ucfirst(str_replace('_',' ',$row['status'])) ?></span></td>
          <td><span class="<?= $priClass ?>"><?= ucfirst($row['priority']) ?></span></td>
          <td style="font-size:.75rem;color:var(--muted);white-space:nowrap"><?= $updated ?></td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <a href="edit_ticket.php?id=<?= $row['ticket_id'] ?>" class="btn-edit">✏️ Edit</a>
              <a href="comments.php?ticket_id=<?= $row['ticket_id'] ?>" class="btn-comments">💬 <?= (int)$row['comment_count'] ?></a>
              <?php if ($role==='admin'): ?>
              <a href="delete_ticket.php?id=<?= $row['ticket_id'] ?>" class="btn-delete" onclick="return confirm('Delete ticket #<?= $row['ticket_id'] ?>?')">🗑</a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div class="empty-state">
        <div class="e-icon">🎫</div>
        <p>No tickets found.<?= ($role==='user'||$role==='admin')?' <a href="create_ticket.php" style="color:var(--accent)">Create your first →</a>':'' ?></p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>