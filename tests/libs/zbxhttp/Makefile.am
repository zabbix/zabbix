include ../Makefile.include

noinst_PROGRAMS = \
	zbx_determine_charset

if HAVE_LIBCURL
noinst_PROGRAMS += \
	zbx_http_convert_to_utf8
endif

HTTP_LIBS = \
	$(ANY_GROUPED_LIBS) \
	$(MOCK_DATA_DEPS) \
	$(MOCK_TEST_DEPS)

zbx_determine_charset_SOURCES = \
	zbx_determine_charset.c \
	../../zbxmocktest.h

zbx_determine_charset_LDADD = $(HTTP_LIBS)
zbx_determine_charset_LDFLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS)

if SERVER
zbx_determine_charset_LDADD += @SERVER_LIBS@
zbx_determine_charset_LDFLAGS += @SERVER_LDFLAGS@
else
if PROXY
zbx_determine_charset_LDADD += @PROXY_LIBS@
zbx_determine_charset_LDFLAGS += @PROXY_LDFLAGS@
endif
endif

zbx_determine_charset_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)

if HAVE_LIBCURL
zbx_http_convert_to_utf8_SOURCES = \
	zbx_http_convert_to_utf8.c \
	../../zbxmocktest.h

zbx_http_convert_to_utf8_LDADD = $(HTTP_LIBS)
zbx_http_convert_to_utf8_LDFLAGS = $(CMOCKA_LDFLAGS) $(YAML_LDFLAGS) \
	-Wl,--wrap=zbx_curl_content_type

if SERVER
zbx_http_convert_to_utf8_LDADD += @SERVER_LIBS@
zbx_http_convert_to_utf8_LDFLAGS += @SERVER_LDFLAGS@
else
if PROXY
zbx_http_convert_to_utf8_LDADD += @PROXY_LIBS@
zbx_http_convert_to_utf8_LDFLAGS += @PROXY_LDFLAGS@
endif
endif

zbx_http_convert_to_utf8_CFLAGS = -I@top_srcdir@/tests $(CMOCKA_CFLAGS) $(YAML_CFLAGS)
endif
