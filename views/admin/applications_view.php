<?php
declare(strict_types=1);

function render_admin_applications_view(array $u): void
{
    $a = db_one(
        'SELECT * FROM applications WHERE id=?',
        [$_GET['id'] ?? '']
    );

    if (!$a) {
        http_response_code(404);
        render_header('Application not found');
        echo '<div class="card"><h1>Not found</h1><p>Application not found.</p></div>';
        render_footer();
        return;
    }

    page_title('Application details', $a['id']);

    echo '<div class="split">';

    echo '<div class="card">';
    echo '<h2>' . e($a['applicantName']) . '</h2>';
    echo '<p><b>Email:</b> ' . e($a['applicantEmail']) . '</p>';
    echo '<p><b>Programme:</b> ' . e($a['programType']) . ' · ' . e($a['studyMode']) . '</p>';
    echo '<p><b>Proposal:</b> ' . e($a['proposalTitle']) . '</p>';
    echo '<p>' . nl2br(e($a['proposalAbstract'])) . '</p>';
    echo '<p><b>Status:</b> <span class="status">' . e($a['status']) . '</span></p>';

    echo '<div class="actions">';

    if ($a['status'] === 'SUBMITTED') {
        echo '<form method="post">';
        echo csrf_field();
        echo '<input type="hidden" name="action" value="admin_start_review">';
        echo '<input type="hidden" name="id" value="' . e($a['id']) . '">';
        echo '<button class="btn">Start review</button>';
        echo '</form>';
    }

    if (
        $a['departmentDecision'] === 'APPROVED' &&
        !db_one(
            'SELECT id FROM admission_executions WHERE applicationId=?',
            [$a['id']]
        )
    ) {
        echo '<form method="post">';
        echo csrf_field();
        echo '<input type="hidden" name="action" value="execute_admission">';
        echo '<input type="hidden" name="id" value="' . e($a['id']) . '">';
        echo '<button class="btn success">Execute admission</button>';
        echo '</form>';
    }

    echo '</div>';
    echo '</div>';

    echo '<div class="card">';
    echo '<h3>Proposal version</h3>';
    echo e($a['proposalTitle']);

    echo '<h3>Workflow</h3>';
    echo '<p>Completeness → Consent → Review → HOD → Admission</p>';

    echo '</div>';
    echo '</div>';

    render_footer();
}