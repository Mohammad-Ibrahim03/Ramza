# RAMZA assessment API with Postman and Tinker

The academy assignment uses an e-commerce example to test CRUD, database relationships, file handling, dashboard totals and seed data. This implementation demonstrates those ideas using the existing RAMZA marketplace. Open **Admin → Marketplace records** at `/admin/manage/marketplace-records`. For JSON, use `/api/admin/dashboard`.

On that page, **REST API tables** fetches the six paginated collections directly from `/api/admin`. Use **View JSON** to display an individual response. Users and Services have Create, Edit and Delete controls. The browser uses the signed-in admin session and sends a CSRF token for writes. Postman uses a Sanctum Bearer token.

## Start with the names in our project

| Idea in the assignment | RAMZA model and table | How to explain it |
| --- | --- | --- |
| Users | `User` → `users` | The account used to sign in. Roles include client, freelancer and admin. |
| Sellers | `FreelancerProfile` → `freelancer_profiles` | A freelancer has a professional profile. Its `user_id` is both its primary key and a reference to `users.id`. |
| Categories and offerings | `Service` → `services` | A service is a catalogue entry. Its `category` column groups offerings, such as design. `freelancer_services` connects freelancers and services and stores the freelancer’s starting price. |
| The work being managed | `Project` → `projects` | This is our counterpart for the assignment's product workflow. A project is commissioned work with a client, freelancer, approved proposal and deadline. |
| Purchase paperwork | `Proposal` and `Invoice` → `proposals`, `invoices` | A proposal holds the scope and quoted price. Approval produces the project and an invoice with a frozen copy of the agreed terms and charges. |
| Items and evidence | `Deliverable` and `Payment` → `deliverables`, `payments` | A delivery is a versioned submission. A payment is a financial event. They both point to a project and have separate purposes. |

**Is a seller a freelancer?** In the assignment analogy, yes. The provider in RAMZA is the freelancer. In the database, look for `users.role = freelancer` and that account’s row in `freelancer_profiles`. The client and freelancer on a project are two separate foreign keys back to `users`. RAMZA has no separate store account.

Use the original names in the discussion. There are no `sellers`, `catigores`, `products`, `orders`, or `orderitems` tables in the corrected implementation.

## 1. Start RAMZA

Start MySQL in XAMPP if that is how you run MariaDB. Open PowerShell in the project folder. Use your normal local database and the address already configured in `.env`. When this guide was checked, `APP_URL` was `http://127.0.0.1:49232`.

```powershell
php artisan migrate:status
php artisan route:list --path=api/admin
php artisan serve --host=127.0.0.1 --port=49232
```

Keep the server terminal open. If RAMZA is already running, use its current URL. The existing factories and `DatabaseSeeder` build related RAMZA data on a fresh local demo. Use `php artisan db:seed` if you specifically need to populate that local demo. Avoid `migrate:fresh` on any database you want to keep.

## 2. Get an admin token in Postman

1. Create a collection named **RAMZA Assessment**. Add a collection variable called `base_url` with the value `http://127.0.0.1:49232`. Add a local variable named `token`.
2. Create a request named **Get admin token**. Set its method to **POST**, its URL to `{{base_url}}/api/tokens` and Authorization to **No Auth**.
3. Set the `Accept` header to `application/json`. Open **Body → raw → JSON** and send the following with the password of your local admin account. The original seed uses `admin@sanaa.test`. A changed local password takes precedence.

```json
{
  "email": "admin@sanaa.test",
  "password": "YOUR_LOCAL_ADMIN_PASSWORD",
  "device_name": "Postman assessment"
}
```

4. Expect **201 Created**. Copy the value of `token` without the quotation marks and paste it into your Postman variable. Set the collection Authorization to **Bearer Token**, enter `{{token}}`, and keep the token-creation request on **No Auth**.
5. For each other request use **Inherit auth from parent**. Send **GET** `{{base_url}}/api/me` with no body. You should see **200 OK** and `data.role` equal to `admin`.

The token is a credential, so leave it out of screenshots and slides. To revoke it when finished, send **DELETE** `/api/tokens/current` with the same Bearer token.

