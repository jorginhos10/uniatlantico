<?php
// config/PlanAccionCompleto.php
// Llena el formato oficial FOR-DE-144 (config/plantillas/FOR-DE-144.xlsx) con los datos del sistema.
// No reconstruye el libro: copia la plantilla y escribe solo en las celdas de datos, así se conservan hojas, estilos,
// fórmulas, listas desplegables, gráficos y tablas dinámicas. Excel recalcula todo al abrirlo.

class PlanAccionCompleto {
    const PLANTILLA = __DIR__ . '/plantillas/FOR-DE-144.xlsx';

    // Rutas internas de las hojas que se llenan
    const HOJA_FORMULACION = 'xl/worksheets/sheet2.xml';
    const HOJA_SEGUIMIENTO = 'xl/worksheets/sheet3.xml';
    const HOJA_FACULTADES  = 'xl/worksheets/sheet4.xml';

    const MAX_ACTIVIDADES = 1001; // filas 10 a 1010 con fórmulas en la plantilla
    const MAX_GESTIONADAS = 250;  // filas 12 a 261 de la hoja de facultades

    // Orden de los bloques de la hoja de facultades (cada uno ocupa 9 columnas desde la T) y palabra que identifica cada facultad
    private static $facultades = ['arquitectura', 'bellas artes', 'basicas', 'economicas', 'humanas', 'juridicas', 'educacion', 'ingenieria', 'salud', 'quimica'];

    // Columnas de planes institucionales de Formulación (encabezado de la plantilla)
    private static $planes = [
        'Z' => 'Propuestas rectorales', 'AA' => 'Plan de Mejoramiento Institucional',
        'AB' => 'Plan Institucional de Archivos de la Entidad', 'AC' => 'Plan Anticorrupción y de Atención al Ciudadano',
        'AD' => 'Plan Anual de Adquisiciones', 'AE' => 'Plan Anual de Vacantes', 'AF' => 'Plan de Incentivos Institucionales',
        'AG' => 'Plan de Previsión de Recursos Humanos', 'AH' => 'Plan de Seguridad y Privacidad de la Información',
        'AI' => 'Plan de Trabajo Anual en Seguridad y Salud en el Trabajo', 'AJ' => 'Plan de Tratamiento de Riesgos de Seguridad y Privacidad de la Información',
        'AK' => 'Plan Estratégico de Talento Humano', 'AL' => 'Plan Estratégico de Tecnologías de la Información y las Comunicaciones ­PETI',
        'AM' => 'Plan Institucional de Capacitación',
    ];

