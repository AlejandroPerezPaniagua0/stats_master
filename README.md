# Stats Master - Customer-Centric Revenue Intelligence
[![License: AFL-3.0](https://img.shields.io/badge/License-AFL--3.0-blue.svg)](LICENSE)
[![PrestaShop](https://img.shields.io/badge/PrestaShop-9.0+-6a1b9a.svg)](https://www.prestashop.com/)
[![PHP](https://img.shields.io/badge/PHP-8.1+-777bb3.svg)](https://www.php.net/)

---

## English (US)

**Stats Master** is a Business Intelligence module for PrestaShop that shifts the focus from *"how much I sold"* (product-centric) to *"who is buying and how they behave"* (customer-centric).

### Preview / Vista Previa
![Dashboard Overview](screenshots/dashboard.png)

<p align="center">
  <img src="screenshots/Heatmap.png" width="45%" alt="Retention Heatmap" />
  <img src="screenshots/Product_Buyers.png" width="45%" alt="Product Buyers" />
</p>
<p align="center">
  <img src="screenshots/Customers.png" width="45%" alt="Customer Intelligence" />
  <img src="screenshots/Settings.png" width="45%" alt="Module Settings" />
</p>

### Key Features
*   **Retention Heatmap:** Visual matrix identifying your "Whales" (high spenders) and "Zombies" (churned customers).
*   **Reverse Product Traceability:** Instantly find who bought a specific product (e.g., "Blue T-shirt XXL") and see their lifetime value.
*   **Dynamic Revenue Metrics:** Real-time calculation of LTV, AOV, and Churn Rate.
*   **CRM-Ready Export:** Download filtered customer lists optimized for Mailchimp or Klaviyo.

### Installation
**Option 1: Recommended for Store Owners**
1. Go to the [Releases](https://github.com/AlejandroPerezPaniagua0/stats_master/releases) page.
2. Download the latest `stats_master.zip` file.
3. Upload it directly through your PrestaShop Back Office (Modules -> Upload a module).

**Option 2: For Developers**
1. Clone this repository into your `modules/` folder.
2. Run `composer install --no-dev` inside the module folder.
3. Install the module through the PrestaShop Back Office.

### Community & Issues
This is an open-source project. For bugs, features, or questions, please **open a GitHub Issue**. We do not provide private support via email for code-related issues to keep the knowledge public and helpful for everyone.

### Hall of Fame (Contributors)
We ❤️ our contributors! If you help us improve Stats Master, you will be featured here and in the code as a key contributor.
*   **Maintainer:** [Alejandro Pérez Paniagua](https://github.com/AlejandroPerezPaniagua0)
*   *Waiting for the first community contributor! Could it be you?*

### Support & Contributions
If this module helps your business, please consider a donation to keep the project alive!

[![Buy Me A Coffee](https://img.shields.io/badge/Buy%20Me%20A%20Coffee-Donate-yellow.svg)](https://buymeacoffee.com/alejandro_perez_paniagua)

---

## Español (ES)

**Stats Master** es un módulo de Inteligencia de Negocio para PrestaShop que cambia el enfoque de *"cuánto he vendido"* al enfoque moderno de *"quién me está comprando y cómo se comporta"*.

### Vista Previa
(Ver sección de imágenes arriba / See image section above)

### Funcionalidades Clave
*   **Heatmap de Retención:** Matriz visual que identifica a tus "Whales" (clientes VIP) y "Zombies" (clientes que han dejado de comprar).
*   **Trazabilidad Inversa de Producto:** Encuentra al instante quién ha comprado un producto específico y cuál es su valor total para la tienda.
*   **Métricas Dinámicas:** Cálculo en tiempo real de LTV (Lifetime Value), AOV (Ticket Medio) y Tasa de Abandono.
*   **Exportación para CRM:** Descarga listas de clientes filtradas listas para importar en Mailchimp o Klaviyo.

### Instalación
**Opción 1: Recomendado para Propietarios de Tiendas**
1. Ve a la página de [Releases](https://github.com/AlejandroPerezPaniagua0/stats_master/releases).
2. Descarga el archivo `stats_master.zip` más reciente.
3. Súbelo directamente desde el Back Office de PrestaShop (Módulos -> Subir un módulo).

**Opción 2: Para Desarrolladores**
1. Clona este repositorio en tu carpeta `modules/`.
2. Ejecuta `composer install --no-dev` dentro de la carpeta del módulo.
3. Instala el módulo desde el Back Office de PrestaShop.

### Soporte y Contribuciones
Si este módulo ayuda a tu negocio, considera realizar una donación para mantener el desarrollo activo.

[![Invitame a un café](https://img.shields.io/badge/Invitame%20a%20un%20caf%C3%A9-Donar-orange.svg)](https://buymeacoffee.com/alejandro_perez_paniagua)

---

## Technical Architecture / Arquitectura Técnica

### Clean Architecture
The module follows a simplified Clean Architecture pattern:
1.  **Domain (Core):** Business rules and entities (`CustomerKPI`, `HeatmapCell`).
2.  **Application:** Use cases like `GetCustomerRetentionMap` or `ExportCustomersCsv`.
3.  **Infrastructure:** SQL Repositories and Symfony configurations.
4.  **Presentation:** Vue.js SPA integrated into the PrestaShop Back Office.

### Tech Stack
*   **Backend:** PHP 8.1+, Symfony 6 (PrestaShop 9 Core).
*   **Frontend:** Vue.js, Chart.js.
*   **Database:** Optimized MySQL queries for Large Datasets.