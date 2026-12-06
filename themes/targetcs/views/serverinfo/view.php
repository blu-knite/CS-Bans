<?php
/**
 * Вьюшка просмотра сервера
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */

$info = $server->getInfo();

$this->pageTitle = Yii::app()->name .' :: Server ' . $info['name'];

$this->breadcrumbs=array(
	'Servers'=>array('index'),
	$info['name'],
);

// Если страницу запрашивает аякс, то не отдаем ему жабаскрипт совсем
if(!Yii::app()->request->isAjaxRequest):

if(!Yii::app()->user->isGuest)
{
	Yii::app()->clientScript->registerScriptFile(Yii::app()->baseUrl.'/js/jquery.contextmenu.js');
	Yii::app()->clientScript->registerCssFile(Yii::app()->baseUrl.'/css/jquery.contextmenu.css');
	Yii::app()->clientScript->registerScript('playerAction', "
	setInterval('reloadplayers()', 5000);
	function reloadplayers()
	{
		$.post('',{'".Yii::app()->request->csrfTokenName."': '".Yii::app()->request->csrfToken."'},function(data){ $('#container').html(data); });
	}
	function playeraction(player, action, reason, time)
	{
		var reasontext;
		var profile = false;
		var reason = null;

		switch (action)
		{
			case 'ban':
				reasontext = 'Ban Player'
				break;
			case 'kick':
				reasontext = 'Kick Player'
				break;
			case 'message':
				reasontext = 'Send Message to Player'
				break;
			default:
				return false;
		}

		if(!confirm(reasontext + ' ' + player + '?')) {
			return false;
		}
		if(action == 'ban')
		{
			var reason = prompt('Enter ban reason', 'Cheating');
			var bantime = prompt('Enter ban time in minutes (1440 = 1 day, 10080 = 1 week, 43200 = 1 month)', '1440');
			if(!reason || !bantime) {
				return false;
			}
		}

		if(action == 'message')
		{
			var reason = prompt('Enter message for player ' + player, '');
			if(!reason)
			{
				return false;
			}
		}
		$('#loading').show();
		$.post(
			'".Yii::app()->createUrl('/serverinfo/context', array('id' => $server->id))."',
			{
				'ajax': 1,
				'action': action,
				'player': player,
				'reason': reason,
				'time': bantime
			},
			function(data){eval(data);}
		);
	}

	$(function(){
		$.contextMenu({
			selector: '.context-menu-one',
			callback: function(key, options) {
				var player = options.\$trigger.attr('id');
				playeraction(player, key);
			},
			items: {
				'ban': {name: 'Ban'},
				'separator': '-----',
				'kick': {name: 'Kick'},
				'separator2': '-----',
				'message': {name: 'Send Message'},
			}
		});
	});
	", CClientScript::POS_END
	);

}
endif;
?>

<div id="container">
	<?php if($info): ?>
	<h2>Server Details &laquo;<?php echo $info['name']; ?>&raquo;</h2>
	<?php if(!Yii::app()->user->isGuest): ?>
	<p class="text-success">
		<i class="icon-exclamation-sign"></i>
		<i>Right-click on a player to open the context menu</i>
	</p>
	<?php endif; ?>

	<div class="row-fluid">
		<div class="span7">
			<?php if(is_array($info['playersinfo']) && !empty($info['playersinfo'])): ?>
			<h5 class="text-center">Players</h5>
			<table class="table table-bordered" id="players">
				<thead>
					<th>
						Nickname
					</th>
					<th style="text-align: center">
						Score
					</th>
					<th style="text-align: center">
						Time
					</th>
				</thead>
				<tbody>
					<?php
					foreach($info['playersinfo'] as $player):?>
						<tr class="context-menu-one" id="<?php echo CHtml::encode($player['name'])?>">
							<td><?php echo CHtml::encode($player['name'])?></td>
							<td style="text-align: center"><?php echo CHtml::encode($player['score'])?></td>
							<td style="text-align: center"><?php echo function_exists('query_live') ? $player['time'] : Prefs::date2word(intval($player['time']), FALSE, TRUE)?></td>
						</tr>
					<?php endforeach;?>
				</tbody>
			</table>
			<?php else: ?>
			<div class="alert alert-error">No Players</div>
			<?php endif; ?>
		</div>
		<div class="span5">
			<h5 class="text-center">Information</h5>
			<table class="table table-bordered">
				<tr>
					<td style="text-align: center" colspan="2">
						<?php echo $info['mapimg']; ?>
					</td>
				</tr>
				<tr>
					<td class="bold">
						Address:
					</td>
					<td>
						 <?php
						 echo CHtml::link(
								 CHtml::encode($server->address),
								 'steam://connect/' . CHtml::encode($server->address)
							 );
						 ?>
					</td>
				</tr>
				<tr>
					<td class="bold">
						Map:
					</td>
					<td>
						 <?php echo CHtml::encode($info['map']); ?>
					</td>
				</tr>
				<tr>
					<td class="bold">
						Players:
					</td>
					<td>
						 <?php
						 echo CHtml::encode($info['players']) . '/' . CHtml::encode($info['playersmax']);
						 ?>
					</td>
				</tr>
				<?php if($info['nextmap']):?>
				<tr>
					<td class="bold">
						Next Map:
					</td>
					<td>
						 <?php echo CHtml::encode($info['nextmap']); ?>
					</td>
				</tr>
				<?php endif?>
				<?php if($info['timeleft']):?>
				<tr>
					<td class="bold">
						Time Left:
					</td>
					<td>
						 <?php echo CHtml::encode($info['timeleft']); ?>
					</td>
				</tr>
				<?php endif?>
				<?php if($info['contact']):?>
				<tr>
					<td class="bold">
						Contact:
					</td>
					<td>
						 <?php echo CHtml::encode($info['contact']); ?>
					</td>
				</tr>
				<?php endif?>
			</table>
		</div>
	</div>
	<?php else: ?>
	<h2>Server Details &laquo;<?php echo $server->hostname; ?>&raquo;</h2>
	<div class="alert alert-error">
		Server is not responding. It may be down or changing maps.
	</div>
	<?php endif; ?>
</div>