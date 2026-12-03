include ../Makefile.include

noinst_PROGRAMS = \
	zbx_vault_path_normalize \
	zbx_hashicorp_dbcredid_compare \
	zbx_vault_get_kvs \
	zbx_cyberark_dbcredid_compare

VAULT_LIBS = \
	$(ANY_GROUPED_LIBS) \
	$(MOCK_DATA_DEPS) \
	$(MOCK_TEST_DEPS)

VAULT_WRAP_FLAGS = -Wl,--wrap=zbx_http_req

zbx_vault_path_normalize_SOURCES = \
	zbx_vault_path_normalize.c \
	../../zbxmocktest.h

zbx_vault_path_normalize_LDADD = $(VAULT_LIBS)
zbx_vault_path_normalize_LDFLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

zbx_hashicorp_dbcredid_compare_SOURCES = \
	zbx_hashicorp_dbcredid_compare.c \
	../../zbxmocktest.h

zbx_hashicorp_dbcredid_compare_LDADD = $(VAULT_LIBS)
zbx_hashicorp_dbcredid_compare_LDFLAGS = $(VAULT_WRAP_FLAGS) $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

zbx_vault_get_kvs_SOURCES = \
	zbx_vault_get_kvs.c \
	../../zbxmocktest.h

zbx_vault_get_kvs_LDADD = $(VAULT_LIBS)
zbx_vault_get_kvs_LDFLAGS = $(VAULT_WRAP_FLAGS) $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

zbx_cyberark_dbcredid_compare_SOURCES = \
	zbx_cyberark_dbcredid_compare.c \
	../../zbxmocktest.h

zbx_cyberark_dbcredid_compare_LDADD = $(VAULT_LIBS)
zbx_cyberark_dbcredid_compare_LDFLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

if SERVER
zbx_vault_path_normalize_LDADD += @SERVER_LIBS@
zbx_vault_path_normalize_LDFLAGS += @SERVER_LDFLAGS@
zbx_hashicorp_dbcredid_compare_LDADD += @SERVER_LIBS@
zbx_hashicorp_dbcredid_compare_LDFLAGS += @SERVER_LDFLAGS@
zbx_vault_get_kvs_LDADD += @SERVER_LIBS@
zbx_vault_get_kvs_LDFLAGS += @SERVER_LDFLAGS@
zbx_cyberark_dbcredid_compare_LDADD += @SERVER_LIBS@
zbx_cyberark_dbcredid_compare_LDFLAGS += @SERVER_LDFLAGS@
else
if PROXY
zbx_vault_path_normalize_LDADD += @PROXY_LIBS@
zbx_vault_path_normalize_LDFLAGS += @PROXY_LDFLAGS@
zbx_hashicorp_dbcredid_compare_LDADD += @PROXY_LIBS@
zbx_hashicorp_dbcredid_compare_LDFLAGS += @PROXY_LDFLAGS@
zbx_vault_get_kvs_LDADD += @PROXY_LIBS@
zbx_vault_get_kvs_LDFLAGS += @PROXY_LDFLAGS@
zbx_cyberark_dbcredid_compare_LDADD += @PROXY_LIBS@
zbx_cyberark_dbcredid_compare_LDFLAGS += @PROXY_LDFLAGS@
endif
endif

zbx_vault_path_normalize_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
zbx_hashicorp_dbcredid_compare_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
zbx_vault_get_kvs_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
zbx_cyberark_dbcredid_compare_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
