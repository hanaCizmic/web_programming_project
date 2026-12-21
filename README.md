# TripMate — Web Programming Project

TripMate is a travel-planning web application that allows users to organize trips, destinations, activities, expenses, budgets, and packing lists.

## Implemented Features

- User registration and password-hash-based authentication.
- JWT-based authentication using HS256, with a 2-hour token expiration (7200 seconds).
- Database-backed token validation and role-based authorization.
- Two user roles: regular users and administrators.
- Server-side ownership enforcement, ensuring users can access and manage only their own trips and associated resources.
- CRUD operations for users, trips, destinations, activities, expenses, and packing items.
- Centralized middleware for authentication, authorization, request logging, and error handling.
- Structured JSON error responses and HTTP status handling.
- Frontend authentication using JWT Bearer tokens stored in `sessionStorage`.
- Automatic session clearing when protected requests return HTTP 401.
- Role-aware frontend functionality and access-denied handling for HTTP 403.
- Weather information integration through WeatherAPI.com.
- OpenAPI documentation and Swagger UI.

## Technology Stack

| Component | Technologies |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP 8.2+, FlightPHP 3.19 |
| Database | MySQL, PDO |
| Authentication | JWT (`firebase/php-jwt`) |
| API Documentation | OpenAPI, Swagger UI |
| External API | WeatherAPI.com |

## Project Structure

- `frontend/` — frontend application
  - `views/` — application views
  - `assets/css/` — stylesheets
  - `assets/js/` — JavaScript files
- `backend/rest/` — backend application
  - `routes/` — API routes
  - `services/` — business logic
  - `dao/` — database access
  - `middleware/` — authentication, authorization, logging, and error handling
- `backend/config/` — backend configuration
- `backend/logs/` — generated application logs
- `database/tripmate.sql` — database schema and initial data
- `docs/AI_LOG.md` — documentation of AI-assisted development

## Authentication and Authorization

The application uses JSON Web Tokens (JWT) to authenticate users and protect API endpoints.

- `POST /users` — registers a new user.
- `POST /auth/login` — authenticates a user and returns an access token.
- Protected endpoints require a valid Bearer token.
- User identity and role are validated against the database.
- Regular users can access and manage only their own trips and associated resources.
- Administrators can manage all users and application entities.
- Users cannot assign themselves administrator privileges.
- Missing, invalid, or expired tokens result in HTTP 401.
- Insufficient permissions result in HTTP 403.

Access tokens expire after 2 hours (7200 seconds). Refresh tokens are not implemented.

## Security and Error Handling

- Passwords are stored as secure hashes.
- JWT authentication and authorization are enforced on the backend.
- Ownership checks prevent unauthorized access to other users' data.
- Sensitive information, credentials, and tokens are excluded from application logs.
- Centralized middleware handles request logging and application errors.
- The frontend handles authentication failures and access-denied responses.

## External API Integration

TripMate integrates with WeatherAPI.com to retrieve current weather information for trip destinations.

The API key is kept on the backend and is not exposed to the frontend. The weather feature requires a valid API key; otherwise, the endpoint returns HTTP 503.

## Logging

Application logs are generated in:

- `backend/logs/info.log`
- `backend/logs/error.log`

The logs contain request information, response status, execution time, and available user context. Log files are excluded from Git.

## Testing

The backend includes tests for:

- Database connectivity.
- Database operations.
- Resource ownership enforcement.
- Request logging.

Authentication, authorization, frontend integration, HTTP error handling, and weather functionality have also been manually tested in the local development environment.

## Project Status

**Milestone 4 — Authentication, Authorization, and Integration: Implemented.**

Completed work includes:

- Backend authentication and role-based authorization.
- Resource ownership enforcement.
- Centralized middleware and logging.
- Frontend authentication and protected API integration.
- HTTP 401 and 403 handling.
- WeatherAPI.com integration.
- JWT token expiration configured to 2 hours.

The application has been tested locally using XAMPP, Apache, PHP, and MySQL.

Deployment and subsequent development milestones are outside the current project scope. 