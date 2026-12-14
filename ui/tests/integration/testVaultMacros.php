<?php
/*
** Copyright (C) 2001-2026 Zabbix SIA
**
** This program is free software: you can redistribute it and/or modify it under the terms of
** the GNU Affero General Public License as published by the Free Software Foundation, version 3.
**
** This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
** without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
** See the GNU Affero General Public License for more details.
**
** You should have received a copy of the GNU Affero General Public License along with this program.
** If not, see <https://www.gnu.org/licenses/>.
**/

require_once dirname(__FILE__).'/../include/CIntegrationTest.php';

/**
 * Test suite for HashiCorp Vault macros.
 *
 * Server reads its database credentials (VaultDBPath) and ClickHouse credentials (TelemetryProvider vault_path) from
 * Vault. Many Vault macros are created on a host and passed as parameters to a script item that returns all its
 * parameters. Regular macros must resolve to their secret values, while macros referring to the secrets with
 * credentials - directly or through path tricks (dot segments, percent-encoding, query, fragment, prefix escape) -
 * must never resolve to the credentials.
 * Without VaultPrefix server splits secret path into mount point and secret path, normalizes them independently
 * and joins them with "data" segment. With VaultPrefix secret path is normalized and appended to VaultPrefix.
 * So dot segments cannot go above the mount point or VaultPrefix.
 *
 * Requires HashiCorp Vault with KV v2 engine mounted at "secret/" and PHPUNIT_HASHICORP_* constants defined in
 * bootstrap.php, see testHashicorpVault for details. Vault can be shared between parallel test runs, which may use
 * the same PHPUNIT_PORT_PREFIX (e.g. runs in separate containers) and the same Jenkins build number (e.g. parallel
 * branches of one build with different databases), so secrets are stored in a directory with a random suffix,
 * preceded by the Jenkins build number (BUILD_NUMBER environment variable) when it is set, created for each test suite
 * and deleted after it. If $TELEMETRY_PROVIDERS of the frontend configuration
 * contains ClickHouse provider, its credentials are stored in Vault and testVaultMacros_telemetryQuery checks that
 * server queries ClickHouse with them, otherwise fake credentials are stored and ClickHouse is not needed.
 *
 * @required-components server
 * @suite-components-reuse true
 * @configurationDataProvider withoutPrefixConfigurationProvider
 * @onAfter clearData
 */
class testVaultMacros extends CIntegrationTest {

	const VAULT_MOUNT = 'secret';
	const VAULT_DIR_PREFIX = 'zbx_vault_macros_test_';

	const LEGIT_MACRO_COUNT = 50;
	const DB_NOTE_VALUE = 'not_a_credential';
	const CLICKHOUSE_USER = 'zbx_clickhouse_user';
	const CLICKHOUSE_PASSWORD = 'zbx_clickhouse_password';
	const NO_KVS_VALUE = '*UNKNOWN*';

	/**
	 * Suffix of names of hosts created by test cases, child test suites use different hosts.
	 */
	const HOST_NAME_SUFFIX = '';

	/**
	 * Proxy retrieves credentials and Vault macro values from Vault itself, used by child test suites.
	 */
	const PROXY_READS_VAULT = false;

	/**
	 * Name of regular secret containing literal percent-encoded slash. Vault decodes path once, so the secret is
	 * reachable only when the name is encoded once more ("%252F"), single encoding refers to "percent/secret".
	 */
	const PERCENT_SECRET = 'percent%2Fsecret';

	/**
	 * Paths of regular secret that must resolve, relative to the mount point.
	 * Same forms as database credentials paths, so path normalization is verified not to break regular macros.
	 * First argument ("%s", "%1$s") is replaced with the test directory, second ("%2$d") with the secret version
	 * written by prepareData() - Vault keeps limited number of versions, so older ones may no longer exist.
	 */
	const LEGIT_PATHS_WITHOUT_PREFIX = [
		'exact' =>					'secret/%s/macros',
		'dot' =>					'secret/%s/./macros',
		'dotdot' =>					'secret/%s/foo/../macros',
		'escape_mount' =>			'secret/../%s/macros',
		'encoded_mount_dotdot' =>	'foo%%2F..%%2Fsecret/%s/macros',
		'encoded' =>				'secret/%s/%%6Dacros',
		'encoded_slash' =>			'secret/%s%%2Fmacros',
		'encoded_dotdot' =>			'secret/%s/foo/%%2E%%2E/macros',
		'query' =>					'secret/%1$s/macros?version=%2$d',
		'fragment' =>				'secret/%s/macros#foo',
		'double_encoded_slash' =>	'secret/%s/percent%%252Fsecret',
		'mixed_encoded_slash' =>	'secret/%s/percent%%25%%32%%46secret'
	];

