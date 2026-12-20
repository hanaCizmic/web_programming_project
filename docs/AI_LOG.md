AI Log — TripMate
Milestone 1
THis file document how AI tools are used during the development of this project.

Session 1 — Project Setup and Initial Documentation

Tool: GitHub Copilot Chat
Task: Understand the project requirements and configure the initial project setup.
Main prompt: Asked Copilot for help understanding the project requirements and setting up the `.gitignore` file.
How AI was used: Copilot helped clarify technical requirements and explained which files and folders should be excluded from Git, including configuration files containing secrets and generated dependencies.
What was kept, changed, or rejected: Used the explanations to configure `.gitignore` and guide the initial setup. Created the project folders and files manually in VS Code and planned the project features independently.
What was learned: How to organize a web development project and why `.gitignore` is important for keeping unnecessary files and sensitive configuration out of the repository.

Session 2 — Organizing CSS Colors with Custom Properties

Tool: GitHub Copilot Chat
Task: Improve the organization and consistency of the TripMate color palette in CSS.
Main prompt: Asked Copilot for help understanding where to define the project's colors in CSS and how to reuse them throughout the stylesheet.
How AI was used: Copilot explained how the :root selector can be used to define CSS custom properties for the project's color palette, making the colors easier to manage and reuse.
What was kept, changed, or rejected: Used the explanation to organize the TripMate colors into custom properties, including --blue, --rose, --sky, --text, --muted, --border, --white, --sand, and --ivory.
What was learned: How :root and CSS custom properties work, how to reference a color using var(--primary), and why centralizing colors makes it easier to maintain a consistent design and update the palette later.


Session 3 — Implementing the Login and Registration Switch

Tool: GitHub Copilot Chat
Task: Understand how to implement the switch between the login and registration forms using HTML and JavaScript.
Main prompt: Asked Copilot for help implementing the “Create an account” button in the HTML and connecting it to JavaScript so users could switch between login and registration modes.
How AI was used: Copilot explained the purpose of the HTML button with the id="switch-auth" and how JavaScript can use that ID to detect clicks and change the form between login and registration modes.
What was kept, changed, or rejected: Used the explanations to understand how the HTML button and JavaScript event listener work together to switch between the two modes.
What was learned: How HTML elements can be connected to JavaScript using IDs, how click event listeners work, and how a single form can switch between login and registration without requiring separate pages.


Session 4 — CSS Styling and Image Overlay

Tool: GitHub Copilot Chat
Task: Understand how to add a dark overlay over the travel background image on the TripMate login page.
Main prompt: Asked Copilot for help creating a dark overlay over a background image using CSS.
How AI was used: Copilot explained how to combine linear-gradient() with a background image and how rgba() values control the darkness and transparency of the overlay.
What was kept, changed, or rejected: Used the explanation to understand how the overlay works and how to adjust the background styling to achieve the desired appearance.
What was learned: How CSS background layers work, how transparency is controlled with rgba(), and how background-size: cover and background positioning affect the appearance of an image.

Session 5 — General CSS and JavaScript Assistance

Tool: GitHub Copilot Chat
Task: Complete and understand parts of the CSS and JavaScript files during the development of TripMate.
Main prompt: Asked Copilot for help completing certain lines of CSS and JavaScript, understanding which properties and functions to use, and connecting HTML elements with the appropriate styling and functionality.
How AI was used: Copilot explained CSS properties, selectors, background styling, JavaScript variables, functions, event listeners, and DOM manipulation. It also suggested code for parts of the application and explained where the code should be placed.
What was kept, changed, or rejected: Used suggestions that matched the existing project structure and adapted the code to work with the HTML elements and IDs already present in TripMate. Some suggestions required adjustments to match the intended design and functionality.
What was learned: How CSS styling connects to HTML, how JavaScript interacts with page elements, and how to use AI explanations to understand code rather than copying unfamiliar solutions without reviewing them.

Session 6 — Implementing Trip Creation

Tool: GitHub Copilot Chat
Task: Implement the functionality for creating and displaying trips on the dashboard.
Main prompt: Asked Copilot to generate JavaScript for handling the Create Trip buttons, reading form values, validating trip dates, storing trip information, and displaying created trips on the dashboard.
How AI was used: Copilot generated an implementation using arrays, objects, functions, event listeners, and DOM methods. The initial version needed adjustments to match the existing dashboard HTML.
What was kept, changed, or rejected: Reviewed the suggested code and adapted it to the existing HTML structure. The Create Trip buttons were connected to the same form, and the implementation was kept simple using an array to hold trip information during the current session.
What was learned: How to collect form values, create an object representing a trip, add it to an array, validate dates, and display information dynamically.

