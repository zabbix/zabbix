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
#include "zbxjson.h"
#include "zbxstr.h"
#include "zbxalgo.h"

#define ZBX_VAULT_TIMEOUT	SEC_PER_MIN
#define ZBX_HASHICORP_NAME	"HashiCorp"
#define ZBX_CYBERARK_NAME	"CyberArk"

typedef	int (*zbx_vault_get_kvs_cb_t)(const char *vault_url, const char *prefix, const char *token, const char *approle,
		const char *ssl_cert_file, const char *ssl_key_file, const char *config_source_ip,
		const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, const char *path, long timeout, zbx_kvs_t *kvs,
		int *vault_ret, char **error);

typedef	void (*zbx_vault_renew_token_cb_t)(const char *vault_url, const char *app_role_id, const char *app_secret_id,
		const char *ssl_cert_file, const char *ssl_key_file, const char *config_source_ip,
		const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, long timeout, int force, char **token);

typedef	char *(*zbx_vault_path_normalize_cb_t)(const char *path);
typedef	int (*zbx_vault_path_validate_cb_t)(const char *prefix, const char *path, char **error);
typedef	void (*zbx_vault_dbcred_add_cb_t)(zbx_kvs_t *kvs);
typedef	int (*zbx_vault_dbcred_check_cb_t)(zbx_kvs_t *kvs, char **error);
typedef	void (*zbx_vault_dbcred_clear_cb_t)(void);

static zbx_vault_get_kvs_cb_t		zbx_vault_get_kvs_cb = NULL;
static zbx_vault_renew_token_cb_t	zbx_vault_renew_token_cb = NULL;
static zbx_vault_path_normalize_cb_t	zbx_vault_path_normalize_cb = NULL;
static zbx_vault_path_validate_cb_t	zbx_vault_path_validate_cb = NULL;
static zbx_vault_dbcred_add_cb_t	zbx_vault_dbcred_add_cb = NULL;
static zbx_vault_dbcred_check_cb_t	zbx_vault_dbcred_check_cb = NULL;
static zbx_vault_dbcred_clear_cb_t	zbx_vault_dbcred_clear_cb = NULL;
static const char			*zbx_vault_dbuser_key = NULL, *zbx_vault_dbpassword_key = NULL;
static const char			*zbx_vault_prefix = NULL;

/* normalized paths of secrets with database credentials other than VaultDBPath (TelemetryProvider vault_path) */
static zbx_vector_str_t			dbcred_paths;

/**********************************************************************************************
 *                                                                                            *
 * Purpose: check if any vault configuration parameter is defined to non-default value        *
 *                                                                                            *
 * Return value: SUCCEED - at least one vault parameter defined                               *
 *               FAIL - no vault parameters defined                                           *
 *                                                                                            *
 *********************************************************************************************/
int	zbx_vault_is_configured(const zbx_config_vault_t *conf)
{
	if (NULL == conf->token &&
			NULL == conf->name &&
			NULL == conf->tls_cert_file &&
			NULL == conf->tls_key_file &&
			0 == strcmp(conf->url, ZBX_VAULT_DEFAULT_URL) &&
			NULL == conf->prefix &&
			NULL == conf->db_path &&
			NULL == conf->app_role_id &&
			NULL == conf->app_secret_id)
	{
		return	FAIL;
	}
	else
		return	SUCCEED;
}

/**********************************************************************************************
 *                                                                                            *
 * Purpose: check for allowed combinations of vault configuration parameters on               *
 *          server or proxy start up                                                          *
 *                                                                                            *
 * Precondition: vault configuration has non-default parameters (checked with                 *
 *               zbx_vault_is_configured() which returned SUCCEED)                            *
 *                                                                                            *
 * Return value: SUCCEED - vault parameters are valid                                         *
 *               FAIL - invalid vault parameter value or combination                          *
 *                                                                                            *
 *********************************************************************************************/
