<?php
/**
 * Web admins controller
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */
class WebadminsController extends Controller
{
	public $layout='//layouts/column2';
	public function filters()
	{
		return array(
			'accessControl',
			'postOnly + delete',
		);
	}

	/**
	 * View specific admin
	 * @param integer $id Admin ID
	 */
	public function actionView($id)
	{
		// Checking permissions
		if(!Webadmins::checkAccess('webadmins_view'))
			throw new CHttpException(403, "You do not have enough permissions");

		$this->render('view',array(
			'model'=>$this->loadModel($id),
		));
	}

	/**
	 * Adding web admin
	 */
	public function actionCreate()
	{
		// Checking permissions
		if(!Webadmins::checkAccess('webadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");

		$model=new Webadmins;

		$this->performAjaxValidation($model);

		if(isset($_POST['Webadmins']))
		{
			$model->attributes=$_POST['Webadmins'];
			if($model->save())
				$this->redirect(array('admin'));
		}

		$this->render('create',array(
			'model'=>$model,
		));
	}

	/**
	 * Edit веб админа
	 * @param integer $id Web admin ID
	 */
	public function actionUpdate($id)
	{
		// Checking permissions
		if(!Webadmins::checkAccess('webadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");
		
		$model=$this->loadModel($id);

		// AJAX form validation
		$this->performAjaxValidation($model);

		if(isset($_POST['Webadmins']))
		{
			$model->attributes=$_POST['Webadmins'];
			if($model->save())
				$this->redirect(array('admin'));
		}

		$this->render('update',array(
			'model'=>$model,

		));
	}

	/**
	 * @param integer $id Web admin ID
	 */
	public function actionDelete($id)
	{
		// Checking permissions
		if(!Webadmins::checkAccess('webadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");
		
		$this->loadModel($id)->delete();

		// If not AJAX request, redirect
		if(!isset($_GET['ajax']))
			$this->redirect(isset($_POST['returnUrl']) ? $_POST['returnUrl'] : array('admin'));
	}

	/**
	 * Manage Web Admins
	 */
	public function actionAdmin()
	{
		// Checking permissions
		if(!Webadmins::checkAccess('webadmins_edit'))
			throw new CHttpException(403, "You do not have enough permissions");
		
		$model=new Webadmins('search');
		$model->unsetAttributes();
		if(isset($_GET['Webadmins']))
			$model->attributes=$_GET['Webadmins'];

		$this->render('admin',array(
			'model'=>$model,
		));
	}

	public function loadModel($id)
	{
		$model=Webadmins::model()->findByPk($id);
		if($model===null)
			throw new CHttpException(404,'The requested page does not exist.');
		return $model;
	}

	protected function performAjaxValidation($model)
	{
		if(isset($_POST['ajax']) && $_POST['ajax']==='webadmins-form')
		{
			echo CActiveForm::validate($model);
			Yii::app()->end();
		}
	}
}
