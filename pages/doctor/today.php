<?php
// Task 3 · Bukaannada maanta ee dhakhtarka
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

// Ballamaha maanta ee dhakhtarkan oo keliya
$stmt = $pdo->prepare(
    "SELECT a.*, pu.full_name AS patient_name, pu.phone
     FROM appointments a
     JOIN doctors d  ON d.id = a.doctor_id
     JOIN patients p ON p.id = a.patient_id
     JOIN users pu   ON pu.id = p.user_id
     WHERE d.user_id = ? AND a.appointment_date = ? AND a.status <> 'cancelled'
     ORDER BY a.appointment_time"
);
$stmt->execute([current_user()['id'], date('Y-m-d')]);
$rows = $stmt->fetchAll();

$pageTitle = "Today's patients";
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Today's patients</h1></div>
<div class="card">
<?php if (!$rows): ?>
  <p>No appointments today.</p>
<?php else: ?>
<table>
  <tr><th>Time</th><th>Patient</th><th>Phone</th><th>Reason</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $a): ?>
  <tr>
    <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
    <td><?= e($a['patient_name']) ?></td>
    <td><?= e($a['phone']) ?></td>
    <td><?= e($a['reason'] ?? '') ?></td>
    <td><?= e($a['status']) ?></td>
    <td class="row-actions">
      <a class="btn btn-light btn-sm" href="history.php?patient=<?= (int) $a['patient_id'] ?>">History</a>
      <?php if ($a['status'] === 'booked'): ?>
      <a class="btn btn-sm" href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
      <form method="post" action="no-show.php" class="inline" onsubmit="return confirm('Mark as no-show?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="btn btn-light btn-sm">No-show</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>