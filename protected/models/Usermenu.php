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
 * Modель для таблицы "{{usermenu}}".
 *
 * Available table fields '{{usermenu}}':
 * @property integer $id Record ID
 * @property integer $pos Position
 * @property integer $activ Active
 * @property string $lang_key Guest anchor
 * @property string $url Guest link
 * @property string $lang_key2 Admin anchor
 * @property string $url2 Admin link
 */
class Usermenu extends CActiveRecord
{
	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{usermenu}}';
	}

	public function rules()
	{
		return array(
			array('pos, activ', 'numerical', 'integerOnly'=>true),
			array('pos', 'unique'),
			array('lang_key, url, lang_key2, url2', 'length', 'max'=>64),
			array('id, pos, activ, lang_key, url, lang_key2, url2', 'safe', 'on'=>'search'),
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
			'pos' => 'Position',
			'activ' => 'Active',
			'lang_key' => 'Name for Guests',
			'url' => 'URL for Guests',
			'lang_key2' => 'Name for Admins',
			'url2' => 'URL for Admins',
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('pos',$this->pos);
		$criteria->compare('activ',$this->activ);
		$criteria->compare('lang_key',$this->lang_key,true);
		$criteria->compare('url',$this->url,true);
		$criteria->compare('lang_key2',$this->lang_key2,true);
		$criteria->compare('url2',$this->url2,true);
		$criteria->order = '`pos` ASC';

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}

	public static function getMenu()
	{
		if(
				in_array(Yii::app()->controller->action->id, array('install', 'license'))
					||
				defined('NOREDIRECT')
		) {
			return array(
				array(
					'label' => 'Home',
					'url' => '../',
				)
			);
		}
		elseif(!Yii::app()->db->username) {
			Yii::app()->controller->redirect(array('/site/install'));
		}

		// Fetching model
		$model = self::model()->findAll('`activ` = 1');

		// Guest?
		$guest = Yii::app()->user->isGuest;

		// Setting menu array
		$menu = array();

		// Check lang keys to avoid link issues after update
		$match = array(
			'_HOME' => 'Home',
			'_BANLIST' => 'Ban List',
			'_SERVER' => 'Servers',
			'_ADMLIST' => 'Admins',
			'_SEARCH' => 'Search',
			'_LOGIN' => 'Login',
			'_LOGOUT' => 'Logout',
		);

		foreach ($model as $m)
		{
			// Skip inactive links
			//if($m->activ !== '1') continue;

			// Setting URL for guests and admins
			$url = $guest ? $m->url : $m->url2;

			// For internal links, render via Yii
			if(!filter_var($url, FILTER_VALIDATE_URL))
				$url = Yii::app()->createUrl($url);

			// Setting anchor for guests and admins
			$key = $guest ? $m->lang_key : $m->lang_key2;

			// Skip link if no anchor defined
			if(!$key || empty($key)) continue;

			// Replace lang keys with words if anchors use lang keys
			if(array_key_exists($key, $match))
				$key = $match[$key];

			// Building menu array
			$menu[] = array(
				'label' => $key,
				'url' => $url
			);
		}

		// Returning menu
		return $menu;
	}

	public static function getPositions()
	{
		$count = Usermenu::model()->count();
		$return = array();
		for($i=1; $i<=$count + 1; $i++)
		{
			$return[$i] = $i;
		}

		return $return;
	}

	public function afterSave() {
		if($this->isNewRecord)
			Syslog::add(Logs::LOG_ADDED, 'New menu link added <strong>' . $this->id . '</strong>');
		else
			Syslog::add(Logs::LOG_EDITED, 'Link updated <strong>' . $this->id . '</strong>');
		return parent::afterSave();
	}

	public function afterDelete() {
		Syslog::add(Logs::LOG_DELETED, 'Deleted link <strong>' . $this->id . '</strong>');
		return parent::afterDelete();
	}
}