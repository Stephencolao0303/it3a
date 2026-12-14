
<?php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../functions/csv.php';

requireRole('admin');

// Log admin activity
logActivity(
    $pdo,
    $_SESSION['user_id'],
    $_SESSION['user_email'] ?? null,
    'view_activity_logs',
    'success'
);

$section = $_GET['section'] ?? 'activity-logs';
$action = $_GET['action'] ?? '';

// Export Activity Logs to CSV
if ($action === 'export' && $section === 'activity-logs') {

    $stmt = $pdo->query("
        SELECT
            activity_log_id,
            user_id,
            user_email,
            activity_log_action,
            activity_log_status,
            activity_log_ip_address,
            activity_log_user_agent,
            activity_log_created_at
        FROM activity_logs
        ORDER BY activity_log_created_at DESC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    logActivity(
        $pdo,
        $_SESSION['user_id'],
        $_SESSION['user_email'] ?? null,
        'export_activity_logs',
        'success'
    );

    exportCsv(
        'activity_logs',
        [
            'Record ID',
            'User ID',
            'User Email',
            'Action',
            'Status',
            'IP Address',
            'User Agent',
            'Date & Time'
        ],
        $rows
    );
}

// Get activity logs for display
$stmt = $pdo->query("
    SELECT *
    FROM activity_logs
    ORDER BY activity_log_created_at DESC
");

$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meron/Wala Betting - Admin</title>

    <link rel="stylesheet" href="admin.css">
</head>

<body>

    <div class="admin-container">

        <!-- Header -->
        <div class="admin-header">

            <div>
                <h1>Welcome Admin</h1>
            </div>

            <a href="../auth/signout.php" class="signout-btn">
                Sign Out
            </a>

        </div>

        <p>
            <a href="wallet.php">Manage User Wallets</a>
        </p>

        <!-- Activity Logs Table -->
        <div class="table-container">

            <h2>Activity Logs</h2>

            <!-- Export CSV Button -->
            <p>
                <a href="index.php?section=activity-logs&amp;action=export"
                   class="export-btn">
                    Export CSV
                </a>
            </p>

            <table class="activity-table">

                <thead>
                    <tr>
                        <th>Record ID</th>
                        <th>User ID</th>
                        <th>User Email</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($activities)): ?>

                        <tr>
                            <td colspan="8" class="no-data">
                                No activity logs found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($activities as $activity): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($activity['activity_log_id'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($activity['user_id'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($activity['user_email'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($activity['activity_log_action'] ?? '') ?>
                                </td>

                                <td>
                                    <?php
                                    $status = strtolower($activity['activity_log_status'] ?? '');
                                    ?>

                                    <span class="status <?= htmlspecialchars($status) ?>">
                                        <?= htmlspecialchars($activity['activity_log_status'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($activity['activity_log_ip_address'] ?? '') ?>
                                </td>

                                <td class="user-agent">
                                    <?= htmlspecialchars($activity['activity_log_user_agent'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($activity['activity_log_created_at'] ?? '') ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</body>
</html>
