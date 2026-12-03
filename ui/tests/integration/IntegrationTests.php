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

require_once dirname(__FILE__).'/testInitialConfSync.php';
require_once dirname(__FILE__).'/testProxyConfSync.php';
require_once dirname(__FILE__).'/testTimescaleDb.php';
require_once dirname(__FILE__).'/testDataCollection.php';
require_once dirname(__FILE__).'/testEncryptionDataCollection.php';
require_once dirname(__FILE__).'/testBinaryAndJSONValueTypesDataCollection.php';
require_once dirname(__FILE__).'/testDiagnosticDataTask.php';
require_once dirname(__FILE__).'/testLowLevelDiscovery.php';
require_once dirname(__FILE__).'/testGoAgentDataCollection.php';
require_once dirname(__FILE__).'/testItemState.php';
require_once dirname(__FILE__).'/testValuemaps.php';
require_once dirname(__FILE__).'/testTriggerLinking.php';
require_once dirname(__FILE__).'/testTagInheritance.php';
require_once dirname(__FILE__).'/testGraphLinking.php';
require_once dirname(__FILE__).'/testEscalations.php';
require_once dirname(__FILE__).'/testAlertingForServices.php';
require_once dirname(__FILE__).'/testComplexServiceStatus.php';
require_once dirname(__FILE__).'/testServiceRoles.php';
require_once dirname(__FILE__).'/testMacros.php';
require_once dirname(__FILE__).'/testExpressionTriggerMacros.php';
require_once dirname(__FILE__).'/testAgentItems.php';
require_once dirname(__FILE__).'/testVfsDevGet.php';
require_once dirname(__FILE__).'/testVfsFsGet.php';
require_once dirname(__FILE__).'/testScriptItems.php';
require_once dirname(__FILE__).'/testItemRate.php';
require_once dirname(__FILE__).'/testHistoryValueDuplicates.php';
require_once dirname(__FILE__).'/testHighAvailability.php';
require_once dirname(__FILE__).'/testUserParametersReload.php';
require_once dirname(__FILE__).'/testTriggerState.php';
require_once dirname(__FILE__).'/testTriggerCEP.php';
require_once dirname(__FILE__).'/testTriggerCEPAtScale.php';
require_once dirname(__FILE__).'/testTriggerCEPRestart.php';
/* require_once dirname(__FILE__).'/testTlsRequest.php'; */
require_once dirname(__FILE__).'/testActiveAvailability.php';
require_once dirname(__FILE__).'/testActiveCheckHeartbeat.php';
require_once dirname(__FILE__).'/testEventsCauseAndSymptoms.php';
/* require_once dirname(__FILE__).'/testDiscoveryRules.php'; snmpsim does not work properly on new Debian */
require_once dirname(__FILE__).'/testAutoregistration.php';
require_once dirname(__FILE__).'/testAutoregistrationPSK.php';
require_once dirname(__FILE__).'/testAutoregistrationHostMetaDataItem.php';
require_once dirname(__FILE__).'/testHistoryGet.php';
require_once dirname(__FILE__).'/testAutoregistrationProxyGroup.php';
require_once dirname(__FILE__).'/testProxyGroupHostReassign.php';
require_once dirname(__FILE__).'/testHistoryPush.php';
require_once dirname(__FILE__).'/testWebScenarioDynamicVariables.php';
require_once dirname(__FILE__).'/testItemTimeouts.php';
require_once dirname(__FILE__).'/testIpmiChecks.php';
require_once dirname(__FILE__).'/testUserMacrosInItemNames.php';
require_once dirname(__FILE__).'/testConnectorExport.php';
require_once dirname(__FILE__).'/testScriptManualInput.php';
require_once dirname(__FILE__).'/testAgentJsonProtocol.php';
require_once dirname(__FILE__).'/testTrapperAuthentication.php';
require_once dirname(__FILE__).'/testSnmpTrapsInHa.php';
require_once dirname(__FILE__).'/testPermissions.php';
require_once dirname(__FILE__).'/testFunctionChangeCount.php';
require_once dirname(__FILE__).'/testProxyHa.php';
require_once dirname(__FILE__).'/testBrowserMonitoring.php';
require_once dirname(__FILE__).'/testHostConnMacroValidation.php';
require_once dirname(__FILE__).'/testConfigVariables.php';
require_once dirname(__FILE__).'/testLLDLinking.php';
require_once dirname(__FILE__).'/testUserMacrosWithContext.php';
require_once dirname(__FILE__).'/testUserMacrosWithContextRegex.php';
require_once dirname(__FILE__).'/testNestedLLD.php';
require_once dirname(__FILE__).'/testFunctions.php';
require_once dirname(__FILE__).'/testCalculatedExpression.php';
require_once dirname(__FILE__).'/testDiagInfo.php';
require_once dirname(__FILE__).'/testLLDHistorySyncAtScale.php';
require_once dirname(__FILE__).'/testLLDProxyHistorySyncAtScale.php';
require_once dirname(__FILE__).'/testLLDTelemetrySyncAtScale.php';
require_once dirname(__FILE__).'/testLLDTelemetrySyncAtScaleJsonPathTrigger.php';
/* require_once dirname(__FILE__).'/testLLDTelemetrySyncAtScaleClickHouseCollector.php'; */

