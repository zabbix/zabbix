<?php
/*
** Zabbix
** Copyright (C) 2001-2026 Zabbix SIA
**
** This program is free software; you can redistribute it and/or modify
** it under the terms of the GNU General Public License as published by
** the Free Software Foundation; either version 2 of the License, or
** (at your option) any later version.
**
** This program is distributed in the hope that it will be useful,
** but WITHOUT ANY WARRANTY; without even the implied warranty of
** MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
** GNU General Public License for more details.
**
** You should have received a copy of the GNU General Public License
** along with this program; if not, write to the Free Software
** Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
**/

require_once dirname(__FILE__).'/../include/CIntegrationTest.php';
require_once dirname(__FILE__).'/../include/helpers/CDataHelper.php';

/**
 * Test suite for data collection using both active and passive agents.
 *
 * @backup history, history_str, history_log
 */
class testDataCollection extends CIntegrationTest {

	const HC_FULL_PROXY = 'hc_full_proxy';

	// History cache size in MiB used by tests with LLD value twice as large.
	const HC_FULL_CACHE_SIZE = 8;

	private static $proxyid = [];

	private static $hostids = [];
	private static $itemids = [];

	/**
	 * @inheritdoc
	 */
	public function prepareData() {
		// Create proxy "proxy".
		CDataHelper::call('proxy.create', [
			'host' => 'proxy',
			'status' => HOST_STATUS_PROXY_ACTIVE
		]);

		$proxyids = CDataHelper::getIds('host');

		// Create host "agent", "custom_agent" and "proxy agent".
		$interfaces = [
			'type' => 1,
			'main' => 1,
			'useip' => 1,
			'ip' => '127.0.0.1',
			'dns' => '',
			'port' => $this->getConfigurationValue(self::COMPONENT_AGENT, 'ListenPort')
		];

		$groups = ['groupid' => 4];

		$result = CDataHelper::createHosts([
			[
				'host' => 'agent',
				'interfaces' => $interfaces,
				'groups' => $groups,
				'status' => HOST_STATUS_NOT_MONITORED,
				'items' => [
					[
						'name' => 'Agent ping',
						'key_' => 'agent.ping',
						'type' => ITEM_TYPE_ZABBIX_ACTIVE,
						'value_type' => ITEM_VALUE_TYPE_UINT64,
						'delay' => '1s'
					],
					[
						'name' => 'Agent hostname',
						'key_' => 'agent.hostname',
						'type' => ITEM_TYPE_ZABBIX,
						'value_type' => ITEM_VALUE_TYPE_TEXT,
						'delay' => '1s'
					]
				]
			],
			[
				'host' => 'custom_agent',
				'interfaces' => $interfaces,
				'groups' => $groups,
				'status' => HOST_STATUS_NOT_MONITORED,
				'items' => [
					[
						'name' => 'Custom metric 1',
						'key_' => 'custom.metric',
						'type' => ITEM_TYPE_ZABBIX_ACTIVE,
						'value_type' => ITEM_VALUE_TYPE_TEXT,
						'delay' => '5s'
					],
					[
						'name' => 'Custom metric 2',
						'key_' => 'custom.metric[custom]',
						'type' => ITEM_TYPE_ZABBIX_ACTIVE,
						'value_type' => ITEM_VALUE_TYPE_TEXT,
						'delay' => '10s'
					]
				]
			],
			[
				'host' => 'proxy_agent',
				'interfaces' => $interfaces,
				'groups' => $groups,
				'proxy_hostid' => $proxyids['proxy'],
				'status' => HOST_STATUS_NOT_MONITORED,
				'items' => [
					[
						'name' => 'Agent ping',
						'key_' => 'agent.ping',
						'type' => ITEM_TYPE_ZABBIX_ACTIVE,
						'value_type' => ITEM_VALUE_TYPE_UINT64,
						'delay' => '1s'
					],
					[
						'name' => 'Agent hostname',
						'key_' => 'agent.hostname',
						'type' => ITEM_TYPE_ZABBIX,
						'value_type' => ITEM_VALUE_TYPE_TEXT,
						'delay' => '1s'
					]
				]
			]
		]);

		self::$hostids = $result['hostids'];
		self::$itemids = $result['itemids'];

		return true;
	}

