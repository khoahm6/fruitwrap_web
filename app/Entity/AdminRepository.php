<?php
declare(strict_types=1);

function admin_password_hash(): string {
    global $config;
    if (uses_mysql()) {
        $hash=mysql_connection()->query('SELECT password_hash FROM admins WHERE id=1')->fetchColumn();
        return $hash===false?'':$hash;
    }
    $path=$config['storage_dir'].'/admin.json';
    if (is_file($path)) return json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR)['password_hash'] ?? '';
    return $config['admin_password_hash'];
}
function admin_configured(): bool { return admin_password_hash()!==''; }
function admin_session_valid(): bool {
    $hash=admin_password_hash();
    return $hash!=='' && ($_SESSION['admin']??false) && time()-($_SESSION['admin_last']??0)<=1800
        && hash_equals(hash('sha256',$hash),$_SESSION['admin_fingerprint']??'');
}
function store_admin_hash(string $hash, bool $reset=false): void {
    global $config;
    if (!password_get_info($hash)['algo']) throw new DomainException('Mã băm mật khẩu không hợp lệ.');
    if (uses_mysql()) {
        $pdo=mysql_connection(); $owns=!$pdo->inTransaction(); if ($owns) $pdo->beginTransaction();
        try {
            $pdo->query('SELECT id FROM shop_meta WHERE id=1 FOR UPDATE')->fetchColumn();
            $old=$pdo->query('SELECT id FROM admins WHERE id=1')->fetchColumn();
            if ($old!==false && !$reset) throw new DomainException('Admin đã có mật khẩu. Dùng --reset nếu muốn đặt lại.');
            if ($old===false) $pdo->prepare('INSERT INTO admins (id,username,password_hash,updated_at) VALUES (1,?,?,?)')->execute(['admin',$hash,date(DATE_ATOM)]);
            else $pdo->prepare('UPDATE admins SET password_hash=?,version=version+1,updated_at=? WHERE id=1')->execute([$hash,date(DATE_ATOM)]);
            if ($owns) $pdo->commit();
        } catch (Throwable $error) { if ($owns && $pdo->inTransaction()) $pdo->rollBack(); throw $error; }
        return;
    }
    $dir=$config['storage_dir']; if (!is_dir($dir)) mkdir($dir,0700,true);
    $lock=fopen($dir.'/admin.lock','c+b'); $temp=null;
    if (!$lock) throw new RuntimeException('Không mở được khóa admin.');
    try {
        if (!flock($lock,LOCK_EX)) throw new RuntimeException('Không khóa được dữ liệu admin.');
        if (admin_configured() && !$reset) throw new DomainException('Admin đã có mật khẩu. Dùng --reset nếu muốn đặt lại.');
        $temp=tempnam($dir,'.admin-'); $data=db_json(['username'=>'admin','password_hash'=>$hash,'updated_at'=>date(DATE_ATOM)]);
        if (!$temp || file_put_contents($temp,$data)!==strlen($data) || !rename($temp,$dir.'/admin.json')) throw new RuntimeException('Không lưu được mật khẩu admin.');
        $temp=null;
    } finally { if ($temp && is_file($temp)) unlink($temp); flock($lock,LOCK_UN); fclose($lock); }
}

// Password checks and attempt counters share one lock, including concurrent logins.
function admin_attempt_login(string $password): ?string {
    global $config;
    $client=hash('sha256',$_SERVER['REMOTE_ADDR']??'cli');
    $attempt=function (array &$rate) use ($password): ?string {
        if (time()-$rate['start']>900) $rate=['start'=>time(),'attempts'=>0];
        if ($rate['attempts']>=5) throw new DomainException('Đã thử đăng nhập nhiều lần. Vui lòng thử lại sau 15 phút.');
        $hash=admin_password_hash();
        if ($hash!=='' && strlen($password)<=72 && password_verify($password,$hash)) {
            $rate=['start'=>time(),'attempts'=>0]; return $hash;
        }
        $rate['attempts']++; return null;
    };
    if (uses_mysql()) {
        $pdo=mysql_connection(); $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT IGNORE INTO admin_login_attempts (client_hash,window_start,attempts) VALUES (?,?,0)')->execute([$client,time()]);
            $query=$pdo->prepare('SELECT window_start,attempts FROM admin_login_attempts WHERE client_hash=? FOR UPDATE'); $query->execute([$client]); $row=$query->fetch();
            $rate=['start'=>(int)$row['window_start'],'attempts'=>(int)$row['attempts']];
            $ok=$attempt($rate);
            $pdo->prepare('UPDATE admin_login_attempts SET window_start=?,attempts=? WHERE client_hash=?')->execute([$rate['start'],$rate['attempts'],$client]);
            $pdo->commit(); return $ok;
        } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
    }
    $file=fopen($config['storage_dir'].'/login-'.$client.'.json','c+b');
    if (!$file) throw new RuntimeException('Không lưu được giới hạn đăng nhập.');
    try {
        if (!flock($file,LOCK_EX)) throw new RuntimeException('Không khóa được dữ liệu đăng nhập.');
        $rate=json_decode(stream_get_contents($file),true)?:['start'=>time(),'attempts'=>0];
        $ok=$attempt($rate); rewind($file); ftruncate($file,0); fwrite($file,db_json($rate)); fflush($file); return $ok;
    } finally { flock($file,LOCK_UN); fclose($file); }
}
