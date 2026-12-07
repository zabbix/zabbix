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

require_once dirname(__FILE__).'/testVaultMacros.php';

/**
 * Re-runs the testVaultMacros suite with hosts monitored by active proxy. Server retrieves Vault macro values and
 * sends them to proxy together with configuration, so database credentials must not be sent to proxy either.
 *
 * @required-components server, proxy
 * @suite-components-reuse true
 * @configurationDataProvider withoutPrefixConfigurationProvider
 * @onAfter clearData
 */
class testVaultMacrosProxy extends testVaultMacros {

	const HOST_NAME_SUFFIX = '_proxy';
	const PROXY_NAME = 'test_vault_macros_proxy';
	const SECRETS_PROVIDER = ZBX_PROXY_SECRETS_PROVIDER_SERVER;

	private static $proxyid;

	public function withoutPrefixConfigurationProvider() {
		$configuration = parent::withoutPrefixConfigurationProvider();

		$configuration[self::COMPONENT_PROXY] = [
			'ProxyMode' => PROXY_OPERATING_MODE_ACTIVE,
			'Hostname' => static::PROXY_NAME,
			'Server' => '127.0.0.1:'.PHPUNIT_PORT_PREFIX.self::SERVER_PORT_SUFFIX
		] + ($configuration[self::COMPONENT_PROXY] ?? []);

		return $configuration;
	}

	/**
	 * Writes Vault secrets and creates proxy before server and proxy are started.
	 */
	public function prepareData() {
		parent::prepareData();

		$response = $this->call('proxy.create', [
			'name' => static::PROXY_NAME,
			'operating_mode' => PROXY_OPERATING_MODE_ACTIVE
		]);
		$this->assertArrayHasKey('proxyids', $response['result']);
		self::$proxyid = $response['result']['proxyids'][0];

		$this->call('settings.update', ['proxy_secrets_provider' => static::SECRETS_PROVIDER]);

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

		CAPIHelper::call('settings.update', ['proxy_secrets_provider' => ZBX_PROXY_SECRETS_PROVIDER_SERVER]);
	}

	protected function getHostParameters() {
		return [
			'monitored_by' => ZBX_MONITORED_BY_PROXY,
			'proxyid' => self::$proxyid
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
