#!/bin/bash

echo "Starting ATM..."

if ! docker info > /dev/null 2>&1; then
    echo "Docker is not running. Please start Docker and try again."
    exit 1
fi

if [ ! -f ".env" ]; then
    cp .env.example .env
fi

docker compose up --build -d

echo "ATM is ready!"
echo "Access the application at: http://localhost:${NGINX_PORT:-8081}"
echo ""
echo "To run the tests: docker compose run --rm tests"
echo "To stop the application: docker compose down"
