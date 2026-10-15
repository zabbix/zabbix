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
//	const WIZARD_TEMPLATE_SECTIONS = 'SECTIONS';
	const WIZARD_TEMPLATE_AGENT = 'AGENT WIZARD';
	const WIZARD_TEMPLATE_SNMP = 'SNMP WIZARD';
	const WIZARD_TEMPLATE_JMX = 'JMX WIZARD';
	const WIZARD_TEMPLATE_IPMI = 'IPMI WIZARD';
	const WIZARD_TEMPLATE_EMPTY = 'EMPTY';
	const README_TEST = 'Readme test for Host Wizard';
	const MACRO_NOT_USED = '{$NOT_USED}';
	const MACRO_TEXTBOX = '{$TEXTBOX}';
	const MACRO_TEXTBOX_REQUIRED = '{$TEXTBOX_REQUIRED}';
	const MACRO_TEXTBOX_REQUIRED_SECRET = '{$TEXTBOX_REQUIRED_SECRET}';
	const MACRO_TEXTBOX_VAULT = '{$TEXTBOX_VAULT}';
	const MACRO_LIST = '{$LIST}';
	const MACRO_CHECKBOX = '{$CHECKBOX}';
	const MACRO_REGEX = '{$REGEX}';
	const MACRO_REGEX_SECRET = '{$REGEX_SECRET}';
	const SECTION_1 = 'First section';
	const SECTION_2 = 'Second section';
	const EXISTING_HOST = 'Existing host for Host Wizard';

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
							'priority' => 1,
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
							'label' => 'Textbox - required',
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
							'label' => 'Secret macro',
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
						'macro' => self::MACRO_CHECKBOX,
						'value' => '',
						'config' => [
							'type' => 3, // Checkbox.
							'priority' => 10,
							'label' => 'Checkbox',
							'description' => 'Checkbox macro',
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
							'label' => 'Vault macro',
							'required' => 1,
							'description' => 'Vault required'
						]
					],
					[
						'macro' => self::MACRO_REGEX,
						'value' => '',
						'config' => [
							'type' => 1, // Textbox.
							'label' => 'Regex',
							'description' => 'Macro with ***REGEX***',
							'regex' => '^-?([0-9]+|(([0-9]+)\.([0-9]+)))$'
						]
					],
					[
						'macro' => self::MACRO_REGEX_SECRET,
						'value' => '',
						'type' => ZBX_MACRO_TYPE_SECRET,
						'config' => [
							'type' => 1, // Textbox.
							'label' => 'Regex for secret macro',
							'description' => 'Secret macro with REGEX',
							'regex' => '^-?([0-9]+|(([0-9]+)\.([0-9]+)))$'
						]
					]
				]
			],
