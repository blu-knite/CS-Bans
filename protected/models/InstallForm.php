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
 * Installer model
 */

class InstallForm extends CFormModel
{
	/**
	 * Host MySQL
	 * @var string
	 */
	public $db_host = 'localhost';

	/**
	 * Name базы данных
	 * @var string
	 */
	public $db_db;

	/**
	 * User базы
	 * @var string
	 */
	public $db_user;

	/**
	 * Password пользователя базы
	 * @var string
	 */
	public $db_pass;

	/**
	 * Table prefix
	 * @var string
	 */
	public $db_prefix = 'amx';

	/**
	 * New admin login
	 * @var string
	 */
	public $login;

	/**
	 * New admin password
	 * @var string
	 */
	public $password;

	/**
	 * Email нового админа
	 * @var string
	 */
	public $email;


	/**
	 * License Agreement
	 * @var boolean
	 */
	public $license;

    /**
     * @var CDbConnection|null
     */
	protected $conn;

	public function rules()
	{
		return array(
			array('db_host, db_db, db_user, db_pass', 'required'),
			array('db_prefix', 'default', 'value' => 'amx'),
			array('login, password, email', 'required', 'except' => 'test'),
			array('login', 'match', 'pattern' => '#^[a-z0-9]+$#i', 'except' => 'test'),
			array('email', 'email', 'except' => 'test'),

			array('license', 'boolean'),
		);
	}

	public function attributeLabels()
	{
		return array(
			'db_host'		=> 'Host',
			'db_db'			=> 'Database',
			'db_user'		=> 'User',
			'db_pass'		=> 'Password',
			'db_prefix'		=> 'Prefix',
			'login'			=> 'Login',
			'password'		=> 'Password',
			'email'			=> 'Email',
			'license'		=> 'License agreement terms',
		);
	}

	/**
	 * Test DB connection
	 * @param boolean $close
	 * @return boolean|string|CDbConnection
	 */
	public function testConnect($close = TRUE, $minVer = '5.0') {

		$dsn = 'mysql:host='.$this->db_host.';dbname='.$this->db_db;
		$this->conn = new CDbConnection($dsn, $this->db_user, $this->db_pass);

		$this->conn->charset = 'utf8';

		try {
			$this->conn->active = TRUE;
		}
		catch(Exception $e) {
			return $e->getMessage();
		}

		if($minVer) {
			if(version_compare($this->conn->serverVersion, $minVer, '<')) {
				return 'DB server version is below minimum required: ' . $minVer;
			}
		}

		if($close) {
			$this->conn->active = FALSE;
			return TRUE;
		}

		return $this->conn;
	}

	/**
	 * System installation
	 * @return boolean|string
	 */
	public function installDB() {

		// Building queries array from file
		$file = __DIR__ . '/../data/install.sql';
		$cmd = explode(';', file_get_contents($file));
		if(!count($cmd)) return FALSE;

		// New connection
		if(!$this->conn) {
			$this->testConnect(FALSE);
		}
		if(!$this->conn->active) {
			$this->conn->active = TRUE;
		}

		try {
			// Executing queries from SQL file
			foreach($cmd AS $sql) {

				$sql = trim($sql);
				if(!$sql) continue;

				$this->conn->createCommand(str_replace('%prefix%', $this->db_prefix, $sql))->execute();
			}

			// Adding admin
			$admin = "INSERT INTO {$this->db_prefix}_webadmins(username, password, level, email) VALUES(:username, :password, :level, :email)";
			$level = 1;
			$passwd = md5($this->password);
			$comm = $this->conn->createCommand($admin);
			$comm->bindParam(':username', $this->login, PDO::PARAM_STR);
			$comm->bindParam(':password', $passwd, PDO::PARAM_STR);
			$comm->bindParam(':level', $level, PDO::PARAM_INT);
			$comm->bindParam(':email', $this->email, PDO::PARAM_STR);
			$comm->execute();
		}
		catch(Exception $e) {
			return $e->getMessage();
		}
/** @var StdClass $cfg */
		// Saving config
        $cfg = '<?php' . PHP_EOL;
        $cfg .= <<<EOL

/** @var conf \$config */

/**
 * System configuration data
 *
 * @author Craft-Soft Team
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All rights reserved.
 * @package CS:Bans
 * @link http://craft-soft.ru/
*/

\$config->db_host	= '$this->db_host';
\$config->db_user	= '$this->db_user';
\$config->db_pass	= '$this->db_pass';
\$config->db_db	= '$this->db_db';
\$config->db_prefix	= '$this->db_prefix';

EOL;

		$cfgFile = __DIR__ . '/../../include/db.config.inc.php';

		if(!@file_put_contents($cfgFile, $cfg)) {
            $this->rollback();
			return 'Failed to save configuration.';
		}

		return TRUE;
	}

    private function rollback()
    {
        if ($this->conn) {
            $sql = <<<SQL
SET FOREIGN_KEY_CHECKS = 0; 
SET @tables = NULL;
SELECT GROUP_CONCAT(table_schema, '.', table_name) INTO @tables
  FROM information_schema.tables 
  WHERE table_schema = '$this->db_db'; -- specify DB name here.

SET @tables = CONCAT('DROP TABLE IF EXISTS ', @tables);
PREPARE stmt FROM @tables;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET FOREIGN_KEY_CHECKS = 1; 
SQL;

            $r = $this->conn->createCommand($sql)->execute();
        }
    }

	protected function afterValidate() {

		if(($err = $this->testConnect()) !== TRUE) {
			$this->addError('', 'Database connection error: ' . $err);
		}

		if(!$this->license) {
			$this->addError('license', 'You have not accepted the license agreement terms');
		}

		parent::afterValidate();
	}
}
