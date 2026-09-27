## Process this file with automake to produce Makefile.in

EXTRA_DIST = \
	bin \
	lib \
	src \
	settings.sh \
	shutdown.sh \
	startup.sh

ZJG = bin/zabbix-java-gateway-$(VERSION).jar
LIB = $(srcdir)/lib/android-json-4.3_r3.1.jar:$(srcdir)/lib/logback-core-1.5.25.jar:$(srcdir)/lib/logback-classic-1.5.25.jar:$(srcdir)/lib/slf4j-api-2.0.16.jar:$(srcdir)/lib/dnsjava-3.6.4.jar

JUNIT = $(srcdir)/tests/junit-4.8.2.jar

ZJG_DEST = $(DESTDIR)$(sbindir)/zabbix_java

JMX_TEST_BEANS = tests/com/zabbix/gateway/jmx_test_beans

# static test resources, copied from source tree when building in separate directory
JMX_TEST_RESOURCES = jmxremote.access k_tools

all: $(ZJG)

$(ZJG): class $(srcdir)/src/com/zabbix/gateway/*.java
	$(JAVAC) -d class/src -classpath $(LIB) $(srcdir)/src/com/zabbix/gateway/*.java
	$(JAR) cf $(ZJG) -C class/src .

test: $(ZJG)
	$(JAVAC) -d $(JMX_TEST_BEANS) $(srcdir)/$(JMX_TEST_BEANS)/*.java
	if test "`cd $(srcdir) && pwd`" != "`pwd`"; then \
		for _r in $(JMX_TEST_RESOURCES); do \
			cp -R $(srcdir)/$(JMX_TEST_BEANS)/$${_r} $(JMX_TEST_BEANS)/ || exit 1; \
		done; \
	fi
	echo "badger useruser" > $(JMX_TEST_BEANS)/jmxremote.password
	chmod 600 $(JMX_TEST_BEANS)/jmxremote.password
	$(JAVAC) -d class/tests -classpath class/src:$(JUNIT) $(srcdir)/tests/com/zabbix/gateway/*.java
	java -classpath class/tests:$(LIB):$(ZJG):$(JUNIT) com.zabbix.gateway.AllTestRunner

class:
	$(MKDIR_P) bin
	$(MKDIR_P) class/src
	$(MKDIR_P) class/tests

install: all
	$(MKDIR_P) "$(ZJG_DEST)/bin"
	$(MKDIR_P) "$(ZJG_DEST)/lib"
	cp $(srcdir)/startup.sh $(srcdir)/shutdown.sh "$(ZJG_DEST)"
	if test ! -f "$(ZJG_DEST)/settings.sh"; then cp $(srcdir)/settings.sh "$(ZJG_DEST)"; fi
	cp $(ZJG) "$(ZJG_DEST)/bin"
	cp $(srcdir)/lib/*.jar "$(ZJG_DEST)/lib"
	if test ! -f "$(ZJG_DEST)/lib/logback.xml"; then cp $(srcdir)/lib/logback.xml "$(ZJG_DEST)/lib"; fi
	if test ! -f "$(ZJG_DEST)/lib/logback-console.xml"; then cp $(srcdir)/lib/logback-console.xml "$(ZJG_DEST)/lib"; fi

clean:
	rm -f bin/*
	rm -rf class/src/*
	rm -rf class/tests/*
	rm -f $(JMX_TEST_BEANS)/*.class
	if test "`cd $(srcdir) && pwd`" != "`pwd`"; then \
		for _r in $(JMX_TEST_RESOURCES); do \
			rm -rf $(JMX_TEST_BEANS)/$${_r}; \
		done; \
	fi
