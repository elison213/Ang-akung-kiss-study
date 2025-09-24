<?php
include "db.php";
$user_id = intval($_GET['user_id']); // logged-in user
$group_id = 1; // fixed group for now
?>
<!DOCTYPE html>
<html>
<head>
    <title>ChatApp</title>
    <style>
        body { font-family: Arial; margin:0; background:#e5ddd5; }
        .chat-box { max-width:600px; margin:0 auto; display:flex; flex-direction:column; height:100vh; }
        .messages { flex:1; overflow-y:auto; padding:15px; }
        .msg { margin:5px 0; padding:10px; border-radius:10px; max-width:70%; }
        .me { background:#dcf8c6; align-self:flex-end; }
        .other { background:white; align-self:flex-start; }
        form { display:flex; padding:10px; background:#f0f0f0; }
        input[type=text] { flex:1; padding:10px; border:1px solid #ccc; border-radius:5px; }
        button { padding:10px; margin-left:5px; background:#34b7f1; color:white; border:none; border-radius:5px; }
    </style>
</head>
<body>
<div class="chat-box">
    <div class="messages" id="messages"></div>
    <form id="chatForm">
        <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
        <input type="hidden" name="group_id" value="<?php echo $group_id; ?>">
        <input type="text" name="message_text" placeholder="Type a message..." autocomplete="off" required>
        <button type="submit">Send</button>
    </form>
</div>

<script>
function fetchMessages(){
    let xhr = new XMLHttpRequest();
    xhr.open("GET", "fetch_messages.php?group_id=<?php echo $group_id; ?>&user_id=<?php echo $user_id; ?>", true);
    xhr.onload = function(){
        document.getElementById("messages").innerHTML = this.responseText;
        let box = document.getElementById("messages");
        box.scrollTop = box.scrollHeight; // auto scroll
    };
    xhr.send();
}
setInterval(fetchMessages, 1000);
fetchMessages();

document.getElementById("chatForm").onsubmit = function(e){
    e.preventDefault();
    let xhr = new XMLHttpRequest();
    xhr.open("POST", "send_message.php", true);
    xhr.onload = function(){
        document.querySelector("input[name=message_text]").value = "";
        fetchMessages();
    };
    let formData = new FormData(this);
    xhr.send(formData);
};
</script>
</body>
</html>
