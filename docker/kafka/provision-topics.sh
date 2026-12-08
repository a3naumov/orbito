#!/bin/sh

set -eu

brokers=${KAFKA_BROKERS-kafka:9092}
prefix=${KAFKA_TOPIC_PREFIX-orbito.queue.}
topics_file=/opt/kafka/setup/topics.conf
topics_ready=/tmp/kafka-topics-ready

rm -f "$topics_ready"

while read -r suffix partitions replicas retention_ms retention_bytes extra || [ -n "$suffix" ]; do
    case "$suffix" in
        ''|\#*) continue ;;
    esac

    if [ -z "$retention_bytes" ] || [ -n "$extra" ]; then
        printf '%s: expected five fields for topic suffix "%s"\n' "$topics_file" "$suffix" >&2
        exit 1
    fi

    /opt/kafka/bin/kafka-topics.sh --bootstrap-server "$brokers" \
        --create --if-not-exists --topic="${prefix}${suffix}" \
        --partitions "$partitions" --replication-factor "$replicas" \
        --config "retention.ms=$retention_ms" --config "retention.bytes=$retention_bytes" < /dev/null
done < "$topics_file"

touch "$topics_ready"
