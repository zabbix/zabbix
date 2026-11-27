display_help()
{
	echo "Arguments:"
	printf "  %-16s %s\n" "-s|--server" "Elasticsearch URL ($ES_URL)"
	printf "  %-16s %s\n" "-d|--db" "Prefix of index, template and pipeline names ($ES_DB),"
	printf "  %-16s %s\n" "" "the same as db in HistoryProvider and HISTORY_PROVIDERS"
	printf "  %-16s %s\n" "-S|--shards" "Number of primary shards ($ES_SHARDS)"
	printf "  %-16s %s\n" "-r|--replicas" "Number of replicas ($ES_REPLICAS)"
	printf "  %-16s %s\n" "-n|--dry-run" "Print the requests instead of sending them"
	printf "  %-16s %s\n" "-h|--help" "Help message"
	echo ""
	echo "Example:"
	echo "  ${ES_SCRIPT:-$0} -s http://localhost:9200 -d zabbix_"
	echo ""
	echo "See README for server and frontend configuration."

	exit 2
}

ES_URL=http://localhost:9200

# prefix of index, template and pipeline names, the same as the server option db
ES_DB=""

ES_SHARDS=1
ES_REPLICAS=1

ES_DRY_RUN=""

if [ $# -eq 0 ]; then
	display_help
fi

# option values cannot start with '-', otherwise a missing value would silently consume the next option,
# Elasticsearch names cannot start with '-' either
es_check_option_value()
{
	if [ $# -lt 2 ] || [[ $2 == -* ]]; then
		echo "Option $1 requires a value"
		exit 1
	fi
}

while [ $# -gt 0 ]; do
	case $1 in
	-s|--server)
		es_check_option_value "$@"
		shift
		ES_URL=$1
		;;
	-d|--db)
		es_check_option_value "$@"
		shift
		ES_DB=$1
		;;
	-S|--shards)
		es_check_option_value "$@"
		shift
		ES_SHARDS=$1
		;;
	-r|--replicas)
		es_check_option_value "$@"
		shift
		ES_REPLICAS=$1
		;;
	-n|--dry-run)
		ES_DRY_RUN=1
		;;
	-h|--help)
		display_help
		;;
	*)
		display_help
		;;
	esac

	shift
done

if [ -z "$ES_DRY_RUN" ] && ! curl --version > /dev/null 2>&1; then
	echo "This script requires curl command utility"
	exit 1
fi

if ! [[ $ES_SHARDS =~ ^[1-9][0-9]*$ ]]; then
	echo "Number of shards must be a positive integer"
	exit 1
fi

if ! [[ $ES_REPLICAS =~ ^[0-9]+$ ]]; then
	echo "Number of replicas must be a non-negative integer"
	exit 1
fi

# split URL into scheme, userinfo, host (possibly bracketed IPv6), port and the rest
ES_URL_REGEX='^([A-Za-z][A-Za-z0-9+.-]*://)?([^/?#@]*@)?(\[[^]/]*\]|[^]/?#:[]*)(:[0-9]*)?(.*)$'

if [[ $ES_URL =~ $ES_URL_REGEX ]] && [ -z "${BASH_REMATCH[4]}" ]; then
	ES_URL="${BASH_REMATCH[1]}${BASH_REMATCH[2]}${BASH_REMATCH[3]}:9200${BASH_REMATCH[5]}"
fi

ES_URL=${ES_URL%/}

# same names as the server uses with the db option, <db><index>
ES_INDEX_PREFIX=$ES_DB

ES_CURL_OPTS=( -H 'Content-Type: application/json' )

# sends the request and exits on failure, curl exits with 0 on HTTP errors, so the status code is checked
# explicitly instead of using --fail-with-body that is not supported by older curl versions
es_put()
{
	local response status

	if [ -n "$ES_DRY_RUN" ]; then
		echo "PUT $1"
		cat
		echo
		return
	fi

	if ! response=$(curl -sS "${ES_CURL_OPTS[@]}" -w '\n%{http_code}' -X PUT "$ES_URL/$1" --data-binary @-); then
		echo "Failed to send request PUT $ES_URL/$1" >&2
		exit 1
	fi

	status=${response##*$'\n'}
	echo "PUT $ES_URL/$1"
	echo "${response%$'\n'*}"

	case $status in
	2??)
		;;
	*)
		echo "Request PUT $ES_URL/$1 failed with HTTP status $status" >&2
		exit 1
		;;
	esac
}

# creates $1-pipeline storing values sent to <index> in daily <index>-YYYY-MM-DD indexes, the server sends
# them through it with the server option date_index=1, $2 is an optional processor executed before routing
es_create_date_pipeline()
{
	es_put "_ingest/pipeline/$1-pipeline" << EOF
{
	"processors": [${2:+$2,}
		{
			"date_index_name": {
				"field": "clock",
				"date_formats": ["UNIX"],
				"index_name_prefix": "$1-",
				"date_rounding": "d"
			}
		}
	]
}
EOF
}
