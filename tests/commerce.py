"""Real HTTP regression tests for cart, checkout, catalog, inventory and order admin.
Uses temporary storage, synthetic customer/bank data and no external payment service.
"""
import argparse
import base64
import http.cookiejar
import json
import os
from pathlib import Path
import re
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

parser = argparse.ArgumentParser()
parser.add_argument('--php', default='php')
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
php = args.php if args.php == 'php' else str(Path(args.php).resolve())
password = 'temporary-commerce-test-29!'
hashed = subprocess.check_output([php, '-r', 'echo password_hash(trim(stream_get_contents(STDIN)), PASSWORD_DEFAULT);'], input=password.encode()).decode()
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
base = f'http://127.0.0.1:{port}'

def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

customer, admin, stranger = client(), client(), client()

def request(path, data=None, who=customer, upload=None):
    headers = {}
    if upload:
        boundary = '----fruitwrap-test-boundary'
        chunks = []
        for key, value in data.items():
            chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
        filename, content_type, raw = upload
        chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="{filename}"\r\nContent-Type: {content_type}\r\n\r\n'.encode() + raw + b'\r\n')
        chunks.append(f'--{boundary}--\r\n'.encode())
        body = b''.join(chunks)
        headers['Content-Type'] = f'multipart/form-data; boundary={boundary}'
    else:
        body = urllib.parse.urlencode(data).encode() if data is not None else None
    req = urllib.request.Request(base+path, body, headers)
    try:
        response = who.open(req, timeout=10)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        return response.status, response.read().decode('utf-8-sig', errors='replace'), response.headers

def hidden(body, name):
    match = re.search(r'name="'+re.escape(name)+r'" value="([^"]*)"', body)
    if not match:
        raise AssertionError('Missing hidden field: '+name)
    return match.group(1)

def check(condition, message):
    if not condition:
        raise AssertionError(message)
    print('PASS:', message)