int	zbx_vault_validate_config(const zbx_config_vault_t *conf, const char *dbuser,
		const char *dbpassword, char **error)
{
	/* Vault configuration parameters:
		VaultToken		conf->token, cannot be used with app_role_id, app_secret_id
		Vault			conf->name
		VaultTLSCertFile	conf->tls_cert_file
		VaultTLSKeyFile		conf->tls_key_file, requires tls_key_file
		VaultURL		conf->url
		VaultPrefix		conf->prefix
		VaultDBPath		conf->db_path, cannot be used with dbuser, dbpassword
		VaultAppRoleID		conf->app_role_id, requires app_secret_id
		VaultAppSecretID	conf->app_secret_id, requires app_role_id
	*/

	int	is_hashicorp = 0, is_cyberark = 0;

	/* Default is Vault=HashiCorp */
	if (NULL == conf->name || '\0' == *conf->name || 0 == strcmp(conf->name, ZBX_HASHICORP_NAME))
		is_hashicorp = 1;
	else if (0 == strcmp(conf->name, ZBX_CYBERARK_NAME))
		is_cyberark = 1;

	if (0 == is_hashicorp && 0 == is_cyberark)
	{
		*error = zbx_strdup(*error, "invalid value of configuration parameter \"Vault\"");
		return FAIL;
	}

	/* VaultDBPath is common for HashiCorp and CyberArk */
	if (NULL != conf->db_path)
	{
		if (NULL != dbuser)
		{
			*error = zbx_strdup(*error, "\"DBUser\" configuration parameter cannot be used"
					" when \"VaultDBPath\" is defined");
			return FAIL;
		}

		if (NULL != dbpassword)
		{
			*error = zbx_strdup(*error, "\"DBPassword\" configuration parameter cannot be used"
					" when \"VaultDBPath\" is defined");
			return FAIL;
		}
	}

	/* VaultTLSCertFile can be specified with or without VaultTLSKeyFile (if VaultTLSCertFile */
	/* contains also the private key). VaultTLSKeyFile requires VaultTLSCertFile. */
	if (NULL == conf->tls_cert_file && NULL != conf->tls_key_file)
	{
		*error = zbx_strdup(*error, "\"VaultTLSKeyFile\" is defined but \"VaultTLSCertFile\" is not defined");
		return FAIL;
	}

	if (1 == is_hashicorp)
	{
		/* partial, mixed or otherwise invalid configurations */

		if (NULL != conf->token)
		{
			if (NULL != conf->app_role_id)
			{
				*error = zbx_strdup(*error, "either \"VaultToken\" or \"VaultAppRoleID\""
						" configuration parameter or corresponding environment variable"
						" can be defined for HashiCorp vault but not both");
				return FAIL;
			}

			if (NULL != conf->app_secret_id)
			{
				*error = zbx_strdup(*error, "\"VaultToken\" and \"VaultAppSecretID\" configuration"
						" parameters or corresponding environment variables cannot be defined"
						" at the same time for HashiCorp vault");
				return FAIL;
			}
		}
		else	/* conf->token is not defined */
		{
			if (NULL == conf->app_role_id)
			{
				*error = zbx_strdup(*error, "either \"VaultToken\" or \"VaultAppRoleID\""
						" configuration parameter should be defined for HashiCorp vault");
				return FAIL;
			}

			if (NULL == conf->app_secret_id)
			{
				*error = zbx_strdup(*error, "\"VaultAppRoleID\" is defined but \"VaultAppSecretID\""
						" is not defined");
				return FAIL;
			}
		}
	}
	else	/* CyberArk */
	{
		if (NULL != conf->token)
		{
			*error = zbx_strdup(*error, "configuration parameter \"VaultToken\" or \"VAULT_TOKEN\""
					" environment variable cannot be used with CyberArk vault");
			return FAIL;
		}

		if (NULL != conf->app_role_id)
		{
			*error = zbx_strdup(*error, "configuration parameter \"VaultAppRoleID\" cannot be used"
					" with CyberArk vault");
			return FAIL;
		}

		if (NULL != conf->app_secret_id)
		{
			*error = zbx_strdup(*error, "configuration parameter \"VaultAppSecretID\" cannot be used"
					" with CyberArk vault");
			return FAIL;
		}
	}

	return SUCCEED;
}

/******************************************************************************
 *                                                                            *
 * Purpose: normalizes path of secret with database credentials and checks    *
 *          that it can be used in vault requests                             *
 *                                                                            *
 * Parameters: path  - [IN] secret path                                       *
 *             error - [OUT] error message                                    *
 *                                                                            *
 * Return value: allocated normalized path or NULL if path is not valid       *
 *                                                                            *
 ******************************************************************************/
static char	*vault_dbcred_path_prepare(const char *path, char **error)
{
	char	*path_norm = zbx_vault_path_normalize(path);

	if (NULL != zbx_vault_path_validate_cb &&
			SUCCEED != zbx_vault_path_validate_cb(zbx_vault_prefix, path_norm, error))
	{
		zbx_free(path_norm);
	}

	return path_norm;
}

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
#define ZBX_HASHICORP_DBUSER_KEY	"username"
#define ZBX_HASHICORP_DBPASSWORD_KEY	"password"

