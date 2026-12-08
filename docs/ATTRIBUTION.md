# Attribution, AI assistance and technology used

This file lists every AI tool, library, plugin, external API and development tool used to build CargoTrace.

## 1. AI assistance disclosure

| Tool | How it was used |
|---|---|
| **Claude (Anthropic)** | The only AI assistant used. It helped write and extend the source code, automated tests, translations (10 languages), colour theme, landing page, location picker, shipment-request flow and the documentation, following the course brief and the author's instructions (roles, division of work, features, design choices). It was also used to review the project against the grading checklist. |

* No AI or machine-learning feature runs inside the application: ETA, delay and severity rules are deterministic (`app/Services/EtaService.php`).
* The author ran the application and the full test suite (179 tests), checked the results, created the accounts and data used in the demo, and deployed the application. All AI-assisted code was reviewed and can be explained by the author; all business rules are in `app/Services` and `app/Enums`.

## 2. Backend libraries (installed with Composer)

| Package | Version | Purpose |
|---|---|---|
| Laravel Framework | 12.x (locked: 12.72) | Web framework, Eloquent ORM, migrations, validation, HTTP client |
| Laravel Sanctum | 4.x | API token authentication |
| PHPUnit | 11.5 | Automated tests |
| Mockery, Faker, Collision | dev | Test helpers and nicer test output |

## 3. Frontend libraries (loaded from CDN, no build step)

| Library | Purpose |
|---|---|
| Tailwind CSS (CDN script) | Styling |
| Leaflet 1.9.4 | Interactive maps |
| Chart.js 4.4 | Dashboard charts |
| Google Fonts: Bricolage Grotesque, Inter (SIL OFL) | Typography |
| Vanilla JavaScript + Fetch API | Dynamic pages and AJAX calls |

## 4. External APIs and map data

| Service | Used for | Notes |
|---|---|---|
| OpenStreetMap Nominatim | Geocoding and reverse geocoding (location picker) | No API key; usage policy applies (custom User-Agent, about 1 request per second) |
| Open-Meteo | Current weather at a shipment's last known position | No API key; informational only, never used to calculate delays |
| OpenStreetMap tiles and Esri tile services | Map tiles and map styles | Attribution is shown on every map (© OpenStreetMap contributors, © Esri and data providers) |

## 5. Development, testing and delivery tools

| Tool | Purpose |
|---|---|
| Visual Studio Code | Code editor |
| XAMPP (MySQL) | Local database server |
| Composer, PHP Artisan | Dependencies and commands |
| Git and GitHub | Version control and public repository |
| GitHub Actions | Runs the test suite on every push (`.github/workflows/tests.yml`) |
| Postman | Manual API testing (`postman/CargoTrace.postman_collection.json`) |
| Docker and Docker Compose | Container configuration (`Dockerfile`, `docker-compose.yml`) |

The live demo is deployed from this GitHub repository; see [`DEPLOYMENT.md`](DEPLOYMENT.md).

## 6. Code ownership

All application code in this repository was written for this course project. No third-party repository or template was copied. Libraries are used through their public packages / CDN links as listed above.
