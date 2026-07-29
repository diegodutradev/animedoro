# Animedoro

## Como rodar

```
docker-compose up --build
```

Na primeira vez, o serviço `app` vai automaticamente:
1. Criar o projeto Laravel 13 (`composer create-project`);
2. Instalar o Livewire;
3. Mesclar com os arquivos do Animedoro que já estiverem em `src/` (sem sobrescrever nada);
4. Gerar a `.env` e a `APP_KEY`;
5. Esperar o MySQL responder;
6. Rodar as migrations.

Depois da primeira vez, basta `docker-compose up` (sem `--build`, a menos que o `Dockerfile` mude).

Acesse em: http://localhost:8000

## Estrutura

- `src/` — código da aplicação Laravel (fica vazio até a primeira subida; nas próximas fases vamos adicionando migrations, models, Services e componentes Livewire aqui direto do meu lado)
- `docker/php/` — imagem PHP-FPM 8.3 + script de bootstrap
- `docker/nginx/` — configuração do servidor web
