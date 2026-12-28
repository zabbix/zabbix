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

package netif

import (
	"embed"
	"testing"

	"github.com/google/go-cmp/cmp"
)

//go:embed testdata
var fixtures embed.FS

func TestNetif(t *testing.T) {
	t.Parallel()

	type args struct {
		key    string
		params []string
	}

	tests := []struct {
		name           string
		netDevFilepath string
		args           args
		want           any
		wantErr        bool
	}{
		{
			name:           "-InEmptyFile",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "bytes"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "+DiscoveryEmptyFile",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.discovery",
				params: []string{},
			},
			want:    "[]",
			wantErr: false,
		},
		{
			name:           "-CollisionsEmptyFile",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno1"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-InEno2PacketsDataMissing",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno2", "packets"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-CollisionsMissingInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-CollisionsInvalidParamBytes",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno1", "bytes"},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-CollisionsEmptyMode",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno1", ""},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-CollisionsUnknownInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"invalid1"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "+CollisionsEno1",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno1"},
			},
			want:    uint64(543),
			wantErr: false,
		},
		{
			name:           "+CollisionsLo",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"lo"},
			},
			want:    uint64(0),
			wantErr: false,
		},
		{
			name:           "-InMissingInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-InTooManyParams",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "bytes", "something"},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-InUnknownInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"invalid1"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-InInvalidMode",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "b"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "+InEno1Bytes",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "bytes"},
			},
			want:    uint64(709017493),
			wantErr: false,
		},
		{
			name:           "+InEno1EmptyMode",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", ""},
			},
			want:    uint64(709017493),
			wantErr: false,
		},
		{
			name:           "+InEno1Default",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1"},
			},
			want:    uint64(709017493),
			wantErr: false,
		},
		{
			name:           "+InEno1Errors",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "errors"},
			},
			want:    uint64(15),
			wantErr: false,
		},
		{
			name:           "+InLoPackets",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"lo", "packets"},
			},
			want:    uint64(11757),
			wantErr: false,
		},
		{
			name:           "+OutEno1",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1"},
			},
			want:    uint64(22780124),
			wantErr: false,
		},
		{
			name:           "+OutEno1Packets",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1", "packets"},
			},
			want:    uint64(241308),
			wantErr: false,
		},
		{
			name:           "+OutEno1Dropped",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1", "dropped"},
			},
			want:    uint64(1234),
			wantErr: false,
		},
		{
			name:           "+OutLoDropped",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"lo", "dropped"},
			},
			want:    uint64(0),
			wantErr: false,
		},
		{
			name:           "+OutEno1Carrier",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1", "carrier"},
			},
			want:    uint64(2),
			wantErr: false,
		},
		{
			name:           "+OutEno1Compressed",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1", "compressed"},
			},
			want:    uint64(100),
			wantErr: false,
		},
		{
			name:           "-TotalMissingInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "+TotalEno1Bytes",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"eno1", "bytes"},
			},
			want:    uint64(731797617),
			wantErr: false,
		},
		{
			name:           "+TotalEno1",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"eno1"},
			},
			want:    uint64(731797617),
			wantErr: false,
		},
		{
			name:           "+TotalEno1Overruns",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"eno1", "overruns"},
			},
			want:    uint64(6),
			wantErr: false,
		},
		{
			name:           "+TotalEno1Compressed",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"eno1", "compressed"},
			},
			want:    uint64(600),
			wantErr: false,
		},
		{
			name:           "+TotalLoPackets",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"lo", "packets"},
			},
			want:    uint64(23514),
			wantErr: false,
		},
		{
			name:           "+InEno1Multicast",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "multicast"},
			},
			want:    uint64(16001),
			wantErr: false,
		},
		{
			name:           "+InLoFrame",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"lo", "frame"},
			},
			want:    uint64(0),
			wantErr: false,
		},
		{
			name:           "-InEmptyInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{""},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-InEmptyInterfaceBytes",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"", "bytes"},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-CollisionsEmptyInterface",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{""},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-InUnknownInterfaceLo1",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"lo1", "packets"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-OutEno2CarrierMissing",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno2", "carrier"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-TotalEno2PacketsMissing",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.total",
				params: []string{"eno2", "packets"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "+OutEno2Packets",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno2", "packets"},
			},
			want:    uint64(241308),
			wantErr: false,
		},
		{
			name:           "-CollisionsEno3Missing",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno3"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-InEno3BytesMissing",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno3", "bytes"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-OutEno1InvalidModec",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.out",
				params: []string{"eno1", "c"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-DiscoveryWithParams",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.discovery",
				params: []string{"eno1"},
			},
			want:    "",
			wantErr: true,
		},
		{
			name:           "+DiscoveryFull",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "net.if.discovery",
				params: []string{},
			},
			want:    "[{\"{#IFNAME}\":\"lo\"},{\"{#IFNAME}\":\"eno1\"},{\"{#IFNAME}\":\"eno2\"},{\"{#IFNAME}\":\"eno3\"}]", //nolint:lll
			wantErr: false,
		},
		{
			name:           "-UnknownKey",
			netDevFilepath: "testdata/netif.txt",
			args: args{
				key:    "wrong.key",
				params: []string{},
			},
			want:    nil,
			wantErr: true,
		},
		{
			name:           "-CollisionsEmptyFile2",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.collisions",
				params: []string{"eno1"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "-InEmptyFile2",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.in",
				params: []string{"eno1", "bytes"},
			},
			want:    uint64(0),
			wantErr: true,
		},
		{
			name:           "+DiscoveryEmptyFile2",
			netDevFilepath: "testdata/empty.txt",
			args: args{
				key:    "net.if.discovery",
				params: []string{},
			},
			want:    "[]",
			wantErr: false,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			p := Plugin{
				reader:         fixtures,
				netDevFilepath: tt.netDevFilepath,
			}

			got, err := p.Export(tt.args.key, tt.args.params, nil)
			if (err != nil) != tt.wantErr {
				t.Fatalf("Export() error = %v, wantErr %v", err, tt.wantErr)
			}

			diff := cmp.Diff(tt.want, got)
			if diff != "" {
				t.Fatalf("Export() mismatch (-want +got):\n%s", diff)
			}
		})
	}
}
