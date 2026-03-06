# Questik

Life gamification app. React + Laravel + Docker.

## Quick start

```bash
# 1. Copy env
cp backend/.env.example backend/.env

# 2. Add your Anthropic API key to backend/.env
# ANTHROPIC_API_KEY=sk-ant-...

# 3. Build and start
make install

# App is available at http://localhost
```

## Development commands

```bash
make up          # Start containers
make down        # Stop containers
make logs        # Follow logs
make migrate     # Run migrations
make fresh       # Migrate fresh + seed
make shell-backend   # PHP shell
make shell-frontend  # Node shell
```

## Stack

- **Frontend**: React + Vite + TypeScript + Tailwind CSS + Framer Motion
- **Backend**: Laravel 11 + Sanctum + PostgreSQL
- **AI**: Anthropic Claude API (quest generation)
- **Infrastructure**: Docker + Nginx
