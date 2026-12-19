<?php
session_start();
require __DIR__ . '/config.php';

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($v){ return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
function go($page='dashboard'){ header('Location: index.php?page='.urlencode($page)); exit; }
function flash($msg,$type='success'){ $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }

// Proses login
if (isset($_POST['login'])) {
    $stmt=$pdo->prepare('SELECT * FROM users WHERE username=? LIMIT 1');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user=$stmt->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user']=['id'=>$user['id'],'nama'=>$user['nama'],'username'=>$user['username'],'role'=>$user['role'],'pelanggan_id'=>$user['pelanggan_id']];
        go();
    }
    $login_error='Username atau password tidak sesuai.';
}
if (isset($_GET['logout'])) { $_SESSION=[]; session_destroy(); header('Location: index.php'); exit; }

$show_register = isset($_GET['register']);
if (isset($_POST['register'])) {
    $show_register = true;
    $rn=trim($_POST['nama']??'');$ru=trim($_POST['username']??'');$rp=$_POST['password']??'';$rp2=$_POST['password2']??'';
    $rt=trim($_POST['telepon']??'');$re=trim($_POST['email']??'');
    if($rn===''||!preg_match('/^[A-Za-z0-9_]{4,30}$/',$ru)) $register_error='Nama wajib diisi, username 4-30 karakter (huruf, angka, underscore).';
    elseif(strlen($rp)<6) $register_error='Password minimal 6 karakter.';
    elseif($rp!==$rp2) $register_error='Konfirmasi password tidak sama.';
    else{
        $c=$pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');$c->execute([$ru]);
        if($c->fetchColumn()>0) $register_error='Username sudah dipakai.';
        else{
            try{
                $pdo->beginTransaction();
                $q=$pdo->prepare('INSERT INTO pelanggan(nama,telepon,email) VALUES(?,?,?)');$q->execute([$rn,$rt,$re]);$pid=$pdo->lastInsertId();
                $q=$pdo->prepare('INSERT INTO users(nama,username,password,role,pelanggan_id) VALUES(?,?,?,?,?)');$q->execute([$rn,$ru,password_hash($rp,PASSWORD_DEFAULT),'pelanggan',$pid]);
                $pdo->commit();flash('Pendaftaran berhasil. Silakan login.');header('Location: index.php');exit;
            }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$register_error='Pendaftaran gagal, coba lagi.';}
        }
    }
}

if (!isset($_SESSION['user'])): ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login - RESTOVIA</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.10.2/dist/css/adminlte.min.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"></head>
<body class="login-page bg-body-secondary"><main class="login-box"><div class="login-logo"><a href="#"><b>RESTO</b>VIA</a></div><div class="card"><div class="card-body login-card-body">
<?php $lf=$_SESSION['flash']??null; unset($_SESSION['flash']); if($lf): ?><div class="alert alert-<?=e($lf['type'])?>"><?=e($lf['msg'])?></div><?php endif; ?>
<?php if($show_register): ?>
<p class="login-box-msg">Daftar Akun Pelanggan</p>
<?php if(!empty($register_error)): ?><div class="alert alert-danger"><?=e($register_error)?></div><?php endif; ?>
<form method="post">
<div class="mb-3"><input class="form-control" name="nama" placeholder="Nama lengkap" required value="<?=e($_POST['nama']??'')?>"></div>
<div class="mb-3"><input class="form-control" name="username" placeholder="Username (4-30 karakter)" required value="<?=e($_POST['username']??'')?>"></div>
<div class="mb-3"><input class="form-control" type="password" name="password" placeholder="Password (min. 6 karakter)" minlength="6" required></div>
<div class="mb-3"><input class="form-control" type="password" name="password2" placeholder="Ulangi password" minlength="6" required></div>
<div class="mb-3"><input class="form-control" name="telepon" placeholder="Telepon (opsional)" value="<?=e($_POST['telepon']??'')?>"></div>
<div class="mb-3"><input class="form-control" type="email" name="email" placeholder="Email (opsional)" value="<?=e($_POST['email']??'')?>"></div>
<div class="d-grid"><button class="btn btn-primary" name="register" value="1">Daftar</button></div></form>
<p class="mt-3 mb-0 text-center"><a href="index.php">Sudah punya akun? Masuk</a></p>
<?php else: ?>
<p class="login-box-msg">Masuk ke Sistem Manajemen Restoran</p>
<?php if(!empty($login_error)): ?><div class="alert alert-danger"><?=e($login_error)?></div><?php endif; ?>
<form method="post"><div class="input-group mb-3"><input class="form-control" name="username" placeholder="Username" required><div class="input-group-text"><i class="bi bi-person"></i></div></div><div class="input-group mb-3"><input class="form-control" type="password" name="password" placeholder="Password" required><div class="input-group-text"><i class="bi bi-lock"></i></div></div><div class="d-grid"><button class="btn btn-primary" name="login" value="1">Masuk</button></div></form>
<p class="mt-3 mb-0 text-center"><a href="?register=1">Belum punya akun? Daftar sebagai pelanggan</a></p>
<?php endif; ?>
</div></div><p class="text-center text-muted">&copy; <?=date('Y')?> RESTOVIA Restaurant</p></main></body></html>
<?php exit; endif;

