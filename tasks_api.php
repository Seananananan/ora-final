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

function ui_priority_to_db(string $priority): ?string
{
    $p = strtolower(trim($priority));
    return match ($p) {
        'low' => 'low',
        'medium' => 'medium',
        'high' => 'high',
        default => null,
    };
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

try {
    if ($action === 'list') {
        $stmt = $db->prepare(
            'SELECT t.task_id, t.title, t.description, t.status, t.priority, DATE_FORMAT(t.deadline, "%Y-%m-%d") AS deadline_date
             FROM tasks t
             WHERE user_id = ?
             AND NOT EXISTS (
               SELECT 1
               FROM archive a
               WHERE a.task_id = t.task_id
             )
             ORDER BY date_created DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $tasks = [];
        while ($row = $result->fetch_assoc()) {
            $tasks[] = [
                'id' => (int) $row['task_id'],
                'title' => (string) $row['title'],
                'description' => (string) ($row['description'] ?? ''),
                'priority' => match ((string) $row['priority']) {
                    'low' => 'Low',
                    'medium' => 'Medium',
                    'high' => 'High',
                    default => 'Low',
                },
                'status' => ((string) $row['status'] === 'completed') ? 'Completed' : 'Pending',
                'date' => $row['deadline_date'] !== null ? (string) $row['deadline_date'] : null,
            ];
        }

        $stmt->close();
        respond(200, ['ok' => true, 'tasks' => $tasks]);
    }

    if ($action === 'create') {
        $title = trim(require_post_param('title'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priorityUi = trim(require_post_param('priority'));
        $date = trim(require_post_param('date')); // YYYY-MM-DD

        if ($title === '' || $date === '') {
            respond(400, ['ok' => false, 'error' => 'Title and date are required']);
        }

        $priorityDb = ui_priority_to_db($priorityUi);
        if ($priorityDb === null) {
            respond(400, ['ok' => false, 'error' => 'Invalid priority']);
        }

        // Store as midnight local time (good enough for date-only UI).
        $deadline = $date . ' 00:00:00';

        $stmt = $db->prepare(
            'INSERT INTO tasks (user_id, title, description, status, priority, deadline)
             VALUES (?, ?, ?, "pending", ?, ?)'
        );
        $stmt->bind_param('issss', $userId, $title, $description, $priorityDb, $deadline);
        $stmt->execute();
        $taskId = (int) $stmt->insert_id;
        $stmt->close();

        $log = $db->prepare(
            'INSERT INTO activity_logs (user_id, task_id, action)
             VALUES (?, ?, ?)'
        );
        $actionText = 'created';
        $log->bind_param('iis', $userId, $taskId, $actionText);
        $log->execute();
        $log->close();

        respond(201, ['ok' => true, 'task_id' => $taskId]);
    }

    if ($action === 'update') {
        $taskId = (int) require_post_param('task_id');
        $title = trim(require_post_param('title'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priorityUi = trim(require_post_param('priority'));
        $date = trim(require_post_param('date')); // YYYY-MM-DD

        if ($taskId <= 0 || $title === '' || $date === '') {
            respond(400, ['ok' => false, 'error' => 'Invalid payload']);
        }

        $priorityDb = ui_priority_to_db($priorityUi);
        if ($priorityDb === null) {
            respond(400, ['ok' => false, 'error' => 'Invalid priority']);
        }

        $deadline = $date . ' 00:00:00';

        $stmt = $db->prepare(
            'UPDATE tasks
             SET title = ?, description = ?, priority = ?, deadline = ?
             WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ssssii', $title, $description, $priorityDb, $deadline, $taskId, $userId);
        $stmt->execute();

        if ($stmt->affected_rows <= 0) {
            $stmt->close();
            respond(404, ['ok' => false, 'error' => 'Task not found']);
        }
        $stmt->close();

        $log = $db->prepare(
            'INSERT INTO activity_logs (user_id, task_id, action)
             VALUES (?, ?, ?)'
        );
        $actionText = 'updated';
        $log->bind_param('iis', $userId, $taskId, $actionText);
        $log->execute();
        $log->close();

        respond(200, ['ok' => true]);
    }

    if ($action === 'complete') {
        $taskId = (int) require_post_param('task_id');
        if ($taskId <= 0) {
            respond(400, ['ok' => false, 'error' => 'Invalid task_id']);
        }

        $stmt = $db->prepare(
            'UPDATE tasks
             SET status = "completed"
             WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $taskId, $userId);
        $stmt->execute();
        if ($stmt->affected_rows <= 0) {
            $stmt->close();
            respond(404, ['ok' => false, 'error' => 'Task not found']);
        }
        $stmt->close();

        $log = $db->prepare(
            'INSERT INTO activity_logs (user_id, task_id, action)
             VALUES (?, ?, ?)'
        );
        $actionText = 'completed';
        $log->bind_param('iis', $userId, $taskId, $actionText);
        $log->execute();
        $log->close();

        respond(200, ['ok' => true]);
    }

    if ($action === 'delete') {
        $taskId = (int) require_post_param('task_id');
        if ($taskId <= 0) {
            respond(400, ['ok' => false, 'error' => 'Invalid task_id']);
        }

        $db->begin_transaction();

        try {
            // 1) Mark as archived (store a marker row).
            $archiveInsert = $db->prepare(
                'INSERT INTO archive (task_id)
                 SELECT t.task_id
                 FROM tasks t
                 WHERE t.task_id = ? AND t.user_id = ?
                 ON DUPLICATE KEY UPDATE task_id = VALUES(task_id)'
            );
            $archiveInsert->bind_param('ii', $taskId, $userId);
            $archiveInsert->execute();
            $affected = $archiveInsert->affected_rows;
            $archiveInsert->close();

            // If the task doesn't belong to this user, the SELECT inserted 0 rows.
            if ($affected <= 0) {
                $db->rollback();
                respond(404, ['ok' => false, 'error' => 'Task not found']);
            }

            $log = $db->prepare(
                'INSERT INTO activity_logs (user_id, task_id, action)
                 VALUES (?, ?, ?)'
            );
            $actionText = 'archived';
            $log->bind_param('iis', $userId, $taskId, $actionText);
            $log->execute();
            $log->close();

            $db->commit();
            respond(200, ['ok' => true, 'archived' => true]);
        } catch (Throwable $inner) {
            $db->rollback();
            throw $inner;
        }
    }

    respond(400, ['ok' => false, 'error' => 'Unknown action']);
} catch (mysqli_sql_exception $e) {
    respond(500, ['ok' => false, 'error' => 'Database error', 'detail' => $e->getMessage()]);
} catch (Throwable $e) {
    respond(500, ['ok' => false, 'error' => 'Server error', 'detail' => $e->getMessage()]);
}

