<?php
// Compatibility entry point. Implementations live in the BCE layers.
require_once __DIR__ . '/Entity/Database.php';
require_once __DIR__ . '/Entity/AdminRepository.php';
require_once __DIR__ . '/Entity/AdminNotificationRepository.php';
require_once __DIR__ . '/Entity/MySqlLeadRepository.php';
require_once __DIR__ . '/Entity/Catalog.php';
require_once __DIR__ . '/Entity/ShopRepository.php';
require_once __DIR__ . '/Control/ShopService.php';
require_once __DIR__ . '/Control/PasswordPolicy.php';
require_once __DIR__ . '/Control/CatalogService.php';
require_once __DIR__ . '/Boundary/ShopLayout.php';
