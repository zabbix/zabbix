<?php declare(strict_types = 1);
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
require_once dirname(__FILE__).'/../include/helpers/CDataHelper.php';
require_once dirname(__FILE__).'/../../include/classes/validators/CApiInputValidator.php';

/**
 * Client that can send any request, used for requests that CZabbixServer has no method for.
 */
class CTlsListenClient extends CZabbixClient {

	public function sendRequest(array $params) {
		return $this->request($params);
	}

	/**
	 * @inheritdoc
	 */
	protected function normalizeResponse(array &$response): bool {
		// Response for zabbix.stats queue request contains queue size without data.
		if (array_key_exists('response', $response) && $response['response'] === self::RESPONSE_SUCCESS
				&& !array_key_exists('data', $response) && array_key_exists('queue', $response)) {
			$response['data'] = ['queue' => $response['queue']];
			unset($response['queue']);
		}

		return parent::normalizeResponse($response);
	}
}

/**
 * Test suite for TLSListen=required on server and active proxy.
 *
 * Every component is set up with certificate encryption and every request that reaches a trapper is sent over TLS:
 *  1. Frontend requests (status.get, queue.get, item.test, expressions.evaluate, alert.send, report.test, command,
 *     history.push) from a client with TLSFrontendAccept=cert, FrontendAllowedIP and issuer/subject checks.
 *  2. Zabbix agent and Zabbix agent 2: passive checks, active checks, agent data, heartbeat; sender data.
 *  3. zabbix.stats over TLS and the unencrypted zabbix.stats exception for StatsAllowedIP.
 *  4. Requests that must be refused: unencrypted, wrong frontend certificate, every frontend request from not allowed
 *     address, zabbix.stats unencrypted and over TLS from address not in StatsAllowedIP,
 *     unencrypted stats request over the 2KB limit, agent certificate used for frontend requests from address in
 *     FrontendAllowedIP and when FrontendAllowedIP is not set.
 *  5. Active proxy with TLSListen=required: configuration and data exchange with server, agents and sender talking
 *     to proxy, item.test and script execution through proxy.
 *  6. The same data collection with Zabbix agent, Zabbix agent 2, sender and active proxy using PSK instead of
 *     certificate, PSK that does not match is refused.
 *
 * @onAfter clearData
 */
class testTlsListen extends CIntegrationTest {

	const CA_SUBJECT = 'CN=tls_listen_ca';
	const SERVER_SUBJECT = 'CN=tls_listen_server';
	const PROXY_SUBJECT = 'CN=tls_listen_proxy';
	const FRONTEND_SUBJECT = 'CN=tls_listen_frontend';
	const AGENT_SUBJECT = 'CN=tls_listen_agent';
	const AGENT2_SUBJECT = 'CN=tls_listen_agent2';

	const PROXY_NAME = 'tls_listen_proxy';
	const HOST_AGENT = 'tls_listen_agent';
	const HOST_AGENT2 = 'tls_listen_agent2';
	const HOST_PROXY_AGENT = 'tls_listen_proxy_agent';
	const HOST_PROXY_AGENT2 = 'tls_listen_proxy_agent2';

	const PSK_PROXY_NAME = 'tls_listen_psk_proxy';
	const HOST_PSK_AGENT = 'tls_listen_psk_agent';
	const HOST_PSK_AGENT2 = 'tls_listen_psk_agent2';
	const HOST_PSK_PROXY_AGENT = 'tls_listen_psk_proxy_agent';
	const HOST_PSK_PROXY_AGENT2 = 'tls_listen_psk_proxy_agent2';

	// PSK identity is "tls_listen_psk_" followed by the key name.
	const PSK_KEYS = [
		'agent' => '9aef2a4a514d2d2467c6918b931058dcb892beddf77eb59e0531308fe96f85da',
		'agent2' => '32120fab408836e615841a341848250145d1d5ab81f8989a62bd9fb7b6f38bbe',
		'proxy' => 'c5144dda07f81b058062e03831ecab649fc41df88bbdbcc1705bb3c64be62321',
		'wrong' => '5b0c86e2d0b1f4a3c7e98d26a1f04b3e7c2d95a8f61e0b4d3a7c89e2f1b05d64'
	];

	const TRAPPER_KEY = 'tls.listen.trap';
	const SCRIPT_OUTPUT = 'tls_listen_script_ok';
	const NONEXISTENT_ID = '999999999999';

	private static $certs = [];
	private static $cert_dir;
	private static $proxyid;
	private static $psk_proxyid;
	private static $hostids = [];
	private static $itemids = [];
	private static $scriptids = [];

