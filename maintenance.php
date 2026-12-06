<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = uid('maint');

db_exec(
    'INSERT INTO maintenance_runs (id, jobName, runKey, status, startedAt, updatedAt)
     VALUES (?, ?, ?, ?, NOW(), NOW())',
    [
        $id,
        'maintenance',
        'manual-' . date('YmdHis'),
        'RUNNING'
    ]
);

$overdue = db_exec(
    "UPDATE student_milestones
     SET status = 'OVERDUE',
         updatedAt = NOW()
     WHERE dueDate < NOW()
       AND status IN ('SCHEDULED', 'DUE', 'RETURNED')"
);

$clean = db_exec(
    "UPDATE upload_sessions
     SET status = 'EXPIRED',
         updatedAt = NOW()
     WHERE expiresAt < NOW()
       AND status = 'OPEN'"
);

db_exec(
    "UPDATE maintenance_runs
     SET status = 'COMPLETED',
         result = ?,
         completedAt = NOW(),
         updatedAt = NOW()
     WHERE id = ?",
    [
        json_encode([
            'overdue' => $overdue,
            'expired_upload_sessions' => $clean
        ]),
        $id
    ]
);

echo "Maintenance complete. Overdue milestones: $overdue; expired uploads: $clean\n";
