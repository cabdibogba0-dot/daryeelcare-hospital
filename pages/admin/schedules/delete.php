<?php
// Task 1 · DELETE: ka saar maalin shaqo (POST kaliya)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}
check_csrf();

$stmt = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?');
$stmt->execute([(int) ($_POST['id'] ?? 0)]);

flash('success', 'The working day was removed.');
redirect('/pages/admin/schedules/index.php');
