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

package udp

import (
	"embed"
	"testing"

	"github.com/google/go-cmp/cmp"
)

//go:embed testdata
var fixtures embed.FS

func TestPlugin_exportNetUDPListen(t *testing.T) {
	t.Parallel()

	type args struct {
		params []string
	}

	tests := []struct {
		name           string
		args           args
		want           string
		wantErr        bool
		udpListen4Path string
		udp6ListenPath string
	}{
		{
			name: "+port10051",
			args: args{
				params: []string{"10051"},
			},
			udpListen4Path: "testdata/udp_linux.txt",
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "1",
			wantErr:        false,
		},
		{
			name: "+port123",
			args: args{
				params: []string{"123"},
			},
			udpListen4Path: "testdata/udp_linux.txt",
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "1",
			wantErr:        false,
		},
		{
			name: "+noPort9999",
			args: args{
				params: []string{"9999"},
			},
			udpListen4Path: "testdata/udp_linux.txt",
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "0",
			wantErr:        false,
		},
		{
			name: "+ipv4EmptyIPv6Success",
			args: args{
				params: []string{"123"}, // 123 is in IPv6
			},
			udpListen4Path: "testdata/empty.txt", // Empty file
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "1", // Should skip parsing V4 and find in V6
			wantErr:        false,
		},
		{
			name: "+ipv4Broken",
			args: args{
				params: []string{"10051"},
			},
			udpListen4Path: "testdata/udp_broken.txt",
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "1",   // Found in udp6.
			wantErr:        false, // Will not fail because we are just searching for a pattern.
		},
		{
			name: "+ipv6Broken",
			args: args{
				params: []string{"100510"},
			},
			udpListen4Path: "testdata/udp_linux.txt",
			udp6ListenPath: "testdata/udp_broken.txt",
			want:           "",
			wantErr:        true, // number is out of 16 byte range.
		},
		{
			name: "-invalidPort",
			args: args{
				params: []string{"invalid"},
			},
			udpListen4Path: "testdata/udp_linux.txt",
			udp6ListenPath: "testdata/udp6_linux.txt",
			want:           "",
			wantErr:        true,
		},
		{
			name: "-invalidPortOutOfRange",
			args: args{
				params: []string{"70000"},
			},
			udpListen4Path: "testdata/empty.txt",
			udp6ListenPath: "testdata/empty.txt",
			want:           "",
			wantErr:        true,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			t.Parallel()

			p := &Plugin{
				reader:         fixtures,
				udpListen4Path: tt.udpListen4Path,
				udp6ListenPath: tt.udp6ListenPath,
			}

			got, err := p.exportNetUDPListen(tt.args.params)
			if (err != nil) != tt.wantErr {
				t.Fatalf("Plugin.exportNetUDPListen() error = %v, wantErr %v", err, tt.wantErr)
			}

			if diff := cmp.Diff(tt.want, got); diff != "" {
				t.Fatalf("Plugin.exportNetUDPListen() mismatch (-want +got):\n%s", diff)
			}
		})
	}
}
