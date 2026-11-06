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
	"encoding/json"
	"errors"
	"fmt"
	"io/fs"
	"path/filepath"
	"regexp"
	"regexp/syntax"
	"strconv"
	"strings"
	"testing"
	"testing/fstest"

	"github.com/google/go-cmp/cmp"
	"golang.org/x/sys/unix"
	"golang.zabbix.com/sdk/zbxerr"
)

const (
	// testATAModel is a representative "device/model" sysfs value reused across several test cases.
	testATAModel = "ATA Model X"

	// testDevIDWWN is a by-id name sorting after testDevIDFull, for devices with several ids.
	testDevIDWWN = "wwn-0x5000000000000001"

	// testCaseValid is the name of the first, positive case of every table-driven test.
	testCaseValid = "+valid"

	testModeDisks       = "disks"
	testModeDiskStats   = "disk_stats"
	testModeDevices     = "devices"
	testModeDeviceStats = "device_stats"
	testInvalidMode     = "bogus"
	testRegexSD         = "^sd"

	testDevTypeDisk      = "disk"
	testDevTypePartition = "partition"

	// testDevIDShort and testDevIDFull are representative /dev/disk/by-id/ symlink names, reused
	// across the devIDGet()/findDeviceByModel() fixtures.
	testDevIDShort = "ata-a"
	testDevIDFull  = "ata-ATA_Model_X_SN1"

	testDeviceSda   = "sda"
	testDeviceSda1  = "sda1"
	testDeviceSdb   = "sdb"
	testDeviceSr0   = "sr0"
	testDeviceLoop0 = "loop0"
)

func TestVfsDevGetParseModeParam(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		mode    string
		want    vfsDevGetMode
		wantErr bool
	}{
		{testCaseValid, testModeDisks, modeDisks, false},
		{"+empty", "", modeDisks, false},
		{"+diskStats", testModeDiskStats, modeDiskStats, false},
		{"+devices", testModeDevices, modeDevices, false},
		{"+deviceStats", testModeDeviceStats, modeDeviceStats, false},
		{"-unknown", testInvalidMode, modeNone, true},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got, err := vfsDevGetParseModeParam(tt.mode)
			if (err != nil) != tt.wantErr {
				t.Fatalf("vfsDevGetParseModeParam() error = %s, wantErr %t", err, tt.wantErr)
			}

			if tt.wantErr && !errors.Is(err, errInvalidFirstParam) {
				t.Fatalf("vfsDevGetParseModeParam() error = %s, want %s", err, errInvalidFirstParam)
			}

			if got != tt.want {
				t.Fatalf("vfsDevGetParseModeParam() = %d, want %d", got, tt.want)
			}
		})
	}
}

func TestVfsDevGetPrepareRegexParam(t *testing.T) {
	t.Parallel()

	t.Run(testCaseValid, func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("^sd[a-z]$")
		if err != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = %s", err)
		}

		if rgx == nil || !rgx.MatchString(testDeviceSda) || rgx.MatchString(testDeviceSda1) {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %s, did not compile the expected pattern", rgx)
		}
	})

	t.Run("+empty", func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("")
		if err != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = %s", err)
		}

		if rgx != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %s, want nil", rgx)
		}
	})

	t.Run("-invalid", func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("(")
		if err == nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = nil, want error")
		}

		if rgx != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %s, want nil", rgx)
		}
	})
}

func TestVfsDevGetParamsValidate(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name          string
		params        []string
		wantMode      vfsDevGetMode
		wantRgx       bool
		wantErr       error
		wantSyntaxErr bool
	}{
		{testCaseValid, []string{testModeDisks, testRegexSD}, modeDisks, true, nil, false},
		{"+noParams", nil, modeDisks, false, nil, false},
		{"+modeOnly", []string{testModeDevices}, modeDevices, false, nil, false},
		{"+defaultModeAndRegex", []string{"", testRegexSD}, modeDisks, true, nil, false},
		{"-invalidMode", []string{testInvalidMode}, modeNone, false, errInvalidFirstParam, false},
		{"-invalidRegex", []string{testModeDisks, "("}, modeNone, false, nil, true},
		{
			"-tooManyParams",
			[]string{testModeDisks, testRegexSD, "extra"},
			modeNone, false, zbxerr.ErrorTooManyParameters, false,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			mode, rgx, err := vfsDevGetParamsValidate(tt.params)

			var syntaxErr *syntax.Error

			if errors.As(err, &syntaxErr) != tt.wantSyntaxErr {
				t.Fatalf("vfsDevGetParamsValidate() error = %s, wantSyntaxErr %t", err, tt.wantSyntaxErr)
			}

			if !tt.wantSyntaxErr && !errors.Is(err, tt.wantErr) {
				t.Fatalf("vfsDevGetParamsValidate() error = %s, want %s", err, tt.wantErr)
			}

			if mode != tt.wantMode {
				t.Fatalf("vfsDevGetParamsValidate() mode = %d, want %d", mode, tt.wantMode)
			}

			if (rgx != nil) != tt.wantRgx {
				t.Fatalf("vfsDevGetParamsValidate() rgx = %s, wantRgx %t", rgx, tt.wantRgx)
			}
		})
	}
}

