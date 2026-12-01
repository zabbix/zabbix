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
 * @required-components server, proxy
 * @onAfter clearData
 */
class testProxyTemplateMacroCleanup extends CIntegrationTest {

	const PROXY_NAME = 'Template macro cleanup proxy';
	const HOSTNAME = 'tmpl_macro_cleanup_host';
	const ANCHOR_HOSTNAME = 'tmpl_macro_cleanup_anchor';
	const TEMPLATE_NAME = 'Template macro cleanup template';
	const TEMPLATE_MACRO = '{$TMPL_CLEANUP_VALUE}';
	const TEMPLATE_MACRO_VALUE = '42';
	const ITEM_KEY = 'system.run[echo {$TMPL_CLEANUP_VALUE}]';
	const ITEM_KEY_RESOLVED = 'system.run[echo 42]';
	const CLEANUP_LOG_PATTERN = '/End of proxyconfig_remove_unused_templates\(\) removed:(\d+)/';

	private static $proxyid;
	private static $templateid;
	private static $hostid;
	private static $anchor_hostid;

	/**
	 * Component configuration provider.
	 *
	 * @return array
	 */
	public function configurationProvider() {
		return [
			self::COMPONENT_SERVER => [
				'DebugLevel' => 3,
				'LogFileSize' => 0,
				// configuration cache is synced only by the test
				'CacheUpdateFrequency' => 3600
			],
			self::COMPONENT_PROXY => [
				'ProxyMode' => PROXY_OPERATING_MODE_ACTIVE,
				'DebugLevel' => 3,
				'LogFileSize' => 0,
				'Hostname' => self::PROXY_NAME,
				'Server' => '127.0.0.1:'.self::getConfigurationValue(self::COMPONENT_SERVER, 'ListenPort'),
				// configuration is synced only by the test, so the template removal and its return are applied
				// to the configuration cache by the same sync
				'ProxyConfigFrequency' => 3600
			]
		];
	}

	/**
	 * @inheritdoc
	 */
	public function prepareData() {
		$response = $this->call('proxy.create', [
			'name' => self::PROXY_NAME,
			'operating_mode' => PROXY_OPERATING_MODE_ACTIVE
		]);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$proxyid = $response['result']['proxyids'][0];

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

		$response = $this->call('host.create', [
			'host' => self::HOSTNAME,
			'groups' => [['groupid' => 4]],
			'templates' => [['templateid' => self::$templateid]],
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyid
		]);
		$this->assertArrayHasKey('hostids', $response['result']);
		self::$hostid = $response['result']['hostids'][0];

		// keeps the proxy configuration cache using the changelog after the proxy restart
		$response = $this->call('host.create', [
			'host' => self::ANCHOR_HOSTNAME,
			'groups' => [['groupid' => 4]],
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyid
		]);
		$this->assertArrayHasKey('hostids', $response['result']);
		self::$anchor_hostid = $response['result']['hostids'][0];

		return true;
	}

	public static function clearData(): void {
		if (CAPIHelper::getSessionId() === null) {
			CAPIHelper::authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		$hostids = [];
		foreach ([self::$hostid, self::$anchor_hostid] as $hostid) {
			if ($hostid !== null) {
				$hostids[] = $hostid;
			}
		}
		if (count($hostids) > 0) {
			CAPIHelper::call('host.delete', $hostids);
		}
		self::$hostid = null;
		self::$anchor_hostid = null;

		if (self::$templateid !== null) {
			CAPIHelper::call('template.delete', [self::$templateid]);
			self::$templateid = null;
		}

		if (self::$proxyid !== null) {
			CAPIHelper::call('proxy.delete', [self::$proxyid]);
			self::$proxyid = null;
		}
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
	 * @configurationDataProvider configurationProvider
	 */
	public function testProxyTemplateMacroCleanup_templateReturnsInSameSync() {
		// 1) host is monitored by the proxy, the template macro is resolved
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_PROXY);

		$this->waitForProxyActiveCheck(true, 'Proxy does not serve the template item with the template macro'.
				' resolved');

		// 2) host leaves the proxy, the template stays in the proxy database unused
		$this->setHostMonitoredBy(ZBX_MONITORED_BY_SERVER);

		$this->waitForProxyActiveCheck(false, 'Host moved to the server is still monitored by the proxy');

		// 3) the template cleanup follows the first sync after the proxy start, the template removal is applied to
		// the configuration cache only by the next sync, so no proxy sync may happen before the host comes back
		self::stopComponent(self::COMPONENT_PROXY);
		$this->startComponent(self::COMPONENT_PROXY);

		// template cleanup is logged on debug level only
		$this->executeRuntimeControlCommand(self::COMPONENT_PROXY, 'log_level_increase=configuration syncer');

		$offset = filesize(self::getLogPath(self::COMPONENT_PROXY));
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_PROXY);
		$this->waitForTemplateCleanup($offset);

		// 4) host comes back, the same proxy sync gets the template removal and the template again
		$this->setHostMonitoredBy(ZBX_MONITORED_BY_PROXY);

		// 5) the template macro must still be resolved
		$this->waitForProxyActiveCheck(true, 'Proxy does not resolve the template macro after the template it'.
				' removed as unused came back in the same configuration sync');

		// the configuration cache must not lose the template macro on the following syncs either
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_PROXY);

		$this->waitForProxyActiveCheck(true, 'Proxy does not resolve the template macro after reloading the'.
				' configuration cache');
	}

	/**
	 * Wait until the proxy logs the template cleanup and check that it removed the unused template.
	 *
	 * @param int $offset  proxy log offset to look for the template cleanup from
	 */
	private function waitForTemplateCleanup($offset) {
		$log_path = self::getLogPath(self::COMPONENT_PROXY);
		$removed = [];

		for ($i = 0; $i < 10; $i++) {
			$content = file_get_contents($log_path, false, null, $offset);
			preg_match_all(self::CLEANUP_LOG_PATTERN, $content === false ? '' : $content, $matches);
			$removed = $matches[1];

			if (count($removed) != 0) {
				break;
			}

			sleep(1);
		}

		$this->assertNotEmpty($removed, 'Proxy did not run the template cleanup after its first sync since start');
		$this->assertGreaterThan(0, (int) end($removed), 'Proxy template cleanup did not remove the unused template');
	}

	/**
	 * Move the host between the proxy and the server and sync the server and the proxy.
	 *
	 * @param int $monitored_by  ZBX_MONITORED_BY_PROXY or ZBX_MONITORED_BY_SERVER
	 */
	private function setHostMonitoredBy($monitored_by) {
		$host = [
			'hostid' => self::$hostid,
			'monitored_by' => $monitored_by
		];

		if ($monitored_by == ZBX_MONITORED_BY_PROXY) {
			$host['proxyid'] = self::$proxyid;
		}

		$response = $this->call('host.update', $host);
		$this->assertArrayHasKey('hostids', $response['result']);

		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_PROXY);
	}

	/**
	 * Wait until the proxy starts or stops serving the template item of the host with the template macro resolved.
	 *
	 * @param bool   $expected  true to wait for the resolved item to be served, false to wait for no item at all
	 * @param string $message   failure message
	 */
	private function waitForProxyActiveCheck($expected, $message) {
		$keys = [];

		for ($i = 0; $i < 15; $i++) {
			$checks = $this->getClient(self::COMPONENT_PROXY)->getActiveChecks(self::HOSTNAME);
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
