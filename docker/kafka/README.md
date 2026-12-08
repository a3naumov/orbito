# Kafka topic provisioning

The Kafka container provisions topics from [topics.conf](topics.conf) when Docker Compose starts it. Set `KAFKA_TOPIC_PREFIX` in the project-root `.env` to change the prefix for both Kafka provisioning and the backend.

Recreate the Kafka container through Compose to create newly listed topics or retry a failed provisioning hook.
