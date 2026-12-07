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

#include "common.h"
#include "zbxjson.h"
#include "zbxvault.h"
#include "zbxhttp.h"
#include "zbxalgo.h"

#include "log.h"

#define ZBX_VAULT_TIMEOUT	SEC_PER_MIN

extern char	*CONFIG_VAULTTOKEN;
extern char	*CONFIG_VAULTURL;
extern char	*CONFIG_VAULTDBPATH;

extern char	*CONFIG_DBUSER;
extern char	*CONFIG_DBPASSWORD;

zbx_hash_t	zbx_vault_kv_hash(const void *data)
{
	zbx_kv_t	*kv = (zbx_kv_t *)data;

	return ZBX_DEFAULT_STRING_HASH_ALGO(kv->key, strlen(kv->key), ZBX_DEFAULT_HASH_SEED);
}

int	zbx_vault_kv_compare(const void *d1, const void *d2)
{
	return strcmp(((zbx_kv_t *)d1)->key, ((zbx_kv_t *)d2)->key);
}

void	zbx_vault_kv_clean(void *data)
{
	zbx_kv_t	*kv = (zbx_kv_t *)data;

	zbx_free(kv->key);
	zbx_free(kv->value);
}

static void	vault_json_kvs_parse(const struct zbx_json_parse *jp_kvs, zbx_hashset_t *kvs)
{
	char		key[MAX_STRING_LEN], *value = NULL;
	const char	*pnext = NULL;
	size_t		string_alloc = 0;

	while (NULL != (pnext = zbx_json_pair_next(jp_kvs, pnext, key, sizeof(key))))
	{
		zbx_kv_t	kv_local;

		kv_local.key = key;
		if (NULL != (zbx_hashset_search(kvs, &kv_local)))
		{
			zabbix_log(LOG_LEVEL_DEBUG, "key '%s' is multiply defined", key);
			continue;
		}

		if (NULL == zbx_json_decodevalue_dyn(pnext, &value, &string_alloc, NULL))
		{
			zabbix_log(LOG_LEVEL_DEBUG, "invalid tag value starting with %s", pnext);
			continue;
		}

		kv_local.key = zbx_strdup(NULL, key);
		kv_local.value = value;
		value = NULL;
		string_alloc = 0;
		zbx_hashset_insert(kvs, &kv_local, sizeof(zbx_kv_t));
	}

	zbx_free(value);
}

int	zbx_vault_json_kvs_get(const char *path, const struct zbx_json_parse *jp_kvs_paths, zbx_hashset_t *kvs,
		char **error)
{
	const char		*p;
	struct zbx_json_parse	jp_kvs;

	if (NULL != (p = zbx_json_pair_by_name(jp_kvs_paths, path)))
	{
		if (FAIL == zbx_json_brackets_open(p, &jp_kvs))
		{
			*error = zbx_strdup(*error, zbx_json_strerror());
			return FAIL;
		}

		vault_json_kvs_parse(&jp_kvs, kvs);
		return SUCCEED;
	}
	else
	{
		*error = zbx_strdup(*error, "no data");
		return FAIL;
	}
}

/******************************************************************************
 *                                                                            *
 * Purpose: converts secret path to the form used in vault requests           *
 *                                                                            *
 * Parameters: path - [IN] secret path                                        *
 *                                                                            *
 * Return value: allocated normalized path without leading slash              *
 *                                                                            *
 ******************************************************************************/