//			[
//				'host' => self::WIZARD_TEMPLATE_SECTIONS,
//				'wizard_ready' => 1,
//				'readme' => self::README_TEST,
//				'groups' => [
//					[
//							'groupid' => 1
//					]
//				],
//				'macros' => [
//					[
//						'macro' => self::MACRO_TEXTBOX,
//						'value' => '',
//						'config' => [
//							'label' => 'Macro textbox',
//							'description' => 'Macro textbox',
//							'type' => 1, // Textbox.
//							'section_name' => self::SECTION_1
//						]
//					],
//					[
//						'macro' => self::MACRO_LIST,
//						'value' => '',
//						'config' => [
//							'type' => 2, // List.
//							'label' => 'List',
//							'description' => 'List macro',
//							'section_name' => self::SECTION_1,
//							'options' => [
//								[
//									'value' => 'Option #1',
//									'text' => 'First option'
//								],
//								[
//									'value' => 'Option #2',
//									'text' => 'Second option'
//								]
//							]
//						]
//					],
//					[
//						'macro' => self::MACRO_CHECKBOX,
//						'value' => '',
//						'config' => [
//							'type' => 3, // Checkbox.
//							'priority' => 3,
//							'label' => 'test',
//							'description' => 'Checkbox macro required 2',
//							'section_name' => self::SECTION_2,
//							'options' => [
//								[
//									'checked' => 'value1',
//									'unchecked' => 'value2'
//								]
//							]
//						]
//					]
//				]
//			],
			[
				'host' => self::WIZARD_TEMPLATE_AGENT,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_SNMP,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_JMX,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_IPMI,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_EMPTY,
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
							'type' => 1, // Textbox.
							'label' => 'Textbox',
							'description' => 'Textbox macro'
						]
					]
				]
			]
		]);
		$templateid = CDataHelper::getIds('host');

		CDataHelper::call('host.create', [
			[
				'host' => self::EXISTING_HOST,
				'groups' => [
					[
						'groupid' => 4 // Zabbix servers.
					]
				]
			]
		]);

		CDataHelper::call('item.create', [
			[
				'hostid' => $templateid[self::WIZARD_TEMPLATE_AGENT],
				'name' => 'agent',
				'key_' => 'agent.ping',
				'type' => ITEM_TYPE_ZABBIX,
				'value_type' => 1,
				'delay' => '5s'
			],
			[
				'hostid' => $templateid[self::WIZARD_TEMPLATE_SNMP],
				'name' => 'snmp',
				'key_' => 'snmp',
				'snmp_oid' => 'test',
				'type' => ITEM_TYPE_SNMP,
				'value_type' => 1,
				'delay' => '5s'
			],
			[
				'hostid' => $templateid[self::WIZARD_TEMPLATE_JMX],
				'name' => 'jmx',
				'key_' => 'jmx',
				'type' => ITEM_TYPE_JMX,
				'value_type' => 1,
				'delay' => '5s'
			],
			[
				'hostid' => $templateid[self::WIZARD_TEMPLATE_IPMI],
				'name' => 'ipmi',
				'key_' => 'ipmi',
				'ipmi_sensor' => 'test',
				'type' => ITEM_TYPE_IPMI,
				'value_type' => 1,
				'delay' => '5s'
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

		// Check text in the form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Cancel', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());

		// Check checkbox.
		$this->assertTrue($dialog->query('id:do_not_show_welcome')->one()->asCheckbox()->isChecked(false));
	}

	public function testFormHostWizard_TemplateLayout() {
		$data = [
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Select a template',
			'xpath:.//div[@class="progress-step"]' => 'Create or select a host',
			'xpath:.//div[@class="progress-step progress-step-disabled"]' => 'A few more steps',
			'xpath:.//div/section[1]/div/div/h1' => 'Select a template',
			'xpath:.//div/section[1]/div/div/p[1]' => 'A template is a set of predefined configurations (metrics to be'.
				' collected, conditions for generating alerts, etc.) designed for your monitoring target.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		//Open template selection page in Host Wizard.
		$dialog = $this->selectWizardStep('template');

		// Check main text.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check search field.
		$attribute = [
			'maxlength' => 255,
			'placeholder' => "Apache, AWS, MySQL, etc."
		];

		foreach ($attribute as $name => $value) {
			$this->assertEquals($value, $dialog->query('xpath:.//input[@id="template_search_query"]')
					->one()->getAttribute($name)
			);
		}

		// Check radio buttons.
		$radio = [
			'id:data_collection' => ['All', 'Agent-based', 'Agentless'],
			'id:agent_mode' => ['All', 'Active', 'Passive']
		];

		foreach ($radio as $xpath => $values) {
			$radio_button = $dialog->query($xpath)->one()->asSegmentedRadio();
			$this->assertEquals($values, $radio_button->getLabels()->asText());
			$this->assertEquals($values[0], $radio_button->getText());
		}

		// Check hintboxes.
		$hintbox = [
			'xpath:.//div/section[1]/div/div[3]/div[1]/label/button' => '<b>Agent-based</b> - Data is collected by'.
				' Zabbix agent, a lightweight software `component installed on your monitoring target.<br><b>Agentless</b>'.
				' - Data is collected by Zabbix server or proxy using standard protocols (e.g., SNMP, ICMP) or remote'.
				' access methods (e.g., SSH).',
			'xpath:.//div/section[1]/div/div[3]/div[2]/label/button' => '<b>Active</b> - Zabbix agent initiates'.
				' connections to Zabbix server or proxy to send data. Recommended for monitoring targets behind a'.
				' firewall.<br><b>Passive</b> - Zabbix server or proxy initiates connections to Zabbix agent to'.
				' request data. Recommended for networks without a firewall or with open firewall ports.'
		];

		foreach ($hintbox as $xpath => $text) {
			$hintbox_element = $dialog->query($xpath)->one();
			$this->assertEquals($text, $hintbox_element->getAttribute('data-hintbox-html'));
			$this->assertTrue($hintbox_element->isClickable());
		}

		// Check buttons.
		$this->assertFalse($dialog->query('button:Next')->one()->isClickable());
		$this->assertTrue($dialog->query('button:Cancel')->one()->isClickable());

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function testFormHostWizard_HostLayout() {
		$data = [
			'xpath:.//div[@class="progress-step progress-step-complete"]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Create or select a host',
			'xpath:.//div[@class="progress-step progress-step-disabled"]' => 'A few more steps',
			'xpath:.//div/section[1]/div/div/h1' => 'Create or select a host',
			'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE.') must be'.
				' linked to a host - an entity in Zabbix that represents your monitoring target.',
			'xpath:.//div/section[1]/div/div/p[2]' => 'Hosts are organized into host groups for easier management'.
				' and access control.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		//Open template selection page in Host Wizard.
		$dialog = $this->selectWizardStep('host');

		// Check main text.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check host and host group fields.
		$inputs = [
			'xpath:.//div[@id="host"]/input' => [
				'maxlength' => 128,
				'aria-required' => 'false',
				'placeholder' => 'type here to search'
			],
			'xpath:.//div[@id="groups_"]/input' => [
				'maxlength' => 255,
				'aria-required' => 'false',
				'placeholder' => 'type here to search'
			]
		];

		foreach ($inputs as $field => $attributes) {
			foreach ($attributes as $attribute => $value) {
				$this->assertEquals($value, $dialog->query($field)->one()->getAttribute($attribute));
			}
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function getHostGroupLayoutData() {
		return [
			// #0 New host.
			[
				[
					'host' => 'TEST',
					'progress' => "Create or select a host:\nTEST (new)",
					'groups_required' => true
				]
			],
			// #1 Existing host.
			[
				[
					'host' => self::EXISTING_HOST,
					'progress' => "Create or select a host:\n".self::EXISTING_HOST,
					'groups_required' => false,
					'groups_description' => 'Specifying new or existing host groups will add the host to these groups'.
						' without removing it from any current groups.'
				]
			]
		];
	}

	/**
	 * @dataProvider getHostGroupLayoutData
	 */
	public function testFormHostWizard_HostGroupLayout($data) {
		$page_data = [
			'xpath:.//div[@class="progress-step progress-step-complete"]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			'xpath:.//div[@class="progress-step progress-step-current"]' => $data['progress'],
			'xpath:.//div[@class="progress-step progress-step-disabled"]' => 'A few more steps',
			'xpath:.//div/section[1]/div/div/h1' => 'Create or select a host',
			'xpath:(.//div/section[2]//label)[1]' => 'Host name',
			'xpath:(.//div/section[2]//label)[2]' => 'Host groups',
			'xpath:(.//div/section[2]//div[@class="form-fields-hint"])[1]' => 'Start typing or click Select to choose'.
				' an existing host, or enter a new host name.',
			'xpath:(.//div/section[2]//div[@class="form-fields-hint"])[2]' => 'Start typing or click Select to choose'.
				' existing host groups, or enter a new host group name.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Open host creation step in Host Wizard and fill only the host name.
		$dialog = $this->selectWizardStep('host_group', self::WIZARD_TEMPLATE, $data['host']);

		// Check main text.
		foreach ($page_data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Host name is always mandatory, host groups - only for a new host.
		$this->assertStringContainsString('form-label-asterisk',
				$dialog->query('xpath:(.//div/section[2]//label)[1]')->one()->getAttribute('class')
		);
		$this->assertEquals($data['groups_required'], str_contains(
				$dialog->query('xpath:(.//div/section[2]//label)[2]')->one()->getAttribute('class'),
				'form-label-asterisk'
		));

		// Host groups description is displayed only for an existing host.
		$description = $dialog->query('class:js-groups-description')->one();

		if (array_key_exists('groups_description', $data)) {
			$this->assertTrue($description->isDisplayed());
			$this->assertEquals($data['groups_description'], $description->getText());
		}
		else {
			$this->assertFalse($description->isDisplayed());
		}

		// Check host groups field.
		$attributes = [
			'maxlength' => 255,
			'placeholder' => 'type here to search'
		];

		foreach ($attributes as $attribute => $value) {
			$this->assertEquals($value, $dialog->query('xpath:.//div[@id="groups_"]/input')->one()
					->getAttribute($attribute)
			);
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function getHostInterfaceLayoutData() {
		return [
			// #0 SNMPv2.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_SNMP,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: SNMP must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address, port, and'.
							' authentication details of your SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_community"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_max_repetitions"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-repetition-count"]/label/button' => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'xpath:.//input[@id="interfaces_0_details_retries"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-retries"]/label/button' => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="interfaces[0][details][version]"]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv2'
						]
					]
				]
			],
			// #1 SNMPv1.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'snmp_switch' => 'SNMPv1',
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_SNMP,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: SNMP must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address, port, and'.
							' authentication details of your SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_community"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_max_repetitions"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-repetition-count"]/label/button' => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'xpath:.//input[@id="interfaces_0_details_retries"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-retries"]/label/button' => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="interfaces[0][details][version]"]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv1'
						]
					]
				]
			],
			// #2 SNMPv3 - noAuthNoPriv.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'snmp_switch' => 'SNMPv3',
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_SNMP,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: SNMP must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address, port, and'.
							' authentication details of your SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_community"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_max_repetitions"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-repetition-count"]/label/button' => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'xpath:.//input[@id="interfaces_0_details_retries"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-retries"]/label/button' => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'xpath:.//input[@id="interfaces_0_details_contextname"]' => [
							'maxlength' => 255
						],
						'xpath:.//input[@id="interfaces_0_details_securityname"]' => [
							'maxlength' => 64
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="interfaces[0][details][version]"]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'xpath:.//z-select[@name="interfaces[0][details][securitylevel]"]' => [
							'options' => ['noAuthNoPriv', 'authNoPriv', 'authPriv'],
							'value' => 'noAuthNoPriv'
						]
					]
				]
			],
			// #3 SNMPv3 - authNoPriv.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authNoPriv',
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_SNMP,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: SNMP must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address, port, and'.
							' authentication details of your SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_community"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_max_repetitions"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-repetition-count"]/label/button' => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'xpath:.//input[@id="interfaces_0_details_retries"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-retries"]/label/button' => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'xpath:.//input[@id="interfaces_0_details_contextname"]' => [
							'maxlength' => 255
						],
						'xpath:.//input[@id="interfaces_0_details_securityname"]' => [
							'maxlength' => 64
						],
						'xpath:.//input[@id="interfaces_0_details_authpassphrase"]' => [
							'maxlength' => 64
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="interfaces[0][details][version]"]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'xpath:.//z-select[@name="interfaces[0][details][securitylevel]"]' => [
							'options' => ['noAuthNoPriv', 'authNoPriv', 'authPriv'],
							'value' => 'authNoPriv'
						],
						'xpath:.//z-select[@name="interfaces[0][details][authprotocol]"]' => [
							'options' => ['MD5', 'SHA1', 'SHA224', 'SHA256', 'SHA384', 'SHA512'],
							'value' => 'MD5'
						]
					]
				]
			],
			// #4 SNMPv3 - authPriv.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_SNMP,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: SNMP must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address, port, and'.
							' authentication details of your SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_community"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_details_max_repetitions"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-repetition-count"]/label/button' => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'xpath:.//input[@id="interfaces_0_details_retries"]' => [
							'maxlength' => 255
						],
						'xpath:.//div[@class="form-field js-snmp-retries"]/label/button' => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'xpath:.//input[@id="interfaces_0_details_contextname"]' => [
							'maxlength' => 255
						],
						'xpath:.//input[@id="interfaces_0_details_securityname"]' => [
							'maxlength' => 64
						],
						'xpath:.//input[@id="interfaces_0_details_authpassphrase"]' => [
							'maxlength' => 64
						],
						'xpath:.//input[@id="interfaces_0_details_privpassphrase"]' => [
							'maxlength' => 64
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="interfaces[0][details][version]"]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'xpath:.//z-select[@name="interfaces[0][details][securitylevel]"]' => [
							'options' => ['noAuthNoPriv', 'authNoPriv', 'authPriv'],
							'value' => 'authPriv'
						],
						'xpath:.//z-select[@name="interfaces[0][details][authprotocol]"]' => [
							'options' => ['MD5', 'SHA1', 'SHA224', 'SHA256', 'SHA384', 'SHA512'],
							'value' => 'MD5'
						],
						'xpath:.//z-select[@name="interfaces[0][details][privprotocol]"]' => [
							'options' => ['DES', 'AES128', 'AES192', 'AES256', 'AES192C', 'AES256C'],
							'value' => 'DES'
						]
					]
				]
			],
			// #5 IPMI.
			[
				[
					'template' => self::WIZARD_TEMPLATE_IPMI,
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_IPMI,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_IPMI.')'.
							' requires the Intelligent Platform Management Interface (IPMI) to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: IPMI must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address and port of'.
							' your IPMI-enabled monitoring target.',
						'xpath:.//div[@class="form-description markdown"]/h4' => 'Enable IPMI checks on Zabbix server',
						'xpath:.//div[@class="form-description markdown"]/p[1]' => 'In the Zabbix server configuration'.
							' file (zabbix_server.conf), set the StartIPMIPollers parameter to a non-zero value.',
						'xpath:.//div[@class="form-description markdown"]/p[2]' => 'For more details, see IPMI checks'
					],
					'links' => [
						'IPMI checks' => 'https://www.zabbix.com/documentation/8.0/en/manual/config/items/itemtypes/ipmi'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="ipmi_username"]' => [
							'maxlength' => 16
						],
						'xpath:.//input[@id="ipmi_password"]' => [
							'maxlength' => 20
						]
					],
					'dropdowns' => [
						'xpath:.//z-select[@name="ipmi_authtype"]' => [
							'options' => ['Default', 'None', 'MD2', 'MD5', 'Straight', 'OEM', 'RMCP+'],
							'value' => 'Default'
						],
						'xpath:.//z-select[@name="ipmi_privilege"]' => [
							'options' => ['Callback', 'User', 'Operator', 'Admin', 'OEM'],
							'value' => 'User'
						]
					]
				]
			],
			// #6 JMX.
			[
				[
					'template' => self::WIZARD_TEMPLATE_JMX,
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_JMX,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_JMX.')'.
							' requires the Java Management Extensions (JMX) interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: JMX must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address and port of'.
							' your JMX-enabled monitoring target.',
						'xpath:.//div[@class="form-description markdown"]/h4' => 'Enable remote JMX monitoring',
						'xpath:.//div[@class="form-description markdown"]/p[1]' => '1. Install Java Gateway on the same'.
							' machine running Zabbix server by following the instructions in Zabbix documentation',
						'xpath:.//div[@class="form-description markdown"]/p[2]' => '2. Configure your Java application'.
							' to support remote JMX monitoring. For example:',
						'xpath:.//div[@class="form-description markdown"]/pre' => "JAVA_OPTS=\"-Dcom.sun.management.jmxremote".
							" \\\n-Dcom.sun.management.jmxremote.local.only=false".
							" \\\n-Dcom.sun.management.jmxremote.port=<JMX port>".
							" \\\n-Dcom.sun.management.jmxremote.rmi.port=<JMX port>".
							" \\\n-Dcom.sun.management.jmxremote.authenticate=false".
							" \\\n-Dcom.sun.management.jmxremote.ssl=false".
							" \\\n-Djava.rmi.server.hostname=<JMX address>\"",
						'xpath:.//div[@class="form-description markdown"]/p[3]' => 'For more details, see JMX monitoring'
					],
					'links' => [
						'Zabbix documentation' => 'https://www.zabbix.com/documentation/8.0/en/manual/config/items/itemtypes/jmx_monitoring',
						'JMX monitoring' => 'https://www.zabbix.com/documentation/8.0/en/manual/concepts/java'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						]
					]
				]
			],
			// #7 Agent.
			[
				[
					'template' => self::WIZARD_TEMPLATE_AGENT,
					'install_agent' => true,
					'page_data' => [
						'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n"
							.self::WIZARD_TEMPLATE_AGENT,
						'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
						'xpath:.//div[@class="progress-step progress-step-complete"][3]' => 'Install Zabbix agent',
						'xpath:.//div[@class="progress-step progress-step-current"]' => 'Add host interface',
						'xpath:.//div[@class="progress-step"]' => 'Configure host',
						'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_AGENT.')'.
							' requires the Agent interface to be added to the host (TEST).',
						'xpath:.//div/section[1]/div/div/p[2]' => 'Note: Agent must be configured and enabled on your'.
							' monitoring target.',
						'xpath:.//div[@class="form-fields-hint column-full"]' => 'Enter the IP/DNS address and port of'.
							' the Zabbix agent installed on your monitoring target.'
					],
					'inputs' => [
						'xpath:.//input[@id="interfaces_0_address"]' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'xpath:.//input[@id="interfaces_0_port"]' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						]
					]
				]
			]
		];
	}

	/**
	 * @dataProvider getHostInterfaceLayoutData
	 */
	public function testFormHostWizard_HostInterfaceLayout($data) {
		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		//Open template selection page in Host Wizard.
		$dialog = $this->selectWizardStep('interface', $data['template'], 'TEST', 'TEST',
				array_key_exists('install_agent', $data)
		);

		if (array_key_exists('snmp_switch', $data)) {
			$dialog->query('xpath:.//z-select[@name="interfaces[0][details][version]"]')->one()
				->asDropdown()->select($data['snmp_switch']
			);

			// Switch the security level.
			if (array_key_exists('security_switch', $data)) {
				$security_level = $dialog->query('xpath:.//z-select[@name="interfaces[0][details][securitylevel]"]')
						->one()->asDropdown();
				$security_level->select($data['security_switch']);
				$protocol = $dialog->query('xpath:.//z-select[@name="interfaces[0][details][authprotocol]"]')
						->one()->asDropdown();
				$this->assertEquals(['MD5', 'SHA1', 'SHA224', 'SHA256', 'SHA384', 'SHA512'],
						$protocol->getOptions()->asText());
				$this->assertEquals('MD5', $protocol->getText());
			}
		}

		// Check main text.
		foreach ($data['page_data'] as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check link to documentation.
		if (array_key_exists('links', $data)) {
			foreach ($data['links'] as $name => $url) {
				$this->assertEquals($url, $dialog->query('link:'.$name)->one()->getAttribute('href'));
			}
		}

		// Check host and host group fields.
		foreach ($data['inputs'] as $field => $attributes) {
			foreach ($attributes as $attribute => $value) {
				$this->assertEquals($value, $dialog->query($field)->one()->getAttribute($attribute));
			}
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		// Check dropdowns.
		if (array_key_exists('dropdowns', $data)) {
			foreach ($data['dropdowns'] as $xpath => $value) {
				$dropdown = $dialog->query($xpath)->one()->asDropdown();
				$this->assertEquals($value['options'], $dropdown->getOptions()->asText());
				$this->assertEquals($value['value'], $dropdown->getText());
			}
		}

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}


	public function testFormHostWizard_CancelLayout() {
		$data = [
			'xpath:.//div/section[1]/div/div/h1' => 'Cancel Host Wizard?',
			'xpath:.//div/section[1]/div/div/p[1]' => 'Your progress will be discarded and you will exit the'.
				' Host Wizard. Are you sure you want to cancel?'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Open Host Wizard step after template is selected, and click cancel to see cancelation screen.
		$dialog = $this->selectWizardStep('host');
		$dialog->getFooter()->query('button:Cancel')->one()->waitUntilClickable()->click();

		// Check text in the form.
		$dialog_cancel = COverlayDialogElement::find()->waitUntilReady()->one();
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog_cancel->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Yes', 'No'] as $button) {
			$this->assertTrue($dialog_cancel->query('button', $button)->one()->isClickable());
		}

		// Check close button.
		$this->assertTrue($dialog_cancel->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function testFormHostWizard_ConfigureHostLayout() {
		$data = [
			'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configure host(1/2)',
			'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE.')'.
				' requires additional configuration.',
			'xpath:.//div[@class="js-readme"]' => self::README_TEST
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$this->selectWizardStep('configure');
		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();

		// Check the text in configure form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check the buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function testFormHostWizard_ConfigureMacrosLayout() {
		$data = [
			'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configure host(2/2)',
			'xpath:.//div/section[1]/div/div/p[1]' => 'To complete the setup, configure the following variables (host macros).'
		];

		// Macros data for the test template.
		$macros = [
			[
				'index' => 0,
				'macro' => self::MACRO_TEXTBOX,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Textbox',
				'description' => 'Textbox macro',
				'required' => null,
				'type' => 'text'
			],
			[
				'index' => 1,
				'macro' => self::MACRO_TEXTBOX_REQUIRED,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Textbox - required',
				'description' => 'Textbox macro required',
				'required' => 'form-label-asterisk',
				'type' => 'text'
			],
			[
				'index' => 2,
				'macro' => self::MACRO_TEXTBOX_REQUIRED_SECRET,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_SECRET,
				'label' => 'Secret macro',
				'description' => 'Textbox secret macro required',
				'required' => 'form-label-asterisk',
				'type' => 'secret'
			],
			[
				'index' => 3,
				'macro' => self::MACRO_TEXTBOX_VAULT,
				'macro_type' => ZBX_MACRO_TYPE_VAULT,
				'value' => 'test:test',
				'label' => 'Vault macro',
				'required' => 'form-label-asterisk',
				'description' => 'Vault required',
				'type' => 'text'
			],
			[
				'index' => 4,
				'macro' => self::MACRO_CHECKBOX,
				'value' => 'value1',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Checkbox',
				'description' => 'Checkbox macro',
				'required' => false,
				'type' => 'checkbox'
			],
			[
				'index' => 5,
				'macro' => self::MACRO_LIST,
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'value_0' => 'Option #1',
				'value_1' => 'Option #2',
				'title_0' => 'First option',
				'title_1' => 'Second option',
				'label' => 'List',
				'required' => null,
				'description' => 'List macro',
				'type' => 'list'
			],
			[
				'index' => 6,
				'macro' => self::MACRO_REGEX,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Regex',
				'required' => null,
				'description' => 'Macro with REGEX',
				'type' => 'text'
			],
			[
				'index' => 7,
				'macro' => self::MACRO_REGEX_SECRET,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_SECRET,
				'label' => 'Regex for secret macro',
				'description' => 'Secret macro with REGEX',
				'type' => 'secret',
				'required' => null
			]
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Open Host Wizard step with macros and get the element.
		$dialog = $this->selectWizardStep('macros');
		$form = $dialog->asForm();

		// Check text in the form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		$text_area_attributes = [
			'placeholder' => 'value',
			'maxlength' => 2048,
			'spellcheck' => 'false'
		];

		// Check created macros and related layout.
		foreach ($macros as $parameters) {
			// Check labels, macro names, description.
			$label_index = 1 + 2*$parameters['index'];
			$this->assertEquals($parameters['label'],
					$form->query('xpath:.//div/section[2]/div/div/div['.$label_index.']/label')->one()->getText()
			);
			// Check the presence of required parameter.
			$this->assertEquals($parameters['required'],
					$form->query('xpath:.//div/section[2]/div/div/div['.$label_index.']/label')->one()
					->getAttribute('class')
			);

			$this->assertEquals('Macro: '.$parameters['macro'],
					$form->query('xpath:.//div/section[2]/div/div/div['.($label_index+1).']/div[1]')->one()->getText()
			);
			$this->assertEquals($parameters['description'],
					$form->query('xpath:.//div/section[2]/div/div/div['.($label_index+1).']/div[2]')->one()->getText()
			);

			// Check values and titles for list macro and other macros.
			if ($parameters['type'] === 'list') {
				foreach ([0, 1] as $i) {
					$this->assertEquals($parameters['value_'.$i],
							$form->query('id:macros_'.$parameters['index'].'_value_'.$i)->one()->getValue()
					);
					$this->assertEquals($parameters['title_'.$i],
							$form->query('xpath:.//ul[@id="macros__value"]/li['.($i+1).']')->one()->getText()
					);
				}
			}
			else {
				$this->assertEquals($parameters['value'], $form->query('id:macros_'.$parameters['index'].'_value')
						->one()->getValue()
				);
			}

			// Check attributes for text macros.
			if ($parameters['type'] === 'text') {
				foreach($text_area_attributes as $attribute => $value) {
					$this->assertEquals($value, $form->query('id:macros_'.$parameters['index'].'_value')
							->one()->getAttribute($attribute)
					);
				}
			}
		}
	}

	public function getMacroValidationData() {
		return [
			// #0 Empty required macros.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[3]/span' => 'This field cannot be empty.',
						'xpath:.//div/section[2]/div/div/div[5]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #1 Empty textbox required macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 2, // Required secret macro.
							'value' => 'Secret macro value'
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[3]/span' => 'This field cannot be empty.'
					]
				]
			],
			// TODO: Uncomment when ZBX-27996 is merged. Update numbering and check that case is working.
			// # Inline validation triggered twice (reproducible with additional clicks on required fields).
//			[
//				[
//					'expected' => TEST_BAD,
//					'click' => true,
//					'macros' => [
//						[
//							'index' => 1, // Required textbox macro.
//							'value' => ''
//						],
//						[
//							'index' => 2, // Required secret macro.
//							'value' => ''
//						],
//						[
//							'index' => 0, // Text macro.
//							'value' => 'test'
//						],
//						[
//							'index' => 1, // Required textbox macro.
//							'value' => ''
//						]
//					],
//					'inline_errors' => [
//						'xpath:.//div/section[2]/div/div/div[3]/span' => 'This field cannot be empty.',
//						'xpath:.//div/section[2]/div/div/div[5]/span' => 'This field cannot be empty.'
//					]
//				]
//			],
			// #2 Empty secret required macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => 'Required macro value'
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[5]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #3 Empty vault required macro.
			[
				[
					'expected' => TEST_BAD,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => 'Required value'
						],
						[
							'index' => 2, // Required secret macro.
							'value' => 'Required secret value'
						],
						[
							'index' => 3, // Required vault macro.
							'value' => ''
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[7]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #4 Value not matching regex - text macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => 'Required value'
						],
						[
							'index' => 2, // Required secret macro.
							'value' => 'Required secret value'
						],
						[
							'index' => 6, // Macro with regex.
							'value' => '123123123123Not matching regex'
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[13]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #5 Value not matching regex - secret macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => 'Required value'
						],
						[
							'index' => 2, // Required secret macro.
							'value' => 'Required secret value'
						],
						[
							'index' => 7, // Secret macro with regex.
							'value' => 'Not matching regex'
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[15]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #6 Several inline errors before submitting the form.
			[
				[
					'expected' => TEST_BAD,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => ''
						],
						[
							'index' => 2, // Required secret macro.
							'value' => ''
						],
						[
							'index' => 3, // Required vault.
							'value' => ''
						],
						[
							'index' => 6, // Macro with regex.
							'value' => '123123123123Not matching regex'
						],
						[
							'index' => 7, // Secret macro with regex.
							'value' => '123123123123Not matching regex'
						],
						[
							'index' => 0, // Text macro.
							'value' => 'test'
						]
					],
					'inline_errors' => [
						'xpath:.//div/section[2]/div/div/div[3]/span' => 'This field cannot be empty.',
						'xpath:.//div/section[2]/div/div/div[5]/span' => 'This field cannot be empty.',
						'xpath:.//div/section[2]/div/div/div[7]/span' => 'This field cannot be empty.',
						'xpath:.//div/section[2]/div/div/div[13]/span' => 'This value does not match pattern.',
						'xpath:.//div/section[2]/div/div/div[15]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #7 Only mandatory macros filled.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => 'Required value'
						],
						[
							'index' => 2, // Required secret macro.
							'value' => 'Required secret value'
						],
						[
							'index' => 3, // Required vault macro.
							'value' => 'test:vault'
						]
					]
				]
			],
			// #8 All values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'macros' => [
						[
							'index' => 1, // Required textbox macro.
							'value' => '<img src=x onerror=alert(1)>'
						],
						[
							'index' => 2, // Required secret macro.
							'value' => '<img src=x onerror=alert(1)>'
						],
						[
							'index' => 3, // Required vault macro.
							'value' => 'test:vault'
						]
					]
				]
			]
			// The inline validation of the vault macros should be fixed in DEV-4309.
			// TODO: uncomment the test case, check that it is working, when DEV-4309 if merged.
			// #9 Invalid vault macro value.
