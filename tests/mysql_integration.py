"""MySQL integration against the project's Docker service.
Creates a uniquely named disposable database; never changes the app database.
Run with: python tests/mysql_integration.py --php php
"""
import argparse
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import shutil
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid

parser=argparse.ArgumentParser()
parser.add_argument('--php',default='php')
args=parser.parse_args()
root=Path(__file__).resolve().parents[1]
php=args.php if args.php=='php' else str(Path(args.php).resolve())
container=subprocess.check_output(['docker','compose','ps','-q','mysql'],cwd=root,text=True).strip()
if not re.fullmatch('[a-f0-9]{12,64}',container):
    raise RuntimeError('Start the local service with docker compose up -d first')
published_port=subprocess.check_output(['docker','compose','port','mysql','3306'],cwd=root,text=True).strip().rsplit(':',1)[-1]
if not published_port.isdigit():
    raise RuntimeError('MySQL service has no published port')
dotenv={}
for line in (root/'.env').read_text().splitlines():
    if '=' in line:
        key,value=line.split('=',1); dotenv[key]=value
database='fruitwrap_test_'+uuid.uuid4().hex[:12]
assert re.fullmatch('fruitwrap_test_[a-f0-9]{12}',database)

def root_sql(sql):
    command=['docker','exec','-i',container,'sh','-c','export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec mysql -uroot --default-character-set=utf8mb4']
    result=subprocess.run(command,input=sql.encode(),capture_output=True,timeout=30)
    if result.returncode:
        raise RuntimeError('MySQL test database operation failed: '+result.stderr.decode(errors='replace'))

def check(condition,message):
    if not condition:
        raise AssertionError(message)
    print('PASS:',message,flush=True)