func TestIsDisk(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		devType string
		want    bool
	}{
		{testCaseValid, testDevTypeDisk, true},
		{"+rom", devTypeRomString, true},
		{"-partition", testDevTypePartition, false},
		{"-empty", "", false},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := isDisk(tt.devType)
			if got != tt.want {
				t.Fatalf("isDisk(%q) = %t, want %t", tt.devType, got, tt.want)
			}
		})
	}
}

func TestIsPartition(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		devType string
		want    bool
	}{
		{testCaseValid, testDevTypePartition, true},
		{"-disk", testDevTypeDisk, false},
		{"-rom", devTypeRomString, false},
		{"-empty", "", false},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := isPartition(tt.devType)
			if got != tt.want {
				t.Fatalf("isPartition(%q) = %t, want %t", tt.devType, got, tt.want)
			}
		})
	}
}

func TestDeviceCompare(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name string
		a, b vfsDevice
		want int
	}{
		{
			testCaseValid,
			vfsDevice{major: 8, minor: 0, devid: "", name: ""},
			vfsDevice{major: 11, minor: 0, devid: "", name: ""},
			-1,
		},
		{
			"+majorGreater",
			vfsDevice{major: 11, minor: 0, devid: "", name: ""},
			vfsDevice{major: 8, minor: 0, devid: "", name: ""},
			1,
		},
		{
			"+minorLess",
			vfsDevice{major: 8, minor: 0, devid: "", name: ""},
			vfsDevice{major: 8, minor: 1, devid: "", name: ""},
			-1,
		},
		{
			"+minorGreater",
			vfsDevice{major: 8, minor: 1, devid: "", name: ""},
			vfsDevice{major: 8, minor: 0, devid: "", name: ""},
			1,
		},
		{
			"+devidLess",
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort, name: ""},
			vfsDevice{major: 8, minor: 0, devid: "wwn-b", name: ""},
			-1,
		},
		{
			"+equal",
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort, name: ""},
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort, name: ""},
			0,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := deviceCompare(tt.a, tt.b)

			switch {
			case tt.want < 0 && got >= 0:
				t.Fatalf("deviceCompare() = %d, want negative", got)
			case tt.want > 0 && got <= 0:
				t.Fatalf("deviceCompare() = %d, want positive", got)
			case tt.want == 0 && got != 0:
				t.Fatalf("deviceCompare() = %d, want 0", got)
			}
		})
	}
}

func TestFindDeviceRange(t *testing.T) {
	t.Parallel()

	devices := []vfsDevice{
		{major: 8, minor: 0, devid: testDevIDShort, name: ""},
		{major: 8, minor: 0, devid: "wwn-a", name: ""},
		{major: 8, minor: 1, devid: "ata-b", name: ""},
		{major: 11, minor: 0, devid: "ata-c", name: ""},
	}

	tests := []struct {
		name    string
		devices []vfsDevice
		rdev    uint64
		wantL   int
		wantR   int
	}{
		{testCaseValid, devices, unix.Mkdev(8, 1), 2, 2},
		{"+multipleMatch", devices, unix.Mkdev(8, 0), 0, 1},
		{"+lastElement", devices, unix.Mkdev(11, 0), 3, 3},
		{"-noDevices", nil, unix.Mkdev(8, 0), -1, -1},
		{"-noMatch", devices, unix.Mkdev(9, 9), -1, -1},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			l, r := findDeviceRange(tt.devices, tt.rdev)
			if l != tt.wantL || r != tt.wantR {
				t.Fatalf("findDeviceRange() = (%d, %d), want (%d, %d)", l, r, tt.wantL, tt.wantR)
			}
		})
	}
}

func TestIsAlnum(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name string
		c    byte
		want bool
	}{
		{testCaseValid, 'a', true},
		{"+upperCase", 'Z', true},
		{"+digit", '5', true},
		{"-space", ' ', false},
		{"-dot", '.', false},
		{"-underscore", '_', false},
		{"-dash", '-', false},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := isAlnum(tt.c)
			if got != tt.want {
				t.Fatalf("isAlnum(%q) = %t, want %t", tt.c, got, tt.want)
			}
		})
	}
}

func TestNormalizeModel(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name  string
		model string
		want  string
	}{
		{testCaseValid, testATAModel, "ATA_Model_X"},
		{"+empty", "", ""},
		{"+alnumOnly", "ATAModelX", "ATAModelX"},
		{"+dotsKept", "WDC WD10 v1.0", "WDC_WD10_v1.0"},
		{"+stopsAtInvalidChar", "Model-X 1000", "Model"},
		{"+stopsAtInvalidCharImmediately", "-Model", ""},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := normalizeModel(tt.model)
			if got != tt.want {
				t.Fatalf("normalizeModel(%q) = %q, want %q", tt.model, got, tt.want)
			}
		})
	}
}

