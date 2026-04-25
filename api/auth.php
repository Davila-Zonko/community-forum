<?php
// api/auth.php
require_once 'config.php';
session_name('forum_sess');
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

$action = $_GET['action'] ?? '';
$body = getBody();
$db = getDB();

switch ($action) {

    case 'register':
        $username = trim($body['username'] ?? '');
        $email    = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';
        $bio      = trim($body['bio'] ?? '');

        if (!$username || !$email || !$password) {
            sendJSON(['error' => 'All fields required'], 400);
        }
        if (strlen($password) < 6) {
            sendJSON(['error' => 'Password must be at least 6 characters'], 400);
        }

        $letter = strtoupper(substr($username, 0, 1));
        $hash   = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, avatar_letter, bio) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $username, $email, $hash, $letter, $bio);

        if ($stmt->execute()) {
            $id = $stmt->insert_id;
            $_SESSION['user_id']  = $id;
            $_SESSION['username'] = $username;
            sendJSON(['success' => true, 'user' => ['id' => $id, 'username' => $username, 'avatar_letter' => $letter]]);
        } else {
            sendJSON(['error' => 'Username or email already taken'], 409);
        }
        break;

    case 'login':
        $email    = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (!$email || !$password) sendJSON(['error' => 'Email and password required'], 400);

        $stmt = $db->prepare("SELECT id, username, password_hash, avatar_letter FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            sendJSON(['success' => true, 'user' => [
                'id'            => $user['id'],
                'username'      => $user['username'],
                'avatar_letter' => $user['avatar_letter']
            ]]);
        } else {
            sendJSON(['error' => 'Invalid credentials'], 401);
        }
        break;

    case 'logout':
        session_destroy();
        sendJSON(['success' => true]);
        break;

    case 'me':
        if (empty($_SESSION['user_id'])) {
            sendJSON(['user' => null]);
        }
        $id   = $_SESSION['user_id'];
        $stmt = $db->prepare("SELECT id, username, email, avatar_letter, bio, created_at FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        sendJSON(['user' => $user]);
        break;

    default:
        sendJSON(['error' => 'Unknown action'], 400);
}
