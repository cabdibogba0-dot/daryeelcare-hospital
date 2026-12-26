<?php
// Task 3 · Bukaanku ma iman (POST kaliya)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/doctor/today.php');
}
check_csrf();

// Kaliya ballanta dhakhtarkan, maanta, oo weli 'booked'
$stmt = $pdo->prepare(
    "UPDATE appointments a
     JOIN doctors d ON d.id = a.doctor_id
     SET a.status = 'no_show'
     WHERE a.id = ? AND d.user_id = ? AND a.appointment_date = ? AND a.status = 'booked'"
);
$stmt->execute([(int) ($_POST['id'] ?? 0), current_user()['id'], date('Y-m-d')]);

if ($stmt->rowCount()) {
    flash('success', 'Marked as no-show.');
} else {
    flash('error', 'This appointment cannot be changed.');
}
redirect('/pages/doctor/today.php');
