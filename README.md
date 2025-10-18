# Lotificaciones REST API

Complete REST API for Lotificaciones Employee Management System.

## Features

- ✅ RESTful architecture
- ✅ CORS support
- ✅ JSON responses
- ✅ File uploads (employee photos)
- ✅ Server-side pagination & filtering
- ✅ Input validation
- ✅ Error handling
- ✅ Authentication support (API Key/JWT)

## Installation

1. Clone or copy this project to your web server
2. Configure database settings in `.env`
3. Run composer to generate autoloader:
   ```bash
   composer dump-autoload
   ```
4. Ensure `public/uploads/` directory is writable
5. Access the API at: `http://localhost/lotificaciones-api/public/api`

## Configuration

Edit `.env` file to configure:
- Database connection
- API keys
- CORS settings
- Upload limits

## API Endpoints

### Health Check
- `GET /api/health` - Check API status

### Statistics
- `GET /api/stats` - Get employee count and database info

### Employees
- `GET /api/empleados` - Get all employees
- `GET /api/empleados?draw=1&start=0&length=10` - Server-side DataTables format
- `GET /api/empleados/{id}` - Get single employee
- `POST /api/empleados` - Create new employee
- `PUT /api/empleados/{id}` - Update employee
- `DELETE /api/empleados/{id}` - Delete employee
- `POST /api/empleados/{id}/upload` - Upload employee photo

### Reference Data
- `GET /api/puestos` - Get positions list
- `GET /api/departamentos` - Get departments list

## Request Examples

### Create Employee
```bash
curl -X POST http://localhost/lotificaciones-api/public/api/empleados \
  -H "Content-Type: application/json" \
  -d '{
    "nombres": "Juan",
    "apellidos": "Pérez",
    "fecha_nacimiento": "1990-05-15",
    "genero": "M",
    "email": "juan@example.com"
  }'
```

### Get All Employees
```bash
curl http://localhost/lotificaciones-api/public/api/empleados
```

### Update Employee
```bash
curl -X PUT http://localhost/lotificaciones-api/public/api/empleados/1 \
  -H "Content-Type: application/json" \
  -d '{
    "nombres": "Juan Carlos",
    "apellidos": "Pérez García"
  }'
```

### Delete Employee
```bash
curl -X DELETE http://localhost/lotificaciones-api/public/api/empleados/1
```

## Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

### Error Response
```json
{
  "success": false,
  "error": "Error Type",
  "message": "Error description",
  "errors": { ... }
}
```

## Security

### Authentication (Optional)
The API supports two authentication methods:

1. **API Key** - Include in header:
   ```
   X-API-Key: your-api-key-here
   ```

2. **JWT Token** - Include in header:
   ```
   Authorization: Bearer your-jwt-token
   ```

For development, authentication is disabled by default. Enable in production by uncommenting the line in `public/index.php`:
```php
AuthMiddleware::handle();
```

## CORS Configuration

Configure allowed origins in `.env`:
```
CORS_ALLOWED_ORIGINS=http://localhost,http://localhost:8080
```

## Database Schema

The API expects the following MySQL tables:
- `empleados` - Employee records
- `puestos` - Job positions
- `departamentos` - Departments

Use the same database as your frontend project.

## Development

- **Debug Mode**: Set `APP_DEBUG=true` in `.env`
- **Logs**: Check `storage/logs/error.log`
- **Uploads**: Photos stored in `public/uploads/`

## Project Structure

```
lotificaciones-api/
├── app/
│   ├── Controllers/      # Request handlers
│   ├── Models/           # Database models
│   ├── Middleware/       # CORS, Auth
│   ├── Services/         # Response helpers
│   └── Router.php        # Route dispatcher
├── config/
│   └── database.php      # DB configuration
├── public/
│   ├── index.php         # Entry point
│   ├── .htaccess         # URL rewriting
│   └── uploads/          # Photo storage
├── routes/
│   └── api.php           # Route definitions
├── storage/
│   └── logs/             # Error logs
├── .env                  # Configuration
├── .htaccess             # Root rewriting
└── composer.json         # Dependencies
```

## License

Proprietary - Lotificaciones Project

## Support

For issues or questions, contact the development team.
