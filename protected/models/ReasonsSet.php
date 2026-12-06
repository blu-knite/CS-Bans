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
 * Modель для таблицы "{{reasons_set}}".
 *
 * Available table fields '{{reasons_set}}':
 * @property integer $id Group ID
 * @property string $setname Group name
 * @property string $setname Reasons
 */
class ReasonsSet extends CActiveRecord
{
	public $reasons = array();


	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{reasons_set}}';
	}

	public function rules()
	{
		return array(
			array('setname', 'length', 'max'=>32),
			array('setname', 'required'),
			array('reasons', 'safe'),
			array('id, setname', 'safe', 'on'=>'search'),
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
			'setname' => 'Title',
			'reasons' => 'Ban Reasons'
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('setname',$this->setname,true);

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}

	public static function getList() {
		$model = self::model()->findAll();

		$list = array();
		foreach($model AS $item) {
			$list[$item->id] = $item->setname;
		}

		return $list;
	}
	
	public function afterSave() {
		parent::afterSave();
		if($this->isNewRecord)
		{
			if(!empty($this->reasons))
			{
				foreach($this->reasons as $r)
				{
					$rts = new ReasonsToSet;
					$rts->setid = intval($this->id);
					$rts->reasonid = intval($r);
					if($rts->save())
						$rts->unsetAttributes();
				}
				return TRUE;
			}
		}
		return TRUE;
	}
	
	public function beforeValidate() {
		parent::beforeValidate();
		
		if($this->isNewRecord)
		{
			if(empty($this->reasons))
				return $this->addError ('reasons', 'Please select reasons');
		}
		
		return TRUE;
	}

}