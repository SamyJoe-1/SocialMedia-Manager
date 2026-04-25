#!/bin/bash
# =============================================================
# Social Manager — Production Deployment Script
# Run on VPS after cloning the repository
# =============================================================

set -e

echo "=== Social Manager Deployment ==="

# 1. Install PHP dependencies
composer install --no-dev --optimize-autoloader

# 2. Install and build frontend assets
npm install
npm run build

# 3. Generate app key if not set
php artisan key:generate --force

# 4. Run database migrations
php artisan migrate --force

# 5. Seed database (features + admin user)
php artisan db:seed --force

# 6. Link storage
php artisan storage:link

# 7. Cache config, routes, views for performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 8. Set permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

echo "=== Deployment complete! ==="
echo ""
echo "Next steps:"
echo "  1. Copy deploy/nginx.conf to /etc/nginx/sites-available/social-manager"
echo "  2. ln -s /etc/nginx/sites-available/social-manager /etc/nginx/sites-enabled/"
echo "  3. Copy deploy/supervisor.conf to /etc/supervisor/conf.d/social-manager.conf"
echo "  4. sudo supervisorctl reread && sudo supervisorctl update"
echo "  5. sudo nginx -t && sudo systemctl reload nginx"
echo "  6. Set up SSL: sudo certbot --nginx -d yourdomain.com"
echo "  7. Configure .env with real credentials"
echo "  8. Import N8N workflows from n8n/ directory"
