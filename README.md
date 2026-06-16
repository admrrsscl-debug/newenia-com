# Newenia Platform

Plataforma unificada que integra:
- **Newenia Spots** — Sistema de fila virtual con QR para eventos
- **PromptMaster Academy** — Academia de ingeniería de prompts con sistema de suscripción premium

## Stack

- PHP vanilla (sin frameworks)
- MySQL (MySQLi)
- Bootstrap 5
- JavaScript vanilla

## Estructura

```
newenia-com/
├── public/              # Páginas públicas
│   ├── index.php        # Landing principal
│   ├── login.php        # Inicio de sesión unificado
│   ├── register.php     # Registro de usuarios
│   ├── pricing.php      # Planes de precios
│   ├── redeem.php       # Canje de código premium
│   ├── subscription.php # Estado de suscripción
│   ├── profile.php      # Perfil de usuario
│   ├── prompt/          # PromptMaster Academy (acceso premium)
│   └── api/             # Endpoints API
├── admin/               # Panel de administración
│   ├── index.php
│   ├── users.php
│   ├── codes.php        # Gestión de códigos de acceso
│   └── ...
├── includes/            # Lógica compartida
│   ├── config.php       # Configuración unificada
│   ├── database.php     # Helpers de base de datos
│   ├── auth.php         # Autenticación + control de acceso
│   ├── navbar.php       # Barra de navegación pública
│   └── functions.php    # Funciones helper
├── sql/
│   └── schema.sql       # Esquema completo de base de datos
└── assets/              # CSS, JS, imágenes
```

## Niveles de acceso

| Nivel | Acceso |
|-------|--------|
| `free` | Constructor de Prompts + Teoría + Módulos del Curso |
| `premium` | Todo lo anterior + Módulos Académicos + NotebookLM + Plan de Marketing |
| `admin` | Acceso total + panel de administración |

## Instalación

1. Crear base de datos con `sql/schema.sql`
2. Configurar credenciales en `includes/config.php`
3. Configurar servidor web apuntando a `public/` como document root
4. Registrar primer admin manualmente en la base de datos

## Próximas fases

- [ ] Integración PayPal (Fase 2)
- [ ] Integración Mercado Pago (Fase 3)
- [ ] Migración completa prompt.skylabs.cl
