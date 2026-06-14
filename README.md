# Refugio de los Campeones — RPG táctico con motor de reglas en Prolog

> Juego de rol por turnos donde la lógica del combate, los niveles y la validez de cada misión la resuelve un motor de inferencia escrito en Prolog, consumido desde una aplicación web Laravel.

---

## Descripción

**Refugio de los Campeones** es un RPG táctico de mesa donde el jugador forma un equipo de campeones, los equipa con armas y artilugios, y los envía a misiones contra enemigos de dificultad creciente. La particularidad del proyecto es que **Laravel no decide nada del juego por sí mismo**: toda la lógica de negocio (cálculo de niveles a partir de la experiencia, validación de armas según el nivel, evaluación de si una misión es recomendada/riesgosa/bloqueada y la resolución del combate) vive en una **base de conocimiento Prolog**.

Laravel actúa como capa de presentación y orquestación: recoge las decisiones del jugador, construye las consultas, invoca al intérprete **SWI-Prolog** mediante procesos del sistema, interpreta la respuesta y la muestra sobre una interfaz ambientada de fantasía oscura. El resultado es una demostración práctica de **integración entre programación lógica (declarativa) y un framework web (imperativo)**.

---

## Flujo del Proyecto

```text
Jugador (navegador)
   ↓
Vista Blade + JavaScript
   ↓
Rutas Laravel  →  JuegoController
   ↓
Symfony Process  →  swipl (SWI-Prolog)
   ↓
base_conocimiento_prolog.pl   (niveles · armas · misiones · combate)
   ↓
Salida de texto  →  Laravel interpreta
   ↓
Resultado renderizado sobre la escena
```

---

## Stack Tecnológico

| Capa / Módulo | Tecnología |
|---------------|------------|
| Motor de reglas | SWI-Prolog (`swipl`) |
| Backend | PHP 8.3 · Laravel 13 · Symfony Process |
| Frontend | Blade · JavaScript (fetch) · CSS |
| Persistencia | SQLite · sesiones en base de datos |

---

## Estructura del Repositorio

```text
proyecto-refugio-de-campeones/
├── app/
│   └── Http/Controllers/
│       └── JuegoController.php          # Orquesta las consultas a Prolog
├── resources/
│   └── views/juego/
│       └── index.blade.php              # Interfaz completa del juego
├── routes/
│   └── web.php                          # Rutas del juego y endpoints Prolog
├── storage/
│   └── prolog/
│       └── base_conocimiento_prolog.pl  # Base de conocimiento (lógica del juego)
├── public/
│   └── images/                          # Personajes, armas, objetos, misiones, fondos
├── database/
│   └── database.sqlite                  # Sesiones y progreso de XP
├── screenshots/                         # Capturas de la aplicación en ejecución
└── README.md
```

---

## El Motor Prolog

La base de conocimiento (`storage/prolog/base_conocimiento_prolog.pl`) concentra todas las reglas del juego. Está organizada en bloques temáticos.

### Datos del mundo

| Entidad | Hechos | Ejemplo |
|---------|--------|---------|
| Personajes | 4 campeones con vida base | `personaje('Elara', 1, 100)` |
| Armas | 8 armas con poder y nivel requerido | `arma(espada_acero, 75, 3)` |
| Objetos | 4 artilugios de apoyo | `objeto(escudo, defensa)` |
| Enemigos | 6 enemigos por tipo y vida | `enemigo('Rey Demonio', jefe_final, 150)` |
| Misiones | 6 misiones con dificultad y XP | `mision(m6, 'Trono del Rey Demonio', 7, 700)` |

### Reglas principales

- **Niveles y experiencia** — `nivel_por_xp/2` y `xp_en_nivel_actual/2` calculan el nivel y el progreso a partir de la XP acumulada (500 XP por nivel).
- **Validación de armas** — `puede_usar_arma/5` determina si un personaje tiene nivel suficiente para empuñar un arma, con mensaje explicativo.
- **Estado de misión** — `estado_mision/4` clasifica cada misión como `recomendada`, `riesgosa` o `bloqueada` según el nivel total del equipo y los objetos requeridos.
- **Combate** — `resultado_combate/6` suma el poder del equipo, lo compara con la vida del enemigo y devuelve `victoria` o `derrota` con una narración generada dinámicamente.
- **Generación de texto** — un sistema de conjugación verbal (`conjugar_accion/5`) y concordancia de número (singular/plural) construye mensajes en español natural según cuántos campeones participen.

