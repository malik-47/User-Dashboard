<?php
session_start();
include "config.php";
if (!isset($_SESSION['username'])) { header("Location: login.php"); exit(); }
$username = $_SESSION['username'];
$user_id  = $_SESSION['user_id'] ?? 0;
$stmt = $conn->prepare("SELECT username, email, gender, profile_image FROM users WHERE id=?");
$stmt->bind_param("i", $user_id); $stmt->execute();
$user_details = $stmt->get_result()->fetch_assoc(); $stmt->close();
function avatarHtml($u, $name, $size='small'){
    $cls = $size==='large'?'avatar-large':'user-avatar';
    $p = $u['profile_image']??'';
    if($p && file_exists($p)) return '<div class="'.$cls.'"><img src="'.htmlspecialchars($p).'" alt="Profile"></div>';
    return '<div class="'.$cls.'">'.strtoupper(substr($name,0,1)).'</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tasks - IFFI360</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:#f8f9fc;min-height:100vh;color:#1e293b;}
/* Sidebar */
.sidebar{position:fixed;left:0;top:0;width:260px;height:100vh;background:linear-gradient(180deg,#1e293b,#0f172a);padding:30px 20px;z-index:100;overflow-y:auto;}
.sidebar-logo{color:#fff;font-size:22px;font-weight:700;margin-bottom:40px;display:flex;align-items:center;gap:12px;}
.sidebar-logo i{color:#6366f1;}
.sidebar-menu{list-style:none;}
.sidebar-menu li{margin-bottom:6px;}
.sidebar-menu a{display:flex;align-items:center;gap:14px;padding:12px 18px;color:#94a3b8;text-decoration:none;border-radius:12px;transition:.3s;font-weight:500;font-size:14px;}
.sidebar-menu a:hover,.sidebar-menu a.active{background:rgba(99,102,241,.15);color:#fff;}
.sidebar-menu a.active{border-left:3px solid #6366f1;}
.sidebar-menu i{width:18px;text-align:center;}
.sidebar-menu form{margin:0;}
.sidebar-menu button{background:none;border:none;display:flex;align-items:center;gap:14px;padding:12px 18px;color:#94a3b8;border-radius:12px;font-weight:500;width:100%;cursor:pointer;font-family:'Inter',sans-serif;font-size:14px;transition:.3s;}
.sidebar-menu button:hover{background:rgba(239,68,68,.15);color:#ef4444;}
.sidebar-divider{height:1px;background:rgba(255,255,255,.08);margin:16px 8px;}
.sidebar-label{color:#475569;font-size:11px;font-weight:600;letter-spacing:1px;text-transform:uppercase;padding:8px 18px;}
/* Main */
.main{margin-left:260px;padding:28px;}
/* Header */
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;background:#fff;padding:18px 28px;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,.06);}
.header-title h1{font-size:24px;font-weight:700;}
.header-title p{color:#64748b;font-size:13px;margin-top:2px;}
.header-right{display:flex;align-items:center;gap:16px;}
.notif-btn{position:relative;background:#f1f5f9;border:none;width:42px;height:42px;border-radius:12px;cursor:pointer;color:#64748b;font-size:16px;transition:.2s;}
.notif-btn:hover{background:#e2e8f0;color:#1e293b;}
.notif-badge{position:absolute;top:-4px;right:-4px;background:#ef4444;color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:9px;display:flex;align-items:center;justify-content:center;padding:0 4px;}
.user-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:16px;overflow:hidden;}
.user-avatar img{width:100%;height:100%;object-fit:cover;}
/* Stats bar */
.stats-bar{display:grid;grid-template-columns:repeat(5,1fr);gap:16px;margin-bottom:28px;}
.stat-pill{background:#fff;border-radius:14px;padding:18px 20px;box-shadow:0 1px 3px rgba(0,0,0,.05);display:flex;align-items:center;gap:14px;}
.stat-pill .icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.icon.blue{background:rgba(99,102,241,.1);color:#6366f1;}
.icon.green{background:rgba(16,185,129,.1);color:#10b981;}
.icon.orange{background:rgba(249,115,22,.1);color:#f97316;}
.icon.purple{background:rgba(139,92,246,.1);color:#8b5cf6;}
.icon.red{background:rgba(239,68,68,.1);color:#ef4444;}
.stat-pill .info h3{font-size:22px;font-weight:700;line-height:1;}
.stat-pill .info p{color:#64748b;font-size:12px;margin-top:2px;}
/* Toolbar */
.toolbar{display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;}
.search-wrap{flex:1;min-width:200px;position:relative;}
.search-wrap input{width:100%;padding:10px 16px 10px 40px;border:1px solid #e2e8f0;border-radius:10px;font-size:14px;background:#fff;outline:none;transition:.2s;}
.search-wrap input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1);}
.search-wrap i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;}
.filter-select{padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;background:#fff;color:#475569;cursor:pointer;outline:none;}
.filter-select:focus{border-color:#6366f1;}
.btn-primary{padding:10px 20px;background:#6366f1;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:.2s;white-space:nowrap;}
.btn-primary:hover{background:#4f46e5;}
/* Tasks Grid */
.tasks-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:18px;}
/* Task Card */
.task-card{background:#fff;border-radius:16px;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,.06);border-left:4px solid #e2e8f0;transition:.2s;position:relative;}
.task-card:hover{box-shadow:0 6px 24px rgba(0,0,0,.1);transform:translateY(-2px);}
.task-card.priority-urgent{border-left-color:#ef4444;}
.task-card.priority-high{border-left-color:#f97316;}
.task-card.priority-medium{border-left-color:#6366f1;}
.task-card.priority-low{border-left-color:#10b981;}
.task-card.status-completed{opacity:.7;}
.task-card-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;}
.task-title{font-size:15px;font-weight:600;color:#1e293b;flex:1;margin-right:10px;line-height:1.4;}
.task-title.done{text-decoration:line-through;color:#94a3b8;}
.task-card-badges{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;}
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;}
.badge-urgent{background:#fee2e2;color:#dc2626;}
.badge-high{background:#ffedd5;color:#ea580c;}
.badge-medium{background:#e0e7ff;color:#4338ca;}
.badge-low{background:#d1fae5;color:#059669;}
.badge-pending{background:#f1f5f9;color:#64748b;}
.badge-in_progress{background:#dbeafe;color:#1d4ed8;}
.badge-completed{background:#d1fae5;color:#065f46;}
.badge-cancelled{background:#f1f5f9;color:#94a3b8;}
.badge-category{background:#f5f3ff;color:#7c3aed;}
.task-desc{font-size:13px;color:#64748b;line-height:1.5;margin-bottom:12px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.task-meta{display:flex;align-items:center;justify-content:space-between;font-size:12px;color:#94a3b8;}
.task-due{display:flex;align-items:center;gap:4px;}
.task-due.overdue{color:#ef4444;}
.task-due.today{color:#f97316;}
.task-actions{display:flex;gap:6px;}
.task-btn{background:none;border:1px solid #e2e8f0;padding:5px 10px;border-radius:8px;font-size:12px;cursor:pointer;color:#64748b;transition:.2s;display:flex;align-items:center;gap:4px;}
.task-btn:hover{background:#f1f5f9;}
.task-btn.complete{color:#10b981;border-color:#a7f3d0;}
.task-btn.complete:hover{background:#d1fae5;}
.task-btn.danger{color:#ef4444;border-color:#fecaca;}
.task-btn.danger:hover{background:#fee2e2;}
.task-progress{margin-top:12px;}
.task-progress-bar{height:4px;background:#f1f5f9;border-radius:2px;overflow:hidden;}
.task-progress-fill{height:100%;background:linear-gradient(90deg,#6366f1,#8b5cf6);border-radius:2px;transition:width .5s;}
/* Empty state */
.empty-state{text-align:center;padding:60px 20px;color:#94a3b8;grid-column:1/-1;}
.empty-state i{font-size:56px;margin-bottom:16px;opacity:.4;}
.empty-state h3{font-size:18px;font-weight:600;margin-bottom:8px;}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:1000;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
.modal-overlay.active{display:flex;}
.modal{background:#fff;border-radius:20px;padding:32px;width:500px;max-width:95vw;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,.2);animation:slideUp .3s ease;}
@keyframes slideUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
.modal h2{font-size:20px;font-weight:700;margin-bottom:24px;display:flex;align-items:center;gap:10px;}
.modal h2 i{color:#6366f1;}
.form-group{margin-bottom:18px;}
.form-group label{display:block;font-size:13px;font-weight:600;color:#475569;margin-bottom:6px;}
.form-group input,.form-group textarea,.form-group select{width:100%;padding:11px 14px;border:1px solid #e2e8f0;border-radius:10px;font-size:14px;font-family:'Inter',sans-serif;outline:none;transition:.2s;background:#fff;}
.form-group input:focus,.form-group textarea:focus,.form-group select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1);}
.form-group textarea{resize:vertical;min-height:80px;}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.modal-actions{display:flex;gap:10px;margin-top:24px;}
.btn-cancel{flex:1;padding:12px;background:#f1f5f9;border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;color:#64748b;transition:.2s;}
.btn-cancel:hover{background:#e2e8f0;}
.btn-save{flex:2;padding:12px;background:#6366f1;border:none;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;color:#fff;transition:.2s;}
.btn-save:hover{background:#4f46e5;}
/* Notifications panel */
.notif-panel{display:none;position:fixed;top:80px;right:28px;width:360px;background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.15);z-index:500;max-height:500px;overflow:hidden;flex-direction:column;}
.notif-panel.open{display:flex;}
.notif-header{padding:18px 20px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;}
.notif-header h3{font-size:16px;font-weight:700;}
.notif-mark-all{font-size:12px;color:#6366f1;cursor:pointer;font-weight:600;background:none;border:none;}
.notif-list{overflow-y:auto;flex:1;}
.notif-item{padding:14px 20px;border-bottom:1px solid #f8fafc;display:flex;gap:12px;cursor:pointer;transition:.2s;}
.notif-item:hover{background:#f8fafc;}
.notif-item.unread{background:#faf5ff;}
.notif-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.notif-icon.success{background:#d1fae5;color:#059669;}
.notif-icon.warning{background:#fef3c7;color:#d97706;}
.notif-icon.info{background:#dbeafe;color:#1d4ed8;}
.notif-icon.danger{background:#fee2e2;color:#dc2626;}
.notif-content h4{font-size:13px;font-weight:600;margin-bottom:2px;}
.notif-content p{font-size:12px;color:#64748b;line-height:1.4;}
.notif-content small{font-size:11px;color:#94a3b8;margin-top:3px;display:block;}
.notif-unread-dot{width:8px;height:8px;background:#6366f1;border-radius:50%;flex-shrink:0;margin-top:5px;}
/* Toast */
.toast{position:fixed;bottom:24px;right:24px;background:#1e293b;color:#fff;padding:14px 20px;border-radius:12px;font-size:14px;font-weight:500;z-index:9999;display:flex;align-items:center;gap:10px;box-shadow:0 8px 30px rgba(0,0,0,.2);opacity:0;transform:translateY(10px);transition:.3s;max-width:320px;}
.toast.show{opacity:1;transform:translateY(0);}
.toast.success{background:#059669;}
.toast.error{background:#dc2626;}
/* Loading */
.loading{display:flex;align-items:center;justify-content:center;padding:40px;color:#94a3b8;gap:10px;grid-column:1/-1;}
.spin{animation:spin 1s linear infinite;}
@keyframes spin{to{transform:rotate(360deg);}}
@media(max-width:1024px){.sidebar{width:72px;padding:20px 10px;}.sidebar-logo span,.sidebar-menu a span,.sidebar-label{display:none;}.sidebar-menu a{justify-content:center;padding:14px;}.main{margin-left:72px;}.stats-bar{grid-template-columns:repeat(3,1fr);}}
@media(max-width:768px){.sidebar{display:none;}.main{margin-left:0;padding:16px;}.stats-bar{grid-template-columns:repeat(2,1fr);}.tasks-grid{grid-template-columns:1fr;}.toolbar{flex-direction:column;align-items:stretch;}}
</style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar">
    <div class="sidebar-logo"><i class="fas fa-shapes"></i><span>IFFI360</span></div>
    <ul class="sidebar-menu">
        <div class="sidebar-label">Menu</div>
        <li><a href="dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
        <li><a href="tasks.php" class="active"><i class="fas fa-tasks"></i><span>Tasks</span></a></li>
        <div class="sidebar-divider"></div>
        <div class="sidebar-label">Account</div>
        <li><a href="dashboard.php?section=profile"><i class="fas fa-user"></i><span>Profile</span></a></li>
        <li><a href="dashboard.php?section=settings"><i class="fas fa-cog"></i><span>Settings</span></a></li>
        <div class="sidebar-divider"></div>
        <li>
            <form method="POST" action="dashboard.php">
                <button type="submit" name="logout"><i class="fas fa-sign-out-alt"></i><span>Logout</span></button>
            </form>
        </li>
    </ul>
</nav>

<!-- Main -->
<main class="main">
    <div class="header">
        <div class="header-title">
            <h1><i class="fas fa-tasks" style="color:#6366f1;margin-right:8px;"></i>My Tasks</h1>
            <p id="taskSubtitle">Loading your tasks...</p>
        </div>
        <div class="header-right">
            <button class="notif-btn" onclick="toggleNotif()" id="notifBtn">
                <i class="fas fa-bell"></i>
                <span class="notif-badge" id="notifCount" style="display:none;">0</span>
            </button>
            <?php echo avatarHtml($user_details, $username, 'small'); ?>
        </div>
    </div>

    <!-- Stats Bar -->
    <div class="stats-bar">
        <div class="stat-pill"><div class="icon blue"><i class="fas fa-list"></i></div><div class="info"><h3 id="s-total">-</h3><p>Total</p></div></div>
        <div class="stat-pill"><div class="icon orange"><i class="fas fa-spinner"></i></div><div class="info"><h3 id="s-progress">-</h3><p>In Progress</p></div></div>
        <div class="stat-pill"><div class="icon purple"><i class="fas fa-hourglass"></i></div><div class="info"><h3 id="s-pending">-</h3><p>Pending</p></div></div>
        <div class="stat-pill"><div class="icon green"><i class="fas fa-check-circle"></i></div><div class="info"><h3 id="s-completed">-</h3><p>Completed</p></div></div>
        <div class="stat-pill"><div class="icon red"><i class="fas fa-exclamation-circle"></i></div><div class="info"><h3 id="s-overdue">-</h3><p>Overdue</p></div></div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <div class="search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search tasks..." oninput="loadTasks()">
        </div>
        <select class="filter-select" id="statusFilter" onchange="loadTasks()">
            <option value="all">All Status</option>
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <select class="filter-select" id="priorityFilter" onchange="loadTasks()">
            <option value="all">All Priority</option>
            <option value="urgent">Urgent</option>
            <option value="high">High</option>
            <option value="medium">Medium</option>
            <option value="low">Low</option>
        </select>
        <button class="btn-primary" onclick="openModal()"><i class="fas fa-plus"></i> New Task</button>
    </div>

    <!-- Tasks Grid -->
    <div class="tasks-grid" id="tasksGrid">
        <div class="loading"><i class="fas fa-spinner fa-spin spin"></i> Loading tasks...</div>
    </div>
</main>

<!-- Notifications Panel -->
<div class="notif-panel" id="notifPanel">
    <div class="notif-header">
        <h3>Notifications</h3>
        <button class="notif-mark-all" onclick="markAllRead()">Mark all read</button>
    </div>
    <div class="notif-list" id="notifList"></div>
</div>

<!-- Task Modal -->
<div class="modal-overlay" id="taskModal">
    <div class="modal">
        <h2><i class="fas fa-tasks"></i><span id="modalTitle">New Task</span></h2>
        <input type="hidden" id="editTaskId">
        <div class="form-group">
            <label>Task Title *</label>
            <input type="text" id="taskTitle" placeholder="What needs to be done?">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea id="taskDesc" placeholder="Add more details..."></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Priority</label>
                <select id="taskPriority">
                    <option value="low">🟢 Low</option>
                    <option value="medium" selected>🔵 Medium</option>
                    <option value="high">🟠 High</option>
                    <option value="urgent">🔴 Urgent</option>
                </select>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select id="taskCategory">
                    <option>General</option>
                    <option>Development</option>
                    <option>Design</option>
                    <option>Marketing</option>
                    <option>Research</option>
                    <option>DevOps</option>
                    <option>Security</option>
                    <option>Personal</option>
                    <option>Meeting</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Due Date</label>
                <input type="date" id="taskDueDate">
            </div>
            <div class="form-group">
                <label>Due Time</label>
                <input type="time" id="taskDueTime">
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-save" onclick="saveTask()"><i class="fas fa-save"></i> Save Task</button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
let pollInterval;

// ── Load tasks ───────────────────────────────────────────────
async function loadTasks() {
    const status   = document.getElementById('statusFilter').value;
    const priority = document.getElementById('priorityFilter').value;
    const search   = document.getElementById('searchInput').value;
    const grid     = document.getElementById('tasksGrid');
    try {
        const r = await fetch(`api.php?action=tasks&status=${status}&priority=${priority}&search=${encodeURIComponent(search)}`);
        const tasks = await r.json();
        document.getElementById('taskSubtitle').textContent = `${tasks.length} task${tasks.length!==1?'s':''} found`;
        if (tasks.length === 0) {
            grid.innerHTML = `<div class="empty-state"><i class="fas fa-clipboard-list"></i><h3>No tasks found</h3><p>Create your first task to get started!</p></div>`;
            return;
        }
        grid.innerHTML = tasks.map(taskCard).join('');
    } catch(e) { grid.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Error loading tasks</h3></div>'; }
}

function taskCard(t) {
    const overdue = t.due_date && t.due_date < today() && !['completed','cancelled'].includes(t.status);
    const isToday = t.due_date === today() && !['completed','cancelled'].includes(t.status);
    const dueLabel = t.due_date ? (overdue ? `<span class="task-due overdue"><i class="fas fa-exclamation-circle"></i> Overdue · ${fmtDate(t.due_date)}</span>` : isToday ? `<span class="task-due today"><i class="fas fa-clock"></i> Due Today</span>` : `<span class="task-due"><i class="fas fa-calendar"></i> ${fmtDate(t.due_date)}</span>`) : '<span></span>';
    const done = t.status === 'completed';
    return `
    <div class="task-card priority-${t.priority} status-${t.status}" id="task-${t.id}">
        <div class="task-card-top">
            <div class="task-title ${done?'done':''}">${esc(t.title)}</div>
        </div>
        <div class="task-card-badges">
            <span class="badge badge-${t.priority}">${t.priority}</span>
            <span class="badge badge-${t.status}">${t.status.replace('_',' ')}</span>
            <span class="badge badge-category">${esc(t.category||'General')}</span>
        </div>
        ${t.description?`<div class="task-desc">${esc(t.description)}</div>`:''}
        <div class="task-meta">
            ${dueLabel}
            <div class="task-actions">
                ${!done ? `<button class="task-btn complete" onclick="setStatus(${t.id},'completed')"><i class="fas fa-check"></i></button>` : `<button class="task-btn" onclick="setStatus(${t.id},'pending')" title="Reopen"><i class="fas fa-undo"></i></button>`}
                ${t.status==='pending'?`<button class="task-btn" onclick="setStatus(${t.id},'in_progress')" title="Start"><i class="fas fa-play"></i></button>`:''}
                <button class="task-btn" onclick="editTask(${t.id},'${esc(t.title)}','${esc(t.description||'')}','${t.priority}','${t.category||'General'}','${t.due_date||''}','${t.due_time||''}')"><i class="fas fa-edit"></i></button>
                <button class="task-btn danger" onclick="deleteTask(${t.id})"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>`;
}

// ── Stats ────────────────────────────────────────────────────
async function loadStats() {
    const r = await fetch('api.php?action=stats');
    const s = await r.json();
    document.getElementById('s-total').textContent     = s.total;
    document.getElementById('s-progress').textContent  = s.in_progress;
    document.getElementById('s-pending').textContent   = s.pending;
    document.getElementById('s-completed').textContent = s.completed;
    document.getElementById('s-overdue').textContent   = s.overdue;
    const badge = document.getElementById('notifCount');
    if (s.unread_notifs > 0) { badge.textContent = s.unread_notifs; badge.style.display='flex'; }
    else badge.style.display = 'none';
}

// ── Notifications ────────────────────────────────────────────
async function loadNotifs() {
    const r = await fetch('api.php?action=notifications');
    const d = await r.json();
    const badge = document.getElementById('notifCount');
    if (d.unread_count > 0) { badge.textContent = d.unread_count; badge.style.display='flex'; }
    else badge.style.display = 'none';
    document.getElementById('notifList').innerHTML = d.notifications.length === 0
        ? '<div style="padding:30px;text-align:center;color:#94a3b8;">No notifications</div>'
        : d.notifications.map(n => `
        <div class="notif-item ${n.is_read?'':'unread'}" onclick="markRead(${n.id})">
            <div class="notif-icon ${n.type}"><i class="${n.icon}"></i></div>
            <div class="notif-content">
                <h4>${esc(n.title)}</h4>
                <p>${esc(n.message)}</p>
                <small>${timeAgo(n.created_at)}</small>
            </div>
            ${n.is_read?'':'<div class="notif-unread-dot"></div>'}
        </div>`).join('');
}

function toggleNotif() {
    const p = document.getElementById('notifPanel');
    p.classList.toggle('open');
    if (p.classList.contains('open')) loadNotifs();
}

async function markRead(id) {
    await fetch('api.php?action=mark_read', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
    loadNotifs(); loadStats();
}
async function markAllRead() {
    await fetch('api.php?action=mark_read', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:0})});
    loadNotifs(); loadStats();
}

// ── CRUD ─────────────────────────────────────────────────────
function openModal() {
    document.getElementById('modalTitle').textContent = 'New Task';
    document.getElementById('editTaskId').value = '';
    document.getElementById('taskTitle').value = '';
    document.getElementById('taskDesc').value = '';
    document.getElementById('taskPriority').value = 'medium';
    document.getElementById('taskCategory').value = 'General';
    document.getElementById('taskDueDate').value = '';
    document.getElementById('taskDueTime').value = '';
    document.getElementById('taskModal').classList.add('active');
    document.getElementById('taskTitle').focus();
}

function editTask(id, title, desc, priority, category, due_date, due_time) {
    document.getElementById('modalTitle').textContent = 'Edit Task';
    document.getElementById('editTaskId').value = id;
    document.getElementById('taskTitle').value = title;
    document.getElementById('taskDesc').value = desc;
    document.getElementById('taskPriority').value = priority;
    document.getElementById('taskCategory').value = category;
    document.getElementById('taskDueDate').value = due_date;
    document.getElementById('taskDueTime').value = due_time;
    document.getElementById('taskModal').classList.add('active');
}

function closeModal() { document.getElementById('taskModal').classList.remove('active'); }

async function saveTask() {
    const id    = document.getElementById('editTaskId').value;
    const title = document.getElementById('taskTitle').value.trim();
    if (!title) { showToast('Task title is required', 'error'); return; }
    const body = {
        id: id ? parseInt(id) : null,
        title, description: document.getElementById('taskDesc').value,
        priority: document.getElementById('taskPriority').value,
        category: document.getElementById('taskCategory').value,
        due_date: document.getElementById('taskDueDate').value || null,
        due_time: document.getElementById('taskDueTime').value || null
    };
    const action = id ? 'update_task' : 'create_task';
    const r = await fetch(`api.php?action=${action}`, {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
    const d = await r.json();
    if (d.success || d.id) {
        closeModal(); loadTasks(); loadStats();
        showToast(id ? 'Task updated!' : 'Task created!', 'success');
    } else showToast(d.error || 'Failed to save', 'error');
}

async function setStatus(id, status) {
    const r = await fetch('api.php?action=update_status', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id,status})});
    const d = await r.json();
    if (d.success) { loadTasks(); loadStats(); showToast(status==='completed'?'Task completed! 🎉':'Status updated'); }
}

async function deleteTask(id) {
    if (!confirm('Delete this task?')) return;
    const r = await fetch('api.php?action=delete_task', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
    const d = await r.json();
    if (d.success) { loadTasks(); loadStats(); showToast('Task deleted', 'error'); }
}

// ── Helpers ──────────────────────────────────────────────────
function today() { return new Date().toISOString().split('T')[0]; }
function fmtDate(d) { return new Date(d+'T00:00').toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'}); }
function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
function timeAgo(ts) {
    const diff = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff/60) + 'm ago';
    if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
    return Math.floor(diff/86400) + 'd ago';
}
function showToast(msg, type='') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast show' + (type?' '+type:'');
    setTimeout(() => t.className='toast', 3000);
}

// Close modal on overlay click
document.getElementById('taskModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeModal(); });
// Close notif panel on outside click
document.addEventListener('click', e => {
    if (!e.target.closest('#notifPanel') && !e.target.closest('#notifBtn'))
        document.getElementById('notifPanel').classList.remove('open');
});
// Keyboard shortcut: N = new task
document.addEventListener('keydown', e => { if (e.key==='n'&&!e.target.matches('input,textarea,select')) openModal(); });

// ── Init & polling ───────────────────────────────────────────
loadTasks();
loadStats();
// Real-time polling every 30 seconds
setInterval(() => { loadStats(); if(document.getElementById('notifPanel').classList.contains('open')) loadNotifs(); }, 30000);
</script>
</body>
</html>
