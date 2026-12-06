<?php
declare(strict_types=1);

function render_admin_users(array $u): void
{
    render_header('Users');
    page_title('Users', 'Account lifecycle management');

    $rows = db_all(
        'SELECT id, displayName, email, role, isActive, createdAt
         FROM users
         ORDER BY createdAt DESC'
    );

    $out = [];

    foreach ($rows as $r) {
        $out[] = [
            e($r['displayName']),
            e($r['email']),
            e($r['role']),
            $r['isActive'] ? 'Active' : 'Inactive'
        ];
    }

    table_html(['Name', 'Email', 'Role', 'Status'], $out);

    echo '<div class="card" style="margin-top:18px">';
    echo '<h2>Create user</h2>';
    echo '<form method="post">';
    echo '<input type="hidden" name="action" value="create_user">';
    echo csrf_field();

    echo '<div class="form-grid">';

    echo '<div class="field">';
    echo '<label>Name</label>';
    echo '<input name="displayName" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Email</label>';
    echo '<input name="email" type="email" required>';
    echo '</div>';

    echo '<div class="field">';
    echo '<label>Role</label>';
    echo '<select name="role">';
    echo '<option>STUDENT</option>';
    echo '<option>SUPERVISOR</option>';
    echo '<option>EXAMINER</option>';
    echo '<option>ADMINISTRATOR</option>';
    echo '<option>HOD</option>';
    echo '</select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="actions">';
    echo '<button class="btn" type="submit">Create</button>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    render_footer();
}
