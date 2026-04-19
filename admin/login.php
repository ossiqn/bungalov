<?php
session_start();
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$host = 'localhost';
$db = 'bungalov_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Kritik Veritabanı Hatası");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$adminCount = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
if ($adminCount == 0) {
    $defaultUser = 'admin';
    $defaultPass = password_hash('123456', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO admin (username, password) VALUES (?, ?)")->execute([$defaultUser, $defaultPass]);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = 'Hatalı kullanıcı adı veya şifre.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Giriş</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Inter', sans-serif; background-color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .login-card { background: white; width: 100%; max-width: 420px; border-radius: 24px; padding: 3rem 2.5rem; box-shadow: 0 20px 40px rgba(0,0,0,0.04); border: 1px solid #f1f5f9; }
    .input-field { width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; outline: none; transition: all 0.3s; color: #1e293b; }
    .input-field:focus { border-color: #2d6a4f; box-shadow: 0 0 0 4px rgba(45,106,79,0.1); }
    .btn-login { width: 100%; padding: 14px; background: linear-gradient(135deg, #2d6a4f, #1b4332); color: white; border: none; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: all 0.3s; }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(45,106,79,0.3); }
    .error-msg { background: #fef2f2; color: #dc2626; padding: 12px; border-radius: 10px; font-size: 0.85rem; font-weight: 600; text-align: center; margin-bottom: 1.5rem; border: 1px solid #fecaca; }
</style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-slate-900 text-white rounded-2xl mb-4 shadow-lg text-2xl font-black tracking-tighter">
            B
        </div>
        <h1 class="text-2xl font-extrabold text-slate-800">Yönetim Paneli</h1>
        <p class="text-slate-500 text-sm mt-2">Sisteme erişmek için giriş yapın.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-5">
            <label class="block text-sm font-bold text-slate-700 mb-2">Kullanıcı Adı</label>
            <input type="text" name="username" class="input-field" required autocomplete="off">
        </div>
        <div class="mb-8">
            <label class="block text-sm font-bold text-slate-700 mb-2">Şifre</label>
            <input type="password" name="password" class="input-field" required>
        </div>
        <button type="submit" class="btn-login">Giriş Yap</button>
    </form>
</div>

</body>
</html>