func TestFindDeviceByModel(t *testing.T) {
	t.Parallel()

	devices := []vfsDevice{
		{major: 0, minor: 0, devid: testDevIDFull, name: ""},
		{major: 0, minor: 0, devid: testDevIDWWN, name: ""},
	}

	t.Run(testCaseValid, func(t *testing.T) {
		t.Parallel()

		idx := findDeviceByModel(devices, 0, 1, testATAModel)
		if idx != 0 {
			t.Fatalf("findDeviceByModel() = %d, want 0", idx)
		}
	})

	t.Run("-notFound", func(t *testing.T) {
		t.Parallel()

		idx := findDeviceByModel(devices, 0, 1, "Some Other Model")
		if idx != -1 {
			t.Fatalf("findDeviceByModel() = %d, want -1", idx)
		}
	})
}

func TestDevIDGet(t *testing.T) {
	t.Parallel()

	multi := []vfsDevice{
		{major: 8, minor: 0, devid: testDevIDFull, name: ""},
		{major: 8, minor: 0, devid: testDevIDWWN, name: ""},
	}
	single := []vfsDevice{
		{major: 8, minor: 0, devid: testDevIDFull, name: ""},
	}

	tests := []struct {
		name    string
		devices []vfsDevice
		rdev    uint64
		model   string
		want    string
	}{
		{testCaseValid, single, unix.Mkdev(8, 0), testATAModel, testDevIDFull},
		{"+modelMatchDisambiguates", multi, unix.Mkdev(8, 0), testATAModel, testDevIDFull},
		{"+emptyModelUsesFirst", multi, unix.Mkdev(8, 0), "", testDevIDFull},
		{"+noDevices", nil, unix.Mkdev(8, 0), testATAModel, ""},
		{"+noMatchingDevice", single, unix.Mkdev(9, 9), testATAModel, ""},
		{"+modelMismatchUsesFirst", multi, unix.Mkdev(8, 0), "Unrelated Model", testDevIDFull},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			got := devIDGet(tt.devices, tt.rdev, tt.model)
			if got != tt.want {
				t.Fatalf("devIDGet() = %q, want %q", got, tt.want)
			}
		})
	}
}

func TestDevPathGet(t *testing.T) {
	t.Parallel()

	got := devPathGet(testDeviceSda)
	if got != "/dev/sda" {
		t.Fatalf("devPathGet() = %q, want %q", got, "/dev/sda")
	}
}

func TestSysfsStrGet(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockFile(files, sysfsPath("8:0", "device", "model"), "  "+testATAModel+"  \n")
	mockFile(files, sysfsPath("8:0", "device", "wwid"), "   \n")

	rdev := unix.Mkdev(8, 0)

	got := sysfsStrGet(fsys, rdev, filepath.Join("device", "model"))
	if got != testATAModel {
		t.Fatalf("sysfsStrGet() = %q, want %q", got, testATAModel)
	}

	got = sysfsStrGet(fsys, rdev, filepath.Join("device", "serial"))
	if got != "" {
		t.Fatalf("sysfsStrGet() for a missing file = %q, want empty string", got)
	}

	// a file that exists but contains only whitespace is indistinguishable from a missing one:
	// both trim down to an empty string, which the caller then omits from the JSON output
	got = sysfsStrGet(fsys, rdev, filepath.Join("device", "wwid"))
	if got != "" {
		t.Fatalf("sysfsStrGet() for a whitespace-only file = %q, want empty string", got)
	}
}

func TestSysfsUintGet(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockFile(files, sysfsPath("8:0", "size"), "204800\n")
	mockFile(files, sysfsPath("8:0", "bogus"), "not a number\n")

	rdev := unix.Mkdev(8, 0)

	got := sysfsUintGet(fsys, rdev, "size")
	if !uint64PtrEqual(got, uint64Ptr(204800)) {
		t.Fatalf("sysfsUintGet() = %s, want 204800", uint64PtrString(got))
	}

	got = sysfsUintGet(fsys, rdev, "bogus")
	if got != nil {
		t.Fatalf("sysfsUintGet() for non-numeric content = %s, want nil", uint64PtrString(got))
	}

	got = sysfsUintGet(fsys, rdev, "missing")
	if got != nil {
		t.Fatalf("sysfsUintGet() for a missing file = %s, want nil", uint64PtrString(got))
	}
}

