<?php
// Task 2 · Jooji ballan (POST kaliya)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}
check_csrf();

// Waa in ballantu tahay midda bukaankan, 'booked', oo aan weli dhicin
$stmt = $pdo->prepare(
    "UPDATE appointments a
     JOIN patients p ON p.id = a.patient_id
     SET a.status = 'cancelled', a.slot_active = NULL
     WHERE a.id = ? AND p.user_id = ? AND a.status = 'booked'
       AND TIMESTAMP(a.appointment_date, a.appointment_time) > ?"
);
$stmt->execute([(int) ($_POST['id'] ?? 0), current_user()['id'], date('Y-m-d H:i:s')]);

if ($stmt->rowCount()) {
    flash('success', 'The appointment was cancelled.');
} else {
    flash('error', 'This appointment cannot be cancelled.');
}
redirect('/pages/patient/my-appointments.php');
