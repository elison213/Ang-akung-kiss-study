<?php
// register.php
// Make sure this file uses your db.php which defines $conn (mysqli)

include "db.php";

$message = "";

function generateFriendCode($length = 8) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $friendCode = '';
    $maxIndex = strlen($characters) - 1;
    for ($i = 0; $i < $length; $i++) {
        $friendCode .= $characters[random_int(0, $maxIndex)];
    }
    return $friendCode;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm_password"] ?? "";

    // Basic validation
    if ($username === "" || $email === "" || $password === "" || $confirm === "") {
        $message = "❌ All fields are required.";
    } elseif ($password !== $confirm) {
        $message = "❌ Passwords do not match.";
    } else {
        // Check if username or email already exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $message = "❌ Username or email already taken.";
            $check->close();
        } else {
            $check->close();

            // Hash password
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            // Generate a unique friend code (retry if collision)
            $maxAttempts = 5;
            $attempt = 0;
            do {
                $friend_code = generateFriendCode(8);
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE friend_code = ?");
                $stmt->bind_param("s", $friend_code);
                $stmt->execute();
                $stmt->store_result();
                $exists = ($stmt->num_rows > 0);
                $stmt->close();
                $attempt++;
            } while ($exists && $attempt < $maxAttempts);

            if ($exists) {
                // Extremely unlikely, but handle gracefully
                $message = "❌ Could not generate a unique friend code. Try again.";
            } else {
                // Insert the user with the friend code
                $ins = $conn->prepare("INSERT INTO users (username, password_hash, email, friend_code) VALUES (?, ?, ?, ?)");
                $ins->bind_param("ssss", $username, $password_hash, $email, $friend_code);

                if ($ins->execute()) {
                    $message = "✅ Registration successful! Your friend code: " . htmlspecialchars($friend_code);
                } else {
                    $message = "❌ Error: " . htmlspecialchars($ins->error);
                }
                $ins->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>ChatApp - Register</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .register-box {
            background: #fff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
            width: 350px;
        }
        h2 { text-align: center; margin-bottom: 15px; }
        input[type=text], input[type=email], input[type=password] {
            width: 100%; padding: 10px; margin: 6px 0; border: 1px solid #ccc; border-radius: 6px;
        }
        button { width: 100%; padding: 10px; background: #007bff; border: none; color: #fff; border-radius: 6px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .msg { text-align: center; margin-bottom: 10px; color: red; }
        p.note { text-align:center; margin-top:10px; }
    </style>
</head>
<body>
    <div class="register-box">
        <h2>Register</h2>
        <?php if ($message): ?>
            <p class="msg"><?= $message ?></p>
        <?php endif; ?>
        <form method="post" action="">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit">Sign Up</button>
        </form>
        <p class="note">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</body>
</html>
