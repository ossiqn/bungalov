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
    header("Location: bungalovlar.php");
    exit;
}
$minPrice = 0;
$maxPrice = 50000;
try {
    $stmt = $pdo->query("SELECT MIN(price) as min_p, MAX(price) as max_p FROM bungalows WHERE is_active = 1");
    $priceRange = $stmt->fetch();
    $minPrice = (int)($priceRange['min_p'] ?? 0);
    $maxPrice = (int)($priceRange['max_p'] ?? 50000);
} catch (Exception $e) {
}
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
    $search = isset($_GET['search']) ? clean($_GET['search']) : '';
    $capacity = isset($_GET['capacity']) && $_GET['capacity'] !== '' ? (int)$_GET['capacity'] : null;
    $priceMin = isset($_GET['price_min']) ? (int)$_GET['price_min'] : $minPrice;
    $priceMax = isset($_GET['price_max']) ? (int)$_GET['price_max'] : $maxPrice;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = 9;
    $offset = ($page - 1) * $perPage;
    $where = ['b.is_active = 1'];
    $params = [];
    if ($categoryId !== null) {
        $where[] = 'b.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }
    if ($capacity !== null && $capacity > 0) {
        $where[] = 'b.capacity >= :capacity';
        $params[':capacity'] = $capacity;
    }
    if ($search !== '') {
        $where[] = 'b.title LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }
    $where[] = 'b.price >= :price_min AND b.price <= :price_max';
    $params[':price_min'] = $priceMin;
    $params[':price_max'] = $priceMax;
    $whereStr = 'WHERE ' . implode(' AND ', $where);
    try {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM bungalows b $whereStr");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $params[':limit'] = $perPage;
        $params[':offset'] = $offset;
        $stmt = $pdo->prepare("SELECT b.*, c.name as category_name FROM bungalows b LEFT JOIN categories c ON b.category_id = c.id $whereStr ORDER BY b.is_featured DESC, b.id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $val) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $val);
            }
        }
        $stmt->execute();
        $bungalows = $stmt->fetchAll();
        echo json_encode([
            'bungalows' => $bungalows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Kritik Sorgu Hatası', 'bungalows' => [], 'total' => 0, 'total_pages' => 0]);
    }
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
    $stmt = $pdo->query("SELECT image_url FROM hero_slides WHERE is_active = 1 AND page_slug = 'bungalovlar' ORDER BY sort_order ASC");
    $heroImages = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}
if (empty($heroImages)) {
    $heroImages = ['https://images.unsplash.com/photo-1510798831971-661eb04b3739?q=80&w=1600'];
}
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
}
$whatsappNumber = clean($settings['whatsapp_number'] ?? '');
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
<title>Bungalovlarımız | <?= $siteTitle ?></title>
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
    .hero-overlay { position: absolute; inset: 0; background: linear-gradient(to right, rgba(17, 37, 28, 0.85), rgba(17, 37, 28, 0.4)); z-index: 1; }
    .btn-gold { background-color: var(--color-gold); color: #fff !important; transition: all 0.3s ease; text-shadow: none !important; }
    .btn-gold:hover { background-color: var(--color-gold-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .card-hover { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .card-hover:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(27, 60, 45, 0.08); }
    .wa-float { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: #25d366; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3); z-index: 9990; transition: all 0.3s ease; }
    .wa-float:hover { transform: scale(1.1); }
    .filter-panel { background: white; border-radius: 2rem; box-shadow: 0 20px 50px rgba(27, 60, 45, 0.08); border: 1px solid rgba(27, 60, 45, 0.05); padding: 2rem; position: relative; z-index: 20; margin-top: -5rem; }
    .input-clean { width: 100%; border: 2px solid #f1f5f9; border-radius: 1rem; padding: 1.25rem 1rem 1.25rem 3rem; outline: none; transition: all 0.3s; background: #fff; font-size: 0.95rem; color: var(--color-green-dark); font-weight: 600; }
    .input-clean:focus { border-color: var(--color-green); box-shadow: 0 0 0 4px rgba(45, 106, 79, 0.1); }
    .filter-label { font-size: 0.7rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.75rem; display: block; padding-left: 0.5rem; }
    .loader { border: 3px solid #f1f5f9; border-top: 3px solid var(--color-green); border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    .reveal { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.5, 0, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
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
            <a href="bungalovlar.php" class="text-[var(--color-gold)] transition-colors">Bungalovlar</a>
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
        <a href="bungalovlar.php" class="text-[var(--color-gold)] transition-colors w-full text-center py-2 border-b border-white/10">Bungalovlar</a>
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

<header class="relative w-full h-[55vh] min-h-[450px] flex flex-col justify-center overflow-hidden">
    <div class="hero-slider">
        <?php foreach ($heroImages as $index => $img): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= clean($img) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <div class="hero-overlay"></div>
    <div class="relative z-10 px-6 max-w-7xl mx-auto w-full text-center mt-10">
        <h1 class="text-5xl md:text-7xl font-bold text-white mb-4 serif-text drop-shadow-2xl">Bungalovlarımız</h1>
        <div class="text-white/80 font-medium tracking-widest text-sm uppercase flex items-center justify-center gap-3">
            <a href="index.php" class="hover:text-[var(--color-gold)] transition-colors">Ana Sayfa</a>
            <i class="fas fa-chevron-right text-[10px] text-[var(--color-gold)]"></i>
            <span class="text-white">Bungalovlar</span>
        </div>
    </div>
</header>

<main class="max-w-7xl mx-auto px-6 mb-32">
    <div class="filter-panel">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 items-end">
            <div class="md:col-span-1">
                <span class="filter-label">Arama</span>
                <div class="relative">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" id="searchInput" class="input-clean" placeholder="Bungalov adı...">
                </div>
            </div>
            
            <div class="md:col-span-1">
                <span class="filter-label">Kategori</span>
                <div class="relative">
                    <i class="fas fa-layer-group absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <select id="categorySelect" class="input-clean appearance-none">
                        <option value="">Tüm Kategoriler</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= clean($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                </div>
            </div>
            
            <div class="md:col-span-1">
                <span class="filter-label">Kişi Sayısı</span>
                <div class="relative">
                    <i class="fas fa-users absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <select id="capacitySelect" class="input-clean appearance-none">
                        <option value="">Tümü</option>
                        <option value="2">2 Kişilik</option>
                        <option value="4">4 Kişilik</option>
                        <option value="6">6+ Kişilik</option>
                    </select>
                    <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                </div>
            </div>
            
            <div class="md:col-span-1">
                <span class="filter-label">Max Fiyat (₺)</span>
                <div class="relative">
                    <i class="fas fa-lira-sign absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="number" id="priceSelect" class="input-clean" placeholder="Sınırsız">
                </div>
            </div>
            
            <div class="md:col-span-1 flex gap-2">
                <button onclick="resetFilters()" class="w-14 h-14 bg-gray-100 text-gray-500 rounded-xl flex items-center justify-center hover:bg-gray-200 transition-colors shrink-0" title="Filtreleri Temizle"><i class="fas fa-sync-alt"></i></button>
                <button onclick="fetchBungalows()" class="flex-1 bg-[var(--color-green-dark)] text-white h-14 rounded-xl font-bold tracking-wide hover:bg-[var(--color-green)] transition-all shadow-lg flex items-center justify-center gap-2"><i class="fas fa-search"></i> Ara</button>
            </div>
        </div>
    </div>

    <div class="flex justify-between items-center mt-12 mb-8 border-b border-gray-200 pb-4">
        <div id="resultsCount" class="font-bold text-gray-500 text-sm">Yükleniyor...</div>
    </div>

    <div class="relative min-h-[400px]">
        <div id="loadingOverlay" class="absolute inset-0 bg-[var(--color-bg)]/80 backdrop-blur-sm z-10 flex items-center justify-center rounded-3xl transition-all duration-300">
            <div class="loader"></div>
        </div>
        <div id="bungalovGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10"></div>
    </div>
    
    <div id="pagination" class="flex justify-center flex-wrap gap-2 mt-16"></div>
</main>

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

<section class="max-w-7xl mx-auto px-6 py-32">
    <div class="bg-white rounded-[3rem] p-10 md:p-20 shadow-2xl border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-12 reveal relative overflow-hidden">
        <div class="absolute -right-20 -top-20 w-96 h-96 bg-[var(--color-green)] opacity-5 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 max-w-2xl">
            <h2 class="text-4xl md:text-5xl font-bold text-[var(--color-green-dark)] serif-text mb-6">Hayalinizdeki Tatili Planlayalım</h2>
            <p class="text-gray-500 text-lg leading-relaxed mb-10">Sistem üzerinden hemen rezervasyon yapın veya WhatsApp üzerinden bize ulaşarak bilgi alın.</p>
            <div class="flex flex-col sm:flex-row gap-5">
                <a href="rezervasyon.php" class="bg-[var(--color-gold)] text-white px-8 py-4 rounded-full font-bold hover:bg-[var(--color-gold-hover)] text-center transition-colors shadow-lg"><i class="fas fa-calendar-check mr-2"></i> Hemen Rezervasyon Yap</a>
            </div>
        </div>
        <div class="relative z-10 hidden md:block">
            <div class="w-32 h-32 bg-[var(--color-green)] text-white rounded-full flex items-center justify-center text-6xl shadow-2xl shadow-[var(--color-green)]/30">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>
    </div>
</section>

<footer class="bg-[var(--color-green-dark)] pt-20 pb-10">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-12 border-b border-white/10 pb-16 mb-8">
            <div class="md:col-span-1">
                <a href="index.php" class="text-2xl font-black tracking-tight flex items-center gap-2 mb-6">
                    <span class="text-white"><?= $logoFirst ?></span><span class="text-[var(--color-gold)]"><?= $logoSecond ?></span>
                </a>
                <p class="text-white/60 text-sm leading-relaxed mb-6">Doğanın kalbinde, huzurun tam ortasında. Size en güzel tatil deneyimini sunmak için buradayız.</p>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6 uppercase tracking-widest text-xs">Keşfet</h4>
                <ul class="space-y-3">
                    <li><a href="bungalovlar.php" class="text-[var(--color-gold)] text-sm transition-colors">Tüm Bungalovlar</a></li>
                    <li><a href="hakkimizda.php" class="text-white/60 hover:text-[var(--color-gold)] text-sm transition-colors">Hakkımızda</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6 uppercase tracking-widest text-xs">Kurumsal</h4>
                <ul class="space-y-3">
                    <li><a href="#" class="text-white/60 hover:text-[var(--color-gold)] text-sm transition-colors">Gizlilik Politikası</a></li>
                    <li><a href="#" class="text-white/60 hover:text-[var(--color-gold)] text-sm transition-colors">Kullanım Şartları</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-6 uppercase tracking-widest text-xs">İletişim</h4>
                <ul class="space-y-4">
                    <?php if (!empty($settings['contact_phone'])): ?>
                    <li class="flex items-center gap-3 text-white/60 text-sm"><i class="fas fa-phone text-[var(--color-gold)]"></i> <span><?= clean($settings['contact_phone']) ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($settings['contact_email'])): ?>
                    <li class="flex items-center gap-3 text-white/60 text-sm"><i class="fas fa-envelope text-[var(--color-gold)]"></i> <span><?= clean($settings['contact_email']) ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="text-center text-white/30 text-xs tracking-wide">
            <?= clean($settings['footer_text'] ?? '© 2026 Ossiqn. Tüm hakları saklıdır.') ?>
        </div>
    </div>
</footer>

<a href="https://wa.me/<?= $whatsappNumber ?>" class="wa-float" target="_blank"><i class="fab fa-whatsapp"></i></a>

<script>
let state = { category: '', search: '', capacity: '', priceMin: <?= $minPrice ?>, priceMax: <?= $maxPrice ?>, page: 1 };
let debounceTimer;

const navbar = document.getElementById('navbar');
const slides = document.querySelectorAll('.hero-slide');
const mobileMenu = document.getElementById('mobileMenu');
const hamburgerBtn = document.getElementById('hamburgerBtn');
const closeMobileBtn = document.getElementById('closeMobileBtn');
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

function debounce(func, delay) {
    return function() { clearTimeout(debounceTimer); debounceTimer = setTimeout(() => func.apply(this, arguments), delay); };
}
function formatPrice(num) { return new Intl.NumberFormat('tr-TR').format(num); }

async function fetchBungalows() {
    const overlay = document.getElementById('loadingOverlay');
    overlay.style.opacity = '1';
    overlay.style.visibility = 'visible';
    const params = new URLSearchParams({ ajax: '1', category: state.category, search: state.search, capacity: state.capacity, price_min: state.priceMin, price_max: state.priceMax, page: state.page });
    try {
        const res = await fetch(`?${params.toString()}`);
        const data = await res.json();
        renderList(data.bungalows);
        renderPagination(data.page, data.total_pages);
        document.getElementById('resultsCount').innerHTML = `<span class="text-[var(--color-green-dark)]">${data.total}</span> bungalov bulundu`;
    } catch (e) {
        document.getElementById('bungalovGrid').innerHTML = '<div class="col-span-full text-center py-20 text-red-500 font-bold"><i class="fas fa-exclamation-circle text-4xl mb-4 block"></i> Bağlantı hatası oluştu.</div>';
    }
    overlay.style.opacity = '0';
    setTimeout(() => overlay.style.visibility = 'hidden', 300);
}

function renderList(items) {
    const grid = document.getElementById('bungalovGrid');
    if (!items || items.length === 0) {
        grid.innerHTML = '<div class="col-span-full text-center py-24"><i class="fas fa-home text-6xl text-gray-200 mb-6 block"></i><h3 class="text-2xl font-bold text-[var(--color-green-dark)] serif-text mb-2">Henüz bungalov eklenmedi</h3><p class="text-gray-500">Arama kriterlerinize uygun bir tesis bulamadık.</p></div>';
        return;
    }
    grid.innerHTML = items.map((b, i) => {
        const delay = i * 0.05;
        const img = b.image_url && b.image_url.startsWith('http') ? b.image_url : (b.image_url ? b.image_url : 'https://via.placeholder.com/600x400');
        return `
        <div class="card-hover bg-white rounded-[2rem] overflow-hidden border border-gray-100 shadow-sm" style="animation: fadeInUp 0.6s ease ${delay}s both;">
            <div class="relative h-64 overflow-hidden">
                <img src="${img.replace(/"/g, '&quot;')}" class="w-full h-full object-cover transition-transform duration-700 hover:scale-110">
                ${b.category_name ? `<div class="absolute bottom-4 left-4 bg-white/90 backdrop-blur-md px-3 py-1.5 rounded-lg text-[10px] font-black text-[var(--color-green-dark)] shadow-sm uppercase tracking-wider"><i class="fas fa-map-marker-alt text-[var(--color-gold)] mr-1"></i> ${b.category_name}</div>` : ''}
            </div>
            <div class="p-8">
                <h3 class="text-2xl font-bold text-[var(--color-green-dark)] mb-4 serif-text leading-snug">${b.title.replace(/</g, '&lt;')}</h3>
                <div class="flex items-center gap-4 text-xs font-bold text-gray-500 mb-6">
                    <span class="flex items-center gap-1.5"><i class="fas fa-users text-[var(--color-green)] text-sm"></i> ${b.capacity} Kişi</span>
                    <span class="flex items-center gap-1.5"><i class="fas fa-bed text-[var(--color-green)] text-sm"></i> ${b.bedroom_count} Yatak</span>
                </div>
                <div class="flex justify-between items-center pt-6 border-t border-gray-100">
                    <div class="flex items-baseline gap-1">
                        <div class="text-2xl font-black text-[var(--color-green-dark)]">${formatPrice(b.price)} ₺</div>
                        <div class="text-xs text-gray-400 font-medium">/ gece</div>
                    </div>
                    <a href="detail.php?id=${b.id}" class="px-6 py-2.5 rounded-full bg-[var(--color-green-dark)] text-white text-sm font-bold hover:bg-[var(--color-green)] transition-colors shadow-lg shadow-[var(--color-green-dark)]/20">Detaylar</a>
                </div>
            </div>
        </div>`;
    }).join('');
}

function renderPagination(current, total) {
    const wrap = document.getElementById('pagination');
    if (total <= 1) { wrap.innerHTML = ''; return; }
    let html = '';
    for (let i = 1; i <= total; i++) {
        html += `<button onclick="state.page=${i}; fetchBungalows(); window.scrollTo({top: 400, behavior: 'smooth'});" class="w-12 h-12 rounded-2xl font-black text-lg transition-all shadow-sm ${i === current ? 'bg-[var(--color-green)] text-white shadow-lg shadow-[var(--color-green)]/30 transform -translate-y-1' : 'bg-white text-gray-400 hover:bg-gray-50 border border-gray-100'}">${i}</button>`;
    }
    wrap.innerHTML = html;
}

function resetFilters() {
    state = { category: '', search: '', capacity: '', priceMin: <?= $minPrice ?>, priceMax: <?= $maxPrice ?>, page: 1 };
    document.getElementById('searchInput').value = '';
    document.getElementById('categorySelect').value = '';
    document.getElementById('capacitySelect').value = '';
    document.getElementById('priceSelect').value = '';
    fetchBungalows();
}

document.getElementById('searchInput').addEventListener('input', debounce(function(e) { state.search = e.target.value; state.page = 1; fetchBungalows(); }, 400));
document.getElementById('categorySelect').addEventListener('change', function(e) { state.category = e.target.value; state.page = 1; fetchBungalows(); });
document.getElementById('capacitySelect').addEventListener('change', function(e) { state.capacity = e.target.value; state.page = 1; fetchBungalows(); });
document.getElementById('priceSelect').addEventListener('input', debounce(function(e) { state.priceMax = e.target.value || <?= $maxPrice ?>; state.page = 1; fetchBungalows(); }, 400));

document.addEventListener('DOMContentLoaded', () => {
    fetchBungalows();
    setTimeout(() => { window.dispatchEvent(new Event('scroll')); }, 100);
});
</script>
</body>
</html>