# Supabase Task Management API

A complete Laravel 10 API for task management integrated with Supabase Auth, PostgreSQL, and Storage.

## Features

✅ **Supabase JWT Authentication** - Secure token verification using RS256
✅ **PostgreSQL Database** - Tasks table with full schema
✅ **File Storage** - Upload/download attachments with signed URLs
✅ **CRUD Operations** - Complete task management endpoints
✅ **Authorization** - Fine-grained access control (creator/assignee)
✅ **Error Handling** - Comprehensive validation and error responses
✅ **API Documentation** - Complete endpoint documentation with examples

---

## Table of Contents

- [Prerequisites](#prerequisites)
- [Supabase Setup](#supabase-setup)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database Migration](#database-migration)
- [Running the Server](#running-the-server)
- [API Endpoints](#api-endpoints)
- [Project Structure](#project-structure)
- [JWT Verification Explanation](#jwt-verification-explanation)
- [Troubleshooting](#troubleshooting)

---

## Prerequisites

### System Requirements

- PHP 8.1 or higher
- Composer (latest version)
- PostgreSQL client (optional, for manual queries)
- Git

### Required Accounts

1. **Supabase Account** (https://supabase.com)
   - Create a new project
   - Enable PostgreSQL database
   - Generate Service Role Key
   - Create private storage bucket

### Optional Tools

- Postman (for API testing)
- curl (command-line testing)
- VS Code or preferred IDE

---

## Supabase Setup

### 1. Create Supabase Project

1. Go to https://app.supabase.com
2. Click "New Project"
3. Enter project name (e.g., "task-api")
4. Set a strong database password
5. Choose region closest to you
6. Click "Create new project"
7. Wait for initialization (2-3 minutes)

### 2. Get Connection Details

1. In Supabase Dashboard, go to **Settings → Database**
2. Note the following:
   - **Host**: `db.your-project-ref.supabase.co`
   - **Database**: `postgres`
   - **User**: `postgres`
   - **Password**: (the password you set)
   - **Port**: `5432`

3. Go to **Settings → API**
   - **Project URL**: `https://your-project-ref.supabase.co`
   - **Service Role Key**: Copy this (keep it secret!)

### 3. Enable pgcrypto Extension

1. In Supabase Dashboard, go to **SQL Editor**
2. Click "New Query"
3. Paste and execute:
   ```sql
   CREATE EXTENSION IF NOT EXISTS "pgcrypto";
   ```

### 4. Create Storage Bucket

1. In Supabase Dashboard, go to **Storage**
2. Click "Create a new bucket"
3. Name: `attachments`
4. **Uncheck** "Public bucket" (make it private)
5. Click "Create bucket"

### 5. Create Tasks Table

Option A: Using SQL Editor

1. Go to **SQL Editor → New Query**
2. Copy entire schema from `supabase.sql` (provided in project)
3. Execute the SQL

Option B: Using Laravel Migration (recommended)

```bash
php artisan migrate
```

---

## Installation

### 1. Clone or Download Project

```bash
cd /path/to/your/projects
# If cloning from git
git clone <repository-url> supabase-api
cd supabase-api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Generate Application Key

```bash
php artisan key:generate
```

---

## Configuration

### 1. Copy Environment File

```bash
cp .env.example .env
```

### 2. Set Database Configuration

Open `.env` and update:

```env
# Database - Supabase PostgreSQL
DB_CONNECTION=pgsql
DB_HOST=db.your-project-ref.supabase.co
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=your-database-password
```

### 3. Set Supabase Configuration

```env
SUPABASE_URL=https://your-project-ref.supabase.co
SUPABASE_SERVICE_ROLE_KEY=eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
SUPABASE_JWKS_URL=https://your-project-ref.supabase.co/auth/v1/.well-known/jwks.json
SUPABASE_BUCKET=attachments
```

### 4. Verify Connection

Test database connection:

```bash
php artisan tinker
DB::connection()->getPdo();
# Should return PDO object without errors
exit
```

---

## Database Migration

### Run Migrations

```bash
php artisan migrate
```

This will:
1. Enable `pgcrypto` extension
2. Create `tasks` table with proper schema
3. Create indexes for performance

### Verify Schema

Check that table exists:

```bash
php artisan tinker
DB::table('tasks')->count();
# Should return: 0 (empty table, no errors)
exit
```

Or use SQL Editor in Supabase:

```sql
SELECT * FROM public.tasks LIMIT 1;
```

---

## Running the Server

### Development Server

```bash
php artisan serve
```

Server runs at: `http://localhost:8000`

### Production

For production, use a proper web server:

```bash
# Using Laravel Octane (if installed)
php artisan octane:start --host=0.0.0.0 --port=8000

# Or use Apache/Nginx with Laravel
# See: https://laravel.com/docs/10.x/deployment
```

---

## API Endpoints

### Health Check

```bash
curl http://localhost:8000/api/me
# Returns: 401 Unauthorized (expected without token)
```

### Get Auth User

```bash
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### List Tasks

```bash
curl -X GET http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### Create Task

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Sample Task",
    "description": "Task description",
    "due_date": "2024-12-31 17:00:00",
    "assignee_id": "550e8400-e29b-41d4-a716-446655440000",
    "priority": "medium"
  }'
```

### Update Task

```bash
curl -X PUT http://localhost:8000/api/tasks/{task_id} \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "is_completed": true
  }'
```

### Delete Task

```bash
curl -X DELETE http://localhost:8000/api/tasks/{task_id} \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### Upload File with Task

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -F "title=Task with File" \
  -F "description=Description" \
  -F "due_date=2024-12-31 17:00:00" \
  -F "assignee_id=550e8400-e29b-41d4-a716-446655440000" \
  -F "priority=high" \
  -F "attachment=@/path/to/file.pdf"
```

See [docs/API.md](docs/API.md) for complete endpoint documentation.

---

## Project Structure

```
supabase-api/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── TaskController.php       # CRUD operations
│   │   ├── Middleware/
│   │   │   └── SupabaseAuthMiddleware.php  # JWT verification
│   │   └── Kernel.php                  # Middleware registration
│   └── Services/
│       └── SupabaseStorageService.php   # File upload/download
├── config/
│   └── services.php                    # Supabase configuration
├── database/
│   └── migrations/
│       └── 2024_01_01_create_tasks_table.php  # Schema
├── routes/
│   └── api.php                        # API routes
├── docs/
│   └── API.md                         # Complete API documentation
├── .env.example                       # Environment template
├── composer.json                      # PHP dependencies
└── README.md                          # This file
```

### Key Files Explained

| File | Purpose |
|------|---------|
| `SupabaseAuthMiddleware.php` | Verifies JWT tokens using JWKS and RS256 |
| `SupabaseStorageService.php` | Handles file uploads/downloads with signed URLs |
| `TaskController.php` | All CRUD business logic and authorization |
| `2024_01_01_create_tasks_table.php` | PostgreSQL schema definition |
| `.env.example` | Configuration template for setup |

---

## JWT Verification Explanation

### Overview

The `SupabaseAuthMiddleware` verifies JWT tokens from Supabase using the following process:

```
Request → Extract Bearer Token → Decode Header (get kid)
→ Fetch JWKS from Supabase → Find matching key by kid
→ Convert JWK to PEM → Verify RS256 signature → Extract claims
→ Validate expiration → Attach user to request
```

### Step-by-Step Process

#### 1. Extract Bearer Token

```php
$authHeader = $request->header('Authorization');
// Example: "Bearer eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9..."
$token = substr($authHeader, 7); // Remove "Bearer " prefix
```

#### 2. Decode Token Header (without verification)

JWT tokens have 3 parts separated by dots: `header.payload.signature`

```php
$tokenParts = explode('.', $token); // [header, payload, signature]
$header = json_decode(base64_decode($tokenParts[0]));
// Returns: { "alg": "RS256", "kid": "...", "type": "JWT" }
```

The `kid` (key ID) identifies which key signed the token.

#### 3. Fetch JWKS from Supabase

JWKS (JSON Web Key Set) contains public keys for verification:

```php
$jwksUrl = config('services.supabase.jwks_url');
// https://project-ref.supabase.co/auth/v1/.well-known/jwks.json

$response = Http::get($jwksUrl);
// Returns array of keys with kid, kty (RSA), n, e, etc.
```

JWKS is cached for 1 hour to reduce API calls.

#### 4. Find Matching Key by kid

```php
foreach ($jwks['keys'] as $jwk) {
    if ($jwk['kid'] === $header->kid) {
        $key = $jwk; // Found!
        break;
    }
}
```

#### 5. Convert JWK to PEM Format

JWK (JSON Web Key) contains RSA components (n, e). We convert to PEM using phpseclib3:

```php
// n = modulus (large number)
// e = public exponent (usually 65537)

$rsa = RSA::loadFormat('PKCS8', '')
    ->withModulus(new BigInteger($n, 256))
    ->withPublicExponent(new BigInteger($e, 256));

$pemPublicKey = $rsa->toString('PKCS8');
// Returns standard PEM format:
// -----BEGIN PUBLIC KEY-----
// MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA...
// -----END PUBLIC KEY-----
```

#### 6. Verify RS256 Signature

RS256 (RSA Signature with SHA-256) verification:

```php
$decoded = JWT::decode($token, new Key($pemPublicKey, 'RS256'));
// Validates:
// - Signature is valid (only Supabase's private key could have created it)
// - Token structure is correct
// - Claims are extracted
```

#### 7. Validate Expiration

```php
if (isset($decoded->exp) && $decoded->exp < time()) {
    throw new Exception('Token expired');
}
// exp = Unix timestamp of expiration
```

#### 8. Attach User to Request

```php
$request->supabaseUserId = $decoded->sub; // User UUID
$request->supabaseUser = $decoded; // Full claims object
```

### Why RS256?

RS256 is asymmetric encryption:
- **Private Key** (Supabase secret) - signs tokens
- **Public Key** (publicly available) - verifies tokens

Only Supabase can create valid tokens, but anyone with public key can verify.

### Security Flow

```
Supabase Server                           Your API Server
      |                                        |
      |--- Sign JWT with private key          |
      |    RS256 signature                    |
      |-------- JWT TOKEN ----------------->|
      |                                       |
      |                                  Get JWKS (public keys)
      |                                       |
      |<-------------- JWKS Request ---------|
      |
      | Public keys (no secrets)
      |---------- Public Keys ------------->|
      |                                       |
      |                                  Verify signature
      |                                  Check expiration
      |                                       |
      |                           ✓ Token Valid → Allow request
      |                           ✗ Token Invalid → 401
```

### Token Claims Example

```json
{
  "sub": "550e8400-e29b-41d4-a716-446655440000",  // User ID
  "email": "user@example.com",
  "email_confirmed_at": "2024-01-15T10:30:00Z",
  "iat": 1705318200,                               // Issued at
  "exp": 1705321800,                               // Expires
  "aud": "authenticated",
  "role": "authenticated"
}
```

---

## Troubleshooting

### Issue: "SUPABASE_URL not configured"

**Solution**: Set `SUPABASE_URL` in `.env`:
```env
SUPABASE_URL=https://your-project-ref.supabase.co
```

### Issue: "Failed to fetch JWKS from Supabase"

**Possible causes**:
1. Invalid `SUPABASE_JWKS_URL`
2. Network/firewall blocking Supabase
3. Supabase service down

**Solution**:
```bash
# Test connectivity
curl https://your-project-ref.supabase.co/auth/v1/.well-known/jwks.json
```

### Issue: "Database connection refused"

**Possible causes**:
1. Wrong DB credentials in `.env`
2. IP not whitelisted in Supabase
3. Network connectivity issue

**Solution**:
```bash
# Check connection
php artisan tinker
DB::connection()->getPdo();

# Verify .env variables
grep DB_ .env
```

### Issue: "SQLSTATE[08006]" - PostgreSQL Connection Error

**Check**:
1. DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD in `.env`
2. IP address whitelisted in Supabase Network settings
3. pgcrypto extension installed

**Solution**:
```bash
# Recreate connection
php artisan cache:clear
php artisan config:clear

# Test again
php artisan tinker
DB::connection()->getPdo();
```

### Issue: "401 Unauthorized" for all requests

**Check**:
1. Bearer token is valid (not expired)
2. Token is from correct Supabase project
3. Authorization header format: `Bearer <token>`

**Solution**:
```bash
# Verify token is valid
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"

# Check logs for details
tail -f storage/logs/laravel.log
```

### Issue: File upload returns "Failed to upload file"

**Check**:
1. SUPABASE_SERVICE_ROLE_KEY is set correctly
2. File MIME type is allowed (JPEG, PNG, PDF)
3. File size < 10MB
4. Storage bucket "attachments" exists and is private

**Solution**:
```bash
# Verify service role key is valid
grep SUPABASE_SERVICE_ROLE_KEY .env

# Check bucket exists in Supabase Dashboard
# Storage → Buckets → Should see "attachments"
```

### Debug Mode

Enable debug logging:

```bash
# In .env
APP_DEBUG=true
LOG_LEVEL=debug

# View logs
tail -f storage/logs/laravel.log
```

---

## Environment Variables Reference

```env
# Application
APP_NAME=Supabase-API
APP_ENV=local
APP_KEY=                    # Run: php artisan key:generate
APP_DEBUG=true
APP_URL=http://localhost

# Database - Supabase PostgreSQL
DB_CONNECTION=pgsql
DB_HOST=db.your-project-ref.supabase.co
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=your-strong-password

# Supabase
SUPABASE_URL=https://your-project-ref.supabase.co
SUPABASE_SERVICE_ROLE_KEY=your-service-role-key-here
SUPABASE_JWKS_URL=https://your-project-ref.supabase.co/auth/v1/.well-known/jwks.json
SUPABASE_BUCKET=attachments

# Logging
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

---

## SQL Schema Reference

The migration creates this schema:

```sql
CREATE TABLE public.tasks (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    creator_id uuid NOT NULL,
    assignee_id uuid NOT NULL,
    title text NOT NULL,
    description text,
    due_date timestamptz NOT NULL,
    priority text NOT NULL CHECK (priority IN ('low','medium','high')) DEFAULT 'medium',
    is_completed boolean DEFAULT false,
    attachment_key text,
    attachment_mime text,
    created_at timestamptz DEFAULT now(),
    updated_at timestamptz DEFAULT now()
);

CREATE INDEX idx_tasks_assignee ON public.tasks (assignee_id);
CREATE INDEX idx_tasks_due_date ON public.tasks (due_date);
CREATE INDEX idx_tasks_creator ON public.tasks (creator_id);
```

---

## Additional Resources

- [Supabase Documentation](https://supabase.com/docs)
- [Laravel 10 Documentation](https://laravel.com/docs/10.x)
- [JWT.io](https://jwt.io)
- [JWKS Documentation](https://datatracker.ietf.org/doc/html/rfc7517)
- [RS256 (RSASSA-PKCS1-v1_5 with SHA-256)](https://tools.ietf.org/html/rfc7518#section-3.3)

---

## Support

For issues:

1. Check [Troubleshooting](#troubleshooting) section
2. Review `storage/logs/laravel.log`
3. Enable `APP_DEBUG=true` for detailed errors
4. Check [API Documentation](docs/API.md)

---

## License

This project is open source and available under the MIT License.

---

**Ready to deploy? Check the Laravel deployment guide:**
https://laravel.com/docs/10.x/deployment
