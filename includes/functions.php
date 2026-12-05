<?php
declare(strict_types=1);

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function uid(string $prefix = 'id'): string
{
    return $prefix . '_' . bin2hex(random_bytes(8));
}

function redirect(string $path): never
{
    header('Location: ' . BASE_PATH . $path);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = [
        'type' => $type,
        'msg' => $msg
    ];
}

function flashes(): array
{
    $x = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $x;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals(
            $_SESSION['_csrf'] ?? '',
            $_POST['_csrf'] ?? ''
        )
    ) {
        http_response_code(419);
        exit('Invalid CSRF token');
    }
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();

    return $r ?: null;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);

    return $st->fetchAll();
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);

    return $st->rowCount();
}

function json_field(?string $s): array
{
    if (!$s) {
        return [];
    }

    $x = json_decode($s, true);

    return is_array($x) ? $x : [];
}

function add_audit(
    PDO $pdo,
    string $actorId,
    string $actorRole,
    string $eventType,
    string $aggregateType,
    string $aggregateId,
    ?string $previous,
    ?string $next,
    array $metadata = []
): void {
    $pdo->prepare(
        'INSERT INTO lifecycle_audit_events
        (id,eventKey,eventType,aggregateType,aggregateId,actorUserId,actorRole,
        actorLabel,previousState,newState,metadata,occurredAt,createdAt)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        uid('audit'),
        uid('event'),
        $eventType,
        $aggregateType,
        $aggregateId,
        $actorId,
        $actorRole,
        '',
        $previous,
        $next,
        json_encode($metadata),
        now(),
        now()
    ]);
}

function add_outbox(
    PDO $pdo,
    ?string $recipientId,
    ?string $studentId,
    string $topic,
    string $title,
    string $message,
    ?string $url,
    array $payload = []
): void {
    $eventKey = uid('evt');

    $pdo->prepare(
        'INSERT INTO outbox_messages
        (id,eventKey,topic,recipientId,studentId,title,message,actionUrl,payload,
        status,attempts,maxAttempts,availableAt,createdAt,updatedAt)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        uid('out'),
        $eventKey,
        $topic,
        $recipientId,
        $studentId,
        $title,
        $message,
        $url,
        json_encode($payload),
        'PENDING',
        0,
        5,
        now(),
        now(),
        now()
    ]);
}

function notify_user(
    PDO $pdo,
    string $recipientId,
    ?string $studentId,
    string $event,
    string $title,
    string $message,
    ?string $url
): void {
    $nid = uid('notif');

    $pdo->prepare(
        'INSERT INTO notifications
        (id,recipientId,studentId,event,title,message,actionUrl,isRead,createdAt,updatedAt)
        VALUES (?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $nid,
        $recipientId,
        $studentId,
        $event,
        $title,
        $message,
        $url,
        0,
        now(),
        now()
    ]);

    add_outbox(
        $pdo,
        $recipientId,
        $studentId,
        $event,
        $title,
        $message,
        $url,
        ['notification_id' => $nid]
    );
}

function upload_file(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed.');
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File exceeds 10 MB.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain'
    ];

    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException(
            'Only PDF, DOC, DOCX and TXT files are allowed.'
        );
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $name = uid('file') . '_' .
        preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            basename($file['name'])
        );

    $path = UPLOAD_DIR . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('Could not store file.');
    }

    return [
        $name,
        $mime,
        (int) $file['size'],
        hash_file('sha256', $path)
    ];
}

function csv_download(
    string $filename,
    array $headers,
    array $rows
): never {
    header('Content-Type: text/csv; charset=utf-8');
    header(
        'Content-Disposition: attachment; filename="' .
        $filename .
        '"'
    );

    $out = fopen('php://output', 'w');

    fputcsv($out, $headers);

    foreach ($rows as $r) {
        fputcsv($out, $r);
    }

    fclose($out);
    exit;
}

function base_route(): string
{
    $uri = parse_url(
        $_SERVER['REQUEST_URI'],
        PHP_URL_PATH
    ) ?? '/';

    if (str_starts_with($uri, BASE_PATH)) {
        $uri = substr($uri, strlen(BASE_PATH));
    }

    return '/' . trim($uri, '/');
}