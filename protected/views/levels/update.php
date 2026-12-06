<?php
/**
 * Edit web admin level view
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Web Levels';

$this->breadcrumbs=array(
	'Admin Center'=>array('/admin/index'),
	'Web Levels'=>array('admin'),
	'Edit level #' . $model->level
);

$this->menu=array(
	array('label'=>'Admin Center','url'=>array('index')),
	array('label'=>'Levels','url'=>array('admin')),
);

$this->renderPartial('/admin/mainmenu', array('active' =>'site', 'activebtn' => 'webadmlevel'));
?>

<h2>Edit level #<?php echo $model->level; ?></h2>

<?php echo $this->renderPartial('_form',array('model'=>$model)); ?>