## 3. Read the actual records

All examples below use the same `base_url` and Bearer token.

| Method | Path | What to look for |
| --- | --- | --- |
| GET | `/api/admin/dashboard` | Counts for the six RAMZA entities, commission by currency in cents, and recent projects. |
| GET | `/api/admin/users` | Paginated accounts. Copy any user's `id` to read the detail. |
| GET | `/api/admin/users/{{user_id}}` | Profile summary when the user is a freelancer, and projects where the user is a participant. |
| GET | `/api/admin/freelancers` | Professional profiles with their owners’ names. |
| GET | `/api/admin/freelancers/{{freelancer_id}}` | Copy `user_id` from the list. Look for offered services and project titles. |
| GET | `/api/admin/services` | Service names, categories and minimum prices. |
| GET | `/api/admin/services/{{service_id}}` | The service and freelancers offering it, with names and starting prices. |
| GET | `/api/admin/projects?status=completed` | Completed project titles and participant names. Remove the filter if you want all statuses. |
| GET | `/api/admin/projects/{{project_id}}` | The project, invoice, frozen requirements, payments and deliverable versions. |
| GET | `/api/admin/invoices` and `/api/admin/invoices/{{invoice_id}}` | Invoice number, currency, totals and project title. |
| GET | `/api/admin/deliverables` and `/api/admin/deliverables/{{deliverable_id}}` | Versions, dates and the associated project name. |

Use **GET** with the same Bearer token on a nonempty `preview` URL from the delivery response to see an image. Preview routes require the delivery to belong to the matching project and keep full original files behind the existing release rules.

`/api/projects` is the participant API. Use `/api/admin/projects` for the admin view. The list uses internal IDs as URL keys and gives you names to display. A `page=2` query parameter opens the second page of a list. Project detail uses `payments_page` and `deliverables_page` so those lists can move independently.

## 4. Practice CRUD with disposable records

### Client account

Send **POST** `/api/admin/users` using **Body → raw → JSON**.

```json
{
  "full_name": "Postman Practice Client",
  "email": "ramza-practice-01@example.test",
  "country": "US",
  "password": "LocalPractice!2026"
}
```

Copy `data.id` into a variable named `practice_user_id`. Send **GET** `/api/admin/users/{{practice_user_id}}`. Send **PATCH** to that URL with the same name, email and country fields and change the name. Omit `password` to keep it. New accounts created here are clients. Freelancer onboarding goes through the existing application review flow.

To delete this test account, send **DELETE** to the same URL with `{"confirmation":true}`. Expect **204 No Content**. Existing accounts with protected history require the established retention process.

### Service

Send **POST** `/api/admin/services` with this body. Give the name a new suffix if you repeat the exercise.

```json
{
  "name": "Postman Practice Brand Audit 01",
  "category": "design",
  "min_price_cents": 10000,
  "is_active": true
}
```

Copy the returned `data.id` to `practice_service_id`. In the API address, the service ID is numeric and a user ID is a UUID string. Send **GET** to `/api/admin/services/{{practice_service_id}}`. Send **PATCH** to the same URL and send the required fields again, with `min_price_cents` set to `12000`. Keep `is_active: true` if the service should stay active. The minimum moved from **$100 to $120**. Then send **DELETE** with `{"confirmation":true}`. A subsequent **GET** returns **404** because the service was soft-deleted.

The web equivalents are **Admin → Users** and **Admin → Service catalog**. Relationship choices in proposal forms come from active services. Enter the client and freelancer via the existing conversation flow. The project gets those participants from the accepted proposal’s conversation.

## 5. Demonstrate a real RAMZA project

Use local demo accounts for this part. Start a client–freelancer conversation, send a proposal and approve it from the client side. Use the existing Sandbox flow for payments. The freelancer submits the delivery and can attach an image preview. The admin can then inspect the project, its invoice, payments and preview.

