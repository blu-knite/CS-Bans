<?php
/**
 * Manage player nickname registrations.
 */

$this->pageTitle = Yii::app()->name . ' :: Admin Center - Players';

$this->breadcrumbs = array(
	'Admin Center' => array('/admin/index'),
	'Players'
);

$this->menu = array(
	array(
		'label' => 'Add AmxModX Admin',
		'url' => array('create'),
	),
);
?>

<h2>Manage Players</h2>

<?php $this->widget('bootstrap.widgets.TbGridView', array(
	'type' => 'bordered stripped',
	'id' => 'amxadmins-players-grid',
	'dataProvider' => $players,
	'filter' => $model,
	'enableSorting' => false,
	'summaryText' => 'Showing {start} to {end} of {count} players. Page {page} of {pages}',
	'emptyText' => 'No registered players found.',
	'pager' => array(
		'class' => 'bootstrap.widgets.TbPager',
		'displayFirstAndLast' => true,
	),
	'columns' => array(
		'nickname',
		array(
			'name' => 'email',
			'header' => 'Email',
			'value' => '$data->email ? $data->email : "—"',
		),
		array(
			'class' => 'bootstrap.widgets.TbButtonColumn',
			'template' => '{update} {delete}',
		),
	),
)); ?>
