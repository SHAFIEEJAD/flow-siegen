# Docker Setup for FLOW Siegen

This guide will help you run the Laravel System using Docker containers.

## Prerequisites

- Docker installed on your system
- Docker Compose (optional, for easier setup)

## Quick Start with Docker Compose

1. **Copy the example docker-compose file:**
   ```bash
   cp docker-compose.example.yml docker-compose.yml
   ```

2. **Copy and configure your environment file:**
   ```bash
   cp .env.example .env
   ```

3. **Update the `.env` file with Docker MySQL settings:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=restaurant
   DB_USERNAME=root
   DB_PASSWORD=secret
   ```

4. **Start the containers:**
   ```bash
   docker-compose up -d
   ```

5. **Run Laravel setup commands:**
   ```bash
   # Generate application key
   docker-compose exec app php artisan key:generate

   # Run migrations
   docker-compose exec app php artisan migrate

   # Run seeders (optional)
   docker-compose exec app php artisan db:seed
   ```

6. **Access the application:**
   Open your browser and visit `http://localhost:8000`

## Manual Docker Setup

### Build the Docker Image

```bash
docker build -t laravel-restaurant-app .
```

### Run MySQL Container (Separate)

```bash
docker run -d \
  --name mysql-restaurant \
  -e MYSQL_ROOT_PASSWORD=secret \
  -e MYSQL_DATABASE=restaurant \
  -e MYSQL_USER=laravel \
  -e MYSQL_PASSWORD=laravel_password \
  -p 3306:3306 \
  mysql:8.0
```

### Run Laravel Application Container

```bash
docker run -d \
  --name laravel-restaurant-app \
  --link mysql-restaurant:mysql \
  -p 8000:80 \
  -e DB_CONNECTION=mysql \
  -e DB_HOST=mysql \
  -e DB_PORT=3306 \
  -e DB_DATABASE=restaurant \
  -e DB_USERNAME=root \
  -e DB_PASSWORD=secret \
  -v $(pwd)/.env:/var/www/html/.env \
  laravel-restaurant-app
```

### Run Laravel Commands

```bash
# Generate application key
docker exec laravel-restaurant-app php artisan key:generate

# Run migrations
docker exec laravel-restaurant-app php artisan migrate

# Run seeders
docker exec laravel-restaurant-app php artisan db:seed
```

## Docker Image Details

The Dockerfile includes:
- PHP 8.2 with Apache web server
- Required PHP extensions for Laravel (pdo_mysql, mbstring, exif, pcntl, bcmath, gd, zip)
- Composer for dependency management
- Proper file permissions for Laravel storage and cache directories
- Apache configuration to serve from Laravel's public directory
- mod_rewrite enabled for clean URLs

## Environment Variables

You can customize the application by setting these environment variables:

- `APP_ENV` - Application environment (local, production)
- `APP_DEBUG` - Debug mode (true, false)
- `DB_CONNECTION` - Database driver (mysql)
- `DB_HOST` - Database host (use container name if using docker-compose)
- `DB_PORT` - Database port (default: 3306)
- `DB_DATABASE` - Database name
- `DB_USERNAME` - Database username
- `DB_PASSWORD` - Database password

## Volumes

For data persistence, consider mounting these volumes:

- `./storage:/var/www/html/storage` - Laravel storage directory
- `./.env:/var/www/html/.env` - Environment configuration file

## Networking

When using Docker Compose, containers communicate via the `restaurant-network` bridge network. The Laravel app can connect to MySQL using the service name `mysql` as the hostname.

## Troubleshooting

### Permission Issues

If you encounter permission issues with storage or cache directories:

```bash
docker exec laravel-restaurant-app chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
docker exec laravel-restaurant-app chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
```

### Database Connection Issues

Ensure the MySQL container is running and accessible:

```bash
docker ps
docker logs mysql-restaurant
```

### View Laravel Logs

```bash
docker exec laravel-restaurant-app tail -f /var/www/html/storage/logs/laravel.log
```

## Stopping the Application

### With Docker Compose:
```bash
docker-compose down
```

### Manual:
```bash
docker stop laravel-restaurant-app mysql-restaurant
docker rm laravel-restaurant-app mysql-restaurant
```

## Production Considerations

For production deployment:

1. Use environment-specific `.env` files
2. Set `APP_DEBUG=false` and `APP_ENV=production`
3. Use Docker secrets for sensitive data
4. Implement proper backup strategies for the MySQL volume
5. Consider using a reverse proxy (nginx) in front of the application
6. Set up proper SSL/TLS certificates
7. Implement log rotation and monitoring
