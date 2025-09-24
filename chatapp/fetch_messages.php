<?php
include "db.php";
$group_id = intval($_GET['group_id']);
$current_user = intval($_GET['user_id']);

$res = $conn->query("SELECT m.message_id, u.username, m.message_text, m.sent_at, m.sender_id
                     FROM Messages m
                     JOIN Users u ON m.sender_id = u.user_id
                     WHERE m.group_id = $group_id
                     ORDER BY m.sent_at ASC");

while($row = $res->fetch_assoc()){
    $class = ($row['sender_id'] == $current_user) ? "me" : "other";
    echo "<div class='msg $class'><b>{$row['username']}</b><br>{$row['message_text']}<br><small>{$row['sent_at']}</small></div>";
}
?>
