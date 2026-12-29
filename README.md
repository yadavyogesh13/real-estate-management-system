# Real Estate Management System

A Laravel application for property listings, lead and site-visit workflows, owner submissions, website content, and permission-controlled administration.

## Setup

1. Install PHP and Composer dependencies:

   ```powershell
   composer install
   ```

2. Create the local environment file and application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Configure the database in `.env`. For the first administrator, set a unique `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD` of at least 12 characters. `ADMIN_NAME` is optional.

4. Create the schema, permissions, administrator role, and optional first administrator:

   ```powershell
   php artisan migrate --seed
   ```

   The administrator account is created only when valid `ADMIN_EMAIL` and `ADMIN_PASSWORD` values are configured. The seeder never installs a default password and will not overwrite an existing account. If these values are omitted, provision an administrator account before accessing the admin panel.

5. Install and compile frontend dependencies:

   ```powershell
   npm install
   npm run build
   ```

6. Enable public storage for uploaded images and documents, then start the application:

   ```powershell
   php artisan storage:link
   php artisan serve
   ```

## Admin sign-in and permissions

- Open `/admin/login` and sign in with an active user account and active role.
- The `admin` role has every active permission. Admin accounts can access all project modules and agent-management functions.
- An admin can open **Agents & Permissions** from the sidebar to create an agent with a name, email, phone, and password, then select permissions by module.
- Each agent has an individual role behind the scenes. Changing one agent's permissions does not change another agent's access.
- Granting an action permission also grants that module's `view` permission so the agent can open the module page. Agent-management permission is never offered for delegation.
- An agent without `dashboard.view` is sent to the first module they can access. Their dashboard and all unassigned modules remain blocked by server-side permission checks.
- Deactivating an agent blocks admin-panel access, prevents future API sign-ins, and revokes its existing Sanctum tokens. Updating permissions takes effect on subsequent requests.

## Project flow

### Public website and API

1. Public pages request published properties, categories, locations, amenities, blog content, and other website content from the versioned public API under `/api/v1`.
2. Public forms submit contact messages and owner property submissions to their API endpoints. Requests validate the submitted data before the controller hands work to its service.
3. The service/repository layer persists data through Eloquent models. API resources shape property, lead, message, site-visit, and submission responses.
4. Authenticated API operations use Sanctum and the same role-permission checks as the admin panel.

### Admin panel

1. A user signs in through the web session at `/admin/login`. Inactive accounts or roles cannot enter.
2. Admin pages are registered in `routes/web.php`, checked by the admin-panel and module permission middleware, and rendered with Blade layouts and page-specific JavaScript.
3. The browser requests paginated data and submits actions to the admin web endpoints or the existing `/api/v1` endpoints. Form requests validate input and authorization.
4. Controllers coordinate services and repositories; services apply business rules and transactions; repositories query the models; resources format JSON responses.
5. The sidebar displays only modules the signed-in user can view. The server enforces permissions independently, so hiding a link is not the access control.

### Main workflows

- **Properties:** maintain categories, locations, amenities, property details, images, documents, status history, and enquiries.
- **Leads:** create and update enquiries, assign agents, record activity and follow-ups, associate properties, and progress or close leads.
- **Site visits:** schedule visits, assign agents, reschedule, complete, mark no-show, or cancel.
- **Contact messages:** review incoming enquiries, assign, reply, and close.
- **Owner submissions:** review owner-provided listings, assign reviewers, approve or reject, then convert an approved submission into a draft property.
- **Website content:** manage blog categories, blogs, pages, FAQs, testimonials, social links, and settings.
- **Analytics and reports:** view property traffic and the existing lead, property, and site-visit reports.

## Code map

- `routes/web.php` — session-authenticated admin pages and web endpoints.
- `routes/api.php` — public and Sanctum-authenticated API endpoints.
- `app/Http/Requests` — input validation and request authorization.
- `app/Http/Resources` — API response formats.
- `app/Repositories` — database query and persistence access.
- `app/Services` — business rules and transactional operations.
- `app/Models` — Eloquent entities and relationships.
- `resources/views/admin` and `public/js/admin` — admin UI.
- `database/migrations` and `database/seeders` — schema, permissions, roles, and optional sample data.

## Validation

Run the automated test suite with:

```powershell
php artisan test
```
