<?php
/**
 * Ban Controller
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */
class BansController extends Controller
{
	public $layout='//layouts/column1';

	public function filters()
	{
		return array(
			'accessControl',
			'postOnly + delete',
			'ajaxOnly + bandetail, unban'
		);
	}

	public function actions(){
        return array(
            'captcha'=>array(
                'class'=>'CCaptchaAction',
            ),
        );
    }

	public function actionUnban($id)
	{
		$model = $this->loadModel($id);

		// Permission check
		if (!Webadmins::checkAccess('bans_unban', $model->admin_nick)) {
            throw new CHttpException(403, "You do not have enough permissions");
        }

        $model->ban_length = '-1';
		$model->expired = 1;

		if ($model->save(FALSE)) {
            Yii::app()->end('Player has been unbanned');
        }

        Yii::app ()->end(CHtml::errorSummary($model));
	}

	/**
	 * Display ban details
	 * @param integer $id Ban ID
	 */
	public function actionView($id)
	{
		// Loading comments and files
		$files = new Files;
		//$this->performAjaxValidation($files);
		$files->unsetAttributes();
		$comments = new Comments;
		$comments->unsetAttributes();

		// Loading bans
		$model=Bans::model()->with('admin')->findByPk($id);
		if ($model === null) {
            throw new CHttpException(404, 'The requested page does not exist.');
        }
		$geo = false;
		// Checking IP view permission
		$ipaccess = Webadmins::checkAccess('ip_view');
		if($ipaccess) {
            $cacheKey = "PLAYER_IP_{$model->player_ip}_";
            $geo = Yii::app()->cache->get($cacheKey);
            if (!$geo) {
                $geo = array(
                    'city' => 'N/A',
                    'region' => 'Undefined',
                    'country' => 'Undefined',
                    'lat' => 0,
                    'lng' => 0,
                );

                // Context with 3 second timeout to prevent page hanging
                $context = stream_context_create(array(
                    'http' =>
                        array(
                            'timeout' => 3,
                        )
                ));

                $get = @file_get_contents("http://ip-api.com/json/$model->player_ip?lang=en&fields=status,message,country,regionName,city,district,lat,lon,query",
                    false, $context);
                if($get && is_string($get)) {
                    $json = @json_decode($get, true);
                    if (is_array($json) && json_last_error() === JSON_ERROR_NONE) {
                        $geo = array(
                            'city'    => isset($json['city'])       ? $json['city']       : 'N/A',
                            'region'  => isset($json['regionName']) ? $json['regionName'] : 'N/A',
                            'country' => isset($json['country'])    ? $json['country']    : 'N/A',
                            'lat'     => isset($json['lat'])        ? $json['lat']        : 0,
                            'lng'     => isset($json['lon'])        ? $json['lon']        : 0,
                        );
                    }
                }
                Yii::app()->cache->set($cacheKey, $geo, 86400);
            }
		}

		// Adding file
		if(isset($_POST['Files']) && !empty($_POST['Files']['name'])) {
			// Setting attributes
			$files->attributes = $_POST['Files'];
			$files->bid = intval($id);
			$files->save();
			$this->refresh();
		}

		// Adding comment
		if(isset($_POST['Comments'])) {
			//exit(print_r($_POST['Comments']));
			$comments->attributes = $_POST['Comments'];
			$comments->bid = $id;
			if ($comments->save()) {
                $this->refresh();
            }
        }

		// Fetching comments
		$c = new CActiveDataProvider($comments, array(
			'criteria' => array(
				'condition' => 'bid = :bid',
				'params' => array(
					':bid' => $id
				),
			),
		));

		// Fetching files
		$f = new CActiveDataProvider(Files::model(), array(
			'criteria' => array(
				'condition' => 'bid = :bid',
				'params' => array(
					':bid' => $id
				),
			),
		));

		// Ban History
		$history = new CActiveDataProvider('Bans', array(
			'criteria' => array(
				'condition' => '`bid` <> :hbid AND (`player_ip` = :hip OR `player_id` = :hid)',
				'params' => array(
					':hbid' => $id,
					':hip' => $model->player_ip,
					':hid' => $model->player_id
				),
			),
			'pagination' => array(
				'pageSize' => 5
			)
		));

		// Rendering view
		$this->render('view',array(
			'geo' => $geo,
			'ipaccess' => $ipaccess,
			'model'=>$model,
			'files' => $files,
			'comments'=> $comments,
			'f' => $f,
			'c' => $c,
			'history' => $history
		));
	}

