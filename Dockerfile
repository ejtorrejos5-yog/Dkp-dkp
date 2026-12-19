FROM php:8.2-apache

# Install CA certificates (required for TLS to TiDB Cloud / cloud MySQL), PDO MySQL, MySQLi, and built-in MariaDB fallback
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates mariadb-server \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy project files into container
COPY . /var/www/html/

# Set proper permissions for Apache and entrypoint
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && chmod +x /var/www/html/docker-entrypoint.sh

# Configure Apache VirtualHost
RUN echo '<VirtualHost *:${PORT:-80}>\n\
    DocumentRoot /var/www/html\n\
    <Directory /var/www/html>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

EXPOSE 80

CMD ["/var/www/html/docker-entrypoint.sh"]
