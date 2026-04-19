<?php
session_start();
if (isset($_SESSION['user_logged_in'])) {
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
    die(json_encode(['error' => 'Kritik Veritabanı Hatası']));
}
function clean($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_action'])) {
    header('Content-Type: application/json');
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz güvenlik anahtarı.']);
        exit;
    }
    if ($_POST['user_action'] === 'register') {
        $name = clean($_POST['name'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($name) || empty($email) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Lütfen tüm alanları doldurun.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Bu e-posta adresi sistemimizde zaten kayıtlı.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $email, $hash])) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            echo json_encode(['status' => 'success', 'message' => 'Aramıza hoş geldiniz! Ana sayfaya yönlendiriliyorsunuz.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Kayıt işlemi sırasında bir hata oluştu.']);
        }
        exit;
    }
}
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {}
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kayıt Ol | <?= $siteTitle ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    :root { --color-bg: #fdfbf7; --color-green-dark: #1b3c2d; --color-green: #2d6a4f; --color-gold: #d4af37; --color-gold-hover: #b5952f; }
    body { font-family: 'Inter', sans-serif; background-color: var(--color-bg); color: var(--color-green-dark); }
    .serif-text { font-family: 'Playfair Display', serif; }
    .input-auth { width: 100%; border: 2px solid #f1f5f9; border-radius: 1.25rem; padding: 1.25rem 1.5rem; outline: none; transition: all 0.3s; background: #f8fafc; font-size: 1rem; color: var(--color-green-dark); font-weight: 500; }
    .input-auth:focus { border-color: var(--color-gold); background: #fff; box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.1); }
    .swal2-popup { border-radius: 2rem !important; padding: 2rem !important; }
    .swal2-confirm { border-radius: 1rem !important; font-weight: bold !important; padding: 1rem 2rem !important; }
</style>
</head>
<body class="min-h-screen flex text-[var(--color-green-dark)] flex-row-reverse">

<div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-[var(--color-green-dark)] items-center justify-center">
    <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1587061949409-02df41d5e562?q=80&w=1600')] bg-cover bg-center opacity-40 transform -scale-x-100"></div>
    <div class="relative z-10 p-16 text-center text-white">
        <a href="index.php" class="text-4xl font-black tracking-tight flex items-center justify-center gap-2 mb-8">
            <i class="fas fa-leaf text-[var(--color-green)]"></i>
            <span><?= $logoFirst ?></span><span class="text-[var(--color-gold)]"><?= $logoSecond ?></span>
        </a>
        <h2 class="text-5xl font-bold serif-text mb-6 leading-tight">Ailemize <br>Katılın</h2>
        <p class="text-white/70 text-lg leading-relaxed max-w-md mx-auto">Doğanın eşsiz güzelliklerini keşfetmek ve size özel fırsatlardan yararlanmak için hemen hesap oluşturun.</p>
    </div>
</div>

<div class="w-full lg:w-1/2 flex items-center justify-center p-8 sm:p-16 xl:p-24 bg-white relative">
    <a href="index.php" class="absolute top-8 left-8 text-gray-400 hover:text-[var(--color-green-dark)] transition-colors flex items-center gap-2 font-bold text-sm bg-gray-50 px-4 py-2 rounded-full">
        <i class="fas fa-arrow-left"></i> Ana Sayfaya Dön
    </a>
    
    <div class="w-full max-w-md">
        <div class="w-20 h-20 bg-amber-50 text-[var(--color-gold)] rounded-[2rem] flex items-center justify-center text-3xl mb-8 shadow-sm">
            <i class="fas fa-user-plus"></i>
        </div>
        <h1 class="text-4xl font-bold serif-text mb-3">Kayıt Ol</h1>
        <p class="text-gray-500 mb-10 text-lg">Saniyeler içinde bilgilerinizi girerek hesabınızı oluşturun.</p>
        
        <form id="registerForm" class="space-y-6">
            <input type="hidden" name="user_action" value="register">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div>
                <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Ad Soyad</label>
                <div class="relative">
                    <i class="fas fa-user absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="name" class="input-auth pl-12" placeholder="Örn: Ossiqn" required>
                </div>
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">E-Posta Adresi</label>
                <div class="relative">
                    <i class="fas fa-envelope absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="email" name="email" class="input-auth pl-12" placeholder="mail@adresiniz.com" required>
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Şifre Belirleyin</label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="password" name="password" class="input-auth pl-12" placeholder="••••••••" required>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-[var(--color-gold)] text-white py-5 rounded-2xl font-black text-lg hover:bg-[var(--color-gold-hover)] transition-all shadow-xl shadow-[var(--color-gold)]/30 mt-4 flex items-center justify-center gap-3">
                Kayıt Ol ve Başla <i class="fas fa-arrow-right text-sm"></i>
            </button>
        </form>
        
        <div class="mt-10 text-center text-gray-500 font-medium">
            Zaten bir hesabınız var mı? <a href="giris.php" class="text-[var(--color-green)] font-bold hover:text-[var(--color-gold)] transition-colors ml-1">Giriş Yap</a>
        </div>
    </div>
</div>

<script>
const form = document.getElementById('registerForm');
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = e.submitter;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Bekleniyor...';
    btn.disabled = true;
    const formData = new FormData(form);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Hoş Geldiniz!',
                text: data.message,
                showConfirmButton: false,
                timer: 2000,
                background: '#fdfbf7',
                iconColor: '#d4af37'
            });
            setTimeout(() => { window.location.href = 'index.php'; }, 2000);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: data.message,
                confirmButtonText: 'Tamam',
                confirmButtonColor: '#d4af37',
                background: '#fdfbf7'
            });
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'Bağlantı Hatası!',
            text: 'Sunucuyla iletişim kurulamadı, lütfen tekrar deneyin.',
            confirmButtonText: 'Tamam',
            confirmButtonColor: '#d4af37',
            background: '#fdfbf7'
        });
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});
</script>
</body>
</html>