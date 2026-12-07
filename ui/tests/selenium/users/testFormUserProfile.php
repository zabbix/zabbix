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


require_once __DIR__.'/../../include/CLegacyWebTest.php';
require_once __DIR__ . '/../../include/CWebTest.php';

/**
 * @backup users
 *
 * @onBefore prepareUserData
 * @onBefore prepareMediaTypeData
 */
class testFormUserProfile extends CLegacyWebTest {

	protected static $no_redirect_no_url_roleid;
	protected static $redirect_no_url_roleid;
	protected static $redirect_with_url_roleid;
	protected static $no_redirect_with_url_roleid;

	protected static $no_redirect_no_url_user;
	protected static $redirect_no_url_user;
	protected static $redirect_with_url_user;
	protected static $no_redirect_with_url_user;

	/**
	 * Function used to create roles.
	 */
	public function prepareUserData() {
		$role = CDataHelper::call('role.create', [
			[
				'name' => 'no_redirect_no_url',
				'type' => 2
			],
			[
				'name' => 'redirect_no_url',
				'type' => 2,
				'rules' => [
					'profile.redirect.enforce' => '1'
				]
			],
			[
				'name' => 'redirect_with_url',
				'type' => 2,
				'rules' => [
					'profile.redirect.enforce' => '1',
					'profile.redirect.url' => 'zabbix.php?action=report.status'
				]
			],
			[
				'name' => 'no_redirect_with_url',
				'type' => 2,
				'rules' => [
					'profile.redirect.url' => 'zabbix.php?action=report.status'
				]
			]
		]);
		$roleids = CDataHelper::getIds('name');
		self::$no_redirect_no_url_roleid = $roleids['no_redirect_no_url'];
		self::$redirect_no_url_roleid = $roleids['redirect_no_url'];
		self::$redirect_with_url_roleid = $roleids['redirect_with_url'];
		self::$no_redirect_with_url_roleid = $roleids['no_redirect_with_url'];

		$user = CDataHelper::call('user.create', [
			[
				'username' => 'no_redirect_no_url',
				'passwd' => 'test5678',
				'roleid' => self::$no_redirect_no_url_roleid,
				'usrgrps' => [
					[
						'usrgrpid' => '7'
					]
				]
			],
			[
				'username' => 'redirect_no_url',
				'passwd' => 'test5678',
				'roleid' => self::$redirect_no_url_roleid,
				'usrgrps' => [
					[
						'usrgrpid' => '7'
					]
				]
			],
			[
				'username' => 'redirect_with_url',
				'passwd' => 'test5678',
				'roleid' => self::$redirect_with_url_roleid,
				'usrgrps' => [
					[
						'usrgrpid' => '7'
					]
				]
			],
			[
				'username' => 'no_redirect_with_url',
				'passwd' => 'test5678',
				'roleid' => self::$no_redirect_with_url_roleid,
				'usrgrps' => [
					[
						'usrgrpid' => '7'
					]
				]
			]
		]);
		$userids = CDataHelper::getIds('username');
		self::$no_redirect_no_url_user = $userids['no_redirect_no_url'];
		self::$redirect_no_url_user = $userids['redirect_no_url'];
		self::$redirect_with_url_user = $userids['redirect_with_url'];
		self::$no_redirect_with_url_user = $userids['no_redirect_with_url'];
	}

	/**
	 * Attach MessageBehavior to the test.
	 *
	 * @return array
	 */
	public function getBehaviors() {
		return [CMessageBehavior::class];
	}

	protected static $old_password = 'zabbix';

	/**
	 * Enabled media type for the New media dialog - all default media types are disabled.
	 */
	public function prepareMediaTypeData() {
		CDataHelper::call('mediatype.create', [
			[
				'type' => MEDIA_TYPE_WEBHOOK,
				'name' => 'Webhook for user profile',
				'status' => MEDIA_TYPE_STATUS_ACTIVE,
				'script' => 'return 0;'
			]
		]);
	}

