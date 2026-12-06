<?php
/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

/**
 * Modель для таблицы "{{webadmins}}".
 *
 * Available table fields '{{webadmins}}':
 * @property integer $id Web admin ID
 * @property string $username Login
 * @property string $password Password
 * @property integer $level Level
 * @property string $logcode Auth code
 * @property string $email Email
 * @property integer $last_action Last visit
 * @property integer $try Attempt count
 */
class Webadmins extends CActiveRecord
{
	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{webadmins}}';
	}

	public function rules()
	{
		return array(
			array('level', 'numerical', 'integerOnly'=>true),
			array('username, password', 'length', 'max'=>32),
			array('username, password, email', 'required'),
			array('username, email','unique'),
			array('email', 'length', 'max'=>64),
			array('email', 'email'),
			array('id, username, password, level, logcode, email, last_action, try', 'safe', 'on'=>'search'),
		);
	}

	public function relations()
	{
		return array(
			'levels' => array(self::BELONGS_TO, 'Levels', 'level'),
		);
	}

	/**
	 * Checking user permissions
	 * @param type $access Field in levels table
	 * @param type $username Admin nickname in bans
	 * @return boolean
	 */
	public static function checkAccess($access = NULL, $username = '') {

		// Super admin has all permissions
		if(Yii::app()->user->id == '1')
			return TRUE;

		if(Yii::app()->user->isGuest || !$access) {
			return FALSE;
		}

		$model = Webadmins::model()->with('levels')->findByPk(Yii::app()->user->id);

		//exit($model->levels->$access);

		if(
			isset($model->levels->$access)
				&&
			(
				$model->levels->$access === 'yes'
					||
				(
					$model->levels->$access === 'own'
						&&
					strtolower($username) === strtolower(Yii::app()->user->name)
				)
			)
		) {
			return TRUE;
		}

		return FALSE;
	}

	/**
	 * Validates password
	 * @param string $password
	 * @return bool
	 */
	public function validatePassword($password) {
		return $this->hashPassword($password) === $this->password;
	}

	/**
	 * Returns password hash
	 * @param string $password
	 * @return string
	 */
	public function hashPassword($password) {
		return md5($password);
    }

	public function attributeLabels()
	{
		return array(
			'id' => 'ID',
			'username' => 'Login',
			'password' => 'Password',
			'level' => 'Level',
			'logcode' => 'Logcode',
			'email' => 'Email',
			'last_action' => 'Last Action',
			'try' => 'Attempts',
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('username',$this->username,true);
		$criteria->compare('password',$this->password,true);
		$criteria->compare('level',$this->level);
		$criteria->compare('logcode',$this->logcode,true);
		$criteria->compare('email',$this->email,true);
		$criteria->compare('last_action',$this->last_action);
		$criteria->compare('try',$this->try);

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}

	// Before validation
	public function beforeValidate() {
		parent::beforeValidate();

		if(!$this->isNewRecord) {

			$oldRecord = Webadmins::model()->findByPk($this->id);

			if($this->password && $oldRecord->password !== $this->password)
				$this->password = md5($this->password);
			else
				$this->password = $oldRecord->password;

		}
		else {
			$this->password = md5($this->password);
		}
		return TRUE;
	}

	public static function getList() {
		$admins = self::model()->findAll();

		$list = array();
		foreach($admins AS $admin) {
			$list[$admin->username] = $admin->username;
		}

		return $list;
	}

	public function afterSave() {
		if($this->isNewRecord)
			Syslog::add(Logs::LOG_ADDED, 'New web admin added <strong>' . $this->username . '</strong>');
		elseif($this->scenario !== 'auth')
			Syslog::add(Logs::LOG_EDITED, 'Web admin details updated <strong>' . $this->username . '</strong>');
		return parent::afterSave();
	}

	public function afterDelete() {
		Syslog::add(Logs::LOG_DELETED, 'Web admin deleted <strong>' . $this->username . '</strong>');
		return parent::afterDelete();
	}
}