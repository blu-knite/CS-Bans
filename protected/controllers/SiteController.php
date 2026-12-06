<?php
/**
 * Site Controller
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */
class SiteController extends Controller
{
	public $layout='//layouts/column1';
	public function actions()
	{
		return array(
			'captcha' => array(
				'class' => 'ext.kcaptcha.KCaptchaAction',
				'settings' => array()
			),
			'page'=>array(
				'class'=>'CViewAction',
			),
		);
	}

	/**
	 * Site home page
	 */
	public function actionIndex()
	{
		// Fetching 10 latest bans
		$dependecy = new CDbCacheDependency('SELECT MAX(`bid`) FROM {{bans}}');

		$bans = new CActiveDataProvider(Bans::model()->cache(300, $dependecy), array(
			'criteria' => array(
				'condition' => Yii::app()->config->auto_prune ? 'expired = 0' : null,
				'order' => 'bid DESC',
				'limit' => 10,
			),
			'pagination' => false,
		));

		$this->render('index',array(
			'bans' => $bans,
			'servers' => Serverinfo::model()->findAll(),
		));
	}

	/**
	 * Handling HTTP errors
	 */
	public function actionError()
	{
		if($error=Yii::app()->errorHandler->error)
		{
			if(Yii::app()->request->isAjaxRequest)
				echo $error['message'];
			else
				$this->render('error', $error);
		}
	}

	/**
	 * Login page
	 */
	public function actionLogin()
	{
            if(!Yii::app()->user->isGuest)
                $this->redirect (array('/site/index'));

            $model=new LoginForm;

            // If AJAX request
            if(isset($_POST['ajax']) && $_POST['ajax']==='login-form')
            {
                    echo CActiveForm::validate($model);
                    Yii::app()->end();
            }

            // Collecting input data
            if(isset($_POST['LoginForm']))
            {
                    $model->attributes=$_POST['LoginForm'];
                    // Validate data, if correct redirect to previous page
                    if($model->validate() && $model->login())
                            $this->redirect(Yii::app()->request->urlReferrer);
            }
            // Rendering form
            $this->render('login',array('model'=>$model));
	}

	/**
	 * Logout
	 */
	public function actionLogout()
	{
		Yii::app()->user->logout();
		$this->redirect(Yii::app()->homeUrl);
	}

	public function actionInstall() {

		if(Yii::app()->db->username) {
			throw new CHttpException(404, 'System is already installed');
		}

		define('NOREDIRECT', TRUE);

		// Requirements list
		$minPhp = '5.3';

		$testFunc = array(
			'chmod',
			'mkdir',
			'copy',
		);
		$disFunc = explode(',', ini_get('disable_functions'));

		$testExt = array(
			'pdo',
			'pdo_mysql',
			'gd',
			'mbstring',
			'ctype', // ?
		);

		$confFile = __DIR__ . '/../../include/db.config.inc.php';
		$assetDir = __DIR__ . '/../../assets';
		$runtimeDir = __DIR__ . '/../runtime';

		// Testing DB connection
		if(Yii::app()->request->isAjaxRequest) {

			$form = new InstallForm('test');

			$form->attributes = $_POST['InstallForm'];

			$conn = $form->testConnect();

			if($conn !== TRUE) {
				Yii::app()->end('<span class="text-error">'.$conn.'</span>');
			}

			Yii::app()->end('<span class="text-success">Connection established</span>');
		}

		$error = array();

		// Checking requirements
		if (version_compare(PHP_VERSION, $minPhp, '<')) {
			$error[] = 'Your PHP version is below the recommended version';
		}

		foreach($testFunc AS $func) {
			if(!function_exists($func) || in_array($func, $disFunc)) {
				$error[] = "Function unavailable {$func}";
			}
		}

		foreach($testExt AS $ext) {
			if(!extension_loaded($ext)) {
				$error[] = "Extension unavailable {$ext}";
			}
		}
        touch($confFile);
		if(!file_exists($confFile)) {
            $error[] = 'Insufficient permissions to write to config file';
		}
        @unlink($confFile);
		if(!is_writable($assetDir)) {
			if(!chmod($assetDir, 0777)) {
				exit('Insufficient permissions to write to /assets folder');
			}
		}
		if(!is_writable($runtimeDir)) {
			if(!chmod($runtimeDir, 0777)) {
				exit('Insufficient permissions to write to /protected/runtime folder');
			}
		}

		$form = new InstallForm();
		$success = FALSE;

		// POST request? No errors? Install!
		if(!count($error) && Yii::app()->request->isPostRequest) {

			$form->attributes = $_POST['InstallForm'];
			if($form->validate()) {

				$res = $form->installDB();
				if($res !== TRUE) {
					$form->addError('', $res);
				}
				else {
					$success = TRUE;
				}
			}
		}

		$this->render('install', array(
			'form' => $form,
			'error' => $error,
			'success' => $success,
		));
	}

	public function actionUpdate() {

		if(Yii::app()->user->isGuest) {
			throw new CHttpException(403, 'Access denied');
		}

		$info = Yii::app()->db->createCommand('SELECT `start_page` FROM {{webconfig}}')->queryAll();

		if($info[0]['start_page'] === '/site/index') {

			throw new CHttpException(404, 'No updates available');
		}

		if(isset($_POST['license'])) {

			$file = __DIR__ . '/../data/update.sql';
			$cmd = explode(';', file_get_contents($file));
			//if(!count($cmd)) return FALSE;

			try {
				foreach($cmd AS $sql) {

					$sql = trim($sql);
					if(!$sql) continue;

					Yii::app()->db->createCommand(str_replace('%prefix%_', Yii::app()->db->tablePrefix, $sql))->execute();
				}
				Yii::app()->cache->flush();
			}
			catch(Exception $e) {
				$this->render('/site/error', array(
					'code' => '',
					'message' => 'An error occurred: ' . $e->getMessage(),
				));
				Yii::app()->end();
			}
		}

		$this->render('update');
	}

	public function actionLicense() {

		$this->render('license');
	}

}
