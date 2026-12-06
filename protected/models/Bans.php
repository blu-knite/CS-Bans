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
 * Modель для таблицы "{{bans}}".
 * Available table fields '{{bans}}':
 * @property integer $bid Ban ID
 * @property string $player_ip Player IP
 * @property string $player_id Player Steam
 * @property string $player_nick Player Nickname
 * @property string $admin_ip Admin IP
 * @property string $admin_id Admin Steam
 * @property string $admin_nick Admin Nickname
 * @property string $ban_type Ban Type
 * @property string $ban_reason Reason
 * @property string $cs_ban_reason Additional Reason
 * @property integer $ban_created Date Added
 * @property integer $ban_length Ban Length
 * @property string $server_ip Server IP
 * @property string $server_name Server Name
 * @property integer $ban_kicks Kick Count
 * @property integer $expired Ban Expiry Date
 * @property integer $imported Whether ban was imported
 *
 * The followings are the available model relations:
 * @property integer $commentsCount
 * @property Comments[] $comments
 * @property integer $filesCount
 * @property Files[] $files
 * @property Amxadmins $admin
 */
class Bans extends CActiveRecord
{
	/**
	 * Country flag
	 * @var string
	 */
	public $country = null;
	//public $expiredTime = null;

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{bans}}';
	}

	public function rules()
	{
		return array(
			array('player_nick', 'required'),
			array('ban_length, imported', 'numerical', 'integerOnly'=>true),
			array('player_ip', 'match', 'pattern' => '/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/'),
			array('player_id', 'match', 'pattern' => '/^(STEAM|VALVE)_([0-9]):([0-9]):\d{1,21}$/'),
			array('player_nick, ban_reason, cs_ban_reason', 'length', 'max'=>100),
			array('ban_type', 'in', 'range' => array('S', 'SI')),
			//array('expiredTime', 'safe'),
			array('bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick, ban_type, ban_reason, cs_ban_reason, ban_created, ban_length, server_ip, server_name, ban_kicks, expired, imported, expiredTime', 'safe', 'on'=>'search'),
		);
	}

	public function relations()
	{
		return array(
			'commentsCount' => array(
                self::STAT,
                'Comments',
                'bid',
                'defaultValue' => 0,
            ),
			'comments' => array(
                self::HAS_MANY,
                'Comments',
                'bid',
                'order' => 'comments.id DESC',
            ),
			'filesCount' => array(
                self::STAT,
                'Files',
                'bid',
                'defaultValue' => 0,
            ),
			'files' => array(
                self::HAS_MANY,
                'Files',
                'bid',
                'order' => 'files.id DESC',
            ),
            'admin' => array(
                self::HAS_ONE,
                'Amxadmins',
                '',
                'on' => '`admin`.`steamid` = `t`.`admin_nick` OR '
                    . '`admin`.`steamid` = `t`.`admin_ip` OR '
                    . '`admin`.`steamid` = `t`.`admin_id`'
            )
		);
	}

	public function attributeLabels()
	{
		return array(
			'bid'				=> 'Bid',
			'player_ip'			=> 'Player IP',
			'player_id'			=> 'Player Steam',
			'player_nick'		=> 'Player Nickname',
			'admin_ip'			=> 'Admin IP',
			'admin_id'			=> 'Admin Steam ID',
			'admin_nick'		=> 'Admin Nickname',
			'adminName'         => 'Admin',
			'ban_type'			=> 'Ban Type',
			'ban_reason'		=> 'Reason',
			'cs_ban_reason'		=> 'Additional Reason',
			'ban_created'		=> 'Date',
			'ban_length'		=> 'Ban Length',
			'server_ip'			=> 'Server IP',
			'server_name'		=> 'Server Name',
			'ban_kicks'			=> 'Kicks',
			'expired'			=> 'Expired',
			'imported'			=> 'Imported',
			'city'				=> 'City',
			'expiredTime'		=> 'Expires',
		);
	}

    public function getAdminName()
    {
        $return = $this->admin_nick;
        if(!Yii::app()->user->isGuest && $this->admin) {
            $return .= ' (<strong>'.CHtml::encode($this->admin->nickname).'</strong>)';
        }
        return $return;
    }
    
	public function getUnbanned() {
		return $this->ban_length == '-1' || ($this->ban_length && ($this->ban_created + ($this->ban_length * 60)) < time());
	}
	
	protected function afterFind() {
		try {
			$country = strtolower(Yii::app()->IpToCountry->lookup($this->player_ip));
		} catch (Exception $e) {
			$country = 'zz';
		}
		// Use country flag only if the image file exists
		$flagFile = ROOTPATH . '/images/country/' . $country . '.png';
		$flagCode = (file_exists($flagFile) && $country !== 'zz') ? $country : 'clear';
		$this->country = CHtml::image(
			Yii::app()->urlManager->baseUrl
			. '/images/country/' . $flagCode . '.png',
			strtoupper($country),
			array('title' => strtoupper($country), 'style' => 'width:16px;height:11px')
		);
		return parent::afterFind();
	}

	protected function beforeSave() {
		if($this->isNewRecord) {
			$this->ban_created = time();
		} else {
			if($this->getUnbanned()) {
				$this->expired = 1;
			} else {
    			 $this->expired = 0;
			 }
		}
		return parent::beforeSave();
	}

	public function afterSave() {
		if ($this->isNewRecord) {
            Syslog::add(Logs::LOG_ADDED, 'New ban added for player <strong>' . $this->player_nick . '</strong>');
        } else {
            Syslog::add(Logs::LOG_EDITED, 'Ban details updated for player <strong>' . $this->player_nick . '</strong>');
        }
        return parent::afterSave();
	}

	public function afterDelete() {
		Syslog::add(Logs::LOG_DELETED, 'Ban deleted for player <strong>' . $this->player_nick . '</strong>');
		return parent::afterDelete();
	}

	protected function beforeValidate() {
		if($this->isNewRecord) {
			if (!filter_var($this->player_ip, FILTER_VALIDATE_IP, array('flags' => FILTER_FLAG_IPV4))) {
                return $this->addError($this->player_ip, 'Invalid IP entered');
            }

            if($this->player_ip && Bans::model()->count('`player_ip` = :ip AND (`ban_length` = 0 OR `ban_created` + (`ban_length` * 60) >= UNIX_TIMESTAMP())', array(
					':ip' => $this->player_ip
				)))
			{
				return $this->addError($this->player_ip, 'This IP is already banned');
			}
			
			if($this->player_id && Bans::model()->count('`player_id` = :id AND (`ban_length` = 0 OR `ban_created` + (`ban_length` * 60) >= UNIX_TIMESTAMP())', array(
					':id' => $this->player_id
				)))
			{
				return $this->addError($this->player_id, 'This SteamID is already banned');
			}
		}

		return parent::beforeValidate();
	}

	/**
	 * Returns ban length list for select
	 * @return array
	 */
	public static function getBanLenght()
	{
		return array(
			'0'			=> 'Forever',
			'5'			=> '5 minutes',
			'10'		=> '10 minutes',
			'15'		=> '15 minutes',
			'30'		=> '30 minutes',
			'60'		=> '1 hour',
			'120'		=> '2 hours',
			'180'		=> '3 hours',
			'300'		=> '5 hours',
			'600'		=> '10 hours',
			'1440'		=> '1 day',
			'4320'		=> '3 days',
			'10080'		=> '1 week',
			'20160'		=> '2 weeks',
			'43200'		=> '1 month',
			'129600'	=> '3 months',
			'259200'	=> '6 months',
			'518400'	=> '1 year',
		);
	}

	/**
	 * Returns ban expiry date
	 * @return string
	 */
	public function getExpiredTime()
	{
		return Prefs::getExpired($this->ban_created, $this->ban_length);
	}
    
	/**
	 * Search settings
	 * @return \CActiveDataProvider
	 */
	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('bid',$this->bid);
		$criteria->addSearchCondition('player_ip',$this->player_ip);
		$criteria->addSearchCondition('player_id',$this->player_id);
		$criteria->addSearchCondition('player_nick',$this->player_nick);
		$criteria->compare('admin_ip',$this->admin_ip,true);
		$criteria->compare('admin_id',$this->admin_id,true);
		if ($this->admin_nick) {
            $criteria->compare('admin_nick', $this->admin_nick, true);
        }
        $criteria->compare('ban_type',$this->ban_type,true);
		$criteria->addSearchCondition('ban_reason',$this->ban_reason);
		$criteria->compare('cs_ban_reason',$this->cs_ban_reason,true);
		if ($this->ban_created) {
            $start = strtotime("{$this->ban_created} 00:00:00");
            $end = strtotime("{$this->ban_created} 23:59:59");
            $criteria->addBetweenCondition('ban_created', $start, $end);
        }
        $criteria->compare('ban_length',$this->ban_length);
		$criteria->compare('server_ip',$this->server_ip,true);
		$criteria->compare('server_name',$this->server_name,true);
		$criteria->compare('ban_kicks',$this->ban_kicks);
		$criteria->compare('expired',$this->expired);
		$criteria->compare('imported',$this->imported);

		$criteria->order = '`bid` DESC';

		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
			'pagination' => array(
				'pageSize' => Yii::app()->config->bans_per_page
			)
		));
	}
}
