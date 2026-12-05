<?php

declare(strict_types=1);

function render_examiner_proposals(array $u): void
{
    page_title('Proposal reviews');

    $rows = db_all(
        'SELECT pra.*,
                a.applicantName,
                a.proposalTitle,
                a.studentId,
                s.isArchived AS studentArchived,
                pv.title AS versionTitle
         FROM proposal_reviewer_assignments pra
         JOIN applications a
              ON a.id = pra.applicationId
         LEFT JOIN students s
              ON s.id = a.studentId
         JOIN application_proposal_versions pv
              ON pv.id = pra.proposalVersionId
         WHERE pra.reviewerUserId = ?
         ORDER BY pra.createdAt DESC',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $review = '<span>Archived — read only</span>';

        } else {

            $review =
                '<form method="post">'
                . csrf_field()
                . '<input type="hidden" '
                . 'name="action" '
                . 'value="proposal_review">'
                . '<input type="hidden" '
                . 'name="assignmentId" '
                . 'value="' . e($r['id']) . '">'
                . '<textarea name="comments" required></textarea>'
                . '<button class="btn" '
                . 'name="decision" '
                . 'value="APPROVED">'
                . 'Approve'
                . '</button> '
                . '<button class="btn danger" '
                . 'name="decision" '
                . 'value="REVISION_REQUIRED">'
                . 'Revision'
                . '</button>'
                . '</form>';
        }

        $out[] = [
            e($r['applicantName']),
            e($r['versionTitle']),
            e($r['status']),
            $review
        ];
    }

    table_html(
        ['Applicant', 'Version', 'Status', 'Review'],
        $out
    );

    render_footer();
}