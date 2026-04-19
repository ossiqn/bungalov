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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_action'])) {
    header('Content-Type: application/json');
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz güvenlik anahtarı.']);
        exit;
    }
    if ($_POST['user_action'] === 'review') {
        if (!isset($_SESSION['user_logged_in'])) {
            echo json_encode(['status' => 'error', 'message' => 'Değerlendirme yapmak için giriş yapmalısınız.']);
            exit;
        }
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = clean($_POST['comment'] ?? '');
        if ($rating < 1 || $rating > 5 || empty($comment)) {
            echo json_encode(['status' => 'error', 'message' => 'Lütfen geçerli bir puan ve yorum girin.']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO reviews (user_id, rating, comment, is_approved) VALUES (?, ?, ?, 0)");
        if ($stmt->execute([$_SESSION['user_id'], $rating, $comment])) {
            echo json_encode(['status' => 'success', 'message' => 'Değerlendirmeniz onay için gönderildi.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Bir hata oluştu.']);
        }
        exit;
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    header("Location: index.php");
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
    $stmt = $pdo->query("SELECT image_url FROM hero_slides WHERE is_active = 1 AND page_slug = 'index' ORDER BY sort_order ASC");
    $heroImages = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}
if (empty($heroImages)) {
    $heroImages = ['https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?w=1600&q=80'];
}
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
}
$deal = null;
try {
    $stmt = $pdo->query("SELECT * FROM bungalows WHERE is_active = 1 AND is_featured = 1 ORDER BY RAND() LIMIT 1");
    $deal = $stmt->fetch();
} catch (Exception $e) {
}
$featuredBungalows = [];
try {
    $stmt = $pdo->query("SELECT b.*, c.name as category_name FROM bungalows b LEFT JOIN categories c ON b.category_id = c.id WHERE b.is_active = 1 AND b.is_featured = 1 ORDER BY b.id DESC LIMIT 3");
    $featuredBungalows = $stmt->fetchAll();
} catch (Exception $e) {
}
$reviews = [];
try {
    $stmt = $pdo->query("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.is_approved = 1 ORDER BY r.created_at DESC LIMIT 3");
    $reviews = $stmt->fetchAll();
} catch (Exception $e) {
}
$stats = [
    'total_bungalows' => 0,
    'happy_customers' => 0,
    'experience_years' => (int)($settings['experience_years'] ?? 1),
    'avg_rating' => 5.0
];
try {
    $countStmt = $pdo->query("SELECT COUNT(*) FROM bungalows WHERE is_active = 1");
    $stats['total_bungalows'] = (int)$countStmt->fetchColumn();
    $resStmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'approved' OR status = 'completed'");
    $stats['happy_customers'] = (int)$resStmt->fetchColumn();
    $ratingStmt = $pdo->query("SELECT AVG(rating) FROM reviews WHERE is_approved = 1");
    $avg = round((float)$ratingStmt->fetchColumn(), 1);
    if($avg > 0) $stats['avg_rating'] = $avg;
} catch (Exception $e) {
}
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
$siteTitle = clean($settings['site_title'] ?? 'Ossiqn Bungalov');
$logoParts = explode(' ', $siteTitle, 2);
$logoFirst = $logoParts[0] ?? 'Ossiqn';
$logoSecond = $logoParts[1] ?? 'Bungalov';
$siteDesc = clean($settings['site_description'] ?? 'Şehir gürültüsünden uzaklaşın, doğayla iç içe, konforlu bungalovlarımızda unutulmaz anlar yaşayın.');
$currentUrl = "http" . (isset($_SERVER['HTTPS']) ? "s" : "") . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $siteTitle ?> | Lüks Konaklama Deneyimi</title>
<meta name="description" content="<?= $siteDesc ?>">
<meta name="keywords" content="bungalov, lüks bungalov, doğa tatili, bungalov kiralama, havuzlu bungalov, jakuzili bungalov">
<meta name="author" content="<?= $siteTitle ?>">
<meta property="og:title" content="<?= $siteTitle ?> | Lüks Konaklama">
<meta property="og:description" content="<?= $siteDesc ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $currentUrl ?>">
<meta property="og:image" content="<?= clean($heroImages[0]) ?>">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    .hero-slider { position: absolute; inset: 0; z-index: 0; }
    .hero-slide {
        position: absolute; inset: 0; opacity: 0;
        background-size: cover; background-position: center;
        transform: scale(1.05); transition: opacity 1.5s ease, transform 6s ease;
    }
    .hero-slide.active { opacity: 1; transform: scale(1); }
    .hero-overlay {
        position: absolute; inset: 0;
        background: linear-gradient(to right, rgba(17, 37, 28, 0.85), rgba(17, 37, 28, 0.4));
        z-index: 1;
    }
    .btn-gold {
        background-color: var(--color-gold);
        color: #fff !important;
        transition: all 0.3s ease;
        text-shadow: none !important;
    }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .card-hover { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .card-hover:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(27, 60, 45, 0.08); }
    .wa-float {
        position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px;
        background: #25d366; color: white; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 30px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3);
        z-index: 9990; transition: all 0.3s ease;
    }
    .wa-float:hover { transform: scale(1.1); }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .filter-panel-home {
        background: #ffffff;
        border-radius: 2rem;
        box-shadow: 0 25px 50px rgba(27, 60, 45, 0.1);
        padding: 1.5rem;
        position: relative;
        z-index: 20;
        margin-top: -3rem;
        border: 1px solid rgba(27, 60, 45, 0.05);
    }
    .input-clean {
        width: 100%; border: 2px solid transparent; border-radius: 1rem;
        padding: 1rem 1.25rem 1rem 2.5rem; outline: none; transition: all 0.3s;
        background: #f8fafc; font-size: 0.95rem; color: var(--color-green-dark); font-weight: 500;
    }
    .input-clean:focus { border-color: var(--color-green); background: #fff; }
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
    .rating-star { color: #e2e8f0; cursor: pointer; transition: color 0.2s; font-size: 1.75rem; }
    .rating-star.active, .rating-star:hover, .rating-star:hover ~ .rating-star { color: var(--color-gold); }
    .swal2-popup { border-radius: 2rem !important; padding: 2rem !important; }
    .swal2-confirm { border-radius: 1rem !important; font-weight: bold !important; padding: 1rem 2rem !important; }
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
        <a href="index.php" class="text-[var(--color-gold)] w-full text-center py-2 border-b border-white/10">Ana Sayfa</a>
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

<header class="relative w-full h-[80vh] min-h-[650px] flex flex-col justify-center overflow-hidden pb-12">
    <div class="hero-slider">
        <?php foreach ($heroImages as $index => $img): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= clean($img) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 px-6 max-w-7xl mx-auto w-full mt-24">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 px-5 py-2 rounded-full border border-white/20 text-white/90 text-xs font-bold tracking-widest uppercase mb-8 backdrop-blur-md bg-white/10">
                <i class="fas fa-map-marker-alt text-[var(--color-gold)]"></i> Doğanın Kalbinde
            </div>
            <h1 class="text-6xl md:text-8xl font-bold text-white mb-8 leading-[1.1] serif-text drop-shadow-2xl">
                Hayalinizdeki <br><span class="text-[var(--color-gold)] italic">Bungalov Tatili</span> <br>Sizi Bekliyor
            </h1>
            <p class="text-xl md:text-2xl text-white/90 font-light mb-12 leading-relaxed max-w-2xl drop-shadow-md"><?= $siteDesc ?></p>
        </div>
    </div>
</header>

<div class="max-w-7xl mx-auto px-6 relative z-30">
    <div class="filter-panel-home">
        <form action="bungalovlar.php" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div class="md:col-span-1">
                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 pl-2">İsim İle Ara</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" class="input-clean pl-10" placeholder="Tesis adı...">
                </div>
            </div>
            <div class="md:col-span-1">
                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 pl-2">Kategori</label>
                <div class="relative">
                    <i class="fas fa-layer-group absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <select name="category" class="input-clean pl-10 appearance-none">
                        <option value="">Tüm Kategoriler</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= clean($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="md:col-span-1">
                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 pl-2">Kapasite</label>
                <div class="relative">
                    <i class="fas fa-users absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <select name="capacity" class="input-clean pl-10 appearance-none">
                        <option value="">Tümü</option>
                        <option value="2">2 Kişilik</option>
                        <option value="4">4 Kişilik</option>
                        <option value="6">6+ Kişilik</option>
                    </select>
                </div>
            </div>
            <div class="md:col-span-1">
                <label class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2 pl-2">Max Fiyat</label>
                <div class="relative">
                    <i class="fas fa-lira-sign absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="number" name="price_max" class="input-clean pl-10" placeholder="Sınırsız">
                </div>
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="w-full bg-[var(--color-green-dark)] text-white py-3.5 rounded-xl font-black tracking-wide hover:bg-[var(--color-green)] transition-all shadow-lg flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i> Hemen Bul
                </button>
            </div>
        </form>
    </div>
</div>

<section class="bg-[var(--color-green-dark)] py-20 mt-16 relative z-20">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 divide-x divide-white/10">
            <div class="text-center px-4 reveal">
                <div class="text-4xl md:text-5xl font-black text-[var(--color-gold)] mb-2"><?= $stats['total_bungalows'] ?>+</div>
                <div class="text-white/60 font-bold text-sm tracking-widest uppercase">Bungalov</div>
            </div>
            <div class="text-center px-4 reveal">
                <div class="text-4xl md:text-5xl font-black text-[var(--color-gold)] mb-2"><?= number_format($stats['happy_customers'], 0, ',', '.') ?>+</div>
                <div class="text-white/60 font-bold text-sm tracking-widest uppercase">Mutlu Misafir</div>
            </div>
            <div class="text-center px-4 reveal">
                <div class="text-4xl md:text-5xl font-black text-[var(--color-gold)] mb-2"><?= $stats['experience_years'] ?>+</div>
                <div class="text-white/60 font-bold text-sm tracking-widest uppercase">Yıllık Deneyim</div>
            </div>
            <div class="text-center px-4 reveal">
                <div class="text-4xl md:text-5xl font-black text-[var(--color-gold)] mb-2"><?= $stats['avg_rating'] ?></div>
                <div class="text-white/60 font-bold text-sm tracking-widest uppercase">Ortalama Puan</div>
            </div>
        </div>
    </div>
</section>

<?php if ($deal): ?>
<section class="max-w-7xl mx-auto px-6 py-20 reveal">
    <div class="bg-white rounded-[3rem] overflow-hidden shadow-2xl border border-gray-100 grid grid-cols-1 lg:grid-cols-2">
        <div class="p-10 md:p-16 flex flex-col justify-center">
            <div class="inline-flex items-center bg-red-50 text-red-600 px-4 py-2 rounded-full text-xs font-black uppercase tracking-widest mb-6 self-start animate-pulse border border-red-100"><i class="fas fa-fire mr-2"></i> Günün Fırsatı</div>
            <h2 class="text-3xl md:text-5xl font-bold text-[var(--color-green-dark)] mb-6 serif-text"><?= clean($deal['title']) ?></h2>
            <p class="text-gray-500 mb-10 leading-relaxed text-lg"><?= clean($deal['description']) ?></p>
            <div class="flex items-end gap-4 mb-10">
                <div class="text-5xl font-black text-[var(--color-green)]"><?= number_format($deal['price'], 0, ',', '.') ?> ₺</div>
                <div class="text-gray-400 mb-1 font-bold">/ gece</div>
            </div>
            <div class="flex gap-4">
                <a href="detail.php?id=<?= $deal['id'] ?>" class="flex-1 text-center bg-[var(--color-green-dark)] text-white py-4 rounded-2xl font-bold hover:bg-[var(--color-green)] transition-all shadow-lg shadow-[var(--color-green-dark)]/20">İncele</a>
                <a href="https://wa.me/<?= $whatsappNumber ?>?text=Merhaba, <?= urlencode($deal['title']) ?> fırsatı için yazıyorum." class="w-14 h-14 bg-[#25d366] text-white rounded-2xl flex items-center justify-center text-2xl hover:bg-[#1ebd5b] transition-all shadow-lg shadow-[#25d366]/30"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        <div class="relative h-64 lg:h-auto">
            <img src="<?= strpos($deal['image_url'], 'http') === 0 ? clean($deal['image_url']) : clean($deal['image_url']) ?>" class="absolute inset-0 w-full h-full object-cover">
        </div>
    </div>
</section>
<?php endif; ?>

<section class="max-w-7xl mx-auto px-6 py-20">
    <div class="text-center mb-20 reveal">
        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Seçilmiş Tesisler</div>
        <h2 class="text-5xl md:text-6xl font-bold text-[var(--color-green-dark)] serif-text mb-6">Öne Çıkan Bungalovlarımız</h2>
        <p class="text-gray-500 text-lg max-w-2xl mx-auto">Her bütçeye ve zevke uygun, doğayla uyumlu ve konforlu seçenekleri inceleyin.</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 mb-16">
        <?php foreach($featuredBungalows as $b): 
            $img = strpos($b['image_url'], 'http') === 0 ? clean($b['image_url']) : clean($b['image_url']);
        ?>
        <div class="card-hover bg-white rounded-[2.5rem] overflow-hidden border border-gray-100 shadow-sm reveal">
            <div class="relative h-72 overflow-hidden">
                <img src="<?= $img ?: 'https://via.placeholder.com/600x400' ?>" class="w-full h-full object-cover transition-transform duration-1000 hover:scale-110">
                <div class="absolute top-5 left-5 bg-[var(--color-gold)] text-white px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-widest shadow-lg"><i class="fas fa-star mr-1"></i> Popüler</div>
                <div class="absolute bottom-5 left-5 bg-white/90 backdrop-blur-md px-4 py-2 rounded-2xl text-xs font-black text-[var(--color-green-dark)] shadow-lg uppercase tracking-wider"><?= clean($b['category_name']) ?></div>
            </div>
            <div class="p-8">
                <div class="flex items-center gap-5 text-sm font-bold text-gray-400 mb-4 bg-gray-50 p-4 rounded-2xl">
                    <span class="flex items-center gap-2"><i class="fas fa-users text-[var(--color-green)] text-lg"></i> <?= $b['capacity'] ?> Kişi</span>
                    <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                    <span class="flex items-center gap-2"><i class="fas fa-bed text-[var(--color-green)] text-lg"></i> <?= $b['bedroom_count'] ?> Yatak</span>
                </div>
                <h3 class="text-2xl font-bold text-[var(--color-green-dark)] mb-8 serif-text leading-snug"><?= clean($b['title']) ?></h3>
                <div class="flex justify-between items-end">
                    <div>
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Gecelik</div>
                        <div class="text-3xl font-black text-[var(--color-green)]"><?= number_format($b['price'], 0, ',', '.') ?> ₺</div>
                    </div>
                    <a href="rezervasyon.php?bungalov_id=<?= $b['id'] ?>" class="w-14 h-14 rounded-full bg-[var(--color-green-dark)] flex items-center justify-center text-white hover:bg-[var(--color-green)] transition-colors shadow-lg"><i class="fas fa-calendar-check"></i></a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="text-center reveal">
        <a href="bungalovlar.php" class="inline-flex items-center justify-center bg-[var(--color-green)] text-white px-10 py-5 rounded-full font-black tracking-wide hover:bg-[var(--color-green-dark)] transition-all shadow-xl shadow-[var(--color-green)]/30 text-lg">
            Tüm Bungalovları Gör <i class="fas fa-arrow-right ml-3"></i>
        </a>
    </div>
</section>

<section class="bg-[var(--color-green-dark)] py-32 relative overflow-hidden">
    <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'#ffffff\' fill-opacity=\'1\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <div class="text-center mb-20 reveal">
            <div class="text-xs font-bold text-[var(--color-gold)] uppercase tracking-widest mb-4">Neden Biz?</div>
            <h2 class="text-5xl md:text-6xl font-bold text-white serif-text">Sizi Mutlu Eden Hizmetler</h2>
            <p class="text-white/60 mt-6 max-w-2xl mx-auto text-lg">Her ayrıntıyı sizin için düşündük. Rahat ve güvenli bir tatil için her şey hazır.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 reveal">
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 p-10 rounded-[2.5rem] text-center hover:bg-white/10 hover:-translate-y-2 transition-all duration-300">
                <div class="w-20 h-20 bg-[var(--color-green)] text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-8 shadow-2xl"><i class="fas fa-tree"></i></div>
                <h3 class="text-2xl font-bold text-white mb-4 serif-text">Doğa ile İç İçe</h3>
                <p class="text-white/60 leading-relaxed">Ormanlık alanda, temiz hava ve sessizlik ortamında dinlenin.</p>
            </div>
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 p-10 rounded-[2.5rem] text-center hover:bg-white/10 hover:-translate-y-2 transition-all duration-300">
                <div class="w-20 h-20 bg-[var(--color-green)] text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-8 shadow-2xl"><i class="fas fa-hot-tub"></i></div>
                <h3 class="text-2xl font-bold text-white mb-4 serif-text">Jakuzili Konfor</h3>
                <p class="text-white/60 leading-relaxed">Tesislerimizde lüks jakuzi ve özel spa imkanları mevcuttur.</p>
            </div>
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 p-10 rounded-[2.5rem] text-center hover:bg-white/10 hover:-translate-y-2 transition-all duration-300">
                <div class="w-20 h-20 bg-[var(--color-green)] text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-8 shadow-2xl"><i class="fas fa-shield-alt"></i></div>
                <h3 class="text-2xl font-bold text-white mb-4 serif-text">Güvenli Çevre</h3>
                <p class="text-white/60 leading-relaxed">7/24 güvenlik kamerası ve tam aydınlatma ile güvendesiniz.</p>
            </div>
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 p-10 rounded-[2.5rem] text-center hover:bg-white/10 hover:-translate-y-2 transition-all duration-300">
                <div class="w-20 h-20 bg-[var(--color-green)] text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-8 shadow-2xl"><i class="fas fa-paw"></i></div>
                <h3 class="text-2xl font-bold text-white mb-4 serif-text">Evcil Hayvan</h3>
                <p class="text-white/60 leading-relaxed">Seçili tesislerimizde evcil hayvanlarınızı sevgiyle ağırlıyoruz.</p>
            </div>
        </div>
    </div>
</section>

<section id="hakkimizda" class="max-w-7xl mx-auto px-6 py-32 border-b border-gray-100">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center">
        <div class="reveal">
            <div class="text-xs font-black text-[var(--color-green)] uppercase tracking-widest mb-4">HİKAYEMİZ</div>
            <h2 class="text-4xl md:text-5xl font-bold text-[var(--color-green-dark)] serif-text mb-8 leading-[1.2]">Doğayla Tasarlanan Bir Deneyim</h2>
            <p class="text-gray-500 text-lg leading-relaxed mb-8">Yıllar önce küçük bir hayalle başladığımız yolculuk, bugün binlerce mutlu misafir ve onlarca lüks bungalov ile devam ediyor. Doğanın kucağında, şehrin gürültüsünden uzakta, gerçek dinlenmenin mümkün olduğunu gösterdik.</p>
            <a href="hakkimizda.php" class="inline-flex items-center justify-center bg-[var(--color-green-dark)] text-white px-8 py-4 rounded-full font-bold hover:bg-[var(--color-green)] transition-all shadow-lg shadow-[var(--color-green-dark)]/20">Daha Fazla Bilgi <i class="fas fa-arrow-right ml-2"></i></a>
        </div>
        <div class="grid grid-cols-2 gap-4 reveal">
            <img src="https://images.unsplash.com/photo-1587061949409-02df41d5e562?q=80&w=600" class="w-full h-72 object-cover rounded-[2rem] shadow-xl mt-12">
            <img src="https://images.unsplash.com/photo-1510798831971-661eb04b3739?q=80&w=600" class="w-full h-72 object-cover rounded-[2rem] shadow-xl">
        </div>
    </div>
</section>

<section id="yorumlar" class="max-w-7xl mx-auto px-6 py-32 bg-[#fdfcf9] rounded-[4rem] my-16 shadow-sm border border-gray-100">
    <div class="text-center mb-20 reveal">
        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Gerçek Deneyimler</div>
        <h2 class="text-5xl md:text-6xl font-bold text-[var(--color-green-dark)] serif-text mb-8">Misafir Yorumları</h2>
        <?php if(isset($_SESSION['user_logged_in'])): ?>
            <button onclick="openModal('reviewModal')" class="bg-[var(--color-gold)] text-white px-10 py-4 rounded-full font-bold hover:bg-[var(--color-gold-hover)] transition-all shadow-lg shadow-[var(--color-gold)]/30 text-lg"><i class="fas fa-star mr-2"></i> Deneyiminizi Paylaşın</button>
        <?php else: ?>
            <p class="text-gray-500 mb-6 text-lg">Yorum yapmak için üye olmanız gerekmektedir.</p>
            <a href="giris.php" class="inline-flex items-center bg-[var(--color-green-dark)] text-white px-10 py-4 rounded-full font-bold hover:bg-[var(--color-green)] transition-colors shadow-lg"><i class="fas fa-sign-in-alt mr-2"></i> Giriş Yap</a>
        <?php endif; ?>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 reveal">
        <?php foreach ($reviews as $r): ?>
        <div class="bg-white p-10 rounded-[2.5rem] shadow-lg shadow-gray-200/30 border border-gray-50 relative overflow-hidden group">
            <div class="absolute -right-6 -top-6 text-9xl text-[var(--color-gold)] opacity-5 group-hover:scale-110 transition-transform duration-500"><i class="fas fa-quote-right"></i></div>
            <div class="flex items-center gap-5 mb-8 relative z-10">
                <div class="w-14 h-14 bg-[var(--color-green-dark)] rounded-2xl flex items-center justify-center text-xl font-black text-white shadow-md">
                    <?= strtoupper(substr($r['name'], 0, 1)) ?>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 text-lg"><?= clean($r['name']) ?></h4>
                    <div class="text-[var(--color-gold)] text-sm mt-1">
                        <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                    </div>
                </div>
            </div>
            <p class="text-gray-600 leading-relaxed text-lg relative z-10 font-medium">"<?= clean($r['comment']) ?>"</p>
        </div>
        <?php endforeach; ?>
        <?php if(empty($reviews)): ?>
            <div class="col-span-full text-center text-gray-400 font-bold py-16 bg-white rounded-[3rem] border border-dashed border-gray-300">
                <i class="far fa-comment-dots text-5xl mb-4"></i><br>
                Henüz onaylanmış bir değerlendirme bulunmuyor.
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="max-w-7xl mx-auto px-6 py-32">
    <div class="bg-white rounded-[3rem] p-10 md:p-20 shadow-2xl border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-12 reveal relative overflow-hidden">
        <div class="absolute -right-20 -top-20 w-96 h-96 bg-[var(--color-green)] opacity-5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 max-w-2xl">
            <div class="text-xs font-black text-[var(--color-green)] uppercase tracking-widest mb-4">BİZİMLE İLETİŞİME GEÇİN</div>
            <h2 class="text-4xl md:text-5xl font-bold text-[var(--color-green-dark)] serif-text mb-6">Hayalinizdeki Tatili Planlayalım</h2>
            <p class="text-gray-500 text-lg leading-relaxed mb-10">Özel istekleriniz veya sorularınız için ekibimiz her zaman yanınızda. Sistem üzerinden hemen rezervasyon yapın veya WhatsApp üzerinden bize ulaşarak bilgi alın.</p>
            <div class="flex flex-col sm:flex-row gap-5">
                <a href="iletisim.php" class="bg-[var(--color-gold)] text-white px-8 py-4 rounded-full font-bold hover:bg-[var(--color-gold-hover)] text-center transition-colors shadow-lg">Bize Ulaşın</a>
                <a href="https://wa.me/<?= $whatsappNumber ?>" class="border-2 border-[var(--color-green-dark)] text-[var(--color-green-dark)] px-8 py-4 rounded-full font-bold hover:bg-[var(--color-green-dark)] hover:text-white text-center transition-colors"><i class="fab fa-whatsapp mr-2"></i> WhatsApp'tan Yaz</a>
            </div>
        </div>
        <div class="relative z-10 hidden md:block">
            <div class="w-32 h-32 bg-[var(--color-green)] text-white rounded-full flex items-center justify-center text-5xl shadow-2xl shadow-[var(--color-green)]/30">
                <i class="fas fa-headset"></i>
            </div>
        </div>
    </div>
</section>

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

<div id="reviewModal" class="modal-overlay">
    <div class="modal-content text-center">
        <button onclick="closeModal('reviewModal')" class="absolute top-6 right-6 text-gray-400 hover:text-[var(--color-green-dark)] transition-colors"><i class="fas fa-times text-2xl"></i></button>
        <div class="w-20 h-20 bg-yellow-50 text-[var(--color-gold)] rounded-full flex items-center justify-center text-3xl mx-auto mb-6 shadow-inner"><i class="fas fa-star"></i></div>
        <h2 class="text-3xl font-bold mb-3 serif-text text-[var(--color-green-dark)]">Değerlendirme Yap</h2>
        <p class="text-gray-500 mb-8">Deneyiminizi diğer misafirlerle paylaşın.</p>
        <form id="reviewForm" class="space-y-5">
            <input type="hidden" name="user_action" value="review">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="rating" id="ratingValue" value="5">
            <div class="flex justify-center gap-3 mb-6" id="starContainer">
                <i class="fas fa-star rating-star active" data-rating="1"></i>
                <i class="fas fa-star rating-star active" data-rating="2"></i>
                <i class="fas fa-star rating-star active" data-rating="3"></i>
                <i class="fas fa-star rating-star active" data-rating="4"></i>
                <i class="fas fa-star rating-star active" data-rating="5"></i>
            </div>
            <textarea name="comment" rows="4" placeholder="Konaklamanız nasıldı?" class="input-clean" required></textarea>
            <button type="submit" class="w-full bg-[var(--color-green-dark)] text-white py-4 rounded-2xl font-black text-lg hover:bg-[var(--color-green)] transition-all shadow-lg shadow-[var(--color-green)]/20 mt-4">Yorumu Gönder</button>
        </form>
    </div>
</div>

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

function openModal(id) { 
    document.getElementById(id).classList.add('active'); 
    document.body.style.overflow = 'hidden';
}

function closeModal(id) { 
    document.getElementById(id).classList.remove('active'); 
    document.body.style.overflow = 'auto';
}

document.querySelectorAll('.rating-star').forEach(star => {
    star.addEventListener('click', (e) => {
        let val = e.target.getAttribute('data-rating');
        document.getElementById('ratingValue').value = val;
        document.querySelectorAll('.rating-star').forEach(s => {
            s.classList.remove('active');
            if (s.getAttribute('data-rating') <= val) s.classList.add('active');
        });
    });
});

const reviewForm = document.getElementById('reviewForm');
if (reviewForm) {
    reviewForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = e.submitter;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...';
        btn.disabled = true;
        const formData = new FormData(reviewForm);
        try {
            const res = await fetch('', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Teşekkürler!',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 2000,
                    background: '#fdfbf7',
                    iconColor: '#d4af37'
                });
                setTimeout(() => { closeModal('reviewModal'); reviewForm.reset(); location.reload(); }, 2000);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: data.message,
                    confirmButtonText: 'Tamam',
                    confirmButtonColor: '#1b3c2d',
                    background: '#fdfbf7'
                });
                btn.innerHTML = originalText;
                btn.disabled = false;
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
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => { window.dispatchEvent(new Event('scroll')); }, 100);
});
</script>
</body>
</html>