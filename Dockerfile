FROM php:8.4-cli

WORKDIR /app

# Ship the entire project: front controller, src, data, views, openspec, assets.
COPY . /app

# Built-in PHP server, matching local dev exactly.
EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "."]