func TestSysfsDevAttributeGetters(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockFile(files, sysfsPath("8:0", "device", "model"), testATAModel+"\n")
	mockFile(files, sysfsPath("8:0", "device", "serial"), "SN12345\n")
	mockFile(files, sysfsPath("8:0", "device", "wwid"), "0x5000000000000001\n")
	mockFile(files, sysfsPath("8:0", "size"), "204800\n")
	mockFile(files, sysfsPath("8:0", "queue", "logical_block_size"), "512\n")
	mockFile(files, sysfsPath("8:0", "queue", "physical_block_size"), "4096\n")

	rdev := unix.Mkdev(8, 0)

	model := devModelGet(fsys, rdev)
	if model != testATAModel {
		t.Fatalf("devModelGet() = %q, want %q", model, testATAModel)
	}

	serial := devSerialGet(fsys, rdev)
	if serial != "SN12345" {
		t.Fatalf("devSerialGet() = %q, want %q", serial, "SN12345")
	}

	wwn := devWWNGet(fsys, rdev)
	if wwn != "0x5000000000000001" {
		t.Fatalf("devWWNGet() = %q, want %q", wwn, "0x5000000000000001")
	}

	size := sysfsSizeGet(fsys, rdev)
	if !uint64PtrEqual(size, uint64Ptr(204800*sectorSize)) {
		t.Fatalf("sysfsSizeGet() = %s, want %d", uint64PtrString(size), 204800*sectorSize)
	}

	logical := sysfsLogicalBlksizeGet(fsys, rdev)
	if !uint64PtrEqual(logical, uint64Ptr(512)) {
		t.Fatalf("sysfsLogicalBlksizeGet() = %s, want 512", uint64PtrString(logical))
	}

	physical := sysfsPhysicalBlksizeGet(fsys, rdev)
	if !uint64PtrEqual(physical, uint64Ptr(4096)) {
		t.Fatalf("sysfsPhysicalBlksizeGet() = %s, want 4096", uint64PtrString(physical))
	}
}

func TestSysfsDevStatsGet(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockFile(files, sysfsPath("8:0", "stat"),
		"100 200 300 400 500 600 700 800 900 1000 1100 0 0 0\n")
	mockFile(files, sysfsPath("8:1", "stat"), "10 20 30 40\n")
	// bytes_read (index 2) is corrupted; every other field must still parse independently
	mockFile(files, sysfsPath("8:2", "stat"), "100 200 garbage 400 500 600 700 800 900 1000 1100\n")

	full := sysfsDevStatsGet(fsys, unix.Mkdev(8, 0))

	want := &vfsStats{
		ReadsCompleted:  uint64Ptr(100),
		BytesRead:       uint64Ptr(300 * sectorSize),
		WritesCompleted: uint64Ptr(500),
		BytesWritten:    uint64Ptr(700 * sectorSize),
		IOTimeMs:        uint64Ptr(1100),
	}

	diff := cmp.Diff(want, full, cmp.Comparer(uint64PtrEqual))
	if diff != "" {
		t.Fatalf("sysfsDevStatsGet() mismatch (-want +got):\n%s", diff)
	}

	partial := sysfsDevStatsGet(fsys, unix.Mkdev(8, 1))

	wantPartial := &vfsStats{
		ReadsCompleted:  uint64Ptr(10),
		BytesRead:       uint64Ptr(30 * sectorSize),
		WritesCompleted: nil,
		BytesWritten:    nil,
		IOTimeMs:        nil,
	}

	diff = cmp.Diff(wantPartial, partial, cmp.Comparer(uint64PtrEqual))
	if diff != "" {
		t.Fatalf("sysfsDevStatsGet() partial line mismatch (-want +got):\n%s", diff)
	}

	corrupted := sysfsDevStatsGet(fsys, unix.Mkdev(8, 2))

	wantCorrupted := &vfsStats{
		ReadsCompleted:  uint64Ptr(100),
		BytesRead:       nil,
		WritesCompleted: uint64Ptr(500),
		BytesWritten:    uint64Ptr(700 * sectorSize),
		IOTimeMs:        uint64Ptr(1100),
	}

	diff = cmp.Diff(wantCorrupted, corrupted, cmp.Comparer(uint64PtrEqual))
	if diff != "" {
		t.Fatalf("sysfsDevStatsGet() corrupted-token mismatch (-want +got):\n%s", diff)
	}

	missing := sysfsDevStatsGet(fsys, unix.Mkdev(9, 9))
	if missing != nil {
		t.Fatalf("sysfsDevStatsGet() for a missing file = %+v, want nil", missing)
	}
}

func TestSysfsDiskPartitionsGet(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()

	mockFile(files, sysfsPath("8:0", testDeviceSda1, "partition"), "1\n")
	mockFile(files, sysfsPath("8:0", testDeviceSda1, "size"), "204800\n")
	mockFile(files, sysfsPath("8:0", "sda2", "partition"), "1\n")
	mockFile(files, sysfsPath("8:0", "sda2", "size"), "102400\n")
	// "queue" is a sibling directory without a "partition" marker file and must be ignored
	mockFile(files, sysfsPath("8:0", "queue", "size"), "999\n")
	// partitions whose size is missing or unparsable are skipped rather than reported as 0
	mockFile(files, sysfsPath("8:0", "sda3", "partition"), "3\n")
	mockFile(files, sysfsPath("8:0", "sda4", "partition"), "4\n")
	mockFile(files, sysfsPath("8:0", "sda4", "size"), "garbage\n")

	got := sysfsDiskPartitionsGet(fsys, unix.Mkdev(8, 0))
	want := vfsPartitions{testDeviceSda1: 204800 * sectorSize, "sda2": 102400 * sectorSize}

	diff := cmp.Diff(want, got)
	if diff != "" {
		t.Fatalf("sysfsDiskPartitionsGet() mismatch (-want +got):\n%s", diff)
	}

	got = sysfsDiskPartitionsGet(fsys, unix.Mkdev(9, 9))
	if len(got) != 0 {
		t.Fatalf("sysfsDiskPartitionsGet() for a missing directory = %d entries, want empty", len(got))
	}
}

