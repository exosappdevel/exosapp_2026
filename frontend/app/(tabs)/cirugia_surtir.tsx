import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  ActivityIndicator,
  Platform,
  KeyboardAvoidingView,
  Alert,
  Modal,
  useWindowDimensions,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { GestureHandlerRootView } from 'react-native-gesture-handler';
import { MaterialCommunityIcons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import { useApp } from '../../context/AppContext';
import ApiService from '@/services/ApiServices';
import CustomModal from '../../components/CustomModal';
import {
  _Header, _Background, _Footer, _FotosCarousel, _PinModal, _TouchableWithoutFeedback,
  _footer_baseHeight, hexToRGBA, getWebserviceFileUrl, playSuccessSound, playErrorSound,
} from '../../components/elidev_components';
// Directo (no del barrel): expo-camera solo se carga en las pantallas que escanean.
import { _BarcodeScanner, BARCODE_TYPES_ALL, BARCODE_TYPES_LINEAR } from '../../components/elidev_components/_BarcodeScanner';

// Surtir una cirugía: se localiza con el QR "CX<id_cirugia>" y se le agregan
// activos (código de barras), producto suelto (código 2, o lote + referencia) y
// fotos. Cada alta/baja se guarda al momento en el servidor; "Guardar cambios y
// surtir" marca la cirugía como SURTIDA. Equivale a surtir_cirugia.php de la web.

type ScanMode = 'cirugia' | 'activo' | 'producto' | null;

interface iCirugia {
  id_cirugia: string;
  codigo: string;
  fecha_programacion: string;
  fecha_cirugia: string;
  permite_suelto: boolean;
}

const toArray = (x: any): any[] => (Array.isArray(x) ? x : []);
const esperar = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

export default function CirugiaSurtirScreen() {
  const { user, theme, t, appConfig } = useApp();

  const pageConfig = {
    name: t('screens.cirugia_surtir'),
    icon: 'clipboard-check-outline',
    previous: 'cirugias',
    show_user: true,
    show_menu: true,
    show_in_recent: true,
    path: '/cirugia_surtir',
  };

  const { width, height } = useWindowDimensions();
  const insets = useSafeAreaInsets();
  const _ClientHeight = height - 175 - 70;
  const footerClearance = _footer_baseHeight(false) + insets.bottom + 20;
  const carouselWidth = Math.round(width * 0.95);
  const carouselHeight = Math.round(height * 0.8);

  const id_usuario = String(user?.id_usuario ?? '');
  const id_almacen = String(user?.id_almacen ?? '');

  // --- Cirugía y lo ya surtido ---
  const [cirugia, setCirugia] = useState<iCirugia | null>(null);
  const [activos, setActivos] = useState<any[]>([]);
  const [productos, setProductos] = useState<any[]>([]);
  const [fotos, setFotos] = useState<any[]>([]);

  // --- Escáner ---
  const [scanMode, setScanMode] = useState<ScanMode>(null);

  // --- Formulario de activo (la referencia es de solo lectura: viene del escaneo) ---
  const [referenciaActivo, setReferenciaActivo] = useState('');
  const [pinVisible, setPinVisible] = useState(false);
  const [activoPendiente, setActivoPendiente] = useState<{ id_set: string } | null>(null);

  // --- Formulario de producto suelto ---
  const [codigo2, setCodigo2] = useState('');
  const [idInventario, setIdInventario] = useState('0');
  const [lote, setLote] = useState('');
  const [referencia, setReferencia] = useState('');

  const [busy, setBusy] = useState(false);
  const [subiendoFoto, setSubiendoFoto] = useState(false);
  const [finalizando, setFinalizando] = useState(false);

  // --- Carrusel de fotos ---
  const [showCarousel, setShowCarousel] = useState(false);
  const fotoUrls: string[] = fotos.map((f: any) => getWebserviceFileUrl(appConfig.url, f.url));

  const [modal, setModal] = useState({
    visible: false, titulo: '', mensaje: '', icon: 'alert-circle-outline', colorIcon: '#f56565',
  });

  useEffect(() => {
    ApiService.init(appConfig);
  }, []);

  const showError = (mensaje: string) => {
    playErrorSound();
    setModal({ visible: true, titulo: t('common.error'), mensaje, icon: 'alert-circle-outline', colorIcon: '#f56565' });
  };
  const showAviso = (mensaje: string) => {
    setModal({ visible: true, titulo: t('common.notice'), mensaje, icon: 'information-outline', colorIcon: '#ecc94b' });
  };

  const confirmar = (mensaje: string, titulo: string = ''): Promise<boolean> =>
    new Promise((resolve) => {
      if (Platform.OS === 'web') {
        resolve(confirm(titulo ? `${titulo}\n\n${mensaje}` : mensaje));
      } else {
        Alert.alert(titulo || 'Check Out', mensaje, [
          { text: t('common.no'), style: 'cancel', onPress: () => resolve(false) },
          { text: t('common.yes'), onPress: () => resolve(true) },
        ], { cancelable: false });
      }
    });

  // ---------------------------------------------------------------------
  // Cirugía
  // ---------------------------------------------------------------------
  const cargarDetalle = async (id_cirugia: string) => {
    const res = await ApiService.cirugia_surtir_detalle(id_cirugia);
    if (res?.result === 'ok') {
      setActivos(toArray(res.activos));
      setProductos(toArray(res.productos));
      setFotos(toArray(res.fotos));
    } else {
      showError(res?.result_text || t('common.connectionError'));
    }
  };

  const limpiarFormularios = () => {
    setReferenciaActivo('');
    setCodigo2('');
    setIdInventario('0');
    setLote('');
    setReferencia('');
  };

  const buscarCirugia = async (codigo: string) => {
    setBusy(true);
    try {
      const res = await ApiService.cirugia_surtir_buscar(id_usuario, codigo);
      if (res?.result !== 'ok') {
        showError(res?.result_text || t('common.connectionError'));
        return;
      }
      limpiarFormularios();
      setCirugia({
        id_cirugia: String(res.id_cirugia),
        codigo: res.codigo,
        fecha_programacion: res.fecha_programacion,
        fecha_cirugia: res.fecha_cirugia,
        permite_suelto: String(res.permite_suelto) === '1',
      });
      await cargarDetalle(String(res.id_cirugia));
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  // ---------------------------------------------------------------------
  // Escáner: se cierra el modal de la cámara y se espera a que termine su
  // animación antes de mostrar cualquier otro modal/alerta (iOS no presenta
  // uno nuevo mientras otro se está cerrando).
  // ---------------------------------------------------------------------
  const onScanned = async (data: string) => {
    const modo = scanMode;
    setScanMode(null);
    await esperar(450); // deja terminar el cierre del modal de la cámara antes de mostrar nada más
    if (modo === 'cirugia') await buscarCirugia(data);
    else if (modo === 'activo') await procesarActivo(data);
    else if (modo === 'producto') await procesarProducto(data);
  };

  const abrirScanner = (modo: ScanMode) => {
    if (modo !== 'cirugia' && !cirugia) {
      showError(t('cirugia_surtir.no_cirugia'));
      return;
    }
    setScanMode(modo);
  };

  const tituloScanner = () =>
    scanMode === 'cirugia' ? t('cirugia_surtir.scan_cirugia_title')
      : scanMode === 'activo' ? t('cirugia_surtir.scan_activo_title')
        : t('cirugia_surtir.scan_codigo2_title');

  // ---------------------------------------------------------------------
  // Activos
  // ---------------------------------------------------------------------
  const procesarActivo = async (codigo: string) => {
    if (!cirugia) return;
    setBusy(true);
    try {
      setReferenciaActivo('');
      const res = await ApiService.cirugia_surtir_buscar_activo(codigo);
      if (res?.result !== 'ok') {
        showError(res?.result_text || t('common.connectionError'));
        return;
      }
      setReferenciaActivo(res.referencia || '');

      if (String(res.alerta) === '1') {
        // Producto vencido o próximo a vencer: se avisa y se pide el PIN para autorizar.
        const ok = await confirmar(res.alerta_texto || '', t('cirugia_surtir.alerta_title'));
        if (!ok) {
          showAviso(t('cirugia_surtir.pin_cancel'));
          return;
        }
        setActivoPendiente({ id_set: String(res.id_set) });
        setPinVisible(true);
        return;
      }
      await agregarActivo(String(res.id_set), '0', '');
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  const agregarActivo = async (id_set: string, alerta: string, pin: string) => {
    if (!cirugia) return;
    const res = await ApiService.cirugia_surtir_agregar_activo(id_usuario, cirugia.id_cirugia, id_set, alerta, pin);
    if (res?.result === 'ok') {
      playSuccessSound();
      await cargarDetalle(cirugia.id_cirugia);
      // El servidor puede avisar (p. ej. el activo necesita resurtir o lavar) aunque lo haya agregado.
      if (res.result_text && res.result_text !== 'Correcto') showAviso(res.result_text);
    } else {
      setReferenciaActivo('');
      showError(res?.result_text || t('common.connectionError'));
    }
  };

  const onPinActivoOk = async () => {
    setPinVisible(false);
    const pendiente = activoPendiente;
    setActivoPendiente(null);
    if (!pendiente) return;
    await esperar(500); // deja terminar la animación de cierre del _PinModal
    setBusy(true);
    try {
      await agregarActivo(pendiente.id_set, '1', String(user?.pin ?? ''));
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  const onPinActivoCancel = () => {
    setPinVisible(false);
    setActivoPendiente(null);
    setReferenciaActivo('');
    showAviso(t('cirugia_surtir.pin_cancel'));
  };

  const eliminarActivo = async (a: any) => {
    if (!(await confirmar(t('cirugia_surtir.delete_confirm'), a.referencia))) return;
    setBusy(true);
    try {
      const res = await ApiService.cirugia_surtir_eliminar_activo(String(a.id_cirugia_mini));
      if (res?.result === 'ok' && cirugia) await cargarDetalle(cirugia.id_cirugia);
      else showError(res?.result_text || t('common.connectionError'));
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  // ---------------------------------------------------------------------
  // Producto suelto
  // ---------------------------------------------------------------------
  const procesarProducto = async (codigo: string) => {
    setBusy(true);
    try {
      setCodigo2(codigo);
      const res = await ApiService.cirugia_surtir_buscar_producto(id_almacen, codigo);
      if (res?.result !== 'ok') {
        setIdInventario('0');
        showError(res?.result_text || t('common.connectionError'));
        return;
      }
      setIdInventario(String(res.id_inventario));
      setLote(res.lote || '');
      setReferencia(res.referencia || '');
      // Igual que en la web: al localizar el producto por código 2 se agrega solo.
      await agregarProducto(String(res.id_inventario), res.lote || '', res.referencia || '');
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  const agregarProducto = async (id_inv: string, lote_: string, ref_: string) => {
    if (!cirugia) return;
    const res = await ApiService.cirugia_surtir_agregar_producto(id_usuario, id_almacen, cirugia.id_cirugia, id_inv, lote_, ref_, '1');
    if (res?.result === 'ok') {
      playSuccessSound();
      setCodigo2('');
      setIdInventario('0');
      setLote('');
      setReferencia('');
      await cargarDetalle(cirugia.id_cirugia);
    } else {
      showError(res?.result_text || t('common.connectionError'));
    }
  };

  // Alta manual: lote y referencia capturados (sin código 2).
  const onAgregarManual = async () => {
    if (!cirugia) { showError(t('cirugia_surtir.no_cirugia')); return; }
    if (idInventario === '0' && (!lote.trim() || !referencia.trim())) {
      showError(t('cirugia_surtir.validation_suelto'));
      return;
    }
    setBusy(true);
    try {
      await agregarProducto(idInventario, lote.trim(), referencia.trim());
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  const eliminarProducto = async (p: any) => {
    if (!(await confirmar(t('cirugia_surtir.delete_confirm'), `${p.referencia} · ${p.lote}`))) return;
    setBusy(true);
    try {
      const res = await ApiService.cirugia_surtir_eliminar_producto(id_usuario, String(p.id_cirugia_producto));
      if (res?.result === 'ok' && cirugia) await cargarDetalle(cirugia.id_cirugia);
      else showError(res?.result_text || t('common.connectionError'));
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setBusy(false);
    }
  };

  // ---------------------------------------------------------------------
  // Fotos: cámara o galería; se suben y se registran al momento.
  // ---------------------------------------------------------------------
  const subirFoto = async (asset: ImagePicker.ImagePickerAsset) => {
    if (!cirugia) return;
    setSubiendoFoto(true);
    try {
      const archivo = {
        uri: asset.uri,
        name: asset.fileName || asset.uri.split('/').pop() || 'foto.jpg',
        type: asset.mimeType || 'image/jpeg',
      };
      const url = await ApiService.uploadFileDirect('cirugia_surtir', 'cx', archivo);
      if (!url) { showError(t('cirugia_surtir.foto_error')); return; }
      const res = await ApiService.cirugia_surtir_agregar_foto(id_usuario, cirugia.id_cirugia, url);
      if (res?.result === 'ok') {
        await cargarDetalle(cirugia.id_cirugia);
      } else {
        showError(res?.result_text || t('common.connectionError'));
      }
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setSubiendoFoto(false);
    }
  };

  const tomarFoto = async () => {
    if (!cirugia) { showError(t('cirugia_surtir.no_cirugia')); return; }
    try {
      const { status } = await ImagePicker.requestCameraPermissionsAsync();
      if (status !== 'granted') { showError(t('cirugia_surtir.camera_permission_denied')); return; }
      const result = await ImagePicker.launchCameraAsync({ quality: 0.5 });
      if (!result.canceled) await subirFoto(result.assets[0]);
    } catch {
      showError(t('common.connectionError'));
    }
  };

  const elegirDeGaleria = async () => {
    if (!cirugia) { showError(t('cirugia_surtir.no_cirugia')); return; }
    try {
      const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
      if (status !== 'granted') { showError(t('cirugia_surtir.gallery_permission_denied')); return; }
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.5 });
      if (!result.canceled) await subirFoto(result.assets[0]);
    } catch {
      showError(t('common.connectionError'));
    }
  };

  const eliminarFoto = async (key: string | number) => {
    if (!(await confirmar(t('cirugia_surtir.delete_foto_confirm')))) return;
    try {
      const res = await ApiService.cirugia_surtir_eliminar_foto(String(key));
      if (res?.result === 'ok' && cirugia) {
        const quedan = fotos.filter((f: any) => String(f.id_foto) !== String(key)).length;
        if (quedan === 0) setShowCarousel(false);
        await cargarDetalle(cirugia.id_cirugia);
      } else {
        showError(res?.result_text || t('common.connectionError'));
      }
    } catch {
      showError(t('common.connectionError'));
    }
  };

  // ---------------------------------------------------------------------
  // Guardar cambios y surtir
  // ---------------------------------------------------------------------
  const finalizar = async () => {
    if (!cirugia) { showError(t('cirugia_surtir.no_cirugia')); return; }
    if (!(await confirmar(t('cirugia_surtir.finalizar_confirm'), cirugia.codigo))) return;
    setFinalizando(true);
    try {
      const res = await ApiService.cirugia_surtir_finalizar(cirugia.id_cirugia);
      if (res?.result === 'ok') {
        playSuccessSound();
        setModal({ visible: true, titulo: t('common.success'), mensaje: res.result_text, icon: 'check-circle-outline', colorIcon: '#48bb78' });
        // Regresa al estado inicial para surtir otra cirugía.
        setCirugia(null);
        setActivos([]); setProductos([]); setFotos([]);
        limpiarFormularios();
      } else {
        showError(res?.result_text || t('common.connectionError'));
      }
    } catch {
      showError(t('common.connectionError'));
    } finally {
      setFinalizando(false);
    }
  };

  // ---------------------------------------------------------------------
  // UI
  // ---------------------------------------------------------------------
  const card = [styles.sectionCard, { backgroundColor: hexToRGBA(theme.card, 0.8), borderColor: theme.border }];
  const inputStyle = [styles.input, { backgroundColor: theme.inputBg, borderColor: theme.border, color: theme.text }];

  const botonScan = (texto: string, onPress: () => void) => (
    <TouchableOpacity
      style={[styles.scanButton, { backgroundColor: theme.accent, opacity: busy ? 0.6 : 1 }]}
      onPress={onPress}
      disabled={busy}
    >
      <MaterialCommunityIcons name="qrcode-scan" size={22} color="#fff" />
      <Text style={styles.scanButtonText}>{texto}</Text>
    </TouchableOpacity>
  );

  const filaDato = (label: string, valor: string) => (
    <View style={styles.datoRow}>
      <Text style={[styles.datoLabel, { color: theme.textSub }]}>{label}</Text>
      <Text style={[styles.datoValor, { color: theme.accent }]}>{valor || '---'}</Text>
    </View>
  );

  return (
    <_Background id_almacen={user?.id_almacen}>
      <SafeAreaView style={styles.container}>
        <_Header page_info={pageConfig} />

        <KeyboardAvoidingView
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          style={{ flex: 1 }}
          keyboardVerticalOffset={10}
        >
          <ScrollView
            style={[styles.content, { maxHeight: _ClientHeight }]}
            contentContainerStyle={{ paddingBottom: footerClearance }}
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
          >
            {/* CIRUGÍA */}
            <View style={card}>
              <Text style={[styles.sectionTitle, { color: theme.text }]}>{t('cirugia_surtir.cirugia_title')}</Text>
              {cirugia && (
                <View style={{ marginBottom: 12 }}>
                  {filaDato(t('cirugia_surtir.codigo'), cirugia.codigo)}
                  {filaDato(t('cirugia_surtir.fecha_programacion'), cirugia.fecha_programacion)}
                  {filaDato(t('cirugia_surtir.fecha_cirugia'), cirugia.fecha_cirugia)}
                </View>
              )}
              {botonScan(cirugia ? t('cirugia_surtir.scan_otra') : t('cirugia_surtir.scan_cirugia'), () => abrirScanner('cirugia'))}
              {busy && !cirugia && <ActivityIndicator style={{ marginTop: 12 }} color={theme.accent} />}
            </View>

            {cirugia && (
              <>
                {/* ACTIVOS */}
                <View style={card}>
                  <Text style={[styles.sectionTitle, { color: theme.text }]}>{t('cirugia_surtir.activos_title')}</Text>
                  {botonScan(t('cirugia_surtir.scan_activo'), () => abrirScanner('activo'))}
                  <View style={[styles.fieldContainer, { marginTop: 12 }]}>
                    <Text style={[styles.label, { color: theme.text }]}>{t('cirugia_surtir.referencia')}</Text>
                    <TextInput
                      style={inputStyle}
                      value={referenciaActivo}
                      editable={false}
                      multiline
                      placeholderTextColor={theme.textSub}
                    />
                  </View>

                  <Text style={[styles.subTitle, { color: theme.text }]}>{t('cirugia_surtir.activos_list')}</Text>
                  {activos.length === 0 ? (
                    <Text style={[styles.emptyText, { color: theme.textSub }]}>{t('cirugia_surtir.activos_empty')}</Text>
                  ) : activos.map((a: any) => (
                    <View key={'act_' + a.id_cirugia_mini} style={styles.listRow}>
                      <Text style={{ color: theme.text, flex: 1, fontSize: 13 }}>{a.referencia}</Text>
                      <TouchableOpacity onPress={() => eliminarActivo(a)} disabled={busy} style={{ padding: 4 }}>
                        <MaterialCommunityIcons name="delete" size={22} color="red" />
                      </TouchableOpacity>
                    </View>
                  ))}
                </View>

                {/* PRODUCTO SUELTO (solo tipos de usuario autorizados, igual que en la web) */}
                {cirugia.permite_suelto && (
                  <View style={card}>
                    <Text style={[styles.sectionTitle, { color: theme.text }]}>{t('cirugia_surtir.suelto_title')}</Text>
                    {botonScan(t('cirugia_surtir.scan_codigo2'), () => abrirScanner('producto'))}
                    {!!codigo2 && (
                      <Text style={{ color: theme.textSub, fontSize: 12, marginTop: 6 }} numberOfLines={1}>{codigo2}</Text>
                    )}

                    <_TouchableWithoutFeedback>
                      <View style={[styles.fieldContainer, { marginTop: 12 }]}>
                        <Text style={[styles.label, { color: theme.text }]}>{t('cirugia_surtir.lote')}*</Text>
                        <TextInput
                          style={inputStyle}
                          value={lote}
                          onChangeText={(v) => { setLote(v); setIdInventario('0'); }}
                          autoCapitalize="characters"
                          placeholder="Ej. L09446"
                          placeholderTextColor={theme.textSub}
                        />
                      </View>
                    </_TouchableWithoutFeedback>
                    <_TouchableWithoutFeedback>
                      <View style={styles.fieldContainer}>
                        <Text style={[styles.label, { color: theme.text }]}>{t('cirugia_surtir.referencia')}*</Text>
                        <TextInput
                          style={inputStyle}
                          value={referencia}
                          onChangeText={(v) => { setReferencia(v); setIdInventario('0'); }}
                          autoCapitalize="characters"
                          placeholder="Ej. 400202000"
                          placeholderTextColor={theme.textSub}
                        />
                      </View>
                    </_TouchableWithoutFeedback>

                    <TouchableOpacity
                      style={[styles.addButton, { backgroundColor: theme.accent, opacity: busy ? 0.6 : 1 }]}
                      onPress={onAgregarManual}
                      disabled={busy}
                    >
                      <MaterialCommunityIcons name="plus-circle-outline" size={20} color="#fff" />
                      <Text style={styles.addButtonText}>{t('cirugia_surtir.agregar')}</Text>
                    </TouchableOpacity>

                    <Text style={[styles.subTitle, { color: theme.text }]}>{t('cirugia_surtir.suelto_list')}</Text>
                    {productos.length === 0 ? (
                      <Text style={[styles.emptyText, { color: theme.textSub }]}>{t('cirugia_surtir.suelto_empty')}</Text>
                    ) : productos.map((p: any) => (
                      <View key={'prod_' + p.id_cirugia_producto} style={styles.listRow}>
                        <View style={{ flex: 1 }}>
                          <Text style={{ color: theme.text, fontSize: 13 }}>{p.referencia}</Text>
                          <Text style={{ color: theme.textSub, fontSize: 12 }}>
                            {t('cirugia_surtir.lote')}: {p.lote}  ·  {t('cirugia_surtir.cantidad')}: {p.cantidad}
                          </Text>
                        </View>
                        <TouchableOpacity onPress={() => eliminarProducto(p)} disabled={busy} style={{ padding: 4 }}>
                          <MaterialCommunityIcons name="delete" size={22} color="red" />
                        </TouchableOpacity>
                      </View>
                    ))}
                  </View>
                )}

                {/* FOTOS */}
                <View style={card}>
                  <Text style={[styles.sectionTitle, { color: theme.text }]}>{t('cirugia_surtir.fotos_title')}</Text>
                  <View style={{ flexDirection: 'row', justifyContent: 'space-around', marginBottom: 12 }}>
                    <TouchableOpacity onPress={elegirDeGaleria} disabled={subiendoFoto} style={styles.actionButton}>
                      <MaterialCommunityIcons name="file-upload" size={24} color={theme.text} />
                      <Text style={{ color: theme.text }}>{t('cirugia_surtir.galeria')}</Text>
                    </TouchableOpacity>
                    <TouchableOpacity onPress={tomarFoto} disabled={subiendoFoto} style={styles.actionButton}>
                      <MaterialCommunityIcons name="camera" size={24} color={theme.text} />
                      <Text style={{ color: theme.text }}>{t('cirugia_surtir.camara')}</Text>
                    </TouchableOpacity>
                  </View>
                  {subiendoFoto && <ActivityIndicator color={theme.accent} style={{ marginBottom: 8 }} />}
                  {fotos.length === 0 ? (
                    <Text style={[styles.emptyText, { color: theme.textSub }]}>{t('cirugia_surtir.fotos_empty')}</Text>
                  ) : fotos.map((foto: any, i: number) => (
                    <View key={'foto_' + foto.id_foto} style={styles.fileRow}>
                      {/* Toda la fila abre el carrusel */}
                      <TouchableOpacity style={{ flex: 1, flexDirection: 'row', alignItems: 'center', gap: 8 }} onPress={() => setShowCarousel(true)}>
                        <MaterialCommunityIcons name="image" size={20} color={theme.accent} />
                        <Text style={{ color: theme.text, flex: 1 }} numberOfLines={1}>
                          {(foto.url || '').split('/').pop() || `Imagen_${i + 1}.jpg`}
                        </Text>
                      </TouchableOpacity>
                      <TouchableOpacity onPress={() => eliminarFoto(foto.id_foto)} style={{ padding: 4 }}>
                        <MaterialCommunityIcons name="close-circle" size={20} color="red" />
                      </TouchableOpacity>
                    </View>
                  ))}
                </View>
              </>
            )}
          </ScrollView>
        </KeyboardAvoidingView>

        <_Footer Show_Almacen={false} Show_Usermenu={true}>
          <View>
            <TouchableOpacity
              style={[styles.addButton, { backgroundColor: theme.accent, opacity: (!cirugia || busy || finalizando) ? 0.5 : 1, marginTop: 10 }]}
              onPress={finalizar}
              disabled={!cirugia || busy || finalizando}
            >
              {finalizando ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <>
                  <MaterialCommunityIcons name="check-circle-outline" size={20} color="#fff" />
                  <Text style={styles.addButtonText}>{t('cirugia_surtir.finalizar')}</Text>
                </>
              )}
            </TouchableOpacity>
          </View>
        </_Footer>

        <_BarcodeScanner
          visible={scanMode !== null}
          title={tituloScanner()}
          // El código 2 del producto suelto es un código de barras (no QR); la cirugía y el activo sí son QR.
          barcodeTypes={scanMode === 'producto' ? BARCODE_TYPES_LINEAR : BARCODE_TYPES_ALL}
          onScanned={onScanned}
          onClose={() => setScanMode(null)}
        />

        <_PinModal
          visible={pinVisible}
          title={t('cirugia_surtir.pin_title')}
          message={t('cirugia_surtir.pin_message')}
          onSuccess={onPinActivoOk}
          onCancel={onPinActivoCancel}
        />

        <Modal visible={showCarousel} transparent animationType="fade" onRequestClose={() => setShowCarousel(false)}>
          <GestureHandlerRootView style={{ flex: 1 }}>
            <View style={styles.carouselOverlay}>
              <View style={[styles.carouselContainer, { backgroundColor: theme.card, width: carouselWidth, height: carouselHeight }]}>
                <View style={[styles.carouselHeader, { borderBottomColor: theme.border }]}>
                  <Text style={[styles.carouselTitle, { color: theme.text }]}>{t('cirugia_surtir.fotos_title')}</Text>
                  <TouchableOpacity onPress={() => setShowCarousel(false)}>
                    <MaterialCommunityIcons name="close" size={24} color={theme.text} />
                  </TouchableOpacity>
                </View>
                {/* Tamaño explícito: onLayout no se dispara en el portal de un Modal en RN Web. */}
                <View style={{ width: carouselWidth, height: carouselHeight - 49 }}>
                  <_FotosCarousel
                    photos={fotoUrls}
                    keys={fotos.map((f: any) => f.id_foto)}
                    allowSelect={false}
                    showDelete
                    onDelete={(key) => eliminarFoto(key)}
                    width={carouselWidth}
                    height={carouselHeight - 49}
                  />
                </View>
              </View>
            </View>
          </GestureHandlerRootView>
        </Modal>

        <CustomModal
          visible={modal.visible}
          titulo={modal.titulo}
          mensaje={modal.mensaje}
          icon={modal.icon}
          colorIcon={modal.colorIcon}
          onClose={() => setModal({ ...modal, visible: false })}
        />
      </SafeAreaView>
    </_Background>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  content: { flex: 1, padding: 10 },
  sectionCard: { borderRadius: 16, borderWidth: 1, padding: 15, marginBottom: 15, paddingBottom: 12 },
  sectionTitle: { fontSize: 16, fontWeight: 'bold', marginBottom: 12 },
  subTitle: { fontSize: 14, fontWeight: 'bold', marginTop: 16, marginBottom: 6 },
  fieldContainer: { marginBottom: 14 },
  label: { fontSize: 13, fontWeight: '600', marginBottom: 6 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 14, paddingVertical: 11, fontSize: 14 },
  datoRow: { flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 4 },
  datoLabel: { fontSize: 12, fontWeight: '600', width: '45%' },
  datoValor: { fontSize: 13, width: '55%', textAlign: 'right', fontWeight: 'bold' },
  // flex: 0 / alignSelf: en estas columnas un botón con flex:1 se aplasta en iOS.
  scanButton: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10,
    paddingVertical: 12, borderRadius: 14, minHeight: 46, alignSelf: 'stretch',
  },
  scanButtonText: { color: '#fff', fontWeight: 'bold', fontSize: 15 },
  addButton: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8,
    paddingVertical: 10, borderRadius: 20, marginTop: 3, paddingHorizontal: 20, minHeight: 42,
  },
  addButtonText: { color: '#fff', fontWeight: 'bold', fontSize: 15 },
  emptyText: { fontSize: 13, textAlign: 'center', paddingVertical: 10 },
  listRow: {
    flexDirection: 'row', alignItems: 'center', paddingVertical: 8, gap: 8,
    borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: '#ccc',
  },
  fileRow: {
    flexDirection: 'row', alignItems: 'center', paddingVertical: 8,
    borderBottomWidth: StyleSheet.hairlineWidth, borderBottomColor: '#ccc',
  },
  actionButton: { alignItems: 'center', padding: 10, borderWidth: 1, borderColor: '#ddd', borderRadius: 8, width: '45%' },
  carouselOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.85)', justifyContent: 'center', alignItems: 'center' },
  carouselContainer: { borderRadius: 30, overflow: 'hidden' },
  carouselHeader: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: 15, paddingVertical: 12, borderBottomWidth: 1,
  },
  carouselTitle: { fontSize: 16, fontWeight: 'bold' },
});
