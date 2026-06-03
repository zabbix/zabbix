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
		$data = [
			'xpath:.//div/section[1]/div/div/h1' => 'Welcome to the Host Wizard',
			'xpath:.//div/section[1]/div/div/p[1]' => 'The Host Wizard will help you set up your monitoring target'.
				' (device, application, service, etc.) in Zabbix.',
			'xpath:.//div/section[1]/div/div/p[2]' => 'You can always access Host Wizard from Data collection > Hosts.',
			'xpath:.//div/section[2]/div/div/label' => 'Do not show welcome screen'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$form = $dialog->asForm();

		// Check text in the form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Cancel', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		// Check checkbox
		$this->assertTrue($dialog->query('id:do_not_show_welcome')->one()->asCheckbox()->isChecked(false));
	}

//	public function testFormHostWizard_WelcomeNotShown() {
//		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
//		$this->query('button:Host Wizard')->one()->click();
//		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();
//		// Check checkbox.
//		$dialog->query('id:do_not_show_welcome')->asCheckbox()->one()->check();
//
//		// Click cancel, reopen the form, to check that screen is still present.
//		$dialog->close();
//		COverlayDialogElement::ensureNotPresent();
//		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();
//		$this->query('button:Host Wizard')->one()->click();
//		$this->assertEquals('Welcome to the Host Wizard', $dialog->query('xpath:.//div/section[1]/div/div/h1')
//				->one()->getText()
//		);
//		$dialog->close();
//
//		$this->query('button:Host Wizard')->one()->click();
//		$dialog->waitUntilReady();
//		$dialog->query('id:do_not_show_welcome')->asCheckbox()->one()->check();
//		$dialog->query('button:Next')->one()->click();
//		$dialog->close();
//		COverlayDialogElement::ensureNotPresent();
//		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();
//		$this->query('button:Host Wizard')->one()->click();
//		$this->assertEquals('Select a template', $dialog->query('xpath:.//div/section[1]/div/div/h1')
//				->one()->getText()
//		);
//
//		// Check text in the form.
//		foreach ($data as $selector => $label) {
//			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
//		}
//
//		// Check buttons.
//		foreach (['Cancel', 'Next'] as $button) {
//			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
//		}
//
//		// Check checkbox
//		$this->assertTrue($dialog->query('id:do_not_show_welcome')->one()->asCheckbox()->isChecked(false));
//	}
}
