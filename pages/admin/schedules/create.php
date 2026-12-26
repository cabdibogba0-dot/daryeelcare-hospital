<?php
// Task 1 · CREATE: ku dar maalin shaqo
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [1=>'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$doctors = $pdo->query(
    'SELECT d.id, u.full_name FROM doctors d
     JOIN users u ON u.id = d.user_id
     WHERE u.is_active = 1 ORDER BY u.full_name'
)->fetchAll();

$errors = [];
$old = ['doctor_id'=>0, 'day_of_week'=>1, 'start_time'=>'08:00', 'end_time'=>'12:00', 'slot_minutes'=>20];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old['doctor_id']    = (int) ($_POST['doctor_id'] ?? 0);
    $old['day_of_week']  = (int) ($_POST['day_of_week'] ?? 0);
    $old['start_time']   = trim($_POST['start_time'] ?? '');
    $old['end_time']     = trim($_POST['end_time'] ?? '');
    $old['slot_minutes'] = (int) ($_POST['slot_minutes'] ?? 0);

    // 1. Hubi xogta
    if (!in_array($old['doctor_id'], array_map('intval', array_column($doctors, 'id')), true)) $errors[] = 'Choose a doctor.';
    if (!isset($days[$old['day_of_week']])) $errors[] = 'Choose a day.';
    $time = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!preg_match($time, $old['start_time']) || !preg_match($time, $old['end_time'])) $errors[] = 'Enter valid times.';
    elseif ($old['end_time'] <= $old['start_time']) $errors[] = 'End time must be after start time.';
    if ($old['slot_minutes'] < 5 || $old['slot_minutes'] > 120) $errors[] = 'Slot must be 5 to 120 minutes.';

    // Hal dhakhtar, hal maalin, hal mar
    $check = $pdo->prepare('SELECT id FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
    $check->execute([$old['doctor_id'], $old['day_of_week']]);
    if ($check->fetch()) $errors[] = 'This doctor already has that day.';

    // 2. Keydi
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(array_values($old));
        flash('success', 'The working day was added.');
        redirect('/pages/admin/schedules/index.php');
    }
}

$pageTitle = 'Add working day';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head"><h1>Add working day</h1></div>
<div class="card">
  <?php foreach ($errors as $err): ?><p class="status off"><?= e($err) ?></p><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Doctor</label>
    <select name="doctor_id">
      <?php foreach ($doctors as $d): ?>
      <option value="<?= (int) $d['id'] ?>" <?= $old['doctor_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Day</label>
    <select name="day_of_week">
      <?php foreach ($days as $n => $name): ?>
      <option value="<?= $n ?>" <?= $old['day_of_week'] == $n ? 'selected' : '' ?>><?= $name ?></option>
      <?php endforeach; ?>
    </select>
    <label>Start</label>
    <input type="time" name="start_time" value="<?= e($old['start_time']) ?>" required>
    <label>End</label>
    <input type="time" name="end_time" value="<?= e($old['end_time']) ?>" required>
    <label>Slot (minutes)</label>
    <input type="number" name="slot_minutes" min="5" max="120" value="<?= (int) $old['slot_minutes'] ?>" required>
    <button class="btn">Save</button>
    <a class="btn btn-light" href="index.php">Cancel</a>
  </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
