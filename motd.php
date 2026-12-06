<?php
/**
 * Motd
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  Все права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */

// This 2013-era codebase predates PHP 8: deprecations fatal during class loading
// (LiteSpeed 503), and former notices are now E_WARNING, which Yii escalates to a
// 500 page (e.g. GameQ server queries). Keep them all out of Yii's error handler.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

define('ROOTPATH', dirname(__FILE__));

// Подключаем ядро
require_once(ROOTPATH . '/include/yii/framework/yii.php');
// Создаем приложение
Yii::createWebApplication(ROOTPATH . '/protected/config/motd.php')->run();