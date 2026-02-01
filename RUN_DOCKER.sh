#!/bin/bash
# Docker Run Script for Linux/Mac
# Complete guide for running the application

echo "========================================"
echo "Web GPT - Docker Setup"
echo "========================================"
echo ""

# Check if Docker is running
echo "[1/6] Checking Docker..."
if ! docker info > /dev/null 2>&1; then
    echo "[ERROR] Docker is not running!"
    echo "Please start Docker and try again."
    exit 1
fi
echo "[OK] Docker is running"
echo ""

# Check if containers are already running
echo "[2/6] Checking existing containers..."
if docker-compose ps | grep -q "Up"; then
    echo "[INFO] Containers are already running"
    echo ""
    echo "Current status:"
    docker-compose ps
    echo ""
    read -p "Do you want to restart containers? (y/n) " -n 1 -r
    echo ""
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        echo "Stopping existing containers..."
        docker-compose down
        echo ""
    else
        echo "Keeping existing containers running."
        exit 0
    fi
fi

# Build and start containers
echo "[3/6] Building and starting containers..."
if ! docker-compose up -d --build; then
    echo "[ERROR] Failed to start containers"
    exit 1
fi
echo "[OK] Containers started"
echo ""

# Wait for database
echo "[4/6] Waiting for database to initialize..."
echo "This may take 30-60 seconds..."
sleep 5

# Check database status
echo "Checking database status..."
while ! docker-compose exec -T db mysqladmin ping -h localhost -u root -proot_password > /dev/null 2>&1; do
    echo "Still waiting for database..."
    sleep 5
done
echo "[OK] Database is ready"
echo ""

# Show status
echo "[5/6] Container Status:"
docker-compose ps
echo ""

# Show access information
echo "[6/6] Access Information:"
echo "========================================"
echo "Web Application: http://localhost:8080"
echo "phpMyAdmin:      http://localhost:8081"
echo ""
echo "Database Credentials:"
echo "  Host: localhost:3306"
echo "  Database: chatgpt_webapp"
echo "  Root User: root"
echo "  Root Password: root_password"
echo "  App User: chatgpt_user"
echo "  App Password: chatgpt_password"
echo "========================================"
echo ""

# Open browser (if possible)
echo "Opening browser..."
sleep 2
if command -v xdg-open > /dev/null; then
    xdg-open http://localhost:8080
elif command -v open > /dev/null; then
    open http://localhost:8080
fi
echo ""

# Show useful commands
echo "Useful Commands:"
echo "  View logs:        docker-compose logs -f"
echo "  Stop containers:  docker-compose down"
echo "  Restart:          docker-compose restart"
echo "  Database CLI:     docker-compose exec db mysql -u root -proot_password chatgpt_webapp"
echo ""

echo "Setup complete!"
