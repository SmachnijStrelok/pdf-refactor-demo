# FIDELITY NOTE
# -------------
# Synthesised from the BEFORE-state Dockerfile excerpt at
# docs/pdf-refactor-anonymized/source-snapshots/before/docker/php-Dockerfile.excerpt.
# The smell preserved: `apt-get install -y wkhtmltopdf xvfb` runs on the
# same image that runs PHP-FPM. The PHP container is expected to render
# PDFs locally via the wkhtmltopdf binary. This is smell #9 in
# analysis/legacy-smells.md.

FROM php:8.3-fpm-bookworm AS base

# PHP extensions required by Symfony / Doctrine / Twig
RUN apt-get update && apt-get install -y \
    git \
    libicu-dev \
    libxml2-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install intl mbstring pdo_mysql xml zip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
RUN echo "$(curl -sS https://composer.github.io/installer.sig) -" > composer-setup.php.sig \
    && curl -sS https://getcomposer.org/download/2.6.6/composer.phar -o composer.phar \
    && php composer.phar --version \
    && chmod +x composer.phar \
    && mv composer.phar /usr/local/bin/composer

# Install additional utilities
RUN apt-get update && apt-get install -y \
    wkhtmltopdf xvfb \
    && rm -rf /var/lib/apt/lists/*

COPY infra/docker/php/php-fpm.ini "$PHP_INI_DIR/php.ini"
COPY infra/docker/php/www.conf /usr/local/etc/php-fpm.d

WORKDIR /app
CMD ["/usr/local/sbin/php-fpm", "-F"]
EXPOSE 9000

FROM base AS dev
# Dev stage — same image, kept for parity with the BEFORE state's
# multi-stage Dockerfile (`dev`, `ci`).
