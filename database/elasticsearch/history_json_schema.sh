#!/bin/bash

DIR="$(dirname "$0")"
. "$DIR/elasticsearch.sh"

# parses value into value_parsed, the value is stored in value_raw instead when it is not a JSON object,
# because the flattened field type rejects scalars and arrays
cat << EOF | curl "${ES_CURL_OPTS[@]}" -w '\n' -X PUT "$ES_URL/_ingest/pipeline/${ES_INDEX_PREFIX}json-parse" --data-binary @-
{
	"processors": [
		{
			"json": {
				"field": "value",
				"target_field": "value_parsed",
				"ignore_failure": true
			}
		},
		{
			"remove": {
				"if": "ctx.value_parsed != null && !(ctx.value_parsed instanceof Map)",
				"field": "value_parsed"
			}
		},
		{
			"set": {
				"if": "ctx.value_parsed == null",
				"field": "value_raw",
				"value": "{{{ value }}}"
			}
		}
	],
	"on_failure": [
		{
			"set": {
				"field": "value_raw",
				"value": "{{{ value }}}"
			}
		}
	]
}
EOF

cat << EOF | curl "${ES_CURL_OPTS[@]}" -w '\n' -X PUT "$ES_URL/_index_template/${ES_INDEX_PREFIX}json" --data-binary @-
{
	"index_patterns": ["${ES_INDEX_PREFIX}json", "${ES_INDEX_PREFIX}json-*"],
	"template": {
		"settings": {
			"index": {
				"number_of_replicas": $ES_REPLICAS,
				"number_of_shards": $ES_SHARDS,
				"default_pipeline": "${ES_INDEX_PREFIX}json-parse"
			}
		},
		"mappings": {
			"dynamic": false,
			"properties": {
				"itemid": {
					"type": "long"
				},
				"clock": {
					"type": "date",
					"format": "epoch_second"
				},
				"ns": {
					"type": "long"
				},
				"value_parsed": {
					"type": "flattened"
				},
				"value_raw": {
					"type": "keyword",
					"ignore_above": 1000000
				}
			}
		}
	}
}
EOF

# the pipeline sent by the server with date index replaces the default pipeline, so it parses the value as well,
# parsing again is harmless when Elasticsearch runs the default pipeline of the daily index after routing
es_create_date_pipeline "${ES_INDEX_PREFIX}json" "
		{
			\"pipeline\": {
				\"name\": \"${ES_INDEX_PREFIX}json-parse\"
			}
		}"