$cu=$_SESSION['user'];$role=$cu['role'];$isStaff=in_array($role,['admin','kasir'],true);$isAdmin=$role==='admin';
function need_staff($ok){ if(!$ok){ flash('Akses ditolak.','danger'); go(); } }
$allowed=$isStaff?['dashboard','menu','pelanggan','pesanan']:['dashboard','menu','pesanan'];
if($isAdmin) $allowed[]='user';
$page=$_GET['page'] ?? 'dashboard'; if(!in_array($page,$allowed,true)) $page='dashboard';
if(($_SERVER['REQUEST_METHOD']==='POST' && (isset($_POST['save_menu'])||isset($_POST['save_pelanggan']))) || isset($_GET['delete_menu']) || isset($_GET['delete_pelanggan']) || (isset($_GET['status']) && isset($_GET['id']))) need_staff($isStaff);

// Simpan data menu
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_menu'])) {
    $id=(int)($_POST['id'] ?? 0); $nama=trim($_POST['nama_menu'] ?? ''); $kategori=$_POST['kategori'] ?? 'Makanan';
    $harga=(float)($_POST['harga'] ?? 0); $stok=(int)($_POST['stok'] ?? 0); $deskripsi=trim($_POST['deskripsi'] ?? '');
    if($nama!=='' && $harga>=0 && $stok>=0 && in_array($kategori,['Makanan','Minuman','Dessert'],true)){
        if($id){$q=$pdo->prepare('UPDATE menu SET nama_menu=?,kategori=?,harga=?,stok=?,deskripsi=? WHERE id=?');$q->execute([$nama,$kategori,$harga,$stok,$deskripsi,$id]);}
        else{$q=$pdo->prepare('INSERT INTO menu(nama_menu,kategori,harga,stok,deskripsi) VALUES(?,?,?,?,?)');$q->execute([$nama,$kategori,$harga,$stok,$deskripsi]);}
        flash('Data menu berhasil disimpan.');
    } else flash('Periksa kembali data menu.','danger');
    go('menu');
}
if(isset($_GET['delete_menu'])){$q=$pdo->prepare('DELETE FROM menu WHERE id=?');$q->execute([(int)$_GET['delete_menu']]);flash('Menu berhasil dihapus.');go('menu');}

// Simpan pelanggan
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_pelanggan'])){
    $id=(int)($_POST['id']??0);$data=[trim($_POST['nama']??''),trim($_POST['telepon']??''),trim($_POST['email']??''),trim($_POST['alamat']??'')];
    if($data[0]!==''){if($id){$q=$pdo->prepare('UPDATE pelanggan SET nama=?,telepon=?,email=?,alamat=? WHERE id=?');$q->execute([...$data,$id]);}else{$q=$pdo->prepare('INSERT INTO pelanggan(nama,telepon,email,alamat) VALUES(?,?,?,?)');$q->execute($data);}flash('Data pelanggan berhasil disimpan.');}else flash('Nama pelanggan wajib diisi.','danger');go('pelanggan');
}
if(isset($_GET['delete_pelanggan'])){$q=$pdo->prepare("DELETE FROM users WHERE role='pelanggan' AND pelanggan_id=?");$q->execute([(int)$_GET['delete_pelanggan']]);$q=$pdo->prepare('DELETE FROM pelanggan WHERE id=?');$q->execute([(int)$_GET['delete_pelanggan']]);flash('Pelanggan berhasil dihapus.');go('pelanggan');}

