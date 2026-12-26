<?php
// Task 1 · READ: liiska maalmaha iyo saacadaha shaqada
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [1=>'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

// JOIN: magaca dhakhtarka wuxuu ku jiraa users
$schedules = $pdo->query(
    'SELECT s.*, u.full_name
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u   ON u.id = d.user_id
     ORDER BY u.full_name, s.day_of_week'
)->fetchAll();

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
  <h1>Doctor schedules</h1>
  <a class="btn" href="create.php">Add day</a>
</div>
<div class="card">
<table>
  <tr><th>Doctor</th><th>Day</th><th>Start</th><th>End</th><th>Slot</th><th></th></tr>
  <?php foreach ($schedules as $s): ?>
  <tr>
    <td><b><?= e($s['full_name']) ?></b></td>
    <td><?= $days[$s['day_of_week']] ?></td>
    <td><?= e(substr($s['start_time'], 0, 5)) ?></td>
    <td><?= e(substr($s['end_time'], 0, 5)) ?></td>
    <td><?= (int) $s['slot_minutes'] ?> min</td>
    <td class="row-actions">
      <a class="btn btn-light btn-sm" href="edit.php?id=<?= (int) $s['id'] ?>">Edit</a>
      <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Remove this day?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <button class="btn btn-light btn-sm">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
