# Vite puts a content hash into every file name here
location /assets/ {
    root /var/www/dist;
    add_header Cache-Control "public, max-age=31536000, immutable";
    try_files $uri =404;
}

# Unknown paths are SPA routes
location / {
    root /var/www/dist;
    add_header Cache-Control "no-cache";
    try_files $uri /index.html;
}
