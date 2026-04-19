<?php
session_start();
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
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}
$stmt = $pdo->prepare("SELECT b.*, c.name as category_name FROM bungalows b LEFT JOIN categories c ON b.category_id = c.id WHERE b.id = ? AND b.is_active = 1");
$stmt->execute([$id]);
$b = $stmt->fetch();
if (!$b) {
    header('Location: index.php');
    exit;
}
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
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
            echo json_encode(['status' => 'error', 'message' => 'Tüm alanları doldurun.']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Bu e-posta adresi zaten kayıtlı.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $email, $hash])) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            echo json_encode(['status' => 'success', 'message' => 'Kayıt başarılı, yönlendiriliyorsunuz.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Kayıt işlemi başarısız.']);
        }
        exit;
    }
    if ($_POST['user_action'] === 'login') {
        $email = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            echo json_encode(['status' => 'success', 'message' => 'Giriş başarılı, yönlendiriliyorsunuz.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Hatalı e-posta veya şifre.']);
        }
        exit;
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    header("Location: detail.php?id=" . $id);
    exit;
}
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
$img = strpos($b['image_url'], 'http') === 0 ? clean($b['image_url']) : clean($b['image_url']);
if(empty($img)) $img = 'https://via.placeholder.com/1600x900';
$waText = rawurlencode('Merhaba! "' . $b['title'] . '" tesisi hakkında rezervasyon bilgisi almak istiyorum.');
$currentUrl = "http" . (isset($_SERVER['HTTPS']) ? "s" : "") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($b['title']) ?> | <?= $siteTitle ?></title>
<meta name="description" content="<?= clean(substr($b['description'], 0, 160)) ?>...">
<meta property="og:title" content="<?= clean($b['title']) ?> | <?= $siteTitle ?>">
<meta property="og:description" content="<?= clean(substr($b['description'], 0, 160)) ?>...">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $currentUrl ?>">
<meta property="og:image" content="<?= $img ?>">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
<style>
    :root {
        --color-bg: #fdfbf7;
        --color-green-dark: #1b3c2d;
        --color-green: #2d6a4f;
        --color-gold: #d4af37;
        --color-gold-hover: #b5952f;
    }
    body {
        font-family: 'Inter', sans-serif;
        background-color: var(--color-bg);
        color: var(--color-green-dark);
        overflow-x: hidden;
    }
    h1, h2, h3, .serif-text {
        font-family: 'Playfair Display', serif;
    }
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: var(--color-bg); }
    ::-webkit-scrollbar-thumb { background: var(--color-green); border-radius: 4px; }
    
    .glass-nav {
        background: transparent;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .glass-nav:not(.scrolled) .desktop-menu > a,
    .glass-nav:not(.scrolled) .logo-first,
    .glass-nav:not(.scrolled) .nav-auth-btn,
    .glass-nav:not(.scrolled) .hamburger {
        color: #ffffff;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.6);
    }
    .glass-nav.scrolled {
        background: rgba(253, 251, 247, 0.98);
        backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(27, 60, 45, 0.1);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }
    .glass-nav.scrolled .desktop-menu > a,
    .glass-nav.scrolled .logo-first,
    .glass-nav.scrolled .nav-auth-btn,
    .glass-nav.scrolled .hamburger {
        color: var(--color-green-dark);
        text-shadow: none;
    }
    
    .hamburger { transition: color 0.3s ease; }

    #mobileMenu {
        opacity: 0; visibility: hidden; pointer-events: none;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    #mobileMenu.active { opacity: 1; visibility: visible; pointer-events: auto; }

    .hero-overlay {
        position: absolute; inset: 0;
        background: linear-gradient(to top, rgba(17, 37, 28, 0.95) 0%, rgba(17, 37, 28, 0.4) 50%, rgba(17, 37, 28, 0.6) 100%);
        z-index: 1;
    }
    
    .btn-gold {
        background-color: var(--color-gold);
        color: #fff !important;
        transition: all 0.3s ease;
        text-shadow: none !important;
    }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    
    .modal-overlay {
        position: fixed; inset: 0; z-index: 9999;
        background: rgba(17, 37, 28, 0.7); backdrop-filter: blur(8px);
        opacity: 0; visibility: hidden; transition: all 0.4s ease;
        display: flex; align-items: center; justify-content: center; padding: 1rem;
    }
    .modal-overlay.active { opacity: 1; visibility: visible; }
    .modal-content {
        background: #fff; width: 100%; max-width: 420px; border-radius: 2.5rem;
        padding: 2.5rem; transform: scale(0.95) translateY(20px); transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); position: relative;
    }
    .modal-overlay.active .modal-content { transform: scale(1) translateY(0); }
    .input-clean {
        width: 100%; border: 2px solid #f1f5f9; border-radius: 1rem;
        padding: 1rem 1.25rem; outline: none; transition: all 0.3s;
        background: #f8fafc; font-size: 0.95rem; color: var(--color-green-dark); font-weight: 500;
    }
    .input-clean:focus { border-color: var(--color-green); background: #fff; box-shadow: 0 0 0 4px rgba(45, 106, 79, 0.1); }
</style>
</head>
<body>

<nav class="fixed w-full z-50 glass-nav" id="navbar">
    <div class="max-w-7xl mx-auto px-6 h-24 flex items-center justify-between">
        <a href="index.php" class="text-2xl md:text-3xl font-black tracking-tight flex items-center gap-2">
            <i class="fas fa-leaf text-[var(--color-green)]"></i>
            <span class="logo-first transition-colors"><?= $logoFirst ?></span>
            <span class="text-[var(--color-gold)]"><?= $logoSecond ?></span>
        </a>
        
        <div class="desktop-menu hidden lg:flex items-center gap-10 font-bold text-sm tracking-wide">
            <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors">Ana Sayfa</a>
            <a href="bungalovlar.php" class="hover:text-[var(--color-gold)] transition-colors">Bungalovlar</a>
            <a href="hakkimizda.php" class="hover:text-[var(--color-gold)] transition-colors">Hakkımızda</a>
            <a href="blog.php" class="hover:text-[var(--color-gold)] transition-colors">Blog</a>
            <a href="iletisim.php" class="hover:text-[var(--color-gold)] transition-colors">İletişim</a>
            
            <div class="w-[1px] h-6 bg-gray-300/50 mx-2"></div>
            
            <?php if(isset($_SESSION['user_logged_in'])): ?>
                <div class="relative group cursor-pointer">
                    <div class="flex items-center gap-2 nav-auth-btn transition-colors">
                        <div class="w-10 h-10 rounded-full bg-[var(--color-green)] text-white flex items-center justify-center text-lg"><i class="fas fa-user"></i></div>
                        <span class="max-w-[100px] truncate"><?= clean($_SESSION['user_name']) ?></span>
                    </div>
                    <div class="absolute right-0 mt-4 w-48 bg-white rounded-2xl shadow-xl border border-gray-100 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform translate-y-2 group-hover:translate-y-0 p-2">
                        <a href="?logout=1" class="flex items-center gap-3 px-4 py-3 text-red-600 hover:bg-red-50 font-bold rounded-xl transition-colors"><i class="fas fa-sign-out-alt"></i> Çıkış Yap</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="giris.php" class="nav-auth-btn hover:text-[var(--color-gold)] transition-colors">Giriş Yap</a>
                <a href="kayit.php" class="nav-auth-btn hover:text-[var(--color-gold)] transition-colors">Kayıt Ol</a>
            <?php endif; ?>
            <a href="rezervasyon.php?bungalov_id=<?= $b['id'] ?>" class="btn-gold px-8 py-3.5 rounded-full shadow-lg">Rezervasyon</a>
        </div>

        <button id="hamburgerBtn" class="hamburger lg:hidden text-3xl focus:outline-none">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<div id="mobileMenu" class="fixed inset-0 z-[100] bg-[var(--color-green-dark)]/95 backdrop-blur-xl flex flex-col items-center justify-center">
    <button id="closeMobileBtn" class="absolute top-8 right-8 text-white text-4xl hover:text-[var(--color-gold)] transition-colors">
        <i class="fas fa-times"></i>
    </button>
    <div class="flex flex-col items-center gap-8 text-2xl font-bold text-white w-full px-6">
        <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">Ana Sayfa</a>
        <a href="bungalovlar.php" class="hover:text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">Bungalovlar</a>
        <a href="hakkimizda.php" class="hover:text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">Hakkımızda</a>
        <a href="blog.php" class="hover:text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">Blog</a>
        <a href="iletisim.php" class="hover:text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">İletişim</a>
        
        <?php if(isset($_SESSION['user_logged_in'])): ?>
            <div class="flex items-center gap-3 text-[var(--color-gold)] py-2">
                <i class="fas fa-user-circle text-3xl"></i> <?= clean($_SESSION['user_name']) ?>
            </div>
            <a href="?logout=1" class="text-red-400 hover:text-red-300 transition-colors py-2"><i class="fas fa-sign-out-alt mr-2"></i>Çıkış Yap</a>
        <?php else: ?>
            <div class="flex flex-col gap-4 w-full mt-4">
                <a href="giris.php" class="bg-white/10 border border-white/20 text-white py-4 rounded-2xl hover:bg-white hover:text-[var(--color-green-dark)] transition-colors w-full text-center">Giriş Yap</a>
                <a href="kayit.php" class="bg-[var(--color-gold)] text-white py-4 rounded-2xl hover:bg-[var(--color-gold-hover)] transition-colors w-full text-center">Kayıt Ol</a>
            </div>
        <?php endif; ?>
        
        <a href="rezervasyon.php?bungalov_id=<?= $b['id'] ?>" class="bg-[var(--color-green)] text-white py-4 rounded-2xl hover:bg-[var(--color-green-dark)] transition-colors w-full text-center mt-2 shadow-xl shadow-[var(--color-green)]/30"><i class="fas fa-calendar-check mr-2"></i> Rezervasyon Yap</a>
    </div>
</div>

<header class="relative w-full h-[70vh] min-h-[500px] flex flex-col justify-end overflow-hidden">
    <div class="absolute inset-0 bg-cover bg-center transform scale-105" style="background-image: url('<?= $img ?>');"></div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 max-w-7xl mx-auto w-full px-6 pb-20">
        <a href="bungalovlar.php" class="inline-flex items-center gap-2 text-white/80 hover:text-white font-bold mb-6 transition-colors">
            <i class="fas fa-arrow-left"></i> Tüm Tesisler
        </a>
        <div>
            <?php if (!empty($b['category_name'])): ?>
            <div class="inline-flex items-center px-5 py-2 rounded-full bg-[var(--color-gold)] text-white text-xs font-black uppercase tracking-widest mb-6 shadow-xl">
                <?= clean($b['category_name']) ?>
            </div>
            <?php endif; ?>
            <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 serif-text drop-shadow-2xl"><?= clean($b['title']) ?></h1>
            <div class="flex flex-wrap items-center gap-6 text-white/90 font-bold">
                <span class="flex items-center gap-2"><i class="fas fa-users text-[var(--color-gold)] text-xl"></i> <?= $b['capacity'] ?> Kişilik</span>
                <span class="flex items-center gap-2"><i class="fas fa-bed text-[var(--color-gold)] text-xl"></i> <?= $b['bedroom_count'] ?> Yatak Odası</span>
                <span class="flex items-center gap-2"><i class="fas fa-expand-arrows-alt text-[var(--color-gold)] text-xl"></i> <?= $b['area'] ?> m²</span>
            </div>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 py-16 -mt-10 relative z-20">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
        <div class="lg:col-span-2">
            <div class="bg-white rounded-[3rem] p-10 md:p-14 shadow-2xl shadow-gray-200/50 border border-gray-100 mb-10">
                <h2 class="text-3xl md:text-4xl font-bold text-[var(--color-green-dark)] serif-text mb-10">Tesis Özellikleri</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-12">
                    <div class="bg-gray-50 rounded-3xl p-6 text-center hover:-translate-y-1 transition-transform border border-gray-100">
                        <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-2xl text-[var(--color-green)] mx-auto mb-4 shadow-sm"><i class="fas fa-users"></i></div>
                        <div class="font-black text-gray-800 text-lg"><?= $b['capacity'] ?> Kişi</div>
                        <div class="text-xs text-gray-500 uppercase tracking-widest mt-1 font-bold">Kapasite</div>
                    </div>
                    <div class="bg-gray-50 rounded-3xl p-6 text-center hover:-translate-y-1 transition-transform border border-gray-100">
                        <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-2xl text-[var(--color-green)] mx-auto mb-4 shadow-sm"><i class="fas fa-bed"></i></div>
                        <div class="font-black text-gray-800 text-lg"><?= $b['bedroom_count'] ?> Oda</div>
                        <div class="text-xs text-gray-500 uppercase tracking-widest mt-1 font-bold">Yatak Odası</div>
                    </div>
                    <div class="bg-gray-50 rounded-3xl p-6 text-center hover:-translate-y-1 transition-transform border border-gray-100">
                        <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-2xl text-[var(--color-green)] mx-auto mb-4 shadow-sm"><i class="fas fa-hot-tub"></i></div>
                        <div class="font-black text-gray-800 text-lg"><?= $b['bathroom_count'] ?> Banyo</div>
                        <div class="text-xs text-gray-500 uppercase tracking-widest mt-1 font-bold">Banyo Sayısı</div>
                    </div>
                    <div class="bg-gray-50 rounded-3xl p-6 text-center hover:-translate-y-1 transition-transform border border-gray-100">
                        <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-2xl text-[var(--color-green)] mx-auto mb-4 shadow-sm"><i class="fas fa-expand-arrows-alt"></i></div>
                        <div class="font-black text-gray-800 text-lg"><?= $b['area'] ?> m²</div>
                        <div class="text-xs text-gray-500 uppercase tracking-widest mt-1 font-bold">Kullanım Alanı</div>
                    </div>
                </div>

                <h2 class="text-3xl md:text-4xl font-bold text-[var(--color-green-dark)] serif-text mb-8">Tesis Hakkında</h2>
                <div class="text-gray-600 leading-relaxed text-lg space-y-6">
                    <?= nl2br(clean($b['description'])) ?>
                </div>
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-white rounded-[3rem] p-10 shadow-2xl shadow-gray-200/50 border border-gray-100 sticky top-32">
                <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-3">Gecelik Konaklama</div>
                <div class="text-5xl font-black text-[var(--color-green)] mb-2"><?= number_format($b['price'], 0, ',', '.') ?> ₺</div>
                <div class="text-sm text-gray-500 font-medium mb-10 border-b border-gray-100 pb-8">Vergiler ve harçlar dahildir.</div>
                
                <a href="rezervasyon.php?bungalov_id=<?= $b['id'] ?>" class="flex items-center justify-center w-full bg-[var(--color-gold)] text-white py-5 rounded-2xl font-black tracking-wide text-lg hover:bg-[var(--color-gold-hover)] transition-all shadow-xl shadow-[var(--color-gold)]/30 mb-4 hover:-translate-y-1">
                    <i class="fas fa-calendar-check mr-3"></i> Rezervasyon Yap
                </a>
                
                <a href="https://wa.me/<?= $whatsappNumber ?>?text=<?= $waText ?>" target="_blank" class="flex items-center justify-center w-full bg-[#25d366] text-white py-5 rounded-2xl font-black tracking-wide text-lg hover:bg-[#1ebd5b] transition-all shadow-xl shadow-[#25d366]/30 mb-10 hover:-translate-y-1">
                    <i class="fab fa-whatsapp mr-3 text-xl"></i> WhatsApp ile Sor
                </a>
                
                <div class="space-y-5 bg-gray-50 p-6 rounded-3xl border border-gray-100">
                    <div class="flex items-center gap-4 text-gray-600 font-medium">
                        <div class="w-10 h-10 rounded-full bg-white text-[var(--color-green)] flex items-center justify-center shrink-0 shadow-sm"><i class="fas fa-check"></i></div>
                        <span>Hızlı ve güvenli onay</span>
                    </div>
                    <div class="flex items-center gap-4 text-gray-600 font-medium">
                        <div class="w-10 h-10 rounded-full bg-white text-[var(--color-green)] flex items-center justify-center shrink-0 shadow-sm"><i class="fas fa-headset"></i></div>
                        <span>7/24 müşteri desteği</span>
                    </div>
                    <div class="flex items-center gap-4 text-gray-600 font-medium">
                        <div class="w-10 h-10 rounded-full bg-white text-[var(--color-green)] flex items-center justify-center shrink-0 shadow-sm"><i class="fas fa-shield-alt"></i></div>
                        <span>Verileriniz güvence altında</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="bg-[#0f2118] pt-24 pb-12 border-t border-white/5">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-16 border-b border-white/10 pb-20 mb-10">
            <div class="md:col-span-1">
                <a href="index.php" class="text-3xl font-black tracking-tight flex items-center gap-2 mb-8">
                    <i class="fas fa-leaf text-[var(--color-green)]"></i>
                    <span class="text-white"><?= $logoFirst ?></span>
                    <span class="text-[var(--color-gold)]"><?= $logoSecond ?></span>
                </a>
                <p class="text-white/50 leading-relaxed mb-8">Doğanın kalbinde, huzurun tam ortasında. Size en güzel tatil deneyimini sunmak için buradayız.</p>
                <div class="flex gap-4">
                    <?php if(!empty($settings['facebook_url'])): ?><a href="<?= clean($settings['facebook_url']) ?>" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-white hover:bg-[var(--color-green)] transition-all hover:-translate-y-1"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
                    <?php if(!empty($settings['instagram_url'])): ?><a href="<?= clean($settings['instagram_url']) ?>" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-white hover:bg-[var(--color-green)] transition-all hover:-translate-y-1"><i class="fab fa-instagram"></i></a><?php endif; ?>
                    <?php if(!empty($settings['twitter_url'])): ?><a href="<?= clean($settings['twitter_url']) ?>" class="w-12 h-12 rounded-2xl bg-white/5 flex items-center justify-center text-white hover:bg-[var(--color-green)] transition-all hover:-translate-y-1"><i class="fab fa-twitter"></i></a><?php endif; ?>
                </div>
            </div>
            <div>
                <h4 class="text-white font-bold mb-8 uppercase tracking-widest text-sm">Keşfet</h4>
                <ul class="space-y-4">
                    <li><a href="bungalovlar.php" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> Tüm Bungalovlar</a></li>
                    <li><a href="hakkimizda.php" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> Hakkımızda</a></li>
                    <li><a href="blog.php" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> Blog</a></li>
                    <li><a href="iletisim.php" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> İletişim</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-8 uppercase tracking-widest text-sm">Kurumsal</h4>
                <ul class="space-y-4">
                    <li><a href="#" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> Gizlilik Politikası</a></li>
                    <li><a href="#" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> Kullanım Şartları</a></li>
                    <li><a href="#" class="text-white/60 hover:text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-green)]"></i> KVKK Aydınlatma</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-8 uppercase tracking-widest text-sm">İletişim</h4>
                <ul class="space-y-5">
                    <?php if (!empty($settings['contact_address'])): ?>
                    <li class="flex items-start gap-4 text-white/60"><div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center text-[var(--color-gold)] shrink-0"><i class="fas fa-map-marker-alt"></i></div> <span class="mt-2"><?= clean($settings['contact_address']) ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($settings['contact_phone'])): ?>
                    <li class="flex items-center gap-4 text-white/60"><div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center text-[var(--color-gold)] shrink-0"><i class="fas fa-phone"></i></div> <span><?= clean($settings['contact_phone']) ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($settings['contact_email'])): ?>
                    <li class="flex items-center gap-4 text-white/60"><div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center text-[var(--color-gold)] shrink-0"><i class="fas fa-envelope"></i></div> <span><?= clean($settings['contact_email']) ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="text-center text-white/40 text-sm font-medium tracking-wide">
            <?= clean($settings['footer_text'] ?? '© 2026 Ossiqn. Tüm hakları saklıdır.') ?>
        </div>
    </div>
</footer>

<script>
const navbar = document.getElementById('navbar');
const mobileMenu = document.getElementById('mobileMenu');
const hamburgerBtn = document.getElementById('hamburgerBtn');
const closeMobileBtn = document.getElementById('closeMobileBtn');

window.addEventListener('scroll', () => {
    if (window.scrollY > 20) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');
});

hamburgerBtn.addEventListener('click', () => {
    mobileMenu.classList.add('active');
    document.body.style.overflow = 'hidden';
});

closeMobileBtn.addEventListener('click', () => {
    mobileMenu.classList.remove('active');
    document.body.style.overflow = 'auto';
});

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => { window.dispatchEvent(new Event('scroll')); }, 100);
});
</script>
</body>
</html>