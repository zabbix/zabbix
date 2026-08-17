// covreport renders a Go coverage profile (as produced by
// `go test -coverprofile`) into a self-contained HTML report with line
// numbers, per-line hit counts and hit/miss row coloring, plus an overall
// total - none of which `go tool cover -html` provides.
package main

import (
	"bufio"
	"flag"
	"fmt"
	"html"
	"log"
	"os"
	"path/filepath"
	"regexp"
	"sort"
	"strconv"
	"strings"
)

type block struct {
	startLine, endLine int
	numStmt, count     int
}

type fileProfile struct {
	name   string // e.g. golang.zabbix.com/agent2/cmd/mock_server/mock_server.go
	blocks []block
}

type lineInfo struct {
	hasStmt bool
	covered bool
	count   int
}

var blockRe = regexp.MustCompile(`^(\d+)\.\d+,(\d+)\.\d+ (\d+) (\d+)$`)

func main() {
	profilePath := flag.String("profile", "", "coverage profile file, as written by 'go test -coverprofile'")
	outPath := flag.String("o", "", "output HTML file path")
	moduleDir := flag.String("moduledir", ".", "directory containing go.mod")
	flag.Parse()

	if *profilePath == "" || *outPath == "" {
		log.Fatal("covreport: -profile and -o are required")
	}

	modulePath, err := readModulePath(filepath.Join(*moduleDir, "go.mod"))
	if err != nil {
		log.Fatalf("covreport: %v", err)
	}

	files, err := parseProfile(*profilePath)
	if err != nil {
		log.Fatalf("covreport: %v", err)
	}

	out, err := os.Create(*outPath)
	if err != nil {
		log.Fatalf("covreport: %v", err)
	}
	defer out.Close()

	w := bufio.NewWriter(out)
	defer w.Flush()

	writeReport(w, files, modulePath, *moduleDir)
}

func readModulePath(goModPath string) (string, error) {
	data, err := os.ReadFile(goModPath)
	if err != nil {
		return "", err
	}
	for _, line := range strings.Split(string(data), "\n") {
		if rest, ok := strings.CutPrefix(line, "module "); ok {
			return strings.TrimSpace(rest), nil
		}
	}
	return "", fmt.Errorf("no module directive in %s", goModPath)
}

func parseProfile(path string) ([]fileProfile, error) {
	f, err := os.Open(path)
	if err != nil {
		return nil, err
	}
	defer f.Close()

	byFile := map[string][]block{}
	var order []string

	sc := bufio.NewScanner(f)
	sc.Buffer(make([]byte, 64*1024), 10*1024*1024)
	for sc.Scan() {
		line := sc.Text()
		if line == "" || strings.HasPrefix(line, "mode:") {
			continue
		}

		colon := strings.LastIndex(line, ":")
		if colon < 0 {
			continue
		}
		name := line[:colon]

		m := blockRe.FindStringSubmatch(line[colon+1:])
		if m == nil {
			continue
		}
		startLine, _ := strconv.Atoi(m[1])
		endLine, _ := strconv.Atoi(m[2])
		numStmt, _ := strconv.Atoi(m[3])
		count, _ := strconv.Atoi(m[4])

		if _, ok := byFile[name]; !ok {
			order = append(order, name)
		}
		byFile[name] = append(byFile[name], block{startLine, endLine, numStmt, count})
	}
	if err := sc.Err(); err != nil {
		return nil, err
	}

	sort.Strings(order)
	files := make([]fileProfile, 0, len(order))
	for _, name := range order {
		blocks := byFile[name]
		sort.Slice(blocks, func(i, j int) bool { return blocks[i].startLine < blocks[j].startLine })
		files = append(files, fileProfile{name: name, blocks: blocks})
	}
	return files, nil
}

