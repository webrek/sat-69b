# Changelog

Todos los cambios relevantes de `webrek/sat-69b` se documentan aquí. El formato
sigue [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), y el proyecto se
adhiere a [Versionado Semántico](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- Reject missing CSV headers, malformed rows and unrecognized situations instead of caching an empty or partial listing. A header-only document is explicitly empty; replacing a cached listing with it requires `allow_empty`.
- Retain the last validated cache snapshot on refresh failure, apply freshness to long-lived instances, and throw when an expired snapshot cannot refresh.
- Declare `ext-mbstring` as a runtime requirement and support Windows-1252 CSV input and quoted multiline fields.
- Use the HTTPS listing linked by the current SAT open-data page; reject cleartext source URLs and HTTPS-to-HTTP redirects without disabling certificate verification.

### Added

- Optional `ObservableListado` / `SyncStatus` diagnostics with fetch time, last attempt, staleness and last error class.
- Upgrade notes for the timestamped cache format and stricter parser behavior.

## [1.0.0] - 2026-06-29

### Added

- Núcleo independiente de framework (solo PHP): `Checker`, `CsvParser` (parsea
  el "Listado Completo 69-B" del SAT saltando el preámbulo y detectando
  columnas), el *enum* `Status` (presunto / definitivo / desvirtuado / sentencia
  favorable con `isRisk()`), la entidad `Contribuyente`, la interfaz `Listado` e
  `InMemoryListado`.
- `Checker::check()`, `isListed()` e `isBlacklisted()` (verdadero solo para
  presunto o definitivo), con normalización del RFC.
- Puente opcional para Laravel: `CachedListado` (descarga el CSV por HTTP y lo
  cachea), *service provider*, *facade* `Sat69b`, y los comandos `sat69b:sync` y
  `sat69b:check`. Configuración publicable. Compatible con Laravel 12 y 13 en
  PHP 8.2+.

[Unreleased]: https://github.com/webrek/sat-69b/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/webrek/sat-69b/releases/tag/v1.0.0
