# PHP Dockerfile
FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    wget \
    git \
    zip \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libxml2-dev \
    oniguruma-dev \
    icu-dev \
    postgresql-dev \
    sqlite-dev \
    libffi-dev

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
    gd \
    pdo_mysql \
    mysqli \
    pdo_pgsql \
    pdo_sqlite \
    bcmath \
    calendar \
    ctype \
    curl \
    dom \
    fileinfo \
    filter \
    ftp \
    hash \
    iconv \
    intl \
    json \
    mbstring \
    openssl \
    pcre \
    session \
    simplexml \
    sockets \
    sodium \
    spl \
    tokenizer \
    xml \
    xmlreader \
    xmlwriter \
    zip \
    exif \
    opcache

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy PHP ini configuration
COPY php.ini /usr/local/etc/php/php.ini

# Copy supervisord configuration
COPY supervisord.conf /etc/supervisord.conf

# Create log directories
RUN mkdir -p /var/log/supervisor

# Set permissions
RUN chown -R www-data:www-data /var/www/html

# Expose port
EXPOSE 9000

# Start supervisord
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]