// TestDevidsInit drives devidsInit() over an in-memory /dev/disk/by-id tree: block device nodes
// are mocked with the same Mode()/Sys() an os.Stat() of a real one reports, so no CAP_MKNOD
// privilege is needed to exercise the path that resolves a by-id link to an actual block device.
func TestDevidsInit(t *testing.T) {
	t.Parallel()

	t.Run(testCaseValid, func(t *testing.T) {
		t.Parallel()

		fsys, files := newMockFS()

		mockBlockDevice(files, "/dev/sda", 8, 0)
		mockBlockDevice(files, devLocation+testDeviceSdb, 8, 16)
		mockSymlink(files, devDiskByID+testDevIDWWN, "../../sda")
		mockSymlink(files, devDiskByID+testDevIDFull, "../../sda")
		mockSymlink(files, devDiskByID+"ata-B", "../../"+testDeviceSdb)
		mockSymlink(files, devDiskByID+"broken", "../../sdz")

		// sorted by major, minor and then devid, as findDeviceRange() relies on
		want := []vfsDevice{
			{major: 8, minor: 0, devid: testDevIDFull, name: testDeviceSda},
			{major: 8, minor: 0, devid: testDevIDWWN, name: testDeviceSda},
			{major: 8, minor: 16, devid: "ata-B", name: testDeviceSdb},
		}

		var vfsDeviceType vfsDevice

		got := devidsInit(fsys)

		diff := cmp.Diff(want, got, cmp.AllowUnexported(vfsDeviceType))
		if diff != "" {
			t.Fatalf("devidsInit() mismatch (-want +got):\n%s", diff)
		}
	})

	t.Run("-missingDirectory", func(t *testing.T) {
		t.Parallel()

		fsys, _ := newMockFS()

		got := devidsInit(fsys)
		if got != nil {
			t.Fatalf("devidsInit() = %d entries, want nil", len(got))
		}
	})

	t.Run("-symlinkToRegularFile", func(t *testing.T) {
		t.Parallel()

		fsys, files := newMockFS()

		mockFile(files, "/dev/not-a-device", "regular file, not a block device\n")
		mockSymlink(files, devDiskByID+"ata-fake", "../../not-a-device")

		got := devidsInit(fsys)
		if len(got) != 0 {
			t.Fatalf("devidsInit() = %d entries, want empty", len(got))
		}
	})

	t.Run("-symlinkToCharDevice", func(t *testing.T) {
		t.Parallel()

		fsys, files := newMockFS()

		mockCharDevice(files, "/dev/tty0", 4, 0)
		mockSymlink(files, devDiskByID+"ata-fake", "../../tty0")

		got := devidsInit(fsys)
		if len(got) != 0 {
			t.Fatalf("devidsInit() = %d entries, want empty", len(got))
		}
	})

	t.Run("-brokenSymlink", func(t *testing.T) {
		t.Parallel()

		fsys, files := newMockFS()

		mockSymlink(files, devDiskByID+"ata-fake", "does-not-exist")

		got := devidsInit(fsys)
		if len(got) != 0 {
			t.Fatalf("devidsInit() = %d entries, want empty", len(got))
		}
	})
}

func uint64Ptr(v uint64) *uint64 { return &v }

func uint64PtrString(v *uint64) string {
	if v == nil {
		return "nil"
	}

	return strconv.FormatUint(*v, 10)
}

func uint64PtrEqual(a, b *uint64) bool {
	if a == nil || b == nil {
		return a == b
	}

	return *a == *b
}

// setupDisksDevicesFixture returns an in-memory sysfs-like tree (no by-id devices available), its
// backing map and a matching synthetic devs/rdevs pair, as would be produced by getDevRecords()
// for a disk (sda), one of its partitions (sda1) and a rom device (sr0).
func setupDisksDevicesFixture() (mockFileSystem, fstest.MapFS, []*devRecord, map[string]uint64) {
	fsys, files := newMockFS()
	mockDir(files, devDiskByID)

	mockFile(files, sysfsPath("8:0", "device", "model"), testATAModel+"\n")
	mockFile(files, sysfsPath("8:0", "device", "serial"), "SN12345\n")
	mockFile(files, sysfsPath("8:0", "size"), "100\n")
	mockFile(files, sysfsPath("8:1", "size"), "50\n")

	devs := []*devRecord{
		{Name: testDeviceSda, Type: testDevTypeDisk},
		{Name: testDeviceSda1, Type: testDevTypePartition},
		{Name: testDeviceSr0, Type: devTypeRomString},
	}
	rdevs := map[string]uint64{
		testDeviceSda:  unix.Mkdev(8, 0),
		testDeviceSda1: unix.Mkdev(8, 1),
		testDeviceSr0:  unix.Mkdev(11, 0),
	}

	return fsys, files, devs, rdevs
}

