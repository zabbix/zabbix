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


require_once __DIR__.'/../../include/CWebTest.php';

/**
 * @dataSource DiscoveredHosts, Proxies, HostAvailabilityWidget
 *
 * @backup hosts
 *
 * @onBefore prepareUpdateData, prepareDatatableLayout
 */
class testFormHostWizard extends CWebTest {

	public $link = 'zabbix.php?action=host.list';

	/**
	 * Attach MessageBehavior and TableBehavior to the test.
	 *
	 * @return array
	 */
	public function getBehaviors() {
		return [
			CMessageBehavior::class,
			CTableBehavior::class
		];
	}

	public function testFormHostWizard_WelcomeLayout() {
		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
	}
}
