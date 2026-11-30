SET NAMES utf8mb4;

-- Arabic language (RTL is defined in catalog/language/ar-ae/default.php)
INSERT INTO oc_language (language_id, name, code, locale, extension, sort_order, status)
VALUES (2, 'العربية', 'ar-ae', 'ar_AE.UTF-8', '', 2, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), status = 1;

-- Order status that unlocks downloads after a successful (sandbox) payment
INSERT INTO oc_order_status (order_status_id, language_id, name) VALUES (17, 1, 'Paid - Download Ready');
INSERT INTO oc_order_status (order_status_id, language_id, name) VALUES (17, 2, 'تم الدفع - جاهز للتحميل');

-- Only this status grants download access in the storefront
UPDATE oc_setting SET value = '["17"]' WHERE store_id = 0 AND `key` = 'config_complete_status';

-- Sandbox payment simulation (bundled COD extension, relabelled in language files)
UPDATE oc_setting SET value = '17' WHERE store_id = 0 AND `key` = 'payment_cod_order_status_id';
UPDATE oc_setting SET value = '0' WHERE store_id = 0 AND `key` = 'payment_cod_total';
UPDATE oc_setting SET value = '1' WHERE store_id = 0 AND `key` = 'payment_cod_status';

-- Syrian pound. Demo rate: 1 USD = 2500 SYP (edit from admin as needed).
INSERT INTO oc_currency (currency_id, title, code, symbol_left, symbol_right, decimal_place, value, status, date_modified)
VALUES (5, 'Syrian Pound', 'SYP', '', 'ل.س', 2, 2500.00000000, 1, NOW())
ON DUPLICATE KEY UPDATE value = VALUES(value), status = 1;
