"use strict";

const API_BASE_PATH = "http://localhost:8000";
const TOKEN_STORAGE_KEY = "tripmate_access_token";
const USER_STORAGE_KEY = "tripmate_user";
const TRIP_STORAGE_KEY = "tripmate_selected_trip_id";
const PROTECTED_VIEWS = ["dashboard", "trip-details", "expenses", "packing-list", "admin"];

let accessToken = sessionStorage.getItem(TOKEN_STORAGE_KEY);
let currentUser = readStoredUser();
let trips = [];
let currentTrip = null;
let activities = [];
let destinations = [];
let expenses = [];
let packingItems = [];
let users = [];
let pendingAuthNotice = "";
let pendingPageNotice = "";
let editingActivityId = null;
let editingDestinationId = null;
let editingExpenseId = null;
let editingPackingItemId = null;

function readStoredUser() {
    const storedUser = sessionStorage.getItem(USER_STORAGE_KEY);

    if (!storedUser) {
        return null;
    }

    try {
        return JSON.parse(storedUser);
    } catch (error) {
        sessionStorage.removeItem(USER_STORAGE_KEY);
        return null;
    }
}

function saveSession(token, user) {
    accessToken = token;
    currentUser = user;
    sessionStorage.setItem(TOKEN_STORAGE_KEY, token);
    sessionStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user));
}

function clearSession() {
    accessToken = null;
    currentUser = null;
    sessionStorage.removeItem(TOKEN_STORAGE_KEY);
    sessionStorage.removeItem(USER_STORAGE_KEY);
    sessionStorage.removeItem(TRIP_STORAGE_KEY);
}

function expireSession() {
    clearSession();
    pendingAuthNotice = "Your session has expired. Please sign in again.";

    if (location.hash === "#login") {
        loadView("login");
    } else {
        location.hash = "login";
    }
}

async function apiRequest(path, options) {
    const requestOptions = options || {};
    const headers = {
        Accept: "application/json"
    };

    if (requestOptions.body !== undefined) {
        headers["Content-Type"] = "application/json";
    }

    if (requestOptions.authRequired !== false && accessToken) {
        headers.Authorization = "Bearer " + accessToken;
    }

    let response;
    try {
        response = await fetch(API_BASE_PATH + path, {
            method: requestOptions.method || "GET",
            headers: headers,
            body: requestOptions.body === undefined
                ? undefined
                : JSON.stringify(requestOptions.body)
        });
    } catch (error) {
        throw new Error("Unable to reach TripMate. Check the API server and /api proxy.");
    }

    let result = {};
    const responseText = await response.text();
    if (responseText) {
        try {
            result = JSON.parse(responseText);
        } catch (error) {
            throw new Error("The server returned an invalid response.");
        }
    }

    if (response.status === 401 && requestOptions.authRequired !== false) {
        if (accessToken) {
            expireSession();
        }
        throw new Error("Authentication is required.");
    }

    if (response.status === 403) {
        throw new Error("Access denied. You do not have permission to perform this action.");
    }

    if (!response.ok) {
        throw new Error(result.error || "The request could not be completed.");
    }

    return Object.prototype.hasOwnProperty.call(result, "data")
        ? result.data
        : result;
}

function showNotice(message, isError) {
    const app = document.getElementById("app");
    if (!app) {
        return;
    }

    let notice = document.getElementById("app-notice");
    if (!notice) {
        notice = document.createElement("p");
        notice.id = "app-notice";
        notice.className = "app-notice";
        notice.setAttribute("role", isError ? "alert" : "status");
        app.prepend(notice);
    }

    notice.classList.toggle("is-error", Boolean(isError));
    notice.setAttribute("role", isError ? "alert" : "status");
    notice.textContent = message;
}

function clearNotice() {
    const notice = document.getElementById("app-notice");
    if (notice) {
        notice.remove();
    }
}

function showActionError(error) {
    showNotice(error.message || "The request could not be completed.", true);
}

function runAction(action) {
    action().catch(showActionError);
}

function byId(id) {
    return document.getElementById(id);
}

function addText(parent, tagName, text, className) {
    const element = document.createElement(tagName);
    element.textContent = text === null || text === undefined ? "" : String(text);
    if (className) {
        element.className = className;
    }
    parent.appendChild(element);
    return element;
}

function makeButton(text, handler, className) {
    const button = document.createElement("button");
    button.type = "button";
    button.textContent = text;
    if (className) {
        button.className = className;
    }
    button.addEventListener("click", handler);
    return button;
}

function isAdmin() {
    return Boolean(currentUser && currentUser.role === "admin");
}

function normalizeId(value) {
    return Number(value);
}

function formatDate(value) {
    if (!value) {
        return "";
    }

    return String(value).slice(0, 10);
}

function formatMoney(value) {
    const amount = Number(value);
    return Number.isFinite(amount) ? amount.toFixed(2) : "0.00";
}

