<?php
declare(strict_types=1);

function render_admin_outbox(array $u): void
{
    $rows = db_all(
        'SELECT * FROM outbox_messages ORDER BY createdAt DESC LIMIT 200'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['topic']),
            e($r['title']),
            e($r['status']),
            e($r['attempts']),
            e($r['createdAt'])
        ];
    }

    page_title('Notification outbox');

    table_html(
        ['Topic', 'Title', 'Status', 'Attempts', 'Created'],
        $out
    );

    render_footer();
}