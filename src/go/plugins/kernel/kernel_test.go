//go:build linux && (amd64 || arm64)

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

package kernel

import (
	"embed"
	"testing"

	"github.com/google/go-cmp/cmp"
)

//go:embed testdata
var fixtures embed.FS

func TestPlugin_Export(t *testing.T) {
	t.Parallel()

	type args struct {
		key    string
		params []string
	}

	tests := []struct {
		name        string
		args        args
		pidMaxPath  string
		fileMaxPath string
		fileNrPath  string
		want        any
		wantErr     bool
	}{
		// Empty file tests
		{
			name: "-maxfilesEmptyFile",
			args: args{
				key:    "kernel.maxfiles",
				params: []string{},
			},
			fileMaxPath: "testdata/empty.txt",
			want:        uint64(0),
			wantErr:     true,
		},
		{
			name: "-maxprocEmptyFile",
			args: args{
				key:    "kernel.maxproc",
				params: []string{},
			},
			pidMaxPath: "testdata/empty.txt",
			want:       uint64(0),
			wantErr:    true,
		},
		{
			name: "-openfilesEmptyFile",
			args: args{
				key:    "kernel.openfiles",
				params: []string{},
			},
			fileNrPath: "testdata/empty.txt",
			want:       uint64(0),
			wantErr:    true,
		},

		// kernel.maxfiles tests
		{
			name: "+maxfilesValid",
			args: args{
				key:    "kernel.maxfiles",
				params: []string{},
			},
			fileMaxPath: "testdata/kernel.maxfiles_valid.txt",
			want:        uint64(18446744073709551615),
			wantErr:     false,
		},
		{
			name: "-maxfilesInvalid",
			args: args{
				key:    "kernel.maxfiles",
				params: []string{},
			},
			fileMaxPath: "testdata/kernel.maxfiles_invalid.txt",
			want:        uint64(0),
			wantErr:     true,
		},
		{
			name: "-maxfilesWithEmptyParam",
			args: args{
				key:    "kernel.maxfiles",
				params: []string{""},
			},
			fileMaxPath: "testdata/kernel.maxfiles_valid.txt",
			want:        nil,
			wantErr:     true,
		},
		{
			name: "-maxfilesWithParam",
			args: args{
				key:    "kernel.maxfiles",
				params: []string{"param"},
			},
			fileMaxPath: "testdata/kernel.maxfiles_valid.txt",
			want:        nil,
			wantErr:     true,
		},

		// kernel.maxproc tests
		{
			name: "+maxprocValid",
			args: args{
				key:    "kernel.maxproc",
				params: []string{},
			},
			pidMaxPath: "testdata/kernel.maxproc_valid.txt",
			want:       uint64(18446744073709551615),
			wantErr:    false,
		},
		{
			name: "-maxprocInvalidContent",
			args: args{
				key:    "kernel.maxproc",
				params: []string{},
			},
			pidMaxPath: "testdata/kernel.maxproc_invalid.txt",
			want:       uint64(0),
			wantErr:    true,
		},
		{
			name: "-maxprocWithEmptyParam",
			args: args{
				key:    "kernel.maxproc",
				params: []string{""},
			},
			pidMaxPath: "testdata/kernel.maxproc_valid.txt",
			want:       nil,
			wantErr:    true,
		},
		{
			name: "-maxprocWithWrongParam",
			args: args{
				key:    "kernel.maxproc",
				params: []string{"param"},
			},
			pidMaxPath: "testdata/kernel.maxproc_valid.txt",
			want:       nil,
			wantErr:    true,
		},

		// kernel.openfiles tests
		{
			name: "+openfilesValid",
			args: args{
				key:    "kernel.openfiles",
				params: []string{},
			},
			fileNrPath: "testdata/kernel.openfiles_valid.txt",
			want:       uint64(3392),
			wantErr:    false,
		},
		{
			name: "-openfilesInvalidContent",
			args: args{
				key:    "kernel.openfiles",
				params: []string{},
			},
			fileNrPath: "testdata/kernel.openfiles_invalid.txt",
			want:       uint64(0),
			wantErr:    true,
		},
		{
			name: "-openfilesWithEmptyParam",
			args: args{
				key:    "kernel.openfiles",
				params: []string{""},
			},
			fileNrPath: "testdata/kernel.openfiles_valid.txt",
			want:       nil,
			wantErr:    true,
		},
		{
			name: "-openfilesWithWrongParam",
			args: args{
				key:    "kernel.openfiles",
				params: []string{"param"},
			},
			fileNrPath: "testdata/kernel.openfiles_valid.txt",
			want:       nil,
			wantErr:    true,
		},
		{
			name: "-wrongKey",
			args: args{
				key:    "wrong.key",
				params: []string{},
			},
			want:    0,
			wantErr: true,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			p := &Plugin{
				reader:      fixtures,
				pidMaxPath:  tt.pidMaxPath,
				fileMaxPath: tt.fileMaxPath,
				fileNrPath:  tt.fileNrPath,
			}

			got, err := p.Export(tt.args.key, tt.args.params, nil)
			if (err != nil) != tt.wantErr {
				t.Fatalf("Plugin.Export() error = %v, wantErr %v", err, tt.wantErr)
			}

			if diff := cmp.Diff(tt.want, got); diff != "" {
				t.Fatalf("Plugin.Export() mismatch (-want +got):\n%s", diff)
			}
		})
	}
}