	/**
	 * Component configuration provider for agent related tests.
	 *
	 * @return array
	 */
	public function agentConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => [
				'UnreachablePeriod' => 5,
				'UnavailableDelay' => 5,
				'UnreachableDelay' => 1,
				'DebugLevel' => 4
			],
			self::COMPONENT_AGENT => [
				'Hostname' => 'agent',
				'ServerActive' => '127.0.0.1'
			]
		];
	}

	/**
	 * Test if server will disable agent checks if agent is not accessible.
	 *
	 * @required-components server
	 * @configurationDataProvider agentConfigurationProvider
	 * @hosts agent
	 */
	public function testDataCollection_checkHostAvailability() {
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER,
			'temporarily disabling Zabbix agent checks on host "agent": interface unavailable'
		);
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'update interface set');
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'commit;');

		$this->reloadConfigurationCache();
		sleep(5);

		$data = $this->call('hostinterface.get', [
			'output' => ['available'],
			'hostids' => self::$hostids['agent'],
			'filter' => [
				'type' => 1,
				'main' => 1
			]
		]);

		$this->assertTrue(is_array($data['result']));
		$this->assertEquals(1, count($data['result']));
		$this->assertEquals(INTERFACE_AVAILABLE_FALSE, $data['result'][0]['available']);
	}

	/**
	 * Test if both active and passive agent checks are processed.
	 *
	 * @required-components server, agent
	 * @configurationDataProvider agentConfigurationProvider
	 * @hosts agent
	 */
	public function testDataCollection_checkAgentData() {
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, [
			'enabling Zabbix agent checks on host "agent": interface became available',
			'resuming Zabbix agent checks on host "agent": connection restored'
		]);

		$passive_data = $this->call('history.get', [
			'itemids'	=> self::$itemids['agent:agent.ping'],
			'history'	=> ITEM_VALUE_TYPE_UINT64
		]);

		foreach ($passive_data['result'] as $item) {
			$this->assertEquals(1, $item['value']);
		}

		// Retrieve history data from API as soon it is available.
		$active_data = $this->callUntilDataIsPresent('history.get', [
			'itemids'	=> self::$itemids['agent:agent.hostname'],
			'history'	=> ITEM_VALUE_TYPE_TEXT
		]);

		foreach ($active_data['result'] as $item) {
			$this->assertEquals('agent', $item['value']);
		}
	}

	/**
	 * Test if custom active checks are processed.
	 *
	 * @required-components server
	 * @hosts custom_agent
	 */
	public function testDataCollection_checkCustomActiveChecks() {
		$host = 'custom_agent';
		$items = [];

		// Retrieve item data from API.
		$response = $this->call('item.get', [
			'hostids'	=> self::$hostids['custom_agent'],
			'output'	=> ['itemid', 'name', 'key_', 'type', 'value_type']
		]);

		foreach ($response['result'] as $item) {
			if ($item['type'] != ITEM_TYPE_ZABBIX_ACTIVE) {
				continue;
			}

			$items[$item['key_']] = $item;
		}

		$values = [];
		$clock = time() - 1;

		$checks = $this->getActiveAgentChecks($host);
		foreach ($checks as $i => $check) {
			$matches = null;
			$value = (preg_match('/^.*\[(.*)\]$/', $check['key'], $matches) === 1) ? $matches[1] : microtime();

			$this->assertArrayHasKey($check['key'], $items);

			$values[$items[$check['key']]['itemid']] = [
				'host' => $host,
				'key' => $check['key'],
				'value' => $value,
				'clock' => $clock,
				'ns' => $i
			];

			unset($items[$check['key']]);
		}

		$this->assertEmpty($items);
		$this->sendAgentValues(array_values($values));

		// Retrieve history data from API as soon it is available.
		$data = $this->callUntilDataIsPresent('history.get', [
			'itemids'	=> array_keys($values),
			'history'	=> ITEM_VALUE_TYPE_TEXT
		]);

		foreach ($data['result'] as $item) {
			$value = $values[$item['itemid']];

			foreach (['value', 'clock', 'ns'] as $field) {
				$this->assertEquals($value[$field], $item[$field]);
			}
		}
	}

	/**
	 * Component configuration provider for proxy related tests.
	 *
	 * @return array
	 */
	public function proxyConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => [
				'UnreachablePeriod' => 5,
				'UnavailableDelay' => 5,
				'UnreachableDelay' => 1,
				'DebugLevel' => 4
			],
			self::COMPONENT_PROXY => [
				'UnreachablePeriod' => 5,
				'UnavailableDelay' => 5,
				'UnreachableDelay' => 1,
				'DebugLevel' => 4,
				'Hostname' => 'proxy',
				'Server' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_SERVER, 'ListenPort')
			],
			self::COMPONENT_AGENT => [
				'Hostname' => 'proxy_agent',
				'ServerActive' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_PROXY, 'ListenPort')
			]
		];
	}

	/**
	 * Test if both active and passive agent checks are processed.
	 *
	 * @required-components server, proxy, agent
	 * @configurationDataProvider proxyConfigurationProvider
	 * @hosts proxy_agent
	 */
	public function testDataCollection_checkProxyData() {
		self::waitForLogLineToBePresent(self::COMPONENT_SERVER, 'sending configuration data to proxy "proxy"');
		self::waitForLogLineToBePresent(self::COMPONENT_PROXY, 'received configuration data from server');
		self::waitForLogLineToBePresent(self::COMPONENT_PROXY, [
			'enabling Zabbix agent checks on host "proxy_agent": interface became available',
			'resuming Zabbix agent checks on host "proxy_agent": connection restored'
		]);

		$passive_data = $this->call('history.get', [
			'itemids'	=> self::$itemids['proxy_agent:agent.ping'],
			'history'	=> ITEM_VALUE_TYPE_UINT64
		]);

		foreach ($passive_data['result'] as $item) {
			$this->assertEquals(1, $item['value']);
		}

		// Retrieve history data from API as soon it is available.
		$active_data = $this->callUntilDataIsPresent('history.get', [
			'itemids'	=> self::$itemids['proxy_agent:agent.hostname'],
			'history'	=> ITEM_VALUE_TYPE_TEXT
		]);

		foreach ($active_data['result'] as $item) {
			$this->assertEquals('proxy_agent', $item['value']);
		}
	}

	/**
	 * Component configuration provider for tests with LLD value larger than history cache.
	 *
	 * @return array
	 */
	public function historyCacheFullConfigurationProvider() {
		return [
			// Single trapper, so a trapper blocked by the large value is detected by the following requests.
			self::COMPONENT_SERVER => [
				'StartTrappers' => 1,
				'HistoryCacheSize' => self::HC_FULL_CACHE_SIZE.'M'
			],
			self::COMPONENT_PROXY => [
				'ProxyMode' => 0,
				'Hostname' => self::HC_FULL_PROXY,
				'Server' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_SERVER, 'ListenPort'),
				'ConfigFrequency' => 1,
				'DataSenderFrequency' => 1,
				'StartTrappers' => 1,
				'HistoryCacheSize' => self::HC_FULL_CACHE_SIZE.'M'
			]
		];
	}

	/**
	 * Component configuration provider for tests with the minimum history cache size.
	 *
	 * @return array
	 */
	public function historyCacheLogConfigurationProvider() {
		$configuration = $this->historyCacheFullConfigurationProvider();
		$configuration[self::COMPONENT_SERVER]['HistoryCacheSize'] = '128K';
		$configuration[self::COMPONENT_PROXY]['HistoryCacheSize'] = '128K';

		return $configuration;
	}

	/**
	 * Get identifier of the plaintext active proxy used by history cache tests, create it if necessary.
	 *
	 * @return string    proxy identifier
	 */
	private function getHistoryCacheFullProxyId(): string {
		if (!array_key_exists(self::HC_FULL_PROXY, self::$proxyid)) {
			// Separate proxy, so the tests do not depend on the "proxy" record used by other tests.
			$response = $this->call('proxy.create', [
				'host' => self::HC_FULL_PROXY,
				'status' => HOST_STATUS_PROXY_ACTIVE
			]);
			$this->assertArrayHasKey('proxyids', $response['result']);
			self::$proxyid[self::HC_FULL_PROXY] = $response['result']['proxyids'][0];
		}

		return self::$proxyid[self::HC_FULL_PROXY];
	}

	/**
	 * Create host with LLD rule, LOG items, item with preprocessing and item without preprocessing.
	 *
	 * @param string $host     host name
	 * @param array  $extra    additional host properties
	 *
	 * @return array    item key => itemid
	 */
	private function createHistoryCacheFullHost(string $host, array $extra): array {
		$response = $this->call('host.create', [
			'host' => $host,
			'groups' => [['groupid' => 4]],
			'status' => HOST_STATUS_MONITORED
		] + $extra);
		$this->assertArrayHasKey('hostids', $response['result']);
		$hostid = $response['result']['hostids'][0];
		self::$hostids = array_merge(self::$hostids, [$hostid]);

		$response = $this->call('discoveryrule.create', [
			'hostid' => $hostid,
			'name' => 'lld.trap',
			'key_' => 'lld.trap',
			'type' => ITEM_TYPE_TRAPPER,
			'trapper_hosts' => '127.0.0.1'
		]);
		$this->assertArrayHasKey('itemids', $response['result']);
		$lld_itemid = $response['result']['itemids'][0];
		$itemids = [];

		$items = [
			'log.frag.trap' => ['value_type' => ITEM_VALUE_TYPE_LOG],
			'log.trap' => ['value_type' => ITEM_VALUE_TYPE_LOG],
			'pp.trap' => [
				'value_type' => ITEM_VALUE_TYPE_STR,
				'preprocessing' => [[
					'type' => ZBX_PREPROC_RTRIM,
					'params' => ' ',
					'error_handler' => ZBX_PREPROC_FAIL_DEFAULT,
					'error_handler_params' => ''
				]]
			],
			'control.trap' => ['value_type' => ITEM_VALUE_TYPE_STR]
		];

		foreach ($items as $key => $item) {
			$response = $this->call('item.create', [
				'hostid' => $hostid,
				'name' => $key,
				'key_' => $key,
				'type' => ITEM_TYPE_TRAPPER,
				'trapper_hosts' => '127.0.0.1'
			] + $item);
			$this->assertArrayHasKey('itemids', $response['result']);
			$itemids[$key] = $response['result']['itemids'][0];
		}

		return ['lld.trap' => $lld_itemid] + $itemids;
	}

	/**
	 * Send trapper values.
	 *
	 * @param string $component    component to send the values to
	 * @param string $host         host name
	 * @param array  $values       item key => value
	 * @param int    $timeout      response timeout
	 * @param string $error        [OUT] error message on failure
	 *
	 * @return array|false    processing result or false on failure
	 */
	private function sendHistoryCacheFullData(string $component, string $host, array $values, int $timeout,
			?string &$error = null) {
		$client = new CZabbixClient('localhost', self::getConfigurationValue($component, 'ListenPort'), 10,
			$timeout, ZBX_SOCKET_BYTES_LIMIT
		);

		$data = [];

		foreach ($values as $key => $value) {
			$data[] = ['host' => $host, 'key' => $key, 'value' => $value];
		}

		$result = $client->sendDataValues('sender', $data);
		$error = $client->getError();

		return $result;
	}

	/**
	 * Send trapper values and check that the component has processed the request.
	 *
	 * @param string $component    component to send the values to
	 * @param string $host         host name
	 * @param array  $values       item key => value
	 *
	 * @return array    processing result
	 */
	private function sendHistoryCacheFullValues(string $component, string $host, array $values): array {
		$result = $this->sendHistoryCacheFullData($component, $host, $values, 10, $error);

		$this->assertNotFalse($result, 'Component "'.$component.'" failed to receive data: '.$error);
		$this->assertArrayHasKey('processed', $result);

		return $result;
	}

	/**
	 * Fail the test as soon as the component reports that it waits for history cache space, which will never be
	 * freed for the value larger than the whole cache.
	 *
	 * @param string $component    component the values were sent to
	 * @param string $after        description of the large value sent last
	 */
	private function failIfHistoryCacheFull(string $component, string $after): void {
		if (!self::isLogLinePresent($component, 'History cache is full.', false)) {
			return;
		}

		// Blocked processes would only delay the shutdown until they are killed.
		self::killComponent($component);

		$this->fail('Component "'.$component.'" waits for history cache space after '.$after.
			' larger than history cache ("History cache is full." is logged).'
		);
	}

	/**
	 * Check if item value is present in history, polling until the timeout expires.
	 *
	 * @param string $component           component the values were sent to
	 * @param string $after               description of the large value sent last
	 * @param string $itemid
	 * @param string $value
	 * @param int    $timeout             timeout in seconds
	 * @param bool   $fail_on_cache_full  fail as soon as "History cache is full." is logged
	 *
	 * @return bool
	 */
	private function isHistoryCacheFullValuePresent(string $component, string $after, string $itemid,
			string $value, int $timeout, bool $fail_on_cache_full = true): bool {
		$end = microtime(true) + $timeout;

		do {
			if ($fail_on_cache_full) {
				$this->failIfHistoryCacheFull($component, $after);
			}

			$response = $this->call('history.get', [
				'output' => ['value'],
				'history' => ITEM_VALUE_TYPE_STR,
				'itemids' => [$itemid],
				'sortfield' => 'clock',
				'sortorder' => ZBX_SORT_DOWN,
				'limit' => 10
			]);

			if (in_array($value, array_column($response['result'], 'value'), true)) {
				return true;
			}

			usleep(200000);
		}
		while (microtime(true) < $end);

		return false;
	}

	/**
	 * Send marker values for items with and without preprocessing and check that both reach server.
	 *
	 * @param string $component           component to send the values to
	 * @param string $host                host name
	 * @param array  $itemids             item key => itemid
	 * @param string $after               description of the large value sent last
	 * @param bool   $fail_on_cache_full  fail as soon as "History cache is full." is logged
	 *
	 * @return string|null    failure description or null if both values were received
	 */
	private function checkHistoryCacheFullMarkers(string $component, string $host, array $itemids,
			string $after, bool $fail_on_cache_full = true): ?string {
		// Unique marker, so values from probes or previous runs cannot satisfy the checks.
		$marker = 'HC-'.bin2hex(random_bytes(8));

		$result = $this->sendHistoryCacheFullData($component, $host, ['pp.trap' => $marker,
			'control.trap' => $marker
		], 10, $error);

		/*
		 * Single trapper is configured, so a trapper blocked by the large value makes the component deaf. Timeout
		 * leaves time for the large value to be processed if the trapper is still busy with it.
		 */
		if ($result === false) {
			if ($fail_on_cache_full) {
				$this->failIfHistoryCacheFull($component, $after);
			}

			return 'trapper does not reply ('.$error.')';
		}

		if (!array_key_exists('processed', $result) || $result['processed'] != 2) {
			return 'values were not accepted: '.json_encode($result);
		}

		// Values are added to history cache by preprocessing manager, missing value means it is blocked.
		if (!$this->isHistoryCacheFullValuePresent($component, $after, $itemids['control.trap'], $marker, 30,
				$fail_on_cache_full)) {
			return 'value of item without preprocessing was not received by server, preprocessing manager is blocked';
		}

		// Both values were sent in one request, the one with preprocessing may only lag by a data sender cycle.
		if (!$this->isHistoryCacheFullValuePresent($component, $after, $itemids['pp.trap'], $marker, 5,
				$fail_on_cache_full)) {
			return 'value of item with preprocessing was not received by server, preprocessing manager is blocked';
		}

		return null;
	}

	/**
	 * Wait until the component accepts values for the host.
	 *
	 * @param string $component    component to send the values to
	 * @param string $host         host name
	 */
	private function waitForHistoryCacheFullHost(string $component, string $host): void {
		// Proxy logs the received configuration before syncing it into the cache, probe covers this short gap.
		$probe = ['pp.trap' => 'probe', 'control.trap' => 'probe'];

		for ($i = 0; $i < 50; $i++) {
			if ($this->sendHistoryCacheFullValues($component, $host, $probe)['processed'] == count($probe)) {
				break;
			}

			usleep(100000);
		}

		$this->assertLessThan(50, $i, 'Component "'.$component.'" does not accept values for host "'.$host.'".');
	}

	/**
	 * Wait until item becomes not supported because its value does not fit into history cache.
	 *
	 * @param string $method    API method to get the item
	 * @param string $itemid
	 */
	private function waitForHistoryCacheSizeError(string $method, string $itemid): void {
		$this->callUntilDataIsPresent($method, ['itemids' => [$itemid], 'output' => ['state', 'error']], 30, 1,
			static function ($response) {
				return (int) $response['result'][0]['state'] === ITEM_STATE_NOTSUPPORTED
					&& $response['result'][0]['error'] ===
						'Value is too large for history cache. Increase HistoryCacheSize.';
			});
	}

	/**
	 * Send LLD values larger than the whole history cache, then check that the component does not wait
	 * for history cache space (fails early on the log line) and still accepts values and delivers values of items
	 * with and without preprocessing to server (functional check, if the log line is missing).
	 *
	 * @param string $component    component to send the values to
	 * @param string $host         host name
	 * @param array  $itemids      item key => itemid
	 */
	private function checkHistoryCacheFull(string $component, string $host, array $itemids): void {
		$this->waitForHistoryCacheFullHost($component, $host);

		$filler = str_repeat('A', 1000);
		$rows = [];

		for ($i = 0, $n = intdiv(self::HC_FULL_CACHE_SIZE * 2 * ZBX_MEBIBYTE, 1024); $i < $n; $i++) {
			$rows[] = ['{#NAME}' => $i.'-'.$filler];
		}

		$value = json_encode($rows);
		unset($rows);
		$this->assertGreaterThan(self::HC_FULL_CACHE_SIZE * ZBX_MEBIBYTE, strlen($value));

		$failures = [];

		/*
		 * The large values themselves may be rejected, the component must only stay operational. LLD value goes
		 * through preprocessing manager, which can be blocked only after the trapper has replied.
		 */
		$this->sendHistoryCacheFullData($component, $host, ['lld.trap' => $value], 10);
		$this->failIfHistoryCacheFull($component, 'LLD value');

		if (($failure = $this->checkHistoryCacheFullMarkers($component, $host, $itemids, 'LLD value')) !== null) {
			$failures[] = 'after LLD value: '.$failure;
		}

		unset($value);

		// Secondary check, the component is not operational although it did not log that history cache is full.
		if ($failures) {
			// Blocked processes would only delay the shutdown until they are killed.
			self::killComponent($component);

			$this->fail('Component "'.$component.'" is not operational after the value larger than history cache: '.
				implode('; ', $failures)
			);
		}

		// Server does not store LLD values in history cache, only proxy does.
		if ($component === self::COMPONENT_PROXY) {
			$this->waitForHistoryCacheSizeError('discoveryrule.get', $itemids['lld.trap']);
		}
	}

	/**
	 * Send two LOG values in one request: the first one takes about 3/8 of the history cache, the second one about
	 * 3/4 of it, so the second value fits into the empty cache, but not next to the first one. Then check that the
	 * component still accepts values and delivers values of items with and without preprocessing to server.
	 *
	 * Waiting for history cache space is expected here, the second value must be stored once the first one is
	 * synced. The component must not wait forever, for example because a part of the second value allocated before
	 * the wait splits the cache into blocks that are all smaller than the second value.
	 *
	 * @param string $component    component to send the values to
	 * @param string $host         host name
	 * @param array  $itemids      item key => itemid
	 */
	private function checkHistoryCacheFragmented(string $component, string $host, array $itemids): void {
		global $DB;

		$this->waitForHistoryCacheFullHost($component, $host);

		// History cache must be empty, so the values below are placed from the start of the cache.
		// The readiness probe may still be queued, so request fresh snapshots while waiting for it to drain.
		CLogHelper::readLog(self::getLogPath($component), true);
		for ($i = 0; $i < 30; $i++) {
			$this->executeRuntimeControlCommand($component, 'diaginfo=historycache');
			if (self::isLogLinePresent($component, 'size: free:[0-9]+ used:0$', true, true)) {
				break;
			}
			sleep(1);
		}
		$this->assertLessThan(30, $i, 'History cache did not drain before the fragmentation test.');

		// Multibyte LOG values fit the 64K character limit but occupy 48K and 96K bytes.
		$cache_size = 128 * ZBX_KIBIBYTE;
		$first = str_repeat("\xf0\x9f\x98\x80", 12 * ZBX_KIBIBYTE);
		$second = str_repeat("\xf0\x9f\x98\x81", 24 * ZBX_KIBIBYTE);

		$this->assertGreaterThan($cache_size - strlen($first), strlen($second));
		$this->assertLessThan($cache_size - ZBX_KIBIBYTE, strlen($second));

		$this->sendHistoryCacheFullData($component, $host, ['log.trap' => $first, 'log.frag.trap' => $second],
			10
		);

		$failure = $this->checkHistoryCacheFullMarkers($component, $host, $itemids,
			'LOG value smaller than history cache', false
		);

		if ($failure !== null) {
			$cache_full = self::isLogLinePresent($component, 'History cache is full.', false);

			// Blocked processes would only delay the shutdown until they are killed.
			self::killComponent($component);

			$this->fail('Component "'.$component.'" is not operational after the LOG value smaller than history'.
				' cache: '.$failure.($cache_full ? ' ("History cache is full." is logged)' : '')
			);
		}

		foreach (['log.trap' => $first, 'log.frag.trap' => $second] as $key => $value) {
			// MySQL TEXT is limited to 65535 bytes; keep complete four-byte UTF-8 characters.
			if ($DB['TYPE'] === ZBX_DB_MYSQL) {
				$value = substr($value, 0, intdiv(65535, 4) * 4);
			}

			$this->callUntilDataIsPresent('history.get', ['itemids' => [$itemids[$key]],
				'history' => ITEM_VALUE_TYPE_LOG, 'output' => ['value']], 30, 1,
				static function ($response) use ($value) {
					return in_array($value, array_column($response['result'], 'value'), true);
				});
		}
	}

	/**
	 * Test that proxy keeps processing values after receiving LLD values larger than history cache.
	 *
	 * @required-components server, proxy
	 * @configurationDataProvider historyCacheFullConfigurationProvider
	 */
	public function testDataCollection_historyCacheFullViaProxy() {
		// Server does not know the proxy before the reload, so its configuration cannot arrive earlier.
		CLogHelper::readLog(self::getLogPath(self::COMPONENT_PROXY), true);

		$itemids = $this->createHistoryCacheFullHost('hc_full_proxy_host', [
			'proxy_hostid' => $this->getHistoryCacheFullProxyId()
		]);

		$this->reloadConfigurationCache(self::COMPONENT_SERVER);
		self::waitForLogLineToBePresent(self::COMPONENT_PROXY, 'received configuration data from server', true, 30,
			1
		);

		$this->checkHistoryCacheFull(self::COMPONENT_PROXY, 'hc_full_proxy_host', $itemids);
	}

	/**
	 * Test that server keeps processing values after receiving LLD values larger than history cache.
	 *
	 * @required-components server
	 * @configurationDataProvider historyCacheFullConfigurationProvider
	 */
	public function testDataCollection_historyCacheFullViaServer() {
		$itemids = $this->createHistoryCacheFullHost('hc_full_server_host', []);

		$this->reloadConfigurationCache(self::COMPONENT_SERVER);

		$this->checkHistoryCacheFull(self::COMPONENT_SERVER, 'hc_full_server_host', $itemids);
	}

	/**
	 * Test that server keeps processing values after receiving a LOG value that requires the history cache to drain.
	 *
	 * @required-components server
	 * @configurationDataProvider historyCacheLogConfigurationProvider
	 */
	public function testDataCollection_historyCacheFragmentedViaServer() {
		$itemids = $this->createHistoryCacheFullHost('hc_frag_server_host', []);

		$this->reloadConfigurationCache(self::COMPONENT_SERVER);

		$this->checkHistoryCacheFragmented(self::COMPONENT_SERVER, 'hc_frag_server_host', $itemids);
	}

	/**
	 * Test that server and proxy replace LOG value larger than history cache with an error and keep processing
	 * values.
	 *
	 * @required-components server, proxy
	 * @configurationDataProvider historyCacheLogConfigurationProvider
	 */
	public function testDataCollection_historyCacheOversizedLog() {
		$proxyid = $this->getHistoryCacheFullProxyId();

		foreach ([self::COMPONENT_SERVER, self::COMPONENT_PROXY] as $component) {
			$host = 'hc_log_'.$component.'_'.bin2hex(random_bytes(3));
			$extra = $component === self::COMPONENT_PROXY ? ['proxy_hostid' => $proxyid] : [];
			$itemids = $this->createHistoryCacheFullHost($host, $extra);
			$this->reloadConfigurationCache(self::COMPONENT_SERVER);
			$this->waitForHistoryCacheFullHost($component, $host);

			// 64K UTF-8 characters occupy 256K bytes, exceeding the minimum 128K history cache.
			$this->sendHistoryCacheFullValues($component, $host,
				['log.trap' => str_repeat("\xf0\x9f\x98\x80", 65536)]);
			$this->waitForHistoryCacheSizeError('item.get', $itemids['log.trap']);
			$this->assertEquals(0, CDBHelper::getCount('SELECT NULL FROM history_log WHERE itemid='.
				$itemids['log.trap']));
			$this->assertNull($this->checkHistoryCacheFullMarkers($component, $host, $itemids, 'oversized LOG', false));

			$this->sendHistoryCacheFullValues($component, $host, ['log.trap' => 'recovered']);
			$this->callUntilDataIsPresent('history.get', ['itemids' => [$itemids['log.trap']],
				'history' => ITEM_VALUE_TYPE_LOG, 'output' => ['value']], 30, 1, static function ($response) {
					return in_array('recovered', array_column($response['result'], 'value'), true);
				});
			$this->callUntilDataIsPresent('item.get', ['itemids' => [$itemids['log.trap']],
				'output' => ['state', 'error']], 30, 1, static function ($response) {
					return (int) $response['result'][0]['state'] === ITEM_STATE_NORMAL
						&& $response['result'][0]['error'] === '';
				});
		}
	}
}
