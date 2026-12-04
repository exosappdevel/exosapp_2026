<?php
use Dompdf\Dompdf; 

trait ExosApp_Cirugias
{
    public function listMethods_Cirugias(){
        return [
            'next_codigo_cirugia' => [
                'descripcion' => 'Obtiene el siguiente código de cirugía para un almacén específico.',
                'parameters' => ['id_almacen']
            ],
            'guardar_cirugia' => [
                'descripcion' => 'Guarda o actualiza la información de una cirugía.',
                'parameters' => ['id_usuario', 'id_almacen', 'tipo', 'nuevo_cirugia_id', 'nuevo_cirugia_fecha', 
                                 'nuevo_cirugia_hora', 'nuevo_cirugia_estado', 'nuevo_cirugia_ciudad', 
                                 'nuevo_cirugia_vendedor', 'nuevo_cirugia_tecnico', 'nuevo_cirugia_tecnico_2',
                                 'nuevo_cirugia_subdistribuidor', 'nuevo_cirugia_subdistribuidor_txt',
                                 'nuevo_cirugia_hospital', 'nuevo_cirugia_medico', 
                                 'minialmacen_string', 'equipopoder_string', 
                                 'adicionales_string', 'consumibles_string',
                                 'nuevo_cirugia_notas','nuevo_cirugia_paciente','nuevo_cirugia_paciente_p',
                                 'nuevo_cirugia_paciente_m','nuevo_cirugia_esteril','nuevo_cirugia_orden_pago',
                                 'nuevo_cirugia_file_name']
            ],
            'buscar_cirugia' => [
                'descripcion' => 'Busca cirugías según los criterios proporcionados.',
                'parameters' => ['id_usuario','estatus','filtrar_fecha','fecha_inicial','fecha_final',
                                 'vendedor','tecnico','subdistribuidor','codigo_cirugia','limite','orderby']
            ],
            'get_cirugia_report' => [
                'descripcion' => 'Obtiene el reporte de una cirugía específica. Con sin_material=1 omite el material surtido (usar cirugia_detalle_material_surtido).',
                'parameters' => ['id_cirugia', 'sin_material (opcional)']
            ],
            'cirugia_detalle_material_surtido' => [
                'descripcion' => 'Obtiene el detalle de material surtido de una cirugía específica.',
                'parameters' => ['id_cirugia']
            ],
            'cirugia_surtir_buscar' => [
                'descripcion' => 'Localiza la cirugía a surtir por el QR "CX<id_cirugia>" (o por su código completo) y registra el inicio del surtido. No permite cirugías finalizadas.',
                'parameters' => ['id_usuario', 'codigo']
            ],
            'cirugia_surtir_detalle' => [
                'descripcion' => 'Obtiene lo ya surtido a la cirugía: activos, producto suelto y fotos.',
                'parameters' => ['id_cirugia']
            ],
            'cirugia_surtir_buscar_activo' => [
                'descripcion' => 'Busca un activo (set) por su código QR/barras; devuelve id_set, referencia y la alerta de caducidad de su contenido.',
                'parameters' => ['codigo']
            ],
            'cirugia_surtir_agregar_activo' => [
                'descripcion' => 'Surte un activo a la cirugía. Si el activo trae producto caduco/próximo a caducar (alerta_caducidad=1) exige el PIN del usuario.',
                'parameters' => ['id_usuario', 'id_cirugia', 'id_set', 'alerta_caducidad', 'pin']
            ],
            'cirugia_surtir_eliminar_activo' => [
                'descripcion' => 'Quita un activo surtido a la cirugía y lo regresa a estatus Listo para Entregar.',
                'parameters' => ['id_cirugia_mini']
            ],
            'cirugia_surtir_buscar_producto' => [
                'descripcion' => 'Busca producto suelto en el inventario del almacén por su código 2 (código de barras).',
                'parameters' => ['id_almacen', 'codigo2']
            ],
            'cirugia_surtir_agregar_producto' => [
                'descripcion' => 'Surte producto suelto a la cirugía y lo descuenta del inventario. Con id_inventario (escaneo) o con referencia + lote (captura).',
                'parameters' => ['id_usuario', 'id_almacen', 'id_cirugia', 'id_inventario', 'lote', 'referencia', 'cantidad (opcional, default 1)']
            ],
            'cirugia_surtir_eliminar_producto' => [
                'descripcion' => 'Quita producto suelto de la cirugía y regresa la cantidad al inventario.',
                'parameters' => ['id_usuario', 'id_cirugia_producto']
            ],
            'cirugia_surtir_agregar_foto' => [
                'descripcion' => 'Registra una foto (ya subida con upload_file) en la cirugía.',
                'parameters' => ['id_usuario', 'id_cirugia', 'url']
            ],
            'cirugia_surtir_eliminar_foto' => [
                'descripcion' => 'Elimina el registro de una foto de la cirugía (no borra el archivo).',
                'parameters' => ['id_cirugia_foto']
            ],
            'cirugia_surtir_finalizar' => [
                'descripcion' => 'Guarda cambios y marca la cirugía como SURTIDA (estatus 2), cerrando el tiempo de surtido.',
                'parameters' => ['id_cirugia']
            ],
            'imprimir_pdf_entregar' =>[
                'descripcion' => 'Obtiene la ruta del PDF de material surtido de una cirugía específica.',
                'parameters' => ['id_cirugia','show_fotos','url_base (optional)']
            ]
        ];
    }
    public function next_codigo_cirugia(){
        $id_almacen = Requesting("id_almacen");
        if (!$id_almacen) {
            return $this->DatosIncorrectos();
        }

         return[
            'result' => "ok",
            'result_text' => 'Metodo ejecutado exitosamente en EXOSAPP.PHP',
            'codigo' =>$this->get_next_codigo_cirugia($id_almacen) ];
    }

    public function get_next_codigo_cirugia($id_almacen){        
        $query = "select concat('" . date("y") . "','CX', case when count(*)=0 then 1 else max(cast(mid(mid(c.codigo,1, instr(c.codigo, a.codigo)-1),5) as unsigned))+1 end,a.codigo) as codigo_num "
            . " from cirugia c left join almacen a on c.id_almacen=a.id_almacen where c.year=" . date("Y")
            . " and c.id_almacen=" . $id_almacen;
        $codigo_de_cirugia = GetValueSQL($query, "codigo_num");
        return $codigo_de_cirugia;
    }

