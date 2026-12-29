# JP News Daily (jpnewsdaily.com) - Production WordPress Docker Image for Render Free Hobby Plan
FROM wordpress:php8.2-apache

# Install utility tools needed for WP-CLI and plugin extraction
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    unzip \
    less \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite and mod_headers
RUN a2enmod rewrite headers expires

# Install WP-CLI
RUN curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o /usr/local/bin/wp \
    && chmod +x /usr/local/bin/wp

# Bundle official WordPress Performance Team SQLite Database Integration plugin
# (Enables zero-config out-of-the-box boot on Render Free Hobby when WORDPRESS_DB_HOST is not set)
RUN mkdir -p /usr/src/sqlite-database-integration \
    && curl -fsSL https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip -o /tmp/sqlite-plugin.zip \
    && unzip -q /tmp/sqlite-plugin.zip -d /usr/src/ \
    && rm -f /tmp/sqlite-plugin.zip

# Bundle official Yoast SEO plugin and verify the main plugin file is present
RUN mkdir -p /usr/src/wordpress-seo \
    && curl -fsSL https://downloads.wordpress.org/plugin/wordpress-seo.latest-stable.zip -o /tmp/wordpress-seo.zip \
    && unzip -q /tmp/wordpress-seo.zip -d /usr/src/ \
    && rm -f /tmp/wordpress-seo.zip \
    && test -f /usr/src/wordpress-seo/wp-seo.php

# Pre-download official Japanese (ja) WordPress core language pack during build for fast boot.
# The versioned URL is required: /translation/core/latest/ja.zip returns 404.
RUN mkdir -p /usr/src/wordpress/wp-content/languages \
    && WP_VER="$(php -r 'include "/usr/src/wordpress/wp-includes/version.php"; echo $wp_version;')" \
    && WP_BRANCH="$(php -r 'include "/usr/src/wordpress/wp-includes/version.php"; echo implode(".", array_slice(explode(".", $wp_version), 0, 2));')" \
    && ( curl -fsSL "https://downloads.wordpress.org/translation/core/${WP_VER}/ja.zip" -o /tmp/wp-ja.zip \
         || curl -fsSL "https://downloads.wordpress.org/translation/core/${WP_BRANCH}/ja.zip" -o /tmp/wp-ja.zip ) \
    && unzip -q -o /tmp/wp-ja.zip -d /usr/src/wordpress/wp-content/languages \
    && rm -f /tmp/wp-ja.zip \
    && test -f /usr/src/wordpress/wp-content/languages/ja.mo

# Copy custom Japanese News theme into image staging directory
COPY wp-content/themes/jpnewsdaily /usr/src/jpnewsdaily-theme

# Copy lightweight full-page cache drop-in, invalidation mu-plugin, and durable uploads
COPY wp-content/advanced-cache.php /usr/src/jpnd-cache/advanced-cache.php
COPY wp-content/mu-plugins/jpnd-page-cache.php /usr/src/jpnd-cache/jpnd-page-cache.php
COPY bundled-uploads /usr/src/jpnd-uploads

# Copy entrypoint and idempotent Japanese content seeder
COPY docker-entrypoint-wp.sh /usr/local/bin/docker-entrypoint-wp.sh
COPY seed-content.php /usr/local/bin/seed-content.php
RUN chmod +x /usr/local/bin/docker-entrypoint-wp.sh

# Apache ServerName to suppress startup warning & PHP upload/memory tuning
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && { \
        echo "upload_max_filesize = 32M"; \
        echo "post_max_size = 32M"; \
        echo "memory_limit = 256M"; \
        echo "max_execution_time = 120"; \
        echo "date.timezone = Asia/Tokyo"; \
    } > /usr/local/etc/php/conf.d/jpnewsdaily.ini

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint-wp.sh"]
CMD ["apache2-foreground"]
