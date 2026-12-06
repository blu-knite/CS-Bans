<?php
/**
 * Utility functions
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  "Attribution-NonCommercial-ShareAlike"
 */

/**
 * @getBanType получение типа бана
 * @steam_convert Converts steamID to steamcommunityID and back
 * @date2word Converting date to string format
 */
class Prefs extends CApplicationComponent {

	/**
	 * Database size
	 * @return string database size
	 */
	public static function db_size() {

		$db_size = Yii::app()->cache->get('dbSize');

		if($db_size === false) {

			$query = Yii::app()->db->createCommand("SHOW TABLE STATUS FROM `".Yii::app()->params['dbname']."`")->queryAll();
			$db_size = 0;
			foreach($query as $row)
			{
				$db_size += $row["Data_length"] + $row["Index_length"];
			}

			Yii::app()->cache->set('dbSize', $db_size, 300);
		}

		return self::formatfilesize($db_size);
	}

	/**
	 * Getting ban type
	 * @param type $type
	 * @return string|boolean ban type
	 */
	public static function getBanType($type)
	{
		switch ($type)
		{
			case 'S':
				return 'SteamID';
			case 'SI':
				return 'SteamID + IP';
		}
		return false;
	}

	/**
	* Converts steamID to steamcommunityID and back
	* @param string $id steamID/steamcommunityID
	* @param boolean $url [optional] Add profile URL to steamcommunityID, default false.
	* @return string|false
	* @author Kapman <kapman@craft-soft.ru>
	*/
	public static function steam_convert($id, $url = false, $xml = false) {

		$RightSteam = "/^(STEAM_[0-9]):([0-9]):([0-9]{4,8})$/";
		$RightNumber = "/^(7656119)([0-9]{10})$/";

		if (!$id) { return false; }

		if(preg_match($RightSteam, $id, $match)) {

			$newst1 = $match[2];
			$newst2 = $match[3];
			$const1 = 7656119;
			$const2 = 7960265728;
			$answer = $newst1 + $newst2 * 2 + $const2;

			if($xml) {
				return CHtml::encode('http://steamcommunity.com/profiles/'.$const1 . $answer . '?xml=1');
			}

			if($url) {
				return CHtml::link($const1 . $answer,'http://steamcommunity.com/profiles/'.$const1 . $answer, array('target' => '_blank'));
			}
			return $const1 . $answer;
		} elseif (preg_match($RightNumber, $id, $match)) {
			if($xml) {
				return CHtml::encode('http://steamcommunity.com/profiles/'.$id . '?xml=1');
			}
			$const1 = 7960265728;
			$const2 = "STEAM_0:";

			if ($const1 <= $match[2]) {
				$a = ($match[2] - $const1)%2;
				$b = ($match[2] - $const1 - $a)/2;

				return $const2.$a.':'.$b;
			} else {
				return false;
			}
		}
		return false;
	}

	/**
	 * Converts time in minutes to human-readable format
	 * @author SeToY & |PJ|ShOrTy
	 * @param intval $dif
	 * @param boolean $short
	 * @return string
	 * @author AmxBans Team <amxbans.de>
	 */
	public static function date2word($dif, $short=false, $server = false)
	{
		if($dif == 0) {
			return $server ? '' : 'Forever';
		}
		if($dif == '-1') {
			return 'Unbanned';
		}

		$dif = $server ? $dif : $dif * 60;

		if($dif) {
			$s = '';
			$years = intval($dif / (60 * 60 * 24 * 365));
			$dif = $dif - ($years * (60 * 60 * 24 * 365));

			if($years) {
				$s .= "{$years} years ";
			}
			if($years && $short) {
				return $s;
			}

			$months = intval($dif / (60 * 60 * 24 * 30));
			$dif = $dif - ($months * (60 * 60 * 24 * 30));
			if($months) {
				$s .= "{$months} months ";
			}
			if($months && $short) {
				return $s;
			}

			$weeks = intval($dif / (60 * 60 * 24 * 7));
			$dif = $dif - ($weeks * (60 * 60 * 24 * 7));

			if($weeks) {
				$s .= "{$weeks} weeks ";
			}

			if($weeks && $short) {
			   return $s;
			}

			$days = intval($dif / (60 * 60 * 24));
			$dif = $dif - ($days * (60 * 60 * 24));
			if($days) {
				$s .= "{$days} days ";
			}
			if($days && $short) {
				return $s;
			}

			$hours = intval($dif / (60 * 60));
			$dif = $dif - ($hours * (60 * 60));
			if($hours) {
				$s .= "{$hours} hours ";
			}
			if($hours && $short) {
				return $s;
			}

			$minutes = intval($dif / 60);
			$seconds = $dif - ($minutes * 60);
			if($minutes) {
				$s .= "{$minutes} min.";
			}
			if($minutes && $short) {
				return $s;
			}

			if($short) {
				return "{$seconds} sec.";
			}

			return $s;
		} else {
			return null;
		}
	}

	/**
	 * Display ban expiry date
	 * @author Onotole <webmaster@mix-game.pro>
	 * @param intval $create Creation date in seconds
	 * @param intval $lenght Ban length in minutes
	 * @return string Ban expiry date
	 */
	public static function getExpired($create, $lenght)
	{
		if ($lenght == 0) {
            return 'Never';
        }

        if ($lenght == '-1') {
            return 'Unbanned';
        }

        $lenght = $lenght * 60;
		return date('d.m.Y - H:i:s', $create + $lenght);
	}

