<p align="center">
  <img src="docs/readme-assets/banner.png" width="100%" alt="Intercropping — smart farming for grapes and bell peppers" />
</p>

<p align="center">
  A connected IoT system for monitoring the growing environment and automated irrigation<br>
  in grape and bell pepper intercropping.
</p>

<p align="center">
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=php"><img src="docs/readme-assets/badge-language-php.png" height="28" alt="PHP: 51.9%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=css"><img src="docs/readme-assets/badge-language-css.png" height="28" alt="CSS: 19%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=javascript"><img src="docs/readme-assets/badge-language-javascript.png" height="28" alt="JavaScript: 15.6%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=blade"><img src="docs/readme-assets/badge-language-blade.png" height="28" alt="Blade: 9.9%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=c%2B%2B"><img src="docs/readme-assets/badge-language-cpp.png" height="28" alt="C++: 2.1%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=shell"><img src="docs/readme-assets/badge-language-shell.png" height="28" alt="Shell: 0.8%" /></a>
  <a href="https://github.com/haniefhuda03-cyber/intercropping-bugfix/search?l=dockerfile"><img src="docs/readme-assets/badge-language-dockerfile.png" height="28" alt="Dockerfile: 0.7%" /></a>
</p>

<p align="center"><sub>Language composition reported by GitHub, January 2027. Percentages are a snapshot.</sub></p>

<p align="center"><img src="docs/readme-assets/icon-code.png" width="18" alt="" /> <strong>Built with</strong></p>

<p align="center">
  <img src="docs/readme-assets/badge-stack-esp32.png" height="28" alt="ESP32: Arduino" />
  <img src="docs/readme-assets/badge-stack-mqtt.png" height="28" alt="MQTT: TLS" />
  <img src="docs/readme-assets/badge-stack-laravel.png" height="28" alt="Laravel: 13" />
  <img src="docs/readme-assets/badge-stack-php.png" height="28" alt="PHP: 8.3+" />
  <img src="docs/readme-assets/badge-stack-mysql.png" height="28" alt="MySQL: 8.4" />
</p>

<p align="center">
  <img src="docs/readme-assets/badge-stack-blade.png" height="28" alt="Blade: Templates" />
  <img src="docs/readme-assets/badge-stack-javascript.png" height="28" alt="JavaScript: ES" />
  <img src="docs/readme-assets/badge-stack-chart-js.png" height="28" alt="Chart.js: Charts" />
  <img src="docs/readme-assets/badge-stack-docker.png" height="28" alt="Docker: Compose" />
</p>

<p align="center">
  <a href="#getting-started"><img src="docs/readme-assets/link-getting-started.png" width="30%" alt="Get started — Installation guide" /></a>&nbsp;
  <a href="#documentation"><img src="docs/readme-assets/link-documentation.png" width="30%" alt="Documentation — Technical guides" /></a>&nbsp;
  <a href="#research-background"><img src="docs/readme-assets/link-research-background.png" width="30%" alt="Research — Background and references" /></a>
</p>

<br>

<a id="overview"></a>

## <img src="docs/readme-assets/icon-leaf.png" width="24" height="24" alt="" valign="middle" />&nbsp; Overview

**Problem.** Grapes and bell peppers grown together have different environmental needs. Maintaining suitable growing conditions requires consistent monitoring and responsive irrigation.

**Solution.** Intercropping combines ESP32-based multisensor firmware and local automatic irrigation with MQTT over TLS, a Laravel telemetry worker, and a responsive MySQL-backed web dashboard.

**Outcome.** Operators can monitor seven environmental parameters by plot, review reported irrigation status, compare trends, and export historical readings from one interface.

<br>

<a id="showcase"></a>

## <img src="docs/readme-assets/icon-image.png" width="24" height="24" alt="" valign="middle" />&nbsp; Screenshots

<table>
<tr><th width="82%">Desktop · Light mode</th><th width="18%">Mobile · Dark mode</th></tr>
<tr><td width="82%" valign="top"><img src="docs/kebun-light.webp" alt="Desktop dashboard with simulated environmental readings, relay status, and trend chart" /></td><td width="18%" valign="top"><img src="docs/kebun-dark.webp" alt="Responsive mobile dashboard in dark mode" /></td></tr>
</table>

<p align="center"><sub>Screenshots show simulated data.</sub></p>

<br>

## <img src="docs/readme-assets/icon-list.png" width="24" height="24" alt="" valign="middle" />&nbsp; Features

<p align="center">
  <img src="docs/readme-assets/feature-monitoring.png" width="18.5%" alt="Environmental monitoring: 7 environmental parameters" />
  <img src="docs/readme-assets/feature-plots.png" width="18.5%" alt="Plot insights: Device-level trends" />
  <img src="docs/readme-assets/feature-irrigation.png" width="18.5%" alt="Irrigation telemetry: Last reported relay state" />
  <img src="docs/readme-assets/feature-export.png" width="18.5%" alt="Data export: CSV and Excel" />
  <img src="docs/readme-assets/feature-access.png" width="18.5%" alt="Access control: Verified accounts and device permissions" />
</p>

- **Environmental monitoring:** temperature, humidity, soil moisture, pH, light intensity, eCO₂, and TVOC.
- **Plot-level insights:** device selection, sensor trends, and historical filters.
- **Irrigation telemetry:** last reported relay state and measurement time.
- **Data export:** CSV and Excel for historical analysis.
- **Access management:** email verification, device permissions, and administrator controls.

<br>

