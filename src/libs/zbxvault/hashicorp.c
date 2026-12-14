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

#include "hashicorp.h"
#include "zbxcommon.h"

#ifdef HAVE_LIBCURL
#	include "zbxhttp.h"
#	include "zbxcurl.h"
#endif

#include "zbxstr.h"
#include "zbxkvs.h"
#include "zbxjson.h"
#include "zbxtime.h"
#include "zbxnum.h"

int	zbx_vault_get_kvs_hashicorp(const char *vault_url, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, const char *path,
		long timeout, zbx_kvs_t *kvs, char **error)
{
#ifndef HAVE_LIBCURL
	ZBX_UNUSED(vault_url);
	ZBX_UNUSED(token);
	ZBX_UNUSED(ssl_cert_file);
	ZBX_UNUSED(ssl_key_file);
	ZBX_UNUSED(path);
	ZBX_UNUSED(timeout);
	ZBX_UNUSED(config_source_ip);
	ZBX_UNUSED(config_ssl_ca_location);
	ZBX_UNUSED(config_ssl_cert_location);
	ZBX_UNUSED(config_ssl_key_location);
	ZBX_UNUSED(kvs);
	*error = zbx_dsprintf(*error, "missing cURL library");
	return FAIL;
#else
	char			*out = NULL, *url, header[MAX_STRING_LEN];
	struct zbx_json_parse	jp, jp_data, jp_data_data;
	int			ret = FAIL;
	long			response_code;

	if (NULL == token)
	{
		*error = zbx_dsprintf(*error, "\"VaultToken\" configuration parameter or \"VAULT_TOKEN\" environment"
				" variable should be defined");
		return FAIL;
	}

	url = zbx_dsprintf(NULL, "%s%s", vault_url, path);

	zbx_snprintf(header, sizeof(header), "X-Vault-Token: %s", token);

	if (SUCCEED != zbx_http_req(url, header, timeout, ssl_cert_file, ssl_key_file, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, &out, NULL,
			&response_code, error))
	{
		goto fail;
	}

	if (200 != response_code && 204 != response_code)
	{
		*error = zbx_dsprintf(*error, "unsuccessful response code \"%ld\"", response_code);
		goto fail;
	}

	if (SUCCEED != zbx_json_open(out, &jp))
	{
		*error = zbx_dsprintf(*error, "cannot parse secrets from vault: %s", zbx_json_strerror());
		goto fail;
	}

	if (SUCCEED != zbx_json_brackets_by_name(&jp, "data", &jp_data))
	{
		*error = zbx_dsprintf(*error, "cannot find the \"%s\" object in the received JSON object.",
				ZBX_PROTO_TAG_DATA);
		goto fail;
	}

	if (SUCCEED != zbx_json_brackets_by_name(&jp_data, "data", &jp_data_data))
	{
		*error = zbx_dsprintf(*error, "cannot find the \"%s\" object in the received \"%s\" JSON object.",
				ZBX_PROTO_TAG_DATA, ZBX_PROTO_TAG_DATA);
		goto fail;
	}

	zbx_kvs_from_json_get(&jp_data_data, kvs);

	ret = SUCCEED;
fail:
	zbx_free(url);
	zbx_free(out);

	return ret;
#endif
}