    public function guardar_cirugia()
    {
        global $subdistribuidor_no_registrado;
        $id_usuario = Requesting("id_usuario");
        $id_almacen = Requesting("id_almacen");
        $tipo = Requesting("tipo");
        $nuevo_cirugia_id = Requesting("nuevo_cirugia_id");
        $nuevo_cirugia_fecha = Requesting("nuevo_cirugia_fecha");
        $nuevo_cirugia_hora = Requesting("nuevo_cirugia_hora");
        $nuevo_cirugia_estado = Requesting("nuevo_cirugia_estado");
        $nuevo_cirugia_ciudad = Requesting("nuevo_cirugia_ciudad");
        $nuevo_cirugia_vendedor = Requesting("nuevo_cirugia_vendedor");
        $nuevo_cirugia_tecnico = Requesting("nuevo_cirugia_tecnico");
        $nuevo_cirugia_tecnico_2 = Requesting("nuevo_cirugia_tecnico_2");
        $nuevo_cirugia_tecnico_2 = ($nuevo_cirugia_tecnico_2 == "0") ? $nuevo_cirugia_tecnico : $nuevo_cirugia_tecnico_2;
        $nuevo_cirugia_subdistribuidor = Requesting("nuevo_cirugia_subdistribuidor");
        $nuevo_cirugia_subdistribuidor_txt = Requesting("nuevo_cirugia_subdistribuidor_txt");
        $nuevo_cirugia_hospital = Requesting("nuevo_cirugia_hospital");
        $nuevo_cirugia_medico = Requesting("nuevo_cirugia_medico");
        $minialmacen_string = Requesting("minialmacen_string");
        $equipopoder_string = Requesting("equipopoder_string");
        $adicionales_string = Requesting("adicionales_string");
        $consumibles_string = Requesting("consumibles_string");
        $nuevo_cirugia_notas = Requesting("nuevo_cirugia_notas");
        $nuevo_cirugia_paciente = Requesting("nuevo_cirugia_paciente");
        $nuevo_cirugia_paciente_p = Requesting("nuevo_cirugia_paciente_p");
        $nuevo_cirugia_paciente_m = Requesting("nuevo_cirugia_paciente_m");
        $nuevo_cirugia_esteril = Requesting("nuevo_cirugia_esteril");
        $nuevo_cirugia_orden_pago = Requesting("nuevo_cirugia_orden_pago");
        $nuevo_cirugia_file_name = Requesting("nuevo_cirugia_file_name");
        
        $notas = $nuevo_cirugia_notas;                
        $fecha = $this->SQLDate($nuevo_cirugia_fecha) . " " . $nuevo_cirugia_hora;        
        
        $query ="SELECT case when id_subdistribuidor=6 then concat(subdistribuidor,upper('-" . $nuevo_cirugia_subdistribuidor_txt . "')) else subdistribuidor end as subdistribuidor_name "
                . " FROM subdistribuidor where id_subdistribuidor=".$nuevo_cirugia_subdistribuidor;
        $subdistribuidor = GetValueSQL($query,"subdistribuidor_name");

        if($subdistribuidor == $subdistribuidor_no_registrado){
					$subdistribuidor = $subdistribuidor." - ".$nuevo_cirugia_subdistribuidor_txt;
				}

	    $prepago = GetValueSQL("SELECT prepago FROM hospital WHERE id_hospital = ".$nuevo_cirugia_hospital,"prepago");  

        if ($nuevo_cirugia_id == "0") {
            
            // -- Verifica si existe la cirugia
            $query_bc = "SELECT COUNT(id_cirugia) AS existe, max(codigo) as codigo FROM cirugia WHERE
							id_almacen = ".$id_almacen." AND 
							id_vendedor = ".$nuevo_cirugia_vendedor." AND 
							id_medico = ".$nuevo_cirugia_medico." AND 
							id_hospital = ".$nuevo_cirugia_hospital." AND 
							fecha_cirugia = '".$fecha."'";
			$existe = GetValueSQL($query_bc, "existe");
			if($existe >= 1){ 
                $codigo_de_cirugia = GetValueSQL($query_bc, "codigo");
                return[
                    'metodo' => "EXOSAPP.PHP",                    
                    'result' => "error",
                    'result_text' => "Ya existe esta cirugia con el codigo " . $codigo_de_cirugia
                ];        
			}

            // --- La cirugua no existe, agregala

            $thisyear = date("Y");

            $query = "select concat('" . $thisyear . "','CX', case when count(*)=0 then 1 else max(cast(mid(mid(c.codigo,1, instr(c.codigo, a.codigo)-1),5) as unsigned))+1 end,a.codigo) as codigo_num "
                . " from cirugia c left join almacen a on c.id_almacen=a.id_almacen where c.year=" . $thisyear
                . " and c.id_almacen=" . $id_almacen;
            $codigo_de_cirugia =  $this->get_next_codigo_cirugia($id_almacen);
            
            $query = "INSERT INTO cirugia (codigo, id_solicitud, id_vendedor, id_almacen, id_tecnico,id_tecnico2, 
					id_medico, id_hospital, id_estado, municipio, fecha_programacion, fecha_cirugia, id_subdistribuidor, 
					subdistribuidor, minialmacen, equipo_poder, adicionales, consumibles, notas, estatus, 
					paciente, paciente_p, paciente_m, paciente_edad, esteril, diagnostico, year, codigo_qr, kardex, id_usuario_kardex)
					VALUES ( '" . $codigo_de_cirugia . "', 0, " . $nuevo_cirugia_vendedor . ", " . $id_almacen . ", " . $nuevo_cirugia_tecnico . ", " . $nuevo_cirugia_tecnico_2 . ",  
					" . $nuevo_cirugia_medico . ",  " . $nuevo_cirugia_hospital . ", " . $nuevo_cirugia_estado . ", '" . $nuevo_cirugia_ciudad . "', NOW(), '" . $fecha . "', " . $nuevo_cirugia_subdistribuidor . ", 
					'" . $subdistribuidor . "', '" . $minialmacen_string . "', '" . $equipopoder_string . "', '" . $adicionales_string . "','" . $consumibles_string . "','" . $notas . "', 5, 
					'" . $nuevo_cirugia_paciente . "' ,'" . $nuevo_cirugia_paciente_p . "' ,'" . $nuevo_cirugia_paciente_m . "' , 0, " . $nuevo_cirugia_esteril . ", '', " . $thisyear . ", '', NOW(),  " . $id_usuario . ")";
            $nuevo_cirugia_id = ExecuteSQL_ReturnID($query);
            
            if($prepago == "1"){
					$query_pp = "INSERT INTO cirugia_prepago (id_cirugia, orden_pago, url_archivo) VALUES (".$nuevo_cirugia_id.", '".$nuevo_cirugia_orden_pago."','".$nuevo_cirugia_file_name."' )";
					ExecuteSQL($query_pp); 	 
				}

        } else {
            $query = "UPDATE cirugia SET 
						id_vendedor = " . $nuevo_cirugia_vendedor . ", 
						id_tecnico = " . $nuevo_cirugia_tecnico . ", 
						id_tecnico2 = " . $nuevo_cirugia_tecnico_2 . ", 
						id_medico = " . $nuevo_cirugia_medico . ", 
						id_hospital = " . $nuevo_cirugia_hospital . ", 
						id_estado = " . $nuevo_cirugia_estado . ", 
						municipio = '" . $nuevo_cirugia_ciudad . "', 
						fecha_cirugia = '" . $fecha . "', 
						minialmacen = '" . $minialmacen_string . "',  
						equipo_poder = '" . $equipopoder_string . "', 
						adicionales = '" . $adicionales_string . "',  
						consumibles = '" . $consumibles_string . "', 
						notas = '" . $notas . "',  
						paciente = '" . $nuevo_cirugia_paciente . "',
						paciente_p = '" . $nuevo_cirugia_paciente_p . "',
						paciente_m = '" . $nuevo_cirugia_paciente_m . "',
						esteril = '" . $nuevo_cirugia_esteril . "',
						kardex = NOW(), id_usuario_kardex = " . $id_usuario . " 
					WHERE id_cirugia = " . $nuevo_cirugia_id;
            ExecuteSQL($query);

            if($prepago == "1"){ 
			
				$query_x = "SELECT COUNT(id_prepago) AS existe, orden_pago, url_archivo FROM cirugia_prepago WHERE id_cirugia = ".$nuevo_cirugia_id; 
				$existe = GetValueSQL($query_x,"existe");  
				if($existe > 0){
					$query_pp = "UPDATE cirugia_prepago SET 
						orden_pago = '".$nuevo_cirugia_orden_pago."' , 
						url_archivo = '".$nuevo_cirugia_file_name."' 
						WHERE id_cirugia = ".$nuevo_cirugia_id; 
				}else{
					$query_pp = "INSERT INTO cirugia_prepago (id_cirugia, orden_pago, url_archivo) VALUES (".$nuevo_cirugia_id.", '".$nuevo_cirugia_orden_pago."','".$nuevo_cirugia_file_name."' )";
					ExecuteSQL($query_pp); 	 
				}				
			}
        }

        $query_alerta = "INSERT INTO alerta (fecha, titulo, texto, url, estatus) 
                            VALUES (NOW(), 'Nueva cirugia solicitada ".$nuevo_cirugia_id."', 'Se ha solicitado una nueva cirugia con ID: ".$nuevo_cirugia_id." ', 
                            'editar_cirugia.php?id_cirugia=".$nuevo_cirugia_id."', 1)";
        ExecuteSQL($query_alerta); 
                    
