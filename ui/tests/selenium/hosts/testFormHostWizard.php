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

		// Open template selection page in Host Wizard.
		$dialog = $this->selectWizardStep('template');
		$form = $dialog->asForm();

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

		// Simple check for filter functionality.
		$form->getField('id:template_search_query')->fill('WIZARD');

		$data_collection = $dialog->query('id:data_collection')->one()->asSegmentedRadio();
		$agent_mode = $dialog->query('id:agent_mode')->one()->asSegmentedRadio();

		$filters = [
			[
				'filter' => ['All'],
				'amount' => 5,
				'templates' => [
					self::WIZARD_TEMPLATE_AGENT,
					self::WIZARD_TEMPLATE,
					self::WIZARD_TEMPLATE_IPMI,
					self::WIZARD_TEMPLATE_JMX,
					self::WIZARD_TEMPLATE_SNMP
				]
			],
			[
				'filter' => ['Agent-based', 'All'],
				'amount' => 2,
				'templates' => [
					self::WIZARD_TEMPLATE_AGENT,
					self::WIZARD_TEMPLATE
				]
			],
			[
				'filter' => ['Agent-based', 'Active'],
				'amount' => 0
			],
			[
				'filter' => ['Agent-based', 'Passive'],
				'amount' => 1,
				'templates' => [self::WIZARD_TEMPLATE_AGENT]
			],
			[
				'filter' => ['Agentless'],
				'amount' => 4,
				'templates' => [
					self::WIZARD_TEMPLATE,
					self::WIZARD_TEMPLATE_IPMI,
					self::WIZARD_TEMPLATE_JMX,
					self::WIZARD_TEMPLATE_SNMP
				]
			]
		];

		// Check that correct templates are displayed based on radio buttons.
		foreach ($filters as $filter) {
			$data_collection->select($filter['filter'][0]);

			// Agent mode is enabled only for agent-based data collection.
			if (array_key_exists(1, $filter['filter'])) {
				$agent_mode->select($filter['filter'][1]);
			}

			if ($filter['amount'] === 0) {
				$this->assertTrue($form->query('class:no-found')->exists());
			}
			else {
				$this->assertEquals('Other ('.$filter['amount'].')', $form->query('class:section-head')->one()->getText());

				// Check that only expected templates are displayed in correct order (sorted by name).
				$this->assertEquals($filter['templates'],
						$form->query('class:radio-card-label')->all()->asText()
				);
			}
		}

		// Leave only the agent template card displayed.
		$data_collection->select('Agent-based');
		$agent_mode->select('Passive');

		// Check that "Show more" button expands and collapses template information.
		$card = $form->query('xpath:.//label[@title='.CXPathHelper::escapeQuotes(self::WIZARD_TEMPLATE_AGENT).']/..')
				->one();
		$info = $card->query('class:template-info')->one();
		$show_more = $card->query('class:js-template-info-toggle')->one();

		$this->assertFalse($info->isDisplayed());
		$this->assertEquals('Show more', $show_more->getText());

		$show_more->click();
		$info->waitUntilVisible();
		$this->assertEquals('Show less', $show_more->getText());
		$this->assertEquals(['Data collection:', 'Agent mode:', 'Template groups:'],
				$info->query('class:title')->all()->asText()
		);
		$this->assertEquals(['Agent-based', 'Passive', 'Templates'], $info->query('class:content')->all()->asText());

		$show_more->click();
		$info->waitUntilNotVisible();
		$this->assertEquals('Show more', $show_more->getText());

		// Check that "Other" section can be collapsed and expanded.
		$section = $form->query('xpath:.//section[contains(@class, "collapsible")]')->one();
		$toggle = $section->query('class:toggle')->one();
		$card_list = $section->query('class:templates-card-list')->one();

		foreach ([true, false, true] as $expanded) {
			if (!$expanded) {
				$toggle->click();
				$card_list->waitUntilNotVisible();
			}
			elseif ($section->hasClass('collapsed')) {
				$toggle->click();
				$card_list->waitUntilVisible();
			}

			$this->assertEquals('Other (1)', $toggle->getText());
			$this->assertEquals($expanded ? 'true' : 'false', $toggle->getAttribute('aria-expanded'));
			$this->assertEquals($expanded ? 'Collapse section' : 'Expand section', $toggle->getAttribute('aria-label'));
			$this->assertEquals(!$expanded, $section->hasClass('collapsed'));
			$this->assertEquals($expanded, $card_list->isDisplayed());
		}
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

		// Open template selection page in Host Wizard.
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

	public function getInstallAgentLayoutData() {
		$instructions = [
			'Note that during agent installation, you will need to configure both the PSK identity and PSK. Make sure'.
				' they match the PSK identity and PSK set in step 1.',
			'Additionally, make sure to complete the agent installation as described in this step, then return to'.
				' this screen to continue to the next step.'
		];

		return [
			// #0 Linux.
			[
				[
					'os' => 'Linux',
					'readme_title' => 'Set up Zabbix agent on your monitoring target by executing the following script'.
						' [bash under root]:',
					'scripts' => [
						'$(command -v curl || echo $(command -v wget) -O -) https://cdn.zabbix.com/scripts/install-zabbix.sh'.
							' | bash -s -- --version 8.0 --server-host \'192.0.2.1:10051\' --hostname \'TEST\''.
							' --psk-identity \'TEST PSK\' --psk {PSK}'
					]
				]
			],
			// #1 Windows 10/Server 2016 or later.
			[
				[
					'os' => 'Windows',
					'distribution' => 'Windows 10/Server 2016 or later',
					'readme_title' => 'Set up Zabbix agent on your monitoring target by executing the following'.
						' PowerShell script [with administrator permissions]:',
					'scripts' => [
						'Invoke-WebRequest -Uri https://cdn.zabbix.com/scripts/install-zabbix.ps1 -OutFile install-zabbix.ps1',
						'powershell -executionpolicy bypass .\install-zabbix.ps1 -zabbixVersion 8.0'.
							' -serverHost \'192.0.2.1:10051\' -hostName \'TEST\' -pskIdentity \'TEST` PSK\' -psk {PSK}'
					]
				]
			],
			// #2 Older Windows version.
			[
				[
					'os' => 'Windows',
					'distribution' => 'Older version',
					'readme_title' => 'Install Zabbix agent and its plugins on your monitoring target by following the'.
						' installation instructions below.',
					'paragraphs' => array_merge($instructions, ['Open installation instructions']),
					'links' => [
						'https://www.zabbix.com/documentation/8.0/en/manual/installation/install_from_packages/win_msi'
					]
				]
			],
			// #3 Other OS.
			[
				[
					'os' => 'Other',
					'readme_title' => 'Install Zabbix agent and its plugins on your monitoring target by following the'.
						' installation instructions below.',
					'paragraphs' => array_merge($instructions, [
						'Open installation instructions (macOS)',
						'Open installation instructions (Other OS)'
					]),
					'links' => [
						'https://www.zabbix.com/documentation/8.0/en/manual/installation/install_from_packages/mac_pkg',
						'https://www.zabbix.com/documentation/8.0/en/manual/installation/install_from_packages'
					]
				]
			]
		];
	}

	/**
	 * @dataProvider getInstallAgentLayoutData
	 */
	public function testFormHostWizard_InstallAgentLayout($data) {
		$page_data = [
			'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n".
				self::WIZARD_TEMPLATE_AGENT,
			'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\nTEST (new)",
			'xpath:.//div[@class="progress-step progress-step-current"]' => 'Install Zabbix agent',
			'xpath:.//div/section[1]/div/div/h1' => 'Install Zabbix agent',
			'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_AGENT.')'.
				' requires Zabbix agent to be installed and running on your monitoring target.',
			'xpath:.//div/section[1]/div/div/p[2]' => 'Skip OS selection if you already have Zabbix agent installed.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$dialog = $this->selectWizardStep('install_agent', self::WIZARD_TEMPLATE_AGENT);

		// Check main text.
		foreach ($page_data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		$this->assertEquals(['Add host interface', 'Configure host'],
				$dialog->query('xpath:.//div[@class="progress-step"]')->all()->asText()
		);

		// Check server address field and its description.
		$server_host = $dialog->query('id:agent_script_server_host')->one();
		$this->assertTrue($server_host->isVisible());

		$description = $dialog->query('xpath:.//div[contains(@class, "form-description")]')->one();
		$this->assertEquals(['Example:', 'Use:'], $description->query('tag:h5')->all()->asText());
		$this->assertEquals(['192.0.2.0:10051, [2001:db8::]:10051, zbx1.local:10051;zbx2.local:10051',
				'Zabbix agent must be able to connect to the specified address or list of addresses.'],
				$description->query('tag:p')->all()->asText()
		);
		$this->assertEquals(['Colon to separate IP/DNS address from port',
				'Comma to separate multiple Zabbix servers, proxies, or clusters',
				'Semicolon to separate clusters (one or more server addresses)', 'Brackets to specify IPv6 addresses'],
				$description->query('tag:li')->all()->asText()
		);

		// Check hints, for a new host PSK fields are displayed and existing encryption warning is hidden.
		$this->assertEquals(['Enter the IP/DNS address and port of your Zabbix server, proxy, or cluster configuration.',
				'Enter a unique name that Zabbix components will use to recognize the pre-shared key.',
				'Avoid including sensitive data.', 'Generate a secret pre-shared key hexadecimal string.'],
				$dialog->query('class:form-fields-hint')->all()->asText()
		);
		$this->assertTrue($dialog->query('xpath:.//p[text()="Communication between Zabbix agent and server/proxy is'.
				' secured with the pre-shared key (PSK) encryption method."]')->one()->isVisible()
		);
		$this->assertFalse($dialog->query('class:js-agent-encryption-overwrite')->one()->isVisible());
		$this->assertFalse($dialog->query('button:Change pre-shared key')->one()->isVisible());

		// Check PSK fields.
		$psk_identity = $dialog->query('id:tls_psk_identity')->one();
		$psk = $dialog->query('id:tls_psk')->one();

		foreach (['Pre-shared key identity', 'Pre-shared key'] as $label) {
			$this->assertTrue($dialog->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($label).']')->one()
					->isVisible()
			);
		}

		foreach ([[$psk_identity, 128], [$psk, 512]] as [$field, $maxlength]) {
			$this->assertEquals($maxlength, $field->getAttribute('maxlength'));
			$this->assertEquals('true', $field->getAttribute('aria-required'));
		}

		$this->assertEquals('TEST PSK', $psk_identity->getValue());

		// PSK is generated randomly as a 32 byte hexadecimal string, check that a new one is generated on click.
		$old_psk = $psk->getValue();
		$dialog->query('button:Generate new')->one()->click();
		$new_psk = $psk->getValue();

		foreach ([$old_psk, $new_psk] as $value) {
			$this->assertEquals(64, strlen($value));
			$this->assertTrue(ctype_xdigit($value));
		}

		$this->assertNotEquals($old_psk, $new_psk);

		// Check OS selection, Linux is selected by default.
		$this->assertEquals(['Linux', 'Windows', 'Other'],
				$dialog->query('xpath:.//label[.//input[@name="monitoring_os"]]')->all()->asText()
		);
		$this->assertTrue($dialog->query('xpath:.//input[@name="monitoring_os" and @value="linux"]')->one()
				->isSelected()
		);

		/*
		 * Type the server address into the inner textarea, because CTextareaFlexibleElement sets the value via JS
		 * and the "input" event used by the wizard is not triggered.
		 */
		$dialog->query('xpath:.//z-textarea-flexible[@id="agent_script_server_host"]/textarea')->one()
				->fill('192.0.2.1:10051');

		$dialog->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($data['os']).
				' and .//input[@name="monitoring_os"]]')->one()->click();

		// Distribution selection is displayed only for Windows.
		$distribution = $dialog->query('class:js-windows-distribution-select')->one();

		if ($data['os'] === 'Windows') {
			$this->assertTrue($distribution->isVisible());
			$this->assertEquals(['Select the OS distribution', 'Windows 10/Server 2016 or later', 'Older version'],
					$distribution->query('tag:label')->all()->asText()
			);
			$this->assertTrue($distribution->query('xpath:.//input[@value="windows-new"]')->one()->isSelected());

			$distribution->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($data['distribution']).']')
					->one()->click();
		}
		else {
			$this->assertFalse($distribution->isVisible());
		}

		// Check section titles, including the installation instructions for the selected OS.
		$this->assertEquals(['Verify Zabbix server, proxy, or cluster address', 'Configure encryption',
				'Select the OS of your monitoring target', $data['readme_title']],
				$dialog->query('tag:h6')->all()->asText()
		);

		// Check installation scripts or instructions.
		$readme = $dialog->query('class:js-install-agent-readme')->one();

		if (array_key_exists('scripts', $data)) {
			$scripts = array_map(fn ($script) => str_replace('{PSK}', $new_psk, $script), $data['scripts']);
			$this->assertEquals($scripts, $readme->query('tag:pre')->all()->asText());
		}

		if (array_key_exists('paragraphs', $data)) {
			$this->assertEquals($data['paragraphs'], $readme->query('tag:p')->all()->asText());
		}

		if (array_key_exists('links', $data)) {
			$hrefs = [];

			foreach ($readme->query('link:Open installation instructions')->all() as $link) {
				$hrefs[] = $link->getAttribute('href');
				$this->assertEquals('_blank', $link->getAttribute('target'));
			}

			$this->assertEquals($data['links'], $hrefs);
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog->getFooter()->query('button', $button)->one()->isClickable());
		}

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
					'checkboxes' => [
						'id:interfaces_0_details_bulk' => [
							'label' => 'Use combined requests',
							'checked' => true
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
					'checkboxes' => [
						'id:interfaces_0_details_bulk' => [
							'label' => 'Use combined requests',
							'checked' => true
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
					'checkboxes' => [
						'id:interfaces_0_details_bulk' => [
							'label' => 'Use combined requests',
							'checked' => true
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
					'checkboxes' => [
						'id:interfaces_0_details_bulk' => [
							'label' => 'Use combined requests',
							'checked' => true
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
					'checkboxes' => [
						'id:interfaces_0_details_bulk' => [
							'label' => 'Use combined requests',
							'checked' => true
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

		// Open template selection page in Host Wizard.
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

		// Check interface fields.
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

		// Check checkboxes.
		if (array_key_exists('checkboxes', $data)) {
			foreach ($data['checkboxes'] as $selector => $value) {
				$checkbox = $dialog->query($selector)->one()->asCheckbox();
				$this->assertEquals($value['label'], $checkbox->getLabel()->getText());
				$this->assertTrue($checkbox->isChecked($value['checked']));
			}
		}

		// Check close button.
		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	public function getAgentInterfaceValidationData() {
		return [
			// #0 Empty address.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.'
					]
				]
			],
			// #1 Address with spaces only.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => '   '
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.'
					]
				]
			],
			// #2 Empty port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This field cannot be empty.'
					]
				]
			],
			// #3 Empty address and port.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_address' => '',
						'id:interfaces_0_port' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.',
						'id:interfaces_0_port' => 'This field cannot be empty.'
					]
				]
			],
			// #4 Port is not a number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => 'abc'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #5 Port is a decimal number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '10050.5'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #6 Port is a macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '{$PORT}'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #7 Negative port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '-1'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no less than "1024".'
					]
				]
			],
			// #8 Port below the minimum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '1023'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no less than "1024".'
					]
				]
			],
			// #9 Port above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '32768'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no greater than "32767".'
					]
				]
			],
			// #10 Inline errors displayed after leaving the fields, without submitting the form.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_address' => '',
						'id:interfaces_0_port' => '99999'
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.',
						'id:interfaces_0_port' => 'This value must be no greater than "32767".'
					]
				]
			],
			// #11 Minimum port.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '1024'
					]
				]
			],
			// #12 Maximum port and DNS name as address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => 'zabbix.agent.example.com',
						'id:interfaces_0_port' => '32767'
					]
				]
			],
			// #13 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #14 SQL injection with boolean condition in port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '10050 OR 1=1'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #15 Port in exponential notation.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '1e4'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #16 Universal XSS payload in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test'
					]
				]
			],
			// #17 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\'><img src=x onerror=alert(1)>'
					]
				]
			],
			// #18 SQL injection in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\';UPDATE users SET username = \'NewAdmin\' WHERE username = \'Admin\'; -- \''
					]
				]
			]
		];
	}

	/**
	 * @dataProvider getAgentInterfaceValidationData
	 */
	public function testFormHostWizard_AgentInterfaceInlineValidation($data) {
		$this->checkInterfaceInlineValidation($data, self::WIZARD_TEMPLATE_AGENT, true);
	}

	public function getSNMPInterfaceValidationData() {
		return [
			// #0 Empty address.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.'
					]
				]
			],
			// #1 Negative port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '-1'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no less than "0".'
					]
				]
			],
			// #2 Port above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '65536'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no greater than "65535".'
					]
				]
			],
			// #3 Port is not a number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => 'abc'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #4 Empty SNMP community.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_community' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_community' => 'This field cannot be empty.'
					]
				]
			],
			// #5 SNMP community with spaces only.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_community' => '   '
					],
					'inline_errors' => [
						'id:interfaces_0_details_community' => 'This field cannot be empty.'
					]
				]
			],
			// #6 Empty max repetition count.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This field cannot be empty.'
					]
				]
			],
			// #7 Max repetition count below the minimum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => '0'
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This value must be no less than "1".'
					]
				]
			],
			// #8 Max repetition count above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => '2147483648'
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This value must be no greater than "2147483647".'
					]
				]
			],
			// #9 Max repetition count is not a number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => 'abc'
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This value is not a valid integer.'
					]
				]
			],
			// #10 Empty retries.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This field cannot be empty.'
					]
				]
			],
			// #11 Negative retries.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => '-1'
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This value must be no less than "0".'
					]
				]
			],
			// #12 Retries above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => '101'
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This value must be no greater than "100".'
					]
				]
			],
			// #13 Retries is a decimal number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => '1.5'
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This value is not a valid integer.'
					]
				]
			],
			// #14 All SNMPv2 fields empty.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_address' => '',
						'id:interfaces_0_port' => '',
						'id:interfaces_0_details_community' => '',
						'id:interfaces_0_details_max_repetitions' => '',
						'id:interfaces_0_details_retries' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.',
						'id:interfaces_0_port' => 'This field cannot be empty.',
						'id:interfaces_0_details_community' => 'This field cannot be empty.',
						'id:interfaces_0_details_max_repetitions' => 'This field cannot be empty.',
						'id:interfaces_0_details_retries' => 'This field cannot be empty.'
					]
				]
			],
			// #15 SNMPv1 - empty SNMP community.
			[
				[
					'expected' => TEST_BAD,
					'snmp_switch' => 'SNMPv1',
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_community' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_community' => 'This field cannot be empty.'
					]
				]
			],
			// #16 SNMPv1 - retries above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'snmp_switch' => 'SNMPv1',
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => '101'
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This value must be no greater than "100".'
					]
				]
			],
			// #17 SNMPv3 - empty max repetition count.
			[
				[
					'expected' => TEST_BAD,
					'snmp_switch' => 'SNMPv3',
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This field cannot be empty.'
					]
				]
			],
			// #18 SNMPv3 - empty retries.
			[
				[
					'expected' => TEST_BAD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This field cannot be empty.'
					]
				]
			],
			// #19 Inline errors displayed after leaving the fields, without submitting the form.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_details_community' => '',
						'id:interfaces_0_details_retries' => '101'
					],
					'inline_errors' => [
						'id:interfaces_0_details_community' => 'This field cannot be empty.',
						'id:interfaces_0_details_retries' => 'This value must be no greater than "100".'
					]
				]
			],
			// #20 SQL injection with boolean condition in max repetition count.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => '10 OR 1=1'
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This value is not a valid integer.'
					]
				]
			],
			// #21 Hexadecimal max repetition count.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_max_repetitions' => '0xA'
					],
					'inline_errors' => [
						'id:interfaces_0_details_max_repetitions' => 'This value is not a valid integer.'
					]
				]
			],
			// #22 Retries in full-width digits.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_retries' => '５'
					],
					'inline_errors' => [
						'id:interfaces_0_details_retries' => 'This value is not a valid integer.'
					]
				]
			],
			// #23 Minimum values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '0',
						'id:interfaces_0_details_max_repetitions' => '1',
						'id:interfaces_0_details_retries' => '0'
					]
				]
			],
			// #24 Maximum values and DNS name as address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => 'snmp.agent.example.com',
						'id:interfaces_0_port' => '65535',
						'id:interfaces_0_details_max_repetitions' => '2147483647',
						'id:interfaces_0_details_retries' => '100'
					]
				]
			],
			// #25 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #26 SNMPv1 with custom community.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv1',
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_details_community' => 'public'
					]
				]
			],
			// #27 SNMPv3 - noAuthNoPriv with default values.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'submit_form' => true
				]
			],
			// #28 SNMPv3 - authPriv with all fields filled.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_contextname' => 'context',
						'id:interfaces_0_details_securityname' => 'security',
						'id:interfaces_0_details_authpassphrase' => 'auth_pass',
						'id:interfaces_0_details_privpassphrase' => 'priv_pass'
					]
				]
			],
			// #29 Universal XSS payload in SNMP community.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_community' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test'
					]
				]
			],
			// #30 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\'><img src=x onerror=alert(1)>'
					]
				]
			],
			// #31 SNMPv3 - XSS in context and security name.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_contextname' => '\'><img src=x onerror=alert(1)>',
						'id:interfaces_0_details_securityname' => '<script>alert(\'xss\');</script>'
					]
				]
			],
			// #32 SNMPv3 - SQL injection in passphrases.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_authpassphrase' => '\';UPDATE users SET username=\'NewAdmin\' WHERE username=\'Admin\';--',
						'id:interfaces_0_details_privpassphrase' => '\' OR 1=1 -- -'
					]
				]
			],
			// #33 SNMPv3 - universal XSS payload in all text fields.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_contextname' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test',
						'id:interfaces_0_details_securityname' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test',
						'id:interfaces_0_details_authpassphrase' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test',
						'id:interfaces_0_details_privpassphrase' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test'
					]
				]
			]
		];
	}

	/**
	 * @dataProvider getSNMPInterfaceValidationData
	 */
	public function testFormHostWizard_SNMPInterfaceInlineValidation($data) {
		$this->checkInterfaceInlineValidation($data, self::WIZARD_TEMPLATE_SNMP);
	}

	/**
	 * Inline validation cases common for IPMI and JMX interfaces, which have the same address and port rules.
	 */
	public function getIPMIJMXInterfaceValidationData() {
		return [
			// #0 Empty address.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.'
					]
				]
			],
			// #1 Address with spaces only.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => '   '
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.'
					]
				]
			],
			// #2 Empty port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This field cannot be empty.'
					]
				]
			],
			// #3 Empty address and port.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_address' => '',
						'id:interfaces_0_port' => ''
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.',
						'id:interfaces_0_port' => 'This field cannot be empty.'
					]
				]
			],
			// #4 Negative port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '-1'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no less than "0".'
					]
				]
			],
			// #5 Port above the maximum.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '65536'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value must be no greater than "65535".'
					]
				]
			],
			// #6 Port is not a number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => 'abc'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #7 Port is a decimal number.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '100.5'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #8 Port is a macro.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '{$PORT}'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #9 Inline errors displayed after leaving the fields, without submitting the form.
			[
				[
					'expected' => TEST_BAD,
					'fields' => [
						'id:interfaces_0_address' => '',
						'id:interfaces_0_port' => '99999'
					],
					'inline_errors' => [
						'id:interfaces_0_address' => 'This field cannot be empty.',
						'id:interfaces_0_port' => 'This value must be no greater than "65535".'
					]
				]
			],
			// #10 SQL injection with boolean condition in port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '100 OR 1=1'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #11 Hexadecimal port.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '0x26F'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #12 Port in full-width digits.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '６２３'
					],
					'inline_errors' => [
						'id:interfaces_0_port' => 'This value is not a valid integer.'
					]
				]
			],
			// #13 Minimum port.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '0'
					]
				]
			],
			// #14 Maximum port and DNS name as address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_address' => 'target.example.com',
						'id:interfaces_0_port' => '65535'
					]
				]
			],
			// #15 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #16 Universal XSS payload in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test'
					]
				]
			],
			// #17 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\'><img src=x onerror=alert(1)>'
					]
				]
			],
			// #18 SQL injection in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\';UPDATE users SET username = \'NewAdmin\' WHERE username = \'Admin\'; -- \''
					]
				]
			]
		];
	}

	public function getIPMIInterfaceValidationData() {
		return array_merge($this->getIPMIJMXInterfaceValidationData(), [
			// #19 Username and password with maximum length.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:ipmi_username' => 'uuuuuuuuuuuuuuuu',
						'id:ipmi_password' => 'pppppppppppppppppppp'
					]
				]
			],
			// #20 XSS in username and password.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:ipmi_username' => '\'><svg onload=1>',
						'id:ipmi_password' => '<svg/onload=alert()>'
					]
				]
			],
			// #21 SQL injection in username and password.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:ipmi_username' => '\'OR\'1\'=\'1\'--',
						'id:ipmi_password' => '\';DROP TABLE hosts--'
					]
				]
			]
		]);
	}

	/**
	 * @dataProvider getIPMIInterfaceValidationData
	 */
	public function testFormHostWizard_IPMIInterfaceInlineValidation($data) {
		$this->checkInterfaceInlineValidation($data, self::WIZARD_TEMPLATE_IPMI);
	}

	/**
	 * @dataProvider getIPMIJMXInterfaceValidationData
	 */
	public function testFormHostWizard_JMXInterfaceInlineValidation($data) {
		$this->checkInterfaceInlineValidation($data, self::WIZARD_TEMPLATE_JMX);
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

	public function testFormHostWizard_CompleteLayout() {
		$host = 'Host created by Host Wizard';
		$data = [
			'xpath:.//div[@class="progress-step progress-step-complete"][1]' => "Select a template:\n".self::WIZARD_TEMPLATE_EMPTY,
			'xpath:.//div[@class="progress-step progress-step-complete"][2]' => "Create or select a host:\n".$host,
			'xpath:.//div[@class="progress-step progress-step-complete"][3]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configuration complete',
			'xpath:.//div/section[1]/div/div/p[1]' => 'Click Finish to navigate to the Latest data section and view the'.
				' most recent data for your host ('.$host.').'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$dialog = $this->selectWizardStep('success', self::WIZARD_TEMPLATE_EMPTY, $host, 'Zabbix servers');
		$footer = $dialog->getFooter();

		// Create the host and wait for the last step.
		$footer->query('button:Create')->one()->click();
		$dialog->query('xpath:.//h1[text()="Configuration complete"]')->waitUntilVisible();
		$this->assertMessage(TEST_GOOD, 'Host added successfully');

		// Check text in the form.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog->query($selector)->one()->getText());
		}

		// Check that no step is marked as current anymore.
		$this->assertFalse($dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')->exists());

		// Check buttons, it is not possible to return or cancel after the host is created.
		foreach (['Back' => false, 'Cancel' => false, 'Finish' => true] as $button => $displayed) {
			$this->assertEquals($displayed, $footer->query('button', $button)->one()->isDisplayed());
		}

		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());

		// Check that host is created and linked to the selected template.
		$hostid = CDBHelper::getValue('SELECT hostid FROM hosts WHERE host='.zbx_dbstr($host));
		$this->assertEquals(1, CDBHelper::getCount('SELECT NULL FROM hosts_templates ht'.
				' JOIN hosts t ON t.hostid=ht.templateid'.
				' WHERE ht.hostid='.zbx_dbstr($hostid).
					' AND t.host='.zbx_dbstr(self::WIZARD_TEMPLATE_EMPTY)
		));

		// Check that Latest data page is opened and filtered by the created host.
		$footer->query('button:Finish')->one()->click();
		$dialog->waitUntilNotVisible();
		$this->page->waitUntilReady();
		$this->page->assertTitle('Latest data');
		$this->page->assertHeader('Latest data');
		$filter = $this->query('name:zbx_filter')->asForm()->one();
		$this->assertEquals([$host], $filter->getField('Hosts')->getValue());
	}

	/**
	 * Open Add host interface step, fill interface fields and check inline validation.
	 *
	 * @param array   $data        data provider
	 * @param string  $template    name of the template to select
	 * @param boolean $agent       true, if "Install Zabbix agent" step should be skipped (agent templates)
	 */
	protected function checkInterfaceInlineValidation($data, $template, $agent = false) {
		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();
		$dialog = $this->selectWizardStep('interface', $template, 'TEST', 'TEST', $agent);

		// Switch SNMP version and security level.
		if (array_key_exists('snmp_switch', $data)) {
			$dialog->query('xpath:.//z-select[@name="interfaces[0][details][version]"]')->one()->asDropdown()
					->select($data['snmp_switch']);
		}

		if (array_key_exists('security_switch', $data)) {
			$dialog->query('xpath:.//z-select[@name="interfaces[0][details][securitylevel]"]')->one()->asDropdown()
					->select($data['security_switch']);
		}

		// Fill the interface fields.
		if (array_key_exists('fields', $data)) {
			foreach ($data['fields'] as $field => $value) {
				$dialog->query($field)->one()->fill($value);
			}
		}

		if (array_key_exists('submit_form', $data)) {
			$dialog->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();
		}
		else {
			// Move focus out of the last filled field to trigger the inline validation.
			$dialog->query('xpath:.//div/section[1]/div/div/h1')->one()->click();
		}

		// Check inline errors.
		if ($data['expected'] === TEST_BAD) {
			foreach ($data['inline_errors'] as $field => $error) {
				$this->assertEquals($error, $dialog->query($field)->one()
						->query('xpath:./following-sibling::span[@class="error"]')->one()->getText()
				);
			}

			// Check that there are no other inline errors.
			$this->assertEquals(count($data['inline_errors']), $dialog->query('xpath:.//span[@class="error"]')->all()
					->count()
			);
			$this->assertFalse($dialog->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed.
		else {
			$current_step = $dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')->one();
			$current_step->waitUntilTextNotPresent('Add host interface');
			$this->assertEquals('Configure host', $current_step->getText());
			$this->assertFalse($this->page->isAlertPresent());

			// Return to the interface step and check that the entered values are displayed as plain text.
			if (array_key_exists('check_back', $data)) {
				$dialog->getFooter()->query('button:Back')->one()->click();
				$dialog->query('xpath:..//div[@class="progress-step progress-step-current"]')->one()
						->waitUntilTextPresent('Add host interface');
				$this->assertFalse($this->page->isAlertPresent());

				foreach ($data['fields'] as $field => $value) {
					$this->assertEquals($value, $dialog->query($field)->one()->getValue());
				}
			}
		}
	}

	/**
	 * Proceed to specific step and return COverlayDialog element.
	 *
	 * @param string $step    template, host, host_group, install_agent, interface, configure, macros, success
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

		if (in_array($step, ['install_agent', 'interface', 'configure', 'macros', 'success'])) {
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
