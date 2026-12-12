<?php
 admin_required();
$settings = $shopState['settings']; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_required();
    try {
        $version = positive_int(field('version'));
        foreach (['shipping_base','shipping_step','free_shipping_min'] as $key) $settings[$key] = positive_int(field($key), 0, 100000000);
        $settings['shipping_units'] = positive_int(field('shipping_units'));
        foreach (['cod_enabled','pickup_enabled'] as $key) $settings[$key] = field($key)==='1';
        foreach (['bank_name','bank_account','bank_holder'] as $key) { $settings[$key] = field($key); if (text_length($settings[$key])>120) throw new DomainException('Thông tin ngân hàng tối đa 120 ký tự mỗi trường.'); }
        $hasBankField = $settings['bank_name']!=='' || $settings['bank_account']!=='' || $settings['bank_holder']!=='';
        if ($hasBankField && (!bank_ready($settings) || !preg_match('/^[0-9]{6,34}$/D', $settings['bank_account']))) throw new DomainException('Nhập đầy đủ ngân hàng, chủ tài khoản và số tài khoản (6–34 chữ số), hoặc để trống cả ba để tắt chuyển khoản.');
        if (!$settings['cod_enabled'] && !bank_ready($settings)) throw new DomainException('Cần ít nhất một phương thức thanh toán.');
        shop_store(function (&$state) use ($settings, $version) {
            if ($state['settings']['version'] !== $version) throw new DomainException('Cấu hình đã thay đổi. Tải lại trang trước khi lưu.');
            $state['settings'] = array_replace($settings, ['version'=>$version+1]);
        });
        flash('Đã lưu biểu phí giao hàng và phương thức thanh toán.'); header('Location: admin-settings.php', true, 303); exit;
    } catch (DomainException $exception) { $error = $exception->getMessage(); }
      catch (Throwable $exception) { error_log($exception->getMessage()); $error = 'Không lưu được cấu hình.'; }
}
shop_header('Giao hàng & thanh toán', true);

require dirname(__DIR__) . '/Boundary/Pages/admin-settings.php';
