<?php
/**
 * Manage web admins view
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Web Admins';
$this->breadcrumbs=array(
	'Admin Center'=>array('/admin/index'),
	'Manage WEB Admins',
);

$this->menu=array(
	array('label'=>'Admin Center', 'url'=>array('/admin/index')),
	array('label'=>'Add Admin', 'url'=>array('create')),
);

$this->renderPartial('/admin/mainmenu', array('active' =>'site', 'activebtn' => 'webadmins'));
?>

<h2>Manage WEB Admins</h2>

<?php $this->widget('bootstrap.widgets.TbGridView', array(
	'id'=>'webadmins-grid',
	'type'=>'striped bordered condensed',
	'dataProvider'=>$model->search(),
	'filter'=>$model,
	'columns'=>array(
		'id',
		'username',
		'email',
		array(
			'name' => 'level',
			'filter' => Levels::getList(),
		),
		array(
			'class'=>'bootstrap.widgets.TbButtonColumn',
		),
	),
)); ?>
