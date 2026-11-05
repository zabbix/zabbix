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
	"os"
	"path/filepath"
	"regexp"
	"regexp/syntax"
	"strconv"
	"strings"
	"testing"

	"github.com/google/go-cmp/cmp"
	"golang.org/x/sys/unix"
	"golang.zabbix.com/sdk/zbxerr"
)

const (
	// testATAModel is a representative "device/model" sysfs value reused across several test cases.
	testATAModel = "ATA Model X"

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

	testDeviceSda  = "sda"
	testDeviceSda1 = "sda1"
	testDeviceSr0  = "sr0"
)

func TestVfsDevGetParseModeParam(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name    string
		mode    string
		want    vfsDevGetMode
		wantErr bool
	}{
		{"+empty", "", modeDisks, false},
		{"+disks", testModeDisks, modeDisks, false},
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
				t.Fatalf("vfsDevGetParseModeParam() error = %v, wantErr %t", err, tt.wantErr)
			}

			if tt.wantErr && !errors.Is(err, errInvalidFirstParam) {
				t.Fatalf("vfsDevGetParseModeParam() error = %v, want %v", err, errInvalidFirstParam)
			}

			if got != tt.want {
				t.Fatalf("vfsDevGetParseModeParam() = %d, want %d", got, tt.want)
			}
		})
	}
}

func TestVfsDevGetPrepareRegexParam(t *testing.T) {
	t.Parallel()

	t.Run("+empty", func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("")
		if err != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = %v", err)
		}

		if rgx != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %v, want nil", rgx)
		}
	})

	t.Run("+valid", func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("^sd[a-z]$")
		if err != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = %v", err)
		}

		if rgx == nil || !rgx.MatchString(testDeviceSda) || rgx.MatchString(testDeviceSda1) {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %v, did not compile the expected pattern", rgx)
		}
	})

	t.Run("-invalid", func(t *testing.T) {
		t.Parallel()

		rgx, err := vfsDevGetPrepareRegexParam("(")
		if err == nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() error = nil, want error")
		}

		if rgx != nil {
			t.Fatalf("vfsDevGetPrepareRegexParam() = %v, want nil", rgx)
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
		{"+noParams", nil, modeDisks, false, nil, false},
		{"+modeOnly", []string{testModeDevices}, modeDevices, false, nil, false},
		{"+modeAndRegex", []string{testModeDisks, testRegexSD}, modeDisks, true, nil, false},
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
				t.Fatalf("vfsDevGetParamsValidate() error = %v, wantSyntaxErr %t", err, tt.wantSyntaxErr)
			}

			if !tt.wantSyntaxErr && !errors.Is(err, tt.wantErr) {
				t.Fatalf("vfsDevGetParamsValidate() error = %v, want %v", err, tt.wantErr)
			}

			if mode != tt.wantMode {
				t.Fatalf("vfsDevGetParamsValidate() mode = %d, want %d", mode, tt.wantMode)
			}

			if (rgx != nil) != tt.wantRgx {
				t.Fatalf("vfsDevGetParamsValidate() rgx = %v, wantRgx %t", rgx, tt.wantRgx)
			}
		})
	}
}

func TestIsDisk(t *testing.T) {
	t.Parallel()

	tests := []struct {
		devType string
		want    bool
	}{
		{testDevTypeDisk, true},
		{devTypeRomString, true},
		{testDevTypePartition, false},
		{"", false},
	}

	for _, tt := range tests {
		got := isDisk(tt.devType)
		if got != tt.want {
			t.Fatalf("isDisk(%q) = %t, want %t", tt.devType, got, tt.want)
		}
	}
}

func TestIsPartition(t *testing.T) {
	t.Parallel()

	tests := []struct {
		devType string
		want    bool
	}{
		{testDevTypePartition, true},
		{testDevTypeDisk, false},
		{devTypeRomString, false},
		{"", false},
	}

	for _, tt := range tests {
		got := isPartition(tt.devType)
		if got != tt.want {
			t.Fatalf("isPartition(%q) = %t, want %t", tt.devType, got, tt.want)
		}
	}
}

