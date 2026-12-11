<?php
require_once 'config/db.php';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO teachers (full_name, email, password_hash) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $pass]);
        header("Location: login.php?registered=1");
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $msg = "Email already registered.";
        } else {
            error_log($e->getMessage());
            $msg = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>IntegriTest - Teacher Register</title>
<style>
  body { font-family: Arial; max-width: 400px; margin: 80px auto; background:#eff6ff; }
  h2 { color: #1e3a8a; }
  input { width:100%; padding:10px; margin:6px 0; border:1px solid #bfdbfe; border-radius:6px; box-sizing:border-box; }
  input:focus { outline:none; border-color:#3b82f6; box-shadow:0 0 0 3px #dbeafe; }
  button { width:100%; padding:12px; background:#2563eb; color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer; }
  button:hover { background:#1d4ed8; }
  a { color:#2563eb; }
</style>
</head>
<body>
    <h2>IntegriTest Teacher Registration</h2>
    <?php if ($msg) echo "<p style='color:red;'>" . htmlspecialchars($msg) . "</p>"; ?>
    <form method="POST">
        <input type="text" name="full_name" placeholder="Full Name" required><br>
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Password" required minlength="8"><br>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
</body>
</html>