Session 7 — Loading Views Without Refreshing the Page

Tool: GitHub Copilot Chat
Task: Implement navigation between TripMate views without refreshing the entire browser page.
Main prompt: Asked Copilot for help loading different HTML view fragments into the main application container and initializing the JavaScript functionality required by each view.
How AI was used: Copilot suggested using `fetch()` to load HTML fragments and `async/await` to handle the response. It also explained how URL hashes could be used for navigation between views.
What was kept, changed, or rejected: Retained the approach of loading HTML into the existing application container. Reviewed the implementation to ensure that functions associated with a particular page were called only when that view was loaded.
What was learned: How asynchronous JavaScript works with `fetch()`, how HTML fragments can be inserted into an existing page, and why page-specific JavaScript must account for elements that are not present in every view.

Session 8 — Simplifying the JavaScript Implementation

Tool: GitHub Copilot Chat
Task: Make the JavaScript easier to understand.
Main prompt: Asked Copilot to simplify a previously suggested JavaScript implementation because it included additional helper functions and storage logic that were more complicated than necessary for the current development stage.
How AI was used: Copilot suggested a simpler approach using concepts covered in class, including variables, arrays, objects, functions, conditional statements, event listeners, and `fetch()`.
What was kept, changed, or rejected: Removed unnecessary storage helpers and browser storage from the beginner-level implementation. Kept trip information in a simple JavaScript array for the current prototype, leaving persistent storage for the planned PHP and MySQL backend.
What was learned: How to choose an implementation that matches the concepts learned in class, why simpler code can be easier to maintain and explain, and why an in-memory array cannot replace persistent database storage.

Session 9 — Adding Custom Methods to DAO Classes

Tool: GitHub Copilot Chat
Task: Implement additional database retrieval methods in the TripDao and ActivityDao classes.
Main prompt: Asked Copilot to help implement methods for retrieving upcoming trips belonging to a specific user and finding activities scheduled for a particular date within a trip.
How AI was used: Copilot explained how to write SQL SELECT queries with WHERE conditions, use named parameters, and pass parameter values safely through the existing BaseDao query method.
What was kept, changed, or rejected: Used the suggested approach for `get_upcoming_by_user_id()` in TripDao and `get_by_date()` in ActivityDao. Reviewed the SQL queries and adjusted them to match the existing table and column names.
What was learned: How to filter database results using multiple conditions, how to use named parameters in prepared statements, and how custom DAO methods can extend the reusable functionality provided by BaseDao.

Session 10 — Implementing Expense and Packing Item Queries

Tool: GitHub Copilot Chat
Task: Add methods for calculating trip expenses and retrieving packing items that have not yet been packed.
Main prompt: Asked Copilot to help write methods that calculate the total expenses for a selected trip and retrieve only the unpacked items from its packing checklist.
How AI was used: Copilot explained how to use SQL aggregate functions such as `SUM()` and how to filter records using conditions in a WHERE clause. It also explained how to handle cases where a query returns no matching expenses.
What was kept, changed, or rejected: Used the suggested approach for `get_total_by_trip_id()` in ExpenseDao, including `COALESCE()` to return zero when no expenses exist. Also implemented `get_unpacked_by_trip_id()` in PackingItemDao using a condition on the `is_packed` column. Tested both methods using the DAO test script.
What was learned: How SQL aggregate functions work, how to handle empty query results, and how to retrieve only the records needed for a particular application feature.
Where the AI Was Wrong or Needed Correction

Milestone 3
Session 11 — Creating the REST API Structure and Required Files

Tool: GitHub Copilot Chat  
Task: Understand and create the backend file structure required for implementing the TripMate REST API using FlightPHP.  
Main prompt: Asked Copilot to help identify the files and folders needed for Milestone 3 and explain how to organize the REST API routes, services, and documentation.  
How AI was used: Copilot explained the purpose of the REST API entry point, route files, service classes, and API documentation. It helped identify how these components should be organized and connected within the existing backend structure.  
What was kept, changed, or rejected: Used the suggested structure as a guide for creating the required folders and files. Adapted the structure to the existing TripMate project and kept the DAO classes and database connection separate from the REST API services and routes.  
What was learned: How to organize a PHP REST API, how FlightPHP routes connect frontend requests to backend services, and why separating routes, services, and database access makes an application easier to maintain.

