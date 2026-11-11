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
require_once __DIR__.'/../behaviors/CTableBehavior.php';

/**
 * @backup sysmaps
 *
 * @onBefore prepareMapsData
 */
class testFormMapSharing extends CWebTest {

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

	const USER_GROUP_NO_PERMISSIONS = 'Group without permissions';
	const USER_GROUP_PERMISSIONS_1 = 'Group with read permissions to one host group';
	const USER_GROUP_PERMISSIONS_2 = 'Group with read permissions to both host groups';
	const USER_GROUP_PERMISSIONS_3 = 'Group with write permissions to one host group';
	const USER_GROUP_PERMISSIONS_4 = 'Group with write permissions to both host groups';
	const ROLE_USER = 'Guest role with API access';
	const ROLE_ADMIN = 'Admin type';
	const HOST_GROUP_1 = 'Host group for map permission check 1';
	const HOST_GROUP_2 = 'Host group for map permission check 2';
	const HOST_1 = 'mapsharing1';
	const HOST_2 = 'mapsharing2';
	const ITEM_1 = 'item1';
	const ITEM_2 = 'item2';
	const TRIGGER_1 = 'trigger1';
	const TRIGGER_2 = 'trigger2';
	const USER_NO_PERMISSIONS = 'User with no permissions';
	const USER_PERMISSIONS_1 = 'User with read permissions to 1 group';
	const USER_PERMISSIONS_2 = 'User with read permissions to both groups';
	const USER_PERMISSIONS_3 = 'User with write permissions to 1 group';
	const USER_PERMISSIONS_4 = 'User with write permissions to both groups';
	const USER_PASSWORD = '#!password1234563!#';
	const MAP_PUBLIC = 'Public map - all components';
	const MAP_GROUPS_WRITE = 'Private map - all components, write permissions user groups';
	const MAP_USERS_WRITE = 'Private map - all components, write permissions users';
	const MAP_GROUPS_READ = 'Private map - all components, read permissions user groups';
	const MAP_USERS_READ = 'Private map - all components, read permissions users';
	const MAP_PUBLIC_ONE_GROUP = 'Public map with one host group';
	const MAP_PUBLIC_ONE_GROUP_WRITE = 'Public map with one host group - write permissions';
	const MAP_PUBLIC_NO_IMAGE = 'Public map without image - first host group';
	const MAP_PRIVATE_NO_IMAGE = 'Private map without image - second host group';

	protected static $hostgroupids;
	protected static $hostids;
	protected static $usergroupids;
	protected static $roleids;
	protected static $userids;
	protected static $triggerids;
	protected static $sysmapids;
	protected static $selementids;
	protected static $image_selementids;