char	*zbx_vault_path_normalize(const char *path)
{
#ifdef HAVE_LIBCURL
	char	*tmp, *out;

	tmp = zbx_dsprintf(NULL, "/%s", path);
	out = zbx_url_path_normalize(tmp);
	zbx_free(tmp);

	if ('/' == *out)
		memmove(out, out + 1, strlen(out));

	return out;
#else
	return zbx_strdup(NULL, path);
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if normalized secret path can be used in vault requests    *
 *                                                                            *
 * Parameters: path  - [IN] normalized secret path                            *
 *             error - [OUT] error message                                    *
 *                                                                            *
 * Return value: SUCCEED - path is valid                                      *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
static int	vault_path_validate(const char *path, char **error)
{
	size_t	len = strcspn(path, "?#");

	if (0 == len)
	{
		*error = zbx_strdup(*error, "empty path");
		return FAIL;
	}

	if (NULL == memchr(path, '/', len))
	{
		*error = zbx_strdup(*error, "cannot find separator \"/\" in path");
		return FAIL;
	}

	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if secret path refers to database credentials configured   *
 *          by VaultDBPath parameter, ignoring URL query and fragment         *
 *                                                                            *
 * Parameters: path - [IN] normalized secret path                             *
 *                                                                            *
 * Return value: SUCCEED - path refers to database credentials                *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 * Comments: VaultDBPath must be normalized by zbx_vault_init_db_path()       *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_dbcredid_compare(const char *path)
{
	size_t	path_len, db_path_len;

	if (NULL == CONFIG_VAULTDBPATH)
		return FAIL;

	path_len = strcspn(path, "?#");
	db_path_len = strcspn(CONFIG_VAULTDBPATH, "?#");

	if (path_len != db_path_len || 0 != zbx_strncasecmp(path, CONFIG_VAULTDBPATH, path_len))
		return FAIL;

	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves secrets from vault                                      *
 *                                                                            *
 * Parameters: path  - [IN] normalized secret path                            *
 *             kvs   - [OUT] retrieved secrets                                *
 *             error - [OUT] error message                                    *
 *                                                                            *
 * Return value: SUCCEED - secrets were retrieved                             *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
static int	vault_kvs_get(const char *path, zbx_hashset_t *kvs, char **error)
{
#ifndef HAVE_LIBCURL
	ZBX_UNUSED(path);
	ZBX_UNUSED(kvs);
	*error = zbx_dsprintf(*error, "missing cURL library");
	return FAIL;
#else
	char			*out = NULL, *url, header[MAX_STRING_LEN], *left, *right;
	struct zbx_json_parse	jp, jp_data, jp_data_data;
	int			ret = FAIL;
	long			response_code;

	if (NULL == CONFIG_VAULTTOKEN)
	{
		*error = zbx_dsprintf(*error, "\"VaultToken\" configuration parameter or \"VAULT_TOKEN\" environment"
				" variable should be defined");
		return FAIL;
	}

	if (SUCCEED != vault_path_validate(path, error))
		return FAIL;

	zbx_strsplit(path, '/', &left, &right);
	url = zbx_dsprintf(NULL, "%s/v1/%s/data/%s", CONFIG_VAULTURL, left, right);
	zbx_free(right);
	zbx_free(left);

	zbx_snprintf(header, sizeof(header), "X-Vault-Token: %s", CONFIG_VAULTTOKEN);

	if (SUCCEED != zbx_http_get(url, header, ZBX_VAULT_TIMEOUT, &out, &response_code, error))
		goto fail;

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

	vault_json_kvs_parse(&jp_data_data, kvs);

	ret = SUCCEED;
fail:
	zbx_free(url);
	zbx_free(out);

	return ret;
#endif
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves secrets for vault macros                                *
 *                                                                            *
 * Parameters: path  - [IN] secret path as defined in macro                   *
 *             kvs   - [OUT] retrieved secrets                                *
 *             error - [OUT] error message                                    *
 *                                                                            *
 * Return value: SUCCEED - secrets were retrieved                             *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_kvs_get(const char *path, zbx_hashset_t *kvs, char **error)
{
	char	*path_norm;
	int	ret = FAIL;

	path_norm = zbx_vault_path_normalize(path);

	if (SUCCEED != vault_kvs_get(path_norm, kvs, error))
		goto out;

	if (SUCCEED == zbx_vault_dbcredid_compare(path_norm))
	{
		*error = zbx_strdup(*error, "database credentials should not be used with Vault macros");
		zbx_hashset_clear(kvs);
		goto out;
	}

	ret = SUCCEED;
out:
	zbx_free(path_norm);

	return ret;
}

int	zbx_vault_init_token_from_env(char **error)
{
#if defined(HAVE_GETENV) && defined(HAVE_UNSETENV)
	char	*ptr;

	if (NULL == (ptr = getenv("VAULT_TOKEN")))
		return SUCCEED;

	if (NULL != CONFIG_VAULTTOKEN)
	{
		*error = zbx_dsprintf(*error, "both \"VaultToken\" configuration parameter"
				" and \"VAULT_TOKEN\" environment variable are defined");
		return FAIL;
	}

	CONFIG_VAULTTOKEN = zbx_strdup(NULL, ptr);
	unsetenv("VAULT_TOKEN");
#endif
	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: normalizes and validates VaultDBPath                              *
 *                                                                            *
 * Parameters: error - [OUT] error message                                    *
 *                                                                            *
 * Return value: SUCCEED - VaultDBPath is not set or is valid                 *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_init_db_path(char **error)
{
	char	*db_path, *err = NULL;

	if (NULL == CONFIG_VAULTDBPATH)
		return SUCCEED;

	db_path = zbx_vault_path_normalize(CONFIG_VAULTDBPATH);

	if (SUCCEED != vault_path_validate(db_path, &err))
	{
		*error = zbx_dsprintf(*error, "invalid \"VaultDBPath\" configuration parameter \"%s\": %s",
				CONFIG_VAULTDBPATH, err);
		zbx_free(err);
		zbx_free(db_path);
		return FAIL;
	}

	zbx_free(CONFIG_VAULTDBPATH);
	CONFIG_VAULTDBPATH = db_path;

	return SUCCEED;
}

int	zbx_vault_init_db_credentials(char **error)
{
	int		ret = FAIL;
	zbx_hashset_t	kvs;
	zbx_kv_t	*kv_username, *kv_password, kv_local;

	if (NULL == CONFIG_VAULTDBPATH)
		return SUCCEED;

	if (NULL != CONFIG_DBUSER)
	{
		*error = zbx_dsprintf(*error, "\"DBUser\" configuration parameter cannot be used when \"VaultDBPath\""
				" is defined");
		return FAIL;
	}

	if (NULL != CONFIG_DBPASSWORD)
	{
		*error = zbx_dsprintf(*error, "\"DBPassword\" configuration parameter cannot be used when"
				" \"VaultDBPath\" is defined");
		return FAIL;
	}

	if (SUCCEED != zbx_vault_init_db_path(error))
		return FAIL;

	zbx_hashset_create_ext(&kvs, 2, zbx_vault_kv_hash, zbx_vault_kv_compare, zbx_vault_kv_clean,
			ZBX_DEFAULT_MEM_MALLOC_FUNC, ZBX_DEFAULT_MEM_REALLOC_FUNC, ZBX_DEFAULT_MEM_FREE_FUNC);

	if (SUCCEED != vault_kvs_get(CONFIG_VAULTDBPATH, &kvs, error))
		goto fail;

	kv_local.key = ZBX_PROTO_TAG_USERNAME;

	if (NULL == (kv_username = (zbx_kv_t *)zbx_hashset_search(&kvs, &kv_local)))
	{
		*error = zbx_dsprintf(*error, "cannot retrieve value of key \"%s\"", ZBX_PROTO_TAG_USERNAME);
		goto fail;
	}

	kv_local.key = ZBX_PROTO_TAG_PASSWORD;

	if (NULL == (kv_password = (zbx_kv_t *)zbx_hashset_search(&kvs, &kv_local)))
	{
		*error = zbx_dsprintf(*error, "cannot retrieve value of key \"%s\"", ZBX_PROTO_TAG_PASSWORD);
		goto fail;
	}

	CONFIG_DBUSER = zbx_strdup(NULL, kv_username->value);
	CONFIG_DBPASSWORD = zbx_strdup(NULL, kv_password->value);

	ret = SUCCEED;
fail:
	zbx_hashset_destroy(&kvs);

	return ret;
}