func TestVfsDevGetDisksExcludesPartitions(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDisks(fsys, devs, rdevs, nil)
	if len(out.Cfg) != 2 {
		t.Fatalf("vfsDevGetDisks() returned %d entries, want 2: %+v", len(out.Cfg), out.Cfg)
	}

	for _, cfg := range out.Cfg {
		if cfg.Name == testDeviceSda1 {
			t.Fatalf("vfsDevGetDisks() unexpectedly included a partition: %+v", cfg)
		}
	}
}

func TestVfsDevGetDisksAppliesDevnamesRegex(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDisks(fsys, devs, rdevs, regexp.MustCompile("^sr"))
	if len(out.Cfg) != 1 || out.Cfg[0].Name != testDeviceSr0 {
		t.Fatalf("vfsDevGetDisks() with regex = %+v, want only \"sr0\"", out.Cfg)
	}
}

func TestVfsDevGetDisksReadsSysfsAttributes(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDisks(fsys, devs, rdevs, regexp.MustCompile("^sda$"))
	if len(out.Cfg) != 1 {
		t.Fatalf("vfsDevGetDisks() = %+v, want exactly one entry", out.Cfg)
	}

	cfg := out.Cfg[0]
	if cfg.Model != testATAModel || cfg.Serial != "SN12345" || cfg.Path != "/dev/sda" {
		t.Fatalf("vfsDevGetDisks() = %+v, unexpected field values", cfg)
	}

	if cfg.SizeBytes == nil || *cfg.SizeBytes != 100*sectorSize {
		t.Fatalf("vfsDevGetDisks() SizeBytes = %s, want %d", uint64PtrString(cfg.SizeBytes), 100*sectorSize)
	}
}

// the "device/model" sysfs file is attacker-influenceable content (e.g. a spoofed/malicious USB
// device), so vfsDevGetDisks()'s output must remain valid, correctly-escaped JSON no matter what
// bytes it contains - this exercises encoding/json's escaping directly on that path, since
// production code marshals exactly this struct the same way in vfsDevGet().
func TestVfsDevGetDisksModelJSONEncoding(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name      string
		model     string
		wantModel string // the JSON-encoded form of the "model" field's value, quotes included
	}{
		{
			testCaseValid,
			"Weird\"Model\\With\tTab\nAnd\rReturn",
			`"Weird\"Model\\With\tTab\nAnd\rReturn"`,
		},
		// encoding/json HTML-escapes '<', '>' and '&' by default; this documents that behavior
		// rather than assuming it, since a C agent's zbx_json library does not do the same
		{"+hTMLUnsafeCharacters", `<script>&nbsp;'quoted'`, "\"\\u003cscript\\u003e\\u0026nbsp;'quoted'\""},
		{"+emojiAndAccentedUnicode", "Emoji Model 🚀 Ünïcödé", `"Emoji Model 🚀 Ünïcödé"`},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			fsys, files := newMockFS()
			mockDir(files, devDiskByID)

			mockFile(files, sysfsPath("8:0", "device", "model"), tt.model+"\n")

			devs := []*devRecord{{Name: testDeviceSda, Type: testDevTypeDisk}}
			rdevs := map[string]uint64{testDeviceSda: unix.Mkdev(8, 0)}

			out := vfsDevGetDisks(fsys, devs, rdevs, nil)

			b, err := json.Marshal(out)
			if err != nil {
				t.Fatalf("json.Marshal() error = %s", err)
			}

			wantFragment := `"model":` + tt.wantModel
			if !strings.Contains(string(b), wantFragment) {
				t.Fatalf("vfsDevGetDisks() JSON = %s, want it to contain %s", b, wantFragment)
			}
		})
	}
}

// device/model is read via a fixed-size buffer in the C agent (MAX_STRING_LEN, 2048 bytes) but
// has no such limit in the Go plugin; this locks in that a model longer than that buffer is
// still reported in full rather than silently truncated to match the C agent's behavior.
func TestVfsDevGetDisksLargeModel(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()
	mockDir(files, devDiskByID)

	longModel := strings.Repeat("A", 4000)
	mockFile(files, sysfsPath("8:0", "device", "model"), longModel+"\n")

	devs := []*devRecord{{Name: testDeviceSda, Type: testDevTypeDisk}}
	rdevs := map[string]uint64{testDeviceSda: unix.Mkdev(8, 0)}

	out := vfsDevGetDisks(fsys, devs, rdevs, nil)
	if len(out.Cfg) != 1 {
		t.Fatalf("vfsDevGetDisks() returned %d entries, want 1", len(out.Cfg))
	}

	if out.Cfg[0].Model != longModel {
		t.Fatalf("vfsDevGetDisks() Model length = %d, want %d preserved in full", len(out.Cfg[0].Model), len(longModel))
	}
}