	/**
	 * Add Ban
	 */
	public function actionCreate()
	{
		// Permission check
		if (!Webadmins::checkAccess('bans_add')) {
            throw new CHttpException(403, "You do not have enough permissions");
        }

        $model=new Bans;

		// Ajax form validation
		$this->performAjaxValidation($model);

		if(isset($_POST['Bans'])) {
			$model->attributes=$_POST['Bans'];
			$model->admin_nick = 'Web';
			$model->server_name = 'Banned from website';
			if ($model->save()) {
                $this->redirect(array('view', 'id' => $model->bid));
            }
        }

		$this->render('create',array(
			'model'=>$model,
		));
	}

	/**
	 * Edit бан
	 * @param integer $id Ban ID
	 */
	public function actionUpdate($id)
	{
		$model=$this->loadModel($id);

		// Permission check
		if (!Webadmins::checkAccess('bans_edit', $model->admin_nick)) {
            throw new CHttpException(403, "You do not have enough permissions");
        }

        // Ajax form validation
		// $this->performAjaxValidation($model);

		// Saving form
		if(isset($_POST['Bans'])) {
			$model->attributes=$_POST['Bans'];
			if(isset($_POST['selfreasoncheckbox']) && isset($_POST['self_ban_reason'])) {
				$model->ban_reason = $_POST['self_ban_reason'];
			}
			if ($model->save()) {
                $this->redirect(array('view', 'id' => $model->bid));
            }
        }

		$this->render('update',array(
			'model'=>$model,
		));
	}

	/**
	 * Deleting ban
	 * @param integer $id Ban ID
	 */
	public function actionDelete($id)
	{
		$model = $this->loadModel($id);

		// Permission check
		if (!Webadmins::checkAccess('bans_delete', $model->admin_nick)) {
            throw new CHttpException(403, "You do not have enough permissions");
        }

        $model->delete();
		// If not AJAX request, redirect
		if (!isset($_GET['ajax'])) {
            $this->redirect(isset($_POST['returnUrl']) ? $_POST['returnUrl'] : array('admin'));
        }
    }

	/**
	 * Display all bans
	 */
	public function actionIndex()
	{
		if(Yii::app()->request->isAjaxRequest && isset($_POST['server'])) {
			if($_POST['server'] == 0) {
				Yii::app()->end('$("#Bans_admin_nick").html("<option value=\"0\">Not selected</option>");');
			}
			$amxadmins = Amxadmins::model()->with('servers')->findAll('`address` = :addr', array(':addr' => $_POST['server']));

			$js = "<option>Any admin</option>";
			foreach($amxadmins as $admin) {
				$js .= "<option value=\"{$admin->steamid}\">{$admin->nickname}</option>";
			}

			Yii::app()->end("$('#Bans_admin_nick').html('{$js}')");
		}

		$model=new Bans('search');
		$model->unsetAttributes();
		if (isset($_GET['Bans'])) {
            $model->attributes = $_GET['Bans'];
        }

        $select = "((ban_created+(ban_length*60)) > UNIX_TIMESTAMP() OR ban_length = 0) AND `expired` = 0";

		$dataProvider=new CActiveDataProvider('Bans', array(
			'criteria'=>array(
				'condition' => Yii::app()->config->auto_prune
					?
				$select
					:
				null,
				'order' => '`ban_created` DESC',
            ),
			'pagination' => array(
				'pageSize' =>  Yii::app()->config->bans_per_page,

			),)
		 );

		// Check if visitor IP is in active bans
		$check = Bans::model()->count(
			"`player_ip` = :ip AND " . $select,
			array(
				':ip'=> Prefs::getRealIp(),
			)
		);
		$this->render('index',array(
			'dataProvider'=>$dataProvider,
			'model'=>$model,
			'check' => $check > 0 ? true : false,
		));

	}

