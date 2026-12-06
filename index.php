<?php
/**
 * CS:Bans 1.3.5
 * @author Craft-Soft Team
 * @package CS:Bans
 */

date_default_timezone_set('Europe/Moscow');

// This 2013-era codebase predates PHP 8: deprecations fatal during class loading
// (LiteSpeed 503), and former notices are now E_WARNING, which Yii escalates to a
// 500 page (e.g. GameQ server queries). Keep them all out of Yii's error handler.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

define('ROOTPATH', __DIR__);

// PDO shim: if PDO extension is missing, provide it via mysqli
if (!extension_loaded('pdo') && extension_loaded('mysqli')) {
    require_once ROOTPATH . '/protected/components/PdoShim.php';
}

// Yii core
require_once(ROOTPATH . '/include/yii/framework/yii.php');

// Create application
Yii::createWebApplication(ROOTPATH . '/protected/config/main.php');
$app = Yii::app();

if (Yii::app()->db->username) {
    // Set home page from config
    if ($app->config->start_page !== '/site/index')
        $app->homeUrl = array($app->config->start_page);

    // Set theme from config
    if (is_dir(ROOTPATH . '/themes/' . $app->config->design))
        $app->setTheme($app->config->design);
}

// Run application
$app->run();