### Consultas que Laravel invoca

| Predicado | Uso desde Laravel |
|-----------|-------------------|
| `nivel_por_xp/2` | Calcular el nivel actual de cada personaje |
| `xp_en_nivel_actual/2` | Mostrar la barra de progreso de XP |
| `puede_usar_arma/5` | Validar el equipamiento antes de la misión |
| `consulta_estado_mision/5` | Evaluar si la misión es viable |
| `consulta_juego_grupo/6` | Resolver el combate completo y devolver XP ganada |

---

## Mecánicas del Juego

### Campeones

| Campeón | Vida | Rol |
|---------|------|-----|
| Elara | 100 | Guerrera equilibrada |
| Kael | 80 | Arquero veloz |
| Rin | 70 | Maga arcana |
| Natsu | 130 | Tanque de combate |

### Misiones

| ID | Misión | Dificultad | XP | Enemigo | Objeto requerido |
|----|--------|------------|-----|---------|------------------|
| m1 | Madriguera de la Rata Gigante | 1 | 100 | Rata Gigante | — |
| m2 | Campamento de Duendes | 2 | 150 | Duende | Poción |
| m3 | Fortaleza del Goblin Guerrero | 3 | 250 | Goblin Guerrero | Escudo |
| m4 | Bosque del Hombre Lobo | 4 | 350 | Hombre Lobo | Escudo |
| m5 | Santuario del Demonio Menor | 5 | 450 | Demonio Menor | Grimorio |
| m6 | Trono del Rey Demonio | 7 | 700 | Rey Demonio | Amuleto |

### Progresión

Cada victoria otorga la XP de la misión a todos los campeones participantes. Al acumular 500 XP, un campeón sube de nivel, lo que desbloquea armas más poderosas y permite afrontar misiones de mayor dificultad. El progreso se conserva en sesión entre partidas.

---

## Rutas de la Aplicación

| Método | Ruta | Descripción |
|--------|------|-------------|
| `GET` | `/` | Portada y refugio: arma tu equipo y elige misión |
| `POST` | `/prolog/validar-arma` | Valida si un personaje puede usar un arma |
| `POST` | `/prolog/evaluar-mision` | Evalúa el estado de la misión antes de iniciarla |
| `POST` | `/prolog/resolver-mision` | Resuelve el combate y aplica la XP |
| `POST` | `/reiniciar` | Reinicia el progreso de la partida |

---

## Capturas de Pantalla

Las capturas se encuentran en la carpeta:

```text
screenshots/
```

### Portada

<img src="screenshots/portada.png" alt="Portada del juego Refugio de los Campeones" width="100%">

### El Refugio

Pantalla principal donde el jugador selecciona personajes, arma su equipo y elige la misión.

| Menú principal | Selector de personajes |
|----------------|------------------------|
| <img src="screenshots/menu.png" alt="Menú principal del refugio" width="100%"> | <img src="screenshots/selector_personajes.png" alt="Selector de campeones" width="100%"> |

| Selector de armas | Selector de artilugios |
|-------------------|------------------------|
| <img src="screenshots/selector_armas.png" alt="Selector de armas" width="100%"> | <img src="screenshots/selector_objetos.png" alt="Selector de artilugios" width="100%"> |

### Validación de equipamiento

El motor Prolog determina si cada campeón tiene nivel suficiente para el arma elegida, tanto de forma individual como para todo el equipo.

| Personaje apto | Personaje no apto |
|----------------|-------------------|
| <img src="screenshots/personaje_apto.png" alt="Personaje apto para el arma" width="100%"> | <img src="screenshots/personaje_no_apto.png" alt="Personaje sin nivel suficiente" width="100%"> |

| Equipo apto | Equipo no apto |
|-------------|----------------|
| <img src="screenshots/personajes_aptos.png" alt="Equipo completo apto" width="100%"> | <img src="screenshots/personajes_no_aptos.png" alt="Equipo con personajes sin nivel suficiente" width="100%"> |

### Misiones y combate

Cada misión muestra una pantalla inicial con el equipo desplegado y, tras resolver el combate en Prolog, el resultado narrado. La dificultad crece misión a misión, y a partir de cierto punto cada victoria conlleva subida de nivel.

