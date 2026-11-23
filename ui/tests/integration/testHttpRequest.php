<?php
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

require_once dirname(__FILE__).'/../include/CIntegrationTest.php';

/**
 * Test suite for the JavaScript HttpRequest object.
 *
 * JavaScript is executed on the server as a Script item tested via item.test; the HttpRequest object is shared
 * by Script and Browser items, JavaScript preprocessing and webhooks.
 *
 * @required-components server
 * @configurationDataProvider serverConfigurationProvider
 * @onAfter clearData
 */
class testHttpRequest extends CIntegrationTest {
	private const WAIT_RECEIVER_TIMEOUT = 5;
	private const WAIT_RECEIVER_INTERVAL = 100000;
	private const SCRIPT_TIMEOUT = '5s';

	// Router for the PHP built-in web server: path => [Content-Type, body].
	private const RECEIVER_ROUTER = <<<'PHP'
<?php
$responses = [
	'/utf8' => ['text/plain; charset=UTF-8', 'ok'],
	'/latin1' => ['text/plain; charset=ISO-8859-1', "caf\xE9"],
	'/nul-latin1' => ['text/plain; charset=ISO-8859-1', "\x00"],
	'/empty-latin1' => ['text/plain; charset=ISO-8859-1', ''],
	'/empty-utf8' => ['text/plain; charset=UTF-8', ''],
	'/empty' => ['text/plain', '']
];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!array_key_exists($path, $responses)) {
	http_response_code(404);
	return true;
}
header('Content-Type: '.$responses[$path][0]);
header('Content-Length: '.strlen($responses[$path][1]));
echo $responses[$path][1];
return true;
PHP;

	private static $receiver_proc = null;
	private static $receiver_port = null;
	private static $temp_dir = null;

	public function serverConfigurationProvider(): array {
		return [
			self::COMPONENT_SERVER => [
				'LogFileSize' => 0
			]
		];
	}

	/**
	 * Start a local HTTP endpoint (PHP built-in web server) once for the whole suite.
	 */
	private function startReceiver(): void {
		if (is_resource(self::$receiver_proc)) {
			return;
		}

		self::$temp_dir = sys_get_temp_dir().'/zabbix_httprequest_'.getmypid().'_'.uniqid();

		if (!mkdir(self::$temp_dir, 0777, true) && !is_dir(self::$temp_dir)) {
			throw new Exception('Failed to create temporary directory: '.self::$temp_dir);
		}

		file_put_contents(self::$temp_dir.'/router.php', self::RECEIVER_ROUTER);

		// Find a free local TCP port.
		$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
		$this->assertNotFalse($socket, 'Failed to create temporary socket: '.$errstr);
		$addr = stream_socket_get_name($socket, false);
		fclose($socket);
		self::$receiver_port = (int) substr($addr, strrpos($addr, ':') + 1);

		// Command as array: no shell, so proc_terminate() stops the web server itself.
		// Empty default_charset: PHP must not append a charset to Content-Type.
		self::$receiver_proc = proc_open([PHP_BINARY, '-d', 'default_charset=', '-S',
				'127.0.0.1:'.self::$receiver_port, self::$temp_dir.'/router.php'
			], [
				1 => ['file', self::$temp_dir.'/receiver_stdout.log', 'w'],
				2 => ['file', self::$temp_dir.'/receiver_stderr.log', 'w']
			], $pipes, self::$temp_dir
		);
		$this->assertTrue(is_resource(self::$receiver_proc), 'Failed to start HTTP receiver process');

		$deadline = microtime(true) + self::WAIT_RECEIVER_TIMEOUT;

		do {
			$socket = @fsockopen('127.0.0.1', self::$receiver_port, $errno, $errstr, 1);

			if ($socket !== false) {
				fclose($socket);

				return;
			}

			usleep(self::WAIT_RECEIVER_INTERVAL);
		}
		while (microtime(true) < $deadline);

		$this->fail('HTTP receiver failed to start on port '.self::$receiver_port.': '.
			file_get_contents(self::$temp_dir.'/receiver_stderr.log')
		);
	}

	/**
	 * Stop the HTTP endpoint and remove temporary files.
	 */
	public static function clearData(): void {
		if (is_resource(self::$receiver_proc)) {
			proc_terminate(self::$receiver_proc);
			proc_close(self::$receiver_proc);
		}

		if (self::$temp_dir !== null && is_dir(self::$temp_dir)) {
			foreach (glob(self::$temp_dir.'/*') as $file) {
				@unlink($file);
			}

			@rmdir(self::$temp_dir);
		}

		self::$receiver_proc = null;
		self::$receiver_port = null;
		self::$temp_dir = null;
	}

	/**
	 * Execute JavaScript on the server.
	 *
	 * @param string $script  JavaScript code.
	 *
	 * @return array  item.test response.
	 */
	private function executeScript(string $script): array {
		if (CAPIHelper::getSessionId() === null) {
			$this->authorize(PHPUNIT_LOGIN_NAME, PHPUNIT_LOGIN_PWD);
		}

		$client = $this->getClient(self::COMPONENT_SERVER);
		$result = $client->testItem([
			'options' => ['single' => false, 'state' => 0],
			'item' => [
				'key' => 'httprequest.test',
				'type' => ITEM_TYPE_SCRIPT,
				'value_type' => ITEM_VALUE_TYPE_TEXT,
				'timeout' => self::SCRIPT_TIMEOUT,
				'params' => $script,
				'parameters' => []
			]
		], CAPIHelper::getSessionId());

		// A hang in native code never returns, not even after the script timeout.
		$this->assertNotFalse($result, 'No item.test response (JavaScript worker hung?): '.$client->getError());
		$this->assertArrayHasKey('item', $result);

		return $result;
	}

	/**
	 * Requests are made in order by one HttpRequest object; the script returns the body of the last one.
	 *
	 * @return array<string, array>
	 */
	public function charsetConversionDataProvider(): array {
		// [paths, expected body of the last request]
		return [
			// Converted body length is 0: the next request on the same object must not hang.
			'NUL byte, ISO-8859-1' =>			[['/nul-latin1', '/utf8'], 'ok'],
			'empty body, ISO-8859-1' =>			[['/utf8', '/empty-latin1', '/utf8'], 'ok'],

			// Controls: not affected.
			'empty body, UTF-8' =>				[['/utf8', '/empty-utf8', '/utf8'], 'ok'],
			'empty body, no charset' =>			[['/utf8', '/empty', '/utf8'], 'ok'],
			'ISO-8859-1 body is converted' =>	[['/latin1', '/latin1'], 'café']
		];
	}

	/**
	 * Charset conversion of a response must keep the response buffer usable for the next request made by the
	 * same HttpRequest object.
	 *
	 * @dataProvider charsetConversionDataProvider
	 *
	 * @param array  $paths     Paths requested in order by one HttpRequest object.
	 * @param string $expected  Expected body of the last request.
	 */
	public function testHttpRequest_charsetConversion(array $paths, string $expected): void {
		$this->startReceiver();

		$result = $this->executeScript('var request = new HttpRequest(), urls = '.json_encode(array_map(
				fn($path) => 'http://127.0.0.1:'.self::$receiver_port.$path, $paths
			)).', body;'.
			'urls.forEach(function (url) { body = request.get(url); });'.
			'return body;'
		);

		$this->assertArrayNotHasKey('error', $result['item'], 'Script failed: '.json_encode($result['item']));
		$this->assertSame($expected, $result['item']['result']);
	}
}
