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
#include "zbxstr.h"
#include "zbxhttp.h"

int	__wrap_zbx_http_req(const char *url, const char *header, long timeout, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **out,
		const char *post_data, long *response_code, char **error);

/* emulates both HashiCorp and CyberArk responses with database credentials */
int	__wrap_zbx_http_req(const char *url, const char *header, long timeout, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **out,
		const char *post_data, long *response_code, char **error)
{
	ZBX_UNUSED(url);
	ZBX_UNUSED(header);
	ZBX_UNUSED(timeout);
	ZBX_UNUSED(ssl_cert_file);
	ZBX_UNUSED(ssl_key_file);
	ZBX_UNUSED(config_source_ip);
	ZBX_UNUSED(config_ssl_ca_location);
	ZBX_UNUSED(config_ssl_cert_location);
	ZBX_UNUSED(config_ssl_key_location);
	ZBX_UNUSED(post_data);
	ZBX_UNUSED(error);

	*response_code = 200;
	*out = zbx_strdup(NULL, "{\"data\":{\"data\":{\"username\":\"clickhouse\",\"password\":\"secret\"}},"
		"\"UserName\":\"clickhouse\",\"Content\":\"secret\",\"Safe\":\"safe\",\"Name\":\"clickhouse\"}");

	return SUCCEED;
}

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

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.telemetry_paths"))
	{
		zbx_mock_handle_t	hpaths, hpath;
		const char		*telemetry_path;

		hpaths = zbx_mock_get_parameter_handle("in.telemetry_paths");

		while (ZBX_MOCK_SUCCESS == zbx_mock_vector_element(hpaths, &hpath))
		{
			char	*username = NULL, *password = NULL;

			if (ZBX_MOCK_SUCCESS != zbx_mock_string(hpath, &telemetry_path))
				fail_msg("invalid telemetry path");

			if (SUCCEED != zbx_vault_apm_db_credentials_get(&config_vault, &username, &password,
					telemetry_path, NULL, NULL, NULL, NULL, &error))
			{
				fail_msg("cannot get telemetry credentials: %s", error);
			}

			zbx_free(username);
			zbx_free(password);
		}
	}

	path = zbx_vault_path_normalize(zbx_mock_get_parameter_string("in.path"));
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	zbx_mock_assert_result_eq("zbx_vault_dbcredid_path_match()", expected,
			zbx_vault_dbcredid_path_match(&config_vault, path));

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

	zbx_free(path);
	zbx_free(config_vault.prefix);
	zbx_free(config_vault.db_path);
}