/* require_once dirname(__FILE__).'/testLLDHistorySyncAtScaleSingleSyncer.php'; can be enabled to test with single history syncer */
require_once dirname(__FILE__).'/testHousekeepingConfSync.php';
require_once dirname(__FILE__).'/testBridgeAdapter.php';
require_once dirname(__FILE__).'/testTelnetChecks.php';
/*require_once dirname(__FILE__).'/testSnmpEngineIdCache.php';*/
require_once dirname(__FILE__).'/testHashicorpVault.php';
/* require_once dirname(__FILE__).'/testVaultMacros.php'; should be enabled when Vault is available on Jenkins */
/* require_once dirname(__FILE__).'/testVaultMacrosProxy.php'; should be enabled when Vault is available on Jenkins */
/* require_once dirname(__FILE__).'/testVaultMacrosProxyProvider.php'; should be enabled when Vault is available on Jenkins */
require_once dirname(__FILE__).'/testScheduledReports.php';
require_once dirname(__FILE__).'/testInternalJavaItem.php';
require_once dirname(__FILE__).'/testReportTest.php';
/* require_once dirname(__FILE__).'/testTelemetryQueryItems.php'; */
require_once dirname(__FILE__).'/testTelemetryQueryItemsWithProxyInput.php';

use PHPUnit\Framework\TestSuite;

