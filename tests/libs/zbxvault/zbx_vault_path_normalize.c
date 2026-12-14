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
	char	*error = NULL, *path, *path_full, *path_twice;
	int	expected_init = SUCCEED, expected_build = SUCCEED, ret;

	ZBX_UNUSED(state);

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.db_path"))
		CONFIG_VAULTDBPATH = zbx_strdup(NULL, zbx_mock_get_parameter_string("in.db_path"));

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.init"))
		expected_init = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.init"));

	/* builds and normalizes VaultDBPath */
	ret = zbx_vault_init_db_path(&error);
	zbx_mock_assert_result_eq("zbx_vault_init_db_path()", expected_init, ret);

	if (SUCCEED != ret)
	{
		zbx_mock_assert_ptr_ne("error message", NULL, error);
		goto out;
	}

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.db_path"))
	{
		zbx_mock_assert_str_eq("normalized VaultDBPath", zbx_mock_get_parameter_string("out.db_path"),
				CONFIG_VAULTDBPATH);
	}

	if (ZBX_MOCK_SUCCESS != zbx_mock_parameter_exists("in.path"))
		goto out;

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.build"))
		expected_build = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.build"));

	path_full = zbx_vault_path_build(zbx_mock_get_parameter_string("in.path"), &error);
	zbx_mock_assert_result_eq("path build", expected_build, NULL == path_full ? FAIL : SUCCEED);

	if (NULL == path_full)
	{
		zbx_mock_assert_ptr_ne("error message", NULL, error);
		goto out;
	}

	path = zbx_vault_path_normalize(path_full);
	zbx_free(path_full);
	zbx_mock_assert_str_eq("normalized path", zbx_mock_get_parameter_string("out.path"), path);

	/* normalized path must not change after repeated normalization */
	path_twice = zbx_vault_path_normalize(path);
	zbx_mock_assert_str_eq("repeatedly normalized path", path, path_twice);

	zbx_free(path_twice);
	zbx_free(path);
out:
	zbx_free(error);
	zbx_free(CONFIG_VAULTDBPATH);
}
