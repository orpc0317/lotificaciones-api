# Lotificaciones API - Complete Documentation

## 🎯 Overview

This REST API provides complete backend functionality for the Lotificaciones Employee Management System. It's a standalone project that handles all database operations, file uploads, and business logic.

---

## 📁 Project Structure

```
lotificaciones-api/
├── app/
│   ├── Controllers/
│   │   └── EmpleadoController.php    # Employee request handlers
│   ├── Models/
│   │   └── EmpleadoModel.php         # Database operations
│   ├── Middleware/
│   │   ├── CorsMiddleware.php        # CORS headers
│   │   └── AuthMiddleware.php        # API authentication
│   ├── Services/
│   │   └── ResponseService.php       # Standardized responses
│   └── Router.php                     # Route dispatcher
├── config/
│   └── database.php                   # Database configuration
├── public/
│   ├── index.php                      # API entry point
│   ├── .htaccess                      # URL rewriting
│   └── uploads/                       # Photo storage
├── routes/
│   └── api.php                        # Route definitions
├── storage/
│   └── logs/                          # Error logs
├── .env                               # Environment configuration
├── .htaccess                          # Root URL rewriting
├── composer.json                      # Autoloader config
└── README.md                          # Basic documentation
```

---

## ⚙️ Installation & Setup

### Step 1: Copy Project
```bash
# The project is already created at:
c:\xampp\htdocs\lotificaciones-api\
```

### Step 2: Configure Environment
Edit `.env` file:
```ini
# Database (uses same DB as frontend)
DB_HOST=localhost
DB_NAME=lotificaciones
DB_USER=root
DB_PASS=Clave01*

# API Configuration
API_VERSION=v1
API_KEY=your-secure-api-key-here-change-in-production
JWT_SECRET=your-jwt-secret-key-change-in-production

# Environment
APP_ENV=development
APP_DEBUG=true

# CORS Settings (add your frontend URL)
CORS_ALLOWED_ORIGINS=http://localhost,http://localhost/lotificaciones
CORS_ALLOWED_METHODS=GET,POST,PUT,DELETE,OPTIONS
CORS_ALLOWED_HEADERS=Content-Type,Authorization,X-API-Key
```

### Step 3: Generate Autoloader
```bash
cd c:\xampp\htdocs\lotificaciones-api
composer dump-autoload
```

### Step 4: Set Permissions
Ensure these directories are writable:
- `public/uploads/`
- `public/uploads/thumbs/`
- `storage/logs/`

### Step 5: Test API
```bash
php test-api.php
# Should output: {"success":true,"message":"API is running",...}
```

---

## 🌐 API Endpoints

### Base URL
```
http://localhost/lotificaciones-api/public/api
```

### 1. Health Check
```
GET /api/health
```
**Response:**
```json
{
  "success": true,
  "message": "API is running",
  "version": "v1",
  "timestamp": "2025-10-17 16:42:58"
}
```

---

### 2. Get All Employees
```
GET /api/empleados
```
**Response:**
```json
{
  "success": true,
  "message": "",
  "data": [
    {
      "id": 1,
      "codigo": "EMP001",
      "nombres": "Juan",
      "apellidos": "Pérez",
      "edad": 35,
      "fecha_nacimiento": "1990-05-15",
      "genero": "M",
      "email": "juan@example.com",
      "telefono": "555-1234",
      "direccion": "Calle Principal 123",
      "ciudad": "Ciudad",
      "puesto_id": 1,
      "puesto_nombre": "Gerente",
      "departamento_id": 1,
      "departamento_nombre": "Administración",
      "foto": "image.jpg",
      "thumbnail": "uploads/thumbs/image.jpg",
      "comentarios": "..."
    }
  ]
}
```

---

### 3. Get Employee by ID
```
GET /api/empleados/{id}
```
**Parameters:**
- `id` (path) - Employee ID

**Response:**
```json
{
  "success": true,
  "message": "",
  "data": {
    "id": 1,
    "codigo": "EMP001",
    "nombres": "Juan",
    ...
  }
}
```

**Error Response (404):**
```json
{
  "success": false,
  "error": "Not Found",
  "message": "Empleado no encontrado"
}
```

---