function fillSelect(select, records, placeholder, labelForRecord) {
    select.replaceChildren();
    const firstOption = document.createElement("option");
    firstOption.value = "";
    firstOption.textContent = placeholder;
    select.appendChild(firstOption);

    records.forEach(function (record) {
        const option = document.createElement("option");
        option.value = record.id;
        option.textContent = labelForRecord(record);
        select.appendChild(option);
    });
}

function selectStoredValue(select, value) {
    if (value === undefined || value === null || value === "") {
        return;
    }

    const storedValue = String(value);
    const exists = Array.prototype.some.call(select.options, function (option) {
        return option.value === storedValue;
    });
    if (!exists) {
        const option = document.createElement("option");
        option.value = storedValue;
        option.textContent = storedValue;
        select.appendChild(option);
    }
    select.value = storedValue;
}

function addAdminOwners(select, selectedValue) {
    if (!select) {
        return;
    }

    fillSelect(select, users, "Select a user", function (user) {
        return user.name + " (" + user.email + ")";
    });

    if (selectedValue !== undefined && selectedValue !== null) {
        select.value = String(selectedValue);
    }
}

function syncRoleNavigation() {
    document.querySelectorAll("#admin-nav").forEach(function (link) {
        link.hidden = !isAdmin();
    });
}

function initSharedNavigation() {
    syncRoleNavigation();

    const logoutButton = byId("logout-button");
    if (logoutButton) {
        logoutButton.addEventListener("click", function () {
            clearSession();
            currentTrip = null;
            pendingAuthNotice = "";
            navigateTo("login");
        });
    }
}

async function loadView(viewName) {
    const app = byId("app");
    clearNotice();

    if (PROTECTED_VIEWS.indexOf(viewName) !== -1 && !accessToken) {
        pendingAuthNotice = "Please sign in to continue.";
        navigateTo("login");
        return;
    }

    if (viewName === "admin" && !isAdmin()) {
        pendingPageNotice = "Access denied. Administrator access is required.";
        navigateTo("dashboard");
        return;
    }

    try {
        const response = await fetch("views/" + encodeURIComponent(viewName) + ".html");
        if (!response.ok) {
            throw new Error("Page could not be loaded.");
        }

        app.innerHTML = await response.text();
        document.body.classList.toggle("no-login-scroll", viewName === "login");
        initSharedNavigation();

        if (viewName === "login") {
            initAuth();
        } else if (viewName === "dashboard") {
            await initDashboard();
        } else if (viewName === "trip-details") {
            await initTripDetails();
        } else if (viewName === "expenses") {
            await initExpenses();
        } else if (viewName === "packing-list") {
            await initPackingList();
        } else if (viewName === "admin") {
            await initAdmin();
        }
        if (pendingPageNotice) {
            showNotice(pendingPageNotice, true);
            pendingPageNotice = "";
        }
    } catch (error) {
        if (error.message !== "Authentication is required.") {
            showNotice(error.message || "Sorry, something went wrong loading TripMate.", true);
            console.error(error);
        }
    }
}

function navigateTo(viewName, selectedTripId) {
    if (selectedTripId !== undefined && selectedTripId !== null) {
        sessionStorage.setItem(TRIP_STORAGE_KEY, String(selectedTripId));
    }

    if (location.hash === "#" + viewName) {
        loadView(viewName);
    } else {
        location.hash = viewName;
    }
}

window.addEventListener("hashchange", function () {
    const viewName = location.hash.substring(1);
    if (viewName) {
        loadView(viewName);
    } else {
        navigateTo(accessToken ? "dashboard" : "login");
    }
});

// Authentication

function initAuth() {
    const authForm = byId("auth-form");
    const loginTab = byId("login-tab");
    const registerTab = byId("register-tab");
    const nameField = byId("name-field");
    const nameInput = byId("name");
    const passwordInput = byId("password");
    const submitButton = authForm.querySelector('button[type="submit"]');
    const switchAuthButton = byId("switch-auth");
    const authMessage = byId("auth-message");
    let isRegistering = false;

    function setAuthMode(registering) {
        isRegistering = registering;
        loginTab.classList.toggle("active", !registering);
        registerTab.classList.toggle("active", registering);
        nameField.hidden = !registering;
        nameInput.required = registering;
        passwordInput.autocomplete = registering ? "new-password" : "current-password";
        submitButton.textContent = registering ? "Create account" : "Log in";
        switchAuthButton.textContent = registering ? "Log in instead" : "Create an account";
        authMessage.textContent = "";
    }

    loginTab.addEventListener("click", function () {
        setAuthMode(false);
    });
    registerTab.addEventListener("click", function () {
        setAuthMode(true);
    });
    switchAuthButton.addEventListener("click", function () {
        setAuthMode(!isRegistering);
    });

    authForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        submitButton.disabled = true;
        authMessage.textContent = "";

        const payload = {
            email: byId("email").value.trim(),
            password: passwordInput.value
        };

        try {
            if (isRegistering) {
                payload.name = nameInput.value.trim();
                await apiRequest("/users", {
                    method: "POST",
                    body: payload,
                    authRequired: false
                });
                setAuthMode(false);
                authMessage.textContent = "Your account was created. Log in to continue.";
                authForm.reset();
            } else {
                const result = await apiRequest("/auth/login", {
                    method: "POST",
                    body: payload,
                    authRequired: false
                });
                if (!result.access_token || !result.user) {
                    throw new Error("The server did not return a valid sign-in session.");
                }

                saveSession(result.access_token, result.user);
                navigateTo("dashboard");
            }
        } catch (error) {
            authMessage.textContent = error.message || "Unable to authenticate.";
        } finally {
            submitButton.disabled = false;
        }
    });

    setAuthMode(false);
    if (pendingAuthNotice) {
        authMessage.textContent = pendingAuthNotice;
        pendingAuthNotice = "";
    }
}

