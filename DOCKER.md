# Docker Setup for FLOW Siegen

This setup runs the FLOW Siegen Laravel application locally using Docker.

Local development includes:

- Laravel app container
- PostgreSQL database with pgvector
- pgAdmin for database inspection
- Vite dev server for frontend hot reload

Production deployment on Dokploy should usually run only the application container and connect to an external PostgreSQL database.

---

## Prerequisites

- Docker
- Docker Compose

---

## Local Quick Start

Create the Laravel project files, then add:

- `Dockerfile`
- `docker-compose.yml`
- `docker-entrypoint.dev.sh`
- `docker-entrypoint.sh`
- `.env.docker`

Start the system:

```bash
docker compose up --build