<?php
/**
 * Manage VIP, Premium and Premium Admin accounts.
 */

$this->pageTitle = Yii::app()->name . ' :: Admin Center - VIP & Premium';
$this->breadcrumbs = array(
    'Admin Center' => array('/admin/index'),
    'VIP & Premium'
);

$this->renderPartial('/admin/mainmenu', array('active' => 'server', 'activebtn' => 'servamxvip'));

$this->menu = array(
    array('label' => 'Add AmxModX Admin', 'url' => array('create')),
);
?>

<h2>VIP & Premium Members</h2>

<?php $this->widget('bootstrap.widgets.TbGridView', array(
    'type' => 'bordered stripped',
    'id' => 'amxadmins-vip-grid',
    'dataProvider' => $admins,
    'filter' => $model,
    'enableSorting' => false,
    'summaryText' => 'Showing {start} to {end} of {count} VIP/Premium accounts. Page {page} of {pages}',
    'emptyText' => 'No VIP or Premium accounts found.',
    'pager' => array(
        'class' => 'bootstrap.widgets.TbPager',
        'displayFirstAndLast' => true,
    ),
    'rowHtmlOptionsExpression' => 'array(
        "class" => $data->expired != 0 && $data->expired <= time() ? "error" : ""
    )',
    'columns' => array(
        'nickname',
        'steamid',
        'access',
        array(
            'name' => 'flags',
            'value' => 'Amxadmins::getAuthType($data->flags)',
        ),
        array(
            'class' => 'bootstrap.widgets.TbButtonColumn',
        ),
    ),
)); ?>