### 4. Create Employee
```
POST /api/empleados
Content-Type: application/json
```

**Request Body:**
```json
{
  "nombres": "María",
  "apellidos": "García",
  "fecha_nacimiento": "1992-08-20",
  "genero": "F",
  "email": "maria@example.com",
  "telefono": "555-5678",
  "direccion": "Av. Central 456",
  "ciudad": "Ciudad",
  "puesto_id": 2,
  "departamento_id": 1,
  "comentarios": "Nueva empleada"
}
```

**Required Fields:**
- `nombres` (string)
- `apellidos` (string)
- `fecha_nacimiento` (string, format: YYYY-MM-DD)
- `genero` (string, values: 'M', 'F', 'Otro')

**Response (201):**
```json
{
  "success": true,
  "message": "Empleado creado exitosamente",
  "data": {
    "id": 5,
    "codigo": "EMP67458abc12",
    ...
  }
}
```

**Validation Error (422):**
```json
{
  "success": false,
  "error": "Validation Error",
  "message": "Validation failed",
  "errors": {
    "nombres": "El nombre es requerido",
    "email": "El formato del email no es válido"
  }
}
```

---

### 5. Update Employee
```
PUT /api/empleados/{id}
Content-Type: application/json
```

**Request Body:**
```json
{
  "nombres": "María José",
  "apellidos": "García López",
  "email": "mariaj@example.com",
  "telefono": "555-9999"
}
```

**Note:** Only include fields you want to update.

**Response (200):**
```json
{
  "success": true,
  "message": "Empleado actualizado exitosamente",
  "data": {
    "id": 5,
    ...
  }
}
```

---

### 6. Delete Employee
```
DELETE /api/empleados/{id}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Empleado eliminado exitosamente",
  "data": null
}
```

**Note:** This also deletes associated photo files (original and thumbnail).

---

### 7. Upload Employee Photo
```
POST /api/empleados/{id}/upload
Content-Type: multipart/form-data
```

**Form Data:**
- `foto` (file) - Image file (JPEG, PNG, or GIF)

**Response (200):**
```json
{
  "success": true,
  "message": "Foto actualizada exitosamente",
  "data": {
    "id": 5,
    "foto": "67458abc12_photo.jpg",
    "thumbnail": "uploads/thumbs/67458abc12_photo.jpg",
    ...
  }
}
```

**File Validation:**
- Max size: 2MB
- Allowed types: image/jpeg, image/png, image/gif
- Validates actual file content (not just extension)

---

### 8. Validate Employee Age ⭐ NEW
```
POST /api/empleados/validate-age
Content-Type: application/json
```

**Purpose:** Validates if an employee can be hired based on age, contract type, and parental consent according to business rules.

**Request Body:**
```json
{
  "fecha_nacimiento": "2010-01-01",
  "tipo_contrato": "part-time",
  "parental_consent": true
}
```

**Parameters:**
- `fecha_nacimiento` (string, required) - Date of birth (YYYY-MM-DD)
- `tipo_contrato` (string, optional) - "full-time", "part-time", or "internship" (default: "full-time")
- `parental_consent` (boolean, optional) - Whether parental consent is provided (default: false)

**Response (Valid - Adult):**
```json
{
  "success": true,
  "message": "",
  "data": {
    "valid": true,
    "age": 25,
    "is_minor": false,
    "messages": [
      "Employee meets all age requirements."
    ],
    "warnings": [],
    "restrictions": []
  }
}
```

**Response (Valid - Minor with restrictions):**
```json
{
  "success": true,
  "message": "",
  "data": {
    "valid": true,
    "age": 15,
    "is_minor": true,
    "messages": [],
    "warnings": [
      "Employee is a minor (age 15).",
      "Parental consent is required."
    ],
    "restrictions": [
      "Maximum 20 hours per week.",
      "Cannot work between 10 PM and 6 AM.",
      "Cannot work during school hours.",
      "Cannot operate heavy machinery."
    ]
  }
}
```

**Response (Invalid):**
```json
{
  "success": true,
  "message": "",
  "data": {
    "valid": false,
    "age": 15,
    "is_minor": true,
    "messages": [
      "Employees under 16 require parental consent.",
      "Please provide parental consent documentation."
    ],
    "warnings": [],
    "restrictions": []
  }
}
```

