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
 * Modель для таблицы "{{serverinfo}}".
 *
 * Available table fields '{{serverinfo}}':
 * @property integer $id Server ID
 * @property integer $timestamp Date
 * @property string $hostname Server Name
 * @property string $address Address
 * @property string $gametype Game type
 * @property string $rcon RCON password
 * @property string $amxban_version Plugin version
 * @property string $amxban_motd MOTD Link
 * @property integer $motd_delay Time MOTD display
 * @property integer $amxban_menu Menu (?)
 * @property integer $reasons Reasons
 * @property integer $timezone_fixx Time difference
 */
class Serverinfo extends CActiveRecord
{
	private $connect;
	public $players = null;
	public $playersmax = null;
	public $name = null;
	public $map = null;
	public $game = null;
	public $os = null;
	public $osimg = null;
	public $secure = null;
	public $playersinfo = array();
	public $online = null;
	public $modimg = null;
	public $vacimg = null;
	public $contact = null;
	public $nextmap = null;
	public $timeleft = null;
	public $mapimg = null;

	public static function model($className=__CLASS__)
	{
		return parent::model($className);
	}

	public function tableName()
	{
		return '{{serverinfo}}';
	}

	public function scopes()
    {
        return array(
            'sort'=>array(
                'order'=>'`hostname` ASC'
            ),
        );
    }

	public function rules()
	{
		return array(
			array('motd_delay, amxban_menu, reasons, timezone_fixx', 'numerical', 'integerOnly'=>true),
			array('rcon', 'length', 'max'=>32),
			array('amxban_motd', 'length', 'max'=>250),
			array('id, timestamp, hostname, address, gametype, rcon, amxban_version, amxban_motd, motd_delay, amxban_menu, reasons, timezone_fixx', 'safe', 'on'=>'search'),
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
			'hostname' => 'Server Name',
			'address' => 'Address',
			'gametype' => 'Mod',
			'rcon' => 'Rcon',
			'amxban_version' => 'Version',
			'amxban_motd' => 'MOTD',
			'motd_delay' => 'Delay before MOTD',
			'amxban_menu' => 'Menu Amxban',
			'reasons' => 'Ban Reason Groups',
			'timezone_fixx' => 'Time difference',
			'map' => 'Map'
		);
	}

	public function search()
	{
		$criteria=new CDbCriteria;

		$criteria->compare('id',$this->id);
		$criteria->compare('timestamp',$this->timestamp);
		$criteria->compare('hostname',$this->hostname,true);
		$criteria->compare('address',$this->address,true);
		$criteria->compare('gametype',$this->gametype,true);
		$criteria->compare('rcon',$this->rcon,true);
		$criteria->compare('amxban_version',$this->amxban_version,true);
		$criteria->compare('amxban_motd',$this->amxban_motd,true);
		$criteria->compare('motd_delay',$this->motd_delay);
		$criteria->compare('amxban_menu',$this->amxban_menu);
		$criteria->compare('reasons',$this->reasons);
		$criteria->compare('timezone_fixx',$this->timezone_fixx);
		$criteria->order = '`hostname` ASC';
		return new CActiveDataProvider($this, array(
			'criteria'=>$criteria,
		));
	}


public function getInfo()
{
    $originalAddress = $this->address;
    $originalParts = explode(':', $originalAddress);

    $originalHost = $originalParts[0];
    $originalPort = isset($originalParts[1]) ? $originalParts[1] : 27015;

    $currentAddress = !empty($this->address_updated)
        ? $this->address_updated
        : $originalAddress;

    $addr = explode(':', $currentAddress);

    $host = $addr[0];
    $port = isset($addr[1]) ? $addr[1] : $originalPort;

    $server = new GameQ;

    $server->addServer(array(
        'id'   => $this->id,
        'type' => $this->gametype,
        'host' => $host . ':' . $port
    ));

    $server->setOption('timeout', 1);

    $result = $server->requestData();

    if (
        isset($result[$this->id]) &&
        isset($result[$this->id]['gq_online']) &&
        $result[$this->id]['gq_online'] == 1
    ) {
        $s = $result[$this->id];
    } else {

        /*
         * Only scan the internal Docker/Pterodactyl range
         * when the public address is 94.249.150.42:<port>
         */
        if ($originalHost !== '94.249.150.42') {
            return FALSE;
        }

        $foundAddress = FALSE;
        $foundData = FALSE;

        for ($x = 0; $x <= 3; $x++) {
            for ($y = 1; $y <= 10; $y++) {

                $testAddress = '172.18.' . $x . '.' . $y . ':' . $originalPort;

                $testServer = new GameQ;

                $testServer->addServer(array(
                    'id'   => $this->id,
                    'type' => $this->gametype,
                    'host' => $testAddress
                ));

                $testServer->setOption('timeout', 1);

                $testResult = $testServer->requestData();

                if (
                    isset($testResult[$this->id]) &&
                    isset($testResult[$this->id]['gq_online']) &&
                    $testResult[$this->id]['gq_online'] == 1
                ) {
                    $foundAddress = $testAddress;
                    $foundData = $testResult[$this->id];

                    break 2;
                }
            }
        }

        if (!$foundAddress) {
            return FALSE;
        }

        if ($this->address_updated !== $foundAddress) {
            $this->address_updated = $foundAddress;

            $this->saveAttributes(array(
                'address_updated'
            ));
        }

        $s = $foundData;
    }

    $rules = array();

    $info['online'] = $s['gq_online'] == 1;

    if ($info['online'])
    {
        $info['players'] = $s['num_players'];
        $info['playersmax'] = $s['max_players'];
        $info['name'] = $s['hostname'];
        $info['map'] = $s['map'];
        $info['game'] = $s['game_dir'];
        $info['os'] = $s['os'] == 'l' ? 'Linux' : 'Windows';
        $info['secure'] = !($s['secure'] == 0);
        $info['playersinfo'] = isset($s['players']) && is_array($s['players'])
            ? $s['players']
            : array();

        if (isset($s["mp_timeleft"]) && $s["mp_timeleft"] != "0")
            $info["timeleft"] = $s["mp_timeleft"];
        else if (isset($s["amx_timeleft"]))
            $info["timeleft"] = $s["amx_timeleft"];
        else
            $info["timeleft"] = "0";

        $info['nextmap'] = isset($s['amx_nextmap'])
            ? $s['amx_nextmap']
            : FALSE;

        $info['contact'] = isset($s['sv_contact'])
            ? $s['sv_contact']
            : FALSE;

        $game = $this->gametype
            ? $this->gametype
            : $info['game'];

        $info['modimg'] = Yii::app()->urlManager->baseUrl .
            DIRECTORY_SEPARATOR .
            "images" .
            DIRECTORY_SEPARATOR .
            "games" .
            DIRECTORY_SEPARATOR .
            $game .
            ".gif";

        $info['vacimg'] = Yii::app()->urlManager->baseUrl .
            DIRECTORY_SEPARATOR .
            "images" .
            DIRECTORY_SEPARATOR .
            ($info['secure'] ? "vac.png" : "no_vac.png");

        $info['osimg'] = Yii::app()->urlManager->baseUrl .
            DIRECTORY_SEPARATOR .
            "images" .
            DIRECTORY_SEPARATOR .
            "os" .
            DIRECTORY_SEPARATOR .
            $info['os'] .
            ".png";

        if (!$info['online'])
        {
            $mapimage = Yii::app()->urlManager->baseUrl .
                "/images/maps/noresponse.jpg";
        }
        elseif (is_file(
            ROOTPATH . "/images/maps/" .
            $game . '/' .
            $info['map'] .
            ".jpg"
        ))
        {
            $mapimage = Yii::app()->urlManager->baseUrl .
                "/images/maps/" .
                $game . '/' .
                $info['map'] .
                ".jpg";
        }
        else
        {
            $mapimage = Yii::app()->urlManager->baseUrl .
                "/images/maps/noimage.jpg";
        }

        $info['mapimg'] = CHtml::image(
            $mapimage,
            $info['map'],
            array(
                'title' => $info['map'],
                'class' => 'img-polaroid'
            )
        );

        return $info;
    }

    return FALSE;
}
    