// Trips

async function loadTrips() {
    const result = await apiRequest("/trips");
    trips = Array.isArray(result) ? result : [];
    return trips;
}

async function loadAdminUsers() {
    if (!isAdmin()) {
        users = [];
        return users;
    }

    const result = await apiRequest("/users");
    users = Array.isArray(result) ? result : [];
    return users;
}

async function initDashboard() {
    const tripDialog = byId("trip-dialog");
    const tripForm = byId("trip-form");
    const ownerField = byId("trip-owner-field");
    const ownerSelect = byId("trip-owner");

    if (isAdmin()) {
        ownerField.hidden = false;
        ownerSelect.required = true;
    }

    byId("create-trip-btn").addEventListener("click", function () {
        tripDialog.showModal();
    });
    byId("empty-create-trip-btn").addEventListener("click", function () {
        tripDialog.showModal();
    });
    byId("cancel-trip-btn").addEventListener("click", function () {
        tripDialog.close();
    });

    tripForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        const startDate = byId("start-date").value;
        const endDate = byId("end-date").value;
        if (endDate < startDate) {
            showNotice("The end date cannot be before the start date.", true);
            return;
        }

        const payload = {
            name: byId("trip-name").value.trim(),
            destination: byId("destination").value.trim(),
            start_date: startDate,
            end_date: endDate,
            budget: Number(byId("trip-budget").value),
            currency: byId("trip-currency").value,
            description: byId("trip-description").value.trim()
        };

        if (isAdmin()) {
            payload.user_id = Number(ownerSelect.value);
        }

        try {
            await apiRequest("/trips", { method: "POST", body: payload });
            tripForm.reset();
            tripDialog.close();
            await loadTrips();
            displayTrips();
            showNotice("Trip created.", false);
        } catch (error) {
            showActionError(error);
        }
    });

    await Promise.all([loadTrips(), isAdmin() ? loadAdminUsers() : Promise.resolve()]);
    addAdminOwners(ownerSelect);
    displayTrips();
}

function displayTrips() {
    const tripList = byId("trips-list");
    const emptyState = byId("empty-state");
    if (!tripList || !emptyState) {
        return;
    }

    tripList.replaceChildren();
    emptyState.hidden = trips.length > 0;

    trips.forEach(function (trip) {
        const card = document.createElement("article");
        card.className = "trip-card";
        addText(card, "h3", trip.name);
        addText(card, "p", trip.destination, "trip-destination");
        addText(card, "p", formatDate(trip.start_date) + " – " + formatDate(trip.end_date));
        if (trip.budget !== undefined && trip.budget !== null) {
            addText(card, "p", "Budget: " + formatMoney(trip.budget) + " " + (trip.currency || ""));
        }

        if (isAdmin()) {
            const owner = users.find(function (user) {
                return normalizeId(user.id) === normalizeId(trip.user_id);
            });
            if (owner) {
                addText(card, "p", "Owner: " + owner.name);
            }
        }

        card.appendChild(makeButton("View trip", function () {
            currentTrip = trip;
            navigateTo("trip-details", trip.id);
        }, "primary-button"));
        tripList.appendChild(card);
    });
}

// Trip details, destinations, itinerary and weather

async function initTripDetails() {
    const tripId = currentTrip
        ? currentTrip.id
        : sessionStorage.getItem(TRIP_STORAGE_KEY);
    if (!tripId) {
        navigateTo("dashboard");
        return;
    }

    const requests = [
        apiRequest("/trips/" + encodeURIComponent(tripId)),
        apiRequest("/activities"),
        apiRequest("/destinations")
    ];
    if (isAdmin()) {
        requests.push(loadAdminUsers());
    }

    const results = await Promise.all(requests);
    currentTrip = results[0];
    activities = Array.isArray(results[1]) ? results[1] : [];
    destinations = Array.isArray(results[2]) ? results[2] : [];

    byId("trip-name").textContent = currentTrip.name;
    byId("trip-destination").textContent = currentTrip.destination;
    byId("trip-start-date").textContent = formatDate(currentTrip.start_date);
    byId("trip-end-date").textContent = formatDate(currentTrip.end_date);
    byId("trip-description").textContent = currentTrip.description || "";

    if (isAdmin()) {
        byId("edit-trip-owner-field").hidden = false;
        byId("edit-trip-owner").required = true;
        addAdminOwners(byId("edit-trip-owner"), currentTrip.user_id);
    }

    initTripEdit();
    initDestinations();
    initActivities();
    displayDestinations();
    displayActivities();
    loadWeather(currentTrip.destination);
}

