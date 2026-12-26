<?php
// Task 2 · Bukaanku ballan ayuu qabsanayaa
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

// Bukaanka hadda ku jira
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([current_user()['id']]);
$patientId = (int) $stmt->fetchColumn();

// Qaybaha firfircoon
$departments  = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();
$departmentId = (int) ($_REQUEST['department_id'] ?? 0);

// Dhakhaatiirta qaybta la doortay oo keliya
$stmt = $pdo->prepare(
    'SELECT d.id, u.full_name FROM doctors d
     JOIN users u ON u.id = d.user_id
     JOIN departments dp ON dp.id = d.department_id
     WHERE u.is_active = 1 AND dp.is_active = 1 AND d.department_id = ?
     ORDER BY u.full_name'
);
$stmt->execute([$departmentId]);
$doctors = $stmt->fetchAll();

$doctorId = (int) ($_REQUEST['doctor_id'] ?? 0);
$date     = $_REQUEST['date'] ?? '';
$slots    = [];
$error    = '';

// Raadi waqtiyada bannaan
if ($doctorId && $date !== '') {
    $day = DateTime::createFromFormat('Y-m-d', $date);
    if (!$day || $day->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
        $error = 'Choose today or a future date.';
    } elseif (!in_array($doctorId, array_map('intval', array_column($doctors, 'id')), true)) {
        $error = 'Choose a doctor.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
        $stmt->execute([$doctorId, $day->format('N')]);
        if ($s = $stmt->fetch()) {
            $stmt = $pdo->prepare('SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND slot_active = 1');
            $stmt->execute([$doctorId, $date]);
            $taken = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $step = $s['slot_minutes'] * 60;
            $end  = strtotime($date . ' ' . $s['end_time']);
            for ($t = strtotime($date . ' ' . $s['start_time']); $t + $step <= $end; $t += $step) {
                if ($t > time() && !in_array(date('H:i:s', $t), $taken, true)) {
                    $slots[] = date('H:i', $t);
                }
            }
        }
        if (!$slots) $error = 'No free times on this date.';
    }
}

// Qabso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $time   = $_POST['time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (!$patientId || !in_array($time, $slots, true)) {
        $error = 'That time is not available.';
    } elseif (strlen($reason) > 255) {
        $error = 'The reason is too long.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$patientId, $doctorId, $date, $time, $reason]);
            flash('success', 'Your appointment was booked.');
            redirect('/pages/patient/my-appointments.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $error = 'Someone has just taken that time.';
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Book an appointment</h1></div>
<div class="card">
  <?php if ($error): ?><p class="status off"><?= e($error) ?></p><?php endif; ?>

  <form method="get">
    <label>Department</label>
    <select name="department_id" onchange="this.form.doctor_id.value=''; this.form.date.value=''; this.form.submit()" required>
      <option value="">Choose a department</option>
      <?php foreach ($departments as $dp): ?>
      <option value="<?= (int) $dp['id'] ?>" <?= $departmentId == $dp['id'] ? 'selected' : '' ?>><?= e($dp['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Doctor</label>
    <select name="doctor_id" required>
      <option value="">Choose a doctor</option>
      <?php foreach ($doctors as $d): ?>
      <option value="<?= (int) $d['id'] ?>" <?= $doctorId == $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label>Date</label>
    <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required>
    <button class="btn">Show times</button>
  </form>

  <?php if ($slots): ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="department_id" value="<?= $departmentId ?>">
    <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <label>Time</label>
    <select name="time">
      <?php foreach ($slots as $slot): ?><option><?= $slot ?></option><?php endforeach; ?>
    </select>
    <label>Reason</label>
    <input type="text" name="reason" maxlength="255">
    <button class="btn">Book</button>
  </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
