<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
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
function clean($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}
$stats = [
    'bungalows' => 0,
    'pending_res' => 0,
    'unapproved_reviews' => 0,
    'users' => 0
];
try {
    $stats['bungalows'] = $pdo->query("SELECT COUNT(*) FROM bungalows")->fetchColumn();
    $stats['pending_res'] = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
    $stats['unapproved_reviews'] = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    $stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
} catch (Exception $e) {}
$recentReservations = [];
try {
    $recentReservations = $pdo->query("
        SELECT r.*, b.title as bungalow_title 
        FROM reservations r 
        LEFT JOIN bungalows b ON r.bungalow_id = b.id 
        ORDER BY r.created_at DESC LIMIT 5
    ")->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root { --color-admin-bg: #f8fafc; --color-sidebar: #0f172a; --color-primary: #1b3c2d; --color-secondary: #d4af37; }
    body { font-family: 'Inter', sans-serif; background-color: var(--color-admin-bg); color: #334155; overflow-x: hidden; }
    .sidebar { width: 280px; background: var(--color-sidebar); height: 100vh; position: fixed; left: 0; top: 0; z-index: 50; display: flex; flex-direction: column; transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .brand { height: 80px; display: flex; align-items: center; padding: 0 1.5rem; font-size: 1.25rem; font-weight: 800; color: white; border-bottom: 1px solid rgba(255,255,255,0.05); justify-content: space-between; }
    .nav-menu { padding: 1.5rem; flex: 1; overflow-y: auto; }
    .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; font-weight: 600; margin-bottom: 8px; transition: all 0.3s; text-decoration: none; color: #94a3b8; }
    .nav-item:hover { background: rgba(255,255,255,0.05); color: white; }
    .nav-item.active { background: var(--color-primary); color: white; box-shadow: 0 4px 15px rgba(27, 60, 45, 0.3); }
    .badge { background: #ef4444; color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 99px; margin-left: auto; }
    .main-wrapper { margin-left: 280px; min-height: 100vh; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .topbar { height: 80px; background: white; display: flex; align-items: center; justify-content: space-between; padding: 0 2.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 40; }
    .content-area { padding: 2.5rem; }
    .stat-card { background: white; border-radius: 1.5rem; padding: 1.5rem; display: flex; align-items: center; gap: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; transition: transform 0.3s; }
    .stat-card:hover { transform: translateY(-5px); }
    .stat-icon { width: 3.5rem; height: 3.5rem; border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; }
    #sidebarOverlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 45; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
    #sidebarOverlay.active { opacity: 1; visibility: visible; }
    @media (max-width: 1024px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.active { transform: translateX(0); }
        .main-wrapper { margin-left: 0; }
        .topbar { padding: 0 1.5rem; }
        .content-area { padding: 1.5rem; }
    }
</style>
</head>
<body>

<div id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div><i class="fas fa-leaf text-[var(--color-secondary)] mr-2"></i> Ossiqn Admin</div>
        <button class="lg:hidden text-white/50 hover:text-white" onclick="toggleSidebar()"><i class="fas fa-times"></i></button>
    </div>
    <div class="nav-menu">
        <a href="index.php" class="nav-item active"><i class="fas fa-chart-pie w-6 text-center"></i> Dashboard</a>
        <a href="rezervasyonlar.php" class="nav-item">
            <i class="fas fa-calendar-check w-6 text-center"></i> Rezervasyonlar
            <?php if($stats['pending_res'] > 0): ?><span class="badge"><?= $stats['pending_res'] ?></span><?php endif; ?>
        </a>
        <a href="bungalovlar.php" class="nav-item"><i class="fas fa-home w-6 text-center"></i> Bungalovlar</a>
        <a href="kategoriler.php" class="nav-item"><i class="fas fa-tags w-6 text-center"></i> Kategoriler</a>
        <a href="yorumlar.php" class="nav-item">
            <i class="fas fa-star w-6 text-center"></i> Yorumlar
            <?php if($stats['unapproved_reviews'] > 0): ?><span class="badge"><?= $stats['unapproved_reviews'] ?></span><?php endif; ?>
        </a>
        <a href="kullanicilar.php" class="nav-item"><i class="fas fa-users w-6 text-center"></i> Kullanıcılar</a>
        <a href="slider.php" class="nav-item"><i class="fas fa-images w-6 text-center"></i> Slider Yönetimi</a>
        <a href="ayarlar.php" class="nav-item"><i class="fas fa-cog w-6 text-center"></i> Site Ayarları</a>
        <a href="?logout=1" class="nav-item text-red-400 mt-8 hover:text-red-300 hover:bg-red-400/10"><i class="fas fa-sign-out-alt w-6 text-center"></i> Çıkış Yap</a>
    </div>
</aside>

<main class="main-wrapper">
    <header class="topbar">
        <div class="flex items-center gap-4">
            <button class="lg:hidden w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center hover:bg-slate-200 transition-colors" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="font-bold text-xl text-slate-800">Genel Bakış</h1>
        </div>
        <div class="hidden sm:flex items-center gap-4">
            <div class="text-right">
                <div class="font-bold text-sm text-slate-800"><?= clean($_SESSION['admin_user'] ?? 'Yönetici') ?></div>
                <div class="text-xs text-slate-500">Tam Yetkili</div>
            </div>
            <div class="w-10 h-10 bg-[var(--color-primary)] text-white rounded-full flex items-center justify-center text-lg shadow-md">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>
    </header>

    <div class="content-area">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-8 sm:mb-10">
            <div class="stat-card">
                <div class="stat-icon bg-blue-50 text-blue-600"><i class="fas fa-home"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Tesis Sayısı</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['bungalows'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-amber-50 text-amber-500"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Bekleyen Rezrv.</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['pending_res'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-green-50 text-green-500"><i class="fas fa-users"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Kayıtlı Üye</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['users'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-purple-50 text-purple-500"><i class="fas fa-comment-dots"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Yeni Yorum</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['unapproved_reviews'] ?></div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="font-bold text-sm sm:text-lg text-slate-800">Son Rezervasyon Talepleri</h2>
                <a href="rezervasyonlar.php" class="text-xs sm:text-sm font-bold text-[var(--color-primary)] hover:text-[var(--color-secondary)] transition-colors">Tümünü Gör</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[700px]">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[10px] sm:text-xs uppercase tracking-widest border-b border-slate-100">
                            <th class="p-4 font-bold">Müşteri</th>
                            <th class="p-4 font-bold">Tesis</th>
                            <th class="p-4 font-bold">Tarih</th>
                            <th class="p-4 font-bold">Tutar</th>
                            <th class="p-4 font-bold">Durum</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs sm:text-sm">
                        <?php foreach($recentReservations as $r): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="p-4">
                                <div class="font-bold text-slate-800"><?= clean($r['name']) ?></div>
                                <div class="text-[10px] text-slate-500"><?= clean($r['phone']) ?></div>
                            </td>
                            <td class="p-4 font-medium text-slate-700"><?= clean($r['bungalow_title'] ?? 'Silinmiş Tesis') ?></td>
                            <td class="p-4">
                                <div class="text-slate-800 font-medium"><?= date('d.m.Y', strtotime($r['check_in'])) ?></div>
                                <div class="text-[10px] text-slate-500"><?= date('d.m.Y', strtotime($r['check_out'])) ?></div>
                            </td>
                            <td class="p-4 font-bold text-[var(--color-primary)]"><?= number_format($r['total_price'], 0, ',', '.') ?> ₺</td>
                            <td class="p-4">
                                <?php if($r['status'] == 'pending'): ?>
                                    <span class="bg-amber-100 text-amber-700 px-3 py-1 rounded-full text-[10px] font-bold">Bekliyor</span>
                                <?php elseif($r['status'] == 'approved'): ?>
                                    <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-[10px] font-bold">Onaylı</span>
                                <?php elseif($r['status'] == 'rejected'): ?>
                                    <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-[10px] font-bold">Red</span>
                                <?php else: ?>
                                    <span class="bg-slate-100 text-slate-700 px-3 py-1 rounded-full text-[10px] font-bold">Tamam</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($recentReservations)): ?>
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-500 font-medium text-xs sm:text-sm">Henüz bir rezervasyon talebi bulunmuyor.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');
function toggleSidebar() {
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : 'auto';
}
</script>
</body>
</html>