<?php
/* =============================================================
   BACKEND SMKN 3 SUKAWATI — 1 FILE
   Routing: ?page=login | dashboard | siswa | kelas | akun | logout
   ============================================================= */
session_start();

// ===== KONEKSI DATABASE =====
 $koneksi = new mysqli("localhost", "root", "", "db_smkn3sukawati");
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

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
function sidebar($active, $level) {
    $m=[
        ['d'=>'dashboard','i'=>'bi-speedometer2','t'=>'Dashboard','min'=>1],
        ['d'=>'siswa','i'=>'bi-people','t'=>'Data Siswa','min'=>1],
        ['d'=>'kelas','i'=>'bi-building','t'=>'Data Kelas','min'=>2],
        ['d'=>'akun','i'=>'bi-person-gear','t'=>'Data Akun','min'=>3],
    ];
    $h='<aside class="offcanvas-lg offcanvas-start bg-dark text-white" id="sidebar" tabindex="-1" style="width:250px;min-height:100vh;">';
    $h.='<div class="offcanvas-header d-lg-none"><h5 class="offcanvas-title text-white">SMKN 3 Sukawati</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button></div>';
    $h.='<div class="offcanvas-body d-flex flex-column p-3">';
    $h.='<div class="text-center mb-4 pb-3 border-bottom border-secondary"><i class="bi bi-mortarboard-fill fs-1 text-warning"></i><h6 class="mt-2 mb-0">SMKN 3 Sukawati</h6><small class="text-secondary">Backend Panel</small></div>';
    $h.='<nav class="flex-grow-1">';
    foreach($m as $v) {
        if($level>=$v['min']) {
            $ac=($active===$v['d'])?'active bg-primary rounded':'rounded';
            $h.='<a href="?page='.$v['d'].'" class="nav-link text-white d-flex align-items-center mb-1 px-3 py-2 '.$ac.'"><i class="bi '.$v['i'].' me-2"></i>'.$v['t'].'</a>';
        }
    }
    $h.='</nav><div class="border-top border-secondary pt-3 mt-3"><a href="?page=logout" class="nav-link text-danger d-flex align-items-center px-3 py-2"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></div>';
    $h.='</div></aside>';
    return $h;
}
function navbar($title) {
    return '<nav class="navbar navbar-light bg-white shadow-sm px-3"><button class="btn btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar"><i class="bi bi-list fs-5"></i></button><span class="navbar-brand mb-0 h6 ms-2">'.$title.'</span><div class="ms-auto d-flex align-items-center gap-2">'.levelBadge($_SESSION['level']).'<span class="text-muted small">'.htmlspecialchars($_SESSION['nama']).'</span></div></nav>';
}

// ===== ROUTING =====
 $page = isset($_GET['page']) ? $_GET['page'] : 'login';

// Jika sudah login tapi buka halaman login, lempar ke dashboard
if (isset($_SESSION['id_akun']) && $page === 'login') { header("Location: ?page=dashboard"); exit; }
// Jika belum login dan buka halaman lain, lempar ke login
if (!isset($_SESSION['id_akun']) && !in_array($page, ['login','logout'])) { header("Location: ?page=login"); exit; }

// ===== PROSES LOGOUT =====
if ($page === 'logout') { session_destroy(); header("Location: ?page=login"); exit; }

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
if ($page==='kelas') {
    checkAccess(2);
    if (isset($_POST['btn_hapus_kelas'])) {
        $st=$koneksi->prepare("DELETE FROM kelas WHERE id_kelas=?"); $st->bind_param("i",(int)$_POST['id_hapus']); $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data kelas berhasil dihapus.']; header("Location: ?page=kelas"); exit;
    }
    if (isset($_POST['btn_simpan_kelas'])) {
        $id=(int)($_POST['id_kelas']??0);
        $nk=trim($_POST['nama_kelas']); $j=trim($_POST['jurusan']); $ta=trim($_POST['tahun_ajaran']); $wk=trim($_POST['wali_kelas']); $kp=(int)($_POST['kapasitas']??0);
        if ($id===0) { $st=$koneksi->prepare("INSERT INTO kelas (nama_kelas,jurusan,tahun_ajaran,wali_kelas,kapasitas) VALUES(?,?,?,?,?)"); $st->bind_param("ssssi",$nk,$j,$ta,$wk,$kp); $msg='ditambahkan'; }
        else { $st=$koneksi->prepare("UPDATE kelas SET nama_kelas=?,jurusan=?,tahun_ajaran=?,wali_kelas=?,kapasitas=? WHERE id_kelas=?"); $st->bind_param("ssssii",$nk,$j,$ta,$wk,$kp,$id); $msg='diperbarui'; }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data kelas berhasil '.$msg.'.']; header("Location: ?page=kelas"); exit;
    }
    $editKelas=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM kelas WHERE id_kelas=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editKelas=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataKelas=$koneksi->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
}

