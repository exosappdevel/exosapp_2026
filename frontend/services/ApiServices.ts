import { DOMParser } from '@xmldom/xmldom';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Platform } from 'react-native';

class ApiService {
  static URL_CONTROLLER = "";
  static PASSKEY = "";  
  //static fields_as_arrays ={  } 


  static init(config: { url: string; passkey: string }) {
    this.URL_CONTROLLER = config.url.endsWith('/')
      ? config.url + "controller_ws.php"
      : config.url + "/controller_ws.php";    
    this.PASSKEY = config.passkey;
  }

  static async request(action: string, extraData: Record<string, string> = {}): Promise<any> {
    const params = new URLSearchParams({
      action,
      key: this.PASSKEY,
      ...extraData
    }).toString();

    try {
      // --- INICIO LÓGICA EXPIRACIÓN 5 MIN ---
      // Cada vez que se hace una petición, actualizamos la última actividad
      const now = Date.now().toString();
      AsyncStorage.setItem('@exosapp_last_activity', now).catch(e => console.log("Error actualizando actividad"));
      // --- FIN LÓGICA EXPIRACIÓN 5 MIN ---

      const response = await fetch(`${this.URL_CONTROLLER}?${params}`);
      const text = await response.text();

      if (text.trim().toLowerCase().startsWith('<!doctype html') || text.trim().toLowerCase().startsWith('<html')) {
        console.error("El servidor devolvió HTML en lugar de XML. Posible error 404 o 500.");
        return { result: "error", result_text: "Respuesta inválida del servidor (HTML)" };
      }
      return this.parseXmlToJson(text);
    } catch (error) {
      console.error("Error en request:", error);
      return { result: "error", result_text: "Error de conexión:" + error };
    }
  }


  static parseXmlToJson(xmlString: string): any {
    try {
      const parser = new DOMParser();
      const xmlDoc = parser.parseFromString(xmlString.trim(), "text/xml");
      // Validamos que exista el elemento raíz
      if (!xmlDoc || !xmlDoc.documentElement) {
        console.error("Error: El XML recibido está vacío o mal formado");
        return null; // O el valor por defecto que manejes
      }

      // Función interna para procesar nodos
      const parseNode = (node: Node): any => {
        // Si el nodo solo tiene texto (no tiene etiquetas hijos)
        if (node.childNodes.length === 1 && (node.firstChild?.nodeType === 3 || node.firstChild?.nodeType === 4)) {
          return node.firstChild.nodeValue?.trim() || "";
        }

        const children = node.childNodes;
        let itemsArray: any[] = [];
        let propertiesObj: any = {};
        let isList = false;
        if (children.length === 0) {
          return node.nodeName.toLowerCase() == "data" ? [] : ""; // O puedes devolver [] si sabes que siempre debería ser lista
        }
        for (let i = 0; i < children.length; i++) {
          const child = children[i] as any;
          if (child.nodeType === 1) { // Nodo tipo Elemento
            const name = child.nodeName;
            const value = parseNode(child);

            // Si detectamos prefijos de lista, marcamos como lista y guardamos en array
            if (name.startsWith('item_') || name.startsWith('subitem_') || name.startsWith('prod_')) {
              isList = true;
              itemsArray.push(value);
            } else {
              propertiesObj[name] = value;
            }
          }
        }

        // Si se identificó como lista (como en get_terminales_list), devolvemos el Array
        // Si no, devolvemos el objeto con propiedades (para los niveles internos)
        return isList ? itemsArray : propertiesObj;
      };

      // Empezamos desde el primer elemento (saltando el <response>)
      return parseNode(xmlDoc.documentElement as any);
    } catch (e) {
      console.error("Error parseando XML:", e);
      return { result: "error", result_text: "Error de lectura XML: " + e };
    }
  }

