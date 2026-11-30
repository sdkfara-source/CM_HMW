SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Remove OpenCart demo data
TRUNCATE TABLE oc_product_to_category;
TRUNCATE TABLE oc_product_to_download;
TRUNCATE TABLE oc_product_to_store;
TRUNCATE TABLE oc_product_to_layout;
TRUNCATE TABLE oc_product_description;
TRUNCATE TABLE oc_product_image;
TRUNCATE TABLE oc_product_option;
TRUNCATE TABLE oc_product_option_value;
TRUNCATE TABLE oc_product_attribute;
TRUNCATE TABLE oc_product_related;
TRUNCATE TABLE oc_product_discount;
TRUNCATE TABLE oc_product_reward;
TRUNCATE TABLE oc_product_filter;
TRUNCATE TABLE oc_product;
TRUNCATE TABLE oc_category_path;
TRUNCATE TABLE oc_category_description;
TRUNCATE TABLE oc_category_to_store;
TRUNCATE TABLE oc_category_to_layout;
TRUNCATE TABLE oc_category;
TRUNCATE TABLE oc_download_description;
TRUNCATE TABLE oc_download;

-- Downloadable files (physically stored outside the web root: ../storage/download/)
INSERT INTO oc_download (download_id, filename, mask, date_added) VALUES
 (1, 'illustration-demo.png', 'رسوماتي-رسم-رقمي-تجريبي.png', NOW()),
 (2, 'story-demo.pdf',       'رسوماتي-قصة-رقمية-تجريبية.pdf', NOW()),
 (3, 'ebook-demo.pdf',       'رسوماتي-كتاب-رقمي-تجريبي.pdf', NOW());
INSERT INTO oc_download_description (download_id, language_id, name) VALUES
 (1,1,'Digital Illustration Demo'),(1,2,'رسم رقمي تجريبي'),
 (2,1,'Digital Story Demo'),(2,2,'قصة رقمية تجريبية'),
 (3,1,'E-Book Demo'),(3,2,'كتاب رقمي تجريبي');

-- Categories: three only
INSERT INTO oc_category (category_id, parent_id, sort_order, status, image) VALUES
 (11,0,1,1,'catalog/rasmati-cover.png'),
 (12,0,2,1,'catalog/rasmati-cover.png'),
 (13,0,3,1,'catalog/rasmati-cover.png');
INSERT INTO oc_category_description (category_id, language_id, name, description, meta_title, meta_keyword) VALUES
 (11,1,'Digital Illustrations','<p>Original digital artwork and illustrations delivered as instant downloads.</p>','Digital Illustrations',''),
 (11,2,'الرسومات الرقمية','<p>أعمال فنية ورسومات رقمية أصلية تُسلَّم فوراً بعد الدفع.</p>','الرسومات الرقمية',''),
 (12,1,'Digital Stories','<p>Short digital stories for children and adults, available instantly.</p>','Digital Stories',''),
 (12,2,'القصص الرقمية','<p>قصص رقمية قصيرة للأطفال والكبار، متاحة فوراً بعد الشراء.</p>','القصص الرقمية',''),
 (13,1,'E-Books','<p>Downloadable e-books in PDF format.</p>','E-Books',''),
 (13,2,'الكتب الرقمية','<p>كتب رقمية بصيغة PDF قابلة للتنزيل المباشر.</p>','الكتب الرقمية','');
INSERT INTO oc_category_to_store (category_id, store_id) VALUES (11,0),(12,0),(13,0);
INSERT INTO oc_category_to_layout (category_id, store_id, layout_id) VALUES (11,0,3),(12,0,3),(13,0,3);
INSERT INTO oc_category_path (category_id, path_id, level) VALUES
 (11,11,0),(12,12,0),(13,13,0);

-- Products: digital/downloadable only, no shipping
INSERT INTO oc_product (product_id, model, quantity, stock_status_id, image, shipping, price, tax_class_id, date_available, weight, weight_class_id, length, length_class_id, subtract, minimum, sort_order, status, date_added, date_modified) VALUES
 (21,'RAS-ART-001',9999,7,'catalog/rasmati-cover.png',0,9.9900,0,CURDATE(),0,1,0,1,0,1,1,1,NOW(),NOW()),
 (22,'RAS-STORY-001',9999,7,'catalog/rasmati-cover.png',0,6.9900,0,CURDATE(),0,1,0,1,0,1,2,1,NOW(),NOW()),
 (23,'RAS-BOOK-001',9999,7,'catalog/rasmati-cover.png',0,12.9900,0,CURDATE(),0,1,0,1,0,1,3,1,NOW(),NOW());
INSERT INTO oc_product_description (product_id, language_id, name, description, tag, meta_title, meta_description, meta_keyword) VALUES
 (21,1,'Sunset Palette Illustration','<p>A ready-to-use digital illustration. Your file becomes available in <strong>My Account &rarr; Downloads</strong> only after the payment is successful.</p>','illustration,art','Sunset Palette Illustration','Instant digital artwork download',''),
 (21,2,'رسومة لوحة الغروب','<p>رسم رقمي جاهز للاستخدام. يصبح ملفك متاحاً في <strong>حسابي &rarr; التنزيلات</strong> فقط بعد نجاح الدفع.</p>','رسم,فن','رسومة لوحة الغروب','تنزيل فني رقمي فوري',''),
 (22,1,'The Little Lamp - Digital Story','<p>A short illustrated digital story in PDF. Download link appears after the sandbox payment confirms the order.</p>','story,children','The Little Lamp','Instant digital story download',''),
 (22,2,'المصباح الصغير - قصة رقمية','<p>قصة رقمية مصوّرة قصيرة بصيغة PDF. يظهر رابط التنزيل بعد تأكيد الدفع التجريبي للطلب.</p>','قصة,أطفال','المصباح الصغير','تنزيل قصة رقمية فوري',''),
 (23,1,'Introduction to Digital Illustration - E-Book','<p>A short PDF e-book about colour and line work for beginner digital artists.</p>','ebook,guide','Introduction to Digital Illustration','Instant e-book download',''),
 (23,2,'مدخل إلى الرسم الرقمي - كتاب رقمي','<p>كتاب رقمي قصير بصيغة PDF عن الألوان والخطوط للمبتدئين في الرسم الرقمي.</p>','كتاب,دليل','مدخل إلى الرسم الرقمي','تنزيل كتاب رقمي فوري','');
INSERT INTO oc_product_to_category (product_id, category_id) VALUES (21,11),(22,12),(23,13);
INSERT INTO oc_product_to_download (product_id, download_id) VALUES (21,1),(22,2),(23,3);
INSERT INTO oc_product_to_store (product_id, store_id) VALUES (21,0),(22,0),(23,0);
INSERT INTO oc_product_to_layout (product_id, store_id, layout_id) VALUES (21,0,2),(22,0,2),(23,0,2);

SET FOREIGN_KEY_CHECKS = 1;
