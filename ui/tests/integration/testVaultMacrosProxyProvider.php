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

require_once dirname(__FILE__).'/testVaultMacrosProxy.php';

/**
 * Re-runs the testVaultMacros suite with hosts monitored by active proxy that retrieves Vault macro values from Vault
 * itself ("proxy_secrets_provider" setting). Proxy also reads its database credentials (VaultDBPath) and ClickHouse
 * credentials (TelemetryProvider vault_path) from Vault, macros must not expose them.
 *
 * @required-components server, proxy
 * @suite-components-reuse true
 * @configurationDataProvider withoutPrefixConfigurationProvider
 * @onAfter clearData
 */
class testVaultMacrosProxyProvider extends testVaultMacrosProxy {

	const HOST_NAME_SUFFIX = '_proxy_provider';
	const PROXY_NAME = 'test_vault_macros_proxy_provider';
	const SECRETS_PROVIDER = ZBX_PROXY_SECRETS_PROVIDER_PROXY;
	const PROXY_READS_VAULT = true;
}