<a id="getting-started"></a>
<a id="memilih-cara-instalasi"></a>
<a id="instalasi-dari-checkout-bersih"></a>
<a id="menampilkan-sampel-pertama"></a>

## <img src="docs/readme-assets/icon-setup.png" width="24" height="24" alt="" valign="middle" />&nbsp; Getting started

Clone the repository and select the installation guide for your environment.

~~~sh
git clone --branch main https://github.com/haniefhuda03-cyber/intercropping-bugfix.git intercropping
cd intercropping
~~~

- **Local development:** [Development setup](docs/SETUP.md#instalasi-dari-checkout-bersih).
- **Docker / staging:** [Deployment and operations](docs/DEVOPS.md#instalasi-pertama-di-staging).
- **First telemetry sample:** [Example and troubleshooting](docs/SETUP.md#menampilkan-sampel-pertama).

The application requires a configured database, MQTT broker, and email service. Use isolated development credentials and keep secrets out of version control.

<br>

<a id="system-architecture"></a>
<a id="alur-data"></a>

## <img src="docs/readme-assets/icon-flow.png" width="24" height="24" alt="" valign="middle" />&nbsp; How it works

<p align="center"><img src="docs/readme-assets/architecture.png" width="100%" alt="Sensors send readings to ESP32; local relay control branches from ESP32, while MQTT over TLS carries telemetry to the Laravel worker, MySQL, and web dashboard." /></p>

Sensor readings are collected by the ESP32 and published to the MQTT broker over TLS. The Laravel worker ingests the telemetry into MySQL, and the web application displays measurements, trends, and relay status.

> [!IMPORTANT]
> The ESP32 controls the relay locally. The web application displays reported telemetry and cannot confirm the physical pump state when readings are stale.

<details>
<summary>Data-flow diagram (Mermaid)</summary>

~~~mermaid
flowchart LR
    S[Environmental sensors] --> E[ESP32]
    E -->|Local control| R[Relay]
    E -->|Telemetry over TLS| M[MQTT broker]
    M --> W[Laravel worker]
    W --> D[(MySQL)]
    D --> L[Laravel application]
    L --> U[Blade and Chart.js dashboard]
~~~

</details>

<br>

<a id="pemeriksaan"></a>

## <img src="docs/readme-assets/icon-shield.png" width="24" height="24" alt="" valign="middle" />&nbsp; Testing and security

- Follow the [testing guide](docs/SETUP.md#pemeriksaan) for PHPUnit, Pint, PHPStan, and dependency audits in an isolated test environment.
- See [Dependabot alerts](https://github.com/haniefhuda03-cyber/intercropping-bugfix/security/dependabot) and [code scanning reports](https://github.com/haniefhuda03-cyber/intercropping-bugfix/security/code-scanning). Current CodeQL configuration covers JavaScript/TypeScript, not PHP or ESP32 firmware.
- Review [production readiness](docs/DEVOPS.md#6-keputusan-go-live) before deploying publicly.

<br>

<a id="documentation"></a>
<a id="rilis"></a>

## <img src="docs/readme-assets/icon-book.png" width="24" height="24" alt="" valign="middle" />&nbsp; Documentation

| Guide | Scope |
| --- | --- |
| [Development setup](docs/SETUP.md) | Installation, first sample, tests, and release |
| [System documentation](DOCUMENTATION.md) | Data contract, MQTT, application behavior, and firmware |
| [Operator manual](MANUAL_BOOK.md) | Dashboard, history, irrigation status, and device access |
| [Deployment and operations](docs/DEVOPS.md) | Docker, staging, backup, recovery, and production readiness |

*Detailed guides are available in Indonesian.*

<br>

<a id="research-background"></a>

## <img src="docs/readme-assets/icon-research.png" width="24" height="24" alt="" valign="middle" />&nbsp; Research background

Intercropping is a distinct implementation of the smart farming research project at the Center of Excellence STAS-RG, Telkom University, focused on grape and bell pepper intercropping.

Related academic work:

- [3D Polyculture Smart Farming Intercropping](https://sinta.kemdiktisaintek.go.id/authors/profile/6587360/?view=researches), research led by Lisda Meisaroh (2024–2025).
- [ESP32-based automated irrigation with multisensor integration](https://openlibrary.telkomuniversity.ac.id/home/catalog/id/241105/slug/implementasi-sistem-penyiraman-otomatis-berbasis-esp32-pada-budidaya-intercropping-anggur-dan-paprika-dengan-integrasi-multisensor-dalam-bentuk-buku-karya-ilmiah.html), Citra Nathania (2025), Telkom University.
- [IoT monitoring for grape and bell pepper intercropping with Laravel and MQTT](https://openlibrary.telkomuniversity.ac.id/home/catalog/id/241107/slug/perancangan-sistem-monitoring-iot-pada-intercropping-anggur-paprika-berbasis-laravel-dan-mqtt-dalam-bentuk-buku-karya-ilmiah.html), Emalnada Cahyaningrat (2025), Telkom University.

These references provide research context, not performance measurements for this repository.

<br>

## <img src="docs/readme-assets/icon-shield.png" width="24" height="24" alt="" valign="middle" />&nbsp; Intellectual property and responsible use

> [!IMPORTANT]
> This implementation is associated with the STAS-RG research project at Telkom University. This repository does not establish an open-source license for the research project or grant rights to third-party materials. Before redistributing, adapting, or using project materials for other purposes, verify the applicable rights and obtain any required permissions.

<p align="center"><sub>Documentation updated January 2027.</sub></p>
