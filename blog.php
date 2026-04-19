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
if (isset($_GET['logout'])) {
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    header("Location: blog.php");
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
$heroImages = [];
try {
    $stmt = $pdo->query("SELECT image_url FROM hero_slides WHERE is_active = 1 AND page_slug = 'blog' ORDER BY sort_order ASC");
    $heroImages = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}
if (empty($heroImages)) {
    $heroImages = ['https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=1600'];
}
$blogCategories = [];
$posts = [];
try {
    $blogCategories = $pdo->query("SELECT * FROM blog_categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
    $posts = $pdo->query("SELECT p.*, c.name as category_name FROM blog_posts p LEFT JOIN blog_categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.created_at DESC")->fetchAll();
} catch (Exception $e) {
    $blogCategories = [
        ['id' => 1, 'name' => 'Bungalov Yaşamı'],
        ['id' => 2, 'name' => 'Doğa Rehberi'],
        ['id' => 3, 'name' => 'Tatil İpuçları']
    ];
}
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
$siteDesc = clean($settings['site_description'] ?? 'Doğanın kalbinde eşsiz bir deneyim.');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blog & Rehber | <?= $siteTitle ?></title>
<meta name="description" content="Tatil ipuçları, doğa rehberi ve bungalov yaşamına dair her şey blogumuzda.">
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
    .hero-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(17, 37, 28, 0.95) 0%, rgba(17, 37, 28, 0.4) 50%, rgba(17, 37, 28, 0.7) 100%); z-index: 1; }
    .btn-gold { background-color: var(--color-gold); color: #fff !important; transition: all 0.3s ease; text-shadow: none !important; }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .wa-float { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: #25d366; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3); z-index: 9990; transition: all 0.3s ease; }
    .wa-float:hover { transform: scale(1.1); }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .blog-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .blog-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(27, 60, 45, 0.08); }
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
            <a href="blog.php" class="text-[var(--color-gold)] transition-colors">Blog</a>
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
        <a href="blog.php" class="text-[var(--color-gold)] w-full text-center py-2 border-b border-white/10">Blog</a>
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

<header class="relative w-full h-[60vh] min-h-[450px] flex flex-col justify-center overflow-hidden pb-10">
    <div class="hero-slider">
        <?php foreach ($heroImages as $index => $img): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= clean($img) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 px-6 max-w-7xl mx-auto w-full mt-24 text-center">
        <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 serif-text drop-shadow-2xl">Blog & Rehber</h1>
        <div class="text-white/80 font-bold tracking-widest text-xs uppercase flex items-center justify-center gap-3 drop-shadow-md">
            <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors">Ana Sayfa</a>
            <i class="fas fa-chevron-right text-[10px] text-[var(--color-gold)]"></i>
            <span class="text-white">Blog</span>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 py-20">
    <div class="flex flex-wrap justify-center gap-3 mb-16 reveal">
        <a href="blog.php" class="px-6 py-2.5 rounded-full font-bold text-sm transition-all bg-[var(--color-green-dark)] text-white shadow-lg shadow-[var(--color-green-dark)]/20">Tümü</a>
        <?php foreach($blogCategories as $cat): ?>
        <a href="#" class="px-6 py-2.5 rounded-full font-bold text-sm transition-all border border-[var(--color-green-dark)] text-[var(--color-green-dark)] hover:bg-[var(--color-green-dark)] hover:text-white">
            <?= clean($cat['name']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if(empty($posts)): ?>
    <div class="w-full flex flex-col items-center justify-center py-20 reveal">
        <i class="fas fa-file-alt text-8xl text-gray-200 mb-6 drop-shadow-sm"></i>
        <h2 class="text-3xl font-bold text-[var(--color-green-dark)] serif-text mb-2">Henüz blog yazısı yok</h2>
        <p class="text-gray-500 font-medium">Yakında doğa, tatil ipuçları ve rehberler eklenecek.</p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 reveal">
        <?php foreach($posts as $p): 
            $img = strpos($p['image_url'], 'http') === 0 ? clean($p['image_url']) : clean($p['image_url']);
        ?>
        <div class="blog-card bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-sm flex flex-col">
            <div class="relative h-64 overflow-hidden">
                <img src="<?= $img ?: 'https://via.placeholder.com/600x400' ?>" class="w-full h-full object-cover transition-transform duration-700 hover:scale-110">
                <?php if(!empty($p['category_name'])): ?>
                <div class="absolute top-5 left-5 bg-white/90 backdrop-blur-md px-4 py-2 rounded-xl text-xs font-black text-[var(--color-green-dark)] shadow-lg uppercase tracking-wider">
                    <?= clean($p['category_name']) ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="p-8 flex-1 flex flex-col">
                <div class="text-xs font-bold text-gray-400 mb-4 flex items-center gap-2">
                    <i class="fas fa-calendar-alt text-[var(--color-gold)]"></i> 
                    <?= date('d.m.Y', strtotime($p['created_at'])) ?>
                </div>
                <h3 class="text-2xl font-bold text-[var(--color-green-dark)] mb-4 serif-text leading-snug">
                    <a href="blog_detay.php?id=<?= $p['id'] ?>" class="hover:text-[var(--color-gold)] transition-colors"><?= clean($p['title']) ?></a>
                </h3>
                <p class="text-gray-500 mb-8 leading-relaxed line-clamp-3 flex-1"><?= clean($p['summary'] ?? substr($p['content'], 0, 120).'...') ?></p>
                <div class="border-t border-gray-100 pt-6 mt-auto">
                    <a href="blog_detay.php?id=<?= $p['id'] ?>" class="inline-flex items-center gap-2 font-bold text-[var(--color-green-dark)] hover:text-[var(--color-gold)] transition-colors">
                        Devamını Oku <i class="fas fa-arrow-right text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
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
                    <li><a href="blog.php" class="text-[var(--color-gold)] transition-colors flex items-center gap-2"><i class="fas fa-angle-right text-[var(--color-gold)]"></i> Blog</a></li>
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

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => { window.dispatchEvent(new Event('scroll')); }, 100);
});
</script>
</body>
</html>