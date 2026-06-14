% ============================================================
% BASE DE CONOCIMIENTO DEL JUEGO
% ============================================================
% Laravel consulta este archivo para:
% - calcular niveles desde la XP,
% - evaluar si una mision esta disponible,
% - resolver el combate,
% - devolver mensaje, resultado y XP ganada.
%
% Consultas principales usadas desde Laravel:
% - nivel_por_xp/2
% - xp_en_nivel_actual/2
% - consulta_estado_mision/5
% - consulta_juego_grupo/6
% ============================================================


% ============================================================
% DATOS PRINCIPALES DEL JUEGO
% ============================================================

% personaje(Nombre, NivelInicial, Vida).
personaje('Elara', 1, 100).
personaje('Kael', 1, 80).
personaje('Rin', 1, 70).
personaje('Natsu', 1, 130).

% mision(ID, Nombre, Dificultad, XP).
mision(m1, 'Madriguera de la Rata Gigante', 1, 100).
mision(m2, 'Campamento de Duendes', 2, 150).
mision(m3, 'Fortaleza del Goblin Guerrero', 3, 250).
mision(m4, 'Bosque del Hombre Lobo', 4, 350).
mision(m5, 'Santuario del Demonio Menor', 5, 450).
mision(m6, 'Trono del Rey Demonio', 7, 700).

% requiere(MisionID, ObjetoNecesario).
requiere(m2, pocion).
requiere(m3, escudo).
requiere(m4, escudo).
requiere(m5, grimorio).
requiere(m6, amuleto).

% arma(NombreArma, Poder, NivelRequerido).
arma(daga, 20, 1).
arma(espada_basica, 35, 1).
arma(arco_simple, 30, 1).
arma(baston_magico, 40, 2).
arma(lanza_reforzada, 55, 2).
arma(espada_acero, 75, 3).
arma(varita_arcana, 95, 4).
arma(maza_pesada, 115, 5).

% objeto(NombreObjeto, Tipo).
objeto(pocion, apoyo).
objeto(escudo, defensa).
objeto(amuleto, magia).
objeto(grimorio, conocimiento).

% enemigo(Nombre, Tipo, Vida).
enemigo('Rata Gigante', basico, 25).
enemigo('Duende', basico, 40).
enemigo('Goblin Guerrero', intermedio, 60).
enemigo('Hombre Lobo', intermedio, 85).
enemigo('Demonio Menor', avanzado, 110).
enemigo('Rey Demonio', jefe_final, 150).

% enemigo_mision(MisionID, Enemigo).
enemigo_mision(m1, 'Rata Gigante').
enemigo_mision(m2, 'Duende').
enemigo_mision(m3, 'Goblin Guerrero').
enemigo_mision(m4, 'Hombre Lobo').
enemigo_mision(m5, 'Demonio Menor').
enemigo_mision(m6, 'Rey Demonio').


% ============================================================
% XP Y NIVELES
% ============================================================
% Laravel guarda la XP en sesion, pero consulta a Prolog para
% calcular el nivel y la XP acumulada dentro del nivel actual.
% ============================================================

xp_por_nivel(500).

