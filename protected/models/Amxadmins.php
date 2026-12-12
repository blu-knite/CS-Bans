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
 * Modель для таблицы "{{amxadmins}}".
 *
 * Available table fields '{{amxadmins}}':
 * @property integer $id Admin ID
 * @property string $username admin name
 * @property string $password Password админа
 * @property string $access Access
 * @property string $flags Flags
 * @property string $steamid Steam
 * @property string $nickname Nickname
 * @property integer $icq Contacts
 * @property integer $ashow Whether to show on admins page
 * @property integer $created Date Added
 * @property integer $expired Date окончания
 * @property integer $days Days админки
 */
class Amxadmins extends CActiveRecord
{
	//public $accessflags = array();
	public $change;
	public $addtake = null;
	//public $servers;

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{amxadmins}}';
	}


	/**
	 * Return predefined admin role access-flag presets.
	 *
	 * Keep role definitions here so they can be reused by views and controllers.
	 */
	public static function getRolePresets()
	{
		return array(
			'Sr. Administrator' => 'bcdefghijklmnopqrstu',
			'Administrator'     => 'bcdefghijklnopqrstu',
			'Sr. Moderator'     => 'bcdefghijkopqrtu',
			'Moderator'         => 'bcdefhijpqrtu',
			'Premium Admin'     => 'bcdeijqrstu',
			'Admin'             => 'bcdeijqrtu',
			'Jr. Admin'         => 'bceijrtu',
			'Premium'           => 'bst',
			'VIP'               => 'bt',
		);
	}



	public function getAccessflags() {

		return str_split($this->access);
	}

	public function setAccessflags($value) {
		//return false;
	}

	public function scopes()
    {
        return array(
            'sort'=>array(
                'order'=>'`expired` ASC, `nickname` ASC'
            ),
        );
    }

	public function rules()
	{
		return array(
			array('steamid, nickname', 'required'),
			array('accessflags, addtake, servers', 'safe'),
			array('icq, ashow, days, change', 'numerical', 'integerOnly'=>true),
			array('username, access, flags, steamid, nickname', 'length', 'max'=>32),
			array('email', 'length', 'max'=>64),
			array('password', 'length', 'max'=>50),
			array('id, username, password, access, flags, steamid, nickname, email, icq, ashow, created, expired, days', 'safe',  'on'=>'search'),
		);
	}

	public function relations()
	{
		return array(
			'servers' => array(
				self::MANY_MANY,
				'Serverinfo',
				'{{admins_servers}}(admin_id, server_id)'
			),
		);
	}

	public function attributeLabels()
	{
		return array(
			'id' => 'ID',
			'username' => 'SteamID',
			'password' => 'Password',
			'access' => 'Access Flags',
			'accessflags' => 'Access Flags',
			'flags' => 'Admin Type',
			'steamid' => 'Steamid/IP/Nickname',
			'nickname' => 'Nickname',
			'email' => 'Email',
			'icq' => 'ICQ',
			'ashow' => 'Show in admin list',
			'created' => 'Date Added',
			'expired' => 'Expires',
			'days' => 'Days',
			'long' => 'Days remaining',
			'change' => 'New duration',
			'addtake' => 'Select',
			'servers' => 'Assign to servers',
		);
	}

	public function search($accessValues = null, $excludeAccess = false, $authFlags = null, $excludePlayers = false)
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('username',$this->username,true);
		$criteria->compare('password',$this->password,true);
		$criteria->compare('access',$this->access,true);
		$criteria->compare('flags',$this->flags,true);
		$criteria->compare('steamid',$this->steamid,true);
		$criteria->compare('nickname',$this->nickname,true);
		$criteria->compare('email',$this->email,true);
		$criteria->compare('icq',$this->icq);
		$criteria->compare('ashow',$this->ashow);
		$criteria->compare('created',$this->created);
		$criteria->compare('expired',$this->expired);
		$criteria->compare('days',$this->days);

		// Optional exact access-role filtering for the Admins and VIP pages.
		if ($accessValues !== null && !empty($accessValues)) {
			if ($excludeAccess) {
				$criteria->addNotInCondition('access', $accessValues);
			} else {
				$criteria->addInCondition('access', $accessValues);
			}
		}

		// Optional exact authentication-type filtering.
		if ($authFlags !== null) {
			$criteria->addCondition('flags = :authFlags');
			$criteria->params[':authFlags'] = $authFlags;
		}
		//$criteria->order = 'nickname ASC';

		// Exclude nickname-based player registrations from the main Admins page.
		if ($excludePlayers) {
			$criteria->addCondition("NOT (access = 'b' AND flags = 'a')");
		}

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
			'pagination' => array(
				'pageSize' =>  Yii::app()->config->bans_per_page,
			),
		));
	}

	public static function getFlags($adminlist = false)
	{
		if($adminlist)
		{
			return array(
				'a' => 'Immunity (cannot be kicked/banned, etc.)',
				'b' => 'Reserve slots (can use reserved slots)',
				'c' => 'Command amx_kick',
				'd' => 'Command amx_ban and amx_unban',
				'e' => 'Command amx_slay and amx_slap',
				'f' => 'Command amx_map',
				'g' => 'amx_cvar command (not all CVARs accessible)',
				'h' => 'Command amx_cfg',
				'i' => 'amx_chat and other chat commands',
				'j' => 'amx_vote and other voting commands (Vote)',
				'k' => 'Access to change sv_password value (via amx_cvar)',
				'l' => 'Access to amx_rcon and rcon_password (via amx_cvar)',
				'm' => 'Access Level A (for other plugins)',
				'n' => 'Access Level B',
				'o' => 'Access Level C',
				'p' => 'Access Level D',
				'q' => 'Access Level E',
				'r' => 'Access Level F',
				's' => 'Access Level G',
				't' => 'Access Level H',
				'u' => 'Basic access',
				'z' => 'Player (not admin)'
			);
		}

		return array(
			'a' => '[a] Immunity (cannot be kicked/banned, etc.)',
			'b' => '[b] Reserve slots (can use reserved slots)',
			'c' => '[c] Command amx_kick',
			'd' => '[d] Command amx_ban and amx_unban',
			'e' => '[e] Command amx_slay and amx_slap',
			'f' => '[f] Command amx_map',
			'g' => '[g] amx_cvar command (not all CVARs accessible)',
			'h' => '[h] Command amx_cfg',
			'i' => '[i] amx_chat and other chat commands',
			'j' => '[j] amx_vote and other voting commands (Vote)',
			'k' => '[k] Access to change sv_password value (via amx_cvar)',
			'l' => '[l] Access to amx_rcon and rcon_password (via amx_cvar)',
			'm' => '[m] Access Level A (for other plugins)',
			'n' => '[n] Access Level B',
			'o' => '[o] Access Level C',
			'p' => '[p] Access Level D',
			'q' => '[q] Access Level E',
			'r' => '[r] Access Level F',
			's' => '[s] Access Level G',
			't' => '[t] Access Level H',
			'u' => '[u] Basic access',
			'z' => '[z] Player (not admin)'
		);
	}

	protected function beforeDelete() {
		parent::beforeDelete();
		$servers = AdminsServers::model()->findByAttributes(array('admin_id' => $this->id));
		if ($servers !== null) {
            $servers->deleteAllByAttributes(array('admin_id' => $this->id));
        }

        return true;
	}

	protected function beforeSave() {
        $removePwd = filter_input(INPUT_POST, 'removePwd', FILTER_VALIDATE_BOOLEAN);
        if($removePwd) {
            $this->password = '';
        }

		if($this->isNewRecord) {
			$this->created = time();
            if($this->flags != 'a' && !$this->password) {
                $this->flags .= 'e';
            }
			$this->expired = $this->days != 0 ? ($this->days * 86400) + time() : 0;
		} else {
			if (!$this->password) {
                $oldadmin = Amxadmins::model()->findByPk($this->id);
                if ($oldadmin->password && !$removePwd) {
                    $this->password = $oldadmin->password;
                } elseif($this->flags != 'a') {
                    $this->flags .= 'e';
                }
            }

            if($this->expired < time()) {
				$this->expired = time();
			}

			switch($this->addtake) {
				case '1':
					$this->expired = $this->expired - ((int)$this->change * 86400);
					$this->days = $this->days - (int)$this->change;
					break;
				case '0':
                    $this->expired = (int)$this->expired + ((int)$this->change * 86400);
					$this->days = $this->days + (int)$this->change;
					break;
				default:
					$this->expired = 0;
					$this->days = 0;
			}
		}
		return parent::beforeSave();
	}
	protected function afterValidate() {

		if ($this->scenario == 'buy') {
            return true;
        }

        if (!$this->access) {
            $this->addError('access', 'Please select access flags');
        }

        if($this->isNewRecord && $this->flags === 'a' && !$this->password) {
            $this->addError('password', 'Password is required for nickname-based admin auth');
        }

		if ($this->flags === 'd' && !filter_var($this->steamid, FILTER_VALIDATE_IP, array('flags' => FILTER_FLAG_IPV4))) {
            $this->addError('steamid', 'Invalid IP entered');
        }

        if ($this->flags === 'c' && !Prefs::validate_value($this->steamid, 'steamid')) {
            $this->addError('steamid', 'Invalid SteamID entered');
        }

        if ($this->password && !preg_match('#^([a-z0-9]+)$#i', $this->password)) {
			$this->addError ('password', 'Password may only contain Latin letters and numbers');
		}

        if(!$this->isNewRecord && $this->days < $this->change && $this->addtake === '1')
		{
			$this->addError ('', 'Error! Cannot revoke more days than remaining');
		}

        if(empty($this->servers)) {
            $this->addError ('servers', 'Please select at least one server');
        }

        if($this->hasErrors()) {
            return $this->getErrors();
        }

		return parent::afterValidate();
	}

	public static function getAuthType($get = false)
	{
		$flags = array(
			'a' => 'Nickname',
			'c' => 'SteamID',
			'd' => 'IP'
		);
		if($get) {
            $flag = $get[0];
			if(isset($flags[$flag])) {
                $return = $flags[$flag];
                if(!isset($get[1])) {
                    $return .= ' + password';
                }
				return $return;
			}
			return 'Unknown';
		}
		return $flags;
	}

	public function getLong()
	{
		$long = $this->expired - time();
		if ($this->expired == 0 || $long < 0) {
            return false;
        }

        return intval($long / 86400);
	}

	public function afterSave() {

		if(!empty($this->servers) && $this->isNewRecord) {
			foreach($this->servers as $is) {
				$inservers = new AdminsServers;
				$inservers->unsetAttributes();
				if (!Serverinfo::model()->findByPk($is)) {
                    continue;
                }

                $inservers->admin_id = $this->id;
				$inservers->server_id = intval($is);
				$inservers->use_static_bantime = 'no';
				if (!$inservers->save()) {
                    continue;
                }
            }
		}

		if ($this->isNewRecord) {
            Syslog::add(Logs::LOG_ADDED, 'Added AmxModX admin <strong>' . $this->nickname . '</strong>');
        } else {
            Syslog::add(Logs::LOG_EDITED, 'Updated AmxModX admin <strong>' . $this->nickname . '</strong>');
        }
        return parent::afterSave();
	}

	public function afterDelete() {
        AdminsServers::model()->deleteAllByAttributes(array('admin_id' => $this->id));
		Syslog::add(Logs::LOG_DELETED, 'Deleted AmxModX admin <strong>' . $this->nickname . '</strong>');
		return parent::afterDelete();
	}
}