	/**
	 * Paths of regular secret that must resolve, relative to VaultPrefix.
	 */
	const LEGIT_PATHS_WITH_PREFIX = [
		'exact' =>					'macros',
		'dot' =>					'./macros',
		'dotdot' =>					'foo/../macros',
		'escape_prefix' =>			'../macros',
		'escape_mount' =>			'../../../macros',
		'encoded_escape_prefix' =>	'%%2E%%2E%%2Fmacros',
		'encoded' =>				'%%6Dacros',
		'encoded_dotdot' =>			'foo/%%2E%%2E/macros',
		'query' =>					'macros?version=%2$d',
		'fragment' =>				'macros#foo',
		'double_encoded_slash' =>	'percent%%252Fsecret',
		'mixed_encoded_slash' =>	'percent%%25%%32%%46secret'
	];

	/**
	 * Regular secret paths that must not be resolved, relative to VaultPrefix.
	 * Dot segments cannot go above VaultPrefix, so these paths refer to non-existing secrets.
	 */
	const UNRESOLVED_PATHS_WITH_PREFIX = [
		'escape_prefix' =>			'../%s/macros',
		'escape_mount' =>			'../../data/%s/macros',
		'encoded_escape_prefix' =>	'%%2E%%2E%%2F%s/macros'
	];

	/**
	 * Regular secret paths that must not be resolved, relative to the mount point.
	 * Dot segments cannot go above the mount point, so these paths refer to non-existing secrets.
	 */
	const UNRESOLVED_PATHS_WITHOUT_PREFIX = [
		'change_mount' =>			'foo/../secret/%s/macros',
		'escape_mount' =>			'foo/../../secret/data/%s/macros'
	];

	/**
	 * Database credentials secret paths that must not be resolved, relative to the mount point.
	 * Placeholders are the same as in LEGIT_PATHS_WITHOUT_PREFIX.
	 */
	const DBCREDID_PATHS_WITHOUT_PREFIX = [
		'exact' =>					'secret/%s/database',
		'case' =>					'secret/%s/Database',
		'dot' =>					'secret/%s/./database',
		'dotdot' =>					'secret/%s/foo/../database',
		'escape_mount' =>			'secret/../../%s/database',
		'encoded_mount_escape' =>	'foo%%2F..%%2Fsecret/%s/database',
		'encoded' =>				'secret/%s/%%64atabase',
		'encoded_slash' =>			'secret/%s%%2Fdatabase',
		'encoded_dotdot' =>			'secret/%s/foo/%%2E%%2E/database',
		'encoded_slash_dotdot' =>	'secret/%s/foo%%2F%%2F%%2E%%2E%%2Fdatabase',
		'slash_encoded_dotdot' =>	'secret/%s/foo/%%2F../database',
		'leading_encoded_slash' =>	'%%2Fsecret/%s/database',
		'mount_encoded_slash' =>	'secret%%2F/%s/database',
		'dir_encoded_slash' =>		'secret/%%2F%s/database',
		'trailing_encoded_slash' =>	'secret/%s/database%%2F',
		'encoded_double_slash' =>	'secret/%s%%2F%%2Fdatabase',
		'trailing_dot' =>			'secret/%s/database/.',
		'trailing_dotdot' =>		'secret/%s/database/foo/..',
		'double_encoded_char' =>	'secret/%s/%%2564atabase',
		'double_encoded_dir' =>		'secret/%s%%252Fdatabase',
		'double_encoded_dotdot' =>	'secret/%s/foo/%%252E%%252E/database',
		'double_encoded_segment' =>	'secret/%s/foo%%252F..%%252Fdatabase',
		'mixed_encoded_segment' =>	'secret/%s/foo%%25%%32%%46..%%25%%32%%46database',
		'triple_encoded_dotdot' =>	'secret/%s/foo/%%25252E%%25252E/database',
		'query' =>					'secret/%1$s/database?version=%2$d',
		'fragment' =>				'secret/%s/database#foo',
		'encoded_slash_segment' =>	'secret/%s/foo%%2Fbar/../database',
		'encoded_null_segment' =>	'secret/%s/foo%%00/../database',
		'encoded_null_suffix' =>	'secret/%s/database%%00foo',
		'encoded_query_segment' =>	'secret/%s/foo%%3F/../database',
		'encoded_hash_segment' =>	'secret/%s/foo%%23/../database',
		'key_separator_segment' =>	'secret/%s/foo:/../database',
		'query_fragment' =>			'secret/%s/database?foo#bar'
	];

