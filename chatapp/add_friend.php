<?php
// add_friend.php
session_start();
include "db.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}
$me = intval($_SESSION['user_id']);
$friend_code = isset($_POST['friend_code']) ? trim($_POST['friend_code']) : '';

if ($friend_code === '') {
    echo json_encode(['success'=>false,'message'=>'Friend code required']);
    exit;
}

// find user by code
$stmt = $conn->prepare("SELECT user_id FROM users WHERE friend_code = ?");
if (!$stmt) { echo json_encode(['success'=>false,'message'=>$conn->error]); exit; }
$stmt->bind_param("s", $friend_code);
$stmt->execute();
$stmt->bind_result($friend_id);
if (!$stmt->fetch()) {
    echo json_encode(['success'=>false,'message'=>'Friend code not found']);
    $stmt->close();
    exit;
}
$stmt->close();
$friend_id = intval($friend_id);
if ($friend_id === $me) {
    echo json_encode(['success'=>false,'message'=>'You cannot add yourself']);
    exit;
}

// check existing relationship
$check = $conn->prepare("SELECT status FROM friends WHERE (user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)");
$check->bind_param("iiii", $me, $friend_id, $friend_id, $me);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    echo json_encode(['success'=>false,'message'=>'Friend request already exists or you are already friends']);
    $check->close();
    exit;
}
$check->close();

// insert request
$ins = $conn->prepare("INSERT INTO friends (user_id, friend_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
$ins->bind_param("ii", $me, $friend_id);
if ($ins->execute()) {
    echo json_encode(['success'=>true,'message'=>'Friend request sent']);
} else {
    echo json_encode(['success'=>false,'message'=>'Error sending request: ' . $ins->error]);
}
$ins->close();
?>