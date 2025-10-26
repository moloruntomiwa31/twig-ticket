# Twig Ticket - Ticket Management System

A ticket management application built with PHP and Twig templating engine.

## Features

- **Authentication**: User registration and login with file-based storage
- **Dashboard**: Statistics overview with quick actions
- **Ticket Management**: Create, read, update, delete tickets
- **Form Validation**: Server-side validation with error handling
- **Responsive Design**: Mobile-friendly interface with Tailwind CSS
- **Toast Notifications**: User feedback system

## Tech Stack

- **Backend**: PHP 8.0+
- **Templating**: Twig 3.0
- **Styling**: Tailwind CSS
- **Storage**: JSON files
- **Server**: PHP built-in server

## Getting Started

### Prerequisites
- PHP 8.0 or higher
- Composer

### Installation

1. Install dependencies:
```bash
cd twig-ticket
composer install
```

2. Start the development server:
```bash
cd public
php -S localhost:8000
```

3. Open your browser and navigate to `http://localhost:8000`

## Project Structure

```
twig-ticket/
├── public/
│   └── index.php          # Main router and entry point
├── src/
│   ├── AuthManager.php    # User authentication logic
│   └── TicketManager.php  # Ticket management logic
├── templates/
│   ├── base.twig          # Base template with navigation
│   └── pages/             # Page templates
├── data/                  # JSON storage files (auto-created)
└── composer.json          # Dependencies
```

## Pages

- **Home**: Landing page with hero section and features
- **Login/Signup**: User authentication forms
- **Dashboard**: Main overview with statistics
- **Tickets**: List all tickets with search and filters
- **New Ticket**: Create new support tickets
- **Edit Ticket**: Update existing ticket details

## Storage

The application uses JSON files for data persistence:
- `data/users.json` - User accounts
- `data/tickets.json` - Ticket data

Files are automatically created when the application runs.