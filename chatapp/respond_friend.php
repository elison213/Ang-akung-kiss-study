<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit("Not logged in");
}

$current_user = $_SESSION["user_id"];
$request_id = intval($_POST["request_id"]);
$action = $_POST["action"]; // accept | reject

$stmt = $conn->prepare("SELECT id, user_id FROM friends WHERE id=? AND friend_id=? AND status='pending'");
$stmt->bind_param("ii", $request_id, $current_user);
$stmt->execute();
$stmt->bind_result($id, $sender_id);

if ($stmt->fetch()) {
    if ($action === "accept") {
        $conn->query("UPDATE friends SET status='accepted' WHERE id=$id");

        // create private DM group
        $conn->query("INSERT INTO groups (group_name, created_by) VALUES ('dm_$sender_id"."_$current_user', $current_user)");
        $group_id = $conn->insert_id;

        $conn->query("INSERT INTO groupmembers (group_id, user_id, role, approved) VALUES ($group_id, $current_user, 'member', 1)");
        $conn->query("INSERT INTO groupmembers (group_id, user_id, role, approved) VALUES ($group_id, $sender_id, 'member', 1)");

        echo "✅ Friend request accepted!";
    } elseif ($action === "reject") {
        $conn->query("DELETE FROM friends WHERE id=$id");
        echo "❌ Friend request rejected.";
    }
} else {
    echo "⚠️ Request not found.";
}
