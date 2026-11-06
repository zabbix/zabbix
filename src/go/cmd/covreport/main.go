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

// covreport renders a Go coverage profile (as produced by
// `go test -coverprofile`) into a self-contained, multi-page HTML report:
// an index listing every file with its coverage percentage, and one page
// per file with line numbers, per-line hit counts and hit/miss row
// coloring - none of which `go tool cover -html` provides.
package main

import (
	"errors"
	"flag"
	"fmt"
	"html/template"
	"log"
	"os"
	"path/filepath"
	"slices"
	"strconv"
	"strings"
)

const (
	classNoStmt = "nostmt"
	classHit    = "hit"
	classMiss   = "miss"
)

const cssStyle = `
body { font-family: Menlo, Consolas, monospace; background: #fff; color: #222; margin: 0; padding: 0 0 40px; }
a { color: #06c; text-decoration: none; }
a:hover { text-decoration: underline; }
#total { padding: 10px; font-weight: bold; font-size: 14px; border-bottom: 1px solid #ddd; }
table.files { border-collapse: collapse; margin: 10px; font-size: 13px; }
table.files th, table.files td { padding: 4px 12px; text-align: left; border-bottom: 1px solid #eee; }
table.files td.pct { text-align: right; }
p.err { margin: 0 10px; color: #a00; }
table.cov { border-collapse: collapse; width: 100%; font-size: 12px; }
table.cov td { padding: 0 6px; white-space: pre; vertical-align: top; }
table.cov td.ln { text-align: right; color: #999; user-select: none; width: 1%; }
table.cov td.cnt { text-align: right; color: #555; width: 1%; }
tr.hit { background: #dbf5db; }
tr.miss { background: #fbdcdc; }
tr.nostmt { background: transparent; }
`

const pageHead = `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{.Title}}</title>
<style>` + cssStyle + `</style>
</head>
<body>
`

const pageTail = `</body>
</html>
`

const indexTemplateSrc = pageHead + `<div id="total">Total coverage: {{printf "%.1f" .Pct}}% ` +
	`({{.Covered}}/{{.Stmt}} statements)</div>
<table class="files">
<tr><th>File</th><th>Statements</th><th>Coverage</th></tr>
{{range .Files}}<tr><td><a href="{{.Href}}">{{.Rel}}</a></td><td>{{.Covered}}/{{.Stmt}}</td>` +
	`<td class="pct">{{printf "%.1f" .Pct}}%</td></tr>
{{end}}</table>
` + pageTail

const fileTemplateSrc = pageHead + `<div id="total"><a href="index.html">&larr; all files</a> ` +
	`&mdash; {{.Rel}} ({{printf "%.1f" .Pct}}%)</div>
<table class="cov">
{{range .Rows}}<tr class="{{.Class}}"><td class="ln">{{.Num}}</td><td class="cnt">{{.Count}}</td>` +
	`<td class="src">{{.Src}}</td></tr>
{{end}}</table>
` + pageTail

var (
	errNoModuleDirective = errors.New("no module directive found in go.mod")
	errMissingFlags      = errors.New("-profile and -o are required")
)

type block struct {
	startLine, endLine int
	numStmt, count     int
}

type profile struct {
	rel    string
	blocks []block
}

type lineRow struct {
	Num   int
	Count string
	Class string
	Src   string
}

type filePageData struct {
	Title string
	Rel   string
	Pct   float64
	Rows  []lineRow
}

type fileSummary struct {
	Rel     string
	Href    string
	Stmt    int
	Covered int
	Pct     float64
}

type indexPageData struct {
	Title   string
	Stmt    int
	Covered int
	Pct     float64
	Files   []fileSummary
}

func main() {
	profilePath := flag.String("profile", "", "coverage profile file, as written by 'go test -coverprofile'")
	outDir := flag.String("o", "", "output directory for the HTML report")
	moduleDir := flag.String("moduledir", ".", "directory containing go.mod")

	flag.Parse()

	err := run(*profilePath, *outDir, *moduleDir)
	if err != nil {
		log.Fatalf("covreport: %s", err)
	}
}

