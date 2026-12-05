<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Activity Logs';
$pdo = getDB();

$actionType = trim($_GET['action_type'] ?? 'ALL');
$username = trim($_GET['username'] ?? '');

$sql = "SELECT * FROM activity_logs WHERE 1=1";
$params = [];
if ($actionType !== 'ALL' && $actionType !== '') { $sql .= " AND action_type = ?"; $params[] = $actionType; }
if ($username !== '') { $sql .= " AND username LIKE ?"; $params[] = "%$username%"; }
$sql .= " ORDER BY log_pk DESC LIMIT 300";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actionTypes = ['ALL','LOGIN','LOGOUT','FAILED_LOGIN','ADD_PRODUCT','UPDATE_PRODUCT','DELETE_PRODUCT','SELL','ADD_USER','UPDATE_USER','DELETE_USER'];

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div>
      <label>Action Type</label>
      <select name="action_type">
        <?php foreach ($actionTypes as $t): ?>
          <option value="<?= $t ?>" <?= $actionType === $t ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label>Username</label><input type="text" name="username" value="<?= e($username) ?>"></div>
    <div style="flex:0;"><button class="btn btn-primary">Filter</button></div>
    <div style="flex:0;"><a class="btn btn-outline" href="system_logs.php">Reset</a></div>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Time</th><th>Username</th><th>Action</th><th>Details</th></tr></thead>
    <tbody>
    <?php if (!$logs): ?><tr><td colspan="5">No log entries found.</td></tr><?php endif; ?>
    <?php foreach ($logs as $l): ?>
      <tr>
        <td><?= e($l['log_date']) ?></td>
        <td><?= e($l['log_time']) ?></td>
        <td><?= e($l['username']) ?></td>
        <td><?= e($l['action_type']) ?></td>
        <td><?= e($l['details']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