**Business Rules:**
| Age Range | Full-Time | Part-Time | Parental Consent | Max Hours/Week |
|-----------|-----------|-----------|------------------|----------------|
| Under 14  | ❌ | ❌ | N/A | N/A |
| 14-15     | ❌ | ✅ | ✅ Required | 20 |
| 16-17     | ⚠️ Restricted | ✅ | ❌ Optional | 40 |
| 18+       | ✅ | ✅ | ❌ | No limit |

---

### 9. Get Positions List
```
GET /api/puestos
```

**Response:**
```json
{
  "success": true,
  "message": "",
  "data": [
    {"id": 1, "nombre": "Gerente"},
    {"id": 2, "nombre": "Supervisor"},
    {"id": 3, "nombre": "Empleado"}
  ]
}
```

---

### 10. Get Departments List
```
GET /api/departamentos
```

**Response:**
```json
{
  "success": true,
  "message": "",
  "data": [
    {"id": 1, "nombre": "Administración"},
    {"id": 2, "nombre": "Ventas"},
    {"id": 3, "nombre": "Producción"}
  ]
}
```

---

### 10. Get Statistics
```
GET /api/stats
```

**Response:**
```json
{
  "success": true,
  "message": "",
  "data": {
    "total": 45,
    "database": "lotificaciones"
  }
}
```

---

### 11. Server-Side DataTables
```
GET /api/empleados?draw=1&start=0&length=10&search[value]=juan
```

**Parameters:**
- `draw` (int) - DataTables draw counter
- `start` (int) - Record offset (pagination)
- `length` (int) - Records per page
- `search[value]` (string) - Global search term
- `order[0][column]` (int) - Column index to sort by
- `order[0][dir]` (string) - Sort direction ('asc' or 'desc')

**Advanced Filters:**
- `filter_id` (int) - Exact employee ID match
- `filter_nombres` (string) - Name LIKE search
- `filter_apellidos` (string) - Last name LIKE search
- `filter_genero` (string) - Gender (M/F/Otro)
- `filter_departamento` (int) - Department ID
- `filter_puesto` (int) - Position ID
- `filter_edad_min` (int) - Minimum age
- `filter_edad_max` (int) - Maximum age
- `filter_fecha_nacimiento_desde` (string) - Birth date from
- `filter_fecha_nacimiento_hasta` (string) - Birth date to

**Response:**
```json
{
  "success": true,
  "message": "",
  "data": {
    "draw": 1,
    "recordsTotal": 45,
    "recordsFiltered": 5,
    "data": [...]
  }
}
```

---

## 🔒 Authentication

### API Key Authentication
Include in request header:
```
X-API-Key: your-api-key-here
```

### JWT Token Authentication
Include in request header:
```
Authorization: Bearer your-jwt-token-here
```

### Development Mode
Authentication is **disabled** by default in development mode.

To enable authentication in production:
1. Set `APP_ENV=production` in `.env`
2. Uncomment this line in `public/index.php`:
   ```php
   AuthMiddleware::handle();
   ```

---

## 🌍 CORS Configuration

The API automatically handles CORS for cross-origin requests.

**Configure allowed origins in `.env`:**
```ini
CORS_ALLOWED_ORIGINS=http://localhost,http://localhost/lotificaciones,https://yourdomain.com
```

**Preflight Requests:**
The API automatically handles `OPTIONS` requests for CORS preflight.

---

## 📝 Response Format

### Success Response
```json
{
  "success": true,
  "message": "Optional success message",
  "data": { ... }
}
```

### Error Response
```json
{
  "success": false,
  "error": "Error Type",
  "message": "Human-readable error message",
  "errors": {
    "field1": "Error for field1",
    "field2": "Error for field2"
  }
}
```

### HTTP Status Codes
- `200` - Success
- `201` - Created
- `204` - No Content
- `400` - Bad Request
- `401` - Unauthorized
- `404` - Not Found
- `422` - Validation Error
- `500` - Internal Server Error

---

## 🧪 Testing the API

### Using cURL

**Health Check:**
```bash
curl http://localhost/lotificaciones-api/public/api/health
```

