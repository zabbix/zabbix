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

package boottime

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
		name             string
		args             args
		procStatFilepath string
		want             any
		wantErr          bool
	}{
		{
			name: "+validFullProcStat",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_valid.txt",
			want:             uint64(1764129870),
			wantErr:          false,
		},
		{
			name: "+validMinimalProcStat",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_valid_minimal.txt",
			want:             uint64(1732704123),
			wantErr:          false,
		},
		{
			name: "+multipleBtimeEntries",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_multiple.txt",
			want:             uint64(1764129870),
			wantErr:          false,
		},
		{
			name: "+whitespaceVariations",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_whitespace_variations.txt",
			want:             uint64(1764129870),
			wantErr:          false,
		},
		{
			name: "-missingBtime",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_missing.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-invalidBtimeValue",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_invalid_value.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-btimeNoValue",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/system.boottime_no_value.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-emptyFile",
			args: args{
				key:    "system.boottime",
				params: []string{},
			},
			procStatFilepath: "testdata/empty.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-withEmptyParam",
			args: args{
				key:    "system.boottime",
				params: []string{""},
			},
			procStatFilepath: "testdata/system.boottime_valid.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-withParam",
			args: args{
				key:    "system.boottime",
				params: []string{"param"},
			},
			procStatFilepath: "testdata/system.boottime_valid.txt",
			want:             nil,
			wantErr:          true,
		},
		{
			name: "-withMultipleParams",
			args: args{
				key:    "system.boottime",
				params: []string{"param1", "param2"},
			},
			procStatFilepath: "testdata/system.boottime_valid.txt",
			want:             nil,
			wantErr:          true,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			p := &Plugin{
				reader:           fixtures,
				procStatFilepath: tt.procStatFilepath,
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
