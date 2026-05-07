<?php
/* =============================================================
   SMKN 3 SUKAWATI — ALL IN ONE FILE
   Frontend (web publik) + Backend (panel admin CRUD)
   
   Routing via ?page=
     kosong         → Frontend web utama
     login          → Halaman login
     dashboard      → Dashboard admin
     admin-siswa    → CRUD siswa
     admin-kelas    → CRUD kelas
     admin-akun     → CRUD akun
     admin-galeri   → CRUD galeri (Admin only)
     logout         → Proses logout
   ============================================================= */
session_start();

// ===== KONEKSI DATABASE =====
 $koneksi = new mysqli("localhost", "root", "", "db_smkn3sukawati");
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

// ===== FOLDER UPLOAD GALERI =====
 $uploadDir = "assets/img/galeri/";
if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }

// ===== HELPER FUNCTIONS =====
function checkAuth() {
    if (!isset($_SESSION['id_akun'])) { header("Location: ?page=login"); exit; }
}
function checkAccess($lvl) {
    if ($_SESSION['level'] < $lvl) {
        $_SESSION['flash'] = ['type'=>'danger','msg'=>'Anda tidak memiliki hak akses.'];
        header("Location: ?page=dashboard"); exit;
    }
}
function levelName($l) { return [1=>'Operator Siswa',2=>'Operator Kelas',3=>'Admin'][$l]??'Unknown'; }
function levelBadge($l) {
    $c=[1=>'info',2=>'warning',3=>'danger'];
    return '<span class="badge bg-'.($c[$l]??'secondary').'">'.levelName($l).'</span>';
}
function flash() {
    if (isset($_SESSION['flash'])) {
        $f=$_SESSION['flash']; unset($_SESSION['flash']);
        return '<div class="alert alert-'.$f['type'].' alert-dismissible fade show">'.$f['msg'].'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    return '';
}
function selectedIf($val, $current) {
    return (!empty($val) && $val === $current) ? 'selected' : '';
}
function fVal($val, $def='') {
    return !empty($val) ? htmlspecialchars($val) : $def;
}

// ===== ROUTING =====
 $page = isset($_GET['page']) ? $_GET['page'] : '';

if ($page === 'logout') { session_destroy(); header("Location: ?page="); exit; }
if (isset($_SESSION['id_akun']) && $page === 'login') { header("Location: ?page=dashboard"); exit; }

 $adminPages = ['dashboard','admin-siswa','admin-kelas','admin-akun','admin-galeri'];
if (!isset($_SESSION['id_akun']) && in_array($page, $adminPages)) { header("Location: ?page=login"); exit; }

// ===== PROSES LOGIN =====
 $loginError = '';
if ($page === 'login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $u = trim($_POST['username']??'');
    $p = trim($_POST['password']??'');
    if ($u===''||$p==='') { $loginError='Username dan password wajib diisi.'; }
    else {
        $st=$koneksi->prepare("SELECT * FROM akun WHERE username=?");
        $st->bind_param("s",$u); $st->execute();
        if ($r=$st->get_result()->fetch_assoc()) {
            if (md5($p)===$r['password']) {
                $_SESSION['id_akun']=$r['id_akun']; $_SESSION['username']=$r['username'];
                $_SESSION['nama']=$r['nama_lengkap']; $_SESSION['level']=$r['level'];
                header("Location: ?page=dashboard"); exit;
            } else { $loginError='Password salah.'; }
        } else { $loginError='Username tidak ditemukan.'; }
    }
}

// ===== PROSES CRUD KELAS =====
if ($page==='admin-kelas') {
    checkAccess(2);
    if (isset($_POST['btn_hapus_kelas'])) {
        $st=$koneksi->prepare("DELETE FROM kelas WHERE id_kelas=?"); $st->bind_param("i",(int)$_POST['id_hapus']); $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data kelas berhasil dihapus.']; header("Location: ?page=admin-kelas"); exit;
    }
    if (isset($_POST['btn_simpan_kelas'])) {
        $id=(int)($_POST['id_kelas']??0);
        $nk=trim($_POST['nama_kelas']); $j=trim($_POST['jurusan']); $ta=trim($_POST['tahun_ajaran']); $wk=trim($_POST['wali_kelas']); $kp=(int)($_POST['kapasitas']??0);
        if ($id===0) { $st=$koneksi->prepare("INSERT INTO kelas (nama_kelas,jurusan,tahun_ajaran,wali_kelas,kapasitas) VALUES(?,?,?,?,?)"); $st->bind_param("ssssi",$nk,$j,$ta,$wk,$kp); $msg='ditambahkan'; }
        else { $st=$koneksi->prepare("UPDATE kelas SET nama_kelas=?,jurusan=?,tahun_ajaran=?,wali_kelas=?,kapasitas=? WHERE id_kelas=?"); $st->bind_param("ssssii",$nk,$j,$ta,$wk,$kp,$id); $msg='diperbarui'; }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data kelas berhasil '.$msg.'.']; header("Location: ?page=admin-kelas"); exit;
    }
    $editKelas=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM kelas WHERE id_kelas=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editKelas=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataKelas=$koneksi->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
}

// ===== PROSES CRUD SISWA =====
if ($page==='admin-siswa') {
    checkAccess(1);
    if (isset($_POST['btn_hapus_siswa'])) {
        $st=$koneksi->prepare("DELETE FROM siswa WHERE id_siswa=?"); $st->bind_param("i",(int)$_POST['id_hapus']); $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data siswa berhasil dihapus.']; header("Location: ?page=admin-siswa"); exit;
    }
    if (isset($_POST['btn_simpan_siswa'])) {
        $id=(int)($_POST['id_siswa']??0);
        $nis=trim($_POST['nis']); $nl=trim($_POST['nama_lengkap']); $kls=trim($_POST['kelas']); $jur=trim($_POST['jurusan']);
        $tl=trim($_POST['tempat_lahir']); $tgl=trim($_POST['tanggal_lahir'])?:null; $jk=trim($_POST['jenis_kelamin']);
        $alm=trim($_POST['alamat']); $hp=trim($_POST['no_hp']); $em=trim($_POST['email']);
        $tm=trim($_POST['tahun_masuk'])?:null; $stt=trim($_POST['status']);
        if ($id===0) { $st=$koneksi->prepare("INSERT INTO siswa (nis,nama_lengkap,kelas,jurusan,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,no_hp,email,tahun_masuk,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)"); $st->bind_param("ssssssssssis",$nis,$nl,$kls,$jur,$tl,$tgl,$jk,$alm,$hp,$em,$tm,$stt); $msg='ditambahkan'; }
        else { $st=$koneksi->prepare("UPDATE siswa SET nis=?,nama_lengkap=?,kelas=?,jurusan=?,tempat_lahir=?,tanggal_lahir=?,jenis_kelamin=?,alamat=?,no_hp=?,email=?,tahun_masuk=?,status=? WHERE id_siswa=?"); $st->bind_param("ssssssssssisi",$nis,$nl,$kls,$jur,$tl,$tgl,$jk,$alm,$hp,$em,$tm,$stt,$id); $msg='diperbarui'; }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data siswa berhasil '.$msg.'.']; header("Location: ?page=admin-siswa"); exit;
    }
    $editSiswa=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM siswa WHERE id_siswa=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editSiswa=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataSiswaAdmin=$koneksi->query("SELECT * FROM siswa ORDER BY kelas ASC, nama_lengkap ASC");
}

// ===== PROSES CRUD AKUN =====
if ($page==='admin-akun') {
    checkAccess(3);
    if (isset($_POST['btn_hapus_akun'])) {
        $hid=(int)$_POST['id_hapus'];
        if ($hid===$_SESSION['id_akun']) { $_SESSION['flash']=['type'=>'danger','msg'=>'Tidak bisa hapus akun sendiri.']; }
        else { $st=$koneksi->prepare("DELETE FROM akun WHERE id_akun=?"); $st->bind_param("i",$hid); $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Akun berhasil dihapus.']; }
        header("Location: ?page=admin-akun"); exit;
    }
    if (isset($_POST['btn_simpan_akun'])) {
        $id=(int)($_POST['id_akun']??0); $un=trim($_POST['username']); $pw=trim($_POST['password']); $nl=trim($_POST['nama_lengkap']); $lv=(int)$_POST['level'];
        if ($id===0) {
            if ($pw==='') { $_SESSION['flash']=['type'=>'danger','msg'=>'Password wajib diisi.']; header("Location: ?page=admin-akun"); exit; }
            $st=$koneksi->prepare("INSERT INTO akun (username,password,nama_lengkap,level) VALUES(?,?,?,?)"); $st->bind_param("sssi",$un,md5($pw),$nl,$lv); $msg='ditambahkan';
        } else {
            if ($pw!=='') { $st=$koneksi->prepare("UPDATE akun SET username=?,password=?,nama_lengkap=?,level=? WHERE id_akun=?"); $st->bind_param("sssii",$un,md5($pw),$nl,$lv,$id); }
            else { $st=$koneksi->prepare("UPDATE akun SET username=?,nama_lengkap=?,level=? WHERE id_akun=?"); $st->bind_param("ssii",$un,$nl,$lv,$id); }
            $msg='diperbarui';
        }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Akun berhasil '.$msg.'.']; header("Location: ?page=admin-akun"); exit;
    }
    $editAkun=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM akun WHERE id_akun=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editAkun=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataAkun=$koneksi->query("SELECT * FROM akun ORDER BY level ASC, username ASC");
}

// ===== PROSES CRUD GALERI =====
if ($page==='admin-galeri') {
    checkAccess(3);

    // Hapus
    if (isset($_POST['btn_hapus_galeri'])) {
        $hid = (int)$_POST['id_hapus'];
        $st = $koneksi->prepare("SELECT file_gambar FROM galeri WHERE id_galeri=?");
        $st->bind_param("i", $hid); $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if ($row && file_exists($uploadDir . $row['file_gambar'])) {
            unlink($uploadDir . $row['file_gambar']);
        }
        $st = $koneksi->prepare("DELETE FROM galeri WHERE id_galeri=?");
        $st->bind_param("i", $hid); $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data galeri berhasil dihapus.'];
        header("Location: ?page=admin-galeri"); exit;
    }

    // Simpan (Tambah/Edit + Upload)
    if (isset($_POST['btn_simpan_galeri'])) {
        $id = (int)($_POST['id_galeri']??0);
        $judul = trim($_POST['judul']);
        $kategori = trim($_POST['kategori']);
        $fileGambar = '';

        // Cek ada upload file baru
        if (isset($_FILES['file_gambar']) && $_FILES['file_gambar']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext = strtolower(pathinfo($_FILES['file_gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $newName = uniqid() . '.' . $ext;
                $targetPath = $uploadDir . $newName;
                if (move_uploaded_file($_FILES['file_gambar']['tmp_name'], $targetPath)) {
                    $fileGambar = $newName;
                    // Jika edit, hapus file lama
                    if ($id > 0) {
                        $st = $koneksi->prepare("SELECT file_gambar FROM galeri WHERE id_galeri=?");
                        $st->bind_param("i", $id); $st->execute();
                        $old = $st->get_result()->fetch_assoc();
                        $st->close();
                        if ($old && file_exists($uploadDir . $old['file_gambar'])) {
                            unlink($uploadDir . $old['file_gambar']);
                        }
                    }
                }
            } else {
                $_SESSION['flash']=['type'=>'danger','msg'=>'Format file harus jpg, png, gif, atau webp.'];
                header("Location: ?page=admin-galeri"); exit;
            }
        }

        if ($id === 0) {
            if ($fileGambar === '') {
                $_SESSION['flash']=['type'=>'danger','msg'=>'File gambar wajib diupload.'];
                header("Location: ?page=admin-galeri"); exit;
            }
            $st = $koneksi->prepare("INSERT INTO galeri (judul, kategori, file_gambar) VALUES (?, ?, ?)");
            $st->bind_param("sss", $judul, $kategori, $fileGambar);
            $msg = 'ditambahkan';
        } else {
            if ($fileGambar !== '') {
                $st = $koneksi->prepare("UPDATE galeri SET judul=?, kategori=?, file_gambar=? WHERE id_galeri=?");
                $st->bind_param("sssi", $judul, $kategori, $fileGambar, $id);
            } else {
                $st = $koneksi->prepare("UPDATE galeri SET judul=?, kategori=? WHERE id_galeri=?");
                $st->bind_param("ssi", $judul, $kategori, $id);
            }
            $msg = 'diperbarui';
        }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data galeri berhasil '.$msg.'.'];
        header("Location: ?page=admin-galeri"); exit;
    }

    $editGaleri = null;
    if (isset($_GET['edit'])) {
        $st = $koneksi->prepare("SELECT * FROM galeri WHERE id_galeri=?");
        $st->bind_param("i", (int)$_GET['edit']); $st->execute();
        $editGaleri = $st->get_result()->fetch_assoc(); $st->close();
    }
    $dataGaleri = $koneksi->query("SELECT * FROM galeri ORDER BY id_galeri DESC");
}

// ===== STATS DASHBOARD =====
if ($page==='dashboard') {
    $totalSiswa=$koneksi->query("SELECT COUNT(*) FROM siswa WHERE status='Aktif'")->fetch_row()[0];
    $totalKelas=$koneksi->query("SELECT COUNT(*) FROM kelas")->fetch_row()[0];
    $totalAkun=$koneksi->query("SELECT COUNT(*) FROM akun")->fetch_row()[0];
    $totalGaleri=$koneksi->query("SELECT COUNT(*) FROM galeri")->fetch_row()[0];
}

// ===== DATA SISWA UNTUK FRONTEND =====
 $fk_kelas   = isset($_GET['kelas'])   ? $_GET['kelas']   : '';
 $fk_jurusan = isset($_GET['jurusan']) ? $_GET['jurusan'] : '';
 $fk_search  = isset($_GET['search'])  ? $_GET['search']  : '';

 $sql_publik = "SELECT * FROM siswa WHERE status = 'Aktif'";
if (!empty($fk_kelas))   { $sql_publik .= " AND kelas = '".$koneksi->real_escape_string($fk_kelas)."'"; }
if (!empty($fk_jurusan)) { $sql_publik .= " AND jurusan = '".$koneksi->real_escape_string($fk_jurusan)."'"; }
if (!empty($fk_search))  { $s=$koneksi->real_escape_string($fk_search); $sql_publik .= " AND (nama_lengkap LIKE '%$s%' OR nis LIKE '%$s%')"; }
 $sql_publik .= " ORDER BY kelas ASC, nama_lengkap ASC";

 $bulan_indo = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 $res_publik = $koneksi->query($sql_publik);
 $siswa_publik = [];
while ($row = $res_publik->fetch_assoc()) {
    if (!empty($row['tanggal_lahir'])) {
        $t = explode('-', $row['tanggal_lahir']);
        $row['ttl'] = $row['tempat_lahir'].', '.(int)$t[2].' '.$bulan_indo[(int)$t[1]].' '.$t[0];
    } else { $row['ttl'] = $row['tempat_lahir'].', -'; }
    $w = explode(' ', $row['nama_lengkap']);
    $row['inisial'] = count($w)>=2 ? strtoupper($w[0][0].$w[1][0]) : strtoupper(substr($row['nama_lengkap'],0,2));
    $siswa_publik[] = $row;
}
 $jumlah_publik = count($siswa_publik);

 $warnaJurusan = [
    'Seni Pedalangan'    => ['g'=>'linear-gradient(135deg,#f093fb 0%,#f5576c 100%)','b'=>'rgba(245,87,108,0.3)'],
    'Seni Karawitan'     => ['g'=>'linear-gradient(135deg,#4facfe 0%,#00f2fe 100%)','b'=>'rgba(79,172,254,0.3)'],
    'Seni Musik Populer' => ['g'=>'linear-gradient(135deg,#43e97b 0%,#38f9d7 100%)','b'=>'rgba(67,233,123,0.3)'],
    'Seni Tari'          => ['g'=>'linear-gradient(135deg,#fa709a 0%,#fee140 100%)','b'=>'rgba(250,112,154,0.3)'],
];

// ===== DATA GALERI UNTUK FRONTEND =====
 $galeriFilter = isset($_GET['galeri']) ? $_GET['galeri'] : '';
 $sql_galeri = "SELECT * FROM galeri";
if (!empty($galeriFilter)) { $sql_galeri .= " WHERE kategori = '".$koneksi->real_escape_string($galeriFilter)."'"; }
 $sql_galeri .= " ORDER BY id_galeri DESC";
 $res_galeri = $koneksi->query($sql_galeri);
 $galeri_publik = [];
 $filterMap = ['Acara'=>'filter-app','Kegiatan'=>'filter-product','Kunjungan'=>'filter-branding'];
while ($row = $res_galeri->fetch_assoc()) {
    $row['filter_class'] = $filterMap[$row['kategori']] ?? 'filter-app';
    $row['img_path'] = $uploadDir . $row['file_gambar'];
    $galeri_publik[] = $row;
}

 $koneksi->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>SMKN 3 Sukawati — Kokar Bali</title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@300;400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <style>
    /* Frontend: Data Siswa */
    .data-siswa .filter-bar{background:#f8f9fa;padding:15px 20px;border-radius:10px;border:1px solid #e9ecef}
    .data-siswa .siswa-card{background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e9ecef;transition:all .3s;height:100%;display:flex;flex-direction:column}
    .data-siswa .siswa-card:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(0,0,0,.1)}
    .data-siswa .siswa-card-header{padding:20px;text-align:center;position:relative}
    .data-siswa .siswa-card-avatar{width:80px;height:80px;border-radius:50%;border:3px solid rgba(255,255,255,.8);display:flex;align-items:center;justify-content:center;margin:0 auto 10px;font-size:28px;color:#fff;font-weight:700}
    .data-siswa .siswa-card-header h5{color:#fff;margin:0;font-size:16px;font-weight:600}
    .data-siswa .siswa-card-header .siswa-nis{color:rgba(255,255,255,.8);font-size:13px;margin-top:4px}
    .data-siswa .siswa-card-badge{position:absolute;top:12px;right:12px;background:rgba(255,255,255,.25);color:#fff;font-size:11px;padding:3px 10px;border-radius:20px}
    .data-siswa .siswa-card-body{padding:20px;flex-grow:1}
    .data-siswa .siswa-info-row{display:flex;align-items:flex-start;margin-bottom:10px;font-size:13px}
    .data-siswa .siswa-info-row i{color:#667eea;margin-right:8px;margin-top:2px;font-size:14px;flex-shrink:0;width:16px;text-align:center}
    .data-siswa .siswa-info-row .info-label{color:#6c757d;min-width:75px;flex-shrink:0}
    .data-siswa .siswa-info-row .info-value{color:#333;font-weight:500}
    .data-siswa .siswa-card-footer{padding:12px 20px;border-top:1px solid #f0f0f0;background:#fafafa;display:flex;justify-content:center}
    .data-siswa .btn-detail{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;border:none;padding:6px 20px;border-radius:20px;font-size:12px;font-weight:500;cursor:pointer;transition:all .3s}
    .data-siswa .btn-detail:hover{opacity:.9;transform:scale(1.03)}
    .data-siswa .empty-state{text-align:center;padding:60px 20px}
    .data-siswa .empty-state i{font-size:48px;color:#ccc}
    .modal-detail .modal-header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;border:none}
    .modal-detail .modal-header .btn-close{filter:brightness(0) invert(1)}
    .modal-detail .modal-avatar{width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);display:flex;align-items:center;justify-content:center;margin:0 auto 15px;font-size:36px;color:#fff;font-weight:700}
    .modal-detail .detail-table{width:100%}
    .modal-detail .detail-table tr td{padding:8px 0;font-size:14px;border-bottom:1px solid #f0f0f0;vertical-align:top}
    .modal-detail .detail-table tr td:first-child{color:#6c757d;width:130px;font-weight:500}
    .modal-detail .detail-table tr td:last-child{color:#333;font-weight:600}

    /* Frontend: Tombol Login di Sidebar */
    .nav-login-btn{margin-top:auto!important;padding-top:12px!important;border-top:1px solid rgba(255,255,255,.15)!important}
    .nav-login-btn a{color:rgba(255,255,255,.7)!important;font-size:13px!important}
    .nav-login-btn a:hover{color:#fff!important}

    /* Admin Layout */
    .admin-wrap{display:flex;min-height:100vh}
    .admin-sidebar{width:250px;background:#1a1a2e;color:#fff;display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:1040;transition:transform .3s}
    .admin-sidebar .logo-area{text-align:center;padding:24px 16px;border-bottom:1px solid rgba(255,255,255,.1)}
    .admin-sidebar .logo-area i{font-size:40px;color:#ffc107}
    .admin-sidebar .logo-area h6{margin:8px 0 0}
    .admin-sidebar .logo-area small{color:rgba(255,255,255,.5);font-size:11px}
    .admin-sidebar .menu-area{flex-grow:1;padding:16px 8px;overflow-y:auto}
    .admin-sidebar .menu-area a{display:flex;align-items:center;padding:10px 16px;color:rgba(255,255,255,.7);text-decoration:none;border-radius:8px;margin-bottom:2px;font-size:14px;transition:all .2s}
    .admin-sidebar .menu-area a:hover,.admin-sidebar .menu-area a.active{background:#667eea;color:#fff}
    .admin-sidebar .menu-area a i{margin-right:10px;font-size:16px;width:20px;text-align:center}
    .admin-sidebar .bottom-area{padding:12px 8px;border-top:1px solid rgba(255,255,255,.1)}
    .admin-sidebar .bottom-area a{display:flex;align-items:center;padding:10px 16px;color:#ff6b6b;text-decoration:none;border-radius:8px;font-size:14px}
    .admin-sidebar .bottom-area a.go-web{color:rgba(255,255,255,.7)}
    .admin-sidebar .bottom-area a:hover{background:rgba(255,107,107,.1)}
    .admin-sidebar .bottom-area a.go-web:hover{background:rgba(255,255,255,.1);color:#fff}
    .admin-sidebar .bottom-area a i{margin-right:10px}
    .admin-main{margin-left:250px;flex-grow:1;background:#f5f6fa;min-height:100vh}
    .admin-topbar{background:#fff;padding:12px 24px;display:flex;align-items:center;box-shadow:0 1px 3px rgba(0,0,0,.08);position:sticky;top:0;z-index:1030}
    .admin-topbar .hamburger{display:none;background:none;border:none;font-size:20px;cursor:pointer}
    .admin-topbar .page-title{margin:0 0 0 12px;font-size:16px;font-weight:600}
    .admin-topbar .user-info{margin-left:auto;display:flex;align-items:center;gap:10px}
    .admin-content{padding:24px}
    .admin-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1035}
    @media(max-width:991px){
      .admin-sidebar{transform:translateX(-100%)}
      .admin-sidebar.show{transform:translateX(0)}
      .admin-overlay.show{display:block}
      .admin-main{margin-left:0}
      .admin-topbar .hamburger{display:block}
    }

    /* Admin: Galeri thumbnail */
    .galeri-thumb{width:60px;height:45px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6}
    .galeri-preview{max-height:200px;border-radius:8px}
  </style>
</head>
<body class="index-page">

<?php if ($page === 'login'): ?>
<!-- ============================================================ -->
<!-- HALAMAN LOGIN                                                -->
<!-- ============================================================ -->
<div class="min-vh-100 d-flex align-items-center justify-content-center" style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);">
  <div class="card shadow" style="width:100%;max-width:420px;border:none;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <i class="bi bi-mortarboard-fill text-warning" style="font-size:48px;"></i>
        <h4 class="mt-2 mb-1">SMKN 3 Sukawati</h4>
        <p class="text-muted small mb-0">Login ke Panel Admin</p>
      </div>
      <?php if ($loginError): ?>
        <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($loginError) ?></div>
      <?php endif; ?>
      <form method="POST" action="?page=login">
        <div class="mb-3"><label class="form-label small fw-semibold">Username</label><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-person"></i></span><input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus></div></div>
        <div class="mb-4"><label class="form-label small fw-semibold">Password</label><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-lock"></i></span><input type="password" name="password" class="form-control" placeholder="Masukkan password" required id="pwInput"><button class="btn btn-outline-secondary" type="button" onclick="togglePw()"><i class="bi bi-eye" id="pwEye"></i></button></div></div>
        <button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Login</button>
      </form>
      <div class="mt-4 p-3 bg-light rounded border small">
        <p class="mb-1 fw-semibold text-muted">Akun Demo:</p>
        <table class="table table-sm table-borderless mb-0 small">
          <tr><td class="text-muted">Admin</td><td><code>admin</code> / <code>admin123</code></td></tr>
          <tr><td class="text-muted">Op. Siswa</td><td><code>op_siswa</code> / <code>siswa123</code></td></tr>
          <tr><td class="text-muted">Op. Kelas</td><td><code>op_kelas</code> / <code>kelas123</code></td></tr>
        </table>
      </div>
      <div class="text-center mt-3"><a href="<?= $_SERVER['PHP_SELF'] ?>" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Website</a></div>
    </div>
  </div>
</div>

<?php elseif (in_array($page, $adminPages)): ?>
<!-- ============================================================ -->
<!-- LAYOUT ADMIN                                                 -->
<!-- ============================================================ -->
<div class="admin-wrap">
  <div class="admin-overlay" id="adminOverlay" onclick="closeSidebar()"></div>
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="logo-area"><i class="bi bi-mortarboard-fill"></i><h6>SMKN 3 Sukawati</h6><small>Backend Panel</small></div>
    <div class="menu-area">
      <?php
      $adminMenus = [
          ['p'=>'dashboard','i'=>'bi-speedometer2','t'=>'Dashboard','min'=>1],
          ['p'=>'admin-siswa','i'=>'bi-people','t'=>'Data Siswa','min'=>1],
          ['p'=>'admin-kelas','i'=>'bi-building','t'=>'Data Kelas','min'=>2],
          ['p'=>'admin-galeri','i'=>'bi-images','t'=>'Data Galeri','min'=>3],
          ['p'=>'admin-akun','i'=>'bi-person-gear','t'=>'Data Akun','min'=>3],
      ];
      foreach ($adminMenus as $m) {
          if ($_SESSION['level'] >= $m['min']) {
              $ac = ($page === $m['p']) ? 'active' : '';
              echo '<a href="?page='.$m['p'].'" class="'.$ac.'"><i class="bi '.$m['i'].'"></i>'.$m['t'].'</a>';
          }
      }
      ?>
    </div>
    <div class="bottom-area">
      <a href="<?= $_SERVER['PHP_SELF'] ?>" class="go-web"><i class="bi bi-globe"></i>Ke Website</a>
      <a href="?page=logout"><i class="bi bi-box-arrow-left"></i>Logout</a>
    </div>
  </aside>
  <div class="admin-main">
    <div class="admin-topbar">
      <button class="hamburger" onclick="openSidebar()"><i class="bi bi-list"></i></button>
      <span class="page-title"><?= ucfirst(str_replace('admin-','',$page)) ?></span>
      <div class="user-info"><?= levelBadge($_SESSION['level']) ?><span class="text-muted small"><?= htmlspecialchars($_SESSION['nama']) ?></span></div>
    </div>
    <div class="admin-content">

      <!-- ===== DASHBOARD ===== -->
      <?php if ($page==='dashboard'): ?>
      <?= flash() ?>
      <div class="mb-4"><h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?></h4><p class="text-muted mb-0"><?= levelBadge($_SESSION['level']) ?></p></div>
      <div class="row g-3 mb-4">
        <?php if($_SESSION['level']>=1): ?><div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3"><i class="bi bi-people-fill text-primary fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalSiswa?></h3><small class="text-muted">Siswa Aktif</small></div></div></div></div><?php endif; ?>
        <?php if($_SESSION['level']>=2): ?><div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-success bg-opacity-10 p-3 me-3"><i class="bi bi-building-fill text-success fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalKelas?></h3><small class="text-muted">Kelas</small></div></div></div></div><?php endif; ?>
        <?php if($_SESSION['level']>=3): ?><div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-warning bg-opacity-10 p-3 me-3"><i class="bi bi-images text-warning fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalGaleri?></h3><small class="text-muted">Galeri</small></div></div></div></div><?php endif; ?>
        <?php if($_SESSION['level']>=3): ?><div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-danger bg-opacity-10 p-3 me-3"><i class="bi bi-person-gear text-danger fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalAkun?></h3><small class="text-muted">Akun</small></div></div></div></div><?php endif; ?>
      </div>
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-shield-check me-2"></i>Panduan Hak Akses</h6></div>
        <div class="card-body"><div class="table-responsive">
          <table class="table table-bordered table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>Level</th><th>Data Siswa</th><th>Data Kelas</th><th>Data Galeri</th><th>Data Akun</th></tr></thead>
            <tbody>
              <tr><td><span class="badge bg-info">Operator Siswa</span></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td></tr>
              <tr><td><span class="badge bg-warning">Operator Kelas</span></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td></tr>
              <tr><td><span class="badge bg-danger">Admin</span></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td><td><i class="bi bi-check-circle-fill text-success"></i></td></tr>
            </tbody>
          </table>
        </div></div>
      </div>

      <!-- ===== ADMIN GALERI ===== -->
      <?php elseif ($page==='admin-galeri'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-images me-2"></i>Data Galeri</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalGaleri" onclick="openGaleri()"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
      </div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Gambar</th><th>Judul</th><th>Kategori</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataGaleri->num_rows===0): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada data.</td></tr>
            <?php else: $no=1; while($g=$dataGaleri->fetch_assoc()): ?>
            <tr>
              <td class="text-center"><?=$no++?></td>
              <td><img src="<?=$uploadDir.htmlspecialchars($g['file_gambar'])?>" class="galeri-thumb" alt=""></td>
              <td class="fw-semibold"><?=htmlspecialchars($g['judul'])?></td>
              <td><span class="badge bg-secondary"><?=htmlspecialchars($g['kategori'])?></span></td>
              <td class="text-center">
                <a href="?page=admin-galeri&edit=<?=$g['id_galeri']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                <button class="btn btn-danger btn-sm" onclick="hapusGaleri(<?=$g['id_galeri']?>)"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
            <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div></div></div>
      <!-- Modal Galeri -->
      <div class="modal fade" id="modalGaleri" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="?page=admin-galeri" enctype="multipart/form-data">
          <div class="modal-header"><h5 class="modal-title" id="judulGaleri">Tambah Galeri</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <input type="hidden" name="id_galeri" id="gId" value="0">
            <div class="mb-3"><label class="form-label">Judul <span class="text-danger">*</span></label><input type="text" name="judul" id="gJudul" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Kategori <span class="text-danger">*</span></label><select name="kategori" id="gKategori" class="form-select" required><option value="">-- Pilih --</option><option>Acara</option><option>Kegiatan</option><option>Kunjungan</option></select></div>
            <div class="mb-3">
              <label class="form-label">File Gambar <span class="text-danger">*</span></label>
              <input type="file" name="file_gambar" id="gFile" class="form-control" accept="image/*">
              <small class="text-muted" id="gFileHint">Format: jpg, png, gif, webp. Wajib diisi saat tambah.</small>
              <?php if(isset($editGaleri)): ?>
              <div class="mt-2"><img src="<?=$uploadDir.htmlspecialchars($editGaleri['file_gambar'])?>" class="galeri-preview" id="gPreview"></div>
              <?php else: ?>
              <div class="mt-2 d-none" id="gPreviewWrap"><img src="" class="galeri-preview" id="gPreview"></div>
              <?php endif; ?>
            </div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_galeri" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <!-- Modal Hapus Galeri -->
      <div class="modal fade" id="hapusGaleriModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus Data?</h5><p class="text-muted small mb-3">Gambar akan dihapus permanen.</p><form method="POST"><input type="hidden" name="id_hapus" id="gHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_galeri" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ===== ADMIN SISWA ===== -->
      <?php elseif ($page==='admin-siswa'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Data Siswa</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa" onclick="openSiswa()"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
      </div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>NIS</th><th>Nama Lengkap</th><th>Kelas</th><th>Jurusan</th><th class="text-center">L/P</th><th>Status</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataSiswaAdmin->num_rows===0): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>
            <?php else: $no=1; while($s=$dataSiswaAdmin->fetch_assoc()): ?>
            <tr>
              <td class="text-center"><?=$no++?></td>
              <td><code><?=htmlspecialchars($s['nis'])?></code></td>
              <td class="fw-semibold"><?=htmlspecialchars($s['nama_lengkap'])?></td>
              <td><?=htmlspecialchars($s['kelas'])?></td>
              <td><small><?=htmlspecialchars($s['jurusan'])?></small></td>
              <td class="text-center"><?=$s['jenis_kelamin']==='Laki-laki'?'L':'P'?></td>
              <td><span class="badge bg-<?=($s['status']==='Aktif')?'success':'secondary'?>"><?=$s['status']?></span></td>
              <td class="text-center">
                <a href="?page=admin-siswa&edit=<?=$s['id_siswa']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                <button class="btn btn-danger btn-sm" onclick="hapusSiswa(<?=$s['id_siswa']?>)"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
            <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div></div></div>
      <!-- Modal Siswa -->
      <div class="modal fade" id="modalSiswa" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <form method="POST" action="?page=admin-siswa">
          <div class="modal-header"><h5 class="modal-title" id="judulSiswa">Tambah Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body"><input type="hidden" name="id_siswa" id="sId" value="0"><div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">NIS <span class="text-danger">*</span></label><input type="text" name="nis" id="sNis" class="form-control" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Nama Lengkap <span class="text-danger">*</span></label><input type="text" name="nama_lengkap" id="sNama" class="form-control" required></div>
            <div class="col-md-4 mb-3"><label class="form-label">Kelas <span class="text-danger">*</span></label><select name="kelas" id="sKelas" class="form-select" required><option value="">-- Pilih --</option><option>X</option><option>XI</option><option>XII</option></select></div>
            <div class="col-md-4 mb-3"><label class="form-label">Jurusan <span class="text-danger">*</span></label><select name="jurusan" id="sJurusan" class="form-select" required><option value="">-- Pilih --</option><option>Seni Pedalangan</option><option>Seni Karawitan</option><option>Seni Musik Populer</option><option>Seni Tari</option></select></div>
            <div class="col-md-4 mb-3"><label class="form-label">Jenis Kelamin <span class="text-danger">*</span></label><select name="jenis_kelamin" id="sJK" class="form-select" required><option value="">-- Pilih --</option><option>Laki-laki</option><option>Perempuan</option></select></div>
            <div class="col-md-6 mb-3"><label class="form-label">Tempat Lahir</label><input type="text" name="tempat_lahir" id="sTempat" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="sTgl" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">No HP</label><input type="text" name="no_hp" id="sHP" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" id="sEmail" class="form-control"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Tahun Masuk</label><input type="number" name="tahun_masuk" id="sTahun" class="form-control" min="2000" max="2099"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Status</label><select name="status" id="sStatus" class="form-select"><option>Aktif</option><option>Alumni</option></select></div>
            <div class="col-12 mb-0"><label class="form-label">Alamat</label><textarea name="alamat" id="sAlamat" class="form-control" rows="2"></textarea></div>
          </div></div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_siswa" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <div class="modal fade" id="hapusSiswaModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus Data?</h5><p class="text-muted small mb-3">Data tidak dapat dikembalikan.</p><form method="POST"><input type="hidden" name="id_hapus" id="sHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_siswa" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ===== ADMIN KELAS ===== -->
      <?php elseif ($page==='admin-kelas'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-building me-2"></i>Data Kelas</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKelas" onclick="openKelas()"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
      </div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Nama Kelas</th><th>Jurusan</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th class="text-center">Kapasitas</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataKelas->num_rows===0): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>
            <?php else: $no=1; while($k=$dataKelas->fetch_assoc()): ?>
            <tr>
              <td class="text-center"><?=$no++?></td>
              <td class="fw-semibold"><?=htmlspecialchars($k['nama_kelas'])?></td>
              <td><?=htmlspecialchars($k['jurusan'])?></td>
              <td><?=htmlspecialchars($k['tahun_ajaran'])?></td>
              <td><?=htmlspecialchars($k['wali_kelas']?:'-')?></td>
              <td class="text-center"><?=$k['kapasitas']?></td>
              <td class="text-center">
                <a href="?page=admin-kelas&edit=<?=$k['id_kelas']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                <button class="btn btn-danger btn-sm" onclick="hapusKelas(<?=$k['id_kelas']?>)"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
            <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div></div></div>
      <div class="modal fade" id="modalKelas" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="?page=admin-kelas">
          <div class="modal-header"><h5 class="modal-title" id="judulKelas">Tambah Kelas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body"><input type="hidden" name="id_kelas" id="kId" value="0">
            <div class="mb-3"><label class="form-label">Nama Kelas</label><input type="text" name="nama_kelas" id="kNama" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Jurusan</label><select name="jurusan" id="kJurusan" class="form-select" required><option value="">-- Pilih --</option><option>Seni Pedalangan</option><option>Seni Karawitan</option><option>Seni Musik Populer</option><option>Seni Tari</option></select></div>
            <div class="mb-3"><label class="form-label">Tahun Ajaran</label><input type="text" name="tahun_ajaran" id="kTahun" class="form-control" placeholder="2024/2025" required></div>
            <div class="mb-3"><label class="form-label">Wali Kelas</label><input type="text" name="wali_kelas" id="kWali" class="form-control"></div>
            <div class="mb-0"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" id="kKapasitas" class="form-control" min="0"></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_kelas" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <div class="modal fade" id="hapusKelasModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus Data?</h5><p class="text-muted small mb-3">Data tidak dapat dikembalikan.</p><form method="POST"><input type="hidden" name="id_hapus" id="kHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_kelas" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ===== ADMIN AKUN ===== -->
      <?php elseif ($page==='admin-akun'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-person-gear me-2"></i>Data Akun</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAkun" onclick="openAkun()"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
      </div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Username</th><th>Nama Lengkap</th><th class="text-center">Level</th><th class="text-center">Dibuat</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataAkun->num_rows===0): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada data.</td></tr>
            <?php else: $no=1; while($a=$dataAkun->fetch_assoc()): ?>
            <tr>
              <td class="text-center"><?=$no++?></td>
              <td><code><?=htmlspecialchars($a['username'])?></code></td>
              <td class="fw-semibold"><?=htmlspecialchars($a['nama_lengkap'])?></td>
              <td class="text-center"><?=levelBadge($a['level'])?></td>
              <td class="text-center small"><?=date('d M Y',strtotime($a['created_at']))?></td>
              <td class="text-center">
                <a href="?page=admin-akun&edit=<?=$a['id_akun']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                <?php if($a['id_akun']!==$_SESSION['id_akun']): ?>
                <button class="btn btn-danger btn-sm" onclick="hapusAkun(<?=$a['id_akun']?>)"><i class="bi bi-trash"></i></button>
                <?php else: ?><button class="btn btn-secondary btn-sm" disabled><i class="bi bi-trash"></i></button><?php endif; ?>
              </td>
            </tr>
            <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div></div></div>
      <div class="modal fade" id="modalAkun" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="?page=admin-akun">
          <div class="modal-header"><h5 class="modal-title" id="judulAkun">Tambah Akun</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body"><input type="hidden" name="id_akun" id="aId" value="0">
            <div class="mb-3"><label class="form-label">Username <span class="text-danger">*</span></label><input type="text" name="username" id="aUser" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" id="aPw" class="form-control"><small class="text-muted" id="aPwHint">Wajib diisi saat tambah akun baru.</small></div>
            <div class="mb-3"><label class="form-label">Nama Lengkap <span class="text-danger">*</span></label><input type="text" name="nama_lengkap" id="aNama" class="form-control" required></div>
            <div class="mb-0"><label class="form-label">Level <span class="text-danger">*</span></label><select name="level" id="aLevel" class="form-select" required><option value="1">Level 1 — Operator Siswa</option><option value="2">Level 2 — Operator Kelas</option><option value="3">Level 3 — Admin</option></select></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_akun" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <div class="modal fade" id="hapusAkunModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus Akun?</h5><p class="text-muted small mb-3">Akun tidak dapat dikembalikan.</p><form method="POST"><input type="hidden" name="id_hapus" id="aHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_akun" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php else: ?>
<!-- ============================================================ -->
<!-- FRONTEND — Web Utama                                          -->
<!-- ============================================================ -->
<header id="header" class="header dark-background d-flex flex-column">
  <i class="header-toggle d-xl-none bi bi-list"></i>
  <div class="profile-img"><img src="https://insiturecordings.org/wp-content/uploads/2024/07/KOKAR.jpeg" alt="" class="img-fluid rounded-circle"></div>
  <a href="<?= $_SERVER['PHP_SELF'] ?>" class="logo d-flex align-items-center justify-content-center"><h1 class="sitename">SMKN 3 SUKAWATI</h1></a>
  <div class="social-links text-center">
    <a href="#"><i class="bi bi-twitter-x"></i></a><a href="#"><i class="bi bi-facebook"></i></a><a href="#"><i class="bi bi-instagram"></i></a><a href="#"><i class="bi bi-skype"></i></a><a href="#"><i class="bi bi-linkedin"></i></a>
  </div>
  <nav id="navmenu" class="navmenu">
    <ul>
      <li><a href="#hero" class="active"><i class="bi bi-house navicon"></i>Home</a></li>
      <li><a href="#about"><i class="bi bi-person navicon"></i> About</a></li>
      <li><a href="#data-siswa"><i class="bi bi-people navicon"></i> Data Siswa</a></li>
      <li><a href="#portfolio"><i class="bi bi-images navicon"></i> Galeri</a></li>
      <li><a href="#services"><i class="bi bi-hdd-stack navicon"></i> Services</a></li>
      <li><a href="#contact"><i class="bi bi-envelope navicon"></i> Contact</a></li>
      <li class="nav-login-btn">
        <?php if (isset($_SESSION['id_akun'])): ?>
          <a href="?page=dashboard"><i class="bi bi-speedometer2 navicon"></i> Dashboard Admin</a>
          <a href="?page=logout"><i class="bi bi-box-arrow-left navicon"></i> Logout</a>
        <?php else: ?>
          <a href="?page=login"><i class="bi bi-box-arrow-in-right navicon"></i> Login Admin</a>
        <?php endif; ?>
      </li>
    </ul>
  </nav>
</header>

<main class="main">
  <!-- Hero -->
  <section id="hero" class="hero section dark-background">
    <img src="https://www.nusabali.com/article_images/86104/bali-terancam-kehilangan-penyangga-seni-2020-12-11-092506_0.jpg" alt="" data-aos="fade-in">
    <div class="container" data-aos="fade-up" data-aos-delay="100"><h2>SMK NEGERI 3 SUKAWATI</h2><p>-- <span class="typed" data-typed-items="Kokar Bali, sekolah seni menengah kejuruan">Kokar Bali</span></p></div>
  </section>

  <!-- Ekstrakurikuler -->
  <section id="about" class="about section">
    <div class="container section-title" data-aos="fade-up"><h2>Ekstrakurikuler</h2><p>Berbagai ekstrakurikuler seni yang menjadi unggulan SMK Negeri 3 Sukawati.</p></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4 justify-content-center"><div class="col-lg-4"><img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/dalang.png" class="img-fluid" alt=""></div><div class="col-lg-8 content"><h2>Seni Pedalangan</h2><p class="fst-italic py-3">Pelajaran mengenai seni pedalangan yang berkembang saat ini.</p><ul><li><i class="bi bi-chevron-right"></i> <strong>Pakeliran:</strong> <span>Seluruh elemen pertunjukan wayang.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Catur:</strong> <span>Teknik vokal dalang.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Sabet:</strong> <span>Gerak dan teknik memainkan wayang.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Antawacana:</strong> <span>Kepiawaian mengatur suara & dialog.</span></li></ul><p class="py-3">Seni pedalangan adalah cabang seni pertunjukan kompleks yang berpusat pada kepiawaian dalang.</p></div></div></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4 justify-content-center"><div class="col-lg-4"><img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/kerawitan.png" class="img-fluid" alt=""></div><div class="col-lg-8 content"><h2>Seni Karawitan</h2><p class="fst-italic py-3">Pelajaran mengenai seni kerawitan.</p><ul><li><i class="bi bi-chevron-right"></i> <strong>Karawitan Sekar:</strong> <span>Menonjolkan vokal.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Karawitan Gending:</strong> <span>Menonjolkan instrumen.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Karawitan Sekar Gending:</strong> <span>Perpaduan vokal dan instrumen.</span></li></ul><p class="py-3">Seni karawitan menggunakan instrumen gamelan dengan tangga nada slendro dan pelog.</p></div></div></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4 justify-content-center"><div class="col-lg-4"><img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/musik.png" class="img-fluid" alt=""></div><div class="col-lg-8 content"><h2>Seni Musik Populer</h2><p class="fst-italic py-3">Pelajaran mengenai seni musik.</p><ul><li><i class="bi bi-chevron-right"></i> <strong>Latihan Band:</strong> <span>Grup musik populer.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Vokal Pop:</strong> <span>Teknik vokal kontemporer.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Performance:</strong> <span>Tampil di berbagai acara.</span></li></ul><p class="py-3">Seni musik populer mengajarkan siswa menguasai instrumen modern.</p></div></div></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4 justify-content-center"><div class="col-lg-4"><img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/tari-300x300.png" class="img-fluid" alt=""></div><div class="col-lg-8 content"><h2>Seni Tari</h2><p class="fst-italic py-3">Pelajaran mengenai seni tari Bali.</p><ul><li><i class="bi bi-chevron-right"></i> <strong>Gerak Dasar:</strong> <span>Agem, Tandang, Tangkep.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Jenis Tarian:</strong> <span>Kreasi, Klasik, Kontemporer.</span></li><li><i class="bi bi-chevron-right"></i> <strong>Kegiatan:</strong> <span>Latihan, pertunjukan, lomba.</span></li></ul><p class="py-3">Seni tari Bali menjaga warisan budaya agar tetap lestari.</p></div></div></div>
  </section>

  <!-- Data Siswa Publik -->
  <section id="data-siswa" class="data-siswa section light-background">
    <div class="container section-title" data-aos="fade-up"><h2>Data Siswa</h2><p>Data biodata siswa aktif.</p></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100">
      <form method="GET" action="<?= $_SERVER['PHP_SELF'] ?>">
        <div class="row mb-4"><div class="col-lg-12"><div class="filter-bar d-flex flex-wrap gap-2 align-items-center">
          <div class="me-3"><label class="form-label mb-0 text-muted small fw-semibold">Kelas:</label><select name="kelas" class="form-select form-select-sm" style="width:auto;display:inline-block;"><option value="">Semua</option><option value="X" <?= selectedIf($fk_kelas,'X') ?>>X</option><option value="XI" <?= selectedIf($fk_kelas,'XI') ?>>XI</option><option value="XII" <?= selectedIf($fk_kelas,'XII') ?>>XII</option></select></div>
          <div class="me-3"><label class="form-label mb-0 text-muted small fw-semibold">Jurusan:</label><select name="jurusan" class="form-select form-select-sm" style="width:auto;display:inline-block;"><option value="">Semua</option><option value="Seni Pedalangan" <?= selectedIf($fk_jurusan,'Seni Pedalangan') ?>>Seni Pedalangan</option><option value="Seni Karawitan" <?= selectedIf($fk_jurusan,'Seni Karawitan') ?>>Seni Karawitan</option><option value="Seni Musik Populer" <?= selectedIf($fk_jurusan,'Seni Musik Populer') ?>>Seni Musik Populer</option><option value="Seni Tari" <?= selectedIf($fk_jurusan,'Seni Tari') ?>>Seni Tari</option></select></div>
          <div class="me-3 flex-grow-1" style="max-width:300px;"><label class="form-label mb-0 text-muted small fw-semibold">Cari:</label><input type="text" name="search" class="form-control form-control-sm" placeholder="Nama atau NIS..." value="<?= fVal($fk_search) ?>"></div>
          <div class="align-self-end"><button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button><a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a></div>
        </div></div></div>
      </form>
      <div class="row mb-3"><div class="col-lg-12"><p class="text-muted small mb-0">Menampilkan <strong><?= $jumlah_publik ?></strong> siswa</p></div></div>
      <div class="row gy-4">
        <?php if ($jumlah_publik===0): ?><div class="col-12"><div class="empty-state"><i class="bi bi-inbox"></i><p class="mt-3 text-muted">Tidak ada data.</p></div></div>
        <?php else: foreach ($siswa_publik as $s):
          $w = $warnaJurusan[$s['jurusan']] ?? ['g'=>'linear-gradient(135deg,#667eea 0%,#764ba2 100%)','b'=>'rgba(102,126,234,0.3)'];
          $dataAttr = htmlspecialchars(json_encode($s), ENT_QUOTES, 'UTF-8');
        ?>
        <div class="col-lg-4 col-md-6"><div class="siswa-card">
          <div class="siswa-card-header" style="background:<?=$w['g']?>"><span class="siswa-card-badge" style="background:<?=$w['b']?>"><?=htmlspecialchars($s['jurusan'])?></span><div class="siswa-card-avatar"><?=$s['inisial']?></div><h5><?=htmlspecialchars($s['nama_lengkap'])?></h5><div class="siswa-nis">NIS: <?=htmlspecialchars($s['nis'])?></div></div>
          <div class="siswa-card-body">
            <div class="siswa-info-row"><i class="bi bi-mortarboard"></i><span class="info-label">Kelas</span><span class="info-value"><?=htmlspecialchars($s['kelas'])?></span></div>
            <div class="siswa-info-row"><i class="bi bi-calendar3"></i><span class="info-label">TTL</span><span class="info-value"><?=htmlspecialchars($s['ttl'])?></span></div>
            <div class="siswa-info-row"><i class="bi bi-gender-ambiguous"></i><span class="info-label">L/P</span><span class="info-value"><?=htmlspecialchars($s['jenis_kelamin'])?></span></div>
            <div class="siswa-info-row"><i class="bi bi-telephone"></i><span class="info-label">No HP</span><span class="info-value"><?=htmlspecialchars($s['no_hp']?:'-')?></span></div>
          </div>
          <div class="siswa-card-footer"><button class="btn-detail" onclick='showDetail(<?php echo $dataAttr; ?>)'><i class="bi bi-eye me-1"></i>Lihat Detail</button></div>
        </div></div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </section>

  <!-- Galeri (data dari database) -->
  <section id="portfolio" class="portfolio section light-background">
    <div class="container section-title" data-aos="fade-up"><h2>Galeri</h2><p>Dokumentasi kegiatan SMK Negeri 3 Sukawati.</p></div>
    <div class="container">
      <div class="isotope-layout" data-default-filter="*" data-layout="masonry" data-sort="original-order">
        <ul class="portfolio-filters isotope-filters" data-aos="fade-up" data-aos-delay="100">
          <li data-filter="*" class="filter-active">All</li>
          <li data-filter=".filter-app">Acara</li>
          <li data-filter=".filter-product">Kegiatan</li>
          <li data-filter=".filter-branding">Kunjungan</li>
        </ul>
        <div class="row gy-4 isotope-container" data-aos="fade-up" data-aos-delay="200">
          <?php foreach ($galeri_publik as $g): ?>
          <div class="col-lg-4 col-md-6 portfolio-item isotope-item <?= $g['filter_class'] ?>">
            <div class="portfolio-content h-100">
              <img src="<?= htmlspecialchars($g['img_path']) ?>" class="img-fluid" alt="<?= htmlspecialchars($g['judul']) ?>">
              <div class="portfolio-info">
                <h4><?= htmlspecialchars($g['judul']) ?></h4>
                <p><?= htmlspecialchars($g['kategori']) ?></p>
                <a href="<?= htmlspecialchars($g['img_path']) ?>" title="<?= htmlspecialchars($g['judul']) ?>" data-gallery="portfolio-gallery-<?= strtolower($g['kategori']) ?>" class="glightbox preview-link"><i class="bi bi-zoom-in"></i></a>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Stats -->
  <section id="stats" class="stats section">
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4">
      <div class="col-lg-3 col-md-6"><div class="stats-item"><i class="bi bi-emoji-smile"></i><span data-purecounter-start="0" data-purecounter-end="232" data-purecounter-duration="1" class="purecounter"></span><p><strong>Happy Clients</strong></p></div></div>
      <div class="col-lg-3 col-md-6"><div class="stats-item"><i class="bi bi-journal-richtext"></i><span data-purecounter-start="0" data-purecounter-end="521" data-purecounter-duration="1" class="purecounter"></span><p><strong>Projects</strong></p></div></div>
      <div class="col-lg-3 col-md-6"><div class="stats-item"><i class="bi bi-headset"></i><span data-purecounter-start="0" data-purecounter-end="1453" data-purecounter-duration="1" class="purecounter"></span><p><strong>Hours Of Support</strong></p></div></div>
      <div class="col-lg-3 col-md-6"><div class="stats-item"><i class="bi bi-people"></i><span data-purecounter-start="0" data-purecounter-end="32" data-purecounter-duration="1" class="purecounter"></span><p><strong>Hard Workers</strong></p></div></div>
    </div></div>
  </section>

  <!-- Services -->
  <section id="services" class="services section">
    <div class="container section-title" data-aos="fade-up"><h2>Services</h2><p>Lorem ipsum dolor sit amet.</p></div>
    <div class="container"><div class="row gy-4">
      <div class="col-lg-4 col-md-6 service-item d-flex" data-aos="fade-up" data-aos-delay="100"><div class="icon flex-shrink-0"><i class="bi bi-briefcase"></i></div><div><h4 class="title">Lorem Ipsum</h4><p class="description">Voluptatum deleniti atque corrupti quos dolores et quas molestias excepturi.</p></div></div>
      <div class="col-lg-4 col-md-6 service-item d-flex" data-aos="fade-up" data-aos-delay="200"><div class="icon flex-shrink-0"><i class="bi bi-card-checklist"></i></div><div><h4 class="title">Dolor Sitema</h4><p class="description">Minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip.</p></div></div>
      <div class="col-lg-4 col-md-6 service-item d-flex" data-aos="fade-up" data-aos-delay="300"><div class="icon flex-shrink-0"><i class="bi bi-bar-chart"></i></div><div><h4 class="title">Sed ut perspiciatis</h4><p class="description">Duis aute irure dolor in reprehenderit in voluptate velit esse cillum.</p></div></div>
    </div></div>
  </section>

  <!-- Testimonials -->
  <section id="testimonials" class="testimonials section light-background">
    <div class="container section-title" data-aos="fade-up"><h2>Testimonials</h2><p>Necessitatibus eius consequatur.</p></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100">
      <div class="swiper init-swiper">
        <script type="application/json" class="swiper-config">{"loop":true,"speed":600,"autoplay":{"delay":5000},"slidesPerView":"auto","pagination":{"el":".swiper-pagination","type":"bullets","clickable":true},"breakpoints":{"320":{"slidesPerView":1,"spaceBetween":40},"1200":{"slidesPerView":3,"spaceBetween":1}}}</script>
        <div class="swiper-wrapper">
          <div class="swiper-slide"><div class="testimonial-item"><p><i class="bi bi-quote quote-icon-left"></i><span>Proin iaculis purus consequat sem cure digni ssim donec porttitora entum suscipit rhoncus.</span><i class="bi bi-quote quote-icon-right"></i></p><img src="assets/img/testimonials/testimonials-1.jpg" class="testimonial-img" alt=""><h3>Saul Goodman</h3><h4>Ceo &amp; Founder</h4></div></div>
          <div class="swiper-slide"><div class="testimonial-item"><p><i class="bi bi-quote quote-icon-left"></i><span>Export tempor illum tamen malis malis eram quae irure esse labore quem cillum quid.</span><i class="bi bi-quote quote-icon-right"></i></p><img src="assets/img/testimonials/testimonials-2.jpg" class="testimonial-img" alt=""><h3>Sara Wilsson</h3><h4>Designer</h4></div></div>
          <div class="swiper-slide"><div class="testimonial-item"><p><i class="bi bi-quote quote-icon-left"></i><span>Enim nisi quem export duis labore cillum quae magna enim sint quorum nulla.</span><i class="bi bi-quote quote-icon-right"></i></p><img src="assets/img/testimonials/testimonials-3.jpg" class="testimonial-img" alt=""><h3>Jena Karlis</h3><h4>Store Owner</h4></div></div>
        </div>
        <div class="swiper-pagination"></div>
      </div>
    </div>
  </section>

  <!-- Contact -->
  <section id="contact" class="contact section">
    <div class="container section-title" data-aos="fade-up"><h2>Contact</h2><p>Necessitatibus eius consequatur.</p></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4">
      <div class="col-lg-5"><div class="info-wrap">
        <div class="info-item d-flex"><i class="bi bi-geo-alt flex-shrink-0"></i><div><h3>Address</h3><p>Sukawati, Gianyar, Bali</p></div></div>
        <div class="info-item d-flex"><i class="bi bi-telephone flex-shrink-0"></i><div><h3>Call Us</h3><p>+62 361 123456</p></div></div>
        <div class="info-item d-flex"><i class="bi bi-envelope flex-shrink-0"></i><div><h3>Email Us</h3><p>info@smkn3-sukawati.sch.id</p></div></div>
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d504888.26384800985!2d115.1!3d-8.4!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd18d0a7a9a4e3d%3A0x7790e7e3bc0e5a7f!2sSukawati%2C%20Gianyar%20Regency%2C%20Bali!5e0!3m2!1sid!2sid!4v1700000000000!5m2!1sid!2sid" frameborder="0" style="border:0;width:100%;height:270px;" allowfullscreen="" loading="lazy"></iframe>
      </div></div>
      <div class="col-lg-7"><form action="forms/contact.php" method="post" class="php-email-form" data-aos="fade-up" data-aos-delay="200"><div class="row gy-4">
        <div class="col-md-6"><label for="name-field" class="pb-2">Your Name</label><input type="text" name="name" id="name-field" class="form-control" required=""></div>
        <div class="col-md-6"><label for="email-field" class="pb-2">Your Email</label><input type="email" class="form-control" name="email" id="email-field" required=""></div>
        <div class="col-md-12"><label for="subject-field" class="pb-2">Subject</label><input type="text" class="form-control" name="subject" id="subject-field" required=""></div>
        <div class="col-md-12"><label for="message-field" class="pb-2">Message</label><textarea class="form-control" name="message" rows="10" id="message-field" required=""></textarea></div>
        <div class="col-md-12 text-center"><div class="loading">Loading</div><div class="error-message"></div><div class="sent-message">Your message has been sent.</div><button type="submit">Send Message</button></div>
      </div></form></div>
    </div></div>
  </section>
</main>

<footer id="footer" class="footer position-relative light-background">
  <div class="container"><div class="copyright text-center"><p>&copy; <span>Copyright</span> <strong class="px-1 sitename">SMKN 3 Sukawati</strong> <span>All Rights Reserved</span></p></div></div>
</footer>
<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<div id="preloader"></div>
<?php endif; ?>

<!-- Vendor JS -->
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/php-email-form/validate.js"></script>
<script src="assets/vendor/aos/aos.js"></script>
<script src="assets/vendor/typed.js/typed.umd.js"></script>
<script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
<script src="assets/vendor/waypoints/noframework.waypoints.js"></script>
<script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
<script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
<script src="assets/vendor/isotope-layout/isotope.pkgd.min.js"></script>
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
<script src="assets/js/main.js"></script>

<script>
// Login: toggle password
function togglePw(){const i=document.getElementById('pwInput'),e=document.getElementById('pwEye');if(i.type==='password'){i.type='text';e.classList.replace('bi-eye','bi-eye-slash');}else{i.type='password';e.classList.replace('bi-eye-slash','bi-eye');}}

// Admin: sidebar mobile
function openSidebar(){document.getElementById('adminSidebar').classList.add('show');document.getElementById('adminOverlay').classList.add('show');}
function closeSidebar(){document.getElementById('adminSidebar').classList.remove('show');document.getElementById('adminOverlay').classList.remove('show');}

// Frontend: modal detail siswa
function showDetail(s){
  let m=document.getElementById('modalDetailSiswa');
  if(!m){document.body.insertAdjacentHTML('beforeend','<div class="modal fade modal-detail" id="modalDetailSiswa" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-vcard me-2"></i>Detail Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="modalBodySiswa"></div><div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button></div></div></div></div>');m=document.getElementById('modalDetailSiswa');}
  document.getElementById('modalBodySiswa').innerHTML='<div class="text-center"><div class="modal-avatar">'+s.inisial+'</div><h5 class="mb-1">'+s.nama_lengkap+'</h5><p class="text-muted small mb-4">NIS: '+s.nis+' &middot; '+s.kelas+' &middot; '+s.jurusan+'</p></div><table class="detail-table text-start"><tr><td>NIS</td><td>: '+s.nis+'</td></tr><tr><td>Nama</td><td>: '+s.nama_lengkap+'</td></tr><tr><td>Kelas</td><td>: '+s.kelas+'</td></tr><tr><td>Jurusan</td><td>: '+s.jurusan+'</td></tr><tr><td>TTL</td><td>: '+s.ttl+'</td></tr><tr><td>Jenis Kelamin</td><td>: '+s.jenis_kelamin+'</td></tr><tr><td>Alamat</td><td>: '+(s.alamat||'-')+'</td></tr><tr><td>No HP</td><td>: '+(s.no_hp||'-')+'</td></tr><tr><td>Email</td><td>: '+(s.email||'-')+'</td></tr><tr><td>Tahun Masuk</td><td>: '+(s.tahun_masuk||'-')+'</td></tr><tr><td>Status</td><td>: '+s.status+'</td></tr></table>';
  new bootstrap.Modal(m).show();
}

// ===== CRUD GALERI =====
function openGaleri(){
  document.getElementById('judulGaleri').textContent='Tambah Galeri';
  document.getElementById('gId').value=0;
  document.getElementById('gJudul').value='';
  document.getElementById('gKategori').value='';
  document.getElementById('gFile').value='';
  document.getElementById('gFile').required=true;
  document.getElementById('gFileHint').textContent='Format: jpg, png, gif, webp. Wajib diisi saat tambah.';
  document.getElementById('gPreviewWrap').classList.add('d-none');
}
function hapusGaleri(id){document.getElementById('gHapus').value=id;new bootstrap.Modal(document.getElementById('hapusGaleriModal')).show();}
<?php if(isset($editGaleri)):?>
document.addEventListener('DOMContentLoaded',function(){
  document.getElementById('judulGaleri').textContent='Edit Galeri';
  document.getElementById('gId').value=<?=$editGaleri['id_galeri']?>;
  document.getElementById('gJudul').value='<?=htmlspecialchars($editGaleri['judul'])?>';
  document.getElementById('gKategori').value='<?=htmlspecialchars($editGaleri['kategori'])?>';
  document.getElementById('gFile').value='';
  document.getElementById('gFile').required=false;
  document.getElementById('gFileHint').textContent='Kosongkan jika gambar tidak ingin diubah.';
  document.getElementById('gPreview').src='<?=$uploadDir.htmlspecialchars($editGaleri['file_gambar'])?>';
});
<?php endif;?>

// Preview gambar saat pilih file baru
document.addEventListener('DOMContentLoaded',function(){
  const fileInput=document.getElementById('gFile');
  if(fileInput){
    fileInput.addEventListener('change',function(){
      const wrap=document.getElementById('gPreviewWrap');
      const preview=document.getElementById('gPreview');
      if(this.files&&this.files[0]){
        const reader=new FileReader();
        reader.onload=function(e){preview.src=e.target.result;wrap.classList.remove('d-none');};
        reader.readAsDataURL(this.files[0]);
      }
    });
  }
});

// ===== CRUD KELAS =====
function openKelas(){document.getElementById('judulKelas').textContent='Tambah Kelas';document.getElementById('kId').value=0;['kNama','kJurusan','kTahun','kWali','kKapasitas'].forEach(x=>document.getElementById(x).value='');}
function hapusKelas(id){document.getElementById('kHapus').value=id;new bootstrap.Modal(document.getElementById('hapusKelasModal')).show();}
<?php if(isset($editKelas)):?>
document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulKelas').textContent='Edit Kelas';document.getElementById('kId').value=<?=$editKelas['id_kelas']?>;document.getElementById('kNama').value='<?=htmlspecialchars($editKelas['nama_kelas'])?>';document.getElementById('kJurusan').value='<?=htmlspecialchars($editKelas['jurusan'])?>';document.getElementById('kTahun').value='<?=htmlspecialchars($editKelas['tahun_ajaran'])?>';document.getElementById('kWali').value='<?=htmlspecialchars($editKelas['wali_kelas'])?>';document.getElementById('kKapasitas').value=<?=$editKelas['kapasitas']?>;new bootstrap.Modal(document.getElementById('modalKelas')).show();});
<?php endif;?>

// ===== CRUD SISWA =====
function openSiswa(){document.getElementById('judulSiswa').textContent='Tambah Siswa';document.getElementById('sId').value=0;['sNis','sNama','sTempat','sTgl','sHP','sEmail','sAlamat'].forEach(x=>document.getElementById(x).value='');['sKelas','sJurusan','sJK'].forEach(x=>document.getElementById(x).value='');document.getElementById('sStatus').value='Aktif';document.getElementById('sTahun').value='';}
function hapusSiswa(id){document.getElementById('sHapus').value=id;new bootstrap.Modal(document.getElementById('hapusSiswaModal')).show();}
<?php if(isset($editSiswa)):?>
document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulSiswa').textContent='Edit Siswa';document.getElementById('sId').value=<?=$editSiswa['id_siswa']?>;document.getElementById('sNis').value='<?=htmlspecialchars($editSiswa['nis'])?>';document.getElementById('sNama').value='<?=htmlspecialchars($editSiswa['nama_lengkap'])?>';document.getElementById('sKelas').value='<?=htmlspecialchars($editSiswa['kelas'])?>';document.getElementById('sJurusan').value='<?=htmlspecialchars($editSiswa['jurusan'])?>';document.getElementById('sJK').value='<?=htmlspecialchars($editSiswa['jenis_kelamin'])?>';document.getElementById('sTempat').value='<?=htmlspecialchars($editSiswa['tempat_lahir'])?>';document.getElementById('sTgl').value='<?=$editSiswa['tanggal_lahir']?>';document.getElementById('sHP').value='<?=htmlspecialchars($editSiswa['no_hp'])?>';document.getElementById('sEmail').value='<?=htmlspecialchars($editSiswa['email'])?>';document.getElementById('sTahun').value=<?=$editSiswa['tahun_masuk']?>;document.getElementById('sStatus').value='<?=htmlspecialchars($editSiswa['status'])?>';document.getElementById('sAlamat').value='<?=htmlspecialchars($editSiswa['alamat'])?>';new bootstrap.Modal(document.getElementById('modalSiswa')).show();});
<?php endif;?>

// ===== CRUD AKUN =====
function openAkun(){document.getElementById('judulAkun').textContent='Tambah Akun';document.getElementById('aId').value=0;document.getElementById('aUser').value='';document.getElementById('aPw').value='';document.getElementById('aPw').required=true;document.getElementById('aPwHint').textContent='Wajib diisi saat tambah akun baru.';document.getElementById('aNama').value='';document.getElementById('aLevel').value='1';}
function hapusAkun(id){document.getElementById('aHapus').value=id;new bootstrap.Modal(document.getElementById('hapusAkunModal')).show();}
<?php if(isset($editAkun)):?>
document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulAkun').textContent='Edit Akun';document.getElementById('aId').value=<?=$editAkun['id_akun']?>;document.getElementById('aUser').value='<?=htmlspecialchars($editAkun['username'])?>';document.getElementById('aPw').value='';document.getElementById('aPw').required=false;document.getElementById('aPwHint').textContent='Kosongkan jika password tidak ingin diubah.';document.getElementById('aNama').value='<?=htmlspecialchars($editAkun['nama_lengkap'])?>';document.getElementById('aLevel').value=<?=$editAkun['level']?>;new bootstrap.Modal(document.getElementById('modalAkun')).show();});
<?php endif;?>
</script>
</body>
</html>