  static async uploadFileDirect(folder: string, filename:string, file: { uri: string, name: string, type: string }): Promise<string> {
    const formData = new FormData();

    if (Platform.OS === 'web') {
      try {
        const response = await fetch(file.uri);
        const blob = await response.blob();
        // IMPORTANTE: Lo mandamos como 'files' para que coincida con el $_FILES['files'] del PHP
        formData.append('files[]', blob, file.name);
      } catch (e) {
        console.error("Error convirtiendo URI a Blob en Web", e);
      }
    } else {
      // @ts-ignore
      formData.append('files', {
        uri: Platform.OS === 'android' ? file.uri : file.uri.replace('file://', ''),
        name: file.name,
        type: file.type,
      });
    }

    // Apuntamos al controlador oficial con la nueva acción y la PASSKEY por URL
    const uploadUrl = `${this.URL_CONTROLLER}?action=upload_file&folder=${folder}&filename=${filename}&key=${this.PASSKEY}`;

    try {
      const response = await fetch(uploadUrl, {
        method: 'POST',
        body: formData,
        headers: {
          'Accept': 'application/json',
          // Dejar que el navegador asigne el Content-Type automático en Web
          ...(Platform.OS !== 'web' && { 'Content-Type': 'multipart/form-data' })
        },
      });
    
      const text = await response.text();
      const result = this.parseXmlToJson(text);

      if (result.result === 'ok' && result.url) {
        return result.url; // Retornamos la URL que guardó tu PHP
      } else {
        console.error("Error del servidor:", result.result_text);
        return "";
      }
    } catch (error) {
      console.error("Error en uploadFileDirect:", error);
      throw error;
    }
  }

  static async audit_ws_log(limit: string, page: string, search: string) {
    return await this.request("audit_ws_log", { limit: limit, page: page, search: search });
  }
  static async inicia_sesion(usuario: string, password: string) {
    return await this.request("inicia_sesion", { login_usuario: usuario, login_password: password });
  }
  static async save_profile(id_usuario_app: string, tema: string, app_language: string, menu_favorites: string) {
    return await this.request("save_profile", { id_usuario_app, tema, app_language, menu_favorites });
  }

  static async get_almacenes_list(id_usuario: string) {
    return await this.request("get_almacenes_list", { id_usuario });
  }

  static async get_terminales_list(id_usuario: string, id_almacen: string) {
    return await this.request("get_terminales_list", { id_usuario, id_almacen });
  }

  static async get_pickeo_list(id_usuario: string, id_terminal: string) {
    return await this.request("get_pickeo_list", { id_usuario, id_terminal });
  }

  static async pickeo_checkout(id_usuario: string, id_terminal: string, lista_productos: any[]) {
    return await this.request("pickeo_checkout", {
      id_usuario,
      id_terminal,
      datos_pickeo: JSON.stringify(lista_productos)
    });
  }

  static async get_set_categorias() {
    return await this.request("get_set_categorias", {});
  }
  static async get_set_subcategorias(id_categoria: string) {
    return await this.request("get_set_subcategorias", { id_categoria });
  }
  static async get_set_categorias_subcategorias() {
    return await this.request("get_set_categorias_subcategorias", {});
  }
  static async get_equipos_poder_categoria() {
    return await this.request("get_equipos_poder_categoria", {});
  }
  static async get_instrumental_categoria() {
    return await this.request("get_instrumental_categoria", {});
  }
  static async get_consumible_categoria() {
    return await this.request("get_consumible_categoria", {});
  }
  static async get_estados() {
    return await this.request("get_estados", {});
  }
  static async get_vendedores(id_usuario: string, first_row: string) {
    return await this.request("get_vendedores", { id_usuario, first_row });
  }
  static async get_tecnicos(id_usuario: string) {
    return await this.request("get_tecnicos", { id_usuario });
  }
  static async get_hospitales(id_almacen: string) {
    return await this.request("get_hospitales", { id_almacen });
  }
  static async get_subdistribuidor(es_socio: string) {
    return await this.request("get_subdistribuidor", { es_socio });
  }
  static async get_medicos_list(id_usuario: string,id_almacen:string) {
    return await this.request("get_medicos_list", { id_usuario, id_almacen });
  }
  static async guarda_cirugia(
    id_usuario: string,
    id_almacen: string,
    tipo: string,
    nuevo_cirugia_id: string,
    nuevo_cirugia_fecha: string,
    nuevo_cirugia_hora: string,
    nuevo_cirugia_estado: string,
    nuevo_cirugia_ciudad: string,
    nuevo_cirugia_vendedor: string,
    nuevo_cirugia_tecnico: string,
    nuevo_cirugia_tecnico_2: string,
    nuevo_cirugia_subdistribuidor: string,
    nuevo_cirugia_subdistribuidor_txt: string,
    nuevo_cirugia_hospital: string,
    nuevo_cirugia_medico: string,
    minialmacen_string: string,
    equipopoder_string: string,
    adicionales_string: string,
    consumibles_string: string,
    nuevo_cirugia_notas: string,
    nuevo_cirugia_paciente: string,
    nuevo_cirugia_paciente_p: string,
    nuevo_cirugia_paciente_m: string,
    nuevo_cirugia_esteril: string,
    nuevo_cirugia_orden_pago: string,
    nuevo_cirugia_file_name: string) {
    return await this.request("guardar_cirugia", {
      id_usuario,
      id_almacen,
      tipo,
      nuevo_cirugia_id,
      nuevo_cirugia_fecha,
      nuevo_cirugia_hora,
      nuevo_cirugia_estado,
      nuevo_cirugia_ciudad,
      nuevo_cirugia_vendedor,
      nuevo_cirugia_tecnico,
      nuevo_cirugia_tecnico_2,
      nuevo_cirugia_subdistribuidor,
      nuevo_cirugia_subdistribuidor_txt,
      nuevo_cirugia_hospital,
      nuevo_cirugia_medico,
      minialmacen_string,
      equipopoder_string,
      adicionales_string,
      consumibles_string,
      nuevo_cirugia_notas,
      nuevo_cirugia_paciente,
      nuevo_cirugia_paciente_p,
      nuevo_cirugia_paciente_m,
      nuevo_cirugia_esteril,
      nuevo_cirugia_orden_pago,
      nuevo_cirugia_file_name
    });
  }

