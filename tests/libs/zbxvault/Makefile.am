include ../Makefile.include

VAULT_tests = \
	zbx_vault_path_normalize \
	zbx_hashicorp_dbcredid_compare \
	zbx_vault_get_kvs \
	zbx_cyberark_dbcredid_compare

VAULT_LIBS = \
	$(ANY_GROUPED_LIBS) \
	$(MOCK_DATA_DEPS) \
	$(MOCK_TEST_DEPS)

VAULT_LINK_FLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

VAULT_WRAP_FLAGS = -Wl,--wrap=zbx_http_req

if SERVER
noinst_PROGRAMS = $(VAULT_tests)

VAULT_LIBS += @SERVER_LIBS@
VAULT_LINK_FLAGS += @SERVER_LDFLAGS@
else
if PROXY
noinst_PROGRAMS = $(VAULT_tests)

VAULT_LIBS += @PROXY_LIBS@
VAULT_LINK_FLAGS += @PROXY_LDFLAGS@
endif
endif

COMMON_SRC = \
	../../zbxmocktest.h

COMMON_FLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)

zbx_vault_path_normalize_SOURCES = zbx_vault_path_normalize.c $(COMMON_SRC)
zbx_vault_path_normalize_LDADD = $(VAULT_LIBS)
zbx_vault_path_normalize_LDFLAGS = $(VAULT_LINK_FLAGS)
zbx_vault_path_normalize_CFLAGS = $(COMMON_FLAGS)

zbx_hashicorp_dbcredid_compare_SOURCES = zbx_hashicorp_dbcredid_compare.c $(COMMON_SRC)
zbx_hashicorp_dbcredid_compare_LDADD = $(VAULT_LIBS)
zbx_hashicorp_dbcredid_compare_LDFLAGS = $(VAULT_WRAP_FLAGS) $(VAULT_LINK_FLAGS)
zbx_hashicorp_dbcredid_compare_CFLAGS = $(COMMON_FLAGS)

zbx_vault_get_kvs_SOURCES = zbx_vault_get_kvs.c $(COMMON_SRC)
zbx_vault_get_kvs_LDADD = $(VAULT_LIBS)
zbx_vault_get_kvs_LDFLAGS = $(VAULT_WRAP_FLAGS) $(VAULT_LINK_FLAGS)
zbx_vault_get_kvs_CFLAGS = $(COMMON_FLAGS)

zbx_cyberark_dbcredid_compare_SOURCES = zbx_cyberark_dbcredid_compare.c $(COMMON_SRC)
zbx_cyberark_dbcredid_compare_LDADD = $(VAULT_LIBS)
zbx_cyberark_dbcredid_compare_LDFLAGS = $(VAULT_LINK_FLAGS)
zbx_cyberark_dbcredid_compare_CFLAGS = $(COMMON_FLAGS)
