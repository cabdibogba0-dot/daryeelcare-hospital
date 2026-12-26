<?php
// Task 2 · Liiska ballamaha bukaanka
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Kaliya ballamaha bukaanka hadda ku jira
$stmt = $pdo->prepare(
    'SELECT a.*, u.full_name AS doctor_name
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN doctors d  ON d.id = a.doctor_id
     JOIN users u    ON u.id = d.user_id
     WHERE p.user_id = ?
     ORDER BY a.appointment_date, a.appointment_time'
);
$stmt->execute([current_user()['id']]);
$rows = $stmt->fetchAll();

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <h1>My appointments</h1>
  <a class="btn" href="book.php">Book</a>
</div>
<div class="card">
<table>
  <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Reason</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $a): ?>
  <tr>
    <td><?= e($a['appointment_date']) ?></td>
    <td><?= e(substr($a['appointment_time'], 0, 5)) ?></td>
    <td><?= e($a['doctor_name']) ?></td>
    <td><?= e($a['reason'] ?? '') ?></td>
    <td><?= e($a['status']) ?></td>
    <td>
      <?php if ($a['status'] === 'booked' && strtotime($a['appointment_date'] . ' ' . $a['appointment_time']) > time()): ?>
      <form method="post" action="cancel.php" class="inline" onsubmit="return confirm('Cancel this appointment?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="btn btn-light btn-sm">Cancel</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
