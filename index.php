<?php
session_start();

 $koneksi = new mysqli("localhost", "root", "", "db_smkn3sukawati");
if ($koneksi->connect_error) die("Koneksi gagal: " . $koneksi->connect_error);

 $uploadDir = "assets/img/galeri/";
if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }

function checkAuth() { if (!isset($_SESSION['id_akun'])) { header("Location: ?page=login"); exit; } }
function checkAccess($lvl) { if ($_SESSION['level'] < $lvl) { $_SESSION['flash'] = ['type'=>'danger','msg'=>'Anda tidak memiliki hak akses.']; header("Location: ?page=dashboard"); exit; } }
function levelName($l) { return [1=>'Operator Siswa',2=>'Operator Kelas',3=>'Admin'][$l]??'Unknown'; }
function levelBadge($l) { $c=[1=>'info',2=>'warning',3=>'danger']; return '<span class="badge bg-'.($c[$l]??'secondary').'">'.levelName($l).'</span>'; }
function flash() { if (isset($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); return '<div class="alert alert-'.$f['type'].' alert-dismissible fade show">'.$f['msg'].'<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'; } return ''; }
function selectedIf($val, $current) { return (!empty($val) && $val === $current) ? 'selected' : ''; }
function fVal($val, $def='') { return !empty($val) ? htmlspecialchars($val) : $def; }

 $page = isset($_GET['page']) ? $_GET['page'] : '';
if ($page === 'logout') { session_destroy(); header("Location: ?page="); exit; }
if (isset($_SESSION['id_akun']) && $page === 'login') { header("Location: ?page=dashboard"); exit; }
 $adminPages = ['dashboard','admin-siswa','admin-kelas','admin-akun','admin-galeri','admin-berita'];
if (!isset($_SESSION['id_akun']) && in_array($page, $adminPages)) { header("Location: ?page=login"); exit; }

// ===== LOGIN =====
 $loginError = '';
if ($page === 'login' && $_SERVER['REQUEST_METHOD']==='POST') {
    $u = trim($_POST['username']??''); $p = trim($_POST['password']??'');
    if ($u===''||$p==='') { $loginError='Username dan password wajib diisi.'; }
    else { 
        $st=$koneksi->prepare("SELECT * FROM akun WHERE username=?"); $st->bind_param("s",$u); $st->execute();
        if ($r=$st->get_result()->fetch_assoc()) { 
            if (md5($p)===$r['password']) { 
                $_SESSION['id_akun']=$r['id_akun']; $_SESSION['username']=$r['username']; $_SESSION['nama']=$r['nama_lengkap']; $_SESSION['level']=$r['level']; 
                header("Location: ?page=dashboard"); exit; 
            } else { $loginError='Password salah.'; } 
        } else { $loginError='Username tidak ditemukan.'; } 
    }
}