func run(profilePath, outDir, moduleDir string) error {
	if profilePath == "" || outDir == "" {
		return errMissingFlags
	}

	modulePath, err := readModulePath(filepath.Join(moduleDir, "go.mod"))
	if err != nil {
		return err
	}

	profiles, err := parseProfile(profilePath)
	if err != nil {
		return err
	}

	err = os.MkdirAll(outDir, 0o750)
	if err != nil {
		return fmt.Errorf("creating %s: %w", outDir, err)
	}

	return writeReport(profiles, modulePath, moduleDir, outDir)
}

func readModulePath(goModPath string) (string, error) {
	//nolint:gosec // goModPath is a build-time flag under our own control, not attacker input
	data, err := os.ReadFile(goModPath)
	if err != nil {
		return "", fmt.Errorf("reading %s: %w", goModPath, err)
	}

	for line := range strings.SplitSeq(string(data), "\n") {
		rest, ok := strings.CutPrefix(line, "module ")
		if ok {
			return strings.TrimSpace(rest), nil
		}
	}

	return "", fmt.Errorf("%w: %s", errNoModuleDirective, goModPath)
}

func parseProfile(path string) ([]profile, error) {
	//nolint:gosec // path is a build-time flag under our own control, not attacker input
	data, err := os.ReadFile(path)
	if err != nil {
		return nil, fmt.Errorf("reading %s: %w", path, err)
	}

	byFile := make(map[string][]block)

	var order []string

	for line := range strings.SplitSeq(string(data), "\n") {
		if line == "" || strings.HasPrefix(line, "mode:") {
			continue
		}

		name, blk, ok := parseProfileLine(line)
		if !ok {
			continue
		}

		_, seen := byFile[name]
		if !seen {
			order = append(order, name)
		}

		byFile[name] = append(byFile[name], blk)
	}

	slices.Sort(order)

	profiles := make([]profile, 0, len(order))

	for _, name := range order {
		blocks := byFile[name]
		slices.SortFunc(blocks, func(a, b block) int { return a.startLine - b.startLine })
		profiles = append(profiles, profile{rel: name, blocks: blocks})
	}

	return profiles, nil
}

// parseProfileLine parses one non-empty, non-mode line of a coverage
// profile: "<file>:<startLine>.<startCol>,<endLine>.<endCol> <numStmt> <count>".
func parseProfileLine(line string) (string, block, bool) {
	var blk block

	colon := strings.LastIndex(line, ":")
	if colon < 0 {
		return "", blk, false
	}

	fields := strings.Fields(line[colon+1:])
	if len(fields) != 3 {
		return "", blk, false
	}

	start, end, ok := strings.Cut(fields[0], ",")
	if !ok {
		return "", blk, false
	}

	startLine, ok := parsePosition(start)
	if !ok {
		return "", blk, false
	}

	endLine, ok := parsePosition(end)
	if !ok {
		return "", blk, false
	}

	numStmt, err := strconv.Atoi(fields[1])
	if err != nil {
		return "", blk, false
	}

	count, err := strconv.Atoi(fields[2])
	if err != nil {
		return "", blk, false
	}

	blk = block{startLine: startLine, endLine: endLine, numStmt: numStmt, count: count}

	return line[:colon], blk, true
}

// parsePosition parses a "<line>.<column>" source position and returns its line.
func parsePosition(pos string) (int, bool) {
	lineStr, colStr, ok := strings.Cut(pos, ".")
	if !ok {
		return 0, false
	}

	line, err := strconv.Atoi(lineStr)
	if err != nil {
		return 0, false
	}

	_, err = strconv.Atoi(colStr)
	if err != nil {
		return 0, false
	}

	return line, true
}

func writeReport(profiles []profile, modulePath, moduleDir, outDir string) error {
	indexTemplate, err := template.New("index").Parse(indexTemplateSrc)
	if err != nil {
		return fmt.Errorf("parsing index template: %w", err)
	}

	fileTemplate, err := template.New("file").Parse(fileTemplateSrc)
	if err != nil {
		return fmt.Errorf("parsing file template: %w", err)
	}

	summaries := make([]fileSummary, 0, len(profiles))

	var totalStmt, totalCovered int

	for _, p := range profiles {
		rel := strings.TrimPrefix(p.rel, modulePath+"/")
		href := pageFileName(rel)

		stmt, covered, err := writeFilePage(
			fileTemplate,
			p,
			rel,
			filepath.Join(moduleDir, rel),
			filepath.Join(outDir, href),
		)
		if err != nil {
			return err
		}

		totalStmt += stmt
		totalCovered += covered
		summaries = append(summaries, fileSummary{
			Rel:     rel,
			Href:    href,
			Stmt:    stmt,
			Covered: covered,
			Pct:     pct(covered, stmt),
		})
	}

	return writeIndexPage(indexTemplate, summaries, totalStmt, totalCovered, filepath.Join(outDir, "index.html"))
}

