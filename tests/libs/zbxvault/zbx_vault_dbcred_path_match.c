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

static char	*get_optional_parameter(const char *path)
{
	if (ZBX_MOCK_SUCCESS != zbx_mock_parameter_exists(path))
		return NULL;

	return zbx_strdup(NULL, zbx_mock_get_parameter_string(path));
}

void	zbx_mock_test_entry(void **state)
{
	zbx_config_vault_t	config_vault = {0};
	char			*error = NULL, *path;
	const char		*key;
	int			expected;

	ZBX_UNUSED(state);

#ifndef HAVE_LIBCURL
	/* HashiCorp paths are normalized only with cURL library */
	skip();
#endif

	config_vault.name = (char *)zbx_mock_get_parameter_string("in.vault");
	config_vault.db_path = get_optional_parameter("in.db_path");
	config_vault.prefix = get_optional_parameter("in.prefix");

	if (0 == strcmp(config_vault.name, "HashiCorp"))
		config_vault.token = (char *)"token";

	/* normalizes VaultDBPath */
	if (SUCCEED != zbx_vault_init(&config_vault, &error))
		fail_msg("cannot initialize vault: %s", error);

	path = zbx_vault_path_normalize(zbx_mock_get_parameter_string("in.path"));
	key = zbx_mock_get_parameter_string("in.key");
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	zbx_mock_assert_result_eq("zbx_vault_dbcred_path_match()", expected,
			zbx_vault_dbcred_path_match(&config_vault, path, key));

	zbx_free(path);
	zbx_free(config_vault.prefix);
	zbx_free(config_vault.db_path);
}
