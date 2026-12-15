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

require_once dirname(__FILE__).'/testVaultMacros.php';

/**
 * Re-runs the testVaultMacros suite with hosts monitored by active proxy. Server retrieves Vault macro values and
 * sends them to proxy together with configuration, so database credentials must not be sent to proxy either.
 *
 * @required-components server, proxy
 * @suite-components-reuse true
 * @configurationDataProvider defaultConfigurationProvider
 * @onAfter clearData
 */
class testVaultMacrosProxy extends testVaultMacros {

	const HOST_NAME_SUFFIX = '_proxy';
	const PROXY_NAME = 'test_vault_macros_proxy';

	private static $proxyid;

	public function defaultConfigurationProvider() {
		$configuration = parent::defaultConfigurationProvider();

		$configuration[self::COMPONENT_PROXY] = [
			'ProxyMode' => 0,
			'Hostname' => static::PROXY_NAME,
			'Server' => '127.0.0.1:'.PHPUNIT_PORT_PREFIX.self::SERVER_PORT_SUFFIX
		];

		return $configuration;
	}

	/**
	 * Writes Vault secrets and creates proxy before server and proxy are started.
	 */
	public function prepareData() {
		parent::prepareData();

		$response = $this->call('proxy.create', [
			'host' => static::PROXY_NAME,
			'status' => HOST_STATUS_PROXY_ACTIVE
		]);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$proxyid = $response['result']['proxyids'][0];

		return true;
	}

	/**
	 * Deletes hosts and then proxy monitoring them.
	 */
	public static function clearData(): void {
		parent::clearData();

		if (self::$proxyid === null) {
			return;
		}

		if (CAPIHelper::getSessionId() === null) {
			CAPIHelper::authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		$response = CAPIHelper::call('proxy.delete', [self::$proxyid]);
		self::assertArrayHasKey('result', $response, 'Failed to delete proxy: '.json_encode($response));
		self::assertContains((string) self::$proxyid, $response['result']['proxyids']);
		self::$proxyid = null;
	}

	protected function getHostParameters() {
		return [
			'proxy_hostid' => self::$proxyid
		];
	}

	/**
	 * Server configuration cache is reloaded first, then proxy requests configuration with Vault macro values.
	 */
	protected function syncConfiguration() {
		parent::syncConfiguration();
		$this->reloadConfigurationCache(self::COMPONENT_PROXY);
	}
}
