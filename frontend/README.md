# Wishimmer — SPA

React + TypeScript застосунок для залогінених користувачів. Спілкується з бекендом лише через JSON API.

## Запуск

Локально застосунок працює в Docker: `COMPOSE_FILE=compose.yaml:compose.dev.yaml` у `.env`, далі `docker compose up -d`. Сайт — `http://wishlist:8080`, Vite з HMR.

## Команди

```bash
docker compose run --rm frontend npm test
docker compose run --rm frontend npm run lint
docker compose run --rm frontend npm run format:check
docker compose run --rm frontend npm run build
```

## Документація

- `docs/frontend.md` — сторінки, флоу, структура `frontend/`
- `docs/prototype/` — дизайн-прототип (токени, розмітка сторінок)
