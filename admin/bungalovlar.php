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
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("SELECT image_url FROM bungalows WHERE id = ?");
        $stmt->execute([$id]);
        $b = $stmt->fetch();
        if ($b && strpos($b['image_url'], 'uploads/bungalows/') === 0) {
            $filePath = '../' . $b['image_url'];
            if (file_exists($filePath)) unlink($filePath);
        }
        $pdo->prepare("DELETE FROM bungalows WHERE id = ?")->execute([$id]);
        $_SESSION['swal_success'] = 'Tesis başarıyla silindi.';
    } catch (Exception $e) {
        $_SESSION['swal_error'] = 'Silme işlemi sırasında bir hata oluştu.';
    }
    header("Location: bungalovlar.php");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $title = clean($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $capacity = (int)($_POST['capacity'] ?? 2);
    $bedroom_count = (int)($_POST['bedroom_count'] ?? 1);
    $bathroom_count = (int)($_POST['bathroom_count'] ?? 1);
    $area = (int)($_POST['area'] ?? 40);
    $description = clean($_POST['description'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $image_url = clean($_POST['image_url_text'] ?? '');
    
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/bungalows/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileExt = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExt, $allowedExts)) {
            $newFileName = md5(time() . mt_rand(1, 10000)) . '.' . $fileExt;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $uploadDir . $newFileName)) {
                $image_url = 'uploads/bungalows/' . $newFileName;
            }
        }
    }
    
    if ($action === 'add') {
        try {
            $stmt = $pdo->prepare("INSERT INTO bungalows (category_id, title, description, price, capacity, bedroom_count, bathroom_count, area, image_url, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$category_id, $title, $description, $price, $capacity, $bedroom_count, $bathroom_count, $area, $image_url, $is_featured, $is_active]);
            $_SESSION['swal_success'] = 'Yeni tesis sisteme başarıyla eklendi.';
        } catch (Exception $e) {
            $_SESSION['swal_error'] = 'Kayıt sırasında bir hata oluştu.';
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        try {
            if (!empty($image_url)) {
                $stmt = $pdo->prepare("UPDATE bungalows SET category_id=?, title=?, description=?, price=?, capacity=?, bedroom_count=?, bathroom_count=?, area=?, image_url=?, is_featured=?, is_active=? WHERE id=?");
                $stmt->execute([$category_id, $title, $description, $price, $capacity, $bedroom_count, $bathroom_count, $area, $image_url, $is_featured, $is_active, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE bungalows SET category_id=?, title=?, description=?, price=?, capacity=?, bedroom_count=?, bathroom_count=?, area=?, is_featured=?, is_active=? WHERE id=?");
                $stmt->execute([$category_id, $title, $description, $price, $capacity, $bedroom_count, $bathroom_count, $area, $is_featured, $is_active, $id]);
            }
            $_SESSION['swal_success'] = 'Tesis bilgileri başarıyla güncellendi.';
        } catch (Exception $e) {
            $_SESSION['swal_error'] = 'Güncelleme sırasında bir hata oluştu.';
        }
    }
    header("Location: bungalovlar.php");
    exit;
}
$categories = [];
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {}
$bungalows = [];
try {
    $bungalows = $pdo->query("SELECT b.*, c.name as category_name FROM bungalows b LEFT JOIN categories c ON b.category_id = c.id ORDER BY b.id DESC")->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Bungalovlar</title>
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
    
    .main-wrapper { margin-left: 280px; min-height: 100vh; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .topbar { height: 80px; background: white; display: flex; align-items: center; justify-content: space-between; padding: 0 2.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 40; }
    .content-area { padding: 2.5rem; }
    
    .action-btn { width: 32px; height: 32px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; cursor: pointer; }
    
    .modal-overlay { position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px); opacity: 0; visibility: hidden; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .modal-overlay.active { opacity: 1; visibility: visible; }
    .modal-content { background: #fff; width: 100%; max-width: 800px; border-radius: 2rem; padding: 2rem; transform: scale(0.95) translateY(20px); transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); max-height: 90vh; overflow-y: auto; }
    .modal-overlay.active .modal-content { transform: scale(1) translateY(0); }
    
    .input-clean { width: 100%; border: 2px solid #f1f5f9; border-radius: 1rem; padding: 1rem 1.25rem; outline: none; transition: all 0.3s; background: #f8fafc; font-size: 0.95rem; font-weight: 500; color: #1e293b; }
    .input-clean:focus { border-color: var(--color-primary); background: #fff; }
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
        <a href="rezervasyonlar.php" class="nav-item"><i class="fas fa-calendar-check w-6 text-center"></i> Rezervasyonlar</a>
        <a href="bungalovlar.php" class="nav-item active"><i class="fas fa-home w-6 text-center"></i> Bungalovlar</a>
        <a href="kategoriler.php" class="nav-item"><i class="fas fa-tags w-6 text-center"></i> Kategoriler</a>
        <a href="yorumlar.php" class="nav-item"><i class="fas fa-star w-6 text-center"></i> Yorumlar</a>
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
            <h1 class="font-bold text-xl text-slate-800">Tesis Yönetimi</h1>
        </div>
        <div class="flex items-center gap-4">
            <button onclick="openAddModal()" class="bg-[var(--color-primary)] text-white px-4 py-2 sm:px-6 sm:py-2.5 rounded-xl font-bold hover:bg-opacity-90 transition-all shadow-lg shadow-[var(--color-primary)]/20 flex items-center gap-2 text-sm sm:text-base">
                <i class="fas fa-plus"></i> <span class="hidden sm:inline">Yeni Tesis Ekle</span>
            </button>
            <div class="hidden sm:flex items-center gap-4 ml-2 pl-4 border-l border-slate-200">
                <div class="text-right">
                    <div class="font-bold text-sm text-slate-800"><?= clean($_SESSION['admin_user'] ?? 'Yönetici') ?></div>
                    <div class="text-xs text-slate-500">Tam Yetkili</div>
                </div>
                <div class="w-10 h-10 bg-[var(--color-primary)] text-white rounded-full flex items-center justify-center text-lg shadow-md">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>
        </div>
    </header>

    <div class="content-area">
        <div class="bg-white rounded-[1.5rem] shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[800px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] sm:text-xs uppercase tracking-widest text-slate-500">
                            <th class="p-4 sm:p-5 font-bold w-20 sm:w-24">Görsel</th>
                            <th class="p-4 sm:p-5 font-bold">Tesis Adı & Kategori</th>
                            <th class="p-4 sm:p-5 font-bold">Özellikler</th>
                            <th class="p-4 sm:p-5 font-bold">Fiyat</th>
                            <th class="p-4 sm:p-5 font-bold">Durum</th>
                            <th class="p-4 sm:p-5 font-bold text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($bungalows as $b): 
                            $img = strpos($b['image_url'], 'http') === 0 ? clean($b['image_url']) : '../' . clean($b['image_url']);
                        ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="p-4 sm:p-5">
                                <img src="<?= $img ?>" class="w-12 h-12 sm:w-16 sm:h-16 rounded-xl object-cover shadow-sm">
                            </td>
                            <td class="p-4 sm:p-5">
                                <div class="font-bold text-slate-800 text-sm sm:text-base mb-1"><?= clean($b['title']) ?></div>
                                <div class="text-[10px] sm:text-xs font-semibold text-[var(--color-secondary)] uppercase tracking-wider"><?= clean($b['category_name'] ?? 'Kategorisiz') ?></div>
                            </td>
                            <td class="p-4 sm:p-5">
                                <div class="flex items-center gap-2 sm:gap-3 text-[10px] sm:text-xs text-slate-500 font-medium flex-wrap">
                                    <span title="Kapasite" class="bg-slate-100 px-2 py-1 rounded-lg"><i class="fas fa-users text-slate-400"></i> <?= $b['capacity'] ?></span>
                                    <span title="Yatak Odası" class="bg-slate-100 px-2 py-1 rounded-lg"><i class="fas fa-bed text-slate-400"></i> <?= $b['bedroom_count'] ?></span>
                                    <span title="Banyo" class="bg-slate-100 px-2 py-1 rounded-lg"><i class="fas fa-hot-tub text-slate-400"></i> <?= $b['bathroom_count'] ?></span>
                                    <span title="Alan" class="bg-slate-100 px-2 py-1 rounded-lg"><i class="fas fa-expand-arrows-alt text-slate-400"></i> <?= $b['area'] ?>m²</span>
                                </div>
                            </td>
                            <td class="p-4 sm:p-5 font-black text-sm sm:text-lg text-[var(--color-primary)]">
                                <?= number_format($b['price'], 0, ',', '.') ?> ₺
                            </td>
                            <td class="p-4 sm:p-5">
                                <div class="flex flex-col gap-1 sm:gap-2 items-start">
                                    <?php if($b['is_active']): ?>
                                        <span class="inline-block bg-green-100 text-green-700 px-2 py-1 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold text-center">Aktif</span>
                                    <?php else: ?>
                                        <span class="inline-block bg-slate-100 text-slate-600 px-2 py-1 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold text-center">Pasif</span>
                                    <?php endif; ?>
                                    
                                    <?php if($b['is_featured']): ?>
                                        <span class="inline-block bg-amber-100 text-amber-700 px-2 py-1 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold text-center"><i class="fas fa-star mr-1"></i> Popüler</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="p-4 sm:p-5 text-right">
                                <div class="flex items-center justify-end gap-1.5 sm:gap-2">
                                    <button onclick='openEditModal(<?= json_encode($b) ?>)' class="action-btn bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white" title="Düzenle">
                                        <i class="fas fa-edit text-xs sm:text-sm"></i>
                                    </button>
                                    <button onclick="confirmAction('?delete=<?= $b['id'] ?>', 'Bu tesisi kalıcı olarak silmek istediğinize emin misiniz?')" class="action-btn bg-red-50 text-red-500 hover:bg-red-600 hover:text-white" title="Sil">
                                        <i class="fas fa-trash-alt text-xs sm:text-sm"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($bungalows)): ?>
                        <tr>
                            <td colspan="6" class="p-16 text-center">
                                <div class="w-16 h-16 sm:w-20 sm:h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 text-2xl sm:text-3xl"><i class="fas fa-home"></i></div>
                                <p class="text-slate-500 font-bold text-sm sm:text-lg">Sistemde henüz kayıtlı tesis bulunmuyor.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<div id="bungalowModal" class="modal-overlay">
    <div class="modal-content">
        <div class="flex justify-between items-center mb-6 sm:mb-8 border-b border-slate-100 pb-4">
            <h2 class="text-xl sm:text-2xl font-black text-slate-800" id="modalTitle">Yeni Tesis Ekle</h2>
            <button onclick="closeModal()" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-slate-100 text-slate-500 hover:bg-red-500 hover:text-white transition-colors flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="bungalowForm" class="space-y-4 sm:space-y-6">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="bungalowId" value="">
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Tesis Adı</label>
                    <input type="text" name="title" id="m_title" class="input-clean" required>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Kategori</label>
                    <select name="category_id" id="m_category_id" class="input-clean appearance-none">
                        <option value="0">Kategori Seçin</option>
                        <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= clean($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Fiyat (₺)</label>
                    <input type="number" name="price" id="m_price" class="input-clean" required>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Kapasite</label>
                    <input type="number" name="capacity" id="m_capacity" class="input-clean" required>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Yatak Odası</label>
                    <input type="number" name="bedroom_count" id="m_bedroom_count" class="input-clean" required>
                </div>
                <div>
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Banyo</label>
                    <input type="number" name="bathroom_count" id="m_bathroom_count" class="input-clean" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 sm:gap-6">
                <div class="sm:col-span-4">
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Alan (m²)</label>
                    <input type="number" name="area" id="m_area" class="input-clean" required>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Görsel URL</label>
                    <input type="text" name="image_url_text" id="m_image_url" class="input-clean" placeholder="Veya dosyadan seçin">
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Görsel Yükle</label>
                    <div class="input-clean flex items-center p-0 overflow-hidden bg-white">
                        <input type="file" name="image_file" accept="image/*" class="w-full text-xs sm:text-sm text-slate-500 file:mr-2 file:py-2 sm:file:py-3 file:px-3 sm:file:px-4 file:border-0 file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Tesis Açıklaması</label>
                <textarea name="description" id="m_description" rows="4" class="input-clean resize-none" required></textarea>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-6 bg-slate-50 p-4 sm:p-6 rounded-2xl border border-slate-100">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" id="m_is_active" class="w-5 h-5 text-[var(--color-primary)] rounded border-slate-300 focus:ring-[var(--color-primary)]" checked>
                    <span class="font-bold text-slate-700 text-sm">Aktif Sitede Görünsün</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_featured" id="m_is_featured" class="w-5 h-5 text-amber-500 rounded border-slate-300 focus:ring-amber-500">
                    <span class="font-bold text-slate-700 text-sm"><i class="fas fa-star text-amber-500 mr-1"></i> Popüler (Öne Çıkar)</span>
                </label>
            </div>

            <div class="pt-4 flex flex-col sm:flex-row justify-end gap-3">
                <button type="button" onclick="closeModal()" class="w-full sm:w-auto px-6 py-3 sm:px-8 sm:py-4 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">İptal</button>
                <button type="submit" class="w-full sm:w-auto px-6 py-3 sm:px-8 sm:py-4 rounded-xl font-black text-white bg-[var(--color-primary)] hover:bg-opacity-90 transition-colors shadow-lg shadow-[var(--color-primary)]/30">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
<?php if(isset($_SESSION['swal_success'])): ?>
Swal.fire({ icon: 'success', title: 'Başarılı!', text: '<?= clean($_SESSION['swal_success']) ?>', confirmButtonColor: '#1b3c2d', timer: 2500, showConfirmButton: false });
<?php unset($_SESSION['swal_success']); endif; ?>

<?php if(isset($_SESSION['swal_error'])): ?>
Swal.fire({ icon: 'error', title: 'Hata!', text: '<?= clean($_SESSION['swal_error']) ?>', confirmButtonColor: '#1b3c2d' });
<?php unset($_SESSION['swal_error']); endif; ?>

const modal = document.getElementById('bungalowModal');
const form = document.getElementById('bungalowForm');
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

function openAddModal() {
    form.reset();
    document.getElementById('modalTitle').innerText = 'Yeni Tesis Ekle';
    document.getElementById('formAction').value = 'add';
    document.getElementById('m_is_active').checked = true;
    document.getElementById('m_is_featured').checked = false;
    modal.classList.add('active');
}

function openEditModal(data) {
    form.reset();
    document.getElementById('modalTitle').innerText = 'Tesisi Düzenle';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('bungalowId').value = data.id;
    document.getElementById('m_title').value = data.title;
    document.getElementById('m_category_id').value = data.category_id;
    document.getElementById('m_price').value = data.price;
    document.getElementById('m_capacity').value = data.capacity;
    document.getElementById('m_bedroom_count').value = data.bedroom_count;
    document.getElementById('m_bathroom_count').value = data.bathroom_count;
    document.getElementById('m_area').value = data.area;
    document.getElementById('m_description').value = data.description;
    document.getElementById('m_is_active').checked = data.is_active == 1;
    document.getElementById('m_is_featured').checked = data.is_featured == 1;
    modal.classList.add('active');
}

function closeModal() {
    modal.classList.remove('active');
}

function confirmAction(url, text) {
    Swal.fire({
        title: 'Emin misiniz?',
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = url;
    });
}
</script>
</body>
</html>