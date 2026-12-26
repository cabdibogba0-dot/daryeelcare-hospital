<?php
// Task 3 · Booqashooyinka uu dhakhtarkani qoray
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$stmt = $pdo->prepare(
    'SELECT v.id, v.diagnosis, v.prescription, a.appointment_date, pu.full_name AS patient_name
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN doctors d  ON d.id = a.doctor_id
     JOIN patients p ON p.id = a.patient_id
     JOIN users pu   ON pu.id = p.user_id
     WHERE d.user_id = ?
     ORDER BY a.appointment_date DESC, v.id DESC'
);
$stmt->execute([current_user()['id']]);
$visits = $stmt->fetchAll();

$pageTitle = 'Visit history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Visit history</h1></div>
<div class="card">
<?php if (!$visits): ?>
  <p>No visits yet.</p>
<?php else: ?>
<table>
  <tr><th>Date</th><th>Patient</th><th>Diagnosis</th><th>Prescription</th><th></th></tr>
  <?php foreach ($visits as $v): ?>
  <tr>
    <td><?= e($v['appointment_date']) ?></td>
    <td><?= e($v['patient_name']) ?></td>
    <td><?= e($v['diagnosis']) ?></td>
    <td><?= nl2br(e($v['prescription'] ?? '')) ?></td>
    <td><a class="btn btn-light btn-sm" href="lab-result.php?visit_id=<?= (int) $v['id'] ?>">Lab result</a></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