// Kelola user (admin saja)
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_user'])){
    need_staff($isAdmin);
    $nm=trim($_POST['nama']??'');$un=trim($_POST['username']??'');$pw=$_POST['password']??'';$rl=$_POST['role']??'kasir';
    $c=$pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');$c->execute([$un]);
    if($nm!=='' && preg_match('/^[A-Za-z0-9_]{4,30}$/',$un) && strlen($pw)>=6 && in_array($rl,['admin','kasir'],true) && $c->fetchColumn()==0){
        $q=$pdo->prepare('INSERT INTO users(nama,username,password,role) VALUES(?,?,?,?)');$q->execute([$nm,$un,password_hash($pw,PASSWORD_DEFAULT),$rl]);flash('User berhasil ditambahkan.');
    }else flash('Data user tidak valid atau username sudah dipakai.','danger');
    go('user');
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_user'])){
    need_staff($isAdmin);$uid=(int)$_POST['delete_user'];
    if($uid===(int)$cu['id']) flash('Tidak bisa menghapus akun sendiri.','danger');
    else{$q=$pdo->prepare('DELETE FROM users WHERE id=?');$q->execute([$uid]);flash('User berhasil dihapus.');}
    go('user');
}
// Buat pesanan sederhana dari daftar menu
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_pesanan'])){
    $nama=$isStaff?trim($_POST['nama_pelanggan']??''):$cu['nama'];$pelId=$isStaff?null:($cu['pelanggan_id']?:null);$menuId=(int)($_POST['menu_id']??0);$jumlah=max(1,(int)($_POST['jumlah']??1));
    try{
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT * FROM menu WHERE id=? FOR UPDATE');$q->execute([$menuId]);$m=$q->fetch();
        if($nama!=='' && $m && $m['stok'] >= $jumlah){
            $kode='RSV-'.date('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));$total=$m['harga']*$jumlah;
            $q=$pdo->prepare('INSERT INTO pesanan(kode_pesanan,pelanggan_id,nama_pelanggan,total,catatan) VALUES(?,?,?,?,?)');$q->execute([$kode,$pelId,$nama,$total,trim($_POST['catatan']??'')]);$pid=$pdo->lastInsertId();
            $q=$pdo->prepare('INSERT INTO detail_pesanan(pesanan_id,menu_id,nama_menu,harga,jumlah,subtotal) VALUES(?,?,?,?,?,?)');$q->execute([$pid,$m['id'],$m['nama_menu'],$m['harga'],$jumlah,$total]);
            $q=$pdo->prepare('UPDATE menu SET stok=stok-? WHERE id=?');$q->execute([$jumlah,$menuId]);
            $pdo->commit();flash('Pesanan berhasil dibuat. Kode: '.$kode);
        }else{$pdo->rollBack();flash('Data pesanan tidak valid atau stok tidak mencukupi.','danger');}
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();flash('Gagal membuat pesanan.','danger');}
    go('pesanan');
}
if(isset($_GET['status']) && isset($_GET['id'])){$st=$_GET['status'];if(in_array($st,['Menunggu','Diproses','Selesai','Dibatalkan'],true)){$q=$pdo->prepare('UPDATE pesanan SET status=? WHERE id=?');$q->execute([$st,(int)$_GET['id']]);flash('Status pesanan diperbarui.');}go('pesanan');}

