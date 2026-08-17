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

/* make sure that __wrap_*() prototypes match unwrapped counterparts */

#define opendir		__wrap_opendir
#define readdir		__wrap_readdir
#define closedir	__wrap_closedir
#include <dirent.h>
#undef opendir
#undef readdir
#undef closedir

#include "zbxmocktest.h"
#include "zbxmockdata.h"

#include "zbxcommon.h"

/* Directory listings are provided per test case through the "directories" section of test case  */
/* data, e.g.:                                                                                    */
/*                                                                                                 */
/*     directories:                                                                                */
/*       /dev:                                                                                     */
/*         - sda                                                                                   */
/*         - sda1                                                                                  */
/*                                                                                                  */
/* A path that is not listed there behaves exactly like before this mock was extended - opendir()  */
/* fails with ENOENT.                                                                               */

#define ZBX_MOCK_MAX_DIRS	32

typedef struct
{
	zbx_mock_handle_t	entries;
	int			used;
}
zbx_mock_dir_t;

static zbx_mock_dir_t	mock_dirs[ZBX_MOCK_MAX_DIRS];

DIR	*__wrap_opendir(const char *name)
{
	zbx_mock_error_t	error;
	zbx_mock_handle_t	entries;
	int			i;

	if (ZBX_MOCK_SUCCESS != (error = zbx_mock_directory(name, &entries)))
	{
		if (ZBX_MOCK_NO_PARAMETER != error)
			fail_msg("Error while trying to open directory \"%s\" from test case data: %s", name,
					zbx_mock_error_string(error));

		errno = ENOENT;
		return NULL;
	}

	for (i = 0; i < ZBX_MOCK_MAX_DIRS && 0 != mock_dirs[i].used; i++)
		;

	if (i == ZBX_MOCK_MAX_DIRS)
	{
		errno = EMFILE;
		return NULL;
	}

	mock_dirs[i].entries = entries;
	mock_dirs[i].used = 1;

	return (DIR *)(intptr_t)(i + 1);
}

struct dirent	*__wrap_readdir(DIR *dirp)
{
	static struct dirent	entry;
	intptr_t		idx = (intptr_t)dirp - 1;
	zbx_mock_handle_t	element;
	const char		*name;
	zbx_mock_error_t	error;

	if (0 > idx || ZBX_MOCK_MAX_DIRS <= idx || 0 == mock_dirs[idx].used)
	{
		errno = EBADF;
		return NULL;
	}

	if (ZBX_MOCK_END_OF_VECTOR == (error = zbx_mock_vector_element(mock_dirs[idx].entries, &element)))
		return NULL;

	if (ZBX_MOCK_SUCCESS != error)
		fail_msg("Error while reading mocked directory entry: %s", zbx_mock_error_string(error));

	if (ZBX_MOCK_SUCCESS != (error = zbx_mock_string(element, &name)))
		fail_msg("Invalid directory entry in test case data: %s", zbx_mock_error_string(error));

	zbx_strlcpy(entry.d_name, name, sizeof(entry.d_name));

	return &entry;
}

int	__wrap_closedir(DIR *dirp)
{
	intptr_t	idx = (intptr_t)dirp - 1;

	if (0 <= idx && ZBX_MOCK_MAX_DIRS > idx)
		mock_dirs[idx].used = 0;

	return 0;
}
