# The version that production (RDS) runs, so that tests run against the same database. Update the
# version and digest together, when production's changes.
FROM mariadb:11.4.10@sha256:3b4dfcc32247eb07adbebec0793afae2a8eafa6860ec523ee56af4d3dec42f7f

# "When a container is started for the first time, a new database with the specified name
# will be created and initialized with the provided configuration variables. Furthermore,
# it will execute files with extensions .sh, .sql and .sql.gz that are found in
# /docker-entrypoint-initdb.d. Files will be executed in alphabetical order."
#       -- from https://hub.docker.com/_/mariadb/#initializing-a-fresh-instance
ADD *.sql /docker-entrypoint-initdb.d

ENV MARIADB_ROOT_PASSWORD=password
ENV MARIADB_DATABASE=richmondsunlight
ENV MARIADB_USER=ricsun
ENV MARIADB_PASSWORD=password

# Upgrade the system tables of a database made by an earlier version (as on a developer's existing
# Docker volume), when the server starts.
ENV MARIADB_AUTO_UPGRADE=1

EXPOSE 3306

CMD ["mariadbd"]
