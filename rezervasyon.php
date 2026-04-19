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
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type'])) {
    header('Content-Type: application/json');
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['status' => 'error', 'message' => 'Güvenlik doğrulaması başarısız.']);
        exit;
    }
    
    if ($_POST['form_type'] === 'reservation') {
        $bungalow_id = (int)($_POST['bungalow_id'] ?? 0);
        $check_in = clean($_POST['check_in'] ?? '');
        $check_out = clean($_POST['check_out'] ?? '');
        $adults = (int)($_POST['adults'] ?? 1);
        $children = (int)($_POST['children'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $note = clean($_POST['note'] ?? '');
        $user_id = $_SESSION['user_id'] ?? null;

        if (!$bungalow_id || empty($check_in) || empty($check_out) || empty($name) || empty($phone)) {
            echo json_encode(['status' => 'error', 'message' => 'Lütfen tüm zorunlu alanları doldurun.']);
            exit;
        }
        
        if (strtotime($check_in) >= strtotime($check_out)) {
            echo json_encode(['status' => 'error', 'message' => 'Çıkış tarihi, giriş tarihinden sonra olmalıdır.']);
            exit;
        }

        try {
            $bStmt = $pdo->prepare("SELECT price FROM bungalows WHERE id = ?");
            $bStmt->execute([$bungalow_id]);
            $bungalow = $bStmt->fetch();
            
            $total_price = 0;
            if ($bungalow) {
                $days = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                $total_price = $days * $bungalow['price'];
            }

            $stmt = $pdo->prepare("INSERT INTO reservations (bungalow_id, user_id, check_in, check_out, adults, children, name, phone, email, note, total_price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$bungalow_id, $user_id, $check_in, $check_out, $adults, $children, $name, $phone, $email, $note, $total_price]);
            
            echo json_encode(['status' => 'success', 'message' => 'Talebiniz başarıyla alındı. Müsaitlik durumu ve kesin onay için ekibimiz sizinle en kısa sürede iletişime geçecektir.']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Sistemsel bir hata oluştu.']);
        }
        exit;
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    header("Location: rezervasyon.php");
    exit;
}
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {}
$heroImages = [];
try {
    $stmt = $pdo->query("SELECT image_url FROM hero_slides WHERE is_active = 1 AND page_slug = 'index' ORDER BY sort_order ASC LIMIT 1");
    $heroImg = $stmt->fetchColumn();
    if($heroImg) $heroImages[] = $heroImg;
} catch (Exception $e) {}
if (empty($heroImages)) {
    $heroImages = ['https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=1600'];
}
$bungalows = [];
try {
    $stmt = $pdo->query("SELECT id, title, price, capacity FROM bungalows WHERE is_active = 1 ORDER BY title ASC");
    $bungalows = $stmt->fetchAll();
} catch (Exception $e) {}

$selected_bungalow = isset($_GET['bungalov_id']) ? (int)$_GET['bungalov_id'] : 0;
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rezervasyon Yap | <?= $siteTitle ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    :root { --color-bg: #fdfbf7; --color-green-dark: #1b3c2d; --color-green: #2d6a4f; --color-gold: #d4af37; --color-gold-hover: #b5952f; }
    body { font-family: 'Inter', sans-serif; background-color: var(--color-bg); color: var(--color-green-dark); overflow-x: hidden; }
    h1, h2, h3, .serif-text { font-family: 'Playfair Display', serif; }
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: var(--color-bg); }
    ::-webkit-scrollbar-thumb { background: var(--color-green); border-radius: 4px; }
    .glass-nav { background: transparent; border-bottom: 1px solid rgba(255, 255, 255, 0.1); transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
    .glass-nav:not(.scrolled) .desktop-menu > a, .glass-nav:not(.scrolled) .logo-first, .glass-nav:not(.scrolled) .nav-auth-btn, .glass-nav:not(.scrolled) .hamburger { color: #ffffff; text-shadow: 0 2px 10px rgba(0, 0, 0, 0.6); }
    .glass-nav.scrolled { background: rgba(253, 251, 247, 0.98); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(27, 60, 45, 0.1); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); }
    .glass-nav.scrolled .desktop-menu > a, .glass-nav.scrolled .logo-first, .glass-nav.scrolled .nav-auth-btn, .glass-nav.scrolled .hamburger { color: var(--color-green-dark); text-shadow: none; }
    .hamburger { transition: color 0.3s ease; }
    #mobileMenu { opacity: 0; visibility: hidden; pointer-events: none; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    #mobileMenu.active { opacity: 1; visibility: visible; pointer-events: auto; }
    .hero-slider { position: absolute; inset: 0; z-index: 0; }
    .hero-slide { position: absolute; inset: 0; opacity: 0; background-size: cover; background-position: center; transform: scale(1.05); transition: opacity 1.5s ease, transform 6s ease; }
    .hero-slide.active { opacity: 1; transform: scale(1); }
    .hero-overlay { position: absolute; inset: 0; background: linear-gradient(135deg, rgba(17, 37, 28, 0.95) 0%, rgba(17, 37, 28, 0.4) 50%, rgba(17, 37, 28, 0.8) 100%); z-index: 1; }
    .btn-gold { background-color: var(--color-gold); color: #fff !important; transition: all 0.3s ease; text-shadow: none !important; }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .wa-float { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: #25d366; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3); z-index: 9990; transition: all 0.3s ease; }
    .wa-float:hover { transform: scale(1.1); }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .input-clean { width: 100%; border: 2px solid #f1f5f9; border-radius: 1.25rem; padding: 1.25rem 1.5rem; outline: none; transition: all 0.3s; background: #f8fafc; font-size: 0.95rem; color: var(--color-green-dark); font-weight: 600; appearance: none; }
    .input-clean:focus { border-color: var(--color-green); background: #fff; box-shadow: 0 0 0 4px rgba(45, 106, 79, 0.1); }
    .swal2-popup { border-radius: 2rem !important; padding: 2rem !important; }
    .swal2-confirm { border-radius: 1rem !important; font-weight: bold !important; padding: 1rem 2rem !important; }
    input[type="date"]::-webkit-calendar-picker-indicator { cursor: pointer; opacity: 0.6; transition: 0.2s; }
    input[type="date"]::-webkit-calendar-picker-indicator:hover { opacity: 1; }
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
            <a href="rezervasyon.php" class="btn-gold px-8 py-3.5 rounded-full shadow-lg">Rezervasyon</a>
        </div>
        <button id="hamburgerBtn" class="hamburger lg:hidden text-3xl focus:outline-none"><i class="fas fa-bars"></i></button>
    </div>
</nav>

<div id="mobileMenu" class="fixed inset-0 z-[100] bg-[var(--color-green-dark)]/95 backdrop-blur-xl flex flex-col items-center justify-center">
    <button id="closeMobileBtn" class="absolute top-8 right-8 text-white text-4xl hover:text-[var(--color-gold)] transition-colors"><i class="fas fa-times"></i></button>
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
        <a href="rezervasyon.php" class="bg-[var(--color-green)] text-white py-4 rounded-2xl hover:bg-[var(--color-green-dark)] transition-colors w-full text-center mt-2 shadow-xl shadow-[var(--color-green)]/30"><i class="fas fa-calendar-check mr-2"></i> Rezervasyon Yap</a>
    </div>
</div>

<header class="relative w-full h-[55vh] min-h-[450px] flex flex-col justify-center overflow-hidden pb-10">
    <div class="hero-slider">
        <?php foreach ($heroImages as $index => $img): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= clean($img) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 px-6 max-w-7xl mx-auto w-full mt-24 text-center">
        <h1 class="text-6xl md:text-8xl font-bold text-white mb-6 serif-text drop-shadow-2xl">Rezervasyon</h1>
        <div class="text-white/80 font-bold tracking-widest text-xs uppercase flex items-center justify-center gap-3 drop-shadow-md">
            <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors">Ana Sayfa</a>
            <i class="fas fa-chevron-right text-[10px] text-[var(--color-gold)]"></i>
            <span class="text-white">Rezervasyon</span>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 py-20 -mt-20 relative z-20">
    <div class="bg-white rounded-[3rem] shadow-2xl border border-gray-100 overflow-hidden flex flex-col lg:flex-row">
        <div class="lg:w-5/12 bg-[var(--color-green-dark)] p-12 md:p-16 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1542315000-08c32ec84113?q=80&w=800')] bg-cover bg-center opacity-10"></div>
            <div class="relative z-10">
                <div class="text-xs font-black text-[var(--color-gold)] uppercase tracking-widest mb-4">GÜVENLİ İŞLEM</div>
                <h2 class="text-4xl font-bold serif-text mb-6">Sizi Bekliyoruz</h2>
                <p class="text-white/70 leading-relaxed mb-12">Formu doldurarak ön talebinizi oluşturun. Müşteri temsilcilerimiz müsaitlik durumunu kontrol edip onay süreci için en kısa sürede dönüş yapacaktır.</p>
                <div class="space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center text-[var(--color-gold)]"><i class="fas fa-check-circle"></i></div>
                        <div class="font-medium text-white/90">Gizli ücret yok</div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center text-[var(--color-gold)]"><i class="fas fa-shield-alt"></i></div>
                        <div class="font-medium text-white/90">%100 Güvenli rezervasyon</div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center text-[var(--color-gold)]"><i class="fas fa-headset"></i></div>
                        <div class="font-medium text-white/90">7/24 Kesintisiz destek</div>
                    </div>
                </div>
            </div>
            <div class="relative z-10 mt-16 pt-10 border-t border-white/10">
                <p class="text-sm text-white/50">Sorularınız için bizimle WhatsApp üzerinden doğrudan iletişime geçebilirsiniz.</p>
                <a href="https://wa.me/<?= $whatsappNumber ?>" class="mt-4 inline-flex items-center gap-2 text-[var(--color-gold)] font-bold hover:text-white transition-colors"><i class="fab fa-whatsapp text-lg"></i> <?= clean($settings['contact_phone'] ?? 'WhatsApp Destek') ?></a>
            </div>
        </div>

        <div class="lg:w-7/12 p-12 md:p-16 bg-[#fdfcf9]">
            <h3 class="text-3xl font-bold text-[var(--color-green-dark)] serif-text mb-8">Rezervasyon Detayları</h3>
            
            <form id="reservationForm" class="space-y-6">
                <input type="hidden" name="form_type" value="reservation">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div>
                    <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Konaklayacağınız Tesis <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i class="fas fa-home absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <select name="bungalow_id" id="bungalowSelect" class="input-clean pl-12" required>
                            <option value="">Lütfen Tesis Seçin</option>
                            <?php foreach ($bungalows as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= $selected_bungalow === $b['id'] ? 'selected' : '' ?>><?= clean($b['title']) ?> (<?= $b['capacity'] ?> Kişilik)</option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-chevron-down absolute right-5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"></i>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Giriş Tarihi <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="date" name="check_in" id="checkIn" class="input-clean" required min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Çıkış Tarihi <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="date" name="check_out" id="checkOut" class="input-clean" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Yetişkin</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="number" name="adults" min="1" value="2" class="input-clean pl-12" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-2">Çocuk</label>
                        <div class="relative">
                            <i class="fas fa-child absolute left-5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="number" name="children" min="0" value="0" class="input-clean pl-12" required>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-6 mt-8">
                    <h4 class="text-xl font-bold text-[var(--color-green-dark)] serif-text mb-6">İletişim Bilgileriniz</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <input type="text" name="name" value="<?= isset($_SESSION['user_name']) ? clean($_SESSION['user_name']) : '' ?>" placeholder="Adınız Soyadınız *" class="input-clean" required>
                        </div>
                        <div>
                            <input type="text" name="phone" placeholder="Telefon Numaranız *" class="input-clean" required>
                        </div>
                    </div>
                    <div>
                        <input type="email" name="email" placeholder="E-Posta Adresiniz" class="input-clean mb-6">
                    </div>
                    <div>
                        <textarea name="note" rows="3" placeholder="Özel bir isteğiniz veya notunuz var mı?" class="input-clean resize-none"></textarea>
                    </div>
                </div>

                <div class="bg-[var(--color-green-dark)]/5 p-6 rounded-2xl flex justify-between items-center mb-8 border border-[var(--color-green-dark)]/10">
                    <div>
                        <div class="text-xs font-black uppercase tracking-widest text-gray-500 mb-1">Tahmini Toplam Tutar</div>
                        <div class="text-sm text-gray-400 font-medium">Seçimlerinize göre otomatik hesaplanır</div>
                    </div>
                    <div class="text-4xl font-black text-[var(--color-green-dark)]" id="priceDisplay">0 ₺</div>
                </div>

                <button type="submit" class="w-full bg-[var(--color-gold)] text-white py-5 rounded-2xl font-black text-lg hover:bg-[var(--color-gold-hover)] transition-all shadow-xl shadow-[var(--color-gold)]/30 flex items-center justify-center gap-3">
                    Ön Talep Oluştur <i class="fas fa-arrow-right text-sm"></i>
                </button>
            </form>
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

<a href="https://wa.me/<?= $whatsappNumber ?>" class="wa-float" target="_blank"><i class="fab fa-whatsapp"></i></a>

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

const bungalowPrices = {
    <?php foreach($bungalows as $b) { echo $b['id'] . ': ' . $b['price'] . ', '; } ?>
};

function calculatePrice() {
    const bungalowId = document.getElementById('bungalowSelect').value;
    const checkIn = document.getElementById('checkIn').value;
    const checkOut = document.getElementById('checkOut').value;
    const priceDisplay = document.getElementById('priceDisplay');
    
    if (bungalowId && checkIn && checkOut) {
        const inDate = new Date(checkIn);
        const outDate = new Date(checkOut);
        
        if (outDate > inDate) {
            const diffTime = Math.abs(outDate - inDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            const pricePerNight = bungalowPrices[bungalowId] || 0;
            const total = diffDays * pricePerNight;
            priceDisplay.innerHTML = new Intl.NumberFormat('tr-TR').format(total) + ' ₺';
        } else {
            priceDisplay.innerHTML = '0 ₺';
        }
    } else {
        priceDisplay.innerHTML = '0 ₺';
    }
}

document.getElementById('bungalowSelect').addEventListener('change', calculatePrice);
document.getElementById('checkIn').addEventListener('change', calculatePrice);
document.getElementById('checkOut').addEventListener('change', calculatePrice);

const resForm = document.getElementById('reservationForm');
resForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = e.target.querySelector('button');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> İşleniyor...';
    btn.disabled = true;
    
    const formData = new FormData(resForm);
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Talebiniz Alındı!',
                text: data.message,
                confirmButtonText: 'Tamam',
                confirmButtonColor: '#d4af37',
                background: '#fdfbf7'
            }).then(() => {
                resForm.reset();
                document.getElementById('priceDisplay').innerHTML = '0 ₺';
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: data.message,
                confirmButtonText: 'Tamam',
                confirmButtonColor: '#1b3c2d',
                background: '#fdfbf7'
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'Bağlantı Hatası!',
            text: 'Sunucuyla iletişim kurulamadı.',
            confirmButtonText: 'Tamam',
            confirmButtonColor: '#1b3c2d',
            background: '#fdfbf7'
        });
    }
    btn.innerHTML = originalText;
    btn.disabled = false;
});

document.addEventListener('DOMContentLoaded', () => { calculatePrice(); });
</script>
</body>
</html>