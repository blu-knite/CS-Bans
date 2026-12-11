<?php
$page = 'Admins Activity Tracker';

$this->pageTitle = Yii::app()->name . ' - ' . $page;
$this->breadcrumbs = array(
	'Admin Center' => array('/admin/index'),
	'Server' => array('/amxadmins/admin'),
	$page,
);

$this->renderPartial('/admin/mainmenu', array(
	'active' => 'server',
	'activebtn' => 'servactivity',
));

function formatAdminConnectionTime($seconds)
{
	$seconds = max(0, (int)$seconds);
	if($seconds < 1) return '0s';

	$units = array('d' => 86400, 'h' => 3600, 'm' => 60, 's' => 1);
	$parts = array();
	foreach($units as $label => $divisor) {
		$value = (int)floor($seconds / $divisor);
		if($value) {
			$parts[] = $value . $label;
			$seconds -= $value * $divisor;
		}
	}
	return implode(' ', $parts);
}
?>

<h2><?php echo CHtml::encode($page); ?></h2>
<p class="muted">HLStats connection totals and most recent connection for each AMXBans administrator.</p>

<?php if($error): ?>
	<div class="alert alert-error"><?php echo CHtml::encode($error); ?></div>
<?php else: ?>
	<?php $this->widget('bootstrap.widgets.TbGridView', array(
		'id' => 'admin-activity-grid',
		'dataProvider' => new CArrayDataProvider($users, array(
			'id' => 'steamid',
			'keyField' => 'steamid',
			'pagination' => array('pageSize' => 30),
		)),
		'type' => 'striped bordered condensed',
		'summaryText' => 'Showing {start} to {end} of {count} admins. Page {page} of {pages}',
		'enableSorting' => false,
		'emptyText' => 'No administrator records found.',
		'columns' => array(
			array(
				'name' => 'nickname',
				'header' => 'Nickname',
				'value' => 'CHtml::encode($data["nickname"])',
			),
			array(
				'name' => 'steamid',
				'header' => 'Access by',
				'value' => 'CHtml::encode($data["steamid"])',
			),
			array(
				'name' => 'connection_time',
				'header' => 'Connection Time',
				'value' => 'formatAdminConnectionTime($data["connection_time"])',
			),
			array(
				'name' => 'last_connect',
				'header' => 'Last Connect',
				'value' => 'CHtml::encode($data["last_connect"])',
			),
		),
	)); ?>
<?php endif; ?>
