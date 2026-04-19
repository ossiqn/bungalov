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

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `site_settings` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `setting_key` varchar(100) NOT NULL,
      `setting_value` text DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `setting_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $keys = [
        'site_title', 'site_description', 'experience_years', 'footer_text',
        'contact_phone', 'whatsapp_number', 'contact_email', 'contact_address',
        'map_iframe_url', 'facebook_url', 'instagram_url', 'twitter_url'
    ];
    
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                $val = clean($_POST[$key]);
                $stmt->execute([$key, $val, $val]);
            }
        }
        $pdo->commit();
        $_SESSION['swal_success'] = 'Site ayarları başarıyla güncellendi.';
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['swal_error'] = 'Ayarlar kaydedilirken bir hata oluştu.';
    }
    header("Location: ayarlar.php");
    exit;
}

$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Yönetim Paneli | Site Ayarları</title>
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
    
    .settings-card { background: white; border-radius: 1.5rem; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; margin-bottom: 2rem; }
    .card-header { font-size: 1.25rem; font-weight: 800; color: var(--color-primary); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9; }
    
    .input-clean { width: 100%; border: 2px solid #f1f5f9; border-radius: 1rem; padding: 1rem 1.25rem; outline: none; transition: all 0.3s; background: #f8fafc; font-size: 0.95rem; font-weight: 500; color: #1e293b; }
    .input-clean:focus { border-color: var(--color-primary); background: #fff; box-shadow: 0 0 0 4px rgba(27, 60, 45, 0.1); }
    .input-label { display: block; font-size: 0.75rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; margin-left: 0.25rem; }
    
    .swal2-popup { border-radius: 1.5rem !important; }
    
    #sidebarOverlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 45; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
    #sidebarOverlay.active { opacity: 1; visibility: visible; }

    @media (max-width: 1024px) {
        .sidebar { transform: translateX(-100%); }
        .sidebar.active { transform: translateX(0); }
        .main-wrapper { margin-left: 0; }
        .topbar { padding: 0 1.5rem; }
        .content-area { padding: 1.5rem; }
        .settings-card { padding: 1.5rem; }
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
        <a href="kullanicilar.php" class="nav-item"><i class="fas fa-users w-6 text-center"></i> Kullanıcılar</a>
        <a href="slider.php" class="nav-item"><i class="fas fa-images w-6 text-center"></i> Slider Yönetimi</a>
        <a href="ayarlar.php" class="nav-item active"><i class="fas fa-cog w-6 text-center"></i> Site Ayarları</a>
        <a href="?logout=1" class="nav-item text-red-400 mt-8 hover:text-red-300 hover:bg-red-400/10"><i class="fas fa-sign-out-alt w-6 text-center"></i> Çıkış Yap</a>
    </div>
</aside>

<main class="main-wrapper">
    <header class="topbar">
        <div class="flex items-center gap-4">
            <button class="lg:hidden w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center hover:bg-slate-200 transition-colors" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="font-bold text-xl text-slate-800">Site Ayarları</h1>
        </div>
        <div class="flex items-center gap-4 hidden sm:flex">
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
        <form method="POST" action="">
            <input type="hidden" name="action" value="save_settings">

            <div class="settings-card">
                <div class="card-header"><i class="fas fa-globe text-[var(--color-secondary)]"></i> Genel Ayarlar</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="input-label">Site Başlığı (Logo Metni)</label>
                        <div class="relative">
                            <i class="fas fa-heading absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="site_title" value="<?= clean($settings['site_title'] ?? '') ?>" class="input-clean pl-11" placeholder="Örn: Ossiqn Bungalov">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">Deneyim Yılı (İstatistik)</label>
                        <div class="relative">
                            <i class="fas fa-calendar-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="number" name="experience_years" value="<?= clean($settings['experience_years'] ?? '5') ?>" class="input-clean pl-11" placeholder="Örn: 5">
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="input-label">Site Açıklaması (SEO Description)</label>
                        <textarea name="site_description" rows="2" class="input-clean resize-none" placeholder="Arama motorlarında çıkacak kısa açıklama..."><?= clean($settings['site_description'] ?? '') ?></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="input-label">Alt Kısım (Footer) Telif Yazısı</label>
                        <div class="relative">
                            <i class="fas fa-copyright absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="footer_text" value="<?= clean($settings['footer_text'] ?? '') ?>" class="input-clean pl-11" placeholder="© 2026 Ossiqn. Tüm hakları saklıdır.">
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-card">
                <div class="card-header"><i class="fas fa-address-book text-[var(--color-secondary)]"></i> İletişim & Konum Bilgileri</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="input-label">Telefon Numarası</label>
                        <div class="relative">
                            <i class="fas fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="contact_phone" value="<?= clean($settings['contact_phone'] ?? '') ?>" class="input-clean pl-11" placeholder="+90 555 000 00 00">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">WhatsApp Numarası (Yönlendirme için)</label>
                        <div class="relative">
                            <i class="fab fa-whatsapp absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="whatsapp_number" value="<?= clean($settings['whatsapp_number'] ?? '') ?>" class="input-clean pl-11" placeholder="905550000000 (Boşluksuz yazın)">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">E-Posta Adresi</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="email" name="contact_email" value="<?= clean($settings['contact_email'] ?? '') ?>" class="input-clean pl-11" placeholder="info@siteadiniz.com">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">Açık Adres</label>
                        <div class="relative">
                            <i class="fas fa-map-marker-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="contact_address" value="<?= clean($settings['contact_address'] ?? '') ?>" class="input-clean pl-11" placeholder="İlçe, İl / Ülke">
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="input-label">Google Maps Iframe URL (Harita)</label>
                        <textarea name="map_iframe_url" rows="3" class="input-clean resize-none font-mono text-sm" placeholder="https://www.google.com/maps/embed?pb=..."><?= clean($settings['map_iframe_url'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="settings-card">
                <div class="card-header"><i class="fas fa-hashtag text-[var(--color-secondary)]"></i> Sosyal Medya Linkleri</div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="input-label">Instagram URL</label>
                        <div class="relative">
                            <i class="fab fa-instagram absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="instagram_url" value="<?= clean($settings['instagram_url'] ?? '') ?>" class="input-clean pl-11" placeholder="https://instagram.com/...">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">Facebook URL</label>
                        <div class="relative">
                            <i class="fab fa-facebook-f absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="facebook_url" value="<?= clean($settings['facebook_url'] ?? '') ?>" class="input-clean pl-11" placeholder="https://facebook.com/...">
                        </div>
                    </div>
                    <div>
                        <label class="input-label">Twitter (X) URL</label>
                        <div class="relative">
                            <i class="fab fa-twitter absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="twitter_url" value="<?= clean($settings['twitter_url'] ?? '') ?>" class="input-clean pl-11" placeholder="https://twitter.com/...">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 mb-10">
                <button type="submit" class="w-full md:w-auto px-10 py-4 rounded-xl font-black text-lg text-white bg-[var(--color-primary)] hover:bg-opacity-90 transition-all shadow-xl shadow-[var(--color-primary)]/30 flex items-center justify-center gap-3">
                    <i class="fas fa-save"></i> Ayarları Kaydet
                </button>
            </div>
        </form>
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
</script>
</body>
</html>