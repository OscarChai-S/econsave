<?php
// Front controller: every request enters here.
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

require_once __DIR__ . '/../app/config/config.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/profile_photo.php';
require_once APP_PATH . '/core/category_image.php';
require_once APP_PATH . '/core/database.php';
require_once APP_PATH . '/core/router.php';
require_once APP_PATH . '/models/user.php';
require_once APP_PATH . '/core/account_security.php';
require_once APP_PATH . '/core/login_security.php';
require_once APP_PATH . '/core/email_verification.php';
require_once APP_PATH . '/models/category.php';
require_once APP_PATH . '/models/product.php';
require_once APP_PATH . '/models/product_image.php';
require_once APP_PATH . '/models/customer_review.php';
require_once APP_PATH . '/models/address.php';
require_once APP_PATH . '/models/cart.php';
require_once APP_PATH . '/models/favorite.php';
require_once APP_PATH . '/models/order.php';
require_once APP_PATH . '/controllers/home.php';

session_refresh();
account_first_login_guard();
if (!cart_restore()) db_fail();
if (!favorites_restore()) db_fail();
route();