Session 12 — Creating API Tests

Tool: GitHub Copilot Chat  
Task: Create an API testing file for testing the TripMate REST API endpoints.  
Main prompt: Asked Copilot to help create an `api-tests.http` file containing HTTP requests for testing the implemented REST API endpoints, including CRUD operations and validation cases.  
How AI was used: Copilot explained how HTTP requests can be written and organized in a `.http` file, how to include request methods, URLs, headers, and JSON bodies, and how to test different API responses.  
What was kept, changed, or rejected: Used the suggested structure for the API testing file and adapted the requests to match the actual TripMate routes, required fields, and validation rules. Reviewed and adjusted the test cases as the backend implementation changed.  
What was learned: How to test REST API endpoints directly using HTTP requests, how to check response status codes and JSON responses, and why testing both valid and invalid input is important.

Session 13 — Implementing the Weather Service

Tool: GitHub Copilot Chat  
Task: Implement a PHP service for retrieving current weather information for a destination using an external weather API.  
Main prompt: Asked Copilot to help implement a `WeatherService` class that communicates with an external weather provider, validates the requested destination, and handles connection problems, timeouts, and unsuccessful API responses.  
How AI was used: Copilot explained how to make HTTP requests using cURL in PHP, decode JSON responses, handle different HTTP status codes, and use exceptions to report errors. It also helped with understanding how to keep the external API communication inside a service class instead of placing it directly in a FlightPHP route.  
What was kept, changed, or rejected: Used the suggested approach as a starting point and adapted it to the existing TripMate backend structure. Reviewed the error handling, added appropriate timeout handling and logging, and ensured that the API key is obtained from configuration rather than hardcoded in the service. Tested the weather endpoint with valid, missing, empty, and invalid destination parameters.  
What was learned: How PHP can communicate with external APIs using cURL, how to process JSON responses, how to handle provider errors and timeouts, and why external API logic should be separated from route handling.

Session 14 — Reviewing and Improving Service Classes

Tool: GitHub Copilot Chat  
Task: Review the TripMate service classes and improve their validation and error handling where necessary.  
Main prompt: Asked Copilot to inspect the existing service classes and help identify possible validation problems, missing checks, and inconsistencies with the database structure and REST API requirements.  
How AI was used: Copilot helped review the service methods, explain validation logic, and suggest improvements for checking required fields, data types, relationships between entities, and invalid input. It also helped identify cases where the existing validation needed to be adjusted.  
What was kept, changed, or rejected: Reviewed the suggestions and applied relevant improvements to the existing service classes while keeping the established project structure and business rules. Checked that validation matched the actual database schema and tested the affected endpoints using the API testing file.  
What was learned: How service classes handle business validation, why related database records must be checked before creating or updating data, and how reviewing edge cases can prevent invalid information from reaching the database.

Session 15 — Testing JWT Authentication

Tool: GitHub Copilot Chat  
Task: Understand and test the JWT authentication functionality implemented in the TripMate REST API.  
Main prompt: Asked Copilot for help identifying how to test the login endpoint, verify generated tokens, and check whether protected endpoints correctly require authentication.  
How AI was used: Copilot helped identify the relevant endpoints and explain how to send HTTP requests with PowerShell. It also explained how to include a Bearer token in request headers and how to interpret the returned HTTP status codes.  
What was kept, changed, or rejected: Used the suggested testing approach to verify successful login, access to protected endpoints, and responses when a valid token was missing. Adapted the test commands to match the actual login response structure.  
What was learned: How to test JWT authentication, how Bearer tokens are used in HTTP requests, and how HTTP 401 responses indicate authentication problems.

Session 16 — Testing Role-Based Authorization and Middleware

Tool: GitHub Copilot Chat  
Task: Test role-based authorization and verify the behavior of the middleware implemented in TripMate.  
Main prompt: Asked Copilot for help identifying how to test administrator-only endpoints using a regular user account and how to verify the expected authorization responses.  
How AI was used: Copilot helped identify the users endpoint as an administrator-only resource and explained how to test it using an authenticated regular user account. It also helped explain the difference between HTTP 401 and HTTP 403 responses.  
What was kept, changed, or rejected: Used the suggested HTTP requests to test access restrictions. Also tested the frontend handling through the browser developer console to verify that unauthorized users receive an appropriate permission message.  
What was learned: How role-based authorization works, why authentication and authorization are separate checks, and how to test access restrictions for different user roles.

