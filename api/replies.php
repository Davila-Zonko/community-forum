<?php
// api/replies.php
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
        $tid = (int)($_GET['thread_id'] ?? 0);
        if (!$tid) sendJSON(['error' => 'Thread ID required'], 400);

        $uid = $_SESSION['user_id'] ?? 0;

        $stmt = $db->prepare("SELECT r.id, r.content, r.upvotes, r.created_at,
                              u.username, u.avatar_letter
                              FROM replies r JOIN users u ON r.user_id = u.id
                              WHERE r.thread_id = ?
                              ORDER BY r.created_at ASC");
        $stmt->bind_param('i', $tid);
        $stmt->execute();
        $replies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Mark user upvotes
        if ($uid) {
            foreach ($replies as &$r) {
                $chk = $db->prepare("SELECT 1 FROM reply_upvotes WHERE user_id = ? AND reply_id = ?");
                $chk->bind_param('ii', $uid, $r['id']);
                $chk->execute();
                $r['user_upvoted'] = (bool)$chk->get_result()->fetch_assoc();
            }
        }

        sendJSON(['replies' => $replies]);
        break;

    case 'create':
        if (empty($_SESSION['user_id'])) sendJSON(['error' => 'Login required'], 401);
        $tid     = (int)($body['thread_id'] ?? 0);
        $content = trim($body['content'] ?? '');
        $uid     = $_SESSION['user_id'];

        if (!$tid || !$content) sendJSON(['error' => 'Thread ID and content required'], 400);

        $stmt = $db->prepare("INSERT INTO replies (thread_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param('iis', $tid, $uid, $content);
        $stmt->execute();

        // Return the new reply with user info
        $rid  = $stmt->insert_id;
        $row  = $db->prepare("SELECT r.id, r.content, r.upvotes, r.created_at, u.username, u.avatar_letter
                               FROM replies r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
        $row->bind_param('i', $rid);
        $row->execute();
        $reply = $row->get_result()->fetch_assoc();
        $reply['user_upvoted'] = false;

        sendJSON(['success' => true, 'reply' => $reply]);
        break;

    case 'upvote':
        if (empty($_SESSION['user_id'])) sendJSON(['error' => 'Login required'], 401);
        $rid = (int)($body['reply_id'] ?? 0);
        $uid = $_SESSION['user_id'];

        $chk = $db->prepare("SELECT 1 FROM reply_upvotes WHERE user_id = ? AND reply_id = ?");
        $chk->bind_param('ii', $uid, $rid);
        $chk->execute();
        $exists = $chk->get_result()->fetch_assoc();

        if ($exists) {
            $del = $db->prepare("DELETE FROM reply_upvotes WHERE user_id = ? AND reply_id = ?");
            $del->bind_param('ii', $uid, $rid);
            $del->execute();
            $db->query("UPDATE replies SET upvotes = GREATEST(0, upvotes - 1) WHERE id = $rid");
            $upvoted = false;
        } else {
            $ins = $db->prepare("INSERT IGNORE INTO reply_upvotes (user_id, reply_id) VALUES (?, ?)");
            $ins->bind_param('ii', $uid, $rid);
            $ins->execute();
            $db->query("UPDATE replies SET upvotes = upvotes + 1 WHERE id = $rid");
            $upvoted = true;
        }

        $row = $db->query("SELECT upvotes FROM replies WHERE id = $rid")->fetch_assoc();
        sendJSON(['success' => true, 'upvotes' => $row['upvotes'], 'upvoted' => $upvoted]);
        break;

    default:
        sendJSON(['error' => 'Unknown action'], 400);
}
