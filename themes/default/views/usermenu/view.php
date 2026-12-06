<?php
/**
 * Вьюшка просмотра деталей ссылки главного меню
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  Все права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Main Menu';
$this->breadcrumbs=array(
	'Admin Center'=> array('/admin/index'),
	'Main Menu'=>array('admin'),
	'Ссылка № '.$model->id,
);

$this->menu=array(
	array('label'=>'Delete','url'=>'#','linkOptions'=>array('submit'=>array('delete','id'=>$model->id),'confirm'=>'Delete ссылку?')),
	array('label'=>'Edit','url'=>array('update','id'=>$model->id)),
	array('label'=>'Add Link','url'=>array('create')),
	array('label'=>'Manage Links','url'=>array('admin')),
);
$this->renderPartial('/admin/mainmenu', array('active' =>'site', 'activebtn' => 'webmainmenu'));
?>

<h2>Детали ссылки №<?php echo $model->id; ?></h2>

<?php $this->widget('bootstrap.widgets.TbDetailView',array(
	'data'=>$model,
	'attributes'=>array(
		'pos',
		array(
			'name' => 'activ',
			'value' => $model->activ == 1 ? 'Yes' : 'No'
		),
		'lang_key',
		'url',
		'lang_key2',
		'url2',
	),
)); ?>
