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
#include "zbxmockassert.h"
#include "zbxmockutil.h"

#include "zbxsysinfo.h"
#include "../../../../src/libs/zbxsysinfo/sysinfo.h"

#define TEST_NAME	"VFS_DEV_GET"

void	zbx_mock_test_entry(void **state)
{
	AGENT_REQUEST	request;
	AGENT_RESULT	result;
	const char	*key;
	int		expected_ret, actual_ret;

	ZBX_UNUSED(state);

	key = zbx_mock_get_parameter_string("in.key");
	expected_ret = zbx_mock_str_to_return_code(zbx_mock_get_parameter_string("out.result"));

	zbx_init_agent_request(&request);
	zbx_init_agent_result(&result);
	zbx_init_library_sysinfo(NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

	if (SUCCEED != zbx_parse_item_key(key, &request))
		fail_msg("Cannot parse item key: %s", key);

	actual_ret = vfs_dev_get(&request, &result);
	zbx_mock_assert_sysinfo_ret_eq("Invalid "TEST_NAME" return value", expected_ret, actual_ret);

	if (SYSINFO_RET_OK == actual_ret)
	{
		char	**p_result;

		if (NULL == (p_result = ZBX_GET_STR_RESULT(&result)))
			fail_msg("NULL result in AGENT_RESULT while " TEST_NAME " was expected to succeed");

		zbx_mock_assert_str_eq(TEST_NAME, zbx_mock_get_parameter_string("out.json"), *p_result);
	}
	else
	{
		zbx_mock_error_t	error;
		zbx_mock_handle_t	handle;
		const char		*expected_prefix;

		zbx_mock_assert_ptr_ne("Invalid "TEST_NAME" error message", NULL, result.msg);

		/* "error prefix" is used instead of "error" when the exact wording of a part of the message is */
		/* not under the control of the code under test (e.g. it is produced by a third party library)  */
		if (ZBX_MOCK_SUCCESS == (error = zbx_mock_out_parameter("error_prefix", &handle)))
		{
			if (ZBX_MOCK_SUCCESS != zbx_mock_string(handle, &expected_prefix))
				fail_msg("Invalid \"error_prefix\" value in test case data");

			if (0 != strncmp(expected_prefix, result.msg, strlen(expected_prefix)))
			{
				fail_msg("Invalid "TEST_NAME" error message: expected prefix \"%s\", got \"%s\"",
						expected_prefix, result.msg);
			}
		}
		else if (ZBX_MOCK_NO_PARAMETER == error)
		{
			zbx_mock_assert_str_eq("Invalid "TEST_NAME" error message",
					zbx_mock_get_parameter_string("out.error"), result.msg);
		}
		else
			fail_msg("Cannot get \"error_prefix\": %s", zbx_mock_error_string(error));
	}

	zbx_free_agent_result(&result);
	zbx_free_agent_request(&request);
}
