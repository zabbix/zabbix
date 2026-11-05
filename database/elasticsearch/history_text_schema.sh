#!/bin/bash

DIR="$(dirname "$0")"
. "$DIR/elasticsearch.sh"

es_put "_index_template/${ES_INDEX_PREFIX}text" << EOF
{
	"index_patterns": ["${ES_INDEX_PREFIX}text", "${ES_INDEX_PREFIX}text-*"],
	"template": {
		"settings": {
			"index": {
				"number_of_replicas": $ES_REPLICAS,
				"number_of_shards": $ES_SHARDS
			}
		},
		"mappings": {
			"properties": {
				"itemid": {
					"type": "long"
				},
				"clock": {
					"format": "epoch_second",
					"type": "date"
				},
				"value": {
					"fields": {
						"analyzed": {
							"index": true,
							"type": "text",
							"analyzer": "standard"
						}
					},
					"index": false,
					"type": "text"
				}
			}
		}
	}
}
EOF

es_create_date_pipeline "${ES_INDEX_PREFIX}text"