func writeIndexPage(
	indexTemplate *template.Template,
	files []fileSummary,
	totalStmt, totalCovered int,
	outPath string,
) error {
	out, err := os.Create(outPath) //nolint:gosec // outPath is derived from a build-time flag, not attacker input
	if err != nil {
		return fmt.Errorf("creating %s: %w", outPath, err)
	}
	defer closeAndLog(out)

	data := indexPageData{
		Title:   "Go Coverage Report",
		Stmt:    totalStmt,
		Covered: totalCovered,
		Pct:     pct(totalCovered, totalStmt),
		Files:   files,
	}

	err = indexTemplate.Execute(out, data)
	if err != nil {
		return fmt.Errorf("rendering %s: %w", outPath, err)
	}

	return nil
}

// writeFilePage renders one file's annotated source to outPath and returns
// its total and covered statement counts.
func writeFilePage(fileTemplate *template.Template, p profile, rel, srcPath, outPath string) (int, int, error) {
	//nolint:gosec // srcPath is derived from a build-time flag, not attacker input
	src, err := os.ReadFile(srcPath)
	if err != nil {
		return 0, 0, fmt.Errorf("reading %s: %w", srcPath, err)
	}

	rows, stmt, covered := buildRows(src, p.blocks)

	out, err := os.Create(outPath) //nolint:gosec // outPath is derived from a build-time flag, not attacker input
	if err != nil {
		return 0, 0, fmt.Errorf("creating %s: %w", outPath, err)
	}
	defer closeAndLog(out)

	data := filePageData{
		Title: rel + " - Go Coverage Report",
		Rel:   rel,
		Pct:   pct(covered, stmt),
		Rows:  rows,
	}

	err = fileTemplate.Execute(out, data)
	if err != nil {
		return 0, 0, fmt.Errorf("rendering %s: %w", outPath, err)
	}

	return stmt, covered, nil
}

// buildRows maps each coverage block onto every source line it spans and
// returns one lineRow per source line, plus the file's total/covered
// statement counts.
func buildRows(src []byte, blocks []block) ([]lineRow, int, int) {
	lines := strings.Split(strings.TrimSuffix(string(src), "\n"), "\n")

	hasStmt := make(map[int]bool, len(lines))
	covered := make(map[int]bool, len(lines))
	counts := make(map[int]int, len(lines))

	var totalStmt, coveredStmt int

	for _, blk := range blocks {
		totalStmt += blk.numStmt

		if blk.count > 0 {
			coveredStmt += blk.numStmt
		}

		for ln := blk.startLine; ln <= blk.endLine; ln++ {
			hasStmt[ln] = true

			if blk.count > counts[ln] {
				counts[ln] = blk.count
			}

			if blk.count > 0 {
				covered[ln] = true
			}
		}
	}

	rows := make([]lineRow, 0, len(lines))

	for i, src := range lines {
		ln := i + 1

		row := lineRow{Num: ln, Count: "", Class: classNoStmt, Src: src}
		if hasStmt[ln] {
			row.Count = strconv.Itoa(counts[ln])
			row.Class = classMiss

			if covered[ln] {
				row.Class = classHit
			}
		}

		rows = append(rows, row)
	}

	return rows, totalStmt, coveredStmt
}

// pageFileName turns a package-relative source path into a report-relative
// HTML file name, e.g. "pkg/inet/hostname.go" -> "pkg_inet_hostname.go.html".
func pageFileName(rel string) string {
	return strings.ReplaceAll(rel, "/", "_") + ".html"
}

func pct(covered, total int) float64 {
	if total == 0 {
		return 0
	}

	return 100 * float64(covered) / float64(total)
}

func closeAndLog(f *os.File) {
	err := f.Close()
	if err != nil {
		log.Printf("covreport: closing %s: %s", f.Name(), err)
	}
}