function initTripEdit() {
    const dialog = byId("edit-trip-dialog");
    const form = byId("edit-trip-form");

    byId("edit-trip-button").addEventListener("click", function () {
        byId("edit-trip-name").value = currentTrip.name;
        byId("edit-destination").value = currentTrip.destination;
        byId("edit-start-date").value = formatDate(currentTrip.start_date);
        byId("edit-end-date").value = formatDate(currentTrip.end_date);
        byId("edit-trip-budget").value = currentTrip.budget || 0;
        selectStoredValue(byId("edit-trip-currency"), currentTrip.currency || "BAM");
        byId("edit-trip-description").value = currentTrip.description || "";
        if (isAdmin()) {
            addAdminOwners(byId("edit-trip-owner"), currentTrip.user_id);
        }
        dialog.showModal();
    });

    byId("cancel-edit-trip").addEventListener("click", function () {
        dialog.close();
    });

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const startDate = byId("edit-start-date").value;
        const endDate = byId("edit-end-date").value;
        if (endDate < startDate) {
            showNotice("The end date cannot be before the start date.", true);
            return;
        }

        const payload = {
            name: byId("edit-trip-name").value.trim(),
            destination: byId("edit-destination").value.trim(),
            start_date: startDate,
            end_date: endDate,
            budget: Number(byId("edit-trip-budget").value),
            currency: byId("edit-trip-currency").value,
            description: byId("edit-trip-description").value.trim()
        };
        if (isAdmin()) {
            payload.user_id = Number(byId("edit-trip-owner").value);
        }

        try {
            currentTrip = await apiRequest("/trips/" + currentTrip.id, {
                method: "PATCH",
                body: payload
            });
            dialog.close();
            byId("trip-name").textContent = currentTrip.name;
            byId("trip-destination").textContent = currentTrip.destination;
            byId("trip-start-date").textContent = formatDate(currentTrip.start_date);
            byId("trip-end-date").textContent = formatDate(currentTrip.end_date);
            byId("trip-description").textContent = currentTrip.description || "";
            loadWeather(currentTrip.destination);
            showNotice("Trip updated.", false);
        } catch (error) {
            showActionError(error);
        }
    });

    byId("delete-trip-button").addEventListener("click", async function () {
        if (!window.confirm("Are you sure you want to delete this trip?")) {
            return;
        }
        try {
            await apiRequest("/trips/" + currentTrip.id, { method: "DELETE" });
            currentTrip = null;
            sessionStorage.removeItem(TRIP_STORAGE_KEY);
            navigateTo("dashboard");
        } catch (error) {
            showActionError(error);
        }
    });
}

function initDestinations() {
    const dialog = byId("destination-dialog");
    const form = byId("destination-form");

    byId("add-destination-button").addEventListener("click", function () {
        editingDestinationId = null;
        form.reset();
        byId("destination-dialog-title").textContent = "Add a destination";
        dialog.showModal();
    });
    byId("cancel-destination-button").addEventListener("click", function () {
        dialog.close();
    });

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const payload = {
            name: byId("destination-name").value.trim(),
            country: byId("destination-country").value.trim() || null
        };

        try {
            if (editingDestinationId === null) {
                payload.trip_id = normalizeId(currentTrip.id);
                await apiRequest("/destinations", { method: "POST", body: payload });
            } else {
                await apiRequest("/destinations/" + editingDestinationId, {
                    method: "PATCH",
                    body: payload
                });
            }
            destinations = await apiRequest("/destinations");
            destinations = Array.isArray(destinations) ? destinations : [];
            dialog.close();
            displayDestinations();
            populateActivityDestinations();
            showNotice("Destination saved.", false);
        } catch (error) {
            showActionError(error);
        }
    });
}

