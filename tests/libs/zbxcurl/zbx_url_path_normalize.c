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

#include "zbxcurl.h"

void	zbx_mock_test_entry(void **state)
{
	ZBX_UNUSED(state);

#ifndef HAVE_LIBCURL
	skip();
#else
	char	*url, *url_twice;

	url = zbx_url_path_normalize(zbx_mock_get_parameter_string("in.url"));
	zbx_mock_assert_str_eq("normalized URL", zbx_mock_get_parameter_string("out.url"), url);

	/* normalized URL must not change after repeated normalization */
	url_twice = zbx_url_path_normalize(url);
	zbx_mock_assert_str_eq("repeatedly normalized URL", url, url_twice);

	zbx_free(url_twice);
	zbx_free(url);
#endif
}
