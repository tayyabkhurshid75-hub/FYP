<?php

declare(strict_types=1);

function render_supervisor_proposals(array $u): void
{
    page_title('Proposal & consent queue');

    $rows = db_all(
        'SELECT a.*, 
                s.isArchived AS studentArchived
         FROM applications a
         LEFT JOIN students s 
                ON s.id = a.studentId
         WHERE a.proposedSupervisorUserId = ?
         ORDER BY a.createdAt DESC',
        [$u['id']]
    );

    $out = [];

    foreach ($rows as $r) {

        if ((int)($r['studentArchived'] ?? 0) === 1) {

            $form = '<span>Archived — read only</span>';

        } else {

            $form =
                '<form method="post" 
                       style="display:flex; align-items:center; gap:10px; margin:0;">'
                . csrf_field()
                . '<input type="hidden" 
                         name="action" 
                         value="supervisor_consent">'
                . '<input type="hidden" 
                         name="id" 
                         value="' . e($r['id']) . '">'
                . '<select name="decision" 
                           style="padding:7px 12px; min-width:150px;">'
                . '<option value="CONSENTED">CONSENTED</option>'
                . '<option value="DECLINED">DECLINED</option>'
                . '<option value="WITHDRAWN">WITHDRAWN</option>'
                . '</select>'
                . '<button type="submit" 
                           class="btn secondary" 
                           style="margin-left:5px;">'
                . 'Save'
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

    table_html(
        ['Applicant', 'Proposal', 'Consent', 'Action'],
        $out
    );

    render_footer();
}