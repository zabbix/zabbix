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

package dev

import (
	"errors"
	"io"
	"io/fs"
	"path"
	"strings"
	"syscall"
	"testing"
	"testing/fstest"
	"time"

	"github.com/google/go-cmp/cmp"
	"golang.org/x/sys/unix"
)

// maxSymlinkDepth mirrors the limit after which filepath.EvalSymlinks() gives up.
const maxSymlinkDepth = 255

var errTooManySymlinks = errors.New("too many symbolic links")

// mockFileSystem is an in-memory fileSystem backed by fstest.MapFS. It accepts the same absolute
// paths the plugin uses for the real filesystem and maps them onto the MapFS' unrooted ones, so
// tests can describe e.g. "/sys/dev/block/8:0/size" directly. Parent directories do not have to
// be added explicitly, MapFS synthesizes them from the files they contain.
type mockFileSystem struct {
	files fstest.MapFS
}

// newMockFS returns an empty in-memory fileSystem and its backing map, to be populated with the
// mock*() helpers below. Every test gets its own instance, so tests using it can run in parallel.
func newMockFS() (mockFileSystem, fstest.MapFS) {
	files := fstest.MapFS{}

	return mockFileSystem{files: files}, files
}

// sysfsPath returns the path of a file under the /sys/dev/block directory.
func sysfsPath(elem ...string) string {
	return path.Join(append([]string{sysBlkdevLocation}, elem...)...)
}

func newMapFile(data string, mode fs.FileMode, sys any) *fstest.MapFile {
	return &fstest.MapFile{Data: []byte(data), Mode: mode, ModTime: time.Time{}, Sys: sys}
}

func newDeviceStat(mode uint32, major, minor uint32) *syscall.Stat_t {
	var stat syscall.Stat_t

	stat.Mode = mode
	stat.Rdev = unix.Mkdev(major, minor)

	return &stat
}

// mockFile adds a regular file with the given content.
func mockFile(files fstest.MapFS, name, content string) {
	files[toMapFSPath(name)] = newMapFile(content, 0o444, nil)
}

// mockDir adds an (empty) directory.
func mockDir(files fstest.MapFS, name string) {
	files[toMapFSPath(name)] = newMapFile("", fs.ModeDir|0o555, nil)
}

// mockSymlink adds a symbolic link pointing to target, which must be relative to the directory
// containing the link (as /dev/disk/by-id/ links are).
func mockSymlink(files fstest.MapFS, name, target string) {
	files[toMapFSPath(name)] = newMapFile(target, fs.ModeSymlink|0o777, nil)
}

// mockBlockDevice adds a block device node with the given major:minor number, reported the same
// way os.Stat() reports one: fs.ModeDevice in Mode() and a *syscall.Stat_t in Sys().
func mockBlockDevice(files fstest.MapFS, name string, major, minor uint32) {
	files[toMapFSPath(name)] = newMapFile("", fs.ModeDevice|0o660, newDeviceStat(syscall.S_IFBLK|0o660, major, minor))
}

// mockCharDevice adds a character device node with the given major:minor number.
func mockCharDevice(files fstest.MapFS, name string, major, minor uint32) {
	mode := fs.ModeDevice | fs.ModeCharDevice | 0o660
	files[toMapFSPath(name)] = newMapFile("", mode, newDeviceStat(syscall.S_IFCHR|0o660, major, minor))
}

func toMapFSPath(name string) string {
	name = strings.TrimPrefix(path.Clean(name), "/")
	if name == "" {
		return "."
	}

	return name
}

func (m mockFileSystem) Open(name string) (io.ReadCloser, error) {
	return m.files.Open(toMapFSPath(name))
}

func (m mockFileSystem) ReadFile(name string) ([]byte, error) {
	return m.files.ReadFile(toMapFSPath(name))
}

func (m mockFileSystem) ReadDir(name string) ([]fs.DirEntry, error) {
	return m.files.ReadDir(toMapFSPath(name))
}

func (m mockFileSystem) Stat(name string) (fs.FileInfo, error) {
	return m.files.Stat(toMapFSPath(name))
}

func (m mockFileSystem) Lstat(name string) (fs.FileInfo, error) {
	return m.files.Lstat(toMapFSPath(name))
}