	public function testFormUserProfile_SimpleUpdate() {
		$sqlHashUsers = 'select userid,username,name,surname,passwd,url,autologin,lang,refresh,roleid,theme,attempt_failed,attempt_clock,rows_per_page'
				. ' from users order by userid';
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->zbxTestLogin('zabbix.php?action=userprofile.edit');

		$this->zbxTestCheckTitle('Profile');

		$this->query('button:Update')->waitUntilClickable()->one()->click();
		$this->assertMessage(TEST_GOOD, 'User updated');
		$this->zbxTestCheckHeader('Global view');

		$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
	}

	public function testFormUserProfile_Cancel() {
		$sqlHashUsers = 'select userid,username,name,surname,passwd,url,autologin,lang,refresh,roleid,theme,attempt_failed,attempt_clock,rows_per_page'
				. ' from users order by userid';
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->zbxTestLogin('zabbix.php?action=userprofile.edit');
		$this->zbxTestCheckHeader('Profile');
		$this->zbxTestInputTypeOverwrite('refresh', '60');

		$this->query('button:Cancel')->waitUntilClickable()->one()->click();
		$this->zbxTestCheckHeader('Global view');

		$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
	}

	public function testFormUserProfile_ThemeChange() {
		$sqlHashUsers = "select * from users where username<>'".PHPUNIT_LOGIN_NAME."' order by userid";
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->page->login()->open('zabbix.php?action=userprofile.edit')->waitUntilReady();
		$form = $this->query('name:userprofile_form')->asForm()->waitUntilVisible()->one();

		// Check theme fields options.
		$this->assertEquals(['System default', 'Blue', 'Blue (classic)', 'Dark', 'Dark blue', 'Dark (classic)',
				'High-contrast light', 'High-contrast dark'], $this->query('name:theme')->asDropdown()->waitUntilVisible()
				->one()->getOptions()->asText()
		);

		$form->fill(['Theme' => 'Blue'])->submit();
		$this->page->waitUntilReady();
		CDashboardElement::find()->waitUntilVisible()->waitUntilReady();
		$this->assertMessage(TEST_GOOD, 'User updated');
		$this->zbxTestCheckHeader('Global view');
		$row = DBfetch(DBselect("select theme from users where username='".PHPUNIT_LOGIN_NAME."'"));
		$this->assertEquals('blue-theme', $row['theme']);

		$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
	}

