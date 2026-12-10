<?php declare(strict_types = 0);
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


use PHPUnit\Framework\TestCase;

class CTimeUnitValidatorTest extends TestCase {
	public function dataProvider(): array {
		return [
			// Valid time units.
			['10',			['max' => ZBX_MAX_DATE],													null],
			['10s',			['max' => ZBX_MAX_DATE],													null],
			['10h',			['max' => ZBX_MAX_DATE],													null],
			['90s',			['max' => 90], 																null],
			['0',			['max' => 90], 																null],
			['{$MACRO}',	['usermacros' => true, 'max' => ZBX_MAX_DATE],								null],
			['{#MACRO}',	['lldmacros' => true, 'max' => ZBX_MAX_DATE],								null],
			['5y',			['with_year' => true, 'max' => ZBX_MAX_DATE],								null],
			['0',			['accept_zero' => true, 'min' => 10, 'max' => 50],							null],
			['0s',			['accept_zero' => true, 'min' => 10, 'max' => 50],							null],
			['0h',			['accept_zero' => true, 'min' => 10, 'max' => 50],							null],

			// Valid time units with ns.
			['10ms',		['with_ns' => true],														null],
			['10us',		['with_ns' => true],														null],
			['0ns',			['with_ns' => true],														null],

			// Invalid time units with ns.
			['10ms',		[],																'a time unit is expected'],
			['10us',		[],																'a time unit is expected'],
			['0ns',			[],																'a time unit is expected'],

			// Invalid time: format with ns.
			['-2ns',		[],																'a time unit is expected'],
			['-2ms',		[],																'a time unit is expected'],
			['-2us',		[],																'a time unit is expected'],
			['-2ns',		['with_year' => true],											'a time unit is expected'],
			['-2ms',		['with_year' => true],											'a time unit is expected'],
			['-2us',		['with_year' => true],											'a time unit is expected'],
			['2ns',			['with_year' => true, 'max' => ZBX_MAX_DATE],					'a time unit is expected'],
			['2ms',			['with_year' => true, 'max' => ZBX_MAX_DATE],					'a time unit is expected'],
			['2us',			['with_year' => true, 'max' => ZBX_MAX_DATE],					'a time unit is expected'],

			// Invalid time: format.
			['-2s',			[],																'a time unit is expected'],
			['10M',			[],																'a time unit is expected'],
			['10y',			[],																'a time unit is expected'],
			['10h 10s',		['max' => ZBX_MAX_DATE], 										'a time unit is expected'],
			['{$MACRO}',	[],																'a time unit is expected'],
			['{MACRO}',		[],																'a time unit is expected'],
			['zzzz',		[],																'a time unit is expected'],
			['now',			[],																'a time unit is expected'],

			// Invalid time: only one macro is allowed.
			['{$MA}{$MA}',	['usermacros' => true],										'a time unit is expected'],
			['10{$MA}',		['usermacros' => true],										'a time unit is expected'],
			['{#MA}{$MA}',	['usermacros' => true, 'lldmacros' => true],				'a time unit is expected'],

			// Invalid time: out of min/max range.
			['100s',		['max' => 30],													'value must be between 0 and 30s'],
			['100s',		['max' => 60],													'value must be between 0 and 60s (1m)'],
			['100s',		['max' => 61],													'value must be between 0 and 61s (1m 1s)'],
			['100s',		['max' => 90],													'value must be between 0 and 90s (1m 30s)'],
			['100s',		['min' => SEC_PER_HOUR, 'max' => SEC_PER_DAY],					'value must be between 3600s (1h) and 86400s (1d)'],
			['0',			['min' => 5, 'max' => SEC_PER_YEAR],							'value must be between 5s and 31536000s (365d)'],
			['0',			['min' => 5, 'max' => SEC_PER_YEAR, 'with_year' => true],		'value must be between 5s and 31536000s (1y)'],
			['0',			['min' => SEC_PER_HOUR, 'max' => 25 * SEC_PER_YEAR],			'value must be between 3600s (1h) and 788400000s (9125d)'],
			['9126d',		['min' => null, 'max' => SEC_PER_YEAR],							'value must be less than or equal to 31536000s (365d)'],
			['9126d',		['min' => null, 'max' => SEC_PER_YEAR, 'with_year' => true],	'value must be less than or equal to 31536000s (1y)'],
			['0',			['min' => SEC_PER_YEAR, 'max' => null],							'value must be greater than or equal to 31536000s (365d)'],
			['0',			['min' => SEC_PER_YEAR, 'max' => null, 'with_year' => true],	'value must be greater than or equal to 31536000s (1y)']
		];
	}

	/**
	 * @dataProvider dataProvider
	 */
	public function testTimeUnitValidator($name, $options, $expected_error): void {
		$validator = new CTimeUnitValidator($options);

		$expected_result = $expected_error === null;
		$this->assertEquals($expected_result, $validator->validate($name));
		$this->assertSame($expected_error, $validator->getError());
	}
}
