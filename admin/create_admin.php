<?php
require_once __DIR__ . '/../db.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username && $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo = db();
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        try {
            $stmt->execute([$username, $hash]);
            $message = "Admin created successfully";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Username and password required";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Admin</title>
</head>
<body>
<h2>Create Admin User</h2>
<?php if($message) echo "<p>$message</p>"; ?>
<form method="post">
    <label>Username:</label><br>
    <input type="text" name="username" required><br><br>
    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>
    <button type="submit">Create Admin</button>
</form>
</body>
</html>
