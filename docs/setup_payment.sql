SET NAMES utf8mb4;

-- Sandbox payment method for digital-only orders.
-- The bundled Bank Transfer extension works without shipping; we relabel it as a
-- sandbox gateway and set its order status to the "download unlocked" status (17).
INSERT INTO oc_extension (extension, type, code) VALUES ('opencart','payment','bank_transfer')
ON DUPLICATE KEY UPDATE extension = VALUES(extension);

INSERT INTO oc_setting (store_id, `key`, value) VALUES
 (0,'payment_bank_transfer_status','1'),
 (0,'payment_bank_transfer_order_status_id','17'),
 (0,'payment_bank_transfer_geo_zone_id','0'),
 (0,'payment_bank_transfer_sort_order','2')
ON DUPLICATE KEY UPDATE value = VALUES(value);

-- Disable COD: it does not support digital-only (no-shipping) carts.
UPDATE oc_setting SET value = '0' WHERE store_id = 0 AND `key` = 'payment_cod_status';
