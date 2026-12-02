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

#include "zbxvault.h"
#include "hashicorp.h"
#include "cyberark.h"

#include "zbxkvs.h"
#include "zbxstr.h"
#include "zbxalgo.h"

#define ZBX_VAULT_TIMEOUT	SEC_PER_MIN

typedef	int (*zbx_vault_kvs_get_cb_t)(const char *vault_url, const char *prefix, const char *token,
		const char *ssl_cert_file, const char *ssl_key_file, const char *config_source_ip,
		const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, const char *path, long timeout, zbx_kvs_t *kvs, char **error);

typedef	void (*zbx_vault_kvs_renew_cb_t)(const char *vault_url, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, long timeout);

typedef	char *(*zbx_vault_path_normalize_cb_t)(const char *prefix, const char *path);
typedef	int (*zbx_vault_path_validate_cb_t)(const char *prefix, const char *path, char **error);
typedef	void (*zbx_vault_dbcred_set_cb_t)(zbx_kvs_t *kvs);
typedef	int (*zbx_vault_dbcred_check_cb_t)(zbx_kvs_t *kvs, char **error);
typedef	void (*zbx_vault_dbcred_clear_cb_t)(void);

static zbx_vault_kvs_get_cb_t		zbx_vault_kvs_get_cb;
static zbx_vault_kvs_renew_cb_t		zbx_vault_kvs_renew_cb;
static zbx_vault_path_normalize_cb_t	zbx_vault_path_normalize_cb;
static zbx_vault_path_validate_cb_t	zbx_vault_path_validate_cb;
static zbx_vault_dbcred_set_cb_t	zbx_vault_dbcred_set_cb;
static zbx_vault_dbcred_check_cb_t	zbx_vault_dbcred_check_cb;
static zbx_vault_dbcred_clear_cb_t	zbx_vault_dbcred_clear_cb;
static const char			*zbx_vault_dbuser_key, *zbx_vault_dbpassword_key;
static const char			*zbx_vault_prefix;
static ZBX_THREAD_LOCAL zbx_hashset_t	dbcred_errpaths;

/******************************************************************************
 *                                                                            *
 * Purpose: initializes vault, normalizes and validates VaultDBPath           *
 *                                                                            *
 * Parameters: config_vault - [IN/OUT]                                        *
 *             error        - [OUT] error message                             *
 *                                                                            *
 * Return value: SUCCEED - vault was initialized                              *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_init(zbx_config_vault_t *config_vault, char **error)
{
#define ZBX_HASHICORP_NAME		"HashiCorp"
#define ZBX_HASHICORP_DBUSER_KEY	"username"
#define ZBX_HASHICORP_DBPASSWORD_KEY	"password"

#define ZBX_CYBERARK_NAME		"CyberArk"
#define ZBX_CYBERARK_DBUSER_KEY		"UserName"
#define ZBX_CYBERARK_DBPASSWORD_KEY	"Content"
	if (NULL == config_vault->name || '\0' == *(config_vault->name) || 0 == strcmp(config_vault->name,
			ZBX_HASHICORP_NAME))
	{
		if (NULL == config_vault->token && 0 == zbx_strcmp_null(config_vault->name, ZBX_HASHICORP_NAME))
		{
			*error = zbx_dsprintf(*error, "\"Vault\" value \"%s\" requires \"VaultToken\" configuration"
					" parameter or \"VAULT_TOKEN\" environment variable", config_vault->name);
			return FAIL;
		}

		zbx_vault_kvs_get_cb = zbx_hashicorp_kvs_get;
		zbx_vault_kvs_renew_cb = zbx_hashicorp_renew_token;
		zbx_vault_path_normalize_cb = zbx_hashicorp_path_normalize;
		zbx_vault_path_validate_cb = zbx_hashicorp_path_validate;
		zbx_vault_dbuser_key = ZBX_HASHICORP_DBUSER_KEY;
		zbx_vault_dbpassword_key = ZBX_HASHICORP_DBPASSWORD_KEY;
	}
	else if (0 == strcmp(config_vault->name, ZBX_CYBERARK_NAME))
	{
		if (NULL != config_vault->token)
		{
			*error = zbx_dsprintf(*error, "\"Vault\" value \"%s\" cannot be used when \"VaultToken\""
					" configuration parameter or \"VAULT_TOKEN\" environment variable is defined",
					config_vault->name);
			return FAIL;
		}

		zbx_vault_kvs_get_cb = zbx_cyberark_kvs_get;
		zbx_vault_dbcred_set_cb = zbx_cyberark_dbcred_set;
		zbx_vault_dbcred_check_cb = zbx_cyberark_dbcred_check;
		zbx_vault_dbcred_clear_cb = zbx_cyberark_dbcred_clear;
		zbx_vault_dbuser_key = ZBX_CYBERARK_DBUSER_KEY;
		zbx_vault_dbpassword_key = ZBX_CYBERARK_DBPASSWORD_KEY;
	}
	else
	{
		*error = zbx_dsprintf(*error, "invalid \"Vault\" configuration parameter: '%s'", config_vault->name);
		return FAIL;
	}

	zbx_vault_prefix = config_vault->prefix;

	if (NULL != config_vault->db_path)
	{
		char	*db_path, *err = NULL;

		db_path = zbx_vault_path_normalize(config_vault->db_path);

		if (NULL != zbx_vault_path_validate_cb &&
				SUCCEED != zbx_vault_path_validate_cb(zbx_vault_prefix, db_path, &err))
		{
			*error = zbx_dsprintf(*error, "invalid \"VaultDBPath\" configuration parameter \"%s\": %s",
					config_vault->db_path, err);
			zbx_free(err);
			zbx_free(db_path);
			return FAIL;
		}

		zbx_free(config_vault->db_path);
		config_vault->db_path = db_path;
	}

	return SUCCEED;
#undef ZBX_HASHICORP_NAME
#undef ZBX_HASHICORP_DBUSER_KEY
#undef ZBX_HASHICORP_DBPASSWORD_KEY

#undef ZBX_CYBERARK_NAME
#undef ZBX_CYBERARK_DBUSER_KEY
#undef ZBX_CYBERARK_DBPASSWORD_KEY
}

void	zbx_vault_renew_token(const zbx_config_vault_t *config_vault,
		const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location)
{
	if (NULL == zbx_vault_kvs_renew_cb)
		return;

	zbx_vault_kvs_renew_cb(config_vault->url, config_vault->token, config_vault->tls_cert_file,
			config_vault->tls_key_file, config_source_ip, config_ssl_ca_location,
			config_ssl_cert_location, config_ssl_key_location, ZBX_VAULT_TIMEOUT);
}

/******************************************************************************
 *                                                                            *
 * Purpose: converts secret path to the form used in vault requests           *
 *                                                                            *
 * Parameters: path - [IN] secret path                                        *
 *                                                                            *
 * Return value: allocated normalized path                                    *
 *                                                                            *
 ******************************************************************************/
