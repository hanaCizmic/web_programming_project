# AGENTS.md — TripMate

## Project
TripMate is a travel-planning web application that helps users organize trips, destinations, daily itineraries, expenses, budgets, and packing lists.

## Technology Stack
- Frontend: HTML, CSS, JavaScript
- Backend: PHP with FlightPHP REST API
- Database: MySQL
- Database access: PDO
- API communication: JSON and AJAX
- Authentication: password hashing and JWT
- API documentation: OpenAPI and Swagger

## Entities
- Users
- Trips
- Destinations
- Activities
- Expenses
- Packing Items

## Roles
- User: manages their own trips, destinations, activities, expenses, and packing lists.
- Admin: has access to authorized administrative functionality.

## Folder Structure
- `frontend/`: frontend application
- `frontend/assets/css/`: stylesheets
- `frontend/assets/js/`: SPA JavaScript
- `frontend/views/`: HTML views and templates
- `backend/rest/routes/`: FlightPHP API routes and response helpers
- `backend/rest/services/`: application logic and validation
- `backend/rest/dao/`: PDO data access objects
- `backend/rest/middleware/`: authentication, authorization, request logging, and error handling
- `backend/config/`: configuration files (`config.php` is private; `config.example.php` is tracked)
- `backend/logs/`: generated application logs (excluded from Git)
- `database/tripmate.sql`: MySQL schema and seed data
- `docs/`: project documentation, including `AI_LOG.md`

## Frontend Rules
- Keep HTML, CSS, and JavaScript separate.
- Build a responsive interface that works on desktop and mobile.
- Use the existing vanilla JavaScript API client and same-origin `/api` proxy; do not add another client or framework.
- The SPA stores the JWT in `sessionStorage`, sends it as a Bearer token to protected endpoints, clears it on logout or protected-request HTTP 401, and presents HTTP 403 as access denied.
- Keep actions role-aware and use backend authorization as the security boundary.
- Validate user input and provide understandable error messages.

## Backend Rules
- Use FlightPHP for REST API routes.
- Keep responsibilities separated between routes, services, and DAOs.
- Use PDO prepared statements for database queries.
- Return JSON responses with appropriate HTTP status codes.
- Validate input on the backend.
- Keep the Routes → Services → DAOs separation.
- Apply authentication, authorization, and ownership checks in the existing middleware/services/DAOs; never trust client-provided user IDs.
- Use centralized safe JSON error handling and the shared request/error logger.

## Security Rules
- Hash passwords securely; never store plain-text passwords.
- Use JWT authentication and role-based authorization. Protected routes load the current user from the database; regular users are limited to their own trips and associated resources, while admins can manage all entities.
- Keep `JWT_SECRET` in the backend process environment. It must contain at least 32 characters; use a cryptographically secure random value. Tokens use HS256 and expire after 15 minutes; refresh tokens are not implemented.
- Configure `WEATHER_API_KEY` in the backend process environment with a key obtained from WeatherAPI.com. Never expose it to frontend code or logs.
- Keep private credentials and secrets out of Git.
- Keep `backend/config/config.php` uncommitted and provide a safe `config.example.php`.
- Do not commit real secrets or sensitive personal data.
- Never log passwords, JWTs, API keys, or other credentials. Keep `backend/logs/` excluded from Git.

## Conventions
- Use clear, descriptive names for files, variables, functions, and classes.
- Keep code readable and explainable.
- Prefer small, incremental changes.
- Avoid unnecessary dependencies and complexity.

## Rules for AI Assistants
- Explain suggested code and the reasons for changes.
- Do not replace entire files unnecessarily.
- Check existing code before suggesting changes.
- Do not claim that code was tested unless it was actually tested.
- Ask before introducing major dependencies or changing agreed project design.
- Never put passwords, keys, or secrets in code. Keep `backend/config/config.php` uncommitted, use environment variables for runtime secrets, and update `config.example.php` only with safe defaults/documentation.


## Current Status
Milestone 4 implements the FlightPHP/PDO API, CRUD services for all six entities, registration and JWT login, database-backed authentication, role authorization, atomic trip-ownership enforcement, request/error middleware, and the vanilla-JavaScript SPA integration. The SPA uses `sessionStorage`, role-aware actions, AJAX CRUD, and visible weather information. The local XAMPP Apache `/api` reverse proxy has been configured and verified on the development machine; its configuration is outside this repository. Weather provider calls require `WEATHER_API_KEY`. Deployment remains out of scope.

## Local Configuration and Verification
- Configure database settings with `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`; the safe defaults are in `backend/config/config.example.php`.
- Set `JWT_SECRET` to a cryptographically generated value of at least 32 characters and set `WEATHER_API_KEY` to a WeatherAPI.com key in the backend process environment. Do not commit either value. See the “Local setup” section in `README.md` for Windows/XAMPP steps.
- Import `database/tripmate.sql`, start MySQL, start the PHP API from `backend/rest` on `127.0.0.1:8000`, and start Apache. The configured `/tripmate/` alias serves the SPA; `/api/` is proxied to FlightPHP.
- Backend checks (run from the repository root): `php backend\rest\dao\test_connection.php`, `php backend\rest\dao\test.php`, `php backend\rest\services\test_ownership.php`, and `php backend\rest\middleware\test_logging.php`.
- Run PHP syntax checks on changed PHP files and `git diff --check`. Browser integration checks are manual; see `README.md`.