func TestDeviceCompare(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name string
		a, b vfsDevice
		want int
	}{
		{"+majorLess", vfsDevice{major: 8}, vfsDevice{major: 11}, -1},
		{"+majorGreater", vfsDevice{major: 11}, vfsDevice{major: 8}, 1},
		{"+minorLess", vfsDevice{major: 8, minor: 0}, vfsDevice{major: 8, minor: 1}, -1},
		{"+minorGreater", vfsDevice{major: 8, minor: 1}, vfsDevice{major: 8, minor: 0}, 1},
		{
			"+devidLess",
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort},
			vfsDevice{major: 8, minor: 0, devid: "wwn-b"},
			-1,
		},
		{
			"+equal",
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort},
			vfsDevice{major: 8, minor: 0, devid: testDevIDShort},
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
		{major: 8, minor: 0, devid: testDevIDShort},
		{major: 8, minor: 0, devid: "wwn-a"},
		{major: 8, minor: 1, devid: "ata-b"},
		{major: 11, minor: 0, devid: "ata-c"},
	}

	tests := []struct {
		name    string
		devices []vfsDevice
		rdev    uint64
		wantL   int
		wantR   int
	}{
		{"-noDevices", nil, unix.Mkdev(8, 0), -1, -1},
		{"-noMatch", devices, unix.Mkdev(9, 9), -1, -1},
		{"+singleMatch", devices, unix.Mkdev(8, 1), 2, 2},
		{"+multipleMatch", devices, unix.Mkdev(8, 0), 0, 1},
		{"+lastElement", devices, unix.Mkdev(11, 0), 3, 3},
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
		c    byte
		want bool
	}{
		{'a', true}, {'Z', true}, {'5', true},
		{' ', false}, {'.', false}, {'_', false}, {'-', false},
	}

	for _, tt := range tests {
		got := isAlnum(tt.c)
		if got != tt.want {
			t.Fatalf("isAlnum(%q) = %t, want %t", tt.c, got, tt.want)
		}
	}
}

