<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

class JuegoController extends Controller
{
    public function index()
    {
        return view('juego.index', $this->datosVista());
    }

    public function validarArmaConProlog(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'personaje' => 'required|string',
            'arma' => 'required|string',
        ]);

        $personaje = $datos['personaje'];
        $arma = $datos['arma'];

        if (!$this->valorPermitido($personaje, array_keys($this->personajes()))) {
            return response()->json(['ok' => false, 'mensaje' => 'Personaje no valido.'], 422);
        }

        if (!$this->valorPermitido($arma, array_keys($this->armas()))) {
            return response()->json(['ok' => false, 'mensaje' => 'Arma no valida.'], 422);
        }

        $xp = (int) (session('xp_personajes', [])[$personaje] ?? 0);
        $nivel = $this->calcularNivel($xp);
        $consulta = sprintf(
            "puede_usar_arma(%s, %d, %s, Estado, Mensaje), writeln(Estado), writeln(Mensaje), halt.",
            $this->atomoProlog($personaje),
            $nivel,
            $arma
        );

        $salida = $this->ejecutarProlog($this->archivoProlog(), $consulta);
        $lineas = $this->lineasSalida($salida['output']);

        if (!$salida['ok'] || count($lineas) < 2) {
            return response()->json([
                'ok' => false,
                'estado' => 'error',
                'mensaje' => 'Prolog no pudo validar el arma.',
            ], 500);
        }

        $estado = $lineas[0];

        return response()->json([
            'ok' => $estado === 'puede',
            'estado' => $estado,
            'mensaje' => $lineas[1],
            'nivel' => $nivel,
        ]);
    }

    public function evaluarMisionConProlog(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglasMision());
        $preparacion = $this->prepararConsultaMision($datos);

        if (!$preparacion['ok']) {
            return response()->json([
                'ok' => false,
                'estado' => 'bloqueada',
                'mensaje' => $preparacion['mensaje'],
            ], 422);
        }

        $consulta = sprintf(
            'consulta_estado_mision(%s, %s, %s, Estado, Mensaje), writeln(Estado), writeln(Mensaje), halt.',
            $preparacion['equipo_prolog'],
            $preparacion['objetos_prolog'],
            $preparacion['mision']
        );

        $salida = $this->ejecutarProlog($this->archivoProlog(), $consulta);
        $lineas = $this->lineasSalida($salida['output']);

        if (!$salida['ok'] || count($lineas) < 2) {
            return response()->json([
                'ok' => false,
                'estado' => 'error',
                'mensaje' => 'Prolog no pudo evaluar la mision.',
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'estado' => $lineas[0],
            'mensaje' => $lineas[1],
        ]);
    }

    public function resolverMisionConProlog(Request $request)
    {
        $datos = $request->validate($this->reglasMision());
        $preparacion = $this->prepararConsultaMision($datos);

        if (!$preparacion['ok']) {
            return back()->withInput()->with('error', $preparacion['mensaje']);
        }

        $consulta = sprintf(
            'consulta_juego_grupo(%s, %s, %s, Mensaje, Resultado, XPGanada), writeln(Mensaje), writeln(Resultado), writeln(XPGanada), halt.',
            $preparacion['equipo_prolog'],
            $preparacion['objetos_prolog'],
            $preparacion['mision']
        );

        $salida = $this->ejecutarProlog($this->archivoProlog(), $consulta);
        $lineas = $this->lineasSalida($salida['output']);

        if (!$salida['ok'] || count($lineas) < 3) {
            return view('juego.index', $this->datosVista([
                'resultado' => 'No se pudo resolver la mision en Prolog.',
                'resultadoCombate' => 'bloqueada',
                'xpGanada' => 0,
                'equipoSeleccionado' => $preparacion['equipo'],
                'armasSeleccionadas' => $preparacion['armas'],
                'objetosSeleccionados' => $preparacion['objetos'],
                'misionSeleccionada' => $preparacion['mision'],
            ]));
        }

        $mensaje = $lineas[0];
        $resultadoCombate = $lineas[1];
        $xpGanada = (int) $lineas[2];
        $xpPersonajes = session('xp_personajes', []);
        $subieronNivel = [];

        if ($resultadoCombate === 'victoria' && $xpGanada > 0) {
            foreach ($preparacion['equipo'] as $personaje) {
                $xpAnterior = (int) ($xpPersonajes[$personaje] ?? 0);
                $nivelAnterior = $this->calcularNivel($xpAnterior);
                $xpNuevo = $xpAnterior + $xpGanada;
                $nivelNuevo = $this->calcularNivel($xpNuevo);

                $xpPersonajes[$personaje] = $xpNuevo;

                if ($nivelNuevo > $nivelAnterior) {
                    $subieronNivel[] = $personaje;
                }
            }

            session(['xp_personajes' => $xpPersonajes]);
        }

        return view('juego.index', $this->datosVista([
            'resultado' => $mensaje,
            'resultadoCombate' => $resultadoCombate,
            'xpGanada' => $xpGanada,
            'subieronNivel' => $subieronNivel,
            'equipoSeleccionado' => $preparacion['equipo'],
            'armasSeleccionadas' => $preparacion['armas'],
            'objetosSeleccionados' => $preparacion['objetos'],
            'misionSeleccionada' => $preparacion['mision'],
        ]));
    }

    public function reiniciar()
    {
        session()->forget('xp_personajes');

        return redirect()
            ->route('juego.index')
            ->with('success', 'Progreso reiniciado.');
    }

    private function reglasMision(): array
    {
        return [
            'equipo' => 'required|array|min:1',
            'equipo.*' => 'required|string',
            'mision' => 'required|string',
            'armas' => 'required|array',
            'objetos' => 'nullable|array',
        ];
    }

    private function prepararConsultaMision(array $datos): array
    {
        $equipo = array_values(array_unique((array) ($datos['equipo'] ?? [])));
        $mision = (string) ($datos['mision'] ?? '');
        $armas = (array) ($datos['armas'] ?? []);
        $objetos = (array) ($datos['objetos'] ?? []);

        if (!$this->valorPermitido($mision, array_keys($this->misiones()))) {
            return ['ok' => false, 'mensaje' => 'Mision no valida.'];
        }

        $xpPersonajes = session('xp_personajes', []);
        $ataques = [];
        $objetosAsignados = [];

        foreach ($equipo as $personaje) {
            if (!$this->valorPermitido($personaje, array_keys($this->personajes()))) {
                return ['ok' => false, 'mensaje' => 'Personaje no valido.'];
            }

            $arma = $armas[$personaje] ?? null;
            if (!$arma || !$this->valorPermitido($arma, array_keys($this->armas()))) {
                return ['ok' => false, 'mensaje' => "Falta un arma valida para {$personaje}."];
            }

            $nivel = $this->calcularNivel((int) ($xpPersonajes[$personaje] ?? 0));
            $ataques[] = sprintf('ataca(%s, %d, %s)', $this->atomoProlog($personaje), $nivel, $arma);

            $objeto = $objetos[$personaje] ?? 'ninguno';
            if ($objeto !== 'ninguno') {
                if (!$this->valorPermitido($objeto, array_keys($this->objetos()))) {
                    return ['ok' => false, 'mensaje' => "Objeto no valido para {$personaje}."];
                }

                $objetosAsignados[] = sprintf('usa(%s, %s)', $this->atomoProlog($personaje), $objeto);
            }
        }

        return [
            'ok' => true,
            'equipo' => $equipo,
            'armas' => $armas,
            'objetos' => $objetos,
            'mision' => $mision,
            'equipo_prolog' => '[' . implode(', ', $ataques) . ']',
            'objetos_prolog' => '[' . implode(', ', $objetosAsignados) . ']',
        ];
    }

    private function ejecutarProlog(string $archivoProlog, string $consulta): array
    {
        $this->logTerminal('PROLOG CONSULTA', $consulta);

        if (!file_exists($archivoProlog)) {
            $error = "No se encontro el archivo Prolog: {$archivoProlog}";
            $this->logTerminal('PROLOG ERROR', $error);

            return ['ok' => false, 'output' => '', 'error' => $error];
        }

        $process = new Process([
            'swipl',
            '-q',
            '-s',
            $archivoProlog,
            '-g',
            $consulta,
        ]);

        $process->run();

        $this->logTerminal('PROLOG RESPUESTA', trim($process->getOutput()));

        if (!$process->isSuccessful()) {
            $this->logTerminal('PROLOG ERROR', trim($process->getErrorOutput()));
        }

        return [
            'ok' => $process->isSuccessful(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];
    }

    private function logTerminal(string $titulo, mixed $contenido): void
    {
        $mensaje = is_string($contenido)
            ? $contenido
            : json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $stream = fopen('php://stderr', 'w');
        if ($stream === false) {
            return;
        }

        fwrite($stream, "\n================ {$titulo} ================\n");
        fwrite($stream, ($mensaje === '' ? '[sin salida]' : $mensaje) . "\n");
        fwrite($stream, "============================================\n\n");
        fclose($stream);
    }

    private function lineasSalida(string $salida): array
    {
        if (trim($salida) === '') {
            return [];
        }

        return preg_split('/\r\n|\r|\n/', trim($salida)) ?: [];
    }

    private function datosVista(array $extra = []): array
    {
        $xpPersonajes = session('xp_personajes', []);
        $nivelesPersonajes = [];
        $xpActualNivel = [];

        foreach ($this->personajes() as $nombre => $datos) {
            $xp = (int) ($xpPersonajes[$nombre] ?? 0);
            $nivelesPersonajes[$nombre] = $this->calcularNivel($xp);
            $xpActualNivel[$nombre] = $this->xpEnNivelActual($xp);
        }

        return array_merge([
            'personajes' => $this->personajes(),
            'armas' => $this->armasOrdenadas(),
            'objetos' => $this->objetosOrdenados(),
            'misiones' => $this->misiones(),
            'xpPersonajes' => $xpPersonajes,
            'nivelesPersonajes' => $nivelesPersonajes,
            'xpActualNivel' => $xpActualNivel,
        ], $extra);
    }

    private function personajes(): array
    {
        return [
            'Elara' => ['vida' => 100, 'rol' => 'Guerrera equilibrada'],
            'Kael' => ['vida' => 80, 'rol' => 'Arquero veloz'],
            'Rin' => ['vida' => 70, 'rol' => 'Maga arcana'],
            'Natsu' => ['vida' => 130, 'rol' => 'Tanque de combate'],
        ];
    }

    private function armas(): array
    {
        return [
            'daga' => ['nombre' => 'Daga', 'poder' => 20, 'nivel' => 1],
            'espada_basica' => ['nombre' => 'Espada basica', 'poder' => 35, 'nivel' => 1],
            'arco_simple' => ['nombre' => 'Arco simple', 'poder' => 30, 'nivel' => 1],
            'baston_magico' => ['nombre' => 'Baston magico', 'poder' => 40, 'nivel' => 2],
            'lanza_reforzada' => ['nombre' => 'Lanza reforzada', 'poder' => 55, 'nivel' => 2],
            'espada_acero' => ['nombre' => 'Espada de acero', 'poder' => 75, 'nivel' => 3],
            'varita_arcana' => ['nombre' => 'Varita arcana', 'poder' => 95, 'nivel' => 4],
            'maza_pesada' => ['nombre' => 'Maza pesada', 'poder' => 115, 'nivel' => 5],
        ];
    }

    /**
     * Armas para mostrar en el cofre: agrupadas por nivel requerido (ascendente)
     * y, dentro de cada nivel, ordenadas de menor a mayor poder.
     */
    private function armasOrdenadas(): array
    {
        $armas = $this->armas();

        uasort($armas, function (array $a, array $b): int {
            return [$a['nivel'], $a['poder']] <=> [$b['nivel'], $b['poder']];
        });

        return $armas;
    }

    /**
     * Artilugios para mostrar en el cofre: ordenados alfabeticamente por nombre.
     */
    private function objetosOrdenados(): array
    {
        $objetos = $this->objetos();

        uasort($objetos, function (array $a, array $b): int {
            return strcmp($a['nombre'], $b['nombre']);
        });

        return $objetos;
    }

    private function objetos(): array
    {
        return [
            'pocion' => ['nombre' => 'Pocion', 'tipo' => 'Apoyo'],
            'escudo' => ['nombre' => 'Escudo', 'tipo' => 'Defensa'],
            'amuleto' => ['nombre' => 'Amuleto', 'tipo' => 'Magia'],
            'grimorio' => ['nombre' => 'Grimorio', 'tipo' => 'Conocimiento'],
        ];
    }

    private function misiones(): array
    {
        return [
            'm1' => ['nombre' => 'Madriguera de la Rata Gigante', 'dificultad' => 1, 'xp' => 100, 'enemigo' => 'Rata Gigante'],
            'm2' => ['nombre' => 'Campamento de Duendes', 'dificultad' => 2, 'xp' => 150, 'enemigo' => 'Duende', 'requiere' => 'pocion'],
            'm3' => ['nombre' => 'Fortaleza del Goblin Guerrero', 'dificultad' => 3, 'xp' => 250, 'enemigo' => 'Goblin Guerrero', 'requiere' => 'escudo'],
            'm4' => ['nombre' => 'Bosque del Hombre Lobo', 'dificultad' => 4, 'xp' => 350, 'enemigo' => 'Hombre Lobo', 'requiere' => 'escudo'],
            'm5' => ['nombre' => 'Santuario del Demonio Menor', 'dificultad' => 5, 'xp' => 450, 'enemigo' => 'Demonio Menor', 'requiere' => 'grimorio'],
            'm6' => ['nombre' => 'Trono del Rey Demonio', 'dificultad' => 7, 'xp' => 700, 'enemigo' => 'Rey Demonio', 'requiere' => 'amuleto'],
        ];
    }

    private function archivoProlog(): string
    {
        return storage_path('prolog/base_conocimiento_prolog.pl');
    }

    private function consultarEnteroProlog(string $consulta): ?int
    {
        $salida = $this->ejecutarProlog($this->archivoProlog(), $consulta);
        $valor = trim($salida['output']);

        if (!$salida['ok'] || !preg_match('/^-?\d+$/', $valor)) {
            return null;
        }

        return (int) $valor;
    }

    private function calcularNivel(int $xp): int
    {
        $nivel = $this->consultarEnteroProlog(
            "nivel_por_xp({$xp}, Nivel), writeln(Nivel), halt."
        );

        return $nivel ?? (intdiv($xp, 500) + 1);
    }

    private function xpEnNivelActual(int $xp): int
    {
        $xpActual = $this->consultarEnteroProlog(
            "xp_en_nivel_actual({$xp}, XPActual), writeln(XPActual), halt."
        );

        return $xpActual ?? ($xp % 500);
    }

    private function atomoProlog(string $valor): string
    {
        return "'" . str_replace("'", "''", $valor) . "'";
    }

    private function valorPermitido(string $valor, array $permitidos): bool
    {
        return in_array($valor, $permitidos, true);
    }
}