	/**
	 * @inheritdoc
	 */
	public function prepareData() {
		if ($this->detectTLSLibrary() === 'none') {
			$this->markTestSkipped('Server compiled without TLS support; skipping TLSListen tests.');
		}

		if (!extension_loaded('openssl')) {
			$this->markTestSkipped('PHP OpenSSL extension is not available; skipping TLSListen tests.');
		}

		$response = $this->call('proxy.create', [
			'name' => self::PROXY_NAME,
			'operating_mode' => PROXY_OPERATING_MODE_ACTIVE,
			'tls_accept' => HOST_ENCRYPTION_CERTIFICATE,
			'tls_issuer' => self::CA_SUBJECT,
			'tls_subject' => self::PROXY_SUBJECT
		]);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$proxyid = $response['result']['proxyids'][0];

		$response = $this->call('proxy.create', [
			'name' => self::PSK_PROXY_NAME,
			'operating_mode' => PROXY_OPERATING_MODE_ACTIVE,
			'tls_accept' => HOST_ENCRYPTION_PSK,
			'tls_psk_identity' => self::pskIdentity('proxy'),
			'tls_psk' => self::PSK_KEYS['proxy']
		]);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$psk_proxyid = $response['result']['proxyids'][0];

		$agent_port = (string) $this->getConfigurationValue(self::COMPONENT_AGENT, 'ListenPort');
		$agent2_port = (string) $this->getConfigurationValue(self::COMPONENT_AGENT2, 'ListenPort');
		$by_proxy = [
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyid
		];
		$by_psk_proxy = [
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$psk_proxyid
		];

		$result = CDataHelper::createHosts([
			self::hostDefinition(self::HOST_AGENT, $agent_port, self::certTls(self::AGENT_SUBJECT), true),
			self::hostDefinition(self::HOST_AGENT2, $agent2_port, self::certTls(self::AGENT2_SUBJECT), false),
			self::hostDefinition(self::HOST_PROXY_AGENT, $agent_port, self::certTls(self::AGENT_SUBJECT), true)
				+ $by_proxy,
			self::hostDefinition(self::HOST_PROXY_AGENT2, $agent2_port, self::certTls(self::AGENT2_SUBJECT), false)
				+ $by_proxy,
			self::hostDefinition(self::HOST_PSK_AGENT, $agent_port, self::pskTls('agent'), true),
			self::hostDefinition(self::HOST_PSK_AGENT2, $agent2_port, self::pskTls('agent2'), false),
			self::hostDefinition(self::HOST_PSK_PROXY_AGENT, $agent_port, self::pskTls('agent'), true)
				+ $by_psk_proxy,
			self::hostDefinition(self::HOST_PSK_PROXY_AGENT2, $agent2_port, self::pskTls('agent2'), false)
				+ $by_psk_proxy
		]);
		self::$hostids = $result['hostids'];
		self::$itemids = $result['itemids'];

		$response = $this->call('script.create', [
			[
				'name' => 'TLSListen script on server',
				'type' => ZBX_SCRIPT_TYPE_CUSTOM_SCRIPT,
				'command' => 'echo '.self::SCRIPT_OUTPUT,
				'scope' => ZBX_SCRIPT_SCOPE_HOST,
				'execute_on' => ZBX_SCRIPT_EXECUTE_ON_SERVER
			],
			[
				'name' => 'TLSListen script on proxy',
				'type' => ZBX_SCRIPT_TYPE_CUSTOM_SCRIPT,
				'command' => 'echo '.self::SCRIPT_OUTPUT,
				'scope' => ZBX_SCRIPT_SCOPE_HOST,
				'execute_on' => ZBX_SCRIPT_EXECUTE_ON_PROXY
			]
		]);
		$this->assertArrayHasKey('scriptids', $response['result']);
		self::$scriptids = [
			'server' => $response['result']['scriptids'][0],
			'proxy' => $response['result']['scriptids'][1]
		];

		return true;
	}

	/**
	 * Remove scripts, hosts, proxy and certificates created during the suite.
	 */
	public static function clearData(): void {
		if (self::$scriptids) {
			CDataHelper::call('script.delete', array_values(self::$scriptids));
			self::$scriptids = [];
		}

		if (self::$hostids) {
			CDataHelper::call('host.delete', array_values(self::$hostids));
			self::$hostids = [];
			self::$itemids = [];
		}

		$proxyids = array_values(array_filter([self::$proxyid, self::$psk_proxyid], 'is_string'));
		if ($proxyids) {
			CDataHelper::call('proxy.delete', $proxyids);
			self::$proxyid = null;
			self::$psk_proxyid = null;
		}

		if (self::$cert_dir !== null) {
			self::removeDirectory(self::$cert_dir);
			self::$cert_dir = null;
			self::$certs = [];
		}
	}

	/**
	 * Host connection settings for certificate encryption.
	 */
	private static function certTls(string $subject): array {
		return [
			'tls_connect' => HOST_ENCRYPTION_CERTIFICATE,
			'tls_issuer' => self::CA_SUBJECT,
			'tls_subject' => $subject
		];
	}

	/**
	 * Host connection settings for PSK encryption.
	 *
	 * @param string $name  key name in PSK_KEYS
	 */
	private static function pskTls(string $name): array {
		return [
			'tls_connect' => HOST_ENCRYPTION_PSK,
			'tls_psk_identity' => self::pskIdentity($name),
			'tls_psk' => self::PSK_KEYS[$name]
		];
	}

	private static function pskIdentity(string $name): string {
		return 'tls_listen_psk_'.$name;
	}

	/**
	 * Write PSK file for component configuration or zabbix_sender.
	 *
	 * @param string $name  key name in PSK_KEYS
	 *
	 * @return string  path to the file
	 */
	private static function pskFile(string $name): string {
		self::certificates();
		$file = self::$cert_dir.$name.'.psk';

		if (!is_file($file) && file_put_contents($file, self::PSK_KEYS[$name]) === false) {
			throw new Exception('Failed to write PSK file "'.$file.'".');
		}

		return $file;
	}

	/**
	 * @param array $tls  host connection settings, see certTls() and pskTls()
	 */
	private static function hostDefinition(string $host, string $port, array $tls, bool $with_trapper): array {
		$items = [
			[
				'name' => 'Passive ping',
				'key_' => 'agent.ping',
				'type' => ITEM_TYPE_ZABBIX,
				'value_type' => ITEM_VALUE_TYPE_UINT64,
				'delay' => '1s'
			],
			[
				'name' => 'Active hostname',
				'key_' => 'agent.hostname',
				'type' => ITEM_TYPE_ZABBIX_ACTIVE,
				'value_type' => ITEM_VALUE_TYPE_TEXT,
				'delay' => '1s'
			]
		];

		if ($with_trapper) {
			$items[] = [
				'name' => 'Trapper',
				'key_' => self::TRAPPER_KEY,
				'type' => ITEM_TYPE_TRAPPER,
				'value_type' => ITEM_VALUE_TYPE_TEXT
			];
		}

		return [
			'host' => $host,
			'interfaces' => [
				'type' => INTERFACE_TYPE_AGENT,
				'main' => 1,
				'useip' => 1,
				'ip' => '127.0.0.1',
				'dns' => '',
				'port' => $port
			],
			'groups' => ['groupid' => 4],
			'status' => HOST_STATUS_NOT_MONITORED,
			'tls_accept' => $tls['tls_connect'],
			'items' => $items
		] + $tls;
	}

