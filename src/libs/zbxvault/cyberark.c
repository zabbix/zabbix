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

#include "zbxjson.h"
#include "zbxhttp.h"

#define ZBX_CYBERARK_SAFE_KEY	"Safe"
#define ZBX_CYBERARK_NAME_KEY	"Name"

static char	*dbcred_safe, *dbcred_name;

static const char	*cyberark_kvs_value(zbx_kvs_t *kvs, const char *key)
{
	zbx_kv_t	*kv, kv_local = {.key = (char *)key};

	if (NULL == (kv = zbx_kvs_search(kvs, &kv_local)))
		return NULL;

	return kv->value;
}

int	zbx_cyberark_kvs_get(const char *vault_url, const char *prefix, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, const char *path,
		long timeout, zbx_kvs_t *kvs, char **error)
{
#ifndef HAVE_LIBCURL
	ZBX_UNUSED(vault_url);
	ZBX_UNUSED(prefix);
	ZBX_UNUSED(token);
	ZBX_UNUSED(ssl_cert_file);
	ZBX_UNUSED(ssl_key_file);
	ZBX_UNUSED(config_source_ip);
	ZBX_UNUSED(config_ssl_ca_location);
	ZBX_UNUSED(config_ssl_cert_location);
	ZBX_UNUSED(config_ssl_key_location);
	ZBX_UNUSED(path);
	ZBX_UNUSED(timeout);
	ZBX_UNUSED(kvs);

	*error = zbx_dsprintf(*error, "missing cURL library");
	return FAIL;
#else
	char			*out = NULL, *url;
	struct zbx_json_parse	jp, jp_data;
	int			ret = FAIL;
	long			response_code;

	ZBX_UNUSED(token);

	if (NULL == prefix || '\0' == *prefix)
		prefix = "/AIMWebService/api/Accounts?";

	url = zbx_dsprintf(NULL, "%s%s%s", vault_url, prefix, path);

	if (SUCCEED != zbx_http_req(url, "Content-Type: application/json", timeout, ssl_cert_file, ssl_key_file,
			config_source_ip, config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location,
			&out, NULL, &response_code, error))
	{
		goto fail;
	}

	if (200 != response_code)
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
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: remembers safe and name of database account                       *
 *                                                                            *
 * Parameters: kvs - [IN] secrets retrieved from VaultDBPath                  *
 *                                                                            *
 ******************************************************************************/
void	zbx_cyberark_dbcred_set(zbx_kvs_t *kvs)
{
	const char	*safe, *name;

	if (NULL == (safe = cyberark_kvs_value(kvs, ZBX_CYBERARK_SAFE_KEY)) ||
			NULL == (name = cyberark_kvs_value(kvs, ZBX_CYBERARK_NAME_KEY)))
	{
		zabbix_log(LOG_LEVEL_WARNING, "cannot retrieve \"%s\" and \"%s\" of database account, Vault macros"
				" will not be checked for database credentials", ZBX_CYBERARK_SAFE_KEY,
				ZBX_CYBERARK_NAME_KEY);
		return;
	}

	dbcred_safe = zbx_strdup(NULL, safe);
	dbcred_name = zbx_strdup(NULL, name);
}

/******************************************************************************
 *                                                                            *
 * Purpose: frees safe and name of database account                           *
 *                                                                            *
 ******************************************************************************/
void	zbx_cyberark_dbcred_clear(void)
{
	zbx_free(dbcred_safe);
	zbx_free(dbcred_name);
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

	if (NULL == dbcred_safe || NULL == dbcred_name)
		return SUCCEED;

	if (NULL == (safe = cyberark_kvs_value(kvs, ZBX_CYBERARK_SAFE_KEY)) ||
			NULL == (name = cyberark_kvs_value(kvs, ZBX_CYBERARK_NAME_KEY)))
	{
		return SUCCEED;
	}

	if (0 != strcasecmp(safe, dbcred_safe) || 0 != strcasecmp(name, dbcred_name))
		return SUCCEED;

	*error = zbx_strdup(*error, "database credentials should not be used with Vault macros");

	return FAIL;
}
