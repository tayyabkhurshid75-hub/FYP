<?php
declare(strict_types=1);

function render_admin_audit(array $u): void
{
    $rows = db_all(
        'SELECT * FROM lifecycle_audit_events ORDER BY occurredAt DESC LIMIT 300'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['eventType']),
            e($r['aggregateType'] . '/' . $r['aggregateId']),
            e($r['actorRole'] ?? ''),
            e($r['previousState'] ?? ''),
            e($r['newState'] ?? ''),
            e($r['occurredAt'])
        ];
    }

    page_title('Lifecycle audit log');

    table_html(
        ['Event', 'Aggregate', 'Actor', 'Previous', 'New', 'Time'],
        $out
    );

    render_footer();
}