char	*zbx_vault_path_normalize(const char *path)
{
	if (NULL == zbx_vault_path_normalize_cb)
		return zbx_strdup(NULL, path);

	return zbx_vault_path_normalize_cb(zbx_vault_prefix, path);
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if database credentials were already reported for path     *
 *                                                                            *
 * Parameters: path - [IN] secret path                                        *
 *                                                                            *
 * Return value: SUCCEED - path was already reported                          *
 *               FAIL    - path is reported for the first time                *
 *                                                                            *
 ******************************************************************************/
static int	vault_dbcred_error_reported(const char *path)
{
	char	*path_dup;

	if (NULL == dbcred_errpaths.slots)
	{
		zbx_hashset_create(&dbcred_errpaths, 1, ZBX_DEFAULT_STRING_PTR_HASH_FUNC,
				ZBX_DEFAULT_STR_COMPARE_FUNC);
	}

	if (NULL != zbx_hashset_search(&dbcred_errpaths, &path))
		return SUCCEED;

	path_dup = zbx_strdup(NULL, path);
	zbx_hashset_insert(&dbcred_errpaths, &path_dup, sizeof(path_dup));

	return FAIL;
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves secrets from vault                                      *
 *                                                                            *
 * Parameters: path                     - [IN] normalized secret path         *
 *             kvs                      - [OUT] retrieved secrets             *
 *             config_vault             - [IN]                                *
 *             config_source_ip         - [IN]                                *
 *             config_ssl_ca_location   - [IN]                                *
 *             config_ssl_cert_location - [IN]                                *
 *             config_ssl_key_location  - [IN]                                *
 *             error                    - [OUT] error message                 *
 *                                                                            *
 * Return value: SUCCEED - secrets were retrieved                             *
 *               FAIL    - otherwise, error is not set if the failure was     *
 *                         already reported                                   *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_kvs_get(const char *path, zbx_kvs_t *kvs, const zbx_config_vault_t *config_vault,
		const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **error)
{
	if (SUCCEED != zbx_vault_kvs_get_cb(config_vault->url, config_vault->prefix, config_vault->token,
			config_vault->tls_cert_file, config_vault->tls_key_file, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, path,
			ZBX_VAULT_TIMEOUT, kvs, error))
	{
		return FAIL;
	}

	if (NULL != zbx_vault_dbcred_check_cb && SUCCEED != zbx_vault_dbcred_check_cb(kvs, error))
	{
		zbx_kvs_clear(kvs);

		if (SUCCEED == vault_dbcred_error_reported(path))
			zbx_free(*error);

		return FAIL;
	}

	return SUCCEED;
}

int	zbx_vault_db_credentials_get(const zbx_config_vault_t *config_vault, char **dbuser, char **dbpassword,
		const char *config_source_ip, const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, char **error)
{
	int		ret = FAIL;
	zbx_kvs_t	kvs;
	const zbx_kv_t	*kv_username, *kv_password;
	zbx_kv_t	kv_local;

	if (NULL == config_vault->db_path)
		return SUCCEED;

	if (NULL != *dbuser)
	{
		*error = zbx_dsprintf(*error, "\"DBUser\" configuration parameter cannot be used when \"VaultDBPath\""
				" is defined");
		return FAIL;
	}

	if (NULL != *dbpassword)
	{
		*error = zbx_dsprintf(*error, "\"DBPassword\" configuration parameter cannot be used when"
				" \"VaultDBPath\" is defined");
		return FAIL;
	}

	zbx_kvs_create(&kvs, 2);

	if (SUCCEED != zbx_vault_kvs_get_cb(config_vault->url, config_vault->prefix, config_vault->token,
			config_vault->tls_cert_file, config_vault->tls_key_file, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location,
			config_vault->db_path, ZBX_VAULT_TIMEOUT, &kvs, error))
	{
		goto fail;
	}

	kv_local.key = (char *)zbx_vault_dbuser_key;
	if (NULL == (kv_username = zbx_kvs_search(&kvs, &kv_local)))
	{
		*error = zbx_dsprintf(*error, "cannot retrieve value of key \"%s\"", ZBX_PROTO_TAG_USERNAME);
		goto fail;
	}

	kv_local.key = (char *)zbx_vault_dbpassword_key;
	if (NULL == (kv_password = zbx_kvs_search(&kvs, &kv_local)))
	{
		*error = zbx_dsprintf(*error, "cannot retrieve value of key \"%s\"", ZBX_PROTO_TAG_PASSWORD);
		goto fail;
	}

	*dbuser = zbx_strdup(NULL, kv_username->value);
	*dbpassword = zbx_strdup(NULL, kv_password->value);

	if (NULL != zbx_vault_dbcred_set_cb)
		zbx_vault_dbcred_set_cb(&kvs);

	ret = SUCCEED;
fail:
	zbx_kvs_destroy(&kvs);

	return ret;
}

/******************************************************************************
 *                                                                            *
 * Purpose: compares secret paths ignoring URL query and fragment             *
 *                                                                            *
 * Parameters: path1 - [IN] normalized secret path                            *
 *             path2 - [IN] normalized secret path                            *
 *                                                                            *
 * Return value: SUCCEED - paths are equal                                    *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
static int	vault_path_compare(const char *path1, const char *path2)
{
	size_t	len1 = strcspn(path1, "?#"), len2 = strcspn(path2, "?#");

	if (len1 != len2 || 0 != zbx_strncasecmp(path1, path2, len1))
		return FAIL;

	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: checks if vault secret path and key refer to database credentials *
 *          configured by VaultDBPath parameter                               *
 *                                                                            *
 * Parameters: config_vault - [IN]                                            *
 *             path         - [IN] normalized secret path                     *
 *             key          - [IN] secret key                                 *
 *                                                                            *
 * Return value: SUCCEED - path and key refer to database credentials         *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_dbcred_path_match(const zbx_config_vault_t *config_vault, const char *path, const char *key)
{
	if (NULL == config_vault->db_path)
		return FAIL;

	if (0 != strcasecmp(key, ZBX_PROTO_TAG_PASSWORD) && 0 != strcasecmp(key, ZBX_PROTO_TAG_USERNAME) &&
			NULL != zbx_vault_dbuser_key && 0 != strcasecmp(key, zbx_vault_dbuser_key) &&
			NULL != zbx_vault_dbpassword_key && 0 != strcasecmp(key, zbx_vault_dbpassword_key))
	{
		return FAIL;
	}

	return SUCCEED == vault_path_compare(config_vault->db_path, path) ? SUCCEED : FAIL;
}

/******************************************************************************
 *                                                                            *
 * Purpose: frees resources allocated by vault in current process             *
 *                                                                            *
 ******************************************************************************/
void	zbx_vault_destroy(void)
{
	zbx_hashset_iter_t	iter;
	char			**path;

	if (NULL != zbx_vault_dbcred_clear_cb)
		zbx_vault_dbcred_clear_cb();

	if (NULL == dbcred_errpaths.slots)
		return;

	zbx_hashset_iter_reset(&dbcred_errpaths, &iter);
	while (NULL != (path = (char **)zbx_hashset_iter_next(&iter)))
		zbx_free(*path);

	zbx_hashset_destroy(&dbcred_errpaths);
}

int	zbx_vault_token_from_env_get(char **token, char **error)
{
#if defined(HAVE_GETENV) && defined(HAVE_UNSETENV)
	char	*ptr;

	if (NULL == (ptr = getenv("VAULT_TOKEN")))
		return SUCCEED;

	if (NULL != *token)
	{
		*error = zbx_dsprintf(*error, "both \"VaultToken\" configuration parameter"
				" and \"VAULT_TOKEN\" environment variable are defined");
		return FAIL;
	}

	*token = zbx_strdup(NULL, ptr);
	unsetenv("VAULT_TOKEN");
#else
	ZBX_UNUSED(token)
	ZBX_UNUSED(error);
#endif
	return SUCCEED;
}
