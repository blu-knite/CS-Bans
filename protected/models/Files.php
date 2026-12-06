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
 * Modель для таблицы  "{{files}}".
 *
 * Table '{{files}}' fields available as properties:
 * @property integer $id
 * @property integer $upload_time
 * @property integer $down_count
 * @property integer $bid
 * @property string $demo_file
 * @property string $demo_real
 * @property integer $file_size
 * @property string $comment
 * @property string $name
 * @property string $email
 * @property string $addr
 */
class Files extends CActiveRecord
{
	public $verifyCode;

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{files}}';
	}

	public function rules()
	{
		return array(
			array('down_count', 'default', 'value' => 0),
			array('down_count', 'unsafe'),
			array('name, email, comment', 'required'),
			array('email', 'email'),
			array('name, email', 'length', 'max'=>64),
			array('demo_real', 'file', 'types' => Yii::app()->config->file_type,
					'maxSize' => Yii::app()->config->max_file_size * 1024 * 1024, 'on' => 'insert'),
			array('id, upload_time, down_count, bid, demo_file, demo_real, file_size, comment, name, email, addr', 'safe', 'on'=>'search'),
			array(
                'verifyCode',
                'captcha',
                // authenticated users skip verification code
                'allowEmpty'=>!Yii::app()->user->isGuest || !CCaptcha::checkRequirements(),
				'on' => 'insert',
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
			'upload_time' => 'Upload Date',
			'down_count' => 'Downloads',
			'bid' => 'Ban ID',
			'demo_file' => 'Demo file',
			'demo_real' => 'Demo',
			'file_size' => 'File Size',
			'comment' => 'Comment',
			'name' => 'Name',
			'email' => 'Email',
			'addr' => 'Address',
			'verifyCode' => 'Verification Code',
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('upload_time',$this->upload_time);
		$criteria->compare('down_count',$this->down_count);
		$criteria->compare('bid',$this->bid);
		$criteria->compare('demo_file',$this->demo_file,true);
		$criteria->compare('demo_real',$this->demo_real,true);
		$criteria->compare('file_size',$this->file_size);
		$criteria->compare('comment',$this->comment,true);
		$criteria->compare('name',$this->name,true);
		$criteria->compare('email',$this->email,true);
		$criteria->compare('addr',$this->addr,true);

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}

	protected function beforeDelete()
	{
		if (parent::beforeDelete())
		{
                    if (
                        $this->demo_real
                            &&
                        @unlink(Yii::getPathOfAlias('webroot.include.files') . DIRECTORY_SEPARATOR . $this->demo_file)    
                    ) {
			return true;
                    }
		}
                
                return false;
	}

	protected function beforeValidate() {

		if($this->isNewRecord) {
			$this->demo_real = CUploadedFile::getInstance($this, 'demo_real');
			if($this->demo_real === NULL) {
				$this->addError('demo_real', 'File upload error');
			}
		}

		return parent::beforeValidate();
	}

	protected function beforeSave() {

		if($this->isNewRecord) {
			$this->file_size = $this->demo_real->getSize();
			$this->addr = $_SERVER['REMOTE_ADDR'];
			$this->upload_time = time();
			$this->demo_file = md5(microtime().uniqid(rand(),true))."_".intval($this->bid);
		}

		return parent::beforeSave();
	}

	protected function afterSave() {
		if(!$this->isNewRecord) {
			Syslog::add(Logs::LOG_EDITED, 'Updated file details for <strong>' . $this->demo_real . '</strong> for ban # <strong>' . $this->bid . '</strong>');
		}
		else {
			$this->demo_real->saveAs(Yii::getPathOfAlias('webroot.include.files') . DIRECTORY_SEPARATOR . $this->demo_file);
		}

		return parent::afterSave();
	}

	protected function afterDelete() {
		Syslog::add(Logs::LOG_DELETED, 'Deleted file <strong>' . $this->demo_real . '</strong> for ban # <strong>' . $this->bid . '</strong>');
		return parent::afterDelete();
	}

}