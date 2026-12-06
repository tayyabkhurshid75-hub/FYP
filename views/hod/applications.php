<?php
declare(strict_types=1);

function render_hod_applications(array $u): void
{
    render_header('HOD application decisions');
    page_title('HOD application decisions');

    $rows = db_all(
        "SELECT *
         FROM applications
         WHERE status IN ('UNDER_REVIEW', 'SUBMITTED')
            OR departmentDecision = 'PENDING'
         ORDER BY createdAt DESC"
    );

    $out = [];

    foreach ($rows as $r) {
        $form = '<form method="post" class="actions">'
            . csrf_field()
            . '<input type="hidden" name="action" value="hod_application_decision">'
            . '<input type="hidden" name="id" value="' . e($r['id']) . '">'
            . '<input name="reason" placeholder="Reason">'
            . '<button class="btn success" name="decision" value="APPROVED">Approve</button>'
            . '<button class="btn secondary" name="decision" value="REVISION_REQUIRED">Revision</button>'
            . '<button class="btn danger" name="decision" value="REJECTED">Reject</button>'
            . '</form>';

        $out[] = [
            e($r['applicantName']),
            e($r['proposalTitle']),
            e($r['status']),
            $form
        ];
    }

    table_html(['Applicant', 'Proposal', 'Status', 'Decision'], $out);

    render_footer();
}
