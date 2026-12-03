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


#include "zbxhttp.h"
#include "zbxmocktest.h"
#include "zbxmockdata.h"
#include "zbxmockutil.h"
#include "zbxmockhelper.h"
#include "zbxmockassert.h"

#include "common.h"

static const char	*content_type;

char	*__real_zbx_determine_charset(const char *content_type, char *body, size_t size);
char	*__wrap_zbx_determine_charset(const char *content_type, char *body, size_t size);

/* there is no cURL response, so Content-Type header is taken from test data */
char	*__wrap_zbx_determine_charset(const char *ct, char *body, size_t size)
{
	ZBX_UNUSED(ct);

	return __real_zbx_determine_charset(content_type, body, size);
}

void	zbx_mock_test_entry(void **state)
{
	char	*in, *expected, *body;
	size_t	allocated, size, in_len = 0, expected_len = 0;

	ZBX_UNUSED(state);

	if (ZBX_MOCK_SUCCESS == zbx_mock_parameter_exists("in.content_type"))
		content_type = zbx_mock_get_parameter_string("in.content_type");
	else
		content_type = NULL;

	in = zbx_yaml_assemble_binary_sequence("in.body", &in_len);
	expected = zbx_yaml_assemble_binary_sequence("out.body", &expected_len);

	/* Response buffer as filled by cURL write callback: allocated and terminated even if body is empty. */
	allocated = in_len + 1;
	body = (char *)zbx_malloc(NULL, allocated);

	if (0 != in_len)
		memcpy(body, in, in_len);

	body[in_len] = '\0';
	size = in_len;

	zbx_http_convert_to_utf8(NULL, &body, &size, &allocated);

	zbx_mock_assert_uint64_eq("body length", expected_len, size);

	if (0 != memcmp(body, expected, expected_len) || '\0' != body[size])
		fail_msg("unexpected body");

	/* Buffer must stay usable for appending - with 0 allocated bytes the buffer would never grow. */
	if (allocated <= size)
	{
		fail_msg("allocated size " ZBX_FS_SIZE_T " is not larger than body length " ZBX_FS_SIZE_T,
				(zbx_fs_size_t)allocated, (zbx_fs_size_t)size);
	}

	/* Next response on the same buffer, as HttpRequest does it. */
	size = 0;
	zbx_str_memcpy_alloc(&body, &allocated, &size, "next", ZBX_CONST_STRLEN("next"));
	zbx_mock_assert_str_eq("appended body", "next", body);

	zbx_free(body);
	zbx_free(expected);
	zbx_free(in);
}