Session 17 — Verifying Application Logs and Error Handling

Tool: GitHub Copilot Chat  
Task: Inspect and test the request logging and error logging functionality.  
Main prompt: Asked Copilot for help locating the application log files and identifying which requests and errors should be recorded during testing.  
How AI was used: Copilot helped identify the `info.log` and `error.log` files and suggested commands for inspecting their latest entries using PowerShell. It also explained the meaning of the recorded events and HTTP status codes.  
What was kept, changed, or rejected: Used the suggested commands to inspect both log files after sending different API requests. Checked that successful requests, authentication failures, and authorization failures were recorded with their corresponding status codes and additional request information.  
What was learned: How application logging helps monitor API requests, how errors can be recorded separately from regular requests, and how logs can be used to identify problems during testing.

Session 18 — Configuring and Testing the Weather API

Tool: GitHub Copilot Chat  
Task: Verify the external weather API integration and configure the required environment variable.  
Main prompt: Asked Copilot for help understanding why the weather section displayed a configuration error even though the weather service had already been implemented.  
How AI was used: Copilot helped identify that the backend required a WeatherAPI key through the `WEATHER_API_KEY` environment variable. It also explained how environment variables must be available in the terminal session running the backend.  
What was kept, changed, or rejected: Used the existing WeatherAPI account and configured the key locally without placing it directly in the source code. Restarted the backend and checked the weather section again to confirm that weather information was displayed correctly.  
What was learned: How environment variables are used for external API configuration, why API keys should not be hardcoded, and how to troubleshoot configuration problems when an external service is not working.

Issue 1 — JavaScript Error Between Pages

Tool: GitHUb Copilot Chat
Task: Understand and debug shared JavaScript used by the login page and dashboard.
What was wrong: Authentication-related JavaScript attempted to access login form elements on the dashboard, where those elements did not exist.
How it was noticed: A JavaScript error occurred while working with the dashboard.
How it was fixed: The authentication-related code was guarded so it only runs when the login form exists.
What was learned: When JavaScript is shared between multiple pages, page-specific elements must be checked before accessing them or attaching event listeners.

Issue 2 — JavaScript Code Did Not Match the Existing HTML

Tool: GitHub Copilot Chat
Task: Implement the functionality for creating and displaying trips on the TripMate dashboard.
What was wrong: The suggested JavaScript relied on HTML element IDs and page elements that did not necessarily match the existing dashboard HTML. As a result, some functionality could fail if the expected elements were missing or had different IDs.
How it was noticed: While reviewing the generated code, it became clear that the JavaScript selectors needed to match the IDs used in the actual HTML files.
How it was fixed: The code was checked against the existing HTML, and the element IDs and event listeners were adjusted to match the project structure.
What was learned: AI-generated code must be checked against the existing project instead of being copied directly. HTML and JavaScript must use matching element IDs for event listeners and DOM manipulation to work correctly.

Issue 3 — JavaScript Implementation Was More Complicated Than Necessary

Tool: GitHub Copilot Chat
Task: Simplify the JavaScript implementation for TripMate while keeping the required functionality understandable.
What was wrong: Copilot initially suggested a more complicated implementation that included browser storage, additional helper functions, and extra code that was not necessary for the current prototype.
How it was noticed: The implementation included concepts that had not yet been covered in class and made the code harder to understand and explain.
How it was fixed: The implementation was simplified to use variables, arrays, objects, functions, conditional statements, event listeners, and fetch(). Browser storage and unnecessary helper functions were removed from the current version.
What was learned: Code should be appropriate for the project's current stage and the developer's understanding. A simpler implementation can be easier to explain and maintain, while persistent storage can be implemented later using the planned PHP and MySQL backend.

Issue 3 — Incorrect SQL Column Name

Tool: GitHub Copilot Chat
Task: Implement a custom method for retrieving unpacked items in PackingItemDao.
What was wrong: Copilot initially suggested using a column name that did not match the actual database schema.
How it was noticed: The query failed when tested because the referenced column did not exist in the `packing_items` table.
How it was fixed: Checked the SQL table definition and corrected the query to use the existing `is_packed` column.
What was learned: AI-generated SQL must always be compared with the actual database structure because even small naming differences can cause queries to fail.

Issue 4 — Incorrect Handling of Empty Expense Results

