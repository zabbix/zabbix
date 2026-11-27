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
	 * Attach MessageBehavior to the test.
	 *
	 * @return array
	 */
	public function getBehaviors() {
		return [
			CMessageBehavior::class
		];
	}

	const WIZARD_TEMPLATE = 'Host Wizard';
	const WIZARD_TEMPLATE_AGENT = 'Agent Wizard';
	const WIZARD_TEMPLATE_ACTIVE_AGENT = 'Template agent active';
	const WIZARD_TEMPLATE_SNMP = 'SNMP Wizard';
	const WIZARD_TEMPLATE_JMX = 'JMX Wizard';
	const WIZARD_TEMPLATE_IPMI = 'IPMI Wizard';
	const WIZARD_TEMPLATE_EMPTY = 'Empty';
	const README_TEST = 'Readme test for Host Wizard';
	const MACRO_TEXTBOX = '{$TEXTBOX}';
	const MACRO_TEXTBOX_REQUIRED = '{$TEXTBOX_REQUIRED}';
	const MACRO_TEXTBOX_REQUIRED_SECRET = '{$TEXTBOX_REQUIRED_SECRET}';
	const MACRO_TEXTBOX_VAULT = '{$TEXTBOX_VAULT}';
	const MACRO_LIST = '{$LIST}';
	const MACRO_CHECKBOX = '{$CHECKBOX}';
	const MACRO_REGEX = '{$REGEX}';
	const MACRO_REGEX_SECRET = '{$REGEX_SECRET}';
	const EXISTING_HOST = 'Existing host for Host Wizard';
	const HOST_LINKED_TEMPLATES = 'Host with linked templates for Host Wizard';
	const XSS_1 = '\'><img src=x onerror=alert(1)>';
	const XSS_2 = '<script>alert(\'xss\');</script>';
	const XSS_3 = '\'&apos;&quot;&gt;><s>\x3cs\x3e&lt;s&gt;test';
	const SPECIAL_CHAR = 'Special characters: 🙂🙂🙂🙂 ĀāĒēŽž';
	const TEMPLATE_CLASS = 'Host Wizard';
	const TEMPLATE_SUBCLASS_1 = 'Template subclass 1';
	const TEMPLATE_SUBCLASS_2 = 'Template subclass 2';
	const COMPLETED_STEP_XPATH = 'xpath:.//div[@class="progress-step progress-step-complete"]';
	const FIRST_PARAGRAPH_XPATH = 'xpath:.//p[1]';
	const SECOND_PARAGRAPH_XPATH = 'xpath:.//p[2]';
	const FIRST_PARAGRAPH_SECTION_XPATH = 'xpath:.//div/section[1]//p';
	const PROGRESS_STEP_XPATH = 'xpath:.//div[@class="progress-step"]';
	const SNMP_MAX_REPETITIONS_XPATH = 'xpath:.//label[@for="interfaces_0_details_max_repetitions"]/button';
	const SNMP_RETRIES_XPATH = 'xpath:.//label[@for="interfaces_0_details_retries"]/button';
	const DESCRIPTION_MARKDOWN_XPATH = 'xpath:.//div[@class="form-description markdown"]/';
	const MACRO_SECTION_TWO_XPATH = 'xpath:.//section[2]//div';

	protected static $hosts_sql = 'SELECT hostid FROM hosts WHERE status IN ('.HOST_STATUS_MONITORED.', '.
			HOST_STATUS_NOT_MONITORED.')';

	/**
	 * Host IDs of the existing hosts, by host name.
	 *
	 * @var array
	 */
	protected static $hostids;

	public function prepareWizardTemplate() {
		CDataHelper::call('template.create', [
			[
				'host' => self::WIZARD_TEMPLATE,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				],
				'macros' => [
					[
						'macro' => '{$NOT_USED}',
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_NOCONF // Not used in Host Wizard.
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX,
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 1,
							'label' => 'Textbox',
							'description' => 'Textbox macro'
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX_REQUIRED,
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 2,
							'label' => 'Textbox - required',
							'description' => 'Textbox macro required',
							'required' => ZBX_WIZARD_FIELD_REQUIRED
						]
					],
					[
						'macro' => self::MACRO_TEXTBOX_REQUIRED_SECRET,
						'value' => '',
						'type' => ZBX_MACRO_TYPE_SECRET,
						'config' => [
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 3,
							'label' => 'Secret macro',
							'description' => 'Textbox secret macro required',
							'required' => ZBX_WIZARD_FIELD_REQUIRED
						]
					],
					[
						'macro' => self::MACRO_LIST,
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_LIST,
							'priority' => 11,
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
							'type' => ZBX_WIZARD_FIELD_CHECKBOX,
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
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 4,
							'label' => 'Vault macro',
							'required' => ZBX_WIZARD_FIELD_REQUIRED,
							'description' => 'Vault required'
						]
					],
					[
						'macro' => self::MACRO_REGEX,
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 12,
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
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'priority' => 13,
							'label' => 'Regex for secret macro',
							'description' => 'Secret macro with REGEX',
							'regex' => '^-?([0-9]+|(([0-9]+)\.([0-9]+)))$'
						]
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_AGENT,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'description' => 'Template description for Host Wizard',
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'no_value',
						'value' => ''
					],
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					],
					[
						'tag' => 'target',
						'value' => self::XSS_1
					],
					[
						'tag' => 'unicode',
						'value' => '😀'
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_ACTIVE_AGENT,
				'wizard_ready' => ZBX_WIZARD_READY,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_SNMP,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_JMX,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_IPMI,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => self::WIZARD_TEMPLATE_EMPTY,
				'wizard_ready' => ZBX_WIZARD_READY,
				'readme' => self::README_TEST,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'macros' => [
					[
						'macro' => self::MACRO_TEXTBOX,
						'value' => '',
						'config' => [
							'type' => ZBX_WIZARD_FIELD_TEXT,
							'label' => 'Textbox',
							'description' => 'Textbox macro'
						]
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => 'Template with XSS_1 in visible name',
				'name' => self::XSS_1,
				'wizard_ready' => ZBX_WIZARD_READY,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			],
			[
				'host' => 'Template with XSS_2 in visible name',
				'name' => self::XSS_2,
				'wizard_ready' => ZBX_WIZARD_READY,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					],
					[
						'tag' => 'subclass',
						'value' => self::TEMPLATE_SUBCLASS_1
					]
				]
			],
			[
				'host' => 'Template with XSS_3 in visible name',
				'name' => self::XSS_3,
				'wizard_ready' => ZBX_WIZARD_READY,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					],
					[
						'tag' => 'subclass',
						'value' => self::TEMPLATE_SUBCLASS_2
					]
				]
			],
			[
				'host' => 'Template with 4-byte character in the visible name',
				'name' => self::SPECIAL_CHAR,
				'wizard_ready' => ZBX_WIZARD_READY,
				'groups' => [
					[
						'groupid' => 1 // Templates.
					]
				],
				'tags' => [
					[
						'tag' => 'class',
						'value' => self::TEMPLATE_CLASS
					]
				]
			]
		]);
		$templateids = CDataHelper::getIds('host');

		CDataHelper::call('item.create', [
			[
				'hostid' => $templateids[self::WIZARD_TEMPLATE_AGENT],
				'name' => 'agent',
				'key_' => 'agent.ping',
				'type' => ITEM_TYPE_ZABBIX,
				'value_type' => ITEM_VALUE_TYPE_STR,
				'delay' => '5s'
			],
			[
				'hostid' => $templateids[self::WIZARD_TEMPLATE_ACTIVE_AGENT],
				'name' => 'agent',
				'key_' => 'agent.hostname',
				'type' => ITEM_TYPE_ZABBIX_ACTIVE,
				'value_type' => ITEM_VALUE_TYPE_STR,
				'delay' => '5s'
			],
			[
				'hostid' => $templateids[self::WIZARD_TEMPLATE_SNMP],
				'name' => 'snmp',
				'key_' => 'snmp',
				'snmp_oid' => 'test',
				'type' => ITEM_TYPE_SNMP,
				'value_type' => ITEM_VALUE_TYPE_STR,
				'delay' => '5s'
			],
			[
				'hostid' => $templateids[self::WIZARD_TEMPLATE_JMX],
				'name' => 'jmx',
				'key_' => 'jmx',
				'type' => ITEM_TYPE_JMX,
				'value_type' => ITEM_VALUE_TYPE_STR,
				'delay' => '5s'
			],
			[
				'hostid' => $templateids[self::WIZARD_TEMPLATE_IPMI],
				'name' => 'ipmi',
				'key_' => 'ipmi',
				'ipmi_sensor' => 'test',
				'type' => ITEM_TYPE_IPMI,
				'value_type' => ITEM_VALUE_TYPE_STR,
				'delay' => '5s'
			]
		]);

		// Existing hosts for linked template filter and host group selection tests.
		CDataHelper::call('host.create', [
			[
				'host' => self::EXISTING_HOST,
				'groups' => [
					[
						'groupid' => 4 // Zabbix servers.
					]
				]
			],
			[
				'host' => self::HOST_LINKED_TEMPLATES,
				'groups' => [
					[
						'groupid' => 4 // Zabbix servers.
					]
				],
				'interfaces' => [
					[
						'type' => INTERFACE_TYPE_AGENT,
						'main' => INTERFACE_PRIMARY,
						'useip' => INTERFACE_USE_IP,
						'ip' => '127.0.0.1',
						'dns' => '',
						'port' => '10050'
					]
				],
				'templates' => [
					[
						'templateid' => $templateids[self::WIZARD_TEMPLATE_AGENT]
					],
					[
						'templateid' => $templateids[self::WIZARD_TEMPLATE_ACTIVE_AGENT]
					],
					[
						'templateid' => $templateids[self::WIZARD_TEMPLATE_EMPTY]
					]
				]
			]
		]);
		self::$hostids = CDataHelper::getIds('host');
	}

	public function testFormHostWizard_WelcomeLayout() {
		$data = [
			'tag:h1' => 'Welcome to the Host Wizard',
			self::FIRST_PARAGRAPH_XPATH => 'The Host Wizard will help you set up your monitoring target'.
				' (device, application, service, etc.) in Zabbix.',
			self::SECOND_PARAGRAPH_XPATH => 'You can always access Host Wizard from Data collection > Hosts.',
			'tag:label' => 'Do not show welcome screen'
		];

		$dialog = $this->selectWizardStep('welcome');
		$this->checkStepLayout($dialog, $data, ['Cancel' => true, 'Next' => true]);

		// Check checkbox.
		$this->assertTrue($dialog->query('id:do_not_show_welcome')->one()->asCheckbox()->isChecked(false));
	}

	public function testFormHostWizard_TemplateLayout() {
		$data = [
			'class:progress-step-current' => 'Select a template',
			self::PROGRESS_STEP_XPATH => 'Create or select a host',
			'class:progress-step-disabled' => 'A few more steps',
			'tag:h1' => 'Select a template',
			self::FIRST_PARAGRAPH_SECTION_XPATH => 'A template is a set of predefined configurations (metrics to be'.
				' collected, conditions for generating alerts, etc.) designed for your monitoring target.',
			'xpath:.//div[@class="form-fields-hint"]' => 'Type a keyword to search for templates.',
			'class:form-fields-hint' => 'Type a keyword to search for templates.'
		];

		// Open template selection page in Host Wizard.
		$dialog = $this->selectWizardStep('template');
		$form = $dialog->asForm();

		// Next button is disabled until a template is selected.
		$this->checkStepLayout($dialog, $data, ['Cancel' => true, 'Back' => true, 'Next' => false]);

		// Check search field.
		$attribute = [
			'maxlength' => 255,
			'placeholder' => 'Apache, AWS, MySQL, etc.'
		];

		foreach ($attribute as $name => $value) {
			$this->assertEquals($value, $dialog->query('id:template_search_query')->one()->getAttribute($name));
		}

		// Check radio buttons.
		$radio = [
			'id:data_collection' => ['All', 'Agent-based', 'Agentless'],
			'id:agent_mode' => ['All', 'Active', 'Passive']
		];

		foreach ($radio as $selector => $values) {
			$radio_button = $dialog->query($selector)->one()->asSegmentedRadio();
			$this->assertEquals($values, $radio_button->getLabels()->asText());
			$this->assertEquals($values[0], $radio_button->getSelected());
		}

		// "Show templates" filter is displayed only for an existing host with linked templates.
		$this->assertFalse($dialog->query('id:show_templates')->one()->isVisible());

		// Check hintboxes.
		$hintboxes = [
			'Data collection' => '<b>Agent-based</b> - Data is collected by'.
				' Zabbix agent, a lightweight software `component'.
				' installed on your monitoring target.<br><b>Agentless</b>'.
				' - Data is collected by Zabbix server or proxy using standard protocols (e.g., SNMP, ICMP) or remote'.
				' access methods (e.g., SSH).',
			'Agent mode' => '<b>Active</b> - Zabbix agent initiates'.
				' connections to Zabbix server or proxy to send data. Recommended for monitoring targets behind a'.
				' firewall.<br><b>Passive</b> - Zabbix server or proxy initiates connections to Zabbix agent to'.
				' request data. Recommended for networks without a firewall or with open firewall ports.'
		];

		foreach ($hintboxes as $label => $text) {
			$hintbox_element = $form->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($label).']//button')
					->one();
			$this->assertEquals($text, $hintbox_element->getAttribute('data-hintbox-html'));
			$this->assertTrue($hintbox_element->isClickable());
		}

		// Check for layout of one template, radio buttons and collapsible elements.
		$form->getField('id:template_search_query')->fill('Wizard');

		$data_collection = $dialog->query('id:data_collection')->one()->asSegmentedRadio();
		$agent_mode = $dialog->query('id:agent_mode')->one()->asSegmentedRadio();

		// Leave only the agent template card displayed.
		$data_collection->select('Agent-based');
		$agent_mode->select('Passive');

		// Check that "Show more" button expands and collapses template information.
		$card = $form->query('xpath:.//label[@title='.CXPathHelper::escapeQuotes(self::WIZARD_TEMPLATE_AGENT).']/..')->one();
		$info = $card->query('class:template-info')->one();
		$show_more = $card->query('class:js-template-info-toggle')->one();

		/*
		 * Check tags for Agent template. Tags that do not fit on the card are hidden under the "more" button,
		 * and its hint displays all tags. XSS in the tag value must be displayed as plain text.
		 */
		$tags = $card->query('class:template-tags')->one();
		$this->assertTrue($tags->isDisplayed());
		$this->assertEquals('Tags', $tags->query('tag:label')->one()->getText());
		$this->assertEquals(['no_value', 'class: '.self::TEMPLATE_CLASS], $tags->query('class:tag')->all()->asText());

		$tags->query('class:zi-more')->one()->click();
		$hint = $this->query('xpath://div[contains(@class, "overlay-dialogue hintbox")]')->waitUntilVisible()->one();
		$this->assertEquals(['no_value', 'class: '.self::TEMPLATE_CLASS, 'target: '.self::XSS_1, 'unicode: 😀'],
				$hint->query('class:tag')->all()->asText()
		);

		foreach ([$card, $hint] as $element) {
			$this->assertFalse($element->query('tag:img')->exists());
		}

		$this->assertFalse($this->page->isAlertPresent());
		$hint->query('class:btn-overlay-close')->one()->click();
		$hint->waitUntilNotPresent();

		$this->assertFalse($info->isDisplayed());
		$this->assertEquals('Show more', $show_more->getText());

		$show_more->click();
		$info->waitUntilVisible();
		$this->assertEquals('Show less', $show_more->getText());
		$this->assertEquals(['Data collection:', 'Agent mode:', 'Template groups:', 'Description:'],
				$info->query('class:title')->all()->asText()
		);
		$this->assertEquals(['Agent-based', 'Passive', 'Templates', 'Template description for Host Wizard'],
				$info->query('class:content')->all()->asText()
		);

		$show_more->click();
		$info->waitUntilNotVisible();
		$this->assertEquals('Show more', $show_more->getText());

		// Check that template class can be collapsed and expanded.
		$section = $form->query('class:collapsible')->one();
		$toggle = $section->query('class:toggle')->one();
		$card_list = $section->query('class:templates-card-list')->one();

		// Section is expanded by default, so each click toggles it: collapse, expand, collapse.
		foreach ([false, true, false] as $expanded) {
			$toggle->click();

			if ($expanded) {
				$card_list->waitUntilVisible();
			}
			else {
				$card_list->waitUntilNotVisible();
			}

			$this->assertEquals(self::TEMPLATE_CLASS.' (1)', $toggle->getText());
			$this->assertEquals($expanded ? 'true' : 'false', $toggle->getAttribute('aria-expanded'));
			$this->assertEquals($expanded ? 'Collapse section' : 'Expand section', $toggle->getAttribute('aria-label'));

			// Expanded section must not have the "collapsed" class.
			$this->assertNotEquals($expanded, $section->hasClass('collapsed'));
			$this->assertEquals($expanded, $card_list->isDisplayed());
		}

		// Check "Show templates" filter for existing hosts without and with linked templates.
		foreach ([self::EXISTING_HOST => false, self::HOST_LINKED_TEMPLATES => true] as $host => $visible) {
			$dialog = $this->selectWizardStep('template', self::WIZARD_TEMPLATE, 'TEST', 'TEST', false,
					self::$hostids[$host]
			);
			$show_templates = $dialog->query('id:show_templates')->one()->asSegmentedRadio();
			$this->assertEquals($visible, $show_templates->isVisible());

			if ($visible) {
				$this->assertEquals(['All', 'Linked', 'Not linked'], $show_templates->getLabels()->asText());

				// Linked templates are displayed by default.
				$this->assertEquals('Linked', $show_templates->getSelected());
			}
		}
	}

	public function getTemplateFilterData() {
		return [
			// #0 Search for Wizard templates by class name.
			[
				[
					'search' => 'Wizard',
					'templates' => [
						self::WIZARD_TEMPLATE_AGENT,
						self::XSS_3,
						self::WIZARD_TEMPLATE_EMPTY,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::WIZARD_TEMPLATE_IPMI,
						self::WIZARD_TEMPLATE_JMX,
						self::XSS_2,
						self::WIZARD_TEMPLATE_SNMP,
						self::SPECIAL_CHAR,
						self::WIZARD_TEMPLATE_ACTIVE_AGENT
					]
				]
			],
			// #1 Agent-based templates.
			[
				[
					'search' => 'Wizard',
					'data_collection' => 'Agent-based',
					'templates' => [
						self::WIZARD_TEMPLATE_AGENT,
						self::XSS_3,
						self::WIZARD_TEMPLATE_EMPTY,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::XSS_2,
						self::SPECIAL_CHAR,
						self::WIZARD_TEMPLATE_ACTIVE_AGENT
					]
				]
			],
			// #2 Active agent templates.
			[
				[
					'search' => 'Wizard',
					'data_collection' => 'Agent-based',
					'agent_mode' => 'Active',
					'templates' => [self::WIZARD_TEMPLATE_ACTIVE_AGENT]
				]
			],
			// #3 Passive agent templates.
			[
				[
					'search' => 'Wizard',
					'data_collection' => 'Agent-based',
					'agent_mode' => 'Passive',
					'templates' => [self::WIZARD_TEMPLATE_AGENT]
				]
			],
			// #4 Agentless templates.
			[
				[
					'search' => 'Wizard',
					'data_collection' => 'Agentless',
					'templates' => [
						self::XSS_3,
						self::WIZARD_TEMPLATE_EMPTY,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::WIZARD_TEMPLATE_IPMI,
						self::WIZARD_TEMPLATE_JMX,
						self::XSS_2,
						self::WIZARD_TEMPLATE_SNMP,
						self::SPECIAL_CHAR
					]
				]
			],
			// #5 Filter with first subclass.
			[
				[
					'search' => 'Wizard',
					'subclass' => [self::TEMPLATE_SUBCLASS_1],
					'templates' => [self::XSS_2]
				]
			],
			// #6 Filter with second subclass.
			[
				[
					'search' => 'Wizard',
					'subclass' => [self::TEMPLATE_SUBCLASS_2],
					'templates' => [self::XSS_3]
				]
			],
			// #7 Both subclasses selected.
			[
				[
					'search' => 'Wizard',
					'subclass' => [self::TEMPLATE_SUBCLASS_1, self::TEMPLATE_SUBCLASS_2],
					'templates' => [self::XSS_3, self::XSS_2]
				]
			],
			// #8 Search XSS_1, template with the same value in the tag is found as well.
			[
				[
					'search' => self::XSS_1,
					'templates' => [self::WIZARD_TEMPLATE_AGENT, self::XSS_1]
				]
			],
			// #9 Search XSS_2.
			[
				[
					'search' => self::XSS_2,
					'templates' => [self::XSS_2]
				]
			],
			// #10 Search XSS_3.
			[
				[
					'search' => self::XSS_3,
					'templates' => [self::XSS_3]
				]
			],
			// #11 Search special characters, WebDriver is not able to type 4-byte characters.
			[
				[
					'search' => 'ĀāĒ',
					'templates' => [self::SPECIAL_CHAR]
				]
			],
			// #12 Search of non existing template.
			[
				[
					'search' => 'Non-existing',
					'templates' => []
				]
			],
			// #13 Search by space and letter combination.
			[
				[
					'search' => 'I W',
					'templates' => [self::WIZARD_TEMPLATE_IPMI]
				]
			],
			// #14 Existing host with linked templates, only linked templates are displayed by default.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'templates' => [self::WIZARD_TEMPLATE_AGENT, self::WIZARD_TEMPLATE_EMPTY, self::WIZARD_TEMPLATE_ACTIVE_AGENT]
				]
			],
			// #15 Not linked templates.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'show_templates' => 'Not linked',
					'templates' => [
						self::XSS_3,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::WIZARD_TEMPLATE_IPMI,
						self::WIZARD_TEMPLATE_JMX,
						self::XSS_2,
						self::WIZARD_TEMPLATE_SNMP,
						self::SPECIAL_CHAR
					]
				]
			],
			// #16 All templates.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'show_templates' => 'All',
					'templates' => [
						self::WIZARD_TEMPLATE_AGENT,
						self::XSS_3,
						self::WIZARD_TEMPLATE_EMPTY,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::WIZARD_TEMPLATE_IPMI,
						self::WIZARD_TEMPLATE_JMX,
						self::XSS_2,
						self::WIZARD_TEMPLATE_SNMP,
						self::SPECIAL_CHAR,
						self::WIZARD_TEMPLATE_ACTIVE_AGENT
					]
				]
			],
			// #17 Linked agentless templates, template without items matches any data collection.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'data_collection' => 'Agentless',
					'show_templates' => 'Linked',
					'templates' => [self::WIZARD_TEMPLATE_EMPTY]
				]
			],
			// #18 Not linked agent-based templates.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'data_collection' => 'Agent-based',
					'show_templates' => 'Not linked',
					'templates' => [
						self::XSS_3,
						self::WIZARD_TEMPLATE,
						self::XSS_1,
						self::XSS_2,
						self::SPECIAL_CHAR
					]
				]
			],
			// #19 Search for a not linked template with "Linked" filter.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => self::WIZARD_TEMPLATE_SNMP,
					'show_templates' => 'Linked',
					'templates' => []
				]
			],
			// #20 Linked passive agent templates.
			[
				[
					'host' => self::HOST_LINKED_TEMPLATES,
					'search' => 'Wizard',
					'data_collection' => 'Agent-based',
					'agent_mode' => 'Passive',
					'show_templates' => 'Linked',
					'templates' => [self::WIZARD_TEMPLATE_AGENT]
				]
			]
		];
	}

	/**
	 * @dataProvider getTemplateFilterData
	 */
	public function testFormHostWizard_TemplateFilter($data) {
		// Open template selection page in Host Wizard, from the existing host if specified.
		$hostid = array_key_exists('host', $data) ? self::$hostids[$data['host']] : null;
		$dialog = $this->selectWizardStep('template', self::WIZARD_TEMPLATE, 'TEST', 'TEST', false, $hostid);
		$form = $dialog->asForm();

		$form->getField('id:template_search_query')->fill($data['search']);
		$data_collection = $dialog->query('id:data_collection')->one()->asSegmentedRadio();
		$agent_mode = $dialog->query('id:agent_mode')->one()->asSegmentedRadio();

		// Filter by linked templates, available only for an existing host with linked templates.
		if (array_key_exists('show_templates', $data)) {
			$dialog->query('id:show_templates')->one()->asSegmentedRadio()->select($data['show_templates']);
		}

		// Check that correct templates are displayed based on radio buttons.
		if (array_key_exists('data_collection', $data)) {
			$data_collection->select($data['data_collection']);
		}

		// Agent mode is enabled only for agent-based data collection.
		if (array_key_exists('agent_mode', $data)) {
			$agent_mode->select($data['agent_mode']);
		}

		// Subclass filter buttons are displayed only if templates of the class have more than one subclass.
		if (array_key_exists('subclass', $data)) {
			$this->assertEquals([self::TEMPLATE_SUBCLASS_1, self::TEMPLATE_SUBCLASS_2],
					$form->query('class:template-subfilter-item')->all()->asText()
			);

			foreach ($data['subclass'] as $button) {
				$form->query('button:'.$button)->one()->click();
			}

			$this->assertEquals($data['subclass'], $form->query('xpath:.//button[contains(@class,'.
					' "template-subfilter-item") and contains(@class, "selected")]')->all()->asText()
			);
		}

		if (count($data['templates']) === 0) {
			$this->assertEquals('No data found', $form->query('class:no-data-message')->one()->getText());
		}
		else {
			$this->assertEquals(self::TEMPLATE_CLASS.' ('.count($data['templates']).')', $form->query('class:section-head')
					->one()->getText()
			);

			/*
			 * Check that only expected templates are displayed. Templates are sorted by name in the database,
			 * and the order of names with special characters depends on the database.
			 */
			$this->assertEqualsCanonicalizing($data['templates'],
					$form->query('class:radio-card-label')->all()->asText()
			);
		}

		// Check that XSS in template names is not executed.
		$this->assertFalse($this->page->isAlertPresent());
	}

	public function getHostLayoutData() {
		return [
			// #0 No host selected.
			[
				[
					'progress' => 'Create or select a host',
					'groups_required' => false
				]
			],
			// #1 New host.
			[
				[
					'host' => 'TEST',
					'progress' => "Create or select a host:\nTEST (new)",
					'groups_required' => true
				]
			],
			// #2 Existing host.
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
	 * @dataProvider getHostLayoutData
	 */
	public function testFormHostWizard_HostLayout($data) {
		$page_data = [
			'class:progress-step-complete' => "Select a template:\n".self::WIZARD_TEMPLATE,
			'class:progress-step-current' => $data['progress'],
			'class:progress-step-disabled' => 'A few more steps',
			'tag:h1' => 'Create or select a host',
			self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.self::WIZARD_TEMPLATE.') must be'.
				' linked to a host - an entity in Zabbix that represents your monitoring target.',
			self::SECOND_PARAGRAPH_XPATH => 'Hosts are organized into host groups for easier management and access control.',
			'class:form-label-asterisk' => 'Host name',
			'xpath:(.//label)[2]' => 'Host groups',
			'xpath:(.//div[@class="form-fields-hint"])[1]' => 'Start typing or click Select to choose'.
				' an existing host, or enter a new host name.',
			'xpath:(.//div[@class="form-fields-hint"])[2]' => 'Start typing or click Select to choose'.
				' existing host groups, or enter a new host group name.'
		];

		// Open host creation step in Host Wizard, and fill only the host name if it is set.
		if (array_key_exists('host', $data)) {
			$dialog = $this->selectWizardStep('host_group', self::WIZARD_TEMPLATE, $data['host']);
		}
		else {
			$dialog = $this->selectWizardStep('host');
		}

		$this->checkStepLayout($dialog, $page_data);

		// Host name is always mandatory, host groups - only for a new host.
		$this->assertTrue($dialog->query('xpath:(.//label)[1]')->one()->hasClass('form-label-asterisk'));
		$this->assertEquals($data['groups_required'], $dialog->query('xpath:(.//label)[2]')->one()->hasClass('form-label-asterisk'));

		// Host groups description is displayed only for an existing host.
		$description = $dialog->query('class:js-groups-description')->one();

		if (array_key_exists('groups_description', $data)) {
			$this->assertTrue($description->isDisplayed());
			$this->assertEquals($data['groups_description'], $description->getText());
		}
		else {
			$this->assertFalse($description->isDisplayed());
		}

		// Check host and host group fields, placeholder of the host field is removed after the host is selected.
		$inputs = [
			'xpath:.//div[@id="host"]/input' => [
				'maxlength' => 128,
				'aria-required' => 'false',
				'placeholder' => array_key_exists('host', $data) ? '' : 'type here to search'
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
	}

	public function getHostValidationData() {
		return [
			// #0 Empty host name and host groups (host groups are mandatory only for a new host).
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'inline_errors' => [
						'id:host' => 'This field cannot be empty.'
					]
				]
			],
			// #1 New host without host groups.
			[
				[
					'expected' => TEST_BAD,
					'submit_form' => true,
					'host' => 'Host without groups',
					'inline_errors' => [
						'id:groups_' => 'This field cannot be empty.'
					]
				]
			],
			// #2 Special characters in host name.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'host/name:with,special@chars',
					'groups' => ['Zabbix servers'],
					'inline_errors' => [
						'id:host' => 'Incorrect characters used for host name.'
					]
				]
			],
			// #3 Unicode characters in host name.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'Хост',
					'groups' => ['Zabbix servers'],
					'inline_errors' => [
						'id:host' => 'Incorrect characters used for host name.'
					]
				]
			],
			// #4 XSS in host name.
			[
				[
					'expected' => TEST_BAD,
					'host' => self::XSS_1,
					'groups' => ['Zabbix servers'],
					'inline_errors' => [
						'id:host' => 'Incorrect characters used for host name.'
					]
				]
			],
			// #5 New host group name starting with slash.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'TEST',
					'groups' => ['/group'],
					'inline_errors' => [
						'id:groups_' => 'This value does not match pattern.'
					]
				]
			],
			// #6 New host group name ending with slash, together with existing host group.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'TEST',
					'groups' => ['Zabbix servers', 'group/'],
					'inline_errors' => [
						'id:groups_' => 'This value does not match pattern.'
					]
				]
			],
			// #7 Double slash in new host group name.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'TEST',
					'groups' => ['group//subgroup'],
					'inline_errors' => [
						'id:groups_' => 'This value does not match pattern.'
					]
				]
			],
			// #8 Invalid host name and host group at the same time.
			[
				[
					'expected' => TEST_BAD,
					'host' => 'host/name',
					'groups' => ['/group'],
					'inline_errors' => [
						'id:host' => 'Incorrect characters used for host name.',
						'id:groups_' => 'This value does not match pattern.'
					]
				]
			],
			// #9 All allowed characters in host name.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'host' => 'Host_name.with-allowed chars 123',
					'groups' => ['Zabbix servers']
				]
			],
			// #10 Maximum length of host name and new host group name.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'host' => STRING_128,
					'groups' => STRING_255
				]
			],
			// #11 Existing and new nested host groups.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'host' => 'TEST',
					'groups' => ['Zabbix servers', 'Group/Subgroup']
				]
			],
			// #12 XSS in new host group name.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'host' => 'TEST',
					'groups' => [self::XSS_1],
					'back_groups' => ['\'><img src=x onerror=alert(1)> (new)']
				]
			],
			// #13 Existing host without host groups.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'host' => self::EXISTING_HOST,
					'existing_host' => true
				]
			]
		];
	}

	/**
	 * @dataProvider getHostValidationData
	 */
	public function testFormHostWizard_HostInlineValidation($data) {
		$dialog = $this->selectWizardStep('host');
		$fields = [
			'host' => 'xpath:.//div[@id="host"]/..',
			'groups' => 'xpath:.//div[@id="groups_"]/..'
		];

		foreach ($fields as $field => $selector) {
			if (array_key_exists($field, $data)) {
				$dialog->query($selector)->asMultiselect()->one()->fill($data[$field]);
			}
		}

		/*
		 * Invalid values are validated as soon as they are selected and the Next button becomes disabled,
		 * so the form is submitted only for empty fields and valid values.
		 */
		if (array_key_exists('submit_form', $data)) {
			$dialog->getFooter()->query('button:Next')->one()->click();
		}
		else {
			// Move focus out of the last filled field to trigger the inline validation.
			$dialog->query('tag:h1')->one()->click();
		}

		// Check inline errors.
		if ($data['expected'] === TEST_BAD) {
			$this->assertInlineError($dialog->asForm(), $data['inline_errors']);

			// Check that there are no other inline errors and it is not possible to proceed.
			$this->assertEquals(count($data['inline_errors']), $dialog->query('xpath:.//span[@class="error"]')->all()->count());
			$this->assertFalse($dialog->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed with the host name in the progress.
		else {
			$current_step = $dialog->query('class:progress-step-current')->one();
			$current_step->waitUntilTextNotPresent('Create or select a host');
			$this->assertEquals('Configure host', $current_step->getText());
			$this->assertEquals("Create or select a host:\n".$data['host'].
					(array_key_exists('existing_host', $data) ? '' : ' (new)'), $dialog->query('class:progress-step-complete')
					->all()->last()->getText()
			);

			// Return to the previous step, where the selected host groups are restored from the saved wizard data.
			if (array_key_exists('back_groups', $data)) {
				$dialog->getFooter()->query('button:Back')->one()->click();
				$current_step->waitUntilTextPresent('Create or select a host');
				$this->assertEquals($data['back_groups'], $dialog->query($fields['groups'])->asMultiselect()->one()->getValue());
			}
		}

		// Check that XSS in host name is not executed.
		$this->assertFalse($this->page->isAlertPresent());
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
						'$(command -v curl || echo $(command -v wget) -O -)'.
							' https://cdn.zabbix.com/scripts/install-zabbix.sh'.
							' | bash -s -- --version 8.2 --server-host \'192.0.2.1:10051\' --hostname \'TEST\''.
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
						'Invoke-WebRequest -Uri https://cdn.zabbix.com/scripts/install-zabbix.ps1'.
							' -OutFile install-zabbix.ps1',
						'powershell -executionpolicy bypass .\install-zabbix.ps1 -zabbixVersion 8.2'.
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
						'https://www.zabbix.com/documentation/8.2/en/manual/installation/install_from_packages/win_msi'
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
						'https://www.zabbix.com/documentation/8.2/en/manual/installation/install_from_packages/mac_pkg',
						'https://www.zabbix.com/documentation/8.2/en/manual/installation/install_from_packages'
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
			self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_AGENT,
			self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
			'class:progress-step-current' => 'Install Zabbix agent',
			'tag:h1' => 'Install Zabbix agent',
			self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE_AGENT.')'.
				' requires Zabbix agent to be installed and running on your monitoring target.',
			self::FIRST_PARAGRAPH_SECTION_XPATH.'[2]' => 'Skip OS selection if you already have Zabbix agent installed.'
		];

		$dialog = $this->selectWizardStep('install_agent', self::WIZARD_TEMPLATE_AGENT);
		$this->checkStepLayout($dialog, $page_data);

		$this->assertEquals(['Add host interface', 'Configure host'],
				$dialog->query(self::PROGRESS_STEP_XPATH)->all()->asText()
		);

		// Check server address field and its description.
		$server_host = $dialog->query('id:agent_script_server_host')->one();
		$this->assertTrue($server_host->isVisible());

		$description = $dialog->query('class:form-description')->one();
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
			$this->assertTrue($dialog->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($label).']')->one()->isVisible());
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
		$this->assertTrue($dialog->query('xpath:.//input[@name="monitoring_os" and @value="linux"]')->one()->isSelected());

		$dialog->query('xpath:.//z-textarea-flexible[@id="agent_script_server_host"]/textarea')->one()->fill('192.0.2.1:10051');

		$dialog->query('xpath:.//label[text()='.CXPathHelper::escapeQuotes($data['os']).
				' and .//input[@name="monitoring_os"]]'
		)->one()->click();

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
			$scripts = str_replace('{PSK}', $new_psk, $data['scripts']);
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
	}

	public function getHostInterfaceLayoutData() {
		return [
			// #0 SNMPv2.
			[
				[
					'template' => self::WIZARD_TEMPLATE_SNMP,
					'page_data' => [
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_SNMP,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.
							self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added'.
							' to the host (TEST).',
						self::SECOND_PARAGRAPH_XPATH => 'Note: SNMP must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address, port, and authentication details of your'.
							' SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_community' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_max_repetitions' => [
							'maxlength' => 255
						],
						self::SNMP_MAX_REPETITIONS_XPATH => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'id:interfaces_0_details_retries' => [
							'maxlength' => 255
						],
						self::SNMP_RETRIES_XPATH => [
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
						'name:interfaces[0][details][version]' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_SNMP,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.
							self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added'.
							' to the host (TEST).',
						self::SECOND_PARAGRAPH_XPATH => 'Note: SNMP must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address, port, and authentication details of your'.
							' SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_community' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_max_repetitions' => [
							'maxlength' => 255
						],
						self::SNMP_MAX_REPETITIONS_XPATH => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'id:interfaces_0_details_retries' => [
							'maxlength' => 255
						],
						self::SNMP_RETRIES_XPATH => [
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
						'name:interfaces[0][details][version]' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_SNMP,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.
							self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added'.
							' to the host (TEST).',
						self::SECOND_PARAGRAPH_XPATH => 'Note: SNMP must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address, port, and authentication details of your'.
							' SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_community' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_max_repetitions' => [
							'maxlength' => 255
						],
						self::SNMP_MAX_REPETITIONS_XPATH => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'id:interfaces_0_details_retries' => [
							'maxlength' => 255
						],
						self::SNMP_RETRIES_XPATH => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'id:interfaces_0_details_contextname' => [
							'maxlength' => 255
						],
						'id:interfaces_0_details_securityname' => [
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
						'name:interfaces[0][details][version]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'name:interfaces[0][details][securitylevel]' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_SNMP,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.
							self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added'.
							' to the host (TEST).',
						self::SECOND_PARAGRAPH_XPATH => 'Note: SNMP must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address, port, and authentication details of your'.
							' SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_community' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_max_repetitions' => [
							'maxlength' => 255
						],
						self::SNMP_MAX_REPETITIONS_XPATH => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'id:interfaces_0_details_retries' => [
							'maxlength' => 255
						],
						self::SNMP_RETRIES_XPATH => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'id:interfaces_0_details_contextname' => [
							'maxlength' => 255
						],
						'id:interfaces_0_details_securityname' => [
							'maxlength' => 64
						],
						'id:interfaces_0_details_authpassphrase' => [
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
						'name:interfaces[0][details][version]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'name:interfaces[0][details][securitylevel]' => [
							'options' => ['noAuthNoPriv', 'authNoPriv', 'authPriv'],
							'value' => 'authNoPriv'
						],
						'name:interfaces[0][details][authprotocol]' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_SNMP,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_XPATH => 'The template you selected ('.
							self::WIZARD_TEMPLATE_SNMP.')'.
							' requires the Simple Network Management Protocol (SNMP) interface to be added'.
							' to the host (TEST).',
						self::SECOND_PARAGRAPH_XPATH => 'Note: SNMP must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address, port, and authentication details of your'.
							' SNMP-enabled monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_community' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:interfaces_0_details_max_repetitions' => [
							'maxlength' => 255
						],
						self::SNMP_MAX_REPETITIONS_XPATH => [
							'data-hintbox-html' => 'Max repetition count is applicable to walk only.'
						],
						'id:interfaces_0_details_retries' => [
							'maxlength' => 255
						],
						self::SNMP_RETRIES_XPATH => [
							'data-hintbox-html' => 'Maximum number of retries after a timeout for walk[]/get[] items.'.
								' For walk[], retries are shared across the entire walk. 0 disables retries.'
						],
						'id:interfaces_0_details_contextname' => [
							'maxlength' => 255
						],
						'id:interfaces_0_details_securityname' => [
							'maxlength' => 64
						],
						'id:interfaces_0_details_authpassphrase' => [
							'maxlength' => 64
						],
						'id:interfaces_0_details_privpassphrase' => [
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
						'name:interfaces[0][details][version]' => [
							'options' => ['SNMPv1', 'SNMPv2', 'SNMPv3'],
							'value' => 'SNMPv3'
						],
						'name:interfaces[0][details][securitylevel]' => [
							'options' => ['noAuthNoPriv', 'authNoPriv', 'authPriv'],
							'value' => 'authPriv'
						],
						'name:interfaces[0][details][authprotocol]' => [
							'options' => ['MD5', 'SHA1', 'SHA224', 'SHA256', 'SHA384', 'SHA512'],
							'value' => 'MD5'
						],
						'name:interfaces[0][details][privprotocol]' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_IPMI,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'The template you selected ('.
							self::WIZARD_TEMPLATE_IPMI.')'.
							' requires the Intelligent Platform Management Interface (IPMI) to be added'.
							' to the host (TEST).',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[2]' => 'Note: IPMI must be configured and enabled on your monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address and port of your IPMI-enabled monitoring target.',
						self::DESCRIPTION_MARKDOWN_XPATH.'h4' => 'Enable IPMI checks on Zabbix server',
						self::DESCRIPTION_MARKDOWN_XPATH.'p[1]' => 'In the Zabbix server configuration'.
							' file (zabbix_server.conf), set the StartIPMIPollers parameter to a non-zero value.',
						self::DESCRIPTION_MARKDOWN_XPATH.'p[2]' => 'For more details, see IPMI checks'
					],
					'links' => [
						'IPMI checks' => 'https://www.zabbix.com/documentation/8.2/en/'.
							'manual/config/items/itemtypes/ipmi'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
							'maxlength' => 64,
							'aria-required' => 'true'
						],
						'id:ipmi_username' => [
							'maxlength' => 16
						],
						'id:ipmi_password' => [
							'maxlength' => 20
						]
					],
					'dropdowns' => [
						'name:ipmi_authtype' => [
							'options' => ['Default', 'None', 'MD2', 'MD5', 'Straight', 'OEM', 'RMCP+'],
							'value' => 'Default'
						],
						'name:ipmi_privilege' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_JMX,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'The template you selected ('.
							self::WIZARD_TEMPLATE_JMX.')'.
							' requires the Java Management Extensions (JMX) interface to be added to the host (TEST).',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[2]' => 'Note: JMX must be configured and enabled on your'.
							' monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address and port of your JMX-enabled monitoring target.',
						self::DESCRIPTION_MARKDOWN_XPATH.'h4' => 'Enable remote JMX monitoring',
						self::DESCRIPTION_MARKDOWN_XPATH.'p[1]' => '1. Install Java Gateway'.
							' on the same machine running Zabbix server by following the instructions'.
							' in Zabbix documentation',
						self::DESCRIPTION_MARKDOWN_XPATH.'p[2]' => '2. Configure your Java application'.
							' to support remote JMX monitoring. For example:',
						'xpath:.//pre' => "JAVA_OPTS=\"".
							"-Dcom.sun.management.jmxremote".
							" \\\n-Dcom.sun.management.jmxremote.local.only=false".
							" \\\n-Dcom.sun.management.jmxremote.port=<JMX port>".
							" \\\n-Dcom.sun.management.jmxremote.rmi.port=<JMX port>".
							" \\\n-Dcom.sun.management.jmxremote.authenticate=false".
							" \\\n-Dcom.sun.management.jmxremote.ssl=false".
							" \\\n-Djava.rmi.server.hostname=<JMX address>\"",
						self::DESCRIPTION_MARKDOWN_XPATH.'p[3]' => 'For more details, see'.
							' JMX monitoring'
					],
					'links' => [
						'Zabbix documentation' => 'https://www.zabbix.com/documentation/8.2/en/'.
							'manual/config/items/itemtypes/jmx_monitoring',
						'JMX monitoring' => 'https://www.zabbix.com/documentation/8.2/en/manual/concepts/java'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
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
						self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_AGENT,
						self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
						self::COMPLETED_STEP_XPATH.'[3]' => 'Install Zabbix agent',
						'class:progress-step-current' => 'Add host interface',
						self::PROGRESS_STEP_XPATH => 'Configure host',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'The template you selected ('.
							self::WIZARD_TEMPLATE_AGENT.')'.
							' requires the Agent interface to be added to the host (TEST).',
						self::FIRST_PARAGRAPH_SECTION_XPATH.'[2]' => 'Note: Agent must be configured and enabled on your'.
							' monitoring target.',
						'class:column-full' => 'Enter the IP/DNS address and port of'.
							' the Zabbix agent installed on your monitoring target.'
					],
					'inputs' => [
						'id:interfaces_0_address' => [
							'maxlength' => 255,
							'aria-required' => 'true'
						],
						'id:interfaces_0_port' => [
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
		// Open host interface step in Host Wizard.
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
						$protocol->getOptions()->asText()
				);
				$this->assertEquals('MD5', $protocol->getText());
			}
		}

		$this->checkStepLayout($dialog, $data['page_data']);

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
			// #5 Port is a macro.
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
			// #6 Negative port.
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
			// #7 Port below the minimum.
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
			// #8 Port above the maximum.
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
						'id:interfaces_0_port' => 'This value must be no greater than "32767".'
					]
				]
			],
			// #10 Minimum port.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '1024'
					]
				]
			],
			// #11 Maximum port and DNS name as address.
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
			// #12 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #13 Universal XSS payload in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => self::XSS_3
					]
				]
			],
			// #14 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => self::XSS_1
					]
				]
			],
			// #15 SQL injection in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\';UPDATE users SET username = \'NewAdmin\''.
							' WHERE username = \'Admin\'; -- \''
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
			// #20 Minimum values.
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
			// #21 Maximum values and DNS name as address.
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
			// #22 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #23 SNMPv1 with custom community.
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
			// #24 SNMPv3 - noAuthNoPriv with default values.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'submit_form' => true
				]
			],
			// #25 SNMPv3 - authPriv with all fields filled.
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
			// #26 Universal XSS payload in SNMP community.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_community' => self::XSS_3
					]
				]
			],
			// #27 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => self::XSS_1
					]
				]
			],
			// #28 SNMPv3 - XSS in context and security name.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_contextname' => self::XSS_1,
						'id:interfaces_0_details_securityname' => self::XSS_2
					]
				]
			],
			// #29 SNMPv3 - SQL injection in passphrases.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_authpassphrase' => '\';UPDATE users SET username=\'NewAdmin\''.
							' WHERE username=\'Admin\';--',
						'id:interfaces_0_details_privpassphrase' => '\' OR 1=1 -- -'
					]
				]
			],
			// #30 SNMPv3 - universal XSS payload in all text fields.
			[
				[
					'expected' => TEST_GOOD,
					'snmp_switch' => 'SNMPv3',
					'security_switch' => 'authPriv',
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_details_contextname' => self::XSS_3,
						'id:interfaces_0_details_securityname' => self::XSS_3,
						'id:interfaces_0_details_authpassphrase' => self::XSS_3,
						'id:interfaces_0_details_privpassphrase' => self::XSS_3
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
			// #7 Port is a macro.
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
			// #8 Inline errors displayed after leaving the fields, without submitting the form.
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
			// #9 Minimum port.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'fields' => [
						'id:interfaces_0_port' => '0'
					]
				]
			],
			// #10 Maximum port and DNS name as address.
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
			// #11 Default values.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true
				]
			],
			// #12 Universal XSS payload in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => self::XSS_3
					]
				]
			],
			// #13 Single quote attribute breaking XSS in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => self::XSS_1
					]
				]
			],
			// #14 SQL injection in address.
			[
				[
					'expected' => TEST_GOOD,
					'submit_form' => true,
					'check_back' => true,
					'fields' => [
						'id:interfaces_0_address' => '\';UPDATE users SET username = \'NewAdmin\''.
							' WHERE username = \'Admin\'; -- \''
					]
				]
			]
		];
	}

	public function getIPMIInterfaceValidationData() {
		return array_merge($this->getIPMIJMXInterfaceValidationData(), [
			// #15 Username and password with maximum length.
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
			// #16 XSS in username and password.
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
			// #17 SQL injection in username and password.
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

	public function getCancelPagePresenceData() {
		return [
			// #0 Welcome page.
			[
				[
					'expected' => TEST_BAD,
					'step' => 'welcome'
				]
			],
			// #1 Template selection page.
			[
				[
					'expected' => TEST_BAD,
					'step' => 'template'
				]
			],
			// #2 Host creation page.
			[
				[
					'step' => 'host',
					'heading' => 'Create or select a host'
				]
			],
			// #3 Interface page.
			[
				[
					'step' => 'interface',
					'heading' => 'Add host interface'
				]
			],
			// #4 Configure host page.
			[
				[
					'step' => 'configure',
					'heading' => 'Configure host(1/2)'
				]
			],
			// #5 Macros page.
			[
				[
					'step' => 'macros',
					'heading' => 'Configure host(2/2)'
				]
			],
			// #6 Submit page with the Create button.
			[
				[
					'step' => 'submit',
					'heading' => 'Configure host'
				]
			]
		];
	}

	/**
	 * @dataProvider getCancelPagePresenceData
	 */
	public function testFormHostWizard_Cancel($data) {
		if (CTestArrayHelper::get($data, 'expected') !== TEST_BAD) {
			$old_hash = CDBHelper::getHash(self::$hosts_sql);
		}

		$page_layout = [
			'tag:h1' => 'Cancel Host Wizard?',
			'xpath:.//p' => 'Your progress will be discarded and you will exit the Host Wizard.'.
				' Are you sure you want to cancel?'
		];

		$template = self::WIZARD_TEMPLATE;

		// Non-default templates should be used for submit and interface checks.
		if ($data['step'] === 'submit') {
			$template = self::WIZARD_TEMPLATE_EMPTY;
		}
		elseif ($data['step'] === 'interface') {
			$template = self::WIZARD_TEMPLATE_SNMP;
		}

		// Open the Host Wizard step and click Cancel to see the cancellation screen.
		$dialog = $this->selectWizardStep($data['step'], $template);
		$footer = $dialog->getFooter();
		$footer->query('button:Cancel')->one()->waitUntilClickable()->click();

		/*
		 * Check that Cancel page appears for correct steps. The cancel page shouldn't be displayed on welcome and
		 * template steps - the Host Wizard dialog should be closed instead.
		 */
		if (CTestArrayHelper::get($data, 'expected') === TEST_BAD) {
			$dialog->ensureNotPresent();
		}
		else {
			$this->checkStepLayout($dialog, $page_layout, ['Yes' => true, 'No' => true]);

			// Check the No button first, and check that the same step is displayed again.
			$footer->query('button:No')->one()->click();
			$heading = $dialog->query('tag:h1')->one()->waitUntilTextPresent($data['heading']);
			$this->assertEquals($data['heading'], $heading->getText());

			// Click Cancel again.
			$footer->query('button:Cancel')->one()->waitUntilClickable()->click();

			// Confirm the cancellation and check that the Host Wizard is closed.
			$footer->query('button:Yes')->one()->waitUntilClickable()->click();
			$dialog->ensureNotPresent();

			// Check that no new hosts appeared in the database.
			$this->assertEquals($old_hash, CDBHelper::getHash(self::$hosts_sql));
		}
	}

	public function testFormHostWizard_ConfigureHostLayout() {
		$data = [
			self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
			'class:progress-step-current' => 'Configure host',
			'tag:h1' => 'Configure host(1/2)',
			self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'The template you selected ('.self::WIZARD_TEMPLATE.')'.
				' requires additional configuration.',
			'xpath:.//div[@class="js-readme"]' => self::README_TEST
		];

		$dialog = $this->selectWizardStep('configure');
		$this->checkStepLayout($dialog, $data);
	}

	public function testFormHostWizard_ConfigureMacrosLayout() {
		$data = [
			self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE,
			self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
			'class:progress-step-current' => 'Configure host',
			'tag:h1' => 'Configure host(2/2)',
			self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'To complete the setup, configure the following variables (host macros).'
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
				'type' => 'text'
			],
			[
				'index' => 1,
				'macro' => self::MACRO_TEXTBOX_REQUIRED,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Textbox - required',
				'description' => 'Textbox macro required',
				'required' => true,
				'type' => 'text'
			],
			[
				'index' => 2,
				'macro' => self::MACRO_TEXTBOX_REQUIRED_SECRET,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_SECRET,
				'label' => 'Secret macro',
				'description' => 'Textbox secret macro required',
				'required' => true,
				'type' => 'secret'
			],
			[
				'index' => 3,
				'macro' => self::MACRO_TEXTBOX_VAULT,
				'macro_type' => ZBX_MACRO_TYPE_VAULT,
				'value' => 'test:test',
				'label' => 'Vault macro',
				'required' => true,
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
				'description' => 'List macro',
				'type' => 'list'
			],
			[
				'index' => 6,
				'macro' => self::MACRO_REGEX,
				'value' => '',
				'macro_type' => ZBX_MACRO_TYPE_TEXT,
				'label' => 'Regex',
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
				'type' => 'secret'
			]
		];

		// Open Host Wizard step with macros and get the element.
		$dialog = $this->selectWizardStep('macros');
		$form = $dialog->asForm();
		$this->checkStepLayout($dialog, $data);

		$text_area_attributes = [
			'placeholder' => 'value',
			'maxlength' => 2048,
			'spellcheck' => 'false'
		];

		// Check created macros and related layout.
		foreach ($macros as $parameters) {
			/*
			 * For checking the label - div position index is used. In the host wizard form it is not same as the macro
			 * index, and can be calculated as 2 x Macro index + 1.
			 */
			$label_index = 1 + 2 * $parameters['index'];

			// Check labels, macro names, description.
			$label = $form->query(self::MACRO_SECTION_TWO_XPATH.'['.$label_index.']/label')->one();
			$this->assertEquals($parameters['label'], $label->getText());

			// Check the presence of required parameter.
			$this->assertEquals(CTestArrayHelper::get($parameters, 'required', false), $label->hasClass('form-label-asterisk'));

			$this->assertEquals('Macro: '.$parameters['macro'],
					$form->query(self::MACRO_SECTION_TWO_XPATH.'['.($label_index + 1).']/div[1]')->one()->getText()
			);
			$this->assertEquals($parameters['description'],
					$form->query(self::MACRO_SECTION_TWO_XPATH.'['.($label_index + 1).']/div[2]')->one()->getText()
			);

			// Check values and titles for list macro and other macros.
			if ($parameters['type'] === 'list') {
				foreach ([0, 1] as $index) {
					$this->assertEquals($parameters['value_'.$index],
							$form->query('id:macros_'.$parameters['index'].'_value_'.$index)->one()->getValue()
					);
					$this->assertEquals($parameters['title_'.$index],
							$form->query('xpath:.//ul[@id="macros__value"]/li['.($index + 1).']')->one()->getText()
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
						self::MACRO_SECTION_TWO_XPATH.'[3]/span' => 'This field cannot be empty.',
						self::MACRO_SECTION_TWO_XPATH.'[5]/span' => 'This field cannot be empty.'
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
						self::MACRO_SECTION_TWO_XPATH.'[3]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #2 Inline validation triggered twice (reproducible with additional clicks on required fields).
			[
				[
					'expected' => TEST_BAD,
					'click' => true,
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
							'index' => 0, // Text macro.
							'value' => 'test'
						],
						[
							'index' => 1, // Required textbox macro.
							'value' => ''
						]
					],
					'inline_errors' => [
						self::MACRO_SECTION_TWO_XPATH.'[3]/span' => 'This field cannot be empty.',
						self::MACRO_SECTION_TWO_XPATH.'[5]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #3 Empty secret required macro.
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
						self::MACRO_SECTION_TWO_XPATH.'[5]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #4 Empty vault required macro.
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
						self::MACRO_SECTION_TWO_XPATH.'[7]/span' => 'This field cannot be empty.'
					]
				]
			],
			// #5 Value not matching regex - text macro.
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
						self::MACRO_SECTION_TWO_XPATH.'[13]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #6 Value not matching regex - secret macro.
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
						self::MACRO_SECTION_TWO_XPATH.'[15]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #7 Several inline errors before submitting the form.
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
						self::MACRO_SECTION_TWO_XPATH.'[3]/span' => 'This field cannot be empty.',
						self::MACRO_SECTION_TWO_XPATH.'[5]/span' => 'This field cannot be empty.',
						self::MACRO_SECTION_TWO_XPATH.'[7]/span' => 'This field cannot be empty.',
						self::MACRO_SECTION_TWO_XPATH.'[13]/span' => 'This value does not match pattern.',
						self::MACRO_SECTION_TWO_XPATH.'[15]/span' => 'This value does not match pattern.'
					]
				]
			],
			// #8 Only mandatory macros filled.
			[
				[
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
			// #9 All values.
			[
				[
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
			// #10 Invalid vault macro value.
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
//						self::MACRO_SECTION_TWO_XPATH.'[7]/span' => 'Value: Incorrect syntax near "test".'
//					]
//				]
//			]
		];
	}

	/**
	 * @dataProvider getMacroValidationData
	 */
	public function testFormHostWizard_MacroInlineValidation($data) {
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
		if (CTestArrayHelper::get($data, 'expected') === TEST_BAD) {
			foreach ($data['inline_errors'] as $xpath => $error) {
				$this->assertEquals($error, $form->query($xpath)->one()->getText());
			}
			$this->assertFalse($dialog->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed.
		else {
			$paragraph = $dialog->query(self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]')->one();
			$paragraph->waitUntilTextPresent('Click Create to complete the setup.');
			$this->assertEquals('Click Create to complete the setup.', $paragraph->getText());
		}
	}

	public function testFormHostWizard_CreateLayout() {
		$data = [
			self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_EMPTY,
			self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\nTEST (new)",
			'class:progress-step-current' => 'Configure host',
			'tag:h1' => 'Configure host',
			self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]' => 'Click Create to complete the setup.'
		];

		$dialog = $this->selectWizardStep('submit', self::WIZARD_TEMPLATE_EMPTY);
		$this->checkStepLayout($dialog, $data, ['Cancel' => true, 'Back' => true, 'Create' => true]);
	}

	public function testFormHostWizard_CompleteLayout() {
		$host = 'Host created by Host Wizard';
		$data = [
			self::COMPLETED_STEP_XPATH.'[1]' => "Select a template:\n".self::WIZARD_TEMPLATE_EMPTY,
			self::COMPLETED_STEP_XPATH.'[2]' => "Create or select a host:\n".$host,
			self::COMPLETED_STEP_XPATH.'[3]' => 'Configure host',
			'tag:h1' => 'Configuration complete',
			self::FIRST_PARAGRAPH_SECTION_XPATH => 'Click Finish to navigate to the Latest data section'.
				' and view the most recent data for your host ('.$host.').'
		];

		$dialog = $this->selectWizardStep('submit', self::WIZARD_TEMPLATE_EMPTY, $host, 'Zabbix servers');
		$footer = $dialog->getFooter();

		// Create the host and wait for the last step.
		$footer->query('button:Create')->one()->click();
		$dialog->query('tag:h1')->one()->waitUntilTextPresent('Configuration complete');
		$this->assertMessage(TEST_GOOD, 'Host added successfully');

		// It is not possible to return or cancel after the host is created.
		$this->checkStepLayout($dialog, $data, ['Cancel' => false, 'Back' => false, 'Finish' => true]);

		// Check that no step is marked as current anymore.
		$this->assertFalse($dialog->query('class:progress-step-current')->one(false)->isValid());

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

		// Move focus out of the last filled field to trigger the inline validation.
		$this->page->removeFocus();

		/*
		 * Inline validation of an invalid value disables the Next button, so the form is submitted only
		 * if the button is still enabled.
		 */
		if (array_key_exists('submit_form', $data)) {
			$next = $dialog->getFooter()->query('button:Next')->one();

			if ($next->isEnabled()) {
				$next->click();
			}
		}

		// Check inline errors.
		if ($data['expected'] === TEST_BAD) {
			$this->assertInlineError($dialog->asForm(), $data['inline_errors']);

			// Check that there are no other inline errors.
			$this->assertEquals(count($data['inline_errors']), $dialog->query('xpath:.//span[@class="error"]')->all()->count());
			$this->assertFalse($dialog->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed.
		else {
			$current_step = $dialog->query('class:progress-step-current')->one();
			$current_step->waitUntilTextPresent('Configure host');
			$this->assertFalse($this->page->isAlertPresent());

			// Return to the interface step and check that the entered values are displayed as plain text.
			if (array_key_exists('check_back', $data)) {
				$dialog->getFooter()->query('button:Back')->one()->click();
				$current_step->waitUntilTextPresent('Add host interface');
				$this->assertFalse($this->page->isAlertPresent());

				foreach ($data['fields'] as $field => $value) {
					$this->assertEquals($value, $dialog->query($field)->one()->getValue());
				}
			}
		}
	}

	/**
	 * Check texts on the current Host Wizard step, footer buttons and close button.
	 *
	 * @param COverlayDialogElement		$dialog		Host Wizard dialog
	 * @param array						$texts      selector => expected text
	 * @param array						$buttons	button label => true if button is clickable, false if hidden or disabled
	 */
	protected function checkStepLayout($dialog, $texts, $buttons = ['Cancel' => true, 'Back' => true, 'Next' => true]) {
		foreach ($texts as $selector => $text) {
			$this->assertEquals($text, $dialog->query($selector)->one()->getText());
		}

		foreach ($buttons as $button => $clickable) {
			$this->assertEquals($clickable, $dialog->getFooter()->query('button', $button)->one()->isClickable());
		}

		$this->assertTrue($dialog->query('class:btn-overlay-close')->one()->isClickable());
	}

	/**
	 * Open Host Wizard, proceed to specific step and return COverlayDialog element.
	 *
	 * @param string	$step		welcome, template, host, host_group, install_agent, interface, configure, macros, submit
	 * @param string	$template	name of the template to select
	 * @param string	$host		name of the host
	 * @param string	$host_group	name of the host group
	 * @param boolean	$agent		true, if "Install Zabbix agent" step should be skipped (agent templates)
	 * @param string	$hostid		ID of the existing host to open Host Wizard for
	 *
	 * @return COverlayDialogElement
	 */
	protected function selectWizardStep($step, $template = self::WIZARD_TEMPLATE, $host = 'TEST', $host_group = 'TEST',
			$agent = false, $hostid = null) {
		// Host Wizard for an existing host is opened from the host context menu, the same URL is used here.
		if ($hostid !== null) {
			$this->page->login()->open('zabbix.php?action=popup&popup=host.wizard.edit&hostid='.$hostid)->waitUntilReady();
		}
		else {
			$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
			$this->query('button:Host Wizard')->one()->click();
		}

		$dialog = COverlayDialogElement::find()->waitUntilReady()->one();

		if ($step === 'welcome') {
			return $dialog;
		}

		$next_button = $dialog->getFooter()->query('button:Next')->one();
		$next_button->click();

		/*
		 * Select the template and proceed to "Create or select a host" step.
		 * Step "host" has no separate handling - the function stops here and returns the host creation step.
		 */
		if ($step !== 'template') {
			$form = $dialog->asForm();
			$form->getField('id:template_search_query')->fill($template);

			// Search also matches template tags, so select the template card by its exact name.
			$form->query('xpath:.//label[@title='.CXPathHelper::escapeQuotes($template).']')->one()->click();
			$next_button->click();
		}

		$current_step = $dialog->query('class:progress-step-current')->one();

		// Fill only host name to check the host group field state for a new host.
		if ($step === 'host_group') {
			$form->query('xpath:.//div[@id="host"]/..')->asMultiselect()->one()->fill($host);

			// Wait for progress step to be updated with the host name.
			$current_step->waitUntilTextPresent($host);
		}

		if (in_array($step, ['install_agent', 'interface', 'configure', 'macros', 'submit'])) {
			$form->query('xpath:.//div[@id="host"]/..')->asMultiselect()->one()->fill($host);
			$form->query('xpath:.//div[@id="groups_"]/..')->asMultiselect()->one()->fill($host_group);
			$next_button->click();

			// Wait for step to change to stabilize the test.
			$current_step->waitUntilTextNotPresent('Create or select a host');
		}

		if ($agent === true) {
			$next_button->click();

			// Wait for step to change to stabilize the test.
			$current_step->waitUntilTextNotPresent('Install Zabbix agent');
		}

		if ($step === 'macros' || $step === 'submit') {
			$next_button->click();

			// Wait for the macros page to be displayed before proceeding.
			$dialog->query('tag:h1')->one()->waitUntilTextPresent('Configure host(2/2)');
		}

		if ($step === 'submit') {
			$next_button->click();

			// Wait for the final configuration page to be displayed.
			$dialog->query(self::FIRST_PARAGRAPH_SECTION_XPATH.'[1]')->one()
					->waitUntilTextPresent('Click Create to complete the setup.');
		}

		return $dialog;
	}
}