with tempfile.TemporaryDirectory(prefix='fruitwrap-commerce-') as temp:
    (Path(temp)/'lead-v1.key').write_bytes(os.urandom(32))
    env = dict(os.environ, DB_DRIVER='json', ADMIN_PASSWORD_HASH=hashed, LEAD_STORAGE_DIR=temp)
    def state():
        return json.loads((Path(temp)/'shop.json').read_text(encoding='utf-8'))

    with (Path(temp)/'server.log').open('w+b') as log:
        server = subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t',str(root/'public')], cwd=root, env=env, stdout=log, stderr=log)
        try:
            for _ in range(60):
                try:
                    status, home, _ = request('/products.php')
                    break
                except (urllib.error.URLError, OSError):
                    time.sleep(.1)
            else:
                raise RuntimeError('PHP server did not start')
            check(status==200 and 'Thêm vào giỏ' in home, 'Catalog exposes cart actions')
            token = hidden(home,'csrf')
            for route in ['admin-products.php','admin-orders.php','admin-settings.php','admin-orders.php?export=csv']:
                check('Đăng nhập' in request('/'+route,who=stranger)[1], 'Unauthenticated admin blocked: '+route)
            check(request('/cart.php',dict(action='add',product_id='guava',quantity='1',csrf='bad'))[0]==403, 'Cart requires CSRF')
            _, body, _ = request('/cart.php',dict(action='add',product_id='custom',quantity='1',csrf=token))
            check('chỉ nhận yêu cầu báo giá' in body, 'Quote-only products cannot be bought')
            _, body, _ = request('/cart.php',dict(action='add',product_id='guava',quantity='-1',csrf=token))
            check('Số phải từ' in body, 'Negative quantities rejected')
            request('/cart.php',dict(action='add',product_id='guava',quantity='1001',csrf=token))
            _, checkout, _ = request('/checkout.php')
            check('220.180đ' in checkout and '40.000đ' in checkout, 'Server calculates group-based shipping and total')
            check('value="bank"' not in checkout, 'Bank transfer hidden until configured')
            original_quote = hidden(checkout,'quote')
            nonce = hidden(checkout,'nonce')
            _, login, _ = request('/admin.php',who=admin)
            _, dashboard, _ = request('/admin.php',dict(csrf=hidden(login,'csrf'),password=password),who=admin)
            at = hidden(dashboard,'csrf')
            product_data = dict(csrf=at,action='save',id='guava',is_new='0',version='1',name='Bọc xốp lưới cho ổi',code='BX-OI',fruit='Ổi',size='10–12 cm',description='Sản phẩm kiểm thử',label='Dành cho ổi',category='foam-wrap',fruit_type='guava',unit='túi',color='mint',price='200',active='1')
            check('Đã lưu sản phẩm' in request('/admin-products.php?edit=guava',product_data,who=admin)[1], 'Admin can edit catalog price')
            payload=dict(csrf=token,action='place',nonce=nonce,quote=original_quote,name='Khách thử',phone='0901234567',address='Địa chỉ dùng kiểm thử, không giao hàng',note='Không thực hiện giao dịch',delivery='standard',payment='cod',consent='1')
            _, changed, _ = request('/checkout.php',payload)
            check('Giá, phí giao hàng hoặc giỏ hàng đã thay đổi' in changed and not state()['orders'], 'Changed price requires reviewing quote before order')
            payload['quote']=hidden(changed,'quote')
            _, receipt, _ = request('/checkout.php',payload)
            current=state(); order=next(iter(current['orders'].values())); oid=order['id']
            check('Đã ghi nhận đơn hàng' in receipt and order['quote']['total']==240200 and current['products']['guava']['stock']==8999, 'COD order atomically stores totals and reserves stock')
            check(order['payment_status']=='pending', 'Selecting payment never implies paid')
            _, again, _ = request('/checkout.php',payload)
            check('Đã ghi nhận đơn hàng' in again and len(state()['orders'])==1 and state()['products']['guava']['stock']==8999, 'Repeated order POST is idempotent')
            check(request('/order.php?token='+order['token'],who=stranger)[0]==404, 'Receipt requires original customer session')
            check(request('/storage/shop.json')[0]==404, 'Store database not public')
            _, lead_form, _ = request('/contact.php', who=stranger)
            request('/consult.php', dict(csrf=hidden(lead_form,'csrf'),name='Consultation notification test',phone='0901234567',product='guava',quantity='10',message='Unread consultation',consent='1',website=''),who=stranger)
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
            check('Chưa đọc' in consultations and notification_counts()==dict(orders=0,leads=0), 'Viewing consultations clears only the displayed consultation notifications')
            request('/admin.php', who=admin)
            check(notification_counts()==dict(orders=0,leads=0), 'Consultation read receipts persist and repeated visits are idempotent')
            cancel=dict(csrf=at,id=oid,version='1',status='cancelled',payment_status='pending',note='Hủy kiểm thử')
            check('Đã cập nhật đơn hàng' in request('/admin-orders.php',cancel,who=admin)[1] and state()['products']['guava']['stock']==10000, 'Cancel restores reserved stock')
            cancel['version']='2'
            request('/admin-orders.php',cancel,who=admin)
            check(state()['products']['guava']['stock']==10000, 'Repeated cancel never restores twice')
            cancel.update(version='3',status='confirmed')
            check('Không thể chuyển' in request('/admin-orders.php',cancel,who=admin)[1], 'Cancelled order cannot reopen')
            settings=dict(csrf=at,version='1',shipping_base='30000',shipping_step='10000',shipping_units='1000',free_shipping_min='500000',pickup_enabled='1',cod_enabled='1',bank_name='TEST BANK - KHONG GIAO DICH',bank_account='000000000000',bank_holder='TEST ONLY')
            check('Đã lưu biểu phí' in request('/admin-settings.php',settings,who=admin)[1], 'Admin configures shipping and bank payment')
            check('Cấu hình đã thay đổi' in request('/admin-settings.php',settings,who=admin)[1], 'Stale settings cannot overwrite newer values')
            new_product=dict(product_data,id='',is_new='1',version='0',code='TEST-SMALL',name='Mẫu kiểm thử tồn thấp',initial_stock='2',price='500',category='rubber-band',fruit_type='mango',unit='thùng')
            _, body, _ = request('/admin-products.php?new=1',new_product,who=admin,upload=('unsafe.svg','image/svg+xml',b'<svg xmlns="http://www.w3.org/2000/svg"/>'))
            check('Chỉ nhận ảnh JPG' in body and len(state()['products'])==5, 'SVG upload rejected without creating product')
            png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            _, body, _ = request('/admin-products.php?new=1',new_product,who=admin,upload=('sample.png','image/png',png))
            items=state()['products']; created=next(p for p in items.values() if p['code']=='TEST-SMALL'); pid=created['id']
            check(created['stock']==2 and created['image'].startswith('image.php?file='), 'Create product with validated image and initial stock')
            check(created['category']=='rubber-band' and created['fruit_type']=='mango' and created['unit']=='thùng', 'Admin saves category, fruit subtype and sale unit independently')
            status, _, image_headers = request('/'+created['image'])
            check(status==200 and image_headers['Content-Type']=='image/png', 'Uploaded image served safely with explicit content type')
            check(request('/image.php?file=../shop.json')[0]==404, 'Image path traversal rejected')
            _, body, _ = request('/cart.php',dict(csrf=token,action='add',product_id=pid,quantity='3'))
            check('vượt tồn kho' in body, 'Cart cannot exceed availability')
            request('/cart.php',dict(csrf=token,action='add',product_id=pid,quantity='2'))
            adjust=dict(csrf=at,action='stock',id=pid,version=str(created['version']),delta='-1',reason='Hao hụt kiểm thử')
            request('/admin-products.php',adjust,who=admin)
            check(state()['products'][pid]['stock']==1, 'Stock adjustment records delta')
            check('đã thay đổi' in request('/admin-products.php',adjust,who=admin)[1] and state()['products'][pid]['stock']==1, 'Stale stock adjustment rejected')
            check('chỉ còn 1 thùng' in request('/checkout.php')[1], 'Checkout rechecks stock with the correct sale unit')
            request('/cart.php',{'csrf':token,'action':'update',f'quantity[{pid}]':'1'})
            _, checkout, _ = request('/checkout.php')
            bank=dict(csrf=token,action='preview',name='Khách thử',phone='0901234567',address='',note='',delivery='pickup',payment='bank')
            _, checkout, _=request('/checkout.php',bank)
            bank.update(action='place',consent='1',nonce=hidden(checkout,'nonce'),quote=hidden(checkout,'quote'))
            _, receipt, _=request('/checkout.php',bank)
            order2=list(state()['orders'].values())[-1]; oid2=order2['id']
            check('Hướng dẫn chuyển khoản' in receipt and order2['quote']['total']==500 and order2['quote']['shipping']==0 and state()['products'][pid]['stock']==0, 'Pickup bank order persists instructions and zero shipping')
            check(order2['payment_status']=='pending', 'Bank instructions do not confirm transfer')
            check(order2['quote']['lines'][0]['unit']=='thùng', 'Order snapshot preserves the selected variant sale unit')
            change=dict(csrf=at,id=oid2,version='1',status='confirmed',payment_status='paid',note='Đối soát kiểm thử')
            check('Tích xác nhận' in request('/admin-orders.php',change,who=admin)[1], 'Payment status change requires explicit reconciliation checkbox')
            change['payment_confirm']='1'
            request('/admin-orders.php',change,who=admin)
            check(state()['orders'][oid2]['payment_status']=='paid', 'Reconciled payment can be recorded manually')
            change.update(version='2',status='confirmed',payment_status='refunded')
            check('Chỉ ghi nhận hoàn tiền' in request('/admin-orders.php',change,who=admin)[1], 'Refund requires cancellation')
            change.update(status='completed',payment_status='paid')
            check('Không thể chuyển' in request('/admin-orders.php',change,who=admin)[1], 'Order cannot skip shipping step')
            change['status']='shipping'; request('/admin-orders.php',change,who=admin)
            blocked_cancel=dict(change, version='3', status='cancelled')
            check('đã nhận đủ hàng trả lại' in request('/admin-orders.php',blocked_cancel,who=admin)[1] and state()['products'][pid]['stock']==0, 'Dispatched goods cannot be restocked without confirming return')
            change.update(version='3',status='completed'); request('/admin-orders.php',change,who=admin)
            check(state()['orders'][oid2]['status']=='completed', 'Order progresses through confirmation shipping completion')
            change.update(version='4',status='cancelled')
            check('Không thể chuyển' in request('/admin-orders.php',change,who=admin)[1] and state()['products'][pid]['stock']==0, 'Completed order cannot be cancelled to restore inventory')
            _, csv, headers=request('/admin-orders.php?export=csv',who=admin)
            check('text/csv' in headers['Content-Type'] and oid2 in csv, 'Orders export includes saved order data')
            check('Chưa có đơn phù hợp' in request('/admin-orders.php?q=no-match',who=admin)[1], 'Order search filters results')
            # Shipping threshold is exercised independently with a cart large enough for free delivery.
            request('/cart.php',dict(csrf=token,action='add',product_id='guava',quantity='3000'))
            bank.update(action='preview',delivery='standard')
            _, body, _=request('/checkout.php',bank)
            check('600.000đ' in body and 'name="quote"' in body, 'Free shipping threshold yields 600000 total on 600000 merchandise')
            # A hidden product must leave the live catalog, without deleting order snapshots.
            item=state()['products'][pid]
            hide=dict(new_product,id=pid,is_new='0',version=str(item['version']),active='')
            request('/admin-products.php',hide,who=admin)
            check(created['name'] not in request('/products.php')[1] and state()['orders'][oid2]['quote']['lines'][0]['name']==created['name'], 'Hide product preserves order history')
            log.flush(); log.seek(0); logs=log.read().decode(errors='replace')
            check(not any(text in logs for text in ['PHP Warning','PHP Fatal','PHP Deprecated']), 'No PHP runtime warnings during commerce scenarios')
            print('All commerce integration checks passed; temporary data will be removed.')
        finally:
            server.terminate(); server.wait(timeout=10)

