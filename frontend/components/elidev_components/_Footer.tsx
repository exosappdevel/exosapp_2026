import { useEffect, useState, useRef } from "react";
import {
    View, Text, StyleSheet, TouchableOpacity, ActivityIndicator, Keyboard, Platform, LayoutAnimation
} from "react-native";
import { BlurView } from 'expo-blur';
import { MaterialCommunityIcons } from '@expo/vector-icons';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useApp } from '../../context/AppContext';
import { useRouter } from 'expo-router';
import { PanResponder, Animated } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { hexToRGBA } from './_Functions'
import { _UserMenu } from './_UserMenu';
import { _PickerModal } from './_PickerModal';
import ApiService from '../../services/ApiServices';

interface FooterProps {
    Show_Almacen?: boolean;
    Main_action?: 'home' | 'back';
    children?: React.ReactNode;
    Show_Usermenu?: boolean;
    // El footer es position:absolute al fondo de la pantalla; en iOS el
    // teclado lo tapa (no hay resize de ventana como en Android). Con true,
    // el footer sube junto con el teclado para poder usar inputs dentro de él.
    keyboardAware?: boolean;
    // Solo aplica con keyboardAware: cuando es false el footer NO sube con el teclado
    // (p. ej. mientras se escribe en un campo del formulario de arriba, para que el
    // footer no tape ese campo). Default true. Cambiarlo a true en el onFocus del
    // input del footer es suficiente: el teclado tarda un instante en anunciarse.
    keyboardLift?: boolean;
    // Alto adicional (px) para contenido de más de una fila dentro del footer:
    // el contenedor de hijos mide 50px fijos y el footer 130, así que dos filas
    // (p.ej. botón + input) no caben y se ven apretadas/recortadas. Quien use
    // este prop debe sumarlo también a _footer_baseHeight(false, extraHeight)
    // al calcular el espacio libre bajo el contenido.
    extraHeight?: number;
}

interface iAlmacen {
    id_almacen: string;
    nombre: string;
    codigo: string;
}

export const _footer_baseHeight = (Show_Almacen: boolean, extraHeight: number = 0) => {
    return (Show_Almacen ? 100 : 130) + extraHeight;
};

export const _footer_maxHeight = (Show_Almacen: boolean, extraHeight: number = 0) => {
    return (Show_Almacen ? 130 : 170) + extraHeight;
};