function displayDestinations() {
    const list = byId("destinations-list");
    const emptyState = byId("empty-destinations");
    if (!list || !emptyState) {
        return;
    }

    list.replaceChildren();
    const tripDestinations = destinations.filter(function (destination) {
        return normalizeId(destination.trip_id) === normalizeId(currentTrip.id);
    });
    emptyState.hidden = tripDestinations.length > 0;

    tripDestinations.forEach(function (destination) {
        const card = document.createElement("article");
        card.className = "destination-card";
        const details = document.createElement("div");
        addText(details, "h3", destination.name);
        if (destination.country) {
            addText(details, "p", destination.country);
        }
        card.appendChild(details);

        const actions = document.createElement("div");
        actions.className = "resource-actions";
        actions.appendChild(makeButton("Edit", function () {
            editingDestinationId = destination.id;
            byId("destination-name").value = destination.name;
            byId("destination-country").value = destination.country || "";
            byId("destination-dialog-title").textContent = "Edit destination";
            byId("destination-dialog").showModal();
        }));
        actions.appendChild(makeButton("Delete", function () {
            runAction(async function () {
                if (!window.confirm("Delete this destination?")) {
                    return;
                }
                await apiRequest("/destinations/" + destination.id, { method: "DELETE" });
                destinations = destinations.filter(function (item) {
                    return normalizeId(item.id) !== normalizeId(destination.id);
                });
                displayDestinations();
                populateActivityDestinations();
            });
        }));
        card.appendChild(actions);
        list.appendChild(card);
    });
}

function populateActivityDestinations(selectedId) {
    const select = byId("activity-destination");
    if (!select) {
        return;
    }
    const tripDestinations = destinations.filter(function (destination) {
        return normalizeId(destination.trip_id) === normalizeId(currentTrip.id);
    });
    fillSelect(select, tripDestinations, "No specific destination", function (destination) {
        return destination.name + (destination.country ? ", " + destination.country : "");
    });
    if (selectedId !== undefined && selectedId !== null) {
        select.value = String(selectedId);
    }
}

function initActivities() {
    const dialog = byId("activity-dialog");
    const form = byId("activity-form");
    populateActivityDestinations();

    byId("add-activity-button").addEventListener("click", function () {
        editingActivityId = null;
        form.reset();
        populateActivityDestinations();
        byId("activity-dialog-title").textContent = "Add an activity";
        dialog.showModal();
    });
    byId("cancel-activity-button").addEventListener("click", function () {
        dialog.close();
    });

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const destinationId = byId("activity-destination").value;
        const payload = {
            title: byId("activity-title").value.trim(),
            activity_date: byId("activity-date").value,
            start_time: byId("activity-time").value || null,
            description: byId("activity-description").value.trim(),
            destination_id: destinationId ? Number(destinationId) : null
        };

        try {
            if (editingActivityId === null) {
                payload.trip_id = normalizeId(currentTrip.id);
                await apiRequest("/activities", { method: "POST", body: payload });
            } else {
                await apiRequest("/activities/" + editingActivityId, {
                    method: "PATCH",
                    body: payload
                });
            }
            activities = await apiRequest("/activities");
            activities = Array.isArray(activities) ? activities : [];
            dialog.close();
            displayActivities();
            showNotice("Activity saved.", false);
        } catch (error) {
            showActionError(error);
        }
    });
}

function displayActivities() {
    const list = byId("itinerary-list");
    const emptyState = byId("empty-itinerary");
    if (!list || !emptyState) {
        return;
    }

    list.replaceChildren();
    const tripActivities = activities.filter(function (activity) {
        return normalizeId(activity.trip_id) === normalizeId(currentTrip.id);
    });
    emptyState.hidden = tripActivities.length > 0;

    tripActivities.forEach(function (activity) {
        const card = document.createElement("article");
        card.className = "activity-card";
        const details = document.createElement("div");
        addText(details, "h3", activity.title);
        addText(details, "p", "Date: " + formatDate(activity.activity_date));
        if (activity.start_time) {
            addText(details, "p", "Time: " + String(activity.start_time).slice(0, 5));
        }
        const destination = destinations.find(function (item) {
            return normalizeId(item.id) === normalizeId(activity.destination_id);
        });
        if (destination) {
            addText(details, "p", "Destination: " + destination.name);
        }
        if (activity.description) {
            addText(details, "p", activity.description);
        }
        card.appendChild(details);

        const actions = document.createElement("div");
        actions.className = "resource-actions";
        actions.appendChild(makeButton("Edit", function () {
            editingActivityId = activity.id;
            byId("activity-title").value = activity.title;
            byId("activity-date").value = formatDate(activity.activity_date);
            byId("activity-time").value = activity.start_time
                ? String(activity.start_time).slice(0, 5)
                : "";
            byId("activity-description").value = activity.description || "";
            populateActivityDestinations(activity.destination_id);
            byId("activity-dialog-title").textContent = "Edit activity";
            byId("activity-dialog").showModal();
        }));
        actions.appendChild(makeButton("Delete", function () {
            runAction(async function () {
                if (!window.confirm("Delete this activity?")) {
                    return;
                }
                await apiRequest("/activities/" + activity.id, { method: "DELETE" });
                activities = activities.filter(function (item) {
                    return normalizeId(item.id) !== normalizeId(activity.id);
                });
                displayActivities();
            });
        }));
        card.appendChild(actions);
        list.appendChild(card);
    });
}

