# Changelog

Todos los cambios relevantes de `webrek/sat-69b` se documentan aquí. El formato
sigue [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), y el proyecto se
adhiere a [Versionado Semántico](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
