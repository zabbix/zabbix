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
	const WIZARD_TEMPLATE_EMPTY = 'EMPTY';
	const README_TEST = 'Readme test for Host Wizard';
	const MACRO_NOT_USED = '{$NOT_USED}';
	const MACRO_TEXTBOX = '{$TEXTBOX}';
	const MACRO_TEXTBOX_REQUIRED = '{$TEXTBOX_REQUIRED}';
	const MACRO_TEXTBOX_REQUIRED_SECRET = '{$TEXTBOX_REQUIRED_SECRET}';
	const MACRO_TEXTBOX_VAULT = '{$TEXTBOX_VAULT}';
	const MACRO_LIST = '{$LIST}';
//	const MACRO_LIST_REQUIRED = '{$LIST_REQUIRED}';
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
							'section_name' => self::SECTION_1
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
			],
			[
				'host' => self::WIZARD_TEMPLATE_EMPTY,
				'wizard_ready' => 1,
				'readme' => self::README_TEST,
				'groups' => [
					[
							'groupid' => 1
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
			'xpath:.//div[1]/div[@class="progress"]/div[@class="progress-step progress-step-current"]' => 'Select a template',
			'xpath:.//div/section[1]/div/div/h1' => 'Select a template',
			'xpath:.//div/section[1]/div/div/p[1]' => 'A template is a set of predefined configurations (metrics to be'.
				' collected, conditions for generating alerts, etc.) designed for your monitoring target.'
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Welcome.
		$welcome_dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$welcome_dialog->getFooter()->query('button:Next')->one()->click();

		// Template selection.
		$dialog_template = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_template = $dialog_template->asForm();

		// Check main text.
		foreach ($data as $selector => $label) {
			$this->assertEquals($label, $dialog_template->query($selector)->one()->getText());
		}

		// Check search field.
		$attribute = [
			'maxlength' => 255,
			'placeholder' => "Apache, AWS, MySQL, etc."
		];

		foreach ($attribute as $name => $value) {
			$this->assertEquals($value, $dialog_template->query('xpath:.//input[@id="template_search_query"]')
					->one()->getAttribute($name)
			);
		}

		// Check radio buttons.
		$radio = [
			'id:data_collection' => ['All', 'Agent-based', 'Agentless'],
			'id:agent_mode' => ['All', 'Active', 'Passive']
		];

		foreach ($radio as $xpath => $values) {
			$radio_button = $dialog_template->query($xpath)->one()->asSegmentedRadio();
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
			$hintbox_element = $dialog_template->query($xpath)->one();
			$this->assertEquals($text, $hintbox_element->getAttribute('data-hintbox-html'));
			$this->assertTrue($hintbox_element->isClickable());
		}
	}

	public function testFormHostWizard_CancelLayout() {
		$data = [
			'xpath:.//div/section[1]/div/div/h1' => 'Cancel Host Wizard?',
			'xpath:.//div/section[1]/div/div/p[1]' => 'Your progress will be discarded and you will exit the'.
				' Host Wizard. Are you sure you want to cancel?',
		];

		$this->page->login()->open('zabbix.php?action=host.list')->waitUntilReady();
		$this->query('button:Host Wizard')->one()->click();

		// Welcome.
		$welcome_dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$welcome_dialog->getFooter()->query('button:Next')->one()->click();

		// Template selection.
		$dialog_template = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_template = $dialog_template->asForm();
		$form_template->getField('id:template_search_query')->fill('Wizard');
		$form_template->query('class:radio-card-label')->one()->click();
		$dialog_template->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Host creation.
		$dialog_host = COverlayDialogElement::find()->waitUntilReady()->one();
		$dialog_host->getFooter()->query('button:Cancel')->one()->waitUntilClickable()->click();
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
		$data_layout_1 = [
			'xpath:.//div[1]/div[@class="progress"]/div[@class="progress-step progress-step-current"]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configure host(1/2)',
			'xpath:.//div/section[1]/div/div/p[1]' => 'The template you selected (HOST WIZARD) requires additional configuration.',
			'xpath:.//div[@class="js-readme"]' => self::README_TEST
		];
		$data_layout_2 = [
			'xpath:.//div[1]/div[@class="progress"]/div[@class="progress-step progress-step-current"]' => 'Configure host',
			'xpath:.//div/section[1]/div/div/h1' => 'Configure host(2/2)',
			'xpath:.//div/section[1]/div/div/p[1]' => 'To complete the setup, configure the following variables (host macros).'
		];

		// Macros data for the test template.
		$macros_data = [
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
		// Welcome.
		$welcome_dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$welcome_dialog->getFooter()->query('button:Next')->one()->click();

		// Template selection.
		$dialog_template = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_template = $dialog_template->asForm();
		$form_template->getField('id:template_search_query')->fill('Wizard');
		$form_template->query('class:radio-card-label')->one()->click();
		$dialog_template->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Host creation.
		$dialog_host = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_host = $dialog_host->asForm();
		$form_host->query('xpath:.//div/section[2]/div/div[1]/div[1]')->asMultiselect()->one()->fill('TEST');
		$form_host->query('xpath:.//div/section[2]/div/div[2]/div[1]')->asMultiselect()->one()->fill('TEST');
		$dialog_host->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Configure host #1.
		$dialog_configure = COverlayDialogElement::find()->waitUntilReady()->one();

		// Wait till previous step is not displayed, to stabilize test.
		$dialog_configure->query('xpath:.//div[1]/div[@class="progress"]/div[@class="progress-step progress-step-current"]')
			->one()->waitUntilTextNotPresent('Create or select a host');

		// Check the text in configure form.
		foreach ($data_layout_1 as $selector => $label) {
			$this->assertEquals($label, $dialog_configure->query($selector)->one()->getText());
		}

		// Check the buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog_configure->query('button', $button)->one()->isClickable());
		}

		$dialog_configure->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Macros.
		$dialog_macros = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_macro = $dialog_macros->asForm();

		// Check text in the form.
		foreach ($data_layout_2 as $selector => $label) {
			$this->assertEquals($label, $dialog_macros->query($selector)->one()->getText());
		}

		// Check buttons.
		foreach (['Cancel', 'Back', 'Next'] as $button) {
			$this->assertTrue($dialog_macros->query('button', $button)->one()->isClickable());
		}

		// Attributes to check for text: maxlength 2048, placeholder - value, spellchek = false,
		$text_area_attributes = [
			'placeholder' => 'value',
			'maxlength' => 2048,
			'spellcheck' => 'false'
		];

		// Check created macros and related layout.
		foreach ($macros_data as $parameters) {
			// Check labels, macro names, description.
			$label_index = 1 + 2*$parameters['index'];
			$this->assertEquals($parameters['label'],
					$form_macro->query('xpath:.//div/section[2]/div/div/div['.$label_index.']/label')->one()->getText()
			);
			// Check the presence of required parameter.
			$this->assertEquals($parameters['required'],
					$form_macro->query('xpath:.//div/section[2]/div/div/div['.$label_index.']/label')->one()
					->getAttribute('class')
			);

			$this->assertEquals('Macro: '.$parameters['macro'],
					$form_macro->query('xpath:.//div/section[2]/div/div/div['.($label_index+1).']/div[1]')->one()->getText()
			);
			$this->assertEquals($parameters['description'],
					$form_macro->query('xpath:.//div/section[2]/div/div/div['.($label_index+1).']/div[2]')->one()->getText()
			);

			// Check values and titles for list macro and other macros.
			if ($parameters['type'] === 'list') {
				foreach ([0, 1] as $i) {
					$this->assertEquals($parameters['value_'.$i],
							$form_macro->query('id:macros_'.$parameters['index'].'_value_'.$i)->one()->getValue()
					);
					$this->assertEquals($parameters['title_'.$i],
							$form_macro->query('xpath:.//ul[@id="macros__value"]/li['.($i+1).']')->one()->getText()
					);
				}
			}
			else {
				$this->assertEquals($parameters['value'], $form_macro->query('id:macros_'.$parameters['index'].'_value')
						->one()->getValue()
				);
			}

			// Check attributes for text macros.
			if ($parameters['type'] === 'text') {
				foreach($text_area_attributes as $attribute => $value) {
					$this->assertEquals($value, $form_macro->query('id:macros_'.$parameters['index'].'_value')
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
			],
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
		// Welcome.
		$welcome_dialog = COverlayDialogElement::find()->waitUntilReady()->one();
		$welcome_dialog->getFooter()->query('button:Next')->one()->click();

		// Template selection.
		$dialog_template = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_template = $dialog_template->asForm();
		$form_template->getField('id:template_search_query')->fill('Wizard');
		$form_template->query('class:radio-card-label')->one()->click();
		$dialog_template->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Host creation.
		$dialog_host = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_host = $dialog_host->asForm();
		$form_host->query('xpath:.//div/section[2]/div/div[1]/div[1]')->asMultiselect()->one()->fill('TEST');
		$form_host->query('xpath:.//div/section[2]/div/div[2]/div[1]')->asMultiselect()->one()->fill('TEST');
		$dialog_host->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Configure host #1.
		$dialog_configure = COverlayDialogElement::find()->waitUntilReady()->one();
		$dialog_configure->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();

		// Macros.
		$dialog_macros = COverlayDialogElement::find()->waitUntilReady()->one();
		$form_macro = $dialog_macros->asForm();

		// Fill the macro fields.
		if (array_key_exists('macros', $data)) {
			foreach ($data['macros'] as $macro) {
				$form_macro->query('id:macros_'.$macro['index'].'_value')->one()->fill($macro['value']);
			}
		}

		if (array_key_exists('submit_form', $data)) {
			$dialog_macros->getFooter()->query('button:Next')->one()->waitUntilClickable()->click();
		}

		// Check inline errors.
		if ($data['expected'] === TEST_BAD) {
			foreach ($data['inline_errors'] as $xpath => $error) {
				$this->assertEquals($error, $form_macro->query($xpath)->one()->getText());
			}
			$this->assertFalse($dialog_macros->getFooter()->query('button:Next')->one()->isClickable());
		}
		// Check that in positive test case - next page is displayed.
		else {
			$this->assertEquals('Click Create to complete the setup.', COverlayDialogElement::find()->one()
					->query('xpath:.//div/section[1]/div/div/p[1]')->one()->getText()
			);
		}
	}
}
