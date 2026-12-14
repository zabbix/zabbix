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
require_once __DIR__.'/../behaviors/CMessageBehavior.php';

use Facebook\WebDriver\Exception\ElementNotInteractableException;

/**
 * @backup media_type
 *
 * @onBefore prepareWebhookData
 */
class testFormAdministrationMediaTypeWebhook extends CWebTest {

	const REFERENCE_WEBHOOK = 'Reference webhook';
	const VALIDATION_WEBHOOK = 'Validation webhook';
	const DELETE_WEBHOOK = 'Webhook to delete';

	/**
	 * Attach MessageBehavior to the test.
	 *
	 * @return array
	 */
	public function getBehaviors() {
		return ['class' => CMessageBehavior::class];
	}

	// SQL query to get media_type and media_type_param tables to compare hash values.
	protected $sql = 'SELECT * FROM media_type mt LEFT JOIN media_type_param mtp ON mt.mediatypeid=mtp.mediatypeid'.
		' ORDER BY mt.mediatypeid, mtp.mediatype_paramid, mtp.name';

	public function prepareWebhookData() {
		// Default parameters of a new webhook media type.
		$parameters = [
			['name' => 'URL'],
			['name' => 'To', 'value' => '{ALERT.SENDTO}'],
			['name' => 'Subject', 'value' => '{ALERT.SUBJECT}'],
			['name' => 'Message', 'value' => '{ALERT.MESSAGE}'],
			['name' => 'HTTPProxy']
		];

		CDataHelper::call('mediatype.create', [
			[
				'type' => MEDIA_TYPE_WEBHOOK,
				'name' => self::REFERENCE_WEBHOOK,
				'status' => MEDIA_TYPE_STATUS_ACTIVE,
				'script' => 'return 0;',
				'description' => 'Reference webhook media type',
				'parameters' => $parameters
			],
			[
				'type' => MEDIA_TYPE_WEBHOOK,
				'name' => self::VALIDATION_WEBHOOK,
				'status' => MEDIA_TYPE_STATUS_ACTIVE,
				'script' => 'return 0;',
				'description' => 'Reference webhook media type for validation tests',
				'parameters' => $parameters
			],
			[
				'type' => MEDIA_TYPE_WEBHOOK,
				'name' => self::DELETE_WEBHOOK,
				'status' => MEDIA_TYPE_STATUS_ACTIVE,
				'script' => 'return 0;',
				'description' => 'Webhook media type to be deleted',
				'parameters' => [
					['name' => 'Parameter name to be deleted', 'value' => 'Parameter value to be deleted'],
					['name' => '2nd parameter name to be deleted', 'value' => '2nd parameter value to be deleted']
				]
			]
		]);
	}

