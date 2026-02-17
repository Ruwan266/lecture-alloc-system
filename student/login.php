<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';

if (!empty($_POST['username']) && !empty($_POST['password'])) {
  $pdo = db();
  $stmt = $pdo->prepare('SELECT id, pass_hash FROM students WHERE username = ?');
  $stmt->execute([$_POST['username']]);
  $row = $stmt->fetch();

  if ($row && password_verify($_POST['password'], $row['pass_hash'])) {
    $_SESSION['student_id'] = $row['id'];
    $_SESSION['student_username'] = $_POST['username'];
    header('Location: dashboard.php');
    exit;
  }
  $error = 'Invalid credentials';
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Student Login</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Arial, sans-serif;
      background: url('img/ad1.jpg') no-repeat center center fixed;
      background-size: cover;
    }

    .container {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      padding: 20px;
    }

    .login-box {
      background-color: rgba(185, 223, 225, 0.44);
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.2);
      width: 350px;
      text-align: center;
    }

    h1 {
      font-size: 22px;
      color: #333;
      margin-bottom: 20px;
    }

    label {
      font-weight: bold;
      display: block;
      margin-bottom: 5px;
      text-align: left;
    }

    input {
      width: 100%;
      padding: 10px;
      border: 1px solid #aaa;
      border-radius: 6px;
      margin-bottom: 20px;
    }

    button {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 10px 25px;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      width: 100%;
      transition: background-color 0.3s ease;
    }

    button:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="login-box">
      <h1>Student Login</h1>

      <?php if (!empty($error)) echo '<p style="color:red; font-weight:bold;">'.h($error).'</p>'; ?>

      <form method="post">
        <label>Username</label>
        <input name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
      </form>
    </div>
  </div>

</body>
</html>
