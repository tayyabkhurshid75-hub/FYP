<?php

declare(strict_types=1);

function render_admin_proposals(array $u): void
{
    $rows = db_all(
        'SELECT a.id,
                a.applicantName,
                a.proposalTitle,
                a.proposalAbstract,
                a.supervisorConsentStatus,
                a.departmentDecision,
                a.status,
                s.isArchived AS studentArchived
         FROM applications a
         LEFT JOIN students s
              ON s.id = a.studentId
         ORDER BY a.createdAt DESC'
    );

    $ex = db_all(
        "SELECT u.id,
                u.displayName
         FROM users u
         WHERE role = 'EXAMINER'
           AND isActive = 1"
    );

    $out = [];

    foreach ($rows as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $form = '<span>Archived — read only</span>';

        } else {

            $form =
                '<form method="post" class="actions">'
                . csrf_field()
                . '<input type="hidden" '
                . 'name="action" '
                . 'value="assign_proposal_reviewer">'
                . '<input type="hidden" '
                . 'name="applicationId" '
                . 'value="' . e($r['id']) . '">';

            $form .=
                '<select name="proposalVersionId">';

            $vs = db_all(
                'SELECT id, versionNumber
                 FROM application_proposal_versions
                 WHERE applicationId = ?',
                [$r['id']]
            );

            foreach ($vs as $v) {

                $form .=
                    '<option value="'
                    . e($v['id'])
                    . '">'
                    . 'v'
                    . e($v['versionNumber'])
                    . '</option>';
            }

            $form .= '</select>';

            $form .=
                '<select name="reviewerUserId">';

            foreach ($ex as $x) {

                $form .=
                    '<option value="'
                    . e($x['id'])
                    . '">'
                    . e($x['displayName'])
                    . '</option>';
            }

            $form .=
                '</select>'
                . '<button class="btn secondary">'
                . 'Assign reviewer'
                . '</button>'
                . '</form>';
        }

        $out[] = [
            e($r['applicantName']),
            e($r['proposalTitle']),
            e($r['supervisorConsentStatus']),
            $form
        ];
    }

    page_title('Proposal operations');

    table_html(
        ['Applicant', 'Proposal', 'Consent', 'Action'],
        $out
    );

    render_footer();
}
