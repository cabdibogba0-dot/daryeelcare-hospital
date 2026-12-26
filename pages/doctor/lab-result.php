<?php
// Task 5 · Natiijada shaybaarka
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$visitId = (int) ($_GET['visit_id'] ?? 0);

// Booqashadu waa inay tahay midda dhakhtarkan
$stmt = $pdo->prepare(
    'SELECT v.id, pu.full_name AS patient_name
     FROM visits v
     JOIN appointments a ON a.id = v.appointment_id
     JOIN doctors d  ON d.id = a.doctor_id
     JOIN patients p ON p.id = a.patient_id
     JOIN users pu   ON pu.id = p.user_id
     WHERE v.id = ? AND d.user_id = ?'
);
$stmt->execute([$visitId, current_user()['id']]);
$visit = $stmt->fetch();
if (!$visit) {
    flash('error', 'Visit not found.');
    redirect('/pages/doctor/history.php');
}

$dir = __DIR__ . '/../../uploads/';

// Fur fayl (dhakhtarka booqashada oo keliya)
if (isset($_GET['file'])) {
    $stmt = $pdo->prepare('SELECT file_path FROM lab_results WHERE id = ? AND visit_id = ?');
    $stmt->execute([(int) $_GET['file'], $visitId]);
    $name = basename((string) $stmt->fetchColumn());
    if ($name !== '' && is_file($dir . $name)) {
        header('Content-Type: ' . mime_content_type($dir . $name));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($dir . $name);
        exit;
    }
    http_response_code(404);
    exit('File not found.');
}

$errors = [];
$test = $result = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $test   = trim($_POST['test_name'] ?? '');
    $result = trim($_POST['result'] ?? '');
    $upload = $_FILES['report'] ?? null;
    $fileName = null;
    $ext = '';

    if (strlen($test) < 2 || strlen($test) > 100) $errors[] = 'Enter the test name (2 to 100 characters).';
    if (strlen($result) > 255) $errors[] = 'The result is too long.';

    // Faylka waa ikhtiyaari: PDF, JPG ama PNG, ugu badnaan 2 MB
    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'The file must be 2 MB or smaller.';
        } else {
            $ext = $types[mime_content_type($upload['tmp_name'])] ?? '';
            if ($ext === '') $errors[] = 'Only PDF, JPG or PNG files are allowed.';
        }
    }

    if (!$errors && $ext !== '') {
        $fileName = bin2hex(random_bytes(16)) . '.' . $ext;   // magac aan la qiyaasi karin
        if (!move_uploaded_file($upload['tmp_name'], $dir . $fileName)) $errors[] = 'The file could not be saved.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO lab_results (visit_id, test_name, result, file_path) VALUES (?, ?, ?, ?)');
        $stmt->execute([$visitId, $test, $result, $fileName]);
        flash('success', 'The lab result was saved.');
        redirect('/pages/doctor/lab-result.php?visit_id=' . $visitId);
    }
}

$stmt = $pdo->prepare('SELECT * FROM lab_results WHERE visit_id = ? ORDER BY id DESC');
$stmt->execute([$visitId]);
$results = $stmt->fetchAll();

$pageTitle = 'Lab results';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
  <h1>Lab results · <?= e($visit['patient_name']) ?></h1>
  <a class="btn btn-light" href="history.php">Back</a>
</div>
<div class="card">
  <?php foreach ($errors as $err): ?><p class="status off"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Test name</label>
    <input type="text" name="test_name" maxlength="100" value="<?= e($test) ?>" required>
    <label>Result</label>
    <input type="text" name="result" maxlength="255" value="<?= e($result) ?>">
    <label>File (PDF, JPG, PNG · max 2 MB)</label>
    <input type="file" name="report" accept=".pdf,.jpg,.jpeg,.png">
    <button class="btn">Save result</button>
  </form>
</div>
<div class="card">
<table>
  <tr><th>Test</th><th>Result</th><th>File</th></tr>
  <?php foreach ($results as $r): ?>
  <tr>
    <td><?= e($r['test_name']) ?></td>
    <td><?= e($r['result'] ?? '') ?></td>
    <td><?php if ($r['file_path']): ?><a href="?visit_id=<?= $visitId ?>&amp;file=<?= (int) $r['id'] ?>">Download</a><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