	public function prepareMapsData() {
		// Create host group.
		CDataHelper::call('hostgroup.create', [
			[
				'name' => self::HOST_GROUP_1
			],
			[
				'name' => self::HOST_GROUP_2
			]
		]);
		self::$hostgroupids = CDataHelper::getIds('name');

		// Create hosts.
		CDataHelper::call('host.create', [
			[
				'host' => self::HOST_1,
				'groups' => [
					'groupid' => self::$hostgroupids[self::HOST_GROUP_1]
				]
			],
			[
				'host' => self::HOST_2,
				'groups' => [
					'groupid' => self::$hostgroupids[self::HOST_GROUP_2]
				]
			]
		]);
		self::$hostids = CDataHelper::getIds('host');

		// Create items.
		CDataHelper::call('item.create', [
			[
				'name' => self::ITEM_1,
				'type' => ITEM_TYPE_TRAPPER,
				'key_' => 'mapsharing1',
				'value_type' => 0,
				'hostid' => self::$hostids[self::HOST_1]
			],
			[
				'name' => self::ITEM_1,
				'type' => ITEM_TYPE_TRAPPER,
				'key_' => 'mapsharing2',
				'value_type' => 0,
				'hostid' => self::$hostids[self::HOST_2]
			]
		]);

		// Create triggers.
		CDataHelper::call('trigger.create', [
			[
				'description' => self::TRIGGER_1,
				'expression' => 'last(/'.self::HOST_1.'/mapsharing1)<>0'
			],
			[
				'description' => self::TRIGGER_2,
				'expression' => 'last(/'.self::HOST_2.'/mapsharing2)<>0'
			]
		]);
		self::$triggerids = CDataHelper::getIds('description');

		// Create user groups with different permissions.
		CDataHelper::call('usergroup.create', [
			[
				'name' => self::USER_GROUP_NO_PERMISSIONS
			],
			[
				'name' => self::USER_GROUP_PERMISSIONS_1,
				'hostgroup_rights' => [
					[
						'permission' => PERM_READ,
						'id' => self::$hostgroupids[self::HOST_GROUP_1]
					]
				]
			],
			[
				'name' => self::USER_GROUP_PERMISSIONS_2,
				'hostgroup_rights' => [
					[
						'id' => self::$hostgroupids[self::HOST_GROUP_1],
						'permission' => PERM_READ
					],
					[
						'id' => self::$hostgroupids[self::HOST_GROUP_2],
						'permission' => PERM_READ
					]
				]
			],
			[
				'name' => self::USER_GROUP_PERMISSIONS_3,
				'hostgroup_rights' => [
					[
						'permission' => PERM_READ_WRITE,
						'id' => self::$hostgroupids[self::HOST_GROUP_1]
					]
				]
			],
			[
				'name' => self::USER_GROUP_PERMISSIONS_4,
				'hostgroup_rights' => [
					[
						'id' => self::$hostgroupids[self::HOST_GROUP_1],
						'permission' => PERM_READ_WRITE
					],
					[
						'id' => self::$hostgroupids[self::HOST_GROUP_2],
						'permission' => PERM_READ_WRITE
					]
				]
			]
		]);
		self::$usergroupids = CDataHelper::getIds('name');

		// Create user roles.
		CDataHelper::call('role.create', [
			[
				'name' => self::ROLE_USER,
				'type' => USER_TYPE_ZABBIX_USER
			],
			[
				'name' => self::ROLE_ADMIN,
				'type' => USER_TYPE_ZABBIX_ADMIN
			]
		]);
		self::$roleids = CDataHelper::getIds('name');

		// Create users, that assigned to different groups.
		CDataHelper::call('user.create', [
			[
				'username' => self::USER_NO_PERMISSIONS,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_USER],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_NO_PERMISSIONS]
					]
				]
			],
			[
				'username' => self::USER_PERMISSIONS_1,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_USER],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1]
					]
				]
			],
			[
				'username' => self::USER_PERMISSIONS_2,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_USER],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_2]
					]
				]
			],
			[
				'username' => self::USER_PERMISSIONS_3,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_USER],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_3]
					]
				]
			],
			[
				'username' => self::USER_PERMISSIONS_4,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_USER],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_4]
					]
				]
			]
		]);
		self::$userids = CDataHelper::getIds('username');

		// Create maps.
		// Create the map that is used as a submap first, to reference its ID in other maps.
		CDataHelper::call('map.create', [
			// Public map with one host group, used as a submap in other maps.
			[
				'name' => self::MAP_PUBLIC_ONE_GROUP,
				'width' => 1000,
				'height' => 1000,
				'private' => PUBLIC_SHARING,
				'selements' => [
					[
						'selementid' => 24,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 25,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 26,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 27,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					]
				],
				'links' => [
					[
						'selementid1' => 24,
						'selementid2' => 25
					],
					[
						'selementid1' => 24,
						'selementid2' => 26
					],
					[
						'selementid1' => 24,
						'selementid2' => 27
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			]
		]);
		$submapid = CDataHelper::getIds('name')[self::MAP_PUBLIC_ONE_GROUP];

		CDataHelper::call('map.create', [
			// Map with all elements and both host groups.
			[
				'name' => self::MAP_PUBLIC,
				'width' => 1000,
				'height' => 1000,
				'private' => PUBLIC_SHARING,
				'selements' => [
					[
						'selementid' => 1,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 2,
						'x' => 800,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 3,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 4,
						'x' => 800,
						'y' => 100,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 5,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 6,
						'x' => 600,
						'y' => 250,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 7,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'selementid' => 8,
						'x' => 300,
						'y' => 650,
						'elements' => [
							['sysmapid' => $submapid]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
						'iconid_off' => 117
					]
				],
				'links' => [
					[
						'selementid1' => 1,
						'selementid2' => 3
					],
					[
						'selementid1' => 2,
						'selementid2' => 4
					],
					[
						'selementid1' => 3,
						'selementid2' => 5
					],
					[
						'selementid1' => 5,
						'selementid2' => 7
					],
					[
						'selementid1' => 6,
						'selementid2' => 8
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Private map with all elements and both host groups, group write permissions.
			[
				'name' => self::MAP_GROUPS_WRITE,
				'width' => 1000,
				'height' => 1000,
				'userGroups' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1],
						'permission' => PERM_READ_WRITE
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_2],
						'permission' => PERM_READ_WRITE
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_3],
						'permission' => PERM_READ_WRITE
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_4],
						'permission' => PERM_READ_WRITE
					]
				],
				'selements' => [
					[
						'selementid' => 9,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 10,
						'x' => 800,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 11,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 12,
						'x' => 800,
						'y' => 100,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 13,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 14,
						'x' => 600,
						'y' => 250,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 15,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'selementid' => 16,
						'x' => 300,
						'y' => 650,
						'elements' => [
							['sysmapid' => $submapid]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
						'iconid_off' => 117
					]
				],
				'links' => [
					[
						'selementid1' => 9,
						'selementid2' => 11
					],
					[
						'selementid1' => 10,
						'selementid2' => 12
					],
					[
						'selementid1' => 11,
						'selementid2' => 13
					],
					[
						'selementid1' => 12,
						'selementid2' => 14
					],
					[
						'selementid1' => 13,
						'selementid2' => 16
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Private map with all elements and both host groups, user write permissions.
			[
				'name' => self::MAP_USERS_WRITE,
				'width' => 1000,
				'height' => 1000,
				'users' => [
					[
						'userid' => self::$userids[self::USER_NO_PERMISSIONS],
						'permission' => PERM_READ_WRITE
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_1],
						'permission' => PERM_READ_WRITE
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_2],
						'permission' => PERM_READ_WRITE
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_3],
						'permission' => PERM_READ_WRITE
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_4],
						'permission' => PERM_READ_WRITE
					]
				],
				'selements' => [
					[
						'selementid' => 17,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 18,
						'x' => 800,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 19,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 20,
						'x' => 800,
						'y' => 100,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 21,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 22,
						'x' => 600,
						'y' => 250,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 23,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'selementid' => 24,
						'x' => 300,
						'y' => 650,
						'elements' => [
							['sysmapid' => $submapid]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
						'iconid_off' => 117
					]
				],
				'links' => [
					[
						'selementid1' => 17,
						'selementid2' => 19
					],
					[
						'selementid1' => 18,
						'selementid2' => 20
					],
					[
						'selementid1' => 19,
						'selementid2' => 21
					],
					[
						'selementid1' => 20,
						'selementid2' => 22
					],
					[
						'selementid1' => 21,
						'selementid2' => 23
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Private map with all elements and both host groups, user read permissions.
			[
				'name' => self::MAP_USERS_READ,
				'width' => 1000,
				'height' => 1000,
				'users' => [
					[
						'userid' => self::$userids[self::USER_NO_PERMISSIONS],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_1],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_2],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_3],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_4],
						'permission' => PERM_READ
					]
				],
				'selements' => [
					[
						'selementid' => 29,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 30,
						'x' => 800,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 31,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 32,
						'x' => 800,
						'y' => 100,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 33,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 34,
						'x' => 600,
						'y' => 250,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 35,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'selementid' => 36,
						'x' => 300,
						'y' => 650,
						'elements' => [
							['sysmapid' => $submapid]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
						'iconid_off' => 117
					]
				],
				'links' => [
					[
						'selementid1' => 29,
						'selementid2' => 31
					],
					[
						'selementid1' => 30,
						'selementid2' => 32
					],
					[
						'selementid1' => 31,
						'selementid2' => 33
					],
					[
						'selementid1' => 34,
						'selementid2' => 35
					],
					[
						'selementid1' => 34,
						'selementid2' => 36
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Private map with all elements and both host groups, group read permissions.
			[
				'name' => self::MAP_GROUPS_READ,
				'width' => 1000,
				'height' => 1000,
				'userGroups' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1],
						'permission' => PERM_READ
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_2],
						'permission' => PERM_READ
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_3],
						'permission' => PERM_READ
					],
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_4],
						'permission' => PERM_READ
					]
				],
				'selements' => [
					[
						'selementid' => 37,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 38,
						'x' => 800,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 39,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 40,
						'x' => 800,
						'y' => 100,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 41,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 42,
						'x' => 600,
						'y' => 250,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 43,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'selementid' => 44,
						'x' => 300,
						'y' => 650,
						'elements' => [
							['sysmapid' => $submapid]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
						'iconid_off' => 117
					]
				],
				'links' => [
					[
						'selementid1' => 37,
						'selementid2' => 39
					],
					[
						'selementid1' => 38,
						'selementid2' => 40
					],
					[
						'selementid1' => 41,
						'selementid2' => 43
					],
					[
						'selementid1' => 42,
						'selementid2' => 44
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Map with one host group, without images.
			[
				'name' => self::MAP_PUBLIC_ONE_GROUP_WRITE,
				'width' => 1000,
				'height' => 1000,
				'private' => PUBLIC_SHARING,
				'userGroups' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1],
						'permission' => PERM_READ_WRITE
					]
				],
				'selements' => [
					[
						'selementid' => 45,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 46,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 47,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'selementid' => 48,
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					]
				],
				'links' => [
					[
						'selementid1' => 45,
						'selementid2' => 46
					],
					[
						'selementid1' => 45,
						'selementid2' => 47
					],
					[
						'selementid1' => 45,
						'selementid2' => 48
					]
				],
				'shapes' => [
					[
						'type' => SYSMAP_SHAPE_TYPE_RECTANGLE,
						'x' => 20,
						'y' => 20,
						'width' => 960,
						'height' => 700,
						'border_type' => SYSMAP_SHAPE_BORDER_TYPE_SOLID
					]
				]
			],
			// Public map without image, only first host group elements.
			[
				'name' => self::MAP_PUBLIC_NO_IMAGE,
				'width' => 1000,
				'height' => 1000,
				'private' => PUBLIC_SHARING,
				'selements' => [
					[
						'selementid' => 49,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 50,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 51,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					]
				],
				'links' => [
					[
						'selementid1' => 49,
						'selementid2' => 50
					],
					[
						'selementid1' => 49,
						'selementid2' => 51
					]
				]
			],
			// Private map without image, only second host group elements, user read permissions.
			[
				'name' => self::MAP_PRIVATE_NO_IMAGE,
				'width' => 1000,
				'height' => 1000,
				'users' => [
					[
						'userid' => self::$userids[self::USER_NO_PERMISSIONS],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_1],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_2],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_3],
						'permission' => PERM_READ
					],
					[
						'userid' => self::$userids[self::USER_PERMISSIONS_4],
						'permission' => PERM_READ
					]
				],
				'selements' => [
					[
						'selementid' => 52,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 53,
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'selementid' => 54,
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					]
				],
				'links' => [
					[
						'selementid1' => 52,
						'selementid2' => 53
					],
					[
						'selementid1' => 52,
						'selementid2' => 54
					]
				]
			]
		]);

		self::$sysmapids = CDataHelper::getIds('name') + [self::MAP_PUBLIC_ONE_GROUP => $submapid];

		// Get the ID of each created map element. They will be used in map view and edit tests.
		$names = [
			SYSMAP_ELEMENT_TYPE_HOST => array_flip(self::$hostids),
			SYSMAP_ELEMENT_TYPE_HOST_GROUP => array_flip(self::$hostgroupids),
			SYSMAP_ELEMENT_TYPE_TRIGGER => array_flip(self::$triggerids),
			SYSMAP_ELEMENT_TYPE_MAP => array_flip(self::$sysmapids)
		];

		$maps = CDataHelper::call('map.get', [
			'output' => ['name'],
			'sysmapids' => array_values(self::$sysmapids),
			'selectSelements' => ['selementid', 'elementtype', 'elements']
		]);

		// Transform map elements to the form [map name => [element name => selementid]].
		foreach ($maps as $map) {
			self::$selementids[$map['name']] = [];
			self::$image_selementids[$map['name']] = [];

			foreach ($map['selements'] as $selement) {
				if ($selement['elementtype'] == SYSMAP_ELEMENT_TYPE_IMAGE) {
					self::$image_selementids[$map['name']][] = $selement['selementid'];
					continue;
				}

				$name = $names[$selement['elementtype']][current($selement['elements'][0])];
				self::$selementids[$map['name']][$name] = $selement['selementid'];
			}
		}
	}

	public function getMapPageData() {
		/*
		 * Maps with an image element are always readable, so their visibility depends only on sharing: public maps,
		 * maps shared with the user and maps shared with the user's group. Maps without an image are visible only if
		 * the user can read at least one of their elements.
		 */
		$public_and_user_shared = [
			self::MAP_USERS_READ,
			self::MAP_USERS_WRITE,
			self::MAP_PUBLIC,
			'Public map with image',
			self::MAP_PUBLIC_ONE_GROUP,
			self::MAP_PUBLIC_ONE_GROUP_WRITE
		];

		// Users with read access only to the first host group.
		$first_group = [
			self::MAP_GROUPS_READ,
			self::MAP_USERS_READ,
			self::MAP_GROUPS_WRITE,
			self::MAP_USERS_WRITE,
			self::MAP_PUBLIC,
			'Public map with image',
			self::MAP_PUBLIC_ONE_GROUP,
			self::MAP_PUBLIC_ONE_GROUP_WRITE,
			self::MAP_PUBLIC_NO_IMAGE
		];

		// Users with read access to both host groups.
		$both_groups = [
			self::MAP_GROUPS_READ,
			self::MAP_USERS_READ,
			self::MAP_GROUPS_WRITE,
			self::MAP_USERS_WRITE,
			self::MAP_PRIVATE_NO_IMAGE,
			self::MAP_PUBLIC,
			'Public map with image',
			self::MAP_PUBLIC_ONE_GROUP,
			self::MAP_PUBLIC_ONE_GROUP_WRITE,
			self::MAP_PUBLIC_NO_IMAGE
		];

		/*
		 * Editable maps must be shared with read-write permission to the user or user group, and all map elements
		 * (host groups, hosts, triggers and submaps) must be at least readable by the user.
		 */
		return [
			// #0 User group is not in any map share.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'expected' => $public_and_user_shared,
					'editable' => []
				]
			],
			// #1 Read permissions to one host group.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'expected' => $first_group,
					'editable' => [self::MAP_PUBLIC_ONE_GROUP_WRITE]
				]
			],
			// #2 Read permissions to both host groups.
			[
				[
					'username' => self::USER_PERMISSIONS_2,
					'expected' => $both_groups,
					'editable' => [self::MAP_GROUPS_WRITE, self::MAP_USERS_WRITE]
				]
			],
			// #3 Write permissions to one host group.
			[
				[
					'username' => self::USER_PERMISSIONS_3,
					'expected' => $first_group,
					'editable' => []
				]
			],
			// #4 Write permissions to both host groups.
			[
				[
					'username' => self::USER_PERMISSIONS_4,
					'expected' => $both_groups,
					'editable' => [self::MAP_GROUPS_WRITE, self::MAP_USERS_WRITE]
				]
			]
		];
	}

	/**
	 * @dataProvider getMapPageData
	 */
	public function testFormMapSharing_CheckSysmapList($data) {
		// Log in as specific user, to check that correct amount of maps is displayed and editable.
		$this->page->userLogin($data['username'], self::USER_PASSWORD)->open('sysmaps.php')->waitUntilReady();
		// Check that expected maps are returned in the list.
		$expected_data = CTestArrayHelper::get($data, 'expected', []);
		$this->assertTableDataColumn($expected_data);

		// Check the displaying amount.
		$this->assertTableStats(count($expected_data));

		// Check checkbox and actions for editable and non-editable maps.
		$table = $this->getTable();
		$editable_maps = CTestArrayHelper::get($data, 'editable', []);

		foreach ($expected_data as $map) {
			$row = $table->findRow('Name', $map);
			$editable = in_array($map, $editable_maps);

			$this->assertTrue($row->getColumn(0)->query('xpath:.//input[@type="checkbox"]')->one()->isEnabled($editable),
					'Checkbox state is not correct for map "'.$map.'".'
			);

			$actions = $row->getColumn('Actions');
			foreach (['Properties', 'Edit'] as $link) {
				$this->assertEquals($editable, $actions->query('link', $link)->one(false)->isValid(),
						'Link "'.$link.'" presence is not correct for map "'.$map.'".'
				);
			}

			// Non-editable maps have no actions at all.
			if (!$editable) {
				$this->assertEquals('', $actions->getText());
			}
		}

		// Export and Delete buttons are disabled until a map is selected.
		$this->assertSelectedCount(0);
		foreach (['Export', 'Delete'] as $button) {
			$this->assertFalse($this->query('button', $button)->one()->isEnabled());
		}

		// Only editable maps can be selected, which enables Export and Delete buttons.
		if ($editable_maps) {
			$this->selectTableRows($editable_maps);
			$this->assertSelectedCount(count($editable_maps));

			foreach (['Export', 'Delete'] as $button) {
				$this->assertTrue($this->query('button', $button)->one()->isClickable());
			}
		}
	}

	/**
	 * Map elements: host, trigger and host group of both host groups, an image without URLs and a submap.
	 * Readable elements open a menu on click, not readable ones are shown with grayed out icon.
	 * Image without URLs is readable, but its menu is empty, so nothing opens on click, and it is not grayed out.
	 */
	public function getMapViewData() {
		$first_group = [self::HOST_1, self::TRIGGER_1, self::HOST_GROUP_1, self::MAP_PUBLIC_ONE_GROUP];
		$both_groups = [self::HOST_1, self::HOST_2, self::TRIGGER_1, self::TRIGGER_2, self::HOST_GROUP_1,
			self::HOST_GROUP_2, self::MAP_PUBLIC_ONE_GROUP
		];

		return [
			// #0 No permissions to host groups, only submap is readable.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_PUBLIC,
					'clickable' => [self::MAP_PUBLIC_ONE_GROUP],
					'unavailable' => 6
				]
			],
			// #1 Read permissions to one host group.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'map' => self::MAP_PUBLIC,
					'clickable' => $first_group,
					'unavailable' => 3
				]
			],
			// #2 Read permissions to both host groups.
			[
				[
					'username' => self::USER_PERMISSIONS_2,
					'map' => self::MAP_PUBLIC,
					'clickable' => $both_groups,
					'unavailable' => 0
				]
			],
			// #3 Write permissions to one host group.
			[
				[
					'username' => self::USER_PERMISSIONS_3,
					'map' => self::MAP_PUBLIC,
					'clickable' => $first_group,
					'unavailable' => 3
				]
			],
			// #4 Write permissions to both host groups.
			[
				[
					'username' => self::USER_PERMISSIONS_4,
					'map' => self::MAP_PUBLIC,
					'clickable' => $both_groups,
					'unavailable' => 0
				]
			],
			// #5 Read-write sharing does not give access to map elements.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_USERS_WRITE,
					'clickable' => [self::MAP_PUBLIC_ONE_GROUP],
					'unavailable' => 6
				]
			]
		];
	}

	/**
	 * Check which map elements are clickable and how many are grayed out in map view mode.
	 *
	 * @dataProvider getMapViewData
	 */
	public function testFormMapSharing_MapView($data) {
		$sysmapid = self::$sysmapids[$data['map']];
		$selementids = self::$selementids[$data['map']];
		$image_ids = self::$image_selementids[$data['map']];
		$this->page->userLogin($data['username'], self::USER_PASSWORD)->open('zabbix.php?action=map.view&sysmapid='.$sysmapid)
			->waitUntilReady();

		// All map elements are displayed, also not readable ones.
		$images = $this->query('xpath://div[@id="flickerfreescreen_mapimg"]//*[name()="image"]')
			->waitUntilCount(count($selementids) + count($image_ids))->all();

		// Unavailable elements have 'unavailable=1' parameter in the icon link.
		$unavailable = $this->query('xpath://div[@id="flickerfreescreen_mapimg"]//*[name()="image"]'.
				'[contains(@*[local-name()="href"], "unavailable=1")]'
		)->all()->count();

		$clickable = [];

		foreach ($images as $image) {
			$menu = $image->getAttribute('data-menu-popup');
			$selementid = ($menu !== null) ? json_decode($menu, true)['data']['selementid'] : null;

			// Image elements have menu data, but menu without URLs is empty and does not appear on click.
			if ($selementid !== null && !in_array($selementid, $image_ids)) {
				$clickable[] = $selementid;

				// Menu appears on click.
				$image->click();
				CPopupMenuElement::find()->waitUntilVisible()->one()->close();
			}
		}

		$expected_ids = array_map(fn($name) => $selementids[$name], $data['clickable']);
		sort($clickable);
		sort($expected_ids);

		$this->assertEquals($expected_ids, $clickable, 'Clickable elements are not correct.');
		$this->assertEquals($data['unavailable'], $unavailable, 'Amount of grayed out elements is not correct.');
	}

	public function getMapAccessDeniedData() {
		return [
			// #0 Private map is not shared with the user or the user's group.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_GROUPS_READ
				]
			],
			// #1 Public map without image, no read permissions to any element.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_PUBLIC_NO_IMAGE
				]
			],
			// #2 Private map without image is shared with the user, but there are no read permissions to any element.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'map' => self::MAP_PRIVATE_NO_IMAGE
				]
			]
		];
	}

	/**
	 * Check that map view and edit form can't be opened by direct URL if the map is not readable for the user.
	 *
	 * @dataProvider getMapAccessDeniedData
	 */
	public function testFormMapSharing_MapAccessDenied($data) {

		// Expected url, and locator of the main component, that shouldn't be visible and error message.
		$url_selector = [
			'view' => [
				'url' => 'zabbix.php?action=map.view&sysmapid='.self::$sysmapids[$data['map']],
				'selector' => 'id:flickerfreescreen_mapimg',
				'error' => 'Access denied', 'You are logged in as "'.$data['username'].
					'". You have no permissions to access this page.'
			],
			'edit' => [
				'url' => 'sysmap.php?sysmapid='.self::$sysmapids[$data['map']],
				'selector' => 'class:sysmap-scroll-container',
				'error' => 'No permissions to referred object or it does not exist!'
			]
		];

		foreach ($url_selector as $action) {
			$this->page->userLogin($data['username'], self::USER_PASSWORD)->open($action['url'])->waitUntilReady();
			$this->assertMessage(TEST_BAD, $action['error']);
			$this->assertFalse($this->query($action['selector'])->exists());
		}
	}
}