#### Misión 1 — Madriguera de la Rata Gigante

| Pantalla inicial | Victoria |
|------------------|----------|
| <img src="screenshots/mision1_inicial.png" alt="Misión 1 pantalla inicial" width="100%"> | <img src="screenshots/mision1_victoria.png" alt="Victoria misión 1" width="100%"> |

#### Misión 2 — Campamento de Duendes

| Pantalla inicial | Victoria |
|------------------|----------|
| <img src="screenshots/mision2_inicial.png" alt="Misión 2 pantalla inicial" width="100%"> | <img src="screenshots/mision2_victoria.png" alt="Victoria misión 2" width="100%"> |

#### Misión 3 — Fortaleza del Goblin Guerrero

| Pantalla inicial | Victoria + subida de nivel |
|------------------|----------------------------|
| <img src="screenshots/mision3_inicial.png" alt="Misión 3 pantalla inicial" width="100%"> | <img src="screenshots/mision3_victoria.png" alt="Victoria misión 3 con subida de nivel" width="100%"> |

#### Misión 4 — Bosque del Hombre Lobo

| Pantalla inicial | Victoria + subida de nivel |
|------------------|----------------------------|
| <img src="screenshots/mision4_inicial.png" alt="Misión 4 pantalla inicial" width="100%"> | <img src="screenshots/mision4_victoria.png" alt="Victoria misión 4 con subida de nivel" width="100%"> |

#### Misión 5 — Santuario del Demonio Menor

| Pantalla inicial | Victoria + subida de nivel |
|------------------|----------------------------|
| <img src="screenshots/mision5_inicial.png" alt="Misión 5 pantalla inicial" width="100%"> | <img src="screenshots/mision5_victoria.png" alt="Victoria misión 5 con subida de nivel" width="100%"> |

#### Misión 6 — Trono del Rey Demonio

| Pantalla inicial | Victoria + subida de nivel |
|------------------|----------------------------|
| <img src="screenshots/mision6_inicial.png" alt="Misión 6 pantalla inicial" width="100%"> | <img src="screenshots/mision6_victoria.png" alt="Victoria misión 6 con subida de nivel" width="100%"> |

### Derrota

Cuando el poder total del equipo no supera la vida del enemigo, Prolog devuelve la derrota y no se otorga experiencia.

<img src="screenshots/derrota.png" alt="Pantalla de derrota" width="100%">

---

## Requisitos

- **PHP** 8.3 o superior
- **Composer**
- **SWI-Prolog** — el binario `swipl` debe estar disponible en el `PATH` del sistema

Para verificar que SWI-Prolog está instalado:

```bash
swipl --version
```

Si no lo tienes, descárgalo desde [swi-prolog.org](https://www.swi-prolog.org/download/stable).

---

## Instalación y Ejecución

### 1. Clonar e instalar dependencias

```bash
git clone https://github.com/karelgonzalezruiz/proyecto-refugio-de-campeones.git
cd proyecto-refugio-de-campeones
composer install
```

### 2. Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Preparar la base de datos (SQLite)

```bash
touch database/database.sqlite
php artisan migrate
```

### 4. Levantar la aplicación

```bash
php artisan serve
```

La aplicación queda disponible en:

```text
http://localhost:8000
```

---

## Cómo funciona la integración Laravel ↔ Prolog

Cuando el jugador resuelve una misión, `JuegoController` construye una consulta Prolog y la ejecuta a través de un proceso del sistema:

```php
$consulta = sprintf(
    'consulta_juego_grupo(%s, %s, %s, Mensaje, Resultado, XPGanada), '
    . 'writeln(Mensaje), writeln(Resultado), writeln(XPGanada), halt.',
    $equipoProlog, $objetosProlog, $mision
);

$process = new Process(['swipl', '-q', '-s', $archivoProlog, '-g', $consulta]);
$process->run();
```

Prolog imprime el resultado línea por línea (mensaje narrativo, resultado y XP), Laravel parsea esa salida y actualiza la sesión del jugador. Todas las consultas y respuestas se registran en `stderr` para depuración, visibles en la terminal de `php artisan serve`.

---

## Autor

| Integrante | Rol |
|------------|-----|
| Karel González | Diseño, motor Prolog e integración Laravel |

---
