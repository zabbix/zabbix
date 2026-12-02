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

#include "cyberark.h"

#ifdef HAVE_LIBCURL
#	include "zbxhttp.h"
#endif

#include "zbxjson.h"
#include "zbxstr.h"
#include "zbxalgo.h"

#define ZBX_CYBERARK_SAFE_KEY	"Safe"
#define ZBX_CYBERARK_NAME_KEY	"Name"

static zbx_vector_ptr_pair_t	dbcred_attrs;

static const char	*cyberark_kvs_value(zbx_kvs_t *kvs, const char *key)
{
	zbx_kv_t	*kv, kv_local = {.key = (char *)key};

	if (NULL == (kv = zbx_kvs_search(kvs, &kv_local)))
		return NULL;

	return kv->value;
}

int	zbx_vault_get_kvs_cyberark(const char *vault_url, const char *prefix, const char *token, const char *approle,
		const char *ssl_cert_file, const char *ssl_key_file, const char *config_source_ip,
		const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, const char *path, long timeout, zbx_kvs_t *kvs,
		int *vault_ret, char **error)
{
#ifndef HAVE_LIBCURL
	ZBX_UNUSED(vault_url);
	ZBX_UNUSED(prefix);
	ZBX_UNUSED(token);
	ZBX_UNUSED(approle);
	ZBX_UNUSED(ssl_cert_file);
	ZBX_UNUSED(ssl_key_file);
	ZBX_UNUSED(config_source_ip);
	ZBX_UNUSED(config_ssl_ca_location);
	ZBX_UNUSED(config_ssl_cert_location);
	ZBX_UNUSED(config_ssl_key_location);
	ZBX_UNUSED(path);
	ZBX_UNUSED(timeout);
	ZBX_UNUSED(kvs);
	ZBX_UNUSED(vault_ret);

	*error = zbx_dsprintf(*error, "missing cURL library");
	return FAIL;
#else
#define ZBX_HTTP_STATUS_CODE_OK	200

	char			*out = NULL, *url;
	struct zbx_json_parse	jp, jp_data;
	int			ret = FAIL;
	long			response_code;

	ZBX_UNUSED(token);
	ZBX_UNUSED(vault_ret);
	ZBX_UNUSED(approle);

	if (NULL == prefix || '\0' == *prefix)
		prefix = "/AIMWebService/api/Accounts?";

	url = zbx_dsprintf(NULL, "%s%s%s", vault_url, prefix, path);

	if (SUCCEED != zbx_http_req(url, "Content-Type: application/json", timeout, ssl_cert_file, ssl_key_file,
			config_source_ip, config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location,
			&out, NULL, &response_code, error))
	{
		goto fail;
	}

	if (ZBX_HTTP_STATUS_CODE_OK != response_code)
	{
		*error = zbx_dsprintf(*error, "unsuccessful response code \"%ld\"", response_code);
		goto fail;
	}

	if (SUCCEED != zbx_json_open(out, &jp))
	{
		*error = zbx_dsprintf(*error, "cannot parse secrets from vault: %s", zbx_json_strerror());
		goto fail;
	}

	if (SUCCEED != zbx_json_brackets_open(out, &jp_data))
	{
		*error = zbx_dsprintf(*error, "cannot parse secrets from vault: %s", zbx_json_strerror());
		goto fail;
	}

	zbx_kvs_from_json_get(&jp_data, kvs);

	ret = SUCCEED;
fail:
	zbx_free(url);
	zbx_free(out);

	return ret;

#undef ZBX_HTTP_STATUS_CODE_OK
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: remembers safe and name of database account                       *
 *                                                                            *
 * Parameters: kvs - [IN] secrets retrieved from VaultDBPath or from          *
 *                        TelemetryProvider vault_path                        *
 *                                                                            *
 ******************************************************************************/
void	zbx_cyberark_dbcred_add(zbx_kvs_t *kvs)
{
	const char	*safe, *name;
	zbx_ptr_pair_t	pair;

	if (NULL == (safe = cyberark_kvs_value(kvs, ZBX_CYBERARK_SAFE_KEY)) ||
			NULL == (name = cyberark_kvs_value(kvs, ZBX_CYBERARK_NAME_KEY)))
	{
		zabbix_log(LOG_LEVEL_WARNING, "cannot retrieve \"%s\" and \"%s\" of database account, Vault macros"
				" will not be checked for database credentials", ZBX_CYBERARK_SAFE_KEY,
				ZBX_CYBERARK_NAME_KEY);
		return;
	}

	if (NULL == dbcred_attrs.values)
		zbx_vector_ptr_pair_create(&dbcred_attrs);

	pair.first = zbx_strdup(NULL, safe);
	pair.second = zbx_strdup(NULL, name);
	zbx_vector_ptr_pair_append(&dbcred_attrs, pair);
}

/******************************************************************************
 *                                                                            *
 * Purpose: frees safe and name of database accounts                          *
 *                                                                            *
 ******************************************************************************/
void	zbx_cyberark_dbcred_clear(void)
{
	if (NULL == dbcred_attrs.values)
		return;

	for (int i = 0; i < dbcred_attrs.values_num; i++)
	{
		zbx_free(dbcred_attrs.values[i].first);
		zbx_free(dbcred_attrs.values[i].second);
	}

	zbx_vector_ptr_pair_destroy(&dbcred_attrs);
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks that secrets do not belong to database account             *
 *                                                                            *
 * Parameters: kvs   - [IN] secrets retrieved for Vault macro                 *
 *             error - [OUT] error message                                    *
 *                                                                            *
 * Return value: FAIL    - secrets belong to database account                 *
 *               SUCCEED - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_cyberark_dbcred_check(zbx_kvs_t *kvs, char **error)
{
	const char	*safe, *name;

	if (0 == dbcred_attrs.values_num)
		return SUCCEED;

	if (NULL == (safe = cyberark_kvs_value(kvs, ZBX_CYBERARK_SAFE_KEY)) ||
			NULL == (name = cyberark_kvs_value(kvs, ZBX_CYBERARK_NAME_KEY)))
	{
		return SUCCEED;
	}

	for (int i = 0; i < dbcred_attrs.values_num; i++)
	{
		if (0 == strcasecmp(safe, (const char *)dbcred_attrs.values[i].first) &&
				0 == strcasecmp(name, (const char *)dbcred_attrs.values[i].second))
		{
			*error = zbx_strdup(*error, "database credentials should not be used with Vault macros");
			return FAIL;
		}
	}

	return SUCCEED;
}
