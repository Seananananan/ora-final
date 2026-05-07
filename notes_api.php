<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_authentication();

header('Content-Type: application/json; charset=utf-8');

function respond(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function require_post_param(string $name): string
{
    if (!isset($_POST[$name])) {
        respond(400, ['ok' => false, 'error' => "Missing parameter: {$name}"]);
    }
    return (string) $_POST[$name];
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$action = strtolower(trim((string) $action));

if ($action === '') {
    respond(400, ['ok' => false, 'error' => 'Missing action']);
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    respond(401, ['ok' => false, 'error' => 'Not authenticated']);
}

$db = get_db_connection();

function notes_migration_check(mysqli $db): void
{
    // If the user imported an older schema, the `notes` table may not have required columns.
    $dbName = 'ora_db';

    $sql = "
      SELECT column_name
      FROM information_schema.columns
      WHERE table_schema = ?
        AND table_name = 'notes'
        AND column_name IN ('user_id', 'task_id', 'title', 'note_text')
    ";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('s', $dbName);
    $stmt->execute();
    $res = $stmt->get_result();

    $found = [];
    while ($row = $res->fetch_assoc()) {
        $found[] = (string) $row['column_name'];
    }
    $stmt->close();

    $required = ['user_id', 'task_id', 'title', 'note_text'];
    $missing = array_values(array_diff($required, $found));
    if (!empty($missing)) {
        respond(500, [
            'ok' => false,
            'error' => 'Notes table not migrated',
            'detail' => 'Missing columns: ' . implode(', ', $missing) . '. Please run `database/alter_notes_table.sql` in phpMyAdmin (on database `ora_db`).'
        ]);
    }
}

try {
    if ($action === 'list') {
        notes_migration_check($db);
        $stmt = $db->prepare(
            'SELECT
              n.note_id,
              n.title,
              n.note_text,
              n.date_created,
              n.task_id,
              t.title AS task_title
            FROM notes n
            LEFT JOIN tasks t ON t.task_id = n.task_id
            WHERE n.user_id = ?
            ORDER BY n.date_created DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $notes = [];
        while ($row = $result->fetch_assoc()) {
            $ts = $row['date_created'] ? strtotime((string) $row['date_created']) : null;
            $notes[] = [
                'id' => (int) $row['note_id'],
                'title' => (string) ($row['title'] ?? ''),
                'content' => (string) ($row['note_text'] ?? ''),
                'timestamp' => $ts !== null ? ($ts * 1000) : null,
                'task_id' => $row['task_id'] !== null ? (int) $row['task_id'] : null,
                'task_title' => (string) ($row['task_title'] ?? ''),
            ];
        }
        $stmt->close();

        respond(200, ['ok' => true, 'notes' => $notes]);
    }

    if ($action === 'create') {
        notes_migration_check($db);
        $title = trim(require_post_param('title'));
        $content = trim(require_post_param('content'));
        $taskIdRaw = trim((string) ($_POST['task_id'] ?? ''));
        $taskId = $taskIdRaw === '' ? null : (int) $taskIdRaw;

        if ($title === '' || $content === '') {
            respond(400, ['ok' => false, 'error' => 'Title and content are required']);
        }

        if ($taskId !== null) {
            $checkTask = $db->prepare('SELECT task_id FROM tasks WHERE task_id = ? AND user_id = ? LIMIT 1');
            $checkTask->bind_param('ii', $taskId, $userId);
            $checkTask->execute();
            $taskRow = $checkTask->get_result()->fetch_assoc();
            $checkTask->close();

            if (!$taskRow) {
                respond(400, ['ok' => false, 'error' => 'Invalid task_id']);
            }
        }

        if ($taskId === null) {
            $stmt = $db->prepare(
                'INSERT INTO notes (user_id, task_id, title, note_text)
                 VALUES (?, NULL, ?, ?)'
            );
            $stmt->bind_param('iss', $userId, $title, $content);
        } else {
            $stmt = $db->prepare(
                'INSERT INTO notes (user_id, task_id, title, note_text)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('iiss', $userId, $taskId, $title, $content);
        }
        $stmt->execute();
        $noteId = (int) $stmt->insert_id;
        $stmt->close();

        respond(201, ['ok' => true, 'note_id' => $noteId]);
    }

    if ($action === 'update') {
        notes_migration_check($db);
        $noteId = (int) require_post_param('note_id');
        $title = trim(require_post_param('title'));
        $content = trim(require_post_param('content'));
        $taskIdRaw = trim((string) ($_POST['task_id'] ?? ''));
        $taskId = $taskIdRaw === '' ? null : (int) $taskIdRaw;

        if ($noteId <= 0 || $title === '' || $content === '') {
            respond(400, ['ok' => false, 'error' => 'Invalid payload']);
        }

        if ($taskId !== null) {
            $checkTask = $db->prepare('SELECT task_id FROM tasks WHERE task_id = ? AND user_id = ? LIMIT 1');
            $checkTask->bind_param('ii', $taskId, $userId);
            $checkTask->execute();
            $taskRow = $checkTask->get_result()->fetch_assoc();
            $checkTask->close();

            if (!$taskRow) {
                respond(400, ['ok' => false, 'error' => 'Invalid task_id']);
            }
        }

        if ($taskId === null) {
            $stmt2 = $db->prepare(
                'UPDATE notes
                 SET task_id = NULL, title = ?, note_text = ?
                 WHERE note_id = ? AND user_id = ?'
            );
            $stmt2->bind_param('ssii', $title, $content, $noteId, $userId);
            $stmt2->execute();
            $affected = $stmt2->affected_rows;
            $stmt2->close();
        } else {
            $stmt2 = $db->prepare(
                'UPDATE notes
                 SET task_id = ?, title = ?, note_text = ?
                 WHERE note_id = ? AND user_id = ?'
            );
            $stmt2->bind_param('issii', $taskId, $title, $content, $noteId, $userId);
            $stmt2->execute();
            $affected = $stmt2->affected_rows;
            $stmt2->close();
        }

        if ($affected <= 0) {
            // `affected_rows` can be 0 if the user submits the same values.
            // Confirm the note exists for this user.
            $existsStmt = $db->prepare('SELECT note_id FROM notes WHERE note_id = ? AND user_id = ? LIMIT 1');
            $existsStmt->bind_param('ii', $noteId, $userId);
            $existsStmt->execute();
            $exists = $existsStmt->get_result()->fetch_assoc();
            $existsStmt->close();

            if (!$exists) {
                respond(404, ['ok' => false, 'error' => 'Note not found']);
            }
        }

        respond(200, ['ok' => true]);
    }

    if ($action === 'delete') {
        notes_migration_check($db);
        $noteId = (int) require_post_param('note_id');
        if ($noteId <= 0) {
            respond(400, ['ok' => false, 'error' => 'Invalid note_id']);
        }

        $stmt = $db->prepare('DELETE FROM notes WHERE note_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $noteId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows <= 0) {
            $stmt->close();
            respond(404, ['ok' => false, 'error' => 'Note not found']);
        }

        $stmt->close();
        respond(200, ['ok' => true]);
    }

    respond(400, ['ok' => false, 'error' => 'Unknown action']);
} catch (mysqli_sql_exception $e) {
    respond(500, ['ok' => false, 'error' => 'Database error', 'detail' => $e->getMessage()]);
} catch (Throwable $e) {
    respond(500, ['ok' => false, 'error' => 'Server error', 'detail' => $e->getMessage()]);
}