// EvalSymlinks resolves every symbolic link in an absolute path one element at a time, the same
// way filepath.EvalSymlinks() does, and fails if any element does not exist.
func (m mockFileSystem) EvalSymlinks(name string) (string, error) {
	resolved := "/"
	pending := strings.Split(strings.Trim(path.Clean(name), "/"), "/")

	for links := 0; len(pending) > 0; {
		next := path.Join(resolved, pending[0])
		pending = pending[1:]

		info, err := m.Lstat(next)
		if err != nil {
			return "", err
		}

		if info.Mode()&fs.ModeSymlink == 0 {
			resolved = next

			continue
		}

		links++
		if links > maxSymlinkDepth {
			return "", errTooManySymlinks
		}

		target, err := m.files.ReadLink(toMapFSPath(next))
		if err != nil {
			return "", err
		}

		pending = append(strings.Split(target, "/"), pending...)
	}

	return resolved, nil
}

func TestMockFileSystemEvalSymlinks(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockBlockDevice(files, devLocation+testDeviceSda, 8, 0)
	mockSymlink(files, "/dev/disk/by-id/ata-a", "../../sda")
	mockSymlink(files, "/dev/disk/by-id/chained", "ata-a")
	mockSymlink(files, "/dev/disk/by-id/broken", "../../missing")
	mockSymlink(files, "/dev/disk/by-id/loop", "loop")

	tests := []struct {
		name    string
		in      string
		want    string
		wantErr bool
	}{
		{testCaseValid, "/dev/disk/by-id/ata-a", devLocation + testDeviceSda, false},
		{"+root", "/", "/", false},
		{"+noLinks", devLocation + testDeviceSda, devLocation + testDeviceSda, false},
		{"+chainedLinks", "/dev/disk/by-id/chained", devLocation + testDeviceSda, false},
		{"-missing", "/dev/missing", "", true},
		{"-brokenLink", "/dev/disk/by-id/broken", "", true},
		{"-linkLoop", "/dev/disk/by-id/loop", "", true},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got, err := fsys.EvalSymlinks(tt.in)
			if (err != nil) != tt.wantErr {
				t.Fatalf("EvalSymlinks(%q) error = %s, wantErr %t", tt.in, err, tt.wantErr)
			}

			if got != tt.want {
				t.Fatalf("EvalSymlinks(%q) = %q, want %q", tt.in, got, tt.want)
			}
		})
	}
}

// TestOSFileSystemRead checks that the production fileSystem reads files from the real filesystem.
// It reads this package's own source, so it needs no files created for it.
func TestOSFileSystemRead(t *testing.T) {
	t.Parallel()

	const self = "filesystem_linux.go"

	var osFS osFileSystem

	data, err := osFS.ReadFile(self)
	if err != nil || !strings.Contains(string(data), "type osFileSystem struct") {
		t.Fatalf("ReadFile(%q) = (%d bytes, %s), want this package's source", self, len(data), err)
	}

	file, err := osFS.Open(self)
	if err != nil {
		t.Fatalf("Open(%q) error = %s", self, err)
	}

	opened, err := io.ReadAll(file)
	if err != nil {
		t.Fatalf("ReadAll(%q) error = %s", self, err)
	}

	err = file.Close()
	if err != nil {
		t.Fatalf("Close(%q) error = %s", self, err)
	}

	diff := cmp.Diff(string(data), string(opened))
	if diff != "" {
		t.Fatalf("Open(%q) content differs from ReadFile() (-ReadFile +Open):\n%s", self, diff)
	}
}

// TestOSFileSystemMetadata checks that the production fileSystem inspects the real filesystem. It
// only looks at directories guaranteed to exist, so it needs neither privileges nor files created
// for it.
func TestOSFileSystemMetadata(t *testing.T) {
	t.Parallel()

	var osFS osFileSystem

	entries, err := osFS.ReadDir(".")
	if err != nil || len(entries) == 0 {
		t.Fatalf("ReadDir(\".\") = (%d entries, %s), want a non-empty listing", len(entries), err)
	}

	info, err := osFS.Stat("/")
	if err != nil {
		t.Fatalf("Stat(\"/\") error = %s", err)
	}

	if !info.IsDir() {
		t.Fatalf("Stat(\"/\") mode = %s, want a directory", info.Mode())
	}

	info, err = osFS.Lstat("/")
	if err != nil {
		t.Fatalf("Lstat(\"/\") error = %s", err)
	}

	if !info.IsDir() {
		t.Fatalf("Lstat(\"/\") mode = %s, want a directory", info.Mode())
	}

	resolved, err := osFS.EvalSymlinks("/")
	if err != nil || resolved != "/" {
		t.Fatalf("EvalSymlinks(\"/\") = (%q, %s), want (\"/\", nil)", resolved, err)
	}
}
