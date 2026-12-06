<?php
declare(strict_types=1);

function nav_items(string $role): array
{
    return match ($role) {
        'STUDENT' => [
            ['/dashboard/student', 'Dashboard'],
            ['/dashboard/student/academics', 'Academics'],
            ['/dashboard/student/progress', 'Progress'],
            ['/dashboard/student/ethics', 'Ethics'],
            ['/dashboard/student/thesis', 'Thesis'],
            ['/dashboard/student/corrections', 'Corrections'],
            ['/dashboard/student/notifications', 'Notifications']
        ],

        'SUPERVISOR' => [
            ['/dashboard/supervisor', 'Dashboard'],
            ['/dashboard/supervisor/students', 'Students'],
            ['/dashboard/supervisor/proposals', 'Proposals'],
            ['/dashboard/supervisor/progress', 'Progress'],
            ['/dashboard/supervisor/ethics', 'Ethics'],
            ['/dashboard/supervisor/readiness', 'Readiness'],
            ['/dashboard/supervisor/corrections', 'Corrections']
        ],

        'EXAMINER' => [
            ['/dashboard/examiner', 'Dashboard'],
            ['/dashboard/examiner/proposals', 'Proposal Reviews'],
            ['/dashboard/examiner/theses', 'Thesis Reviews'],
            ['/dashboard/examiner/vivas', 'Vivas'],
            ['/dashboard/examiner/corrections', 'Corrections']
        ],

        'ADMINISTRATOR' => [
            ['/dashboard/admin', 'Dashboard'],
            ['/dashboard/admin/academic', 'Academic Management'],
            ['/dashboard/admin/applications', 'Applications'],
            ['/dashboard/admin/users', 'Users'],
            ['/dashboard/admin/assignments', 'Assignments'],
            ['/dashboard/admin/proposals', 'Proposals'],
            ['/dashboard/admin/progress', 'Progress'],
            ['/dashboard/admin/ethics', 'Ethics'],
            ['/dashboard/admin/theses', 'Theses'],
            ['/dashboard/admin/examiners', 'Examiners'],
            ['/dashboard/admin/vivas', 'Vivas'],
            ['/dashboard/admin/corrections', 'Corrections'],
            ['/dashboard/admin/completions', 'Completions'],
            ['/dashboard/admin/reports', 'Reports'],
            ['/dashboard/admin/outbox', 'Outbox'],
            ['/dashboard/admin/audit', 'Audit']
        ],

        'HOD' => [
            ['/dashboard/hod', 'Dashboard'],
            ['/dashboard/hod/applications', 'Applications'],
            ['/dashboard/hod/ethics', 'Ethics'],
            ['/dashboard/hod/readiness', 'Readiness'],
            ['/dashboard/hod/examinations', 'Examinations'],
            ['/dashboard/hod/corrections', 'Corrections'],
            ['/dashboard/hod/completions', 'Completions'],
            ['/dashboard/hod/reports', 'Reports']
        ],

        default => []
    };
}

function render_header(string $title = ''): void
{
    static $rendered = false;
    if ($rendered) {
        return;
    }
    $rendered = true;

    $u = current_user();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>
            <?= e($title ? ($title . ' · ') : '') ?>PGLMS
        </title>
        <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/app.css?v=<?= @filemtime(__DIR__ . '/../assets/css/app.css') ?: 1 ?>">
    </head>
    <body>
    <header class="top">
        <a class="brand" href="<?= BASE_PATH ?>/">PGLMS</a>

        <div class="top-right">
            <?php if ($u): ?>
                <span class="role-pill"><?= e($u['role']) ?></span>

                <a href="<?= BASE_PATH ?><?= e(role_home($u['role'])) ?>">
                    Dashboard
                </a>

                <form
                    method="post"
                    action="<?= BASE_PATH ?>/logout"
                    class="inline"
                >
                    <?= csrf_field() ?>
                    <button class="link-btn">Sign out</button>
                </form>
            <?php else: ?>
                <a href="<?= BASE_PATH ?>/apply">
                    Apply
                </a>
                <a class="btn" href="<?= BASE_PATH ?>/login">
                    Sign in
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($u): ?>
        <div class="shell">
            <aside class="sidebar">
                <div class="userbox">
                    <strong><?= e($u['displayName']) ?></strong>
                    <small><?= e($u['email']) ?></small>
                </div>

                <?php
                $currentRoute = base_route();
                foreach (nav_items($u['role']) as $n):
                    $isActive = $currentRoute === $n[0]
                        || ($n[0] !== role_home($u['role']) && str_starts_with($currentRoute, $n[0] . '/'));
                ?>
                    <a
                        href="<?= BASE_PATH . $n[0] ?>"
                        class="nav-link<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>
                    >
                        <?= e($n[1]) ?>
                    </a>
                <?php endforeach; ?>
            </aside>

            <main class="main">
    <?php else: ?>
        <main class="public-main">
    <?php endif; ?>

    <?php foreach (flashes() as $f): ?>
        <div class="alert <?= $f['type'] === 'error' ? 'danger' : 'success' ?>">
            <?= e($f['msg']) ?>
        </div>
    <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    static $rendered = false;
    if ($rendered) {
        return;
    }
    $rendered = true;

    $u = current_user();

    if ($u):
        ?>
        </main>
        </div>
        <?php
    else:
        ?>
        </main>
        <?php
    endif;
    ?>

    <footer>
        Postgraduate Lifecycle Management System · M.Phil. & Ph.D.
    </footer>

    <script src="<?= BASE_PATH ?>/assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: 1 ?>"></script>
    </body>
    </html>
    <?php
}

function page_title(string $title, string $subtitle = ''): void
{
    render_header($title);
    echo '<div class="page-head"><div>';
    echo '<h1>' . e($title) . '</h1>';

    if ($subtitle) {
        echo '<p>' . e($subtitle) . '</p>';
    }

    echo '</div></div>';
}

function table_html(array $headers, array $rows): void
{
    echo '<div class="table-wrap">';
    echo '<table>';
    echo '<thead>';
    echo '<tr>';

    foreach ($headers as $h) {
        echo '<th>' . e($h) . '</th>';
    }

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($rows as $r) {
        echo '<tr>';

        foreach ($r as $c) {
            echo '<td>' . $c . '</td>';
        }

        echo '</tr>';
    }

    if (!$rows) {
        echo '<tr>';
        echo '<td colspan="' . count($headers) . '" class="muted">';
        echo 'No records found.';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}