async function loadWeather(destination) {
    const locationLabel = byId("weather-location");
    const content = byId("weather-content");
    content.replaceChildren();

    try {
        const weather = await apiRequest(
            "/weather?destination=" + encodeURIComponent(destination)
        );
        locationLabel.textContent = weather.location.name + ", " + weather.location.country
            + " · Updated " + weather.current.last_updated;

        const conditionCard = document.createElement("article");
        conditionCard.className = "weather-card weather-condition-card";
        const icon = document.createElement("img");
        icon.alt = weather.current.condition;
        icon.src = String(weather.current.condition_icon).indexOf("//") === 0
            ? "https:" + weather.current.condition_icon
            : weather.current.condition_icon;
        conditionCard.appendChild(icon);
        addText(conditionCard, "h3", weather.current.condition);
        addText(conditionCard, "p", weather.current.temperature_c + "°C · feels like "
            + weather.current.feels_like_c + "°C");
        content.appendChild(conditionCard);

        const details = document.createElement("article");
        details.className = "weather-card";
        addText(details, "h3", "Conditions");
        addText(details, "p", "Humidity: " + weather.current.humidity_percent + "%");
        addText(details, "p", "Wind: " + weather.current.wind_kph + " km/h "
            + weather.current.wind_direction);
        addText(details, "p", "Precipitation: " + weather.current.precipitation_mm + " mm");
        content.appendChild(details);
    } catch (error) {
        locationLabel.textContent = error.message || "Weather is currently unavailable.";
    }
}

// Expenses

async function initExpenses() {
    await Promise.all([
        loadTrips(),
        apiRequest("/expenses").then(function (result) {
            expenses = Array.isArray(result) ? result : [];
        })
    ]);

    const tripSelect = byId("expense-trip");
    const tripFilter = byId("expense-trip-filter");
    fillSelect(tripSelect, trips, "Select a trip", function (trip) {
        return trip.name;
    });
    fillSelect(tripFilter, trips, "All trips", function (trip) {
        return trip.name;
    });

    const dialog = byId("expense-dialog");
    const form = byId("expense-form");
    byId("add-expense-button").addEventListener("click", function () {
        if (trips.length === 0) {
            showNotice("Create a trip before adding an expense.", true);
            return;
        }
        editingExpenseId = null;
        form.reset();
        byId("expense-dialog-title").textContent = "Add an expense";
        dialog.showModal();
    });
    byId("cancel-expense-button").addEventListener("click", function () {
        dialog.close();
    });
    tripFilter.addEventListener("change", displayExpenses);

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const amount = Number(byId("expense-amount").value);
        if (amount <= 0 || !Number.isFinite(amount)) {
            showNotice("Please enter an amount greater than zero.", true);
            return;
        }

        const payload = {
            trip_id: Number(tripSelect.value),
            category: byId("expense-category").value,
            amount: amount,
            currency: byId("expense-currency").value,
            expense_date: byId("expense-date").value,
            description: byId("expense-title").value.trim() || null
        };

        try {
            if (editingExpenseId === null) {
                await apiRequest("/expenses", { method: "POST", body: payload });
            } else {
                await apiRequest("/expenses/" + editingExpenseId, {
                    method: "PATCH",
                    body: payload
                });
            }
            expenses = await apiRequest("/expenses");
            expenses = Array.isArray(expenses) ? expenses : [];
            dialog.close();
            form.reset();
            displayExpenses();
            showNotice("Expense saved.", false);
        } catch (error) {
            showActionError(error);
        }
    });

    displayExpenses();
}

function displayExpenses() {
    const list = byId("expenses-list");
    const emptyState = byId("expenses-empty-state");
    const selectedTrip = byId("expense-trip-filter").value;
    list.replaceChildren();

    let total = 0;
    const visibleExpenses = expenses.filter(function (expense) {
        return !selectedTrip || normalizeId(expense.trip_id) === normalizeId(selectedTrip);
    });

    visibleExpenses.forEach(function (expense) {
        total += Number(expense.amount) || 0;
        const row = document.createElement("article");
        row.className = "expense-card";
        addText(row, "h3", expense.description || expense.category);
        addText(row, "p", String(expense.category) + " · " + formatDate(expense.expense_date));
        addText(row, "p", formatMoney(expense.amount) + " " + (expense.currency || ""));
        const trip = trips.find(function (item) {
            return normalizeId(item.id) === normalizeId(expense.trip_id);
        });
        addText(row, "p", trip ? trip.name : "Trip unavailable");

        const actions = document.createElement("div");
        actions.className = "resource-actions";
        actions.appendChild(makeButton("Edit", function () {
            editingExpenseId = expense.id;
            byId("expense-trip").value = expense.trip_id;
            byId("expense-title").value = expense.description || "";
            byId("expense-amount").value = expense.amount;
            selectStoredValue(byId("expense-currency"), expense.currency || "BAM");
            selectStoredValue(byId("expense-category"), expense.category);
            byId("expense-date").value = formatDate(expense.expense_date);
            byId("expense-dialog-title").textContent = "Edit expense";
            byId("expense-dialog").showModal();
        }));
        actions.appendChild(makeButton("Delete", function () {
            runAction(async function () {
                if (!window.confirm("Delete this expense?")) {
                    return;
                }
                await apiRequest("/expenses/" + expense.id, { method: "DELETE" });
                expenses = expenses.filter(function (item) {
                    return normalizeId(item.id) !== normalizeId(expense.id);
                });
                displayExpenses();
            });
        }));
        row.appendChild(actions);
        list.appendChild(row);
    });

    emptyState.hidden = visibleExpenses.length > 0;
    byId("total-spent").textContent = formatMoney(total);

    const selectedTripData = trips.find(function (trip) {
        return normalizeId(trip.id) === normalizeId(selectedTrip);
    });
    if (selectedTripData) {
        const budget = Number(selectedTripData.budget) || 0;
        byId("total-budget").textContent = formatMoney(budget) + " " + selectedTripData.currency;
        byId("remaining-budget").textContent =
            formatMoney(budget - total) + " " + selectedTripData.currency;
    } else {
        byId("total-budget").textContent = "Select one trip";
        byId("remaining-budget").textContent = "Select one trip";
    }
}

