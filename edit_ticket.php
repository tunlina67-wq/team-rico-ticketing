<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['user']['role'];
$currentUserId = (int)$_SESSION['user']['user_id'];
$id = intval($_GET['id'] ?? 0);

// GET CURRENT TICKET
$stmt = $conn->prepare("SELECT * FROM tickets WHERE ticket_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

if (!$ticket) {
    die("Ticket not found.");
}

// Access control: users can only edit their own tickets
if ($role === 'user' && $ticket['user_id'] != $currentUserId) {
    die("Access Denied.");
}

// Access control: it_staff can only edit tickets assigned to them
if ($role === 'it_staff' && $ticket['assigned_staff_id'] != $currentUserId) {
    die("Access Denied.");
}

// UPDATE
if (isset($_POST['update'])) {
    $status           = $_POST['status'];
    $priority         = $_POST['priority']         ?? $ticket['priority'];
    $assigned_staff_id = $_POST['assigned_staff_id'] ?? $ticket['assigned_staff_id'];
    $vendor_id        = $_POST['vendor_id']        ?? $ticket['vendor_id'];

    $assigned_staff_id = $assigned_staff_id !== '' ? (int)$assigned_staff_id : null;
    $vendor_id         = $vendor_id !== ''         ? (int)$vendor_id         : null;

    $stmt2 = $conn->prepare("
        UPDATE tickets
        SET status=?, priority=?, assigned_staff_id=?, vendor_id=?, updated_at=NOW()
        WHERE ticket_id=?
    ");
    $stmt2->bind_param("ssiii", $status, $priority, $assigned_staff_id, $vendor_id, $id);
    $stmt2->execute();

    header("Location: tickets.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Ticket #<?= $ticket['ticket_id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">

    <h3>Edit Ticket #<?= htmlspecialchars($ticket['ticket_id']) ?></h3>
    <a href="tickets.php" class="btn btn-secondary mb-3">← Back</a>

    <form method="POST">

        <!-- SUBJECT (readonly) -->
        <div class="mb-2">
            <label class="form-label fw-bold">Subject</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($ticket['subject']) ?>" readonly>
        </div>

        <!-- ========================= -->
        <!-- USER: only close/resolved -->
        <!-- ========================= -->
        <?php if ($role === 'user'): ?>
            <div class="mb-2">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <option value="resolved" <?= $ticket['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                    <option value="closed"   <?= $ticket['status'] === 'closed'   ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>
            <input type="hidden" name="priority" value="<?= htmlspecialchars($ticket['priority']) ?>">
            <input type="hidden" name="assigned_staff_id" value="<?= htmlspecialchars($ticket['assigned_staff_id']) ?>">
            <input type="hidden" name="vendor_id" value="<?= htmlspecialchars($ticket['vendor_id']) ?>">
        <?php endif; ?>

        <!-- ========================= -->
        <!-- IT STAFF                  -->
        <!-- ========================= -->
        <?php if ($role === 'it_staff'): ?>
            <div class="mb-2">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['open','in_progress','resolved','closed'] as $s): ?>
                        <option value="<?= $s ?>" <?= $ticket['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold">Priority</label>
                <select name="priority" class="form-select">
                    <?php foreach (['low','medium','high'] as $p): ?>
                        <option value="<?= $p ?>" <?= $ticket['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold">Assign Staff</label>
                <select name="assigned_staff_id" class="form-select">
                    <option value="">-- No Assignment --</option>
                    <?php
                    $staff = $conn->query("SELECT * FROM users WHERE role='it_staff'");
                    while ($s = $staff->fetch_assoc()):
                    ?>
                        <option value="<?= $s['user_id'] ?>" <?= $ticket['assigned_staff_id'] == $s['user_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <input type="hidden" name="vendor_id" value="<?= htmlspecialchars($ticket['vendor_id']) ?>">
        <?php endif; ?>

        <!-- ========================= -->
        <!-- ADMIN                     -->
        <!-- ========================= -->
        <?php if ($role === 'admin'): ?>
            <div class="mb-2">
                <label class="form-label fw-bold">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['open','in_progress','resolved','closed'] as $s): ?>
                        <option value="<?= $s ?>" <?= $ticket['status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold">Priority</label>
                <select name="priority" class="form-select">
                    <?php foreach (['low','medium','high'] as $p): ?>
                        <option value="<?= $p ?>" <?= $ticket['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold">Assign Staff</label>
                <select name="assigned_staff_id" class="form-select">
                    <option value="">-- No Assignment --</option>
                    <?php
                    $staff = $conn->query("SELECT * FROM users WHERE role='it_staff'");
                    while ($s = $staff->fetch_assoc()):
                    ?>
                        <option value="<?= $s['user_id'] ?>" <?= $ticket['assigned_staff_id'] == $s['user_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-2">
                <label class="form-label fw-bold">Escalate to Vendor</label>
                <select name="vendor_id" class="form-select">
                    <option value="">-- No Vendor --</option>
                    <?php
                    $vendors = $conn->query("SELECT * FROM vendors");
                    while ($v = $vendors->fetch_assoc()):
                    ?>
                        <option value="<?= $v['vendor_id'] ?>" <?= $ticket['vendor_id'] == $v['vendor_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($v['vendor_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        <?php endif; ?>

        <button name="update" class="btn btn-primary mt-2">Update Ticket</button>
    </form>

    <?php if ($role === 'admin'): ?>
        <hr>
        <a href="delete_ticket.php?id=<?= $ticket['ticket_id'] ?>"
           class="btn btn-danger"
           onclick="return confirm('Delete this ticket?')">
           🗑 Delete Ticket
        </a>
    <?php endif; ?>

</div>
</body>
</html>