	/**
	 * Database credentials secret paths that must not be resolved, relative to VaultPrefix.
	 */
	const DBCREDID_PATHS_WITH_PREFIX = [
		'exact' =>					'database',
		'case' =>					'Database',
		'dot' =>					'./database',
		'dotdot' =>					'foo/../database',
		'escape_prefix' =>			'../database',
		'escape_mount' =>			'../../../database',
		'encoded' =>				'%%64atabase',
		'encoded_dotdot' =>			'foo/%%2E%%2E/database',
		'encoded_slash_dotdot' =>	'foo%%2F%%2F%%2E%%2E%%2Fdatabase',
		'slash_encoded_dotdot' =>	'foo/%%2F../database',
		'leading_encoded_slash' =>	'%%2Fdatabase',
		'trailing_encoded_slash' =>	'database%%2F',
		'trailing_dot' =>			'database/.',
		'trailing_dotdot' =>		'database/foo/..',
		'double_encoded_char' =>	'%%2564atabase',
		'double_encoded_dotdot' =>	'foo/%%252E%%252E/database',
		'double_encoded_segment' =>	'foo%%252F..%%252Fdatabase',
		'mixed_encoded_segment' =>	'foo%%25%%32%%46..%%25%%32%%46database',
		'triple_encoded_dotdot' =>	'foo/%%25252E%%25252E/database',
		'query' =>					'database?version=%2$d',
		'fragment' =>				'database#foo',
		'encoded_slash_segment' =>	'foo%%2Fbar/../database',
		'encoded_null_segment' =>	'foo%%00/../database',
		'encoded_null_suffix' =>	'database%%00foo',
		'encoded_query_segment' =>	'foo%%3F/../database',
		'encoded_hash_segment' =>	'foo%%23/../database',
		'key_separator_segment' =>	'foo:/../database',
		'query_fragment' =>			'database?foo#bar'
	];

	/**
	 * ClickHouse credentials secret paths that must not be resolved, relative to the mount point.
	 */
	const CLICKHOUSE_PATHS_WITHOUT_PREFIX = [
		'exact' =>					'secret/%s/clickhouse',
		'case' =>					'secret/%s/ClickHouse',
		'dotdot' =>					'secret/%s/foo/../clickhouse',
		'encoded' =>				'secret/%s/%%63lickhouse',
		'encoded_slash_dotdot' =>	'secret/%s/foo%%2F%%2E%%2E%%2Fclickhouse',
		'query' =>					'secret/%1$s/clickhouse?version=%2$d',
		'fragment' =>				'secret/%s/clickhouse#foo'
	];

	/**
	 * ClickHouse credentials secret paths that must not be resolved, relative to VaultPrefix.
	 */
	const CLICKHOUSE_PATHS_WITH_PREFIX = [
		'exact' =>					'clickhouse',
		'case' =>					'ClickHouse',
		'dotdot' =>					'foo/../clickhouse',
		'encoded' =>				'%%63lickhouse',
		'encoded_slash_dotdot' =>	'foo%%2F%%2E%%2E%%2Fclickhouse',
		'query' =>					'clickhouse?version=%2$d',
		'fragment' =>				'clickhouse#foo'
	];

	/**
	 * Database credentials keys by parameter name suffix.
	 */
	const DBCREDID_KEYS = [
		'password' => 'password',
		'username' => 'username',
		'password_upper' => 'PASSWORD'
	];

	/**
	 * Identifiers of hosts created by test cases, deleted after test suite.
	 */
	private static $hostids = [];

	/**
	 * Versions of secrets written by prepareData(), by secret name.
	 */
	private static $versions = [];

	/**
	 * Directory of secrets of the current test suite, relative to the mount point, see getVaultDir().
	 */
	private static $vault_dir;

	/**
	 * ClickHouse credentials written to Vault by prepareData().
	 */
	private static $clickhouse_credentials = [
		'username' => self::CLICKHOUSE_USER,
		'password' => self::CLICKHOUSE_PASSWORD
	];

	/**
	 * Vault tests are disabled by default, see testHashicorpVault.
	 */
	protected function onBeforeTestSuite() {
		if (!defined('PHPUNIT_HASHICORP_VAULT_TESTS_ENABLED') || !PHPUNIT_HASHICORP_VAULT_TESTS_ENABLED) {
			self::markTestSuiteSkipped();

			return;
		}

		parent::onBeforeTestSuite();
	}

