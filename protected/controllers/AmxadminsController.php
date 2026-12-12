<?php
/**
 * Server admins controller
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */
class AmxadminsController extends Controller
{
	public $layout='//layouts/column2';

	public function filters()
	{
		return array(
			//'accessControl',
			'postOnly + delete',
		);
	}

	// Assign Admins
	public function actionAdminsonservers()
	{
		// Permission check
		if(!Webadmins::checkAccess('amxadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");

		$this->layout = '//layouts/main';

		// Saving admin parameters
		if(Yii::app()->request->isAjaxRequest && isset($_POST['sid']) && isset($_POST['aid'])) {

			$exit = "alert('Error');";

			if(isset($_POST['active'])) {

				if(!empty($_POST['customflags']) && !preg_match('#^([a-z]+)$#', $_POST['customflags']))
					Yii::app()->end("alert('Error! Flags must contain only Latin alphabet letters');");

				$adm = AdminsServers::model()->findByAttributes(array(
					'admin_id' => $_POST['aid'],
					'server_id' => $_POST['sid'],
				));

				if($adm === NULL) {
					$adm = new AdminsServers;
					$adm->admin_id = $_POST['aid'];
					$adm->server_id = $_POST['sid'];
				}

				$adm->flags = isset($_POST['customflags']) ? str_split($_POST['customflags']) : array();
				$adm->use_static_bantime = $_POST['staticbantime'];

				if($adm->save()) {
					$exit = "alert('Saved');";
				}
			}
			else {

				$admin = Amxadmins::model()->findByPk($_POST['aid']);

				$res = AdminsServers::model()->deleteAllByAttributes(array(
					'admin_id' => $_POST['aid'],
					'server_id' => $_POST['sid'],
				));

				if($res)
				{
					$hash = crc32($admin->steamid);
					$exit = "alert('Deleted'); $('.input{$hash}').hide();";
				}
			}

			Yii::app()->end($exit);
		}

		// Display admins for this server
		elseif(Yii::app()->request->isAjaxRequest && isset($_POST['sid']) && is_numeric($_POST['sid']))
		{
			$sid = $_POST['sid'];
			$admins = Amxadmins::model()->sort()->findAll();
			$server = Serverinfo::model()->findByPk($sid);

			// Admin table header
			$js = "<table class=\"table table-bordered table-stripped\"><thead><tr class=\"info\"><th colspan=5>{$server->hostname}</th></tr></tr><tr><th>Nickname</th><th>Steam/IP/Nickname</th><th>Additional Flags</th><th>Set ban time</th><th>On</th><th>Save</th></thead><tbody>";

			foreach($admins as $admin)
			{
				$customflags = NULL;
				$staticbantime = NULL;
				$active = NULL;
				$link = NULL;
				$checked = FALSE;
				$display = 'display: none';
				$name1 = NULL;
				$name2 = NULL;
				$class = $admin->expired && $admin->expired <= time() ? ' class="error"' : '';

				$s = AdminsServers::model()->findByAttributes(array(
					'admin_id' => $admin->id,
					'server_id' => $sid
				));

				if($s !== NULL)
				{
					$checked = TRUE;
					$display = NULL;
					$name1 = $s->custom_flags;
					$name2 = $s->use_static_bantime;
				}

				$customflags = CHtml::textField(
					'customflags',
					$name1,
					array(
						'class' => 'input' . $admin->id,
						'style' => $display
					)
				);

				$staticbantime = CHtml::dropDownList(
					'staticbantime',
					$name2,
					array('no' => 'No', 'yes' => 'Yes'),
					array(
						'class' => 'input' . $admin->id,
						'style' => $display
					)
				);

				$link = CHtml::link(
					'<i class="icon-ok-sign"></i>',
					'#',
					array(
						//'onclick' => '$.post("", $("#form' . $admin->id . '").serialize(), function(data){ eval(data); }); return false;',
						'onclick' => '$.post("", $("#tr' . $admin->id . ' input, #tr' . $admin->id . ' select").serialize(), function(data){ eval(data); }); return false;',
						'rel' => 'tooltip',
						'title' => 'Save'
					)
				);

				$js .= "<tr id='tr" . $admin->id . "'{$class}>";
				$js .= CHtml::form('', 'post', array('id' => 'form' . $admin->id));
				$js .= "<td id=\"nickname\">" . CHtml::encode($admin->nickname) . '</td>';
				$js .= "<td id=\"\">{$admin->steamid}</td>";
				$js .= "<td id=\"customflags\">{$customflags}</td>";
				$js .= "<td id=\"staticbantime\">{$staticbantime}</td>";
				$js .= "<td style=\"text-align: center; vertical-alifn: middle\">".
						CHtml::checkBox(
							'active',
							$checked,
							array(
								'id' => 'active' . $admin->id,
								'onclick' => 'checkaccess("'.$admin->id.'");'
							)
						).
						"</td>";
				$js .= "<td style=\"text-align: center; vertical-alifn: middle\">{$link}</td>";
				$js .= CHtml::hiddenField('aid', $admin->id);
				$js .= CHtml::hiddenField('sid', $sid);
				$js .= CHtml::endForm();
				$js .= "</tr>";
			}

			$js .= '</tbody></table>';
			Yii::app()->end($js);
		}

		$this->render('adminsonservers', array('servers'=>Serverinfo::model()->cache(600)->findAll(),));
	}

	/**
	 * Admin details.
	 */
	public function actionView($id=NULL)
	{
		if(!Yii::app()->request->isAjaxRequest && $id !== NULL)
		{
			// Permission check
			if(!Webadmins::checkAccess('amxadmins_edit'))
				throw new CHttpException(403, "You do not have enough permissions");

			$model = $this->loadmodel($id);
			$this->render('view', array('model' => $model));
			Yii::app()->end();
		}

		$model = Amxadmins::model()->with('servers')->findByPk($_POST['aid']);
		if($model === null)
		{
			Yii::app()->end("alert('Error!')");
		}

		$steam = '';

		// If admin SteamID validates, fetch info from Valve
		if(Prefs::validate_value($model->steamid))
		{
			$steamXmlUrl = Prefs::steam_convert($model->steamid, false, true);
		if($steamXmlUrl && ($url = @file_get_contents($steamXmlUrl)))
			{
				$xmlres = simplexml_load_string($url);
				$steam = CHtml::image($xmlres->avatarIcon) . " " . CHtml::link(
					$xmlres->steamID,
					"http://steamcommunity.com/profiles/" . $xmlres->steamID64,
					array(
						"target" => "_blank",
						"rel" => "tooltip",
						"title" => "View profile"
					)
				);
			}
		}

		$servers = '';

		// Display servers if admin has any
		if($model->servers)
		{
			foreach($model->servers as $server)
			{
				if(!$server->hostname) continue;
				$servers .= CHtml::link(
					$server->hostname,
					Yii::app()->createUrl(
						'/serverinfo/view',
						array(
							'id' => intval($server->id)
						)
					),
					array(
						'target' => '_blank'
					)
				)."<br>";
			}
		}

		// Building admin info table
		$info = "<table class=\"table table-bordered\">";
		$info .= "<tr>";
		$info .= "<td><b>Nickname</b></td>";
		$info .= "<td>".CHtml::encode($model->nickname)."</td>";
		$info .= "</tr><tr>";
		$info .= "<td><b>Contacts</b></td>";
		$info .= "<td>" . ($model->icq ? CHtml::image("//icq-rus.com/icq/3/".$model->icq.".gif"). " " . $model->icq : 'Not set') . "</td>";
		$info .= "</tr><tr>";
		$info .= "<td><b>Access</b></td>";
		$info .= "<td>".$model->access."</td>";
		$info .= "</tr><tr>";
		$info .= "<td><b>Added</b></td>";
		$info .= "<td>".date("d.m.Y - H:i:s", $model->created)."</td>";
		$info .= "</tr><tr>";
		$info .= "<td><b>Expires</b></td>";
		$info .= "<td>" . ($model->expired != 0 ? date("d.m.Y - H:i:s", $model->expired) : "Never") . "</td>";
		$info .= "</tr>";
		$info .= "</table>";
		$js  = "$('#adminInfo').html('".$info."');";
		$js .= "$('#adminSteam').html('".($steam ? $steam : '<i>Information not available</i>')."');";
		$js .= "$('#adminServers').html('".($model->servers ? $servers : '<i>Information not available</i>')."');";
		$js .= "$('#loading').hide();";
		$js .= "$('#adminDetail').modal('show');";
		// Displaying info
		Yii::app()->end($js);
	}

	/**
	 * Add нового админа
	 */
	public function actionCreate()
	{
		if(!Webadmins::checkAccess('amxadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model=new Amxadmins;

		// Ajax form validation
		$this->performAjaxValidation($model);

		if(isset($_POST['Amxadmins']))
		{
			$model->attributes=$_POST['Amxadmins'];

			if(isset($_POST['Webadmins']) && $model->validate())
			{
				$wa = new Webadmins;
				$wa->attributes = $_POST['Webadmins'];
				$wa->username = $_POST['Amxadmins']['nickname'];
				$wa->save();
			}

			if($model->save())
				$this->redirect(array('admin'));
		}

		$this->render('create',array(
			'model'=>$model,
		));
	}

	/**
	 * Edit Admin
	 * @param integer $id Admin ID
	 */
	public function actionUpdate($id)
	{
		if(!Webadmins::checkAccess('amxadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model=$this->loadModel($id);

		// Ajax form validation
		$this->performAjaxValidation($model);

		if(isset($_POST['Amxadmins']))
		{
			$model->attributes=$_POST['Amxadmins'];
			if($model->save())
				$this->redirect(array('admin'));
		}

		$this->render('update',array(
			'model'=>$model,
		));
	}

	/**
	 * Deletion админа
	 * @param integer $id Admin ID
	 */
	public function actionDelete($id)
	{
		if(!Webadmins::checkAccess('amxadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");

		$this->loadModel($id)->delete();

		// If not AJAX request, redirect
		if(!isset($_GET['ajax']))
			$this->redirect(isset($_POST['returnUrl']) ? $_POST['returnUrl'] : array('admin'));
	}

	/**
	 * Home server admins page
	 */
	public function actionIndex()
	{
		$this->layout='//layouts/column1';

		// Fetching admins via data provider
		$dependecy = new CDbCacheDependency('SELECT MAX(`created`), MAX(`expired`) FROM {{amxadmins}}');

		$admins=new CActiveDataProvider(Amxadmins::model()->cache(300, $dependecy), array(
			'criteria'=>array(
				// Displaying only permitted admins
				'condition' => "`ashow`=1 AND (`expired` = 0 OR `expired` > UNIX_TIMESTAMP())",
				'order' => '`expired` DESC, `nickname` ASC',
			),
			'pagination' => array(
				'pageSize' => Yii::app()->config->bans_per_page,

			)
		));
		//$servers = new CActiveDataProvider('Serverinfo');
		$this->render('index',array(
			'admins'=>$admins,
			//'servers'=>$servers,
		));
	}

	/**
	 * Manage Server Admins
	 */
	public function actionAdmin()
	{
		if(!Webadmins::checkAccess('amxadmins_view'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model=new Amxadmins('search');
		$model->unsetAttributes();
		if(isset($_GET['Amxadmins']))
			$model->attributes=$_GET['Amxadmins'];

		$this->render('admin',array(
			'model'=>$model,
			'admins'=>$model->search(array('bt', 'bst'), true, null, true),
		));
	}

	/**
	 * Manage VIP, Premium and Premium Admin accounts.
	 * Premium Admin is intentionally also retained in the main Admins list.
	 */
	public function actionVip()
	{
		if(!Webadmins::checkAccess('amxadmins_view'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model = new Amxadmins('search');
		$model->unsetAttributes();

		if(isset($_GET['Amxadmins']))
			$model->attributes = $_GET['Amxadmins'];

		$this->render('vip', array(
			'model' => $model,
			'admins' => $model->search(array(
				'bt',                 // VIP
				'bst',                // Premium
				'bcdeijqrstu',        // Premium Admin
			)),
		));
	}


	/**
	 * Manage player nickname registrations.
	 * Only exact access='b' and flags='a' accounts are displayed.
	 */
	public function actionPlayers()
	{
		if(!Webadmins::checkAccess('amxadmins_view'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model = new Amxadmins('search');
		$model->unsetAttributes();

		if(isset($_GET['Amxadmins']))
			$model->attributes = $_GET['Amxadmins'];

		$this->render('players', array(
			'model' => $model,
			'players' => $model->search(array('b'), false, 'a'),
		));
	}


	/**
	 * Admin activity report using HLStats connection data.
	 */
	public function actionActivity()
	{
		// Permission check intentionally omitted for the Admin Activity page only.
		$this->layout = '//layouts/column2';

		$users = array();
		$error = null;
		$hlstatsDb = Yii::app()->hlstatsDb;
		$prefix = Yii::app()->params['hlstatsTablePrefix'];

		// Table names come from configuration; allow only safe identifier characters.
		if(!preg_match('/^[a-zA-Z0-9_]*$/', $prefix))
			throw new CHttpException(500, 'Invalid HLStats table prefix configuration.');

		try {
			if(!$hlstatsDb->getActive())
				$hlstatsDb->setActive(true);

			$admins = Yii::app()->db->createCommand()
				->select('nickname, steamid')
				->from('{{amxadmins}}')
				->queryAll();

			foreach($admins as $admin) {
				$steamid = $admin['steamid'];
				$nickname = $admin['nickname'];
				$cleanSteamId = preg_replace('/^STEAM_\\d+:/i', '', $steamid);
				$player = null;

				// First match by the SteamID suffix, as in the original tracker.
				if($cleanSteamId !== '') {
					$sql = "
						SELECT p.connection_time,
							(SELECT DATE_FORMAT(eventTime, '%Y-%m-%d %H:%i:%s')
							 FROM `{$prefix}Events_Connects`
							 WHERE playerId = p.playerId
							 ORDER BY eventTime DESC LIMIT 1) AS last_connect
						FROM `{$prefix}Players` p
						JOIN `{$prefix}PlayerUniqueIds` pu ON p.playerId = pu.playerId
						WHERE pu.uniqueId LIKE CONCAT('%', :steamid)
						LIMIT 1";
					$player = $hlstatsDb->createCommand($sql)
						->queryRow(true, array(':steamid' => $cleanSteamId));
				}

				// If SteamID matching fails, fall back to the administrator nickname.
				if(!$player) {
					$sql = "
						SELECT p.connection_time,
							(SELECT DATE_FORMAT(eventTime, '%Y-%m-%d %H:%i:%s')
							 FROM `{$prefix}Events_Connects`
							 WHERE playerId = p.playerId
							 ORDER BY eventTime DESC LIMIT 1) AS last_connect
						FROM `{$prefix}Players` p
						WHERE p.lastName LIKE CONCAT('%', :nickname, '%')
						LIMIT 1";
					$player = $hlstatsDb->createCommand($sql)
						->queryRow(true, array(':nickname' => $nickname));
				}

				$users[] = array(
					'nickname' => $nickname,
					'steamid' => $steamid,
					'connection_time' => $player ? (int)$player['connection_time'] : 0,
					'last_connect' => ($player && $player['last_connect']) ? $player['last_connect'] : 'Never',
				);
			}

			usort($users, function($a, $b) {
				return $b['connection_time'] - $a['connection_time'];
			});
		}
		catch(Exception $e) {
			Yii::log('HLStats activity report failed: ' . $e->getMessage(), CLogger::LEVEL_ERROR);
			$error = 'Unable to load HLStats activity data. Check the HLStats database settings and table prefix in include/db.config.inc.php.';
		}
		finally {
			if($hlstatsDb->getActive())
				$hlstatsDb->setActive(false);
		}

		$this->render('activity', array(
			'users' => $users,
			'error' => $error,
		));
	}

	/**
	 * Loading model by ID
	 * If not found, throw exception
	 * @param integer Admin ID
	 */
	public function loadModel($id)
	{
		$model=Amxadmins::model()->findByPk($id);
		if($model===null)
			throw new CHttpException(404,'The requested page does not exist.');
		return $model;
	}

	/**
	 * AJAX проверка формы
	 */
	protected function performAjaxValidation($model, $id='amxadmins-form')
	{
		if(isset($_POST['ajax']) && $_POST['ajax']===$id)
		{
			echo CActiveForm::validate($model);
			Yii::app()->end();
		}
	}
}
