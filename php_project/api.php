<?php
session_start();
include "config.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit();
}
$user_id = (int)$_SESSION['user_id'];
$action  = $_GET['action'] ?? '';

// ── Helper: log activity ─────────────────────────────────────
function logActivity($conn, $user_id, $action, $desc, $icon = 'fas fa-circle', $color = 'blue') {
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, description, icon, color) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $user_id, $action, $desc, $icon, $color);
    $stmt->execute(); $stmt->close();
}

// ── Helper: push notification ────────────────────────────────
function pushNotif($conn, $user_id, $title, $msg, $type = 'info', $icon = 'fas fa-bell') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id,title,message,type,icon) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $user_id, $title, $msg, $type, $icon);
    $stmt->execute(); $stmt->close();
}

switch ($action) {

    // ── Dashboard stats ──────────────────────────────────────
    case 'stats':
        $stats = [];
        $r = $conn->query("SELECT COUNT(*) c FROM tasks WHERE user_id=$user_id"); $stats['total']     = $r->fetch_row()[0];
        $r = $conn->query("SELECT COUNT(*) c FROM tasks WHERE user_id=$user_id AND status='completed'"); $stats['completed']  = $r->fetch_row()[0];
        $r = $conn->query("SELECT COUNT(*) c FROM tasks WHERE user_id=$user_id AND status='in_progress'"); $stats['in_progress']= $r->fetch_row()[0];
        $r = $conn->query("SELECT COUNT(*) c FROM tasks WHERE user_id=$user_id AND status='pending'"); $stats['pending']    = $r->fetch_row()[0];
        $r = $conn->query("SELECT COUNT(*) c FROM tasks WHERE user_id=$user_id AND due_date < CURDATE() AND status NOT IN ('completed','cancelled')"); $stats['overdue'] = $r->fetch_row()[0];
        $r = $conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$user_id AND is_read=0"); $stats['unread_notifs'] = $r->fetch_row()[0];
        $stats['completion_pct'] = $stats['total'] > 0 ? round(($stats['completed']/$stats['total'])*100) : 0;
        echo json_encode($stats);
        break;

    // ── Tasks list ───────────────────────────────────────────
    case 'tasks':
        $status   = $_GET['status']   ?? 'all';
        $priority = $_GET['priority'] ?? 'all';
        $search   = $_GET['search']   ?? '';
        $where    = ["user_id=$user_id"];
        $params   = []; $types = '';
        if ($status   !== 'all') { $where[] = "status=?";   $params[] = $status;   $types .= 's'; }
        if ($priority !== 'all') { $where[] = "priority=?"; $params[] = $priority; $types .= 's'; }
        if ($search !== '') { $where[] = "title LIKE ?"; $params[] = "%$search%"; $types .= 's'; }
        $sql = "SELECT * FROM tasks WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(status,'in_progress','pending','completed','cancelled'), FIELD(priority,'urgent','high','medium','low'), due_date ASC";
        $stmt = $conn->prepare($sql);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($rows);
        break;

    // ── Create task ──────────────────────────────────────────
    case 'create_task':
        $data = json_decode(file_get_contents('php://input'), true);
        $title    = trim($data['title'] ?? '');
        $desc     = trim($data['description'] ?? '');
        $priority = $data['priority'] ?? 'medium';
        $category = trim($data['category'] ?? 'General');
        $due_date = $data['due_date'] ?? null;
        $due_time = $data['due_time'] ?? null;
        if (empty($title)) { echo json_encode(['error'=>'Title required']); break; }
        $stmt = $conn->prepare("INSERT INTO tasks (user_id,title,description,priority,category,due_date,due_time) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("issssss", $user_id, $title, $desc, $priority, $category, $due_date, $due_time);
        if ($stmt->execute()) {
            $task_id = $conn->insert_id;
            logActivity($conn, $user_id, 'task_created', "Created task: $title", 'fas fa-plus-circle', 'blue');
            if ($due_date && strtotime($due_date) <= strtotime('+2 days')) {
                pushNotif($conn, $user_id, 'Task Due Soon', "\"$title\" is due on $due_date", 'warning', 'fas fa-clock');
            }
            echo json_encode(['success'=>true, 'id'=>$task_id]);
        } else { echo json_encode(['error'=>$conn->error]); }
        $stmt->close();
        break;

    // ── Update task status ───────────────────────────────────
    case 'update_status':
        $data    = json_decode(file_get_contents('php://input'), true);
        $task_id = (int)($data['id'] ?? 0);
        $status  = $data['status'] ?? '';
        $allowed = ['pending','in_progress','completed','cancelled'];
        if (!in_array($status, $allowed)) { echo json_encode(['error'=>'Invalid status']); break; }
        $completed_at = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $stmt = $conn->prepare("UPDATE tasks SET status=?, completed_at=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssii", $status, $completed_at, $task_id, $user_id);
        $stmt->execute();
        // Get task title for log
        $r = $conn->query("SELECT title FROM tasks WHERE id=$task_id"); $task = $r->fetch_assoc();
        if ($status === 'completed') {
            logActivity($conn, $user_id, 'task_completed', "Completed: {$task['title']}", 'fas fa-check-circle', 'green');
            pushNotif($conn, $user_id, 'Task Completed!', "\"{$task['title']}\" marked as done. Great work!", 'success', 'fas fa-check-circle');
        } else {
            logActivity($conn, $user_id, 'task_updated', "Status → $status: {$task['title']}", 'fas fa-edit', 'orange');
        }
        echo json_encode(['success'=>true]);
        $stmt->close();
        break;

    // ── Update full task ─────────────────────────────────────
    case 'update_task':
        $data     = json_decode(file_get_contents('php://input'), true);
        $task_id  = (int)($data['id'] ?? 0);
        $title    = trim($data['title'] ?? '');
        $desc     = trim($data['description'] ?? '');
        $priority = $data['priority'] ?? 'medium';
        $category = trim($data['category'] ?? 'General');
        $due_date = $data['due_date'] ?? null;
        $due_time = $data['due_time'] ?? null;
        if (empty($title)) { echo json_encode(['error'=>'Title required']); break; }
        $stmt = $conn->prepare("UPDATE tasks SET title=?,description=?,priority=?,category=?,due_date=?,due_time=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssssii", $title, $desc, $priority, $category, $due_date, $due_time, $task_id, $user_id);
        $stmt->execute();
        logActivity($conn, $user_id, 'task_updated', "Edited task: $title", 'fas fa-edit', 'orange');
        echo json_encode(['success'=>true]);
        $stmt->close();
        break;

    // ── Delete task ──────────────────────────────────────────
    case 'delete_task':
        $data    = json_decode(file_get_contents('php://input'), true);
        $task_id = (int)($data['id'] ?? 0);
        $r = $conn->query("SELECT title FROM tasks WHERE id=$task_id AND user_id=$user_id");
        $task = $r->fetch_assoc();
        $stmt = $conn->prepare("DELETE FROM tasks WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $task_id, $user_id);
        $stmt->execute();
        if ($task) logActivity($conn, $user_id, 'task_deleted', "Deleted task: {$task['title']}", 'fas fa-trash', 'red');
        echo json_encode(['success'=>true]);
        $stmt->close();
        break;

    // ── Notifications ────────────────────────────────────────
    case 'notifications':
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $unread = array_filter($rows, fn($r) => !$r['is_read']);
        echo json_encode(['notifications'=>$rows, 'unread_count'=>count($unread)]);
        $stmt->close();
        break;

    // ── Mark notification read ───────────────────────────────
    case 'mark_read':
        $data = json_decode(file_get_contents('php://input'), true);
        $nid  = (int)($data['id'] ?? 0);
        if ($nid === 0) {
            $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$user_id");
        } else {
            $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
            $stmt->bind_param("ii", $nid, $user_id); $stmt->execute(); $stmt->close();
        }
        echo json_encode(['success'=>true]);
        break;

    // ── Activity feed ────────────────────────────────────────
    case 'activity':
        $stmt = $conn->prepare("SELECT * FROM activity_log WHERE user_id=? ORDER BY created_at DESC LIMIT 15");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($rows);
        $stmt->close();
        break;

    // ── Tasks due today ──────────────────────────────────────
    case 'due_today':
        $stmt = $conn->prepare("SELECT * FROM tasks WHERE user_id=? AND due_date=CURDATE() AND status NOT IN ('completed','cancelled') ORDER BY priority DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode($rows);
        $stmt->close();
        break;

    default:
        echo json_encode(['error'=>'Unknown action']);
}
