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
	"io/fs"
	"testing"
	"testing/fstest"

	"github.com/google/go-cmp/cmp"
	"golang.org/x/sys/unix"
)

// mockDevTree populates files with a /dev and /sys/dev/block tree covering every kind of entry
// getDevRecords() distinguishes between:
//   - sda, sdb: disks, typed via the DEVTYPE line of sysfs "uevent" (sdb also has an unparsable
//     "device/type", which must be ignored);
//   - sda1: a partition, typed via "uevent" and listed as a partition of sda;
//   - sr0: a rom, typed via sysfs "device/type", and cdrom: a symlink to it that must be skipped;
//   - loop0: a block device without any sysfs attributes, reported with an empty type;
//   - nosys: a device node whose stat information is unavailable;
//   - tty0: a character device, never reported;
//   - disk, dangling: a directory and a broken symlink, never reported.
func mockDevTree(files fstest.MapFS) {
	mockBlockDevice(files, devLocation+testDeviceSda, 8, 0)
	mockFile(files, sysBlkdevLocation+"8:0/device/type", "0\n")
	mockFile(files, sysBlkdevLocation+"8:0/uevent", "MAJOR=8\nMINOR=0\nDEVNAME=sda\nDEVTYPE=disk\n")
	mockFile(files, sysBlkdevLocation+"8:0/device/model", testATAModel+"\n")
	mockFile(files, sysBlkdevLocation+"8:0/size", "100\n")
	mockFile(files, sysBlkdevLocation+"8:0/stat", "1 0 2 0 3 0 4 0 0 5 6\n")
	mockFile(files, sysBlkdevLocation+"8:0/sda1/partition", "1\n")
	mockFile(files, sysBlkdevLocation+"8:0/sda1/size", "20\n")

	mockBlockDevice(files, devLocation+testDeviceSda1, 8, 1)
	mockFile(files, sysBlkdevLocation+"8:1/uevent", "MAJOR=8\nMINOR=1\nDEVTYPE=partition\n")

	mockBlockDevice(files, devLocation+testDeviceSdb, 8, 16)
	mockFile(files, sysBlkdevLocation+"8:16/device/type", "garbage\n")
	mockFile(files, sysBlkdevLocation+"8:16/uevent", "DEVTYPE=disk\n")

	mockBlockDevice(files, devLocation+testDeviceSr0, 11, 0)
	mockFile(files, sysBlkdevLocation+"11:0/device/type", "5\n")
	mockFile(files, sysBlkdevLocation+"11:0/uevent", "DEVTYPE=disk\n")
	mockSymlink(files, devLocation+"cdrom", testDeviceSr0)

	mockBlockDevice(files, devLocation+testDeviceLoop0, 7, 0)

	files[toMapFSPath(devLocation+"nosys")] = newMapFile("", fs.ModeDevice|0o660, nil)

	mockCharDevice(files, devLocation+"tty0", 4, 0)

	mockSymlink(files, devDiskByID+testDevIDFull, "../../sda")
	mockSymlink(files, devLocation+"dangling", "does-not-exist")
}

func TestIsSysfsAvailable(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		setup   func(files fstest.MapFS)
		want    bool
		wantErr error
	}{
		{
			testCaseValid,
			func(files fstest.MapFS) { mockDir(files, sysBlkdevLocation) },
			true,
			nil,
		},
		{
			"-missing",
			func(fstest.MapFS) {},
			false,
			errCannotObtainDevInfo,
		},
		{
			"-notADirectory",
			func(files fstest.MapFS) { mockFile(files, sysBlkdevLocation, "not a directory\n") },
			false,
			errCannotObtainDevInfo,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			fsys, files := newMockFS()
			tt.setup(files)

			got, err := isSysfsAvailable(fsys)
			if !errors.Is(err, tt.wantErr) {
				t.Fatalf("isSysfsAvailable() error = %s, want %s", err, tt.wantErr)
			}

			if got != tt.want {
				t.Fatalf("isSysfsAvailable() = %t, want %t", got, tt.want)
			}
		})
	}
}

