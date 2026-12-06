<?php
/**
 * Admin Center Controller
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

class AdminController   extends Controller
{

    public $layout='//layouts/main';

    public function filters()
    {
		return array(
			'accessControl',
			'postOnly + delete',
			'ajaxOnly + actions, version',
		);
    }

	public function actionVersion() {
		if(isset($_POST['version']))
			Yii::app ()->end(Prefs::getVersion());
		Yii::app ()->end('1');
	}


	/**
	 * Ban Reasons
	 * @throws CHttpException
	 */
	public function actionReasons()
	{
		// Permission check
		if(Yii::app()->user->isGuest)
			throw new CHttpException(403, "You do not have enough permissions");

		// Setting layout
		$this->layout = '//layouts/column2';

		// Displaying group details modal
		if(isset($_POST['groupid']))
		{
			$gid = intval($_POST['groupid']);

			// Selecting all reasons
			$reasons = Reasons::model()->findAll();

			// Selecting reason group by ID
			$group = ReasonsSet::model()->findByPk($gid);

			$js = CHtml::form('', 'post', array('id' => 'form' . $gid));

			$js .= "<table class=\"table table-bordered table-condensed\"><thead><tr><th colspan=3 style=\"vertical-align: middle\">Group Name ".CHtml::textField('groupname', $group->setname)."</th></tr><tr><th>Reason</th><th>Ban Length</th><th>Actions</th></thead><tbody>";

			foreach ($reasons as $reason)
			{
				$server = ReasonsToSet::model()->findByAttributes(array(
					'setid' => $gid,
					'reasonid' => $reason->id
				));

				$js .= "<tr id=\"reason{$reason->id}\">";
				$js .= "<td>";
				$js .= CHtml::encode($reason->reason);
				$js .= "</td>";
				$js .= "<td>";
				$js .= CHtml::encode($reason->static_bantime);
				$js .= "</td>";
				$js .= "<td>";
				$js .= CHtml::checkBox('active[]', $server !== NULL ? TRUE : FALSE, array('value' => $reason->id, 'id' => 'active' . $reason->id));
				$js .= "</td>";
				$js .= "</tr>";
			}

			$js .= "<tr><td colspan=3 style=\"text-align: center\">";
			$js .= CHtml::hiddenField('gid', $gid);
			$js .= CHtml::button('Save', array('class' => 'btn btn-primary save','onclick' => '$.post(\'\', $(\'#form'.$gid.'\').serialize(), function(data){eval(data);});'));
			$js .= "</td></tr>";
			$js .= "</tbody></table>";
			$js .= CHtml::endForm();

			Yii::app()->end("$('#loading').hide();$('.modal-header').html('<h2>Ban Reasons for group \"{$group->setname}\"</h2>');$('.modal-body').html('{$js}');$('#reasons-modal').modal('show');");
		}

		// Saving group details
		if(isset($_POST['active']))
		{
			//Yii::app()->end($_POST['gid']);
			// If no reasons selected
			if(empty($_POST['active']))
				Yii::app()->end("alert('Please select reasons!');");

			// If no group name entered
			if(empty($_POST['groupname']))
				Yii::app()->end("alert('Please enter the group name!');");

			// Looking for group
			$set = ReasonsSet::model()->findByPk($_POST['gid']);
			// If group not found, return error
			if($set === NULL)
				Yii::app()->end("alert('Error! Reason group with ID ".intval($_POST['gid'])." not found');");

			// If group name changed, update in DB and on page
			$other = "";
			if($_POST['groupname'] != $set->setname)
			{
				$set->setname = CHtml::encode ($_POST['groupname']);
				if($set->save())
					$other = "$('#rgroup{$_POST['gid']}').children('td:first').html('".CHtml::encode ($_POST['groupname'])."');";
				//Yii::app()->end(var_dump($set->errors()));
			}

			// Find and pre-delete all entries for this reason group
			if(ReasonsToSet::model()->findAllByAttributes(array('setid' => intval($_POST['gid']))))
				ReasonsToSet::model()->deleteAllByAttributes(array('setid' => intval($_POST['gid'])));

			// Loop and save new reasons for this group
			foreach($_POST['active'] as $r)
			{
				$rts = new ReasonsToSet;
				$rts->setid = intval($_POST['gid']);
				$rts->reasonid = intval($r);
				if($rts->save())
					$rts->unsetAttributes();
			}

			Yii::app()->end($other . "$('#reasons-modal').modal('hide');alert('Saved!');");
		}

		$this->render('reasons', array(
			'reasons' => new CActiveDataProvider('Reasons', array('criteria' => array('order' => '`static_bantime` DESC'))),
			'reasonsset' => new CActiveDataProvider('ReasonsSet')
		));
	}

	/**
	 * Ajax database actions (buttons on admin center home page)
	 * @throws CHttpException
	 */
	public function actionActions()
	{
		if(!Webadmins::checkAccess('prune_db'))
			throw new CHttpException(403, "You do not have enough permissions");

		switch ($_POST['action'])
		{
			case 'truncatebans':
				Yii::app()->db->createCommand()->truncateTable('{{bans}}');
				Yii::app()->end("$('#loading').hide();alert('Ban table cleared successfully');");

			case 'clearcache':
				$dir = ROOTPATH."/assets";
				self::removeDirRec($dir);
				Yii::app()->cache->flush();
				Yii::app()->end("$('#loading').hide();alert('Cache cleared');");

			case 'optimizedb':
				$query = Yii::app()->db->createCommand("SHOW TABLES FROM `" . Yii::app()->params['dbname']. "` LIKE '".Yii::app()->db->tablePrefix."%'")->queryAll();
				$tables = "";
				foreach($query as $tmp) {
					foreach ($tmp as $key=>$val)
						$tables.=($tables != "" ? "," : "")."`".$val."`";
				}
				$optimize = Yii::app()->db->createCommand("OPTIMIZE TABLES ".$tables)->query();
				$alert = $optimize ? "Database optimized" : "Optimization error";
				Yii::app()->end("$('#loading').hide();alert('". $alert."');");

			case 'optimizebanstable':
				//$query=mysql_query("SELECT ba.bid,ba.ban_created,ba.ban_length,se.timezone_fixx FROM ".$config->db_prefix."_bans as ba
				//			LEFT JOIN ".$config->db_prefix."_serverinfo AS se ON ba.server_ip=se.address WHERE ba.expired=0");
				$query = Yii::app()->db->createCommand()
						->select("ba.bid,ba.ban_created,ba.ban_length,se.timezone_fixx")
						->from('{{bans}} ba')
						->leftJoin("{{serverinfo}} se", "ba.server_ip=se.address")
						->where("ba.expired=0")->queryAll(true);

				$prunecount="";

				foreach($query as $tmp=>$val)
				{
					//foreach($tmp as $result=>$val)
					//{
						$prunecount.= $val;
					//}
				}

				//($result = $query) {
					//prune expired bans
					/*
					if(($result->ban_created + ($result->timezone_fixx * 60 * 60) + ($result->ban_length * 60)) < time() && $result->ban_length != "0") {
						$prunecount++;
						$prune_query = mysql_query("UPDATE `".$config->db_prefix."_bans` SET `expired`=1 WHERE `bid`=".$result->bid);
						$prune_query = mysql_query("INSERT INTO `".$config->db_prefix."_bans_edit` (`bid`,`edit_time`,`admin_nick`,`edit_reason`) VALUES (
										'".$result->bid."','".($result->ban_created + ($result->timezone_fixx * 60 * 60) + ($result->ban_length * 60))."','amxbans','Bantime expired')");
					}
					 *
					 */
					//$prunecount[] = $result;
				//}
				Yii::app()->end("$('#loading').hide();alert('". $prunecount['']."');");
		}
	}

	/**
	 * Add Online Ban
	 * @throws CHttpException
	 */
	public function actionAddbanonline()
	{
		if(!Webadmins::checkAccess('bans_add'))
			throw new CHttpException(403, "You do not have enough permissions");

		if(isset($_POST['sid']) && Yii::app()->request->isAjaxRequest)
		{
			$sid = intval($_POST['sid']);

			$server = Serverinfo::model()->findByPk($sid);
			
			$info = $server->getInfo();

			$js = "";

			if(!$info['players'])
				$js .= "<tr class=\"error\"><td colspan=\"7\">No Players</td></tr>";
			elseif(!$players = $server->getPlayersInfo())
				$js .= "<tr class=\"error\"><td colspan=\"7\">Error fetching info (check RCON password)</td></tr>";
			else {
				foreach($players as $key => $player)
				{
					$key = $key + 1;
					if(!$player) continue;
					$js .= "<tr>";
					$js .= "<td>".intval($key)."</td>";
					$js .= "<td>".CHtml::encode($player['nick'])."</td>";
					$js .= "<td>".CHtml::encode($player['steamid'])."</td>";
					$js .= "<td>".CHtml::encode($player['ip'])."</td>";
					$js .= "<td>".intval($player['userid'])."</td>";
					$js .= "<td>".CHtml::encode($player['playertype'])."</td>";
					$js .= "<td style=\"text-align: center\">";
					$js .= CHtml::link(
						"<i class=\"icon-remove\"></i>",
						"#",
						array(
							"onclick" => "playeraction('ban', ".intval($player['userid']).", {$sid})",
							"rel" => "tooltip",
							"title" => "Ban"
						)
					);
					$js .= "&nbsp";
					$js .= "&nbsp";
					$js .= "&nbsp";
					$js .= CHtml::link(
						"<i class=\"icon-warning-sign\"></i>",
						"#",
						array(
							"onclick" => "playeraction('kick', ".intval($player['userid']).", {$sid})",
							"rel" => "tooltip",
							"title" => "Kick"
						)
					);
					$js .= "</td>";
					$js .= "</tr>";
				}
			}

			Yii::app()->end("$('#loading').hide();$('#players').html('".$js."');");
		}

		$this->render('addbanonline', array(
			'servers'=>Serverinfo::model()->cache(600)->findAll(),
		));
	}

	/**
	 * Admin center home page
	 * @throws CHttpException
	 */
	public function actionIndex()
    {
		// If guest, throw exception
		if(Yii::app()->user->isGuest)
			throw new CHttpException(403, 'You do not have enough permissions');

        $this->render(
			'index',
			array(
				'sysinfo'=>array(
					// Total bans
					'bancount' => Bans::model()->cache(300)->count(),
					// Active Bans
					'activebans' => Bans::model()->cache(300)->count(),
					// Total files
					'filescount' => Files::model()->cache(300)->count(),
					// Total comments
					'commentscount' => Comments::model()->cache(300)->count()
				)
			)
		);
    }

	/**
	 * Manage Servers
	 * @throws CHttpException
	 */
    public function actionServers()
    {
		if(Yii::app()->user->isGuest)
			throw new CHttpException(403, 'You do not have enough permissions');

		$model=new Serverinfo('search');
		$model->unsetAttributes();
		if(isset($_GET['Serverinfo']))
			$model->attributes=$_GET['Serverinfo'];

        $servers=new CActiveDataProvider('Serverinfo', array(
			'pagination' => array(
				'pageSize' => Yii::app()->config->bans_per_page,
			))
		 );
        $this->render('servers',array(
			'servers'=>$servers,
			'model' => $model,
        ));
    }

	/**
	 * Site settings
	 * @throws CHttpException
	 */
	public function actionWebsettings()
	{
		// Checking user permissions
		if(!Webadmins::checkAccess('websettings_view'))
			throw new CHttpException(403, "You do not have enough permissions");

		// Fetching model
		$model =  Webconfig::getCfg();

		$themes = array();

		// Looking for theme folders in themes
		foreach(glob(ROOTPATH . '/themes/*') as $t)
		{
			$themes[basename($t)] = basename($t);
		}

		if(isset($_POST['Webconfig']))
		{
			if(!Webadmins::checkAccess('websettings_edit'))
				throw new CHttpException(403, "You do not have enough permissions");

			$model->attributes=$_POST['Webconfig'];
			if($model->save())
				$this->redirect(array('websettings'));
		}

		$this->render('websettings',array(
			'model'=>$model,
			'themes'=>$themes,
		));
	}

	/**
	 * Recursively deletes files and folders from folder $dir
	 * @param string $dir Name of the folder to recursively delete files and folders in
	 */
	private function removeDirRec($dir)
	{
		if ($objs = glob($dir."/*")) {
			foreach($objs as $obj) {
				if(basename($obj)=='.' || basename($obj)=='..')
					continue;
				if(is_dir($obj))
				{
					self::removeDirRec($obj);
					@rmdir($obj);
				}
				else
					@unlink($obj);
			}
		}
	}
}

?>
