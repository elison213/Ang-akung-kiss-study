<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit("Not logged in");
}

$current_user = $_SESSION["user_id"];
$group_name = trim($_POST["group_name"]);
$members = $_POST["members"]; // array of IDs

$stmt = $conn->prepare("INSERT INTO groups (group_name, created_by) VALUES (?, ?)");
$stmt->bind_param("si", $group_name, $current_user);
$stmt->execute();
$group_id = $conn->insert_id;

// creator
$conn->query("INSERT INTO groupmembers (group_id, user_id, role, approved) VALUES ($group_id, $current_user, 'admin', 1)");

// add members
foreach ($members as $m) {
    $m = intval($m);
    $conn->query("INSERT INTO groupmembers (group_id, user_id, role, approved) VALUES ($group_id, $m, 'member', 1)");
}

echo "✅ Group created!";