  static async buscar_cirugia(
    id_usuario: string,
    estatus: string,
    filtrar_fecha: string,
    fecha_inicial: string,
    fecha_final: string,
    vendedor: string,
    tecnico: string,
    subdistribuidor: string,
    codigo_cirugia: string,
    limite: string,
    orderby: string
  ) {
    return await this.request("buscar_cirugia", {
      id_usuario,
      estatus,
      filtrar_fecha,
      fecha_inicial,
      fecha_final,
      vendedor,
      tecnico,
      subdistribuidor,
      codigo_cirugia,
      limite,
      orderby
    });
  }
  // sin_material = "1" omite el material surtido (puede ser enorme); pedirlo aparte con cirugia_detalle_material_surtido.
  static async get_cirugia_report(
    id_cirugia: string,
    sin_material: string = "0",
  ) {
    return await this.request("get_cirugia_report", {
      id_cirugia, sin_material
    });
  }
  static async cirugia_detalle_material_surtido(id_cirugia: string) {
    return await this.request("cirugia_detalle_material_surtido", { id_cirugia });
  }
  static async imprimir_pdf_entregar(id_cirugia: string, url_base:string, show_fotos:string
  ) {    
    return await this.request("imprimir_pdf_entregar", {
      id_cirugia, url_base, show_fotos
    });
  }
  
  static async piezas_danadas_reporte_estatus(show_todos:string){
    return await this.request("piezas_danadas_reporte_estatus", {show_todos});
  }

  static async buscar_pieza_danada_registro_general( fecha_inicio: string, fecha_fin:string, codigo_registro:string, codigo_cirugia:string, codigo_activo:string, referencia:string, lote:string, pieza_estatus:string, codigo_traspaso:string, orderby:string, limite:string){
    return await this.request("buscar_pieza_danada_registro_general", {fecha_inicio,fecha_fin,codigo_registro,codigo_cirugia,codigo_activo,referencia,lote,pieza_estatus,codigo_traspaso, orderby, limite});

  }

  static async get_fabricante_list(show_todos:string){
    return await this.request("get_fabricante_list", {show_todos:show_todos});
  }

  static async registrar_pieza_danada(id_reporte:string, codigo_reporte:string, id_almacen:string, codigo_cirugia:string, codigo_activo:string, en_inventario:string, id_fabricante:string, referencia:string, lote:string, comentarios:string){
    return await this.request("registrar_pieza_danada", {id_reporte, codigo_reporte, id_almacen, codigo_cirugia, codigo_activo, en_inventario, id_fabricante, referencia, lote, comentarios});
  }

  static async iniciar_reporte_pieza_danada(id_usuario:string, id_almacen:string){
    return await this.request("iniciar_reporte_pieza_danada", {id_usuario, id_almacen});
  }
  static async finalizar_reporte_pieza_danada(id_reporte:string, id_usuario:string){
    return await this.request("finalizar_reporte_pieza_danada", {id_reporte, id_usuario});  
  }
  static async guardar_foto_reporte_piezas_danadas(id_registro:string, nombre_archivo:string, id_usuario:string){
    return await this.request("guardar_foto_reporte_piezas_danadas", {id_registro, nombre_archivo, id_usuario});  
  }
  static async eliminar_pieza_danada(id_registro:string){
    return await this.request("eliminar_pieza_danada", {id_registro});  
  }
  
