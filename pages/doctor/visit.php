<?php
// Task 3 · Diiwaanka booqashada
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$id = (int) ($_GET['appointment'] ?? 0);
// Ballantu waa inay tahay midda dhakhtarkan, maanta, oo 'booked'
$stmt = $pdo->prepare(
    "SELECT a.*, pu.full_name AS patient_name
     FROM appointments a
     JOIN doctors d  ON d.id = a.doctor_id
     JOIN patients p ON p.id = a.patient_id
     JOIN users pu   ON pu.id = p.user_id
     WHERE a.id = ? AND d.user_id = ? AND a.appointment_date = ? AND a.status = 'booked'"
);
$stmt->execute([$id, current_user()['id'], date('Y-m-d')]);
$a = $stmt->fetch();
if (!$a) {
    flash('error', 'Appointment not found.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$diagnosis = $prescription = $notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $diagnosis    = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    if (strlen($diagnosis) < 3 || strlen($diagnosis) > 255) $errors[] = 'Enter a diagnosis (3 to 255 characters).';

    if (!$errors) {
        // Labada amar ama labaduba ha dhacaan ama midna
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO visits (appointment_id, diagnosis, prescription, notes) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id, $diagnosis, $prescription, $notes]);
        $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")->execute([$id]);
        $pdo->commit();

        flash('success', 'The visit was saved.');
        redirect('/pages/doctor/today.php');
    }
}

$pageTitle = 'Visit';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Visit · <?= e($a['patient_name']) ?></h1></div>
<div class="card">
  <p>Reason: <?= e($a['reason'] ?? '') ?></p>
  <?php foreach ($errors as $err): ?><p class="status off"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Diagnosis</label>
    <input type="text" name="diagnosis" maxlength="255" value="<?= e($diagnosis) ?>" required>
    <label>Prescription</label>
    <textarea name="prescription" rows="4"><?= e($prescription) ?></textarea>
    <label>Notes</label>
    <textarea name="notes" rows="4"><?= e($notes) ?></textarea>
    <button class="btn">Save visit</button>
    <a class="btn btn-light" href="today.php">Cancel</a>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