func writeReport(w *bufio.Writer, files []fileProfile, modulePath, moduleDir string) {
	fmt.Fprint(w, htmlHead)

	var totalStmt, coveredStmt int
	var bodies []string
	for _, f := range files {
		body, stmt, covered := renderFile(f, modulePath, moduleDir)
		bodies = append(bodies, body)
		totalStmt += stmt
		coveredStmt += covered
	}

	pct := 0.0
	if totalStmt > 0 {
		pct = 100 * float64(coveredStmt) / float64(totalStmt)
	}
	fmt.Fprintf(w, "<div id=\"total\">Total coverage: %.1f%% (%d/%d statements)</div>\n", pct, coveredStmt, totalStmt)

	for _, body := range bodies {
		w.WriteString(body)
	}

	fmt.Fprint(w, htmlTail)
}

// renderFile returns the HTML for one file plus its total/covered statement counts.
func renderFile(f fileProfile, modulePath, moduleDir string) (string, int, int) {
	var b strings.Builder

	rel := strings.TrimPrefix(f.name, modulePath+"/")
	data, err := os.ReadFile(filepath.Join(moduleDir, rel))
	if err != nil {
		fmt.Fprintf(&b, "<h2>%s</h2><p class=\"err\">could not read source: %s</p>\n",
			html.EscapeString(rel), html.EscapeString(err.Error()))
		return b.String(), 0, 0
	}

	lines := strings.Split(strings.TrimSuffix(string(data), "\n"), "\n")
	li := make([]lineInfo, len(lines)+2)

	var totalStmt, coveredStmt int
	for _, blk := range f.blocks {
		totalStmt += blk.numStmt
		if blk.count > 0 {
			coveredStmt += blk.numStmt
		}
		for ln := blk.startLine; ln <= blk.endLine && ln < len(li); ln++ {
			li[ln].hasStmt = true
			if blk.count > li[ln].count {
				li[ln].count = blk.count
			}
			if blk.count > 0 {
				li[ln].covered = true
			}
		}
	}

	pct := 0.0
	if totalStmt > 0 {
		pct = 100 * float64(coveredStmt) / float64(totalStmt)
	}
	fmt.Fprintf(&b, "<h2>%s <span class=\"pct\">(%.1f%%)</span></h2>\n", html.EscapeString(rel), pct)
	b.WriteString("<table class=\"cov\">\n")
	for i, line := range lines {
		ln := i + 1
		info := li[ln]
		class := "nostmt"
		count := ""
		if info.hasStmt {
			count = strconv.Itoa(info.count)
			if info.covered {
				class = "hit"
			} else {
				class = "miss"
			}
		}
		fmt.Fprintf(&b, "<tr class=\"%s\"><td class=\"ln\">%d</td><td class=\"cnt\">%s</td><td class=\"src\">%s</td></tr>\n",
			class, ln, count, html.EscapeString(line))
	}
	b.WriteString("</table>\n")

	return b.String(), totalStmt, coveredStmt
}

const htmlHead = `<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Go Coverage Report</title>
<style>
body { font-family: Menlo, Consolas, monospace; background: #ffffff; color: #222; margin: 0; padding: 0 0 40px; }
#total { padding: 10px; font-weight: bold; font-size: 14px; border-bottom: 1px solid #ddd; }
h2 { margin: 20px 10px 4px; font-size: 13px; }
h2 .pct { color: #777; font-weight: normal; }
p.err { margin: 0 10px; color: #a00; }
table.cov { border-collapse: collapse; width: 100%; font-size: 12px; }
table.cov td { padding: 0 6px; white-space: pre; vertical-align: top; }
table.cov td.ln { text-align: right; color: #999; user-select: none; width: 1%; }
table.cov td.cnt { text-align: right; color: #555; width: 1%; }
tr.hit { background: #dbf5db; }
tr.miss { background: #fbdcdc; }
tr.nostmt { background: transparent; }
</style>
</head>
<body>
`

const htmlTail = `</body>
</html>
`
