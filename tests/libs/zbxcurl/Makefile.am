include ../Makefile.include

noinst_PROGRAMS = \
	zbx_url_path_normalize

CURL_LIBS = \
	$(ANY_GROUPED_LIBS) \
	$(MOCK_DATA_DEPS) \
	$(MOCK_TEST_DEPS)

zbx_url_path_normalize_SOURCES = \
	zbx_url_path_normalize.c \
	../../zbxmocktest.h

zbx_url_path_normalize_LDADD = $(CURL_LIBS)
zbx_url_path_normalize_LDFLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

if SERVER
zbx_url_path_normalize_LDADD += @SERVER_LIBS@
zbx_url_path_normalize_LDFLAGS += @SERVER_LDFLAGS@
else
if PROXY
zbx_url_path_normalize_LDADD += @PROXY_LIBS@
zbx_url_path_normalize_LDFLAGS += @PROXY_LDFLAGS@
endif
endif

zbx_url_path_normalize_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