    /**
     * $registros: filas de formulacion_144 (con linea_codigo, motor_codigo, proyecto_codigo), cada una con
     * 'distribucion' => filas de formulacion_distribucion_facultad_144 y 'anio'.
     * $nombresFacultad: [facultad_id => nombre]. Devuelve la ruta de un archivo temporal .xlsx.
     */
    public static function generar(array $registros, array $nombresFacultad, $anio) {
        if (!class_exists('ZipArchive')) throw new RuntimeException('El servidor no tiene la extensión ZIP de PHP.');
        if (!is_file(self::PLANTILLA)) throw new RuntimeException('Falta la plantilla del formato FOR-DE-144 en el servidor.');
        if (count($registros) > self::MAX_ACTIVIDADES) throw new RuntimeException('El plan supera las ' . self::MAX_ACTIVIDADES . ' actividades que admite el formato.');

        $destino = tempnam(sys_get_temp_dir(), 'poa');
        if (!copy(self::PLANTILLA, $destino)) throw new RuntimeException('No se pudo preparar el archivo.');
        $zip = new ZipArchive();
        if ($zip->open($destino) !== true) throw new RuntimeException('La plantilla está dañada.');

        $formulacion = [];
        $seguimiento = [];
        $formatos = ['F' => [], 'S' => [], 'FAC' => []]; // [hoja][fila][columna] => ¿porcentaje?
        $estilos = $zip->getFromName('xl/styles.xml');
        $catalogo = self::textosPlantilla($zip);
        $oficial = function ($t) use ($catalogo) { return $catalogo[self::llave($t)] ?? $t; }; // mismo texto que las listas del formato
        $escala = [];
        foreach (['ponderacion_proyectos', 'ponderacion_actividades'] as $campo) {
            $max = 0;
            foreach ($registros as $r) $max = max($max, (float)self::cantidad($r[$campo] ?? '', false));
            $escala[$campo] = $max > 1 ? 100 : 1; // si se guardan como 6 = 6 %, también el 1 es 1 %
        }
        $objetivos = self::objetivosPlantilla($zip);
        $calc = ['F' => [], 'S' => [], 'FAC' => []]; // resultado de las fórmulas, para que se vea aunque Excel no recalcule
        $gestionadas = []; // en el mismo orden en que la hoja de facultades las toma de Formulación (columna N = X)
        foreach (array_values($registros) as $i => $r) {
            $fila = 10 + $i;
            $esPorc = ($r['unidad_medida'] ?? '') === 'Porcentaje';
            $meta = function ($v) use ($esPorc) { return self::cantidad($v, $esPorc); };
            $porFacultad = self::porBloque($r['distribucion'] ?? [], $nombresFacultad);
            $gestionada = (int)($r['gestionado_facultades'] ?? 0) === 1
                || array_filter($r['distribucion'] ?? [], function ($d) { return (float)($d['distribucion'] ?? 0) > 0; });

            $f = [
                'B' => self::cantidad($r['anio'] ?? $anio, false),
                'C' => $oficial(self::conCodigo($r['linea_codigo'] ?? '', $r['linea_estrategica'] ?? '')),
                'E' => $oficial($r['estrategia'] ?? ''),
                'F' => $oficial(self::conCodigo($r['motor_codigo'] ?? '', $r['motor_desarrollo'] ?? '')),
                'G' => $r['meta_resultado'] ?? '',
                'H' => $oficial(self::conCodigo($r['proyecto_codigo'] ?? '', $r['proyecto'] ?? '')),
                'I' => self::ponderacion($r['ponderacion_proyectos'] ?? '', $escala['ponderacion_proyectos']),
                'J' => $r['actividad_proyecto'] ?? '',
                'K' => self::ponderacion($r['ponderacion_actividades'] ?? '', $escala['ponderacion_actividades']),
                'L' => $r['responsable_formulacion'] ?? '',
                'M' => $r['id_indicador'] ?? '',
                'N' => $gestionada ? 'X' : '',
                'O' => $r['nombre_indicador'] ?? '',
                'P' => $r['formula_medicion'] ?? '',
                'Q' => $r['frecuencia_medicion'] ?? '',
                'R' => $r['unidad_medida'] ?? '',
                'S' => $r['descripcion_indicador'] ?? '',
                'T' => $r['tipo_medicion'] ?? '',
                'U' => $meta($r['linea_base_meta'] ?? ''),
                'V' => $meta($r['meta_s1'] ?? ''),
                'W' => $meta($r['meta_s2'] ?? ''),
            ];
            $suyos = json_decode((string)($r['planes_institucionales'] ?? ''), true);
            $suyos = is_array($suyos) ? array_map([self::class, 'normalizar'], $suyos) : [];
            foreach (self::$planes as $col => $nombre) $f[$col] = in_array(self::normalizar($nombre), $suyos, true) ? 'X' : '';
            $formulacion[$fila] = $f;
            $calc['F'][$fila] = ['A' => $i + 1, 'D' => $objetivos[self::llave($f['C'])] ?? ''];
            $vista = $f + $calc['F'][$fila]; // la fila de Formulación tal como la ven las otras hojas
            // Seguimiento repite las columnas de Formulación; desde la N van corridas una columna
            foreach (['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E', 'F' => 'F', 'G' => 'G', 'H' => 'H', 'I' => 'I', 'J' => 'J', 'K' => 'K',
                      'L' => 'L', 'M' => 'M', 'N' => 'O', 'O' => 'P', 'P' => 'Q', 'Q' => 'R', 'R' => 'S', 'S' => 'T', 'U' => 'U'] as $de => $origen) {
                $calc['S'][$fila][$de] = $vista[$origen] ?? '';
            }
            $formatos['F'][$fila] = array_fill_keys(['U', 'V', 'W'], $esPorc);
            $formatos['S'][$fila] = array_fill_keys(['V', 'W'], $esPorc);

            $seguimiento[$fila] = [
                'V' => $meta($r['semestre1_seguimiento'] ?? ''),
                'W' => $meta($r['semestre2_seguimiento'] ?? ''),
                'AC' => self::semestres($r['logros'] ?? '', $r['logros_sem2'] ?? ''),
                'AD' => self::semestres($r['limites'] ?? '', $r['limites_sem2'] ?? ''),
                'AE' => self::semestres($r['observacion_estado'] ?? '', $r['observacion_estado_sem2'] ?? ''),
                'AF' => self::semestres($r['acciones_fortalecimiento'] ?? '', $r['acciones_fortalecimiento_sem2'] ?? ''),
            ];

            // Meta del plan (X, Y) y cumplimiento en Seguimiento, que la muestra en T
            [$x, $y, $umbral] = self::consolidado($f['T'], $esPorc, $f['U'], $f['V'], $f['W']);
            $calc['F'][$fila] += ['X' => $x, 'Y' => $y];
            [$xs, $ys] = self::consolidado($f['T'], $esPorc, $f['U'], $seguimiento[$fila]['V'], $seguimiento[$fila]['W'], $umbral);
            $calc['S'][$fila] += ['T' => $y, 'X' => $xs, 'Y' => $ys];

            if ($gestionada && count($gestionadas) < self::MAX_GESTIONADAS) {
                // La hoja de facultades trae de Formulación la fila de la actividad, con las columnas en este orden
                $fac = ['A' => $i + 1];
                foreach (['B' => 'A', 'C' => 'B', 'D' => 'C', 'E' => 'D', 'F' => 'E', 'G' => 'F', 'H' => 'H', 'I' => 'J', 'J' => 'K',
                          'K' => 'L', 'L' => 'O', 'M' => 'P', 'N' => 'Q', 'O' => 'R', 'P' => 'S'] as $de => $origen) {
                    $fac[$de] = $vista[$origen] ?? '';
                }
                $calc['FAC'][12 + count($gestionadas)] = $fac;
                $gestionadas[] = [$porFacultad, $meta, $esPorc];
            }
        }

        $facultades = [];
        foreach ($gestionadas as $i => [$porFacultad, $meta, $esPorc]) {
            $f = [];
            foreach (self::$facultades as $b => $clave) {
                $d = $porFacultad[$b] ?? [];
                $base = 20 + 9 * $b; // columna T = 20
                $f[self::letra($base)] = '';                                              // meta semestre 1 (el sistema da una sola meta)
                $f[self::letra($base + 1)] = (float)($d['distribucion'] ?? 0) > 0 ? $meta($d['distribucion']) : ''; // meta semestre 2
                $f[self::letra($base + 3)] = $meta($d['seguimiento_sem1'] ?? '');
                $f[self::letra($base + 4)] = $meta($d['seguimiento_sem2'] ?? '');
                $f[self::letra($base + 5)] = self::semestres($d['seguimiento_descripcion'] ?? '', $d['seguimiento_descripcion2'] ?? '');
                foreach ([0, 1, 3, 4] as $c) $formatos['FAC'][12 + $i][self::letra($base + $c)] = $esPorc;
            }
            $facultades[12 + $i] = $f;
        }

        // Columnas de datos que se vacían en las filas sin registro
        $n = count($formulacion);
        $colsF = array_merge(['B', 'C', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W'], array_keys(self::$planes));
        $colsS = ['V', 'W', 'AC', 'AD', 'AE', 'AF'];
        $colsFac = [];
        foreach (self::$facultades as $b => $clave) foreach ([0, 1, 3, 4, 5] as $d) $colsFac[] = self::letra(20 + 9 * $b + $d);

        self::llenar($zip, self::HOJA_FORMULACION, $formulacion, $colsF, 10, 1010, 9 + max(1, $n), $formatos['F'], $estilos, $calc['F']);
        self::llenar($zip, self::HOJA_SEGUIMIENTO, $seguimiento, $colsS, 10, 1012, 9 + max(1, $n), $formatos['S'], $estilos, $calc['S']);
        self::llenar($zip, self::HOJA_FACULTADES, $facultades, $colsFac, 12, 261, 11 + max(1, count($facultades)), $formatos['FAC'], $estilos, $calc['FAC']);
        $zip->addFromString('xl/styles.xml', $estilos);
        self::formulado($zip);
        self::prepararRecalculo($zip, 9 + max(1, $n));

        if (!$zip->close()) throw new RuntimeException('No se pudo escribir el archivo.');
        return $destino;
    }

    // Escribe los datos fila por fila; las filas de la tabla sin registro quedan vacías y ocultas.
    // También quita los resultados guardados de las fórmulas (eran los de la plantilla) para que no se vean datos ajenos.
    private static function llenar(ZipArchive $zip, $ruta, array $datos, array $columnas, $primera, $ultima, $ultimaVisible, array $formatos, &$estilos, array $calculados = []) {
        $xml = $zip->getFromName($ruta);
        if ($xml === false) throw new RuntimeException('La plantilla no tiene la hoja esperada.');
        $partes = explode('</row>', $xml);
        unset($xml);
        foreach ($partes as &$parte) {
            $parte = preg_replace_callback('~<c ([^>]*?)(?<!/)>(<f(?:\s[^>]*?)?(?:/>|>[^<]*</f>))(?:<v(?:\s[^>]*)?(?:/>|>[^<]*</v>))?</c>~', function ($m) {
                return '<c ' . preg_replace('~\s+t="[^"]*"~', '', $m[1]) . '>' . $m[2] . '</c>';
            }, $parte);

            $ini = strrpos($parte, '<row ');
            if ($ini === false) continue;
            $fin = strpos($parte, '>', $ini);
            $etiqueta = substr($parte, $ini, $fin - $ini + 1);
            if (substr($etiqueta, -2) === '/>' || !preg_match('~ r="(\d+)"~', $etiqueta, $m)) continue;
            $num = (int)$m[1];
            if ($num < $primera || $num > $ultima) continue;

            $celdas = self::celdas(substr($parte, $fin + 1));
            $valores = $datos[$num] ?? [];
            foreach ($columnas as $col) {
                $idx = self::indice($col);
                $estilo = isset($celdas[$idx]) && preg_match('~ s="(\d+)"~', $celdas[$idx], $s) ? ' s="' . $s[1] . '"' : '';
                if (isset($formatos[$num][$col])) {
                    $base = preg_match('~\d+~', $estilo, $s) ? (int)$s[0] : 0;
                    $estilo = ' s="' . self::estiloNumero($estilos, $base, $formatos[$num][$col]) . '"';
                }
                $celdas[$idx] = self::celda($col . $num, $estilo, $valores[$col] ?? '');
            }
            foreach ($calculados[$num] ?? [] as $col => $v) {
                $idx = self::indice($col);
                if (isset($celdas[$idx])) $celdas[$idx] = self::conResultado($celdas[$idx], $v);
            }
            ksort($celdas);

            $visible = $num <= $ultimaVisible;
            $estabaOculta = strpos($etiqueta, ' hidden="1"') !== false;
            $etiqueta = str_replace(' hidden="1"', '', $etiqueta);
            if (!$visible) {
                $etiqueta = substr($etiqueta, 0, -1) . ' hidden="1">';
            } elseif ($estabaOculta) { // la plantilla la traía oculta y baja: se le da la altura de una fila de datos
                $etiqueta = preg_replace('~ (ht|customHeight)="[^"]*"~', '', $etiqueta);
                $etiqueta = substr($etiqueta, 0, -1) . ' ht="90" customHeight="1">';
            }
            $parte = substr($parte, 0, $ini) . $etiqueta . implode('', $celdas);
        }
        unset($parte);
        $xml = implode('</row>', $partes);
        // Los comentarios de revisión de la plantilla pertenecen a sus filas originales
        $xml = preg_replace('~<legacyDrawing [^>]*/>~', '', $xml);
        $zip->addFromString($ruta, $xml);
    }

    // Lo mismo que las fórmulas de las columnas X e Y según el tipo de medición. $limite: en Seguimiento, la meta
    // contra la que se cuentan los semestres de un indicador de tipo «Límite». Devuelve [valor, texto, valor redondeado].
    private static function consolidado($tipo, $esPorc, $base, $s1, $s2, $limite = null) {
        $numeros = function (array $v) { return array_values(array_filter($v, function ($n) { return is_int($n) || is_float($n); })); };
        $semestres = $numeros([$s1, $s2]);
        $promedio = $semestres ? array_sum($semestres) / count($semestres) : '';
        switch (self::normalizar($tipo)) {
            case 'acumulado': $x = array_sum($numeros([$base, $s1, $s2])); break;
            case 'nuevo gestionado durante la vigencia': $x = array_sum($semestres); break;
            case 'promedio': $x = $promedio; break;
            case 'ultimo valor reportado': // la celda que está tantas columnas después de la base como semestres llenos haya
                $x = [$base, $s1, $s2][($s1 !== '' ? 1 : 0) + ($s2 !== '' ? 1 : 0)];
                if ($x === '') $x = 0;
                break;
            case 'limite':
                if ($limite === null) $x = $promedio;
                else $x = $semestres ? count(array_filter($semestres, function ($n) use ($limite) { return $n < $limite; })) / count($semestres) : '';
                break;
            default: $x = '';
        }
        if (!is_int($x) && !is_float($x)) return ['', '', 0];
        if ($esPorc) return [$x, ($x < 0 ? '-' : '') . str_pad(number_format(abs($x) * 100, 2, ',', ''), 5, '0', STR_PAD_LEFT) . '%', round($x, 4)];
        $entero = round($x);
        return [$x, $x == 0 ? 0 : ($entero == 0 ? '' : number_format($entero, 0, ',', '.')), $entero];
    }

    // Guarda en una celda con fórmula el resultado que mostrará (la fórmula se conserva)
    private static function conResultado($celda, $v) {
        if ($v === null || $v === '' || strpos($celda, '<f') === false || substr($celda, -4) !== '</c>') return $celda;
        if (is_int($v) || is_float($v)) return substr($celda, 0, -4) . '<v>' . json_encode(round($v, 10)) . '</v></c>';
        $texto = htmlspecialchars(mb_substr(str_replace("\r\n", "\n", (string)$v), 0, 32000, 'UTF-8'), ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
        $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);
        return '<c t="str" ' . preg_replace('~\st="[^"]*"(?=[^<]*>)~', '', substr($celda, 3, -4), 1) . '<v>' . $texto . '</v></c>';
    }

    // Objetivo de cada línea estratégica según la lista que consulta la fórmula de la columna D (Lists!A2:B6)
    private static function objetivosPlantilla(ZipArchive $zip) {
        preg_match_all('~<si>(.*?)</si>~s', (string)$zip->getFromName('xl/sharedStrings.xml'), $m);
        $textos = [];
        foreach ($m[1] as $si) {
            preg_match_all('~<t(?:\s[^>]*)?>([^<]*)</t>~', $si, $t);
            $textos[] = html_entity_decode(implode('', $t[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
        }
        $lista = (string)$zip->getFromName('xl/worksheets/sheet7.xml');
        $celda = function ($ref) use ($lista, $textos) {
            return preg_match('~<c r="' . $ref . '"[^>]*?t="s"[^>]*?><v>(\d+)</v>~', $lista, $v) ? ($textos[(int)$v[1]] ?? '') : '';
        };
        $res = [];
        for ($i = 2; $i <= 6; $i++) if ($celda("A$i") !== '') $res[self::llave($celda("A$i"))] = $celda("B$i");
        return $res;
    }

    // Mismo estilo de la celda (bordes, fuente, alineación) con formato de porcentaje o general
    private static function estiloNumero(&$estilos, $base, $porcentaje) {
        if (!preg_match('~<cellXfs count="(\d+)"[^>]*>(.*?)</cellXfs>~s', $estilos, $m)) return $base;
        preg_match_all('~<xf\b[^>]*?(?:/>|>.*?</xf>)~s', $m[2], $xfs);
        if (!isset($xfs[0][$base])) return $base;
        $xf = $xfs[0][$base];
        $formato = preg_match('~numFmtId="(\d+)"~', $xf, $f) ? (int)$f[1] : 0;
        $esPorcentaje = $formato === 9 || $formato === 10
            || preg_match('~<numFmt numFmtId="' . $formato . '" formatCode="[^"]*%~', $estilos);
        if ((bool)$porcentaje === (bool)$esPorcentaje) return $base;
        $nuevo = preg_replace('~numFmtId="\d+"~', 'numFmtId="' . ($porcentaje ? 10 : 0) . '"', $xf, 1);
        if (strpos($nuevo, 'applyNumberFormat=') === false) $nuevo = preg_replace('~^<xf ~', '<xf applyNumberFormat="1" ', $nuevo);
        $ya = array_search($nuevo, $xfs[0], true);
        if ($ya !== false) return $ya;
        $total = count($xfs[0]);
        $estilos = str_replace($m[0], '<cellXfs count="' . ($total + 1) . '">' . $m[2] . $nuevo . '</cellXfs>', $estilos);
        return $total;
    }

    private static function celdas($interior) {
        preg_match_all('~<c r="([A-Z]+)\d+"[^>]*?(?:/>|>.*?</c>)~s', $interior, $m, PREG_SET_ORDER);
        $res = [];
        foreach ($m as $c) $res[self::indice($c[1])] = $c[0];
        return $res;
    }

    private static function celda($ref, $estilo, $v) {
        if ($v === null || $v === '') return '<c r="' . $ref . '"' . $estilo . '/>';
        if (is_int($v) || is_float($v)) return '<c r="' . $ref . '"' . $estilo . '><v>' . json_encode(round($v, 10)) . '</v></c>';
        $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', str_replace("\r\n", "\n", (string)$v));
        $texto = htmlspecialchars(mb_substr((string)$texto, 0, 32000, 'UTF-8'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        return '<c r="' . $ref . '"' . $estilo . ' t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
    }

    // «Formulado» de la hoja de evaluación: suma del peso de cada proyecto de la línea, motor o proyecto de la columna B.
    // La plantilla lo sacaba de una tabla dinámica auxiliar de tamaño fijo en la que un plan más grande no cabe.
    private static function formulado(ZipArchive $zip) {
        $col = function ($c) { return "FORMULACIÓN!\$$c\$10:\$$c\$1010"; };
        $xml = $zip->getFromName('xl/worksheets/sheet5.xml');
        $xml = preg_replace_callback('~<c r="D(\d+)"([^>]*?)(?<!/)>.*?</c>~s', function ($m) use ($col) {
            $f = (int)$m[1];
            if ($f < 8 || $f > 88) return $m[0];
            $formula = 'IF(B' . $f . '="","",SUMPRODUCT(--(((' . $col('C') . '=B' . $f . ')+(' . $col('F') . '=B' . $f . ')+(' . $col('H') . '=B' . $f . '))>0),'
                . '1/COUNTIFS(' . $col('C') . ',' . $col('C') . '&"",' . $col('H') . ',' . $col('H') . '&""),' . $col('I') . '))';
            return '<c r="D' . $f . '"' . preg_replace('~\s+t="[^"]*"~', '', $m[2]) . '><f>' . htmlspecialchars($formula, ENT_NOQUOTES | ENT_XML1, 'UTF-8') . '</f></c>';
        }, $xml);
        $zip->addFromString('xl/worksheets/sheet5.xml', $xml);
    }

    // Excel debe recalcular las fórmulas y actualizar las tablas dinámicas al abrir
    private static function prepararRecalculo(ZipArchive $zip, $ultimaFila) {
        $wb = $zip->getFromName('xl/workbook.xml');
        $wb = preg_replace('~<calcPr ~', '<calcPr fullCalcOnLoad="1" ', $wb, 1);
        $wb = preg_replace('~(<definedName name="TablaBase"[^>]*>SEGUIMIENTO!\$AI\$9:\$AV\$)\d+~', '${1}' . $ultimaFila, $wb);
        $zip->addFromString('xl/workbook.xml', $wb);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = $zip->getNameIndex($i);
            // Los filtros guardados en la plantilla ocultarían las estrategias, líneas o responsables nuevos
            if (preg_match('~^xl/pivotTables/pivotTable\d+\.xml$~', (string)$nombre)) {
                $zip->addFromString($nombre, preg_replace('~<item h="1" ~', '<item ', $zip->getFromName($nombre)));
                continue;
            }
            if (!preg_match('~^xl/pivotCache/pivotCacheDefinition\d+\.xml$~', (string)$nombre)) continue;
            $xml = $zip->getFromName($nombre);
            // La plantilla las enlaza al archivo original en SharePoint: la fuente debe ser este mismo libro
            $xml = preg_replace('~(<worksheetSource [^>]*?) r:id="[^"]*"~', '$1', $xml);
            $rels = 'xl/pivotCache/_rels/' . basename($nombre) . '.rels';
            $r = $zip->getFromName($rels);
            if ($r !== false) $zip->addFromString($rels, preg_replace('~<Relationship [^>]*TargetMode="External"[^>]*/>~', '', $r));
            // Solo se actualizan al abrir las que salen de Seguimiento (las auxiliares de «Lists» ya no se usan)
            if (strpos($xml, 'name="TablaBase"') !== false && strpos($xml, 'refreshOnLoad=') === false) $xml = preg_replace('~<pivotCacheDefinition ~', '<pivotCacheDefinition refreshOnLoad="1" ', $xml, 1);
            $zip->addFromString($nombre, $xml);
        }

        // La cadena de cálculo y los comentarios se quitan junto con sus referencias
        $quitar = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = (string)$zip->getNameIndex($i);
            if (preg_match('~^xl/(calcChain\.xml|comments\d+\.xml|threadedComments/)~', $nombre)) $quitar[] = $nombre;
        }
        foreach ($quitar as $nombre) $zip->deleteName($nombre);

        $rels = ['xl/_rels/workbook.xml.rels'];
        foreach ([2, 3, 4] as $h) $rels[] = 'xl/worksheets/_rels/sheet' . $h . '.xml.rels';
        foreach ($rels as $ruta) {
            $xml = $zip->getFromName($ruta);
            if ($xml === false) continue;
            $xml = preg_replace_callback('~<Relationship [^>]*Target="[^"]*(calcChain\.xml|comments\d+\.xml|threadedComment[^"]*|vmlDrawing\d+\.vml)"[^>]*/>~', function ($m) use ($zip, $ruta) {
                // Los vmlDrawing de encabezado (logos) se conservan: solo se quita el de los comentarios
                if (strpos($m[1], 'vmlDrawing') === 0) {
                    preg_match('~Id="([^"]+)"~', $m[0], $id);
                    $hoja = $zip->getFromName(str_replace(['_rels/', '.rels'], '', $ruta));
                    if ($hoja !== false && strpos($hoja, 'r:id="' . $id[1] . '"') !== false) return $m[0];
                }
                return '';
            }, $xml);
            $zip->addFromString($ruta, $xml);
        }
        $tipos = $zip->getFromName('[Content_Types].xml');
        $tipos = preg_replace('~<Override PartName="/xl/(calcChain\.xml|comments\d+\.xml|threadedComments/[^"]*)"[^>]*/>~', '', $tipos);
        $zip->addFromString('[Content_Types].xml', $tipos);
    }

    // Distribución de una actividad ordenada según el bloque de cada facultad en la plantilla
    private static function porBloque(array $distribucion, array $nombres) {
        $res = [];
        foreach ($distribucion as $d) {
            $nombre = self::normalizar($nombres[(int)$d['facultad_id']] ?? '');
            foreach (self::$facultades as $b => $clave) {
                if (strpos($nombre, $clave) !== false) { $res[$b] = $d; break; }
            }
        }
        return $res;
    }

    // Número (con coma o punto) o el texto tal cual. Los porcentajes se guardan como 9 y el formato los espera como 0,09
    private static function cantidad($v, $esPorcentaje) {
        $t = trim((string)$v);
        if ($t === '') return '';
        $n = str_replace([' ', '%'], '', $t);
        if (strpos($n, ',') !== false && strpos($n, '.') !== false) $n = str_replace('.', '', $n);
        $n = str_replace(',', '.', $n);
        if (!is_numeric($n)) return $t;
        return $esPorcentaje ? (float)$n / 100 : (float)$n;
    }

    private static function ponderacion($v, $escala) {
        $n = self::cantidad($v, false);
        return is_float($n) ? $n / $escala : $n;
    }

    // Textos de la plantilla indexados sin espacios ni tildes: [llave => texto exacto]
    private static function textosPlantilla(ZipArchive $zip) {
        $res = [];
        preg_match_all('~<si>(.*?)</si>~s', (string)$zip->getFromName('xl/sharedStrings.xml'), $m);
        foreach ($m[1] as $si) {
            preg_match_all('~<t(?:\s[^>]*)?>([^<]*)</t>~', $si, $t);
            $texto = html_entity_decode(implode('', $t[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
            if (preg_match('~^\s*(L\d|M\d|P\d|\d+\s*\.)~u', $texto)) $res += [self::llave($texto) => $texto];
        }
        return $res;
    }

    private static function llave($t) {
        return preg_replace('/\s+/u', '', self::normalizar($t));
    }

    private static function semestres($s1, $s2) {
        $s1 = trim((string)$s1);
        $s2 = trim((string)$s2);
        if ($s1 !== '' && $s2 !== '') return "Semestre 1:\n" . $s1 . "\nSemestre 2:\n" . $s2;
        return $s1 !== '' ? $s1 : $s2;
    }

    private static function conCodigo($codigo, $nombre) {
        $nombre = trim((string)$nombre);
        $codigo = trim((string)$codigo);
        if ($nombre === '' || $codigo === '' || stripos($nombre, $codigo) === 0) return $nombre;
        return $codigo . ' - ' . $nombre;
    }

    private static function normalizar($s) {
        $s = mb_strtolower(trim(preg_replace('/[\s\x{A0}\x{AD}]+/u', ' ', (string)$s)), 'UTF-8');
        return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    private static function indice($letras) {
        $n = 0;
        foreach (str_split($letras) as $l) $n = $n * 26 + ord($l) - 64;
        return $n;
    }

    private static function letra($n) {
        $s = '';
        for (; $n > 0; $n = intdiv($n - 1, 26)) $s = chr(65 + ($n - 1) % 26) . $s;
        return $s;
    }
}