nivel_por_xp(XP, Nivel) :-
    XP >= 0,
    xp_por_nivel(XPNivel),
    Nivel is (XP // XPNivel) + 1.

xp_en_nivel_actual(XP, XPActual) :-
    XP >= 0,
    xp_por_nivel(XPNivel),
    XPActual is XP mod XPNivel.


% ============================================================
% VALIDACION DE ARMAS
% ============================================================

puede_usar_arma(Personaje, Nivel, Arma, puede, Mensaje) :-
    personaje(Personaje, _, _),
    arma(Arma, _, NivelRequerido),
    Nivel >= NivelRequerido,
    atomic_list_concat([Personaje, "puede usar", Arma], ' ', Mensaje).

puede_usar_arma(Personaje, Nivel, Arma, no_puede, Mensaje) :-
    personaje(Personaje, _, _),
    arma(Arma, _, NivelRequerido),
    Nivel < NivelRequerido,
    atomic_list_concat(
        [Personaje, "no puede usar", Arma, "requiere nivel", NivelRequerido],
        ' ',
        Mensaje
    ).


% ============================================================
% TEXTOS PARA MENSAJES
% ============================================================
% Reglas auxiliares para formar mensajes de mision y combate.
% No afectan el resultado, solo el texto que recibe Laravel.
% ============================================================

tiempo(presente).
tiempo(pasado).

persona(tercera).

numero(singular).
numero(plural).

conjugacion("ser", presente, tercera, singular, "es").
conjugacion("ser", presente, tercera, plural, "son").
conjugacion("ser", pasado, tercera, singular, "fue").

conjugacion("atacar", presente, tercera, singular, "ataca").
conjugacion("atacar", presente, tercera, plural, "atacan").

conjugacion("ganar", pasado, tercera, singular, "gano").
conjugacion("ganar", pasado, tercera, plural, "ganaron").

conjugacion("sobrevivir", pasado, tercera, singular, "sobrevivio").

conjugar_accion(Verbo, Tiempo, Persona, Numero, Conjugacion) :-
    tiempo(Tiempo),
    persona(Persona),
    numero(Numero),
    conjugacion(Verbo, Tiempo, Persona, Numero, Conjugacion).

numero_grupo([_], singular).
numero_grupo([_,_|_], plural).

sujeto_grupo([Personaje], Personaje).
sujeto_grupo(Grupo, Nombres) :-
    Grupo = [_,_|_],
    atomic_list_concat(Grupo, ', ', Nombres).

sujeto_campeon([_], "el campeon").
sujeto_campeon([_,_|_], "los campeones").

sujeto_enemigo("el enemigo").

adjetivo_capacidad(singular, "capaz").
adjetivo_capacidad(plural, "capaces").

texto_xp(singular, "XP").
texto_xp(plural, "XP cada uno").


% ============================================================
% AUXILIARES GENERALES
% ============================================================
% Permiten que las reglas trabajen con un ataque individual o
% con una lista de ataques.
% ============================================================

es_lista([]).
es_lista([_|_]).

entrada_ataque_a_grupo(Entrada, Entrada) :-
    es_lista(Entrada).

entrada_ataque_a_grupo(Entrada, [Entrada]) :-
    Entrada = ataca(_, _, _).


% ============================================================
% EVALUACION DE MISIONES
% ============================================================
% Determina si una mision es recomendada, riesgosa o bloqueada
% segun el nivel total del equipo y los objetos requeridos.
% ============================================================

nivel_equipo([], 0).

nivel_equipo([ataca(Personaje, Nivel, _)|Resto], NivelTotal) :-
    personaje(Personaje, _, _),
    Nivel > 0,
    nivel_equipo(Resto, NivelResto),
    NivelTotal is Nivel + NivelResto.

objetos_equipo([], []).

objetos_equipo([usa(Personaje, Objeto)|Resto], [Objeto|ObjetosResto]) :-
    personaje(Personaje, _, _),
    objeto(Objeto, _),
    objetos_equipo(Resto, ObjetosResto).

tiene_objetos_requeridos(Objetos, MisionID) :-
    forall(requiere(MisionID, Objeto), member(Objeto, Objetos)).

estado_mision(EquipoAtaque, _, MisionID, recomendada) :-
    nivel_equipo(EquipoAtaque, NivelTotal),
    mision(MisionID, _, Dificultad, _),
    NivelTotal >= Dificultad.

estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, riesgosa) :-
    nivel_equipo(EquipoAtaque, NivelTotal),
    mision(MisionID, _, Dificultad, _),
    NivelTotal < Dificultad,
    NivelConApoyo is NivelTotal + 1,
    NivelConApoyo >= Dificultad,
    objetos_equipo(ObjetosAsignados, Objetos),
    tiene_objetos_requeridos(Objetos, MisionID).

estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, bloqueada) :-
    mision(MisionID, _, _, _),
    \+ estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, recomendada),
    \+ estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, riesgosa).

puede_iniciar_mision(EquipoAtaque, ObjetosAsignados, MisionID, Estado) :-
    (
        estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, recomendada),
        Estado = recomendada
    ;
        estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, riesgosa),
        Estado = riesgosa
    ).

mensaje_estado_mision(recomendada, "Mision recomendada: el equipo tiene nivel suficiente.").
mensaje_estado_mision(riesgosa, "Mision riesgosa: el equipo usa un objeto de apoyo para intentarla.").
mensaje_estado_mision(bloqueada, "Mision bloqueada: falta nivel u objeto requerido.").


% ============================================================
% REPORTE DE MISION
% ============================================================
% Construye el texto inicial que explica el estado de la mision.
% ============================================================

reporte_inicio(EquipoAtaque, MisionID, Estado, Mensaje) :-
    personajes_de_ataques(EquipoAtaque, Grupo),
    numero_grupo(Grupo, Numero),
    sujeto_grupo(Grupo, Sujeto),
    adjetivo_capacidad(Numero, Adjetivo),
    texto_xp(Numero, TextoXP),
    mision(MisionID, Nombre, _, XP),
    conjugar_accion("ser", presente, tercera, Numero, VerboSer),
    mensaje_estado_mision(Estado, MensajeEstado),
    atomic_list_concat(
        [Sujeto, VerboSer, Adjetivo, "de completar", Nombre, "por", XP, TextoXP, "-", MensajeEstado],
        ' ',
        Mensaje
    ).


% ============================================================
% COMBATE
% ============================================================
% Calcula el poder del equipo, compara contra la vida del enemigo
% y devuelve victoria o derrota.
% ============================================================

poder_ataque(ataca(Personaje, Nivel, Arma), Poder) :-
    personaje(Personaje, _, _),
    arma(Arma, Poder, NivelRequerido),
    Nivel >= NivelRequerido.

poderes_equipo([], [], 0).

poderes_equipo([Campeon|Resto], [Poder|PoderesResto], PoderTotal) :-
    poder_ataque(Campeon, Poder),
    poderes_equipo(Resto, PoderesResto, PoderResto),
    PoderTotal is Poder + PoderResto.

descripcion_uso(ataca(Personaje, _, Arma), Texto) :-
    atomic_list_concat([Personaje, "con", Arma], ' ', Texto).

descripcion_campeones([Campeon], Texto) :-
    descripcion_uso(Campeon, Texto).

descripcion_campeones([Campeon1, Campeon2], Texto) :-
    descripcion_uso(Campeon1, Texto1),
    descripcion_uso(Campeon2, Texto2),
    atomic_list_concat([Texto1, "y", Texto2], ' ', Texto).

descripcion_campeones([Campeon|Resto], Texto) :-
    Resto = [_,_|_],
    descripcion_uso(Campeon, TextoCampeon),
    descripcion_campeones(Resto, TextoResto),
    atomic_list_concat([TextoCampeon, ", ", TextoResto], '', Texto).

texto_poderes([Poder], Texto) :-
    atomic_list_concat([Poder], '', Texto).

texto_poderes([Poder|Resto], Texto) :-
    Resto = [_|_],
    texto_poderes(Resto, TextoResto),
    atomic_list_concat([Poder, " + ", TextoResto], '', Texto).

