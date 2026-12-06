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
 * Modель для таблицы "{{logs}}".
 *
 * Available table fields '{{logs}}':
 * @property integer $id Record ID
 * @property integer $timestamp Date
 * @property string $ip IP
 * @property string $username Name админа
 * @property string $action Action
 * @property string $remarks Remarks
 */
class Logs extends CActiveRecord
{
	const LOG_ADDED = 'added';
	const LOG_EDITED = 'edited';
	const LOG_DELETED = 'deleted';
	const LOG_PURCHASE = 'purchase';
	const LOG_INSTALL = 'Install';

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public static function getLogType($type, $all = FALSE)
	{
		$types = array(
			self::LOG_ADDED => 'Add',
			self::LOG_EDITED => 'Edit',
			self::LOG_DELETED => 'Deletion',
			self::LOG_INSTALL => 'Installation',
		);
		if($all)
			return $types;

		if(array_key_exists($type, $types))
			return $types[$type];

		return 'Other';
	}

	public function tableName()
	{
		return '{{logs}}';
	}

	public function rules()
	{
		return array(
			array('timestamp', 'numerical', 'integerOnly'=>true),
			array('ip, username', 'length', 'max'=>32),
			array('action', 'length', 'max'=>64),
			array('remarks', 'length', 'max'=>256),
			array('timestamp, username, action', 'safe', 'on'=>'search'),
		);
	}

	public function relations()
	{
		return array();
	}

	public function attributeLabels()
	{
		return array(
			'id' => 'ID',
			'timestamp' => 'Date',
			'ip' => 'Ip',
			'username' => 'Admin',
			'action' => 'Action',
			'remarks' => 'Details',
		);
	}

	public function search()
	{

		$criteria=new CDbCriteria;

		if($this->timestamp)
			$criteria->addBetweenCondition('timestamp', strtotime("{$this->timestamp} 00:00:00"), strtotime("{$this->timestamp} 23:59:59"));
		$criteria->compare('username',$this->username,true);
		$criteria->compare('action',$this->action,true);
		$criteria->order = 'id DESC';

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
			'pagination' => array(
				'pageSize' => Yii::app()->config->bans_per_page
			)
		));
	}

	public function beforeValidate() {
		if($this->isNewRecord)
		{
			$this->timestamp = time();
			$this->username = Yii::app()->user->name;
			$this->ip = $_SERVER['REMOTE_ADDR'];
		}
		return parent::beforeValidate();
	}

	public function afterDelete() {
		Syslog::add(
			Logs::LOG_DELETED,
			'Deleted system log entry # <strong>' .
				$this->id . '</strong>, recorded by admin' .
				$this->username . '</strong>'
		);
		return parent::afterDelete();
	}
}