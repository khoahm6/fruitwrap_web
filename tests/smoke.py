"""HTTP integration checks using a real PHP server and temporary isolated storage."""
import argparse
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
password = 'test-only-password-9Y!'
password_hash = subprocess.check_output([php, '-r', 'echo password_hash(trim(stream_get_contents(STDIN)), PASSWORD_DEFAULT);'], input=password.encode()).decode()
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
base = f'http://127.0.0.1:{port}'
jar = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))

def request(path, data=None, opener=client):
    payload = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        response = opener.open(base + path, payload, timeout=5)
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode('utf-8-sig'), error.headers
    with response:
        return response.status, response.read().decode('utf-8-sig'), response.headers

def csrf(body):
    return re.search(r'name="csrf" value="([a-f0-9]+)"', body).group(1)

def check(condition, message):
    if not condition:
        raise AssertionError(message)
    print('PASS:', message)

with tempfile.TemporaryDirectory(prefix='fruitwrap-check-') as temp:
    (Path(temp)/'lead-v1.key').write_bytes(os.urandom(32))
    env = dict(os.environ, DB_DRIVER='json', ADMIN_PASSWORD_HASH=password_hash, LEAD_STORAGE_DIR=temp)
    log_path = Path(temp) / 'server.log'
    with log_path.open('w+b') as log:
        server = subprocess.Popen([php, '-S', f'127.0.0.1:{port}', '-t', str(root / 'public')], cwd=root, env=env, stdout=log, stderr=log)
        try:
            for attempt in range(50):
                try:
                    status, home, headers = request('/')
                    break
                except (urllib.error.URLError, OSError):
                    time.sleep(.1)
            else:
                raise RuntimeError('PHP server did not start')
            check(status == 200 and 'Doanh Nghiệp A' in home and 'products.php' in home, 'Home renders brand and navigation to separate product page')
            check('frame-ancestors' in headers['Content-Security-Policy'], 'Security headers present')
            check('HttpOnly' in headers['Set-Cookie'] and 'SameSite=Lax' in headers['Set-Cookie'], 'Session cookie protected')
            check('data-unconfigured="true"' in home and 'https://zalo.me/123456789' not in home, 'Placeholder Zalo does not create an invalid contact link')
            for path in ['assets/style.css','assets/app.js','assets/favicon.svg','assets/hero.svg','assets/guava.svg','assets/mango.svg','assets/plum.svg','assets/custom.svg','assets/packing.svg','privacy.php','products.php','about.php','guide.php','contact.php','faq.php','product.php?id=guava']:
                check(request('/'+path)[0] == 200, 'Available resource: '+path)
            for path in ['/config.php','/config.local.php','/app/products.php','/storage/leads.jsonl','/tools/password.php','/../config.php']:
                check(request(path)[0] == 404, 'Private source/data inaccessible: '+path)
            check(request('/consult.php')[0] == 405, 'Form endpoint rejects GET')
            check('Đăng nhập' in request('/admin.php?export=csv')[1], 'CSV export requires login')
            _, contact, _ = request('/contact.php')
            token = csrf(contact)
            check('action="consult.php"' not in home and 'class="product-card"' not in home, 'Homepage no longer embeds consultation or product catalog')
            for page in ['products.php','about.php','guide.php','contact.php','faq.php']:
                check('href="'+page+'"' in home, 'Homepage links to standalone page: '+page)
            _, catalog, _ = request('/products.php')
            for category, label in [('foam-wrap','Bao xốp'),('rubber-band','Thun')]:
                check('products.php?category='+category in catalog and label in catalog, 'Primary category available: '+category)
            _, mango_catalog, _ = request('/products.php?category=fruit-wrap&fruit=mango')
            check('Bọc xốp lưới cho xoài' in mango_catalog and 'class="product-card"' in mango_catalog and 'name="fruit"' in mango_catalog and 'BX-OI' not in mango_catalog, 'Fruit selector is nested inside the requested product category')
            _, box_catalog, _ = request('/products.php?category=rubber-band')
            check('THUN-100' in box_catalog and 'BX-OI' not in box_catalog, 'Rubber bands category excludes foam sleeves')
            check(request('/products.php?category=missing')[0] == 404 and request('/products.php?category=fruit-wrap&fruit=invalid')[0] == 404, 'Invalid category and fruit filters return 404')
            _, details, _ = request('/product.php?id=guava')
            check('id="variant-select"' in details and 'value="mango"' in details and 'value="rubber-band"' not in details, 'Product variant switcher stays within its product category')
            def primary_nav(body):
                nav = re.search(r'<nav id="navigation".*?</nav>', body, re.S).group(0)
                return re.findall(r'href="([^"]+)"', nav)
            for page in ['/about.php','/products.php','/contact.php','/cart.php','/checkout.php','/privacy.php','/sales-policy.php','/admin.php']:
                _, page_body, _ = request(page)
                check(primary_nav(page_body) == primary_nav(home) and 'class="site-masthead"' in page_body, 'Shared fixed navigation: '+page)
            check('product.php?id=guava' in catalog and 'product-dialog' not in catalog, 'Product details open a standalone PHP page')
            _, selected_contact, _ = request('/contact.php?product=mango')
            check('value="mango" selected' in selected_contact, 'Product consultation preselects requested product on contact page')
            check(request('/product.php?id=missing')[0] == 404, 'Unknown product detail returns 404')
            valid = dict(csrf=token, name='Khách kiểm thử', phone='0901234567', product='guava', quantity='1000', message='=1+1', consent='1', website='')
            status, body, _ = request('/consult.php', dict(valid, csrf='invalid'))
            check('Phiên làm việc đã hết hạn' in body and not (Path(temp)/'leads.jsonl').exists(), 'Invalid CSRF cannot persist lead')
            _, body, _ = request('/consult.php', dict(valid, phone='123', consent='', product='unknown', quantity='-1'))
            check('di động Việt Nam hợp lệ' in body and 'chọn sản phẩm' in body and not (Path(temp)/'leads.jsonl').exists(), 'Invalid phone, product, quantity and consent rejected')
            _, body, _ = request('/consult.php', dict(valid, website='bot.example'))
            check('Yêu cầu không hợp lệ' in body, 'Honeypot rejects automated submission')
            _, body, _ = request('/consult.php', dict(valid, name='<script>alert(1)</script>'))
            check('Đã lưu yêu cầu của bạn' in body, 'Valid form stored and redirects to success')
            rows = (Path(temp)/'leads.jsonl').read_text(encoding='utf-8').splitlines()
            check(len(rows) == 1 and json.loads(rows[0])['message'].startswith('enc:v1:') and '<script>' not in rows[0] and valid['phone'] not in rows[0], 'Exactly one durable lead written')
            _, body, _ = request('/consult.php', dict(valid, csrf=csrf(body)))
            check('chờ một phút' in body and len((Path(temp)/'leads.jsonl').read_text(encoding='utf-8').splitlines()) == 1, 'Duplicate rate limit prevents second write')
            _, login, _ = request('/admin.php')
            _, body, _ = request('/admin.php', dict(csrf=csrf(login), password='wrong'))
            check('Mật khẩu không đúng' in body, 'Incorrect admin password rejected')
            _, dashboard, _ = request('/admin.php', dict(csrf=csrf(body), password=password))
            check('Yêu cầu tư vấn' in dashboard and '&lt;script&gt;' in dashboard and '<script>alert(1)</script>' not in dashboard, 'Admin login and escaped lead rendering')
            _, csv, headers = request('/admin.php?export=csv')
            check('text/csv' in headers['Content-Type'] and "'=1+1" in csv, 'CSV export guards formula cells')
            check('Chưa có yêu cầu phù hợp' in request('/admin.php?q=does-not-exist')[1], 'Admin search filters data')
            _, body, _ = request('/admin.php', dict(csrf=csrf(dashboard), action='logout'))
            check('Đăng nhập' in body and 'Xuất CSV' not in body, 'Logout removes admin access')
            for attempt in range(5):
                _, body, _ = request('/admin.php', dict(csrf=csrf(body), password='wrong'))
            status, body, _ = request('/admin.php', dict(csrf=csrf(body), password=password))
            check(status == 429 and '15 phút' in body, 'Five failed logins activate persistent throttle')
            fresh = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
            _, body, _ = request('/admin.php', opener=fresh)
            status, body, _ = request('/admin.php', dict(csrf=csrf(body), password=password), opener=fresh)
            check(status == 429, 'New session does not bypass login throttle')
            log.flush()
            log.seek(0)
            log_text = log.read().decode(errors='replace')
            check('Fatal error' not in log_text and 'PHP Warning' not in log_text and 'PHP Deprecated' not in log_text, 'No PHP runtime warnings or errors')
            print('All HTTP integration checks passed. Test storage automatically removed.')
        finally:
            server.terminate()
            server.wait(timeout=10)
