/*
** Zabbix
** Copyright (C) 2001-2026 Zabbix SIA
**
** This program is free software; you can redistribute it and/or modify
** it under the terms of the GNU General Public License as published by
** the Free Software Foundation; either version 2 of the License, or
** (at your option) any later version.
**
** This program is distributed in the hope that it will be useful,
** but WITHOUT ANY WARRANTY; without even the implied warranty of
** MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
** GNU General Public License for more details.
**
** You should have received a copy of the GNU General Public License
** along with this program; if not, write to the Free Software
** Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
**/

#include "zbxmocktest.h"
#include "zbxmockdata.h"
#include "zbxmockutil.h"
#include "zbxmockassert.h"

#include "common.h"
#include "zbxjson.h"
#include "zbxvault.h"

extern char	*CONFIG_VAULTDBPATH;

void	zbx_mock_test_entry(void **state)
{
	char	*error = NULL, *path, *path_full;
	int	expected;

	ZBX_UNUSED(state);

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.db_path"))
		CONFIG_VAULTDBPATH = zbx_strdup(NULL, zbx_mock_get_parameter_string("in.db_path"));

	/* builds and normalizes VaultDBPath */
	if (SUCCEED != zbx_vault_init_db_path(&error))
		fail_msg("cannot initialize VaultDBPath: %s", error);

	if (NULL == (path_full = zbx_vault_path_build(zbx_mock_get_parameter_string("in.path"), &error)))
		fail_msg("cannot build path: %s", error);

	path = zbx_vault_path_normalize(path_full);
	zbx_free(path_full);
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	zbx_mock_assert_result_eq("zbx_vault_dbcredid_compare()", expected, zbx_vault_dbcredid_compare(path));

	zbx_free(path);
	zbx_free(CONFIG_VAULTDBPATH);
}