// ===== CRUD KELAS =====
if ($page==='admin-kelas') {
    checkAccess(2);
    if (isset($_POST['btn_hapus_kelas'])) { 
        $hid = (int)$_POST['id_hapus'];
        $st=$koneksi->prepare("DELETE FROM kelas WHERE id_kelas=?"); $st->bind_param("i", $hid); $st->execute(); $st->close(); 
        $_SESSION['flash']=['type'=>'success','msg'=>'Kelas dihapus.']; header("Location: ?page=admin-kelas"); exit; 
    }
    if (isset($_POST['btn_simpan_kelas'])) { 
        $id=(int)($_POST['id_kelas']??0); $nk=trim($_POST['nama_kelas']); $j=trim($_POST['jurusan']); $ta=trim($_POST['tahun_ajaran']); $wk=trim($_POST['wali_kelas']); $kp=(int)($_POST['kapasitas']??0);
        if($id===0){$st=$koneksi->prepare("INSERT INTO kelas (nama_kelas,jurusan,tahun_ajaran,wali_kelas,kapasitas) VALUES(?,?,?,?,?)");$st->bind_param("ssssi",$nk,$j,$ta,$wk,$kp);$m='ditambahkan';}
        else{$st=$koneksi->prepare("UPDATE kelas SET nama_kelas=?,jurusan=?,tahun_ajaran=?,wali_kelas=?,kapasitas=? WHERE id_kelas=?");$st->bind_param("ssssii",$nk,$j,$ta,$wk,$kp,$id);$m='diperbarui';} 
        $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Kelas '.$m.'.']; header("Location: ?page=admin-kelas"); exit; 
    }
    $editKelas=null; 
    if(isset($_GET['edit'])){ $eid = (int)$_GET['edit']; $st=$koneksi->prepare("SELECT * FROM kelas WHERE id_kelas=?"); $st->bind_param("i", $eid); $st->execute(); $editKelas=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataKelas=$koneksi->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
}

// ===== CRUD SISWA =====
if ($page==='admin-siswa') {
    checkAccess(1);
    if (isset($_POST['btn_hapus_siswa'])) { 
        $hid = (int)$_POST['id_hapus'];
        $st=$koneksi->prepare("DELETE FROM siswa WHERE id_siswa=?"); $st->bind_param("i", $hid); $st->execute(); $st->close(); 
        $_SESSION['flash']=['type'=>'success','msg'=>'Siswa dihapus.']; header("Location: ?page=admin-siswa"); exit; 
    }
    if (isset($_POST['btn_simpan_siswa'])) { 
        $id=(int)($_POST['id_siswa']??0); $nis=trim($_POST['nis']); $nl=trim($_POST['nama_lengkap']); $kls=trim($_POST['kelas']); $jur=trim($_POST['jurusan']); $tl=trim($_POST['tempat_lahir']); $tgl=trim($_POST['tanggal_lahir'])?:null; $jk=trim($_POST['jenis_kelamin']); $alm=trim($_POST['alamat']); $hp=trim($_POST['no_hp']); $em=trim($_POST['email']); $tm=trim($_POST['tahun_masuk'])?:null; $stt=trim($_POST['status']);
        if($id===0){$st=$koneksi->prepare("INSERT INTO siswa (nis,nama_lengkap,kelas,jurusan,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,no_hp,email,tahun_masuk,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");$st->bind_param("ssssssssssis",$nis,$nl,$kls,$jur,$tl,$tgl,$jk,$alm,$hp,$em,$tm,$stt);$m='ditambahkan';}
        else{$st=$koneksi->prepare("UPDATE siswa SET nis=?,nama_lengkap=?,kelas=?,jurusan=?,tempat_lahir=?,tanggal_lahir=?,jenis_kelamin=?,alamat=?,no_hp=?,email=?,tahun_masuk=?,status=? WHERE id_siswa=?");$st->bind_param("ssssssssssisi",$nis,$nl,$kls,$jur,$tl,$tgl,$jk,$alm,$hp,$em,$tm,$stt,$id);$m='diperbarui';} 
        $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Siswa '.$m.'.']; header("Location: ?page=admin-siswa"); exit; 
    }
    $editSiswa=null; 
    if(isset($_GET['edit'])){ $eid = (int)$_GET['edit']; $st=$koneksi->prepare("SELECT * FROM siswa WHERE id_siswa=?"); $st->bind_param("i", $eid); $st->execute(); $editSiswa=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataSiswaAdmin=$koneksi->query("SELECT * FROM siswa ORDER BY kelas ASC, nama_lengkap ASC");
}

// ===== CRUD AKUN =====
if ($page==='admin-akun') {
    checkAccess(3);
    if (isset($_POST['btn_hapus_akun'])) { 
        $hid = (int)$_POST['id_hapus'];
        if($hid===$_SESSION['id_akun']){$_SESSION['flash']=['type'=>'danger','msg'=>'Tidak bisa hapus akun sendiri.'];}
        else{$st=$koneksi->prepare("DELETE FROM akun WHERE id_akun=?");$st->bind_param("i",$hid);$st->execute();$st->close();$_SESSION['flash']=['type'=>'success','msg'=>'Akun dihapus.'];} 
        header("Location: ?page=admin-akun"); exit; 
    }
    if (isset($_POST['btn_simpan_akun'])) { 
        $id=(int)($_POST['id_akun']??0); $un=trim($_POST['username']); $pw=trim($_POST['password']); $nl=trim($_POST['nama_lengkap']); $lv=(int)$_POST['level'];
        if($id===0){
            if($pw===''){$_SESSION['flash']=['type'=>'danger','msg'=>'Password wajib diisi.'];header("Location: ?page=admin-akun");exit;}
            $hashPw = md5($pw); $st=$koneksi->prepare("INSERT INTO akun (username,password,nama_lengkap,level) VALUES(?,?,?,?)");$st->bind_param("sssi",$un,$hashPw,$nl,$lv);$m='ditambahkan';
        }else{
            if($pw!==''){$hashPw = md5($pw); $st=$koneksi->prepare("UPDATE akun SET username=?,password=?,nama_lengkap=?,level=? WHERE id_akun=?");$st->bind_param("sssii",$un,$hashPw,$nl,$lv,$id);}
            else{$st=$koneksi->prepare("UPDATE akun SET username=?,nama_lengkap=?,level=? WHERE id_akun=?");$st->bind_param("ssii",$un,$nl,$lv,$id);}
            $m='diperbarui';
        } 
        $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Akun '.$m.'.']; header("Location: ?page=admin-akun"); exit; 
    }
    $editAkun=null; 
    if(isset($_GET['edit'])){ $eid = (int)$_GET['edit']; $st=$koneksi->prepare("SELECT * FROM akun WHERE id_akun=?"); $st->bind_param("i", $eid); $st->execute(); $editAkun=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataAkun=$koneksi->query("SELECT * FROM akun ORDER BY level ASC, username ASC");
}

// ===== CRUD GALERI =====
if ($page==='admin-galeri') {
    checkAccess(3);
    if (isset($_POST['btn_hapus_galeri'])) { 
        $hid = (int)$_POST['id_hapus']; 
        $st=$koneksi->prepare("SELECT file_gambar FROM galeri WHERE id_galeri=?");$st->bind_param("i",$hid);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close(); 
        if($row&&file_exists($uploadDir.$row['file_gambar'])){unlink($uploadDir.$row['file_gambar']);} 
        $st=$koneksi->prepare("DELETE FROM galeri WHERE id_galeri=?");$st->bind_param("i",$hid);$st->execute();$st->close(); 
        $_SESSION['flash']=['type'=>'success','msg'=>'Galeri dihapus.']; header("Location: ?page=admin-galeri"); exit; 
    }
    if (isset($_POST['btn_simpan_galeri'])) { 
        $id=(int)($_POST['id_galeri']??0); $judul=trim($_POST['judul']); $deskripsi=trim($_POST['deskripsi']); $kategori=trim($_POST['kategori']); $fileGambar='';
                if(isset($_FILES['file_gambar']) && $_FILES['file_gambar']['error']===UPLOAD_ERR_OK){
            $allowed=['jpg','jpeg','png','gif','webp'];$ext=strtolower(pathinfo($_FILES['file_gambar']['name'],PATHINFO_EXTENSION));
            if(in_array($ext,$allowed)){
                $newName=uniqid().'.'.$ext;
                if(move_uploaded_file($_FILES['file_gambar']['tmp_name'],$uploadDir.$newName)){
                    $fileGambar=$newName;
                    if($id>0){$st=$koneksi->prepare("SELECT file_gambar FROM galeri WHERE id_galeri=?");$st->bind_param("i",$id);$st->execute();$old=$st->get_result()->fetch_assoc();$st->close();if($old&&file_exists($uploadDir.$old['file_gambar'])){unlink($uploadDir.$old['file_gambar']);}}
                }
            }else{$_SESSION['flash']=['type'=>'danger','msg'=>'Format file harus jpg, png, gif, atau webp.'];header("Location: ?page=admin-galeri");exit;}
        }
        if($id===0){
            if($fileGambar===''){$_SESSION['flash']=['type'=>'danger','msg'=>'File gambar wajib diupload.'];header("Location: ?page=admin-galeri");exit;}
            $st=$koneksi->prepare("INSERT INTO galeri (judul,deskripsi,kategori,file_gambar) VALUES (?,?,?,?)");$st->bind_param("ssss",$judul,$deskripsi,$kategori,$fileGambar);$m='ditambahkan';
        }else{
            if($fileGambar!==''){$st=$koneksi->prepare("UPDATE galeri SET judul=?,deskripsi=?,kategori=?,file_gambar=? WHERE id_galeri=?");$st->bind_param("ssssi",$judul,$deskripsi,$kategori,$fileGambar,$id);}
            else{$st=$koneksi->prepare("UPDATE galeri SET judul=?,deskripsi=?,kategori=? WHERE id_galeri=?");$st->bind_param("sssi",$judul,$deskripsi,$kategori,$id);}
            $m='diperbarui';
        } 
        $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Galeri '.$m.'.']; header("Location: ?page=admin-galeri"); exit; 
    }
    $editGaleri=null; 
    if(isset($_GET['edit'])){ $eid = (int)$_GET['edit']; $st=$koneksi->prepare("SELECT * FROM galeri WHERE id_galeri=?"); $st->bind_param("i", $eid); $st->execute(); $editGaleri=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataGaleri=$koneksi->query("SELECT * FROM galeri ORDER BY id_galeri DESC");
}

// ===== CRUD BERITA =====
if ($page==='admin-berita') {
    checkAccess(3);
    if (isset($_POST['btn_hapus_berita'])) { 
        $hid = (int)$_POST['id_hapus'];
        $st=$koneksi->prepare("DELETE FROM berita WHERE id_berita=?"); $st->bind_param("i", $hid); $st->execute(); $st->close(); 
        $_SESSION['flash']=['type'=>'success','msg'=>'Berita dihapus.']; header("Location: ?page=admin-berita"); exit; 
    }
    if (isset($_POST['btn_simpan_berita'])) { 
        $id=(int)($_POST['id_berita']??0); $judul=trim($_POST['judul']); $isi=trim($_POST['isi_berita']); $penulis=trim($_POST['penulis']);
        if($id===0){$st=$koneksi->prepare("INSERT INTO berita (judul,isi_berita,penulis) VALUES (?,?,?)");$st->bind_param("sss",$judul,$isi,$penulis);$m='ditambahkan';}
        else{$st=$koneksi->prepare("UPDATE berita SET judul=?,isi_berita=?,penulis=? WHERE id_berita=?");$st->bind_param("sssi",$judul,$isi,$penulis,$id);$m='diperbarui';} 
        $st->execute(); $st->close(); $_SESSION['flash']=['type'=>'success','msg'=>'Berita '.$m.'.']; header("Location: ?page=admin-berita"); exit; 
    }
    $editBerita=null; 
    if(isset($_GET['edit'])){ $eid = (int)$_GET['edit']; $st=$koneksi->prepare("SELECT * FROM berita WHERE id_berita=?"); $st->bind_param("i", $eid); $st->execute(); $editBerita=$st->get_result()->fetch_assoc(); $st->close(); }
    $dataBeritaAdmin=$koneksi->query("SELECT * FROM berita ORDER BY id_berita DESC");
}

// ===== STATS DASHBOARD =====
if ($page==='dashboard') {
    $totalSiswa=$koneksi->query("SELECT COUNT(*) FROM siswa WHERE status='Aktif'")->fetch_row()[0];
    $totalKelas=$koneksi->query("SELECT COUNT(*) FROM kelas")->fetch_row()[0];
    $totalGaleri=$koneksi->query("SELECT COUNT(*) FROM galeri")->fetch_row()[0];
    $totalBerita=$koneksi->query("SELECT COUNT(*) FROM berita")->fetch_row()[0];
    $totalAkun=$koneksi->query("SELECT COUNT(*) FROM akun")->fetch_row()[0];
}

// ===== DATA FRONTEND: SISWA =====
 $fk_kelas=isset($_GET['kelas'])?$_GET['kelas']:''; $fk_jurusan=isset($_GET['jurusan'])?$_GET['jurusan']:''; $fk_search=isset($_GET['search'])?$_GET['search']:'';
 $sql_publik="SELECT * FROM siswa WHERE status='Aktif'";
if(!empty($fk_kelas)){$sql_publik.=" AND kelas='".$koneksi->real_escape_string($fk_kelas)."'";}
if(!empty($fk_jurusan)){$sql_publik.=" AND jurusan='".$koneksi->real_escape_string($fk_jurusan)."'";}
if(!empty($fk_search)){$s=$koneksi->real_escape_string($fk_search);$sql_publik.=" AND (nama_lengkap LIKE '%$s%' OR nis LIKE '%$s%')";}
 $sql_publik.=" ORDER BY kelas ASC, nama_lengkap ASC";
 $bulan_indo=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 $res_publik=$koneksi->query($sql_publik); $siswa_publik=[];
while($row=$res_publik->fetch_assoc()){if(!empty($row['tanggal_lahir'])){$t=explode('-',$row['tanggal_lahir']);$row['ttl']=$row['tempat_lahir'].', '.(int)$t[2].' '.$bulan_indo[(int)$t[1]].' '.$t[0];}else{$row['ttl']=$row['tempat_lahir'].', -';}$w=explode(' ',$row['nama_lengkap']);$row['inisial']=count($w)>=2?strtoupper($w[0][0].$w[1][0]):strtoupper(substr($row['nama_lengkap'],0,2));$siswa_publik[]=$row;}
 $jumlah_publik=count($siswa_publik);
  $warnaJurusan=[
    'Seni Pedalangan' => ['g'=>'linear-gradient(160deg, #4a1114 0%, #8b2a2d 100%)', 'b'=>'rgba(139,42,45,0.4)'],
    'Seni Karawitan'  => ['g'=>'linear-gradient(160deg, #5c4215 0%, #b8860b 100%)', 'b'=>'rgba(184,134,11,0.4)'],
    'Seni Musik Populer' => ['g'=>'linear-gradient(160deg, #1a2a3a 0%, #2c3e50 100%)', 'b'=>'rgba(44,62,80,0.4)'],
    'Seni Tari'       => ['g'=>'linear-gradient(160deg, #1a3c34 0%, #2d5a46 100%)', 'b'=>'rgba(45,90,70,0.4)']
];

// ===== DATA FRONTEND: GALERI =====
 $filterMap=['Acara'=>'filter-app','Kegiatan'=>'filter-product','Kunjungan'=>'filter-branding'];
 $res_galeri=$koneksi->query("SELECT * FROM galeri ORDER BY id_galeri DESC"); $galeri_publik=[];
while($row=$res_galeri->fetch_assoc()){$row['filter_class']=$filterMap[$row['kategori']]??'filter-app';$row['img_path']=$uploadDir.$row['file_gambar'];$galeri_publik[]=$row;}

// ===== DATA FRONTEND: BERITA =====
 $berita_publik=[];
 $res_berita=$koneksi->query("SELECT * FROM berita ORDER BY id_berita DESC");
while($row=$res_berita->fetch_assoc()){$berita_publik[]=$row;}

 $koneksi->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport"><title>SMKN 3 Sukawati</title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com" rel="preconnect"><link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@300;400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <style>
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
    .data-siswa .btn-detail{background:#3a3a3a;color:#fff;border:none;padding:6px 20px;border-radius:20px;font-size:12px;font-weight:500;cursor:pointer;transition:all .3s}
    .data-siswa .btn-detail:hover{background:#222;color:#fff}
    .data-siswa .btn-detail:hover{opacity:.9;transform:scale(1.03)}
    .data-siswa .empty-state{text-align:center;padding:60px 20px}.data-siswa .empty-state i{font-size:48px;color:#ccc}
    .modal-detail .modal-header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;border:none}
    .modal-detail .modal-header .btn-close{filter:brightness(0) invert(1)}
    .modal-detail .modal-avatar{width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);display:flex;align-items:center;justify-content:center;margin:0 auto 15px;font-size:36px;color:#fff;font-weight:700}
    .modal-detail .detail-table{width:100%}
    .modal-detail .detail-table tr td{padding:8px 0;font-size:14px;border-bottom:1px solid #f0f0f0;vertical-align:top}
    .modal-detail .detail-table tr td:first-child{color:#6c757d;width:130px;font-weight:500}
    .modal-detail .detail-table tr td:last-child{color:#333;font-weight:600}
    .nav-login-btn{margin-top:auto!important;padding-top:12px!important;border-top:1px solid rgba(255,255,255,.15)!important}
    .nav-login-btn a{color:rgba(255,255,255,.7)!important;font-size:13px!important}.nav-login-btn a:hover{color:#fff!important}
    .admin-wrap{display:flex;min-height:100vh}
    .admin-sidebar{width:250px;background:#1a1a2e;color:#fff;display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:1040;transition:transform .3s}
    .admin-sidebar .logo-area{text-align:center;padding:24px 16px;border-bottom:1px solid rgba(255,255,255,.1)}
    .admin-sidebar .logo-area i{font-size:40px;color:#ffc107}.admin-sidebar .logo-area h6{margin:8px 0 0}.admin-sidebar .logo-area small{color:rgba(255,255,255,.5);font-size:11px}
    .admin-sidebar .menu-area{flex-grow:1;padding:16px 8px;overflow-y:auto}
    .admin-sidebar .menu-area a{display:flex;align-items:center;padding:10px 16px;color:rgba(255,255,255,.7);text-decoration:none;border-radius:8px;margin-bottom:2px;font-size:14px;transition:all .2s}
    .admin-sidebar .menu-area a:hover,.admin-sidebar .menu-area a.active{background:#667eea;color:#fff}
    .admin-sidebar .menu-area a i{margin-right:10px;font-size:16px;width:20px;text-align:center}
    .admin-sidebar .bottom-area{padding:12px 8px;border-top:1px solid rgba(255,255,255,.1)}
    .admin-sidebar .bottom-area a{display:flex;align-items:center;padding:10px 16px;color:#ff6b6b;text-decoration:none;border-radius:8px;font-size:14px}
    .admin-sidebar .bottom-area a.go-web{color:rgba(255,255,255,.7)}
    .admin-sidebar .bottom-area a:hover{background:rgba(255,107,107,.1)}.admin-sidebar .bottom-area a.go-web:hover{background:rgba(255,255,255,.1);color:#fff}
    .admin-sidebar .bottom-area a i{margin-right:10px}
    .admin-main{margin-left:250px;flex-grow:1;background:#f5f6fa;min-height:100vh}
    .admin-topbar{background:#fff;padding:12px 24px;display:flex;align-items:center;box-shadow:0 1px 3px rgba(0,0,0,.08);position:sticky;top:0;z-index:1030}
    .admin-topbar .hamburger{display:none;background:none;border:none;font-size:20px;cursor:pointer}
    .admin-topbar .page-title{margin:0 0 0 12px;font-size:16px;font-weight:600}
    .admin-topbar .user-info{margin-left:auto;display:flex;align-items:center;gap:10px}
    .admin-content{padding:24px}
    .admin-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1035}
    @media(max-width:991px){.admin-sidebar{transform:translateX(-100%)}.admin-sidebar.show{transform:translateX(0)}.admin-overlay.show{display:block}.admin-main{margin-left:0}.admin-topbar .hamburger{display:block}}
    .galeri-thumb{width:60px;height:45px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6}
    .portfolio-content{border-radius:8px;overflow:hidden}
    .portfolio-content img{width:100%;height:250px;object-fit:cover;transition:transform .3s}
    .portfolio-content:hover img{transform:scale(1.05)}
    .portfolio-info{position:absolute;inset:0;background:rgba(0,0,0,.5);display:flex;flex-direction:column;justify-content:space-between;align-items:center;padding:15px;opacity:0;transition:all .3s}
    .portfolio-content:hover .portfolio-info{opacity:1}
    .portfolio-info a i{font-size:28px;color:#fff;transition:transform .3s}
    .portfolio-info a:hover i{transform:scale(1.2)}
    .portfolio-info h4{color:#fff;margin:0;font-size:14px;font-weight:600;width:100%;text-align:center;background:rgba(0,0,0,.3);padding:8px;border-radius:4px}
    .galeri-preview{max-height:200px;border-radius:8px}
    /* Berita Frontend */
    .berita-card{background:#fff;border-radius:12px;border:1px solid #e9ecef;overflow:hidden;transition:all .3s;height:100%;display:flex;flex-direction:column}
    .berita-card:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(0,0,0,.1)}
    .berita-card-body{padding:24px;flex-grow:1}
    .berita-date{color:#667eea;font-size:12px;font-weight:600}
    .berita-title{font-size:18px;font-weight:700;margin:8px 0;color:#333}
    .berita-text{color:#666;font-size:14px;line-height:1.6}
    .berita-footer{padding:12px 24px;border-top:1px solid #f0f0f0;background:#fafafa}
    .berita-footer span{color:#999;font-size:12px}
     /* Logo Admin Sidebar */
    .admin-logo-img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid rgba(255, 255, 255, 0.3);
    }
    /* Halaman Login */
.login-bg {
    background: linear-gradient(135deg, #2c1810 0%, #1a1a2e 50%, #1a3c34 100%);
    background-attachment: fixed;
    position: relative;
}
.login-bg::before {
    content: "";
    position: absolute;
    inset: 0;
    background: url('https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/kerawitan.png') center center no-repeat;
    background-size: cover;
    opacity: 0.08;
}
.login-logo-img {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid rgba(255, 255, 255, 0.4);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
}
.login-subtitle {
    color: rgba(255, 255, 255, 0.6) !important;
    font-size: 14px;
    letter-spacing: 1px;
}
.login-btn {
    background: #b8860b;
    border: none;
    color: #fff;
    padding: 12px;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.3s;
}
.login-btn:hover {
    background: #8b2a2d;
    color: #fff;
}
.login-link {
    color: rgba(255, 255, 255, 0.5) !important;
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 6px 16px;
    border-radius: 20px;
    transition: all 0.3s;
}
.login-link:hover {
    color: #fff !important;
    border-color: rgba(255, 255, 255, 0.5);
    background: rgba(255, 255, 255, 0.1);
}

/* ============================================
   UBAH WARNA TEMA ADMIN DARI UNGU KE HIJAU
   ============================================ */

/* 1. Sidebar Menu yang Sedang Aktif (Dari ungu jadi hijau tua) */
.admin-sidebar .menu-area a.active,
.admin-sidebar .menu-area a:hover {
    background: #2d6a4f !important; /* Hijau tua elegan */
    color: #fff !important;
}

/* 2. Semua Tombol Tambah (btn-primary dari biru jadi hijau) */
.admin-content .btn-primary {
    background-color: #2d6a4f !important;
    border-color: #2d6a4f !important;
}
.admin-content .btn-primary:hover,
.admin-content .btn-primary:focus {
    background-color: #1b4332 !important; /* Hijau lebih gelap saat hover */
    border-color: #1b4332 !important;
}

/* 3. Badge Status Aktif di Tabel (Opsional, jika ada yang biru) */
.admin-content .badge.bg-primary {
    background-color: #2d6a4f !important;
}

/* 4. Ikon Statistik di Dashboard yang tadinya biru/ungu */
.admin-content .bg-primary.bg-opacity-10 {
    background-color: rgba(45, 106, 79, 0.1) !important;
}
.admin-content .text-primary {
    color: #2d6a4f !important;
}

/* 5. Ikon Galeri yang tadinya kuning/warning, biarkan tapi kita sesuaikan sedikit opsional */
  
/* 1. Warna latar belakang saat menu di-hover atau aktif */
.navmenu a:hover::after,
.navmenu a.active::after {
    background: linear-gradient(90deg, #2d6a4f 0%, rgba(45, 106, 79, 0.1) 100%) !important;
}

/* 2. Warna teks DAN icon saat menu di-hover atau aktif */
.navmenu a:hover,
.navmenu a.active {
    color: #52b788 !important;
    text-shadow: 0 0 8px rgba(45, 106, 79, 0.4) !important;
}

/* 3. Memaksa ikon (bi-house, bi-people, dll) ikut berubah warna */
.navmenu .navicon {
    color: rgba(255, 255, 255, 0.6) !important;
    transition: color 0.3s ease !important;
}

.navmenu a:hover .navicon,
.navmenu a.active .navicon {
    color: #52b788 !important;
}

/* 4. Ikon Sosial Media di atas sidebar */
.social-links a {
    color: rgba(255, 255, 255, 0.5) !important;
    transition: color 0.3s ease, transform 0.3s ease !important;
}

.social-links a:hover {
    color: #52b788 !important;
    transform: translateY(-2px) !important;
}  
  </style>
</head>
<body class="index-page">

<?php if ($page === 'login'): ?>
<div class="min-vh-100 d-flex align-items-center justify-content-center login-bg">
  <div class="card shadow" style="width:100%;max-width:420px;border:none;"><div class="card-body p-4">
    <div class="text-center mb-4">
  <img src="https://insiturecordings.org/wp-content/uploads/2024/07/KOKAR.jpeg" alt="Logo" class="login-logo-img">
  <h4 class="mt-3 mb-1 text-white">SMKN 3 Sukawati</h4>
  <p class="login-subtitle mb-0">Login ke Panel Admin</p>
</div>
    <?php if($loginError):?><div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i><?=htmlspecialchars($loginError)?></div><?php endif;?>
    <form method="POST" action="?page=login">
      <div class="mb-3"><label class="form-label small fw-semibold">Username</label><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-person"></i></span><input type="text" name="username" class="form-control" required autofocus></div></div>
      <div class="mb-4"><label class="form-label small fw-semibold">Password</label><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-lock"></i></span><input type="password" name="password" class="form-control" required id="pwInput"><button class="btn btn-outline-secondary" type="button" onclick="togglePw()"><i class="bi bi-eye" id="pwEye"></i></button></div></div>
      <button type="submit" class="btn login-btn w-100 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Login</button>
    </form>

    <div class="text-center mt-3"><a href="<?= $_SERVER['PHP_SELF'] ?>" class="login-link small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Website</a></div>
  </div></div>
</div>

<?php elseif (in_array($page, $adminPages)): ?>
<div class="admin-wrap">
  <div class="admin-overlay" id="adminOverlay" onclick="closeSidebar()"></div>
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="logo-area">
    <img src="https://insiturecordings.org/wp-content/uploads/2024/07/KOKAR.jpeg" alt="Logo" class="admin-logo-img">
    <h6 class="text-white mt-2 mb-0">SMKN 3 SUKAWATI</h6>
    <small class="text-secondary">Panel Admin</small>
</div>
    <div class="menu-area">
      <?php foreach([['p'=>'dashboard','i'=>'bi-speedometer2','t'=>'Dashboard','min'=>1],['p'=>'admin-siswa','i'=>'bi-people','t'=>'Data Siswa','min'=>1],['p'=>'admin-kelas','i'=>'bi-building','t'=>'Data Kelas','min'=>2],['p'=>'admin-galeri','i'=>'bi-images','t'=>'Data Galeri','min'=>3],['p'=>'admin-berita','i'=>'bi-newspaper','t'=>'Data Berita','min'=>3],['p'=>'admin-akun','i'=>'bi-person-gear','t'=>'Data Akun','min'=>3]] as $m){if($_SESSION['level']>=$m['min']){$ac=($page===$m['p'])?'active':'';echo '<a href="?page='.$m['p'].'" class="'.$ac.'"><i class="bi '.$m['i'].'"></i>'.$m['t'].'</a>';}} ?>
    </div>
    <div class="bottom-area"><a href="<?= $_SERVER['PHP_SELF'] ?>" class="go-web"><i class="bi bi-globe"></i>Ke Website</a><a href="?page=logout"><i class="bi bi-box-arrow-left"></i>Logout</a></div>
  </aside>
  <div class="admin-main">
    <div class="admin-topbar"><button class="hamburger" onclick="openSidebar()"><i class="bi bi-list"></i></button><span class="page-title"><?= ucfirst(str_replace('admin-','',$page)) ?></span><div class="user-info"><?= levelBadge($_SESSION['level']) ?><span class="text-muted small"><?= htmlspecialchars($_SESSION['nama']) ?></span></div></div>
    <div class="admin-content">

      <!-- DASHBOARD -->
      <?php if($page==='dashboard'): ?>
      <?= flash() ?>
      <div class="mb-4"><h4 class="fw-bold">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?></h4></div>
      <div class="row g-3 mb-4">
        <?php if($_SESSION['level']>=1): ?><div class="col-md-4 col-6"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3"><i class="bi bi-people-fill text-primary fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalSiswa?></h3><small class="text-muted">Siswa</small></div></div></div></div><?php endif;?>
        <?php if($_SESSION['level']>=2): ?><div class="col-md-4 col-6"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-success bg-opacity-10 p-3 me-3"><i class="bi bi-building-fill text-success fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalKelas?></h3><small class="text-muted">Kelas</small></div></div></div></div><?php endif;?>
        <?php if($_SESSION['level']>=3): ?><div class="col-md-4 col-6"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-warning bg-opacity-10 p-3 me-3"><i class="bi bi-images text-warning fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalGaleri?></h3><small class="text-muted">Galeri</small></div></div></div></div><?php endif;?>
        <?php if($_SESSION['level']>=3): ?><div class="col-md-4 col-6"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-info bg-opacity-10 p-3 me-3"><i class="bi bi-newspaper text-info fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalBerita?></h3><small class="text-muted">Berita</small></div></div></div></div><?php endif;?>
        <?php if($_SESSION['level']>=3): ?><div class="col-md-4 col-6"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center"><div class="rounded-3 bg-danger bg-opacity-10 p-3 me-3"><i class="bi bi-person-gear text-danger fs-4"></i></div><div><h3 class="mb-0 fw-bold"><?=$totalAkun?></h3><small class="text-muted">Akun</small></div></div></div></div><?php endif;?>
      </div>

      <!-- ADMIN GALERI -->
      <?php elseif($page==='admin-galeri'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0"><i class="bi bi-images me-2"></i>Data Galeri</h5><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalGaleri" onclick="openGaleri()"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th style="width:100px">Gambar</th><th style="width:180px">Judul</th><th>Deskripsi</th><th style="width:120px">Kategori</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataGaleri->num_rows===0):?><tr><td colspan="6" class="text-center text-muted py-4">Kosong.</td></tr>
            <?php else: $no=1; while($g=$dataGaleri->fetch_assoc()): ?>
            <tr>
              <td class="text-center"><?=$no++?></td>
              <td style="width:100px"><img src="<?=$uploadDir.htmlspecialchars($g['file_gambar'])?>" class="galeri-thumb" onerror="this.outerHTML='<div class=&quot;text-center text-muted small&quot;><i class=&quot;bi bi-image&quot; style=&quot;font-size:24px&quot;></i></div>'"></td>
              <td class="fw-semibold"><?=htmlspecialchars($g['judul'])?></td>
              <td class="small text-muted"><?=htmlspecialchars(substr($g['deskripsi']??'',0,60))?><?=(strlen($g['deskripsi']??'')>60)?'...':''?></td>
              <td><span class="badge bg-secondary"><?=htmlspecialchars($g['kategori'])?></span></td>
              <td class="text-center">
                <a href="?page=admin-galeri&edit=<?=$g['id_galeri']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a>
                <button class="btn btn-danger btn-sm" onclick="hapusGaleri(<?=$g['id_galeri']?>)"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
            <?php endwhile; endif;?>
          </tbody>
        </table>
      </div></div></div>
      <div class="modal fade" id="modalGaleri" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="?page=admin-galeri" enctype="multipart/form-data">
          <div class="modal-header"><h5 class="modal-title" id="judulGaleri">Tambah Galeri</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body"><input type="hidden" name="id_galeri" id="gId" value="0">
            <div class="mb-3"><label class="form-label">Judul <span class="text-danger">*</span></label><input type="text" name="judul" id="gJudul" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="deskripsi" id="gDeskripsi" class="form-control" rows="3"></textarea></div>
            <div class="mb-3"><label class="form-label">Kategori <span class="text-danger">*</span></label><select name="kategori" id="gKategori" class="form-select" required><option value="">-- Pilih --</option><option>Acara</option><option>Kegiatan</option><option>Kunjungan</option></select></div>
            <div class="mb-3"><label class="form-label">File Gambar <span class="text-danger">*</span></label><input type="file" name="file_gambar" id="gFile" class="form-control" accept="image/*"><small class="text-muted" id="gFileHint">Wajib diisi saat tambah.</small>
            <div class="mt-2" id="gPreviewWrap">
            <?php if(isset($editGaleri)):?><img src="<?=$uploadDir.htmlspecialchars($editGaleri['file_gambar'])?>" class="galeri-preview" id="gPreview"><?php else:?><img src="" class="galeri-preview d-none" id="gPreview"><?php endif;?>
            </div></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_galeri" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <div class="modal fade" id="hapusGaleriModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus?</h5><p class="text-muted small mb-3">Gambar dihapus permanen.</p><form method="POST"><input type="hidden" name="id_hapus" id="gHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_galeri" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ADMIN BERITA -->
      <?php elseif($page==='admin-berita'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0"><i class="bi bi-newspaper me-2"></i>Data Berita</h5><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBerita" onclick="openBerita()"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-striped mb-0 align-middle">
          <thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Judul</th><th>Penulis</th><th class="text-center">Tanggal</th><th class="text-center" style="width:130px">Aksi</th></tr></thead>
          <tbody>
            <?php if($dataBeritaAdmin->num_rows===0):?><tr><td colspan="5" class="text-center text-muted py-4">Kosong.</td></tr>
            <?php else: $no=1; while($b=$dataBeritaAdmin->fetch_assoc()): ?>
            <tr><td class="text-center"><?=$no++?></td><td class="fw-semibold"><?=htmlspecialchars($b['judul'])?></td><td><?=htmlspecialchars($b['penulis']?:'-')?></td><td class="text-center small"><?=date('d M Y',strtotime($b['created_at']))?></td><td class="text-center"><a href="?page=admin-berita&edit=<?=$b['id_berita']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a><button class="btn btn-danger btn-sm" onclick="hapusBerita(<?=$b['id_berita']?>)"><i class="bi bi-trash"></i></button></td></tr>
            <?php endwhile; endif;?>
          </tbody>
        </table>
      </div></div></div>
      <div class="modal fade" id="modalBerita" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <form method="POST" action="?page=admin-berita">
          <div class="modal-header"><h5 class="modal-title" id="judulBerita">Tambah Berita</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body"><input type="hidden" name="id_berita" id="bId" value="0">
            <div class="mb-3"><label class="form-label">Judul <span class="text-danger">*</span></label><input type="text" name="judul" id="bJudul" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Isi Berita <span class="text-danger">*</span></label><textarea name="isi_berita" id="bIsi" class="form-control" rows="6" required></textarea></div>
            <div class="mb-0"><label class="form-label">Penulis</label><input type="text" name="penulis" id="bPenulis" class="form-control"></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_berita" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
        </form>
      </div></div></div>
      <div class="modal fade" id="hapusBeritaModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus?</h5><p class="text-muted small mb-3">Berita dihapus permanen.</p><form method="POST"><input type="hidden" name="id_hapus" id="bHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_berita" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ADMIN SISWA -->
      <?php elseif($page==='admin-siswa'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Data Siswa</h5><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa" onclick="openSiswa()"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover table-striped mb-0 align-middle"><thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Jurusan</th><th class="text-center">L/P</th><th>Status</th><th class="text-center" style="width:130px">Aksi</th></tr></thead><tbody>
      <?php if($dataSiswaAdmin->num_rows===0):?><tr><td colspan="8" class="text-center text-muted py-4">Kosong.</td></tr>
      <?php else: $no=1; while($s=$dataSiswaAdmin->fetch_assoc()): ?>
      <tr><td class="text-center"><?=$no++?></td><td><code><?=htmlspecialchars($s['nis'])?></code></td><td class="fw-semibold"><?=htmlspecialchars($s['nama_lengkap'])?></td><td><?=htmlspecialchars($s['kelas'])?></td><td><small><?=htmlspecialchars($s['jurusan'])?></small></td><td class="text-center"><?=$s['jenis_kelamin']==='Laki-laki'?'L':'P'?></td><td><span class="badge bg-<?=($s['status']==='Aktif')?'success':'secondary'?>"><?=$s['status']?></span></td><td class="text-center"><a href="?page=admin-siswa&edit=<?=$s['id_siswa']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a><button class="btn btn-danger btn-sm" onclick="hapusSiswa(<?=$s['id_siswa']?>)"><i class="bi bi-trash"></i></button></td></tr>
      <?php endwhile; endif;?></tbody></table></div></div></div>
      <div class="modal fade" id="modalSiswa" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><form method="POST" action="?page=admin-siswa"><div class="modal-header"><h5 class="modal-title" id="judulSiswa">Tambah Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id_siswa" id="sId" value="0"><div class="row"><div class="col-md-6 mb-3"><label class="form-label">NIS <span class="text-danger">*</span></label><input type="text" name="nis" id="sNis" class="form-control" required></div><div class="col-md-6 mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label><input type="text" name="nama_lengkap" id="sNama" class="form-control" required></div><div class="col-md-4 mb-3"><label class="form-label">Kelas <span class="text-danger">*</span></label><select name="kelas" id="sKelas" class="form-select" required><option value="">-- Pilih --</option><option>X</option><option>XI</option><option>XII</option></select></div><div class="col-md-4 mb-3"><label class="form-label">Jurusan <span class="text-danger">*</span></label><select name="jurusan" id="sJurusan" class="form-select" required><option value="">-- Pilih --</option><option>Seni Pedalangan</option><option>Seni Karawitan</option><option>Seni Musik Populer</option><option>Seni Tari</option></select></div><div class="col-md-4 mb-3"><label class="form-label">L/P <span class="text-danger">*</span></label><select name="jenis_kelamin" id="sJK" class="form-select" required><option value="">-- Pilih --</option><option>Laki-laki</option><option>Perempuan</option></select></div><div class="col-md-6 mb-3"><label class="form-label">Tempat Lahir</label><input type="text" name="tempat_lahir" id="sTempat" class="form-control"></div><div class="col-md-6 mb-3"><label class="form-label">Tgl Lahir</label><input type="date" name="tanggal_lahir" id="sTgl" class="form-control"></div><div class="col-md-6 mb-3"><label class="form-label">No HP</label><input type="text" name="no_hp" id="sHP" class="form-control"></div><div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" id="sEmail" class="form-control"></div><div class="col-md-4 mb-3"><label class="form-label">Tahun Masuk</label><input type="number" name="tahun_masuk" id="sTahun" class="form-control" min="2000" max="2099"></div><div class="col-md-4 mb-3"><label class="form-label">Status</label><select name="status" id="sStatus" class="form-select"><option>Aktif</option><option>Alumni</option></select></div><div class="col-12 mb-0"><label class="form-label">Alamat</label><textarea name="alamat" id="sAlamat" class="form-control" rows="2"></textarea></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_siswa" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div></form></div></div></div>
      <div class="modal fade" id="hapusSiswaModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus?</h5><form method="POST"><input type="hidden" name="id_hapus" id="sHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_siswa" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ADMIN KELAS -->
      <?php elseif($page==='admin-kelas'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0"><i class="bi bi-building me-2"></i>Data Kelas</h5><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKelas" onclick="openKelas()"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover table-striped mb-0 align-middle"><thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Nama Kelas</th><th>Jurusan</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th class="text-center">Kapasitas</th><th class="text-center" style="width:130px">Aksi</th></tr></thead><tbody>
      <?php if($dataKelas->num_rows===0):?><tr><td colspan="7" class="text-center text-muted py-4">Kosong.</td></tr>
      <?php else: $no=1; while($k=$dataKelas->fetch_assoc()): ?>
      <tr><td class="text-center"><?=$no++?></td><td class="fw-semibold"><?=htmlspecialchars($k['nama_kelas'])?></td><td><?=htmlspecialchars($k['jurusan'])?></td><td><?=htmlspecialchars($k['tahun_ajaran'])?></td><td><?=htmlspecialchars($k['wali_kelas']?:'-')?></td><td class="text-center"><?=$k['kapasitas']?></td><td class="text-center"><a href="?page=admin-kelas&edit=<?=$k['id_kelas']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a><button class="btn btn-danger btn-sm" onclick="hapusKelas(<?=$k['id_kelas']?>)"><i class="bi bi-trash"></i></button></td></tr>
      <?php endwhile; endif;?></tbody></table></div></div></div>
      <div class="modal fade" id="modalKelas" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="?page=admin-kelas"><div class="modal-header"><h5 class="modal-title" id="judulKelas">Tambah Kelas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id_kelas" id="kId" value="0"><div class="mb-3"><label class="form-label">Nama Kelas</label><input type="text" name="nama_kelas" id="kNama" class="form-control" required></div><div class="mb-3"><label class="form-label">Jurusan</label><select name="jurusan" id="kJurusan" class="form-select" required><option value="">-- Pilih --</option><option>Seni Pedalangan</option><option>Seni Karawitan</option><option>Seni Musik Populer</option><option>Seni Tari</option></select></div><div class="mb-3"><label class="form-label">Tahun Ajaran</label><input type="text" name="tahun_ajaran" id="kTahun" class="form-control" required></div><div class="mb-3"><label class="form-label">Wali Kelas</label><input type="text" name="wali_kelas" id="kWali" class="form-control"></div><div class="mb-0"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" id="kKapasitas" class="form-control" min="0"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_kelas" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div></form></div></div></div>
      <div class="modal fade" id="hapusKelasModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus?</h5><form method="POST"><input type="hidden" name="id_hapus" id="kHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_kelas" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>

      <!-- ADMIN AKUN -->
      <?php elseif($page==='admin-akun'): ?>
      <?= flash() ?>
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0"><i class="bi bi-person-gear me-2"></i>Data Akun</h5><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAkun" onclick="openAkun()"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
      <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover table-striped mb-0 align-middle"><thead class="table-dark"><tr><th class="text-center" style="width:50px">No</th><th>Username</th><th>Nama</th><th class="text-center">Level</th><th class="text-center">Dibuat</th><th class="text-center" style="width:130px">Aksi</th></tr></thead><tbody>
      <?php if($dataAkun->num_rows===0):?><tr><td colspan="6" class="text-center text-muted py-4">Kosong.</td></tr>
      <?php else: $no=1; while($a=$dataAkun->fetch_assoc()): ?>
      <tr><td class="text-center"><?=$no++?></td><td><code><?=htmlspecialchars($a['username'])?></code></td><td class="fw-semibold"><?=htmlspecialchars($a['nama_lengkap'])?></td><td class="text-center"><?=levelBadge($a['level'])?></td><td class="text-center small"><?=date('d M Y',strtotime($a['created_at']))?></td><td class="text-center"><a href="?page=admin-akun&edit=<?=$a['id_akun']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i></a><?php if($a['id_akun']!==$_SESSION['id_akun']):?><button class="btn btn-danger btn-sm" onclick="hapusAkun(<?=$a['id_akun']?>)"><i class="bi bi-trash"></i></button><?php else:?><button class="btn btn-secondary btn-sm" disabled><i class="bi bi-trash"></i></button><?php endif;?></td></tr>
      <?php endwhile; endif;?></tbody></table></div></div></div>
      <div class="modal fade" id="modalAkun" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="?page=admin-akun"><div class="modal-header"><h5 class="modal-title" id="judulAkun">Tambah Akun</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id_akun" id="aId" value="0"><div class="mb-3"><label class="form-label">Username <span class="text-danger">*</span></label><input type="text" name="username" id="aUser" class="form-control" required></div><div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" id="aPw" class="form-control"><small class="text-muted" id="aPwHint">Wajib diisi saat tambah.</small></div><div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label><input type="text" name="nama_lengkap" id="aNama" class="form-control" required></div><div class="mb-0"><label class="form-label">Level <span class="text-danger">*</span></label><select name="level" id="aLevel" class="form-select" required><option value="1">Level 1 — Op. Siswa</option><option value="2">Level 2 — Op. Kelas</option><option value="3">Level 3 — Admin</option></select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_simpan_akun" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div></form></div></div></div>
      <div class="modal fade" id="hapusAkunModal" tabindex="-1"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center p-4"><i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i><h5 class="mt-3">Hapus?</h5><form method="POST"><input type="hidden" name="id_hapus" id="aHapus"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button><button type="submit" name="btn_hapus_akun" class="btn btn-danger btn-sm">Hapus</button></form></div></div></div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php else: ?>
<!-- ============================================================ -->
<!-- FRONTEND                                                     -->
<!-- ============================================================ -->
<header id="header" class="header dark-background d-flex flex-column">
  <i class="header-toggle d-xl-none bi bi-list"></i>
  <div class="profile-img"><img src="https://insiturecordings.org/wp-content/uploads/2024/07/KOKAR.jpeg" alt="" class="img-fluid rounded-circle"></div>
  <a href="<?= $_SERVER['PHP_SELF'] ?>" class="logo d-flex align-items-center justify-content-center"><h1 class="sitename">SMKN 3 SUKAWATI</h1></a>
  <div class="social-links text-center"><a href="#"><i class="bi bi-twitter-x"></i></a><a href="#"><i class="bi bi-facebook"></i></a><a href="#"><i class="bi bi-instagram"></i></a><a href="#"><i class="bi bi-skype"></i></a><a href="#"><i class="bi bi-linkedin"></i></a></div>
  <nav id="navmenu" class="navmenu">
    <ul>
      <li><a href="#hero" class="active"><i class="bi bi-house navicon"></i>Home</a></li>
      <li><a href="#about"><i class="bi bi-person navicon"></i> About</a></li>
      <li><a href="#data-siswa"><i class="bi bi-people navicon"></i> Data Siswa</a></li>
      <li><a href="#portfolio"><i class="bi bi-images navicon"></i> Galeri</a></li>
      <li><a href="#berita"><i class="bi bi-newspaper navicon"></i> Berita</a></li>
      <li><a href="#contact"><i class="bi bi-envelope navicon"></i> Contact</a></li>
      <li class="nav-login-btn">
        <?php if(isset($_SESSION['id_akun'])):?><a href="?page=dashboard"><i class="bi bi-speedometer2 navicon"></i> Dashboard</a><a href="?page=logout"><i class="bi bi-box-arrow-left navicon"></i> Logout</a><?php else:?><a href="?page=login"><i class="bi bi-box-arrow-in-right navicon"></i> Login Admin</a><?php endif;?>
      </li>
    </ul>
  </nav>
</header>

<!-- Hero Section -->
<main class="main">
  <section id="hero" class="hero section dark-background">

      <img src="https://www.nusabali.com/article_images/86104/bali-terancam-kehilangan-penyangga-seni-2020-12-11-092506_0.jpg" alt="" data-aos="fade-in" class="">

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <h2>SMK NEGERI 3 SUKAWATI</h2>
        <p>-- <span class="typed" data-typed-items="Kokar Bali, sekolah seni menengah kejuruan">Kokar Bali</span><span class="typed-cursor typed-cursor--blink" aria-hidden="true"></span><span class="typed-cursor typed-cursor--blink" aria-hidden="true"></span></p>
      </div>

    </section><!-- /Hero Section -->

  <section id="about" class="about section">
    <div class="container section-title" data-aos="fade-up">
      <h2>Ekstrakurikuler</h2>
      <p>Berbagai ekstrakurikuler seni yang menjadi unggulan.</p></div>

          <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4 justify-content-center">
          <div class="col-lg-4">
            <img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/dalang.png" class="img-fluid" alt="">
          </div>
          <div class="col-lg-8 content">
            <h2>Seni Pedalangan</h2>
            <p class="fst-italic py-3">
              Pelajaran mengenai seni pedalangan yang berkembang saat ini.
            </p>
            <div class="row">
              <div class="col-lg-12">
                <ul>
                  <li><i class="bi bi-chevron-right"></i> <strong>Pakeliran:</strong> <span>Seluruh elemen pertunjukan wayang (kelir/layar, lampu, wayang, dalang).</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Catur:</strong> <span>Teknik vokal dalang, termasuk janturan, pocapan, dan suluk.</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Sabet:</strong> <span>Gerak dan teknik memainkan wayang.</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Antawacana:</strong> <span>Kepiawaian dalam mengatur suara & dialog setiap tokoh wayang.</span></li>
                </ul>
              </div>
            </div>
            <p class="py-3">
              Seni pedalangan adalah cabang seni pertunjukan kompleks yang berpusat pada kepiawaian dalang dalam memainkan wayang (kulit/golek), meliputi olah vokal (catur), sabetan, musik karawitan, sastra, dan filosofi cerita. Ia adalah seni "multitasking" yang memadukan rupa, suara, tari, dan drama, serta menjadi warisan budaya penting.
            </p>
          </div>
        </div>

      </div>
    <!-- About Section  -->
    <section id="about" class="about section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4 justify-content-center">
          <div class="col-lg-4">
            <img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/kerawitan.png" class="img-fluid" alt="">
          </div>
          <div class="col-lg-8 content">
            <h2>Seni Karawitan</h2>
            <p class="fst-italic py-3">
              Pelajaran mengenai seni kerawitan yang sedang berkembang saat ini
            </p>
            <div class="row">
              <div class="col-lg-12">
                <ul>
                  <li><i class="bi bi-chevron-right"></i> <strong>Karawitan Sekar:</strong> <span>Lebih menonjolkan vokal (tembang) tanpa iringan instrumen.</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Karawitan Gending:</strong> <span>Lebih menonjolkan permainan alat musik (instrumen).</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Karawitan Sekar Gending:</strong> <span>Perpaduan harmonis antara vokal dan instrumen.</span></li>
                </ul>
              </div>
            <p class="py-3">
              Seni karawitan adalah seni musik tradisional Jawa, Bali, dan Madura yang menggunakan instrumen gamelan dengan tangga nada slendro dan pelog. Istilah "karawitan" berasal dari kata Jawa "rawit" yang berarti halus atau lembut, mencerminkan kelembutan perasaan dalam alunan gamelan. Musik ini melibatkan vokal (sinden) dan instrumen, serta berakar dari tradisi kerajaan.
            </p>
          </div>
        </div>

      </div>
    <!-- About Section 3 -->
    <section id="about" class="about section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4 justify-content-center">
          <div class="col-lg-4">
            <img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/musik.png" class="img-fluid" alt="">
          </div>
          <div class="col-lg-8 content">
            <h2>Seni Musik Populer</h2>
            <p class="fst-italic py-3">
              Pelajaran mengenai seni musik yang sedang berkembang saat ini.
            </p>
            <div class="row">
              <div class="col-lg-6">
                <ul>
                  <li><i class="bi bi-chevron-right"></i> <strong>Latihan Band:</strong> <span>Membentuk grup musik untuk membawakan lagu-lagu populer.</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Vokal Pop & Modern:</strong> <span>Pelatihan teknik vokal, pernapasan, dan gaya bernyanyi lagu pop</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Performance:</strong> <span>tampil di pensi, perpisahan sekolah, atau lomba.</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Penguasaan Alat Musik:</strong> <span>Belajar instrumen modern</span></li>
                </ul>
              </div>
              
            </div>
            <p class="py-3">
              Seni pedalangan adalah cabang seni pertunjukan kompleks yang berpusat pada kepiawaian dalang dalam memainkan wayang (kulit/golek), meliputi olah vokal (catur), sabetan, musik karawitan, sastra, dan filosofi cerita. Ia adalah seni "multitasking" yang memadukan rupa, suara, tari, dan drama, serta menjadi warisan budaya penting.
            </p>
          </div>
        </div>

      </div>
    <!-- About Section 4 -->
    <section id="about" class="about section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-4 justify-content-center">
          <div class="col-lg-4">
            <img src="https://smkn3-sukawati.sch.id/wp-content/uploads/2019/01/tari-300x300.png" class="img-fluid" alt="">
          </div>
          <div class="col-lg-8 content">
            <h2>Seni Tari</h2>
            <p class="fst-italic py-3">
              Pelajaran mengenai seni tari bali yang sedang berkembang saat ini
            </p>
            <div class="row">
              <div class="col-lg-6">
                <ul>
                  <li><i class="bi bi-chevron-right"></i> <strong>Materi Latihan Gerak Dasar:</strong> <span>(Agem, Tandang, Tangkep, Gerakan tangan).</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Jenis Tarian:</strong> <span>(Tari kreasi baru, Tari klasik, Tari kontemporer).</span></li>
                  <li><i class="bi bi-chevron-right"></i> <strong>Kegiatan:</strong> <span>latihan rutin, pertunjukkan, dan lomba seni.</span></li>
                </ul>
              </div>
            </div>
            <p class="py-3">
              Seni pedalangan adalah cabang seni pertunjukan kompleks yang berpusat pada kepiawaian dalang dalam memainkan wayang (kulit/golek), meliputi olah vokal (catur), sabetan, musik karawitan, sastra, dan filosofi cerita. Ia adalah seni "multitasking" yang memadukan rupa, suara, tari, dan drama, serta menjadi warisan budaya penting.
            </p>
          </div>
        </div>

      </div>
  </section>

  <!-- Data Siswa Publik -->
  <section id="data-siswa" class="data-siswa section light-background">
    <div class="container section-title" data-aos="fade-up"><h2>Data Siswa</h2></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100">
      <form method="GET" action="<?= $_SERVER['PHP_SELF'] ?>" id="formFilterSiswa"><div class="row mb-4"><div class="col-lg-12"><div class="filter-bar d-flex flex-wrap gap-2 align-items-center">
        <div class="me-3"><select name="kelas" class="form-select form-select-sm" style="width:auto;display:inline-block;"><option value="">Semua Kelas</option><option value="X" <?= selectedIf($fk_kelas,'X') ?>>X</option><option value="XI" <?= selectedIf($fk_kelas,'XI') ?>>XI</option><option value="XII" <?= selectedIf($fk_kelas,'XII') ?>>XII</option></select></div>
        <div class="me-3"><select name="jurusan" class="form-select form-select-sm" style="width:auto;display:inline-block;"><option value="">Semua Jurusan</option><option value="Seni Pedalangan" <?= selectedIf($fk_jurusan,'Seni Pedalangan') ?>>Seni Pedalangan</option><option value="Seni Karawitan" <?= selectedIf($fk_jurusan,'Seni Karawitan') ?>>Seni Karawitan</option><option value="Seni Musik Populer" <?= selectedIf($fk_jurusan,'Seni Musik Populer') ?>>Seni Musik Populer</option><option value="Seni Tari" <?= selectedIf($fk_jurusan,'Seni Tari') ?>>Seni Tari</option></select></div>
        <div class="me-3 flex-grow-1" style="max-width:300px;"><input type="text" name="search" class="form-control form-control-sm" placeholder="Cari..." value="<?= fVal($fk_search) ?>"></div>
        <div class="align-self-end"><button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button><a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a></div>
      </div></div></div></form>
      <div class="row mb-3"><div class="col-lg-12"><p class="text-muted small mb-0">Menampilkan <strong><?= $jumlah_publik ?></strong> siswa</p></div></div>
      <div class="row gy-4">
        <?php if($jumlah_publik===0):?><div class="col-12"><div class="empty-state"><i class="bi bi-inbox"></i><p class="mt-3 text-muted">Tidak ada data.</p></div></div>
        <?php else: foreach($siswa_publik as $s): $w=$warnaJurusan[$s['jurusan']]??['g'=>'linear-gradient(135deg,#667eea,#764ba2)','b'=>'rgba(102,126,234,0.3)']; $d=htmlspecialchars(json_encode($s),ENT_QUOTES,'UTF-8');?>
        <div class="col-lg-4 col-md-6"><div class="siswa-card"><div class="siswa-card-header" style="background:<?=$w['g']?>"><span class="siswa-card-badge" style="background:<?=$w['b']?>"><?=htmlspecialchars($s['jurusan'])?></span><div class="siswa-card-avatar"><?=$s['inisial']?></div><h5><?=htmlspecialchars($s['nama_lengkap'])?></h5><div class="siswa-nis">NIS: <?=htmlspecialchars($s['nis'])?></div></div><div class="siswa-card-body"><div class="siswa-info-row"><i class="bi bi-mortarboard"></i><span class="info-label">Kelas</span><span class="info-value"><?=htmlspecialchars($s['kelas'])?></span></div><div class="siswa-info-row"><i class="bi bi-calendar3"></i><span class="info-label">TTL</span><span class="info-value"><?=htmlspecialchars($s['ttl'])?></span></div><div class="siswa-info-row"><i class="bi bi-telephone"></i><span class="info-label">No HP</span><span class="info-value"><?=htmlspecialchars($s['no_hp']?:'-')?></span></div></div><div class="siswa-card-footer"><button class="btn-detail" onclick='showDetail(<?=$d?>)'><i class="bi bi-eye me-1"></i>Detail</button></div></div></div>
        <?php endforeach; endif;?>
      </div>
    </div>
  </section>

  <!-- Galeri (dari DB) -->
  <section id="portfolio" class="portfolio section light-background">
    <div class="container section-title" data-aos="fade-up"><h2>Galeri</h2></div>
    <div class="container"><div class="isotope-layout" data-default-filter="*" data-layout="fitRows" data-sort="original-order">
      <ul class="portfolio-filters isotope-filters" data-aos="fade-up" data-aos-delay="100"><li data-filter="*" class="filter-active">All</li><li data-filter=".filter-app">Acara</li><li data-filter=".filter-product">Kegiatan</li><li data-filter=".filter-branding">Kunjungan</li></ul>
      <div class="row gy-4 isotope-container" data-aos="fade-up" data-aos-delay="200">
        <?php foreach($galeri_publik as $g): ?>
        <div class="col-lg-4 col-md-6 portfolio-item isotope-item <?= $g['filter_class'] ?>">
          <div class="portfolio-content h-100">
            <img src="<?= htmlspecialchars($g['img_path']) ?>" class="img-fluid" alt="<?= htmlspecialchars($g['judul']) ?>">
            <div class="portfolio-info">
              <div></div>
              <a href="<?= htmlspecialchars($g['img_path']) ?>" class="glightbox preview-link" data-gallery="portfolio-gallery" data-title="<?= htmlspecialchars($g['judul']) ?>" data-description="<?= htmlspecialchars($g['deskripsi'] ?: $g['kategori']) ?>">
                <i class="bi bi-zoom-in"></i>
              </a>
              <h4><?= htmlspecialchars($g['judul']) ?></h4>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div></div>
  </section>


<!-- Berita (menggantikan Services) -->
<section id="berita" class="berita section">
    <div class="container section-title" data-aos="fade-up"><h2>Berita & Pengumuman</h2><p>Informasi terbaru dari SMK Negeri 3 Sukawati.</p></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100">
      <div class="row gy-4">
        <?php foreach($berita_publik as $b): 
          $beritaJson = htmlspecialchars(json_encode($b), ENT_QUOTES, 'UTF-8');
        ?>
        <div class="col-lg-4 col-md-6">
          <div class="berita-card">
            <div class="berita-card-body">
              <div class="berita-date"><i class="bi bi-calendar3 me-1"></i><?= date('d F Y', strtotime($b['created_at'])) ?></div>
              <h5 class="berita-title"><?= htmlspecialchars($b['judul']) ?></h5>
              <p class="berita-text"><?= htmlspecialchars(substr($b['isi_berita'], 0, 150)) ?>...</p>
              <!-- Tombol Baca Selengkapnya -->
              <button class="btn btn-sm btn-outline-primary mt-2" onclick='showDetailBerita(<?= $beritaJson ?>)'>
                <i class="bi bi-arrow-right-circle me-1"></i>Baca Selengkapnya
              </button>
            </div>
            <div class="berita-footer">
              <span><i class="bi bi-person me-1"></i><?= htmlspecialchars($b['penulis'] ?: 'Admin') ?></span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
</section>

  <!-- Contact -->
  <section id="contact" class="contact section">
    <div class="container section-title" data-aos="fade-up"><h2>Contact</h2></div>
    <div class="container" data-aos="fade-up" data-aos-delay="100"><div class="row gy-4">
      <div class="col-lg-5"><div class="info-wrap"><div class="info-item d-flex"><i class="bi bi-geo-alt flex-shrink-0"></i><div><h3>Address</h3><p>Sukawati, Gianyar, Bali</p></div></div><div class="info-item d-flex"><i class="bi bi-telephone flex-shrink-0"></i><div><h3>Call Us</h3><p>+62 361 123456</p></div></div><div class="info-item d-flex"><i class="bi bi-envelope flex-shrink-0"></i><div><h3>Email Us</h3><p>info@smkn3-sukawati.sch.id</p></div></div><iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1972.447851261558!2d115.25563198057114!3d-8.606011662342372!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd23fee77ae8215%3A0x3725023c42c8432c!2sSMK%20Negeri%203%20Sukawati%20(KOKAR%20BALI)!5e0!3m2!1sid!2sid!4v1778125035301!5m2!1sid!2sid" frameborder="0" style="border:0;width:100%;height:270px;" allowfullscreen="" loading="lazy"></iframe></div></div>
      <div class="col-lg-7"><form action="forms/contact.php" method="post" class="php-email-form"><div class="row gy-4"><div class="col-md-6"><label class="pb-2">Name</label><input type="text" name="name" class="form-control" required=""></div><div class="col-md-6"><label class="pb-2">Email</label><input type="email" class="form-control" name="email" required=""></div><div class="col-md-12"><label class="pb-2">Subject</label><input type="text" class="form-control" name="subject" required=""></div><div class="col-md-12"><label class="pb-2">Message</label><textarea class="form-control" name="message" rows="10" required=""></textarea></div><div class="col-md-12 text-center"><div class="loading">Loading</div><div class="error-message"></div><div class="sent-message">Sent.</div><button type="submit">Send Message</button></div></div></form></div>
    </div></div>
  </section>

  <!-- Modal Detail Berita -->
<div class="modal fade modal-detail" id="modalDetailBerita" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-newspaper me-2"></i>Detail Berita</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="modalBodyBerita">
        <!-- Isi akan diisi oleh JavaScript -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
</main>

<footer id="footer" class="footer position-relative light-background"><div class="container"><div class="copyright text-center"><p>&copy; <span>Copyright</span> <strong class="px-1 sitename">SMKN 3 Sukawati</strong> <span>All Rights Reserved</span></p></div></div></footer>
<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<div id="preloader"></div>
<?php endif; ?>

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
function togglePw(){const i=document.getElementById('pwInput'),e=document.getElementById('pwEye');if(i.type==='password'){i.type='text';e.classList.replace('bi-eye','bi-eye-slash');}else{i.type='password';e.classList.replace('bi-eye-slash','bi-eye');}}
function openSidebar(){document.getElementById('adminSidebar').classList.add('show');document.getElementById('adminOverlay').classList.add('show');}
function closeSidebar(){document.getElementById('adminSidebar').classList.remove('show');document.getElementById('adminOverlay').classList.remove('show');}

function showDetail(s){let m=document.getElementById('modalDetailSiswa');if(!m){document.body.insertAdjacentHTML('beforeend','<div class="modal fade modal-detail" id="modalDetailSiswa" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-vcard me-2"></i>Detail</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="modalBodySiswa"></div><div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button></div></div></div></div>');m=document.getElementById('modalDetailSiswa');}document.getElementById('modalBodySiswa').innerHTML='<div class="text-center"><div class="modal-avatar">'+s.inisial+'</div><h5 class="mb-1">'+s.nama_lengkap+'</h5><p class="text-muted small mb-4">NIS: '+s.nis+'</p></div><table class="detail-table text-start"><tr><td>NIS</td><td>: '+s.nis+'</td></tr><tr><td>Nama</td><td>: '+s.nama_lengkap+'</td></tr><tr><td>Kelas</td><td>: '+s.kelas+'</td></tr><tr><td>Jurusan</td><td>: '+s.jurusan+'</td></tr><tr><td>TTL</td><td>: '+s.ttl+'</td></tr><tr><td>L/P</td><td>: '+s.jenis_kelamin+'</td></tr><tr><td>Alamat</td><td>: '+(s.alamat||'-')+'</td></tr><tr><td>No HP</td><td>: '+(s.no_hp||'-')+'</td></tr><tr><td>Email</td><td>: '+(s.email||'-')+'</td></tr><tr><td>Status</td><td>: '+s.status+'</td></tr></table>';new bootstrap.Modal(m).show();}

function openGaleri(){document.getElementById('judulGaleri').textContent='Tambah Galeri';document.getElementById('gId').value=0;document.getElementById('gJudul').value='';document.getElementById('gDeskripsi').value='';document.getElementById('gKategori').value='';document.getElementById('gFile').value='';document.getElementById('gFile').required=true;document.getElementById('gFileHint').textContent='Wajib diisi saat tambah.';document.getElementById('gPreviewWrap').classList.add('d-none');}
function hapusGaleri(id){document.getElementById('gHapus').value=id;new bootstrap.Modal(document.getElementById('hapusGaleriModal')).show();}
<?php if(isset($editGaleri)):?>document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulGaleri').textContent='Edit Galeri';document.getElementById('gId').value=<?=$editGaleri['id_galeri']?>;document.getElementById('gJudul').value='<?=htmlspecialchars($editGaleri['judul'])?>';document.getElementById('gDeskripsi').value='<?=htmlspecialchars($editGaleri['deskripsi'])?>';document.getElementById('gKategori').value='<?=htmlspecialchars($editGaleri['kategori'])?>';document.getElementById('gFile').required=false;document.getElementById('gFileHint').textContent='Kosongkan jika tidak diubah.';document.getElementById('gPreview').src='<?=$uploadDir.htmlspecialchars($editGaleri['file_gambar'])?>';document.getElementById('gPreview').classList.remove('d-none');document.getElementById('gPreviewWrap').classList.remove('d-none');new bootstrap.Modal(document.getElementById('modalGaleri')).show();});<?php endif;?>
document.addEventListener('DOMContentLoaded',function(){
    const f=document.getElementById('gFile');
    if(f){
        f.addEventListener('change',function(){
            const w=document.getElementById('gPreviewWrap');
            const p=document.getElementById('gPreview');
            if(this.files&&this.files[0]){
                const r=new FileReader();
                r.onload=function(e){
                    p.src=e.target.result; 
                    p.classList.remove('d-none'); // Tampilkan gambar
                    w.classList.remove('d-none'); // Tampilkan wrapper
                };
                r.readAsDataURL(this.files[0]);
            }
        });
    }
});

function openBerita(){document.getElementById('judulBerita').textContent='Tambah Berita';document.getElementById('bId').value=0;document.getElementById('bJudul').value='';document.getElementById('bIsi').value='';document.getElementById('bPenulis').value='';}
function hapusBerita(id){document.getElementById('bHapus').value=id;new bootstrap.Modal(document.getElementById('hapusBeritaModal')).show();}
<?php if(isset($editBerita)):?>document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulBerita').textContent='Edit Berita';document.getElementById('bId').value=<?=$editBerita['id_berita']?>;document.getElementById('bJudul').value='<?=htmlspecialchars($editBerita['judul'])?>';document.getElementById('bIsi').value='<?=htmlspecialchars($editBerita['isi_berita'])?>';document.getElementById('bPenulis').value='<?=htmlspecialchars($editBerita['penulis'])?>';new bootstrap.Modal(document.getElementById('modalBerita')).show();});<?php endif;?>

function openSiswa(){document.getElementById('judulSiswa').textContent='Tambah Siswa';document.getElementById('sId').value=0;['sNis','sNama','sTempat','sTgl','sHP','sEmail','sAlamat'].forEach(x=>document.getElementById(x).value='');['sKelas','sJurusan','sJK'].forEach(x=>document.getElementById(x).value='');document.getElementById('sStatus').value='Aktif';document.getElementById('sTahun').value='';}
function hapusSiswa(id){document.getElementById('sHapus').value=id;new bootstrap.Modal(document.getElementById('hapusSiswaModal')).show();}
<?php if(isset($editSiswa)):?>document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulSiswa').textContent='Edit Siswa';document.getElementById('sId').value=<?=$editSiswa['id_siswa']?>;document.getElementById('sNis').value='<?=htmlspecialchars($editSiswa['nis'])?>';document.getElementById('sNama').value='<?=htmlspecialchars($editSiswa['nama_lengkap'])?>';document.getElementById('sKelas').value='<?=htmlspecialchars($editSiswa['kelas'])?>';document.getElementById('sJurusan').value='<?=htmlspecialchars($editSiswa['jurusan'])?>';document.getElementById('sJK').value='<?=htmlspecialchars($editSiswa['jenis_kelamin'])?>';document.getElementById('sTempat').value='<?=htmlspecialchars($editSiswa['tempat_lahir'])?>';document.getElementById('sTgl').value='<?=$editSiswa['tanggal_lahir']?>';document.getElementById('sHP').value='<?=htmlspecialchars($editSiswa['no_hp'])?>';document.getElementById('sEmail').value='<?=htmlspecialchars($editSiswa['email'])?>';document.getElementById('sTahun').value=<?=$editSiswa['tahun_masuk']?>;document.getElementById('sStatus').value='<?=htmlspecialchars($editSiswa['status'])?>';document.getElementById('sAlamat').value='<?=htmlspecialchars($editSiswa['alamat'])?>';new bootstrap.Modal(document.getElementById('modalSiswa')).show();});<?php endif;?>

function openKelas(){document.getElementById('judulKelas').textContent='Tambah Kelas';document.getElementById('kId').value=0;['kNama','kJurusan','kTahun','kWali','kKapasitas'].forEach(x=>document.getElementById(x).value='');}
function hapusKelas(id){document.getElementById('kHapus').value=id;new bootstrap.Modal(document.getElementById('hapusKelasModal')).show();}
<?php if(isset($editKelas)):?>document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulKelas').textContent='Edit Kelas';document.getElementById('kId').value=<?=$editKelas['id_kelas']?>;document.getElementById('kNama').value='<?=htmlspecialchars($editKelas['nama_kelas'])?>';document.getElementById('kJurusan').value='<?=htmlspecialchars($editKelas['jurusan'])?>';document.getElementById('kTahun').value='<?=htmlspecialchars($editKelas['tahun_ajaran'])?>';document.getElementById('kWali').value='<?=htmlspecialchars($editKelas['wali_kelas'])?>';document.getElementById('kKapasitas').value=<?=$editKelas['kapasitas']?>;new bootstrap.Modal(document.getElementById('modalKelas')).show();});<?php endif;?>

function openAkun(){document.getElementById('judulAkun').textContent='Tambah Akun';document.getElementById('aId').value=0;document.getElementById('aUser').value='';document.getElementById('aPw').value='';document.getElementById('aPw').required=true;document.getElementById('aPwHint').textContent='Wajib diisi saat tambah.';document.getElementById('aNama').value='';document.getElementById('aLevel').value='1';}
function hapusAkun(id){document.getElementById('aHapus').value=id;new bootstrap.Modal(document.getElementById('hapusAkunModal')).show();}
<?php if(isset($editAkun)):?>document.addEventListener('DOMContentLoaded',function(){document.getElementById('judulAkun').textContent='Edit Akun';document.getElementById('aId').value=<?=$editAkun['id_akun']?>;document.getElementById('aUser').value='<?=htmlspecialchars($editAkun['username'])?>';document.getElementById('aPw').value='';document.getElementById('aPw').required=false;document.getElementById('aPwHint').textContent='Kosongkan jika tidak diubah.';document.getElementById('aNama').value='<?=htmlspecialchars($editAkun['nama_lengkap'])?>';document.getElementById('aLevel').value=<?=$editAkun['level']?>;new bootstrap.Modal(document.getElementById('modalAkun')).show();});<?php endif;?>

// Hanya scroll ke bawah jika tombol Filter yang ditekan (bukan saat refresh biasa)
const formFilter = document.getElementById('formFilterSiswa');
if (formFilter) {
    formFilter.addEventListener('submit', function() {
        // Simpan sinyal di sessionStorage bahwa ini adalah klik filter
        sessionStorage.setItem('scrollToSiswa', 'true');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Cek apakah ini klik filter atau refresh biasa
    if (sessionStorage.getItem('scrollToSiswa') === 'true') {
        setTimeout(function() {
            const target = document.getElementById('data-siswa');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 500);
        // Hapus sinyalnya setelah digunakan, agar saat refresh berikutnya tidak nyangkut
        sessionStorage.removeItem('scrollToSiswa');
    }
});

// Konfigurasi Lightbox agar menampilkan judul & deskripsi saat diklik
document.addEventListener('DOMContentLoaded', function() {
    const lightbox = GLightbox({
        selector: '.glightbox',
        descPosition: 'bottom',
        moreLength: 0
    });
});
// Fungsi untuk menampilkan detail berita di modal
function showDetailBerita(b) {
    // Format tanggal ke Bahasa Indonesia
    const bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const tgl = new Date(b.created_at);
    const tglFormat = tgl.getDate() + ' ' + bulan[tgl.getMonth() + 1] + ' ' + tgl.getFullYear();

    // Ganti newline (\n) dari database menjadi paragraph HTML
    const isiHtml = b.isi_berita.replace(/\n\n/g, '</p><p class="mt-2">').replace(/\n/g, '<br>');

    // Isi modal
    document.getElementById('modalBodyBerita').innerHTML = `
        <div class="text-center mb-4">
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 fs-6">
                <i class="bi bi-calendar3 me-1"></i> ${tglFormat}
            </span>
        </div>
        <h4 class="fw-bold text-dark mb-3">${b.judul}</h4>
        <p class="text-muted small mb-4"><i class="bi bi-person-circle me-1"></i> Oleh: <strong>${b.penulis || 'Admin'}</strong></p>
        <hr>
        <div class="text-dark" style="line-height:1.8; font-size:15px;">
            <p>${isiHtml}</p>
        </div>
    `;

    // Tampilkan modal
    new bootstrap.Modal(document.getElementById('modalDetailBerita')).show();
}
</script>
</body>
</html>