	/**
	 * Validating value
	 * @author SeToY & |PJ|ShOrTy
	 * @param STRING $types: Type (email, steamid, ip, amxxaccess, amxxflags)
	 * @return boolean
	 * @author SourceBans Team <sourcebans.com>
	 */

	public static function validate_value($value,$type='steamid') {

		switch($type) {
			case 'email':
				return preg_match("/^[a-zA-Z0-9-_.]{2,}@[a-zA-Z0-9-_.]{2,}.[a-zA-Z]{2,6}$/",$value);
			case 'steamid':
				return preg_match("/^(STEAM|VALVE)_[0-9]:[0-9]:[0-9]{1,15}$/",$value);
			case 'ip':
				return preg_match("/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/",$value);
			case 'amxxaccess':
				return preg_match("/^[a-u,z]{1,22}$/",$value);
			case 'amxxflags':
				if((strrpos($value,"b")!==false && strrpos($value,"c")!==false)
					||
				   (strrpos($value,"b")!==false && strrpos($value,"d")!==false)
					||
				   (strrpos($value,"c")!==false && strrpos($value,"d")!==false))
				{
					return false;
				}

				if(strrpos($value,"a")===false
						&&
					strrpos($value,"b")===false
						&&
					strrpos($value,"c")===false
						&&
					strrpos($value,"d")===false)
				{
					return false;
				}
				return preg_match("/^[a-e,k]{1,4}$/",$value);
			default:
				return false;
		}
	}

	/**
	 * Returns file size in human-readable format
	 * @param intval $data
	 * @return string
	 */
    public static function formatfilesize($data) {
        if ($data < 1024) {
            return $data . " b.";
        }
        if ($data < 1024000) {
            return round(($data / 1024), 2) . "Kb";
        }
        return round(($data / 1024000), 2) . " Mb";
    }

    /**
	 * Getting server/site information
	 * @return array
	 */
	public static function sysprefs()
	{
		return array(
			'info' => array(
				//'Website Version'			=> self::getVersion(),
				'Version PHP'			=> version_compare(PHP_VERSION, '5.3', '<')
						? '<span class="text-error"><b>'.PHP_VERSION.'</b> (recommended 5.3 or above)</span>'
						: PHP_VERSION,
				'Web Server'			=> $_SERVER['SERVER_SOFTWARE'],
				'Version MySQL'			=> version_compare(Yii::app()->db->serverVersion, '5.0', '<')
						? '<span class="text-error"><b>'.Yii::app()->db->serverVersion.'</b> (recommended 5.0 or above)</span>'
						: Yii::app()->db->serverVersion,
				'display_errors'		=> ini_get('display_errors') ? '<span class="text-error"><b>On</b></span>' : 'Off',
				'register_globals'		=> ini_get('register_globals') ? '<span class="text-error"><b>On</b></span>' : 'Off',
				'magic_quotes_gpc'		=> 'Off (deprecated in PHP 8.0)',
				'safe_mode'				=> ini_get('safe_mode') ? '<span class="text-error"><b>On</b></span>' : 'Off',
				'post_max_size'			=> ini_get('post_max_size'),
				'upload_max_filesize'	=> ini_get('upload_max_filesize'),
				'max_execution_time'	=> ini_get('max_execution_time'),
			),
			'modules' => array(
				'bcmath'	=> extension_loaded('bcmath') ? 'Yes' : 'No',
				'gmp'		=> extension_loaded('gmp') ? 'Yes' : 'No',
				'gd'		=> extension_loaded('gd') ? 'Yes' : 'No',
			)
		);
	}

	/**
	 * Checks and displays version
	 */
	public static function getVersion() {
		$current = Yii::app()->params['Version'];
		if( ($last = Yii::app()->cache->get('getVersion')) === false ) {
            $ch = curl_init('https://api.github.com/repos/craft-soft/CS-Bans/tags');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 6.2; WOW64; rv:17.0) Gecko/20100101 Firefox/17.0');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/vnd.github.v3+json'
            ]);
            $lastAll = curl_exec($ch);
            curl_close($ch);
            if ($lastAll) {
                $all = json_decode($lastAll, true);
                if (
                    json_last_error() === JSON_ERROR_NONE
                    &&
                    isset($all[0]['name'])
                    &&
                    preg_match('([\d.]+)', $all[0]['name'], $match)
                ) {
                    $last = $match[0];
                }
            }
		}
		if(!$last) {
			return "{$current} <span class='text-warning'>could not check version</span>";
		}
		Yii::app()->cache->set('getVersion', $last, 21600);
		if(version_compare($current, $last, '<')) {
			return "{$current} <span class='text-error'>new version available <strong>($last)</strong></span>";
		}
		return "{$current} <span class='text-success'>you are using the latest version</span>";
	}

    public static function getRealIp() {
		if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
		} elseif(!empty($_SERVER['HTTP_X_REAL_IP'])) {
			$ip = $_SERVER['HTTP_X_REAL_IP'];
		}else {
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		return substr($ip, 0, 16);
	}
}
