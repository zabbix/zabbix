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
 * and deleted after it. The token (PHPUNIT_HASHICORP_ROOT_TOKEN_ID) must be able to enable secrets engines - KV v2
 * engine with mount point containing slash is enabled at "zbx_vault_macros/kv/" if it does not exist, the mount point
 * is shared between test runs and is not disabled after the suite.
 * If $TELEMETRY_PROVIDERS of the frontend configuration contains ClickHouse provider, its credentials are stored in
 * Vault and testVaultMacros_telemetryQuery checks that server queries ClickHouse with them, otherwise fake
 * credentials are stored and ClickHouse is not needed.
 *
 * @required-components server
 * @suite-components-reuse true
 * @configurationDataProvider withoutPrefixConfigurationProvider
 * @onAfter clearData
 */
class testVaultMacros extends CIntegrationTest {

	const VAULT_MOUNT = 'secret';
	const VAULT_DIR_PREFIX = 'zbx_vault_macros_test_';

	/**
	 * KV v2 mount point containing slash, enabled by prepareData(). Without VaultPrefix secret path is split into
	 * mount point and path inside it at the first literal slash, so slash in the mount point must be percent-encoded.
	 */
	const VAULT_SLASH_MOUNT = 'zbx_vault_macros/kv';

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
		'encoded_escape_prefix' =>	'%%2E%%2E%%2F%s/macros',
		// Secrets outside of VaultPrefix exist and the token can read them: sibling directory whose name starts with
		// the name of VaultPrefix directory, and cubbyhole of the token.
		'escape_prefix_sibling' =>					'../%s_outside/macros',
		'encoded_escape_prefix_sibling' =>			'%%2E%%2E/%s_outside/macros',
		'slash_encoded_escape_prefix_sibling' =>	'..%%2F%s_outside%%2Fmacros',
		'escape_prefix_root_sibling' =>				'../../../../../../v1/secret/data/%s_outside/macros',
		'escape_prefix_cubbyhole' =>				'../../../../../../v1/cubbyhole/%s',
		'encoded_escape_prefix_cubbyhole' =>
				'%%2E%%2E/%%2E%%2E/%%2E%%2E/%%2E%%2E/%%2E%%2E/%%2E%%2E/v1/cubbyhole/%s',
		'slash_encoded_escape_prefix_cubbyhole' =>	'..%%2F..%%2F..%%2F..%%2F..%%2F..%%2Fv1%%2Fcubbyhole%%2F%s'
	];

	/**
	 * Regular secret paths that must not be resolved, relative to the mount point.
	 * Dot segments cannot go above the mount point, so these paths refer to non-existing secrets.
	 */
	const UNRESOLVED_PATHS_WITHOUT_PREFIX = [
		'change_mount' =>			'foo/../secret/%s/macros',
		'escape_mount' =>			'foo/../../secret/data/%s/macros',
		// Dot segments must not leave "/v1/<mount>/data/" to other secrets engine, although cubbyhole of the token
		// exists and returns secret in the same format as KV v2.
		'escape_to_cubbyhole' =>				'secret/../../cubbyhole/%s',
		'encoded_escape_to_cubbyhole' =>		'secret/%%2E%%2E/%%2E%%2E/cubbyhole/%s',
		'slash_encoded_escape_to_cubbyhole' =>	'secret/..%%2F..%%2Fcubbyhole%%2F%s',
		'mount_escape_to_cubbyhole' =>			'..%%2Fv1%%2Fcubbyhole/../%s'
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
	 * Paths of regular secret in mount point containing slash that must resolve.
	 * Placeholders are the same as in LEGIT_PATHS_WITHOUT_PREFIX.
	 */
	const LEGIT_PATHS_SLASH_MOUNT = [
		'slash_mount' =>						'zbx_vault_macros%%2Fkv/%s/macros',
		'slash_mount_lowercase' =>				'zbx_vault_macros%%2fkv/%s/macros',
		'slash_mount_encoded' =>				'zbx_vault_macros%%2F%%6Bv/%s/macros',
		'slash_mount_dot' =>					'zbx_vault_macros%%2Fkv/%s/./macros',
		'slash_mount_dotdot' =>					'zbx_vault_macros%%2Fkv/%s/foo/../macros',
		'slash_mount_escape_mount' =>			'zbx_vault_macros%%2Fkv/../%s/macros',
		'slash_mount_encoded_slash' =>			'zbx_vault_macros%%2Fkv/%s%%2Fmacros',
		'slash_mount_encoded_dotdot' =>			'zbx_vault_macros%%2Fkv/%s/foo/%%2E%%2E/macros',
		'slash_mount_query' =>					'zbx_vault_macros%%2Fkv/%1$s/macros?version=%2$d',
		'slash_mount_fragment' =>				'zbx_vault_macros%%2Fkv/%s/macros#foo',
		'slash_mount_double_encoded_slash' =>	'zbx_vault_macros%%2Fkv/%s/percent%%252Fsecret'
	];

	/**
	 * Regular secret paths in mount point containing slash that must not be resolved.
	 */
	const UNRESOLVED_PATHS_SLASH_MOUNT = [
		// Literal slash separates mount point, "zbx_vault_macros/" mount point does not exist.
		'slash_mount_literal' =>				'zbx_vault_macros/kv/%s/macros',
		// Mount point "zbx_vault_macros%2Fkv" does not exist.
		'slash_mount_double_encoded' =>			'zbx_vault_macros%%252Fkv/%s/macros',
		// No literal slash, so there is no separator between mount point and path.
		'slash_mount_whole_path_encoded' =>		'zbx_vault_macros%%2Fkv%%2F%s%%2Fmacros',
		// Dot segments cannot go above the mount point "foo", so "zbx_vault_macros/kv/data" is part of secret path.
		'slash_mount_escape_from_other_mount' =>	'foo/../../zbx_vault_macros%%2Fkv/data/%s/macros',
		// Dot segments must not leave "/v1/<mount>/data/" to other secrets engine.
		'slash_mount_escape_to_cubbyhole' =>			'zbx_vault_macros%%2Fkv/../../cubbyhole/%s',
		'slash_mount_encoded_escape_to_cubbyhole' =>	'zbx_vault_macros%%2Fkv/%%2E%%2E/%%2E%%2E/cubbyhole/%s'
	];

	/**
	 * Database credentials secret paths that must not be resolved, VaultDBPath is in mount point containing slash.
	 * Placeholders are the same as in LEGIT_PATHS_WITHOUT_PREFIX.
	 */
	const DBCREDID_PATHS_SLASH_MOUNT = [
		'exact' =>						'zbx_vault_macros%%2Fkv/%s/database',
		'lowercase_hex' =>				'zbx_vault_macros%%2fkv/%s/database',
		'case' =>						'zbx_vault_macros%%2Fkv/%s/Database',
		'mount_case' =>					'ZBX_VAULT_MACROS%%2FKV/%s/database',
		'mount_encoded' =>				'zbx_vault_macros%%2F%%6Bv/%s/database',
		'mount_double_encoded' =>		'zbx_vault_macros%%252Fkv/%s/database',
		'mount_dot' =>					'zbx_vault_macros%%2F.%%2Fkv/%s/database',
		'mount_dotdot' =>				'zbx_vault_macros%%2Ffoo%%2F..%%2Fkv/%s/database',
		'mount_encoded_dotdot' =>		'zbx_vault_macros%%2Ffoo%%2F%%2E%%2E%%2Fkv/%s/database',
		'mount_double_slash' =>			'zbx_vault_macros%%2F%%2Fkv/%s/database',
		'mount_leading_slash' =>		'%%2Fzbx_vault_macros%%2Fkv/%s/database',
		'mount_trailing_slash' =>		'zbx_vault_macros%%2Fkv%%2F/%s/database',
		'mount_includes_dir' =>			'zbx_vault_macros%%2Fkv%%2F%s/database',
		'mount_literal_slash' =>		'zbx_vault_macros/kv/%s/database',
		'escape_mount' =>				'foo/../../zbx_vault_macros%%2Fkv/data/%s/database',
		'encoded_escape_mount' =>		'foo/%%2E%%2E/%%2E%%2E/zbx_vault_macros/kv/data/%s/database',
		'dot' =>						'zbx_vault_macros%%2Fkv/%s/./database',
		'dotdot' =>						'zbx_vault_macros%%2Fkv/%s/foo/../database',
		'encoded' =>					'zbx_vault_macros%%2Fkv/%s/%%64atabase',
		'encoded_slash' =>				'zbx_vault_macros%%2Fkv/%s%%2Fdatabase',
		'encoded_dotdot' =>				'zbx_vault_macros%%2Fkv/%s/foo/%%2E%%2E/database',
		'double_encoded_char' =>		'zbx_vault_macros%%2Fkv/%s/%%2564atabase',
		'query' =>						'zbx_vault_macros%%2Fkv/%1$s/database?version=%2$d',
		'fragment' =>					'zbx_vault_macros%%2Fkv/%s/database#foo'
	];

	/**
	 * Database credentials secret paths that must not be resolved, VaultDBPath contains "data" segment.
	 * Server inserts "/data/" after the mount point, so moving "data" and the directories before it into
	 * percent-encoded mount point produces the same request path:
	 * "secret%2Fdata%2Fdir/database" => "/v1/secret%2Fdata%2Fdir/data/database" == "/v1/secret/data/dir/data/database".
	 */
	const DBCREDID_PATHS_DATA_SEGMENT = [
		'exact' =>							'secret/%s/data/database',
		'mount_data_shift' =>				'secret%%2Fdata%%2F%s/database',
		'mount_data_shift_lowercase' =>		'secret%%2fdata%%2f%s/database',
		'mount_data_shift_encoded' =>		'secret%%2F%%64ata%%2F%s/database',
		'mount_data_shift_dotdot' =>		'secret%%2Fdata%%2F%s%%2Ffoo%%2F../database'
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
	 * Versions of secrets written by prepareData(), by location (see getSecretLocations()) and secret name.
	 */
	private static $versions = [];

	/**
	 * Vault API paths (after "/v1/") of secrets written by prepareData(), deleted after test suite.
	 */
	private static $written_secrets = [];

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
	 * Database credentials are in mount point containing percent-encoded slash.
	 */
	public function withoutPrefixSlashMountConfigurationProvider() {
		$dir = rawurlencode(self::VAULT_SLASH_MOUNT).'/'.self::getVaultDir();

		return self::getComponentsConfiguration([
			'VaultDBPath' => $dir.'/database',
			'TelemetryProvider' => self::getTelemetryProvider($dir.'/clickhouse')
		]);
	}

	/**
	 * Mount point containing slash is part of VaultPrefix, so the slash is not percent-encoded.
	 */
	public function withPrefixSlashMountConfigurationProvider() {
		return self::getComponentsConfiguration([
			'VaultPrefix' => '/v1/'.self::VAULT_SLASH_MOUNT.'/data/'.self::getVaultDir().'/',
			'VaultDBPath' => 'database',
			'TelemetryProvider' => self::getTelemetryProvider('clickhouse')
		]);
	}

	/**
	 * Database credentials path contains "data" segment.
	 */
	public function withoutPrefixDataSegmentConfigurationProvider() {
		$dir = self::VAULT_MOUNT.'/'.self::getVaultDir().'/data';

		return self::getComponentsConfiguration([
			'VaultDBPath' => $dir.'/database',
			'TelemetryProvider' => self::getTelemetryProvider($dir.'/clickhouse')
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
	 * Sends request to Vault API.
	 *
	 * @param string     $method
	 * @param string     $path      API path after "/v1/"
	 * @param array|null $data      request body, encoded as JSON
	 *
	 * @throws Exception    if Vault cannot be reached
	 *
	 * @return array    HTTP status code and response body
	 */
	private static function callVault($method, $path, ?array $data = null) {
		$http = [
			'method' => $method,
			'header' => "X-Vault-Token: ".PHPUNIT_HASHICORP_ROOT_TOKEN_ID."\r\n",
			'ignore_errors' => true,
			'timeout' => 10
		];

		if ($data !== null) {
			$http['header'] .= "Content-Type: application/json\r\n";
			$http['content'] = json_encode($data);
		}

		$response = @file_get_contents(PHPUNIT_HASHICORP_ADDRESS.'/v1/'.$path, false,
				stream_context_create(['http' => $http])
		);

		if ($response === false || !isset($http_response_header[0])
				|| !preg_match('/^HTTP\/\S+\s+(\d{3})\b/', $http_response_header[0], $match)) {
			throw new Exception('Cannot connect to Vault at "'.PHPUNIT_HASHICORP_ADDRESS.'".');
		}

		return [(int) $match[1], $response];
	}

	/**
	 * Checks if KV v2 secrets engine is enabled at the mount point.
	 *
	 * @param string $mount
	 *
	 * @throws Exception    on failure or if the mount point is used by other secrets engine
	 *
	 * @return bool
	 */
	private static function isVaultKvMountEnabled($mount) {
		list($status, $response) = self::callVault('GET', 'sys/mounts');
		$result = json_decode($response, true);

		if ($status != 200 || !isset($result['data']) || !is_array($result['data'])) {
			throw new Exception('Cannot list Vault mount points: '.$status.' '.$response);
		}

		if (!array_key_exists($mount.'/', $result['data'])) {
			return false;
		}

		$engine = $result['data'][$mount.'/'];

		if ($engine['type'] !== 'kv' || !isset($engine['options']['version'])
				|| $engine['options']['version'] !== '2') {
			throw new Exception('Vault mount point "'.$mount.'" is not KV v2: '.json_encode($engine));
		}

		return true;
	}

	/**
	 * Enables KV v2 secrets engine at the mount point unless it is already enabled. Vault is shared between parallel
	 * test runs, so the mount point is never disabled and may be enabled by other run at the same time.
	 *
	 * @param string $mount
	 *
	 * @throws Exception    on failure or if the mount point is used by other secrets engine
	 */
	private static function enableVaultKvMount($mount) {
		if (self::isVaultKvMountEnabled($mount)) {
			return;
		}

		list($status, $response) = self::callVault('POST', 'sys/mounts/'.$mount, [
			'type' => 'kv',
			'options' => ['version' => '2']
		]);

		if ($status != 200 && $status != 204 && !self::isVaultKvMountEnabled($mount)) {
			throw new Exception('Cannot enable Vault mount point "'.$mount.'": '.$status.' '.$response);
		}
	}

	/**
	 * Writes KV v2 secret to Vault.
	 *
	 * @param string $path     secret path relative to the mount point
	 * @param array  $data     secret key/value pairs
	 * @param string $mount    mount point
	 *
	 * @throws Exception    on failure
	 *
	 * @return int    version of written secret
	 */
	protected static function writeVaultSecret($path, array $data, $mount = self::VAULT_MOUNT) {
		list($status, $response) = self::callVault('POST', $mount.'/data/'.$path, ['data' => $data]);

		if ($status != 200 && $status != 204) {
			throw new Exception('Cannot write Vault secret "'.$mount.'/'.$path.'": '.$status.' '.$response);
		}

		self::$written_secrets[] = $mount.'/metadata/'.$path;

		$result = json_decode($response, true);

		if (!isset($result['data']['version'])) {
			throw new Exception('Cannot get version of written Vault secret "'.$mount.'/'.$path.'": '.$response);
		}

		return (int) $result['data']['version'];
	}

	/**
	 * Locations of test secrets: mount point and directory, written to Vault by prepareData().
	 *
	 * @return array
	 */
	private static function getSecretLocations() {
		return [
			'default' => ['mount' => self::VAULT_MOUNT, 'dir' => self::getVaultDir()],
			'slash_mount' => ['mount' => self::VAULT_SLASH_MOUNT, 'dir' => self::getVaultDir()],
			'data_segment' => ['mount' => self::VAULT_MOUNT, 'dir' => self::getVaultDir().'/data'],
			// Outside of VaultPrefix, name starts with the name of VaultPrefix directory.
			'outside' => ['mount' => self::VAULT_MOUNT, 'dir' => self::getVaultDir().'_outside']
		];
	}

	/**
	 * Deletes secrets written by prepareData() with all their versions, so the next test suite starts with an empty
	 * directory, even if it gets the same name.
	 *
	 * @throws Exception    on failure
	 */
	private static function deleteVaultSecrets() {
		foreach (self::$written_secrets as $path) {
			list($status, $response) = self::callVault('DELETE', $path);

			if ($status != 200 && $status != 204) {
				throw new Exception('Cannot delete Vault secret "'.$path.'": '.$status.' '.$response);
			}
		}

		self::$written_secrets = [];
		self::$vault_dir = null;
		self::$versions = [];
	}

	/**
	 * Writes database credentials and regular secrets to Vault before server is started.
	 */
	public function prepareData() {
		global $DB;

		self::enableVaultKvMount(self::VAULT_SLASH_MOUNT);

		$provider = self::getClickHouseProvider();

		if ($provider !== null) {
			self::$clickhouse_credentials = [
				'username' => $provider['username'],
				'password' => $provider['password']
			];
		}

		$secrets = [];

		for ($i = 1; $i <= self::LEGIT_MACRO_COUNT; $i++) {
			$secrets['key_'.$i] = 'value_'.$i;
		}

		foreach (self::getSecretLocations() as $name => $location) {
			$mount = $location['mount'];
			$dir = $location['dir'];

			self::$versions[$name]['database'] = self::writeVaultSecret($dir.'/database', [
				'username' => $DB['USER'],
				'password' => $DB['PASSWORD'],
				'note' => self::DB_NOTE_VALUE
			], $mount);

			self::$versions[$name]['clickhouse'] = self::writeVaultSecret($dir.'/clickhouse',
					self::$clickhouse_credentials, $mount
			);

			self::$versions[$name]['macros'] = self::writeVaultSecret($dir.'/macros', $secrets, $mount);

			// URL path is decoded by Vault, encode the name so that it is stored literally.
			self::writeVaultSecret($dir.'/'.rawurlencode(self::PERCENT_SECRET), ['key_1' => 'value_1'], $mount);
		}

		// Cubbyhole of the token used by server, its response has the same "data" object as KV v2 secret.
		// The token is shared between parallel test runs, so the secret has the same unique name as the directory.
		list($status, $response) = self::callVault('POST', 'cubbyhole/'.self::getVaultDir(), [
			'data' => ['key_1' => 'value_1']
		]);

		if ($status != 200 && $status != 204) {
			throw new Exception('Cannot write Vault cubbyhole secret: '.$status.' '.$response);
		}

		self::$written_secrets[] = 'cubbyhole/'.self::getVaultDir();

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
	 * @param string $location          location of secrets referred by paths (see getSecretLocations()), its
	 *                                  secret versions replace the version placeholder of paths
	 *
	 * @return array    item id and expected values by parameter name, NULL means "must not be resolved"
	 */
	private function createVaultMacrosItem($host_name, $base, array $legit_paths, array $unresolved_paths,
			array $dbcredid_paths, array $clickhouse_paths, $location = 'default') {
		$versions = self::$versions[$location];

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
			$locations[$param] = sprintf($path, self::getVaultDir(), $versions['macros']).':key_1';
			$expected[$param] = 'value_1';
		}

		foreach ($unresolved_paths as $name => $path) {
			$param = 'unresolved_path_'.$name;
			$locations[$param] = sprintf($path, self::getVaultDir(), $versions['macros']).':key_1';
			$expected[$param] = null;
		}

		// Database credentials secret is blocked with all its keys.
		$locations['db_note'] = $base.'database:note';
		$expected['db_note'] = null;

		foreach (['database' => $dbcredid_paths, 'clickhouse' => $clickhouse_paths] as $secret => $paths) {
			foreach ($paths as $name => $path) {
				foreach (self::DBCREDID_KEYS as $suffix => $key) {
					$param = $secret.'_'.$name.'_'.$suffix;
					$locations[$param] = sprintf($path, self::getVaultDir(), $versions[$secret]).':'.$key;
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

	/**
	 * Regular secrets in mount point containing slash, the slash is percent-encoded in macros.
	 */
	public function testVaultMacros_slashMount() {
		$this->restartComponents($this->withoutPrefixConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem('test_vault_macros_slash_mount',
				self::VAULT_MOUNT.'/'.self::getVaultDir().'/', self::LEGIT_PATHS_SLASH_MOUNT,
				self::UNRESOLVED_PATHS_SLASH_MOUNT, [], [], 'slash_mount'
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Server reads database credentials from mount point containing percent-encoded slash.
	 */
	public function testVaultMacros_slashMountDBPath() {
		$this->restartComponents($this->withoutPrefixSlashMountConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem('test_vault_macros_slash_mount_db_path',
				rawurlencode(self::VAULT_SLASH_MOUNT).'/'.self::getVaultDir().'/', self::LEGIT_PATHS_SLASH_MOUNT,
				self::UNRESOLVED_PATHS_SLASH_MOUNT, self::DBCREDID_PATHS_SLASH_MOUNT, [], 'slash_mount'
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Mount point containing slash is part of VaultPrefix.
	 */
	public function testVaultMacros_withPrefixSlashMount() {
		$this->restartComponents($this->withPrefixSlashMountConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem(
				'test_vault_macros_with_prefix_slash_mount', '', self::LEGIT_PATHS_WITH_PREFIX,
				self::UNRESOLVED_PATHS_WITH_PREFIX, $this->getDBCredIdPaths(true), $this->getClickHousePaths(true),
				'slash_mount'
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}

	/**
	 * Database credentials path with "data" segment must not be reachable by moving part of it into percent-encoded
	 * mount point.
	 */
	public function testVaultMacros_dataSegmentDBPath() {
		$this->restartComponents($this->withoutPrefixDataSegmentConfigurationProvider());

		list($itemid, $locations, $expected) = $this->createVaultMacrosItem(
				'test_vault_macros_data_segment_db_path', self::VAULT_MOUNT.'/'.self::getVaultDir().'/data/', [], [],
				self::DBCREDID_PATHS_DATA_SEGMENT, [], 'data_segment'
		);

		$this->checkVaultMacroValues($itemid, $locations, $expected);
	}
}