resultado_combate(Campeones, Enemigo, PoderTotal, Vida, Resultado, Mensaje) :-
    numero_grupo(Campeones, NumeroCampeones),
    sujeto_campeon(Campeones, SujetoCampeon),
    sujeto_enemigo(SujetoEnemigo),
    (
        PoderTotal >= Vida ->
            Resultado = victoria,
            conjugar_accion("ser", pasado, tercera, singular, VerboSer),
            conjugar_accion("ganar", pasado, tercera, NumeroCampeones, VerboGanar),
            atomic_list_concat(
                [
                    Enemigo,
                    VerboSer,
                    "derrotado y",
                    SujetoCampeon,
                    VerboGanar,
                    "esta batalla."
                ],
                ' ',
                Mensaje
            )
        ;
            Resultado = derrota,
            VidaRestante is Vida - PoderTotal,
            conjugar_accion("sobrevivir", pasado, tercera, singular, VerboSobrevivir),
            conjugar_accion("ganar", pasado, tercera, singular, VerboGanar),
            atomic_list_concat(
                [
                    Enemigo,
                    VerboSobrevivir,
                    "con",
                    VidaRestante,
                    "de vida y",
                    SujetoEnemigo,
                    VerboGanar,
                    "esta batalla contra",
                    SujetoCampeon
                ],
                ' ',
                MensajeBase
            ),
            atomic_list_concat([MensajeBase, "."], '', Mensaje)
    ).

ejecutar_ataque(Entrada, Enemigo, Mensaje) :-
    ejecutar_ataque(Entrada, Enemigo, Mensaje, _).

ejecutar_ataque(Entrada, Enemigo, Mensaje, Resultado) :-
    entrada_ataque_a_grupo(Entrada, Campeones),
    Campeones = [_|_],
    enemigo(Enemigo, _, Vida),
    poderes_equipo(Campeones, Poderes, PoderTotal),
    descripcion_campeones(Campeones, TextoCampeones),
    texto_poderes(Poderes, TextoPoderes),
    personajes_de_ataques(Campeones, Grupo),
    numero_grupo(Grupo, NumeroCampeones),
    conjugar_accion("atacar", presente, tercera, NumeroCampeones, VerboAtacar),
    atomic_list_concat([PoderTotal, " (", TextoPoderes, ")"], '', TextoPoder),
    resultado_combate(Grupo, Enemigo, PoderTotal, Vida, Resultado, MensajeResultado),
    atomic_list_concat(
        [
            TextoCampeones,
            VerboAtacar,
            "a",
            Enemigo,
            "con un poder total de",
            TextoPoder
        ],
        ' ',
        Inicio
    ),
    atomic_list_concat([Inicio, ". ", MensajeResultado], '', Mensaje).

personajes_de_ataques([], []).

personajes_de_ataques([ataca(Personaje, _, _)|Resto], [Personaje|PersonajesResto]) :-
    personajes_de_ataques(Resto, PersonajesResto).


% ============================================================
% CONSULTAS PUBLICAS PARA LARAVEL
% ============================================================
% Estas son las reglas que Laravel debe llamar desde PHP.
% ============================================================

consulta_estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, Estado, Mensaje) :-
    estado_mision(EquipoAtaque, ObjetosAsignados, MisionID, Estado),
    mensaje_estado_mision(Estado, Mensaje).

consulta_juego_grupo(EquipoAtaque, ObjetosAsignados, MisionID, MensajeFinal) :-
    consulta_juego_grupo(EquipoAtaque, ObjetosAsignados, MisionID, MensajeFinal, _, _).

consulta_juego_grupo(EquipoAtaque, ObjetosAsignados, MisionID, MensajeFinal, Resultado, XPGanada) :-
    entrada_ataque_a_grupo(EquipoAtaque, Ataques),
    Ataques = [_|_],
    puede_iniciar_mision(Ataques, ObjetosAsignados, MisionID, Estado),
    reporte_inicio(Ataques, MisionID, Estado, MensajeMision),
    enemigo_mision(MisionID, Enemigo),
    ejecutar_ataque(Ataques, Enemigo, MensajeCombate, Resultado),
    mision(MisionID, _, _, XP),
    (
        Resultado = victoria ->
            XPGanada = XP
        ;
            XPGanada = 0
    ),
    atomic_list_concat([MensajeMision, " ", MensajeCombate, " XP ganada: ", XPGanada, "."], '', MensajeFinal).