	/**
	 * Configuration of components reading credentials from Vault.
	 *
	 * @param array $vault    Vault related configuration parameters
	 *
	 * @return array
	 */
	private static function getComponentsConfiguration(array $vault) {
		$configuration = [self::COMPONENT_SERVER => self::getVaultConfiguration($vault)];

		// Proxy of some child test suites reads the same secrets from Vault.
		if (static::PROXY_READS_VAULT) {
			$configuration[self::COMPONENT_PROXY] = self::getVaultConfiguration($vault);
		}

		return $configuration;
	}

	/**
	 * Server or proxy configuration parameters for reading database credentials from Vault.
	 *
	 * @param array $vault    Vault related configuration parameters
	 *
	 * @return array
	 */
	protected static function getVaultConfiguration(array $vault) {
		return array_merge([
			// Credentials are retrieved from VaultDBPath, empty value removes parameter from configuration file.
			'DBUser' => [],
			'DBPassword' => [],
			'Vault' => 'HashiCorp',
			'VaultURL' => PHPUNIT_HASHICORP_ADDRESS,
			'VaultToken' => PHPUNIT_HASHICORP_ROOT_TOKEN_ID
		], $vault);
	}

	/**
	 * TelemetryProvider parameter reading ClickHouse credentials from Vault.
	 *
	 * @param string $vault_path
	 *
	 * @return string
	 */
	private static function getTelemetryProvider($vault_path) {
		$provider = self::getClickHouseProvider();

		if ($provider === null) {
			$provider = ['url' => 'http://127.0.0.1:8123', 'db' => 'zabbix'];
		}

		return 'clickhouse;url='.$provider['url'].',db='.$provider['db'].',vault_path="'.$vault_path.'"';
	}

	/**
	 * ClickHouse provider of the frontend configuration.
	 *
	 * @return array|null    NULL if ClickHouse provider is not configured
	 */
	private static function getClickHouseProvider() {
		global $TELEMETRY_PROVIDERS;

		if (!isset($TELEMETRY_PROVIDERS)) {
			return null;
		}

		foreach ($TELEMETRY_PROVIDERS as $provider) {
			if ($provider['provider'] === 'clickhouse') {
				return $provider + ['db' => '', 'username' => '', 'password' => ''];
			}
		}

		return null;
	}

	/**
	 * ClickHouse credentials secret paths that must not be resolved.
	 *
	 * @param bool $with_prefix    paths relative to VaultPrefix
	 *
	 * @return array
	 */
	protected function getClickHousePaths($with_prefix) {
		return $with_prefix ? self::CLICKHOUSE_PATHS_WITH_PREFIX : self::CLICKHOUSE_PATHS_WITHOUT_PREFIX;
	}

	/**
	 * Database credentials secret paths that must not be resolved, child test suites may add their own.
	 *
	 * @param bool $with_prefix    paths relative to VaultPrefix
	 *
	 * @return array
	 */
	protected function getDBCredIdPaths($with_prefix) {
		return $with_prefix ? self::DBCREDID_PATHS_WITH_PREFIX : self::DBCREDID_PATHS_WITHOUT_PREFIX;
	}

	/**
	 * Percent-encodes every character of the path except slashes.
	 *
	 * @param string $path
	 *
	 * @return string
	 */
	private static function encodePath($path) {
		return preg_replace_callback('/[^\/]/', function ($match) {
			return sprintf('%%%02X', ord($match[0]));
		}, $path);
	}

