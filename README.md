# Flask Authentication Module

This is a complete authentication module built with Flask that includes user registration, login, and logout functionality.

## Features

- User registration with username, email, and password
- Secure password hashing using Werkzeug
- Session-based authentication
- Login and logout functionality
- Protected routes (dashboard example)
- SQLite database for storing user data

## Project Structure

```
/workspace/
├── app.py                 # Main Flask application
├── models.py              # Database models (User model)
├── requirements.txt       # Python dependencies
├── auth/                  # Authentication blueprint
│   ├── __init__.py        # Blueprint initialization
│   └── routes.py          # Authentication routes (login, register, logout)
└── templates/auth/        # Authentication templates
    ├── login.html         # Login page
    └── register.html      # Registration page
```

## Installation

1. Install the required packages:
```bash
pip install -r requirements.txt
```

2. Run the application:
```bash
python app.py
```

3. Access the application at `http://127.0.0.1:5000`

## Routes

- `GET /` - Home page
- `GET|POST /auth/login` - Login page
- `GET|POST /auth/register` - Registration page
- `GET /auth/logout` - Logout
- `GET /dashboard` - Protected dashboard page

## Security Features

- Passwords are securely hashed using Werkzeug's `generate_password_hash`
- Session management for maintaining user state
- Protection against basic CSRF attacks through Flask's session handling
- Input validation on registration form

## Database

The application uses SQLite for simplicity, with a User model containing:
- id (Primary Key)
- username (Unique)
- email (Unique)
- password_hash
- created_at (Timestamp)
- is_active (Boolean)

## Usage

1. Visit `/auth/register` to create a new account
2. Use `/auth/login` to sign in
3. Access `/dashboard` to see a protected route
4. Use `/auth/logout` to sign out

## Customization

To adapt this module to your needs:

1. Change the SECRET_KEY in `app.py`
2. Modify the User model in `models.py` to add more fields
3. Update templates in `templates/auth/` for styling
4. Add more protected routes by checking for session data