        return[
            'result' => "ok",
            'result_text' => 'Metodo ejecutado exitosamente en EXOSAPP.PHP',
            'metodo' => "EXOSAPP.PHP",
            'nuevo_cirugia_hospital' => $nuevo_cirugia_hospital,
            'nuevo_cirugia_id' => $nuevo_cirugia_id,
            'nuevo_cirugia_codigo' => $codigo_de_cirugia,            
            'get_cirugia_report' => $this->get_cirugia_report_data($nuevo_cirugia_id)
        ];
    }

    public function getExtrasList($list, $cat_table, $cat_id, $cat_name, $line_sep="\n") {
        if (empty($list)) return "";

        $values = explode(',', $list);
        $items = []; // Usamos un array para manejar mejor los resultados

        foreach ($values as $id) {
            // Validamos que el par tenga el formato correcto para evitar errores            
            $sQuery = "SELECT upper(c.$cat_name) as item 
                    FROM $cat_table c                        
                    WHERE c.$cat_id = $id";

            $val = getValueSQL($sQuery, "item");
            
            if ($val) {
                $items[] = $val;
            }
        
        }       
        return trim(implode($line_sep, $items));
    }

    public function getMaterialList($list, $cat_table, $cat_id, $cat_name, $sub_table, $sub_id, $sub_name, $sep = " : ",$line_sep="\n") {
        if (empty($list)) return "";

        $pares = explode(',', $list);
        $items = []; // Usamos un array para manejar mejor los resultados

        foreach ($pares as $par) {
            // Validamos que el par tenga el formato correcto para evitar errores
            if (strpos($par, '/') !== false) {
                [$cat_value, $sub_value] = explode('/', $par);

                // 1. Usamos comillas simples para el separador en SQL: '$sep'
                // 2. Corregimos los alias: 'c' para categoría, 's' para subcategoría
                $sQuery = "SELECT concat(upper(c.$cat_name), '$sep', upper(s.$sub_name)) as item 
                        FROM $sub_table s
                        INNER JOIN $cat_table c  ON s.$cat_id = c.$cat_id
                        WHERE c.$cat_id = $cat_value 
                        AND s.$sub_id = $sub_value";

                $val = getValueSQL($sQuery, "item");
                
                if ($val) {
                    $items[] = $val;
                }
            }
        }

        // Unimos los resultados con un salto de línea (PHP_EOL) o una coma
        return trim(implode($line_sep, $items));
    }
    
    public function Get_Estatus_Text($estatus) {
        $estatus_text = "";
        switch($estatus){
            case 0: $estatus_text = "CANCELADA"; break;
            case 1: $estatus_text = "PROGRAMADA"; break;
            case 2: $estatus_text = "SURTIDA"; break;
            case 3: $estatus_text = "FINALIZADA"; break;
            case 4: $estatus_text = "MATERIAL ENTREGADO"; break;
            case 5: $estatus_text = "SOLICITADA"; break;
        }
        return $estatus_text;
    }
    public function get_cirugia_fotos($id_cirugia){
        $query = "select id_cirugia_foto, url_archivo from cirugia_foto where id_cirugia=" . $id_cirugia . " order by id_cirugia_foto";
        $qresult = DatasetSQL($query);
        $fotos =[];
        while ($row = mysqli_fetch_array($qresult)) {
            $fotos['item_' . $row['id_cirugia_foto']] = [
                "foto" => $row["url_archivo"]
            ];
        }

        return $fotos;
    }
    // $con_material = false omite el material surtido (la parte más pesada: puede tener miles de partidas);
    // se obtiene aparte con cirugia_detalle_material_surtido.
    public function get_cirugia_report_data($id_cirugia, $con_material = true){
        $query = "SELECT c.id_cirugia, c.codigo, c.fecha_cirugia, c.estatus,c.fecha_programacion, 
                        case when c.esteril=0 then 'NO' else 'SI' end as esteril, c.notas,
                        c.minialmacen, c.equipo_poder, c.adicionales, c.consumibles,
                        upper(v.nombre) as vendedor, 
                        upper(t1.nombre) as tecnico, 
                        upper(t2.nombre) as tecnico2, 
                        c.id_subdistribuidor ,                
                        upper(c.subdistribuidor) as subdistribuidor ,                
                        upper(trim(concat(m.nombre, ' ', m.paterno,' ',m.materno))) as medico,
                        upper(h.nombre) as hospital ,
                        upper(e.nombre) as estado,
                        upper(c.municipio) as municipio
                FROM `cirugia` c 
                    LEFT join vendedor v on c.id_vendedor = v.id_vendedor 
                    LEFT join tecnico t1 on c.id_tecnico = t1.id_tecnico 
                    LEFT join tecnico t2 on c.id_tecnico2 = t2.id_tecnico 
                    /*LEFT join subdistribuidor sub on c.id_subdistribuidor=sub.id_subdistribuidor */
                    LEFT join medico m on c.id_medico = m.id_medico
                    LEFT join hospital h on c.id_hospital = h.id_hospital
                    LEFT join estado e on c.id_estado = e.id_estado
                WHERE c.id_cirugia=$id_cirugia";

         
        $qresult = DatasetSQL($query);
        $data_count = 0;        
        $row = mysqli_fetch_array($qresult);
        $estatus = $row['estatus'];
        $estatus_text = $this->Get_Estatus_Text($estatus);
        
        $id_subdistribuidor = $row['id_subdistribuidor'];
        $subdistribuidor = $row['subdistribuidor'];
        if($id_subdistribuidor == 1) $subdistribuidor ="";            
        

        $data_count ++;
        
        $minialmacen = $this->getMaterialList($row['minialmacen'],"set_categoria","id_set_categoria","nombre","set_subcategoria","id_set_subcategoria","nombre",":");
        $ep =  $this->getExtrasList($row['equipo_poder'],"equipo_poder_categoria","id_ep_categoria","nombre");
        $adicionales = $this->getExtrasList($row['adicionales'],"instrumental_categoria","id_instru_categoria","nombre");
        $consumibles = $this->getExtrasList($row['consumibles'],"consumible_categoria","id_consu_categoria","nombre");        
        
        $tiempo_surtido = "";
        $tiempo_entrega_tecnico = "";

        $remision = "";
        $last_update ="";
        $last_updater ="";

        // Get Prepago
        $sSQL_pre = "select url_archivo from cirugia_prepago where id_cirugia=" .  $id_cirugia;
        $pre_result = DatasetSQL($sSQL_pre);
        $url_prepago = "";
        while ($row_pre = mysqli_fetch_array($pre_result)) {
            $url_prepago = $url_prepago . $row_pre["url_archivo"] .";";
        }
        
        $fotos = $this->get_cirugia_fotos($id_cirugia);
        $material_surtido = $con_material ? $this->cirugia_detalle_material_surtido_data($id_cirugia) : [];
        $data = [
            "id_cirugia" => $row['id_cirugia'],                    
            "codigo" => $row['codigo'],                    
            "fecha_cirugia" => $row['fecha_cirugia'],                    
            "estatus" => $row['estatus'],                    
            "estatus_text" => $estatus_text,
            "vendedor" => $row['vendedor'],                    
            "tecnico" => $row['tecnico'],                    
            "tecnico2" => $row['tecnico2'],
            "id_subdistribuidor" => $id_subdistribuidor,
            "subdistribuidor" => $subdistribuidor,
            "tiempo_surtido"  => $tiempo_surtido,
            "tiempo_entrega_tecnico"  => $tiempo_entrega_tecnico,
            "fecha_programacion"  => $row['fecha_programacion'],                    
            "medico"  => $row['medico'],
            "hospital"  => $row['hospital'],
            "estado"  => $row['estado'],
            "municipio"  => $row['municipio'],
            "minialmacen"  => $minialmacen,
            "ep"  => $ep,
            "adicionales"  => $adicionales,
            "consumibles"  => $consumibles,
            "esteril"  => $row['esteril'],
            "notas"  => $row['notas'],
            "remision"  => $remision,
            "last_update"  => $last_update,
            "last_updater"  => $last_updater,   
            "prepago_url" => $url_prepago,         
            'fotos' => $fotos,
            'fotos_count' => count($fotos),
            'material_surtido' => $material_surtido,
            'material_surtido_count' => count($material_surtido),
            'sql' => $this->is_debuging ? $query : ""
        ];
        return $data;
    }

    public function get_cirugia_report(){
        $id_cirugia=Requesting("id_cirugia"); 
        if (!$id_cirugia) {
            return $this->DatosIncorrectos();
        }  
        $data = $this->get_cirugia_report_data($id_cirugia, Requesting("sin_material") != "1");        
        return ( ['result' => 'ok',
                'result_text' => 'Metodo ejecutado exitosamente en EXOSAPP.PHP',
                'data_count' => count($data),
                'data'=> $data,
                'sql' => $this->is_debuging ? "" : ""                
                ] );
    }

    public function buscar_cirugia(){        
        $id_usuario  = Requesting("id_usuario"); 
        $estatus  = Requesting("estatus");
        $filtrar_fecha = Requesting("filtrar_fecha");
        $fecha_inicial  = $this->SQLDate(Requesting('fecha_inicial'));
        $fecha_final  = $this->SQLDate(Requesting('fecha_final'));
        $vendedor  = Requesting('vendedor');
        $tecnico  = Requesting('tecnico');        
        $subdistribuidor  = Requesting('subdistribuidor');
        $codigo_cirugia   = Requesting('codigo_cirugia');
        $limite  = Requesting('limite');
        $limite = (($limite == '' ) || ($limite=='0')?10:$limite);
        $orderby = Requesting('orderby');

        if ( ($orderby =='')  || ($orderby =='codigo_newest'))
            $orderby = "codigo desc";
        else if ( ($orderby =='codigo_oldest'))
            $orderby = "codigo desc";
        else if ( ($orderby =='fecha_newest'))
            $orderby = "fecha_cirugia desc";
        else
            $orderby = "fecha_cirugia";

        if (!$id_usuario) {
            return $this->DatosIncorrectos();
        }         

        $query = "SELECT c.id_cirugia, c.codigo, c.estatus, upper(v.nombre) as vendedor
                FROM `cirugia` c     
                    LEFT join vendedor v on c.id_vendedor = v.id_vendedor 
                WHERE 1=1" 
                . ( $filtrar_fecha=="1" ? 
                     " and fecha_cirugia >= '$fecha_inicial' and fecha_cirugia <= '$fecha_final'"
                    : "")                
                . ($vendedor ? " and c.id_vendedor=" . $vendedor : "")
                . ($tecnico ? " and (id_tecnico1=$tecnico or id_tecnico2=$tecnico)":"")
                . ($subdistribuidor ? " and id_subdistribuidor=" . $subdistribuidor : "")
                . ($codigo_cirugia ? " and c.codigo='" . $codigo_cirugia ."'" : "")                
                . ($estatus >=0 ? " and estatus=" .  $estatus : "")
                . " order by $orderby"
                ." LIMIT " . ($limite ? $limite : "10");        

        
        $qresult = DatasetSQL($query);
        
        $data = [];
        while ($row = mysqli_fetch_array($qresult)) {
            $id_cirugia = $row['id_cirugia'];            
            $data['item_' . $row['id_cirugia']] = 
                [                    
                    "id_cirugia" => $row['id_cirugia'],                    
                    "codigo" => $row['codigo'],                    
                    "estatus" => $row['estatus'],  
                    "estatus_text" => $this->Get_Estatus_Text($row['estatus']),                
                    "vendedor" => $row['vendedor']
                ];
        }            
        $data_count = count($data);


        return ( ['result' => 'ok',
                'result_text' => '',
                'data_count' => $data_count,
                'data'=> $data,
                'sql' => $this->is_debuging ? $query : ""                
                ] );
    }
    public function cirugia_detalle_material_surtido(){
        $id_cirugia=Requesting("id_cirugia"); 
        if (!$id_cirugia) {
            return $this->DatosIncorrectos();
        }  
        $data = $this->cirugia_detalle_material_surtido_data($id_cirugia);
        return ( ['result' => 'ok',
                'result_text' => 'Metodo ejecutado exitosamente en EXOSAPP.PHP',
                'data_count' => count($data),
                'data'=> $data,
                'sql' => $this->is_debuging ? "" : ""                
                ] );
    }
    public function cirugia_detalle_material_surtido_data($id_cirugia){
        $query1 = "SELECT COUNT(id_prepago) AS existe, orden_pago, url_archivo FROM cirugia_prepago WHERE id_cirugia = ".$id_cirugia;
        $existe = GetValueSQL($query1,"existe");  
        if($existe > 0){
            $orden_pago = GetValueSQL($query1,"orden_pago");  
            $url_archivo = GetValueSQL($query1,"url_archivo");  
        }else{
            $orden_pago = "";
            $url_archivo = "";
        }
        $data = [];
        $sections =[];
        $section_no=0;
        $row_no = 0;
        $numero = 0;
        
        
        /* busca minialmacen*/	
                        
        $query = "SELECT cirugia_minialmacen.id_cirugia_mini, cirugia_minialmacen.id_minialmacen, activo.id_activo, activo.nombre, activo_set.caja 
                    FROM cirugia_minialmacen 
                    INNER JOIN activo_set ON (activo_set.id_set = cirugia_minialmacen.id_minialmacen)
                    INNER JOIN activo ON (activo.id_activo = activo_set.id_activo) 
                    WHERE id_cirugia = ".$id_cirugia;
        $qresult = DatasetSQL($query);
        // Todas las partidas (inventario surtido) de los activos de la cirugía en una sola consulta,
        // agrupadas por activo surtido (id_cirugia_mini), en el orden en que se surtieron.
        $partidas = [];
        $qpart = DatasetSQL("SELECT cmi.id_cirugia_mini, cmi.cantidad, i.lote, i.codigo_2, i.fecha_cad, p.referencia, p.nombre
                    FROM cirugia_minialmacen cm
                    INNER JOIN cirugia_minialmacen_inv cmi ON (cmi.id_cirugia_mini = cm.id_cirugia_mini)
                    INNER JOIN inventario i ON (i.id_inventario = cmi.id_inventario)
                    LEFT JOIN producto p ON (p.id_producto = i.id_producto)
                    WHERE cm.id_cirugia = ".intval($id_cirugia)."
                    ORDER BY cm.id_cirugia_mini, cmi.id_cirugia_inv");
        while ($rp = mysqli_fetch_array($qpart)){
            $partidas[$rp['id_cirugia_mini']][] = $rp;
        }
        while ($row = mysqli_fetch_array($qresult)){		
            $numero++; if ($numero%2==0){ $color_row = "#FFF"; }else{ $color_row = "#EEE"; } 			
            
            // Partidas del activo ya cargadas en $partidas (una sola consulta; antes eran ~7 consultas
            // y 7 conexiones a la BD por partida, y un set grande llegaba a decenas de miles).
            $data =[];
            foreach (($partidas[$row["id_cirugia_mini"]] ?? []) as $row2){
                $data["item_" . (string)$row_no++ ] = [
                    'id_activo' =>  $row['id_activo'],
                    'activo_nombre' =>  strtoupper($row['nombre'].' CAJA '.$row['caja']),
                    'cantidad' => $row2["cantidad"],
                    'codigo_2' => $row2["codigo_2"],
                    'referencia' => strtoupper((string)$row2["referencia"]),
                    'lote' => $row2["lote"],
                    'fecha_cad' => $row2["fecha_cad"],
                    'nombre' => $row2["nombre"]
                ];
            }
            if (count($data)>0){
                $sections["item_" . (string)$section_no++] =[
                    'id' => $row['id_activo']."_".$row['caja'],
                    'nombre' =>  strtoupper($row['nombre'].' CAJA '.$row['caja']),
                    //'swl' => $query.";".$query2.";".$query3,
                    'data' => $data
                ];
            }
        } 
        /* busca equipo de poder*/
        
        $query = "SELECT cirugia_equipo.id_cirugia_equipo, equipo_poder.nombre FROM cirugia_equipo 
                    INNER JOIN equipo_poder ON (equipo_poder.id_equipo = cirugia_equipo.id_equipo)
                    WHERE id_cirugia = ".$id_cirugia;
        $qresult = DatasetSQL($query);
        $data=[];
        while ($row = mysqli_fetch_array($qresult)){		
            $numero++; if ($numero%2==0){ $color_row = "#FFF"; }else{ $color_row = "#EEE"; } 			
            //$xmlRow .= '<tr style="background-color:'.$color_row.'"><th scope="row">'.$numero.'</th><td><strong>'.$row['nombre'].'</strong></td></tr>';
            $data["item_" . (string)$row_no++ ] = [
                            'id_activo' =>  '0',
                            'activo_nombre' =>  'EQUIPO DE PODER',
                            'cantidad' => '',
                            'codigo_2' => '',
                            'referencia' => '',
                            'lote' => '',
                            'fecha_cad' => '',
                            'nombre' => '',
                        ];             
        } 
        
        if (count($data)>0){
            $sections["item_" . (string)$section_no++] =[
                'id' => 'equipo_poder',
                'nombre' =>  'EQUIPO DE PODER',
                'data' => $data
            ];
        }
                            
        
        /* producto suelto */
        $query_ms = "SELECT cirugia_producto.id_cirugia_producto, cirugia_producto.cantidad, producto.referencia, producto.nombre, inventario.lote, inventario.fecha_cad, inventario.codigo_2 	
                FROM cirugia_producto 	
                INNER JOIN inventario ON (inventario.id_inventario = cirugia_producto.id_inventario)	 
                INNER JOIN producto ON (producto.id_producto = inventario.id_producto)
                WHERE id_cirugia = ".$id_cirugia;				
        $qresult_ms = DatasetSQL($query_ms); 
        $data =[];

        while ($row_ms = mysqli_fetch_array($qresult_ms)){
            $data["item_" . (string)$row_no++ ] = [
                            'nombre' => strtoupper('Material Suelto'),
                            'cantidad' => $row_ms["cantidad"],
                            'codigo_2' => $row_ms["codigo_2"],
                            'referencia' => strtoupper($row_ms["referencia"]),
                            'lote' => $row_ms["lote"],
                            'fecha_cad' => $row_ms["fecha_cad"],
                            'nombre' => $row_ms["nombre"]
                        ];             
        }	
        if (count($data)>0){             
            $sections["item_" . (string)$section_no++] =[
                    'id' => 'material_suelto',
                    'nombre' =>  'MATERIAL SUELTO',
                    'data' => $data
                ];            
        }
        return $sections;
    }

    public function imprimir_pdf_entregar() {
	
        $id_cirugia = Requesting("id_cirugia"); 
        $url_base  = Requesting("url_base"); 
        $show_fotos  = Requesting("show_fotos")=="1"; 
        if (!$id_cirugia) {
            return $this->DatosIncorrectos();
        }  
        if (!$url_base)
            $url_base  ="https://exorta.exos.software/";
        
        $resultStatus 	= "ok"; 
        $resultText 	= "Correcto";	
        $times = [];
        $timer = 0;
        $times['init']=date("d/m/Y H:i:s");
        
        $query1 = "SELECT COUNT(id_prepago) AS existe, orden_pago, url_archivo FROM cirugia_prepago WHERE id_cirugia = ".$id_cirugia;
        $existe = GetValueSQL($query1,"existe");  
        if($existe > 0){
            $orden_pago = GetValueSQL($query1,"orden_pago");  
            $url_archivo = GetValueSQL($query1,"url_archivo");  
        }else{
            $orden_pago = "";
            $url_archivo = "";
        }
        
        $query = "SELECT cirugia.codigo,cirugia.fecha_cirugia,cirugia.fecha_programacion, cirugia.municipio, cirugia.subdistribuidor, 
                    cirugia.minialmacen, cirugia.equipo_poder, cirugia.adicionales, cirugia.consumibles, cirugia.notas, cirugia.id_almacen,
                    cirugia.paciente, cirugia.paciente_p, cirugia.paciente_m, 
                    vendedor.nombre AS vendedor, tecnico.nombre AS tecnico, medico.nombre AS medico, medico.paterno AS medicop, medico.materno AS medicom,
                    hospital.nombre AS hospital, estado.nombre AS estado
                    FROM cirugia 
                    INNER JOIN vendedor ON (vendedor.id_vendedor = cirugia.id_vendedor)
                    INNER JOIN tecnico ON (tecnico.id_tecnico = cirugia.id_tecnico)
                    INNER JOIN medico ON (medico.id_medico = cirugia.id_medico)
                    INNER JOIN hospital ON (hospital.id_hospital = cirugia.id_hospital)
                    INNER JOIN estado ON (estado.id_estado = cirugia.id_estado) 
                    WHERE id_cirugia = ".$id_cirugia;				
        $qresult_info = DatasetSQL($query);
        $row_info = mysqli_fetch_array($qresult_info);
        $times['info']=date("d/m/Y H:i:s");
        $times['info_sql']=$query;
        
        $clave_cirugia 	= $row_info["codigo"]; 
        $estado 		= $row_info["estado"]; 
        $vendedor 		= $row_info["vendedor"]; 
        $municipio 		= $row_info["municipio"]; 
        $tecnico 		= $row_info["tecnico"]; 
        $hospital 		= $row_info["hospital"]; 
        $medico 		= $row_info["medico"]." ".$row_info["medicop"]." ".$row_info["medicom"]; 
        $notas 			= $row_info["notas"]; 
        $paciente 		= $row_info["paciente"]." ".$row_info["paciente_p"]." ".$row_info["paciente_m"]; 
        $minialmacen 	= $row_info["minialmacen"]; 
        $equipo_poder 	= $row_info["equipo_poder"]; 
        $adicionales 	= $row_info["adicionales"]; 
        $consumibles 	= $row_info["consumibles"]; 
        $subdistribuidor 	= $row_info["subdistribuidor"]; 
        $fecha_programacion = $row_info["fecha_programacion"]; 
        
        $id_almacen_cx = $row_info["id_almacen"]; 
            
        
        $fechas_1 	= explode(" ",$fecha_programacion);
        $fecha_prog = $this->formato_fecha_lectura($fechas_1[0]);
        $hora_prog 	= $fechas_1[1];
            
        $fecha_cirugia 	= $row_info["fecha_cirugia"]; 
        $fechas_2 		= explode(" ",$fecha_cirugia);
        $fecha_cirug 	= $this->formato_fecha_lectura($fechas_2[0]);
        $hora_cirug 	= $fechas_2[1];
            
        $xmlRow = ""; 
        $numero = "0";  
        $cantidad_productos_cscp = "0";

        $array_cscp = array();
        
        /* 2025 - tabla con info Carta Porte */
        $tablaCartaPorte = "
            <table border=1 style='border:1px solid; width:100%; font-size:12px;'>		
                <tr>
                    <td style='text-align:center;'>ACTIVO</td>
                    <td style='text-align:center;'>CODIGO SERVICIO CARTA PORTE</td>
                    <td style='text-align:center;'>CANTIDAD DE PRODUCTOS</td>
                </tr>		
            ";
            
        $xmlRow .= '		
                <div class="col-md-12 mb-3" style="font-size:10px;">
                    <div class="form-group">
                        
                        <table class="table table-hover mb-0" width=100%>
                            <thead>
                                <tr>
                                    <th scope="col">Factura</th>
                                    <th scope="col">Cantidad</th>
                                    <th scope="col">Referencia</th>
                                    <th scope="col">Lote</th> 
                                    <th scope="col">Caducidad</th>
                                    <th scope="col">Producto</th>
                                </tr>
                            </thead>
                            <tbody>';	

        /* busca minialmacen*/
        $xmlRow .= '<tr>
                        <td colspan="6" style="background-color:#5774a3; color:#FFF;">SET DE IMPLANETES</td>
                    </tr>';
        //	$query = "SELECT cirugia_minialmacen.id_cirugia_mini, cirugia_minialmacen.id_minialmacen, activo.nombre, activo_set.caja, carta_porte_codigos.codigo AS cscp
        //				FROM cirugia_minialmacen 
        //				INNER JOIN activo_set ON (activo_set.id_set = cirugia_minialmacen.id_minialmacen)
        //				INNER JOIN activo ON (activo.id_activo = activo_set.id_activo) 
        //				INNER JOIN set_subcategoria ON (set_subcategoria.id_set_subcategoria = activo.id_subcategoria)
        //				INNER JOIN carta_porte_codigos ON (carta_porte_codigos.id_codigo = set_subcategoria.id_codigo_carta_porte)
        //				WHERE id_cirugia = ".$id_cirugia;
                    
        $query = "SELECT cirugia_minialmacen.id_cirugia_mini, cirugia_minialmacen.id_minialmacen, activo.nombre, activo_set.caja, 
                    activo.id_subcategoria, set_subcategoria.id_codigo_carta_porte, activo_tipo.prefijo
                    FROM cirugia_minialmacen  
                    INNER JOIN activo_set ON (activo_set.id_set = cirugia_minialmacen.id_minialmacen)
                    INNER JOIN activo ON (activo.id_activo = activo_set.id_activo)
                    INNER JOIN activo_tipo ON (activo_tipo.id_activo_tipo = activo.id_tipo_activo)
                    INNER JOIN set_subcategoria ON (set_subcategoria.id_set_subcategoria = activo.id_subcategoria)
                    WHERE id_cirugia = ".$id_cirugia;
                    
        $qresult = DatasetSQL($query);
        $times['t2'.(string)$timer++]=date("d/m/Y H:i:s");
        $times['t2'.(string)$timer++]=$query;
        while ($row = mysqli_fetch_array($qresult)){		
            $numero++; if ($numero%2==0){ $color_row = "#FFF"; }else{ $color_row = "#EEE"; } 			
            $xmlRow .= '<tr style="background-color:'.$color_row.'">
                            <th scope="row">'.$numero.'</th>  
                            <td colspan="5"><strong>'.$row['nombre'].' CAJA '.$row['caja'].'</strong></td>
                        </tr>';
            
            $query2 = "SELECT cmi.id_inventario, cmi.cantidad, i.id_producto , i.lote, i.fecha_cad, p.referencia , p.nombre, case when entrada_factura.factura is null then 'N/A' else entrada_factura.factura end as factura
                            FROM cirugia_minialmacen_inv cmi
                                left join inventario i on cmi.id_inventario =i.id_inventario and i.id_inventario is not null
                                left join producto p on i.id_producto = p.id_producto
                                left join entrada_almacen_factura_producto  on cmi.id_inventario = entrada_almacen_factura_producto.id_inventario 
                                    left JOIN entrada_almacen_factura ON (entrada_almacen_factura.id_entrada = entrada_almacen_factura_producto.id_entrada)
                                    left JOIN entrada_factura ON (entrada_factura.id_entrada_factura = entrada_almacen_factura.id_entrada_factura)
                            WHERE cmi.id_cirugia_mini = ".$row["id_cirugia_mini"];

            $qresult2 = DatasetSQL($query2);
            $times['t2_00_1_'.(string)$timer++]=date("d/m/Y H:i:s");
            $times['t2_00_1_'.(string)$timer++]=$query2;
            while ($row2 = mysqli_fetch_array($qresult2)){				
                $id_producto 	= $row2["id_producto"];
                $lote 			= $row2["lote"];
                $fecha_cad 		= $row2["fecha_cad"];
                $referencia 	= $row2["referencia"];
                $nombre 		= $row2["nombre"];                
                $factura        = $row2["factura"];                
                					  
               
                $xmlRow .= '
                    <tr>   
                        <td>'.$factura.'</td>  
                        <td>'.$row2["cantidad"].'</td> 
                        <td>'.$referencia.'</td>  
                        <td>'.$lote.'</td>   
                        <td>'.$fecha_cad.'</td>   
                        <td>'.$nombre.'</td> 
                    </tr>  
                ';
                
                $cantidad_productos_cscp++;
                    
            }
            
            /* CSCP - 2025 */
            if($row['id_codigo_carta_porte'] > 0){
                        
                $query_cscp = "SELECT COUNT(id_codigo) AS existe, codigo FROM carta_porte_codigos WHERE id_codigo = ".$row['id_codigo_carta_porte'];
                $existe_cscp = GetValueSQL($query_cscp,"existe");
                $times['t2_05'.(string)$timer++]=date("d/m/Y H:i:s");
                if($existe_cscp > 0){
                    $codigo_cscp = GetValueSQL($query_cscp,"codigo");            
                        
                    if (isset($array_cscp[$codigo_cscp])) {
                        $cantidad_actual = $array_cscp[$codigo_cscp]; 
                
                        $suma_cantidad = ($cantidad_productos_cscp) + ($cantidad_actual);
                        unset($array_cscp[$codigo_cscp]);
                        
                        $array_cscp[$codigo_cscp] = $suma_cantidad;
                        $suma_cantidad = 0;
                        
                    }else{
                        $array_cscp[$codigo_cscp] = $cantidad_productos_cscp;
                    }
                    $times['t2_05'.(string)$timer++]=date("d/m/Y H:i:s");
                }
            }	
            
            $cantidad_productos_cscp = 0;
            $suma_cantidad = 0;
            
        
            foreach ($array_cscp as $key => $value) { 
            
                if($value > 0){
                    $tablaCartaPorte .= ' 
                        <tr>
                            <td style="text-align:center;">'.$row['nombre'].' CAJA '.$row['caja'].'</td>
                            <td style="text-align:center;">'.$row['prefijo'].''.$key.'</td>
                            <td style="text-align:center;">'.$value.'</td> 
                        </tr>
                    ';
                }
                
            }
            
            $array_cscp = array();
            
        }
        $times['t3'.(string)$timer++]=date("d/m/Y H:i:s");

        $tablaCartaPorte .= '</table>';
        
        /* busca equipo de poder*/
        //			$xmlRow .= '<tr>
        //							<td colspan="5" style="background-color:#5774a3; color:#FFF;">EQUIPOS DE PODER</td>
        //						</tr>';
        //			$query = "SELECT cirugia_equipo.id_cirugia_equipo, equipo_poder.nombre FROM cirugia_equipo 
        //						INNER JOIN equipo_poder ON (equipo_poder.id_equipo = cirugia_equipo.id_equipo)
        //						WHERE id_cirugia = ".$id_cirugia;
        //			$qresult = DatasetSQL($query);
        //			while ($row = mysqli_fetch_array($qresult)){		
        //				$numero++; if ($numero%2==0){ $color_row = "#FFF"; }else{ $color_row = "#EEE"; } 			
        //				$xmlRow .= '<tr style="background-color:'.$color_row.'"><th scope="row">'.$numero.'</th><td><strong>'.$row['nombre'].'</strong></td></tr>';
        //			} 	
        
        //			$xmlRow .= '<tr>
        //					<td colspan="5" style="background-color:#5774a3; color:#FFF;">SET DE INSTRUMENTAL</td>
        //				</tr>'; 	 
                    
                
        /* MATERIAL SUELTO SURTIDO A LA CIRUGIA*/
        
        $xmlRow .= '<tr>
                        <td colspan="6" style="background-color:#5774a3; color:#FFF;">PRODUCTO SUELTO SURTIDO</td>
                    </tr>'; 
        $query_ms = "SELECT cirugia_producto.id_cirugia_producto, cirugia_producto.cantidad, producto.referencia, producto.nombre, inventario.lote,  inventario.fecha_cad,  cirugia_producto.id_inventario 	
                FROM cirugia_producto 	
                INNER JOIN inventario ON (inventario.id_inventario = cirugia_producto.id_inventario)	 
                INNER JOIN producto ON (producto.id_producto = inventario.id_producto)
                WHERE id_cirugia = ".$id_cirugia;				
        $qresult_ms = DatasetSQL($query_ms); 
        $times['t4'.(string)$timer++]=date("d/m/Y H:i:s");
        while ($row_ms = mysqli_fetch_array($qresult_ms)){
            
            $query_factura = "SELECT COUNT(entrada_factura.id_entrada_factura) AS existe, entrada_factura.factura 
                FROM entrada_almacen_factura_producto
                INNER JOIN entrada_almacen_factura ON (entrada_almacen_factura.id_entrada = entrada_almacen_factura_producto.id_entrada)
                INNER JOIN entrada_factura ON (entrada_factura.id_entrada_factura = entrada_almacen_factura.id_entrada_factura)
                WHERE entrada_almacen_factura_producto.id_inventario = ".$row_ms["id_inventario"]."
                ORDER BY entrada_almacen_factura.fecha DESC";
            $existefactura = GetValueSQL($query_factura,"existe");
            
            if($existefactura > 0){
                $factura = GetValueSQL($query_factura,"factura");
            }else{
                $factura = "NA";
            }
                
            $xmlRow .= ' 
                <tr> 
                    <td>'.$factura.'</td> 
                    <td>'.$row_ms["cantidad"].'</td> 
                    <td>'.$row_ms["referencia"].'</td> 
                    <td>'.$row_ms["lote"].'</td> 
                    <td>'.$row_ms["fecha_cad"].'</td> 
                    <td>'.$row_ms["nombre"].'</td> 
                </tr>  
            ';	
        }	
        $times['t5'.(string)$timer++]=date("d/m/Y H:i:s");
            
        $xmlRow .= '</tbody></table></div></div>';
        
        
        $xmlRow2 = "<br><br><br><br>"; 
           
        /* buscar fotos surtidas */
        $queryfsn = "SELECT COUNT(url_archivo) AS nums FROM cirugia_foto WHERE id_cirugia = ".$id_cirugia;
        $numero_de_fotos = GetValueSQL($queryfsn,"nums");
        
        if ($show_fotos){
            if($numero_de_fotos > 10 AND $numero_de_fotos < 25){
                ini_set('memory_limit', '512M');
            }
            
            if($numero_de_fotos < 26){
                
                $queryfs = "SELECT url_archivo FROM cirugia_foto WHERE id_cirugia = ".$id_cirugia;
                $qresultfs = DatasetSQL($queryfs); 
                while ($rowfs = mysqli_fetch_array($qresultfs)){		
                    //$imagenBase64 = "data:image/png;base64,".base64_encode(file_get_contents($url_base.$rowfs['url_archivo']));
                    
                    if(file_exists($rowfs['url_archivo'])){
                        $lafoto = $rowfs['url_archivo'];
                        $imagenBase64 = "data:image/png;base64,".base64_encode(file_get_contents($lafoto));
                        $xmlRow2 .= "<img src='".$imagenBase64." alt='' style='width:30%; height:auto'> ";
                    }else{
                        $lafoto = $url_base.$rowfs['url_archivo'];
                        $xmlRow2 .= "<img src='".$lafoto."' alt='' style='width:30%; height:auto'> ";
                    }	    
                }                            
            }
        }
        
        //echo $xmlRow2;  
        //$xmlRow2 = ""; /* siempre no se imprimen fotos */
        //	<p class='control-label' style='font-size:24px; font-weight:900'>Reporte de Material Entregado. Folio de Cirugia: ".strtoupper($clave_cirugia)."</p>	
        //	$imagen = "<img src='https://exorta.creaccionesweb.com/assets/images/logo.jpg' alt=''>";		
        
        $imagen = "<img src='".$url_base."assets/images/logo.jpg' alt=''>";		
        
        /* *** 2026 *** */ 
        /* *** Toma el logo de la tabla EMPRESA *** */
        $querylogo = "SELECT empresa.logo 
            FROM almacen
            INNER JOIN empresa ON (empresa.id_empresa = almacen.id_empresa)
            WHERE almacen.id_almacen = ".$id_almacen_cx;
        $url_logo = GetValueSQL($querylogo,"logo");		 
        $imagen = "<img style='max-width:200px; height:auto;' src='".$url_base.$url_logo."' alt=''>";
            
            
        $hoja = "
            <table border=0 style='border:0px solid; width:100%'>		
                <tr>
                    <td colspan=2 style='text-align:left;'>".$imagen." </td>
                    <td colspan=2 style='text-align:right;'>Reporte de Material Entregado. <br>Folio de Cirugia: ".strtoupper($clave_cirugia)."</td>
                </tr>		
                <tr>
                    <td style='text-align:right;font-size:10px;'>ESTADO:</td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($estado)."</td>
                    <td style='text-align:right;font-size:10px;'> AGENTE: </td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($vendedor)."</td>
                </tr>			
                <tr>
                    <td style='text-align:right;font-size:10px;'>CIUDAD:</td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($municipio)."</td>
                    <td style='text-align:right;font-size:10px;'> TECNICO: </td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($tecnico)."</td>
                </tr>			
                <tr>
                    <td style='text-align:right;font-size:10px;'>FECHA:</td>
                    <td style='text-align:center;border:1px solid'>".$fecha_cirug."</td>
                    <td style='text-align:right;font-size:10px;'> HOSPITAL: </td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($hospital)."</td>
                </tr>			
                <tr>
                    <td style='text-align:right;font-size:10px;'>HORA:</td>
                    <td style='text-align:center;border:1px solid'>".$hora_cirug."</td>
                    <td style='text-align:right;font-size:10px;'> MEDICO: </td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($medico)."</td>
                </tr>			
                <tr>
                    <td style='text-align:right;font-size:10px;'>SD:</td>
                    <td style='text-align:center; border:1px solid'>".strtoupper($subdistribuidor)."</td>
                    <td style='text-align:right;font-size:10px;'> PACIENTE: </td>
                    <td style='text-align:center;border:1px solid'>".strtoupper($paciente)."</td>
                </tr>			
                <tr>
                    <td style='text-align:right;font-size:10px;'>NOTAS:</td>
                    <td style='text-align:center;border:1px solid' colspan=3>".($notas)."</td>
                </tr>
                
            </table>
            <hr> 
            ".$tablaCartaPorte."
            <hr>
            ".$xmlRow."
            ".$xmlRow2."
        
        ";
        $times['t6'.(string)$timer++]=date("d/m/Y H:i:s");
        
        $dompdf = new Dompdf(); 	
        $options = $dompdf->getOptions();
        $options->set(array('isRemoteEnabled' => true));
        
        $options->set('isHtml5ParserEnabled', true);
        
        $dompdf->setOptions($options);
        $dompdf->loadHtml($hoja);  
        $dompdf->setPaper('A4', 'legal');
        $dompdf->render();			
        
        $filename = DATE('Y')."_".DATE('m')."_".date('d')."-".date('h')."_".date('i')."_".date('sa');
        $output = $dompdf->output();  
        
        file_put_contents('../archivos_pdf_generados/'.$filename.'.pdf', $output); 

        $filepath = $url_base.'/archivos_pdf_generados/'.$filename.".pdf" ;
        $times['fin']=date("d/m/Y H:i:s");        
                
        return [ 
            'filepath' 			=> $filepath, 
            'result' 			=> $resultStatus, 
            'result_text' 		=> $resultText,
            //'times'             => $times
        ];	 
    
    }


    // ======================================================================
    // SURTIR CIRUGIA (app: tab cirugia_surtir)
    // Porta la lógica de surtir_cirugia.php / surtir_cirugia_producto_suelto.php
    // del sistema web. Allí el usuario y el almacén salen de $_SESSION; aquí
    // llegan como id_usuario / id_almacen.
    // ======================================================================

    private function cs_error($texto){
        return ['result' => 'error', 'result_text' => $texto];
    }

    // Una fila (o null) de una consulta en la BD exos.
    private function cs_row($sql){
        $ds = DatasetSQL($sql);
        $row = $ds ? mysqli_fetch_array($ds) : null;
        return $row ?: null;
    }

    // Movimiento de almacén (equivale a registra_movimiento_almacen() del sistema web).
    private function cs_movimiento_almacen($id_inventario, $tipo, $antes, $manipulada, $despues, $comentarios, $id_usuario){
        ExecuteSQL("INSERT INTO movimiento_almacen (id_inventario, tipo, cantidad_antes, cantidad_manipulada, cantidad_despues, comentarios, kardex, id_usuario_kardex)
            VALUES (" . intval($id_inventario) . ", " . intval($tipo) . ", " . intval($antes) . ", " . intval($manipulada) . ", " . intval($despues) . ", '" . addslashes($comentarios) . "', NOW(), " . intval($id_usuario) . ")");
    }

    // Busca la cirugía por el QR "CX<id_cirugia>" (o por su código completo) y
    // devuelve sus datos de cabecera. Las finalizadas (estatus 3) no se pueden surtir.
    public function cirugia_surtir_buscar(){
        global $tipo_usuario_sistemas, $tipo_usuario_almacen, $tipo_usuario_administrador, $tipo_usuario_gerente;
        $id_usuario = intval(Requesting("id_usuario"));
        $codigo = trim(addslashes(Requesting("codigo")));
        if ($codigo === '') {
            return $this->cs_error('Escanea el QR de la cirugía.');
        }

        // Primero por código completo; si no existe y viene como "CX<id>" (QR), por id.
        $row = $this->cs_row("SELECT id_cirugia, codigo, fecha_programacion, fecha_cirugia, estatus FROM cirugia WHERE codigo = '" . $codigo . "' LIMIT 1");
        if (!$row && strtoupper(substr($codigo, 0, 2)) === 'CX' && ctype_digit(substr($codigo, 2))) {
            $row = $this->cs_row("SELECT id_cirugia, codigo, fecha_programacion, fecha_cirugia, estatus FROM cirugia WHERE id_cirugia = " . intval(substr($codigo, 2)));
        }
        if (!$row) {
            return $this->cs_error('El código NO se encontró en el registro de cirugías. Por favor verifique.');
        }
        if (intval($row['estatus']) === 3) {
            return $this->cs_error('El estatus de la Cirugia NO permite surtirla.');
        }

        $id_cirugia = intval($row['id_cirugia']);

        // Inicia la cuenta del tiempo de surtido (solo la primera vez).
        $existe = GetValueSQL("SELECT COUNT(id_tiempo) AS existe FROM cirugia_tiempo WHERE id_cirugia = " . $id_cirugia, "existe");
        if ($existe == 0) {
            ExecuteSQL("INSERT INTO cirugia_tiempo (id_cirugia, tiempo_inicio) VALUES (" . $id_cirugia . ", " . time() . ")");
        }

        // El producto suelto solo lo surten ciertos tipos de usuario (igual que en la web).
        $tipo_de_usuario = GetValueSQL("SELECT t.tipo_usuario FROM usuario u LEFT JOIN tipo_usuario t ON u.id_tipo_usuario = t.id_tipo_usuario WHERE u.id_usuario = " . $id_usuario, "tipo_usuario");
        $permite_suelto = ($tipo_de_usuario === $tipo_usuario_sistemas || $tipo_de_usuario === $tipo_usuario_almacen
            || $tipo_de_usuario === $tipo_usuario_administrador || $tipo_de_usuario === $tipo_usuario_gerente) ? 1 : 0;

        $fmt = function ($f) { return ($f && strtotime($f)) ? date("d/m/Y H:i", strtotime($f)) : ''; };

        return [
            'result' => 'ok',
            'result_text' => 'Cirugía localizada.',
            'id_cirugia' => $id_cirugia,
            'codigo' => $row['codigo'],
            'fecha_programacion' => $fmt($row['fecha_programacion']),
            'fecha_cirugia' => $fmt($row['fecha_cirugia']),
            'estatus' => $row['estatus'],
            'estatus_text' => $this->Get_Estatus_Text($row['estatus']),
            'permite_suelto' => $permite_suelto
        ];
    }

    // Lo ya surtido a la cirugía: activos, producto suelto y fotos.
    public function cirugia_surtir_detalle(){
        $id_cirugia = intval(Requesting("id_cirugia"));
        if (!$id_cirugia) {
            return $this->DatosIncorrectos();
        }

        $activos = [];
        $ds = DatasetSQL("SELECT cm.id_cirugia_mini, a.nombre, s.caja
            FROM cirugia_minialmacen cm
            INNER JOIN activo_set s ON (s.id_set = cm.id_minialmacen)
            INNER JOIN activo a ON (a.id_activo = s.id_activo)
            WHERE cm.id_cirugia = " . $id_cirugia . " ORDER BY cm.id_cirugia_mini");
        while ($row = mysqli_fetch_array($ds)) {
            $activos['item_' . $row['id_cirugia_mini']] = [
                'id_cirugia_mini' => $row['id_cirugia_mini'],
                'referencia' => $row['nombre'] . ' CAJA ' . $row['caja']
            ];
        }

        $productos = [];
        $ds = DatasetSQL("SELECT cp.id_cirugia_producto, cp.cantidad, p.referencia, p.nombre, i.lote
            FROM cirugia_producto cp
            INNER JOIN inventario i ON (i.id_inventario = cp.id_inventario)
            INNER JOIN producto p ON (p.id_producto = i.id_producto)
            WHERE cp.id_cirugia = " . $id_cirugia . " ORDER BY cp.id_cirugia_producto");
        while ($row = mysqli_fetch_array($ds)) {
            $productos['item_' . $row['id_cirugia_producto']] = [
                'id_cirugia_producto' => $row['id_cirugia_producto'],
                'referencia' => $row['referencia'] . ' / ' . $row['nombre'],
                'lote' => $row['lote'],
                'cantidad' => $row['cantidad']
            ];
        }

        $fotos = [];
        $ds = DatasetSQL("SELECT id_cirugia_foto, url_archivo FROM cirugia_foto WHERE id_cirugia = " . $id_cirugia . " ORDER BY id_cirugia_foto");
        while ($row = mysqli_fetch_array($ds)) {
            $fotos['item_' . $row['id_cirugia_foto']] = [
                'id_foto' => $row['id_cirugia_foto'],
                'url' => $row['url_archivo']
            ];
        }

        return [
            'result' => 'ok',
            'result_text' => 'Detalle del surtido obtenido.',
            'activos' => $activos,
            'productos' => $productos,
            'fotos' => $fotos
        ];
    }

    // Busca un activo por su código y revisa si en su contenido hay producto
    // caduco o a menos de 30 días de caducar (el usuario deberá confirmar con PIN).
    public function cirugia_surtir_buscar_activo(){
        $codigo = trim(addslashes(Requesting("codigo")));
        if ($codigo === '') {
            return $this->cs_error('Escanea el código del activo.');
        }

        $row = $this->cs_row("SELECT s.id_set, s.caja, a.nombre, c.nombre AS categoria, sc.nombre AS subcategoria
            FROM activo_set s
            INNER JOIN activo a ON (a.id_activo = s.id_activo)
            INNER JOIN set_categoria c ON (c.id_set_categoria = a.id_categoria)
            INNER JOIN set_subcategoria sc ON (sc.id_set_subcategoria = a.id_subcategoria)
            WHERE s.codigo_qr = '" . $codigo . "' LIMIT 1");
        if (!$row) {
            return $this->cs_error('No se encontró el código');
        }
        $id_set = intval($row['id_set']);
        $referencia = $row['categoria'] . ' - ' . $row['subcategoria'] . ' - ' . $row['nombre'] . ' CAJA ' . $row['caja'];

        $alerta = 0;
        $alerta_texto = '';
        $ds = DatasetSQL("SELECT ps.cantidad, i.fecha_cad, i.lote, p.referencia, p.nombre
            FROM producto_set ps
            INNER JOIN inventario i ON (i.id_inventario = ps.id_inventario)
            INNER JOIN producto p ON (p.id_producto = i.id_producto)
            WHERE ps.id_set = " . $id_set);
        $hoy = strtotime(date("Y-m-d"));
        while ($r = mysqli_fetch_array($ds)) {
            if ($r['cantidad'] > 0) {
                $dias = (strtotime($r['fecha_cad']) - $hoy) / 86400;
                if ($dias < 30) {
                    $alerta++;
                    $alerta_texto .= "DESC: " . $r['nombre'] . " - REF: " . $r['referencia'] . " - LOTE: " . $r['lote'] . "\n";
                }
            }
        }

        return [
            'result' => 'ok',
            'result_text' => 'Activo localizado.',
            'id_set' => $id_set,
            'referencia' => $referencia,
            // El sistema web solo pide PIN cuando hay alerta (alerta_caducidad == 1 en el insert).
            'alerta' => $alerta > 0 ? 1 : 0,
            'alerta_texto' => $alerta > 0 ? ("El activo contiene los siguientes productos con caducidad vencida o próxima:\n" . $alerta_texto) : ''
        ];
    }

    // Surte el activo a la cirugía: lo marca En Cirugía y guarda la "imagen virtual"
    // de su contenido (cirugia_minialmacen_inv / para_remisionar_tmp).
    public function cirugia_surtir_agregar_activo(){
        global $estatus_listo, $estatus_en_cirugia;
        $id_usuario = intval(Requesting("id_usuario"));
        $id_cirugia = intval(Requesting("id_cirugia"));
        $id_set = intval(Requesting("id_set"));
        $alerta = intval(Requesting("alerta_caducidad"));
        $pin = trim(addslashes(Requesting("pin")));
        if (!$id_usuario || !$id_cirugia || !$id_set) {
            return $this->DatosIncorrectos();
        }

        if ($alerta == 1) {
            $pin_usuario = GetValueSQL("SELECT pin FROM usuario WHERE id_usuario = " . $id_usuario, "pin");
            if ($pin === '' || $pin != $pin_usuario) {
                return $this->cs_error('El PIN no corresponde al Usuario actual. Por favor verifique.');
            }
        }

        $id_estatus_listo = GetValueSQL("SELECT id_estatus_set FROM estatus_set WHERE nombre = '" . $estatus_listo . "'", "id_estatus_set");
        $id_estatus_en_cirugia = GetValueSQL("SELECT id_estatus_set FROM estatus_set WHERE nombre = '" . $estatus_en_cirugia . "'", "id_estatus_set");
        $id_estatus_actual = GetValueSQL("SELECT estatus FROM activo_set WHERE id_set = " . $id_set, "estatus");

        if ($id_estatus_actual == $id_estatus_en_cirugia) {
            // Ya está asignado a otra cirugía: se avisa cuál fue la última.
            $ubic = $this->cs_row("SELECT c.codigo FROM cirugia_minialmacen cm
                INNER JOIN cirugia c ON (c.id_cirugia = cm.id_cirugia)
                WHERE cm.id_minialmacen = " . $id_set . " ORDER BY cm.kardex DESC LIMIT 1");
            $ubicacion = $ubic ? ('CIRUGIA: ' . $ubic['codigo']) : " 'Cirugía no identificada' ";
            return $this->cs_error('El estatus actual del Minialmacen indica que se encuentra asignado a la cirugia ' . $ubicacion . '. Por favor verifique.');
        }

        $resultText = 'Correcto';
        if ($id_estatus_actual != $id_estatus_en_cirugia && $id_estatus_actual != $id_estatus_listo) {
            $resultText = 'El estatus del SET indica que es necesario RESURTIR o LAVAR. Por favor verifique antes de entregar.';
        }

        $existe = GetValueSQL("SELECT COUNT(id_cirugia_mini) AS existe FROM cirugia_minialmacen WHERE id_cirugia = " . $id_cirugia . " AND id_minialmacen = " . $id_set, "existe");
        if ($existe > 0) {
            return $this->cs_error('El minialmacen SET ya se encuentra surtido en esta cirugia');
        }

        $id_cirugia_mini = ExecuteSQL_returnID("INSERT INTO cirugia_minialmacen (id_cirugia, id_minialmacen, kardex, id_usuario_kardex)
            VALUES (" . $id_cirugia . ", " . $id_set . ", NOW(), " . $id_usuario . ")");
        if (!$id_cirugia_mini) {
            return $this->cs_error('No se pudo surtir el activo. Por favor intente de nuevo.');
        }

        // Registro de la validación de caducos (pin "NA" cuando no hubo alerta).
        ExecuteSQL("INSERT INTO cirugia_minialmacen_valida_caducos (id_cirugia_mini, pin, kardex, id_usuario_kardex)
            VALUES (" . $id_cirugia_mini . ", '" . ($alerta == 1 ? $pin : 'NA') . "', NOW(), " . $id_usuario . ")");

        ExecuteSQL("UPDATE activo_set SET estatus = " . $id_estatus_en_cirugia . " WHERE id_set = " . $id_set);

        // Imagen virtual de lo que realmente lleva el SET a la cirugía.
        $q_inv = "";
        $q_rem = "";
        $ds = DatasetSQL("SELECT id_inventario, cantidad FROM producto_set WHERE id_set = " . $id_set);
        while ($r = mysqli_fetch_array($ds)) {
            if ($r['cantidad'] > 0) {
                $q_inv .= "(" . $id_cirugia_mini . ", " . $r['id_inventario'] . ", " . $r['cantidad'] . "),";
                $q_rem .= "(0, " . $id_cirugia . ", " . $id_set . ", " . $r['id_inventario'] . ", " . $r['cantidad'] . "),";
            }
        }
        if ($q_inv !== "") {
            ExecuteSQL("INSERT INTO cirugia_minialmacen_inv (id_cirugia_mini, id_inventario, cantidad) VALUES " . rtrim($q_inv, ","));
            ExecuteSQL("INSERT INTO para_remisionar_tmp (id_jornada, id_cirugia, id_set, id_inventario, cantidad) VALUES " . rtrim($q_rem, ","));
        }

        return ['result' => 'ok', 'result_text' => $resultText, 'id_cirugia_mini' => $id_cirugia_mini];
    }

    public function cirugia_surtir_eliminar_activo(){
        global $estatus_listo;
        $id_cirugia_mini = intval(Requesting("id_cirugia_mini"));
        if (!$id_cirugia_mini) {
            return $this->DatosIncorrectos();
        }
        $row = $this->cs_row("SELECT id_cirugia, id_minialmacen FROM cirugia_minialmacen WHERE id_cirugia_mini = " . $id_cirugia_mini);
        if (!$row) {
            return $this->cs_error('El activo ya no está surtido en la cirugía.');
        }
        $id_cirugia = intval($row['id_cirugia']);
        $id_set = intval($row['id_minialmacen']);

        // El activo vuelve a Listo para Entregar.
        $id_estatus_listo = GetValueSQL("SELECT id_estatus_set FROM estatus_set WHERE nombre = '" . $estatus_listo . "'", "id_estatus_set");
        ExecuteSQL("UPDATE activo_set SET estatus = " . $id_estatus_listo . " WHERE id_set = " . $id_set);
        ExecuteSQL("DELETE FROM cirugia_minialmacen WHERE id_cirugia_mini = " . $id_cirugia_mini);
        ExecuteSQL("DELETE FROM cirugia_minialmacen_inv WHERE id_cirugia_mini = " . $id_cirugia_mini);
        ExecuteSQL("DELETE FROM para_remisionar_tmp WHERE id_jornada = 0 AND id_cirugia = " . $id_cirugia . " AND id_set = " . $id_set);

        return ['result' => 'ok', 'result_text' => 'El registro ha sido eliminado'];
    }

    // Producto suelto: busca en el inventario del almacén por código 2.
    public function cirugia_surtir_buscar_producto(){
        $id_almacen = intval(Requesting("id_almacen"));
        $codigo2 = trim(addslashes(Requesting("codigo2")));
        if (!$id_almacen || $codigo2 === '') {
            return $this->DatosIncorrectos();
        }
        // Requesting() ya convierte ' en " ; se prueba también esa variante por si el lector entrega comillas simples.
        $codigo2_alt = str_replace("'", '"', $codigo2);
        $row = $this->cs_row("SELECT count(*) as existe, sum(i.cantidad ) as existencia, i.id_inventario, i.lote, p.nombre AS productonombre, p.referencia
            FROM inventario i
            INNER JOIN producto p ON (p.id_producto = i.id_producto)
            WHERE i.id_almacen = " . $id_almacen . "
              AND (i.codigo_2 = '" . $codigo2 . "' OR i.codigo_2 = '" . $codigo2_alt . "') 
            LIMIT 1");
        if ($row['existe'] == 0) {
            return [
                'result' => 'error',
                'result_text' => 'No existe producto con el código '. $codigo2 . ' en el inventario de éste almacén',
                'id_inventario' => 0, 'lote' => '', 'referencia' => ''
            ];
        }
        if ($row['existencia'] <= 0) {
            return [
                'result' => 'error',
                'result_text' => 'El producto ' . $row['productonombre']. ' no tiene existencia en el inventario en éste almacén',
                'id_inventario' => 0, 'lote' => '', 'referencia' => ''
            ];
        }
        return [
            'result' => 'ok',
            'result_text' => 'Producto localizado.',
            'id_inventario' => $row['id_inventario'],
            'lote' => $row['lote'],
            'referencia' => $row['referencia'] . ' / ' . $row['productonombre']
        ];
    }

    // Surte producto suelto: con id_inventario (escaneo del código 2) o con
    // referencia + lote juntos (captura). Descuenta del inventario del almacén.
    public function cirugia_surtir_agregar_producto(){
        $id_usuario = intval(Requesting("id_usuario"));
        $id_almacen = intval(Requesting("id_almacen"));
        $id_cirugia = intval(Requesting("id_cirugia"));
        $id_inventario = intval(Requesting("id_inventario"));
        $lote = trim(addslashes(Requesting("lote")));
        $referencia = trim(addslashes(Requesting("referencia")));
        $cantidad = intval(Requesting("cantidad"));
        if ($cantidad <= 0) $cantidad = 1;
        if (!$id_usuario || !$id_almacen || !$id_cirugia) {
            return $this->DatosIncorrectos();
        }
        if ($id_inventario <= 0 && $lote === '' && $referencia === '') {
            return $this->cs_error('Ingrese código, lote o referencia');
        }

        $cantidad_inventario = 0;
        if ($id_inventario > 0) { // se escaneó el código 2
            $cantidad_inventario = intval(GetValueSQL("SELECT cantidad FROM inventario WHERE id_inventario = " . $id_inventario, "cantidad"));
        }
        if ($cantidad_inventario == 0 || $id_inventario <= 0) { // captura: se busca por referencia Y lote
            $row = $this->cs_row("SELECT i.id_inventario, i.cantidad
                FROM producto p
                INNER JOIN inventario i ON (i.id_producto = p.id_producto)
                WHERE p.referencia = '" . $referencia . "' AND i.lote = '" . $lote . "' AND i.cantidad > 0 AND i.id_almacen = " . $id_almacen . "
                LIMIT 1");
            if ($row) {
                $id_inventario = intval($row['id_inventario']);
                $cantidad_inventario = intval($row['cantidad']);
            } else {
                $id_inventario = 0;
                $cantidad_inventario = 0;
            }
        }
        if ($cantidad_inventario < $cantidad) {
            $cantidad_inventario = 0;
        }
        if ($cantidad_inventario <= 0) {
            return $this->cs_error('No hay suficiente producto en inventario. Por favor verifique.');
        }

        $existe = GetValueSQL("SELECT COUNT(id_cirugia_producto) AS existe FROM cirugia_producto WHERE id_cirugia = " . $id_cirugia . " AND id_inventario = " . $id_inventario, "existe");
        if ($existe > 0) {
            ExecuteSQL("UPDATE cirugia_producto SET cantidad = cantidad + " . $cantidad . ", kardex = NOW(), id_usuario_kardex = " . $id_usuario . "
                WHERE id_cirugia = " . $id_cirugia . " AND id_inventario = " . $id_inventario);
            $en_tmp = GetValueSQL("SELECT COUNT(id_remisionar) AS existe FROM para_remisionar_tmp WHERE id_cirugia = " . $id_cirugia . " AND id_set = 0 AND id_inventario = " . $id_inventario, "existe");
            if ($en_tmp > 0) {
                ExecuteSQL("UPDATE para_remisionar_tmp SET cantidad = cantidad + " . $cantidad . " WHERE id_cirugia = " . $id_cirugia . " AND id_set = 0 AND id_inventario = " . $id_inventario);
            } else {
                ExecuteSQL("INSERT INTO para_remisionar_tmp (id_jornada, id_cirugia, id_set, id_inventario, cantidad) VALUES (0, " . $id_cirugia . ", 0, " . $id_inventario . ", " . $cantidad . ")");
            }
        } else {
            ExecuteSQL("INSERT INTO cirugia_producto (id_cirugia, id_inventario, cantidad, kardex, id_usuario_kardex) VALUES (" . $id_cirugia . ", " . $id_inventario . ", " . $cantidad . ", NOW(), " . $id_usuario . ")");
            ExecuteSQL("INSERT INTO para_remisionar_tmp (id_jornada, id_cirugia, id_set, id_inventario, cantidad) VALUES (0, " . $id_cirugia . ", 0, " . $id_inventario . ", " . $cantidad . ")");
        }

        // Descuenta del inventario y registra el movimiento.
        $cantidad_despues = max(0, $cantidad_inventario - $cantidad);
        ExecuteSQL("UPDATE inventario SET cantidad = " . $cantidad_despues . ", kardex = NOW(), id_usuario_kardex = " . $id_usuario . " WHERE id_inventario = " . $id_inventario);
        $codigo_cirugia = GetValueSQL("SELECT codigo FROM cirugia WHERE id_cirugia = " . $id_cirugia, "codigo");
        $this->cs_movimiento_almacen($id_inventario, 0, $cantidad_inventario, $cantidad, $cantidad_despues, "SE PRESTA A " . $codigo_cirugia, $id_usuario);

        return ['result' => 'ok', 'result_text' => 'Correcto'];
    }

    public function cirugia_surtir_eliminar_producto(){
        $id_usuario = intval(Requesting("id_usuario"));
        $id_cirugia_producto = intval(Requesting("id_cirugia_producto"));
        if (!$id_usuario || !$id_cirugia_producto) {
            return $this->DatosIncorrectos();
        }
        $row = $this->cs_row("SELECT id_cirugia, id_inventario, cantidad FROM cirugia_producto WHERE id_cirugia_producto = " . $id_cirugia_producto);
        if (!$row) {
            return $this->cs_error('El producto ya no está surtido en la cirugía.');
        }
        $id_cirugia = intval($row['id_cirugia']);
        $id_inventario = intval($row['id_inventario']);
        $cantidad = intval($row['cantidad']);

        // Regresa la cantidad al inventario.
        $cantidad_inventario = intval(GetValueSQL("SELECT cantidad FROM inventario WHERE id_inventario = " . $id_inventario, "cantidad"));
        $cantidad_despues = max(0, $cantidad_inventario + $cantidad);
        ExecuteSQL("UPDATE inventario SET cantidad = " . $cantidad_despues . ", kardex = NOW(), id_usuario_kardex = " . $id_usuario . " WHERE id_inventario = " . $id_inventario);
        $codigo_cirugia = GetValueSQL("SELECT codigo FROM cirugia WHERE id_cirugia = " . $id_cirugia, "codigo");
        $this->cs_movimiento_almacen($id_inventario, 1, $cantidad_inventario, $cantidad, $cantidad_despues, "ELIMINADO DEL PRESTAMO A " . $codigo_cirugia, $id_usuario);

        ExecuteSQL("DELETE FROM cirugia_producto WHERE id_cirugia_producto = " . $id_cirugia_producto);
        ExecuteSQL("DELETE FROM para_remisionar_tmp WHERE id_cirugia = " . $id_cirugia . " AND id_set = 0 AND id_inventario = " . $id_inventario);

        return ['result' => 'ok', 'result_text' => 'El registro ha sido eliminado'];
    }

    // Registra en la cirugía una foto ya subida (action=upload_file, folder=cirugia_surtir).
    // La url queda relativa a la raíz de exorta, igual que las fotos del sistema web.
    public function cirugia_surtir_agregar_foto(){
        $id_usuario = intval(Requesting("id_usuario"));
        $id_cirugia = intval(Requesting("id_cirugia"));
        $url = trim(addslashes(Requesting("url")));
        if (!$id_usuario || !$id_cirugia) {
            return $this->DatosIncorrectos();
        }
        if ($url === '') {
            return $this->cs_error('Error. Nombre de archivo es necesario.');
        }
        $existe = GetValueSQL("SELECT COUNT(id_cirugia_foto) AS existe FROM cirugia_foto WHERE url_archivo = '" . $url . "'", "existe");
        if ($existe > 0) {
            return $this->cs_error('Error. Ya existe un archivo con este nombre.');
        }
        $id = ExecuteSQL_returnID("INSERT INTO cirugia_foto (id_cirugia, url_archivo, kardex, id_usuario_kardex) VALUES (" . $id_cirugia . ", '" . $url . "', NOW(), " . $id_usuario . ")");
        if (!$id) {
            return $this->cs_error('No se pudo guardar la foto.');
        }
        return ['result' => 'ok', 'result_text' => 'Correcto. La imagen fue guardada con exito.', 'id_foto' => $id];
    }

    public function cirugia_surtir_eliminar_foto(){
        $id_cirugia_foto = intval(Requesting("id_cirugia_foto"));
        if (!$id_cirugia_foto) {
            return $this->DatosIncorrectos();
        }
        // No se borra el archivo: puede estar ligado a otras cirugías.
        ExecuteSQL("DELETE FROM cirugia_foto WHERE id_cirugia_foto = " . $id_cirugia_foto);
        return ['result' => 'ok', 'result_text' => 'El registro ha sido eliminado'];
    }

    // Guardar cambios y surtir: la cirugía pasa a SURTIDA (2) y se cierra el tiempo de surtido.
    public function cirugia_surtir_finalizar(){
        $id_cirugia = intval(Requesting("id_cirugia"));
        if (!$id_cirugia) {
            return $this->DatosIncorrectos();
        }
        $estatus = GetValueSQL("SELECT estatus FROM cirugia WHERE id_cirugia = " . $id_cirugia, "estatus");
        if ($estatus === '' || $estatus === null) {
            return $this->cs_error('La cirugía no existe.');
        }
        if (intval($estatus) === 3) {
            return $this->cs_error('El estatus de la Cirugia NO permite surtirla.');
        }
        ExecuteSQL("UPDATE cirugia SET estatus = 2 WHERE id_cirugia = " . $id_cirugia);
        ExecuteSQL("UPDATE cirugia_tiempo SET tiempo_fin = " . time() . " WHERE id_cirugia = " . $id_cirugia);
        return ['result' => 'ok', 'result_text' => 'Correcto. La cirugia ha quedado registrada como surtida.'];
    }
}