	public function getValidationWebhookData() {
		return [
			// #0 Attempt to add a webhook media type with default values and only space in script field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with default fields',
						'Type' => 'Webhook',
						'Script' => ' '
					],
					'inline_errors' => [
						'Script' => 'This field cannot be empty.'
					]
				]
			],
			// #1 Attempt to add a webhook media type with a name that is already taken.
			[
				[
					'fields' => [
						'Name' => 'Email',
						'Type' => 'Webhook',
						'Script' => 'occupied name webhook'
					],
					'inline_errors' => [
						'Name' => 'This object already exists.'
					]
				]
			],
			// #2 Attempt to add a webhook media type with a blank name.
			[
				[
					'fields' => [
						'Name' => '',
						'Type' => 'Webhook',
						'Script' => 'blank name webhook'
					],
					'inline_errors' => [
						'Name' => 'This field cannot be empty.'
					]
				]
			],
			// #3 Attempt to add a webhook with a blank parameter name.
			[
				[
					'fields' => [
						'Name' => 'Webhook with blank parameter name',
						'Type' => 'Webhook',
						'Script' => 'blank parameter name webhook'
					],
					'parameters' => [
						[
							'Name' => '',
							'Value' => '{BLANK.NAME}'
						]
					],
					'inline_errors' => [
						'name:parameters_webhook[5][name]' => 'This field cannot be empty.'
					]
				]
			],
			// #4 Attempt to add a webhook without specifying the script field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with empty script field',
						'Type' => 'Webhook'
					],
					'inline_errors' => [
						'Script' => 'This field cannot be empty.'
					]
				]
			],
			// #5 Attempt to add a webhook with timeout equal to zero.
			[
				[
					'fields' => [
						'Name' => 'Webhook with zero timeout',
						'Type' => 'Webhook',
						'Script' => 'Zero timeout',
						'Timeout' => '0'
					],
					'inline_errors' => [
						'Timeout' => 'Value must be between 1s and 60s (1m).'
					]
				]
			],
			// #6 Attempt to add a webhook with too large timeout.
			[
				[
					'fields' => [
						'Name' => 'Webhook with too large timeout',
						'Type' => 'Webhook',
						'Script' => 'Large timeout',
						'Timeout' => '61s'
					],
					'inline_errors' => [
						'Timeout' => 'Value must be between 1s and 60s (1m).'
					]
				]
			],
			// #7 Attempt to add a webhook with too large timeout #2.
			[
				[
					'fields' => [
						'Name' => 'Webhook with too large timeout',
						'Type' => 'Webhook',
						'Script' => 'Large timeout',
						'Timeout' => '2m'
					],
					'inline_errors' => [
						'Timeout' => 'Value must be between 1s and 60s (1m).'
					]
				]
			],
			// #8 Attempt to add a webhook with a string in the timeout field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with too large timeout',
						'Type' => 'Webhook',
						'Script' => 'String in timeout',
						'Timeout' => '30seconds'
					],
					'inline_errors' => [
						'Timeout' => 'A time unit is expected.'
					]
				]
			],
			// #9 Attempt to add a webhook with empty menu entry name.
			[
				[
					'fields' => [
						'Name' => 'Webhook with empty menu entry name',
						'Type' => 'Webhook',
						'Script' => 'Empty menu entry name',
						'Include event menu entry' => true,
						'Menu entry URL' => 'https://zabbix.com/{EVENT.TAGS."Returned value"}'
					],
					'inline_errors' => [
						'Menu entry name' => 'This field cannot be empty.'
					]
				]
			],
			// #10 Attempt to add a webhook with empty menu entry URL.
			[
				[
					'fields' => [
						'Name' => 'Webhook with empty menu entry URL',
						'Type' => 'Webhook',
						'Script' => 'Empty menu entry URL',
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS."Returned tag"}'
					],
					'inline_errors' => [
						'Menu entry URL' => 'This field cannot be empty.'
					]
				]
			],
			// #11 Attempt to add a webhook with empty Attempts field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with empty attempts field',
						'Type' => 'Webhook',
						'Script' => 'Empty attempts field'
					],
					'options' => [
						'Attempts' => ''
					],
					'inline_errors' => [
						'Attempts' => 'Value must be greater than or equal to 1.'
					]
				]
			],
			// #12 Attempt to add a webhook with 0 in Attempts field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with 0 in attempts field',
						'Type' => 'Webhook',
						'Script' => 'Zero Attempts'
					],
					'options' => [
						'Attempts' => '0'
					],
					'inline_errors' => [
						'Attempts' => 'Value must be greater than or equal to 1.'
					]
				]
			],
			// #13 Attempt to add a webhook with too many Attempts.
			[
				[
					'fields' => [
						'Name' => 'Webhook with too many attempts',
						'Type' => 'Webhook',
						'Script' => 'Too many Attempts'
					],
					'options' => [
						'Attempts' => '101'
					],
					'inline_errors' => [
						'Attempts' => 'Value must be less than or equal to 100.'
					]
				]
			],
			// #14 Attempt to add a webhook with empty Attempt interval field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with an empty Attempt interval',
						'Type' => 'Webhook',
						'Script' => 'Empty attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => ''
					],
					'inline_errors' => [
						'Attempt interval' => 'This field cannot be empty.'
					]
				]
			],
			// #15 Attempt to add a webhook with Attempt interval out of range.
			[
				[
					'fields' => [
						'Name' => 'Webhook with Attempt interval out of range',
						'Type' => 'Webhook',
						'Script' => 'Out of range attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '3601'
					],
					'inline_errors' => [
						'Attempt interval' => 'Value must be between 0 and 3600s (1h).'
					]
				]
			],
			// #16 Attempt to add a webhook with custom concurrent sessions number out of range.
			[
				[
					'fields' => [
						'Name' => 'Webhook with Attempt interval out of range',
						'Type' => 'Webhook',
						'Script' => 'Out of range attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '5'
					],
					'concurrent_sessions' => [
						'Custom' => '101'
					],
					'inline_errors' => [
						'id:maxsessions' => 'Value must be less than or equal to 100.'
					]
				]
			],
			// #17 Adding a parameter with a blank name to the media type.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'blank parameter name webhook'
					],
					'parameters' => [
						[
							'action' => USER_ACTION_UPDATE,
							'index' => 1,
							'Name' => '',
							'Value' => '{BLANK.NAME}'
						]
					],
					'inline_errors' => [
						'name:parameters_webhook[1][name]' => 'This field cannot be empty.'
					]
				]
			],
			// #18. Removing the value of field script.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => ''
					],
					'inline_errors' => [
						'Script' => 'This field cannot be empty.'
					]
				]
			],
			// #19. Changing the value of timeout field to zero.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Zero timeout',
						'Timeout' => '0'
					],
					'inline_errors' => [
						'Timeout' => 'Value must be between 1s and 60s (1m).'
					]
				]
			],
			// #20. Increasing timeout too high.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Large timeout',
						'Timeout' => '3d'
					],
					'inline_errors' => [
						'Timeout' => 'Value must be between 1s and 60s (1m).'
					]
				]
			],
			// #21 Changing value of field timeout to a string
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'String in timeout',
						'Timeout' => '1minute'
					],
					'inline_errors' => [
						'Timeout' => 'A time unit is expected.'
					]
				]
			],
			// #22 Add a menu entry URL without a menu entry name.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Empty menu entry name',
						'Include event menu entry' => true,
						'Menu entry URL' => '{EVENT.TAGS.Address}'
					],
					'inline_errors' => [
						'Menu entry name' => 'This field cannot be empty.'
					]
				]
			],
			// #23 Add a menu entry name without a menu entry URL.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Empty menu entry URL',
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS."Returned tag"}'
					],
					'inline_errors' => [
						'Menu entry URL' => 'This field cannot be empty.'
					]
				]
			],
			// #24 Remove the value of the attempts field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Empty attempts field'
					],
					'options' => [
						'Attempts' => ''
					],
					'inline_errors' => [
						'Attempts' => 'Value must be greater than or equal to 1.'
					]
				]
			],
			// #25 Set the value of Attempts field to 0.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Zero Attempts'
					],
					'options' => [
						'Attempts' => '0'
					],
					'inline_errors' => [
						'Attempts' => 'Value must be greater than or equal to 1.'
					]
				]
			],
			// #26 Set the value of Attempts field too high.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Too many Attempts'
					],
					'options' => [
						'Attempts' => '101'
					],
					'inline_errors' => [
						'Attempts' => 'Value must be less than or equal to 100.'
					]
				]
			],
			// #27 Set the value of Attempts field to some string.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'attempts in string format'
					],
					'options' => [
						'Attempts' => 'five'
					],
					'inline_errors' => [
						'Attempts' => 'Value must be greater than or equal to 1.'
					]
				]
			],
			// #28 Remove the value of the attempt interval field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Empty attempt interval'
					],
					'options' => [
						'Attempts' => '1',
						'Attempt interval' => ''
					],
					'inline_errors' => [
						'Attempt interval' => 'This field cannot be empty.'
					]
				]
			],
			// #29 Set a value of the attempt interval that is out of range.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Out of range attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '3601'
					],
					'inline_errors' => [
						'Attempt interval' => 'Value must be between 0 and 3600s (1h).'
					]
				]
			],
			// #30 Set a string value in the attempt interval field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'String in attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '10seconds'
					],
					'inline_errors' => [
						'Attempt interval' => 'A time unit is expected.'
					]
				]
			],
			// #31 Removing the name of a webhook media type.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => '',
						'Type' => 'Webhook',
						'Script' => 'blank name webhook'
					],
					'inline_errors' => [
						'Name' => 'This field cannot be empty.'
					]
				]
			],
			// #32 Changing the name of a webhook media type to a name that is already taken.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => 'Email',
						'Type' => 'Webhook',
						'Script' => 'blank name webhook'
					],
					'inline_errors' => [
						'Name' => 'This object already exists.'
					]
				]
			],
			// #33 Attempt to add a webhook with milliseconds in the timeout field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with milliseconds in the timeout',
						'Type' => 'Webhook',
						'Script' => 'Milliseconds in timeout',
						'Timeout' => '30000ms'
					],
					'inline_errors' => [
						'Timeout' => 'A time unit is expected.'
					]
				]
			],
			// #34 Attempt to add a webhook with microseconds in the timeout field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with microseconds in the timeout',
						'Type' => 'Webhook',
						'Script' => 'Microseconds in timeout',
						'Timeout' => '30000000us'
					],
					'inline_errors' => [
						'Timeout' => 'A time unit is expected.'
					]
				]
			],
			// #35 Attempt to add a webhook with nanoseconds in the timeout field.
			[
				[
					'fields' => [
						'Name' => 'Webhook with nanoseconds in the timeout',
						'Type' => 'Webhook',
						'Script' => 'Nanoseconds in timeout',
						'Timeout' => '30000000000ns'
					],
					'inline_errors' => [
						'Timeout' => 'A time unit is expected.'
					]
				]
			],
			// #36 Set a milliseconds in the attempt interval field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Milliseconds in attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '10000ms'
					],
					'inline_errors' => [
						'Attempt interval' => 'A time unit is expected.'
					]
				]
			],
			// #37 Set a microseconds in the attempt interval field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Microseconds in attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '10000000us'
					],
					'inline_errors' => [
						'Attempt interval' => 'A time unit is expected.'
					]
				]
			],
			// #38 Set a nanoseconds in the attempt interval field.
			[
				[
					'update' => true,
					'fields' => [
						'Type' => 'Webhook',
						'Script' => 'Nanoseconds in attempt interval'
					],
					'options' => [
						'Attempts' => '5',
						'Attempt interval' => '10000000000ns'
					],
					'inline_errors' => [
						'Attempt interval' => 'A time unit is expected.'
					]
				]
			]
		];
	}

	/**
	 * @dataProvider getValidationWebhookData
	 */
	public function testFormAdministrationMediaTypeWebhook_Validate($data) {
		$old_hash = CDBHelper::getHash($this->sql);

		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$button = CTestArrayHelper::get($data, 'update', false)
			? 'link:'.self::VALIDATION_WEBHOOK
			: 'button:Create media type';
		$this->query($button)->one()->waitUntilClickable()->click();
		$overlay = COverlayDialogElement::find()->one()->waitUntilReady();
		$form = $overlay->asForm()->waitUntilVisible();
		$form->fill($data['fields']);

		// Fill webhook parameters if needed.
		if (array_key_exists('parameters', $data)) {
			$this->query('id:parameters_table')->asMultifieldTable()->one()->fill($data['parameters']);
		}

		// Fill fields in Operations tab if needed.
		if (CTestArrayHelper::get($data, 'options', false) || CTestArrayHelper::get($data, 'concurrent_sessions', false)) {
			$form->selectTab('Options');
			$this->fillOperationsTab($data, $form);
		}

		/*
		 * Changing the media type re-renders the form and can shift the footer button while it is being clicked.
		 * Retry the click if that happens.
		 */
		$submit = $overlay->getFooter()->query('button', CTestArrayHelper::get($data, 'update', false) ? 'Update' : 'Add')
				->one();

		try {
			$submit->click();
		}
		catch (ElementNotInteractableException $exception) {
			$submit->click();
		}

		$this->assertInlineError($form, $data['inline_errors']);

		// Check that no DB changes took place.
		$this->assertEquals($old_hash, CDBHelper::getHash($this->sql));
		$overlay->close();
	}

	public function getCreateUpdateWebhookData() {
		return [
			// Add webhook media type without parameters.
			[
				[
					'fields' => [
						'Name' => 'Webhook without parameters',
						'Type' => 'Webhook',
						'Script' => 'all parameters should be removed'
					],
					'remove_parameters' => true
				]
			],
			// Add webhook media type with enabled menu entry fields and changed options tab fields.
			[
				[
					'fields' => [
						'Name' => 'Webhook with enabled menu entry fields',
						'Type' => 'Webhook',
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS.Name}',
						'Menu entry URL' => '{EVENT.TAGS.Url}',
						'Script' => 'Webhook with specified "Menu entry name" and "Menu entry URL" fields'
					],
					'options' => [
						'Attempts' => '100',
						'Attempt interval' => '1h'
					],
					'concurrent_sessions' => [
						'Custom' => '100'
					]
				]
			],
			[
				[
					'fields' => [
						'Name' => 'Webhook with 60m Attempt interval',
						'Type' => 'Webhook',
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS.Name}',
						'Menu entry URL' => '{EVENT.TAGS.Url}',
						'Script' => 'Webhook with specified "Menu entry name" and "Menu entry URL" fields'
					],
					'options' => [
						'Attempts' => '1',
						'Attempt interval' => '60m'
					],
					'concurrent_sessions' => [
						'Custom' => '100'
					]
				]
			],
			// Add webhook media type with all possible parameters defined.
			[
				[
					'fields' => [
						'Name' => 'All fields specified',
						'Type' => 'Webhook',
						'Script' => '!@#$%^&*()_+-=[]{};:"|,./<>?',
						'Timeout' => '1m',
						'Process tags' => true,
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS."Returned value"}',
						'Menu entry URL' => 'http://zabbix.com/browse/{EVENT.TAGS."Returned value"}',
						'Description' => 'Webhook with all possible fields',
						'Enabled' => false
					],
					'options' => [
						'Attempts' => '50',
						'Attempt interval' => '3600s'
					],
					'concurrent_sessions' => 'Unlimited',
					'parameters' => [
						[
							'Name' => '1st new parameter',
							'Value' => '1st new parameter value'
						],
						[
							'Name' => '2nd parameter',
							'Value' => '{2ND.PARAMETER}'
						],
						[
							'action' => USER_ACTION_REMOVE,
							'Name' => 'URL'
						]
					]
				]
			],
			// Change the type of media type.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => 'Webhook changed to SMS',
						'Type' => 'SMS',
						'GSM modem' => '/dev/ttyS0'
					],
					'check_parameters' => false
				]
			],
			// Remove all webhook parameters and change timeout.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => 'Remove webhook parameters',
						'Type' => 'Webhook',
						'Timeout' => '10',
						'Script' => 'all parameters should be removed'
					],
					'remove_parameters' => true
				]
			],
			// Update webhook script and add Menu entry parameters.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => 'Add menu entry fields',
						'Type' => 'Webhook',
						'Include event menu entry' => true,
						'Menu entry name' => 'Menu entry name',
						'Menu entry URL' => 'https://zabbix.com',
						'Script' => 'New webhook script'
					]
				]
			],
			// Update all possible webhook parameters.
			[
				[
					'update' => true,
					'fields' => [
						'Name' => 'All fields updated',
						'Type' => 'Webhook',
						'Script' => '!@#$%^&*()_+-=[]{};:"|,./<>?',
						'Timeout' => '1m',
						'Process tags' => true,
						'Include event menu entry' => true,
						'Menu entry name' => '{EVENT.TAGS."Returned value"}',
						'Menu entry URL' => 'http://zabbix.com/browse/{EVENT.TAGS."Returned value"}',
						'Description' => 'This is the new description of this media type !@#$%^&*()_+-=[]{};:"|,./<>?',
						'Enabled' => false
					],
					'options' => [
						'Attempts' => '1',
						'Attempt interval' => '0'
					],
					'concurrent_sessions' => [
						'Custom' => '2'
					],
					'parameters' => [
						[
							'Name' => '1st new parameter',
							'Value' => '{1ST.PARAMETER}'
						],
						[
							'action' => USER_ACTION_UPDATE,
							'index' => 1,
							'Name' => '1st updated parameter',
							'Value' => '1st updated parameter value'
						],
						[
							'action' => USER_ACTION_UPDATE,
							'index' => 2,
							'Name' => '2nd updated parameter',
							'Value' => '{2ND.PARAMETER}'
						],
						[
							'action' => USER_ACTION_REMOVE,
							'Name' => 'URL'
						]
					]
				]
			]
		];
	}

	/**
	 * @backup media_type
	 * @dataProvider getCreateUpdateWebhookData
	 */
	public function testFormAdministrationMediaTypeWebhook_CreateUpdate($data) {
		$old_hash = CDBHelper::getHash($this->sql);

		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$button = CTestArrayHelper::get($data, 'update', false)
			? 'link:'.self::REFERENCE_WEBHOOK
			: 'button:Create media type';
		$this->query($button)->one()->waitUntilClickable()->click();
		$overlay = COverlayDialogElement::find()->one()->waitUntilReady();
		$form = $overlay->asForm();
		$form->fill($data['fields']);

		// Fill webhook parameters if needed.
		if (array_key_exists('parameters', $data)) {
			$this->query('id:parameters_table')->asMultifieldTable()->one()->fill($data['parameters']);
		}

		// Remove all parameters if corresponding flag exists.
		if (array_key_exists('remove_parameters', $data)) {
			$this->query('id:parameters_table')->asMultifieldTable()->one()->clear();
		}

		// Fill fields in Operations tab if needed.
		if (CTestArrayHelper::get($data, 'options', false) || CTestArrayHelper::get($data, 'concurrent_sessions', false)) {
			$form->selectTab('Options');
			$this->fillOperationsTab($data, $form);
		}

		$form->submit();
		COverlayDialogElement::ensureNotPresent();
		$this->page->waitUntilReady();

		// Check media type creation or update message.
		$message_title = CTestArrayHelper::get($data, 'update', false) ? 'Media type updated' : 'Media type added';
		$message = CMessageElement::find()->one();
		$this->assertTrue($message->isGood());
		$this->assertEquals($message_title, $message->getTitle());

		// Check that the media type was actually created or updated.
		$mediatype_count = CDBHelper::getCount('SELECT mediatypeid FROM media_type WHERE name='.
				CDBHelper::escape($data['fields']['Name'])
		);
		$this->assertEquals(1, $mediatype_count);
		$this->assertNotEquals($old_hash, CDBHelper::getHash($this->sql));

		// Check the values of created or updated media type fields.
		$this->checkMediaTypeFields($data);
		$overlay->close();
	}

	public function testFormAdministrationMediaTypeWebhook_SimpleUpdate() {
		$old_hash = CDBHelper::getHash($this->sql);

		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$this->query('link:'.self::REFERENCE_WEBHOOK)->one()->waitUntilClickable()->click();
		COverlayDialogElement::find()->one()->waitUntilReady()->asForm()->submit();
		COverlayDialogElement::ensureNotPresent();

		$message = CMessageElement::find()->one();
		$this->assertTrue($message->isGood());
		$this->assertEquals('Media type updated', $message->getTitle());
		$this->assertEquals($old_hash, CDBHelper::getHash($this->sql));
	}

	public function testFormAdministrationMediaTypeWebhook_Clone() {
		// SQL for collecting all webhook mediatype parameter values, both from media_type and media_type_param tables.
		$mediatype_sql = 'SELECT type,status,maxsessions,maxattempts,attempt_interval,message_format,script,timeout,'.
			'process_tags,show_event_menu,event_menu_name,event_menu_url,description,mtp.name,mtp.value'.
			' FROM media_type mt INNER JOIN media_type_param mtp ON mt.mediatypeid=mtp.mediatypeid WHERE mt.name=';
		$old_hash = CDBHelper::getHash($mediatype_sql.zbx_dbstr(self::REFERENCE_WEBHOOK).' ORDER BY mtp.name');

		// Clone the reference media type.
		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$this->query('link:'.self::REFERENCE_WEBHOOK)->one()->waitUntilClickable()->click();
		$form = COverlayDialogElement::find()->one()->waitUntilReady()->asForm()->waitUntilVisible();
		$this->query('button:Clone')->one()->click();
		$form->fill(['Name' => 'Webhook clone']);
		$form->submit();
		COverlayDialogElement::ensureNotPresent();
		$this->page->waitUntilReady();

		$message = CMessageElement::find()->one();
		$this->assertTrue($message->isGood());
		$this->assertEquals('Media type added', $message->getTitle());

		// Check that the parameters of the clone and of the cloned media types are equal.
		$this->assertEquals($old_hash, CDBHelper::getHash($mediatype_sql.'\'Webhook clone\' ORDER BY mtp.name'));
	}

	public function getCancelActionData() {
		return [
			// #0 Cancel creation of a new webhook.
			[
				[
					'action' => 'create'
				]
			],
			// #1 Cancel update of an existing webhook.
			[
				[
					'action' => 'update'
				]
			],
			// #2 Cancel cloning of an existing webhook.
			[
				[
					'action' => 'clone'
				]
			]
		];
	}

	/**
	 * @dataProvider getCancelActionData
	 */
	public function testFormAdministrationMediaTypeWebhook_Cancel($data) {
		$fields = [
			'Name' => 'To be Cancelled',
			'Type' => 'Webhook',
			'Script' => '2 B Cancelled'
		];
		$old_hash = CDBHelper::getHash($this->sql);

		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$button = ($data['action'] === 'create') ? 'button:Create media type' : 'link:'.self::REFERENCE_WEBHOOK;
		$this->query($button)->one()->waitUntilClickable()->click();
		$overlay = COverlayDialogElement::find()->one()->waitUntilReady();

		if ($data['action'] === 'clone') {
			$overlay->getFooter()->query('button:Clone')->one()->click()->waitUntilNotVisible();
			$overlay->waitUntilReady();

			// Check that the form switched to clone mode.
			$this->assertEquals('New media type', $overlay->getTitle());
		}

		$form = $overlay->asForm();
		$form->fill($fields);
		$overlay->query('button:Cancel')->one()->click();
		COverlayDialogElement::ensureNotPresent();
		$this->page->waitUntilReady();

		// Make sure no changes took place.
		$this->assertEquals($old_hash, CDBHelper::getHash($this->sql));
	}

	public function testFormAdministrationMediaTypeWebhook_Delete() {
		$this->page->login()->open('zabbix.php?action=mediatype.list');
		$this->query('link', self::DELETE_WEBHOOK)->one()->waitUntilClickable()->click();
		$overlay = COverlayDialogElement::find()->one()->waitUntilReady();
		$overlay->query('button:Delete')->one()->waitUntilClickable()->click();
		$this->page->acceptAlert();
		$overlay->ensureNotPresent();
		$this->page->waitUntilReady();

		// Verify that media type was deleted.
		$message = CMessageElement::find()->one();
		$this->assertTrue($message->isGood());
		$this->assertEquals('Media type deleted', $message->getTitle());
		$this->assertEquals(0, CDBHelper::getCount('SELECT mediatypeid FROM media_type WHERE name='.
				zbx_dbstr(self::DELETE_WEBHOOK))
		);
	}

	/**
	 * Function used to populate fields located in the Operations tab.
	 * Field concurrent sessions has two input elements - one of them is displayed only if concurrent sessions = Custom.
	 * Therefore, fill() method cannot be used for this field, and it needs to be populated separately.
	 */
	protected function fillOperationsTab($data, $form) {
		if (CTestArrayHelper::get($data, 'options', false)) {
			$form->fill($data['options']);
		}

		if (CTestArrayHelper::get($data, 'concurrent_sessions', false)) {
			$container = $form->getFieldContainer('Concurrent sessions');
			$concurrent_sessions = is_array($data['concurrent_sessions'])
				? array_key_first($data['concurrent_sessions'])
				: $data['concurrent_sessions'];
			$container->query('id:maxsessions_type')->asSegmentedRadio()->one()->select($concurrent_sessions);

			if (is_array($data['concurrent_sessions'])) {
				$container->query('id:maxsessions')->one()->fill(array_values($data['concurrent_sessions']));
			}
		}
	}

	/**
	 * Check the field values after creating or updating a media type.
	 */
	protected function checkMediaTypeFields($data) {
		$this->page->open('zabbix.php?action=mediatype.list');
		$this->query('link', $data['fields']['Name'])->one()->waitUntilClickable()->click();
		$overlay = COverlayDialogElement::find()->one()->waitUntilReady();
		$form = $overlay->query('id:media-type-form')->asForm()->waitUntilVisible()->one();

		// Check that fields in Media type tab are updated.
		$form->checkValue($data['fields']);

		// Check webhook parameters.
		if (CTestArrayHelper::get($data, 'check_parameters', true)) {
			$this->checkParameters($data);
		}

		// Check that "Menu entry name" and "Menu entry URL" fields are enabled only if "Include event menu entry" is set.
		$menu_enabled = CTestArrayHelper::get($data, 'fields.Include event menu entry', false);
		$this->assertTrue($form->getField('Menu entry name')->isEnabled($menu_enabled));
		$this->assertTrue($form->getField('Menu entry URL')->isEnabled($menu_enabled));

		// Check that fields in Options tab are updated.
		if (CTestArrayHelper::get($data, 'options', false) || CTestArrayHelper::get($data, 'concurrent_sessions', false)) {
			$this->checkMediaTypeOptions($data, $form);
		}
	}

	/**
	 * Function prepares a reference parameters array based on parameter actions in data provider and compares it with
	 * the values obtained from the media type configuration form.
	 */
	protected function checkParameters($data) {
		// Check creation, update and deletion of webhook parameters, or check that all default parameters are present.
		$expected_params = [
			['Name' => 'HTTPProxy', 'Value' => ''],
			['Name' => 'Message', 'Value' => '{ALERT.MESSAGE}'],
			['Name' => 'Subject', 'Value' => '{ALERT.SUBJECT}'],
			['Name' => 'To', 'Value' => '{ALERT.SENDTO}'],
			['Name' => 'URL', 'Value' => '']
		];

		// Add, substitute or remove parameters from the reference array based on parameter actions in data provider.
		if (CTestArrayHelper::get($data, 'parameters', false)) {
			foreach ($data['parameters'] as $parameter) {
				$action = CTestArrayHelper::get($parameter, 'action', USER_ACTION_ADD);

				switch ($action) {
					case USER_ACTION_ADD:
						$expected_params[] = $parameter;
						break;
					case USER_ACTION_UPDATE:
						$replacement = [$parameter['index'] => ['Name' => $parameter['Name'], 'Value' => $parameter['Value']]];
						$expected_params = array_replace($expected_params, $replacement);
						break;
					case USER_ACTION_REMOVE:
						$expected_params = array_filter($expected_params, function ($p) use ($parameter) {
							return $p['Name'] !== $parameter['Name'];
						});
						break;
				}
			}
		}

		// Sort the parameters in reference array alphabetically.
		usort($expected_params, function ($a, $b) {
			return strcmp($a['Name'], $b['Name']);
		});

		// If parameters were not deleted from the media type, compare them with the reference array.
		$this->query('id:parameters_table')->asMultifieldTable()->one()->checkValue(
				(CTestArrayHelper::get($data, 'remove_parameters', false)) ? [] : $expected_params
		);
	}

	/**
	 * Check the values of fields located in the Operations tab.
	 */
	protected function checkMediaTypeOptions($data, $form) {
		$form->selectTab('Options');

		if (CTestArrayHelper::get($data, 'options', false)) {
			$form->checkValue($data['options']);
		}

		if (CTestArrayHelper::get($data, 'concurrent_sessions', false)) {
			$container = $form->getFieldContainer('Concurrent sessions');
			$concurrent_sessions = is_array($data['concurrent_sessions'])
				? array_key_first($data['concurrent_sessions'])
				: $data['concurrent_sessions'];
			$this->assertEquals($concurrent_sessions,
					$container->query('id:maxsessions_type')->asSegmentedRadio()->one()->getValue());

			// If concurrent sessions type is Custom then value should be checked for this field.
			if ($concurrent_sessions === 'Custom') {
				$this->assertEquals($data['concurrent_sessions']['Custom'], $container->query('id:maxsessions')->one()->getValue());
			}
		}
	}
}
