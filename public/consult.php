<?php
require dirname(__DIR__) . '/app/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Chỉ hỗ trợ POST.'); }
$input = [];
foreach (['name','phone','product','quantity','message','consent'] as $key) $input[$key] = field($key);
$errors = [];
if (!csrf_valid()) $errors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
if (field('website') !== '') $errors[] = 'Yêu cầu không hợp lệ.';
if (text_length($input['name']) < 2 || text_length($input['name']) > 80) $errors[] = 'Vui lòng nhập họ tên từ 2 đến 80 ký tự.';
$phone = preg_replace('/[\s.()-]/', '', $input['phone']);
if (!preg_match('/^(?:0|\+?84)[35789]\d{8}$/D', $phone)) $errors[] = 'Vui lòng nhập số điện thoại di động Việt Nam hợp lệ.';
if (!in_array($input['product'], array_merge(['unsure'], array_column($products, 'id')), true)) $errors[] = 'Vui lòng chọn sản phẩm cần tư vấn.';
if ($input['quantity'] !== '' && (!ctype_digit($input['quantity']) || (int)$input['quantity'] < 1 || (int)$input['quantity'] > 10000000)) $errors[] = 'Số lượng phải từ 1 đến 10.000.000 túi.';
if (text_length($input['message']) > 2000) $errors[] = 'Nội dung tư vấn quá dài (tối đa 2.000 ký tự).';
if ($input['consent'] !== '1') $errors[] = 'Vui lòng đồng ý để chúng tôi liên hệ tư vấn.';
if (!$errors) {
    try {
        save_lead(['id'=>bin2hex(random_bytes(8)), 'timestamp'=>time(), 'created_at'=>date(DATE_ATOM), 'name'=>$input['name'], 'phone'=>$phone, 'product'=>$input['product'], 'quantity'=>$input['quantity'], 'message'=>$input['message'], 'consent'=>true, 'ip_hash'=>hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown')]);
        $_SESSION['success'] = true;
        unset($_SESSION['old'], $_SESSION['errors']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    } catch (DomainException $error) { $errors[] = $error->getMessage(); }
      catch (Throwable $error) { error_log($error->getMessage()); $errors[] = 'Chưa lưu được yêu cầu. Vui lòng thử lại sau hoặc liên hệ Zalo.'; }
}
if ($errors) { $_SESSION['old'] = $input; $_SESSION['errors'] = $errors; }
header('Location: ./#tu-van', true, 303);
