# Backend - Top 5 Tião Carreiro

API REST para o sistema de músicas mais tocadas da dupla Tião Carreiro e Pardinho.

## Pré-requisitos

- Docker
- Docker Compose

## Instalação e Execução

1. Clone o repositório:
```bash
git clone <repository-url>
cd top5-tiao-carreiro-backend
```
2. Configure as variáveis de ambiente:

```bash
cp src/.env.example src/.env
```

3. Inicie os containers:

```bash
make up
```
4. Execute as migrações do banco de dados:

```bash
make artisan migrate
```
5. Execute os seeders (opcional):

```bash
make artisan db:seed
```
6. A aplicação estará disponível em: http://localhost:8000

### Comandos Úteis

- `make up` - Inicia os containers
- `make down` - Para os containers
- `make restart` - Reinicia os containers
- `make logs` - Mostra os logs
- `make app` - Acessa o container da aplicação
- `make artisan` <command> - Executa comandos Artisan
- `make composer` <command> - Executa comandos Composer
- `make test` - Executa os testes

## Estrutura da API

A API seguirá as seguintes rotas:

- `GET /api/songs` - Lista de músicas (top 5 + paginação)
- `POST /api/suggestions` - Sugerir nova música
- `GET /api/admin/suggestions` - Listar sugestões (admin)
- `PUT /api/admin/suggestions/{id}/approve` - Aprovar sugestão
- `DELETE /api/admin/suggestions/{id}/reject` - Rejeitar sugestão
- `POST /api/auth/login` - Autenticação
- `POST /api/auth/logout` - Logout

## Tecnologias Utilizadas

- Laravel 11
- MySQL
- Redis
- Docker
- PHP 8.2
- Nginx