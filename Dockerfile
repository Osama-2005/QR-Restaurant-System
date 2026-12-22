# Image of the web application: Apache + PHP 8.2, running as a non-root user.

# Stage 1: Build PHP environment
FROM php:8.2-apache AS base

# The base image can be older than Debian's latest security fixes, so "upgrade"
# installs them (see docs/security-findings.md). Then add the PHP database extensions.
RUN apt-get update && apt-get upgrade -y \
    && docker-php-ext-install pdo_mysql mysqli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Stage 2: Configure application
FROM base AS production

# Only the public/ folder is reachable from the browser
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# Point Apache to the document root
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" \
    /etc/apache2/sites-available/*.conf \
    && sed -ri -e "s!/var/www/!${APACHE_DOCUMENT_ROOT}!g" \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

# Listen on 8080, because a non-root user cannot open port 80
RUN sed -ri -e 's!^Listen 80$!Listen 8080!' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:8080>!' \
    /etc/apache2/sites-available/000-default.conf

# Enable Apache rewrite module
RUN a2enmod rewrite

# Copy project files
WORKDIR /var/www/html
COPY --chown=www-data:www-data . .

# Do not run the web server as root
USER www-data

EXPOSE 8080
