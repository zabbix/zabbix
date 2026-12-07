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
 * Test suite for proxy resolving user macros of a template that the proxy removed as unused and got back in the
 * same configuration cache sync.
 *
 * Proxy removes templates no longer linked to any of its hosts from its database once an hour after a
 * configuration sync, the first time after the first sync since the proxy start. The removal of the template hosts
 * row is applied to the configuration cache only by the next sync. If that sync also brings the template back (a
 * host linked to it is assigned to the proxy again), the changelog has both the delete and the insert of the same
 * template hosts row. The proxy database ends up correct, while the configuration cache must still have the
 * template with its macros, otherwise the proxy sends unresolved template macros to the agents until restarted.
 *
 * Configuration cache uses the changelog only after it has loaded some records, so the proxy keeps monitoring
 * another host while the host linked to the template is away - otherwise the proxy would compare all the records
 * after the restart and the changelog would not be involved.
 *
 * Active proxy gets its configuration from the server on its own, passive proxy gets it pushed by the server and
 * syncs it in the configuration syncer while the trapper waits - both are tested.
 *
 * @required-components server, proxy
 * @onAfter clearData
 */
class testProxyTemplateMacroCleanup extends CIntegrationTest {

	const ACTIVE = 'active';
	const PASSIVE = 'passive';
	const PROXY_NAMES = [
		self::ACTIVE => 'Template macro cleanup active proxy',
		self::PASSIVE => 'Template macro cleanup passive proxy'
	];
	const HOSTNAMES = [
		self::ACTIVE => 'tmpl_macro_cleanup_active',
		self::PASSIVE => 'tmpl_macro_cleanup_passive'
	];
	const ANCHOR_HOSTNAMES = [
		self::ACTIVE => 'tmpl_macro_cleanup_active_anchor',
		self::PASSIVE => 'tmpl_macro_cleanup_passive_anchor'
	];
	const TEMPLATE_NAME = 'Template macro cleanup template';
	const TEMPLATE_MACRO = '{$TMPL_CLEANUP_VALUE}';
	const TEMPLATE_MACRO_VALUE = '42';
	const ITEM_KEY = 'system.run[echo {$TMPL_CLEANUP_VALUE}]';
	const ITEM_KEY_RESOLVED = 'system.run[echo 42]';
	const CLEANUP_LOG_PATTERN = '/End of proxyconfig_remove_unused_templates\(\) removed:(\d+)/';
	// active proxy logs the start of a forced configuration cache reload, but not its end
	const ACTIVE_SYNC_LOG_PATTERN = '/forced reloading of the configuration cache.*End of process_configuration_sync\(\)/s';
	const ACTIVE_SYNC_ERROR_LOG_PATTERN = '/cannot (obtain|process received) configuration data[^\n]*/';
	// logged by passive proxy trapper after the configuration syncer has synced the pushed configuration
	const PASSIVE_SYNC_LOG_LINE = 'End of zbx_recv_proxyconfig()';

	private static $templateid;
	private static $proxyids = [];
	private static $hostids = [];
	private static $anchor_hostids = [];

