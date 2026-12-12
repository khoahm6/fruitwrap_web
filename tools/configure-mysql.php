<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root=dirname(__DIR__); $path=$root.'/config.local.php'; $envFile=$root.'/.env';
if (is_file($envFile)) { fwrite(STDERR,"Đã có .env. Giữ cấu hình hiện tại, không tạo lại mật khẩu database.\n"); exit(1); }
$local=is_file($path)?require $path:[];
if (($local['db_driver']??'')==='mysql') { fwrite(STDERR,"Đã có cấu hình MySQL. Không ghi đè.\n"); exit(1); }
$password=bin2hex(random_bytes(24)); $rootPassword=bin2hex(random_bytes(24));
$local=array_replace($local,['db_driver'=>'mysql','db_host'=>'127.0.0.1','db_port'=>3307,'db_name'=>'fruitwrap','db_user'=>'fruitwrap','db_password'=>$password]);
$env="MYSQL_PASSWORD=".$password."\nMYSQL_ROOT_PASSWORD=".$rootPassword."\n";
if (file_put_contents($envFile,$env,LOCK_EX)!==strlen($env)) { fwrite(STDERR,"Không ghi được .env.\n"); exit(1); }
$php="<?php\n// Local configuration; never publish this file.\nreturn ".var_export($local,true).";\n";
if (file_put_contents($path,$php,LOCK_EX)!==strlen($php)) { fwrite(STDERR,"Không ghi được config.local.php.\n"); exit(1); }
fwrite(STDOUT,"Đã tạo cấu hình MySQL cục bộ và mật khẩu database ngẫu nhiên trong .env/config.local.php.\nChạy docker compose up -d rồi tools/database.php. Mật khẩu admin được tạo riêng.\n");