with tempfile.TemporaryDirectory(prefix='fruitwrap-mysql-test-') as temporary:
    # Exclude config.local.php: its admin hash must never seed the test database.
    source_root=root
    root=Path(temporary)/'project'
    root.mkdir()
    for directory in ['app','public','tools','database']:
        shutil.copytree(source_root/directory,root/directory)
    shutil.copy2(source_root/'config.php',root/'config.php')
    (Path(temporary)/'lead-v1.key').write_bytes(os.urandom(32))
    env=dict(os.environ,DB_DRIVER='mysql',DB_HOST='127.0.0.1',DB_PORT=published_port,DB_NAME=database,DB_USER='fruitwrap',DB_PASSWORD=dotenv['MYSQL_PASSWORD'],LEAD_STORAGE_DIR=temporary)
    password='Synthetic-MySQL-password-2026!'
    server=None
    try:
        root_sql(f'CREATE DATABASE `{database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON `{database}`.* TO \'fruitwrap\'@\'%\';')
        def cli(code):
            result=subprocess.run([php,'-r',code,str(root)],env=env,capture_output=True,timeout=30)
            if result.returncode:
                raise RuntimeError(result.stderr.decode(errors='replace'))
            return result.stdout.decode()
        def sql_json(sql):
            # Queries below are static test strings; credentials stay in process environment.
            code="require $argv[1].'/app/bootstrap.php';echo json_encode(mysql_connection()->query("+json.dumps(sql)+")->fetchAll());"
            return json.loads(cli(code))
        setup=subprocess.run([php,str(root/'tools/database.php')],env=env,capture_output=True,timeout=30)
        check(setup.returncode==0,'MySQL schema and seed initialize')
        setup_again=subprocess.run([php,str(root/'tools/database.php')],env=env,capture_output=True,timeout=30)
        check(setup_again.returncode==0 and len(sql_json('SELECT id FROM products'))==5,'Initialization is idempotent and keeps existing products')
        created=subprocess.run([php,str(root/'tools/admin.php')],input=(password+'\n'+password+'\n').encode(),env=env,capture_output=True,timeout=30)
        check(created.returncode==0,'First admin creation stores its hash in MySQL')
        row=sql_json('SELECT password_hash FROM admins WHERE id=1')[0]
        check(row['password_hash']!=password and row['password_hash'].startswith('$2y$'),'Admin record contains a password hash, never plaintext')
        repeated=subprocess.run([php,str(root/'tools/admin.php')],input=(password+'\n'+password+'\n').encode(),env=env,capture_output=True,timeout=30)
        check(repeated.returncode!=0,'First-time setup cannot overwrite an existing admin')
        with socket.socket() as sock:
            sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]
        base=f'http://127.0.0.1:{port}'
        def make_client():
            return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        customer,admin=make_client(),make_client()
        def request(path,data=None,who=customer):
            payload=urllib.parse.urlencode(data).encode() if data is not None else None
            try:
                response=who.open(base+path,payload,timeout=10)
            except urllib.error.HTTPError as error:
                response=error
            with response:
                return response.status,response.read().decode('utf-8-sig'),response.headers
        def hidden(body,name):
            return re.search(r'name="'+name+r'" value="([^"]+)"',body).group(1)
        log_path=Path(temporary)/'server.log'
        with log_path.open('w+b') as log:
            server=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t',str(root/'public')],cwd=root,env=env,stdout=log,stderr=log)
            for _ in range(60):
                try:
                    status,home,_=request('/products.php'); break
                except (urllib.error.URLError,OSError):
                    time.sleep(.1)
            else:
                raise RuntimeError('PHP test server did not start')
            check(status==200 and home.count('class="category-button ')==2 and 'category-card' not in home,'Catalog displays exactly two plain category buttons')
            check('Bao xốp' in home and 'Thun' in home and 'THUN-100' in home,'MySQL catalog includes foam sleeves and rubber bands')
            token=hidden(home,'csrf')
            _,login,_=request('/admin.php',who=admin)
            at=hidden(login,'csrf')
            _,bad,_=request('/admin.php',dict(csrf=at,password='wrong-password'),who=admin)
            check('Mật khẩu không đúng' in bad,'Incorrect password is rejected against database hash')
            _,dashboard,_=request('/admin.php',dict(csrf=at,password=password),who=admin)
            check('Yêu cầu tư vấn' in dashboard,'Correct password authenticates via password_verify')
            _,contact,_=request('/contact.php')
            lead=dict(csrf=token,name='MySQL Test',phone='0901234567',product='guava',quantity='10',message='Synthetic test only',consent='1',website='')
            _,saved,_=request('/consult.php',lead)
            check('Đã lưu yêu cầu' in saved and len(sql_json('SELECT id FROM leads'))==1,'Consultation is persisted in MySQL')
            raw=sql_json('SELECT name,phone,product,quantity,message FROM leads')[0]
            check(all(raw[k]=='' for k in ['name','phone','product','quantity']) and raw['message'].startswith('enc:v1:') and lead['message'] not in raw['message'], 'Consultation fields are encrypted in MySQL')
            _,limited,_=request('/consult.php',dict(lead,csrf=hidden(saved,'csrf')))
            check('chờ một phút' in limited,'MySQL consultation rate limit prevents duplicate writes')
            token=hidden(limited,'csrf')
            request('/cart.php',dict(csrf=token,action='add',product_id='guava',quantity='10'))
            _,checkout,_=request('/checkout.php')
            order_data=dict(csrf=token,action='place',nonce=hidden(checkout,'nonce'),quote=hidden(checkout,'quote'),name='MySQL Customer',phone='0901234567',address='Synthetic test address only',note='',delivery='standard',payment='cod',consent='1')
            _,receipt,_=request('/checkout.php',order_data)
            orders=sql_json('SELECT id,status FROM orders'); oid=orders[0]['id']
            check('Đã ghi nhận đơn hàng' in receipt and len(orders)==1,'Order header is persisted in MySQL')
            check(int(sql_json("SELECT stock FROM products WHERE id='guava'")[0]['stock'])==9990 and len(sql_json('SELECT order_id FROM order_items'))==1,'Order items and stock reserve commit together')
            request('/checkout.php',order_data)
            check(len(sql_json('SELECT id FROM orders'))==1,'Repeated checkout does not duplicate MySQL order')
            check(request('/admin-notifications.php')[0]==401, 'Guests cannot read admin notification counts')
            def notification_counts():
                code, body, headers = request('/admin-notifications.php', who=admin)
                check(code==200 and 'no-store' in headers.get('Cache-Control',''), 'Notification endpoint is authenticated and uncached')
                return json.loads(body)
            check(notification_counts()==dict(orders=1,leads=1), 'Unread orders and consultations have independent badges')
            _, listing, _ = request('/admin-orders.php', who=admin)
            check('Chưa đọc' in listing and notification_counts()['orders']==1, 'Order list retains unread until its detail is opened')
            request('/admin-orders.php?id=missing', who=admin)
            check(notification_counts()['orders']==1, 'Missing order cannot mark a real order as read')
            request('/admin-orders.php?id='+oid, who=admin)
            check(notification_counts()==dict(orders=0,leads=1), 'Reading an order leaves consultation unread')
            request('/admin-orders.php?id='+oid, who=admin)
            _, product_page, _ = request('/admin-products.php', who=admin)
            check('data-notification-badge="products"' not in product_page and notification_counts()==dict(orders=0,leads=1), 'Products have no badge and cannot clear consultation notifications')
            request('/admin.php?q=no-match-notification', who=admin)
            request('/admin.php?export=csv', who=admin)
            check(notification_counts()['leads']==1, 'Filtered-out consultations and CSV exports remain unread')
            _, consultations, _ = request('/admin.php', who=admin)
            check(lead['message'] in consultations and 'Chưa đọc' in consultations and notification_counts()==dict(orders=0,leads=0), 'Viewing consultations clears only the displayed consultation notifications')
            request('/admin.php', who=admin)
            check(notification_counts()==dict(orders=0,leads=0), 'Consultation read receipts persist and repeated visits are idempotent')
            _,detail,_=request('/admin-orders.php?id='+oid,who=admin)
            request('/admin-orders.php',dict(csrf=hidden(detail,'csrf'),id=oid,version='1',status='cancelled',payment_status='pending',note='Test cancellation'),who=admin)
            check(int(sql_json("SELECT stock FROM products WHERE id='guava'")[0]['stock'])==10000,'Cancelling MySQL order restores reserved inventory')
            check(len(sql_json('SELECT id FROM inventory_movements'))==2,'Inventory audit records reserve and restore')
            cli("require $argv[1].'/app/bootstrap.php';shop_store(function (&$s) {$s['products']['mango']['stock']=10;});")
            worker="""require $argv[1].'/app/bootstrap.php'; $_SESSION['checkout_key']='test-concurrency';
try {shop_store(function (&$s) {$cart=['mango'=>8];$q=cart_quote($s,$cart,'pickup');$c=['name'=>'Test','phone'=>'0901234567','address'=>'','note'=>'','delivery'=>'pickup','payment'=>'cod'];return place_order($s,$cart,$c,bin2hex(random_bytes(24)),quote_signature($q));});echo 'OK';}catch(DomainException $e){echo 'OUT';}"""
            workers=[subprocess.Popen([php,'-r',worker,str(root)],env=env,stdout=subprocess.PIPE,stderr=subprocess.PIPE) for _ in range(2)]
            results=[process.communicate(timeout=30) for process in workers]
            check(sorted(out.decode() for out,err in results)==['OK','OUT'] and all(not err for out,err in results),'Concurrent MySQL transactions cannot oversell final stock')
            check(int(sql_json("SELECT stock FROM products WHERE id='mango'")[0]['stock'])==2,'Concurrent checkout leaves correct remaining stock')
            try:
                cli("require $argv[1].'/app/bootstrap.php';try{shop_store(function (&$s){$s['products']['mango']['stock']=0;throw new DomainException('abort');});}catch(DomainException $e){}")
            finally:
                check(int(sql_json("SELECT stock FROM products WHERE id='mango'")[0]['stock'])==2,'Failed MySQL transaction rolls back stock changes')
            replacement='Different-synthetic-admin-2026!'
            reset=subprocess.run([php,str(root/'tools/admin.php'),'--reset'],input=(replacement+'\n'+replacement+'\n').encode(),env=env,capture_output=True,timeout=30)
            check(reset.returncode==0,'Admin password can be reset through the local CLI')
            _,login_after_reset,_=request('/admin-orders.php',who=admin)
            check('Đăng nhập' in login_after_reset,'Password reset invalidates the previous admin session')
            _,wrong_old,_=request('/admin.php',dict(csrf=hidden(login_after_reset,'csrf'),password=password),who=admin)
            check('Mật khẩu không đúng' in wrong_old,'Old password is rejected after reset')
            _,new_session,_=request('/admin.php',dict(csrf=hidden(wrong_old,'csrf'),password=replacement),who=admin)
            check('Yêu cầu tư vấn' in new_session,'New password authenticates after reset')
            log.flush(); log.seek(0); logs=log.read().decode(errors='replace')
            check(not any(value in logs for value in ['PHP Warning','PHP Fatal','PHP Deprecated']),'No PHP errors during MySQL HTTP scenarios')
            check(not (Path(temporary)/'shop.json').exists() and not (Path(temporary)/'leads.jsonl').exists(),'MySQL mode does not silently write JSON storage')
            print('MySQL integration checks passed. Disposable database will be removed.',flush=True)
    finally:
        if server:
            server.terminate(); server.wait(timeout=10)
        root_sql(f'REVOKE ALL ON `{database}`.* FROM \'fruitwrap\'@\'%\'; DROP DATABASE IF EXISTS `{database}`;')