// ===== PROSES CRUD SISWA =====
if ($page==='siswa') {
    checkAccess(1);
    if (isset($_POST['btn_hapus_siswa'])) {
        $st=$koneksi->prepare("DELETE FROM siswa WHERE id_siswa=?"); $st->bind_param("i",(int)$_POST['id_hapus']); $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Data siswa berhasil dihapus.']; header("Location: ?page=siswa"); exit;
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
        $_SESSION['flash']=['type'=>'success','msg'=>'Data siswa berhasil '.$msg.'.']; header("Location: ?page=siswa"); exit;
    }
    $editSiswa=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM siswa WHERE id_siswa=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editSiswa=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataSiswa=$koneksi->query("SELECT * FROM siswa ORDER BY kelas ASC, nama_lengkap ASC");
}

// ===== PROSES CRUD AKUN =====
if ($page==='akun') {
    checkAccess(3);
    if (isset($_POST['btn_hapus_akun'])) {
        $hid=(int)$_POST['id_hapus'];
        if ($hid===$_SESSION['id_akun']) { $_SESSION['flash']=['type'=>'danger','msg'=>'Tidak bisa hapus akun sendiri.']; }
        else { $st=$koneksi->prepare("DELETE FROM akun WHERE id_akun=?"); $st->bind_param("i",$hid); $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Akun berhasil dihapus.']; }
        header("Location: ?page=akun"); exit;
    }
    if (isset($_POST['btn_simpan_akun'])) {
        $id=(int)($_POST['id_akun']??0); $un=trim($_POST['username']); $pw=trim($_POST['password']); $nl=trim($_POST['nama_lengkap']); $lv=(int)$_POST['level'];
        if ($id===0) {
            if ($pw==='') { $_SESSION['flash']=['type'=>'danger','msg'=>'Password wajib diisi.']; header("Location: ?page=akun"); exit; }
            $st=$koneksi->prepare("INSERT INTO akun (username,password,nama_lengkap,level) VALUES(?,?,?,?)"); $st->bind_param("sssi",$un,md5($pw),$nl,$lv); $msg='ditambahkan';
        } else {
            if ($pw!=='') { $st=$koneksi->prepare("UPDATE akun SET username=?,password=?,nama_lengkap=?,level=? WHERE id_akun=?"); $st->bind_param("sssii",$un,md5($pw),$nl,$lv,$id); }
            else { $st=$koneksi->prepare("UPDATE akun SET username=?,nama_lengkap=?,level=? WHERE id_akun=?"); $st->bind_param("ssii",$un,$nl,$lv,$id); }
            $msg='diperbarui';
        }
        $st->execute(); $st->close();
        $_SESSION['flash']=['type'=>'success','msg'=>'Akun berhasil '.$msg.'.']; header("Location: ?page=akun"); exit;
    }
    $editAkun=null;
    if (isset($_GET['edit'])) { $st=$koneksi->prepare("SELECT * FROM akun WHERE id_akun=?"); $st->bind_param("i",(int)$_GET['edit']); $st->execute(); $editAkun=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataAkun=$koneksi->query("SELECT * FROM akun ORDER BY level ASC, username ASC");
}

// ===== STATS DASHBOARD =====
if ($page==='dashboard') {
    $totalSiswa=$koneksi->query("SELECT COUNT(*) FROM siswa WHERE status='Aktif'")->fetch_row()[0];
    $totalKelas=$koneksi->query("SELECT COUNT(*) FROM kelas")->fetch_row()[0];
    $totalAkun=$koneksi->query("SELECT COUNT(*) FROM akun")->fetch_row()[0];
}

 $koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page==='login'?'Login — ':ucfirst($page).' — ' ?>SMKN 3 Sukawati</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php if ($page === 'login'): ?>
<!-- ============================================================ -->
<!-- HALAMAN LOGIN                                                 -->
<!-- ============================================================ -->
<div class="min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow" style="width:100%;max-width:420px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="bi bi-mortarboard-fill text-warning" style="font-size:48px;"></i>
                <h4 class="mt-2 mb-1">SMKN 3 Sukawati</h4>
                <p class="text-muted small mb-0">Silakan login untuk masuk ke panel</p>
            </div>
            <?php if ($loginError): ?>
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($loginError) ?></div>
            <?php endif; ?>
            <form method="POST" action="?page=login">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required id="pwInput">
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePw()"><i class="bi bi-eye" id="pwEye"></i></button>
                    </div>
                </div>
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
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============================================================ -->
<!-- LAYOUT UTAMA (Sidebar + Navbar + Content)                     -->
<!-- ============================================================ -->
<div class="d-flex">
    <?= sidebar($page, $_SESSION['level']) ?>
    <div class="flex-grow-1 d-flex flex-column">
        <?= navbar(ucfirst($page)) ?>
        <main class="p-4">

        <?php if ($page === 'dashboard'): ?>
        <!-- ======================== DASHBOARD ======================== -->
        <?= flash() ?>
        <div class="mb-4">
            <h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?></h4>
            <p class="text-muted mb-0"><?= levelBadge($_SESSION['level']) ?> — Berikut ringkasan data.</p>
        </div>
        <div class="row g-3 mb-4">
            <?php if ($_SESSION['level']>=1): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3"><i class="bi bi-people-fill text-primary fs-3"></i></div>
                    <div><h3 class="mb-0 fw-bold"><?= $totalSiswa ?></h3><small class="text-muted">Siswa Aktif</small></div>
                </div></div>
            </div>
            <?php endif; ?>
            <?php if ($_SESSION['level']>=2): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 me-3"><i class="bi bi-building-fill text-success fs-3"></i></div>
                    <div><h3 class="mb-0 fw-bold"><?= $totalKelas ?></h3><small class="text-muted">Kelas</small></div>
                </div></div>
            </div>
            <?php endif; ?>
            <?php if ($_SESSION['level']>=3): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center">
                    <div class="rounded-3 bg-danger bg-opacity-10 p-3 me-3"><i class="bi bi-person-gear text-danger fs-3"></i></div>
                    <div><h3 class="mb-0 fw-bold"><?= $totalAkun ?></h3><small class="text-muted">Akun Pengguna</small></div>
                </div></div>
            </div>
            <?php endif; ?>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-shield-check me-2"></i>Panduan Hak Akses</h6></div>
            <div class="card-body"><div class="table-responsive">
                <table class="table table-bordered table-sm mb-0 align-middle">
                    <thead class="table-light"><tr><th>Level</th><th>Data Siswa</th><th>Data Kelas</th><th>Data Akun</th></tr></thead>
                    <tbody>
                        <tr><td><span class="badge bg-info">Operator Siswa</span></td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td><td><i class="bi bi-x-circle-fill text-danger"></i></td><td><i class="bi bi-x-circle-fill text-danger"></i></td></tr>
                        <tr><td><span class="badge bg-warning">Operator Kelas</span></td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td><td><i class="bi bi-x-circle-fill text-danger"></i></td></tr>
                        <tr><td><span class="badge bg-danger">Admin</span></td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td><td><i class="bi bi-check-circle-fill text-success"></i> Full CRUD</td></tr>
                    </tbody>
                </table>
            </div></div>
        </div>

        <?php elseif ($page === 'kelas'): ?>
        <!-- ======================== DATA KELAS ======================== -->
        <?= flash() ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-building me-2"></i>Data Kelas</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKelas" onclick="openKelas()"><i class="bi bi-plus-lg me-1"></i>Tambah Kelas</button>
        </div>
        <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Nama Kelas</th><th>Jurusan</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th class="text-center">Kapasitas</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
                <tbody>
                    <?php if ($dataKelas->num_rows===0): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>
                    <?php else: $no=1; while($k=$dataKelas->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($k['nama_kelas']) ?></td>
                        <td><?= htmlspecialchars($k['jurusan']) ?></td>
                        <td><?= htmlspecialchars($k['tahun_ajaran']) ?></td>
                        <td><?= htmlspecialchars($k['wali_kelas']?:'-') ?></td>
                        <td class="text-center"><?= $k['kapasitas'] ?></td>
                        <td class="text-center">
                            <a href="?page=kelas&edit=<?= $k['id_kelas'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                            <button class="btn btn-danger btn-sm" onclick="hapusKelas(<?= $k['id_kelas'] ?>)"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div></div></div>

        <!-- Modal Form Kelas -->
        <div class="modal fade" id="modalKelas" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
            <form method="POST" action="?page=kelas">
                <div class="modal-header"><h5 class="modal-title" id="judulKelas">Tambah Kelas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id_kelas" id="kId" value="0">
                    <div class="mb-3"><label class="form-label">Nama Kelas</label><input type="text" name="nama_kelas" id="kNama" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Jurusan</label><select name="jurusan" id="kJurusan" class="form-select" required><option value="">-- Pilih --</option><option>Seni Pedalangan</option><option>Seni Karawitan</option><option>Seni Musik Populer</option><option>Seni Tari</option></select></div>
                    <div class="mb-3"><label class="form-label">Tahun Ajaran</label><input type="text" name="tahun_ajaran" id="kTahun" class="form-control" placeholder="2024/2025" required></div>
                    <div class="mb-3"><label class="form-label">Wali Kelas</label><input type="text" name="wali_kelas" id="kWali" class="form-control"></div>
                    <div class="mb-0"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" id="kKapasitas" class="form-control" min="0"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_kelas" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
            </form>
        </div></div></div>

        <!-- Modal Hapus Kelas -->
        <div class="modal fade" id="hapusKelasModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
            <div class="modal-body text-center p-4">
                <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i>
                <h5 class="mt-3">Hapus Data?</h5>
                <p class="text-muted small mb-3">Data yang dihapus tidak dapat dikembalikan.</p>
                <form method="POST"><input type="hidden" name="id_hapus" id="kHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_kelas" class="btn btn-danger btn-sm">Hapus</button></form>
            </div>
        </div></div></div>

        <?php elseif ($page === 'siswa'): ?>
        <!-- ======================== DATA SISWA ======================== -->
        <?= flash() ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Data Siswa</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa" onclick="openSiswa()"><i class="bi bi-plus-lg me-1"></i>Tambah Siswa</button>
        </div>
        <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>NIS</th><th>Nama Lengkap</th><th>Kelas</th><th>Jurusan</th><th class="text-center">L/P</th><th>Status</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
                <tbody>
                    <?php if ($dataSiswa->num_rows===0): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>
                    <?php else: $no=1; while($s=$dataSiswa->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
                        <td class="fw-semibold"><?= htmlspecialchars($s['nama_lengkap']) ?></td>
                        <td><?= htmlspecialchars($s['kelas']) ?></td>
                        <td><small><?= htmlspecialchars($s['jurusan']) ?></small></td>
                        <td class="text-center"><?= $s['jenis_kelamin']==='Laki-laki'?'L':'P' ?></td>
                        <td><span class="badge bg-<?= $s['status']==='Aktif'?'success':'secondary' ?>"><?= $s['status'] ?></span></td>
                        <td class="text-center">
                            <a href="?page=siswa&edit=<?= $s['id_siswa'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                            <button class="btn btn-danger btn-sm" onclick="hapusSiswa(<?= $s['id_siswa'] ?>)"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div></div></div>

        <!-- Modal Form Siswa -->
        <div class="modal fade" id="modalSiswa" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
            <form method="POST" action="?page=siswa">
                <div class="modal-header"><h5 class="modal-title" id="judulSiswa">Tambah Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id_siswa" id="sId" value="0">
                    <div class="row">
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
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_siswa" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
            </form>
        </div></div></div>

        <!-- Modal Hapus Siswa -->
        <div class="modal fade" id="hapusSiswaModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
            <div class="modal-body text-center p-4">
                <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i>
                <h5 class="mt-3">Hapus Data?</h5>
                <p class="text-muted small mb-3">Data siswa yang dihapus tidak dapat dikembalikan.</p>
                <form method="POST"><input type="hidden" name="id_hapus" id="sHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_siswa" class="btn btn-danger btn-sm">Hapus</button></form>
            </div>
        </div></div></div>

        <?php elseif ($page === 'akun'): ?>
        <!-- ======================== DATA AKUN ======================== -->
        <?= flash() ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-person-gear me-2"></i>Data Akun</h5>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAkun" onclick="openAkun()"><i class="bi bi-plus-lg me-1"></i>Tambah Akun</button>
        </div>
        <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover table-striped mb-0 align-middle">
                <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Username</th><th>Nama Lengkap</th><th class="text-center">Level</th><th class="text-center">Dibuat</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
                <tbody>
                    <?php if ($dataAkun->num_rows===0): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada data.</td></tr>
                    <?php else: $no=1; while($a=$dataAkun->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><code><?= htmlspecialchars($a['username']) ?></code></td>
                        <td class="fw-semibold"><?= htmlspecialchars($a['nama_lengkap']) ?></td>
                        <td class="text-center"><?= levelBadge($a['level']) ?></td>
                        <td class="text-center small"><?= date('d M Y',strtotime($a['created_at'])) ?></td>
                        <td class="text-center">
                            <a href="?page=akun&edit=<?= $a['id_akun'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                            <?php if ($a['id_akun']!==$_SESSION['id_akun']): ?>
                            <button class="btn btn-danger btn-sm" onclick="hapusAkun(<?= $a['id_akun'] ?>)"><i class="bi bi-trash"></i></button>
                            <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div></div></div>

        <!-- Modal Form Akun -->
        <div class="modal fade" id="modalAkun" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
            <form method="POST" action="?page=akun">
                <div class="modal-header"><h5 class="modal-title" id="judulAkun">Tambah Akun</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id_akun" id="aId" value="0">
                    <div class="mb-3"><label class="form-label">Username <span class="text-danger">*</span></label><input type="text" name="username" id="aUser" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" id="aPw" class="form-control"><small class="text-muted" id="aPwHint">Wajib diisi saat menambah akun baru.</small></div>
                    <div class="mb-3"><label class="form-label">Nama Lengkap <span class="text-danger">*</span></label><input type="text" name="nama_lengkap" id="aNama" class="form-control" required></div>
                    <div class="mb-0"><label class="form-label">Level <span class="text-danger">*</span></label><select name="level" id="aLevel" class="form-select" required><option value="1">Level 1 — Operator Siswa</option><option value="2">Level 2 — Operator Kelas</option><option value="3">Level 3 — Admin</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_akun" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
            </form>
        </div></div></div>

        <!-- Modal Hapus Akun -->
        <div class="modal fade" id="hapusAkunModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
            <div class="modal-body text-center p-4">
                <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i>
                <h5 class="mt-3">Hapus Akun?</h5>
                <p class="text-muted small mb-3">Akun yang dihapus tidak dapat dikembalikan.</p>
                <form method="POST"><input type="hidden" name="id_hapus" id="aHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_akun" class="btn btn-danger btn-sm">Hapus</button></form>
            </div>
        </div></div></div>

        <?php endif; ?>

        </main>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password login
function togglePw() {
    const i=document.getElementById('pwInput'), e=document.getElementById('pwEye');
    if(i.type==='password'){i.type='text';e.classList.replace('bi-eye','bi-eye-slash');}
    else{i.type='password';e.classList.replace('bi-eye-slash','bi-eye');}
}

// ===== KELAS =====
function openKelas(){
    document.getElementById('judulKelas').textContent='Tambah Kelas';
    document.getElementById('kId').value=0;
    document.getElementById('kNama').value='';
    document.getElementById('kJurusan').value='';
    document.getElementById('kTahun').value='';
    document.getElementById('kWali').value='';
    document.getElementById('kKapasitas').value='';
}
function hapusKelas(id){document.getElementById('kHapus').value=id;new bootstrap.Modal(document.getElementById('hapusKelasModal')).show();}
<?php if (isset($editKelas)): ?>
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('judulKelas').textContent='Edit Kelas';
    document.getElementById('kId').value=<?= $editKelas['id_kelas'] ?>;
    document.getElementById('kNama').value='<?= htmlspecialchars($editKelas['nama_kelas']) ?>';
    document.getElementById('kJurusan').value='<?= htmlspecialchars($editKelas['jurusan']) ?>';
    document.getElementById('kTahun').value='<?= htmlspecialchars($editKelas['tahun_ajaran']) ?>';
    document.getElementById('kWali').value='<?= htmlspecialchars($editKelas['wali_kelas']) ?>';
    document.getElementById('kKapasitas').value=<?= $editKelas['kapasitas'] ?>;
    new bootstrap.Modal(document.getElementById('modalKelas')).show();
});
<?php endif; ?>

// ===== SISWA =====
function openSiswa(){
    document.getElementById('judulSiswa').textContent='Tambah Siswa';
    document.getElementById('sId').value=0;
    ['sNis','sNama','sTempat','sTgl','sHP','sEmail','sAlamat'].forEach(x=>document.getElementById(x).value='');
    ['sKelas','sJurusan','sJK'].forEach(x=>document.getElementById(x).value='');
    document.getElementById('sStatus').value='Aktif';
    document.getElementById('sTahun').value='';
}
function hapusSiswa(id){document.getElementById('sHapus').value=id;new bootstrap.Modal(document.getElementById('hapusSiswaModal')).show();}
<?php if (isset($editSiswa)): ?>
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('judulSiswa').textContent='Edit Siswa';
    document.getElementById('sId').value=<?= $editSiswa['id_siswa'] ?>;
    document.getElementById('sNis').value='<?= htmlspecialchars($editSiswa['nis']) ?>';
    document.getElementById('sNama').value='<?= htmlspecialchars($editSiswa['nama_lengkap']) ?>';
    document.getElementById('sKelas').value='<?= htmlspecialchars($editSiswa['kelas']) ?>';
    document.getElementById('sJurusan').value='<?= htmlspecialchars($editSiswa['jurusan']) ?>';
    document.getElementById('sJK').value='<?= htmlspecialchars($editSiswa['jenis_kelamin']) ?>';
    document.getElementById('sTempat').value='<?= htmlspecialchars($editSiswa['tempat_lahir']) ?>';
    document.getElementById('sTgl').value='<?= $editSiswa['tanggal_lahir'] ?>';
    document.getElementById('sHP').value='<?= htmlspecialchars($editSiswa['no_hp']) ?>';
    document.getElementById('sEmail').value='<?= htmlspecialchars($editSiswa['email']) ?>';
    document.getElementById('sTahun').value=<?= $editSiswa['tahun_masuk'] ?>;
    document.getElementById('sStatus').value='<?= htmlspecialchars($editSiswa['status']) ?>';
    document.getElementById('sAlamat').value='<?= htmlspecialchars($editSiswa['alamat']) ?>';
    new bootstrap.Modal(document.getElementById('modalSiswa')).show();
});
<?php endif; ?>

// ===== AKUN =====
function openAkun(){
    document.getElementById('judulAkun').textContent='Tambah Akun';
    document.getElementById('aId').value=0;
    document.getElementById('aUser').value='';
    document.getElementById('aPw').value='';
    document.getElementById('aPw').required=true;
    document.getElementById('aPwHint').textContent='Wajib diisi saat menambah akun baru.';
    document.getElementById('aNama').value='';
    document.getElementById('aLevel').value='1';
}
function hapusAkun(id){document.getElementById('aHapus').value=id;new bootstrap.Modal(document.getElementById('hapusAkunModal')).show();}
<?php if (isset($editAkun)): ?>
document.addEventListener('DOMContentLoaded',function(){
    document.getElementById('judulAkun').textContent='Edit Akun';
    document.getElementById('aId').value=<?= $editAkun['id_akun'] ?>;
    document.getElementById('aUser').value='<?= htmlspecialchars($editAkun['username']) ?>';
    document.getElementById('aPw').value='';
    document.getElementById('aPw').required=false;
    document.getElementById('aPwHint').textContent='Kosongkan jika password tidak ingin diubah.';
    document.getElementById('aNama').value='<?= htmlspecialchars($editAkun['nama_lengkap']) ?>';
    document.getElementById('aLevel').value=<?= $editAkun['level'] ?>;
    new bootstrap.Modal(document.getElementById('modalAkun')).show();
});
<?php endif; ?>
</script>
</body>
</html>