<?php
$page = 'GAG List';
$sub_page = 'Editing';
$this->pageTitle = Yii::app()->name . ' :: Admin Center - Editing player gag ' . $model->name;
$this->breadcrumbs = array(
    $page => array('index'),
    $sub_page => [],
    $model->name,
);
?>

<?php echo $this->renderPartial('_form', array('model' => $model)); ?>
