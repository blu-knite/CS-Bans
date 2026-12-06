<?php

/**
 * @property integer $id Ban ID
 * @property string $steamid Player's Steam
 * @property string $name Player's nickname
 * @property string $ip Player's IP
 * @property string $admin_name Admin's nickname
 * @property string $admin_steamid Admin's Steam
 * @property string $admin_ip
 * @property integer $create_time Ban date
 * @property integer $expired_time Ban expiration date
 * @property integer $reason Reason
 * @property string $block_type
 *
 * The followings are the available model relations:
 * @property Amxadmins $admin
 */
class Gags extends CActiveRecord
{
    /**
     * @var null
     */
    public $country = null;
    /**
     * @var string
     */
    public $table = 'ucc_gag';

    /**
     * @param string $className
     * @return CActiveRecord|mixed
     */
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    /**
     * @return string
     */
    public function tableName()
    {
        return $this->table;
    }

    /**
     * @param null $sid
     * @return $this
     */
    public function setTable($sid = null)
    {
        if ($sid) {
            $server = Serverinfo::model()->findByPk($sid);
            if ($server->gags) {
                $this->table = $server->gags;
            }
        }


        return $this;
    }

    /**
     * @return array
     */
    public function rules()
    {
        return array(
            array('name, admin_name, reason, expired_time, ip, steamid, block_type', 'required'),
            array('ip', 'match', 'pattern' => '/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/'),
            array('steamid', 'match', 'pattern' => '/^(STEAM|VALVE)_([0-9]):([0-9]):\d{1,21}$/'),
            array('id, steamid, name, ip, admin_name, admin_steamid, reason, create_time, expired_time', 'safe', 'on' => 'search'),
        );
    }

    /**
     * @return array
     */
    public function relations()
    {
        return array(
            'admin' => array(
                self::HAS_ONE,
                'Amxadmins',
                '',
                'on' => '`admin`.`steamid` = `t`.`admin_name` OR '
                    . '`admin`.`steamid` = `t`.`admin_steamid`'
            )
        );
    }

    /**
     * @return array
     */
    public function attributeLabels()
    {
        return array(
            'id' => 'ID:',
            'ip' => 'Player IP',
            'steamid' => 'Player Steam',
            'name' => 'Player Nickname',
            'create_time' => 'Created',
            'expired_time' => 'Duration',
            'admin_name' => 'Admin Nickname',
            'reason' => 'Reason',
            'block_type' => 'Block Type'
        );
    }

    /**
     * @return bool
     */
    public function getUnbanned()
    {
        return $this->expired_time && ($this->expired_time == '-1' || ($this->create_time + ($this->expired_time * 60)) < time());
    }

    /**
     * @return array
     */
    public static function getBanLenght()
    {
        return array(
            '0' => 'Permanent',
            '5' => '5 minutes',
            '10' => '10 minutes',
            '15' => '15 minutes',
            '30' => '30 minutes',
            '60' => '1 hour',
            '120' => '2 hours',
            '180' => '3 hours',
            '300' => '5 hours',
            '600' => '10 hours',
            '1440' => '1 day',
            '4320' => '3 days',
            '10080' => '1 week',
            '20160' => '2 weeks',
            '43200' => '1 Month',
            '129600' => '3 months',
            '259200' => '6 months',
            '518400' => '1 year',
        );
    }

    /**
     * @return bool
     */
    protected function beforeSave()
    {
        $this->expired_time = time() + $this->expired_time * 60;

        return parent::beforeSave();
    }

    /**
     *
     */
    protected function afterFind()
    {
        $country = strtolower(Yii::app()->IpToCountry->lookup($this->ip));
        $this->country = CHtml::image(
            Yii::app()->urlManager->baseUrl
            . '/images/country/'
            . ($country != 'zz' ? $country : 'clear') . '.png'
        );

        return parent::afterFind();
    }

    /**
     * @param $type
     * @return string
     */
    public static function getBlockType($type)
    {
        return self::getBlockTypes()[$type] ?: '-';
    }

    /**
     * @return array
     */
    public static function getBlockTypes()
    {
        return [
            '0' => 'In rooms',
            '1' => 'Chat',
            '2' => 'Microphone',
            '3' => 'Everything'
        ];
    }

    /**
     *
     */
    public function afterDelete()
    {
        Syslog::add(Logs::LOG_DELETED, 'Removed GAG from player <strong>' . $this->name . '</strong>');
        return parent::afterDelete();
    }

    /**
     * @return CActiveDataProvider
     */
    public function search()
    {
        $criteria = new CDbCriteria;

        $criteria->compare('t.id', $this->id);
        $criteria->addSearchCondition('t.ip', $this->ip);
        $criteria->addSearchCondition('t.steamid', $this->steamid);
        $criteria->addSearchCondition('t.name', $this->name);
        $criteria->addSearchCondition('t.admin_name', $this->admin_name);
        $criteria->addSearchCondition('t.reason', $this->reason);
        $criteria->addSearchCondition('t.expired_time', $this->reason);

        $criteria->order = '`create_time` DESC';

        return new CActiveDataProvider($this->setTable($_GET['s']), array(
            'criteria' => $criteria,
            'pagination' => array(
                'pageSize' => Yii::app()->config->bans_per_page
            )
        ));
    }
}
