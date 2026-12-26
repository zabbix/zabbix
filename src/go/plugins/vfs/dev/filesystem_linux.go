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
	"io"
	"io/fs"
	"os"
	"path/filepath"
)

// fileSystem is the subset of filesystem access used by the plugin to inspect /dev, /proc and
// /sys. It exists so that unit tests can substitute an in-memory tree for the real filesystem.
type fileSystem interface {
	Open(name string) (io.ReadCloser, error)
	ReadFile(name string) ([]byte, error)
	ReadDir(name string) ([]fs.DirEntry, error)
	Stat(name string) (fs.FileInfo, error)
	Lstat(name string) (fs.FileInfo, error)
	EvalSymlinks(name string) (string, error)
}

// osFileSystem forwards every fileSystem call to the os and path/filepath packages.
type osFileSystem struct{}

// Open opens the named file for reading, see os.Open().
func (osFileSystem) Open(name string) (io.ReadCloser, error) {
	//nolint:gosec,wrapcheck // trusted, plugin-constructed path; thin pass-through, callers add context
	return os.Open(name)
}

// ReadFile reads the whole named file, see os.ReadFile().
func (osFileSystem) ReadFile(name string) ([]byte, error) {
	//nolint:gosec,wrapcheck // trusted, plugin-constructed path; thin pass-through, callers add context
	return os.ReadFile(name)
}

// ReadDir reads the named directory sorted by file name, see os.ReadDir().
func (osFileSystem) ReadDir(name string) ([]fs.DirEntry, error) {
	//nolint:wrapcheck // thin pass-through, callers add their own context
	return os.ReadDir(name)
}

// Stat returns the named file information, following symbolic links, see os.Stat().
func (osFileSystem) Stat(name string) (fs.FileInfo, error) {
	//nolint:wrapcheck // thin pass-through, callers add their own context
	return os.Stat(name)
}

// Lstat returns the named file information without following symbolic links, see os.Lstat().
func (osFileSystem) Lstat(name string) (fs.FileInfo, error) {
	//nolint:wrapcheck // thin pass-through, callers add their own context
	return os.Lstat(name)
}

// EvalSymlinks returns the path name after resolving all symbolic links, see filepath.EvalSymlinks().
func (osFileSystem) EvalSymlinks(name string) (string, error) {
	//nolint:wrapcheck // thin pass-through, callers add their own context
	return filepath.EvalSymlinks(name)
}