	/**
	 * Generate CA and certificates for every component once per suite.
	 *
	 * @return array  Associative: ca_crt, {server,proxy,frontend,agent,agent2}_{key,crt}
	 */
	private static function certificates(): array {
		if (self::$certs) {
			return self::$certs;
		}

		$dir = sys_get_temp_dir().'/zabbix_tls_listen_'.getmypid().'_'.mt_rand(10000, 99999).'/';
		if (!is_dir($dir)) {
			mkdir($dir, 0755, true);
		}
		self::$cert_dir = $dir;

		$certs = [
			'ca_key' => $dir.'ca.key',
			'ca_crt' => $dir.'ca.crt'
		];

		shell_exec('openssl genrsa -out '.escapeshellarg($certs['ca_key']).' 2048 2>/dev/null');
		shell_exec('openssl req -x509 -new -nodes -key '.escapeshellarg($certs['ca_key']).' -sha256 -days 1'.
			' -out '.escapeshellarg($certs['ca_crt']).' -subj '.escapeshellarg('/'.self::CA_SUBJECT).' 2>/dev/null'
		);

		foreach ([
			'server' => self::SERVER_SUBJECT,
			'proxy' => self::PROXY_SUBJECT,
			'frontend' => self::FRONTEND_SUBJECT,
			'agent' => self::AGENT_SUBJECT,
			'agent2' => self::AGENT2_SUBJECT
		] as $name => $subject) {
			$key = $dir.$name.'.key';
			$csr = $dir.$name.'.csr';
			$crt = $dir.$name.'.crt';

			shell_exec('openssl genrsa -out '.escapeshellarg($key).' 2048 2>/dev/null');
			shell_exec('openssl req -new -key '.escapeshellarg($key).' -out '.escapeshellarg($csr).
				' -subj '.escapeshellarg('/'.$subject).' 2>/dev/null'
			);
			shell_exec('openssl x509 -req -in '.escapeshellarg($csr).' -CA '.escapeshellarg($certs['ca_crt']).
				' -CAkey '.escapeshellarg($certs['ca_key']).' -CAcreateserial -out '.escapeshellarg($crt).
				' -days 1 -sha256 2>/dev/null'
			);

			$certs[$name.'_key'] = $key;
			$certs[$name.'_crt'] = $crt;
		}

		foreach ($certs as $file) {
			if (!is_file($file) || filesize($file) == 0) {
				throw new Exception('Failed to generate TLS file "'.$file.'".');
			}
		}

		self::$certs = $certs;

		return self::$certs;
	}

	private static function removeDirectory(string $dir): void {
		$dir = rtrim($dir, '/');

		if (!is_dir($dir)) {
			return;
		}

		foreach (array_diff(scandir($dir), ['.', '..']) as $entry) {
			$path = $dir.'/'.$entry;

			if (is_dir($path)) {
				self::removeDirectory($path);
			}
			else {
				unlink($path);
			}
		}

		rmdir($dir);
	}

	/**
	 * Server configuration with every TLS option introduced for TLSListen.
	 */
	private static function serverTlsConfiguration(): array {
		$certs = self::certificates();

		return [
			'DebugLevel' => 4,
			'LogFileSize' => 0,
			'TLSCAFile' => $certs['ca_crt'],
			'TLSCertFile' => $certs['server_crt'],
			'TLSKeyFile' => $certs['server_key'],
			'TLSListen' => 'required',
			'TLSFrontendAccept' => 'cert',
			'TLSFrontendCertIssuer' => self::CA_SUBJECT,
			'TLSFrontendCertSubject' => self::FRONTEND_SUBJECT,
			'FrontendAllowedIP' => '127.0.0.1',
			'StatsAllowedIP' => '127.0.0.1',
			'EnableGlobalScripts' => 1,
			// report.test is only processed when report manager is running; web service is not contacted.
			'StartReportWriters' => 1,
			'WebServiceURL' => 'http://127.0.0.1:1/report'
		];
	}

	/**
	 * Agent configuration without encryption settings.
	 */
	private static function agentConfiguration(string $hostname, string $active_component): array {
		return [
			'Hostname' => $hostname,
			'Server' => '127.0.0.1',
			'ServerActive' => '127.0.0.1:'.self::getConfigurationValue($active_component, 'ListenPort'),
			'RefreshActiveChecks' => 5,
			'HeartbeatFrequency' => 5
		];
	}

	/**
	 * Agent configuration for PSK encryption towards server or proxy.
	 *
	 * @param string $name  key name in PSK_KEYS
	 */
	private static function agentPskConfiguration(string $name, string $hostname, string $active_component): array {
		return self::agentConfiguration($hostname, $active_component) + [
			'TLSConnect' => 'psk',
			'TLSAccept' => 'psk',
			'TLSPSKIdentity' => self::pskIdentity($name),
			'TLSPSKFile' => self::pskFile($name)
		];
	}

	/**
	 * Agent configuration for certificate encryption towards server or proxy.
	 */
	private static function agentTlsConfiguration(string $name, string $hostname, string $active_component,
			string $peer_subject): array {
		$certs = self::certificates();

		return self::agentConfiguration($hostname, $active_component) + [
			'TLSConnect' => 'cert',
			'TLSAccept' => 'cert',
			'TLSCAFile' => $certs['ca_crt'],
			'TLSCertFile' => $certs[$name.'_crt'],
			'TLSKeyFile' => $certs[$name.'_key'],
			'TLSServerCertIssuer' => self::CA_SUBJECT,
			'TLSServerCertSubject' => $peer_subject
		];
	}