func TestGetDevRecords(t *testing.T) {
	t.Parallel()

	noDeviceEntries := func(files fstest.MapFS) {
		mockFile(files, devLocation+"not-a-device", "regular file\n")
	}

	tests := []struct {
		name      string
		setup     func(files fstest.MapFS)
		sysfs     bool
		wantDevs  []*devRecord
		wantRdevs map[string]uint64
		wantErr   error
	}{
		{
			testCaseValid,
			mockDevTree,
			true,
			[]*devRecord{
				{Name: testDeviceLoop0, Type: ""},
				{Name: testDeviceSda, Type: testDevTypeDisk},
				{Name: testDeviceSda1, Type: testDevTypePartition},
				{Name: testDeviceSdb, Type: testDevTypeDisk},
				{Name: testDeviceSr0, Type: devTypeRomString},
			},
			map[string]uint64{
				testDeviceLoop0: unix.Mkdev(7, 0),
				testDeviceSda:   unix.Mkdev(8, 0),
				testDeviceSda1:  unix.Mkdev(8, 1),
				testDeviceSdb:   unix.Mkdev(8, 16),
				testDeviceSr0:   unix.Mkdev(11, 0),
			},
			nil,
		},
		// without sysfs no device is typed and none is skipped as a rom alias, and the device
		// numbers are not looked up at all
		{
			"+noSysfs",
			mockDevTree,
			false,
			[]*devRecord{
				{Name: "cdrom", Type: ""},
				{Name: testDeviceLoop0, Type: ""},
				{Name: "nosys", Type: ""},
				{Name: testDeviceSda, Type: ""},
				{Name: testDeviceSda1, Type: ""},
				{Name: testDeviceSdb, Type: ""},
				{Name: testDeviceSr0, Type: ""},
			},
			map[string]uint64{
				"cdrom":         0,
				testDeviceLoop0: 0,
				"nosys":         0,
				testDeviceSda:   0,
				testDeviceSda1:  0,
				testDeviceSdb:   0,
				testDeviceSr0:   0,
			},
			nil,
		},
		// non-device directory entries are never reported, regardless of sysfs availability
		{"+noDeviceEntriesSysfs", noDeviceEntries, true, []*devRecord{}, map[string]uint64{}, nil},
		{"+noDeviceEntriesNoSysfs", noDeviceEntries, false, []*devRecord{}, map[string]uint64{}, nil},
		{"-cannotReadDirectory", func(fstest.MapFS) {}, false, nil, nil, fs.ErrNotExist},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			fsys, files := newMockFS()
			tt.setup(files)

			devs, rdevs, err := getDevRecords(fsys, tt.sysfs)
			if !errors.Is(err, tt.wantErr) {
				t.Fatalf("getDevRecords(%t) error = %s, want %s", tt.sysfs, err, tt.wantErr)
			}

			diff := cmp.Diff(tt.wantDevs, devs)
			if diff != "" {
				t.Fatalf("getDevRecords(%t) devices mismatch (-want +got):\n%s", tt.sysfs, diff)
			}

			diff = cmp.Diff(tt.wantRdevs, rdevs)
			if diff != "" {
				t.Fatalf("getDevRecords(%t) rdevs mismatch (-want +got):\n%s", tt.sysfs, diff)
			}
		})
	}
}

func TestGetDiscovery(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		setup   func(files fstest.MapFS)
		want    string
		wantErr error
	}{
		{
			testCaseValid,
			mockDevTree,
			`[{"{#DEVNAME}":"loop0","{#DEVTYPE}":""},` +
				`{"{#DEVNAME}":"sda","{#DEVTYPE}":"disk"},` +
				`{"{#DEVNAME}":"sda1","{#DEVTYPE}":"partition"},` +
				`{"{#DEVNAME}":"sdb","{#DEVTYPE}":"disk"},` +
				`{"{#DEVNAME}":"sr0","{#DEVTYPE}":"rom"}]`,
			nil,
		},
		{
			"+emptyDeviceList",
			func(files fstest.MapFS) {
				mockDir(files, sysBlkdevLocation)
				mockDir(files, devLocation)
			},
			"[]",
			nil,
		},
		{"-sysfsNotAvailable", func(fstest.MapFS) {}, "", errCannotObtainDevInfo},
		{
			"-cannotReadDevDirectory",
			func(files fstest.MapFS) { mockDir(files, sysBlkdevLocation) },
			"",
			fs.ErrNotExist,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			fsys, files := newMockFS()
			tt.setup(files)

			got, err := getDiscovery(fsys)
			if !errors.Is(err, tt.wantErr) {
				t.Fatalf("getDiscovery() error = %s, want %s", err, tt.wantErr)
			}

			if got != tt.want {
				t.Fatalf("getDiscovery() = %s, want %s", got, tt.want)
			}
		})
	}
}
