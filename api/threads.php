<?php
// api/threads.php
require_once 'config.php';
session_name('forum_sess');
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

$action = $_GET['action'] ?? 'list';
$body   = getBody();
$db     = getDB();

switch ($action) {

    case 'list':
        $category = $_GET['category'] ?? '';
        $search   = $_GET['search'] ?? '';
        $sort     = $_GET['sort'] ?? 'newest';

        $where  = [];
        $params = [];
        $types  = '';

        if ($category && $category !== 'All') {
            $where[]  = 't.category = ?';
            $params[] = $category;
            $types   .= 's';
        }
        if ($search) {
            $like     = "%$search%";
            $where[]  = '(t.title LIKE ? OR t.content LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $types   .= 'ss';
        }

        $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $orderSQL = match($sort) {
            'popular' => 't.upvotes DESC',
            'views'   => 't.views DESC',
            default   => 't.created_at DESC'
        };

        $sql = "SELECT t.id, t.title, t.content, t.category, t.upvotes, t.views, t.created_at,
                       u.username, u.avatar_letter,
                       (SELECT COUNT(*) FROM replies r WHERE r.thread_id = t.id) AS reply_count
                FROM threads t
                JOIN users u ON t.user_id = u.id
                $whereSQL
                ORDER BY $orderSQL
                LIMIT 50";

        $stmt = $db->prepare($sql);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $threads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        sendJSON(['threads' => $threads]);
        break;

    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) sendJSON(['error' => 'Thread ID required'], 400);

        // Increment views
        $db->query("UPDATE threads SET views = views + 1 WHERE id = $id");

        $stmt = $db->prepare("SELECT t.*, u.username, u.avatar_letter, u.bio,
                              (SELECT COUNT(*) FROM replies r WHERE r.thread_id = t.id) AS reply_count
                              FROM threads t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $thread = $stmt->get_result()->fetch_assoc();
        if (!$thread) sendJSON(['error' => 'Thread not found'], 404);

        // Check if current user has upvoted
        $thread['user_upvoted'] = false;
        if (!empty($_SESSION['user_id'])) {
            $uid  = $_SESSION['user_id'];
            $chk  = $db->prepare("SELECT 1 FROM thread_upvotes WHERE user_id = ? AND thread_id = ?");
            $chk->bind_param('ii', $uid, $id);
            $chk->execute();
            $thread['user_upvoted'] = (bool)$chk->get_result()->fetch_assoc();
        }

        sendJSON(['thread' => $thread]);
        break;

    case 'create':
        if (empty($_SESSION['user_id'])) sendJSON(['error' => 'Login required'], 401);
        $title    = trim($body['title'] ?? '');
        $content  = trim($body['content'] ?? '');
        $category = trim($body['category'] ?? 'General');
        $uid      = $_SESSION['user_id'];

        if (!$title || !$content) sendJSON(['error' => 'Title and content required'], 400);

        $stmt = $db->prepare("INSERT INTO threads (user_id, title, content, category) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('isss', $uid, $title, $content, $category);
        $stmt->execute();
        sendJSON(['success' => true, 'thread_id' => $stmt->insert_id]);
        break;

    case 'upvote':
        if (empty($_SESSION['user_id'])) sendJSON(['error' => 'Login required'], 401);
        $tid = (int)($body['thread_id'] ?? 0);
        $uid = $_SESSION['user_id'];

        // Toggle
        $chk = $db->prepare("SELECT 1 FROM thread_upvotes WHERE user_id = ? AND thread_id = ?");
        $chk->bind_param('ii', $uid, $tid);
        $chk->execute();
        $exists = $chk->get_result()->fetch_assoc();

        if ($exists) {
            $db->prepare("DELETE FROM thread_upvotes WHERE user_id = ? AND thread_id = ?")->bind_param('ii', $uid, $tid) && true;
            $db->query("UPDATE threads SET upvotes = GREATEST(0, upvotes - 1) WHERE id = $tid");
            $upvoted = false;
        } else {
            $db->prepare("INSERT IGNORE INTO thread_upvotes (user_id, thread_id) VALUES (?, ?)")->bind_param('ii', $uid, $tid) && true;
            $db->query("UPDATE threads SET upvotes = upvotes + 1 WHERE id = $tid");
            $upvoted = true;
        }

        // Execute the prepared statements
        $del = $db->prepare($exists ? "DELETE FROM thread_upvotes WHERE user_id = ? AND thread_id = ?" : "INSERT IGNORE INTO thread_upvotes (user_id, thread_id) VALUES (?, ?)");
        $del->bind_param('ii', $uid, $tid);
        $del->execute();

        $row = $db->query("SELECT upvotes FROM threads WHERE id = $tid")->fetch_assoc();
        sendJSON(['success' => true, 'upvotes' => $row['upvotes'], 'upvoted' => $upvoted]);
        break;

    default:
        sendJSON(['error' => 'Unknown action'], 400);
}
