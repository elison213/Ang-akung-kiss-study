<?php
// friend_request_action.php
session_start();
include "db.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}
$me = intval($_SESSION['user_id']);
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid id']); exit; }

// ensure the request exists and is directed to current user
$stmt = $conn->prepare("SELECT user_id, friend_id, status FROM friends WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($requester, $recipient, $status);
if (!$stmt->fetch()) {
    echo json_encode(['success'=>false,'message'=>'Request not found']); $stmt->close(); exit;
}
$stmt->close();
if ($recipient != $me || $status !== 'pending') {
    echo json_encode(['success'=>false,'message'=>'Not authorized or not pending']); exit;
}

if ($action === 'accept') {
    // mark accepted and create DM group (if not exists)
    $conn->begin_transaction();
    $u1 = intval($requester);
    $u2 = intval($recipient);
    $upd = $conn->prepare("UPDATE friends SET status='accepted' WHERE id = ?");
    $upd->bind_param("i", $id);
    if (!$upd->execute()) {
        $conn->rollback();
        echo json_encode(['success'=>false,'message'=>'DB error: '.$upd->error]); $upd->close(); exit;
    }
    $upd->close();

    // check if private group already exists
    $gstmt = $conn->prepare("
        SELECT g.group_id
        FROM groups g
        JOIN groupmembers gm1 ON g.group_id = gm1.group_id AND gm1.user_id = ?
        JOIN groupmembers gm2 ON g.group_id = gm2.group_id AND gm2.user_id = ?
        LIMIT 1
    ");
    $gstmt->bind_param("ii", $u1, $u2);
    $gstmt->execute();
    $gstmt->bind_result($existing_group_id);
    if ($gstmt->fetch()) {
        // already exists
        $gstmt->close();
        $conn->commit();
        echo json_encode(['success'=>true,'message'=>'Friend request accepted']);
        exit;
    }
    $gstmt->close();

    // create new group named dm_<u1>_<u2>
    $group_name = "dm_{$u1}_{$u2}";
    $insg = $conn->prepare("INSERT INTO groups (group_name, created_by, created_at) VALUES (?, ?, NOW())");
    $insg->bind_param("si", $group_name, $me);
    if (!$insg->execute()) { $conn->rollback(); echo json_encode(['success'=>false,'message'=>'Group create error: '.$insg->error]); $insg->close(); exit; }
    $group_id = $insg->insert_id;
    $insg->close();

    // add both members
    $add1 = $conn->prepare("INSERT INTO groupmembers (group_id, user_id, role, approved, joined_at) VALUES (?, ?, 'member', 1, NOW())");
    $add1->bind_param("ii", $group_id, $u1); $add1->execute(); $add1->close();
    $add2 = $conn->prepare("INSERT INTO groupmembers (group_id, user_id, role, approved, joined_at) VALUES (?, ?, 'member', 1, NOW())");
    $add2->bind_param("ii", $group_id, $u2); $add2->execute(); $add2->close();

    $conn->commit();
    echo json_encode(['success'=>true,'message'=>'Friend request accepted']);
    exit;
} elseif ($action === 'reject' || $action === 'decline') {
    $del = $conn->prepare("DELETE FROM friends WHERE id = ?");
    $del->bind_param("i", $id);
    if ($del->execute()) {
        echo json_encode(['success'=>true,'message'=>'Friend request rejected']);
    } else {
        echo json_encode(['success'=>false,'message'=>'DB error: '.$del->error]);
    }
    $del->close();
    exit;
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid action']);
    exit;
}
?>