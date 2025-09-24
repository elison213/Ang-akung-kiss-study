<?php
// get_messages.php
session_start();
include "db.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode([]); exit; }
$me = intval($_SESSION['user_id']);
$type = isset($_GET['type']) ? $_GET['type'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$group_id = null;

if ($type === 'group') {
    // verify membership
    $stmt = $conn->prepare("SELECT gm.group_id FROM groupmembers gm WHERE gm.group_id = ? AND gm.user_id = ?");
    $stmt->bind_param("ii", $id, $me);
    $stmt->execute();
    $stmt->bind_result($g);
    if ($stmt->fetch()) { $group_id = $g; }
    $stmt->close();
} elseif ($type === 'dm') {
    // id is the other user's id; find group that has both users
    $other = $id;
    $stmt = $conn->prepare("
        SELECT gm1.group_id
        FROM groupmembers gm1
        JOIN groupmembers gm2 ON gm1.group_id = gm2.group_id
        WHERE gm1.user_id = ? AND gm2.user_id = ? LIMIT 1
    ");
    $stmt->bind_param("ii", $me, $other);
    $stmt->execute();
    $stmt->bind_result($g);
    if ($stmt->fetch()) $group_id = $g;
    $stmt->close();
} else {
    echo json_encode([]);
    exit;
}

if (!$group_id) {
    echo json_encode([]); exit;
}

// fetch messages
$q = $conn->prepare("SELECT m.message_id, m.group_id, m.sender_id, u.username, m.content, m.sent_at FROM messages m JOIN users u ON m.sender_id = u.user_id WHERE m.group_id = ? ORDER BY m.sent_at ASC");
$q->bind_param("i", $group_id);
$q->execute();
$res = $q->get_result();
$messages = [];
while ($row = $res->fetch_assoc()) {
    $messages[] = $row;
}
echo json_encode($messages);
?>