	/**
	 * Component configuration provider for the active proxy test.
	 *
	 * @return array
	 */
	public function activeProxyConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => self::getServerConfiguration(),
			self::COMPONENT_PROXY => [
				'ProxyMode' => PROXY_OPERATING_MODE_ACTIVE,
				// template cleanup is logged on debug level only, active proxy syncs and cleans up right after start
				'DebugLevel' => 4,
				'LogFileSize' => 0,
				'Hostname' => self::PROXY_NAMES[self::ACTIVE],
				'Server' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_SERVER, 'ListenPort'),
				// configuration is synced only by the test, so the template removal and its return are applied
				// to the configuration cache by the same sync
				'ProxyConfigFrequency' => 3600
			]
		];
	}

	/**
	 * Component configuration provider for the passive proxy test.
	 *
	 * @return array
	 */
	public function passiveProxyConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => self::getServerConfiguration(),
			self::COMPONENT_PROXY => [
				'ProxyMode' => PROXY_OPERATING_MODE_PASSIVE,
				// template cleanup and the end of the configuration push are logged on debug level only
				'DebugLevel' => 4,
				'LogFileSize' => 0,
				'Hostname' => self::PROXY_NAMES[self::PASSIVE],
				'Server' => '127.0.0.1'
			]
		];
	}

	/**
	 * Server configuration common for both tests.
	 *
	 * @return array
	 */
	private static function getServerConfiguration() {
		return [
			'DebugLevel' => 3,
			'LogFileSize' => 0,
			// configuration cache is synced only by the test
			'CacheUpdateFrequency' => 3600,
			// configuration is pushed to passive proxy only by the test
			'ProxyConfigFrequency' => 3600
		];
	}

	/**
	 * @inheritdoc
	 */
	public function prepareData() {
		$response = $this->call('templategroup.get', [
			'filter' => ['name' => 'Templates']
		]);
		$this->assertCount(1, $response['result'], 'Template group "Templates" not found');

		$response = $this->call('template.create', [
			'host' => self::TEMPLATE_NAME,
			'groups' => [['groupid' => $response['result'][0]['groupid']]],
			'macros' => [
				['macro' => self::TEMPLATE_MACRO, 'value' => self::TEMPLATE_MACRO_VALUE]
			]
		]);
		$this->assertArrayHasKey('templateids', $response['result']);
		self::$templateid = $response['result']['templateids'][0];

		$response = $this->call('item.create', [
			'name' => 'Template macro echo',
			'key_' => self::ITEM_KEY,
			'type' => ITEM_TYPE_ZABBIX_ACTIVE,
			'value_type' => ITEM_VALUE_TYPE_UINT64,
			'delay' => '1s',
			'hostid' => self::$templateid
		]);
		$this->assertArrayHasKey('itemids', $response['result']);

		return true;
	}

	public static function clearData(): void {
		if (CAPIHelper::getSessionId() === null) {
			CAPIHelper::authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		$hostids = array_merge(array_values(self::$hostids), array_values(self::$anchor_hostids));
		if (count($hostids) > 0) {
			CAPIHelper::call('host.delete', $hostids);
		}
		self::$hostids = [];
		self::$anchor_hostids = [];

		if (self::$templateid !== null) {
			CAPIHelper::call('template.delete', [self::$templateid]);
			self::$templateid = null;
		}

		if (count(self::$proxyids) > 0) {
			CAPIHelper::call('proxy.delete', array_values(self::$proxyids));
		}
		self::$proxyids = [];
	}

	/**
	 * @configurationDataProvider activeProxyConfigurationProvider
	 */
	public function testProxyTemplateMacroCleanup_activeProxy() {
		$this->checkTemplateReturnsInSameSync(self::ACTIVE);
	}

	/**
	 * @configurationDataProvider passiveProxyConfigurationProvider
	 */
	public function testProxyTemplateMacroCleanup_passiveProxy() {
		$this->checkTemplateReturnsInSameSync(self::PASSIVE);
	}

	/**
	 * Proxy must keep resolving template macros when the template it removed as unused comes back before the
	 * removal reaches its configuration cache:
	 *   1) host linked to the template with the macro is monitored by the proxy;
	 *   2) host is moved to the server, the proxy removes the host and keeps the template, now unused;
	 *   3) proxy is restarted, the template cleanup after its first sync removes the unused template from the proxy
	 *      database;
	 *   4) host is moved back to the proxy, the next proxy sync gets the template removal and its return together;
	 *   5) proxy must serve the active check with the template macro resolved.
	 *
	 * @param string $mode  self::ACTIVE or self::PASSIVE
	 */
	private function checkTemplateReturnsInSameSync($mode) {
		$this->createProxy($mode);

		// proxy database is kept between runs while the restored server database hands out the same ids again, so
		// it may hold templates of earlier runs with ids of the hosts about to be created - the template cleanup
		// after the first proxy sync since start removes them while the proxy has no hosts yet
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
		$this->syncProxy($mode);

		$this->createHosts($mode);

		// 1) host is monitored by the proxy, the template macro is resolved
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
		$this->syncProxy($mode);

		$this->waitForProxyActiveCheck($mode, true, 'Proxy does not serve the template item with the template macro'.
				' resolved');

		// 2) host leaves the proxy, the template stays in the proxy database unused
		$this->setHostMonitoredBy($mode, ZBX_MONITORED_BY_SERVER);

		$this->waitForProxyActiveCheck($mode, false, 'Host moved to the server is still monitored by the proxy');

		// 3) the template cleanup follows the first sync after the proxy start - active proxy syncs right after start,
		// passive proxy syncs the first push; no other proxy sync may happen before the host comes back, so that
		// without the fix the template removal and its return would be applied to the configuration cache together
		self::stopComponent(self::COMPONENT_PROXY);
		$this->startComponent(self::COMPONENT_PROXY);

		if ($mode === self::PASSIVE) {
			$this->syncProxy($mode);
		}

		$this->waitForTemplateCleanup();

		// 4) host comes back, the same proxy sync gets the template removal and the template again
		$this->setHostMonitoredBy($mode, ZBX_MONITORED_BY_PROXY);

		// 5) the template macro must still be resolved
		$this->waitForProxyActiveCheck($mode, true, 'Proxy does not resolve the template macro after the template it'.
				' removed as unused came back in the same configuration sync');

		// the configuration cache must not lose the template macro on the following syncs either
		$this->syncProxy($mode);

		$this->waitForProxyActiveCheck($mode, true, 'Proxy does not resolve the template macro after the next'.
				' configuration sync');
	}

	/**
	 * Create the proxy.
	 *
	 * @param string $mode  self::ACTIVE or self::PASSIVE
	 */
	private function createProxy($mode) {
		$proxy = [
			'name' => self::PROXY_NAMES[$mode]
		];

		if ($mode === self::PASSIVE) {
			$proxy['operating_mode'] = PROXY_OPERATING_MODE_PASSIVE;
			$proxy['address'] = '127.0.0.1';
			$proxy['port'] = self::getConfigurationValue(self::COMPONENT_PROXY, 'ListenPort');
		}
		else {
			$proxy['operating_mode'] = PROXY_OPERATING_MODE_ACTIVE;
		}

		$response = $this->call('proxy.create', $proxy);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$proxyids[$mode] = $response['result']['proxyids'][0];
	}

	/**
	 * Create the host linked to the template and the anchor host monitored by the proxy.
	 *
	 * @param string $mode  self::ACTIVE or self::PASSIVE
	 */
	private function createHosts($mode) {
		$response = $this->call('host.create', [
			'host' => self::HOSTNAMES[$mode],
			'groups' => [['groupid' => 4]],
			'templates' => [['templateid' => self::$templateid]],
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyids[$mode]
		]);
		$this->assertArrayHasKey('hostids', $response['result']);
		self::$hostids[$mode] = $response['result']['hostids'][0];

		// keeps the proxy configuration cache using the changelog after the proxy restart
		$response = $this->call('host.create', [
			'host' => self::ANCHOR_HOSTNAMES[$mode],
			'groups' => [['groupid' => 4]],
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyids[$mode]
		]);
		$this->assertArrayHasKey('hostids', $response['result']);
		self::$anchor_hostids[$mode] = $response['result']['hostids'][0];
	}

	/**
	 * Sync the proxy configuration with the server configuration cache and wait until the proxy syncs its
	 * configuration cache.
	 *
	 * @param string $mode  self::ACTIVE or self::PASSIVE
	 */
	private function syncProxy($mode) {
		if ($mode === self::ACTIVE) {
			$log_path = self::getLogPath(self::COMPONENT_PROXY);
			clearstatcache(true, $log_path);
			$offset = filesize($log_path);

			$this->reloadConfigurationCache(self::COMPONENT_PROXY, 0);
			$matches = $this->waitForProxyLogMatch($offset, self::ACTIVE_SYNC_LOG_PATTERN,
					'Proxy did not finish the forced configuration cache reload');

			// the end of the sync is logged also when the sync failed
			$this->assertSame(0, preg_match(self::ACTIVE_SYNC_ERROR_LOG_PATTERN, $matches[0][0], $error),
					'Proxy failed the forced configuration cache reload: '.(isset($error[0]) ? $error[0] : ''));

			return;
		}

		// server pushes configuration only to passive proxy of known compatible version
		$this->callUntilDataIsPresent('proxy.get', [
			'output' => ['proxyid', 'compatibility'],
			'proxyids' => [self::$proxyids[self::PASSIVE]]
		], 30, 1, function ($response) {
			return ($response['result'][0]['compatibility'] == ZBX_PROXY_VERSION_CURRENT)
				? true
				: 'Server does not know the passive proxy version yet: '.json_encode($response['result']);
		});

		// a push that fails, for example right after the proxy restart, is not retried by the server before the
		// next regular push - push again, the trapper finishes only after the configuration syncer has synced the
		// pushed configuration
		$error = null;

		for ($attempt = 0; $attempt < 3; $attempt++) {
			self::skipLog(self::COMPONENT_PROXY);
			$this->executeRuntimeControlCommand(self::COMPONENT_SERVER,
					'proxy_config_cache_reload='.self::PROXY_NAMES[self::PASSIVE]);

			try {
				$this->waitForLogLineToBePresent(self::COMPONENT_PROXY, self::PASSIVE_SYNC_LOG_LINE, true, 15);

				return;
			}
			catch (Exception $e) {
				$error = $e->getMessage();
			}
		}

		$this->fail('Server did not push configuration to the passive proxy: '.$error);
	}

	/**
	 * Wait until the proxy logs the template cleanup after its first sync since start and check that it removed the
	 * unused template. The proxy log is cleared on start, so it holds only the cleanup of the current proxy run.
	 */
	private function waitForTemplateCleanup() {
		$matches = $this->waitForProxyLogMatch(0, self::CLEANUP_LOG_PATTERN,
				'Proxy did not run the template cleanup after its first sync since start');

		$this->assertGreaterThan(0, (int) end($matches[1]), 'Proxy template cleanup did not remove the unused template');
	}

	/**
	 * Wait until the proxy log matches the pattern.
	 *
	 * @param int    $offset   proxy log offset to match from
	 * @param string $pattern  regular expression
	 * @param string $message  failure message
	 *
	 * @return array  matches as returned by preg_match_all()
	 */
	private function waitForProxyLogMatch($offset, $pattern, $message) {
		$log_path = self::getLogPath(self::COMPONENT_PROXY);
		$matches = [];

		for ($i = 0; $i < 15; $i++) {
			$content = file_get_contents($log_path, false, null, $offset);

			if ($content !== false && preg_match_all($pattern, $content, $matches) != 0) {
				return $matches;
			}

			sleep(1);
		}

		$this->fail($message);
	}

	/**
	 * Move the host between the proxy and the server and sync the server and the proxy.
	 *
	 * @param string $mode          self::ACTIVE or self::PASSIVE
	 * @param int    $monitored_by  ZBX_MONITORED_BY_PROXY or ZBX_MONITORED_BY_SERVER
	 */
	private function setHostMonitoredBy($mode, $monitored_by) {
		$host = [
			'hostid' => self::$hostids[$mode],
			'monitored_by' => $monitored_by
		];

		if ($monitored_by == ZBX_MONITORED_BY_PROXY) {
			$host['proxyid'] = self::$proxyids[$mode];
		}

		$response = $this->call('host.update', $host);
		$this->assertArrayHasKey('hostids', $response['result']);

		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
		$this->syncProxy($mode);
	}

	/**
	 * Wait until the proxy starts or stops serving the template item of the host with the template macro resolved.
	 *
	 * @param string $mode      self::ACTIVE or self::PASSIVE
	 * @param bool   $expected  true to wait for the resolved item to be served, false to wait for no item at all
	 * @param string $message   failure message
	 */
	private function waitForProxyActiveCheck($mode, $expected, $message) {
		$keys = [];

		for ($i = 0; $i < 15; $i++) {
			$checks = $this->getClient(self::COMPONENT_PROXY)->getActiveChecks(self::HOSTNAMES[$mode]);
			$keys = is_array($checks) ? array_column($checks, 'key') : [];

			if ($expected ? in_array(self::ITEM_KEY_RESOLVED, $keys) : count($keys) == 0) {
				break;
			}

			sleep(1);
		}

		$this->assertSame($expected, $expected ? in_array(self::ITEM_KEY_RESOLVED, $keys) : count($keys) != 0,
				$message.', active checks: '.json_encode($keys));
	}
}
