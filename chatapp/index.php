<?php
// index.php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
$user_id = intval($_SESSION["user_id"]);

// user info
$stmt = $conn->prepare("SELECT friend_code, username FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($friend_code, $username);
$stmt->fetch();
$stmt->close();

// friends (accepted)
$friends_sql = "SELECT u.user_id, u.username
FROM friends f
JOIN users u ON (u.user_id = f.user_id OR u.user_id = f.friend_id)
WHERE (f.user_id = ? OR f.friend_id = ?)
AND f.status = 'accepted'
AND u.user_id != ?";
$friends_stmt = $conn->prepare($friends_sql);
$friends_stmt->bind_param("iii", $user_id, $user_id, $user_id);
$friends_stmt->execute();
$friends_res = $friends_stmt->get_result();

// groups
$groups_sql = "SELECT g.group_id, g.group_name
FROM groupmembers gm
JOIN groups g ON gm.group_id = g.group_id
WHERE gm.user_id = ?";
$groups_stmt = $conn->prepare($groups_sql);
$groups_stmt->bind_param("i", $user_id);
$groups_stmt->execute();
$groups_res = $groups_stmt->get_result();

// pending friend requests (where current user is the recipient)
$requests_sql = "SELECT f.id, u.username, u.user_id
FROM friends f
JOIN users u ON u.user_id = f.user_id
WHERE f.friend_id = ? AND f.status = 'pending'";
$requests_stmt = $conn->prepare($requests_sql);
$requests_stmt->bind_param("i", $user_id);
$requests_stmt->execute();
$requests_res = $requests_stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>ChatApp</title>
    <style>
        body { margin:0; font-family: Arial, sans-serif; background:#f2f4f7; }
        .container { display:flex; height:100vh; }
        .sidebar { width:320px; background:#fff; border-right:1px solid #e0e0e0; padding:16px; box-sizing:border-box; overflow-y:auto; }
        .chat { flex:1; display:flex; flex-direction:column; }
        .chat-header { padding:16px; background:#fafafa; border-bottom:1px solid #eaeaea; font-weight:600; }
        .messages { flex:1; padding:16px; overflow-y:auto; background:#eef3fb; }
        .input-box { padding:12px; border-top:1px solid #e0e0e0; display:flex; gap:8px; background:#fff; }
        .input-box input { flex:1; padding:10px; border:1px solid #ccc; border-radius:8px; }
        .input-box button { padding:10px 14px; border-radius:8px; border:none; background:#1976d2; color:#fff; cursor:pointer; }
        .section-title { font-weight:700; margin:12px 0 6px; color:#333; }
        .item { padding:10px; border-radius:8px; display:flex; justify-content:space-between; align-items:center; gap:8px; background:#fafafa; border:1px solid #eee; margin-bottom:8px; cursor:pointer; }
        .item:hover { background:#f0f7ff; }
        .request-actions { display:flex; gap:6px; }
        .btn { padding:6px 8px; border-radius:6px; border:none; cursor:pointer; }
        .btn-accept { background:#2e7d32; color:#fff; }
        .btn-reject { background:#c62828; color:#fff; }
        .small { font-size:12px; color:#666; }
        .popup { position:fixed; top:18px; right:18px; padding:10px 14px; border-radius:8px; color:#fff; display:none; z-index:9999; }
    </style>
</head>
<body>
<div class="popup" id="popup"></div>
<div class="container">
    <div class="sidebar">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-weight:700;"><?= htmlspecialchars($username) ?></div>
                <div class="small">Code: <?= htmlspecialchars($friend_code ?? '') ?></div>
            </div>
            <div><a href="logout.php" style="color:#c62828; text-decoration:none;">Logout</a></div>
        </div>

        <div style="margin-top:12px;">
            <form id="friendForm">
                <input type="text" name="friend_code" placeholder="Enter friend code (A1B2C3D4)" required style="width:100%;padding:8px;border-radius:6px;border:1px solid #ddd;margin-bottom:8px;">
                <button type="submit" style="width:100%;padding:8px;border-radius:6px;border:none;background:#1976d2;color:#fff;cursor:pointer;">Send Request</button>
            </form>
        </div>

        <div class="section-title">Friend Requests</div>
        <?php if ($requests_res && $requests_res->num_rows): ?>
            <?php while ($r = $requests_res->fetch_assoc()): ?>
                <div class="item">
                    <div>
                        <?= htmlspecialchars($r['username']) ?>
                        <div class="small">ID: <?= (int)$r['user_id'] ?></div>
                    </div>
                    <div class="request-actions">
                        <button class="btn btn-accept" onclick="respondRequest(<?= (int)$r['id'] ?>,'accept')">Accept</button>
                        <button class="btn btn-reject" onclick="respondRequest(<?= (int)$r['id'] ?>,'reject')">Reject</button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="small">No requests</div>
        <?php endif; ?>

        <div class="section-title">Friends</div>
        <?php if ($friends_res && $friends_res->num_rows): ?>
            <?php while ($f = $friends_res->fetch_assoc()): ?>
                <div class="item" onclick="openChat('dm', <?= (int)$f['user_id'] ?>)">
                    <div><?= htmlspecialchars($f['username']) ?></div>
                    <div class="small">DM</div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="small">No friends yet</div>
        <?php endif; ?>

        <div class="section-title">Groups</div>
        <?php if ($groups_res && $groups_res->num_rows): ?>
            <?php while ($g = $groups_res->fetch_assoc()): ?>
                <div class="item" onclick="openChat('group', <?= (int)$g['group_id'] ?>)">
                    <div><?= htmlspecialchars($g['group_name']) ?></div>
                    <div class="small">Group</div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="small">No groups</div>
        <?php endif; ?>
    </div>

    <div class="chat">
        <div class="chat-header" id="chatHeader">Select a chat</div>
        <div class="messages" id="messages"></div>
        <div class="input-box">
            <input type="text" id="msgText" placeholder="Type a message..." />
            <button onclick="sendMessage()">Send</button>
        </div>
    </div>
</div>

<script>
function showPopup(msg, ok=true) {
    const p = document.getElementById('popup');
    p.style.background = ok ? '#2e7d32' : '#c62828';
    p.innerText = msg;
    p.style.display = 'block';
    setTimeout(()=> p.style.display = 'none', 2000);
}

document.getElementById('friendForm').addEventListener('submit', function(e){
    e.preventDefault();
    const fd = new FormData(this);
    fetch('add_friend.php', { method:'POST', body:fd })
    .then(r=>r.json())
    .then(data=>{
        showPopup(data.message, data.success);
        if (data.success) this.reset();
    }).catch(()=> showPopup('Network error', false));
});

function respondRequest(id, action) {
    fetch('friend_request_action.php', {
        method:'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id=' + encodeURIComponent(id) + '&action=' + encodeURIComponent(action)
    }).then(r=>r.json()).then(data=>{
        showPopup(data.message, data.success);
        if (data.success) setTimeout(()=>location.reload(), 700);
    }).catch(()=> showPopup('Network error', false));
}

let currentChat = { type:null, id:null };

function openChat(type, id) {
    currentChat = { type, id };
    document.getElementById('chatHeader').innerText = (type==='dm' ? 'Chat with friend ' + id : 'Group ' + id);
    loadMessages();
}

function loadMessages() {
    if (!currentChat.id) return;
    fetch('get_messages.php?type=' + encodeURIComponent(currentChat.type) + '&id=' + encodeURIComponent(currentChat.id))
    .then(r=>r.json()).then(data=>{
        const box = document.getElementById('messages');
        box.innerHTML = '';
        data.forEach(m=>{
            // simple bubble
            const d = document.createElement('div');
            d.style.margin='8px 0';
            d.style.maxWidth='70%';
            d.style.padding='8px 10px';
            d.style.borderRadius='10px';
            d.style.background = (m.sender_id == <?= $user_id ?>) ? '#dcf8c6' : '#fff';
            d.style.alignSelf = (m.sender_id == <?= $user_id ?>) ? 'flex-end' : 'flex-start';
            d.innerHTML = '<strong>' + escapeHtml(m.username) + '</strong><div>' + escapeHtml(m.content) + '</div><div class="small" style="font-size:11px;color:#666;margin-top:4px;">' + m.sent_at + '</div>';
            box.appendChild(d);
        });
        box.scrollTop = box.scrollHeight;
    }).catch(()=> showPopup('Failed to load messages', false));
}

function sendMessage() {
    if (!currentChat.id) { showPopup('Select a chat first', false); return; }
    const text = document.getElementById('msgText').value.trim();
    if (!text) return;
    const body = 'type=' + encodeURIComponent(currentChat.type) + '&id=' + encodeURIComponent(currentChat.id) + '&message_text=' + encodeURIComponent(text);
    fetch('send_message.php', {
        method:'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: body
    }).then(r=>r.json()).then(data=>{
        if (!data.success) showPopup(data.message, false);
        else {
            document.getElementById('msgText').value = '';
            loadMessages();
        }
    }).catch(()=> showPopup('Send failed', false));
}

setInterval(function(){ if (currentChat.id) loadMessages(); }, 3000);

function escapeHtml(str) {
    if (!str) return '';
    return (''+str).replace(/[&<>"'`=\/]/g, function(s){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'}[s]; });
}
</script>
</body>
</html>
