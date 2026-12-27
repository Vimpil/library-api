# Library API

[![tests](https://github.com/Vimpil/library-api/actions/workflows/tests.yml/badge.svg)](https://github.com/Vimpil/library-api/actions/workflows/tests.yml)

A REST API for authors and books in Symfony 7.4 and SQLite, with separate contracts for `PUT` and `PATCH`, typed request DTOs, writes handled by Symfony Messenger command handlers, and 97 PHPUnit tests.

It was written as a technical assignment with a predefined API. The specification required automatic request mapping in the controllers and all write operations to go through Messenger. It has not run in production.

## Requirements

### Without Docker

* PHP 8.3+ with the following extensions: `pdo_sqlite`, `intl`, `zip`, `xml`, `dom`
* Composer 2

### With Docker

* Docker with Docker Compose

## Setup

### With Docker

```bash
docker compose build
docker compose up -d
docker exec library-api-php composer install
docker exec library-api-php php bin/console doctrine:migrations:migrate --no-interaction
```

The API is available at `http://localhost:8000`.

Run tests:

```bash
docker exec library-api-php php bin/phpunit
```

### Without Docker

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php -S localhost:8000 -t public/
```

## Tests

```bash
php bin/phpunit
```

97 tests, 229 assertions. They cover validation, pagination, filtering, sorting, relations between books and authors, update semantics, missing resources and error handling.

The tests use their own database, `var/test.db`, which is rebuilt from the migrations before each run. Your development data is not touched.

## API

| Method | Endpoint            | Description                                          |
| ------ | ------------------- | ---------------------------------------------------- |
| GET    | `/api/authors`      | List authors with filtering, pagination, and sorting |
| POST   | `/api/authors`      | Create an author                                     |
| GET    | `/api/authors/{id}` | Get an author                                        |
| PUT    | `/api/authors/{id}` | Replace an author                                    |
| PATCH  | `/api/authors/{id}` | Partially update an author                           |
| DELETE | `/api/authors/{id}` | Delete an author                                     |
| GET    | `/api/books`        | List books with filtering, pagination, and sorting   |
| POST   | `/api/books`        | Create a book                                        |
| GET    | `/api/books/{id}`   | Get a book                                           |
| PUT    | `/api/books/{id}`   | Replace a book                                       |
| PATCH  | `/api/books/{id}`   | Partially update a book                              |
| DELETE | `/api/books/{id}`   | Delete a book                                        |

List endpoints accept `page` (from 1), `pageSize` (1 to 100, default 20), `sort`, `order` (`asc` or `desc`) and a substring filter: `name` for authors, `title` for books.

Invalid input returns 400 with a description of the problem, and a missing resource returns 404.

Create, update and delete return 202 with an empty body. This is what the specification asked for. See [Limitations](#limitations).

## Design

| Part | Where | Why |
| --- | --- | --- |
| Entities `Author`, `Book` | [src/Entity](src/Entity) | Many-to-many relation |
| Request and response DTOs | [src/Dto](src/Dto) | Create, `PUT` and `PATCH` have different rules, so each has its own class |
| Automatic request mapping | [src/Controller](src/Controller) | Controllers receive typed, validated objects |
| Commands and handlers | [src/Message](src/Message), [src/MessageHandler](src/MessageHandler) | Each write has one handler, which runs in a transaction |
| Migrations | [migrations](migrations) | The schema is versioned |

`PUT` replaces a resource and requires all properties. `PATCH` changes only the fields that are sent and still validates them, for example it rejects a title of only spaces.

## Limitations

- **No authentication.** Anybody who can reach the API can change the data.
- **Messenger runs synchronously.** The handler finishes before the response is sent, so validation errors from a handler reach the client. With an asynchronous transport the client would get 202 first, and those errors would need another way back.
- **A create does not return the new ID.** The client has to list the resources to find it.
- SQLite suits the assignment and local use. It was not measured under load.

## Example Requests

```bash
# Create an author
curl -X POST http://localhost:8000/api/authors \
  -H "Content-Type: application/json" \
  -d '{"name": "Leo Tolstoy"}'

# Create a book with authors
curl -X POST http://localhost:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "War and Peace", "authorIds": [1]}'

# List books with filtering and pagination
curl "http://localhost:8000/api/books?title=War&page=1&pageSize=10&sort=title&order=asc"
```

## License

[MIT](LICENSE)