**Get All Employees:**
```bash
curl http://localhost/lotificaciones-api/public/api/empleados
```

**Get Single Employee:**
```bash
curl http://localhost/lotificaciones-api/public/api/empleados/1
```

**Create Employee:**
```bash
curl -X POST http://localhost/lotificaciones-api/public/api/empleados \
  -H "Content-Type: application/json" \
  -d '{
    "nombres": "Test",
    "apellidos": "User",
    "fecha_nacimiento": "1995-01-01",
    "genero": "M"
  }'
```

**Update Employee:**
```bash
curl -X PUT http://localhost/lotificaciones-api/public/api/empleados/1 \
  -H "Content-Type: application/json" \
  -d '{"email": "newemail@example.com"}'
```

**Delete Employee:**
```bash
curl -X DELETE http://localhost/lotificaciones-api/public/api/empleados/1
```

**Upload Photo:**
```bash
curl -X POST http://localhost/lotificaciones-api/public/api/empleados/1/upload \
  -F "foto=@/path/to/photo.jpg"
```

### Using PHP CLI
```bash
php test-api.php
```

### Using Postman
Import the following collection: (Create manually with above endpoints)

---

## 🔧 Troubleshooting

### Issue: 404 Not Found
**Solution:** Ensure `.htaccess` files exist and `mod_rewrite` is enabled in Apache.

### Issue: CORS Errors
**Solution:** Add your frontend URL to `CORS_ALLOWED_ORIGINS` in `.env`.

### Issue: Database Connection Failed
**Solution:** Verify database credentials in `.env` and ensure MySQL is running.

### Issue: Permission Denied (uploads)
**Solution:** Make `public/uploads/` writable:
```bash
chmod -R 755 public/uploads/
```

### Issue: Composer Autoload Not Found
**Solution:** Run:
```bash
composer dump-autoload
```

---

## 📊 Database Schema

The API uses the same database as the frontend:

**Tables:**
- `empleados` - Employee records
- `puestos` - Job positions
- `departamentos` - Departments

**Key Fields in `empleados`:**
- `id` (int, primary key)
- `codigo` (varchar, unique employee code)
- `nombres` (varchar, required)
- `apellidos` (varchar, required)
- `fecha_nacimiento` (date, required)
- `edad` (int, auto-calculated)
- `genero` (enum: 'M', 'F', 'Otro')
- `foto` (varchar, filename)
- `puesto_id` (int, foreign key)
- `departamento_id` (int, foreign key)
- `email`, `telefono`, `direccion`, `ciudad` (varchar, optional)
- `comentarios` (text, optional)

---

## 🚀 Deployment

### Production Checklist

1. **Environment Configuration**
   - Set `APP_ENV=production`
   - Set `APP_DEBUG=false`
   - Change `API_KEY` and `JWT_SECRET` to strong values

2. **Security**
   - Enable `AuthMiddleware` in `public/index.php`
   - Configure proper CORS origins
   - Use HTTPS in production

3. **File Permissions**
   - `public/uploads/` should be writable (755)
   - `storage/logs/` should be writable (755)
   - `.env` should NOT be publicly accessible

4. **Database**
   - Use a dedicated database user (not root)
   - Limit user permissions to necessary operations

5. **Server Configuration**
   - Enable `mod_rewrite` for Apache
   - Configure proper error pages
   - Set up SSL certificate

---

## 📚 Additional Notes

### Features Preserved from Frontend
✅ All database operations
✅ File upload handling
✅ Thumbnail generation
✅ Server-side pagination
✅ Advanced filtering
✅ Data validation
✅ Error handling
✅ Photo management

### Architecture Benefits
✅ Complete separation from frontend
✅ Can serve multiple clients (web, mobile, desktop)
✅ Scalable and maintainable
✅ RESTful best practices
✅ Standardized responses
✅ Centralized business logic

---

## 📞 Support

For issues or questions:
1. Check logs in `storage/logs/error.log`
2. Enable debug mode: `APP_DEBUG=true`
3. Test with `test-api.php`
4. Review this documentation

---

**Created:** October 17, 2025
**Version:** 1.0.0
**Project:** Lotificaciones Employee Management System
