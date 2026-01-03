<?php
session_start();

if (!isset($_SESSION['users'])) {
  $_SESSION['users'] = [];
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = strtolower(trim($_POST['username']));
  $password = $_POST['password'];
  $role     = strtolower($_POST['role']);

  if ($username === "" || $password === "" || $role === "") {
    $error = "Semua data wajib diisi.";
  } elseif (isset($_SESSION['users'][$username])) {
    $error = "Username sudah terdaftar.";
  } else {
    $_SESSION['users'][$username] = [
      'password' => $password,
      'role' => $role
    ];
    header("Location: index.php");
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Akun | LIVERA</title>
<style>
body{
  font-family:'Segoe UI',sans-serif;
  background:#f7f3ee;
}
.box{
  width:360px;
  margin:80px auto;
  background:#f3ede4;
  padding:30px;
  border-radius:14px;
}
input,select,button{
  width:100%;
  padding:10px;
  margin:8px 0;
}
button{
  background:#c27a3a;
  color:#fff;
  border:none;
}
</style>
</head>
<body>

<div class="box">
<h3>Daftar Akun</h3>

<form method="POST">
<input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>

<select name="role" required>
  <option value="">Pilih Role</option>
  <option value="pelanggan">Pelanggan</option>
  <option value="owner">Owner</option>
  <option value="kurir">Kurir</option>
</select>

<button type="submit">Daftar</button>

<?php if($error): ?>
<p style="color:red"><?= $error ?></p>
<?php endif; ?>

</form>

<p style="text-align:center">
<a href="index.php">← Kembali ke Login</a>
</p>
</div>

</body>
</html>
