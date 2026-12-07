if HAVE_LIBCURL
if SERVER
VAULT_tests = \
	zbx_vault_path_normalize \
	zbx_vault_dbcredid_compare
else
if PROXY
VAULT_tests = \
	zbx_vault_path_normalize \
	zbx_vault_dbcredid_compare
endif
endif
endif

noinst_PROGRAMS = $(VAULT_tests)

VAULT_LIBS = \
	$(top_srcdir)/tests/libzbxmocktest.a \
	$(top_srcdir)/tests/libzbxmockdata.a \
	$(top_srcdir)/src/libs/zbxvault/libzbxvault.a \
	$(top_srcdir)/src/libs/zbxhttp/libzbxhttp.a \
	$(top_srcdir)/src/libs/zbxjson/libzbxjson.a \
	$(top_srcdir)/src/libs/zbxalgo/libzbxalgo.a \
	$(top_srcdir)/src/libs/zbxregexp/libzbxregexp.a \
	$(top_srcdir)/src/libs/zbxcommon/libzbxcommon.a \
	$(top_srcdir)/src/libs/zbxcomms/libzbxcomms.a \
	$(top_srcdir)/src/libs/zbxcompress/libzbxcompress.a \
	$(top_srcdir)/src/libs/zbxcommon/libzbxcommon.a \
	$(top_srcdir)/src/libs/zbxnix/libzbxnix.a \
	$(top_srcdir)/src/libs/zbxcrypto/libzbxcrypto.a \
	$(top_srcdir)/src/libs/zbxsys/libzbxsys.a \
	$(top_srcdir)/src/libs/zbxlog/libzbxlog.a \
	$(top_srcdir)/src/libs/zbxprof/libzbxprof.a \
	$(top_srcdir)/src/libs/zbxsys/libzbxsys.a \
	$(top_srcdir)/src/libs/zbxconf/libzbxconf.a \
	$(top_srcdir)/src/libs/zbxhttp/libzbxhttp.a \
	$(top_srcdir)/tests/libzbxmockdata.a

if SERVER
VAULT_LIBS += @SERVER_LIBS@
VAULT_LINK_FLAGS = @SERVER_LDFLAGS@
else
if PROXY
VAULT_LIBS += @PROXY_LIBS@
VAULT_LINK_FLAGS = @PROXY_LDFLAGS@
endif
endif

COMMON_SRC = \
	../../zbxmocktest.h

COMMON_FLAGS = -I@top_srcdir@/tests

zbx_vault_path_normalize_SOURCES = zbx_vault_path_normalize.c $(COMMON_SRC)
zbx_vault_path_normalize_LDADD = $(VAULT_LIBS)
zbx_vault_path_normalize_LDFLAGS = $(VAULT_LINK_FLAGS)
zbx_vault_path_normalize_CFLAGS = $(COMMON_FLAGS)

zbx_vault_dbcredid_compare_SOURCES = zbx_vault_dbcredid_compare.c $(COMMON_SRC)
zbx_vault_dbcredid_compare_LDADD = $(VAULT_LIBS)
zbx_vault_dbcredid_compare_LDFLAGS = $(VAULT_LINK_FLAGS)
zbx_vault_dbcredid_compare_CFLAGS = $(COMMON_FLAGS)