// Packing items

async function initPackingList() {
    await Promise.all([
        loadTrips(),
        apiRequest("/packing-items").then(function (result) {
            packingItems = Array.isArray(result) ? result : [];
        })
    ]);

    const tripSelect = byId("packing-trip");
    const tripFilter = byId("packing-trip-filter");
    fillSelect(tripSelect, trips, "Select a trip", function (trip) {
        return trip.name;
    });
    fillSelect(tripFilter, trips, "All trips", function (trip) {
        return trip.name;
    });

    const dialog = byId("packing-item-dialog");
    const form = byId("packing-item-form");
    byId("add-packing-item-button").addEventListener("click", function () {
        if (trips.length === 0) {
            showNotice("Create a trip before adding packing items.", true);
            return;
        }
        editingPackingItemId = null;
        form.reset();
        if (tripFilter.value) {
            tripSelect.value = tripFilter.value;
        }
        byId("packing-dialog-title").textContent = "Add packing item";
        dialog.showModal();
    });
    byId("cancel-packing-button").addEventListener("click", function () {
        dialog.close();
    });
    tripFilter.addEventListener("change", displayPackingItems);

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const payload = {
            trip_id: Number(tripSelect.value),
            item_name: byId("packing-item-name").value.trim()
        };

        try {
            if (editingPackingItemId === null) {
                await apiRequest("/packing-items", { method: "POST", body: payload });
            } else {
                await apiRequest("/packing-items/" + editingPackingItemId, {
                    method: "PATCH",
                    body: { item_name: payload.item_name }
                });
            }
            packingItems = await apiRequest("/packing-items");
            packingItems = Array.isArray(packingItems) ? packingItems : [];
            dialog.close();
            form.reset();
            displayPackingItems();
            showNotice("Packing item saved.", false);
        } catch (error) {
            showActionError(error);
        }
    });

    displayPackingItems();
}

function displayPackingItems() {
    const list = byId("packing-items-list");
    const emptyState = byId("packing-empty-state");
    const selectedTrip = byId("packing-trip-filter").value;
    const visibleItems = packingItems.filter(function (item) {
        return !selectedTrip || normalizeId(item.trip_id) === normalizeId(selectedTrip);
    });
    list.replaceChildren();

    let packedCount = 0;
    visibleItems.forEach(function (item) {
        const packed = item.is_packed === true || item.is_packed === 1 || item.is_packed === "1";
        if (packed) {
            packedCount++;
        }
        const row = document.createElement("article");
        row.className = "packing-item-card";
        const checkbox = document.createElement("input");
        checkbox.type = "checkbox";
        checkbox.checked = packed;
        checkbox.id = "packed-item-" + item.id;
        const label = document.createElement("label");
        label.htmlFor = checkbox.id;
        label.textContent = item.item_name;
        if (packed) {
            label.classList.add("is-packed");
        }
        checkbox.addEventListener("change", async function () {
            const nextValue = checkbox.checked;
            checkbox.disabled = true;
            try {
                await apiRequest("/packing-items/" + item.id, {
                    method: "PATCH",
                    body: { is_packed: nextValue }
                });
                item.is_packed = nextValue;
                displayPackingItems();
            } catch (error) {
                checkbox.checked = packed;
                showActionError(error);
            } finally {
                checkbox.disabled = false;
            }
        });

        const trip = trips.find(function (candidate) {
            return normalizeId(candidate.id) === normalizeId(item.trip_id);
        });
        row.appendChild(checkbox);
        row.appendChild(label);
        if (trip) {
            addText(row, "p", trip.name);
        }

        const actions = document.createElement("div");
        actions.className = "resource-actions";
        actions.appendChild(makeButton("Edit", function () {
            editingPackingItemId = item.id;
            byId("packing-trip").value = item.trip_id;
            byId("packing-item-name").value = item.item_name;
            byId("packing-dialog-title").textContent = "Edit packing item";
            byId("packing-item-dialog").showModal();
        }));
        actions.appendChild(makeButton("Delete", function () {
            runAction(async function () {
                if (!window.confirm("Delete this packing item?")) {
                    return;
                }
                await apiRequest("/packing-items/" + item.id, { method: "DELETE" });
                packingItems = packingItems.filter(function (candidate) {
                    return normalizeId(candidate.id) !== normalizeId(item.id);
                });
                displayPackingItems();
            });
        }));
        row.appendChild(actions);
        list.appendChild(row);
    });

    emptyState.hidden = visibleItems.length > 0;
    byId("packing-progress").textContent = packedCount + " of "
        + visibleItems.length + " items packed";
    byId("packing-progress-bar").value = visibleItems.length
        ? (packedCount / visibleItems.length) * 100
        : 0;
}