// a host can legitimately have dozens of block devices (disks, partitions, multipath aliases);
// this is a coarse sanity check that aggregating many of them doesn't lose or duplicate entries.
func TestVfsDevGetDisksManyDevices(t *testing.T) {
	t.Parallel()

	fsys, files := newMockFS()
	mockDir(files, devDiskByID)

	const deviceCount = 200

	devs := make([]*devRecord, 0, deviceCount)
	rdevs := make(map[string]uint64, deviceCount)

	for i := range deviceCount {
		name := fmt.Sprintf("sd%d", i)
		devs = append(devs, &devRecord{Name: name, Type: testDevTypeDisk})
		rdevs[name] = unix.Mkdev(8, uint32(i))
	}

	out := vfsDevGetDisks(fsys, devs, rdevs, nil)
	if len(out.Cfg) != deviceCount {
		t.Fatalf("vfsDevGetDisks() returned %d entries, want %d", len(out.Cfg), deviceCount)
	}

	seen := make(map[string]bool, deviceCount)
	for _, cfg := range out.Cfg {
		if seen[cfg.Name] {
			t.Fatalf("vfsDevGetDisks() duplicated entry %q", cfg.Name)
		}

		seen[cfg.Name] = true
	}
}

// disk_stats mode uses the same isDisk() gate as disks mode, so a partition must be excluded here too.
func TestVfsDevGetDiskStatsExcludesPartitions(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDiskStats(fsys, devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 2 || len(out.Val) != 2 || !names[testDeviceSda] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDiskStats() = %+v, want only %q and %q", out.Cfg, testDeviceSda, testDeviceSr0)
	}
}

func TestVfsDevGetDiskStatsAppliesDevnamesRegexAndReadsAttributes(t *testing.T) {
	t.Parallel()

	fsys, files, devs, rdevs := setupDisksDevicesFixture()

	mockFile(files, sysfsPath("8:0", "stat"), "100 200 300 400 500 600 700 800 900 1000 1100 0 0 0\n")

	out := vfsDevGetDiskStats(fsys, devs, rdevs, regexp.MustCompile("^sda$"))
	if len(out.Cfg) != 1 || len(out.Val) != 1 {
		t.Fatalf("vfsDevGetDiskStats() with regex = %+v, want exactly one config/value entry", out)
	}

	cfg := out.Cfg[0]
	if cfg.Name != testDeviceSda || cfg.SizeBytes == nil || *cfg.SizeBytes != 100*sectorSize {
		t.Fatalf("vfsDevGetDiskStats() config = %+v, unexpected field values", cfg)
	}

	val := out.Val[0]
	if val.Stats == nil || val.Stats.ReadsCompleted == nil || *val.Stats.ReadsCompleted != 100 {
		t.Fatalf("vfsDevGetDiskStats() value = %+v, want reads_completed = 100", val)
	}
}

// a partition device node normally also appears directly under /dev/ (e.g. /dev/sda1); in
// "devices" mode only disks/roms are listed as top-level entries, so it must be excluded even
// without a devnames regex narrowing the results down to it.
func TestVfsDevGetDevicesExcludesPartitions(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDevices(fsys, devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 2 || !names[testDeviceSda] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDevices() = %+v, want only \"sda\" and \"sr0\"", out.Cfg)
	}
}

// unlike disks/disk_stats/devices mode, device_stats mode also reports "partition" typed entries
// (dev_is_partition) alongside "disk" and "rom" (dev_is_disk).
func TestVfsDevGetDeviceStatsIncludesDisksRomsAndPartitions(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	out := vfsDevGetDeviceStats(fsys, devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 3 || !names[testDeviceSda] || !names[testDeviceSda1] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDeviceStats() = %+v, want \"sda\", \"sda1\" and \"sr0\"", out.Cfg)
	}
}

func TestVfsDevGetDevicesCollectsPartitions(t *testing.T) {
	t.Parallel()

	fsys, files, devs, rdevs := setupDisksDevicesFixture()

	mockFile(files, sysfsPath("8:0", "part1", "partition"), "1\n")
	mockFile(files, sysfsPath("8:0", "part1", "size"), "20\n")

	out := vfsDevGetDevices(fsys, devs, rdevs, regexp.MustCompile("^sda$"))
	if len(out.Cfg) != 1 {
		t.Fatalf("vfsDevGetDevices() = %+v, want exactly one entry", out.Cfg)
	}

	want := vfsPartitions{"part1": 20 * sectorSize}

	diff := cmp.Diff(want, out.Cfg[0].Partitions)
	if diff != "" {
		t.Fatalf("vfsDevGetDevices() partitions mismatch (-want +got):\n%s", diff)
	}
}

