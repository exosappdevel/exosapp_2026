import React, { useEffect, useRef, useState } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, Modal, TextInput, Platform, ActivityIndicator } from 'react-native';
import { MaterialCommunityIcons } from '@expo/vector-icons';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { useApp } from '../../context/AppContext';

// NO se exporta desde el barrel (index.ts) a propósito: así expo-camera solo se
// carga en las pantallas que de verdad escanean, no en todas las que importan
// del barrel. Importar directo: '.../elidev_components/_BarcodeScanner'.

// Tipos de código que la cámara reconoce. Por default todos; se pueden acotar
// (p. ej. solo códigos de barras lineales, sin QR).
export type _BarcodeType = NonNullable<React.ComponentProps<typeof CameraView>['barcodeScannerSettings']>['barcodeTypes'] extends (infer T)[] | undefined ? T : never;

export const BARCODE_TYPES_ALL: _BarcodeType[] = ['qr', 'code128', 'code39', 'code93', 'ean13', 'ean8', 'upc_a', 'upc_e',
    'datamatrix', 'pdf417', 'itf14', 'codabar', 'aztec'];
// Códigos de barras lineales (1D): excluye QR y demás códigos 2D.
export const BARCODE_TYPES_LINEAR: _BarcodeType[] = ['code128', 'code39', 'code93', 'ean13', 'ean8', 'upc_a', 'upc_e', 'itf14', 'codabar'];

export interface _BarcodeScannerProps {
    visible: boolean;
    title?: string;
    // Tipos aceptados (default: todos). Con solo códigos lineales el marco guía es alargado.
    barcodeTypes?: _BarcodeType[];
    onScanned: (data: string) => void;
    onClose: () => void;
}

// Modal con la cámara para leer un QR o código de barras. Entrega el texto leído
// una sola vez (onScanned) y el padre decide si cierra el modal.
// En web (escritorio, sin cámara útil para escanear) se ofrece además capturar el
// código a mano para poder probar el flujo; en el teléfono solo se escanea.
export const _BarcodeScanner = ({ visible, title, barcodeTypes = BARCODE_TYPES_ALL, onScanned, onClose }: _BarcodeScannerProps) => {
    const { theme, t } = useApp();
    const [permission, requestPermission] = useCameraPermissions();
    const [manual, setManual] = useState('');
    // Evita entregar varias lecturas del mismo código mientras la cámara sigue apuntando a él.
    const locked = useRef(false);

    useEffect(() => {
        if (visible) {
            locked.current = false;
            setManual('');
            if (permission && !permission.granted && permission.canAskAgain) {
                requestPermission();
            }
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [visible]);

    const entrega = (data: string) => {
        const limpio = (data ?? '').trim();
        if (!limpio || locked.current) return;
        locked.current = true;
        onScanned(limpio);
    };

    return (
        <Modal visible={visible} animationType="slide" onRequestClose={onClose} statusBarTranslucent>
            <View style={[styles.container, { backgroundColor: '#000' }]}>
                <View style={styles.header}>
                    <Text style={styles.title} numberOfLines={1}>{title || t('scanner.title')}</Text>
                    <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
                        <MaterialCommunityIcons name="close" size={26} color="#fff" />
                    </TouchableOpacity>
                </View>

                {!permission ? (
                    <View style={styles.center}><ActivityIndicator color="#fff" /></View>
                ) : !permission.granted ? (
                    <View style={styles.center}>
                        <MaterialCommunityIcons name="camera-off" size={48} color="#fff" />
                        <Text style={styles.msg}>{t('scanner.permission_denied')}</Text>
                        {permission.canAskAgain && (
                            <TouchableOpacity style={[styles.btn, { backgroundColor: theme.accent }]} onPress={requestPermission}>
                                <Text style={styles.btnText}>{t('scanner.grant_permission')}</Text>
                            </TouchableOpacity>
                        )}
                    </View>
                ) : (
                    <View style={{ flex: 1 }}>
                        <CameraView
                            style={StyleSheet.absoluteFill}
                            facing="back"
                            barcodeScannerSettings={{ barcodeTypes }}
                            onBarcodeScanned={({ data }) => entrega(data)}
                        />
                        {/* Marco guía */}
                        <View style={styles.frameWrap} pointerEvents="none">
                            <View style={[styles.frame, !barcodeTypes.includes('qr') && styles.frameWide]} />
                            <Text style={styles.hint}>{t('scanner.hint')}</Text>
                        </View>
                    </View>
                )}

                {Platform.OS === 'web' && (
                    <View style={styles.manualRow}>
                        <TextInput
                            style={styles.manualInput}
                            value={manual}
                            onChangeText={setManual}
                            placeholder={t('scanner.manual_placeholder')}
                            placeholderTextColor="#999"
                            autoCapitalize="none"
                            onSubmitEditing={() => entrega(manual)}
                        />
                        <TouchableOpacity style={[styles.btn, { backgroundColor: theme.accent, marginTop: 0 }]} onPress={() => entrega(manual)}>
                            <Text style={styles.btnText}>{t('scanner.manual_ok')}</Text>
                        </TouchableOpacity>
                    </View>
                )}
            </View>
        </Modal>
    );
};

const styles = StyleSheet.create({
    container: { flex: 1 },
    header: {
        flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
        paddingTop: Platform.OS === 'ios' ? 54 : 30, paddingHorizontal: 16, paddingBottom: 12,
        backgroundColor: 'rgba(0,0,0,0.6)',
    },
    title: { color: '#fff', fontSize: 17, fontWeight: 'bold', flex: 1, marginRight: 10 },
    closeBtn: { padding: 6 },
    center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
    msg: { color: '#fff', textAlign: 'center', marginTop: 14, fontSize: 14 },
    btn: { marginTop: 18, paddingVertical: 11, paddingHorizontal: 22, borderRadius: 20 },
    btnText: { color: '#fff', fontWeight: 'bold', fontSize: 14 },
    frameWrap: { ...StyleSheet.absoluteFillObject, alignItems: 'center', justifyContent: 'center' },
    frameWide: { width: 320, height: 130 },
    frame: { width: 260, height: 260, borderWidth: 3, borderColor: 'rgba(255,255,255,0.85)', borderRadius: 18 },
    hint: { color: '#fff', marginTop: 16, fontSize: 14, textShadowColor: '#000', textShadowRadius: 4 },
    manualRow: { flexDirection: 'row', alignItems: 'center', gap: 8, padding: 12, backgroundColor: 'rgba(0,0,0,0.8)' },
    manualInput: { flex: 1, backgroundColor: '#fff', borderRadius: 10, paddingHorizontal: 12, paddingVertical: 9, fontSize: 14 },
});