Tool: GitHub Copilot Chat
Task: Implement a method for calculating the total expenses associated with a trip.
What was wrong: The initial suggestion used `SUM(amount)` without handling the case where a trip had no expenses. This could return `NULL` instead of a numeric zero.
How it was noticed: Reviewed the query and considered what would happen when no expense records existed for a trip.
How it was fixed: Used SQL's `COALESCE()` function with `SUM(amount)` so that an empty result is returned as zero.
What was learned: Database queries should account for empty results and edge cases, not only situations where matching records already exist.

Issue 5 — Incorrect OpenAPI Schema Definition

Tool: GitHub Copilot Chat  
Task: Review and correct the OpenAPI documentation for the TripMate REST API.  
What was wrong: The generated OpenAPI documentation used `exclusiveMinimum: true` together with `minimum: 0` for expense amount validation. This syntax is not valid for OpenAPI 3.0.3, where `exclusiveMinimum` must contain a numeric value.  
How it was noticed: While reviewing the `openapi.yaml` file, the schema definition was checked against the OpenAPI 3.0.3 specification.  
How it was fixed: Replaced `exclusiveMinimum: true` with `exclusiveMinimum: 0` in the affected expense schemas so that the documentation correctly describes amounts greater than zero.  
What was learned: OpenAPI documentation must follow the syntax of the selected specification version. Even when a schema looks reasonable, it should be checked for compatibility with the declared OpenAPI version.

Issue 6 — Incorrect Expense Amount Validation

Tool: GitHub Copilot Chat  
Task: Review the validation rules for creating and updating expenses in `ExpenseService`.  
What was wrong: The existing validation allowed an expense amount of zero, even though an expense should have an amount greater than zero.  
How it was noticed: While reviewing the validation rules and testing the expense endpoint, the zero amount edge case was identified.  
How it was fixed: Adjusted the expense-specific validation to reject amounts equal to or below zero, without changing the shared money validation used for trip budgets, where zero is allowed. Added and tested an API request with an amount of zero to confirm that the endpoint returns HTTP 400.  
What was learned: Validation rules should reflect the meaning of individual fields. Shared validation methods should not be changed in a way that accidentally affects other parts of the application.

Issue 7 — Incorrect Weather API Error Handling

Tool: GitHub Copilot Chat  
Task: Review the error handling in the TripMate weather service and its REST endpoint.  
What was wrong: The initial error handling needed clearer distinctions between different external API failures, such as connection problems, timeouts, invalid provider responses, and destinations that could not be found.  
How it was noticed: While reviewing the weather service and testing the endpoint with different destination values, it became clear that different failure situations needed different HTTP status codes and error messages.  
How it was fixed: Improved the service exception handling so that different failures return appropriate status codes, including 404 for an unknown location, 502 for provider or response errors, 503 for service unavailability, and 504 for timeouts. Tested the endpoint with valid, missing, empty, and invalid destination parameters.  
What was learned: External API failures should be handled according to their cause. Clear error handling makes the API more predictable and helps the frontend understand what went wrong.

Issue 8 — AI Agent Could Not Complete the Requested Backend Edit

Tool: GitHub Copilot Chat  
Task: Change the JWT token lifetime and update the related project documentation.  
What was wrong: When asked to implement the change, Copilot inspected the relevant files but reported that it had a backend write-scope limitation and could not modify `AuthService.php`. It stopped after inspecting the files instead of completing the requested changes.  
How it was noticed: The requested changes had not been applied, and the Git diff confirmed that no files had been modified.  
How it was fixed: The change to `TOKEN_TTL_SECONDS` was made manually in `AuthService.php`, followed by a PHP syntax check and a login test to verify the new expiration value.  
What was learned: AI coding tools can have limitations when modifying files, even when they can read and inspect them. Generated suggestions and inspection results should always be checked against the actual project files.

Issue 9 — Weather API Configuration Was Missing

Tool: GitHub Copilot Chat  
Task: Troubleshoot the weather section after testing the external API integration.  
What was wrong: The weather service had been implemented, but the local backend environment did not have the required `WEATHER_API_KEY` configured. The application therefore displayed a message that the weather service was not configured.  
How it was noticed: While testing the weather section in the frontend, the configuration error appeared instead of the weather information.  
How it was fixed: Checked the environment configuration, added the existing API key to the environment of the PowerShell session running the backend, and restarted the server. The weather information then loaded successfully.  
What was learned: A correctly implemented service can still fail when its environment is not configured. Testing should include both the implementation itself and the configuration required to run it locally.

Future entries:
Add entries as AI assistanceis used.