#define ZBX_CYBERARK_DBUSER_KEY		"UserName"
#define ZBX_CYBERARK_DBPASSWORD_KEY	"Content"
	if (NULL == config_vault->name || '\0' == *config_vault->name ||
			0 == strcmp(config_vault->name, ZBX_HASHICORP_NAME))
	{
		zbx_vault_get_kvs_cb = zbx_vault_get_kvs_hashicorp;
		zbx_vault_renew_token_cb = zbx_vault_renew_token_hashicorp;
		zbx_vault_path_normalize_cb = zbx_hashicorp_path_normalize;
		zbx_vault_path_validate_cb = zbx_hashicorp_path_validate;
		zbx_vault_dbuser_key = ZBX_HASHICORP_DBUSER_KEY;
		zbx_vault_dbpassword_key = ZBX_HASHICORP_DBPASSWORD_KEY;
	}
	else	/* CyberArk */
	{
		zbx_vault_get_kvs_cb = zbx_vault_get_kvs_cyberark;
		zbx_vault_dbcred_add_cb = zbx_cyberark_dbcred_add;
		zbx_vault_dbcred_check_cb = zbx_cyberark_dbcred_check;
		zbx_vault_dbcred_clear_cb = zbx_cyberark_dbcred_clear;
		zbx_vault_dbuser_key = ZBX_CYBERARK_DBUSER_KEY;
		zbx_vault_dbpassword_key = ZBX_CYBERARK_DBPASSWORD_KEY;
	}

	zbx_vault_prefix = config_vault->prefix;

	if (NULL != config_vault->db_path)
	{
		char	*db_path, *err = NULL;

		if (NULL == (db_path = vault_dbcred_path_prepare(config_vault->db_path, &err)))
		{
			*error = zbx_dsprintf(*error, "invalid \"VaultDBPath\" configuration parameter \"%s\": %s",
					config_vault->db_path, err);
			zbx_free(err);
			return FAIL;
		}

		zbx_free(config_vault->db_path);
		config_vault->db_path = db_path;
	}

	return SUCCEED;
#undef ZBX_HASHICORP_DBUSER_KEY
#undef ZBX_HASHICORP_DBPASSWORD_KEY

#undef ZBX_CYBERARK_DBUSER_KEY
#undef ZBX_CYBERARK_DBPASSWORD_KEY
}

void	zbx_vault_renew_token(const zbx_config_vault_t *config_vault, const char *config_source_ip,
		const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, int force, char **token)
{
	/* caller does not need to be aware of vault type */
	if (NULL == zbx_vault_renew_token_cb)
		return;

	zbx_vault_renew_token_cb(config_vault->url, config_vault->app_role_id, config_vault->app_secret_id,
			config_vault->tls_cert_file, config_vault->tls_key_file, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location,
			ZBX_VAULT_TIMEOUT, force, token);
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

	return zbx_vault_path_normalize_cb(path);
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves secrets for vault macros                                *
 *                                                                            *
 * Parameters: path                     - [IN] secret path, it is normalized  *
 *                                             before being requested         *
 *             kvs                      - [OUT] retrieved secrets             *
 *             config_vault             - [IN]                                *
 *             config_source_ip         - [IN]                                *
 *             config_ssl_ca_location   - [IN]                                *
 *             config_ssl_cert_location - [IN]                                *
 *             config_ssl_key_location  - [IN]                                *
 *             vault_ret                - [OUT] FAIL if vault token expired   *
 *             error                    - [OUT] error message                 *
 *                                                                            *
 * Return value: SUCCEED - secrets were retrieved                             *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_get_kvs(const char *path, zbx_kvs_t *kvs, const zbx_config_vault_t *config_vault,
		const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, int *vault_ret,
		char **error)
{
	char	*path_norm;
	int	ret;

	if (NULL == zbx_vault_get_kvs_cb)
	{
		*error = zbx_strdup(*error, "vault is not configured");
		return FAIL;
	}

	path_norm = zbx_vault_path_normalize(path);

	ret = zbx_vault_get_kvs_cb(config_vault->url, config_vault->prefix, config_vault->token,
			config_vault->app_role_id,
			config_vault->tls_cert_file, config_vault->tls_key_file, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, path_norm,
			ZBX_VAULT_TIMEOUT, kvs, vault_ret, error);

	zbx_free(path_norm);

	if (SUCCEED == ret && NULL != zbx_vault_dbcred_check_cb && SUCCEED != zbx_vault_dbcred_check_cb(kvs, error))
	{
		zbx_kvs_clear(kvs);
		ret = FAIL;
	}

	return ret;
}

/******************************************************************************
 *                                                                            *
 * Purpose: retrieves database credentials from vault                         *
 *                                                                            *
 * Parameters: config_vault             - [IN]                                *
 *             path                     - [IN] normalized secret path         *
 *             username                 - [OUT]                               *
 *             password                 - [OUT]                               *
 *             config_source_ip         - [IN]                                *
 *             config_ssl_ca_location   - [IN]                                *
 *             config_ssl_cert_location - [IN]                                *
 *             config_ssl_key_location  - [IN]                                *
 *             error                    - [OUT] error message                 *
 *                                                                            *
 * Return value: SUCCEED - credentials were retrieved                         *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
static int	vault_credentials_get(const zbx_config_vault_t *config_vault, const char *path, char **username,
		char **password, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **error)
{
	int		ret = FAIL;
	zbx_kvs_t	kvs;
	const zbx_kv_t	*kv_username, *kv_password;
	zbx_kv_t	kv_local;

	zbx_kvs_create(&kvs, 2);

	if (SUCCEED != zbx_vault_get_kvs_cb(config_vault->url, config_vault->prefix, config_vault->token,
			config_vault->app_role_id, config_vault->tls_cert_file, config_vault->tls_key_file,
			config_source_ip, config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location,
			path, ZBX_VAULT_TIMEOUT, &kvs, NULL, error))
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

	*username = zbx_strdup(NULL, kv_username->value);
	*password = zbx_strdup(NULL, kv_password->value);

	if (NULL != zbx_vault_dbcred_add_cb)
		zbx_vault_dbcred_add_cb(&kvs);

	ret = SUCCEED;
fail:
	zbx_kvs_destroy(&kvs);

	return ret;
}

int	zbx_vault_db_credentials_get(const zbx_config_vault_t *config_vault, char **dbuser, char **dbpassword,
		const char *config_source_ip, const char *config_ssl_ca_location, const char *config_ssl_cert_location,
		const char *config_ssl_key_location, char **error)
{
	if (NULL == config_vault->db_path)
		return SUCCEED;

	/* defensive programming */
	if (NULL == zbx_vault_get_kvs_cb)
	{
		*error = zbx_strdup(*error, "vault is not configured");
		return FAIL;
	}

	return vault_credentials_get(config_vault, config_vault->db_path, dbuser, dbpassword, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, error);
}

