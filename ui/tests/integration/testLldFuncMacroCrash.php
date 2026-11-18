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
require_once dirname(__FILE__).'/../include/helpers/CDataHelper.php';

/**
 * Function macro containing an expression macro that cannot be evaluated ({{?(}.fmtnum(...)}) in a trigger
 * prototype must not crash the LLD worker.
 *
 * @required-components server
 * @configurationDataProvider serverConfigurationProvider
 * @onAfter clearData
 */
class testLldFuncMacroCrash extends CIntegrationTest {

	const HOST = 'lld_func_macro_crash';
	const LLD_KEY = 'lld.crash';
	const ROWS = 20;

	private static $hostid;

	public function serverConfigurationProvider() {
		return [
			self::COMPONENT_SERVER => [
				'DebugLevel' => 3,
				'LogFileSize' => 0
			]
		];
	}

	public static function clearData(): void {
		if (self::$hostid !== null) {
			CDataHelper::call('host.delete', [self::$hostid]);
		}
	}

	public function prepareData() {
		$response = $this->call('host.create', [
			'host' => self::HOST,
			'groups' => [['groupid' => 4]]
		]);
		self::$hostid = $response['result']['hostids'][0];

		$response = $this->call('discoveryrule.create', [
			'hostid' => self::$hostid,
			'name' => 'LLD rule',
			'key_' => self::LLD_KEY,
			'type' => ITEM_TYPE_TRAPPER
		]);
		$ruleid = $response['result']['itemids'][0];

		$this->call('itemprototype.create', [
			'hostid' => self::$hostid,
			'ruleid' => $ruleid,
			'name' => 'Item {#X}',
			'key_' => 'trap[{#X}]',
			'type' => ITEM_TYPE_TRAPPER,
			'value_type' => ITEM_VALUE_TYPE_FLOAT
		]);

		/*
		 * {?(} is accepted as an expression macro token but fails to evaluate. The function macro parameters
		 * are then parsed and replaced at a position shifted by the end offset of the {?(} token, which with
		 * this prefix ends past the end of the string.
		 */
		$this->call('triggerprototype.create', [
			'description' => 'Trigger {#X}',
			'expression' => 'last(/'.self::HOST.'/trap[{#X}])>0',
			'comments' => str_repeat('P', 16).'{{?(}.fmtnum('.str_repeat('1', 40).')}'
		]);

		return true;
	}

	public function testLldFuncMacroCrash_invalidExpressionMacroInFunctionMacro() {
		$this->reloadConfigurationCacheAndWaitForLogLine(self::COMPONENT_SERVER);

		$rows = [];

		for ($i = 0; $i < self::ROWS; $i++) {
			$rows[] = ['{#X}' => 'e'.$i];
		}

		$this->sendSenderValue(self::HOST, self::LLD_KEY, json_encode($rows));

		$this->callUntilDataIsPresent('trigger.get', [
			'hostids' => [self::$hostid],
			'filter' => ['flags' => ZBX_FLAG_DISCOVERY_CREATED],
			'output' => ['triggerid']
		], 30, 2, function ($response) {
			return count($response['result']) == self::ROWS;
		});

		$log = file_get_contents(self::getLogPath(self::COMPONENT_SERVER));
		$this->assertEquals(0, preg_match('/Got signal \[signal:(11|6|7|8)\(|One child process died/', $log),
				'Server process crashed.'
		);
	}
}
