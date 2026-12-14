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

#include "zbxmocktest.h"
#include "zbxmockdata.h"
#include "zbxmockutil.h"
#include "zbxmockassert.h"

#include "zbxvault.h"
#include "../../../src/libs/zbxvault/hashicorp.h"
#include "../../../src/libs/zbxvault/cyberark.h"

static char	*get_optional_parameter(const char *path)
{
	if (ZBX_MOCK_SUCCESS != zbx_mock_parameter_exists(path))
		return NULL;

	return zbx_strdup(NULL, zbx_mock_get_parameter_string(path));
}

void	zbx_mock_test_entry(void **state)
{
	zbx_config_vault_t	config_vault = {0};
	char			*error = NULL, *path, *path_full, *path_twice;
	int			expected_init = SUCCEED, expected_build = SUCCEED, ret;

	ZBX_UNUSED(state);

#ifndef HAVE_LIBCURL
	/* HashiCorp paths are normalized only with cURL library */
	skip();
#endif

	config_vault.name = (char *)zbx_mock_get_parameter_string("in.vault");
	config_vault.prefix = get_optional_parameter("in.prefix");
	config_vault.db_path = get_optional_parameter("in.db_path");

	if (0 == strcmp(config_vault.name, "HashiCorp"))
		config_vault.token = (char *)"token";

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.init"))
		expected_init = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.init"));

	/* builds and normalizes VaultDBPath */
	ret = zbx_vault_init(&config_vault, &error);
	zbx_mock_assert_result_eq("zbx_vault_init()", expected_init, ret);

	if (SUCCEED != ret)
	{
		zbx_mock_assert_ptr_ne("error message", NULL, error);
		goto out;
	}

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.db_path"))
	{
		zbx_mock_assert_str_eq("normalized VaultDBPath", zbx_mock_get_parameter_string("out.db_path"),
				config_vault.db_path);
	}

	if (ZBX_MOCK_SUCCESS != zbx_mock_parameter_exists("in.path"))
		goto out;

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("out.build"))
		expected_build = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.build"));

	if (0 == strcmp(config_vault.name, "HashiCorp"))
	{
		path_full = zbx_hashicorp_path_build(config_vault.prefix, zbx_mock_get_parameter_string("in.path"),
				&error);
	}
	else
	{
		path_full = zbx_cyberark_path_build(config_vault.prefix, zbx_mock_get_parameter_string("in.path"),
				&error);
	}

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
	zbx_free(config_vault.db_path);
	zbx_free(config_vault.prefix);
}
