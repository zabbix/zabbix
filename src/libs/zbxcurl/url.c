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

#include "zbxcurl.h"

#include "zbxstr.h"

#ifdef HAVE_LIBCURL
/******************************************************************************
 *                                                                            *
 * Purpose: decodes percent-encoded characters                                *
 *                                                                            *
 * Parameters: str - [IN] string to decode                                    *
 *                                                                            *
 * Return value: allocated decoded string                                     *
 *                                                                            *
 ******************************************************************************/
static char	*url_unescape(const char *str)
{
	char	*src, *tmp, *decoded;
	int	len;

	src = zbx_string_replace(str, "%00", "%2500");	/* "%2500" is decoded to "%00" by curl */

	if (NULL == (tmp = curl_easy_unescape(NULL, src, 0, &len)))
		return src;

	if ((size_t)len != strlen(tmp))
	{
		curl_free(tmp);
		return src;
	}

	decoded = zbx_strdup(NULL, tmp);
	curl_free(tmp);
	zbx_free(src);

	return decoded;
}

/******************************************************************************
 *                                                                            *
 * Purpose: percent-encodes path segments                                     *
 *                                                                            *
 * Parameters: path - [IN] decoded path                                       *
 *                                                                            *
 * Return value: allocated encoded path                                       *
 *                                                                            *
 * Comments: all characters except unreserved ones (RFC 3986 section 2.3) are *
 *           encoded, slashes separating segments are kept.                   *
 *                                                                            *
 ******************************************************************************/
static char	*url_path_escape(const char *path)
{
	char	*out = NULL;
	size_t	out_alloc = 0, out_offset = 0;

	while (1)
	{
		size_t	len = strcspn(path, "/");

		if (0 != len)
		{
			char	*tmp;

			if (NULL != (tmp = curl_easy_escape(NULL, path, (int)len)))
			{
				zbx_strcpy_alloc(&out, &out_alloc, &out_offset, tmp);
				curl_free(tmp);
			}
			else
				zbx_strncpy_alloc(&out, &out_alloc, &out_offset, path, len);
		}

		path += len;

		if ('\0' == *path)
			break;

		zbx_chrcpy_alloc(&out, &out_alloc, &out_offset, *path++);
	}

	if (NULL == out)
		out = zbx_strdup(NULL, "");

	return out;
}

/******************************************************************************
 *                                                                            *
 * Purpose: removes last segment and its preceding slash from output buffer   *
 *                                                                            *
 * Parameters: out - [IN] start of output buffer                              *
 *             ptr - [IN] end of output buffer                                *
 *                                                                            *
 * Return value: new end of output buffer                                     *
 *                                                                            *
 ******************************************************************************/
static char	*path_last_remove(char *out, char *ptr)
{
	while (ptr > out)
	{
		if ('/' == *(--ptr))
			break;
	}

	*ptr = '\0';

	return ptr;
}

/******************************************************************************
 *                                                                            *
 * Purpose: removes dot segments from URL path                                *
 *                                                                            *
 * Parameters: path - [IN] URL path without query and fragment                *
 *                                                                            *
 * Return value: allocated URL path without dot segments                      *
 *                                                                            *
 * Comments: dot segments are removed according to RFC 3986 section 5.2.4,    *
 *           steps of the algorithm are marked with letters A - E.            *
 *                                                                            *
 ******************************************************************************/
static char	*rfc3986_dedotdotify(const char *path)
{
	const char	*end;
	char		*out, *ptr;
	size_t		len;

	if (NULL == strchr(path, '.'))
		return zbx_strdup(NULL, path);

	len = strlen(path);
	end = path + len;
	ptr = out = (char *)zbx_malloc(NULL, len + 1);
	*out = '\0';

	do
	{
		/* A. remove "../" or "./" prefix */
		if (0 == strncmp("./", path, 2))
		{
			path += 2;
			continue;
		}

		if (0 == strncmp("../", path, 3))
		{
			path += 3;
			continue;
		}

		/* D. remove "." or ".." if nothing else is left */
		if (0 == strcmp(".", path) || 0 == strcmp("..", path))
			break;

		/* B. replace "/./" or "/." prefix with "/" */
		if (0 == strncmp("/./", path, 3))
		{
			path += 2;
			continue;
		}

		if (0 == strcmp("/.", path))
		{
			*ptr++ = '/';
			*ptr = '\0';
			break;
		}

		/* C. replace "/../" or "/.." prefix with "/" and remove last segment from output */
		if (0 == strncmp("/../", path, 4))
		{
			path += 3;
			ptr = path_last_remove(out, ptr);
			continue;
		}

		if (0 == strcmp("/..", path))
		{
			ptr = path_last_remove(out, ptr);
			*ptr++ = '/';
			*ptr = '\0';
			break;
		}

		/* E. move first segment with its preceding slash (if any) to output */
		do
		{
			*ptr++ = *path++;
		}
		while ('\0' != *path && '/' != *path);

		*ptr = '\0';
	}
	while (path < end);

	return out;
}

/******************************************************************************
 *                                                                            *
 * Purpose: replaces repeated slashes with a single slash                     *
 *                                                                            *
 * Parameters: path - [IN/OUT] URL path                                       *
 *                                                                            *
 ******************************************************************************/
static void	path_dblslashes_merge(char *path)
{
	char	*dst = path;

	for (const char *src = path; '\0' != *src; src++)
	{
		if ('/' == *src && dst > path && '/' == dst[-1])
			continue;

		*dst++ = *src;
	}

	*dst = '\0';
}

/******************************************************************************
 *                                                                            *
 * Purpose: converts URL path to canonical form                               *
 *                                                                            *
 * Parameters: url - [IN] URL path with optional query and fragment           *
 *                                                                            *
 * Return value: allocated normalized URL path with query and fragment        *
 *                                                                            *
 ******************************************************************************/
char	*zbx_url_path_normalize(const char *url)
{
	char		*path, *sent, *decoded, *out;
	const char	*params = url + strcspn(url, "?#");

	path = zbx_dsprintf(NULL, "%.*s", (int)(params - url), url);

	sent = rfc3986_dedotdotify(path);
	zbx_free(path);

	decoded = url_unescape(sent);
	zbx_free(sent);

	path_dblslashes_merge(decoded);

	path = rfc3986_dedotdotify(decoded);
	zbx_free(decoded);

	if ('\0' != *path)
		zbx_rtrim(path + 1, "/");

	out = url_path_escape(path);
	zbx_free(path);

	if ('\0' != *params)
	{
		size_t	offset = strlen(out), alloc = offset + 1;

		zbx_strcpy_alloc(&out, &alloc, &offset, params);
	}

	return out;
}
#endif