	public static function passwords() {
		return [
			[[
				'expected' => TEST_BAD,
				'password1' => '',
				'password2' => '',
				'error_msg' => ['Password' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_BAD,
				'password1' => 'abcd1234',
				'password2' => 'abCD1235',
				'error_msg' => ['Password' => 'Must not be one of common or context-specific passwords.']
			]],
			[[
				'expected' => TEST_BAD,
				'password1' => '12345',
				'password2' => '123456',
				'error_msg' => ['Password' => 'Must be at least 8 characters long.']
			]],
			[[
				'expected' => TEST_BAD,
				'old_password' => 'test_123',
				'password1' => "test_123",
				'password2' => "test_123",
				'error_msg' => 'Incorrect current password.'
			]],
			[[
				'expected' => TEST_BAD,
				'old_password' => '',
				'password1' => "'\'$\"\"!$@$#^%$+-=~`\`\\",
				'password2' => "'\'$\"\"!$@$#^%$+-=~`\`\\",
				'error_msg' => ['Current password' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_GOOD,
				'password1' => "'\'$\"\"!$@$#^%$+-=~`\`\\",
				'password2' => "'\'$\"\"!$@$#^%$+-=~`\`\\"
			]],
			[[
				'expected' => TEST_GOOD,
				'password1' => 'New_PASS_123',
				'password2' => 'New_PASS_123'
			]]
		];
	}

	/**
	 * @dataProvider passwords
	 */
	public function testFormUserProfile_PasswordChange($data) {
		$sqlHashUsers = 'select * from users order by userid';
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->zbxTestLogin('zabbix.php?action=userprofile.edit');

		$form = $this->query('name:userprofile_form')->asForm()->waitUntilVisible()->one();
		$form->query('button:Change password')->waitUntilClickable()->one()->click();
		foreach (['current_password', 'password1', 'password2'] as $id) {
			$form->query('id', $id)->waitUntilVisible()->one();
		}
		$form->fill([
			'Current password' => (array_key_exists('old_password', $data)) ? $data['old_password'] : self::$old_password,
			'Password' => $data['password1'],
			'Password (once again)' => $data['password2']
		]);
		$form->submit();

		if ($this->page->isAlertPresent()) {
			$this->page->acceptAlert();
		}

		switch ($data['expected']) {
			case TEST_GOOD:
				$this->assertTrue($this->query('button:Sign in')->waitUntilVisible()->one()->isClickable());
				$this->page->assertTitle('Zabbix');
				$this->page->userLogin('Admin', $data['password1']);
				$this->assertTrue($this->query('xpath://a[@title="Admin (Zabbix Administrator)" and text()='.
						'"User settings"]')->exists()
				);
				self::$old_password = $data['password1'];
				// TODO: Following test fails on Jenkins with error access denied for Admin to dashboard page. Logout may help
				$this->page->logout();
				break;
			case TEST_BAD:
				if (is_array($data['error_msg'])) {
					$this->assertInlineError($form, $data['error_msg']);
				}
				else {
					$this->assertMessage(TEST_BAD, 'Cannot update user', $data['error_msg']);
				}
				$this->zbxTestCheckTitle('Profile');
				$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
				break;
		}
	}

	public static function refresh() {
		return [
			[[
				'expected' => TEST_BAD,
				'refresh' => ' ',
				'error_msg' => ['Refresh' => 'This field cannot be empty.']

			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => 's',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1.5',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '{$DEFAULT_DELAY}',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1d',
				'error_msg' => ['Refresh' => 'Value must be between 0 and 3600s (1h).']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '36001',
				'error_msg' => ['Refresh' => 'Value must be between 0 and 3600s (1h).']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1y',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '0'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '1'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '3600'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '1s'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '1m'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '1h'
			]],
			[[
				'expected' => TEST_GOOD,
				'refresh' => '30s'
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1000ms',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1000000us',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'refresh' => '1000000000ns',
				'error_msg' => ['Refresh' => 'A time unit is expected.']
			]]
		];
	}

	/**
	 * @dataProvider refresh
	 */
	public function testFormUserProfile_RefreshTime($data) {
		$sqlHashUsers = 'select * from users order by userid';
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->zbxTestLogin('zabbix.php?action=userprofile.edit');
		$form = $this->query('name:userprofile_form')->asForm()->waitUntilVisible()->one();

		$this->zbxTestInputTypeOverwrite('refresh', $data['refresh']);
		$this->query('button:Update')->waitUntilClickable()->one()->click();

		switch ($data['expected']) {
			case TEST_GOOD:
				$this->assertMessage(TEST_GOOD, 'User updated');
				$this->zbxTestCheckHeader('Global view');
				$row = DBfetch(DBselect("select refresh from users where username='".PHPUNIT_LOGIN_NAME."'"));
				$this->assertEquals($data['refresh'] , $row['refresh']);
				break;
			case TEST_BAD:
				$this->assertInlineError($form, $data['error_msg']);
				$this->zbxTestCheckTitle('Profile');
				$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
				break;
		}
	}

	public static function autologout() {
		return [
			[[
				'expected' => TEST_BAD,
				'autologout' => ' ',
				'error_msg' => ['Auto-logout' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => 's',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '1.5',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '{$DEFAULT_DELAY}',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '1s',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '1m',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '25h',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '2d',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '89',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '86401',
				'error_msg' => ['Auto-logout' => 'Value must be between 90s (1m 30s) and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '1y',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_GOOD,
				'autologout' => '0'
			]],
			[[
				'expected' => TEST_GOOD,
				'autologout' => '90'
			]],
			[[
				'expected' => TEST_GOOD,
				'autologout' => '10000'
			]],
			[[
				'expected' => TEST_GOOD,
				'autologout' => '2m'
			]],
			[[
				'expected' => TEST_GOOD,
				'autologout' => '1d'
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '90000ms',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '90000000us',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'autologout' => '90000000000ns',
				'error_msg' => ['Auto-logout' => 'A time unit is expected.']
			]]
		];
	}

	/**
	 * @dataProvider autologout
	 */
	public function testFormUserProfile_AutologoutTime($data) {
		$sqlHashUsers = 'select * from users order by userid';
		$oldHashUsers = CDBHelper::getHash($sqlHashUsers);

		$this->zbxTestLogin('zabbix.php?action=userprofile.edit');
		$form = $this->query('name:userprofile_form')->asForm()->waitUntilVisible()->one();

		$this->zbxTestCheckboxSelect('autologout_visible', true);
		$this->zbxTestInputTypeOverwrite('autologout', $data['autologout']);
		$this->query('button:Update')->waitUntilClickable()->one()->click();

		switch ($data['expected']) {
			case TEST_GOOD:
				$this->assertMessage(TEST_GOOD, 'User updated');
				$this->zbxTestCheckHeader('Global view');
				$row = DBfetch(DBselect("select autologout from users where username='".PHPUNIT_LOGIN_NAME."'"));
				$this->assertEquals($data['autologout'] , $row['autologout']);
				break;
			case TEST_BAD:
				$this->assertInlineError($form, $data['error_msg']);
				$this->zbxTestCheckTitle('Profile');
				$this->assertEquals($oldHashUsers, CDBHelper::getHash($sqlHashUsers));
				break;
		}
	}
	public static function messaging() {
		return [
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => ' ',
				'error_msg' => ['Message timeout' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => 's',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '1.5',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '{$DEFAULT_DELAY}',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '0',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '1s',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '29',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '25h',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '2d',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '86401',
				'error_msg' => ['Message timeout' => 'Value must be between 30s and 86400s (1d).']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '1y',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_GOOD,
				'messages_disabled' => true,
				'timeout' => '30s'
			]],
			[[
				'expected' => TEST_GOOD,
				'timeout' => '1m',
				'suppressed' => true
			]],
			[[
				'expected' => TEST_GOOD,
				'timeout' => '1d',
				'suppressed' => false
			]],
			[[
				'expected' => TEST_GOOD
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '30000ms',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '30000000us',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]],
			[[
				'expected' => TEST_BAD,
				'messages_disabled' => true,
				'timeout' => '30000000000ns',
				'error_msg' => ['Message timeout' => 'A time unit is expected.']
			]]
		];
	}

	/**
	 * @dataProvider messaging
	 */
	public function testFormUserProfile_MessagesTimeout($data) {
		$this->zbxTestLogin('zabbix.php?action=userprofile.notification.edit');
		$this->zbxTestCheckHeader('Notifications');
		$this->zbxTestTabSwitch('Frontend notifications');
		$form = $this->query('id:userprofile-notification-form')->asForm()->waitUntilVisible()->one();

		if (array_key_exists('messages_disabled', $data)) {
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_timeout'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//z-select[@id='messages_sounds.repeat']/input[@type='hidden']");
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_triggers.recovery'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//z-select[@id='messages_sounds.recovery']/input[@type='hidden']");
			$this->zbxTestAssertElementPresentXpath("//button[@name='start'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//button[@name='stop'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_show_suppressed'][@disabled]");
		}

		if (array_key_exists('timeout', $data)) {
			$this->zbxTestCheckboxSelect('messages_enabled', true);
			$this->zbxTestInputTypeOverwrite('messages_timeout', $data['timeout']);
			$this->zbxTestAssertElementNotPresentXpath("//z-select[@id='messages_sounds.repeat'][@disabled]");
			$this->zbxTestAssertElementNotPresentXpath("//input[@id='messages_triggers.recovery'][@disabled]");
			$this->zbxTestAssertElementNotPresentXpath("//z-select[@id='messages_sounds.recovery'][@disabled]");
			$this->zbxTestAssertElementNotPresentXpath("//button[@name='start'][@disabled]");
			$this->zbxTestAssertElementNotPresentXpath("//button[@name='stop'][@disabled]");
			$this->zbxTestAssertElementNotPresentXpath("//input[@id='messages_show_suppressed'][@disabled]");
		}
		else {
			$this->zbxTestCheckboxSelect('messages_enabled', false);
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_timeout'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//z-select[@id='messages_sounds.repeat']/input[@type='hidden']");
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_triggers.recovery'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//z-select[@id='messages_sounds.recovery']/input[@type='hidden']");
			$this->zbxTestAssertElementPresentXpath("//button[@name='start'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//button[@name='stop'][@disabled]");
			$this->zbxTestAssertElementPresentXpath("//input[@id='messages_show_suppressed'][@disabled]");
		}

		if (array_key_exists('suppressed', $data)) {
			$this->zbxTestCheckboxSelect('messages_show_suppressed', $data['suppressed']);
		}

		$this->query('button:Update')->waitUntilClickable()->one()->click();

		switch ($data['expected']) {
			case TEST_GOOD:
				$this->assertMessage(TEST_GOOD, 'User updated');
				$this->zbxTestCheckHeader('Global view');
				break;
			case TEST_BAD:
				$this->assertInlineError($form, $data['error_msg']);
				break;
		}
	}

	public static function media() {
		return [
			[[
				'expected' => TEST_BAD,
				'send_to' => '',
				'error_msg' => ['Send to' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test',
				'When active' => ' ',
				'error_msg' => ['When active' => 'This field cannot be empty.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test@zabbix.com',
				'When active' => '0-0,00:00-00:00',
				'error_msg' => ['When active' => 'Invalid period.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test@zabbix.com',
				'When active' => '1-11,00:00-24:00',
				'error_msg' => ['When active' => 'Invalid period.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test@zabbix.com',
				'When active' => '1-7,00:00-25:00',
				'error_msg' => ['When active' => 'Invalid period.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test@zabbix.com',
				'When active' => '1-7,24:00-00:00',
				'error_msg' => ['When active' => 'Invalid period.']
			]],
			[[
				'expected' => TEST_BAD,
				'send_to' => 'test@zabbix.com',
				'When active' => 'test',
				'error_msg' => ['When active' => 'Invalid period.']
			]]
		];
	}

	/**
	 * @dataProvider media
	 */
	public function testFormUserProfile_Media($data) {
		$this->zbxTestLogin('zabbix.php?action=userprofile.notification.edit');
		$this->zbxTestCheckHeader('Notifications');
		$this->zbxTestClickButtonText('Add');
		$form = COverlayDialogElement::get('New media')->asForm();

		if (array_key_exists('type', $data)) {
			$this->zbxTestDropdownSelect('mediatypeid', $data['type']);
		}

		$this->query('id:sendto')->one()->fill($data['send_to']);

		if (array_key_exists('When active', $data)) {
			$form->fill(['When active' => $data['When active']]);
		}

		$this->zbxTestClickXpath('//div[@class="overlay-dialogue-footer"]//button[text()="Add"]');

		switch ($data['expected']) {
			case TEST_GOOD:
				$this->zbxTestWaitForPageToLoad();
				COverlayDialogElement::ensureNotPresent();
				$this->zbxTestClickXpathWait('//button[contains(@class,"js-submit")]');
				$this->assertMessage(TEST_GOOD, 'User updated');
				$this->zbxTestCheckHeader('Global view');
				$sql = "SELECT * FROM media WHERE sendto = '".$data['send_to']."'";
				$this->assertEquals(1, CDBHelper::getCount($sql));
				break;
			case TEST_BAD:
				$this->assertInlineError($form, $data['error_msg']);
				break;
		}
	}

	/**
	 * Verify that checkbox state is preserved after failed update.
	 */
	public function testFormUserProfile_triggerSeverity() {
		$trigger_severity = [
			'Recovery' => false,
			'Not classified' => false,
			'Information' => false,
			'Warning' => false,
			'Average' => false,
			'High' => false,
			'Disaster' => false
		];

		$this->page->login()->open('zabbix.php?action=userprofile.notification.edit')->waitUntilReady();
		$form = $this->query('id:userprofile-notification-form')->asForm()->one();
		$form->selectTab('Frontend notifications');
		$form->fill(['Frontend notifications' => true, 'Message timeout' => '86401']);
		$form->fill($trigger_severity);
		$this->page->removeFocus();
		$this->assertInlineError($form, ['Message timeout' => 'Value must be between 30s and 86400s (1d).']);
		$form->submit();
		$form->checkValue($trigger_severity);
	}

	public static function redirectURL() {
		return [
			// #0 No redirect URL, no enforce.
			[
				[
					'username' => 'no_redirect_no_url',
					'password' => 'test5678',
					'URL_on_login' => 'zabbix.php?action=dashboard.view',
					'URL_field_enabled' => true
				]
			],
			// #1 No redirect URL, enforce.
			[
				[
					'username' => 'redirect_no_url',
					'password' => 'test5678',
					'URL_on_login' => 'zabbix.php?action=dashboard.view'
				]
			],
			// #2 Redirect URL, enforce.
			[
				[
					'username' => 'redirect_with_url',
					'password' => 'test5678',
					'URL_on_login' => 'zabbix.php?action=report.status',
					'default_hint' => true
				]
			],
			// #3 Redirect URL, no enforce.
			[
				[
					'username' => 'no_redirect_with_url',
					'password' => 'test5678',
					'URL_on_login' => 'zabbix.php?action=report.status',
					'URL_field_enabled' => true,
					'default_hint' => true,
					'new_URL' => 'zabbix.php?action=host.list'
				]
			]
		];
	}

	/**
	 * @dataProvider redirectURL
	 */
	public function testFormUserProfile_RedirectURL($data) {
		$this->page->userLogin($data['username'], $data['password']);
		$this->assertStringContainsString($data['URL_on_login'], $this->page->getCurrentUrl());

		$this->page->open('zabbix.php?action=userprofile.edit')->waitUntilReady();
		$form = $this->query('name:userprofile_form')->asForm()->waitUntilVisible()->one();

		// Check if URL field is in correct state.
		$this->assertEquals(CTestArrayHelper::get($data, 'URL_field_enabled', false),
				$form->getField('URL (after login)')->isEnabled()
		);

		// Check if Default URL appears as a hint under URL field.
		$default = $form->query('class:form-fields-hint')->one(false);
		if (array_key_exists('default_hint', $data)) {
			$this->assertEquals('Default: '.$data['URL_on_login'], $default->getText());
		}
		else {
			$this->assertFalse($default->isValid());
		}

		// Set a new redirect URL and assert that it takes precedence over user role URL.
		if (array_key_exists('new_URL', $data)) {
			$form->getField('URL (after login)')->fill($data['new_URL']);
			$form->submit();
			$this->assertMessage(TEST_GOOD, 'User updated');
			$this->page->logout();
			$this->page->userLogin($data['username'], $data['password']);
			$this->assertStringContainsString($data['new_URL'], $this->page->getCurrentUrl());
		}
	}
}
