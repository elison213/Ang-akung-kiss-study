<?php
// send_message.php
session_start();
include "db.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$me = intval($_SESSION['user_id']);
$type = isset($_POST['type']) ? $_POST['type'] : '';
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$content = isset($_POST['message_text']) ? trim($_POST['message_text']) : '';

if ($content === '') { echo json_encode(['success'=>false,'message'=>'Empty message']); exit; }

$group_id = null;

if ($type === 'group') {
    // verify membership
    $stmt = $conn->prepare("SELECT group_id FROM groupmembers WHERE group_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $id, $me);
    $stmt->execute();
    $stmt->bind_result($g);
    if ($stmt->fetch()) $group_id = $g;
    $stmt->close();
    if (!$group_id) { echo json_encode(['success'=>false,'message'=>'Not a member of group']); exit; }
} elseif ($type === 'dm') {
    $other = $id;
    // find existing DM group
    $stmt = $conn->prepare("
        SELECT gm1.group_id
        FROM groupmembers gm1
        JOIN groupmembers gm2 ON gm1.group_id = gm2.group_id
        WHERE gm1.user_id = ? AND gm2.user_id = ? LIMIT 1
    ");
    $stmt->bind_param("ii", $me, $other);
    $stmt->execute();
    $stmt->bind_result($g);
    if ($stmt->fetch()) {
        $group_id = $g;
        $stmt->close();
    } else {
        $stmt->close();
        // create new DM group
        $group_name = "dm_{$me}_{$other}";
        $insg = $conn->prepare("INSERT INTO groups (group_name, created_by, created_at) VALUES (?, ?, NOW())");
        $insg->bind_param("si", $group_name, $me);
        if (!$insg->execute()) { echo json_encode(['success'=>false,'message'=>'Error creating group']); exit; }
        $group_id = $insg->insert_id;
        $insg->close();
        $add1 = $conn->prepare("INSERT INTO groupmembers (group_id, user_id, role, approved, joined_at) VALUES (?, ?, 'member', 1, NOW())");
        $add1->bind_param("ii", $group_id, $me); $add1->execute(); $add1->close();
        $add2 = $conn->prepare("INSERT INTO groupmembers (group_id, user_id, role, approved, joined_at) VALUES (?, ?, 'member', 1, NOW())");
        $add2->bind_param("ii", $group_id, $other); $add2->execute(); $add2->close();
    }
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid type']); exit;
}

// insert message
$ins = $conn->prepare("INSERT INTO messages (group_id, sender_id, content, sent_at) VALUES (?, ?, ?, NOW())");
$ins->bind_param("iis", $group_id, $me, $content);
if ($ins->execute()) {
    echo json_encode(['success'=>true,'message'=>'Sent']);
} else {
    echo json_encode(['success'=>false,'message'=>'DB error: '.$ins->error]);
}
$ins->close();
?>