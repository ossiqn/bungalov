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
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $_SESSION['swal_success'] = 'Kullanıcı başarıyla silindi.';
    } catch (Exception $e) {
        $_SESSION['swal_error'] = 'Silme işlemi sırasında bir hata oluştu.';
    }
    header("Location: kullanicilar.php");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if ($action === 'add') {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $_SESSION['swal_error'] = 'Bu e-posta adresi zaten kullanılıyor.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, is_active) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $is_active]);
                $_SESSION['swal_success'] = 'Yeni kullanıcı başarıyla eklendi.';
            }
        } catch (Exception $e) {
            $_SESSION['swal_error'] = 'Kayıt sırasında bir hata oluştu.';
        }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) {
                $_SESSION['swal_error'] = 'Bu e-posta adresi başka bir kullanıcıya ait.';
            } else {
                if (!empty($password)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, password=?, is_active=? WHERE id=?");
                    $stmt->execute([$name, $email, $hash, $is_active, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, is_active=? WHERE id=?");
                    $stmt->execute([$name, $email, $is_active, $id]);
                }
                $_SESSION['swal_success'] = 'Kullanıcı bilgileri başarıyla güncellendi.';
            }
        } catch (Exception $e) {
            $_SESSION['swal_error'] = 'Güncelleme sırasında bir hata oluştu.';
        }
    }
    header("Location: kullanicilar.php");
    exit;
}
$stats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
    'new_this_month' => 0
];
try {
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['active'] = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
    $stats['inactive'] = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 0")->fetchColumn();
    $stats['new_this_month'] = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetchColumn();
} catch (Exception $e) {}
$users = [];
try {
    $users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Kullanıcılar</title>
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
    
    .stat-card { background: white; border-radius: 1.5rem; padding: 1.5rem; display: flex; align-items: center; gap: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
    .stat-icon { width: 4rem; height: 4rem; border-radius: 1rem; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    .action-btn { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; cursor: pointer; }
    
    .modal-overlay { position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px); opacity: 0; visibility: hidden; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .modal-overlay.active { opacity: 1; visibility: visible; }
    .modal-content { background: #fff; width: 100%; max-width: 500px; border-radius: 2rem; padding: 2rem; transform: scale(0.95) translateY(20px); transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); max-height: 90vh; overflow-y: auto; }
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
        <a href="bungalovlar.php" class="nav-item"><i class="fas fa-home w-6 text-center"></i> Bungalovlar</a>
        <a href="kategoriler.php" class="nav-item"><i class="fas fa-tags w-6 text-center"></i> Kategoriler</a>
        <a href="yorumlar.php" class="nav-item"><i class="fas fa-star w-6 text-center"></i> Yorumlar</a>
        <a href="kullanicilar.php" class="nav-item active"><i class="fas fa-users w-6 text-center"></i> Kullanıcılar</a>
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
            <h1 class="font-bold text-xl text-slate-800">Kullanıcılar</h1>
        </div>
        <div class="flex items-center gap-4">
            <button onclick="openAddModal()" class="bg-[var(--color-primary)] text-white px-4 py-2 sm:px-6 sm:py-2.5 rounded-xl font-bold hover:bg-opacity-90 transition-all shadow-lg shadow-[var(--color-primary)]/20 flex items-center gap-2 text-sm sm:text-base">
                <i class="fas fa-user-plus"></i> <span class="hidden sm:inline">Yeni Kullanıcı</span>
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
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="stat-icon bg-blue-50 text-blue-600"><i class="fas fa-users"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Toplam</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['total'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-green-50 text-green-500"><i class="fas fa-user-check"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Aktif</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['active'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-red-50 text-red-500"><i class="fas fa-user-lock"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Pasif</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['inactive'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-[var(--color-secondary)]/10 text-[var(--color-secondary)]"><i class="fas fa-user-clock"></i></div>
                <div>
                    <div class="text-[10px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Bu Ay Yeni</div>
                    <div class="text-xl sm:text-2xl font-black text-slate-800"><?= $stats['new_this_month'] ?></div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-[1.5rem] shadow-sm border border-slate-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] sm:text-xs uppercase tracking-widest text-slate-500">
                            <th class="p-4 sm:p-5 font-bold">Kullanıcı Bilgileri</th>
                            <th class="p-4 sm:p-5 font-bold hidden sm:table-cell">E-Posta</th>
                            <th class="p-4 sm:p-5 font-bold hidden md:table-cell">Kayıt Tarihi</th>
                            <th class="p-4 sm:p-5 font-bold">Durum</th>
                            <th class="p-4 sm:p-5 font-bold text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($users as $u): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="p-4 sm:p-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 sm:w-10 sm:h-10 bg-slate-100 text-slate-600 rounded-xl flex items-center justify-center font-black text-xs sm:text-base shrink-0">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm sm:text-base"><?= clean($u['name']) ?></div>
                                        <div class="text-[10px] sm:hidden text-slate-500 mt-0.5"><?= clean($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4 sm:p-5 text-slate-600 font-medium hidden sm:table-cell text-xs sm:text-sm">
                                <?= clean($u['email']) ?>
                            </td>
                            <td class="p-4 sm:p-5 text-slate-500 font-medium hidden md:table-cell text-xs sm:text-sm">
                                <?= date('d.m.Y H:i', strtotime($u['created_at'])) ?>
                            </td>
                            <td class="p-4 sm:p-5">
                                <?php if($u['is_active']): ?>
                                    <span class="inline-block bg-green-100 text-green-700 px-2 py-1 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold text-center">Aktif</span>
                                <?php else: ?>
                                    <span class="inline-block bg-red-100 text-red-700 px-2 py-1 sm:px-3 sm:py-1 rounded-full text-[10px] sm:text-xs font-bold text-center">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 sm:p-5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button onclick='openEditModal(<?= json_encode($u) ?>)' class="action-btn bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white" title="Düzenle">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="confirmAction('?delete=<?= $u['id'] ?>', 'Bu kullanıcıyı silerseniz, ona ait rezervasyon ve yorumlar da kalıcı olarak silinir. Emin misiniz?')" class="action-btn bg-red-50 text-red-500 hover:bg-red-600 hover:text-white" title="Sil">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($users)): ?>
                        <tr>
                            <td colspan="5" class="p-16 text-center">
                                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 text-3xl"><i class="fas fa-users"></i></div>
                                <p class="text-slate-500 font-bold text-lg">Sistemde henüz kayıtlı kullanıcı bulunmuyor.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<div id="userModal" class="modal-overlay">
    <div class="modal-content">
        <div class="flex justify-between items-center mb-6 sm:mb-8 border-b border-slate-100 pb-4">
            <h2 class="text-xl sm:text-2xl font-black text-slate-800" id="modalTitle">Yeni Kullanıcı Ekle</h2>
            <button onclick="closeModal()" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-slate-100 text-slate-500 hover:bg-red-500 hover:text-white transition-colors flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" id="userForm" class="space-y-4 sm:space-y-6">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="userId" value="">
            
            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Ad Soyad</label>
                <div class="relative">
                    <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="name" id="m_name" class="input-clean pl-11" required placeholder="Ad Soyad">
                </div>
            </div>
            
            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">E-Posta Adresi</label>
                <div class="relative">
                    <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="email" name="email" id="m_email" class="input-clean pl-11" required placeholder="mail@adres.com">
                </div>
            </div>

            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Şifre <span id="pwdHint" class="text-[10px] text-slate-400 normal-case tracking-normal ml-2 hidden">(Değiştirmek istemiyorsanız boş bırakın)</span></label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="password" name="password" id="m_password" class="input-clean pl-11" placeholder="••••••••">
                </div>
            </div>

            <div class="flex items-center gap-6 bg-slate-50 p-4 sm:p-6 rounded-2xl border border-slate-100 mt-2">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" id="m_is_active" class="w-5 h-5 text-[var(--color-primary)] rounded border-slate-300 focus:ring-[var(--color-primary)]" checked>
                    <span class="font-bold text-slate-700 text-sm">Hesap Aktif</span>
                </label>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">İptal</button>
                <button type="submit" class="w-full sm:w-auto px-6 sm:px-8 py-3 sm:py-4 rounded-xl font-black text-white bg-[var(--color-primary)] hover:bg-opacity-90 transition-colors shadow-lg shadow-[var(--color-primary)]/30">Kaydet</button>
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

const modal = document.getElementById('userModal');
const form = document.getElementById('userForm');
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
    document.getElementById('modalTitle').innerText = 'Yeni Kullanıcı Ekle';
    document.getElementById('formAction').value = 'add';
    document.getElementById('m_password').required = true;
    document.getElementById('pwdHint').classList.add('hidden');
    document.getElementById('m_is_active').checked = true;
    modal.classList.add('active');
}

function openEditModal(data) {
    form.reset();
    document.getElementById('modalTitle').innerText = 'Kullanıcıyı Düzenle';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = data.id;
    document.getElementById('m_name').value = data.name;
    document.getElementById('m_email').value = data.email;
    document.getElementById('m_password').required = false;
    document.getElementById('pwdHint').classList.remove('hidden');
    document.getElementById('m_is_active').checked = data.is_active == 1;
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