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

#include "zbxjson.h"
#include "zbxkvs.h"
#include "zbxstr.h"
#include "zbxvault.h"
#include "../../../src/libs/zbxvault/cyberark.h"

static void	kvs_from_json(const char *json, zbx_kvs_t *kvs)
{
	struct zbx_json_parse	jp;

	if (SUCCEED != zbx_json_open(json, &jp))
		fail_msg("invalid JSON: %s", json);

	zbx_kvs_from_json_get(&jp, kvs);
}

void	zbx_mock_test_entry(void **state)
{
	zbx_config_vault_t	config_vault = {0};
	zbx_kvs_t		db_kvs, telemetry_kvs, kvs;
	const char		*path = NULL;
	int			expected, returned;

	ZBX_UNUSED(state);

	zbx_kvs_create(&db_kvs, 10);
	zbx_kvs_create(&telemetry_kvs, 10);
	zbx_kvs_create(&kvs, 10);

	kvs_from_json(zbx_mock_get_parameter_string("in.db"), &db_kvs);
	zbx_cyberark_dbcredid_add(&config_vault, &db_kvs);

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.telemetry"))
	{
		kvs_from_json(zbx_mock_get_parameter_string("in.telemetry"), &telemetry_kvs);
		zbx_cyberark_dbcredid_add(&config_vault, &telemetry_kvs);
	}

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.path"))
		path = zbx_mock_get_parameter_string("in.path");

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.db_path"))
		config_vault.db_path = (char *)zbx_mock_get_parameter_string("in.db_path");

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.telemetry_path"))
	{
		zbx_vector_str_create(&config_vault.dbcredid_paths);
		zbx_vector_str_append(&config_vault.dbcredid_paths,
				zbx_strdup(NULL, zbx_mock_get_parameter_string("in.telemetry_path")));
	}

	kvs_from_json(zbx_mock_get_parameter_string("in.secrets"), &kvs);
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	returned = zbx_cyberark_dbcredid_compare(path, &config_vault, &kvs);
	zbx_mock_assert_result_eq("zbx_cyberark_dbcredid_compare()", expected, returned);

	if (NULL != config_vault.dbcredid_paths.values)
	{
		zbx_vector_str_clear_ext(&config_vault.dbcredid_paths, zbx_str_free);
		zbx_vector_str_destroy(&config_vault.dbcredid_paths);
	}

	if (NULL != config_vault.dbcredid_attrs.values)
	{
		for (int i = 0; i < config_vault.dbcredid_attrs.values_num; i++)
		{
			zbx_free(config_vault.dbcredid_attrs.values[i].first);
			zbx_free(config_vault.dbcredid_attrs.values[i].second);
		}

		zbx_vector_ptr_pair_destroy(&config_vault.dbcredid_attrs);
	}

	zbx_kvs_destroy(&kvs);
	zbx_kvs_destroy(&telemetry_kvs);
	zbx_kvs_destroy(&db_kvs);
}
