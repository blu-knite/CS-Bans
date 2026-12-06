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
 * Modель таблицы Причин в группе
 * @property integer $id Record ID
 * @property integer $setid Group ID
 * @property integer $reasonid Reason ID
 */
class ReasonsToSet extends CActiveRecord
{
	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{reasons_to_set}}';
	}

	public function rules()
	{
		return array(
			array('setid, reasonid', 'required'),
			array('setid, reasonid', 'numerical', 'integerOnly'=>true),
			array('id, setid, reasonid', 'safe', 'on'=>'search'),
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
			'setid' => 'Group',
			'reasonid' => 'Reason',
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('setid',$this->setid);
		$criteria->compare('reasonid',$this->reasonid);

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}
}