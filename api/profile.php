<?php
// api/profile.php
require_once 'config.php';
session_name('forum_sess');
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

$action = $_GET['action'] ?? 'get';
$body   = getBody();
$db     = getDB();

switch ($action) {

    case 'get':
        $uid = (int)($_GET['user_id'] ?? $_SESSION['user_id'] ?? 0);
        if (!$uid) sendJSON(['error' => 'User ID required'], 400);

        $stmt = $db->prepare("SELECT id, username, email, avatar_letter, bio, created_at FROM users WHERE id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if (!$user) sendJSON(['error' => 'User not found'], 404);

        // Stats
        $tcount = $db->query("SELECT COUNT(*) AS c FROM threads WHERE user_id = $uid")->fetch_assoc()['c'];
        $rcount = $db->query("SELECT COUNT(*) AS c FROM replies WHERE user_id = $uid")->fetch_assoc()['c'];
        $tvotes = $db->query("SELECT COALESCE(SUM(upvotes), 0) AS c FROM threads WHERE user_id = $uid")->fetch_assoc()['c'];

        // Recent threads
        $ts = $db->prepare("SELECT t.id, t.title, t.category, t.upvotes, t.created_at,
                            (SELECT COUNT(*) FROM replies r WHERE r.thread_id = t.id) AS reply_count
                            FROM threads t WHERE t.user_id = ? ORDER BY t.created_at DESC LIMIT 5");
        $ts->bind_param('i', $uid);
        $ts->execute();
        $threads = $ts->get_result()->fetch_all(MYSQLI_ASSOC);

        sendJSON([
            'user'    => $user,
            'stats'   => ['threads' => $tcount, 'replies' => $rcount, 'upvotes' => $tvotes],
            'threads' => $threads
        ]);
        break;

    case 'update':
        if (empty($_SESSION['user_id'])) sendJSON(['error' => 'Login required'], 401);
        $uid = $_SESSION['user_id'];
        $bio = trim($body['bio'] ?? '');

        $stmt = $db->prepare("UPDATE users SET bio = ? WHERE id = ?");
        $stmt->bind_param('si', $bio, $uid);
        $stmt->execute();
        sendJSON(['success' => true]);
        break;

    default:
        sendJSON(['error' => 'Unknown action'], 400);
}