export const _Footer = ({
    Show_Almacen = true,
    Main_action = 'home',
    children,
    Show_Usermenu = true,
    keyboardAware = false,
    keyboardLift = true,
    extraHeight = 0
}: FooterProps) => {
    const router = useRouter();
    const { theme, user, setUser, appConfig } = useApp();
    const insets = useSafeAreaInsets();
    const [keyboardHeight, setKeyboardHeight] = useState(0);
    const keyboardLiftRef = useRef(keyboardLift);
    keyboardLiftRef.current = keyboardLift;

    // Altura real del teclado visible (aunque el footer no suba), para poder subir el
    // footer si keyboardLift pasa a true con el teclado ya abierto (p. ej. al tocar el
    // filtro del footer estando el teclado abierto por un campo del formulario).
    const lastKeyboardHeight = useRef(0);

    useEffect(() => {
        if (!keyboardAware || Platform.OS !== 'ios') return;
        const showSub = Keyboard.addListener('keyboardWillShow', (e) => {
            lastKeyboardHeight.current = e.endCoordinates.height;
            if (!keyboardLiftRef.current) return;
            LayoutAnimation.configureNext(LayoutAnimation.Presets.easeInEaseOut);
            setKeyboardHeight(e.endCoordinates.height);
        });
        const hideSub = Keyboard.addListener('keyboardWillHide', () => {
            lastKeyboardHeight.current = 0;
            LayoutAnimation.configureNext(LayoutAnimation.Presets.easeInEaseOut);
            setKeyboardHeight(0);
        });
        return () => {
            showSub.remove();
            hideSub.remove();
        };
    }, [keyboardAware]);

    useEffect(() => {
        if (!keyboardAware || Platform.OS !== 'ios') return;
        LayoutAnimation.configureNext(LayoutAnimation.Presets.easeInEaseOut);
        setKeyboardHeight(keyboardLift ? lastKeyboardHeight.current : 0);
    }, [keyboardLift, keyboardAware]);
    const [showUserMenu, setShowUserMenu] = useState(false);
    const [anchorPos, setAnchorPos] = useState<{ x: number; y: number; width: number; height: number } | null>(null);
    const triggerRef = useRef<View>(null);

    const [showAlmacenPicker, setShowAlmacenPicker] = useState(false);
    const [almacenes, setAlmacenes] = useState<iAlmacen[]>([]);
    const [loadingAlmacenes, setLoadingAlmacenes] = useState(false);

    const openAlmacenPicker = async () => {
        setShowAlmacenPicker(true);
        if (almacenes.length > 0) return;
        setLoadingAlmacenes(true);
        try {
            ApiService.init(appConfig);
            const response = await ApiService.get_almacenes_list(user.id_usuario);
            if (Array.isArray(response.data)) {
                setAlmacenes(response.data);
            }
        } catch (e) {
            console.log('Error loading almacenes:', e);
        } finally {
            setLoadingAlmacenes(false);
        }
    };

    const handleSelectAlmacen = async (item: iAlmacen) => {
        const updatedUser = {
            ...user,
            id_almacen: item.id_almacen,
            almacen_nombre: item.nombre,
            almacen_codigo: item.codigo,
        };
        setUser(updatedUser);
        await AsyncStorage.setItem('@exosapp_user', JSON.stringify(updatedUser));
        setShowAlmacenPicker(false);
    };

    const baseHeight = _footer_baseHeight(Show_Almacen, extraHeight) + insets.bottom;
    const maxHeight  = _footer_maxHeight(Show_Almacen, extraHeight)  + insets.bottom;
    const footerHeight = useState(new Animated.Value(baseHeight))[0];

    useEffect(() => {
        Animated.spring(footerHeight, {
            toValue: baseHeight,
            useNativeDriver: false,
        }).start();
    }, [Show_Almacen, extraHeight]);

    const openUserMenu = () => {
        if (triggerRef.current) {
            triggerRef.current.measureInWindow((x, y, width, height) => {
                setAnchorPos({ x, y, width, height });
                setShowUserMenu(true);
            });
        } else {
            setShowUserMenu(true);
        }
    };

    const footerPanResponder = PanResponder.create({
        onMoveShouldSetPanResponder: (_, gestureState) => {
            return Math.abs(gestureState.dy) > Math.abs(gestureState.dx) && gestureState.dy < -10;
        },
        onPanResponderMove: (_, gestureState) => {
            if (gestureState.dy < 0) {
                const newHeight = baseHeight - gestureState.dy;
                if (newHeight <= maxHeight) {
                    footerHeight.setValue(newHeight);
                }
            }
        },
        onPanResponderRelease: (_, gestureState) => {
            if (gestureState.dy < -60) {
                router.replace('/home' as any);
            }
            else if (gestureState.dx < -60) {
                router.back();
            }
            Animated.spring(footerHeight, {
                toValue: baseHeight,
                useNativeDriver: false,
                friction: 5,
                tension: 40
            }).start();
        },
        onPanResponderTerminate: () => {
            Animated.spring(footerHeight, {
                toValue: baseHeight,
                useNativeDriver: false
            }).start();
        }
    });

    return (
        <>
            <Animated.View
                {...footerPanResponder.panHandlers}
                style={[
                    styles.footerContainer,
                    {
                        height: footerHeight,
                        // El inset inferior ya queda debajo del teclado, por eso se resta.
                        bottom: Math.max(0, keyboardHeight - insets.bottom),
                    }
                ]}
            >
                <BlurView
                    intensity={20}
                    tint={user.tema ? 'dark' : 'light'}   // ajusta según tu tema
                    style={[styles.blurContainer, { paddingBottom: insets.bottom, 
                        backgroundColor: hexToRGBA(theme.card,0.4),
                                    borderColor: hexToRGBA(theme.text,0.15) }]}                    
                >
                    <TouchableOpacity
                        style={[styles.footerTab, { borderTopColor: hexToRGBA(theme.iconTextColor, 0.5), borderTopWidth: 1 }]}
                        activeOpacity={0.7}
                    >
                        <View style={[
                            styles.homeIndicator,
                            { backgroundColor: theme.iconTextColor, opacity: 0.8 }
                        ]} />

                        {Show_Usermenu && (

                            <TouchableOpacity
                                ref={triggerRef}
                                style={styles.userMenuTrigger}
                                onPress={openUserMenu}
                            >
                                <MaterialCommunityIcons
                                    name="menu"
                                    size={22}
                                    color={hexToRGBA(theme.iconTextColor, 0.9)}
                                />
                            </TouchableOpacity>
                        )}

                        {Show_Almacen ? (
                            <TouchableOpacity
                                style={[styles.footerContentRow]}
                                onPress={openAlmacenPicker}
                                activeOpacity={0.7}
                            >
                                <MaterialCommunityIcons
                                    name="warehouse"
                                    size={22}
                                    color={hexToRGBA(theme.iconTextColor, 0.8)}
                                />
                                <Text style={[styles.footerText, { color: theme.iconTextColor }]}>
                                    {user?.almacen_nombre || "Almacén"}
                                </Text>
                                {loadingAlmacenes ? (
                                    <ActivityIndicator size="small" color={theme.iconTextColor} style={{ marginLeft: 6 }} />
                                ) : (
                                    <MaterialCommunityIcons
                                        name="chevron-down"
                                        size={18}
                                        color={hexToRGBA(theme.iconTextColor, 0.6)}
                                        style={{ marginLeft: 4 }}
                                    />
                                )}
                            </TouchableOpacity>
                        ) : (
                            <View style={[styles.footerContentChildreen, { height: 50 + extraHeight }]}>
                                {children}
                            </View>
                        )}
                    </TouchableOpacity>
                </BlurView>
            </Animated.View>

            <_UserMenu
                visible={showUserMenu}
                onClose={() => setShowUserMenu(false)}
                anchorPosition={anchorPos}
                direction="up"
            />

            {Show_Almacen && (
                <_PickerModal
                    key="picker-almacen-footer"
                    visible={showAlmacenPicker}
                    onClose={() => setShowAlmacenPicker(false)}
                    data={almacenes}
                    key_name="id_almacen"
                    onSelect={handleSelectAlmacen}
                    title="Seleccionar Almacén"
                />
            )}
        </>
    );
};

const styles = StyleSheet.create({
    footerContainer: {
        position: 'absolute',
        bottom: 0,
        left: 0,
        right: 0,
        overflow: 'hidden',
    },
    footerTab: {
        alignItems: 'center',
        width: '100%',
        justifyContent: 'flex-start',
        paddingTop: 5,
    },
    homeIndicator: {
        width: '40%',
        height: 6,
        borderRadius: 2,
        marginTop: 2,
        marginBottom: 2,
    },
    userMenuTrigger: {
        position: 'absolute',
        left: 50,
        top: -3,
        padding: 4,
        zIndex: 10,
    },
    footerContentRow: {
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'center',
        marginTop: 25,
    },
    footerText: {
        fontSize: 15,
        fontWeight: 'bold',
        marginLeft: 10,
        textShadowColor: 'rgba(0, 0, 0, 0.3)',
        textShadowOffset: { width: 0, height: 1 },
        textShadowRadius: 2,
    },
    footerContentChildreen: {
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'center',
        marginTop: 20,
        height: 50,
        paddingHorizontal: 5
    },
    blurContainer: {
        flex: 1,
        width: '100%',
        overflow: 'hidden',  // necesario para que el blur respete el borderRadius si lo tienes
    },
});