<?php
/**
 * Вьюшка просмотра деталей веб админа
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Admin Details: ' . $model->username;
$this->breadcrumbs=array(
	'Admin Center'=>array('/admin/index'),
	'Web Admins'=>array('admin'),
	'Admin Details: ' . $model->username,
);

$this->menu=array(
	array('label'=>'Admin Center', 'url'=>array('/admin/index')),
	array('label'=>'Manage Web Admins', 'url'=>array('index')),
	array('label'=>'Update', 'url'=>array('update', 'id'=>$model->id)),
	array('label'=>'Delete', 'url'=>'#', 'linkOptions'=>array('submit'=>array('delete','id'=>$model->id),'confirm'=>'Delete this web admin?')),
);
$this->renderPartial('/admin/mainmenu', array('active' =>'site', 'activebtn' => 'webadmins'));
?>

<h2>Web Admin Details "<?php echo $model->username; ?>"</h2>

<?php $this->widget('bootstrap.widgets.TbDetailView', array(
	'data'=>$model,
	'attributes'=>array(
		'id',
		'username',
		'level',
		'email',
		array(
			'name' => 'last_action',
			'type' => 'datetime',
			'value' => $model->last_action
		),
		'try',
	),
)); ?>
