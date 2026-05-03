# MedNet Salud MVP

MVP funcional de plataforma web academica para el area de la salud, construida sin frameworks con PHP, MySQL/MariaDB, `mysqli`, HTML, CSS y JavaScript.

## Que incluye

- API REST en PHP puro.
- Acceso a base de datos con `mysqli`.
- Gestion basica de usuarios: crear y listar usuarios, login con `password_hash` y `password_verify`.
- Gestion de asignaturas: crear y listar.
- Creacion de casos clinicos usando transaccion:
  1. inserta en `contenidos`,
  2. inserta en `casos_clinicos`,
  3. inserta preguntas y opciones.
- Respuesta del estudiante a casos clinicos.
- Resultados basicos: respuestas, aciertos de opcion multiple y nota automatica sobre 5.
- Frontend minimo funcional para login, asignaturas, usuarios, casos y vista/respuesta de caso.

## Estructura

```text
mednet/
├── api/
│   ├── .htaccess
│   └── index.php
├── config/
│   ├── config.php
│   └── database.php
├── controllers/
│   ├── AuthController.php
│   ├── BaseController.php
│   ├── ClinicalCaseController.php
│   ├── ResponseController.php
│   ├── SubjectController.php
│   └── UserController.php
├── database/
│   ├── schema.sql
│   └── seed_demo.sql
├── models/
│   ├── ClinicalCase.php
│   ├── StudentResponse.php
│   ├── Subject.php
│   └── User.php
├── public/
│   ├── css/styles.css
│   ├── js/*.js
│   ├── asignaturas.html
│   ├── caso.html
│   ├── casos.html
│   ├── index.html
│   ├── login.html
│   └── usuarios.html
├── routes/
│   └── api.php
├── .htaccess
├── index.php
└── README.md
```

## Instalacion local en XAMPP, WAMP, MAMP o Apache

1. Copia la carpeta `mednet` dentro del directorio publico de Apache. En XAMPP suele ser:

   ```text
   C:\xampp\htdocs\mednet
   ```

   En Linux puede ser:

   ```text
   /opt/lampp/htdocs/mednet
   ```

2. Crea la base de datos importando:

   ```text
   mednet/database/schema.sql
   ```

   Puedes importarlo desde phpMyAdmin o por consola:

   ```bash
   mysql -u root -p < database/schema.sql
   ```

3. Opcionalmente importa usuarios demo:

   ```bash
   mysql -u root -p lms_salud < database/seed_demo.sql
   ```

   Credenciales demo:

   - Docente: `docente@demo.com` / `123456`
   - Estudiante: `estudiante@demo.com` / `123456`

4. Revisa la conexion en `config/config.php`:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'lms_salud');
   ```

5. Abre el proyecto en:

   ```text
   http://localhost/mednet/
   ```

## Solucion del problema de error 404

El frontend usa llamadas a la API con esta forma:

```text
http://localhost/mednet/api/index.php?path=login
http://localhost/mednet/api/index.php?path=casos
```

Esto evita depender de `mod_rewrite` para que el MVP funcione localmente.

Tambien se incluye `api/.htaccess` para exponer endpoints limpios como:

```text
POST http://localhost/mednet/api/login
GET  http://localhost/mednet/api/usuarios
POST http://localhost/mednet/api/casos
```

Si `/api/login` devuelve 404 pero el frontend funciona, el problema es Apache, no PHP. Activa `mod_rewrite` y permite `.htaccess` con `AllowOverride All` en la configuracion del virtual host o del directorio `htdocs`. Si Apache muestra error 500 por `RewriteEngine`, renombra temporalmente `api/.htaccess`; el frontend seguira usando el fallback `/api/index.php?path=...`.

## Endpoints principales

### Login

```http
POST /mednet/api/login
Content-Type: application/json

{
  "email": "docente@demo.com",
  "password": "123456"
}
```

Fallback sin rewrite:

```http
POST /mednet/api/index.php?path=login
```

### Usuarios

```http
GET /mednet/api/usuarios
POST /mednet/api/usuarios
```

Body para crear usuario:

```json
{
  "nombre": "Ana Estudiante",
  "email": "ana@demo.com",
  "password": "123456",
  "rol": "ESTUDIANTE"
}
```

### Asignaturas

```http
GET /mednet/api/asignaturas
POST /mednet/api/asignaturas
```

Body:

```json
{
  "nombre": "Medicina Interna",
  "descripcion": "Curso de casos clinicos",
  "id_docente": 1
}
```

### Casos clinicos

```http
GET /mednet/api/casos
GET /mednet/api/casos?id=1
POST /mednet/api/casos
```

Body minimo:

```json
{
  "titulo": "Dolor toracico agudo",
  "descripcion": "Caso para razonamiento diagnostico",
  "id_asignatura": 1,
  "id_docente": 1,
  "contexto_paciente": "Paciente masculino de 58 anos con dolor toracico opresivo...",
  "diagnostico_referencia": "Sindrome coronario agudo",
  "preguntas": [
    {
      "enunciado": "Cual es la conducta inicial mas apropiada?",
      "tipo": "opcion_multiple",
      "orden": 1,
      "opciones": [
        { "texto": "Solicitar ECG y troponinas", "es_correcta": true },
        { "texto": "Enviar a casa con analgesico", "es_correcta": false }
      ]
    },
    {
      "enunciado": "Justifique su diagnostico diferencial.",
      "tipo": "abierta",
      "orden": 2
    }
  ]
}
```

### Respuestas de estudiante

```http
POST /mednet/api/respuestas
```

Body:

```json
{
  "id_estudiante": 2,
  "respuestas": [
    { "id_pregunta": 1, "id_opcion": 1, "respuesta_texto": null },
    { "id_pregunta": 2, "id_opcion": null, "respuesta_texto": "El cuadro sugiere..." }
  ]
}
```

### Resultados basicos

```http
GET /mednet/api/resultados?id_caso=1
GET /mednet/api/resultados?id_caso=1&id_estudiante=2
```

## Flujo recomendado para probar

1. Importa `schema.sql` y `seed_demo.sql`.
2. Entra como docente.
3. Crea una asignatura si no existe.
4. Crea un caso clinico con al menos una pregunta de opcion multiple y una pregunta abierta.
5. Cierra sesion.
6. Entra como estudiante.
7. Abre el caso y responde.
8. Revisa el resultado del estudiante o entra como docente para ver resultados agregados.