	/**
	 * Ban management
	 */
	public function actionAdmin()
	{
		if (Yii::app()->user->isGuest) {
            throw new CHttpException(403, "You do not have enough permissions");
        }

        $model=new Bans('search');
		$model->unsetAttributes();
		if (isset($_GET['Bans'])) {
            $model->attributes = $_GET['Bans'];
        }

        $this->render('admin',array(
			'model'=>$model,
		));
	}

	/**
	 * Display ban data in modal
	 */
	public function actionBandetail()
	{
		if(is_numeric($_POST['bid']))
		{
			$model = Bans::model()->with('admin')->findByPk($_POST['bid']);
			if($model === null)
			{
				Yii::app()->end('alert("Error!")');
			}
			$js = "$('#bandetail-nick').html('" .  CHtml::encode($model->player_nick) . "');";
			$js .= "$('#bandetail-steam').html('" . $model->player_id . "');";
			$js .= "$('#bandetail-steamcommynity').html('" . Prefs::steam_convert($model->player_id, true) . "');";
			$js .= "$('#bandetail-ip').html('" . (Webadmins::checkAccess('ip_view') ? $model->player_ip : 'Hidden') . "');";
			$js .= "$('#bandetail-type').html('" . Prefs::getBanType($model->ban_type) . "');";
			$js .= "$('#bandetail-reason').html('" . $model->ban_reason . "');";
			$js .= "$('#bandetail-datetime').html('" . date('d.m.y - H:i:s',$model->ban_created) . "');";
			$js .= "$('#bandetail-expired').html('" . ($model->ban_length == '-1'
					?
				'Unbanned'
					:
				Prefs::date2word($model->ban_length) .
				($model->expired == 1 ? ' (expired)' : '')) . "');";
			$js .= "$('#bandetail-admin').html('" . $model->adminName . "');";
			$js .= "$('#bandetail-server').html('" . CHtml::encode($model->server_name) . "');";
			$js .= "$('#bandetail-kicks').html('" . $model->ban_kicks . "');";
			$js .= "$('#loading').hide();";
			$js .= "$('#viewban').attr({'href': '".Yii::app()->urlManager->createUrl('/bans/view', array('id' => $_POST['bid']))."'});";
			$js .= "$('#BanDetail').modal('show');";
			echo $js;
		}
		Yii::app()->end();
	}

	public function actionMotd($sid, $adm = 0, $lang = 'ru')
	{
		$this->layout = FALSE;

		$sid = (int)substr( $sid, 1 );

		$model = Bans::model()->findByPk($sid);
		if ($model === null) {
            Yii::app()->end('Error!');
        }

        $this->render('motd', array(
			'model'=>$model,
			'show_admin' => $adm == 1 ? TRUE : FALSE
		));
	}

	/**
	 * Loading model by ID
	 * @param integer Ban ID
	 */
	public function loadModel($id)
	{
		$model=Bans::model()->findByPk($id);
		if ($model === null) {
            throw new CHttpException(404, 'The requested page does not exist.');
        }
        return $model;
	}

	/**
	 * Ajax form validation
	 */
	protected function performAjaxValidation($model)
	{
		if(isset($_POST['ajax']) && $_POST['ajax']==='bans-form') {
			echo CActiveForm::validate($model);
			Yii::app()->end();
		}
	}
}
