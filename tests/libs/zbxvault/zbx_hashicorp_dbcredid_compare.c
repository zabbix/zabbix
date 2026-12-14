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
#include "../../../src/libs/zbxvault/hashicorp.h"

int	__wrap_zbx_http_req(const char *url, const char *header, long timeout, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **out,
		const char *post_data, long *response_code, char **error);

/* emulates response with database credentials */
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
	*out = zbx_strdup(NULL, "{\"data\":{\"data\":{\"username\":\"clickhouse\",\"password\":\"secret\"}}}");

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
	char			*error = NULL, *path, *path_full;
	int			expected;

	ZBX_UNUSED(state);

#ifndef HAVE_LIBCURL
	/* HashiCorp paths are normalized only with cURL library */
	skip();
#endif

	config_vault.name = (char *)"HashiCorp";
	config_vault.token = (char *)"token";
	config_vault.db_path = get_optional_parameter("in.db_path");
	config_vault.prefix = get_optional_parameter("in.prefix");

	/* builds and normalizes VaultDBPath */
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

	if (NULL == (path_full = zbx_hashicorp_path_build(config_vault.prefix,
			zbx_mock_get_parameter_string("in.path"), &error)))
	{
		fail_msg("cannot build path: %s", error);
	}

	path = zbx_vault_path_normalize(path_full);
	zbx_free(path_full);
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	zbx_mock_assert_result_eq("zbx_hashicorp_dbcredid_compare()", expected,
			zbx_hashicorp_dbcredid_compare(path, &config_vault, NULL));

	if (NULL != config_vault.dbcredid_paths.values)
	{
		zbx_vector_str_clear_ext(&config_vault.dbcredid_paths, zbx_str_free);
		zbx_vector_str_destroy(&config_vault.dbcredid_paths);
	}

	zbx_free(path);
	zbx_free(config_vault.prefix);
	zbx_free(config_vault.db_path);
}
