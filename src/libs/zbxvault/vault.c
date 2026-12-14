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
#include "zbxjson.h"

#define ZBX_VAULT_TIMEOUT	SEC_PER_MIN

typedef	int (*zbx_vault_get_kvs_cb_t)(const char *vault_url, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, const char *path,
		long timeout, zbx_kvs_t *kvs, char **error);

typedef	void (*zbx_vault_renew_token_cb_t)(const char *vault_url, const char *token, const char *ssl_cert_file,
		const char *ssl_key_file, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, long timeout);

typedef	char *(*zbx_vault_path_build_cb_t)(const char *prefix, const char *path, char **error);
typedef	char *(*zbx_vault_path_normalize_cb_t)(const char *path);
typedef	void (*zbx_vault_dbcredid_set_cb_t)(zbx_config_vault_t *config_vault, zbx_kvs_t *kvs);
typedef	int (*zbx_vault_dbcredid_compare_cb_t)(const char *path, const zbx_config_vault_t *config_vault,
		zbx_kvs_t *kvs);

static zbx_vault_get_kvs_cb_t		zbx_vault_get_kvs_cb;
static zbx_vault_renew_token_cb_t	zbx_vault_renew_token_cb;
static zbx_vault_path_build_cb_t	zbx_vault_path_build_cb;
static zbx_vault_path_normalize_cb_t	zbx_vault_path_normalize_cb;
static zbx_vault_dbcredid_set_cb_t	zbx_vault_dbcredid_set_cb;
static zbx_vault_dbcredid_compare_cb_t	zbx_vault_dbcredid_compare_cb;
static const char			*zbx_vault_dbuser_key, *zbx_vault_dbpassword_key;

/******************************************************************************
 *                                                                            *
 * Purpose: initializes vault, builds and normalizes VaultDBPath request path *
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

		zbx_vault_get_kvs_cb = zbx_vault_get_kvs_hashicorp;
		zbx_vault_renew_token_cb = zbx_vault_renew_token_hashicorp;
		zbx_vault_path_build_cb = zbx_hashicorp_path_build;
		zbx_vault_path_normalize_cb = zbx_hashicorp_path_normalize;
		zbx_vault_dbcredid_compare_cb = zbx_hashicorp_dbcredid_compare;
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

		zbx_vault_get_kvs_cb = zbx_vault_get_kvs_cyberark;
		zbx_vault_path_build_cb = zbx_cyberark_path_build;
		zbx_vault_dbcredid_set_cb = zbx_cyberark_dbcredid_set;
		zbx_vault_dbcredid_compare_cb = zbx_cyberark_dbcredid_compare;
		zbx_vault_dbuser_key = ZBX_CYBERARK_DBUSER_KEY;
		zbx_vault_dbpassword_key = ZBX_CYBERARK_DBPASSWORD_KEY;
	}
	else
	{
		*error = zbx_dsprintf(*error, "invalid \"Vault\" configuration parameter: '%s'", config_vault->name);
		return FAIL;
	}

	if (NULL != config_vault->db_path)
	{
		char	*db_path, *err = NULL;

		if (NULL == (db_path = zbx_vault_path_build_cb(config_vault->prefix, config_vault->db_path, &err)))
		{
			*error = zbx_dsprintf(*error, "invalid \"VaultDBPath\" configuration parameter \"%s\": %s",
					config_vault->db_path, err);
			zbx_free(err);
			return FAIL;
		}

		zbx_free(config_vault->db_path);
		config_vault->db_path = zbx_vault_path_normalize(db_path);
		zbx_free(db_path);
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
	if (NULL == zbx_vault_renew_token_cb)
		return;

	zbx_vault_renew_token_cb(config_vault->url, config_vault->token, config_vault->tls_cert_file,
			config_vault->tls_key_file, config_source_ip, config_ssl_ca_location,
			config_ssl_cert_location, config_ssl_key_location, ZBX_VAULT_TIMEOUT);
}

/******************************************************************************
 *                                                                            *
 * Purpose: converts secret request path to canonical form                    *
 *                                                                            *
 * Parameters: path - [IN] request path                                       *
 *                                                                            *
 * Return value: allocated normalized path                                    *
 *                                                                            *
 ******************************************************************************/
char	*zbx_vault_path_normalize(const char *path)
{
	if (NULL == zbx_vault_path_normalize_cb)
		return zbx_strdup(NULL, path);

	return zbx_vault_path_normalize_cb(path);
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves secrets for vault macros                                *
 *                                                                            *
 * Parameters: path                     - [IN] secret path as defined in      *
 *                                             macro                          *
 *             kvs                      - [OUT] retrieved secrets             *
 *             config_vault             - [IN]                                *
 *             config_source_ip         - [IN]                                *
 *             config_ssl_ca_location   - [IN]                                *
 *             config_ssl_cert_location - [IN]                                *
 *             config_ssl_key_location  - [IN]                                *
 *             error                    - [OUT] error message                 *
 *                                                                            *
 * Return value: SUCCEED - secrets were retrieved                             *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_get_kvs(const char *path, zbx_kvs_t *kvs, const zbx_config_vault_t *config_vault,
		const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **error)
{
	char	*path_full, *path_norm;
	int	ret = FAIL;

	if (NULL == (path_full = zbx_vault_path_build_cb(config_vault->prefix, path, error)))
		return FAIL;

	path_norm = zbx_vault_path_normalize(path_full);
	zbx_free(path_full);

	if (SUCCEED != zbx_vault_get_kvs_cb(config_vault->url, config_vault->token, config_vault->tls_cert_file,
			config_vault->tls_key_file, config_source_ip, config_ssl_ca_location, config_ssl_cert_location,
			config_ssl_key_location, path_norm, ZBX_VAULT_TIMEOUT, kvs, error))
	{
		goto out;
	}

	if (SUCCEED == zbx_vault_dbcredid_compare_cb(path_norm, config_vault, kvs))
	{
		*error = zbx_strdup(*error, "database credentials should not be used with Vault macros");
		zbx_kvs_clear(kvs);
		goto out;
	}

	ret = SUCCEED;
out:
	zbx_free(path_norm);

	return ret;
}

int	zbx_vault_db_credentials_get(zbx_config_vault_t *config_vault, char **dbuser, char **dbpassword,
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

	if (SUCCEED != zbx_vault_get_kvs_cb(config_vault->url, config_vault->token, config_vault->tls_cert_file,
			config_vault->tls_key_file, config_source_ip, config_ssl_ca_location, config_ssl_cert_location,
			config_ssl_key_location, config_vault->db_path, ZBX_VAULT_TIMEOUT, &kvs, error))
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

	if (NULL != zbx_vault_dbcredid_set_cb)
		zbx_vault_dbcredid_set_cb(config_vault, &kvs);

	ret = SUCCEED;
fail:
	zbx_kvs_destroy(&kvs);

	return ret;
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
