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
#include "zbxhttp.h"

static char		*requested_url;
static const char	*response;

int	__wrap_zbx_http_req(const char *url, const char *header, long timeout, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **out,
		const char *post_data, long *response_code, char **error);

int	__wrap_zbx_http_req(const char *url, const char *header, long timeout, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **out,
		const char *post_data, long *response_code, char **error)
{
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

	requested_url = zbx_strdup(requested_url, url);
	*response_code = 200;
	*out = zbx_strdup(NULL, response);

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
	zbx_kvs_t		kvs;
	char			*error = NULL, *user = NULL, *password = NULL;
	int			expected, returned;

	ZBX_UNUSED(state);

#ifndef HAVE_LIBCURL
	skip();
#endif

	config_vault.name = (char *)zbx_mock_get_parameter_string("in.vault");
	config_vault.url = (char *)"http://vault";
	config_vault.token = (char *)"token";
	config_vault.prefix = get_optional_parameter("in.prefix");
	config_vault.db_path = get_optional_parameter("in.db_path");

	zbx_kvs_create(&kvs, 10);

	if (SUCCEED != zbx_vault_init(&config_vault, &error))
		fail_msg("cannot initialize vault: %s", error);

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.db_secrets"))
	{
		response = zbx_mock_get_parameter_string("in.db_secrets");

		if (SUCCEED != zbx_vault_db_credentials_get(&config_vault, &user, &password, NULL, NULL, NULL, NULL,
				&error))
		{
			fail_msg("cannot get database credentials: %s", error);
		}
	}

	response = zbx_mock_get_parameter_string("in.secrets");
	expected = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.return"));

	returned = zbx_vault_get_kvs(zbx_mock_get_parameter_string("in.path"), &kvs, &config_vault, NULL, NULL, NULL,
			NULL, NULL, &error);

	zbx_mock_assert_result_eq("zbx_vault_get_kvs()", expected, returned);
	zbx_mock_assert_str_eq("requested URL", zbx_mock_get_parameter_string("out.url"), requested_url);
	zbx_mock_assert_int_eq("number of secrets", (int)zbx_mock_get_parameter_uint64("out.secrets"), kvs.num_data);

	if (FAIL == returned && NULL == error)
		fail_msg("error message is not set");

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
	zbx_free(error);
	zbx_free(user);
	zbx_free(password);
	zbx_free(requested_url);
	zbx_free(config_vault.db_path);
	zbx_free(config_vault.prefix);
}
