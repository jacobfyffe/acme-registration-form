# ACME Customer Registration System

A small full-stack registration form demonstrating dual-layer (client + server)
input validation, input sanitization, and CSV persistence.

## Screenshots

### Registration form
![The registration form filled out with sample data](screenshots/form.png)

### Client-side validation
Invalid input is caught instantly with a clear error banner before the form is submitted.

![The form showing a validation error banner for an invalid email](screenshots/validation.png)

### Confirmation
![The success page confirming the registration was received](screenshots/success.png)

## Stack

- HTML5 form with semantic sections and native validation attributes
- Vanilla JavaScript for client-side validation and the satisfaction slider
- PHP for server-side validation, sanitization, and CSV writing
- No framework or database; records append to a CSV file

## Features

- Two validation layers: the browser/JS layer gives instant feedback, and the
  PHP layer re-validates everything so the form is safe even if JS is bypassed.
- Server-side allow-listing of radio/checkbox values (gender, contact
  preference, product interests) rather than trusting submitted strings.
- `strip_tags` + `htmlspecialchars` sanitization and length caps on every
  text field.
- CSV output is quote-escaped and guarded against spreadsheet formula
  injection (leading `=`, `+`, `-`, `@` are neutralized).

## Running locally

This project requires PHP. With PHP installed, open a terminal in the project
folder and start the built-in server:

```
php -S localhost:8000
```

Then open http://localhost:8000/index.html in your browser.

Submitting the form writes records to `customers.csv` in the project folder.
That file is intentionally excluded from version control (see below).

> **Note:** This project has a PHP backend, so it requires a PHP server to run
> end to end. It is intended to be run locally (with the command above) or
> deployed to PHP-capable hosting. It is presented here as source code with
> screenshots rather than a static live demo, since the server-side processing
> cannot run on a static host.

## Security note on data storage

For simplicity this project writes submissions to `customers.csv` in the
project directory. **In a production deployment this file would live outside
the web root** so it can never be downloaded directly. The included
`.htaccess` rule blocks direct access as a fallback on Apache shared hosting,
and `.gitignore` keeps any collected data out of version control.

## Files

| File | Purpose |
|------|---------|
| `index.html` | The registration form |
| `style.css` | Styling |
| `form.js` | Client-side validation + slider |
| `process_form.php` | Server-side validation + CSV write |
| `.htaccess` | Blocks direct access to the data file |
| `.gitignore` | Excludes collected data from the repo |