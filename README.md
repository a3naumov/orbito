# orbito

```sh
cp .env.example .env
```


```sh
make dev   # Development at http://localhost
make prod  # Production at https://localhost
```

Docker Compose provisions the topics defined in [docker/kafka/topics.conf](docker/kafka/topics.conf) before starting the backend.
