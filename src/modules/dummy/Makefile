srcdir = .
top_srcdir = $(srcdir)/../../..
top_builddir = ../../..

dummy: $(srcdir)/dummy.c
	cc -fPIC -shared -o dummy.so $(srcdir)/dummy.c -I$(top_srcdir)/include -I$(top_srcdir)/include/common \
		-I$(top_builddir)/include/common
