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
 * @backup hosts
 *
 * @onBefore prepareWizardTemplate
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

	const WIZARD_TEMPLATE = 'HOST WIZARD';
	const WIZARD_TEMPLATE_SECTIONS = 'SECTIONS';
	const README_TEST = 'Readme test for Host Wizard';
	const MACRO_NOT_USED = '{$NOT_USED}';
	const MACRO_TEXTBOX = '{$TEXTBOX}';
	const MACRO_TEXTBOX_REQUIRED = '{$TEXTBOX_REQUIRED_1}';
	const MACRO_TEXTBOX_REQUIRED_SECRET = '{$TEXTBOX_REQUIRED_SECRET}';
	const MACRO_TEXTBOX_VAULT = '{$TEXTBOX_VAULT}';
	const MACRO_LIST = '{$LIST}';
	const MACRO_LIST_REQUIRED = '{$LIST_REQUIRED}';
	const MACRO_CHECKBOX = '{$CHECKBOX}';
	const MACRO_REGEX = '{$REGEX}';
	const MACRO_REGEX_SECRET = '{$REGEX_SECRET}';
	const SECTION_1 = 'First section';
	const SECTION_2 = 'Second section';

	public function prepareWizardTemplate() {
		CDataHelper::call('template.create', [
			[
				'host' => self::WIZARD_TEMPLATE,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				],
				'macros' => [
					[
						'macro' => self::MACRO_NOT_USED,
						'value' => '',
						'config' => [
							'type' => 0 // Not used in Host Wizard.
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX,
						'value' => '',
						'config' => [
							'type' => 1, // Textbox.
							'label' => 'Textbox',
							'description' => 'Textbox macro'
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX_REQUIRED,
						'value' => '',
						'config' => [
							'type' => 1, // Textbox.
							'priority' => 2,
							'label' => 'test',
							'description' => 'Textbox macro required',
							'required' => 1
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX_REQUIRED_SECRET,
						'value' => '',
						'type' => ZBX_MACRO_TYPE_SECRET,
						'config' => [
							'type' => 1, // Textbox.
							'priority' => 3,
							'label' => 'test',
							'description' => 'Textbox secret macro required',
							'required' => 1
						]
					],
					[
						'macro' => self::MACRO_LIST,
						'value' => '',
						'config' => [
							'type' => 2, // List.
							'label' => 'List',
							'description' => 'List macro',
							'options' => [
								[
									'value' => 'Option #1',
									'text' => 'First option'
								],
								[
									'value' => 'Option #2',
									'text' => 'Second option'
								]
							]
						]
					],
					[
						'macro' => self::MACRO_LIST_REQUIRED,
						'value' => 'List',
						'config' => [
							'type' => 2, // List.
							'label' => 'List required',
							'description' => 'List macro required',
							'options' => [
								[
									'value' => 'Option #1',
									'text' => 'First option - required'
								],
								[
									'value' => 'Option #2',
									'text' => 'Second option - required'
								]
							]
						]
					],
					[
						'macro' => self::MACRO_CHECKBOX,
						'value' => '',
						'config' => [
							'type' => 3, // Checkbox.
							'priority' => 3,
							'label' => 'test',
							'description' => 'Checkbox macro required 2',
							'options' => [
								[
									'checked' => 'value1',
									'unchecked' => 'value2'
								]
							]
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX_VAULT,
						'type' => ZBX_MACRO_TYPE_VAULT,
						'value' => 'test:test',
						'config' => [
							'type' => 1, // Textbox.
							'priority' => 4,
							'label' => 'test',
							'required' => 1,
							'description' => 'Vault required'
						]
					],
					[
						'macro' => self::MACRO_REGEX,
						'value' => '',
						'config' => [
							'type' => 1, // Textbox.
							'label' => 'test',
							'description' => 'Macro with ***REGEX***',
							'regex' => '^-?([0-9]+|(([0-9]+)\.([0-9]+)))$',
						]
					],
					[
						'macro' => self::MACRO_REGEX_SECRET,
						'value' => '',
						'type' => ZBX_MACRO_TYPE_SECRET,
						'config' => [
							'type' => 1, // Textbox.
							'label' => 'test',
							'description' => 'Secret macro with REGEX',
							'regex' => '^-?([0-9]+|(([0-9]+)\.([0-9]+)))$',
						]
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_SECTIONS,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				],
				'macros' => [
					[
						'macro' => self::MACRO_TEXTBOX,
						'value' => '',
						'config' => [
							'label' => 'Macro textbox',
							'description' => 'Macro textbox',
							'type' => 1, // Textbox.
							'section_name' => self::SECTION_1,
						]
					],
					[
						'macro' => self::MACRO_LIST,
						'value' => '',
						'config' => [
							'type' => 2, // List.
							'label' => 'List',
							'description' => 'List macro',
							'section_name' => self::SECTION_1,
							'options' => [
								[
									'value' => 'Option #1',
									'text' => 'First option'
								],
								[
									'value' => 'Option #2',
									'text' => 'Second option'
								]
							]
						]
					],
					[
						'macro' => self::MACRO_CHECKBOX,
						'value' => '',
						'config' => [
							'type' => 3, // Checkbox.
							'priority' => 3,
							'label' => 'test',
							'description' => 'Checkbox macro required 2',
							'section_name' => self::SECTION_2,
							'options' => [
								[
									'checked' => 'value1',
									'unchecked' => 'value2'
								]
							]
						]
					]
				]
			]
		]);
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
}