- **Project creation** happens when the client approves the proposal. Payment, delivery and cancellation follow the existing project states, permissions and confirmation rules.
- **Invoice** contains the immutable agreement and calculated charges. Use its snapshot to explain why changing a catalogue price later leaves the agreed amount intact.
- **Deliverables** are versioned. A new submission keeps earlier evidence available to the parties under the project’s access rules. Admin preview shows the preview image and respects project association.
- **Dashboard revenue** is settled platform commission summed by currency from `payments`. `10000` USD cents means $100.00. The invoice total is the amount agreed for an individual project and is a separate number.

The admin API provides reads for freelancers, projects, invoices and deliveries. Creating or changing those records uses their connected business flows. Arbitrary writes to an approved invoice, a settled payment or a completed project would compromise the agreement history, so RAMZA keeps those actions behind the relevant workflow.

## 6. Read the Laravel code in order

| File | What it does |
| --- | --- |
| `routes/api.php` | Registers the URL and method for each action. The admin group requires Sanctum authentication, the active admin role, the `ramza:admin` token ability and rate limiting. |
| `app/Http/Controllers/Api/TokenController.php` | Validates credentials and issues a seven-day Sanctum token. Admin tokens receive `ramza:admin`. Sanctum stores a hash. The plain token is returned at issuance. |
| `app/Http/Controllers/Api/UserController.php` | Scaffolded with `php artisan make:controller Api/UserController --api`. `index` lists accounts, `store` creates a client, `show` includes profile and projects, `update` validates account edits, and `destroy` delegates to the existing account-deletion rules. Passwords and hashes stay server-side. |
| `app/Services/AdminAccounts.php` | Supplies the same validation and account save rules to the web and API controllers. The existing User password cast handles hashing. |
| `app/Http/Controllers/Api/ServiceController.php` | Supplies service CRUD and exposes the related freelancers in the detail response. |
| `app/Services/ServiceCatalogue.php` | Preserves the existing service rules, audit entry and freelancer price minimum. Hiding a service keeps historical references intact. |
| `app/Http/Controllers/Api/AdminMarketplaceController.php` | Uses Eloquent and paginators for projects, invoices and deliveries. Joins existing tables for freelancer offerings and computes live dashboard counts and totals. Shapes the response to include readable names and omit private file paths. |
| `app/Services/AdminMarketplaceSummary.php` | Calculates counts and settled commission by currency for the standalone Marketplace records page and its JSON counterpart. |
| `app/Http/Controllers/AdminProjectController.php` | Renders the Blade project detail and serves an admin-only preview after checking it belongs to the specified project. |
| `database/seeders/DatabaseSeeder.php` | Runs the existing local demo seeders. Factories define sample attributes for the models that use them. Seeders link real parent IDs and create representative marketplace history. |

**HTTP results to remember**

`200` Read/update succeeded. `201` Record or token created. `204` Delete or revoke succeeded with an empty body. `401` Token missing or invalid. `403` Permission denied. `404` Resource unavailable. `422` Check the JSON `errors` object. `429` Rate limit.

## 7. Tinker for database verification

In a second terminal run `php artisan tinker`. Enter these read-only examples one line at a time. Use `exit` to leave.

```php
$project = App\Models\Project::with(['client', 'freelancer', 'proposal.invoice', 'proposal.service'])->newestApproved()->firstOrFail();
$project->proposal->displayTitle();
[$project->client->full_name, $project->freelancer->full_name];
$project->proposal->service->name;
$project->proposal->invoice?->only(['number', 'currency', 'client_total_cents']);
App\Models\Deliverable::where('project_id', $project->id)->pluck('version');
App\Models\Payment::where('project_id', $project->id)->get(['kind', 'status', 'amount_cents', 'currency']);
App\Models\FreelancerProfile::where('user_id', $project->freelancer_id)->firstOrFail()->headline;
\Illuminate\Support\Facades\DB::table('freelancer_services')->where('freelancer_id', $project->freelancer_id)->count();
```

Postman verifies what the HTTP API returns, including authentication and permissions. Tinker verifies what the model and database contain. Run the automated exam flow with `php artisan test --filter=AdminMarketplaceApiTest`.

For the discussion, take one project from the dashboard, read it by ID in Postman, explain the client/freelancer/approved-proposal relationships, then inspect the same project in Tinker. Demonstrate write operations with a disposable account and service.
