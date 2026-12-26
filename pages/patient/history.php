<?php
// Task 2 · Taariikhda booqashooyinka bukaanka
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Fur fayl: kaliya haddii natiijadu tahay midda bukaankan
if (isset($_GET['file'])) {
    $stmt = $pdo->prepare(
        'SELECT l.file_path FROM lab_results l
         JOIN visits v       ON v.id = l.visit_id
         JOIN appointments a ON a.id = v.appointment_id
         JOIN patients p     ON p.id = a.patient_id
         WHERE l.id = ? AND p.user_id = ?'
    );
    $stmt->execute([(int) $_GET['file'], current_user()['id']]);
    $name = basename((string) $stmt->fetchColumn());
    $path = __DIR__ . '/../../uploads/' . $name;
    if ($name !== '' && is_file($path)) {
        header('Content-Type: ' . mime_content_type($path));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($path);
        exit;
    }
    http_response_code(404);
    exit('File not found.');
}

// Booqashooyinka bukaankan oo keliya
$stmt = $pdo->prepare(
    'SELECT v.id, a.appointment_date, u.full_name AS doctor_name,
            v.diagnosis, v.prescription, v.notes
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN patients p     ON p.id = a.patient_id
     JOIN doctors d      ON d.id = a.doctor_id
     JOIN users u        ON u.id = d.user_id
     WHERE p.user_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC'
);
$stmt->execute([current_user()['id']]);
$visits = $stmt->fetchAll();

$labs = $pdo->prepare('SELECT * FROM lab_results WHERE visit_id = ? ORDER BY id');

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>My history</h1></div>
<div class="card">
<?php if (!$visits): ?>
  <p>No visits yet.</p>
<?php else: ?>
<table>
  <tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Prescription</th><th>Notes</th><th>Lab results</th></tr>
  <?php foreach ($visits as $v): ?>
  <tr>
    <td><?= e($v['appointment_date']) ?></td>
    <td><?= e($v['doctor_name']) ?></td>
    <td><?= e($v['diagnosis']) ?></td>
    <td><?= nl2br(e($v['prescription'] ?? '')) ?></td>
    <td><?= nl2br(e($v['notes'] ?? '')) ?></td>
    <td>
      <?php $labs->execute([$v['id']]); foreach ($labs->fetchAll() as $l): ?>
        <div>
          <?= e($l['test_name']) ?>: <?= e($l['result'] ?? '') ?>
          <?php if ($l['file_path']): ?><a href="?file=<?= (int) $l['id'] ?>">Download</a><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