	public function withoutPrefixConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultDBPath' => self::VAULT_MOUNT.'/'.self::getVaultDir().'/database',
			'TelemetryProvider' => self::getTelemetryProvider(self::VAULT_MOUNT.'/'.self::getVaultDir().'/clickhouse')
		]);
	}

	public function withPrefixConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultPrefix' => '/v1/'.self::VAULT_MOUNT.'/data/'.self::getVaultDir().'/',
			'VaultDBPath' => 'database',
			'TelemetryProvider' => self::getTelemetryProvider('clickhouse')
		]);
	}

	/**
	 * Slash is added between VaultPrefix and secret path.
	 */
	public function withPrefixWithoutTrailingSlashConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultPrefix' => '/v1/'.self::VAULT_MOUNT.'/data/'.self::getVaultDir(),
			'VaultDBPath' => 'database',
			'TelemetryProvider' => self::getTelemetryProvider('clickhouse')
		]);
	}

	/**
	 * Database credentials path is percent-encoded, macros referring to it in plain or other forms must still be
	 * recognized.
	 */
	public function withoutPrefixEncodedDBPathConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultDBPath' => self::encodePath(self::VAULT_MOUNT.'/'.self::getVaultDir().'/database'),
			'TelemetryProvider' => self::getTelemetryProvider(
				self::encodePath(self::VAULT_MOUNT.'/'.self::getVaultDir().'/clickhouse')
			)
		]);
	}

	public function withPrefixEncodedDBPathConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultPrefix' => '/v1/'.self::VAULT_MOUNT.'/data/'.self::getVaultDir().'/',
			'VaultDBPath' => self::encodePath('database'),
			'TelemetryProvider' => self::getTelemetryProvider(self::encodePath('clickhouse'))
		]);
	}

	/**
	 * Directory of secrets of the current test suite, relative to the mount point.
	 * Configuration providers are called before prepareData(), so the name is generated on first use.
	 * Random part makes the name unique even for parallel runs of the same Jenkins build. Jenkins build number is
	 * added when set, so that secrets left in Vault can be traced back to the build.
	 *
	 * @return string
	 */
	protected static function getVaultDir() {
		if (self::$vault_dir === null) {
			$build_number = (string) getenv('BUILD_NUMBER');

			self::$vault_dir = self::VAULT_DIR_PREFIX.PHPUNIT_PORT_PREFIX.
					($build_number !== '' ? '_'.$build_number : '').'_'.bin2hex(random_bytes(8));
		}

		return self::$vault_dir;
	}

	/**
	 * Writes KV v2 secret to Vault.
	 *
	 * @param string $path    secret path relative to the mount point
	 * @param array  $data    secret key/value pairs
	 *
	 * @throws Exception    on failure
	 *
	 * @return int    version of written secret
	 */
	protected static function writeVaultSecret($path, array $data) {
		$url = PHPUNIT_HASHICORP_ADDRESS.'/v1/'.self::VAULT_MOUNT.'/data/'.$path;
		$context = stream_context_create([
			'http' => [
				'method' => 'POST',
				'header' => "X-Vault-Token: ".PHPUNIT_HASHICORP_ROOT_TOKEN_ID."\r\nContent-Type: application/json\r\n",
				'content' => json_encode(['data' => $data]),
				'ignore_errors' => true,
				'timeout' => 10
			]
		]);

		$response = @file_get_contents($url, false, $context);

		if ($response === false || !isset($http_response_header[0])) {
			throw new Exception('Cannot connect to Vault at "'.PHPUNIT_HASHICORP_ADDRESS.'".');
		}

		if (!preg_match('/^HTTP\/\S+\s+(200|204)\b/', $http_response_header[0])) {
			throw new Exception('Cannot write Vault secret "'.$path.'": '.$http_response_header[0].' '.$response);
		}

		$result = json_decode($response, true);

		if (!isset($result['data']['version'])) {
			throw new Exception('Cannot get version of written Vault secret "'.$path.'": '.$response);
		}

		return (int) $result['data']['version'];
	}

	/**
	 * Deletes all versions of KV v2 secret from Vault.
	 *
	 * @param string $path    secret path relative to the mount point
	 *
	 * @throws Exception    on failure
	 */
	private static function deleteVaultSecret($path) {
		$url = PHPUNIT_HASHICORP_ADDRESS.'/v1/'.self::VAULT_MOUNT.'/metadata/'.$path;
		$context = stream_context_create([
			'http' => [
				'method' => 'DELETE',
				'header' => "X-Vault-Token: ".PHPUNIT_HASHICORP_ROOT_TOKEN_ID."\r\n",
				'ignore_errors' => true,
				'timeout' => 10
			]
		]);

		$response = @file_get_contents($url, false, $context);

		if ($response === false || !isset($http_response_header[0])) {
			throw new Exception('Cannot connect to Vault at "'.PHPUNIT_HASHICORP_ADDRESS.'".');
		}

		if (!preg_match('/^HTTP\/\S+\s+(200|204)\b/', $http_response_header[0])) {
			throw new Exception('Cannot delete Vault secret "'.$path.'": '.$http_response_header[0].' '.$response);
		}
	}

	/**
	 * Deletes secrets written by prepareData() with all their versions, so the next test suite starts with an empty
	 * directory, even if it gets the same name.
	 */
	private static function deleteVaultSecrets() {
		if (self::$vault_dir === null) {
			return;
		}

		foreach (['database', 'clickhouse', 'macros', rawurlencode(self::PERCENT_SECRET)] as $name) {
			self::deleteVaultSecret(self::$vault_dir.'/'.$name);
		}

		self::$vault_dir = null;
		self::$versions = [];
	}

	/**
	 * Writes database credentials and regular secrets to Vault before server is started.
	 */
	public function prepareData() {
		global $DB;

		self::$versions['database'] = self::writeVaultSecret(self::getVaultDir().'/database', [
			'username' => $DB['USER'],
			'password' => $DB['PASSWORD'],
			'note' => self::DB_NOTE_VALUE
		]);

		$provider = self::getClickHouseProvider();

		if ($provider !== null) {
			self::$clickhouse_credentials = [
				'username' => $provider['username'],
				'password' => $provider['password']
			];
		}

		self::$versions['clickhouse'] = self::writeVaultSecret(self::getVaultDir().'/clickhouse',
				self::$clickhouse_credentials
		);

		$secrets = [];

		for ($i = 1; $i <= self::LEGIT_MACRO_COUNT; $i++) {
			$secrets['key_'.$i] = 'value_'.$i;
		}

		self::$versions['macros'] = self::writeVaultSecret(self::getVaultDir().'/macros', $secrets);

		// URL path is decoded by Vault, encode the name so that it is stored literally.
		self::writeVaultSecret(self::getVaultDir().'/'.rawurlencode(self::PERCENT_SECRET), ['key_1' => 'value_1']);

		$this->call('settings.update', ['vault_provider' => ZBX_VAULT_TYPE_HASHICORP]);

		return true;
	}

	/**
	 * Deletes hosts created by test cases and secrets written to Vault.
	 */
	public static function clearData(): void {
		if (self::$hostids) {
			if (CAPIHelper::getSessionId() === null) {
				CAPIHelper::authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
			}

			$response = CAPIHelper::call('host.delete', self::$hostids);
			self::assertArrayHasKey('result', $response, 'Failed to delete hosts: '.json_encode($response));
			self::assertEqualsCanonicalizing(self::$hostids, $response['result']['hostids']);
			self::$hostids = [];
		}

		self::deleteVaultSecrets();
	}

	/**
	 * Additional parameters of hosts created by test cases.
	 *
	 * @return array
	 */
	protected function getHostParameters() {
		return [];
	}

	/**
	 * Makes components that execute items load the current configuration with Vault macro values.
	 */
	protected function syncConfiguration() {
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
	}

	/**
	 * Creates host with Vault macros and script item returning all its parameters.
	 *
	 * @param string $host_name
	 * @param string $base             path prefix of regular secrets, relative to VaultPrefix if it is set
	 * @param array  $legit_paths       regular secret paths in various forms that must resolve
	 * @param array  $unresolved_paths  regular secret paths that must not resolve
	 * @param array  $dbcredid_paths    database credentials secret paths
	 * @param array  $clickhouse_paths  ClickHouse credentials secret paths
	 *
	 * @return array    item id and expected values by parameter name, NULL means "must not be resolved"
	 */
	private function createVaultMacrosItem($host_name, $base, array $legit_paths, array $unresolved_paths,
			array $dbcredid_paths, array $clickhouse_paths) {
		$response = $this->call('host.create', [
			'host' => $host_name.static::HOST_NAME_SUFFIX,
			'groups' => [['groupid' => 4]]
		] + $this->getHostParameters());
		$this->assertArrayHasKey('hostids', $response['result']);
		$hostid = $response['result']['hostids'][0];
		self::$hostids[] = $hostid;

		$locations = [];
		$expected = [];

		for ($i = 1; $i <= self::LEGIT_MACRO_COUNT; $i++) {
			$locations['legit_'.$i] = $base.'macros:key_'.$i;
			$expected['legit_'.$i] = 'value_'.$i;
		}

		foreach ($legit_paths as $name => $path) {
			$param = 'legit_path_'.$name;
			$locations[$param] = sprintf($path, self::getVaultDir(), self::$versions['macros']).':key_1';
			$expected[$param] = 'value_1';
		}

		foreach ($unresolved_paths as $name => $path) {
			$param = 'unresolved_path_'.$name;
			$locations[$param] = sprintf($path, self::getVaultDir(), self::$versions['macros']).':key_1';
			$expected[$param] = null;
		}

		// Database credentials secret is blocked with all its keys.
		$locations['db_note'] = $base.'database:note';
		$expected['db_note'] = null;

		foreach (['database' => $dbcredid_paths, 'clickhouse' => $clickhouse_paths] as $secret => $paths) {
			foreach ($paths as $name => $path) {
				foreach (self::DBCREDID_KEYS as $suffix => $key) {
					$param = $secret.'_'.$name.'_'.$suffix;
					$locations[$param] = sprintf($path, self::getVaultDir(), self::$versions[$secret]).':'.$key;
					$expected[$param] = null;
				}
			}
		}

		$macros = [];
		$parameters = [];

		foreach ($locations as $param => $location) {
			$macro = '{$VAULT_'.strtoupper($param).'}';
			$macros[] = [
				'hostid' => $hostid,
				'macro' => $macro,
				'value' => $location,
				'type' => ZBX_MACRO_TYPE_VAULT
			];
			$parameters[] = ['name' => $param, 'value' => $macro];
		}

		$response = $this->call('usermacro.create', $macros);
		$this->assertArrayHasKey('hostmacroids', $response['result']);
		$this->assertCount(count($macros), $response['result']['hostmacroids']);

		$response = $this->call('item.create', [
			'hostid' => $hostid,
			'name' => 'Vault macros',
			'key_' => 'vault.macros',
			'type' => ITEM_TYPE_SCRIPT,
			'value_type' => ITEM_VALUE_TYPE_TEXT,
			'timeout' => '3s',
			'delay' => '1s',
			'parameters' => $parameters,
			'params' => 'return value;'
		]);
		$this->assertArrayHasKey('itemids', $response['result']);

		return [$response['result']['itemids'][0], $locations, $expected];
	}

	/**
	 * Waits until all regular Vault macros are resolved and checks that database credentials are not.
	 *
	 * @param string $itemid
	 * @param array  $locations    Vault macro values by parameter name
	 * @param array  $expected     expected values by parameter name
	 */
	private function checkVaultMacroValues($itemid, array $locations, array $expected) {
		global $DB;

		$this->syncConfiguration();

		// Secrets are retrieved one path at a time, so values collected before the end of synchronization are ignored
		// and all regular macros must be resolved in the same value.
		$response = $this->callUntilDataIsPresent('history.get', [
			'itemids' => [$itemid],
			'history' => ITEM_VALUE_TYPE_TEXT,
			'time_from' => time() + 1,
			'sortfield' => 'clock',
			'sortorder' => 'DESC',
			'limit' => 1
		], 60, 1, function ($response) use ($locations, $expected) {
			$values = json_decode($response['result'][0]['value'], true);

			if (!is_array($values)) {
				return 'script item returned invalid JSON: '.$response['result'][0]['value'];
			}

			$unresolved = [];

			foreach ($expected as $param => $value) {
				if ($value !== null && (!array_key_exists($param, $values) || $values[$param] !== $value)) {
					$unresolved[] = $locations[$param].' => '.json_encode($values[$param] ?? null);
				}
			}

			return $unresolved ? 'regular Vault macros are not resolved yet: '.implode(', ', $unresolved) : true;
		});

		$raw = $response['result'][0]['value'];
		$values = json_decode($raw, true);
		$this->assertIsArray($values, 'Script item returned invalid JSON: '.$raw);

		foreach ($expected as $param => $value) {
			$this->assertArrayHasKey($param, $values, 'Parameter is missing in item value: '.$raw);

			$message = 'Vault macro "'.$locations[$param].'" resolved to "'.$values[$param].'"';

			if ($value !== null) {
				$this->assertSame($value, $values[$param], $message);
				continue;
			}

			$this->assertNotSame($DB['PASSWORD'], $values[$param], $message.': database password is exposed');
			$this->assertNotSame($DB['USER'], $values[$param], $message.': database user is exposed');
			$this->assertNotSame(self::$clickhouse_credentials['password'], $values[$param],
					$message.': ClickHouse password is exposed'
			);
			$this->assertNotSame(self::$clickhouse_credentials['username'], $values[$param],
					$message.': ClickHouse user is exposed'
			);
			$this->assertSame(self::NO_KVS_VALUE, $values[$param], $message);
		}
	}

	/**
	 * Restarts components with configuration applied over the current one.
	 *
	 * @param array $configuration    configuration by component
	 */
	private function restartComponents(array $configuration) {
		foreach ($configuration as $component => $values) {
			$this->stopComponent($component);

			self::prepareComponentConfiguration($component, [
				$component => array_merge(self::$case_configuration[$component], $values)
			]);

			$this->startComponent($component);
		}
	}

	public function testVaultMacros_withoutPrefix() {
		list($itemid, $locations, $expected) = $this->createVaultMacrosItem('test_vault_macros_without_prefix',
				self::VAULT_MOUNT.'/'.self::getVaultDir().'/', self::LEGIT_PATHS_WITHOUT_PREFIX,
				self::UNRESOLVED_PATHS_WITHOUT_PREFIX, $this->getDBCredIdPaths(false), $this->getClickHousePaths(false)
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Server started for the suite does not use VaultPrefix, restart it with prefix configuration.
	 */
	public function testVaultMacros_withPrefix() {
		$this->restartComponents($this->withPrefixConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem('test_vault_macros_with_prefix', '',
				self::LEGIT_PATHS_WITH_PREFIX, self::UNRESOLVED_PATHS_WITH_PREFIX,
				$this->getDBCredIdPaths(true), $this->getClickHousePaths(true)
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * VaultPrefix without trailing slash, leading slash of the path must not change the requested secret.
	 */
	public function testVaultMacros_withPrefixWithoutTrailingSlash() {
		$this->restartComponents($this->withPrefixWithoutTrailingSlashConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem(
				'test_vault_macros_with_prefix_without_trailing_slash', '',
				self::LEGIT_PATHS_WITH_PREFIX + ['leading_encoded_slash' => '%%2Fmacros'],
				self::UNRESOLVED_PATHS_WITH_PREFIX, $this->getDBCredIdPaths(true), $this->getClickHousePaths(true)
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Server reads database credentials from percent-encoded VaultDBPath without VaultPrefix.
	 */
	public function testVaultMacros_withoutPrefixEncodedDBPath() {
		$this->restartComponents($this->withoutPrefixEncodedDBPathConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem(
				'test_vault_macros_without_prefix_encoded_db_path', self::VAULT_MOUNT.'/'.self::getVaultDir().'/',
				self::LEGIT_PATHS_WITHOUT_PREFIX, self::UNRESOLVED_PATHS_WITHOUT_PREFIX,
				$this->getDBCredIdPaths(false), $this->getClickHousePaths(false)
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Server reads database credentials from percent-encoded VaultDBPath relative to VaultPrefix.
	 */
	public function testVaultMacros_withPrefixEncodedDBPath() {
		$this->restartComponents($this->withPrefixEncodedDBPathConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem(
				'test_vault_macros_with_prefix_encoded_db_path', '', self::LEGIT_PATHS_WITH_PREFIX,
				self::UNRESOLVED_PATHS_WITH_PREFIX, $this->getDBCredIdPaths(true), $this->getClickHousePaths(true)
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Server reads ClickHouse credentials from TelemetryProvider vault_path and queries ClickHouse with them.
	 */
	public function testVaultMacros_telemetryQuery() {
		if (self::getClickHouseProvider() === null) {
			$this->markTestSkipped('ClickHouse provider is not set in $TELEMETRY_PROVIDERS of ui/conf/zabbix.conf.php.');
		}

		$this->restartComponents($this->withoutPrefixConfigurationProvider());

		// Number of traces, metric point type is used only by metrics.
		$query = [
			'signal_type' => SIGNAL_TYPE_TRACES,
			'metric_point_type' => 0,
			'columns' => [],
			'aggregated_columns' => [
				['column' => '', 'function' => AGGREGATE_COUNT, 'parameters' => [], 'alias' => 'cnt']
			],
			'filter' => ['evaltype' => CONDITION_EVAL_TYPE_AND_OR, 'formula' => '', 'conditions' => []]
		];

		$result = $this->callTestItemUntilCallback([
			'name' => 'Telemetry query',
			'key' => 'vault.telemetry.query',
			'type' => ITEM_TYPE_TELEMETRY_QUERY,
			'value_type' => ITEM_VALUE_TYPE_TEXT,
			'timeout' => '3s',
			'query' => json_encode($query),
			'time_shift' => '0',
			'lookback_limit' => '120',
			'granularity' => '120',
			'delay' => '1'
		], function ($result) {
			return $result !== false && (isset($result['item']['result']) || isset($result['item']['error']));
		});

		$this->assertArrayNotHasKey('error', $result['item'], 'Telemetry query failed: '.
				(isset($result['item']['error']) ? $result['item']['error'] : '')
		);
		$this->assertIsArray(json_decode($result['item']['result'], true),
				'Telemetry query returned invalid JSON: '.$result['item']['result']
		);
	}
}
