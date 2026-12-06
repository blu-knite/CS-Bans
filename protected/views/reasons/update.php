<?php
/**
 * Edit ban reason view
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

$this->pageTitle = Yii::app()->name .' :: Admin Center - Ban Reasons';

$this->breadcrumbs=array(
	'Admin Center'=>array('/admin/index'),
	'Ban Reasons' => array('/admin/reasons'),
	'Edit reason ' . $model->reason
);

$this->renderPartial('/admin/mainmenu', array('active' =>'server', 'activebtn' => 'servreasons'));

?>

<h2>Edit reason "<?php echo $model->reason; ?>"</h2>

<?php echo $this->renderPartial('_form',array('model'=>$model)); ?>