class IntegrationTests {
	public static function suite() {
		$suite = new TestSuite('Integration');

		global $HISTORY_PROVIDERS;
		if (substr(getenv('DB'), 0, 4) === "tsdb" && !isset($HISTORY_PROVIDERS)) {
			$suite->addTestSuite('testTimescaleDb');
		}
		/*$suite->addTestSuite('testDiscoveryRules'); */
		$suite->addTestSuite('testAutoregistration');
		$suite->addTestSuite('testAutoregistrationPSK');
		$suite->addTestSuite('testAutoregistrationHostMetaDataItem');
		$suite->addTestSuite('testAutoregistrationProxyGroup');
		$suite->addTestSuite('testIpmiChecks');
		$suite->addTestSuite('testProxyGroupHostReassign');
		$suite->addTestSuite('testDataCollection');
		$suite->addTestSuite('testEncryptionDataCollection');
		$suite->addTestSuite('testBinaryAndJSONValueTypesDataCollection');
		$suite->addTestSuite('testDiagnosticDataTask');
		$suite->addTestSuite('testLowLevelDiscovery');
		$suite->addTestSuite('testGoAgentDataCollection');
		$suite->addTestSuite('testItemState');
		$suite->addTestSuite('testVfsFsGet');
		$suite->addTestSuite('testVfsDevGet');
		$suite->addTestSuite('testValuemaps');
		$suite->addTestSuite('testTriggerLinking');
		$suite->addTestSuite('testTagInheritance');
		$suite->addTestSuite('testGraphLinking');
		$suite->addTestSuite('testEscalations');
		$suite->addTestSuite('testAlertingForServices');
		$suite->addTestSuite('testComplexServiceStatus');
		$suite->addTestSuite('testServiceRoles');
		$suite->addTestSuite('testMacros');
		$suite->addTestSuite('testExpressionTriggerMacros');
		$suite->addTestSuite('testAgentItems');
		$suite->addTestSuite('testScriptItems');
		$suite->addTestSuite('testItemRate');
		$suite->addTestSuite('testHistoryValueDuplicates');
		$suite->addTestSuite('testHighAvailability');
		$suite->addTestSuite('testUserParametersReload');
		$suite->addTestSuite('testTriggerState');
		/* $suite->addTestSuite('testTlsRequest'); */
		$suite->addTestSuite('testActiveAvailability');
		$suite->addTestSuite('testActiveCheckHeartbeat');
		$suite->addTestSuite('testProxyConfSync');
		$suite->addTestSuite('testInitialConfSync');
		$suite->addTestSuite('testEventsCauseAndSymptoms');
		$suite->addTestSuite('testHistoryGet');
		$suite->addTestSuite('testHistoryPush');
		$suite->addTestSuite('testItemTimeouts');
		$suite->addTestSuite('testUserMacrosInItemNames');
		$suite->addTestSuite('testConnectorExport');
		$suite->addTestSuite('testScriptManualInput');
		$suite->addTestSuite('testAgentJsonProtocol');
		$suite->addTestSuite('testTrapperAuthentication');
		$suite->addTestSuite('testSnmpTrapsInHa');
		$suite->addTestSuite('testPermissions');
		$suite->addTestSuite('testFunctionChangeCount');
		$suite->addTestSuite('testProxyHa');
		$suite->addTestSuite('testBrowserMonitoring');
		$suite->addTestSuite('testHostConnMacroValidation');
		$suite->addTestSuite('testConfigVariables');
		$suite->addTestSuite('testLLDLinking');
		$suite->addTestSuite('testUserMacrosWithContext');
		$suite->addTestSuite('testUserMacrosWithContextRegex');
		$suite->addTestSuite('testNestedLLD');
		$suite->addTestSuite('testFunctions');
		$suite->addTestSuite('testCalculatedExpression');
		$suite->addTestSuite('testDiagInfo');
		$suite->addTestSuite('testHousekeepingConfSync');
		$suite->addTestSuite('testWebScenarioDynamicVariables');
		$suite->addTestSuite('testBridgeAdapter');
		$suite->addTestSuite('testTelnetChecks');
		/*$suite->addTestSuite('testSnmpEngineIdCache');*/
		$suite->addTestSuite('testHashicorpVault');
		/* $suite->addTestSuite('testVaultMacros'); should be enabled when Vault is available on Jenkins */
		/* $suite->addTestSuite('testVaultMacrosProxy'); should be enabled when Vault is available on Jenkins */
		/* $suite->addTestSuite('testVaultMacrosProxyProvider'); should be enabled when Vault is available on Jenkins */
		$suite->addTestSuite('testScheduledReports');
		$suite->addTestSuite('testInternalJavaItem');
		$suite->addTestSuite('testReportTest');
		$suite->addTestSuite('testTriggerCEP');
		$suite->addTestSuite('testTriggerCEPRestart');
		$suite->addTestSuite('testLLDHistorySyncAtScale');
		$suite->addTestSuite('testLLDProxyHistorySyncAtScale');
		$suite->addTestSuite('testLLDTelemetrySyncAtScale');
		$suite->addTestSuite('testLLDTelemetrySyncAtScaleJsonPathTrigger');
		$suite->addTestSuite('testTelemetryQueryItemsWithProxyInput');
		/* $suite->addTestSuite('testLLDTelemetrySyncAtScaleClickHouseCollector'); */

		/* $suite->addTestSuite('testTriggerCEPAtScale'); */
		/* $suite->addTestSuite('testLLDHistorySyncAtScaleSingleSyncer'); */
		/* $suite->addTestSuite('testTelemetryQueryItems'); */
		return $suite;
	}
}