	/**
	 * Component configuration provider for server only.
	 */
	public function serverConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => self::serverTlsConfiguration()
		];
	}

	/**
	 * Component configuration provider for server with Zabbix agent and Zabbix agent 2 connected to server.
	 */
	public function serverAgentsConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => self::serverTlsConfiguration(),
			self::COMPONENT_AGENT => self::agentTlsConfiguration('agent', self::HOST_AGENT, self::COMPONENT_SERVER,
				self::SERVER_SUBJECT
			),
			self::COMPONENT_AGENT2 => self::agentTlsConfiguration('agent2', self::HOST_AGENT2, self::COMPONENT_SERVER,
				self::SERVER_SUBJECT
			)
		];
	}

	/**
	 * Component configuration provider for server with Zabbix agent and Zabbix agent 2 connected to server with PSK.
	 */
	public function serverPskAgentsConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => self::serverTlsConfiguration(),
			self::COMPONENT_AGENT => self::agentPskConfiguration('agent', self::HOST_PSK_AGENT,
				self::COMPONENT_SERVER
			),
			self::COMPONENT_AGENT2 => self::agentPskConfiguration('agent2', self::HOST_PSK_AGENT2,
				self::COMPONENT_SERVER
			)
		];
	}

	/**
	 * Component configuration provider for server that accepts frontend connections only from another address.
	 */
	public function frontendNotAllowedConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => array_merge(self::serverTlsConfiguration(), [
				'FrontendAllowedIP' => '127.0.0.2'
			])
		];
	}

	/**
	 * Component configuration provider for server that accepts zabbix.stats requests only from another address.
	 */
	public function statsNotAllowedConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => array_merge(self::serverTlsConfiguration(), [
				'StatsAllowedIP' => '127.0.0.2'
			])
		];
	}

	/**
	 * Component configuration provider for server that accepts frontend connections from any address, so that only
	 * TLSFrontendCertIssuer and TLSFrontendCertSubject protect frontend requests.
	 */
	public function frontendAnyAddressConfigurationProvider(): array {
		$configuration = self::serverTlsConfiguration();
		unset($configuration['FrontendAllowedIP']);

		return [
			self::COMPONENT_SERVER => $configuration
		];
	}

	/**
	 * Component configuration provider for active proxy with Zabbix agent and Zabbix agent 2 connected to proxy.
	 */
	public function activeProxyConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => self::serverTlsConfiguration(),
			self::COMPONENT_PROXY => self::proxyConfiguration(self::PROXY_NAME) + [
				'TLSConnect' => 'cert',
				'TLSServerCertIssuer' => self::CA_SUBJECT,
				'TLSServerCertSubject' => self::SERVER_SUBJECT
			],
			self::COMPONENT_AGENT => self::agentTlsConfiguration('agent', self::HOST_PROXY_AGENT,
				self::COMPONENT_PROXY, self::PROXY_SUBJECT
			),
			self::COMPONENT_AGENT2 => self::agentTlsConfiguration('agent2', self::HOST_PROXY_AGENT2,
				self::COMPONENT_PROXY, self::PROXY_SUBJECT
			)
		];
	}

	/**
	 * Component configuration provider for active proxy connected to server with PSK, with Zabbix agent and Zabbix
	 * agent 2 connected to proxy with PSK.
	 */
	public function activeProxyPskConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => self::serverTlsConfiguration(),
			self::COMPONENT_PROXY => self::proxyConfiguration(self::PSK_PROXY_NAME) + [
				'TLSConnect' => 'psk',
				'TLSPSKIdentity' => self::pskIdentity('proxy'),
				'TLSPSKFile' => self::pskFile('proxy')
			],
			self::COMPONENT_AGENT => self::agentPskConfiguration('agent', self::HOST_PSK_PROXY_AGENT,
				self::COMPONENT_PROXY
			),
			self::COMPONENT_AGENT2 => self::agentPskConfiguration('agent2', self::HOST_PSK_PROXY_AGENT2,
				self::COMPONENT_PROXY
			)
		];
	}

	/**
	 * Active proxy configuration without settings for connection to server. TLSListen requires certificate even when
	 * every peer connects with PSK.
	 */
	private static function proxyConfiguration(string $hostname): array {
		$certs = self::certificates();

		return [
			'ProxyMode' => PROXY_OPERATING_MODE_ACTIVE,
			'Hostname' => $hostname,
			'Server' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_SERVER, 'ListenPort'),
			'DebugLevel' => 4,
			'LogFileSize' => 0,
			'ProxyConfigFrequency' => 5,
			'DataSenderFrequency' => 1,
			'EnableRemoteCommands' => 1,
			'TLSCAFile' => $certs['ca_crt'],
			'TLSCertFile' => $certs['proxy_crt'],
			'TLSKeyFile' => $certs['proxy_key'],
			'TLSListen' => 'required'
		];
	}

	/**
	 * Create client that connects to server or proxy with certificate of the given component.
	 *
	 * @param string      $component     server or proxy to connect to
	 * @param string|null $cert_name     certificate to present, null for unencrypted connection
	 */
	private function createClient(string $component, ?string $cert_name): CTlsListenClient {
		if ($cert_name === null) {
			$tls_config = ['ACTIVE' => '0'];
		}
		else {
			$certs = self::certificates();
			$tls_config = [
				'ACTIVE' => '1',
				'CA_FILE' => $certs['ca_crt'],
				'KEY_FILE' => $certs[$cert_name.'_key'],
				'CERT_FILE' => $certs[$cert_name.'_crt'],
				'CERTIFICATE_ISSUER' => self::CA_SUBJECT,
				'CERTIFICATE_SUBJECT' => $component === self::COMPONENT_PROXY
					? self::PROXY_SUBJECT
					: self::SERVER_SUBJECT
			];
		}

		return new CTlsListenClient('127.0.0.1', $this->getConfigurationValue($component, 'ListenPort'), 10, 30,
			ZBX_SOCKET_BYTES_LIMIT, $tls_config
		);
	}

	/**
	 * Session of the API user, used to authenticate frontend requests.
	 */
	private function sessionId(): string {
		if (!is_string(CAPIHelper::getSessionId())) {
			$this->authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		return CAPIHelper::getSessionId();
	}

	/**
	 * @param array $tls  host connection settings, see certTls() and pskTls()
	 */
	private function itemTestRequest(string $agent_component, array $tls, string $proxyid): array {
		return [
			'options' => [
				'single' => false,
				'state' => 0
			],
			'item' => [
				'type' => ITEM_TYPE_ZABBIX,
				'key' => 'agent.hostname',
				'value_type' => ITEM_VALUE_TYPE_STR,
				'timeout' => '5s',
				'steps' => []
			],
			'host' => [
				'interface' => [
					'address' => '127.0.0.1',
					'port' => (string) $this->getConfigurationValue($agent_component, 'ListenPort'),
					'type' => INTERFACE_TYPE_UNKNOWN
				],
				'proxyid' => $proxyid
			] + $tls
		];
	}

	private function assertItemTest(CTlsListenClient $client, string $agent_component, array $tls,
			string $proxyid, string $expected_hostname): void {
		$result = $client->testItem($this->itemTestRequest($agent_component, $tls, $proxyid),
			$this->sessionId()
		);

		$this->assertIsArray($result, 'item.test for '.$agent_component.' over TLS failed: '.$client->getError());
		$this->assertArrayHasKey('item', $result, 'Unexpected item.test response: '.json_encode($result));
		$this->assertArrayHasKey('result', $result['item'],
			'item.test for '.$agent_component.' did not return a value: '.json_encode($result)
		);
		$this->assertSame($expected_hostname, $result['item']['result']);
	}

	private function assertScriptExecuted(CTlsListenClient $client, string $scriptid, string $host): void {
		$result = $client->executeScript($scriptid, $this->sessionId(), self::$hostids[$host]);

		$this->assertIsString($result, 'command over TLS failed for host "'.$host.'": '.$client->getError());
		$this->assertSame(self::SCRIPT_OUTPUT, trim($result));
	}

	private function assertSenderValue(CTlsListenClient $client, string $host, string $value): void {
		$result = $client->sendDataValues('sender', [
			['host' => $host, 'key' => self::TRAPPER_KEY, 'value' => $value]
		]);

		$this->assertIsArray($result, 'sender data over TLS failed: '.$client->getError());
		$this->assertArrayHasKey('processed', $result, 'Unexpected sender data response: '.json_encode($result));
		$this->assertEquals(1, $result['processed'], 'Sender value was not processed: '.json_encode($result));

		$this->assertHistoryValue($host.':'.self::TRAPPER_KEY, ITEM_VALUE_TYPE_TEXT, $value);
	}

	private function assertActiveChecks(CTlsListenClient $client, string $host): void {
		$result = $client->getActiveChecks($host);

		$this->assertIsArray($result, 'active checks over TLS failed: '.$client->getError());
		$this->assertContains('agent.hostname', array_column($result, 'key'),
			'Active check is missing in response: '.json_encode($result)
		);
	}

	private function assertHeartbeatAccepted(CTlsListenClient $client, string $host): void {
		// Server sends no response to heartbeat, failure can only be seen in the log.
		$client->sendHeartbeat($host, 60);
		sleep(1);

		$this->assertFalse(
			self::isLogLinePresent(self::COMPONENT_SERVER, 'cannot process heartbeat from host "'.$host.'"', false),
			'Heartbeat over TLS was rejected for host "'.$host.'".'
		);
	}

	/**
	 * Wait until item has a value in history and check it if expected value is given.
	 */
	private function assertHistoryValue(string $item, int $value_type, ?string $expected = null): void {
		$params = [
			'itemids' => self::$itemids[$item],
			'history' => $value_type,
			'sortfield' => 'clock',
			'sortorder' => 'DESC'
		];

		if ($expected !== null) {
			// Text values cannot be filtered, only searched.
			if ($value_type == ITEM_VALUE_TYPE_TEXT || $value_type == ITEM_VALUE_TYPE_STR) {
				$params['search'] = ['value' => $expected];
			}
			else {
				$params['filter'] = ['value' => $expected];
			}
		}

		$response = $this->callUntilDataIsPresent('history.get', $params, 30, 1);
		$this->assertNotEmpty($response['result'], 'No history for item "'.$item.'".');

		if ($expected !== null) {
			$this->assertSame($expected, $response['result'][0]['value']);
		}
	}

	/**
	 * Every frontend request is processed when sent over TLS with the configured frontend certificate.
	 *
	 * @required-components server, agent, agent2
	 * @configurationDataProvider serverAgentsConfigurationProvider
	 * @hosts tls_listen_agent, tls_listen_agent2
	 */
	public function testTlsListen_frontendRequests(): void {
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$sid = $this->sessionId();
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');

		$result = $client->getStatus($sid);
		$this->assertIsArray($result, 'status.get over TLS failed: '.$client->getError());

		$result = $client->getQueue(CZabbixServer::QUEUE_OVERVIEW, $sid);
		$this->assertIsArray($result, 'queue.get overview over TLS failed: '.$client->getError());

		$result = $client->getQueue(CZabbixServer::QUEUE_OVERVIEW_BY_PROXY, $sid);
		$this->assertIsArray($result, 'queue.get overview by proxy over TLS failed: '.$client->getError());

		$result = $client->getQueue(CZabbixServer::QUEUE_DETAILS, $sid, 10);
		$this->assertIsArray($result, 'queue.get details over TLS failed: '.$client->getError());

		$result = $client->expressionsEvaluate(['expressions' => ['1=1']], $sid);
		$this->assertIsArray($result, 'expressions.evaluate over TLS failed: '.$client->getError());
		$this->assertEquals(1, $result[0]['value'], 'Unexpected expressions.evaluate result: '.json_encode($result));

		$this->assertItemTest($client, self::COMPONENT_AGENT, self::certTls(self::AGENT_SUBJECT), '0',
			self::HOST_AGENT
		);
		$this->assertItemTest($client, self::COMPONENT_AGENT2, self::certTls(self::AGENT2_SUBJECT), '0',
			self::HOST_AGENT2
		);

		$this->assertScriptExecuted($client, self::$scriptids['server'], self::HOST_AGENT);

		$value = 'tls_listen_history_push_'.time();
		$result = $client->pushHistory([[
			'itemid' => self::$itemids[self::HOST_AGENT.':'.self::TRAPPER_KEY],
			'value' => $value
		]], $sid);
		$this->assertIsArray($result, 'history.push over TLS failed: '.$client->getError());
		$this->assertArrayNotHasKey('error', $result[0], 'history.push value rejected: '.json_encode($result));
		$this->assertHistoryValue(self::HOST_AGENT.':'.self::TRAPPER_KEY, ITEM_VALUE_TYPE_TEXT, $value);

		// Following requests fail only after being accepted and authenticated, error comes from processing.
		$result = $client->testMediaType([
			'mediatypeid' => self::NONEXISTENT_ID,
			'sendto' => 'tls_listen',
			'subject' => 'TLSListen',
			'message' => 'TLSListen'
		], $sid);
		$this->assertFalse($result);
		$this->assertSame('Cannot find the specified media type.', $client->getError());

		$result = $client->testReport(['name' => 'TLSListen'], $sid);
		$this->assertFalse($result);
		$this->assertSame('cannot find tag: dashboardid', $client->getError());
	}

	/**
	 * Agents, sender and active check requests work with server over TLS.
	 *
	 * @required-components server, agent, agent2
	 * @configurationDataProvider serverAgentsConfigurationProvider
	 * @hosts tls_listen_agent, tls_listen_agent2
	 */
	public function testTlsListen_serverDataCollection(): void {
		// Passive checks: server connects to agents.
		$this->assertHistoryValue(self::HOST_AGENT.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_AGENT2.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');

		// Active checks: agents connect to server trapper for active checks and agent data.
		$this->assertHistoryValue(self::HOST_AGENT.':agent.hostname', ITEM_VALUE_TYPE_TEXT, self::HOST_AGENT);
		$this->assertHistoryValue(self::HOST_AGENT2.':agent.hostname', ITEM_VALUE_TYPE_TEXT, self::HOST_AGENT2);

		$client = $this->createClient(self::COMPONENT_SERVER, 'agent');
		$this->assertActiveChecks($client, self::HOST_AGENT);
		$this->assertHeartbeatAccepted($client, self::HOST_AGENT);
		$this->assertSenderValue($client, self::HOST_AGENT, 'tls_listen_sender_'.time());
	}

	/**
	 * zabbix.stats is answered over TLS and, as the only exception, unencrypted from StatsAllowedIP.
	 *
	 * @required-components server
	 * @configurationDataProvider serverConfigurationProvider
	 */
	public function testTlsListen_statsRequests(): void {
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$result = $client->sendRequest(['request' => 'zabbix.stats']);
		$this->assertIsArray($result, 'zabbix.stats over TLS failed: '.$client->getError());
		$this->assertArrayHasKey('version', $result, 'Unexpected zabbix.stats response: '.json_encode($result));

		$client = $this->createClient(self::COMPONENT_SERVER, null);
		$result = $client->sendRequest(['request' => 'zabbix.stats']);
		$this->assertIsArray($result, 'Unencrypted zabbix.stats from StatsAllowedIP failed: '.$client->getError());
		$this->assertArrayHasKey('version', $result, 'Unexpected zabbix.stats response: '.json_encode($result));

		$result = $client->sendRequest([
			'request' => 'zabbix.stats',
			'type' => 'queue',
			'params' => ['from' => '10m']
		]);
		$this->assertIsArray($result, 'Unencrypted zabbix.stats queue from StatsAllowedIP failed: '.
			$client->getError()
		);
		$this->assertArrayHasKey('queue', $result, 'Unexpected zabbix.stats queue response: '.json_encode($result));

		// Processed stats request must not be reported as refused or unknown.
		sleep(1);
		$this->assertFalse(self::isLogLinePresent(self::COMPONENT_SERVER, 'unknown request received', false),
			'Processed zabbix.stats request was logged as unknown request.'
		);
		$this->assertFalse(self::isLogLinePresent(self::COMPONENT_SERVER, 'not allowed for non-stat requests', false),
			'Processed zabbix.stats request was logged as refused unencrypted request.'
		);
	}

	/**
	 * Requests that do not satisfy TLSListen or frontend TLS settings are refused.
	 *
	 * @required-components server
	 * @configurationDataProvider serverConfigurationProvider
	 */
	public function testTlsListen_refusedRequests(): void {
		$sid = $this->sessionId();

		$client = $this->createClient(self::COMPONENT_SERVER, null);
		$this->assertFalse($client->getStatus($sid), 'Unencrypted frontend request was processed.');
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'not allowed for non-stat requests', true, 5, 1);

		$client = $this->createClient(self::COMPONENT_SERVER, null);
		$this->assertFalse($client->sendDataValues('sender', [
			['host' => self::HOST_AGENT, 'key' => self::TRAPPER_KEY, 'value' => 'unencrypted']
		]), 'Unencrypted sender data was processed.');
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'not allowed for non-stat requests', true, 5, 1);

		$client = $this->createClient(self::COMPONENT_SERVER, null);
		$this->assertFalse($client->sendRequest([
			'request' => 'zabbix.stats',
			'padding' => str_repeat('x', 4 * ZBX_KIBIBYTE)
		]), 'Unencrypted zabbix.stats request over 2KB was processed.');
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'exceeds the maximum size 2048 bytes', true, 5, 1);

		// Certificate is signed by the same CA, but its subject does not match TLSFrontendCertSubject.
		$client = $this->createClient(self::COMPONENT_SERVER, 'agent');
		$this->assertFalse($client->getStatus($sid), 'Frontend request with wrong certificate subject was processed.');
	}

	/**
	 * Every frontend request over TLS with correct certificate is refused when address is not in FrontendAllowedIP.
	 *
	 * @required-components server
	 * @configurationDataProvider frontendNotAllowedConfigurationProvider
	 */
	public function testTlsListen_frontendAddressNotAllowed(): void {
		foreach ($this->frontendRequests($this->sessionId()) as $request => $send) {
			$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');

			$this->assertFalse($send($client), $request.' from address not in FrontendAllowedIP was processed.');
			self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'is not allowed by FrontendAllowedIP', true, 5,
				1
			);
		}

		// Encrypted non-frontend request is not affected by FrontendAllowedIP.
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$result = $client->sendRequest(['request' => 'zabbix.stats']);
		$this->assertIsArray($result, 'zabbix.stats over TLS failed: '.$client->getError());
	}

	/**
	 * zabbix.stats is refused from address not in StatsAllowedIP: unencrypted connection is dropped on accept, before
	 * any data is read, and over TLS the request is denied.
	 *
	 * @required-components server
	 * @configurationDataProvider statsNotAllowedConfigurationProvider
	 */
	public function testTlsListen_statsAddressNotAllowed(): void {
		$client = $this->createClient(self::COMPONENT_SERVER, null);
		$this->assertFalse($client->sendRequest(['request' => 'zabbix.stats']),
			'Unencrypted zabbix.stats from address not in StatsAllowedIP was processed.'
		);
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER,
			'unencrypted connections are not allowed', true, 5, 1
		);

		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$this->assertFalse($client->sendRequest(['request' => 'zabbix.stats']),
			'zabbix.stats over TLS from address not in StatsAllowedIP was processed.'
		);
		$this->assertSame('Permission denied.', $client->getError());
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'failed to accept an incoming stats request', true, 5,
			1
		);

		// Frontend requests are not affected by StatsAllowedIP.
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$result = $client->getStatus($this->sessionId());
		$this->assertIsArray($result, 'status.get over TLS failed: '.$client->getError());
	}

	/**
	 * Compromised agent on the frontend host tries to pass as frontend: it connects from address in FrontendAllowedIP
	 * and presents its own certificate, signed by the same CA, together with a valid session. Address check passes, so
	 * every frontend request must be refused by certificate subject check.
	 *
	 * @required-components server
	 * @configurationDataProvider serverConfigurationProvider
	 */
	public function testTlsListen_agentCertificateAsFrontendFromAllowedIP(): void {
		$this->assertAgentCertificateRefusedAsFrontend();
	}

	/**
	 * Compromised agent tries to pass as frontend: it presents its own certificate, signed by the same CA, together
	 * with a valid session. FrontendAllowedIP is not set, so certificate subject check is the only protection and every
	 * frontend request must be refused by it.
	 *
	 * @required-components server
	 * @configurationDataProvider frontendAnyAddressConfigurationProvider
	 */
	public function testTlsListen_agentCertificateAsFrontend(): void {
		$this->assertAgentCertificateRefusedAsFrontend();
	}

	/**
	 * Every request that frontend sends to server, each must pass frontend connection checks.
	 *
	 * @param string $sid  session sent with requests
	 *
	 * @return array  request name => function that sends request with given client
	 */
	private function frontendRequests(string $sid): array {
		return [
			'status.get' => function (CTlsListenClient $client) use ($sid) {
				return $client->getStatus($sid);
			},
			'queue.get' => function (CTlsListenClient $client) use ($sid) {
				return $client->getQueue(CZabbixServer::QUEUE_OVERVIEW, $sid);
			},
			'expressions.evaluate' => function (CTlsListenClient $client) use ($sid) {
				return $client->expressionsEvaluate(['expressions' => ['1=1']], $sid);
			},
			'item.test' => function (CTlsListenClient $client) use ($sid) {
				return $client->testItem(
					$this->itemTestRequest(self::COMPONENT_AGENT, self::certTls(self::AGENT_SUBJECT), '0'), $sid
				);
			},
			'command' => function (CTlsListenClient $client) use ($sid) {
				return $client->executeScript(self::$scriptids['server'], $sid, self::$hostids[self::HOST_AGENT]);
			},
			'history.push' => function (CTlsListenClient $client) use ($sid) {
				return $client->pushHistory([[
					'itemid' => self::$itemids[self::HOST_AGENT.':'.self::TRAPPER_KEY],
					'value' => 'tls_listen_agent_as_frontend'
				]], $sid);
			},
			'alert.send' => function (CTlsListenClient $client) use ($sid) {
				return $client->testMediaType([
					'mediatypeid' => self::NONEXISTENT_ID,
					'sendto' => 'tls_listen',
					'subject' => 'TLSListen',
					'message' => 'TLSListen'
				], $sid);
			},
			'report.test' => function (CTlsListenClient $client) use ($sid) {
				return $client->testReport(['name' => 'TLSListen'], $sid);
			}
		];
	}

	/**
	 * Send every frontend request with Zabbix agent and Zabbix agent 2 certificates and a valid session, check that
	 * each one is refused by certificate subject check while non-frontend request with the same certificate works.
	 */
	private function assertAgentCertificateRefusedAsFrontend(): void {
		$requests = $this->frontendRequests($this->sessionId());

		foreach (['agent', 'agent2'] as $cert_name) {
			foreach ($requests as $request => $send) {
				$client = $this->createClient(self::COMPONENT_SERVER, $cert_name);

				$this->assertFalse($send($client),
					$request.' with '.$cert_name.' certificate was processed as frontend request.'
				);
				self::waitForLogLineToBePresent(self::COMPONENT_SERVER,
					'is not allowed: certificate subject does not match', true, 5, 1
				);
			}

			// The same certificate is still accepted for requests that are not frontend requests.
			$client = $this->createClient(self::COMPONENT_SERVER, $cert_name);
			$result = $client->sendRequest(['request' => 'zabbix.stats']);
			$this->assertIsArray($result, 'zabbix.stats over TLS with '.$cert_name.' certificate failed: '.
				$client->getError()
			);
		}
	}

	/**
	 * Active proxy with TLSListen=required exchanges data with server, agents and sender over TLS, frontend requests
	 * that are executed by proxy work.
	 *
	 * @required-components server, proxy, agent, agent2
	 * @configurationDataProvider activeProxyConfigurationProvider
	 * @hosts tls_listen_proxy_agent, tls_listen_proxy_agent2
	 */
	public function testTlsListen_activeProxy(): void {
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		// Proxy received configuration over TLS and sends collected data to server over TLS.
		$this->assertHistoryValue(self::HOST_PROXY_AGENT.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_PROXY_AGENT2.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_PROXY_AGENT.':agent.hostname', ITEM_VALUE_TYPE_TEXT,
			self::HOST_PROXY_AGENT
		);
		$this->assertHistoryValue(self::HOST_PROXY_AGENT2.':agent.hostname', ITEM_VALUE_TYPE_TEXT,
			self::HOST_PROXY_AGENT2
		);

		$client = $this->createClient(self::COMPONENT_PROXY, 'agent');
		$this->assertActiveChecks($client, self::HOST_PROXY_AGENT);
		$this->assertSenderValue($client, self::HOST_PROXY_AGENT, 'tls_listen_proxy_sender_'.time());

		$client = $this->createClient(self::COMPONENT_PROXY, null);
		$this->assertFalse($client->sendDataValues('sender', [
			['host' => self::HOST_PROXY_AGENT, 'key' => self::TRAPPER_KEY, 'value' => 'unencrypted']
		]), 'Unencrypted sender data was processed by proxy.');
		self::waitForLogLineToBePresent(self::COMPONENT_PROXY, 'not allowed for non-stat requests', true, 5, 1);

		// Frontend requests forwarded by server to proxy.
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$this->assertItemTest($client, self::COMPONENT_AGENT, self::certTls(self::AGENT_SUBJECT),
			(string) self::$proxyid, self::HOST_PROXY_AGENT
		);
		$this->assertItemTest($client, self::COMPONENT_AGENT2, self::certTls(self::AGENT2_SUBJECT),
			(string) self::$proxyid, self::HOST_PROXY_AGENT2
		);
		$this->assertScriptExecuted($client, self::$scriptids['proxy'], self::HOST_PROXY_AGENT);
	}

	/**
	 * Agents and sender connect to server trapper with PSK under TLSListen=required, PSK that does not match the
	 * identity is refused.
	 *
	 * @required-components server, agent, agent2
	 * @configurationDataProvider serverPskAgentsConfigurationProvider
	 * @hosts tls_listen_psk_agent, tls_listen_psk_agent2
	 */
	public function testTlsListen_serverDataCollectionPsk(): void {
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		// Passive checks: server connects to agents with PSK.
		$this->assertHistoryValue(self::HOST_PSK_AGENT.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_PSK_AGENT2.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');

		// Active checks: agents connect to server trapper with PSK for active checks, agent data and heartbeat.
		$this->assertHistoryValue(self::HOST_PSK_AGENT.':agent.hostname', ITEM_VALUE_TYPE_TEXT, self::HOST_PSK_AGENT);
		$this->assertHistoryValue(self::HOST_PSK_AGENT2.':agent.hostname', ITEM_VALUE_TYPE_TEXT,
			self::HOST_PSK_AGENT2
		);
		$this->assertPskHeartbeatsAccepted([self::HOST_PSK_AGENT, self::HOST_PSK_AGENT2]);

		$this->assertPskSenderValue(self::COMPONENT_SERVER, self::HOST_PSK_AGENT, 'tls_listen_psk_sender_'.time());

		$output = $this->runPskSender(self::COMPONENT_SERVER, self::HOST_PSK_AGENT, 'tls_listen_wrong_psk',
			self::pskIdentity('agent'), self::pskFile('wrong')
		);
		$this->assertStringNotContainsString('processed: 1', $output, 'Sender data with wrong PSK was processed.');
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'failed to accept an incoming connection', true, 5, 1);

		// Frontend request that makes server connect to agents with PSK.
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$this->assertItemTest($client, self::COMPONENT_AGENT, self::pskTls('agent'), '0', self::HOST_PSK_AGENT);
		$this->assertItemTest($client, self::COMPONENT_AGENT2, self::pskTls('agent2'), '0', self::HOST_PSK_AGENT2);
	}

	/**
	 * Active proxy connects to server with PSK, agents and sender connect to proxy with PSK, both with
	 * TLSListen=required, frontend requests that are executed by proxy work.
	 *
	 * @required-components server, proxy, agent, agent2
	 * @configurationDataProvider activeProxyPskConfigurationProvider
	 * @hosts tls_listen_psk_proxy_agent, tls_listen_psk_proxy_agent2
	 */
	public function testTlsListen_activeProxyPsk(): void {
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		// Proxy received configuration over PSK and sends data collected over PSK to server.
		$this->assertHistoryValue(self::HOST_PSK_PROXY_AGENT.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_PSK_PROXY_AGENT2.':agent.ping', ITEM_VALUE_TYPE_UINT64, '1');
		$this->assertHistoryValue(self::HOST_PSK_PROXY_AGENT.':agent.hostname', ITEM_VALUE_TYPE_TEXT,
			self::HOST_PSK_PROXY_AGENT
		);
		$this->assertHistoryValue(self::HOST_PSK_PROXY_AGENT2.':agent.hostname', ITEM_VALUE_TYPE_TEXT,
			self::HOST_PSK_PROXY_AGENT2
		);

		$this->assertPskSenderValue(self::COMPONENT_PROXY, self::HOST_PSK_PROXY_AGENT,
			'tls_listen_psk_proxy_sender_'.time()
		);

		$client = $this->createClient(self::COMPONENT_PROXY, null);
		$this->assertFalse($client->sendDataValues('sender', [
			['host' => self::HOST_PSK_PROXY_AGENT, 'key' => self::TRAPPER_KEY, 'value' => 'unencrypted']
		]), 'Unencrypted sender data was processed by proxy.');
		self::waitForLogLineToBePresent(self::COMPONENT_PROXY, 'not allowed for non-stat requests', true, 5, 1);

		// Frontend requests forwarded by server to proxy.
		$client = $this->createClient(self::COMPONENT_SERVER, 'frontend');
		$this->assertItemTest($client, self::COMPONENT_AGENT, self::pskTls('agent'), (string) self::$psk_proxyid,
			self::HOST_PSK_PROXY_AGENT
		);
		$this->assertItemTest($client, self::COMPONENT_AGENT2, self::pskTls('agent2'), (string) self::$psk_proxyid,
			self::HOST_PSK_PROXY_AGENT2
		);
		$this->assertScriptExecuted($client, self::$scriptids['proxy'], self::HOST_PSK_PROXY_AGENT);
	}

	/**
	 * Run zabbix_sender with PSK, PHP cannot open PSK connection.
	 *
	 * @return string  output of zabbix_sender
	 */
	private function runPskSender(string $component, string $host, string $value, string $psk_identity,
			string $psk_file): string {
		$command = implode(' ', [
			escapeshellarg(dirname(rtrim(PHPUNIT_BINARY_DIR, '/')).'/bin/zabbix_sender'),
			'-z 127.0.0.1',
			'-p '.(int) $this->getConfigurationValue($component, 'ListenPort'),
			'-s '.escapeshellarg($host),
			'-k '.escapeshellarg(self::TRAPPER_KEY),
			'-o '.escapeshellarg($value),
			'--tls-connect psk',
			'--tls-psk-identity '.escapeshellarg($psk_identity),
			'--tls-psk-file '.escapeshellarg($psk_file),
			'2>&1'
		]);

		return (string) shell_exec($command);
	}

	private function assertPskSenderValue(string $component, string $host, string $value): void {
		$output = $this->runPskSender($component, $host, $value, self::pskIdentity('agent'), self::pskFile('agent'));

		$this->assertStringContainsString('processed: 1', $output, 'zabbix_sender over PSK failed: '.$output);
		$this->assertHistoryValue($host.':'.self::TRAPPER_KEY, ITEM_VALUE_TYPE_TEXT, $value);
	}

	/**
	 * Agents send heartbeat every HeartbeatFrequency seconds, server sends no response, failure is only logged.
	 */
	private function assertPskHeartbeatsAccepted(array $hosts): void {
		sleep(6);

		foreach ($hosts as $host) {
			$this->assertFalse(
				self::isLogLinePresent(self::COMPONENT_SERVER, 'cannot process heartbeat from host "'.$host.'"', false),
				'Heartbeat over PSK was rejected for host "'.$host.'".'
			);
		}
	}
}