$menuEdit=null;$pelangganEdit=null;
if($page==='menu' && isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM menu WHERE id=?');$q->execute([(int)$_GET['edit']]);$menuEdit=$q->fetch();}
if($page==='pelanggan' && isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM pelanggan WHERE id=?');$q->execute([(int)$_GET['edit']]);$pelangganEdit=$q->fetch();}
$menuList=$pdo->query('SELECT * FROM menu ORDER BY id DESC')->fetchAll();
$pelangganList=$pdo->query('SELECT * FROM pelanggan ORDER BY id DESC')->fetchAll();
if($isStaff){$pesananList=$pdo->query('SELECT * FROM pesanan ORDER BY tanggal DESC')->fetchAll();}
else{$q=$pdo->prepare('SELECT * FROM pesanan WHERE pelanggan_id=? ORDER BY tanggal DESC');$q->execute([(int)($cu['pelanggan_id']??0)]);$pesananList=$q->fetchAll();}
$userList=$isAdmin?$pdo->query('SELECT * FROM users ORDER BY id')->fetchAll():[];
$jumlahMenu=(int)$pdo->query('SELECT COUNT(*) FROM menu')->fetchColumn();$jumlahPelanggan=(int)$pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();$jumlahPesanan=(int)$pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();$pendapatan=(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM pesanan WHERE status='Selesai'")->fetchColumn();
if(!$isStaff) $jumlahPesanan=count($pesananList);
$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=strtoupper($page)?> - RESTOVIA</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.10.2/dist/css/adminlte.min.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"><style>.brand-link{font-weight:700;letter-spacing:1px}.content-wrapper{min-height:calc(100vh - 114px)}.small-box h3{font-size:2rem}.table td{vertical-align:middle}</style></head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary"><div class="app-wrapper">
<nav class="app-header navbar navbar-expand bg-body"><div class="container-fluid"><ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#"><i class="bi bi-list"></i></a></li><li class="nav-item d-none d-md-block"><span class="nav-link">Sistem Manajemen Restoran</span></li></ul><ul class="navbar-nav ms-auto"><li class="nav-item"><span class="nav-link"><i class="bi bi-person-circle me-1"></i><?=e($_SESSION['user']['nama'])?> <small class="text-muted">(<?=e($role)?>)</small></span></li><li class="nav-item"><a class="nav-link" href="?logout=1" onclick="return confirm('Keluar dari aplikasi?')"><i class="bi bi-box-arrow-right"></i> Logout</a></li></ul></div></nav>
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark"><div class="sidebar-brand"><a href="index.php" class="brand-link"><span class="brand-text">RESTO<span class="text-warning">VIA</span></span></a></div><div class="sidebar-wrapper"><nav class="mt-2"><ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu"><li class="nav-header">MENU UTAMA</li>
<?php $nav=$isStaff?[['dashboard','speedometer2','Dashboard'],['menu','grid','Data Menu'],['pelanggan','people','Data Pelanggan'],['pesanan','receipt','Data Pesanan']]:[['dashboard','house','Beranda'],['menu','grid','Daftar Menu'],['pesanan','receipt','Pesanan Saya']];if($isAdmin)$nav[]=['user','person-gear','Data User'];foreach($nav as $n):?><li class="nav-item"><a href="?page=<?=$n[0]?>" class="nav-link <?=$page===$n[0]?'active':''?>"><i class="nav-icon bi bi-<?=$n[1]?>"></i><p><?=$n[2]?></p></a></li><?php endforeach;?>
<li class="nav-header">AKUN</li><li class="nav-item"><a href="?logout=1" class="nav-link"><i class="nav-icon bi bi-box-arrow-right"></i><p>Keluar</p></a></li></ul></nav></div></aside>
<main class="app-main"><div class="app-content-header"><div class="container-fluid"><div class="row"><div class="col-sm-6"><h3 class="mb-0"><?=ucfirst($page)?></h3></div><div class="col-sm-6"><ol class="breadcrumb float-sm-end"><li class="breadcrumb-item"><a href="?page=dashboard">Home</a></li><li class="breadcrumb-item active"><?=ucfirst($page)?></li></ol></div></div></div></div>
<div class="app-content"><div class="container-fluid">
<?php if($flash):?><div class="alert alert-<?=e($flash['type'])?> alert-dismissible"><button type="button" class="btn-close" data-bs-dismiss="alert"></button><?=e($flash['msg'])?></div><?php endif;?>
<?php if($page==='dashboard'):?>
<?php if($isStaff):?>
<div class="row"><div class="col-lg-3 col-6"><div class="small-box text-bg-primary"><div class="inner"><h3><?=$jumlahMenu?></h3><p>Total Menu</p></div><i class="small-box-icon bi bi-egg-fried"></i><a href="?page=menu" class="small-box-footer link-light">Kelola menu <i class="bi bi-arrow-right-circle"></i></a></div></div>
<div class="col-lg-3 col-6"><div class="small-box text-bg-success"><div class="inner"><h3><?=$jumlahPelanggan?></h3><p>Total Pelanggan</p></div><i class="small-box-icon bi bi-people"></i><a href="?page=pelanggan" class="small-box-footer link-light">Lihat pelanggan <i class="bi bi-arrow-right-circle"></i></a></div></div>
<div class="col-lg-3 col-6"><div class="small-box text-bg-warning"><div class="inner"><h3><?=$jumlahPesanan?></h3><p>Total Pesanan</p></div><i class="small-box-icon bi bi-receipt"></i><a href="?page=pesanan" class="small-box-footer link-dark">Lihat pesanan <i class="bi bi-arrow-right-circle"></i></a></div></div>
<div class="col-lg-3 col-6"><div class="small-box text-bg-info"><div class="inner"><h3 style="font-size:1.5rem"><?=rupiah($pendapatan)?></h3><p>Pendapatan Selesai</p></div><i class="small-box-icon bi bi-cash-stack"></i><a href="?page=pesanan" class="small-box-footer link-light">Detail transaksi <i class="bi bi-arrow-right-circle"></i></a></div></div></div>
<?php else:?>
<div class="row"><div class="col-lg-3 col-6"><div class="small-box text-bg-primary"><div class="inner"><h3><?=$jumlahMenu?></h3><p>Menu Tersedia</p></div><i class="small-box-icon bi bi-egg-fried"></i><a href="?page=menu" class="small-box-footer link-light">Lihat menu <i class="bi bi-arrow-right-circle"></i></a></div></div><div class="col-lg-3 col-6"><div class="small-box text-bg-warning"><div class="inner"><h3><?=$jumlahPesanan?></h3><p>Pesanan Saya</p></div><i class="small-box-icon bi bi-receipt"></i><a href="?page=pesanan" class="small-box-footer link-dark">Lihat pesanan <i class="bi bi-arrow-right-circle"></i></a></div></div></div>
<?php endif;?>
<div class="card"><div class="card-header"><h3 class="card-title">Selamat Datang di RESTOVIA</h3></div><div class="card-body"><h4>Sistem Informasi Manajemen Restoran</h4><p class="mb-0">Kelola menu makanan dan minuman, data pelanggan, serta pesanan restoran melalui panel ini.</p></div></div>
<?php elseif($page==='menu' && !$isStaff):?>
<div class="card"><div class="card-header"><h3 class="card-title">Daftar Menu</h3></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody><?php foreach($menuList as $i=>$m):?><tr><td><?=$i+1?></td><td><?=e($m['nama_menu'])?><br><small class="text-muted"><?=e($m['deskripsi'])?></small></td><td><?=e($m['kategori'])?></td><td><?=rupiah($m['harga'])?></td><td><?=$m['stok']?></td><td><?php if($m['stok']>0):?><a class="btn btn-primary btn-sm" href="?page=pesanan&menu=<?=$m['id']?>">Pesan</a><?php else:?><span class="badge text-bg-secondary">Habis</span><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div>
<?php elseif($page==='menu'):?>
<div class="row"><div class="col-lg-4"><div class="card card-primary card-outline"><div class="card-header"><h3 class="card-title"><?=$menuEdit?'Edit Menu':'Tambah Menu'?></h3></div><form method="post"><div class="card-body"><input type="hidden" name="id" value="<?=e($menuEdit['id']??'')?>"><div class="mb-3"><label class="form-label">Nama Menu</label><input class="form-control" name="nama_menu" required value="<?=e($menuEdit['nama_menu']??'')?>"></div><div class="mb-3"><label class="form-label">Kategori</label><select class="form-select" name="kategori"><?php foreach(['Makanan','Minuman','Dessert'] as $k):?><option <?=$k===($menuEdit['kategori']??'Makanan')?'selected':''?>><?=$k?></option><?php endforeach;?></select></div><div class="mb-3"><label class="form-label">Harga (Rp)</label><input type="number" min="0" class="form-control" name="harga" required value="<?=e($menuEdit['harga']??'')?>"></div><div class="mb-3"><label class="form-label">Stok</label><input type="number" min="0" class="form-control" name="stok" required value="<?=e($menuEdit['stok']??0)?>"></div><div class="mb-3"><label class="form-label">Deskripsi</label><textarea class="form-control" name="deskripsi" rows="2"><?=e($menuEdit['deskripsi']??'')?></textarea></div></div><div class="card-footer"><button class="btn btn-primary" name="save_menu" value="1">Simpan</button> <a class="btn btn-secondary" href="?page=menu">Reset</a></div></form></div></div>
<div class="col-lg-8"><div class="card"><div class="card-header"><h3 class="card-title">Daftar Menu Restoran</h3></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody><?php foreach($menuList as $i=>$m):?><tr><td><?=$i+1?></td><td><?=e($m['nama_menu'])?></td><td><?=e($m['kategori'])?></td><td><?=rupiah($m['harga'])?></td><td><?=$m['stok']?></td><td><a class="btn btn-warning btn-sm" href="?page=menu&edit=<?=$m['id']?>"><i class="bi bi-pencil"></i></a> <a class="btn btn-danger btn-sm" onclick="return confirm('Hapus menu ini?')" href="?page=menu&delete_menu=<?=$m['id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?><?php if(!$menuList):?><tr><td colspan="6" class="text-center">Belum ada data menu.</td></tr><?php endif;?></tbody></table></div></div></div></div>
<?php elseif($page==='pelanggan'):?>
<div class="row"><div class="col-lg-4"><div class="card card-primary card-outline"><div class="card-header"><h3 class="card-title"><?=$pelangganEdit?'Edit Pelanggan':'Tambah Pelanggan'?></h3></div><form method="post"><div class="card-body"><input type="hidden" name="id" value="<?=e($pelangganEdit['id']??'')?>"><div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" required value="<?=e($pelangganEdit['nama']??'')?>"></div><div class="mb-3"><label class="form-label">Telepon</label><input class="form-control" name="telepon" value="<?=e($pelangganEdit['telepon']??'')?>"></div><div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?=e($pelangganEdit['email']??'')?>"></div><div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat"><?=e($pelangganEdit['alamat']??'')?></textarea></div></div><div class="card-footer"><button class="btn btn-primary" name="save_pelanggan" value="1">Simpan</button> <a class="btn btn-secondary" href="?page=pelanggan">Reset</a></div></form></div></div><div class="col-lg-8"><div class="card"><div class="card-header"><h3 class="card-title">Daftar Pelanggan</h3></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama</th><th>Telepon</th><th>Email</th><th>Aksi</th></tr></thead><tbody><?php foreach($pelangganList as $i=>$p):?><tr><td><?=$i+1?></td><td><?=e($p['nama'])?></td><td><?=e($p['telepon'])?></td><td><?=e($p['email'])?></td><td><a class="btn btn-warning btn-sm" href="?page=pelanggan&edit=<?=$p['id']?>"><i class="bi bi-pencil"></i></a> <a class="btn btn-danger btn-sm" onclick="return confirm('Hapus pelanggan ini?')" href="?page=pelanggan&delete_pelanggan=<?=$p['id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?><?php if(!$pelangganList):?><tr><td colspan="5" class="text-center">Belum ada pelanggan.</td></tr><?php endif;?></tbody></table></div></div></div></div>
<?php elseif($page==='pesanan'):?>
<div class="row"><div class="col-lg-4"><div class="card card-primary card-outline"><div class="card-header"><h3 class="card-title">Buat Pesanan Baru</h3></div><form method="post"><div class="card-body"><div class="mb-3"><label class="form-label">Nama Pelanggan</label><?php if($isStaff):?><input class="form-control" name="nama_pelanggan" required><?php else:?><input class="form-control" value="<?=e($cu['nama'])?>" disabled><?php endif;?></div><div class="mb-3"><label class="form-label">Pilih Menu</label><select class="form-select" name="menu_id" required><?php foreach($menuList as $m):?><option value="<?=$m['id']?>" <?=((int)($_GET['menu']??0)===(int)$m['id'])?'selected':''?>><?=e($m['nama_menu'])?> — <?=rupiah($m['harga'])?> (stok <?=$m['stok']?>)</option><?php endforeach;?></select></div><div class="mb-3"><label class="form-label">Jumlah</label><input class="form-control" type="number" name="jumlah" min="1" value="1" required></div><div class="mb-3"><label class="form-label">Catatan</label><textarea class="form-control" name="catatan" rows="2"></textarea></div></div><div class="card-footer"><button class="btn btn-primary" name="save_pesanan" value="1">Buat Pesanan</button></div></form></div></div><div class="col-lg-8"><div class="card"><div class="card-header"><h3 class="card-title">Riwayat Pesanan</h3></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><?php if($isStaff):?><th>Ubah Status</th><?php endif;?></tr></thead><tbody><?php foreach($pesananList as $p):?><tr><td><?=e($p['kode_pesanan'])?></td><td><?=e($p['nama_pelanggan'])?></td><td><?=date('d/m/Y H:i',strtotime($p['tanggal']))?></td><td><?=rupiah($p['total'])?></td><td><span class="badge text-bg-<?=['Selesai'=>'success','Diproses'=>'primary','Dibatalkan'=>'danger','Menunggu'=>'warning'][$p['status']]?>"><?=e($p['status'])?></span></td><?php if($isStaff):?><td><div class="dropdown"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Status</button><ul class="dropdown-menu"><?php foreach(['Menunggu','Diproses','Selesai','Dibatalkan'] as $s):?><li><a class="dropdown-item" href="?page=pesanan&id=<?=$p['id']?>&status=<?=urlencode($s)?>"><?=$s?></a></li><?php endforeach;?></ul></div></td><?php endif;?></tr><?php endforeach;?><?php if(!$pesananList):?><tr><td colspan="<?=$isStaff?6:5?>" class="text-center">Belum ada pesanan.</td></tr><?php endif;?></tbody></table></div></div></div></div>
<?php elseif($page==='user'):?>
<div class="row"><div class="col-lg-4"><div class="card card-primary card-outline"><div class="card-header"><h3 class="card-title">Tambah User Staf</h3></div><form method="post"><div class="card-body"><div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" required></div><div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required></div><div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="6" required></div><div class="mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option>kasir</option><option>admin</option></select></div></div><div class="card-footer"><button class="btn btn-primary" name="save_user" value="1">Simpan</button></div></form></div></div>
<div class="col-lg-8"><div class="card"><div class="card-header"><h3 class="card-title">Daftar User</h3></div><div class="card-body table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead><tbody><?php foreach($userList as $i=>$x):?><tr><td><?=$i+1?></td><td><?=e($x['nama'])?></td><td><?=e($x['username'])?></td><td><span class="badge text-bg-secondary"><?=e($x['role'])?></span></td><td><?php if((int)$x['id']!==(int)$cu['id']):?><form method="post" class="d-inline" onsubmit="return confirm('Hapus user ini?')"><button class="btn btn-danger btn-sm" name="delete_user" value="<?=$x['id']?>"><i class="bi bi-trash"></i></button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></div></div></div>
<?php endif;?>
</div></div></main><footer class="app-footer"><strong>&copy; <?=date('Y')?> <a href="index.php">RESTOVIA</a>.</strong> Sistem Manajemen Restoran.</footer></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/admin-lte@4.10.2/dist/js/adminlte.min.js"></script></body></html>
