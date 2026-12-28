# WordPress＋WP-CLI：主題、外掛、示範內容由 docker-compose.yml 掛載進來
FROM wordpress:php8.3-apache
COPY --from=wordpress:cli-php8.3 /usr/local/bin/wp /usr/local/bin/wp
COPY docker/setup.sh /usr/local/bin/setup-site
RUN sed -i 's/\r$//' /usr/local/bin/setup-site && chmod +x /usr/local/bin/setup-site \
 && printf 'memory_limit=512M\nupload_max_filesize=64M\npost_max_size=64M\nmax_execution_time=120\n' > /usr/local/etc/php/conf.d/zz-hechuan.ini
ENTRYPOINT ["setup-site"]
