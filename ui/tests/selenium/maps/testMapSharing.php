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
 * @onBefore prepareMapsSharingData
 */
class testMapSharing extends CWebTest {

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
	const ROLE_USER = 'User type';
	const ROLE_ADMIN = 'Admin type';
	const HOST_GROUP_1 = 'Host group for map permission check 1';
	const HOST_GROUP_2 = 'Host group for map permission check 2';
	const HOST_1 = 'Host in first group';
	const HOST_2 = 'Host in second group';
	const HOST_3 = 'Host in both groups';
	const ITEM_1 = 'item1';
	const ITEM_2 = 'item2';
	const TRIGGER_1 = 'trigger1';
	const TRIGGER_2 = 'trigger2';
	const USER_NO_PERMISSIONS = 'user_with_no_permissions';
	const USER_PERMISSIONS_1 = 'user_with_read_permissions_to_1_group';
	const USER_PERMISSIONS_2 = 'user_with_read_permissions_to_both_groups';
	const USER_PERMISSIONS_3 = 'user_with_write_permissions_to_1_group';
	const USER_PERMISSIONS_4 = 'user_with_write_permissions_to_both_groups';
	const USER_ADMIN = 'Admin with read permissions to 1 group';
	const USER_PASSWORD = '#!password1234563!#';
	const MAP_PUBLIC = 'Public map - all components';
	const MAP_GROUPS_WRITE = 'Private map - all components, write permissions user groups';
	const MAP_USERS_WRITE = 'Private map - all components, write permissions users';
	const MAP_GROUPS_READ = 'Private map - all components, read permissions user groups';
	const MAP_USERS_READ = 'Private map - all components, read permissions users';
	const MAP_PUBLIC_ONE_GROUP = 'Public map - first host group';
	const MAP_PUBLIC_ONE_GROUP_WRITE = 'Public map - first host group, write permissions for one user group';
	const MAP_PUBLIC_NO_IMAGE = 'Public map without image - first host group';
	const MAP_PRIVATE_NO_IMAGE = 'Private map without image - second host group';
	const MAP_LINK_TRIGGER = 'Private map - first host group, link trigger of second host group';
	const MAP_LINK_ITEM = 'Private map - first host group, link item of second host group';

	protected static $hostgroupids;
	protected static $hostids;
	protected static $usergroupids;
	protected static $roleids;
	protected static $userids;
	protected static $triggerids;
	protected static $itemids;
	protected static $sysmapids;
	protected static $selementids;
	protected static $image_selementids;

