<?php
// pages/admin/dashboard.php — only a logged-in admin can open this page
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');            // authorisation: check the role on EVERY private page

// Task 4: tirooyinka
$count = function (string $sql, array $params = []) use ($pdo): int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};
$today = date('Y-m-d');

$stats = [
    'Patients'             => $count('SELECT COUNT(*) FROM patients'),
    'Active doctors'       => $count('SELECT COUNT(*) FROM doctors d JOIN users u ON u.id = d.user_id WHERE u.is_active = 1'),
    "Today's appointments" => $count("SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND status <> 'cancelled'", [$today]),
    'Completed visits'     => $count('SELECT COUNT(*) FROM visits'),
    'No-shows'             => $count("SELECT COUNT(*) FROM appointments WHERE status = 'no_show'"),
];

$user = current_user();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Today in numbers</h2></div>
<div class="tiles">
    <?php foreach ($stats as $label => $number): ?>
    <div class="tile">
        <span class="icon-box"><i class="icon ic-chart"></i></span>
        <b><?= $number ?></b><span><?= e($label) ?></span>
    </div>
    <?php endforeach; ?>
</div>

<div class="section section-head"><h2>Manage the clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b><span>Add and edit clinic sections</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Doctors</b><span>Add, edit and deactivate doctors</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b><span>Working days and hours</span><em>Open</em>
    </a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>