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
 * Modель для таблицы "{{comments}}".
 * Available table fields '{{comments}}':
 * @property integer $id Comment ID
 * @property string $name Commenter name
 * @property string $comment Comment
 * @property string $email Email
 * @property string $addr IP
 * @property integer $date date
 * @property integer $bid Ban ID
 */
class Comments extends CActiveRecord
{
	public $verifyCode;

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{comments}}';
	}

	public function rules()
	{
		return array(
			array('name, comment, email', 'required'),
			array('name', 'length', 'max'=>35),
			array('email', 'length', 'max'=>100),
			array('email', 'email'),
			array('id, name, comment, email, addr, date, bid', 'safe', 'on'=>'search'),
			array(
                'verifyCode',
                'captcha',
                // authenticated users skip verification code
                'allowEmpty'=>!Yii::app()->user->isGuest || !CCaptcha::checkRequirements(),
            ),
		);
	}

	public function relations()
	{
		return array(
		);
	}

	public function attributeLabels()
	{
		return array(
			'id' => 'ID',
			'name' => 'Name',
			'comment' => 'Comment',
			'email' => 'Email',
			'addr' => 'Address',
			'date' => 'Date',
			'bid' => 'Ban ID',
			'verifyCode' => 'Verification Code',
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('name',$this->name,true);
		$criteria->compare('comment',$this->comment,true);
		$criteria->compare('email',$this->email,true);
		$criteria->compare('addr',$this->addr,true);
		$criteria->compare('date',$this->date);
		$criteria->compare('bid',$this->bid);

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}

	protected function beforeSave() {

		if($this->isNewRecord) {
			$this->date = time();
			$this->addr = $_SERVER['REMOTE_ADDR'];
		}

		return parent::beforeSave();
	}

	public function afterSave() {
		if(!$this->isNewRecord)
			Syslog::add(Logs::LOG_EDITED, 'Comment updated for ban # <strong>' . $this->bid . '</strong>, written by <strong>' . $this->name . '</strong>');
		return parent::afterSave();
	}

	public function afterDelete() {
		Syslog::add(Logs::LOG_DELETED, 'Deleted comment for ban # <strong>' . $this->bid . '</strong>, written by <strong>' . $this->name . '</strong>');
		return parent::afterDelete();
	}
}