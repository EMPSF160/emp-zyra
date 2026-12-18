<?php
// Central config for the employee portal.
// Edit these values to match your local MySQL/XAMPP setup.

declare(strict_types=1);

// Database settings
const DB_HOST = 'localhost';
const DB_NAME = 'employee_portal';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

// App settings
const APP_SESSION_NAME = 'employee_portal_session';

// Login defaults
const PASSWORD_MIN_LENGTH = 8;

// One-time setup seed (MD account)
// IMPORTANT: Change these values for your real deployment.
const SEED_MD_USERNAME = 'maari';
const SEED_MD_PASSWORD = 'maari01';
const SEED_MD_FULL_NAME = 'MD Admin';

// Upload settings
const UPLOAD_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
const UPLOAD_MAX_BYTES = 10 * 1024 * 1024; // 10MB

// Security settings (keep enabled for now)
const ENABLE_STRICT_TYPES = true;