//			[
//				[
//					'expected' => TEST_BAD,
//					'submit_form' => true,
//					'macros' => [
//						[
//							'index' => 3, // Required vault macro.
//							'value' => 'test'
//						]
//					],
//					'inline_errors' => [
//						'xpath:.//div/section[2]/div/div/div[7]/span' => 'Value: Incorrect syntax near "test".'
//					]
//				]
//			]
		];
	}

	/**
	 * @dataProvider getMacroValidationData
	 */
	public function testFormHostWizard_MacroInlineValidation($data) {
		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Open Host Wizard step with macros.
		$dialog = $this->selectWizardStep('macros');
		$form = $dialog->asForm();

		// Fill the macro fields.
		if (array_key_exists('macros', $data)) {
			foreach ($data['macros'] as $macro) {
				if (array_key_exists('click', $data)) {
					$form->query('id:macros_'.$macro['index'].'_value')->one()->click();
				}
				$form->query('id:macros_'.$macro['index'].'_value')->one()->fill($macro['value']);
			}
		}

		if (array_key_exists('submit_form', $data)) {
			$dialog->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();
		}

		// Check inline errors.
		if ($data['expected'] === TEST_BAD) {
			foreach ($data['inline_errors'] as $xpath => $error) {
				$this->assertEquals($error, $form->query($xpath)->one()->getText());
			}
			$this->assertFalse($dialog->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed.
		else {
			$this->assertEquals('Click Create to complete the setup.', COverlayDialogElement::find()->one()
					->query('xpath:.//div/section[1]/div/div/p[1]')->one()->getText()
			);
		}
	}

	public function testFormHostWizard_CreateLayout() {
		$data = [
			'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n".self::WIZARD_TEMPLATE_EMPTY,
			'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configure host',
			'xpath:.//div/section[1]/div/div/p[1]' => 'Click Create to complete the setup.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$dialog = $this->selectWizardStep('success', self::WIZARD_TEMPLATE_EMPTY);

		// Check text in the form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Cancel', 'Create', 'Back'] as $button) {
			$this->assertTrue($dialog->query('button', $button)->one()->isClickable());
		}

		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	/**
	 * Proceed to specific step and return COverlayDialog element.
	 *
	 * @param string $step    template, host, host_group, interface, configure, macros, success
	 * @param string $template    name of the template to select
	 * @param string $host    name of the host
	 * @param string $host_group    name of the host group
	 * @param boolean $agent    true, if "Install Zabbix agent" step should be skipped (agent templates)
	 *
	 * @return COverlayDialogElement
	 */
	protected function selectWizardStep($step, $template = self::WIZARD_TEMPLATE, $host = 'TEST', $host_group = 'TEST', $agent = false) {
		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$dialog->getFooter()->query('button:Next')->one()->click();

		if ($step !== 'template') {
			$form = $dialog->asForm();
			$form->getField('id:template_search_query')->fill($template);
			$form->query('class:radio-card-label')->one()->click();
			$dialog->getFooter()->query('button:Next')->one()->click();
		}

		// Fill only host name to check the host group field state for a new host.
		if ($step === 'host_group') {
			$form->query('xpath:.//div/section[2]/div/div[1]/div[1]')->asMultiselect()->one()->fill($host);

			// Wait for progress step to be updated with the host name.
			$dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')
				->one()->waitUntilTextPresent($host);
		}

		if ($step === 'configure' || $step === 'macros' || $step === 'success' || $step === 'interface') {
			$form->query('xpath:.//div/section[2]/div/div[1]/div[1]')->asMultiselect()->one()->fill($host);
			$form->query('xpath:.//div/section[2]/div/div[2]/div[1]')->asMultiselect()->one()->fill($host_group);
			$dialog->getFooter()->query('button:Next')->one()->click();

			// Wait for step to change to stabilize the test.
			$dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')
				->one()->waitUntilTextNotPresent('Create or select a host');
		}

		if ($agent === true) {
			$dialog->getFooter()->query('button:Next')->one()->click();

			// Wait for step to change to stabilize the test.
			$dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')
				->one()->waitUntilTextNotPresent('Install Zabbix agent');
		}

		if ($step === 'macros' || $step === 'success') {
			$dialog->getFooter()->query('button:Next')->one()->click();
		}

		if ($step === 'success') {
			$dialog->getFooter()->query('button:Next')->one()->click();
		}

		return $dialog;
	}
}