// Admin user management

async function initAdmin() {
    if (!isAdmin()) {
        navigateTo("dashboard");
        return;
    }

    const results = await Promise.all([
        loadAdminUsers(),
        loadTrips(),
        apiRequest("/activities")
    ]);
    const allActivities = Array.isArray(results[2]) ? results[2] : [];
    byId("admin-user-count").textContent = users.length;
    byId("admin-trip-count").textContent = trips.length;
    byId("admin-activity-count").textContent = allActivities.length;

    byId("user-search").addEventListener("input", displayAdminUsers);
    byId("user-role-filter").addEventListener("change", displayAdminUsers);
    byId("cancel-edit-user-button").addEventListener("click", function () {
        byId("edit-user-dialog").close();
    });
    byId("edit-user-form").addEventListener("submit", async function (event) {
        event.preventDefault();
        const userId = byId("edit-user-id").value;
        const payload = {
            name: byId("edit-user-name").value.trim(),
            email: byId("edit-user-email").value.trim(),
            role: byId("edit-user-role").value
        };
        try {
            await apiRequest("/users/" + userId, { method: "PATCH", body: payload });
            users = await apiRequest("/users");
            if (normalizeId(currentUser.id) === normalizeId(userId)) {
                currentUser.name = payload.name;
                currentUser.email = payload.email;
                currentUser.role = payload.role;
                sessionStorage.setItem(USER_STORAGE_KEY, JSON.stringify(currentUser));
                syncRoleNavigation();
            }
            byId("edit-user-dialog").close();
            byId("admin-user-count").textContent = users.length;
            displayAdminUsers();
            showNotice("User updated.", false);
        } catch (error) {
            showActionError(error);
        }
    });

    displayAdminUsers();
}

function displayAdminUsers() {
    const list = byId("admin-users-list");
    const emptyState = byId("admin-users-empty-state");
    const searchTerm = byId("user-search").value.trim().toLowerCase();
    const selectedRole = byId("user-role-filter").value;
    const filteredUsers = users.filter(function (user) {
        const matchesSearch = !searchTerm
            || String(user.name).toLowerCase().indexOf(searchTerm) !== -1
            || String(user.email).toLowerCase().indexOf(searchTerm) !== -1;
        return matchesSearch && (!selectedRole || user.role === selectedRole);
    });

    list.replaceChildren();
    emptyState.hidden = filteredUsers.length > 0;
    filteredUsers.forEach(function (user) {
        const row = document.createElement("tr");
        addText(row, "td", user.name);
        addText(row, "td", user.email);
        addText(row, "td", user.role);
        addText(row, "td", formatDate(user.created_at));
        const actionsCell = document.createElement("td");
        actionsCell.className = "resource-actions";
        actionsCell.appendChild(makeButton("Edit", function () {
            byId("edit-user-id").value = user.id;
            byId("edit-user-name").value = user.name;
            byId("edit-user-email").value = user.email;
            byId("edit-user-role").value = user.role;
            byId("edit-user-dialog").showModal();
        }));
        actionsCell.appendChild(makeButton("Delete", function () {
            runAction(async function () {
                if (!window.confirm("Delete the account for " + user.email + "?")) {
                    return;
                }
                await apiRequest("/users/" + user.id, { method: "DELETE" });
                users = users.filter(function (item) {
                    return normalizeId(item.id) !== normalizeId(user.id);
                });
                byId("admin-user-count").textContent = users.length;
                displayAdminUsers();
            });
        }));
        row.appendChild(actionsCell);
        list.appendChild(row);
    });
}

// Restore the current SPA view. The JWT and user identity survive page refreshes
// in this browser tab; authorization is still enforced by the API.

const firstPage = location.hash.substring(1);
if (firstPage) {
    loadView(firstPage);
} else {
    navigateTo(accessToken ? "dashboard" : "login");
}
