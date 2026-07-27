FROM php:8.2-apache

# PDO MySQL/MariaDB driver
RUN docker-php-ext-install pdo_mysql

# Enable Apache rewrite (clean routing) and set recommended prod ini
RUN a2enmod rewrite \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Harden session cookies a bit
RUN { \
      echo "session.cookie_httponly = 1"; \
      echo "session.use_strict_mode = 1"; \
      echo "expose_php = Off"; \
    } > "$PHP_INI_DIR/conf.d/zz-homelab.ini"

WORKDIR /var/www/html