	public function rconCommand($command)
	{
		$addr = explode(':', $this->address);

		$rcon = new Rcon;
		$rcon->Connect($addr[0], $addr[1], $this->rcon);

		$test = $rcon->RconCommand('echo Hi');

		if($test == 'Bad rcon_password.' || $test == 'No password set for this server.' || $test != 'Hi')
			return FALSE;

		return $rcon->RconCommand(CHtml::encode ($command));
	}

	public function getPlayersInfo()
	{
		if(!$this->rcon)
			return FALSE;

		$q = $this->rconCommand('amx_list');

		if(!$q)
			return FALSE;

		$players = array();
		foreach(explode("\x0A", $q) as $p)
		{
			$i = explode("\xFC", $p);

			switch($i[4])
			{
				case 0:
					$type = 'Player';
					break;
				case 1:
					$type = 'Bot';
					break;
				case 2:
					$type = 'HLTV';
					break;
				default :
					$type = 'Unknown';
			}

			$players[] = array(
				'nick' => $i[0],
				'userid' => $i[1],
				'steamid' => $i[2],
				'ip' => $i[3],
				'playertype' => $type,
				'immunity' => $i[5]
			);
		}
		return $players;
	}

	public static function getCommands()
	{
		return array(
			'' => 'Please select a command',
			'amx_reloadadmins' => 'Reload admin list',
			'restart' => 'Restart map/plugins',
			'stats' => 'Command stats',
			'status' => 'Command status',
			'amx_plugins' => 'AMX plugins list',
			'amx_modules' => 'AMX modules list',
			'meta list' => 'MetaMod modules list'
		);
	}

	public static function getAllServers($all = TRUE, $id = false)
	{
		$model = Serverinfo::model()->findAll(array('order' => 'hostname ASC'));

		$return = array();

		if($all)
			$return['0'] = 'Please select a server';

		foreach($model as $server)
		{
			$return[$id ? $server->id : $server->address] = $server->hostname;
		}

		if($all)
			$return['unknown'] = 'Any server';

		return $return;
	}

	public function afterFind() {
		if(!$this->amxban_motd)
			$this->amxban_motd = "http://{$_SERVER['HTTP_HOST']}/motd.php?sid=%s&adm=%d&lang=%s";
		return parent::afterFind();
	}

	public function afterSave() {
		if($this->isNewRecord)
			Syslog::add(Logs::LOG_ADDED, 'Added server <strong>' . $this->address . '</strong>');
		else
			Syslog::add(Logs::LOG_EDITED, 'Updated server <strong>' . $this->hostname . '</strong>');
		return parent::afterSave();
	}

	public function afterDelete() {
		Yii::app()->cache->flush();
		Syslog::add(Logs::LOG_DELETED, 'Deleted server <strong>' . $this->address . '</strong>');
		return parent::afterDelete();
	}

}