# ATM

Backend logic of a cash dispensing ATM, with a small single page to try it out.

The ATM is initialised with a number of $20 and $50 notes. After that notes can only be taken out.
It only dispenses combinations of notes it actually has, reports what it holds, and when a request
can't be met it returns an error without touching the stock.

## Basic Requirements

Docker

## Deployment Instructions

### Quick Start

```bash
./start.sh
```

Open http://localhost:8081

### Manual Setup

1. Copy `.env.example` to `.env` (optional, defaults are used otherwise)
2. Start containers: `docker compose up --build -d`
3. Open http://localhost:8081

### Tests

```bash
docker compose run --rm tests
```

Tests are written with Pest. Without Docker: `composer install` then `vendor/bin/pest` (PHP 8.2+).

## Using it

1. Enter 10 x $20 and 5 x $50 and press **Initialise**.
2. Withdraw $110. You get 1 x $50 + 3 x $20 and the stock drops to 4 x $50, 7 x $20.
3. Withdraw $30. You get an error and the stock stays the same.
4. Refresh the page. The ATM is reset and needs to be initialised again.

## API

All responses use the same format. `data` always holds the current state of the ATM.

```json
{
  "statusCode": 200,
  "success": true,
  "messages": ["Dispensed 1 x $50 + 3 x $20."],
  "data": {
    "dispensed": {"50": 1, "20": 3},
    "initialised": true,
    "notes": {"50": 4, "20": 7},
    "total": 340,
    "history": []
  }
}
```

| Route | Body | Responses |
|---|---|---|
| `GET /` | | Resets the ATM and renders the page |
| `GET /api/state` | | `200` |
| `POST /api/initialise` | `{"notes": {"20": 10, "50": 5}}` | `200`, `400` bad input, `409` already initialised, `422` negative count or unsupported note |
| `POST /api/withdraw` | `{"amount": 110}` | `200`, `400` bad input, `409` not initialised, `422` cannot dispense (`data.error` holds the reason) |

```bash
curl -c jar -b jar http://localhost:8081/ -o /dev/null
curl -c jar -b jar -X POST http://localhost:8081/api/initialise -d '{"notes": {"20": 10, "50": 5}}'
curl -c jar -b jar -X POST http://localhost:8081/api/withdraw -d '{"amount": 110}'
curl -c jar -b jar http://localhost:8081/api/state
```

## How it works

The project uses my own custom mvc framework (router, container, session helper and views).

```
Core/                     router, container, session, validator
Http/controllers/         one file per route
Http/Forms/               request validation
Http/models/              Atm, holds the notes and handles withdrawals
Http/services/dispense/   BacktrackingDispenseStrategy
Http/services/atm/        AtmService, loads and saves the ATM in the session
views/                    the page
public/js/atm.js          calls the API and renders the response
```

### Choosing the notes

Taking the largest note first (greedy) does not work with 20s and 50s. For $60 it takes a $50 and
then can't make the remaining $10, but 3 x $20 works. Same for $80 and $110.

`BacktrackingDispenseStrategy` starts with as many of the largest note as possible and, when the rest
can't be made, tries one fewer and so on. It skips a branch early when the remaining amount is more
than the value of the smaller notes left. Trying large notes first means fewer notes are handed out.

For the same reason I did not use Chain of Responsibility, which is the usual ATM example: each
handler dispenses greedily and passes the remainder on, so it has the same bug.

The algorithm is its own class, passed into `Atm`, so it can be tested on its own and a different
rule (for example keeping 20s for small amounts) can be passed in instead.

### State

There is no database. The note counts and the history are kept in the PHP session as plain arrays.
Loading the page clears the session, so one page load is one ATM. Everything after that is done
with `fetch` calls and the page is never reloaded.

### Failed withdrawals don't change anything

`Atm::withdraw` checks the amount, checks the ATM holds enough, then asks the strategy for a full
plan. It also checks the plan adds up and only uses notes it has. The notes are only taken out once
a complete plan exists, and `AtmService` only saves them to the session on success.

PHP locks the session file for the whole request, so two quick withdrawals are handled one after
the other and can't both take the same notes.

## Libraries

- **Pest** (dev only): test framework I use on my other projects.
There are no runtime dependencies.

## Assumptions

- Amounts are whole dollars.
- Any valid combination is fine. Larger notes are preferred.
- An amount of 0 or less is invalid input, which is a different error from "can't dispense".
- Initial counts must be 0 or more. Unsupported notes are rejected. A note left out counts as 0.
- Refreshing or reopening the page resets the ATM.
- All tabs share the session cookie, so opening a second tab resets the first one.
- No authentication or CSRF tokens, as the brief rules out auth. The session cookie is `SameSite=Strict`.
- No withdrawal limits.
- Adding another note is one more value in `Atm::NOTES`.
