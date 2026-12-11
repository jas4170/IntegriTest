<?php
session_start();
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE email = ?");
    $stmt->execute([$email]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($teacher && password_verify($pass, $teacher['password_hash'])) {
        $_SESSION['teacher_id'] = $teacher['id'];
        $_SESSION['teacher_name'] = $teacher['full_name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>IntegriTest - Teacher Login</title>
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
    <h2>IntegriTest Teacher Login</h2>
    <?php if (isset($_GET['registered'])): ?>
        <p style="color:#15803d;">Registration successful! You can now log in.</p>
    <?php endif; ?>
    <?php if ($error) echo "<p style='color:red;'>" . htmlspecialchars($error) . "</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button type="submit">Login</button>
    </form>
    <p>No account yet? <a href="register.php">Register here</a></p>
</body>
</html>