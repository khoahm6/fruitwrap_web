"""Verify legacy catalog migration and the public BCE entry-point boundary."""
import argparse
import json
import os
from pathlib import Path
import subprocess
import tempfile

parser = argparse.ArgumentParser()
parser.add_argument('--php', default='php')
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
php = args.php if args.php == 'php' else str(Path(args.php).resolve())

def check(condition, message):
    if not condition:
        raise AssertionError(message)
    print('PASS:', message)

with tempfile.TemporaryDirectory(prefix='fruitwrap-migration-') as temp:
    env = dict(os.environ, DB_DRIVER='json', LEAD_STORAGE_DIR=temp)
    seed = subprocess.check_output([php,'-r',"require $argv[1].'/app/bootstrap.php';echo json_encode(shop_seed());",str(root)],env=env)
    state = json.loads(seed)
    state['products'] = {key:value for key,value in state['products'].items() if key in ['guava','mango','plum','custom']}
    for key,product in state['products'].items():
        product['category'] = key
        product.pop('fruit_type', None)
        product.pop('unit', None)
    state['products']['guava'].update(price=333,stock=17,version=11)
    state['products']['legacy-box']=dict(state['products']['guava'],id='legacy-box',code='OLD-BOX',category='foam-box',stock=9,price=23000,unit='thùng',active=True)
    state['orders']={'legacy-order':{'id':'legacy-order','quote':{'lines':[{'id':'guava','price':180,'quantity':2}],'total':360}}}
    state['inventory']=[{'product_id':'guava','delta':-2,'after':17,'reason':'Existing log'}]
    path=Path(temp)/'shop.json'
    path.write_text(json.dumps(state),encoding='utf-8')
    original=path.read_bytes()
    command="require $argv[1].'/app/bootstrap.php';echo json_encode(shop_store());"
    migrated=json.loads(subprocess.check_output([php,'-r',command,str(root)],env=env))
    p=migrated['products']['guava']
    check(p['category']=='foam-wrap' and p['fruit_type']=='guava', 'Legacy fruit category moves under fruit-wrap')
    check(p['id']=='guava' and p['price']==333 and p['stock']==17 and p['version']==11, 'Migration preserves SKU price stock and edit version')
    check(migrated['orders']==state['orders'] and migrated['inventory']==state['inventory'], 'Existing order snapshots and inventory log are unchanged')
    check(len(migrated['products'])==5, 'Existing shops are not populated with extra demo products')
    legacy=migrated['products']['legacy-box']
    check(legacy['active'] is False and legacy['category']=='foam-box' and legacy['stock']==9 and legacy['price']==23000, 'Removed categories are archived without relabeling or deleting existing stock')
    check(path.read_bytes()==original, 'Read-only migration does not rewrite the production data file')
    subprocess.run([php,'-r',"require $argv[1].'/app/bootstrap.php';shop_store(function (&$s) {});",str(root)],env=env,check=True,capture_output=True)
    saved=json.loads(path.read_text(encoding='utf-8'))
    check(saved['schema_version']==3 and saved['products']['guava']['category']=='foam-wrap', 'Next atomic write persists the new schema')

for path in (root/'public').glob('*.php'):
    source=path.read_text(encoding='utf-8')
    check(source.count('\n')<=4 and '/app/Control/' in source and '<html' not in source, 'Thin public entry point: '+path.name)
for path in (root/'app/Boundary/Pages').glob('*.php'):
    source=path.read_text(encoding='utf-8')
    check('shop_store(function' not in source and '$_POST' not in source, 'Boundary only renders data: '+path.name)
print('Catalog migration and BCE structure checks passed.')