void	zbx_vault_renew_token_hashicorp(const char *vault_url, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, long timeout)
{
#ifndef HAVE_LIBCURL
	ZBX_UNUSED(vault_url);
	ZBX_UNUSED(token);
	ZBX_UNUSED(ssl_cert_file);
	ZBX_UNUSED(ssl_key_file);
	ZBX_UNUSED(config_source_ip);
	ZBX_UNUSED(config_ssl_ca_location);
	ZBX_UNUSED(config_ssl_cert_location);
	ZBX_UNUSED(config_ssl_key_location);
	ZBX_UNUSED(timeout);
#else
	char			*out = NULL, *error = NULL, header[MAX_STRING_LEN], *url = NULL, *value = NULL;
	size_t			value_alloc = 0;
	struct zbx_json_parse	jp, jp_data;
	long			response_code;
	int			status = FAIL;
	static int		renewable, last_status = SUCCEED;
	static double		next_renew, next_try_after_error;

	if (NULL == token)
		return;

	if (SUCCEED != last_status && zbx_time() < next_try_after_error)
		return;

	zbx_snprintf(header, sizeof(header), "X-Vault-Token: %s", token);

	if (0 == (unsigned long)next_renew)
	{
		url = zbx_dsprintf(NULL, "%s%s", vault_url, "/v1/auth/token/lookup-self");

		if (SUCCEED != zbx_http_req(url, header, timeout, ssl_cert_file, ssl_key_file, config_source_ip,
				config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, &out, NULL,
				&response_code, &error))
		{
			goto out;
		}

		if (200 != response_code && 204 != response_code)
		{
			error = zbx_dsprintf(NULL, "unsuccessful response code \"%ld\"", response_code);
			goto out;
		}

		if (SUCCEED != zbx_json_open(out, &jp))
		{
			error = zbx_dsprintf(NULL, "%s", zbx_json_strerror());
			goto out;
		}

		if (SUCCEED != zbx_json_brackets_by_name(&jp, ZBX_PROTO_TAG_DATA, &jp_data))
		{
			error = zbx_dsprintf(NULL, "cannot find the \"%s\" object in the received JSON object",
					ZBX_PROTO_TAG_DATA);
			goto out;
		}

		next_renew = zbx_time(); /* skip lookup for next calls */

		if (SUCCEED != zbx_json_value_by_name_dyn(&jp_data, "renewable", &value, &value_alloc, NULL) ||
				0 != strcmp(value, "true"))
		{
			zabbix_log(LOG_LEVEL_WARNING, "cannot renew vault token: token is not renewable");
			status = SUCCEED;
			goto out;
		}

		renewable = 1;
		zbx_free(out);
	}

	if (0 != renewable && zbx_time() >= next_renew)
	{
		zbx_uint64_t	ttl;

		url = zbx_dsprintf(url, "%s%s", vault_url, "/v1/auth/token/renew-self");

		if (SUCCEED != zbx_http_req(url, header, timeout, ssl_cert_file, ssl_key_file,
				config_source_ip, config_ssl_ca_location, config_ssl_cert_location,
				config_ssl_key_location, &out, "{}", &response_code, &error))
		{
			goto out;
		}

		if (200 != response_code && 204 != response_code)
		{
			error = zbx_dsprintf(NULL, "unsuccessful response code \"%ld\"", response_code);
			goto out;
		}

		if (SUCCEED != zbx_json_open(out, &jp))
		{
			error = zbx_dsprintf(NULL, "%s", zbx_json_strerror());
			goto out;
		}

		if (SUCCEED != zbx_json_brackets_by_name(&jp, ZBX_PROTO_TAG_AUTH, &jp_data))
		{
			error = zbx_dsprintf(NULL, "cannot find the \"%s\" object in the received JSON object",
					ZBX_PROTO_TAG_AUTH);
			goto out;
		}

		if (FAIL == zbx_json_value_by_name_dyn(&jp_data, ZBX_PROTO_TAG_LEASE_DURATION, &value, &value_alloc,
				NULL))
		{
			error = zbx_dsprintf(NULL, "cannot find the \"%s\" object in the received JSON object",
					ZBX_PROTO_TAG_LEASE_DURATION);
			goto out;
		}

		if (FAIL == zbx_is_uint64(value, &ttl))
		{
			error = zbx_dsprintf(NULL, "\"%s\" is not a valid numeric", ZBX_PROTO_TAG_LEASE_DURATION);
			goto out;
		}

		next_renew = zbx_time() + (double)ttl * 2 / 3;

		zabbix_log(LOG_LEVEL_DEBUG, "Vault token renewed");
	}

	if (FAIL == last_status && 1 == renewable)
		zabbix_log(LOG_LEVEL_WARNING, "Vault token renew is working again");

	status = SUCCEED;
out:
	if (FAIL == status)
	{
		next_try_after_error = zbx_time() + 60;
		if (NULL != error)
		{
			if (SUCCEED == last_status)
				zabbix_log(LOG_LEVEL_WARNING, "Vault token renew started to fail: %s", error);
			else
				zabbix_log(LOG_LEVEL_DEBUG, "Vault token renew failed: %s", error);
		}
	}

	last_status = status;
	zbx_free(value);
	zbx_free(url);
	zbx_free(out);
	zbx_free(error);
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if secret path refers to database credentials configured   *
 *          by VaultDBPath parameter, ignoring URL query and fragment         *
 *                                                                            *
 * Parameters: path         - [IN] normalized secret request path             *
 *             config_vault - [IN]                                            *
 *             kvs          - [IN] not used                                   *
 *                                                                            *
 * Return value: SUCCEED - path refers to database credentials                *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_hashicorp_dbcredid_compare(const char *path, const zbx_config_vault_t *config_vault, zbx_kvs_t *kvs)
{
	size_t	path_len, db_path_len;

	ZBX_UNUSED(kvs);

	if (NULL == config_vault->db_path)
		return FAIL;

	path_len = strcspn(path, "?#");
	db_path_len = strcspn(config_vault->db_path, "?#");

	if (path_len != db_path_len || 0 != zbx_strncasecmp(path, config_vault->db_path, path_len))
		return FAIL;

	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: converts part of secret path to canonical form                    *
 *                                                                            *
 * Parameters: part - [IN] part of secret path                                *
 *             len  - [IN] length of part                                     *
 *                                                                            *
 * Return value: allocated normalized part with leading slash                 *
 *                                                                            *
 ******************************************************************************/
static char	*hashicorp_path_part_normalize(const char *part, size_t len)
{
	char	*tmp;
#ifdef HAVE_LIBCURL
	char	*out;
#endif
	tmp = zbx_dsprintf(NULL, "/%.*s", (int)len, part);
#ifdef HAVE_LIBCURL
	out = zbx_url_path_normalize(tmp);
	zbx_free(tmp);

	return out;
#else
	return tmp;
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if normalized part of secret path has empty path before    *
 *          query and fragment                                                *
 *                                                                            *
 * Parameters: part - [IN] normalized part with leading slash                 *
 *                                                                            *
 * Return value: SUCCEED - path is empty                                      *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
static int	hashicorp_path_part_empty(const char *part)
{
	return 1 >= strcspn(part, "?#") ? SUCCEED : FAIL;
}

/******************************************************************************
 *                                                                            *
 * Purpose: builds normalized secret request path from vault prefix and       *
 *          secret path                                                       *
 *                                                                            *
 * Parameters: prefix - [IN] vault prefix (optional)                          *
 *             path   - [IN] secret path as defined in macro or VaultDBPath   *
 *             error  - [OUT] error message                                   *
 *                                                                            *
 * Return value: allocated request path or NULL if secret path is invalid     *
 *                                                                            *
 ******************************************************************************/
char	*zbx_hashicorp_path_build(const char *prefix, const char *path, char **error)
{
	const char	*separator;
	char		*mount = NULL, *secret = NULL, *vault_path = NULL;
	size_t		len;

	while ('/' == *path)
		path++;

	len = strcspn(path, "?#");

	if (0 == len)
	{
		*error = zbx_strdup(*error, "empty path");
		return NULL;
	}

	if (NULL != prefix && '\0' != *prefix)
	{
		size_t	prefix_len = strlen(prefix);

		secret = hashicorp_path_part_normalize(path, strlen(path));

		if (SUCCEED == hashicorp_path_part_empty(secret))
		{
			*error = zbx_strdup(*error, "empty path");
			goto out;
		}

		if ('/' == prefix[prefix_len - 1])
			prefix_len--;

		vault_path = zbx_dsprintf(NULL, "%.*s%s", (int)prefix_len, prefix, secret);
		goto out;
	}

	if (NULL == (separator = memchr(path, '/', len)))
	{
		*error = zbx_strdup(*error, "cannot find separator \"/\" in path");
		goto out;
	}

	mount = hashicorp_path_part_normalize(path, (size_t)(separator - path));

	if (SUCCEED == hashicorp_path_part_empty(mount))
	{
		*error = zbx_strdup(*error, "empty mount point");
		goto out;
	}

	separator++;
	secret = hashicorp_path_part_normalize(separator, strlen(separator));

	if (SUCCEED == hashicorp_path_part_empty(secret))
	{
		*error = zbx_strdup(*error, "empty secret path");
		goto out;
	}

	vault_path = zbx_dsprintf(NULL, "/v1%s/data%s", mount, secret);
out:
	zbx_free(secret);
	zbx_free(mount);

	return vault_path;
}
