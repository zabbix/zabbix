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
	"path/filepath"
	"testing"

	"golang.org/x/sys/unix"
)

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestIsSysfsAvailable(t *testing.T) {
	t.Run("+Available", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/")

		ok, err := isSysfsAvailable()
		if err != nil || !ok {
			t.Fatalf("isSysfsAvailable() = (%v, %v), want (true, nil)", ok, err)
		}
	})

	t.Run("-Missing", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/does-not-exist/")

		ok, err := isSysfsAvailable()
		if ok || !errors.Is(err, errCannotObtainDevInfo) {
			t.Fatalf("isSysfsAvailable() = (%v, %v), want (false, %v)", ok, err, errCannotObtainDevInfo)
		}
	})

	t.Run("-NotADirectory", func(t *testing.T) {
		dir := t.TempDir()
		path := filepath.Join(dir, "block")
		writeFile(t, path, "not a directory\n")
		withPath(t, &sysBlkdevLocation, path)

		ok, err := isSysfsAvailable()
		if ok || !errors.Is(err, errCannotObtainDevInfo) {
			t.Fatalf("isSysfsAvailable() = (%v, %v), want (false, %v)", ok, err, errCannotObtainDevInfo)
		}
	})
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestResolveSysfsDevType(t *testing.T) {
	rdev := unix.Mkdev(8, 0) // matching the "8:0" sysfs directory written by setup() below

	setup := func(t *testing.T, deviceType, uevent string) {
		t.Helper()

		dir := t.TempDir()
		withPath(t, &sysBlkdevLocation, dir+"/")

		if deviceType != "" {
			writeFile(t, filepath.Join(dir, "8:0", "device", "type"), deviceType)
		}

		if uevent != "" {
			writeFile(t, filepath.Join(dir, "8:0", "uevent"), uevent)
		}
	}

	t.Run("+RomDeviceType", func(t *testing.T) {
		setup(t, "5\n", "DEVTYPE=disk\n")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != devTypeRomString || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (%q, false)", devType, bypass, devTypeRomString)
		}
	})

	t.Run("+RomDeviceTypeSymlinkIsBypassed", func(t *testing.T) {
		setup(t, "5\n", "")

		devType, bypass := resolveSysfsDevType(rdev, true)
		if devType != "" || !bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"\", true)", devType, bypass)
		}
	})

	// device/type only ever identifies the ROM type; any other value is ignored and the type
	// still comes from uevent
	t.Run("+NonRomDeviceTypeFallsBackToUevent", func(t *testing.T) {
		setup(t, "0\n", "DEVTYPE=disk\n")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != "disk" || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"disk\", false)", devType, bypass)
		}
	})

	t.Run("+MalformedDeviceTypeFallsBackToUevent", func(t *testing.T) {
		setup(t, "not-a-number\n", "DEVTYPE=disk\n")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != "disk" || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"disk\", false)", devType, bypass)
		}
	})

	t.Run("+UeventWithoutDeviceType", func(t *testing.T) {
		setup(t, "", "DEVTYPE=partition\n")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != "partition" || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"partition\", false)", devType, bypass)
		}
	})

	t.Run("-UeventWithoutDevtypeLine", func(t *testing.T) {
		setup(t, "", "MAJOR=8\nMINOR=0\n")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != "" || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"\", false)", devType, bypass)
		}
	})

	t.Run("-NeitherFilePresent", func(t *testing.T) {
		setup(t, "", "")

		devType, bypass := resolveSysfsDevType(rdev, false)
		if devType != "" || bypass {
			t.Fatalf("resolveSysfsDevType() = (%q, %v), want (\"\", false)", devType, bypass)
		}
	})
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestGetDevRecords(t *testing.T) {
	t.Run("-CannotReadDirectory", func(t *testing.T) {
		withPath(t, &devLocation, t.TempDir()+"/does-not-exist/")

		devs, rdevs, err := getDevRecords(false)
		if err == nil || devs != nil || rdevs != nil {
			t.Fatalf("getDevRecords() = (%v, %v, %v), want an error and nil results", devs, rdevs, err)
		}
	})

	// Non-device directory entries (regular files, "." and "..") are never reported, regardless
	// of whether sysfs is available. getDevRecords() itself only gates entries on being a device
	// node, which cannot be created without the CAP_MKNOD privilege and is covered manually/in
	// integration testing; the sysfs type-resolution logic it delegates to is covered directly
	// by TestResolveSysfsDevType, which needs no real device node.
	t.Run("+NoDeviceEntries", func(t *testing.T) {
		dir := t.TempDir()
		withPath(t, &devLocation, dir+"/")
		writeFile(t, filepath.Join(dir, "not-a-device"), "regular file\n")

		for _, sysfs := range []bool{false, true} {
			devs, rdevs, err := getDevRecords(sysfs)
			if err != nil {
				t.Fatalf("getDevRecords(%v) error = %v", sysfs, err)
			}

			if len(devs) != 0 || len(rdevs) != 0 {
				t.Fatalf("getDevRecords(%v) = (%v, %v), want both empty", sysfs, devs, rdevs)
			}
		}
	})
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestGetDiscovery(t *testing.T) {
	t.Run("-SysfsNotAvailable", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/does-not-exist/")

		_, err := getDiscovery()
		if !errors.Is(err, errCannotObtainDevInfo) {
			t.Fatalf("getDiscovery() error = %v, want %v", err, errCannotObtainDevInfo)
		}
	})

	t.Run("+EmptyDeviceList", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/")
		withPath(t, &devLocation, t.TempDir()+"/")

		out, err := getDiscovery()
		if err != nil {
			t.Fatalf("getDiscovery() error = %v", err)
		}

		if out != "[]" {
			t.Fatalf("getDiscovery() = %q, want \"[]\"", out)
		}
	})
}
