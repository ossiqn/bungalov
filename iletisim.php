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
    $fullname = clean($_POST['fullname'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $message = clean($_POST['message'] ?? '');
    if (empty($fullname) || empty($email) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Lütfen zorunlu alanları doldurun.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (fullname, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fullname, $email, $subject, $message]);
        echo json_encode(['status' => 'success', 'message' => 'Mesajınız başarıyla iletildi!']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'success', 'message' => 'Mesajınız alındı (Simülasyon Aktif).']);
    }
    exit;
}
if (isset($_GET['logout'])) {
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    header("Location: iletisim.php");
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
    $stmt = $pdo->query("SELECT image_url FROM hero_slides WHERE is_active = 1 AND page_slug = 'iletisim' ORDER BY sort_order ASC");
    $heroImages = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}
if (empty($heroImages)) {
    $heroImages = ['https://images.unsplash.com/photo-1510798831971-661eb04b3739?q=80&w=1600'];
}
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
$mapIframe = $settings['map_iframe_url'] ?? 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d193309.28475276326!2d30.15545277562095!3d40.70222045543781!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14ccb2b467ec6a11%3A0xc4207da8dc3a73c1!2sSapanca%2C%20Sakarya!5e0!3m2!1str!2str!4v1714000000000!5m2!1str!2str';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>İletişim | <?= $siteTitle ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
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
    .hero-overlay { position: absolute; inset: 0; background: linear-gradient(135deg, rgba(17, 37, 28, 0.9) 0%, rgba(17, 37, 28, 0.4) 50%, rgba(17, 37, 28, 0.8) 100%); z-index: 1; }
    .btn-gold { background-color: var(--color-gold); color: #fff !important; transition: all 0.3s ease; text-shadow: none !important; }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .wa-float { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: #25d366; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3); z-index: 9990; transition: all 0.3s ease; }
    .wa-float:hover { transform: scale(1.1); }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .contact-box { background: #ffffff; border-radius: 3rem; box-shadow: 0 25px 50px rgba(27, 60, 45, 0.08); padding: 4rem; position: relative; z-index: 20; margin-top: -8rem; border: 1px solid rgba(27, 60, 45, 0.05); }
    .input-clean { width: 100%; border: 2px solid #f1f5f9; border-radius: 1.25rem; padding: 1.25rem 1.5rem; outline: none; transition: all 0.3s; background: #f8fafc; font-size: 0.95rem; color: var(--color-green-dark); font-weight: 500; }
    .input-clean:focus { border-color: var(--color-green); background: #fff; box-shadow: 0 0 0 4px rgba(45, 106, 79, 0.1); }
    .icon-wrapper { width: 4rem; height: 4rem; border-radius: 1.25rem; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; transition: transform 0.3s ease; }
    .contact-item:hover .icon-wrapper { transform: scale(1.1); }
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
            <a href="iletisim.php" class="text-[var(--color-gold)] transition-colors">İletişim</a>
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
        <a href="iletisim.php" class="text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">İletişim</a>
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

<header class="relative w-full h-[65vh] min-h-[500px] flex flex-col justify-center overflow-hidden pb-16">
    <div class="hero-slider">
        <?php foreach ($heroImages as $index => $img): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= clean($img) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 px-6 max-w-7xl mx-auto w-full mt-24 text-center">
        <h1 class="text-6xl md:text-8xl font-bold text-white mb-6 serif-text drop-shadow-2xl">Bize <span class="text-[var(--color-gold)] italic">Ulaşın</span></h1>
        <div class="text-white/90 font-bold tracking-widest text-xs uppercase flex items-center justify-center gap-3 drop-shadow-md">
            <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors">Ana Sayfa</a>
            <i class="fas fa-chevron-right text-[10px] text-[var(--color-gold)]"></i>
            <span class="text-white">İletişim</span>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 mb-32">
    <div class="contact-box">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-16">
            
            <div class="lg:col-span-5 flex flex-col justify-center">
                <div class="text-xs font-black text-[var(--color-green)] uppercase tracking-widest mb-4">İLETİŞİM BİLGİLERİ</div>
                <h2 class="text-4xl font-bold text-[var(--color-green-dark)] serif-text mb-8">Sizi Bekliyoruz</h2>
                <p class="text-gray-500 mb-12 leading-relaxed">Özel istekleriniz, rezervasyon detayları veya her türlü sorunuz için ekibimiz 7/24 hizmetinizde.</p>
                
                <div class="space-y-8">
                    <div class="flex items-start gap-5 contact-item">
                        <div class="icon-wrapper bg-green-50 text-[var(--color-green)]"><i class="fas fa-map-marked-alt"></i></div>
                        <div>
                            <h4 class="font-bold text-lg text-gray-800 mb-1">Adresimiz</h4>
                            <p class="text-gray-500 font-medium"><?= clean($settings['contact_address'] ?? 'Sapanca, Sakarya / Türkiye') ?></p>
                        </div>
                    </div>
                    
                    <div class="flex items-start gap-5 contact-item">
                        <div class="icon-wrapper bg-amber-50 text-[var(--color-gold)]"><i class="fas fa-phone-alt"></i></div>
                        <div>
                            <h4 class="font-bold text-lg text-gray-800 mb-1">Telefon & WhatsApp</h4>
                            <p class="text-gray-500 font-medium"><?= clean($settings['contact_phone'] ?? '+90 555 000 00 00') ?><br><?= $whatsappNumber ?></p>
                        </div>
                    </div>
                    
                    <div class="flex items-start gap-5 contact-item">
                        <div class="icon-wrapper bg-blue-50 text-blue-500"><i class="fas fa-envelope-open-text"></i></div>
                        <div>
                            <h4 class="font-bold text-lg text-gray-800 mb-1">E-Posta</h4>
                            <p class="text-gray-500 font-medium"><?= clean($settings['contact_email'] ?? 'info@ossiqn.com') ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="lg:col-span-7">
                <div class="bg-gray-50/50 rounded-[2.5rem] p-10 border border-gray-100">
                    <h3 class="text-2xl font-bold text-[var(--color-green-dark)] serif-text mb-8">Bir Mesaj Bırakın</h3>
                    <form id="contactForm" class="space-y-5">
                        <input type="hidden" name="form_type" value="contact">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <input type="text" name="fullname" placeholder="Adınız Soyadınız" class="input-clean" required>
                            <input type="email" name="email" placeholder="E-Posta Adresiniz" class="input-clean" required>
                        </div>
                        <input type="text" name="subject" placeholder="Hangi konuda yazıyorsunuz?" class="input-clean" required>
                        <textarea name="message" rows="5" placeholder="Mesajınızı buraya bırakın..." class="input-clean resize-none" required></textarea>
                        <button type="submit" class="w-full bg-[var(--color-green-dark)] text-white py-5 rounded-2xl font-black text-lg hover:bg-[var(--color-green)] transition-all shadow-xl shadow-[var(--color-green)]/20 flex items-center justify-center gap-3">
                            <span>Gönderiyi İlet</span>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
            
        </div>
    </div>
    
    <div class="mt-20 reveal">
        <div class="w-full h-[500px] rounded-[3rem] overflow-hidden shadow-2xl border-4 border-white">
            <iframe src="<?= $mapIframe ?>" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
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
const slides = document.querySelectorAll('.hero-slide');
let currentSlide = 0;

window.addEventListener('scroll', () => {
    if (window.scrollY > 20) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');
    
    document.querySelectorAll('.reveal').forEach(el => {
        if (el.getBoundingClientRect().top < window.innerHeight - 100) el.classList.add('active');
    });
});

if(slides.length > 1) {
    setInterval(() => {
        slides[currentSlide].classList.remove('active');
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add('active');
    }, 6000);
}

hamburgerBtn.addEventListener('click', () => {
    mobileMenu.classList.add('active');
    document.body.style.overflow = 'hidden';
});

closeMobileBtn.addEventListener('click', () => {
    mobileMenu.classList.remove('active');
    document.body.style.overflow = 'auto';
});

const contactForm = document.getElementById('contactForm');
if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = e.target.querySelector('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...';
        btn.disabled = true;
        const formData = new FormData(contactForm);
        try {
            const res = await fetch('', { method: 'POST', body: formData });
            const data = await res.json();
            alert(data.message);
            if (data.status === 'success') contactForm.reset();
        } catch (err) {
            alert('Bağlantı hatası.');
        }
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => { window.dispatchEvent(new Event('scroll')); }, 100);
});
</script>
</body>
</html>