# Two independent PHP processes race for the same final stock units.
with tempfile.TemporaryDirectory(prefix='fruitwrap-concurrent-') as temp:
    env = dict(os.environ, DB_DRIVER='json', LEAD_STORAGE_DIR=temp, ADMIN_PASSWORD_HASH=hashed)
    init = "require $argv[1].'/app/bootstrap.php'; shop_store(function (&$s) {$s['products']['guava']['stock']=10;});"
    subprocess.run([php,'-r',init,str(root)],env=env,check=True,capture_output=True)
    worker = """require $argv[1].'/app/bootstrap.php';
$_SESSION['checkout_key']='concurrency-test-only';
try {
shop_store(function (&$s) {
$cart=['guava'=>8]; $q=cart_quote($s,$cart,'standard');
$c=['name'=>'Test','phone'=>'0901234567','address'=>'Test only','note'=>'','delivery'=>'standard','payment'=>'cod'];
return place_order($s,$cart,$c,bin2hex(random_bytes(24)),quote_signature($q));
}); echo 'OK';
} catch (DomainException $e) {echo 'OUT';}
"""
    workers=[subprocess.Popen([php,'-r',worker,str(root)],env=env,stdout=subprocess.PIPE,stderr=subprocess.PIPE) for _ in range(2)]
    results=[process.communicate(timeout=15) for process in workers]
    check(sorted(out.decode() for out,err in results)==['OK','OUT'] and all(not err for out,err in results), 'Concurrent checkout cannot oversell final stock')
    saved=json.loads((Path(temp)/'shop.json').read_text(encoding='utf-8'))
    check(saved['products']['guava']['stock']==2 and len(saved['orders'])==1, 'Order and inventory remain consistent across concurrent writers')
    rollback="require $argv[1].'/app/bootstrap.php'; try {shop_store(function (&$s) {$s['products']['guava']['stock']=0; throw new DomainException('abort');});} catch (DomainException $e) {}"
    subprocess.run([php,'-r',rollback,str(root)],env=env,check=True,capture_output=True)
    saved=json.loads((Path(temp)/'shop.json').read_text(encoding='utf-8'))
    check(saved['products']['guava']['stock']==2, 'Failed transaction rolls back all in-memory mutations')
    rate_test="""require $argv[1].'/app/bootstrap.php'; $_SESSION['checkout_key']='rate-test';
shop_store(function (&$s) {$s['orders']=[]; $s['products']['guava']['stock']=100;});
for ($i=0;$i<6;$i++) {
try {shop_store(function (&$s) {
$cart=['guava'=>1]; $q=cart_quote($s,$cart,'standard');
$c=['name'=>'Test','phone'=>'0901234567','address'=>'Test only','note'=>'','delivery'=>'standard','payment'=>'cod'];
return place_order($s,$cart,$c,bin2hex(random_bytes(24)),quote_signature($q));
});echo 'OK ';} catch (DomainException $e) {echo 'LIMIT ';}
}
"""
    result=subprocess.run([php,'-r',rate_test,str(root)],env=env,check=True,capture_output=True)
    saved=json.loads((Path(temp)/'shop.json').read_text(encoding='utf-8'))
    check(result.stdout.decode().split()==['OK']*5+['LIMIT'] and saved['products']['guava']['stock']==95, 'Order throttle prevents repeated stock reservations after five orders')