  static async eliminar_foto_reporte_piezas_danadas(id_foto:string){
    return await this.request("eliminar_foto_reporte_piezas_danadas", {id_foto});  
  }

  static async paqueteria_por_enviar(id_usuario:string, id_almacen:string){
    return await this.request("paqueteria_por_enviar", {id_usuario, id_almacen});  
  }
  static async paqueteria_por_recibir(id_usuario:string, id_almacen:string){
    return await this.request("paqueteria_por_recibir", {id_usuario, id_almacen});  
  }

  static async paqueteria_detalle(id_paqueteria:string){
    return await this.request("paqueteria_detalle", {id_paqueteria});  
  }
  
  static async paqueteria_transito_detalle(id_paqueteria:string){
    return await this.request("paqueteria_transito_detalle", {id_paqueteria});  
  }

  static async paqueteria_confirmar_envio(id_usuario:string, id_paqueteria:string, guia:string, precio:string, comentarios:string){
    return await this.request("paqueteria_confirmar_envio", {id_usuario, id_paqueteria, guia, precio, comentarios});  
  }

  static async paqueteria_foto_envio_add(id_usuario:string, id_paqueteria:string, url_foto:string){
    return await this.request("paqueteria_foto_envio_add", {id_usuario, id_paqueteria, url_foto});  
  }   
  static async asignar_reposicion_pieza_danada(id_usuario:string, id_almacen:string, id_registro:string, id_pieza_danada_reporte_inv:string, descontar:string, referencia:string, lote:string, comentarios:string, url_foto:string, pin:string){
    return await this.request("asignar_reposicion_pieza_danada", {id_usuario, id_almacen, id_registro, id_pieza_danada_reporte_inv, descontar, referencia, lote, comentarios, url_foto, pin});
  }

  // --- Surtir cirugía (tab cirugia_surtir) ---
  // codigo: contenido del QR de la cirugía ("CX<id_cirugia>") o su código completo.
  static async cirugia_surtir_buscar(id_usuario:string, codigo:string){
    return await this.request("cirugia_surtir_buscar", {id_usuario, codigo});
  }
  static async cirugia_surtir_detalle(id_cirugia:string){
    return await this.request("cirugia_surtir_detalle", {id_cirugia});
  }
  static async cirugia_surtir_buscar_activo(codigo:string){
    return await this.request("cirugia_surtir_buscar_activo", {codigo});
  }
  // alerta_caducidad = "1" cuando el activo trae producto caduco/próximo a caducar: el backend exige el PIN.
  static async cirugia_surtir_agregar_activo(id_usuario:string, id_cirugia:string, id_set:string, alerta_caducidad:string, pin:string){
    return await this.request("cirugia_surtir_agregar_activo", {id_usuario, id_cirugia, id_set, alerta_caducidad, pin});
  }
  static async cirugia_surtir_eliminar_activo(id_cirugia_mini:string){
    return await this.request("cirugia_surtir_eliminar_activo", {id_cirugia_mini});
  }
  static async cirugia_surtir_buscar_producto(id_almacen:string, codigo2:string){
    return await this.request("cirugia_surtir_buscar_producto", {id_almacen, codigo2});
  }
  // Con id_inventario (escaneo) o con referencia + lote (captura; id_inventario = "0").
  static async cirugia_surtir_agregar_producto(id_usuario:string, id_almacen:string, id_cirugia:string, id_inventario:string, lote:string, referencia:string, cantidad:string = "1"){
    return await this.request("cirugia_surtir_agregar_producto", {id_usuario, id_almacen, id_cirugia, id_inventario, lote, referencia, cantidad});
  }
  static async cirugia_surtir_eliminar_producto(id_usuario:string, id_cirugia_producto:string){
    return await this.request("cirugia_surtir_eliminar_producto", {id_usuario, id_cirugia_producto});
  }
  // url: la que devuelve uploadFileDirect("cirugia_surtir", ...).
  static async cirugia_surtir_agregar_foto(id_usuario:string, id_cirugia:string, url:string){
    return await this.request("cirugia_surtir_agregar_foto", {id_usuario, id_cirugia, url});
  }
  static async cirugia_surtir_eliminar_foto(id_cirugia_foto:string){
    return await this.request("cirugia_surtir_eliminar_foto", {id_cirugia_foto});
  }
  static async cirugia_surtir_finalizar(id_cirugia:string){
    return await this.request("cirugia_surtir_finalizar", {id_cirugia});
  }
}
export default ApiService;