SET NAMES utf8mb4;

-- Replace all demo banner images with Rasmati banners
DELETE FROM oc_banner_image;
INSERT INTO oc_banner_image (banner_id, language_id, title, link, image, sort_order) VALUES
 (7,1,'Digital Art','index.php?route=product/category&path=11','catalog/rasmati-banner-1.png',1),
 (7,1,'Digital Stories','index.php?route=product/category&path=12','catalog/rasmati-banner-2.png',2),
 (7,1,'E-Books','index.php?route=product/category&path=13','catalog/rasmati-banner-3.png',3),
 (7,2,'رسومات رقمية','index.php?route=product/category&path=11','catalog/rasmati-banner-1.png',1),
 (7,2,'قصص رقمية','index.php?route=product/category&path=12','catalog/rasmati-banner-2.png',2),
 (7,2,'كتب رقمية','index.php?route=product/category&path=13','catalog/rasmati-banner-3.png',3);

-- Store logo
UPDATE oc_setting SET value = 'catalog/rasmati-logo.png' WHERE store_id = 0 AND `key` = 'config_logo';

-- Featured module: only our three real digital products
UPDATE oc_module SET setting = JSON_SET(setting, '$.product', JSON_ARRAY('21','22','23'))
WHERE module_id = 2;

-- Hide demo manufacturer banner and category side banner (no brands/physical goods)
UPDATE oc_module SET setting = JSON_SET(setting, '$.status', '0') WHERE module_id IN (1,4);