func TestNormalizeModel(t *testing.T) {
	t.Parallel()

	tests := []struct {
		name  string
		model string
		want  string
	}{
		{"+empty", "", ""},
		{"+alnumOnly", "ATAModelX", "ATAModelX"},
		{"+spacesUnderscored", testATAModel, "ATA_Model_X"},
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
		{devid: testDevIDFull},
		{devid: "wwn-0x5000000000000001"},
	}

	t.Run("+found", func(t *testing.T) {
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
		{major: 8, minor: 0, devid: testDevIDFull},
		{major: 8, minor: 0, devid: "wwn-0x5000000000000001"},
	}
	single := []vfsDevice{
		{major: 8, minor: 0, devid: testDevIDFull},
	}

	tests := []struct {
		name    string
		devices []vfsDevice
		rdev    uint64
		model   string
		want    string
	}{
		{"+noDevices", nil, unix.Mkdev(8, 0), testATAModel, ""},
		{"+noMatchingDevice", single, unix.Mkdev(9, 9), testATAModel, ""},
		{"+singleCandidate", single, unix.Mkdev(8, 0), testATAModel, testDevIDFull},
		{"+emptyModelUsesFirst", multi, unix.Mkdev(8, 0), "", testDevIDFull},
		{"+modelMatchDisambiguates", multi, unix.Mkdev(8, 0), testATAModel, testDevIDFull},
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

// withPath temporarily overrides one of the package-level location variables (devLocation,
// sysBlkdevLocation or devDiskByID), restoring the original value once the test finishes.
func withPath(t *testing.T, path *string, value string) {
	t.Helper()

	orig := *path
	*path = value

	t.Cleanup(func() {
		*path = orig
	})
}

func writeFile(t *testing.T, path, content string) {
	t.Helper()

	err := os.MkdirAll(filepath.Dir(path), 0o750)
	if err != nil {
		t.Fatalf("MkdirAll(%q) error = %v", filepath.Dir(path), err)
	}

	err = os.WriteFile(path, []byte(content), 0o600)
	if err != nil {
		t.Fatalf("WriteFile(%q) error = %v", path, err)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestSysfsStrGet(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")

	writeFile(t, filepath.Join(dir, "8:0", "device", "model"), "  "+testATAModel+"  \n")
	writeFile(t, filepath.Join(dir, "8:0", "device", "wwid"), "   \n")

	rdev := unix.Mkdev(8, 0)

	got := sysfsStrGet(rdev, filepath.Join("device", "model"))
	if got != testATAModel {
		t.Fatalf("sysfsStrGet() = %q, want %q", got, testATAModel)
	}

	got = sysfsStrGet(rdev, filepath.Join("device", "serial"))
	if got != "" {
		t.Fatalf("sysfsStrGet() for a missing file = %q, want empty string", got)
	}

	// a file that exists but contains only whitespace is indistinguishable from a missing one:
	// both trim down to an empty string, which the caller then omits from the JSON output
	got = sysfsStrGet(rdev, filepath.Join("device", "wwid"))
	if got != "" {
		t.Fatalf("sysfsStrGet() for a whitespace-only file = %q, want empty string", got)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestSysfsUintGet(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")

	writeFile(t, filepath.Join(dir, "8:0", "size"), "204800\n")
	writeFile(t, filepath.Join(dir, "8:0", "bogus"), "not a number\n")

	rdev := unix.Mkdev(8, 0)

	got := sysfsUintGet(rdev, "size")
	if !uint64PtrEqual(got, uint64Ptr(204800)) {
		t.Fatalf("sysfsUintGet() = %s, want 204800", uint64PtrString(got))
	}

	got = sysfsUintGet(rdev, "bogus")
	if got != nil {
		t.Fatalf("sysfsUintGet() for non-numeric content = %s, want nil", uint64PtrString(got))
	}

	got = sysfsUintGet(rdev, "missing")
	if got != nil {
		t.Fatalf("sysfsUintGet() for a missing file = %s, want nil", uint64PtrString(got))
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestSysfsDevAttributeGetters(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")

	writeFile(t, filepath.Join(dir, "8:0", "device", "model"), testATAModel+"\n")
	writeFile(t, filepath.Join(dir, "8:0", "device", "serial"), "SN12345\n")
	writeFile(t, filepath.Join(dir, "8:0", "device", "wwid"), "0x5000000000000001\n")
	writeFile(t, filepath.Join(dir, "8:0", "size"), "204800\n")
	writeFile(t, filepath.Join(dir, "8:0", "queue", "logical_block_size"), "512\n")
	writeFile(t, filepath.Join(dir, "8:0", "queue", "physical_block_size"), "4096\n")

	rdev := unix.Mkdev(8, 0)

	model := devModelGet(rdev)
	if model != testATAModel {
		t.Fatalf("devModelGet() = %q, want %q", model, testATAModel)
	}

	serial := devSerialGet(rdev)
	if serial != "SN12345" {
		t.Fatalf("devSerialGet() = %q, want %q", serial, "SN12345")
	}

	wwn := devWWNGet(rdev)
	if wwn != "0x5000000000000001" {
		t.Fatalf("devWWNGet() = %q, want %q", wwn, "0x5000000000000001")
	}

	size := sysfsSizeGet(rdev)
	if !uint64PtrEqual(size, uint64Ptr(204800*sectorSize)) {
		t.Fatalf("sysfsSizeGet() = %s, want %d", uint64PtrString(size), 204800*sectorSize)
	}

	logical := sysfsLogicalBlksizeGet(rdev)
	if !uint64PtrEqual(logical, uint64Ptr(512)) {
		t.Fatalf("sysfsLogicalBlksizeGet() = %s, want 512", uint64PtrString(logical))
	}

	physical := sysfsPhysicalBlksizeGet(rdev)
	if !uint64PtrEqual(physical, uint64Ptr(4096)) {
		t.Fatalf("sysfsPhysicalBlksizeGet() = %s, want 4096", uint64PtrString(physical))
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestSysfsDevStatsGet(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")

	writeFile(t, filepath.Join(dir, "8:0", "stat"),
		"100 200 300 400 500 600 700 800 900 1000 1100 0 0 0\n")
	writeFile(t, filepath.Join(dir, "8:1", "stat"), "10 20 30 40\n")
	// bytes_read (index 2) is corrupted; every other field must still parse independently
	writeFile(t, filepath.Join(dir, "8:2", "stat"), "100 200 garbage 400 500 600 700 800 900 1000 1100\n")

	full := sysfsDevStatsGet(unix.Mkdev(8, 0))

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

	partial := sysfsDevStatsGet(unix.Mkdev(8, 1))

	wantPartial := &vfsStats{
		ReadsCompleted: uint64Ptr(10),
		BytesRead:      uint64Ptr(30 * sectorSize),
	}

	diff = cmp.Diff(wantPartial, partial, cmp.Comparer(uint64PtrEqual))
	if diff != "" {
		t.Fatalf("sysfsDevStatsGet() partial line mismatch (-want +got):\n%s", diff)
	}

	corrupted := sysfsDevStatsGet(unix.Mkdev(8, 2))

	wantCorrupted := &vfsStats{
		ReadsCompleted:  uint64Ptr(100),
		WritesCompleted: uint64Ptr(500),
		BytesWritten:    uint64Ptr(700 * sectorSize),
		IOTimeMs:        uint64Ptr(1100),
	}

	diff = cmp.Diff(wantCorrupted, corrupted, cmp.Comparer(uint64PtrEqual))
	if diff != "" {
		t.Fatalf("sysfsDevStatsGet() corrupted-token mismatch (-want +got):\n%s", diff)
	}

	missing := sysfsDevStatsGet(unix.Mkdev(9, 9))
	if missing != nil {
		t.Fatalf("sysfsDevStatsGet() for a missing file = %+v, want nil", missing)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestSysfsDiskPartitionsGet(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")

	writeFile(t, filepath.Join(dir, "8:0", testDeviceSda1, "partition"), "1\n")
	writeFile(t, filepath.Join(dir, "8:0", testDeviceSda1, "size"), "204800\n")
	writeFile(t, filepath.Join(dir, "8:0", "sda2", "partition"), "1\n")
	writeFile(t, filepath.Join(dir, "8:0", "sda2", "size"), "102400\n")
	// "queue" is a sibling directory without a "partition" marker file and must be ignored
	writeFile(t, filepath.Join(dir, "8:0", "queue", "size"), "999\n")

	got := sysfsDiskPartitionsGet(unix.Mkdev(8, 0))
	want := vfsPartitions{testDeviceSda1: 204800 * sectorSize, "sda2": 102400 * sectorSize}

	diff := cmp.Diff(want, got)
	if diff != "" {
		t.Fatalf("sysfsDiskPartitionsGet() mismatch (-want +got):\n%s", diff)
	}

	got = sysfsDiskPartitionsGet(unix.Mkdev(9, 9))
	if len(got) != 0 {
		t.Fatalf("sysfsDiskPartitionsGet() for a missing directory = %v, want empty", got)
	}
}

// TestDevidsInit covers everything reachable without the CAP_MKNOD privilege required to create
// real block device nodes: a missing /dev/disk/by-id directory, and by-id symlinks that do not
// resolve to a block device (broken symlink, or a symlink to a regular file). The "happy path" -
// a symlink that does resolve to an actual block device - is exercised indirectly through
// TestDevIDGet, which drives the device-id disambiguation algorithm with synthetic device lists.
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestDevidsInit(t *testing.T) {
	t.Run("-missingDirectory", func(t *testing.T) {
		withPath(t, &devDiskByID, t.TempDir()+"/does-not-exist/")

		got := devidsInit()
		if got != nil {
			t.Fatalf("devidsInit() = %v, want nil", got)
		}
	})

	t.Run("-symlinkToRegularFile", func(t *testing.T) {
		dir := t.TempDir()
		withPath(t, &devDiskByID, dir+"/")

		target := filepath.Join(dir, "not-a-device")
		writeFile(t, target, "regular file, not a block device\n")

		err := os.Symlink(target, filepath.Join(dir, "ata-fake"))
		if err != nil {
			t.Fatalf("Symlink() error = %v", err)
		}

		got := devidsInit()
		if len(got) != 0 {
			t.Fatalf("devidsInit() = %v, want empty", got)
		}
	})

	t.Run("-brokenSymlink", func(t *testing.T) {
		dir := t.TempDir()
		withPath(t, &devDiskByID, dir+"/")

		err := os.Symlink(filepath.Join(dir, "does-not-exist"), filepath.Join(dir, "ata-fake"))
		if err != nil {
			t.Fatalf("Symlink() error = %v", err)
		}

		got := devidsInit()
		if len(got) != 0 {
			t.Fatalf("devidsInit() = %v, want empty", got)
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

// setupDisksDevicesFixture points sysBlkdevLocation/devDiskByID at a fresh sysfs-like tree (no
// by-id devices available) and returns a matching synthetic devs/rdevs pair, as would be produced
// by getDevRecords() for a disk (sda), one of its partitions (sda1) and a rom device (sr0).
func setupDisksDevicesFixture(t *testing.T) (string, []*devRecord, map[string]uint64) {
	t.Helper()

	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")
	withPath(t, &devDiskByID, t.TempDir()+"/")

	writeFile(t, filepath.Join(dir, "8:0", "device", "model"), testATAModel+"\n")
	writeFile(t, filepath.Join(dir, "8:0", "device", "serial"), "SN12345\n")
	writeFile(t, filepath.Join(dir, "8:0", "size"), "100\n")
	writeFile(t, filepath.Join(dir, "8:1", "size"), "50\n")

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

	return dir, devs, rdevs
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksExcludesPartitions(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDisks(devs, rdevs, nil)
	if len(out.Cfg) != 2 {
		t.Fatalf("vfsDevGetDisks() returned %d entries, want 2: %+v", len(out.Cfg), out.Cfg)
	}

	for _, cfg := range out.Cfg {
		if cfg.Name == testDeviceSda1 {
			t.Fatalf("vfsDevGetDisks() unexpectedly included a partition: %+v", cfg)
		}
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksAppliesDevnamesRegex(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDisks(devs, rdevs, regexp.MustCompile("^sr"))
	if len(out.Cfg) != 1 || out.Cfg[0].Name != testDeviceSr0 {
		t.Fatalf("vfsDevGetDisks() with regex = %+v, want only \"sr0\"", out.Cfg)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksReadsSysfsAttributes(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDisks(devs, rdevs, regexp.MustCompile("^sda$"))
	if len(out.Cfg) != 1 {
		t.Fatalf("vfsDevGetDisks() = %+v, want exactly one entry", out.Cfg)
	}

	cfg := out.Cfg[0]
	if cfg.Model != testATAModel || cfg.Serial != "SN12345" || cfg.Path != "/dev/sda" {
		t.Fatalf("vfsDevGetDisks() = %+v, unexpected field values", cfg)
	}

	if cfg.SizeBytes == nil || *cfg.SizeBytes != 100*sectorSize {
		t.Fatalf("vfsDevGetDisks() SizeBytes = %v, want %d", cfg.SizeBytes, 100*sectorSize)
	}
}

// the "device/model" sysfs file is attacker-influenceable content (e.g. a spoofed/malicious USB
// device), so vfsDevGetDisks()'s output must remain valid, correctly-escaped JSON no matter what
// bytes it contains - this exercises encoding/json's escaping directly on that path, since
// production code marshals exactly this struct the same way in vfsDevGet().
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksModelJSONEncoding(t *testing.T) {
	tests := []struct {
		name      string
		model     string
		wantModel string // the JSON-encoded form of the "model" field's value, quotes included
	}{
		{
			"+quotesBackslashesAndControlChars",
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
			dir := t.TempDir()
			withPath(t, &sysBlkdevLocation, dir+"/")
			withPath(t, &devDiskByID, t.TempDir()+"/")

			writeFile(t, filepath.Join(dir, "8:0", "device", "model"), tt.model+"\n")

			devs := []*devRecord{{Name: testDeviceSda, Type: testDevTypeDisk}}
			rdevs := map[string]uint64{testDeviceSda: unix.Mkdev(8, 0)}

			out := vfsDevGetDisks(devs, rdevs, nil)

			b, err := json.Marshal(out)
			if err != nil {
				t.Fatalf("json.Marshal() error = %v", err)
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
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksLargeModel(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")
	withPath(t, &devDiskByID, t.TempDir()+"/")

	longModel := strings.Repeat("A", 4000)
	writeFile(t, filepath.Join(dir, "8:0", "device", "model"), longModel+"\n")

	devs := []*devRecord{{Name: testDeviceSda, Type: testDevTypeDisk}}
	rdevs := map[string]uint64{testDeviceSda: unix.Mkdev(8, 0)}

	out := vfsDevGetDisks(devs, rdevs, nil)
	if len(out.Cfg) != 1 {
		t.Fatalf("vfsDevGetDisks() returned %d entries, want 1", len(out.Cfg))
	}

	if out.Cfg[0].Model != longModel {
		t.Fatalf("vfsDevGetDisks() Model length = %d, want %d preserved in full", len(out.Cfg[0].Model), len(longModel))
	}
}

// a host can legitimately have dozens of block devices (disks, partitions, multipath aliases);
// this is a coarse sanity check that aggregating many of them doesn't lose or duplicate entries.
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDisksManyDevices(t *testing.T) {
	dir := t.TempDir()
	withPath(t, &sysBlkdevLocation, dir+"/")
	withPath(t, &devDiskByID, t.TempDir()+"/")

	const deviceCount = 200

	devs := make([]*devRecord, 0, deviceCount)
	rdevs := make(map[string]uint64, deviceCount)

	for i := range deviceCount {
		name := fmt.Sprintf("sd%d", i)
		devs = append(devs, &devRecord{Name: name, Type: testDevTypeDisk})
		rdevs[name] = unix.Mkdev(8, uint32(i))
	}

	out := vfsDevGetDisks(devs, rdevs, nil)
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

// disk_stats mode uses the same isDisk() gate as disks mode, so a partition must be excluded here too
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDiskStatsExcludesPartitions(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDiskStats(devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 2 || len(out.Val) != 2 || !names[testDeviceSda] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDiskStats() = %+v, want only %q and %q", out.Cfg, testDeviceSda, testDeviceSr0)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDiskStatsAppliesDevnamesRegexAndReadsAttributes(t *testing.T) {
	dir, devs, rdevs := setupDisksDevicesFixture(t)

	writeFile(t, filepath.Join(dir, "8:0", "stat"), "100 200 300 400 500 600 700 800 900 1000 1100 0 0 0\n")

	out := vfsDevGetDiskStats(devs, rdevs, regexp.MustCompile("^sda$"))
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
// without a devnames regex narrowing the results down to it
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDevicesExcludesPartitions(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDevices(devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 2 || !names[testDeviceSda] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDevices() = %+v, want only \"sda\" and \"sr0\"", out.Cfg)
	}
}

// unlike disks/disk_stats/devices mode, device_stats mode also reports "partition" typed entries
// (dev_is_partition) alongside "disk" and "rom" (dev_is_disk)
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDeviceStatsIncludesDisksRomsAndPartitions(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	out := vfsDevGetDeviceStats(devs, rdevs, nil)

	names := map[string]bool{}
	for _, cfg := range out.Cfg {
		names[cfg.Name] = true
	}

	if len(out.Cfg) != 3 || !names[testDeviceSda] || !names[testDeviceSda1] || !names[testDeviceSr0] {
		t.Fatalf("vfsDevGetDeviceStats() = %+v, want \"sda\", \"sda1\" and \"sr0\"", out.Cfg)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDevicesCollectsPartitions(t *testing.T) {
	dir, devs, rdevs := setupDisksDevicesFixture(t)

	writeFile(t, filepath.Join(dir, "8:0", "part1", "partition"), "1\n")
	writeFile(t, filepath.Join(dir, "8:0", "part1", "size"), "20\n")

	out := vfsDevGetDevices(devs, rdevs, regexp.MustCompile("^sda$"))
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
//
//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetDeviceStatsMatchesDiscoverySet(t *testing.T) {
	_, devs, rdevs := setupDisksDevicesFixture(t)

	discovered := map[string]bool{}
	for _, dev := range devs {
		discovered[dev.Name] = true
	}

	out := vfsDevGetDeviceStats(devs, rdevs, nil)

	reported := map[string]bool{}
	for _, cfg := range out.Cfg {
		reported[cfg.Name] = true
	}

	diff := cmp.Diff(discovered, reported)
	if diff != "" {
		t.Fatalf("vfsDevGetDeviceStats() device set mismatch, want equal to discovery set (-discovery +get):\n%s", diff)
	}
}

//nolint:paralleltest // mutates the shared devLocation/sysBlkdevLocation/devDiskByID test seam, must run serially
func TestVfsDevGetEndToEnd(t *testing.T) {
	t.Run("-tooManyParameters", func(t *testing.T) {
		_, err := vfsDevGet([]string{testModeDisks, testRegexSD, "extra"})
		if !errors.Is(err, zbxerr.ErrorTooManyParameters) {
			t.Fatalf("vfsDevGet() error = %v, want %v", err, zbxerr.ErrorTooManyParameters)
		}
	})

	t.Run("-invalidMode", func(t *testing.T) {
		_, err := vfsDevGet([]string{testInvalidMode})
		if !errors.Is(err, errInvalidFirstParam) {
			t.Fatalf("vfsDevGet() error = %v, want %v", err, errInvalidFirstParam)
		}
	})

	t.Run("-sysfsNotAvailable", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/does-not-exist/")

		_, err := vfsDevGet(nil)
		if !errors.Is(err, errCannotObtainDevInfo) {
			t.Fatalf("vfsDevGet() error = %v, want %v", err, errCannotObtainDevInfo)
		}
	})

	t.Run("+noDevicesFound", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/")
		withPath(t, &devLocation, t.TempDir()+"/")

		out, err := vfsDevGet(nil)
		if err != nil {
			t.Fatalf("vfsDevGet() error = %v", err)
		}

		var got vfsDevDisks

		err = json.Unmarshal([]byte(out), &got)
		if err != nil {
			t.Fatalf("json.Unmarshal(%q) error = %v", out, err)
		}

		if len(got.Cfg) != 0 {
			t.Fatalf("vfsDevGet() = %v, want an empty \"config\" array", out)
		}
	})

	// exercises vfsDevGet()'s mode dispatch for the three modes not already covered above
	// ("disks" via the no-params default): an empty device list is enough to reach and return
	// from each branch, without needing real block device nodes.
	t.Run("+noDevicesFoundOtherModes", func(t *testing.T) {
		withPath(t, &sysBlkdevLocation, t.TempDir()+"/")
		withPath(t, &devLocation, t.TempDir()+"/")

		tests := []struct {
			mode string
			want string
		}{
			{testModeDiskStats, `{"config":[],"values":[]}`},
			{testModeDevices, `{"config":[]}`},
			{testModeDeviceStats, `{"config":[],"values":[]}`},
		}

		for _, tt := range tests {
			out, err := vfsDevGet([]string{tt.mode})
			if err != nil {
				t.Fatalf("vfsDevGet([%q]) error = %v", tt.mode, err)
			}

			if out != tt.want {
				t.Fatalf("vfsDevGet([%q]) = %q, want %q", tt.mode, out, tt.want)
			}
		}
	})
}
