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
 * Host creation through the API while the "permissions_rebuild" runtime control command is running.
 *
 * The rebuild clears and repopulates the permission cache tables in one transaction. A host created
 * in an existing host group must still be created successfully and be visible to users with read
 * rights on that group once the rebuild has finished.
 *
 * A large number of hosts is created so that the rebuild transaction stays open for a few seconds.
 * Only the API, runtime control and the server log are used.
 *
 * @required-components server
 * @configurationDataProvider serverConfigurationProvider
 * @backup hosts,users,usrgrp,hstgrp,role,ids
 */
class testPermissionsRebuild extends CIntegrationTest {

	const BULK_HOSTS = 12000;
	const BULK_BATCH = 500;
	const PASSWORD = 'Rebuild_test_123!';

	const HG_BULK = 'rebuild bulk group';
	const HG_SECRET = 'rebuild secret group';

	const H_SECRET = 'rebuild_secret_host';
	const H_BEFORE = 'rebuild_host_created_before';
	const H_DURING = 'rebuild_host_created_during';

	const UG_SECRET = 'rebuild secret ugroup';
	const U_READER = 'rebuild_reader';

	private static $groupids = [];

	public function serverConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => [
				'DebugLevel' => 4,
				'LogFileSize' => 0
			]
		];
	}

	public function prepareData() {
		foreach ([self::HG_BULK, self::HG_SECRET] as $name) {
			$response = $this->call('hostgroup.create', ['name' => $name]);
			self::$groupids[$name] = $response['result']['groupids'][0];
		}

		/* makes sure the host group set of the secret group already exists before the rebuild */
		$this->call('host.create', [
			'host' => self::H_SECRET,
			'groups' => [['groupid' => self::$groupids[self::HG_SECRET]]]
		]);

		for ($i = 0; $i < self::BULK_HOSTS; $i += self::BULK_BATCH) {
			$hosts = [];

			for ($j = $i; $j < $i + self::BULK_BATCH && $j < self::BULK_HOSTS; $j++) {
				$hosts[] = ['host' => 'rebuild_bulk_'.$j, 'groups' => [['groupid' => self::$groupids[self::HG_BULK]]]];
			}

			$this->call('host.create', $hosts);
		}

		$response = $this->call('usergroup.create', [
			'name' => self::UG_SECRET,
			'hostgroup_rights' => [['id' => self::$groupids[self::HG_SECRET], 'permission' => PERM_READ]]
		]);
		$usrgrpid = $response['result']['usrgrpids'][0];

		$response = $this->call('role.create', [
			'name' => 'rebuild user role',
			'type' => USER_TYPE_ZABBIX_USER,
			'rules' => ['api.access' => ZBX_ROLE_RULE_ENABLED]
		]);

		$this->call('user.create', [
			'username' => self::U_READER,
			'passwd' => self::PASSWORD,
			'roleid' => $response['result']['roleids'][0],
			'usrgrps' => [['usrgrpid' => $usrgrpid]]
		]);

		return true;
	}

	private function visibleHosts(array $hostnames): array {
		$this->authorize(self::U_READER, self::PASSWORD);

		try {
			$response = $this->call('host.get', ['output' => ['host'], 'filter' => ['host' => $hostnames]]);
		}
		finally {
			$this->authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		$hosts = array_column($response['result'], 'host');
		sort($hosts);

		return $hosts;
	}

	private static function countLogLines(string $needle): int {
		$log = @file_get_contents(self::getLogPath(self::COMPONENT_SERVER));

		return $log === false ? 0 : substr_count($log, $needle);
	}

	private function createHost(string $name): array {
		return CAPIHelper::call('host.create', [
			'host' => $name,
			'groups' => [['groupid' => self::$groupids[self::HG_SECRET]]]
		]);
	}

	public function testPermissionsRebuild_hostCreateDuringRebuild() {
		$this->authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);

		/* control: the same request succeeds when no rebuild is running */
		$response = $this->createHost(self::H_BEFORE);
		$this->assertArrayHasKey('result', $response, 'host.create failed without rebuild: '.json_encode($response));
		$this->assertEquals([self::H_BEFORE, self::H_SECRET], $this->visibleHosts([self::H_SECRET, self::H_BEFORE]));

		$stopped = self::countLogLines('thread stopped [permissions rebuild]');
		$cleared = self::countLogLines('[delete from hgset]');

		$this->executeRuntimeControlCommand(self::COMPONENT_SERVER, 'permissions_rebuild');

		/* wait until the rebuild transaction has cleared the cache tables */
		for ($i = 0; $i < 300 && self::countLogLines('[delete from hgset]') == $cleared; $i++) {
			usleep(20000);
		}

		$this->assertGreaterThan($cleared, self::countLogLines('[delete from hgset]'),
				'Rebuild did not reach clearing of the cache tables.');
		$this->assertEquals($stopped, self::countLogLines('thread stopped [permissions rebuild]'),
				'Rebuild finished too early, increase the number of hosts.');

		$start = microtime(true);
		$response = $this->createHost(self::H_DURING);
		$elapsed = microtime(true) - $start;

		fwrite(STDERR, sprintf("testPermissionsRebuild: host.create during rebuild returned after %.2f sec: %s\n",
				$elapsed, json_encode(array_key_exists('error', $response) ? $response['error'] : 'ok')));

		for ($i = 0; $i < 600 && self::countLogLines('thread stopped [permissions rebuild]') == $stopped; $i++) {
			usleep(100000);
		}

		$this->assertGreaterThan($stopped, self::countLogLines('thread stopped [permissions rebuild]'),
				'Rebuild did not finish.');
		$this->assertEquals(0, self::countLogLines('thread stopped [permissions rebuild] result: FAIL'),
				'Rebuild failed.');
		$this->assertEquals(0, self::countLogLines('Got signal [signal:11'), 'Server process crashed.');

		$this->assertArrayHasKey('result', $response, 'host.create failed while rebuild was running: '.
				json_encode($response));
		$this->assertEquals([self::H_BEFORE, self::H_DURING, self::H_SECRET],
				$this->visibleHosts([self::H_SECRET, self::H_BEFORE, self::H_DURING]),
				'Host created during rebuild is not visible to a user with read rights.');
	}
}