int	zbx_vault_apm_db_credentials_get(const zbx_config_vault_t *config_vault, char **username, char **password,
		const char *vault_path, const char *config_source_ip, const char *config_ssl_ca_location,
		const char *config_ssl_cert_location, const char *config_ssl_key_location, char **error)
{
	char	*path_norm, *err = NULL;
	int	ret;

	if (NULL == zbx_vault_get_kvs_cb)
	{
		*error = zbx_strdup(*error, "vault is not configured");
		return FAIL;
	}

	if (NULL == (path_norm = vault_dbcred_path_prepare(vault_path, &err)))
	{
		*error = zbx_dsprintf(*error, "invalid vault path \"%s\": %s", vault_path, err);
		zbx_free(err);
		return FAIL;
	}

	ret = vault_credentials_get(config_vault, path_norm, username, password, config_source_ip,
			config_ssl_ca_location, config_ssl_cert_location, config_ssl_key_location, error);

	if (SUCCEED == ret)
	{
		if (NULL == dbcred_paths.values)
			zbx_vector_str_create(&dbcred_paths);

		zbx_vector_str_append(&dbcred_paths, path_norm);
	}
	else
		zbx_free(path_norm);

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
 *          retrieved from vault                                              *
 *                                                                            *
 * Parameters: config_vault - [IN]                                            *
 *             path         - [IN] secret path as defined in macro            *
 *             key          - [IN] secret key                                 *
 *                                                                            *
 * Return value: SUCCEED - path and key refer to database credentials         *
 *               FAIL    - otherwise                                          *
 *                                                                            *
 ******************************************************************************/
int	zbx_vault_dbcred_path_match(const zbx_config_vault_t *config_vault, const char *path, const char *key)
{
	char	*path_norm;
	int	ret = FAIL;

	if (NULL == config_vault->db_path && 0 == dbcred_paths.values_num)
		return FAIL;

	if (0 != strcasecmp(key, ZBX_PROTO_TAG_PASSWORD) && 0 != strcasecmp(key, ZBX_PROTO_TAG_USERNAME) &&
			NULL != zbx_vault_dbuser_key && 0 != strcasecmp(key, zbx_vault_dbuser_key) &&
			NULL != zbx_vault_dbpassword_key && 0 != strcasecmp(key, zbx_vault_dbpassword_key))
	{
		return FAIL;
	}

	path_norm = zbx_vault_path_normalize(path);

	if (NULL != config_vault->db_path)
		ret = vault_path_compare(config_vault->db_path, path_norm);

	for (int i = 0; i < dbcred_paths.values_num && SUCCEED != ret; i++)
		ret = vault_path_compare(dbcred_paths.values[i], path_norm);

	zbx_free(path_norm);

	return ret;
}

/******************************************************************************
 *                                                                            *
 * Purpose: frees resources allocated by vault                                *
 *                                                                            *
 ******************************************************************************/
void	zbx_vault_destroy(void)
{
	if (NULL != zbx_vault_dbcred_clear_cb)
		zbx_vault_dbcred_clear_cb();

	if (NULL == dbcred_paths.values)
		return;

	zbx_vector_str_clear_ext(&dbcred_paths, zbx_str_free);
	zbx_vector_str_destroy(&dbcred_paths);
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
