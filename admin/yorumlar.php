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
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = clean($_GET['action']);
    $id = (int)$_GET['id'];
    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['swal_success'] = 'Yorum başarıyla onaylandı ve sitede görünür hale geldi.';
        } elseif ($action === 'unapprove') {
            $stmt = $pdo->prepare("UPDATE reviews SET is_approved = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['swal_success'] = 'Yorum onayı kaldırıldı, artık sitede görünmeyecek.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['swal_success'] = 'Yorum kalıcı olarak silindi.';
        }
    } catch (Exception $e) {
        $_SESSION['swal_error'] = 'İşlem sırasında bir hata oluştu.';
    }
    header("Location: yorumlar.php");
    exit;
}
$stats = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'avg_rating' => 0
];
try {
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    $stats['approved'] = $pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 1")->fetchColumn();
    $avg = $pdo->query("SELECT AVG(rating) FROM reviews WHERE is_approved = 1")->fetchColumn();
    $stats['avg_rating'] = $avg ? round($avg, 1) : 0;
} catch (Exception $e) {}
$status_filter = isset($_GET['status']) ? clean($_GET['status']) : 'all';
$reviews = [];
try {
    $query = "SELECT r.*, u.name as user_name, u.email as user_email FROM reviews r LEFT JOIN users u ON r.user_id = u.id";
    $params = [];
    if ($status_filter === 'pending') {
        $query .= " WHERE r.is_approved = 0";
    } elseif ($status_filter === 'approved') {
        $query .= " WHERE r.is_approved = 1";
    }
    $query .= " ORDER BY r.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll();
} catch (Exception $e) {}
$pendingResCount = 0;
try {
    $pendingResCount = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Yorumlar</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    
    .stat-card { background: white; border-radius: 1.5rem; padding: 1.5rem; display: flex; align-items: center; gap: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
    .stat-icon { width: 4rem; height: 4rem; border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
    
    .action-btn { width: 32px; height: 32px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; cursor: pointer; }
    .swal2-popup { border-radius: 1.5rem !important; }
    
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
        <a href="index.php" class="nav-item"><i class="fas fa-chart-pie w-6 text-center"></i> Dashboard</a>
        <a href="rezervasyonlar.php" class="nav-item">
            <i class="fas fa-calendar-check w-6 text-center"></i> Rezervasyonlar
            <?php if($pendingResCount > 0): ?><span class="badge"><?= $pendingResCount ?></span><?php endif; ?>
        </a>
        <a href="bungalovlar.php" class="nav-item"><i class="fas fa-home w-6 text-center"></i> Bungalovlar</a>
        <a href="kategoriler.php" class="nav-item"><i class="fas fa-tags w-6 text-center"></i> Kategoriler</a>
        <a href="yorumlar.php" class="nav-item active">
            <i class="fas fa-star w-6 text-center"></i> Yorumlar
            <?php if($stats['pending'] > 0): ?><span class="badge"><?= $stats['pending'] ?></span><?php endif; ?>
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
            <h1 class="font-bold text-xl text-slate-800">Yorum Yönetimi</h1>
        </div>
        <div class="hidden sm:flex items-center gap-4">
            <div class="text-right">
                <div class="font-bold text-sm text-slate-800"><?= clean($_SESSION['admin_user'] ?? 'Yönetici') ?></div>
                <div class="text-xs text-slate-500">Tam Yetkili</div>
            </div>
            <div class="w-12 h-12 bg-[var(--color-primary)] text-white rounded-full flex items-center justify-center text-xl shadow-md">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>
    </header>

    <div class="content-area">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
            <div class="stat-card">
                <div class="stat-icon bg-blue-50 text-blue-600"><i class="fas fa-comments"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Toplam Yorum</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['total'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-amber-50 text-amber-500"><i class="fas fa-hourglass-half"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Onay Bekleyen</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['pending'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-green-50 text-green-500"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Onaylı Yorum</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['approved'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-[var(--color-secondary)]/10 text-[var(--color-secondary)]"><i class="fas fa-star"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Ortalama Puan</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['avg_rating'] ?> / 5</div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 sm:gap-3 mb-6">
            <a href="?status=all" class="px-4 sm:px-6 py-2 sm:py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $status_filter === 'all' ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-200' ?>">Tümü</a>
            <a href="?status=pending" class="px-4 sm:px-6 py-2 sm:py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $status_filter === 'pending' ? 'bg-amber-500 text-white shadow-md' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-200' ?>">Bekleyenler</a>
            <a href="?status=approved" class="px-4 sm:px-6 py-2 sm:py-2.5 rounded-xl font-bold text-xs sm:text-sm transition-all <?= $status_filter === 'approved' ? 'bg-green-600 text-white shadow-md' : 'bg-white text-slate-500 hover:bg-slate-50 border border-slate-200' ?>">Onaylananlar</a>
        </div>

        <div class="bg-white rounded-[1.5rem] shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[600px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] sm:text-xs uppercase tracking-widest text-slate-500">
                            <th class="p-4 sm:p-5 font-bold w-48">Kullanıcı Bilgisi</th>
                            <th class="p-4 sm:p-5 font-bold">Yorum & Değerlendirme</th>
                            <th class="p-4 sm:p-5 font-bold w-32 hidden sm:table-cell">Tarih</th>
                            <th class="p-4 sm:p-5 font-bold w-28">Durum</th>
                            <th class="p-4 sm:p-5 font-bold text-right w-28">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($reviews as $r): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="p-4 sm:p-5">
                                <div class="font-bold text-slate-800 text-sm sm:text-base mb-1"><?= clean($r['user_name'] ?? 'Silinmiş Kullanıcı') ?></div>
                                <div class="text-[10px] sm:text-xs text-slate-500 truncate max-w-[150px] sm:max-w-none"><?= clean($r['user_email'] ?? '-') ?></div>
                                <div class="text-[10px] sm:hidden text-slate-400 mt-1"><?= date('d.m.Y', strtotime($r['created_at'])) ?></div>
                            </td>
                            <td class="p-4 sm:p-5">
                                <div class="flex items-center gap-1 text-[var(--color-secondary)] text-[10px] sm:text-xs mb-2">
                                    <?php for($i=1; $i<=5; $i++) echo $i <= $r['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                                </div>
                                <p class="text-slate-600 font-medium leading-relaxed italic text-xs sm:text-sm">"<?= clean($r['comment']) ?>"</p>
                            </td>
                            <td class="p-4 sm:p-5 text-slate-500 font-medium hidden sm:table-cell text-xs sm:text-sm">
                                <?= date('d.m.Y H:i', strtotime($r['created_at'])) ?>
                            </td>
                            <td class="p-4 sm:p-5">
                                <?php if($r['is_approved'] == 1): ?>
                                    <span class="inline-flex items-center gap-1 sm:gap-1.5 bg-green-100 text-green-700 px-2 py-1 sm:px-3 sm:py-1.5 rounded-xl text-[10px] sm:text-xs font-bold"><i class="fas fa-check-circle"></i> Onaylı</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 sm:gap-1.5 bg-amber-100 text-amber-700 px-2 py-1 sm:px-3 sm:py-1.5 rounded-xl text-[10px] sm:text-xs font-bold"><i class="fas fa-hourglass-half"></i> Bekliyor</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 sm:p-5 text-right">
                                <div class="flex items-center justify-end gap-1.5 sm:gap-2">
                                    <?php if($r['is_approved'] == 0): ?>
                                    <button onclick="confirmAction('?action=approve&id=<?= $r['id'] ?>', 'Bu yorumu onaylayarak sitede görünür hale getirmek istediğinize emin misiniz?', 'Evet, Onayla', '#16a34a')" class="action-btn bg-green-50 text-green-600 hover:bg-green-600 hover:text-white" title="Onayla">
                                        <i class="fas fa-check text-xs sm:text-sm"></i>
                                    </button>
                                    <?php else: ?>
                                    <button onclick="confirmAction('?action=unapprove&id=<?= $r['id'] ?>', 'Bu yorumun onayını kaldırarak siteden gizlemek istediğinize emin misiniz?', 'Evet, Gizle', '#eab308')" class="action-btn bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white" title="Onayı Kaldır">
                                        <i class="fas fa-ban text-xs sm:text-sm"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="confirmAction('?action=delete&id=<?= $r['id'] ?>', 'Bu yorumu kalıcı olarak silmek istediğinize emin misiniz? Bu işlem geri alınamaz.', 'Evet, Sil', '#dc2626')" class="action-btn bg-red-50 text-red-500 hover:bg-red-600 hover:text-white" title="Sil">
                                        <i class="fas fa-trash-alt text-xs sm:text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($reviews)): ?>
                        <tr>
                            <td colspan="5" class="p-16 text-center">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 text-2xl sm:text-3xl"><i class="fas fa-comments"></i></div>
                                <p class="text-slate-500 font-bold text-sm sm:text-lg">Seçili kritere uygun yorum bulunamadı.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
<?php if(isset($_SESSION['swal_success'])): ?>
Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?= clean($_SESSION['swal_success']) ?>', confirmButtonColor: '#1b3c2d', timer: 2500, showConfirmButton: false });
<?php unset($_SESSION['swal_success']); endif; ?>

<?php if(isset($_SESSION['swal_error'])): ?>
Swal.fire({ icon: 'error', title: 'Hata!', text: '<?= clean($_SESSION['swal_error']) ?>', confirmButtonColor: '#1b3c2d' });
<?php unset($_SESSION['swal_error']); endif; ?>

const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function toggleSidebar() {
    sidebar.classList.toggle('active');
    overlay.classList.toggle('active');
    if (sidebar.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = 'auto';
    }
}

function confirmAction(url, text, confirmText, color) {
    Swal.fire({
        title: 'Emin misiniz?',
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: color,
        cancelButtonColor: '#94a3b8',
        confirmButtonText: confirmText,
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
}
</script>
</body>
</html>