	public function prepareMapsSharingData() {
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
					[
						'groupid' => self::$hostgroupids[self::HOST_GROUP_1]
					]
				]
			],
			[
				'host' => self::HOST_2,
				'groups' => [
					[
						'groupid' => self::$hostgroupids[self::HOST_GROUP_2]
					]
				]
			],
			[
				'host' => self::HOST_3,
				'groups' => [
					[
						'groupid' => self::$hostgroupids[self::HOST_GROUP_1]
					],
					[
						'groupid' => self::$hostgroupids[self::HOST_GROUP_2]
					]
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
				'value_type' => ITEM_VALUE_TYPE_FLOAT,
				'hostid' => self::$hostids[self::HOST_1]
			],
			[
				'name' => self::ITEM_2,
				'type' => ITEM_TYPE_TRAPPER,
				'key_' => 'mapsharing2',
				'value_type' => ITEM_VALUE_TYPE_FLOAT,
				'hostid' => self::$hostids[self::HOST_2]
			]
		]);
		self::$itemids = CDataHelper::getIds('name');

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

		// Link indicators change the link color: trigger in problem state and item value above the threshold.
		CDBHelper::setTriggerProblem(self::TRIGGER_2);
		CDataHelper::addItemData(self::$itemids[self::ITEM_2], 5);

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
			],
			[
				'username' => self::USER_ADMIN,
				'passwd' => self::USER_PASSWORD,
				'roleid' => self::$roleids[self::ROLE_ADMIN],
				'usrgrps' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1]
					]
				]
			]
		]);
		self::$userids = CDataHelper::getIds('username');

		// Create maps.
		// Create the map that is used as a submap first, to reference its ID in other maps.
		CDataHelper::call('map.create', [
			// Public map with first host group elements, used as a submap in other maps.
			[
				'name' => self::MAP_PUBLIC_ONE_GROUP,
				'width' => 1000,
				'height' => 800,
				'private' => PUBLIC_SHARING,
				'selements' => [
					[
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'x' => 600,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_3]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					]
				]
			]
		]);
		$submapid = CDataHelper::getIds('name')[self::MAP_PUBLIC_ONE_GROUP];

		// Elements, that will be created for the maps:
		$map_elements = [
			[
				'x' => 100,
				'y' => 100,
				'elements' => [
					['hostid' => self::$hostids[self::HOST_1]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
				'iconid_off' => 151
			],
			[
				'x' => 800,
				'y' => 400,
				'elements' => [
					['hostid' => self::$hostids[self::HOST_2]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
				'iconid_off' => 151
			],
			[
				'x' => 100,
				'y' => 400,
				'elements' => [
					['triggerid' => self::$triggerids[self::TRIGGER_1]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
				'iconid_off' => 167
			],
			[
				'x' => 800,
				'y' => 100,
				'elements' => [
					['triggerid' => self::$triggerids[self::TRIGGER_2]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
				'iconid_off' => 167
			],
			[
				'x' => 300,
				'y' => 200,
				'elements' => [
					['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
				'iconid_off' => 127
			],
			[
				'x' => 600,
				'y' => 250,
				'elements' => [
					['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
				'iconid_off' => 127
			],
			[
				'x' => 600,
				'y' => 50,
				'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
				'iconid_off' => 67
			],
			[
				'x' => 300,
				'y' => 650,
				'elements' => [
					['sysmapid' => $submapid]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_MAP,
				'iconid_off' => 117
			],
			[
				'x' => 600,
				'y' => 400,
				'elements' => [
					['hostid' => self::$hostids[self::HOST_3]]
				],
				'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
				'iconid_off' => 151
			]
		];

		CDataHelper::call('map.create', [
			// Map with all elements and both host groups.
			[
				'name' => self::MAP_PUBLIC,
				'width' => 1000,
				'height' => 800,
				'private' => PUBLIC_SHARING,
				'selements' => $map_elements
			],
			// Private map with all elements and both host groups, group write permissions.
			[
				'name' => self::MAP_GROUPS_WRITE,
				'width' => 1000,
				'height' => 800,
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
				'selements' => $map_elements
			],
			// Private map with all elements and both host groups, user write permissions.
			[
				'name' => self::MAP_USERS_WRITE,
				'width' => 1000,
				'height' => 800,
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
				'selements' => $map_elements
			],
			// Private map with all elements and both host groups, user read permissions.
			[
				'name' => self::MAP_USERS_READ,
				'width' => 1000,
				'height' => 800,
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
				'selements' => $map_elements
			],
			// Private map with all elements and both host groups, group read permissions.
			[
				'name' => self::MAP_GROUPS_READ,
				'width' => 1000,
				'height' => 800,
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
				'selements' => $map_elements
			],
			// Public map with first host group elements, one user group with read-write permissions.
			[
				'name' => self::MAP_PUBLIC_ONE_GROUP_WRITE,
				'width' => 1000,
				'height' => 800,
				'private' => PUBLIC_SHARING,
				'userGroups' => [
					[
						'usrgrpid' => self::$usergroupids[self::USER_GROUP_PERMISSIONS_1],
						'permission' => PERM_READ_WRITE
					]
				],
				'selements' => [
					[
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					],
					[
						'x' => 600,
						'y' => 50,
						'elementtype' => SYSMAP_ELEMENT_TYPE_IMAGE,
						'iconid_off' => 67
					],
					[
						'x' => 600,
						'y' => 400,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_3]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					]
				]
			],
			// Public map without image, only first host group elements.
			[
				'name' => self::MAP_PUBLIC_NO_IMAGE,
				'width' => 1000,
				'height' => 800,
				'private' => PUBLIC_SHARING,
				'selements' => [
					[
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					]
				]
			],
			// Private map without image, only second host group elements, user read permissions.
			[
				'name' => self::MAP_PRIVATE_NO_IMAGE,
				'width' => 1000,
				'height' => 800,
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
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'x' => 100,
						'y' => 400,
						'elements' => [
							['triggerid' => self::$triggerids[self::TRIGGER_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_TRIGGER,
						'iconid_off' => 167
					],
					[
						'x' => 300,
						'y' => 200,
						'elements' => [
							['groupid' => self::$hostgroupids[self::HOST_GROUP_2]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST_GROUP,
						'iconid_off' => 127
					]
				]
			],
			// Private map with first host group elements and a link indicator trigger of second host group.
			[
				'name' => self::MAP_LINK_TRIGGER,
				'width' => 1000,
				'height' => 800,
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
						'selementid' => 55,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 56,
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
						'selementid1' => 55,
						'selementid2' => 56,
						'indicator_type' => MAP_INDICATOR_TYPE_TRIGGER,
						'linktriggers' => [
							[
								'triggerid' => self::$triggerids[self::TRIGGER_2],
								'color' => 'FF0000'
							]
						]
					]
				]
			],
			// Private map with first host group elements and a link indicator item of second host group.
			[
				'name' => self::MAP_LINK_ITEM,
				'width' => 1000,
				'height' => 800,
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
						'selementid' => 57,
						'x' => 100,
						'y' => 100,
						'elements' => [
							['hostid' => self::$hostids[self::HOST_1]]
						],
						'elementtype' => SYSMAP_ELEMENT_TYPE_HOST,
						'iconid_off' => 151
					],
					[
						'selementid' => 58,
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
						'selementid1' => 57,
						'selementid2' => 58,
						'indicator_type' => MAP_INDICATOR_TYPE_ITEM_VALUE,
						'itemid' => self::$itemids[self::ITEM_2],
						'thresholds' => [
							[
								'threshold' => 1,
								'color' => 'FF0000'
							]
						]
					]
				]
			]
		]);

		self::$sysmapids = CDataHelper::getIds('name') + [self::MAP_PUBLIC_ONE_GROUP => $submapid];

		/*
		 * Element IDs are assigned on map creation, so they are requested from API. In map view the elements can be
		 * identified only by selementid, while data provider uses element names.
		 */
		$maps = CDataHelper::call('map.get', [
			'output' => ['name'],
			'sysmapids' => array_values(self::$sysmapids),
			'selectSelements' => ['selementid', 'elementtype', 'elements']
		]);

		// Element names by element type and ID of the host, host group, trigger or submap.
		$names = [
			SYSMAP_ELEMENT_TYPE_HOST => array_flip(self::$hostids),
			SYSMAP_ELEMENT_TYPE_HOST_GROUP => array_flip(self::$hostgroupids),
			SYSMAP_ELEMENT_TYPE_TRIGGER => array_flip(self::$triggerids),
			SYSMAP_ELEMENT_TYPE_MAP => array_flip(self::$sysmapids)
		];

		/*
		 * Transform map elements to the form [map name => [element name => selementid]]. Images have no name, so
		 * their IDs are collected separately.
		 */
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
			self::MAP_PUBLIC_ONE_GROUP_WRITE,
			'Public map with image'
		];

		// Users with read access only to the first host group.
		$first_group = [
			self::MAP_GROUPS_READ,
			self::MAP_USERS_READ,
			self::MAP_GROUPS_WRITE,
			self::MAP_USERS_WRITE,
			self::MAP_LINK_ITEM,
			self::MAP_LINK_TRIGGER,
			self::MAP_PUBLIC,
			self::MAP_PUBLIC_ONE_GROUP,
			self::MAP_PUBLIC_ONE_GROUP_WRITE,
			'Public map with image',
			self::MAP_PUBLIC_NO_IMAGE
		];

		// Users with read access to both host groups.
		$both_groups = [
			self::MAP_GROUPS_READ,
			self::MAP_USERS_READ,
			self::MAP_GROUPS_WRITE,
			self::MAP_USERS_WRITE,
			self::MAP_LINK_ITEM,
			self::MAP_LINK_TRIGGER,
			self::MAP_PRIVATE_NO_IMAGE,
			self::MAP_PUBLIC,
			self::MAP_PUBLIC_ONE_GROUP,
			self::MAP_PUBLIC_ONE_GROUP_WRITE,
			'Public map with image',
			self::MAP_PUBLIC_NO_IMAGE
		];

		/*
		 * Editable maps must be shared with read-write permission to the user or user group, and all map elements
		 * (host groups, hosts, triggers and submaps), link indicator triggers and items must be at least readable by
		 * the user.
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
					'editable' => [self::MAP_GROUPS_WRITE, self::MAP_USERS_WRITE, self::MAP_LINK_TRIGGER, self::MAP_LINK_ITEM]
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
					'editable' => [self::MAP_GROUPS_WRITE, self::MAP_USERS_WRITE, self::MAP_LINK_TRIGGER, self::MAP_LINK_ITEM]
				]
			],
			/*
			 * #5 Admin type user ignores map sharing, but host group permissions are still applied. Admin sees all maps
			 * of the database, so only maps of this test are checked.
			 */
			[
				[
					'username' => self::USER_ADMIN,
					'expected' => [
						self::MAP_GROUPS_READ,
						self::MAP_USERS_READ,
						self::MAP_GROUPS_WRITE,
						self::MAP_USERS_WRITE,
						self::MAP_LINK_ITEM,
						self::MAP_LINK_TRIGGER,
						self::MAP_PUBLIC,
						self::MAP_PUBLIC_ONE_GROUP,
						self::MAP_PUBLIC_ONE_GROUP_WRITE,
						self::MAP_PUBLIC_NO_IMAGE
					],
					// Map without image and with only second host group elements is not readable.
					'hidden' => [self::MAP_PRIVATE_NO_IMAGE],
					// All elements are readable, map sharing is not needed.
					'editable' => [self::MAP_PUBLIC_ONE_GROUP, self::MAP_PUBLIC_ONE_GROUP_WRITE, self::MAP_PUBLIC_NO_IMAGE]
				]
			]
		];
	}

	/**
	 * @dataProvider getMapPageData
	 */
	public function testMapSharing_CheckSysmapList($data) {
		// Log in as specific user, to check that correct amount of maps is displayed and editable.
		$this->page->userLogin($data['username'], self::USER_PASSWORD)->open('sysmaps.php')->waitUntilReady();
		$expected_data = CTestArrayHelper::get($data, 'expected', []);
		$table = $this->getTable();

		// Admin type user sees all maps of the database, so only presence of the maps of this test is checked.
		if (array_key_exists('hidden', $data)) {
			foreach ($expected_data as $map) {
				$this->assertTrue($table->findRow('Name', $map)->isPresent(), 'Map "'.$map.'" is not displayed.');
			}

			foreach ($data['hidden'] as $map) {
				$this->assertFalse($table->findRow('Name', $map)->isPresent(), 'Map "'.$map.'" is displayed.');
			}
		}
		else {
			// Check that expected maps are returned in the list.
			$this->assertTableDataColumn($expected_data);

			// Check the displaying amount.
			$this->assertTableStats(count($expected_data));
		}

		// Check checkbox and actions for editable and non-editable maps.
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
	 * Map elements: host, trigger and host group of both host groups, a host that belongs to both host groups,
	 * an image without URLs and a submap.
	 * Readable elements open a menu on click, not readable ones are shown with grayed out icon.
	 * Host in both host groups is readable if the user has read permissions to at least one of these groups.
	 * Image without URLs is readable, but its menu is empty, so nothing opens on click, and it is not grayed out.
	 * Links with indicator trigger or item are always displayed, but the link color is changed by the trigger in
	 * problem state or by the item value only if the indicator trigger or item is readable by the user.
	 */
	public function getMapViewData() {
		$first_group = [self::HOST_1, self::HOST_3, self::TRIGGER_1, self::HOST_GROUP_1, self::MAP_PUBLIC_ONE_GROUP];
		$both_groups = [self::HOST_1, self::HOST_2, self::HOST_3, self::TRIGGER_1, self::TRIGGER_2, self::HOST_GROUP_1,
			self::HOST_GROUP_2, self::MAP_PUBLIC_ONE_GROUP
		];

		return [
			// #0 No permissions to host groups, all elements except image are unavailable.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_PUBLIC,
					'clickable' => [],
					'unavailable' => 8,
					'screenshot' => true
				]
			],
			// #1 Read permissions to one host group.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'map' => self::MAP_PUBLIC,
					'clickable' => $first_group,
					'unavailable' => 3,
					'screenshot' => true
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
					'unavailable' => 0,
					'screenshot' => true
				]
			],
			// #5 Read-write sharing does not give access to map elements.
			[
				[
					'username' => self::USER_NO_PERMISSIONS,
					'map' => self::MAP_USERS_WRITE,
					'clickable' => [],
					'unavailable' => 8
				]
			],
			// #6 Link indicator trigger of the second host group is not readable, link has default color.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'map' => self::MAP_LINK_TRIGGER,
					'clickable' => [self::HOST_1, self::HOST_GROUP_1],
					'unavailable' => 0,
					'link_color' => 'rgb(0, 0, 0)'
				]
			],
			// #7 Link indicator trigger of the second host group is readable, link has the trigger color.
			[
				[
					'username' => self::USER_PERMISSIONS_2,
					'map' => self::MAP_LINK_TRIGGER,
					'clickable' => [self::HOST_1, self::HOST_GROUP_1],
					'unavailable' => 0,
					'link_color' => 'rgb(255, 0, 0)'
				]
			],
			// #8 Link indicator item of the second host group is not readable, link has default color.
			[
				[
					'username' => self::USER_PERMISSIONS_1,
					'map' => self::MAP_LINK_ITEM,
					'clickable' => [self::HOST_1, self::HOST_GROUP_1],
					'unavailable' => 0,
					'link_color' => 'rgb(0, 0, 0)'
				]
			],
			// #9 Link indicator item of the second host group is readable, link has the threshold color.
			[
				[
					'username' => self::USER_PERMISSIONS_2,
					'map' => self::MAP_LINK_ITEM,
					'clickable' => [self::HOST_1, self::HOST_GROUP_1],
					'unavailable' => 0,
					'link_color' => 'rgb(255, 0, 0)'
				]
			]
		];
	}

	/**
	 * Check which map elements are clickable and how many are grayed out in map view mode.
	 *
	 * @dataProvider getMapViewData
	 */
	public function testMapSharing_MapView($data) {
		$sysmapid = self::$sysmapids[$data['map']];
		$selementids = self::$selementids[$data['map']];
		$image_ids = self::$image_selementids[$data['map']];
		$this->page->userLogin($data['username'], self::USER_PASSWORD)->open('zabbix.php?action=map.view&sysmapid='.$sysmapid)
				->waitUntilReady();

		// All map elements are displayed, also not readable ones.
		$images = $this->query('xpath://div[@id="flickerfreescreen_mapimg"]//*[name()="image"]')
				->waitUntilCount(count($selementids) + count($image_ids))->all();

		/*
		 * Take screenshot to check, that correct elements are greyed out. Screenshots are taken for 3 cases: when
		 * all elements are available, not available, and both types are present.
		 */
		if (array_key_exists('screenshot', $data)) {
			$this->assertScreenshot($this->query('class:map-elements')->one(), 'map_view_'.$data['username']);
		}

		// Unavailable elements have 'unavailable=1' parameter in the icon link.
		$unavailable = $this->query('xpath://div[@id="flickerfreescreen_mapimg"]//*[name()="image"]'.
				'[contains(@*[local-name()="href"], "unavailable=1")]')->all()->count();

		// Element names by selementid, to compare clickable elements with the names in data provider.
		$names = array_flip($selementids);
		$clickable = [];

		foreach ($images as $image) {
			$menu = $image->getAttribute('data-menu-popup');
			$selementid = ($menu !== null) ? json_decode($menu, true)['data']['selementid'] : null;

			// Image elements have menu data, but menu without URLs is empty and does not appear on click.
			if ($selementid !== null && !in_array($selementid, $image_ids)) {
				$clickable[] = $names[$selementid];

				// Menu appears on click.
				$image->click();
				CPopupMenuElement::find()->waitUntilVisible()->one()->close();
			}
		}

		$this->assertEqualsCanonicalizing($data['clickable'], $clickable, 'Clickable elements are not correct.');
		$this->assertEquals($data['unavailable'], $unavailable, 'Amount of grayed out elements is not correct.');

		// Link line inherits the color from its group element, so the computed color of the line is checked.
		if (array_key_exists('link_color', $data)) {
			$link = $this->query('css:#flickerfreescreen_mapimg .map-elements line')->one();
			$this->assertEquals($data['link_color'], $link->getCSSValue('stroke'), 'Link color is not correct.');
		}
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
	public function testMapSharing_MapAccessDenied($data) {

		// Expected url, locator of the main component and error message to check.
		$url_selector = [
			'view' => [
				'url' => 'zabbix.php?action=map.view&sysmapid='.self::$sysmapids[$data['map']],
				'selector' => 'id:flickerfreescreen_mapimg',
				'error' => 'Access denied',
				'details' => 'You are logged in as "'.$data['username'].'". You have no permissions to access this page.'
			],
			'edit' => [
				'url' => 'sysmap.php?sysmapid='.self::$sysmapids[$data['map']],
				'selector' => 'class:sysmap-scroll-container',
				'error' => 'No permissions to referred object or it does not exist!'
			]
		];

		$this->page->userLogin($data['username'], self::USER_PASSWORD);

		// Check that map is not displayed for both URLs and correct error message appears.
		foreach ($url_selector as $action) {
			$this->page->open($action['url'])->waitUntilReady();
			$this->assertMessage(TEST_BAD, $action['error'], CTestArrayHelper::get($action, 'details'));
			$this->assertFalse($this->query($action['selector'])->exists());
		}
	}
}
