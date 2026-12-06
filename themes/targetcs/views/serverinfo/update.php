<?php
/**
 * Вьюшка редактирования сервера
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Edit Server ' . $model->hostname;

$this->breadcrumbs=array(
	'Admin Center'=>array('/admin/index'),
	'Servers'=>array('admin'),
	'Edit Server ' . $model->hostname,
);

$this->renderPartial('/admin/mainmenu', array('active' =>'server', 'activebtn' => 'servsettings'));

$this->menu = array(
	array(
		'label'=>'Admin Center',
		'url'=>array('/admin/index'),
	),
	array(
		'label'=>'Servers',
		'url'=>array('/serverinfo/admin'),
	),
);
?>

<h2>Edit Server #<?php echo $model->id; ?></h2>

<?php echo $this->renderPartial('_form', array('model'=>$model, 'timezones' => $timezones)); ?>