// The vfs.dev.get FR requires that vfs.dev.get and vfs.dev.discovery report equal sets of block
// devices. Both getDiscovery() and vfsDevGet() are built on the very same getDevRecords() device
// list (devs/rdevs here stand in for it, since populating it for real requires block device nodes
// - see TestGetDevRecords), so this guards the invariant that device_stats mode - the one mode
// that reports every recognized type (disks, roms and partitions alike) - never diverges from
// that shared list, e.g. by silently dropping a type that isDisk/isPartition don't recognize.
func TestVfsDevGetDeviceStatsMatchesDiscoverySet(t *testing.T) {
	t.Parallel()

	fsys, _, devs, rdevs := setupDisksDevicesFixture()

	discovered := map[string]bool{}
	for _, dev := range devs {
		discovered[dev.Name] = true
	}

	out := vfsDevGetDeviceStats(fsys, devs, rdevs, nil)

	reported := map[string]bool{}
	for _, cfg := range out.Cfg {
		reported[cfg.Name] = true
	}

	diff := cmp.Diff(discovered, reported)
	if diff != "" {
		t.Fatalf("vfsDevGetDeviceStats() device set mismatch, want equal to discovery set (-discovery +get):\n%s", diff)
	}
}

// TestVfsDevGetEndToEnd runs vfsDevGet() from the device node scan through to the JSON output. The
// "+valid" cases use a whole /dev + sysfs tree (see mockDevTree()), including the by-id lookup for
// the "devid" field; the "+noDevices" cases only need to reach and return from every mode branch.
func TestVfsDevGetEndToEnd(t *testing.T) {
	t.Parallel()

	noDevices := func(files fstest.MapFS) {
		mockDir(files, sysBlkdevLocation)
		mockDir(files, devLocation)
	}

	tests := []struct {
		name    string
		setup   func(files fstest.MapFS)
		params  []string
		want    string
		wantErr error
	}{
		{
			testCaseValid,
			mockDevTree,
			nil,
			`{"config":[` +
				`{"name":"sda","devid":"ata-ATA_Model_X_SN1","type":"disk","path":"/dev/sda",` +
				`"model":"ATA Model X","size_bytes":51200},` +
				`{"name":"sdb","type":"disk","path":"/dev/sdb"},` +
				`{"name":"sr0","type":"rom","path":"/dev/sr0"}]}`,
			nil,
		},
		{
			"+validDevices",
			mockDevTree,
			[]string{testModeDevices, "^sda"},
			`{"config":[{"name":"sda","devid":"ata-ATA_Model_X_SN1","type":"disk",` +
				`"partitions":{"sda1":10240}}]}`,
			nil,
		},
		{
			"+validDeviceStats",
			mockDevTree,
			[]string{testModeDeviceStats, "^sda"},
			`{"config":[` +
				`{"name":"sda","devid":"ata-ATA_Model_X_SN1","type":"disk","size_bytes":51200},` +
				`{"name":"sda1","type":"partition"}],` +
				`"values":[{"name":"sda","stats":{"reads_completed":1,"bytes_read":1024,` +
				`"writes_completed":3,"bytes_written":2048,"io_time_ms":6}},{"name":"sda1"}]}`,
			nil,
		},
		{"+noDevicesDisks", noDevices, nil, `{"config":[]}`, nil},
		{"+noDevicesDiskStats", noDevices, []string{testModeDiskStats}, `{"config":[],"values":[]}`, nil},
		{"+noDevicesDevices", noDevices, []string{testModeDevices}, `{"config":[]}`, nil},
		{"+noDevicesDeviceStats", noDevices, []string{testModeDeviceStats}, `{"config":[],"values":[]}`, nil},
		{
			"-tooManyParameters",
			mockDevTree,
			[]string{testModeDisks, testRegexSD, "extra"},
			"",
			zbxerr.ErrorTooManyParameters,
		},
		{"-invalidMode", mockDevTree, []string{testInvalidMode}, "", errInvalidFirstParam},
		{"-sysfsNotAvailable", func(fstest.MapFS) {}, nil, "", errCannotObtainDevInfo},
		{
			"-cannotReadDevDirectory",
			func(files fstest.MapFS) { mockDir(files, sysBlkdevLocation) },
			nil,
			"",
			fs.ErrNotExist,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			fsys, files := newMockFS()
			tt.setup(files)

			got, err := vfsDevGet(fsys, tt.params)
			if !errors.Is(err, tt.wantErr) {
				t.Fatalf("vfsDevGet(%q) error = %s, want %s", tt.params, err, tt.wantErr)
			}

			if got != tt.want {
				t.Fatalf("vfsDevGet(%q) =\n%s\nwant\n%s", tt.params, got, tt.want)
			}
		})
	}
}
