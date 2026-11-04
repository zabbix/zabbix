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

# settings and mappings shared by the json index and the daily json-YYYY-MM-DD indexes, longer values than
# ignore_above are not indexed, otherwise Lucene would reject the document if a value exceeds its term length limit
# of 32766 bytes, 8191 characters take at most 32764 bytes in UTF-8
cat << EOF | curl "${ES_CURL_OPTS[@]}" -w '\n' -X PUT "$ES_URL/_component_template/${ES_INDEX_PREFIX}json" --data-binary @-
{
	"template": {
		"settings": {
			"index": {
				"number_of_replicas": $ES_REPLICAS,
				"number_of_shards": $ES_SHARDS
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
					"type": "flattened",
					"ignore_above": 8191
				},
				"value_raw": {
					"type": "keyword",
					"ignore_above": 8191
				}
			}
		}
	}
}
EOF

# without date index the server writes the values to the json index, they are parsed by its default pipeline,
# the template must be created before the daily one, it replaces the template created by earlier versions of
# this script that matched the daily indexes as well
cat << EOF | curl "${ES_CURL_OPTS[@]}" -w '\n' -X PUT "$ES_URL/_index_template/${ES_INDEX_PREFIX}json" --data-binary @-
{
	"index_patterns": ["${ES_INDEX_PREFIX}json"],
	"composed_of": ["${ES_INDEX_PREFIX}json"],
	"template": {
		"settings": {
			"index": {
				"default_pipeline": "${ES_INDEX_PREFIX}json-parse"
			}
		}
	}
}
EOF

# with date index the values are parsed by json-pipeline before routing them to the daily indexes, so they have
# no default pipeline, as Elasticsearch runs the default pipeline of the target index after routing
cat << EOF | curl "${ES_CURL_OPTS[@]}" -w '\n' -X PUT "$ES_URL/_index_template/${ES_INDEX_PREFIX}json-daily" --data-binary @-
{
	"index_patterns": ["${ES_INDEX_PREFIX}json-*"],
	"composed_of": ["${ES_INDEX_PREFIX}json"],
	"template": {
		"settings": {
			"index": {
				"default_pipeline": "_none"
			}
		}
	}
}
EOF

# the pipeline sent by the server with date index replaces the default pipeline of the json index, it parses
# the values and routes them to the daily indexes
es_create_date_pipeline "${ES_INDEX_PREFIX}json" "
		{
			\"pipeline\": {
				\"name\": \"${ES_INDEX_PREFIX}json-parse\"
			}
		}"
