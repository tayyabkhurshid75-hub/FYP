<?php
declare(strict_types=1);

function render_notifications_page(array $u): void
{
    render_header('Notifications');
    page_title('Notifications');

    $rows = db_all(
        'SELECT * FROM notifications WHERE recipientId = ? ORDER BY createdAt DESC LIMIT 100',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {
        $action = $r['isRead']
            ? ''
            : '<form method="post" class="inline">'
                . csrf_field()
                . '<input type="hidden" name="action" value="mark_read">'
                . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
                . '<button class="btn secondary">Mark read</button>'
                . '</form>';

        $out[] = [
            e($r['title']),
            e($r['message']),
            e($r['createdAt']),
            $r['isRead'] ? 'Read' : '<span class="status SUBMITTED">New</span>',
            $action
        ];
    }

    table_html(['Title', 'Message', 'Date', 'Status', ''], $out);

    render_footer();
}
